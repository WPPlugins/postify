<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Price list: a row per product, with a small photo, the name, rating and
 * category, the price and Add to Cart.
 *
 * Offered for products. Override it by copying it to
 * yourtheme/postify/templates/theme/minimal-list/product-one.php.
 *
 * @package postify
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyCard;

if (!defined('ABSPATH')) {
	die;
}

$card_image   = PostifyCard::image($event, $options, $layout_preset);
$card_title   = PostifyCard::title($event, $options);
$card_product = PostifyCard::product($event, $options);
$card_term    = PostifyCard::term($event, $options);

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style_minimal_list, 'minimal_list'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
echo PostifyCard::linked(PostifyCard::img($card_image), $event, $options, 'postify-card__thumb'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked() and img().
echo '<div class="postify-card__body">';
if ('' !== $card_title) {
	echo '<h3 class="postify-card__title">' . PostifyCard::linked(esc_html($card_title), $event, $options); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked().
	if ($card_product['sale'] && !$card_product['sold_out']) {
		echo ' <span class="postify-card__flag">' . esc_html__('Sale', 'postify') . '</span>';
	}
	echo '</h3>';
}
$card_line = array_filter(array('' !== $card_product['rating'] ? '<span class="postify-card__rating">' . $card_product['rating'] . '</span>' : '', '' !== $card_term ? '<span class="postify-card__eyebrow">' . $card_term . '</span>' : '', $card_product['sold_out'] ? '<span class="postify-card__note">' . esc_html__('Sold out', 'postify') . '</span>' : ''));
if ($card_line) {
	echo '<div class="postify-card__line">' . wp_kses_post(implode('', $card_line)) . '</div>';
}
echo '</div><div class="postify-card__aside">';
if ('' !== $card_product['price']) {
	echo '<span class="postify-card__price">' . wp_kses_post($card_product['price']) . '</span>';
}
echo '' !== $card_product['cart']
	? wp_kses($card_product['cart'], \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::allowed_html())
	: PostifyCard::button($event, $options, 'postify-card__btn postify-card__btn--ghost'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
echo '</div></div>';
