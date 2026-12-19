<?php

/**
 * Postify views built from Elementor widget settings.
 *
 * A Postify widget set to "Set up here" has no `postify_view` post behind it:
 * its settings live in the Elementor document. It renders as a virtual view
 * (see PostifyVirtualViews) whose ID encodes where the widget is, so the AJAX
 * requests the layout makes later — Load More, live filters, pagination,
 * popups — can find the widget again and rebuild the same view:
 *
 *     ID = ID_BASE + document ID × PER_DOCUMENT + the widget's position
 *
 * The position counts Postify widgets in the document's saved element tree,
 * from 1. The ID stays below 2^53, so JavaScript reads it back exactly.
 *
 * @package    postify
 * @subpackage postify/Admin/ElementBlock
 */

namespace ThemeAtelier\Postify\Admin\ElementBlock;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyPostKinds;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyVirtualViews;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Build and locate widget-backed views.
 */
class PostifyElementorViews
{
	/**
	 * First ID of a widget that can be found again by later requests.
	 */
	const ID_BASE = 3000000000000;

	/**
	 * Widget positions available per document.
	 */
	const PER_DOCUMENT = 1000;

	/**
	 * First ID of a widget that is not in the saved document (the editor
	 * rendering unsaved changes). Such a view renders, but its AJAX requests
	 * find nothing; they work once the page is saved.
	 */
	const UNSAVED_BASE = 2900000000000;

	/**
	 * The widget's name in Elementor.
	 */
	const WIDGET = 'postify_shortcode';

	/**
	 * Unsaved widgets rendered in this request.
	 *
	 * @var int
	 */
	private static $unsaved = 0;

	/**
	 * Layout presets the widget offers.
	 *
	 * @return array<string,string>
	 */
	public static function presets()
	{
		return array(
			'grid_layout'     => __('Grid', 'postify'),
			'masonry_layout'  => __('Masonry', 'postify'),
			'carousel_layout' => __('Carousel', 'postify'),
			'slider'          => __('Slider', 'postify'),
			'minimal_list'    => __('Minimal List', 'postify'),
			'timeline'        => __('Timeline', 'postify'),
		);
	}

	/**
	 * Taxonomies a filter row can use: value => label.
	 *
	 * @return array<string,string>
	 */
	public static function filter_taxonomies()
	{
		return array_merge(
			array(
				'category'  => __('Categories', 'postify'),
				'event_tag' => __('Tags', 'postify'),
			),
			PostifyFunctions::postify_custom_filter_taxonomies()
		);
	}

	/**
	 * What a filter row can filter by: the taxonomies, then author and sort.
	 *
	 * Kept apart from filter_taxonomies() so filter_terms() lists real terms only.
	 *
	 * @return array<string,string>
	 */
	public static function filter_choices()
	{
		return self::filter_taxonomies() + array(
			'postify_author' => __('Author', 'postify'),
			'postify_sort'   => __('Sort order', 'postify'),
		);
	}

	/**
	 * Taxonomies "related posts" can match on.
	 *
	 * @return array<string,string>
	 */
	public static function related_taxonomies()
	{
		return array(
			'all'      => __('Any shared term', 'postify'),
			'category' => __('Categories', 'postify'),
			'post_tag' => __('Tags', 'postify'),
		) + PostifyFunctions::postify_custom_filter_taxonomies();
	}

	/**
	 * People who have published something Postify can show.
	 *
	 * @return array<string,string> User ID => display name.
	 */
	public static function authors()
	{
		$types = array_keys(PostifyFunctions::postify_post_types());
		$out   = array();
		foreach (get_users(array('has_published_posts' => $types ? $types : array('post'), 'orderby' => 'display_name', 'fields' => array('ID', 'display_name'))) as $user) {
			$out[(string) $user->ID] = $user->display_name;
		}
		return $out;
	}

	/**
	 * Sort choices a visitor Sort filter can offer.
	 *
	 * @return array<string,string>
	 */
	public static function sort_choices()
	{
		$out = array();
		foreach (PostifyPostTypeSupport::sort_choices() as $key => $choice) {
			$out[$key] = $choice['label'];
		}
		return $out;
	}

