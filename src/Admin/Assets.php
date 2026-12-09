<?php

/**
 * Centralized admin asset loader for the React SPA.
 *
 * Single owner of the React admin bundle (CSS + JS), the media library, script
 * translations, and the `window.postifyAdmin` config the SPA reads. Feature
 * controllers keep only their domain logic.
 *
 * @package postify
 * @subpackage postify/src/Admin
 * @author     ThemeAtelier<themeatelierbd@gmail.com>
 */

namespace ThemeAtelier\Postify\Admin;

use ThemeAtelier\Postify\Admin\Rest\SettingsRest;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;

if (! defined('ABSPATH')) {
    die;
}

class Assets
{
    /**
     * The React admin bundle handle.
     */
    const HANDLE = 'postify-admin-app';

    /**
     * The top-level admin page slug the SPA is mounted on.
     */
    const PAGE_SLUG = 'postify';

    /**
     * The id of the element React mounts into.
     */
    const ROOT_ID = 'postify_admin_app';

    /**
     * CodeMirror settings per language, filled in by enqueue().
     *
     * @var array<string,array|false>
     */
    private $code_editor_settings = [];

    /**
     * Wire the enqueue.
     */
    public function __construct()
    {
        \add_action('admin_enqueue_scripts', [$this, 'enqueue'], 100);
    }

    /**
     * Cache-busting version for a built admin asset.
     *
     * The plugin version alone is not enough: the React bundle is rebuilt
     * whenever the admin is worked on, but the version constant only moves at
     * release, so between releases every browser that already loaded the SPA
     * would keep serving the bundle it cached. The file's own mtime moves with
     * the build, which is exactly the signal a cache needs.
     *
     * @param string $file File name inside the built-assets directory.
     * @return string
     */
    private static function asset_version(string $file): string
    {
        $path  = POSTIFY_DIR_PATH . 'src/Admin/assets/app/' . $file;
        $mtime = \is_readable($path) ? \filemtime($path) : false;

        return $mtime
            ? POSTIFY_VERSION . '.' . $mtime
            : POSTIFY_VERSION;
    }

    /**
     * Whether the current admin screen is the Postify React SPA.
     *
     * @param string $hook Current admin page hook.
     * @return bool
     */
    public function is_postify_admin_page($hook): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? \sanitize_key(\wp_unslash($_GET['page'])) : '';

        return 'toplevel_page_' . self::PAGE_SLUG === $hook
            || \in_array($page, [self::PAGE_SLUG, 'postify-settings', 'postify-tools', 'postify-help'], true);
    }

    /**
     * Enqueue the React bundle and inject the SPA's runtime config.
     *
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueue($hook): void
    {
        if (! $this->is_postify_admin_page($hook)) {
            return;
        }

        // Printed on admin_print_scripts rather than attached to the bundle
        // handle: in development the app is served by Vite, so the handle is
        // never enqueued and an inline script bound to it would never print.
        \add_action('admin_print_scripts', function () {
            \wp_print_inline_script_tag($this->inline_data());
        });

        // The React editor's media (image) fields open the media modal.
        \wp_enqueue_media();

        // Custom CSS and JavaScript are edited in the CodeMirror build WordPress
        // ships (the Customizer's Additional CSS uses it). Nothing is fetched
        // from elsewhere. Each call returns false when the user has turned
        // syntax highlighting off, and the field stays a plain text box.
        $this->code_editor_settings = [
            'css'        => \wp_enqueue_code_editor(['type' => 'text/css']),
            'javascript' => \wp_enqueue_code_editor(['type' => 'text/javascript']),
        ];

        $base_url = POSTIFY_DIR_URL . 'src/Admin/assets/app/';

        // Styles in <head> so they apply before first paint; the bundle itself
        // loads in the footer.
        \wp_enqueue_style(
            self::HANDLE,
            $base_url . 'postify-admin-app.css',
            [],
            self::asset_version('postify-admin-app.css')
        );

        \wp_enqueue_script(
            self::HANDLE,
            $base_url . 'postify-admin-app.js',
            // React is WordPress's own copy, not bundled (see vite.config.js).
            ['wp-i18n', 'react', 'react-dom', 'react-jsx-runtime'],
            self::asset_version('postify-admin-app.js'),
            true
        );

        \wp_set_script_translations(
            self::HANDLE,
            'postify',
            POSTIFY_DIR_PATH . 'languages'
        );
    }

    /**
     * Build the JS that assigns the SPA's `window.postifyAdmin` config.
     *
     * @return string
     */
    private function inline_data(): string
    {
        $config = [
            'restUrl'   => \esc_url_raw(\rest_url(\ThemeAtelier\Postify\Admin\Rest\AbstractRestController::NS)),
            'nonce'     => \wp_create_nonce('wp_rest'),
            'ajaxUrl'   => \admin_url('admin-ajax.php'),
            'adminUrl'  => \admin_url(),
            'dirUrl'    => POSTIFY_DIR_URL,
            'version'   => POSTIFY_VERSION,
            'pageSlug'  => self::PAGE_SLUG,
            // No 'docsUrl': there is no external documentation. The Help screen
            // is the manual, and links only to the WordPress.org support forum.
            'supportUrl' => 'https://wordpress.org/support/plugin/postify/',
            'canManage' => \current_user_can(PostifyFunctions::postify_dashboard_capability()),
            'codeEditor' => $this->code_editor_settings,
            // Custom JavaScript is saved only for users who may post unfiltered
            // HTML (see SettingsRest); the field says so instead of failing silently.
            'canEditJs' => \current_user_can('unfiltered_html'),
            // The settings sidebars, fields stripped. Inlined so the settings
            // screens can draw their nav on the first paint instead of holding
            // the whole screen behind a GET.
            'settingsNav' => SettingsRest::nav_tree(),
            // The first GET each option screen would make, answered before it
            // asks. A REST call costs a whole WordPress bootstrap, and the
            // screen stays blank until it returns; this data is already built
            // while the page renders, so sending it along saves that round trip
            // on the screen the user opens first. The screens still fetch
            // normally afterwards — after a save, an import, or a manual
            // refresh — so nothing here can go stale in place.
            'bootstrap' => [
                '/settings' => SettingsRest::screen_payload(
                    \ThemeAtelier\Postify\Admin\Rest\AbstractRestController::SETTINGS_KEY
                ),
            ],
        ];

        return 'window.postifyAdmin = ' . \wp_json_encode($config) . ';';
    }
}
