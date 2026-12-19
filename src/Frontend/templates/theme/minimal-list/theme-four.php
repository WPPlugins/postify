<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Theme Four
 *
 * Table-style rows: event type label, title with a short description, date and a register link.
 *
 * This template can be overridden by copying it to yourtheme/postify/templates/theme/minimal-list/theme-four.php
 *
 * @link       https://themeatelier.net/
 * @since      2.5.2
 * @version    2.5.2
 *
 * @package    postify
 * @subpackage postify/Frontend/templates
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

$list_content_postion = !empty($options['list_template']) ? $options['list_template'] : 'left_thumb';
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

$event_content_display = isset($options['event_content_display']) ? $options['event_content_display'] : true;
$template_content_length_type      = isset($options['template_content_length_type']) ? $options['template_content_length_type'] : '';
$template_content_length_limit      = isset($template_content_length_type['all']) ? $template_content_length_type['all'] : '20';
$template_content_length_unit      = isset($template_content_length_type['unit']) ? $template_content_length_type['unit'] : 'words';

$template_content_type = isset($options['template_content_type']) ? $options['template_content_type'] : '';

$event_content_ellipsis        = ' [...]';
$is_page_content = false;
$is_page_content = apply_filters('postify_strip_shortcode_in_page_content', $is_page_content);
if ('excerpt' === $template_content_type) {
    $postify_post_content = get_the_excerpt($event);
} elseif ('full_content' === $template_content_type) {
    if ($is_page_content) {
        $event_content = apply_filters('postify_the_content', strip_shortcodes($event->post_content));
    } else {
        $event_content = apply_filters('postify_the_content', $event->post_content);
    }
    $postify_post_content = $event_content;
} else {
    if ($is_page_content) {
        $event_content = apply_filters('postify_the_content', strip_shortcodes($event->post_content));
    } else {
        $event_content = apply_filters('postify_the_content', $event->post_content);
    }
    if ($template_content_length_limit > 0) {
        if ('characters' === $template_content_length_unit) {
            $_trimmed_content = PostifyFunctions::limit_content_chr($event_content, $template_content_length_limit, $event_content_ellipsis);
        } else if ('words' === $template_content_length_unit) {
            $_trimmed_content = PostifyFunctions::postify_limit_text($event_content, $template_content_length_limit, $event_content_ellipsis);
        } else {
            // Lines: plain text, clamped by CSS.
            $_trimmed_content = PostifyFunctions::postify_line_clamp_text($event_content, $template_content_length_limit);
        }
    } else {
        $_trimmed_content = $event_content;
    }
    $postify_post_content = force_balance_tags($_trimmed_content);
}

$event_link = PostifyFunctions::postify_event_link($event, $options);
$event_read_more_button_display = isset($options['event_read_more_button_display']) ? $options['event_read_more_button_display'] : true;
// A product's own Add to Cart button stands in for this one; a testimonial has no page to open.
$event_read_more_button_display = $event_read_more_button_display && \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::card_rules($event, $options)['button'];
$event_read_more_button_label = isset($options['event_read_more_button_label']) ? $options['event_read_more_button_label'] : '';

$postify_page_link_type = !empty($options['postify_page_link_type']) ? $options['postify_page_link_type'] : 'single_page';
// Honours the view's Detail Page settings: popup / none / link with Target and Nofollow.
$link_attr = PostifyFunctions::postify_premade_link_attr($event, $options);

// The badge above the title names the post's primary category (or, for a
// post type without Categories, its primary taxonomy's first term).
$event_badge_taxonomy = PostifyFunctions::postify_primary_taxonomy($event->post_type);
$event_categories     = $event_badge_taxonomy ? get_the_terms($event->ID, $event_badge_taxonomy) : false;
$event_type_label = (!empty($event_categories) && !is_wp_error($event_categories)) ? reset($event_categories)->name : esc_html__('Article', 'postify');
$event_type_label = apply_filters('postify_minimal_list_theme_four_type_label', $event_type_label, $event);

// The date (an event's own) and, for reading matter, an estimated reading time.
$event_schedule = \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::card_date($event);
if (\ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::card_rules($event, $options)['reading_time']) {
    $event_schedule .= ' · ' . sprintf(
        /* translators: %s: number of minutes. */
        _n('%s min read', '%s min read', PostifyFunctions::postify_reading_time($event), 'postify'),
        number_format_i18n(PostifyFunctions::postify_reading_time($event))
    );
}

echo '<div style="--featured: ' . esc_attr($featured) . '; --non_featured: ' . esc_attr($non_featured) . ';  --content_alignment: ' . esc_attr($content_alignment) . ';" class="' . esc_attr($item_wrapper_class . ' ' . $theme_style_minimal_list . ' content_' . $content_alignment . ' ' . $list_content_postion) . '" data-id="' . esc_attr($event->ID) . '">';
$event_category_display = isset($options['event_category_display']) ? $options['event_category_display'] : true;
if ($event_category_display) {
    echo '<div class="event__type"><span class="event__type-icon"><i class="icofont-ui-folder"></i></span><span class="event__type-label">' . esc_html($event_type_label) . '</span></div>';
}
echo '<div class="event__wrapper">';
if ($event_title_display) {
    echo '<div class="event__title"><h2><a ' . wp_kses_post($link_attr) . '>' . wp_kses_post($event_title) . '</a></h2></div>';
}
echo wp_kses(\ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::card_details($event, $options), \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::allowed_html());
if ($event_content_display) {
    echo '<div class="event__content">' . wp_kses($postify_post_content, PostifyFunctions::allowed_tags()) . '</div>';
}
echo '</div>';
// Date and reading time as two pieces, so a narrow column wraps between them
// rather than in the middle of "1 min read".
$event_schedule_parts = array_map('trim', explode(' · ', $event_schedule, 2));
echo '<div class="event__schedule">';
foreach ($event_schedule_parts as $event_schedule_part) {
    echo '<span>' . esc_html($event_schedule_part) . '</span>';
}
echo '</div>';
if ($event_read_more_button_display) {
    echo '<div class="event__buttons">';
    $read_more_label = \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::button_label($event_read_more_button_label, \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::kind($event->post_type));
    echo '<a ' . wp_kses_post(PostifyFunctions::postify_premade_link_attr($event, $options, 'event__btn')) . '>' . esc_html($read_more_label) . '<i class="icofont-long-arrow-right"></i></a>';
    echo '</div>';
}
echo '</div>';
