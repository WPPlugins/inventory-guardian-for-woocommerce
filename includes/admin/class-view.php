<?php
/**
 * Small shared pieces every Guardian screen is built from: the screen
 * heading, colour badges (always with words — colour alone is never
 * the message), big buttons, and the plain "done" messages that appear
 * after an action.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_View {

	/**
	 * Open a screen: wrapper, big title, one-line explanation of the
	 * one job this screen does.
	 *
	 * @param string $title The screen's name, in our words.
	 * @param string $intro One plain sentence: what this screen is for.
	 */
	public static function screen_open( $title, $intro ) {
		echo '<div class="wrap igfwc-screen">';
		echo '<h1 class="igfwc-title">' . esc_html( $title ) . '</h1>';
		if ( '' !== $intro ) {
			echo '<p class="igfwc-intro">' . esc_html( $intro ) . '</p>';
		}
		self::result_message();
	}

	/**
	 * Close a screen opened with screen_open().
	 */
	public static function screen_close() {
		echo '</div>';
	}

	/**
	 * Turn the igfwc_msg word in the URL (put there by our actions) into a
	 * plain green "done" box — or a red one when something went wrong.
	 * The word list is fixed; unknown words show nothing.
	 */
	public static function result_message() {
		if ( ! isset( $_GET['igfwc_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, no state change.
			return;
		}
		$key = sanitize_key( wp_unslash( $_GET['igfwc_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$good = array(
			'order_made'       => __( 'Your order is made ✓ It is in Orders, as "Not sent yet".', 'inventory-guardian-for-woocommerce' ),
			'order_sent'       => __( 'Order marked as sent ✓', 'inventory-guardian-for-woocommerce' ),
			'order_arrived'    => __( 'Order marked as arrived ✓ The stock is back in your shop.', 'inventory-guardian-for-woocommerce' ),
			'supplier_added'   => __( 'Supplier added ✓', 'inventory-guardian-for-woocommerce' ),
			'supplier_saved'   => __( 'Supplier saved ✓', 'inventory-guardian-for-woocommerce' ),
			'supplier_removed' => __( 'Supplier removed ✓ Old orders and bills still show their name.', 'inventory-guardian-for-woocommerce' ),
			'bill_added'       => __( 'Bill added ✓', 'inventory-guardian-for-woocommerce' ),
			'bill_saved'       => __( 'Bill saved ✓', 'inventory-guardian-for-woocommerce' ),
			'bill_paid'        => __( 'Bill marked as paid ✓', 'inventory-guardian-for-woocommerce' ),
			'bill_unpaid'      => __( 'Bill is back to "Not paid yet".', 'inventory-guardian-for-woocommerce' ),
			'bill_removed'     => __( 'Bill removed ✓', 'inventory-guardian-for-woocommerce' ),
		);
		$bad  = array(
			'no_supplier'      => __( 'Pick a supplier first.', 'inventory-guardian-for-woocommerce' ),
			'pick_supplier'    => __( 'Pick a supplier first.', 'inventory-guardian-for-woocommerce' ),
			'nothing_to_order' => __( 'There was nothing to order. Set a number bigger than 0 next to at least one product.', 'inventory-guardian-for-woocommerce' ),
			'order_failed'     => __( 'Sorry, the order could not be made. Please try again.', 'inventory-guardian-for-woocommerce' ),
			'order_not_found'  => __( 'We could not find that order, or it is already finished.', 'inventory-guardian-for-woocommerce' ),
			'name_needed'      => __( 'A supplier needs a name. Please type the name and try again.', 'inventory-guardian-for-woocommerce' ),
			'label_needed'     => __( 'Give the bill a short name, like "Invoice 12", and try again.', 'inventory-guardian-for-woocommerce' ),
			'amount_needed'    => __( 'Type how much the bill is for — a number bigger than 0.', 'inventory-guardian-for-woocommerce' ),
			'date_wrong'       => __( 'That pay-by date does not look right. Please pick the date again.', 'inventory-guardian-for-woocommerce' ),
			'bill_not_found'   => __( 'We could not find that bill, or it is already paid.', 'inventory-guardian-for-woocommerce' ),
			'file_wrong'       => __( 'That file could not be used. Please pick a .csv file and try again.', 'inventory-guardian-for-woocommerce' ),
		);

		if ( isset( $good[ $key ] ) ) {
			echo '<div class="igfwc-result igfwc-result-good" role="status">' . esc_html( $good[ $key ] ) . '</div>';
		} elseif ( isset( $bad[ $key ] ) ) {
			echo '<div class="igfwc-result igfwc-result-bad" role="alert">' . esc_html( $bad[ $key ] ) . '</div>';
		}
	}

	/**
	 * A colour badge with words. $tone: red, yellow, green, blue.
	 *
	 * @param string $tone Colour meaning.
	 * @param string $words The words — these carry the message.
	 * @return string HTML.
	 */
	public static function badge( $tone, $words ) {
		return '<span class="igfwc-badge igfwc-badge-' . esc_attr( $tone ) . '">' . esc_html( $words ) . '</span>';
	}

	/**
	 * A friendly "nothing here yet" card with the one right next step.
	 *
	 * @param string $title     Big line.
	 * @param string $words     One plain sentence.
	 * @param string $btn_label Button words ('' for no button).
	 * @param string $btn_url   Button link.
	 */
	public static function empty_state( $title, $words, $btn_label = '', $btn_url = '' ) {
		echo '<div class="igfwc-empty">';
		echo '<p class="igfwc-empty-title">' . esc_html( $title ) . '</p>';
		echo '<p>' . esc_html( $words ) . '</p>';
		if ( '' !== $btn_label && '' !== $btn_url ) {
			echo '<a class="igfwc-btn igfwc-btn-main" href="' . esc_url( $btn_url ) . '">' . esc_html( $btn_label ) . '</a>';
		}
		echo '</div>';
	}

	/**
	 * A link to one of our screens.
	 *
	 * @param string $page Screen slug, e.g. 'igfwc-bills'.
	 * @param array  $extra Extra query args.
	 * @return string URL.
	 */
	public static function screen_url( $page, $extra = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $extra ), admin_url( 'admin.php' ) );
	}
}
