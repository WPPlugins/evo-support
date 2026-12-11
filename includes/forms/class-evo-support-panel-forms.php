<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Panel_Forms {

	const OPTION = 'evo_support_panel_forms';

	const PRECHAT_KINDS = array( 'text', 'paragraph', 'one', 'checkboxes', 'number', 'date', 'consent' );

	const MOST_TABS = 3;

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'panel_sending' ), 10, 3 );
		add_action( 'update_option_wordplus_forms', array( __CLASS__, 'forget' ) );
		add_action( 'add_option_wordplus_forms', array( __CLASS__, 'forget' ) );
		add_action( 'delete_option_wordplus_forms', array( __CLASS__, 'forget' ) );
		add_action( 'wordplus_forms_saved', array( __CLASS__, 'forget' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'forget' ) );
	}

	public static function forget(): void {
		delete_option( self::OPTION );
	}

	public static function kept(): array {
		$kept = get_option( self::OPTION, null );
		if ( is_array( $kept ) && isset( $kept['tabs'], $kept['chunk'], $kept['known'] ) ) {
			return $kept;
		}

		$kept = array(
			'tabs'  => array(),
			'chunk' => false,
			'known' => 0,
		);
		if ( ! Evo_Support_Forms_Part::part() ) {
			return $kept;
		}

		foreach ( Evo_Support_Forms::all() as $form ) {
			$extras = self::extras( $form );
			if ( empty( $extras['panel'] ) ) {
				continue;
			}
			$where          = (array) json_decode( (string) wp_json_encode( $form['where'] ?? array() ), true );
			$kept['tabs'][] = array(
				'key'         => (string) $form['key'],
				'name'        => (string) $form['name'],
				'websites'    => array_values( array_map( 'strval', (array) ( $where['websites'] ?? array() ) ) ),
				'departments' => array_values( array_map( 'intval', (array) ( $where['departments'] ?? array() ) ) ),
			);
		}
		$more          = Evo_Support_Forms::before_fields();
		$kept['chunk'] = self::needs_chunk( $more );
		$before        = Evo_Support_Forms::before();
		$known         = $before ? (string) ( self::extras( $before )['known'] ?? 'skip' ) : 'skip';
		$kept['known'] = 'ask' === $known ? 2 : ( empty( $more ) ? 0 : 1 );

		update_option( self::OPTION, $kept, true );

		return $kept;
	}

	public static function extras( array $form ): array {
		$extras = (array) json_decode( (string) wp_json_encode( $form['extras'] ?? array() ), true );

		return (array) ( $extras[ Evo_Support_Forms_Part::OWNER ] ?? array() );
	}

	public static function tabs( string $website ): array {
		if ( Evo_Support_Websites::THIS_SITE !== $website ) {
			return array();
		}

		$offered = null;
		$out     = array();
		foreach ( self::kept()['tabs'] as $tab ) {
			if ( ! empty( $tab['websites'] ) && ! in_array( $website, $tab['websites'], true ) ) {
				continue;
			}
			if ( ! empty( $tab['departments'] ) ) {
				$offered = $offered ?? array_map( 'intval', (array) Evo_Support_Offers::get( $website )['departments'] );
				if ( empty( array_intersect( $tab['departments'], $offered ) ) ) {
					continue;
				}
			}
			$out[] = array(
				'key'  => $tab['key'],
				'name' => Evo_Support_Forms::translating() ? (string) Evo_Support_Forms::shown( $tab, Evo_Support_Forms::visitor_language() )['name'] : $tab['name'],
			);
		}

		return array_slice( $out, 0, self::MOST_TABS );
	}

	public static function needs_chunk( array $fields ): bool {
		$kinds = array();
		foreach ( $fields as $field ) {
			$kinds[ (string) $field['id'] ] = (string) $field['kind'];
			if ( ! in_array( $field['kind'], self::PRECHAT_KINDS, true ) ) {
				return true;
			}
			if ( ! is_array( $field['show'] ?? null ) || ! class_exists( 'WordPlus_SDK_Forms_Rules' ) ) {
				continue;
			}
			$tests = WordPlus_SDK_Forms_Rules::tests_of( $field['show'] );
			if ( empty( $tests ) ) {
				continue;
			}
			if ( 1 !== count( $tests ) || 'is' !== $tests[0]['test'] || 'one' !== ( $kinds[ (string) $tests[0]['field'] ] ?? '' ) ) {
				return true;
			}
		}

		return false;
	}

	public static function before_chunk(): bool {
		return ! empty( self::kept()['chunk'] );
	}

	public static function for_panel( array $form, ?array $fields = null ): array {
		$keep = array( 'id', 'kind', 'label', 'placeholder', 'help', 'required', 'checks', 'show', 'options', 'shown', 'parts', 'most', 'from', 'to', 'ends', 'text', 'level', 'name', 'next', 'width' );
		$out  = array();
		foreach ( (array) ( $fields ?? $form['fields'] ) as $field ) {
			if ( ! Evo_Support_Form_Send::can_show( $field ) ) {
				continue;
			}
			$one = array_intersect_key( $field, array_flip( $keep ) );
			if ( 'consent' === $field['kind'] ) {
				$one['text'] = str_replace( '{site}', Evo_Support_Mail::site_name(), '' !== trim( (string) ( $field['text'] ?? '' ) ) ? (string) $field['text'] : Evo_Support_Forms::default_consent() );
			}
			$out[] = $one;
		}

		return array(
			'key'     => (string) $form['key'],
			'owner'   => Evo_Support_Forms_Part::OWNER,
			'name'    => (string) $form['name'],
			'version' => (int) ( $form['version'] ?? 0 ),
			'fields'  => $out,
		);
	}

	public static function panel_sending( $response, $handler, $request ) {
		unset( $handler );
		if ( ! $request instanceof WP_REST_Request || 'POST' !== $request->get_method() || null === $request->get_param( Evo_Support_Form_Send::PANEL ) ) {
			return $response;
		}
		if ( ! preg_match( '#^/' . preg_quote( Evo_Support_Rest::NS, '#' ) . '/forms/([a-z0-9_-]{1,40})$#', $request->get_route(), $m ) ) {
			return $response;
		}
		if ( ! in_array( $m[1], array_column( self::tabs( Evo_Support_Websites::here() ), 'key' ), true ) ) {
			$request->set_param( Evo_Support_Form_Send::PANEL, null );
		}

		return $response;
	}

	public static function routes( string $ns ): void {
		register_rest_route(
			$ns,
			'/forms/(?P<key>[a-z0-9_-]{1,40})',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'definition_route' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'key' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	public static function definition_route( WP_REST_Request $request ) {
		$form = Evo_Support_Forms::get( (string) $request['key'] );
		if ( ! $form ) {
			return new WP_Error( 'evo_support_no_form', __( 'This form does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$query    = json_decode( (string) $request->get_param( 'query' ), true );
		$response = new WP_REST_Response(
			array(
				'form'     => self::for_panel( Evo_Support_Forms::shown( $form, Evo_Support_Forms::visitor_language() ) ),
				'token'    => Evo_Support_Form_Send::token( (string) $form['key'] ),
				'defaults' => (object) Evo_Support_Form_Answers::defaults( $form, Evo_Support_Form_Answers::context( is_array( $query ) ? $query : array(), absint( $request->get_param( 'page' ) ) ) ),
				'privacy'  => (string) get_privacy_policy_url(),
			)
		);
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Panel_Forms', 'init' ) );
