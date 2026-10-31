<?php

namespace ThemeAtelier\Postify\Admin\Views\Generator;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The Popup settings class.
 */
class PostifyDetailSettings
{

	/**
	 * Popup settings section metabox.
	 *
	 * @param string $prefix The metabox key.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'     => 'detail-page-settings',
				'title'  => esc_html__('Detail Page Settings', 'postify'),
				'icon'   => 'icofont-external-link',
				'fields' => array(
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Where The Post Opens', 'postify'),
					),
					array(
						'id'       => 'postify_page_link_type',
						'type'     => 'radio',
						'title'    => esc_html__('Detail Page Link Type', 'postify'),
						'subtitle' => esc_html__('Choose a link type for the (item) detail page.', 'postify'),
						'options'  => array(
							'single_page' => esc_html__('Single Page', 'postify'),
							'none'        => esc_html__('None (no link action)', 'postify'),
							'popup'       => esc_html__('Popup', 'postify'),
							'custom'       => esc_html__('Custom', 'postify'),
						),
						'default'  => 'single_page',
					),
					array(
						'id'         => 'postify_link_target',
						'type'       => 'radio',
						'title'      => esc_html__('Target', 'postify'),
						'subtitle' => 	esc_html__('Set a target for the item link.', 'postify'),
						'options'    => array(
							'_self'   => esc_html__('Current Tab', 'postify'),
							'_blank'  => esc_html__('New Tab', 'postify'),
							'_parent' => esc_html__('Parent', 'postify'),
							'_top'    => esc_html__('Top', 'postify'),
						),
						'default'    => '_self',
						'dependency' => array('postify_page_link_type', '==', 'single_page'),
					),
					array(
						'id'         => 'postify_link_rel',
						'type'       => 'checkbox',
						'title'      => esc_html__('Mark Links As Nofollow', 'postify'),
						'subtitle' => esc_html__('Check this to add rel="nofollow" to post links.', 'postify'),
						'default'    => 'false',
						'dependency' => array('postify_page_link_type', '==', 'single_page'),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Popup', 'postify'),
					),
					array(
						'id'         => 'postify_popup_type',
						'type'       => 'layout_preset',
						'title'      => esc_html__('Popup Type', 'postify'),
						'desc' =>  esc_html__('Select the type of popup to display when post links are clicked.', 'postify'),
						'options'    => array(
							'single_popup' => array(
								'image'           => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/single_popup.svg',
								'text'            => esc_html__('Single Popup', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'post-details-in-popup/#single-popup',
							),
							'multi_popup'  => array(
								'image'           => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/multi_popup.svg',
								'text'            => esc_html__('Multi Popup', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'post-details-in-popup/#multi-popup',
							),
						),
						'default'    => 'single_popup',
						'dependency' => array('postify_page_link_type', '==', 'popup', 'any'),

					),
					array(
						'id'         => 'popup_event_content_sorter',
						'type'       => 'sortable',
						'title'      => esc_html__('Popup Fields', 'postify'),
						'subtitle' => esc_html__('Show or hide elements in the popup they are also sortable.', 'postify'),
						'class'      => 'post_content_sorter_sortable',
						'default'    => array(
							'popup_show_event_thumb'   => true,
							'popup_show_event_title'   => true,
							'popup_show_event_meta'    => true,
							'popup_show_event_content' => true,
							'popup_show_social_share'  => true,
						),
						'dependency' => array('postify_page_link_type', '==', 'popup', 'any'),
						'fields'     => array(
							array(
								'id'         => 'popup_show_event_thumb',
								'type'       => 'switcher',
								'title'      => esc_html__('Image', 'postify'),
								'text_on'    => esc_html__('Show', 'postify'),
								'text_off'   => esc_html__('Hide', 'postify'),
								'text_width' => 80,
							),
							array(
								'id'         => 'popup_show_event_title',
								'type'       => 'switcher',
								'title'      => esc_html__('Title', 'postify'),
								'text_on'    => esc_html__('Show', 'postify'),
								'text_off'   => esc_html__('Hide', 'postify'),
								'text_width' => 80,
							),
							array(
								'id'         => 'popup_show_event_meta',
								'type'       => 'switcher',
								'title'      => esc_html__('Meta Data', 'postify'),
								'text_on'    => esc_html__('Show', 'postify'),
								'text_off'   => esc_html__('Hide', 'postify'),
								'text_width' => 80,
							),
							array(
								'id'         => 'popup_show_event_content',
								'type'       => 'switcher',
								'title'      => esc_html__('Content', 'postify'),
								'text_on'    => esc_html__('Show', 'postify'),
								'text_off'   => esc_html__('Hide', 'postify'),
								'text_width' => 80,
							),
							array(
								'id'         => 'popup_show_social_share',
								'type'       => 'switcher',
								'title'      => esc_html__('Social Share', 'postify'),
								'text_on'    => esc_html__('Show', 'postify'),
								'text_off'   => esc_html__('Hide', 'postify'),
								'text_width' => 80,
							),
							array(
								'id'         => 'popup_show_custom_fields',
								'type'       => 'switcher',
								'title'      => esc_html__('Custom Fields', 'postify'),
								'text_on'    => esc_html__('Show', 'postify'),
								'text_off'   => esc_html__('Hide', 'postify'),
								'text_width' => 80,
								'default'    => false,
							),
						),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Popup Colours', 'postify'),
					),
					array(
						'id'       => 'popup_content_color',
						'type'     => 'color_group',
						'title'    => esc_html__('Color', 'postify'),
						'subtitle' =>  esc_html__('Set individual text colors for the popup element fields.', 'postify'),
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'dependency' => array('postify_page_link_type', '==', 'popup'),
						'options'  => array(
							'event_title'       => esc_html__('Title', 'postify'),
							'event_meta'        => esc_html__('Meta', 'postify'),
							'event_meta_hover'  => esc_html__('Meta Hover', 'postify'),
							'event_content'     => esc_html__('Content', 'postify'),
						),
					),
					array(
						'id'       => 'popup_bg_color',
						'type'     => 'color',
						'title'    => esc_html__('Background Color', 'postify'),
						'subtitle' => esc_html__('Set the background color for the popup window.', 'postify'),
						'dependency' => array('postify_page_link_type', '==', 'popup'),
					),
					array(
						'id'       => 'popup_overlay_color',
						'type'     => 'color',
						'title'    => esc_html__('Overlay Color', 'postify'),
						'subtitle' => esc_html__('Set the color and opacity of the overlay behind the popup.', 'postify'),
						'dependency' => array('postify_page_link_type', '==', 'popup'),
					),
					array(
						'id'         => 'popup_close_button',
						'type'       => 'switcher',
						'title'      => esc_html__('Close Button', 'postify'),
						'subtitle' =>  esc_html__('Enable/Disable popup close button.', 'postify'),
						'text_on'    => esc_html__('Enabled', 'postify'),
						'text_off'   => esc_html__('Disabled', 'postify'),
						'text_width' => 100,
						'default'    => true,
						'dependency' => array('postify_page_link_type', '==', 'popup'),
					),
					array(
						'id'       => 'popup_close_button_color',
						'type'     => 'color_group',
						'title'    => esc_html__('Close Button Color', 'postify'),
						'subtitle' => esc_html__('Set the normal and hover colors of the popup close button.', 'postify'),
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
							'hover_color' => esc_html__('Hover Color', 'postify'),
						),
						'dependency' => array('postify_page_link_type', '==', 'popup'),
					),
					array(
						'id'       => 'popup_nav_color',
						'type'     => 'color_group',
						'title'    => esc_html__('Navigation Color', 'postify'),
						'subtitle' => esc_html__('Customize the navigation background & colors for multi-popups.', 'postify'),
						'sanitize' => 'spf_postify_sanitize_color_group_field',
						'options'  => array(
							'color'       => esc_html__('Color', 'postify'),
							'hover_color' => esc_html__('Hover Color', 'postify'),
							'bg'          => esc_html__('Background', 'postify'),
							'hover_bg'    => esc_html__('Hover Background', 'postify'),
						),
						'dependency' => array('postify_page_link_type|postify_popup_type', '==|==', 'popup|multi_popup'),

					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Popup Size', 'postify'),
					),
					array(
						'id'       => 'postify_popup_width',
						'type'     => 'spacing',
						'title'    => esc_html__('Maximum Width', 'postify'),
						'subtitle' => esc_html__('Set the maximum width for the popup.', 'postify'),
						'sanitize' => 'postify_sanitize_number_array_field',
						'all'      => true,
						'only_pro' => true,
						'min'      => 0,
						'max'      => 3000,
						'all_icon' => '<i class="icofont-long-arrow-left"></i><i class="icofont-long-arrow-right"></i>',
						'units'    => array('px', '%'),
						'default'  => array(
							'all' => '600',
						),
						'dependency' => array('postify_page_link_type', '==', 'popup'),

					),
					array(
						'id'       => 'postify_popup_height',
						'type'     => 'spacing',
						'title'    => esc_html__('Maximum Height', 'postify'),
						'subtitle' => esc_html__('Set the maximum height for the popup.', 'postify'),
						'sanitize' => 'postify_sanitize_number_array_field',
						'all'      => true,
						'only_pro' => true,
						'min'      => 0,
						'max'      => 3000,
						'all_icon' => '<i class="icofont-long-arrow-up"></i><i class="icofont-long-arrow-down"></i>',
						'units'    => array('vh', 'px', '%'),
						'default'  => array(
							'all' => '700',
						),
						'dependency' => array('postify_page_link_type', '==', 'popup'),

					),
					array(
						'type'       => 'subheading',
						'content'    => esc_html__('Custom Link', 'postify'),
						'dependency' => array('postify_page_link_type', '==', 'custom'),
					),
					array(
						'id'   => 'select_custom_field',
						'type' => 'select',
						'title' => esc_html__('Select Custom Field', 'postify'),
						'desc' => esc_html__('The custom field holding the link. Each post opens the URL stored in this field, falling back to its own page when the value is not a URL.', 'postify'),
						'options' => 'custom_fields',
						'chosen' => true,
						'attributes' => array('style' => 'width: 200px;'),
						'empty_message' => esc_html__('No custom field found.', 'postify'),
						'dependency' => array('postify_page_link_type', '==', 'custom'),
					),
				), // End of fields array.
			)
		); // Display settings section end.
	}
}
