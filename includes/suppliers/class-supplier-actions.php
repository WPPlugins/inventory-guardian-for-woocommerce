<?php
/**
 * The things you can DO with suppliers: save (add or change) and remove.
 * Every action checks the nonce and the capability first.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Supplier_Actions {

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce is verified for every handler in this file before any input is read (guard() / check_admin_referer, or WooCommerce's own product save nonce for the product fields).

	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Hook the actions. Called by the plugin loader.
	 */
	public function register() {
		add_action( 'admin_post_igfwc_save_supplier', array( $this, 'save_supplier' ) );
		add_action( 'admin_post_igfwc_delete_supplier', array( $this, 'delete_supplier' ) );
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
	 * Go back to the Suppliers screen with a result word in the URL.
	 *
	 * @param string $msg Result word.
	 */
	private function back_to_suppliers( $msg ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'igfwc-suppliers',
					'igfwc_msg' => $msg,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Read and clean the supplier form fields from the request.
	 *
	 * @return array Keys: name, email, phone, notes.
	 */
	private function fields_from_request() {
		return array(
			'name'  => isset( $_POST['igfwc_name'] ) ? sanitize_text_field( wp_unslash( $_POST['igfwc_name'] ) ) : '',
			'email' => isset( $_POST['igfwc_email'] ) ? sanitize_email( wp_unslash( $_POST['igfwc_email'] ) ) : '',
			'phone' => isset( $_POST['igfwc_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['igfwc_phone'] ) ) : '',
			'notes' => isset( $_POST['igfwc_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['igfwc_notes'] ) ) : '',
		);
	}

	/**
	 * Add a new supplier, or save changes to an existing one.
	 */
	public function save_supplier() {
		$this->guard( 'igfwc_save_supplier' );
		$id   = isset( $_POST['igfwc_supplier_id'] ) ? absint( $_POST['igfwc_supplier_id'] ) : 0;
		$data = $this->fields_from_request();

		if ( '' === $data['name'] ) {
			$this->back_to_suppliers( 'name_needed' );
		}

		$repo = new IGFWC_Supplier_Repository();
		if ( $id > 0 ) {
			$repo->update( $id, $data );
			$this->back_to_suppliers( 'supplier_saved' );
		}
		$repo->create( $data );
		$this->back_to_suppliers( 'supplier_added' );
	}

	/**
	 * Remove a supplier. Old orders and bills keep the supplier's name
	 * as it was, so history still reads correctly.
	 */
	public function delete_supplier() {
		$this->guard( 'igfwc_delete_supplier' );
		$id = isset( $_POST['igfwc_supplier_id'] ) ? absint( $_POST['igfwc_supplier_id'] ) : 0;
		if ( $id > 0 ) {
			$repo = new IGFWC_Supplier_Repository();
			$repo->delete( $id );
		}
		$this->back_to_suppliers( 'supplier_removed' );
	}
}
