<?php
/**
 * Works out the "Running low — order more" picture: every low product,
 * grouped under the supplier you buy it from, with the order quantity
 * already worked out.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Low_Stock_Service {

	/**
	 * Low products grouped by supplier.
	 *
	 * @return array {
	 *     @type array $groups     List of groups. Each group:
	 *                             'supplier' => object|null (null = no supplier set),
	 *                             'items'    => list of arrays with keys
	 *                                           product (WC_Product), left (int),
	 *                                           very_low (bool), order_qty (int).
	 *     @type int   $total_low  How many products are running low.
	 * }
	 */
	public function grouped_low_stock() {
		$suppliers = new IGFWC_Supplier_Repository();
		$by_id     = array();
		foreach ( $suppliers->get_all() as $supplier ) {
			$by_id[ (int) $supplier->id ] = $supplier;
		}

		$groups    = array();
		$total_low = 0;

		foreach ( IGFWC_Stock::tracked_products() as $product ) {
			if ( ! IGFWC_Stock::is_low( $product ) ) {
				continue;
			}
			$total_low++;
			$supplier_id = IGFWC_Stock::supplier_id_for( $product );
			$key         = $supplier_id > 0 ? 'supplier-' . $supplier_id : 'no-supplier';

			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array(
					'supplier' => $supplier_id > 0 && isset( $by_id[ $supplier_id ] ) ? $by_id[ $supplier_id ] : null,
					'items'    => array(),
				);
			}
			$groups[ $key ]['items'][] = array(
				'product'   => $product,
				'left'      => (int) $product->get_stock_quantity(),
				'very_low'  => IGFWC_Stock::is_very_low( $product ),
				'order_qty' => IGFWC_Stock::suggested_qty( $product ),
			);
		}

		// Named suppliers first (A–Z), the no-supplier group last.
		uasort(
			$groups,
			function ( $a, $b ) {
				if ( null === $a['supplier'] ) {
					return 1;
				}
				if ( null === $b['supplier'] ) {
					return -1;
				}
				return strcasecmp( $a['supplier']->name, $b['supplier']->name );
			}
		);

		return array(
			'groups'    => array_values( $groups ),
			'total_low' => $total_low,
		);
	}

	/**
	 * How many products are running low right now (for the Today screen).
	 *
	 * @return int
	 */
	public function low_count() {
		$count = 0;
		foreach ( IGFWC_Stock::tracked_products() as $product ) {
			if ( IGFWC_Stock::is_low( $product ) ) {
				$count++;
			}
		}
		return $count;
	}
}
