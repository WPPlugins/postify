<?php

/**
 * The main class for tools configurations.
 *
 * @package Postify
 * @subpackage Postify/admin/views
 */

namespace ThemeAtelier\Postify\Admin\Views;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;

if (! defined('ABSPATH')) {
    die;
} // Cannot access directly.

class PostifyTools
{

    /**
     * Create a tools page.
     *
     * @return void
     */
    public static function settings($prefix)
    {
        $capability = PostifyFunctions::postify_dashboard_capability();
        SchemaRegistry::createOptions(
            $prefix,
            array(
                'menu_title'       => esc_html__('Tools', 'postify'),
                'menu_parent'      => 'edit.php?post_type=postify_view',
                'menu_type'        => 'submenu', // menu, submenu, options, theme, etc.
                'menu_slug'        => 'postify-tools',
                'theme'            => 'light',
                'show_all_options' => false,
                'show_search'      => false,
                'show_footer'      => false,
                'show_bar_menu'    => false,
                'class'            => 'postify-settings postify_tools_page',
                'menu_icon'       => 'icofont-tools',
                'framework_title'  => esc_html__('Tools', 'postify'),
                'menu_capability'  => $capability,
                'show_reset_all'  => false,
                'show_reset_section'  => false,
                'save_defaults'  => false,
                'sticky_header'  => false,

            )
        );
        SchemaRegistry::createSection(
            $prefix,
            array(
                'title'  => esc_html__('Postify Views', 'postify'),
                'icon'   => 'icofont-exchange',
                'fields' => array(
                    array(
                        'type'    => 'subheading',
                        'content' => esc_html__('Export', 'postify'),
                    ),
                    array(
                        'id'       => 'postify_what_export',
                        'type'     => 'radio',
                        'class'    => 'postify_what_export',
                        'title'    => esc_html__('Choose What To Export', 'postify'),
                        'multiple' => false,
                        'options'  => array(
                            'all_shortcodes'      => esc_html__('All Postify Views (Shortcodes)', 'postify'),
                            'selected_shortcodes' => esc_html__('Selected Postify Views (Shortcodes)', 'postify'),
                        ),
                        'default'  => 'all_shortcodes',
                        'sanitize' => 'postify_sanitize_text',
                    ),
                    array(
                        'id'          => 'postify_post',
                        'class'       => 'postify_post_id',
                        'type'        => 'select',
                        'title'       => ' ',
                        'options'     => 'posts',
                        'chosen'      => true,
                        'sortable'    => false,
                        'multiple'    => true,
                        'placeholder' => esc_html__('Choose postify view(s)', 'postify'),
                        'query_args'  => array(
                            'post_type'      => 'postify_view',
                            'posts_per_page' => -1,
                        ),
                        'dependency'  => array('postify_what_export', '==', 'selected_shortcodes', true),
                    ),
                    array(
                        'id'       => 'export',
                        'class'    => 'postify_export',
                        'type'     => 'button_set',
                        'title'    => ' ',
                        'sanitize' => 'postify_sanitize_text',
                        'options'  => array(
                            '' => 'Export',
                        ),
                    ),
                    array(
                        'type'    => 'subheading',
                        'content' => esc_html__('Import', 'postify'),
                    ),
                    array(
                        'class' => 'postify_import',
                        'type'  => 'custom_import',
                        'title' => esc_html__('Import JSON File To Upload', 'postify'),
                    ),
                ),
            )
        );
        SchemaRegistry::createSection(
            $prefix,
            array(
                'title'  => esc_html__('Settings', 'postify'),
                'icon'   => 'icofont-gear',
                'fields' => array(
                    array(
                        'class' => 'postify_settings_backup',
                        'type'  => 'settings_backup',
                        'title' => esc_html__('Export / Import Settings', 'postify'),
                        'desc'  => esc_html__('Back up everything configured on the Postify Settings page, or restore it from a previously exported JSON file.', 'postify'),
                    ),
                ),
            )
        );
    }
}
