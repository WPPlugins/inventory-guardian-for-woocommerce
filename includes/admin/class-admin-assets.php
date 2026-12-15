<?php
/**
 * Loads our one stylesheet — and only on our own screens, so we never
 * slow down or restyle the rest of wp-admin. No JavaScript in v1:
 * every screen works with plain forms and links.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Admin_Assets {

	/**
	 * Our screen slugs, so we know when we are on one of them.
	 *
	 * @var string[]
	 */
	private $our_pages = array(
		'igfwc-today',
		'igfwc-low-stock',
		'igfwc-orders',
		'igfwc-bills',
		'igfwc-suppliers',
		'igfwc-spend',
		'igfwc-import',
	);

	/**
	 * Hook the enqueue. Called by the plugin loader.
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add the stylesheet on Guardian screens only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue( $hook ) {
		unset( $hook ); // We decide from the screen slug alone.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which screen we are on, display only.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! in_array( $page, $this->our_pages, true ) ) {
			return;
		}
		wp_enqueue_style(
			'igfwc-admin',
			IGFWC_URL . 'assets/css/admin.css',
			array(),
			IGFWC_VERSION
		);
	}
}
