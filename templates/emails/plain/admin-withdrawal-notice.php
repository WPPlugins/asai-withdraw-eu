<?php
/**
 * Merchant withdrawal notification (plain text).
 *
 * @package ASAI\WithdrawEU
 *
 * @var WC_Order|false $order
 * @var object         $request
 * @var string         $audit_head
 * @var string         $email_heading
 * @var string         $additional_content
 */

defined( 'ABSPATH' ) || exit;

$asai_items   = json_decode( (string) $request->items_json, true ) ?: array();
$asai_partial = ! empty( $request->is_partial );

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";

if ( 'manual' === $request->channel ) {
	echo esc_html__( 'Manual declaration — not matched to an order. No receipt was emailed to the customer. Identify the order, contact the customer and confirm on a durable medium.', 'asai-withdraw-eu' ) . "\n\n";
} elseif ( '0' === (string) $request->timely ) {
	echo esc_html__( 'Flag: possibly outside the estimated withdrawal window — review manually; do not reject automatically.', 'asai-withdraw-eu' ) . "\n\n";
}

echo esc_html__( 'Reference', 'asai-withdraw-eu' ) . ': ' . esc_html( $request->uuid ) . "\n";
echo esc_html__( 'Withdrawal scope', 'asai-withdraw-eu' ) . ': ' . ( $asai_partial ? esc_html__( 'Partial Withdrawal (customer selected specific items)', 'asai-withdraw-eu' ) : esc_html__( 'Full Contract Withdrawal', 'asai-withdraw-eu' ) ) . "\n";
echo esc_html__( 'Order', 'asai-withdraw-eu' ) . ': ' . esc_html( $order ? '#' . $order->get_order_number() : ( $request->order_reference ?: '—' ) ) . "\n";
echo esc_html__( 'Declared at', 'asai-withdraw-eu' ) . ': ' . esc_html( $request->declared_at_gmt ) . " UTC\n";
echo esc_html__( 'Refund due by', 'asai-withdraw-eu' ) . ': ' . esc_html( $request->refund_due_gmt ) . " UTC\n";
echo esc_html__( 'Name (as entered)', 'asai-withdraw-eu' ) . ': ' . esc_html( $request->customer_name ) . "\n";
echo esc_html__( 'Email (as entered)', 'asai-withdraw-eu' ) . ': ' . esc_html( $request->customer_email ) . "\n";
if ( 'manual' === $request->channel && $request->message ) {
	echo esc_html__( 'Message', 'asai-withdraw-eu' ) . ":\n" . esc_html( $request->message ) . "\n";
}
foreach ( $asai_items as $asai_item ) {
	echo ' - ' . (int) ( $asai_item['qty'] ?? 0 ) . ' / ' . (int) ( $asai_item['of'] ?? 0 ) . ' × ' . esc_html( (string) ( $asai_item['name'] ?? '' ) ) . "\n";
}
echo "\n" . esc_html__( 'Audit chain head', 'asai-withdraw-eu' ) . ': ' . esc_html( $audit_head ) . "\n";

if ( $additional_content ) {
	echo "\n" . esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n";
}
