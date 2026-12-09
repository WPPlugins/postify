<?php

/**
 * The admin-facing functionality of the plugin.
 *
 * @link       https://themeatelier.net
 * @since      1.0.0
 *
 * @package postify
 * @subpackage postify/Admin
 * @author     ThemeAtelier<themeatelierbd@gmail.com>
 */

namespace ThemeAtelier\Postify\Admin;

use ThemeAtelier\Postify\Admin\Assets;
use ThemeAtelier\Postify\Admin\DBUpdates;
use ThemeAtelier\Postify\Admin\Rest\LayoutsRest;
use ThemeAtelier\Postify\Admin\Rest\SettingsRest;
use ThemeAtelier\Postify\Admin\Rest\ToolsRest;
use ThemeAtelier\Postify\Admin\Postify_Duplicator;
use ThemeAtelier\Postify\Admin\Preview\Preview;
use ThemeAtelier\Postify\Admin\Views\PostifyMetaboxes;
use ThemeAtelier\Postify\Admin\Views\PostifySettings;
use ThemeAtelier\Postify\Admin\Views\PostifyTools;
use ThemeAtelier\Postify\Admin\Views\GetHelp;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

class Admin
{
    private $plugin_name;
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param      string    $plugin_name       The name of this plugin.
     * @param      string    $version    The version of this plugin.
     */
    public function __construct($plugin_name, $version)
    {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        add_action('init', array($this, 'register_postify_post_type'));
        add_action('admin_menu', array($this, 'register_admin_menu'));
        add_action('admin_init', array($this, 'redirect_classic_screens_to_spa'));
        add_action('admin_head', array($this, 'suppress_admin_notices'));
        new DBUpdates();

        // A per-term "Postify Layout" on category, tag and taxonomy screens.
        // Late on `init`, once every taxonomy is registered.
        if (is_admin()) {
            add_action('init', array(PostifyTermLayout::class, 'init'), PHP_INT_MAX);
        }

        // The React admin: its asset loader and the REST controllers that feed
        // it. Each controller hooks itself onto `rest_api_init`.
        new Assets();
        new SettingsRest();
        new LayoutsRest();
        new ToolsRest();

        new Preview();
        new Postify_Duplicator();

        // Move initialization to after_setup_theme hook
        add_action('after_setup_theme', array($this, 'init_components'));

        // Show a view whose stored preset is not one of the six layouts Postify
        // offers (an import from Eventful, say) as the layout it actually renders
        // as, so the editor and the front end agree. See PostifyFunctions::postify_resolve_layout().
        if (is_admin()) {
            add_filter('get_post_metadata', array($this, 'normalize_layout_meta_for_admin'), 10, 4);
        }


        $active_plugins = get_option('active_plugins');
        foreach ($active_plugins as $active_plugin) {
            $_temp = strpos($active_plugin, 'postify.php');
            if (false != $_temp) {
                add_filter('admin_footer_text', array($this, 'postify_admin_footer'), 1, 2);
                add_filter('plugin_action_links_' . $active_plugin, array($this, 'postify_plugin_action_links'));
                add_filter('plugin_row_meta', array($this, 'after_postify_row_meta'), 10, 4);
            }
        }
    }

    public function init_components()
    {
        PostifyMetaboxes::layout_metabox('ta_postify_layouts');
        PostifyMetaboxes::option_metabox('ta_postify_view_options');
        PostifyMetaboxes::shortcode_metabox('ta_postify_display_shortcode');
        PostifySettings::settings('ta_postify_options');
        PostifyTools::settings('postify_tools');
        GetHelp::options('ch_help');
    }

