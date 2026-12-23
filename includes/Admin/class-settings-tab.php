<?php
/**
 * WooCommerce Settings tab for ASAI WithdrawEU.
 *
 * @package ASAI\WithdrawEU\Admin
 */

namespace ASAI\WithdrawEU\Admin;

use ASAI\WithdrawEU\Settings;
use WC_Settings_Page;

defined( 'ABSPATH' ) || exit;

final class Settings_Tab extends WC_Settings_Page {

	public function __construct() {
		$this->id    = 'asai_wd';
		$this->label = __( 'Withdrawals (EU)', 'asai-withdraw-eu' );
		parent::__construct();
	}

	public function get_sections() {
		$sections = array(
			''              => __( 'General', 'asai-withdraw-eu' ),
			'emails'        => __( 'Email Notifications', 'asai-withdraw-eu' ),
			'security'      => __( 'Security & Limits', 'asai-withdraw-eu' ),
			'legal'         => __( 'Legal & Exclusions', 'asai-withdraw-eu' ),
			'documentation' => __( 'Documentation', 'asai-withdraw-eu' ),
		);

		/**
		 * Filters settings sections under WooCommerce > Settings > Withdrawals (EU).
		 *
		 * @param array<string, string> $sections Section key => label map.
		 */
		return (array) apply_filters( 'asai_wd_settings_sections', $sections );
	}

