<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Endpoints {

	const API = 3;

	const OWN_API = 5;

	const OWN_WAIT = 300;

	private static function ai() {
		$ai = Evo_Support_AI::available() ? Evo_Support_AI::ai() : null;

		return $ai && method_exists( $ai, 'api' ) && (int) $ai->api() >= self::OWN_API && method_exists( $ai, 'endpoints' ) ? $ai : null;
	}

	public static function owned(): bool {
		$ai = self::ai();

		return $ai && (int) $ai->api() >= self::OWN_API && method_exists( $ai, 'endpoints_for' );
	}

	private static function store( string $id, string $owner = '' ) {
		$ai = self::ai();
		if ( ! $ai ) {
			return null;
		}

		return '' !== $owner && self::owned() && $ai->endpoints( $owner )->saved( $id ) ? $ai->endpoints( $owner ) : $ai->endpoints( Evo_Support_AI::OWNER );
	}

	public static function own( string $id, string $owner ): bool {
		return '' !== $owner && self::owned() && self::is( $id ) && (bool) self::ai()->endpoints( $owner )->saved( $id );
	}

	public static function ids(): array {
		$ai = self::ai();

		return $ai ? array_keys( (array) $ai->presets() ) : array();
	}

	public static function is( string $id ): bool {
		return ! isset( Evo_Support_AI::PROVIDERS[ $id ] ) && in_array( $id, self::ids(), true );
	}

	public static function name( string $id, string $owner = '' ): string {
		$store   = self::store( $id, $owner );
		$present = $store ? $store->present( $id ) : null;

		return is_array( $present ) ? (string) $present['name'] : $id;
	}

	public static function ready( string $id, string $owner = '' ): bool {
		$store = self::store( $id, $owner );

		return $store && in_array( $id, (array) $store->ready(), true );
	}

	public static function answering(): array {
		$ai = self::ai();

		return $ai ? array_values( array_intersect( self::ids(), (array) $ai->endpoints( Evo_Support_AI::OWNER )->ready() ) ) : array();
	}

	public static function slowest(): int {
		$ai = self::ai();
		if ( ! $ai ) {
			return 0;
		}

		$local = false;
		foreach ( self::answering() as $id ) {
			$local = $local || ! empty( ( (array) $ai->endpoints( Evo_Support_AI::OWNER )->get( $id ) )['local'] );
		}
		foreach ( self::of_assistants() as $own ) {
			$local = $local || ! empty( ( (array) $ai->endpoints( $own['owner'] )->get( $own['provider'] ) )['local'] );
		}

		if ( $local ) {
			return class_exists( 'WordPlus_SDK_AI_Compatible' ) ? (int) WordPlus_SDK_AI_Compatible::OWN_TIMEOUT : self::OWN_WAIT;
		}

		return 0;
	}

	public static function of_assistants(): array {
		if ( ! self::owned() ) {
			return array();
		}

		$out = array();
		foreach ( Evo_Support_Assistants::index() as $id => $card ) {
			$provider = (string) ( $card['provider'] ?? '' );
			$owner    = Evo_Support_Assistants::owner( (int) $id );
			if ( ! empty( $card['own'] ) && self::own( $provider, $owner ) && self::ready( $provider, $owner ) ) {
				$out[] = array(
					'id'       => (int) $id,
					'provider' => $provider,
					'owner'    => $owner,
				);
			}
		}

		return $out;
	}


	public static function keyless( string $id, string $owner = '' ): bool {
		$ai     = self::ai();
		$preset = $ai ? ( $ai->presets()[ $id ] ?? null ) : null;

		if ( '' !== $owner && ! self::own( $id, $owner ) ) {
			return false;
		}

		return is_array( $preset ) && 'optional' === $preset['key'] && self::ready( $id, $owner );
	}

	public static function tools( string $id, string $model, string $owner = '' ): ?bool {
		$store = self::store( $id, $owner );

		return $store ? $store->tools( $id, $model ) : null;
	}

	public static function cannot(): string {
		return __( 'This model cannot search your knowledge base. Choose another one, or check it again.', 'evo-support' );
	}

	public static function present( string $id, string $owner = '' ): ?array {
		$ai = self::ai();
		if ( '' !== $owner && ! self::owned() ) {
			return null;
		}
		$store   = $ai ? $ai->endpoints( Evo_Support_AI::owner( $owner ) ) : null;
		$present = $store ? $store->present( $id ) : null;

		if ( ! is_array( $present ) ) {
			return null;
		}

		$present['keyState'] = Evo_Support_AI::present( $id, $owner );
		$present['logo'] = method_exists( $ai, 'logo' ) ? (string) $ai->logo( $id ) : '';
		$present['ready']    = '' !== $owner ? self::own( $id, $owner ) && self::ready( $id, $owner ) : self::ready( $id );
		$present['error'] = $present['saved'] && ! $present['working'] && '' !== $present['kind'] ? Evo_Support_AI::why( $id, (string) $present['kind'], (string) $present['said'] ) : '';
		unset( $present['said'] );

		return $present;
	}

	public static function all(): array {
		return array_values( array_filter( array_map( array( __CLASS__, 'present' ), self::ids() ) ) );
	}

	public static function privacy(): string {
		$ai = self::ai();
		if ( ! $ai ) {
			return '';
		}

		$clouds = array();
		$own    = false;
		$all = array_map( array( __CLASS__, 'present' ), self::answering() );
		foreach ( self::of_assistants() as $mine ) {
			$all[] = self::present( $mine['provider'], $mine['owner'] );
		}
		foreach ( $all as $present ) {
			if ( ! $present ) {
				continue;
			}
			if ( 'cloud' === $present['group'] && '' !== $present['privacy'] ) {
				$clouds[] = '<a href="' . esc_url( $present['privacy'] ) . '">' . esc_html( $present['name'] ) . '</a>';
			} elseif ( ! empty( $present['local'] ) ) {
				$own = true;
			} else {
				$clouds[] = esc_html( $present['name'] );
			}
		}
		$clouds = array_values( array_unique( $clouds ) );

		$words = array();
		if ( ! empty( $clouds ) ) {
			$words[] = sprintf(
				/* translators: %s: AI services with links to their privacy policies, such as Groq, Mistral AI */
				__( 'Our assistant may also answer through %s, which then receives the same and writes the answer under its own privacy policy.', 'evo-support' ),
				implode( ', ', $clouds )
			);
		}
		if ( $own ) {
			$words[] = __( 'It may also answer with an AI model on a server of our own network, where your messages stay with us.', 'evo-support' );
		}

		return implode( ' ', $words );
	}

	public static function save( string $id, array $given, string $owner = '' ) {
		$ai = self::ai();
		if ( ! $ai || ! self::is( $id ) || ( '' !== $owner && ! self::owned() ) ) {
			return new WP_Error( 'evo_support_ai_provider', __( 'This provider is not available here.', 'evo-support' ), array( 'status' => 400 ) );
		}
		$store = $ai->endpoints( Evo_Support_AI::owner( $owner ) );

		$fields = array();
		foreach ( array( 'address', 'name' ) as $text ) {
			if ( array_key_exists( $text, $given ) ) {
				$fields[ $text ] = sanitize_text_field( (string) $given[ $text ] );
			}
		}
		foreach ( array( 'local', 'stream', 'vision' ) as $flag ) {
			if ( array_key_exists( $flag, $given ) ) {
				$fields[ $flag ] = (bool) $given[ $flag ];
			}
		}
		if ( array_key_exists( 'models', $given ) ) {
			$fields['models'] = is_array( $given['models'] ) ? $given['models'] : preg_split( '/[\s,]+/', (string) $given['models'] );
		}

		$now   = (array) $store->get( $id );
		$local = array_key_exists( 'local', $fields ) ? $fields['local'] : ! empty( $now['local'] );
		$moved = array_key_exists( 'address', $fields ) && trim( $fields['address'] ) !== (string) ( $now['typed'] ?? '' );
		if ( $local && ( empty( $now['local'] ) || $moved ) && ! Evo_Support_MCP_Servers::may_reach_private() ) {
			return new WP_Error( 'evo_support_ai_endpoint', __( 'On a network of sites, only a network administrator sets up an address on your own network.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$saved = $store->save( $id, $fields );
		if ( is_wp_error( $saved ) ) {
			return new WP_Error( 'evo_support_ai_endpoint', $saved->get_error_message(), array_merge( (array) $saved->get_error_data(), array( 'status' => 400 ) ) );
		}

		$preset = (array) $ai->presets()[ $id ];
		if ( array_key_exists( 'key', $given ) && null !== $given['key'] ) {
			$key = (string) preg_replace( '/\s+/', '', (string) $given['key'] );
			if ( '' === $key ) {
				Evo_Support_AI::remove( $id, $owner );
			} else {
				Evo_Support_AI::save( $id, $key, array(), $owner );
			}
		}

		$key = Evo_Support_AI::key( $id, $owner );
		if ( '' === $key && 'required' === $preset['key'] ) {
			$store->mark( $id, false, 'key', '' );
		} else {
			self::check( $id, $owner );
		}

		Evo_Support_AI::sync();
		Evo_Support_Assistants::reindex();

		$typed = (array) $store->get( $id )['models'];

		return array(
			'endpoint' => self::present( $id, $owner ),
			'models'   => self::options( $id, array(), $owner ),
			'first'    => empty( $preset['list'] ) && ! empty( $typed ) ? $store->tools( $id, (string) $typed[0] ) : null,
		);
	}

	public static function check( string $id, string $owner = '' ) {
		$ai       = self::ai();
		$store    = self::store( $id, $owner );
		$instance = $ai ? Evo_Support_AI::provider( $id, null, $owner ) : null;
		if ( null === $instance || null === $store || ( '' !== $owner && ! self::own( $id, $owner ) ) ) {
			return new WP_Error( 'evo_support_ai_provider', __( 'This provider is not available here.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$preset = (array) $ai->presets()[ $id ];
		if ( ! empty( $preset['list'] ) ) {
			$models = $instance->models( array( 'fresh' => true ) );
			$result = is_wp_error( $models ) ? $models : true;
			if ( ! is_wp_error( $models ) && '' === $owner ) {
				Evo_Support_AI::keep_models( $id, (array) $models );
			}
			$store->mark( $id, true === $result, is_wp_error( $result ) ? Evo_Support_AI::kind( $result ) : '', is_wp_error( $result ) ? Evo_Support_AI::said( $result->get_error_message() ) : '' );
		} else {
			$result = $instance->check();
			if ( is_wp_error( $result ) && 'tools' === ( ( (array) $result->get_error_data() )['why'] ?? '' ) ) {
				$result = true;
			}
		}

		if ( '' !== Evo_Support_AI::key( $id, $owner ) ) {
			Evo_Support_AI::mark( $id, true === $result, is_wp_error( $result ) ? Evo_Support_AI::kind( $result ) : '', is_wp_error( $result ) ? Evo_Support_AI::said( $result->get_error_message() ) : '', $owner );
		}

		return $result;
	}

	public static function remove( string $id, string $owner = '' ): void {
		$ai = self::ai();
		if ( $ai && self::is( $id ) && ( '' === $owner || self::owned() ) ) {
			$ai->endpoints( Evo_Support_AI::owner( $owner ) )->remove( $id );
			Evo_Support_AI::remove( $id, $owner );
			Evo_Support_Assistants::reindex();
		}
	}

	public static function check_tools( string $id, string $model, string $owner = '' ) {
		$ai       = self::ai();
		$instance = $ai && self::is( $id ) ? Evo_Support_AI::provider( $id, null, $owner ) : null;
		$model    = trim( $model );

		if ( null === $instance || '' === $model || ! preg_match( '/^[A-Za-z0-9._:\/-]{1,100}$/', $model ) ) {
			return new WP_Error( 'evo_support_ai_model', __( 'Choose a model first.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$result = $instance->tool_check( $model );

		if ( is_wp_error( $result ) ) {
			$tools = 'tools' === ( ( (array) $result->get_error_data() )['why'] ?? '' );

			return new WP_Error(
				$tools ? 'evo_support_ai_no_tools' : 'evo_support_ai_check',
				$tools ? self::cannot() : Evo_Support_AI::why( $id, Evo_Support_AI::kind( $result ), Evo_Support_AI::said( $result->get_error_message() ) ),
				array(
					'status' => 400,
					'tools'  => $tools ? false : null,
				)
			);
		}

		return array(
			'tools'  => true,
			'models' => self::options( $id, array(), self::own( $id, $owner ) ? $owner : '' ),
		);
	}

	public static function options( string $id, array $chosen = array(), string $owner = '' ): array {
		$ai = self::ai();
		if ( ! $ai || ! self::is( $id ) ) {
			return array();
		}

		$own   = self::own( $id, $owner );
		$store = $own ? $ai->endpoints( $owner ) : $ai->endpoints( Evo_Support_AI::OWNER );
		$list  = (array) Evo_Support_AI::models( $id );
		if ( $own ) {
			$list     = array();
			$preset   = (array) $ai->presets()[ $id ];
			$instance = ! empty( $preset['list'] ) && self::ready( $id, $owner ) ? Evo_Support_AI::provider( $id, null, $owner ) : null;
			$fetched  = $instance ? $instance->models() : array();
			$list     = is_wp_error( $fetched ) ? array() : (array) $fetched;
		}

		$endpoint = (array) $store->get( $id );
		$listed   = array_merge( $list, (array) $endpoint['models'], $chosen );
		$priced   = array();
		$unpriced = array();
		$seen     = array();

		foreach ( $listed as $model ) {
			$model = (string) $model;
			if ( '' === $model || isset( $seen[ $model ] ) ) {
				continue;
			}
			$seen[ $model ] = true;

			$tools = $store->tools( $id, $model );
			if ( isset( $endpoint['detected'][ $model ]['tools'] ) && ! $endpoint['detected'][ $model ]['tools'] && ! in_array( $model, $chosen, true ) ) {
				continue;
			}
			if ( self::not_chat( $model ) && ! in_array( $model, $chosen, true ) ) {
				continue;
			}

			$price = $store->price( $id, $model );
			$entry = array(
				'value'  => $model,
				'label'  => $model,
				'tier'   => '',
				'price'  => null === $price ? null : array(
					'input'      => (float) $price['input'],
					'output'     => (float) $price['output'],
					'cacheRead'  => (float) $price['input'],
					'cacheWrite' => (float) $price['input'],
				),
				'long'   => null,
				'next'   => null,
				'images' => (bool) $store->vision( $id, $model ),
				'tools'  => $tools,
			);
			$entry = Evo_Support_AI::with_own_price( $entry, $id );

			if ( null === $entry['price'] ) {
				$unpriced[] = $entry;
			} else {
				$priced[] = $entry;
			}
		}

		return array_merge( $priced, $unpriced );
	}

	public static function not_chat( string $model ): bool {
		return 1 === preg_match( '/(^|[\/:._-])(embed|embedding|embeddings|rerank|reranker|whisper|tts|transcribe|moderation|dall-e|image|live|audio|realtime)([\/:._-]|$)|embed-|-embed/i', $model );
	}
}
