<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

use ThemeAtelier\Postify\Frontend\Helpers\PostifyCustomField;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

$template_style   = isset($options['template_style']) ? $options['template_style'] : 'custom';
$postify_custom_fields = isset($sorter['postify_custom_fields']) ? $sorter['postify_custom_fields'] : '';
$plugin_used = PostifyFunctions::postify_metabox_value('which_plugin_used', $postify_custom_fields);
$set_oembed = PostifyFunctions::postify_metabox_value('postify_embed_cf_content', $postify_custom_fields);

$cf_by_plugin        = self::postify_cf_multiple_plugins() && 'auto' !== $plugin_used ? $plugin_used : 'auto';
$custom_field_groups = PostifyFunctions::postify_metabox_value('postify_custom_fields_group', $postify_custom_fields);

$postify_custom_fields_margin        = isset($postify_custom_fields['postify_custom_fields_margin']) ? $postify_custom_fields['postify_custom_fields_margin'] : array();
$postify_custom_fields_margin_top = !empty($postify_custom_fields_margin['top']) ? $postify_custom_fields_margin['top'] : '0';
$postify_custom_fields_margin_right = !empty($postify_custom_fields_margin['right']) ? $postify_custom_fields_margin['right'] : '0';
$postify_custom_fields_margin_bottom = !empty($postify_custom_fields_margin['bottom']) ? $postify_custom_fields_margin['bottom'] : '15';
$postify_custom_fields_margin_left = !empty($postify_custom_fields_margin['left']) ? $postify_custom_fields_margin['left'] : '0';
if ('custom' === $template_style) {
    $postify_custom_fields_margin = "{$postify_custom_fields_margin_top}px {$postify_custom_fields_margin_right}px {$postify_custom_fields_margin_bottom}px {$postify_custom_fields_margin_left}px;";
} else {
    $postify_custom_fields_margin = '';
}

$setting_options = get_option('ta_postify_options');
$event_custom_fields  = isset($setting_options['event_custom_fields']) ? $setting_options['event_custom_fields'] : '';
$g_color  = isset($event_custom_fields['color']) ? $event_custom_fields['color'] : '#111111';

$_custom_fields_typography   = isset($options['custom_fields_typography']) ? $options['custom_fields_typography'] : array();
$postify_custom_fields_color = !empty($_custom_fields_typography['color']) ? $_custom_fields_typography['color'] : $g_color;
$postify_custom_fields_font_family = isset($_custom_fields_typography['font-family']) ? $_custom_fields_typography['font-family'] : '';
$postify_custom_fields_font_weight = !empty($_custom_fields_typography['font-weight']) ? $_custom_fields_typography['font-weight'] : '400';
$postify_custom_fields_font_style = !empty($_custom_fields_typography['font-style']) ? $_custom_fields_typography['font-style'] : 'normal';
$postify_custom_fields_subset = isset($_custom_fields_typography['subset']) ? $_custom_fields_typography['subset'] : '';
$postify_custom_fields_font_size = isset($_custom_fields_typography['font-size']) ? $_custom_fields_typography['font-size'] : '16';
$postify_custom_fields_tablet_font_size = isset($_custom_fields_typography['tablet-font-size']) ? $_custom_fields_typography['tablet-font-size'] : '14';
$postify_custom_fields_mobile_font_size = isset($_custom_fields_typography['mobile-font-size']) ? $_custom_fields_typography['mobile-font-size'] : '12';
$postify_custom_fields_line_height = isset($_custom_fields_typography['line-height']) ? $_custom_fields_typography['line-height'] : '22';
$postify_custom_fields_tablet_line_height = isset($_custom_fields_typography['tablet-line-height']) ? $_custom_fields_typography['tablet-line-height'] : '18';
$postify_custom_fields_mobile_line_height = isset($_custom_fields_typography['mobile-line-height']) ? $_custom_fields_typography['mobile-line-height'] : '18';
$postify_custom_fields_letter_spacing = isset($_custom_fields_typography['letter-spacing']) ? $_custom_fields_typography['letter-spacing'] : '0';
$postify_custom_fields_text_align = isset($_custom_fields_typography['text-align']) ? $_custom_fields_typography['text-align'] : 'left';
$postify_custom_fields_text_transform = isset($_custom_fields_typography['text-transform']) ? $_custom_fields_typography['text-transform'] : 'none';

