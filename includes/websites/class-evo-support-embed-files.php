<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Embed_Files {

	const HOOK = 'evo_support_embed_files';

	const OPTION = 'evo_support_embed_files';

	const EVERY = 300;

	const PREFIX = 'evo-support';

	const MARK = '# Evo Support: the code of the websites';

	private static $dirty = false;

	private static $stopped = false;

	const PROBE = 'probe';

	public static function init(): void {
		self::serve();

		add_action( self::HOOK, array( __CLASS__, 'build' ) );
		add_action( 'init', array( __CLASS__, 'due' ), 20 );
		add_filter( 'mod_rewrite_rules', array( __CLASS__, 'rules' ) );

		add_action( 'updated_option', array( __CLASS__, 'option_changed' ) );
		add_action( 'added_option', array( __CLASS__, 'option_changed' ) );
		add_action( 'deleted_option', array( __CLASS__, 'option_changed' ) );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'rest_changed' ), 10, 3 );
		add_action( 'shutdown', array( __CLASS__, 'shutdown' ) );

		add_action( 'evo_support_uninstall', array( __CLASS__, 'remove' ) );
	}

	public static function folder( string $prefix = self::PREFIX ): ?array {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return null;
		}

		return array(
			'dir' => trailingslashit( $uploads['basedir'] ) . $prefix . '/embed',
			'url' => trailingslashit( set_url_scheme( $uploads['baseurl'] ) ) . $prefix . '/embed',
		);
	}

	public static function before(): array {
		$prefixes = (array) apply_filters( 'evo_support_embed_before', array() );

		return array_values(
			array_filter(
				array_map( 'strval', $prefixes ),
				static function ( $prefix ) {
					return self::PREFIX !== $prefix && 1 === preg_match( '/^[a-z0-9][a-z0-9-]{0,63}$/', $prefix );
				}
			)
		);
	}

	public static function name( string $id, bool $forms = false ): string {
		return $id . ( $forms ? '.forms.js' : '.js' );
	}

	public static function url( string $id, bool $forms = false ): string {
		if ( self::works() ) {
			return home_url( '/' . self::PREFIX . '/' . $id . ( $forms ? '/forms.js' : '.js' ) );
		}

		$folder = self::folder();
		if ( $folder && is_file( $folder['dir'] . '/' . self::name( $id, $forms ) ) ) {
			return $folder['url'] . '/' . self::name( $id, $forms );
		}

		return rest_url( Evo_Support_Rest::NS . '/embed/' . $id . ( $forms ? '/forms.js' : '.js' ) );
	}

	public static function works(): bool {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return false;
		}

		$last = get_option( self::OPTION, array() );
		$last = is_array( $last ) ? $last : array();
		if ( isset( $last['works'] ) && EVO_SUPPORT_VERSION === (string) ( $last['version'] ?? '' ) ) {
			return (bool) $last['works'];
		}

		$folder = self::folder();
		if ( ! $folder || ! wp_mkdir_p( $folder['dir'] ) ) {
			return false;
		}
		self::guard( $folder['dir'] );

		$address  = home_url( '/' . self::PREFIX . '/' . self::PROBE . '.js' );
		$response = wp_remote_get(
			$address,
			array(
				'timeout'   => 5,
				'sslverify' => (bool) apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			)
		);
		$response = apply_filters( 'evo_support_embed_probe', $response, $address );
		$works    = ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) && self::probe_code() === (string) wp_remote_retrieve_body( $response );

		$last['works']   = $works;
		$last['version'] = EVO_SUPPORT_VERSION;
		$last['at']      = (int) ( $last['at'] ?? 0 );
		update_option( self::OPTION, $last, false );

		return $works;
	}

	public static function probe_code(): string {
		return '/* Evo Support: the address of the code answers. */';
	}

	public static function build(): void {
		self::$dirty = false;
		if ( self::$stopped ) {
			return;
		}

		$folder = self::folder();
		if ( ! $folder || ! wp_mkdir_p( $folder['dir'] ) ) {
			return;
		}

		self::guard( $folder['dir'] );

		$dirs = array( $folder['dir'] );
		foreach ( self::before() as $prefix ) {
			$old = self::folder( $prefix );
			if ( $old && is_dir( $old['dir'] ) ) {
				$dirs[] = $old['dir'];
			}
		}

		$keep = array( self::name( self::PROBE ) );
		foreach ( Evo_Support_Websites::all() as $website ) {
			$id = (string) $website['id'];
			if ( Evo_Support_Websites::THIS_SITE === $id ) {
				continue;
			}
			$bodies = self::as_nobody(
				static function () use ( $website ) {
					return array(
						'chat'  => Evo_Support_Embed::body( $website, true ),
						'forms' => Evo_Support_Form_Embed::body( $website ),
					);
				}
			);
			foreach ( $dirs as $dir ) {
				self::write( $dir . '/' . self::name( $id ), $bodies['chat'] );
				self::write( $dir . '/' . self::name( $id, true ), $bodies['forms'] );
			}
			$keep[] = self::name( $id );
			$keep[] = self::name( $id, true );
		}

		foreach ( $dirs as $dir ) {
			foreach ( (array) glob( $dir . '/*.js' ) as $file ) {
				if ( ! in_array( basename( (string) $file ), $keep, true ) ) {
					wp_delete_file( (string) $file );
				}
			}
		}

		$last = get_option( self::OPTION, array() );
		$last = is_array( $last ) && EVO_SUPPORT_VERSION === (string) ( $last['version'] ?? '' ) ? $last : array();
		update_option( self::OPTION, array_merge( $last, array( 'at' => time(), 'version' => EVO_SUPPORT_VERSION ) ), false );

		self::ensure_rules();
	}

	public static function as_nobody( callable $build ) {
		$user    = get_current_user_id();
		$cookies = $_COOKIE;
		$_COOKIE = array();
		wp_set_current_user( 0 );
		$switched = switch_to_locale( get_locale() );
		$https = 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME );
		$was   = isset( $_SERVER['HTTPS'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTPS'] ) ) : null;
		if ( $https ) {
			$_SERVER['HTTPS'] = 'on';
		}

		try {
			$built = $build();

			return $https ? self::secure( $built ) : $built;
		} finally {
			if ( null === $was ) {
				unset( $_SERVER['HTTPS'] );
			} else {
				$_SERVER['HTTPS'] = $was;
			}
			if ( $switched ) {
				restore_previous_locale();
			}
			wp_set_current_user( $user );
			$_COOKIE = $cookies;
		}
	}

	private static function secure( $built ) {
		if ( is_array( $built ) ) {
			return array_map( array( __CLASS__, 'secure' ), $built );
		}
		if ( ! is_string( $built ) ) {
			return $built;
		}

		$hosts = array_unique( array_filter( array( wp_parse_url( home_url(), PHP_URL_HOST ), wp_parse_url( site_url(), PHP_URL_HOST ), wp_parse_url( content_url(), PHP_URL_HOST ) ) ) );
		foreach ( $hosts as $host ) {
			$built = str_replace( array( 'http://' . $host . '/', 'http:\/\/' . $host . '\/' ), array( 'https://' . $host . '/', 'https:\/\/' . $host . '\/' ), $built );
		}

		return $built;
	}

	public static function write( string $path, string $code ): bool {
		if ( is_file( $path ) && md5_file( $path ) === md5( $code ) ) {
			return false;
		}

		$temp = $path . '.' . wp_generate_password( 8, false ) . '.tmp';
		if ( false === file_put_contents( $temp, $code ) ) {
			return false;
		}
		if ( ! Evo_Support_Files::filesystem()->move( $temp, $path, true ) ) {
			wp_delete_file( $temp );
			return false;
		}

		return true;
	}

	private static function guard( string $dir ): void {
		$keep = (string) self::EVERY;
		self::write(
			$dir . '/.htaccess',
			implode(
				"\n",
				array(
					'# Evo Support: the code of the websites, kept ' . $keep . ' seconds by browsers.',
					'<IfModule mod_mime.c>',
					'AddType application/javascript .js',
					'AddCharset utf-8 .js',
					'</IfModule>',
					'<IfModule mod_headers.c>',
					'Header set Cache-Control "public, max-age=' . $keep . '"',
					'Header set X-Content-Type-Options "nosniff"',
					'Header unset Expires',
					'</IfModule>',
					'<IfModule mod_expires.c>',
					'ExpiresActive Off',
					'</IfModule>',
					'',
				)
			)
		);
		self::write( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
		self::write( $dir . '/' . self::name( self::PROBE ), self::probe_code() );
	}

	public static function remove(): void {
		foreach ( array_merge( array( self::PREFIX ), self::before() ) as $prefix ) {
			$folder = self::folder( $prefix );
			if ( ! $folder || ! is_dir( $folder['dir'] ) ) {
				continue;
			}
			if ( self::PREFIX !== $prefix ) {
				array_map( 'wp_delete_file', (array) glob( $folder['dir'] . '/*.js' ) );
				continue;
			}
			foreach ( array_merge( (array) glob( $folder['dir'] . '/*' ), (array) glob( $folder['dir'] . '/.htaccess' ) ) as $file ) {
				wp_delete_file( (string) $file );
			}
			Evo_Support_Files::filesystem()->rmdir( $folder['dir'] );
		}
		delete_option( self::OPTION );
	}

	public static function stop(): void {
		self::$stopped = true;
		self::$dirty   = false;
		self::remove();
		remove_filter( 'mod_rewrite_rules', array( __CLASS__, 'rules' ) );
		self::save_rules();
	}

	public static function start(): void {
		self::$stopped = false;
		self::$dirty   = array() !== Evo_Support_Websites::all();
	}

	public static function due(): void {
		if ( ( ! Evo_Support_Websites::allowed() || array() === Evo_Support_Websites::all() ) && ! self::built_any() ) {
			return;
		}

		$last = get_option( self::OPTION, array() );
		$last = is_array( $last ) ? $last : array();

		if ( EVO_SUPPORT_VERSION !== (string) ( $last['version'] ?? '' ) ) {
			self::$dirty = true;
			return;
		}

		if ( time() - (int) ( $last['at'] ?? 0 ) >= self::EVERY && ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time(), self::HOOK );
		}
	}

	private static function built_any(): bool {
		$folder = self::folder();

		return $folder && array() !== array_diff( array_map( 'basename', (array) glob( $folder['dir'] . '/*.js' ) ), array( self::name( self::PROBE ) ) );
	}

	private static function by_admin(): bool {
		return is_user_logged_in() && current_user_can( 'manage_options' );
	}

	public static function option_changed( $option ): void {
		$option = (string) $option;
		if ( self::OPTION === $option || self::$dirty ) {
			return;
		}
		$sources = array( Evo_Support_Websites::OPTION, Evo_Support_Offers::OPTION, Evo_Support_Departments::OPTION, Evo_Support_Settings::OPTION, Evo_Support_Identities::OPTION );
		if ( in_array( $option, $sources, true ) || ( ( 0 === strpos( $option, 'evo_support' ) || 0 === strpos( $option, 'wordplus' ) ) && self::by_admin() ) ) {
			self::$dirty = true;
		}
	}

	public static function rest_changed( $result, $server, $request ) {
		if ( $request instanceof WP_REST_Request && 'GET' !== $request->get_method() && 1 === preg_match( '#^/' . preg_quote( Evo_Support_Rest::NS, '#' ) . '/(settings|team|knowledge|forms|agents|assistant)(/|$)#', (string) $request->get_route() ) && self::by_admin() ) {
			self::$dirty = true;
		}

		return $result;
	}

	public static function shutdown(): void {
		if ( self::$dirty && ! self::$stopped ) {
			self::build();
		}
	}

	public static function rules( $rules ): string {
		$rules = (string) $rules;
		$path  = self::relative_folder();
		if ( null === $path || false !== strpos( $rules, self::MARK ) ) {
			return $rules;
		}

		$ours = self::MARK . "\n"
			. 'RewriteRule ^' . self::PREFIX . '/([a-z0-9][a-z0-9-]{0,63})\.js$ ' . $path . '/$1.js [L]' . "\n"
			. 'RewriteRule ^' . self::PREFIX . '/([a-z0-9][a-z0-9-]{0,63})/forms\.js$ ' . $path . '/$1.forms.js [L]' . "\n";

		$at = strpos( $rules, 'RewriteRule ^index\.php$ - [L]' );
		if ( false === $at ) {
			return $rules;
		}

		return substr( $rules, 0, $at ) . $ours . substr( $rules, $at );
	}

	public static function relative_folder(): ?string {
		$folder = self::folder();
		if ( ! $folder || is_multisite() ) {
			return null;
		}

		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = (string) wp_parse_url( $folder['url'], PHP_URL_PATH );
		$home = '' === $home ? '/' : trailingslashit( $home );

		if ( 0 !== strpos( $path, $home ) || wp_parse_url( home_url(), PHP_URL_HOST ) !== wp_parse_url( $folder['url'], PHP_URL_HOST ) ) {
			return null;
		}

		return substr( $path, strlen( $home ) );
	}

	private static function ensure_rules(): void {
		if ( null === self::relative_folder() ) {
			return;
		}

		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$file = get_home_path() . '.htaccess';
		if ( ! is_file( $file ) || false !== strpos( (string) file_get_contents( $file ), self::MARK ) ) {
			return;
		}

		self::save_rules();
	}

	private static function save_rules(): void {
		if ( '' === (string) get_option( 'permalink_structure' ) || is_multisite() ) {
			return;
		}
		if ( ! function_exists( 'save_mod_rewrite_rules' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		save_mod_rewrite_rules();
	}

	public static function serve(): void {
		$found = self::asked( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '' );
		if ( null === $found ) {
			return;
		}

		add_action(
			'wp_loaded',
			static function () use ( $found ) {
				self::send( $found['id'], $found['forms'] );
			},
			0
		);
	}

	public static function asked( string $uri ): ?array {
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home = '' === $home ? '/' : trailingslashit( $home );

		foreach ( array_merge( array( self::PREFIX ), self::before() ) as $prefix ) {
			if ( 0 === strpos( $path, $home . $prefix . '/' ) && 1 === preg_match( '#^([a-z0-9][a-z0-9-]{0,63})(\.js|/forms\.js)$#', substr( $path, strlen( $home . $prefix . '/' ) ), $match ) ) {
				return array(
					'id'    => $match[1],
					'forms' => '/forms.js' === $match[2],
				);
			}
		}

		return null;
	}

	public static function send( string $id, bool $forms ): void {
		$url = self::file_url( $id, $forms );

		if ( ! headers_sent() ) {
			header( 'Cache-Control: public, max-age=' . ( '' === $url ? 60 : self::EVERY ) );
			header_remove( 'Expires' );
			header_remove( 'Pragma' );
			header_remove( 'Set-Cookie' );
		}
		if ( '' === $url ) {
			status_header( 404 );
			exit;
		}

		self::redirect( $url );
		exit;
	}

	public static function redirect( string $url ): void {
		$host  = (string) wp_parse_url( $url, PHP_URL_HOST );
		$allow = static function ( $hosts ) use ( $host ) {
			return '' === $host ? (array) $hosts : array_merge( (array) $hosts, array( $host ) );
		};
		add_filter( 'allowed_redirect_hosts', $allow );
		wp_safe_redirect( $url, 302 );
		remove_filter( 'allowed_redirect_hosts', $allow );
	}

	public static function file_url( string $id, bool $forms = false ): string {
		$folder = self::folder();
		if ( ! $folder || Evo_Support_Websites::THIS_SITE === $id || ! Evo_Support_Websites::get( $id ) ) {
			return '';
		}

		$file = $folder['dir'] . '/' . self::name( $id, $forms );
		if ( ! is_file( $file ) ) {
			self::build();
		}

		return is_file( $file ) ? $folder['url'] . '/' . self::name( $id, $forms ) : '';
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_Embed_Files', 'init' ) );
