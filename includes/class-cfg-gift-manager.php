<?php
/**
 * Cart logic: keeps exactly one chosen gift (price 0, qty 1) in the cart while the
 * discounted goods total is above the threshold; removes it otherwise.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Gift_Manager {

	const SESSION_KEY = 'cfg_gift_choice'; // '' (nothing chosen) | 'none' | int source product ID.
	const ITEM_FLAG   = 'cfg_gift';
	const ITEM_SOURCE = 'cfg_gift_source';

	/** @var bool */
	private static $syncing = false;

	/** @var bool */
	private static $internal_removal = false;

	public static function init() {
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'set_gift_prices' ), 9999 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'restore_from_session' ), 20, 2 );
		add_action( 'woocommerce_after_calculate_totals', array( __CLASS__, 'sync' ), 20 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'on_check_cart_items' ) );
		add_action( 'woocommerce_remove_cart_item', array( __CLASS__, 'on_remove_item' ), 10, 2 );
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'on_cart_emptied' ) );

		// Display.
		add_filter( 'woocommerce_cart_item_quantity', array( __CLASS__, 'quantity_html' ), 20, 3 );
		add_filter( 'woocommerce_cart_item_price', array( __CLASS__, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_cart_item_subtotal', array( __CLASS__, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_widget_cart_item_quantity', array( __CLASS__, 'mini_cart_quantity_html' ), 20, 3 );
		add_filter( 'woocommerce_cart_item_name', array( __CLASS__, 'name_html' ), 20, 3 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 20, 2 );
		add_filter( 'woocommerce_cart_item_class', array( __CLASS__, 'item_class' ), 20, 3 );

		// Cart/Checkout blocks (Store API): lock quantity to 1.
		add_filter( 'woocommerce_store_api_product_quantity_minimum', array( __CLASS__, 'store_api_qty' ), 20, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( __CLASS__, 'store_api_qty' ), 20, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_editable', array( __CLASS__, 'store_api_editable' ), 20, 3 );

		// Order.
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_line_item' ), 20, 4 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( __CLASS__, 'hidden_meta' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Choice (session)                                                   */
	/* ------------------------------------------------------------------ */

	public static function get_choice() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return '';
		}
		$choice = WC()->session->get( self::SESSION_KEY, '' );
		if ( 'none' === $choice ) {
			return 'none';
		}
		$choice = absint( $choice );
		return $choice && in_array( $choice, CFG_Settings::gift_source_ids(), true ) ? $choice : '';
	}

	public static function set_choice( $choice ) {
		if ( ! WC()->session ) {
			return;
		}
		if ( 'none' !== $choice ) {
			$choice = CFG_Settings::source_id_of( absint( $choice ) );
			$choice = in_array( $choice, CFG_Settings::gift_source_ids(), true ) ? $choice : '';
		}
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		WC()->session->set( self::SESSION_KEY, $choice );
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                            */
	/* ------------------------------------------------------------------ */

	public static function is_gift_item( $cart_item ) {
		return ! empty( $cart_item[ self::ITEM_FLAG ] );
	}

	/**
	 * Gift product in the current language.
	 *
	 * @return WC_Product|null
	 */
	public static function gift_product( $source_id ) {
		$product = wc_get_product( CFG_Settings::translate_id( $source_id ) );
		return $product ? $product : null;
	}

	public static function is_available( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return false;
		}
		$available = 'publish' === get_post_status( $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id() )
			&& $product->is_purchasable()
			&& $product->is_in_stock()
			&& $product->has_enough_stock( 1 );
		return (bool) apply_filters( 'cfg_gift_is_available', $available, $product );
	}

	/**
	 * @return array<string,array> cart_item_key => cart_item
	 */
	public static function gift_items( $cart = null ) {
		$cart  = $cart ? $cart : WC()->cart;
		$items = array();
		if ( $cart ) {
			foreach ( $cart->get_cart() as $key => $item ) {
				if ( self::is_gift_item( $item ) ) {
					$items[ $key ] = $item;
				}
			}
		}
		return $items;
	}

	/* ------------------------------------------------------------------ */
	/* Price / session                                                    */
	/* ------------------------------------------------------------------ */

	public static function set_gift_prices( $cart ) {
		foreach ( $cart->cart_contents as $key => $item ) {
			if ( self::is_gift_item( $item ) && isset( $item['data'] ) && $item['data'] instanceof WC_Product ) {
				$item['data']->set_price( 0 );
				if ( ! CFG_Settings::is( 'show_regular_price' ) ) {
					// Blocks show "regular → sale" otherwise.
					$item['data']->set_regular_price( 0 );
					$item['data']->set_sale_price( '' );
				}
				if ( 1 !== (int) $item['quantity'] ) {
					$cart->cart_contents[ $key ]['quantity'] = 1;
				}
			}
		}
	}

	public static function restore_from_session( $cart_item, $values ) {
		if ( self::is_gift_item( $values ) && isset( $cart_item['data'] ) && $cart_item['data'] instanceof WC_Product ) {
			$cart_item[ self::ITEM_FLAG ]   = 1;
			$cart_item[ self::ITEM_SOURCE ] = absint( $values[ self::ITEM_SOURCE ] ?? 0 );
			$cart_item['quantity']          = 1;
			$cart_item['data']->set_price( 0 );
			if ( ! CFG_Settings::is( 'show_regular_price' ) ) {
				$cart_item['data']->set_regular_price( 0 );
				$cart_item['data']->set_sale_price( '' );
			}
		}
		return $cart_item;
	}

	/* ------------------------------------------------------------------ */
	/* Sync                                                               */
	/* ------------------------------------------------------------------ */

	public static function sync( $cart ) {
		if ( self::$syncing || ! $cart instanceof WC_Cart ) {
			return;
		}
		if ( is_admin() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		self::$syncing = true;
		try {
			CFG_Thresholds::reset_cache();
			if ( self::apply( $cart ) ) {
				$cart->calculate_totals();
			}
		} finally {
			self::$syncing = false;
		}
	}

	public static function on_check_cart_items() {
		if ( WC()->cart ) {
			self::sync( WC()->cart );
		}
	}

	/**
	 * @return bool True when the cart was changed.
	 */
	private static function apply( WC_Cart $cart ) {
		$gift_items = self::gift_items( $cart );

		if ( ! CFG_Settings::enabled() ) {
			return self::remove_items( $cart, array_keys( $gift_items ) );
		}

		$eligible = CFG_Thresholds::is_gift_eligible();
		$choice   = self::get_choice();

		if ( $eligible && '' === $choice && CFG_Settings::is( 'auto_select_first' ) ) {
			foreach ( CFG_Settings::gift_source_ids() as $source_id ) {
				if ( self::is_available( self::gift_product( $source_id ) ) ) {
					$choice = $source_id;
					self::set_choice( $choice );
					break;
				}
			}
		}

		// Not eligible (or nothing / "none" chosen) → no gift line. The choice itself is kept,
		// so the gift comes back automatically once the customer gets above the threshold again.
		if ( ! $eligible || ! is_int( $choice ) ) {
			$has_goods = count( $cart->get_cart() ) > count( $gift_items );
			if ( ! $eligible && $gift_items && $has_goods ) {
				self::notice_removed();
			}
			return self::remove_items( $cart, array_keys( $gift_items ) );
		}

		$product = self::gift_product( $choice );
		if ( ! self::is_available( $product ) ) {
			self::set_choice( '' );
			return self::remove_items( $cart, array_keys( $gift_items ) );
		}

		// Keep one correct line, drop the rest.
		$keep = null;
		foreach ( $gift_items as $key => $item ) {
			$item_id = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			if ( null === $keep && $item_id === $product->get_id() ) {
				$keep = $key;
			}
		}
		$to_remove = array_diff( array_keys( $gift_items ), $keep ? array( $keep ) : array() );
		$changed   = self::remove_items( $cart, $to_remove );

		if ( ! $keep ) {
			$changed = self::add_gift( $cart, $product, $choice ) || $changed;
		}
		return $changed;
	}

	private static function add_gift( WC_Cart $cart, WC_Product $product, $source_id ) {
		$data = array(
			self::ITEM_FLAG   => 1,
			self::ITEM_SOURCE => (int) $source_id,
		);
		try {
			if ( $product->is_type( 'variation' ) ) {
				$key = $cart->add_to_cart( $product->get_parent_id(), 1, $product->get_id(), $product->get_variation_attributes(), $data );
			} else {
				$key = $cart->add_to_cart( $product->get_id(), 1, 0, array(), $data );
			}
		} catch ( Exception $e ) {
			$key = false;
		}
		return (bool) $key;
	}

	private static function remove_items( WC_Cart $cart, array $keys ) {
		if ( ! $keys ) {
			return false;
		}
		self::$internal_removal = true;
		foreach ( $keys as $key ) {
			$cart->remove_cart_item( $key );
			// Don't offer "Undo" for gift lines.
			unset( $cart->removed_cart_contents[ $key ] );
		}
		self::$internal_removal = false;
		return true;
	}

	private static function notice_removed() {
		$threshold = CFG_Thresholds::gift_threshold();
		$message   = CFG_Texts::get( 'removed_notice', array( 'threshold' => CFG_Thresholds::price( (float) $threshold ) ) );
		if ( function_exists( 'wc_add_notice' ) && ! wc_has_notice( $message, 'notice' ) ) {
			wc_add_notice( $message, 'notice' );
		}
	}

	/**
	 * Customer removed the gift line manually → remember "no gift".
	 */
	public static function on_remove_item( $key, $cart ) {
		if ( self::$internal_removal ) {
			return;
		}
		if ( isset( $cart->cart_contents[ $key ] ) && self::is_gift_item( $cart->cart_contents[ $key ] ) ) {
			self::set_choice( 'none' );
		}
	}

	public static function on_cart_emptied() {
		if ( WC()->session ) {
			WC()->session->set( self::SESSION_KEY, '' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Display                                                            */
	/* ------------------------------------------------------------------ */

	public static function quantity_html( $html, $key, $item = null ) {
		if ( null === $item && WC()->cart ) {
			$item = WC()->cart->get_cart_item( $key );
		}
		return ( $item && self::is_gift_item( $item ) ) ? '<span class="cfg-qty-fixed">1</span>' : $html;
	}

	public static function mini_cart_quantity_html( $html, $item, $key ) {
		if ( self::is_gift_item( $item ) ) {
			return '<span class="quantity">1 &times; ' . self::price_tag() . '</span>';
		}
		return $html;
	}

	public static function price_html( $html, $item ) {
		if ( self::is_gift_item( $item ) ) {
			$out = '';
			if ( CFG_Settings::is( 'show_regular_price' ) ) {
				$regular = (float) wc_get_price_to_display( wc_get_product( $item['data']->get_id() ) );
				$out     = $regular > 0 ? '<del>' . wc_price( $regular ) . '</del> ' : '';
			}
			return $out . self::price_tag();
		}
		return $html;
	}

	public static function price_tag() {
		return '<span class="cfg-price-tag">' . esc_html( CFG_Texts::get( 'price_label' ) ) . '</span>';
	}

	public static function name_html( $name, $item, $key ) {
		if ( self::is_gift_item( $item ) && ! self::is_store_api() ) {
			$name .= ' <span class="cfg-badge">' . CFG_Frontend::icon( 'gift' ) . ' ' . esc_html( CFG_Texts::get( 'gift_badge' ) ) . '</span>';
		}
		return $name;
	}

	public static function item_data( $data, $item ) {
		// Classic cart shows the badge next to the name; blocks only render item data.
		if ( self::is_gift_item( $item ) && self::is_store_api() ) {
			$data[] = array(
				'key'   => '🎁',
				'value' => CFG_Texts::get( 'gift_badge' ),
			);
		}
		return $data;
	}

	public static function item_class( $class, $item, $key ) {
		return self::is_gift_item( $item ) ? $class . ' cfg-gift-item' : $class;
	}

	public static function store_api_qty( $value, $product, $item = null ) {
		return ( is_array( $item ) && self::is_gift_item( $item ) ) ? 1 : $value;
	}

	public static function store_api_editable( $editable, $product, $item = null ) {
		return ( is_array( $item ) && self::is_gift_item( $item ) ) ? false : $editable;
	}

	private static function is_store_api() {
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}

	/* ------------------------------------------------------------------ */
	/* Order                                                              */
	/* ------------------------------------------------------------------ */

	public static function order_line_item( $order_item, $key, $values, $order ) {
		if ( ! self::is_gift_item( $values ) ) {
			return;
		}
		$order_item->add_meta_data( '_cfg_gift', 'yes', true );
		$order_item->add_meta_data( '_cfg_gift_source', absint( $values[ self::ITEM_SOURCE ] ?? 0 ), true );
		// Visible in admin, e-mails, invoices and warehouse exports.
		$order_item->set_name( $order_item->get_name() . ' – ' . CFG_Texts::get( 'gift_badge' ) );
	}

	public static function hidden_meta( $keys ) {
		$keys[] = '_cfg_gift';
		$keys[] = '_cfg_gift_source';
		return $keys;
	}
}
