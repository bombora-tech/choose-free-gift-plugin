<?php
/**
 * Threshold resolution (per currency / shipping country) and cart amount calculation.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Thresholds {

	/** @var array Per-request cache. */
	private static $cache = array();

	public static function reset_cache() {
		self::$cache = array();
	}

	public static function currency() {
		return strtoupper( get_woocommerce_currency() );
	}

	public static function customer_country() {
		if ( function_exists( 'WC' ) && WC()->customer ) {
			$country = WC()->customer->get_shipping_country();
			if ( ! $country ) {
				$country = WC()->customer->get_billing_country();
			}
			return strtoupper( (string) $country );
		}
		return '';
	}

	/**
	 * Pick the threshold row: currency + matching country first, then currency with empty countries.
	 *
	 * @return array|null
	 */
	public static function row() {
		$currency = self::currency();
		$country  = self::customer_country();
		$key      = 'row_' . $currency . '_' . $country;
		if ( array_key_exists( $key, self::$cache ) ) {
			return self::$cache[ $key ];
		}

		$fallback = null;
		$match    = null;
		foreach ( (array) CFG_Settings::get( 'thresholds' ) as $row ) {
			if ( empty( $row['currency'] ) || strtoupper( $row['currency'] ) !== $currency ) {
				continue;
			}
			$countries = array_filter( array_map( 'trim', explode( ',', strtoupper( (string) ( $row['countries'] ?? '' ) ) ) ) );
			if ( empty( $countries ) ) {
				$fallback = $fallback ? $fallback : $row;
			} elseif ( $country && in_array( $country, $countries, true ) ) {
				$match = $row;
				break;
			}
		}

		self::$cache[ $key ] = apply_filters( 'cfg_threshold_row', $match ? $match : $fallback, $currency, $country );
		return self::$cache[ $key ];
	}

	/**
	 * @return float|null Gift threshold in current currency, null = gifts disabled for this currency.
	 */
	public static function gift_threshold() {
		$row = self::row();
		if ( ! $row || '' === trim( (string) ( $row['gift'] ?? '' ) ) ) {
			return null;
		}
		$value = (float) wc_format_decimal( $row['gift'] );
		return apply_filters( 'cfg_gift_threshold', $value > 0 ? $value : null, self::currency() );
	}

	/**
	 * Free shipping threshold.
	 *
	 * @return array|null { amount: float, ignore_discounts: bool, source: string }
	 */
	public static function shipping_threshold() {
		$cache_key = 'shipping_' . self::currency() . '_' . self::customer_country();
		if ( array_key_exists( $cache_key, self::$cache ) ) {
			return self::$cache[ $cache_key ];
		}

		$result = null;
		$row    = self::row();
		if ( $row && '' !== trim( (string) ( $row['shipping'] ?? '' ) ) ) {
			$amount = (float) wc_format_decimal( $row['shipping'] );
			if ( $amount > 0 ) {
				$result = array(
					'amount'           => $amount,
					'ignore_discounts' => false,
					'source'           => 'manual',
				);
			}
		} elseif ( $row && self::currency() === strtoupper( get_option( 'woocommerce_currency' ) ) ) {
			// Auto-detection only in the base currency (shipping method amounts are stored in base currency).
			$result = self::detect_shipping_threshold();
		}

		self::$cache[ $cache_key ] = apply_filters( 'cfg_free_shipping_threshold', $result, self::currency() );
		return self::$cache[ $cache_key ];
	}

	/**
	 * Detect free shipping minimum from the shipping zone matching the customer's package.
	 * Supports core "Free shipping" and Flexible Shipping ("method_free_shipping").
	 */
	private static function detect_shipping_threshold() {
		if ( ! WC()->cart || ! class_exists( 'WC_Shipping_Zones' ) ) {
			return null;
		}
		$packages = WC()->cart->get_shipping_packages();
		$package  = $packages ? reset( $packages ) : null;
		if ( ! $package ) {
			return null;
		}

		$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
		$best = null;

		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			$amount  = 0.0;
			$ignore  = false;
			if ( 'free_shipping' === $method->id && in_array( $method->requires, array( 'min_amount', 'either', 'both' ), true ) ) {
				$amount = (float) $method->min_amount;
				$ignore = 'yes' === $method->ignore_discounts;
			} elseif ( 0 === strpos( $method->id, 'flexible_shipping' ) && method_exists( $method, 'get_instance_option' ) ) {
				$amount = (float) $method->get_instance_option( 'method_free_shipping', 0 );
			}
			if ( $amount > 0 && ( null === $best || $amount < $best['amount'] ) ) {
				$best = array(
					'amount'           => $amount,
					'ignore_discounts' => $ignore,
					'source'           => 'auto:' . $method->id,
				);
			}
		}
		return $best;
	}

	/**
	 * Goods total used for thresholds: line subtotals − coupon discounts (no shipping, no fees).
	 * Gift lines are 0, so they never count.
	 */
	public static function goods_total( $ignore_discounts = false ) {
		$cart = WC()->cart;
		if ( ! $cart ) {
			return 0.0;
		}
		$incl  = 'incl' === CFG_Settings::get( 'amount_tax' );
		$total = (float) $cart->get_subtotal() + ( $incl ? (float) $cart->get_subtotal_tax() : 0.0 );
		if ( ! $ignore_discounts ) {
			$total -= (float) $cart->get_discount_total() + ( $incl ? (float) $cart->get_discount_tax() : 0.0 );
		}
		$total = max( 0.0, round( $total, wc_get_price_decimals() ) );
		return (float) apply_filters( 'cfg_goods_total', $total, $ignore_discounts, $cart );
	}

	public static function is_gift_eligible() {
		$threshold = self::gift_threshold();
		return null !== $threshold && self::goods_total() >= $threshold;
	}

	/**
	 * Price formatting without trailing ",00" on round amounts.
	 */
	public static function price( $amount ) {
		$amount   = (float) $amount;
		$decimals = ( abs( $amount - round( $amount ) ) < 0.005 ) ? 0 : wc_get_price_decimals();
		return wc_price( $amount, array( 'decimals' => $decimals ) );
	}

	/**
	 * Full state for rendering (bar + chooser).
	 */
	public static function state( $total_override = null ) {
		$gift     = self::gift_threshold();
		$shipping = self::shipping_threshold();
		$total    = null === $total_override ? self::goods_total() : (float) $total_override;

		$ship_total = null !== $total_override ? $total : ( $shipping ? self::goods_total( $shipping['ignore_discounts'] ) : 0.0 );

		return array(
			'total'              => $total,
			'gift_threshold'     => $gift,
			'gift_remaining'     => null !== $gift ? max( 0.0, $gift - $total ) : null,
			'gift_reached'       => null !== $gift && $total >= $gift,
			'shipping_threshold' => $shipping ? $shipping['amount'] : null,
			'shipping_remaining' => $shipping ? max( 0.0, $shipping['amount'] - $ship_total ) : null,
			'shipping_reached'   => $shipping && $ship_total >= $shipping['amount'],
			'shipping_source'    => $shipping ? $shipping['source'] : null,
		);
	}
}
