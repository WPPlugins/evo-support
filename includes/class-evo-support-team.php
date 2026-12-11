<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Team {

	const CAPABILITY = 'evo_support_answer';

	const MANAGE = 'manage_options';

	const ROLE = 'evo_support_agent';

	const PROFILE = 'evo_support_profile';

	const SORTS = array(
		'chats'   => 'latest',
		'tickets' => 'due',
		'inbox'   => 'due',
		'folders' => 'answer',
	);

	const STATUS = 'evo_support_status';

	const SEEN = 'evo_support_seen';

	const IDLE = 'evo_support_idle';

	const AWAY_AFTER = array( 0, 2, 5, 10, 15, 30 );

	const ONLINE_FOR = 120;

	const ONLINE_CACHE = 'evo_support_online';

	const MEMBERS = 'evo_support_members';

	public static function install(): void {
		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( self::CAPABILITY ) ) {
			$admin->add_cap( self::CAPABILITY );
			if ( is_user_logged_in() ) {
				wp_get_current_user()->get_role_caps();
			}
		}

		if ( ! get_role( self::ROLE ) ) {
			add_role(
				self::ROLE,
				'Support agent',
				array(
					'read'                 => true,
					'upload_files'         => true,
					'view_admin_dashboard' => true,
					self::CAPABILITY       => true,
				)
			);
		}

		self::keep_role();
	}

	public static function keep_role(): void {
		$role = get_role( self::ROLE );
		if ( $role && ! $role->has_cap( 'view_admin_dashboard' ) ) {
			$role->add_cap( 'view_admin_dashboard' );
			if ( is_user_logged_in() ) {
				wp_get_current_user()->get_role_caps();
			}
		}
	}

	public static function uninstall(): void {
		global $wpdb;

		remove_role( self::ROLE );
		delete_option( self::HERE );
		delete_option( self::HERE_AT );

		foreach ( wp_roles()->role_objects as $role ) {
			if ( array_key_exists( self::CAPABILITY, (array) $role->capabilities ) ) {
				$role->remove_cap( self::CAPABILITY );
			}
		}

		$users = get_users(
			array(
				'blog_id'    => get_current_blog_id(),
				'fields'     => 'all',
				'meta_query' => array(
					array(
						'key'     => $wpdb->get_blog_prefix() . 'capabilities',
						'value'   => '"' . self::CAPABILITY . '"',
						'compare' => 'LIKE',
					),
				),
			)
		);
		foreach ( $users as $user ) {
			if ( array_key_exists( self::CAPABILITY, (array) $user->caps ) ) {
				$user->remove_cap( self::CAPABILITY );
			}
		}

		delete_option( self::MEMBERS );
	}

	public static function forget_meta( int $user_id ): bool {
		$removed = false;
		foreach ( array_keys( (array) get_user_meta( $user_id ) ) as $key ) {
			if ( 0 === strpos( (string) $key, 'evo_support_' ) ) {
				$removed = delete_user_meta( $user_id, (string) $key ) || $removed;
			}
		}

		return $removed;
	}

	public static function with_meta(): array {
		return array_map(
			'intval',
			get_users(
				array(
					'blog_id'    => 0,
					'fields'     => 'ID',
					'meta_query' => array(
						array(
							'key'         => 'evo_support_',
							'compare_key' => 'LIKE',
						),
					),
				)
			)
		);
	}

	public static function init(): void {
		add_filter( 'gettext_with_context', array( __CLASS__, 'role_name' ), 10, 4 );
		add_action( 'admin_init', array( __CLASS__, 'keep_role' ), 1 );
		add_action( self::HERE_CHECK, array( __CLASS__, 'sync_here' ), 10, 0 );
		add_action( self::HERE_SYNC, array( __CLASS__, 'sync_here' ), 10, 0 );
		add_action( 'admin_init', array( __CLASS__, 'schedule_here' ) );
		foreach ( array( 'added_user_meta', 'updated_user_meta', 'deleted_user_meta' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'caps_changed' ), 10, 3 );
		}
		add_action( 'deleted_user', array( __CLASS__, 'user_deleted' ) );
		add_action( 'evo_support_daily', array( __CLASS__, 'keep_members' ) );
		add_action( 'added_option', array( __CLASS__, 'roles_changed' ) );
		add_action( 'updated_option', array( __CLASS__, 'roles_changed' ) );
	}

	public static function role_name( $translation, $text, $context, $domain ) {
		if ( 'Support agent' === $text && 'User role' === $context && 'default' === $domain ) {
			return __( 'Support agent', 'evo-support' );
		}

		return $translation;
	}

	public static function is_member( int $user_id ): bool {
		return $user_id > 0 && user_can( $user_id, self::CAPABILITY );
	}

	public static function members(): array {
		$kept = get_option( self::MEMBERS, null );
		if ( is_array( $kept ) ) {
			return array_map( 'intval', $kept );
		}

		return self::keep_members();
	}

	public static function keep_members(): array {
		$ids = array_map(
			'intval',
			(array) get_users(
				array(
					'capability'  => self::CAPABILITY,
					'fields'      => 'ID',
					'orderby'     => 'ID',
					'order'       => 'ASC',
					'number'      => -1,
					'count_total' => false,
				)
			)
		);

		update_option( self::MEMBERS, $ids, true );

		return $ids;
	}

	public static function forget_members(): void {
		delete_option( self::MEMBERS );
	}

	public static function caps_changed( $meta_id, $user_id, $key ): void {
		global $wpdb;

		$key = (string) $key;
		if ( ! str_ends_with( $key, 'capabilities' ) ) {
			return;
		}

		if ( $key !== $wpdb->get_blog_prefix() . 'capabilities' ) {
			if ( is_multisite() && preg_match( '/^' . preg_quote( $wpdb->base_prefix, '/' ) . '(?:(\d+)_)?capabilities$/', $key, $m ) ) {
				delete_blog_option( isset( $m[1] ) ? (int) $m[1] : get_main_site_id(), self::MEMBERS );
			}
			return;
		}

		self::member_changed( (int) $user_id );
	}

	public static function member_changed( int $user_id ): void {
		$kept = get_option( self::MEMBERS, null );
		if ( ! is_array( $kept ) || $user_id <= 0 ) {
			return;
		}

		$kept = array_map( 'intval', $kept );
		$is   = array() !== get_users(
			array(
				'capability'  => self::CAPABILITY,
				'include'     => array( $user_id ),
				'fields'      => 'ID',
				'number'      => 1,
				'count_total' => false,
			)
		);
		$was  = in_array( $user_id, $kept, true );
		if ( $is === $was ) {
			return;
		}

		$kept = $is ? array_merge( $kept, array( $user_id ) ) : array_diff( $kept, array( $user_id ) );
		sort( $kept );
		update_option( self::MEMBERS, array_values( $kept ), true );
	}

	public static function user_deleted( $user_id ): void {
		$kept = get_option( self::MEMBERS, null );
		if ( is_array( $kept ) && in_array( (int) $user_id, array_map( 'intval', $kept ), true ) ) {
			update_option( self::MEMBERS, array_values( array_diff( array_map( 'intval', $kept ), array( (int) $user_id ) ) ), true );
		}
	}

	public static function roles_changed( $option ): void {
		global $wpdb;

		if ( $wpdb->get_blog_prefix() . 'user_roles' === $option ) {
			self::keep_members();
		}
	}

	public static function profile( int $user_id ): array {
		$user    = get_userdata( $user_id );
		$saved   = get_user_meta( $user_id, self::PROFILE, true );
		$saved   = is_array( $saved ) ? $saved : array();
		$default = Evo_Support_Settings::get( 'notifications' );

		$profile = array_merge(
			array(
				'name'          => $user ? (string) $user->display_name : '',
				'photo'         => 0,
				'title'         => '',
				'startOnline'   => true,
				'awayAfter'     => 5,
				'stayOnline'    => true,
				'notifications' => is_array( $default ) ? $default : array(),
				'keys'          => true,
				'sections'      => array(),
				'sort'          => self::SORTS,
				'calls'         => false,
			),
			$saved
		);

		$profile['notifications'] = array_merge( is_array( $default ) ? $default : array(), (array) $profile['notifications'] );
		$profile['sort']          = self::sort( $profile['sort'] );

		return $profile;
	}

	public static function sort( $sort, array $was = self::SORTS ): array {
		$sort = is_array( $sort ) ? $sort : array();
		$was  = array_merge( self::SORTS, $was );

		return array(
			'chats'   => in_array( $sort['chats'] ?? '', Evo_Support_Conversations::SORTS, true ) ? (string) $sort['chats'] : (string) $was['chats'],
			'tickets' => in_array( $sort['tickets'] ?? '', Evo_Support_Tickets::SORTS, true ) ? (string) $sort['tickets'] : (string) $was['tickets'],
			'inbox'   => in_array( $sort['inbox'] ?? '', Evo_Support_Conversations::SORTS, true ) ? (string) $sort['inbox'] : (string) $was['inbox'],
			'folders' => in_array( $sort['folders'] ?? '', Evo_Support_Conversations::SORTS, true ) ? (string) $sort['folders'] : (string) $was['folders'],
		);
	}

	public static function save_profile( int $user_id, array $changes ): array {
		$profile = self::profile( $user_id );

		if ( array_key_exists( 'name', $changes ) ) {
			$profile['name'] = sanitize_text_field( (string) $changes['name'] );
		}
		if ( array_key_exists( 'title', $changes ) ) {
			$profile['title'] = sanitize_text_field( (string) $changes['title'] );
		}
		if ( array_key_exists( 'photo', $changes ) ) {
			$photo = absint( $changes['photo'] );
			$own              = $photo > 0 && ( (int) $profile['photo'] === $photo || (int) get_post_field( 'post_author', $photo ) === $user_id || user_can( $user_id, 'edit_post', $photo ) );
			$profile['photo'] = $own && wp_attachment_is_image( $photo ) ? $photo : 0;
		}
		if ( array_key_exists( 'startOnline', $changes ) ) {
			$profile['startOnline'] = (bool) $changes['startOnline'];
		}
		if ( array_key_exists( 'awayAfter', $changes ) && in_array( (int) $changes['awayAfter'], self::AWAY_AFTER, true ) ) {
			$profile['awayAfter'] = (int) $changes['awayAfter'];
			if ( 0 === $profile['awayAfter'] ) {
				self::set_idle( $user_id, false );
			}
		}
		if ( array_key_exists( 'stayOnline', $changes ) ) {
			$profile['stayOnline'] = (bool) $changes['stayOnline'];
			delete_transient( self::ONLINE_CACHE );
		}
		if ( array_key_exists( 'keys', $changes ) ) {
			$profile['keys'] = (bool) $changes['keys'];
		}
		if ( array_key_exists( 'calls', $changes ) ) {
			$profile['calls'] = (bool) $changes['calls'];
		}
		if ( isset( $changes['sections'] ) && is_array( $changes['sections'] ) ) {
			$sections = is_array( $profile['sections'] ) ? $profile['sections'] : array();
			foreach ( $changes['sections'] as $name => $open ) {
				$name = sanitize_key( (string) $name );
				if ( '' !== $name && ( isset( $sections[ $name ] ) || count( $sections ) < 20 ) ) {
					$sections[ $name ] = (bool) $open;
				}
			}
			$profile['sections'] = $sections;
		}
		if ( isset( $changes['sort'] ) && is_array( $changes['sort'] ) ) {
			$profile['sort'] = self::sort( $changes['sort'], $profile['sort'] );
		}
		if ( isset( $changes['notifications'] ) && is_array( $changes['notifications'] ) ) {
			foreach ( Evo_Support_Settings::NOTIFICATIONS as $key => $default ) {
				if ( array_key_exists( $key, $changes['notifications'] ) ) {
					$profile['notifications'][ $key ] = is_bool( $default ) ? (bool) $changes['notifications'][ $key ] : sanitize_key( (string) $changes['notifications'][ $key ] );
				}
			}
		}

		update_user_meta( $user_id, self::PROFILE, $profile );

		return $profile;
	}

	public static function photo_url( int $user_id, int $size = 96 ): string {
		$profile = self::profile( $user_id );

		if ( $profile['photo'] > 0 ) {
			$image = wp_get_attachment_image_src( (int) $profile['photo'], array( $size, $size ) );
			if ( $image ) {
				return (string) $image[0];
			}
		}

		return self::avatar_url( $user_id, $size );
	}

	public static function avatar_url( int $user_id, int $size = 96 ): string {
		return (string) get_avatar_url(
			$user_id,
			array(
				'size'    => $size,
				'default' => 'blank',
			)
		);
	}

	public static function order( int $user_id ): int {
		static $order = null;

		if ( null === $order || defined( 'EVO_SUPPORT_TESTING' ) ) {
			$ids = self::members();
			sort( $ids );
			$order = array_flip( $ids );
		}

		return (int) ( $order[ $user_id ] ?? 0 );
	}

	public static function is_online( int $user_id, ?int $now = null ): bool {
		$here = null === $now && in_array( $user_id, self::here(), true );
		$now  = $now ?? time();

		return 'away' !== self::status( $user_id ) && ( ( ! self::idle( $user_id ) && ( $here || self::inbox_open( $user_id, $now ) ) ) || Evo_Support_App::online_by_phone( $user_id, $now ) );
	}

	public static function watching(): bool {
		$here = self::here();
		$now  = time();

		foreach ( self::members() as $user_id ) {
			$user_id = (int) $user_id;
			if ( 'away' !== self::status( $user_id ) && ( in_array( $user_id, $here, true ) || self::inbox_open( $user_id, $now ) || Evo_Support_App::online_by_phone( $user_id, $now ) ) ) {
				return true;
			}
		}

		return false;
	}

	public static function idle( int $user_id ): bool {
		return (int) get_user_meta( $user_id, self::IDLE, true ) > 0;
	}

	public static function set_idle( int $user_id, bool $idle ): bool {
		if ( $idle === self::idle( $user_id ) || ( $idle && (int) self::profile( $user_id )['awayAfter'] <= 0 ) ) {
			return false;
		}

		self::changing(
			$user_id,
			static function () use ( $user_id, $idle ) {
				if ( $idle ) {
					update_user_meta( $user_id, self::IDLE, time() );
				} else {
					delete_user_meta( $user_id, self::IDLE );
				}
			},
			array( 'idle' => $idle )
		);

		return true;
	}

	private static function changing( int $user_id, callable $change, array $more = array() ): void {
		$was = self::is_online( $user_id );
		$change();
		self::told( $user_id, $was, $more );
	}

	private static function told( int $user_id, bool $was, array $more = array() ): void {
		$online = self::is_online( $user_id );

		delete_transient( self::ONLINE_CACHE );
		Evo_Support_Events::add( 'team', 'presence', array( 'user' => $user_id, 'online' => $online ) + $more );

		if ( $was && ! $online ) {
			Evo_Support_Chat::team_left();
		}
	}

	const HERE_FOR = 5;

	const HERE = 'evo_support_team_here';

	const HERE_CHECK = 'evo_support_team_here_check';
	const HERE_SYNC  = 'evo_support_team_here_sync';

	const HOLD = 15;

	const HERE_READ = 'evo_support_team_here_read';

	const HERE_AT = 'evo_support_team_here_at';

	const READ_EVERY = 30;

	public static function here( ?int $now = null ): array {
		$forced = apply_filters( 'evo_support_team_here', null );
		if ( is_array( $forced ) ) {
			return array_values( array_map( 'intval', $forced ) );
		}

		if ( ! class_exists( 'Evo_Support_Cloud' ) || ! Evo_Support_Cloud::active() ) {
			return array();
		}

		$now  = $now ?? time();
		$kept = self::kept_here();
		$age = $now - (int) get_option( self::HERE_AT, 0 );
		$old = $age >= self::READ_EVERY;
		$due = null !== $kept && $age >= self::HOLD && array() !== array_filter( $kept['leaving'], static fn( $at ) => $now - $at >= self::HOLD );
		if ( ( null === $kept || $due || ( $old && array() !== $kept['ids'] ) ) && ! self::$keeping && self::may_read() && ! get_transient( self::HERE_READ ) ) {
			set_transient( self::HERE_READ, 1, 3 );
			self::sync_here( true, $now );
			$kept = self::kept_here();
		}
		if ( null === $kept ) {
			if ( ! wp_next_scheduled( self::HERE_CHECK ) ) {
				wp_schedule_single_event( time(), self::HERE_CHECK );
			}
			return array();
		}

		if ( self::$keeping ) {
			return $kept['ids'];
		}

		return array_values(
			array_filter(
				$kept['ids'],
				static function ( $id ) use ( $kept, $now ) {
					return ! isset( $kept['leaving'][ $id ] ) || $now - $kept['leaving'][ $id ] < self::HOLD;
				}
			)
		);
	}

	private static function may_read(): bool {
		$may = ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI );

		return (bool) apply_filters( 'evo_support_team_may_read', $may );
	}

	private static function kept_here(): ?array {
		$kept = get_option( self::HERE );
		if ( ! is_array( $kept ) ) {
			return null;
		}

		$leaving = array();
		foreach ( (array) ( $kept['leaving'] ?? array() ) as $id => $at ) {
			$leaving[ (int) $id ] = (int) $at;
		}

		return array(
			'ids'     => array_values( array_map( 'intval', (array) ( $kept['ids'] ?? array() ) ) ),
			'leaving' => $leaving,
		);
	}

	public static function in_room( int $user_id ): void {
		if ( ! class_exists( 'Evo_Support_Cloud' ) || ! Evo_Support_Cloud::active() ) {
			return;
		}
		$kept = self::kept_here();
		if ( null !== $kept && in_array( $user_id, $kept['ids'], true ) && ! isset( $kept['leaving'][ $user_id ] ) ) {
			return;
		}

		self::keep_here(
			static function ( array $kept ) use ( $user_id ) {
				$kept['ids'][] = $user_id;
				unset( $kept['leaving'][ $user_id ] );
				return $kept;
			}
		);
	}

	public static function rest_left(): WP_REST_Response {
		$user_id = get_current_user_id();
		self::keep_here(
			static function ( array $kept, int $now ) use ( $user_id ) {
				if ( in_array( $user_id, $kept['ids'], true ) && ! isset( $kept['leaving'][ $user_id ] ) ) {
					$kept['leaving'][ $user_id ] = $now;
				}
				return $kept;
			}
		);

		return new WP_REST_Response( array( 'ok' => true ) );
	}

	public static function rest_room(): WP_REST_Response {
		if ( ! get_transient( self::HERE_READ ) ) {
			set_transient( self::HERE_READ, 1, 3 );
			self::sync_here( false );
		}

		return new WP_REST_Response( array( 'here' => self::here() ) );
	}

	public static function sync_here( $hold = true, ?int $now = null ): void {
		if ( ! class_exists( 'Evo_Support_Cloud' ) || ! Evo_Support_Cloud::active() || ! function_exists( 'wordplus_realtime' ) ) {
			return;
		}

		$answer = wordplus_realtime()->in( Evo_Support_Cloud::room( 'team' ) )->members();
		update_option( self::HERE_AT, $now ?? time(), true );
		if ( is_wp_error( $answer ) || ! is_array( $answer ) ) {
			return;
		}

		$ids = array();
		foreach ( (array) ( $answer['list'] ?? array() ) as $member ) {
			$id = (int) ( $member['id'] ?? 0 );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		if ( null === self::kept_here() ) {
			update_option(
				self::HERE,
				array(
					'ids'     => array(),
					'leaving' => array(),
				),
				true
			);
		}

		self::keep_here(
			static function ( array $kept, int $now ) use ( $ids, $hold ) {
				foreach ( $kept['ids'] as $id ) {
					if ( ! in_array( $id, $ids, true ) && ( ! $hold || ! isset( $kept['leaving'][ $id ] ) ) ) {
						$kept['leaving'][ $id ] = $hold ? $now : $now - self::HOLD;
					}
				}
				foreach ( $ids as $id ) {
					$kept['ids'][] = $id;
					unset( $kept['leaving'][ $id ] );
				}
				return $kept;
			},
			$now
		);
		Evo_Support_Browsing::tell_duty();
	}

	public static function schedule_here(): void {
		$next = wp_next_scheduled( self::HERE_SYNC );
		$need = class_exists( 'Evo_Support_Cloud' ) && Evo_Support_Cloud::active();

		if ( $need && ! $next ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'evo_support_minute', self::HERE_SYNC );
		} elseif ( ! $need && $next ) {
			wp_clear_scheduled_hook( self::HERE_SYNC );
		}
	}

	public static function keep_here( callable $edit, ?int $now = null ): void {
		$now  = $now ?? time();
		$was  = self::kept_here();
		$kept = $edit( $was ?? array( 'ids' => array(), 'leaving' => array() ), $now );

		$ids = array_values( array_unique( array_map( 'intval', $kept['ids'] ) ) );
		sort( $ids );
		$leaving = array();
		$due     = 0;
		foreach ( (array) $kept['leaving'] as $id => $at ) {
			if ( ! in_array( (int) $id, $ids, true ) ) {
				continue;
			}
			if ( $now - (int) $at >= self::HOLD ) {
				$ids = array_values( array_diff( $ids, array( (int) $id ) ) );
				continue;
			}
			$leaving[ (int) $id ] = (int) $at;
			$due                  = 0 === $due ? (int) $at + self::HOLD : min( $due, (int) $at + self::HOLD );
		}
		ksort( $leaving );
		$now_kept = array(
			'ids'     => $ids,
			'leaving' => $leaving,
		);

		if ( ( $due > 0 || null === $was ) && ! wp_next_scheduled( self::HERE_CHECK ) ) {
			wp_schedule_single_event( null === $was ? $now : $due, self::HERE_CHECK );
		}
		if ( null !== $was && $was === $now_kept ) {
			return;
		}

		self::$keeping = true;
		try {
			$before = null === $was ? array() : $was['ids'];
			$moved  = array_unique( array_merge( array_diff( $before, $ids ), array_diff( $ids, $before ) ) );
			$online = array();
			foreach ( $moved as $id ) {
				$online[ $id ] = self::is_member( (int) $id ) && self::is_online( (int) $id );
			}

			update_option( self::HERE, $now_kept, true );

			foreach ( $online as $id => $was_online ) {
				if ( self::is_member( (int) $id ) && self::is_online( (int) $id ) !== $was_online ) {
					self::told( (int) $id, $was_online );
				}
			}
		} finally {
			self::$keeping = false;
		}
	}

	private static $keeping = false;

	public static function forget_here(): void {
		delete_option( self::HERE );
		delete_option( self::HERE_AT );
		delete_transient( self::HERE_READ );
	}

	private static function inbox_open( int $user_id, int $now ): bool {
		return $now - (int) get_user_meta( $user_id, self::SEEN, true ) <= self::ONLINE_FOR;
	}

	public static function by_phone_alone( ?int $now = null ): bool {
		$now    = $now ?? time();
		$online = self::online();

		foreach ( $online as $user_id ) {
			if ( self::inbox_open( (int) $user_id, $now ) ) {
				return false;
			}
		}

		return ! empty( $online );
	}

	public static function status( int $user_id ): string {
		$status = (string) get_user_meta( $user_id, self::STATUS, true );

		if ( 'online' === $status || 'away' === $status ) {
			return $status;
		}

		return self::profile( $user_id )['startOnline'] ? 'online' : 'away';
	}

	public static function set_status( int $user_id, string $status ): void {
		$status = 'away' === $status ? 'away' : 'online';
		self::changing(
			$user_id,
			static function () use ( $user_id, $status ) {
				update_user_meta( $user_id, self::STATUS, $status );
				delete_user_meta( $user_id, self::IDLE );
			}
		);
	}

	public static function heartbeat( int $user_id ): void {
		$last = (int) get_user_meta( $user_id, self::SEEN, true );
		$now  = time();

		if ( $now - $last < 20 ) {
			self::in_room( $user_id );
			return;
		}

		$was = self::is_online( $user_id, $now );
		update_user_meta( $user_id, self::SEEN, $now );

		if ( ! $was && 'away' !== self::status( $user_id ) && ! self::idle( $user_id ) ) {
			delete_transient( self::ONLINE_CACHE );
			Evo_Support_Events::add( 'team', 'presence', array( 'user' => $user_id, 'online' => true ) );
		}
		self::in_room( $user_id );
	}

	public static function online(): array {
		return array_values( array_filter( self::members(), array( __CLASS__, 'is_online' ) ) );
	}

	public static function present( int $user_id ): array {
		$profile = self::profile( $user_id );

		return array(
			'id'     => $user_id,
			'name'   => (string) $profile['name'],
			'title'  => (string) $profile['title'],
			'photo'  => self::photo_url( $user_id ),
			'online' => self::is_online( $user_id ),
			'order'  => self::order( $user_id ),
			'calls'  => self::takes_calls( $user_id ),
		);
	}

	public static function face( $user_id ): array {
		$user_id = (int) $user_id;

		return array(
			'id'    => $user_id,
			'name'  => (string) self::profile( $user_id )['name'],
			'photo' => self::photo_url( $user_id ),
			'order' => self::order( $user_id ),
		);
	}

	public static function takes_calls( int $user_id ): bool {
		if ( 'both' !== Evo_Support_Settings::get( 'callWho' ) ) {
			return false;
		}

		return 'everyone' === Evo_Support_Settings::get( 'callTake' ) || ! empty( self::profile( $user_id )['calls'] );
	}

	public static function first_name( int $user_id ): string {
		$name = trim( (string) self::profile( $user_id )['name'] );

		return '' === $name ? '' : (string) preg_split( '/\s+/', $name )[0];
	}
}
