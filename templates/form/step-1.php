<?php
/**
 * Step 1 — identify the contract.
 *
 * Override: yourtheme/asai-withdraw-eu/form/step-1.php
 *
 * @package ASAI\WithdrawEU
 *
 * @var string     $error_message
 * @var string     $error_code
 * @var string     $action_url
 * @var string     $manual_url
 * @var string     $human_ts
 * @var WC_Order[] $own_orders
 * @var array      $sticky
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
		<span class="asai-wd-step-badge"><?php esc_html_e( 'Step 1 of 2 — Identify Order', 'asai-withdraw-eu' ); ?></span>
	</div>
	<h2 id="asai-wd-title"><?php esc_html_e( 'Withdraw from a contract', 'asai-withdraw-eu' ); ?></h2>
	<p class="asai-wd-desc"><?php esc_html_e( 'You can withdraw from an order concluded with us within the statutory withdrawal period without giving any reason. No login required.', 'asai-withdraw-eu' ); ?></p>

	<?php if ( $error_message ) : ?>
		<div class="asai-wd-notice asai-wd-notice--error" role="alert">
			<p><?php echo esc_html( $error_message ); ?></p>
			<?php if ( $manual_url && in_array( $error_code, array( 'no_match', 'rate' ), true ) ) : ?>
				<p><a href="<?php echo esc_url( $manual_url ); ?>"><?php esc_html_e( 'Can\'t find your order? Send us your withdrawal declaration manually.', 'asai-withdraw-eu' ); ?></a></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $own_orders ) : ?>
		<form method="post" action="<?php echo esc_url( $action_url ); ?>" class="asai-wd-form asai-wd-form--account" novalidate>
			<?php wp_nonce_field( 'asai_wd_verify', '_asai_wd_nonce', false ); ?>
			<input type="hidden" name="asai_wd_action" value="verify" />
			<input type="hidden" name="asai_wd_ts" value="<?php echo esc_attr( $human_ts ); ?>" />
			<div class="asai-wd-hp" aria-hidden="true"><label>Website<input type="text" name="asai_wd_website" value="" tabindex="-1" autocomplete="off" /></label></div>

			<p class="asai-wd-field">
				<label for="asai-wd-own-order"><?php esc_html_e( 'Select one of your orders', 'asai-withdraw-eu' ); ?></label>
				<select id="asai-wd-own-order" name="asai_wd_own_order" required>
					<?php foreach ( $own_orders as $asai_order ) : ?>
						<option value="<?php echo esc_attr( (string) $asai_order->get_id() ); ?>">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: order number, 2: date, 3: total (plain text) */
									__( 'Order #%1$s — %2$s — %3$s', 'asai-withdraw-eu' ),
									$asai_order->get_order_number(),
									$asai_order->get_date_created() ? wc_format_datetime( $asai_order->get_date_created() ) : '',
									wp_strip_all_tags( html_entity_decode( wc_price( $asai_order->get_total(), array( 'currency' => $asai_order->get_currency() ) ), ENT_QUOTES, 'UTF-8' ) )
								)
							);
							?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p><button type="submit" class="button asai-wd-submit"><?php esc_html_e( 'Continue', 'asai-withdraw-eu' ); ?></button></p>
		</form>
		<p class="asai-wd-or"><?php esc_html_e( 'Or enter the details of a guest order:', 'asai-withdraw-eu' ); ?></p>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( $action_url ); ?>" class="asai-wd-form" novalidate>
		<?php wp_nonce_field( 'asai_wd_verify', '_asai_wd_nonce', false ); ?>
		<input type="hidden" name="asai_wd_action" value="verify" />
		<input type="hidden" name="asai_wd_ts" value="<?php echo esc_attr( $human_ts ); ?>" />
		<div class="asai-wd-hp" aria-hidden="true"><label>Website<input type="text" name="asai_wd_website" value="" tabindex="-1" autocomplete="off" /></label></div>

		<p class="asai-wd-field">
			<label for="asai-wd-name"><?php esc_html_e( 'Your name (as on the order)', 'asai-withdraw-eu' ); ?> <span aria-hidden="true">*</span></label>
			<input type="text" id="asai-wd-name" name="asai_wd_name" autocomplete="name" maxlength="200" required value="<?php echo esc_attr( (string) ( $asai_sticky['name'] ?? '' ) ); ?>" />
		</p>
		<p class="asai-wd-field">
			<label for="asai-wd-order"><?php esc_html_e( 'Order number', 'asai-withdraw-eu' ); ?> <span aria-hidden="true">*</span></label>
			<input type="text" id="asai-wd-order" name="asai_wd_order" inputmode="text" maxlength="40" required value="<?php echo esc_attr( (string) ( $asai_sticky['order'] ?? '' ) ); ?>" />
		</p>
		<p class="asai-wd-field">
			<label for="asai-wd-email"><?php esc_html_e( 'Email address used for the order', 'asai-withdraw-eu' ); ?> <span aria-hidden="true">*</span></label>
			<input type="email" id="asai-wd-email" name="asai_wd_email" autocomplete="email" maxlength="254" required value="<?php echo esc_attr( (string) ( $asai_sticky['email'] ?? '' ) ); ?>" />
			<small><?php esc_html_e( 'Your confirmation (receipt) will be sent to the email address stored on the order.', 'asai-withdraw-eu' ); ?></small>
		</p>
		<p><button type="submit" class="button asai-wd-submit"><?php esc_html_e( 'Continue', 'asai-withdraw-eu' ); ?></button></p>
	</form>

	<?php if ( $manual_url || ! empty( $human_url ) ) : ?>
		<div class="asai-wd-fallback" style="margin-top:20px;border-top:1px solid #e5e7eb;padding-top:15px;font-size:0.875rem;">
			<?php if ( $manual_url ) : ?>
				<p><a href="<?php echo esc_url( $manual_url ); ?>"><?php esc_html_e( 'Problems finding your order? Use the manual declaration form.', 'asai-withdraw-eu' ); ?></a></p>
			<?php endif; ?>
			<?php if ( ! empty( $human_url ) ) : ?>
				<p><a href="<?php echo esc_url( $human_url ); ?>" style="color:#4b5563;"><?php esc_html_e( 'Prefer to speak with someone? Request human assistance from our team.', 'asai-withdraw-eu' ); ?></a></p>
			<?php endif; ?>
			<p style="color:#6b7280;font-size:0.8em;margin-top:10px;">
				<svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> <?php esc_html_e( 'Bank Privacy Guarantee: We never collect or store your IBAN or banking details. Refunds are credited via your original payment method.', 'asai-withdraw-eu' ); ?>
			</p>
		</div>
	<?php endif; ?>

	<div class="asai-wd-trust-row">
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> HPOS-Native</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> 256-Bit Audit Chain</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Directive 2023/2673</span>
	</div>
</div>