	/**
	 * Every term a filter row can name, labelled "Taxonomy › Term".
	 *
	 * @return array<int,string>
	 */
	public static function filter_terms()
	{
		$out = array();
		foreach (array_keys(self::filter_taxonomies()) as $filter) {
			$taxonomy = PostifyFunctions::postify_filter_taxonomy($filter);
			$object   = $taxonomy ? get_taxonomy($taxonomy) : null;
			if (!$object) {
				continue;
			}
			$terms = get_terms(array('taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'name'));
			if (is_wp_error($terms)) {
				continue;
			}
			foreach ($terms as $term) {
				$out[$term->term_id] = $object->labels->name . ' › ' . $term->name;
			}
		}
		return $out;
	}

	/**
	 * Turn the widget's settings into the settings of a Postify view.
	 *
	 * Starts from what a new layout saves, so every option the widget does
	 * not expose behaves exactly as it does in a new layout.
	 *
	 * @param array $s Widget settings (get_settings_for_display()).
	 * @return array{0:array,1:array} [layouts, options]
	 */
	public static function build_view(array $s)
	{
		list($layouts, $o) = PostifyVirtualViews::defaults();

		$on   = static function ($key) use ($s) {
			return isset($s[$key]) && 'yes' === $s[$key];
		};
		$pick = static function ($key, array $allowed, $default) use ($s) {
			return isset($s[$key]) && in_array((string) $s[$key], $allowed, true) ? (string) $s[$key] : $default;
		};
		$text = static function ($key, $default = '') use ($s) {
			return isset($s[$key]) && '' !== trim((string) $s[$key]) ? sanitize_text_field((string) $s[$key]) : $default;
		};
		$int  = static function ($key, $default, $min = 0, $max = PHP_INT_MAX) use ($s) {
			if (!isset($s[$key]) || '' === $s[$key] || !is_numeric($s[$key])) {
				return $default;
			}
			return max($min, min($max, (int) $s[$key]));
		};

		// ── Layout ──────────────────────────────────────────────────────────
		$preset                           = $pick('layout_preset', array_keys(self::presets()), 'grid_layout');
		$layouts['postify_layout_preset'] = $preset;
		$layouts['carousel_style']        = $pick('carousel_style', array('standard', 'ticker', 'center', 'multi_row'), 'standard');
		$layouts['timeline_style']        = $pick('timeline_style', array('vertical', 'horizontal'), 'vertical');

		$o['template_style']           = $pick('template_style', array('custom', 'pre-made'), 'custom');
		$o['theme_style']              = $pick('theme_style', array_keys(PostifyPostKinds::templates('grid')), 'theme-one');
		$o['theme_style_minimal_list'] = $pick('theme_style_minimal_list', array_keys(PostifyPostKinds::templates('minimal_list')), 'theme-one');
		$o['content_template_style']   = $pick('content_position', array('default', 'on_right', 'on_left', 'overlay'), 'default');

		$desktop = $int('columns', 3, 1, 6);
		$tablet  = $int('columns_tablet', 2, 1, 6);
		$mobile  = $int('columns_mobile', 1, 1, 6);
		// Postify's five breakpoints from Elementor's three.
		$o['postify_number_of_columns'] = array(
			'lg_desktop'       => (string) $desktop,
			'desktop'          => (string) $desktop,
			'tablet'           => (string) $tablet,
			'mobile_landscape' => (string) $mobile,
			'mobile'           => (string) $mobile,
		);
		$o['margin_between_event'] = array('all' => (string) $int('gap', 20, 0, 200));
		$o['section_title']        = $on('show_section_title');

		// ── Query ───────────────────────────────────────────────────────────
		// Validated where it is used (postify_layout_post_type()).
		$o['postify_post_type']            = isset($s['post_type']) ? sanitize_key($s['post_type']) : 'post';
		$o['event_filter']                 = $pick('event_filter', array('latest', 'feature', 'related'), 'latest');
		$o['postify_related_by']           = $pick('related_by', array_keys(self::related_taxonomies()), 'category');
		$o['postify_sticky_post']          = $pick('sticky', array('normal', 'top_list', 'hide'), 'normal');
		$o['filter_order_by']              = $pick('order_by', array('date', 'modified', 'title', 'comment_count', 'menu_order', 'rand', 'id', 'price', 'popularity', 'rating', 'event_date'), 'date');
		$o['postify_offset']               = $int('offset', 0, 0, 1000);

		// Terms to narrow to, split by taxonomy the way the editor stores them.
		$query = array('category' => array(), 'post_tag' => array(), 'other' => array());
		$ids   = isset($s['query_terms']) ? array_values(array_filter(array_map('absint', (array) $s['query_terms']))) : array();
		if ($ids) {
			$found = get_terms(array('include' => $ids, 'hide_empty' => false));
			foreach (is_wp_error($found) ? array() : $found as $term) {
				$bucket           = isset($query[$term->taxonomy]) ? $term->taxonomy : 'other';
				$query[$bucket][] = (int) $term->term_id;
			}
		}
		$o['postify_query_categories']   = $query['category'];
		$o['postify_query_tags']         = $query['post_tag'];
		$o['postify_query_terms']        = $query['other'];
		$o['postify_query_tax_operator'] = $pick('query_terms_mode', array('IN', 'NOT IN'), 'IN');

		$o['postify_authors']      = isset($s['authors']) ? array_values(array_filter(array_map('absint', (array) $s['authors']))) : array();
		$o['postify_authors_mode'] = $pick('authors_mode', array('include', 'exclude'), 'include');

		$o['product_show']              = $pick('product_show', array('all', 'on_sale', 'featured'), 'all');
		$o['product_hide_out_of_stock'] = $on('product_hide_out_of_stock');
		$o['postify_event_period']      = $pick('event_period', array('upcoming', 'past', 'all'), 'upcoming');
		$o['filter_order']                 = $pick('order', array('DESC', 'ASC'), 'DESC');
		$limit                             = $int('limit', 0, 0, 10000);
		$o['postify_event_limit']          = $limit ? $limit : '';
		$o['hide_event_without_thumbnail'] = $on('hide_without_thumbnail');

		// ── Search and taxonomy filters ─────────────────────────────────────
		$advanced = array();
		if ($on('search')) {
			$advanced[]                       = 'keyword';
			$keyword                          = isset($o['postify_filter_by_keyword']) && is_array($o['postify_filter_by_keyword']) ? $o['postify_filter_by_keyword'] : array();
			$keyword['add_search_filter_post'] = true;
			$keyword['ajax_filter_options']    = array_merge(
				isset($keyword['ajax_filter_options']) ? (array) $keyword['ajax_filter_options'] : array(),
				array(
					'ajax_filter_placeholder'   => $text('search_placeholder'),
					'postify_live_filter_align' => $pick('search_align', array('left', 'center', 'right'), 'center'),
				)
			);
			$o['postify_filter_by_keyword'] = $keyword;
		}

		$o['filter_bar_layout'] = $pick('filter_layout', array('inline', 'stacked'), 'inline');

		$rows       = array();
		$taxonomies = array_keys(self::filter_choices());
		foreach (isset($s['filters']) && is_array($s['filters']) ? $s['filters'] : array() as $row) {
			$filter = isset($row['taxonomy']) ? (string) $row['taxonomy'] : '';
			if (!in_array($filter, $taxonomies, true)) {
				continue;
			}
			$row_on = static function ($key) use ($row) {
				return isset($row[$key]) && 'yes' === $row[$key];
			};
			$special = in_array($filter, array('postify_author', 'postify_sort'), true);
			$terms   = $special ? array() : self::terms_in(isset($row['terms']) ? (array) $row['terms'] : array(), PostifyFunctions::postify_filter_taxonomy($filter));
			$icons   = array('event_tag' => 'icofont-tags', 'postify_author' => 'icofont-user-alt-3', 'postify_sort' => 'icofont-filter');
			$item    = array(
				'filter_option'           => $filter,
				'filter_option_operator'  => isset($row['operator']) && in_array($row['operator'], array('IN', 'AND', 'NOT IN'), true) ? $row['operator'] : 'IN',
				'add_orderby_filter_post' => true,
				'add_filter_option_event' => $row_on('live'),
				'ajax_filter_options'     => array(
					'ajax_filter_style'    => isset($row['style']) && in_array($row['style'], array('fl_btn', 'fl_dropdown', 'fl_radio', 'fl_checkbox'), true) ? $row['style'] : 'fl_btn',
					'ajax_filter_icon'     => isset($icons[$filter]) ? $icons[$filter] : 'icofont-ui-folder',
					'ajax_filter_label'    => isset($row['label']) ? sanitize_text_field($row['label']) : '',
					'ajax_rename_all_text' => isset($row['all_text']) && '' !== $row['all_text'] ? sanitize_text_field($row['all_text']) : __('All', 'postify'),
					'ajax_show_count'      => $row_on('show_count'),
					'ajax_hide_empty'      => $row_on('hide_empty'),
					'postify_live_filter_align' => isset($row['align']) && in_array($row['align'], array('left', 'center', 'right'), true) ? $row['align'] : 'left',
				),
			);
			if ('postify_author' === $filter) {
				$item['postify_select_authors'] = isset($row['authors']) ? array_values(array_filter(array_map('absint', (array) $row['authors']))) : array();
			} elseif ('postify_sort' === $filter) {
				$item['postify_sort_choices'] = array_values(array_intersect(isset($row['sort_choices']) ? array_map('strval', (array) $row['sort_choices']) : array(), array_keys(self::sort_choices())));
			} elseif ('category' === $filter) {
				$item['postify_select_categories'] = $terms;
			} elseif ('event_tag' === $filter) {
				$item['postify_select_tags'] = $terms;
			} else {
				$item['postify_select_terms'] = $terms;
			}
			$rows[] = $item;
		}
		if ($rows) {
			$advanced[] = 'filter_option';
			$filters                         = isset($o['postify_filter_options']) && is_array($o['postify_filter_options']) ? $o['postify_filter_options'] : array();
			$filters['filter_options_group'] = $rows;
			$o['postify_filter_options']     = $filters;
		}
		$o['postify_advanced_filter']     = $advanced;
		$o['advance_filter_reset_button'] = $on('reset_button');

		// ── Content (custom template) ───────────────────────────────────────
		$sorter = isset($o['event_content_sorter']) && is_array($o['event_content_sorter']) ? $o['event_content_sorter'] : array();

		$sorter['postify_event_thumb']['event_thumb_show']    = $on('show_thumb');
		$sorter['postify_event_thumb']['postify_thumb_sizes'] = isset($s['thumb_size']) && preg_match('/^[a-z0-9_-]+$/i', (string) $s['thumb_size']) ? (string) $s['thumb_size'] : 'custom';

		$sorter['postify_event_title']['show_event_title'] = $on('show_title');
		$sorter['postify_event_title']['event_title_tag']  = $pick('title_tag', array('h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'), 'h2');

		$icons = array(
			'author'       => 'icofont-user-alt-3',
			'post_date'    => 'icofont-calendar',
			'taxonomy'     => 'icofont-folder',
			'comments'     => 'icofont-comment',
			'reading_time' => 'icofont-clock-time',
		);
		$meta  = array();
		foreach (isset($s['meta_fields']) ? (array) $s['meta_fields'] : array() as $field) {
			if (!isset($icons[$field])) {
				continue;
			}
			$meta_row = array('select_event_fildes' => $field, 'select_event_fildes_icon' => $icons[$field]);
			if ('post_date' === $field) {
				$meta_row['event_meta_fildes_date_type']   = 'published';
				$meta_row['event_meta_fildes_date_format'] = 'default';
			} elseif ('taxonomy' === $field) {
				// Categories, or the post type's own main taxonomy.
				$meta_row['postify_meta_select_taxonomy'] = 'category';
			}
			$meta[] = $meta_row;
		}
		$sorter['postify_event_meta']['show_event_fildes']          = $on('show_meta') && $meta;
		$sorter['postify_event_meta']['postify_event_fildes_group'] = $meta;

		$sorter['postify_event_content']['show_event_content']     = $on('show_content');
		$sorter['postify_event_content']['post_content_type']      = $pick('content_type', array('excerpt', 'limit_content', 'full_content'), 'limit_content');
		$sorter['postify_event_content']['postify_content_length'] = array('all' => (string) $int('content_length', 20, 1, 500), 'unit' => 'words');
		$sorter['postify_event_content']['show_read_more']         = $on('show_read_more');
		$sorter['postify_event_content']['postify_read_label']     = $text('read_more_label', __('Read More', 'postify'));

		$sorter['postify_event_social_share']['show_social_media'] = $on('show_social');

		// Product and event details under the title. Unset means on, as in a new layout.
		$on_default = static function ($key) use ($s) {
			return !isset($s[$key]) || 'yes' === $s[$key];
		};
		foreach (array('product_show_price', 'product_show_rating', 'product_show_cart', 'tec_show_date', 'tec_show_venue') as $key) {
			$o[$key] = $on_default($key);
		}
		$o['event_content_sorter'] = $sorter;

		// ── Content (pre-made templates) ────────────────────────────────────
		$o['event_title_display']            = $on('show_title');
		$o['event_category_display']         = $on('show_category');
		$o['event_content_display']          = $on('show_content');
		$o['event_read_more_button_display'] = $on('show_read_more');
		$o['event_read_more_button_label']   = $text('read_more_label', __('Read More', 'postify'));

		// ── Pagination ──────────────────────────────────────────────────────
		$types                           = array('ajax_load_more', 'ajax_pagination', 'infinite_scroll', 'no_ajax');
		$o['show_post_pagination']       = $on('show_pagination');
		$o['event_pagination_type']      = $pick('pagination_type', $types, 'ajax_load_more');
		$o['event_pagination_type_mobile'] = $pick('pagination_type_mobile', $types, 'infinite_scroll');
		$o['post_per_page']              = $int('per_page', 12, 1, 100);
		$o['load_more_button_text']      = $text('load_more_text', __('Load More', 'postify'));

		// ── Carousel ────────────────────────────────────────────────────────
		$o['postify_autoplay']       = $on('autoplay');
		$o['postify_autoplay_speed'] = (string) $int('autoplay_speed', 2000, 100, 60000);
		$o['postify_infinite_loop']  = $on('loop');
		$o['postify_pause_hover']    = $on('pause_hover');
		$o['postify_navigation']     = $pick('navigation', array('show', 'hide', 'hide_on_mobile'), 'show');
		$o['postify_pagination']     = $pick('dots', array('show', 'hide', 'hide_on_mobile'), 'show');

		// ── Links ───────────────────────────────────────────────────────────
		$o['postify_page_link_type'] = $pick('link_type', array('single_page', 'popup', 'none'), 'single_page');
		$o['postify_link_target']    = $pick('link_target', array('_self', '_blank'), '_self');

		/**
		 * Adjust the view an Elementor widget builds from its settings.
		 *
		 * Runs for the page render and again for every AJAX request the
		 * layout makes, so a change here applies to both.
		 *
		 * @param array $view     [layouts, options].
		 * @param array $settings The widget's settings.
		 */
		$view = apply_filters('postify_elementor_view', array($layouts, $o), $s);

		return array((array) $view[0], (array) $view[1]);
	}

	/**
	 * The term IDs from a list that belong to a taxonomy, in the given order.
	 *
	 * @param array  $ids      Term IDs.
	 * @param string $taxonomy Taxonomy.
	 * @return int[]
	 */
	private static function terms_in(array $ids, $taxonomy)
	{
		$ids = array_values(array_filter(array_map('absint', $ids)));
		if (!$ids || !$taxonomy) {
			return array();
		}
		$in = get_terms(array('taxonomy' => $taxonomy, 'include' => $ids, 'fields' => 'ids', 'hide_empty' => false));
		if (is_wp_error($in)) {
			return array();
		}
		return array_values(array_intersect($ids, array_map('intval', $in)));
	}

	/**
	 * The view ID for a widget being rendered.
	 *
	 * @param string $element_id The widget's Elementor element ID.
	 * @return int
	 */
	public static function view_id($element_id)
	{
		$document = \Elementor\Plugin::$instance->documents->get_current();
		if ($document) {
			$main_id   = (int) $document->get_main_id();
			$positions = self::positions($document);
			if ($main_id && isset($positions[$element_id]) && $positions[$element_id] < self::PER_DOCUMENT) {
				return self::ID_BASE + $main_id * self::PER_DOCUMENT + $positions[$element_id];
			}
		}
		return self::UNSAVED_BASE + (++self::$unsaved);
	}

	/**
	 * Positions of the Postify widgets in a document: element ID => 1, 2, …
	 *
	 * @param \Elementor\Core\Base\Document $document The document.
	 * @return array<string,int>
	 */
	private static function positions($document)
	{
		static $cache = array();

		$post = $document->get_post();
		$key  = $post ? $post->ID : 0;
		if (!isset($cache[$key])) {
			$cache[$key] = array();
			$count       = 0;
			self::walk((array) $document->get_elements_data(), static function ($element) use (&$cache, $key, &$count) {
				$cache[$key][$element['id']] = ++$count;
			});
		}
		return $cache[$key];
	}

	/**
	 * Call a function for each Postify widget in an element tree, in order.
	 *
	 * @param array    $elements Element data.
	 * @param callable $visit    Receives the element's data.
	 * @return void
	 */
	private static function walk(array $elements, callable $visit)
	{
		foreach ($elements as $element) {
			if (!is_array($element)) {
				continue;
			}
			if (isset($element['widgetType'], $element['id']) && self::WIDGET === $element['widgetType']) {
				$visit($element);
			}
			if (!empty($element['elements']) && is_array($element['elements'])) {
				self::walk($element['elements'], $visit);
			}
		}
	}

	/**
	 * Rebuild a widget's view from its ID, for an AJAX request.
	 *
	 * Hooked to `postify_resolve_virtual_view`. Only a widget on a page the
	 * visitor can see, set to "Set up here", is resolved.
	 *
	 * @param bool $resolved Whether an earlier callback resolved the ID.
	 * @param int  $id       The view ID.
	 * @return bool
	 */
	public static function resolve($resolved, $id)
	{
		if ($resolved || $id < self::ID_BASE || !class_exists('\Elementor\Plugin')) {
			return $resolved;
		}

		$document_id = intdiv($id - self::ID_BASE, self::PER_DOCUMENT);
		$position    = ($id - self::ID_BASE) % self::PER_DOCUMENT;
		$post        = $position ? get_post($document_id) : null;
		if (!$post) {
			return false;
		}
		$visible = 'publish' === $post->post_status && !post_password_required($post);
		if (!$visible && !current_user_can('edit_post', $post->ID)) {
			return false;
		}

		$document = \Elementor\Plugin::$instance->documents->get($post->ID);
		if (!$document || !$document->is_built_with_elementor()) {
			return false;
		}

		$found = null;
		$count = 0;
		self::walk((array) $document->get_elements_data(), static function ($element) use (&$found, &$count, $position) {
			if (++$count === $position) {
				$found = $element;
			}
		});
		if (!$found) {
			return false;
		}

		$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance($found);
		if (!$widget instanceof Postify_Shortcode_Widget) {
			return false;
		}
		$settings = $widget->get_settings_for_display();
		if (!isset($settings['source']) || 'custom' !== $settings['source']) {
			return false;
		}

		list($layouts, $options) = self::build_view($settings);
		PostifyVirtualViews::register($id, $layouts, $options);
		return true;
	}
}
