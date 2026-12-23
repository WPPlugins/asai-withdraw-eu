<?php
/**
 * Customer magic link verification email (HTML).
 *
 * @package ASAI\WithdrawEU
 *
 * @var WC_Order $order
 * @var string   $access_url
 * @var int      $expires_minutes
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email hook. ?>

<p>
	<?php
	/* translators: %s: customer first name */
	printf( esc_html__( 'Hi %s,', 'asai-withdraw-eu' ), esc_html( $order->get_billing_first_name() ) );
	?>
</p>
<p>
	<?php
	/* translators: %s: order number */
	printf( esc_html__( 'A request to withdraw from contract was initiated for order #%s.', 'asai-withdraw-eu' ), esc_html( $order->get_order_number() ) );
	?>
</p>
<p><?php esc_html_e( 'To confirm your identity and select the items you wish to withdraw, please click the secure access button below:', 'asai-withdraw-eu' ); ?></p>

<p style="margin:25px 0;">
	<a href="<?php echo esc_url( $access_url ); ?>" style="background-color:#111827;color:#ffffff;padding:12px 24px;text-decoration:none;border-radius:4px;font-weight:600;display:inline-block;">
		<?php esc_html_e( 'Continue to Withdrawal Form', 'asai-withdraw-eu' ); ?>
	</a>
</p>

<p style="color:#6b7280;font-size:13px;">
	<?php
	/* translators: %d: minutes */
	printf( esc_html__( 'This single-use link expires in %d minutes. If you did not initiate this request, you can safely ignore this email; no withdrawal will be processed without your confirmation.', 'asai-withdraw-eu' ), (int) $expires_minutes );
	?>
</p>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce email hook.
