<?php
/**
 * Admin settings page: WooCommerce → Free Gift.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Admin {

	const PAGE = 'choose-free-gift';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_cfg_check_updates', array( __CLASS__, 'handle_check_updates' ) );
	}

	public static function handle_check_updates() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'choose-free-gift' ) );
		}
		check_admin_referer( 'cfg_check_updates' );
		if ( class_exists( 'CFG_Updater' ) ) {
			CFG_Updater::check_now();
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&cfg_checked=1' ) );
		exit;
	}

	private static function render_update_box() {
		if ( ! class_exists( 'CFG_Updater' ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		$st = CFG_Updater::status();
		?>
		<div class="notice <?php echo $st['latest'] ? 'notice-warning' : 'notice-info'; ?> inline" style="padding:10px 12px">
			<p style="margin:0 0 6px">
				<strong><?php esc_html_e( 'Updates', 'choose-free-gift' ); ?>:</strong>
				<?php
				/* translators: %s version */
				printf( esc_html__( 'installed %s', 'choose-free-gift' ), '<code>' . esc_html( $st['installed'] ) . '</code>' );
				echo ' · ';
				if ( $st['latest'] ) {
					/* translators: %s version */
					printf( esc_html__( 'new version %s available on GitHub', 'choose-free-gift' ), '<strong>' . esc_html( $st['latest'] ) . '</strong>' );
				} else {
					esc_html_e( 'up to date', 'choose-free-gift' );
				}
				echo ' · ';
				if ( $st['last_check'] ) {
					/* translators: %s time ago */
					printf( esc_html__( 'last checked %s ago', 'choose-free-gift' ), esc_html( human_time_diff( $st['last_check'] ) ) );
				} else {
					esc_html_e( 'not checked yet', 'choose-free-gift' );
				}
				?>
			</p>
			<p style="margin:0;display:flex;gap:8px;align-items:center">
				<?php if ( $st['latest'] ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( CFG_Updater::upgrade_url() ); ?>">
						<?php
						/* translators: %s version */
						printf( esc_html__( 'Update to %s', 'choose-free-gift' ), esc_html( $st['latest'] ) );
						?>
					</a>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0">
					<input type="hidden" name="action" value="cfg_check_updates">
					<?php wp_nonce_field( 'cfg_check_updates' ); ?>
					<button type="submit" class="button"><?php esc_html_e( 'Check now', 'choose-free-gift' ); ?></button>
				</form>
			</p>
		</div>
		<?php
	}

	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Free Gift', 'choose-free-gift' ),
			__( 'Free Gift', 'choose-free-gift' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	public static function register() {
		register_setting(
			'cfg_settings_group',
			CFG_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'cfg-admin', CFG_URL . 'assets/js/cfg-admin.js', array( 'jquery', 'wc-enhanced-select', 'wp-color-picker' ), CFG_VERSION, true );
	}

	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = CFG_Settings::defaults();
		$out      = array();

		$yes_no = array( 'enabled', 'allow_none', 'show_locked', 'show_regular_price', 'hide_out_of_stock', 'auto_select_first', 'place_cart_bar', 'place_cart_chooser', 'place_minicart_bar', 'place_checkout_bar', 'place_checkout_chooser', 'place_blocks' );
		foreach ( $yes_no as $key ) {
			$out[ $key ] = ( ! empty( $input[ $key ] ) && 'no' !== $input[ $key ] ) ? 'yes' : 'no';
		}

		$gifts = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$id      = isset( $input['gift_products'][ $i ] ) ? absint( $input['gift_products'][ $i ] ) : 0;
			$gifts[] = $id ? CFG_Settings::to_default_language( $id ) : 0;
		}
		$out['gift_products'] = $gifts;

		$rows = array();
		foreach ( (array) ( $input['thresholds'] ?? array() ) as $row ) {
			$currency = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) ( $row['currency'] ?? '' ) ) );
			if ( 3 !== strlen( $currency ) ) {
				continue;
			}
			$countries = strtoupper( preg_replace( '/[^A-Za-z,]/', '', (string) ( $row['countries'] ?? '' ) ) );
			$rows[]    = array(
				'currency'  => $currency,
				'countries' => implode( ',', array_filter( explode( ',', $countries ) ) ),
				'gift'      => '' === trim( (string) ( $row['gift'] ?? '' ) ) ? '' : wc_format_decimal( $row['gift'] ),
				'shipping'  => '' === trim( (string) ( $row['shipping'] ?? '' ) ) ? '' : wc_format_decimal( $row['shipping'] ),
			);
		}
		$out['thresholds'] = $rows;

		$out['amount_tax']   = ( isset( $input['amount_tax'] ) && 'excl' === $input['amount_tax'] ) ? 'excl' : 'incl';
		$color               = sanitize_hex_color( $input['accent_color'] ?? '' );
		$out['accent_color'] = $color ? $color : $defaults['accent_color'];

		$texts = array();
		foreach ( array_keys( CFG_Texts::labels() ) as $key ) {
			$texts[ $key ] = isset( $input['texts'][ $key ] ) ? wp_kses_post( $input['texts'][ $key ] ) : '';
		}
		$out['texts'] = $texts;
		CFG_Texts::register_wpml_strings( $texts );

		CFG_Settings::flush();
		return $out;
	}

	private static function checkbox( $key, $label, $desc = '' ) {
		printf(
			'<label><input type="checkbox" name="%1$s[%2$s]" value="yes" %3$s> %4$s</label>%5$s<br>',
			esc_attr( CFG_Settings::OPTION ),
			esc_attr( $key ),
			checked( CFG_Settings::is( $key ), true, false ),
			esc_html( $label ),
			$desc ? ' <span class="description">' . esc_html( $desc ) . '</span>' : ''
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$s          = CFG_Settings::all();
		$opt        = CFG_Settings::OPTION;
		$currencies = get_woocommerce_currencies();
		$base_cur   = get_option( 'woocommerce_currency' );
		$site_lang  = CFG_Settings::default_language();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Choose Free Gift', 'choose-free-gift' ); ?></h1>
			<?php self::render_update_box(); ?>
			<p><?php esc_html_e( 'Customer picks 1 of 3 gifts (price 0) when the goods total after discounts reaches the threshold. Shipping and fees never count.', 'choose-free-gift' ); ?></p>
			<?php if ( CFG_Settings::wpml_active() ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'WPML detected: gifts are stored in the default language and mapped to every translation automatically. Custom texts are registered in WPML → String Translation (context "choose-free-gift"); untranslated custom texts fall back to the built-in translation of the language.', 'choose-free-gift' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'cfg_settings_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Status', 'choose-free-gift' ); ?></th>
						<td><?php self::checkbox( 'enabled', __( 'Enable free gift', 'choose-free-gift' ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Gift products (max 3)', 'choose-free-gift' ); ?></th>
						<td>
							<?php
							for ( $i = 0; $i < 3; $i++ ) :
								$id      = absint( $s['gift_products'][ $i ] ?? 0 );
								$product = $id ? wc_get_product( $id ) : null;
								?>
								<p>
									<select class="wc-product-search" style="width:420px" name="<?php echo esc_attr( $opt ); ?>[gift_products][<?php echo (int) $i; ?>]"
										data-placeholder="<?php echo esc_attr( sprintf( __( 'Gift %d – search product…', 'choose-free-gift' ), $i + 1 ) ); ?>"
										data-action="woocommerce_json_search_products_and_variations" data-allow_clear="true">
										<?php if ( $product ) : ?>
											<option value="<?php echo (int) $id; ?>" selected><?php echo esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ); ?></option>
										<?php endif; ?>
									</select>
									<?php if ( $product && ! CFG_Gift_Manager::is_available( $product ) ) : ?>
										<span style="color:#b32d2e">⚠ <?php esc_html_e( 'Not available (unpublished, no price or out of stock).', 'choose-free-gift' ); ?></span>
									<?php endif; ?>
								</p>
							<?php endfor; ?>
							<p class="description"><?php esc_html_e( 'Simple products or variations. The product needs a regular price (shown crossed out, the gift itself is 0). Stock is reduced normally.', 'choose-free-gift' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Thresholds', 'choose-free-gift' ); ?></th>
						<td>
							<table class="widefat striped" id="cfg-thresholds" style="max-width:760px">
								<thead><tr>
									<th><?php esc_html_e( 'Currency', 'choose-free-gift' ); ?></th>
									<th><?php esc_html_e( 'Shipping countries (optional)', 'choose-free-gift' ); ?></th>
									<th><?php esc_html_e( 'Gift from', 'choose-free-gift' ); ?></th>
									<th><?php esc_html_e( 'Free shipping from', 'choose-free-gift' ); ?></th>
									<th></th>
								</tr></thead>
								<tbody>
								<?php
								$rows = $s['thresholds'] ? $s['thresholds'] : array( array( 'currency' => $base_cur, 'countries' => '', 'gift' => '', 'shipping' => '' ) );
								foreach ( array_values( $rows ) as $n => $row ) :
									?>
									<tr>
										<td>
											<select name="<?php echo esc_attr( $opt ); ?>[thresholds][<?php echo (int) $n; ?>][currency]">
												<?php foreach ( $currencies as $code => $name ) : ?>
													<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $row['currency'], $code ); ?>><?php echo esc_html( $code ); ?></option>
												<?php endforeach; ?>
											</select>
										</td>
										<td><input type="text" placeholder="DE,AT" size="12" name="<?php echo esc_attr( $opt ); ?>[thresholds][<?php echo (int) $n; ?>][countries]" value="<?php echo esc_attr( $row['countries'] ?? '' ); ?>"></td>
										<td><input type="text" size="8" name="<?php echo esc_attr( $opt ); ?>[thresholds][<?php echo (int) $n; ?>][gift]" value="<?php echo esc_attr( $row['gift'] ); ?>"></td>
										<td><input type="text" size="8" placeholder="<?php esc_attr_e( 'auto', 'choose-free-gift' ); ?>" name="<?php echo esc_attr( $opt ); ?>[thresholds][<?php echo (int) $n; ?>][shipping]" value="<?php echo esc_attr( $row['shipping'] ); ?>"></td>
										<td><button type="button" class="button-link-delete cfg-remove-row">✕</button></td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
							<p><button type="button" class="button" id="cfg-add-row"><?php esc_html_e( 'Add row', 'choose-free-gift' ); ?></button></p>
							<p class="description">
								<?php esc_html_e( 'Rows match the active currency (WCML multi-currency supported). A row with shipping countries wins over a row without them – e.g. EUR / DE,AT = 130, EUR / NL = 199.', 'choose-free-gift' ); ?><br>
								<?php
								/* translators: %s base currency */
								printf( esc_html__( 'Free shipping empty = auto-detect from the shipping zone (core "Free shipping" min. amount or Flexible Shipping free-shipping threshold), only in the base currency %s. If your free shipping is configured elsewhere, fill the amount manually.', 'choose-free-gift' ), esc_html( $base_cur ) );
								?>
								<br><?php esc_html_e( 'Currency without a row = no gift and no bar in that currency. Gift empty = only the free shipping bar.', 'choose-free-gift' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Goods total', 'choose-free-gift' ); ?></th>
						<td>
							<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[amount_tax]" value="incl" <?php checked( $s['amount_tax'], 'incl' ); ?>> <?php esc_html_e( 'incl. VAT', 'choose-free-gift' ); ?></label>
							&nbsp; <label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[amount_tax]" value="excl" <?php checked( $s['amount_tax'], 'excl' ); ?>> <?php esc_html_e( 'excl. VAT', 'choose-free-gift' ); ?></label>
							<p class="description"><?php esc_html_e( 'Products after coupon discounts. Example: goods 2 000 Kč − coupon 500 Kč = 1 500 Kč → below 1 800 Kč, no gift.', 'choose-free-gift' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Behaviour', 'choose-free-gift' ); ?></th>
						<td>
							<?php
							self::checkbox( 'show_locked', __( 'Show gifts (locked) below the threshold', 'choose-free-gift' ), __( 'recommended – motivates to add items', 'choose-free-gift' ) );
							self::checkbox( 'allow_none', __( 'Offer "No gift" option', 'choose-free-gift' ) );
							self::checkbox( 'auto_select_first', __( 'Auto-add the first available gift when the threshold is reached', 'choose-free-gift' ), __( 'customer can still switch or remove it', 'choose-free-gift' ) );
							self::checkbox( 'show_regular_price', __( 'Show crossed-out regular price of gifts', 'choose-free-gift' ), __( 'off = only the "GIFT" label, no price', 'choose-free-gift' ) );
							self::checkbox( 'hide_out_of_stock', __( 'Hide out-of-stock gifts (otherwise shown as sold out)', 'choose-free-gift' ) );
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Automatic placement', 'choose-free-gift' ); ?></th>
						<td>
							<?php
							self::checkbox( 'place_cart_bar', __( 'Cart – progress bar', 'choose-free-gift' ) );
							self::checkbox( 'place_cart_chooser', __( 'Cart – gift chooser', 'choose-free-gift' ) );
							self::checkbox( 'place_minicart_bar', __( 'Mini cart – progress bar', 'choose-free-gift' ) );
							self::checkbox( 'place_checkout_bar', __( 'Checkout – progress bar', 'choose-free-gift' ) );
							self::checkbox( 'place_checkout_chooser', __( 'Checkout – gift chooser', 'choose-free-gift' ) );
							self::checkbox( 'place_blocks', __( 'Cart/Checkout blocks – insert above the block', 'choose-free-gift' ) );
							?>
							<p class="description"><?php esc_html_e( 'Bricks: add the elements "Free Gift – Progress bar" and "Free Gift – Chooser" (category WooCommerce) to your Cart / Checkout templates. Automatic placement is only a fallback – if a Bricks element or shortcode is on the page, the automatic copy is removed. Other builders: shortcodes [cfg_progress_bar], [cfg_gift_chooser], [cfg_free_gift].', 'choose-free-gift' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Accent colour', 'choose-free-gift' ); ?></th>
						<td><input type="text" class="cfg-color" name="<?php echo esc_attr( $opt ); ?>[accent_color]" value="<?php echo esc_attr( $s['accent_color'] ); ?>"></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Texts', 'choose-free-gift' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Leave empty to use built-in translations (cs, sk, de, nl, fr, ru, en). Placeholders: {threshold}, {remaining}, {gift_threshold}, {gift_remaining}, {shipping_threshold}, {shipping_remaining}.', 'choose-free-gift' ); ?>
				</p>
				<table class="form-table" role="presentation">
					<?php foreach ( CFG_Texts::labels() as $key => $label ) : ?>
						<tr>
							<th scope="row"><label for="cfg-text-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input type="text" class="large-text" id="cfg-text-<?php echo esc_attr( $key ); ?>"
								name="<?php echo esc_attr( $opt ); ?>[texts][<?php echo esc_attr( $key ); ?>]"
								value="<?php echo esc_attr( $s['texts'][ $key ] ?? '' ); ?>"
								placeholder="<?php echo esc_attr( CFG_Texts::default_for( $key, $site_lang ) ); ?>"></td>
						</tr>
					<?php endforeach; ?>
				</table>

				<?php submit_button(); ?>
			</form>
			<?php CFG_Tools::render(); ?>
		</div>
		<script type="text/html" id="tmpl-cfg-row">
			<tr>
				<td><select name="<?php echo esc_attr( $opt ); ?>[thresholds][{{i}}][currency]">
					<?php foreach ( $currencies as $code => $name ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $base_cur, $code ); ?>><?php echo esc_html( $code ); ?></option>
					<?php endforeach; ?>
				</select></td>
				<td><input type="text" placeholder="DE,AT" size="12" name="<?php echo esc_attr( $opt ); ?>[thresholds][{{i}}][countries]"></td>
				<td><input type="text" size="8" name="<?php echo esc_attr( $opt ); ?>[thresholds][{{i}}][gift]"></td>
				<td><input type="text" size="8" placeholder="auto" name="<?php echo esc_attr( $opt ); ?>[thresholds][{{i}}][shipping]"></td>
				<td><button type="button" class="button-link-delete cfg-remove-row">✕</button></td>
			</tr>
		</script>
		<?php
	}
}
