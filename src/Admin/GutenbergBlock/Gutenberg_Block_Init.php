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
		wp_enqueue_script(
			'postify-shortcode-block',
			plugins_url('/GutenbergBlock/build/index.js', __DIR__),
			array('jquery'),
			POSTIFY_VERSION,
			true
		);

		/**
		 * Register block editor css file enqueue for backend.
		 */
		wp_enqueue_style('postify-icofont');
		wp_enqueue_style('postify-swiper-bundle');
		wp_enqueue_style('postify-bxslider');
		wp_enqueue_style('postify-magnific-popup');

		wp_enqueue_style('postify-grid');
		wp_enqueue_style('postify-style');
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
				'editorStyle'     => 'file:./build/index.css',
				'style'           => 'file:./build/style-index.css',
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
			return '<div><img src="' . POSTIFY_DIR_URL . 'src/Admin/GutenbergBlock/assets/carousel_normal.svg"/></div>';
		}

		if (is_null($attributes['shortcode']) || '' === $attributes['shortcode']) {
			return __('<i></i>', 'postify');
		}

		if (! $attributes['is_admin']) {
			return do_shortcode('[postify id="' . sanitize_text_field($attributes['shortcode']) . '"]');
		}

		// Display edit button in admin
		$edit_page_link = get_edit_post_link(sanitize_text_field($attributes['shortcode']));
		return '<div id="' . uniqid() . '"><a href="' . $edit_page_link . '" target="_blank" class="postify_block_edit_button">Edit View </a>' . do_shortcode('[postify id="' . sanitize_text_field($attributes['shortcode']) . '"]') . '</div>';
	}
}
