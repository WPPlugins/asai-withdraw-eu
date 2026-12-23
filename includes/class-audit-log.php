<?php
/**
 * Append-only, HMAC hash-chained audit log.
 *
 * hash_n = HMAC-SHA256( key, prev_hash | request_id | event | payload_digest | created_at | key_id )
 *
 * The payload (which contains personal data) is stored next to its SHA-256
 * digest. Only the digest enters the chain, so a GDPR redaction can blank the
 * payload while the chain continues to verify. Any edit, insertion, deletion or
 * reordering of rows breaks verification. The latest head is mirrored to an
 * option and into the merchant notification email as an external anchor.
 *
 * This is tamper-*evident*, not tamper-proof: a database administrator can
 * still delete the table. That is inherent to any WordPress-hosted log.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Audit_Log {

	public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';
	private const HEAD_OPTION = 'asai_wd_audit_head';

	/**
	 * Append an event. Serialised with a MySQL named lock so two concurrent
	 * submissions cannot fork the chain.
	 *
	 * @param array<string, mixed> $payload
	 * @return string|null New head hash, or null on failure.
	 */
	public static function append( int $request_id, string $event, array $payload ): ?string {
		global $wpdb;
		$table = Installer::table( 'audit' );
		$lock  = 'asai_wd_audit_' . $wpdb->prefix;

		$got = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- advisory chain serialization lock.
		if ( 1 !== $got ) {
			return null;
		}
		try {
			$prev = $wpdb->get_var( $wpdb->prepare( 'SELECT hash FROM %i ORDER BY seq DESC LIMIT 1', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$prev = is_string( $prev ) && 64 === strlen( $prev ) ? $prev : self::GENESIS;

			$payload_json = self::canonical_json( $payload );
			$digest       = hash( 'sha256', $payload_json );
			$created      = gmdate( 'Y-m-d H:i:s' );
			$key_id       = Settings::audit_key_id();
			$event        = substr( sanitize_key( $event ), 0, 40 );
			$hash         = self::compute_hash( Settings::audit_key(), $prev, $request_id, $event, $digest, $created, $key_id );

			$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom append-only audit chain table.
				$table,
				array(
					'request_id'     => $request_id,
					'event'          => $event,
					'payload_json'   => $payload_json,
					'payload_digest' => $digest,
					'redacted'       => 0,
					'created_at_gmt' => $created,
					'key_id'         => $key_id,
					'prev_hash'      => $prev,
					'hash'           => $hash,
				),
				array( '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
			);
			if ( ! $ok ) {
				return null;
			}
			update_option(
				self::HEAD_OPTION,
				array(
					'seq'  => (int) $wpdb->insert_id,
					'hash' => $hash,
				),
				false
			);
			return $hash;
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- release advisory lock.
		}
	}

	/**
	 * Pure hash function (unit-testable).
	 */
	public static function compute_hash( string $key, string $prev, int $request_id, string $event, string $digest, string $created, string $key_id ): string {
		$material = implode( '|', array( $prev, (string) $request_id, $event, $digest, $created, $key_id ) );
		return hash_hmac( 'sha256', $material, $key );
	}

	/**
	 * Deterministic JSON: recursively key-sorted, unescaped unicode/slashes.
	 *
	 * @param mixed $data
	 */
	public static function canonical_json( $data ): string {
		$sort = static function ( $value ) use ( &$sort ) {
			if ( is_array( $value ) ) {
				$is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );
				if ( ! $is_list ) {
					ksort( $value, SORT_STRING );
				}
				return array_map( $sort, $value );
			}
			return $value;
		};
		return (string) wp_json_encode( $sort( $data ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * Verify the entire chain in batches.
	 *
	 * @return array{ok: bool, checked: int, failed_seq: ?int, message: string}
	 */
	public static function verify(): array {
		global $wpdb;
		$table   = Installer::table( 'audit' );
		$key     = Settings::audit_key();
		$key_id  = Settings::audit_key_id();
		$prev    = self::GENESIS;
		$last    = 0;
		$checked = 0;

		do {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE seq > %d ORDER BY seq ASC LIMIT 500', $table, $last ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			foreach ( $rows as $row ) {
				++$checked;
				$seq = (int) $row->seq;
				if ( ! hash_equals( $prev, (string) $row->prev_hash ) ) {
					/* translators: %d: sequence number */
					return self::fail( $checked, $seq, sprintf( __( 'Chain broken at entry #%d: a previous entry was removed, inserted or reordered.', 'asai-withdraw-eu' ), $seq ) );
				}
				if ( ! hash_equals( $key_id, (string) $row->key_id ) ) {
					/* translators: %d: sequence number */
					return self::fail( $checked, $seq, sprintf( __( 'Entry #%d was signed with a different audit key. If you moved the key to wp-config.php, make sure ASAI_WD_AUDIT_KEY holds the original value.', 'asai-withdraw-eu' ), $seq ) );
				}
				if ( ! (int) $row->redacted && ! hash_equals( (string) $row->payload_digest, hash( 'sha256', (string) $row->payload_json ) ) ) {
					/* translators: %d: sequence number */
					return self::fail( $checked, $seq, sprintf( __( 'Entry #%d payload was modified.', 'asai-withdraw-eu' ), $seq ) );
				}
				$expected = self::compute_hash( $key, $prev, (int) $row->request_id, (string) $row->event, (string) $row->payload_digest, (string) $row->created_at_gmt, (string) $row->key_id );
				if ( ! hash_equals( $expected, (string) $row->hash ) ) {
					/* translators: %d: sequence number */
					return self::fail( $checked, $seq, sprintf( __( 'Entry #%d signature is invalid (metadata was modified).', 'asai-withdraw-eu' ), $seq ) );
				}
				$prev = (string) $row->hash;
				$last = $seq;
			}
		} while ( count( $rows ) === 500 );

		$head = get_option( self::HEAD_OPTION );
		if ( is_array( $head ) && ! empty( $head['hash'] ) && ! hash_equals( (string) $head['hash'], $prev ) ) {
			return self::fail( $checked, $last ?: null, __( 'The most recent entries appear to have been deleted (stored head does not match the last entry).', 'asai-withdraw-eu' ) );
		}

		return array(
			'ok'         => true,
			'checked'    => $checked,
			'failed_seq' => null,
			/* translators: %d: number of entries */
			'message'    => sprintf( _n( '%d entry verified. The audit log is intact.', '%d entries verified. The audit log is intact.', $checked, 'asai-withdraw-eu' ), $checked ),
		);
	}

	private static function fail( int $checked, ?int $seq, string $message ): array {
		return array(
			'ok'         => false,
			'checked'    => $checked,
			'failed_seq' => $seq,
			'message'    => $message,
		);
	}

	/**
	 * Blank personal data for a request (GDPR erasure). The digest stays so the
	 * chain still verifies; the redaction itself is recorded as a new event.
	 */
	public static function redact_request( int $request_id ): int {
		global $wpdb;
		$table = Installer::table( 'audit' );
		$count = (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom audit table redaction.
			$wpdb->prepare( 'UPDATE %i SET payload_json = %s, redacted = 1 WHERE request_id = %d AND redacted = 0', $table, '{"redacted":true}', $request_id )
		);
		if ( $count > 0 ) {
			self::append( $request_id, 'redacted', array( 'rows' => $count, 'reason' => 'privacy_erasure_request' ) );
		}
		return $count;
	}

	/**
	 * @return object[] Audit rows for a request.
	 */
	public static function for_request( int $request_id ): array {
		global $wpdb;
		$table = Installer::table( 'audit' );
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT seq, event, payload_json, redacted, created_at_gmt, hash FROM %i WHERE request_id = %d ORDER BY seq ASC', $table, $request_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public static function head(): string {
		$head = get_option( self::HEAD_OPTION );
		return is_array( $head ) && ! empty( $head['hash'] ) ? (string) $head['hash'] : self::GENESIS;
	}
}
