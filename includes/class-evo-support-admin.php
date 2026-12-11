<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Admin {

	const MENU = 'evo-support';

	const UPGRADE_PAGE = 'evo-support-upgrade';

	const CAPABILITY = Evo_Support_Team::CAPABILITY;

	const SCRIPT = 'evo-support-admin';

	const SCREENS = array(
		self::MENU             => 'inbox',
		'evo-support-profile'  => 'profile',
		'evo-support-settings' => 'settings',
	);

	const ICON = 'images/icon.png';

	const MENU_ICON = 'images/menu-icon.svg';

	const LINKS = array(
		'docs'      => 'https://www.wordplus.cloud/docs/better-support/',
		'community' => 'https://www.wordplus.org/groups/evo-support/',
		'translate' => 'https://translate.wordpress.org/projects/wp-plugins/evo-support/',
	);

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_menu', array( __CLASS__, 'order_menu' ), 999 );
		add_action( 'admin_menu', array( __CLASS__, 'count_menu' ), 1000 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'count_style' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'slow_heartbeat' ) );
	}

	public static function slow_heartbeat( $hook_suffix ): void {
		if ( 'inbox' === self::screen( (string) $hook_suffix ) ) {
			wp_add_inline_script( 'heartbeat', 'window.wp && window.wp.heartbeat && window.wp.heartbeat.interval( 120 );' );
		}
	}

	public static function body_class( $classes ): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return (string) $classes . ( $screen && 'inbox' === self::screen( (string) $screen->id ) ? ' bsp-inbox-page' : '' );
	}

	public static function add_menu(): void {
		add_menu_page(
			__( 'Evo Support', 'evo-support' ),
			__( 'Evo Support', 'evo-support' ),
			self::CAPABILITY,
			self::MENU,
			array( __CLASS__, 'render' ),
			self::menu_icon()
		);

		add_submenu_page(
			self::MENU,
			__( 'Inbox', 'evo-support' ),
			__( 'Inbox', 'evo-support' ),
			self::CAPABILITY,
			self::MENU,
			array( __CLASS__, 'render' )
		);

		add_submenu_page(
			self::MENU,
			__( 'Your profile', 'evo-support' ),
			__( 'Your profile', 'evo-support' ),
			self::CAPABILITY,
			'evo-support-profile',
			array( __CLASS__, 'render' ),
			20
		);

		add_submenu_page(
			self::MENU,
			__( 'Settings', 'evo-support' ),
			__( 'Settings', 'evo-support' ),
			Evo_Support_Team::MANAGE,
			'evo-support-settings',
			array( __CLASS__, 'render' ),
			21
		);

	}

	public static function menu_icon(): string {
		$svg = is_readable( EVO_SUPPORT_DIR . self::MENU_ICON ) ? trim( (string) file_get_contents( EVO_SUPPORT_DIR . self::MENU_ICON ) ) : '';

		return '' !== $svg ? 'data:image/svg+xml;base64,' . base64_encode( $svg ) : 'dashicons-format-chat';
	}

	public static function count_menu(): void {
		global $menu;

		$count = self::menu_count();
		if ( '' === $count || ! is_array( $menu ) ) {
			return;
		}

		foreach ( $menu as $index => $item ) {
			if ( is_array( $item ) && self::MENU === ( $item[2] ?? '' ) ) {
				$menu[ $index ][0] .= $count;
			}
		}
	}

	public static function count_style(): void {
		if ( current_user_can( self::CAPABILITY ) ) {
			wp_add_inline_style( 'admin-menu', '#adminmenu .wp-menu-name .awaiting-mod.bsp-menu-count{background:#d63638;color:#fff}#adminmenu #toplevel_page_evo-support .wp-menu-name{white-space:nowrap}' );
		}
	}

	public static function menu_count(): string {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return '';
		}

		$count = Evo_Support_Conversations::waiting( get_current_user_id() );
		if ( $count <= 0 ) {
			return '';
		}

		/* translators: %d: how many chats wait for the team */
		$label = sprintf( _n( '%d chat waiting', '%d chats waiting', $count, 'evo-support' ), $count );

		return ' <span class="awaiting-mod bsp-menu-count" aria-label="' . esc_attr( $label ) . '">' . esc_html( (string) $count ) . '</span>';
	}

	public static function order_menu(): void {
		global $submenu;

		if ( empty( $submenu[ self::MENU ] ) || ! is_array( $submenu[ self::MENU ] ) ) {
			return;
		}

		$order = array( self::MENU );
		if ( class_exists( 'Evo_Support_Knowledge' ) ) {
			$order[] = 'edit.php?post_type=' . Evo_Support_Knowledge::POST_TYPE;
			$order[] = 'edit-tags.php?taxonomy=' . Evo_Support_Knowledge::TAXONOMY . '&amp;post_type=' . Evo_Support_Knowledge::POST_TYPE;
			$order[] = 'edit-tags.php?taxonomy=' . Evo_Support_Knowledge::TAXONOMY . '&post_type=' . Evo_Support_Knowledge::POST_TYPE;
		}
		$order[] = 'evo-support-profile';
		$order[] = 'evo-support-settings';
		$order[] = self::UPGRADE_PAGE;

		$items = array_values( $submenu[ self::MENU ] );
		$keyed = array();
		foreach ( $items as $index => $item ) {
			$place   = array_search( (string) ( $item[2] ?? '' ), $order, true );
			$keyed[] = array( false === $place ? count( $order ) : $place, $index, $item );
		}

		usort(
			$keyed,
			static function ( $a, $b ) {
				return $a[0] === $b[0] ? $a[1] - $b[1] : $a[0] - $b[0];
			}
		);

		$submenu[ self::MENU ] = array_column( $keyed, 2 );
	}

	public static function screen( string $hook_suffix ): ?string {
		foreach ( self::SCREENS as $slug => $screen ) {
			if ( 'toplevel_page_' . $slug === $hook_suffix || substr( $hook_suffix, -strlen( '_page_' . $slug ) ) === '_page_' . $slug ) {
				return $screen;
			}
		}

		return null;
	}

	public static function asset( string $name ): string {
		$readable = 'assets/' . $name;
		$minified = 'assets/' . preg_replace( '/\.(js|css)$/', '.min.$1', $name );

		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG && is_file( EVO_SUPPORT_DIR . $readable ) ) {
			return $readable;
		}

		return is_file( EVO_SUPPORT_DIR . $minified ) ? $minified : $readable;
	}

	public static function asset_version( string $path ): string {
		if ( defined( 'EVO_SUPPORT_DEV' ) && EVO_SUPPORT_DEV && is_file( $path ) ) {
			return (string) filemtime( $path );
		}

		return EVO_SUPPORT_VERSION;
	}

	public static function print_inline_style( string $handle, string $css ): void {
		if ( ! wp_style_is( $handle, 'registered' ) ) {
			wp_register_style( $handle, false, array(), EVO_SUPPORT_VERSION );
		}
		wp_add_inline_style( $handle, $css );

		wp_print_styles( $handle );
	}

	public static function enqueue( $hook_suffix ): void {
		$screen = self::screen( (string) $hook_suffix );
		$script = self::asset( 'admin.js' );

		if ( null === $screen || ! is_file( EVO_SUPPORT_DIR . $script ) || ! function_exists( 'wordplus_sdk_ui_enqueue' ) ) {
			return;
		}

		wordplus_sdk_ui_enqueue();

		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );

		$style = self::asset( 'admin.css' );
		if ( is_file( EVO_SUPPORT_DIR . $style ) ) {
			wp_enqueue_style( self::SCRIPT, EVO_SUPPORT_URL . $style, array( 'wordplus-ui' ), self::asset_version( EVO_SUPPORT_DIR . $style ) );
		}

		$deps = array( 'wordplus-ui', 'wp-element', 'wp-i18n' );

		if ( 'settings' === $screen && function_exists( 'wordplus_storage' ) && wordplus_storage() && current_user_can( 'manage_options' ) ) {
			wordplus_storage()->admin()->enqueue();
			$deps[] = 'wordplus-storage-admin';
		}

		if ( 'settings' === $screen && current_user_can( 'manage_options' ) ) {
			foreach ( array( 'wordplus_captcha' => 'wordplus-captcha-admin', 'wordplus_geo' => 'wordplus-geo-admin' ) as $part => $handle ) {
				if ( function_exists( $part ) && $part() ) {
					$part()->enqueue_admin();
					$deps[] = $handle;
				}
			}

			if ( function_exists( 'wordplus_mail' ) && wordplus_mail() && method_exists( wordplus_mail(), 'enqueue_admin' ) && wordplus_mail()->enqueue_admin( Evo_Support_Mail_Part::PLUGIN ) ) {
				$deps[] = 'wordplus-mail-admin';
			}
		}

		$deps = (array) apply_filters( 'evo_support_admin_script_deps', $deps, $screen );

		$tooltips = 'inbox' === $screen && function_exists( 'wordplus_tooltips' ) ? wordplus_tooltips() : null;
		if ( $tooltips ) {
			$deps[] = $tooltips->script();
			wp_enqueue_style( $tooltips->script() );
		}

		$lightbox = 'inbox' === $screen && function_exists( 'wordplus_lightbox' ) ? wordplus_lightbox() : null;
		if ( $lightbox ) {
			$lightbox->enqueue();
		}

		$file = (array) apply_filters( 'evo_support_admin_script', array( 'path' => EVO_SUPPORT_DIR . $script, 'url' => EVO_SUPPORT_URL . $script ), $screen );
		wp_enqueue_script( self::SCRIPT, (string) $file['url'], $deps, self::asset_version( (string) $file['path'] ), true );
		wp_add_inline_script( self::SCRIPT, 'window.evoSupportAdmin = ' . wp_json_encode( self::page_data( $screen ) ) . ';', 'before' );
	}

	public static function page_data( string $screen ): array {
		$user = get_current_user_id();
		$data = array(
			'screen'   => $screen,
			'version'  => evo_support_release_version(),
			'restUrl'  => esc_url_raw( rest_url( 'evo-support/v1/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'nonceUrl' => admin_url( 'admin-ajax.php?action=rest-nonce' ),
			'host'     => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			'hours12'  => Evo_Support_Time::hours12(),
			'cloud'    => Evo_Support_Cloud::active(),
			'urls'     => array(
				'inbox'    => admin_url( 'admin.php?page=' . self::MENU ),
				'settings' => admin_url( 'admin.php?page=evo-support-settings' ),
				'profile'  => admin_url( 'admin.php?page=evo-support-profile' ),
				'articles' => admin_url( 'edit.php?post_type=' . Evo_Support_Knowledge::POST_TYPE ),
				'licence'  => Evo_Support_Cloud::page_url(),
				'flags'    => self::flags_url(),
				'icon'     => EVO_SUPPORT_URL . self::ICON,
				'site'     => home_url( '/' ),
			),
			'links'    => self::LINKS,
			'askAi'    => self::ask_ai(),
		);

		if ( 'inbox' === $screen ) {
			$profile = Evo_Support_Team::profile( $user );
			$data   += array(
				'me'            => Evo_Support_Team::present( $user ),
				'team'          => array_map( array( 'Evo_Support_Team', 'present' ), Evo_Support_Team::members() ),
				'status'        => Evo_Support_Team::status( $user ),
				'awayAfter'     => (int) $profile['awayAfter'],
				'idle'          => Evo_Support_Team::idle( $user ),
				'waiting'       => Evo_Support_Conversations::waiting( $user ),
				'departments'   => Evo_Support_Departments::for_inbox( $user ),
				'websites'      => Evo_Support_Websites::many() ? Evo_Support_Websites::names( true ) : null,
				'cursor'        => Evo_Support_Events::last(),
				'notifications' => array(
					'sound'        => (bool) $profile['notifications']['sound'],
					'browserNotes' => (bool) $profile['notifications']['browserNotes'],
					'tabCount'     => (bool) $profile['notifications']['tabCount'],
				),
				'keys'          => (bool) $profile['keys'],
				'undoSend'      => max( 0, min( 300, (int) apply_filters( 'evo_support_undo_seconds', (int) Evo_Support_Settings::get( 'undoSend' ) ) ) ),
				'mailBcc'       => Evo_Support_Mail::takes_bcc(),
				'sections'      => (object) ( is_array( $profile['sections'] ) ? $profile['sections'] : array() ),
				'sort'          => Evo_Support_Team::sort( $profile['sort'] ),
				'calls'         => Evo_Support_Cloud::calls_config( 'admin-call.js' ),
				'realtime'      => Evo_Support_Cloud::page(),
				'browsing'      => (bool) Evo_Support_Settings::get( 'browsingOn' ),
				'replies'       => Evo_Support_Replies::for_user( $user ),
				'inviteText'    => '' !== (string) Evo_Support_Settings::get( 'inviteText' ) ? (string) Evo_Support_Settings::get( 'inviteText' ) : __( 'Hi! Can I help you with anything?', 'evo-support' ),
			);
			$data = self::preload( $data );
		}

		return (array) apply_filters( 'evo_support_admin_data', $data, $screen );
	}

	private static function preload( array $data ): array {
		$read = static function ( string $route, array $query ) {
			$request = new WP_REST_Request( 'GET', '/evo-support/v1/' . $route );
			$request->set_query_params( $query );
			$response = rest_do_request( $request );

			return $response->is_error() ? null : rest_get_server()->response_to_data( $response, false );
		};

		$sort       = (string) ( $data['sort']['folders'] ?? 'answer' );
		$query      = array(
			'inbox' => 'all',
			'view'  => 'unassigned',
			'sort'  => in_array( $sort, Evo_Support_Conversations::SORTS, true ) ? $sort : 'answer',
		);
		$department = (string) ( $data['departments']['opensOn'] ?? 'all' );
		if ( 'all' !== $department ) {
			$query['department'] = $department;
		}
		$list    = $read( 'inbox', $query );
		$preload = array();
		if ( is_array( $list ) ) {
			$preload['list'] = array(
				'query'  => (object) $query,
				'answer' => $list,
			);
		}
		if ( ! empty( $data['browsing'] ) ) {
			$visitors = $read( 'inbox/visitors', array() );
			if ( is_array( $visitors ) ) {
				$preload['visitors'] = $visitors;
			}
			$earlier = $read( 'inbox/visitors/earlier', array() );
			if ( is_array( $earlier ) ) {
				$preload['earlier'] = $earlier;
			}
		}
		$data['preload'] = (object) $preload;

		if ( ! empty( $data['realtime']['config'] ) && function_exists( 'wordplus_realtime' ) ) {
			$first = (int) ( $list['conversations'][0]['id'] ?? 0 );
			$names = array( Evo_Support_Cloud::room( 'team' ) );
			if ( $first > 0 ) {
				$names[] = Evo_Support_Cloud::room( 'c' . $first );
			}
			$people = array();
			foreach ( (array) ( $preload['visitors']['visitors'] ?? array() ) as $browsing ) {
				$people[] = (int) ( $browsing['visitor']['id'] ?? 0 );
			}
			foreach ( (array) ( $preload['visitors']['chats'] ?? array() ) as $row ) {
				$people[] = (int) ( $row['visitor']['id'] ?? 0 );
			}
			foreach ( array_slice( array_unique( array_filter( $people ) ), 0, 90 ) as $person ) {
				$names[] = Evo_Support_Cloud::room( 'p' . $person );
			}
			$grant = wordplus_realtime()->authorize( $names, wordplus_realtime()->call_user() );
			if ( ! empty( $grant['token'] ) ) {
				$denied  = (array) ( $grant['denied'] ?? array() );
				$granted = array_values( array_diff( $names, array_keys( $denied ) ) );
				$config  = $data['realtime']['config'];

				$config['grants']   = (array) ( $config['grants'] ?? array() );
				$config['grants'][] = array(
					'token' => (string) $grant['token'],
					'exp'   => (int) ( $grant['exp'] ?? 0 ),
					'rooms' => $granted,
				);
				if ( ! empty( $grant['keys'] ) ) {
					$config['keys']['entries'] = array_merge( (array) ( $config['keys']['entries'] ?? array() ), array_values( (array) $grant['keys'] ) );
				}
				$data['realtime']['config'] = $config;
			}

			if ( ! empty( $data['calls'] ) && ! empty( $data['realtime']['calls'] ) && method_exists( wordplus_realtime(), 'authorize_call' ) ) {
				$line = wordplus_realtime()->authorize_call( array( 'line' => true ), wordplus_realtime()->call_user() );
				if ( ! empty( $line['token'] ) ) {
					$data['realtime']['config']['line'] = array(
						'token' => (string) $line['token'],
						'exp'   => (int) ( $line['exp'] ?? 0 ),
					);
				}
			}
		}

		return $data;
	}

	private static function flags_url(): string {
		$geo = function_exists( 'wordplus_geo' ) ? wordplus_geo() : null;

		return $geo ? (string) $geo->flags_url() : '';
	}

	private static function ask_ai(): ?array {
		if ( ! class_exists( 'WordPlus_SDK' ) || ! method_exists( 'WordPlus_SDK', 'instance' ) ) {
			return null;
		}

		$product = WordPlus_SDK::instance()->product( EVO_SUPPORT_PRODUCT );
		$admin   = $product && method_exists( $product, 'admin' ) ? $product->admin() : null;

		return $admin && method_exists( $admin, 'assistant' ) ? $admin->assistant()->link() : null;
	}

	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		if ( ! is_file( EVO_SUPPORT_DIR . self::asset( 'admin.js' ) ) || ! function_exists( 'wordplus_sdk_ui_enqueue' ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Evo Support', 'evo-support' ) . '</h1><div class="notice notice-error"><p>';
			echo esc_html__( 'The plugin is not built: run pnpm wordpress in its repository.', 'evo-support' );
			echo '</p></div></div>';
			return;
		}

		echo '<div id="evo-support-admin"></div>';
	}
}
