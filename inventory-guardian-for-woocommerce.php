<?php
/**
 * Plugin Name:       Inventory Guardian for WooCommerce
 * Description:       Suppliers, purchase orders, low-stock alerts and supplier bills for WooCommerce — in plain words, with big buttons.
 * Version:           1.0.2
 * Author:            Syslantic
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       inventory-guardian-for-woocommerce
 * Domain Path:       /languages
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IGFWC_VERSION', '1.0.2' );
define( 'IGFWC_FILE', __FILE__ );
define( 'IGFWC_PATH', plugin_dir_path( __FILE__ ) );
define( 'IGFWC_URL', plugin_dir_url( __FILE__ ) );

require_once IGFWC_PATH . 'includes/class-installer.php';
require_once IGFWC_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'IGFWC_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'IGFWC_Installer', 'deactivate' ) );

/**
 * Say, before WooCommerce loads, that this plugin is safe with
 * WooCommerce's High-Performance Order Storage. We never read or write
 * WooCommerce order storage — supplier orders live in our own tables.
 */
function igfwc_declare_hpos_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			__FILE__,
			true
		);
	}
}
add_action( 'before_woocommerce_init', 'igfwc_declare_hpos_compatibility' );

/**
 * Start the plugin once all plugins are loaded.
 */
function igfwc_run() {
	$plugin = new IGFWC_Plugin();
	$plugin->run();
}
add_action( 'plugins_loaded', 'igfwc_run' );
