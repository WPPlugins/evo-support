<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Widget {

	const HANDLE = 'evo-support-bubble';

	const LAUNCHER = 'evo-support-launcher';

	private static bool $launchers = false;

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function shows(): bool {
		$shows = (string) Evo_Support_Settings::get( 'shows' );

		if ( 'signed' === $shows && ! is_user_logged_in() ) {
			return false;
		}

		if ( 'some' === $shows ) {
			$path = wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH );
			foreach ( preg_split( '/[\r\n,]+/', (string) Evo_Support_Settings::get( 'showsPages' ) ) as $line ) {
				$line = trim( (string) $line );
				if ( '' === $line ) {
					continue;
				}
				$hidden = '/' . trim( (string) wp_parse_url( $line, PHP_URL_PATH ), '/' );
				$wild   = '/*' === substr( $hidden, -2 );
				$hidden = $wild ? substr( $hidden, 0, -2 ) : rtrim( $hidden, '/' );
				$here   = rtrim( (string) $path, '/' );
				if ( $here === $hidden || ( $wild && 0 === strpos( $here . '/', $hidden . '/' ) ) ) {
					return false;
				}
			}
		}

		return (bool) apply_filters( 'evo_support_bubble_shows', true );
	}

	public static function enqueue(): void {
		if ( self::register() ) {
			wp_enqueue_script( self::HANDLE );
			self::launcher_script();
		}
	}

	public static function chat_shows(): bool {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}

		return is_file( EVO_SUPPORT_DIR . Evo_Support_Admin::asset( 'bubble.js' ) ) && self::shows();
	}

	public static function launcher(): bool {
		if ( ! self::chat_shows() ) {
			return false;
		}

		self::$launchers = true;
		if ( did_action( 'wp_enqueue_scripts' ) ) {
			self::launcher_script();
		}

		return true;
	}

	private static function launcher_script(): void {
		$script = Evo_Support_Admin::asset( 'launcher.js' );

		if ( ! apply_filters( 'evo_support_launcher', self::$launchers ) || ! wp_script_is( self::HANDLE, 'registered' ) || ! is_file( EVO_SUPPORT_DIR . $script ) ) {
			return;
		}

		wp_enqueue_script(
			self::LAUNCHER,
			EVO_SUPPORT_URL . $script,
			array( self::HANDLE ),
			Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	public static function register(): bool {
		$script = Evo_Support_Admin::asset( 'bubble.js' );

		if ( ! is_file( EVO_SUPPORT_DIR . $script ) || ! self::shows() ) {
			return false;
		}

		wp_register_script(
			self::HANDLE,
			EVO_SUPPORT_URL . $script,
			array(),
			Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		return wp_add_inline_script( self::HANDLE, 'window.evoSupport = ' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	public static function default_welcome(): string {
		return __( 'Hi, ask us anything. We are happy to help.', 'evo-support' );
	}

	public static function config(): array {
		$settings = Evo_Support_Settings::all();
		$user     = wp_get_current_user();
		$panel    = Evo_Support_Admin::asset( 'panel.js' );
		$registry = function_exists( 'wordplus_visitors' ) ? wordplus_visitors() : null;
		$bot = Evo_Support_Assistants::for_chat( null );
		$faces = array_slice( Evo_Support_Offers::members(), 0, 3 );
		cache_users( $faces );
		$asks = Evo_Support_Forms::before_on();
		$prechat = Evo_Support_Admin::asset( $asks && Evo_Support_Panel_Forms::before_chunk() ? 'panel-form.js' : 'prechat.js' );

		$config = array(
			'rest'     => esc_url_raw( rest_url( Evo_Support_Rest::NS . '/' ) ),
			'nonce'    => $user->exists() ? wp_create_nonce( 'wp_rest' ) : '',
			'nonceUrl' => admin_url( 'admin-ajax.php?action=rest-nonce' ),
			'panel'    => add_query_arg( 'ver', Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $panel ), EVO_SUPPORT_URL . $panel ),
			'words'    => (string) Evo_Support_Translations::words_url( 'panel', 'evoSupportWords' ),
			'visitor'  => $registry ? array(
				'script'   => self::registry_script(),
				'endpoint' => esc_url_raw( rest_url( 'wordplus/v1/visitors' ) ),
			) : null,
			'site'     => html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'locale'   => str_replace( '_', '-', determine_locale() ),
			'hours12'  => Evo_Support_Time::hours12(),
			'rtl'      => is_rtl(),
			'color'    => (string) $settings['color'],
			'icon'     => Evo_Support_Icons::svg( (string) $settings['icon'] ),
			'corner'   => (string) $settings['corner'],
			'scheme'   => (string) $settings['scheme'],
			'font'     => Evo_Support_Scope::font_stack( (string) $settings['font'] ),
			'welcome'  => '' !== trim( (string) $settings['welcome'] ) ? (string) $settings['welcome'] : self::default_welcome(),
			'teaser'   => (bool) $settings['teaserOn'],
			'before'   => $asks ? 'name-email' : 'nothing',
			'known'    => $asks ? (int) Evo_Support_Panel_Forms::kept()['known'] : 0,
			'prechatScript' => $asks ? add_query_arg( 'ver', Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $prechat ), EVO_SUPPORT_URL . $prechat ) : '',
			'prechatAtOpen' => $asks,
			'away'     => (string) Evo_Support_Scope::get( 'away', Evo_Support_Offers::start() ),
			'rating'   => (bool) $settings['rating'],
			'reopen'   => (string) $settings['reopen'],
			'reopenDays' => (string) $settings['reopenDays'],
			'files'    => array(
				'on'      => (bool) $settings['filesOn'],
				'kinds'   => array_values( (array) $settings['kinds'] ),
				'maxSize' => max( 1, min( Evo_Support_Files::MAX_MB, (int) $settings['maxSize'] ) ),
			),
			'help'     => array(
				'on'     => Evo_Support_Knowledge::help_on(),
				'inChat' => ! empty( Evo_Support_Knowledge_Rest::offered_bases() ),
				'url'    => Evo_Support_Knowledge::help_on() ? home_url( '/' . $settings['helpSlug'] . '/' ) : '',
			),
			'bot'      => array(
				'on'       => Evo_Support_Assistant::ready(),
				'id'       => $bot ? (int) $bot['id'] : 0,
				'name'     => $bot ? (string) $bot['name'] : Evo_Support_Assistants::name_of( '' ),
				'photo'    => $bot ? (string) $bot['photo'] : '',
				'greeting' => $bot ? (string) ( $bot['greeting'] ?? '' ) : '',
				'late'     => $bot && 'late' === ( $bot['when'] ?? 'first' ),
			),
			'calls'    => Evo_Support_Cloud::calls_config(),
			'page'     => self::page(),
			'hours'    => Evo_Support_Hours::for_website(),
			'pageRules' => Evo_Support_Department_Rules::active(),
			'maximize'  => (bool) $settings['maximizeOn'],
			'sound'     => (bool) $settings['visitorSound'],
			'popout'    => $settings['popoutOn'] ? Evo_Support_Popout::url() : '',
			'labels'   => array(
				'open'    => __( 'Open the chat', 'evo-support' ),
				'close'   => __( 'Close the chat', 'evo-support' ),
				'unread'  => self::unread_labels(),
				'dismiss' => __( 'Dismiss', 'evo-support' ),
			),
			'user'     => $user->exists() ? array(
				'name'  => (string) $user->display_name,
				'email' => (string) $user->user_email,
			) : null,
			'realtime' => Evo_Support_Cloud::page(),
			'visit'    => Evo_Support_Browsing::on() ? array(
				'script'     => add_query_arg( 'ver', Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . Evo_Support_Admin::asset( 'visit.js' ) ), EVO_SUPPORT_URL . Evo_Support_Admin::asset( 'visit.js' ) ),
				'browsing'   => (bool) $settings['browsingOn'],
				'consent'    => 'consent' === $settings['consent'],
				'rules'      => Evo_Support_Invitations::active(),
				'once'       => (string) $settings['inviteOnce'],
				'skipClosed' => (bool) $settings['skipClosed'],
				'people'     => Evo_Support_Browsing::people_only(),
			) : null,
			'faces'    => Evo_Support_Identities::any()
				? array_slice( Evo_Support_Identities::distinct( array_map( static fn( $user ) => Evo_Support_Identities::over( Evo_Support_Team::face( $user ), Evo_Support_Identities::face_on( (int) $user ) ), Evo_Support_Offers::members() ) ), 0, 3 )
				: array_map( array( 'Evo_Support_Team', 'face' ), $faces ),
		);

		return (array) apply_filters( 'evo_support_widget_config', $config );
	}

	private static function unread_labels(): array {
		$labels = array();

		for ( $count = 1; $count <= 9; $count++ ) {
			/* translators: %d: how many new messages */
			$labels[] = sprintf( _n( 'Open the chat, %d new message', 'Open the chat, %d new messages', $count, 'evo-support' ), $count );
		}
		$labels[] = __( 'Open the chat, more than 9 new messages', 'evo-support' );

		return $labels;
	}

	public static function page_title(): string {
		$title = '';

		if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() && wc_get_page_id( 'shop' ) > 0 ) {
			$title = get_the_title( wc_get_page_id( 'shop' ) );
		} elseif ( is_singular() ) {
			$title = get_the_title( get_queried_object_id() );
		} elseif ( is_home() && ! is_front_page() && get_option( 'page_for_posts' ) ) {
			$title = get_the_title( (int) get_option( 'page_for_posts' ) );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$title = single_term_title( '', false );
		} elseif ( is_post_type_archive() ) {
			$title = post_type_archive_title( '', false );
		}

		$title = trim( wp_strip_all_tags( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) ) );

		return (string) apply_filters( 'evo_support_page_title', $title );
	}

	private static function registry_script(): string {
		$sdk = WordPlus_SDK::instance();

		return (string) $sdk->url( 'visitors/visitor.min.js' ) . '?wplusv=' . rawurlencode( (string) $sdk->asset_version( 'visitors/visitor.min.js' ) );
	}

	public static function page(): array {
		$type = 'other';
		if ( is_front_page() ) {
			$type = 'home';
		} elseif ( class_exists( 'Evo_Support_Integrations' ) && '' !== Evo_Support_Integrations::page_kind() ) {
			$type = Evo_Support_Integrations::page_kind();
		} elseif ( is_singular( Evo_Support_Knowledge::POST_TYPE ) ) {
			$type = 'article';
		}

		$page = array(
			'url'   => '',
			'title' => self::page_title(),
			'type'  => $type,
		);

		if ( ! empty( Evo_Support_Department_Rules::active() ) ) {
			if ( 'article' === $type ) {
				$page['bases'] = Evo_Support_Knowledge_Bases::of_article( get_queried_object_id() );
			}
			if ( taxonomy_exists( 'product_cat' ) && is_singular( 'product' ) ) {
				$terms         = get_the_terms( get_queried_object_id(), 'product_cat' );
				$page['terms'] = is_array( $terms ) ? array_values( wp_list_pluck( $terms, 'slug' ) ) : array();
			}
		}

		return $page;
	}
}
