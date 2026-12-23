<?php
/**
 * Data access and statutory deadline evaluation for withdrawal requests.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Request_Repository {

	public const STATUS_RECEIVED      = 'received';
	public const STATUS_POSSIBLY_LATE = 'possibly_late';
	public const STATUS_MANUAL        = 'manual_review';
	public const STATUS_RESOLVED      = 'resolved';
	public const STATUS_AUDIT_FAILED  = 'audit_failed';

	public const DEADLINE_ACTIVE    = 'active';
	public const DEADLINE_IMPENDING = 'impending';
	public const DEADLINE_OVERDUE   = 'overdue';

	/**
	 * Impending refund threshold: 72 hours (3 days) prior to statutory expiry.
	 */
	public const IMPENDING_WINDOW_SECONDS = 259200;

	/**
	 * @param array<string, mixed> $data Column => value.
	 */
	public static function insert( array $data ): int {
		global $wpdb;
		$formats = array();
		foreach ( $data as $col => $value ) {
			$formats[] = in_array( $col, array( 'order_id', 'timely', 'is_partial' ), true ) && null !== $value ? '%d' : '%s';
		}
		$ok = $wpdb->insert( Installer::table( 'requests' ), $data, $formats ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom requests table.
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function get( int $id ): ?object {
		if ( $id <= 0 ) {
			return null;
		}
		global $wpdb;
		$table = Installer::table( 'requests' );
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $row ?: null;
	}

	/**
	 * @return object[]
	 */
	public static function for_order( int $order_id ): array {
		if ( $order_id <= 0 ) {
			return array();
		}
		global $wpdb;
		$table = Installer::table( 'requests' );
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE order_id = %d ORDER BY id DESC', $table, $order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * @return int[] Request IDs linked to orders or manual submissions using this email.
	 */
	public static function ids_for_email( string $email, array $order_ids ): array {
		$clean_email = sanitize_email( $email );
		if ( '' === $clean_email ) {
			return array();
		}
		global $wpdb;
		$table     = Installer::table( 'requests' );
		$ids       = (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE customer_email = %s', $table, $clean_email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$order_ids = array_values( array_filter( array_map( 'absint', $order_ids ) ) );
		if ( $order_ids ) {
			$capped       = array_slice( $order_ids, 0, 1000 );
			$placeholders = implode( ',', array_fill( 0, count( $capped ), '%d' ) );
			$params       = array_merge( array( $table ), $capped );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
			$more = (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE order_id IN ({$placeholders})", $params ) );
			$ids  = array_merge( $ids, $more );
		}
		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public static function update( int $id, array $data ): bool {
		if ( $id <= 0 || empty( $data ) ) {
			return false;
		}
		global $wpdb;
		return false !== $wpdb->update( Installer::table( 'requests' ), $data, array( 'id' => $id ), null, array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom requests table.
	}

	/**
	 * Total quantity per order item already withdrawn through previous requests.
	 *
	 * @return array<int, int> item_id => qty
	 */
	public static function withdrawn_quantities( int $order_id ): array {
		$totals = array();
		foreach ( self::for_order( $order_id ) as $row ) {
			if ( self::STATUS_AUDIT_FAILED === ( $row->status ?? '' ) ) {
				continue;
			}
			$items = json_decode( (string) $row->items_json, true );
			if ( ! is_array( $items ) ) {
				continue;
			}
			foreach ( $items as $item ) {
				$iid            = (int) ( $item['item_id'] ?? 0 );
				$totals[ $iid ] = ( $totals[ $iid ] ?? 0 ) + (int) ( $item['qty'] ?? 0 );
			}
		}
		return $totals;
	}

	/**
	 * Evaluate statutory refund countdown state and human-readable label for a single request.
	 *
	 * @param string|null $refund_due_gmt UTC timestamp string (Y-m-d H:i:s).
	 * @param string      $status         Request status slug.
	 * @param int|null    $now_ts         Optional reference Unix timestamp (defaults to current UTC time).
	 * @return array{state: string, due_ts: int, seconds_remaining: int, days_remaining: int, label: string}
	 */
	public static function evaluate_deadline( ?string $refund_due_gmt, string $status, ?int $now_ts = null ): array {
		$now_ts  = null !== $now_ts ? $now_ts : time();
		$raw_due = trim( (string) $refund_due_gmt );

		if ( '' === $raw_due ) {
			return array(
				'state'             => 'none',
				'due_ts'            => 0,
				'seconds_remaining' => 0,
				'days_remaining'    => 0,
				'label'             => '',
			);
		}

		$due_ts = strtotime( $raw_due . ' UTC' );
		if ( false === $due_ts || $due_ts <= 0 ) {
			return array(
				'state'             => 'none',
				'due_ts'            => 0,
				'seconds_remaining' => 0,
				'days_remaining'    => 0,
				'label'             => '',
			);
		}

		if ( self::STATUS_RESOLVED === $status || self::STATUS_AUDIT_FAILED === $status ) {
			return array(
				'state'             => 'resolved',
				'due_ts'            => $due_ts,
				'seconds_remaining' => 0,
				'days_remaining'    => 0,
				'label'             => __( 'Resolved', 'asai-withdraw-eu' ),
			);
		}

		$diff  = $due_ts - $now_ts;
		$abs   = abs( $diff );
		$days  = intdiv( $abs, 86400 );
		$hours = intdiv( $abs % 86400, 3600 );
		$mins  = intdiv( $abs % 3600, 60 );
		$secs  = $abs % 60;

		if ( $diff < 0 ) {
			$days_overdue = max( 1, (int) ceil( $abs / 86400 ) );
			if ( $days > 0 ) {
				/* translators: 1: days overdue, 2: hours overdue, 3: minutes overdue, 4: seconds overdue */
				$label = sprintf( __( 'Overdue by %1$dd %2$02dh %3$02dm %4$02ds', 'asai-withdraw-eu' ), $days, $hours, $mins, $secs );
			} else {
				/* translators: 1: hours overdue, 2: minutes overdue, 3: seconds overdue */
				$label = sprintf( __( 'Overdue by %1$02dh %2$02dm %3$02ds', 'asai-withdraw-eu' ), $hours, $mins, $secs );
			}

			return array(
				'state'             => self::DEADLINE_OVERDUE,
				'due_ts'            => $due_ts,
				'seconds_remaining' => $diff,
				'days_remaining'    => -$days_overdue,
				'label'             => $label,
			);
		}

		$days_left = (int) ceil( $diff / 86400 );

		if ( $diff <= self::IMPENDING_WINDOW_SECONDS ) {
			if ( $days > 0 ) {
				/* translators: 1: days remaining, 2: hours remaining, 3: minutes remaining, 4: seconds remaining */
				$label = sprintf( __( 'Impending: %1$dd %2$02dh %3$02dm %4$02ds left', 'asai-withdraw-eu' ), $days, $hours, $mins, $secs );
			} else {
				/* translators: 1: hours remaining, 2: minutes remaining, 3: seconds remaining */
				$label = sprintf( __( 'Due today: %1$02dh %2$02dm %3$02ds left', 'asai-withdraw-eu' ), $hours, $mins, $secs );
			}

			return array(
				'state'             => self::DEADLINE_IMPENDING,
				'due_ts'            => $due_ts,
				'seconds_remaining' => $diff,
				'days_remaining'    => $days_left,
				'label'             => $label,
			);
		}

		/* translators: 1: days remaining, 2: hours remaining, 3: minutes remaining, 4: seconds remaining */
		$label = sprintf( __( '%1$dd %2$02dh %3$02dm %4$02ds left', 'asai-withdraw-eu' ), $days, $hours, $mins, $secs );

		return array(
			'state'             => self::DEADLINE_ACTIVE,
			'due_ts'            => $due_ts,
			'seconds_remaining' => $diff,
			'days_remaining'    => $days_left,
			'label'             => $label,
		);
	}

	/**
	 * Count unresolved statutory refund deadlines across the entire store by urgency state.
	 *
	 * @param int|null $now_ts Optional reference Unix timestamp.
	 * @return array{active: int, impending: int, overdue: int, total_open: int}
	 */
	public static function deadline_summary( ?int $now_ts = null ): array {
		global $wpdb;
		$now_ts  = null !== $now_ts ? $now_ts : time();
		$table   = Installer::table( 'requests' );
		$summary = array(
			'active'     => 0,
			'impending'  => 0,
			'overdue'    => 0,
			'total_open' => 0,
		);

		$rows = (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT refund_due_gmt, status FROM %i WHERE refund_due_gmt IS NOT NULL AND status NOT IN (%s, %s)',
				$table,
				self::STATUS_RESOLVED,
				self::STATUS_AUDIT_FAILED
			)
		);

		foreach ( $rows as $row ) {
			$eval = self::evaluate_deadline( (string) ( $row->refund_due_gmt ?? '' ), (string) ( $row->status ?? '' ), $now_ts );
			if ( isset( $summary[ $eval['state'] ] ) ) {
				++$summary[ $eval['state'] ];
				++$summary['total_open'];
			}
		}

		return $summary;
	}

	/**
	 * Normalize filter inputs for static prepared queries (MySQL 8 strict DATETIME and SQLite safe, zero quotes in SQL).
	 *
	 * @return array<string, int|string>
	 */
	private static function normalize_filters(
		string $status,
		int $order_id,
		string $search,
		string $date_from,
		string $date_to,
		string $deadline,
		int $now_ts
	): array {
		global $wpdb;
		$clean_order = absint( $order_id );
		$search      = trim( $search );
		$escaped     = '' !== $search
			? ( method_exists( $wpdb, 'esc_like' ) ? $wpdb->esc_like( $search ) : addcslashes( $search, '_%\\' ) )
			: '';

		$has_from = ( '' !== $date_from && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) ? 1 : 0;
		$has_to   = ( '' !== $date_to && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) ? 1 : 0;

		$is_overdue   = self::DEADLINE_OVERDUE === $deadline ? 1 : 0;
		$is_impending = self::DEADLINE_IMPENDING === $deadline ? 1 : 0;
		$is_active    = self::DEADLINE_ACTIVE === $deadline ? 1 : 0;
		$has_deadline = ( $is_overdue || $is_impending || $is_active ) ? 1 : 0;

		return array(
			'has_order'     => $clean_order > 0 ? 1 : 0,
			'order_id'      => $clean_order,
			'has_status'    => '' !== $status ? 1 : 0,
			'status'        => $status,
			'has_search'    => '' !== $search ? 1 : 0,
			'like'          => '' !== $escaped ? '%' . $escaped . '%' : '%',
			'has_from'      => $has_from,
			'date_from'     => $has_from ? $date_from . ' 00:00:00' : '1000-01-01 00:00:00',
			'has_to'        => $has_to,
			'date_to'       => $has_to ? $date_to . ' 23:59:59' : '9999-12-31 23:59:59',
			'has_deadline'  => $has_deadline,
			'is_overdue'    => $is_overdue,
			'is_impending'  => $is_impending,
			'is_active'     => $is_active,
			'now_gmt'       => gmdate( 'Y-m-d H:i:s', $now_ts ),
			'impending_gmt' => gmdate( 'Y-m-d H:i:s', $now_ts + self::IMPENDING_WINDOW_SECONDS ),
		);
	}

	/**
	 * Paginated list for the admin screen using static literal prepared SQL (zero dynamic SQL interpolation).
	 *
	 * @return array{rows: object[], total: int}
	 */
	public static function paginate(
		int $page,
		int $per_page,
		string $status = '',
		int $order_id = 0,
		string $search = '',
		string $date_from = '',
		string $date_to = '',
		string $deadline = '',
		?int $now_ts = null
	): array {
		global $wpdb;
		$table    = Installer::table( 'requests' );
		$page     = max( 1, $page );
		$per_page = max( 1, min( 500, $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;
		$now_ts   = null !== $now_ts ? $now_ts : time();
		$f        = self::normalize_filters( $status, $order_id, $search, $date_from, $date_to, $deadline, $now_ts );

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT * FROM %i
				 WHERE (%d = 0 OR order_id = %d)
				   AND (%d = 0 OR status = %s)
				   AND (%d = 0 OR uuid LIKE %s OR order_reference LIKE %s OR customer_name LIKE %s OR customer_email LIKE %s)
				   AND (%d = 0 OR declared_at_gmt >= %s)
				   AND (%d = 0 OR declared_at_gmt <= %s)
				   AND (
				       %d = 0
				       OR (
				           refund_due_gmt IS NOT NULL
				           AND status NOT IN (%s, %s)
				           AND (
				               (%d = 1 AND refund_due_gmt < %s)
				               OR (%d = 1 AND refund_due_gmt >= %s AND refund_due_gmt <= %s)
				               OR (%d = 1 AND refund_due_gmt > %s)
				           )
				       )
				   )
				 ORDER BY id DESC
				 LIMIT %d OFFSET %d',
				$table,
				$f['has_order'],
				$f['order_id'],
				$f['has_status'],
				$f['status'],
				$f['has_search'],
				$f['like'],
				$f['like'],
				$f['like'],
				$f['like'],
				$f['has_from'],
				$f['date_from'],
				$f['has_to'],
				$f['date_to'],
				$f['has_deadline'],
				self::STATUS_RESOLVED,
				self::STATUS_AUDIT_FAILED,
				$f['is_overdue'],
				$f['now_gmt'],
				$f['is_impending'],
				$f['now_gmt'],
				$f['impending_gmt'],
				$f['is_active'],
				$f['impending_gmt'],
				$per_page,
				$offset
			)
		);

		$total = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i
				 WHERE (%d = 0 OR order_id = %d)
				   AND (%d = 0 OR status = %s)
				   AND (%d = 0 OR uuid LIKE %s OR order_reference LIKE %s OR customer_name LIKE %s OR customer_email LIKE %s)
				   AND (%d = 0 OR declared_at_gmt >= %s)
				   AND (%d = 0 OR declared_at_gmt <= %s)
				   AND (
				       %d = 0
				       OR (
				           refund_due_gmt IS NOT NULL
				           AND status NOT IN (%s, %s)
				           AND (
				               (%d = 1 AND refund_due_gmt < %s)
				               OR (%d = 1 AND refund_due_gmt >= %s AND refund_due_gmt <= %s)
				               OR (%d = 1 AND refund_due_gmt > %s)
				           )
				       )
				   )',
				$table,
				$f['has_order'],
				$f['order_id'],
				$f['has_status'],
				$f['status'],
				$f['has_search'],
				$f['like'],
				$f['like'],
				$f['like'],
				$f['like'],
				$f['has_from'],
				$f['date_from'],
				$f['has_to'],
				$f['date_to'],
				$f['has_deadline'],
				self::STATUS_RESOLVED,
				self::STATUS_AUDIT_FAILED,
				$f['is_overdue'],
				$f['now_gmt'],
				$f['is_impending'],
				$f['now_gmt'],
				$f['impending_gmt'],
				$f['is_active'],
				$f['impending_gmt']
			)
		);

		return array(
			'rows'  => is_array( $rows ) ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * Iterate matching rows (CSV export) in batches using static literal prepared SQL.
	 *
	 * @return \Generator<object>
	 */
	public static function all(
		string $status = '',
		string $search = '',
		string $date_from = '',
		string $date_to = '',
		string $deadline = '',
		?int $now_ts = null,
		int $order_id = 0
	): \Generator {
		global $wpdb;
		$table  = Installer::table( 'requests' );
		$last   = 0;
		$now_ts = null !== $now_ts ? $now_ts : time();
		$f      = self::normalize_filters( $status, $order_id, $search, $date_from, $date_to, $deadline, $now_ts );

		do {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					'SELECT * FROM %i
					 WHERE id > %d
					   AND (%d = 0 OR order_id = %d)
					   AND (%d = 0 OR status = %s)
					   AND (%d = 0 OR uuid LIKE %s OR order_reference LIKE %s OR customer_name LIKE %s OR customer_email LIKE %s)
					   AND (%d = 0 OR declared_at_gmt >= %s)
					   AND (%d = 0 OR declared_at_gmt <= %s)
					   AND (
					       %d = 0
					       OR (
					           refund_due_gmt IS NOT NULL
					           AND status NOT IN (%s, %s)
					           AND (
					               (%d = 1 AND refund_due_gmt < %s)
					               OR (%d = 1 AND refund_due_gmt >= %s AND refund_due_gmt <= %s)
					               OR (%d = 1 AND refund_due_gmt > %s)
					           )
					       )
					   )
					 ORDER BY id ASC
					 LIMIT 500',
					$table,
					$last,
					$f['has_order'],
					$f['order_id'],
					$f['has_status'],
					$f['status'],
					$f['has_search'],
					$f['like'],
					$f['like'],
					$f['like'],
					$f['like'],
					$f['has_from'],
					$f['date_from'],
					$f['has_to'],
					$f['date_to'],
					$f['has_deadline'],
					self::STATUS_RESOLVED,
					self::STATUS_AUDIT_FAILED,
					$f['is_overdue'],
					$f['now_gmt'],
					$f['is_impending'],
					$f['now_gmt'],
					$f['impending_gmt'],
					$f['is_active'],
					$f['impending_gmt']
				)
			);

			if ( ! is_array( $rows ) || empty( $rows ) ) {
				break;
			}

			foreach ( $rows as $row ) {
				$last = (int) $row->id;
				yield $row;
			}
		} while ( count( $rows ) === 500 );
	}
}
