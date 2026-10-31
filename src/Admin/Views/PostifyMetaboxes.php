<?php

namespace ThemeAtelier\Postify\Admin\Views;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;
use ThemeAtelier\Postify\Admin\Views\Generator\PostifyTimeline;
use ThemeAtelier\Postify\Admin\Views\Generator\PostifyLayout;
use ThemeAtelier\Postify\Admin\Views\Generator\PostifyFilterPost;
use ThemeAtelier\Postify\Admin\Views\Generator\PostifyDisplay;
use ThemeAtelier\Postify\Admin\Views\Generator\PostifyCarousel;
use ThemeAtelier\Postify\Admin\Views\Generator\PostifyTypography;
use ThemeAtelier\Postify\Admin\Views\Generator\PostifyShortcode;
use ThemeAtelier\Postify\Admin\Views\Generator\PostifyDetailSettings;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

class PostifyMetaboxes
{
	/**
	 * Layout Metabox function.
	 *
	 * @param string $prefix The meta-key for this metabox.
	 * @return void
	 */
	public static function layout_metabox($prefix)
	{
		/**
		 * Preview metabox.
		 *
		 * @param string $prefix The metabox main Key.
		 * @return void
		 */
		SchemaRegistry::createMetabox(
			'ta_postify_live_preview',
			array(
				'title'             => __('Live Preview', 'postify'),
				'post_type'         => 'postify_view',
				'show_restore'      => false,
				'postify_shortcode' => false,
				'context'           => 'normal',
			)
		);
		SchemaRegistry::createSection(
			'ta_postify_live_preview',
			array(
				'fields' => array(
					array(
						'type' => 'preview',
					),
				),
			)
		);
		SchemaRegistry::createMetabox(
			$prefix,
			array(
				'title'        => esc_html__('Postify', 'postify'),
				'post_type'    => 'postify_view',
				'show_restore' => false,
				'context'      => 'normal',
				'theme'      => 'light',
			)
		);

		PostifyLayout::section($prefix);
	}

	/**
	 * Option Metabox function
	 *
	 * @param string $prefix The metabox key.
	 * @return void
	 */
	public static function option_metabox($prefix)
	{
		SchemaRegistry::createMetabox(
			$prefix,
			array(
				'title'        	=> esc_html__('View Options', 'postify'),
				'post_type'    	=> 'postify_view',
				'show_restore' 	=> false,
				'nav'        	=> 'inline',
				'theme'        	=> 'light',
			)
		);

		PostifyFilterPost::section($prefix);
		PostifyDisplay::section($prefix);
		PostifyCarousel::section($prefix);
		PostifyTimeline::section($prefix);
		PostifyDetailSettings::section($prefix);
		PostifyTypography::section($prefix);
	}
	/**
	 * Shortcode Metabox function
	 *
	 * @param string $prefix The metabox key.
	 * @return void
	 */
	public static function shortcode_metabox($prefix)
	{
		SchemaRegistry::createMetabox(
			$prefix,
			array(
				'title'        => esc_html__('Postify', 'postify'),
				'post_type'    => 'postify_view',
				'context'      => 'side',
				'show_restore' => false,
			)
		);

		PostifyShortcode::section($prefix);
	}
}
