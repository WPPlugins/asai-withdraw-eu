<?php
/**
 * Withdrawal deadline maths.
 *
 * Three distinct dates are tracked (Art. 9, 11, 13 CRD):
 *  - period end: 14 days from delivery (goods) or contract conclusion (services/digital);
 *  - timeliness: judged against the *declaration* timestamp, not processing time;
 *  - refund due: 14 days from receipt of the declaration.
 *
 * WooCommerce has no delivery date, so the period is estimated conservatively
 * (in the consumer's favour). The result is only ever used to *flag*, never block.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

use DateTimeImmutable;
use DateTimeZone;
use WC_Order;

defined( 'ABSPATH' ) || exit;

final class Deadline {

	/**
	 * @param WC_Order               $order     Order.
	 * @param array<int, int>        $items     item_id => qty selected.
	 * @param DateTimeImmutable      $declared  Confirmation timestamp (UTC).
	 * @param DateTimeImmutable|null $initiated Optional Step 1 initiation timestamp (protects consumers against magic-link mail delivery delays near midnight on Day 14).
	 * @return array{period_end: ?DateTimeImmutable, timely: ?bool, refund_due: DateTimeImmutable, basis: string}
	 */
	public static function for_order( WC_Order $order, array $items, DateTimeImmutable $declared, ?DateTimeImmutable $initiated = null ): array {
		$tz      = wp_timezone();
		$days    = Settings::int( 'period_days', 14, 366 );
		$has_goods    = false;
		$has_services = false;

		foreach ( array_keys( $items ) as $item_id ) {
			$item = $order->get_item( $item_id );
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			if ( $product && $product->is_virtual() ) {
				$has_services = true;
			} else {
				$has_goods = true; // Unknown/deleted products are treated as goods (longer period).
			}
		}

		$ends  = array();
		$basis = array();

		if ( $has_services ) {
			$concluded = $order->get_date_paid() ?: $order->get_date_created();
			if ( $concluded ) {
				$ends[]  = self::period_end( self::to_immutable( $concluded ), $days, $tz );
				$basis[] = 'contract_conclusion';
			}
		}

		if ( $has_goods ) {
			$delivery = self::estimated_delivery( $order );
			if ( null === $delivery ) {
				// Not yet delivered: the period has not started, so any declaration is timely.
				$basis[] = 'not_yet_delivered';
			} else {
				$ends[]  = self::period_end( $delivery, $days, $tz );
				$basis[] = 'estimated_delivery';
			}
		}

		$period_end      = $ends ? min( $ends ) : null;
		$timeliness_time = ( $initiated instanceof DateTimeImmutable && $initiated->getTimestamp() < $declared->getTimestamp() ) ? $initiated : $declared;
		$timely          = null === $period_end ? ( $basis ? true : null ) : self::is_timely( $timeliness_time, $period_end );

		return array(
			'period_end' => $period_end,
			'timely'     => $timely,
			'refund_due' => self::refund_due( $declared, Settings::int( 'refund_days', 1, 60 ) ),
			'basis'      => implode( '+', $basis ),
		);
	}

	/**
	 * Estimated delivery: completion date + configurable buffer, overridable by
	 * shipment-tracking integrations via filter.
	 */
	public static function estimated_delivery( WC_Order $order ): ?DateTimeImmutable {
		$estimate = null;
		$done     = $order->get_date_completed();
		if ( $done && 'completed' === $order->get_status() ) {
			$buffer   = Settings::int( 'delivery_buffer_days', 0, 60 );
			$estimate = self::to_immutable( $done )->modify( '+' . $buffer . ' days' );
		}
		/**
		 * Provide an actual delivery date (e.g. from a carrier tracking plugin).
		 *
		 * @param DateTimeImmutable|null $estimate Estimated delivery or null if not delivered.
		 * @param WC_Order               $order    Order.
		 */
		$filtered = apply_filters( 'asai_wd_delivery_date', $estimate, $order );
		return $filtered instanceof DateTimeImmutable ? $filtered : null;
	}

	/**
	 * Period ends at the end of the Nth calendar day after the start (store time zone).
	 * The day of the triggering event is not counted (Reg. 1182/71 Art. 3(1)).
	 */
	public static function period_end( DateTimeImmutable $start, int $days, DateTimeZone $tz ): DateTimeImmutable {
		$local = $start->setTimezone( $tz )->setTime( 0, 0, 0 )->modify( '+' . $days . ' days' )->setTime( 23, 59, 59 );
		return $local->setTimezone( new DateTimeZone( 'UTC' ) );
	}

	public static function is_timely( DateTimeImmutable $declared, DateTimeImmutable $period_end ): bool {
		return $declared->getTimestamp() <= $period_end->getTimestamp();
	}

	public static function refund_due( DateTimeImmutable $declared, int $days ): DateTimeImmutable {
		return $declared->setTimezone( new DateTimeZone( 'UTC' ) )->modify( '+' . $days . ' days' );
	}

	private static function to_immutable( \DateTimeInterface $dt ): DateTimeImmutable {
		return DateTimeImmutable::createFromInterface( $dt )->setTimezone( new DateTimeZone( 'UTC' ) );
	}
}
