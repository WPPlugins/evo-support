<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Knowledge_Chat {

	private static $help = null;

	const ROUTES = array( '/evo-support/v1/chat/messages' );

	public static function init(): void {
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'remember' ), 10, 3 );
		add_action( 'evo_support_conversation_started', array( __CLASS__, 'started' ), 10, 2 );
	}

	public static function remember( $result, $server, $request ) {
		if ( $request instanceof WP_REST_Request && in_array( $request->get_route(), self::ROUTES, true ) ) {
			$help       = $request->get_param( 'help' );
			self::$help = is_array( $help ) ? $help : null;
		}

		return $result;
	}

	public static function started( $conversation, $visitor = 0 ): void {
		$help       = self::$help;
		self::$help = null;

		if ( is_array( $help ) ) {
			self::opened( (int) $conversation, $help );
		}
	}

	public static function opened( int $conversation, array $help, string $client_id = '' ): ?array {
		$row = Evo_Support_Conversations::find( $conversation );
		if ( ! $row ) {
			return null;
		}

		$assistant = class_exists( 'Evo_Support_Assistant' ) && Evo_Support_Assistant::answers( $row );

		if ( ! empty( $help['article'] ) ) {
			$post = get_post( (int) $help['article'] );
			if ( ! Evo_Support_Knowledge::is_public( $post ) ) {
				return null;
			}

			$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
			$saved = self::line(
				$conversation,
				'help_article',
				array(
					'article'   => (int) $post->ID,
					'title'     => $title,
					'url'       => (string) get_permalink( $post ),
					'place'     => 'centre' === ( $help['place'] ?? '' ) ? 'centre' : 'tab',
					'assistant' => $assistant,
				),
				$client_id
			);

			if ( '' === (string) $row['subject'] ) {
				Evo_Support_Conversations::update( $conversation, array( 'subject' => mb_substr( $title, 0, 255 ) ) );
			}
			return $saved;
		}

		$query = isset( $help['query'] ) ? trim( mb_substr( sanitize_text_field( (string) $help['query'] ), 0, 190 ) ) : '';
		if ( '' !== $query ) {
			return self::line(
				$conversation,
				'help_search',
				array(
					'query'     => $query,
					'assistant' => $assistant,
				),
				$client_id
			);
		}

		$from = (string) ( $help['from'] ?? '' );
		if ( 'help' === $from || 'tab' === $from ) {
			return self::line(
				$conversation,
				'help_opened',
				array(
					'place'     => 'tab' === $from ? 'tab' : 'centre',
					'assistant' => $assistant,
				),
				$client_id
			);
		}

		return null;
	}

	public static function asked( int $conversation, array $help, string $client_id = '' ): ?array {
		return self::opened( $conversation, array_intersect_key( $help, array_flip( array( 'article', 'place', 'query' ) ) ), $client_id );
	}

	private static function line( int $conversation, string $type, array $details, string $client_id ): ?array {
		$saved = Evo_Support_Messages::add(
			$conversation,
			array(
				'author_type' => 'system',
				'kind'        => 'event',
				'meta'        => array_merge( $details, array( 'type' => $type ) ),
				'client_id'   => $client_id,
			)
		);

		return is_wp_error( $saved ) ? null : $saved;
	}
}
