<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_MCP_Servers {

	const OWNER = 'wordplus-support:mcp:';

	const FAILS = 3;

	const WINDOW = 300;

	const PAUSE = 600;

	const STALE = 3600;

	const CHECK = 'evo_support_mcp_check';

	const RETRY = 'evo_support_mcp_retry';

	const LIMITS = array(
		'calls' => 20,
		'asks'  => 3,
		'wait'  => 15,
		'hours' => 24,
		'who'   => 'department',
	);

	const BOUNDS = array(
		'calls' => array( 1, 100 ),
		'asks'  => array( 1, 10 ),
		'wait'  => array( 5, 60 ),
		'hours' => array( 1, 72 ),
	);

	const FILLS = array( 'email', 'given', 'name', 'user', 'chat', 'lang' );

	const TYPED = array( 'given', 'name', 'email' );

	const TYPED_SINCE = array( 'email' );

	public static function init(): void {
		add_action( self::CHECK, array( __CLASS__, 'check_all' ) );
		add_action( self::RETRY, array( __CLASS__, 'retry' ) );
		add_action( 'evo_support_rest_routes', array( 'Evo_Support_MCP_Rest', 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'evo_support_install', array( __CLASS__, 'after_install' ), 20 );
	}

	public static function ai() {
		$ai = Evo_Support_AI::ai();

		return $ai && $ai->api() >= 2 ? $ai : null;
	}

	public static function after_install(): void {
		if ( ! empty( self::all() ) ) {
			self::schedule();
		}
		Evo_Support_Tool_Calls::schedule();
	}

	public static function table(): string {
		return Evo_Support_Schema::table( 'mcp_servers' );
	}

	public static function owner( int $id ): string {
		return self::OWNER . $id;
	}

	public static function find( int $id ): ?array {
		global $wpdb;

		$table = self::table();
		$row   = $id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ? self::typed( $row ) : null;
	}

	public static function all(): array {
		global $wpdb;

		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY id ASC", $table ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_map( array( __CLASS__, 'typed' ), (array) $rows );
	}

	private static function typed( array $row ): array {
		$tools  = json_decode( (string) $row['tools'], true );
		$limits = json_decode( (string) $row['limits'], true );
		$info   = json_decode( (string) $row['info'], true );

		$row['id']     = (int) $row['id'];
		$row['tools']  = is_array( $tools ) ? $tools : array();
		$row['limits'] = array_merge( self::LIMITS, is_array( $limits ) ? array_intersect_key( $limits, self::LIMITS ) : array() );
		$row['info']   = is_array( $info ) ? $info : array();

		foreach ( $row['tools'] as $name => $tool ) {
			if ( is_array( $tool ) && 'self' === ( $tool['mode'] ?? '' ) && array_intersect( self::TYPED_SINCE, array_map( 'strval', (array) ( $tool['fills'] ?? array() ) ) ) ) {
				$row['tools'][ $name ]['mode'] = 'team';
			}
		}

		return $row;
	}

	public static function kind( array $tool ): string {
		$hints = (array) ( $tool['annotations'] ?? array() );

		if ( ! empty( $hints['destructiveHint'] ) ) {
			return 'undo';
		}

		return true === ( $hints['readOnlyHint'] ?? null ) ? 'read' : 'change';
	}

	public static function may_run_alone( array $tool ): bool {
		$hints = (array) ( $tool['annotations'] ?? array() );

		if ( ! Evo_Support_AI_Part::get() || ! WordPlus_SDK_Assistants_Calls::may_run_alone( array( 'fills' => (array) ( $tool['fills'] ?? array() ) ), self::TYPED ) ) {
			return false;
		}

		if ( 'read' === self::kind( $tool ) ) {
			return true;
		}

		return ! empty( $tool['lookup'] ) && ! array_key_exists( 'readOnlyHint', $hints ) && empty( $hints['destructiveHint'] );
	}

	public static function client( array $server ) {
		$ai = self::ai();

		return $ai ? $ai->mcp(
			(string) $server['url'],
			array(
				'type'    => (string) $server['auth'],
				'header'  => (string) $server['header'],
				'owner'   => self::owner( (int) $server['id'] ),
				'network' => (string) $server['network'],
			)
		) : null;
	}

	public static function check_address( string $url, string $auth ) {
		$ai = self::ai();

		if ( ! $ai ) {
			return new WP_Error( 'evo_support_mcp_unavailable', Evo_Support_AI::status()['message'], array( 'status' => 400 ) );
		}

		if ( ! in_array( $auth, array( 'none', 'header', 'oauth' ), true ) ) {
			return new WP_Error( 'evo_support_mcp_auth', __( 'Choose how it signs in.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$url = trim( $url );

		if ( preg_match( '~/sse/?$~i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			return new WP_Error( 'evo_support_mcp_sse', self::older_way(), array( 'status' => 400 ) );
		}

		$read = $ai->mcp_address( $url );

		if ( is_wp_error( $read ) ) {
			return new WP_Error( 'evo_support_mcp_address', $read->get_error_message(), array( 'status' => 400 ) );
		}

		if ( 'private' === (string) $read['network'] && ! self::may_reach_private() ) {
			return new WP_Error( 'evo_support_mcp_address', __( 'On a network of sites, only a network administrator adds a server on a private network.', 'evo-support' ), array( 'status' => 400 ) );
		}

		return $read;
	}

	public static function may_reach_private(): bool {
		return ( ! is_multisite() || current_user_can( 'manage_network_options' ) ) && (bool) apply_filters( 'evo_support_may_reach_private', true );
	}

	public static function older_way(): string {
		return __( 'This address is the older SSE way of MCP, which Evo Support does not speak. Ask its maker for its Streamable HTTP address, often ending in /mcp.', 'evo-support' );
	}

	public static function add( array $given, int $user ) {
		$url   = trim( (string) ( $given['url'] ?? '' ) );
		$name  = mb_substr( trim( sanitize_text_field( (string) ( $given['name'] ?? '' ) ) ), 0, 190 );
		$auth  = (string) ( $given['auth'] ?? 'none' );
		$token = trim( (string) ( $given['token'] ?? '' ) );
		$head  = self::header_name( (string) ( $given['header'] ?? '' ) );

		$read = self::check_address( $url, $auth );
		if ( is_wp_error( $read ) ) {
			return $read;
		}

		$url = esc_url_raw( $url );

		if ( 'header' === $auth && '' === $token ) {
			return new WP_Error( 'evo_support_mcp_token', __( 'Give the token of this server.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$report = null;
		$tools  = array();

		if ( 'oauth' !== $auth ) {
			$client = self::ai()->mcp(
				$url,
				array(
					'type'    => $auth,
					'header'  => $head,
					'value'   => $token,
					'network' => (string) $read['network'],
				)
			);
			$found  = self::read_server( $client );
			if ( is_wp_error( $found ) ) {
				return $found;
			}
			$report = $found;
			$tools  = self::arrived( $found['tools'], array() );
			$client->forget();
		}

		$saved = self::insert(
			array(
				'name'       => '' !== $name ? $name : (string) wp_parse_url( $url, PHP_URL_HOST ),
				'url'        => $url,
				'auth'       => $auth,
				'header'     => 'header' === $auth ? $head : '',
				'network'    => (string) $read['network'],
				'tools'      => $tools,
				'info'       => null === $report ? array() : self::info_of( $report ),
				'state'      => 'oauth' === $auth ? 'attention' : 'working',
				'said'       => 'oauth' === $auth ? 'signin' : '',
				'created_by' => $user,
			)
		);

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		if ( 'header' === $auth ) {
			self::keep_token( $saved, $token );
		}

		self::schedule();

		return array(
			'server' => self::present( (array) self::find( $saved ) ),
			'report' => null === $report ? null : self::report_of( $report ),
		);
	}

	public static function header_name( string $name ): string {
		$name = trim( $name );

		return 1 === preg_match( '/^[A-Za-z0-9!#$%&\'*+.^_`|~-]{1,100}$/', $name ) ? $name : 'Authorization';
	}

	private static function keep_token( int $id, string $token ): void {
		self::ai()->keys()->save( 'mcp-header', $token, self::owner( $id ), array( 'by' => Evo_Support_AI::BY ) );
	}

	private static function insert( array $row ) {
		global $wpdb;

		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			self::table(),
			array(
				'name'       => (string) $row['name'],
				'url'        => (string) $row['url'],
				'auth'       => (string) $row['auth'],
				'header'     => (string) $row['header'],
				'network'    => (string) $row['network'],
				'tools'      => (string) wp_json_encode( $row['tools'] ),
				'limits'     => (string) wp_json_encode( self::LIMITS ),
				'info'       => (string) wp_json_encode( $row['info'] ),
				'state'      => (string) $row['state'],
				'said'       => (string) $row['said'],
				'checked_at' => Evo_Support_Time::now(),
				'created_by' => (int) $row['created_by'],
				'created_at' => Evo_Support_Time::now(),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		return $ok ? (int) $wpdb->insert_id : new WP_Error( 'evo_support_mcp_saved', __( 'The server could not be saved.', 'evo-support' ), array( 'status' => 500 ) );
	}

	public static function update( int $id, array $fields ): void {
		global $wpdb;

		foreach ( array( 'tools', 'limits', 'info' ) as $json ) {
			if ( array_key_exists( $json, $fields ) ) {
				$fields[ $json ] = (string) wp_json_encode( $fields[ $json ] );
			}
		}

		$wpdb->update( self::table(), $fields, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function save( int $id, array $given ) {
		$server = self::find( $id );
		if ( null === $server ) {
			return self::gone();
		}

		$fields = array();

		if ( isset( $given['name'] ) ) {
			$name = mb_substr( trim( sanitize_text_field( (string) $given['name'] ) ), 0, 190 );
			if ( '' === $name ) {
				return new WP_Error( 'evo_support_mcp_name', __( 'Give the server a name.', 'evo-support' ), array( 'status' => 400 ) );
			}
			$fields['name'] = $name;
		}

		$url    = isset( $given['url'] ) ? trim( (string) $given['url'] ) : (string) $server['url'];
		$auth   = isset( $given['auth'] ) ? (string) $given['auth'] : (string) $server['auth'];
		$head   = isset( $given['header'] ) ? self::header_name( (string) $given['header'] ) : (string) $server['header'];
		$token  = trim( (string) ( $given['token'] ?? '' ) );
		$moved  = $url !== $server['url'] || $auth !== $server['auth'] || $head !== $server['header'] || '' !== $token;

		if ( $moved ) {
			$read = self::check_address( $url, $auth );
			if ( is_wp_error( $read ) ) {
				return $read;
			}

			$url  = esc_url_raw( $url );
			$keys = self::ai()->keys();
			$elsewhere = $url !== (string) $server['url'];
			if ( 'header' === $auth && '' === $token && ( $elsewhere || '' === $keys->get( 'mcp-header', self::owner( $id ) ) ) ) {
				return new WP_Error( 'evo_support_mcp_token', __( 'Give the token of this server.', 'evo-support' ), array( 'status' => 400 ) );
			}

			if ( 'oauth' !== $auth ) {
				$client = self::ai()->mcp(
					$url,
					array(
						'type'    => $auth,
						'header'  => $head,
						'value'   => $token,
						'owner'   => self::owner( $id ),
						'network' => (string) $read['network'],
					)
				);
				$found  = self::read_server( $client );
				if ( is_wp_error( $found ) ) {
					return $found;
				}
				$client->forget();
				$fields['info']       = self::info_of( $found );
				$fields['checked_at'] = Evo_Support_Time::now();
			}

			if ( $elsewhere ) {
				$keys->remove( 'mcp-header', self::owner( $id ) );
				self::ai()->mcp_oauth( (string) $server['url'], self::owner( $id ) )->forget();
				$old = self::client( $server );
				if ( null !== $old ) {
					$old->forget();
				}
			}
			if ( '' !== $token ) {
				self::keep_token( $id, $token );
			}
			if ( 'oauth' !== $auth && 'oauth' === $server['auth'] ) {
				self::ai()->mcp_oauth( (string) $server['url'], self::owner( $id ) )->forget();
			}
			if ( 'header' !== $auth ) {
				$keys->remove( 'mcp-header', self::owner( $id ) );
			}

			$fields += array(
				'url'     => $url,
				'auth'    => $auth,
				'header'  => 'header' === $auth ? $head : '',
				'network' => (string) $read['network'],
				'state'   => 'oauth' === $auth && ! self::signed_in( array_merge( $server, array( 'url' => $url ) ) ) ? 'attention' : 'working',
				'said'    => 'oauth' === $auth && ! self::signed_in( array_merge( $server, array( 'url' => $url ) ) ) ? 'signin' : '',
			);
		}

		if ( isset( $given['limits'] ) && is_array( $given['limits'] ) ) {
			$fields['limits'] = self::limits( $given['limits'], (array) $server['limits'] );
		}

		if ( ! empty( $fields ) ) {
			self::update( $id, $fields );
		}

		$now = (array) self::find( $id );

		if ( isset( $found ) ) {
			self::compare( $now, $found['tools'] );
			self::clear_pause( $id );
		}

		return self::present( (array) self::find( $id ) );
	}

	public static function limits( array $given, array $current ): array {
		$out = array_merge( self::LIMITS, array_intersect_key( $current, self::LIMITS ) );

		foreach ( self::BOUNDS as $key => $bounds ) {
			if ( isset( $given[ $key ] ) && is_numeric( $given[ $key ] ) ) {
				$out[ $key ] = max( $bounds[0], min( $bounds[1], (int) $given[ $key ] ) );
			}
		}

		if ( isset( $given['who'] ) && in_array( $given['who'], array( 'department', 'admins' ), true ) ) {
			$out['who'] = (string) $given['who'];
		}

		return $out;
	}

	public static function remove( int $id ): bool {
		global $wpdb;

		$server = self::find( $id );
		if ( null === $server ) {
			return false;
		}

		Evo_Support_Tool_Calls::server_removed( $server );

		$client = self::client( $server );
		if ( null !== $client ) {
			$client->forget();
		}

		Evo_Support_AI::forget_owner( self::owner( $id ) );
		delete_transient( self::pause_key( $id ) );
		delete_transient( self::fails_key( $id ) );
		wp_clear_scheduled_hook( self::RETRY, array( $id ) );
		Evo_Support_Notices::clear( self::notice_id( $id ) );

		$wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( Evo_Support_Assistants::all() as $bot ) {
			$left = array_values(
				array_filter(
					(array) $bot['tools'],
					static function ( $tool ) use ( $id ) {
						return 0 !== strpos( (string) $tool, $id . ':' );
					}
				)
			);
			if ( count( $left ) !== count( (array) $bot['tools'] ) ) {
				Evo_Support_Assistants::save( (int) $bot['id'], array( 'tools' => $left ) );
			}
		}

		return true;
	}

	public static function gone(): WP_Error {
		return new WP_Error( 'evo_support_mcp_missing', __( 'That server is gone.', 'evo-support' ), array( 'status' => 404 ) );
	}

	private static function read_server( $client, int $wait = 15 ) {
		$info = $client->initialize( $wait, true );
		if ( is_wp_error( $info ) ) {
			return self::connect_error( $info );
		}

		$tools = self::tools_of( $client, $wait );
		if ( is_wp_error( $tools ) ) {
			return self::connect_error( $tools );
		}

		return array(
			'info'  => $info,
			'tools' => $tools,
			'ms'    => (int) $info['ms'],
		);
	}

	private static function tools_of( $client, int $wait ) {
		$tools = $client->tools( $wait );

		if ( is_array( $tools ) && strlen( (string) wp_json_encode( $tools ) ) > WordPlus_SDK_AI_MCP::MAX ) {
			return new WP_Error( 'evo_support_mcp_size', __( 'The server lists more tools than Evo Support keeps, more than 1 MB of them.', 'evo-support' ), array( 'kind' => 'size' ) );
		}

		return $tools;
	}

	private static function connect_error( WP_Error $error ): WP_Error {
		$data = (array) $error->get_error_data();
		$kind = (string) ( $data['kind'] ?? '' );

		if ( 'auth' === $kind ) {
			$words = __( 'The server refused the sign in. Check the token, and how the server asks for it.', 'evo-support' );
		} elseif ( 'sse' === $kind ) {
			$words = self::older_way();
		} else {
			$words = $error->get_error_message();
		}

		return new WP_Error( 'evo_support_mcp_' . ( '' !== $kind ? $kind : 'failed' ), $words, array_merge( $data, array( 'status' => 400 ) ) );
	}

	private static function info_of( array $found ): array {
		return array(
			'name'     => (string) ( $found['info']['server']['name'] ?? '' ),
			'title'    => (string) ( $found['info']['server']['title'] ?? '' ),
			'version'  => (string) ( $found['info']['server']['version'] ?? '' ),
			'protocol' => (string) ( $found['info']['protocol'] ?? '' ),
			'ms'       => (int) ( $found['ms'] ?? 0 ),
		);
	}

	private static function report_of( array $found ): array {
		$info = self::info_of( $found );

		return array(
			'server'   => '' !== $info['title'] ? $info['title'] : $info['name'],
			'version'  => $info['version'],
			'protocol' => $info['protocol'],
			'ms'       => $info['ms'],
			'tools'    => array_column( (array) $found['tools'], 'name' ),
		);
	}

	private static function arrived( array $tools, array $kept ): array {
		foreach ( $tools as $tool ) {
			$name = (string) $tool['name'];
			if ( ! isset( $kept[ $name ] ) ) {
				$kept[ $name ] = array_merge(
					$tool,
					array(
						'mode'  => 'off',
						'line'  => '',
						'fills' => array(),
						'added' => time(),
					)
				);
			}
		}

		return $kept;
	}

	public static function compare( array $server, array $tools ): array {
		$kept    = (array) $server['tools'];
		$added   = array();
		$changed = array();
		$named   = array();

		foreach ( $tools as $tool ) {
			$name           = (string) $tool['name'];
			$named[ $name ] = true;

			if ( ! isset( $kept[ $name ] ) ) {
				$added[] = $name;
				continue;
			}

			$same = (string) ( $kept[ $name ]['hash'] ?? '' ) === (string) $tool['hash'];

			if ( ! $same && 'off' === ( $kept[ $name ]['mode'] ?? 'off' ) ) {
				$kept[ $name ] = array_merge( $kept[ $name ], $tool );
				unset( $kept[ $name ]['changed'], $kept[ $name ]['gone'] );
			} elseif ( ! $same ) {
				if ( empty( $kept[ $name ]['changed'] ) ) {
					$changed[] = $name;
				}
				$kept[ $name ]['changed'] = $tool;
				unset( $kept[ $name ]['gone'] );
			} else {
				unset( $kept[ $name ]['changed'], $kept[ $name ]['gone'] );
			}
		}

		foreach ( $kept as $name => $tool ) {
			if ( ! isset( $named[ $name ] ) && empty( $tool['gone'] ) ) {
				if ( 'off' === ( $tool['mode'] ?? 'off' ) ) {
					unset( $kept[ $name ] );
				} else {
					$kept[ $name ]['gone'] = true;
					$changed[]             = (string) $name;
				}
			}
		}

		$kept   = self::arrived( $tools, $kept );
		$needed = array_filter(
			$kept,
			static function ( $tool ) {
				return ! empty( $tool['changed'] ) || ! empty( $tool['gone'] );
			}
		);

		$fields = array(
			'tools'      => $kept,
			'checked_at' => Evo_Support_Time::now(),
		);

		if ( 'signin' !== $server['said'] ) {
			$fields['state'] = empty( $needed ) ? 'working' : 'attention';
			$fields['said']  = empty( $needed ) ? '' : (string) array_key_first( $needed );
		}

		self::update( (int) $server['id'], $fields );

		return array(
			'added'   => $added,
			'changed' => $changed,
		);
	}

	public static function save_tools( int $id, array $tools, array $accept = array() ) {
		$server = self::find( $id );
		if ( null === $server ) {
			return self::gone();
		}

		$kept = (array) $server['tools'];

		foreach ( $accept as $name ) {
			$name = (string) $name;
			if ( isset( $kept[ $name ]['changed'] ) ) {
				$new           = (array) $kept[ $name ]['changed'];
				$kept[ $name ] = array_merge( $kept[ $name ], $new );
				unset( $kept[ $name ]['changed'] );
				$kept[ $name ]['fills'] = array_intersect_key( (array) $kept[ $name ]['fills'], (array) ( $new['input_schema']['properties'] ?? array() ) );
				if ( ! self::may_run_alone( $kept[ $name ] ) && 'self' === $kept[ $name ]['mode'] ) {
					$kept[ $name ]['mode'] = 'team';
				}
			} elseif ( ! empty( $kept[ $name ]['gone'] ) ) {
				unset( $kept[ $name ] );
			}
		}

		foreach ( $tools as $name => $changes ) {
			if ( ! isset( $kept[ $name ] ) || ! is_array( $changes ) ) {
				continue;
			}

			$tool = $kept[ $name ];

			if ( array_key_exists( 'lookup', $changes ) ) {
				$tool['lookup'] = (bool) $changes['lookup'];
			}
			if ( isset( $changes['mode'] ) && in_array( $changes['mode'], array( 'off', 'self', 'team' ), true ) ) {
				$tool['mode'] = (string) $changes['mode'];
			}
			if ( 'self' === $tool['mode'] && ! self::may_run_alone( $tool ) ) {
				$tool['mode'] = 'team';
			}
			if ( array_key_exists( 'line', $changes ) ) {
				$tool['line'] = mb_substr( trim( sanitize_text_field( (string) $changes['line'] ) ), 0, 80 );
			}
			if ( isset( $changes['fills'] ) && is_array( $changes['fills'] ) ) {
				$fills      = array();
				$properties = (array) ( $tool['input_schema']['properties'] ?? array() );
				foreach ( $changes['fills'] as $value => $by ) {
					if ( isset( $properties[ $value ] ) && in_array( $by, self::FILLS, true ) ) {
						$fills[ (string) $value ] = (string) $by;
					}
				}
				$tool['fills'] = $fills;
				if ( 'self' === $tool['mode'] && ! self::may_run_alone( $tool ) ) {
					$tool['mode'] = 'team';
				}
			}

			$kept[ $name ] = $tool;
		}

		self::update( $id, array( 'tools' => $kept ) );
		self::drop_tools_off( $id, $kept );

		$now    = (array) self::find( $id );
		$needed = array_filter(
			$kept,
			static function ( $tool ) {
				return ! empty( $tool['changed'] ) || ! empty( $tool['gone'] );
			}
		);

		if ( 'signin' !== $now['said'] ) {
			self::update(
				$id,
				array(
					'state' => empty( $needed ) ? 'working' : 'attention',
					'said'  => empty( $needed ) ? '' : (string) array_key_first( $needed ),
				)
			);
		}

		return self::present( (array) self::find( $id ) );
	}

	private static function drop_tools_off( int $id, array $tools ): void {
		foreach ( Evo_Support_Assistants::all() as $bot ) {
			$left = array_values(
				array_filter(
					(array) $bot['tools'],
					static function ( $chosen ) use ( $id, $tools ) {
						$parts = explode( ':', (string) $chosen, 2 );
						return (int) $parts[0] !== $id || ( isset( $parts[1], $tools[ $parts[1] ] ) && 'off' !== ( $tools[ $parts[1] ]['mode'] ?? 'off' ) );
					}
				)
			);
			if ( count( $left ) !== count( (array) $bot['tools'] ) ) {
				Evo_Support_Assistants::save( (int) $bot['id'], array( 'tools' => $left ) );
			}
		}
	}

	public static function test( int $id ) {
		$server = self::find( $id );
		if ( null === $server ) {
			return self::gone();
		}

		$client = self::client( $server );
		if ( null === $client ) {
			return new WP_Error( 'evo_support_mcp_unavailable', Evo_Support_AI::status()['message'], array( 'status' => 400 ) );
		}

		$found = self::read_server( $client, (int) $server['limits']['wait'] );
		if ( is_wp_error( $found ) ) {
			self::failed( $server, $found );
			return $found;
		}

		$news = self::compare( $server, $found['tools'] );

		self::update( $id, array( 'info' => array_merge( self::info_of( $found ), array_intersect_key( (array) $server['info'], array( 'signedBy' => true ) ) ) ) );
		self::answered( $server );

		$now   = (array) self::find( $id );
		$shown = self::present( $now );

		return array_merge(
			self::report_of( $found ),
			array(
				'tools'   => count( $found['tools'] ),
				'changed' => array_values(
					array_column(
						array_filter(
							$shown['tools'],
							static function ( $tool ) {
								return null !== $tool['changed'] || $tool['gone'];
							}
						),
						'name'
					)
				),
				'added'   => array_values(
					array_unique(
						array_merge(
							$news['added'],
							array_column(
								array_filter(
									$shown['tools'],
									static function ( $tool ) {
										return $tool['fresh'] && 'off' === $tool['mode'];
									}
								),
								'name'
							)
						)
					)
				),
				'present' => $shown,
			)
		);
	}

	public static function check_all(): void {
		foreach ( self::all() as $server ) {
			if ( 'signin' !== $server['said'] && ! self::paused( $server ) ) {
				self::refresh( $server );
			}
		}
	}

	public static function fresh( array $server ): array {
		$checked = empty( $server['checked_at'] ) ? 0 : (int) floor( Evo_Support_Time::ms( (string) $server['checked_at'] ) / 1000 );

		return time() - $checked < self::STALE ? $server : (array) ( self::refresh( $server ) ?? $server );
	}

	private static function refresh( array $server ): ?array {
		$client = self::client( $server );
		$tools  = null === $client ? null : self::tools_of( $client, (int) $server['limits']['wait'] );

		if ( null === $tools ) {
			return null;
		}

		if ( is_wp_error( $tools ) ) {
			self::failed( $server, $tools );
			return null;
		}

		self::compare( $server, $tools );
		self::answered( $server );

		return self::find( (int) $server['id'] );
	}

	public static function retry( $id ): void {
		$server = self::find( (int) $id );
		if ( null === $server ) {
			return;
		}

		delete_transient( self::pause_key( (int) $id ) );
		delete_transient( self::fails_key( (int) $id ) );

		$client = self::client( $server );
		$found  = null === $client ? null : self::tools_of( $client, (int) $server['limits']['wait'] );

		if ( is_wp_error( $found ) ) {
			set_transient(
				self::fails_key( (int) $id ),
				array( time() - 2, time() - 1 ),
				self::WINDOW
			);
			self::failed( $server, $found );
		} elseif ( null !== $found ) {
			self::compare( $server, $found );
			self::answered( $server );
		}
	}

	public static function answered( array $server ): void {
		self::clear_pause( (int) $server['id'] );
	}

	private static function clear_pause( int $id ): void {
		delete_transient( self::pause_key( $id ) );
		delete_transient( self::fails_key( $id ) );
		wp_clear_scheduled_hook( self::RETRY, array( $id ) );
		Evo_Support_Notices::clear( self::notice_id( $id ) );
	}

	public static function failed( array $server, WP_Error $error ): array {
		$id   = (int) $server['id'];
		$data = (array) $error->get_error_data();

		if ( ! empty( $data['refused'] ) ) {
			self::update(
				$id,
				array(
					'state' => 'attention',
					'said'  => 'signin',
				)
			);
			Evo_Support_Notices::set(
				self::notice_id( $id ),
				array(
					'type'     => 'warning',
					/* translators: %s: the name of an MCP server */
					'title'    => sprintf( __( '%s needs you', 'evo-support' ), (string) $server['name'] ),
					'text'     => __( 'Its sign in ended, so the assistants answer without its tools until an administrator signs in again in Settings, MCP servers.', 'evo-support' ),
					'settings' => 'mcp',
				)
			);
			return array(
				'count' => 0,
				'since' => 0,
				'until' => 0,
			);
		}

		$now   = time();
		$fails = get_transient( self::fails_key( $id ) );
		$fails = array_values(
			array_filter(
				is_array( $fails ) ? $fails : array(),
				static function ( $at ) use ( $now ) {
					return (int) $at > $now - self::WINDOW;
				}
			)
		);

		$fails[] = $now;
		set_transient( self::fails_key( $id ), $fails, self::WINDOW );

		$since = (int) $fails[0];
		$state = array(
			'count' => count( $fails ),
			'since' => $since,
			'until' => 0,
		);

		if ( count( $fails ) < self::FAILS || self::paused( $server ) ) {
			return $state;
		}

		$until = $now + self::PAUSE;

		set_transient(
			self::pause_key( $id ),
			array(
				'since' => $since,
				'until' => $until,
			),
			self::PAUSE
		);
		wp_clear_scheduled_hook( self::RETRY, array( $id ) );
		wp_schedule_single_event( $until + 1, self::RETRY, array( $id ) );

		Evo_Support_Notices::set(
			self::notice_id( $id ),
			array(
				'type'     => 'warning',
				/* translators: %s: the name of an MCP server */
				'title'    => sprintf( __( '%s is not answering.', 'evo-support' ), (string) $server['name'] ),
				'text'     => sprintf(
					/* translators: 1: a time, 2: a time */
					__( 'It failed 3 times since %1$s, so the assistants answer without it until %2$s, then it is tried again. Administrators see it in Settings, MCP servers.', 'evo-support' ),
					wp_date( (string) get_option( 'time_format' ), $since ),
					wp_date( (string) get_option( 'time_format' ), $until )
				),
				'settings' => 'mcp',
				'since'    => $since * 1000,
			)
		);

		return array_merge( $state, array( 'until' => $until ) );
	}

	public static function paused( array $server ): ?array {
		$pause = get_transient( self::pause_key( (int) $server['id'] ) );

		return is_array( $pause ) && (int) $pause['until'] > time() ? $pause : null;
	}

	public static function usable( array $server ): bool {
		return 'signin' !== $server['said'] && null === self::paused( $server );
	}

	private static function pause_key( int $id ): string {
		return 'evo_support_mcp_pause_' . $id;
	}

	private static function fails_key( int $id ): string {
		return 'evo_support_mcp_fails_' . $id;
	}

	public static function notice_id( int $id ): string {
		return 'mcp' . $id;
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::CHECK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::CHECK );
		}
	}

	public static function signed_in( array $server ): bool {
		$ai = self::ai();

		return $ai && $ai->mcp_oauth( (string) $server['url'], self::owner( (int) $server['id'] ), (string) $server['network'] )->present()['signed'];
	}

	public static function signed( array $server, int $user = 0 ) {
		$id = (int) $server['id'];

		self::update(
			$id,
			array(
				'state' => 'working',
				'said'  => '',
			)
		);

		$client = self::client( (array) self::find( $id ) );
		$found  = self::read_server( $client, (int) $server['limits']['wait'] );

		if ( is_wp_error( $found ) ) {
			return $found;
		}

		self::compare( (array) self::find( $id ), $found['tools'] );
		self::update( $id, array( 'info' => array_merge( self::info_of( $found ), array( 'signedBy' => $user > 0 ? Evo_Support_Team::first_name( $user ) : '' ) ) ) );
		self::clear_pause( $id );
		self::schedule();

		return array( 'report' => self::report_of( $found ) );
	}

	public static function sign_out( array $server ): void {
		$ai = self::ai();

		if ( $ai ) {
			$ai->mcp_oauth( (string) $server['url'], self::owner( (int) $server['id'] ), (string) $server['network'] )->forget();
		}

		$client = self::client( $server );
		if ( null !== $client ) {
			$client->forget();
		}

		self::update(
			(int) $server['id'],
			array(
				'state' => 'attention',
				'said'  => 'signin',
			)
		);
	}

	public static function present( array $server ): array {
		$id    = (int) $server['id'];
		$ai    = self::ai();
		$end   = '';
		$oauth = null;

		if ( $ai && 'header' === $server['auth'] ) {
			$end = (string) $ai->keys()->present( 'mcp-header', self::owner( $id ) )['end'];
		}
		if ( $ai && 'oauth' === $server['auth'] ) {
			$oauth = $ai->mcp_oauth( (string) $server['url'], self::owner( $id ), (string) $server['network'] )->present();
		}

		$pause = self::paused( $server );
		$state = null !== $pause ? 'down' : (string) $server['state'];
		$tools = array();

		$since = (int) floor( Evo_Support_Time::ms( (string) $server['created_at'] ) / 1000 );

		foreach ( (array) $server['tools'] as $tool ) {
			$tools[] = self::present_tool( $tool, $since );
		}

		$on = array_filter(
			$tools,
			static function ( $tool ) {
				return 'off' !== $tool['mode'];
			}
		);

		return array(
			'id'       => $id,
			'name'     => (string) $server['name'],
			'tag'      => self::tag( (string) $server['name'] ),
			'url'      => (string) $server['url'],
			'host'     => (string) wp_parse_url( (string) $server['url'], PHP_URL_HOST ),
			'network'  => (string) $server['network'],
			'auth'     => (string) $server['auth'],
			'header'   => (string) $server['header'],
			'end'      => $end,
			'oauth'    => $oauth,
			'state'    => $state,
			'said'     => (string) $server['said'],
			'pause'    => $pause ? array(
				'since' => (int) $pause['since'] * 1000,
				'until' => (int) $pause['until'] * 1000,
			) : null,
			'info'     => (array) $server['info'],
			'limits'   => (array) $server['limits'],
			'tools'    => $tools,
			'toolsOn'  => count( $on ),
			'teamOn'   => count(
				array_filter(
					$on,
					static function ( $tool ) {
						return 'team' === $tool['mode'];
					}
				)
			),
			'month'    => Evo_Support_Tool_Calls::month_of_server( $id ),
			'checked'  => empty( $server['checked_at'] ) ? 0 : Evo_Support_Time::ms( (string) $server['checked_at'] ),
			'users'    => self::users( $id ),
			'approver' => array_values(
				array_map(
					array( 'Evo_Support_Team', 'first_name' ),
					array_slice( Evo_Support_Tool_Calls::approvers( null, (string) $server['limits']['who'] ), 0, 5 )
				)
			),
		);
	}

	private static function present_tool( array $tool, int $since ): array {
		$schema = (array) ( $tool['input_schema'] ?? array() );
		$args   = array();

		foreach ( (array) ( $schema['properties'] ?? array() ) as $name => $property ) {
			$property = is_array( $property ) ? $property : array();
			$args[]   = array(
				'name'        => (string) $name,
				'type'        => is_array( $property['type'] ?? null ) ? implode( ', ', (array) $property['type'] ) : (string) ( $property['type'] ?? '' ),
				'description' => wp_strip_all_tags( (string) ( $property['description'] ?? '' ) ),
				'required'    => in_array( $name, (array) ( $schema['required'] ?? array() ), true ),
				'by'          => (string) ( $tool['fills'][ $name ] ?? 'model' ),
			);
		}

		$hints = (array) ( $tool['annotations'] ?? array() );

		return array(
			'name'        => (string) $tool['name'],
			'title'       => (string) ( $tool['title'] ?? '' ),
			'description' => (string) ( $tool['description'] ?? '' ),
			'kind'        => self::kind( $tool ),
			'hinted'      => array_key_exists( 'readOnlyHint', $hints ) || array_key_exists( 'destructiveHint', $hints ),
			'lookup'      => ! empty( $tool['lookup'] ),
			'alone'       => self::may_run_alone( $tool ),
			'internet'    => ! empty( $hints['openWorldHint'] ),
			'mode'        => (string) ( $tool['mode'] ?? 'off' ),
			'line'        => (string) ( $tool['line'] ?? '' ),
			'args'        => $args,
			'tokens'      => Evo_Support_MCP_Tools::tokens_of( $tool ),
			'added'       => (int) ( $tool['added'] ?? 0 ) * 1000,
			'fresh'       => (int) ( $tool['added'] ?? 0 ) > $since + 60,
			'changed'     => empty( $tool['changed'] ) ? null : array( 'description' => (string) ( $tool['changed']['description'] ?? '' ) ),
			'gone'        => ! empty( $tool['gone'] ),
		);
	}

	public static function tag( string $name ): string {
		$words = preg_split( '/\s+/u', trim( $name ) );
		$first = mb_substr( (string) ( $words[0] ?? '' ), 0, 1 );
		$next  = isset( $words[1] ) ? mb_substr( (string) $words[1], 0, 1 ) : mb_substr( (string) ( $words[0] ?? '' ), 1, 1 );

		return mb_strtoupper( $first . $next );
	}

	private static function users( int $id ): array {
		$out = array();

		foreach ( Evo_Support_Assistants::all() as $bot ) {
			foreach ( (array) $bot['tools'] as $tool ) {
				if ( 0 === strpos( (string) $tool, $id . ':' ) ) {
					$out[] = array(
						'id'       => (int) $bot['id'],
						'name'     => (string) $bot['name'],
						'photoUrl' => Evo_Support_Assistants::photo_url( (int) $bot['photo'] ),
					);
					break;
				}
			}
		}

		return $out;
	}

	public static function settings_data(): array {
		return array(
			'list'  => array_map( array( __CLASS__, 'present' ), self::all() ),
			'month' => Evo_Support_Tool_Calls::month_of_all(),
			'host'  => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
		);
	}

	public static function admin_data( $data, $screen ): array {
		$data = is_array( $data ) ? $data : array();

		if ( 'settings' === $screen && current_user_can( 'manage_options' ) ) {
			$data['mcpServers'] = self::settings_data();
		}

		return $data;
	}

	public static function uninstall(): void {
		foreach ( self::all() as $server ) {
			Evo_Support_AI::forget_owner( self::owner( (int) $server['id'] ) );
			delete_transient( self::pause_key( (int) $server['id'] ) );
			delete_transient( self::fails_key( (int) $server['id'] ) );
		}
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_MCP_Servers', 'init' ) );
