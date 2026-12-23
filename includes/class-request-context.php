<?php
/**
 * Request context helpers (client IP, user agent).
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Request_Context {

	/**
	 * Client IP. Only REMOTE_ADDR is trusted unless the admin explicitly enabled
	 * a trusted reverse proxy; forwarded headers are trivially spoofable.
	 */
	public static function ip(): string {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip     = filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '0.0.0.0';

		if ( Settings::bool( 'trusted_proxy' ) ) {
			$header  = (string) Settings::get( 'proxy_header' );
			$allowed = array( 'HTTP_X_FORWARDED_FOR', 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_TRUE_CLIENT_IP' );
			if ( in_array( $header, $allowed, true ) && ! empty( $_SERVER[ $header ] ) ) {
				// Use the left-most (original client) address in a forwarded chain.
				$raw       = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
				$candidate = trim( explode( ',', $raw )[0] );
				if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
					$ip = $candidate;
				}
			}
		}
		return $ip;
	}

	/**
	 * IP as stored in the audit log, per the privacy setting.
	 */
	public static function ip_for_storage(): string {
		$ip = self::ip();
		if ( 'hashed' === Settings::get( 'ip_storage' ) ) {
			return 'sha256:' . hash_hmac( 'sha256', $ip, Settings::audit_key() );
		}
		return $ip;
	}

	public static function user_agent(): string {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return mb_substr( $ua, 0, 255 );
	}
}
