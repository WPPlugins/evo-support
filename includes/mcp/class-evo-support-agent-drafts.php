<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Agent_Drafts {

	const TABLE = 'agent_drafts';

	public static function init(): void {
		add_action( 'evo_support_message', array( __CLASS__, 'answered' ), 5 );
		add_action( 'evo_support_conversation_erased', array( __CLASS__, 'erase' ) );
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
	}

	public static function table(): string {
		return Evo_Support_Schema::table( self::TABLE );
	}

	public static function context( int $conversation ): string {
		return Evo_Support_Stored::context( 'agent_draft:' . $conversation );
	}

	public static function put( int $conversation, string $text ) {
		global $wpdb;

		$row = Evo_Support_Conversations::find( $conversation );
		if ( ! $row || ! in_array( $row['status'], array( 'open', 'closed' ), true ) ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( 'closed' === $row['status'] ) {
			return new WP_Error( 'evo_support_closed', __( 'This chat is closed. A draft waits for a reply, so it needs the chat open.', 'evo-support' ), array( 'status' => 409 ) );
		}
		if ( Evo_Support_Blocks::of_visitor( Evo_Support_Visitors::find( (int) $row['visitor'] ) ) ) {
			return new WP_Error( 'evo_support_blocked', __( 'This visitor is blocked.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$text = Evo_Support_Messages::clean( $text );
		if ( '' === $text ) {
			return new WP_Error( 'evo_support_empty', __( 'The draft is empty.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$user  = get_current_user_id();
		$agent = Evo_Support_MCP_Agents::current();
		$by    = $agent ? Evo_Support_MCP_Agents::display_name( $agent, true ) : (string) Evo_Support_Team::profile( $user )['name'];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'REPLACE INTO %i (conversation, user_id, agent, by_name, text, created_at) VALUES (%d, %d, %d, %s, %s, %s)',
				self::table(),
				$conversation,
				$user,
				$agent ? (int) $agent['id'] : 0,
				mb_substr( $by, 0, 190 ),
				Evo_Support_Stored::store( $text, self::context( $conversation ) ),
				Evo_Support_Time::now()
			)
		);

		Evo_Support_Conversations::announce_to_team( $conversation, 'draft' );

		return (array) self::for_team( $conversation );
	}

	public static function of( int $conversation ): ?array {
		global $wpdb;

		if ( Evo_Support_Inbox_Page::has( 'draft', (string) $conversation ) ) {
			return Evo_Support_Inbox_Page::get( 'draft', (string) $conversation );
		}

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE conversation = %d', self::table(), $conversation ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::read( $row ) : null;
	}

	public static function of_many( array $conversations ): array {
		global $wpdb;

		$conversations = array_values( array_unique( array_filter( array_map( 'intval', $conversations ), static fn ( $id ) => $id > 0 ) ) );
		if ( empty( $conversations ) ) {
			return array();
		}

		$found = array_fill_keys( $conversations, null );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE conversation IN (' . implode( ',', array_fill( 0, count( $conversations ), '%d' ) ) . ')', array_merge( array( self::table() ), $conversations ) ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found[ (int) $row['conversation'] ] = self::read( $row );
		}

		return $found;
	}

	private static function read( array $row ): ?array {
		$conversation = (int) $row['conversation'];

		$text = Evo_Support_Stored::read_or_null( (string) $row['text'], self::context( $conversation ) );
		if ( null === $text || '' === (string) $text ) {
			return null;
		}

		return array(
			'text'       => (string) $text,
			'by'         => (string) $row['by_name'],
			'user_id'    => (int) $row['user_id'],
			'agent'      => (int) $row['agent'],
			'created_at' => (string) $row['created_at'],
		);
	}

	public static function for_team( int $conversation ): ?array {
		$draft = self::of( $conversation );

		return $draft ? array(
			'text' => $draft['text'],
			'by'   => $draft['by'],
			'at'   => Evo_Support_Time::ms( $draft['created_at'] ),
			'user' => (int) $draft['user_id'],
		) : null;
	}

	public static function drop( int $conversation, bool $tell = true ): bool {
		global $wpdb;

		$gone = (bool) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE conversation = %d', self::table(), $conversation ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $gone && $tell ) {
			Evo_Support_Conversations::announce_to_team( $conversation, 'draft' );
		}

		return $gone;
	}

	public static function answered( $message ): void {
		$message = (array) $message;
		if ( in_array( $message['author_type'] ?? '', array( 'team', 'bot' ), true ) && in_array( $message['kind'] ?? '', array( 'text', 'email' ), true ) ) {
			self::drop( (int) ( $message['conversation'] ?? 0 ), false );
		}
	}

	public static function erase( $id ): void {
		self::drop( (int) $id, false );
	}

	public static function routes( string $ns ): void {
		register_rest_route(
			$ns,
			'/inbox/(?P<id>\d+)/agent-draft',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'discard' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'id' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
	}

	public static function discard( WP_REST_Request $request ) {
		return Evo_Support_Rest::team_act(
			$request,
			static function ( $id ) {
				self::drop( (int) $id );
			}
		);
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Agent_Drafts', 'init' ) );
