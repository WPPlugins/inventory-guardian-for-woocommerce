<?php
/**
 * The "Running low — order more" screen: one job — turn low stock into
 * an order. Products are grouped by supplier; each group is one form
 * with one big button: "Make this order ✓". The quantities are already
 * worked out; the person can change a number before tapping.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Low_Stock_Screen {

	/**
	 * Render the screen.
	 */
	public function render() {
		if ( ! current_user_can( IGFWC_Admin_Menu::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to see this.', 'inventory-guardian-for-woocommerce' ) );
		}

		IGFWC_View::screen_open(
			__( 'Running low — order more', 'inventory-guardian-for-woocommerce' ),
			__( 'These products are running low. We worked out how many to order — change a number if you like, then tap the big button.', 'inventory-guardian-for-woocommerce' )
		);

		$service = new IGFWC_Low_Stock_Service();
		$data    = $service->grouped_low_stock();

		if ( 0 === $data['total_low'] ) {
			IGFWC_View::empty_state(
				__( 'Nothing is running low ✓', 'inventory-guardian-for-woocommerce' ),
				__( 'Every product that tracks stock has enough. Products only appear here when they reach the low-stock line you set in WooCommerce.', 'inventory-guardian-for-woocommerce' )
			);
			IGFWC_View::screen_close();
			return;
		}

		foreach ( $data['groups'] as $group ) {
			if ( null === $group['supplier'] ) {
				$this->no_supplier_group( $group['items'] );
			} else {
				$this->supplier_group( $group['supplier'], $group['items'] );
			}
		}

		IGFWC_View::screen_close();
	}

	/**
	 * One supplier's low products, as one order form.
	 *
	 * @param object $supplier Supplier row.
	 * @param array  $items    Low-stock items from the service.
	 */
	private function supplier_group( $supplier, $items ) {
		echo '<section class="igfwc-card">';
		echo '<h2>' . sprintf(
			/* translators: %s: supplier name. */
			esc_html__( 'Buy from: %s', 'inventory-guardian-for-woocommerce' ),
			esc_html( $supplier->name )
		) . '</h2>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="igfwc_make_order" />';
		echo '<input type="hidden" name="igfwc_supplier_id" value="' . esc_attr( $supplier->id ) . '" />';
		wp_nonce_field( 'igfwc_make_order' );

		echo '<table class="igfwc-table"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Product', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Left', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Order this many', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $items as $item ) {
			$product = $item['product'];
			echo '<tr>';
			$left_words = sprintf(
				/* translators: %s: number left in stock, formatted. */
				__( 'Only %s left!', 'inventory-guardian-for-woocommerce' ),
				IGFWC_Format::number( $item['left'] )
			);
			$left_badge = IGFWC_View::badge( $item['very_low'] ? 'red' : 'yellow', $left_words );
			echo '<td><strong>' . esc_html( $product->get_name() ) . '</strong></td>';
			echo '<td>' . $left_badge . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes its words.
			echo '<td><label class="screen-reader-text" for="igfwc-qty-' . esc_attr( $product->get_id() ) . '">'
				. esc_html__( 'How many to order', 'inventory-guardian-for-woocommerce' ) . '</label>';
			echo '<input class="igfwc-qty" type="number" min="0" step="1" id="igfwc-qty-' . esc_attr( $product->get_id() )
				. '" name="igfwc_qty[' . esc_attr( $product->get_id() ) . ']" value="' . esc_attr( $item['order_qty'] ) . '" /></td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
		echo '<button type="submit" class="igfwc-btn igfwc-btn-main igfwc-btn-big">' . esc_html__( 'Make this order ✓', 'inventory-guardian-for-woocommerce' ) . '</button>';
		echo '<p class="igfwc-note">' . esc_html__( 'Making an order does not send anything. You can see it, print it, and tell your supplier yourself — then mark it "Sent" in Orders.', 'inventory-guardian-for-woocommerce' ) . '</p>';
		echo '</form>';
		echo '</section>';
	}

	/**
	 * Low products that have no supplier yet: they cannot be ordered
	 * until the shop says who they buy each one from.
	 *
	 * @param array $items Low-stock items from the service.
	 */
	private function no_supplier_group( $items ) {
		echo '<section class="igfwc-card igfwc-card-warn">';
		echo '<h2>' . esc_html__( 'These have no supplier yet', 'inventory-guardian-for-woocommerce' ) . '</h2>';
		echo '<p>' . esc_html__( 'Tell us who you buy each one from, and it will move into that supplier\'s list above. Open the product, and set "Buy this from" in the Inventory tab.', 'inventory-guardian-for-woocommerce' ) . '</p>';
		echo '<ul class="igfwc-plain-list">';
		foreach ( $items as $item ) {
			$product = $item['product'];
			echo '<li><a href="' . esc_url( get_edit_post_link( $product->get_id() ) ) . '">'
				. esc_html( $product->get_name() ) . '</a> — '
				. esc_html(
					sprintf(
						/* translators: %s: number left in stock, formatted. */
						__( 'Only %s left!', 'inventory-guardian-for-woocommerce' ),
						IGFWC_Format::number( $item['left'] )
					)
				) . '</li>';
		}
		echo '</ul>';
		echo '</section>';
	}
}
