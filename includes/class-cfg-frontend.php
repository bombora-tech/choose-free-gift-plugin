<?php
/**
 * Frontend: progress bar, gift chooser, placements, shortcodes, AJAX, Store API, fragments.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Frontend {

	/** @var int */
	private static $instance = 0;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );

		// Classic cart / checkout / mini cart.
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'hook_cart_bar' ), 5 );
		add_action( 'woocommerce_before_cart_collaterals', array( __CLASS__, 'hook_cart_chooser' ), 5 );
		add_action( 'woocommerce_widget_shopping_cart_before_buttons', array( __CLASS__, 'hook_minicart_bar' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'hook_checkout_bar' ), 4 );
		add_action( 'woocommerce_checkout_before_order_review_heading', array( __CLASS__, 'hook_checkout_chooser' ), 5 );

		// Cart / Checkout blocks.
		add_filter( 'render_block_woocommerce/cart', array( __CLASS__, 'block_cart' ), 10, 1 );
		add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'block_checkout' ), 10, 1 );
		add_action( 'woocommerce_blocks_loaded', array( __CLASS__, 'register_store_api' ) );

		// Shortcodes (Bricks, page builders).
		add_shortcode( 'cfg_progress_bar', array( __CLASS__, 'sc_bar' ) );
		add_shortcode( 'cfg_gift_chooser', array( __CLASS__, 'sc_chooser' ) );
		add_shortcode( 'cfg_free_gift', array( __CLASS__, 'sc_both' ) );

		// AJAX.
		add_action( 'wc_ajax_cfg_refresh', array( __CLASS__, 'ajax_refresh' ) );
		add_action( 'wc_ajax_cfg_choose_gift', array( __CLASS__, 'ajax_choose' ) );

		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Assets                                                             */
	/* ------------------------------------------------------------------ */

	public static function assets() {
		if ( ! CFG_Settings::is( 'enabled' ) ) {
			return;
		}
		wp_enqueue_style( 'cfg-frontend', CFG_URL . 'assets/css/cfg-frontend.css', array(), CFG_VERSION );
		wp_add_inline_style( 'cfg-frontend', ':root{--cfg-accent:' . esc_attr( CFG_Settings::get( 'accent_color' ) ) . ';}' );

		$label = str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), CFG_Texts::get( 'price_label' ) );
		wp_add_inline_style( 'cfg-frontend', ':root{--cfg-gift-label:"' . wp_strip_all_tags( $label ) . '";}' );

		$deps = array( 'jquery' );
		// Cart/Checkout blocks: needed for registerCheckoutFilters (gift line CSS class).
		if ( ( is_cart() || is_checkout() ) && wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
			$deps[] = 'wc-blocks-checkout';
		}
		wp_enqueue_script( 'cfg-frontend', CFG_URL . 'assets/js/cfg-frontend.js', $deps, CFG_VERSION, true );
		wp_localize_script(
			'cfg-frontend',
			'cfgData',
			array(
				'ajaxUrl'    => WC_AJAX::get_endpoint( '%%endpoint%%' ),
				'nonce'      => wp_create_nonce( 'cfg_choose' ),
				'isCart'     => is_cart(),
				'isCheckout' => is_checkout(),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Placement hooks                                                    */
	/* ------------------------------------------------------------------ */

	public static function hook_cart_bar() {
		if ( CFG_Settings::is( 'place_cart_bar' ) ) {
			echo self::widget( 'bar', 'cart', array( 'auto' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function hook_cart_chooser() {
		if ( CFG_Settings::is( 'place_cart_chooser' ) ) {
			echo self::widget( 'chooser', 'cart', array( 'auto' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function hook_minicart_bar() {
		if ( CFG_Settings::is( 'place_minicart_bar' ) ) {
			echo self::widget( 'bar', 'minicart', array( 'auto' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function hook_checkout_bar() {
		if ( CFG_Settings::is( 'place_checkout_bar' ) ) {
			echo self::widget( 'bar', 'checkout', array( 'auto' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function hook_checkout_chooser() {
		if ( CFG_Settings::is( 'place_checkout_chooser' ) ) {
			echo self::widget( 'chooser', 'checkout', array( 'auto' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function block_cart( $html ) {
		if ( ! CFG_Settings::is( 'place_blocks' ) ) {
			return $html;
		}
		$pre  = CFG_Settings::is( 'place_cart_bar' ) ? self::widget( 'bar', 'cart', array( 'auto' => true ) ) : '';
		$pre .= CFG_Settings::is( 'place_cart_chooser' ) ? self::widget( 'chooser', 'cart', array( 'auto' => true ) ) : '';
		return $pre . $html;
	}

	public static function block_checkout( $html ) {
		if ( ! CFG_Settings::is( 'place_blocks' ) ) {
			return $html;
		}
		$pre  = CFG_Settings::is( 'place_checkout_bar' ) ? self::widget( 'bar', 'checkout', array( 'auto' => true ) ) : '';
		$pre .= CFG_Settings::is( 'place_checkout_chooser' ) ? self::widget( 'chooser', 'checkout', array( 'auto' => true ) ) : '';
		return $pre . $html;
	}

	/* ------------------------------------------------------------------ */
	/* Shortcodes                                                         */
	/* ------------------------------------------------------------------ */

	private static function sc_context( $atts ) {
		$atts = shortcode_atts( array( 'context' => 'shortcode' ), $atts );
		return sanitize_key( $atts['context'] );
	}

	public static function sc_bar( $atts = array() ) {
		return self::widget( 'bar', self::sc_context( $atts ) );
	}

	public static function sc_chooser( $atts = array() ) {
		return self::widget( 'chooser', self::sc_context( $atts ) );
	}

	public static function sc_both( $atts = array() ) {
		$context = self::sc_context( $atts );
		return self::widget( 'bar', $context ) . self::widget( 'chooser', $context );
	}

	/* ------------------------------------------------------------------ */
	/* Rendering                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Persistent wrapper – JS refreshes its inner HTML after cart changes.
	 */
	/** @var array Types rendered explicitly (Bricks element / shortcode) on this page. */
	private static $explicit = array();

	/**
	 * @param array $args auto (bool) – automatic placement, skipped when an explicit one exists;
	 *                    preview ('locked'|'unlocked') – builder demo when the cart is empty.
	 */
	public static function widget( $type, $context, array $args = array() ) {
		if ( ! CFG_Settings::is( 'enabled' ) ) {
			return '';
		}
		$auto    = ! empty( $args['auto'] );
		$preview = isset( $args['preview'] ) ? $args['preview'] : null;
		$scope   = in_array( $context, array( 'minicart', 'compact' ), true ) ? 'mini' : 'page';

		if ( $auto && 'page' === $scope && ! empty( self::$explicit[ $type . '|' . $scope ] ) ) {
			return '';
		}
		if ( ! $auto ) {
			self::$explicit[ $type . '|' . $scope ] = true;
		}

		$inner = self::inner( $type, $context, $preview );
		return sprintf(
			'<div class="cfg-widget cfg-widget--%1$s cfg-ctx-%2$s%3$s" data-cfg-widget="%1$s" data-cfg-context="%2$s"%4$s>%5$s</div>',
			esc_attr( $type ),
			esc_attr( $context ),
			'' === $inner ? ' cfg-empty' : '',
			$auto ? ' data-cfg-auto="1"' : '',
			$inner
		);
	}

	public static function inner( $type, $context, $preview = null ) {
		$has_cart = function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty();
		if ( ! $has_cart ) {
			return $preview ? self::preview( $type, $context, $preview ) : '';
		}
		return 'chooser' === $type ? self::chooser_html( $context ) : self::bar_html( $context );
	}

	/**
	 * Demo rendering for the Bricks builder (empty cart).
	 */
	public static function preview( $type, $context, $mode ) {
		if ( ! function_exists( 'WC' ) ) {
			return '';
		}
		$gift  = CFG_Thresholds::gift_threshold();
		$base  = $gift ? $gift : 1800;
		$total = 'unlocked' === $mode ? $base : round( $base * 0.8 );
		$ids   = CFG_Settings::gift_source_ids();
		$demo  = 'unlocked' === $mode && $ids ? $ids[0] : '';
		return 'chooser' === $type ? self::chooser_html( $context, $total, $demo ) : self::bar_html( $context, $total );
	}

	public static function is_builder() {
		return ( function_exists( 'bricks_is_builder' ) && bricks_is_builder() )
			|| ( function_exists( 'bricks_is_builder_call' ) && bricks_is_builder_call() )
			|| ( function_exists( 'bricks_is_builder_iframe' ) && bricks_is_builder_iframe() );
	}

	public static function bar_html( $context, $total_override = null ) {
		$st        = CFG_Thresholds::state( $total_override );
		$has_gift  = CFG_Settings::enabled() && null !== $st['gift_threshold'];
		$has_ship  = null !== $st['shipping_threshold'];
		if ( ! $has_gift && ! $has_ship ) {
			return '';
		}

		$vars = array(
			'gift_threshold'     => $has_gift ? CFG_Thresholds::price( $st['gift_threshold'] ) : '',
			'gift_remaining'     => $has_gift ? '<strong>' . CFG_Thresholds::price( $st['gift_remaining'] ) . '</strong>' : '',
			'shipping_threshold' => $has_ship ? CFG_Thresholds::price( $st['shipping_threshold'] ) : '',
			'shipping_remaining' => $has_ship ? '<strong>' . CFG_Thresholds::price( $st['shipping_remaining'] ) . '</strong>' : '',
		);

		if ( $has_gift && $has_ship ) {
			if ( $st['gift_reached'] && $st['shipping_reached'] ) {
				$key = 'bar_all_done';
			} elseif ( $st['gift_reached'] ) {
				$key = 'bar_gift_done_shipping_left';
			} elseif ( $st['shipping_reached'] ) {
				$key = 'bar_shipping_done_gift_left';
			} else {
				$key = 'bar_gift_and_shipping';
			}
		} elseif ( $has_gift ) {
			$key = $st['gift_reached'] ? 'bar_gift_done' : 'bar_gift_left';
		} else {
			$key = $st['shipping_reached'] ? 'bar_shipping_done' : 'bar_shipping_left';
		}
		$complete = ( ! $has_gift || $st['gift_reached'] ) && ( ! $has_ship || $st['shipping_reached'] );

		$milestones = array();
		if ( $has_gift ) {
			$milestones[] = array(
				'type'    => 'gift',
				'icon'    => 'gift',
				'amount'  => $st['gift_threshold'],
				'reached' => $st['gift_reached'],
				'label'   => CFG_Texts::get( 'milestone_gift' ),
			);
		}
		if ( $has_ship ) {
			$milestones[] = array(
				'type'    => 'shipping',
				'icon'    => 'truck',
				'amount'  => $st['shipping_threshold'],
				'reached' => $st['shipping_reached'],
				'label'   => CFG_Texts::get( 'milestone_shipping' ),
			);
		}
		$max  = max( wp_list_pluck( $milestones, 'amount' ) );
		$fill = $max > 0 ? min( 100, $st['total'] / $max * 100 ) : 100;

		ob_start();
		?>
		<div class="cfg-bar<?php echo $complete ? ' is-complete' : ''; ?><?php echo count( $milestones ) > 1 ? ' has-two' : ''; ?>">
			<p class="cfg-bar__msg"><?php echo wp_kses_post( CFG_Texts::get( $key, $vars ) ); ?></p>
			<div class="cfg-bar__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) round( $fill ); ?>">
				<div class="cfg-bar__fill" style="width:<?php echo esc_attr( round( $fill, 2 ) ); ?>%"></div>
				<?php
				foreach ( $milestones as $m ) :
					$pos = $max > 0 ? $m['amount'] / $max * 100 : 100;
					?>
					<span class="cfg-bar__marker cfg-bar__marker--<?php echo esc_attr( $m['type'] ); ?><?php echo $m['reached'] ? ' is-reached' : ''; ?><?php echo $pos >= 70 ? ' is-end' : ( $pos <= 30 ? ' is-start' : '' ); ?>" style="left:<?php echo esc_attr( round( $pos, 2 ) ); ?>%">
						<span class="cfg-bar__icon" aria-hidden="true"><?php echo self::icon( $m['reached'] ? 'check' : $m['icon'] ); // phpcs:ignore ?></span>
						<span class="cfg-bar__label"><?php echo esc_html( $m['label'] ); ?> <span class="cfg-bar__amount"><?php echo wp_kses_post( CFG_Thresholds::price( $m['amount'] ) ); ?></span></span>
					</span>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return trim( ob_get_clean() );
	}

	public static function chooser_html( $context, $total_override = null, $demo_choice = null ) {
		if ( ! CFG_Settings::enabled() ) {
			return '';
		}
		$st = CFG_Thresholds::state( $total_override );
		if ( null === $st['gift_threshold'] ) {
			return '';
		}
		$eligible = $st['gift_reached'];
		if ( ! $eligible && ! CFG_Settings::is( 'show_locked' ) ) {
			return '';
		}

		$choice = null !== $demo_choice ? $demo_choice : CFG_Gift_Manager::get_choice();
		$gifts  = array();
		foreach ( CFG_Settings::gift_source_ids() as $source_id ) {
			$product = CFG_Gift_Manager::gift_product( $source_id );
			if ( ! $product ) {
				continue;
			}
			$available = CFG_Gift_Manager::is_available( $product );
			if ( ! $available && CFG_Settings::is( 'hide_out_of_stock' ) ) {
				continue;
			}
			$gifts[] = array(
				'id'        => $source_id,
				'product'   => $product,
				'available' => $available,
			);
		}
		if ( ! $gifts ) {
			return '';
		}

		$threshold_html = CFG_Thresholds::price( $st['gift_threshold'] );
		if ( ! $eligible ) {
			$status = CFG_Texts::get( 'chooser_locked', array( 'remaining' => '<strong>' . CFG_Thresholds::price( $st['gift_remaining'] ) . '</strong>', 'threshold' => '<strong>' . $threshold_html . '</strong>' ) );
		} elseif ( is_int( $choice ) ) {
			$status = CFG_Texts::get( 'chooser_selected', array( 'threshold' => $threshold_html ) );
		} elseif ( 'checkout' === $context && '' === $choice ) {
			$status = CFG_Texts::get( 'checkout_reminder', array( 'threshold' => $threshold_html ) );
		} else {
			$status = CFG_Texts::get( 'chooser_unlocked', array( 'threshold' => $threshold_html ) );
		}

		++self::$instance;
		$name    = 'cfg_gift_choice_' . self::$instance;
		$classes = array( 'cfg-chooser', $eligible ? 'is-unlocked' : 'is-locked' );
		if ( $eligible && '' === $choice ) {
			$classes[] = 'needs-choice';
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<div class="cfg-chooser__head">
				<span class="cfg-chooser__icon"><?php echo self::icon( 'gift' ); // phpcs:ignore ?></span>
				<div>
					<p class="cfg-chooser__title"><?php echo esc_html( CFG_Texts::get( 'chooser_title' ) ); ?></p>
					<?php if ( $eligible ) : ?>
						<p class="cfg-chooser__status"><?php echo wp_kses_post( $status ); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<?php
			if ( ! $eligible ) :
				$pct = $st['gift_threshold'] > 0 ? min( 100, $st['total'] / $st['gift_threshold'] * 100 ) : 0;
				?>
				<div class="cfg-chooser__unlock" role="status">
					<span class="cfg-chooser__unlock-icon"><?php echo self::icon( 'lock' ); // phpcs:ignore ?></span>
					<div class="cfg-chooser__unlock-body">
						<p class="cfg-chooser__unlock-text"><?php echo wp_kses_post( $status ); ?></p>
						<div class="cfg-chooser__unlock-track"><span style="width:<?php echo esc_attr( round( $pct, 1 ) ); ?>%"></span></div>
					</div>
				</div>
			<?php endif; ?>
			<div class="cfg-chooser__grid" role="radiogroup" aria-label="<?php echo esc_attr( CFG_Texts::get( 'chooser_title' ) ); ?>">
				<?php
				foreach ( $gifts as $g ) :
					/** @var WC_Product $p */
					$p        = $g['product'];
					$selected = $eligible && $choice === $g['id'];
					$disabled = ! $eligible || ! $g['available'];
					$regular  = (float) wc_get_price_to_display( $p );
					$cls      = 'cfg-gift' . ( $selected ? ' is-selected' : '' ) . ( $disabled ? ' is-disabled' : '' ) . ( ! $g['available'] ? ' is-soldout' : '' );
					?>
					<label class="<?php echo esc_attr( $cls ); ?>">
						<input type="radio" class="cfg-gift__input" name="<?php echo esc_attr( $name ); ?>" value="<?php echo (int) $g['id']; ?>" <?php checked( $selected ); ?> <?php disabled( $disabled ); ?>>
						<span class="cfg-gift__img"><?php echo wp_kses_post( $p->get_image( 'woocommerce_thumbnail' ) ); ?></span>
						<span class="cfg-gift__body">
							<span class="cfg-gift__name"><?php echo esc_html( $p->get_name() ); ?></span>
							<span class="cfg-gift__price">
								<?php if ( CFG_Settings::is( 'show_regular_price' ) && $regular > 0 ) : ?>
									<del><?php echo wp_kses_post( wc_price( $regular ) ); ?></del>
								<?php endif; ?>
								<?php echo CFG_Gift_Manager::price_tag(); // phpcs:ignore ?>
							</span>
							<span class="cfg-gift__btn">
								<?php
								if ( ! $g['available'] ) {
									echo esc_html( CFG_Texts::get( 'out_of_stock' ) );
								} elseif ( ! $eligible ) {
									echo self::icon( 'lock' ) . ' ' . wp_kses_post( CFG_Texts::get( 'locked_label', array( 'threshold' => $threshold_html ) ) );
								} else {
									echo esc_html( CFG_Texts::get( $selected ? 'selected_label' : 'choose_label' ) );
								}
								?>
							</span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
			<?php if ( $eligible && CFG_Settings::is( 'allow_none' ) ) : ?>
				<label class="cfg-none">
					<input type="radio" class="cfg-gift__input" name="<?php echo esc_attr( $name ); ?>" value="none" <?php checked( 'none', $choice ); ?>>
					<span><?php echo esc_html( CFG_Texts::get( 'none_label' ) ); ?></span>
				</label>
			<?php endif; ?>
		</div>
		<?php
		return trim( ob_get_clean() );
	}


	/** Inline SVG icons (emoji get replaced by wp-emoji images on many sites). */
	public static function icon( $name ) {
		$paths = array(
			'gift'  => '<path d="M20 12v9H4v-9M2 7h20v5H2zM12 21V7M12 7H7.5a2.5 2.5 0 1 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 1 0 0-5C13 2 12 7 12 7z"/>',
			'truck' => '<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7zM5.5 21a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM18.5 21a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z"/>',
			'check' => '<path d="M20 6 9 17l-5-5"/>',
			'lock'  => '<path d="M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4"/>',
		);
		return '<svg class="cfg-ico cfg-ico--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
	}

	/* ------------------------------------------------------------------ */
	/* AJAX + Store API                                                   */
	/* ------------------------------------------------------------------ */

	private static function requested_widgets() {
		$raw = isset( $_POST['widgets'] ) ? (array) wp_unslash( $_POST['widgets'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		$out = array();
		foreach ( $raw as $item ) {
			$parts = explode( '|', sanitize_text_field( $item ) );
			if ( 2 === count( $parts ) && in_array( $parts[0], array( 'bar', 'chooser' ), true ) ) {
				$out[] = array( $parts[0], sanitize_key( $parts[1] ) );
			}
		}
		return array_slice( $out, 0, 10 );
	}

	private static function response_payload() {
		$html = array();
		foreach ( self::requested_widgets() as $w ) {
			$html[ $w[0] . '|' . $w[1] ] = self::inner( $w[0], $w[1] );
		}
		return array(
			'html'  => $html,
			'nonce' => wp_create_nonce( 'cfg_choose' ),
		);
	}

	public static function ajax_refresh() {
		if ( WC()->cart ) {
			WC()->cart->calculate_totals();
		}
		wp_send_json_success( self::response_payload() );
	}

	public static function ajax_choose() {
		if ( ! check_ajax_referer( 'cfg_choose', 'nonce', false ) ) {
			wp_send_json_error( array( 'nonce' => wp_create_nonce( 'cfg_choose' ), 'code' => 'nonce' ) );
		}
		$gift = isset( $_POST['gift'] ) ? sanitize_text_field( wp_unslash( $_POST['gift'] ) ) : '';
		CFG_Gift_Manager::set_choice( 'none' === $gift ? 'none' : absint( $gift ) );
		if ( WC()->cart ) {
			WC()->cart->calculate_totals();
		}
		wp_send_json_success( self::response_payload() );
	}

	public static function register_store_api() {
		if ( function_exists( 'woocommerce_store_api_register_endpoint_data' ) && class_exists( '\\Automattic\\WooCommerce\\StoreApi\\Schemas\\V1\\CartItemSchema' ) ) {
			woocommerce_store_api_register_endpoint_data(
				array(
					'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema::IDENTIFIER,
					'namespace'       => 'choose-free-gift',
					'data_callback'   => static function ( $cart_item ) {
						return array( 'is_gift' => CFG_Gift_Manager::is_gift_item( $cart_item ) );
					},
					'schema_callback' => static function () {
						return array(
							'is_gift' => array(
								'type'     => 'boolean',
								'context'  => array( 'view', 'edit' ),
								'readonly' => true,
							),
						);
					},
					'schema_type'     => ARRAY_A,
				)
			);
		}
		if ( ! function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			return;
		}
		woocommerce_store_api_register_update_callback(
			array(
				'namespace' => 'choose-free-gift',
				'callback'  => static function ( $data ) {
					$gift = isset( $data['gift'] ) ? sanitize_text_field( (string) $data['gift'] ) : '';
					CFG_Gift_Manager::set_choice( 'none' === $gift ? 'none' : absint( $gift ) );
				},
			)
		);
	}

	public static function fragments( $fragments ) {
		if ( CFG_Settings::is( 'place_minicart_bar' ) ) {
			$fragments['div.cfg-widget--bar.cfg-ctx-minicart'] = self::widget( 'bar', 'minicart', array( 'auto' => true ) );
		}
		return $fragments;
	}
}
