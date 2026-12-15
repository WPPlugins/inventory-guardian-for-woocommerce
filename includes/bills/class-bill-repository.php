<?php
/**
 * Reads and writes supplier bills in our own table. Nothing else in the
 * plugin talks to the bills table directly.
 *
 * A bill is money a supplier says we owe them. paid_at empty means
 * "Not paid yet".
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Bill_Repository {

	/**
	 * @return string Our table name.
	 */
	private function table() {
		return IGFWC_Installer::table( 'bills' );
	}

	/**
	 * All bills, unpaid first (latest due date first), then paid ones.
	 *
	 * @return object[]
	 */
	public function get_all() {
		global $wpdb;
		$table = $this->table();
		// No user input reaches this query.
		return $wpdb->get_results(
			"SELECT * FROM $table ORDER BY (paid_at IS NOT NULL) ASC, due_date ASC, id DESC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * Bills that are not paid yet, soonest due first.
	 *
	 * @return object[]
	 */
	public function get_unpaid() {
		global $wpdb;
		$table = $this->table();
		// No user input reaches this query.
		return $wpdb->get_results(
			"SELECT * FROM $table WHERE paid_at IS NULL ORDER BY due_date ASC, id ASC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * One bill by id.
	 *
	 * @param int $id Bill id.
	 * @return object|null
	 */
	public function get( $id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE id = %d',
				$this->table(),
				(int) $id
			)
		);
	}

	/**
	 * Add a bill. $data must already be sanitized. Keys: supplier_id,
	 * supplier_name, purchase_order_id (or null), label, amount, due_date.
	 *
	 * @param array $data Bill fields.
	 * @return int|false New id, or false on failure.
	 */
	public function create( $data ) {
		global $wpdb;
		$ok = $wpdb->insert(
			$this->table(),
			array(
				'supplier_id'       => (int) $data['supplier_id'],
				'supplier_name'     => $data['supplier_name'],
				'purchase_order_id' => isset( $data['purchase_order_id'] ) && $data['purchase_order_id']
					? (int) $data['purchase_order_id'] : null,
				'label'             => $data['label'],
				'amount'            => (float) $data['amount'],
				'due_date'          => $data['due_date'] ? $data['due_date'] : null,
				'created_at'        => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%d', '%s', '%f', '%s', '%s' )
		);
		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Change a bill (not its paid state — use mark_paid / mark_unpaid).
	 *
	 * @param int   $id   Bill id.
	 * @param array $data Keys: supplier_id, supplier_name, label, amount, due_date.
	 * @return bool
	 */
	public function update( $id, $data ) {
		global $wpdb;
		$done = $wpdb->update(
			$this->table(),
			array(
				'supplier_id'   => (int) $data['supplier_id'],
				'supplier_name' => $data['supplier_name'],
				'label'         => $data['label'],
				'amount'        => (float) $data['amount'],
				'due_date'      => $data['due_date'] ? $data['due_date'] : null,
			),
			array( 'id' => (int) $id ),
			array( '%d', '%s', '%s', '%f', '%s' ),
			array( '%d' )
		);
		return false !== $done;
	}

	/**
	 * "I paid this ✓" — stamp the moment it was paid.
	 *
	 * @param int $id Bill id.
	 * @return bool
	 */
	public function mark_paid( $id ) {
		global $wpdb;
		$done = $wpdb->update(
			$this->table(),
			array( 'paid_at' => current_time( 'mysql' ) ),
			array( 'id' => (int) $id ),
			array( '%s' ),
			array( '%d' )
		);
		return false !== $done;
	}

	/**
	 * Undo a paid stamp (pressed the button by mistake).
	 *
	 * @param int $id Bill id.
	 * @return bool
	 */
	public function mark_unpaid( $id ) {
		global $wpdb;
		$done = $wpdb->update(
			$this->table(),
			array( 'paid_at' => null ),
			array( 'id' => (int) $id ),
			null,
			array( '%d' )
		);
		return false !== $done;
	}

	/**
	 * Remove a bill.
	 *
	 * @param int $id Bill id.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;
		return false !== $wpdb->delete( $this->table(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * Money you still have to pay: the sum of all unpaid bills.
	 *
	 * @return float
	 */
	public function total_unpaid() {
		global $wpdb;
		return (float) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COALESCE(SUM(amount), 0) FROM %i WHERE paid_at IS NULL',
				$this->table()
			)
		);
	}

	/**
	 * Money per supplier: how much was billed, paid, and still to pay.
	 *
	 * @return object[] Rows: supplier_id, supplier_name, billed, paid, unpaid.
	 */
	public function totals_by_supplier() {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT supplier_id,
					supplier_name,
					COALESCE(SUM(amount), 0) AS billed,
					COALESCE(SUM(CASE WHEN paid_at IS NOT NULL THEN amount ELSE 0 END), 0) AS paid,
					COALESCE(SUM(CASE WHEN paid_at IS NULL THEN amount ELSE 0 END), 0) AS unpaid
				FROM %i
				GROUP BY supplier_id, supplier_name
				ORDER BY paid DESC, supplier_name ASC',
				$this->table()
			)
		);
	}
}
