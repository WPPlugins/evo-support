<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Requests {

	const LINK_ARG = 'wordplus-requests';

	const QUERY_VAR = 'evo_support_requests';

	const HANDLE = 'evo-support-requests';

	const BLOCK = 'evo-support/your-requests';

	const TEMPLATE = 'evo-support-requests';

	const EDITOR = 'evo-support-requests-block';

	const LINK_LIFE = HOUR_IN_SECONDS;

	const LINK_KEY = 'evo_support_link_';

	const MOST = 100;

	const RULES = 'evo_support_requests_rules';

	const LINK_JOB = 'evo_support_requests_link';

	private static $links = array();

	private static $held = false;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'rewrite' ), 20 );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		foreach ( Evo_Support_Help_Centre::TEMPLATE_TYPES as $type ) {
			add_filter( $type . '_template_hierarchy', array( __CLASS__, 'hierarchy' ) );
		}
		add_filter( 'get_block_templates', array( __CLASS__, 'block_templates' ), 10, 3 );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 100 );
		add_action( 'template_redirect', array( __CLASS__, 'headers' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_page' ), 20 );
		add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_action( 'evo_support_uninstall', array( __CLASS__, 'uninstall' ) );
		add_action( self::LINK_JOB, array( __CLASS__, 'send_link' ) );
	}

	public static function uninstall(): void {
		delete_option( self::RULES );
		delete_option( Evo_Support_WooCommerce::REQUESTS_RULES );
	}

	public static function url(): string {
		return home_url( '/' . trim( (string) Evo_Support_Settings::get( 'helpSlug' ), '/' ) . '/requests/' );
	}

	public static function rewrite(): void {
		$on   = (bool) Evo_Support_Settings::get( 'requestsPage' );
		$slug = trim( (string) Evo_Support_Settings::get( 'helpSlug' ), '/' );

		if ( $on ) {
			add_rewrite_rule( '^' . preg_quote( $slug, '/' ) . '/requests/?$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
		}

		$wanted = $on ? $slug : '';
		if ( get_option( self::RULES, false ) !== $wanted ) {
			update_option( self::RULES, $wanted, true );
			flush_rewrite_rules( false );
		}
	}

	public static function query_vars( $vars ): array {
		$vars   = (array) $vars;
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	public static function is_page(): bool {
		return (bool) get_query_var( self::QUERY_VAR ) && Evo_Support_Settings::get( 'requestsPage' );
	}

	public static function template( $template ) {
		if ( ! self::is_page() || ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) ) {
			return $template;
		}

		return __DIR__ . '/knowledge/views/requests-page.php';
	}

	public static function hierarchy( $templates ): array {
		return Evo_Support_Help_Centre::first_template( (array) $templates, self::TEMPLATE, self::is_page() );
	}

	public static function block_templates( $templates, $query = array(), $type = 'wp_template' ): array {
		if ( ! self::is_page() ) {
			return (array) $templates;
		}

		$content = Evo_Support_Help_Centre::template_part( 'header' )
			. '<!-- wp:group {"tagName":"main","layout":{"type":"default"}} --><main class="wp-block-group"><!-- wp:' . self::BLOCK . ' /--></main><!-- /wp:group -->'
			. Evo_Support_Help_Centre::template_part( 'footer' );

		return Evo_Support_Help_Centre::with_template( (array) $templates, (array) $query, (string) $type, self::TEMPLATE, __( 'Your requests', 'evo-support' ), $content );
	}

	public static function headers(): void {
		if ( ! self::is_page() ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
	}

	public static function title( $parts ): array {
		$parts = (array) $parts;

		if ( self::is_page() ) {
			$parts['title'] = __( 'Your requests', 'evo-support' );
		}

		return $parts;
	}

	public static function robots( $robots ): array {
		$robots = (array) $robots;

		if ( self::is_page() ) {
			$robots['noindex'] = true;
		}

		return $robots;
	}

	public static function enqueue_page(): void {
		if ( self::is_page() ) {
			self::enqueue( 'page' );
		}
	}

	public static function enqueue( string $mode ): void {
		if ( wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}

		$script = Evo_Support_Admin::asset( 'requests.js' );
		if ( ! is_file( EVO_SUPPORT_DIR . $script ) ) {
			return;
		}

		$words = Evo_Support_Translations::words_url( 'panel', 'evoSupportWords' );
		$deps  = array();
		if ( '' !== $words ) {
			wp_enqueue_script( self::HANDLE . '-words', $words, array(), EVO_SUPPORT_VERSION, array( 'in_footer' => true ) );
			$deps[] = self::HANDLE . '-words';
		}

		wp_enqueue_script( self::HANDLE, EVO_SUPPORT_URL . $script, $deps, Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ), array( 'in_footer' => true ) );
		wp_add_inline_script( self::HANDLE, 'window.evoSupportRequests = ' . wp_json_encode( self::config( $mode ) ) . ';', 'before' );
	}

	public static function config( string $mode ): array {
		$user = wp_get_current_user();

		return (array) apply_filters( 'evo_support_requests_config', array(
			'mode'     => $mode,
			'rest'     => esc_url_raw( rest_url( Evo_Support_Rest::NS . '/' ) ),
			'nonce'    => $user->exists() ? wp_create_nonce( 'wp_rest' ) : '',
			'nonceUrl' => admin_url( 'admin-ajax.php?action=rest-nonce' ),
			'signedIn' => $user->exists(),
			'email'    => '',
			'color'    => (string) Evo_Support_Settings::get( 'color' ),
			'locale'   => str_replace( '_', '-', determine_locale() ),
			'hours12'  => Evo_Support_Time::hours12(),
			'rtl'      => is_rtl(),
			'site'     => Evo_Support_Mail::site_name(),
			'help'     => Evo_Support_Knowledge::help_on() ? home_url( '/' . trim( (string) Evo_Support_Settings::get( 'helpSlug' ), '/' ) . '/' ) : '',
			'support'  => (string) Evo_Support_Settings::get( 'replyAddress' ),
			'account'  => (bool) Evo_Support_Settings::get( 'requestsAccount' ) && class_exists( 'WooCommerce' ),
			'realtime' => $user->exists() ? apply_filters( 'evo_support_requests_realtime', null ) : null,
			'files'    => array(
				'on'      => (bool) Evo_Support_Settings::get( 'filesOn' ),
				'kinds'   => array_values( (array) Evo_Support_Settings::get( 'kinds' ) ),
				'maxSize' => max( 1, min( Evo_Support_Files::MAX_MB, (int) Evo_Support_Settings::get( 'maxSize' ) ) ),
			),
		), $mode );
	}

	public static function render(): string {
		return '<div class="evo-support-requests" data-evo-support-requests></div>';
	}

	public static function print_host(): void {
		echo '<div class="evo-support-requests" data-evo-support-requests></div>';
	}

	public static function register_block(): void {
		register_block_type(
			EVO_SUPPORT_DIR . 'blocks/your-requests',
			array(
				'title'           => __( 'Your requests', 'evo-support' ),
				'description'     => __( 'What a visitor sent by email, by a form, or from a chat that became a request.', 'evo-support' ),
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	public static function render_block(): string {
		if ( ! Evo_Support_Settings::get( 'requestsPage' ) ) {
			return '';
		}

		self::enqueue( 'page' );

		return self::render();
	}

	public static function editor_assets(): void {
		$script = Evo_Support_Admin::asset( 'requests-block.js' );
		if ( is_file( EVO_SUPPORT_DIR . $script ) ) {
			wp_register_script( self::EDITOR, EVO_SUPPORT_URL . $script, array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-i18n' ), Evo_Support_Admin::asset_version( EVO_SUPPORT_DIR . $script ), true );
			wp_enqueue_script( self::EDITOR );
		}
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
			'/chat/requests',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'list_route' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/chat/requests/link',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'link_route' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			$ns,
			'/chat/requests/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'read_route' ),
				'permission_callback' => array( __CLASS__, 'is_theirs' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			$ns,
			'/chat/requests/(?P<id>\d+)/messages',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'messages_route' ),
					'permission_callback' => array( __CLASS__, 'is_theirs' ),
					'args'                => $id,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'write_route' ),
					'permission_callback' => array( __CLASS__, 'is_theirs' ),
					'args'                => $id + array(
						'files' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
					),
				),
			)
		);
		register_rest_route(
			$ns,
			'/chat/requests/(?P<id>\d+)/events',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'events_route' ),
				'permission_callback' => array( __CLASS__, 'is_theirs' ),
				'args'                => $id,
			)
		);
		foreach ( array( 'read' => 'seen_route', 'files' => 'files_route' ) as $action => $callback ) {
			register_rest_route(
				$ns,
				'/chat/requests/(?P<id>\d+)/' . $action,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, $callback ),
					'permission_callback' => array( __CLASS__, 'is_theirs' ),
					'args'                => $id,
				)
			);
		}
	}

	private static function hash( string $token ): string {
		return hash_hmac( 'sha256', $token, wp_salt( 'nonce' ) );
	}

	public static function make_token( string $email ): string {
		$token = bin2hex( random_bytes( 16 ) );
		$email = strtolower( $email );
		set_transient( self::LINK_KEY . self::hash( $token ), $email, self::LINK_LIFE );

		$index   = self::LINK_KEY . 'of_' . self::hash( $email );
		$links   = (array) get_transient( $index );
		$links[] = self::hash( $token );
		set_transient( $index, array_slice( array_values( array_unique( $links ) ), -20 ), self::LINK_LIFE );

		return $token;
	}

	public static function forget_links( string $email ): void {
		$index = self::LINK_KEY . 'of_' . self::hash( strtolower( $email ) );
		foreach ( (array) get_transient( $index ) as $hash ) {
			if ( is_string( $hash ) && 1 === preg_match( '/^[0-9a-f]{64}$/', $hash ) ) {
				delete_transient( self::LINK_KEY . $hash );
			}
		}
		delete_transient( $index );
	}

	public static function address_of( string $token ): string {
		if ( ! preg_match( '/^[0-9a-f]{32}$/', $token ) ) {
			return '';
		}

		return (string) get_transient( self::LINK_KEY . self::hash( $token ) );
	}

	private static function readers( WP_REST_Request $request ): array {
		self::$readers = self::$readers ?? new WeakMap();
		if ( isset( self::$readers[ $request ] ) ) {
			return self::$readers[ $request ];
		}

		$address = self::address_of( (string) $request->get_param( 'link' ) );
		$user    = get_current_user_id();
		$ids     = array();

		if ( $user > 0 ) {
			$own = Evo_Support_Visitors::of_person( $user );
			if ( $own ) {
				$ids[] = (int) $own['id'];
			}
		}

		if ( '' !== $address ) {
			$ids = array_merge( $ids, Evo_Support_Visitors::rows_of_address( $address ) );
		}

		self::$readers[ $request ] = array_values( array_unique( $ids ) );

		return self::$readers[ $request ];
	}

	private static $readers = null;

	public static function of( array $visitors ): array {
		global $wpdb;

		if ( empty( $visitors ) ) {
			return array();
		}

		$table = Evo_Support_Schema::table( 'conversations' );
		$people = array_map( 'intval', $visitors );
		$ids    = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE kind = 'ticket' AND visitor IN (" . implode( ',', array_fill( 0, count( $people ), '%d' ) ) . ') ORDER BY updated_at DESC, id DESC LIMIT %d', array_merge( array( $table ), $people, array( self::MOST ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_values( array_filter( array_map( array( 'Evo_Support_Conversations', 'find' ), array_map( 'intval', (array) $ids ) ) ) );
	}

	public static function is_theirs( WP_REST_Request $request ) {
		$row = self::theirs( $request );

		return is_wp_error( $row ) ? $row : true;
	}

	public static function theirs( WP_REST_Request $request ) {
		$row = Evo_Support_Conversations::find( (int) $request['id'] );

		if ( ! $row || ! Evo_Support_Tickets::is_ticket( $row ) || ! in_array( (int) $row['visitor'], self::readers( $request ), true ) ) {
			return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		}

		return $row;
	}

	private static function present( array $row ): array {
		return array_merge(
			Evo_Support_Conversations::present_for_visitor( $row ),
			array(
				'source'   => (string) $row['source'],
				'openedAt' => Evo_Support_Time::ms( $row['ticket_at'] ?? $row['created_at'] ),
			)
		);
	}

	public static function list_route( WP_REST_Request $request ): WP_REST_Response {
		$known = get_current_user_id() > 0 || '' !== self::address_of( (string) $request->get_param( 'link' ) );
		$guest   = $known ? 0 : Evo_Support_Visitors::guest_id();
		$account = $guest < 0 ? Evo_Support_Visitors::account( $guest ) : null;

		return self::response(
			array(
				'known'    => $known,
				'email'    => $account ? $account['email'] : '',
				'requests' => array_map( array( __CLASS__, 'present' ), self::of( self::readers( $request ) ) ),
			)
		);
	}

	public static function link_route( WP_REST_Request $request ) {
		$email = strtolower( sanitize_email( (string) $request->get_param( 'email' ) ) );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'evo_support_email', __( 'Check the email address.', 'evo-support' ), array( 'status' => 400 ) );
		}
		if ( ! Evo_Support_Settings::get( 'requestsPage' ) ) {
			return new WP_Error( 'evo_support_requests_off', __( 'This page is off on this site.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$slow = Evo_Support_Limits::hit( 'link', $email );
		if ( ! is_wp_error( $slow ) ) {
			self::queue_link( $email );
		}

		return self::response( array( 'sent' => true ) );
	}

	private static function queue_link( string $email ): void {
		wp_schedule_single_event( time(), self::LINK_JOB, array( $email ) );
		self::$links[] = $email;

		if ( defined( 'EVO_SUPPORT_TESTING' ) ) {
			if ( ! self::$held ) {
				self::send_links();
			}
			return;
		}
		if ( 1 === count( self::$links ) ) {
			add_action( 'shutdown', array( __CLASS__, 'send_links' ) );
		}
	}

	public static function send_links(): void {
		$links       = array_unique( self::$links );
		self::$links = array();

		if ( doing_action( 'shutdown' ) ) {
			if ( function_exists( 'fastcgi_finish_request' ) ) {
				fastcgi_finish_request();
			} elseif ( function_exists( 'litespeed_finish_request' ) ) {
				litespeed_finish_request();
			} else {
				return;
			}
		}

		foreach ( $links as $email ) {
			if ( (int) wp_clear_scheduled_hook( self::LINK_JOB, array( $email ) ) > 0 ) {
				self::send_link( $email );
			}
		}
	}

	public static function send_link( $email ): void {
		$email = strtolower( sanitize_email( (string) $email ) );
		if ( ! is_email( $email ) || ! Evo_Support_Settings::get( 'requestsPage' ) ) {
			return;
		}
		if ( ! empty( self::of( self::rows_of( $email ) ) ) ) {
			Evo_Support_Ticket_Mail::requests_link( $email, add_query_arg( self::LINK_ARG, self::make_token( $email ), self::url() ) );
		}
	}

	public static function hold_links( bool $hold ): void {
		self::$held = $hold;
		if ( ! $hold ) {
			self::$links = array();
		}
	}

	private static function rows_of( string $email ): array {
		return Evo_Support_Visitors::rows_of_address( $email );
	}

	public static function read_route( WP_REST_Request $request ) {
		$row = self::theirs( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		return self::response(
			array(
				'conversation' => self::present( $row ),
				'page'         => Evo_Support_Messages::page( (int) $row['id'] ),
				'read'         => Evo_Support_Messages::read_by_team( (int) $row['id'] ),
				'cursor'       => Evo_Support_Events::last(),
			)
		);
	}

	public static function events_route( WP_REST_Request $request ) {
		$row = self::theirs( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$after  = max( 0, (int) $request->get_param( 'after' ) );
		$events = Evo_Support_Events::since( array( Evo_Support_Events::room( (int) $row['id'] ) ), $after );

		return self::response(
			array(
				'events'       => $events,
				'cursor'       => empty( $events ) ? max( $after, Evo_Support_Events::last() ) : end( $events )['id'],
				'conversation' => self::present( $row ),
			)
		);
	}

	public static function held( array $row ): bool {
		return (bool) Evo_Support_Blocks::holding( Evo_Support_Visitors::find( (int) $row['visitor'] ) );
	}

	public static function seen_route( WP_REST_Request $request ) {
		$row = self::theirs( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$message = Evo_Support_Messages::find( (int) $request->get_param( 'message' ) );
		if ( $message && (int) $message['conversation'] === (int) $row['id'] && ! self::held( $row ) ) {
			Evo_Support_Messages::read( (int) $row['id'], 'visitor', (int) $message['id'] );
		}

		return self::response( array( 'ok' => true ) );
	}

	public static function files_route( WP_REST_Request $request ) {
		$row = self::theirs( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$slow = Evo_Support_Limits::uploads();
		if ( is_wp_error( $slow ) ) {
			return $slow;
		}

		$files = $request->get_file_params();
		if ( empty( $files['file'] ) || self::held( $row ) ) {
			return new WP_Error( 'evo_support_upload', __( 'The file did not arrive. Try again.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$room = Evo_Support_Files::unsent_room( (array) $files['file'] );
		if ( is_wp_error( $room ) ) {
			return $room;
		}

		$file = Evo_Support_Files::store( (array) $files['file'], (int) $row['id'], 'v' . (int) $row['visitor'] );
		if ( is_wp_error( $file ) ) {
			return $file;
		}
		Evo_Support_Files::picked_now( (int) $file['id'] );

		return self::response( array( 'file' => Evo_Support_Files::held( $file ) ) );
	}

	public static function messages_route( WP_REST_Request $request ) {
		$row = self::theirs( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		return self::response(
			Evo_Support_Messages::page(
				(int) $row['id'],
				array(
					'before' => (int) $request->get_param( 'before' ),
					'after'  => (int) $request->get_param( 'after' ),
				)
			) + array( 'conversation' => self::present( $row ) )
		);
	}

	public static function write_route( WP_REST_Request $request ) {
		$row = self::theirs( $request );
		if ( is_wp_error( $row ) ) {
			return $row;
		}

		$slow = Evo_Support_Limits::writes( (int) $row['id'] );
		if ( is_wp_error( $slow ) ) {
			return $slow;
		}

		$files = Evo_Support_Files::picked( $request->get_param( 'files' ), 'v' . (int) $row['visitor'], (int) $row['id'], (string) $request->get_param( 'client_id' ) );
		if ( is_wp_error( $files ) ) {
			return $files;
		}

		$visitor = Evo_Support_Visitors::find( (int) $row['visitor'] );
		$result  = Evo_Support_Chat::visitor_writes(
			(array) $visitor,
			(int) $row['id'],
			array(
				'text'      => (string) $request->get_param( 'text' ),
				'client_id' => (string) $request->get_param( 'client_id' ),
				'meta'      => empty( $files ) ? array() : array( 'files' => $files ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		Evo_Support_Files::claim( $files, $result );

		return self::response(
			array(
				'conversation' => self::present( $result['conversation'] ),
				'message'      => Evo_Support_Messages::present( $result['message'], false ),
			)
		);
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Requests', 'init' ) );
