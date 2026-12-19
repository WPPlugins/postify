<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Image tile: the photo is the card, with the category and title over a
 * shade at its foot. Made for portfolios and galleries; suits any post type
 * with good images.
 *
 * Override it by copying it to yourtheme/postify/templates/theme/grid/tile-one.php.
 *
 * @package postify
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyCard;

if (!defined('ABSPATH')) {
	die;
}

$card_image = PostifyCard::image($event, $options, $layout_preset);
$card_title = PostifyCard::title($event, $options);
$card_term  = PostifyCard::term($event, $options);

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
echo '<div class="postify-card__media">' . PostifyCard::img($card_image); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in img().
echo '<div class="postify-card__body">';
if ('' !== $card_term) {
	echo '<span class="postify-card__eyebrow">' . esc_html(wp_strip_all_tags($card_term)) . '</span>';
}
if ('' !== $card_title) {
	echo '<h3 class="postify-card__title">' . esc_html($card_title) . '</h3>';
}
echo '</div>';
if ('none' !== (isset($options['postify_page_link_type']) ? $options['postify_page_link_type'] : '')) {
	echo PostifyCard::linked('', $event, $options, 'postify-card__cover', 'aria-label="' . esc_attr(wp_strip_all_tags(get_the_title($event))) . '"'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked().
}
echo '</div></div>';
