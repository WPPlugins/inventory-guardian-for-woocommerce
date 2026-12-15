<?php
/**
 * How numbers and money are shown on our screens: always in the shop's
 * own currency and number style, using WooCommerce's own formatting.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Format {

	/**
	 * Money with the shop's currency symbol, e.g. $120.00.
	 *
	 * @param float|string $amount Amount in the shop currency.
	 * @return string HTML (wc_price escapes its own output).
	 */
	public static function money( $amount ) {
		return wc_price( (float) $amount );
	}

	/**
	 * A whole number in the reader's number style, e.g. 1,200.
	 *
	 * @param int $number Number to show.
	 * @return string
	 */
	public static function number( $number ) {
		return number_format_i18n( (int) $number );
	}

	/**
	 * A stored datetime shown as a plain date, e.g. 3 Dec 2026.
	 *
	 * @param string|null $datetime MySQL datetime or date.
	 * @return string Empty string when there is no date.
	 */
	public static function date( $datetime ) {
		if ( empty( $datetime ) || '0000-00-00 00:00:00' === $datetime || '0000-00-00' === $datetime ) {
			return '';
		}
		return date_i18n( get_option( 'date_format' ), strtotime( $datetime ) );
	}
}
