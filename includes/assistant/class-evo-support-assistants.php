<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Assistants {

	const POST_TYPE = 'evo_support_bot';

	const META = '_evo_support_bot';

	const INDEX = 'evo_support_assistants';

	const MADE = 'evo_support_assistants_made';

	const OWNER = 'wordplus-support:assistant:';

	const HANDOVER = array( 'asks', 'noanswer', 'upset', 'limit' );

	const TONES   = array( 'friendly', 'neutral', 'formal' );
	const LENGTHS = array( 'short', 'standard', 'detailed' );

	const WHEN = array( 'first', 'away', 'late' );

	const MOST_WAIT = 60;

	const SENSITIVE = array( 'health', 'legal', 'payment', 'privacy' );

	const MOST_AFTER = 20;

	const MAX_TOPICS    = 20;
	const MAX_LANGUAGES = 10;
	const MAX_LINE      = 120;

	const MAX_WORDS = 500;

	const PRICES = array( 'input', 'output', 'cacheRead', 'cacheWrite' );

	const PLACEHOLDERS = array( '{first name}', '{website}', '{department}', '{page}' );

	const MAX_INSTRUCTIONS = 4000;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'deleted_post', array( __CLASS__, 'deleted' ), 10, 2 );
	}

	public static function register(): void {
		if ( post_type_exists( self::POST_TYPE ) ) {
			return;
		}

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'           => array(
					'name'          => __( 'AI assistants', 'evo-support' ),
					'singular_name' => __( 'AI assistant', 'evo-support' ),
				),
				'public'           => false,
				'show_ui'          => false,
				'show_in_rest'     => false,
				'rewrite'          => false,
				'query_var'        => false,
				'can_export'       => true,
				'delete_with_user' => false,
				'supports'         => array( 'title', 'thumbnail' ),
			)
		);
	}

	public static function defaults(): array {
		return array(
			'instructions' => '',
			'provider'     => 'anthropic',
			'key'          => 'site',
			'model'        => '',
			'prices'       => array_fill_keys( self::PRICES, 0.0 ),
			'handover'     => array( 'asks', 'noanswer', 'upset' ),
			'lookup'       => array( 'knowledge', 'orders', 'products' ),
			'tools'        => array(),
			'photos'       => false,
			'move'         => true,
			'paused'       => false,
			'cap'          => 0.0,
			'connection'   => '',
			'greeting'     => '',
			'tone'         => 'friendly',
			'length'       => 'short',
			'languages'    => array(
				'mode' => 'visitor',
				'list' => array(),
			),
			'when'         => 'first',
			'wait'         => 3,
			'after'        => 4,
			'topics'       => array(),
			'sensitive'    => self::SENSITIVE,
			'fallback'     => '',
			'disclose'     => array(
				'on'    => true,
				'place' => 'top',
				'words' => '',
			),
		);
	}

	public static function get( int $id ): ?array {
		$records = Evo_Support_AI_Part::records();

		return $records ? self::named( $records->get( $id ) ) : null;
	}

	public static function all(): array {
		$records = Evo_Support_AI_Part::records();

		return $records ? array_values( array_filter( array_map( array( __CLASS__, 'named' ), $records->all() ) ) ) : array();
	}

	private static function named( ?array $bot ): ?array {
		if ( null === $bot ) {
			return null;
		}

		$post        = get_post( (int) $bot['id'] );
		$bot['name'] = self::name_of( $post instanceof WP_Post ? (string) $post->post_title : '' );

		return $bot;
	}

	public static function name_of( string $name ): string {
		$name = trim( $name );

		return '' !== $name ? $name : __( 'Assistant', 'evo-support' );
	}

	public static function owner( int $id ): string {
		return self::OWNER . $id;
	}

	public static function photo_url( int $attachment ): string {
		return $attachment > 0 ? (string) wp_get_attachment_image_url( $attachment, array( 96, 96 ) ) : '';
	}

	public static function index(): array {
		$index = get_option( self::INDEX, array() );

		return is_array( $index ) ? $index : array();
	}

	public static function reindex(): void {
		$index = array();

		foreach ( self::all() as $bot ) {
			$connection          = Evo_Support_AI_Connections::of( $bot );
			$index[ $bot['id'] ] = array(
				'name'       => $bot['name'],
				'photo'      => self::photo_url( $bot['photo'] ),
				'provider'   => $bot['provider'],
				'own'        => 'own' === $bot['key'],
				'ownKey'     => 'own' === $bot['key'] && Evo_Support_AI::answers( (string) $bot['provider'], self::owner( (int) $bot['id'] ) ),
				'paused'     => (bool) $bot['paused'],
				'connection' => $connection && ! $connection['main'] ? (string) $connection['id'] : '',
				'connKey'    => $connection && ! $connection['main'] && Evo_Support_AI_Connections::ready( $connection ),
				'greeting'   => (string) $bot['greeting'],
				'when'       => (string) $bot['when'],
				'wait'       => (int) ( $bot['wait'] ?? 3 ),
				'capped'     => Evo_Support_AI_Caps::capped_month( $bot ),
			);
		}

		update_option( self::INDEX, $index, true );
	}

	public static function deleted( $id, $post = null ): void {
		if ( $post instanceof WP_Post && self::POST_TYPE === $post->post_type && isset( self::index()[ (int) $id ] ) ) {
			self::reindex();
		}
	}

	public static function of_department( int $department ): ?array {
		$found = Evo_Support_Departments::get( $department );
		$id    = $found ? (int) $found['assistant'] : 0;
		$index = self::index();

		return isset( $index[ $id ] ) ? array_merge( $index[ $id ], array( 'id' => $id ) ) : null;
	}

	public static function for_chat( ?array $row = null ): ?array {
		$department = (int) ( $row['department'] ?? 0 );
		$found      = self::of_department( $department > 0 ? $department : Evo_Support_Offers::start() );
		$id         = $found ? (int) $found['id'] : 0;

		$id    = (int) apply_filters( 'evo_support_chat_assistant', $id, $row );
		$index = self::index();

		return isset( $index[ $id ] ) ? array_merge( $index[ $id ], array( 'id' => $id ) ) : null;
	}

	public static function keyed( array $card ): bool {
		if ( ! empty( $card['own'] ) ) {
			return ! empty( $card['ownKey'] );
		}
		if ( '' !== (string) ( $card['connection'] ?? '' ) ) {
			return ! empty( $card['connKey'] );
		}

		return Evo_Support_AI::has( (string) ( $card['provider'] ?? '' ) );
	}

	public static function signature( int $id ): array {
		$card = self::index()[ $id ] ?? null;

		return array(
			'name'  => $card ? (string) $card['name'] : self::name_of( '' ),
			'photo' => $card ? (string) $card['photo'] : '',
		);
	}

	public static function create( string $name, int $from = 0, ?string $connection = null, array $departments = array() ) {
		$id = self::create_from( $name, $from );
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		if ( null !== $connection && '' !== $connection ) {
			self::save( $id, array( 'connection' => $connection ) );
		}
		if ( ! empty( $departments ) ) {
			self::answer_in( $id, $departments );
		}

		return $id;
	}

	public static function answer_in( int $id, array $departments ): array {
		$wanted = array_values( array_unique( array_filter( array_map( 'intval', $departments ) ) ) );

		foreach ( Evo_Support_Departments::all() as $department ) {
			$has  = (int) $department['assistant'] === $id;
			$want = in_array( (int) $department['id'], $wanted, true );
			if ( $want && ! $has ) {
				Evo_Support_Departments::save( (int) $department['id'], array( 'assistant' => $id ) );
			} elseif ( $has && ! $want ) {
				Evo_Support_Departments::save( (int) $department['id'], array( 'assistant' => 0 ) );
			}
		}

		return array_map(
			static function ( $department ) {
				return (int) $department['id'];
			},
			Evo_Support_Departments::with_assistant( $id )
		);
	}

	private static function create_from( string $name, int $from = 0 ) {
		$name = trim( sanitize_text_field( $name ) );
		if ( '' === $name ) {
			return new WP_Error( 'evo_support_assistant_name', __( 'Give the assistant a name.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$settings = self::defaults();
		$source   = $from > 0 ? self::get( $from ) : null;

		if ( $from > 0 && null === $source ) {
			return new WP_Error( 'evo_support_assistant_missing', __( 'That assistant is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		if ( $source ) {
			foreach ( array( 'instructions', 'provider', 'connection', 'model', 'prices', 'handover', 'lookup', 'tools', 'photos', 'move', 'tone', 'length', 'languages', 'when', 'wait', 'after', 'topics', 'sensitive', 'fallback', 'disclose' ) as $key ) {
				$settings[ $key ] = $source[ $key ];
			}
		} else {
			$settings['provider'] = self::first_provider();
		}

		return self::insert( $name, $settings );
	}

	public static function first_provider(): string {
		$set = Evo_Support_AI_Connections::all();
		if ( ! empty( $set ) ) {
			return (string) $set[0]['provider'];
		}

		foreach ( array( 'anthropic', 'openai', 'gemini' ) as $provider ) {
			if ( Evo_Support_AI::has( $provider ) ) {
				return $provider;
			}
		}

		return 'anthropic';
	}

	private static function insert( string $name, array $settings ) {
		$records = Evo_Support_AI_Part::records();
		if ( null === $records ) {
			return new WP_Error( 'evo_support_ai_unavailable', Evo_Support_AI::status()['message'], array( 'status' => 503 ) );
		}

		self::register();
		$id = $records->insert( $name, $settings );

		if ( ! is_wp_error( $id ) ) {
			self::reindex();
		}

		return $id;
	}

	public static function save( int $id, array $fields ) {
		$bot = self::get( $id );
		if ( null === $bot ) {
			return new WP_Error( 'evo_support_assistant_missing', __( 'That assistant is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		if ( array_key_exists( 'name', $fields ) && '' === trim( sanitize_text_field( (string) $fields['name'] ) ) ) {
			return new WP_Error( 'evo_support_assistant_name', __( 'Give the assistant a name.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$saved = Evo_Support_AI_Part::records()->save( $id, $fields );
		self::reindex();
		if ( array_key_exists( 'cap', $fields ) ) {
			Evo_Support_AI_Caps::check( $id );
		}

		return is_wp_error( $saved ) ? $saved : (array) self::get( $id );
	}

	public static function remove( int $id ): bool {
		$bot = self::get( $id );
		if ( null === $bot ) {
			return false;
		}

		Evo_Support_Departments::assistant_removed( $id );
		Evo_Support_Fast_Replies::assistant_removed( $id );
		Evo_Support_AI_Part::records()->remove( $id );
		self::reindex();

		return true;
	}

	public static function check( array $given, array $current ): array {
		$records = Evo_Support_AI_Part::records();
		if ( null === $records ) {
			return array_merge( self::defaults(), array_intersect_key( $current, self::defaults() ) );
		}

		return $records->check( $given, $current );
	}

	public static function check_own( array $given, array $current, array $out ): array {
		if ( isset( $given['handover'] ) && is_array( $given['handover'] ) ) {
			$out['handover'] = array_values( array_intersect( self::HANDOVER, array_map( 'strval', $given['handover'] ) ) );
		}
		if ( array_key_exists( 'move', $given ) ) {
			$out['move'] = (bool) $given['move'];
		}

		if ( array_key_exists( 'cap', $given ) ) {
			$out['cap'] = is_numeric( $given['cap'] ) ? round( max( 0.0, min( 100000.0, (float) $given['cap'] ) ), 2 ) : 0.0;
		}

		if ( array_key_exists( 'connection', $given ) ) {
			$connection = '' !== (string) $given['connection'] ? Evo_Support_AI_Connections::get( (string) $given['connection'] ) : null;
			if ( null !== $connection ) {
				$out['connection'] = $connection['main'] ? '' : (string) $connection['id'];
				if ( $out['provider'] !== $connection['provider'] ) {
					$out['provider'] = (string) $connection['provider'];
					$out['model']    = array_key_exists( 'model', $given ) ? $out['model'] : '';
				}
				$out['key'] = 'site';
			} else {
				$out['connection'] = '';
			}
		} elseif ( isset( $out['connection'] ) && '' !== (string) $out['connection'] ) {
			$kept = Evo_Support_AI_Connections::get( (string) $out['connection'] );
			if ( null === $kept || $kept['provider'] !== $out['provider'] ) {
				$out['connection'] = '';
			}
		}

		foreach ( array( 'greeting', 'fallback' ) as $field ) {
			if ( array_key_exists( $field, $given ) ) {
				$out[ $field ] = mb_substr( trim( sanitize_textarea_field( (string) $given[ $field ] ) ), 0, self::MAX_WORDS );
			}
		}
		if ( isset( $given['tone'] ) && in_array( (string) $given['tone'], self::TONES, true ) ) {
			$out['tone'] = (string) $given['tone'];
		}
		if ( isset( $given['length'] ) && in_array( (string) $given['length'], self::LENGTHS, true ) ) {
			$out['length'] = (string) $given['length'];
		}
		if ( isset( $given['when'] ) && in_array( (string) $given['when'], self::WHEN, true ) ) {
			$out['when'] = (string) $given['when'];
		}
		if ( array_key_exists( 'after', $given ) && is_numeric( $given['after'] ) ) {
			$out['after'] = max( 1, min( self::MOST_AFTER, (int) $given['after'] ) );
		}
		if ( array_key_exists( 'wait', $given ) && is_numeric( $given['wait'] ) ) {
			$out['wait'] = max( 1, min( self::MOST_WAIT, (int) $given['wait'] ) );
		}
		if ( isset( $given['languages'] ) && is_array( $given['languages'] ) ) {
			$languages         = $given['languages'];
			$out['languages'] = array(
				'mode' => 'only' === ( $languages['mode'] ?? '' ) ? 'only' : 'visitor',
				'list' => self::lines( (array) ( $languages['list'] ?? array() ), self::MAX_LANGUAGES ),
			);
			if ( empty( $out['languages']['list'] ) ) {
				$out['languages']['mode'] = 'visitor';
			}
		}
		if ( isset( $given['topics'] ) && is_array( $given['topics'] ) ) {
			$out['topics'] = self::lines( $given['topics'], self::MAX_TOPICS );
		}
		if ( isset( $given['sensitive'] ) && is_array( $given['sensitive'] ) ) {
			$out['sensitive'] = array_values( array_intersect( self::SENSITIVE, array_map( 'strval', $given['sensitive'] ) ) );
		}
		if ( isset( $given['disclose'] ) && is_array( $given['disclose'] ) ) {
			$was             = is_array( $current['disclose'] ?? null ) ? $current['disclose'] : self::defaults()['disclose'];
			$disclose        = $given['disclose'];
			$out['disclose'] = array(
				'on'    => array_key_exists( 'on', $disclose ) ? (bool) $disclose['on'] : (bool) ( $was['on'] ?? true ),
				'place' => in_array( (string) ( $disclose['place'] ?? $was['place'] ?? 'top' ), array( 'top', 'bottom' ), true ) ? (string) ( $disclose['place'] ?? $was['place'] ?? 'top' ) : 'top',
				'words' => array_key_exists( 'words', $disclose ) ? mb_substr( trim( sanitize_textarea_field( (string) $disclose['words'] ) ), 0, self::MAX_WORDS ) : (string) ( $was['words'] ?? '' ),
			);
		}

		return $out;
	}

	private static function lines( array $given, int $most ): array {
		$out = array();
		foreach ( $given as $line ) {
			$line = is_scalar( $line ) ? mb_substr( trim( sanitize_text_field( (string) $line ) ), 0, self::MAX_LINE ) : '';
			if ( '' !== $line && ! in_array( $line, $out, true ) ) {
				$out[] = $line;
			}
		}

		return array_slice( $out, 0, $most );
	}


	public static function has_prices( array $bot ): bool {
		$prices = (array) ( $bot['prices'] ?? array() );

		return (float) ( $prices['input'] ?? 0 ) > 0 || (float) ( $prices['output'] ?? 0 ) > 0;
	}

	public static function instructions( array $bot, ?array $row, ?array $visitor ): string {
		$text = trim( (string) ( $bot['instructions'] ?? '' ) );
		if ( '' === $text ) {
			return '';
		}

		$name  = $visitor ? trim( (string) $visitor['name'] ) : '';
		$first = '' !== $name ? (string) preg_split( '/\s+/', $name )[0] : 'the visitor';
		$page  = $row && '' !== trim( (string) $row['page_title'] ) ? trim( (string) $row['page_title'] ) : ( $row && '' !== (string) $row['page_url'] ? (string) $row['page_url'] : 'the site' );

		return strtr(
			$text,
			array(
				'{first name}' => $first,
				'{website}'    => Evo_Support_AI_Tools::site(),
				'{department}' => $row ? Evo_Support_Departments::label( (int) ( $row['department'] ?? 0 ) )['name'] : '',
				'{page}'       => $page,
			)
		);
	}

	public static function lookups(): array {
		$list = array(
			array(
				'value' => 'knowledge',
				'label' => __( 'Your knowledge base', 'evo-support' ),
				'hint'  => '',
				'group' => 'site',
			),
		);

		if ( class_exists( 'Evo_Support_Integrations' ) ) {
			foreach ( Evo_Support_Integrations::lookups() as $lookup ) {
				$list[] = array_merge( $lookup, array( 'group' => 'integrations' ) );
			}
		}

		$list = apply_filters( 'evo_support_assistant_lookups', $list );

		$out  = array();
		$seen = array();
		foreach ( is_array( $list ) ? $list : array() as $lookup ) {
			$value = is_array( $lookup ) ? sanitize_key( (string) ( $lookup['value'] ?? '' ) ) : '';
			if ( '' === $value || isset( $seen[ $value ] ) ) {
				continue;
			}
			$seen[ $value ] = true;
			$out[]          = array(
				'value' => $value,
				'label' => wp_strip_all_tags( (string) ( $lookup['label'] ?? $value ) ),
				'hint'  => wp_strip_all_tags( (string) ( $lookup['hint'] ?? '' ) ),
				'group' => sanitize_key( (string) ( $lookup['group'] ?? 'integrations' ) ),
			);
		}

		return $out;
	}

	public static function upgrade(): void {
		global $wpdb;

		if ( get_option( self::MADE ) || ! did_action( 'init' ) ) {
			return;
		}

		self::register();

		$saved = get_option( Evo_Support_Settings::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$first = self::all();

		if ( empty( $first ) ) {
			$settings = self::defaults();
			if ( isset( $saved['provider'] ) && isset( Evo_Support_AI::PROVIDERS[ (string) $saved['provider'] ] ) ) {
				$settings['provider'] = (string) $saved['provider'];
			}
			foreach ( array( 'model', 'handover', 'lookup' ) as $key ) {
				if ( isset( $saved[ $key ] ) ) {
					$settings[ $key ] = $saved[ $key ];
				}
			}

			$id = self::insert( isset( $saved['botName'] ) ? trim( (string) $saved['botName'] ) : '', $settings );
			if ( is_wp_error( $id ) ) {
				return;
			}
		} else {
			$id = (int) $first[0]['id'];
		}

		$log           = Evo_Support_AI_Usage::table();
		$conversations = Evo_Support_Schema::table( 'conversations' );
		$messages      = Evo_Support_Schema::table( 'messages' );

		if ( self::has_column( $log, 'assistant' ) ) {
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET assistant = %d WHERE assistant = 0", $log, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
		if ( self::has_column( $conversations, 'assistant' ) ) {
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET assistant = %d WHERE assistant = 0 AND ( bot_answers > 0 OR id IN ( SELECT conversation FROM %i WHERE author_type = 'bot' ) )", $conversations, $id, $messages ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET author = %d WHERE author_type = 'bot' AND author = 0", $messages, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( array( 'botName', 'provider', 'model', 'handover', 'lookup' ) as $key ) {
			unset( $saved[ $key ] );
		}
		$saved['assistant'] = $id;
		update_option( Evo_Support_Settings::OPTION, $saved, false );

		update_option( self::MADE, 1, false );
		self::reindex();
	}

	public static function has_column( string $table, string $column ): bool {
		global $wpdb;

		return ! empty( $wpdb->get_results( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, $column ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function uninstall(): void {
		$ids = get_posts(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => array_values( get_post_stati() ),
				'fields'      => 'ids',
				'numberposts' => -1,
			)
		);
		foreach ( (array) $ids as $id ) {
			Evo_Support_AI::forget_owner( self::owner( (int) $id ) );
			wp_delete_post( (int) $id, true );
		}

		delete_option( self::INDEX );
		delete_option( self::MADE );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Assistants', 'init' ) );
add_action( 'evo_support_uninstall', array( 'Evo_Support_Assistants', 'uninstall' ) );
