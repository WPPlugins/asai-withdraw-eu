<?php
/**
 * Fixed-window rate limiter backed by a custom table (atomic upsert).
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Rate_Limiter {

	/**
	 * Register a hit in a bucket and report whether it is within the limit.
	 *
	 * @param string $bucket Logical bucket name, e.g. "verify_ip|1.2.3.4".
	 * @param int    $limit  Max hits per window.
	 * @param int    $window Window length in seconds.
	 * @return bool True if allowed.
	 */
	public static function hit( string $bucket, int $limit, int $window ): bool {
		global $wpdb;
		if ( $limit <= 0 ) {
			return true; // Limit disabled by admin.
		}
		$table  = Installer::table( 'throttle' );
		$key    = self::key( $bucket );
		$now    = time();
		$cutoff = $now - $window;

		// MySQL evaluates ON DUPLICATE KEY assignments left to right, so `hits`
		// is computed against the *old* window_start before it is reset.
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- atomic custom throttle table.
			$wpdb->prepare(
				'INSERT INTO %i (bucket_key, hits, window_start) VALUES (%s, 1, %d)
				ON DUPLICATE KEY UPDATE
					hits = IF(window_start < %d, 1, hits + 1),
					window_start = IF(window_start < %d, %d, window_start)',
				$table,
				$key,
				$now,
				$cutoff,
				$cutoff,
				$now
			)
		);
		$hits = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT hits FROM %i WHERE bucket_key = %s', $table, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Fail closed: if the DB write failed we cannot prove the caller is under limit.
		if ( $hits <= 0 ) {
			return false;
		}
		return $hits <= $limit;
	}

	/**
	 * Check without incrementing.
	 */
	public static function would_allow( string $bucket, int $limit, int $window ): bool {
		global $wpdb;
		if ( $limit <= 0 ) {
			return true;
		}
		$table = Installer::table( 'throttle' );
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT hits, window_start FROM %i WHERE bucket_key = %s', $table, self::key( $bucket ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( ! $row || (int) $row->window_start < time() - $window ) {
			return true;
		}
		return (int) $row->hits < $limit;
	}

	/**
	 * Bucket identifiers are HMACed so raw IPs/emails never sit in this table.
	 */
	private static function key( string $bucket ): string {
		return hash_hmac( 'sha256', 'throttle|' . $bucket, Settings::audit_key() );
	}
}
