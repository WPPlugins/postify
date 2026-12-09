<?php

/**
 * The main class for Settings configurations.
 *
 * @package Postify
 * @subpackage Postify/admin/views
 */

namespace ThemeAtelier\Postify\Admin\Views;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;
use ThemeAtelier\Postify\Admin\Views\Settings\PostifyAdvanced;
use ThemeAtelier\Postify\Admin\Views\Settings\PostifyArchivePages;
use ThemeAtelier\Postify\Admin\Views\Settings\PostifyAccessibility;
use ThemeAtelier\Postify\Admin\Views\Settings\PostifyColorScheme;
use ThemeAtelier\Postify\Admin\Views\Settings\PostifyCustomCSS;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;

if (! defined('ABSPATH')) {
	die;
} // Cannot access pages directly.

/**
 * Settings.
 */
class PostifySettings
{

	/**
	 * Create a settings page.
	 *
	 * @param string $prefix The settings.
	 * @return void
	 */
	public static function settings($prefix)
	{

		$capability = PostifyFunctions::postify_dashboard_capability();

		SchemaRegistry::createOptions(
			$prefix,
			array(
				'menu_title'       => esc_html__('Settings', 'postify'),
				'menu_parent'      => 'edit.php?post_type=postify_view',
				'menu_type'        => 'submenu', // menu, submenu, options, theme, etc.
				'menu_slug'        => 'postify-settings',
				'theme'            => 'light',
				'show_all_options' => false,
				'show_search'      => false,
				'show_footer'      => false,
				'show_bar_menu'    => false,
				'class'            => 'postify-settings',
				'framework_title'  => esc_html__('Postify', 'postify'),
				'menu_capability'  => $capability,
			)
		);
		PostifyColorScheme::section($prefix);
		PostifyCustomCSS::section($prefix);
		PostifyAccessibility::section($prefix);
		// These calls are the tab order: each one appends a section, and the
		// rail lists them in the order they arrive.
		PostifyAdvanced::section($prefix);
		// Added once post types are registered, before Advanced.
		PostifyArchivePages::section($prefix);
	}
}
