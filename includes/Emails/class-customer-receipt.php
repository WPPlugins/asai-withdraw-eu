<?php
/**
 * Durable-medium receipt sent to the order's billing email (never a typed address).
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU\Emails;

use ASAI\WithdrawEU\Audit_Log;
use ASAI\WithdrawEU\Rate_Limiter;
use ASAI\WithdrawEU\Request_Repository;
use ASAI\WithdrawEU\Settings;
use WC_Email;
use WC_Order;

defined( 'ABSPATH' ) || exit;

class Customer_Receipt extends WC_Email {

	/** @var object|null */
	public $request = null;

	public function __construct() {
		$this->id             = 'asai_wd_customer_receipt';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal receipt (EU)', 'asai-withdraw-eu' );
		$this->description    = __( 'Legally required, timestamped confirmation sent to the customer when they confirm a withdrawal. It cannot be disabled.', 'asai-withdraw-eu' );
		$this->template_html  = 'emails/customer-withdrawal-receipt.php';
		$this->template_plain = 'emails/plain/customer-withdrawal-receipt.php';
		$this->template_base  = ASAI_WD_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
			'{reference}'    => '',
		);
		parent::__construct();
	}

	public function get_default_subject() {
		if ( $this->request && ! empty( $this->request->is_partial ) ) {
			return __( 'Confirmation of partial withdrawal — order {order_number}', 'asai-withdraw-eu' );
		}
		return __( 'Confirmation of your withdrawal — order {order_number}', 'asai-withdraw-eu' );
	}

	public function get_default_heading() {
		if ( $this->request && ! empty( $this->request->is_partial ) ) {
			return __( 'Confirmation of Partial Withdrawal', 'asai-withdraw-eu' );
		}
		return __( 'We have received your withdrawal', 'asai-withdraw-eu' );
	}

	public function get_subject() {
		$subject = $this->get_option( 'subject', '' );
		if ( '' === $subject ) {
			$subject = $this->get_default_subject();
		} elseif ( $this->request && ! empty( $this->request->is_partial ) && false === stripos( $subject, 'partial' ) ) {
			$subject = __( '[Partial]', 'asai-withdraw-eu' ) . ' ' . $subject;
		}
		return apply_filters( 'woocommerce_email_subject_' . $this->id, $this->format_string( $subject ), $this->object, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email hook.
	}

	public function get_heading() {
		$heading = $this->get_option( 'heading', '' );
		if ( '' === $heading ) {
			$heading = $this->get_default_heading();
		} elseif ( $this->request && ! empty( $this->request->is_partial ) && false === stripos( $heading, 'partial' ) ) {
			$heading = $heading . ' ' . __( '(Partial)', 'asai-withdraw-eu' );
		}
		return apply_filters( 'woocommerce_email_heading_' . $this->id, $this->format_string( $heading ), $this->object, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email hook.
	}

	/**
	 * The receipt is the consumer's proof; it must not be switched off.
	 */
	public function is_enabled() {
		return true;
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'subject'             => array(
				'title'       => __( 'Subject', 'asai-withdraw-eu' ),
				'type'        => 'text',
				'desc_tip'    => true,
				/* translators: %s: available placeholder codes */
				'description' => sprintf( __( 'Available placeholders: %s', 'asai-withdraw-eu' ), '<code>{site_title}, {order_number}, {reference}, {customer_name}</code>' ),
				'placeholder' => $this->get_default_subject(),
				'default'     => '',
			),
			'heading'             => array(
				'title'       => __( 'Email heading', 'asai-withdraw-eu' ),
				'type'        => 'text',
				'desc_tip'    => true,
				/* translators: %s: available placeholder codes */
				'description' => sprintf( __( 'Available placeholders: %s', 'asai-withdraw-eu' ), '<code>{site_title}, {order_number}, {reference}, {customer_name}</code>' ),
				'placeholder' => $this->get_default_heading(),
				'default'     => '',
			),
			'return_instructions' => array(
				'title'       => __( 'Return instructions', 'asai-withdraw-eu' ),
				'type'        => 'textarea',
				'css'         => 'width:400px; height: 80px;',
				'placeholder' => __( 'If you have already received the goods, please return them without undue delay and no later than 14 days from today. Include a copy of this receipt in your return package.', 'asai-withdraw-eu' ),
				'description' => __( 'Specific packing, carrier, or RMA instructions for the consumer. Appears in the "What happens next" section.', 'asai-withdraw-eu' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'return_address'      => array(
				'title'       => __( 'Physical return address', 'asai-withdraw-eu' ),
				'type'        => 'textarea',
				'css'         => 'width:400px; height: 70px;',
				'placeholder' => __( 'Leave blank to use store address from WooCommerce General Settings.', 'asai-withdraw-eu' ),
				'description' => __( 'Address where the customer must ship returned merchandise. If blank, the store base address is used.', 'asai-withdraw-eu' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'closing_text'        => array(
				'title'       => __( 'Closing note', 'asai-withdraw-eu' ),
				'type'        => 'textarea',
				'css'         => 'width:400px; height: 70px;',
				'placeholder' => __( 'If you have questions regarding this withdrawal, please reply to this email or contact our support team.', 'asai-withdraw-eu' ),
				'description' => __( 'Closing note appearing immediately before the store signature block.', 'asai-withdraw-eu' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'additional_content'  => array(
				'title'       => __( 'Additional content', 'asai-withdraw-eu' ),
				'type'        => 'textarea',
				'css'         => 'width:400px; height: 75px;',
				'description' => __( 'Text to appear below the main email content. Available placeholders: {site_title}, {order_number}, {reference}, {customer_name}', 'asai-withdraw-eu' ),
				'placeholder' => __( 'N/A', 'asai-withdraw-eu' ),
				'default'     => $this->get_default_additional_content(),
				'desc_tip'    => true,
			),
			'email_type'          => array(
				'title'       => __( 'Email type', 'asai-withdraw-eu' ),
				'type'        => 'select',
				'description' => __( 'Choose which email format to send.', 'asai-withdraw-eu' ),
				'default'     => 'html',
				'class'       => 'email_type wc-enhanced-select',
				'options'     => $this->get_email_type_options(),
				'desc_tip'    => true,
			),
		);
	}

	public function get_return_instructions(): string {
		$custom = (string) $this->get_option( 'return_instructions', '' );
		if ( '' !== trim( $custom ) ) {
			return $this->format_string( $custom );
		}
		return __( 'If you have already received goods, please send them back to us without undue delay and no later than 14 days from today. To expedite your inspection and reimbursement, please enclose a copy of this confirmation or note your withdrawal reference on the return package.', 'asai-withdraw-eu' );
	}

	public function get_return_address(): string {
		$custom = (string) $this->get_option( 'return_address', '' );
		if ( '' !== trim( $custom ) ) {
			return $this->format_string( $custom );
		}
		$lines = array_filter( array(
			get_bloginfo( 'name' ),
			get_option( 'woocommerce_store_address' ),
			get_option( 'woocommerce_store_address_2' ),
			trim( (string) get_option( 'woocommerce_store_city' ) . ' ' . (string) get_option( 'woocommerce_store_postcode' ) ),
			WC()->countries->countries[ get_option( 'woocommerce_default_country' ) ] ?? (string) get_option( 'woocommerce_default_country' ),
		) );
		return implode( "\n", $lines );
	}

	public function get_closing_text(): string {
		$custom = (string) $this->get_option( 'closing_text', '' );
		if ( '' !== trim( $custom ) ) {
			return $this->format_string( $custom );
		}
		return sprintf(
			/* translators: %s: support email */
			__( 'If you have any questions or require guidance on your return, our customer service team is here to assist you at %s.', 'asai-withdraw-eu' ),
			Settings::support_email()
		);
	}

	/**
	 * @param int  $request_id Request ID.
	 * @param bool $is_resend  Admin-initiated resend (bypasses the site-wide breaker).
	 */
	public function trigger( $request_id, $is_resend = false ): bool {
		$this->setup_locale();
		$sent    = false;
		$request = Request_Repository::get( (int) $request_id );
		$order   = $request && $request->order_id ? wc_get_order( (int) $request->order_id ) : null;

		if ( $request && $order instanceof WC_Order ) {
			$this->request   = $request;
			$this->object    = $order;
			$this->recipient = $order->get_billing_email(); // Only ever the stored address.
			$this->placeholders['{order_number}']  = $order->get_order_number();
			$this->placeholders['{reference}']     = $request->uuid;
			$this->placeholders['{customer_name}'] = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
			$this->placeholders['{site_title}']    = $this->get_blogname();

			$within_breaker = $is_resend || Rate_Limiter::hit( 'global_receipts', Settings::int( 'rate_global_emails' ), HOUR_IN_SECONDS );

			if ( ! $within_breaker ) {
				Audit_Log::append( (int) $request->id, 'receipt_deferred', array( 'reason' => 'site_hourly_email_limit' ) );
				update_option( Settings::PREFIX . 'breaker_tripped', time(), false );
			} elseif ( $this->get_recipient() ) {
				$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
				Audit_Log::append(
					(int) $request->id,
					$sent ? 'receipt_sent' : 'receipt_failed',
					array(
						'recipient' => $this->get_recipient(),
						'subject'   => $this->get_subject(),
						'resend'    => (bool) $is_resend,
						'body_sha256' => hash( 'sha256', $this->get_content() ),
					)
				);
				if ( $sent ) {
					Request_Repository::update( (int) $request->id, array( 'receipt_sent_at_gmt' => gmdate( 'Y-m-d H:i:s' ) ) );
				}
			}
		}
		$this->restore_locale();
		return $sent;
	}

	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args( false ), '', $this->template_base );
	}

	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args( true ), '', $this->template_base );
	}

	private function template_args( bool $plain ): array {
		return array(
			'order'               => $this->object,
			'request'             => $this->request,
			'email_heading'       => $this->get_heading(),
			'additional_content'  => $this->get_additional_content(),
			'return_instructions' => $this->get_return_instructions(),
			'return_address'      => $this->get_return_address(),
			'closing_text'        => $this->get_closing_text(),
			'audit_anchor'        => Audit_Log::head(),
			'support_email'       => Settings::support_email(),
			'store_name'          => get_bloginfo( 'name' ),
			'sent_to_admin'       => false,
			'plain_text'          => $plain,
			'email'               => $this,
		);
	}
}
