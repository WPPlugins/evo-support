<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Sink implements WordPlus_SDK_Assistants_Sink {

	private $conversation;

	private $author;

	private $cloud;

	public function __construct( int $conversation, int $author ) {
		$this->conversation = $conversation;
		$this->author       = $author;
		$this->cloud        = Evo_Support_Cloud::active();
	}

	public function create( $text, array $meta ) {
		$saved = Evo_Support_Messages::add(
			$this->conversation,
			array(
				'author_type' => 'bot',
				'author'      => $this->author,
				'kind'        => 'text',
				'text'        => (string) $text,
				'meta'        => $meta,
			)
		);

		return is_array( $saved ) ? $saved : null;
	}

	public function update( array $message, $text, array $meta, $tell ) {
		global $wpdb;

		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			Evo_Support_Schema::table( 'messages' ),
			array(
				'text' => Evo_Support_Stored::store( (string) $text, Evo_Support_Messages::context( $this->conversation ) ),
				'meta' => Evo_Support_Stored::store_meta( 'text', $meta, $this->conversation ),
			),
			array( 'id' => (int) $message['id'] )
		);

		$message['text'] = (string) $text;
		$message['meta'] = $meta;
		Evo_Support_Stored::index_message( $message );

		if ( $tell ) {
			Evo_Support_Events::add( Evo_Support_Events::room( $this->conversation ), 'message', Evo_Support_Messages::present( $message, false, array() ) );
			Evo_Support_Events::add( 'team', 'message', array( 'conversation' => $this->conversation ) + Evo_Support_Messages::for_team_room( $message, array() ) );
		}

		return $message;
	}

	public function send( array $message, $text ) {
		$message['text'] = (string) $text;
		$message['meta'] = array_merge( (array) $message['meta'], array( 'streaming' => true ) );

		$room    = Evo_Support_Events::room( $this->conversation );
		$payload = array(
			'events' => array(
				array(
					'id'   => 0,
					'type' => 'message',
					'data' => Evo_Support_Messages::present( $message, false, array() ),
				),
			),
		);

		if ( null !== apply_filters( 'evo_support_pre_assistant_send', null, $room, $payload ) ) {
			return;
		}

		Evo_Support_Cloud::emit( $room, defined( 'Evo_Support_Cloud::EVENT' ) ? Evo_Support_Cloud::EVENT : 'ls', $payload );
	}

	public function live() {
		return $this->cloud;
	}

	public function clean( $text ) {
		return Evo_Support_Messages::clean( (string) $text );
	}

	public function flush() {
		Evo_Support_AI_Writer::flush();
	}
}
