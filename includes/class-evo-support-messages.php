<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Messages {

	const KINDS = array( 'text', 'note', 'event', 'email', 'form' );

	const AUTHORS = array( 'visitor', 'team', 'bot', 'system' );

	const VISITOR_EVENTS = array( 'taken', 'assigned', 'closed', 'reopened', 'call', 'email_sent', 'email_given', 'back', 'handover', 'helpful', 'rated', 'invited', 'cobrowse', 'bot_failed', 'away', 'help_article', 'help_search', 'help_opened', 'ticket', 'request', 'solved', 'moved', 'tool_call', 'late' );

	const MAX_LENGTH = 10000;

	const PAGE = 50;

	public static function find( int $id ): ?array {
		global $wpdb;

		if ( Evo_Support_Inbox_Page::has( 'message', (string) $id ) ) {
			return Evo_Support_Inbox_Page::get( 'message', (string) $id );
		}

		$table = Evo_Support_Schema::table( 'messages' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::typed( $row ) : null;
	}

	public static function find_many( array $ids ): array {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'messages' );
		$found = array_fill_keys( $ids, null );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $table ), $ids ) ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found[ (int) $row['id'] ] = self::typed( $row );
		}

		return $found;
	}

	public static function add( int $conversation, array $message ) {
		$row = Evo_Support_Conversations::find( $conversation );
		if ( ! $row ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$author_type = in_array( $message['author_type'] ?? '', self::AUTHORS, true ) ? $message['author_type'] : 'system';
		$kind        = (string) ( $message['kind'] ?? 'text' );
		$kind        = in_array( $kind, self::KINDS, true ) ? $kind : 'text';
		$text        = (string) ( $message['text'] ?? '' );
		$meta        = isset( $message['meta'] ) && is_array( $message['meta'] ) ? $message['meta'] : array();
		$client_id   = self::page_id( (string) ( $message['client_id'] ?? '' ) );
		$event_id    = self::page_id( (string) ( $message['event_id'] ?? '' ) );

		if ( 'event' !== $kind ) {
			$text = self::clean( $text );
			if ( '' === $text && empty( $meta['files'] ) ) {
				return new WP_Error( 'evo_support_empty', __( 'The message is empty.', 'evo-support' ), array( 'status' => 400 ) );
			}
		}

		$earlier = self::find_sent( $conversation, $client_id, $event_id );
		if ( $earlier ) {
			return $earlier + array( 'earlier' => true );
		}

		$take = ! isset( $message['take'] ) || false !== $message['take'];
		if ( $take && 'team' === $author_type && in_array( $kind, array( 'text', 'email' ), true ) && 0 === $row['assigned'] && (int) ( $message['author'] ?? 0 ) > 0 ) {
			$user    = (int) $message['author'];
			$from    = Evo_Support_Conversations::state( $row, $row['last_message'] > 0 ? self::find( (int) $row['last_message'] ) : null );
			$details = array(
				'user' => $user,
				'by'   => $user,
				'from' => 'ai' === $from ? 'assistant' : '',
			);
			if ( in_array( $meta['via'] ?? '', array( 'email', 'later' ), true ) ) {
				$details['via'] = (string) $meta['via'];
			}
			self::event( $conversation, 'taken', $details, self::line_id( $client_id, 'taken' ) );
		}

		$id = Evo_Support_Schema::insert_once(
			Evo_Support_Schema::table( 'messages' ),
			array(
				'conversation' => $conversation,
				'author_type'  => $author_type,
				'author'       => (int) ( $message['author'] ?? 0 ),
				'kind'         => $kind,
				'text'         => Evo_Support_Stored::store( $text, self::context( $conversation ) ),
				'meta'         => Evo_Support_Stored::store_meta( $kind, $meta, $conversation ),
				'created_at'   => isset( $message['created_at'] ) && preg_match( '/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', (string) $message['created_at'] ) ? (string) $message['created_at'] : Evo_Support_Time::now(),
			) + array_filter(
				array(
					'client_id' => $client_id,
					'event_id'  => $event_id,
				),
				'strlen'
			)
		);

		$saved = self::find( $id );
		if ( ! $saved ) {
			$earlier = self::find_sent( $conversation, $client_id, $event_id );
			if ( $earlier ) {
				return $earlier + array( 'earlier' => true );
			}

			return new WP_Error( 'evo_support_not_saved', __( 'The message could not be saved. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		Evo_Support_Stored::index_message( $saved );

		self::after_add( $row, $saved, $take );

		return $saved;
	}

	public static function hold( int $conversation, int $visitor, array $message ) {
		$text      = self::clean( (string) ( $message['text'] ?? '' ) );
		$meta      = isset( $message['meta'] ) && is_array( $message['meta'] ) ? $message['meta'] : array();
		$client_id = self::page_id( (string) ( $message['client_id'] ?? '' ) );

		if ( '' === $text && empty( $meta['files'] ) ) {
			return new WP_Error( 'evo_support_empty', __( 'The message is empty.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$earlier = self::find_sent( $conversation, $client_id, '' );
		if ( $earlier ) {
			return self::visitors_own( $earlier, $visitor ) ? $earlier : self::not_theirs();
		}

		$id = Evo_Support_Schema::insert_once(
			Evo_Support_Schema::table( 'messages' ),
			array(
				'conversation' => $conversation,
				'author_type'  => 'visitor',
				'author'       => $visitor,
				'kind'         => 'held',
				'text'         => Evo_Support_Stored::store( $text, self::context( $conversation ) ),
				'meta'         => Evo_Support_Stored::store_meta( 'held', $meta, $conversation ),
				'created_at'   => Evo_Support_Time::now(),
			) + array_filter( array( 'client_id' => $client_id ), 'strlen' )
		);

		$saved = self::find( $id ) ?? self::find_sent( $conversation, $client_id, '' );
		if ( $saved && ! self::visitors_own( $saved, $visitor ) ) {
			return self::not_theirs();
		}

		return $saved ?? new WP_Error( 'evo_support_not_saved', __( 'The message could not be saved. Try again.', 'evo-support' ), array( 'status' => 500 ) );
	}

	public static function visitors_own( array $message, int $visitor ): bool {
		if ( 'visitor' !== (string) ( $message['author_type'] ?? '' ) || $visitor <= 0 || ! self::visitor_sees( $message ) ) {
			return false;
		}
		$chat = Evo_Support_Conversations::find( (int) ( $message['conversation'] ?? 0 ) );

		return $chat && (int) $chat['visitor'] === $visitor;
	}

	public static function not_theirs(): WP_Error {
		return new WP_Error( 'evo_support_not_saved', __( 'The message could not be saved. Try again.', 'evo-support' ), array( 'status' => 409 ) );
	}

	public static function held_in( int $conversation ): int {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE conversation = %d AND kind = 'held'", $table, $conversation ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function release_held( int $conversation, int $after ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		$ids   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE conversation = %d AND kind = 'held' AND id > %d ORDER BY id ASC", $table, $conversation, $after ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$given = array();

		foreach ( $ids as $id ) {
			$held = self::find( $id );
			if ( ! $held ) {
				continue;
			}
			$email = 0 === strpos( (string) $held['client_id'], 'mail-' );
			$kind  = $email ? 'email' : 'text';
			$meta  = (array) $held['meta'] + ( $email ? array( 'via' => 'email' ) : array() );
			$wpdb->update( $table, array( 'kind' => $kind, 'meta' => Evo_Support_Stored::store_meta( $kind, $meta, $conversation ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$saved = self::find( $id );
			if ( $saved ) {
				Evo_Support_Stored::index_message( $saved );
				$given[] = $saved;
			}
		}

		return $given;
	}

	public static function newest_for_visitor( int $conversation ): ?array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		$id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM %i WHERE conversation = %d AND kind IN ('text','email','held')", $table, $conversation ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $id > 0 ? self::find( $id ) : null;
	}

	public static function event( int $conversation, string $type, array $details = array(), string $client_id = '' ) {
		return self::add(
			$conversation,
			array(
				'author_type' => 'system',
				'kind'        => 'event',
				'meta'        => array_merge( $details, array( 'type' => $type ) ),
				'client_id'   => $client_id,
			)
		);
	}

	public static function line_id( string $client_id, string $type ): string {
		$client_id = self::page_id( $client_id );

		return '' === $client_id ? '' : $type . '.' . md5( $client_id );
	}

	public static function page_id( string $id ): string {
		return substr( (string) preg_replace( '/[^A-Za-z0-9_.:-]/', '', $id ), 0, 64 );
	}

	public static function last_event( int $conversation, string $type ): ?array {
		global $wpdb;

		if ( Evo_Support_Inbox_Page::has( 'event', $conversation . ':' . $type ) ) {
			return Evo_Support_Inbox_Page::get( 'event', $conversation . ':' . $type );
		}

		$table = Evo_Support_Schema::table( 'messages' );
		$like  = '%' . $wpdb->esc_like( '"type":' . wp_json_encode( $type ) ) . '%';
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE conversation = %d AND kind = 'event' AND meta LIKE %s ORDER BY id DESC LIMIT 1", $table, $conversation, $like ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::typed( $row ) : null;
	}

	public static function last_events( array $conversations, string $type ): array {
		global $wpdb;

		$conversations = array_values( array_unique( array_filter( array_map( 'intval', $conversations ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $conversations ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'messages' );
		$like  = '%' . $wpdb->esc_like( '"type":' . wp_json_encode( $type ) ) . '%';
		$found = array_fill_keys( $conversations, null );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE kind = 'event' AND meta LIKE %s AND conversation IN (" . implode( ',', array_fill( 0, count( $conversations ), '%d' ) ) . ') ORDER BY id DESC', array_merge( array( $table, $like ), $conversations ) ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( null === $found[ (int) $row['conversation'] ] ) {
				$found[ (int) $row['conversation'] ] = self::typed( $row );
			}
		}

		return $found;
	}

	public static function set_meta( int $id, array $changes, bool $tell = true ): ?array {
		global $wpdb;

		$row = self::find( $id );
		if ( ! $row ) {
			return null;
		}

		if ( ! empty( $row['unreadable'] ) ) {
			return $row;
		}

		$wpdb->update( Evo_Support_Schema::table( 'messages' ), array( 'meta' => Evo_Support_Stored::store_meta( $row['kind'], array_merge( $row['meta'], $changes ), $row['conversation'] ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$row = self::find( $id );
		if ( ! $tell ) {
			return $row;
		}
		if ( self::visitor_sees( $row ) ) {
			Evo_Support_Events::add( Evo_Support_Events::room( $row['conversation'] ), 'message', self::present( $row, false ) );
		}
		Evo_Support_Events::add( 'team', 'message', array( 'conversation' => $row['conversation'] ) + self::for_team_room( $row ) );

		return $row;
	}

	private static function after_add( array $conversation, array $message, bool $take = true ): void {
		$id     = (int) $conversation['id'];
		$fields = array();

		if ( empty( $conversation['ai_answered'] ) && Evo_Support_Tickets::is_ai_answer( $message ) ) {
			Evo_Support_Tickets::mark_ai_answered( $id );
		}

		if ( 'event' !== $message['kind'] && 'note' !== $message['kind'] ) {
			$fields['last_message'] = $message['id'];

			if ( 'visitor' === $message['author_type'] ) {
				$fields['waiting'] = self::answers_invitation( $conversation ) ? 'nobody' : 'team';
			} elseif ( 'team' === $message['author_type'] || ( 'bot' === $message['author_type'] && empty( $message['meta']['covers'] ) ) ) {
				$fields['waiting'] = 'visitor';
			}

			if ( ! Evo_Support_Tickets::is_ticket( $conversation ) ) {
				if ( 'visitor' === $message['author_type'] ) {
					if ( 'visitor' === ( $conversation['waiting'] ?? '' ) || empty( $conversation['waiting_since'] ) ) {
						$fields['waiting_since'] = Evo_Support_Time::now();
					}
				} elseif ( 'team' === $message['author_type'] || ( 'bot' === $message['author_type'] && empty( $message['meta']['covers'] ) ) ) {
					$fields['waiting_since'] = Evo_Support_Time::now();
				}
			}

			if ( $take && 'team' === $message['author_type'] && 0 === $conversation['assigned'] && $message['author'] > 0 ) {
				$fields['assigned'] = $message['author'];
			}
			if ( 'team' === $message['author_type'] ) {
				$fields['asked_at'] = null;
			}
			if ( 'bot' === $message['author_type'] && empty( $message['meta']['invitation'] ) ) {
				$fields['bot_answers'] = (int) ( $conversation['bot_answers'] ?? 0 ) + 1;
			}
			if ( 'bot' === $message['author_type'] && (int) $message['author'] > 0 ) {
				$fields['assistant'] = (int) $message['author'];
			}
			$fields = Evo_Support_Tickets::after_message( $conversation, $message, $fields );
		}

		if ( ! empty( $fields ) ) {
			Evo_Support_Conversations::update( $id, $fields );
		}

		if ( self::visitor_sees( $message ) ) {
			Evo_Support_Events::add( Evo_Support_Events::room( $id ), 'message', self::present( $message, false ) );
		}
		Evo_Support_Events::add(
			'team',
			'message',
			array(
				'conversation' => $id,
				'told'         => Evo_Support_Departments::told( (int) ( $conversation['department'] ?? 0 ) ),
			) + self::present( $message, true )
		);

		if ( isset( $fields['assigned'] ) ) {
			Evo_Support_Conversations::announce( $id, 'assigned' );
		}

		do_action( 'evo_support_message', $message, $conversation );
	}

	private static function answers_invitation( array $conversation ): bool {
		if ( (int) $conversation['assigned'] <= 0 || (int) $conversation['last_message'] <= 0 ) {
			return false;
		}

		$last = self::find( (int) $conversation['last_message'] );

		return $last && 'team' === $last['author_type'] && ! empty( $last['meta']['invitation'] );
	}

	public static function visitor_sees( array $message ): bool {
		if ( 'note' === $message['kind'] ) {
			return false;
		}

		$type = (string) ( $message['meta']['type'] ?? '' );
		if ( 'event' === $message['kind'] && 'taken' === $type && ! empty( $message['meta']['via'] ) ) {
			return false;
		}
		if ( 'event' === $message['kind'] && 'ticket' === $type && empty( $message['meta']['told'] ) ) {
			return false;
		}

		return 'event' !== $message['kind'] || in_array( $type, self::VISITOR_EVENTS, true );
	}

	public static function page( int $conversation, array $query = array() ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		$limit = max( 1, min( 100, (int) ( $query['limit'] ?? self::PAGE ) ) );
		$team  = ! empty( $query['team'] );
		$after = (int) ( $query['after'] ?? 0 );

		if ( $after > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE conversation = %d AND id > %d AND ( %d = 0 OR kind <> 'held' ) ORDER BY id ASC LIMIT %d", $table, $conversation, $after, (int) $team, $limit + 1 ), ARRAY_A );
			$rows = array_map( array( __CLASS__, 'typed' ), (array) $rows );
			$more = count( $rows ) > $limit;
			$rows = array_slice( $rows, 0, $limit );
		} else {
			$before = (int) ( $query['before'] ?? 0 );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE conversation = %d AND ( %d = 0 OR id < %d ) AND ( %d = 0 OR kind <> 'held' ) ORDER BY id DESC LIMIT %d", $table, $conversation, $before, $before, (int) $team, $limit + 1 ), ARRAY_A );
			$rows = array_map( array( __CLASS__, 'typed' ), (array) $rows );
			$more = count( $rows ) > $limit;
			$rows = array_reverse( array_slice( $rows, 0, $limit ) );
		}

		if ( ! $team ) {
			$rows = array_values( array_filter( $rows, array( __CLASS__, 'visitor_sees' ) ) );
		}

		$reactions = self::reactions( array_column( $rows, 'id' ) );

		return array(
			'messages' => array_map(
				static function ( $row ) use ( $team, $reactions ) {
					return self::present( $row, $team, $reactions[ $row['id'] ] ?? array() );
				},
				$rows
			),
			'more'     => $more,
		);
	}

	public static function react( int $message, string $who, string $key ) {
		global $wpdb;

		$row = self::find( $message );
		if ( ! $row || ( ! self::visitor_sees( $row ) && 0 === strpos( $who, 'v' ) ) ) {
			return new WP_Error( 'evo_support_no_message', __( 'This message does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( '' !== $key && ! preg_match( '/^[0-9a-f]{2,6}(-[0-9a-f]{2,6}){0,7}$/', $key ) ) {
			return new WP_Error( 'evo_support_reaction', __( 'This reaction is not one the chat offers.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$table = Evo_Support_Schema::table( 'reactions' );
		$wpdb->delete( $table, array( 'message' => $message, 'who' => $who ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( '' !== $key ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$table,
				array(
					'message'    => $message,
					'who'        => $who,
					'emoji'      => $key,
					'created_at' => Evo_Support_Time::now(),
				)
			);
		}

		$reactions = self::reactions( array( $message ) )[ $message ] ?? array();
		$payload   = array(
			'id'        => $message,
			'who'       => $who,
			'key'       => $key,
			'reactions' => (object) $reactions,
		);
		Evo_Support_Events::add( Evo_Support_Events::room( $row['conversation'] ), 'reaction', $payload );
		Evo_Support_Events::add( 'team', 'reaction', $payload + array( 'conversation' => $row['conversation'] ) );

		return $reactions;
	}

	public static function reactions( array $ids ): array {
		global $wpdb;

		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'reactions' );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT message, who, emoji FROM %i WHERE message IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') ORDER BY created_at ASC', array_merge( array( $table ), $ids ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$out   = array();

		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['message'] ][ (string) $row['emoji'] ][] = (string) $row['who'];
		}

		return $out;
	}

	public static function read( int $conversation, string $who, int $message ): void {
		global $wpdb;

		$row = Evo_Support_Conversations::find( $conversation );
		if ( ! $row || $message <= 0 ) {
			return;
		}

		if ( 'visitor' === $who ) {
			if ( $message <= $row['visitor_read'] ) {
				return;
			}
			Evo_Support_Conversations::update(
				$conversation,
				array(
					'visitor_read' => $message,
					'updated_at'   => $row['updated_at'],
				)
			);
		} else {
			$user = (int) substr( $who, 1 );
			if ( $user <= 0 || $message <= self::read_by( $conversation, $user ) ) {
				return;
			}
			$table = Evo_Support_Schema::table( 'reads' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare( "INSERT INTO %i (conversation, user_id, message) VALUES (%d, %d, %d) ON DUPLICATE KEY UPDATE message = GREATEST(message, VALUES(message))", $table, $conversation, $user, $message ) );

			do_action( 'evo_support_read', $conversation, $user );
		}

		$payload = array(
			'who' => $who,
			'id'  => $message,
		);
		Evo_Support_Events::add( Evo_Support_Events::room( $conversation ), 'read', $payload );
		Evo_Support_Events::add( 'team', 'read', $payload + array( 'conversation' => $conversation ) );
	}

	public static function read_by( int $conversation, int $user ): int {
		global $wpdb;

		if ( Evo_Support_Inbox_Page::has( 'read', $conversation . ':' . $user ) ) {
			return (int) Evo_Support_Inbox_Page::get( 'read', $conversation . ':' . $user );
		}

		$table = Evo_Support_Schema::table( 'reads' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT message FROM %i WHERE conversation = %d AND user_id = %d", $table, $conversation, $user ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function read_by_many( array $conversations, int $user ): array {
		global $wpdb;

		$conversations = array_values( array_unique( array_filter( array_map( 'intval', $conversations ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $conversations ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'reads' );
		$found = array_fill_keys( $conversations, 0 );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT conversation, message FROM %i WHERE user_id = %d AND conversation IN (' . implode( ',', array_fill( 0, count( $conversations ), '%d' ) ) . ')', array_merge( array( $table, $user ), $conversations ) ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found[ (int) $row['conversation'] ] = (int) $row['message'];
		}

		return $found;
	}

	public static function read_by_team( int $conversation ): int {
		global $wpdb;

		$reads    = Evo_Support_Schema::table( 'reads' );
		$messages = Evo_Support_Schema::table( 'messages' );
		$read     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(message) FROM %i WHERE conversation = %d", $reads, $conversation ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$answered = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM %i WHERE conversation = %d AND author_type = 'bot' AND kind = 'text'", $messages, $conversation ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return max( $read, $answered );
	}

	public static function present( array $row, bool $team, ?array $reactions = null ): array {
		return self::presented( $row, $team, $reactions, $team && current_user_can( 'manage_options' ) );
	}

	public static function for_team_room( array $row, ?array $reactions = null ): array {
		return self::presented( $row, true, $reactions, false );
	}

	private static function presented( array $row, bool $team, ?array $reactions, bool $cost ): array {
		$meta = $row['meta'];

		if ( 'event' === $row['kind'] ) {
			$names = array();
			$set   = 'form_rule' === ( $meta['type'] ?? '' ) && is_array( $meta['set'] ?? null ) ? $meta['set'] : array();
			foreach ( array( (int) ( $meta['user'] ?? 0 ), (int) ( $meta['by'] ?? 0 ), (int) ( $set['assignee'] ?? 0 ) ) as $id ) {
				if ( $id > 0 ) {
					if ( $team ) {
						$names[ (string) $id ] = (string) Evo_Support_Team::profile( $id )['name'];
					} else {
						$names[ (string) $id ] = Evo_Support_Team::is_member( $id ) ? Evo_Support_Identities::name_in( $id, (int) $row['conversation'] ) : '';
					}
				}
			}
			$meta['names'] = (object) $names;
			if ( ! $team && 'moved' === ( $meta['type'] ?? '' ) && 'member' === ( $meta['who'] ?? '' ) && (int) ( $meta['by'] ?? 0 ) > 0 ) {
				$moved_in        = Evo_Support_Conversations::find( (int) $row['conversation'] );
				$meta['byName'] = $moved_in ? Evo_Support_Identities::first_name_in( (int) $meta['by'], $moved_in ) : (string) ( $meta['byName'] ?? '' );
			}
			if ( $team && (int) ( $set['department'] ?? 0 ) > 0 ) {
				$meta['departmentName'] = (string) Evo_Support_Departments::label( (int) $set['department'] )['name'];
			}
		}

		if ( ! empty( $meta['files'] ) && is_array( $meta['files'] ) ) {
			$meta['files'] = Evo_Support_Files::present_many( $meta['files'] );
		}

		if ( $team && ( ! empty( $meta['refused'] ) || ! empty( $meta['skipped'] ) ) ) {
			$meta['refused'] = Evo_Support_Inbound::refused_of( $meta );
		} else {
			unset( $meta['refused'] );
		}

		if ( array_key_exists( 'html', $meta ) ) {
			if ( $team && Evo_Support_Mail_Html::has( $meta ) ) {
				$meta['hasHtml'] = true;
			}
			unset( $meta['html'] );
		}

		if ( 'bot' === $row['author_type'] && is_array( $meta['assistant'] ?? null ) ) {
			unset( $meta['assistant'] );
		}

		if ( $team && isset( $meta['ai'] ) && is_array( $meta['ai'] ) && ! $cost ) {
			unset( $meta['ai']['cost'] );
		}

		if ( $team && ! empty( $meta['sources'] ) && is_array( $meta['sources'] ) ) {
			$read            = Evo_Support_AI_Tools::for_team( $meta['sources'] );
			$meta['sources'] = $read['sources'];
			if ( isset( $read['seen'] ) ) {
				$meta['seen'] = $read['seen'];
			}
		}

		if ( ! $team ) {
			unset( $meta['ai'], $meta['reply'], $meta['agent'], $meta['then'], $meta['fast'], $meta['copy'], $meta['as'] );
			if ( 'ticket' === ( $meta['type'] ?? '' ) ) {
				unset( $meta['priority'], $meta['until'], $meta['site'] );
			}
			if ( in_array( $meta['type'] ?? '', array( 'form_rule', 'tags_changed' ), true ) ) {
				unset( $meta['set'], $meta['rule'], $meta['added'], $meta['removed'], $meta['by'] );
				$meta['names'] = (object) array();
			}
			if ( 'email' === $row['kind'] ) {
				unset( $meta['from'], $meta['dmarc'] );
			}
			if ( 'team' === $row['author_type'] ) {
				unset( $meta['cc'] );
			}
			unset( $meta['bcc'] );
			if ( 'bot_failed' === ( $meta['type'] ?? '' ) ) {
				unset( $meta['reason'] );
			}
			if ( 'moved' === ( $meta['type'] ?? '' ) ) {
				unset( $meta['reason'], $meta['told'], $meta['by'] );
			}
			if ( 'invited' === ( $meta['type'] ?? '' ) ) {
				unset( $meta['rule'] );
			}
			if ( 'handover' === ( $meta['type'] ?? '' ) ) {
				unset( $meta['after'] );
				if ( 'asks' !== ( $meta['reason'] ?? '' ) ) {
					unset( $meta['reason'] );
				}
			}
			if ( isset( $meta['sources'] ) && is_array( $meta['sources'] ) ) {
				$meta['sources'] = Evo_Support_AI_Tools::for_visitors( $meta['sources'] );
			}
			if ( isset( $meta['form']['fields'] ) && is_array( $meta['form']['fields'] ) ) {
				$meta['form']['fields'] = array_map(
					static function ( $field ) {
						if ( is_array( $field ) ) {
							unset( $field['url'] );
						}
						return $field;
					},
					$meta['form']['fields']
				);
			}
		}

		return array(
			'id'           => (int) $row['id'],
			'conversation' => (int) $row['conversation'],
			'key'          => '' !== $row['client_id'] ? $row['client_id'] : 'm' . $row['id'],
			'author'       => $team ? self::author( $row ) : Evo_Support_Identities::for_visitor( self::author( $row ), (array) $row['meta'] ),
			'kind'         => 'held' === $row['kind'] && ! $team ? 'text' : $row['kind'],
			'text'         => $row['text'],
			'meta'         => (object) $meta,
			'at'           => Evo_Support_Time::ms( $row['created_at'] ),
			'reactions'    => (object) ( $reactions ?? ( self::reactions( array( $row['id'] ) )[ $row['id'] ] ?? array() ) ),
		);
	}

	public static function author( array $row ): array {
		$type = $row['author_type'];
		$id   = (int) $row['author'];

		if ( 'team' === $type && $id > 0 ) {
			$member = Evo_Support_Team::present( $id );

			return array(
				'type'   => 'team',
				'id'     => $id,
				'name'   => $member['name'],
				'avatar' => $member['photo'],
				'title'  => $member['title'],
				'order'  => $member['order'],
			);
		}

		if ( 'visitor' === $type ) {
			$visitor = Evo_Support_Visitors::find( $id );

			return array(
				'type'   => 'visitor',
				'id'     => $id,
				'name'   => $visitor ? Evo_Support_Visitors::name( $visitor ) : '',
				'avatar' => $visitor ? Evo_Support_Visitors::photo( $visitor ) : '',
				'title'  => '',
				'named'  => $visitor && '' !== $visitor['name'],
			);
		}

		if ( 'bot' === $type ) {
			$meta  = is_array( $row['meta'] ?? null ) ? $row['meta'] : (array) json_decode( (string) ( $row['meta'] ?? '' ), true );
			$kept  = is_array( $meta['assistant'] ?? null ) ? $meta['assistant'] : array();
			$now   = class_exists( 'Evo_Support_Assistants' ) ? Evo_Support_Assistants::signature( $id ) : array(
				'name'  => __( 'Assistant', 'evo-support' ),
				'photo' => '',
			);
			$name  = trim( (string) ( $kept['name'] ?? '' ) );
			$photo = array_key_exists( 'photo', $kept ) ? (string) $kept['photo'] : $now['photo'];

			return array(
				'type'   => 'bot',
				'id'     => $id,
				'name'   => '' !== $name ? $name : $now['name'],
				'avatar' => $photo,
				'title'  => '',
			);
		}

		return array(
			'type'   => 'system',
			'id'     => 0,
			'name'   => '',
			'avatar' => '',
			'title'  => '',
		);
	}

	public static function clean( string $text ): string {
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$text = wp_check_invalid_utf8( $text );
		$text = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $text );

		return trim( mb_substr( (string) $text, 0, self::MAX_LENGTH ) );
	}

	public static function find_sent( int $conversation, string $client_id, string $event_id = '' ): ?array {
		global $wpdb;

		$table     = Evo_Support_Schema::table( 'messages' );
		$client_id = self::page_id( $client_id );
		$event_id  = self::page_id( $event_id );

		if ( '' !== $client_id ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE conversation = %d AND client_id = %s LIMIT 1", $table, $conversation, $client_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $row ) {
				return self::typed( $row );
			}
		}

		if ( '' !== $event_id ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE event_id = %s LIMIT 1", $table, $event_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $row ) {
				return self::typed( $row );
			}
		}

		return null;
	}

	private static function typed( array $row ): array {
		foreach ( array( 'id', 'conversation', 'author' ) as $key ) {
			$row[ $key ] = (int) $row[ $key ];
		}

		$row['client_id'] = (string) $row['client_id'];
		$row['event_id']  = (string) $row['event_id'];

		$text = Evo_Support_Stored::read_or_null( (string) $row['text'], self::context( $row['conversation'] ) );
		$meta = Evo_Support_Stored::read_meta( (string) $row['kind'], (string) $row['meta'], $row['conversation'] );

		$row['text'] = null === $text ? Evo_Support_Stored::unreadable() : (string) $text;
		$row['meta'] = is_array( $meta ) ? $meta : array();
		if ( null === $text || null === $meta ) {
			$row['unreadable'] = true;
		}

		return $row;
	}

	public static function from_row( array $row ): array {
		return self::typed( $row );
	}

	public static function context( int $conversation ): string {
		return Evo_Support_Stored::context( 'message:' . $conversation );
	}
}
