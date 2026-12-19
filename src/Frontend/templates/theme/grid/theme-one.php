<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Theme One
 *
 * This template can be overridden by copying it to yourtheme/postify/templates/theme/grid/theme-one.php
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

$event_thumb_left_meta = !empty($options['event_thumb_left_meta']) ? $options['event_thumb_left_meta'] : 'date';
$event_thumb_right_meta = !empty($options['event_thumb_right_meta']) ? $options['event_thumb_right_meta'] : 'taxonomy';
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

$thumb_id = get_post_thumbnail_id($event->ID);
// Postify's own placeholder — not WooCommerce's product image, which is
// what a blog post would otherwise borrow on a shop site.
$placeholder_img = POSTIFY_DIR_URL . 'src/Frontend/assets/img/placeholder.png';
$placeholder_img = apply_filters('postify_no_thumb_placeholder', $placeholder_img);
if (empty($thumb_id) && !empty($placeholder_img)) {
    $thumb_id = attachment_url_to_postid($placeholder_img);
}
if ($layout_preset === 'slider') {
    $image_sizes = isset($options['slider_thumbnail_size']) ? $options['slider_thumbnail_size'] : 'full';
    $event_image_width  = isset($options['slider_thumbnail_custom_size']['top']) ? $options['slider_thumbnail_custom_size']['top'] : '';
    $event_image_height = isset($options['slider_thumbnail_custom_size']['right']) ? $options['slider_thumbnail_custom_size']['right'] : '';
    $event_image_crop   = isset($options['slider_thumbnail_custom_size']['style']) ? $options['slider_thumbnail_custom_size']['style'] : '';
} else {
    $image_sizes = isset($options['thumbnail_size']) ? $options['thumbnail_size'] : 'custom';
    $event_image_width  = isset($options['thumbnail_custom_size']['top']) ? $options['thumbnail_custom_size']['top'] : '';
    $event_image_height = isset($options['thumbnail_custom_size']['right']) ? $options['thumbnail_custom_size']['right'] : '';
    $event_image_crop   = isset($options['thumbnail_custom_size']['style']) ? $options['thumbnail_custom_size']['style'] : '';
}
$thumbnail_load_2x = isset($options['thumbnail_load_2x']) ? $options['thumbnail_load_2x'] : '';
$image_resize_2x_url       = '';
$hard_crop = 'Hard-crop' === $event_image_crop ? true : false;
if (!empty($thumb_id)) {
    $thumb_full_src    = wp_get_attachment_image_src($thumb_id, 'full');
    $thumb_full_src    = is_array($thumb_full_src) ? $thumb_full_src : array('', '', '');
    $image_src         = wp_get_attachment_image_src($thumb_id, $image_sizes);
    $image_src         = is_array($image_src) ? $image_src : array('', '', '');

    if (('custom' === $image_sizes) && (!empty($event_image_width) && $thumb_full_src[1] >= $event_image_width) && (!empty($event_image_height) && $thumb_full_src[2] >= $event_image_height)) {

        $image = PostifyFunctions::postify_resize($thumb_full_src[0], $event_image_width, $event_image_height, $hard_crop);
        if ($thumbnail_load_2x && ($thumb_full_src[1] >= ($event_image_width * 2)) && $thumb_full_src[2] >= ($event_image_height * 2)) {
            $image_resize_2x_url = PostifyFunctions::postify_resize($thumb_full_src[0], $event_image_width * 2, $event_image_height * 2, $hard_crop);
        } elseif ($thumbnail_load_2x && (($event_image_width * 2) === $thumb_full_src[1]) && ($event_image_height * 2) === $thumb_full_src[2]) {
            $image_resize_2x_url = $thumb_full_src[0];
        }
        $image_width  = $event_image_width;
        $image_height = $event_image_height;
    } else {
        $image        = !empty($image_src[0]) ? $image_src[0] : $placeholder_img;
        $image_width  = !empty($image_src[1]) ? $image_src[1] : 600;
        $image_height = !empty($image_src[2]) ? $image_src[2] : 450;
    }
} else {
    $image        = $placeholder_img;
    $image_width  = $event_image_width;
    $image_height = $event_image_height;
}
$postify_image_attr = array(
    'src'        => $image,
    '2x_src'     => $image_resize_2x_url,
    'width'      => $image_width,
    'height'     => $image_height,
);

$event_category_display      = isset($options['event_category_display']) ? $options['event_category_display'] : true;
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

$event_read_more_button_display = isset($options['event_read_more_button_display']) ? $options['event_read_more_button_display'] : true;
// A product's own Add to Cart button stands in for this one; a testimonial has no page to open.
$event_read_more_button_display = $event_read_more_button_display && \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::card_rules($event, $options)['button'];
$event_read_more_button_label = isset($options['event_read_more_button_label']) ? $options['event_read_more_button_label'] : '';
$event_price_display = isset($options['event_price_display']) ? $options['event_price_display'] : true;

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
$event_price = PostifyFunctions::postify_comment_count($event);

