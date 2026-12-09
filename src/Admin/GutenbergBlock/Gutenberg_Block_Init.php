<?php

/**
 * The plugin elementor addons.
 *
 * @link       https://themeatelier.net/
 * @since      1.0.0
 *
 * @package    postify
 * @subpackage postify/Admin/GutenbergBlock
 * @author     ThemeAtelier <themeatelierbd@gmail.com>
 */

namespace ThemeAtelier\Postify\Admin\GutenbergBlock;

// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Gutenberg Block Initializer.
 */
class Gutenberg_Block_Init
{

	/**
	 * Script and style suffix
	 *
	 * @since 2.5.3
	 * @access protected
	 * @var string
	 */
	protected $suffix;
	/**
	 * Custom Gutenberg Block Initializer.
	 */
	public function __construct()
	{
		$this->suffix = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG || defined('WP_DEBUG') && WP_DEBUG ? '' : '.min';
		add_action('plugins_loaded', array($this, 'postify_plugin_loaded'));

		add_action('init', array($this, 'postify_gutenberg_shortcode_block'));
		add_action('enqueue_block_editor_assets', array($this, 'postify_block_editor_assets'));
		// Since WordPress 6.3 the editor content lives in an iframe, which only
		// receives what is enqueued on this hook. It also runs on the front end,
		// where Frontend.php already loads only what a rendered layout needs.
		add_action('enqueue_block_assets', array($this, 'postify_block_canvas_assets'));
	}

	/**
	 * Register category for Testimonial blocks
	 */
	public function postify_plugin_loaded()
	{
		if (version_compare($GLOBALS['wp_version'], '5.7', '<')) {
			add_filter('block_categories', array($this, 'postify_block_category'));
		} else {
			add_filter('block_categories_all', array($this, 'postify_block_category'));
		}
	}

	/**
	 * Method to register testimonial blocks category
	 *
	 * @param $categories
	 *
	 * @return $categories array
	 */
	public function postify_block_category($categories)
	{
		return array_merge(
			array(
				array(
					'slug'  => 'postify',
					'title' => __('Postify', 'postify'),
				),
			),
			$categories
		);
	}

	/**
	 * Register block editor script for backend.
	 */
	public function postify_block_editor_assets()
	{
		$asset_file = __DIR__ . '/build/index.asset.php';
		if (! file_exists($asset_file)) {
			// The block has not been built (`npm run build:block`); registering a
			// missing script would only put a 404 and a broken block in the editor.
			return;
		}
		$asset = include $asset_file;

		// wp-scripts compiles JSX against `react-jsx-runtime`, which core only
		// registers from WordPress 6.6. Postify supports 5.9+, so give older
		// versions the same three exports built on React.createElement.
		if (in_array('react-jsx-runtime', $asset['dependencies'], true) && ! wp_script_is('react-jsx-runtime', 'registered')) {
			wp_register_script('react-jsx-runtime', false, array('react'), POSTIFY_VERSION, true);
			wp_add_inline_script(
				'react-jsx-runtime',
				'window.ReactJSXRuntime=window.ReactJSXRuntime||(function(R){function j(t,p,k){return R.createElement(t,k===undefined?p:Object.assign({},p,{key:k}));}return{jsx:j,jsxs:j,Fragment:R.Fragment};})(window.React);'
			);
		}

		wp_enqueue_script(
			'postify-shortcode-block',
			POSTIFY_DIR_URL . 'src/Admin/GutenbergBlock/build/index.js',
			// postify-gd-scripts carries the `ta_postify` data the block reads.
			array_merge($asset['dependencies'], array('jquery', 'postify-gd-scripts')),
			$asset['version'],
			true
		);
	}

	/**
	 * Load the front-end styles and scripts a rendered layout needs into the
	 * editor canvas, so the block preview looks and behaves like the page.
	 *
	 * @return void
	 */
	public function postify_block_canvas_assets()
	{
		if (! is_admin()) {
			return;
		}

		wp_enqueue_style('postify_template_editor_css');
		foreach (array('postify-icofont', 'postify-swiper-bundle', 'postify-bxslider', 'postify-magnific-popup', 'postify-grid', 'postify-style') as $handle) {
			wp_enqueue_style($handle);
		}
		foreach (array('postify-swiper-bundle', 'postify-bxslider', 'postify-magnific-popup', 'postify-lazy', 'jquery-masonry') as $handle) {
			wp_enqueue_script($handle);
		}
		// Carries `ta_postify`; edit.js re-runs scripts.js after each server render.
		wp_enqueue_script('postify-gd-scripts');
	}

