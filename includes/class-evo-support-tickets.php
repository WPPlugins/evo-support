<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Tickets {

	const KIND = 'ticket';

	const NEXT = 'evo_support_ticket_next';

	const COUNTER = 'ticket';

	const LAST = 'evo_support_tickets_minute';

	const FILTERS = array( 'open', 'mine', 'waiting', 'solved', 'ai' );

	const SORTS = array( 'due', 'priority', 'newest', 'oldest', 'wait' );

	const PRIORITIES = array( 'normal', 'high', 'urgent' );

	const SOURCES = array( 'chat', 'email', 'form', 'team' );

	const THEN = array( 'open', 'wait', 'snooze', 'solve' );

	const LEFT_AFTER = 600;

	const BATCH = 25;

	const SUBJECT_WORDS = 60;

	public static function init(): void {
		add_action( 'evo_support_minute', array( __CLASS__, 'minute' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 20, 2 );
	}

	public static function uninstall(): void {
		delete_option( self::NEXT );
		delete_option( self::LAST );
	}

	public static function is_ticket( ?array $row ): bool {
		return null !== $row && self::KIND === ( $row['kind'] ?? 'chat' );
	}

	private static function seed(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (name, value) VALUES (%s, %d)', Evo_Support_Schema::counters(), self::COUNTER, max( 1, (int) get_option( self::NEXT, 1 ) ) ) );
	}

	public static function adopt_number(): void {
		self::seed();
	}

	public static function next_number(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$next = $wpdb->get_var( $wpdb->prepare( 'SELECT value FROM %i WHERE name = %s', Evo_Support_Schema::counters(), self::COUNTER ) );

		return null === $next ? max( 1, (int) get_option( self::NEXT, 1 ) ) : max( 1, (int) $next );
	}

	public static function id_of_number( int $number ): int {
		global $wpdb;

		if ( $number <= 0 ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE kind = %s AND number = %d AND status <> 'held' ORDER BY id DESC LIMIT 1", Evo_Support_Schema::table( 'conversations' ), self::KIND, $number ) );
	}

	public static function take_number(): int {
		global $wpdb;

		self::seed();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET value = LAST_INSERT_ID( GREATEST( value, 1 ) + 1 ) WHERE name = %s', Evo_Support_Schema::counters(), self::COUNTER ) );
		$next = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' );
		// phpcs:enable

		return max( 1, $next - 1 );
	}

	public static function raise_next( int $number ): int {
		global $wpdb;

		self::seed();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET value = GREATEST( value, %d ) WHERE name = %s', Evo_Support_Schema::counters(), $number, self::COUNTER ) );

		return self::next_number();
	}

	public static function state( array $row ): string {
		if ( 'closed' === $row['status'] || ( in_array( $row['status'], array( Evo_Support_Conversations::DELETED, Evo_Support_Conversations::SPAM ), true ) && ! empty( $row['closed_at'] ) ) ) {
			return 'solved';
		}
		if ( ! empty( $row['snoozed_until'] ) ) {
			return 'snoozed';
		}

		return 'visitor' === $row['waiting'] ? 'waiting' : 'open';
	}

	public static function request_state( array $row ): string {
		if ( ! self::is_ticket( $row ) ) {
			return '';
		}

		$state = self::state( $row );

		return 'solved' === $state ? 'solved' : ( 'waiting' === $state ? 'you' : 'team' );
	}

	public static function priority_name( int $priority ): string {
		return self::PRIORITIES[ $priority ] ?? 'normal';
	}

	public static function priority_value( $name ): int {
		$found = array_search( (string) $name, self::PRIORITIES, true );

		return false === $found ? 0 : (int) $found;
	}

	public static function present_for_team( array $row ): ?array {
		if ( ! self::is_ticket( $row ) ) {
			return null;
		}

		$state = self::state( $row );
		$due   = Evo_Support_Time::ms( $row['due_at'] ?? null );
		$since = Evo_Support_Time::ms( $row['waiting_since'] ?? null );
		$solve = (string) Evo_Support_Settings::get( 'solveAfter' );

		return array(
			'state'        => $state,
			'priority'     => self::priority_name( (int) $row['priority'] ),
			'dueAt'        => $due,
			'snoozedUntil' => Evo_Support_Time::ms( $row['snoozed_until'] ?? null ),
			'openedAt'     => Evo_Support_Time::ms( $row['ticket_at'] ?? $row['created_at'] ),
			'waitingSince' => $since,
			'remindedAt'   => Evo_Support_Time::ms( $row['reminded_at'] ?? null ),
			'solvesAt'     => 'waiting' === $state && $since > 0 && 'never' !== $solve ? $since + (int) $solve * DAY_IN_SECONDS * 1000 : 0,
			'source'       => (string) $row['source'],
			'sourceKey'    => (string) $row['source_key'],
			'origin'       => self::origin( $row ),
			'ai'           => in_array( (string) $row['source'], array( 'email', 'form' ), true ) && class_exists( 'Evo_Support_Fast_Replies' ) ? Evo_Support_Fast_Replies::outcome( (int) $row['id'] ) : null,
		);
	}

	private static function origin( array $row ): array {
		$line = Evo_Support_Messages::last_event( (int) $row['id'], 'chat' === $row['source'] ? 'ticket' : 'ticket_opened' );
		$meta = $line ? $line['meta'] : array();
		$by   = (int) ( $meta['by'] ?? 0 );

		return array(
			'byName' => $by > 0 ? (string) Evo_Support_Team::profile( $by )['name'] : '',
			'to'     => (string) ( $meta['to'] ?? '' ),
			'form'   => (string) ( $meta['form'] ?? '' ),
			'page'   => (string) ( $meta['page'] ?? '' ),
		);
	}

	public static function normal_seconds(): int {
		if ( ! Evo_Support_Scope::get( 'dueOn', 0 ) || ! preg_match( '/^(\d+)([dh])$/', (string) Evo_Support_Scope::get( 'dueNormal', 0 ), $m ) ) {
			return 0;
		}

		return (int) $m[1] * ( 'd' === $m[2] ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
	}

	public static function chat_due( array $row, bool $online ): int {
		$since = (int) ( Evo_Support_Time::ms( $row['waiting_since'] ?? null ) / 1000 ) ?: (int) ( Evo_Support_Time::ms( $row['updated_at'] ?? null ) / 1000 );
		if ( self::is_ticket( $row ) || $online || 'open' !== $row['status'] || 'visitor' === $row['waiting'] || $since <= 0 ) {
			return 0;
		}
		$due = self::due( $since, 0, (int) ( $row['department'] ?? 0 ) );

		return null === $due ? 0 : $due * 1000;
	}

	public static function due( int $since, int $priority, int $department = 0 ): ?int {
		if ( ! Evo_Support_Scope::get( 'dueOn', $department ) ) {
			return null;
		}

		$keys = array( 'dueNormal', 'dueHigh', 'dueUrgent' );
		$time = (string) Evo_Support_Scope::get( $keys[ $priority ] ?? 'dueNormal', $department );
		if ( ! preg_match( '/^(\d+)([dh])$/', $time, $m ) ) {
			return null;
		}

		$amount = (int) $m[1];
		$inside = Evo_Support_Scope::get( 'dueHours', $department ) && Evo_Support_Hours::on( $department );

		if ( 'd' === $m[2] ) {
			return $inside ? self::working_days( $since, $amount, $department ) : $since + $amount * DAY_IN_SECONDS;
		}

		return $inside ? self::working_minutes( $since, $amount * 60, $department ) : $since + $amount * HOUR_IN_SECONDS;
	}

	private static function working_minutes( int $since, int $minutes, int $department = 0 ): ?int {
		$seconds = $minutes * 60;
		$zone    = wp_timezone();
		$date    = ( new DateTimeImmutable( '@' . $since ) )->setTimezone( $zone );

		for ( $i = 0; $i < 370; $i++ ) {
			$span = Evo_Support_Hours::span( $date->modify( '+' . $i . ' days' ), $department );
			if ( ! $span || $span['to'] <= $since ) {
				continue;
			}

			$start = max( $span['from'], $since );
			$left  = $span['to'] - $start;
			if ( $seconds <= $left ) {
				return $start + $seconds;
			}
			$seconds -= $left;
		}

		return null;
	}

	private static function working_days( int $since, int $days, int $department = 0 ): ?int {
		$zone  = wp_timezone();
		$date  = ( new DateTimeImmutable( '@' . $since ) )->setTimezone( $zone );
		$first = null;

		for ( $i = 0; $i < 370 && null === $first; $i++ ) {
			$span = Evo_Support_Hours::span( $date->modify( '+' . $i . ' days' ), $department );
			if ( $span && $span['to'] > $since ) {
				$first = $i;
				$at    = max( $since, $span['from'] );
			}
		}
		if ( null === $first ) {
			return null;
		}

		$clock = ( new DateTimeImmutable( '@' . $at ) )->setTimezone( $zone );
		$seen  = 0;
		for ( $i = $first + 1; $i < 740; $i++ ) {
			$day  = $date->modify( '+' . $i . ' days' );
			$span = Evo_Support_Hours::span( $day, $department );
			if ( ! $span ) {
				continue;
			}
			if ( ++$seen === $days ) {
				$same = $day->setTime( (int) $clock->format( 'G' ), (int) $clock->format( 'i' ) )->getTimestamp();

				return max( $span['from'], min( $span['to'], $same ) );
			}
		}

		return null;
	}

	private static function on_team( int $priority, ?int $now = null, int $department = 0 ): array {
		$now = $now ?? time();
		$due = self::due( $now, $priority, $department );

		return array(
			'waiting'       => 'team',
			'waiting_since' => Evo_Support_Time::mysql( $now ),
			'due_at'        => null === $due ? null : Evo_Support_Time::mysql( $due ),
			'overdue_at'    => null,
			'snoozed_until' => null,
		);
	}

	private static function on_visitor(): array {
		return array(
			'waiting'       => 'visitor',
			'waiting_since' => Evo_Support_Time::now(),
			'due_at'        => null,
			'overdue_at'    => null,
			'snoozed_until' => null,
		);
	}

	private static function on_date( int $until ): array {
		return array(
			'snoozed_until' => Evo_Support_Time::mysql( $until ),
			'due_at'        => null,
			'overdue_at'    => null,
		);
	}

	public static function after_message( array $conversation, array $message, array $fields ): array {
		if ( ! self::is_ticket( $conversation ) ) {
			return $fields;
		}

		$state      = self::state( $conversation );
		$priority   = (int) $conversation['priority'];
		$department = (int) ( $conversation['department'] ?? 0 );

		if ( 'visitor' === $message['author_type'] ) {
			return array_merge( $fields, 'open' === $state ? array( 'waiting' => 'team' ) : self::on_team( $priority, null, $department ) );
		}

		if ( 'team' === $message['author_type'] ) {
			if ( 'open' === ( $message['meta']['then'] ?? '' ) ) {
				return array_merge( $fields, 'open' === $state ? array( 'waiting' => 'team' ) : self::on_team( $priority, null, $department ) );
			}

			return array_merge( $fields, self::on_visitor() );
		}

		unset( $fields['waiting'] );

		return $fields;
	}

	public static function subject_of( array $row ): string {
		global $wpdb;

		if ( '' !== trim( (string) $row['subject'] ) ) {
			return (string) $row['subject'];
		}

		$table = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$first = (string) $wpdb->get_var( $wpdb->prepare( "SELECT text FROM %i WHERE conversation = %d AND author_type = 'visitor' AND kind IN ('text','email','form') AND text <> '' ORDER BY id ASC LIMIT 1", $table, (int) $row['id'] ) );
		$first = (string) Evo_Support_Stored::read( $first, Evo_Support_Messages::context( (int) $row['id'] ) );
		$line  = trim( (string) preg_split( '/[\n.!?]/u', trim( $first ) )[0] );

		if ( mb_strlen( $line ) <= self::SUBJECT_WORDS ) {
			return $line;
		}

		$cut = mb_substr( $line, 0, self::SUBJECT_WORDS );
		$end = mb_strrpos( $cut, ' ' );

		return false === $end ? $cut : mb_substr( $cut, 0, $end );
	}

	public static function make( int $id, array $args ) {
		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( self::is_ticket( $row ) ) {
			return new WP_Error( 'evo_support_is_ticket', __( 'This chat is a ticket already.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$then  = in_array( $args['then'] ?? '', array( 'open', 'wait', 'snooze' ), true ) ? (string) $args['then'] : 'open';
		$until = (int) ( $args['until'] ?? 0 );
		if ( 'snooze' === $then && $until <= time() ) {
			return new WP_Error( 'evo_support_snooze', __( 'Pick a date to come back on, after today.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$by       = (int) ( $args['by'] ?? 0 );
		$priority = self::priority_value( $args['priority'] ?? 'normal' );
		$subject  = mb_substr( sanitize_text_field( (string) ( $args['subject'] ?? '' ) ), 0, 255 );
		$number   = self::take_number();
		$now      = time();
		$fields   = array(
			'kind'       => self::KIND,
			'number'     => $number,
			'priority'   => $priority,
			'ticket_at'  => Evo_Support_Time::mysql( $now ),
			'subject'    => '' !== $subject ? $subject : self::subject_of( $row ),
			'updated_at' => $row['updated_at'],
		);

		$fields += 'wait' === $then ? self::on_visitor() : ( 'snooze' === $then ? self::on_date( $until ) : self::on_team( $priority, $now, (int) $row['department'] ) );

		if ( 'closed' === $row['status'] ) {
			$fields += array(
				'status'    => 'open',
				'closed_at' => null,
				'closed_by' => 0,
			);
		}

		Evo_Support_Conversations::update( $id, $fields );

		if ( isset( $args['assigned'] ) && (int) $args['assigned'] !== (int) $row['assigned'] ) {
			Evo_Support_Conversations::assign( $id, (int) $args['assigned'], $by );
		}

		$visitor = Evo_Support_Visitors::find( (int) $row['visitor'] );
		$tell    = ! empty( $args['tell'] );
		$email   = $visitor ? (string) $visitor['email'] : '';

		Evo_Support_Messages::event(
			$id,
			'ticket',
			array(
				'by'       => $by,
				'number'   => $number,
				'priority' => self::priority_name( $priority ),
				'then'     => $then,
				'until'    => 'snooze' === $then ? $until * 1000 : 0,
				'told'     => $tell,
				'email'    => $tell ? $email : '',
				'site'     => $by <= 0,
			)
		);

		Evo_Support_Conversations::announce( $id, 'ticket' );
		Evo_Support_Mailbox::schedule();

		$made = Evo_Support_Conversations::find( $id );

		if ( $tell && Evo_Support_Settings::get( 'emailTold' ) && $visitor && '' !== $email && ! Evo_Support_Visitors::is_online( $visitor ) ) {
			Evo_Support_Ticket_Mail::told( $made, $visitor );
		}

		do_action( 'evo_support_ticket_opened', $made, $by );

		return $made;
	}

	public static function open( array $args ) {
		$source = in_array( $args['source'] ?? '', self::SOURCES, true ) ? (string) $args['source'] : 'team';
		$by     = (int) ( $args['by'] ?? 0 );

		$visitor = isset( $args['visitor'] ) ? Evo_Support_Visitors::find( (int) $args['visitor'] ) : Evo_Support_Visitors::for_address( (string) ( $args['email'] ?? '' ), (string) ( $args['name'] ?? '' ) );
		if ( ! $visitor ) {
			return new WP_Error( 'evo_support_email', __( 'Check the email address.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$text = Evo_Support_Messages::clean( (string) ( $args['text'] ?? '' ) );
		$meta = isset( $args['meta'] ) && is_array( $args['meta'] ) ? $args['meta'] : array();
		if ( '' === $text && empty( $meta['files'] ) && empty( $meta['form'] ) ) {
			return new WP_Error( 'evo_support_empty', __( 'The message is empty.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$client_id = (string) ( $args['client_id'] ?? '' );
		$first     = Evo_Support_Conversations::started_by( (int) $visitor['id'], $client_id );
		if ( $first ) {
			return self::opened_before( $first, $client_id );
		}

		$subject  = trim( sanitize_text_field( (string) ( $args['subject'] ?? '' ) ) );
		$assigned = isset( $args['assigned'] ) ? absint( $args['assigned'] ) : 0;
		if ( $assigned > 0 && ! Evo_Support_Team::is_member( $assigned ) ) {
			$assigned = 0;
		}
		$priority = self::priority_value( $args['priority'] ?? 'normal' );
		$number   = self::take_number();

		$extra = (array) apply_filters( 'evo_support_ticket_fields', array(), $args );

		$route = array();
		if ( isset( $args['website'] ) && '' !== (string) $args['website'] ) {
			$route['website'] = sanitize_key( (string) $args['website'] );
		}
		if ( ! empty( $args['address_department'] ) ) {
			$route['address_department'] = absint( $args['address_department'] );
		}
		if ( ! empty( $args['mail_address'] ) && Evo_Support_Schema::has_step( Evo_Support_Addresses::STEP ) ) {
			$extra['mail_address'] = absint( $args['mail_address'] );
		}

		$id = Evo_Support_Conversations::create(
			(int) $visitor['id'],
			$route + array(
				'subject'    => '' !== $subject ? $subject : self::first_words( $text ),
				'assigned'   => $assigned,
				'page_url'   => (string) ( $args['page_url'] ?? '' ),
				'page_title' => (string) ( $args['page_title'] ?? '' ),
				'ticket'     => $extra + array(
					'kind'       => self::KIND,
					'source'     => $source,
					'source_key' => substr( sanitize_key( (string) ( $args['source_key'] ?? '' ) ), 0, 64 ),
					'number'     => $number,
					'priority'   => $priority,
					'ticket_at'  => Evo_Support_Time::now(),
					'channel'    => 'email' === $source ? 'email' : 'chat',
				) + self::on_team( $priority ),
				'client_id'  => $client_id,
			)
		);
		if ( $id <= 0 ) {
			$first = Evo_Support_Conversations::started_by( (int) $visitor['id'], $client_id );
			return $first ? self::opened_before( $first, $client_id ) : new WP_Error( 'evo_support_not_saved', __( 'The ticket could not be saved. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		$made = Evo_Support_Conversations::find( $id );
		$in   = $made ? (int) $made['department'] : 0;
		if ( $in > 0 && ( Evo_Support_Scope::department_sets( $in, 'due' ) || Evo_Support_Scope::department_sets( $in, 'hours' ) ) ) {
			$since = (int) ( Evo_Support_Time::ms( (string) $made['waiting_since'] ) / 1000 );
			$due   = self::due( $since > 0 ? $since : time(), $priority, $in );
			Evo_Support_Conversations::update( $id, array( 'due_at' => null === $due ? null : Evo_Support_Time::mysql( $due ) ) );
		}

		$line = array(
			'source' => $source,
			'number' => $number,
		);
		if ( 'email' === $source ) {
			$line['to'] = (string) ( $args['to'] ?? Evo_Support_Settings::get( 'replyAddress' ) );
		}
		if ( 'form' === $source ) {
			$line['form'] = (string) ( $meta['form']['name'] ?? '' );
			$line['page'] = (string) ( $meta['form']['page'] ?? '' );
		}
		if ( 'team' === $source ) {
			$line['by'] = $by;
		}
		Evo_Support_Messages::event( $id, 'ticket_opened', $line );

		if ( 'team' === $source ) {
			$then   = in_array( $args['then'] ?? '', array( 'wait', 'open', 'solve' ), true ) ? (string) $args['then'] : 'wait';
			$result = Evo_Support_Chat::team_writes(
				$by,
				$id,
				array(
					'text'      => $text,
					'meta'      => array_merge( $meta, array( 'then' => $then ) ),
					'client_id' => (string) ( $args['client_id'] ?? '' ),
					'take'      => $assigned > 0,
				)
			);
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$message = $result['message'];
		} else {
			$kind = 'form' === $source ? 'form' : ( 'email' === $source ? 'email' : 'text' );
			if ( 'email' === $source ) {
				$meta['via'] = 'email';
			}
			$message = Evo_Support_Messages::add(
				$id,
				array_filter(
					array(
						'author_type' => 'visitor',
						'author'      => (int) $visitor['id'],
						'kind'        => $kind,
						'text'        => $text,
						'meta'        => $meta,
						'client_id'   => (string) ( $args['client_id'] ?? '' ),
						'created_at'  => (string) ( $args['created_at'] ?? '' ),
					),
					static function ( $value ) {
						return '' !== $value;
					}
				)
			);
			if ( is_wp_error( $message ) ) {
				return $message;
			}
			if ( '' !== (string) ( $args['message_id'] ?? '' ) ) {
				Evo_Support_Mail_Log::add( 'in', 'new', (string) $args['message_id'], $id, (int) $message['id'], (string) $visitor['email'] );
			}
			if ( $assigned > 0 ) {
				$row = Evo_Support_Conversations::find( $id );
				Evo_Support_Messages::event(
					$id,
					'ticket_given',
					array(
						'user'     => $assigned,
						'form'     => (string) ( $meta['form']['name'] ?? '' ),
						'priority' => self::priority_name( $priority ),
						'due'      => Evo_Support_Time::ms( $row['due_at'] ?? null ),
					)
				);
			}
			Evo_Support_Messages::event(
				$id,
				'request',
				array(
					'number' => $number,
					'source' => $source,
				)
			);
		}

		Evo_Support_Mailbox::schedule();
		Evo_Support_Conversations::announce( $id, 'ticket' );

		$row = Evo_Support_Conversations::find( $id );

		do_action( 'evo_support_ticket_opened', $row, $by );

		return array(
			'conversation' => $row,
			'message'      => $message,
		);
	}

	private static function opened_before( array $row, string $client_id ) {
		$message = Evo_Support_Messages::find_sent( (int) $row['id'], $client_id ) ?? Evo_Support_Chat::being_saved( $row, $client_id );
		if ( ! $message ) {
			return new WP_Error( 'evo_support_not_saved', __( 'The ticket could not be saved. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		return array(
			'conversation' => Evo_Support_Conversations::find( (int) $row['id'] ),
			'message'      => $message + array( 'earlier' => true ),
		);
	}

	private static function first_words( string $text ): string {
		$line = trim( (string) preg_split( '/\n/', trim( $text ) )[0] );

		return mb_strlen( $line ) > self::SUBJECT_WORDS ? rtrim( mb_substr( $line, 0, self::SUBJECT_WORDS - 1 ) ) . '…' : $line;
	}

	public static function set_priority( array $row, string $priority, int $by ): void {
		$value = self::priority_value( $priority );
		if ( ! self::is_ticket( $row ) || $value === (int) $row['priority'] ) {
			return;
		}

		$fields = array(
			'priority'   => $value,
			'updated_at' => $row['updated_at'],
		);
		if ( 'open' === self::state( $row ) ) {
			$since               = (int) ( Evo_Support_Time::ms( $row['waiting_since'] ?? $row['ticket_at'] ) / 1000 );
			$due                 = self::due( $since, $value, (int) $row['department'] );
			$fields['due_at']    = null === $due ? null : Evo_Support_Time::mysql( $due );
			$fields['overdue_at'] = null;
		}
		Evo_Support_Conversations::update( (int) $row['id'], $fields );

		Evo_Support_Messages::event(
			(int) $row['id'],
			'ticket_priority',
			array(
				'by'       => $by,
				'priority' => self::priority_name( $value ),
				'due'      => isset( $fields['due_at'] ) ? Evo_Support_Time::ms( $fields['due_at'] ) : 0,
			)
		);
		Evo_Support_Conversations::announce( (int) $row['id'], 'priority' );
	}

	const TAGS_IN_USE = 50;

	public static function set_tags( array $row, array $tags, int $by ): array {
		$was = Evo_Support_Tags::of( $row );
		if ( ! Evo_Support_Schema::has_step( Evo_Support_Schema::FORMS_PART ) ) {
			return $was;
		}

		$now    = Evo_Support_Tags::clean( $tags );
		$lower  = static function ( array $list ): array {
			return array_map( 'mb_strtolower', $list );
		};
		$added  = array_values(
			array_filter(
				$now,
				static function ( $tag ) use ( $was, $lower ) {
					return ! in_array( mb_strtolower( $tag ), $lower( $was ), true );
				}
			)
		);
		$gone   = array_values(
			array_filter(
				$was,
				static function ( $tag ) use ( $now, $lower ) {
					return ! in_array( mb_strtolower( $tag ), $lower( $now ), true );
				}
			)
		);
		$column = Evo_Support_Tags::column( $now );
		if ( $column === (string) ( $row['tags'] ?? '' ) ) {
			return $now;
		}

		Evo_Support_Conversations::update(
			(int) $row['id'],
			array(
				'tags'       => $column,
				'updated_at' => $row['updated_at'],
			)
		);
		if ( $added || $gone ) {
			Evo_Support_Messages::event(
				(int) $row['id'],
				'tags_changed',
				array(
					'by'      => $by,
					'added'   => $added,
					'removed' => $gone,
				)
			);
		}
		Evo_Support_Conversations::announce_to_team( (int) $row['id'], 'tags' );

		return $now;
	}

	public static function tags_in_use(): array {
		global $wpdb;

		if ( ! Evo_Support_Schema::has_step( Evo_Support_Schema::FORMS_PART ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$columns = (array) $wpdb->get_col( $wpdb->prepare( "SELECT tags FROM %i WHERE tags <> '' ORDER BY id DESC LIMIT 1000", $table ) );
		$count   = array();
		$name    = array();
		foreach ( $columns as $column ) {
			foreach ( Evo_Support_Tags::of( array( 'tags' => $column ) ) as $tag ) {
				$key           = mb_strtolower( $tag );
				$count[ $key ] = ( $count[ $key ] ?? 0 ) + 1;
				$name[ $key ] = $tag;
			}
		}
		uksort(
			$count,
			static function ( $a, $b ) use ( $count ) {
				return $count[ $b ] <=> $count[ $a ] ?: strcmp( (string) $a, (string) $b );
			}
		);

		return array_slice(
			array_map(
				static function ( $key ) use ( $name ) {
					return $name[ $key ];
				},
				array_keys( $count )
			),
			0,
			self::TAGS_IN_USE
		);
	}

	public static function snooze( array $row, int $until, int $by ) {
		if ( ! self::is_ticket( $row ) || 'closed' === $row['status'] ) {
			return new WP_Error( 'evo_support_snooze', __( 'Only an open ticket can be snoozed.', 'evo-support' ), array( 'status' => 409 ) );
		}
		if ( $until <= time() ) {
			return new WP_Error( 'evo_support_snooze', __( 'Pick a date to come back on, after today.', 'evo-support' ), array( 'status' => 400 ) );
		}

		Evo_Support_Conversations::update( (int) $row['id'], self::on_date( $until ) + array( 'updated_at' => $row['updated_at'] ) );
		Evo_Support_Messages::event(
			(int) $row['id'],
			'ticket_snoozed',
			array(
				'by'    => $by,
				'until' => $until * 1000,
			)
		);
		Evo_Support_Conversations::announce( (int) $row['id'], 'snoozed' );
		Evo_Support_Mailbox::schedule();

		return true;
	}

	public static function set_state( array $row, string $state, int $by ) {
		if ( ! in_array( $state, array( 'open', 'waiting' ), true ) ) {
			return new WP_Error( 'evo_support_state', __( 'A ticket is set Open or Waiting here.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( ! self::is_ticket( $row ) || 'closed' === $row['status'] ) {
			return new WP_Error( 'evo_support_state', __( 'Only an open ticket can be set Open or Waiting.', 'evo-support' ), array( 'status' => 409 ) );
		}
		if ( self::state( $row ) === $state ) {
			return true;
		}

		$fields = 'open' === $state ? self::on_team( (int) $row['priority'], null, (int) ( $row['department'] ?? 0 ) ) : self::on_visitor();
		Evo_Support_Conversations::update( (int) $row['id'], $fields + array( 'updated_at' => $row['updated_at'] ) );
		Evo_Support_Messages::event(
			(int) $row['id'],
			'ticket_state',
			array(
				'by'    => $by,
				'state' => $state,
			)
		);
		Evo_Support_Conversations::announce( (int) $row['id'], 'state' );

		return true;
	}

	public static function reopened( array $row, array $fields ): array {
		return array_merge( $fields, self::on_team( (int) $row['priority'], null, (int) $row['department'] ) );
	}

	public static function moved( array $row, int $to ): array {
		if ( ! self::is_ticket( $row ) || 'open' !== self::state( $row ) ) {
			return array();
		}

		$since = (int) ( Evo_Support_Time::ms( $row['waiting_since'] ?? $row['ticket_at'] ) / 1000 );
		$due   = self::due( $since > 0 ? $since : time(), (int) $row['priority'], $to );

		return array(
			'due_at'     => null === $due ? null : Evo_Support_Time::mysql( $due ),
			'overdue_at' => null,
		);
	}

	public static function wake( array $row ): void {
		Evo_Support_Conversations::update( (int) $row['id'], self::on_team( (int) $row['priority'], null, (int) $row['department'] ) );
		Evo_Support_Messages::event( (int) $row['id'], 'ticket_woke' );
		Evo_Support_Conversations::announce( (int) $row['id'], 'woke' );
	}

	public static function solve( int $id, int $by, array $how = array() ): void {
		Evo_Support_Conversations::close( $id, $by, $how );
	}

	public static function last_email_goes( array $row ): bool {
		if ( ! Evo_Support_Settings::get( 'emailSolved' ) ) {
			return false;
		}

		$visitor = Evo_Support_Visitors::find( (int) $row['visitor'] );

		return $visitor && '' !== $visitor['email'] && 'bounced' !== $visitor['email_state'] && Evo_Support_Settings::get( 'emailVisitors' ) && Evo_Support_Settings::get( 'rating' ) && '' === $row['rating'] && ! Evo_Support_Visitors::is_online( $visitor );
	}

	public static function replied( array $conversation, array $message, string $then, int $by ): void {
		$id = (int) $conversation['id'];

		Evo_Support_Messages::event(
			$id,
			'ticket_sent',
			array(
				'by'   => $by,
				'then' => $then,
				'via'  => (string) ( $message['meta']['via'] ?? 'chat' ),
			)
		);

		if ( 'solve' === $then ) {
			self::solve( $id, $by, array( 'quiet' => true ) );
		} else {
			Evo_Support_Conversations::announce( $id, 'answered' );
		}
	}

	public static function any_open(): bool {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );

		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE status = 'open' LIMIT 1", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function minute_due( ?int $now = null ): bool {
		return ( $now ?? time() ) - (int) get_option( self::LAST, 0 ) >= Evo_Support_Mailbox::EVERY - 5;
	}

	public static function minute( $now = null ): void {
		$now = is_int( $now ) ? $now : time();
		update_option( self::LAST, $now, false );

		self::wake_snoozed( $now );
		self::mark_overdue( $now );
		self::remind( $now );
		self::solve_waited( $now );
		self::left_chats( $now );
		Evo_Support_Conversations::close_unreachable( $now );
	}

	private static function rows( $ids ): array {
		return array_values( array_filter( array_map( array( 'Evo_Support_Conversations', 'find' ), array_map( 'intval', (array) $ids ) ) ) );
	}

	private static function wake_snoozed( int $now ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i c WHERE c.kind = 'ticket' AND c.status = 'open' AND c.snoozed_until IS NOT NULL AND c.snoozed_until <= %s ORDER BY c.id ASC LIMIT %d", Evo_Support_Schema::table( 'conversations' ), Evo_Support_Time::mysql( $now ), self::BATCH ) );
		foreach ( self::rows( $ids ) as $row ) {
			self::wake( $row );
		}
	}

	private static function mark_overdue( int $now ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i c WHERE c.kind = 'ticket' AND c.status = 'open' AND c.overdue_at IS NULL AND c.due_at IS NOT NULL AND c.due_at <= %s ORDER BY c.id ASC LIMIT %d", Evo_Support_Schema::table( 'conversations' ), Evo_Support_Time::mysql( $now ), self::BATCH ) );
		foreach ( self::rows( $ids ) as $row ) {
			Evo_Support_Conversations::update(
				(int) $row['id'],
				array(
					'overdue_at' => Evo_Support_Time::mysql( $now ),
					'updated_at' => $row['updated_at'],
				)
			);
			if ( Evo_Support_Settings::get( 'dueEmail' ) ) {
				Evo_Support_Ticket_Mail::overdue( Evo_Support_Conversations::find( (int) $row['id'] ) );
			}
			Evo_Support_Conversations::announce( (int) $row['id'], 'overdue' );
		}
	}

	private static function remind( int $now ): void {
		$days = (string) Evo_Support_Settings::get( 'remindAfter' );
		if ( 'never' === $days || ! Evo_Support_Settings::get( 'emailVisitors' ) ) {
			return;
		}

		global $wpdb;

		$store         = Evo_Support_Visitors::email_store_table();
		$before        = Evo_Support_Time::mysql( $now - (int) $days * DAY_IN_SECONDS );
		$conversations = Evo_Support_Schema::table( 'conversations' );
		$visitors      = Evo_Support_Schema::table( 'visitors' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( '' === $store ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i c WHERE c.kind = 'ticket' AND c.status = 'open' AND c.waiting = 'visitor' AND c.snoozed_until IS NULL AND c.reminded_at IS NULL AND c.waiting_since <= %s AND EXISTS ( SELECT 1 FROM %i v WHERE v.id = c.visitor AND v.email <> '' AND v.email_state <> 'bounced' ) ORDER BY c.id ASC LIMIT %d", $conversations, $before, $visitors, self::BATCH ) );
		} else {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i c WHERE c.kind = 'ticket' AND c.status = 'open' AND c.waiting = 'visitor' AND c.snoozed_until IS NULL AND c.reminded_at IS NULL AND c.waiting_since <= %s AND EXISTS ( SELECT 1 FROM %i v WHERE v.id = c.visitor AND ( ( v.email <> '' AND v.email_state <> 'bounced' ) OR ( v.visitor_id < 0 AND v.user_id = 0 AND EXISTS ( SELECT 1 FROM %i e WHERE e.number = -v.visitor_id AND e.email <> '' AND e.bounced_at IS NULL ) ) ) ) ORDER BY c.id ASC LIMIT %d", $conversations, $before, $visitors, $store, self::BATCH ) );
		}
		// phpcs:enable
		foreach ( self::rows( $ids ) as $row ) {
			Evo_Support_Conversations::update(
				(int) $row['id'],
				array(
					'reminded_at' => Evo_Support_Time::mysql( $now ),
					'updated_at'  => $row['updated_at'],
				)
			);

			$solve = (string) Evo_Support_Settings::get( 'solveAfter' );
			$since = (int) ( Evo_Support_Time::ms( $row['waiting_since'] ) / 1000 );
			$at    = 'never' === $solve ? 0 : $since + (int) $solve * DAY_IN_SECONDS;

			Evo_Support_Ticket_Mail::reminder( Evo_Support_Conversations::find( (int) $row['id'] ), $at );
			Evo_Support_Messages::event( (int) $row['id'], 'ticket_reminded', array( 'solves' => $at * 1000 ) );
			Evo_Support_Conversations::announce( (int) $row['id'], 'reminded' );
		}
	}

	private static function solve_waited( int $now ): void {
		$days = (string) Evo_Support_Settings::get( 'solveAfter' );
		if ( 'never' === $days ) {
			return;
		}

		global $wpdb;

		$before = Evo_Support_Time::mysql( $now - (int) $days * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i c WHERE c.kind = 'ticket' AND c.status = 'open' AND c.waiting = 'visitor' AND c.snoozed_until IS NULL AND c.waiting_since <= %s ORDER BY c.id ASC LIMIT %d", Evo_Support_Schema::table( 'conversations' ), $before, self::BATCH ) );
		foreach ( self::rows( $ids ) as $row ) {
			self::solve( (int) $row['id'], 0, array( 'waited' => true ) );
		}
	}

	public static function left_chats( int $now ): void {
		if ( ! Evo_Support_Settings::get( 'ticketChats' ) ) {
			return;
		}

		global $wpdb;

		$store         = Evo_Support_Visitors::email_store_table();
		$gone          = Evo_Support_Time::mysql( $now - self::LEFT_AFTER );
		$conversations = Evo_Support_Schema::table( 'conversations' );
		$visitors      = Evo_Support_Schema::table( 'visitors' );
		$visits        = Evo_Support_Browsing::sdk()->table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( '' === $store ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i c WHERE c.kind = 'chat' AND c.status = 'open' AND c.assigned = 0 AND c.waiting = 'team' AND c.last_message > 0 AND c.updated_at <= %s AND EXISTS ( SELECT 1 FROM %i v WHERE v.id = c.visitor AND v.email <> '' AND v.email_state <> 'bounced' AND v.last_seen <= %s AND NOT EXISTS ( SELECT 1 FROM %i w WHERE w.person = IF( v.user_id > 0, v.user_id, v.visitor_id ) AND w.person <> 0 AND w.last_seen > %s ) ) ORDER BY c.id ASC LIMIT %d", $conversations, $gone, $visitors, $gone, $visits, $gone, self::BATCH ) );
		} else {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i c WHERE c.kind = 'chat' AND c.status = 'open' AND c.assigned = 0 AND c.waiting = 'team' AND c.last_message > 0 AND c.updated_at <= %s AND EXISTS ( SELECT 1 FROM %i v WHERE v.id = c.visitor AND ( ( v.email <> '' AND v.email_state <> 'bounced' ) OR ( v.visitor_id < 0 AND v.user_id = 0 AND EXISTS ( SELECT 1 FROM %i e WHERE e.number = -v.visitor_id AND e.email <> '' AND e.bounced_at IS NULL ) ) ) AND v.last_seen <= %s AND NOT EXISTS ( SELECT 1 FROM %i w WHERE w.person = IF( v.user_id > 0, v.user_id, v.visitor_id ) AND w.person <> 0 AND w.last_seen > %s ) ) ORDER BY c.id ASC LIMIT %d", $conversations, $gone, $visitors, $store, $gone, $visits, $gone, self::BATCH ) );
		}
		// phpcs:enable
		$rows = self::rows( $ids );

		foreach ( $rows as $row ) {
			self::make(
				(int) $row['id'],
				array(
					'then' => 'open',
					'tell' => true,
					'by'   => 0,
				)
			);
		}
	}

	public static function order_name( string $sort, string $filter ): string {
		switch ( $sort ) {
			case 'priority':
				return 't_priority';
			case 'newest':
				return 'ticket_new';
			case 'oldest':
				return 't_oldest';
			case 'wait':
				return 'solved' === $filter ? 't_closed' : 't_wait';
			default:
				if ( 'ai' === $filter ) {
					return 'ticket_new';
				}
				return 'solved' === $filter ? 't_closed' : 't_due';
		}
	}

	public static function counts( int $user, $department = '' ): array {
		global $wpdb;

		$shown = Evo_Support_Conversations::departments_of( $department, $user );
		$all   = null === $shown ? 1 : 0;
		$shown = null === $shown ? array( -1 ) : $shown;
		Evo_Support_Schema::ai_column();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT SUM(c.status = 'open' AND c.waiting <> 'visitor' AND c.snoozed_until IS NULL) AS open, SUM(c.status = 'open' AND c.assigned = %d) AS mine, SUM(c.status = 'open' AND (c.waiting = 'visitor' OR c.snoozed_until IS NOT NULL)) AS waiting, SUM(c.status = 'closed') AS solved,"
				. " SUM( c.status IN ('open','closed') AND c.ai_answered = 1 ) AS ai"
				. " FROM %i c WHERE c.kind = 'ticket' AND ( %d = 1 OR c.department IN ("
				. implode( ',', array_fill( 0, count( $shown ), '%d' ) )
				. ') )',
				array_merge( array( $user, Evo_Support_Schema::table( 'conversations' ), $all ), $shown )
			),
			ARRAY_A
		);
		// phpcs:enable

		return array(
			'open'    => (int) ( $row['open'] ?? 0 ),
			'mine'    => (int) ( $row['mine'] ?? 0 ),
			'waiting' => (int) ( $row['waiting'] ?? 0 ),
			'solved'  => (int) ( $row['solved'] ?? 0 ),
			'ai'      => (int) ( $row['ai'] ?? 0 ),
		);
	}

	public static function is_ai_answer( array $message ): bool {
		$author = (string) ( $message['author_type'] ?? '' );
		$kind   = (string) ( $message['kind'] ?? '' );

		return ( 'bot' === $author && 'email' === $kind )
			|| ( 'system' === $author && 'event' === $kind && 'fast_handed' === (string) ( ( (array) ( $message['meta'] ?? array() ) )['type'] ?? '' ) );
	}

	public static function mark_ai_answered( int $conversation ): void {
		global $wpdb;

		Evo_Support_Schema::ai_column();
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET ai_answered = 1 WHERE id = %d AND ai_answered = 0', Evo_Support_Schema::table( 'conversations' ), $conversation ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function fill_ai_answered(): int {
		global $wpdb;

		Evo_Support_Schema::ai_column();
		$conversations = Evo_Support_Schema::table( 'conversations' );
		$messages      = Evo_Support_Schema::table( 'messages' );

		$emails = (int) $wpdb->query( $wpdb->prepare( "UPDATE %i c JOIN ( SELECT DISTINCT conversation FROM %i WHERE kind = 'email' AND author_type = 'bot' ) a ON a.conversation = c.id SET c.ai_answered = 1 WHERE c.ai_answered = 0", $conversations, $messages ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$handed = (int) $wpdb->query( $wpdb->prepare( "UPDATE %i c JOIN ( SELECT DISTINCT conversation FROM %i WHERE kind = 'event' AND author_type = 'system' AND LOCATE( '\"type\":\"fast_handed\"', meta ) > 0 ) a ON a.conversation = c.id SET c.ai_answered = 1 WHERE c.ai_answered = 0", $conversations, $messages ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $emails + $handed;
	}

	public static function any(): bool {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );

		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE kind = 'ticket' LIMIT 1", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function ways(): array {
		return (array) apply_filters(
			'evo_support_ticket_ways',
			array(
				'email' => array(
					'on'      => false,
					'address' => (string) Evo_Support_Settings::get( 'replyAddress' ),
					'url'     => Evo_Support_Mail::settings_url( 'email' ),
				),
				'forms' => array(
					'names' => array(),
					'url'   => Evo_Support_Mail::settings_url( 'forms' ),
				),
			)
		);
	}

	public static function admin_data( $data, $screen ) {
		$data = (array) $data;

		if ( 'inbox' === $screen ) {
			$data['tickets'] = array(
				'any'        => self::any(),
				'due'        => (bool) Evo_Support_Settings::get( 'dueOn' ) || ! empty(
					array_filter(
						Evo_Support_Departments::all(),
						static function ( $department ) {
							return ! empty( $department['own']['due']['on'] );
						}
					)
				),
				'reopenDays' => (string) Evo_Support_Settings::get( 'reopenDays' ),
				'support'    => (string) Evo_Support_Settings::get( 'replyAddress' ),
				'site'       => Evo_Support_Mail::site_name(),
				'ways'       => self::ways(),
				'solvedEmail' => (bool) Evo_Support_Settings::get( 'emailSolved' ) && (bool) Evo_Support_Settings::get( 'emailVisitors' ),
			);
		}

		if ( 'settings' === $screen ) {
			$data['tickets'] = array(
				'ways'        => self::ways(),
				'next'        => self::next_number(),
				'page'        => Evo_Support_Mail::host() . '/' . (string) Evo_Support_Settings::get( 'helpSlug' ) . '/requests/',
				'woocommerce' => class_exists( 'WooCommerce' ),
			);
		}

		return $data;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Tickets', 'init' ) );
