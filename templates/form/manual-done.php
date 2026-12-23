<?php
/**
 * Manual declaration recorded.
 *
 * @package ASAI\WithdrawEU
 *
 * @var string            $uuid
 * @var DateTimeImmutable $declared
 */

defined( 'ABSPATH' ) || exit;
$asai_logo_file = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
$asai_logo_ver  = file_exists( $asai_logo_file ) ? (string) filemtime( $asai_logo_file ) : ASAI_WD_VERSION;
$asai_logo_url  = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $asai_logo_ver;
?>
<div class="asai-wd-step asai-wd-done" role="status">
	<div class="asai-wd-stepper">
		<img src="<?php echo esc_url( $asai_logo_url ); ?>" alt="ASAI WithdrawEU Logo" class="asai-wd-header-logo" width="44" height="44" />
		<span class="asai-wd-step-badge"><?php esc_html_e( 'Manual Declaration Recorded', 'asai-withdraw-eu' ); ?></span>
	</div>
	<div class="asai-wd-done-icon" aria-hidden="true">
		<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
			<polyline points="20 6 9 17 4 12"></polyline>
		</svg>
	</div>
	<h2><?php esc_html_e( 'Your declaration has been recorded', 'asai-withdraw-eu' ); ?></h2>
	<p class="asai-wd-desc">
		<?php
		/* translators: %s: local date/time */
		printf( esc_html__( 'Received on %s.', 'asai-withdraw-eu' ), esc_html( wp_date( 'j F Y, H:i:s T', $declared->getTimestamp() ) ) );
		?>
	</p>
	<p><?php esc_html_e( 'Reference:', 'asai-withdraw-eu' ); ?> <code><?php echo esc_html( $uuid ); ?></code></p>
	<div class="asai-wd-notice" style="background:#f8fafc;border-color:#e2e8f0;margin-top:1.5rem;text-align:left;">
		<p><?php esc_html_e( 'Because we could not match your details to an order automatically, our team will review your declaration and send you a written confirmation. Please save or print this page, including the reference above, for your records.', 'asai-withdraw-eu' ); ?></p>
	</div>
	<p style="margin-top:1.5rem;"><button type="button" class="button asai-wd-print" data-asai-wd-print hidden><svg class="asai-wd-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-right:6px;"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg><?php esc_html_e( 'Print or Save Receipt as PDF', 'asai-withdraw-eu' ); ?></button></p>

	<div class="asai-wd-trust-row" style="margin-top:2rem;">
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> HPOS-Native</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> 256-Bit Audit Chain</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Directive 2023/2673</span>
	</div>
</div>
