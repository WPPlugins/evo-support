<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Better_Messages {

	const KEY = 'better-support';

	const HELP = 'better-support-help';

	const BARS = array( 'mini', 'side', 'mobile' );

	const HANDLE = 'evo-support-tab';

	const ICON_SIZE   = 17;
	const ICON_STROKE = 1.6;

	private static $preview = false;

	public static function init(): void {
		add_filter( 'evo_support_settings_defaults', array( __CLASS__, 'defaults' ) );
		add_filter( 'evo_support_widget_config', array( __CLASS__, 'widget_config' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 5 );

		add_filter( 'better_messages_custom_tabs', array( __CLASS__, 'tabs' ), 10, 2 );
		add_filter( 'better_messages_tab_offers', array( __CLASS__, 'offers' ) );
		add_filter( 'better_messages_total_unread', array( __CLASS__, 'total_unread' ), 10, 2 );
		add_filter( 'better_messages_design_preview_scripts', array( __CLASS__, 'preview_scripts' ), 10, 2 );
	}

	public static function active(): bool {
		return function_exists( 'Better_Messages' );
	}

	public static function available(): bool {
		return self::active() && class_exists( 'Better_Messages_Offers' );
	}

	public static function on(): bool {
		return self::available() && (bool) Evo_Support_Settings::get( 'bmTab' );
	}

	private static function setting_on( string $key ): bool {
		$settings = self::active() && isset( Better_Messages()->settings ) ? (array) Better_Messages()->settings : array();

		return '1' === (string) ( $settings[ $key ] ?? '0' );
	}

	public static function guest_chat(): bool {
		return self::setting_on( 'guestChat' );
	}

	public static function phone_button(): bool {
		return self::setting_on( 'mobilePopup' );
	}

	public static function keys(): array {
		return self::help() ? array( self::KEY, self::HELP ) : array( self::KEY );
	}

	public static function bars(): array {
		$navigation = self::active() && isset( Better_Messages()->navigation ) ? Better_Messages()->navigation : null;

		if ( ! is_object( $navigation ) || ! method_exists( $navigation, 'get_shown_tabs' ) ) {
			return self::BARS;
		}

		$bars = array();
		foreach ( (array) $navigation->get_shown_tabs() as $tab ) {
			if ( is_array( $tab ) && in_array( (string) ( $tab['key'] ?? '' ), self::keys(), true ) ) {
				$bars = array_merge( $bars, (array) ( $tab['bars'] ?? array() ) );
			}
		}

		return array_values( array_intersect( self::BARS, $bars ) );
	}

	public static function label(): string {
		return _x( 'Live chat', 'The tab of the chat in the messenger of Better Messages', 'evo-support' );
	}

	public static function help(): bool {
		return ! empty( Evo_Support_Knowledge_Rest::offered_bases() );
	}

	public static function help_label(): string {
		return _x( 'Help', 'The tab of the help articles in the messenger of Better Messages', 'evo-support' );
	}

	public static function defaults( $defaults ): array {
		return (array) $defaults + array(
			'bmTab'   => false,
			'bmSound' => true,
			'bmOffer' => true,
		);
	}

	public static function tabs( $tabs, $user_id = 0 ): array {
		$tabs = is_array( $tabs ) ? $tabs : array();
		unset( $user_id );

		if ( ! self::on() || ! Evo_Support_Widget::shows() ) {
			return $tabs;
		}

		foreach ( self::own_tabs() as $tab ) {
			$tabs[] = $tab + array(
				'type'      => 'custom',
				'bars'      => self::BARS,
				'guestWall' => false,
			);
		}

		return $tabs;
	}

	public static function own_tabs(): array {
		$tabs = array(
			array(
				'key'   => self::KEY,
				'label' => self::label(),
				'icon'  => Evo_Support_Icons::svg( 'headset', self::ICON_SIZE, self::ICON_STROKE ),
			),
		);

		if ( self::help() ) {
			$tabs[] = array(
				'key'   => self::HELP,
				'label' => self::help_label(),
				'icon'  => Evo_Support_Icons::svg( 'guide', self::ICON_SIZE, self::ICON_STROKE ),
			);
		}

		return $tabs;
	}

	public static function offers( $offers ): array {
		$offers = is_array( $offers ) ? $offers : array();
		$on     = (bool) Evo_Support_Settings::get( 'bmTab' );

		if ( ! self::available() || ( ! $on && ! Evo_Support_Settings::get( 'bmOffer' ) ) ) {
			return $offers;
		}

		$help = self::help();

		$offers[] = array(
			'key'          => self::KEY,
			'plugin'       => 'Evo Support',
			'label'        => self::label(),
			'icon'         => EVO_SUPPORT_URL . Evo_Support_Admin::ICON,
			'text'         => $help
				? __( 'Evo Support is on this site. With its Live chat and Help tabs, visitors reach your team and your help articles from this bar, and its own chat button steps aside so they see one.', 'evo-support' )
				: __( 'Evo Support is on this site. With its tab, visitors reach your team from this bar, and its own chat button steps aside so they see one.', 'evo-support' ),
			'about'        => __( 'Live chat for your visitors, from the makers of Better Messages. Turned on and set up in Evo Support.', 'evo-support' ),
			'short'        => $help
				? __( 'Its chat and help as tabs in your messenger, so visitors have one button for both', 'evo-support' )
				: __( 'Its chat as a Live chat tab in your messenger, so visitors have one button for both', 'evo-support' ),
			'status'       => array(
				'on'  => $help
					? __( 'On. Visitors and members reach the support chat from a Live chat tab, with Help beside it, and the Evo Support button steps aside.', 'evo-support' )
					: __( 'On. Visitors and members reach the support chat from a Live chat tab, and the Evo Support button steps aside.', 'evo-support' ),
				'off' => __( 'Off. Visitors see two chat buttons, yours and the one of Evo Support. Turning the tab on saves it in Evo Support.', 'evo-support' ),
			),
			'rows'         => array(
				array(
					'title' => __( 'Guests', 'evo-support' ),
					'text'  => self::guest_chat()
						? __( 'Guest Chat is on, so guests see the Live chat tab too. It opens without the guest sign-in.', 'evo-support' )
						: __( 'Guest Chat is off, so guests get no messenger. Evo Support shows them its own button.', 'evo-support' ),
				),
			),
			'on'           => $on,
			'bars'         => self::BARS,
			'tabs'         => self::own_tabs(),
			'settings_url' => admin_url( 'admin.php?page=evo-support-settings#integrations' ),
			'enable'       => array(
				'url'  => rest_url( Evo_Support_Rest::NS . '/better-messages/tab' ),
				'data' => array( 'on' => true ),
			),
			'dismiss'      => array(
				'url'  => rest_url( Evo_Support_Rest::NS . '/better-messages/tab/dismiss' ),
				'data' => array(),
			),
		);

		return $offers;
	}

	public static function total_unread( $count, $user_id = 0 ): int {
		$count = (int) $count;

		if ( ! self::on() ) {
			return $count;
		}

		$visitor = Evo_Support_Visitors::of_person( (int) $user_id );

		return $visitor ? $count + Evo_Support_Conversations::unread_by_visitor( (int) $visitor['id'] ) : $count;
	}

	public static function widget_config( $config ): array {
		$config = (array) $config;

		if ( self::on() ) {
			$config['tab'] = array(
				'key'   => self::KEY,
				'bars'  => self::bars(),
				'sound' => (bool) Evo_Support_Settings::get( 'bmSound' ),
				/* translators: %s: the name of the tab of the chat in Better Messages, as the administrator gave it there. */
				'dot'   => __( '%s, the team is online', 'evo-support' ),
			);
			if ( self::help() ) {
				$config['tab']['help'] = self::HELP;
			}
			if ( is_user_logged_in() ) {
				$config['tab']['online'] = array() !== Evo_Support_Team::online();
			}
		}
		if ( self::$preview ) {
			$config['visit'] = null;
		}

		return $config;
	}

	public static function register(): bool {
		$script = Evo_Support_Admin::asset( 'tab.js' );

		if ( ! self::on() || ! is_file( EVO_SUPPORT_DIR . $script ) ) {
			return false;
		}

		return wp_register_script( self::HANDLE, EVO_SUPPORT_URL . $script, array( 'wp-hooks' ), Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ), true );
	}

	public static function enqueue(): void {
		if ( Evo_Support_Widget::shows() && self::register() ) {
			wp_enqueue_script( self::HANDLE );
		}
	}

	public static function preview_scripts( $handles, $surface = '' ): array {
		$handles = is_array( $handles ) ? $handles : array();
		unset( $surface );

		if ( ! self::on() ) {
			return $handles;
		}

		self::$preview = true;
		wp_deregister_script( self::HANDLE );
		wp_deregister_script( Evo_Support_Widget::HANDLE );
		$ready = self::register() && Evo_Support_Widget::register();
		self::$preview = false;

		return $ready ? array_merge( $handles, array( self::HANDLE, Evo_Support_Widget::HANDLE ) ) : $handles;
	}

	public static function routes(): void {

		register_rest_route(
			Evo_Support_Rest::NS,
			'/better-messages/tab',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'turn' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
				'args'                => array(
					'on' => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			Evo_Support_Rest::NS,
			'/better-messages/tab/dismiss',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'dismiss' ),
				'permission_callback' => array( 'Evo_Support_Settings_Page', 'can_manage' ),
			)
		);
	}

	public static function turn( WP_REST_Request $request ): WP_REST_Response {
		Evo_Support_Settings::save( array( 'bmTab' => (bool) $request->get_param( 'on' ) ) );

		return new WP_REST_Response( array( 'on' => (bool) Evo_Support_Settings::get( 'bmTab' ) ) );
	}

	public static function dismiss(): WP_REST_Response {
		Evo_Support_Settings::save( array( 'bmOffer' => false ) );

		return new WP_REST_Response( array( 'offered' => false ) );
	}

	public static function admin_data( $data, $screen = '' ): array {
		$data = (array) $data;

		if ( 'settings' === $screen && self::active() ) {
			$data['betterMessages'] = array(
				'ready'       => self::available(),
				'version'     => isset( Better_Messages()->version ) ? (string) Better_Messages()->version : '',
				'appearance'  => admin_url( 'admin.php?page=better-messages#/appearance/widgets' ),
				'guests'      => self::guest_chat(),
				'phoneButton' => self::phone_button(),
				'phone'       => admin_url( 'admin.php?page=better-messages#/appearance/mobile?scrollTo=mobilePopup' ),
			);
		}

		return $data;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Better_Messages', 'init' ) );
