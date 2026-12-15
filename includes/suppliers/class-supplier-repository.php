<?php
/**
 * Reads and writes suppliers in our own table. Nothing else in the
 * plugin talks to the suppliers table directly.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Supplier_Repository {

	/**
	 * @return string Our table name.
	 */
	private function table() {
		return IGFWC_Installer::table( 'suppliers' );
	}

	/**
	 * All suppliers, A–Z.
	 *
	 * @return object[] Rows with id, name, email, phone, notes, created_at.
	 */
	public function get_all() {
		global $wpdb;
		$table = $this->table();
		// Table name is our own fixed string; there is no user input here.
		return $wpdb->get_results( "SELECT * FROM $table ORDER BY name ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * One supplier by id.
	 *
	 * @param int $id Supplier id.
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
	 * Find a supplier by its exact name (used by the CSV importer to
	 * spot ones that are already here).
	 *
	 * @param string $name Supplier name.
	 * @return object|null
	 */
	public function find_by_name( $name ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE name = %s',
				$this->table(),
				$name
			)
		);
	}

	/**
	 * Add a supplier. $data must already be sanitized.
	 *
	 * @param array $data Keys: name, email, phone, notes.
	 * @return int|false New id, or false on failure.
	 */
	public function create( $data ) {
		global $wpdb;
		$ok = $wpdb->insert(
			$this->table(),
			array(
				'name'       => $data['name'],
				'email'      => $data['email'],
				'phone'      => $data['phone'],
				'notes'      => $data['notes'],
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s' )
		);
		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Change a supplier. $data must already be sanitized.
	 *
	 * @param int   $id   Supplier id.
	 * @param array $data Keys: name, email, phone, notes.
	 * @return bool
	 */
	public function update( $id, $data ) {
		global $wpdb;
		$done = $wpdb->update(
			$this->table(),
			array(
				'name'  => $data['name'],
				'email' => $data['email'],
				'phone' => $data['phone'],
				'notes' => $data['notes'],
			),
			array( 'id' => (int) $id ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
		return false !== $done;
	}

	/**
	 * Remove a supplier. Their old orders and bills keep the supplier's
	 * name as it was written at the time (we store a copy on each one),
	 * so history still reads correctly afterwards.
	 *
	 * @param int $id Supplier id.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;
		return false !== $wpdb->delete( $this->table(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * How many suppliers there are.
	 *
	 * @return int
	 */
	public function count() {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM %i', $this->table() )
		);
	}
}