$postify_page_link_type = isset($options['postify_page_link_type']) ? $options['postify_page_link_type'] : 'single_page';
// Honours the view's Detail Page settings: popup / none / link with Target and Nofollow.
$link_attr = PostifyFunctions::postify_premade_link_attr($event, $options);

echo '<div style="--featured: ' . esc_attr($featured) . '; --non_featured: ' . esc_attr($non_featured) . ';  --content_alignment: ' . esc_attr($content_alignment) . ';" class="' . esc_attr($item_wrapper_class . ' ' . $theme_style . ' content_' . $content_alignment) . '" data-id="' . esc_attr($event->ID) . '">';
echo '<div class="event__image">
<a ' . wp_kses_post($link_attr) . '><img src="' . esc_url($postify_image_attr['src']) . '" alt="' . esc_attr(wp_strip_all_tags($event_title)) . '" width="' . esc_attr($postify_image_attr['width']) . '" height="' . esc_attr($postify_image_attr['height']) . '" /></a>';
// The category badge on the image follows the "Post Category" switch.
if (!$event_category_display) {
    $event_thumb_left_meta  = 'taxonomy' === $event_thumb_left_meta ? '' : $event_thumb_left_meta;
    $event_thumb_right_meta = 'taxonomy' === $event_thumb_right_meta ? '' : $event_thumb_right_meta;
}
if ($event_thumb_left_meta === 'taxonomy') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_left_meta, $event_thumb_left_meta_position, $event_thumb_meta_taxonomy_left);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_left_meta . '', ob_get_clean()));
} elseif ($event_thumb_left_meta === 'date') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_left_meta, $event_thumb_left_meta_position);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_left_meta . '', ob_get_clean()));
} elseif ($event_thumb_left_meta === 'venue') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_left_meta, $event_thumb_left_meta_position);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_left_meta . '', ob_get_clean()));
} elseif ($event_thumb_left_meta === 'organizer') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_left_meta, $event_thumb_left_meta_position);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_left_meta . '', ob_get_clean()));
} elseif ($event_thumb_left_meta === 'social_media') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_left_meta, $event_thumb_left_meta_position);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_left_meta . '', ob_get_clean()));
}
if ($event_thumb_right_meta === 'taxonomy') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_right_meta, $event_thumb_right_meta_position, $event_thumb_meta_taxonomy_right);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_right_meta . '', ob_get_clean()));
} elseif ($event_thumb_right_meta === 'date') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_right_meta, $event_thumb_right_meta_position);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_right_meta . '', ob_get_clean()));
} elseif ($event_thumb_right_meta === 'venue') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_right_meta, $event_thumb_right_meta_position);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_right_meta . '', ob_get_clean()));
} elseif ($event_thumb_right_meta === 'organizer') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_right_meta, $event_thumb_right_meta_position);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_right_meta . '', ob_get_clean()));
} elseif ($event_thumb_right_meta === 'social_media') {
    ob_start();
    PostifyFunctions::postify_thumb_meta($event, $event_thumb_right_meta, $event_thumb_right_meta_position);
    echo wp_kses_post(apply_filters('postify_thumb_' . $event_thumb_right_meta . '', ob_get_clean()));
}
echo '</div>';
echo '<div class="event__wrapper">';
// The image already carries the date badge and category, so the meta row
// shows who wrote the post and how long it takes to read instead of
// repeating them.
echo '<div class="event__meta">';
ob_start();
PostifyFunctions::author($event);
echo wp_kses_post(apply_filters('postify_thumb_after_author', ob_get_clean()));
ob_start();
PostifyFunctions::reading_time($event);
echo wp_kses_post(apply_filters('postify_thumb_after_reading_time', ob_get_clean()));
echo '</div>';
if ($event_title_display) {
    echo '<div class="event__title"><h2><a ' . wp_kses_post($link_attr) . '>' . wp_kses_post($event_title) . '</a></h2></div>';
}
echo wp_kses(\ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::card_details($event, $options), \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::allowed_html());

if ($event_content_display) {
    echo '<div class="event__content">' . wp_kses_post($postify_post_content) . '</div>';
}

if ($event_read_more_button_display || $event_price_display) {
    echo '<div class="event__buttons event_price_' . esc_attr($event_price_position) . '">';
    if (in_array($event_price_position, ['before_read_more', 'left_side'], true) && $event_price_display) {
        echo PostifyFunctions::event_price_content($event_price, $event->ID); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin-built markup; escaped in event_price_content().
    }
    if ($event_read_more_button_display) {
        $read_more_label = \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::button_label($event_read_more_button_label, \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds::kind($event->post_type));
        echo '<a ' . wp_kses_post(PostifyFunctions::postify_premade_link_attr($event, $options, 'event__btn')) . '>' . esc_html($read_more_label) . '</a>';
    }
    if (in_array($event_price_position, ['after_read_more', 'right_side'], true) && $event_price_display) {
        echo PostifyFunctions::event_price_content($event_price, $event->ID); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin-built markup; escaped in event_price_content().
    }
    echo '</div>';
}
echo '</div></div>';
