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
							),
							'slider'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/slider_layout.svg',
								'text'  => esc_html__('Slider', 'postify'),
							),
							'grid_layout'      => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/grid.svg',
								'text'  => esc_html__('Grid', 'postify'),
							),
							'minimal_list'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/list-minimal.svg',
								'text'  => esc_html__('Minimal List', 'postify'),
							),
							'timeline'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/timeline.svg',
								'text'  => esc_html__('Timeline', 'postify'),
							),
							'masonry_layout'      => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/masonry.svg',
								'text'  => esc_html__('Masonry', 'postify'),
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
							),
							'horizontal'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/horizontal-timeline.svg',
								'text'  => esc_html__('Horizontal', 'postify'),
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
							),
							'ticker'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/ticker.svg',
								'text'  => esc_html__('Ticker', 'postify'),
							),
							'center'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/centered.svg',
								'text'  => esc_html__('Center', 'postify'),
							),
							'multi_row'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/multi-row.svg',
								'text'  => esc_html__('Multi Row', 'postify'),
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
