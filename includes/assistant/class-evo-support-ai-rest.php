<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_AI_Rest {

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
	}

	public static function routes( $ns ): void {
		$provider = array(
			'type'     => 'string',
			'required' => true,
			'enum'     => array_keys( Evo_Support_AI::PROVIDERS ),
		);
		$one      = '/settings/assistants/(?P<id>\d+)';

		register_rest_route(
			$ns,
			'/settings/assistants',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'settings' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'create' ),
					'permission_callback' => array( __CLASS__, 'may_manage' ),
					'args'                => array(
						'name' => array(
							'type'     => 'string',
							'required' => true,
						),
						'from' => array(
							'type'    => 'integer',
							'default' => 0,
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
			$one . '/usage',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'usage' ),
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
			$one . '/errors',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'errors' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
			)
		);
		register_rest_route(
			$ns,
			$one . '/try',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'try_question' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
				'args'                => array(
					'question' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			$one . '/key',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'own_key' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
				'args'                => array(
					'key'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'provider' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/ai-models',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'models' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
				'args'                => array(
					'provider'  => $provider,
					'assistant' => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/ai-keys',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'key' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
				'args'                => array(
					'provider' => $provider,
					'key'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'answer'   => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/ai-keys/check',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'check' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
				'args'                => array( 'provider' => $provider ),
			)
		);
		$endpoint = array(
			'type'              => 'string',
			'required'          => true,
			'validate_callback' => static function ( $value ) {
				return is_string( $value ) && Evo_Support_AI_Endpoints::is( $value );
			},
		);
		register_rest_route(
			$ns,
			'/settings/ai-endpoints',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'endpoint' ),
				'permission_callback' => array( __CLASS__, 'may_administer' ),
				'args'                => array(
					'provider' => $endpoint,
					'address'  => array( 'type' => 'string' ),
					'local'    => array( 'type' => 'boolean' ),
					'stream'   => array( 'type' => 'boolean' ),
					'vision'   => array( 'type' => 'boolean' ),
					'name'     => array( 'type' => 'string' ),
					'models'   => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'key'       => array( 'type' => array( 'string', 'null' ) ),
					'remove'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'assistant' => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/ai-endpoints/tools',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'endpoint_tools' ),
				'permission_callback' => array( __CLASS__, 'may_administer' ),
				'args'                => array(
					'provider'  => $endpoint,
					'model'     => array(
						'type'     => 'string',
						'required' => true,
					),
					'assistant' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/ai-model-price',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'model_price' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
				'args'                => array(
					'provider'  => array(
						'type'              => 'string',
						'required'          => true,
						'validate_callback' => static function ( $value ) {
							return is_string( $value ) && Evo_Support_AI::offers( $value );
						},
					),
					'model'     => array(
						'type'      => 'string',
						'required'  => true,
						'minLength' => 1,
						'maxLength' => 200,
					),
					'prices'    => array(
						'type'                 => 'object',
						'properties'           => array(
							'input'      => array(
								'type'    => 'number',
								'minimum' => 0,
								'maximum' => 100000,
							),
							'output'     => array(
								'type'    => 'number',
								'minimum' => 0,
								'maximum' => 100000,
							),
							'cacheRead'  => array(
								'type'    => 'number',
								'minimum' => 0,
								'maximum' => 100000,
							),
							'cacheWrite' => array(
								'type'    => 'number',
								'minimum' => 0,
								'maximum' => 100000,
							),
						),
						'additionalProperties' => false,
					),
					'remove'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'assistant' => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/ai-prices/check',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'prices' ),
				'permission_callback' => array( __CLASS__, 'may_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/assistant/run',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'run' ),
				'permission_callback' => array( __CLASS__, 'is_signed_run' ),
				'args'                => array(
					'conversation' => array(
						'type'     => 'integer',
						'required' => true,
					),
					'message'      => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'time'         => array(
						'type'     => 'integer',
						'required' => true,
					),
					'signature'    => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	public static function may_manage(): bool {
		return current_user_can( Evo_Support_Team::MANAGE );
	}

	public static function may_administer(): bool {
		return current_user_can( 'manage_options' );
	}

	public static function endpoint( WP_REST_Request $request ) {
		$provider = (string) $request->get_param( 'provider' );
		$id       = (int) $request->get_param( 'assistant' );
		$bot      = $id > 0 ? Evo_Support_Assistants::get( $id ) : null;
		if ( $id > 0 && null === $bot ) {
			return new WP_Error( 'evo_support_assistant_missing', __( 'That assistant is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}
		if ( $bot && ! Evo_Support_AI_Endpoints::owned() ) {
			return new WP_Error( 'evo_support_ai_provider', __( 'This provider is not available here.', 'evo-support' ), array( 'status' => 400 ) );
		}
		$owner = $bot ? Evo_Support_Assistants::owner( $id ) : '';

		if ( $request->get_param( 'remove' ) ) {
			Evo_Support_AI_Endpoints::remove( $provider, $owner );
			Evo_Support_AI::sync();

			return self::response(
				array_merge(
					array(
						'endpoint' => Evo_Support_AI_Endpoints::present( $provider, $owner ),
						'models'   => array(),
					),
					$bot ? array( 'assistant' => Evo_Support_Assistant::present( (array) Evo_Support_Assistants::get( $id ) ) ) : array()
				)
			);
		}

		$given = array();
		foreach ( array( 'address', 'local', 'stream', 'vision', 'name', 'models', 'key' ) as $field ) {
			if ( $request->has_param( $field ) ) {
				$given[ $field ] = $request->get_param( $field );
			}
		}

		$answer = Evo_Support_AI_Endpoints::save( $provider, $given, $owner );
		if ( is_wp_error( $answer ) || ! $bot ) {
			return is_wp_error( $answer ) ? $answer : self::response( $answer );
		}

		$fields = array(
			'key'        => 'own',
			'connection' => '',
			'provider'   => $provider,
		);
		if ( $provider === $bot['provider'] && 'own' === $bot['key'] ) {
			$fields['model'] = (string) $bot['model'];
		}
		Evo_Support_Assistants::save( $id, $fields );
		$answer['assistant'] = Evo_Support_Assistant::present( (array) Evo_Support_Assistants::get( $id ) );

		return self::response( $answer );
	}

	public static function endpoint_tools( WP_REST_Request $request ) {
		$provider = (string) $request->get_param( 'provider' );
		$bot      = Evo_Support_Assistants::get( (int) $request->get_param( 'assistant' ) );
		$owner    = $bot ? Evo_Support_Assistant::owner_of( $bot ) : '';
		$answer   = Evo_Support_AI_Endpoints::check_tools( $provider, (string) $request->get_param( 'model' ), $owner );

		return is_wp_error( $answer ) ? $answer : self::response( $answer );
	}

	public static function is_signed_run( WP_REST_Request $request ): bool {
		return Evo_Support_Assistant::signed(
			(int) $request->get_param( 'conversation' ),
			(int) $request->get_param( 'message' ),
			(int) $request->get_param( 'time' ),
			(string) $request->get_param( 'signature' )
		);
	}

	public static function settings(): WP_REST_Response {
		return self::response( Evo_Support_Assistant::settings_data() );
	}

	public static function create( WP_REST_Request $request ) {
		$connection  = $request->get_param( 'connection' );
		$departments = $request->get_param( 'departments' );
		$id          = Evo_Support_Assistants::create(
			(string) $request->get_param( 'name' ),
			(int) $request->get_param( 'from' ),
			is_string( $connection ) ? $connection : null,
			is_array( $departments ) ? array_map( 'intval', $departments ) : array()
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		return self::response(
			array_merge(
				array(
					'assistant' => Evo_Support_Assistant::present( (array) Evo_Support_Assistants::get( $id ) ),
					'list'      => array_map( array( 'Evo_Support_Assistant', 'present' ), Evo_Support_Assistants::all() ),
				),
				self::who_answers()
			)
		);
	}

	private static function found( WP_REST_Request $request ) {
		$bot = Evo_Support_Assistants::get( (int) $request->get_param( 'id' ) );

		return null === $bot ? new WP_Error( 'evo_support_assistant_missing', __( 'That assistant is gone.', 'evo-support' ), array( 'status' => 404 ) ) : $bot;
	}

	public static function one( WP_REST_Request $request ) {
		$bot = self::found( $request );

		return is_wp_error( $bot ) ? $bot : self::state( $bot );
	}

	public static function save( WP_REST_Request $request ) {
		$bot = self::found( $request );
		if ( is_wp_error( $bot ) ) {
			return $bot;
		}

		$fields = (array) $request->get_json_params();

		$provider = (string) ( $fields['provider'] ?? $bot['provider'] );
		$model    = (string) ( $fields['model'] ?? ( $provider === $bot['provider'] ? $bot['model'] : '' ) );
		$own   = 'own' === (string) ( $fields['key'] ?? $bot['key'] );
		$owner = $own ? Evo_Support_Assistants::owner( (int) $bot['id'] ) : '';
		if ( ( array_key_exists( 'model', $fields ) || array_key_exists( 'provider', $fields ) ) && '' !== $model && Evo_Support_AI_Endpoints::is( $provider ) && true !== Evo_Support_AI_Endpoints::tools( $provider, $model, $owner ) ) {
			return new WP_Error( 'evo_support_ai_no_tools', Evo_Support_AI_Endpoints::cannot(), array( 'status' => 400 ) );
		}

		$saved = Evo_Support_Assistants::save( (int) $bot['id'], $fields );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		if ( isset( $fields['departments'] ) && is_array( $fields['departments'] ) ) {
			Evo_Support_Assistants::answer_in( (int) $bot['id'], array_map( 'intval', $fields['departments'] ) );
			Evo_Support_Assistants::reindex();
			$saved = (array) Evo_Support_Assistants::get( (int) $bot['id'] );
		}

		if ( array_key_exists( 'first', $fields ) ) {
			$first = Evo_Support_Departments::first();
			if ( ! empty( $fields['first'] ) ) {
				Evo_Support_Departments::save( (int) $first['id'], array( 'assistant' => (int) $bot['id'] ) );
			} elseif ( (int) $first['assistant'] === (int) $bot['id'] ) {
				Evo_Support_Departments::save( (int) $first['id'], array( 'assistant' => 0 ) );
			}
		}

		return self::state( $saved );
	}

	public static function remove( WP_REST_Request $request ) {
		$bot = self::found( $request );
		if ( is_wp_error( $bot ) ) {
			return $bot;
		}

		Evo_Support_Assistants::remove( (int) $bot['id'] );

		return self::response(
			array_merge(
				array( 'removed' => (int) $bot['id'] ),
				self::who_answers()
			)
		);
	}

	private static function state( array $bot ): WP_REST_Response {
		return self::response(
			array_merge(
				array(
					'assistant' => Evo_Support_Assistant::present( $bot ),
					'list'      => array_map( array( 'Evo_Support_Assistant', 'present' ), Evo_Support_Assistants::all() ),
				),
				self::who_answers()
			)
		);
	}

	private static function who_answers(): array {
		return array(
			'first' => (int) Evo_Support_Departments::first()['assistant'],
		);
	}

	public static function usage( WP_REST_Request $request ) {
		$bot = self::found( $request );
		if ( is_wp_error( $bot ) ) {
			return $bot;
		}

		return self::response(
			array_merge(
				Evo_Support_AI_Usage::rows( (int) $bot['id'], (int) $request->get_param( 'page' ) ),
				array(
					'month'   => Evo_Support_AI_Usage::month( '', null, (int) $bot['id'] ),
					'outside' => Evo_Support_AI_Usage::tools_month( (int) $bot['id'] ),
					'tools'   => Evo_Support_Tool_Calls::by_tool( (int) $bot['id'] ),
				)
			)
		);
	}

	public static function errors( WP_REST_Request $request ) {
		$bot = self::found( $request );

		return is_wp_error( $bot ) ? $bot : self::response( array( 'rows' => Evo_Support_AI_Usage::errors( (int) $bot['id'] ) ) );
	}

	public static function key( WP_REST_Request $request ): WP_REST_Response {
		$provider = (string) $request->get_param( 'provider' );
		$key      = preg_replace( '/\s+/', '', (string) $request->get_param( 'key' ) );
		$answer   = Evo_Support_Assistant::check_key( $provider, (string) $key );
		$bot      = Evo_Support_Assistants::get( (int) $request->get_param( 'answer' ) );

		if ( $bot && ! empty( $answer['key']['working'] ) ) {
			Evo_Support_Assistants::save(
				(int) $bot['id'],
				array(
					'provider' => $provider,
					'key'      => 'site',
					'model'    => '',
				)
			);
			$first = Evo_Support_Departments::first();
			if ( 0 === (int) $first['assistant'] || null === Evo_Support_Assistants::get( (int) $first['assistant'] ) ) {
				Evo_Support_Departments::save( (int) $first['id'], array( 'assistant' => (int) $bot['id'] ) );
			}
		}

		Evo_Support_Assistants::reindex();

		return self::response( $answer );
	}

	public static function models( WP_REST_Request $request ): WP_REST_Response {
		return self::response( Evo_Support_Assistant::listing( (string) $request->get_param( 'provider' ), (int) $request->get_param( 'assistant' ) ) );
	}

	public static function check( WP_REST_Request $request ) {
		$provider = (string) $request->get_param( 'provider' );
		$key      = Evo_Support_AI::key( $provider );

		if ( '' === $key ) {
			return new WP_Error( 'evo_support_ai_no_key', __( 'Save the key of your provider first.', 'evo-support' ), array( 'status' => 400 ) );
		}

		return self::response( Evo_Support_Assistant::check_key( $provider, $key ) );
	}

	public static function own_key( WP_REST_Request $request ) {
		$answer = Evo_Support_Assistant::check_own_key( (int) $request->get_param( 'id' ), (string) preg_replace( '/\s+/', '', (string) $request->get_param( 'key' ) ), (string) $request->get_param( 'provider' ) );

		return is_wp_error( $answer ) ? $answer : self::response( $answer );
	}

	public static function prices() {
		$prices = Evo_Support_AI::check_prices();

		if ( null === $prices ) {
			return new WP_Error( 'evo_support_ai_unavailable', Evo_Support_AI::status()['message'], array( 'status' => 400 ) );
		}

		$newer   = (bool) $prices['newer'];
		$changes = (array) $prices['changes'];
		unset( $prices['newer'], $prices['changes'] );
		$data = $newer ? Evo_Support_Assistant::settings_data() : null;
		if ( $data ) {
			foreach ( array_keys( Evo_Support_AI::PROVIDERS ) as $provider ) {
				$listing                         = Evo_Support_Assistant::listing( $provider );
				$data['models'][ $provider ]     = $listing['models'];
				$data['modelNotes'][ $provider ] = $listing['notes'];
			}
		}

		return self::response(
			array(
				'prices'  => $prices,
				'newer'   => $newer,
				'changes' => $changes,
				'models'  => $data ? $data['models'] : null,
				'notes'   => $data ? $data['modelNotes'] : null,
				'list'    => $data ? $data['list'] : null,
				'month'   => $data ? $data['month'] : null,
			)
		);
	}

	public static function model_price( WP_REST_Request $request ) {
		$ai = Evo_Support_AI::ai();
		if ( ! $ai || ! method_exists( $ai, 'set_own_price' ) ) {
			return new WP_Error( 'evo_support_ai_unavailable', Evo_Support_AI::status()['message'], array( 'status' => 400 ) );
		}

		$provider = (string) $request->get_param( 'provider' );
		$model    = sanitize_text_field( (string) $request->get_param( 'model' ) );
		$prices   = $request->get_param( 'prices' );
		if ( ! $request->get_param( 'remove' ) && ! is_array( $prices ) ) {
			return new WP_Error( 'evo_support_ai_price', __( 'Give each price as a number from 0, in US dollars a million tokens.', 'evo-support' ), array( 'status' => 400 ) );
		}
		$kept = $ai->set_own_price( $provider, $model, $request->get_param( 'remove' ) ? null : $prices );

		if ( is_wp_error( $kept ) ) {
			return new WP_Error( 'evo_support_ai_price', __( 'Give each price as a number from 0, in US dollars a million tokens.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( null !== $kept ) {
			Evo_Support_AI_Usage::recount( $provider, $model );
		}

		$data    = Evo_Support_Assistant::settings_data();
		$listing = Evo_Support_Assistant::listing( $provider, (int) $request->get_param( 'assistant' ) );

		return self::response(
			array(
				'price'  => $kept,
				'models' => $listing['models'],
				'notes'  => $listing['notes'],
				'list'   => $data['list'],
				'month'  => $data['month'],
			)
		);
	}

	public static function try_question( WP_REST_Request $request ) {
		$bot = self::found( $request );
		if ( is_wp_error( $bot ) ) {
			return $bot;
		}

		$history = $request->get_param( 'history' );
		$answer  = Evo_Support_Assistant::try_question(
			(string) $request->get_param( 'question' ),
			(int) $bot['id'],
			get_current_user_id(),
			(int) $request->get_param( 'department' ),
			array(),
			array(
				'history' => is_array( $history ) ? $history : array(),
				'website' => (string) $request->get_param( 'website' ),
				'as'      => 'customer' === $request->get_param( 'as' ) ? 'customer' : 'guest',
			)
		);

		return is_wp_error( $answer ) ? $answer : self::response( $answer );
	}

	public static function run( WP_REST_Request $request ): WP_REST_Response {
		Evo_Support_Assistant::later( (int) $request->get_param( 'conversation' ), (int) $request->get_param( 'message' ) );

		add_filter( 'evo_support_assistant_runner', array( __CLASS__, 'finish' ) );

		return self::response( array( 'ok' => true ) );
	}

	public static function finish(): string {
		return 'finish';
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_AI_Rest', 'init' ) );
