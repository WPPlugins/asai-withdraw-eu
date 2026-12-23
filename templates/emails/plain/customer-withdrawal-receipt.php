<?php
/**
 * Customer withdrawal receipt (plain text).
 *
 * Formal durable-medium legal acknowledgement of statutory contract withdrawal.
 * Override by copying to yourtheme/woocommerce/emails/plain/customer-withdrawal-receipt.php
 *
 * @package ASAI\WithdrawEU
 *
 * @var WC_Order $order
 * @var object   $request
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $return_instructions
 * @var string   $return_address
 * @var string   $closing_text
 * @var string   $audit_anchor
 * @var string   $support_email
 * @var string   $store_name
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$asai_items    = json_decode( (string) $request->items_json, true ) ?: array();
$asai_declared = new DateTimeImmutable( $request->declared_at_gmt, new DateTimeZone( 'UTC' ) );
$asai_reasons  = \ASAI\WithdrawEU\Exclusions::reasons();
$asai_refund   = new DateTimeImmutable( (string) $request->refund_due_gmt, new DateTimeZone( 'UTC' ) );
$asai_partial  = ! empty( $request->is_partial );
$asai_cust_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

echo "=================================================================\n";
echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n";
echo "=================================================================\n\n";

if ( '' !== $asai_cust_name ) {
	/* translators: %s: customer full or first name */
	echo esc_html( sprintf( __( 'Dear %s,', 'asai-withdraw-eu' ), $asai_cust_name ) ) . "\n\n";
} else {
	echo esc_html__( 'Dear Customer,', 'asai-withdraw-eu' ) . "\n\n";
}

if ( $asai_partial ) {
	/* translators: 1: order number, 2: store name */
	echo esc_html( sprintf( __( 'We hereby confirm receipt of your declaration of partial withdrawal from the contract for order #%1$s concluded with %2$s. This confirmation on a durable medium constitutes legal proof that your declaration was submitted and recorded within the statutory period in accordance with Directive 2011/83/EU.', 'asai-withdraw-eu' ), $order->get_order_number(), $store_name ) ) . "\n\n";

	echo "-----------------------------------------------------------------\n";
	echo "*** " . esc_html__( 'NOTICE OF PARTIAL WITHDRAWAL', 'asai-withdraw-eu' ) . " ***\n";
	/* translators: %s: order number */
	echo esc_html( sprintf( __( 'You have exercised your right of withdrawal exclusively for the specific line items and quantities itemized below. Any other items in order #%s remain active, binding contracts and are unaffected by this declaration.', 'asai-withdraw-eu' ), $order->get_order_number() ) ) . "\n";
	echo "-----------------------------------------------------------------\n\n";
} else {
	/* translators: 1: order number, 2: store name */
	echo esc_html( sprintf( __( 'We hereby confirm receipt of your declaration of withdrawal from the contract for order #%1$s in full concluded with %2$s. This confirmation on a durable medium constitutes legal proof that your declaration was submitted and recorded within the statutory period in accordance with Directive 2011/83/EU.', 'asai-withdraw-eu' ), $order->get_order_number(), $store_name ) ) . "\n\n";
}

echo "=== " . esc_html__( 'WITHDRAWAL ACKNOWLEDGEMENT DETAILS', 'asai-withdraw-eu' ) . " ===\n";
echo esc_html__( 'Confirmation Reference', 'asai-withdraw-eu' ) . ': ' . esc_html( $request->uuid ) . "\n";
echo esc_html__( 'Order Reference', 'asai-withdraw-eu' ) . ': #' . esc_html( $order->get_order_number() ) . "\n";
echo esc_html__( 'Withdrawal Scope', 'asai-withdraw-eu' ) . ': ' . ( $asai_partial ? esc_html__( 'Partial Contract Withdrawal', 'asai-withdraw-eu' ) : esc_html__( 'Full Order Contract Withdrawal', 'asai-withdraw-eu' ) ) . "\n";
echo esc_html__( 'Date & Time Received', 'asai-withdraw-eu' ) . ': ' . esc_html( wp_date( 'j F Y, H:i:s T', $asai_declared->getTimestamp() ) ) . ' (' . esc_html( $asai_declared->format( 'Y-m-d H:i:s' ) ) . " UTC)\n";
echo esc_html__( 'Customer Billing Name', 'asai-withdraw-eu' ) . ': ' . esc_html( $request->customer_name ?: $asai_cust_name ) . "\n";
echo esc_html__( 'Durable Medium Recipient', 'asai-withdraw-eu' ) . ': ' . esc_html( $order->get_billing_email() ) . "\n\n";

