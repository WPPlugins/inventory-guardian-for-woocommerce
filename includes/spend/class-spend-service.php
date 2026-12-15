<?php
/**
 * Works out the "Where money went" picture from the bills table:
 * one row per supplier with what was billed, what was paid, and what
 * is still to pay.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Spend_Service {

	/**
	 * Rows per supplier, biggest payer first.
	 *
	 * @return object[] Each row: supplier_name, billed, paid, unpaid.
	 */
	public function rows() {
		$bills = new IGFWC_Bill_Repository();
		return $bills->totals_by_supplier();
	}

	/**
	 * Totals across all suppliers.
	 *
	 * @return array Keys: billed, paid, unpaid (floats).
	 */
	public function grand_totals() {
		$totals = array(
			'billed' => 0.0,
			'paid'   => 0.0,
			'unpaid' => 0.0,
		);
		foreach ( $this->rows() as $row ) {
			$totals['billed'] += (float) $row->billed;
			$totals['paid']   += (float) $row->paid;
			$totals['unpaid'] += (float) $row->unpaid;
		}
		return $totals;
	}
}
