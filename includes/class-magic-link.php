<?php
/**
 * Hashed one-time access links (Magic Links) for guest withdrawal verification.
 * Prevents enumeration, arbitrary email bombing, and provides an airtight verification audit trail.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Magic_Link {

	public const DEFAULT_EXPIRY_MINUTES = 30;

	/**
	 * Issue a single-use magic link token for an order.
	 *
	 * @param int                  $order_id Order ID.
	 * @param array<string, mixed> $context  Context data (name/email entered).
	 * @return string The raw 64-char hex token (to be sent via email only).
	 */
	public static function issue( int $order_id, array $context = array() ): string {
		$raw_token   = bin2hex( random_bytes( 32 ) );
		$hashed_key  = self::storage_key( $raw_token );
		$ttl_minutes = Settings::int( 'magic_link_ttl', 5, 120 );
		if ( $ttl_minutes <= 0 ) {
			$ttl_minutes = self::DEFAULT_EXPIRY_MINUTES;
		}
		$ttl_seconds = $ttl_minutes * MINUTE_IN_SECONDS;

		set_transient(
			$hashed_key,
			array(
				'order_id'   => $order_id,
				'created_at' => time(),
				'expires_at' => time() + $ttl_seconds,
				'context'    => $context,
			),
			$ttl_seconds
		);

		return $raw_token;
	}

	/**
	 * Verify and consume a magic link token.
	 *
	 * @param string $raw_token The token from the query string.
	 * @return array{order_id: int, context: array}|null Order data or null if invalid/expired.
	 */
	public static function consume( string $raw_token ): ?array {
		if ( ! self::is_well_formed( $raw_token ) ) {
			return null;
		}

		$hashed_key = self::storage_key( $raw_token );
		$data       = get_transient( $hashed_key );

		if ( ! is_array( $data ) || empty( $data['order_id'] ) ) {
			return null;
		}

		if ( time() > (int) ( $data['expires_at'] ?? 0 ) ) {
			delete_transient( $hashed_key );
			return null;
		}

		// Single-use: delete immediately to prevent reuse
		delete_transient( $hashed_key );

		return array(
			'order_id' => (int) $data['order_id'],
			'context'  => (array) ( $data['context'] ?? array() ),
		);
	}

	/**
	 * Generate full URL with access token.
	 */
	public static function get_url( string $raw_token ): string {
		$base = Settings::page_url();
		if ( '' === $base ) {
			$base = home_url( '/withdrawal/' );
		}
		return add_query_arg( 'asai_wd_access', $raw_token, $base );
	}

	public static function is_well_formed( string $token ): bool {
		return 1 === preg_match( '/^[a-f0-9]{64}$/', $token );
	}

	public static function storage_key( string $token ): string {
		return 'asai_wd_ml_' . substr( hash( 'sha256', 'asai-magic|' . $token ), 0, 40 );
	}
}
