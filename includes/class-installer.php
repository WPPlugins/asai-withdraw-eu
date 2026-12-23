<?php
/**
 * Installation, schema and migrations.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Installer {

	public const CRON_HOOK = 'asai_wd_daily_maintenance';

	public static function activate(): void {
		self::create_tables();
		Settings::audit_key(); // Generates the key if needed.
		self::maybe_create_page();
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
		update_option( Settings::PREFIX . 'db_version', ASAI_WD_DB_VERSION, false );
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Run schema upgrades when the stored DB version differs.
	 */
	public static function maybe_upgrade(): void {
		if ( get_option( Settings::PREFIX . 'db_version' ) !== ASAI_WD_DB_VERSION ) {
			self::activate();
		}
	}

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'asai_wd_' . $name;
	}

	public static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset  = $wpdb->get_charset_collate();
		$requests = self::table( 'requests' );
		$audit    = self::table( 'audit' );
		$throttle = self::table( 'throttle' );

		// dbDelta requires two spaces after PRIMARY KEY and one field per line.
		$sql = "CREATE TABLE {$requests} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  uuid char(36) NOT NULL,
  order_id bigint(20) unsigned NOT NULL DEFAULT 0,
  channel varchar(20) NOT NULL DEFAULT 'verified',
  status varchar(30) NOT NULL DEFAULT 'received',
  timely tinyint(1) DEFAULT NULL,
  is_partial tinyint(1) NOT NULL DEFAULT 0,
  declared_at_gmt datetime NOT NULL,
  period_end_gmt datetime DEFAULT NULL,
  refund_due_gmt datetime DEFAULT NULL,
  items_json longtext NOT NULL,
  customer_name varchar(200) NOT NULL DEFAULT '',
  customer_email varchar(200) NOT NULL DEFAULT '',
  order_reference varchar(60) NOT NULL DEFAULT '',
  message text NULL,
  receipt_sent_at_gmt datetime DEFAULT NULL,
  resolved_at_gmt datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY uuid (uuid),
  KEY order_id (order_id),
  KEY status (status),
  KEY declared_at_gmt (declared_at_gmt)
) {$charset};
CREATE TABLE {$audit} (
  seq bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  request_id bigint(20) unsigned NOT NULL DEFAULT 0,
  event varchar(40) NOT NULL,
  payload_json longtext NOT NULL,
  payload_digest char(64) NOT NULL,
  redacted tinyint(1) NOT NULL DEFAULT 0,
  created_at_gmt datetime NOT NULL,
  key_id char(12) NOT NULL,
  prev_hash char(64) NOT NULL,
  hash char(64) NOT NULL,
  PRIMARY KEY  (seq),
  KEY request_id (request_id)
) {$charset};
CREATE TABLE {$throttle} (
  bucket_key char(64) NOT NULL,
  hits int(10) unsigned NOT NULL DEFAULT 0,
  window_start bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (bucket_key),
  KEY window_start (window_start)
) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * Create the withdrawal form page once.
	 */
	public static function maybe_create_page(): void {
		$page_id = Settings::page_id();
		if ( $page_id && 'page' === get_post_type( $page_id ) && 'trash' !== get_post_status( $page_id ) ) {
			return;
		}
		$page_id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => __( 'Withdraw from contract', 'asai-withdraw-eu' ),
				'post_name'      => 'withdrawal',
				'post_content'   => '<!-- wp:shortcode -->[asai_withdrawal_form]<!-- /wp:shortcode -->',
				'comment_status' => 'closed',
			),
			true
		);
		if ( ! is_wp_error( $page_id ) ) {
			update_option( Settings::PREFIX . 'page_id', (int) $page_id );
		}
	}

	/**
	 * Daily cron: purge expired throttle buckets.
	 */
	public static function maintenance(): void {
		global $wpdb;
		$table = self::table( 'throttle' );
		// Buckets older than 2 days can never be inside an active window.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE window_start < %d', $table, time() - 2 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom throttle table maintenance.
	}
}
