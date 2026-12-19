<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Ticket: an event's photo, then a calendar leaf with the day it happens,
 * its time, name and venue, and a tear-off line above the button.
 *
 * Offered for events (The Events Calendar, Events Manager, Modern Events
 * Calendar and others). Override it by copying it to
 * yourtheme/postify/templates/theme/grid/event-one.php.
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
$card_term  = PostifyCard::term($event, $options);
$card_text  = PostifyCard::text($event, $options, 16);

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style, 'grid'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
echo '<div class="postify-card__media">' . PostifyCard::linked(PostifyCard::img($card_image), $event, $options) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked() and img().
echo '<div class="postify-card__body">';
if ($card_start) {
	echo '<div class="postify-card__when"><span class="postify-card__leaf"><span class="postify-card__day">' . esc_html(date_i18n('j', $card_start['time'])) . '</span><span class="postify-card__month">' . esc_html(date_i18n('M', $card_start['time'])) . '</span></span>';
	echo '<span class="postify-card__time"><strong>' . esc_html(date_i18n('l', $card_start['time'])) . '</strong>' . ($card_start['all_day'] ? esc_html__('All day', 'postify') : esc_html(date_i18n(get_option('time_format'), $card_start['time']))) . '</span></div>';
}
if ('' !== $card_title) {
	echo '<h3 class="postify-card__title">' . PostifyCard::linked(esc_html($card_title), $event, $options) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked().
}
if ('' !== $card_venue) {
	echo '<div class="postify-card__place"><i class="icofont-location-pin" aria-hidden="true"></i>' . esc_html($card_venue) . '</div>';
}
if ('' !== $card_text) {
	echo '<div class="postify-card__text">' . $card_text . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in text().
}
$card_button = PostifyCard::button($event, $options, 'postify-card__link', true);
if ('' !== $card_term || '' !== $card_button) {
	echo '<div class="postify-card__foot postify-card__foot--stub"><span class="postify-card__tag">' . wp_kses_post($card_term) . '</span>' . $card_button . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
}
echo '</div></div>';
