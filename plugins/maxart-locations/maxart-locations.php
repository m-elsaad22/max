<?php
/**
 * Plugin Name: MAX ART Locations
 * Description: Manual country/city/service page manager for max-art-ae.com. Stage 2: admin screens and seed data only — no pages are created automatically.
 * Version: 0.2.0
 * Author: MAX ART
 * Text Domain: maxart-locations
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'MAXART_LOCATIONS_VERSION', '0.2.0' );
define( 'MAXART_LOCATIONS_FILE', __FILE__ );
define( 'MAXART_LOCATIONS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MAXART_LOCATIONS_URL', plugin_dir_url( __FILE__ ) );

/**
 * kayan-i18n /en/ bridge is DISABLED until you approve the hook code.
 * Set to true only after reviewing docs/KAYAN_I18N_BRIDGE.md and confirming backup.
 */
if ( ! defined( 'MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX' ) ) {
	define( 'MAXART_LOCATIONS_ENABLE_EN_REWRITE_FIX', false );
}

require_once MAXART_LOCATIONS_DIR . 'includes/class-taxonomy.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-slug.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-seed.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-services-meta.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-en-gate.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-shortcodes.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-kayan-i18n-bridge.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-admin.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'MaxArt_Locations_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MaxArt_Locations_Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		MaxArt_Locations_Plugin::instance()->init();
	}
);
