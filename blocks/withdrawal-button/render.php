<?php
/**
 * Server-side dynamic render for asai/withdrawal-button block.
 *
 * @package ASAI\WithdrawEU
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content.
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$asai_wd_label = isset( $attributes['label'] ) ? sanitize_text_field( $attributes['label'] ) : '';
$asai_wd_class = get_block_wrapper_attributes( array( 'class' => 'asai-wd-block-button-wrapper' ) );

$asai_wd_button_html = \ASAI\WithdrawEU\Frontend::button_html( $asai_wd_label, 'wp-block-button__link' );
if ( '' === $asai_wd_button_html ) {
	return;
}
?>
<div <?php echo $asai_wd_class; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php echo $asai_wd_button_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
