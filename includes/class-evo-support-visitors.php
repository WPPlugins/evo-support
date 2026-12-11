<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Visitors {

	const DETAILS = array( 'device', 'browser', 'os', 'language', 'timezone', 'referrer' );

	const MERGED = array( 'name', 'ip', 'country', 'city', 'device', 'browser', 'os', 'user_agent', 'language', 'timezone', 'referrer' );

	const SOURCE = EVO_SUPPORT_PRODUCT;

	public static function init(): void {
		add_action( 'wordplus_profile_updated', array( __CLASS__, 'profile_updated' ), 10, 2 );
		add_action( 'wordplus_visitor_email_changed', array( __CLASS__, 'email_changed' ), 10, 2 );
		add_filter( 'wordplus_visitor_items', array( __CLASS__, 'items' ), 10, 3 );
		add_action( 'wordplus_visitor_move', array( __CLASS__, 'move_to_account' ), 10, 2 );
		add_action( 'wordplus_visitor_forget', array( __CLASS__, 'forget_guest' ) );
		add_filter( 'wordplus_visitor_export', array( 'Evo_Support_Privacy', 'export_guest' ), 10, 3 );
		add_filter( 'wordplus_visitor_erase', array( 'Evo_Support_Privacy', 'erase_guest' ), 10, 3 );
	}

	public static function emails() {
		return function_exists( 'wordplus_visitor_emails' ) ? wordplus_visitor_emails() : null;
	}

	public static function profiles() {
		return function_exists( 'wordplus_profiles' ) ? wordplus_profiles() : null;
	}

	public static function account( int $visitor_id ): ?array {
		$registry = function_exists( 'wordplus_visitors' ) ? wordplus_visitors() : null;
		if ( $visitor_id >= 0 || ! $registry || ! method_exists( $registry, 'account' ) ) {
			return null;
		}

		$account = $registry->account( $visitor_id );
		if ( ! $account ) {
			return null;
		}

		return array(
			'name'  => (string) $account['name'],
			'email' => (string) $account['email'],
			'photo' => is_array( $account['photo'] ) ? (string) $account['photo']['small'] : '',
		);
	}

	public static function find( int $id ): ?array {
		global $wpdb;

		if ( $id <= 0 ) {
			return null;
		}
		if ( Evo_Support_Inbox_Page::has( 'visitor', (string) $id ) ) {
			return Evo_Support_Inbox_Page::get( 'visitor', (string) $id );
		}

		$table = Evo_Support_Schema::table( 'visitors' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::registered( self::typed( $row ) ) : null;
	}

	public static function find_many( array $ids ): array {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'visitors' );
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $table ), $ids ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$found = array_fill_keys( $ids, null );
		foreach ( self::registered_all( $rows ) as $row ) {
			$found[ (int) $row['id'] ] = $row;
		}

		return $found;
	}

	public static function of_people( array $people ): array {
		global $wpdb;

		$people = array_values( array_unique( array_filter( array_map( 'intval', $people ) ) ) );
		$found  = array_fill_keys( $people, null );
		$table  = Evo_Support_Schema::table( 'visitors' );
		$rows   = array();
		foreach ( array(
			'user_id'    => array_values( array_filter( $people, static fn ( $person ) => $person > 0 ) ),
			'visitor_id' => array_values( array_filter( $people, static fn ( $person ) => $person < 0 ) ),
		) as $column => $ids ) {
			if ( $ids ) {
				$rows = array_merge( $rows, (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE %i IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') ORDER BY id ASC', array_merge( array( $table, $column ), $ids ) ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			}
		}

		usort( $rows, static fn ( $a, $b ) => (int) $a['id'] <=> (int) $b['id'] );
		$first = array();
		foreach ( $rows as $row ) {
			foreach ( array( (int) $row['user_id'], (int) $row['visitor_id'] ) as $person ) {
				if ( 0 !== $person && array_key_exists( $person, $found ) && ! isset( $first[ $person ] ) ) {
					$first[ $person ] = $row;
				}
			}
		}
		$by_id = array();
		foreach ( $first as $row ) {
			$by_id[ (int) $row['id'] ] = $row;
		}
		$registered = array();
		foreach ( self::registered_all( array_values( $by_id ) ) as $row ) {
			$registered[ (int) $row['id'] ] = $row;
		}
		foreach ( $first as $person => $row ) {
			$found[ $person ] = $registered[ (int) $row['id'] ] ?? null;
		}

		return $found;
	}

	private static function registered_all( array $rows ): array {
		$typed  = array_map( static fn ( $row ) => self::typed( $row ), $rows );
		$emails = self::emails();
		$guests = array_column( array_filter( $typed, static fn ( $row ) => (int) $row['visitor_id'] < 0 && (int) $row['user_id'] <= 0 ), 'visitor_id' );
		$kept   = $emails && $guests && method_exists( $emails, 'many' ) ? (array) $emails->many( $guests ) : null;

		return array_map( static fn ( $row ) => self::registered( $row, $kept ), $typed );
	}

	private static function registered( array $row, ?array $kept = null ): array {
		$visitor = (int) $row['visitor_id'];
		$emails  = $visitor < 0 && (int) $row['user_id'] <= 0 ? self::emails() : null;
		if ( ! $emails ) {
			return $row;
		}

		$kept = null === $kept ? $emails->get( $visitor ) : ( $kept[ $visitor ] ?? null );
		if ( $kept ) {
			$row['email']       = $kept['email'];
			$row['email_state'] = $kept['bounced'] ? 'bounced' : '';
		}

		return $row;
	}

	public static function for_user( int $user_id ): ?array {
		if ( $user_id <= 0 || ! get_userdata( $user_id ) ) {
			return null;
		}

		$row = self::find_by( 'user_id', $user_id );
		if ( $row ) {
			return $row;
		}

		$user = get_userdata( $user_id );
		self::insert(
			array(
				'user_id' => $user_id,
				'name'    => (string) $user->display_name,
				'email'   => (string) $user->user_email,
			)
		);

		return self::find_by( 'user_id', $user_id );
	}

	public static function for_guest( int $visitor_id ): ?array {
		if ( $visitor_id >= 0 ) {
			return null;
		}

		$row = self::find_by( 'visitor_id', $visitor_id );
		if ( $row ) {
			return $row;
		}

		$profiles = self::profiles();
		self::insert(
			array(
				'visitor_id' => $visitor_id,
				'name'       => $profiles ? (string) $profiles->name( $visitor_id ) : '',
				'website'    => self::website_here(),
			)
		);

		return self::find_by( 'visitor_id', $visitor_id );
	}

	private static function website_here(): string {
		$here = Evo_Support_Websites::here();

		return Evo_Support_Websites::THIS_SITE === $here ? '' : $here;
	}

	public static function of_this_website( array $row ): bool {
		return (int) $row['user_id'] > 0 || (string) ( $row['website'] ?? '' ) === self::website_here();
	}

	public static function known_here(): bool {
		$visitor_id = self::guest_id();
		if ( $visitor_id >= 0 ) {
			return false;
		}

		$row = self::find_by( 'visitor_id', $visitor_id );

		return ! $row || self::of_this_website( $row );
	}

	public static function website_of( array $row ): string {
		return '' === (string) ( $row['website'] ?? '' ) ? Evo_Support_Websites::THIS_SITE : (string) $row['website'];
	}

	public static function for_address( string $email, string $name = '' ): ?array {
		$email = sanitize_email( trim( $email ) );
		if ( ! is_email( $email ) ) {
			return null;
		}

		$id  = self::address_id( $email );
		$row = self::find_by( 'visitor_id', $id );
		if ( ! $row ) {
			self::insert(
				array(
					'visitor_id' => $id,
					'email'      => $email,
					'name'       => sanitize_text_field( $name ),
					'last_seen'  => '0000-00-00 00:00:00',
				)
			);
			$row = self::find_by( 'visitor_id', $id );
			if ( $row ) {
				Evo_Support_Stored::index_visitor( (int) $row['id'], (string) $row['email'] );
			}
		} elseif ( '' === (string) $row['name'] && '' !== trim( $name ) ) {
			global $wpdb;
			$wpdb->update( Evo_Support_Schema::table( 'visitors' ), array( 'name' => mb_substr( sanitize_text_field( $name ), 0, 190 ) ), array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$row = self::find_by( 'visitor_id', $id );
		}

		return $row;
	}

	public static function of_address( string $email ): ?array {
		return self::find_by( 'visitor_id', self::address_id( $email ) );
	}

	public static function address_id( string $email ): int {
		return (int) hexdec( substr( hash( 'sha256', 'evo-support-address|' . strtolower( trim( $email ) ) ), 0, 13 ) );
	}

	public static function current( bool $make = true ): ?array {
		$user_id = get_current_user_id();

		if ( $user_id > 0 ) {
			return $make ? self::for_user( $user_id ) : self::find_by( 'user_id', $user_id );
		}

		$visitor_id = self::guest_id();
		if ( $visitor_id >= 0 ) {
			return null;
		}

		$row = $make ? self::for_guest( $visitor_id ) : self::find_by( 'visitor_id', $visitor_id );

		return $row && self::of_this_website( $row ) ? $row : null;
	}

	public static function guest_id(): int {
		$filtered = apply_filters( 'evo_support_guest_id', null );
		if ( null !== $filtered ) {
			return (int) $filtered;
		}
		if ( 0 !== self::$made ) {
			return self::$made;
		}

		$registry = function_exists( 'wordplus_visitors' ) ? wordplus_visitors() : null;

		return $registry ? (int) $registry->current() : 0;
	}

	private static $made = 0;

	public static function make_guest( WP_REST_Request $request ): string {
		$registry = function_exists( 'wordplus_visitors' ) ? wordplus_visitors() : null;
		if ( ! $registry || is_user_logged_in() || self::guest_id() < 0 || true !== $registry->may_create( $request ) ) {
			return '';
		}

		$made = $registry->rest_create( $request );
		if ( is_wp_error( $made ) || empty( $made['token'] ) ) {
			return '';
		}
		self::$made = (int) $made['id'];

		return (string) $made['token'];
	}

	public static function forget_made(): void {
		self::$made = 0;
	}

	public static function update( int $id, array $fields, bool $seen = true ): void {
		global $wpdb;

		$data = array();

		if ( array_key_exists( 'name', $fields ) ) {
			$data['name'] = mb_substr( sanitize_text_field( (string) $fields['name'] ), 0, 190 );
		}
		if ( array_key_exists( 'email', $fields ) ) {
			$email         = sanitize_email( (string) $fields['email'] );
			$data['email'] = is_email( $email ) ? $email : '';
			$data['email_state'] = '';
			$data['identity']    = '';
		}
		if ( array_key_exists( 'identity', $fields ) ) {
			$data['identity'] = 'signed' === $fields['identity'] ? 'signed' : '';
		}
		if ( array_key_exists( 'email_state', $fields ) ) {
			$data['email_state'] = sanitize_key( (string) $fields['email_state'] );
		}
		foreach ( array( 'ip', 'country', 'city' ) as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$data[ $key ] = sanitize_text_field( (string) $fields[ $key ] );
			}
		}
		foreach ( self::DETAILS as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$data[ $key ] = mb_substr( sanitize_text_field( (string) $fields[ $key ] ), 0, 'referrer' === $key ? 255 : 60 );
			}
		}
		if ( array_key_exists( 'user_agent', $fields ) ) {
			$data['user_agent'] = mb_substr( sanitize_text_field( (string) $fields['user_agent'] ), 0, 512 );
		}
		if ( isset( $data['country'] ) ) {
			$data['country'] = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $data['country'] ), 0, 2 ) );
		}

		if ( empty( $data ) ) {
			return;
		}

		$given = array_key_exists( 'email', $data ) ? (string) $data['email'] : null;
		if ( isset( $data['name'] ) || isset( $data['email'] ) || isset( $data['email_state'] ) ) {
			$data = self::to_registry( $id, $data );
		}

		if ( $seen ) {
			$data['last_seen'] = current_time( 'mysql', true );
		}
		if ( empty( $data ) ) {
			return;
		}
		$wpdb->update( Evo_Support_Schema::table( 'visitors' ), self::sealed( $id, $data ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( null !== $given ) {
			Evo_Support_Stored::index_visitor( $id, $given );
		}
	}

	private static function sealed( int $id, array $data ): array {
		if ( ! Evo_Support_Stored::wanted() || empty( array_intersect_key( $data, array_flip( Evo_Support_Stored::VISITOR_FIELDS ) ) ) ) {
			return $data;
		}

		global $wpdb;

		$table  = Evo_Support_Schema::table( 'visitors' );
		$person = $wpdb->get_row( $wpdb->prepare( "SELECT visitor_id, user_id FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( ! $person ) {
			return $data;
		}

		return self::sealed_for( (int) $person['visitor_id'], (int) $person['user_id'], $data );
	}

	private static function sealed_for( int $visitor_id, int $user_id, array $data ): array {
		if ( ! Evo_Support_Stored::wanted() || ! Evo_Support_Stored::widened() ) {
			return $data;
		}

		if ( array_key_exists( 'email', $data ) ) {
			$data['email_hash'] = Evo_Support_Stored::hash( 'email', (string) $data['email'] );
		}

		foreach ( Evo_Support_Stored::VISITOR_FIELDS as $field ) {
			if ( isset( $data[ $field ] ) ) {
				$data[ $field ] = Evo_Support_Stored::store( (string) $data[ $field ], self::context( $visitor_id, $user_id, $field ), Evo_Support_Stored::ROOMS[ $field ] );
			}
		}

		return $data;
	}

	public static function context( int $visitor_id, int $user_id, string $field ): string {
		return Evo_Support_Stored::context( 'person:' . $visitor_id . '.' . $user_id . ':' . $field );
	}

	private static function to_registry( int $id, array $data ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'visitors' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT visitor_id, user_id FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$guest = $row && (int) $row['visitor_id'] < 0 && (int) $row['user_id'] <= 0 ? (int) $row['visitor_id'] : 0;

		if ( 0 === $guest ) {
			return $data;
		}

		$profiles = self::profiles();
		if ( isset( $data['name'] ) && '' !== $data['name'] && $profiles ) {
			$profiles->set_name( $guest, $data['name'] );
		}

		$emails = self::emails();
		if ( ! $emails ) {
			return $data;
		}

		if ( array_key_exists( 'email', $data ) ) {
			if ( true === $emails->set( $guest, $data['email'], self::SOURCE ) ) {
				$data['email'] = '';
				if ( '' === (string) ( $data['email_state'] ?? '' ) ) {
					$data['email_state'] = '';
				}
			}
		}

		if ( array_key_exists( 'email_state', $data ) && null !== $emails->get( $guest ) ) {
			if ( ! array_key_exists( 'email', $data ) || '' === $data['email'] ) {
				$emails->bounced( $guest, 'bounced' === $data['email_state'], self::SOURCE );
				$data['email_state'] = '';
			}
		}

		return $data;
	}

	public static function profile_updated( $id, $fields ): void {
		global $wpdb;

		$id       = (int) $id;
		$profiles = self::profiles();
		if ( $id >= 0 || ! in_array( 'name', (array) $fields, true ) || ! $profiles ) {
			return;
		}

		$name = mb_substr( (string) $profiles->name( $id ), 0, 190 );
		if ( '' === $name ) {
			return;
		}

		$table = Evo_Support_Schema::table( 'visitors' );
		$row   = self::find_by( 'visitor_id', $id );
		if ( ! $row || $name === (string) $row['name'] ) {
			return;
		}

		$wpdb->query( $wpdb->prepare( "UPDATE %i SET name = %s WHERE visitor_id = %d AND user_id = 0", $table, $name, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		self::tell_team( (int) $row['id'] );
	}

	public static function email_changed( $visitor_id, $source ): void {
		global $wpdb;

		$row = (int) $visitor_id < 0 && self::SOURCE !== $source ? self::find_by( 'visitor_id', (int) $visitor_id ) : null;
		if ( ! $row ) {
			return;
		}

		if ( 'signed' === (string) ( $row['identity'] ?? '' ) ) {
			$wpdb->update( Evo_Support_Schema::table( 'visitors' ), array( 'identity' => '' ), array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
		self::tell_team( (int) $row['id'] );
	}

	public static function email_refused( array $visitor, string $email ): ?WP_Error {
		if ( (int) $visitor['user_id'] > 0 || (int) $visitor['visitor_id'] >= 0 ) {
			return null;
		}
		if ( Evo_Support_Websites::THIS_SITE !== self::website_of( $visitor ) ) {
			return null;
		}

		$emails = self::emails();
		$member = $emails && method_exists( $emails, 'allowed' )
			? self::refused_as_member( $emails->allowed( (int) $visitor['visitor_id'], $email, self::SOURCE ) )
			: false !== email_exists( $email );

		if ( ! $member ) {
			return null;
		}

		return new WP_Error( 'evo_support_email_member', __( 'This email belongs to an account on this site. Sign in to use it.', 'evo-support' ), array( 'status' => 400, 'login' => wp_login_url() ) );
	}

	public static function guest_email( int $visitor_id, int $user_id ): string {
		$emails = $visitor_id < 0 && $user_id <= 0 ? self::emails() : null;
		$kept   = $emails ? $emails->get( $visitor_id ) : null;

		return $kept ? (string) $kept['email'] : '';
	}

	private static function refused_as_member( $allowed ): bool {
		return is_wp_error( $allowed ) && 'wordplus_visitor_email_member_address' === $allowed->get_error_code();
	}

	public static function tell_team( int $id ): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE visitor = %d AND status = 'open' ORDER BY id DESC LIMIT 20", $table, $id ) ) as $conversation ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			Evo_Support_Conversations::announce_to_team( (int) $conversation, 'visitor' );
		}
	}

	public static function items( $items, $visitor_id, $user_id ): array {
		global $wpdb;

		$items = (array) $items;
		$row   = (int) $visitor_id < 0 ? self::find_by( 'visitor_id', (int) $visitor_id ) : null;
		if ( ! $row ) {
			return $items;
		}

		$table  = Evo_Support_Schema::table( 'conversations' );
		$counts = $wpdb->get_row( $wpdb->prepare( "SELECT SUM( kind = 'chat' ) AS chats, SUM( kind = 'ticket' ) AS requests FROM %i WHERE visitor = %d AND status IN ('open','closed')", $table, (int) $row['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$chats    = (int) ( $counts['chats'] ?? 0 );
		$requests = (int) ( $counts['requests'] ?? 0 );
		$words    = array();
		if ( $chats > 0 ) {
			/* translators: %d: how many chats a guest had */
			$words[] = sprintf( _n( '%d chat', '%d chats', $chats, 'evo-support' ), $chats );
		}
		if ( $requests > 0 ) {
			/* translators: %d: how many requests a guest sent */
			$words[] = sprintf( _n( '%d request', '%d requests', $requests, 'evo-support' ), $requests );
		}

		if ( ! empty( $words ) ) {
			$items[] = array(
				'plugin' => __( 'Evo Support', 'evo-support' ),
				'label'  => implode( ', ', $words ),
			);
		}

		return $items;
	}

	public static function move_to_account( $visitor_id, $user_id ): void {
		$guest  = (int) $visitor_id < 0 ? self::find_by( 'visitor_id', (int) $visitor_id ) : null;
		$member = (int) $user_id > 0 ? self::for_user( (int) $user_id ) : null;
		if ( ! $guest || ! $member || (int) $guest['user_id'] > 0 ) {
			return;
		}

		self::merge( $member, array( array_merge( $guest, array( 'name' => '', 'email' => '' ) ) ) );
	}

	public static function forget_guest( $visitor_id ): void {
		global $wpdb;

		$row = (int) $visitor_id < 0 ? self::find_by( 'visitor_id', (int) $visitor_id ) : null;
		if ( ! $row ) {
			return;
		}

		$blank = array_fill_keys( array_merge( array( 'name', 'email', 'email_state', 'ip', 'country', 'city' ), self::DETAILS ), '' );
		$wpdb->update( Evo_Support_Schema::table( 'visitors' ), $blank, array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	const ONLINE_FOR = 90;

	public static function here_at( array $row ): int {
		return isset( $row['here_at'] ) ? (int) ( Evo_Support_Time::ms( $row['here_at'] ) / 1000 ) : 0;
	}

	public static function room_at( array $row ): int {
		return isset( $row['room_at'] ) ? (int) ( Evo_Support_Time::ms( $row['room_at'] ) / 1000 ) : 0;
	}

	public static function seen( int $id ): void {
		$row = self::find( $id );
		if ( $row ) {
			self::arrive( $row, true );
		}
	}

	public static function touch( array $row ): void {
		if ( self::here_at( $row ) > 0 && time() - Evo_Support_Time::ms( $row['last_seen'] ) / 1000 < 30 ) {
			return;
		}

		self::arrive( $row, true );
	}

	public static function arrive( array $row, bool $seen = false ): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'visitors' );
		$now   = current_time( 'mysql', true );
		if ( $seen ) {
			$wpdb->update( $table, array( 'last_seen' => $now ), array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
		if ( self::here_at( $row ) > 0 ) {
			return;
		}

		$came = $wpdb->query( $wpdb->prepare( "UPDATE %i SET here_at = %s WHERE id = %d AND here_at = '0000-00-00 00:00:00'", $table, $now, (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $came ) {
			Evo_Support_Events::add( 'team', 'visitor', array( 'id' => (int) $row['id'], 'online' => true ) );
			self::say_back( (int) $row['id'] );
		}
	}

	public static function go( array $row, bool $sure = false ): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'visitors' );
		$went = $wpdb->query( $wpdb->prepare( "UPDATE %i SET here_at = '0000-00-00 00:00:00', last_seen = IF( room_at > '0000-00-00 00:00:00', %s, last_seen ) WHERE id = %d AND here_at > '0000-00-00 00:00:00'", $table, current_time( 'mysql', true ), (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $went ) {
			self::end_visit( $row );
			Evo_Support_Events::add( 'team', 'visitor', array( 'id' => (int) $row['id'], 'online' => false ) );
		}

		if ( $sure ) {
			self::say_left( (int) $row['id'] );
		} elseif ( $went && array() !== self::open_chats( (int) $row['id'] ) ) {
			$gone                     = self::gone_queue();
			$gone[ (int) $row['id'] ] = time();
			update_option( self::GONE, $gone, false );
		}
	}

	private static function end_visit( array $row ): void {
		if ( ! class_exists( 'Evo_Support_Browsing' ) || ! Evo_Support_Browsing::following() ) {
			return;
		}
		$silent = 0 === self::room_at( $row ) && time() - Evo_Support_Time::ms( $row['last_seen'] ) / 1000 > self::ONLINE_FOR;
		$sdk    = Evo_Support_Browsing::sdk();
		$person = Evo_Support_Browsing::person_of( $row );
		$visit  = $silent ? null : $sdk->latest( $person );
		if ( $visit ) {
			$visit = Evo_Support_Browsing::keep_going( $row, $visit );
		}
		if ( $visit && ! Evo_Support_Browsing::stale( $visit ) && method_exists( $sdk, 'end' ) ) {
			$sdk->end( $person );
		}
	}

	const GONE = 'evo_support_gone';

	const GONE_LINE_AFTER = 10;

	public static function open_chats( int $id ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );

		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE visitor = %d AND status = 'open' AND kind = 'chat' ORDER BY id DESC LIMIT 20", $table, $id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private static function gone_queue(): array {
		$gone = get_option( self::GONE, array() );

		return is_array( $gone ) ? array_map( 'intval', $gone ) : array();
	}

	private static function unqueue( int $id ): void {
		$gone = self::gone_queue();
		if ( isset( $gone[ $id ] ) ) {
			unset( $gone[ $id ] );
			update_option( self::GONE, $gone, false );
		}
	}

	public static function waiting_to_say( int $id ): bool {
		return isset( self::gone_queue()[ $id ] );
	}

	private static function site_line( int $conversation ): array {
		$left = Evo_Support_Messages::last_event( $conversation, 'left_site' );
		$back = Evo_Support_Messages::last_event( $conversation, 'on_site' );
		if ( $left && ( ! $back || (int) $back['id'] < (int) $left['id'] ) ) {
			return array( 'left_site', (int) $left['id'] );
		}

		return $back ? array( 'on_site', (int) $back['id'] ) : array( '', 0 );
	}

	public static function say_left( int $id ): void {
		self::unqueue( $id );

		$row = self::find( $id );
		if ( ! $row || self::here_at( $row ) > 0 ) {
			return;
		}
		foreach ( self::open_chats( $id ) as $conversation ) {
			list( $type, $before ) = self::site_line( $conversation );
			if ( 'left_site' !== $type ) {
				Evo_Support_Messages::event( $conversation, 'left_site', array(), 'left_site.' . $before );
			}
		}
	}

	private static function say_back( int $id ): void {
		self::unqueue( $id );

		foreach ( self::open_chats( $id ) as $conversation ) {
			list( $type, $before ) = self::site_line( $conversation );
			if ( 'left_site' === $type ) {
				Evo_Support_Messages::event( $conversation, 'on_site', array(), 'on_site.' . $before );
			}
		}
	}

	public static function say_gone(): void {
		$until = time() - self::GONE_LINE_AFTER;
		foreach ( self::gone_queue() as $id => $at ) {
			if ( $at <= $until ) {
				self::say_left( (int) $id );
			}
		}
	}

	const JOINING = 30;

	public static function left( array $row, string $page = '' ): void {
		if ( 0 !== self::room_at( $row ) ) {
			return;
		}
		$page   = substr( (string) preg_replace( '/[^A-Za-z0-9]/', '', $page ), 0, 16 );
		$latest = (string) get_transient( self::PAGE . (int) $row['id'] );
		if ( '' !== $page && '' !== $latest && $latest !== $page ) {
			return;
		}

		self::go( $row );
	}

	const PAGE = 'evo_support_page_';

	public static function page_is( int $id, string $page ): void {
		$page = substr( (string) preg_replace( '/[^A-Za-z0-9]/', '', $page ), 0, 16 );
		if ( '' !== $page && get_transient( self::PAGE . $id ) !== $page ) {
			set_transient( self::PAGE . $id, $page, 10 * MINUTE_IN_SECONDS );
		}
	}

	public static function is_online( array $row, ?int $now = null ): bool {
		if ( 0 === self::here_at( $row ) ) {
			return false;
		}

		return self::room_at( $row ) > 0 || ( $now ?? time() ) - Evo_Support_Time::ms( $row['last_seen'] ) / 1000 <= self::ONLINE_FOR;
	}

	const SWEEP_EVERY = 10;
	const ROOMS_EVERY = 60;

	public static function sweep( bool $force = false ): void {
		global $wpdb;

		if ( ! $force && get_transient( 'evo_support_sweep' ) ) {
			return;
		}
		set_transient( 'evo_support_sweep', 1, self::SWEEP_EVERY );

		$table  = Evo_Support_Schema::table( 'visitors' );
		$silent = gmdate( 'Y-m-d H:i:s', time() - self::ONLINE_FOR );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE here_at > '0000-00-00 00:00:00' AND room_at = '0000-00-00 00:00:00' AND last_seen < %s LIMIT 200", $table, $silent ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( (array) $rows as $row ) {
			self::go( $row, true );
		}
		self::say_gone();

		if ( ! $force && get_transient( 'evo_support_sweep_rooms' ) ) {
			return;
		}
		set_transient( 'evo_support_sweep_rooms', 1, self::ROOMS_EVERY );

		$in = Evo_Support_Browsing::in_rooms();
		if ( null === $in ) {
			return;
		}
		self::rooms_are( $in );
	}

	public static function rooms_are( array $in ): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'visitors' );
		$in    = array_map( 'intval', $in );

		foreach ( array_chunk( $in, 500 ) as $ids ) {
			$back = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE here_at = '0000-00-00 00:00:00' AND room_at > '0000-00-00 00:00:00' AND id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $table ), $ids ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			foreach ( (array) $back as $row ) {
				Evo_Support_Browsing::came_back( self::typed( $row ) );
			}
		}

		$since  = gmdate( 'Y-m-d H:i:s', time() - self::JOINING );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE here_at > '0000-00-00 00:00:00' AND here_at < %s AND room_at > '0000-00-00 00:00:00' AND room_at < %s LIMIT 500", $table, $since, $since ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$before = (array) get_option( self::EMPTY_ROOMS, array() );
		$empty  = array();
		foreach ( (array) $rows as $row ) {
			$id = (int) $row['id'];
			if ( in_array( $id, $in, true ) ) {
				continue;
			}
			$since_empty = (int) ( $before[ $id ] ?? 0 );
			if ( $since_empty > 0 && time() - $since_empty >= Evo_Support_Cloud::VISIT_WAIT ) {
				self::go( $row );
			} else {
				$empty[ $id ] = $since_empty > 0 ? $since_empty : time();
			}
		}
		if ( $empty !== $before ) {
			update_option( self::EMPTY_ROOMS, $empty, false );
		}
	}

	const EMPTY_ROOMS = 'evo_support_empty_rooms';

	public static function rooms_waiting(): bool {
		return array() !== (array) get_option( self::EMPTY_ROOMS, array() );
	}

	public static function here( int $limit = 200 ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'visitors' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE here_at > '0000-00-00 00:00:00' ORDER BY here_at DESC LIMIT %d", $table, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$here = array();
		foreach ( (array) $rows as $row ) {
			$row = self::registered( self::typed( $row ) );
			if ( self::is_online( $row ) ) {
				$here[] = $row;
			}
		}

		return $here;
	}

	public static function name( array $row ): string {
		if ( '' !== $row['name'] ) {
			return $row['name'];
		}

		/* translators: %d: a number given to each visitor who did not say their name */
		return sprintf( __( 'Visitor %d', 'evo-support' ), (int) $row['id'] );
	}

	public static function unnamed_words(): array {
		$number = 987654321;

		return explode(
			(string) $number,
			self::name(
				array(
					'name' => '',
					'id'   => $number,
				)
			),
			2
		) + array( '', '' );
	}

	public static function present( array $row ): array {
		return array(
			'id'         => (int) $row['id'],
			'name'       => self::name( $row ),
			'named'      => '' !== $row['name'],
			'email'      => $row['email'],
			'emailState' => $row['email_state'],
			'userId'     => (int) $row['user_id'],
			'guest'      => 0 === (int) $row['user_id'],
			'website'    => self::website_of( $row ),
			'signed'     => 'signed' === (string) ( $row['identity'] ?? '' ),
			'callId'     => (int) $row['user_id'] > 0 ? (int) $row['user_id'] : min( 0, (int) $row['visitor_id'] ),
			'avatar'     => self::photo( $row ),
			'ip'         => Evo_Support_Client::shown( (string) $row['ip'] ),
			'country'    => $row['country'],
			'city'       => $row['city'],
			'device'     => $row['device'],
			'browser'    => $row['browser'],
			'os'         => $row['os'],
			'userAgent'  => (string) ( $row['user_agent'] ?? '' ),
			'language'   => $row['language'],
			'timezone'   => $row['timezone'],
			'referrer'   => $row['referrer'],
			'visits'     => (int) $row['visits'],
			'firstSeen'  => Evo_Support_Time::ms( $row['first_seen'] ),
			'lastSeen'   => Evo_Support_Time::ms( $row['last_seen'] ),
		);
	}

	public static function photo( array $row, int $size = 96 ): string {
		if ( (int) $row['user_id'] > 0 ) {
			return Evo_Support_Team::avatar_url( (int) $row['user_id'], $size );
		}
		$photo = self::guest_photo( (int) ( $row['visitor_id'] ?? 0 ) );
		$email = (string) ( $row['email'] ?? '' );
		if ( '' !== $photo || ! is_email( $email ) || ! get_option( 'show_avatars' ) ) {
			return $photo;
		}

		return (string) get_avatar_url(
			$email,
			array(
				'size'    => $size,
				'default' => 'blank',
			)
		);
	}

	private static function guest_photo( int $visitor_id ): string {
		if ( Evo_Support_Inbox_Page::has( 'photo', (string) $visitor_id ) ) {
			return (string) Evo_Support_Inbox_Page::get( 'photo', (string) $visitor_id );
		}
		$profiles = $visitor_id < 0 ? self::profiles() : null;
		$photo    = $profiles ? $profiles->photo( $visitor_id ) : null;

		return is_array( $photo ) ? (string) $photo['small'] : '';
	}

	public static function guest_photos( array $visitor_ids ): ?array {
		$profiles = self::profiles();
		if ( ! $profiles || ! method_exists( $profiles, 'photos' ) ) {
			return null;
		}

		return array_map(
			static fn ( $photo ) => is_array( $photo ) ? (string) $photo['small'] : '',
			$profiles->photos( array_values( array_filter( $visitor_ids, static fn ( $id ) => (int) $id < 0 ) ) )
		);
	}

	public static function of_person( int $person ): ?array {
		if ( 0 === $person ) {
			return null;
		}
		if ( Evo_Support_Inbox_Page::has( 'person', (string) $person ) ) {
			return Evo_Support_Inbox_Page::get( 'person', (string) $person );
		}

		return self::find_by( $person > 0 ? 'user_id' : 'visitor_id', $person );
	}

	private static function find_by( string $column, int $value ): ?array {
		global $wpdb;

		$table  = Evo_Support_Schema::table( 'visitors' );
		$column = 'user_id' === $column ? 'user_id' : 'visitor_id';
		$row    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE %i = %d ORDER BY id ASC LIMIT 1", $table, $column, $value ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::registered( self::typed( $row ) ) : null;
	}

	private static function insert( array $fields ): void {
		global $wpdb;

		$now    = current_time( 'mysql', true );
		$table  = Evo_Support_Schema::table( 'visitors' );
		$person = array( (int) ( $fields['visitor_id'] ?? 0 ), (int) ( $fields['user_id'] ?? 0 ) );
		$stored = self::sealed_for( $person[0], $person[1], array( 'email' => mb_substr( (string) ( $fields['email'] ?? '' ), 0, 190 ) ) );
		$name    = mb_substr( (string) ( $fields['name'] ?? '' ), 0, 190 );
		$website = substr( (string) ( $fields['website'] ?? '' ), 0, 64 );
		$seen    = (string) ( $fields['last_seen'] ?? $now );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( array_key_exists( 'email_hash', $stored ) ) {
			$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i (visitor_id, user_id, name, email, email_hash, website, first_seen, last_seen) VALUES (%d, %d, %s, %s, %s, %s, %s, %s)", $table, $person[0], $person[1], $name, $stored['email'], (string) $stored['email_hash'], $website, $now, $seen ) );
		} else {
			$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i (visitor_id, user_id, name, email, website, first_seen, last_seen) VALUES (%d, %d, %s, %s, %s, %s, %s)", $table, $person[0], $person[1], $name, $stored['email'], $website, $now, $seen ) );
		}
		// phpcs:enable
	}

	public static function mailable_sql( string $alias ): string {
		$alias = preg_replace( '/[^a-z_]/', '', $alias );
		$own   = "( {$alias}.email <> '' AND {$alias}.email_state <> 'bounced' )";
		$table = self::email_store_table();

		return '' === $table ? $own : "( {$own} OR ( {$alias}.visitor_id < 0 AND {$alias}.user_id = 0 AND EXISTS ( SELECT 1 FROM {$table} e WHERE e.number = -{$alias}.visitor_id AND e.email <> '' AND e.bounced_at IS NULL ) ) )";
	}

	public static function email_store_table(): string {
		$emails = self::emails();
		$store  = $emails ? $emails->store() : null;

		return $store && method_exists( $store, 'table' ) ? (string) $store->table() : '';
	}

	public static function rows_of_address( string $email ): array {
		global $wpdb;

		$email = sanitize_email( trim( $email ) );
		if ( ! is_email( $email ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'visitors' );
		$hashes = Evo_Support_Stored::hashes( 'email', $email );
		$ids    = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE ( email = %s' . ' OR email_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ')' . ' )', array_merge( array( $table, strtolower( trim( $email ) ) ), $hashes ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_values( array_unique( array_merge( $ids, self::rows_of_guests( self::guests_of_address( $email ) ) ) ) );
	}

	public static function email_search_rows( string $search ): array {
		$search = trim( $search );
		$emails = self::emails();
		$found  = $emails && '' !== $search && false === strpos( $search, ' ' ) && method_exists( $emails, 'search' ) ? $emails->search( $search ) : array();

		return array_values( array_map( 'intval', self::rows_of_guests( $found ) ) );
	}

	public static function guests_of_address( string $email ): array {
		$emails = self::emails();

		return $emails ? array_map( 'intval', $emails->visitors_of( $email ) ) : array();
	}

	public static function rows_of_guests( array $guests ): array {
		global $wpdb;

		$guests = array_values( array_filter( array_map( 'intval', $guests ), static fn( $id ) => $id < 0 ) );
		if ( empty( $guests ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'visitors' );

		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE visitor_id IN (' . implode( ',', array_fill( 0, count( $guests ), '%d' ) ) . ') AND user_id = 0 ORDER BY id ASC', array_merge( array( $table ), $guests ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function make_registry_tables(): bool {
		$emails   = self::emails();
		$profiles = self::profiles();

		if ( $profiles && method_exists( $profiles, 'install' ) ) {
			$profiles->install();
		}
		if ( class_exists( 'WordPlus_SDK_Visitors_Table' ) ) {
			( new WordPlus_SDK_Visitors_Table() )->install();
		}

		return $emails ? $emails->install() : false;
	}

	public static function move_to_registry(): bool {
		global $wpdb;

		$emails   = self::emails();
		$profiles = self::profiles();
		if ( ! $emails || ! self::make_registry_tables() ) {
			return false;
		}

		$table = Evo_Support_Schema::table( 'visitors' );
		$after = 0;
		$hashed = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, $wpdb->esc_like( 'email_hash' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, visitor_id, name, email, email_state FROM %i WHERE id > %d AND visitor_id < 0 AND user_id = 0 AND ( email <> '' OR name <> '' ) ORDER BY id ASC LIMIT 200", $table, $after ), ARRAY_A );

			foreach ( $rows as $row ) {
				$after = (int) $row['id'];
				$guest = (int) $row['visitor_id'];

				if ( '' !== (string) $row['name'] && $profiles && '' === (string) $profiles->name( $guest ) ) {
					$profiles->set_name( $guest, (string) $row['name'] );
				}

				$address = '' === (string) $row['email'] ? '' : (string) Evo_Support_Stored::read( (string) $row['email'], self::context( $guest, 0, 'email' ) );
				if ( '' === $address ) {
					continue;
				}

				$kept = $emails->get( $guest );
				if ( null === $kept && true === $emails->set( $guest, $address, self::SOURCE ) ) {
					if ( 'bounced' === (string) $row['email_state'] ) {
						$emails->bounced( $guest, true, self::SOURCE );
					}
					$kept = $emails->get( $guest );
				}

				if ( $kept && 0 === strcasecmp( (string) $kept['email'], $address ) ) {
					$wpdb->update( $table, array( 'email' => '', 'email_state' => '' ) + ( $hashed ? array( 'email_hash' => '' ) : array() ), array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				}
			}
		} while ( count( $rows ) >= 200 );

		return true;
	}

	public static function merge_duplicates(): int {
		global $wpdb;

		$table  = Evo_Support_Schema::table( 'visitors' );
		$groups = $wpdb->get_results( $wpdb->prepare( "SELECT visitor_id, user_id FROM %i GROUP BY visitor_id, user_id HAVING COUNT(*) > 1", $table ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$gone   = 0;

		foreach ( (array) $groups as $group ) {
			$rows = array_map(
				array( __CLASS__, 'typed' ),
				(array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE visitor_id = %d AND user_id = %d ORDER BY id ASC", $table, (int) $group['visitor_id'], (int) $group['user_id'] ), ARRAY_A ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			);

			if ( count( $rows ) > 1 ) {
				$keep  = array_shift( $rows );
				$gone += self::merge( $keep, $rows );
			}
		}

		return $gone;
	}

	private static function merge( array $keep, array $others ): int {
		global $wpdb;

		$id  = (int) $keep['id'];
		$ids = array_map( 'intval', array_column( $others, 'id' ) );
		$names = array_map(
			static function ( $row ) {
				return 'v' . (int) $row;
			},
			$ids
		);

		usort(
			$others,
			static function ( $a, $b ) {
				return strcmp( (string) $b['last_seen'], (string) $a['last_seen'] );
			}
		);
		$data = array();
		foreach ( self::MERGED as $key ) {
			foreach ( '' === (string) ( $keep[ $key ] ?? '' ) ? $others : array() as $other ) {
				if ( '' !== (string) ( $other[ $key ] ?? '' ) ) {
					$data[ $key ] = $other[ $key ];
					break;
				}
			}
		}
		foreach ( '' === (string) $keep['email'] ? $others : array() as $other ) {
			if ( '' !== (string) $other['email'] ) {
				$data['email']       = $other['email'];
				$data['email_state'] = $other['email_state'];
				break;
			}
		}
		$all            = array_merge( array( $keep ), $others );
		$data['visits'] = max( array_map( 'intval', array_column( $all, 'visits' ) ) );
		$times = array_filter(
			array_column( $all, 'first_seen' ),
			static function ( $time ) {
				return '0000-00-00 00:00:00' !== (string) $time;
			}
		);
		if ( ! empty( $times ) ) {
			$data['first_seen'] = min( $times );
		}
		$data['last_seen'] = max( array_column( $all, 'last_seen' ) );

		$visitors      = Evo_Support_Schema::table( 'visitors' );
		$conversations = Evo_Support_Schema::table( 'conversations' );
		$messages      = Evo_Support_Schema::table( 'messages' );
		$reactions     = Evo_Support_Schema::table( 'reactions' );
		$files         = Evo_Support_Schema::table( 'files' );
		$visits        = Evo_Support_Schema::table( 'visits' );
		$carts         = Evo_Support_Schema::table( 'carts' );
		$mine          = 'v' . $id;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$hashed = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $visitors, $wpdb->esc_like( 'email_hash' ) ) );
		$wpdb->update( $visitors, $hashed ? self::sealed_for( (int) $keep['visitor_id'], (int) $keep['user_id'], $data ) : $data, array( 'id' => $id ) );
		if ( $hashed && isset( $data['email'] ) ) {
			Evo_Support_Stored::index_visitor( $id, (string) $data['email'] );
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET visitor = %d WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $conversations, $id ), $ids ) ) );
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET visitor = %d WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $visits, $id ), $ids ) ) );
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET author = %d WHERE author_type = 'visitor' AND author IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $messages, $id ), $ids ) ) );
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET who = %s WHERE who IN (' . implode( ',', array_fill( 0, count( $names ), '%s' ) ) . ')', array_merge( array( $files, $mine ), $names ) ) );
		$wpdb->query( $wpdb->prepare( 'UPDATE IGNORE %i SET who = %s WHERE who IN (' . implode( ',', array_fill( 0, count( $names ), '%s' ) ) . ')', array_merge( array( $reactions, $mine ), $names ) ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE who IN (' . implode( ',', array_fill( 0, count( $names ), '%s' ) ) . ')', array_merge( array( $reactions ), $names ) ) );

		if ( $carts === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $carts ) ) ) ) {
			$newest = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT visitor FROM %i WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ', %d) ORDER BY updated_at DESC, visitor ASC LIMIT 1', array_merge( array( $carts ), $ids, array( $id ) ) ) );
			if ( $newest > 0 && $newest !== $id ) {
				$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE visitor = %d', $carts, $id ) );
				$wpdb->query( $wpdb->prepare( 'UPDATE %i SET visitor = %d WHERE visitor = %d', $carts, $id, $newest ) );
			}
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $carts ), $ids ) ) );
		}

		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $visitors ), $ids ) ) );
		// phpcs:enable

		return count( $ids );
	}

	private static function typed( array $row ): array {
		foreach ( array( 'id', 'visitor_id', 'user_id', 'visits' ) as $key ) {
			$row[ $key ] = (int) $row[ $key ];
		}

		foreach ( Evo_Support_Stored::VISITOR_FIELDS as $field ) {
			if ( isset( $row[ $field ] ) ) {
				$row[ $field ] = (string) Evo_Support_Stored::read( $row[ $field ], self::context( $row['visitor_id'], $row['user_id'], $field ) );
			}
		}
		unset( $row['email_hash'] );

		return $row;
	}
}
