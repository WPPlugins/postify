<?php

/**
 * The Postify Elementor widget.
 *
 * Shows a saved Postify layout, or a layout set up in the widget's own
 * controls ("Set up here"). The Style tab styles either.
 *
 * @link       https://themeatelier.net/
 * @since      2.8.2
 * @package    postify.
 * @subpackage postify/Admin.
 * @author     ThemeAtelier <themeatelierbd@gmail.com>
 */

namespace ThemeAtelier\Postify\Admin\ElementBlock;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyLoopHtml;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyVirtualViews;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * Elementor Postify widget.
 */
class Postify_Shortcode_Widget extends \Elementor\Widget_Base
{

	/**
	 * Get widget name. Saved pages refer to the widget by it: never change it.
	 *
	 * @since 2.8.2
	 * @return string Widget name.
	 */
	public function get_name()
	{
		return PostifyElementorViews::WIDGET;
	}

	/**
	 * Get widget title.
	 *
	 * @since 2.8.2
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
	 * @return array Widget categories.
	 */
	public function get_categories()
	{
		return array('basic');
	}

	/**
	 * Search keywords for the widget panel.
	 *
	 * @return array
	 */
	public function get_keywords()
	{
		return array('postify', 'posts', 'blog', 'grid', 'carousel', 'slider', 'timeline', 'masonry', 'filter');
	}

	/**
	 * The output lists posts, so Elementor must not cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool
	{
		return true;
	}

	/**
	 * Saved layouts: ID => title, newest first.
	 *
	 * @since 2.8.2
	 * @return array
	 */
	public function ta_postify_post_list()
	{
		$post_list = array();
		$views     = get_posts(
			array(
				'post_type'      => 'postify_view',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'DESC',
			)
		);
		foreach ($views as $view) {
			$post_list[$view->ID] = '' !== $view->post_title ? $view->post_title : sprintf(/* translators: %d: layout ID */__('Layout #%d', 'postify'), $view->ID);
		}
		return $post_list;
	}

	/**
	 * Image sizes for the thumbnail control.
	 *
	 * @return array
	 */
	private function image_sizes()
	{
		$sizes = array('custom' => __('Custom (600×400, cropped)', 'postify'));
		foreach (get_intermediate_image_sizes() as $size) {
			$sizes[$size] = ucwords(str_replace(array('_', '-'), ' ', $size));
		}
		$sizes['full'] = __('Full', 'postify');
		return $sizes;
	}

	/**
	 * Controls register.
	 *
	 * @return void
	 */
	protected function register_controls()
	{
		$this->register_layout_controls();
		$this->register_query_controls();
		$this->register_filter_controls();
		$this->register_content_controls();
		$this->register_pagination_controls();
		$this->register_carousel_controls();
		$this->register_style_controls();
	}

