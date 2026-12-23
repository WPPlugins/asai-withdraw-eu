<?php
/**
 * Merchant withdrawal notification (HTML).
 *
 * @package ASAI\WithdrawEU
 *
 * @var WC_Order|false $order
 * @var object         $request
 * @var string         $audit_head
 * @var string         $email_heading
 * @var string         $additional_content
 * @var WC_Email       $email
 */

defined( 'ABSPATH' ) || exit;

$asai_items    = json_decode( (string) $request->items_json, true ) ?: array();
$asai_declared = new DateTimeImmutable( $request->declared_at_gmt, new DateTimeZone( 'UTC' ) );
$asai_manual   = 'manual' === $request->channel;
$asai_partial  = ! empty( $request->is_partial );

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email hook. ?>

<?php if ( $asai_manual ) : ?>
	<p><strong><?php esc_html_e( 'Manual declaration — the customer could not be matched to an order automatically. No receipt was emailed to them. Please identify the order, contact the customer and send a confirmation on a durable medium.', 'asai-withdraw-eu' ); ?></strong></p>
<?php elseif ( '0' === (string) $request->timely ) : ?>
	<p><strong><?php esc_html_e( 'Flag: this declaration appears to fall outside the estimated withdrawal window. The estimate may be wrong (delivery date unknown) — review manually; do not reject automatically.', 'asai-withdraw-eu' ); ?></strong></p>
<?php endif; ?>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:24px;">
	<tbody>
		<tr><th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Reference', 'asai-withdraw-eu' ); ?></th><td class="td"><code><?php echo esc_html( $request->uuid ); ?></code></td></tr>
		<tr>
			<th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Withdrawal scope', 'asai-withdraw-eu' ); ?></th>
			<td class="td">
				<?php if ( $asai_partial ) : ?>
					<strong style="color:#1d4ed8;"><?php esc_html_e( 'Partial Withdrawal (customer selected specific items)', 'asai-withdraw-eu' ); ?></strong>
				<?php else : ?>
					<strong style="color:#15803d;"><?php esc_html_e( 'Full Contract Withdrawal', 'asai-withdraw-eu' ); ?></strong>
				<?php endif; ?>
			</td>
		</tr>
		<tr><th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Order', 'asai-withdraw-eu' ); ?></th><td class="td">
			<?php if ( $order ) : ?>
				<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $request->order_reference ? $request->order_reference : '—' ); ?>
			<?php endif; ?>
		</td></tr>
		<tr><th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Declared at', 'asai-withdraw-eu' ); ?></th><td class="td"><?php echo esc_html( wp_date( 'Y-m-d H:i:s T', $asai_declared->getTimestamp() ) ); ?> (<?php echo esc_html( $asai_declared->format( 'Y-m-d H:i:s' ) ); ?> UTC)</td></tr>
		<?php if ( $request->period_end_gmt ) : ?>
			<tr><th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Estimated period end', 'asai-withdraw-eu' ); ?></th><td class="td"><?php echo esc_html( $request->period_end_gmt ); ?> UTC</td></tr>
		<?php endif; ?>
		<tr><th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Refund due by', 'asai-withdraw-eu' ); ?></th><td class="td"><?php echo esc_html( $request->refund_due_gmt ); ?> UTC</td></tr>
		<tr><th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Name (as entered)', 'asai-withdraw-eu' ); ?></th><td class="td"><?php echo esc_html( $request->customer_name ); ?></td></tr>
		<tr><th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Email (as entered)', 'asai-withdraw-eu' ); ?></th><td class="td"><?php echo esc_html( $request->customer_email ); ?></td></tr>
		<?php if ( $asai_manual && $request->message ) : ?>
			<tr><th class="td" scope="row" style="text-align:left;"><?php esc_html_e( 'Message', 'asai-withdraw-eu' ); ?></th><td class="td"><?php echo nl2br( esc_html( $request->message ) ); ?></td></tr>
		<?php endif; ?>
	</tbody>
</table>

<?php if ( $asai_items ) : ?>
	<h2><?php esc_html_e( 'Items withdrawn', 'asai-withdraw-eu' ); ?></h2>
	<ul>
		<?php foreach ( $asai_items as $asai_item ) : ?>
			<li><?php echo esc_html( sprintf( '%d / %d × %s', (int) ( $asai_item['qty'] ?? 0 ), (int) ( $asai_item['of'] ?? 0 ), (string) ( $asai_item['name'] ?? '' ) ) ); ?></li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>

<p style="font-size:11px;color:#777;">
	<?php esc_html_e( 'Audit chain head after this event (keep this email as an external anchor):', 'asai-withdraw-eu' ); ?><br />
	<code><?php echo esc_html( $audit_head ); ?></code>
</p>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email hook.