    /**
     * Normalize preset values stored in ta_postify_layouts that Postify does not
     * offer, so the editor shows the layout the view really renders as.
     *
     * Legacy single-value carousel modes (`ticker`, `center`, `multi-rows`)
     * become the (carousel_layout, carousel_style) pair; any other unknown
     * preset becomes Grid. Nothing is written: the stored value only changes
     * when the user saves the view.
     *
     * Returning null lets WordPress fall through to the real meta read; we only intervene
     * to mutate the value AFTER WordPress fetches it. Because get_post_metadata fires
     * BEFORE the actual DB read, we re-read once unfiltered, mutate, and short-circuit.
     *
     * @param mixed  $value     The pre-filtered meta value (null = continue).
     * @param int    $object_id Post ID.
     * @param string $meta_key  Meta key being requested.
     * @param bool   $single    Whether a single value is requested.
     * @return mixed Filtered value or null to continue.
     */
    public function normalize_layout_meta_for_admin($value, $object_id, $meta_key, $single)
    {
        if ('ta_postify_layouts' !== $meta_key || !$single) {
            return $value;
        }

        // Avoid infinite recursion when we re-read below.
        static $reentering = false;
        if ($reentering) {
            return $value;
        }
        $reentering = true;
        $stored     = get_post_meta($object_id, $meta_key, true);
        $reentering = false;

        if (!is_array($stored) || empty($stored['postify_layout_preset'])) {
            return $value;
        }

        list($layout_preset, $carousel_style) = PostifyFunctions::postify_resolve_layout($stored);

        if ($layout_preset === $stored['postify_layout_preset']) {
            return $value;
        }

        $stored['postify_layout_preset'] = $layout_preset;
        $stored['carousel_style']        = $carousel_style;

        // get_post_metadata expects an array-of-values when $single is false, single value when true.
        // We're inside $single===true branch, so return as a single-value array per WP convention
        // (the framework will read [0] from this — see get_metadata_raw).
        return array($stored);
    }


    /**
     * Register the Postify admin menu.
     *
     * One top-level page hosts the whole React application; every submenu entry
     * points at a route inside it. The `#/…` fragments never reach PHP, so all
     * of them resolve to the same page callback and the router picks the view —
     * which is what makes sidebar navigation an in-place render rather than a
     * page load.
     *
     * @since 2.4.0
     * @return void
     */
    public function register_admin_menu()
    {
        $capability = PostifyFunctions::postify_dashboard_capability();

        add_menu_page(
            esc_html__('Postify', 'postify'),
            esc_html__('Postify', 'postify'),
            $capability,
            Assets::PAGE_SLUG,
            array($this, 'render_react_app'),
            'dashicons-grid-view',
            26
        );

        // Replaces the duplicate first item WordPress generates for a top-level
        // menu by reusing the parent slug.
        add_submenu_page(
            Assets::PAGE_SLUG,
            esc_html__('All Layouts', 'postify'),
            esc_html__('All Layouts', 'postify'),
            $capability,
            Assets::PAGE_SLUG,
            array($this, 'render_react_app')
        );

        $routes = array(
            'views/new'      => esc_html__('Add New Layout', 'postify'),
            'settings'       => esc_html__('Settings', 'postify'),
            'tools'          => esc_html__('Tools', 'postify'),
            'help'           => esc_html__('Get Help', 'postify'),
        );

        foreach ($routes as $route => $title) {
            add_submenu_page(
                Assets::PAGE_SLUG,
                $title,
                $title,
                $capability,
                Assets::PAGE_SLUG . '#/' . $route,
                array($this, 'render_react_app')
            );
        }
    }

    /**
     * The mount point for the React application.
     *
     * Every Postify admin screen renders this same empty element; which view
     * appears inside it is decided by the router from the URL fragment.
     *
     * @since 2.4.0
     * @return void
     */
    public function render_react_app()
    {
        // The mount point carries a plain-HTML skeleton of the toolbar and the
        // section rail — the two things every screen draws in the same place.
        // Without it the pane is blank from the moment the page arrives until
        // the bundle has downloaded, parsed and mounted, which is the pause
        // this fills. React replaces the whole subtree on mount, so nothing
        // here has to agree with any particular screen's contents; it only has
        // to occupy the same shape.
        //
        // Inline styles rather than classes: the app stylesheet is what styles
        // these elements once React takes over, but this markup has to be
        // correct on its own before any of the app's CSS has been parsed.
        echo '<div id="' . esc_attr(Assets::ROOT_ID) . '">'
            . '<div style="display:flex;height:calc(100vh - 32px);background:#fff;border:1px solid #e5e7eb;border-radius:8px;margin:20px 20px 0 0;overflow:hidden;">'
                // Section rail.
                . '<div style="width:230px;flex-shrink:0;border-right:1px solid #e5e7eb;padding:16px 12px;">';
        for ($i = 0; $i < 7; $i++) {
            echo '<div style="height:34px;margin-bottom:6px;border-radius:6px;background:#f1f3f5;"></div>';
        }
        echo '</div>'
                // Toolbar plus an empty body.
                . '<div style="flex:1;min-width:0;display:flex;flex-direction:column;">'
                    . '<div style="height:61px;flex-shrink:0;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;padding:0 16px;">'
                        . '<div style="height:14px;width:140px;border-radius:4px;background:#f1f3f5;"></div>'
                    . '</div>'
                    . '<div style="flex:1;padding:24px 16px;">';
        for ($i = 0; $i < 5; $i++) {
            echo '<div style="height:52px;margin-bottom:14px;border-radius:6px;background:#f6f7f8;"></div>';
        }
        echo '</div>'
                . '</div>'
            . '</div>'
        . '</div>';
    }

