<?php

namespace ThemeAtelier\Postify\Admin\Views\Settings;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

class PostifyCustomCSS
{

	/**
	 * Custom CSS & JS settings.
	 *
	 * @param string $prefix The settings.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'          => 'custom_css_js',
				'title'  => esc_html__('Custom CSS & JS', 'postify'),
				'icon'   => 'icofont-file-css',
				'fields' => array(
					array(
						'id'       => 'postify_custom_css',
						'type'     => 'code_editor',
						'title'    => esc_html__('Custom CSS', 'postify'),
						'settings' => array(
							'icon'  => 'icofont-edit',
							'theme' => 'mbo',
							'mode'  => 'css',
						),
					),
					array(
						'id'       => 'postify_custom_js',
						'type'     => 'code_editor',
						'title'    => esc_html__('Custom JavaScript', 'postify'),
						'settings' => array(
							'icon'  => 'icofont-edit',
							'theme' => 'monokai',
							'mode'  => 'javascript',
						),
					),
				),
			)
		);
	}
}
