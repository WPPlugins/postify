<?php

/**
 * The plugin elementor widget.
 *
 * @link       https://themeatelier.net/
 * @since      2.8.2
 * @package    postify.
 * @subpackage postify/Admin.
 * @author     ThemeAtelier <themeatelierbd@gmail.com>
 */

namespace ThemeAtelier\Postify\Admin\ElementBlock;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyLoopHtml;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * Elementor Postify ShortCode Widget.
 */
class Postify_Shortcode_Widget extends \Elementor\Widget_Base
{

	/**
	 * Get widget name.
	 *
	 * @since 2.8.2
	 * @access public
	 *
	 * @return string Widget name.
	 */
	public function get_name()
	{
		return 'postify_shortcode';
	}

	/**
	 * Get widget title.
	 *
	 * @since 2.8.2
	 * @access public
	 *
	 * @return string Widget title.
	 */
	public function get_title()
	{
		return __('Postify', 'postify');
	}

	/**
	 * Get widget icon.
	 *
	 * @since 2.8.2
	 * @access public
	 *
	 * @return string Widget icon.
	 */
	public function get_icon()
	{
		return 'eicon-posts-grid';
	}

	/**
	 * Get widget categories.
	 *
	 * @since 2.8.2
	 * @access public
	 *
	 * @return array Widget categories.
	 */
	public function get_categories()
	{
		return array('basic');
	}

	/**
	 * Get all post list.
	 *
	 * @since 2.8.2
	 * @return array
	 */
	public function ta_postify_post_list()
	{
		$post_list     = array();
		$ta_postify_posts = new \WP_Query(
			array(
				'post_type'      => 'postify_view',
				'post_status'    => 'publish',
				'posts_per_page' => 10000,
			)
		);
		$posts         = $ta_postify_posts->posts;
		foreach ($posts as $post) {
			$post_list[$post->ID] = $post->post_title;
		}
		krsort($post_list);
		return $post_list;
	}

	/**
	 * Controls register.
	 *
	 * @return void
	 */
	protected function register_controls()
	{
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __('Content', 'postify'),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'ta_postify_shortcode',
			array(
				'label'       => __('Postify Shortcode(s)', 'postify'),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'label_block' => true,
				'default'     => '',
				'options'     => $this->ta_postify_post_list(),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render postify pro shortcode widget output on the frontend.
	 *
	 * @since 2.8.2
	 * @access protected
	 */
	protected function render()
	{
		$settings          = $this->get_settings_for_display();
		$postify_gl_id = $settings['ta_postify_shortcode'];

		if ('' === $postify_gl_id) {
			echo '<div style="text-align: center; margin-top: 0; padding: 10px" class="elementor-add-section-drag-title">Select a shortcode</div>';
			return;
		}
		
		
		if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
			$layout        	= get_post_meta($postify_gl_id, 'ta_postify_layouts', true);
			$options  		= get_post_meta($postify_gl_id, 'ta_postify_view_options', true);
			
			$section_title 	= get_the_title($postify_gl_id);
			PostifyLoopHtml::postify_html_show($options, $layout, $postify_gl_id, $section_title);
?>
			<?php
			// The Elementor editor renders this outside the normal enqueue cycle,
			// so the script is printed directly.
			//
			// A dedicated handle with NO dependencies, rather than reusing the
			// front-end one: that handle depends on jQuery, and when this renders
			// over AJAX nothing is marked done yet, so wp_print_scripts() would
			// emit a second jQuery and drop every jQuery plugin already
			// registered against the page's instance (bxSlider among them).
			wp_register_script('postify-elementor-preview', POSTIFY_DIR_URL . 'src/Frontend/assets/js/scripts.js', array(), POSTIFY_VERSION, true);
			wp_print_scripts('postify-elementor-preview');
			?>
<?php
		} else {
			echo do_shortcode('[postify id="' . $postify_gl_id . '"]');
		}
	}
}
