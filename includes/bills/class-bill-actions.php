<?php
/**
 * The things you can DO with bills: save (add or change), "I paid
 * this ✓", undo a paid stamp, and remove. Every action checks the
 * nonce and the capability first.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Bill_Actions {

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce is verified for every handler in this file before any input is read (guard() / check_admin_referer, or WooCommerce's own product save nonce for the product fields).

	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Hook the actions. Called by the plugin loader.
	 */
	public function register() {
		add_action( 'admin_post_igfwc_save_bill', array( $this, 'save_bill' ) );
		add_action( 'admin_post_igfwc_mark_bill_paid', array( $this, 'mark_paid' ) );
		add_action( 'admin_post_igfwc_mark_bill_unpaid', array( $this, 'mark_unpaid' ) );
		add_action( 'admin_post_igfwc_delete_bill', array( $this, 'delete_bill' ) );
	}

	/**
	 * Stop the request unless the person may do this and the nonce is good.
	 *
	 * @param string $nonce_action Nonce action name.
	 */
	private function guard( $nonce_action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'inventory-guardian-for-woocommerce' ) );
		}
		check_admin_referer( $nonce_action );
	}

	/**
	 * Go back to the Bills screen with a result word in the URL.
	 *
	 * @param string $msg Result word.
	 */
	private function back_to_bills( $msg ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'igfwc-bills',
					'igfwc_msg' => $msg,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * The bill id from the request.
	 *
	 * @return int
	 */
	private function bill_id_from_request() {
		return isset( $_POST['igfwc_bill_id'] ) ? absint( $_POST['igfwc_bill_id'] ) : 0;
	}

	/**
	 * Add a new bill, or save changes to one that is not paid yet.
	 */
	public function save_bill() {
		$this->guard( 'igfwc_save_bill' );

		$id          = $this->bill_id_from_request();
		$supplier_id = isset( $_POST['igfwc_supplier_id'] ) ? absint( $_POST['igfwc_supplier_id'] ) : 0;
		$label       = isset( $_POST['igfwc_label'] ) ? sanitize_text_field( wp_unslash( $_POST['igfwc_label'] ) ) : '';
		$amount_raw  = isset( $_POST['igfwc_amount'] ) ? sanitize_text_field( wp_unslash( $_POST['igfwc_amount'] ) ) : '';
		$due_date    = isset( $_POST['igfwc_due_date'] ) ? sanitize_text_field( wp_unslash( $_POST['igfwc_due_date'] ) ) : '';

		$suppliers = new IGFWC_Supplier_Repository();
		$supplier  = $supplier_id ? $suppliers->get( $supplier_id ) : null;
		if ( ! $supplier ) {
			$this->back_to_bills( 'pick_supplier' );
		}
		if ( '' === $label ) {
			$this->back_to_bills( 'label_needed' );
		}
		// WooCommerce's own decimal cleaner handles "1,200.50" style input.
		$amount = (float) wc_format_decimal( $amount_raw );
		if ( $amount <= 0 ) {
			$this->back_to_bills( 'amount_needed' );
		}
		if ( '' !== $due_date && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due_date ) ) {
			$this->back_to_bills( 'date_wrong' );
		}

		$data = array(
			'supplier_id'   => $supplier_id,
			'supplier_name' => $supplier->name,
			'label'         => $label,
			'amount'        => $amount,
			'due_date'      => $due_date,
		);

		$bills = new IGFWC_Bill_Repository();
		if ( $id > 0 ) {
			$existing = $bills->get( $id );
			if ( ! $existing || ! empty( $existing->paid_at ) ) {
				$this->back_to_bills( 'bill_not_found' );
			}
			$bills->update( $id, $data );
			$this->back_to_bills( 'bill_saved' );
		}
		$bills->create( $data );
		$this->back_to_bills( 'bill_added' );
	}

	/**
	 * "I paid this ✓".
	 */
	public function mark_paid() {
		$this->guard( 'igfwc_mark_bill_paid' );
		$id = $this->bill_id_from_request();
		if ( $id > 0 ) {
			$bills = new IGFWC_Bill_Repository();
			$bills->mark_paid( $id );
		}
		$this->back_to_bills( 'bill_paid' );
	}

	/**
	 * Undo a paid stamp (pressed by mistake).
	 */
	public function mark_unpaid() {
		$this->guard( 'igfwc_mark_bill_unpaid' );
		$id = $this->bill_id_from_request();
		if ( $id > 0 ) {
			$bills = new IGFWC_Bill_Repository();
			$bills->mark_unpaid( $id );
		}
		$this->back_to_bills( 'bill_unpaid' );
	}

	/**
	 * Remove a bill.
	 */
	public function delete_bill() {
		$this->guard( 'igfwc_delete_bill' );
		$id = $this->bill_id_from_request();
		if ( $id > 0 ) {
			$bills = new IGFWC_Bill_Repository();
			$bills->delete( $id );
		}
		$this->back_to_bills( 'bill_removed' );
	}
}
