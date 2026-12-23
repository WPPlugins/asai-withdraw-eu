<?php
/**
 * Matches guest-supplied credentials against a real order without leaking
 * which field was wrong or whether the order exists.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

use WC_Order;

defined( 'ABSPATH' ) || exit;

final class Order_Verifier {

	/**
	 * Verify order number + billing email + name.
	 *
	 * Always performs the same comparison work whether or not the order exists.
	 *
	 * @return WC_Order|null Matched, eligible order or null.
	 */
	public static function verify( string $order_number, string $email, string $name ): ?WC_Order {
		$order_number = self::normalize_order_number( $order_number );
		$email_in     = self::normalize_email( $email );
		$name_in      = self::normalize_name( $name );

		$order = null;
		if ( '' !== $order_number ) {
			$order = self::resolve_order( $order_number );
		}

		// Dummy values keep timing comparable when no order was found.
		$stored_email = $order ? self::normalize_email( $order->get_billing_email() ) : 'invalid@invalid.invalid';
		$names        = $order ? self::candidate_names( $order ) : array( 'invalid', 'invalid' );

		$email_ok = hash_equals( hash( 'sha256', $stored_email ), hash( 'sha256', $email_in ) );
		$name_ok  = false;
		foreach ( $names as $candidate ) {
			// Non-short-circuit OR so every candidate is compared.
			$name_ok = hash_equals( hash( 'sha256', $candidate ), hash( 'sha256', $name_in ) ) | $name_ok;
		}

		$valid = $order
			&& '' !== $email_in
			&& '' !== $name_in
			&& $email_ok
			&& (bool) $name_ok
			&& self::is_eligible( $order );

		return $valid ? $order : null;
	}

	/**
	 * Logged-in path: order must belong to the current user.
	 */
	public static function verify_owned( int $order_id, int $user_id ): ?WC_Order {
		if ( $order_id <= 0 || $user_id <= 0 ) {
			return null;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order || $order->get_customer_id() !== $user_id ) {
			return null;
		}
		return self::is_eligible( $order ) ? $order : null;
	}

	public static function is_eligible( WC_Order $order ): bool {
		if ( 'shop_order' !== $order->get_type() ) {
			return false;
		}
		return in_array( $order->get_status(), Settings::eligible_statuses(), true );
	}

	/**
	 * Recent eligible orders for a logged-in customer.
	 *
	 * @return WC_Order[]
	 */
	public static function orders_for_user( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return array();
		}
		$orders = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'status'      => array_map( static fn( $s ) => 'wc-' . $s, Settings::eligible_statuses() ),
				'limit'       => 25,
				'orderby'     => 'date',
				'order'       => 'DESC',
				'type'        => 'shop_order',
			)
		);
		return array_values( array_filter( $orders, static fn( $o ) => $o instanceof WC_Order ) );
	}

	private static function resolve_order( string $order_number ): ?WC_Order {
		/*
		 * Same filter WooCommerce's order-tracking shortcode uses, so sequential
		 * order number plugins map their public number to the internal ID.
		 */
		$order_id = apply_filters( 'woocommerce_shortcode_order_tracking_order_id', $order_number ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WooCommerce sequential order compatibility filter.
		/**
		 * Allow custom resolution of a public order number to an order ID.
		 *
		 * @param int|string $order_id     Resolved ID.
		 * @param string     $order_number Normalised number typed by customer.
		 */
		$order_id = absint( apply_filters( 'asai_wd_resolve_order_id', $order_id, $order_number ) );
		if ( ! $order_id ) {
			return null;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return null;
		}
		// Guard against plugins whose public number differs from the ID.
		if ( (string) $order->get_order_number() !== $order_number && (string) $order->get_id() !== $order_number ) {
			return null;
		}
		return $order;
	}

	/**
	 * @return string[] Normalised acceptable names: full billing name, last name.
	 */
	private static function candidate_names( WC_Order $order ): array {
		$first = (string) $order->get_billing_first_name();
		$last  = (string) $order->get_billing_last_name();
		return array_values(
			array_unique(
				array_filter(
					array(
						self::normalize_name( $first . ' ' . $last ),
						self::normalize_name( $last ),
						self::normalize_name( $last . ' ' . $first ),
					)
				)
			)
		);
	}

	public static function normalize_order_number( string $value ): string {
		$value = trim( $value );
		$value = ltrim( $value, "# \t" );
		if ( strlen( $value ) > 40 || ! preg_match( '/^[A-Za-z0-9\-_\/.]+$/', $value ) ) {
			return '';
		}
		return $value;
	}

	public static function normalize_email( string $value ): string {
		$value = strtolower( trim( $value ) );
		return ( strlen( $value ) <= 254 && is_email( $value ) ) ? $value : '';
	}

	/**
	 * Case/accent/whitespace-insensitive name normalisation.
	 */
	public static function normalize_name( string $value ): string {
		$value = trim( $value );
		if ( '' === $value || mb_strlen( $value ) > 200 ) {
			return '';
		}
		if ( class_exists( '\Normalizer' ) ) {
			$value = (string) \Normalizer::normalize( $value, \Normalizer::FORM_KC );
		}
		$value = remove_accents( $value );
		$value = mb_strtolower( $value, 'UTF-8' );
		$value = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value );
		return trim( (string) preg_replace( '/\s+/', ' ', (string) $value ) );
	}
}
