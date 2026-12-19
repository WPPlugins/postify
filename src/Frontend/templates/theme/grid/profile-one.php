<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Profile card: a round photo, the person's name and role, and a short bio.
 *
 * Offered for team members, staff and other people. The role comes from a
 * "position", "role" or "job_title" custom field, or the person's category.
 * Override it by copying it to yourtheme/postify/templates/theme/grid/profile-one.php.
 *
 * @package postify
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyCard;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds;

if (!defined('ABSPATH')) {
	die;
}

$card_image = PostifyCard::image($event, $options, $layout_preset);
$card_title = PostifyCard::title($event, $options);
$card_role  = PostifyPostKinds::person_role($event);
$card_text  = PostifyCard::text($event, $options, 18);

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
echo '<div class="postify-card__media">' . PostifyCard::linked(PostifyCard::img($card_image), $event, $options) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked() and img().
echo '<div class="postify-card__body">';
if ('' !== $card_title) {
	echo '<h3 class="postify-card__title">' . PostifyCard::linked(esc_html($card_title), $event, $options) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked().
}
if ('' !== $card_role) {
	echo '<div class="postify-card__role">' . esc_html($card_role) . '</div>';
}
if ('' !== $card_text) {
	echo '<div class="postify-card__text">' . $card_text . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in text().
}
echo PostifyCard::button($event, $options, 'postify-card__link', true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
echo '</div></div>';
