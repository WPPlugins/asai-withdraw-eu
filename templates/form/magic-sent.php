<?php
/**
 * Magic link confirmation screen.
 *
 * @package ASAI\WithdrawEU
 *
 * @var string $manual_url
 * @var string $support_url
 */

defined( 'ABSPATH' ) || exit;
$asai_logo_file = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
$asai_logo_ver  = file_exists( $asai_logo_file ) ? (string) filemtime( $asai_logo_file ) : ASAI_WD_VERSION;
$asai_logo_url  = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $asai_logo_ver;
?>
<div class="asai-wd-step asai-wd-magic-sent" role="status">
	<div class="asai-wd-stepper">
		<img src="<?php echo esc_url( $asai_logo_url ); ?>" alt="ASAI WithdrawEU Logo" class="asai-wd-header-logo" width="44" height="44" />
		<span class="asai-wd-step-badge"><?php esc_html_e( 'Verification Link Sent', 'asai-withdraw-eu' ); ?></span>
	</div>
	<div class="asai-wd-done-icon" aria-hidden="true" style="background:#eff6ff;color:#2563eb;">
		<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
			<rect width="20" height="16" x="2" y="4" rx="2"></rect>
			<path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
		</svg>
	</div>
	<h2><?php esc_html_e( 'Check your email inbox', 'asai-withdraw-eu' ); ?></h2>
	<div class="asai-wd-notice" style="background:#f0fdf4;border-color:#bbf7d0;color:#166534;margin-top:1.5rem;text-align:left;">
		<p style="font-weight:600;font-size:1.05em;">
			<?php esc_html_e( 'Secure access link sent.', 'asai-withdraw-eu' ); ?>
		</p>
		<p>
			<?php esc_html_e( 'If the details match an order eligible for withdrawal, we have dispatched a single-use verification link to the billing email address associated with that order.', 'asai-withdraw-eu' ); ?>
		</p>
	</div>
	<p class="asai-wd-desc">
		<?php esc_html_e( 'For your security and privacy, withdrawals can only be confirmed by clicking the link sent to your verified order email. The link remains valid for 30 minutes.', 'asai-withdraw-eu' ); ?>
	</p>

	<div class="asai-wd-notice" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;margin:1rem 0;text-align:left;font-size:0.875rem;">
		<strong><?php esc_html_e( 'Statutory Deadline Protection (Article 11a(3) CRD):', 'asai-withdraw-eu' ); ?></strong>
		<p style="margin:4px 0 0;">
			<?php esc_html_e( 'Your initial withdrawal attempt timestamp has already been recorded so email delivery delays cannot cause you to miss a midnight deadline. If the verification email does not arrive promptly or is filtered to spam, you can submit an immediate timestamped declaration below without waiting for email delivery.', 'asai-withdraw-eu' ); ?>
		</p>
	</div>

	<?php if ( ! empty( $manual_url ) ) : ?>
		<p style="margin-top:16px;">
			<a href="<?php echo esc_url( $manual_url ); ?>" class="button button-primary">
				<?php esc_html_e( 'Submit Instant Manual Declaration Now (No Email Wait)', 'asai-withdraw-eu' ); ?>
			</a>
		</p>
	<?php endif; ?>

	<div class="asai-wd-trust-row" style="margin-top:2rem;">
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> HPOS-Native</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> 256-Bit Audit Chain</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Directive 2023/2673</span>
	</div>
</div>
