<?php
/**
 * Single-use, short-lived opaque tokens bridging Step 1 (verify) and Step 2 (confirm).
 *
 * The browser only ever holds 64 random hex chars; the verified order ID lives
 * server-side, so a token cannot be edited to point at another order.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Step_Token {

	public const TTL = 15 * MINUTE_IN_SECONDS;

	/**
	 * @param int                  $order_id Verified order.
	 * @param array<string, mixed> $context  Data captured at Step 1 (typed name/email).
	 */
	public static function issue( int $order_id, array $context ): string {
		$token = bin2hex( random_bytes( 32 ) );
		set_transient(
			self::storage_key( $token ),
			array(
				'order_id' => $order_id,
				'issued'   => time(),
				'ip'       => hash_hmac( 'sha256', Request_Context::ip(), Settings::audit_key() ),
				'context'  => $context,
			),
			self::TTL
		);
		return $token;
	}

	/**
	 * Read a token without consuming it.
	 *
	 * @return array{order_id:int, issued:int, ip:string, context:array}|null
	 */
	public static function peek( string $token ): ?array {
		if ( ! self::is_well_formed( $token ) ) {
			return null;
		}
		$data = get_transient( self::storage_key( $token ) );
		if ( ! is_array( $data ) || empty( $data['order_id'] ) ) {
			return null;
		}
		if ( time() - (int) $data['issued'] > self::TTL ) {
			return null;
		}
		// Bind to the IP that verified, so a leaked token is useless elsewhere.
		$ip = hash_hmac( 'sha256', Request_Context::ip(), Settings::audit_key() );
		if ( ! hash_equals( (string) $data['ip'], $ip ) ) {
			return null;
		}
		return $data;
	}

	/**
	 * Consume the token. Returns false if it was already used (race/replay).
	 */
	public static function consume( string $token ): bool {
		if ( ! self::is_well_formed( $token ) ) {
			return false;
		}
		return delete_transient( self::storage_key( $token ) );
	}

	public static function is_well_formed( string $token ): bool {
		return 1 === preg_match( '/^[a-f0-9]{64}$/', $token );
	}

	private static function storage_key( string $token ): string {
		// Transient names max 172 chars; store a hash so the raw token is not in the DB.
		return 'asai_wd_st_' . substr( hash( 'sha256', $token ), 0, 40 );
	}
}
