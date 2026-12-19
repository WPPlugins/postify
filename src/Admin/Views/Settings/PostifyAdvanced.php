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
class PostifyAdvanced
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
				'id'          => 'advanced',
				'title'  => esc_html__('Advanced', 'postify'),
				'icon'   => 'icofont-code-alt',
				'fields' => array(
					array(
						'id'         => 'clean_up_data',
						'type'       => 'checkbox',
						'title'      => esc_html__('Delete All Data On Uninstall', 'postify'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('When you delete the plugin, also delete every layout and setting. This cannot be undone, so export a backup from Tools first. Deactivating the plugin never deletes anything.', 'postify') . '</div>',
					),
					array(
						'id'    => 'timeframe_include_ongoing',
						'type'  => 'checkbox',
						'title' => esc_html__('Include ongoing multi-day posts in timeframe filters', 'postify'),
						'label' => esc_html__('For all layouts', 'postify'),
						'desc'  => esc_html__('Turns the layout option of the same name on for every layout, so This Week, This Month and the other timeframes also show posts already running during the period. Layouts that have it on keep it on when this is off.', 'postify'),
					),
					array(
						'id'          => 'hidden_post_types',
						'type'        => 'select',
						'title'       => esc_html__('Hide From the Post Type List', 'postify'),
						'subtitle'    => esc_html__('Post types you never list, left out of each layout\'s Post Type choice. A layout that already shows one keeps working.', 'postify'),
						// Every type a layout could show, resolved per request.
						'options'     => 'post_types',
						'chosen'      => true,
						'multiple'    => true,
						'placeholder' => esc_html__('Show every post type', 'postify'),
						'default'     => array('page'),
					),
					array(
						'id'         => 'schema_markup',
						'type'       => 'switcher',
						'title'      => esc_html__('Schema Markup', 'postify'),
						'text_on'    => esc_html__('Enabled', 'postify'),
						'text_off'   => esc_html__('Disabled', 'postify'),
						'text_width' => 100,
						'default'    => true,
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Describe each layout to search engines as a list of its posts (schema.org ItemList): articles with their date and author, WooCommerce products with their price and stock, and events with their dates and venue. Each layout can also turn it off under Display. Turn it off here to remove it from every layout, for example when an SEO plugin already adds the same markup.', 'postify') . '</div>',
					),
					array(
						'id'         => 'cache_queries',
						'type'       => 'switcher',
						'title'      => esc_html__('Cache Post Counts', 'postify'),
						'text_on'    => esc_html__('Enabled', 'postify'),
						'text_off'   => esc_html__('Disabled', 'postify'),
						'text_width' => 100,
						'default'    => true,
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Keep post counts and lists for 15 minutes, so filter counts and pagination do not query the database on every page view. Cleared whenever a post, term or custom field changes.', 'postify') . '</div>',
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Scripts', 'postify'),
					),
					array(
						'id'         => 'postify_swiper_js',
						'subtitle'   => esc_html__('The library behind carousels and sliders. Turn it off only if your theme already loads Swiper.', 'postify'),
						'type'       => 'switcher',
						'title'      => esc_html__('Swiper JS', 'postify'),
						'text_on'    => esc_html__('Loaded', 'postify'),
						'text_off'   => esc_html__('Not loaded', 'postify'),
						'text_width' => 110,
						'default'    => true,
					),
					array(
						'id'         => 'postify_bx_js',
						'subtitle'   => esc_html__('The library behind the ticker carousel. Turn it off only if something else already loads bxSlider.', 'postify'),
						'type'       => 'switcher',
						'title'      => esc_html__('bxSlider JS', 'postify'),
						'text_on'    => esc_html__('Loaded', 'postify'),
						'text_off'   => esc_html__('Not loaded', 'postify'),
						'text_width' => 110,
						'default'    => true,
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Stylesheets', 'postify'),
					),
					array(
						'id'         => 'postify_swiper_css',
						'subtitle'   => esc_html__('Swiper\'s own stylesheet. Turning it off while Swiper is in use will leave carousels unstyled.', 'postify'),
						'type'       => 'switcher',
						'title'      => esc_html__('Swiper CSS', 'postify'),
						'text_on'    => esc_html__('Loaded', 'postify'),
						'text_off'   => esc_html__('Not loaded', 'postify'),
						'text_width' => 110,
						'default'    => true,

					),
					array(
						'id'         => 'postify_bx_css',
						'subtitle'   => esc_html__('bxSlider\'s own stylesheet. Turning it off while the ticker is in use will leave it unstyled.', 'postify'),
						'type'       => 'switcher',
						'title'      => esc_html__('bxSlider CSS', 'postify'),
						'text_on'    => esc_html__('Loaded', 'postify'),
						'text_off'   => esc_html__('Not loaded', 'postify'),
						'text_width' => 110,
						'default'    => true,
					),
					array(
						'id'         => 'postify_icofont_css',
						'subtitle'   => esc_html__('The icon font used by the filter bar, post meta and carousel arrows. Off means those icons will not draw.', 'postify'),
						'type'       => 'switcher',
						'title'      => esc_html__('IcoFont', 'postify'),
						'text_on'    => esc_html__('Loaded', 'postify'),
						'text_off'   => esc_html__('Not loaded', 'postify'),
						'text_width' => 110,
						'default'    => true,
					),
				)
			)
		);
	}
}
