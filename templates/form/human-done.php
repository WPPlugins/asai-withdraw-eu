<?php
/**
 * Human assistance confirmation screen.
 *
 * @package ASAI\WithdrawEU
 */

defined( 'ABSPATH' ) || exit;
$asai_logo_file = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
$asai_logo_ver  = file_exists( $asai_logo_file ) ? (string) filemtime( $asai_logo_file ) : ASAI_WD_VERSION;
$asai_logo_url  = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $asai_logo_ver;
?>
<div class="asai-wd-step asai-wd-done" role="status">
	<div class="asai-wd-stepper">
		<img src="<?php echo esc_url( $asai_logo_url ); ?>" alt="ASAI WithdrawEU Logo" class="asai-wd-header-logo" width="44" height="44" />
		<span class="asai-wd-step-badge"><?php esc_html_e( 'Request Received', 'asai-withdraw-eu' ); ?></span>
	</div>
	<div class="asai-wd-done-icon" aria-hidden="true">
		<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
			<polyline points="20 6 9 17 4 12"></polyline>
		</svg>
	</div>
	<h2><?php esc_html_e( 'Your request has been received', 'asai-withdraw-eu' ); ?></h2>
	<div class="asai-wd-notice" style="background:#f0fdf4;border-color:#bbf7d0;color:#166534;margin-top:1.5rem;text-align:left;">
		<p style="font-weight:600;">
			<?php esc_html_e( 'A member of our team will contact you shortly.', 'asai-withdraw-eu' ); ?>
		</p>
	</div>
	<p class="asai-wd-desc"><?php esc_html_e( 'We have recorded your request for human intervention. If you provided an order number and intend to withdraw from your contract, the statutory timestamp of your inquiry has been logged for your protection.', 'asai-withdraw-eu' ); ?></p>
	<p style="margin-top:1.5rem;">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Return to Shop', 'asai-withdraw-eu' ); ?></a>
	</p>

	<div class="asai-wd-trust-row" style="margin-top:2rem;">
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> HPOS-Native</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> 256-Bit Audit Chain</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Directive 2023/2673</span>
	</div>
</div>
