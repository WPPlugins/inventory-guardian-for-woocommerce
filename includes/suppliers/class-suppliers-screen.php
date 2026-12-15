<?php
/**
 * The Suppliers screen: one job — keep the list of shops you buy
 * from. Lists every supplier as a card; the add/change form is at
 * the bottom.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Suppliers_Screen {

	/**
	 * Render the screen.
	 */
	public function render() {
		if ( ! current_user_can( IGFWC_Admin_Menu::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to see this.', 'inventory-guardian-for-woocommerce' ) );
		}

		IGFWC_View::screen_open(
			__( 'Suppliers', 'inventory-guardian-for-woocommerce' ),
			__( 'The shops and people you buy your stock from.', 'inventory-guardian-for-woocommerce' )
		);

		$repo = new IGFWC_Supplier_Repository();
		$all  = $repo->get_all();

		if ( empty( $all ) ) {
			IGFWC_View::empty_state(
				__( 'No suppliers yet', 'inventory-guardian-for-woocommerce' ),
				__( 'Add your first supplier below. Then, on each product, set "Buy this from" so we know who to order from.', 'inventory-guardian-for-woocommerce' )
			);
		} else {
			foreach ( $all as $supplier ) {
				$this->supplier_card( $supplier );
			}
		}

		$this->supplier_form( $this->editing_supplier( $all ) );
		IGFWC_View::screen_close();
	}

	/**
	 * The supplier being changed, when ?edit= is in the URL.
	 *
	 * @param object[] $all All suppliers.
	 * @return object|null
	 */
	private function editing_supplier( $all ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		foreach ( $all as $supplier ) {
			if ( (int) $supplier->id === $id ) {
				return $supplier;
			}
		}
		return null;
	}

	/**
	 * One supplier as a card, with Change and Remove.
	 *
	 * @param object $supplier Supplier row.
	 */
	private function supplier_card( $supplier ) {
		echo '<section class="igfwc-card">';
		echo '<h2 class="igfwc-card-title">' . esc_html( $supplier->name ) . '</h2>';
		if ( '' !== $supplier->email ) {
			echo '<p>' . esc_html__( 'Email:', 'inventory-guardian-for-woocommerce' ) . ' ' . esc_html( $supplier->email ) . '</p>';
		}
		if ( '' !== $supplier->phone ) {
			echo '<p>' . esc_html__( 'Phone:', 'inventory-guardian-for-woocommerce' ) . ' ' . esc_html( $supplier->phone ) . '</p>';
		}
		if ( '' !== $supplier->notes ) {
			echo '<p>' . esc_html( $supplier->notes ) . '</p>';
		}
		echo '<div class="igfwc-row-actions">';
		echo '<a class="igfwc-btn igfwc-btn-quiet" href="' . esc_url( IGFWC_View::screen_url( 'igfwc-suppliers', array( 'edit' => (int) $supplier->id ) ) ) . '">'
			. esc_html__( 'Change', 'inventory-guardian-for-woocommerce' ) . '</a>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="igfwc-inline-form">';
		echo '<input type="hidden" name="action" value="igfwc_delete_supplier" />';
		echo '<input type="hidden" name="igfwc_supplier_id" value="' . esc_attr( $supplier->id ) . '" />';
		wp_nonce_field( 'igfwc_delete_supplier' );
		echo '<button type="submit" class="igfwc-btn igfwc-btn-quiet">' . esc_html__( 'Remove', 'inventory-guardian-for-woocommerce' ) . '</button>';
		echo '</form>';
		echo '</div>';
		echo '</section>';
	}

	/**
	 * The add-a-supplier / change-a-supplier form.
	 *
	 * @param object|null $editing Supplier being changed, or null.
	 */
	private function supplier_form( $editing ) {
		echo '<section class="igfwc-card">';
		echo '<h2>' . esc_html(
			$editing
				? __( 'Change this supplier', 'inventory-guardian-for-woocommerce' )
				: __( 'Add a supplier', 'inventory-guardian-for-woocommerce' )
		) . '</h2>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="igfwc-form">';
		echo '<input type="hidden" name="action" value="igfwc_save_supplier" />';
		echo '<input type="hidden" name="igfwc_supplier_id" value="' . esc_attr( $editing ? $editing->id : 0 ) . '" />';
		wp_nonce_field( 'igfwc_save_supplier' );

		echo '<label class="igfwc-field"><span>' . esc_html__( 'Supplier name', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<input type="text" name="igfwc_name" required value="' . esc_attr( $editing ? $editing->name : '' ) . '" /></label>';

		echo '<label class="igfwc-field"><span>' . esc_html__( 'Email (if you have it)', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<input type="email" name="igfwc_email" value="' . esc_attr( $editing ? $editing->email : '' ) . '" /></label>';

		echo '<label class="igfwc-field"><span>' . esc_html__( 'Phone (if you have it)', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<input type="text" name="igfwc_phone" value="' . esc_attr( $editing ? $editing->phone : '' ) . '" /></label>';

		echo '<label class="igfwc-field"><span>' . esc_html__( 'Anything to remember about them?', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<textarea name="igfwc_notes" rows="3">' . esc_textarea( $editing ? $editing->notes : '' ) . '</textarea></label>';

		echo '<button type="submit" class="igfwc-btn igfwc-btn-main igfwc-btn-big">'
			. esc_html( $editing ? __( 'Save this supplier ✓', 'inventory-guardian-for-woocommerce' ) : __( 'Add this supplier ✓', 'inventory-guardian-for-woocommerce' ) )
			. '</button>';
		echo '</form>';
		echo '</section>';
	}
}
