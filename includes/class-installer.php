<?php
/**
 * Creates and removes this plugin's own database tables.
 *
 * Tables (all prefixed, e.g. wp_igfwc_suppliers):
 * - igfwc_suppliers            — the shops you buy from.
 * - igfwc_purchase_orders      — orders you make to suppliers.
 * - igfwc_purchase_order_items — the lines inside each order.
 * - igfwc_bills                — bills your suppliers send you.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Installer {

	const DB_VERSION = '1.0.1';

	/**
	 * Table name for one of our tables, with the site prefix.
	 *
	 * @param string $name Short table name, e.g. 'suppliers'.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'igfwc_' . $name;
	}

	/**
	 * 1.0.1 upgrade: move 1.0.0 data from the short ig_ names to igfwc_.
	 *
	 * Renames each old table only when it exists and the new table does
	 * not, so re-activation is safe; then renames the three product
	 * meta keys. Table names come from our own fixed lists, never input.
	 */
	private static function migrate_ig_to_igfwc() {
		global $wpdb;

		foreach ( array( 'suppliers', 'purchase_orders', 'purchase_order_items', 'bills' ) as $name ) {
			$old = $wpdb->prefix . 'ig_' . $name;
			$new = self::table( $name );
			$old_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$new_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $new ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( $old_exists === $old && $new_exists !== $new ) {
				$wpdb->query( "RENAME TABLE $old TO $new" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}

		foreach ( array( 'supplier_id', 'order_up_to', 'cost_price' ) as $field ) {
			$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->prepare(
					"UPDATE $wpdb->postmeta SET meta_key = %s WHERE meta_key = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					'_igfwc_' . $field,
					'_ig_' . $field
				)
			);
		}
	}

	/**
	 * Runs on activation: create tables, remember the version.
	 */
	public static function activate() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// 1.0.1 moved every stored name from the short ig_ prefix to igfwc_.
		// A shop that already ran 1.0.0 keeps its data: move it first.
		self::migrate_ig_to_igfwc();

		$charset_collate = $wpdb->get_charset_collate();
		$suppliers       = self::table( 'suppliers' );
		$orders          = self::table( 'purchase_orders' );
		$items           = self::table( 'purchase_order_items' );
		$bills           = self::table( 'bills' );

		dbDelta(
			"CREATE TABLE $suppliers (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name varchar(190) NOT NULL DEFAULT '',
				email varchar(190) NOT NULL DEFAULT '',
				phone varchar(60) NOT NULL DEFAULT '',
				notes text NOT NULL,
				created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				PRIMARY KEY  (id),
				KEY name (name)
			) $charset_collate;"
		);

		dbDelta(
			"CREATE TABLE $orders (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				supplier_id bigint(20) unsigned NOT NULL DEFAULT 0,
				supplier_name varchar(190) NOT NULL DEFAULT '',
				status varchar(20) NOT NULL DEFAULT 'not_sent',
				notes text NOT NULL,
				created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				sent_at datetime NULL DEFAULT NULL,
				received_at datetime NULL DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY supplier_id (supplier_id),
				KEY status (status)
			) $charset_collate;"
		);

		dbDelta(
			"CREATE TABLE $items (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				purchase_order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				product_id bigint(20) unsigned NOT NULL DEFAULT 0,
				product_name varchar(190) NOT NULL DEFAULT '',
				qty_ordered int(11) NOT NULL DEFAULT 0,
				qty_received int(11) NOT NULL DEFAULT 0,
				unit_cost decimal(19,4) NOT NULL DEFAULT 0.0000,
				PRIMARY KEY  (id),
				KEY purchase_order_id (purchase_order_id),
				KEY product_id (product_id)
			) $charset_collate;"
		);

		dbDelta(
			"CREATE TABLE $bills (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				supplier_id bigint(20) unsigned NOT NULL DEFAULT 0,
				supplier_name varchar(190) NOT NULL DEFAULT '',
				purchase_order_id bigint(20) unsigned NULL DEFAULT NULL,
				label varchar(190) NOT NULL DEFAULT '',
				amount decimal(19,4) NOT NULL DEFAULT 0.0000,
				due_date date NULL DEFAULT NULL,
				paid_at datetime NULL DEFAULT NULL,
				created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				PRIMARY KEY  (id),
				KEY supplier_id (supplier_id),
				KEY due_date (due_date)
			) $charset_collate;"
		);

		update_option( 'igfwc_db_version', self::DB_VERSION );
	}

	/**
	 * Runs on deactivation. Deliberately removes nothing: a shop's
	 * suppliers, orders and bills must survive an accidental deactivation.
	 * Full removal happens only on uninstall (see uninstall.php).
	 */
	public static function deactivate() {
		// Nothing to clean up on deactivation, on purpose.
	}

	/**
	 * Runs on uninstall: drop our tables and our product fields.
	 */
	public static function uninstall() {
		global $wpdb;

		foreach ( array( 'bills', 'purchase_order_items', 'purchase_orders', 'suppliers' ) as $name ) {
			$table = self::table( $name );
			// Table names come from our own fixed list above, never from input.
			$wpdb->query( "DROP TABLE IF EXISTS $table" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			// Also drop a 1.0.0 table if this copy is ever uninstalled
			// without the 1.0.1 activation having moved it across.
			$old_table = $wpdb->prefix . 'ig_' . $name;
			$wpdb->query( "DROP TABLE IF EXISTS $old_table" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		delete_option( 'igfwc_db_version' );

		$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_igfwc_supplier_id' ) );
		$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_igfwc_order_up_to' ) );
		$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_igfwc_cost_price' ) );
		$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_ig_supplier_id' ) );
		$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_ig_order_up_to' ) );
		$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_ig_cost_price' ) );
	}
}
