<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Theme One
 *
 * This template can be overridden by copying it to yourtheme/postify/templates/theme/minimal-list/theme-one.php
 *
 * @link       https://themeatelier.net/
 * @since      2.1.11
 * @version    2.1.11
 *
 * @package    postify
 * @subpackage postify/Frontend/templates
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

$list_content_postion = !empty($options['list_template']) ? $options['list_template'] : 'left_thumb';
$event_thumb_left_meta = !empty($options['event_thumb_left_meta']) ? $options['event_thumb_left_meta'] : 'date';
$event_thumb_right_meta = !empty($options['event_thumb_right_meta']) ? $options['event_thumb_right_meta'] : 'taxonomy';
$content_element = !empty($options['content_element']) ? $options['content_element'] : '';
$event_price_position = !empty($options['event_price_position']) ? $options['event_price_position'] : 'right_side';
$event_thumb_left_meta_position = !empty($options['event_thumb_left_meta_position']) ? $options['event_thumb_left_meta_position'] : 'top_left';
$event_thumb_right_meta_position = !empty($options['event_thumb_right_meta_position']) ? $options['event_thumb_right_meta_position'] : 'top_right';
$event_thumb_meta_taxonomy_left = isset($options['event_thumb_meta_taxonomy_left']) ? $options['event_thumb_meta_taxonomy_left'] : '';
$event_thumb_meta_taxonomy_right = isset($options['event_thumb_meta_taxonomy_right']) ? $options['event_thumb_meta_taxonomy_right'] : '';
$g_options = get_option('ta_postify_options');
$pre_made_theme_color_scheme = isset($g_options['pre_made_theme_color_scheme']) ? $g_options['pre_made_theme_color_scheme'] : array();
$featured = isset($pre_made_theme_color_scheme['featured']) ? $pre_made_theme_color_scheme['featured'] : '#222222';
$non_featured = isset($pre_made_theme_color_scheme['non_featured']) ? $pre_made_theme_color_scheme['non_featured'] : '#222222';

$event_thumb_meta_color = isset($options['event_thumb_meta_color']) ? $options['event_thumb_meta_color'] : array();
$featured = !empty($event_thumb_meta_color['featured']) ? $event_thumb_meta_color['featured'] : $featured;
$non_featured = !empty($event_thumb_meta_color['non_featured']) ? $event_thumb_meta_color['non_featured'] : $non_featured;
$content_alignment = isset($options['content_alignment']) ? $options['content_alignment'] : 'left';

$event_title = get_the_title($event->ID);
$event_title_display      = isset($options['event_title_display']) ? $options['event_title_display'] : true;
$event_title_limit      = isset($options['template_title_limit']) ? $options['template_title_limit'] : '';
$event_title_limit_limit      = isset($event_title_limit['all']) ? $event_title_limit['all'] : '';
$event_title_limit_unit      = isset($event_title_limit['unit']) ? $event_title_limit['unit'] : 'words';
if ($event_title_limit_limit > 0) {
    $event_title_limit_after = apply_filters('postify_event_title_limit_after', '...');
    // Limit event title by words.
    if ('words' === $event_title_limit_unit) {
        $event_title = wp_trim_words(get_the_title($event->ID), (int) $event_title_limit_limit, $event_title_limit_after);
    } elseif ('characters' === $event_title_limit_unit) { // Limit event title by characters.
        $event_title = wp_html_excerpt(get_the_title($event->ID), $event_title_limit_limit, $event_title_limit_after);
    } else { // Limit event title by lines. It is done with custom css.
        $event_title = get_the_title($event->ID);
    }
} else {
    $event_title = get_the_title($event->ID);
}

$event_link = PostifyFunctions::postify_event_link($event, $options);
$event_price = PostifyFunctions::postify_comment_count($event);

$postify_page_link_type = isset($options['postify_page_link_type']) ? $options['postify_page_link_type'] : 'single_page';
// Honours the view's Detail Page settings: popup / none / link with Target and Nofollow.
$link_attr = PostifyFunctions::postify_premade_link_attr($event, $options);

echo '<div style="--featured: ' . esc_attr($featured) . '; --non_featured: ' . esc_attr($non_featured) . ';  --content_alignment: ' . esc_attr($content_alignment) . ';" class="' . esc_attr($item_wrapper_class . ' ' . $theme_style_minimal_list . ' content_' . $content_alignment . ' ' . $list_content_postion) . '" data-id="' . esc_attr($event->ID) . '">';

// An event is listed under the day it happens.
$day = \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::card_date($event, 'd');
$month = \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::card_date($event, 'M');
$weekday = \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::card_date($event, 'l');
$year = \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::card_date($event, 'Y');
echo '<div class="theme_three_meta_wrapper"><span class="meta_wrapper">
        <span class="day">' . esc_html($day) . '</span>
        <span class="weekday_wrap">
        <span class="weekday">' . esc_html($weekday) . '</span>
        <span class="month">' . esc_html($month . ' ' . $year) . '</span>
        </span>
    </span>';
// The day / weekday / month block is the date; underneath it show the
// category (when "Post Category" is on) rather than the same date again.
$event_category_display = isset($options['event_category_display']) ? $options['event_category_display'] : true;
if ($event_category_display) {
    ob_start();
    PostifyFunctions::category($event);
    echo wp_kses_post(apply_filters('postify_thumb_after_taxonomy', ob_get_clean()));
}
echo '</div><div class="event__wrapper">';
if ($event_title_display) {
    echo '<div class="event__title"><h2><a ' . wp_kses_post($link_attr) . '>' . wp_kses_post($event_title) . '</a></h2></div>';
}
echo wp_kses(\ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::card_details($event, $options), \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::allowed_html());
echo '</div></div>';
