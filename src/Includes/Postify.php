<?php

namespace ThemeAtelier\Postify\Includes;

use ThemeAtelier\Postify\Admin\Admin;
use ThemeAtelier\Postify\Admin\Postify_Element_Shortcode_Block;
use ThemeAtelier\Postify\Includes\Import_Export;
use ThemeAtelier\Postify\Includes\Loader;
use ThemeAtelier\Postify\Admin\GutenbergBlock\Gutenberg_Block_Init;
use ThemeAtelier\Postify\Frontend\Frontend;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link      https://themeatelier.net
 * @since      1.0.0
 *
 * @package    Postify
 * @subpackage Postify/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Postify
 * @subpackage Postify/includes
 * @author     ThemeAtelier <themeatelierbd@gmail.com>
 */
class Postify
{
    /**
     * The unique identifier of this plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $plugin_name    The string used to uniquely identify this plugin.
     */
    protected $plugin_name = POSTIFY_BASENAME;

    /**
     * The current version of the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $version    The current version of the plugin.
     */
    protected $version;

    /**
     * Main Loader.
     *
     * The loader that's responsible for maintaining and registering all hooks that empowers
     * the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var object
     */
    protected $loader;

    /**
     * Define the core functionality of the plugin.
     *
     * Set the plugin name and the plugin version that can be used throughout the plugin.
     * Load the dependencies, define the locale, and set the hooks for the admin area and
     * the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function __construct()
    {
        new Admin(POSTIFY_BASENAME, POSTIFY_VERSION);
        new Frontend();
        $this->load_dependencies();
        $this->init_filters();
        $this->init_actions();
    }

    /**
     * Initialize WordPress filter hooks
     *
     * @return void
     */
    public function init_filters()
    {
        // Gutenberg Block.
        if (version_compare($GLOBALS['wp_version'], '5.3', '>=')) {
            new Gutenberg_Block_Init();
        }

        // Elementor shortcode block.
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        if ((is_plugin_active('elementor/elementor.php') || is_plugin_active_for_network('elementor/elementor.php'))) {
            new Postify_Element_Shortcode_Block();
        }
    }

    public function postify_redirect_to()
    {
        if (get_transient('ta_postify_activation_redirect')) {
            delete_transient('ta_postify_activation_redirect');
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
            if (! is_network_admin() && ! isset($_GET['activate-multi'])) {
                wp_safe_redirect(admin_url('admin.php?page=postify') . '#/settings');
                exit;
            }
        }
    }



    /**
     * Define constant if not already set
     *
     * @since 2.2.0
     *
     * @param string      $name Define constant.
     * @param string|bool $value Define constant.
     */
    public function define($name, $value)
    {
        if (!defined($name)) {
            define($name, $value); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- Only ever called with the plugin-prefixed constant names.
        }
    }

    /**
     * Load the required dependencies for this plugin.
     *
     * Include the following files that make up the plugin:
     *
     * - Postify_Loader. Orchestrates the hooks of the plugin.
     * - Postify_i18n. Defines internationalization functionality.
     * - Postify_Admin. Defines all hooks for the admin area.
     * - Postify_Public. Defines all hooks for the public side of the site.
     *
     * Create an instance of the loader which will be used to register the hooks
     * with WordPress.
     *
     * @since    1.0.0
     * @access   private
     */
    private function load_dependencies()
    {

        /**
         * The class responsible for orchestrating the actions and filters of the
         * core plugin.
         */
        $this->loader = new Loader();
    }

    /**
     * Add postify admin columns.
     *
     * @since 2.0.0
     * @return statement
     */
    public function filter_postify_admin_column()
    {

        $admin_columns['cb']         = '<input type="checkbox" />';
        $admin_columns['title']      = esc_html__('Title', 'postify');
        $admin_columns['shortcode']  = esc_html__('Shortcode', 'postify');
        $admin_columns['postify_layout'] = esc_html__('Layout', 'postify');
        $admin_columns['date']       = esc_html__('Date', 'postify');

        return $admin_columns;
    }

    /**
     * Display admin columns for Postify views.
     *
     * @param mix    $column The columns.
     * @param int    $view_id The view ID.
     * @return void
     */
    public function display_postify_admin_fields($column, $view_id)
    {


        $postify_layouts     = get_post_meta($view_id, 'ta_postify_layouts', true);
        $layout_preset = isset($postify_layouts['postify_layout_preset']) ? $postify_layouts['postify_layout_preset'] : '';
        switch ($column) {
            case 'shortcode':
                $column_field = '<input  class="postify_input" style="width: 230px;padding: 4px 8px;cursor: pointer;" type="text" onClick="this.select();" readonly="readonly" value="[postify id=&quot;' . $view_id . '&quot;]"/> <div class="postify-after-copy-text"><i class="icofont-check-circled"></i> ' . esc_html__('Shortcode Copied to Clipboard!', 'postify') . ' </div>';
                echo wp_kses(
                    $column_field,
                    array(
                        'input' => array(
                            'class'   => true,
                            'style'   => true,
                            'type'    => true,
                            'onClick' => true,
                            'readonly' => true,
                            'value'   => true,
                        ),
                        'div' => array(
                            'class' => true,
                        ),
                        'i' => array(
                            'class' => true,
                        ),
                    )
                );
                break;
            case 'postify_layout':
                $layout = ucwords(str_replace('_layout', ' ', $layout_preset));
                echo esc_html($layout);
                break;
        } // end switch.
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     *
     * @since    1.0.0
     */
    public function run()
    {
        $this->loader->run();
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     *
     * @since     1.0.0
     * @return    string    The name of the plugin.
     */
    public function get_plugin_name()
    {
        return $this->plugin_name;
    }

    /**
     * The reference to the class that orchestrates the hooks with the plugin.
     *
     * @since     1.0.0
     * @return    Postify_Loader    Orchestrates the hooks of the plugin.
     */
    public function get_loader()
    {
        return $this->loader;
    }

    /**
     * Retrieve the version number of the plugin.
     *
     * @since     1.0.0
     * @return    string    The version number of the plugin.
     */
    public function get_version()
    {
        return $this->version;
    }

    /**
     * Initialize WordPress action hooks
     *
     * @return void
     */
    private function init_actions()
    {
        // The activation transient is set from register_activation_hook() in the main
        // plugin file — the `activated_plugin` hook can't reach this class because it
        // isn't loaded during the activation request. We only consume it here.
        add_action('admin_init', [$this, 'postify_redirect_to']);

        add_filter('manage_postify_view_posts_columns', [$this, 'filter_postify_admin_column']);
        add_action('manage_postify_view_posts_custom_column', [$this, 'display_postify_admin_fields'], 10, 2);

        // Import Export.
        $import_export = new Import_Export($this->get_plugin_name(), $this->get_version());

        add_action('wp_ajax_postify_export_shortcodes', array($import_export, 'export_shortcodes'));
        add_action('wp_ajax_postify_import_shortcodes', array($import_export, 'import_shortcodes'));

        // Settings Import Export.
        add_action('wp_ajax_postify_export_settings', array($import_export, 'export_settings'));
        add_action('wp_ajax_postify_import_settings', array($import_export, 'import_settings'));
    }
}
