<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Schema {

	const SCHEMA = 36;

	const DRAFTS = 36;

	const AI_ANSWERED = 35;

	const COPIES_OFF = 34;

	const AGENT_DRAFTS = 33;

	const PRODUCT_NAME = 25;

	const FORMS_PART = 24;

	const MAIL_HALVES = 22;

	const MAIL_ADDRESSES = 21;

	const KB_UNIVERSAL = 20;

	const EMAIL_MOVED = 13;

	const VISITS_MOVED = 18;

	const PRODUCT_ID = 19;

	const LIMITS = 'limits';

	const GUESTS_SHARED = 17;

	const PERSON = 'person';

	const ONCE = array(
		'client_once' => 'conversation,client_id',
		'event_once'  => 'event_id',
	);

	const STARTED = 'started';

	const STARTED_BY = 'visitor,client_id';

	const OPTION = 'evo_support_db';

	const CHECKED = 'evo_support_db_checked';

	const SLICE      = 5000;
	const SLICES_FOR = 5;

	const STEP_COLUMNS = array(
		16 => array(
			'visitors'  => array( 'email_hash' ),
			'blocks'    => array( 'email_hash', 'ip_hash' ),
			'files'     => array( 'file_key' ),
			'held_mail' => array( 'address_hash' ),
		),
		18 => array(
			'visits' => array( 'invite' ),
		),
		21 => array(
			'conversations' => array( 'mail_address' ),
		),
		24 => array(
			'conversations' => array( 'tags' ),
		),
		28 => array(
			'visitors' => array( 'user_agent' ),
		),
		29 => array(
			'visitors' => array( 'here_at', 'room_at' ),
		),
		32 => array(
			'counters' => array( 'value' ),
		),
		33 => array(
			'agent_drafts' => array( 'by_name' ),
		),
		35 => array(
			'conversations' => array( 'ai_answered' ),
		),
	);

	private static $missing = null;

	private static $missing_of = '';

	const TABLES = array( 'visitors', 'conversations', 'messages', 'reactions', 'reads', 'events', 'files', 'visits', 'blocks', 'mcp_servers', 'tool_calls', 'held_mail', 'counters', 'agent_drafts', 'drafts' );

	const COUNTERS = 32;

	public static function counters(): string {
		static $made = array();

		$table = self::table( 'counters' );
		if ( empty( $made[ $table ] ) && ! self::exists( $table ) ) {
			global $wpdb;

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( self::counters_sql( $table, $wpdb->get_charset_collate() ) );
		}
		$made[ $table ] = true;

		return $table;
	}

	private static function counters_sql( string $table, string $charset ): string {
		return "CREATE TABLE {$table} (
  name varchar(64) NOT NULL DEFAULT '',
  value bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (name)
) {$charset};";
	}

	public static function drafts(): string {
		static $made = array();

		$table = self::table( Evo_Support_Drafts::TABLE );
		$at    = (int) get_option( self::OPTION, 0 );
		if ( empty( $made[ $table ] ) && $at > 0 && $at < self::DRAFTS && ! self::exists( $table ) ) {
			global $wpdb;

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( self::drafts_sql( $table, $wpdb->get_charset_collate() ) );
		}
		$made[ $table ] = true;

		return $table;
	}

	private static function drafts_sql( string $table, string $charset ): string {
		return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  conversation bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  mode varchar(8) NOT NULL DEFAULT 'reply',
  reply varchar(64) NOT NULL DEFAULT '',
  body longtext NOT NULL,
  updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  UNIQUE KEY conversation_user (conversation,user_id),
  KEY user_id (user_id)
) {$charset};";
	}

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'maybe_install' ), 1 );
	}

	public static function table( string $name ): string {
		global $wpdb;

		return $wpdb->prefix . 'evo_support_' . $name;
	}

	public static function in_slices( callable $slice, ?float $for = null ): int {
		$until = microtime( true ) + ( $for ?? self::SLICES_FOR );
		$gone  = 0;
		do {
			$done  = (int) $slice( self::SLICE );
			$gone += max( 0, $done );
		} while ( $done >= self::SLICE && microtime( true ) < $until );

		return $gone;
	}

	public static function maybe_install(): void {
		$older = (int) get_option( self::OPTION, 0 ) < self::SCHEMA;

		if ( ( ! $older && self::verified() ) || ! Evo_Support_Install::in_place() || Evo_Support_Install::waits() ) {
			return;
		}

		$locked = self::lock();
		if ( false === $locked ) {
			return;
		}

		try {
			if ( $older ) {
				if ( self::stored_version() >= self::SCHEMA ) {
					return;
				}
				self::install();
				return;
			}

			if ( ! get_transient( self::CHECKED ) ) {
				set_transient( self::CHECKED, 1, HOUR_IN_SECONDS );
				$from = (int) min( array_keys( (array) self::$missing ) ) - 1;
				self::note( sprintf( 'Evo Support: the tables say version %d but lack the columns of step %d, so the steps from %d run again.', (int) get_option( self::OPTION, 0 ), $from + 1, $from + 1 ) );
				self::install( $from );
				self::$missing = null;
				if ( self::verified() ) {
					delete_transient( self::CHECKED );
				}
			}
		} finally {
			if ( true === $locked ) {
				self::unlock();
			}
		}
	}

	public static function lock_name(): string {
		global $wpdb;

		return 'evo_support_tables_' . md5( ( defined( 'DB_NAME' ) ? DB_NAME : '' ) . '|' . $wpdb->prefix );
	}

	private static function lock(): ?bool {
		global $wpdb;

		$got = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 0 )', self::lock_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( null === $got ) {
			return null;
		}

		return '1' === (string) $got;
	}

	private static function unlock(): void {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', self::lock_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	private static function stored_version(): int {
		return (int) Evo_Support_Install::fresh_option( self::OPTION, 0 );
	}

	public static function verified(): bool {
		if ( (int) get_option( self::CHECKED, 0 ) === self::SCHEMA ) {
			return true;
		}

		global $wpdb;

		if ( null === self::$missing || self::$missing_of !== $wpdb->prefix ) {
			self::$missing    = self::missing_columns();
			self::$missing_of = $wpdb->prefix;
			if ( empty( self::$missing ) && (int) get_option( self::OPTION, 0 ) >= self::SCHEMA ) {
				update_option( self::CHECKED, self::SCHEMA, true );
			}
		}

		return empty( self::$missing );
	}

	public static function has_step( int $step ): bool {
		if ( self::verified() ) {
			return true;
		}

		foreach ( array_keys( (array) self::$missing ) as $missing ) {
			if ( $missing <= $step ) {
				return false;
			}
		}

		return true;
	}

	public static function note( string $what ): void {
		global $wpdb;

		$quiet = $wpdb->suppress_errors( false );
		$shown = $wpdb->hide_errors();
		$wpdb->print_error( $what );
		$wpdb->show_errors( $shown );
		$wpdb->suppress_errors( $quiet );
	}

	public static function forget_check(): void {
		self::$missing = null;
	}

	private static function missing_columns(): array {
		global $wpdb;

		$missing = array();
		foreach ( self::STEP_COLUMNS as $step => $tables ) {
			foreach ( $tables as $name => $columns ) {
				$table = self::table( $name );
				$have  = (array) $wpdb->get_col( $wpdb->prepare( "SHOW COLUMNS FROM %i", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				foreach ( empty( $have ) ? array() : array_diff( $columns, $have ) as $column ) {
					$missing[ $step ][] = $name . '.' . $column;
				}
			}
		}

		return $missing;
	}

	public static function install( ?int $from = null ): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$was   = null === $from ? (int) get_option( self::OPTION, 0 ) : max( 1, $from );
		$fresh = 0 === $was;

		$visitors      = self::table( 'visitors' );
		$conversations = self::table( 'conversations' );
		$messages      = self::table( 'messages' );
		$reactions     = self::table( 'reactions' );
		$reads         = self::table( 'reads' );
		$events        = self::table( 'events' );
		$files         = self::table( 'files' );
		$visits        = self::table( 'visits' );
		$blocks        = self::table( 'blocks' );
		$mcp_servers   = self::table( 'mcp_servers' );
		$tool_calls    = self::table( 'tool_calls' );
		$held_mail     = self::table( 'held_mail' );
		$agent_drafts  = self::table( Evo_Support_Agent_Drafts::TABLE );

		if ( self::exists( $visitors ) && ! self::has_index( $visitors, self::PERSON ) ) {
			Evo_Support_Visitors::merge_duplicates();
		}

		if ( self::exists( $messages ) && ! self::has_every_key( $messages ) ) {
			self::none_is_null( $messages );
		}

		foreach ( array( array( $visitors, 'email', 100 ), array( $blocks, 'email', 100 ), array( $blocks, 'ip', 64 ), array( $held_mail, 'address', 100 ) ) as $index ) {
			self::index_on_start( $index[0], $index[1], $index[2] );
		}

		dbDelta(
			array(
				"CREATE TABLE {$visitors} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  visitor_id bigint(20) NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(190) NOT NULL DEFAULT '',
  email varchar(512) NOT NULL DEFAULT '',
  email_hash char(32) NOT NULL DEFAULT '',
  email_state varchar(20) NOT NULL DEFAULT '',
  ip varchar(255) NOT NULL DEFAULT '',
  country char(2) NOT NULL DEFAULT '',
  city varchar(255) NOT NULL DEFAULT '',
  device varchar(20) NOT NULL DEFAULT '',
  browser varchar(60) NOT NULL DEFAULT '',
  os varchar(60) NOT NULL DEFAULT '',
  user_agent varchar(512) NOT NULL DEFAULT '',
  language varchar(20) NOT NULL DEFAULT '',
  timezone varchar(60) NOT NULL DEFAULT '',
  referrer varchar(512) NOT NULL DEFAULT '',
  website varchar(64) NOT NULL DEFAULT '',
  identity varchar(10) NOT NULL DEFAULT '',
  visits int(10) unsigned NOT NULL DEFAULT 1,
  first_seen datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  last_seen datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  here_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  room_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  UNIQUE KEY person (visitor_id,user_id),
  KEY user_id (user_id),
  KEY email (email(100)),
  KEY email_hash (email_hash),
  KEY last_seen (last_seen),
  KEY here_at (here_at)
) {$charset};",
				"CREATE TABLE {$conversations} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  visitor bigint(20) unsigned NOT NULL DEFAULT 0,
  status varchar(10) NOT NULL DEFAULT 'open',
  assigned bigint(20) unsigned NOT NULL DEFAULT 0,
  waiting varchar(10) NOT NULL DEFAULT 'team',
  channel varchar(10) NOT NULL DEFAULT 'chat',
  subject varchar(1024) NOT NULL DEFAULT '',
  secret char(32) NOT NULL DEFAULT '',
  client_id varchar(64) DEFAULT NULL,
  page_url varchar(500) NOT NULL DEFAULT '',
  page_title varchar(255) NOT NULL DEFAULT '',
  last_message bigint(20) unsigned NOT NULL DEFAULT 0,
  visitor_read bigint(20) unsigned NOT NULL DEFAULT 0,
  rating varchar(10) NOT NULL DEFAULT '',
  rating_text text NOT NULL,
  asked_at datetime DEFAULT NULL,
  department bigint(20) unsigned NOT NULL DEFAULT 0,
  website varchar(64) NOT NULL DEFAULT '',
  moves tinyint(3) unsigned NOT NULL DEFAULT 0,
  assistant bigint(20) unsigned NOT NULL DEFAULT 0,
  kind varchar(10) NOT NULL DEFAULT 'chat',
  source varchar(10) NOT NULL DEFAULT 'chat',
  source_key varchar(64) NOT NULL DEFAULT '',
  number bigint(20) unsigned NOT NULL DEFAULT 0,
  priority tinyint(3) unsigned NOT NULL DEFAULT 0,
  mail_address smallint(5) unsigned NOT NULL DEFAULT 0,
  tags varchar(1000) NOT NULL DEFAULT '',
  due_at datetime DEFAULT NULL,
  snoozed_until datetime DEFAULT NULL,
  ticket_at datetime DEFAULT NULL,
  waiting_since datetime DEFAULT NULL,
  overdue_at datetime DEFAULT NULL,
  reminded_at datetime DEFAULT NULL,
  bot_answers int(10) unsigned NOT NULL DEFAULT 0,
  bot_cost decimal(12,6) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  closed_at datetime DEFAULT NULL,
  closed_by bigint(20) unsigned NOT NULL DEFAULT 0,
  ai_answered tinyint(1) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY started (visitor,client_id),
  KEY visitor (visitor),
  KEY status_updated (status,updated_at),
  KEY status_department (status,department),
  KEY status_website (status,website),
  KEY assigned (assigned),
  KEY kind_status (kind,status,updated_at),
  KEY number (number),
  KEY due_at (due_at),
  KEY snoozed_until (snoozed_until)
) {$charset};",
				"CREATE TABLE {$messages} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  conversation bigint(20) unsigned NOT NULL DEFAULT 0,
  author_type varchar(10) NOT NULL DEFAULT 'visitor',
  author bigint(20) NOT NULL DEFAULT 0,
  kind varchar(10) NOT NULL DEFAULT 'text',
  text longtext NOT NULL,
  meta longtext NOT NULL,
  client_id varchar(64) DEFAULT NULL,
  event_id varchar(64) DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  edited_at datetime DEFAULT NULL,
  deleted_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY client_once (conversation,client_id),
  UNIQUE KEY event_once (event_id),
  KEY conversation (conversation,id),
  KEY kind_author (kind,author_type,conversation)
) {$charset};",
				"CREATE TABLE {$reactions} (
  message bigint(20) unsigned NOT NULL DEFAULT 0,
  who varchar(24) NOT NULL DEFAULT '',
  emoji varchar(32) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (message,who,emoji)
) {$charset};",
				"CREATE TABLE {$reads} (
  conversation bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  message bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (conversation,user_id)
) {$charset};",
				"CREATE TABLE {$events} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  room varchar(40) NOT NULL DEFAULT '',
  type varchar(20) NOT NULL DEFAULT '',
  payload longtext NOT NULL,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY room (room,id),
  KEY created_at (created_at)
) {$charset};",
				"CREATE TABLE {$files} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  conversation bigint(20) unsigned NOT NULL DEFAULT 0,
  message bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(512) NOT NULL DEFAULT '',
  file_key varchar(255) NOT NULL DEFAULT '',
  mime varchar(100) NOT NULL DEFAULT '',
  size bigint(20) unsigned NOT NULL DEFAULT 0,
  path varchar(255) NOT NULL DEFAULT '',
  thumb varchar(255) NOT NULL DEFAULT '',
  width int(10) unsigned NOT NULL DEFAULT 0,
  height int(10) unsigned NOT NULL DEFAULT 0,
  who varchar(24) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY conversation (conversation),
  KEY message (message)
) {$charset};",
				"CREATE TABLE {$visits} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  visitor bigint(20) unsigned NOT NULL DEFAULT 0,
  url varchar(500) NOT NULL DEFAULT '',
  title varchar(255) NOT NULL DEFAULT '',
  kind varchar(20) NOT NULL DEFAULT '',
  pages longtext NOT NULL,
  count int(10) unsigned NOT NULL DEFAULT 0,
  source varchar(20) NOT NULL DEFAULT '',
  referrer varchar(190) NOT NULL DEFAULT '',
  invite longtext NOT NULL,
  started_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  page_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  last_seen datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY visitor (visitor,id),
  KEY last_seen (last_seen)
) {$charset};",
				"CREATE TABLE {$blocks} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  visitor bigint(20) unsigned NOT NULL DEFAULT 0,
  visitor_id bigint(20) NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  email varchar(512) NOT NULL DEFAULT '',
  email_hash char(32) NOT NULL DEFAULT '',
  ip varchar(255) NOT NULL DEFAULT '',
  ip_hash char(32) NOT NULL DEFAULT '',
  ip_until datetime DEFAULT NULL,
  reason text NOT NULL,
  blocked_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  UNIQUE KEY visitor (visitor),
  KEY visitor_id (visitor_id),
  KEY user_id (user_id),
  KEY email (email(100)),
  KEY email_hash (email_hash),
  KEY ip (ip(64)),
  KEY ip_hash (ip_hash)
) {$charset};",
				"CREATE TABLE {$mcp_servers} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(190) NOT NULL DEFAULT '',
  url varchar(500) NOT NULL DEFAULT '',
  auth varchar(10) NOT NULL DEFAULT 'none',
  header varchar(100) NOT NULL DEFAULT '',
  network varchar(10) NOT NULL DEFAULT '',
  tools longtext NOT NULL,
  limits longtext NOT NULL,
  info text NOT NULL,
  state varchar(12) NOT NULL DEFAULT 'working',
  said varchar(255) NOT NULL DEFAULT '',
  checked_at datetime DEFAULT NULL,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id)
) {$charset};",
				"CREATE TABLE {$tool_calls} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  conversation_id bigint(20) unsigned NOT NULL DEFAULT 0,
  message_id bigint(20) unsigned NOT NULL DEFAULT 0,
  assistant_id bigint(20) unsigned NOT NULL DEFAULT 0,
  server_id bigint(20) unsigned NOT NULL DEFAULT 0,
  tool varchar(128) NOT NULL DEFAULT '',
  input longtext NOT NULL,
  result longtext NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'ran',
  error varchar(255) NOT NULL DEFAULT '',
  ms int(10) unsigned NOT NULL DEFAULT 0,
  decided_by bigint(20) unsigned NOT NULL DEFAULT 0,
  decided_at datetime DEFAULT NULL,
  note text NOT NULL,
  meta longtext NOT NULL,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY conversation (conversation_id,id),
  KEY server_time (server_id,created_at),
  KEY status (status,created_at)
) {$charset};",
				"CREATE TABLE {$held_mail} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  mid char(40) NOT NULL DEFAULT '',
  message_id varchar(255) NOT NULL DEFAULT '',
  address varchar(512) NOT NULL DEFAULT '',
  address_hash char(32) NOT NULL DEFAULT '',
  name varchar(512) NOT NULL DEFAULT '',
  subject varchar(1024) NOT NULL DEFAULT '',
  text longtext NOT NULL,
  meta longtext NOT NULL,
  why varchar(10) NOT NULL DEFAULT '',
  sent_at datetime DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  UNIQUE KEY mid (mid),
  KEY address (address(100)),
  KEY address_hash (address_hash),
  KEY created_at (created_at)
) {$charset};",
				self::counters_sql( self::table( 'counters' ), $charset ),
				"CREATE TABLE {$agent_drafts} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  conversation bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  agent bigint(20) unsigned NOT NULL DEFAULT 0,
  by_name varchar(190) NOT NULL DEFAULT '',
  text longtext NOT NULL,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  UNIQUE KEY conversation (conversation)
) {$charset};",
				self::drafts_sql( self::table( Evo_Support_Drafts::TABLE ), $charset ),
			)
		);

		Evo_Support_Browsing::sdk()->install();

		self::steps( $was );

		Evo_Support_Limits::install();
		$limits = self::table( self::LIMITS );
		$moved  = ! self::exists( $limits ) || Evo_Support_Limits::adopt( $limits );

		if ( $moved && self::one_row_a_person( $visitors ) && self::each_message_once( $messages ) && self::unique_key( $conversations, self::STARTED, self::STARTED_BY ) ) {
			update_option( self::OPTION, self::SCHEMA, true );
		}

		do_action( 'evo_support_install' );

		if ( $was < self::KB_UNIVERSAL && class_exists( 'Evo_Support_Knowledge_Bases' ) ) {
			Evo_Support_Knowledge_Bases::upgrade();
		}

		Evo_Support_Departments::install( $fresh );
	}

	public static function steps( int $was ): void {
		if ( $was > 0 && $was < self::EMAIL_MOVED ) {
			Evo_Support_Store_Mail::upgrade();
		}

		if ( $was < self::GUESTS_SHARED ) {
			Evo_Support_Visitors::move_to_registry();
		} else {
			Evo_Support_Visitors::make_registry_tables();
		}

		if ( $was > 0 && $was < self::VISITS_MOVED ) {
			Evo_Support_Browsing::adopt_visits();
		}

		if ( $was > 0 && $was < self::PRODUCT_NAME ) {
			Evo_Support_Cloud::adopt_product_id();
		}

		if ( $was > 0 && $was < self::MAIL_ADDRESSES ) {
			Evo_Support_Addresses::upgrade();
		}

		if ( $was > 0 && $was < self::MAIL_HALVES ) {
			Evo_Support_Addresses::upgrade_halves();
		}

		if ( $was < self::FORMS_PART ) {
			Evo_Support_Forms_Part::move( $was > 0 );
		}

		if ( $was > 0 && $was < 29 ) {
			global $wpdb;
			$visitors = self::table( 'visitors' );
			if ( in_array( 'left_at', (array) $wpdb->get_col( $wpdb->prepare( "SHOW COLUMNS FROM %i", $visitors ) ), true ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( $wpdb->prepare( "ALTER TABLE %i DROP COLUMN left_at", $visitors ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			}
		}

		if ( $was > 0 && $was < 30 ) {
			Evo_Support_Store_Mail::on_by_default();
		}

		if ( $was > 0 && $was < self::COUNTERS ) {
			Evo_Support_Tickets::adopt_number();
		}

		if ( $was > 0 && $was < self::COPIES_OFF ) {
			Evo_Support_Forms_Part::copies_off();
		}

		if ( $was > 0 && $was < self::AI_ANSWERED ) {
			Evo_Support_Tickets::fill_ai_answered();

			global $wpdb;
			$conversations = self::table( 'conversations' );
			if ( self::has_index( $conversations, 'secret' ) ) {
				$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP INDEX secret', $conversations ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			}
		}
	}

	public static function ai_column(): void {
		if ( self::has_step( self::AI_ANSWERED ) ) {
			return;
		}

		global $wpdb;

		$conversations = self::table( 'conversations' );
		$have          = (array) $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $conversations, 'ai_answered' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( empty( $have ) && self::exists( $conversations ) ) {
			$quiet = $wpdb->suppress_errors( true );
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN ai_answered tinyint(1) unsigned NOT NULL DEFAULT 0', $conversations ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->suppress_errors( $quiet );
		}

		if ( is_array( self::$missing ) ) {
			unset( self::$missing[ self::AI_ANSWERED ] );
		}
	}

	private static function one_row_a_person( string $table ): bool {
		global $wpdb;

		if ( ! self::has_index( $table, self::PERSON ) ) {
			Evo_Support_Visitors::merge_duplicates();
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD UNIQUE KEY %i (visitor_id,user_id)', $table, self::PERSON ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}

		if ( ! self::has_index( $table, self::PERSON ) ) {
			return false;
		}

		if ( self::has_index( $table, 'visitor_id' ) ) {
			$wpdb->query( $wpdb->prepare( "ALTER TABLE %i DROP INDEX visitor_id", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}

		return true;
	}

	private static function index_on_start( string $table, string $column, int $length ): void {
		global $wpdb;

		if ( ! self::exists( $table ) ) {
			return;
		}

		$index = $wpdb->get_row( $wpdb->prepare( "SHOW INDEX FROM %i WHERE Key_name = %s", $table, $column ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( ! $index || null !== $index['Sub_part'] ) {
			return;
		}

		$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP INDEX %i, ADD KEY %i (%i(%d))', $table, $column, $column, $column, $length ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	}

	private static function none_is_null( string $table ): void {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( $wpdb->prepare( "ALTER TABLE %i MODIFY client_id varchar(64) DEFAULT NULL, MODIFY event_id varchar(64) DEFAULT NULL", $table ) );
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET client_id = NULL WHERE client_id = ''", $table ) );
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET event_id = NULL WHERE event_id = ''", $table ) );
		// phpcs:enable

		foreach ( self::ONCE as $columns ) {
			self::leave_twins( $table, $columns );
		}
	}

	private static function leave_twins( string $table, string $columns ): void {
		global $wpdb;

		$parts = explode( ',', $columns );
		$id    = (string) array_pop( $parts );
		$in    = (string) reset( $parts );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( '' === $in ) {
			$twins = $wpdb->get_results( $wpdb->prepare( 'SELECT %i, MIN(id) AS first FROM %i WHERE %i IS NOT NULL GROUP BY %i HAVING COUNT(*) > 1', $id, $table, $id, $id ), ARRAY_A );
		} else {
			$twins = $wpdb->get_results( $wpdb->prepare( 'SELECT %i, %i, MIN(id) AS first FROM %i WHERE %i IS NOT NULL GROUP BY %i, %i HAVING COUNT(*) > 1', $in, $id, $table, $id, $in, $id ), ARRAY_A );
		}
		foreach ( (array) $twins as $twin ) {
			if ( '' === $in ) {
				$wpdb->query( $wpdb->prepare( 'UPDATE %i SET %i = NULL WHERE %i = %s AND id > %d', $table, $id, $id, (string) $twin[ $id ], (int) $twin['first'] ) );
			} else {
				$wpdb->query( $wpdb->prepare( 'UPDATE %i SET %i = NULL WHERE %i = %s AND id > %d AND %i = %d', $table, $id, $id, (string) $twin[ $id ], (int) $twin['first'], $in, (int) $twin[ $in ] ) );
			}
		}
		// phpcs:enable
	}

	private static function unique_key( string $table, string $key, string $columns ): bool {
		global $wpdb;

		if ( ! self::has_index( $table, $key ) ) {
			self::leave_twins( $table, $columns );
			$names = explode( ',', $columns );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			if ( 1 === count( $names ) ) {
				$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD UNIQUE KEY %i (%i)', $table, $key, $names[0] ) );
			} else {
				$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD UNIQUE KEY %i (%i,%i)', $table, $key, $names[0], $names[1] ) );
			}
			// phpcs:enable
		}

		return self::has_index( $table, $key );
	}

	private static function each_message_once( string $table ): bool {
		global $wpdb;

		foreach ( self::ONCE as $key => $columns ) {
			if ( ! self::unique_key( $table, $key, $columns ) ) {
				return false;
			}
		}

		foreach ( array( 'client_id', 'event_id' ) as $index ) {
			if ( self::has_index( $table, $index ) ) {
				$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP INDEX %i', $table, $index ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			}
		}

		return true;
	}

	private static function has_every_key( string $table ): bool {
		foreach ( array_keys( self::ONCE ) as $key ) {
			if ( ! self::has_index( $table, $key ) ) {
				return false;
			}
		}

		return true;
	}

	public static function insert_once( string $table, array $row ): int {
		global $wpdb;

		$shown = $wpdb->suppress_errors( true );
		$wpdb->insert( $table, $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->suppress_errors( $shown );

		$id    = (int) $wpdb->insert_id;
		$error = $wpdb->last_error;
		if ( 0 === $id && '' !== $error && 1062 !== (int) $wpdb->get_var( 'SHOW ERRORS', 1 ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->print_error( $error );
		}

		return $id;
	}

	private static function exists( string $table ): bool {
		global $wpdb;

		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function has_index( string $table, string $index ): bool {
		global $wpdb;

		return ! empty( $wpdb->get_results( $wpdb->prepare( "SHOW INDEX FROM %i WHERE Key_name = %s", $table, $index ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function uninstall(): void {
		global $wpdb;

		foreach ( array_merge( self::TABLES, array( self::LIMITS ) ) as $name ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table( $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}

		delete_option( self::OPTION );
		delete_option( self::CHECKED );
		delete_transient( self::CHECKED );

		do_action( 'evo_support_uninstall' );
	}
}
