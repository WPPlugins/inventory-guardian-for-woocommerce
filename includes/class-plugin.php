<?php
/**
 * The loader: includes every part of the plugin and wires each one to
 * WordPress. This class makes no decisions of its own — each feature
 * lives in its own folder and file.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Plugin {

	/**
	 * Load every file, then wire the parts up.
	 */
	public function run() {
		$this->includes();

		if ( ! class_exists( 'WooCommerce' ) ) {
			$notices = new IGFWC_Notices();
			$notices->register();
			return;
		}

		$menu = new IGFWC_Admin_Menu();
		$menu->register();

		$assets = new IGFWC_Admin_Assets();
		$assets->register();

		$supplier_actions = new IGFWC_Supplier_Actions();
		$supplier_actions->register();

		$order_actions = new IGFWC_Order_Actions();
		$order_actions->register();

		$bill_actions = new IGFWC_Bill_Actions();
		$bill_actions->register();

		$import_screen = new IGFWC_Import_Screen();
		$import_screen->register();

		$product_fields = new IGFWC_Product_Fields();
		$product_fields->register();
	}

	/**
	 * Every file the plugin is made of, grouped by feature so the list
	 * itself reads as a map of the plugin.
	 */
	private function includes() {
		$base = IGFWC_PATH . 'includes/';

		// Shared helpers.
		require_once $base . 'helpers/class-dates.php';
		require_once $base . 'helpers/class-format.php';
		require_once $base . 'helpers/class-stock.php';
		require_once $base . 'class-notices.php';

		// Suppliers.
		require_once $base . 'suppliers/class-supplier-repository.php';
		require_once $base . 'suppliers/class-supplier-actions.php';
		require_once $base . 'suppliers/class-suppliers-screen.php';

		// Running low.
		require_once $base . 'low-stock/class-low-stock-service.php';
		require_once $base . 'low-stock/class-low-stock-screen.php';

		// Orders to suppliers.
		require_once $base . 'purchase-orders/class-purchase-order-repository.php';
		require_once $base . 'purchase-orders/class-order-actions.php';
		require_once $base . 'purchase-orders/class-orders-screen.php';

		// Bills to pay.
		require_once $base . 'bills/class-bill-repository.php';
		require_once $base . 'bills/class-bill-actions.php';
		require_once $base . 'bills/class-bills-screen.php';

		// Where money went.
		require_once $base . 'spend/class-spend-service.php';
		require_once $base . 'spend/class-spend-screen.php';

		// Bring suppliers in (CSV).
		require_once $base . 'import/class-supplier-importer.php';
		require_once $base . 'import/class-import-screen.php';

		// Product edit screen fields.
		require_once $base . 'product-linking/class-product-fields.php';

		// Admin shell.
		require_once $base . 'admin/class-view.php';
		require_once $base . 'admin/class-admin-menu.php';
		require_once $base . 'admin/class-admin-assets.php';
		require_once $base . 'admin/class-today-screen.php';
	}
}
