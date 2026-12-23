<?php
/**
 * Uninstallation logic for ASAI WithdrawEU.
 * Preserves audit evidence unless the administrator explicitly opted into complete removal.
 *
 * @package ASAI\WithdrawEU
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$asai_wd_delete_all = 'yes' === get_option( 'asai_wd_delete_data_on_uninstall', 'no' );

// Clean transients.
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_asai_wd_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_asai_wd_' ) . '%'
	)
);

// Clear scheduled cron.
wp_clear_scheduled_hook( 'asai_wd_daily_maintenance' );

if ( $asai_wd_delete_all ) {
	// Drop custom tables.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}asai_wd_requests" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}asai_wd_audit" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}asai_wd_throttle" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

	// Delete all plugin options.
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( 'asai_wd_' ) . '%'
		)
	);
}
