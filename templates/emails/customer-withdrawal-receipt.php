<?php
/**
 * Customer withdrawal receipt (HTML).
 *
 * Formal durable-medium legal acknowledgement of statutory contract withdrawal.
 * Override by copying to yourtheme/woocommerce/emails/customer-withdrawal-receipt.php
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
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$asai_items    = json_decode( (string) $request->items_json, true ) ?: array();
$asai_declared = new DateTimeImmutable( $request->declared_at_gmt, new DateTimeZone( 'UTC' ) );
$asai_reasons  = \ASAI\WithdrawEU\Exclusions::reasons();
$asai_partial  = ! empty( $request->is_partial );
$asai_refund   = new DateTimeImmutable( (string) $request->refund_due_gmt, new DateTimeZone( 'UTC' ) );

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email hook. ?>

<p style="margin: 0 0 16px; font-size: 15px; line-height: 1.5;">
	<?php
	$asai_customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
	if ( '' !== $asai_customer_name ) {
		/* translators: %s: customer full or first name */
		printf( esc_html__( 'Dear %s,', 'asai-withdraw-eu' ), esc_html( $asai_customer_name ) );
	} else {
		esc_html_e( 'Dear Customer,', 'asai-withdraw-eu' );
	}
	?>
</p>

<p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6;">
	<?php if ( $asai_partial ) : ?>
		<?php
		printf(
			/* translators: 1: order number, 2: store name */
			esc_html__( 'We hereby confirm receipt of your declaration of partial withdrawal from the contract for order #%1$s concluded with %2$s. This confirmation on a durable medium constitutes legal proof that your declaration was submitted and recorded within the statutory period in accordance with Directive 2011/83/EU.', 'asai-withdraw-eu' ),
			esc_html( $order->get_order_number() ),
			esc_html( $store_name )
		);
		?>
	<?php else : ?>
		<?php
		printf(
			/* translators: 1: order number, 2: store name */
			esc_html__( 'We hereby confirm receipt of your declaration of withdrawal from the contract for order #%1$s in full concluded with %2$s. This confirmation on a durable medium constitutes legal proof that your declaration was submitted and recorded within the statutory period in accordance with Directive 2011/83/EU.', 'asai-withdraw-eu' ),
			esc_html( $order->get_order_number() ),
			esc_html( $store_name )
		);
		?>
	<?php endif; ?>
</p>

<?php if ( $asai_partial ) : ?>
	<div style="background-color: #f0f7ff; border: 1px solid #bfdbfe; border-left: 4px solid #2563eb; border-radius: 4px; padding: 14px 18px; margin: 20px 0; color: #1e3a8a;">
		<strong style="display: block; font-size: 14px; margin-bottom: 6px; color: #1d4ed8; text-transform: uppercase; letter-spacing: 0.5px;">
			<?php esc_html_e( 'Notice of Partial Withdrawal', 'asai-withdraw-eu' ); ?>
		</strong>
		<p style="margin: 0; font-size: 13px; line-height: 1.5; color: #1e40af;">
			<?php
			printf(
				/* translators: %s: order number */
				esc_html__( 'You have exercised your right of withdrawal exclusively for the specific line items and quantities itemized below. Any other items in order #%s remain active, binding contracts and are unaffected by this declaration.', 'asai-withdraw-eu' ),
				esc_html( $order->get_order_number() )
			);
			?>
		</p>
	</div>
<?php endif; ?>

<h2 style="font-size: 16px; font-weight: 700; margin: 24px 0 12px; color: #111827; border-bottom: 1px solid #e5e7eb; padding-bottom: 6px;">
	<?php esc_html_e( 'Withdrawal Acknowledgement Details', 'asai-withdraw-eu' ); ?>
</h2>

