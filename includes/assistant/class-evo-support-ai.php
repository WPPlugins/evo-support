<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI {

	const PROVIDERS = array(
		'openai'    => 'OpenAI',
		'anthropic' => 'Anthropic',
		'gemini'    => 'Gemini',
	);

	const KINDS = array( 'key', 'quota', 'rate', 'down', 'model', 'request', 'refused', 'empty' );

	const TIMEOUT = 60;

	const MAX_TOKENS = 2048;

	const SET = 'evo_support_ai_set';

	const OLD_KEYS = 'evo_support_ai_keys';

	const OLD_MODELS = 'evo_support_ai_models';

	const LABEL = 'wordplus-support-ai-keys';

	const BY = 'wordplus-support';

	const OWNER = 'wordplus-support:site';

	const MODELS = 'evo_support_ai_account_models';

	const RETRY_DELAYS = array( 1, 3 );

	const RETRY_AFTER_MAX = 20;

	public static $wait = null;

	public static function ai() {
		return function_exists( 'wordplus_ai' ) ? wordplus_ai() : null;
	}

	public static function owner( string $owner = '' ): string {
		return '' === $owner ? self::OWNER : $owner;
	}

	public static function available(): bool {
		if ( PHP_VERSION_ID < 80100 || ! function_exists( 'wordplus_ai' ) || ! class_exists( 'WordPlus_SDK' ) || ! method_exists( 'WordPlus_SDK', 'has_part' ) ) {
			return false;
		}

		$sdk = WordPlus_SDK::instance();

		return '' !== (string) $sdk->path() && $sdk->has_part( 'ai' ) && $sdk->has_part( 'assistants' );
	}

	public static function status(): array {
		$status = function_exists( 'wordplus_ai_status' ) ? (array) wordplus_ai_status() : array();
		$status = array_merge(
			array(
				'available' => false,
				'reason'    => 'missing',
				'message'   => '',
			),
			$status
		);

		$message = (string) $status['message'];
		if ( empty( $status['available'] ) && '' === $message ) {
			$message = __( 'The AI features are missing from this copy of the plugin. Install the plugin again.', 'evo-support' );
		}

		return array(
			'available' => ! empty( $status['available'] ),
			'reason'    => (string) $status['reason'],
			'message'   => ! empty( $status['available'] ) ? '' : $message,
		);
	}

	public static function name( string $id, string $owner = '' ): string {
		return self::PROVIDERS[ $id ] ?? ( Evo_Support_AI_Endpoints::is( $id ) ? Evo_Support_AI_Endpoints::name( $id, $owner ) : $id );
	}

	public static function offers( string $id ): bool {
		return isset( self::PROVIDERS[ $id ] ) || Evo_Support_AI_Endpoints::is( $id );
	}

	public static function offered(): array {
		return array_merge( array_keys( self::PROVIDERS ), Evo_Support_AI_Endpoints::ids() );
	}

	public static function answers( string $provider, string $owner = '' ): bool {
		return '' !== self::key( $provider, $owner ) || Evo_Support_AI_Endpoints::keyless( $provider, $owner );
	}

	public static function provider( string $id, ?string $key = null, string $owner = '' ) {
		$ai = self::offers( $id ) ? self::ai() : null;
		if ( ! $ai ) {
			return null;
		}

		$key = $key ?? self::key( $id, $owner );
		if ( Evo_Support_AI_Endpoints::is( $id ) && ! Evo_Support_AI_Endpoints::own( $id, $owner ) ) {
			$owner = '';
		}
		if ( Evo_Support_AI_Endpoints::is( $id ) && ! $ai->endpoints( self::owner( $owner ) )->saved( $id ) ) {
			return null;
		}

		return $ai->provider( $id, $key, self::owner( $owner ) );
	}

	public static function run( string $provider, array $request, callable $on_text, ?callable $call_tool = null ) {
		$part = self::offers( $provider ) ? Evo_Support_AI_Part::get() : null;

		if ( null === $part ) {
			return self::error( 'request', self::status()['message'], array( 'usage' => self::no_usage() ) );
		}

		$owner          = (string) ( $request['owner'] ?? '' );
		$request['key'] = isset( $request['key'] ) ? (string) $request['key'] : self::key( $provider, $owner );
		if ( Evo_Support_AI_Endpoints::is( $provider ) && ! Evo_Support_AI_Endpoints::own( $provider, $owner ) ) {
			$owner = '';
		}
		$request['owner'] = self::owner( $owner );

		$answer = $part->run(
			array_merge(
				array(
					'max_tokens'   => self::MAX_TOKENS,
					'retry_delays' => self::RETRY_DELAYS,
				),
				$request,
				array(
					'provider' => $provider,
					'wait'     => self::$wait,
				)
			),
			$on_text,
			$call_tool
		);

		return is_wp_error( $answer ) ? self::error( self::kind( $answer ), $answer->get_error_message(), (array) $answer->get_error_data() ) : $answer;
	}

	public static function usage( array $cost ): array {
		$read  = max( 0, (int) ( $cost['cacheReadTokens'] ?? 0 ) );
		$write = max( 0, (int) ( $cost['cacheWriteTokens'] ?? 0 ) );

		return array(
			'input'       => max( 0, (int) ( $cost['promptTokens'] ?? 0 ) - $read - $write ),
			'output'      => max( 0, (int) ( $cost['outputTokens'] ?? 0 ) ),
			'cache_read'  => $read,
			'cache_write' => $write,
			'cost'        => isset( $cost['totalCost'] ) ? (float) $cost['totalCost'] : null,
		);
	}

	public static function no_usage(): array {
		return array(
			'input'       => 0,
			'output'      => 0,
			'cache_read'  => 0,
			'cache_write' => 0,
			'cost'        => 0.0,
		);
	}

	public static function error( string $kind, string $message, array $data = array() ): WP_Error {
		$kind = in_array( $kind, self::KINDS, true ) ? $kind : 'request';

		return new WP_Error( 'evo_support_ai_' . $kind, $message, array_merge( array( 'kind' => $kind ), $data ) );
	}

	public static function kind( WP_Error $error ): string {
		$code = (string) $error->get_error_code();

		foreach ( array( 'evo_support_ai_', 'wordplus_ai_' ) as $prefix ) {
			$kind = 0 === strpos( $code, $prefix ) ? substr( $code, strlen( $prefix ) ) : '';
			if ( in_array( $kind, self::KINDS, true ) ) {
				return $kind;
			}
		}

		return 'request';
	}

	public static function said( string $message ): string {
		$message = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $message ) ) );
		$message = (string) preg_replace( '/\b(sk-[A-Za-z0-9_*-]{6,}|AIza[A-Za-z0-9_-]{10,})/', '••••', $message );

		return '' === $message ? __( 'The provider gave no reason.', 'evo-support' ) : mb_substr( $message, 0, 300 );
	}

	public static function options( string $provider, ?array $account = null ): array {
		$instance = self::provider( $provider, '' );
		if ( null === $instance ) {
			return array();
		}

		$options = array();
		foreach ( (array) $instance->options( $account ?? self::models( $provider ) ) as $option ) {
			$value     = (string) $option['value'];
			$tier      = (string) $option['tier'];
			$label     = (string) $option['label'];
			$options[] = array(
				'value' => $value,
				'label' => '' !== $label && $label !== $value ? $label : self::tier_label( $provider, $tier ),
				'tier'  => $tier,
			);
		}

		return $options;
	}

	private static function tier_label( string $provider, string $tier ): string {
		return 'fast' === $tier
			/* translators: %s: the provider, such as OpenAI */
			? sprintf( __( 'The fast model of your %s account', 'evo-support' ), self::name( $provider ) )
			: __( 'The most capable one', 'evo-support' );
	}

	public static function model( string $provider, string $model ): string {
		if ( Evo_Support_AI_Endpoints::is( $provider ) ) {
			return '' !== $model && true === Evo_Support_AI_Endpoints::tools( $provider, $model ) ? $model : '';
		}

		if ( '' !== $model && self::may_answer( $provider, $model ) ) {
			return $model;
		}

		return (string) ( self::options( $provider )[0]['value'] ?? '' );
	}

	private static function may_answer( string $provider, string $model ): bool {
		$catalogue = self::ai() ? self::ai()->catalogue() : null;
		if ( Evo_Support_AI_Endpoints::not_chat( $model ) ) {
			return false;
		}
		if ( null === $catalogue || ! method_exists( $catalogue, 'suits_assistant' ) ) {
			return true;
		}

		$suits = $catalogue->suits_assistant( $provider, $model );
		if ( null !== $suits ) {
			return $suits;
		}
		foreach ( array_keys( self::PROVIDERS ) as $other ) {
			if ( $other !== $provider && null !== $catalogue->suits_assistant( $other, $model ) ) {
				return false;
			}
		}

		return true;
	}

	public static function account( string $provider, string $owner = '', bool $fresh = false ) {
		if ( ! isset( self::PROVIDERS[ $provider ] ) || '' === self::key( $provider, $owner ) ) {
			return null;
		}

		$instance = self::provider( $provider, null, $owner );
		if ( null === $instance ) {
			return null;
		}

		$models = $instance->models( $fresh ? array( 'fresh' => true ) : array() );
		if ( is_wp_error( $models ) ) {
			return $models;
		}

		$models = array_values( array_map( 'strval', (array) $models ) );
		if ( '' === $owner && $models !== (array) self::models( $provider ) ) {
			self::keep_models( $provider, $models );
		}

		return $models;
	}

	public static function listing( string $provider, array $chosen = array(), string $owner = '', $account = false ): array {
		if ( Evo_Support_AI_Endpoints::is( $provider ) ) {
			return array(
				'models' => self::catalogue_options( $provider, $chosen, null, $owner ),
				'notes'  => null,
			);
		}

		if ( false === $account ) {
			$account = self::account( $provider, $owner );
		}
		$error = '';
		if ( is_wp_error( $account ) ) {
			$error   = self::why( $provider, self::kind( $account ), self::said( $account->get_error_message() ) );
			$account = null;
		}

		return array(
			'models' => self::catalogue_options( $provider, $chosen, $account ),
			'notes'  => self::model_notes( $provider, $owner, $account, $error ),
		);
	}

	public static function model_notes( string $provider, string $owner = '', ?array $account = null, string $error = '' ): ?array {
		if ( Evo_Support_AI_Endpoints::is( $provider ) || ! isset( self::PROVIDERS[ $provider ] ) ) {
			return null;
		}

		return array(
			'key'     => '' !== self::key( $provider, $owner ),
			'account' => null !== $account,
			'other'   => count( self::others( $provider, $account ) ),
			'error'   => $error,
		);
	}

	public static function others( string $provider, ?array $account ): array {
		$ai = self::ai();
		if ( ! $ai || null === $account || ! method_exists( $ai->catalogue(), 'offered' ) ) {
			return array();
		}

		$others = (array) ( $ai->catalogue()->offered( $provider, $account )['others'] ?? array() );

		return array_values( array_filter( array_map( 'strval', $others ), static fn( $model ) => ! Evo_Support_AI_Endpoints::not_chat( $model ) ) );
	}

	public static function fast( string $provider ): ?array {
		$fast = (string) ( self::options( $provider )[0]['value'] ?? '' );

		return '' === $fast ? null : ( self::catalogue_options( $provider, array( $fast ) )[0] ?? null );
	}

	public static function own_price( string $provider, string $model ): ?array {
		$ai = self::ai();

		return $ai && method_exists( $ai, 'own_price' ) ? $ai->own_price( $provider, $model ) : null;
	}

	public static function with_own_price( array $entry, string $provider ): array {
		$own       = self::own_price( $provider, (string) $entry['value'] );
		$catalogue = $entry['price'];

		$entry['yours'] = null !== $own;
		if ( null !== $own ) {
			$entry['price']     = array(
				'input'      => (float) $own['input'],
				'output'     => (float) $own['output'],
				'cacheRead'  => (float) $own['cacheRead'],
				'cacheWrite' => (float) $own['cacheWrite'],
			);
			$entry['catalogue'] = is_array( $catalogue ) ? array(
				'input'  => (float) $catalogue['input'],
				'output' => (float) $catalogue['output'],
			) : null;
			$entry['long']      = null;
			$entry['next']      = null;
		}

		return $entry;
	}

	public static function catalogue_options( string $provider, array $chosen = array(), ?array $account = null, string $owner = '' ): array {
		if ( Evo_Support_AI_Endpoints::is( $provider ) ) {
			return Evo_Support_AI_Endpoints::options( $provider, $chosen, $owner );
		}

		$ai       = self::ai();
		$instance = $ai ? self::provider( $provider, '' ) : null;
		if ( null === $instance ) {
			return array();
		}

		$catalogue = $ai->catalogue();
		$other     = __( 'Other models', 'evo-support' );
		$listed    = array();
		$names = array();
		$tiers = array();
		$rest  = array();

		if ( null !== $account ) {
			if ( method_exists( $catalogue, 'offered' ) ) {
				$offered = $catalogue->offered( $provider, $account );
				$given  = array_merge( array_column( $offered['models'], 'value' ), array_map( 'strval', (array) $offered['others'] ) );
				$extras = array();
				foreach ( $account as $id ) {
					$id = strtolower( (string) $id );
					if ( '' === $id || in_array( $id, $given, true ) ) {
						continue;
					}
					$one = $catalogue->offered( $provider, array( $id ) )['models'][0] ?? null;
					if ( null !== $one ) {
						$extras[ (string) $one['key'] ][] = $id;
					}
				}

				foreach ( $offered['models'] as $model ) {
					$family = '' !== (string) $model['family'] ? (string) $model['family'] : $other;
					$name   = self::label( $provider, (string) $model['key'] );

					$listed[ (string) $model['value'] ] = $family;
					$names[ (string) $model['value'] ]  = $name;
					foreach ( $extras[ (string) $model['key'] ] ?? array() as $id ) {
						$listed[ $id ] = $family;
						/* translators: 1: a model, such as GPT-5.4 Mini, 2: the id of one of its versions, such as gpt-5.4-mini-2026-03-17 */
						$names[ $id ] = sprintf( __( '%1$s, %2$s', 'evo-support' ), $name, $id );
					}
				}
			} else {
				foreach ( $account as $model ) {
					$listed[ (string) $model ] = $other;
				}
			}

			$recommended = __( 'Recommended', 'evo-support' );
			foreach ( self::options( $provider, $account ) as $option ) {
				if ( isset( $listed[ $option['value'] ] ) ) {
					$tiers[ $option['value'] ] = array_merge( $option, array( 'label' => $names[ $option['value'] ] ?? self::label( $provider, (string) $option['value'] ), 'group' => $recommended ) );
				}
			}

			$families = array();
			foreach ( $listed as $model => $family ) {
				if ( ! isset( $tiers[ $model ] ) ) {
					$families[ $family ][] = array(
						'value' => (string) $model,
						'label' => $names[ $model ] ?? self::label( $provider, (string) $model ),
						'tier'  => '',
						'group' => $family,
					);
				}
			}
			if ( isset( $families[ $other ] ) ) {
				$last = $families[ $other ];
				unset( $families[ $other ] );
				$families[ $other ] = $last;
			}
			$rest = array_merge( array(), ...array_values( $families ) );

			foreach ( self::others( $provider, $account ) as $model ) {
				$listed[ $model ] = $other;
				$rest[]           = array(
					'value'   => $model,
					'label'   => self::label( $provider, $model ),
					'tier'    => '',
					'group'   => $other,
					'unknown' => true,
				);
			}
		}

		foreach ( $chosen as $model ) {
			$model = (string) $model;
			if ( '' !== $model && ! isset( $tiers[ $model ] ) && ! isset( $listed[ $model ] ) && ! in_array( $model, array_column( $rest, 'value' ), true ) ) {
				$rest[] = array(
					'value'   => $model,
					'label'   => self::label( $provider, $model ),
					'tier'    => '',
					'group'   => null === $account ? '' : __( 'Chosen before', 'evo-support' ),
					'unknown' => method_exists( $catalogue, 'suits_assistant' ) && null === $catalogue->suits_assistant( $provider, $model ),
				);
			}
		}

		$out    = array();
		$today  = gmdate( 'Y-m-d' );
		$models = (array) ( $catalogue->data()['providers'][ $provider ]['models'] ?? array() );

		foreach ( array_merge( array_values( $tiers ), $rest ) as $option ) {
			$model = (string) $option['value'];
			$price = $catalogue->price( $provider, $model );
			$key   = $catalogue->key( $provider, $model, 'price' );
			$long  = is_array( $price ) && isset( $price['long'] ) ? $price['long'] : null;
			$next  = null;

			foreach ( null !== $key ? (array) ( $models[ $key ]['changes'] ?? array() ) : array() as $change ) {
				if ( (string) $change['from'] > $today ) {
					$next = array(
						'from'   => (string) $change['from'],
						'input'  => (float) $change['price']['input'],
						'output' => (float) $change['price']['output'],
					);
					break;
				}
			}

			$rules = (array) $instance->input_rules( $model );
			$entry = array(
				'value'  => $model,
				'label'  => (string) $option['label'],
				'tier'   => (string) $option['tier'],
				'group'  => (string) $option['group'],
				'price'  => is_array( $price ) ? array(
					'input'      => (float) $price['input'],
					'output'     => (float) $price['output'],
					'cacheRead'  => (float) ( $price['cacheRead'] ?? $price['input'] ),
					'cacheWrite' => (float) ( $price['cacheWrite'] ?? $price['input'] ),
				) : null,
				'long'   => is_array( $long ) ? array(
					'over'   => (int) $long['over'],
					'input'  => (float) $long['input'],
					'output' => (float) $long['output'],
				) : null,
				'next'   => $next,
				'images' => ! empty( $rules['images'] ),
			);
			if ( ! empty( $option['unknown'] ) ) {
				$entry['unknown'] = true;
			}

			$out[] = self::with_own_price( $entry, $provider );
		}

		return $out;
	}

	public static function label( string $provider, string $model ): string {
		$ai    = self::ai();
		$label = $ai ? (string) $ai->catalogue()->label( $provider, $model ) : $model;
		if ( $label !== $model ) {
			return $label;
		}

		$words = static function ( string $rest ): string {
			return '' === $rest ? '' : ' ' . ucwords( str_replace( '-', ' ', $rest ) );
		};
		if ( preg_match( '/^gpt-(\d[\d.]*o?)((?:-[a-z]+)*)$/', $model, $m ) ) {
			return 'GPT-' . $m[1] . $words( ltrim( $m[2], '-' ) );
		}
		if ( preg_match( '/^gemini-(\d[\d.]*)((?:-[a-z]+)*)$/', $model, $m ) ) {
			return 'Gemini ' . $m[1] . $words( ltrim( $m[2], '-' ) );
		}

		return $model;
	}

	public static function input_rules( string $provider, string $model ): array {
		$instance = self::ai() ? self::provider( $provider, '' ) : null;

		return null === $instance ? array() : (array) $instance->input_rules( $model );
	}

	public static function has( string $provider ): bool {
		return in_array( $provider, (array) get_option( self::SET, array() ), true );
	}

	public static function key( string $provider, string $owner = '' ): string {
		$ai = self::ai();

		return $ai ? (string) $ai->keys()->own( $provider, self::owner( $owner ) ) : '';
	}

	public static function forget_owner( string $owner ): void {
		$ai = self::ai();
		if ( $ai ) {
			$ai->keys()->forget_owner( $owner );
			if ( method_exists( $ai, 'forget_owner' ) ) {
				$ai->forget_owner( $owner );
			}
			return;
		}

		$all = get_option( 'wordplus_ai_keys', null );
		if ( is_array( $all ) && isset( $all['owners'][ $owner ] ) ) {
			unset( $all['owners'][ $owner ] );
			update_option( 'wordplus_ai_keys', $all, false );
		}
		$endpoints = get_option( 'wordplus_ai_owner_endpoints', null );
		if ( is_array( $endpoints ) && isset( $endpoints[ $owner ] ) ) {
			unset( $endpoints[ $owner ] );
			update_option( 'wordplus_ai_owner_endpoints', $endpoints, false );
		}
	}

	public static function save( string $provider, string $key, array $check, string $owner = '' ): void {
		$ai = self::ai();
		if ( ! $ai ) {
			return;
		}

		$ai->keys()->save(
			$provider,
			$key,
			self::owner( $owner ),
			array(
				'working' => ! empty( $check['working'] ),
				'kind'    => (string) ( $check['kind'] ?? '' ),
				'said'    => (string) ( $check['said'] ?? '' ),
				'by'      => self::BY,
			)
		);
		self::sync();
	}

	public static function mark( string $provider, bool $working, string $kind = '', string $said = '', string $owner = '' ): void {
		$ai = self::ai();
		if ( $ai ) {
			$ai->keys()->mark( $provider, $working, $kind, $said, self::owner( $owner ) );
		}
	}

	public static function remove( string $provider, string $owner = '' ): void {
		$ai = self::ai();
		if ( $ai ) {
			$ai->keys()->remove( $provider, self::owner( $owner ) );
		}
		if ( '' === $owner ) {
			$models = get_option( self::MODELS, array() );
			if ( is_array( $models ) && isset( $models[ $provider ] ) ) {
				unset( $models[ $provider ] );
				update_option( self::MODELS, $models, false );
			}
		}
		self::sync();
	}

	public static function present( string $provider, string $owner = '' ): array {
		$ai  = self::ai();
		$key = $ai ? (array) $ai->keys()->present( $provider, self::owner( $owner ) ) : array();

		if ( empty( $key['set'] ) ) {
			return array(
				'set'     => false,
				'end'     => '',
				'working' => false,
				'error'   => '',
			);
		}

		$working = ! empty( $key['working'] );

		return array(
			'set'     => true,
			'end'     => (string) ( $key['end'] ?? '' ),
			'working' => $working,
			'error'   => $working ? '' : self::why( $provider, (string) ( $key['kind'] ?? '' ), (string) ( $key['said'] ?? '' ) ),
		);
	}

	public static function why( string $provider, string $kind, string $said = '' ): string {
		$name = self::name( $provider );

		switch ( $kind ) {
			case 'key':
				/* translators: %s: the provider, such as Anthropic */
				return sprintf( __( '%s refused this key. Check it in your account with them, or make a new one.', 'evo-support' ), $name );
			case 'quota':
			case 'rate':
				/* translators: %s: the provider, such as Anthropic */
				return sprintf( __( 'The key works, but your %s account has no credit left or reached its limit.', 'evo-support' ), $name );
			case 'down':
				/* translators: %s: the provider, such as Anthropic */
				return sprintf( __( '%s did not answer, so the key could not be checked. It is saved, and checked again with the next chat.', 'evo-support' ), $name );
			case 'model':
				/* translators: %s: the provider, such as Anthropic */
				return sprintf( __( 'Your %s account does not have the model chosen. Pick another one.', 'evo-support' ), $name );
		}

		return '' !== $said
			/* translators: 1: the provider, such as Anthropic, 2: what it said */
			? sprintf( __( '%1$s did not take this key: %2$s', 'evo-support' ), $name, $said )
			/* translators: %s: the provider, such as Anthropic */
			: sprintf( __( '%s did not take this key.', 'evo-support' ), $name );
	}

	public static function models( string $provider ): ?array {
		$all    = get_option( self::MODELS, array() );
		$models = is_array( $all ) && isset( $all[ $provider ] ) && is_array( $all[ $provider ] ) ? array_values( array_map( 'strval', $all[ $provider ] ) ) : null;

		return ! empty( $models ) ? $models : null;
	}

	public static function keep_models( string $provider, array $models ): void {
		$all              = get_option( self::MODELS, array() );
		$all              = is_array( $all ) ? $all : array();
		$all[ $provider ] = array_values( array_map( 'strval', $models ) );
		update_option( self::MODELS, $all, false );
	}

	public static function sync(): void {
		$ai = self::ai();
		if ( ! $ai ) {
			return;
		}

		$have = array();
		foreach ( array_keys( self::PROVIDERS ) as $provider ) {
			if ( '' !== self::key( $provider ) ) {
				$have[] = $provider;
			}
		}

		update_option( self::SET, array_values( array_unique( array_merge( $have, Evo_Support_AI_Endpoints::answering() ) ) ), true );
	}

	public static function own_keys(): bool {
		$ai = self::ai();
		if ( ! $ai ) {
			return false;
		}

		$all    = get_option( 'wordplus_ai_keys', array() );
		$site   = is_array( $all ) && is_array( $all['site'] ?? null ) ? $all['site'] : array();
		$models = is_array( $all ) && is_array( $all['models'] ?? null ) ? $all['models'] : array();
		$by     = array( self::BY, 'evo-support', 'live-support' );

		foreach ( $site as $provider => $entry ) {
			$provider = (string) $provider;
			if ( ! is_array( $entry ) || empty( $entry['key'] ) || ! in_array( (string) ( $entry['by'] ?? '' ), $by, true ) || '' !== self::key( $provider ) ) {
				continue;
			}

			$plain = (string) WordPlus_SDK_AI_Keys::open( (string) $entry['key'] );
			if ( '' === $plain || ! $ai->keys()->save(
				$provider,
				$plain,
				self::OWNER,
				array(
					'working' => ! empty( $entry['working'] ),
					'kind'    => (string) ( $entry['kind'] ?? '' ),
					'said'    => (string) ( $entry['said'] ?? '' ),
					'by'      => self::BY,
				)
			) ) {
				continue;
			}

			if ( null === self::models( $provider ) && ! empty( $models[ $provider ] ) && is_array( $models[ $provider ] ) ) {
				self::keep_models( $provider, $models[ $provider ] );
			}
		}

		$endpoints = get_option( 'wordplus_ai_endpoints', array() );
		if ( is_array( $endpoints ) && ! empty( $endpoints ) ) {
			$owners = get_option( 'wordplus_ai_owner_endpoints', array() );
			$owners = is_array( $owners ) ? $owners : array();
			$mine   = is_array( $owners[ self::OWNER ] ?? null ) ? $owners[ self::OWNER ] : array();
			foreach ( $endpoints as $id => $endpoint ) {
				if ( ! isset( $mine[ $id ] ) && is_array( $endpoint ) ) {
					$mine[ $id ] = $endpoint;
				}
			}
			$owners[ self::OWNER ] = $mine;
			update_option( 'wordplus_ai_owner_endpoints', $owners, false );
			$ai->endpoints( self::OWNER )->forget();
		}

		$ai->keys()->forget();
		self::sync();

		return true;
	}

	public static function move_keys(): bool {
		$old = get_option( self::OLD_KEYS, null );
		if ( null === $old ) {
			delete_option( self::OLD_MODELS );
			return true;
		}

		$ai = self::ai();
		if ( ! $ai ) {
			return false;
		}

		$keys   = $ai->keys();
		$models = get_option( self::OLD_MODELS, array() );
		$models = is_array( $models ) ? $models : array();

		foreach ( is_array( $old ) ? $old : array() as $provider => $entry ) {
			$provider = (string) $provider;
			if ( ! isset( self::PROVIDERS[ $provider ] ) || ! is_array( $entry ) || empty( $entry['key'] ) ) {
				continue;
			}

			$moved = $keys->import(
				$provider,
				(string) $entry['key'],
				self::LABEL,
				self::OWNER,
				array(
					'working' => ! empty( $entry['working'] ),
					'kind'    => (string) ( $entry['kind'] ?? '' ),
					'said'    => (string) ( $entry['said'] ?? '' ),
					'by'      => self::BY,
				)
			);

			if ( $moved && null === self::models( $provider ) && ! empty( $models[ $provider ] ) && is_array( $models[ $provider ] ) ) {
				self::keep_models( $provider, $models[ $provider ] );
			}
		}

		delete_option( self::OLD_KEYS );
		delete_option( self::OLD_MODELS );
		self::sync();

		return true;
	}

	public static function prices(): ?array {
		$ai = self::ai();
		if ( ! $ai ) {
			return null;
		}

		$state = (array) $ai->prices()->state();
		$data  = (array) $ai->catalogue()->data();
		$pages = array();
		foreach ( array_keys( self::PROVIDERS ) as $provider ) {
			$pages[ $provider ] = esc_url_raw( (string) ( $data['providers'][ $provider ]['sources'][0] ?? '' ) );
		}

		return (array) apply_filters(
			'evo_support_ai_prices',
			array(
				'updated' => (string) ( $state['updated'] ?? '' ),
				'source'  => (string) ( $state['source'] ?? 'shipped' ),
				'checked' => (int) ( $state['checked'] ?? 0 ),
				'error'   => (string) ( $state['error'] ?? '' ),
				'pages'   => $pages,
			)
		);
	}

	public static function check_prices(): ?array {
		$ai = self::ai();
		if ( ! $ai ) {
			return null;
		}

		$before = $ai->catalogue();
		Evo_Support_AI_Usage::$recounted = array();
		$state = (array) $ai->prices()->check();
		$newer = ! empty( $state['newer'] );

		$changes = array();
		if ( $newer ) {
			Evo_Support_AI_Usage::recount();
			$changes = method_exists( 'WordPlus_SDK_AI_Catalogue', 'changes' ) ? WordPlus_SDK_AI_Catalogue::changes( $before, $ai->catalogue() ) : array();
		}

		foreach ( $changes as $index => $change ) {
			$since = '';
			foreach ( Evo_Support_AI_Usage::$recounted as $row ) {
				if ( $row['provider'] === $change['provider'] && WordPlus_SDK_AI_Catalogue::matches( $row['model'], (string) $change['model'] ) && ( '' === $since || $row['day'] < $since ) ) {
					$since = $row['day'];
				}
			}
			$changes[ $index ]['since'] = $since;
		}

		return array_merge(
			(array) self::prices(),
			array(
				'newer'   => $newer,
				'changes' => array_values( $changes ),
			)
		);
	}

	public static function prices_updated(): void {
		Evo_Support_AI_Usage::recount();
	}

	public static function init(): void {
		add_action( 'wordplus_ai_prices_updated', array( __CLASS__, 'prices_updated' ) );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_AI', 'init' ) );
