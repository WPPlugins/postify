<?php

namespace ThemeAtelier\Postify\Admin\Views\Generator;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The Typography class.
 */
class PostifyTypography
{

	/**
	 * Typography section metabox.
	 *
	 * @param string $prefix The metabox key.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'     => 'typography',
				'title'           => esc_html__('Typography', 'postify'),
				'icon'            => 'icofont-font',
				'enqueue_webfont' => true,
				'fields'          => array(
					array(
						 'type'    => 'notice',
						 'style'   => 'info',
						 'content' => sprintf(
							/* translators: 1: opening tag of the demo link, 2: closing tag of the demo link, 3: opening tag of the docs link, 4: closing tag of the docs link. */
							__('In this section, you can customize the typography settings for various elements of your post showcase. Check %1$sDemo →%2$s and %3$sDocs →%4$s for guidance on using these typography options effectively.', 'postify'),
							'<a target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'custom-typography-and-styling/') . '"><b>',
							'</b></a>',
							'<a target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'demo/typography/') . '"><b>',
							'</b></a>'
						),
						 'class'  => 'postify-info-box',
					),

					array(
						'id'         => 'section_title_typography',
						'type'       => 'typography',
						'title'      => esc_html__('Section Title', 'postify'),
						'subtitle'   => esc_html__('Set post showcase section title font properties.', 'postify'),
						'title_help' => '<div class="postify-info-label">' . esc_html__('Set typography options for the section title, including font, size, and line height.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/typography/?ref=1') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'default'    => array(
							'color'              => '',
							'font-family'        => '',
							'font-weight'        => '',
							'subset'             => '',
							'font-size'          => '24',
							'tablet-font-size'   => '20',
							'mobile-font-size'   => '18',
							'line-height'        => '32',
							'tablet-line-height' => '28',
							'mobile-line-height' => '26',
							'letter-spacing'     => '0',
							'text-align'         => 'inherit',
							'text-transform'     => 'none',
							'type'               => '',
							'unit'               => 'px',
						),
						'dependency' => array('section_title', '==', 'true', 'all'),
						
					),
					array(
						'id'          => 'event_title_typography',
						'type'        => 'typography',
						'title'       => esc_html__('Title', 'postify'),
						'subtitle'  => esc_html__('Set typography for individual post titles, including hover color.', 'postify'),
						'hover_color' => true,
						'default'     => array(
							'color'              => '',
							'hover_color'        => '',
							'font-family'        => '',
							'font-weight'        => '',
							'subset'             => '',
							'font-size'          => '22',
							'tablet-font-size'   => '18',
							'mobile-font-size'   => '16',
							'line-height'        => '32',
							'tablet-line-height' => '26',
							'mobile-line-height' => '24',
							'letter-spacing'     => '0',
							'text-align'         => 'inherit',
							'text-transform'     => 'none',
							'type'               => '',
							'unit'               => 'px',
						),
						'dependency'  => array('show_event_title', '==', 'true', 'all'),
						
					),
					array(
						'id'          => 'event_meta_typography',
						'type'        => 'typography',
						'title'       => esc_html__('Post Meta Fields', 'postify'),
						'subtitle'  => esc_html__('Set typography for post meta fields, including hover color.', 'postify'),
						'hover_color' => true,
						'default'     => array(
							'color'              => '',
							'hover_color'        => '',
							'font-family'        => '',
							'font-weight'        => '',
							'subset'             => '',
							'font-size'          => '13',
							'tablet-font-size'   => '13',
							'mobile-font-size'   => '12',
							'line-height'        => '19',
							'tablet-line-height' => '19',
							'mobile-line-height' => '18',
							'letter-spacing'     => '0',
							'text-align'         => 'inherit',
							'text-transform'     => 'none',
							'type'               => '',
							'unit'               => 'px',
						),
						'dependency'  => array('show_event_fildes', '==', 'true', 'all'),
					),
					array(
						'id'         => 'event_content_typography',
						'type'       => 'typography',
						'title'      => esc_html__('Post Content', 'postify'),
						'subtitle' =>esc_html__('Set typography for the post content block.', 'postify'),
						'default'    => array(
							'color'              => '',
							'font-family'        => '',
							'font-weight'        => '',
							'subset'             => '',
							'font-size'          => '16',
							'tablet-font-size'   => '14',
							'mobile-font-size'   => '12',
							'line-height'        => '22',
							'tablet-line-height' => '20',
							'mobile-line-height' => '18',
							'letter-spacing'     => '0',
							'text-align'         => 'inherit',
							'text-transform'     => 'none',
							'type'               => '',
							'unit'               => 'px',
						),
						'dependency' => array('show_event_content', '==', 'true', 'all'),
					),
					array(
						'id'         => 'read_more_typography',
						'type'       => 'typography',
						'title'      => esc_html__('Read More', 'postify'),
						'subtitle' => esc_html__('Set typography for the Read More button or link.', 'postify'),
						'color'      => false,
						'default'    => array(
							'font-family'        => '',
							'font-weight'        => '600',
							'subset'             => '',
							'font-size'          => '12',
							'tablet-font-size'   => '12',
							'mobile-font-size'   => '10',
							'line-height'        => '18',
							'tablet-line-height' => '18',
							'mobile-line-height' => '16',
							'letter-spacing'     => '0',
							'text-align'         => 'inherit',
							'text-transform'     => 'uppercase',
							'type'               => '',
							'unit'               => 'px',
						),
						'dependency' => array('show_event_content|show_read_more|read_more_type', '==|==|==', 'true|true|button', 'all'),
					),
					array(
						'id'       => 'custom_fields_typography',
						'type'     => 'typography',
						'title'    => esc_html__('Custom Fields', 'postify'),
						'subtitle' => esc_html__('Set typography for custom fields displayed in posts.', 'postify'),
						'default'  => array(
							'color'              => '',
							'font-family'        => '',
							'font-weight'        => '',
							'subset'             => '',
							'font-size'          => '14',
							'tablet-font-size'   => '14',
							'mobile-font-size'   => '12',
							'line-height'        => '18',
							'tablet-line-height' => '18',
							'mobile-line-height' => '16',
							'letter-spacing'     => '0',
							'text-align'         => 'inherit',
							'text-transform'     => 'none',
							'type'               => '',
							'unit'               => 'px',
						),
						'dependency' => array('show_custom_field', '==', 'true', 'all'),
					),
				), // End of fields array.
			)
		);
	}
}
