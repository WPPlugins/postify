<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Event schedule: a row per event under the day it happens, with its time,
 * venue and a button.
 *
 * Offered for events. Override it by copying it to
 * yourtheme/postify/templates/theme/minimal-list/event-one.php.
 *
 * @package postify
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyCard;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds;

if (!defined('ABSPATH')) {
	die;
}

$card_title = PostifyCard::title($event, $options);
$card_start = PostifyPostKinds::event_start($event);
$card_venue = !isset($options['tec_show_venue']) || !empty($options['tec_show_venue']) ? PostifyPostKinds::event_venue($event) : '';

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style_minimal_list, 'minimal_list'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
if ($card_start) {
	echo '<div class="postify-card__leaf"><span class="postify-card__month">' . esc_html(date_i18n('M', $card_start['time'])) . '</span><span class="postify-card__day">' . esc_html(date_i18n('j', $card_start['time'])) . '</span><span class="postify-card__weekday">' . esc_html(date_i18n('D', $card_start['time'])) . '</span></div>';
}
echo '<div class="postify-card__body">';
if ('' !== $card_title) {
	echo '<h3 class="postify-card__title">' . PostifyCard::linked(esc_html($card_title), $event, $options) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked().
}
$card_line = array();
if ($card_start) {
	$card_line[] = '<span><i class="icofont-clock-time" aria-hidden="true"></i>' . ($card_start['all_day'] ? esc_html__('All day', 'postify') : esc_html(date_i18n(get_option('time_format'), $card_start['time']))) . '</span>';
}
if ('' !== $card_venue) {
	$card_line[] = '<span><i class="icofont-location-pin" aria-hidden="true"></i>' . esc_html($card_venue) . '</span>';
}
if ($card_line) {
	echo '<div class="postify-card__line">' . implode('', $card_line) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each part escaped above.
}
echo '</div><div class="postify-card__aside">' . PostifyCard::button($event, $options, 'postify-card__btn postify-card__btn--ghost') . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
echo '</div>';
