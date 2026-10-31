<?php
/**
 * Plugin Name:       Postify – Post Grid, Carousel, Timeline & Masonry Layouts
 * Plugin URI:        https://wp-plugins.themeatelier.net/postify/
 * Description:       Showcase your blog posts in carousel, slider, grid, minimal list, timeline and masonry layouts — with live filters, sorting and pagination.
 * Version:           2.0.0
 * Author:            ThemeAtelier
 * Author URI:        https://themeatelier.net/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       postify
 * Domain Path:       /languages
 * Requires at least: 5.9
 * Requires PHP:      7.4
 *
 * @package Postify
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

require_once __DIR__ . '/vendor/autoload.php';

use ThemeAtelier\Postify\Includes\Postify;

if ( ! defined( 'POSTIFY_VERSION' ) ) {
	define( 'POSTIFY_VERSION', '2.0.0' );
}
if ( ! defined( 'POSTIFY_FILE' ) ) {
	define( 'POSTIFY_FILE', __FILE__ );
}
if ( ! defined( 'POSTIFY_PATH' ) ) {
	define( 'POSTIFY_PATH', dirname( POSTIFY_FILE ) );
}
if ( ! defined( 'POSTIFY_DIR_PATH' ) ) {
	define( 'POSTIFY_DIR_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'POSTIFY_BASENAME' ) ) {
	define( 'POSTIFY_BASENAME', plugin_basename( __FILE__ ) );
}
if ( ! defined( 'POSTIFY_DIR_URL' ) ) {
	define( 'POSTIFY_DIR_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'POSTIFY_DEMO_URL' ) ) {
	define( 'POSTIFY_DEMO_URL', 'https://wp-plugins.themeatelier.net/postify/' );
}
if ( ! defined( 'POSTIFY_PLUGINS_URL' ) ) {
	define( 'POSTIFY_PLUGINS_URL', plugins_url( '', __FILE__ ) );
}

/**
 * Begins execution of the plugin.
 *
 * Everything inside the plugin is registered through hooks, so starting it
 * here does not affect the page life cycle.
 *
 * @return void
 */
function postify_run() {
	$plugin = new Postify();
	$plugin->run();
}
add_action( 'plugins_loaded', 'postify_run' );

/**
 * Set a one-time flag on activation so the next admin request can open the
 * Postify dashboard.
 *
 * This lives here rather than on `activated_plugin` inside the plugin class:
 * during activation WordPress includes this file after `plugins_loaded` has
 * already fired, so the class never loads in that request. The transient is
 * consumed on the next `admin_init` by Postify::postify_redirect_to().
 *
 * @return void
 */
function postify_set_activation_redirect() {
	set_transient( 'ta_postify_activation_redirect', true, 30 );
}
register_activation_hook( __FILE__, 'postify_set_activation_redirect' );
