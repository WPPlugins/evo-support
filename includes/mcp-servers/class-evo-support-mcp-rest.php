<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_MCP_Rest {

	const SIGN_IN = 600;

	public static function routes( $ns ): void {
		$one  = '/settings/mcp-servers/(?P<id>\d+)';
		$call = '/chat/(?P<id>\d+)/tool-calls/(?P<call>\d+)';

		register_rest_route(
			$ns,
			'/settings/mcp-servers',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'list' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'add' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
					'args'                => array(
						'url'    => array(
							'type'     => 'string',
							'required' => true,
						),
						'name'   => array(
							'type'    => 'string',
							'default' => '',
						),
						'auth'   => array(
							'type'    => 'string',
							'default' => 'none',
							'enum'    => array( 'none', 'header', 'oauth' ),
						),
						'header' => array(
							'type'    => 'string',
							'default' => 'Authorization',
						),
						'token'  => array(
							'type'    => 'string',
							'default' => '',
						),
					),
				),
			)
		);
		register_rest_route(
			$ns,
			$one,
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'one' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'save' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'remove' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			$one . '/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'test' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
			)
		);
		register_rest_route(
			$ns,
			$one . '/tools',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'tools' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
			)
		);
		register_rest_route(
			$ns,
			$one . '/oauth',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'sign_in' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'sign_out' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			$one . '/calls',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'calls' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
				'args'                => array(
					'page' => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			$one . '/usage',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'usage' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/mcp-servers/oauth/callback',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'callback' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/mcp-client',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'client_document' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$ns,
			'/chat/(?P<id>\d+)/tool-calls',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'chat_calls' ),
				'permission_callback' => array( __CLASS__, 'may_read' ),
			)
		);
		register_rest_route(
			$ns,
			$call,
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'chat_call' ),
				'permission_callback' => array( __CLASS__, 'may_read' ),
			)
		);
		register_rest_route(
			$ns,
			$call . '/approve',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'approve' ),
				'permission_callback' => array( __CLASS__, 'may_decide_route' ),
			)
		);
		register_rest_route(
			$ns,
			$call . '/decline',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'decline' ),
				'permission_callback' => array( __CLASS__, 'may_decide_route' ),
				'args'                => array(
					'note' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/chat/tool-calls/(?P<call>\d+)/cancel',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'cancel' ),
				'permission_callback' => array( __CLASS__, 'owns_call' ),
			)
		);
	}

	public static function may_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	public static function may_decide_route( WP_REST_Request $request ) {
		if ( ! self::may_read() ) {
			return false;
		}

		$call = self::call_of( $request );

		return is_wp_error( $call ) ? $call : self::may_decide( $call );
	}

	public static function owns_call( WP_REST_Request $request ) {
		$visitor = Evo_Support_Rest::is_visitor();
		if ( true !== $visitor ) {
			return $visitor;
		}

		$call = Evo_Support_Tool_Calls::find( (int) $request['call'] );
		$row  = $call ? Evo_Support_Conversations::find( (int) $call['conversation_id'] ) : null;

		return $row && Evo_Support_Conversations::belongs_to( $row, Evo_Support_Visitors::current( false ) ) ? true : new WP_Error( 'evo_support_tool_missing', __( 'That request is gone.', 'evo-support' ), array( 'status' => 404 ) );
	}

	public static function may_read(): bool {
		return Evo_Support_Rest::is_team();
	}

	public static function list(): WP_REST_Response {
		return new WP_REST_Response( Evo_Support_MCP_Servers::settings_data() );
	}

	public static function add( WP_REST_Request $request ) {
		$added = Evo_Support_MCP_Servers::add( $request->get_params(), get_current_user_id() );

		return is_wp_error( $added ) ? $added : new WP_REST_Response( $added );
	}

	public static function one( WP_REST_Request $request ) {
		$server = Evo_Support_MCP_Servers::find( (int) $request['id'] );

		return null === $server ? Evo_Support_MCP_Servers::gone() : new WP_REST_Response( array( 'server' => Evo_Support_MCP_Servers::present( $server ) ) );
	}

	public static function save( WP_REST_Request $request ) {
		$saved = Evo_Support_MCP_Servers::save( (int) $request['id'], (array) $request->get_json_params() );

		return is_wp_error( $saved ) ? $saved : new WP_REST_Response( array( 'server' => $saved ) );
	}

	public static function remove( WP_REST_Request $request ) {
		return Evo_Support_MCP_Servers::remove( (int) $request['id'] ) ? new WP_REST_Response( array( 'removed' => true ) ) : Evo_Support_MCP_Servers::gone();
	}

	public static function test( WP_REST_Request $request ) {
		$result = Evo_Support_MCP_Servers::test( (int) $request['id'] );

		return is_wp_error( $result ) ? $result : new WP_REST_Response( $result );
	}

	public static function tools( WP_REST_Request $request ) {
		$body  = (array) $request->get_json_params();
		$saved = Evo_Support_MCP_Servers::save_tools( (int) $request['id'], (array) ( $body['tools'] ?? array() ), array_map( 'strval', (array) ( $body['accept'] ?? array() ) ) );

		return is_wp_error( $saved ) ? $saved : new WP_REST_Response( array( 'server' => $saved ) );
	}

	public static function redirect_url(): string {
		return rest_url( Evo_Support_Rest::NS . '/mcp-servers/oauth/callback' );
	}

	public static function document_url(): string {
		return rest_url( Evo_Support_Rest::NS . '/mcp-client' );
	}

	public static function client_document(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'client_id'                  => self::document_url(),
				'client_name'                => self::client_name(),
				'client_uri'                 => home_url( '/' ),
				'redirect_uris'              => array( self::redirect_url() ),
				'grant_types'                => array( 'authorization_code', 'refresh_token' ),
				'response_types'             => array( 'code' ),
				'token_endpoint_auth_method' => 'none',
			)
		);
	}

	private static function client_name(): string {
		/* translators: %s: the site's name */
		return sprintf( __( 'Evo Support on %s', 'evo-support' ), wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) );
	}

	public static function sign_in( WP_REST_Request $request ) {
		$server = Evo_Support_MCP_Servers::find( (int) $request['id'] );
		if ( null === $server ) {
			return Evo_Support_MCP_Servers::gone();
		}

		$ai = Evo_Support_MCP_Servers::ai();
		if ( ! $ai ) {
			return new WP_Error( 'evo_support_mcp_unavailable', Evo_Support_AI::status()['message'], array( 'status' => 400 ) );
		}

		$body  = (array) $request->get_json_params();
		$oauth = $ai->mcp_oauth( (string) $server['url'], Evo_Support_MCP_Servers::owner( (int) $server['id'] ), (string) $server['network'] );
		$start = $oauth->start(
			array(
				'redirect' => self::redirect_url(),
				'document' => self::document_url(),
				'name'     => self::client_name(),
				'id'       => trim( sanitize_text_field( (string) ( $body['clientId'] ?? '' ) ) ),
				'secret'   => trim( (string) ( $body['clientSecret'] ?? '' ) ),
			)
		);

		if ( is_wp_error( $start ) ) {
			return new WP_Error( $start->get_error_code(), $start->get_error_message(), array_merge( (array) $start->get_error_data(), array( 'status' => 400 ) ) );
		}

		set_transient(
			self::state_key( (string) $start['state'] ),
			array(
				'server'   => (int) $server['id'],
				'verifier' => (string) $start['verifier'],
				'user'     => get_current_user_id(),
			),
			self::SIGN_IN
		);

		return new WP_REST_Response(
			array(
				'url' => (string) $start['url'],
				'how' => (string) $start['how'],
			)
		);
	}

	private static function state_key( string $state ): string {
		return 'evo_support_mcp_state_' . md5( $state );
	}

	public static function callback( WP_REST_Request $request ): WP_REST_Response {
		$state = (string) $request->get_param( 'state' );
		$kept  = '' !== $state ? get_transient( self::state_key( $state ) ) : false;

		if ( ! is_array( $kept ) ) {
			return self::back( 0, 'state' );
		}

		delete_transient( self::state_key( $state ) );

		$user   = (int) apply_filters( 'evo_support_mcp_callback_user', (int) wp_validate_auth_cookie( '', 'logged_in' ) );
		$server = Evo_Support_MCP_Servers::find( (int) $kept['server'] );

		if ( $user <= 0 || $user !== (int) $kept['user'] || ! user_can( $user, 'manage_options' ) || null === $server ) {
			return self::back( (int) $kept['server'], 'state' );
		}

		$code = (string) $request->get_param( 'code' );
		if ( '' === $code ) {
			return self::back( (int) $server['id'], 'refused' );
		}

		$ai   = Evo_Support_MCP_Servers::ai();
		$done = $ai ? $ai->mcp_oauth( (string) $server['url'], Evo_Support_MCP_Servers::owner( (int) $server['id'] ), (string) $server['network'] )->finish( $code, (string) $kept['verifier'], self::redirect_url() ) : new WP_Error( 'evo_support_mcp_unavailable', '' );

		if ( is_wp_error( $done ) ) {
			return self::back( (int) $server['id'], 'failed' );
		}

		$read = Evo_Support_MCP_Servers::signed( $server, $user );

		return self::back( (int) $server['id'], is_wp_error( $read ) ? 'failed' : 'signed' );
	}

	private static function back( int $id, string $how ): WP_REST_Response {
		$url      = add_query_arg( 'signin', $how, admin_url( 'admin.php?page=' . Evo_Support_Admin::MENU . '-settings' ) ) . '#/mcp' . ( $id > 0 ? '/' . $id : '' );
		$response = new WP_REST_Response( null, 302 );
		$response->header( 'Location', $url );

		return $response;
	}

	public static function sign_out( WP_REST_Request $request ) {
		$server = Evo_Support_MCP_Servers::find( (int) $request['id'] );
		if ( null === $server ) {
			return Evo_Support_MCP_Servers::gone();
		}

		Evo_Support_MCP_Servers::sign_out( $server );

		return new WP_REST_Response( array( 'server' => Evo_Support_MCP_Servers::present( (array) Evo_Support_MCP_Servers::find( (int) $server['id'] ) ) ) );
	}

	public static function calls( WP_REST_Request $request ) {
		if ( null === Evo_Support_MCP_Servers::find( (int) $request['id'] ) ) {
			return Evo_Support_MCP_Servers::gone();
		}

		return new WP_REST_Response( Evo_Support_Tool_Calls::of_server( (int) $request['id'], (int) $request->get_param( 'page' ) ) );
	}

	public static function usage( WP_REST_Request $request ) {
		if ( null === Evo_Support_MCP_Servers::find( (int) $request['id'] ) ) {
			return Evo_Support_MCP_Servers::gone();
		}

		return new WP_REST_Response( array( 'month' => Evo_Support_Tool_Calls::month_of_server( (int) $request['id'] ) ) );
	}

	private static function call_of( WP_REST_Request $request ) {
		$call = Evo_Support_Tool_Calls::find( (int) $request['call'] );

		if ( null === $call || (int) $call['conversation_id'] !== (int) $request['id'] ) {
			return new WP_Error( 'evo_support_tool_missing', __( 'That call is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return $call;
	}

	public static function chat_calls( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );
		if ( ! $row ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( Evo_Support_Tool_Calls::side( $row ) );
	}

	public static function chat_call( WP_REST_Request $request ) {
		$call = self::call_of( $request );

		return is_wp_error( $call ) ? $call : new WP_REST_Response( array( 'call' => Evo_Support_Tool_Calls::present( $call ) ) );
	}

	private static function may_decide( array $call ) {
		return Evo_Support_Tool_Calls::may_approve( get_current_user_id(), $call ) ? true : new WP_Error( 'evo_support_tool_forbidden', __( 'Only administrators approve the requests of this server.', 'evo-support' ), array( 'status' => 403 ) );
	}

	public static function approve( WP_REST_Request $request ) {
		$call = self::call_of( $request );
		if ( is_wp_error( $call ) ) {
			return $call;
		}

		$may = self::may_decide( $call );
		if ( is_wp_error( $may ) ) {
			return $may;
		}

		$body  = (array) $request->get_json_params();
		$input = isset( $body['input'] ) && is_array( $body['input'] ) ? $body['input'] : null;
		$done  = Evo_Support_Tool_Calls::approve( $call, get_current_user_id(), $input );

		return is_wp_error( $done ) ? $done : new WP_REST_Response( array( 'call' => Evo_Support_Tool_Calls::present( $done ) ) );
	}

	public static function decline( WP_REST_Request $request ) {
		$call = self::call_of( $request );
		if ( is_wp_error( $call ) ) {
			return $call;
		}

		$may = self::may_decide( $call );
		if ( is_wp_error( $may ) ) {
			return $may;
		}

		$done = Evo_Support_Tool_Calls::decline( $call, get_current_user_id(), (string) $request->get_param( 'note' ) );

		return is_wp_error( $done ) ? $done : new WP_REST_Response( array( 'call' => Evo_Support_Tool_Calls::present( $done ) ) );
	}

	public static function cancel( WP_REST_Request $request ) {
		$call = Evo_Support_Tool_Calls::find( (int) $request['call'] );
		$row  = $call ? Evo_Support_Conversations::find( (int) $call['conversation_id'] ) : null;

		if ( ! $call || ! $row || ! Evo_Support_Conversations::belongs_to( $row, Evo_Support_Visitors::current( false ) ) ) {
			return new WP_Error( 'evo_support_tool_missing', __( 'That request is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$done = Evo_Support_Tool_Calls::cancel( $call );

		return is_wp_error( $done ) ? $done : new WP_REST_Response( array( 'card' => Evo_Support_Tool_Calls::card( $done ) ) );
	}
}
