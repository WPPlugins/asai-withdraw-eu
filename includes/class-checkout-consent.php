<?php
/**
 * Checkout consent for immediate supply of digital content (Art. 16(m) CRD).
 * Compatible with both classic checkout and WooCommerce Blocks checkout.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

use WC_Order;

defined( 'ABSPATH' ) || exit;

final class Checkout_Consent {

	public const FIELD_ID = 'asai_wd_digital_waiver';

	public static function register(): void {
		if ( ! Settings::bool( 'digital_waiver' ) ) {
			return;
		}

		// Classic checkout hooks
		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'render_classic_checkbox' ), 9 );
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate_classic_checkbox' ) );
		add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'save_classic_consent' ) );

		// WooCommerce Blocks Checkout (Additional Fields API)
		add_action( 'woocommerce_init', array( __CLASS__, 'register_block_checkout_fields' ) );
		add_action( 'woocommerce_set_additional_field_value', array( __CLASS__, 'save_block_consent' ), 10, 4 );
	}

	/**
	 * Check if cart contains downloadable / digital items requiring waiver.
	 */
	public static function cart_has_digital(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'] ?? null;
			if ( $product instanceof \WC_Product && $product->is_downloadable() ) {
				return true;
			}
		}
		return false;
	}

	public static function waiver_label(): string {
		return __( 'I agree to the immediate performance of the contract for digital content and acknowledge that I lose my statutory right of withdrawal once download or streaming begins.', 'asai-withdraw-eu' );
	}

	/* ---------------------------------------------------------------------
	 * Classic Checkout.
	 * ------------------------------------------------------------------- */

	public static function render_classic_checkbox(): void {
		if ( ! self::cart_has_digital() ) {
			return;
		}
		wp_nonce_field( 'asai_wd_checkout_consent', 'asai_wd_checkout_consent_nonce' );
		woocommerce_form_field(
			self::FIELD_ID,
			array(
				'type'        => 'checkbox',
				'class'       => array( 'form-row-wide', 'asai-wd-waiver-row' ),
				'label_class' => array( 'woocommerce-form__label', 'woocommerce-form__label-for-checkbox', 'checkbox' ),
				'input_class' => array( 'woocommerce-form__input', 'woocommerce-form__input-checkbox', 'input-checkbox' ),
				'required'    => true,
				'label'       => '&nbsp;' . esc_html( self::waiver_label() ),
			),
			WC()->checkout()->get_value( self::FIELD_ID )
		);
	}

	public static function validate_classic_checkbox(): void {
		if ( ! self::cart_has_digital() ) {
			return;
		}
		if (
			! isset( $_POST['asai_wd_checkout_consent_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['asai_wd_checkout_consent_nonce'] ) ), 'asai_wd_checkout_consent' )
		) {
			wc_add_notice( __( 'Your checkout session expired. Please refresh the page and try again.', 'asai-withdraw-eu' ), 'error' );
			return;
		}
		if ( empty( $_POST[ self::FIELD_ID ] ) ) {
			wc_add_notice( __( 'Please confirm agreement to immediate delivery of digital content to proceed.', 'asai-withdraw-eu' ), 'error' );
		}
	}

	public static function save_classic_consent( WC_Order $order ): void {
		if (
			! isset( $_POST['asai_wd_checkout_consent_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['asai_wd_checkout_consent_nonce'] ) ), 'asai_wd_checkout_consent' )
		) {
			return;
		}
		if ( ! empty( $_POST[ self::FIELD_ID ] ) ) {
			$order->update_meta_data( Exclusions::ORDER_WAIVER_META, gmdate( 'Y-m-d H:i:s' ) );
			$order->save_meta_data();
		}
	}

	/* ---------------------------------------------------------------------
	 * Blocks Checkout (WooCommerce 8.9+ / Blocks).
	 * ------------------------------------------------------------------- */

	public static function register_block_checkout_fields(): void {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'       => 'asai_wd/' . self::FIELD_ID,
				'label'    => self::waiver_label(),
				'location' => 'order',
				'type'     => 'checkbox',
				'required' => false, // Dynamically evaluated or required when digital
			)
		);
	}

	/**
	 * @param string   $field_key Field ID.
	 * @param mixed    $value     Submitted value.
	 * @param string   $group     Group.
	 * @param WC_Order $order     Order.
	 */
	public static function save_block_consent( string $field_key, $value, string $group, WC_Order $order ): void {
		if ( 'asai_wd/' . self::FIELD_ID === $field_key && ! empty( $value ) ) {
			$order->update_meta_data( Exclusions::ORDER_WAIVER_META, gmdate( 'Y-m-d H:i:s' ) );
			$order->save_meta_data();
		}
	}
}