	/**
	 * Postify Shortcode list.
	 *
	 * @return array
	 */
	public function postify_post_list()
	{
		$shortcodes = get_posts(
			array(
				'post_type'      => 'postify_view',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
			)
		);


		if (count($shortcodes) < 1) {
			return array();
		}

		return array_map(
			function ($shortcode) {
				return (object) array(
					'id'    => absint($shortcode->ID),
					'title' => esc_html($shortcode->post_title),
				);
			},
			$shortcodes
		);
	}

	/**
	 * Register Gutenberg shortcode block.
	 */
	public function postify_gutenberg_shortcode_block()
	{
		/**
		 * Register block editor js file enqueue for backend.
		 */

		wp_register_script('postify-gd-scripts', POSTIFY_DIR_URL . 'src/Frontend/assets/js/scripts.min.js', array('jquery'), POSTIFY_VERSION, true);
		wp_register_style('postify_template_editor_css', POSTIFY_DIR_URL . 'src/Admin/GutenbergBlock/build/style-index.css', array(), POSTIFY_VERSION, 'all');

		// Localize script
		wp_localize_script(
			'postify-gd-scripts',
			'ta_postify',
			array(
				'ajax_url'      => admin_url('admin-ajax.php'),
				// The key scripts.js reads; `ajax_url` stays for anything using it.
				'ajaxurl'       => admin_url('admin-ajax.php'),
				'nonce'         => wp_create_nonce('postify_nonce'),
				'loadScript'    => POSTIFY_DIR_URL . 'src/Frontend/assets/js/scripts.js',
				'link'          => esc_url(admin_url('post-new.php?post_type=postify_view')),
				'dir_url'          => POSTIFY_DIR_URL,
				'shortCodeList' => $this->postify_post_list(),
			)
		);

		/**
		 * Register Gutenberg block on server-side.
		 */
		register_block_type(
			'postify/shortcode-block',
			array(
				'title'           => __('Postify Layout', 'postify'),
				'description'     => __('Display a Postify layout: carousel, slider, grid, minimal list, timeline or masonry posts with live filters.', 'postify'),
				'category'        => 'postify',
				'icon'            => 'grid-view',
				'attributes'      => array(
					'shortcode'        => array(
						'type'    => 'string',
						'default' => '0',
					),
					'shortcodeContent' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'is_admin'         => array(
						'type'    => 'boolean',
						'default' => is_admin(),
					),
					'preview'            => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
				'example'  => array(
					'attributes' => array(
						'preview' => true,
					),
				),
				'editor_script'   	=> array(
					'postify-swiper-bundle',
					'postify-bxslider',
					'postify-magnific-popup',
					'postify-lazy',
					'jquery-masonry',
					'postify-gd-scripts',
				),
				'editor_style'    	=> array('postify_template_editor_css'),
				'render_callback' 	=> array($this, 'postify_render_shortcode'),
			)
		);
	}

	public function postify_render_shortcode($attributes)
	{
		if ($attributes['preview']) {
			return '<div><img src="' . esc_url(POSTIFY_DIR_URL . 'src/Admin/GutenbergBlock/assets/carousel_normal.svg') . '" alt="" /></div>';
		}

		$view_id = isset($attributes['shortcode']) ? absint($attributes['shortcode']) : 0;
		if (! $view_id) {
			return '';
		}

		$output = do_shortcode('[postify id="' . $view_id . '"]');

		if (empty($attributes['is_admin'])) {
			return $output;
		}

		// Display edit button in admin.
		$edit_page_link = get_edit_post_link($view_id);
		if (! $edit_page_link) {
			return $output;
		}
		return '<div id="' . esc_attr(uniqid('postify-block-')) . '"><a href="' . esc_url($edit_page_link) . '" target="_blank" rel="noopener" class="postify_block_edit_button">' . esc_html__('Edit Layout', 'postify') . '</a>' . $output . '</div>';
	}
}
