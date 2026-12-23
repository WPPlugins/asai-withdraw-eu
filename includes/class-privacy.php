<?php
/**
 * WordPress Core Privacy (GDPR) Exporter & Eraser integration.
 * Redacts personal data from requests and audit logs while preserving hash-chain integrity.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

defined( 'ABSPATH' ) || exit;

final class Privacy {

	public static function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	public static function register_exporter( array $exporters ): array {
		$exporters['asai-withdraw-eu'] = array(
			'exporter_friendly_name' => __( 'ASAI EU Withdrawals', 'asai-withdraw-eu' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	public static function register_eraser( array $erasers ): array {
		$erasers['asai-withdraw-eu'] = array(
			'eraser_friendly_name' => __( 'ASAI EU Withdrawals', 'asai-withdraw-eu' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Export personal data associated with an email address.
	 */
	public static function export_personal_data( string $email_address, int $page = 1 ): array {
		$export_items = array();

		// Find orders for this email to also catch withdrawals made under matching orders
		$orders    = wc_get_orders( array( 'billing_email' => $email_address, 'limit' => -1 ) );
		$order_ids = array_map( static fn( $o ) => $o->get_id(), $orders );

		$req_ids = Request_Repository::ids_for_email( $email_address, $order_ids );

		foreach ( $req_ids as $req_id ) {
			$req = Request_Repository::get( $req_id );
			if ( ! $req ) {
				continue;
			}
			$data = array(
				array(
					'name'  => __( 'Withdrawal Reference', 'asai-withdraw-eu' ),
					'value' => $req->uuid,
				),
				array(
					'name'  => __( 'Order Reference', 'asai-withdraw-eu' ),
					'value' => $req->order_reference,
				),
				array(
					'name'  => __( 'Declared At (UTC)', 'asai-withdraw-eu' ),
					'value' => $req->declared_at_gmt,
				),
				array(
					'name'  => __( 'Name Entered', 'asai-withdraw-eu' ),
					'value' => $req->customer_name,
				),
				array(
					'name'  => __( 'Email Entered', 'asai-withdraw-eu' ),
					'value' => $req->customer_email,
				),
				array(
					'name'  => __( 'Withdrawn Items', 'asai-withdraw-eu' ),
					'value' => $req->items_json,
				),
			);

			$export_items[] = array(
				'group_id'    => 'asai_wd_requests',
				'group_label' => __( 'EU Withdrawal Requests', 'asai-withdraw-eu' ),
				'item_id'     => 'asai_wd_request_' . $req->id,
				'data'        => $data,
			);
		}

		return array(
			'data' => $export_items,
			'done' => true,
		);
	}

	/**
	 * Anonymize personal data upon verified GDPR erasure request.
	 */
	public static function erase_personal_data( string $email_address, int $page = 1 ): array {
		$items_removed  = 0;
		$items_retained = 0;
		$messages       = array();

		$orders    = wc_get_orders( array( 'billing_email' => $email_address, 'limit' => -1 ) );
		$order_ids = array_map( static fn( $o ) => $o->get_id(), $orders );
		$req_ids   = Request_Repository::ids_for_email( $email_address, $order_ids );

		foreach ( $req_ids as $req_id ) {
			// Redact customer details in request record
			Request_Repository::update(
				$req_id,
				array(
					'customer_name'  => __( '[Deleted]', 'asai-withdraw-eu' ),
					'customer_email' => __( '[Deleted]', 'asai-withdraw-eu' ),
					'message'        => __( '[Deleted]', 'asai-withdraw-eu' ),
				)
			);

			// Blank PII in audit entries while keeping digests & hash chain intact
			Audit_Log::redact_request( $req_id );

			++$items_removed;
		}

		return array(
			'items_removed'  => $items_removed,
			'items_retained' => $items_retained,
			'messages'       => $messages,
			'done'           => true,
		);
	}
}
