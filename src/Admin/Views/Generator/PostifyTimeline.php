<?php

namespace ThemeAtelier\Postify\Admin\Views\Generator;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The Timeline building class.
 */

class PostifyTimeline
{
	/**
	 * Timeline section metabox.
	 *
	 * @param string $prefix The metabox key.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'     => 'timeline-controls',
				'title'  => esc_html__('Timeline Controls', 'postify'),
				'icon'   => 'icofont-settings',
				'class'   => 'timeline_controls',
				'fields' => array(
					array(
						'id'       => 'vertical_timeline_style',
						'type'     => 'layout_preset',
						'title'    => esc_html__('Vertical Timeline Style', 'postify'),
						'subtitle' => esc_html__('Choose a design style for the vertical timeline layout.', 'postify'),
						'options'  => array(
							'style_01'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/timeline.svg',
								'text'  => esc_html__('Style 01', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'vertical-timeline/#vertical_style_01',
							),
							'style_02'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/vertical-timeline-2.svg',
								'text'  => esc_html__('Style 02', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'vertical-timeline/#vertical_style_02',
							),
							'style_03'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/vertical-timeline-3.svg',
								'text'  => esc_html__('Style 03', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'vertical-timeline/#vertical_style_03',
							),
							'style_04'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/vertical-timeline-4.svg',
								'text'  => esc_html__('Style 04', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'vertical-timeline/#vertical_style_04',
							),
							'style_05'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/vertical-timeline-5.svg',
								'text'  => esc_html__('Style 05', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'vertical-timeline/#vertical_style_05',
							),
						),
						'default'    => 'style_01',
						'dependency' => array('postify_layout_preset|timeline_style', 'any|any', 'timeline|vertical', true),
					),
					array(
						'id'      => 'horizontal_timeline_style',
						'type'    => 'layout_preset',
						'title'   => esc_html__('Horizontal Timeline Style', 'postify'),
						'subtitle'   => esc_html__('Choose a design style for the horizontal timeline layout.', 'postify'),
						'class'   => 'postify-timeline-style',
						'options' => array(
							'style_01'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/horizontal-timeline.svg',
								'text'  => esc_html__('Style 01', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'vertical-timeline/#vertical_style_01',
							),
							'style_04'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/horizontal-timeline-top.svg',
								'text'  => esc_html__('Style 02', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'horizontal-timeline/#vertical_style_02',
							),
							'style_05'  => array(
								'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/horizontal-timeline-bottom.svg',
								'text'  => esc_html__('Style 03', 'postify'),
								'option_demo_url' => POSTIFY_DEMO_URL . 'horizontal-timeline/#vertical_style_03',
							),
						),
						'default'    => 'style_01',
						'dependency' => array('postify_layout_preset|timeline_style', 'any|any', 'timeline|horizontal', true),
					),
					array(
						'id'         => 'timeline_show_month_separator',
						'type'       => 'switcher',
						'title'      => esc_html__('Month/Year Separator', 'postify'),
						'subtitle'   => esc_html__('Show a month and year label on the timeline line between post groups.', 'postify'),
						'default'    => false,
						'text_on'    => esc_html__('Enabled', 'postify'),
						'text_off'   => esc_html__('Disabled', 'postify'),
						'text_width' => 94,
						'dependency' => array('postify_layout_preset|timeline_style', 'any|==', 'timeline|vertical', true),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Timeline Colors', 'postify'),
						'dependency' => array('postify_layout_preset|timeline_style', 'any|any', 'timeline|vertical,horizontal', true),
					),
					array(
						'id'         => 'date_badge_color',
						'type'       => 'color',
						'title'      => esc_html__('Date Badge Color', 'postify'),
						'subtitle'   => esc_html__('Background color for the month and year badge (for example, "Jun 2026") shown above each post group.', 'postify'),
						'dependency' => array('postify_layout_preset|timeline_style|timeline_show_month_separator', 'any|==|==', 'timeline|vertical|true', true),
					),
					array(
						'id'         => 'timeline_line_thickness',
						'type'       => 'spacing',
						'title'      => esc_html__('Timeline Line Thickness', 'postify'),
						'subtitle'   => esc_html__('Controls the thickness of the timeline line. In vertical layout it works as line width, and in horizontal layout it works as line height.', 'postify'),
						'units'    => array('px'),
						'all'      => true,
						'default'  => array(
							'all' => '5',
						),
						'dependency' => array('postify_layout_preset|timeline_style', 'any|any', 'timeline|vertical,horizontal', true),
					),
					array(
						'id'         => 'timeline_line_color',
						'type'       => 'color',
						'title'      => esc_html__('Timeline Line Color', 'postify'),
						'subtitle'   => esc_html__('Color of the vertical/horizontal line that runs through the timeline and connects every post.', 'postify'),
						'dependency' => array('postify_layout_preset|timeline_style', 'any|any', 'timeline|vertical,horizontal', true),
					),
					array(
						'id'         => 'event_dot_color',
						'type'       => 'color',
						'title'      => esc_html__('Post Dot Color', 'postify'),
						'subtitle'   => esc_html__('Color of the round dot marker shown next to each post on the timeline line.', 'postify'),
						'dependency' => array('postify_layout_preset|timeline_style', 'any|any', 'timeline|vertical,horizontal', true),
					),
					array(
						'id'         => 'timeline_navigation_color',
						'type'       => 'color',
						'title'      => esc_html__('Timeline Navigation Background', 'postify'),
						'subtitle'   => esc_html__('Color of the navigation next prev button background color.', 'postify'),
						'dependency' => array('postify_layout_preset|timeline_style', 'any|any', 'timeline|horizontal', true),
					),
				),
			)
		); // Carousel Controls section end.
	}
}
