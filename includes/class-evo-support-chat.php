<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Chat {

	const WAIT = 40;

	public static function visitor_writes( array $visitor, int $conversation, array $message, array $start = array() ) {
		$row = $conversation > 0 ? Evo_Support_Conversations::find( $conversation ) : null;

		if ( $conversation > 0 && ( ! $row || ! Evo_Support_Conversations::belongs_to( $row, $visitor ) ) ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$block = Evo_Support_Blocks::holding( $visitor );
		if ( $block ) {
			return Evo_Support_Blocks::hold( $visitor, $row, $block, $message, $start );
		}

		$text = Evo_Support_Messages::clean( (string) ( $message['text'] ?? '' ) );
		if ( '' === $text && empty( $message['meta']['files'] ) ) {
			return new WP_Error( 'evo_support_empty', __( 'The message is empty.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$client_id = (string) ( $message['client_id'] ?? '' );
		$event_id  = (string) ( $message['event_id'] ?? '' );

		$first = Evo_Support_Conversations::started_by( (int) $visitor['id'], $client_id );
		$row   = $first ?? $row;

		$earlier = Evo_Support_Messages::find_sent( $row ? (int) $row['id'] : 0, $client_id, $event_id );
		if ( ! $earlier && $first ) {
			$earlier = self::being_saved( $first, $client_id );
		}
		if ( $earlier ) {
			return Evo_Support_Messages::visitors_own( $earlier, (int) $visitor['id'] ) ? self::written( $earlier ) : Evo_Support_Messages::not_theirs();
		}

		if ( $row && Evo_Support_Conversations::SPAM === $row['status'] ) {
			$saved = Evo_Support_Messages::hold( (int) $row['id'], (int) $visitor['id'], $message );

			return is_wp_error( $saved ) ? $saved : array(
				'conversation' => $row,
				'message'      => $saved,
			);
		}

		if ( $row && 'held' === $row['status'] ) {
			$row = Evo_Support_Conversations::release( $row );
		}
		if ( $row ) {
			$row = Evo_Support_Conversations::back_from_deleted( $row );
		}

		if ( $row ) {
			$after = Evo_Support_Conversations::after_close( $row );

			if ( 'same' === $after ) {
				$member = (int) $row['assigned'];
				$team   = 'team' === Evo_Support_Settings::get( 'reopenTo' ) || ( $member > 0 && ! Evo_Support_Team::is_online( $member ) );
				Evo_Support_Conversations::reopen( $row['id'], 0, $team );
			} elseif ( 'new' === $after ) {
				$row = null;
			}
		}

		if ( ! $row ) {
			$id = Evo_Support_Conversations::create( (int) $visitor['id'], Evo_Support_Forms::before_start( $visitor, $start ) + array( 'client_id' => $client_id ) );
			if ( $id > 0 ) {
				$invited = ! empty( $start['invite'] ) || ! empty( $start['invite_token'] );
				if ( $invited && class_exists( 'Evo_Support_Browsing' ) ) {
					Evo_Support_Browsing::opened( $id, $visitor, (int) ( $start['invite'] ?? 0 ), (string) ( $start['invite_token'] ?? '' ), (string) ( $start['page_title'] ?? '' ) );
				}
				$row = Evo_Support_Conversations::find( $id );
				Evo_Support_Forms::opened_before( $row, $visitor );
				if ( ! empty( $start['person'] ) ) {
					$row = self::to_person( $row );
				}
				if ( ! $invited ) {
					self::away( $row );
				}
			} else {
				$row = Evo_Support_Conversations::started_by( (int) $visitor['id'], $client_id );
				if ( ! $row ) {
					return new WP_Error( 'evo_support_not_saved', __( 'The chat could not be started. Try again.', 'evo-support' ), array( 'status' => 500 ) );
				}
				$earlier = self::being_saved( $row, $client_id );
				if ( $earlier ) {
					return Evo_Support_Messages::visitors_own( $earlier, (int) $visitor['id'] ) ? self::written( $earlier ) : Evo_Support_Messages::not_theirs();
				}
			}
		}

		Evo_Support_Conversations::came_back( $row, $visitor, $client_id );

		$saved = Evo_Support_Messages::add(
			(int) $row['id'],
			array(
				'author_type' => 'visitor',
				'author'      => (int) $visitor['id'],
				'kind'        => empty( $message['meta']['form'] ) ? 'text' : 'form',
				'text'        => $text,
				'meta'        => isset( $message['meta'] ) && is_array( $message['meta'] ) ? $message['meta'] : array(),
				'client_id'   => $client_id,
				'event_id'    => $event_id,
			)
		);

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		if ( ! empty( $saved['earlier'] ) && ! Evo_Support_Messages::visitors_own( $saved, (int) $visitor['id'] ) ) {
			return Evo_Support_Messages::not_theirs();
		}

		Evo_Support_Visitors::seen( (int) $visitor['id'] );

		return self::written( $saved );
	}

	public static function being_saved( array $row, string $client_id ): ?array {
		for ( $try = 0; $try < self::WAIT; $try++ ) {
			usleep( 50000 );

			$saved = Evo_Support_Messages::find_sent( (int) $row['id'], $client_id );
			if ( $saved ) {
				return $saved;
			}
		}

		return null;
	}

	private static function written( array $saved ): array {
		return array(
			'conversation' => Evo_Support_Conversations::find( (int) $saved['conversation'] ),
			'message'      => $saved,
		);
	}

	private static function to_person( array $row ): array {
		if ( ! class_exists( 'Evo_Support_Assistant' ) || ! Evo_Support_Assistant::answers( $row ) ) {
			return $row;
		}

		$user = Evo_Support_Assistant::bring_in( $row );
		Evo_Support_Messages::event( (int) $row['id'], 'handover', array_filter( array( 'user' => $user, 'start' => true ) ) );
		Evo_Support_Conversations::update( (int) $row['id'], Evo_Support_Assistant::handed( $user ) );

		return Evo_Support_Conversations::find( (int) $row['id'] ) ?? $row;
	}

	private static function away( ?array $row ): void {
		$department = (int) ( $row['department'] ?? 0 );
		if ( ! $row || Evo_Support_Hours::team_answers( $department ) ) {
			return;
		}
		if ( class_exists( 'Evo_Support_Assistant' ) && Evo_Support_Assistant::answers( $row ) ) {
			return;
		}

		$back = Evo_Support_Hours::on( $department ) ? Evo_Support_Hours::next( null, $department ) : 0;
		Evo_Support_Messages::event( (int) $row['id'], 'away', $back > 0 ? array( 'back' => $back * 1000 ) : array() );
	}

	const LEFT_WITHIN = 900;
	const LEFT_CHATS  = 20;

	public static function team_left(): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$since = gmdate( 'Y-m-d H:i:s', time() - self::LEFT_WITHIN );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE kind = 'chat' AND status = 'open' AND waiting = 'team' AND updated_at >= %s ORDER BY updated_at DESC LIMIT %d", $table, $since, self::LEFT_CHATS ) );

		foreach ( $ids as $id ) {
			$row = Evo_Support_Conversations::find( (int) $id );
			if ( ! $row || 'chat' !== $row['channel'] || Evo_Support_Websites_Rest::is_test( $row ) ) {
				continue;
			}
			if ( class_exists( 'Evo_Support_Assistant' ) && 0 === (int) $row['assigned'] && empty( $row['asked_at'] ) && Evo_Support_Assistant::covers( $row ) ) {
				continue;
			}

			$said = Evo_Support_Messages::last_event( (int) $id, 'away' );
			if ( $said && ! self::team_wrote_after( (int) $id, (int) $said['id'] ) ) {
				continue;
			}

			self::away( $row );
		}
	}

	private static function team_wrote_after( int $conversation, int $after ): bool {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE conversation = %d AND id > %d AND author_type = 'team' AND kind IN ('text','email')", $table, $conversation, $after ) ) > 0;
	}

	public static function team_writes( int $user, int $conversation, array $message ) {
		$row = Evo_Support_Conversations::find( $conversation );
		if ( ! $row || 'held' === $row['status'] ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( Evo_Support_Conversations::SPAM === $row['status'] ) {
			return new WP_Error( 'evo_support_spam', __( 'This is in Spam. Press Not spam to answer it.', 'evo-support' ), array( 'status' => 409 ) );
		}
		$row = Evo_Support_Conversations::back_from_deleted( $row );

		$client_id = (string) ( $message['client_id'] ?? '' );
		$earlier   = Evo_Support_Messages::find_sent( $conversation, $client_id );
		if ( $earlier ) {
			return self::written( $earlier );
		}

		$kind = 'note' === ( $message['kind'] ?? 'text' ) ? 'note' : 'text';
		$meta = isset( $message['meta'] ) && is_array( $message['meta'] ) ? $message['meta'] : array();
		unset( $meta['as'] );

		if ( 'text' === $kind && Evo_Support_Identities::any() ) {
			$as = Evo_Support_Identities::for_reply( $user, $row, $message['as'] ?? null );
			if ( is_wp_error( $as ) ) {
				return $as;
			}
			$meta['as'] = $as > 0 ? Evo_Support_Identities::kept( $as ) : 0;
			Evo_Support_Identities::replied( $conversation, $user, $as );
		}

		if ( 'text' === $kind && Evo_Support_Blocks::of_visitor( Evo_Support_Visitors::find( (int) $row['visitor'] ) ) ) {
			return new WP_Error( 'evo_support_blocked', __( 'This visitor is blocked.', 'evo-support' ), array( 'status' => 409 ) );
		}

		if ( 'text' === $kind && 'closed' === $row['status'] ) {
			Evo_Support_Conversations::reopen( $conversation, $user );
		}

		$ticket = Evo_Support_Tickets::is_ticket( $row ) && 'text' === $kind;
		$then   = (string) ( $meta['then'] ?? '' );
		unset( $meta['then'] );
		if ( $ticket ) {
			$then         = in_array( $then, array( 'wait', 'open', 'solve' ), true ) ? $then : 'wait';
			$meta['then'] = $then;
		}

		if ( 'text' === $kind ) {
			$visitor     = Evo_Support_Visitors::find( (int) $row['visitor'] );
			$meta['via'] = self::via( $visitor );
			if ( 'email' === $meta['via'] && 'email' !== $row['channel'] ) {
				Evo_Support_Messages::event( $conversation, 'email_sent', array( 'away' => Evo_Support_Mail::team_was_emailed( $conversation ) ), Evo_Support_Messages::line_id( $client_id, 'email_sent' ) );
			}
			Evo_Support_Conversations::update( $conversation, array( 'channel' => 'email' === $meta['via'] ? 'email' : 'chat' ) );
		}
		if ( 'email' !== ( $meta['via'] ?? '' ) ) {
			unset( $meta['cc'], $meta['bcc'] );
		}

		$saved = Evo_Support_Messages::add(
			$conversation,
			array(
				'author_type' => 'team',
				'author'      => $user,
				'kind'        => $kind,
				'text'        => (string) ( $message['text'] ?? '' ),
				'meta'        => $meta,
				'client_id'   => $client_id,
				'take'        => ! isset( $message['take'] ) || false !== $message['take'],
			)
		);

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		if ( $ticket && empty( $saved['earlier'] ) ) {
			Evo_Support_Tickets::replied( $row, $saved, $then, $user );
		}

		return self::written( $saved );
	}

	public static function via( ?array $visitor ): string {
		if ( ! $visitor || Evo_Support_Visitors::is_online( $visitor ) ) {
			return 'chat';
		}

		if ( '' !== $visitor['email'] && Evo_Support_Settings::get( 'emailVisitors' ) ) {
			return 'email';
		}

		return 'later';
	}

	public static function typing( int $conversation, string $who, bool $on, bool $note = false, string $status = '' ): void {
		if ( 'bot' !== $who ) {
			do_action( 'evo_support_person_typing', $conversation, $who, $on, $note );
			return;
		}

		self::tell_typing( $conversation, $who, $on, $note, $status );
	}

	public static function tell_typing( int $conversation, string $who, bool $on, bool $note = false, string $status = '' ): void {
		$payload = array(
			'who' => $who,
			'on'  => $on,
		);

		if ( '' !== $status ) {
			$payload['status'] = $status;
		}

		if ( $note ) {
			Evo_Support_Events::add( 'team', 'typing', $payload + array( 'conversation' => $conversation, 'note' => true ) );
			return;
		}

		Evo_Support_Events::add( Evo_Support_Events::room( $conversation ), 'typing', $payload );
		Evo_Support_Events::add( 'team', 'typing', $payload + array( 'conversation' => $conversation ) );
	}
}
