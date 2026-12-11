<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Embed {

	const ROUTE = '/embed/(?P<id>[a-z0-9][a-z0-9-]{0,63})\.js';

	const KEEP = 300;

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
	}

	public static function routes( string $ns ): void {
		register_rest_route(
			$ns,
			self::ROUTE,
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'script' ),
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
			'/embed/(?P<id>[a-z0-9][a-z0-9-]{0,63})/seen',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'seen_route' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'   => array(
						'type'     => 'string',
						'required' => true,
					),
					'page' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	public static function url( string $id ): string {
		return Evo_Support_Embed_Files::url( $id );
	}

	public static function script( WP_REST_Request $request ): WP_REST_Response {
		$id      = (string) $request->get_param( 'id' );
		$website = Evo_Support_Websites::THIS_SITE === $id ? null : Evo_Support_Websites::get( $id );

		if ( ! $website || ! Evo_Support_Websites::allowed() || $website['paused'] ) {
			return self::nothing( 404, 60 );
		}

		$referer = (string) $request->get_header( 'referer' );
		$origin  = self::origin_of( $referer );

		if ( '' !== $origin && ! WordPlus_SDK_Cors::own( $origin ) && ! WordPlus_SDK_Cors::matches( $origin, array_filter( array_map( array( 'WordPlus_SDK_Cors', 'normalize' ), Evo_Support_Websites::origins( $website ) ) ) ) ) {
			Evo_Support_Websites::refused( $origin, $id );

			return self::nothing( 403, 0 );
		}

		if ( '' !== $origin && ! WordPlus_SDK_Cors::own( $origin ) ) {
			Evo_Support_Websites::seen( $id, $referer !== $origin && $referer !== $origin . '/' ? $referer : '' );
		}

		return self::moved( $id, false );
	}

	public static function body( array $website, bool $baked = false ): string {
		if ( ! Evo_Support_Websites::allowed() ) {
			return '/* Evo Support: no such website. */';
		}
		if ( $website['paused'] ) {
			return '/* Evo Support: paused. */';
		}

		$config = self::config( $website );

		if ( $baked ) {
			$config['website']['origins'] = self::origins_pattern( Evo_Support_Websites::origins( $website ) );
			$config['website']['seen']    = esc_url_raw( rest_url( Evo_Support_Rest::NS . '/embed/' . $website['id'] . '/seen' ) );
		}

		$api = (string) apply_filters( 'evo_support_embed_api', '' );

		return 'window.evoSupport=' . wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ";\n" . $api . self::file( 'embed.js' ) . "\n" . self::file( 'bubble.js' );
	}

	public static function origins_pattern( array $origins ): string {
		$parts = array();
		foreach ( array( home_url(), site_url() ) as $url ) {
			$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			if ( '' !== $host ) {
				$parts[] = 'https?://(?:www\.)?' . self::quote( 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host ) . '(?::[0-9]+)?';
			}
		}
		foreach ( array_unique( array_filter( array_map( array( 'WordPlus_SDK_Cors', 'normalize' ), $origins ) ) ) as $origin ) {
			$wild = strpos( $origin, '://*.' );
			$parts[] = false === $wild
				? self::quote( $origin )
				: self::quote( substr( $origin, 0, $wild + 3 ) ) . '[a-z0-9.-]+' . self::quote( substr( $origin, $wild + 4 ) );
		}

		return '^(?:' . implode( '|', array_unique( $parts ) ) . ')$';
	}

	private static function quote( string $text ): string {
		return str_replace( '.', '\.', $text );
	}

	public static function seen_route( WP_REST_Request $request ): WP_REST_Response {
		$id      = (string) $request->get_param( 'id' );
		$website = Evo_Support_Websites::THIS_SITE === $id ? null : Evo_Support_Websites::get( $id );
		$origin  = self::origin_of( (string) $request->get_header( 'origin' ) );
		$answer  = new WP_REST_Response( null, 204 );
		$answer->header( 'Cache-Control', 'no-store, private' );

		if ( ! $website || '' === $origin || ! Evo_Support_Websites::allowed() || WordPlus_SDK_Cors::own( $origin ) ) {
			return $answer;
		}

		if ( ! WordPlus_SDK_Cors::matches( $origin, array_filter( array_map( array( 'WordPlus_SDK_Cors', 'normalize' ), Evo_Support_Websites::origins( $website ) ) ) ) ) {
			Evo_Support_Websites::refused( $origin, $id );
			return $answer;
		}

		$page = (string) $request->get_param( 'page' );
		Evo_Support_Websites::seen( $id, self::origin_of( $page ) === $origin && $page !== $origin && $page !== $origin . '/' ? $page : '' );

		return $answer;
	}

	public static function config( array $website ): array {
		$before = Evo_Support_Websites::act_for( $website['id'] );

		try {
			$config = Evo_Support_Widget::config();
		} finally {
			Evo_Support_Websites::act_for( $before );
		}

		$config['nonce']    = '';
		$config['nonceUrl'] = '';
		$config['user']     = null;
		$config['site']     = $website['name'];
		$config['page']     = array(
			'url'   => '',
			'title' => '',
			'type'  => 'other',
		);
		$config['website']  = array(
			'id'   => $website['id'],
			'name' => $website['name'],
		);

		if ( is_array( $config['visitor'] ?? null ) ) {
			$script                     = Evo_Support_Admin::asset( 'website.js' );
			$config['visitor']['script'] = add_query_arg( 'ver', Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ), EVO_SUPPORT_URL . $script );
		}

		$own = (array) ( $website['own'] ?? array() );
		foreach ( array( 'color', 'corner', 'welcome', 'scheme' ) as $part ) {
			if ( isset( $own[ $part ] ) ) {
				$config[ $part ] = (string) $own[ $part ];
			}
		}
		if ( isset( $own['icon'] ) ) {
			$config['icon'] = Evo_Support_Icons::svg( (string) $own['icon'] );
		}
		if ( isset( $own['font'] ) ) {
			$config['font'] = Evo_Support_Scope::font_stack( (string) $own['font'] );
		}
		if ( isset( $own['teaserOn'] ) ) {
			$config['teaser'] = (bool) $own['teaserOn'];
		}

		$config['files']['on'] = ! empty( $config['files']['on'] ) && $website['files'];
		$config['maximize'] = ! empty( $config['maximize'] ) && ! empty( $website['maximize'] );
		unset( $config['popout'] );
		$config['calls']       = $website['calls'] ? $config['calls'] : null;

		$help              = (array) $config['help'];
		$help['inChat']    = ! empty( Evo_Support_Knowledge_Rest::offered_bases( (string) $website['id'] ) ) && $website['helpTab'];
		$help['url']       = $website['helpLink'] && ! empty( $help['on'] ) ? self::help_url( $website['id'] ) : '';
		$help['on']        = ! empty( $help['on'] ) && ( $help['inChat'] || '' !== $help['url'] );
		/* translators: %s: the name of another website. */
		$help['popular'] = sprintf( _x( 'Popular on %s', 'The Help tab on another website', 'evo-support' ), $website['name'] );
		/* translators: %s: the name of another website. */
		$help['answers'] = sprintf( _x( 'It answers from the help of %s', 'The Help tab on another website, under Ask the assistant', 'evo-support' ), $website['name'] );
		$config['help']  = $help;

		if ( ! $website['guide'] ) {
			unset( $config['cobrowse'] );
		}

		if ( is_array( $config['visit'] ?? null ) ) {
			$config['visit']['browsing'] = ! empty( $config['visit']['browsing'] ) && $website['browsing'];
			$config['visit']['rules']    = $website['invites'] ? $config['visit']['rules'] : array();
			$config['visit']['consent'] = 'wait' === $website['consent'];
			$config['visit']['website'] = true;
			if ( ! $config['visit']['browsing'] && empty( $config['visit']['rules'] ) ) {
				$config['visit'] = null;
			}
		}

		unset( $config['facts'], $config['tab'] );

		$config['realtime'] = Evo_Support_Websites::live( $website['id'] ) ? self::realtime( $config['realtime'] ?? null ) : null;
		if ( null === $config['realtime'] ) {
			unset( $config['cobrowse'] );
			$config['calls'] = null;
		}

		return (array) apply_filters( 'evo_support_embed_config', $config, $website );
	}

	private static function realtime( $page ): ?array {
		if ( ! is_array( $page ) || ! is_array( $page['config'] ?? null ) ) {
			return null;
		}

		$config             = $page['config'];
		$config['embedded'] = true;

		foreach ( array( 'auth', 'calls', 'keys' ) as $part ) {
			if ( is_array( $config[ $part ] ?? null ) ) {
				$headers = (array) ( $config[ $part ]['headers'] ?? array() );
				unset( $headers['X-WP-Nonce'] );
				$config[ $part ]['headers'] = (object) $headers;
			}
		}
		if ( is_array( $config['keys'] ?? null ) ) {
			$config['keys']['entries'] = array();
			unset( $config['keys']['identity'] );
		}
		unset( $config['worker'] );

		$page['config'] = $config;

		return $page;
	}

	public static function help_url( string $id ): string {
		$bases = array();
		foreach ( Evo_Support_Offers::get( $id )['departments'] as $department ) {
			$bases = array_merge( $bases, Evo_Support_Departments::bases( (int) $department ) );
		}
		$bases = Evo_Support_Knowledge_Bases::visible( 'help', array_values( array_unique( array_map( 'intval', $bases ) ) ) );

		if ( 1 === count( $bases ) ) {
			$base = Evo_Support_Knowledge_Bases::get( (int) $bases[0] );
			if ( $base ) {
				return Evo_Support_Knowledge_Bases::url( $base );
			}
		}

		return Evo_Support_Knowledge::help_on() ? Evo_Support_Knowledge::help_url() : '';
	}

	private static function file( string $name ): string {
		$path = EVO_SUPPORT_DIR . Evo_Support_Admin::asset( $name );

		return is_file( $path ) ? (string) file_get_contents( $path ) : '';
	}

	public static function origin_of( string $url ): string {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return '';
		}

		return strtolower( $parts['scheme'] . '://' . $parts['host'] ) . ( empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'] );
	}

	public static function moved( string $id, bool $forms ): WP_REST_Response {
		$url = Evo_Support_Embed_Files::file_url( $id, $forms );
		if ( '' === $url ) {
			return self::nothing( 404, 60 );
		}

		$response = new WP_REST_Response( null, 302 );
		$response->header( 'Location', $url );
		$response->header( 'Cache-Control', 'public, max-age=' . self::KEEP );

		return $response;
	}

	public static function nothing( int $status, int $keep ): WP_REST_Response {
		$response = new WP_REST_Response( null, $status );
		$response->header( 'Cache-Control', $keep > 0 ? 'public, max-age=' . $keep : 'no-store, private' );

		return $response;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Embed', 'init' ) );
