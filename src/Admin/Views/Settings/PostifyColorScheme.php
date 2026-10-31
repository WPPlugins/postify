<?php

/**
 * The Enqueue and Dequeue CSS and JS files setting configurations.
 *
 * @package Postify
 * @subpackage Postify/admin
 */

namespace ThemeAtelier\Postify\Admin\Views\Settings;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

if (! defined('ABSPATH')) {
	die;
} // Cannot access pages directly.

/**
 * The Layout building class.
 */
class PostifyColorScheme
{

	/**
	 * Advanced setting section.
	 *
	 * @param string $prefix The settings.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'          => 'color_scheme',
				'title'  => esc_html__('Color Scheme', 'postify'),
				'icon'   => 'icofont-ui-theme',
				'fields' => array(
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Filter Bar', 'postify'),
					),
					array(
						'id'         => 'filter_bar_button_color',
						'type'       => 'color_group',
						'title'      => esc_html__('Filter Bar Button Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Customize the text, border, and background colors for filter bar buttons, including hover and active states.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/color-scheme/#filter-bar') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'options'  => array(
							'text_color'        => esc_html__('Text', 'postify'),
							'text_acolor'       => esc_html__('Text Active', 'postify'),
							'border_color'      => esc_html__('Border', 'postify'),
							'border_acolor'     => esc_html__('Border Active', 'postify'),
							'background'        => esc_html__('Background', 'postify'),
							'active_background' => esc_html__('Active Background', 'postify'),
						),
						'default'  => array(
							'text_color'        => '#5e5e5e',
							'text_acolor'       => '#ffffff',
							'border_color'      => '#bbbbbb',
							'border_acolor'     => '#222222',
							'background'        => '#ffffff',
							'active_background' => '#222222',
						),
					),
					array(
						'id'       => 'g_show_hide_filter_button',
						'type'     => 'color_group',
						'title'      => esc_html__('Show / Hide Filter Button Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set color scheme for the Show/Hide filter toggle button.', 'postify') . '</div>',
						'options'  => array(
							'text'       => esc_html__('Color', 'postify'),
							'hover_text' => esc_html__('Hover Color', 'postify'),
							'color'       => esc_html__('Background', 'postify'),
							'hover_color' => esc_html__('Hover Background', 'postify'),
						),
						'default' => array(
							'text'       => '#ffffff',
							'hover_text' => '#ffffff',
							'color'       => '#222222',
							'hover_color' => '#222222',
						),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Content Fields', 'postify'),
					),
					array(
						'id'         => 'read_more_button_color',
						'type'       => 'color_group',
						'title'      => esc_html__('Read More Button Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Control text, background, and border colors for the Read More button in normal and hover states for Read more button.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/color-scheme/#content-fields') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'options' => array(
							'color'   => esc_html__('Color', 'postify'),
							'hover_color'   => esc_html__('Hover Color', 'postify'),
							'background'   => esc_html__('Background', 'postify'),
							'hover_background' => esc_html__('Hover Background', 'postify'),
							'border' => esc_html__('Border Color', 'postify'),
							'hover_border' => esc_html__('Hover Border Color', 'postify'),
						),
						'default'   => array(
							'color' => '#111111',
							'hover_color' => '#ffffff',
							'background' => '',
							'hover_background' => '#111111',
							'border' => '#888888',
							'hover_border' => '#222222',
						),
					),
					array(
						'id'         => 'read_more_button_link_color',
						'type'       => 'color_group',
						'title'      => esc_html__('Read More Link Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set the text color and hover color for Read More links.', 'postify') . '</div>',
						'options' => array(
							'color'   => esc_html__('Color', 'postify'),
							'hover_color'   => esc_html__('Hover Color', 'postify'),
						),
						'default'   => array(
							'color' => '#222222',
							'hover_color' => '#222222',
						),
					),
					array(
						'id'      => 'g_social_icon_color',
						'type'    => 'color_group',
						'title'      => esc_html__('Social Icon Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set icon and background colors for social media buttons, including hover states.', 'postify') . '</div>',
						'options' => array(
							'icon_color'       => esc_html__('Color', 'postify'),
							'icon_hover_color' => esc_html__('Hover Color', 'postify'),
							'icon_bg'          => esc_html__('Background', 'postify'),
							'icon_bg_hover'    => esc_html__('Hover Background', 'postify'),
						),
						'default' => array(
							'icon_color'       => '#ffffff',
							'icon_hover_color' => '#ffffff',
							'icon_bg'          => '#222222',
							'icon_bg_hover'    => '#263ad0',
						),
					),
					array(
						'id'      => 'social_icon_border_color',
						'type'    => 'color_group',
						'title'      => esc_html__('Social Icon Border Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Define the border color and hover border color for social media icons.', 'postify') . '</div>',
						'options'    => array(
							'color'        => esc_html__('Color', 'postify'),
							'hover_color'       => esc_html__('Hover Color', 'postify'),
						),
						'default' => array(
							'color' => '#222222',
							'hover_color' => '#222222',
						),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Pagination', 'postify'),
					),
					array(
						'id'         => 'g_pagination_color',
						'type'       => 'color_group',
						'title'      => esc_html__('Pagination Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Customize text, border, and background colors for pagination, including active states.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/color-scheme/#pagination') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'options'    => array(
							'text_color'        => esc_html__('Text Color', 'postify'),
							'text_acolor'       => esc_html__('Text Active Color', 'postify'),
							'border_color'      => esc_html__('Border Color', 'postify'),
							'border_acolor'     => esc_html__('Border Active Color', 'postify'),
							'background'        => esc_html__('Background', 'postify'),
							'active_background' => esc_html__('Active BG', 'postify'),
						),
						'default'    => array(
							'text_color'        => '#5e5e5e',
							'text_acolor'       => '#ffffff',
							'border_color'      => '#bbbbbb',
							'border_acolor'     => '#222222',
							'background'        => '#ffffff',
							'active_background' => '#222222',
						),
					),
					array(
						'id'         => 'load_more_button_color',
						'type'       => 'color_group',
						'title'      => esc_html__('Load More Button Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Customize text, border, and background colors for the Load More button, including hover effects.', 'postify') . '</div>',
						'options'    => array(
							'text_color'        => esc_html__('Text Color', 'postify'),
							'text_hover'       => esc_html__('Text Hover Color', 'postify'),
							'border_color'      => esc_html__('Border Color', 'postify'),
							'border_hover'     => esc_html__('Border Hover Color', 'postify'),
							'background'        => esc_html__('Background', 'postify'),
							'active_background' => esc_html__('Hover Background', 'postify'),
							'preloader_color' => esc_html__('Preloader Color', 'postify'),
						),
						'default'    => array(
							'text_color'        => '#5e5e5e',
							'text_hover'       => '#ffffff',
							'border_color'      => '#bbbbbb',
							'border_hover'     => '#222222',
							'background'        => '#ffffff',
							'active_background' => '#222222',
							'preloader_color' => '#222222',
						),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Pre Made Theme', 'postify'),
					),
					array(
						'id'       => 'pre_made_theme_color_scheme',
						'type'     => 'color_group',
						'title'      => esc_html__('Theme Color Scheme', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set primary colors for featured and non-featured post layouts.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/color-scheme/#pre-made-theme') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'options'  => array(
							'featured' => esc_html__('Featured', 'postify'),
							'non_featured'    => esc_html__('Non Featured', 'postify'),
						),
						'default' => array(
							'featured' => '#222222',
							'non_featured'    => '#222222',
						),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Carousel', 'postify'),
					),
					array(
						'id'         => 'carousel_preloader_color',
						'type'       => 'color',
						'title'      => esc_html__('Carousel Lazy Preloader Color', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Select the color of the loading spinner shown while carousel slides load.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/color-scheme/#carousel') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'default'    => '#222222',
					),
					array(
						'id'         => 'carousel_navigation_colors',
						'type'       => 'color_group',
						'title'      => esc_html__('Carousel Navigation Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set icon, background, and border colors for carousel navigation arrows, including hover states.', 'postify') . '</div>',
						'options'    => array(
							'color'              => esc_html__('Color', 'postify'),
							'hover-color'        => esc_html__('Hover Color', 'postify'),
							'bg'                 => esc_html__('Background', 'postify'),
							'hover-bg'           => esc_html__('Hover Background', 'postify'),
							'border-color'       => esc_html__('Border', 'postify'),
							'hover-border-color' => esc_html__('Hover Border', 'postify'),
						),
						'default'    => array(
							'color'              => '#aaa',
							'hover-color'        => '#fff',
							'bg'                 => '#fff',
							'hover-bg'           => '#222222',
							'border-color'       => '#aaa',
							'hover-border-color' => '#222222',
						),
					),
					array(
						'id'         => 'carousel_pagination_color',
						'title'      => esc_html__('Carousel Pagination Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Control the normal and active colors for carousel pagination dots.', 'postify') . '</div>',
						'type'       => 'color_group',
						'options'    => array(
							'color'        => esc_html__('Color', 'postify'),
							'active-color' => esc_html__('Active Color', 'postify'),
						),
						'default'    => array(
							'color'        => '#cccccc',
							'active-color' => '#222222',
						),
					),
					array(
						'id'         => 'carousel_number_pagination_color',
						'title'      => esc_html__('Carousel Number Pagination Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set text and background colors for numbered carousel pagination, including hover styles.', 'postify') . '</div>',
						'type'       => 'color_group',
						'options'    => array(
							'color'       => esc_html__('Color', 'postify'),
							'hover-color' => esc_html__('Hover Color', 'postify'),
							'bg'          => esc_html__('Background', 'postify'),
							'hover-bg'    => esc_html__('Hover Background', 'postify'),
						),
						'default'    => array(
							'color'       => '#ffffff',
							'hover-color' => '#ffffff',
							'bg'          => '#cccccc',
							'hover-bg'    => '#222222',
						),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Timeline', 'postify'),
					),
					array(
						'id'       => 'timeline_colors',
						'type'     => 'color_group',
						'title'      => esc_html__('Timeline Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Customize the colors used in the timeline view, including the date badge, timeline line, and post dot to match your design.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/color-scheme/#single-event-popup') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'options'  => array(
							'date_badge'       => esc_html__('Date Badge', 'postify'),
							'timeline_line'        => esc_html__('Timeline Line', 'postify'),
							'event_dot'  => esc_html__('Post Dot', 'postify'),
							'navigation'  => esc_html__('Navigation', 'postify'),
						),
						'default'  => array(
							'date_badge'       => '#1e1e2f',
							'timeline_line'        => '#1e1e2f',
							'event_dot'  => '#1e1e2f',
							'navigation'  => '#1e1e2f',
						),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Single Post Popup', 'postify'),
					),
					array(
						'id'       => 'g_popup_content_color',
						'type'     => 'color_group',
						'title'      => esc_html__('Popup Content Text Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Define individual text colors for popup title, meta, and content fields.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/color-scheme/#single-event-popup') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'options'  => array(
							'event_title'       => esc_html__('Title', 'postify'),
							'event_meta'        => esc_html__('Meta', 'postify'),
							'event_meta_hover'  => esc_html__('Meta Hover', 'postify'),
							'event_content'     => esc_html__('Content', 'postify'),
						),
						'default'  => array(
							'event_title'       => '#111111',
							'event_meta'        => '#111111',
							'event_meta_hover'  => '#0015b5',
							'event_content'     => '#444',
						),
					),
					array(
						'id'       => 'g_popup_bg_color',
						'type'		=> 'color',
						'title'      => esc_html__('Popup Background Color', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set the background color of the popup window.', 'postify') . '</div>',
						'default'  => '#fff',
					),
					array(
						'id'       => 'g_popup_overlay_color',
						'type'     => 'color',
						'title'      => esc_html__('Popup Overlay Color', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Choose the overlay color and transparency behind the popup.', 'postify') . '</div>',
						'default'  => 'rgba(11,11,11,0.8)',
					),
					array(
						'id'       => 'g_popup_close_button_color',
						'type'     => 'color_group',
						'title'      => esc_html__('Popup Close Button Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set the normal and hover colors for the popup close icon.', 'postify') . '</div>',
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
							'hover_color' => esc_html__('Hover Color', 'postify'),
						),
						'default'  => array(
							'color'       => '#111',
							'hover_color' => '#111',
						),
					),
					array(
						'id'       => 'g_popup_nav_color',
						'type'     => 'color_group',
						'title'      => esc_html__('Popup Navigation Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Customize the text and background colors for popup navigation controls.', 'postify') . '</div>',
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
							'hover_color' => esc_html__('Hover Color', 'postify'),
							'bg'          => esc_html__('Background', 'postify'),
							'hover_bg'    => esc_html__('Hover Background', 'postify'),
						),
						'default'  => array(
							'color'       => '#ffffff',
							'hover_color' => '#ffffff',
							'bg'          => 'rgba(0,0,0,0.5)',
							'hover_bg'    => 'rgba(0,0,0,0.6)',
						),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Typography', 'postify'),
					),
					array(
						'id'       => 'section_title_color',
						'type'     => 'color_group',
						'title'      => esc_html__('Section Title Color', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set the text color for section headings.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/color-scheme/#typography') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
						),
						'default'  => array(
							'color'       => '#444',
						),
					),
					array(
						'id'       => 'event_title_color',
						'type'     => 'color_group',
						'title'      => esc_html__('Post Title Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set normal and hover colors for post titles.', 'postify') . '</div>',
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
							'hover_color'       => esc_html__('Hover Color', 'postify'),
						),
						'default'  => array(
							'color'       => '#111111',
							'hover_color'       => '#0015b5',
						),
					),
					array(
						'id'       => 'event_meta_field_color',
						'type'     => 'color_group',
						'title'      => esc_html__('Post Meta Field Colors', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set normal and hover colors for post meta information.', 'postify') . '</div>',
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
							'hover_color'       => esc_html__('Hover Color', 'postify'),
						),
						'default'  => array(
							'color'       => '#111111',
							'hover_color'       => '#0015b5',
						),
					),
					array(
						'id'       => 'event_content_color',
						'type'     => 'color_group',
						'title'    => esc_html__('Post Content Color', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set the main text color for post descriptions.', 'postify') . '</div>',
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
						),
						'default'  => array(
							'color'       => '#111111',
						),
					),
					array(
						'id'       => 'event_custom_fields',
						'type'     => 'color_group',
						'title'      => esc_html__('Post Custom Field Color', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Set the text color for custom post fields.', 'postify') . '</div>',
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
						),
						'default'  => array(
							'color'       => '#111111',
						),
					),
				)
			)
		);
	}
}