	public function get_settings( $current_section = '' ) {
		$settings = array();

		if ( '' === $current_section ) {
			$settings = array(
				array(
					'title' => __( 'EU Withdrawal Configuration', 'asai-withdraw-eu' ),
					'type'  => 'title',
					'desc'  => __( 'Configure the EU Directive 2023/2673 withdrawal button and form.', 'asai-withdraw-eu' ),
					'id'    => 'asai_wd_general_options',
				),
				array(
					'title'    => __( 'Withdrawal Page', 'asai-withdraw-eu' ),
					'desc'     => __( 'Select the published WordPress page that contains the [asai_withdrawal_form] shortcode. All floating trigger buttons, My Account links, and magic links direct customers to this page.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'page_id',
					'type'     => 'single_select_page',
					'default'  => '',
					'class'    => 'wc-enhanced-select-nostd',
					'css'      => 'min-width:300px;',
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Footer Button', 'asai-withdraw-eu' ),
					'desc'     => __( 'Display a floating "Withdraw from contract here" button site-wide.', 'asai-withdraw-eu' ),
					'desc_tip' => __( 'Renders a permanently visible floating withdrawal trigger on all public storefront pages to satisfy Directive (EU) 2023/2673 Article 11a continuous visibility requirements. Disable only if you place the button manually via shortcode or Gutenberg block in your site footer.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'footer_button',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Button Label', 'asai-withdraw-eu' ),
					'desc'     => __( 'The visible text on the withdrawal trigger button. Under Article 11a CRD, unambiguous wording such as "Withdraw from contract here" or an equivalent formulation is legally required.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'button_label',
					'default'  => __( 'Withdraw from contract here', 'asai-withdraw-eu' ),
					'type'     => 'text',
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Button Position', 'asai-withdraw-eu' ),
					'desc'     => __( 'Controls which bottom corner of the screen displays the floating withdrawal trigger. Bottom Left avoids overlapping theme Back-to-Top arrows and live chat widgets.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'button_position',
					'default'  => 'bottom-left',
					'type'     => 'select',
					'options'  => array(
						'bottom-left'  => __( 'Bottom Left (Recommended — clears Back-to-Top buttons & chat widgets)', 'asai-withdraw-eu' ),
						'bottom-right' => __( 'Bottom Right (Elevated above standard Back-to-Top buttons)', 'asai-withdraw-eu' ),
					),
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Geo-Targeting (EU Only)', 'asai-withdraw-eu' ),
					'desc'     => __( 'Hide the passive floating button from non-EU/EEA IPs without an EU billing/shipping session (Recommended: Leave OFF for strict Article 11a(1) travel/VPN compliance).', 'asai-withdraw-eu' ),
					'desc_tip' => __( 'Legal Caution (Article 11a(1) CRD): EU withdrawal rights attach to consumer residence, not temporary browser IP (e.g. an EU resident traveling abroad or using a non-EU VPN). Leave OFF by default for continuous global visibility. Even when enabled, the plugin checks WooCommerce customer billing/shipping countries first and never blocks direct access to /withdrawal/ or magic links.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'geo_target',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Human Assistance Option', 'asai-withdraw-eu' ),
					'desc'     => __( 'Provide a "Request human assistance" option inside the withdrawal flow.', 'asai-withdraw-eu' ),
					'desc_tip' => __( 'Adds a dedicated human-intervention link below Step 1 so customers who prefer speaking with a person instead of using the automated lookup can send a request directly to your Customer Support Email.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'human_support',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Customer Support Email', 'asai-withdraw-eu' ),
					'desc'     => __( 'Destination email address for human assistance requests and customer return inquiries shown in durable-medium receipts. Falls back to the Merchant Notification Email if blank.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'support_email',
					'default'  => '',
					'type'     => 'email',
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Manual Fallback', 'asai-withdraw-eu' ),
					'desc'     => __( 'Allow customers who cannot match their order to submit a manual declaration.', 'asai-withdraw-eu' ),
					'desc_tip' => __( 'Ensures no EU consumer is ever blocked from declaring withdrawal on time if they mistype an order number or used a different email. Manual submissions are timestamped in the audit chain and flagged for store review.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'manual_fallback',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Merchant Notification Email', 'asai-withdraw-eu' ),
					'desc'     => __( 'Email address where internal merchant withdrawal alerts are delivered. Falls back to the WordPress site administration email if left blank.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'merchant_email',
					'default'  => '',
					'type'     => 'email',
					'desc_tip' => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'asai_wd_general_options',
				),
			);
		} elseif ( 'emails' === $current_section ) {
			$cust_receipt_url = admin_url( 'admin.php?page=wc-settings&tab=email&section=asai_wd_customer_receipt' );
			$magic_link_url   = admin_url( 'admin.php?page=wc-settings&tab=email&section=asai_wd_magic_link' );
			$merchant_url     = admin_url( 'admin.php?page=wc-settings&tab=email&section=asai_wd_merchant_notice' );

			$templates_table_html = '
				<table class="widefat fixed striped" style="margin: 15px 0 25px; max-width: 900px;">
					<thead>
						<tr>
							<th style="width: 250px;">' . esc_html__( 'Email Notification', 'asai-withdraw-eu' ) . '</th>
							<th style="width: 140px;">' . esc_html__( 'Recipient', 'asai-withdraw-eu' ) . '</th>
							<th>' . esc_html__( 'Legal Purpose & Delivery Medium', 'asai-withdraw-eu' ) . '</th>
							<th style="width: 130px; text-align: right;">' . esc_html__( 'Manage Template', 'asai-withdraw-eu' ) . '</th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><strong>' . esc_html__( 'Withdrawal Receipt (EU)', 'asai-withdraw-eu' ) . '</strong></td>
							<td><span class="badge" style="background:#e0f2fe;color:#0369a1;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">' . esc_html__( 'Customer', 'asai-withdraw-eu' ) . '</span></td>
							<td>' . esc_html__( 'Statutory confirmation on a durable medium (Art. 11(2) CRD). Contains exact timestamp, selected line items, and cryptographic anchor.', 'asai-withdraw-eu' ) . '</td>
							<td style="text-align: right;"><a href="' . esc_url( $cust_receipt_url ) . '" class="button button-small button-primary">' . esc_html__( 'Configure', 'asai-withdraw-eu' ) . '</a></td>
						</tr>
						<tr>
							<td><strong>' . esc_html__( 'Verification Link (Magic Link)', 'asai-withdraw-eu' ) . '</strong></td>
							<td><span class="badge" style="background:#e0f2fe;color:#0369a1;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">' . esc_html__( 'Customer', 'asai-withdraw-eu' ) . '</span></td>
							<td>' . esc_html__( 'Cryptographic single-use access link sent to guest order billing email to prevent order enumeration and email scraping.', 'asai-withdraw-eu' ) . '</td>
							<td style="text-align: right;"><a href="' . esc_url( $magic_link_url ) . '" class="button button-small">' . esc_html__( 'Configure', 'asai-withdraw-eu' ) . '</a></td>
						</tr>
						<tr>
							<td><strong>' . esc_html__( 'Merchant Notification', 'asai-withdraw-eu' ) . '</strong></td>
							<td><span class="badge" style="background:#f3f4f6;color:#374151;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">' . esc_html__( 'Store Admin', 'asai-withdraw-eu' ) . '</span></td>
							<td>' . esc_html__( 'Immediate dispatch alert notifying store fulfillment and accounting of verified or manual withdrawal declarations.', 'asai-withdraw-eu' ) . '</td>
							<td style="text-align: right;"><a href="' . esc_url( $merchant_url ) . '" class="button button-small">' . esc_html__( 'Configure', 'asai-withdraw-eu' ) . '</a></td>
						</tr>
					</tbody>
				</table>';

			$settings = array(
				array(
					'title' => __( 'Outgoing Email Templates', 'asai-withdraw-eu' ),
					'type'  => 'title',
					'desc'  => __( 'ASAI WithdrawEU integrates natively with WooCommerce\'s email engine. Outgoing messages automatically inherit your store\'s brand header, logo, color scheme, and typography.', 'asai-withdraw-eu' ) . $templates_table_html,
					'id'    => 'asai_wd_email_templates_section',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'asai_wd_email_templates_section',
				),
				array(
					'title' => __( 'Store-Aligned Outgoing Email Settings', 'asai-withdraw-eu' ),
					'type'  => 'title',
					'desc'  => __( 'Configure the contact details, return shipping instructions, and physical return address inserted into outgoing customer receipts and notifications.', 'asai-withdraw-eu' ),
					'id'    => 'asai_wd_email_content_section',
				),
				array(
					'title'    => __( 'Merchant Notification Email', 'asai-withdraw-eu' ),
					'desc'     => __( 'Email address where merchant withdrawal notices will be sent. Defaults to administration email if left empty.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'merchant_email',
					'default'  => '',
					'type'     => 'email',
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Customer Support & Reply-To Email', 'asai-withdraw-eu' ),
					'desc'     => __( 'Email address for customer inquiries, human assistance requests, and reply-to correspondence. Defaults to merchant email if left blank.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'support_email',
					'default'  => '',
					'type'     => 'email',
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Return Shipping Instructions', 'asai-withdraw-eu' ),
					'desc'     => __( 'Instructions inserted into the customer receipt under "What happens next". Outline your preferred carrier, packaging instructions, or return portal instructions.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'return_instructions',
					'default'  => '',
					'type'     => 'textarea',
					'css'      => 'min-width:400px; height:80px;',
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Physical Return Address', 'asai-withdraw-eu' ),
					'desc'     => __( 'Where consumers should ship returned goods. Leave blank to automatically use the store address from WooCommerce General Settings.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'return_address',
					'default'  => '',
					'type'     => 'textarea',
					'css'      => 'min-width:400px; height:70px;',
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Receipt Closing Note', 'asai-withdraw-eu' ),
					'desc'     => __( 'Closing note appearing immediately before the store signature in customer receipts.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'closing_text',
					'default'  => '',
					'type'     => 'textarea',
					'css'      => 'min-width:400px; height:70px;',
					'desc_tip' => true,
				),
				array(
					'title'             => __( 'Hourly Email Circuit Breaker', 'asai-withdraw-eu' ),
					'desc'              => __( 'Maximum customer receipt emails sent site-wide per hour. Protects your outgoing mail server reputation from abusive bursts.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'rate_global_emails',
					'default'           => 20,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 1, 'max' => 1000 ),
					'desc_tip'          => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'asai_wd_email_content_section',
				),
			);
		} elseif ( 'security' === $current_section ) {
			$settings = array(
				array(
					'title' => __( 'Anti-Abuse & Rate Limits', 'asai-withdraw-eu' ),
					'type'  => 'title',
					'desc'  => __( 'Fine-tune rate limiting and proxy headers to safeguard your store from spam.', 'asai-withdraw-eu' ),
					'id'    => 'asai_wd_security_options',
				),
				array(
					'title'             => __( 'IP Verification Attempts', 'asai-withdraw-eu' ),
					'desc'              => __( 'Maximum Step 1 order lookup attempts allowed from a single IP address within the IP Rate Window before throttling triggers.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'rate_ip_attempts',
					'default'           => 5,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 1, 'max' => 100 ),
					'desc_tip'          => true,
				),
				array(
					'title'             => __( 'IP Rate Window (minutes)', 'asai-withdraw-eu' ),
					'desc'              => __( 'Duration in minutes for each per-IP verification throttle window. After this period expires, the visitor attempt counter resets automatically.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'rate_ip_window',
					'default'           => 15,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 1, 'max' => 1440 ),
					'desc_tip'          => true,
				),
				array(
					'title'             => __( 'Per-Order Attempts / Hour', 'asai-withdraw-eu' ),
					'desc'              => __( 'Maximum total verification attempts allowed against any single order number per hour across all IP addresses, blocking distributed guessing attacks.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'rate_order_attempts',
					'default'           => 10,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 1, 'max' => 500 ),
					'desc_tip'          => true,
				),
				array(
					'title'             => __( 'Per-Order Confirmations / 24h', 'asai-withdraw-eu' ),
					'desc'              => __( 'Maximum confirmed withdrawal declarations permitted for the same order number within a 24-hour period, allowing legitimate partial withdrawals while stopping duplicate floods.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'rate_order_confirms',
					'default'           => 3,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 1, 'max' => 50 ),
					'desc_tip'          => true,
				),
				array(
					'title'             => __( 'Site Receipt Circuit Breaker', 'asai-withdraw-eu' ),
					'desc'              => __( 'Maximum automated customer receipt emails sent site-wide per hour. If tripped, declarations are still logged and merchants can resend receipts manually from the Withdrawals vault.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'rate_global_emails',
					'default'           => 20,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 5, 'max' => 1000 ),
					'desc_tip'          => true,
				),
				array(
					'title'    => __( 'Trusted Reverse Proxy', 'asai-withdraw-eu' ),
					'desc'     => __( 'Enable if your store is behind Cloudflare, Fastly, AWS CloudFront, or an NGINX reverse proxy.', 'asai-withdraw-eu' ),
					'desc_tip' => __( 'When enabled, the plugin reads the real visitor IP from the selected Proxy Header below instead of REMOTE_ADDR so rate limits target individual visitors rather than your proxy server.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'trusted_proxy',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Proxy Header', 'asai-withdraw-eu' ),
					'desc'     => __( 'HTTP server header containing the genuine client IP address when Trusted Reverse Proxy is enabled. Use CF-Connecting-IP for Cloudflare.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'proxy_header',
					'default'  => 'HTTP_X_FORWARDED_FOR',
					'type'     => 'select',
					'options'  => array(
						'HTTP_X_FORWARDED_FOR'  => 'X-Forwarded-For (default)',
						'HTTP_CF_CONNECTING_IP' => 'CF-Connecting-IP (Cloudflare)',
						'HTTP_X_REAL_IP'        => 'X-Real-IP',
					),
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Audit IP Storage', 'asai-withdraw-eu' ),
					'desc'     => __( 'Choose whether visitor IP addresses recorded inside the cryptographic audit chain are stored in full or as one-way HMAC-SHA256 hashes for stricter GDPR data minimization.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'ip_storage',
					'default'  => 'full',
					'type'     => 'select',
					'options'  => array(
						'full'   => __( 'Store full IP', 'asai-withdraw-eu' ),
						'hashed' => __( 'Store HMAC-hashed IP only', 'asai-withdraw-eu' ),
					),
					'desc_tip' => true,
				),
				array(
					'title'    => __( 'Hashed One-Time Access Links (Magic Links)', 'asai-withdraw-eu' ),
					'desc'     => __( 'Require guest customers to verify via a single-use cryptographic link sent to their billing email.', 'asai-withdraw-eu' ),
					'desc_tip' => __( 'Prevents attackers from probing order numbers and email addresses to view order line items. Guest users receive a one-time hashed link at the order billing email before Step 2 opens. Logged-in customers accessing their own orders bypass this step automatically.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'magic_link',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'title'             => __( 'Magic Link Expiry (minutes)', 'asai-withdraw-eu' ),
					'desc'              => __( 'Number of minutes a single-use guest verification link remains valid before expiring automatically (between 5 and 120 minutes).', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'magic_link_ttl',
					'default'           => 30,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 5, 'max' => 120 ),
					'desc_tip'          => true,
				),
				array(
					'type' => 'sectionend',
					'id'   => 'asai_wd_security_options',
				),
			);
		} elseif ( 'legal' === $current_section ) {
			$settings = array(
				array(
					'title' => __( 'Legal Deadlines & Policy Synchronization', 'asai-withdraw-eu' ),
					'type'  => 'title',
					'desc'  => sprintf(
						/* translators: %s: shortcode tag */
						__( 'Statutory deadlines and checkout waiver for digital items. To prevent compliance drift, use the %s shortcode on your website policy page to dynamically output statutory terms reflecting your exact settings.', 'asai-withdraw-eu' ),
						'<code>[asai_withdrawal_terms]</code>'
					),
					'id'    => 'asai_wd_legal_options',
				),
				array(
					'title'             => __( 'Standard Withdrawal Window (days)', 'asai-withdraw-eu' ),
					'desc'              => __( 'Number of calendar days consumers have to withdraw from a distance contract after delivery. EU law mandates a minimum of 14 days; increase this if your store offers a longer voluntary return period.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'period_days',
					'default'           => 14,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 14, 'max' => 365 ),
					'desc_tip'          => true,
				),
				array(
					'title'             => __( 'Delivery Buffer (days)', 'asai-withdraw-eu' ),
					'desc'              => __( 'Estimated transit days added to the WooCommerce Order Completed timestamp when no exact carrier delivery date is supplied via filter. Used to estimate whether a declaration is timely.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'delivery_buffer_days',
					'default'           => 3,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 0, 'max' => 60 ),
					'desc_tip'          => true,
				),
				array(
					'title'             => __( 'Statutory Refund Deadline (days)', 'asai-withdraw-eu' ),
					'desc'              => __( 'Number of days from receiving a withdrawal declaration by which reimbursement must be issued (14 days under Article 13(1) CRD). Drives the admin countdown and customer receipt date.', 'asai-withdraw-eu' ),
					'id'                => Settings::PREFIX . 'refund_days',
					'default'           => 14,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => 1, 'max' => 60 ),
					'desc_tip'          => true,
				),
				array(
					'title'    => __( 'Digital Content Waiver at Checkout', 'asai-withdraw-eu' ),
					'desc'     => __( 'Require consumer consent at checkout for immediate digital downloads (Art. 16(m) CRD).', 'asai-withdraw-eu' ),
					'desc_tip' => __( 'Displays a mandatory consent checkbox on Classic and Block Checkout whenever the cart contains downloadable products, recording the UTC consent timestamp on the order to document statutory withdrawal waiver under Article 16(m).', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'digital_waiver',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Delete Data on Uninstall', 'asai-withdraw-eu' ),
					'desc'     => __( 'Drop all plugin database tables and options when the plugin is deleted.', 'asai-withdraw-eu' ),
					'desc_tip' => __( 'Keep unchecked if you must retain statutory withdrawal logs and cryptographic audit evidence for tax or legal audits. When enabled, deleting the plugin permanently drops wp_asai_wd_requests, wp_asai_wd_audit, and wp_asai_wd_throttle.', 'asai-withdraw-eu' ),
					'id'       => Settings::PREFIX . 'delete_data_on_uninstall',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'asai_wd_legal_options',
				),
				array(
					'title' => __( 'Compliance & Boundary Architecture ("What We Deliberately Don\'t Do")', 'asai-withdraw-eu' ),
					'type'  => 'title',
					'desc'  => __( 'To eliminate merchant liability and prevent software overreach, ASAI WithdrawEU operates under strict architectural boundaries:<br /><br />
					<strong>1. No automated refund execution:</strong> The plugin records legal declarations. Refunds remain strictly within WooCommerce where merchants evaluate returns and condition.<br />
					<strong>2. No stored monetary amounts:</strong> What a store owes depends on returned goods condition, delivery fees, and discounts. Storing a fixed sum at declaration creates legal exposure.<br />
					<strong>3. Sealed goods are manual decisions:</strong> Software cannot verify whether physical hygiene packaging was unsealed post-delivery.<br />
					<strong>4. Zero IBAN/Bank credential collection:</strong> CRD Art. 13(1) mandates refunds via the original payment method. We deliberately never solicit or store bank account numbers.', 'asai-withdraw-eu' ),
					'id'    => 'asai_wd_boundaries_info',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'asai_wd_boundaries_info',
				),
			);
		}

		$settings = (array) apply_filters( 'asai_wd_get_settings', $settings, $current_section );

		return apply_filters( 'woocommerce_get_settings_' . $this->id, $settings, $current_section ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce settings hook.
	}

	public function output() {
		$icon_file       = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
		$ver             = file_exists( $icon_file ) ? (string) filemtime( $icon_file ) : ASAI_WD_VERSION;
		$logo_url        = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $ver;
		$current_section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only settings section routing.
		?>
		<div class="asai-wd-admin-hero" style="background:#090d16;background:linear-gradient(135deg, #090d16 0%, #0f1e36 100%);padding:22px 26px;border-radius:14px;margin:20px 0 25px 0;display:flex;align-items:center;gap:22px;border:1px solid rgba(56,189,248,0.28);box-shadow:0 12px 24px -6px rgba(15,23,42,0.18);">
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="ASAI WithdrawEU Logo" style="width:68px;height:68px;border-radius:14px;box-shadow:0 8px 16px rgba(0,0,0,0.45);border:1px solid rgba(255,255,255,0.16);object-fit:cover;flex-shrink:0;" />
			<div>
				<h2 style="color:#ffffff;margin:0 0 6px 0;font-size:1.35rem;font-weight:700;letter-spacing:-0.02em;display:flex;align-items:center;gap:10px;">
					ASAI WithdrawEU
					<span style="background:rgba(56,189,248,0.18);color:#38bdf8;font-size:0.75rem;padding:2px 8px;border-radius:9999px;font-weight:600;border:1px solid rgba(56,189,248,0.35);">v<?php echo esc_html( ASAI_WD_VERSION ); ?></span>
				</h2>
				<p style="color:#94a3b8;margin:0;font-size:0.875rem;line-height:1.45;max-width:760px;">
					<?php esc_html_e( 'Strict, lightweight, HPOS-native implementation of the EU Directive 2023/2673 "Withdrawal Button" obligation. Featuring 256-bit cryptographic audit chains, zero IBAN liability, and geo-fenced compliance.', 'asai-withdraw-eu' ); ?>
				</p>
				<span style="color:#64748b;font-size:0.8125rem;margin-top:6px;display:block;">
					<?php esc_html_e( 'Designed under and by ASAI - Affinity Smart Ai | Patrick Matthews', 'asai-withdraw-eu' ); ?>
					&mdash;
					<a href="<?php echo esc_url( 'https://affinitysmartai.co.uk/' ); ?>" target="_blank" rel="noopener noreferrer" style="color:#38bdf8;text-decoration:none;font-weight:500;">affinitysmartai.co.uk</a>
				</span>
			</div>
		</div>
		<?php
		if ( 'documentation' === $current_section ) {
			$GLOBALS['hide_save_button'] = true; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce core settings flag.
			$this->render_documentation();
			return;
		}
		if ( '' !== $current_section && has_action( 'asai_wd_render_settings_section_' . $current_section ) ) {
			do_action( 'asai_wd_render_settings_section_' . $current_section );
			return;
		}
		parent::output();
	}

	/**
	 * Render the built-in Merchant & Developer Documentation tab.
	 */
	private function render_documentation(): void {
		$vault_url        = admin_url( 'admin.php?page=asai-withdraw-eu' );
		$audit_url        = admin_url( 'admin.php?page=asai-withdraw-eu&tab=audit' );
		$general_url      = admin_url( 'admin.php?page=wc-settings&tab=asai_wd' );
		$emails_url       = admin_url( 'admin.php?page=wc-settings&tab=asai_wd&section=emails' );
		$security_url     = admin_url( 'admin.php?page=wc-settings&tab=asai_wd&section=security' );
		$legal_url        = admin_url( 'admin.php?page=wc-settings&tab=asai_wd&section=legal' );
		$wc_emails_url    = admin_url( 'admin.php?page=wc-settings&tab=email' );
		$withdrawal_url   = Settings::page_url();
		$card_style       = 'background:#ffffff;border:1px solid #dcdcde;border-radius:8px;padding:20px 24px;margin:0 0 18px 0;max-width:980px;';
		$heading_style    = 'margin:0 0 10px 0;font-size:1.05rem;color:#0f172a;border-bottom:1px solid #e5e7eb;padding-bottom:8px;';
		$list_style       = 'margin:8px 0 0 18px;list-style:disc;line-height:1.6;color:#334155;';
		$num_list_style   = 'margin:8px 0 0 20px;list-style:decimal;line-height:1.65;color:#334155;';
		$code_block_style = 'background:#0f172a;color:#e2e8f0;padding:12px 14px;border-radius:6px;overflow-x:auto;font-family:monospace;font-size:12.5px;margin:10px 0 0 0;';
		?>
		<div class="asai-wd-docs" style="max-width:980px;">

			<div style="<?php echo esc_attr( $card_style ); ?>">
				<h3 style="<?php echo esc_attr( $heading_style ); ?>"><?php esc_html_e( '1. Quick-Start Setup Checklist', 'asai-withdraw-eu' ); ?></h3>
				<p style="margin:0 0 8px 0;color:#475569;">
					<?php esc_html_e( 'ASAI WithdrawEU works out of the box on activation, but completing these five checks ensures your store is ready for EU Directive (EU) 2023/2673 (Article 11a CRD) compliance:', 'asai-withdraw-eu' ); ?>
				</p>
				<ol style="<?php echo esc_attr( $num_list_style ); ?>">
					<li>
						<strong><?php esc_html_e( 'Verify the Withdrawal Page:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'On activation, the plugin creates a published page containing the [asai_withdrawal_form] shortcode.', 'asai-withdraw-eu' ); ?>
						<?php if ( '' !== $withdrawal_url ) : ?>
							<a href="<?php echo esc_url( $withdrawal_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open your live withdrawal page', 'asai-withdraw-eu' ); ?></a>
						<?php else : ?>
							<a href="<?php echo esc_url( $general_url ); ?>"><?php esc_html_e( 'Assign a Withdrawal Page in General Settings', 'asai-withdraw-eu' ); ?></a>
						<?php endif; ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Set Return Address & Shipping Instructions:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Open', 'asai-withdraw-eu' ); ?>
						<a href="<?php echo esc_url( $emails_url ); ?>"><?php esc_html_e( 'Email Notifications', 'asai-withdraw-eu' ); ?></a>
						<?php esc_html_e( 'to enter your warehouse return address, return shipping instructions, and internal merchant alert email.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Review Geo-Targeting & Button Placement:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'In', 'asai-withdraw-eu' ); ?>
						<a href="<?php echo esc_url( $general_url ); ?>"><?php esc_html_e( 'General Settings', 'asai-withdraw-eu' ); ?></a>,
						<?php esc_html_e( 'keep Geo-Targeting off while testing from outside the EU, then enable it if you only want the floating trigger shown to EU/EEA visitors.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Configure Proxy Headers (if behind Cloudflare/CDN):', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'In', 'asai-withdraw-eu' ); ?>
						<a href="<?php echo esc_url( $security_url ); ?>"><?php esc_html_e( 'Security & Limits', 'asai-withdraw-eu' ); ?></a>,
						<?php esc_html_e( 'enable Trusted Reverse Proxy and select CF-Connecting-IP (or your CDN header) so rate limits apply per visitor.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Harden the Audit Chain Key (Recommended):', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Copy the ASAI_WD_AUDIT_KEY constant snippet shown in', 'asai-withdraw-eu' ); ?>
						<a href="<?php echo esc_url( $audit_url ); ?>"><?php esc_html_e( 'Withdrawals (EU) > Audit Chain Integrity', 'asai-withdraw-eu' ); ?></a>
						<?php esc_html_e( 'into your wp-config.php file for maximum tamper resistance.', 'asai-withdraw-eu' ); ?>
					</li>
				</ol>
			</div>

			<div style="<?php echo esc_attr( $card_style ); ?>">
				<h3 style="<?php echo esc_attr( $heading_style ); ?>"><?php esc_html_e( '2. How the 2-Step Consumer Withdrawal Flow Works', 'asai-withdraw-eu' ); ?></h3>
				<ol style="<?php echo esc_attr( $num_list_style ); ?>">
					<li>
						<strong><?php esc_html_e( 'Permanent Entry Point:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Visitors click the floating "Withdraw from contract here" button, a shortcode/block button, or the 1-click "Withdraw from Contract" action inside My Account > Orders and Order Details.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Step 1 — Order Identification & Anti-Harvesting:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Logged-in customers can select an eligible order directly and jump straight to Step 2. Guest shoppers enter their name, order number, and billing email; when Magic Links are enabled, a single-use cryptographic link is emailed to the stored billing address to protect customer data from scrapers.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Step 2 — Item Selection & Explicit Confirmation:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Every eligible line item is displayed with a checkbox and editable quantity stepper, allowing full or partial contract withdrawal. Items marked with an Article 16 statutory exclusion are clearly labeled. Clicking "Confirm withdrawal" records the legal declaration.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Immediate Durable Medium Proof & Audit Trail:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'The plugin immediately writes the declaration to wp_asai_wd_requests, appends an HMAC-SHA256 entry to wp_asai_wd_audit, adds a private order note to the WooCommerce order, dispatches the Customer Withdrawal Receipt email, and alerts store staff.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Fallback & Human Assistance:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'If a customer cannot match their order automatically, Manual Fallback records a timestamped manual declaration for staff review, and Human Assistance routes direct inquiries to your support email.', 'asai-withdraw-eu' ); ?>
					</li>
				</ol>
			</div>

			<div style="<?php echo esc_attr( $card_style ); ?>">
				<h3 style="<?php echo esc_attr( $heading_style ); ?>"><?php esc_html_e( '3. Shortcodes & Gutenberg Block', 'asai-withdraw-eu' ); ?></h3>
				<table class="widefat fixed striped" style="margin-top:10px;">
					<thead>
						<tr>
							<th style="width:320px;"><?php esc_html_e( 'Shortcode / Block', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Purpose & Usage', 'asai-withdraw-eu' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><code>[asai_withdrawal_form]</code></td>
							<td><?php esc_html_e( 'Renders the complete 2-step statutory withdrawal workflow (including magic link verification, item selection, manual fallback, and human assistance views). Placed automatically on your /withdrawal/ page.', 'asai-withdraw-eu' ); ?></td>
						</tr>
						<tr>
							<td><code>[asai_withdrawal_button label="Withdraw from contract" class="my-btn"]</code></td>
							<td><?php esc_html_e( 'Outputs a standalone trigger button anywhere in posts, pages, menus, or footers. Both label and class attributes are optional and automatically honor Geo-Targeting rules.', 'asai-withdraw-eu' ); ?></td>
						</tr>
						<tr>
							<td><code>[asai_withdrawal_terms]</code></td>
							<td><?php esc_html_e( 'Dynamically renders your store\'s Right of Withdrawal legal notice and EU Annex I(B) Model Withdrawal Form synchronized with your live withdrawal window, return address, and contact settings.', 'asai-withdraw-eu' ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Block: EU Withdrawal Button', 'asai-withdraw-eu' ); ?></strong><br /><small><code>asai/withdrawal-button</code></small></td>
							<td><?php esc_html_e( 'Server-rendered Gutenberg block under the WooCommerce block category with alignment, spacing, typography, and custom label controls.', 'asai-withdraw-eu' ); ?></td>
						</tr>
					</tbody>
				</table>
			</div>

			<div style="<?php echo esc_attr( $card_style ); ?>">
				<h3 style="<?php echo esc_attr( $heading_style ); ?>"><?php esc_html_e( '4. Managing Withdrawals, Refunds & Audit Verification', 'asai-withdraw-eu' ); ?></h3>
				<ul style="<?php echo esc_attr( $list_style ); ?>">
					<li>
						<strong><?php esc_html_e( 'Declarations Vault & Live 14-Day Refund Countdown:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Manage all incoming declarations at', 'asai-withdraw-eu' ); ?>
						<a href="<?php echo esc_url( $vault_url ); ?>"><?php esc_html_e( 'WooCommerce > Withdrawals (EU)', 'asai-withdraw-eu' ); ?></a>.
						<?php esc_html_e( 'Track live 14-day Article 13(1) CRD refund countdown clocks, receive overdue and impending (72h) deadline alerts, search by reference/order/customer, filter by date range or status (Received, Possibly Late, Manual Review, Resolved), resend customer durable-medium receipts, and mark declarations resolved with an audit note once refunded in WooCommerce.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Why Order Statuses Are Not Auto-Refunded:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Under Article 13(3) CRD, merchants may withhold reimbursement until returned goods are received or proof of return shipment is provided. ASAI WithdrawEU records the legal declaration and private order note without mutating order status or issuing blind refunds.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Immutable CSV Export:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Click "Export Immutable CSV" in the Withdrawals vault to download a full or date/status-filtered compliance report. All cells are sanitized against spreadsheet formula injection (=, +, -, @).', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Audit Chain Integrity:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Use', 'asai-withdraw-eu' ); ?>
						<a href="<?php echo esc_url( $audit_url ); ?>"><?php esc_html_e( 'Audit Chain Integrity', 'asai-withdraw-eu' ); ?></a>
						<?php esc_html_e( 'at any time to verify every HMAC-SHA256 entry in wp_asai_wd_audit from genesis to the current chain head.', 'asai-withdraw-eu' ); ?>
					</li>
				</ul>
			</div>

			<div style="<?php echo esc_attr( $card_style ); ?>">
				<h3 style="<?php echo esc_attr( $heading_style ); ?>"><?php esc_html_e( '5. Product Exclusions (Art. 16 CRD), Digital Waiver & Emails', 'asai-withdraw-eu' ); ?></h3>
				<ul style="<?php echo esc_attr( $list_style ); ?>">
					<li>
						<strong><?php esc_html_e( 'Product & Category Exclusions:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Set statutory Article 16 exemptions (custom-made goods, perishable items, sealed hygiene products, etc.) on any individual product under Product Data > General > Withdrawal exclusion, or apply a default across an entire category under Products > Categories.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Digital Content Checkout Waiver:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Enable "Digital Content Waiver at Checkout" in', 'asai-withdraw-eu' ); ?>
						<a href="<?php echo esc_url( $legal_url ); ?>"><?php esc_html_e( 'Legal & Exclusions', 'asai-withdraw-eu' ); ?></a>
						<?php esc_html_e( 'to add an Article 16(m) immediate-performance consent checkbox to Classic and Block Checkout whenever downloadable items are in the cart.', 'asai-withdraw-eu' ); ?>
					</li>
					<li>
						<strong><?php esc_html_e( 'Email Templates & Theme Overrides:', 'asai-withdraw-eu' ); ?></strong>
						<?php esc_html_e( 'Customize subjects, headings, and content for all three emails under', 'asai-withdraw-eu' ); ?>
						<a href="<?php echo esc_url( $wc_emails_url ); ?>"><?php esc_html_e( 'WooCommerce > Settings > Emails', 'asai-withdraw-eu' ); ?></a>.
						<?php esc_html_e( 'Developers can override HTML or plain-text templates by copying files from templates/emails/ into your-theme/woocommerce/emails/.', 'asai-withdraw-eu' ); ?>
					</li>
				</ul>
			</div>

			<div style="<?php echo esc_attr( $card_style ); ?>">
				<h3 style="<?php echo esc_attr( $heading_style ); ?>"><?php esc_html_e( '6. Developer Hooks & Filters Reference', 'asai-withdraw-eu' ); ?></h3>
				<p style="margin:0 0 8px 0;color:#475569;">
					<?php esc_html_e( 'Extend or integrate ASAI WithdrawEU with carrier tracking plugins, ERP systems, or custom workflows using these WordPress actions and filters:', 'asai-withdraw-eu' ); ?>
				</p>
				<pre style="<?php echo esc_attr( $code_block_style ); ?>"><?php echo esc_html( "// Actions\ndo_action( 'asai_wd_withdrawal_received', int \$request_id, WC_Order \$order );\ndo_action( 'asai_wd_manual_received', int \$request_id );\n\n// Filters\napply_filters( 'asai_wd_is_visitor_eligible', bool \$eligible, string \$country );\napply_filters( 'asai_wd_eu_countries', string[] \$countries );\napply_filters( 'asai_wd_delivery_date', DateTimeImmutable \$estimate, WC_Order \$order );\napply_filters( 'asai_wd_item_exclusion', array \$result, WC_Order_Item_Product \$item, WC_Order \$order );\napply_filters( 'asai_wd_eligible_statuses', string[] \$statuses );\napply_filters( 'asai_wd_resolve_order_id', int|string \$order_id, string \$order_number );" ); ?></pre>
			</div>

			<div style="<?php echo esc_attr( $card_style ); ?>">
				<h3 style="<?php echo esc_attr( $heading_style ); ?>"><?php esc_html_e( '7. Community License & Support Policy', 'asai-withdraw-eu' ); ?></h3>
				<p style="margin:0;color:#475569;line-height:1.6;">
					<?php esc_html_e( 'ASAI WithdrawEU is provided 100% free of charge under the GPLv2 or later license as a turnkey EU compliance utility for the WooCommerce community. The software is provided as-is without direct individual support; general fixes and regulatory updates are released via the plugin changelog. For automated payment gateway refund execution, Article 14(2) diminished-value deductions, Article 13(3) self-service RMA return portals, Slack/webhook deadline escalations, and commercial SLA support, explore ASAI WithdrawEU Pro at', 'asai-withdraw-eu' ); ?>
					<a href="<?php echo esc_url( 'https://affinitysmartai.co.uk/' ); ?>" target="_blank" rel="noopener noreferrer">https://affinitysmartai.co.uk/</a>.
				</p>
			</div>

		</div>
		<?php
	}
}
