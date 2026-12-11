<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Events {

	const KEEP = 600;

	const PAGE = 200;

	public static function room( int $conversation ): string {
		return 'c' . $conversation;
	}

	public static function add( string $room, string $type, array $payload ): int {
		global $wpdb;

		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			Evo_Support_Schema::table( 'events' ),
			array(
				'room'       => $room,
				'type'       => $type,
				'payload'    => Evo_Support_Stored::store( (string) wp_json_encode( $payload ), Evo_Support_Stored::context( 'room:' . $room ) ),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s' )
		);

		$id = $ok ? (int) $wpdb->insert_id : 0;

		if ( $id > 0 && 0 === $id % 50 ) {
			self::prune();
		}

		do_action( 'evo_support_event', $id, $room, $type, $payload );

		return $id;
	}

	public static function since( array $rooms, int $after, int $limit = self::PAGE ): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'events' );
		$limit = max( 1, min( self::PAGE, $limit ) );

		if ( empty( $rooms ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, room, type, payload FROM %i WHERE id > %d ORDER BY id ASC LIMIT %d", $table, $after, $limit ), ARRAY_A );
		} else {
			$rooms = array_values( array_unique( array_map( 'strval', $rooms ) ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, room, type, payload FROM %i WHERE room IN (" . implode( ',', array_fill( 0, count( $rooms ), '%s' ) ) . ') AND id > %d ORDER BY id ASC LIMIT %d', array_merge( array( $table ), $rooms, array( $after, $limit ) ) ), ARRAY_A );
		}

		return array_map(
			static function ( $row ) {
				$data = json_decode( (string) Evo_Support_Stored::read( $row['payload'], Evo_Support_Stored::context( 'room:' . $row['room'] ), '{}' ), true );

				return array(
					'id'   => (int) $row['id'],
					'room' => (string) $row['room'],
					'type' => (string) $row['type'],
					'data' => is_array( $data ) ? $data : array(),
				);
			},
			(array) $rows
		);
	}

	public static function last(): int {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'events' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM %i", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function prune(): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'events' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE created_at < %s", $table, gmdate( 'Y-m-d H:i:s', time() - self::KEEP ) ) );
	}
}
