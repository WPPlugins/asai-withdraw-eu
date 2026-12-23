<?php
/**
 * Dynamic Withdrawal Terms & Policy Page Generator.
 * Implements [asai_withdrawal_terms] shortcode to ensure store T&Cs and plugin configuration
 * never drift apart (Annex I CRD compliance).
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Terms_Page {

	public static function register(): void {
		add_shortcode( 'asai_withdrawal_terms', array( __CLASS__, 'render_shortcode' ) );
	}

	public static function render_shortcode(): string {
		$days       = Settings::int( 'period_days', 14, 365 );
		$refund     = Settings::int( 'refund_days', 1, 60 );
		$email      = Settings::merchant_email();
		$store_name = get_bloginfo( 'name' );
		$page_url   = Settings::page_url();

		// Active store exclusions
		$active_reasons = Exclusions::reasons();

		ob_start();
		?>
		<div class="asai-wd-terms-policy">
			<h2><?php esc_html_e( 'Instructions on Withdrawal (EU Consumer Rights)', 'asai-withdraw-eu' ); ?></h2>

			<h3><?php esc_html_e( 'Right of Withdrawal', 'asai-withdraw-eu' ); ?></h3>
			<p>
				<?php
				printf(
					/* translators: 1: days, 2: store name */
					esc_html__( 'You have the right to withdraw from this contract within %1$d days without giving any reason. The withdrawal period will expire after %1$d days from the day:', 'asai-withdraw-eu' ),
					(int) $days
				);
				?>
			</p>
			<ul>
				<li><?php esc_html_e( 'In the case of a sales contract for goods: on which you acquire, or a third party other than the carrier and indicated by you acquires, physical possession of the goods (or of the last good in the case of multiple goods ordered in one order and delivered separately).', 'asai-withdraw-eu' ); ?></li>
				<li><?php esc_html_e( 'In the case of a service contract or a contract for the supply of digital content which is not supplied on a tangible medium: on which the contract is concluded.', 'asai-withdraw-eu' ); ?></li>
			</ul>

			<p>
				<?php
				printf(
					/* translators: 1: store name, 2: email */
					esc_html__( 'To exercise the right of withdrawal, you must inform us (%1$s, Email: %2$s) of your decision to withdraw from this contract by an unequivocal statement (e.g. a letter sent by post or an email).', 'asai-withdraw-eu' ),
					esc_html( $store_name ),
					'<strong>' . esc_html( $email ) . '</strong>'
				);
				?>
			</p>

			<?php if ( $page_url ) : ?>
				<div class="asai-wd-terms-callout" style="background:#f0fdf4;border-left:4px solid #16a34a;padding:12px 16px;margin:20px 0;border-radius:4px;">
					<p style="margin:0;font-weight:500;">
						<?php esc_html_e( 'Electronic Withdrawal Function:', 'asai-withdraw-eu' ); ?>
					</p>
					<p style="margin:6px 0 0 0;">
						<?php
						printf(
							/* translators: %s: link to online withdrawal page */
							esc_html__( 'You can exercise your right of withdrawal electronically using our online withdrawal function at %s. If you use this option, we will communicate to you an acknowledgement of receipt of such a withdrawal on a durable medium (e.g. by email) without delay.', 'asai-withdraw-eu' ),
							'<a href="' . esc_url( $page_url ) . '"><strong>' . esc_html__( 'Withdraw from contract online', 'asai-withdraw-eu' ) . '</strong></a>'
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<p>
				<?php esc_html_e( 'To meet the withdrawal deadline, it is sufficient for you to send your communication concerning your exercise of the right of withdrawal before the withdrawal period has expired.', 'asai-withdraw-eu' ); ?>
			</p>

			<h3><?php esc_html_e( 'Effects of Withdrawal', 'asai-withdraw-eu' ); ?></h3>
			<p>
				<?php
				printf(
					/* translators: %d: refund days */
					esc_html__( 'If you withdraw from this contract, we shall reimburse to you all payments received from you, including the costs of delivery (with the exception of the supplementary costs resulting from your choice of a type of delivery other than the least expensive type of standard delivery offered by us), without undue delay and in any event not later than %d days from the day on which we are informed about your decision to withdraw from this contract.', 'asai-withdraw-eu' ),
					(int) $refund
				);
				?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Reimbursement Method & No Banking Details Required:', 'asai-withdraw-eu' ); ?></strong>
				<?php esc_html_e( 'We will carry out such reimbursement using the same means of payment as you used for the initial transaction, unless you have expressly agreed otherwise. In no event will you incur any fees as a result of such reimbursement. We do not ask for, collect, or store your IBAN or banking details for statutory withdrawals.', 'asai-withdraw-eu' ); ?>
			</p>
			<p>
				<?php esc_html_e( 'We may withhold reimbursement until we have received the goods back or you have supplied evidence of having sent back the goods, whichever is the earliest.', 'asai-withdraw-eu' ); ?>
			</p>
			<p>
				<?php esc_html_e( 'You shall send back the goods without undue delay and in any event not later than 14 days from the day on which you communicate your withdrawal from this contract to us.', 'asai-withdraw-eu' ); ?>
			</p>

			<h3><?php esc_html_e( 'Exceptions to the Right of Withdrawal (Art. 16 Directive 2011/83/EU)', 'asai-withdraw-eu' ); ?></h3>
			<p><?php esc_html_e( 'The right of withdrawal does not apply to the following contracts:', 'asai-withdraw-eu' ); ?></p>
			<ul>
				<?php foreach ( $active_reasons as $reason_info ) : ?>
					<li><strong><?php echo esc_html( $reason_info['label'] ); ?>:</strong> <?php echo esc_html( $reason_info['notice'] ); ?></li>
				<?php endforeach; ?>
				<?php if ( Settings::bool( 'digital_waiver' ) ) : ?>
					<li><strong><?php esc_html_e( 'Digital Content (Art. 16(m)):', 'asai-withdraw-eu' ); ?></strong> <?php esc_html_e( 'Contracts for the supply of digital content not supplied on a tangible medium if performance has begun with the consumer’s prior express consent and acknowledgement of losing the right of withdrawal.', 'asai-withdraw-eu' ); ?></li>
				<?php endif; ?>
			</ul>

			<hr style="margin:30px 0;border:0;border-top:1px solid #e5e7eb;" />

			<h3><?php esc_html_e( 'Model Withdrawal Form (Annex I(B) Directive 2011/83/EU)', 'asai-withdraw-eu' ); ?></h3>
			<div style="background:#f9fafb;border:1px solid #e5e7eb;padding:16px;border-radius:4px;font-family:monospace;font-size:0.9em;line-height:1.6;">
				<p>To: <?php echo esc_html( $store_name ); ?>, Email: <?php echo esc_html( $email ); ?></p>
				<p>I/We [*] hereby give notice that I/We [*] withdraw from my/our [*] contract of sale of the following goods [*]/for the provision of the following service [*]:</p>
				<p>Ordered on [*] / received on [*]: ___________________________</p>
				<p>Name of consumer(s): ___________________________</p>
				<p>Address of consumer(s): ___________________________</p>
				<p>Signature of consumer(s) (only if this form is notified on paper): ___________________________</p>
				<p>Date: ___________________________</p>
				<p>[*] Delete as appropriate.</p>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
