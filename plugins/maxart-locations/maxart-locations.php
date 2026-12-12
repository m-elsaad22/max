<?php
/**
 * Plugin Name: MAX ART Locations
 * Description: Manual country/city/service page generator for max-art-ae.com with templates, SEO, diagnostics, and undo.
 * Version: 1.0.0
 * Author: MAX ART
 * Text Domain: maxart-locations
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'MAXART_LOCATIONS_VERSION', '1.0.0' );
define( 'MAXART_LOCATIONS_FILE', __FILE__ );
define( 'MAXART_LOCATIONS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MAXART_LOCATIONS_URL', plugin_dir_url( __FILE__ ) );

require_once MAXART_LOCATIONS_DIR . 'includes/class-taxonomy.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-slug.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-seed.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-settings.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-services-meta.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-en-gate.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-shortcodes.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-content.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-generator.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-seo.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-kayan-i18n-bridge.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-diagnostics.php';
require_once MAXART_LOCATIONS_DIR . 'includes/class-undo.php';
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
