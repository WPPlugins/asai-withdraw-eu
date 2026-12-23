<?php
/**
 * Plugin Name:          ASAI WithdrawEU
 * Description:          Strict, lightweight, HPOS-native implementation of the EU "withdrawal button" (Directive (EU) 2023/2673, Art. 11a CRD) for WooCommerce.
 * Version:              1.1.0
 * Author:               ASAI - Affinity Smart Ai, Patrick Matthews
 * Author URI:           https://affinitysmartai.co.uk/
 * Text Domain:          asai-withdraw-eu
 * Requires at least:    6.4
 * Requires PHP:         8.1
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.2
 * WC tested up to:      10.2
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package ASAI\WithdrawEU
 */

defined( 'ABSPATH' ) || exit;

define( 'ASAI_WD_VERSION', '1.1.0' );
define( 'ASAI_WD_DB_VERSION', '1' );
define( 'ASAI_WD_FILE', __FILE__ );
define( 'ASAI_WD_DIR', plugin_dir_path( __FILE__ ) );
define( 'ASAI_WD_URL', plugin_dir_url( __FILE__ ) );

require_once ASAI_WD_DIR . 'includes/autoload.php';

/*
 * Declare compatibility with WooCommerce High-Performance Order Storage and
 * the block-based Cart/Checkout. Must run before WooCommerce initialises.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ASAI_WD_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ASAI_WD_FILE, true );
		}
	}
);

register_activation_hook( __FILE__, array( \ASAI\WithdrawEU\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \ASAI\WithdrawEU\Installer::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'ASAI WithdrawEU requires WooCommerce to be installed and active.', 'asai-withdraw-eu' ) . '</p></div>';
				}
			);
			return;
		}
		\ASAI\WithdrawEU\Plugin::instance()->init();
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( array $links ): array {
		$custom = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=asai_wd' ) ) . '">' . esc_html__( 'Settings', 'asai-withdraw-eu' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=asai-withdraw-eu' ) ) . '">' . esc_html__( 'Withdrawals (EU)', 'asai-withdraw-eu' ) . '</a>',
		);
		if ( ! defined( 'ASAI_WD_PRO_VERSION' ) ) {
			$pro_url  = (string) apply_filters( 'asai_wd_pro_upgrade_url', 'https://affinitysmartai.co.uk/' );
			$custom[] = '<a href="' . esc_url( $pro_url ) . '" target="_blank" rel="noopener noreferrer" style="color:#1d4ed8;font-weight:700;">' . esc_html__( 'Get Pro', 'asai-withdraw-eu' ) . '</a>';
		}
		return array_merge( $custom, $links );
	}
);
