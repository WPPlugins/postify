<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Poster: the event's photo fills the card, with the date pinned to the top
 * and the name, time and venue over the foot of the image.
 *
 * Offered for events. Override it by copying it to
 * yourtheme/postify/templates/theme/grid/event-two.php.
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
$card_start = PostifyPostKinds::event_start($event);
$card_venue = !isset($options['tec_show_venue']) || !empty($options['tec_show_venue']) ? PostifyPostKinds::event_venue($event) : '';

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
echo '<div class="postify-card__media">' . PostifyCard::img($card_image); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in img().
if ($card_start) {
	echo '<span class="postify-card__date"><span class="postify-card__month">' . esc_html(date_i18n('M', $card_start['time'])) . '</span><span class="postify-card__day">' . esc_html(date_i18n('j', $card_start['time'])) . '</span></span>';
}
echo '<div class="postify-card__body">';
if ('' !== $card_title) {
	echo '<h3 class="postify-card__title">' . esc_html($card_title) . '</h3>';
}
$card_details = array();
if ($card_start) {
	$card_details[] = '<span>' . ($card_start['all_day'] ? esc_html(date_i18n('D', $card_start['time']) . ' · ' . __('All day', 'postify')) : esc_html(date_i18n('D', $card_start['time']) . ' · ' . date_i18n(get_option('time_format'), $card_start['time']))) . '</span>';
}
if ('' !== $card_venue) {
	$card_details[] = '<span><i class="icofont-location-pin" aria-hidden="true"></i>' . esc_html($card_venue) . '</span>';
}
if ($card_details) {
	echo '<div class="postify-card__place">' . implode('<span class="postify-card__sep" aria-hidden="true"></span>', $card_details) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each part escaped above.
}
echo '</div>';
// The whole poster is the link; its text is the title, for screen readers.
if ('none' !== (isset($options['postify_page_link_type']) ? $options['postify_page_link_type'] : '')) {
	echo PostifyCard::linked('', $event, $options, 'postify-card__cover', 'aria-label="' . esc_attr(wp_strip_all_tags(get_the_title($event))) . '"'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked().
}
echo '</div></div>';
