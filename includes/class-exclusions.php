<?php
/**
 * Art. 16 CRD exclusions: product/category flags and per-line evaluation.
 *
 * Two kinds:
 *  - "hard"        => item is shown but cannot be selected (e.g. personalised goods);
 *  - "conditional" => item can be selected but the customer is told the condition
 *                     (e.g. sealed hygiene goods are only excluded if unsealed after
 *                     delivery — the merchant cannot know that at submission time).
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

use WC_Order;
use WC_Order_Item_Product;
use WC_Product;

defined( 'ABSPATH' ) || exit;

final class Exclusions {

	public const META_REASON = '_asai_wd_exclusion';
	public const ORDER_WAIVER_META = '_asai_wd_digital_waiver';

	/**
	 * @return array<string, array{label: string, type: string, notice: string}>
	 */
	public static function reasons(): array {
		return array(
			'personalised'   => array(
				'label'  => __( 'Made to specification / personalised (Art. 16(c))', 'asai-withdraw-eu' ),
				'type'   => 'hard',
				'notice' => __( 'Personalised or made-to-order items cannot be withdrawn.', 'asai-withdraw-eu' ),
			),
			'perishable'     => array(
				'label'  => __( 'Perishable / rapidly expiring (Art. 16(d))', 'asai-withdraw-eu' ),
				'type'   => 'hard',
				'notice' => __( 'Perishable items cannot be withdrawn.', 'asai-withdraw-eu' ),
			),
			'sealed_hygiene' => array(
				'label'  => __( 'Sealed for health/hygiene — excluded only if unsealed (Art. 16(e))', 'asai-withdraw-eu' ),
				'type'   => 'conditional',
				'notice' => __( 'This item can only be withdrawn if its seal has not been broken after delivery.', 'asai-withdraw-eu' ),
			),
			'sealed_media'   => array(
				'label'  => __( 'Sealed audio/video/software — excluded only if unsealed (Art. 16(i))', 'asai-withdraw-eu' ),
				'type'   => 'conditional',
				'notice' => __( 'This item can only be withdrawn if its seal has not been broken after delivery.', 'asai-withdraw-eu' ),
			),
			'press'          => array(
				'label'  => __( 'Newspaper / periodical (Art. 16(j))', 'asai-withdraw-eu' ),
				'type'   => 'hard',
				'notice' => __( 'Newspapers and periodicals cannot be withdrawn.', 'asai-withdraw-eu' ),
			),
			'dated_leisure'  => array(
				'label'  => __( 'Leisure service for a specific date (Art. 16(l))', 'asai-withdraw-eu' ),
				'type'   => 'hard',
				'notice' => __( 'Services booked for a specific date or period cannot be withdrawn.', 'asai-withdraw-eu' ),
			),
		);
	}

	/**
	 * Evaluate a single order line.
	 *
	 * @return array{type: string, reason: string, notice: string} type = none|hard|conditional
	 */
	public static function evaluate( WC_Order $order, WC_Order_Item_Product $item ): array {
		$none    = array( 'type' => 'none', 'reason' => '', 'notice' => '' );
		$product = $item->get_product();

		$result = $none;
		if ( $product instanceof WC_Product ) {
			$reason = self::reason_for_product( $product );
			$all    = self::reasons();
			if ( $reason && isset( $all[ $reason ] ) ) {
				$result = array(
					'type'   => $all[ $reason ]['type'],
					'reason' => $reason,
					'notice' => $all[ $reason ]['notice'],
				);
			} elseif ( $product->is_downloadable() && $order->get_meta( self::ORDER_WAIVER_META ) ) {
				// Express consent + acknowledgement captured at checkout (Art. 16(m)).
				$result = array(
					'type'   => 'hard',
					'reason' => 'digital_waiver',
					'notice' => __( 'You agreed at checkout to immediate supply of this digital content and acknowledged losing your right of withdrawal.', 'asai-withdraw-eu' ),
				);
			}
		}

		/**
		 * Filter an item's exclusion evaluation.
		 *
		 * @param array                 $result Evaluation.
		 * @param WC_Order_Item_Product $item   Line item.
		 * @param WC_Order              $order  Order.
		 */
		$result = apply_filters( 'asai_wd_item_exclusion', $result, $item, $order );
		return is_array( $result ) && isset( $result['type'] ) ? $result + $none : $none;
	}

	/**
	 * Product-level flag wins; otherwise the first flagged category. Variations inherit from parent.
	 */
	public static function reason_for_product( WC_Product $product ): string {
		$reason = (string) $product->get_meta( self::META_REASON );
		if ( '' === $reason && $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent ) {
				$reason  = (string) $parent->get_meta( self::META_REASON );
				$product = $parent;
			}
		}
		if ( '' === $reason ) {
			foreach ( $product->get_category_ids() as $term_id ) {
				$term_reason = (string) get_term_meta( $term_id, self::META_REASON, true );
				if ( '' !== $term_reason ) {
					$reason = $term_reason;
					break;
				}
			}
		}
		return array_key_exists( $reason, self::reasons() ) ? $reason : '';
	}

	/* ---------------------------------------------------------------------
	 * Admin UI: product + category fields.
	 * ------------------------------------------------------------------- */

	public static function register_admin_hooks(): void {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product_field' ) );
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'category_add_field' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'category_edit_field' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'save_category_field' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'save_category_field' ) );
	}

	private static function options(): array {
		$opts = array( '' => __( '— Withdrawable (default) —', 'asai-withdraw-eu' ) );
		foreach ( self::reasons() as $key => $r ) {
			$opts[ $key ] = $r['label'];
		}
		return $opts;
	}

	public static function product_field(): void {
		echo '<div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'          => self::META_REASON,
				'label'       => __( 'Withdrawal exclusion', 'asai-withdraw-eu' ),
				'options'     => self::options(),
				'desc_tip'    => true,
				'description' => __( 'Exclude this product from the EU withdrawal flow. Only use where an Art. 16 CRD exception genuinely applies.', 'asai-withdraw-eu' ),
			)
		);
		wp_nonce_field( 'asai_wd_product_exclusion', 'asai_wd_product_exclusion_nonce' );
		echo '</div>';
	}

	public static function save_product_field( WC_Product $product ): void {
		// WooCommerce already verified its own nonce + capability; we double-check ours.
		if ( ! isset( $_POST['asai_wd_product_exclusion_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['asai_wd_product_exclusion_nonce'] ) ), 'asai_wd_product_exclusion' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}
		$reason = isset( $_POST[ self::META_REASON ] ) ? sanitize_key( wp_unslash( $_POST[ self::META_REASON ] ) ) : '';
		if ( '' === $reason || ! array_key_exists( $reason, self::reasons() ) ) {
			$product->delete_meta_data( self::META_REASON );
		} else {
			$product->update_meta_data( self::META_REASON, $reason );
		}
	}

	public static function category_add_field(): void {
		wp_nonce_field( 'asai_wd_cat_exclusion', 'asai_wd_cat_exclusion_nonce' );
		$tip = function_exists( 'wc_help_tip' ) ? wc_help_tip( __( 'Exclude all products in this category from the EU withdrawal flow under an Article 16 CRD statutory exemption. Individual product settings override this value.', 'asai-withdraw-eu' ) ) : '';
		echo '<div class="form-field"><label for="asai_wd_exclusion">' . esc_html__( 'Withdrawal exclusion', 'asai-withdraw-eu' ) . ' ' . wp_kses_post( $tip ) . '</label>';
		self::render_select( '' );
		echo '<p>' . esc_html__( 'Applies to all products in this category unless overridden on the product.', 'asai-withdraw-eu' ) . '</p></div>';
	}

	public static function category_edit_field( \WP_Term $term ): void {
		$current = (string) get_term_meta( $term->term_id, self::META_REASON, true );
		$tip     = function_exists( 'wc_help_tip' ) ? wc_help_tip( __( 'Exclude all products in this category from the EU withdrawal flow under an Article 16 CRD statutory exemption. Individual product settings override this value.', 'asai-withdraw-eu' ) ) : '';
		echo '<tr class="form-field"><th scope="row"><label for="asai_wd_exclusion">' . esc_html__( 'Withdrawal exclusion', 'asai-withdraw-eu' ) . ' ' . wp_kses_post( $tip ) . '</label></th><td>';
		wp_nonce_field( 'asai_wd_cat_exclusion', 'asai_wd_cat_exclusion_nonce' );
		self::render_select( $current );
		echo '<p class="description">' . esc_html__( 'Applies to all products in this category unless overridden on the product.', 'asai-withdraw-eu' ) . '</p>';
		echo '</td></tr>';
	}

	private static function render_select( string $current ): void {
		echo '<select name="asai_wd_exclusion" id="asai_wd_exclusion">';
		foreach ( self::options() as $key => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	public static function save_category_field( int $term_id ): void {
		if ( ! isset( $_POST['asai_wd_cat_exclusion_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['asai_wd_cat_exclusion_nonce'] ) ), 'asai_wd_cat_exclusion' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		$reason = isset( $_POST['asai_wd_exclusion'] ) ? sanitize_key( wp_unslash( $_POST['asai_wd_exclusion'] ) ) : '';
		if ( '' === $reason || ! array_key_exists( $reason, self::reasons() ) ) {
			delete_term_meta( $term_id, self::META_REASON );
		} else {
			update_term_meta( $term_id, self::META_REASON, $reason );
		}
	}
}
