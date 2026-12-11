<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Integrations {

	const PARTS = array( 'cards', 'account', 'orders', 'fill', 'cart', 'tools', 'knowledge', 'conditions', 'pages', 'facts' );

	const CONTROLLED = array( 'cards', 'account', 'orders', 'fill', 'cart', 'tools', 'knowledge' );

	const TONES = array( 'grey', 'success', 'accent', 'warning' );

	const COMPARE = array( 'atLeast', 'atMost', 'is', 'isNot', 'contains' );

	const DB = 'evo_support_integrations_db';

	const SCHEMA = 1;

	const CART_FOR = 2 * DAY_IN_SECONDS;

	private static $registered = array();

	private static $collected = false;

	public static function init(): void {
		add_action( 'evo_support_install', array( __CLASS__, 'install' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_install' ), 1 );
		add_action( 'evo_support_daily', array( __CLASS__, 'forget_old_carts' ) );

		add_filter( 'evo_support_cards', array( __CLASS__, 'filter_cards' ), 10, 3 );
		add_filter( 'evo_support_fill', array( __CLASS__, 'filter_fill' ), 10, 3 );
		add_filter( 'evo_support_account', array( __CLASS__, 'filter_account' ), 10, 2 );
		add_filter( 'evo_support_orders', array( __CLASS__, 'filter_orders' ), 10, 2 );
		add_filter( 'evo_support_cart', array( __CLASS__, 'filter_cart' ), 10, 2 );
		add_filter( 'evo_support_tools', array( __CLASS__, 'filter_tools' ), 10, 3 );
		add_filter( 'evo_support_widget_config', array( __CLASS__, 'filter_widget_config' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'filter_admin_data' ), 10, 2 );
		add_filter( 'evo_support_settings_defaults', array( __CLASS__, 'filter_settings_defaults' ) );
		add_action( 'update_option_' . Evo_Support_Settings::OPTION, array( __CLASS__, 'settings_saved' ), 10, 2 );
		add_action( 'add_option_' . Evo_Support_Settings::OPTION, array( __CLASS__, 'settings_added' ), 10, 2 );
	}

	public static function register( string $id, array $args ) {
		$id = sanitize_key( $id );
		if ( '' === $id || strlen( $id ) > 40 ) {
			return new WP_Error( 'evo_support_integration_id', __( 'An integration needs an id of letters, digits, dashes and underscores, at most 40.', 'evo-support' ) );
		}

		$title = isset( $args['title'] ) ? trim( wp_strip_all_tags( (string) $args['title'] ) ) : '';
		if ( '' === $title ) {
			return new WP_Error( 'evo_support_integration_title', __( 'An integration needs a title.', 'evo-support' ) );
		}

		$integration = array(
			'id'          => $id,
			'title'       => $title,
			'description' => isset( $args['description'] ) ? wp_strip_all_tags( (string) $args['description'] ) : '',
			'status'      => isset( $args['status'] ) ? wp_strip_all_tags( (string) $args['status'] ) : __( 'Active', 'evo-support' ),
			'rows'        => self::check_rows( (array) ( $args['rows'] ?? array() ) ),
		);

		foreach ( array( 'cards', 'account', 'orders', 'fill', 'cart', 'facts' ) as $part ) {
			$integration[ $part ] = isset( $args[ $part ] ) && is_callable( $args[ $part ] ) ? $args[ $part ] : null;
		}

		$integration['tools']      = isset( $args['tools'] ) && ( is_array( $args['tools'] ) || is_callable( $args['tools'] ) ) ? $args['tools'] : array();
		$integration['knowledge']  = self::check_knowledge( $id, (array) ( $args['knowledge'] ?? array() ) );
		$integration['conditions'] = isset( $args['conditions'] ) && is_callable( $args['conditions'] ) ? $args['conditions'] : self::check_conditions( $id, (array) ( $args['conditions'] ?? array() ) );
		$integration['pages']      = self::check_pages( $id, (array) ( $args['pages'] ?? array() ) );
		$integration['fields']     = self::check_fields( $id, (array) ( $args['fields'] ?? array() ) );

		self::$registered[ $id ] = $integration;

		return true;
	}

	public static function unregister( string $id ): void {
		unset( self::$registered[ sanitize_key( $id ) ] );
	}

	public static function all(): array {
		if ( ! self::$collected && did_action( 'init' ) ) {
			self::$collected = true;

			do_action( 'evo_support_integrations' );
		}

		return self::$registered;
	}

	public static function get( string $id ): ?array {
		$all = self::all();

		return $all[ $id ] ?? null;
	}

	public static function setting( string $key, $default = true ) {
		$value = Evo_Support_Settings::get( $key );

		return null === $value ? $default : $value;
	}

	public static function enabled( string $id, string $part ): bool {
		$integration = self::get( $id );
		if ( ! $integration ) {
			return false;
		}

		foreach ( $integration['rows'] as $row ) {
			if ( in_array( $part, $row['controls'], true ) && ! self::setting( $row['key'], $row['default'] ) ) {
				return false;
			}
		}

		return true;
	}

	public static function cards( ?array $conversation, ?array $visitor, string $context = 'chat' ): array {
		$context = 'visitor' === $context ? 'visitor' : 'chat';
		$cards   = array();

		foreach ( self::all() as $id => $integration ) {
			if ( null === $integration['cards'] || ! self::enabled( $id, 'cards' ) ) {
				continue;
			}

			$given = self::call( $integration['cards'], array( (array) $conversation, $visitor, $context ), array() );
			if ( ! is_array( $given ) ) {
				continue;
			}
			$given = isset( $given['title'] ) || isset( $given['lines'] ) || isset( $given['items'] ) || isset( $given['list'] ) || isset( $given['empty'] ) ? array( $given ) : $given;

			foreach ( array_values( $given ) as $index => $card ) {
				if ( is_array( $card ) ) {
					$cards[] = self::check_card( $integration, $card, $index );
				}
			}
		}

		return $cards;
	}

	public static function account( ?array $visitor ): string {
		if ( ! $visitor ) {
			return '';
		}

		foreach ( self::all() as $id => $integration ) {
			if ( null === $integration['account'] || ! self::enabled( $id, 'account' ) ) {
				continue;
			}

			$line = trim( wp_strip_all_tags( (string) self::call( $integration['account'], array( $visitor ), '' ) ) );
			if ( '' !== $line ) {
				return $line;
			}
		}

		return '';
	}

	public static function orders( ?array $visitor ): int {
		if ( ! $visitor ) {
			return 0;
		}

		foreach ( self::all() as $id => $integration ) {
			if ( null === $integration['orders'] || ! self::enabled( $id, 'orders' ) ) {
				continue;
			}

			$count = max( 0, (int) self::call( $integration['orders'], array( $visitor ), 0 ) );
			if ( $count > 0 ) {
				return $count;
			}
		}

		return 0;
	}

	public static function fill( array $fill, array $conversation, ?array $visitor ): array {
		foreach ( self::all() as $id => $integration ) {
			if ( null === $integration['fill'] || ! self::enabled( $id, 'fill' ) ) {
				continue;
			}

			foreach ( (array) self::call( $integration['fill'], array( $conversation, $visitor ), array() ) as $key => $value ) {
				$key   = sanitize_key( (string) $key );
				$value = is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : '';
				if ( '' !== $key && '' !== $value && ( ! isset( $fill[ $key ] ) || '' === (string) $fill[ $key ] ) ) {
					$fill[ $key ] = $value;
				}
			}
		}

		return $fill;
	}

	public static function cart( ?array $visitor = null ): ?array {
		$cart = apply_filters( 'evo_support_cart', null, $visitor );

		return is_array( $cart ) ? self::check_cart( $cart ) : null;
	}

	public static function remember_cart( ?array $visitor ): void {
		global $wpdb;

		if ( ! $visitor || empty( $visitor['id'] ) ) {
			return;
		}

		$cart = self::cart( $visitor );
		if ( null === $cart ) {
			return;
		}

		$table = Evo_Support_Schema::table( 'carts' );
		$id    = (int) $visitor['id'];
		$kept  = $wpdb->get_row( $wpdb->prepare( "SELECT cart, updated_at FROM %i WHERE visitor = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $cart['items'] ) ) {
			if ( $kept ) {
				$wpdb->delete( $table, array( 'visitor' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			}
			return;
		}

		$json = (string) wp_json_encode( $cart );

		$context = Evo_Support_Stored::context( 'cart' );
		if ( $kept && Evo_Support_Stored::read( $kept['cart'], $context ) === $json && time() - Evo_Support_Time::ms( $kept['updated_at'] ) / 1000 < 10 * MINUTE_IN_SECONDS ) {
			return;
		}

		$wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$table,
			array(
				'visitor'    => $id,
				'cart'       => Evo_Support_Stored::store( $json, $context ),
				'updated_at' => Evo_Support_Time::now(),
			),
			array( '%d', '%s', '%s' )
		);
	}

	public static function cart_of( int $visitor ): ?array {
		$carts = self::carts( array( $visitor ) );

		return $carts[ $visitor ] ?? null;
	}

	public static function carts( array $visitors ): array {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'intval', $visitors ) ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$table  = Evo_Support_Schema::table( 'carts' );
		$since  = gmdate( 'Y-m-d H:i:s', time() - self::CART_FOR );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT visitor, cart, updated_at FROM %i WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') AND updated_at >= %s', array_merge( array( $table ), $ids, array( $since ) ) ), ARRAY_A );

		$carts = array();
		foreach ( (array) $rows as $row ) {
			$cart = json_decode( (string) Evo_Support_Stored::read( $row['cart'], Evo_Support_Stored::context( 'cart' ) ), true );
			if ( is_array( $cart ) ) {
				$cart = self::check_cart( $cart );
				if ( ! empty( $cart['items'] ) ) {
					$carts[ (int) $row['visitor'] ] = $cart + array( 'at' => Evo_Support_Time::ms( $row['updated_at'] ) );
				}
			}
		}

		return $carts;
	}

	public static function tools( array $conversation = array(), ?array $visitor = null ): array {
		$tools = array();

		foreach ( self::all() as $id => $integration ) {
			if ( ! self::enabled( $id, 'tools' ) ) {
				continue;
			}

			$given = is_callable( $integration['tools'] ) ? self::call( $integration['tools'], array( $conversation, $visitor ), array() ) : $integration['tools'];

			foreach ( (array) $given as $tool ) {
				$tool = is_array( $tool ) ? self::check_tool( $id, $tool ) : null;
				if ( null !== $tool ) {
					$tools[ $tool['name'] ] = $tool;
				}
			}
		}

		return array_values( $tools );
	}

	public static function lookups(): array {
		$out = array();

		foreach ( self::all() as $id => $integration ) {
			$given = is_callable( $integration['tools'] ) ? self::call( $integration['tools'], array( array(), null ), array() ) : $integration['tools'];

			foreach ( (array) $given as $tool ) {
				$tool = is_array( $tool ) ? self::check_tool( $id, $tool ) : null;
				if ( null === $tool || '' === $tool['lookup'] || isset( $out[ $tool['lookup'] ] ) ) {
					continue;
				}
				$out[ $tool['lookup'] ] = array(
					'value' => $tool['lookup'],
					'label' => '' !== $tool['lookup_label'] ? $tool['lookup_label'] : $tool['lookup'],
					'hint'  => (string) $integration['title'],
				);
			}
		}

		return array_values( $out );
	}

	public static function knowledge_sources(): array {
		$sources = array();

		foreach ( self::all() as $id => $integration ) {
			foreach ( $integration['knowledge'] as $source ) {
				$count     = (int) self::call( $source['count'], array(), 0 );
				$detail    = is_callable( $source['detail'] ) ? (string) self::call( $source['detail'], array( $count ), '' ) : (string) $source['detail'];
				$sources[] = array(
					'id'          => $source['id'],
					'integration' => $id,
					'label'       => $source['label'],
					'hint'        => $source['hint'],
					'detail'      => wp_strip_all_tags( $detail ),
					'count'       => $count,
					'on'          => self::enabled( $id, 'knowledge' ),
				);
			}
		}

		return $sources;
	}

	public static function knowledge( string $source, int $page = 1, int $per_page = 50 ): array {
		$found = self::source( $source );
		if ( ! $found ) {
			return array(
				'passages' => array(),
				'more'     => false,
			);
		}

		$per_page = max( 1, min( 200, $per_page ) );
		$given    = (array) self::call( $found['documents'], array( max( 1, $page ), $per_page ), array() );
		$passages = array();

		foreach ( (array) ( $given['documents'] ?? $given ) as $document ) {
			$passage = is_array( $document ) ? self::check_passage( $found['id'], $document ) : null;
			if ( $passage ) {
				$passages[] = $passage;
			}
		}

		return array(
			'passages' => $passages,
			'more'     => isset( $given['more'] ) ? (bool) $given['more'] : count( (array) ( $given['documents'] ?? $given ) ) >= $per_page,
		);
	}

	public static function knowledge_document( string $source, string $key ): ?array {
		$found = self::source( $source );
		if ( ! $found || '' === $key ) {
			return null;
		}

		$document = self::call( $found['document'], array( $key ), null );

		return is_array( $document ) ? self::check_passage( $found['id'], $document ) : null;
	}

	public static function knowledge_changed( string $source, string $key = '' ): void {
		do_action( 'evo_support_knowledge_changed', $source, $key );
	}

	public static function conditions(): array {
		$out = array();

		foreach ( self::all() as $id => $integration ) {
			foreach ( self::conditions_of( $integration ) as $condition ) {
				unset( $condition['check'] );
				$out[] = $condition;
			}
		}

		return $out;
	}

	private static function conditions_of( array $integration ): array {
		if ( is_callable( $integration['conditions'] ) ) {
			return self::check_conditions( $integration['id'], (array) self::call( $integration['conditions'], array(), array() ) );
		}

		return (array) $integration['conditions'];
	}

	public static function pages(): array {
		$out = array();

		foreach ( self::all() as $id => $integration ) {
			foreach ( $integration['pages'] as $page ) {
				unset( $page['is'] );
				$out[] = $page;
			}
		}

		return $out;
	}

	public static function fields(): array {
		$out = array();

		foreach ( self::all() as $integration ) {
			foreach ( (array) ( $integration['fields'] ?? array() ) as $kind => $field ) {
				if ( ! isset( $out[ $kind ] ) ) {
					$out[ $kind ] = $field;
				}
			}
		}

		return $out;
	}

	public static function page_kind(): string {
		foreach ( self::all() as $id => $integration ) {
			foreach ( $integration['pages'] as $page ) {
				if ( self::call( $page['is'], array(), false ) ) {
					return $page['value'];
				}
			}
		}

		return '';
	}

	public static function facts(): array {
		$facts = array();

		foreach ( self::all() as $id => $integration ) {
			if ( null === $integration['facts'] ) {
				continue;
			}

			foreach ( (array) self::call( $integration['facts'], array(), array() ) as $key => $value ) {
				if ( is_scalar( $value ) && ! array_key_exists( $key, $facts ) ) {
					$facts[ sanitize_key( (string) $key ) ] = $value;
				}
			}
		}

		return $facts;
	}

	public static function check_condition( string $key, $value, ?array $visitor = null ): ?bool {
		foreach ( self::all() as $id => $integration ) {
			foreach ( self::conditions_of( $integration ) as $condition ) {
				if ( $condition['key'] === $key ) {
					return (bool) self::call( $condition['check'], array( $value, $visitor ), false );
				}
			}
		}

		return null;
	}

	public static function for_settings(): array {
		$out = array();

		foreach ( self::all() as $integration ) {
			$out[] = array(
				'id'          => $integration['id'],
				'title'       => $integration['title'],
				'description' => $integration['description'],
				'status'      => $integration['status'],
				'rows'        => array_map(
					static function ( $row ) {
						return array(
							'key'         => $row['key'],
							'label'       => $row['label'],
							'description' => $row['description'],
							'knowledge'   => in_array( 'knowledge', (array) $row['controls'], true ),
						);
					},
					$integration['rows']
				),
				'sources'     => array_values(
					array_map(
						static function ( $source ) {
							return array(
								'id'    => Evo_Support_Knowledge_Sources::PRODUCTS === $source['id'] ? 'products' : (string) $source['id'],
								'label' => (string) $source['label'],
							);
						},
						(array) $integration['knowledge']
					)
				),
			);
		}

		return $out;
	}

	public static function filter_cards( $cards, $conversation, $visitor ): array {
		return array_merge( (array) $cards, self::cards( is_array( $conversation ) ? $conversation : null, is_array( $visitor ) ? $visitor : null, 'chat' ) );
	}

	public static function filter_fill( $fill, $conversation, $visitor ): array {
		return self::fill( (array) $fill, (array) $conversation, is_array( $visitor ) ? $visitor : null );
	}

	public static function filter_account( $line, $visitor ): string {
		return '' !== (string) $line ? (string) $line : self::account( is_array( $visitor ) ? $visitor : null );
	}

	public static function filter_orders( $count, $visitor ): int {
		return (int) $count > 0 ? (int) $count : self::orders( is_array( $visitor ) ? $visitor : null );
	}

	public static function filter_cart( $cart, $visitor = null ) {
		if ( is_array( $cart ) ) {
			return $cart;
		}

		foreach ( self::all() as $id => $integration ) {
			if ( null === $integration['cart'] || ! self::enabled( $id, 'cart' ) ) {
				continue;
			}

			$given = self::call( $integration['cart'], array( is_array( $visitor ) ? $visitor : null ), null );
			if ( is_array( $given ) ) {
				return $given;
			}
		}

		return $cart;
	}

	public static function filter_tools( $tools, $conversation = array(), $visitor = null ): array {
		return array_merge( (array) $tools, self::tools( (array) $conversation, is_array( $visitor ) ? $visitor : null ) );
	}

	public static function filter_widget_config( $config ): array {
		$config = (array) $config;

		$config['facts']      = (object) self::facts();
		$config['conditions'] = array_map(
			static function ( $condition ) {
				return array(
					'key'     => $condition['key'],
					'fact'    => $condition['fact'],
					'compare' => $condition['compare'],
				);
			},
			self::conditions()
		);

		return $config;
	}

	public static function filter_admin_data( $data, $screen ): array {
		$data = (array) $data;

		if ( 'settings' !== $screen ) {
			return $data;
		}

		$data['integrations']          = array_merge( isset( $data['integrations'] ) && is_array( $data['integrations'] ) ? $data['integrations'] : array(), self::for_settings() );
		$data['integrationConditions'] = self::conditions();
		$data['integrationPages']      = self::pages();
		$data['integrationKnowledge']  = self::knowledge_sources();

		return $data;
	}

	public static function filter_settings_defaults( $defaults ): array {
		$defaults = (array) $defaults;

		$integrations = did_action( 'init' ) ? self::all() : self::$registered;
		foreach ( $integrations as $integration ) {
			foreach ( $integration['rows'] as $row ) {
				if ( ! array_key_exists( $row['key'], $defaults ) ) {
					$defaults[ $row['key'] ] = (bool) $row['default'];
				}
			}
		}

		return $defaults;
	}

	public static function settings_saved( $before, $after ): void {
		$before = is_array( $before ) ? $before : array();
		$after  = is_array( $after ) ? $after : array();

		foreach ( self::all() as $id => $integration ) {
			foreach ( $integration['rows'] as $row ) {
				if ( ! in_array( 'knowledge', $row['controls'], true ) ) {
					continue;
				}

				$was = array_key_exists( $row['key'], $before ) ? (bool) $before[ $row['key'] ] : (bool) $row['default'];
				$is  = array_key_exists( $row['key'], $after ) ? (bool) $after[ $row['key'] ] : (bool) $row['default'];
				if ( $was !== $is ) {
					foreach ( $integration['knowledge'] as $source ) {
						self::knowledge_changed( $source['id'] );
					}
				}
			}
		}
	}

	public static function settings_added( $option, $value ): void {
		self::settings_saved( array(), $value );
	}

	public static function maybe_install(): void {
		if ( (int) get_option( self::DB, 0 ) < self::SCHEMA && Evo_Support_Install::in_place() ) {
			self::install();
		}
	}

	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = Evo_Support_Schema::table( 'carts' );
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
  visitor bigint(20) unsigned NOT NULL,
  cart text NOT NULL,
  updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (visitor),
  KEY updated_at (updated_at)
) {$charset};"
		);

		update_option( self::DB, self::SCHEMA, false );
	}

	public static function uninstall(): void {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', Evo_Support_Schema::table( 'carts' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		delete_option( self::DB );
	}

	public static function forget_old_carts(): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'carts' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE updated_at < %s", $table, gmdate( 'Y-m-d H:i:s', time() - self::CART_FOR ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private static function call( $callback, array $args, $fallback ) {
		if ( ! is_callable( $callback ) ) {
			return $fallback;
		}

		try {
			return call_user_func_array( $callback, $args );
		} catch ( Throwable $error ) {
			do_action( 'evo_support_integration_failed', $error, $callback );

			return $fallback;
		}
	}

	private static function source( string $source ): ?array {
		foreach ( self::all() as $id => $integration ) {
			foreach ( $integration['knowledge'] as $found ) {
				if ( $found['id'] === $source ) {
					return self::enabled( $id, 'knowledge' ) ? $found : null;
				}
			}
		}

		return null;
	}

	private static function check_rows( array $rows ): array {
		$out = array();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['key'] ) || ! preg_match( '/^[A-Za-z][A-Za-z0-9_]{0,63}$/', (string) $row['key'] ) || empty( $row['label'] ) ) {
				continue;
			}

			$out[] = array(
				'key'         => (string) $row['key'],
				'label'       => wp_strip_all_tags( (string) $row['label'] ),
				'description' => isset( $row['description'] ) ? wp_strip_all_tags( (string) $row['description'] ) : '',
				'default'     => array_key_exists( 'default', $row ) ? (bool) $row['default'] : true,
				'controls'    => array_values( array_intersect( (array) ( $row['controls'] ?? array() ), self::CONTROLLED ) ),
			);
		}

		return $out;
	}

	private static function check_knowledge( string $id, array $sources ): array {
		$out = array();

		foreach ( $sources as $name => $source ) {
			$name = sanitize_key( (string) $name );
			if ( '' === $name || ! is_array( $source ) || empty( $source['label'] ) || ! isset( $source['documents'], $source['document'] ) || ! is_callable( $source['documents'] ) || ! is_callable( $source['document'] ) ) {
				continue;
			}

			$out[] = array(
				'id'        => $id . '/' . $name,
				'label'     => wp_strip_all_tags( (string) $source['label'] ),
				'hint'      => isset( $source['hint'] ) ? wp_strip_all_tags( (string) $source['hint'] ) : '',
				'detail'    => isset( $source['detail'] ) && ( is_callable( $source['detail'] ) || is_string( $source['detail'] ) ) ? $source['detail'] : '',
				'count'     => isset( $source['count'] ) && is_callable( $source['count'] ) ? $source['count'] : null,
				'documents' => $source['documents'],
				'document'  => $source['document'],
			);
		}

		return $out;
	}

	private static function check_conditions( string $id, array $conditions ): array {
		$out = array();

		foreach ( $conditions as $condition ) {
			if ( ! is_array( $condition ) || empty( $condition['key'] ) || empty( $condition['label'] ) || empty( $condition['fact'] ) || ! isset( $condition['check'] ) || ! is_callable( $condition['check'] ) ) {
				continue;
			}

			$control = (array) ( $condition['control'] ?? array() );
			$type    = in_array( $control['type'] ?? '', array( 'number', 'select', 'text', 'none' ), true ) ? $control['type'] : 'text';
			$checked = array(
				'type'    => $type,
				'label'   => wp_strip_all_tags( (string) ( $control['label'] ?? $condition['label'] ) ),
				'default' => isset( $control['default'] ) && is_scalar( $control['default'] ) ? $control['default'] : '',
			);
			foreach ( array( 'prefix', 'suffix', 'unit' ) as $affix ) {
				if ( isset( $control[ $affix ] ) && is_scalar( $control[ $affix ] ) ) {
					$given             = (string) $control[ $affix ];
					$checked[ $affix ] = ( ' ' === substr( $given, 0, 1 ) ? ' ' : '' ) . wp_strip_all_tags( $given ) . ( ' ' === substr( $given, -1 ) ? ' ' : '' );
				}
			}
			foreach ( array( 'min', 'max', 'step' ) as $number ) {
				if ( isset( $control[ $number ] ) && is_numeric( $control[ $number ] ) ) {
					$checked[ $number ] = 0 + $control[ $number ];
				}
			}
			if ( 'select' === $type ) {
				$checked['options'] = array();
				foreach ( (array) ( $control['options'] ?? array() ) as $option ) {
					if ( is_array( $option ) && isset( $option['value'], $option['label'] ) ) {
						$checked['options'][] = array(
							'value' => (string) $option['value'],
							'label' => wp_strip_all_tags( (string) $option['label'] ),
						);
					}
				}
			}

			$out[] = array(
				'key'         => sanitize_key( (string) $condition['key'] ),
				'integration' => $id,
				'label'       => wp_strip_all_tags( (string) $condition['label'] ),
				'control'     => $checked,
				'summary'     => isset( $condition['summary'] ) ? wp_strip_all_tags( (string) $condition['summary'] ) : '%s',
				'fact'        => sanitize_key( (string) $condition['fact'] ),
				'compare'     => in_array( $condition['compare'] ?? '', self::COMPARE, true ) ? $condition['compare'] : 'is',
				'check'       => $condition['check'],
			);
		}

		return $out;
	}

	private static function check_fields( string $id, array $fields ): array {
		$out = array();

		foreach ( $fields as $field ) {
			$kind = is_array( $field ) ? sanitize_key( (string) ( $field['kind'] ?? '' ) ) : '';
			if ( '' === $kind || in_array( $kind, Evo_Support_Forms::KINDS, true ) || empty( $field['label'] ) || ! isset( $field['check'] ) || ! is_callable( $field['check'] ) ) {
				continue;
			}
			$out[ $kind ] = array(
				'kind'        => $kind,
				'integration' => $id,
				'label'       => wp_strip_all_tags( (string) $field['label'] ),
				'badge'       => wp_strip_all_tags( (string) ( $field['badge'] ?? $field['label'] ) ),
				'detail'      => wp_strip_all_tags( (string) ( $field['detail'] ?? '' ) ),
				'choices'     => isset( $field['choices'] ) && is_callable( $field['choices'] ) ? $field['choices'] : null,
				'mine'        => isset( $field['mine'] ) && is_callable( $field['mine'] ) ? $field['mine'] : null,
				'check'       => $field['check'],
			);
		}

		return $out;
	}

	private static function check_pages( string $id, array $pages ): array {
		$out = array();

		foreach ( $pages as $page ) {
			if ( is_array( $page ) && ! empty( $page['value'] ) && ! empty( $page['label'] ) && isset( $page['is'] ) && is_callable( $page['is'] ) ) {
				$out[] = array(
					'value'       => sanitize_key( (string) $page['value'] ),
					'label'       => wp_strip_all_tags( (string) $page['label'] ),
					'integration' => $id,
					'is'          => $page['is'],
				);
			}
		}

		return $out;
	}

	private static function check_tool( string $id, array $tool ): ?array {
		$name = (string) ( $tool['name'] ?? '' );
		if ( ! preg_match( '/^[a-z][a-z0-9_]{0,63}$/', $name ) || empty( $tool['description'] ) || ! isset( $tool['callback'] ) || ! is_callable( $tool['callback'] ) ) {
			return null;
		}

		$callback   = $tool['callback'];
		$parameters = $tool['parameters'] ?? ( $tool['schema'] ?? null );
		$parameters = is_array( $parameters ) ? $parameters : array(
			'type'       => 'object',
			'properties' => new stdClass(),
		);

		return array(
			'name'        => $name,
			'description' => (string) $tool['description'],
			'parameters'  => $parameters,
			'callback'    => static function ( $args, $conversation = array(), $visitor = null ) use ( $callback ) {
				$result = self::call( $callback, array( (array) $args, (array) $conversation, is_array( $visitor ) ? $visitor : null ), null );

				return null === $result ? array(
					'content' => array(
						'error'   => 'failed',
						'message' => 'The lookup failed. Tell the visitor the team will check it, and hand the chat to the team.',
					),
					'sources' => array(),
				) : $result;
			},
			'integration'  => $id,
			'lookup'       => sanitize_key( (string) ( $tool['lookup'] ?? '' ) ),
			'lookup_label' => wp_strip_all_tags( (string) ( $tool['lookup_label'] ?? '' ) ),
		);
	}

	private static function check_card( array $integration, array $card, int $index ): array {
		$text = static function ( $value ): string {
			return is_scalar( $value ) ? trim( wp_strip_all_tags( (string) $value ) ) : '';
		};

		$out = array(
			'id'       => $integration['id'] . ( isset( $card['id'] ) ? ':' . sanitize_key( (string) $card['id'] ) : ( $index > 0 ? ':' . $index : '' ) ),
			'title'    => isset( $card['title'] ) ? $text( $card['title'] ) : $integration['title'],
			'subtitle' => isset( $card['subtitle'] ) ? $text( $card['subtitle'] ) : '',
		);

		if ( ! empty( $card['lines'] ) && is_array( $card['lines'] ) ) {
			$out['lines'] = array();
			foreach ( $card['lines'] as $line ) {
				$line = is_array( $line ) ? $line : array( 'value' => $line );
				if ( '' !== $text( $line['value'] ?? '' ) ) {
					$out['lines'][] = array_filter(
						array(
							'label'  => $text( $line['label'] ?? '' ),
							'value'  => $text( $line['value'] ),
							'strong' => ! empty( $line['strong'] ),
						)
					);
				}
			}
		}

		if ( ! empty( $card['items'] ) && is_array( $card['items'] ) ) {
			$out['items'] = array();
			foreach ( $card['items'] as $item ) {
				if ( ! is_array( $item ) || '' === $text( $item['title'] ?? '' ) ) {
					continue;
				}
				$checked = array(
					'title' => $text( $item['title'] ),
					'lines' => array_values( array_filter( array_map( $text, (array) ( $item['lines'] ?? array() ) ) ) ),
				);
				foreach ( array( 'badge', 'note', 'total' ) as $key ) {
					if ( '' !== $text( $item[ $key ] ?? '' ) ) {
						$checked[ $key ] = $text( $item[ $key ] );
					}
				}
				if ( isset( $checked['badge'] ) ) {
					$checked['tone'] = in_array( $item['tone'] ?? '', self::TONES, true ) ? $item['tone'] : 'grey';
				}
				$url = isset( $item['link']['url'] ) && is_string( $item['link']['url'] ) ? esc_url_raw( $item['link']['url'], array( 'http', 'https' ) ) : '';
				if ( '' !== $url && '' !== $text( $item['link']['label'] ?? '' ) ) {
					$checked['link'] = array(
						'label' => $text( $item['link']['label'] ),
						'url'   => $url,
					);
				}
				$out['items'][] = $checked;
			}
		}

		if ( ! empty( $card['list'] ) && is_array( $card['list'] ) && ! empty( $card['list']['rows'] ) ) {
			$out['list'] = array(
				'title' => $text( $card['list']['title'] ?? '' ),
				'rows'  => array(),
			);
			foreach ( (array) $card['list']['rows'] as $row ) {
				if ( is_array( $row ) && '' !== $text( $row['label'] ?? '' ) ) {
					$out['list']['rows'][] = array(
						'label' => $text( $row['label'] ),
						'value' => $text( $row['value'] ?? '' ),
					);
				}
			}
			if ( '' !== $text( $card['list']['note'] ?? '' ) ) {
				$out['list']['note'] = $text( $card['list']['note'] );
			}
		}

		if ( '' !== $text( $card['empty'] ?? '' ) ) {
			$out['empty'] = $text( $card['empty'] );
		}

		if ( '' !== $text( $card['note'] ?? '' ) ) {
			$out['note'] = $text( $card['note'] );
		}

		return $out;
	}

	private static function check_cart( array $cart ): array {
		$items = array();
		foreach ( (array) ( $cart['items'] ?? array() ) as $item ) {
			if ( is_array( $item ) && '' !== trim( (string) ( $item['name'] ?? '' ) ) ) {
				$items[] = array(
					'name' => trim( wp_strip_all_tags( (string) $item['name'] ) ),
					'qty'  => max( 1, (int) ( $item['qty'] ?? 1 ) ),
				);
			}
		}

		$out = array(
			'items'    => $items,
			'total'    => trim( wp_strip_all_tags( (string) ( $cart['total'] ?? '' ) ) ),
			'value'    => is_numeric( $cart['value'] ?? null ) ? (float) $cart['value'] : 0.0,
			'currency' => strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) ( $cart['currency'] ?? '' ) ), 0, 3 ) ),
		);

		$codes = array_values( array_filter( array_map( 'trim', array_map( 'wp_strip_all_tags', array_map( 'strval', array_filter( (array) ( $cart['codes'] ?? array() ), 'is_scalar' ) ) ) ) ) );
		if ( ! empty( $codes ) ) {
			$out['codes'] = $codes;
		}
		foreach ( array( 'refused', 'shipping' ) as $key ) {
			$value = is_scalar( $cart[ $key ] ?? null ) ? trim( wp_strip_all_tags( (string) $cart[ $key ] ) ) : '';
			if ( '' !== $value ) {
				$out[ $key ] = $value;
			}
		}

		return $out;
	}

	private static function check_passage( string $source, array $document ): ?array {
		$key   = isset( $document['key'] ) ? (string) $document['key'] : '';
		$title = isset( $document['title'] ) ? trim( wp_strip_all_tags( (string) $document['title'] ) ) : '';
		$text  = isset( $document['text'] ) ? trim( wp_strip_all_tags( (string) $document['text'] ) ) : '';
		if ( '' === $key || '' === $text ) {
			return null;
		}

		return array(
			'source'  => $source,
			'key'     => $key,
			'title'   => $title,
			'label'   => isset( $document['label'] ) ? trim( wp_strip_all_tags( (string) $document['label'] ) ) : $title,
			'url'     => isset( $document['url'] ) ? esc_url_raw( (string) $document['url'] ) : '',
			'text'    => $text,
			'updated' => isset( $document['updated'] ) ? (int) $document['updated'] : 0,
		);
	}
}

if ( ! function_exists( 'evo_support_register_integration' ) ) {
	function evo_support_register_integration( string $id, array $args ) {
		return Evo_Support_Integrations::register( $id, $args );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Integrations', 'init' ) );
