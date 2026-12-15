<?php
/**
 * The Guardian fields on the WooCommerce product edit screen, inside
 * the Inventory tab: which supplier you buy this from, the level to
 * order back up to, and what one costs you.
 *
 * Saving rides on WooCommerce's own product save, which already checks
 * its nonce; we still check the capability ourselves.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Product_Fields {

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce is verified for every handler in this file before any input is read (guard() / check_admin_referer, or WooCommerce's own product save nonce for the product fields).

	/**
	 * Hook the fields. Called by the plugin loader.
	 */
	public function register() {
		add_action( 'woocommerce_product_options_inventory_product_data', array( $this, 'render_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_fields' ) );
	}

	/**
	 * Show the three fields under the product's stock fields.
	 */
	public function render_fields() {
		global $post;

		$suppliers = new IGFWC_Supplier_Repository();
		$options   = array( 0 => __( 'No supplier yet', 'inventory-guardian-for-woocommerce' ) );
		foreach ( $suppliers->get_all() as $supplier ) {
			$options[ (int) $supplier->id ] = $supplier->name;
		}

		echo '<div class="options_group igfwc-product-fields">';
		echo '<p class="form-field"><strong>' . esc_html__( 'Inventory Guardian', 'inventory-guardian-for-woocommerce' ) . '</strong></p>';

		woocommerce_wp_select(
			array(
				'id'          => '_igfwc_supplier_id',
				'label'       => __( 'Buy this from', 'inventory-guardian-for-woocommerce' ),
				'options'     => $options,
				'value'       => get_post_meta( $post->ID, '_igfwc_supplier_id', true ),
				'description' => __( 'The supplier you order this product from.', 'inventory-guardian-for-woocommerce' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'                => '_igfwc_order_up_to',
				'label'             => __( 'Order back up to', 'inventory-guardian-for-woocommerce' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '1',
				),
				'value'             => get_post_meta( $post->ID, '_igfwc_order_up_to', true ),
				'description'       => __( 'When this runs low, we work out how many to order to get back to this many. Leave empty and we use three times the low-stock line.', 'inventory-guardian-for-woocommerce' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => '_igfwc_cost_price',
				'label'       => __( 'You pay your supplier for one', 'inventory-guardian-for-woocommerce' ),
				'data_type'   => 'price',
				'value'       => get_post_meta( $post->ID, '_igfwc_cost_price', true ),
				'description' => __( 'Your cost for one of these. Used only to show order totals.', 'inventory-guardian-for-woocommerce' ),
			)
		);

		echo '</div>';
	}

	/**
	 * Save the three fields with the product.
	 *
	 * @param int $product_id Product being saved.
	 */
	public function save_fields( $product_id ) {
		if ( ! current_user_can( 'edit_product', $product_id ) ) {
			return;
		}

		$supplier_id = isset( $_POST['_igfwc_supplier_id'] ) ? absint( $_POST['_igfwc_supplier_id'] ) : 0;
		update_post_meta( $product_id, '_igfwc_supplier_id', $supplier_id );

		$order_up_to = isset( $_POST['_igfwc_order_up_to'] ) ? absint( $_POST['_igfwc_order_up_to'] ) : 0;
		update_post_meta( $product_id, '_igfwc_order_up_to', $order_up_to );

		$cost_raw = isset( $_POST['_igfwc_cost_price'] )
			? sanitize_text_field( wp_unslash( $_POST['_igfwc_cost_price'] ) )
			: '';
		update_post_meta( $product_id, '_igfwc_cost_price', '' === $cost_raw ? '' : wc_format_decimal( $cost_raw ) );
	}
}
