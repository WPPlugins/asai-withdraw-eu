<?php
/**
 * Manual (unverified) withdrawal declaration.
 *
 * @package ASAI\WithdrawEU
 *
 * @var string $error_message
 * @var string $action_url
 * @var string $human_ts
 * @var array  $sticky
 */

defined( 'ABSPATH' ) || exit;

$asai_sticky    = isset( $sticky ) && is_array( $sticky ) ? $sticky : array();
$asai_logo_file = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
$asai_logo_ver  = file_exists( $asai_logo_file ) ? (string) filemtime( $asai_logo_file ) : ASAI_WD_VERSION;
$asai_logo_url  = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $asai_logo_ver;
?>
<div class="asai-wd-step" aria-labelledby="asai-wd-title">
	<div class="asai-wd-stepper">
		<img src="<?php echo esc_url( $asai_logo_url ); ?>" alt="ASAI WithdrawEU Logo" class="asai-wd-header-logo" width="44" height="44" />
		<span class="asai-wd-step-badge"><?php esc_html_e( 'Manual Declaration', 'asai-withdraw-eu' ); ?></span>
	</div>
	<h2 id="asai-wd-title"><?php esc_html_e( 'Manual withdrawal declaration', 'asai-withdraw-eu' ); ?></h2>
	<p><?php esc_html_e( 'Use this form if we could not find your order automatically. Your declaration is recorded with a timestamp immediately and sent to our team, who will identify your order and send you a written confirmation.', 'asai-withdraw-eu' ); ?></p>

	<?php if ( $error_message ) : ?>
		<div class="asai-wd-notice asai-wd-notice--error" role="alert"><p><?php echo esc_html( $error_message ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( add_query_arg( 'asai_wd', 'manual', $action_url ) ); ?>" class="asai-wd-form" novalidate>
		<?php wp_nonce_field( 'asai_wd_manual', '_asai_wd_nonce', false ); ?>
		<input type="hidden" name="asai_wd_action" value="manual" />
		<input type="hidden" name="asai_wd_ts" value="<?php echo esc_attr( $human_ts ); ?>" />
		<div class="asai-wd-hp" aria-hidden="true"><label>Website<input type="text" name="asai_wd_website" value="" tabindex="-1" autocomplete="off" /></label></div>

		<p class="asai-wd-field">
			<label for="asai-wd-m-name"><?php esc_html_e( 'Your name', 'asai-withdraw-eu' ); ?> <span aria-hidden="true">*</span></label>
			<input type="text" id="asai-wd-m-name" name="asai_wd_name" autocomplete="name" maxlength="200" required value="<?php echo esc_attr( (string) ( $asai_sticky['name'] ?? '' ) ); ?>" />
		</p>
		<p class="asai-wd-field">
			<label for="asai-wd-m-email"><?php esc_html_e( 'Email address', 'asai-withdraw-eu' ); ?> <span aria-hidden="true">*</span></label>
			<input type="email" id="asai-wd-m-email" name="asai_wd_email" autocomplete="email" maxlength="200" required value="<?php echo esc_attr( (string) ( $asai_sticky['email'] ?? '' ) ); ?>" />
		</p>
		<p class="asai-wd-field">
			<label for="asai-wd-m-order"><?php esc_html_e( 'Order number or other contract details (if known)', 'asai-withdraw-eu' ); ?></label>
			<input type="text" id="asai-wd-m-order" name="asai_wd_order" maxlength="60" value="<?php echo esc_attr( (string) ( $asai_sticky['order_reference'] ?? '' ) ); ?>" />
		</p>
		<p class="asai-wd-field">
			<label for="asai-wd-m-message"><?php esc_html_e( 'Which goods or services are you withdrawing from?', 'asai-withdraw-eu' ); ?></label>
			<textarea id="asai-wd-m-message" name="asai_wd_message" rows="4" maxlength="2000"><?php echo esc_textarea( (string) ( $asai_sticky['message'] ?? '' ) ); ?></textarea>
		</p>
		<p class="asai-wd-declaration"><?php esc_html_e( 'By pressing "Confirm withdrawal" I declare that I withdraw from the contract described above.', 'asai-withdraw-eu' ); ?></p>
		<p><button type="submit" name="asai_wd_confirm" value="1" class="button alt asai-wd-submit asai-wd-confirm"><?php esc_html_e( 'Confirm withdrawal', 'asai-withdraw-eu' ); ?></button></p>
	</form>

	<div class="asai-wd-trust-row" style="margin-top:2rem;">
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> HPOS-Native</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> 256-Bit Audit Chain</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Directive 2023/2673</span>
	</div>
</div>
