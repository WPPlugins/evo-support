<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Conversations {

	const VIEWS = array( 'open', 'mine', 'approve', 'unassigned', 'closed', 'tickets' );

	const INBOX_VIEWS = array( 'open', 'mine', 'approve', 'unassigned', 'waiting', 'closed', 'ai', 'live', 'assigned', 'everything', 'unanswered', 'starred', 'drafts', 'deleted', 'spam' );

	const FOLDERS = array( 'unanswered', 'live', 'starred', 'drafts', 'unassigned', 'mine', 'assigned', 'waiting', 'closed', 'deleted', 'approve', 'ai' );

	const DELETED = 'deleted';

	const SPAM = 'spam';

	const STARS = 'evo_support_starred';

	const MOST_STARS = 1000;

	const ANSWERED_IN = array( 'unassigned', 'mine', 'assigned' );

	const SORTS = array( 'latest', 'wait', 'due', 'priority', 'answer' );

	const LIVE_VIEWS = array( 'open' );

	const PAGE = 30;

	public static function find( int $id ): ?array {
		global $wpdb;

		if ( $id <= 0 ) {
			return null;
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::typed( $row ) : null;
	}

	public static function find_by_secret( int $id, string $secret ): ?array {
		$row = self::find( $id );

		if ( ! $row || 32 !== strlen( (string) $row['secret'] ) || 32 !== strlen( $secret ) ) {
			return null;
		}

		return hash_equals( (string) $row['secret'], $secret ) ? $row : null;
	}

	public static function started_by( int $visitor, string $client_id ): ?array {
		global $wpdb;

		$client_id = Evo_Support_Messages::page_id( $client_id );
		if ( '' === $client_id ) {
			return null;
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE visitor = %d AND client_id = %s", $table, $visitor, $client_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::typed( $row ) : null;
	}

	public static function create( int $visitor, array $args = array() ): int {
		$now       = Evo_Support_Time::now();
		$held      = ! empty( $args['held'] );
		$website   = self::website_for( $visitor, $args );
		$route     = Evo_Support_Departments::route( $args, '' === $website ? Evo_Support_Websites::THIS_SITE : $website );
		$client_id = Evo_Support_Messages::page_id( (string) ( $args['client_id'] ?? '' ) );
		$id = Evo_Support_Schema::insert_once(
			Evo_Support_Schema::table( 'conversations' ),
			array_merge(
				array(
					'visitor'     => $visitor,
					'status'      => $held ? 'held' : 'open',
					'assigned'    => isset( $args['assigned'] ) ? absint( $args['assigned'] ) : 0,
					'waiting'     => 'team',
					'channel'     => 'chat',
					'subject'     => Evo_Support_Stored::wanted() ? '' : mb_substr( sanitize_text_field( (string) ( $args['subject'] ?? '' ) ), 0, 255 ),
					'secret'      => wp_generate_password( 32, false, false ),
					'page_url'    => mb_substr( esc_url_raw( (string) ( $args['page_url'] ?? '' ) ), 0, 500 ),
					'page_title'  => mb_substr( sanitize_text_field( (string) ( $args['page_title'] ?? '' ) ), 0, 255 ),
					'department'  => (int) $route['department'],
					'website'     => $website,
					'rating_text' => '',
					'created_at'  => $now,
					'updated_at'  => $now,
				),
				isset( $args['ticket'] ) && is_array( $args['ticket'] ) ? $args['ticket'] : array()
			) + array_filter( array( 'client_id' => $client_id ), 'strlen' )
		);

		$subject = mb_substr( sanitize_text_field( (string) ( $args['subject'] ?? '' ) ), 0, 255 );
		if ( $id > 0 && '' !== $subject && Evo_Support_Stored::wanted() ) {
			self::update(
				$id,
				array(
					'subject'    => $subject,
					'updated_at' => $now,
				)
			);
		}

		$many = ! Evo_Support_Departments::one();
		if ( $id > 0 && ( $many || '' !== $website ) ) {
			Evo_Support_Messages::event(
				$id,
				'started',
				array_filter(
					array(
						'department' => (int) $route['department'],
						'name'       => $many ? Evo_Support_Departments::label( (int) $route['department'] )['name'] : '',
						'how'        => (string) $route['how'],
						'page'       => mb_substr( sanitize_text_field( (string) ( $args['page_title'] ?? '' ) ), 0, 120 ),
						'website'    => '' !== $website ? Evo_Support_Websites::name_of( $website ) : '',
					),
					static function ( $value ) {
						return '' !== $value;
					}
				)
			);
		}

		if ( $id > 0 && ! $held ) {
			self::started( $id, $visitor );
		}

		return $id;
	}

	private static function website_for( int $visitor, array $args ): string {
		$asked = isset( $args['website'] ) ? (string) $args['website'] : '';
		if ( '' === $asked ) {
			$row   = Evo_Support_Visitors::find( $visitor );
			$asked = $row ? (string) ( $row['website'] ?? '' ) : '';
		}

		return Evo_Support_Websites::THIS_SITE === $asked || null === Evo_Support_Websites::get( $asked ) ? '' : $asked;
	}

	public static function website_of( array $row ): string {
		$website = (string) ( $row['website'] ?? '' );

		return '' === $website ? Evo_Support_Websites::THIS_SITE : $website;
	}

	private static function started( int $id, int $visitor ): void {
		$row = self::find( $id );
		Evo_Support_Events::add(
			'team',
			'conversation',
			array(
				'id'         => $id,
				'what'       => 'new',
				'assistant'  => $row && Evo_Support_Assistant::answers( $row ),
				'ticket'     => Evo_Support_Tickets::is_ticket( $row ),
				'department' => $row ? (int) $row['department'] : 0,
				'told'       => $row ? Evo_Support_Departments::told( (int) $row['department'] ) : null,
				'website'    => $row ? self::website_of( $row ) : Evo_Support_Websites::THIS_SITE,
			)
		);

		do_action( 'evo_support_conversation_started', $id, $visitor );
	}

	public static function release( array $row ): array {
		self::update(
			(int) $row['id'],
			array(
				'status'  => 'open',
				'waiting' => 'team',
			)
		);
		self::started( (int) $row['id'], (int) $row['visitor'] );

		return (array) self::find( (int) $row['id'] );
	}

	public static function update( int $id, array $fields ): void {
		global $wpdb;

		$fields['updated_at'] = $fields['updated_at'] ?? Evo_Support_Time::now();
		$wpdb->update( Evo_Support_Schema::table( 'conversations' ), self::stored( $id, $fields ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private static function change( int $id, array $fields, array $was ): bool {
		global $wpdb;

		$fields['updated_at'] = Evo_Support_Time::now();

		return (bool) $wpdb->update( Evo_Support_Schema::table( 'conversations' ), self::stored( $id, $fields ), array( 'id' => $id ) + $was ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function assign( int $id, int $user, int $by ): void {
		$row = self::find( $id );
		if ( ! $row || $row['assigned'] === $user ) {
			return;
		}

		$from  = self::state( $row, $row['last_message'] > 0 ? Evo_Support_Messages::find( (int) $row['last_message'] ) : null );
		$given = self::change(
			$id,
			array(
				'assigned' => $user,
				'asked_at' => null,
				'waiting'  => $user > 0 && 'team' === $row['waiting'] && ! Evo_Support_Tickets::is_ticket( $row ) ? 'nobody' : $row['waiting'],
			),
			array( 'assigned' => $row['assigned'] )
		);
		if ( ! $given ) {
			return;
		}

		if ( $user > 0 ) {
			Evo_Support_Messages::event(
				$id,
				$user === $by ? 'taken' : 'assigned',
				array(
					'user' => $user,
					'by'   => $by,
					'from' => 'ai' === $from ? 'assistant' : '',
				)
			);
		} else {
			Evo_Support_Messages::event( $id, 'unassigned', array( 'by' => $by ) );
		}

		self::announce( $id, 'assigned' );

		if ( $user > 0 && $user !== $by && Evo_Support_Tickets::is_ticket( $row ) ) {
			Evo_Support_Ticket_Mail::given( $id, $user );
		}
	}

	public static function move( int $id, int $to, array $by = array() ): bool {
		$row    = self::find( $id );
		$target = Evo_Support_Departments::get( $to );
		$from   = $row ? (int) $row['department'] : 0;
		if ( ! $row || ! $target || $from === $to ) {
			return false;
		}

		$bot    = isset( $by['assistant'] ) && is_array( $by['assistant'] ) ? $by['assistant'] : null;
		$member = (int) ( $by['by'] ?? 0 );
		$fields = array(
			'department' => $to,
			'assistant'  => (int) $target['assistant'],
			'assigned'   => 0,
			'asked_at'   => null,
			'waiting'    => Evo_Support_Tickets::is_ticket( $row ) ? (string) $row['waiting'] : 'team',
		);
		$fields += Evo_Support_Tickets::moved( $row, $to );
		if ( $bot ) {
			$fields['moves'] = (int) $row['moves'] + 1;
		}
		self::update( $id, $fields );

		Evo_Support_Messages::event(
			$id,
			'moved',
			array(
				'from'     => $from,
				'fromName' => Evo_Support_Departments::label( $from )['name'],
				'to'       => $to,
				'toName'   => (string) $target['name'],
				'color'    => (string) $target['color'],
				'who'      => $bot ? 'assistant' : ( $member > 0 ? 'member' : 'site' ),
				'by'       => $member,
				'byName'   => $bot ? (string) $bot['name'] : ( $member > 0 ? Evo_Support_Team::first_name( $member ) : '' ),
				'reason'   => (string) ( $by['reason'] ?? '' ),
				'told'     => Evo_Support_Departments::names( $to ),
			)
		);

		$note = trim( (string) ( $by['note'] ?? '' ) );
		if ( '' !== $note ) {
			Evo_Support_Messages::add(
				$id,
				array(
					'author_type' => 'team',
					'author'      => $member,
					'kind'        => 'note',
					'text'        => $note,
				)
			);
		}

		Evo_Support_Events::add(
			'team',
			'conversation',
			array(
				'id'         => $id,
				'what'       => 'moved',
				'from'       => $from,
				'department' => $to,
				'assistant'  => (int) $target['assistant'] > 0,
				'told'       => Evo_Support_Departments::told( $to ),
			)
		);
		Evo_Support_Events::add(
			Evo_Support_Events::room( $id ),
			'conversation',
			array(
				'what'       => 'moved',
				'department' => $to,
			)
		);

		do_action( 'evo_support_conversation_moved', $id, $to, $from );

		return true;
	}

	public static function close( int $id, int $by, array $how = array() ): void {
		$row = self::find( $id );
		if ( ! $row || 'closed' === $row['status'] || self::SPAM === $row['status'] ) {
			return;
		}

		$ticket = Evo_Support_Tickets::is_ticket( $row );
		$now    = Evo_Support_Time::now();
		$fields = array(
			'status'    => 'closed',
			'closed_at' => $now,
			'closed_by'     => $by,
			'waiting'       => 'nobody',
			'waiting_since' => null,
		);
		if ( $ticket ) {
			$fields += array(
				'due_at'        => null,
				'snoozed_until' => null,
				'overdue_at'    => null,
			);
		}
		if ( ! self::change( $id, $fields, array( 'status' => 'open' ) ) ) {
			return;
		}

		$silent = $ticket && ! empty( $how['silent'] );
		$asked  = ! $silent && ( $by > 0 || ! empty( $how['visitor'] ) || ! empty( $how['waited'] ) ) && '' === $row['rating'] && (bool) Evo_Support_Settings::get( 'rating' );
		Evo_Support_Messages::event(
			$id,
			$ticket ? 'solved' : 'closed',
			array(
				'by'    => $by,
				'asked' => $asked,
			) + ( $ticket ? array(
				'number'  => (int) $row['number'],
				'visitor' => ! empty( $how['visitor'] ),
				'waited'  => ! empty( $how['waited'] ),
				'quiet'   => ! empty( $how['quiet'] ),
				'emailed' => ! $silent && Evo_Support_Tickets::last_email_goes( $row ),
			) + ( $silent ? array( 'silent' => true ) : array() ) : array() ) + ( $ticket && ! empty( $how['helped'] ) ? array( 'helped' => true ) : array() )
				+ ( ! empty( $how['left'] ) ? array( 'reason' => 'left' ) : array() )
		);
		self::announce( $id, 'closed' );

		do_action( 'evo_support_conversation_closed', $id, $by );
	}

	public static function reopen( int $id, int $by, bool $to_team = false ): void {
		$row = self::find( $id );
		if ( ! $row || 'open' === $row['status'] || self::SPAM === $row['status'] ) {
			return;
		}

		$ticket = Evo_Support_Tickets::is_ticket( $row );
		$fields = array(
			'status'    => 'open',
			'closed_at' => null,
			'closed_by' => 0,
			'waiting'   => $by > 0 && ! $ticket ? 'visitor' : 'team',
		);
		if ( $to_team ) {
			$fields['assigned'] = 0;
		}
		if ( $ticket ) {
			$fields = Evo_Support_Tickets::reopened( $row, $fields );
		}
		if ( null === Evo_Support_Departments::get( (int) $row['department'] ) ) {
			$fields['department'] = Evo_Support_Offers::start();
		}

		if ( ! self::change( $id, $fields, array( 'status' => 'closed' ) ) ) {
			return;
		}

		Evo_Support_Messages::event( $id, 'reopened', array( 'by' => $by ) + ( $ticket ? array( 'number' => (int) $row['number'] ) : array() ) );
		self::announce( $id, 'reopened' );
	}

	const UNREACHABLE_AFTER = 1800;

	public static function close_unreachable( int $now ): void {
		global $wpdb;

		$table    = Evo_Support_Schema::table( 'conversations' );
		$visitors = Evo_Support_Schema::table( 'visitors' );
		$before   = Evo_Support_Time::mysql( $now - self::UNREACHABLE_AFTER );
		$closed   = 0;
		$after    = 0;

		for ( $page = 0; $page < 20 && $closed < 50; $page++ ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT c.id FROM %i c JOIN %i v ON v.id = c.visitor WHERE c.kind = 'chat' AND c.status = 'open' AND c.waiting = 'visitor' AND c.updated_at <= %s AND v.here_at = '0000-00-00 00:00:00' AND v.last_seen <= %s AND c.id > %d ORDER BY c.id ASC LIMIT %d", $table, $visitors, $before, $before, $after, 200 ) ) );
			if ( empty( $ids ) ) {
				break;
			}
			$after = (int) end( $ids );
			$kept  = self::unreachable_kept( $ids, $before );

			foreach ( array_diff( $ids, $kept ) as $id ) {
				if ( $closed >= 50 ) {
					break 2;
				}
				self::close( (int) $id, 0, array( 'left' => true ) );
				++$closed;
			}
			if ( count( $ids ) < 200 ) {
				break;
			}
		}
	}

	private static function unreachable_kept( array $ids, string $before ): array {
		global $wpdb;

		$table    = Evo_Support_Schema::table( 'conversations' );
		$visitors = Evo_Support_Schema::table( 'visitors' );
		$store    = Evo_Support_Visitors::email_store_table();
		$sdk      = Evo_Support_Browsing::sdk();
		$kept     = array();

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( Evo_Support_Settings::get( 'emailVisitors' ) && '' === $store ) {
			$kept = (array) $wpdb->get_col( $wpdb->prepare( "SELECT c.id FROM %i c JOIN %i v ON v.id = c.visitor WHERE c.id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ") AND v.email <> '' AND v.email_state <> %s", array_merge( array( $table, $visitors ), $ids, array( 'bounced' ) ) ) );
		} elseif ( Evo_Support_Settings::get( 'emailVisitors' ) ) {
			$kept = (array) $wpdb->get_col( $wpdb->prepare( "SELECT c.id FROM %i c JOIN %i v ON v.id = c.visitor WHERE c.id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ") AND ( ( v.email <> '' AND v.email_state <> %s ) OR ( v.visitor_id < 0 AND v.user_id = 0 AND EXISTS ( SELECT 1 FROM %i e WHERE e.number = -v.visitor_id AND e.email <> '' AND e.bounced_at IS NULL ) ) )", array_merge( array( $table, $visitors ), $ids, array( 'bounced', $store ) ) ) );
		}

		if ( $sdk->exists() && (int) get_option( WordPlus_SDK_Browsing::SCHEMA_OPTION, 0 ) >= 3 ) {
			$kept = array_merge( $kept, (array) $wpdb->get_col( $wpdb->prepare( 'SELECT c.id FROM %i c JOIN %i v ON v.id = c.visitor WHERE c.id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') AND EXISTS ( SELECT 1 FROM %i w WHERE w.person = IF( v.user_id > 0, v.user_id, v.visitor_id ) AND w.person <> 0 AND GREATEST( w.last_seen, w.ended_at ) > %s )', array_merge( array( $table, $visitors ), $ids, array( $sdk->table(), $before ) ) ) ) );
		} elseif ( $sdk->exists() ) {
			$kept = array_merge( $kept, (array) $wpdb->get_col( $wpdb->prepare( 'SELECT c.id FROM %i c JOIN %i v ON v.id = c.visitor WHERE c.id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') AND EXISTS ( SELECT 1 FROM %i w WHERE w.person = IF( v.user_id > 0, v.user_id, v.visitor_id ) AND w.person <> 0 AND w.last_seen > %s )', array_merge( array( $table, $visitors ), $ids, array( $sdk->table(), $before ) ) ) ) );
		}
		// phpcs:enable

		return array_values( array_unique( array_map( 'intval', $kept ) ) );
	}

	public static function after_close( array $row, ?int $now = null ): string {
		if ( 'closed' !== $row['status'] ) {
			return 'open';
		}

		if ( 'new' === Evo_Support_Settings::get( 'reopen' ) ) {
			return 'new';
		}

		$days = (string) Evo_Support_Settings::get( 'reopenDays' );
		if ( 'always' === $days ) {
			return 'same';
		}

		$closed = (int) ( Evo_Support_Time::ms( $row['closed_at'] ) / 1000 );

		return ( $now ?? time() ) - $closed <= (int) $days * DAY_IN_SECONDS ? 'same' : 'new';
	}

	public static function rate( int $id, string $rating, string $text = '' ): bool {
		$row = self::find( $id );

		if ( ! $row || 'closed' !== $row['status'] || ! in_array( $rating, array( 'good', 'bad' ), true ) ) {
			return false;
		}
		if ( '' !== $row['rating'] && ( '' !== $row['rating_text'] || '' === $text || $row['rating'] !== $rating ) ) {
			return false;
		}

		$text = mb_substr( sanitize_textarea_field( $text ), 0, 1000 );
		self::update(
			$id,
			array(
				'rating'      => $rating,
				'rating_text' => $text,
				'updated_at'  => $row['updated_at'],
			)
		);

		$line = '' !== $row['rating'] ? Evo_Support_Messages::last_event( $id, 'rated' ) : null;
		if ( $line ) {
			Evo_Support_Messages::set_meta( (int) $line['id'], array( 'text' => $text ) );
		} else {
			Evo_Support_Messages::event(
				$id,
				'rated',
				array(
					'rating' => $rating,
					'text'   => $text,
				)
			);
		}
		Evo_Support_Events::add( Evo_Support_Events::room( $id ), 'rated', array( 'rating' => $rating, 'text' => $text ) );
		self::announce( $id, 'rated' );

		return true;
	}

	public static function came_back( array $row, array $visitor, string $client_id = '' ): void {
		if ( 'email' !== ( $row['channel'] ?? '' ) ) {
			return;
		}

		$visit = class_exists( 'Evo_Support_Browsing' ) ? Evo_Support_Browsing::latest( (int) $visitor['id'] ) : null;

		Evo_Support_Messages::event( (int) $row['id'], 'returned', array( 'page' => $visit && Evo_Support_Browsing::is_now( $visit ) ? (string) $visit['title'] : '' ), Evo_Support_Messages::line_id( $client_id, 'returned' ) );
		self::update(
			(int) $row['id'],
			array(
				'channel'    => 'chat',
				'updated_at' => $row['updated_at'],
			)
		);
	}

	public static function for_visitor( int $visitor, int $limit = 20 ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE visitor = %d ORDER BY updated_at DESC, id DESC LIMIT %d", $table, $visitor, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_map( array( __CLASS__, 'typed' ), (array) $rows );
	}

	public static function same_email( array $visitor ): array {
		global $wpdb;

		$email = (string) ( $visitor['email'] ?? '' );
		if ( '' === $email ) {
			return array();
		}

		$conversations = Evo_Support_Schema::table( 'conversations' );
		$visitors      = Evo_Support_Schema::table( 'visitors' );
		$hashes = Evo_Support_Stored::hashes( 'email', $email );
		$guests = array_merge( array( 0 ), Evo_Support_Visitors::email_search_rows( $email ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT c.id, c.website FROM %i c INNER JOIN %i v ON v.id = c.visitor WHERE ( v.email = %s'
				. ' OR v.email_hash IN (' . implode( ',', array_fill( 0, count( $hashes ), '%s' ) ) . ')'
				. ' OR v.id IN (' . implode( ',', array_fill( 0, count( $guests ), '%d' ) ) . ')'
				. " ) AND v.id <> %d AND c.status IN ('open','closed') ORDER BY c.updated_at DESC, c.id DESC LIMIT 100",
				array_merge( array( $conversations, $visitors, strtolower( trim( $email ) ) ), $hashes, $guests, array( (int) $visitor['id'] ) )
			),
			ARRAY_A
		);

		$groups = array();
		foreach ( (array) $rows as $row ) {
			$website = self::website_of( $row );
			if ( ! isset( $groups[ $website ] ) ) {
				$groups[ $website ] = array(
					'website' => $website,
					'name'    => Evo_Support_Websites::name_of( $website ),
					'count'   => 0,
					'latest'  => (int) $row['id'],
				);
			}
			++$groups[ $website ]['count'];
		}

		return array_values( $groups );
	}

	public static function open_for_visitor( int $visitor ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE visitor = %d AND status = 'open' ORDER BY id DESC LIMIT 50", $table, $visitor ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_map( array( __CLASS__, 'typed' ), (array) $rows );
	}

	public static function list( array $query ): array {
		$all   = 'all' === ( $query['inbox'] ?? '' );
		$view  = (string) ( $query['view'] ?? 'open' );
		$view  = in_array( $view, $all ? self::INBOX_VIEWS : self::VIEWS, true ) ? $view : 'open';
		$limit = max( 1, min( 100, (int) ( $query['limit'] ?? self::PAGE ) ) );
		$sort  = (string) ( $query['sort'] ?? '' );
		$kind  = $all && in_array( (string) ( $query['kind'] ?? '' ), array( 'chat', 'ticket' ), true ) ? (string) $query['kind'] : '';

		if ( $all ) {
			$mode  = 'inbox';
			$order = self::inbox_order_name( $sort, $view );
			$paged = true;
		} elseif ( 'tickets' === $view ) {
			$mode  = 'tickets';
			$state = in_array( (string) ( $query['state'] ?? '' ), Evo_Support_Tickets::FILTERS, true ) ? (string) $query['state'] : 'open';
			$order = Evo_Support_Tickets::order_name( in_array( $sort, Evo_Support_Tickets::SORTS, true ) ? $sort : 'due', $state );
			$paged = true;
		} else {
			$mode  = 'chats';
			$wait  = 'closed' !== $view && 'wait' === $sort;
			$order = $wait ? 'chat_wait' : 'updated';
			$paged = $wait;
		}

		$rows = self::rows(
			array(
				'mode'       => $mode,
				'view'       => $view,
				'state'      => $state ?? 'open',
				'kind'       => $kind,
				'order'      => $order,
				'user'       => (int) ( $query['user'] ?? 0 ),
				'admin'      => ! empty( $query['admin'] ),
				'department' => $query['department'] ?? '',
				'assistant'  => (string) ( $query['assistant'] ?? '' ),
				'website'    => (string) ( $query['website'] ?? '' ),
				'tag'        => (string) ( $query['tag'] ?? '' ),
				'search'     => trim( (string) ( $query['search'] ?? '' ) ),
				'before'     => (string) ( $query['before'] ?? '' ),
				'limit'      => $limit + 1,
				'offset'     => $paged ? max( 0, (int) ( $query['offset'] ?? 0 ) ) : 0,
			)
		);

		return array(
			'rows' => array_slice( $rows, 0, $limit ),
			'more' => count( $rows ) > $limit,
		);
	}

	const ORDERS = array(
		'updated'      => array( 15, 17 ),
		'live_updated' => array( 1, 15, 17 ),
		'answer'       => array( 1, 2, 15, 17 ),
		'wait'         => array( 1, 5, 6, 15, 17 ),
		'due'          => array( 1, 5, 8, 11, 16 ),
		'priority'     => array( 1, 3, 5, 8, 16 ),
		'chat_wait'    => array( 5, 6, 15, 17 ),
		'ticket_new'   => array( 13, 17 ),
		't_priority'   => array( 3, 9, 10, 16 ),
		't_due'        => array( 9, 10, 11, 12, 16 ),
		't_oldest'     => array( 12, 16 ),
		't_closed'     => array( 14, 17 ),
		't_wait'       => array( 4, 5, 7, 16 ),
	);

	public static function inbox_order_name( string $sort, string $view ): string {
		if ( in_array( $view, array( 'closed', 'everything', 'starred', 'drafts', 'deleted', 'spam' ), true ) ) {
			return 'updated';
		}
		if ( 'ai' === $view ) {
			return 'ticket_new';
		}

		return in_array( $sort, array( 'answer', 'wait', 'due', 'priority' ), true ) ? $sort : 'live_updated';
	}

	private static function answered_by( int $assistant ): array {
		global $wpdb;

		$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT conversation FROM %i WHERE assistant = %d AND kind = 'answer' AND conversation > 0", Evo_Support_AI_Usage::table(), $assistant ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return empty( $ids ) ? array( -1 ) : $ids;
	}

	private static function rows( array $q ): array {
		global $wpdb;

		$user     = (int) ( $q['user'] ?? 0 );
		$view     = (string) ( $q['view'] ?? 'open' );
		$state    = (string) ( $q['state'] ?? 'open' );
		$mode     = (string) ( $q['mode'] ?? 'inbox' );
		$messages = Evo_Support_Schema::table( 'messages' );
		$inbox    = 'inbox' === $mode;
		$tickets  = 'tickets' === $mode;
		$chats    = 'chats' === $mode;
		$is       = static function ( bool $on ): int {
			return $on ? 1 : 0;
		};
		$silent = gmdate( 'Y-m-d H:i:s', time() - Evo_Support_Visitors::ONLINE_FOR );
		$kind   = (string) ( $q['kind'] ?? '' );

		$shown = self::departments_of( $q['department'] ?? '', $user );
		$all   = null === $shown ? 1 : 0;
		$shown = null === $shown ? array( -1 ) : array_map( 'intval', $shown );
		$admin     = ! empty( $q['admin'] );
		$elsewhere = array_merge( array( -1 ), $admin ? array() : array_map( 'intval', Evo_Support_Tool_Calls::elsewhere( $user ) ) );
		$assistant = (string) ( $q['assistant'] ?? '' );
		$one       = ctype_digit( $assistant ) && (int) $assistant > 0 ? (int) $assistant : 0;
		$answered  = $one > 0 ? self::answered_by( $one ) : array( -1 );
		$website = sanitize_key( (string) ( $q['website'] ?? '' ) );
		$sites   = '' === $website || 'all' === $website ? 1 : 0;
		$site    = Evo_Support_Websites::THIS_SITE === $website || $sites ? '' : $website;
		$tag = Evo_Support_Tags::clean( array( (string) ( $q['tag'] ?? '' ) ) )[0] ?? '';
		$before = preg_match( '/^(\d+):(\d+)$/', (string) ( $q['before'] ?? '' ), $m ) ? array( Evo_Support_Time::mysql( (int) floor( (int) $m[1] / 1000 ) ), (int) $m[2] ) : null;
		$search = (string) ( $q['search'] ?? '' );
		$found  = self::search_values( $search );
		$starred = 'starred' === $view && $inbox ? array_merge( array( -1 ), self::stars( $user ) ) : array( -1 );
		$places = self::ORDERS[ (string) ( $q['order'] ?? 'updated' ) ] ?? self::ORDERS['updated'];
		$place  = static function ( int $n ) use ( $places ): int {
			return in_array( $n, $places, true ) ? 1 : 0;
		};
		Evo_Support_Schema::ai_column();

		$args = array(
			Evo_Support_Schema::table( 'conversations' ),
			Evo_Support_Schema::table( 'visitors' ),
			$is( $inbox ),
			$is( $inbox && 'mine' === $view ),
			$user,
			$silent,
			$is( $inbox && 'unassigned' === $view ),
			$is( $inbox && 'assigned' === $view ),
			$user,
			$is( $inbox && 'unanswered' === $view ),
			$messages,
			$is( $inbox && 'live' === $view ),
			$silent,
			$is( $inbox && 'everything' === $view ),
			$is( $inbox && 'waiting' === $view ),
			$silent,
			$is( $inbox && 'closed' === $view ),
			$is( $inbox && 'approve' === $view ),
			$is( $inbox && 'ai' === $view ),
			$is( $inbox && 'open' === $view ),
			$silent,
			$is( $inbox && 'ticket' !== $kind && in_array( $view, self::LIVE_VIEWS, true ) ),
			$silent,
			$is( $inbox && 'starred' === $view ),
			...$starred,
			$is( $inbox && 'drafts' === $view ),
			Evo_Support_Drafts::table(),
			$user,
			Evo_Support_Agent_Drafts::table(),
			$user,
			$is( $inbox && ( ( 'deleted' === $view && Evo_Support_Privacy::may_delete( $user ) ) || 'spam' === $view ) ),
			'spam' === $view ? self::SPAM : self::DELETED,
			$kind,
			$kind,
			$is( $tickets ),
			$is( $tickets && 'mine' === $state ),
			$user,
			$is( $tickets && 'waiting' === $state ),
			$is( $tickets && 'solved' === $state ),
			$is( $tickets && 'ai' === $state ),
			$is( $tickets && 'open' === $state ),
			$is( $chats ),
			'closed' === $view ? 'closed' : 'open',
			$is( 'mine' === $view ),
			$user,
			$is( 'unassigned' === $view ),
			$is( 'any' === $mode ),
		);
		$args = array_merge( $args, array( $all ), $shown, array( $is( 'approve' === $view && 'any' !== $mode ), Evo_Support_Schema::table( 'tool_calls' ), $is( $admin ) ), $elsewhere );
		$args = array_merge( $args, array( $is( 'any' === $assistant ), $is( $one > 0 ) ), $answered, array( $sites, $site, $is( '' !== $tag ), '%,' . $wpdb->esc_like( $tag ) . ',%' ) );
		$args = array_merge( $args, array( $is( '' !== $search ), $found['number'], $found['like'], $found['unnamed'][0], $found['unnamed'][1], $found['like'], $found['like'], $found['like'], $messages, $found['like'] ), $found['guests'], array( $is( '' !== $found['hash'] ), $found['hash'] ), $found['found'], $found['people'], $found['addresses'] );
		array_push( $args, $is( null !== $before ), $before[0] ?? '0000-00-00 00:00:00', $before[0] ?? '0000-00-00 00:00:00', $before[1] ?? 0, $is( ! empty( $q['id'] ) ), (int) ( $q['id'] ?? 0 ) );
		array_push( $args, $place( 1 ), $silent, Evo_Support_Schema::table( 'visitors' ), $place( 2 ), $messages, $place( 3 ), $place( 4 ), $place( 5 ), $place( 6 ), $place( 7 ), $place( 8 ), Evo_Support_Tickets::normal_seconds() );
		for ( $n = 9; $n <= 17; $n++ ) {
			$args[] = $place( $n );
		}
		array_push( $args, max( 1, (int) ( $q['limit'] ?? 1 ) ), max( 0, (int) ( $q['offset'] ?? 0 ) ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT c.* FROM %i c LEFT JOIN %i v ON v.id = c.visitor WHERE ('
				. " ( %d = 1 AND ( ( %d = 1 AND c.status = 'open' AND ( c.assigned = %d OR ( c.assigned = 0 AND ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) ) ) )"
				. " OR ( %d = 1 AND c.status = 'open' AND c.assigned = 0 AND c.snoozed_until IS NULL )"
				. " OR ( %d = 1 AND c.status = 'open' AND c.assigned > 0 AND c.assigned <> %d )"
				. " OR ( %d = 1 AND ( c.status = 'open' AND ( ( c.kind = 'ticket' AND c.waiting <> 'visitor' AND c.snoozed_until IS NULL ) OR ( c.kind = 'chat' AND ( ( c.assigned = 0 AND ( c.asked_at IS NOT NULL OR NOT ( ( SELECT lm.author_type FROM %i lm WHERE lm.id = c.last_message ) <=> 'bot' AND c.waiting <> 'team' ) ) ) OR ( c.assigned > 0 AND c.waiting = 'team' ) ) ) ) ) )"
				. " OR ( %d = 1 AND ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) )"
				. " OR ( %d = 1 AND c.status IN ('open','closed') )"
				. " OR ( %d = 1 AND c.status = 'open' AND ( c.snoozed_until IS NOT NULL OR ( c.waiting = 'visitor' AND NOT ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) ) ) )"
				. " OR ( %d = 1 AND c.status = 'closed' )"
				. " OR ( %d = 1 AND c.status = 'open' )"
				. " OR ( %d = 1 AND c.kind = 'ticket' AND c.status IN ('open','closed') AND c.ai_answered = 1 )"
				. " OR ( %d = 1 AND c.status = 'open' AND NOT ( c.snoozed_until IS NOT NULL OR ( c.waiting = 'visitor' AND NOT ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) ) ) )"
				. " OR ( %d = 1 AND ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) )"
				. " OR ( %d = 1 AND c.status IN ('open','closed') AND c.id IN (" . implode( ',', array_fill( 0, count( $starred ), '%d' ) ) . ') )'
				. " OR ( %d = 1 AND c.status = 'open' AND ( c.id IN ( SELECT d.conversation FROM %i d WHERE d.user_id = %d ) OR c.id IN ( SELECT a.conversation FROM %i a WHERE a.user_id = %d ) ) )"
				. ' OR ( %d = 1 AND c.status = %s ) )'
				. " AND ( %s = '' OR c.kind = %s ) )"
				. " OR ( %d = 1 AND c.kind = 'ticket' AND ( ( %d = 1 AND c.status = 'open' AND c.assigned = %d )"
				. " OR ( %d = 1 AND c.status = 'open' AND ( c.waiting = 'visitor' OR c.snoozed_until IS NOT NULL ) )"
				. " OR ( %d = 1 AND c.status = 'closed' )"
				. " OR ( %d = 1 AND c.status IN ('open','closed') AND c.ai_answered = 1 )"
				. " OR ( %d = 1 AND c.status = 'open' AND c.waiting <> 'visitor' AND c.snoozed_until IS NULL ) ) )"
				. " OR ( %d = 1 AND c.kind = 'chat' AND c.status = %s AND ( %d = 0 OR c.assigned = %d ) AND ( %d = 0 OR c.assigned = 0 ) )"
				. ' OR %d = 1 )'
				. ' AND ( %d = 1 OR c.department IN (' . implode( ',', array_fill( 0, count( $shown ), '%d' ) ) . ') )'
				. " AND ( %d = 0 OR ( EXISTS ( SELECT 1 FROM %i t WHERE t.conversation_id = c.id AND t.status = 'waiting' AND ( %d = 1 OR LOCATE( '\"who\":\"admins\"', t.meta ) = 0 ) ) AND c.department NOT IN (" . implode( ',', array_fill( 0, count( $elsewhere ), '%d' ) ) . ') ) )'
				. ' AND ( %d = 0 OR c.bot_answers > 0 )'
				. ' AND ( %d = 0 OR c.id IN (' . implode( ',', array_fill( 0, count( $answered ), '%d' ) ) . ') )'
				. ' AND ( %d = 1 OR c.website = %s )'
				. ' AND ( %d = 0 OR c.tags LIKE %s )'
				. " AND ( %d = 0 OR ( c.number = %d OR v.name LIKE %s OR ( v.name = '' AND CONCAT( %s, v.id, %s ) LIKE %s ) OR v.email LIKE %s OR c.subject LIKE %s"
				. " OR EXISTS ( SELECT 1 FROM %i m WHERE m.conversation = c.id AND m.kind NOT IN ('event','held') AND m.text LIKE %s )"
				. ' OR v.id IN (' . implode( ',', array_fill( 0, count( $found['guests'] ), '%d' ) ) . ')'
				. ' OR ( %d = 1 AND v.email_hash = %s )'
				. ' OR c.id IN (' . implode( ',', array_fill( 0, count( $found['found'] ), '%d' ) ) . ')'
				. ' OR c.visitor IN (' . implode( ',', array_fill( 0, count( $found['people'] ), '%d' ) ) . ')'
				. ' OR c.mail_address IN (' . implode( ',', array_fill( 0, count( $found['addresses'] ), '%d' ) ) . ') ) )'
				. ' AND ( %d = 0 OR c.updated_at < %s OR ( c.updated_at = %s AND c.id < %d ) )'
				. ' AND ( %d = 0 OR c.id = %d )'
				. " ORDER BY CASE WHEN %d = 1 THEN ( c.kind = 'chat' AND c.status = 'open' AND ( SELECT lv.here_at > '0000-00-00 00:00:00' AND ( lv.room_at > '0000-00-00 00:00:00' OR lv.last_seen >= %s ) FROM %i lv WHERE lv.id = c.visitor ) ) END DESC,"
				. " CASE WHEN %d = 1 THEN ( c.status = 'open' AND ( ( c.kind = 'ticket' AND c.waiting <> 'visitor' AND c.snoozed_until IS NULL ) OR ( c.kind = 'chat' AND ( ( c.assigned = 0 AND ( c.asked_at IS NOT NULL OR NOT ( ( SELECT lm.author_type FROM %i lm WHERE lm.id = c.last_message ) <=> 'bot' AND c.waiting <> 'team' ) ) ) OR ( c.assigned > 0 AND c.waiting = 'team' ) ) ) ) ) END DESC,"
				. ' CASE WHEN %d = 1 THEN c.priority END DESC,'
				. " CASE WHEN %d = 1 THEN c.status = 'closed' END ASC,"
				. " CASE WHEN %d = 1 THEN c.waiting = 'visitor' END ASC,"
				. " CASE WHEN %d = 1 THEN CASE WHEN c.waiting = 'visitor' THEN NULL ELSE COALESCE( c.waiting_since, c.updated_at ) END END ASC,"
				. ' CASE WHEN %d = 1 THEN COALESCE( c.waiting_since, c.ticket_at ) END ASC,'
				. " CASE WHEN %d = 1 THEN COALESCE( c.due_at, CASE WHEN c.kind = 'chat' THEN DATE_ADD( COALESCE( c.waiting_since, c.updated_at ), INTERVAL %d SECOND ) END, c.updated_at ) END ASC,"
				. ' CASE WHEN %d = 1 THEN c.due_at IS NULL END ASC,'
				. ' CASE WHEN %d = 1 THEN c.due_at END ASC,'
				. ' CASE WHEN %d = 1 THEN c.priority END DESC,'
				. ' CASE WHEN %d = 1 THEN c.ticket_at END ASC,'
				. ' CASE WHEN %d = 1 THEN c.ticket_at END DESC,'
				. ' CASE WHEN %d = 1 THEN c.closed_at END DESC,'
				. ' CASE WHEN %d = 1 THEN c.updated_at END DESC,'
				. ' CASE WHEN %d = 1 THEN c.id END ASC,'
				. ' CASE WHEN %d = 1 THEN c.id END DESC'
				. ' LIMIT %d OFFSET %d',
				$args
			),
			ARRAY_A
		);
		// phpcs:enable

		return array_map( array( __CLASS__, 'typed' ), (array) $rows );
	}

	public static function inbox_counts( int $user, $department = '', string $website = '' ): array {
		global $wpdb;

		$messages = Evo_Support_Schema::table( 'messages' );
		$silent = gmdate( 'Y-m-d H:i:s', time() - Evo_Support_Visitors::ONLINE_FOR );
		$shown = self::departments_of( $department, $user );
		$all   = null === $shown ? 1 : 0;
		$shown = null === $shown ? array( -1 ) : array_map( 'intval', $shown );
		$website = sanitize_key( $website );
		$sites   = '' === $website || 'all' === $website ? 1 : 0;
		$site    = Evo_Support_Websites::THIS_SITE === $website || $sites ? '' : $website;

		Evo_Support_Schema::ai_column();
		$args = array_merge(
			array( $silent, $user, $silent, $silent, $silent, $user, $messages ),
			array( $messages, $user, $silent, $messages, $user, $messages ),
			array( Evo_Support_Schema::table( 'conversations' ), Evo_Support_Schema::table( 'visitors' ), $all ),
			$shown,
			array( $sites, $site )
		);

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT SUM( c.status = 'open' AND NOT ( c.snoozed_until IS NOT NULL OR ( c.waiting = 'visitor' AND NOT ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) ) ) ) AS open,"
				. " SUM( c.status = 'open' AND ( c.assigned = %d OR ( c.assigned = 0 AND ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) ) ) ) AS mine,"
				. " SUM( c.status = 'open' AND c.assigned = 0 AND c.snoozed_until IS NULL ) AS unassigned,"
				. " SUM( c.status = 'open' AND ( c.snoozed_until IS NOT NULL OR ( c.waiting = 'visitor' AND NOT ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) ) ) ) AS waiting,"
				. " SUM( c.status = 'closed' ) AS closed,"
				. " SUM( c.kind = 'ticket' AND c.ai_answered = 1 ) AS ai,"
				. " SUM( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) AS live,"
				. " SUM( c.status = 'open' AND c.assigned > 0 AND c.assigned <> %d ) AS assigned,"
				. " SUM( c.status = 'open' AND ( ( c.kind = 'ticket' AND c.waiting <> 'visitor' AND c.snoozed_until IS NULL ) OR ( c.kind = 'chat' AND ( ( c.assigned = 0 AND ( c.asked_at IS NOT NULL OR NOT ( ( SELECT lm.author_type FROM %i lm WHERE lm.id = c.last_message ) <=> 'bot' AND c.waiting <> 'team' ) ) ) OR ( c.assigned > 0 AND c.waiting = 'team' ) ) ) ) ) AS unanswered,"
				. " SUM( ( c.status = 'open' AND c.assigned = 0 AND c.snoozed_until IS NULL ) AND ( c.status = 'open' AND ( ( c.kind = 'ticket' AND c.waiting <> 'visitor' AND c.snoozed_until IS NULL ) OR ( c.kind = 'chat' AND ( ( c.assigned = 0 AND ( c.asked_at IS NOT NULL OR NOT ( ( SELECT lm.author_type FROM %i lm WHERE lm.id = c.last_message ) <=> 'bot' AND c.waiting <> 'team' ) ) ) OR ( c.assigned > 0 AND c.waiting = 'team' ) ) ) ) ) ) AS unassigned_answer,"
				. " SUM( ( c.status = 'open' AND ( c.assigned = %d OR ( c.assigned = 0 AND ( c.kind = 'chat' AND c.status = 'open' AND v.here_at > '0000-00-00 00:00:00' AND ( v.room_at > '0000-00-00 00:00:00' OR v.last_seen >= %s ) ) ) ) ) AND ( c.status = 'open' AND ( ( c.kind = 'ticket' AND c.waiting <> 'visitor' AND c.snoozed_until IS NULL ) OR ( c.kind = 'chat' AND ( ( c.assigned = 0 AND ( c.asked_at IS NOT NULL OR NOT ( ( SELECT lm.author_type FROM %i lm WHERE lm.id = c.last_message ) <=> 'bot' AND c.waiting <> 'team' ) ) ) OR ( c.assigned > 0 AND c.waiting = 'team' ) ) ) ) ) ) AS mine_answer,"
				. " SUM( ( c.status = 'open' AND c.assigned > 0 AND c.assigned <> %d ) AND ( c.status = 'open' AND ( ( c.kind = 'ticket' AND c.waiting <> 'visitor' AND c.snoozed_until IS NULL ) OR ( c.kind = 'chat' AND ( ( c.assigned = 0 AND ( c.asked_at IS NOT NULL OR NOT ( ( SELECT lm.author_type FROM %i lm WHERE lm.id = c.last_message ) <=> 'bot' AND c.waiting <> 'team' ) ) ) OR ( c.assigned > 0 AND c.waiting = 'team' ) ) ) ) ) ) AS assigned_answer"
				. " FROM %i c LEFT JOIN %i v ON v.id = c.visitor WHERE c.status IN ('open','closed')"
				. ' AND ( %d = 1 OR c.department IN (' . implode( ',', array_fill( 0, count( $shown ), '%d' ) ) . ') )'
				. ' AND ( %d = 1 OR c.website = %s )',
				$args
			),
			ARRAY_A
		);
		// phpcs:enable

		$counts = array();
		foreach ( array( 'open', 'mine', 'unassigned', 'waiting', 'closed', 'ai', 'live', 'assigned', 'unanswered' ) as $view ) {
			$counts[ $view ] = (int) ( $row[ $view ] ?? 0 );
		}
		$counts['answer'] = array();
		foreach ( self::ANSWERED_IN as $view ) {
			$counts['answer'][ $view ] = (int) ( $row[ $view . '_answer' ] ?? 0 );
		}

		return $counts;
	}

	public static function departments_of( $department, int $user ): ?array {
		if ( 'mine' === $department ) {
			$mine = array_map( 'intval', Evo_Support_Departments::of_member( $user ) );
			return empty( $mine ) ? array( -1 ) : array_values( $mine );
		}

		return is_numeric( $department ) && (int) $department > 0 ? array( (int) $department ) : null;
	}

	private static function search_values( string $search ): array {
		global $wpdb;

		if ( '' === $search ) {
			return array(
				'number'    => -1,
				'like'      => '',
				'unnamed'   => array( '', '' ),
				'guests'    => array( -1 ),
				'hash'      => '',
				'found'     => array( -1 ),
				'people'    => array( -1 ),
				'addresses' => array( -1 ),
			);
		}

		$unnamed   = array_values( Evo_Support_Visitors::unnamed_words() );
		$guests    = array_map( 'intval', Evo_Support_Visitors::email_search_rows( $search ) );
		$found     = array_map( 'intval', Evo_Support_Stored::find_conversations( $search ) );
		$people    = array_map( 'intval', Evo_Support_Stored::find_visitors( $search ) );
		$addresses = Evo_Support_Schema::has_step( Evo_Support_Addresses::STEP ) ? array_map( 'intval', Evo_Support_Addresses::matching( $search ) ) : array();

		return array(
			'number'    => preg_match( '/^\D*?(\d+)$/', $search, $m ) ? (int) $m[1] : -1,
			'like'      => '%' . $wpdb->esc_like( $search ) . '%',
			'unnamed'   => array( (string) ( $unnamed[0] ?? '' ), (string) ( $unnamed[1] ?? '' ) ),
			'guests'    => empty( $guests ) ? array( -1 ) : array_values( $guests ),
			'hash'      => (string) Evo_Support_Stored::lookup( 'email', $search ),
			'found'     => empty( $found ) ? array( -1 ) : array_values( $found ),
			'people'    => empty( $people ) ? array( -1 ) : array_values( $people ),
			'addresses' => empty( $addresses ) ? array( -1 ) : array_values( $addresses ),
		);
	}

	public static function found( int $id, string $search ): bool {
		return array() !== self::rows(
			array(
				'mode'   => 'any',
				'search' => trim( $search ),
				'id'     => $id,
				'limit'  => 1,
			)
		);
	}

	public static function waiting( int $user = 0 ): int {
		global $wpdb;

		$table    = Evo_Support_Schema::table( 'conversations' );
		$messages = Evo_Support_Schema::table( 'messages' );
		$counted = $user > 0 ? Evo_Support_Departments::counted_for( $user ) : null;
		$all     = null === $counted ? 1 : 0;
		$counted = null === $counted ? array( -1 ) : array_map( 'intval', $counted );

		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i c WHERE c.status = 'open' AND ( %d = 1 OR c.department IN ("
				. implode( ',', array_fill( 0, count( $counted ), '%d' ) )
				. ") ) AND ( c.kind = 'chat' OR ( c.waiting <> 'visitor' AND c.snoozed_until IS NULL ) ) AND ( ( c.assigned = 0 AND ( c.asked_at IS NOT NULL OR NOT ( ( SELECT lm.author_type FROM %i lm WHERE lm.id = c.last_message ) <=> 'bot' AND c.waiting <> 'team' ) ) ) OR ( c.assigned > 0 AND c.waiting = 'team' ) )",
				array_merge( array( $table, $all ), $counted, array( $messages ) )
			)
		);
	}

	public static function counts( int $user, $department = '', string $website = '' ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$shown = self::departments_of( $department, $user );
		$all   = null === $shown ? 1 : 0;
		$shown = null === $shown ? array( -1 ) : $shown;
		$website = sanitize_key( $website );
		$sites   = '' === $website || 'all' === $website ? 1 : 0;
		$site    = Evo_Support_Websites::THIS_SITE === $website || $sites ? '' : $website;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT SUM(status = 'open') AS open, SUM(status = 'open' AND assigned = %d) AS mine, SUM(status = 'open' AND assigned = 0) AS unassigned, SUM(status = 'closed') AS closed FROM %i WHERE kind = 'chat' AND ( %d = 1 OR department IN ("
				. implode( ',', array_fill( 0, count( $shown ), '%d' ) )
				. ') ) AND ( %d = 1 OR website = %s )',
				array_merge( array( $user, $table, $all ), $shown, array( $sites, $site ) )
			),
			ARRAY_A
		);

		$admin     = user_can( $user, 'manage_options' );
		$elsewhere = array_merge( array( -1 ), $admin ? array() : array_map( 'intval', Evo_Support_Tool_Calls::elsewhere( $user ) ) );
		$approve   = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i c WHERE c.kind = 'chat' AND c.status = 'open' AND ( %d = 1 OR c.department IN ("
				. implode( ',', array_fill( 0, count( $shown ), '%d' ) )
				. ") ) AND EXISTS ( SELECT 1 FROM %i t WHERE t.conversation_id = c.id AND t.status = 'waiting' AND ( %d = 1 OR LOCATE( '\"who\":\"admins\"', t.meta ) = 0 ) ) AND c.department NOT IN ("
				. implode( ',', array_fill( 0, count( $elsewhere ), '%d' ) )
				. ')',
				array_merge( array( $table, $all ), $shown, array( Evo_Support_Schema::table( 'tool_calls' ), $admin ? 1 : 0 ), $elsewhere )
			)
		);
		// phpcs:enable

		return array(
			'open'       => (int) ( $row['open'] ?? 0 ),
			'mine'       => (int) ( $row['mine'] ?? 0 ),
			'approve'    => $approve,
			'unassigned' => (int) ( $row['unassigned'] ?? 0 ),
			'closed'     => (int) ( $row['closed'] ?? 0 ),
			'tickets'    => Evo_Support_Tickets::counts( $user, $department ),
			'all'        => self::inbox_counts( $user, $department, $website ),
			'starred'    => self::folder_count( 'starred', $user, $department, $website ),
			'drafts'     => self::folder_count( 'drafts', $user, $department, $website ),
			'deleted'    => Evo_Support_Privacy::may_delete( $user ) ? self::folder_count( 'deleted', $user, $department, $website ) : 0,
			'spam'       => self::folder_count( 'spam', $user, '', '' ),
		);
	}

	private static function folder_count( string $folder, int $user, $department, string $website ): int {
		global $wpdb;

		$starred = 'starred' === $folder;
		$drafts  = 'drafts' === $folder;
		$ids     = $starred ? self::stars( $user ) : array();
		if ( $starred && empty( $ids ) ) {
			return 0;
		}
		$ids   = array_merge( array( -1 ), $ids );
		$shown = self::departments_of( $department, $user );
		$all   = null === $shown ? 1 : 0;
		$shown = null === $shown ? array( -1 ) : array_map( 'intval', $shown );
		$website = sanitize_key( $website );
		$sites   = '' === $website || 'all' === $website ? 1 : 0;
		$site    = Evo_Support_Websites::THIS_SITE === $website || $sites ? '' : $website;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i c WHERE ( ( %d = 1 AND c.status IN ('open','closed') AND c.id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') )'
				. " OR ( %d = 1 AND c.status = 'open' AND ( c.id IN ( SELECT d.conversation FROM %i d WHERE d.user_id = %d ) OR c.id IN ( SELECT a.conversation FROM %i a WHERE a.user_id = %d ) ) )"
				. ' OR ( %d = 1 AND c.status = %s ) )'
				. ' AND ( %d = 1 OR c.department IN (' . implode( ',', array_fill( 0, count( $shown ), '%d' ) ) . ') )'
				. ' AND ( %d = 1 OR c.website = %s )',
				array_merge(
					array( Evo_Support_Schema::table( 'conversations' ), $starred ? 1 : 0 ),
					$ids,
					array( $drafts ? 1 : 0, Evo_Support_Drafts::table(), $user, Evo_Support_Agent_Drafts::table(), $user ),
					array( $starred || $drafts ? 0 : 1, 'spam' === $folder ? self::SPAM : self::DELETED, $all ),
					$shown,
					array( $sites, $site )
				)
			)
		);
		// phpcs:enable

		return $count;
	}

	public static function ids( $given, int $most ): array {
		$given = is_array( $given ) ? $given : explode( ',', (string) $given );
		$ids   = array();
		foreach ( $given as $one ) {
			$one = is_scalar( $one ) ? trim( (string) $one ) : '';
			if ( ctype_digit( $one ) && (int) $one > 0 ) {
				$ids[ (int) $one ] = (int) $one;
			}
		}

		return array_slice( array_values( $ids ), 0, $most );
	}

	public static function stars( int $user ): array {
		$kept = $user > 0 ? (array) get_user_meta( $user, self::stars_key(), false ) : array();

		return self::ids( array_reverse( $kept ), self::MOST_STARS );
	}

	public static function stars_key(): string {
		return self::STARS . '_' . get_current_blog_id();
	}

	public static function star( int $id, int $user, bool $on ): void {
		if ( $id <= 0 || $user <= 0 ) {
			return;
		}
		$key = self::stars_key();
		delete_user_meta( $user, $key, (string) $id );
		if ( ! $on ) {
			return;
		}
		add_user_meta( $user, $key, (string) $id );

		$all = (array) get_user_meta( $user, $key, false );
		foreach ( array_slice( $all, 0, max( 0, count( $all ) - self::MOST_STARS ) ) as $old ) {
			delete_user_meta( $user, $key, $old );
		}
	}

	public static function starred( int $id, int $user ): bool {
		return in_array( $id, self::stars( $user ), true );
	}

	public static function unstar_everywhere( $id ): void {
		foreach ( Evo_Support_Team::members() as $user ) {
			if ( self::starred( (int) $id, $user ) ) {
				self::star( (int) $id, $user, false );
			}
		}
	}

	public static function trash( int $id, int $by ): bool {
		$row = self::find( $id );
		if ( ! $row || ! in_array( $row['status'], array( 'open', 'closed' ), true ) ) {
			return false;
		}
		if ( ! self::change( $id, array( 'status' => self::DELETED ), array( 'status' => $row['status'] ) ) ) {
			return false;
		}

		Evo_Support_Messages::event( $id, 'trashed', array( 'by' => $by ) );
		self::announce_to_team( $id, 'trashed' );

		return true;
	}

	public static function restore( int $id, int $by ): bool {
		$row = self::find( $id );
		if ( ! $row || self::DELETED !== $row['status'] ) {
			return false;
		}
		if ( ! self::change( $id, array( 'status' => empty( $row['closed_at'] ) ? 'open' : 'closed' ), array( 'status' => self::DELETED ) ) ) {
			return false;
		}

		Evo_Support_Messages::event( $id, 'restored', array( 'by' => $by ) );
		self::announce_to_team( $id, 'restored' );

		return true;
	}

	public static function back_from_deleted( array $row ): array {
		if ( self::DELETED !== $row['status'] ) {
			return $row;
		}
		self::restore( (int) $row['id'], 0 );

		return (array) self::find( (int) $row['id'] );
	}

	public static function mark_spam( int $id, int $by ) {
		$row = self::find( $id );
		if ( ! $row || ! in_array( $row['status'], array( 'open', 'closed' ), true ) ) {
			return false;
		}
		if ( ! self::change( $id, array( 'status' => self::SPAM ), array( 'status' => $row['status'] ) ) ) {
			return false;
		}

		$held = Evo_Support_Held_Mail::spam_sender( (string) ( Evo_Support_Visitors::find( (int) $row['visitor'] )['email'] ?? '' ), $by );
		Evo_Support_Messages::event( $id, 'spammed', array( 'by' => $by ) + ( '' !== $held ? array( 'held' => $held ) : array() ) );
		self::announce_to_team( $id, 'spammed' );

		return $held;
	}

	public static function not_spam( int $id, int $by ): bool {
		$row = self::find( $id );
		if ( ! $row || self::SPAM !== $row['status'] ) {
			return false;
		}
		if ( ! self::change( $id, array( 'status' => empty( $row['closed_at'] ) ? 'open' : 'closed' ), array( 'status' => self::SPAM ) ) ) {
			return false;
		}

		Evo_Support_Held_Mail::not_spam_sender( (string) ( Evo_Support_Visitors::find( (int) $row['visitor'] )['email'] ?? '' ) );

		$marked = Evo_Support_Messages::last_event( $id, 'spammed' );
		$given  = Evo_Support_Messages::release_held( $id, $marked ? (int) $marked['id'] : 0 );
		Evo_Support_Messages::event( $id, 'not_spam', array( 'by' => $by ) + ( empty( $given ) ? array() : array( 'came' => count( $given ) ) ) );
		if ( ! empty( $given ) ) {
			if ( ! empty( $row['closed_at'] ) ) {
				self::reopen( $id, 0 );
			}
			$now    = (array) self::find( $id );
			$last   = $given[ count( $given ) - 1 ];
			$fields = array(
				'last_message' => (int) $last['id'],
				'waiting'      => 'team',
			);
			if ( ! Evo_Support_Tickets::is_ticket( $now ) ) {
				$fields['waiting_since'] = Evo_Support_Time::now();
			}
			self::update( $id, Evo_Support_Tickets::after_message( $now, $last, $fields ) );
		}
		self::announce_to_team( $id, 'not_spam' );

		return true;
	}

	public static function clean_spam( int $days, int $now ): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$ids   = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE status = %s AND updated_at < %s LIMIT 200', $table, self::SPAM, Evo_Support_Time::mysql( $now - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( (array) $ids as $id ) {
			Evo_Support_Privacy::delete_conversation( (int) $id );
		}
	}

	public static function belongs_to( array $row, ?array $visitor ): bool {
		return null !== $visitor && (int) $row['visitor'] === (int) $visitor['id'];
	}

	public static function announce( int $id, string $what ): void {
		self::announce_to_team( $id, $what );
		$row     = self::find( $id );
		$visitor = $row ? Evo_Support_Visitors::find( (int) $row['visitor'] ) : null;
		$payload = array( 'what' => $what );
		if ( $row ) {
			$payload['conversation'] = Evo_Support_Blocks::for_visitor( $row, Evo_Support_Blocks::holding( $visitor ) );
		}
		Evo_Support_Events::add( Evo_Support_Events::room( $id ), 'conversation', $payload );
	}

	public static function announce_to_team( int $id, string $what ): void {
		Evo_Support_Events::add( 'team', 'conversation', array( 'id' => $id, 'what' => $what ) );
	}

	public static function present_for_team( array $row, int $user ): array {
		$visitor = Evo_Support_Visitors::find( (int) $row['visitor'] );
		$last    = $row['last_message'] > 0 ? Evo_Support_Messages::find( (int) $row['last_message'] ) : null;
		$state   = self::state( $row, $last );
		$online = $visitor ? Evo_Support_Visitors::is_online( $visitor ) : false;
		$visit  = $visitor && class_exists( 'Evo_Support_Browsing' ) ? Evo_Support_Browsing::going_on( (int) $visitor['id'], $online ) : null;
		$read   = Evo_Support_Messages::read_by( (int) $row['id'], $user );

		return array_merge(
			self::present( $row ),
			array(
				'visitor'       => $visitor ? Evo_Support_Visitors::present( $visitor ) : null,
				'visitorOnline' => $online,
				'assigned'      => (int) $row['assigned'],
				'waiting'       => $row['waiting'],
				'waitingSince'  => Evo_Support_Time::ms( $row['waiting_since'] ?? null ),
				'dueAt'         => Evo_Support_Tickets::chat_due( $row, $online ),
				'channel'       => $row['channel'],
				'state'         => $state,
				'needsTeam'     => ! in_array( $row['status'], array( self::DELETED, self::SPAM ), true ) && ( Evo_Support_Tickets::is_ticket( $row ) ? 'open' === Evo_Support_Tickets::state( $row ) : in_array( $state, array( 'asked', 'waiting', 'answered' ), true ) ),
				'starred'       => self::starred( (int) $row['id'], $user ),
				'status'        => $row['status'],
				'ticket'        => Evo_Support_Tickets::present_for_team( $row ),
				'tags'          => Evo_Support_Tags::of( $row ),
				'lastRead'      => $read,
				'unread'        => self::unread( (int) $row['id'], $read ),
				'last'          => $last ? Evo_Support_Messages::present( $last, true, Evo_Support_Inbox_Page::has( 'reactions', (string) $last['id'] ) ? Evo_Support_Inbox_Page::get( 'reactions', (string) $last['id'] ) : null ) : null,
				'ratingText'    => $row['rating_text'],
				'pageUrl'       => $row['page_url'],
				'pageTitle'     => $row['page_title'],
				'visitorPage'   => $visit ? (string) $visit['title'] : '',
				'visit'         => $visit ? array(
					'count'    => (int) $visit['count'],
					'source'   => (string) $visit['source'],
					'referrer' => (string) $visit['referrer'],
					'sight'    => $online ? Evo_Support_Browsing::sight_of( $visit['invite']['sight'] ?? '' ) : '',
					'sightAt'  => $online ? (int) ( $visit['invite']['sightAt'] ?? 0 ) : 0,
				) : null,
				'bot'           => array(
					'answers' => (int) $row['bot_answers'],
					'cost'    => current_user_can( 'manage_options' ) ? (float) $row['bot_cost'] : null,
					'id'      => (int) ( $row['assistant'] ?? 0 ),
					'name'    => (int) ( $row['assistant'] ?? 0 ) > 0 ? Evo_Support_Assistants::signature( (int) $row['assistant'] )['name'] : '',
					'failed'  => class_exists( 'Evo_Support_AI_Usage' ) ? Evo_Support_AI_Usage::failed_in( (int) $row['id'] ) : '',
				),
				'approve'       => class_exists( 'Evo_Support_Tool_Calls' ) ? Evo_Support_Tool_Calls::to_approve( (int) $row['id'], current_user_can( 'manage_options' ) ) : null,
				'decided'       => class_exists( 'Evo_Support_Tool_Calls' ) ? Evo_Support_Tool_Calls::decided_in( (int) $row['id'] ) : null,
				'agentDraft'    => Evo_Support_Agent_Drafts::for_team( (int) $row['id'] ),
				'myDraft'       => Evo_Support_Drafts::for_member( (int) $row['id'], $user ),
				'as'            => array() !== Evo_Support_Identities::usable( $user ) ? Evo_Support_Identities::in_conversation( $user, $row ) : null,
				'files'         => self::file_count( (int) $row['id'] ),
				'earlier'       => $visitor ? max( 0, self::count_for_visitor( (int) $visitor['id'] ) - ( in_array( $row['status'], array( 'open', 'closed' ), true ) ? 1 : 0 ) ) : 0,
				'departmentOf'  => self::department_for_team( $row ),
				'website'       => self::website_of( $row ),
				'mail'          => Evo_Support_Addresses::for_team( $row ),
				'replyFrom'     => Evo_Support_Addresses::reply_from( $row ),
				'test'          => Evo_Support_Websites_Rest::is_test( $row ),
				'blocked'       => Evo_Support_Blocks::shown( $visitor, $user ),
			)
		);
	}

	private static function department_for_team( array $row ): array {
		return array_merge( array( 'id' => (int) $row['department'] ), Evo_Support_Departments::label( (int) $row['department'] ) );
	}

	public static function state( array $row, ?array $last ): string {
		if ( 'closed' === $row['status'] ) {
			return 'closed';
		}

		if ( 0 === (int) $row['assigned'] ) {
			if ( ! empty( $row['asked_at'] ) ) {
				return 'asked';
			}
			if ( $last && 'bot' === $last['author_type'] && 'team' !== $row['waiting'] ) {
				return 'ai';
			}

			return 'waiting';
		}

		if ( 'team' === $row['waiting'] ) {
			return 'answered';
		}

		return 'email' === $row['channel'] ? 'emailed' : 'with';
	}

	private static function file_count( int $id ): int {
		global $wpdb;

		if ( Evo_Support_Inbox_Page::has( 'files', (string) $id ) ) {
			return (int) Evo_Support_Inbox_Page::get( 'files', (string) $id );
		}

		$table = Evo_Support_Schema::table( 'files' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE conversation = %d AND message > 0", $table, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function file_counts( array $ids ): array {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'files' );
		$found = array_fill_keys( $ids, 0 );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT conversation, COUNT(*) AS n FROM %i WHERE message > 0 AND conversation IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') GROUP BY conversation', array_merge( array( $table ), $ids ) ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found[ (int) $row['conversation'] ] = (int) $row['n'];
		}

		return $found;
	}

	public static function unread( int $id, int $read ): int {
		global $wpdb;

		if ( Evo_Support_Inbox_Page::has( 'unread', $id . ':' . $read ) ) {
			return (int) Evo_Support_Inbox_Page::get( 'unread', $id . ':' . $read );
		}

		$table = Evo_Support_Schema::table( 'messages' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE conversation = %d AND id > %d AND author_type = 'visitor' AND kind IN ('text', 'email', 'form') AND deleted_at IS NULL", $table, $id, $read ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function unread_many( array $ids, int $user ): array {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$messages = Evo_Support_Schema::table( 'messages' );
		$reads    = Evo_Support_Schema::table( 'reads' );
		$found    = array_fill_keys( $ids, 0 );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT m.conversation, COUNT(*) AS n FROM %i m LEFT JOIN %i r ON r.conversation = m.conversation AND r.user_id = %d WHERE m.id > COALESCE( r.message, 0 ) AND m.author_type = 'visitor' AND m.kind IN ('text', 'email', 'form') AND m.deleted_at IS NULL AND m.conversation IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') GROUP BY m.conversation', array_merge( array( $messages, $reads, $user ), $ids ) ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found[ (int) $row['conversation'] ] = (int) $row['n'];
		}

		return $found;
	}

	public static function unread_by_visitor( int $visitor ): int {
		global $wpdb;

		$conversations = Evo_Support_Schema::table( 'conversations' );
		$messages      = Evo_Support_Schema::table( 'messages' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i m INNER JOIN %i c ON c.id = m.conversation WHERE c.visitor = %d AND m.id > c.visitor_read AND m.author_type IN ('team', 'bot') AND m.kind IN ('text', 'email') AND m.deleted_at IS NULL", $messages, $conversations, $visitor ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function count_for_visitor( int $visitor ): int {
		global $wpdb;

		if ( Evo_Support_Inbox_Page::has( 'earlier', (string) $visitor ) ) {
			return (int) Evo_Support_Inbox_Page::get( 'earlier', (string) $visitor );
		}

		$table = Evo_Support_Schema::table( 'conversations' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE visitor = %d AND status IN ('open','closed')", $table, $visitor ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function present_for_visitor( array $row ): array {
		$shown = self::present( $row );

		if ( null !== $shown['member'] && Evo_Support_Identities::any() ) {
			$face            = Evo_Support_Identities::face_in( (int) $row['assigned'], $row );
			$shown['member'] = array_merge( $shown['member'], array_intersect_key( $face, array_flip( array( 'name', 'title', 'photo', 'order', 'as' ) ) ) );
		}

		return $shown;
	}

	public static function counts_for_visitors( array $visitors ): array {
		global $wpdb;

		$visitors = array_values( array_unique( array_filter( array_map( 'intval', $visitors ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $visitors ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$found = array_fill_keys( $visitors, 0 );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT visitor, COUNT(*) AS n FROM %i WHERE status IN ('open','closed') AND visitor IN (" . implode( ',', array_fill( 0, count( $visitors ), '%d' ) ) . ') GROUP BY visitor', array_merge( array( $table ), $visitors ) ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found[ (int) $row['visitor'] ] = (int) $row['n'];
		}

		return $found;
	}

	public static function present( array $row ): array {
		return array(
			'id'          => (int) $row['id'],
			'status'      => in_array( $row['status'], array( self::DELETED, self::SPAM ), true ) ? ( empty( $row['closed_at'] ) ? 'open' : 'closed' ) : $row['status'],
			'kind'        => (string) ( $row['kind'] ?? 'chat' ),
			'number'      => (int) ( $row['number'] ?? 0 ),
			'request'     => Evo_Support_Tickets::request_state( $row ),
			'subject'     => $row['subject'],
			'assigned'    => (int) $row['assigned'],
			'member'      => $row['assigned'] > 0 ? Evo_Support_Team::present( (int) $row['assigned'] ) : null,
			'department'  => (int) $row['department'],
			'rating'      => $row['rating'],
			'rated'       => '' !== $row['rating'],
			'ratingText'  => (string) $row['rating_text'],
			'visitorRead' => (int) $row['visitor_read'],
			'lastMessage' => (int) $row['last_message'],
			'createdAt'   => Evo_Support_Time::ms( $row['created_at'] ),
			'updatedAt'   => Evo_Support_Time::ms( $row['updated_at'] ),
			'closedAt'    => Evo_Support_Time::ms( $row['closed_at'] ),
			'closedBy'    => (int) $row['closed_by'],
			'room'        => Evo_Support_Events::room( (int) $row['id'] ),
		);
	}

	private static function typed( array $row ): array {
		foreach ( array( 'id', 'visitor', 'assigned', 'last_message', 'visitor_read', 'closed_by', 'bot_answers' ) as $key ) {
			$row[ $key ] = (int) $row[ $key ];
		}
		$row['number']   = (int) ( $row['number'] ?? 0 );
		$row['priority'] = (int) ( $row['priority'] ?? 0 );
		foreach ( array( 'assistant', 'department', 'moves' ) as $key ) {
			$row[ $key ] = (int) ( $row[ $key ] ?? 0 );
		}
		$row['mail_address'] = (int) ( $row['mail_address'] ?? 0 );
		$row['ai_answered'] = (int) ( $row['ai_answered'] ?? 0 );

		$row['subject']     = (string) Evo_Support_Stored::read( $row['subject'] ?? '', Evo_Support_Stored::context( 'subject:' . $row['id'] ) );
		$row['rating_text'] = (string) Evo_Support_Stored::read( $row['rating_text'] ?? '', Evo_Support_Stored::context( 'rating:' . $row['id'] ) );

		return $row;
	}

	private static function stored( int $id, array $fields ): array {
		if ( isset( $fields['subject'] ) && is_string( $fields['subject'] ) ) {
			Evo_Support_Stored::index_subject( $id, $fields['subject'] );
			$fields['subject'] = Evo_Support_Stored::store( $fields['subject'], Evo_Support_Stored::context( 'subject:' . $id ), Evo_Support_Stored::ROOMS['subject'] );
		}
		if ( isset( $fields['rating_text'] ) && is_string( $fields['rating_text'] ) ) {
			$fields['rating_text'] = Evo_Support_Stored::store( $fields['rating_text'], Evo_Support_Stored::context( 'rating:' . $id ) );
		}

		return $fields;
	}
}