echo "=== " . esc_html__( 'ITEMS WITHDRAWN FROM CONTRACT', 'asai-withdraw-eu' ) . " ===\n";
foreach ( $asai_items as $asai_item ) {
	$asai_qty      = (int) ( $asai_item['qty'] ?? 0 );
	$asai_of       = (int) ( $asai_item['of'] ?? 0 );
	$asai_qty_line = ( $asai_of > 0 && $asai_of !== $asai_qty ) ? sprintf( '%d of %d', $asai_qty, $asai_of ) : (string) $asai_qty;

	echo ' - ' . esc_html( (string) ( $asai_item['name'] ?? '' ) ) . ' (Qty: ' . esc_html( $asai_qty_line ) . ')';
	if ( ! empty( $asai_item['sku'] ) ) {
		echo ' [SKU: ' . esc_html( (string) $asai_item['sku'] ) . ']';
	}
	if ( ! empty( $asai_item['line_total'] ) ) {
		echo ' [' . esc_html( wp_strip_all_tags( (string) $asai_item['line_total'] ) ) . ']';
	}
	echo "\n";
	if ( ! empty( $asai_item['conditional'] ) && isset( $asai_reasons[ $asai_item['conditional'] ] ) ) {
		echo '   Note: ' . esc_html( $asai_reasons[ $asai_item['conditional'] ]['notice'] ) . "\n";
	}
}
echo "\n";

echo "=== " . esc_html__( 'WHAT HAPPENS NEXT', 'asai-withdraw-eu' ) . " ===\n";
echo "1. " . esc_html__( 'Return of Goods', 'asai-withdraw-eu' ) . ":\n";
echo esc_html( $return_instructions ) . "\n\n";

if ( ! empty( $return_address ) ) {
	echo esc_html__( 'Return Shipping Address:', 'asai-withdraw-eu' ) . "\n";
	echo esc_html( $return_address ) . "\n\n";
}

do_action( 'asai_wd_email_after_return_instructions', $request, $order, true );

echo "2. " . esc_html__( 'Reimbursement & Timeline', 'asai-withdraw-eu' ) . ":\n";
/* translators: %s: refund due date */
echo esc_html( sprintf( __( 'We will reimburse all payments received from you for the withdrawn items, including standard delivery costs, without undue delay and at the latest by %s.', 'asai-withdraw-eu' ), wp_date( 'j F Y', $asai_refund->getTimestamp() ) ) ) . "\n";
echo esc_html__( 'In accordance with Art. 13(1) of Directive 2011/83/EU, reimbursement will be carried out using the same means of payment as you used for the initial transaction, unless expressly agreed otherwise. You will not incur any reimbursement fees or bank deductions.', 'asai-withdraw-eu' ) . "\n";
echo esc_html__( 'Please note that we may withhold reimbursement until we have received the goods back, or until you have supplied conclusive evidence of having sent them back, whichever is earlier.', 'asai-withdraw-eu' ) . "\n\n";

if ( ! empty( $closing_text ) ) {
	echo esc_html( $closing_text ) . "\n\n";
}

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo esc_html__( 'Sincerely,', 'asai-withdraw-eu' ) . "\n";
/* translators: %s: store name */
echo esc_html( sprintf( __( 'The %s Team', 'asai-withdraw-eu' ), $store_name ) ) . "\n\n";

echo "-----------------------------------------------------------------\n";
echo esc_html__( 'Statutory Durable Medium Notice: This electronic acknowledgement provides immutable confirmation of withdrawal pursuant to Article 11(2) of Directive 2011/83/EU as amended by Directive (EU) 2023/2673.', 'asai-withdraw-eu' ) . "\n";
if ( ! empty( $audit_anchor ) ) {
	echo esc_html__( 'Cryptographic Audit Anchor:', 'asai-withdraw-eu' ) . ' ' . esc_html( $audit_anchor ) . "\n";
}
echo "-----------------------------------------------------------------\n\n";

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email footer filter.
