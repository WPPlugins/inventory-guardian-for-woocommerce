<?php
/**
 * The Orders screen: one job — see every order you made to a supplier
 * and where each one is. Without an ?order= in the URL it lists all
 * orders; with one, it shows that order's lines and its next big
 * button (Mark as sent / It arrived ✓).
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Orders_Screen {

	/**
	 * Words + colour for each order state.
	 *
	 * @param string $status Stored status.
	 * @return array Keys: words, tone.
	 */
	public static function status_badge( $status ) {
		switch ( $status ) {
			case 'sent':
				return array(
					'words' => __( 'Sent — on its way', 'inventory-guardian-for-woocommerce' ),
					'tone'  => 'blue',
				);
			case 'arrived':
				return array(
					'words' => __( 'Arrived ✓', 'inventory-guardian-for-woocommerce' ),
					'tone'  => 'green',
				);
			default:
				return array(
					'words' => __( 'Not sent yet', 'inventory-guardian-for-woocommerce' ),
					'tone'  => 'yellow',
				);
		}
	}

	/**
	 * Render the screen.
	 */
	public function render() {
		if ( ! current_user_can( IGFWC_Admin_Menu::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to see this.', 'inventory-guardian-for-woocommerce' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
		if ( $order_id > 0 ) {
			$this->render_one( $order_id );
			return;
		}

		IGFWC_View::screen_open(
			__( 'Orders', 'inventory-guardian-for-woocommerce' ),
			__( 'Every order you made to a supplier, and where each one is.', 'inventory-guardian-for-woocommerce' )
		);

		$orders = new IGFWC_Purchase_Order_Repository();
		$all    = $orders->get_all();

		if ( empty( $all ) ) {
			IGFWC_View::empty_state(
				__( 'No orders yet', 'inventory-guardian-for-woocommerce' ),
				__( 'When something runs low, make your first order from the Running low screen.', 'inventory-guardian-for-woocommerce' ),
				__( 'See what is running low', 'inventory-guardian-for-woocommerce' ),
				IGFWC_View::screen_url( 'igfwc-low-stock' )
			);
			IGFWC_View::screen_close();
			return;
		}

		echo '<table class="igfwc-table"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Order', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Supplier', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Made on', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Where it is', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col"><span class="screen-reader-text">' . esc_html__( 'Open', 'inventory-guardian-for-woocommerce' ) . '</span></th>';
		echo '</tr></thead><tbody>';

		foreach ( $all as $order ) {
			$badge = self::status_badge( $order->status );
			echo '<tr>';
			echo '<td><strong>#' . esc_html( $order->id ) . '</strong></td>';
			echo '<td>' . esc_html( $order->supplier_name ) . '</td>';
			echo '<td>' . esc_html( IGFWC_Format::date( $order->created_at ) ) . '</td>';
			echo '<td>' . IGFWC_View::badge( $badge['tone'], $badge['words'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
			echo '<td><a class="igfwc-btn igfwc-btn-small" href="' . esc_url( IGFWC_View::screen_url( 'igfwc-orders', array( 'order' => (int) $order->id ) ) ) . '">'
				. esc_html__( 'Open', 'inventory-guardian-for-woocommerce' ) . '</a></td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
		IGFWC_View::screen_close();
	}

	/**
	 * Show one order: its lines, its total, and the one next action.
	 *
	 * @param int $order_id Order id.
	 */
	private function render_one( $order_id ) {
		$orders = new IGFWC_Purchase_Order_Repository();
		$order  = $orders->get( $order_id );

		IGFWC_View::screen_open(
			/* translators: %s: order number. */
			sprintf( __( 'Order #%s', 'inventory-guardian-for-woocommerce' ), IGFWC_Format::number( $order_id ) ),
			''
		);

		if ( ! $order ) {
			IGFWC_View::empty_state(
				__( 'We could not find that order', 'inventory-guardian-for-woocommerce' ),
				__( 'It may have been removed.', 'inventory-guardian-for-woocommerce' ),
				__( 'Back to Orders', 'inventory-guardian-for-woocommerce' ),
				IGFWC_View::screen_url( 'igfwc-orders' )
			);
			IGFWC_View::screen_close();
			return;
		}

		$badge = self::status_badge( $order->status );
		echo '<p class="igfwc-order-meta">'
			. esc_html(
				sprintf(
					/* translators: %s: supplier name. */
					__( 'Buy from: %s', 'inventory-guardian-for-woocommerce' ),
					$order->supplier_name
				)
			)
			. ' · ' . esc_html(
				sprintf(
					/* translators: %s: date. */
					__( 'Made on %s', 'inventory-guardian-for-woocommerce' ),
					IGFWC_Format::date( $order->created_at )
				)
			)
			. ' · ' . IGFWC_View::badge( $badge['tone'], $badge['words'] ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
			. '</p>';

		echo '<table class="igfwc-table"><thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Product', 'inventory-guardian-for-woocommerce' ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'How many', 'inventory-guardian-for-woocommerce' ) . '</th>';
		if ( 'arrived' === $order->status ) {
			echo '<th scope="col">' . esc_html__( 'Arrived', 'inventory-guardian-for-woocommerce' ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $orders->get_items( $order_id ) as $item ) {
			echo '<tr>';
			echo '<td><strong>' . esc_html( $item->product_name ) . '</strong></td>';
			echo '<td>' . esc_html( IGFWC_Format::number( (int) $item->qty_ordered ) ) . '</td>';
			if ( 'arrived' === $order->status ) {
				echo '<td>' . esc_html( IGFWC_Format::number( (int) $item->qty_received ) ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';

		$total = $orders->total_for( $order_id );
		if ( $total > 0 ) {
			echo '<p class="igfwc-total">' . esc_html__( 'Order total:', 'inventory-guardian-for-woocommerce' ) . ' <strong>'
				. wp_kses_post( IGFWC_Format::money( $total ) ) . '</strong></p>';
		}

		$this->next_step_button( $order );
		echo '<p><a href="' . esc_url( IGFWC_View::screen_url( 'igfwc-orders' ) ) . '">'
			. esc_html__( '← Back to all orders', 'inventory-guardian-for-woocommerce' ) . '</a></p>';

		IGFWC_View::screen_close();
	}

	/**
	 * The one big next-step button for an order's state.
	 *
	 * @param object $order Order row.
	 */
	private function next_step_button( $order ) {
		if ( 'not_sent' === $order->status ) {
			echo '<p class="igfwc-note">' . esc_html__( 'Tell your supplier about this order yourself (phone, email or message), then tap:', 'inventory-guardian-for-woocommerce' ) . '</p>';
			$this->action_form( 'igfwc_mark_sent', 'igfwc_mark_sent', $order->id, __( 'I told my supplier — mark as sent', 'inventory-guardian-for-woocommerce' ) );
		} elseif ( 'sent' === $order->status ) {
			echo '<p class="igfwc-note">' . esc_html__( 'When the boxes arrive at your shop, tap this and the stock goes back into your shop by itself:', 'inventory-guardian-for-woocommerce' ) . '</p>';
			$this->action_form( 'igfwc_mark_arrived', 'igfwc_mark_arrived', $order->id, __( 'It arrived ✓ — put the stock in', 'inventory-guardian-for-woocommerce' ) );
		} else {
			echo '<p class="igfwc-note">' . esc_html__( 'This order is finished. Its stock is in your shop.', 'inventory-guardian-for-woocommerce' ) . '</p>';
		}
	}

	/**
	 * A one-button POST form for an order action.
	 *
	 * @param string $action      admin-post action name.
	 * @param string $nonce       Nonce action name.
	 * @param int    $order_id    Order id.
	 * @param string $button_text Button words.
	 */
	private function action_form( $action, $nonce, $order_id, $button_text ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '" />';
		echo '<input type="hidden" name="igfwc_order_id" value="' . esc_attr( $order_id ) . '" />';
		wp_nonce_field( $nonce );
		echo '<button type="submit" class="igfwc-btn igfwc-btn-main igfwc-btn-big">' . esc_html( $button_text ) . '</button>';
		echo '</form>';
	}
}