$content_typography = '';
if ($postify_custom_fields_font_family) {
    $content_typography = "--postify_custom_fields_font_family: $postify_custom_fields_font_family; --postify_custom_fields_font_weight: $postify_custom_fields_font_weight; --postify_custom_fields_font_style: $postify_custom_fields_font_style";
}

// Get all meta data of this post.
$metadata = $is_post ? get_metadata('post', $event->ID) : array();

$postify_cf_html = '';
if (! empty($custom_field_groups)) {
    $the_cfields_html = array();
    foreach ($custom_field_groups as $cf_group) {
        $key               = $cf_group['postify_select_custom_field_key'];
        $show_field_name   = $cf_group['show_custom_field_name'];
        $custom_meta_icon  = $cf_group['postify_custom_meta_icon'];
        $colon_after_name  = $cf_group['colon_after_custom_field_name'];
        $cf_arbitrary_name = $cf_group['customize_custom_field_name'];
        $key               = apply_filters('postify_cf_common_key', $is_post) && in_array($key, array_keys($metadata), true) ? $key : '';

        if (! empty($key)) {
            $cf_process_obj = new PostifyCustomField($key, $event, $is_post, $cf_by_plugin);

            $cf_value = $cf_process_obj->field_value;
            $cf_name  = $cf_process_obj->field_name;
            $cf_type  = $cf_process_obj->field_type;
            // Icon before name.
            $meta_icon = ! empty($custom_meta_icon) ? '<i class="' . $custom_meta_icon . '"></i>' : '';

            if (! empty($cf_value)) :
                $cf_value  = apply_filters('postify_custom_meta_value', $cf_value, $key, $cf_type);
                $name_html = '';
                if ($show_field_name) {
                    // Field name.
                    $cf_name   = $cf_name ? $cf_name : esc_html($key);
                    $name_text = ! empty($cf_arbitrary_name) ? $cf_arbitrary_name : PostifyFunctions::slug_string_to_name($cf_name);
                    // Colon after CF name.
                    $meta_colon = $colon_after_name ? ' :' : '';
                    $name_html  = sprintf('<span class="%s">%s%s</span>', 'ta-postify-cf-name', $name_text, $meta_colon);
                }
                if (in_array($cf_type, array('text', 'oembed', 'url', 'email'), true)) {
                    $cf_value = PostifyCustomField::postify_cf_data($cf_value, $key, $set_oembed);
                }

                $the_cfields_html[] = sprintf('<div class="%1$s">%2$s%3$s%4$s</div>', 'postify_ctf-' . sanitize_html_class($key), $meta_icon, $name_html, $cf_value);
            endif;
        }
    } // End of foreach.
    if (! empty($the_cfields_html)) {
        $postify_cf_html = sprintf('<div class="%s" 
				style="
				--postify_custom_fields_margin: ' . esc_attr($postify_custom_fields_margin) . ';
				--postify_custom_fields_color: ' . esc_attr($postify_custom_fields_color) . '; 
				' . wp_kses_post($content_typography) . ';
				--postify_custom_fields_subset: ' . esc_attr($postify_custom_fields_subset) . '; 
				--postify_custom_fields_font_size: ' . esc_attr($postify_custom_fields_font_size) . 'px' . '; 
				--postify_custom_fields_tablet_font_size: ' . esc_attr($postify_custom_fields_tablet_font_size) . 'px' . '; 
				--postify_custom_fields_mobile_font_size: ' . esc_attr($postify_custom_fields_mobile_font_size) . 'px' . '; 
				--postify_custom_fields_line_height: ' . esc_attr($postify_custom_fields_line_height) . 'px' . '; 
				--postify_custom_fields_tablet_line_height: ' . esc_attr($postify_custom_fields_tablet_line_height) . 'px' . '; 
				--postify_custom_fields_mobile_line_height: ' . esc_attr($postify_custom_fields_mobile_line_height) . 'px' . '; 
				--postify_custom_fields_letter_spacing: ' . esc_attr($postify_custom_fields_letter_spacing) . 'px' . '; 
				--postify_custom_fields_text_align: ' . esc_attr($postify_custom_fields_text_align) . '; 
				--postify_custom_fields_text_transform: ' . esc_attr($postify_custom_fields_text_transform) . '; 
				"
				>%s</div>', 'postify_cf_list', implode('', $the_cfields_html));
    }
}

if ($postify_cf_html) {
    echo wp_kses_post($postify_cf_html);
}
