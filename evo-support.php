<?php
/**
 * Plugin Name:       Evo Support
 * Description:       Live chat for your site: a chat bubble for visitors and an inbox in wp-admin for the team that answers them.
 * Version:           1.0.0
 * Requires at least: 6.9
 * Requires PHP:      8.1
 * Author:            WordPlus
 * Author URI:        https://www.wordplus.org
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       evo-support
 * Domain Path:       /languages
 *
 * @package Evo_Support
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'EVO_SUPPORT_VERSION' ) ) {
	return;
}

require_once __DIR__ . '/includes/class-evo-support-builds.php';
if ( Evo_Support_Builds::steps_aside( __FILE__ ) ) {
	return;
}

define( 'EVO_SUPPORT_VERSION', '1.0.0' );
define( 'EVO_SUPPORT_FILE', __FILE__ );
define( 'EVO_SUPPORT_DIR', plugin_dir_path( __FILE__ ) );
define( 'EVO_SUPPORT_URL', plugin_dir_url( __FILE__ ) );
define( 'EVO_SUPPORT_PRODUCT', 'better-support' );
define( 'EVO_SUPPORT_CLOUD_API', 3 );

foreach ( array_merge( (array) glob( EVO_SUPPORT_DIR . 'includes/class-evo-support-*.php' ), (array) glob( EVO_SUPPORT_DIR . 'includes/*/class-evo-support-*.php' ) ) as $evo_support_file ) {
	require_once $evo_support_file;
}
unset( $evo_support_file );

Evo_Support_Install::prime_options();

require_once EVO_SUPPORT_DIR . 'includes/functions.php';

if ( is_readable( EVO_SUPPORT_DIR . 'vendor/sdk/start.php' ) ) {
	require_once EVO_SUPPORT_DIR . 'vendor/sdk/start.php';

	wordplus_sdk_register( evo_support_sdk_config( Evo_Support_Builds::is_paid() ) );
}

register_activation_hook( __FILE__, 'evo_support_activate' );

register_deactivation_hook( __FILE__, 'evo_support_deactivate' );

add_action( 'plugins_loaded', 'evo_support_boot' );
