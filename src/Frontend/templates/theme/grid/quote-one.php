<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Quote card: the testimonial's words first, then who said it, with their
 * photo, role or company, and a star rating when it has one.
 *
 * Offered for testimonials and reviews. The text is the testimonial's
 * content; the title is the person's name; a "rating" custom field from 1 to
 * 5 adds stars. Override it by copying it to
 * yourtheme/postify/templates/theme/grid/quote-one.php.
 *
 * @package postify
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyCard;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds;

if (!defined('ABSPATH')) {
	die;
}

$card_image  = PostifyCard::image($event, $options, $layout_preset);
$card_title  = PostifyCard::title($event, $options);
$card_role   = PostifyPostKinds::person_role($event);
$card_text   = PostifyCard::text($event, $options, 40);
$card_rating = (float) get_post_meta($event->ID, 'rating', true);
$card_rating = $card_rating ? $card_rating : (float) get_post_meta($event->ID, '_rating', true);

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
echo '<figure class="postify-card__body">';
if ($card_rating > 0 && $card_rating <= 5) {
	$card_stars = (int) round($card_rating);
	/* translators: %s: rating out of 5. */
	echo '<div class="postify-card__stars" role="img" aria-label="' . esc_attr(sprintf(__('Rated %s out of 5', 'postify'), number_format_i18n($card_rating, 1))) . '">' . esc_html(str_repeat('★', $card_stars) . str_repeat('☆', 5 - $card_stars)) . '</div>';
}
if ('' !== $card_text) {
	echo '<blockquote class="postify-card__quote">' . $card_text . '</blockquote>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in text().
}
echo '<figcaption class="postify-card__who">';
if ($card_image['has_image']) {
	echo PostifyCard::img($card_image, 'postify-card__avatar'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in img().
}
echo '<span><strong class="postify-card__title">' . esc_html($card_title) . '</strong>';
if ('' !== $card_role) {
	echo '<span class="postify-card__role">' . esc_html($card_role) . '</span>';
}
echo '</span></figcaption></figure></div>';