    /**
     * Hide every admin notice while the Postify application is on screen.
     *
     * The React admin is one application filling the page, and a stack of
     * notices from unrelated plugins pushed above it breaks that — it is the
     * one thing that most makes a plugin screen feel like a web page rather
     * than a tool. Notices worth showing here are surfaced by the app itself,
     * as toasts and inline field errors.
     *
     * Deliberately scoped to this plugin's own page: the check is on the
     * `page` query argument, so every other screen in the admin — WordPress's
     * own, and every other plugin's — keeps its notices untouched. Removing
     * the actions rather than hiding the markup in CSS means the notices are
     * never rendered at all, so nothing can escape the stylesheet.
     *
     * @since 2.4.0
     * @return void
     */
    public function suppress_admin_notices()
    {
        // Read-only screen targeting; no state changes, so no nonce applies.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        if (Assets::PAGE_SLUG !== $page) {
            return;
        }

        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
        remove_all_actions('network_admin_notices');
        remove_all_actions('user_admin_notices');
    }

    /**
     * Send the pre-React admin screens to their route in the SPA.
     *
     * Existing installs have these URLs in bookmarks, in documentation and in
     * the plugin-action links of older releases, so they keep resolving —
     * they just arrive at the new interface. Read-only routing of GET requests;
     * nothing here changes state, so no nonce is involved.
     *
     * The `classic=1` escape hatch leaves the native screen reachable for
     * anything that still needs it.
     *
     * @since 2.4.0
     * @return void
     */
    public function redirect_classic_screens_to_spa()
    {
        if (defined('DOING_AJAX') && DOING_AJAX) {
            return;
        }

        if (! current_user_can(PostifyFunctions::postify_dashboard_capability())) {
            return;
        }

        $spa = admin_url('admin.php?page=' . Assets::PAGE_SLUG);

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $classic = isset($_GET['classic']) ? sanitize_key(wp_unslash($_GET['classic'])) : '';
        if ($classic) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        // The framework's option pages, by their historical slugs.
        $page_routes = array(
            'postify-settings' => 'settings',
            'postify-tools'    => 'tools',
            'postify-help'     => 'help',
        );

        if (isset($page_routes[$page])) {
            wp_safe_redirect($spa . '#/' . $page_routes[$page]);
            exit;
        }

        global $pagenow;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action    = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';

        if ('edit.php' === $pagenow && 'postify_view' === $post_type) {
            wp_safe_redirect($spa . '#/views');
            exit;
        }

        if ('post-new.php' === $pagenow && 'postify_view' === $post_type) {
            wp_safe_redirect($spa . '#/views/new');
            exit;
        }

        // Only the edit action: trash, restore and the rest are left to
        // WordPress, which handles them and redirects on its own.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ('post.php' === $pagenow && isset($_GET['post']) && ('' === $action || 'edit' === $action)) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $post_id = (int) $_GET['post'];
            if ('postify_view' === get_post_type($post_id)) {
                wp_safe_redirect($spa . '#/views/' . $post_id);
                exit;
            }
        }
    }

    public function postify_plugin_action_links($links)
    {
        $new_links = array(
            sprintf('<a href="%s">%s</a>', esc_url(admin_url('admin.php?page=' . Assets::PAGE_SLUG) . '#/views/new'), esc_html__('Add New', 'postify')),
            sprintf('<a href="%s">%s</a>', esc_url(admin_url('admin.php?page=' . Assets::PAGE_SLUG) . '#/settings'), esc_html__('Settings', 'postify')),
            sprintf('<a target="_blank" href="%s">%s</a>', esc_url('https://wordpress.org/support/plugin/postify/'), esc_html__('Support', 'postify')),
        );
        return array_merge($new_links, $links);
    }

    /**
     * Add plugin row meta link.
     *
     * @since 2.0
     *
     * @param array  $plugin_meta .
     * @param string $file .
     *
     * @return array
     */
    public function after_postify_row_meta($plugin_meta, $file)
    {

        if (POSTIFY_BASENAME === $file) {
            // The in-plugin Help screen is the documentation; there is no external site.
            $plugin_meta[] = '<a href="' . esc_url(admin_url('admin.php?page=postify#/help')) . '">' . esc_html__('Help & documentation', 'postify') . '</a>';
        }

        return $plugin_meta;
    }

    /**
     * Postify post type
     */
    public function register_postify_post_type()
    {
        if (post_type_exists('postify_view')) {
            return;
        }
        $capability = PostifyFunctions::postify_dashboard_capability();
        // Set the Postify post type labels.
        $labels = apply_filters(
            'postify_post_type_labels',
            array(
                'name'               => esc_html__('Postify Layout', 'postify'),
                'singular_name'      => esc_html__('Shortcode', 'postify'),
                'menu_name'          => esc_html__('Postify', 'postify'),
                'all_items'          => esc_html__('All Layouts', 'postify'),
                'add_new'            => esc_html__('Add Layout', 'postify'),
                'add_new_item'       => esc_html__('Add New Layout', 'postify'),
                'new_item'           => esc_html__('Add New Layout', 'postify'),
                'edit_item'          => esc_html__('Edit Generated Shortcode', 'postify'),
                'view_item'          => esc_html__('View Generated Shortcode', 'postify'),
                'name_admin_bar'     => esc_html__('Postify Generator', 'postify'),
                'search_items'       => esc_html__('Search Generated Shortcode', 'postify'),
                'parent_item_colon'  => esc_html__('Parent Generated Shortcode:', 'postify'),
                'not_found'          => esc_html__('No Shortcode found.', 'postify'),
                'not_found_in_trash' => esc_html__('No Shortcode found in Trash.', 'postify')
            )
        );

        $args      = apply_filters(
            'postify_post_type_args',
            array(
                'label'           => esc_html__('Postify Shortcode', 'postify'),
                'description'     => esc_html__('Postify Shortcode', 'postify'),
                'public'          => false,
                'show_ui'         => true,
                // The React admin owns the menu now: `postify` screens are
                // reached through it and the classic ones redirect into it (see
                // redirect_classic_screens_to_spa()). `show_ui` stays true so
                // those classic screens still exist for anything linking
                // straight at them, and so the capability mapping below keeps
                // being applied.
                'show_in_menu'    => false,
                'menu_icon'       => 'dashicons-grid-view',
                'hierarchical'    => false,
                'query_var'       => false,
                'menu_position'   => 7,
                'supports'        => array('title'),
                'capabilities'    => array(
                    'publish_posts'       => $capability,
                    'edit_posts'          => $capability,
                    'edit_others_posts'   => $capability,
                    'delete_posts'        => $capability,
                    'delete_others_posts' => $capability,
                    'read_private_posts'  => $capability,
                    'edit_post'           => $capability,
                    'delete_post'         => $capability,
                    'read_post'           => $capability,
                ),
                'capability_type' => 'post',
                // 'rewrite'         => true,
                'labels'          => $labels,
            )
        );

        register_post_type('postify_view', $args);
    }

    /**
     * Review Text.
     *
     * @param string $text text.
     *
     * @return string
     */
    public function postify_admin_footer($text)
    {

        $screen = get_current_screen();
        // The whole admin is one screen now (`toplevel_page_postify`), so
        // the review prompt keys on that rather than on the framework's
        // per-page hooks. The post-type check is kept for the classic screens,
        // which still exist behind `?classic=1`.
        $postify_screen = 'postify_view' === $screen->post_type
            || 'toplevel_page_' . Assets::PAGE_SLUG === $screen->id;

        if ($postify_screen) {
            $text = '<i>' . sprintf(
                /* translators: 1: start strong tag, 2: close strong tag. 3: start link 4: close link */
                __('Enjoying %1$sPostify?%2$s Please rate us %3$sWordPress.org%4$s. Your positive feedback will help us grow more. Thank you! 😊', 'postify'),
                '<strong>',
                '</strong>',
                '<span class="greet-footer-text-star">★★★★★</span> <a href="https://wordpress.org/support/plugin/postify/reviews/#new-post" target="_blank">',
                '</a>'
            ) . '</i>';
        }

        return $text;
    }
}
