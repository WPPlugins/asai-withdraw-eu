<?php
/**
 * Typed accessors for plugin options.
 *
 * Every option is stored individually as `asai_wd_{key}` so the WooCommerce
 * Settings API can manage them directly.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const PREFIX = 'asai_wd_';

	/**
	 * Default values for all options.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'page_id'                  => 0,
			'footer_button'            => 'yes',
			'button_label'             => ( function_exists( 'did_action' ) && did_action( 'init' ) ) ? __( 'Withdraw from contract here', 'asai-withdraw-eu' ) : 'Withdraw from contract here',
			'button_position'          => 'bottom-left', // bottom-left clears standard bottom-right Back-to-Top buttons.
			'period_days'              => 14,
			'delivery_buffer_days'     => 3,
			'refund_days'              => 14,
			'eligible_statuses'        => array( 'processing', 'on-hold', 'completed' ),
			'manual_fallback'          => 'yes',
			'merchant_email'           => '',
			'geo_target'               => 'no', // Default to 'no' so merchants testing globally see the button immediately.
			'magic_link'               => 'yes', // Guest verification via hashed one-time access link.
			'magic_link_ttl'           => 30,    // Minutes.
			'human_support'            => 'yes', // Human intervention escape hatch (Directive 2023/2673).
			'support_email'            => '',
			'return_instructions'      => '',
			'return_address'           => '',
			'closing_text'             => '',
			'rate_ip_attempts'         => 5,
			'rate_ip_window'           => 15,  // Minutes.
			'rate_order_attempts'      => 10,  // Per order number per hour, across all IPs.
			'rate_order_confirms'      => 3,   // Per order per 24 h.
			'rate_manual_ip'           => 3,   // Manual declarations per IP per hour.
			'rate_global_emails'       => 20,  // Customer receipts per site per hour (circuit breaker).
			'trusted_proxy'            => 'no',
			'proxy_header'             => 'HTTP_X_FORWARDED_FOR',
			'ip_storage'               => 'full', // full|hashed.
			'digital_waiver'           => 'no',
			'erase_on_privacy_request' => 'no',
			'delete_data_on_uninstall' => 'no',
		);
	}

	/**
	 * Read an option with its default.
	 *
	 * @param string $key Option key without prefix.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$defaults = self::defaults();
		$default  = $defaults[ $key ] ?? null;
		$value    = get_option( self::PREFIX . $key, $default );
		if ( '' === $value && is_string( $default ) && '' !== $default ) {
			return $default;
		}
		return $value;
	}

	public static function int( string $key, int $min = 0, int $max = PHP_INT_MAX ): int {
		$value = (int) self::get( $key );
		return max( $min, min( $max, $value ) );
	}

	public static function bool( string $key ): bool {
		return 'yes' === self::get( $key );
	}

	/**
	 * Withdrawal form page ID.
	 */
	public static function page_id(): int {
		return absint( self::get( 'page_id' ) );
	}

	public static function page_url(): string {
		$id = self::page_id();
		return $id ? (string) get_permalink( $id ) : '';
	}

	public static function merchant_email(): string {
		$email = sanitize_email( (string) self::get( 'merchant_email' ) );
		return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
	}

	public static function support_email(): string {
		$email = sanitize_email( (string) self::get( 'support_email' ) );
		return is_email( $email ) ? $email : self::merchant_email();
	}

	/**
	 * Order statuses (without wc- prefix) for which a withdrawal may be submitted.
	 *
	 * @return string[]
	 */
	public static function eligible_statuses(): array {
		$statuses = self::get( 'eligible_statuses' );
		if ( ! is_array( $statuses ) || ! $statuses ) {
			$statuses = self::defaults()['eligible_statuses'];
		}
		$statuses = array_map( static fn( $s ) => preg_replace( '/^wc-/', '', sanitize_key( $s ) ), $statuses );
		/**
		 * Filter the order statuses eligible for withdrawal.
		 *
		 * @param string[] $statuses Status slugs without `wc-` prefix.
		 */
		return (array) apply_filters( 'asai_wd_eligible_statuses', $statuses );
	}

	/**
	 * HMAC key for the audit chain.
	 *
	 * Resolution order: ASAI_WD_AUDIT_KEY constant (recommended) -> stored
	 * non-autoloaded option generated with a CSPRNG at activation.
	 * Never falls back to a literal.
	 */
	public static function audit_key(): string {
		if ( defined( 'ASAI_WD_AUDIT_KEY' ) && is_string( ASAI_WD_AUDIT_KEY ) && strlen( ASAI_WD_AUDIT_KEY ) >= 32 ) {
			return ASAI_WD_AUDIT_KEY;
		}
		$key = get_option( self::PREFIX . 'audit_key' );
		if ( ! is_string( $key ) || strlen( $key ) < 32 ) {
			$key = bin2hex( random_bytes( 32 ) );
			update_option( self::PREFIX . 'audit_key', $key, false );
		}
		return $key;
	}

	public static function audit_key_from_constant(): bool {
		return defined( 'ASAI_WD_AUDIT_KEY' ) && is_string( ASAI_WD_AUDIT_KEY ) && strlen( ASAI_WD_AUDIT_KEY ) >= 32;
	}

	/**
	 * Short fingerprint of the active key, stored per audit row so a key
	 * rotation is reported clearly instead of as tampering.
	 */
	public static function audit_key_id(): string {
		return substr( hash( 'sha256', 'asai-wd-key-id|' . self::audit_key() ), 0, 12 );
	}
}