<table class="td" cellspacing="0" cellpadding="8" border="1" style="width: 100%; margin-bottom: 24px; border-collapse: collapse; border-color: #e5e7eb;">
	<tbody>
		<tr>
			<th class="td" scope="row" style="text-align: left; background-color: #f9fafb; width: 38%; font-weight: 600;">
				<?php esc_html_e( 'Confirmation Reference', 'asai-withdraw-eu' ); ?>
			</th>
			<td class="td" style="text-align: left;">
				<code style="font-family: monospace; font-size: 13px; background: #f3f4f6; padding: 2px 6px; border-radius: 3px;"><?php echo esc_html( $request->uuid ); ?></code>
			</td>
		</tr>
		<tr>
			<th class="td" scope="row" style="text-align: left; background-color: #f9fafb; font-weight: 600;">
				<?php esc_html_e( 'Order Reference', 'asai-withdraw-eu' ); ?>
			</th>
			<td class="td" style="text-align: left;">
				<strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>
				<?php if ( $order->get_date_created() ) : ?>
					<span style="color: #6b7280; font-size: 12px; margin-left: 6px;">(<?php
						/* translators: %s: formatted order date */
						printf( esc_html__( 'Placed on %s', 'asai-withdraw-eu' ), esc_html( wc_format_datetime( $order->get_date_created() ) ) );
					?>)</span>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th class="td" scope="row" style="text-align: left; background-color: #f9fafb; font-weight: 600;">
				<?php esc_html_e( 'Withdrawal Scope', 'asai-withdraw-eu' ); ?>
			</th>
			<td class="td" style="text-align: left;">
				<?php if ( $asai_partial ) : ?>
					<span style="display: inline-block; padding: 2px 8px; font-size: 12px; font-weight: 600; border-radius: 12px; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
						<?php esc_html_e( 'Partial Contract Withdrawal', 'asai-withdraw-eu' ); ?>
					</span>
				<?php else : ?>
					<span style="display: inline-block; padding: 2px 8px; font-size: 12px; font-weight: 600; border-radius: 12px; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
						<?php esc_html_e( 'Full Order Contract Withdrawal', 'asai-withdraw-eu' ); ?>
					</span>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th class="td" scope="row" style="text-align: left; background-color: #f9fafb; font-weight: 600;">
				<?php esc_html_e( 'Date & Time Received', 'asai-withdraw-eu' ); ?>
			</th>
			<td class="td" style="text-align: left;">
				<strong><?php echo esc_html( wp_date( 'j F Y, H:i:s T', $asai_declared->getTimestamp() ) ); ?></strong><br />
				<span style="color: #6b7280; font-size: 12px;"><?php echo esc_html( $asai_declared->format( 'Y-m-d H:i:s' ) ); ?> UTC</span>
			</td>
		</tr>
		<tr>
			<th class="td" scope="row" style="text-align: left; background-color: #f9fafb; font-weight: 600;">
				<?php esc_html_e( 'Customer Billing Name', 'asai-withdraw-eu' ); ?>
			</th>
			<td class="td" style="text-align: left;">
				<?php echo esc_html( $request->customer_name ?: trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ); ?>
			</td>
		</tr>
		<tr>
			<th class="td" scope="row" style="text-align: left; background-color: #f9fafb; font-weight: 600;">
				<?php esc_html_e( 'Durable Medium Recipient', 'asai-withdraw-eu' ); ?>
			</th>
			<td class="td" style="text-align: left;">
				<?php echo esc_html( $order->get_billing_email() ); ?>
			</td>
		</tr>
	</tbody>
</table>

<h2 style="font-size: 16px; font-weight: 700; margin: 24px 0 12px; color: #111827; border-bottom: 1px solid #e5e7eb; padding-bottom: 6px;">
	<?php esc_html_e( 'Items Withdrawn From Contract', 'asai-withdraw-eu' ); ?>
</h2>

<table class="td" cellspacing="0" cellpadding="8" border="1" style="width: 100%; margin-bottom: 24px; border-collapse: collapse; border-color: #e5e7eb;">
	<thead>
		<tr style="background-color: #f9fafb;">
			<th class="td" scope="col" style="text-align: left; font-weight: 600;"><?php esc_html_e( 'Item Description', 'asai-withdraw-eu' ); ?></th>
			<th class="td" scope="col" style="text-align: right; width: 140px; font-weight: 600;"><?php esc_html_e( 'Quantity Withdrawn', 'asai-withdraw-eu' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $asai_items as $asai_item ) : ?>
			<tr>
				<td class="td" style="text-align: left; vertical-align: top;">
					<strong style="color: #111827;"><?php echo esc_html( (string) ( $asai_item['name'] ?? '' ) ); ?></strong>
					<?php if ( ! empty( $asai_item['sku'] ) ) : ?>
						<br /><span style="color: #6b7280; font-size: 12px;"><?php
							/* translators: %s: product SKU */
							printf( esc_html__( 'SKU: %s', 'asai-withdraw-eu' ), esc_html( (string) $asai_item['sku'] ) );
						?></span>
					<?php endif; ?>
					<?php if ( ! empty( $asai_item['line_total'] ) ) : ?>
						<br /><span style="color: #4b5563; font-size: 12px;"><?php
							/* translators: %s: formatted line total */
							printf( esc_html__( 'Reference Line Total: %s', 'asai-withdraw-eu' ), esc_html( wp_strip_all_tags( (string) $asai_item['line_total'] ) ) );
						?></span>
					<?php endif; ?>
					<?php if ( ! empty( $asai_item['conditional'] ) && isset( $asai_reasons[ $asai_item['conditional'] ] ) ) : ?>
						<br /><small style="color: #92400e;"><em><?php echo esc_html( $asai_reasons[ $asai_item['conditional'] ]['notice'] ); ?></em></small>
					<?php endif; ?>
				</td>
				<td class="td" style="text-align: right; vertical-align: top; font-weight: 600;">
					<?php
					$asai_qty = (int) ( $asai_item['qty'] ?? 0 );
					$asai_of  = (int) ( $asai_item['of'] ?? 0 );
					if ( $asai_of > 0 && $asai_of !== $asai_qty ) {
						/* translators: 1: qty withdrawn, 2: qty ordered */
						printf( esc_html__( '%1$d of %2$d', 'asai-withdraw-eu' ), absint( $asai_qty ), absint( $asai_of ) );
					} else {
						echo esc_html( (string) $asai_qty );
					}
					?>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

