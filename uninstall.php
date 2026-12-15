<?php
/**
 * Uninstall: remove everything this plugin stored.
 *
 * WordPress runs this file only when the plugin is deleted from the
 * Plugins screen. Suppliers, orders, bills and the per-product Guardian
 * fields are removed. This is explained in the readme FAQ.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-installer.php';

IGFWC_Installer::uninstall();
