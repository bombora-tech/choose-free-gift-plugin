<?php
/**
 * Plugin Name:       Choose Free Gift
 * Plugin URI:        https://github.com/bombora-tech/choose-free-gift-plugin
 * Description:       Customer chooses 1 of 3 free gifts in the cart once the discounted goods total reaches a threshold. Combined progress bar for free gift + free shipping. Works with WPML and single-language sites.
 * Version:           1.4.0
 * Author:            Bombora group s.r.o.
 * Text Domain:       choose-free-gift
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   10.3
 * License:           GPL-2.0-or-later
 * Update URI:        https://github.com/bombora-tech/choose-free-gift-plugin
 */

defined( 'ABSPATH' ) || exit;

define( 'CFG_VERSION', '1.4.0' );
define( 'CFG_FILE', __FILE__ );
define( 'CFG_PATH', plugin_dir_path( __FILE__ ) );
define( 'CFG_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CFG_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', CFG_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Choose Free Gift requires WooCommerce.', 'choose-free-gift' ) . '</p></div>';
				}
			);
			return;
		}

		require_once CFG_PATH . 'includes/class-cfg-settings.php';
		require_once CFG_PATH . 'includes/class-cfg-texts.php';
		require_once CFG_PATH . 'includes/class-cfg-thresholds.php';
		require_once CFG_PATH . 'includes/class-cfg-gift-manager.php';
		require_once CFG_PATH . 'includes/class-cfg-frontend.php';
		require_once CFG_PATH . 'includes/bricks/class-cfg-bricks.php';

		CFG_Gift_Manager::init();
		CFG_Frontend::init();
		CFG_Bricks::init();

		// Updater runs in admin and in WP cron (automatic background updates).
		if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			require_once CFG_PATH . 'includes/class-cfg-updater.php';
			CFG_Updater::init();
		}

		if ( is_admin() ) {
			require_once CFG_PATH . 'includes/class-cfg-admin.php';
			require_once CFG_PATH . 'includes/class-cfg-tools.php';
			CFG_Admin::init();
			CFG_Tools::init();
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=choose-free-gift' ) ) . '">' . esc_html__( 'Settings', 'choose-free-gift' ) . '</a>' );
		return $links;
	}
);
