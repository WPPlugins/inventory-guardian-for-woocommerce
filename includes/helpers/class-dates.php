<?php
/**
 * Small date helpers for bills: is it late, is it due soon, and how to
 * say it in plain words.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Dates {

	/**
	 * Today, in the shop's timezone, as Y-m-d.
	 *
	 * @return string
	 */
	public static function today() {
		return current_time( 'Y-m-d' );
	}

	/**
	 * Whole days between a due date and today.
	 * Positive = days left, 0 = due today, negative = days late.
	 *
	 * @param string $due_date Y-m-d.
	 * @return int|null Null when there is no due date.
	 */
	public static function days_until_due( $due_date ) {
		if ( empty( $due_date ) || '0000-00-00' === $due_date ) {
			return null;
		}
		$due   = new DateTime( $due_date, wp_timezone() );
		$today = new DateTime( self::today(), wp_timezone() );
		return (int) $today->diff( $due )->format( '%R%a' );
	}

	/**
	 * Is this unpaid bill past its pay-by date?
	 *
	 * @param object $bill Row from the bills table.
	 * @return bool
	 */
	public static function bill_is_late( $bill ) {
		if ( ! empty( $bill->paid_at ) ) {
			return false;
		}
		$days = self::days_until_due( $bill->due_date );
		return null !== $days && $days < 0;
	}

	/**
	 * Is this unpaid bill due today or within the next $days days?
	 *
	 * @param object $bill Row from the bills table.
	 * @param int    $days Look-ahead window.
	 * @return bool
	 */
	public static function bill_is_due_soon( $bill, $days = 7 ) {
		if ( ! empty( $bill->paid_at ) ) {
			return false;
		}
		$left = self::days_until_due( $bill->due_date );
		return null !== $left && $left >= 0 && $left <= $days;
	}

	/**
	 * Plain-words pay-by line for a bill, e.g. "Pay by 12 Dec 2026",
	 * "Pay by today!", "3 days late!".
	 *
	 * @param object $bill Row from the bills table.
	 * @return string
	 */
	public static function bill_due_words( $bill ) {
		if ( ! empty( $bill->paid_at ) ) {
			return __( 'Paid ✓', 'inventory-guardian-for-woocommerce' );
		}
		if ( empty( $bill->due_date ) || '0000-00-00' === $bill->due_date ) {
			return __( 'No pay-by date set', 'inventory-guardian-for-woocommerce' );
		}
		$days = self::days_until_due( $bill->due_date );
		$date = date_i18n( get_option( 'date_format' ), strtotime( $bill->due_date ) );
		if ( $days < 0 ) {
			return sprintf(
				/* translators: %d: number of days. */
				_n( '%d day late!', '%d days late!', abs( $days ), 'inventory-guardian-for-woocommerce' ),
				abs( $days )
			);
		}
		if ( 0 === $days ) {
			return __( 'Pay by today!', 'inventory-guardian-for-woocommerce' );
		}
		/* translators: %s: a date, e.g. 12 Dec 2026. */
		return sprintf( __( 'Pay by %s', 'inventory-guardian-for-woocommerce' ), $date );
	}
}
