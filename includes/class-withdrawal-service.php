<?php
/**
 * Core withdrawal workflow: validate selection, persist, audit, annotate order, notify.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

use DateTimeImmutable;
use DateTimeZone;
use WC_Order;
use WC_Order_Item_Product;

defined( 'ABSPATH' ) || exit;

final class Withdrawal_Service {

	public const ORDER_META_STATUS = '_asai_wd_status';
	public const ORDER_META_LAST   = '_asai_wd_last_request';

	/**
	 * Lines of an order with their withdrawable quantity and exclusion state.
	 *
	 * @return array<int, array{item_id:int, name:string, sku:string, qty:int, available:int, exclusion:array}>
	 */
	public static function lines( WC_Order $order ): array {
		$withdrawn = Request_Repository::withdrawn_quantities( $order->get_id() );
		$lines     = array();
		foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$qty       = (int) $item->get_quantity();
			$refunded  = absint( $order->get_qty_refunded_for_item( $item_id ) );
			$available = max( 0, $qty - $refunded - (int) ( $withdrawn[ $item_id ] ?? 0 ) );
			$product   = $item->get_product();
			$line = array(
				'item_id'      => (int) $item_id,
				'product_id'   => (int) $item->get_product_id(),
				'variation_id' => (int) $item->get_variation_id(),
				'name'         => (string) $item->get_name(),
				'sku'          => $product ? (string) $product->get_sku() : '',
				'qty'          => $qty,
				'available'    => $available,
				'total_html'   => wp_strip_all_tags( wc_price( $item->get_total(), array( 'currency' => $order->get_currency() ) ) ),
				'exclusion'    => Exclusions::evaluate( $order, $item ),
			);

			/**
			 * Filters normalized order line item metadata evaluated for statutory withdrawal.
			 *
			 * @param array<string, mixed>  $line  Evaluated line item data.
			 * @param WC_Order_Item_Product $item  WooCommerce line item.
			 * @param WC_Order              $order WooCommerce order.
			 */
			$lines[ (int) $item_id ] = (array) apply_filters( 'asai_wd_order_line_item', $line, $item, $order );
		}
		return $lines;
	}

	/**
	 * Submit a verified withdrawal.
	 *
	 * @param WC_Order             $order     Verified order.
	 * @param array<int, int>      $requested item_id => qty.
	 * @param DateTimeImmutable    $declared  Moment the customer pressed "Confirm withdrawal" (UTC).
	 * @param array<string, mixed> $context   name/email as typed, channel.
	 * @return array{ok:bool, error?:string, request_id?:int, uuid?:string, declared?:DateTimeImmutable, items?:array}
	 */
	public static function submit_verified( WC_Order $order, array $requested, DateTimeImmutable $declared, array $context ): array {
		$lines    = self::lines( $order );
		$selected = array();

		foreach ( $requested as $item_id => $qty ) {
			$item_id = absint( $item_id );
			$qty     = absint( $qty );
			if ( 0 === $qty ) {
				continue;
			}
			if ( ! isset( $lines[ $item_id ] ) ) {
				return array( 'ok' => false, 'error' => 'invalid_item' );
			}
			$line = $lines[ $item_id ];
			if ( 'hard' === $line['exclusion']['type'] ) {
				return array( 'ok' => false, 'error' => 'excluded_item' );
			}
			if ( $qty > $line['available'] ) {
				return array( 'ok' => false, 'error' => 'invalid_qty' );
			}
			$selected[ $item_id ] = $qty;
		}

		if ( ! $selected ) {
			return array( 'ok' => false, 'error' => 'nothing_selected' );
		}

		$initiated = null;
		if ( ! empty( $context['initiated_at_utc'] ) && is_string( $context['initiated_at_utc'] ) ) {
			try {
				$parsed_init = new DateTimeImmutable( $context['initiated_at_utc'], new DateTimeZone( 'UTC' ) );
				if ( $parsed_init->getTimestamp() <= $declared->getTimestamp() ) {
					$initiated = $parsed_init;
				}
			} catch ( \Exception $e ) {
				$initiated = null;
			}
		}

		$deadline = Deadline::for_order( $order, $selected, $declared, $initiated );

		$total_order_qty = 0;
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( $item instanceof WC_Order_Item_Product ) {
				$total_order_qty += (int) $item->get_quantity();
			}
		}

		$withdrawn_qty_this_request = 0;
		$items                      = array();
		foreach ( $selected as $item_id => $qty ) {
			$withdrawn_qty_this_request += $qty;
			$items[] = array(
				'item_id'      => $item_id,
				'product_id'   => $lines[ $item_id ]['product_id'] ?? 0,
				'variation_id' => $lines[ $item_id ]['variation_id'] ?? 0,
				'name'         => $lines[ $item_id ]['name'],
				'sku'          => $lines[ $item_id ]['sku'],
				'qty'          => $qty,
				'of'           => $lines[ $item_id ]['qty'],
				'line_total'   => $lines[ $item_id ]['total_html'] ?? '',
				'conditional'  => 'conditional' === $lines[ $item_id ]['exclusion']['type'] ? $lines[ $item_id ]['exclusion']['reason'] : '',
			);
		}

		$previously_withdrawn_total = array_sum( Request_Repository::withdrawn_quantities( $order->get_id() ) );
		$is_partial = ( ( $withdrawn_qty_this_request + $previously_withdrawn_total ) < $total_order_qty || count( $selected ) < count( $lines ) ) ? 1 : 0;

		$uuid   = wp_generate_uuid4();
		$status = false === $deadline['timely'] ? Request_Repository::STATUS_POSSIBLY_LATE : Request_Repository::STATUS_RECEIVED;
		$fmt    = 'Y-m-d H:i:s';

		$request_id = Request_Repository::insert(
			array(
				'uuid'            => $uuid,
				'order_id'        => $order->get_id(),
				'channel'         => (string) ( $context['channel'] ?? 'verified' ),
				'status'          => $status,
				'timely'          => null === $deadline['timely'] ? null : (int) $deadline['timely'],
				'is_partial'      => $is_partial,
				'declared_at_gmt' => $declared->format( $fmt ),
				'period_end_gmt'  => $deadline['period_end'] ? $deadline['period_end']->format( $fmt ) : null,
				'refund_due_gmt'  => $deadline['refund_due']->format( $fmt ),
				'items_json'      => (string) wp_json_encode( $items ),
				'customer_name'   => mb_substr( (string) ( $context['name'] ?? '' ), 0, 200 ),
				'customer_email'  => mb_substr( (string) ( $context['email'] ?? '' ), 0, 200 ),
				'order_reference' => (string) $order->get_order_number(),
			)
		);
		if ( ! $request_id ) {
			return array( 'ok' => false, 'error' => 'storage_failed' );
		}

		$head = Audit_Log::append(
			$request_id,
			'withdrawal_received',
			array(
				'uuid'              => $uuid,
				'order_id'          => $order->get_id(),
				'order_number'      => (string) $order->get_order_number(),
				'channel'           => (string) ( $context['channel'] ?? 'verified' ),
				'initiated_at_utc'  => $initiated ? $initiated->format( DATE_ATOM ) : $declared->format( DATE_ATOM ),
				'declared_at_utc'   => $declared->format( DATE_ATOM ),
				'items'             => $items,
				'submitted_name'    => (string) ( $context['name'] ?? '' ),
				'submitted_email'   => (string) ( $context['email'] ?? '' ),
				'receipt_recipient' => (string) $order->get_billing_email(),
				'ip'                => Request_Context::ip_for_storage(),
				'user_agent'        => Request_Context::user_agent(),
				'user_id'           => get_current_user_id(),
				'period_end_utc'    => $deadline['period_end'] ? $deadline['period_end']->format( DATE_ATOM ) : null,
				'period_basis'      => $deadline['basis'],
				'timely'            => $deadline['timely'],
				'is_partial'        => (bool) $is_partial,
				'refund_due_utc'    => $deadline['refund_due']->format( DATE_ATOM ),
				'plugin_version'    => ASAI_WD_VERSION,
			)
		);
		if ( null === $head ) {
			// The evidence record is mandatory; never acknowledge without it.
			Request_Repository::update( $request_id, array( 'status' => 'audit_failed' ) );
			return array( 'ok' => false, 'error' => 'storage_failed' );
		}

		self::annotate_order( $order, $uuid, $items, $declared, $deadline, $is_partial );

		/**
		 * Fires after a verified withdrawal is stored. Emails hook here.
		 *
		 * @param int      $request_id Request ID.
		 * @param WC_Order $order      Order.
		 */
		do_action( 'asai_wd_withdrawal_received', $request_id, $order );

		return array(
			'ok'         => true,
			'request_id' => $request_id,
			'uuid'       => $uuid,
			'declared'   => $declared,
			'items'      => $items,
			'is_partial' => (bool) $is_partial,
		);
	}

	/**
	 * Manual fallback: unverified free-text declaration. Recorded and sent to the
	 * merchant only — never emails an unverified address.
	 *
	 * @param array{name:string, email:string, order_reference:string, message:string} $data
	 * @return array{ok:bool, request_id?:int, uuid?:string, declared?:DateTimeImmutable}
	 */
	public static function submit_manual( array $data, DateTimeImmutable $declared ): array {
		$uuid       = wp_generate_uuid4();
		$request_id = Request_Repository::insert(
			array(
				'uuid'            => $uuid,
				'order_id'        => 0,
				'channel'         => 'manual',
				'status'          => Request_Repository::STATUS_MANUAL,
				'timely'          => null,
				'declared_at_gmt' => $declared->format( 'Y-m-d H:i:s' ),
				'period_end_gmt'  => null,
				'refund_due_gmt'  => Deadline::refund_due( $declared, Settings::int( 'refund_days', 1, 60 ) )->format( 'Y-m-d H:i:s' ),
				'items_json'      => '[]',
				'customer_name'   => $data['name'],
				'customer_email'  => $data['email'],
				'order_reference' => $data['order_reference'],
				'message'         => $data['message'],
			)
		);
		if ( ! $request_id ) {
			return array( 'ok' => false );
		}
		$head = Audit_Log::append(
			$request_id,
			'manual_declaration',
			array(
				'uuid'            => $uuid,
				'declared_at_utc' => $declared->format( DATE_ATOM ),
				'name'            => $data['name'],
				'email'           => $data['email'],
				'order_reference' => $data['order_reference'],
				'message'         => $data['message'],
				'ip'              => Request_Context::ip_for_storage(),
				'user_agent'      => Request_Context::user_agent(),
				'user_id'         => get_current_user_id(),
				'plugin_version'  => ASAI_WD_VERSION,
			)
		);
		if ( null === $head ) {
			Request_Repository::update( $request_id, array( 'status' => 'audit_failed' ) );
			return array( 'ok' => false );
		}

		/**
		 * Fires after a manual (unverified) declaration is stored.
		 *
		 * @param int $request_id Request ID.
		 */
		do_action( 'asai_wd_manual_received', $request_id );

		return array(
			'ok'         => true,
			'request_id' => $request_id,
			'uuid'       => $uuid,
			'declared'   => $declared,
		);
	}

	/**
	 * Mark a request resolved (admin action), recorded in the audit chain.
	 */
	public static function resolve( int $request_id, string $note ): bool {
		$ok = Request_Repository::update(
			$request_id,
			array(
				'status'          => Request_Repository::STATUS_RESOLVED,
				'resolved_at_gmt' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		if ( $ok ) {
			Audit_Log::append(
				$request_id,
				'resolved',
				array(
					'by_user' => get_current_user_id(),
					'note'    => mb_substr( $note, 0, 500 ),
				)
			);

			/**
			 * Fires after a withdrawal declaration is marked resolved and anchored to the audit chain.
			 *
			 * @param int    $request_id Withdrawal declaration ID.
			 * @param string $note       Staff resolution note.
			 */
			do_action( 'asai_wd_request_resolved', $request_id, $note );
		}
		return $ok;
	}

	/**
	 * Order note + meta via CRUD (HPOS-safe). Order status is intentionally untouched.
	 *
	 * @param array<int, array<string, mixed>> $items
	 * @param array<string, mixed>             $deadline
	 * @param int                              $is_partial
	 */
	private static function annotate_order( WC_Order $order, string $uuid, array $items, DateTimeImmutable $declared, array $deadline, int $is_partial ): void {
		$list = array();
		foreach ( $items as $item ) {
			$prod_str = '';
			if ( ! empty( $item['sku'] ) ) {
				$prod_str .= sprintf( ' [SKU: %s]', (string) $item['sku'] );
			}
			if ( ! empty( $item['line_total'] ) ) {
				$prod_str .= sprintf( ' (%s ref)', (string) $item['line_total'] );
			}
			$list[] = sprintf( '%d × %s%s', (int) $item['qty'], (string) $item['name'], $prod_str );
		}
		$local = $declared->setTimezone( wp_timezone() );
		$scope = $is_partial ? __( 'PARTIAL', 'asai-withdraw-eu' ) : __( 'FULL', 'asai-withdraw-eu' );

		$note = sprintf(
			/* translators: 1: scope (FULL/PARTIAL), 2: reference, 3: local time */
			__( 'ASAI WithdrawEU: Customer declared a %1$s statutory withdrawal (Ref: %2$s) at %3$s.', 'asai-withdraw-eu' ),
			$scope,
			$uuid,
			$local->format( 'Y-m-d H:i:s T' )
		);
		$note .= "\n\n" . __( 'Declared items:', 'asai-withdraw-eu' ) . "\n• " . implode( "\n• ", $list );
		if ( false === $deadline['timely'] ) {
			$note .= "\n\n" . __( 'Notice: Submitted outside the estimated statutory withdrawal window — review circumstances manually before deciding.', 'asai-withdraw-eu' );
		}
		$note .= "\n\n" . sprintf(
			/* translators: %s: date */
			__( 'Statutory refund deadline: %s (14 days from declaration receipt).', 'asai-withdraw-eu' ),
			$deadline['refund_due']->setTimezone( wp_timezone() )->format( 'Y-m-d' )
		);
		$note .= "\n\n" . __( 'Compliance Note: Under Art. 13(3) CRD, merchant may withhold reimbursement until goods are received and inspected. Zero order status mutation applied.', 'asai-withdraw-eu' );

		$order->update_meta_data( self::ORDER_META_STATUS, $is_partial ? 'partial_withdrawal' : 'full_withdrawal' );
		$order->update_meta_data( self::ORDER_META_LAST, $uuid );
		$order->save_meta_data();
		$order->add_order_note( $note, 0, false );
	}
}
