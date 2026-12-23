<?php
/**
 * Merchant notification for verified and manual withdrawals.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU\Emails;

use ASAI\WithdrawEU\Audit_Log;
use ASAI\WithdrawEU\Request_Repository;
use ASAI\WithdrawEU\Settings;
use WC_Email;
use WC_Order;

defined( 'ABSPATH' ) || exit;

class Merchant_Notice extends WC_Email {

	/** @var object|null */
	public $request = null;

	public function __construct() {
		$this->id             = 'asai_wd_merchant_notice';
		$this->title          = __( 'Withdrawal notification (EU)', 'asai-withdraw-eu' );
		$this->description    = __( 'Sent to the store when a customer declares a withdrawal (verified or manual).', 'asai-withdraw-eu' );
		$this->template_html  = 'emails/admin-withdrawal-notice.php';
		$this->template_plain = 'emails/plain/admin-withdrawal-notice.php';
		$this->template_base  = ASAI_WD_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
			'{reference}'    => '',
		);
		parent::__construct();
		$recipient       = trim( (string) $this->get_option( 'recipient', '' ) );
		$this->recipient = '' !== $recipient ? $recipient : Settings::merchant_email();
	}

	public function get_default_subject() {
		if ( $this->request && ! empty( $this->request->is_partial ) ) {
			return __( '[{site_title}] Partial withdrawal declared — ref. {reference}', 'asai-withdraw-eu' );
		}
		return __( '[{site_title}] Withdrawal declared — ref. {reference}', 'asai-withdraw-eu' );
	}

	public function get_default_heading() {
		if ( $this->request && ! empty( $this->request->is_partial ) ) {
			return __( 'A customer has declared a partial withdrawal', 'asai-withdraw-eu' );
		}
		return __( 'A customer has withdrawn from a contract', 'asai-withdraw-eu' );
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

	public function trigger( $request_id ): void {
		$this->setup_locale();
		$request = Request_Repository::get( (int) $request_id );
		if ( $request && $this->is_enabled() && $this->get_recipient() ) {
			$order         = $request->order_id ? wc_get_order( (int) $request->order_id ) : null;
			$this->request = $request;
			$this->object  = $order instanceof WC_Order ? $order : false;
			$this->placeholders['{order_number}'] = $order instanceof WC_Order ? $order->get_order_number() : $request->order_reference;
			$this->placeholders['{reference}']    = $request->uuid;
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
	}

	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args( false ), '', $this->template_base );
	}

	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args( true ), '', $this->template_base );
	}

	private function template_args( bool $plain ): array {
		return array(
			'order'              => $this->object,
			'request'            => $this->request,
			'audit_head'         => Audit_Log::head(),
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'sent_to_admin'      => true,
			'plain_text'         => $plain,
			'email'              => $this,
		);
	}

	public function init_form_fields() {
		parent::init_form_fields();
		$this->form_fields = array_merge(
			array_slice( $this->form_fields, 0, 1, true ),
			array(
				'recipient' => array(
					'title'       => __( 'Recipient(s)', 'asai-withdraw-eu' ),
					'type'        => 'text',
					/* translators: %s: default email */
					'description' => sprintf( __( 'Comma separated. Defaults to %s.', 'asai-withdraw-eu' ), '<code>' . esc_html( Settings::merchant_email() ) . '</code>' ),
					'placeholder' => '',
					'default'     => '',
					'desc_tip'    => true,
				),
			),
			array_slice( $this->form_fields, 1, null, true )
		);
	}
}
