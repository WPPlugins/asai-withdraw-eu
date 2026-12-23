<?php
/**
 * Non-EU visitor information notice.
 *
 * @package ASAI\WithdrawEU
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="asai-wd-step" role="region" aria-label="<?php esc_attr_e( 'Regional consumer information', 'asai-withdraw-eu' ); ?>">
	<h2><?php esc_html_e( 'Notice on EU Contract Withdrawal', 'asai-withdraw-eu' ); ?></h2>
	<div class="asai-wd-notice">
		<p><?php esc_html_e( 'The statutory 14-day right of withdrawal (Directive (EU) 2023/2673) applies to consumers residing within the European Union.', 'asai-withdraw-eu' ); ?></p>
	</div>
	<p><?php esc_html_e( 'Based on your location, this statutory right may not apply to your order. If you need assistance with an order, return, or exchange, our support team is happy to help you directly.', 'asai-withdraw-eu' ); ?></p>
	<p>
		<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Contact Customer Support', 'asai-withdraw-eu' ); ?></a>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Return to Shop', 'asai-withdraw-eu' ); ?></a>
	</p>

	<div class="asai-wd-trust-row" style="margin-top:2rem;">
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> HPOS-Native</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> 256-Bit Audit Chain</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Directive 2023/2673</span>
	</div>
</div>
