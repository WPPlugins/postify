<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Job board: a row per opening, with the company's logo (or initial), the
 * job title, company and location, the job type, when it was posted and a
 * button.
 *
 * Offered for jobs (WP Job Manager and similar). The company and location
 * come from WP Job Manager's fields or "company" and "location" custom
 * fields. Override it by copying it to
 * yourtheme/postify/templates/theme/minimal-list/job-one.php.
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
$card_job   = PostifyPostKinds::job_details($event);
$card_name  = '' !== $card_job['company'] ? $card_job['company'] : wp_strip_all_tags(get_the_title($event));

echo PostifyCard::open($event, $options, $item_wrapper_class, $theme_style_minimal_list, 'minimal_list'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in open().
echo '<div class="postify-card__logo">';
if ($card_image['has_image']) {
	echo PostifyCard::img($card_image); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in img().
} else {
	echo '<span aria-hidden="true">' . esc_html(function_exists('mb_substr') ? mb_substr($card_name, 0, 1) : substr($card_name, 0, 1)) . '</span>';
}
echo '</div><div class="postify-card__body">';
if ('' !== $card_title) {
	echo '<h3 class="postify-card__title">' . PostifyCard::linked(esc_html($card_title), $event, $options) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in linked().
}
$card_line = array();
if ('' !== $card_job['company']) {
	$card_line[] = '<span class="postify-card__company">' . esc_html($card_job['company']) . '</span>';
}
if ('' !== $card_job['location'] || $card_job['remote']) {
	$card_line[] = '<span><i class="icofont-location-pin" aria-hidden="true"></i>' . esc_html('' !== $card_job['location'] ? $card_job['location'] : __('Remote', 'postify')) . '</span>';
}
if ($card_line) {
	echo '<div class="postify-card__line">' . implode('', $card_line) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each part escaped above.
}
echo '</div><div class="postify-card__aside">';
if ('' !== $card_job['type']) {
	echo '<span class="postify-card__tag">' . esc_html($card_job['type']) . '</span>';
}
echo '<span class="postify-card__note">' . esc_html(
	sprintf(
		/* translators: %s: time since the job was posted, e.g. "3 days". */
		__('%s ago', 'postify'),
		human_time_diff((int) get_post_time('U', true, $event), time())
	)
) . '</span>';
echo PostifyCard::button($event, $options, 'postify-card__btn postify-card__btn--ghost'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
echo '</div></div>';
