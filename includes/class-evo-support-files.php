<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Files {

	const FOLDER = 'wordplus-support';

	const STORAGE = EVO_SUPPORT_PRODUCT;

	const MAX_MB = 64;

	const MOST = 10;

	const PICKED_FOR = DAY_IN_SECONDS;

	const UNSENT_QUOTA = array(
		'visitor' => 256 * 1048576,
		'ip'      => 1024 * 1048576,
	);

	const UNSENT_KEY = 'evo_support_unsent_';

	const ENTRY = 'e';

	const HELD_FOR = 31 * DAY_IN_SECONDS;

	const CLEAN_FOR = 20;

	const KINDS = array(
		'pictures'  => array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'gif'  => 'image/gif',
			'webp' => 'image/webp',
			'heic' => 'image/heic',
			'heif' => 'image/heif',
		),
		'documents' => array(
			'pdf'  => 'application/pdf',
			'doc'  => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'odt'  => 'application/vnd.oasis.opendocument.text',
			'rtf'  => 'application/rtf',
			'txt'  => 'text/plain',
			'xls'  => 'application/vnd.ms-excel',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'ods'  => 'application/vnd.oasis.opendocument.spreadsheet',
			'csv'  => 'text/csv',
			'ppt'  => 'application/vnd.ms-powerpoint',
			'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'odp'  => 'application/vnd.oasis.opendocument.presentation',
		),
		'other'     => array(
			'zip'     => 'application/zip',
			'7z'      => 'application/x-7z-compressed',
			'tar'     => 'application/x-tar',
			'mp3'     => 'audio/mpeg',
			'm4a'     => 'audio/mpeg',
			'aac'     => 'audio/aac',
			'wav'     => 'audio/wav',
			'ogg'     => 'audio/ogg',
			'oga'     => 'audio/ogg',
			'flac'    => 'audio/flac',
			'mp4'     => 'video/mp4',
			'm4v'     => 'video/mp4',
			'mov'     => 'video/quicktime',
			'webm'    => 'video/webm',
			'ogv'     => 'video/ogg',
			'avi'     => 'video/avi',
			'wmv'     => 'video/x-ms-wmv',
			'mkv'     => 'video/x-matroska',
			'3gp'     => 'video/3gpp',
			'pages'   => 'application/vnd.apple.pages',
			'numbers' => 'application/vnd.apple.numbers',
			'key'     => 'application/vnd.apple.keynote',
			'odg'     => 'application/vnd.oasis.opendocument.graphics',
			'ics'     => 'text/calendar',
		),
	);

	const NEVER = array( 'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'cgi', 'pl', 'py', 'sh', 'exe', 'js', 'mjs', 'html', 'htm', 'shtml', 'xhtml', 'xht', 'xhtm', 'xsl', 'xslt', 'rdf', 'mhtml', 'mht', 'vtt', 'swf', 'svg', 'svgz', 'xml', 'htaccess', 'jsp', 'asp', 'aspx', 'hta', 'jar', 'bat', 'cmd', 'com', 'msi', 'vbs', 'ps1', 'scr', 'dll' );

	const HTACCESS = "# Evo Support: the files of chats. Nothing here is listed or run, and what is no picture downloads.\n"
		. "Options -Indexes\n"
		. "<FilesMatch \"(?i)\\.(php[0-9]?|pht|phps|phtml|phar|cgi|pl|py|sh|s?html?|xht(ml?)?|svgz?|xml|xslt?|rdf|mht(ml)?|swf|m?js|vtt|jsp|aspx?|hta|htaccess)$\">\n"
		. "Require all denied\n"
		. "</FilesMatch>\n"
		. "<IfModule mod_headers.c>\n"
		. "Header set X-Content-Type-Options \"nosniff\"\n"
		. "<FilesMatch \"(?i)\\.(?!(jpe?g|png|gif|webp|heic|heif)$)[^.]+$\">\n"
		. "Header set Content-Disposition \"attachment\"\n"
		. "Header set Content-Security-Policy \"default-src 'none'; sandbox\"\n"
		. "</FilesMatch>\n"
		. "</IfModule>\n";

	public static function init(): void {
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_action( 'evo_support_daily', array( __CLASS__, 'clean' ) );
	}

	public static function routes( string $ns ): void {
		register_rest_route(
			$ns,
			'/chat/files',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'visitor_upload' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_visitor' ),
			)
		);
		register_rest_route(
			$ns,
			'/inbox/(?P<id>\d+)/files',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'team_upload' ),
				'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
			)
		);
		register_rest_route(
			$ns,
			'/files/(?P<id>\d+)/(?P<key>[A-Za-z0-9]{24})',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'download' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function extensions( bool $team ): array {
		$kinds = $team ? array_keys( self::KINDS ) : (array) Evo_Support_Settings::get( 'kinds' );
		$out   = array();

		foreach ( self::KINDS as $kind => $extensions ) {
			if ( in_array( $kind, $kinds, true ) ) {
				$out += $extensions;
			}
		}

		return array_diff_key( $out, array_flip( self::NEVER ) );
	}

	public static function allowed( string $name, int $size, bool $team = false ) {
		$extension = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );

		if ( '' === $extension || in_array( $extension, self::NEVER, true ) || ( $team && ! isset( self::extensions( true )[ $extension ] ) ) ) {
			/* translators: %s: the file's name */
			return new WP_Error( 'evo_support_file_kind', sprintf( __( '%s cannot be sent.', 'evo-support' ), $name ), array( 'status' => 415 ) );
		}

		$max = $team ? self::MAX_MB : max( 1, min( self::MAX_MB, (int) Evo_Support_Settings::get( 'maxSize' ) ) );
		if ( $size > $max * MB_IN_BYTES ) {
			/* translators: 1: the file's name, 2: its size, 3: the largest a file may be, in MB */
			return new WP_Error( 'evo_support_file_size', sprintf( __( '%1$s is %2$s. Files up to %3$d MB can be sent.', 'evo-support' ), $name, size_format( $size, 0 ), $max ), array( 'status' => 413 ) );
		}

		if ( ! $team ) {
			if ( ! Evo_Support_Settings::get( 'filesOn' ) || ! self::website_takes_files() ) {
				return new WP_Error( 'evo_support_files_off', __( 'Files cannot be sent in this chat.', 'evo-support' ), array( 'status' => 403 ) );
			}

			if ( ! isset( self::extensions( false )[ $extension ] ) ) {
				return new WP_Error( 'evo_support_file_kind', self::kinds_sentence( $name, (array) Evo_Support_Settings::get( 'kinds' ) ), array( 'status' => 415 ) );
			}
		}

		return true;
	}

	private static function website_takes_files(): bool {
		$here = Evo_Support_Websites::here();
		if ( Evo_Support_Websites::THIS_SITE === $here ) {
			return true;
		}
		$website = Evo_Support_Websites::get( $here );

		return null !== $website && ! empty( $website['files'] );
	}

	private static function kinds_sentence( string $name, array $kinds ): string {
		$pictures  = in_array( 'pictures', $kinds, true );
		$documents = in_array( 'documents', $kinds, true );

		if ( $pictures && $documents ) {
			/* translators: %s: the file's name */
			return sprintf( __( '%s cannot be sent. Only pictures and documents can be sent here.', 'evo-support' ), $name );
		}
		if ( $pictures ) {
			/* translators: %s: the file's name */
			return sprintf( __( '%s cannot be sent. Only pictures can be sent here.', 'evo-support' ), $name );
		}
		if ( $documents ) {
			/* translators: %s: the file's name */
			return sprintf( __( '%s cannot be sent. Only documents can be sent here.', 'evo-support' ), $name );
		}

		/* translators: %s: the file's name */
		return sprintf( __( '%s cannot be sent.', 'evo-support' ), $name );
	}

	public static function keep_file( string $path, string $name, int $conversation, string $who ) {
		return self::store(
			array(
				'name'     => $name,
				'tmp_name' => $path,
				'size'     => (int) filesize( $path ),
				'error'    => 0,
				'local'    => true,
			),
			$conversation,
			$who
		);
	}

	public static function store( array $upload, int $conversation, string $who ) {
		global $wpdb;

		$local = ! empty( $upload['local'] );
		$tmp   = (string) ( $upload['tmp_name'] ?? '' );
		if ( ! empty( $upload['error'] ) || '' === $tmp || ! is_file( $tmp ) || ( ! $local && ! is_uploaded_file( $tmp ) ) ) {
			return new WP_Error( 'evo_support_upload', __( 'The file did not arrive. Try again.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$team    = 0 === strpos( $who, 'u' );
		$name    = self::clean_name( (string) $upload['name'] );
		$size    = (int) filesize( $tmp );
		$allowed = self::allowed( $name, $size, $team );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$checked = self::check( $tmp, $name, $team );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		$name  = $checked['name'];
		$mime  = $checked['mime'];
		$shown = self::shown_name( (string) $upload['name'], $name );

		$relative = self::FOLDER . '/' . gmdate( 'Y/m' ) . '/' . wp_generate_password( 24, false, false );
		$extension = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
		$disk      = Evo_Support_Stored::active() ? 'file' . ( '' !== $extension ? '.' . $extension : '' ) : $name;
		$path      = self::move( $tmp, $disk, $mime, $size, $team, $local, $relative );
		if ( is_wp_error( $path ) ) {
			return $path;
		}
		$stored = wp_basename( $path );
		self::protect( trailingslashit( wp_upload_dir( null, false )['basedir'] ) . self::FOLDER );

		$width  = 0;
		$height = 0;
		$thumb  = '';
		if ( 0 === strpos( $mime, 'image/' ) ) {
			$info = @getimagesize( $path );
			if ( $info ) {
				$width  = (int) $info[0];
				$height = (int) $info[1];
			}
			$thumb = self::thumbnail( $path, $relative . '/' . $stored );
		}

		$plain   = (int) filesize( $path );
		$wrapped = Evo_Support_Stored::store_files( self::context( $relative . '/' . $stored ), array( $path, '' !== $thumb ? self::local_path( $thumb ) : '' ) );

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			Evo_Support_Schema::table( 'files' ),
			array_filter( array( 'file_key' => $wrapped ), 'strlen' ) + array(
				'conversation' => $conversation,
				'name'         => Evo_Support_Stored::store( $shown, self::context( $relative . '/' . $stored ), Evo_Support_Stored::ROOMS['name'] ),
				'mime'         => $mime,
				'size'         => $plain,
				'path'         => $relative . '/' . $stored,
				'thumb'        => $thumb,
				'width'        => $width,
				'height'       => $height,
				'who'          => $who,
				'created_at'   => Evo_Support_Time::now(),
			)
		);

		$row = self::find( (int) $wpdb->insert_id );
		if ( ! $row ) {
			return new WP_Error( 'evo_support_upload', __( 'The file could not be kept. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		self::to_storage( $row );

		return $row;
	}

	public static function check( string $path, string $name, bool $team ) {
		$extensions = self::extensions( $team );
		$check      = wp_check_filetype_and_ext( $path, $name, $extensions );
		/* translators: %s: the file's name */
		$refused = new WP_Error( 'evo_support_file_kind', sprintf( __( '%s cannot be sent.', 'evo-support' ), $name ), array( 'status' => 415 ) );

		if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
			return $refused;
		}

		if ( ! empty( $check['proper_filename'] ) ) {
			$name = self::clean_name( (string) $check['proper_filename'] );
		}
		$extension = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( ! isset( $extensions[ $extension ] ) ) {
			return $refused;
		}

		$mime = (string) $check['type'];
		if ( ( isset( self::KINDS['pictures'][ $extension ] ) || 0 === strpos( $mime, 'image/' ) ) && ! self::opens_as_picture( $path, $mime ) ) {
			/* translators: %s: the file's name */
			return new WP_Error( 'evo_support_file_kind', sprintf( __( '%s is not a picture.', 'evo-support' ), $name ), array( 'status' => 415 ) );
		}

		return array(
			'name' => $name,
			'mime' => $mime,
		);
	}

	private static function opens_as_picture( string $path, string $mime ): bool {
		$heif = array( 'image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence' );
		$info = @getimagesize( $path );

		if ( is_array( $info ) && ! empty( $info[0] ) && ! empty( $info[1] ) ) {
			$read = (string) ( $info['mime'] ?? '' );
			return $read === $mime || ( in_array( $read, $heif, true ) && in_array( $mime, $heif, true ) );
		}

		if ( ! in_array( $mime, $heif, true ) ) {
			return false;
		}

		$head = (string) file_get_contents( $path, false, null, 0, 12 );

		return 12 === strlen( $head ) && 'ftyp' === substr( $head, 4, 4 ) && in_array( substr( $head, 8, 4 ), array( 'heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'hevm', 'hevs', 'mif1', 'msf1' ), true );
	}

	private static function move( string $tmp, string $name, string $mime, int $size, bool $team, bool $local, string $relative ) {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$folder = static function ( $dirs ) use ( $relative ) {
			$dirs['subdir'] = '/' . $relative;
			$dirs['path']   = $dirs['basedir'] . '/' . $relative;
			$dirs['url']    = $dirs['baseurl'] . '/' . $relative;

			return $dirs;
		};
		$file   = array(
			'name'     => $name,
			'type'     => $mime,
			'tmp_name' => $tmp,
			'error'    => 0,
			'size'     => $size,
		);
		$rules  = array(
			'test_form'                => false,
			'mimes'                    => self::extensions( $team ),
			'unique_filename_callback' => static function ( $dir, $base, $extension ) {
				return self::with_extension( (string) $base, (string) $extension );
			},
		);

		add_filter( 'upload_dir', $folder );
		try {
			$moved = $local ? wp_handle_sideload( $file, $rules ) : wp_handle_upload( $file, $rules );
		} finally {
			remove_filter( 'upload_dir', $folder );
		}

		if ( ! is_array( $moved ) || ! empty( $moved['error'] ) || empty( $moved['file'] ) ) {
			return new WP_Error( 'evo_support_upload', __( 'The file could not be kept. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		return (string) $moved['file'];
	}

	public static function with_extension( string $name, string $extension ): string {
		return '' === $extension || strtolower( substr( $name, -strlen( $extension ) ) ) === strtolower( $extension ) ? $name : $name . $extension;
	}

	private static function thumbnail( string $path, string $relative ): string {
		$editor = wp_get_image_editor( $path );
		if ( is_wp_error( $editor ) ) {
			return '';
		}

		$size = $editor->get_size();
		if ( ! $size || ( $size['width'] <= 640 && $size['height'] <= 640 ) ) {
			return '';
		}

		$editor->resize( 640, 640, false );
		$saved = $editor->save( preg_replace( '/(\.[^.]+)$/', '-chat$1', $path ) );

		return is_wp_error( $saved ) ? '' : dirname( $relative ) . '/' . wp_basename( (string) $saved['path'] );
	}

	private static function to_storage( array $row ): void {
		if ( 'storage' !== Evo_Support_Settings::get( 'storage' ) || ! function_exists( 'wordplus_storage' ) || '' !== (string) ( $row['file_key'] ?? '' ) ) {
			return;
		}

		$storage = wordplus_storage();
		if ( ! $storage ) {
			return;
		}

		$location = self::location( $storage );
		if ( null === $location ) {
			return;
		}

		foreach ( array( '' => $row['path'], 'thumb' => $row['thumb'] ) as $variant => $path ) {
			if ( '' === $path ) {
				continue;
			}
			$object = $storage->add(
				self::STORAGE,
				(int) $row['id'],
				array(
					'variant' => (string) $variant,
					'path'    => $path,
					'name'    => $row['name'],
					'type'    => 0 === strpos( $row['mime'], 'image/' ) ? $row['mime'] : 'application/octet-stream',
					'size'    => (int) $row['size'],
				)
			);
			if ( ! is_wp_error( $object ) && $object ) {
				$storage->send( $object, $location['id'] );
			}
		}
	}

	private static function location( $storage ): ?array {
		$settings = $storage->get_settings();

		foreach ( array_keys( (array) ( $settings['current'] ?? array() ) ) as $type ) {
			$location = $storage->route( (string) $type );
			if ( $location ) {
				return $location;
			}
		}

		return null;
	}

	public static function find( int $id ): ?array {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'files' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( ! $row ) {
			return null;
		}

		foreach ( array( 'id', 'conversation', 'message', 'size', 'width', 'height' ) as $key ) {
			$row[ $key ] = (int) $row[ $key ];
		}

		$row['name'] = (string) Evo_Support_Stored::read( $row['name'], self::context( (string) $row['path'] ), 'file' );

		return $row;
	}

	public static function context( string $path ): string {
		return Evo_Support_Stored::context( 'file:' . $path );
	}

	public static function present_many( array $ids ): array {
		$out = array();

		foreach ( $ids as $id ) {
			$row = is_array( $id ) ? null : self::find( (int) $id );
			if ( $row ) {
				$out[] = self::present( $row );
			}
		}

		return $out;
	}

	public static function present( array $row ): array {
		return array(
			'id'     => (int) $row['id'],
			'name'   => $row['name'],
			'size'   => (int) $row['size'],
			'mime'   => $row['mime'],
			'url'    => self::url( $row, '' ),
			'thumb'  => '' !== $row['thumb'] ? self::url( $row, 'thumb' ) : '',
			'width'  => (int) $row['width'],
			'height' => (int) $row['height'],
		);
	}

	private static function url( array $row, string $variant ): string {
		if ( '' !== (string) ( $row['file_key'] ?? '' ) ) {
			return add_query_arg( 'thumb' === $variant ? array( 'variant' => 'thumb' ) : array(), rest_url( Evo_Support_Rest::NS . '/files/' . (int) $row['id'] . '/' . self::key( $row ) ) );
		}

		$stored = self::storage_url( $row, $variant );
		if ( '' !== $stored ) {
			return $stored;
		}

		if ( 'thumb' !== $variant && ! self::is_picture( $row ) ) {
			return rest_url( Evo_Support_Rest::NS . '/files/' . (int) $row['id'] . '/' . self::key( $row ) );
		}

		$uploads = wp_upload_dir( null, false );

		return trailingslashit( $uploads['baseurl'] ) . ( 'thumb' === $variant ? $row['thumb'] : $row['path'] );
	}

	private static function storage_url( array $row, string $variant ): string {
		if ( ! function_exists( 'wordplus_storage' ) || ! wordplus_storage() ) {
			return '';
		}

		$storage = wordplus_storage();
		$object  = $storage->get( self::STORAGE, (int) $row['id'], $variant );
		if ( ! $object || ! $storage->in_storage( $object ) ) {
			return '';
		}

		$link = $storage->link( $object );
		if ( $link ) {
			return (string) $link['url'];
		}

		return (string) $storage->public_link( $object );
	}

	public static function for_model( int $id, array $types, int $max = 0 ): ?array {
		$row = self::find( $id );
		if ( ! $row || ! in_array( (string) $row['mime'], $types, true ) || ( $max > 0 && (int) $row['size'] > $max ) ) {
			return null;
		}

		$part = array(
			'type' => 0 === strpos( (string) $row['mime'], 'image/' ) ? 'image' : 'file',
			'mime' => (string) $row['mime'],
			'name' => (string) $row['name'],
		);

		$path = self::local_path( (string) $row['path'] );
		if ( null !== $path && is_readable( $path ) ) {
			$kept  = '' !== (string) ( $row['file_key'] ?? '' ) ? ( Evo_Support_Stored::file_bytes( $row, $path ) ?? false ) : null;
			$bytes = null !== $kept ? $kept : file_get_contents( $path );
			$bytes = is_string( $bytes ) ? $bytes : false;

			return false === $bytes ? null : $part + array( 'data' => base64_encode( $bytes ) );
		}

		$link = self::storage_url( $row, '' );

		return '' !== $link ? $part + array( 'url' => $link ) : null;
	}

	public static function is_picture( array $row ): bool {
		$extension = strtolower( (string) pathinfo( (string) $row['path'], PATHINFO_EXTENSION ) );

		return 0 === strpos( (string) $row['mime'], 'image/' ) && isset( self::KINDS['pictures'][ $extension ] );
	}

	private static function key( array $row ): string {
		$path = (string) $row['path'];
		if ( preg_match( '#/([A-Za-z0-9]{24})/[^/]+$#', $path, $m ) ) {
			return $m[1];
		}

		return preg_match( '/^([A-Za-z0-9]{24})-/', wp_basename( $path ), $m ) ? $m[1] : '';
	}

	public static function local_path( string $relative ): ?string {
		if ( 0 !== strpos( $relative, self::FOLDER . '/' ) || false !== strpos( $relative, '..' ) ) {
			return null;
		}

		return trailingslashit( wp_upload_dir( null, false )['basedir'] ) . $relative;
	}

	public static function unsent_visitor_file( array $row ): bool {
		return in_array( substr( (string) ( $row['who'] ?? '' ), 0, 1 ), array( 'f', 'v', self::ENTRY ), true ) && 0 === (int) ( $row['message'] ?? 0 );
	}

	public static function download( WP_REST_Request $request ) {
		$none = new WP_Error( 'evo_support_no_file', __( 'This file does not exist.', 'evo-support' ), array( 'status' => 404 ) );
		$row  = self::find( (int) $request['id'] );
		$key  = $row ? self::key( $row ) : '';

		if ( '' === $key || ! hash_equals( $key, (string) $request['key'] ) ) {
			return $none;
		}

		if ( self::unsent_visitor_file( $row ) ) {
			return $none;
		}

		if ( '' !== (string) ( $row['file_key'] ?? '' ) ) {
			$response = Evo_Support_Stored::file_response( $row, $request );

			return null === $response ? $none : $response;
		}

		$path = self::local_path( (string) $row['path'] );
		if ( null === $path || ! is_file( $path ) ) {
			$stored = self::storage_url( $row, '' );
			if ( '' === $stored ) {
				return $none;
			}
			$response = new WP_REST_Response( null, 302 );
			$response->header( 'Location', $stored );
			return $response;
		}

		$response = new WP_REST_Response( null, 302 );
		$response->header( 'Location', trailingslashit( wp_upload_dir( null, false )['baseurl'] ) . (string) $row['path'] );
		$response->header( 'Cache-Control', 'private, max-age=86400' );

		return $response;
	}

	public static function disposition( array $row ): string {
		$kept = '' !== (string) ( $row['file_key'] ?? '' ) ? sanitize_file_name( (string) $row['name'] ) : (string) preg_replace( '/^[A-Za-z0-9]{24}-/', '', wp_basename( (string) $row['path'] ) );
		$kept = (string) preg_replace( '/[^A-Za-z0-9._-]/', '_', $kept );

		return 'attachment; filename="' . $kept . '"; filename*=UTF-8\'\'' . rawurlencode( (string) $row['name'] );
	}

	public static function attach( array $ids, int $message ): void {
		global $wpdb;

		$table = Evo_Support_Schema::table( 'files' );
		foreach ( $ids as $id ) {
			$wpdb->update( $table, array( 'message' => $message ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	public static function visitor_upload( WP_REST_Request $request ) {
		$slow = Evo_Support_Limits::uploads();
		if ( is_wp_error( $slow ) ) {
			return $slow;
		}

		$visitor = Evo_Support_Visitors::current();
		$files   = $request->get_file_params();
		if ( ! $visitor || empty( $files['file'] ) ) {
			return new WP_Error( 'evo_support_upload', __( 'The file did not arrive. Try again.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$conversation = (int) $request->get_param( 'conversation' );
		if ( $conversation > 0 ) {
			$row = Evo_Support_Conversations::find( $conversation );
			if ( ! $row || ! Evo_Support_Conversations::belongs_to( $row, $visitor ) ) {
				return new WP_Error( 'evo_support_no_conversation', __( 'This chat does not exist.', 'evo-support' ), array( 'status' => 404 ) );
			}
		}

		$room = self::unsent_room( (array) $files['file'] );
		if ( is_wp_error( $room ) ) {
			return $room;
		}

		$file = self::store( (array) $files['file'], max( 0, $conversation ), 'v' . (int) $visitor['id'] );
		if ( is_wp_error( $file ) ) {
			return $file;
		}
		self::picked_now( (int) $file['id'] );

		return new WP_REST_Response( array( 'file' => self::held( $file ) ) );
	}

	public static function unsent_room( array $upload ) {
		$tmp   = (string) ( $upload['tmp_name'] ?? '' );
		$bytes = '' !== $tmp && is_file( $tmp ) ? (int) filesize( $tmp ) : (int) ( $upload['size'] ?? 0 );

		foreach ( self::unsent_lists() as $scope => $key ) {
			$most = (int) apply_filters( 'evo_support_unsent_quota', self::UNSENT_QUOTA[ $scope ], $scope );
			if ( $most > 0 && array_sum( self::unsent( $key ) ) + $bytes > $most ) {
				return new WP_Error( 'evo_support_unsent_full', __( 'Many files were picked here and not sent yet. Send them or remove some, then try again.', 'evo-support' ), array( 'status' => 429 ) );
			}
		}

		return true;
	}

	public static function picked_now( int $id ): void {
		foreach ( self::unsent_lists() as $key ) {
			$ids   = array_keys( self::unsent( $key ) );
			$ids[] = $id;
			set_transient( $key, array_slice( $ids, -500 ), self::PICKED_FOR );
		}
	}

	private static function unsent_lists(): array {
		$who = Evo_Support_Limits::who();
		$ip  = Evo_Support_Client::raw_ip( Evo_Support_Client::server() );

		return array_filter(
			array(
				'visitor' => '' !== $who ? self::UNSENT_KEY . wp_hash( 'visitor|' . $who ) : '',
				'ip'      => '' !== $ip ? self::UNSENT_KEY . wp_hash( 'ip|' . $ip ) : '',
			)
		);
	}

	private static function unsent( string $key ): array {
		global $wpdb;

		$ids = array_values( array_filter( array_map( 'intval', (array) get_transient( $key ) ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, size FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') AND message = 0 AND created_at >= %s', array_merge( array( Evo_Support_Schema::table( 'files' ) ), $ids, array( Evo_Support_Time::mysql( time() - self::PICKED_FOR ) ) ) ), ARRAY_A );

		return array_map( 'intval', array_column( $rows, 'size', 'id' ) );
	}

	public static function held( array $row ): array {
		return array(
			'id'   => (int) $row['id'],
			'name' => (string) $row['name'],
		);
	}

	public static function team_upload( WP_REST_Request $request ) {
		$files        = $request->get_file_params();
		$conversation = (int) $request['id'];
		if ( empty( $files['file'] ) || ! Evo_Support_Conversations::find( $conversation ) ) {
			return new WP_Error( 'evo_support_upload', __( 'The file did not arrive. Try again.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$file = self::store( (array) $files['file'], $conversation, 'u' . get_current_user_id() );
		if ( is_wp_error( $file ) ) {
			return $file;
		}

		return new WP_REST_Response( array( 'file' => self::present( $file ) ) );
	}

	public static function picked( $ids, string $who, int $conversation, string $client_id = '' ) {
		$ids = array_values( array_unique( array_filter( array_map( 'absint', is_array( $ids ) ? $ids : array() ) ) ) );
		if ( count( $ids ) > self::MOST ) {
			/* translators: %d: the most files a message takes */
			return new WP_Error( 'evo_support_files_many', sprintf( __( 'A message takes up to %d files.', 'evo-support' ), self::MOST ), array( 'status' => 400 ) );
		}

		foreach ( $ids as $id ) {
			$row = self::find( $id );
			$ok  = $row && (string) $row['who'] === $who;
			if ( $ok && (int) $row['message'] > 0 ) {
				$sent = Evo_Support_Messages::find( (int) $row['message'] );
				$ok   = '' !== $client_id && $sent && (string) $sent['client_id'] === $client_id;
			} elseif ( $ok ) {
				$ok = in_array( (int) $row['conversation'], array( 0, $conversation ), true );
			}
			if ( ! $ok ) {
				return new WP_Error( 'evo_support_file_gone', __( 'A file of this message is no longer there. Remove it and pick it again.', 'evo-support' ), array( 'status' => 400 ) );
			}
		}

		return $ids;
	}

	public static function claim( array $ids, array $result ): void {
		global $wpdb;

		foreach ( $ids as $id ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				Evo_Support_Schema::table( 'files' ),
				array(
					'message'      => (int) $result['message']['id'],
					'conversation' => (int) $result['conversation']['id'],
				),
				array( 'id' => (int) $id )
			);
		}
	}

	public static function hold_for_entry( array $ids, int $entry ): void {
		global $wpdb;

		foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				Evo_Support_Schema::table( 'files' ),
				array(
					'who'          => self::ENTRY . $entry,
					'message'      => 0,
					'conversation' => 0,
				),
				array( 'id' => $id )
			);
		}
	}

	public static function of_entry( int $entry ): array {
		global $wpdb;

		if ( $entry < 1 ) {
			return array();
		}

		$files = Evo_Support_Schema::table( 'files' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE who = %s ORDER BY id ASC", $files, self::ENTRY . $entry ) ) );
	}

	public static function release_entry( array $ids, array $result, int $visitor ): void {
		global $wpdb;

		self::claim( $ids, $result );
		foreach ( $ids as $id ) {
			$wpdb->update( Evo_Support_Schema::table( 'files' ), array( 'who' => 'v' . $visitor ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	public static function forget_entry( int $entry ): void {
		foreach ( self::of_entry( $entry ) as $id ) {
			self::delete( $id );
		}
	}

	public static function clean(): void {
		global $wpdb;

		$now   = time();
		$files = Evo_Support_Schema::table( 'files' );
		$until = microtime( true ) + self::CLEAN_FOR;
		$after = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$unsent = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE id > %d AND message = 0 AND who NOT LIKE %s AND who NOT LIKE %s AND created_at < %s ORDER BY id ASC LIMIT 500", $files, $after, 'h%', self::ENTRY . '%', Evo_Support_Time::mysql( $now - self::PICKED_FOR ) ) ) );
			foreach ( $unsent as $id ) {
				self::delete( $id );
				$after = $id;
			}
		} while ( count( $unsent ) === 500 && microtime( true ) < $until );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$kept = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, who FROM %i WHERE message = 0 AND who LIKE %s AND created_at < %s ORDER BY id ASC LIMIT 500", $files, self::ENTRY . '%', Evo_Support_Time::mysql( $now - self::HELD_FOR ) ), ARRAY_A );
		$part = $kept ? Evo_Support_Forms_Part::part() : null;
		foreach ( $kept as $row ) {
			$entry = $part ? $part->entries()->get( (int) substr( (string) $row['who'], 1 ) ) : null;
			if ( ! $entry || 'held' !== (string) $entry['state'] ) {
				self::delete( (int) $row['id'] );
			}
		}

		$keep = (string) Evo_Support_Settings::get( 'keep' );
		$days = 'year' === $keep ? 365 : ( '90' === $keep ? 90 : 0 );
		if ( 0 === $days ) {
			return;
		}

		$conversations = Evo_Support_Schema::table( 'conversations' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT f.id FROM %i f JOIN %i c ON c.id = f.conversation WHERE c.status = 'closed' AND c.closed_at < %s LIMIT 500", $files, $conversations, Evo_Support_Time::mysql( $now - $days * DAY_IN_SECONDS ) ) );

		foreach ( (array) $rows as $id ) {
			self::delete( (int) $id );
		}
	}

	public static function delete( int $id ): void {
		global $wpdb;

		$row = self::find( $id );
		if ( ! $row ) {
			return;
		}

		$uploads = wp_upload_dir( null, false );
		foreach ( array( $row['path'], $row['thumb'] ) as $path ) {
			if ( '' !== $path && 0 === strpos( $path, self::FOLDER . '/' ) ) {
				wp_delete_file( trailingslashit( $uploads['basedir'] ) . $path );
			}
		}
		if ( 1 === preg_match( '#^' . preg_quote( self::FOLDER, '#' ) . '/\d{4}/\d{2}/[A-Za-z0-9]{24}/[^/]+$#', (string) $row['path'] ) ) {
			self::filesystem()->rmdir( trailingslashit( $uploads['basedir'] ) . dirname( (string) $row['path'] ) );
		}

		if ( function_exists( 'wordplus_storage' ) && wordplus_storage() ) {
			foreach ( array( '', 'thumb' ) as $variant ) {
				$object = wordplus_storage()->get( self::STORAGE, $id, $variant );
				if ( $object ) {
					wordplus_storage()->forget( $object );
				}
			}
		}

		$wpdb->delete( Evo_Support_Schema::table( 'files' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function clean_name( string $name ): string {
		$name = sanitize_file_name( wp_basename( $name ) );
		$name = mb_substr( '' === $name ? 'file' : $name, -120 );

		return '.' === $name[0] ? 'file' . $name : $name;
	}

	public static function shown_name( string $given, string $clean ): string {
		$shown = trim( sanitize_text_field( wp_basename( str_replace( '\\', '/', $given ) ) ) );
		if ( '' === $shown || '.' === $shown[0] || strtolower( (string) pathinfo( $shown, PATHINFO_EXTENSION ) ) !== strtolower( (string) pathinfo( $clean, PATHINFO_EXTENSION ) ) ) {
			return $clean;
		}

		return mb_substr( $shown, -120 );
	}

	private static function protect( string $dir ): void {
		if ( ! is_file( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
		}
		if ( ! is_file( $dir . '/.htaccess' ) || self::HTACCESS !== (string) file_get_contents( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', self::HTACCESS );
		}
	}

	public static function remove_folder( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		self::filesystem()->rmdir( $dir, true );
	}

	public static function filesystem(): WP_Filesystem_Direct {
		static $filesystem = null;

		if ( null === $filesystem ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			$filesystem = new WP_Filesystem_Direct( null );
		}

		return $filesystem;
	}

	public static function uninstall(): void {
		$uploads = wp_upload_dir( null, false );

		self::remove_folder( trailingslashit( $uploads['basedir'] ) . self::FOLDER );
	}
}
