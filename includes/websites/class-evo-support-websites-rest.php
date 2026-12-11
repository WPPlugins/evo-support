<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Websites_Rest {

	const ID = '(?P<id>[a-z0-9][a-z0-9-]{0,63})';

	const TEST_LINK_FOR = HOUR_IN_SECONDS;

	const TEST_OPEN_FOR = HOUR_IN_SECONDS;

	const TEST = 'test';

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'evo_support_minute', array( __CLASS__, 'close_tests' ) );
	}

	public static function routes( string $ns ): void {

		register_rest_route(
			$ns,
			'/settings/websites',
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
			'/settings/websites/refusals',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'dismiss' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/settings/websites/' . self::ID,
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'save' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'remove' ),
					'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/settings/websites/' . self::ID . '/key',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'key' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/settings/websites/' . self::ID . '/icon',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'fetch_icon' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/settings/websites/' . self::ID . '/check',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'check' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
			)
		);
		register_rest_route(
			$ns,
			'/chat/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'test' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_visitor' ),
				'args'                => array(
					'token' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	public static function admin_data( $data, $screen ): array {
		$data = is_array( $data ) ? $data : array();

		if ( 'settings' === $screen && current_user_can( Evo_Support_Team::MANAGE ) ) {
			$data['websites'] = self::data();
		}

		return $data;
	}

	public static function data(): array {
		Evo_Support_Websites::catch_up();
		$chats   = self::chats();
		$slots   = Evo_Support_Websites::slots();
		$allowed = Evo_Support_Websites::allowed();
		$list    = array( self::present( Evo_Support_Websites::this_site(), $chats, $slots ) );

		if ( $allowed ) {
			foreach ( Evo_Support_Websites::all() as $website ) {
				$list[] = self::present( $website, $chats, $slots );
			}
		}

		return array(
			'list'       => $list,
			'allowed'    => $allowed,
			'selfHosted' => Evo_Support_Websites::self_hosted(),
			'refused'    => $allowed ? Evo_Support_Websites::refusals() : array(),
			'cloud'      => Evo_Support_Cloud::active(),
			'calls'      => Evo_Support_Cloud::calls(),
			'slots'      => $slots ? array_diff_key( $slots, array( 'websites' => true ) ) : null,
			'host'       => Evo_Support_Mail::host(),
			'origin'     => self::site_origin(),
			'realtime'   => self::realtime_origin(),
			'avatars'    => self::avatar_origin(),
			'max'        => Evo_Support_Websites::MAX,
			'domains'    => array(
				'suffixes' => Evo_Support_Websites::domain_suffixes(),
				'local'    => Evo_Support_Websites::LOCAL_ENDINGS,
			),
			'upgrade'    => $slots && '' !== (string) ( $slots['accountUrl'] ?? '' ) ? (string) $slots['accountUrl'] : Evo_Support_Cloud::page_url(),
		);
	}

	private static function present( array $website, array $chats, ?array $slots ): array {
		$id   = $website['id'];
		$mine = Evo_Support_Websites::THIS_SITE === $id;
		unset( $website['key'], $website['created'] );

		return array_merge(
			$website,
			array(
				'mine'  => $mine,
				'tag'   => Evo_Support_Websites::tag( $website['name'] ),
				'square'    => Evo_Support_Websites::square( $website ),
				'squareOwn' => Evo_Support_Websites::own_square( $website ),
				'icon'   => Evo_Support_Websites::icon( $id ),
				'offer' => Evo_Support_Offers::get( $id ),
				'chats' => (int) ( $chats[ $mine ? '' : $id ] ?? 0 ),
				'seen'  => $mine ? null : Evo_Support_Websites::last_seen( $id ),
				'slot'  => $mine ? null : ( $slots['websites'][ $id ] ?? null ),
				'embed' => $mine ? '' : Evo_Support_Embed::url( $id ),
				'help'  => $mine ? Evo_Support_Knowledge::help_url() : Evo_Support_Embed::help_url( $id ),
			)
		);
	}

	private static function chats(): array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT website, COUNT(*) AS n FROM %i WHERE created_at >= %s AND status <> 'held' GROUP BY website", $table, gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$by    = array();

		foreach ( (array) $rows as $row ) {
			$by[ (string) $row['website'] ] = (int) $row['n'];
		}

		return $by;
	}

	private static function site_origin(): string {
		$parts = wp_parse_url( home_url( '/' ) );

		return is_array( $parts ) && ! empty( $parts['host'] ) ? ( $parts['scheme'] ?? 'https' ) . '://' . $parts['host'] . ( empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'] ) : '';
	}

	public static function avatar_origin(): string {
		$parts  = wp_parse_url( (string) get_avatar_url( 'team@' . wp_parse_url( home_url(), PHP_URL_HOST ) ) );
		$origin = is_array( $parts ) && ! empty( $parts['host'] ) ? ( $parts['scheme'] ?? 'https' ) . '://' . $parts['host'] . ( empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'] ) : '';

		return self::site_origin() === $origin ? '' : $origin;
	}

	private static function realtime_origin(): string {
		if ( ! Evo_Support_Cloud::active() || ! function_exists( 'wordplus_realtime' ) ) {
			return '';
		}

		return self::realtime_sources( (string) ( wordplus_realtime()->config()['server'] ?? '' ) );
	}

	public static function realtime_sources( string $server ): string {
		$parts = wp_parse_url( $server );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return '';
		}

		$scheme = ( 'http' === ( $parts['scheme'] ?? '' ) ? 'ws' : 'wss' ) . '://';
		$port   = empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'];
		$host   = strtolower( $parts['host'] );
		$labels = explode( '.', $host );
		$own    = $scheme . $host . $port;

		if ( count( $labels ) < 3 || filter_var( $host, FILTER_VALIDATE_IP ) || false !== strpos( $host, ':' ) ) {
			return $own;
		}

		return $own . ' ' . $scheme . '*.' . implode( '.', array_slice( $labels, 1 ) ) . $port;
	}

	public static function read(): WP_REST_Response {
		return self::response( self::data() );
	}

	public static function add( WP_REST_Request $request ) {
		$params  = (array) $request->get_json_params();
		$website = Evo_Support_Websites::add( $params );
		if ( is_wp_error( $website ) ) {
			return $website;
		}

		return self::response( array_merge( self::data(), array( 'website' => $website['id'] ) ) );
	}

	public static function save( WP_REST_Request $request ) {
		$id     = (string) $request->get_param( 'id' );
		$params = (array) $request->get_json_params();
		unset( $params['id'] );

		if ( Evo_Support_Websites::THIS_SITE !== $id ) {
			$saved = Evo_Support_Websites::save( $id, $params );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		} else {
			if ( array_key_exists( 'name', $params ) ) {
				Evo_Support_Websites::save_site_name( $params['name'] );
			}
			if ( array_key_exists( 'picture', $params ) ) {
				$saved = Evo_Support_Websites::save_site_picture( $params['picture'] );
				if ( is_wp_error( $saved ) ) {
					return $saved;
				}
			}
			if ( array_key_exists( 'square', $params ) ) {
				$saved = Evo_Support_Websites::save_site_square( $params['square'] );
				if ( is_wp_error( $saved ) ) {
					return $saved;
				}
			}
		}

		if ( isset( $params['offer'] ) && is_array( $params['offer'] ) ) {
			Evo_Support_Offers::save( $params['offer'], $id );
		}

		foreach ( (array) ( $params['addresses'] ?? array() ) as $address ) {
			$kept = Evo_Support_Websites::address( (string) $address );
			if ( null !== $kept ) {
				Evo_Support_Websites::forget_refusals( ltrim( (string) preg_replace( '/:[0-9]+$/', '', $kept ), '*.' ) );
			}
		}

		return self::response( array_merge( self::data(), array( 'departments' => Evo_Support_Departments_Rest::data() ) ) );
	}

	public static function remove( WP_REST_Request $request ) {
		if ( ! Evo_Support_Websites::remove( (string) $request->get_param( 'id' ) ) ) {
			return new WP_Error( 'evo_support_no_website', __( 'That website is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return self::response( array_merge( self::data(), array( 'departments' => Evo_Support_Departments_Rest::data() ) ) );
	}

	public static function key( WP_REST_Request $request ) {
		$id      = (string) $request->get_param( 'id' );
		$website = Evo_Support_Websites::THIS_SITE === $id ? null : Evo_Support_Websites::get( $id );

		if ( ! $website ) {
			return new WP_Error( 'evo_support_no_website', __( 'That website is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$key = $request->get_param( 'new' ) ? Evo_Support_Websites::renew_key( $id ) : $website['key'];
		if ( is_wp_error( $key ) ) {
			return $key;
		}

		return self::response( array( 'key' => $key ) );
	}

	public static function fetch_icon( WP_REST_Request $request ) {
		$id  = (string) $request->get_param( 'id' );
		$got = Evo_Support_Websites::fetch_icon( $id );
		if ( is_wp_error( $got ) && 'evo_support_' === substr( $got->get_error_code(), 0, 17 ) ) {
			return $got;
		}

		return self::response( array_merge( self::data(), array( 'website' => $id ), is_wp_error( $got ) ? array( 'iconError' => $got->get_error_message() ) : array() ) );
	}

	public static function dismiss( WP_REST_Request $request ): WP_REST_Response {
		Evo_Support_Websites::forget_refusals( (string) $request->get_param( 'address' ) );

		return self::response( array( 'refused' => Evo_Support_Websites::refusals() ) );
	}

	public static function check( WP_REST_Request $request ) {
		$id      = (string) $request->get_param( 'id' );
		$website = Evo_Support_Websites::THIS_SITE === $id ? null : Evo_Support_Websites::get( $id );

		if ( ! $website ) {
			return new WP_Error( 'evo_support_no_website', __( 'That website is gone.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$refused = null;
		foreach ( Evo_Support_Websites::refusals() as $refusal ) {
			if ( $refusal['website'] === $id && ( null === $refused || $refusal['count'] > $refused['count'] ) ) {
				$refused = array(
					'address' => $refusal['address'],
					'count'   => $refusal['count'],
				);
			}
		}

		return self::response(
			array(
				'code'    => self::code_on( $website ),
				'seen'    => Evo_Support_Websites::last_seen( $id ),
				'refused' => $refused,
				'test'    => self::last_test( $id ),
				'link'    => self::test_link( $website ),
				'live'    => Evo_Support_Websites::live( $id ),
			)
		);
	}

	private static function code_on( array $website ): array {
		$address = '';
		foreach ( $website['addresses'] as $one ) {
			if ( false === strpos( $one, '*' ) ) {
				$address = $one;
				break;
			}
		}

		if ( '' === $address ) {
			return array( 'state' => 'unknown' );
		}

		$page     = Evo_Support_Websites::origin( $address ) . '/';
		$response = wp_safe_remote_get(
			$page,
			array(
				'timeout'             => 10,
				'redirection'         => 3,
				'limit_response_size' => 2 * MB_IN_BYTES,
				'user-agent'          => 'Evo Support; ' . home_url( '/' ),
			)
		);

		$response = apply_filters( 'evo_support_website_home', $response, $page );

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return array(
				'state'  => 'unreachable',
				'page'   => $page,
				'status' => is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response ),
			);
		}

		$body = str_replace( '\\/', '/', (string) wp_remote_retrieve_body( $response ) );
		$found = self::names_code( $body, (string) $website['id'] );

		if ( ! $found && preg_match( '#<script[^>]+src=["\']([^"\']*evo-support\.js)(\?[^"\']*)?["\']#i', $body, $loader ) ) {
			$src = WP_Http::make_absolute_url( html_entity_decode( $loader[1] ), $page );
			if ( Evo_Support_Embed::origin_of( $src ) === Evo_Support_Embed::origin_of( $page ) ) {
				$script = wp_safe_remote_get(
					$src,
					array(
						'timeout'             => 10,
						'limit_response_size' => 64 * KB_IN_BYTES,
						'user-agent'          => 'Evo Support; ' . home_url( '/' ),
					)
				);
				$script = apply_filters( 'evo_support_website_home', $script, $src );
				$found  = ! is_wp_error( $script ) && 200 === (int) wp_remote_retrieve_response_code( $script ) && self::names_code( str_replace( '\\/', '/', (string) wp_remote_retrieve_body( $script ) ), (string) $website['id'] );
			}
		}

		return array(
			'state' => $found ? 'found' : 'missing',
			'page'  => $page,
		);
	}

	public static function names_code( string $text, string $id ): bool {
		return false !== strpos( $text, '/' . Evo_Support_Embed_Files::PREFIX . '/' . $id . '.js' ) || false !== strpos( $text, 'embed/' . $id . '.js' );
	}

	private static function last_test( string $id ): ?int {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$at    = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(created_at) FROM %i WHERE website = %s AND source = %s", $table, $id, self::TEST ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $at ? Evo_Support_Time::ms( (string) $at ) : null;
	}

	public static function test_link( array $website ): string {
		$address = '';
		foreach ( $website['addresses'] as $one ) {
			if ( false === strpos( $one, '*' ) ) {
				$address = $one;
				break;
			}
		}

		return '' === $address ? '' : Evo_Support_Websites::origin( $address ) . '/#evo-support-check=' . self::test_token( $website['id'], get_current_user_id() );
	}

	public static function test_token( string $id, int $user, ?int $now = null ): string {
		$until = ( $now ?? time() ) + self::TEST_LINK_FOR;
		$body  = $id . '.' . $until . '.' . $user;

		return $body . '.' . substr( hash_hmac( 'sha256', 'evo-support-test|' . $body, wp_salt( 'auth' ) ), 0, 32 );
	}

	public static function test_by( string $token, string $website ): int {
		if ( ! preg_match( '/^([a-z0-9][a-z0-9-]{0,63})\.([0-9]{1,12})\.([0-9]{1,20})\.([a-f0-9]{32})$/D', $token, $m ) ) {
			return 0;
		}

		$body = $m[1] . '.' . $m[2] . '.' . $m[3];
		$sign = substr( hash_hmac( 'sha256', 'evo-support-test|' . $body, wp_salt( 'auth' ) ), 0, 32 );

		if ( ! hash_equals( $sign, $m[4] ) || (int) $m[2] < time() || $m[1] !== $website || ! user_can( (int) $m[3], Evo_Support_Team::MANAGE ) ) {
			return 0;
		}

		return (int) $m[3];
	}

	public static function test( WP_REST_Request $request ) {
		$website = Evo_Support_Websites::here();
		$by      = Evo_Support_Websites::THIS_SITE === $website ? 0 : self::test_by( (string) $request->get_param( 'token' ), $website );

		if ( $by <= 0 ) {
			return new WP_Error( 'evo_support_test_link', __( 'This test link is too old. Open the page again from Settings, Websites.', 'evo-support' ), array( 'status' => 403 ) );
		}

		if ( ! $request->get_param( 'send' ) ) {
			return self::response( self::check_lines( $website ) );
		}

		$visitor = Evo_Support_Visitors::current();
		if ( ! $visitor ) {
			return Evo_Support_Rest::is_visitor();
		}

		$result = Evo_Support_Chat::visitor_writes(
			$visitor,
			0,
			array(
				'text' => sprintf(
					/* translators: %s: the website's name */
					__( 'A test message from the chat on %s, sent from Settings, Websites.', 'evo-support' ),
					Evo_Support_Websites::name_of( $website )
				),
			),
			array(
				'page_url'   => (string) $request->get_param( 'page_url' ),
				'page_title' => (string) $request->get_param( 'page_title' ),
				'ticket'     => array( 'source' => self::TEST ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return self::response( array( 'conversation' => (int) $result['conversation']['id'] ) );
	}

	private static function check_lines( string $website ): array {
		$names = array_map( array( 'Evo_Support_Team', 'first_name' ), Evo_Support_Offers::members( $website ) );
		$bases = array();
		$bots  = false;

		foreach ( Evo_Support_Offers::get( $website )['departments'] as $department ) {
			if ( Evo_Support_Assistants::of_department( (int) $department ) ) {
				$bots = true;
				foreach ( Evo_Support_Departments::bases( (int) $department ) as $base ) {
					$bases[ $base ] = true;
				}
			}
		}

		$base_names = array();
		foreach ( Evo_Support_Knowledge_Bases::all() as $base ) {
			if ( isset( $bases[ (int) $base['id'] ] ) ) {
				$base_names[] = (string) $base['name'];
			}
		}

		$lines = array(
			empty( $names )
				/* translators: %s: this site's name */
				? sprintf( __( 'Chats from here go to the inbox of %s.', 'evo-support' ), Evo_Support_Mail::site_name() )
				/* translators: 1: this site's name, 2: the team members who answer there, such as Tom and Priya */
				: sprintf( __( 'Chats from here go to the inbox of %1$s, to %2$s.', 'evo-support' ), Evo_Support_Mail::site_name(), Evo_Support_Knowledge_Sources::names( $names, true ) ),
		);
		if ( $bots && ! empty( $base_names ) ) {
			/* translators: %s: the knowledge bases, such as Kettle Pro and Brewing */
			$lines[] = sprintf( __( 'The assistant answers from %s.', 'evo-support' ), Evo_Support_Knowledge_Sources::names( $base_names, true ) );
		}

		return array(
			'host'  => Evo_Support_Websites::host_of( $website ),
			'lines' => $lines,
		);
	}

	public static function is_test( array $row ): bool {
		return self::TEST === (string) ( $row['source'] ?? '' );
	}

	public static function close_tests(): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'conversations' );
		$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE source = %s AND status = 'open' AND created_at <= %s LIMIT 50", $table, self::TEST, gmdate( 'Y-m-d H:i:s', time() - self::TEST_OPEN_FOR ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( (array) $ids as $id ) {
			Evo_Support_Conversations::close( (int) $id, 0 );
		}
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Websites_Rest', 'init' ) );
