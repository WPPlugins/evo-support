<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Inbox_Page {

	private static $known = null;

	public static function present( array $rows, int $user ): array {
		if ( empty( $rows ) ) {
			return array();
		}

		self::$known = self::read( $rows, $user );
		try {
			return array_map(
				static function ( $row ) use ( $user ) {
					return Evo_Support_Conversations::present_for_team( $row, $user );
				},
				$rows
			);
		} finally {
			self::$known = null;
		}
	}

	public static function has( string $kind, string $key ): bool {
		return null !== self::$known && isset( self::$known[ $kind ] ) && array_key_exists( $key, self::$known[ $kind ] );
	}

	public static function get( string $kind, string $key ) {
		return self::$known[ $kind ][ $key ] ?? null;
	}

	public static function set( string $kind, string $key, $value ): void {
		if ( self::has( $kind, $key ) ) {
			self::$known[ $kind ][ $key ] = $value;
		}
	}

	private static function read( array $rows, int $user ): array {
		$ids      = self::ids( array_column( $rows, 'id' ) );
		$visitors = self::ids( array_column( $rows, 'visitor' ) );
		$lasts    = self::ids( array_column( $rows, 'last_message' ) );
		$known    = array();

		foreach ( Evo_Support_Visitors::find_many( $visitors ) as $id => $visitor ) {
			$known['visitor'][ (string) $id ] = $visitor;
		}
		foreach ( Evo_Support_Messages::find_many( $lasts ) as $id => $message ) {
			$known['message'][ (string) $id ] = $message;
		}
		$reactions = Evo_Support_Messages::reactions( $lasts );
		foreach ( $lasts as $id ) {
			$known['reactions'][ (string) $id ] = $reactions[ $id ] ?? array();
		}

		$read = Evo_Support_Messages::read_by_many( $ids, $user );
		foreach ( $read as $id => $message ) {
			$known['read'][ $id . ':' . $user ] = $message;
		}
		foreach ( Evo_Support_Conversations::unread_many( $ids, $user ) as $id => $count ) {
			$known['unread'][ $id . ':' . ( $read[ $id ] ?? 0 ) ] = $count;
		}
		foreach ( Evo_Support_Conversations::file_counts( $ids ) as $id => $count ) {
			$known['files'][ (string) $id ] = $count;
		}
		foreach ( Evo_Support_Conversations::counts_for_visitors( $visitors ) as $id => $count ) {
			$known['earlier'][ (string) $id ] = $count;
		}
		if ( class_exists( 'Evo_Support_Agent_Drafts' ) ) {
			foreach ( Evo_Support_Agent_Drafts::of_many( $ids ) as $id => $draft ) {
				$known['draft'][ (string) $id ] = $draft;
			}
		}
		foreach ( Evo_Support_Drafts::of_many( $ids, $user ) as $id => $draft ) {
			$known['mydraft'][ $id . ':' . $user ] = $draft;
		}
		if ( class_exists( 'Evo_Support_Tool_Calls' ) ) {
			foreach ( Evo_Support_Tool_Calls::decided_many( $ids ) as $id => $decided ) {
				$known['decided'][ (string) $id ] = $decided;
			}
		}

		$opened = array();
		$fast   = array();
		foreach ( $rows as $row ) {
			if ( ! Evo_Support_Tickets::is_ticket( $row ) ) {
				continue;
			}
			$opened[ 'chat' === $row['source'] ? 'ticket' : 'ticket_opened' ][] = (int) $row['id'];
			if ( in_array( (string) $row['source'], array( 'email', 'form' ), true ) ) {
				$fast[] = (int) $row['id'];
			}
		}
		foreach ( $opened as $type => $tickets ) {
			foreach ( Evo_Support_Messages::last_events( $tickets, $type ) as $id => $line ) {
				$known['event'][ $id . ':' . $type ] = $line;
			}
		}
		if ( $fast && class_exists( 'Evo_Support_Fast_Replies' ) ) {
			$replied = array();
			foreach ( Evo_Support_Fast_Replies::lines_many( $fast ) as $id => $lines ) {
				$known['fast'][ (string) $id ] = $lines;
				if ( in_array( 'email', array_column( $lines, 'kind' ), true ) ) {
					$replied[] = (int) $id;
				}
			}
			foreach ( $replied ? Evo_Support_Fast_Replies::wrote_many( $replied ) : array() as $id => $wrote ) {
				$known['wrote'][ (string) $id ] = $wrote;
			}
		}

		return self::read_sdk( $known, $ids );
	}

	private static function read_sdk( array $known, array $ids ): array {
		$browsing = class_exists( 'Evo_Support_Browsing' );
		$people   = array();
		$guests   = array();
		foreach ( $known['visitor'] ?? array() as $visitor ) {
			if ( ! is_array( $visitor ) ) {
				continue;
			}
			$person = $browsing ? Evo_Support_Browsing::person_of( $visitor ) : 0;
			if ( 0 !== $person ) {
				$people[] = $person;
			}
			if ( (int) $visitor['user_id'] <= 0 && (int) ( $visitor['visitor_id'] ?? 0 ) < 0 ) {
				$guests[] = (int) $visitor['visitor_id'];
			}
		}

		$sdk = array(
			'visit'   => $people ? Evo_Support_Browsing::latest_many( $people ) : null,
			'photo'   => $guests ? Evo_Support_Visitors::guest_photos( $guests ) : null,
			'failed'  => $ids && class_exists( 'Evo_Support_AI_Usage' ) ? Evo_Support_AI_Usage::failed_in_many( $ids ) : null,
			'waiting' => $ids && class_exists( 'Evo_Support_Tool_Calls' ) ? Evo_Support_Tool_Calls::waiting_in_many( $ids ) : null,
		);
		foreach ( $sdk as $kind => $found ) {
			foreach ( (array) $found as $key => $value ) {
				$known[ $kind ][ (string) $key ] = $value;
			}
		}

		if ( $people ) {
			$visits  = array_filter( (array) $sdk['visit'] );
			$browsed = null === $sdk['visit'] ? $people : array_keys( $visits );
			foreach ( $browsed ? Evo_Support_Visitors::of_people( $browsed ) : array() as $person => $row ) {
				$known['person'][ (string) $person ] = $row;
			}
			$invites = $visits ? Evo_Support_Browsing::invites( array_column( $visits, 'id' ) ) : array();
			foreach ( $visits as $visit ) {
				$known['invite'][ (string) $visit['id'] ] = $invites[ (int) $visit['id'] ] ?? array();
			}
		}

		return $known;
	}

	private static function ids( array $ids ): array {
		return array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn ( $id ) => $id > 0 ) ) );
	}
}
