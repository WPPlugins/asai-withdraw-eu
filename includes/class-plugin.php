<?php
/**
 * Main plugin orchestrator singleton.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

use ASAI\WithdrawEU\Admin\Audit_Verify;
use ASAI\WithdrawEU\Admin\Requests_Page;
use ASAI\WithdrawEU\Admin\Settings_Tab;
use ASAI\WithdrawEU\Emails\Customer_Receipt;
use ASAI\WithdrawEU\Emails\Merchant_Notice;
use ASAI\WithdrawEU\Emails\Magic_Link_Email;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	public function init(): void {
		// Upgrades check
		Installer::maybe_upgrade();

		// Maintenance cron
		add_action( Installer::CRON_HOOK, array( Installer::class, 'maintenance' ) );

		// Register WooCommerce emails
		add_filter( 'woocommerce_email_classes', array( $this, 'register_emails' ) );

		// Hook email dispatch on withdrawal events
		add_action( 'asai_wd_withdrawal_received', array( $this, 'on_withdrawal_received' ), 10, 2 );
		add_action( 'asai_wd_manual_received', array( $this, 'on_manual_received' ), 10, 1 );

		// WooCommerce Settings tab
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'register_settings_tab' ) );

		// Initialize subsystems
		Frontend::register();
		Terms_Page::register();
		Checkout_Consent::register();
		Privacy::register();

		// Product & Category exclusions
		if ( is_admin() ) {
			Exclusions::register_admin_hooks();
			Requests_Page::register();
			Audit_Verify::register();
		}

		// Dynamic Gutenberg block
		add_action( 'init', array( $this, 'register_blocks' ) );

		/**
		 * Fires once ASAI WithdrawEU core subsystems have initialized.
		 *
		 * @param Plugin $plugin Main plugin singleton.
		 */
		do_action( 'asai_wd_loaded', $this );
	}

	/**
	 * @param array<string, object> $emails WooCommerce email classes.
	 * @return array<string, object>
	 */
	public function register_emails( array $emails ): array {
		$emails['asai_wd_customer_receipt'] = new Customer_Receipt();
		$emails['asai_wd_merchant_notice']  = new Merchant_Notice();
		$emails['asai_wd_magic_link']       = new Magic_Link_Email();
		return $emails;
	}

	/**
	 * Send durable receipt to customer & notice to merchant.
	 *
	 * @param int       $request_id Request ID.
	 * @param \WC_Order $order      Order.
	 */
	public function on_withdrawal_received( int $request_id, \WC_Order $order ): void {
		$emails = WC()->mailer()->get_emails();
		if ( isset( $emails['asai_wd_customer_receipt'] ) ) {
			$emails['asai_wd_customer_receipt']->trigger( $request_id );
		}
		if ( isset( $emails['asai_wd_merchant_notice'] ) ) {
			$emails['asai_wd_merchant_notice']->trigger( $request_id );
		}
	}

	/**
	 * Send notice to merchant only for manual fallback submissions.
	 *
	 * @param int $request_id Request ID.
	 */
	public function on_manual_received( int $request_id ): void {
		$emails = WC()->mailer()->get_emails();
		if ( isset( $emails['asai_wd_merchant_notice'] ) ) {
			$emails['asai_wd_merchant_notice']->trigger( $request_id );
		}
	}

	/**
	 * @param array $settings_pages
	 * @return array
	 */
	public function register_settings_tab( array $settings_pages ): array {
		$settings_pages[] = new Settings_Tab();
		return $settings_pages;
	}

	public function register_blocks(): void {
		if ( function_exists( 'register_block_type' ) ) {
			register_block_type( ASAI_WD_DIR . 'blocks/withdrawal-button' );
		}
	}
}
