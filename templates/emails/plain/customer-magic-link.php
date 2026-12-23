<?php
/**
 * Customer magic link verification email (plain text).
 *
 * @package ASAI\WithdrawEU
 *
 * @var WC_Order $order
 * @var string   $access_url
 * @var int      $expires_minutes
 * @var string   $email_heading
 * @var string   $additional_content
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";

/* translators: %s: customer first name */
echo esc_html( sprintf( __( 'Hi %s,', 'asai-withdraw-eu' ), $order->get_billing_first_name() ) ) . "\n\n";

/* translators: %s: order number */
echo esc_html( sprintf( __( 'A request to withdraw from contract was initiated for order #%s.', 'asai-withdraw-eu' ), $order->get_order_number() ) ) . "\n\n";

echo esc_html__( 'To confirm your identity and select the items you wish to withdraw, please use the secure link below:', 'asai-withdraw-eu' ) . "\n\n";

echo esc_url( $access_url ) . "\n\n";

/* translators: %d: minutes */
echo esc_html( sprintf( __( 'This single-use link expires in %d minutes. If you did not initiate this request, you can safely ignore this email; no withdrawal will be processed without your confirmation.', 'asai-withdraw-eu' ), (int) $expires_minutes ) ) . "\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}
