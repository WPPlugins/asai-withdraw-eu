<?php
/**
 * Step 2 — select items and confirm.
 *
 * Override: yourtheme/asai-withdraw-eu/form/step-2.php
 *
 * @package ASAI\WithdrawEU
 *
 * @var string                $error_message
 * @var string                $action_url
 * @var string                $token
 * @var string                $order_number
 * @var WC_DateTime|null      $order_date
 * @var array<int, array>     $lines
 * @var array<int, int>       $requested
 */

defined( 'ABSPATH' ) || exit;

$asai_selectable = array_filter( $lines, static fn( $l ) => 'hard' !== $l['exclusion']['type'] && $l['available'] > 0 );
$asai_logo_file  = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
$asai_logo_ver   = file_exists( $asai_logo_file ) ? (string) filemtime( $asai_logo_file ) : ASAI_WD_VERSION;
$asai_logo_url   = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $asai_logo_ver;
?>
<div class="asai-wd-step" aria-labelledby="asai-wd-title">
	<div class="asai-wd-stepper">
		<img src="<?php echo esc_url( $asai_logo_url ); ?>" alt="ASAI WithdrawEU Logo" class="asai-wd-header-logo" width="44" height="44" />
		<span class="asai-wd-step-badge"><?php esc_html_e( 'Step 2 of 2 — Confirm Items', 'asai-withdraw-eu' ); ?></span>
	</div>
	<h2 id="asai-wd-title">
		<?php
		/* translators: %s: order number */
		printf( esc_html__( 'Order #%s', 'asai-withdraw-eu' ), esc_html( $order_number ) );
		?>
	</h2>
	<?php if ( $order_date ) : ?>
		<p class="asai-wd-desc">
			<?php
			/* translators: %s: date */
			printf( esc_html__( 'Placed on %s', 'asai-withdraw-eu' ), esc_html( wc_format_datetime( $order_date ) ) );
			?>
		</p>
	<?php endif; ?>

	<?php if ( $error_message ) : ?>
		<div class="asai-wd-notice asai-wd-notice--error" role="alert"><p><?php echo esc_html( $error_message ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( $action_url ); ?>" class="asai-wd-form" data-asai-wd-step2>
		<?php wp_nonce_field( 'asai_wd_confirm', '_asai_wd_nonce', false ); ?>
		<input type="hidden" name="asai_wd_action" value="confirm" />
		<input type="hidden" name="asai_wd_token" value="<?php echo esc_attr( $token ); ?>" />

		<?php if ( count( $asai_selectable ) > 1 ) : ?>
			<p class="asai-wd-all" hidden>
				<label><input type="checkbox" data-asai-wd-all /> <?php esc_html_e( 'Withdraw from the entire order (all withdrawable items)', 'asai-withdraw-eu' ); ?></label>
			</p>
		<?php endif; ?>

		<div class="asai-wd-items-wrapper">
			<table class="asai-wd-items shop_table">
				<caption class="screen-reader-text"><?php esc_html_e( 'Items in this order', 'asai-withdraw-eu' ); ?></caption>
				<thead>
					<tr>
						<th scope="col" style="width: 44px; text-align: center;"><span class="screen-reader-text"><?php esc_html_e( 'Select item', 'asai-withdraw-eu' ); ?></span></th>
						<th scope="col"><?php esc_html_e( 'Product / service', 'asai-withdraw-eu' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Ordered', 'asai-withdraw-eu' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Quantity to withdraw', 'asai-withdraw-eu' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $lines as $asai_line ) : ?>
						<?php
						$asai_id         = (int) $asai_line['item_id'];
						$asai_type       = (string) $asai_line['exclusion']['type'];
						$asai_disabled   = 'hard' === $asai_type || $asai_line['available'] <= 0;
						// Pre-check by default on first load; preserve submitted selection on validation reload.
						$asai_is_checked = ! $asai_disabled && ( empty( $requested ) || ! empty( $requested[ $asai_id ] ) );
						// Pre-fill with full available quantity on first load; keep user value on reload.
						$asai_value      = empty( $requested ) ? (int) $asai_line['available'] : min( max( 1, (int) ( $requested[ $asai_id ] ?? 1 ) ), (int) $asai_line['available'] );
						$asai_chk_id     = 'asai-wd-item-' . $asai_id;
						$asai_field_id   = 'asai-wd-qty-' . $asai_id;
						?>
						<tr class="<?php echo esc_attr( $asai_disabled ? 'asai-wd-row--disabled' : ( $asai_is_checked ? 'asai-wd-row--selected' : '' ) ); ?>">
							<td style="text-align: center; vertical-align: middle;">
								<?php if ( $asai_disabled ) : ?>
									<input type="checkbox" disabled aria-disabled="true" />
								<?php else : ?>
									<?php
									/* translators: %s: product name */
									$asai_chk_label = sprintf( __( 'Select %s for withdrawal', 'asai-withdraw-eu' ), $asai_line['name'] );
									?>
									<input type="checkbox" id="<?php echo esc_attr( $asai_chk_id ); ?>" name="asai_wd_items[<?php echo esc_attr( (string) $asai_id ); ?>]" value="1" <?php checked( $asai_is_checked ); ?> data-asai-wd-item-check data-target="<?php echo esc_attr( $asai_field_id ); ?>" aria-label="<?php echo esc_attr( $asai_chk_label ); ?>" />
								<?php endif; ?>
							</td>
							<td>
								<label for="<?php echo esc_attr( $asai_disabled ? $asai_field_id : $asai_chk_id ); ?>" class="asai-wd-item-title" data-asai-wd-name><?php echo esc_html( $asai_line['name'] ); ?></label>
								<?php if ( $asai_line['sku'] ) : ?>
									<span class="asai-wd-item-sku"><?php echo esc_html( $asai_line['sku'] ); ?></span>
								<?php endif; ?>
								<?php if ( 'none' !== $asai_type && $asai_line['exclusion']['notice'] ) : ?>
									<br /><span class="asai-wd-exclusion asai-wd-exclusion--<?php echo esc_attr( $asai_type ); ?>"><?php echo esc_html( $asai_line['exclusion']['notice'] ); ?></span>
								<?php elseif ( $asai_line['available'] <= 0 ) : ?>
									<br /><span class="asai-wd-exclusion"><?php esc_html_e( 'Already withdrawn or refunded.', 'asai-withdraw-eu' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( (string) $asai_line['qty'] ); ?></td>
							<td>
								<?php if ( $asai_disabled ) : ?>
									<input type="number" id="<?php echo esc_attr( $asai_field_id ); ?>" value="0" disabled aria-disabled="true" />
								<?php else : ?>
									<input type="number" id="<?php echo esc_attr( $asai_field_id ); ?>" name="asai_wd_qty[<?php echo esc_attr( (string) $asai_id ); ?>]" min="1" max="<?php echo esc_attr( (string) $asai_line['available'] ); ?>" step="1" value="<?php echo esc_attr( (string) $asai_value ); ?>" inputmode="numeric" data-asai-wd-qty data-max="<?php echo esc_attr( (string) $asai_line['available'] ); ?>" <?php echo $asai_is_checked ? '' : 'disabled="disabled"'; ?> />
									<small>
										<?php
										/* translators: %d: max qty */
										printf( esc_html__( 'max. %d', 'asai-withdraw-eu' ), (int) $asai_line['available'] );
										?>
									</small>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="asai-wd-summary" aria-live="polite" data-asai-wd-summary hidden></div>

		<?php if ( $asai_selectable ) : ?>
			<p class="asai-wd-declaration"><?php esc_html_e( 'By pressing "Confirm withdrawal" I declare that I withdraw from my contract for the items and quantities selected above.', 'asai-withdraw-eu' ); ?></p>
			<p><button type="submit" name="asai_wd_confirm" value="1" class="button alt asai-wd-submit asai-wd-confirm"><?php esc_html_e( 'Confirm withdrawal', 'asai-withdraw-eu' ); ?></button></p>
		<?php else : ?>
			<div class="asai-wd-notice"><p><?php esc_html_e( 'There are no items in this order that can currently be withdrawn online. If you believe this is wrong, please contact us.', 'asai-withdraw-eu' ); ?></p></div>
		<?php endif; ?>
	</form>

	<div class="asai-wd-fallback">
		<?php if ( ! empty( $human_url ) ) : ?>
			<p><a href="<?php echo esc_url( $human_url ); ?>"><?php esc_html_e( 'Need help with this order? Request human assistance from our support team.', 'asai-withdraw-eu' ); ?></a></p>
		<?php endif; ?>
		<p style="color:#6b7280;font-size:0.8em;margin-top:10px;">
			<svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> <?php esc_html_e( 'No IBAN Required: Refunds are executed using the original payment method only.', 'asai-withdraw-eu' ); ?>
		</p>
	</div>

	<div class="asai-wd-trust-row">
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> HPOS-Native</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> 256-Bit Audit Chain</span>
		<span class="asai-wd-trust-item"><svg class="asai-wd-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> Directive 2023/2673</span>
	</div>
</div>
