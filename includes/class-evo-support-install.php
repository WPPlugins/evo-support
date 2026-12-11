<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_Install {

	const OPTION = 'evo_support_site';

	const VERSION = 1;

	const DAILY = 'evo_support_daily';

	const AT_ONCE = 10;

	const PRIMED = array(
		'evo_support_settings',
		'evo_support_departments',
		'evo_support_department_rules',
		'evo_support_offers',
		'evo_support_websites',
		'evo_support_addresses',
		'evo_support_integrations_db',
		'evo_support_kb_sources',
		'evo_support_kb_first',
		'evo_support_kb_flush',
		'evo_support_renaming',
		'evo_support_gone',
		'evo_support_mail_test',
		'evo_support_store_mail',
		'evo_support_identities',
	);

	public static function prime_options(): void {
		if ( function_exists( 'wp_prime_option_caches' ) ) {
			wp_prime_option_caches( self::PRIMED );
		}
	}

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'maybe_site' ), 0 );
		add_action( 'wp_initialize_site', array( __CLASS__, 'new_site' ), 200 );
		add_filter( 'wpmu_drop_tables', array( __CLASS__, 'drop_tables' ), 10, 2 );
	}

	public static function hooks(): array {
		return array(
			self::DAILY,
			Evo_Support_Knowledge_Index::SYNC,
			'evo_support_push',
			Evo_Support_Assistant::HOOK,
			Evo_Support_Mail::HOOK_TEAM,
			Evo_Support_Mailbox::HOOK,
			Evo_Support_Browsing::SYNC,
			Evo_Support_Team::HERE_CHECK,
			Evo_Support_Team::HERE_SYNC,
			Evo_Support_Moves::GEO,
			Evo_Support_MCP_Servers::CHECK,
			Evo_Support_MCP_Servers::RETRY,
			Evo_Support_Tool_Calls::EXPIRE,
			Evo_Support_Fast_Replies::HOOK,
			Evo_Support_Forms_Part::COPY_JOB,
			Evo_Support_Knowledge_Proposals::HOOK,
			Evo_Support_Embed_Files::HOOK,
			Evo_Support_Requests::LINK_JOB,
		);
	}

	public static function maybe_site(): void {
		$version = (int) get_option( self::OPTION, 0 );
		if ( $version < self::VERSION && ! self::waits() && self::sdk() ) {
			self::site();
			return;
		}

		if ( $version >= 1 && ! wp_next_scheduled( self::DAILY ) && self::in_place() && ! wp_next_scheduled( self::DAILY ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::DAILY );
		}
	}

	public static function sdk(): bool {
		if ( ! class_exists( 'WordPlus_SDK' ) && is_readable( EVO_SUPPORT_DIR . 'vendor/sdk/start.php' ) ) {
			require_once EVO_SUPPORT_DIR . 'vendor/sdk/start.php';

			if ( function_exists( 'wordplus_sdk_boot' ) ) {
				wordplus_sdk_boot();
			}
		}

		return class_exists( 'WordPlus_SDK' );
	}

	public static function waits(): bool {
		return (bool) apply_filters( 'evo_support_install_waits', false );
	}

	public static function in_place(): bool {
		return null !== self::fresh_option( self::OPTION );
	}

	public static function fresh_option( string $name, $default = null ) {
		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( 'alloptions', 'options' );

		return get_option( $name, $default );
	}

	public static function site(): void {
		Evo_Support_Schema::install();
		Evo_Support_Team::install();
		Evo_Support_Setup::install();

		if ( ! wp_next_scheduled( self::DAILY ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::DAILY );
		}

		Evo_Support_Embed_Files::start();

		update_option( self::OPTION, self::VERSION, true );
	}

	public static function activate( bool $network_wide ): void {
		if ( ! $network_wide || ! is_multisite() ) {
			self::site();
			return;
		}

		$until = microtime( true ) + (float) apply_filters( 'evo_support_network_setup_seconds', self::AT_ONCE );
		foreach ( self::sites( 100 ) as $site_id ) {
			if ( microtime( true ) >= $until ) {
				break;
			}
			switch_to_blog( $site_id );
			self::maybe_site();
			restore_current_blog();
		}
	}

	public static function deactivate( bool $network_wide ): void {
		if ( ! $network_wide || ! is_multisite() ) {
			self::stop();
			return;
		}

		$basename = plugin_basename( EVO_SUPPORT_FILE );
		foreach ( self::sites( 0 ) as $site_id ) {
			switch_to_blog( $site_id );
			if ( ! in_array( $basename, (array) get_option( 'active_plugins', array() ), true ) ) {
				self::stop();
			}
			restore_current_blog();
		}
	}

	public static function stop(): void {
		foreach ( self::hooks() as $hook ) {
			wp_unschedule_hook( $hook );
		}

		delete_option( self::OPTION );

		do_action( 'evo_support_stopped' );

		Evo_Support_Embed_Files::stop();
	}

	public static function uninstall_site(): void {
		self::stop();

		Evo_Support_MCP_Servers::uninstall();

		Evo_Support_Schema::uninstall();
		Evo_Support_Files::uninstall();

		$default = (string) get_option( 'default_role', 'subscriber' );
		foreach ( get_users( array( 'role' => Evo_Support_Team::ROLE ) ) as $user ) {
			$user->set_role( Evo_Support_Team::ROLE === $default ? 'subscriber' : $default );
		}
		Evo_Support_Team::uninstall();

		delete_option( Evo_Support_Settings::OPTION );

		foreach ( Evo_Support_Team::with_meta() as $user_id ) {
			Evo_Support_Team::forget_meta( $user_id );
		}

		foreach ( array( Evo_Support_Team::ONLINE_CACHE, Evo_Support_Team::HERE_READ, Evo_Support_Schema::CHECKED, 'evo_support_sweep', 'evo_support_sweep_rooms' ) as $transient ) {
			delete_transient( $transient );
		}

		Evo_Support_Translations::forget();
	}

	public static function new_site( $site ): void {
		if ( ! $site instanceof WP_Site || ! self::network_active() ) {
			return;
		}

		switch_to_blog( (int) $site->blog_id );
		self::site();
		restore_current_blog();
	}

	public static function drop_tables( $tables, $site_id ): array {
		global $wpdb;

		$prefix = $wpdb->get_blog_prefix( (int) $site_id ) . 'evo_support_';
		$ours   = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $prefix ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_values( array_unique( array_merge( (array) $tables, array_map( 'strval', (array) $ours ) ) ) );
	}

	public static function network_active(): bool {
		if ( ! is_multisite() ) {
			return false;
		}

		return isset( ( (array) get_site_option( 'active_sitewide_plugins', array() ) )[ plugin_basename( EVO_SUPPORT_FILE ) ] );
	}

	private static function sites( int $number ): array {
		return array_map(
			'intval',
			get_sites(
				array(
					'fields'     => 'ids',
					'number'     => $number,
					'network_id' => get_current_network_id(),
					'orderby'    => 'id',
				)
			)
		);
	}
}