	/**
	 * Content tab: where the layout comes from, and the layout itself.
	 *
	 * @return void
	 */
	private function register_layout_controls()
	{
		$custom = array('source' => 'custom');

		$this->start_controls_section('content_section', array(
			'label' => __('Layout', 'postify'),
			'tab'   => Controls_Manager::TAB_CONTENT,
		));

		// Pages saved before this control existed have no value, so they keep
		// showing their saved layout.
		$this->add_control('source', array(
			'label'   => __('Layout Source', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'layout',
			'options' => array(
				'layout' => __('A saved Postify layout', 'postify'),
				'custom' => __('Set up here', 'postify'),
			),
		));

		$this->add_control('ta_postify_shortcode', array(
			'label'       => __('Layout', 'postify'),
			'type'        => Controls_Manager::SELECT2,
			'label_block' => true,
			'default'     => '',
			'options'     => $this->ta_postify_post_list(),
			'condition'   => array('source' => 'layout'),
		));

		$this->add_control('layout_note', array(
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => sprintf(
				/* translators: %s: link to the Postify layouts screen. */
				esc_html__('Layouts are created and edited in %s. To set one up without leaving Elementor, choose "Set up here".', 'postify'),
				'<a href="' . esc_url(admin_url('admin.php?page=postify')) . '" target="_blank">' . esc_html__('Postify', 'postify') . '</a>'
			),
			'content_classes' => 'elementor-descriptor',
			'condition'       => array('source' => 'layout'),
		));

		$this->add_control('layout_preset', array(
			'label'     => __('Layout', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'grid_layout',
			'options'   => PostifyElementorViews::presets(),
			'condition' => $custom,
		));

		$this->add_control('carousel_style', array(
			'label'     => __('Carousel Style', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'standard',
			'options'   => array(
				'standard'  => __('Standard', 'postify'),
				'ticker'    => __('Ticker', 'postify'),
				'center'    => __('Center', 'postify'),
				'multi_row' => __('Multiple Rows', 'postify'),
			),
			'condition' => $custom + array('layout_preset' => 'carousel_layout'),
		));

		$this->add_control('timeline_style', array(
			'label'     => __('Timeline Style', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'vertical',
			'options'   => array(
				'vertical'   => __('Vertical', 'postify'),
				'horizontal' => __('Horizontal', 'postify'),
			),
			'condition' => $custom + array('layout_preset' => 'timeline'),
		));

		$this->add_control('template_style', array(
			'label'     => __('Template', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'custom',
			'options'   => array(
				'custom'   => __('Custom', 'postify'),
				'pre-made' => __('Pre-made', 'postify'),
			),
			'condition' => $custom,
		));

		$this->add_control('theme_style', array(
			'label'     => __('Template Style', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'theme-one',
			'options'   => array(
				'theme-one'   => __('Template One', 'postify'),
				'theme-two'   => __('Template Two', 'postify'),
				'theme-three' => __('Template Three', 'postify'),
			),
			'condition' => $custom + array('template_style' => 'pre-made', 'layout_preset!' => 'minimal_list'),
		));

		$this->add_control('theme_style_minimal_list', array(
			'label'     => __('Template Style', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'theme-one',
			'options'   => array(
				'theme-one'   => __('Template One', 'postify'),
				'theme-two'   => __('Template Two', 'postify'),
				'theme-three' => __('Template Three', 'postify'),
				'theme-four'  => __('Template Four', 'postify'),
			),
			'condition' => $custom + array('template_style' => 'pre-made', 'layout_preset' => 'minimal_list'),
		));

		$this->add_control('content_position', array(
			'label'     => __('Content Position', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'default',
			'options'   => array(
				'default'  => __('Below Image', 'postify'),
				'on_right' => __('Right of Image', 'postify'),
				'on_left'  => __('Left of Image', 'postify'),
				'overlay'  => __('Over Image', 'postify'),
			),
			'condition' => $custom + array('template_style' => 'custom', 'layout_preset!' => 'minimal_list'),
		));

		$this->add_responsive_control('columns', array(
			'label'          => __('Columns', 'postify'),
			'type'           => Controls_Manager::SELECT,
			'default'        => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'options'        => array_combine(array('1', '2', '3', '4', '5', '6'), array('1', '2', '3', '4', '5', '6')),
			'conditions'     => array(
				'relation' => 'and',
				'terms'    => array(
					array('name' => 'source', 'value' => 'custom'),
					array(
						'relation' => 'or',
						'terms'    => array(
							array('name' => 'layout_preset', 'operator' => 'in', 'value' => array('grid_layout', 'masonry_layout', 'carousel_layout')),
							array(
								'relation' => 'and',
								'terms'    => array(
									array('name' => 'layout_preset', 'value' => 'timeline'),
									array('name' => 'timeline_style', 'value' => 'horizontal'),
								),
							),
						),
					),
				),
			),
		));

		$this->add_control('gap', array(
			'label'     => __('Gap (px)', 'postify'),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 20,
			'min'       => 0,
			'max'       => 200,
			'condition' => $custom + array('layout_preset!' => 'timeline'),
		));

		$this->add_control('show_section_title', array(
			'label'     => __('Section Title', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => '',
			'condition' => $custom,
		));

		$this->add_control('section_title_text', array(
			'label'       => __('Title', 'postify'),
			'type'        => Controls_Manager::TEXT,
			'default'     => __('Latest Posts', 'postify'),
			'label_block' => true,
			'condition'   => $custom + array('show_section_title' => 'yes'),
		));

		$this->end_controls_section();
	}

	/**
	 * Content tab: which posts.
	 *
	 * @return void
	 */
	private function register_query_controls()
	{
		$custom = array('source' => 'custom');

		$this->start_controls_section('query_section', array(
			'label'     => __('Query', 'postify'),
			'tab'       => Controls_Manager::TAB_CONTENT,
			'condition' => $custom,
		));

		$this->add_control('post_type', array(
			'label'   => __('Post Type', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'post',
			'options' => PostifyFunctions::postify_post_types(),
		));

		$this->add_control('event_filter', array(
			'label'   => __('Show', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'latest',
			'options' => array(
				'latest'  => __('All posts', 'postify'),
				'feature' => __('Sticky posts only', 'postify'),
				'related' => __('Related to the current post', 'postify'),
			),
		));

		$this->add_control('related_by', array(
			'label'       => __('Related By', 'postify'),
			'description' => __('Posts sharing a term with the post being viewed. Elsewhere, the latest posts show.', 'postify'),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'category',
			'options'     => PostifyElementorViews::related_taxonomies(),
			'condition'   => array('event_filter' => 'related'),
		));

		$this->add_control('query_terms', array(
			'label'       => __('Terms', 'postify'),
			'description' => __('Categories, tags or other terms. Leave empty for all; terms the post type does not use are ignored.', 'postify'),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => PostifyElementorViews::filter_terms(),
			'separator'   => 'before',
		));
		$this->add_control('query_terms_mode', array(
			'label'     => __('Terms Above', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'IN',
			'options'   => array(
				'IN'     => __('Show only these', 'postify'),
				'NOT IN' => __('Leave these out', 'postify'),
			),
			'conditions' => array('terms' => array(array('name' => 'query_terms', 'operator' => '!=', 'value' => ''))),
		));

		$this->add_control('authors', array(
			'label'       => __('Authors', 'postify'),
			'description' => __('Leave empty for every author.', 'postify'),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => PostifyElementorViews::authors(),
		));
		$this->add_control('authors_mode', array(
			'label'     => __('Authors Above', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'include',
			'options'   => array(
				'include' => __('Show only theirs', 'postify'),
				'exclude' => __('Leave theirs out', 'postify'), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A choice's key, not a query argument.
			),
			'conditions' => array('terms' => array(array('name' => 'authors', 'operator' => '!=', 'value' => ''))),
		));

		$this->add_control('product_show', array(
			'label'     => __('Products', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'all',
			'options'   => array(
				'all'      => __('All', 'postify'),
				'on_sale'  => __('On sale', 'postify'),
				'featured' => __('Featured', 'postify'),
			),
			'condition' => array('post_type' => 'product'),
			'separator' => 'before',
		));
		$this->add_control('product_hide_out_of_stock', array(
			'label'     => __('Hide Out of Stock', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => '',
			'condition' => array('post_type' => 'product'),
		));
		$this->add_control('event_period', array(
			'label'     => __('Events', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'upcoming',
			'options'   => array(
				'upcoming' => __('Upcoming', 'postify'),
				'past'     => __('Past', 'postify'),
				'all'      => __('All', 'postify'),
			),
			'condition' => array('post_type' => 'tribe_events'),
			'separator' => 'before',
		));

		$this->add_control('sticky', array(
			'label'     => __('Sticky Posts', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'normal',
			'options'   => array(
				'normal'   => __('Normal order', 'postify'),
				'top_list' => __('Pin to top', 'postify'),
				'hide'     => __('Hide', 'postify'),
			),
			'condition' => array('event_filter' => 'latest', 'post_type' => 'post'),
		));

		$this->add_control('order_by', array(
			'label'   => __('Order By', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'date',
			'options' => array(
				'date'          => __('Published date', 'postify'),
				'modified'      => __('Modified date', 'postify'),
				'title'         => __('Title', 'postify'),
				'comment_count' => __('Comment count', 'postify'),
				'menu_order'    => __('Menu order', 'postify'),
				'rand'          => __('Random', 'postify'),
				'id'            => __('ID', 'postify'),
				'price'         => __('Price (products)', 'postify'),
				'popularity'    => __('Sales (products)', 'postify'),
				'rating'        => __('Rating (products)', 'postify'),
				'event_date'    => __('Event date (events)', 'postify'),
			),
		));

		$this->add_control('order', array(
			'label'   => __('Order', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'DESC',
			'options' => array(
				'DESC' => __('Descending', 'postify'),
				'ASC'  => __('Ascending', 'postify'),
			),
		));

		$this->add_control('limit', array(
			'label'       => __('Limit', 'postify'),
			'description' => __('The most posts to show in total. Leave empty for all; carousels and sliders then show up to 100.', 'postify'),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 15,
			'min'         => 1,
		));

		$this->add_control('offset', array(
			'label'       => __('Skip First', 'postify'),
			'description' => __('Leave out the first few posts.', 'postify'),
			'type'        => Controls_Manager::NUMBER,
			'default'     => 0,
			'min'         => 0,
		));

		$this->add_control('hide_without_thumbnail', array(
			'label'   => __('Only Posts With a Featured Image', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => '',
		));

		$this->end_controls_section();
	}

	/**
	 * Content tab: search bar and taxonomy filters.
	 *
	 * @return void
	 */
	private function register_filter_controls()
	{
		$this->start_controls_section('filter_section', array(
			'label'     => __('Search & Filters', 'postify'),
			'tab'       => Controls_Manager::TAB_CONTENT,
			'condition' => array('source' => 'custom'),
		));

		$this->add_control('filter_layout', array(
			'label'       => __('Filter Bar Layout', 'postify'),
			'description' => __('Inline puts the search box and dropdowns on one row; Stacked gives every filter its own row.', 'postify'),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'inline',
			'options'     => array(
				'inline'  => __('Inline', 'postify'),
				'stacked' => __('Stacked', 'postify'),
			),
		));

		$this->add_control('search', array(
			'label'   => __('Search Bar', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => '',
		));

		$this->add_control('search_placeholder', array(
			'label'     => __('Placeholder', 'postify'),
			'type'      => Controls_Manager::TEXT,
			'default'   => '',
			'condition' => array('search' => 'yes'),
		));

		$this->add_control('search_align', array(
			'label'     => __('Alignment', 'postify'),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'center',
			'toggle'    => false,
			'options'   => array(
				'left'   => array('title' => __('Left', 'postify'), 'icon' => 'eicon-text-align-left'),
				'center' => array('title' => __('Center', 'postify'), 'icon' => 'eicon-text-align-center'),
				'right'  => array('title' => __('Right', 'postify'), 'icon' => 'eicon-text-align-right'),
			),
			'condition' => array('search' => 'yes'),
		));

		$repeater = new Repeater();
		$repeater->add_control('taxonomy', array(
			'label'   => __('Filter By', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'category',
			'options' => PostifyElementorViews::filter_choices(),
		));
		$repeater->add_control('terms', array(
			'label'       => __('Terms', 'postify'),
			'description' => __('Leave empty for all. Terms of other taxonomies are ignored.', 'postify'),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => PostifyElementorViews::filter_terms(),
			'condition'   => array('taxonomy!' => array('postify_author', 'postify_sort')),
		));
		$repeater->add_control('authors', array(
			'label'       => __('Authors', 'postify'),
			'description' => __('Leave empty for everyone who has published one.', 'postify'),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => PostifyElementorViews::authors(),
			'condition'   => array('taxonomy' => 'postify_author'),
		));
		$repeater->add_control('sort_choices', array(
			'label'       => __('Sort Choices', 'postify'),
			'description' => __('Leave empty for newest, oldest and title. Product and event choices apply to those post types only.', 'postify'),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'options'     => PostifyElementorViews::sort_choices(),
			'condition'   => array('taxonomy' => 'postify_sort'),
		));
		$repeater->add_control('operator', array(
			'label'   => __('Match', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'IN',
			'options' => array(
				'IN'     => __('Any of these', 'postify'),
				'AND'    => __('All of these', 'postify'),
				'NOT IN' => __('None of these', 'postify'),
			),
			'condition' => array('taxonomy!' => array('postify_author', 'postify_sort')),
		));
		$repeater->add_control('live', array(
			'label'       => __('Show Live Filter', 'postify'),
			'description' => __('Let visitors filter by these terms.', 'postify'),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
		));
		$repeater->add_control('style', array(
			'label'     => __('Filter Type', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'fl_btn',
			'options'   => array(
				'fl_btn'      => __('Buttons', 'postify'),
				'fl_dropdown' => __('Dropdown', 'postify'),
				'fl_radio'    => __('Radio buttons', 'postify'),
				'fl_checkbox' => __('Checkboxes', 'postify'),
			),
			'condition' => array('live' => 'yes'),
		));
		$repeater->add_control('align', array(
			'label'     => __('Alignment', 'postify'),
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'left',
			'toggle'    => false,
			'options'   => array(
				'left'   => array('title' => __('Left', 'postify'), 'icon' => 'eicon-text-align-left'),
				'center' => array('title' => __('Center', 'postify'), 'icon' => 'eicon-text-align-center'),
				'right'  => array('title' => __('Right', 'postify'), 'icon' => 'eicon-text-align-right'),
			),
			'condition' => array('live' => 'yes', 'style!' => 'fl_dropdown'),
		));
		$repeater->add_control('label', array(
			'label'     => __('Label', 'postify'),
			'type'      => Controls_Manager::TEXT,
			'default'   => '',
			'condition' => array('live' => 'yes'),
		));
		$repeater->add_control('all_text', array(
			'label'     => __('"All" Text', 'postify'),
			'type'      => Controls_Manager::TEXT,
			'default'   => __('All', 'postify'),
			'condition' => array('live' => 'yes', 'style!' => 'fl_checkbox'),
		));
		$repeater->add_control('show_count', array(
			'label'     => __('Post Count', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => array('live' => 'yes', 'taxonomy!' => 'postify_sort'),
		));
		$repeater->add_control('hide_empty', array(
			'label'     => __('Hide Empty Choices', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => '',
			'condition' => array('live' => 'yes', 'taxonomy!' => 'postify_sort'),
		));

		$this->add_control('filters', array(
			'label'       => __('Filters', 'postify'),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'default'     => array(),
			// The row's taxonomy by name; the slug if it is gone.
			'title_field' => '{{{ (' . wp_json_encode(PostifyElementorViews::filter_choices()) . ')[taxonomy] || taxonomy }}}',
			'separator'   => 'before',
		));

		$this->add_control('reset_button', array(
			'label'   => __('Reset Filters Button', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		));

		$this->end_controls_section();
	}

	/**
	 * Content tab: what each post shows, and where it links.
	 *
	 * @return void
	 */
	private function register_content_controls()
	{
		$custom_template = array('template_style' => 'custom');

		$this->start_controls_section('fields_section', array(
			'label'     => __('Post Content', 'postify'),
			'tab'       => Controls_Manager::TAB_CONTENT,
			'condition' => array('source' => 'custom'),
		));

		$this->add_control('show_thumb', array(
			'label'     => __('Image', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $custom_template,
		));
		$this->add_control('thumb_size', array(
			'label'     => __('Image Size', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'custom',
			'options'   => $this->image_sizes(),
			'condition' => $custom_template + array('show_thumb' => 'yes'),
		));

		$this->add_control('show_title', array(
			'label'   => __('Title', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		));
		$this->add_control('title_tag', array(
			'label'     => __('Title HTML Tag', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'h2',
			'options'   => array_combine(array('h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'), array('H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'p', 'div')),
			'condition' => $custom_template + array('show_title' => 'yes'),
		));

		$this->add_control('show_category', array(
			'label'     => __('Category', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => array('template_style' => 'pre-made'),
		));

		$this->add_control('show_meta', array(
			'label'     => __('Meta', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $custom_template,
		));
		$this->add_control('meta_fields', array(
			'label'       => __('Meta Fields', 'postify'),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'label_block' => true,
			'default'     => array('author', 'post_date', 'comments'),
			'options'     => array(
				'author'       => __('Author', 'postify'),
				'post_date'    => __('Date', 'postify'),
				'taxonomy'     => __('Category', 'postify'),
				'comments'     => __('Comments', 'postify'),
				'reading_time' => __('Reading time', 'postify'),
			),
			'condition'   => $custom_template + array('show_meta' => 'yes'),
		));

		$this->add_control('show_content', array(
			'label'   => __('Excerpt', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		));
		$this->add_control('content_type', array(
			'label'     => __('Content', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'limit_content',
			'options'   => array(
				'limit_content' => __('Trimmed content', 'postify'),
				'excerpt'       => __('Excerpt', 'postify'),
				'full_content'  => __('Full content', 'postify'),
			),
			'condition' => $custom_template + array('show_content' => 'yes'),
		));
		$this->add_control('content_length', array(
			'label'     => __('Length (words)', 'postify'),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 20,
			'min'       => 1,
			'condition' => $custom_template + array('show_content' => 'yes', 'content_type' => 'limit_content'),
		));

		$this->add_control('show_read_more', array(
			'label'   => __('Read More', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		));
		$this->add_control('read_more_label', array(
			'label'     => __('Read More Label', 'postify'),
			'type'      => Controls_Manager::TEXT,
			'default'   => __('Read More', 'postify'),
			'condition' => array('show_read_more' => 'yes'),
		));

		$this->add_control('show_social', array(
			'label'     => __('Share Buttons', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $custom_template,
		));

		$product = array('post_type' => 'product');
		$this->add_control('product_show_price', array(
			'label'     => __('Price', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $product,
			'separator' => 'before',
		));
		$this->add_control('product_show_rating', array(
			'label'     => __('Star Rating', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $product,
		));
		$this->add_control('product_show_cart', array(
			'label'     => __('Add to Cart Button', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $product,
		));
		$event = array('post_type' => 'tribe_events');
		$this->add_control('tec_show_date', array(
			'label'     => __('Event Date', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $event,
			'separator' => 'before',
		));
		$this->add_control('tec_show_venue', array(
			'label'     => __('Venue', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => $event,
		));

		$this->add_control('link_type', array(
			'label'     => __('Post Links Open', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'single_page',
			'options'   => array(
				'single_page' => __('The post', 'postify'),
				'popup'       => __('A popup', 'postify'),
				'none'        => __('Nothing (no links)', 'postify'),
			),
			'separator' => 'before',
		));
		$this->add_control('link_target', array(
			'label'     => __('Open In', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => '_self',
			'options'   => array(
				'_self'  => __('Same tab', 'postify'),
				'_blank' => __('New tab', 'postify'),
			),
			'condition' => array('link_type' => 'single_page'),
		));

		$this->end_controls_section();
	}

	/**
	 * Content tab: pagination, for the layouts that page.
	 *
	 * @return void
	 */
	private function register_pagination_controls()
	{
		$this->start_controls_section('pagination_section', array(
			'label'     => __('Pagination', 'postify'),
			'tab'       => Controls_Manager::TAB_CONTENT,
			'condition' => array('source' => 'custom', 'layout_preset!' => array('carousel_layout', 'slider')),
		));

		$types = array(
			'ajax_load_more'  => __('Load More button', 'postify'),
			'ajax_pagination' => __('Page numbers (AJAX)', 'postify'),
			'infinite_scroll' => __('Infinite scroll', 'postify'),
			'no_ajax'         => __('Page numbers (reload)', 'postify'),
		);

		$this->add_control('show_pagination', array(
			'label'   => __('Pagination', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		));
		$this->add_control('per_page', array(
			'label'     => __('Posts Per Page', 'postify'),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 12,
			'min'       => 1,
			'max'       => 100,
			'condition' => array('show_pagination' => 'yes'),
		));
		$this->add_control('pagination_type', array(
			'label'     => __('Type', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'ajax_load_more',
			'options'   => $types,
			'condition' => array('show_pagination' => 'yes'),
		));
		$this->add_control('pagination_type_mobile', array(
			'label'     => __('Type on Mobile', 'postify'),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'infinite_scroll',
			'options'   => $types,
			'condition' => array('show_pagination' => 'yes'),
		));
		$this->add_control('load_more_text', array(
			'label'     => __('Load More Label', 'postify'),
			'type'      => Controls_Manager::TEXT,
			'default'   => __('Load More', 'postify'),
			'condition' => array('show_pagination' => 'yes'),
		));

		$this->end_controls_section();
	}

	/**
	 * Content tab: carousel and slider behaviour.
	 *
	 * @return void
	 */
	private function register_carousel_controls()
	{
		$this->start_controls_section('carousel_section', array(
			'label'     => __('Carousel', 'postify'),
			'tab'       => Controls_Manager::TAB_CONTENT,
			'condition' => array('source' => 'custom', 'layout_preset' => array('carousel_layout', 'slider'), 'carousel_style!' => 'ticker'),
		));

		$visibility = array(
			'show'           => __('Show', 'postify'),
			'hide'           => __('Hide', 'postify'),
			'hide_on_mobile' => __('Hide on mobile', 'postify'),
		);

		$this->add_control('autoplay', array(
			'label'   => __('Autoplay', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		));
		$this->add_control('autoplay_speed', array(
			'label'     => __('Autoplay Delay (ms)', 'postify'),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 2000,
			'min'       => 100,
			'step'      => 100,
			'condition' => array('autoplay' => 'yes'),
		));
		$this->add_control('pause_hover', array(
			'label'     => __('Pause on Hover', 'postify'),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => array('autoplay' => 'yes'),
		));
		$this->add_control('loop', array(
			'label'   => __('Infinite Loop', 'postify'),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		));
		$this->add_control('navigation', array(
			'label'   => __('Arrows', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'show',
			'options' => $visibility,
		));
		$this->add_control('dots', array(
			'label'   => __('Dots', 'postify'),
			'type'    => Controls_Manager::SELECT,
			'default' => 'show',
			'options' => $visibility,
		));

		$this->end_controls_section();
	}

	/**
	 * Style tab. Applies to saved layouts too, over their own colours.
	 *
	 * Every selector starts with Elementor's wrapper, two classes more
	 * specific than Postify's stylesheet, so no `!important` is needed.
	 *
	 * @return void
	 */
	private function register_style_controls()
	{
		$item    = '{{WRAPPER}} .postify__item';
		$title   = '{{WRAPPER}} .postify__item--title, {{WRAPPER}} .postify__item--title a, {{WRAPPER}} .event__title, {{WRAPPER}} .event__title a';
		$title_h = '{{WRAPPER}} .postify__item--title a:hover, {{WRAPPER}} .event__title a:hover';
		$meta    = '{{WRAPPER}} .postify__item--meta, {{WRAPPER}} .postify__item--meta a, {{WRAPPER}} .event__meta, {{WRAPPER}} .event__meta a';
		$meta_h  = '{{WRAPPER}} .postify__item--meta a:hover, {{WRAPPER}} .event__meta a:hover';
		$content = '{{WRAPPER}} .postify__item__content, {{WRAPPER}} .postify__item__content p, {{WRAPPER}} .event__content, {{WRAPPER}} .event__content p';
		$button  = '{{WRAPPER}} .postify__item__btn, {{WRAPPER}} .event__buttons a';
		$button_h = '{{WRAPPER}} .postify__item__btn:hover, {{WRAPPER}} .event__buttons a:hover';

		// ── Box ─────────────────────────────────────────────────────────────
		$this->start_controls_section('style_box', array(
			'label' => __('Box', 'postify'),
			'tab'   => Controls_Manager::TAB_STYLE,
		));
		$this->start_controls_tabs('box_tabs');
		$this->start_controls_tab('box_normal', array('label' => __('Normal', 'postify')));
		$this->add_control('box_bg', array(
			'label'     => __('Background', 'postify'),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array($item => 'background-color: {{VALUE}};'),
		));
		$this->end_controls_tab();
		$this->start_controls_tab('box_hover', array('label' => __('Hover', 'postify')));
		$this->add_control('box_bg_hover', array(
			'label'     => __('Background', 'postify'),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array($item . ':hover' => 'background-color: {{VALUE}};'),
		));
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_group_control(Group_Control_Border::get_type(), array(
			'name'      => 'box_border',
			'selector'  => $item,
			'separator' => 'before',
		));
		$this->add_responsive_control('box_radius', array(
			'label'      => __('Border Radius', 'postify'),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array('px', '%'),
			'selectors'  => array($item => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;'),
		));
		$this->add_group_control(Group_Control_Box_Shadow::get_type(), array(
			'name'     => 'box_shadow',
			'selector' => $item,
		));
		$this->add_responsive_control('box_padding', array(
			'label'      => __('Padding', 'postify'),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array('px', 'em', '%'),
			'selectors'  => array($item => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'),
		));
		$this->end_controls_section();

		// ── Title, meta, content ────────────────────────────────────────────
		$this->text_style_section('style_title', __('Title', 'postify'), $title, $title_h);
		$this->text_style_section('style_meta', __('Meta', 'postify'), $meta, $meta_h);
		$this->text_style_section('style_content', __('Excerpt', 'postify'), $content);

		// ── Read More ───────────────────────────────────────────────────────
		$this->start_controls_section('style_button', array(
			'label' => __('Read More', 'postify'),
			'tab'   => Controls_Manager::TAB_STYLE,
		));
		$this->add_group_control(Group_Control_Typography::get_type(), array(
			'name'     => 'button_typography',
			'selector' => $button,
		));
		$this->start_controls_tabs('button_tabs');
		$this->start_controls_tab('button_normal', array('label' => __('Normal', 'postify')));
		$this->add_control('button_color', array(
			'label'     => __('Text Color', 'postify'),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array($button => 'color: {{VALUE}};'),
		));
		$this->add_control('button_bg', array(
			'label'     => __('Background', 'postify'),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array($button => 'background-color: {{VALUE}};'),
		));
		$this->end_controls_tab();
		$this->start_controls_tab('button_hover', array('label' => __('Hover', 'postify')));
		$this->add_control('button_color_hover', array(
			'label'     => __('Text Color', 'postify'),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array($button_h => 'color: {{VALUE}};'),
		));
		$this->add_control('button_bg_hover', array(
			'label'     => __('Background', 'postify'),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array($button_h => 'background-color: {{VALUE}};'),
		));
		$this->add_control('button_border_hover', array(
			'label'     => __('Border Color', 'postify'),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array($button_h => 'border-color: {{VALUE}};'),
		));
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_group_control(Group_Control_Border::get_type(), array(
			'name'      => 'button_border',
			'selector'  => $button,
			'separator' => 'before',
		));
		$this->add_responsive_control('button_radius', array(
			'label'      => __('Border Radius', 'postify'),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array('px', '%'),
			'selectors'  => array($button => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'),
		));
		$this->add_responsive_control('button_padding', array(
			'label'      => __('Padding', 'postify'),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array('px', 'em'),
			'selectors'  => array($button => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'),
		));
		$this->end_controls_section();

		// ── Filters and pagination ──────────────────────────────────────────
		$this->button_colors_section(
			'style_filter',
			__('Filter Buttons', 'postify'),
			'{{WRAPPER}} .postify__filter_bar .postify__filter_by.postify__bar.fl_button input ~ div',
			'{{WRAPPER}} .postify__filter_bar .postify__filter_by.postify__bar.fl_button input:checked ~ div, {{WRAPPER}} .postify__filter_bar .postify__filter_by.postify__bar.fl_button input ~ div:hover'
		);
		$this->button_colors_section(
			'style_pagination',
			__('Pagination & Load More', 'postify'),
			'{{WRAPPER}} .postify__event_pagination a, {{WRAPPER}} .postify-load-more button',
			'{{WRAPPER}} .postify__event_pagination a:hover, {{WRAPPER}} .postify__event_pagination a.active, {{WRAPPER}} .postify-load-more button:hover'
		);
	}

	/**
	 * A Style section with typography and colours for one kind of text.
	 *
	 * @param string $id       Section ID; also prefixes its controls.
	 * @param string $label    Section label.
	 * @param string $selector Text selector.
	 * @param string $hover    Link hover selector, or '' for none.
	 * @return void
	 */
	private function text_style_section($id, $label, $selector, $hover = '')
	{
		$this->start_controls_section($id, array(
			'label' => $label,
			'tab'   => Controls_Manager::TAB_STYLE,
		));
		$this->add_group_control(Group_Control_Typography::get_type(), array(
			'name'     => $id . '_typography',
			'selector' => $selector,
		));
		$this->add_control($id . '_color', array(
			'label'     => __('Color', 'postify'),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array($selector => 'color: {{VALUE}};'),
		));
		if ($hover) {
			$this->add_control($id . '_hover_color', array(
				'label'     => __('Link Hover Color', 'postify'),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array($hover => 'color: {{VALUE}};'),
			));
		}
		$this->add_responsive_control($id . '_margin', array(
			'label'      => __('Margin', 'postify'),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array('px', 'em'),
			'selectors'  => array(strtok($selector, ',') => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'),
		));
		$this->end_controls_section();
	}

	/**
	 * A Style section with normal and active colours for a set of buttons.
	 *
	 * @param string $id     Section ID; also prefixes its controls.
	 * @param string $label  Section label.
	 * @param string $normal Normal-state selector.
	 * @param string $active Hover and active selector.
	 * @return void
	 */
	private function button_colors_section($id, $label, $normal, $active)
	{
		$this->start_controls_section($id, array(
			'label' => $label,
			'tab'   => Controls_Manager::TAB_STYLE,
		));
		$this->add_group_control(Group_Control_Typography::get_type(), array(
			'name'     => $id . '_typography',
			'selector' => $normal,
		));
		$this->start_controls_tabs($id . '_tabs');
		foreach (array('normal' => array(__('Normal', 'postify'), $normal), 'active' => array(__('Hover / Active', 'postify'), $active)) as $state => $tab) {
			$this->start_controls_tab($id . '_' . $state, array('label' => $tab[0]));
			$this->add_control($id . '_' . $state . '_color', array(
				'label'     => __('Text Color', 'postify'),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array($tab[1] => 'color: {{VALUE}};'),
			));
			$this->add_control($id . '_' . $state . '_bg', array(
				'label'     => __('Background', 'postify'),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array($tab[1] => 'background-color: {{VALUE}};'),
			));
			$this->add_control($id . '_' . $state . '_border', array(
				'label'     => __('Border Color', 'postify'),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array($tab[1] => 'border-color: {{VALUE}};'),
			));
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_responsive_control($id . '_radius', array(
			'label'      => __('Border Radius', 'postify'),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array('px', '%'),
			'separator'  => 'before',
			'selectors'  => array($normal => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'),
		));
		$this->end_controls_section();
	}

	/**
	 * Render the widget.
	 *
	 * @since 2.8.2
	 * @access protected
	 */
	protected function render()
	{
		$settings = $this->get_settings_for_display();
		$edit     = \Elementor\Plugin::$instance->editor->is_edit_mode();

		if (isset($settings['source']) && 'custom' === $settings['source']) {
			list($layouts, $options) = PostifyElementorViews::build_view($settings);
			$view_id                 = PostifyElementorViews::view_id($this->get_id());

			/** This filter is documented in src/Frontend/Frontend.php */
			$options = apply_filters('postify_view_options', $options, $view_id);
			PostifyVirtualViews::register($view_id, $layouts, $options);

			$title = !empty($settings['show_section_title']) && isset($settings['section_title_text']) ? sanitize_text_field($settings['section_title_text']) : '';
			PostifyLoopHtml::postify_html_show($options, $layouts, $view_id, $title);
		} else {
			$view_id = isset($settings['ta_postify_shortcode']) ? absint($settings['ta_postify_shortcode']) : 0;
			if (!$view_id) {
				if ($edit) {
					echo '<div style="text-align: center; margin-top: 0; padding: 10px" class="elementor-add-section-drag-title">' . esc_html__('Choose a layout, or set one up here.', 'postify') . '</div>';
				}
				return;
			}
			echo do_shortcode('[postify id="' . $view_id . '"]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The layout's own escaped output.
		}

		if ($edit) {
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
		}
	}
}
