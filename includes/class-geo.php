<?php
/**
 * EU Geolocation detection.
 * Determines if a visitor is from an EU member state to selectively surface the withdrawal button.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

use WC_Geolocation;

defined( 'ABSPATH' ) || exit;

final class Geo {

	/**
	 * ISO 3166-1 alpha-2 country codes for the 27 EU member states (+ EEA if applicable).
	 *
	 * @return string[]
	 */
	public static function eu_countries(): array {
		$eu = array(
			'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
			'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
			'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
			// EEA EFTA states that apply CRD / EU consumer protection
			'IS', 'LI', 'NO',
		);
		/**
		 * Filter the list of country codes considered eligible for the EU withdrawal button.
		 *
		 * @param string[] $eu Array of two-letter country codes.
		 */
		return (array) apply_filters( 'asai_wd_eu_countries', $eu );
	}

	/**
	 * Detect country of the current visitor, checking customer billing/shipping country first
	 * (for both logged-in accounts and guest WooCommerce sessions) before IP geolocation.
	 */
	public static function visitor_country(): string {
		$allowed = self::eu_countries();

		// 1. Check WooCommerce customer billing & shipping countries (guests with session cookies + logged-in users).
		// If either billing or shipping is in the EU/EEA, prefer that EU/EEA country so traveling EU residents remain eligible.
		if ( function_exists( 'WC' ) && isset( WC()->customer ) && WC()->customer ) {
			$billing  = strtoupper( sanitize_text_field( (string) WC()->customer->get_billing_country() ) );
			$shipping = strtoupper( sanitize_text_field( (string) WC()->customer->get_shipping_country() ) );
			if ( '' !== $billing && in_array( $billing, $allowed, true ) ) {
				return $billing;
			}
			if ( '' !== $shipping && in_array( $shipping, $allowed, true ) ) {
				return $shipping;
			}
			if ( is_user_logged_in() && '' !== $billing ) {
				return $billing;
			}
		}

		// 2. Use WooCommerce native IP geolocation.
		if ( class_exists( 'WC_Geolocation' ) ) {
			$geo = WC_Geolocation::geolocate_ip( Request_Context::ip(), true, false );
			if ( ! empty( $geo['country'] ) ) {
				return strtoupper( sanitize_text_field( (string) $geo['country'] ) );
			}
		}

		// Fallback default country.
		if ( function_exists( 'wc_get_base_location' ) ) {
			$base = wc_get_base_location();
			return strtoupper( (string) ( $base['country'] ?? 'DE' ) );
		}

		return 'DE';
	}

	/**
	 * Check if the current visitor should see the EU withdrawal triggers.
	 */
	public static function is_visitor_eligible(): bool {
		// Store administrators and shop managers testing their site must always see the button.
		if ( function_exists( 'current_user_can' ) && current_user_can( 'manage_woocommerce' ) ) {
			return true;
		}

		if ( ! Settings::bool( 'geo_target' ) ) {
			return true; // Geo-targeting disabled: show to all visitors.
		}

		$country = self::visitor_country();
		$allowed = self::eu_countries();

		$eligible = in_array( $country, $allowed, true );

		/**
		 * Filter whether visitor is eligible based on geo-detection.
		 *
		 * @param bool   $eligible
		 * @param string $country
		 */
		return (bool) apply_filters( 'asai_wd_is_visitor_eligible', $eligible, $country );
	}
}
