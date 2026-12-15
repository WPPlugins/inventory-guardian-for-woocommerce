<?php
/**
 * Reads and writes supplier orders (and their lines) in our own tables.
 * Nothing else in the plugin talks to these tables directly.
 *
 * Order states, in our words: not_sent = "Not sent yet",
 * sent = "Sent — on its way", arrived = "Arrived ✓".
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Purchase_Order_Repository {

	/**
	 * @return string Orders table.
	 */
	private function orders_table() {
		return IGFWC_Installer::table( 'purchase_orders' );
	}

	/**
	 * @return string Order lines table.
	 */
	private function items_table() {
		return IGFWC_Installer::table( 'purchase_order_items' );
	}

	/**
	 * Make a new order for a supplier, with its lines.
	 *
	 * @param int   $supplier_id   Supplier id.
	 * @param string $supplier_name Supplier name, copied onto the order.
	 * @param array $items         Lines: each has product_id, product_name,
	 *                             qty_ordered, unit_cost. Already sanitized.
	 * @return int|false New order id, or false on failure.
	 */
	public function create( $supplier_id, $supplier_name, $items ) {
		global $wpdb;

		$ok = $wpdb->insert(
			$this->orders_table(),
			array(
				'supplier_id'   => (int) $supplier_id,
				'supplier_name' => $supplier_name,
				'status'        => 'not_sent',
				'notes'         => '',
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s' )
		);
		if ( ! $ok ) {
			return false;
		}
		$order_id = (int) $wpdb->insert_id;

		foreach ( $items as $item ) {
			$wpdb->insert(
				$this->items_table(),
				array(
					'purchase_order_id' => $order_id,
					'product_id'        => (int) $item['product_id'],
					'product_name'      => $item['product_name'],
					'qty_ordered'       => (int) $item['qty_ordered'],
					'qty_received'      => 0,
					'unit_cost'         => (float) $item['unit_cost'],
				),
				array( '%d', '%d', '%s', '%d', '%d', '%f' )
			);
		}
		return $order_id;
	}

	/**
	 * One order by id.
	 *
	 * @param int $id Order id.
	 * @return object|null
	 */
	public function get( $id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE id = %d',
				$this->orders_table(),
				(int) $id
			)
		);
	}

	/**
	 * The lines inside one order.
	 *
	 * @param int $order_id Order id.
	 * @return object[]
	 */
	public function get_items( $order_id ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE purchase_order_id = %d ORDER BY id ASC',
				$this->items_table(),
				(int) $order_id
			)
		);
	}

	/**
	 * Orders, newest first. Optionally only one state.
	 *
	 * @param string $status '' for all, or not_sent / sent / arrived.
	 * @param int    $limit  Max rows (0 = no limit).
	 * @return object[]
	 */
	public function get_all( $status = '', $limit = 0 ) {
		global $wpdb;
		$table = $this->orders_table();
		if ( '' !== $status ) {
			$sql = $wpdb->prepare(
				'SELECT * FROM %i WHERE status = %s ORDER BY created_at DESC, id DESC',
				$table,
				$status
			);
		} else {
			// No user input reaches this query.
			$sql = "SELECT * FROM $table ORDER BY created_at DESC, id DESC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		if ( $limit > 0 ) {
			$sql .= $wpdb->prepare( ' LIMIT %d', $limit );
		}
		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Move an order to a new state, stamping the time it happened.
	 *
	 * @param int    $id     Order id.
	 * @param string $status not_sent, sent or arrived.
	 * @return bool
	 */
	public function set_status( $id, $status ) {
		global $wpdb;
		$data = array( 'status' => $status );
		if ( 'sent' === $status ) {
			$data['sent_at'] = current_time( 'mysql' );
		}
		if ( 'arrived' === $status ) {
			$data['received_at'] = current_time( 'mysql' );
		}
		$done = $wpdb->update(
			$this->orders_table(),
			$data,
			array( 'id' => (int) $id ),
			null,
			array( '%d' )
		);
		return false !== $done;
	}

	/**
	 * Write down how many of one line actually arrived.
	 *
	 * @param int $item_id Item row id.
	 * @param int $qty     Quantity received.
	 * @return bool
	 */
	public function set_item_received( $item_id, $qty ) {
		global $wpdb;
		$done = $wpdb->update(
			$this->items_table(),
			array( 'qty_received' => (int) $qty ),
			array( 'id' => (int) $item_id ),
			array( '%d' ),
			array( '%d' )
		);
		return false !== $done;
	}

	/**
	 * Total value of one order's lines (only as good as the cost prices
	 * the shop typed in; lines without a cost count as 0).
	 *
	 * @param int $order_id Order id.
	 * @return float
	 */
	public function total_for( $order_id ) {
		$total = 0.0;
		foreach ( $this->get_items( $order_id ) as $item ) {
			$total += (float) $item->unit_cost * (int) $item->qty_ordered;
		}
		return $total;
	}
}