<h2 style="font-size: 16px; font-weight: 700; margin: 24px 0 12px; color: #111827; border-bottom: 1px solid #e5e7eb; padding-bottom: 6px;">
	<?php esc_html_e( 'What Happens Next', 'asai-withdraw-eu' ); ?>
</h2>

<div style="margin-bottom: 20px; font-size: 14px; line-height: 1.6; color: #374151;">
	<h3 style="font-size: 14px; font-weight: 700; margin: 12px 0 6px; color: #111827;">
		<?php esc_html_e( '1. Return of Goods', 'asai-withdraw-eu' ); ?>
	</h3>
	<p style="margin: 0 0 10px;">
		<?php echo esc_html( $return_instructions ); ?>
	</p>

	<?php if ( ! empty( $return_address ) ) : ?>
		<div style="background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 4px; padding: 12px 16px; margin: 10px 0 16px; font-size: 13px;">
			<strong style="display: block; margin-bottom: 4px; color: #374151;"><?php esc_html_e( 'Return Shipping Address:', 'asai-withdraw-eu' ); ?></strong>
			<span style="color: #4b5563; font-family: monospace; white-space: pre-line; line-height: 1.4;"><?php echo esc_html( $return_address ); ?></span>
		</div>
	<?php endif; ?>

	<?php do_action( 'asai_wd_email_after_return_instructions', $request, $order, false ); ?>

	<h3 style="font-size: 14px; font-weight: 700; margin: 16px 0 6px; color: #111827;">
		<?php esc_html_e( '2. Reimbursement & Timeline', 'asai-withdraw-eu' ); ?>
	</h3>
	<p style="margin: 0 0 8px;">
		<?php
		printf(
			/* translators: %s: refund due date */
			esc_html__( 'We will reimburse all payments received from you for the withdrawn items, including standard delivery costs, without undue delay and at the latest by %s.', 'asai-withdraw-eu' ),
			'<strong>' . esc_html( wp_date( 'j F Y', $asai_refund->getTimestamp() ) ) . '</strong>'
		);
		?>
	</p>
	<p style="margin: 0 0 8px; font-size: 13px; color: #4b5563;">
		<?php esc_html_e( 'In accordance with Art. 13(1) of Directive 2011/83/EU, reimbursement will be carried out using the same means of payment as you used for the initial transaction, unless expressly agreed otherwise. You will not incur any reimbursement fees or bank deductions.', 'asai-withdraw-eu' ); ?>
	</p>
	<p style="margin: 0 0 8px; font-size: 13px; color: #4b5563;">
		<em><?php esc_html_e( 'Please note that we may withhold reimbursement until we have received the goods back, or until you have supplied conclusive evidence of having sent them back, whichever is earlier.', 'asai-withdraw-eu' ); ?></em>
	</p>
</div>

<?php if ( ! empty( $closing_text ) ) : ?>
	<p style="margin: 20px 0 16px; font-size: 14px; line-height: 1.6; color: #374151;">
		<?php echo esc_html( $closing_text ); ?>
	</p>
<?php endif; ?>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}
?>

<p style="margin: 24px 0 0; font-size: 14px; line-height: 1.5; color: #374151;">
	<?php esc_html_e( 'Sincerely,', 'asai-withdraw-eu' ); ?><br />
	<strong style="color: #111827;"><?php
		/* translators: %s: store name */
		printf( esc_html__( 'The %s Team', 'asai-withdraw-eu' ), esc_html( $store_name ) );
	?></strong>
</p>

<div style="margin-top: 32px; padding-top: 14px; border-top: 1px solid #e5e7eb; font-size: 11px; line-height: 1.4; color: #9ca3af;">
	<p style="margin: 0 0 4px;">
		<?php esc_html_e( 'Statutory Durable Medium Notice: This electronic acknowledgement provides immutable confirmation of withdrawal pursuant to Article 11(2) of Directive 2011/83/EU as amended by Directive (EU) 2023/2673.', 'asai-withdraw-eu' ); ?>
	</p>
	<?php if ( ! empty( $audit_anchor ) ) : ?>
		<p style="margin: 0; font-family: monospace;">
			<?php esc_html_e( 'Cryptographic Audit Anchor:', 'asai-withdraw-eu' ); ?> <?php echo esc_html( $audit_anchor ); ?>
		</p>
	<?php endif; ?>
</div>

<?php
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email hook.
