<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Shop card: a product's photo with its Sale or Sold out flag, category,
 * name, rating, price and Add to Cart.
 *
 * Offered for products (WooCommerce, Easy Digital Downloads). Override it by
 * copying it to yourtheme/postify/templates/theme/grid/product-one.php.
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

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
echo '<div class="postify-card__media">' . PostifyCard::linked(PostifyCard::img($card_image), $event, $options); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked() and img().
if ($card_product['sold_out']) {
	echo '<span class="postify-card__flag postify-card__flag--muted">' . esc_html__('Sold out', 'postify') . '</span>';
} elseif ($card_product['sale']) {
	echo '<span class="postify-card__flag">' . esc_html__('Sale', 'postify') . '</span>';
}
echo '</div><div class="postify-card__body">';
if ('' !== $card_term) {
	echo '<div class="postify-card__eyebrow">' . wp_kses_post($card_term) . '</div>';
}
if ('' !== $card_title) {
	echo '<h3 class="postify-card__title">' . PostifyCard::linked(esc_html($card_title), $event, $options) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked().
}
if ('' !== $card_product['rating']) {
	echo '<div class="postify-card__rating">' . wp_kses_post($card_product['rating']) . '</div>';
}
echo '<div class="postify-card__foot">';
if ('' !== $card_product['price']) {
	echo '<span class="postify-card__price">' . wp_kses_post($card_product['price']) . '</span>';
}
echo '' !== $card_product['cart']
	? wp_kses($card_product['cart'], \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::allowed_html())
	: PostifyCard::button($event, $options, 'postify-card__btn postify-card__btn--ghost'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
echo '</div></div></div>';
