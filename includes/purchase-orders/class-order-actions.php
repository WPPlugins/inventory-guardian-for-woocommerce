<?php
/**
 * The things you can DO with supplier orders: make one from the
 * low-stock list, mark it sent, and mark it arrived (which puts the
 * stock back into WooCommerce).
 *
 * Every action checks the nonce and the capability before touching
 * anything. Actions end in a redirect back to a screen with a plain
 * "done" message in the URL.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Order_Actions {

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce is verified for every handler in this file before any input is read (guard() / check_admin_referer, or WooCommerce's own product save nonce for the product fields).

	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Hook the three actions. Called by the plugin loader.
	 */
	public function register() {
		add_action( 'admin_post_igfwc_make_order', array( $this, 'make_order' ) );
		add_action( 'admin_post_igfwc_mark_sent', array( $this, 'mark_sent' ) );
		add_action( 'admin_post_igfwc_mark_arrived', array( $this, 'mark_arrived' ) );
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
	 * Go back to a screen with a result word in the URL.
	 *
	 * @param string $page  Our screen slug.
	 * @param string $msg   Result word the screen turns into a message.
	 * @param array  $extra Extra query args.
	 */
	private function back_to( $page, $msg, $extra = array() ) {
		$args = array_merge(
			array(
				'page'   => $page,
				'igfwc_msg' => $msg,
			),
			$extra
		);
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Make an order from the low-stock screen: one supplier, the lines
	 * and quantities that were on the form.
	 */
	public function make_order() {
		$this->guard( 'igfwc_make_order' );

		$supplier_id = isset( $_POST['igfwc_supplier_id'] ) ? absint( $_POST['igfwc_supplier_id'] ) : 0;
		// Quantities arrive as igfwc_qty[product_id] = number.
		$posted_qty = isset( $_POST['igfwc_qty'] ) && is_array( $_POST['igfwc_qty'] )
			? wp_unslash( $_POST['igfwc_qty'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is absint-ed below.
			: array();

		$suppliers = new IGFWC_Supplier_Repository();
		$supplier  = $supplier_id ? $suppliers->get( $supplier_id ) : null;
		if ( ! $supplier ) {
			$this->back_to( 'igfwc-low-stock', 'no_supplier' );
		}

		$items = array();
		foreach ( $posted_qty as $product_id => $qty ) {
			$qty     = absint( $qty );
			$product = wc_get_product( absint( $product_id ) );
			if ( $qty <= 0 || ! $product ) {
				continue;
			}
			// Only order things that really belong to this supplier.
			if ( IGFWC_Stock::supplier_id_for( $product ) !== $supplier_id ) {
				continue;
			}
			$items[] = array(
				'product_id'   => $product->get_id(),
				'product_name' => $product->get_name(),
				'qty_ordered'  => $qty,
				'unit_cost'    => (float) $product->get_meta( '_igfwc_cost_price' ),
			);
		}

		if ( empty( $items ) ) {
			$this->back_to( 'igfwc-low-stock', 'nothing_to_order' );
		}

		$orders   = new IGFWC_Purchase_Order_Repository();
		$order_id = $orders->create( $supplier_id, $supplier->name, $items );
		if ( ! $order_id ) {
			$this->back_to( 'igfwc-low-stock', 'order_failed' );
		}
		$this->back_to( 'igfwc-orders', 'order_made', array( 'order' => $order_id ) );
	}

	/**
	 * Mark an order "Sent — on its way".
	 */
	public function mark_sent() {
		$this->guard( 'igfwc_mark_sent' );
		$order_id = isset( $_POST['igfwc_order_id'] ) ? absint( $_POST['igfwc_order_id'] ) : 0;

		$orders = new IGFWC_Purchase_Order_Repository();
		$order  = $orders->get( $order_id );
		if ( $order && 'not_sent' === $order->status ) {
			$orders->set_status( $order_id, 'sent' );
			$this->back_to( 'igfwc-orders', 'order_sent', array( 'order' => $order_id ) );
		}
		$this->back_to( 'igfwc-orders', 'order_not_found', array( 'order' => $order_id ) );
	}

	/**
	 * Mark an order "Arrived ✓" and put every line's stock back into
	 * WooCommerce. Receiving is all-or-nothing per order in v1.
	 */
	public function mark_arrived() {
		$this->guard( 'igfwc_mark_arrived' );
		$order_id = isset( $_POST['igfwc_order_id'] ) ? absint( $_POST['igfwc_order_id'] ) : 0;

		$orders = new IGFWC_Purchase_Order_Repository();
		$order  = $orders->get( $order_id );
		if ( ! $order || 'arrived' === $order->status ) {
			$this->back_to( 'igfwc-orders', 'order_not_found', array( 'order' => $order_id ) );
		}

		foreach ( $orders->get_items( $order_id ) as $item ) {
			IGFWC_Stock::add_stock( (int) $item->product_id, (int) $item->qty_ordered );
			$orders->set_item_received( (int) $item->id, (int) $item->qty_ordered );
		}
		$orders->set_status( $order_id, 'arrived' );
		$this->back_to( 'igfwc-orders', 'order_arrived', array( 'order' => $order_id ) );
	}
}
