<?php
/**
 * Audit chain verification tool and secure CSV export with formula injection protection.
 *
 * @package ASAI\WithdrawEU\Admin
 */

namespace ASAI\WithdrawEU\Admin;

use ASAI\WithdrawEU\Audit_Log;
use ASAI\WithdrawEU\Request_Repository;
use ASAI\WithdrawEU\Settings;

defined( 'ABSPATH' ) || exit;

final class Audit_Verify {

	public static function register(): void {
		add_action( 'admin_post_asai_wd_export_csv', array( __CLASS__, 'export_csv' ) );
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'asai-withdraw-eu' ) );
		}

		$verify_result = null;
		if ( isset( $_POST['asai_wd_run_verify'] ) && check_admin_referer( 'asai_wd_verify_audit' ) ) {
			$verify_result = Audit_Log::verify();
		}

		$is_const = Settings::audit_key_from_constant();
		?>
		<div style="background:#fff;padding:20px;border:1px solid #ccd0d4;margin-top:20px;max-width:800px;">
			<h2><?php esc_html_e( 'Tamper-Evident Audit Chain Integrity', 'asai-withdraw-eu' ); ?></h2>
			<p>
				<?php esc_html_e( 'Every withdrawal event and status change is hashed using HMAC-SHA256 into a continuous cryptographically linked chain. Verifying this chain proves that no historical withdrawal records have been altered, removed, or inserted out of order.', 'asai-withdraw-eu' ); ?>
			</p>

			<?php if ( ! $is_const ) : ?>
				<div class="notice notice-warning inline" style="margin:15px 0;">
					<p>
						<strong><?php esc_html_e( 'Security Recommendation:', 'asai-withdraw-eu' ); ?></strong>
						<?php
						printf(
							/* translators: %s: code snippet */
							esc_html__( 'Your HMAC signing key is currently stored in the database. For maximum tamper resistance against direct DB modifications, define %s in your wp-config.php file.', 'asai-withdraw-eu' ),
							'<code>define( \'ASAI_WD_AUDIT_KEY\', \'' . esc_html( Settings::audit_key() ) . '\' );</code>'
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<form method="post" style="margin:20px 0;">
				<?php wp_nonce_field( 'asai_wd_verify_audit' ); ?>
				<button type="submit" name="asai_wd_run_verify" value="1" class="button button-primary">
					<?php esc_html_e( 'Verify Audit Chain Integrity Now', 'asai-withdraw-eu' ); ?>
				</button>
			</form>

			<?php if ( null !== $verify_result ) : ?>
				<?php if ( $verify_result['ok'] ) : ?>
					<div class="notice notice-success inline" style="margin:15px 0;padding:12px;">
						<h3 style="margin-top:0;color:#15803d;"><?php esc_html_e( 'Audit Chain Intact', 'asai-withdraw-eu' ); ?></h3>
						<p><?php echo esc_html( $verify_result['message'] ); ?></p>
						<p><small><?php esc_html_e( 'Current Chain Head Hash:', 'asai-withdraw-eu' ); ?> <code><?php echo esc_html( Audit_Log::head() ); ?></code></small></p>
					</div>
				<?php else : ?>
					<div class="notice notice-error inline" style="margin:15px 0;padding:12px;">
						<h3 style="margin-top:0;color:#b91c1c;"><?php esc_html_e( 'Integrity Verification Failed!', 'asai-withdraw-eu' ); ?></h3>
						<p><?php echo esc_html( $verify_result['message'] ); ?></p>
						<?php if ( $verify_result['failed_seq'] ) : ?>
							<p><strong><?php
								/* translators: %d: audit chain sequence number */
								printf( esc_html__( 'Failed at sequence entry: #%d', 'asai-withdraw-eu' ), (int) $verify_result['failed_seq'] );
							?></strong></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Export matching withdrawal requests to CSV (supports date-range, search, status, and deadline filters).
	 * Implements CSV Formula Injection protection (OWASP).
	 */
	public static function export_csv(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'asai-withdraw-eu' ) );
		}
		check_admin_referer( 'asai_wd_export_csv' );

		$status       = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$raw_deadline = isset( $_GET['deadline'] ) ? sanitize_key( wp_unslash( $_GET['deadline'] ) ) : '';
		$deadline     = in_array( $raw_deadline, array( Request_Repository::DEADLINE_OVERDUE, Request_Repository::DEADLINE_IMPENDING, Request_Repository::DEADLINE_ACTIVE ), true ) ? $raw_deadline : '';
		$search       = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$raw_from     = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$raw_to       = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$date_from    = 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw_from ) ? $raw_from : '';
		$date_to      = 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw_to ) ? $raw_to : '';
		$order_id     = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$now_ts       = time();

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="asai-withdrawals-' . gmdate( 'Y-m-d' ) . '.csv"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// UTF-8 BOM for Excel.
		echo "\xEF\xBB\xBF";

		$headers = (array) apply_filters(
			'asai_wd_export_csv_headers',
			array(
				'ID',
				'UUID',
				'Order Number',
				'Channel',
				'Status',
				'Timely',
				'Declared At (UTC)',
				'Period End (UTC)',
				'Refund Due (UTC)',
				'Deadline Status',
				'Resolved At (UTC)',
				'Customer Name',
				'Customer Email',
				'Items Withdrawn',
				'Receipt Sent At (UTC)',
			)
		);
		$csv_header = self::encode_csv_row( array_map( array( __CLASS__, 'sanitize_for_csv' ), array_map( 'strval', $headers ) ) );
		echo $csv_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- RFC 4180 CSV download stream.

		foreach ( Request_Repository::all( $status, $search, $date_from, $date_to, $deadline, $now_ts, $order_id ) as $row ) {
			$items_summary = '';
			$items         = json_decode( (string) $row->items_json, true );
			if ( is_array( $items ) ) {
				$parts = array();
				foreach ( $items as $it ) {
					$parts[] = ( $it['qty'] ?? 0 ) . 'x ' . ( $it['name'] ?? '' );
				}
				$items_summary = implode( '; ', $parts );
			}

			$dl_eval = Request_Repository::evaluate_deadline( (string) ( $row->refund_due_gmt ?? '' ), (string) ( $row->status ?? '' ), $now_ts );

			$cells = (array) apply_filters(
				'asai_wd_export_csv_row',
				array(
					(string) (int) $row->id,
					self::sanitize_for_csv( (string) $row->uuid ),
					self::sanitize_for_csv( (string) $row->order_reference ),
					self::sanitize_for_csv( (string) $row->channel ),
					self::sanitize_for_csv( (string) $row->status ),
					null === $row->timely ? '' : ( $row->timely ? 'yes' : 'no' ),
					(string) $row->declared_at_gmt,
					(string) $row->period_end_gmt,
					(string) $row->refund_due_gmt,
					self::sanitize_for_csv( (string) $dl_eval['state'] ),
					(string) ( $row->resolved_at_gmt ?? '' ),
					self::sanitize_for_csv( (string) $row->customer_name ),
					self::sanitize_for_csv( (string) $row->customer_email ),
					self::sanitize_for_csv( $items_summary ),
					(string) $row->receipt_sent_at_gmt,
				),
				$row
			);
			$csv_row = self::encode_csv_row( array_map( array( __CLASS__, 'sanitize_for_csv' ), array_map( 'strval', $cells ) ) );
			echo $csv_row; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- RFC 4180 CSV download stream.
		}

		exit;
	}

	/**
	 * Encode an array of scalar fields as a single RFC 4180 CSV line.
	 *
	 * @param string[] $fields Row values.
	 */
	private static function encode_csv_row( array $fields ): string {
		$escaped = array();
		foreach ( $fields as $field ) {
			$str       = (string) $field;
			$escaped[] = '"' . str_replace( '"', '""', $str ) . '"';
		}
		return implode( ',', $escaped ) . "\r\n";
	}

	/**
	 * Neutralize spreadsheet formula injection characters (=, +, -, @, |, %, tab, cr).
	 */
	public static function sanitize_for_csv( string $val ): string {
		if ( '' === $val ) {
			return '';
		}
		$trimmed = ltrim( $val );
		if ( '' === $trimmed ) {
			return $val;
		}
		$first = $trimmed[0];
		if ( in_array( $first, array( '=', '+', '-', '@', '|', '%', "\t", "\r" ), true ) ) {
			return "'" . $val;
		}
		return $val;
	}
}
