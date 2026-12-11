<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Browsing {

	const NEW_VISIT_AFTER = 1800;

	const ONLINE_FOR = 50;

	const EVERY = 20;

	const PAGES = 30;

	const SIGHTS = array( 'active', 'unfocused', 'hidden' );

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_action( 'evo_support_daily', array( __CLASS__, 'clean' ) );
		add_filter( 'wordplus_browsing_allowed', array( __CLASS__, 'allowed' ), 10, 2 );
		add_filter( 'wordplus_browsing_follow', array( __CLASS__, 'follow' ) );
		self::hear_rooms();
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
		add_action( self::SYNC, array( __CLASS__, 'sync_pages' ) );
		add_action( 'admin_init', array( __CLASS__, 'schedule_sync' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall_pages' ) );
		add_action( 'evo_support_event', array( __CLASS__, 'team_changed' ), 10, 3 );
		add_action( 'evo_support_blocked', array( __CLASS__, 'blocked' ), 10, 2 );
	}

	const DUTY = 'evo_support_duty';

	public static function team_changed( $id, $room, $type ): void {
		if ( 'team' === $room && 'presence' === $type && false === has_action( 'shutdown', array( __CLASS__, 'tell_duty' ) ) ) {
			add_action( 'shutdown', array( __CLASS__, 'tell_duty' ), 6 );
		}
	}

	public static function tell_duty(): void {
		if ( ! self::on_cloud() || ! self::following() ) {
			return;
		}
		$team = self::faces( Evo_Support_Websites::THIS_SITE );
		$sites = array();
		foreach ( array_merge( array( Evo_Support_Websites::THIS_SITE ), array_column( Evo_Support_Websites::all(), 'id' ) ) as $website ) {
			$sites[ (string) $website ] = Evo_Support_Rest::who_answers( (string) $website );
			if ( Evo_Support_Identities::any() ) {
				$sites[ (string) $website ]['team'] = self::faces( (string) $website );
			}
		}
		$said = array(
			'team'  => $team,
			'sites' => (object) $sites,
		);
		$sum  = md5( (string) wp_json_encode( $said ) );
		if ( get_option( self::DUTY ) === $sum ) {
			return;
		}
		if ( doing_action( 'shutdown' ) && function_exists( 'fastcgi_finish_request' ) && ! defined( 'EVO_SUPPORT_TESTING' ) && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			fastcgi_finish_request();
		}
		if ( Evo_Support_Cloud::emit( 'duty', 'team', $said ) ) {
			update_option( self::DUTY, $sum, false );
		}
	}

	public static function blocked( $block, $visitor ): void {
		if ( is_array( $visitor ) && ! empty( $visitor['id'] ) && self::on_cloud() ) {
			Evo_Support_Cloud::emit( 'v' . (int) $visitor['id'], 'forget', array() );
		}
	}

	public static function hear_rooms(): void {
		if ( ! function_exists( 'wordplus_realtime' ) ) {
			return;
		}
		wordplus_realtime()->on( 'room.occupied', array( __CLASS__, 'room_webhook' ) );
		wordplus_realtime()->on( 'room.vacated', array( __CLASS__, 'room_webhook' ) );
	}

	public static function room_webhook( $event ): void {
		$room = (string) ( is_array( $event ) ? ( $event['room'] ?? '' ) : '' );
		if ( ! preg_match( '/^' . preg_quote( Evo_Support_Cloud::room( 'v' ), '/' ) . '(\d+)$/D', $room, $found ) ) {
			return;
		}

		$row = Evo_Support_Visitors::find( (int) $found[1] );
		if ( ! $row ) {
			return;
		}

		if ( 'room.occupied' === ( $event['type'] ?? '' ) ) {
			Evo_Support_Visitors::arrive( $row );
		} elseif ( 'room.vacated' === ( $event['type'] ?? '' ) ) {
			Evo_Support_Visitors::go( $row );
			self::left_pages( $row );
		}
	}

	public static function on(): bool {
		return self::following() || (bool) Evo_Support_Settings::get( 'autoInvite' );
	}

	public static function following(): bool {
		return (bool) Evo_Support_Settings::get( 'browsingOn' );
	}

	const AUTOMATED = '/headlesschrome|phantomjs|puppeteer|playwright|selenium|webdriver|cypress/i';

	public static function people_only(): bool {
		return (bool) apply_filters( 'evo_support_people_only', true );
	}

	public static function not_person( string $agent ): bool {
		if ( '' !== $agent && self::people_only() && 1 === preg_match( self::AUTOMATED, $agent ) ) {
			return true;
		}

		return self::listed( $agent );
	}

	public static function listed( string $agent ): bool {
		$lines = (string) Evo_Support_Settings::get( 'botAgents' );
		if ( '' === $agent || '' === $lines ) {
			return false;
		}
		foreach ( explode( "\n", $lines ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line && false !== mb_stripos( $agent, $line ) ) {
				return true;
			}
		}

		return false;
	}

	private static function hidden( array $visitor ): bool {
		return Evo_Support_Blocks::of_visitor( $visitor ) || self::not_person( (string) ( $visitor['user_agent'] ?? '' ) );
	}

	private static function agent(): string {
		return isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	}

	public static function sdk(): WordPlus_SDK_Browsing {
		static $browsing = null;

		if ( null === $browsing ) {
			$browsing = function_exists( 'wordplus_browsing' ) ? wordplus_browsing() : null;
			if ( ! $browsing ) {
				if ( ! class_exists( 'WordPlus_SDK_Browsing' ) ) {
					require_once EVO_SUPPORT_DIR . 'vendor/sdk/src/class-browsing.php';
				}
				$browsing = new WordPlus_SDK_Browsing();
			}
		}

		return $browsing;
	}

	public static function person_of( array $row ): int {
		if ( (int) $row['user_id'] > 0 ) {
			return (int) $row['user_id'];
		}

		return (int) $row['visitor_id'] < 0 ? (int) $row['visitor_id'] : 0;
	}

	public static function routes( string $ns ): void {
		$id = array(
			'id' => array(
				'type'     => 'integer',
				'required' => true,
			),
		);

		register_rest_route(
			$ns,
			'/chat/visit',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'check_in' ),
				'permission_callback' => array( __CLASS__, 'may_check_in' ),
			)
		);
		register_rest_route(
			$ns,
			'/chat/visit/leave',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'leave' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_visitor' ),
			)
		);
		register_rest_route(
			$ns,
			'/chat/visit/opened',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'visitor_opened' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_visitor' ),
			)
		);
		register_rest_route(
			$ns,
			'/chat/invite',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'visitor_invite' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_visitor' ),
			)
		);
		register_rest_route(
			$ns,
			'/chat/invite/ask',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'visitor_ask' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/inbox/visitors',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'team_list' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/visitors/earlier',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'team_earlier' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'before'   => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'beforeId' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/visitors/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'team_visitor' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			$ns,
			'/inbox/visitors/(?P<id>\d+)/visits/(?P<visit>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'team_past_visit' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => $id + array(
					'visit' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/visitors/gone',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_gone' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'ids' => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'integer' ),
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/visitors/back',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_back' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'ids' => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'integer' ),
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/visitors/(?P<id>\d+)/invite',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'team_invite' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'team_take_back' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/visitors/(?P<id>\d+)/not-person',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_not_person' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				'args'                => $id,
			)
		);
	}

	private static function typed( ?array $visit, ?array $invite = null ): ?array {
		if ( ! $visit ) {
			return null;
		}

		$row = Evo_Support_Visitors::of_person( (int) $visit['person'] );
		if ( ! $row ) {
			return null;
		}

		$visit['visitor'] = (int) $row['id'];
		$visit['invite']  = $invite ?? self::invite_of( (int) $visit['id'] );

		return $visit;
	}

	private static function invite_of( int $id ): array {
		if ( Evo_Support_Inbox_Page::has( 'invite', (string) $id ) ) {
			return (array) Evo_Support_Inbox_Page::get( 'invite', (string) $id );
		}

		return self::invites( array( $id ) )[ $id ] ?? array();
	}

	public static function invites( array $ids ): array {
		global $wpdb;

		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'visits' );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT id, invite FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $table ), $ids ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = array();

		foreach ( (array) $rows as $row ) {
			$invite                    = json_decode( (string) $row['invite'], true );
			$found[ (int) $row['id'] ] = is_array( $invite ) ? $invite : array();
		}

		return $found;
	}

	public static function find( int $id ): ?array {
		return self::typed( self::sdk()->find( $id ) );
	}

	public static function latest( int $visitor ): ?array {
		$row = Evo_Support_Visitors::find( $visitor );

		return $row ? self::typed( self::sdk()->latest( self::person_of( $row ) ) ) : null;
	}

	public static function is_now( array $visit, ?int $now = null ): bool {
		if ( self::sdk()->is_now( $visit, $now ) ) {
			return true;
		}

		$row = isset( $visit['visitor'] ) ? Evo_Support_Visitors::find( (int) $visit['visitor'] ) : null;
		if ( ! $row || ! Evo_Support_Visitors::is_online( $row, $now ) ) {
			return false;
		}
		if ( Evo_Support_Visitors::room_at( $row ) > 0 ) {
			$latest = self::sdk()->latest( self::person_of( $row ) );
			if ( null === $now ) {
				$latest = self::keep_going( $row, $latest );
			}

			return $latest && (int) $latest['id'] === (int) $visit['id'] && ( ! self::stale( $latest, $now ) || self::stayed( $row, $latest, $now ) );
		}

		return ! self::stale( $visit, $now );
	}

	public static function stale( array $visit, ?int $now = null ): bool {
		return ( $now ?? time() ) - WordPlus_SDK_Browsing::seconds( (string) ( $visit['last_seen'] ?? '' ) ) > self::NEW_VISIT_AFTER;
	}

	const KEEP_EVERY = 300;

	public static function stayed( array $row, ?array $visit, ?int $now = null ): bool {
		$here = Evo_Support_Visitors::here_at( $row );
		$room = Evo_Support_Visitors::room_at( $row );
		if ( ! $visit || 0 === $here || 0 === $room || ( $now ?? time() ) - $room > self::RETURN_FOR ) {
			return false;
		}
		if ( isset( ( (array) get_option( Evo_Support_Visitors::EMPTY_ROOMS, array() ) )[ (int) $row['id'] ] ) ) {
			return false;
		}

		$seen = method_exists( 'WordPlus_SDK_Browsing', 'seen' ) ? WordPlus_SDK_Browsing::seen( $visit ) : WordPlus_SDK_Browsing::seconds( (string) $visit['last_seen'] );

		return $here <= $seen + self::NEW_VISIT_AFTER;
	}

	public static function keep_going( array $row, ?array $visit = null ): ?array {
		global $wpdb;

		if ( 0 === Evo_Support_Visitors::here_at( $row ) || 0 === Evo_Support_Visitors::room_at( $row ) ) {
			return $visit;
		}
		$visit = $visit ?? self::sdk()->latest( self::person_of( $row ) );
		if ( ! $visit || time() - WordPlus_SDK_Browsing::seconds( (string) ( $visit['last_seen'] ?? '' ) ) < self::KEEP_EVERY || ! self::stayed( $row, $visit ) ) {
			return $visit;
		}
		$at = current_time( 'mysql', true );
		$wpdb->update( self::sdk()->table(), array( 'last_seen' => $at ), array( 'id' => (int) $visit['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$visit['last_seen'] = $at;

		return $visit;
	}

	public static function on_cloud(): bool {
		return class_exists( 'Evo_Support_Cloud' ) && Evo_Support_Cloud::active();
	}

	public static function in_rooms(): ?array {
		$forced = apply_filters( 'evo_support_live_visitors', null );
		if ( is_array( $forced ) ) {
			return array_values( array_map( 'intval', $forced ) );
		}
		if ( ! self::on_cloud() || ! function_exists( 'wordplus_realtime' ) ) {
			return null;
		}

		$ids    = array();
		$cursor = null;
		$prefix = Evo_Support_Cloud::room( 'v' );
		for ( $i = 0; $i < 20; $i++ ) {
			$page = wordplus_realtime()->list_rooms(
				array(
					'prefix' => $prefix,
					'cursor' => $cursor,
					'limit'  => 1000,
				)
			);
			if ( is_wp_error( $page ) ) {
				return null;
			}
			foreach ( (array) ( $page['rooms'] ?? array() ) as $room ) {
				if ( preg_match( '/^' . preg_quote( $prefix, '/' ) . '(\d+)$/D', (string) ( $room['name'] ?? '' ), $found ) && ( (int) ( $room['count'] ?? 0 ) > 0 || (int) ( $room['connections'] ?? 0 ) > 0 ) ) {
					$ids[] = (int) $found[1];
				}
			}
			$cursor = isset( $page['next'] ) ? (string) $page['next'] : '';
			if ( '' === $cursor || '0' === $cursor ) {
				break;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	private static function page_invite( array $visit ): ?array {
		$state = (string) ( $visit['invite']['state'] ?? '' );
		if ( 'waiting' !== $state && 'shown' !== $state ) {
			return null;
		}

		$by = (int) ( $visit['invite']['by'] ?? 0 );

		return array(
			'visit' => $visit['id'],
			'from'  => 'team',
			'user'  => $by > 0 ? Evo_Support_Identities::present_on( $by ) : null,
			'text'  => (string) $visit['invite']['text'],
			'shown' => 'shown' === $state,
		);
	}

	public static function going_on( int $visitor, bool $online ): ?array {
		$row = Evo_Support_Visitors::find( $visitor );
		if ( ! $row ) {
			return null;
		}
		$person = self::person_of( $row );
		$sdk    = self::sdk();
		if ( Evo_Support_Inbox_Page::has( 'visit', (string) $person ) && method_exists( $sdk, 'going_on_from' ) ) {
			$visit = Evo_Support_Inbox_Page::get( 'visit', (string) $person );
			if ( $online && $visit ) {
				$visit = self::keep_going( $row, $visit );
				Evo_Support_Inbox_Page::set( 'visit', (string) $person, $visit );
			}

			return self::typed( $sdk->going_on_from( $visit, $online ) );
		}
		if ( $online ) {
			self::keep_going( $row );
		}

		return self::typed( $sdk->going_on( $person, $online ) );
	}

	public static function latest_many( array $people ): ?array {
		$sdk = self::sdk();

		return method_exists( $sdk, 'latest_many' ) && method_exists( $sdk, 'going_on_from' ) ? $sdk->latest_many( $people ) : null;
	}

	public static function record( array $visitor, array $page, ?int $now = null ): ?array {
		$saved = self::checked_in( $visitor, $page, $now );

		return $saved ? $saved['visit'] : null;
	}

	private static function checked_in( array $visitor, array $page, ?int $now = null, bool $tell = true ): ?array {
		global $wpdb;

		$saved = self::sdk()->check_in( self::person_of( $visitor ), $page, $now );
		if ( ! $saved ) {
			return null;
		}

		$saved['returning'] = $saved['started'] && self::sdk()->returning( $saved['visit'] );
		if ( $saved['returning'] ) {
			$visitors = Evo_Support_Schema::table( 'visitors' );
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET visits = visits + 1 WHERE id = %d", $visitors, (int) $visitor['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		$saved['visit'] = self::typed( $saved['visit'], $saved['started'] ? array() : null );
		if ( ! $saved['visit'] ) {
			return null;
		}

		if ( null === $now ) {
			Evo_Support_Visitors::touch( $visitor );
		}

		if ( $tell && ( $saved['started'] || $saved['moved'] ) ) {
			self::tell( $saved['visit'] );
		}

		return $saved;
	}

	const SYNC   = 'evo_support_pages';
	const SYNCED = 'evo_support_pages_read';
	const LEFT   = 'evo_support_pages_left';
	const BUDGET = 40;

	public static function schedules( $schedules ): array {
		$schedules = (array) $schedules;
		if ( ! isset( $schedules['evo_support_minute'] ) ) {
			$schedules['evo_support_minute'] = array(
				'interval' => MINUTE_IN_SECONDS,
				'display'  => __( 'Once a minute', 'evo-support' ),
			);
		}

		return $schedules;
	}

	public static function schedule_sync(): void {
		$next = wp_next_scheduled( self::SYNC );
		$need = self::on_cloud() && self::following();

		if ( $need && ! $next ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'evo_support_minute', self::SYNC );
		} elseif ( ! $need && $next ) {
			wp_clear_scheduled_hook( self::SYNC );
		}
	}

	public static function sync_pages( ?int $budget = null ): void {
		global $wpdb;

		if ( ! self::on_cloud() || ! self::following() ) {
			return;
		}

		Evo_Support_Visitors::sweep( true );
		self::tell_duty();

		$until = microtime( true ) + ( $budget ?? self::BUDGET );
		$table = Evo_Support_Schema::table( 'visitors' );
		$here  = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE here_at > '0000-00-00 00:00:00' AND room_at > '0000-00-00 00:00:00' LIMIT 500", $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$read  = self::read_up_to();
		$left  = self::left_queue();
		$ids   = array_unique( array_merge( $left, array_map( 'intval', array_keys( $read ) ), $here ) );
		$next  = array();
		$done  = array();
		$first = array();
		if ( function_exists( 'wordplus_realtime' ) && method_exists( wordplus_realtime(), 'histories' ) && ! has_filter( 'evo_support_pages_history' ) && array() !== $ids ) {
			$asks = array();
			foreach ( $ids as $id ) {
				$asks[ Evo_Support_Cloud::room( 'p' . $id ) ] = array( 'limit' => 100 ) + ( '' !== (string) ( $read[ $id ] ?? '' ) ? array( 'after' => (string) $read[ $id ] ) : array() );
			}
			$first = (array) wordplus_realtime()->histories( $asks );
		}

		foreach ( $ids as $id ) {
			if ( microtime( true ) >= $until ) {
				if ( isset( $read[ $id ] ) || in_array( $id, $here, true ) ) {
					$next[ $id ] = (string) ( $read[ $id ] ?? '' );
				}
				continue;
			}
			$done[] = $id;
			$row    = Evo_Support_Visitors::find( $id );
			if ( ! $row ) {
				continue;
			}
			$last = self::sync_visitor( $row, (string) ( $read[ $id ] ?? '' ), $first[ Evo_Support_Cloud::room( 'p' . $id ) ] ?? null );
			if ( in_array( $id, $here, true ) ) {
				$next[ $id ] = $last;
			}
		}

		update_option( self::SYNCED, $next, false );
		$queue = array_values( array_diff( self::left_queue(), $done ) );
		update_option( self::LEFT, $queue, false );
	}

	public static function left_pages( array $row ): void {
		if ( ! self::on_cloud() || ! self::following() ) {
			return;
		}

		$queue = self::left_queue();
		if ( ! in_array( (int) $row['id'], $queue, true ) ) {
			$queue[] = (int) $row['id'];
			update_option( self::LEFT, array_slice( $queue, -1000 ), false );
		}
	}

	private static function left_queue(): array {
		wp_cache_delete( self::LEFT, 'options' );

		return array_map( 'intval', (array) get_option( self::LEFT, array() ) );
	}

	private static function read_up_to(): array {
		wp_cache_delete( self::SYNCED, 'options' );

		return array_map( 'strval', (array) get_option( self::SYNCED, array() ) );
	}

	public static function uninstall_pages(): void {
		delete_option( self::SYNCED );
		delete_option( self::LEFT );
		delete_option( Evo_Support_Visitors::GONE );
		delete_option( self::DUTY );
		delete_option( self::UNENDED );
	}

	public static function sync_visitor( array $row, string $after, $first = null ): string {
		$room = Evo_Support_Cloud::room( 'p' . (int) $row['id'] );

		for ( $turn = 0; $turn < 5; $turn++ ) {
			$ask = array( 'limit' => 100 ) + ( '' !== $after ? array( 'after' => $after ) : array() );
			if ( 0 === $turn && is_array( $first ) ) {
				$page = $first;
				if ( empty( $page['events'] ) ) {
					break;
				}
				$after = self::replay( $row, $page, $after );
				if ( empty( $page['more'] ) ) {
					break;
				}
				continue;
			}
			$page = apply_filters( 'evo_support_pages_history', null, $room, $after );
			if ( ! is_array( $page ) ) {
				if ( ! function_exists( 'wordplus_realtime' ) ) {
					break;
				}
				$page = wordplus_realtime()->in( $room )->history( $ask );
			}
			if ( is_wp_error( $page ) || empty( $page['events'] ) ) {
				break;
			}

			$after = self::replay( $row, $page, $after );

			if ( empty( $page['more'] ) ) {
				break;
			}
		}

		return $after;
	}

	private static function replay( array $row, array $page, string $after ): string {
		$blocked = Evo_Support_Blocks::holding( $row );
		foreach ( (array) $page['events'] as $event ) {
			if ( $blocked ) {
				$after = (string) ( $event['id'] ?? $after );
				continue;
			}
			$after = (string) ( $event['id'] ?? $after );
			$data  = $event['data'] ?? null;
			if ( 'sight' === ( $event['event'] ?? '' ) && is_array( $data ) ) {
				$visit = self::latest( (int) $row['id'] );
				$at    = (int) ( $event['at'] ?? 0 );
				if ( $visit && $at >= WordPlus_SDK_Browsing::seconds( $visit['started_at'] ) * 1000 ) {
					self::see( $visit, self::sight_of( $data['state'] ?? '' ), $at );
				}
				continue;
			}
			if ( 'page' !== ( $event['event'] ?? '' ) || ! is_array( $data ) || empty( $data['url'] ) ) {
				continue;
			}

			$at    = (int) floor( (int) ( $event['at'] ?? 0 ) / 1000 );
			$visit = self::latest( (int) $row['id'] );
			if ( $at <= 0 || ( $visit && $at <= WordPlus_SDK_Browsing::seconds( $visit['page_at'] ) ) ) {
				continue;
			}

			$said = array(
				'url'   => (string) $data['url'],
				'title' => (string) ( $data['title'] ?? '' ),
			);
			if ( isset( $data['kind'] ) && is_string( $data['kind'] ) && '' !== sanitize_key( $data['kind'] ) ) {
				$said['kind'] = sanitize_key( $data['kind'] );
			}
			self::checked_in( $row, $said, $at, false );
		}

		return $after;
	}

	public static function source( string $referrer, array $utm = array() ): array {
		self::sdk();

		return WordPlus_SDK_Browsing::source( $referrer, $utm );
	}

	private static function set_invite( int $id, array $invite ): void {
		$visit = self::find( $id );
		if ( ! $visit ) {
			return;
		}

		foreach ( array( 'opened', 'sight', 'sightAt' ) as $beside ) {
			if ( ! empty( $visit['invite'][ $beside ] ) && ! isset( $invite[ $beside ] ) ) {
				$invite[ $beside ] = $visit['invite'][ $beside ];
			}
		}
		$was   = (string) ( $visit['invite']['state'] ?? '' );
		$saved = self::keep( $visit, $invite );

		$shown = $saved ? self::page_invite( $saved ) : null;
		if ( $shown && ! $shown['shown'] && self::on_cloud() ) {
			Evo_Support_Cloud::emit( 'v' . (int) $saved['visitor'], 'invite', $shown );
		}
		if ( $saved && ! $shown && 'waiting' === $was && self::on_cloud() ) {
			Evo_Support_Cloud::emit( 'v' . (int) $saved['visitor'], 'withdrawn', array( 'visit' => (int) $saved['id'] ) );
		}
	}

	private static function keep( array $visit, array $invite, bool $tell = true ): ?array {
		global $wpdb;

		$id    = (int) $visit['id'];
		$table = Evo_Support_Schema::table( 'visits' );
		$now   = current_time( 'mysql', true );
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"INSERT INTO %i ( id, visitor, pages, invite, started_at, last_seen ) VALUES ( %d, %d, '[]', %s, %s, %s ) ON DUPLICATE KEY UPDATE visitor = VALUES( visitor ), invite = VALUES( invite ), last_seen = VALUES( last_seen )",
				$table,
				$id,
				(int) $visit['visitor'],
				(string) wp_json_encode( (object) $invite ),
				$now,
				$now
			)
		);
		$saved = self::find( $id );
		if ( $tell ) {
			self::tell( $saved );
		}

		return $saved;
	}

	public static function sight_of( $value ): string {
		return is_string( $value ) && in_array( $value, self::SIGHTS, true ) ? $value : '';
	}

	public static function see( array $visit, string $sight, int $at, bool $tell = true ): ?array {
		$invite = (array) ( $visit['invite'] ?? array() );
		if ( '' === $sight || ( $invite['sight'] ?? '' ) === $sight || $at <= (int) ( $invite['sightAt'] ?? 0 ) ) {
			return null;
		}

		return self::keep(
			$visit,
			array(
				'sight'   => $sight,
				'sightAt' => $at,
			) + $invite,
			$tell
		);
	}

	public static function visitor_opened( $request = null, ?int $now = null ): WP_REST_Response {
		$visitor = self::following() ? Evo_Support_Visitors::current( false ) : null;
		$visit   = $visitor && ! Evo_Support_Blocks::holding( $visitor ) ? self::going_on( (int) $visitor['id'], true ) : null;
		if ( $visit ) {
			self::keep( $visit, array( 'opened' => $now ?? (int) round( microtime( true ) * 1000 ) ) + $visit['invite'] );
		}

		return new WP_REST_Response( array( 'kept' => (bool) $visit ) );
	}

	private static function tell( ?array $visit ): void {
		if ( $visit && self::following() ) {
			Evo_Support_Events::add( 'team', 'visit', array( 'visitor' => $visit['visitor'] ) + self::told_row( $visit ) );
		}
	}

	private static function told_row( array $visit ): array {
		$visitor = Evo_Support_Visitors::find( (int) $visit['visitor'] );
		if ( ! $visitor || self::hidden( $visitor ) || ! Evo_Support_Visitors::is_online( $visitor ) ) {
			return array();
		}

		$cart = '';
		if ( class_exists( 'Evo_Support_Integrations' ) ) {
			$carts = Evo_Support_Integrations::carts( array( (int) $visitor['id'] ) );
			$one   = $carts[ (int) $visitor['id'] ] ?? array();
			$cart  = isset( $one['total'] ) && ! empty( $one['items'] ) ? (string) $one['total'] : '';
		}

		return array(
			'row'      => array(
				'visitor' => Evo_Support_Visitors::present( $visitor ),
				'visit'   => self::present( $visit ),
				'cart'    => $cart,
			),
			'silentAt' => 0 === Evo_Support_Visitors::room_at( $visitor ) ? Evo_Support_Time::ms( $visitor['last_seen'] ) + Evo_Support_Visitors::ONLINE_FOR * 1000 : 0,
		);
	}

	public static function pages( int $visitor ): array {
		$visit = self::latest( $visitor );
		if ( ! $visit ) {
			return array();
		}

		$pages = self::present( $visit )['pages'];
		$row   = Evo_Support_Visitors::find( $visitor );
		if ( $row && ! $pages[0]['now'] && self::going_on( $visitor, Evo_Support_Visitors::is_online( $row ) ) ) {
			$pages[0]['now'] = true;
		}

		return $pages;
	}

	public static function came_from( int $visitor ): ?array {
		$visit = self::latest( $visitor );
		if ( ! $visit ) {
			return null;
		}

		$seen = self::sdk()->present( $visit );
		return array(
			'source'      => (string) ( $seen['source'] ?? '' ),
			'referrer'    => (string) ( $seen['referrer'] ?? '' ),
			'referrerUrl' => (string) ( $seen['referrerUrl'] ?? '' ),
			'campaign'    => self::campaign( (string) ( $seen['entryUrl'] ?? '' ), (string) ( $seen['referrer'] ?? '' ) ),
		);
	}

	public static function campaign( string $entry, string $name = '' ): string {
		$query = (string) wp_parse_url( $entry, PHP_URL_QUERY );
		if ( '' === $query ) {
			return '';
		}

		parse_str( $query, $args );
		$parts = array();
		foreach ( array( 'utm_campaign', 'utm_content' ) as $key ) {
			$value = isset( $args[ $key ] ) && is_string( $args[ $key ] ) ? trim( sanitize_text_field( $args[ $key ] ) ) : '';
			if ( '' !== $value && 0 !== strcasecmp( $value, $name ) && ! in_array( $value, $parts, true ) ) {
				$parts[] = mb_substr( $value, 0, 100 );
			}
		}

		return implode( ' / ', $parts );
	}

	public static function present( array $visit ): array {
		$invite = (array) ( $visit['invite'] ?? array() );
		$seen   = self::sdk()->present( $visit );
		unset( $seen['person'] );
		$seen['campaign'] = self::campaign( (string) ( $seen['entryUrl'] ?? '' ), (string) ( $seen['referrer'] ?? '' ) );
		$seen['online'] = self::is_now( $visit );
		if ( $seen['online'] && ! empty( $seen['pages'] ) ) {
			$seen['pages'][0]['now'] = true;
		}

		return array_merge(
			$seen,
			array(
				'visitor' => (int) $visit['visitor'],
				'opened'  => (int) ( $invite['opened'] ?? 0 ),
				'sight'   => self::sight_of( $invite['sight'] ?? '' ),
				'sightAt' => (int) ( $invite['sightAt'] ?? 0 ),
				'invite'  => empty( $invite['state'] ) ? null : array(
					'state'        => (string) $invite['state'],
					'by'           => (int) ( $invite['by'] ?? 0 ),
					'byName'       => ! empty( $invite['by'] ) ? Evo_Support_Team::first_name( (int) $invite['by'] ) : '',
					'rule'         => (string) ( $invite['ruleName'] ?? '' ),
					'from'         => (string) ( $invite['from'] ?? 'team' ),
					'text'         => (string) ( $invite['text'] ?? '' ),
					'at'           => (int) ( $invite['at'] ?? 0 ),
					'conversation' => (int) ( $invite['conversation'] ?? 0 ),
				),
			)
		);
	}

	public static function may_check_in() {
		if ( 0 === Evo_Support_Visitors::guest_id() && ! is_user_logged_in() ) {
			return true;
		}

		return Evo_Support_Rest::is_visitor();
	}

	public static function signed_in( array $visitor, $user ): ?array {
		$website = Evo_Support_Websites::here();
		if ( ! is_array( $user ) || (int) $visitor['user_id'] > 0 || Evo_Support_Websites::THIS_SITE === $website ) {
			return null;
		}

		$email = sanitize_email( (string) ( $user['email'] ?? '' ) );
		if ( ! is_email( $email ) || ! Evo_Support_Websites::signed( $website, $email, (string) ( $user['signature'] ?? '' ) ) ) {
			return null;
		}

		$fields = array(
			'email'    => $email,
			'identity' => 'signed',
		);
		$name   = mb_substr( sanitize_text_field( (string) ( $user['name'] ?? '' ) ), 0, 190 );
		if ( '' !== $name ) {
			$fields['name'] = $name;
		}

		$same = strtolower( (string) $visitor['email'] ) === strtolower( $email ) && 'signed' === (string) ( $visitor['identity'] ?? '' ) && ( '' === $name || $name === (string) $visitor['name'] );
		if ( $same ) {
			return null;
		}

		Evo_Support_Visitors::update( (int) $visitor['id'], $fields );

		return Evo_Support_Visitors::find( (int) $visitor['id'] );
	}

	public static function check_in( WP_REST_Request $request ) {
		$none = new WP_REST_Response(
			array(
				'visit'  => null,
				'follow' => false,
				'every'  => self::EVERY,
			)
		);

		if ( ! self::following() || Evo_Support_Client::crawler() || self::not_person( self::agent() ) || ! self::consented() || ! Evo_Support_Websites::feature_on( 'browsing' ) ) {
			return $none;
		}

		$token = Evo_Support_Visitors::make_guest( $request );

		if ( Evo_Support_Blocks::holding( Evo_Support_Visitors::current( false ) ) ) {
			return $none;
		}

		$visitor = Evo_Support_Visitors::current();
		if ( ! $visitor ) {
			return $none;
		}

		$named = self::signed_in( $visitor, $request->get_param( 'user' ) );
		if ( $named ) {
			$visitor = $named;
			$block = Evo_Support_Blocks::holding( $visitor );
			if ( $block ) {
				Evo_Support_Blocks::caught( $visitor, $block );
				return $none;
			}
		}

		$saved = self::checked_in( $visitor, WordPlus_SDK_Browsing::page_of( $request ), null, false );
		if ( ! $saved ) {
			return $none;
		}
		$visit = $saved['visit'];

		if ( $saved['started'] ) {
			$details = array_intersect_key( (array) $request->get_param( 'details' ), array_flip( array( 'language', 'timezone' ) ) );
			$fields  = array_merge( $details, Evo_Support_Client::details() );
			Evo_Support_Visitors::update( (int) $visitor['id'], $fields );
			$visitor = array_merge( $visitor, array_intersect_key( $fields, $visitor ) );
			if ( $saved['returning'] ) {
				$visitor['visits'] = (int) $visitor['visits'] + 1;
			}
		}
		if ( $saved['started'] || $saved['moved'] ) {
			Evo_Support_Rest::remember_cart( $visitor );
		}

		$invite = self::page_invite( $visit );
		$follow = self::follow();
		$live   = self::on_cloud() && Evo_Support_Websites::live( Evo_Support_Visitors::website_of( $visitor ) );
		$room   = $live ? 'v' . (int) $visitor['id'] : '';

		$seen = $live ? self::see( $visit, self::sight_of( $request->get_param( 'sight' ) ), (int) round( microtime( true ) * 1000 ), false ) : null;
		if ( $seen ) {
			$visit = $seen;
		}

		$room_at = Evo_Support_Visitors::room_at( $visitor );
		if ( '' !== $room || $room_at > 0 ) {
			global $wpdb;
			$wpdb->update( Evo_Support_Schema::table( 'visitors' ), array( 'room_at' => '' !== $room ? current_time( 'mysql', true ) : '0000-00-00 00:00:00' ), array( 'id' => (int) $visitor['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
		if ( '' === $room ) {
			Evo_Support_Visitors::page_is( (int) $visitor['id'], (string) $request->get_param( 'page' ) );
		}
		if ( $saved['started'] || $saved['moved'] || $named || $seen ) {
			self::tell( $visit );
		}
		Evo_Support_Visitors::sweep();

		$extra = array();
		if ( '' !== $token ) {
			$extra['token'] = $token;
		}
		$pages = '' !== $room ? 'p' . (int) $visitor['id'] : '';
		if ( '' !== $room ) {
			self::schedule_sync();
		}
		$grant = '' !== $room ? Evo_Support_Cloud::grant( array( $room, $pages, 'duty' ) ) : null;
		if ( $grant ) {
			$extra['grant'] = $grant;
		}
		if ( '' !== $room ) {
			$extra['duty'] = 'duty';
			$extra['website'] = Evo_Support_Websites::here();
			$extra['at'] = (int) round( microtime( true ) * 1000 );
			self::team_changed( 0, 'team', 'presence' );
		}

		return new WP_REST_Response(
			$extra + array(
				'visit'  => array(
					'id'        => $visit['id'],
					'count'     => $visit['count'],
					'startedAt' => WordPlus_SDK_Browsing::seconds( $visit['started_at'] ) * 1000,
					'source'    => $visit['source'],
					'first'     => (int) $visitor['visits'] <= 1,
					'country'   => (string) $visitor['country'],
				),
				'invite' => $invite,
				'team'   => self::faces(),
				'facts'  => (object) ( class_exists( 'Evo_Support_Integrations' ) ? Evo_Support_Integrations::facts() : array() ),
				'follow' => $follow,
				'every'  => self::EVERY,
				'room'   => $room,
				'pages'  => $pages,
			)
		);
	}

	public static function leave( $request = null ): WP_REST_Response {
		$request = $request instanceof WP_REST_Request ? $request : new WP_REST_Request();
		$visitor = self::following() ? Evo_Support_Visitors::current( false ) : null;
		if ( $visitor && ! Evo_Support_Blocks::holding( $visitor ) ) {
			Evo_Support_Visitors::left( $visitor, (string) $request->get_param( 'page' ) );
		}

		return new WP_REST_Response( array( 'left' => (bool) $visitor ) );
	}

	public static function follow( $follow = false ): bool {
		return (bool) $follow || ( self::following() && Evo_Support_Team::watching() );
	}

	public static function allowed( $allowed, $person = 0 ): bool {
		if ( $allowed ) {
			return true;
		}

		return self::following() && self::consented() && ! Evo_Support_Blocks::holding( Evo_Support_Visitors::of_person( (int) $person ) );
	}

	public static function consented(): bool {
		if ( 'consent' !== Evo_Support_Settings::get( 'consent' ) ) {
			return true;
		}

		return function_exists( 'wp_has_consent' ) && ( wp_has_consent( 'statistics' ) || wp_has_consent( 'marketing' ) );
	}

	public static function visitor_invite( WP_REST_Request $request ) {
		$visitor = Evo_Support_Visitors::current( false );
		$visit   = self::find( (int) $request->get_param( 'visit' ) );

		if ( ! $visitor || ! $visit || $visit['visitor'] !== (int) $visitor['id'] ) {
			return new WP_Error( 'evo_support_no_visit', __( 'This visit does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		if ( Evo_Support_Blocks::holding( $visitor ) ) {
			return new WP_REST_Response( array( 'ok' => true ) );
		}

		$action = (string) $request->get_param( 'action' );
		$invite = $visit['invite'];
		$rule   = sanitize_key( (string) $request->get_param( 'rule' ) );

		if ( 'shown' === $action && '' !== $rule ) {
			$found = self::rule( $rule );
			if ( ! $found || ! Evo_Support_Websites::feature_on( 'invites' ) ) {
				return new WP_Error( 'evo_support_no_rule', __( 'This rule does not exist.', 'evo-support' ), array( 'status' => 404 ) );
			}

			$user = absint( $request->get_param( 'user' ) );
			$user = in_array( $user, self::invitable(), true ) ? $user : 0;
			$from = 'assistant' === $found['from'] || ( 'either' === $found['from'] && ! Evo_Support_Team::is_member( $user ) ) ? 'assistant' : 'team';

			Evo_Support_Invitations::count( $rule, 'shown' );
			self::set_invite(
				$visit['id'],
				array(
					'state'    => 'shown',
					'rule'     => $rule,
					'ruleName' => $found['name'],
					'from'     => $from,
					'by'       => 'team' === $from && Evo_Support_Team::is_member( $user ) ? $user : 0,
					'text'     => $found['text'],
					'at'       => time() * 1000,
				)
			);
		} elseif ( 'shown' === $action && 'waiting' === ( $invite['state'] ?? '' ) ) {
			self::set_invite( $visit['id'], array( 'state' => 'shown' ) + $invite );
		} elseif ( 'closed' === $action && in_array( $invite['state'] ?? '', array( 'waiting', 'shown' ), true ) ) {
			self::set_invite( $visit['id'], array( 'state' => 'closed' ) + $invite );
		}

		return new WP_REST_Response( array( 'ok' => true ) );
	}

	public static function faces( string $website = '' ): array {
		if ( ! Evo_Support_Identities::any() ) {
			return array_map( array( 'Evo_Support_Team', 'face' ), self::inviters() );
		}

		return array_map(
			static function ( $user ) use ( $website ) {
				return Evo_Support_Identities::over( Evo_Support_Team::face( $user ), Evo_Support_Identities::face_on( (int) $user, 0, $website ) );
			},
			self::inviters()
		);
	}

	public static function inviters(): array {
		return Evo_Support_Hours::team_answers() ? array_values( array_map( 'intval', Evo_Support_Team::online() ) ) : array();
	}

	public static function invitable(): array {
		$offered = array_map( 'intval', Evo_Support_Offers::members( Evo_Support_Websites::here() ) );

		return array_values( array_intersect( self::inviters(), $offered ) );
	}

	const TOKEN_FOR = DAY_IN_SECONDS;

	public static function visitor_ask( WP_REST_Request $request ) {
		$none = new WP_REST_Response( array( 'invite' => null ) );

		if ( ! Evo_Support_Settings::get( 'autoInvite' ) || Evo_Support_Client::crawler() || ! Evo_Support_Websites::feature_on( 'invites' ) ) {
			return $none;
		}

		$slow = Evo_Support_Limits::hit( 'visit', Evo_Support_Limits::who() );
		if ( is_wp_error( $slow ) ) {
			return $slow;
		}

		$rule = self::rule( sanitize_key( (string) $request->get_param( 'rule' ) ) );
		if ( ! $rule || empty( $rule['on'] ) || empty( $rule['conditions'] ) ) {
			return $none;
		}

		$visitor = Evo_Support_Visitors::current( false );
		if ( Evo_Support_Blocks::holding( $visitor ) ) {
			return $none;
		}
		foreach ( (array) $rule['conditions'] as $condition ) {
			if ( class_exists( 'Evo_Support_Integrations' ) && false === Evo_Support_Integrations::check_condition( (string) ( $condition['type'] ?? '' ), $condition['value'] ?? '', $visitor ) ) {
				return $none;
			}
		}

		$online = self::invitable();
		$seen   = absint( $request->get_param( 'user' ) );
		$member = in_array( $seen, $online, true ) ? $seen : (int) ( $online[0] ?? 0 );
		$from   = 'assistant' === $rule['from'] || ( 'either' === $rule['from'] && 0 === $member ) ? 'assistant' : 'team';
		$start = (int) ( $rule['department'] ?? 0 );
		if ( ( 'team' === $from && 0 === $member ) || ( 'assistant' === $from && ! Evo_Support_Assistant::ready_for( $start > 0 ? array( 'department' => $start ) : null ) ) ) {
			return $none;
		}

		$by     = 'team' === $from ? $member : 0;
		$at     = time();
		$invite = array(
			'state'    => 'shown',
			'rule'     => (string) $rule['id'],
			'ruleName' => (string) $rule['name'],
			'from'     => $from,
			'by'       => $by,
			'text'     => (string) $rule['text'],
			'at'       => $at * 1000,
		);

		$visit = self::find( absint( $request->get_param( 'visit' ) ) );
		$on    = $visitor && $visit && $visit['visitor'] === (int) $visitor['id'] ? $visit : null;
		if ( $on && in_array( $on['invite']['state'] ?? '', array( 'waiting', 'shown', 'answered' ), true ) ) {
			return $none;
		}
		if ( $on ) {
			self::set_invite( $on['id'], $invite );
		}

		Evo_Support_Invitations::count( (string) $rule['id'], 'shown' );

		return new WP_REST_Response(
			array(
				'invite' => array(
					'visit' => $on ? $on['id'] : 0,
					'rule'  => (string) $rule['id'],
					'from'  => $from,
					'user'  => $by > 0 ? Evo_Support_Identities::present_on( $by, (int) $start ) : null,
					'text'  => (string) $rule['text'],
					'token' => self::token( (string) $rule['id'], $from, $by, $at, self::holder() ),
					'department' => $start,
				),
			)
		);
	}

	public static function token( string $rule, string $from, int $by, int $at, string $holder = '' ): string {
		$data = implode( '.', array( $rule, $from, $by, $at ) );

		return $data . '.' . substr( hash_hmac( 'sha256', 'evo-support-invite|' . $data . ( '' !== $holder ? '|' . $holder : '' ), wp_salt( 'nonce' ) ), 0, 32 );
	}

	private static function holder(): string {
		$who = Evo_Support_Limits::who();

		return '' !== $who ? $who : 'ip:' . Evo_Support_Client::raw_ip( Evo_Support_Client::server() );
	}

	private static function holders_of( array $visitor ): array {
		$user  = (int) ( $visitor['user_id'] ?? 0 );
		$guest = (int) ( $visitor['visitor_id'] ?? 0 );
		$who   = $user > 0 ? 'u' . $user : ( $guest < 0 ? 'g' . $guest : '' );

		return array_values( array_filter( array( $who, 'ip:' . Evo_Support_Client::raw_ip( Evo_Support_Client::server() ) ) ) );
	}

	public static function invited_department( array $visitor, int $visit_id, string $token ): int {
		$visit = $visit_id > 0 ? self::find( $visit_id ) : null;
		if ( $visit && $visit['visitor'] === (int) $visitor['id'] && in_array( $visit['invite']['state'] ?? '', array( 'waiting', 'shown', 'closed' ), true ) ) {
			$invite = $visit['invite'];
		} else {
			$invite = '' !== $token ? self::from_token( $token, null, self::holders_of( $visitor ) ) : null;
		}
		$rule = ! empty( $invite['rule'] ) ? self::rule( (string) $invite['rule'] ) : null;

		return $rule ? (int) ( $rule['department'] ?? 0 ) : 0;
	}

	public static function from_token( string $token, ?int $now = null, array $holders = array( '' ) ): ?array {
		$parts = explode( '.', $token );
		if ( 5 !== count( $parts ) ) {
			return null;
		}

		list( $rule, $from, $by, $at ) = $parts;
		$signed                        = false;
		foreach ( $holders as $holder ) {
			$signed = $signed || hash_equals( self::token( sanitize_key( $rule ), $from, (int) $by, (int) $at, (string) $holder ), $token );
		}
		if ( ! $signed || ( $now ?? time() ) - (int) $at > self::TOKEN_FOR ) {
			return null;
		}

		$found = self::rule( $rule );
		if ( ! $found ) {
			return null;
		}

		return array(
			'state'    => 'shown',
			'rule'     => $rule,
			'ruleName' => (string) $found['name'],
			'from'     => 'assistant' === $from ? 'assistant' : 'team',
			'by'       => (int) $by,
			'text'     => (string) $found['text'],
			'at'       => (int) $at * 1000,
		);
	}

	private static function rule( string $id ): ?array {
		foreach ( (array) Evo_Support_Settings::get( 'rules' ) as $rule ) {
			if ( is_array( $rule ) && ( $rule['id'] ?? '' ) === $id ) {
				return $rule;
			}
		}

		return null;
	}

	public static function opened( int $conversation, array $visitor, int $visit_id, string $token = '', string $page = '' ): void {
		$visit = $visit_id > 0 ? self::find( $visit_id ) : null;
		if ( $visit && $visit['visitor'] === (int) $visitor['id'] && in_array( $visit['invite']['state'] ?? '', array( 'waiting', 'shown', 'closed' ), true ) ) {
			$invite = $visit['invite'];
			$page   = $visit['title'];
		} else {
			$visit  = null;
			$invite = '' !== $token ? self::from_token( $token, null, self::holders_of( $visitor ) ) : null;
			if ( ! $invite ) {
				return;
			}
		}

		$by     = (int) ( $invite['by'] ?? 0 );
		$team   = 'assistant' !== ( $invite['from'] ?? 'team' ) && Evo_Support_Team::is_member( $by );

		if ( $team ) {
			Evo_Support_Conversations::update( $conversation, array( 'assigned' => $by ) );
		}

		Evo_Support_Messages::event(
			$conversation,
			'invited',
			array(
				'by'      => $team ? $by : 0,
				'rule'    => (string) ( $invite['ruleName'] ?? '' ),
				'visitor' => Evo_Support_Mail::site_name(),
				'page'    => $page,
			)
		);

		$bot = $team ? null : Evo_Support_Assistants::for_chat( Evo_Support_Conversations::find( $conversation ) );

		$meta = array( 'invitation' => true );
		if ( $bot ) {
			$meta['assistant'] = Evo_Support_Assistants::signature( (int) $bot['id'] );
		}
		$started = $team && Evo_Support_Identities::any() ? Evo_Support_Conversations::find( $conversation ) : null;
		if ( $started ) {
			$as         = Evo_Support_Identities::in_conversation( $by, $started );
			$meta['as'] = $as > 0 ? Evo_Support_Identities::kept( $as ) : 0;
			Evo_Support_Identities::replied( $conversation, $by, $as );
		}

		Evo_Support_Messages::add(
			$conversation,
			array(
				'author_type' => $team ? 'team' : 'bot',
				'author'      => $team ? $by : (int) ( $bot['id'] ?? 0 ),
				'kind'        => 'text',
				'text'        => (string) ( $invite['text'] ?? '' ),
				'meta'        => $meta,
			)
		);

		Evo_Support_Messages::event( $conversation, 'invite_answered', array( 'by' => $team ? $by : 0 ) );

		if ( ! empty( $invite['rule'] ) ) {
			Evo_Support_Invitations::count( (string) $invite['rule'], 'answered' );
		}

		if ( $visit ) {
			self::set_invite(
				$visit['id'],
				array(
					'state'        => 'answered',
					'conversation' => $conversation,
				) + $invite
			);
		}
	}

	public static function team_list(): WP_REST_Response {
		if ( ! self::following() ) {
			return new WP_REST_Response(
				array(
					'visitors' => array(),
					'chats'    => array(),
				)
			);
		}

		list( $list, $chats, $expires ) = self::on_site();

		$carts = class_exists( 'Evo_Support_Integrations' ) && $list ? Evo_Support_Integrations::carts( array_keys( $list ) ) : array();
		foreach ( $list as $id => $entry ) {
			$list[ $id ]['cart'] = isset( $carts[ $id ]['total'] ) && ! empty( $carts[ $id ]['items'] ) ? (string) $carts[ $id ]['total'] : '';
		}

		return new WP_REST_Response(
			array(
				'visitors'  => array_values( $list ),
				'chats'     => $chats,
				'expires'   => $expires,
				'returning' => self::returning(),
			)
		);
	}

	const EARLIER = 30;

	public static function team_earlier( WP_REST_Request $request ): WP_REST_Response {
		$none = new WP_REST_Response(
			array(
				'visitors' => array(),
				'next'     => null,
			)
		);
		if ( ! self::following() || ! method_exists( self::sdk(), 'latest_each' ) ) {
			return $none;
		}

		list( $list, $chats ) = self::on_site();
		$here                  = array_fill_keys( array_map( 'intval', array_keys( $list ) ), true );
		foreach ( $chats as $chat ) {
			$here[ (int) ( $chat['visitor']['id'] ?? 0 ) ] = true;
		}

		$visits  = self::sdk()->latest_each( self::EARLIER, (int) floor( (int) $request->get_param( 'before' ) / 1000 ), (int) $request->get_param( 'beforeId' ) );
		$invites = self::invites( array_column( $visits, 'id' ) );
		$out     = array();

		foreach ( $visits as $one ) {
			$visitor = Evo_Support_Visitors::of_person( (int) $one['person'] );
			if ( ! $visitor || isset( $here[ (int) $visitor['id'] ] ) || self::hidden( $visitor ) ) {
				continue;
			}
			$here[ (int) $visitor['id'] ] = true;

			$visit             = self::present( self::typed( $one, $invites[ $one['id'] ] ?? array() ) );
			$visit['online']   = false;
			$visit['pages'][0] = array( 'now' => false ) + $visit['pages'][0];
			$out[]             = array(
				'visitor' => Evo_Support_Visitors::present( $visitor ),
				'visit'   => $visit,
				'cart'    => '',
			);
		}

		$last = end( $visits );

		return new WP_REST_Response(
			array(
				'visitors' => $out,
				'next'     => $last && count( $visits ) >= self::EARLIER ? array(
					'before'   => ( method_exists( 'WordPlus_SDK_Browsing', 'seen' ) ? WordPlus_SDK_Browsing::seen( $last ) : WordPlus_SDK_Browsing::seconds( $last['last_seen'] ) ) * 1000,
					'beforeId' => (int) $last['id'],
				) : null,
			)
		);
	}

	private static function on_site(): array {
		Evo_Support_Visitors::sweep();
		$here    = array();
		$expires = 0;
		foreach ( Evo_Support_Visitors::here() as $visitor ) {
			if ( 0 === Evo_Support_Visitors::room_at( $visitor ) ) {
				$silent  = Evo_Support_Time::ms( $visitor['last_seen'] ) + Evo_Support_Visitors::ONLINE_FOR * 1000;
				$expires = 0 === $expires ? $silent : min( $expires, $silent );
			}
			if ( ! self::hidden( $visitor ) ) {
				self::keep_going( $visitor );
			}
			$one = self::hidden( $visitor ) ? null : self::sdk()->going_on( self::person_of( $visitor ), true );
			if ( $one && Evo_Support_Visitors::room_at( $visitor ) > 0 && self::stale( $one ) ) {
				continue;
			}
			if ( $one ) {
				$here[] = array( $visitor, $one );
			}
		}
		$invites = self::invites( array_map( static fn ( $pair ) => (int) $pair[1]['id'], $here ) );
		$list    = array();

		foreach ( $here as list( $visitor, $one ) ) {
			$visit                         = self::typed( $one, $invites[ $one['id'] ] ?? array() );
			$list[ (int) $visitor['id'] ] = array(
				'visitor' => Evo_Support_Visitors::present( $visitor ),
				'visit'   => self::present( $visit ),
				'cart'    => '',
			);
		}

		$chats = self::chats_on_site( $list );

		return array( $list, $chats, $expires );
	}

	private static function chats_on_site( array &$list ): array {
		global $wpdb;

		$conversations = Evo_Support_Schema::table( 'conversations' );
		$visitors      = Evo_Support_Schema::table( 'visitors' );
		$ids           = $wpdb->get_col( $wpdb->prepare( "SELECT c.id FROM %i c JOIN %i v ON v.id = c.visitor WHERE c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' ORDER BY c.updated_at DESC, c.id DESC LIMIT 100", $conversations, $visitors ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$user          = get_current_user_id();
		$chats         = array();
		$chatting      = array();

		foreach ( array_map( 'intval', (array) $ids ) as $id ) {
			$row = Evo_Support_Conversations::find( $id );
			if ( ! $row || isset( $chatting[ $row['visitor'] ] ) ) {
				continue;
			}
			if ( ! isset( $list[ $row['visitor'] ] ) ) {
				$visitor = Evo_Support_Visitors::find( (int) $row['visitor'] );
				if ( ! $visitor || ! Evo_Support_Visitors::is_online( $visitor ) ) {
					continue;
				}
			}
			$chatting[ $row['visitor'] ] = true;

			$invite = $list[ $row['visitor'] ]['visit']['invite'] ?? null;
			if ( $invite && (int) $invite['conversation'] === $id ) {
				continue;
			}

			unset( $list[ $row['visitor'] ] );
			$chats[] = Evo_Support_Conversations::present_for_team( $row, $user );
		}

		return $chats;
	}

	const GONE_ASKED = 200;

	public static function team_gone( WP_REST_Request $request ) {
		$ids    = array_slice( array_unique( array_filter( array_map( 'intval', (array) $request['ids'] ) ) ), 0, self::GONE_ASKED );
		$joined = time() - Evo_Support_Visitors::JOINING;
		$in     = false;
		$online = array();
		foreach ( $ids as $id ) {
			$row = Evo_Support_Visitors::find( $id );
			if ( ! $row ) {
				continue;
			}
			if ( Evo_Support_Visitors::here_at( $row ) > 0 && Evo_Support_Visitors::room_at( $row ) > 0 && Evo_Support_Visitors::room_at( $row ) < $joined ) {
				if ( false === $in ) {
					$in = self::in_rooms();
				}
				if ( null !== $in && ! in_array( $id, $in, true ) ) {
					Evo_Support_Visitors::go( $row, true );
					self::left_pages( $row );
				}
			} elseif ( 0 === Evo_Support_Visitors::here_at( $row ) && Evo_Support_Visitors::waiting_to_say( $id ) ) {
				Evo_Support_Visitors::say_left( $id );
			}
			$row           = Evo_Support_Visitors::find( $id );
			$online[ $id ] = $row && Evo_Support_Visitors::is_online( $row );
		}
		if ( false === $in && Evo_Support_Visitors::rooms_waiting() ) {
			$in = self::in_rooms();
		}
		if ( is_array( $in ) ) {
			Evo_Support_Visitors::rooms_are( $in );
			set_transient( 'evo_support_sweep_rooms', 1, Evo_Support_Visitors::ROOMS_EVERY );
		}

		return new WP_REST_Response(
			array(
				'online' => (object) $online,
				'again'  => Evo_Support_Visitors::rooms_waiting() ? ( Evo_Support_Cloud::VISIT_WAIT + 1 ) * 1000 : 0,
			)
		);
	}

	const RETURNING = 200;

	const RETURN_FOR = 21600;

	const RETURN_GAP = 1860;

	public static function returning(): array {
		global $wpdb;

		if ( ! self::on_cloud() ) {
			return array();
		}
		$table = Evo_Support_Schema::table( 'visitors' );
		$since = gmdate( 'Y-m-d H:i:s', time() - self::RETURN_FOR );
		$left  = gmdate( 'Y-m-d H:i:s', time() - self::RETURN_GAP );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, user_id, visitor_id FROM %i WHERE here_at = '0000-00-00 00:00:00' AND room_at > %s AND last_seen > %s ORDER BY last_seen DESC LIMIT %d", $table, $since, $left, self::RETURNING ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$out = array();
		foreach ( (array) $rows as $row ) {
			$call = (int) $row['user_id'] > 0 ? (int) $row['user_id'] : min( 0, (int) $row['visitor_id'] );
			if ( 0 !== $call ) {
				$out[] = array(
					'id'     => (int) $row['id'],
					'callId' => $call,
				);
			}
		}

		return $out;
	}

	public static function team_back( WP_REST_Request $request ) {
		$ids    = array_slice( array_unique( array_filter( array_map( 'intval', (array) $request['ids'] ) ) ), 0, self::RETURNING );
		$in     = false;
		$online = array();
		foreach ( $ids as $id ) {
			$row = Evo_Support_Visitors::find( $id );
			if ( ! $row ) {
				continue;
			}
			if ( 0 === Evo_Support_Visitors::here_at( $row ) && Evo_Support_Visitors::room_at( $row ) > 0 ) {
				if ( false === $in ) {
					$in = self::in_rooms();
				}
				$latest = self::latest( $id );
				if ( null !== $in && in_array( $id, $in, true ) && $latest && ! self::stale( $latest ) ) {
					self::came_back( $row );
				}
			}
			$row           = Evo_Support_Visitors::find( $id );
			$online[ $id ] = $row && Evo_Support_Visitors::is_online( $row );
		}

		return new WP_REST_Response( array( 'online' => (object) $online ) );
	}

	public static function came_back( array $row ): void {
		Evo_Support_Visitors::arrive( $row );
		$visit = self::latest( (int) $row['id'] );
		if ( $visit ) {
			self::tell( $visit );
		}
	}

	public static function team_visitor( WP_REST_Request $request ) {
		$visitor = Evo_Support_Visitors::find( (int) $request['id'] );
		$visit   = $visitor ? self::latest( (int) $visitor['id'] ) : null;

		if ( ! $visitor || ! $visit ) {
			return new WP_Error( 'evo_support_no_visit', __( 'This visitor is not on the site.', 'evo-support' ), array( 'status' => 404 ) );
		}

		list( $list, $chats )    = self::on_site();
		$seen                    = self::present( $visit );
		$seen['online']          = isset( $list[ (int) $visitor['id'] ] ) || in_array( (int) $visitor['id'], array_map( static fn ( $chat ) => (int) ( $chat['visitor']['id'] ?? 0 ), $chats ), true );
		$seen['pages'][0]['now'] = $seen['online'];

		return new WP_REST_Response(
			array(
				'visitor' => Evo_Support_Visitors::present( $visitor ),
				'visit'   => $seen,
				'chat'    => self::chat_of_visit( $visitor, $visit ),
				'before'  => self::visits_before( $visitor ),
				'account' => (string) apply_filters( 'evo_support_account', '', $visitor ),
				'orders'  => max( 0, (int) apply_filters( 'evo_support_orders', 0, $visitor ) ),
				'cards'   => class_exists( 'Evo_Support_Integrations' ) ? array_values( Evo_Support_Integrations::cards( null, $visitor, 'visitor' ) ) : array(),
			)
		);
	}

	const VISITS_BEFORE = 10;

	public static function visits_before( array $visitor ): array {
		$sdk = self::sdk();
		if ( ! method_exists( $sdk, 'before_latest' ) ) {
			return array();
		}

		$out = array();
		foreach ( $sdk->before_latest( self::person_of( $visitor ), self::VISITS_BEFORE ) as $visit ) {
			$out[] = array(
				'id'        => (int) $visit['id'],
				'startedAt' => WordPlus_SDK_Browsing::seconds( $visit['started_at'] ) * 1000,
				'lastSeen'  => WordPlus_SDK_Browsing::seen( $visit ) * 1000,
				'count'     => (int) $visit['count'],
				'url'       => (string) $visit['url'],
				'title'     => (string) $visit['title'],
				'source'    => (string) $visit['source'],
				'referrer'  => (string) $visit['referrer'],
				'campaign'  => method_exists( 'WordPlus_SDK_Browsing', 'entry' ) ? self::campaign( (string) WordPlus_SDK_Browsing::entry( $visit )['url'], (string) $visit['referrer'] ) : '',
			);
		}

		return $out;
	}

	public static function team_past_visit( WP_REST_Request $request ) {
		$visitor = Evo_Support_Visitors::find( (int) $request['id'] );
		$visit   = $visitor ? self::sdk()->find( (int) $request['visit'] ) : null;
		if ( ! $visitor || ! $visit || 0 === self::person_of( $visitor ) || (int) $visit['person'] !== self::person_of( $visitor ) ) {
			return new WP_Error( 'evo_support_no_visit', __( 'This visit is no longer kept.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$seen  = self::sdk()->present( $visit );
		$pages = array_map(
			static fn ( array $page ) => array(
				'url'   => (string) $page['url'],
				'title' => (string) $page['title'],
				'at'    => (int) $page['at'],
			),
			(array) $seen['pages']
		);
		$entry = ! empty( $seen['entryUrl'] ) && (int) $seen['count'] > count( $pages ) ? array(
			'url'   => (string) $seen['entryUrl'],
			'title' => (string) ( $seen['entryTitle'] ?? '' ),
			'at'    => (int) $seen['startedAt'],
		) : null;

		return new WP_REST_Response(
			array(
				'id'    => (int) $visit['id'],
				'count' => (int) $seen['count'],
				'pages' => $pages,
				'entry' => $entry,
			)
		);
	}

	public static function chat_of_visit( array $visitor, array $visit ): ?array {
		$from = WordPlus_SDK_Browsing::seconds( $visit['started_at'] );
		foreach ( Evo_Support_Conversations::open_for_visitor( (int) $visitor['id'] ) as $row ) {
			$at = Evo_Support_Time::ms( $row['created_at'] );
			if ( $at >= $from * 1000 ) {
				return array(
					'id' => (int) $row['id'],
					'at' => $at,
				);
			}
		}

		return null;
	}

	public static function team_not_person( WP_REST_Request $request ) {
		$visitor = Evo_Support_Visitors::find( (int) $request['id'] );
		if ( ! $visitor ) {
			return new WP_Error( 'evo_support_not_found', __( 'No such visitor.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$words = trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $request->get_param( 'agent' ) ) ) );
		$words = mb_substr( $words, 0, 200 );
		if ( '' === $words || false === mb_stripos( (string) ( $visitor['user_agent'] ?? '' ), $words ) ) {
			return new WP_Error( 'evo_support_agent', __( 'Give words of the user agent of this visitor.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( false !== mb_stripos( self::agent(), $words ) ) {
			return new WP_Error( 'evo_support_agent_wide', __( 'Your own browser has these words too, so people would be hidden with it. Give the words that name the bot.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$lines = (string) Evo_Support_Settings::get( 'botAgents' );
		$saved = Evo_Support_Settings::save( array( 'botAgents' => ( '' === $lines ? '' : $lines . "\n" ) . $words ) );
		if ( self::following() ) {
			Evo_Support_Events::add( 'team', 'visit', array( 'visitor' => (int) $visitor['id'] ) );
		}

		return new WP_REST_Response( array( 'botAgents' => (string) $saved['botAgents'] ) );
	}

	public static function team_invite( WP_REST_Request $request ) {
		$visit = self::latest( (int) $request['id'] );
		$text  = sanitize_textarea_field( (string) $request->get_param( 'text' ) );

		if ( Evo_Support_Blocks::of_visitor( Evo_Support_Visitors::find( (int) $request['id'] ) ) ) {
			return new WP_Error( 'evo_support_blocked', __( 'This visitor is blocked.', 'evo-support' ), array( 'status' => 409 ) );
		}

		if ( ! $visit || ! self::is_now( $visit ) ) {
			return new WP_Error( 'evo_support_left', __( 'This visitor has left the site.', 'evo-support' ), array( 'status' => 409 ) );
		}
		if ( '' === trim( $text ) ) {
			return new WP_Error( 'evo_support_empty', __( 'The invitation is empty.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( in_array( $visit['invite']['state'] ?? '', array( 'waiting', 'shown', 'answered' ), true ) ) {
			return new WP_Error( 'evo_support_invited', __( 'This visitor already has an invitation.', 'evo-support' ), array( 'status' => 409 ) );
		}

		self::set_invite(
			$visit['id'],
			array(
				'state' => 'waiting',
				'from'  => 'team',
				'by'    => get_current_user_id(),
				'text'  => $text,
				'at'    => time() * 1000,
			)
		);

		return new WP_REST_Response( array( 'visit' => self::present( self::find( $visit['id'] ) ) ) );
	}

	public static function team_take_back( WP_REST_Request $request ) {
		$visit = self::latest( (int) $request['id'] );

		if ( ! $visit || ! in_array( $visit['invite']['state'] ?? '', array( 'waiting', 'shown' ), true ) ) {
			return new WP_Error( 'evo_support_no_invite', __( 'There is no invitation to take back.', 'evo-support' ), array( 'status' => 409 ) );
		}

		self::set_invite( $visit['id'], array() );

		return new WP_REST_Response( array( 'visit' => self::present( self::find( $visit['id'] ) ) ) );
	}

	public static function adopt_visits(): int {
		global $wpdb;

		$table    = Evo_Support_Schema::table( 'visits' );
		$visitors = Evo_Support_Schema::table( 'visitors' );
		$taken    = 0;
		$after    = 0;

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT w.*, v.user_id AS person_user, v.visitor_id AS person_visitor FROM %i w JOIN %i v ON v.id = w.visitor WHERE w.id > %d AND w.url <> '' ORDER BY w.id ASC LIMIT 500", $table, $visitors, $after ), ARRAY_A );

			foreach ( $rows as &$row ) {
				$after         = (int) $row['id'];
				$row['person'] = self::person_of(
					array(
						'user_id'    => (int) $row['person_user'],
						'visitor_id' => (int) $row['person_visitor'],
					)
				);
			}
			unset( $row );

			foreach ( self::sdk()->adopt( $rows ) as $old => $new ) {
				$wpdb->update( $table, array( 'id' => $new ), array( 'id' => $old ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			}
			$taken += count( $rows );
		} while ( count( $rows ) === 500 );

		return $taken;
	}

	public static function keep_days(): int {
		$keep = (string) Evo_Support_Settings::get( 'visitsKeep' );

		return 'year' === $keep ? 365 : ( in_array( $keep, array( '90', '30' ), true ) ? (int) $keep : 0 );
	}

	public static function clean(): void {
		global $wpdb;

		$days     = self::keep_days();
		$visitors = Evo_Support_Schema::table( 'visitors' );
		if ( $days > 0 ) {
			self::sdk()->clean( $days );

			$before = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
			$visits = Evo_Support_Schema::table( 'visits' );
			Evo_Support_Schema::in_slices(
				static function ( int $slice ) use ( $wpdb, $visits, $before ) {
					return $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE last_seen < %s ORDER BY last_seen LIMIT %d', $visits, $before, $slice ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				}
			);
		}
		self::unend_stale();

		$seen = Evo_Support_Client::keeps_addresses() ? gmdate( 'Y-m-d H:i:s', time() - Evo_Support_Client::address_days() * DAY_IN_SECONDS ) : gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET ip = '' WHERE ip <> '' AND last_seen < %s", $visitors, $seen ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function unend_stale(): void {
		global $wpdb;

		$sdk = self::sdk();
		if ( get_option( self::UNENDED ) || ! self::following() || (int) get_option( WordPlus_SDK_Browsing::SCHEMA_OPTION, 0 ) < 3 || ! $sdk->exists() ) {
			return;
		}
		$table = $sdk->table();
		if ( false !== $wpdb->query( $wpdb->prepare( "UPDATE %i SET ended_at = '0000-00-00 00:00:00' WHERE ended_at > DATE_ADD( last_seen, INTERVAL %d SECOND )", $table, self::NEW_VISIT_AFTER ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			update_option( self::UNENDED, time(), false );
		}
	}

	const UNENDED = 'evo_support_unended';
}

add_action( 'evo_support_boot', array( 'Evo_Support_Browsing', 'init' ) );
