<?php
/**
 * One-time verification email sent to the order's billing email containing the access link.
 *
 * @package ASAI\WithdrawEU\Emails
 */

namespace ASAI\WithdrawEU\Emails;

use ASAI\WithdrawEU\Magic_Link;
use ASAI\WithdrawEU\Settings;
use WC_Email;
use WC_Order;

defined( 'ABSPATH' ) || exit;

class Magic_Link_Email extends WC_Email {

	public string $access_url = '';
	public int $expires_minutes = 30;

	public function __construct() {
		$this->id             = 'asai_wd_magic_link';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal verification link (EU)', 'asai-withdraw-eu' );
		$this->description    = __( 'One-time secure access link sent to the customer billing email to verify identity before withdrawing.', 'asai-withdraw-eu' );
		$this->template_html  = 'emails/customer-magic-link.php';
		$this->template_plain = 'emails/plain/customer-magic-link.php';
		$this->template_base  = ASAI_WD_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
		);
		parent::__construct();
	}

	public function get_default_subject() {
		return __( 'Verify your withdrawal request — order {order_number}', 'asai-withdraw-eu' );
	}

	public function get_default_heading() {
		return __( 'Withdrawal Verification Link', 'asai-withdraw-eu' );
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'subject'            => array(
				'title'       => __( 'Subject', 'asai-withdraw-eu' ),
				'type'        => 'text',
				'desc_tip'    => true,
				/* translators: %s: available placeholder codes */
				'description' => sprintf( __( 'Available placeholders: %s', 'asai-withdraw-eu' ), '<code>{site_title}, {order_number}</code>' ),
				'placeholder' => $this->get_default_subject(),
				'default'     => '',
			),
			'heading'            => array(
				'title'       => __( 'Email heading', 'asai-withdraw-eu' ),
				'type'        => 'text',
				'desc_tip'    => true,
				/* translators: %s: available placeholder codes */
				'description' => sprintf( __( 'Available placeholders: %s', 'asai-withdraw-eu' ), '<code>{site_title}, {order_number}</code>' ),
				'placeholder' => $this->get_default_heading(),
				'default'     => '',
			),
			'additional_content' => array(
				'title'       => __( 'Additional content', 'asai-withdraw-eu' ),
				'type'        => 'textarea',
				'css'         => 'width:400px; height: 75px;',
				'description' => __( 'Text to appear below the main email content. Available placeholders: {site_title}, {order_number}', 'asai-withdraw-eu' ),
				'placeholder' => __( 'N/A', 'asai-withdraw-eu' ),
				'default'     => $this->get_default_additional_content(),
				'desc_tip'    => true,
			),
			'email_type'         => array(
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

	/**
	 * @param WC_Order $order
	 * @param string   $raw_token
	 */
	public function trigger( WC_Order $order, string $raw_token ): bool {
		$this->setup_locale();
		$this->object          = $order;
		$this->recipient       = $order->get_billing_email(); // Strictly the stored billing address
		$this->access_url      = Magic_Link::get_url( $raw_token );
		$this->expires_minutes = Settings::int( 'magic_link_ttl', 5, 120 ) ?: 30;
		$this->placeholders['{order_number}'] = $order->get_order_number();

		$sent = false;
		if ( $this->get_recipient() ) {
			$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
		return $sent;
	}

	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'              => $this->object,
				'access_url'         => $this->access_url,
				'expires_minutes'    => $this->expires_minutes,
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => false,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'              => $this->object,
				'access_url'         => $this->access_url,
				'expires_minutes'    => $this->expires_minutes,
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => true,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}
}
