<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Form_Embed {

	const LOADER = '/embed/(?P<id>[a-z0-9][a-z0-9-]{0,63})/forms\.js';

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'open_routes' ), 6 );
	}

	public static function routes( string $ns ): void {
		register_rest_route(
			$ns,
			self::LOADER,
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'loader' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/forms/(?P<key>[a-z0-9_-]{1,40})/embed',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'markup' ),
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

	public static function open_routes(): void {
		$cors = function_exists( 'wordplus_cors' ) && Evo_Support_Websites::allowed() ? wordplus_cors() : null;
		if ( ! $cors ) {
			return;
		}

		$cors->open(
			'/' . Evo_Support_Rest::NS . '/forms/*',
			static function () {
				$website = Evo_Support_Websites::current();

				return null !== $website && Evo_Support_Websites::THIS_SITE !== $website ? $website : '';
			}
		);
	}

	public static function refused( array $form ): ?WP_Error {
		$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_ORIGIN'] ) ) ) : '';
		if ( '' === $origin ) {
			return null;
		}

		$website = Evo_Support_Websites::current();
		if ( Evo_Support_Websites::THIS_SITE === $website ) {
			return null;
		}
		if ( null === $website || ! self::offered( $form, $website ) ) {
			return new WP_Error( 'evo_support_form_elsewhere', __( 'This form is not offered on this website.', 'evo-support' ), array( 'status' => 403 ) );
		}

		return null;
	}

	public static function offered( array $form, string $website ): bool {
		if ( Evo_Support_Forms::BEFORE === (string) ( $form['key'] ?? '' ) || ! Evo_Support_Websites::allowed() ) {
			return false;
		}
		$found = Evo_Support_Websites::get( $website );
		if ( ! $found || Evo_Support_Websites::THIS_SITE === $website || ! empty( $found['paused'] ) ) {
			return false;
		}
		$where = array_map( 'strval', (array) ( $form['where']['websites'] ?? array() ) );

		return empty( $where ) || in_array( $website, $where, true );
	}

	public static function markup( WP_REST_Request $request ) {
		$key  = (string) $request['key'];
		$form = Evo_Support_Forms::get( $key );
		if ( ! $form ) {
			return new WP_Error( 'evo_support_no_form', __( 'This form does not exist any more.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$website = Evo_Support_Websites::current();
		if ( null === $website || Evo_Support_Websites::THIS_SITE === $website || ! self::offered( $form, $website ) ) {
			return new WP_Error( 'evo_support_form_elsewhere', __( 'This form is not offered on this website.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$before = Evo_Support_Websites::act_for( $website );
		try {
			$html = Evo_Support_Form_Page::render_elsewhere( $key, $website );
		} finally {
			Evo_Support_Websites::act_for( $before );
		}

		$scripts = array();
		if ( null !== Evo_Support_Form_Send::captcha( $form, true ) && function_exists( 'wordplus_captcha' ) && wordplus_captcha() ) {
			$handle = (string) wordplus_captcha()->script();
			$src    = wp_scripts()->registered[ $handle ]->src ?? '';
			if ( '' !== $src ) {
				$scripts[] = esc_url_raw( (string) $src );
			}
		}

		$response = new WP_REST_Response(
			array(
				'html'    => $html,
				'scripts' => $scripts,
			)
		);
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	public static function loader( WP_REST_Request $request ): WP_REST_Response {
		$id      = (string) $request->get_param( 'id' );
		$website = Evo_Support_Websites::THIS_SITE === $id ? null : Evo_Support_Websites::get( $id );

		if ( ! $website || ! Evo_Support_Websites::allowed() || $website['paused'] ) {
			return Evo_Support_Embed::nothing( 404, 60 );
		}

		$origin = Evo_Support_Embed::origin_of( (string) $request->get_header( 'referer' ) );
		if ( '' !== $origin && ! WordPlus_SDK_Cors::own( $origin ) && ! WordPlus_SDK_Cors::matches( $origin, array_filter( array_map( array( 'WordPlus_SDK_Cors', 'normalize' ), Evo_Support_Websites::origins( $website ) ) ) ) ) {
			Evo_Support_Websites::refused( $origin, $id );

			return Evo_Support_Embed::nothing( 403, 0 );
		}

		return Evo_Support_Embed::moved( $id, true );
	}

	public static function body( array $website ): string {
		if ( ! Evo_Support_Websites::allowed() ) {
			return '/* Evo Support: no such website. */';
		}
		if ( $website['paused'] ) {
			return '/* Evo Support: paused. */';
		}

		$path   = EVO_SUPPORT_DIR . Evo_Support_Admin::asset( 'form-embed.js' );
		$code   = is_file( $path ) ? (string) file_get_contents( $path ) : '';
		$script = Evo_Support_Admin::asset( 'form.js' );
		$config = array(
			'rest'   => esc_url_raw( rest_url( Evo_Support_Rest::NS . '/forms' ) ),
			'script' => esc_url_raw( add_query_arg( 'ver', rawurlencode( (string) Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ) ), EVO_SUPPORT_URL . $script ) ),
		);

		return 'window.evoSupportForms=' . wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ";\n" . $code;
	}

	public static function url( string $id ): string {
		return Evo_Support_Embed_Files::url( $id, true );
	}

	public static function elsewhere(): ?array {
		if ( ! Evo_Support_Websites::many() ) {
			return null;
		}

		$websites = array();
		foreach ( Evo_Support_Websites::all() as $website ) {
			if ( ! empty( $website['paused'] ) ) {
				continue;
			}
			$websites[] = array(
				'id'   => (string) $website['id'],
				'name' => (string) $website['name'],
				'src'  => esc_url_raw( self::url( (string) $website['id'] ) ),
			);
		}

		return array(
			'websites' => $websites,
			'intro'    => __( 'Paste this code where the form goes on a page of the website. Its sendings come here, as the chats of that website do.', 'evo-support' ),
			'note'     => __( 'Its pages need nothing else. A captcha other than ALTCHA works there only when its keys were made for that address too.', 'evo-support' ),
			'none'     => __( 'No other website takes it. Tick one under Websites above, or add a website in Settings, Websites.', 'evo-support' ),
		);
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Form_Embed', 'init' ) );
