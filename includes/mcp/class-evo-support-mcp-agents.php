<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_MCP_Agents {

	const TABLE = 'mcp_agents';

	const SCHEMA = 2;

	const OPTION = 'evo_support_mcp_db';

	const ABILITIES = array( 'read', 'draft', 'reply', 'assign', 'knowledge' );

	const PREFIX = 'wps_';

	const NEEDS = '6.9';

	const NAMES = 'evo_support_agent_names';

	const NAME_LENGTH = 60;

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_install' ), 1 );
		add_action( 'evo_support_rest_routes', array( __CLASS__, 'routes' ) );
		add_filter( 'evo_support_admin_data', array( __CLASS__, 'admin_data' ), 10, 2 );
		add_action( 'deleted_user', array( __CLASS__, 'user_deleted' ) );

		add_action( 'wp_set_password', array( __CLASS__, 'password_set' ), 10, 3 );
		add_action( 'after_password_reset', array( __CLASS__, 'password_reset' ) );
		add_action( 'profile_update', array( __CLASS__, 'profile_updated' ), 10, 3 );
		add_action( 'added_user_meta', array( __CLASS__, 'capabilities_changed' ), 10, 3 );
		add_action( 'updated_user_meta', array( __CLASS__, 'capabilities_changed' ), 10, 3 );
		add_action( 'deleted_user_meta', array( __CLASS__, 'capabilities_changed' ), 10, 3 );
		add_action( 'updated_option', array( __CLASS__, 'roles_changed' ) );
	}

	public static function available(): bool {
		$has = function_exists( 'wp_register_ability' ) && function_exists( 'wp_get_ability' ) && function_exists( 'wordplus_mcp_server' );

		return (bool) apply_filters( 'evo_support_mcp_available', $has );
	}

	public static function abilities(): array {
		return array_values( array_unique( array_merge( self::ABILITIES, array_keys( self::more() ) ) ) );
	}

	public static function admin(): array {
		$admin = array();
		foreach ( self::more() as $name => $about ) {
			if ( $about['admin'] ) {
				$admin[] = $name;
			}
		}

		return $admin;
	}

	private static function more(): array {
		$more = (array) apply_filters( 'evo_support_mcp_more_abilities', array() );

		$kept = array();
		foreach ( $more as $name => $about ) {
			if ( is_string( $name ) && '' !== $name && ! in_array( $name, self::ABILITIES, true ) && is_array( $about ) ) {
				$kept[ $name ] = array(
					'label' => (string) ( $about['label'] ?? $name ),
					'words' => (string) ( $about['words'] ?? $name ),
					'admin' => ! empty( $about['admin'] ),
				);
			}
		}

		return $kept;
	}

	public static function table(): string {
		return Evo_Support_Schema::table( self::TABLE );
	}

	public static function maybe_install(): void {
		if ( (int) get_option( self::OPTION, 0 ) < self::SCHEMA ) {
			self::install();
		}
	}

	public static function install(): void {
		global $wpdb;

		$part = Evo_Support_MCP_Server::part();
		if ( ! $part ) {
			return;
		}
		$part->store()->install();

		$table = self::table();
		if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( ! self::available() || ! Evo_Support_MCP_Server::endpoint() ) {
				return;
			}

			self::take_keys( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i ORDER BY id ASC", $table ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			$wpdb->query( $wpdb->prepare( "DROP TABLE IF EXISTS %i", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}

		update_option( self::OPTION, self::SCHEMA, true );
	}

	public static function take_keys( array $rows ): int {
		$part = Evo_Support_MCP_Server::part();
		$keys = array();

		foreach ( $rows as $row ) {
			$keys[] = array(
				'id'         => (int) $row['id'],
				'user_id'    => (int) $row['user_id'],
				'name'       => (string) $row['name'],
				'client'     => (string) $row['client'],
				'scopes'     => explode( ',', (string) $row['abilities'] ),
				'secret'     => (string) $row['secret'],
				'created_by' => (int) $row['created_by'],
				'created_at' => (int) ( Evo_Support_Time::ms( $row['created_at'] ) / 1000 ),
				'used_at'    => (int) ( Evo_Support_Time::ms( $row['used_at'] ) / 1000 ),
			);
		}

		return $part ? $part->import_keys( Evo_Support_MCP_Server::ID, $keys ) : 0;
	}

	public static function uninstall(): void {
		global $wpdb;

		$part = Evo_Support_MCP_Server::part();
		if ( $part ) {
			$part->forget( Evo_Support_MCP_Server::ID );
		} else {
			foreach ( array( 'tokens', 'connections' ) as $kind ) {
				$table = $wpdb->prefix . 'wordplus_mcp_' . $kind;
				if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->delete( $table, array( 'server' => Evo_Support_MCP_Server::ID ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				}
			}
		}

		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		delete_option( self::OPTION );
		delete_option( self::NAMES );
	}

	private static function from_connection( array $connection ): array {
		$given = self::given_name( $connection );

		return array(
			'id'         => (int) $connection['id'],
			'kind'       => (string) $connection['kind'],
			'user_id'    => (int) $connection['user_id'],
			'name'       => '' !== $given ? $given : (string) $connection['name'],
			'given_name' => $given,
			'own_name'   => (string) $connection['name'],
			'client'     => (string) $connection['client'],
			'client_id'  => (string) $connection['client_id'],
			'abilities'  => self::clean_abilities( (array) $connection['scopes'] ),
			'secret'     => (string) $connection['secret'],
			'created_by' => (int) $connection['created_by'],
			'created_at' => (int) $connection['created_at'] > 0 ? gmdate( 'Y-m-d H:i:s', (int) $connection['created_at'] ) : '0000-00-00 00:00:00',
			'used_at'    => (int) $connection['used_at'] > 0 ? gmdate( 'Y-m-d H:i:s', (int) $connection['used_at'] ) : null,
		);
	}

	public static function find( int $id ): ?array {
		$part       = Evo_Support_MCP_Server::part();
		$connection = $part && $id > 0 ? $part->connection( $id ) : null;

		return $connection && Evo_Support_MCP_Server::ID === $connection['server'] ? self::from_connection( $connection ) : null;
	}

	public static function all( int $user_id = 0 ): array {
		$part = Evo_Support_MCP_Server::part();

		return $part ? array_map( array( __CLASS__, 'from_connection' ), $part->connections( Evo_Support_MCP_Server::ID, $user_id ) ) : array();
	}

	private static function given_name( array $connection ): string {
		$names = (array) get_option( self::NAMES, array() );
		$kept  = $names[ (int) $connection['id'] ] ?? null;

		if ( ! is_array( $kept ) || (int) ( $kept['user'] ?? 0 ) !== (int) $connection['user_id'] || (string) ( $kept['client_id'] ?? '' ) !== (string) $connection['client_id'] ) {
			return '';
		}

		return (string) ( $kept['name'] ?? '' );
	}

	public static function clean_name( string $name ): string {
		return trim( mb_substr( sanitize_text_field( $name ), 0, self::NAME_LENGTH ) );
	}

	public static function rename( int $id, string $name ): ?array {
		$part       = Evo_Support_MCP_Server::part();
		$connection = $part && $id > 0 ? $part->connection( $id ) : null;
		if ( ! $connection || Evo_Support_MCP_Server::ID !== $connection['server'] ) {
			return null;
		}

		$names = array();
		foreach ( (array) get_option( self::NAMES, array() ) as $kept => $entry ) {
			if ( (int) $kept !== $id && null !== self::find( (int) $kept ) ) {
				$names[ (int) $kept ] = $entry;
			}
		}

		$name = self::clean_name( $name );
		if ( '' !== $name ) {
			$names[ $id ] = array(
				'name'      => $name,
				'user'      => (int) $connection['user_id'],
				'client_id' => (string) $connection['client_id'],
			);
		}

		if ( $names ) {
			update_option( self::NAMES, $names, false );
		} else {
			delete_option( self::NAMES );
		}

		return self::find( $id );
	}

	private static function forget_names(): void {
		$names = (array) get_option( self::NAMES, array() );
		$left  = array_filter(
			$names,
			static function ( $id ) {
				return null !== self::find( (int) $id );
			},
			ARRAY_FILTER_USE_KEY
		);

		if ( count( $left ) === count( $names ) ) {
			return;
		}

		if ( $left ) {
			update_option( self::NAMES, $left, false );
		} else {
			delete_option( self::NAMES );
		}
	}

	public static function create( int $user_id, array $abilities, int $by, string $name = '' ) {
		if ( ! self::available() || ! Evo_Support_MCP_Server::endpoint() ) {
			return new WP_Error(
				'evo_support_mcp_unavailable',
				/* translators: %s: a WordPress version, as 6.9 */
				sprintf( __( 'AI agents need WordPress %s or later.', 'evo-support' ), self::NEEDS ),
				array( 'status' => 409 )
			);
		}

		if ( ! Evo_Support_Team::is_member( $user_id ) ) {
			return new WP_Error( 'evo_support_not_member', __( 'An agent signs in as a member of the team. Choose one.', 'evo-support' ), array( 'status' => 400 ) );
		}

		$refused = apply_filters( 'evo_support_mcp_agent_refused', null, $user_id, $abilities );
		if ( is_wp_error( $refused ) ) {
			return $refused;
		}

		$made = Evo_Support_MCP_Server::part()->create_key( Evo_Support_MCP_Server::ID, $user_id, self::clean_abilities( $abilities ), $by );
		if ( is_wp_error( $made ) ) {
			return new WP_Error( 'evo_support_mcp_not_saved', __( 'The agent could not be connected. Try again.', 'evo-support' ), array( 'status' => 500 ) );
		}

		if ( user_can( $by, Evo_Support_Team::MANAGE ) ) {
			self::pass_authorization();
		}

		$agent = '' !== self::clean_name( $name ) ? self::rename( (int) $made['connection']['id'], $name ) : null;

		return array(
			'agent' => $agent ?? self::from_connection( $made['connection'] ),
			'key'   => $made['key'],
		);
	}

	public static function pass_authorization( string $file = '' ): bool {
		global $wp_rewrite;

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';

		$file = '' !== $file ? $file : get_home_path() . '.htaccess';
		if ( is_multisite() || ! got_mod_rewrite() || ! $wp_rewrite->using_mod_rewrite_permalinks() || ! is_file( $file ) || ! wp_is_writable( $file ) ) {
			return false;
		}

		$block = implode( "\n", extract_from_markers( $file, 'WordPress' ) );
		$rules = $wp_rewrite->mod_rewrite_rules();
		if ( '' === trim( $block ) || false !== strpos( $block, 'HTTP_AUTHORIZATION' ) || false === strpos( $rules, 'HTTP_AUTHORIZATION' ) ) {
			return false;
		}

		return insert_with_markers( $file, 'WordPress', explode( "\n", $rules ) );
	}

	public static function delete( int $id ): bool {
		$gone = null !== self::find( $id ) && Evo_Support_MCP_Server::part()->disconnect( $id );
		if ( $gone ) {
			self::forget_names();
		}

		return $gone;
	}

	public static function user_deleted( $user_id ): void {
		self::forget_user( (int) $user_id );
	}

	public static function forget_user( int $user_id ): int {
		$part = Evo_Support_MCP_Server::part();
		if ( ! $part || $user_id <= 0 ) {
			return 0;
		}

		$count = $part->forget( Evo_Support_MCP_Server::ID, $user_id );
		$part->store()->delete(
			'tokens',
			array(
				'kind'    => 'code',
				'server'  => Evo_Support_MCP_Server::ID,
				'user_id' => $user_id,
			)
		);
		do_action( 'evo_support_mcp_user_forgotten', $user_id );
		self::forget_names();

		return $count;
	}

	private static function kept() {
		$part = Evo_Support_MCP_Server::part();
		if ( ! $part || ( $part->store() instanceof WordPlus_SDK_MCP_Server_Table && (int) get_option( WordPlus_SDK_MCP_Server_Table::SCHEMA_OPTION, 0 ) <= 0 ) ) {
			return null;
		}

		return $part;
	}

	private static function holds( int $user_id ): bool {
		$part = self::kept();
		if ( ! $part || $user_id <= 0 ) {
			return false;
		}

		return ! empty( $part->connections( Evo_Support_MCP_Server::ID, $user_id ) ) || null !== $part->store()->find(
			'tokens',
			array(
				'kind'    => 'code',
				'server'  => Evo_Support_MCP_Server::ID,
				'user_id' => $user_id,
			)
		);
	}

	public static function password_set( $password, $user_id, $old = null ): void {
		$user_id = (int) $user_id;
		if ( ! self::holds( $user_id ) ) {
			return;
		}
		if ( $old instanceof WP_User && '' !== (string) $old->user_pass && wp_check_password( (string) $password, (string) $old->user_pass, $user_id ) ) {
			return;
		}

		self::forget_user( $user_id );
	}

	public static function password_reset( $user ): void {
		if ( $user instanceof WP_User && self::holds( (int) $user->ID ) ) {
			self::forget_user( (int) $user->ID );
		}
	}

	public static function profile_updated( $user_id, $old = null, $userdata = array() ): void {
		if ( ! $old instanceof WP_User || ! is_array( $userdata ) || ! isset( $userdata['user_pass'] ) || (string) $old->user_pass === (string) $userdata['user_pass'] ) {
			return;
		}
		if ( self::holds( (int) $user_id ) ) {
			self::forget_user( (int) $user_id );
		}
	}

	private static $changed = array();

	public static function capabilities_changed( $meta_id, $user_id, $meta_key ): void {
		global $wpdb;

		if ( $wpdb->get_blog_prefix() . 'capabilities' === $meta_key && (int) $user_id > 0 ) {
			self::judge_later( (int) $user_id );
		}
	}

	public static function roles_changed( $option ): void {
		global $wpdb;

		if ( $wpdb->get_blog_prefix() . 'user_roles' === $option ) {
			self::judge_later( 0 );
		}
	}

	private static function judge_later( int $user_id ): void {
		if ( empty( self::$changed ) ) {
			add_action( 'shutdown', array( __CLASS__, 'revoke_lost' ) );
		}
		self::$changed[ $user_id ] = true;
	}

	public static function revoke_lost(): int {
		$changed       = self::$changed;
		self::$changed = array();
		$part          = self::kept();
		if ( ! $part || empty( $changed ) ) {
			return 0;
		}

		$held = array();
		foreach ( $part->connections( Evo_Support_MCP_Server::ID ) as $connection ) {
			$held[ (int) $connection['user_id'] ] = true;
		}
		foreach ( $part->store()->select(
			'tokens',
			array(
				'kind'   => 'code',
				'server' => Evo_Support_MCP_Server::ID,
			)
		) as $code ) {
			$held[ (int) $code['user_id'] ] = true;
		}

		$count = 0;
		foreach ( array_keys( isset( $changed[0] ) ? $held : array_intersect_key( $changed, $held ) ) as $user_id ) {
			if ( $user_id > 0 && ! Evo_Support_Team::is_member( (int) $user_id ) ) {
				$count += self::forget_user( (int) $user_id );
			}
		}

		return $count;
	}

	public static function from_key( string $key ): ?array {
		$endpoint   = Evo_Support_MCP_Server::endpoint();
		$connection = $endpoint ? $endpoint->from_key( $key ) : null;

		return $connection ? self::from_connection( $connection ) : null;
	}

	public static function sign_in( array $agent ): void {
		$part       = Evo_Support_MCP_Server::part();
		$connection = $part ? $part->connection( (int) $agent['id'] ) : null;

		if ( $connection ) {
			$part->sign_in( $connection );
		}
	}

	public static function sign_out(): void {
		$part = Evo_Support_MCP_Server::part();
		if ( $part ) {
			$part->sign_out();
		}
	}

	public static function current(): ?array {
		$part       = Evo_Support_MCP_Server::part();
		$connection = $part ? $part->current() : null;

		return $connection && Evo_Support_MCP_Server::ID === $connection['server'] ? self::from_connection( $connection ) : null;
	}

	public static function may( string $ability ): bool {
		$agent = self::current();

		return null === $agent || in_array( $ability, $agent['abilities'], true );
	}

	public static function name_from_client( int $id, array $client ): string {
		$part = Evo_Support_MCP_Server::part();

		return null !== self::find( $id ) && $part ? $part->name_from_client( $id, $client ) : '';
	}

	public static function client_name( array $client ): string {
		Evo_Support_MCP_Server::part();

		return class_exists( 'WordPlus_SDK_MCP_Server' ) ? WordPlus_SDK_MCP_Server::client_name( $client ) : '';
	}

	public static function display_name( array $agent, bool $for_message = false ): string {
		$name = (string) $agent['name'];
		if ( '' === $name ) {
			$name = $for_message ? __( 'AI agent', 'evo-support' ) : __( 'New agent', 'evo-support' );
		}

		/* translators: 1: an AI agent, as Claude, 2: the first name of the team member it signs in as */
		return sprintf( _x( '%1$s, for %2$s', 'An AI agent and the member it works for', 'evo-support' ), $name, self::member_name( (int) $agent['user_id'] ) );
	}

	private static function member_name( int $user_id ): string {
		$member = Evo_Support_Team::first_name( $user_id );
		if ( '' === $member ) {
			$user   = get_userdata( $user_id );
			$member = $user ? (string) $user->display_name : '';
		}

		return $member;
	}

	public static function words( array $abilities ): string {
		$names = array(
			'read'      => __( 'reads', 'evo-support' ),
			'draft'     => __( 'writes drafts', 'evo-support' ),
			'reply'     => __( 'replies', 'evo-support' ),
			'assign'    => __( 'assigns and closes', 'evo-support' ),
			'knowledge' => __( 'changes the knowledge base', 'evo-support' ),
		);
		foreach ( self::more() as $name => $about ) {
			$names[ $name ] = $about['words'];
		}

		$list = array();
		foreach ( self::clean_abilities( $abilities ) as $ability ) {
			$list[] = $names[ $ability ];
		}

		if ( count( $list ) < 2 ) {
			return (string) ( $list[0] ?? '' );
		}

		$last = array_pop( $list );

		/* translators: 1: things an AI agent may do, each but the last, 2: the last of them */
		return sprintf( _x( '%1$s and %2$s', 'A list: all but the last, and the last', 'evo-support' ), implode( _x( ', ', 'Between the items of a list', 'evo-support' ), $list ), $last );
	}

	public static function label( string $ability ): string {
		$labels = array(
			'read'      => __( 'Read chats', 'evo-support' ),
			'draft'     => __( 'Write drafts', 'evo-support' ),
			'reply'     => __( 'Reply', 'evo-support' ),
			'assign'    => __( 'Assign and close', 'evo-support' ),
			'knowledge' => __( 'Change the knowledge base', 'evo-support' ),
		);
		foreach ( self::more() as $name => $about ) {
			$labels[ $name ] = $about['label'];
		}

		return $labels[ $ability ] ?? $ability;
	}

	public static function detail( array $agent, ?int $now = null ): string {
		$now       = $now ?? time();
		$connected = self::when( (int) ( Evo_Support_Time::ms( $agent['created_at'] ) / 1000 ), $now );
		$used      = (int) ( Evo_Support_Time::ms( $agent['used_at'] ) / 1000 );

		if ( 'app' === ( $agent['kind'] ?? 'key' ) ) {
			$by = Evo_Support_Team::first_name( (int) $agent['created_by'] );
			if ( '' === $by ) {
				$user = get_userdata( (int) $agent['created_by'] );
				$by   = $user ? (string) $user->display_name : '';
			}

			if ( $used <= 0 ) {
				/* translators: 1: the team member who allowed an app, 2: when, as "2 days ago" or "just now" */
				return sprintf( _x( 'Allowed by %1$s %2$s, not used yet', 'An app connected with OAuth', 'evo-support' ), $by, $connected );
			}

			/* translators: 1: the team member who allowed an app, 2: when, as "2 days ago", 3: when it was last used, as "today" */
			return sprintf( _x( 'Allowed by %1$s %2$s, last used %3$s', 'An app connected with OAuth', 'evo-support' ), $by, $connected, self::when( $used, $now ) );
		}

		if ( $used <= 0 ) {
			/* translators: %s: when, as "2 days ago" or "just now" */
			return sprintf( _x( 'Connected %s, not used yet', 'An AI agent', 'evo-support' ), $connected );
		}

		/* translators: 1: when it was connected, as "2 days ago", 2: when it was last used, as "today" */
		return sprintf( _x( 'Connected %1$s, last used %2$s', 'An AI agent', 'evo-support' ), $connected, self::when( $used, $now ) );
	}

	public static function when( int $time, int $now ): string {
		if ( $now - $time < 5 * MINUTE_IN_SECONDS ) {
			return _x( 'just now', 'When an AI agent was connected or used', 'evo-support' );
		}

		$zone = wp_timezone();
		$then = ( new DateTimeImmutable( '@' . $time ) )->setTimezone( $zone )->setTime( 0, 0 );
		$day  = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( $zone )->setTime( 0, 0 );
		$days = (int) $then->diff( $day )->days;

		if ( 0 === $days ) {
			return _x( 'today', 'When an AI agent was connected or used', 'evo-support' );
		}
		if ( 1 === $days ) {
			return _x( 'yesterday', 'When an AI agent was connected or used', 'evo-support' );
		}
		if ( $days < 7 ) {
			/* translators: %d: a number of days */
			return sprintf( _n( '%d day ago', '%d days ago', $days, 'evo-support' ), $days );
		}
		if ( $days < 14 ) {
			return _x( 'last week', 'When an AI agent was connected or used', 'evo-support' );
		}
		if ( $days < 60 ) {
			$weeks = (int) floor( $days / 7 );
			/* translators: %d: a number of weeks */
			return sprintf( _n( '%d week ago', '%d weeks ago', $weeks, 'evo-support' ), $weeks );
		}

		/* translators: %s: a date */
		return sprintf( _x( 'on %s', 'When an AI agent was connected or used: a date', 'evo-support' ), wp_date( 'j F Y', $time ) );
	}

	public static function present( array $agent ): array {
		$app  = 'app' === ( $agent['kind'] ?? 'key' );
		$name = (string) $agent['name'];

		return array(
			'id'        => (string) $agent['id'],
			'kind'      => $app ? 'app' : 'key',
			'name'      => '' !== $name ? $name : __( 'New agent', 'evo-support' ),
			'member'    => self::member_name( (int) $agent['user_id'] ),
			'label'     => (string) ( $agent['given_name'] ?? '' ),
			'app'       => (string) ( $agent['own_name'] ?? $agent['name'] ),
			'detail'    => self::detail( $agent ),
			'from'      => $app ? self::host( $agent ) : '',
			'abilities' => $agent['abilities'],
			'user'      => (int) $agent['user_id'],
		);
	}

	private static function host( array $agent ): string {
		$part   = Evo_Support_MCP_Server::part();
		$client = $part && '' !== (string) $agent['client_id'] ? $part->oauth()->clients()->get( (string) $agent['client_id'] ) : null;

		return is_array( $client ) ? $part->oauth()->clients()->host( $client ) : '';
	}

	public static function admin_data( $data, $screen ): array {
		$data = (array) $data;

		if ( 'settings' === $screen && current_user_can( Evo_Support_Team::CAPABILITY ) ) {
			$data['agents'] = self::overview();
		}

		if ( 'profile' === $screen && current_user_can( Evo_Support_Team::CAPABILITY ) ) {
			$data['agents'] = self::overview( true );
		}

		return $data;
	}

	public static function overview( bool $own = false ): array {
		$mine = $own || ! current_user_can( Evo_Support_Team::MANAGE ) ? get_current_user_id() : 0;

		$ai    = class_exists( 'Evo_Support_AI' ) && Evo_Support_AI::available() ? Evo_Support_AI::ai() : null;
		$logos = array();
		foreach ( array( 'openai', 'gemini' ) as $provider ) {
			$logos[ $provider ] = $ai && method_exists( $ai, 'logo' ) ? (string) $ai->logo( $provider ) : '';
		}

		return array(
			'address'   => Evo_Support_MCP_Server::address(),
			'supported' => self::available(),
			'list'      => array_map( array( __CLASS__, 'present' ), self::all( $mine ) ),
			'logos'     => $logos,
		);
	}

	public static function routes( string $ns ): void {
		$name = array(
			'type'              => 'string',
			'maxLength'         => 200,
			'default'           => '',
			'validate_callback' => 'rest_validate_request_arg',
		);

		register_rest_route(
			$ns,
			'/agents',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_list' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_create' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
					'args'                => array(
						'user'      => array(
							'type'              => 'integer',
							'minimum'           => 0,
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => 'absint',
						),
						'abilities' => array(
							'type'              => 'array',
							'items'             => array(
								'type' => 'string',
								'enum' => self::abilities(),
							),
							'default'           => array(),
							'validate_callback' => 'rest_validate_request_arg',
						),
						'name'      => $name,
					),
				),
			)
		);

		register_rest_route(
			$ns,
			'/agents/(?P<id>[\w-]+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_rename' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
					'args'                => array( 'name' => $name ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_delete' ),
					'permission_callback' => array( 'Evo_Support_Rest', 'is_team' ),
				),
			)
		);
	}

	public static function rest_list( $request = null ): WP_REST_Response {
		$own = $request instanceof WP_REST_Request && rest_sanitize_boolean( $request->get_param( 'own' ) );

		return self::response( self::overview( $own ) );
	}

	public static function rest_create( WP_REST_Request $request ) {
		$me   = get_current_user_id();
		$user = (int) $request->get_param( 'user' );
		$user = $user > 0 ? $user : $me;

		if ( $user !== $me && ! ( current_user_can( Evo_Support_Team::MANAGE ) && current_user_can( 'edit_user', $user ) ) ) {
			return new WP_Error( 'evo_support_mcp_not_yours', __( 'You may connect an agent only for yourself.', 'evo-support' ), array( 'status' => 403 ) );
		}

		$created = self::create( $user, (array) $request->get_param( 'abilities' ), $me, (string) $request->get_param( 'name' ) );
		if ( is_wp_error( $created ) ) {
			return $created;
		}

		return self::response(
			array(
				'agent'   => self::present( $created['agent'] ),
				'key'     => $created['key'],
				'address' => Evo_Support_MCP_Server::address(),
			)
		);
	}

	public static function rest_rename( WP_REST_Request $request ) {
		$agent = self::find( absint( $request['id'] ) );

		if ( ! $agent || ( (int) $agent['user_id'] !== get_current_user_id() && ! current_user_can( Evo_Support_Team::MANAGE ) ) ) {
			return new WP_Error( 'evo_support_mcp_no_agent', __( 'This agent is not connected.', 'evo-support' ), array( 'status' => 404 ) );
		}

		$renamed = self::rename( (int) $agent['id'], (string) $request->get_param( 'name' ) );

		return self::response( array( 'agent' => self::present( $renamed ?? $agent ) ) );
	}

	public static function rest_delete( WP_REST_Request $request ) {
		$agent = self::find( absint( $request['id'] ) );

		if ( ! $agent || ( (int) $agent['user_id'] !== get_current_user_id() && ! current_user_can( Evo_Support_Team::MANAGE ) ) ) {
			return new WP_Error( 'evo_support_mcp_no_agent', __( 'This agent is not connected.', 'evo-support' ), array( 'status' => 404 ) );
		}

		self::delete( (int) $agent['id'] );

		return self::response(
			array(
				'ok' => true,
				'id' => (string) $agent['id'],
			)
		);
	}

	public static function clean_abilities( array $abilities ): array {
		$abilities = array_map( 'strval', array_filter( $abilities, 'is_scalar' ) );

		return array_values( array_intersect( self::abilities(), $abilities ) );
	}

	private static function response( array $data ): WP_REST_Response {
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store, private' );

		return $response;
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_MCP_Agents', 'init' ) );
add_action( 'evo_support_install', array( 'Evo_Support_MCP_Agents', 'install' ) );
add_action( 'evo_support_uninstall', array( 'Evo_Support_MCP_Agents', 'uninstall' ) );
