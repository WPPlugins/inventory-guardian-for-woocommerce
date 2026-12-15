<?php
/**
 * The Today screen: one job — show what needs you now.
 * Three cards: running low, bills to pay soon, and the money you
 * still have to pay. Each card ends with the one big button that
 * takes you to the screen that fixes it.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Today_Screen {

	/**
	 * Render the screen.
	 */
	public function render() {
		if ( ! current_user_can( IGFWC_Admin_Menu::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to see this.', 'inventory-guardian-for-woocommerce' ) );
		}

		IGFWC_View::screen_open(
			__( 'Today', 'inventory-guardian-for-woocommerce' ),
			__( 'Here is what needs you now.', 'inventory-guardian-for-woocommerce' )
		);

		$this->running_low_card();
		$this->bills_card();
		$this->money_card();

		IGFWC_View::screen_close();
	}

	/**
	 * Card 1: how many products are running low.
	 */
	private function running_low_card() {
		$service = new IGFWC_Low_Stock_Service();
		$count   = $service->low_count();

		echo '<section class="igfwc-card">';
		echo '<h2>' . esc_html__( 'Running low — order more', 'inventory-guardian-for-woocommerce' ) . '</h2>';
		if ( 0 === $count ) {
			echo '<p class="igfwc-big">' . esc_html__( 'Nothing is running low ✓', 'inventory-guardian-for-woocommerce' ) . '</p>';
			echo '<p>' . esc_html__( 'Every product has enough stock.', 'inventory-guardian-for-woocommerce' ) . '</p>';
		} else {
			echo '<p class="igfwc-big igfwc-red-text">' . sprintf(
				/* translators: %s: number of products, formatted. */
				esc_html( _n( 'Only a little left of %s product!', 'Only a little left of %s products!', $count, 'inventory-guardian-for-woocommerce' ) ),
				esc_html( IGFWC_Format::number( $count ) )
			) . '</p>';
			echo '<p>' . esc_html__( 'See what is running low, grouped by supplier, and make an order in one tap.', 'inventory-guardian-for-woocommerce' ) . '</p>';
			echo '<a class="igfwc-btn igfwc-btn-main" href="' . esc_url( IGFWC_View::screen_url( 'igfwc-low-stock' ) ) . '">'
				. esc_html__( 'See what is running low', 'inventory-guardian-for-woocommerce' ) . '</a>';
		}
		echo '</section>';
	}

	/**
	 * Card 2: late bills and bills to pay soon.
	 */
	private function bills_card() {
		$bills = new IGFWC_Bill_Repository();
		$late  = 0;
		$soon  = 0;
		foreach ( $bills->get_unpaid() as $bill ) {
			if ( IGFWC_Dates::bill_is_late( $bill ) ) {
				$late++;
			} elseif ( IGFWC_Dates::bill_is_due_soon( $bill ) ) {
				$soon++;
			}
		}

		echo '<section class="igfwc-card">';
		echo '<h2>' . esc_html__( 'Bills to pay', 'inventory-guardian-for-woocommerce' ) . '</h2>';
		if ( 0 === $late && 0 === $soon ) {
			echo '<p class="igfwc-big">' . esc_html__( 'No bills need paying soon ✓', 'inventory-guardian-for-woocommerce' ) . '</p>';
		} else {
			if ( $late > 0 ) {
				echo '<p class="igfwc-big igfwc-red-text">' . sprintf(
					/* translators: %s: number of bills, formatted. */
					esc_html( _n( '%s bill is late!', '%s bills are late!', $late, 'inventory-guardian-for-woocommerce' ) ),
					esc_html( IGFWC_Format::number( $late ) )
				) . '</p>';
			}
			if ( $soon > 0 ) {
				echo '<p class="igfwc-big igfwc-yellow-text">' . sprintf(
					/* translators: %s: number of bills, formatted. */
					esc_html( _n( '%s bill to pay in the next 7 days', '%s bills to pay in the next 7 days', $soon, 'inventory-guardian-for-woocommerce' ) ),
					esc_html( IGFWC_Format::number( $soon ) )
				) . '</p>';
			}
			echo '<a class="igfwc-btn igfwc-btn-main" href="' . esc_url( IGFWC_View::screen_url( 'igfwc-bills' ) ) . '">'
				. esc_html__( 'See bills to pay', 'inventory-guardian-for-woocommerce' ) . '</a>';
		}
		echo '</section>';
	}

	/**
	 * Card 3: money you still have to pay — the biggest number.
	 */
	private function money_card() {
		$bills = new IGFWC_Bill_Repository();
		$total = $bills->total_unpaid();

		echo '<section class="igfwc-card">';
		echo '<h2>' . esc_html__( 'Money you still have to pay', 'inventory-guardian-for-woocommerce' ) . '</h2>';
		if ( $total <= 0 ) {
			echo '<p class="igfwc-big">' . esc_html__( 'You owe nothing ✓', 'inventory-guardian-for-woocommerce' ) . '</p>';
			echo '<p>' . esc_html__( 'Every bill is paid.', 'inventory-guardian-for-woocommerce' ) . '</p>';
		} else {
			echo '<p class="igfwc-huge">' . wp_kses_post( IGFWC_Format::money( $total ) ) . '</p>';
			echo '<p>' . esc_html__( 'This is all your unpaid bills added together.', 'inventory-guardian-for-woocommerce' ) . '</p>';
			echo '<a class="igfwc-btn igfwc-btn-main" href="' . esc_url( IGFWC_View::screen_url( 'igfwc-spend' ) ) . '">'
				. esc_html__( 'See where money went', 'inventory-guardian-for-woocommerce' ) . '</a>';
		}
		echo '</section>';
	}
}
