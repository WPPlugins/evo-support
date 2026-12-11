<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Assistants_Rest {

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
	}

	public static function routes( $ns ): void {
		$one = '/settings/ai-connections/(?P<connection>site:[a-z0-9_-]{1,40}|c\d{1,9})';

		register_rest_route(
			$ns,
			'/settings/ai-connections',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'connections' ),
					'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'connect' ),
					'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_administer' ),
					'args'                => array(
						'provider' => array(
							'type'     => 'string',
							'required' => true,
						),
						'key'      => array(
							'type'    => 'string',
							'default' => '',
						),
						'name'     => array(
							'type'    => 'string',
							'default' => '',
						),
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/ai-key-test',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'test_key' ),
				'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_administer' ),
				'args'                => array(
					'provider' => array(
						'type'     => 'string',
						'required' => true,
					),
					'key'      => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
		register_rest_route(
			$ns,
			$one,
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'change' ),
					'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_administer' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'disconnect' ),
					'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_administer' ),
				),
			)
		);
		register_rest_route(
			$ns,
			$one . '/models',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'models' ),
				'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/settings/ai-cap',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'cap' ),
				'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_administer' ),
				'args'                => array(
					'cap' => array(
						'type'     => 'number',
						'required' => true,
						'minimum'  => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/fast-replies/(?P<where>(?:address|form):[a-z0-9_-]{1,64})',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'fast' ),
					'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'save_fast' ),
					'permission_callback' => array( 'Evo_Support_AI_Rest', 'may_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/(?P<id>\d+)/fast-review',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'review' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				'args'                => array(
					'review' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'approved', 'flagged' ),
					),
					'note'   => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/fast-month',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'month' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
			)
		);
	}

	public static function connections(): WP_REST_Response {
		return self::response( array( 'connections' => Evo_Support_AI_Connections::listed() ) );
	}

	public static function connect( WP_REST_Request $request ) {
		$made = Evo_Support_AI_Connections::add( (string) $request->get_param( 'provider' ), (string) $request->get_param( 'key' ), (string) $request->get_param( 'name' ) );
		if ( is_wp_error( $made ) ) {
			return $made;
		}

		return self::response( self::with_list( array( 'connection' => $made ) ) );
	}

	public static function test_key( WP_REST_Request $request ) {
		$provider = sanitize_key( (string) $request->get_param( 'provider' ) );
		$key      = (string) preg_replace( '/\s+/', '', (string) $request->get_param( 'key' ) );

		if ( '' === $key ) {
			return new WP_Error( 'evo_support_ai_no_key', __( 'Paste the API key of your account.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$instance = Evo_Support_AI::available() ? Evo_Support_AI::provider( $provider, $key ) : null;
		if ( null === $instance ) {
			return new WP_Error( 'evo_support_ai_provider', __( 'That provider is not offered here.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$models = $instance->models( array( 'fresh' => true ) );

		return self::response(
			is_wp_error( $models )
				? array(
					'working' => false,
					'error'   => Evo_Support_AI::said( $models->get_error_message() ),
				)
				: array( 'working' => true )
		);
	}

	public static function change( WP_REST_Request $request ) {
		$id     = (string) $request->get_param( 'connection' );
		$fields = (array) $request->get_json_params();
		$done   = null;

		if ( array_key_exists( 'key', $fields ) ) {
			$done = Evo_Support_AI_Connections::check( $id, (string) $fields['key'] );
		}
		if ( ! is_wp_error( $done ) && array_key_exists( 'name', $fields ) ) {
			$done = Evo_Support_AI_Connections::rename( $id, (string) $fields['name'] );
		}
		if ( null === $done ) {
			return new WP_Error( 'evo_support_ai_connection', __( 'Give a new key or a name.', 'evo-support' ), array( 'status' => 400 ) );
		}

		return is_wp_error( $done ) ? $done : self::response( self::with_list( array( 'connection' => $done ) ) );
	}

	public static function disconnect( WP_REST_Request $request ) {
		if ( ! Evo_Support_AI_Connections::remove( (string) $request->get_param( 'connection' ) ) ) {
			return new WP_Error( 'evo_support_ai_connection', __( 'That provider is not set up any more.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return self::response( self::with_list( array( 'removed' => true ) ) );
	}

	public static function models( WP_REST_Request $request ) {
		$listing = Evo_Support_Assistant::listing_of( (string) $request->get_param( 'connection' ) );

		return null === $listing ? new WP_Error( 'evo_support_ai_connection', __( 'That provider is not set up any more.', 'evo-support' ), array( 'status' => 404 ) ) : self::response( $listing );
	}

	private static function with_list( array $answer ): array {
		$data = Evo_Support_Assistant::settings_data();

		return $answer + array(
			'connections' => $data['connections'],
			'keys'        => $data['keys'],
			'list'        => $data['list'],
		);
	}

	public static function cap( WP_REST_Request $request ): WP_REST_Response {
		Evo_Support_AI_Caps::save_site_cap( $request->get_param( 'cap' ) );

		return self::response( array( 'caps' => Evo_Support_AI_Caps::present() ) );
	}

	public static function fast( WP_REST_Request $request ) {
		$where = (string) $request->get_param( 'where' );
		if ( ! Evo_Support_Fast_Replies::valid( $where ) ) {
			return new WP_Error( 'evo_support_fast_place', __( 'That address or form is not there.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return self::response( self::fast_answer( $where ) );
	}

	public static function save_fast( WP_REST_Request $request ) {
		$where = (string) $request->get_param( 'where' );
		$saved = Evo_Support_Fast_Replies::save( $where, (array) $request->get_json_params() );

		return is_wp_error( $saved ) ? $saved : self::response( self::fast_answer( $where ) );
	}

	private static function fast_answer( string $where ): array {
		$assistants = array();
		foreach ( Evo_Support_Assistants::index() as $id => $card ) {
			$assistants[] = array(
				'id'    => (int) $id,
				'name'  => (string) $card['name'],
				'photo' => (string) $card['photo'],
				'ready' => empty( $card['paused'] ) && Evo_Support_Assistants::keyed( $card ),
			);
		}

		return array(
			'fast'       => Evo_Support_Fast_Replies::get( $where ),
			'assistants' => $assistants,
			'ack'        => (bool) Evo_Support_Settings::get( 'mailAck' ),
		);
	}

	public static function review( WP_REST_Request $request ) {
		$id  = (int) $request->get_param( 'id' );
		$row = Evo_Support_Conversations::find( $id );
		if ( ! $row ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'That conversation is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$done = Evo_Support_Fast_Replies::review( $id, (string) $request->get_param( 'review' ), get_current_user_id(), (string) $request->get_param( 'note' ) );

		return is_wp_error( $done ) ? $done : self::response(
			array(
				'review'  => $done,
				'outcome' => Evo_Support_Fast_Replies::outcome( $id ),
			)
		);
	}

	public static function month(): WP_REST_Response {
		return self::response( array( 'month' => Evo_Support_Fast_Replies::month() ) );
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Assistants_Rest', 'init' ) );
