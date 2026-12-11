<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Blocks {

	const COUNT = 'evo_support_blocked';

	const ADDRESS_FOR = 7 * DAY_IN_SECONDS;

	const REASON = 500;

	const PAGE = 100;

	const HELD_SHOWN = 200;

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_action( 'evo_support_daily', array( __CLASS__, 'clean' ) );
		add_action( 'wordplus_visitor_signed_in', array( __CLASS__, 'signed_in' ), 10, 2 );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'evo_support_install', array( __CLASS__, 'install' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
	}

	public static function install(): void {
		add_option( self::COUNT, 0, '', true );
	}

	public static function any(): bool {
		return (int) get_option( self::COUNT, 0 ) > 0;
	}

	public static function holding( ?array $visitor = null ): ?array {
		if ( ! self::any() ) {
			return null;
		}

		$guest = Evo_Support_Visitors::guest_id();
		$ip    = Evo_Support_Client::ip();

		return self::search(
			array(
				'guests' => array_filter( array( $guest, (int) ( $visitor['visitor_id'] ?? 0 ) ) ),
				'users'  => array_filter( array( get_current_user_id(), (int) ( $visitor['user_id'] ?? 0 ), self::linked( $guest ) ) ),
				'emails' => self::emails( $visitor ),
				'ip'     => $ip,
			)
		);
	}

	public static function of_visitor( ?array $visitor ): ?array {
		if ( ! $visitor || ! self::any() ) {
			return null;
		}

		$guest = (int) $visitor['visitor_id'];

		return self::search(
			array(
				'guests' => array_filter( array( $guest ) ),
				'users'  => array_filter( array( (int) $visitor['user_id'], self::linked( $guest ) ) ),
				'emails' => self::emails( $visitor ),
				'ip'     => '',
			)
		);
	}

	public static function email_held( string $email ): bool {
		$email = strtolower( trim( $email ) );

		if ( '' === $email || ! self::any() ) {
			return false;
		}

		return null !== self::search(
			array(
				'guests' => array(),
				'users'  => array(),
				'emails' => array( $email ),
				'ip'     => '',
			)
		);
	}

	private static function search( array $by ): ?array {
		global $wpdb;

		$table  = Evo_Support_Schema::table( 'blocks' );
		$guests = array_values( array_filter( array_unique( array_map( 'intval', $by['guests'] ) ), static fn( $id ) => $id < 0 ) );
		$users  = array_values( array_filter( array_unique( array_map( 'intval', $by['users'] ) ), static fn( $id ) => $id > 0 ) );
		$emails = array_values( array_filter( array_unique( array_map( 'strval', $by['emails'] ) ), 'strlen' ) );

		if ( empty( $guests ) && empty( $users ) && empty( $emails ) && '' === $by['ip'] ) {
			return null;
		}

		$rows  = array();
		$error = '';
		$quiet = $wpdb->suppress_errors( true );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $guests ) {
			$rows[] = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE visitor_id IN (' . implode( ',', array_fill( 0, count( $guests ), '%d' ) ) . ') ORDER BY id DESC LIMIT 1', array_merge( array( $table ), $guests ) ), ARRAY_A );
			$error .= $wpdb->last_error;
		}
		if ( $users ) {
			$rows[] = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE user_id IN (' . implode( ',', array_fill( 0, count( $users ), '%d' ) ) . ') ORDER BY id DESC LIMIT 1', array_merge( array( $table ), $users ) ), ARRAY_A );
			$error .= $wpdb->last_error;
		}
		foreach ( $emails as $email ) {
			$hashes = Evo_Support_Stored::lookups( 'email', $email );
			if ( empty( $hashes ) ) {
				$rows[] = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s ORDER BY id DESC LIMIT 1', $table, $email ), ARRAY_A );
			} else {
				$rows[] = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s OR email_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') ORDER BY id DESC LIMIT 1', array_merge( array( $table, $email ), $hashes ) ), ARRAY_A );
			}
			$error .= $wpdb->last_error;
		}
		if ( '' !== $by['ip'] ) {
			$hashes = Evo_Support_Stored::lookups( 'ip', $by['ip'] );
			if ( empty( $hashes ) ) {
				$rows[] = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE ip = %s AND ip_until > %s ORDER BY id DESC LIMIT 1', $table, $by['ip'], Evo_Support_Time::now() ), ARRAY_A );
			} else {
				$rows[] = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE ( ip = %s OR ip_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') ) AND ip_until > %s ORDER BY id DESC LIMIT 1', array_merge( array( $table, $by['ip'] ), $hashes, array( Evo_Support_Time::now() ) ) ), ARRAY_A );
			}
			$error .= $wpdb->last_error;
		}
		// phpcs:enable
		$wpdb->suppress_errors( $quiet );

		$row = null;
		foreach ( array_filter( $rows ) as $found ) {
			if ( null === $row || (int) $found['id'] > (int) $row['id'] ) {
				$row = $found;
			}
		}

		if ( '' !== $error ) {
			return self::unread( $error );
		}

		return $row ? self::typed( $row ) : null;
	}

	private static function unread( string $error ): array {
		static $noted = false;

		if ( ! $noted ) {
			$noted = true;
			Evo_Support_Schema::note( 'Evo Support: the blocked visitors could not be read, so the visitor is held until they can: ' . $error );
		}

		return array(
			'id'         => 0,
			'visitor'    => 0,
			'visitor_id' => 0,
			'user_id'    => 0,
			'email'      => '',
			'ip'         => '',
			'ip_until'   => null,
			'reason'     => '',
			'blocked_by' => 0,
			'created_at' => '0000-00-00 00:00:00',
			'unread'     => true,
		);
	}

	public static function is_unread( ?array $block ): bool {
		return is_array( $block ) && ! empty( $block['unread'] );
	}

	private static function emails( ?array $visitor ): array {
		$emails = array();

		if ( $visitor && '' !== (string) $visitor['email'] ) {
			$emails[] = strtolower( (string) $visitor['email'] );
		}

		$user = get_userdata( (int) ( $visitor['user_id'] ?? get_current_user_id() ) );
		if ( $user && '' !== (string) $user->user_email ) {
			$emails[] = strtolower( (string) $user->user_email );
		}

		return $emails;
	}

	private static function linked( int $guest ): int {
		$registry = $guest < 0 && function_exists( 'wordplus_visitors' ) ? wordplus_visitors() : null;
		$row      = $registry ? $registry->store()->find( abs( $guest ) ) : null;

		return is_array( $row ) ? (int) ( $row['user_id'] ?? 0 ) : 0;
	}

	public static function signed_in( $visitor_id, $user_id ): void {
		global $wpdb;

		if ( ! self::any() ) {
			return;
		}

		$wpdb->update( Evo_Support_Schema::table( 'blocks' ), array( 'user_id' => (int) $user_id ), array( 'visitor_id' => (int) $visitor_id, 'user_id' => 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function may_block( int $user_id ): bool {
		if ( ! Evo_Support_Team::is_member( $user_id ) ) {
			return false;
		}

		return 'admins' !== Evo_Support_Settings::get( 'blockWho' ) || user_can( $user_id, Evo_Support_Team::MANAGE );
	}

	public static function may_unblock( array $block, int $user_id ): bool {
		return user_can( $user_id, Evo_Support_Team::MANAGE ) || ( $user_id > 0 && (int) $block['blocked_by'] === $user_id && Evo_Support_Team::is_member( $user_id ) );
	}

	public static function block( array $visitor, int $by, array $args = array() ): array {
		global $wpdb;

		$existing = self::of_visitor( $visitor );
		if ( $existing && ! self::is_unread( $existing ) ) {
			return $existing;
		}

		$guest  = (int) $visitor['visitor_id'];
		$user   = (int) $visitor['user_id'];
		$reason = mb_substr( trim( sanitize_textarea_field( (string) ( $args['reason'] ?? '' ) ) ), 0, self::REASON );
		$email  = ! empty( $args['email'] ) ? strtolower( (string) $visitor['email'] ) : '';
		$ip     = ! empty( $args['address'] ) ? (string) $visitor['ip'] : '';
		$now    = time();

		$quiet = $wpdb->suppress_errors();
		$email = mb_substr( $email, 0, 190 );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			Evo_Support_Schema::table( 'blocks' ),
			array(
				'visitor'    => (int) $visitor['id'],
				'visitor_id' => $guest,
				'user_id'    => $user > 0 ? $user : self::linked( $guest ),
				'email'      => Evo_Support_Stored::store( $email, self::context( (int) $visitor['id'], 'email' ), Evo_Support_Stored::ROOMS['email'] ),
				'ip'         => Evo_Support_Stored::store( $ip, self::context( (int) $visitor['id'], 'ip' ), Evo_Support_Stored::ROOMS['ip'] ),
				'ip_until'   => '' === $ip ? null : Evo_Support_Time::mysql( $now + self::ADDRESS_FOR ),
				'reason'     => Evo_Support_Stored::store( $reason, self::context( (int) $visitor['id'], 'reason' ) ),
				'blocked_by' => $by,
				'created_at' => Evo_Support_Time::mysql( $now ),
			) + array_filter(
				array(
					'email_hash' => Evo_Support_Stored::hash( 'email', $email ),
					'ip_hash'    => Evo_Support_Stored::hash( 'ip', $ip ),
				),
				'strlen'
			)
		);
		$id = (int) $wpdb->insert_id;
		$wpdb->suppress_errors( $quiet );

		if ( $id <= 0 ) {
			return (array) self::of_visitor( $visitor );
		}

		self::recount();

		$block = (array) self::find( $id );
		$lines = array( 'by' => $by );
		if ( '' !== $reason ) {
			$lines['reason'] = $reason;
		}

		$from = Evo_Support_Conversations::find( absint( $args['conversation'] ?? 0 ) );
		if ( $from && (int) $from['visitor'] === (int) $visitor['id'] && 'open' !== $from['status'] ) {
			Evo_Support_Messages::event( (int) $from['id'], 'blocked', $lines );
			Evo_Support_Conversations::announce_to_team( (int) $from['id'], 'blocked' );
		}

		foreach ( Evo_Support_Conversations::open_for_visitor( (int) $visitor['id'] ) as $row ) {
			self::close( $row, $by, $lines );
		}

		self::out_of_rooms( $visitor );

		Evo_Support_Limits::note( $visitor, 'blocked', $by );

		do_action( 'evo_support_blocked', $block, $visitor );

		return $block;
	}

	private static function close( array $row, int $by, array $lines ): void {
		$id = (int) $row['id'];

		Evo_Support_Conversations::update(
			$id,
			array(
				'status'    => 'closed',
				'closed_at' => Evo_Support_Time::now(),
				'closed_by' => $by,
				'waiting'   => 'nobody',
				'asked_at'  => null,
			)
		);
		Evo_Support_Messages::event( $id, 'blocked', $lines );
		Evo_Support_Conversations::announce_to_team( $id, 'blocked' );

		do_action( 'evo_support_chat_gone', $id, $by );
	}

	private static function out_of_rooms( array $visitor ): void {
		if ( ! Evo_Support_Cloud::active() ) {
			return;
		}

		$who = (int) $visitor['user_id'] > 0 ? (int) $visitor['user_id'] : (int) $visitor['visitor_id'];

		foreach ( Evo_Support_Conversations::for_visitor( (int) $visitor['id'], 50 ) as $row ) {
			wordplus_realtime()->in( Evo_Support_Cloud::room( Evo_Support_Events::room( (int) $row['id'] ) ) )->kick( $who );
		}
	}

	public static function caught( array $visitor, array $block ): void {
		global $wpdb;

		if ( self::is_unread( $block ) ) {
			return;
		}

		$messages = Evo_Support_Schema::table( 'messages' );

		foreach ( Evo_Support_Conversations::open_for_visitor( (int) $visitor['id'] ) as $row ) {
			$id       = (int) $row['id'];
			$answered = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE conversation = %d AND author_type IN ('team','bot') AND kind IN ('text','email')", $messages, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			if ( $answered > 0 ) {
				self::close(
					$row,
					(int) $block['blocked_by'],
					array(
						'by'     => (int) $block['blocked_by'],
						'email'  => (string) $block['email'],
						'reason' => (string) $block['reason'],
					)
				);
				continue;
			}

			$wpdb->query( $wpdb->prepare( "UPDATE %i SET kind = 'held' WHERE conversation = %d AND author_type = 'visitor' AND kind IN ('text','email')", $messages, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			Evo_Support_Conversations::update(
				$id,
				array(
					'status'       => 'held',
					'last_message' => 0,
					'waiting'      => 'nobody',
					'asked_at'     => null,
				)
			);
			Evo_Support_Conversations::announce_to_team( $id, 'held' );

			do_action( 'evo_support_chat_gone', $id, null );
		}

		self::out_of_rooms( $visitor );
	}

	public static function unblock( array $block, int $by ): void {
		global $wpdb;

		$wpdb->delete( Evo_Support_Schema::table( 'blocks' ), array( 'id' => (int) $block['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		self::recount();

		$rows = Evo_Support_Conversations::for_visitor( (int) $block['visitor'], 1 );
		foreach ( $rows as $row ) {
			if ( 'held' !== $row['status'] ) {
				Evo_Support_Messages::event( (int) $row['id'], 'unblocked', array( 'by' => $by ) );
				Evo_Support_Conversations::announce_to_team( (int) $row['id'], 'unblocked' );
			}
		}

		Evo_Support_Limits::note( (array) ( Evo_Support_Visitors::find( (int) $block['visitor'] ) ?? $block ), 'unblocked', $by );

		do_action( 'evo_support_unblocked', $block );
	}

	private static function recount(): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'blocks' );

		update_option( self::COUNT, (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $table ) ), true ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function hold( array $visitor, ?array $row, array $block, array $message, array $start = array() ) {
		$client_id = (string) ( $message['client_id'] ?? '' );
		$first     = Evo_Support_Conversations::started_by( (int) $visitor['id'], $client_id );
		$row       = $first ?? $row;
		$open      = $first || ( $row && ( 'closed' !== $row['status'] || self::reads_open( $row, $block ) || 'same' === Evo_Support_Conversations::after_close( $row ) ) );

		if ( ! $open ) {
			$id  = Evo_Support_Conversations::create( (int) $visitor['id'], array( 'held' => true, 'client_id' => $client_id ) + $start );
			$row = $id > 0 ? Evo_Support_Conversations::find( $id ) : Evo_Support_Conversations::started_by( (int) $visitor['id'], $client_id );
		}

		if ( ! $row ) {
			return new WP_Error( 'evo_support_not_saved', __( 'The chat could not be started. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		$saved = Evo_Support_Messages::hold( (int) $row['id'], (int) $visitor['id'], $message );

		return is_wp_error( $saved ) ? $saved : array(
			'conversation' => Evo_Support_Conversations::find( (int) $row['id'] ),
			'message'      => $saved,
		);
	}

	public static function keep_held_files( array $kept, $held ): void {
		if ( empty( $kept ) ) {
			return;
		}

		$ours = ! is_wp_error( $held ) && ! empty( $held['message'] ) && ! empty( $held['conversation'] )
			&& array_map( 'intval', (array) ( $held['message']['meta']['files'] ?? array() ) ) === array_map( 'intval', $kept );

		if ( ! $ours ) {
			array_map( array( 'Evo_Support_Files', 'delete' ), $kept );
			return;
		}

		Evo_Support_Files::claim( $kept, $held );
	}

	public static function reads_open( array $row, array $block ): bool {
		if ( 'held' === $row['status'] ) {
			return true;
		}

		if ( 'closed' !== $row['status'] ) {
			return false;
		}

		return ( ! empty( $row['closed_at'] ) && (string) $row['closed_at'] >= (string) $block['created_at'] ) || Evo_Support_Messages::held_in( (int) $row['id'] ) > 0;
	}

	public static function for_visitor( array $row, ?array $block ): array {
		$shown = Evo_Support_Conversations::present_for_visitor( $row );

		if ( $block && self::reads_open( $row, $block ) ) {
			$shown['status']   = 'open';
			$shown['closedAt'] = 0;
			$shown['closedBy'] = 0;
		}

		return $shown;
	}

	public static function find( int $id ): ?array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'blocks' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::typed( $row ) : null;
	}

	public static function present( array $block, int $user_id ): array {
		$visitor = Evo_Support_Visitors::find( (int) $block['visitor'] );
		$user    = (int) $block['user_id'] > 0 ? get_userdata( (int) $block['user_id'] ) : false;
		$by      = (int) $block['blocked_by'];
		$until   = ! empty( $block['ip_until'] ) ? Evo_Support_Time::ms( (string) $block['ip_until'] ) : 0;

		return array(
			'id'      => (int) $block['id'],
			'visitor' => (int) $block['visitor'],
			'name'    => $visitor ? Evo_Support_Visitors::name( $visitor ) : ( $user ? (string) $user->display_name : __( 'A visitor', 'evo-support' ) ),
			'login'   => $user ? (string) $user->user_login : '',
			'avatar'  => $user ? Evo_Support_Team::avatar_url( (int) $block['user_id'] ) : '',
			'browser' => (int) $block['visitor_id'] < 0,
			'account' => false !== $user,
			'email'   => (string) $block['email'],
			'ip'      => $until > time() * 1000 ? Evo_Support_Client::shown( (string) $block['ip'] ) : '',
			'until'   => $until > time() * 1000 ? $until : 0,
			'by'      => $by,
			'byName'  => $by > 0 ? Evo_Support_Team::first_name( $by ) : '',
			'at'      => Evo_Support_Time::ms( (string) $block['created_at'] ),
			'reason'  => (string) $block['reason'],
			'held'    => self::held_count( $block ),
			'mine'    => $by > 0 && $by === $user_id,
			'may'     => self::may_unblock( $block, $user_id ),
		);
	}

	public static function shown( ?array $visitor, int $user_id ): ?array {
		$block = self::of_visitor( $visitor );

		return $block && ! self::is_unread( $block ) ? self::present( $block, $user_id ) : null;
	}

	private static function held_count( array $block ): int {
		global $wpdb;

		$conversations = Evo_Support_Schema::table( 'conversations' );
		$messages      = Evo_Support_Schema::table( 'messages' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i m INNER JOIN %i c ON c.id = m.conversation WHERE c.visitor = %d AND m.kind = 'held'", $messages, $conversations, (int) $block['visitor'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function list( string $search = '' ): array {
		global $wpdb;

		$blocks   = Evo_Support_Schema::table( 'blocks' );
		$visitors = Evo_Support_Schema::table( 'visitors' );
		$search   = trim( $search );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( '' === $search ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT b.* FROM %i b ORDER BY b.id DESC LIMIT %d', $blocks, self::PAGE ), ARRAY_A );
		} else {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			$guests = array_merge( array( -1 ), Evo_Support_Visitors::email_search_rows( $search ) );
			$email = Evo_Support_Stored::lookup( 'email', $search );
			$email = '' === $email ? Evo_Support_Stored::NO_HASH : $email;
			$ip    = Evo_Support_Stored::lookup( 'ip', $search );
			$ip    = '' === $ip ? Evo_Support_Stored::NO_HASH : $ip;
			$people = array_merge( array( -1 ), array_map( 'intval', Evo_Support_Stored::find_visitors( $search ) ) );
			$rows   = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT b.* FROM %i b LEFT JOIN %i v ON v.id = b.visitor WHERE ( b.email LIKE %s OR b.ip LIKE %s OR v.name LIKE %s OR v.email LIKE %s OR b.email_hash = %s OR v.email_hash = %s OR b.ip_hash = %s OR v.id IN ('
					. implode( ',', array_fill( 0, count( $guests ), '%d' ) )
					. ') OR b.visitor IN ('
					. implode( ',', array_fill( 0, count( $people ), '%d' ) )
					. ') ) ORDER BY b.id DESC LIMIT %d',
					array_merge( array( $blocks, $visitors, $like, $like, $like, $like, $email, $email, $ip ), $guests, $people, array( self::PAGE ) )
				),
				ARRAY_A
			);
		}
		// phpcs:enable

		return array_map( array( __CLASS__, 'typed' ), (array) $rows );
	}

	public static function held( array $block ): array {
		global $wpdb;

		$conversations = Evo_Support_Schema::table( 'conversations' );
		$messages      = Evo_Support_Schema::table( 'messages' );
		$rows          = $wpdb->get_results( $wpdb->prepare( "SELECT m.* FROM %i m INNER JOIN %i c ON c.id = m.conversation WHERE c.visitor = %d AND m.kind = 'held' ORDER BY m.id DESC LIMIT %d", $messages, $conversations, (int) $block['visitor'], self::HELD_SHOWN ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_reverse(
			array_map(
				static function ( $row ) {
					$row = Evo_Support_Messages::from_row( $row );
					return array(
						'id'   => (int) $row['id'],
						'at'   => Evo_Support_Time::ms( (string) $row['created_at'] ),
						'text' => (string) $row['text'],
					);
				},
				(array) $rows
			)
		);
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
			'/inbox/visitors/(?P<id>\d+)/block',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'team_blocks' ),
					'permission_callback' => array( __CLASS__, 'can_block' ),
					'args'                => $id + array(
						'reason'       => array( 'type' => 'string' ),
						'email'        => array( 'type' => 'boolean' ),
						'address'      => array( 'type' => 'boolean' ),
						'conversation' => array( 'type' => 'integer' ),
					),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'team_unblocks' ),
					'permission_callback' => array( __CLASS__, 'can_unblock' ),
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			$ns,
			'/blocked',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_list' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/blocked/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'rest_unblock' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			$ns,
			'/blocked/(?P<id>\d+)/held',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_held' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				'args'                => $id,
			)
		);
	}

	public static function can_block(): bool {
		return self::may_block( get_current_user_id() );
	}

	public static function can_unblock( WP_REST_Request $request ) {
		if ( ! Evo_Support_Rest::is_team() ) {
			return false;
		}

		$block = self::of_visitor( Evo_Support_Visitors::find( (int) $request['id'] ) );
		if ( ! $block || self::is_unread( $block ) || self::may_unblock( $block, get_current_user_id() ) ) {
			return true;
		}

		return new WP_Error( 'evo_support_unblock', __( 'Only the member who blocked this visitor, or an administrator, can unblock them.', 'evo-support' ), array( 'status' => 403 ) );
	}

	public static function team_blocks( WP_REST_Request $request ) {
		$visitor = Evo_Support_Visitors::find( (int) $request['id'] );
		if ( ! $visitor ) {
			return new WP_Error( 'evo_support_no_visitor', __( 'This visitor does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		if ( (int) $visitor['user_id'] > 0 && Evo_Support_Team::is_member( (int) $visitor['user_id'] ) ) {
			return new WP_Error( 'evo_support_block_team', __( 'A member of the team cannot be blocked.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$block = self::block(
			$visitor,
			get_current_user_id(),
			array(
				'reason'       => $request->get_param( 'reason' ),
				'email'        => rest_sanitize_boolean( $request->get_param( 'email' ) ),
				'address'      => rest_sanitize_boolean( $request->get_param( 'address' ) ),
				'conversation' => $request->get_param( 'conversation' ),
			)
		);

		if ( self::is_unread( $block ) ) {
			return new WP_Error( 'evo_support_blocks_unread', __( 'The blocked visitors cannot be read right now. Try again in a moment.', 'evo-support' ), array( 'status' => 503 ) );
		}

		return new WP_REST_Response( array( 'blocked' => self::present( $block, get_current_user_id() ) ) );
	}

	public static function team_unblocks( WP_REST_Request $request ) {
		$block = self::of_visitor( Evo_Support_Visitors::find( (int) $request['id'] ) );
		$user  = get_current_user_id();

		if ( ! $block ) {
			return new WP_REST_Response( array( 'blocked' => null ) );
		}
		if ( self::is_unread( $block ) ) {
			return new WP_Error( 'evo_support_blocks_unread', __( 'The blocked visitors cannot be read right now. Try again in a moment.', 'evo-support' ), array( 'status' => 503 ) );
		}
		if ( ! self::may_unblock( $block, $user ) ) {
			return new WP_Error( 'evo_support_unblock', __( 'Only the member who blocked this visitor, or an administrator, can unblock them.', 'evo-support' ), array( 'status' => 403 ) );
		}

		self::unblock( $block, $user );

		return new WP_REST_Response( array( 'blocked' => null ) );
	}

	public static function rest_list( WP_REST_Request $request ): WP_REST_Response {
		$user = get_current_user_id();

		return new WP_REST_Response(
			array(
				'blocked' => array_map(
					static function ( $block ) use ( $user ) {
						return self::present( $block, $user );
					},
					self::list( (string) $request->get_param( 'search' ) )
				),
				'count'   => (int) get_option( self::COUNT, 0 ),
			)
		);
	}

	public static function rest_unblock( WP_REST_Request $request ) {
		$block = self::find( (int) $request['id'] );

		if ( ! $block ) {
			return new WP_Error( 'evo_support_no_block', __( 'This visitor is not blocked.', 'evo-support' ), array( 'status' => 404 ) );
		}

		self::unblock( $block, get_current_user_id() );

		return new WP_REST_Response( array( 'count' => (int) get_option( self::COUNT, 0 ) ) );
	}

	public static function rest_held( WP_REST_Request $request ) {
		$block = self::find( (int) $request['id'] );

		if ( ! $block ) {
			return new WP_Error( 'evo_support_no_block', __( 'This visitor is not blocked.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( array( 'held' => self::held( $block ) ) );
	}

	public static function admin_data( $data, $screen ): array {
		$data = (array) $data;

		if ( 'inbox' === $screen ) {
			$data['mayBlock'] = self::may_block( get_current_user_id() );
		}

		if ( 'settings' === $screen ) {
			$data['blockedCount'] = (int) get_option( self::COUNT, 0 );
		}

		return $data;
	}

	public static function clean( ?int $now = null ): void {
		global $wpdb;

		$now           = $now ?? time();
		$days          = max( 1, (int) Evo_Support_Settings::get( 'blockKeep' ) );
		$before        = Evo_Support_Time::mysql( $now - $days * DAY_IN_SECONDS );
		$blocks        = Evo_Support_Schema::table( 'blocks' );
		$messages      = Evo_Support_Schema::table( 'messages' );
		$conversations = Evo_Support_Schema::table( 'conversations' );
		$files         = Evo_Support_Schema::table( 'files' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT f.id FROM %i f INNER JOIN %i m ON m.id = f.message WHERE m.kind = 'held' AND m.created_at < %s", $files, $messages, $before ) ) ) as $file ) {
			Evo_Support_Files::delete( $file );
		}
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE kind = 'held' AND created_at < %s", $messages, $before ) );
		$empty = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT c.id FROM %i c LEFT JOIN %i m ON m.conversation = c.id WHERE c.status = 'held' AND m.id IS NULL", $conversations, $messages ) ) );
		if ( $empty ) {
			$wpdb->query( $wpdb->prepare( "DELETE c FROM %i c LEFT JOIN %i m ON m.conversation = c.id WHERE c.status = 'held' AND m.id IS NULL AND c.id IN (" . implode( ',', array_fill( 0, count( $empty ), '%d' ) ) . ')', array_merge( array( $conversations, $messages ), $empty ) ) );
			$kept = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $empty ), '%d' ) ) . ')', array_merge( array( $conversations ), $empty ) ) ) );
			foreach ( array_diff( $empty, $kept ) as $id ) {
				do_action( 'evo_support_conversation_erased', $id );
			}
		}
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET ip = '', ip_hash = '', ip_until = NULL WHERE ip_until IS NOT NULL AND ip_until <= %s", $blocks, Evo_Support_Time::mysql( $now ) ) );
		// phpcs:enable
	}

	public static function of_person( array $visitors, string $email ): array {
		global $wpdb;

		$ids   = empty( $visitors ) ? array( 0 ) : array_map( 'intval', $visitors );
		$email = strtolower( trim( $email ) );
		$table  = Evo_Support_Schema::table( 'blocks' );
		$hashes = Evo_Support_Stored::lookups( 'email', $email );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( empty( $hashes ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ") OR ( email <> '' AND email = %s ) ORDER BY id ASC", array_merge( array( $table ), $ids, array( $email ) ) ), ARRAY_A );
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE visitor IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ") OR ( email <> '' AND ( email = %s OR email_hash IN (" . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ') ) ) ORDER BY id ASC', array_merge( array( $table ), $ids, array( $email ), $hashes ) ), ARRAY_A );
		}
		// phpcs:enable

		return array_map( array( __CLASS__, 'typed' ), (array) $rows );
	}

	public static function erase_person( array $visitors, string $email ): bool {
		global $wpdb;

		$rows = self::of_person( $visitors, $email );
		foreach ( $rows as $row ) {
			$wpdb->delete( Evo_Support_Schema::table( 'blocks' ), array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		if ( empty( $rows ) ) {
			return false;
		}

		self::recount();

		return true;
	}

	public static function uninstall(): void {
		delete_option( self::COUNT );
	}

	private static function typed( array $row ): array {
		foreach ( array( 'id', 'visitor', 'visitor_id', 'user_id', 'blocked_by' ) as $key ) {
			$row[ $key ] = (int) $row[ $key ];
		}

		foreach ( Evo_Support_Stored::BLOCK_FIELDS as $field ) {
			$row[ $field ] = (string) Evo_Support_Stored::read( $row[ $field ] ?? '', self::context( $row['visitor'], $field ) );
		}
		unset( $row['email_hash'], $row['ip_hash'] );

		return $row;
	}

	public static function context( int $visitor, string $field ): string {
		return Evo_Support_Stored::context( 'block:' . $visitor . ':' . $field );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Blocks', 'init' ) );
