<?php
/**
 * The "Bills to pay" screen: one job — see every supplier bill, its
 * pay-by date, and what you still have to pay. Late bills are red with
 * the words "Not paid yet — late!". Each unpaid bill carries one big
 * "I paid this ✓" button. The add/change form is at the bottom.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Bills_Screen {

	/**
	 * Render the screen.
	 */
	public function render() {
		if ( ! current_user_can( IGFWC_Admin_Menu::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to see this.', 'inventory-guardian-for-woocommerce' ) );
		}

		IGFWC_View::screen_open(
			__( 'Bills to pay', 'inventory-guardian-for-woocommerce' ),
			__( 'Every bill from your suppliers, with its pay-by date.', 'inventory-guardian-for-woocommerce' )
		);

		$bills_repo = new IGFWC_Bill_Repository();
		$bills      = $bills_repo->get_all();

		if ( empty( $bills ) ) {
			IGFWC_View::empty_state(
				__( 'No bills yet', 'inventory-guardian-for-woocommerce' ),
				__( 'When a supplier sends you a bill, add it below and we will watch its pay-by date for you.', 'inventory-guardian-for-woocommerce' )
			);
		} else {
			$this->bill_list( $bills );
		}

		$this->bill_form( $this->editing_bill() );
		IGFWC_View::screen_close();
	}

	/**
	 * The bill being changed, when ?edit= is in the URL.
	 *
	 * @return object|null
	 */
	private function editing_bill() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		if ( $id <= 0 ) {
			return null;
		}
		$bills = new IGFWC_Bill_Repository();
		$bill  = $bills->get( $id );
		return ( $bill && empty( $bill->paid_at ) ) ? $bill : null;
	}

	/**
	 * The list of bills, one card each.
	 *
	 * @param object[] $bills Bill rows.
	 */
	private function bill_list( $bills ) {
		foreach ( $bills as $bill ) {
			$paid = ! empty( $bill->paid_at );
			$late = IGFWC_Dates::bill_is_late( $bill );

			echo '<section class="igfwc-card igfwc-bill">';
			echo '<div class="igfwc-bill-head">';
			echo '<strong class="igfwc-bill-label">' . esc_html( $bill->label ) . '</strong>';
			echo '<span class="igfwc-bill-amount">' . wp_kses_post( IGFWC_Format::money( $bill->amount ) ) . '</span>';
			echo '</div>';
			echo '<p class="igfwc-bill-meta">'
				. esc_html(
					sprintf(
						/* translators: %s: supplier name. */
						__( 'From: %s', 'inventory-guardian-for-woocommerce' ),
						$bill->supplier_name
					)
				)
				. ' · ' . esc_html( IGFWC_Dates::bill_due_words( $bill ) )
				. '</p>';
			echo '<p>' . $this->status_badge( $bill, $paid, $late ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.

			if ( ! $paid ) {
				echo '<div class="igfwc-row-actions">';
				$this->small_action_form( 'igfwc_mark_bill_paid', 'igfwc_mark_bill_paid', (int) $bill->id, __( 'I paid this ✓', 'inventory-guardian-for-woocommerce' ), 'igfwc-btn igfwc-btn-main' );
				echo '<a class="igfwc-btn igfwc-btn-quiet" href="' . esc_url( IGFWC_View::screen_url( 'igfwc-bills', array( 'edit' => (int) $bill->id ) ) ) . '">'
					. esc_html__( 'Change', 'inventory-guardian-for-woocommerce' ) . '</a>';
				$this->small_action_form( 'igfwc_delete_bill', 'igfwc_delete_bill', (int) $bill->id, __( 'Remove', 'inventory-guardian-for-woocommerce' ), 'igfwc-btn igfwc-btn-quiet' );
				echo '</div>';
			} else {
				echo '<div class="igfwc-row-actions">';
				$this->small_action_form( 'igfwc_mark_bill_unpaid', 'igfwc_mark_bill_unpaid', (int) $bill->id, __( 'Not paid after all', 'inventory-guardian-for-woocommerce' ), 'igfwc-btn igfwc-btn-quiet' );
				echo '</div>';
			}
			echo '</section>';
		}
	}

	/**
	 * Red / yellow / green badge for a bill — always with words.
	 *
	 * @param object $bill Bill row.
	 * @param bool   $paid Is it paid?
	 * @param bool   $late Is it late?
	 * @return string HTML.
	 */
	private function status_badge( $bill, $paid, $late ) {
		if ( $paid ) {
			return IGFWC_View::badge( 'green', __( 'Paid ✓', 'inventory-guardian-for-woocommerce' ) );
		}
		if ( $late ) {
			return IGFWC_View::badge( 'red', __( 'Not paid yet — late!', 'inventory-guardian-for-woocommerce' ) );
		}
		return IGFWC_View::badge( 'yellow', __( 'Not paid yet', 'inventory-guardian-for-woocommerce' ) );
	}

	/**
	 * A small one-button POST form for a bill action.
	 *
	 * @param string $action      admin-post action name.
	 * @param string $nonce       Nonce action name.
	 * @param int    $bill_id     Bill id.
	 * @param string $button_text Button words.
	 * @param string $class       Button classes.
	 */
	private function small_action_form( $action, $nonce, $bill_id, $button_text, $class ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="igfwc-inline-form">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '" />';
		echo '<input type="hidden" name="igfwc_bill_id" value="' . esc_attr( $bill_id ) . '" />';
		wp_nonce_field( $nonce );
		echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $button_text ) . '</button>';
		echo '</form>';
	}

	/**
	 * The add-a-bill / change-a-bill form.
	 *
	 * @param object|null $editing Bill being changed, or null for a new one.
	 */
	private function bill_form( $editing ) {
		$suppliers = new IGFWC_Supplier_Repository();
		$all       = $suppliers->get_all();

		echo '<section class="igfwc-card">';
		echo '<h2>' . esc_html(
			$editing
				? __( 'Change this bill', 'inventory-guardian-for-woocommerce' )
				: __( 'Add a bill', 'inventory-guardian-for-woocommerce' )
		) . '</h2>';

		if ( empty( $all ) ) {
			echo '<p>' . esc_html__( 'Add a supplier first — a bill always belongs to a supplier.', 'inventory-guardian-for-woocommerce' ) . '</p>';
			echo '<a class="igfwc-btn igfwc-btn-main" href="' . esc_url( IGFWC_View::screen_url( 'igfwc-suppliers' ) ) . '">'
				. esc_html__( 'Add a supplier', 'inventory-guardian-for-woocommerce' ) . '</a>';
			echo '</section>';
			return;
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="igfwc-form">';
		echo '<input type="hidden" name="action" value="igfwc_save_bill" />';
		echo '<input type="hidden" name="igfwc_bill_id" value="' . esc_attr( $editing ? $editing->id : 0 ) . '" />';
		wp_nonce_field( 'igfwc_save_bill' );

		echo '<label class="igfwc-field"><span>' . esc_html__( 'Which supplier sent it?', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<select name="igfwc_supplier_id" required>';
		foreach ( $all as $supplier ) {
			echo '<option value="' . esc_attr( $supplier->id ) . '"'
				. selected( $editing ? (int) $editing->supplier_id : 0, (int) $supplier->id, false ) . '>'
				. esc_html( $supplier->name ) . '</option>';
		}
		echo '</select></label>';

		echo '<label class="igfwc-field"><span>' . esc_html__( 'What is this bill called?', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<input type="text" name="igfwc_label" required value="' . esc_attr( $editing ? $editing->label : '' )
			. '" placeholder="' . esc_attr__( 'Invoice 12', 'inventory-guardian-for-woocommerce' ) . '" /></label>';

		echo '<label class="igfwc-field"><span>' . esc_html__( 'How much is it for?', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<input type="text" inputmode="decimal" name="igfwc_amount" required value="'
			. esc_attr( $editing ? wc_format_decimal( $editing->amount ) : '' ) . '" /></label>';

		echo '<label class="igfwc-field"><span>' . esc_html__( 'Pay by which date?', 'inventory-guardian-for-woocommerce' ) . '</span>';
		echo '<input type="date" name="igfwc_due_date" value="' . esc_attr( $editing && $editing->due_date ? $editing->due_date : '' ) . '" /></label>';

		echo '<button type="submit" class="igfwc-btn igfwc-btn-main igfwc-btn-big">'
			. esc_html( $editing ? __( 'Save this bill ✓', 'inventory-guardian-for-woocommerce' ) : __( 'Add this bill ✓', 'inventory-guardian-for-woocommerce' ) )
			. '</button>';
		echo '</form>';
		echo '</section>';
	}
}
