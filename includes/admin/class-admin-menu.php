<?php
/**
 * Puts our screens under the WooCommerce menu (the Marketplace rules
 * say no new branded top-level menu). One screen, one job:
 *
 * - Today              — what needs you now.
 * - Running low        — low stock, grouped by supplier, order from here.
 * - Orders             — orders you made to suppliers.
 * - Bills to pay       — every supplier bill and its pay-by date.
 * - Suppliers          — the shops you buy from.
 * - Where money went   — spend per supplier.
 * - Bring suppliers in — CSV import.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Admin_Menu {

	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Hook the menu registration. Called by the plugin loader.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_screens' ) );
	}

	/**
	 * Register all seven screens under WooCommerce.
	 */
	public function add_screens() {
		$today = new IGFWC_Today_Screen();
		add_submenu_page(
			'woocommerce',
			__( 'Today', 'inventory-guardian-for-woocommerce' ),
			__( 'Inventory Guardian', 'inventory-guardian-for-woocommerce' ),
			self::CAPABILITY,
			'igfwc-today',
			array( $today, 'render' )
		);

		$low_stock = new IGFWC_Low_Stock_Screen();
		add_submenu_page(
			'woocommerce',
			__( 'Running low — order more', 'inventory-guardian-for-woocommerce' ),
			__( 'Running low', 'inventory-guardian-for-woocommerce' ),
			self::CAPABILITY,
			'igfwc-low-stock',
			array( $low_stock, 'render' )
		);

		$orders = new IGFWC_Orders_Screen();
		add_submenu_page(
			'woocommerce',
			__( 'Orders', 'inventory-guardian-for-woocommerce' ),
			__( 'Orders', 'inventory-guardian-for-woocommerce' ),
			self::CAPABILITY,
			'igfwc-orders',
			array( $orders, 'render' )
		);

		$bills = new IGFWC_Bills_Screen();
		add_submenu_page(
			'woocommerce',
			__( 'Bills to pay', 'inventory-guardian-for-woocommerce' ),
			__( 'Bills to pay', 'inventory-guardian-for-woocommerce' ),
			self::CAPABILITY,
			'igfwc-bills',
			array( $bills, 'render' )
		);

		$suppliers = new IGFWC_Suppliers_Screen();
		add_submenu_page(
			'woocommerce',
			__( 'Suppliers', 'inventory-guardian-for-woocommerce' ),
			__( 'Suppliers', 'inventory-guardian-for-woocommerce' ),
			self::CAPABILITY,
			'igfwc-suppliers',
			array( $suppliers, 'render' )
		);

		$spend = new IGFWC_Spend_Screen();
		add_submenu_page(
			'woocommerce',
			__( 'Where money went', 'inventory-guardian-for-woocommerce' ),
			__( 'Where money went', 'inventory-guardian-for-woocommerce' ),
			self::CAPABILITY,
			'igfwc-spend',
			array( $spend, 'render' )
		);

		$import = new IGFWC_Import_Screen();
		add_submenu_page(
			'woocommerce',
			__( 'Bring suppliers in', 'inventory-guardian-for-woocommerce' ),
			__( 'Bring suppliers in', 'inventory-guardian-for-woocommerce' ),
			self::CAPABILITY,
			'igfwc-import',
			array( $import, 'render' )
		);
	}
}
