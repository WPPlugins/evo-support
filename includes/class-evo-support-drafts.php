<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Drafts {

	const TABLE = 'drafts';

	const MOST_ADDRESSES = 50;

	const MOST_BROUGHT = 200;

	public static function init(): void {
		add_action( 'evo_support_conversation_erased', array( __CLASS__, 'erase' ) );
		add_action( 'deleted_user', array( __CLASS__, 'forget_user' ) );
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
	}

	public static function table(): string {
		return Evo_Support_Schema::drafts();
	}

	public static function context( int $conversation, int $user ): string {
		return Evo_Support_Stored::context( 'draft:' . $conversation . '.' . $user );
	}

	public static function clean_text( string $text ): string {
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$text = wp_check_invalid_utf8( $text );
		$text = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text );

		return mb_substr( $text, 0, Evo_Support_Messages::MAX_LENGTH );
	}

	private static function addresses( $given ): ?array {
		if ( ! is_array( $given ) ) {
			return null;
		}

		$kept = array();
		foreach ( $given as $one ) {
			$one = is_scalar( $one ) ? trim( sanitize_text_field( (string) $one ) ) : '';
			if ( '' !== $one ) {
				$kept[] = mb_substr( $one, 0, 254 );
			}
		}

		return array_slice( array_values( array_unique( $kept ) ), 0, self::MOST_ADDRESSES );
	}

	public static function put( int $conversation, int $user, array $draft ): ?array {
		global $wpdb;

		$text = self::clean_text( (string) ( $draft['text'] ?? '' ) );
		if ( '' === trim( $text ) || $conversation <= 0 || $user <= 0 ) {
			self::drop( $conversation, $user );
			return null;
		}

		$body = array( 'text' => $text );
		foreach ( array( 'cc', 'bcc' ) as $field ) {
			$addresses = self::addresses( $draft[ $field ] ?? null );
			if ( null !== $addresses && ( 'cc' === $field || ! empty( $addresses ) ) ) {
				$body[ $field ] = $addresses;
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (conversation, user_id, mode, reply, body, updated_at) VALUES (%d, %d, %s, %s, %s, %s) ON DUPLICATE KEY UPDATE mode = VALUES(mode), reply = VALUES(reply), body = VALUES(body), updated_at = VALUES(updated_at)',
				self::table(),
				$conversation,
				$user,
				'note' === ( $draft['mode'] ?? '' ) ? 'note' : 'reply',
				mb_substr( sanitize_key( (string) ( $draft['reply'] ?? '' ) ), 0, 64 ),
				Evo_Support_Stored::store( (string) wp_json_encode( $body ), self::context( $conversation, $user ) ),
				Evo_Support_Time::now()
			)
		);

		return self::for_member( $conversation, $user );
	}

	public static function for_member( int $conversation, int $user ): ?array {
		global $wpdb;

		if ( $conversation <= 0 || $user <= 0 ) {
			return null;
		}

		$key = $conversation . ':' . $user;
		if ( Evo_Support_Inbox_Page::has( 'mydraft', $key ) ) {
			return Evo_Support_Inbox_Page::get( 'mydraft', $key );
		}

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE conversation = %d AND user_id = %d', self::table(), $conversation, $user ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::read( $row ) : null;
	}

	public static function of_many( array $conversations, int $user ): array {
		global $wpdb;

		$conversations = array_values( array_unique( array_filter( array_map( 'intval', $conversations ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $conversations ) || $user <= 0 ) {
			return array();
		}

		$found = array_fill_keys( $conversations, null );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE user_id = %d AND conversation IN (' . implode( ',', array_fill( 0, count( $conversations ), '%d' ) ) . ')', array_merge( array( self::table(), $user ), $conversations ) ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found[ (int) $row['conversation'] ] = self::read( $row );
		}

		return $found;
	}

	private static function read( array $row ): ?array {
		$body = Evo_Support_Stored::read_or_null( (string) $row['body'], self::context( (int) $row['conversation'], (int) $row['user_id'] ) );
		$body = is_string( $body ) ? json_decode( $body, true ) : null;
		if ( ! is_array( $body ) || ! is_string( $body['text'] ?? null ) || '' === trim( $body['text'] ) ) {
			return null;
		}

		$draft = array(
			'text'  => $body['text'],
			'mode'  => 'note' === $row['mode'] ? 'note' : 'reply',
			'reply' => (string) $row['reply'],
			'at'    => Evo_Support_Time::ms( $row['updated_at'] ),
		);
		foreach ( array( 'cc', 'bcc' ) as $field ) {
			$addresses = self::addresses( $body[ $field ] ?? null );
			if ( null !== $addresses ) {
				$draft[ $field ] = $addresses;
			}
		}

		return $draft;
	}

	public static function drop( int $conversation, int $user ): bool {
		global $wpdb;

		return (bool) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE conversation = %d AND user_id = %d', self::table(), $conversation, $user ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function erase( $id ): void {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE conversation = %d', self::table(), (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function forget_user( $user ): int {
		global $wpdb;

		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d', self::table(), (int) $user ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function routes( string $ns ): void {
		register_rest_route(
			$ns,
			'/inbox/(?P<id>\d+)/my-draft',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'save' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
					'args'                => array(
						'id'    => array(
							'type'     => 'integer',
							'required' => true,
						),
						'text'  => array( 'type' => 'string' ),
						'mode'  => array(
							'type' => 'string',
							'enum' => array( 'reply', 'note' ),
						),
						'reply' => array( 'type' => 'string' ),
						'cc'    => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'bcc'   => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
				),
			)
		);

		register_rest_route(
			$ns,
			'/inbox/drafts',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'bring' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'drafts' => array(
						'type'     => 'array',
						'required' => true,
						'items'    => array( 'type' => 'object' ),
					),
				),
			)
		);
	}

	private static function conversation( int $id ): ?array {
		$row = Evo_Support_Conversations::find( $id );

		return $row && 'held' !== $row['status'] ? $row : null;
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}

	public static function save( WP_REST_Request $request ) {
		$id = (int) $request['id'];
		if ( '' === trim( (string) $request->get_param( 'text' ) ) ) {
			self::drop( $id, get_current_user_id() );
			return self::response(
				array(
					'draft' => null,
					'at'    => Evo_Support_Time::ms( Evo_Support_Time::now() ),
				)
			);
		}
		if ( ! self::conversation( $id ) ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$draft = array(
			'text'  => (string) $request->get_param( 'text' ),
			'mode'  => (string) $request->get_param( 'mode' ),
			'reply' => (string) $request->get_param( 'reply' ),
		);
		foreach ( array( 'cc', 'bcc' ) as $field ) {
			if ( $request->has_param( $field ) ) {
				$draft[ $field ] = (array) $request->get_param( $field );
			}
		}

		$kept = self::put( $id, get_current_user_id(), $draft );

		return self::response(
			array(
				'draft' => $kept,
				'at'    => $kept ? $kept['at'] : Evo_Support_Time::ms( Evo_Support_Time::now() ),
			)
		);
	}

	public static function bring( WP_REST_Request $request ): WP_REST_Response {
		$user = get_current_user_id();
		$kept = array();
		foreach ( array_slice( (array) $request->get_param( 'drafts' ), 0, self::MOST_BROUGHT ) as $draft ) {
			$draft = (array) $draft;
			$id    = (int) ( $draft['conversation'] ?? 0 );
			if ( $id <= 0 || isset( $kept[ $id ] ) || ! self::conversation( $id ) || self::for_member( $id, $user ) ) {
				continue;
			}
			if ( self::put( $id, $user, $draft ) ) {
				$kept[ $id ] = $id;
			}
		}

		return self::response( array( 'kept' => array_values( $kept ) ) );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Drafts', 'init' ) );
