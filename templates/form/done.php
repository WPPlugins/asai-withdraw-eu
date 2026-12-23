<?php
/**
 * Withdrawal confirmed.
 *
 * @package ASAI\WithdrawEU
 *
 * @var string            $uuid
 * @var DateTimeImmutable $declared
 * @var array             $items
 * @var string            $order_number
 * @var string            $masked_email
 */

defined( 'ABSPATH' ) || exit;
$asai_logo_file = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
$asai_logo_ver  = file_exists( $asai_logo_file ) ? (string) filemtime( $asai_logo_file ) : ASAI_WD_VERSION;
$asai_logo_url  = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $asai_logo_ver;
$asai_is_partial = ! empty( $is_partial );
?>
<div class="asai-wd-step asai-wd-done" role="status">
	<div class="asai-wd-stepper">
		<img src="<?php echo esc_url( $asai_logo_url ); ?>" alt="ASAI WithdrawEU Logo" class="asai-wd-header-logo" width="44" height="44" />
		<?php if ( $asai_is_partial ) : ?>
			<span class="asai-wd-step-badge" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;"><?php esc_html_e( 'Partial Contract Withdrawal', 'asai-withdraw-eu' ); ?></span>
		<?php else : ?>
			<span class="asai-wd-step-badge" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;"><?php esc_html_e( 'Full Contract Withdrawal', 'asai-withdraw-eu' ); ?></span>
		<?php endif; ?>
	</div>

	<div class="asai-wd-done-icon" aria-hidden="true">
		<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
			<polyline points="20 6 9 17 4 12"></polyline>
		</svg>
	</div>

	<h2>
		<?php
		if ( $asai_is_partial ) {
			esc_html_e( 'Your partial withdrawal has been received', 'asai-withdraw-eu' );
		} else {
			esc_html_e( 'Your withdrawal has been received', 'asai-withdraw-eu' );
		}
		?>
	</h2>

	<p class="asai-wd-desc">
		<?php
		if ( $asai_is_partial ) {
			printf(
				/* translators: 1: order number, 2: local date/time */
				esc_html__( 'We received your partial withdrawal declaration for order #%1$s on %2$s.', 'asai-withdraw-eu' ),
				esc_html( $order_number ),
				esc_html( wp_date( 'j F Y, H:i:s T', $declared->getTimestamp() ) )
			);
		} else {
			printf(
				/* translators: 1: order number, 2: local date/time */
				esc_html__( 'We received your full contract withdrawal for order #%1$s on %2$s.', 'asai-withdraw-eu' ),
				esc_html( $order_number ),
				esc_html( wp_date( 'j F Y, H:i:s T', $declared->getTimestamp() ) )
			);
		}
		?>
	</p>

	<?php if ( $asai_is_partial ) : ?>
		<div class="asai-wd-notice asai-wd-notice--partial" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;padding:12px 16px;border-radius:6px;margin:1.25rem 0;text-align:left;">
			<strong><?php esc_html_e( 'Notice of Partial Withdrawal:', 'asai-withdraw-eu' ); ?></strong>
			<p style="margin:4px 0 0;font-size:0.95em;">
				<?php
				printf(
					/* translators: %s: order number */
					esc_html__( 'You have withdrawn from the purchase contract only for the item(s) listed below. Any other items in order #%s remain active, binding contracts and are unaffected by this declaration.', 'asai-withdraw-eu' ),
					esc_html( $order_number )
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<p>
		<?php esc_html_e( 'Reference:', 'asai-withdraw-eu' ); ?> <code><?php echo esc_html( $uuid ); ?></code>
	</p>

	<h3 style="margin-top:1.5rem;font-size:1.1em;"><?php esc_html_e( 'Withdrawn Items:', 'asai-withdraw-eu' ); ?></h3>
	<ul class="asai-wd-done-items">
		<?php foreach ( $items as $asai_item ) : ?>
			<li>
				<?php
				$asai_of = isset( $asai_item['of'] ) ? (int) $asai_item['of'] : 0;
				if ( $asai_of > 0 && $asai_of !== (int) $asai_item['qty'] ) {
					echo esc_html( sprintf( '%d of %d × %s', (int) $asai_item['qty'], $asai_of, (string) $asai_item['name'] ) );
				} else {
					echo esc_html( sprintf( '%d × %s', (int) $asai_item['qty'], (string) $asai_item['name'] ) );
				}
				?>
			</li>
		<?php endforeach; ?>
	</ul>

	<div class="asai-wd-notice" style="background:#f0fdf4;border-color:#bbf7d0;color:#166534;margin-top:1.5rem;text-align:left;">
		<p>
			<?php
			/* translators: %s: masked email address */
			printf( esc_html__( 'A durable confirmation receipt has been sent to %s. Please keep it as proof of your withdrawal. If it does not arrive within a few minutes, check your spam folder.', 'asai-withdraw-eu' ), '<strong>' . esc_html( $masked_email ) . '</strong>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- components escaped.
			?>
		</p>
	</div>

	<?php
	/**
	 * Fires on the post-confirmation receipt view after the statutory declaration is saved.
	 *
	 * @param int    $request_id Stored withdrawal declaration ID.
	 * @param string $uuid       Confirmation UUID.
	 */
	do_action( 'asai_wd_after_confirmation_receipt', isset( $request_id ) ? (int) $request_id : 0, (string) $uuid );
	?>

	<p style="margin-top:1.5rem;">
		<button type="button" class="button" data-asai-wd-print hidden>
			<svg class="asai-wd-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-right:6px;"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg><?php esc_html_e( 'Print or Save Receipt as PDF', 'asai-withdraw-eu' ); ?>
		</button>
	</p>

	<div class="asai-wd-trust-row" style="margin-top:2rem;">
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> HPOS-Native</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> 256-Bit Audit Chain</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Directive 2023/2673</span>
	</div>
</div>
