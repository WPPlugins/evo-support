<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Departments {

	const OPTION = 'evo_support_departments';

	const COLOURS = array( '#BE185D', '#C2410C', '#A16207', '#4D7C0F', '#0E7490', '#4338CA', '#86198F', '#475569' );

	const AWAY = array( 'team', 'nobody' );

	const MAX_NAME = 80;

	const MAX_TEXT = 500;

	private static $cache = null;

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'forget' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'forget' ) );
		add_action( 'delete_option_' . self::OPTION, array( __CLASS__, 'forget' ) );
	}

	public static function forget(): void {
		self::$cache = null;
	}

	public static function defaults(): array {
		return array(
			'name'      => '',
			'covers'    => '',
			'color'     => self::COLOURS[0],
			'who'       => 'all',
			'members'   => array(),
			'assistant' => 0,
			'bases'     => array(),
			'away'      => 'team',
			'welcome'   => '',
			'own'       => array(),
		);
	}

	private static function moved( array $department ): array {
		$own = is_array( $department['own'] ?? null ) ? $department['own'] : array();

		if ( 'own' === ( $department['hours'] ?? '' ) && ! isset( $own['hours'] ) ) {
			$week         = is_array( $department['week'] ?? null ) && ! empty( $department['week'] ) ? $department['week'] : (array) Evo_Support_Settings::get( 'hours' );
			$own['hours'] = array(
				'on'   => true,
				'week' => Evo_Support_Settings::check_hours( $week ),
			);
		}
		unset( $department['hours'], $department['week'] );
		$department['own'] = $own;

		return $department;
	}

	private static function stored(): array {
		if ( null !== self::$cache && ! defined( 'EVO_SUPPORT_TESTING' ) ) {
			return self::$cache;
		}

		$option = get_option( self::OPTION, null );
		if ( ! is_array( $option ) || empty( $option['list'] ) ) {
			$option = self::make_first();
		}
		$option['list'] = array_map( array( __CLASS__, 'moved' ), array_values( (array) $option['list'] ) );

		self::$cache = $option;

		return $option;
	}

	public static function all(): array {
		return array_values( (array) self::stored()['list'] );
	}

	public static function get( int $id ): ?array {
		foreach ( self::all() as $department ) {
			if ( (int) $department['id'] === $id ) {
				return $department;
			}
		}

		return null;
	}

	public static function first(): array {
		return self::all()[0];
	}

	public static function one(): bool {
		return 1 === count( self::all() );
	}

	public static function label( int $id ): array {
		$department = self::get( $id );
		if ( $department ) {
			return array(
				'name'  => (string) $department['name'],
				'color' => (string) $department['color'],
			);
		}

		$gone = (array) ( self::stored()['gone'] ?? array() );

		return array(
			'name'  => (string) ( $gone[ $id ]['name'] ?? '' ),
			'color' => (string) ( $gone[ $id ]['color'] ?? self::COLOURS[7] ),
		);
	}

	public static function members( int $id ): array {
		$department = self::get( $id );
		$team       = Evo_Support_Team::members();

		if ( ! $department || 'all' === $department['who'] ) {
			return $team;
		}

		return array_values( array_intersect( $team, array_map( 'intval', (array) $department['members'] ) ) );
	}

	public static function online( int $id ): array {
		return array_values( array_filter( self::members( $id ), array( 'Evo_Support_Team', 'is_online' ) ) );
	}

	public static function of_member( int $user ): array {
		$ids = array();

		foreach ( self::all() as $department ) {
			if ( 'all' === $department['who'] || in_array( $user, array_map( 'intval', (array) $department['members'] ), true ) ) {
				$ids[] = (int) $department['id'];
			}
		}

		return $ids;
	}

	public static function told( int $id ): ?array {
		$department = self::get( $id );
		if ( ! $department || 'all' === $department['who'] ) {
			return null;
		}

		if ( 'team' === $department['away'] && empty( self::online( $id ) ) ) {
			return null;
		}

		return self::members( $id );
	}

	public static function names( int $id ): string {
		$told = self::told( $id );

		return null === $told ? '' : Evo_Support_Knowledge_Sources::names( array_values( array_filter( array_map( array( 'Evo_Support_Team', 'first_name' ), $told ) ) ) );
	}

	public static function counted_for( int $user ): ?array {
		$mine = self::of_member( $user );
		if ( empty( $mine ) || count( $mine ) === count( self::all() ) ) {
			return null;
		}

		foreach ( self::all() as $department ) {
			if ( ! in_array( (int) $department['id'], $mine, true ) && null === self::told( (int) $department['id'] ) ) {
				$mine[] = (int) $department['id'];
			}
		}

		return $mine;
	}

	public static function assignee( int $id ): int {
		global $wpdb;

		$online = self::online( $id );
		if ( empty( $online ) && null === self::told( $id ) ) {
			$online = array_values( array_filter( Evo_Support_Team::members(), array( 'Evo_Support_Team', 'is_online' ) ) );
		}
		if ( empty( $online ) ) {
			return 0;
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$ids   = array_map( 'intval', $online );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$open = $wpdb->get_results( $wpdb->prepare( "SELECT assigned, COUNT(*) AS chats FROM %i WHERE status = 'open' AND assigned IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') GROUP BY assigned', array_merge( array( $table ), $ids ) ), ARRAY_A );
		$load = array_column( (array) $open, 'chats', 'assigned' );

		$best = 0;
		foreach ( $online as $user ) {
			if ( 0 === $best || (int) ( $load[ $user ] ?? 0 ) < (int) ( $load[ $best ] ?? 0 ) ) {
				$best = (int) $user;
			}
		}

		return $best;
	}

	public static function with_assistant( int $assistant ): array {
		return array_values(
			array_filter(
				self::all(),
				static function ( $department ) use ( $assistant ) {
					return (int) $department['assistant'] === $assistant;
				}
			)
		);
	}

	public static function with_base( int $base ): array {
		return array_values(
			array_filter(
				self::all(),
				static function ( $department ) use ( $base ) {
					return in_array( $base, array_map( 'intval', (array) $department['bases'] ), true );
				}
			)
		);
	}

	public static function bases( int $id ): array {
		$department = self::get( $id );

		return $department ? array_values( array_map( 'intval', (array) $department['bases'] ) ) : array();
	}

	public static function route( array $asked = array(), string $website = '' ): array {
		$offer   = Evo_Support_Offers::get( $website );
		$offered = (array) $offer['departments'];

		if ( 1 === count( $offered ) ) {
			return array(
				'department' => (int) $offered[0],
				'how'        => 'website',
			);
		}

		$ruled = Evo_Support_Department_Rules::department( (string) ( $asked['rule'] ?? '' ) );
		$ruled = $ruled > 0 ? $ruled : (int) ( $asked['invited'] ?? 0 );
		if ( $ruled > 0 && in_array( $ruled, $offered, true ) ) {
			return array(
				'department' => $ruled,
				'how'        => 'page',
			);
		}

		$answered = (int) ( $asked['form_department'] ?? 0 );
		if ( $answered > 0 && in_array( $answered, $offered, true ) ) {
			return array(
				'department' => $answered,
				'how'        => 'chosen',
			);
		}

		$address = (int) ( $asked['address_department'] ?? 0 );
		if ( $address > 0 && in_array( $address, $offered, true ) ) {
			return array(
				'department' => $address,
				'how'        => 'address',
			);
		}

		$chosen = (int) ( $asked['department'] ?? 0 );
		if ( $chosen > 0 && ! empty( $offer['choose'] ) && in_array( $chosen, $offered, true ) ) {
			return array(
				'department' => $chosen,
				'how'        => 'chosen',
			);
		}

		return array(
			'department' => (int) $offer['start'],
			'how'        => 'start',
		);
	}

	public static function for_inbox( int $user ): ?array {
		if ( self::one() ) {
			return null;
		}

		$mine = self::of_member( $user );

		return array(
			'list'    => array_map(
				static function ( $department ) {
					$card = Evo_Support_Assistants::of_department( (int) $department['id'] );
					return array(
						'id'      => (int) $department['id'],
						'name'    => (string) $department['name'],
						'color'   => (string) $department['color'],
						'members' => self::members( (int) $department['id'] ),
						'online'  => self::online( (int) $department['id'] ),
						'bot'     => $card ? (string) $card['name'] : '',
					);
				},
				self::all()
			),
			'mine'    => $mine,
			'opensOn' => ! empty( $mine ) && ! user_can( $user, Evo_Support_Team::MANAGE ) ? 'mine' : 'all',
		);
	}

	public static function route_of( int $conversation ): ?array {
		$started = Evo_Support_Messages::last_event( $conversation, 'started' );
		$moved   = Evo_Support_Messages::last_event( $conversation, 'moved' );
		$line    = $moved ?? $started;

		return $line ? array_merge( (array) $line['meta'], array( 'at' => Evo_Support_Time::ms( (string) $line['created_at'] ) ) ) : null;
	}

	public static function create( array $fields ) {
		$name = self::clean_name( (string) ( $fields['name'] ?? '' ) );
		if ( '' === $name ) {
			return self::no_name();
		}

		$option = self::stored();
		$id     = max( 1, (int) ( $option['next'] ?? 1 ) );
		$used   = array_map( 'strval', array_column( $option['list'], 'color' ) );
		$colour = array_values( array_diff( self::COLOURS, $used ) )[0] ?? self::COLOURS[ $id % count( self::COLOURS ) ];

		$start = array_merge(
			self::defaults(),
			array(
				'color' => $colour,
				'bases' => array_slice( Evo_Support_Knowledge_Bases::ids(), 0, 1 ),
			)
		);

		$department = array_merge( self::check( array_merge( $fields, array( 'name' => $name ) ), $start ), array( 'id' => $id ) );

		$option['next']   = $id + 1;
		$option['list'][] = $department;
		self::put( $option );

		return $department;
	}

	public static function save( int $id, array $fields ) {
		$department = self::get( $id );
		if ( null === $department ) {
			return self::missing();
		}

		if ( array_key_exists( 'name', $fields ) && '' === self::clean_name( (string) $fields['name'] ) ) {
			return self::no_name();
		}

		$option = self::stored();
		foreach ( $option['list'] as $index => $kept ) {
			if ( (int) $kept['id'] === $id ) {
				$option['list'][ $index ] = array_merge( self::check( $fields, $kept ), array( 'id' => $id ) );
				$department               = $option['list'][ $index ];
			}
		}
		self::put( $option );

		return $department;
	}

	public static function remove( int $id, int $move_to, int $by = 0 ) {
		global $wpdb;

		$department = self::get( $id );
		if ( null === $department ) {
			return self::missing();
		}

		if ( self::one() ) {
			return new WP_Error( 'evo_support_department_last', __( 'A site keeps one department at least.', 'evo-support' ), array( 'status' => 400 ) );
		}

		if ( $move_to === $id || null === self::get( $move_to ) ) {
			return new WP_Error( 'evo_support_department_move', __( 'Pick where its open chats go.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$open  = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE department = %d AND status = 'open'", $table, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( (array) $open as $chat ) {
			Evo_Support_Conversations::move( (int) $chat, $move_to, array( 'by' => $by ) );
		}

		$option                = self::stored();
		$option['list']        = array_values(
			array_filter(
				$option['list'],
				static function ( $kept ) use ( $id ) {
					return (int) $kept['id'] !== $id;
				}
			)
		);
		$option['gone']        = (array) ( $option['gone'] ?? array() );
		$option['gone'][ $id ] = array(
			'name'  => (string) $department['name'],
			'color' => (string) $department['color'],
		);
		self::put( $option );

		Evo_Support_Offers::department_removed( $id, $move_to );
		Evo_Support_Department_Rules::department_removed( $id );
		Evo_Support_Replies::department_removed( $id );
		Evo_Support_Addresses::department_removed( $id );

		return true;
	}

	public static function assistant_removed( int $assistant ): void {
		$option  = self::stored();
		$changed = false;

		foreach ( $option['list'] as $index => $kept ) {
			if ( (int) $kept['assistant'] === $assistant ) {
				$option['list'][ $index ]['assistant'] = 0;
				$changed                               = true;
			}
		}

		if ( $changed ) {
			self::put( $option );
		}
	}

	public static function base_removed( int $base ): void {
		$option  = self::stored();
		$changed = false;

		foreach ( $option['list'] as $index => $kept ) {
			$left = array_values( array_diff( array_map( 'intval', (array) $kept['bases'] ), array( $base ) ) );
			if ( count( $left ) !== count( (array) $kept['bases'] ) ) {
				$option['list'][ $index ]['bases'] = $left;
				$changed                           = true;
			}
		}

		if ( $changed ) {
			self::put( $option );
		}
	}

	private static function put( array $option ): void {
		update_option( self::OPTION, $option, false );
		self::$cache = $option;
	}

	public static function check( array $given, array $current ): array {
		$out = array_merge( self::defaults(), array_intersect_key( $current, self::defaults() ) );

		if ( array_key_exists( 'name', $given ) ) {
			$out['name'] = self::clean_name( (string) $given['name'] );
		}
		if ( array_key_exists( 'covers', $given ) ) {
			$out['covers'] = mb_substr( trim( sanitize_textarea_field( (string) $given['covers'] ) ), 0, self::MAX_TEXT );
		}
		if ( array_key_exists( 'welcome', $given ) ) {
			$out['welcome'] = mb_substr( trim( sanitize_text_field( (string) $given['welcome'] ) ), 0, self::MAX_TEXT );
		}
		if ( isset( $given['color'] ) && in_array( strtoupper( (string) $given['color'] ), self::COLOURS, true ) ) {
			$out['color'] = strtoupper( (string) $given['color'] );
		}
		if ( isset( $given['who'] ) && in_array( (string) $given['who'], array( 'all', 'chosen' ), true ) ) {
			$out['who'] = (string) $given['who'];
		}
		if ( isset( $given['members'] ) && is_array( $given['members'] ) ) {
			$out['members'] = array_values( array_filter( array_unique( array_map( 'absint', array_filter( $given['members'], 'is_numeric' ) ) ), array( 'Evo_Support_Team', 'is_member' ) ) );
		}
		if ( array_key_exists( 'assistant', $given ) && is_numeric( $given['assistant'] ) ) {
			$assistant        = (int) $given['assistant'];
			$out['assistant'] = 0 === $assistant || ( $assistant > 0 && null !== Evo_Support_Assistants::get( $assistant ) ) ? $assistant : (int) $out['assistant'];
		}
		if ( isset( $given['bases'] ) && is_array( $given['bases'] ) ) {
			$out['bases'] = array_values( array_intersect( Evo_Support_Knowledge_Bases::ids(), array_map( 'absint', array_filter( $given['bases'], 'is_numeric' ) ) ) );
		}
		if ( isset( $given['away'] ) && in_array( (string) $given['away'], self::AWAY, true ) ) {
			$out['away'] = (string) $given['away'];
		}

		$out['own'] = is_array( $out['own'] ) ? $out['own'] : array();
		if ( isset( $given['own'] ) && is_array( $given['own'] ) ) {
			$out['own'] = Evo_Support_Scope::check_department( $given['own'] );
		}

		if ( isset( $given['hours'] ) && is_string( $given['hours'] ) ) {
			if ( 'site' === $given['hours'] ) {
				unset( $out['own']['hours'] );
			} elseif ( 'own' === $given['hours'] ) {
				$out['own']['hours'] = array(
					'on'   => true,
					'week' => isset( $given['week'] ) && is_array( $given['week'] ) ? Evo_Support_Settings::check_hours( $given['week'] ) : (array) ( $out['own']['hours']['week'] ?? Evo_Support_Settings::get( 'hours' ) ),
				);
			}
		} elseif ( isset( $given['week'] ) && is_array( $given['week'] ) && isset( $out['own']['hours'] ) ) {
			$out['own']['hours']['week'] = Evo_Support_Settings::check_hours( $given['week'] );
		}

		return $out;
	}

	private static function clean_name( string $name ): string {
		return mb_substr( trim( sanitize_text_field( $name ) ), 0, self::MAX_NAME );
	}

	private static function no_name(): WP_Error {
		return new WP_Error( 'evo_support_department_name', __( 'Give the department a name.', 'evo-support' ), array( 'status' => 400 ) );
	}

	private static function missing(): WP_Error {
		return new WP_Error( 'evo_support_department_missing', __( 'That department is gone.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function install( bool $fresh ): void {
		$option = get_option( self::OPTION, null );
		if ( ! is_array( $option ) || empty( $option['list'] ) ) {
			self::make_first( $fresh );
		}
		self::forget();
		self::adopt_chats();
	}

	private static function make_first( bool $fresh = false ): array {
		Evo_Support_Assistants::upgrade();

		$saved = get_option( Evo_Support_Settings::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$assistant = 0;
		if ( $fresh || ! empty( $saved['botOn'] ) ) {
			$index  = Evo_Support_Assistants::index();
			$picked = (int) ( $saved['assistant'] ?? 0 );
			$ids    = array_map( 'intval', array_keys( $index ) );
			sort( $ids );
			$assistant = isset( $index[ $picked ] ) ? $picked : (int) ( $ids[0] ?? 0 );
		}

		$option = array(
			'next' => 2,
			'list' => array(
				array_merge(
					self::defaults(),
					array(
						'id'        => 1,
						/* translators: The name of the department every site starts with. */
						'name'      => __( 'General', 'evo-support' ),
						'assistant' => $assistant,
						'bases'     => Evo_Support_Knowledge_Bases::ids(),
						'color'     => self::COLOURS[7],
					)
				),
			),
			'gone' => array(),
		);

		if ( ! add_option( self::OPTION, $option, '', false ) ) {
			$there = get_option( self::OPTION, null );
			if ( is_array( $there ) && ! empty( $there['list'] ) ) {
				return $there;
			}
			update_option( self::OPTION, $option, false );
		}

		if ( array_key_exists( 'botOn', $saved ) || array_key_exists( 'assistant', $saved ) ) {
			unset( $saved['botOn'], $saved['assistant'] );
			update_option( Evo_Support_Settings::OPTION, $saved, false );
		}

		self::adopt_chats();

		return $option;
	}

	public static function adopt_chats(): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		if ( ! Evo_Support_Assistants::has_column( $table, 'department' ) ) {
			return;
		}

		$option = get_option( self::OPTION, null );
		$first  = is_array( $option ) && ! empty( $option['list'] ) ? (int) reset( $option['list'] )['id'] : 0;
		if ( $first > 0 ) {
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET department = %d WHERE department = 0", $table, $first ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	public static function uninstall(): void {
		delete_option( self::OPTION );
		self::forget();
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Departments', 'init' ) );
