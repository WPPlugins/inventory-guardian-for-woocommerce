<?php
/**
 * The "Where money went" screen: one job — show what you spent with
 * each supplier, side by side, from your bills.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Spend_Screen {

	/**
	 * Render the screen.
	 */
	public function render() {
		if ( ! current_user_can( IGFWC_Admin_Menu::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to see this.', 'inventory-guardian-for-woocommerce' ) );
		}

		IGFWC_View::screen_open(
			__( 'Where money went', 'inventory-guardian-for-woocommerce' ),
			__( 'What your bills say you spent with each supplier.', 'inventory-guardian-for-woocommerce' )
		);

		$service = new IGFWC_Spend_Service();
		$rows    = $service->rows();

		if ( empty( $rows ) ) {
			IGFWC_View::empty_state(
				__( 'Nothing spent yet', 'inventory-guardian-for-woocommerce' ),
				__( 'When you add bills and pay them, this screen adds them up for each supplier.', 'inventory-guardian-for-woocommerce' ),
				__( 'See bills to pay', 'inventory-guardian-for-woocommerce' ),
				IGFWC_View::screen_url( 'igfwc-bills' )
			);
			IGFWC_View::screen_close();
			return;
		}

		echo '<table class="igfwc-table"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Supplier', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Paid ✓', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Still to pay', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'All bills', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			echo '<tr>';
			echo '<td><strong>' . esc_html( $row->supplier_name ) . '</strong></td>';
			echo '<td>' . wp_kses_post( IGFWC_Format::money( $row->paid ) ) . '</td>';
			echo '<td>' . wp_kses_post( IGFWC_Format::money( $row->unpaid ) ) . '</td>';
			echo '<td>' . wp_kses_post( IGFWC_Format::money( $row->billed ) ) . '</td>';
			echo '</tr>';
		}

		$totals = $service->grand_totals();
		echo '<tr class="igfwc-total-row">';
		echo '<td><strong>' . esc_html__( 'All suppliers', 'inventory-guardian-for-woocommerce' ) . '</strong></td>';
		echo '<td><strong>' . wp_kses_post( IGFWC_Format::money( $totals['paid'] ) ) . '</strong></td>';
		echo '<td><strong>' . wp_kses_post( IGFWC_Format::money( $totals['unpaid'] ) ) . '</strong></td>';
		echo '<td><strong>' . wp_kses_post( IGFWC_Format::money( $totals['billed'] ) ) . '</strong></td>';
		echo '</tr>';

		echo '</tbody></table>';
		IGFWC_View::screen_close();
	}
}
