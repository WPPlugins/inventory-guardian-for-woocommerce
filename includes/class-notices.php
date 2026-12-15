<?php
/**
 * The one admin notice this plugin ever shows on other people's
 * screens: "Inventory Guardian needs WooCommerce", and only when
 * WooCommerce is not active. It is dismissible, as the directory
 * rules require of site-wide notices.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Notices {

	/**
	 * Hook the notice. Called by the plugin loader when WooCommerce
	 * is missing.
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'woocommerce_missing' ) );
	}

	/**
	 * Show the notice to people who can install plugins.
	 */
	public function woocommerce_missing() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning is-dismissible"><p>'
			. esc_html__(
				'Inventory Guardian for WooCommerce needs WooCommerce to be installed and switched on. Once WooCommerce is on, you will find Inventory Guardian under the WooCommerce menu.',
				'inventory-guardian-for-woocommerce'
			)
			. '</p></div>';
	}
}
