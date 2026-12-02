<?php
/**
 * Settings storage + WPML helpers.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Settings {

	const OPTION = 'cfg_settings';

	/** @var array|null */
	private static $cache = null;

	public static function defaults() {
		return array(
			'enabled'                => 'yes',
			'gift_products'          => array( 0, 0, 0 ),
			// Rows are matched by currency (+ optional shipping countries). Empty "shipping" = auto-detect from shipping zone.
			'thresholds'             => array(
				array(
					'currency'  => 'CZK',
					'countries' => '',
					'gift'      => '1800',
					'shipping'  => '2000',
				),
				array(
					'currency'  => 'EUR',
					'countries' => '',
					'gift'      => '80',
					'shipping'  => '',
				),
			),
			'amount_tax'             => 'incl', // incl | excl – goods total incl. or excl. VAT.
			'allow_none'             => 'yes',
			'show_locked'            => 'yes',
			'hide_out_of_stock'      => 'no',
			'show_regular_price'     => 'no', // no = only the "GIFT" label, no price anywhere.
			'auto_select_first'      => 'no',
			'place_cart_bar'         => 'yes',
			'place_cart_chooser'     => 'yes',
			'place_minicart_bar'     => 'yes',
			'place_checkout_bar'     => 'yes',
			'place_checkout_chooser' => 'yes',
			'place_blocks'           => 'yes',
			'accent_color'           => '#6da305',
			'texts'                  => array(),
		);
	}

	public static function bricks_active() {
		return defined( 'BRICKS_VERSION' ) || 'bricks' === get_template();
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved    = get_option( self::OPTION, array() );
			$defaults = self::defaults();
			if ( self::bricks_active() ) {
				// Bricks templates use the plugin's Bricks elements; hooks only as fallback.
				foreach ( array( 'place_cart_bar', 'place_cart_chooser', 'place_checkout_bar', 'place_checkout_chooser' ) as $k ) {
					$defaults[ $k ] = 'no';
				}
			}
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
			// 1.1 → 1.2: old default wine red → shop green.
			if ( '#8b1e3f' === strtolower( (string) self::$cache['accent_color'] ) ) {
				self::$cache['accent_color'] = $defaults['accent_color'];
			}
		}
		return self::$cache;
	}

	public static function flush() {
		self::$cache = null;
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function is( $key ) {
		return 'yes' === self::get( $key );
	}

	public static function enabled() {
		return self::is( 'enabled' ) && count( self::gift_source_ids() ) > 0;
	}

	/**
	 * Configured gift IDs (stored in WPML default language / original IDs).
	 *
	 * @return int[]
	 */
	public static function gift_source_ids() {
		$ids = array_map( 'absint', (array) self::get( 'gift_products' ) );
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/* ---------------------------------------------------------------------
	 * WPML helpers – no-ops on single-language sites.
	 * ------------------------------------------------------------------- */

	public static function wpml_active() {
		return defined( 'ICL_SITEPRESS_VERSION' ) || has_filter( 'wpml_object_id' );
	}

	/**
	 * Map a product/variation ID to the current language (falls back to original).
	 */
	public static function translate_id( $id, $lang = null ) {
		$id = absint( $id );
		if ( ! $id || ! self::wpml_active() ) {
			return $id;
		}
		$post_type = get_post_type( $id );
		$post_type = $post_type ? $post_type : 'product';
		$mapped    = apply_filters( 'wpml_object_id', $id, $post_type, true, $lang );
		return $mapped ? absint( $mapped ) : $id;
	}

	/**
	 * Normalize an ID to the WPML default language so one setting covers all languages.
	 */
	public static function to_default_language( $id ) {
		if ( ! self::wpml_active() ) {
			return absint( $id );
		}
		$default = apply_filters( 'wpml_default_language', null );
		return $default ? self::translate_id( $id, $default ) : absint( $id );
	}

	/**
	 * Original (default-language) ID of any translated product/variation ID.
	 */
	public static function source_id_of( $id ) {
		return self::to_default_language( $id );
	}

	public static function current_language() {
		$lang = self::wpml_active() ? apply_filters( 'wpml_current_language', null ) : null;
		if ( ! $lang || 'all' === $lang ) {
			$lang = substr( determine_locale(), 0, 2 );
		}
		return strtolower( (string) $lang );
	}

	public static function default_language() {
		$lang = self::wpml_active() ? apply_filters( 'wpml_default_language', null ) : null;
		return $lang ? strtolower( $lang ) : strtolower( substr( get_locale(), 0, 2 ) );
	}
}
