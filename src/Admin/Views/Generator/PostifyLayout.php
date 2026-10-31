<?php

namespace ThemeAtelier\Postify\Admin\Views\Generator;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The Layout building class.
 */
class PostifyLayout
{

	/**
	 * Layout metabox section.
	 *
	 * @param string $prefix The metabox key.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'fields' => array(
					// No branding banner here. The framework's metabox had no
					// chrome of its own, so the logo-and-Support strip was the
					// only thing naming the screen; the React admin has a header
					// that does that already, and a second one inside the card
					// was a band of empty space between the title and the first
					// real choice on the page.
					array(
						'id'      => 'postify_layout_preset',
						'type'    => 'layout_preset',
						'title'   => esc_html__('Layout Preset', 'postify'),
						'class'   => 'postify-layout-preset',
						'options' => array(
							'carousel_layout'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/carousel.svg',
								'text'  => esc_html__('Carousel', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'posts-carousel/',
							),
							'slider'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/slider_layout.svg',
								'text'  => esc_html__('Slider', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'posts-slider/',
							),
							'grid_layout'      => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/grid.svg',
								'text'  => esc_html__('Grid', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'posts-grid/',
							),
							'minimal_list'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/list-minimal.svg',
								'text'  => esc_html__('Minimal List', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'posts-list/',
							),
							'timeline'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/timeline.svg',
								'text'  => esc_html__('Timeline', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'posts-timeline/',
							),
							'masonry_layout'      => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/masonry.svg',
								'text'  => esc_html__('Masonry', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'posts-masonry/',
							),
						),
						'default' => 'carousel_layout',
					),
					array(
						'id'      => 'timeline_style',
						'type'    => 'layout_preset',
						'title'   => esc_html__('Timeline Style', 'postify'),
						'class'   => 'postify_sub_preset',
						'options' => array(
							'vertical'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/timeline.svg',
								'text'  => esc_html__('Vertical', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'vertical-timeline/',
							),
							'horizontal'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/horizontal-timeline.svg',
								'text'  => esc_html__('Horizontal', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'horizontal-timeline/',
							),
						),
						'default' => 'vertical',
						'dependency' => array('postify_layout_preset', '==', 'timeline'),
					),
					array(
						'id'      => 'carousel_style',
						'type'    => 'layout_preset',
						'title'   => esc_html__('Carousel Style', 'postify'),
						'class'   => 'postify_sub_preset',
						'options' => array(
							'standard'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/carousel.svg',
								'text'  => esc_html__('Standard', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'posts-carousel/',
							),
							'ticker'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/ticker.svg',
								'text'  => esc_html__('Ticker', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'posts-ticker-carousel/',
							),
							'center'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/centered.svg',
								'text'  => esc_html__('Center', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'center-carousel/',
							),
							'multi_row'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/multi-row.svg',
								'text'  => esc_html__('Multi Row', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'multi-row-carousel/',
							),
						),
						'default' => 'standard',
						'dependency' => array('postify_layout_preset', '==', 'carousel_layout'),
					),
				), // End of fields array.
			)
		);
	}
}
