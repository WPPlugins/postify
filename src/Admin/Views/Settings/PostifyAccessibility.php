<?php

namespace ThemeAtelier\Postify\Admin\Views\Settings;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The accessibility setting class.
 */
class PostifyAccessibility
{
	/**
	 * Accessibility setting section.
	 *
	 * @param string $prefix The settings.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'          => 'accessibility',
				'title'  => esc_html__('Accessibility', 'postify'),
				'icon'   => 'icofont-transparent',
				'fields' => array(
					array(
						'id'         => 'accessibility',
						'type'       => 'switcher',
						'title'      => esc_html__('Carousel Accessibility', 'postify'),
						'text_on'    => esc_html__('Enabled', 'postify'),
						'text_off'   => esc_html__('Disabled', 'postify'),
						'text_width' => 100,
						'default'    => true,
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Enable accessibility support for carousel navigation and screen readers.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/accessibility/?ref=1') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
					),
					array(
						'id'         => 'prev_slide_message',
						'type'       => 'text',
						'title'      => esc_html__('Previous Slide Message', 'postify'),
						'default'    => esc_html__('Previous slide', 'postify'),
						'dependency' => array('accessibility', '==', 'true'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Accessible label announced when navigating to the previous slide.', 'postify') . '</div>',
					),
					array(
						'id'         => 'next_slide_message',
						'type'       => 'text',
						'title'      => esc_html__('Next Slide Message', 'postify'),
						'default'    => esc_html__('Next slide', 'postify'),
						'dependency' => array('accessibility', '==', 'true'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Accessible label announced when navigating to the next slide.', 'postify') . '</div>',
					),
					array(
						'id'         => 'first_slide_message',
						'type'       => 'text',
						'title'      => esc_html__('First Slide Message', 'postify'),
						'default'    => esc_html__('This is the first slide', 'postify'),
						'dependency' => array('accessibility', '==', 'true'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Message announced when the first slide is reached.', 'postify') . '</div>',
					),
					array(
						'id'         => 'last_slide_message',
						'type'       => 'text',
						'title'      => esc_html__('Last Slide Message', 'postify'),
						'default'    => esc_html__('This is the last slide', 'postify'),
						'dependency' => array('accessibility', '==', 'true'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Message announced when the last slide is reached.', 'postify') . '</div>',
					),
					array(
						'id'         => 'pagination_bullet_message',
						'type'       => 'text',
						'title'      => esc_html__('Pagination Bullet Message', 'postify'),
						'default'    => esc_html__('Go to slide {{index}}', 'postify'),
						'dependency' => array('accessibility', '==', 'true'),
						'title_help' => '<div class="postify-info-desc">' . esc_html__('Accessible text announced for each pagination bullet. {{index}} will be replaced by slide number.', 'postify') . '</div>',
					),
				),
			)
		);
	}
}
