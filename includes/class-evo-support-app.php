<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_App {

	const KINDS = array( 'chat', 'reply', 'call' );

	const PHONE = 'evo_support_phone';

	public static function on(): bool {
		return (bool) apply_filters( 'evo_support_app', defined( 'EVO_SUPPORT_APP' ) && EVO_SUPPORT_APP );
	}

	public static function pwa(): bool {
		return (bool) apply_filters( 'evo_support_pwa', defined( 'EVO_SUPPORT_PWA' ) && EVO_SUPPORT_PWA );
	}

	public static function init(): void {
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_action( 'admin_head', array( __CLASS__, 'head' ), 1 );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'pwa_data' ), 10, 2 );

		if ( ! self::on() ) {
			return;
		}

		$app = function_exists( 'wordplus_app' ) ? wordplus_app() : null;

		if ( $app ) {
			$app->inbox(
				EVO_SUPPORT_PRODUCT,
				array(
					'name'       => 'Evo Support',
					'version'    => EVO_SUPPORT_VERSION,
					'capability' => Evo_Support_Team::CAPABILITY,
					'url'        => array( __CLASS__, 'inbox_url' ),
					'pages'      => array( 'profile' => admin_url( 'admin.php?page=evo-support-profile' ) ),
					'summary'    => array( __CLASS__, 'summary' ),
					'kinds'      => self::KINDS,
				)
			);
		}

		add_action( 'wordplus_app_signed_in', array( __CLASS__, 'phone_changed' ) );
		add_action( 'wordplus_app_used', array( __CLASS__, 'phone_changed' ) );
		add_action( 'wordplus_app_device_changed', array( __CLASS__, 'phone_changed' ) );
		add_action( 'wordplus_app_signed_out', array( __CLASS__, 'phone_changed' ) );
		add_filter( 'wordplus_app_member_name', array( __CLASS__, 'member_name' ), 10, 2 );
		add_filter( 'wordplus_app_member_title', array( __CLASS__, 'member_title' ), 10, 2 );
		add_action( 'evo_support_daily', array( __CLASS__, 'daily' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'quiet_admin' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'wpmu_drop_tables', array( __CLASS__, 'drop_phones' ), 10, 2 );
	}

	public static function drop_phones( $tables, $site_id ): array {
		global $wpdb;

		$tables   = (array) $tables;
		$tables[] = $wpdb->get_blog_prefix( (int) $site_id ) . 'wordplus_app_devices';

		return $tables;
	}

	public static function in_app(): bool {
		return self::on() && isset( $_COOKIE['wordplus_app'] ) && EVO_SUPPORT_PRODUCT === $_COOKIE['wordplus_app'];
	}

	public static function inbox_url( $chat = 0 ): string {
		$chat = (int) $chat;

		return $chat > 0 && class_exists( 'Evo_Support_Push' ) ? Evo_Support_Push::inbox_url( $chat ) : admin_url( 'admin.php?page=' . Evo_Support_Admin::MENU );
	}

	public static function summary( $user_id ): array {
		$user_id = (int) $user_id;
		$profile = Evo_Support_Team::profile( $user_id );
		$calls   = Evo_Support_Cloud::calls();

		return array(
			'count'    => Evo_Support_Conversations::waiting(),
			'status'   => Evo_Support_Team::status( $user_id ),
			'online'   => Evo_Support_Team::is_online( $user_id ),
			'push'     => class_exists( 'Evo_Support_Push' ) ? Evo_Support_Push::state() : 'free',
			'calls'    => $calls,
			'video'    => $calls && (bool) Evo_Support_Settings::get( 'callVideo' ),
			'screen'   => $calls && (bool) Evo_Support_Settings::get( 'callScreen' ),
			'stay'     => (bool) $profile['stayOnline'],
			'realtime' => Evo_Support_Cloud::active() ? wordplus_realtime()->config() : null,
		);
	}

	public static function member_name( $name, $user_id ): string {
		$user_id = (int) $user_id;

		return Evo_Support_Team::is_member( $user_id ) ? (string) Evo_Support_Team::profile( $user_id )['name'] : (string) $name;
	}

	public static function member_title( $title, $user_id ): string {
		$user_id = (int) $user_id;

		return Evo_Support_Team::is_member( $user_id ) ? (string) ( Evo_Support_Team::profile( $user_id )['title'] ?? $title ) : (string) $title;
	}

	public static function phone_changed( $device ): void {
		$user = is_array( $device ) ? (int) ( $device['user_id'] ?? 0 ) : 0;
		$app  = function_exists( 'wordplus_app' ) ? wordplus_app() : null;

		if ( $user <= 0 || ! $app ) {
			return;
		}

		$until = 0;
		foreach ( $app->native_devices( array( $user ) )[ $user ] ?? array() as $phone ) {
			$until = max( $until, (int) strtotime( $phone['used_at'] . ' UTC' ) + WordPlus_SDK_App::UNUSED );
		}

		update_user_meta( $user, self::PHONE, $until );
		delete_transient( Evo_Support_Team::ONLINE_CACHE );
	}

	public static function online_by_phone( int $user_id, ?int $now = null ): bool {
		return self::on() && (int) get_user_meta( $user_id, self::PHONE, true ) > ( $now ?? time() ) && ! empty( Evo_Support_Team::profile( $user_id )['stayOnline'] ) && class_exists( 'Evo_Support_Push' ) && Evo_Support_Push::on();
	}

	public static function nobody_picked_up( array $row, ?int $now = null ): bool {
		$now  = $now ?? time();
		$wait = (int) Evo_Support_Settings::get( 'phoneWait' ) * MINUTE_IN_SECONDS;

		if ( ! self::on() || $wait <= 0 || 'open' !== $row['status'] || (int) $row['assigned'] > 0 || 'team' !== $row['waiting'] ) {
			return false;
		}

		if ( $now - (int) ( Evo_Support_Time::ms( (string) $row['created_at'] ) / 1000 ) < $wait || Evo_Support_Assistant::answers( $row ) || ! Evo_Support_Team::by_phone_alone( $now ) ) {
			return false;
		}

		if ( ! Evo_Support_Messages::last_event( (int) $row['id'], 'away' ) ) {
			Evo_Support_Messages::event( (int) $row['id'], 'away', array( 'pickup' => true ) );
		}

		return true;
	}

	public static function has_phone( int $user_id ): bool {
		$app = self::on() && function_exists( 'wordplus_app' ) ? wordplus_app() : null;

		return $app && ! empty( $app->member_devices( $user_id ) );
	}

	public static function daily(): void {
		$app = function_exists( 'wordplus_app' ) ? wordplus_app() : null;

		if ( $app ) {
			$app->clean();
		}
	}

	public static function uninstall(): void {
		global $wpdb;

		$app = function_exists( 'wordplus_app' ) ? wordplus_app() : null;

		if ( ! $app || array() === array_diff( $app->inbox_slugs(), array( EVO_SUPPORT_PRODUCT ) ) ) {
			if ( (int) get_option( 'wordplus_app_devices_db', 0 ) > 0 && class_exists( 'WP_Session_Tokens' ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				foreach ( (array) $wpdb->get_results( "SELECT user_id, session FROM {$wpdb->prefix}wordplus_app_devices WHERE session <> ''", ARRAY_A ) as $phone ) {
					WP_Session_Tokens::get_instance( (int) $phone['user_id'] )->destroy( (string) $phone['session'] );
				}
			}
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wordplus_app_devices" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			delete_option( 'wordplus_app_devices_db' );
		}
	}

	public static function admin_data( $data, $screen ): array {
		$data = (array) $data;
		$user = get_current_user_id();

		if ( 'inbox' === $screen && self::in_app() ) {
			$data['app'] = array(
				'push'  => class_exists( 'Evo_Support_Push' ) ? Evo_Support_Push::state() : 'free',
				'phone' => self::online_by_phone( $user ),
			);
		} elseif ( 'inbox' === $screen && wp_is_mobile() && self::stores() && ! self::has_phone( $user ) ) {
			$data['appOffer'] = array(
				'push'   => class_exists( 'Evo_Support_Push' ) && Evo_Support_Push::on(),
				'stores' => self::stores(),
			);
		}

		if ( 'profile' === $screen ) {
			$app = function_exists( 'wordplus_app' ) ? wordplus_app() : null;

			$data['app']    = null === $app ? null : array(
				'rest'   => esc_url_raw( rest_url( 'wordplus/v1/' ) ),
				'stores' => self::stores() ?? array(
					'ios'     => '',
					'android' => '',
				),
			);
			$data['phones'] = class_exists( 'Evo_Support_Push' ) ? Evo_Support_Push::phones( $user ) : array();
		}

		return $data;
	}

	public static function stores(): ?array {
		$app = function_exists( 'wordplus_app' ) ? wordplus_app() : null;

		if ( ! $app ) {
			return null;
		}

		return method_exists( $app, 'stores' ) ? $app->stores() : array(
			'ios'     => '',
			'android' => '',
		);
	}

	public static function pwa_data( $data, $screen ): array {
		$data = (array) $data;

		if ( self::pwa() && in_array( $screen, array( 'inbox', 'profile' ), true ) ) {
			$data['pwaOn'] = true;
		}

		return $data;
	}

	public static function head(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$page   = $screen ? Evo_Support_Admin::screen( (string) $screen->id ) : null;

		if ( 'inbox' === $page && self::in_app() ) {
			echo '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">' . "\n";
			Evo_Support_Admin::print_inline_style( 'evo-support-in-app', 'html.wp-toolbar{padding-top:0!important}#wpadminbar,#adminmenumain,#adminmenuback,#adminmenuwrap,#wpfooter,.update-nag,.notice{display:none!important}#wpcontent,#wpbody,#wpbody-content{margin:0!important;padding:0!important}' );
			return;
		}

		if ( ! self::pwa() || ( 'inbox' !== $page && 'profile' !== $page ) ) {
			return;
		}

		$color = self::admin_color();
		$icon  = self::icons()[0]['src'];

		echo '<link rel="manifest" href="' . esc_url( add_query_arg( 'color', ltrim( $color, '#' ), rest_url( Evo_Support_Rest::NS . '/manifest' ) ) ) . '">' . "\n";
		echo '<meta name="theme-color" content="' . esc_attr( $color ) . '">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( $icon ) . '">' . "\n";
	}

	private static function admin_color(): string {
		global $_wp_admin_css_colors;

		$scheme = (string) get_user_option( 'admin_color' );
		$colors = $_wp_admin_css_colors[ '' !== $scheme ? $scheme : 'fresh' ]->colors ?? array();

		return (string) ( sanitize_hex_color( (string) ( $colors[2] ?? '' ) ) ?? '' ) ?: '#2271b1';
	}

	private static function icons(): array {
		$icons = array();

		foreach ( array( 192, 512 ) as $size ) {
			$url     = function_exists( 'get_site_icon_url' ) ? (string) get_site_icon_url( $size ) : '';
			$icons[] = array(
				'src'   => '' !== $url ? $url : EVO_SUPPORT_URL . 'images/icon-' . $size . '.png',
				'sizes' => $size . 'x' . $size,
			);
		}

		return $icons;
	}

	public static function routes( string $ns ): void {
		if ( ! self::pwa() ) {
			return;
		}

		register_rest_route(
			$ns,
			'/manifest',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'manifest' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function manifest( WP_REST_Request $request ): WP_REST_Response {
		$site  = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$color = sanitize_hex_color( '#' . (string) $request->get_param( 'color' ) );

		$response = new WP_REST_Response(
			array(
				/* translators: %s: the site's name */
				'name'             => sprintf( _x( '%s support', 'The name of the inbox installed on a computer', 'evo-support' ), $site ),
				'short_name'       => $site,
				'id'               => self::inbox_url(),
				'start_url'        => self::inbox_url(),
				'scope'            => (string) ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ),
				'display'          => 'standalone',
				'background_color' => '#ffffff',
				'theme_color'      => $color ? $color : '#2271b1',
				'icons'            => self::icons(),
			)
		);
		$response->header( 'Content-Type', 'application/manifest+json' );

		return $response;
	}

	public static function quiet_admin(): void {
		global $plugin_page;

		if ( self::in_app() && Evo_Support_Admin::MENU === (string) $plugin_page ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
			remove_all_actions( 'network_admin_notices' );
		}
	}

	public static function body_class( $classes ): string {
		return self::in_app() ? (string) $classes . ' bsp-in-app' : (string) $classes;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_App', 'init' ) );
