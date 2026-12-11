<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Departments_Rest {

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
	}

	public static function routes( string $ns ): void {
		$id = array(
			'id' => array(
				'type'     => 'integer',
				'required' => true,
			),
		);

		register_rest_route(
			$ns,
			'/settings/departments',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'read' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'add' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/departments/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'save' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'remove' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/department-rules',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save_rules' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/settings/offer',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save_offer' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
			)
		);
	}

	public static function admin_data( $data, $screen ): array {
		$data = is_array( $data ) ? $data : array();

		if ( 'settings' === $screen && current_user_can( Evo_Support_Team::MANAGE ) ) {
			$data['departments'] = self::data();
		}

		return $data;
	}

	public static function data(): array {
		$chats = self::chats();

		return array(
			'list'       => array_map(
				static function ( $department ) use ( $chats ) {
					return self::present( $department, $chats );
				},
				Evo_Support_Departments::all()
			),
			'offer'      => Evo_Support_Offers::get(),
			'question'   => __( 'What is it about?', 'evo-support' ),
			'rules'      => Evo_Support_Department_Rules::all(),
			'colours'    => Evo_Support_Departments::COLOURS,
			'kinds'      => self::kinds(),
			'categories' => self::categories(),
			'bases'      => array_map(
				static function ( $base ) {
					return array(
						'id'     => (int) $base['id'],
						'name'   => (string) $base['name'],
						'covers' => (string) $base['covers'],
						'color'  => (string) $base['color'],
					);
				},
				Evo_Support_Knowledge_Bases::all()
			),
			'assistants' => array_values(
				array_map(
					static function ( $id, $card ) {
						return array(
							'id'    => (int) $id,
							'name'  => (string) $card['name'],
							'photo' => (string) $card['photo'],
						);
					},
					array_keys( Evo_Support_Assistants::index() ),
					Evo_Support_Assistants::index()
				)
			),
			'siteHours'  => Evo_Support_Settings::get( 'hoursOn' ) ? (array) Evo_Support_Settings::get( 'hours' ) : null,
		);
	}

	public static function present( array $department, array $chats ): array {
		$id = (int) $department['id'];

		return array_merge(
			$department,
			array(
				'memberIds' => Evo_Support_Departments::members( $id ),
				'chats'     => (int) ( $chats[ $id ]['chats'] ?? 0 ),
				'alone'     => (int) ( $chats[ $id ]['alone'] ?? 0 ),
				'websites'  => Evo_Support_Offers::websites_of( $id ),
				'offered'   => ! empty( Evo_Support_Offers::websites_of( $id ) ),
			)
		);
	}

	private static function chats(): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$since = Evo_Support_Time::mysql( time() - 30 * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT department, COUNT(*) AS chats, SUM(bot_answers > 0 AND asked_at IS NULL AND assigned = 0) AS alone FROM %i WHERE created_at >= %s GROUP BY department", $table, $since ), ARRAY_A );

		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['department'] ] = array(
				'chats' => (int) $row['chats'],
				'alone' => (int) $row['alone'],
			);
		}

		return $out;
	}

	private static function kinds(): array {
		$kinds = array(
			array(
				'value' => 'home',
				'label' => __( 'The first page of the site', 'evo-support' ),
			),
		);

		if ( class_exists( 'Evo_Support_Integrations' ) ) {
			foreach ( Evo_Support_Integrations::pages() as $page ) {
				$kinds[] = array(
					'value' => (string) $page['value'],
					'label' => (string) $page['label'],
				);
			}
		}

		return $kinds;
	}

	private static function categories(): array {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 200,
			)
		);

		return is_wp_error( $terms ) ? array() : array_map(
			static function ( $term ) {
				return array(
					'value' => (string) $term->slug,
					'label' => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
				);
			},
			array_values( (array) $terms )
		);
	}

	public static function read(): WP_REST_Response {
		return new WP_REST_Response( self::data() );
	}

	public static function add( WP_REST_Request $request ) {
		$made = Evo_Support_Departments::create( (array) $request->get_json_params() );

		return is_wp_error( $made ) ? $made : new WP_REST_Response( self::after( (int) $made['id'] ) );
	}

	public static function save( WP_REST_Request $request ) {
		$saved = Evo_Support_Departments::save( (int) $request['id'], (array) $request->get_json_params() );

		return is_wp_error( $saved ) ? $saved : new WP_REST_Response( self::after( (int) $saved['id'] ) );
	}

	public static function remove( WP_REST_Request $request ) {
		$removed = Evo_Support_Departments::remove( (int) $request['id'], absint( $request->get_param( 'move_to' ) ), get_current_user_id() );

		return is_wp_error( $removed ) ? $removed : new WP_REST_Response( self::data() );
	}

	private static function after( int $id ): array {
		return array_merge(
			self::data(),
			array(
				'department' => $id,
				'answering'  => array_map( array( 'Evo_Support_Assistant', 'present' ), Evo_Support_Assistants::all() ),
			)
		);
	}

	public static function save_rules( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( Evo_Support_Department_Rules::save( (array) $request->get_json_params() ) );
	}

	public static function save_offer( WP_REST_Request $request ): WP_REST_Response {
		Evo_Support_Offers::save( (array) $request->get_json_params() );

		return new WP_REST_Response( self::data() );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Departments_Rest', 'init' ) );
