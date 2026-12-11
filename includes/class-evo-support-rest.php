<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Rest {

	const NS = 'evo-support/v1';

	const OPENING_EMAILS       = 3;
	const OPENING_EMAILS_BYTES = 1048576;

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes(): void {
		$id = array(
			'id' => array(
				'type'     => 'integer',
				'required' => true,
			),
		);

		register_rest_route(
			self::NS,
			'/chat',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'chat' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			self::NS,
			'/chat/messages',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'visitor_message' ),
				'permission_callback' => array( __CLASS__, 'can_write' ),
				'args'                => array(
					'conversation' => array( 'type' => 'integer' ),
					'text'         => array( 'type' => 'string' ),
					'client_id'    => array( 'type' => 'string' ),
					'files'        => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/chat/conversations/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'visitor_conversation' ),
				'permission_callback' => array( __CLASS__, 'owns_conversation' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/chat/conversations/(?P<id>\d+)/messages',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'visitor_messages' ),
				'permission_callback' => array( __CLASS__, 'owns_conversation' ),
				'args'                => $id,
			)
		);
		foreach ( array( 'read', 'reaction', 'rating', 'handover', 'helpful', 'help', 'solve', 'fast' ) as $action ) {
			register_rest_route(
				self::NS,
				'/chat/conversations/(?P<id>\d+)/' . $action,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'visitor_' . $action ),
					'permission_callback' => array( __CLASS__, 'owns_conversation' ),
					'args'                => $id,
				)
			);
		}
		register_rest_route(
			self::NS,
			'/chat/me',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'visitor_me' ),
				'permission_callback' => array( __CLASS__, 'is_visitor' ),
			)
		);
		register_rest_route(
			self::NS,
			'/chat/events',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'visitor_events' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NS,
			'/inbox',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'inbox' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'team_conversation' ),
					'permission_callback' => array( __CLASS__, 'is_team' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'team_ticket_change' ),
					'permission_callback' => array( __CLASS__, 'is_team' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'team_delete' ),
					'permission_callback' => array( __CLASS__, 'may_delete' ),
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/ticket/(?P<number>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'team_ticket_number' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
				'args'                => array(
					'number' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)/spam',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_spam' ),
				'permission_callback' => array( __CLASS__, 'may_mark_spam' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)/not-spam',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_not_spam' ),
				'permission_callback' => array( __CLASS__, 'may_mark_spam' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)/restore',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_restore' ),
				'permission_callback' => array( __CLASS__, 'may_delete' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)/star',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_star' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
				'args'                => $id + array(
					'on' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)/visitor-email',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_visitor_email' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
				'args'                => $id + array(
					'email' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/tickets',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_new_ticket' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)/messages',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'team_messages' ),
					'permission_callback' => array( __CLASS__, 'is_team' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'team_message' ),
					'permission_callback' => array( __CLASS__, 'is_team' ),
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)/messages/(?P<message>\d+)/html',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'team_email_html' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
				'args'                => $id + array(
					'message' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/(?P<id>\d+)/send-to-me',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_send_to_me' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
				'args'                => $id,
			)
		);
		foreach ( array( 'assign', 'department', 'close', 'reopen', 'read', 'reaction', 'ticket', 'tags' ) as $action ) {
			register_rest_route(
				self::NS,
				'/inbox/(?P<id>\d+)/' . $action,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'team_' . $action ),
					'permission_callback' => array( __CLASS__, 'is_team' ),
					'args'                => $id,
				)
			);
		}
		register_rest_route(
			self::NS,
			'/inbox/events',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'team_events' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/status',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_status' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/idle',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_idle' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/team/room',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'Evo_Support_Team', 'rest_room' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
			)
		);
		register_rest_route(
			self::NS,
			'/inbox/team/left',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'Evo_Support_Team', 'rest_left' ),
				'permission_callback' => array( __CLASS__, 'is_team' ),
			)
		);

		do_action( 'evo_support_rest_routes', self::NS );
	}

	public static function is_visitor() {
		if ( get_current_user_id() > 0 || ( Evo_Support_Visitors::guest_id() < 0 && Evo_Support_Visitors::known_here() ) ) {
			return true;
		}

		return new WP_Error( 'evo_support_no_visitor', __( 'Start the chat again: this browser is not known yet.', 'evo-support' ), array( 'status' => 401 ) );
	}

	public static function owns_conversation( WP_REST_Request $request ) {
		$visitor = self::is_visitor();
		if ( true !== $visitor ) {
			return $visitor;
		}

		$row = self::visitors_conversation( $request );

		return is_wp_error( $row ) ? $row : true;
	}

	public static function can_write( WP_REST_Request $request ) {
		$visitor = self::is_visitor();
		$id      = (int) $request->get_param( 'conversation' );
		if ( true !== $visitor || $id <= 0 ) {
			return $visitor;
		}

		$row = Evo_Support_Conversations::find( $id );

		return $row && Evo_Support_Conversations::belongs_to( $row, Evo_Support_Visitors::current( false ) ) ? true : self::no_conversation();
	}

	public static function may_delete(): bool {
		return Evo_Support_Privacy::may_delete( get_current_user_id() );
	}

	public static function may_mark_spam(): bool {
		return Evo_Support_Blocks::may_block( get_current_user_id() );
	}

	public static function is_team(): bool {
		return current_user_can( Evo_Support_Team::CAPABILITY );
	}

	public static function chat( $request = null ): WP_REST_Response {
		$visitor = Evo_Support_Visitors::current( false );
		$list    = $visitor ? Evo_Support_Conversations::for_visitor( (int) $visitor['id'] ) : array();
		$block = Evo_Support_Blocks::holding( $visitor );

		$conversations = array();
		foreach ( $list as $row ) {
			$last = $row['last_message'] > 0 ? Evo_Support_Messages::find( (int) $row['last_message'] ) : null;
			if ( $block ) {
				$last = Evo_Support_Messages::newest_for_visitor( (int) $row['id'] );
			}
			$conversations[] = Evo_Support_Blocks::for_visitor( $row, $block ) + array(
				'last'   => $last ? Evo_Support_Messages::present( $last, false ) : null,
				'unread' => self::unread_for_visitor( $row ),
			);
		}

		$answer = array(
			'visitor'       => $visitor ? array(
				'id'    => (int) $visitor['id'],
				'name'  => $visitor['name'],
				'email' => $visitor['email'],
			) : self::known_guest(),
			'team'          => self::team_for_visitors( 0, null !== $block ),
			'online'        => ! $block && Evo_Support_Hours::team_answers(),
			'hours'         => self::hours_for_visitors(),
			'awayGets'      => (string) Evo_Support_Scope::get( 'away', Evo_Support_Offers::start() ),
			'departments'   => $block ? null : Evo_Support_Offers::for_panel(),
			'before'        => Evo_Support_Forms::before_for_panel(),
			'forms'         => Evo_Support_Panel_Forms::tabs( Evo_Support_Websites::here() ),
			'conversations' => $conversations,
			'cursor'        => Evo_Support_Events::last(),
		);

		if ( $block ) {
			$answer['away'] = true;
		}

		if ( ! $block && array() !== $list ) {
			$grant = Evo_Support_Cloud::grant( array_map( static fn( $row ) => Evo_Support_Events::room( (int) $row['id'] ), $list ) );
			if ( $grant ) {
				$answer['grant'] = $grant;
			}
		}

		$open = $request instanceof WP_REST_Request ? (string) $request->get_param( 'open' ) : '';
		$rows = array_values( $list );
		foreach ( '' === $open ? array() : $conversations as $i => $shown ) {
			if ( 'open' === $open ? 'open' === ( $shown['status'] ?? '' ) : (int) $rows[ $i ]['id'] === (int) $open ) {
				$answer['opened'] = self::conversation_for_visitor( $rows[ $i ], $block );
				break;
			}
		}

		return self::response( $answer );
	}

	private static function known_guest(): ?array {
		if ( get_current_user_id() > 0 ) {
			return null;
		}

		$guest   = Evo_Support_Visitors::guest_id();
		$account = $guest < 0 ? Evo_Support_Visitors::account( $guest ) : null;
		if ( ! $account || ( '' === $account['name'] && '' === $account['email'] ) ) {
			return null;
		}

		return array(
			'id'    => 0,
			'name'  => $account['name'],
			'email' => $account['email'],
		);
	}

	private static function hours_for_visitors(): ?array {
		return Evo_Support_Hours::for_website();
	}

	public static function visitor_message( WP_REST_Request $request ) {
		$slow = Evo_Support_Limits::writes( (int) $request->get_param( 'conversation' ) );
		if ( is_wp_error( $slow ) ) {
			return $slow;
		}

		$visitor = Evo_Support_Visitors::current();
		if ( ! $visitor ) {
			return self::is_visitor();
		}

		$files = Evo_Support_Files::picked( $request->get_param( 'files' ), 'v' . (int) $visitor['id'], max( 0, (int) $request->get_param( 'conversation' ) ), (string) $request->get_param( 'client_id' ) );
		if ( is_wp_error( $files ) ) {
			return $files;
		}

		$block = Evo_Support_Blocks::holding( $visitor );
		if ( ! $block ) {
			$details = (array) $request->get_param( 'details' );
			Evo_Support_Visitors::update( (int) $visitor['id'], array_merge( array_intersect_key( $details, array_flip( Evo_Support_Visitors::DETAILS ) ), Evo_Support_Client::details() ) );
			self::remember_cart( $visitor );
		}

		$result = Evo_Support_Chat::visitor_writes(
			$visitor,
			(int) $request->get_param( 'conversation' ),
			array(
				'text'      => (string) $request->get_param( 'text' ),
				'client_id' => (string) $request->get_param( 'client_id' ),
				'meta'      => empty( $files ) ? array() : array( 'files' => $files ),
			),
			array(
				'page_url'     => (string) $request->get_param( 'page_url' ),
				'page_title'   => (string) $request->get_param( 'page_title' ),
				'subject'      => (string) $request->get_param( 'subject' ),
				'invite'       => absint( $request->get_param( 'invite' ) ),
				'invite_token' => substr( (string) $request->get_param( 'invite_token' ), 0, 200 ),
				'department'   => absint( $request->get_param( 'department' ) ),
				'rule'         => sanitize_key( (string) $request->get_param( 'rule' ) ),
				'invited'      => class_exists( 'Evo_Support_Browsing' ) ? Evo_Support_Browsing::invited_department( $visitor, absint( $request->get_param( 'invite' ) ), substr( (string) $request->get_param( 'invite_token' ), 0, 200 ) ) : 0,
				'person'       => rest_sanitize_boolean( $request->get_param( 'person' ) ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		Evo_Support_Files::claim( $files, $result );

		return self::response(
			array(
				'conversation' => Evo_Support_Blocks::for_visitor( $result['conversation'], $block ),
				'message'      => Evo_Support_Messages::present( $result['message'], false ),
			)
		);
	}

	public static function stops_here( array $extra = array( 'ok' => true ) ): ?WP_REST_Response {
		return Evo_Support_Blocks::holding( Evo_Support_Visitors::current( false ) ) ? self::response( $extra ) : null;
	}

	public static function visitor_conversation( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		return self::response( self::conversation_for_visitor( $row, Evo_Support_Blocks::holding( Evo_Support_Visitors::current( false ) ) ) );
	}

	private static function conversation_for_visitor( array $row, $block ): array {
		return array(
			'conversation' => Evo_Support_Blocks::for_visitor( $row, $block ),
			'page'         => Evo_Support_Messages::page( (int) $row['id'] ),
			'read'         => Evo_Support_Messages::read_by_team( (int) $row['id'] ),
			'department'   => Evo_Support_Departments::one() ? null : Evo_Support_Offers::for_visitor( (int) $row['department'] ),
			'cursor'       => Evo_Support_Events::last(),
		);
	}

	public static function visitor_messages( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		return self::response(
			Evo_Support_Messages::page(
				(int) $row['id'],
				array(
					'before' => (int) $request->get_param( 'before' ),
					'after'  => (int) $request->get_param( 'after' ),
				)
			)
		);
	}

	public static function visitor_read( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$stops = self::stops_here();
		if ( $stops ) {
			return $stops;
		}

		Evo_Support_Messages::read( (int) $row['id'], 'visitor', (int) $request->get_param( 'message' ) );

		return self::response( array( 'ok' => true ) );
	}

	public static function visitor_reaction( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$stops = self::stops_here( array( 'reactions' => (object) array() ) );
		if ( $stops ) {
			return $stops;
		}

		$message = Evo_Support_Messages::find( (int) $request->get_param( 'message' ) );
		if ( ! $message || $message['conversation'] !== $row['id'] || 'visitor' === $message['author_type'] ) {
			return new WP_Error( 'evo_support_no_message', __( 'This message does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$visitor   = Evo_Support_Visitors::current( false );
		$reactions = Evo_Support_Messages::react( $message['id'], 'v' . (int) $visitor['id'], (string) $request->get_param( 'key' ) );

		return is_wp_error( $reactions ) ? $reactions : self::response( array( 'reactions' => (object) $reactions ) );
	}

	public static function visitor_rating( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$block = Evo_Support_Blocks::holding( Evo_Support_Visitors::current( false ) );
		if ( $block ) {
			return self::response( array( 'conversation' => Evo_Support_Blocks::for_visitor( $row, $block ) ) );
		}

		if ( ! Evo_Support_Settings::get( 'rating' ) || ! Evo_Support_Conversations::rate( (int) $row['id'], (string) $request->get_param( 'rating' ), (string) $request->get_param( 'text' ) ) ) {
			return new WP_Error( 'evo_support_rating', __( 'This chat can no longer be rated.', 'evo-support' ), array( 'status' => 409 ) );
		}

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_visitor( Evo_Support_Conversations::find( (int) $row['id'] ) ) ) );
	}

	public static function visitor_handover( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$stops = self::stops_here();
		if ( $stops ) {
			return $stops;
		}

		if ( ! empty( $row['asked_at'] ) || (int) $row['assigned'] > 0 ) {
			return self::response( array( 'ok' => true ) );
		}

		$user = Evo_Support_Assistant::bring_in( $row );
		Evo_Support_Messages::event(
			(int) $row['id'],
			'handover',
			array_filter(
				array(
					'bot'  => (int) $row['assistant'],
					'user' => $user,
				)
			)
		);
		Evo_Support_Conversations::update( (int) $row['id'], Evo_Support_Assistant::handed( $user ) );
		Evo_Support_Conversations::announce( (int) $row['id'], 'handover' );

		do_action( 'evo_support_handover', (int) $row['id'] );

		return self::response( array( 'ok' => true ) );
	}

	public static function visitor_helpful( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$stops = self::stops_here();
		if ( $stops ) {
			return $stops;
		}

		$slow = Evo_Support_Limits::hit( 'message', Evo_Support_Limits::who() );
		if ( is_wp_error( $slow ) ) {
			return $slow;
		}

		Evo_Support_Messages::event( (int) $row['id'], 'helpful' );

		return self::response( array( 'ok' => true ) );
	}

	public static function visitor_help( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		if ( ! class_exists( 'Evo_Support_Knowledge_Chat' ) || ! ( Evo_Support_Knowledge::help_on() || Evo_Support_Knowledge::tab_on() ) ) {
			return new WP_Error( 'evo_support_help_off', __( 'The help center is off on this site.', 'evo-support' ), array( 'status' => 404 ) );
		}

		if ( 'open' !== $row['status'] || Evo_Support_Blocks::holding( Evo_Support_Visitors::current( false ) ) ) {
			return new WP_Error( 'evo_support_closed', __( 'This chat is closed.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$help  = $request->get_param( 'help' );
		$saved = Evo_Support_Knowledge_Chat::asked( (int) $row['id'], is_array( $help ) ? $help : array(), (string) $request->get_param( 'client_id' ) );
		if ( null === $saved ) {
			return new WP_Error( 'evo_support_help', __( 'This article is not in the help center.', 'evo-support' ), array( 'status' => 400 ) );
		}

		return self::response( array( 'message' => Evo_Support_Messages::present( $saved, false ) ) );
	}

	public static function visitor_solve( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		if ( ! Evo_Support_Tickets::is_ticket( $row ) ) {
			return self::no_conversation();
		}

		$block = Evo_Support_Blocks::holding( Evo_Support_Visitors::current( false ) );
		if ( $block ) {
			return self::response( array( 'conversation' => Evo_Support_Blocks::for_visitor( $row, $block ) ) );
		}

		Evo_Support_Tickets::solve( (int) $row['id'], 0, array( 'visitor' => true ) );

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_visitor( Evo_Support_Conversations::find( (int) $row['id'] ) ) ) );
	}

	public static function visitor_fast( WP_REST_Request $request ) {
		$row = self::visitors_conversation( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$do = (string) $request->get_param( 'do' );
		if ( ! in_array( $do, array( 'helped', 'person' ), true ) ) {
			return new WP_Error( 'evo_support_fast_do', __( 'Say whether the reply answered the question or a person is needed.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( ! class_exists( 'Evo_Support_Fast_Replies' ) || ! Evo_Support_Tickets::is_ticket( $row ) ) {
			return self::no_conversation();
		}

		$block = Evo_Support_Blocks::holding( Evo_Support_Visitors::current( false ) );
		if ( $block ) {
			return self::response(
				array(
					'said'         => 'already',
					'conversation' => Evo_Support_Blocks::for_visitor( $row, $block ),
				)
			);
		}

		$said = Evo_Support_Fast_Replies::said( (int) $row['id'], $do );

		return self::response(
			array(
				'said'         => $said,
				'conversation' => Evo_Support_Conversations::present_for_visitor( Evo_Support_Conversations::find( (int) $row['id'] ) ),
			)
		);
	}

	public static function visitor_me( WP_REST_Request $request ) {
		$visitor = Evo_Support_Visitors::current();
		if ( ! $visitor ) {
			return self::is_visitor();
		}

		$fields = array();
		if ( null !== $request->get_param( 'name' ) ) {
			$fields['name'] = (string) $request->get_param( 'name' );
		}
		if ( null !== $request->get_param( 'email' ) ) {
			$email = sanitize_email( (string) $request->get_param( 'email' ) );
			if ( ! is_email( $email ) ) {
				return new WP_Error( 'evo_support_email', __( 'Check the email address.', 'evo-support' ), array( 'status' => 400 ) );
			}
			$fields['email'] = $email;
			$website = Evo_Support_Websites::here();
			if ( Evo_Support_Websites::signed( $website, $email, (string) $request->get_param( 'signature' ) ) ) {
				$fields['identity'] = 'signed';
			}
		}

		if ( (int) $visitor['user_id'] > 0 ) {
			$fields = array();
		}

		$changes = ( isset( $fields['name'] ) && (string) $fields['name'] !== (string) $visitor['name'] ) || ( isset( $fields['email'] ) && strtolower( $fields['email'] ) !== strtolower( (string) $visitor['email'] ) );
		$slow    = $changes ? Evo_Support_Limits::hit( 'details', Evo_Support_Limits::who() ) : true;
		if ( is_wp_error( $slow ) ) {
			return $slow;
		}

		$refused = isset( $fields['email'] ) && ! isset( $fields['identity'] ) ? Evo_Support_Visitors::email_refused( $visitor, $fields['email'] ) : null;
		if ( $refused ) {
			return $refused;
		}

		Evo_Support_Visitors::update( (int) $visitor['id'], $fields );
		$visitor = Evo_Support_Visitors::find( (int) $visitor['id'] );

		$block = Evo_Support_Blocks::holding( $visitor );
		if ( $block ) {
			Evo_Support_Blocks::caught( $visitor, $block );

			return self::response(
				array(
					'id'    => (int) $visitor['id'],
					'name'  => $visitor['name'],
					'email' => $visitor['email'],
				)
			);
		}

		$conversation = Evo_Support_Conversations::find( (int) $request->get_param( 'conversation' ) );
		if ( isset( $fields['email'] ) && $conversation && Evo_Support_Conversations::belongs_to( $conversation, $visitor ) ) {
			Evo_Support_Messages::event( (int) $conversation['id'], 'email_given', array( 'email' => $fields['email'] ) );
		}

		do_action( 'evo_support_visitor_details', $visitor, $fields );

		return self::response(
			array(
				'id'    => (int) $visitor['id'],
				'name'  => $visitor['name'],
				'email' => $visitor['email'],
			)
		);
	}

	public static function remember_cart( array $visitor ): void {
		if ( class_exists( 'Evo_Support_Integrations' ) ) {
			Evo_Support_Integrations::remember_cart( $visitor );
		}
	}

	public static function visitor_events( WP_REST_Request $request ) {
		$visitor = Evo_Support_Visitors::current( false );
		$rooms   = array();
		$block   = Evo_Support_Blocks::holding( $visitor );
		$unmet = false;

		if ( $visitor ) {
			if ( ! $block ) {
				Evo_Support_Visitors::touch( $visitor );
				self::remember_cart( $visitor );
			}
			foreach ( Evo_Support_Conversations::for_visitor( (int) $visitor['id'], 50 ) as $row ) {
				$rooms[]  = Evo_Support_Events::room( (int) $row['id'] );
				$unmet    = $unmet || Evo_Support_App::nobody_picked_up( $row );
			}
		}

		$events = empty( $rooms ) ? array() : Evo_Support_Events::since( $rooms, (int) $request->get_param( 'after' ) );

		$online = $block || $unmet ? array( 'here' => array(), 'by' => array() ) : self::online_cached();

		return self::response(
			array(
				'events' => $events,
				'cursor' => empty( $events ) ? max( (int) $request->get_param( 'after' ), Evo_Support_Events::last() ) : end( $events )['id'],
				'online' => count( $online['here'] ) > 0,
				'here'   => $online['here'],
				'by'     => Evo_Support_Departments::one() ? null : (object) $online['by'],
			)
		);
	}

	public static function inbox( WP_REST_Request $request ): WP_REST_Response {
		$user = get_current_user_id();
		Evo_Support_Team::heartbeat( $user );

		$department = (string) $request->get_param( 'department' );
		$assistant  = (string) $request->get_param( 'assistant' );
		$assistant  = 'any' === $assistant || ctype_digit( $assistant ) ? $assistant : '';
		$list       = Evo_Support_Conversations::list(
			array(
				'inbox'      => (string) $request->get_param( 'inbox' ),
				'view'       => (string) $request->get_param( 'view' ),
				'state'      => (string) $request->get_param( 'state' ),
				'sort'       => (string) $request->get_param( 'sort' ),
				'offset'     => (int) $request->get_param( 'offset' ),
				'search'     => (string) $request->get_param( 'search' ),
				'before'     => (string) $request->get_param( 'before' ),
				'user'       => $user,
				'admin'      => current_user_can( 'manage_options' ),
				'department' => $department,
				'assistant'  => $assistant,
				'website'    => (string) $request->get_param( 'website' ),
				'tag'        => (string) $request->get_param( 'tag' ),
				'kind'       => (string) $request->get_param( 'kind' ),
			)
		);

		return self::response(
			array(
				'answeredBy'    => ctype_digit( $assistant ) ? (string) Evo_Support_Assistants::signature( (int) $assistant )['name'] : '',
				'conversations' => Evo_Support_Inbox_Page::present( $list['rows'], $user ),
				'more'          => $list['more'],
				'counts'        => Evo_Support_Conversations::counts( $user, $department, (string) $request->get_param( 'website' ) ),
				'waiting'       => Evo_Support_Conversations::waiting( $user ),
				'ticketNext'    => Evo_Support_Tickets::next_number(),
				'tags'          => Evo_Support_Tickets::tags_in_use(),
				'cursor'        => Evo_Support_Events::last(),
			)
		);
	}

	public static function team_ticket_number( WP_REST_Request $request ) {
		$id = Evo_Support_Tickets::id_of_number( (int) $request['number'] );

		return $id > 0 ? self::response( array( 'id' => $id ) ) : self::no_conversation();
	}

	public static function team_conversation( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}

		$user = get_current_user_id();

		if ( $request->get_param( 'brief' ) ) {
			$answer = array( 'conversation' => Evo_Support_Conversations::present_for_team( $row, $user ) );
			$search = trim( (string) $request->get_param( 'search' ) );
			if ( '' !== $search ) {
				$answer['found'] = Evo_Support_Conversations::found( (int) $row['id'], $search );
			}
			if ( $request->get_param( 'counts' ) ) {
				$answer += array(
					'counts'     => Evo_Support_Conversations::counts( $user, (string) $request->get_param( 'department' ), (string) $request->get_param( 'website' ) ),
					'waiting'    => Evo_Support_Conversations::waiting( $user ),
					'ticketNext' => Evo_Support_Tickets::next_number(),
				);
			}

			return self::response( $answer );
		}

		$earlier = array();
		foreach ( Evo_Support_Conversations::for_visitor( (int) $row['visitor'], 11 ) as $other ) {
			if ( $other['id'] !== $row['id'] && ! in_array( $other['status'], array( 'held', Evo_Support_Conversations::DELETED, Evo_Support_Conversations::SPAM ), true ) ) {
				$last      = (int) $other['last_message'] > 0 ? Evo_Support_Messages::find( (int) $other['last_message'] ) : null;
				$earlier[] = Evo_Support_Conversations::present( $other ) + array( 'last' => $last ? Evo_Support_Messages::present( $last, true ) : null );
			}
		}

		$cards = apply_filters( 'evo_support_cards', array(), $row, Evo_Support_Visitors::find( (int) $row['visitor'] ) );

		$visitor = Evo_Support_Visitors::find( (int) $row['visitor'] );

		$fill = apply_filters( 'evo_support_fill', array( 'page' => $row['page_title'] ), $row, $visitor );

		$page = Evo_Support_Messages::page( (int) $row['id'], array( 'team' => true ) );

		return self::response(
			array(
				'conversation' => Evo_Support_Conversations::present_for_team( $row, $user ) + array(
					'account' => (string) apply_filters( 'evo_support_account', '', $visitor ),
				),
				'page'         => $page,
				'emails'       => Evo_Support_Tickets::is_ticket( $row ) && 'email' === ( $row['source'] ?? '' ) ? self::opening_emails( $page ) : (object) array(),
				'cc'           => Evo_Support_Store_Mail::cc_kept( $row ),
				'earlier'      => array_slice( $earlier, 0, 10 ),
				'sameEmail'    => $visitor ? Evo_Support_Conversations::same_email( $visitor ) : array(),
				'route'        => Evo_Support_Departments::one() ? null : Evo_Support_Departments::route_of( (int) $row['id'] ),
				'assistants'   => Evo_Support_AI_Usage::in_chat( (int) $row['id'], current_user_can( 'manage_options' ) ),
				'topics'       => Evo_Support_AI_Usage::topics( (int) $row['id'] ),
				'cards'        => array_values( (array) $cards ),
				'fill'         => (object) $fill,
				'pages'        => $visitor && class_exists( 'Evo_Support_Browsing' ) ? Evo_Support_Browsing::pages( (int) $visitor['id'] ) : array(),
				'cameFrom'     => $visitor && class_exists( 'Evo_Support_Browsing' ) ? Evo_Support_Browsing::came_from( (int) $visitor['id'] ) : null,
				'before'       => $visitor && class_exists( 'Evo_Support_Browsing' ) ? Evo_Support_Browsing::visits_before( $visitor ) : array(),
				'cobrowse'     => class_exists( 'Evo_Support_Cobrowse' ) ? Evo_Support_Cobrowse::team_state( (int) $row['id'] ) : null,
				'cursor'       => Evo_Support_Events::last(),
			)
		);
	}

	public static function team_messages( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}

		return self::response(
			Evo_Support_Messages::page(
				(int) $row['id'],
				array(
					'before' => (int) $request->get_param( 'before' ),
					'after'  => (int) $request->get_param( 'after' ),
					'team'   => true,
				)
			)
		);
	}

	private static function opening_emails( array $page ) {
		$emails = array();
		$bytes  = 0;
		foreach ( array_reverse( (array) ( $page['messages'] ?? array() ) ) as $message ) {
			if ( count( $emails ) >= self::OPENING_EMAILS ) {
				break;
			}
			$message = (array) $message;
			$meta    = (array) ( $message['meta'] ?? array() );
			if ( 'email' !== ( $message['kind'] ?? '' ) || empty( $meta['hasHtml'] ) ) {
				continue;
			}
			$row  = Evo_Support_Messages::find( (int) $message['id'] );
			$html = $row && Evo_Support_Mail_Html::has( (array) $row['meta'] ) ? Evo_Support_Mail_Html::clean( (string) $row['meta']['html'] ) : '';
			if ( '' === $html || $bytes + strlen( $html ) > self::OPENING_EMAILS_BYTES ) {
				continue;
			}
			$bytes                             += strlen( $html );
			$emails[ (string) $message['id'] ] = $html;
		}

		return (object) $emails;
	}

	public static function team_email_html( WP_REST_Request $request ) {
		$row     = Evo_Support_Conversations::find( (int) $request['id'] );
		$message = $row && 'held' !== $row['status'] ? Evo_Support_Messages::find( (int) $request['message'] ) : null;
		if ( ! $message || (int) $message['conversation'] !== (int) $row['id'] || ! Evo_Support_Mail_Html::has( (array) $message['meta'] ) ) {
			return new WP_Error( 'evo_support_no_html', __( 'This email has nothing more to show.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$html = Evo_Support_Mail_Html::clean( (string) $message['meta']['html'] );
		if ( '' === $html ) {
			return new WP_Error( 'evo_support_no_html', __( 'This email has nothing more to show.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return self::response( array( 'html' => $html ) );
	}

	public static function team_message( WP_REST_Request $request ) {
		$files = Evo_Support_Files::picked( $request->get_param( 'files' ), 'u' . get_current_user_id(), (int) $request['id'], (string) $request->get_param( 'client_id' ) );
		if ( is_wp_error( $files ) ) {
			return $files;
		}

		$reply = sanitize_key( (string) $request->get_param( 'reply' ) );
		$meta  = '' === $reply ? array() : array( 'reply' => $reply );
		if ( ! empty( $files ) ) {
			$meta['files'] = $files;
		}
		$then = (string) $request->get_param( 'then' );
		if ( in_array( $then, array( 'wait', 'open', 'solve' ), true ) ) {
			$meta['then'] = $then;
		}
		if ( $request->has_param( 'cc' ) || $request->has_param( 'bcc' ) ) {
			$row     = Evo_Support_Conversations::find( (int) $request['id'] );
			$visitor = $row ? Evo_Support_Visitors::find( (int) $row['visitor'] ) : null;
			foreach ( array( 'cc', 'bcc' ) as $field ) {
				if ( ! $request->has_param( $field ) ) {
					continue;
				}
				$given = Evo_Support_Store_Mail::given( $request->get_param( $field ), (string) ( $visitor['email'] ?? '' ) );
				if ( is_wp_error( $given ) ) {
					return $given;
				}
				if ( 'bcc' === $field && ! empty( $given ) && ! Evo_Support_Mail::takes_bcc() ) {
					return new WP_Error( 'evo_support_no_bcc', __( 'The mail of this site cannot send Bcc yet. Update the plugins that bring the WordPlus SDK, then send again.', 'evo-support' ), array( 'status' => 409 ) );
				}
				if ( 'cc' === $field || ! empty( $given ) ) {
					$meta[ $field ] = $given;
				}
			}
		}

		$result = Evo_Support_Chat::team_writes(
			get_current_user_id(),
			(int) $request['id'],
			array(
				'text'      => (string) $request->get_param( 'text' ),
				'kind'      => (string) $request->get_param( 'kind' ),
				'client_id' => (string) $request->get_param( 'client_id' ),
				'meta'      => $meta,
				'as'        => $request->has_param( 'as' ) ? $request->get_param( 'as' ) : null,
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		Evo_Support_Files::claim( $files, $result );

		Evo_Support_Drafts::drop( (int) $request['id'], get_current_user_id() );

		return self::response(
			array(
				'conversation' => Evo_Support_Conversations::present_for_team( $result['conversation'], get_current_user_id() ),
				'message'      => Evo_Support_Messages::present( $result['message'], true ),
			)
		);
	}

	public static function team_send_to_me( WP_REST_Request $request ) {
		if ( ! Evo_Support_Mail::send_to_me_on() ) {
			return new WP_Error( 'evo_support_send_to_me_off', __( 'Send to me is off on this site.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$files = Evo_Support_Files::picked( $request->get_param( 'files' ), 'u' . get_current_user_id(), (int) $request['id'] );
		if ( is_wp_error( $files ) ) {
			return $files;
		}

		$sent = Evo_Support_Mail::send_to_me( get_current_user_id(), (int) $request['id'], (string) $request->get_param( 'text' ), $files );

		return is_wp_error( $sent ) ? $sent : self::response( $sent );
	}

	public static function team_assign( WP_REST_Request $request ) {
		$user = (int) $request->get_param( 'user' );
		if ( $user > 0 && ! Evo_Support_Team::is_member( $user ) ) {
			return new WP_Error( 'evo_support_not_member', __( 'Only a member of the team can take a chat.', 'evo-support' ), array( 'status' => 400 ) );
		}
		$spam = self::refused_in_spam( $request );
		if ( $spam ) {
			return $spam;
		}

		return self::team_act( $request, static function ( $id ) use ( $user ) {
			Evo_Support_Conversations::assign( $id, $user, get_current_user_id() );
		} );
	}

	public static function team_department( WP_REST_Request $request ) {
		$to = absint( $request->get_param( 'department' ) );
		if ( null === Evo_Support_Departments::get( $to ) ) {
			return new WP_Error( 'evo_support_department_missing', __( 'That department is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}
		$spam = self::refused_in_spam( $request );
		if ( $spam ) {
			return $spam;
		}

		return self::team_act(
			$request,
			static function ( $id ) use ( $to, $request ) {
				$moved = Evo_Support_Conversations::move(
					$id,
					$to,
					array(
						'by'   => get_current_user_id(),
						'note' => mb_substr( sanitize_textarea_field( (string) $request->get_param( 'note' ) ), 0, 1000 ),
					)
				);
				if ( $moved ) {
					Evo_Support_Assistant::after_transfer( $id );
				}
			}
		);
	}

	public static function team_ticket_change( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );
		if ( ! $row ) {
			return self::no_conversation();
		}
		$spam = self::in_spam( $row );
		if ( $spam ) {
			return $spam;
		}
		if ( ! Evo_Support_Tickets::is_ticket( $row ) ) {
			return new WP_Error( 'evo_support_not_ticket', __( 'This chat is not a ticket.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$user     = get_current_user_id();
		$priority = (string) $request->get_param( 'priority' );
		if ( '' !== $priority ) {
			if ( ! in_array( $priority, Evo_Support_Tickets::PRIORITIES, true ) ) {
				return new WP_Error( 'evo_support_priority', __( 'This priority is not one a ticket can have.', 'evo-support' ), array( 'status' => 400 ) );
			}
			Evo_Support_Tickets::set_priority( $row, $priority, $user );
		}

		if ( null !== $request->get_param( 'snooze' ) ) {
			$done = Evo_Support_Tickets::snooze( Evo_Support_Conversations::find( (int) $row['id'] ), (int) floor( (int) $request->get_param( 'snooze' ) / 1000 ), $user );
			if ( is_wp_error( $done ) ) {
				return $done;
			}
		}

		if ( null !== $request->get_param( 'state' ) ) {
			$done = Evo_Support_Tickets::set_state( Evo_Support_Conversations::find( (int) $row['id'] ), (string) $request->get_param( 'state' ), $user );
			if ( is_wp_error( $done ) ) {
				return $done;
			}
		}

		if ( rest_sanitize_boolean( $request->get_param( 'close' ) ) ) {
			Evo_Support_Tickets::solve( (int) $row['id'], $user, array( 'silent' => true ) );
		} elseif ( rest_sanitize_boolean( $request->get_param( 'solve' ) ) ) {
			Evo_Support_Tickets::solve( (int) $row['id'], $user );
		}

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_team( Evo_Support_Conversations::find( (int) $row['id'] ), $user ) ) );
	}

	public static function team_tags( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}
		$spam = self::in_spam( $row );
		if ( $spam ) {
			return $spam;
		}
		if ( ! Evo_Support_Tickets::is_ticket( $row ) ) {
			return new WP_Error( 'evo_support_not_ticket', __( 'This chat is not a ticket.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$tags = $request->get_param( 'tags' );
		Evo_Support_Tickets::set_tags( $row, is_array( $tags ) ? $tags : Evo_Support_Tags::clean( (string) $tags ), get_current_user_id() );

		return self::response(
			array(
				'conversation' => Evo_Support_Conversations::present_for_team( Evo_Support_Conversations::find( (int) $row['id'] ), get_current_user_id() ),
				'tags'         => Evo_Support_Tickets::tags_in_use(),
			)
		);
	}

	public static function team_ticket( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}
		$spam = self::in_spam( $row );
		if ( $spam ) {
			return $spam;
		}
		if ( Evo_Support_Blocks::of_visitor( Evo_Support_Visitors::find( (int) $row['visitor'] ) ) ) {
			return new WP_Error( 'evo_support_blocked', __( 'This visitor is blocked.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$assigned = $request->get_param( 'assigned' );
		if ( null !== $assigned && (int) $assigned > 0 && ! Evo_Support_Team::is_member( (int) $assigned ) ) {
			return new WP_Error( 'evo_support_not_member', __( 'Only a member of the team can take a chat.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$made = Evo_Support_Tickets::make(
			(int) $request['id'],
			array(
				'subject'  => (string) $request->get_param( 'subject' ),
				'priority' => (string) $request->get_param( 'priority' ),
				'assigned' => null === $assigned ? null : (int) $assigned,
				'then'     => (string) $request->get_param( 'then' ),
				'until'    => (int) floor( (int) $request->get_param( 'until' ) / 1000 ),
				'tell'     => rest_sanitize_boolean( $request->get_param( 'tell' ) ),
				'by'       => get_current_user_id(),
			)
		);

		if ( is_wp_error( $made ) ) {
			return $made;
		}

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_team( $made, get_current_user_id() ) ) );
	}

	public static function team_new_ticket( WP_REST_Request $request ) {
		$assigned = (int) $request->get_param( 'assigned' );
		if ( $assigned > 0 && ! Evo_Support_Team::is_member( $assigned ) ) {
			return new WP_Error( 'evo_support_not_member', __( 'Only a member of the team can take a chat.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$user   = get_current_user_id();
		$opened = Evo_Support_Tickets::open(
			array(
				'source'    => 'team',
				'email'     => (string) $request->get_param( 'email' ),
				'name'      => (string) $request->get_param( 'name' ),
				'subject'   => (string) $request->get_param( 'subject' ),
				'text'      => (string) $request->get_param( 'text' ),
				'priority'  => (string) $request->get_param( 'priority' ),
				'assigned'  => $request->has_param( 'assigned' ) ? $assigned : $user,
				'then'      => (string) $request->get_param( 'then' ),
				'client_id' => (string) $request->get_param( 'client_id' ),
				'by'        => $user,
			)
		);

		if ( is_wp_error( $opened ) ) {
			return $opened;
		}

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_team( $opened['conversation'], $user ) ) );
	}

	public static function team_close( WP_REST_Request $request ) {
		$spam = self::refused_in_spam( $request );
		if ( $spam ) {
			return $spam;
		}

		return self::team_act( $request, static function ( $id ) {
			Evo_Support_Conversations::close( $id, get_current_user_id() );
		} );
	}

	public static function team_reopen( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );

		if ( $row && Evo_Support_Blocks::of_visitor( Evo_Support_Visitors::find( (int) $row['visitor'] ) ) ) {
			return new WP_Error( 'evo_support_blocked', __( 'This visitor is blocked.', 'evo-support' ), array( 'status' => 409 ) );
		}
		$spam = self::in_spam( $row );
		if ( $spam ) {
			return $spam;
		}

		return self::team_act( $request, static function ( $id ) {
			Evo_Support_Conversations::reopen( $id, get_current_user_id() );
		} );
	}

	public static function team_delete( WP_REST_Request $request ) {
		$id  = (int) $request['id'];
		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row ) {
			return self::no_conversation();
		}

		if ( in_array( $row['status'], array( 'open', 'closed' ), true ) ) {
			if ( ! Evo_Support_Conversations::trash( $id, get_current_user_id() ) ) {
				return new WP_Error( 'evo_support_changed', __( 'It changed meanwhile. Try again.', 'evo-support' ), array( 'status' => 409 ) );
			}

			return self::response( array( 'trashed' => $id ) );
		}

		Evo_Support_Privacy::delete_conversation( $id );

		return self::response( array( 'deleted' => $id ) );
	}

	public static function team_restore( WP_REST_Request $request ) {
		$id  = (int) $request['id'];
		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row ) {
			return self::no_conversation();
		}

		Evo_Support_Conversations::restore( $id, get_current_user_id() );

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_team( (array) Evo_Support_Conversations::find( $id ), get_current_user_id() ) ) );
	}

	public static function team_spam( WP_REST_Request $request ) {
		$id  = (int) $request['id'];
		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}

		$held = Evo_Support_Conversations::mark_spam( $id, get_current_user_id() );
		if ( false === $held ) {
			return new WP_Error( 'evo_support_changed', __( 'It changed meanwhile. Try again.', 'evo-support' ), array( 'status' => 409 ) );
		}

		return self::response(
			array(
				'conversation' => Evo_Support_Conversations::present_for_team( (array) Evo_Support_Conversations::find( $id ), get_current_user_id() ),
				'held'         => $held,
			)
		);
	}

	public static function team_not_spam( WP_REST_Request $request ) {
		$id  = (int) $request['id'];
		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}

		Evo_Support_Conversations::not_spam( $id, get_current_user_id() );

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_team( (array) Evo_Support_Conversations::find( $id ), get_current_user_id() ) ) );
	}

	public static function team_star( WP_REST_Request $request ) {
		$id  = (int) $request['id'];
		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}

		$user = get_current_user_id();
		Evo_Support_Conversations::star( $id, $user, (bool) $request->get_param( 'on' ) );

		return self::response( array( 'starred' => Evo_Support_Conversations::starred( $id, $user ) ) );
	}

	public static function team_visitor_email( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}
		$spam = self::in_spam( $row );
		if ( $spam ) {
			return $spam;
		}

		$visitor = Evo_Support_Visitors::find( (int) $row['visitor'] );
		if ( ! $visitor ) {
			return self::no_conversation();
		}
		if ( (int) $visitor['user_id'] > 0 ) {
			return new WP_Error( 'evo_support_email_account', __( 'This customer is signed in. Their email is the one of their account, which they change in their profile.', 'evo-support' ), array( 'status' => 409 ) );
		}
		if ( 'signed' === (string) ( $visitor['identity'] ?? '' ) ) {
			return new WP_Error( 'evo_support_email_signed', __( 'This customer is signed in on their website, which gives their email on every page.', 'evo-support' ), array( 'status' => 409 ) );
		}

		$email = sanitize_email( trim( (string) $request->get_param( 'email' ) ) );
		if ( ! preg_match( '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $email ) || ! is_email( $email ) ) {
			return new WP_Error( 'evo_support_email', __( 'This address looks wrong. Check it and save again.', 'evo-support' ), array( 'status' => 400 ) );
		}
		$before = (string) $visitor['email'];
		if ( 0 === strcasecmp( $email, $before ) ) {
			return new WP_Error( 'evo_support_same_email', __( 'This is their email already.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( Evo_Support_Visitors::email_refused( $visitor, $email ) ) {
			return new WP_Error( 'evo_support_email_member', __( 'This email belongs to an account on this site. Its owner writes to you signed in.', 'evo-support' ), array( 'status' => 409 ) );
		}
		if ( Evo_Support_Blocks::email_held( $email ) ) {
			return new WP_Error( 'evo_support_email_blocked', __( 'This email is blocked. Unblock it first to give it to this customer.', 'evo-support' ), array( 'status' => 409 ) );
		}

		Evo_Support_Visitors::update( (int) $visitor['id'], array( 'email' => $email ), false );
		Evo_Support_Messages::event(
			(int) $row['id'],
			'email_edited',
			array(
				'by'     => get_current_user_id(),
				'email'  => $email,
				'before' => $before,
			)
		);
		Evo_Support_Conversations::announce( (int) $row['id'], 'email' );
		Evo_Support_Visitors::tell_team( (int) $visitor['id'] );

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_team( Evo_Support_Conversations::find( (int) $row['id'] ), get_current_user_id() ) ) );
	}

	public static function team_read( WP_REST_Request $request ) {
		return self::team_act( $request, static function ( $id ) use ( $request ) {
			Evo_Support_Messages::read( $id, 'u' . get_current_user_id(), (int) $request->get_param( 'message' ) );
		} );
	}

	public static function team_reaction( WP_REST_Request $request ) {
		$message = Evo_Support_Messages::find( (int) $request->get_param( 'message' ) );
		if ( ! $message || $message['conversation'] !== (int) $request['id'] || 'visitor' !== $message['author_type'] || 'held' === $message['kind'] ) {
			return new WP_Error( 'evo_support_no_message', __( 'This message does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$reactions = Evo_Support_Messages::react( $message['id'], 'u' . get_current_user_id(), (string) $request->get_param( 'key' ) );

		return is_wp_error( $reactions ) ? $reactions : self::response( array( 'reactions' => (object) $reactions ) );
	}

	public static function team_events( WP_REST_Request $request ): WP_REST_Response {
		$user = get_current_user_id();
		Evo_Support_Team::heartbeat( $user );

		$after  = (int) $request->get_param( 'after' );
		$events = Evo_Support_Events::since( array( 'team' ), $after );

		return self::response(
			array(
				'events'  => $events,
				'cursor'  => empty( $events ) ? max( $after, Evo_Support_Events::last() ) : end( $events )['id'],
				'waiting' => Evo_Support_Conversations::waiting( $user ),
			)
		);
	}

	public static function team_status( WP_REST_Request $request ): WP_REST_Response {
		$user = get_current_user_id();
		Evo_Support_Team::heartbeat( $user );
		Evo_Support_Team::set_status( $user, (string) $request->get_param( 'status' ) );

		return self::response( array( 'status' => Evo_Support_Team::status( $user ) ) );
	}

	public static function team_idle( WP_REST_Request $request ): WP_REST_Response {
		$user = get_current_user_id();
		$idle = rest_sanitize_boolean( $request->get_param( 'idle' ) );
		if ( ! $idle ) {
			Evo_Support_Team::heartbeat( $user );
		}
		Evo_Support_Team::set_idle( $user, $idle );

		return self::response( array( 'idle' => Evo_Support_Team::idle( $user ) ) );
	}

	public static function team_act( WP_REST_Request $request, callable $act ) {
		$id  = (int) $request['id'];
		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row || 'held' === $row['status'] ) {
			return self::no_conversation();
		}

		$act( $id );

		return self::response( array( 'conversation' => Evo_Support_Conversations::present_for_team( Evo_Support_Conversations::find( $id ), get_current_user_id() ) ) );
	}

	private static function in_spam( ?array $row ): ?WP_Error {
		if ( ! $row || Evo_Support_Conversations::SPAM !== $row['status'] ) {
			return null;
		}

		return new WP_Error( 'evo_support_spam', __( 'This is in Spam. Press Not spam first.', 'evo-support' ), array( 'status' => 409 ) );
	}

	private static function refused_in_spam( WP_REST_Request $request ): ?WP_Error {
		return self::in_spam( Evo_Support_Conversations::find( (int) $request['id'] ) );
	}

	public static function visitors_conversation( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );

		if ( ! $row || ! Evo_Support_Conversations::belongs_to( $row, Evo_Support_Visitors::current( false ) ) ) {
			return self::no_conversation();
		}

		return $row;
	}

	public static function team_for_visitors( int $department = 0, bool $away = false ): array {
		$here    = self::online_cached();
		$answers = $away ? array() : ( 0 === $department ? $here['here'] : (array) ( $here['by'][ $department ] ?? ( Evo_Support_Hours::team_answers( $department ) ? Evo_Support_Departments::online( $department ) : array() ) ) );
		$members = array_map(
			static function ( $id ) use ( $answers, $department ) {
				$member           = Evo_Support_Identities::present_on( (int) $id, $department );
				$member['online'] = in_array( (int) $id, $answers, true );
				return $member;
			},
			$department > 0 ? Evo_Support_Departments::members( $department ) : Evo_Support_Offers::members()
		);
		$members = Evo_Support_Identities::online_together( $members );
		usort(
			$members,
			static function ( $a, $b ) {
				return (int) $b['online'] - (int) $a['online'];
			}
		);

		$shown = array();
		$kept  = array();
		foreach ( $members as $member ) {
			$key = (int) ( $member['as'] ?? 0 ) > 0 ? 'i' . $member['as'] : 'u' . $member['id'];
			if ( ! isset( $shown[ $key ] ) && count( $shown ) >= 5 ) {
				continue;
			}
			$shown[ $key ] = true;
			unset( $member['title'] );
			$kept[] = $member;
		}

		return $kept;
	}

	private static function online_cached( string $website = '' ): array {
		$online = get_transient( Evo_Support_Team::ONLINE_CACHE );

		if ( ! is_array( $online ) || ! isset( $online['by'] ) || defined( 'EVO_SUPPORT_TESTING' ) ) {
			$by = array();
			foreach ( Evo_Support_Departments::all() as $department ) {
				$id        = (int) $department['id'];
				$by[ $id ] = Evo_Support_Hours::team_answers( $id ) ? array_values( array_map( 'intval', Evo_Support_Departments::online( $id ) ) ) : array();
			}
			$online = array( 'by' => $by );
			set_transient( Evo_Support_Team::ONLINE_CACHE, $online, class_exists( 'Evo_Support_Cloud' ) && Evo_Support_Cloud::active() ? Evo_Support_Team::HERE_FOR : 15 );
		}

		$here = array();
		$by   = array();
		foreach ( Evo_Support_Offers::get( $website )['departments'] as $department ) {
			$id = (int) $department;
			$by[ $id ] = isset( $online['by'][ $id ] ) ? (array) $online['by'][ $id ] : ( Evo_Support_Hours::team_answers( $id ) ? array_values( array_map( 'intval', Evo_Support_Departments::online( $id ) ) ) : array() );
			$here      = array_merge( $here, $by[ $id ] );
		}

		return array(
			'here' => array_values( array_unique( $here ) ),
			'by'   => $by,
		);
	}

	public static function who_answers( string $website ): array {
		$online = self::online_cached( $website );

		return array(
			'online' => count( $online['here'] ) > 0,
			'here'   => $online['here'],
			'by'     => Evo_Support_Departments::one() ? null : (object) $online['by'],
		);
	}

	private static function unread_for_visitor( array $row ): int {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'messages' );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE conversation = %d AND id > %d AND author_type IN ('team','bot') AND kind IN ('text','email')", $table, $row['id'], $row['visitor_read'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private static function no_conversation(): WP_Error {
		return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}
