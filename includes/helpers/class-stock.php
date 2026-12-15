<?php
/**
 * Everything about stock levels lives here: which products are running
 * low, how low is "very low", and how many to order — worked out by the
 * app so the person never does maths.
 *
 * Stock is always read and written through WooCommerce's own product
 * functions, so this stays safe with HPOS and every stock feature Woo
 * adds later.
 *
 * @package InventoryGuardianForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IGFWC_Stock {

	/**
	 * The "running low" line for one product: the product's own low-stock
	 * number if it has one, else the shop-wide WooCommerce setting.
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public static function threshold_for( $product ) {
		$own = $product->get_low_stock_amount();
		if ( null !== $own && '' !== $own && (int) $own > 0 ) {
			return (int) $own;
		}
		$shop_wide = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
		return $shop_wide > 0 ? $shop_wide : 2;
	}

	/**
	 * The level we order back up to. Stored per product ("Order up to");
	 * when the shop has not set one, we use three times the low line.
	 *
	 * @param WC_Product $product Product.
	 * @return int
	 */
	public static function order_up_to_for( $product ) {
		$set = (int) $product->get_meta( '_igfwc_order_up_to' );
		if ( $set > 0 ) {
			return $set;
		}
		return self::threshold_for( $product ) * 3;
	}

	/**
	 * Which supplier this product is bought from (0 = not set yet).
	 * For variations, the parent product carries the answer.
	 *
	 * @param WC_Product $product Product.
	 * @return int Supplier id, or 0.
	 */
	public static function supplier_id_for( $product ) {
		$holder = $product;
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent ) {
				$holder = $parent;
			}
		}
		return (int) $holder->get_meta( '_igfwc_supplier_id' );
	}

	/**
	 * Does this product track stock at all?
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function tracks_stock( $product ) {
		return $product->get_manage_stock() && null !== $product->get_stock_quantity();
	}

	/**
	 * Is this product at or under its running-low line?
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function is_low( $product ) {
		if ( ! self::tracks_stock( $product ) ) {
			return false;
		}
		return (int) $product->get_stock_quantity() <= self::threshold_for( $product );
	}

	/**
	 * Is this product at or under half its running-low line? (Red.)
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function is_very_low( $product ) {
		if ( ! self::tracks_stock( $product ) ) {
			return false;
		}
		$half = (int) ceil( self::threshold_for( $product ) / 2 );
		return (int) $product->get_stock_quantity() <= $half;
	}

	/**
	 * "Order this many: N" — the number the app works out by itself.
	 *
	 * @param WC_Product $product Product.
	 * @return int 0 when the product is not running low.
	 */
	public static function suggested_qty( $product ) {
		if ( ! self::is_low( $product ) ) {
			return 0;
		}
		$need = self::order_up_to_for( $product ) - (int) $product->get_stock_quantity();
		return max( 1, $need );
	}

	/**
	 * Every published product whose stock we track, low or not.
	 * Used by the low-stock screen; kept small on purpose (v1 reads
	 * product-level stock: simple products and variable parents whose
	 * stock is managed on the parent).
	 *
	 * @return WC_Product[]
	 */
	public static function tracked_products() {
		$ids = wc_get_products(
			array(
				'status'     => 'publish',
				'limit'      => -1,
				'return'     => 'ids',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_manage_stock',
						'value' => 'yes',
					),
				),
			)
		);

		$products = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product && self::tracks_stock( $product ) ) {
				$products[] = $product;
			}
		}
		return $products;
	}

	/**
	 * Add stock back in when an order arrives — through WooCommerce's
	 * own stock function, so stock history and statuses stay correct.
	 *
	 * @param int $product_id Product id.
	 * @param int $qty        How many arrived.
	 * @return bool True when the stock went up.
	 */
	public static function add_stock( $product_id, $qty ) {
		if ( $qty <= 0 ) {
			return false;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || ! self::tracks_stock( $product ) ) {
			return false;
		}
		$result = wc_update_product_stock( $product, $qty, 'increase' );
		return false !== $result;
	}
}
