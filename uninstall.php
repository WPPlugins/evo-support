<?php

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-evo-support-builds.php';
if ( Evo_Support_Builds::other_installed( __DIR__ ) ) {
	return;
}

defined( 'EVO_SUPPORT_VERSION' ) || define( 'EVO_SUPPORT_VERSION', '1.0.0' );
defined( 'EVO_SUPPORT_FILE' ) || define( 'EVO_SUPPORT_FILE', __DIR__ . '/evo-support.php' );
defined( 'EVO_SUPPORT_DIR' ) || define( 'EVO_SUPPORT_DIR', trailingslashit( __DIR__ ) );
defined( 'EVO_SUPPORT_URL' ) || define( 'EVO_SUPPORT_URL', plugin_dir_url( __FILE__ ) );
defined( 'EVO_SUPPORT_PRODUCT' ) || define( 'EVO_SUPPORT_PRODUCT', 'better-support' );

foreach ( array_merge( (array) glob( __DIR__ . '/includes/class-evo-support-*.php' ), (array) glob( __DIR__ . '/includes/*/class-evo-support-*.php' ) ) as $evo_support_file ) {
	require_once $evo_support_file;
}
unset( $evo_support_file );

Evo_Support_Install::sdk();

do_action( 'evo_support_boot' );

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $evo_support_site_id ) {
		switch_to_blog( (int) $evo_support_site_id );
		Evo_Support_Install::uninstall_site();
		restore_current_blog();
	}
} else {
	Evo_Support_Install::uninstall_site();
}
