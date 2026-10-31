<?php

/**
 * Views class for Shortcode generator options.
 *
 * @link       https://themeatelier.net
 * @since      1.0.0
 *
 * @package postify
 * @subpackage postify/src/Admin/Views/Advance
 * @author     ThemeAtelier<themeatelierbd@gmail.com>
 */

namespace ThemeAtelier\Postify\Admin\Views;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

class GetHelp
{

    /**
     * Create Option fields for the setting options.
     *
     * @param string $prefix Option setting key prefix.
     * @return void
     */
    public static function options($prefix)
    {
        $capability = PostifyFunctions::postify_dashboard_capability();
        SchemaRegistry::createOptions(
            $prefix,
            array(
                'menu_title'       => esc_html__('Help', 'postify'),
                'menu_parent'      => 'edit.php?post_type=postify_view',
                'menu_type'        => 'submenu', // menu, submenu, options, theme, etc.
                'menu_slug'        => 'postify-help',
                'theme'            => 'light',
                'show_all_options' => false,
                'show_search'      => false,
                'show_footer'      => false,
                'show_bar_menu'    => false,
                'class'            => 'postify-settings postify_help_page',
                'menu_icon'       => 'icofont-help',
                'framework_title'  => esc_html__('Help', 'postify'),
                'menu_capability'  => $capability,
                'show_reset_all'  => false,
                'show_reset_section'  => false,
                'save_defaults'  => false,
                'sticky_header'  => false,
            )
        );
        
        //
        // Field: advance
        //
        SchemaRegistry::createSection($prefix, array(
            'title'       => esc_html__('GET HELP', 'postify'),
            'icon'        => 'icofont-life-buoy',

            'fields'      => array(
                array(
                    'id'   => 'ta_help',
                    'type' => 'ta_help',
                ),
            )
        ));
    }
}
