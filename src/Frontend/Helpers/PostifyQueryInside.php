<?php

namespace ThemeAtelier\Postify\Frontend\Helpers;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The file of query insides.
 *
 * Turns a view's Filter Posts options into the WP_Query arguments that fetch
 * its posts. The structure follows Eventful Pro's query builder one for one;
 * only the data source differs — WordPress posts, their taxonomies, author
 * and publish date, in place of events and their meta.
 *
 * @package Postify
 * @subpackage public
 */

/**
 * The query inside class to process the query.
 */
class PostifyQueryInside
{
	/**
	 * Map a stored "Order By" choice to a WP_Query orderby value.
	 *
	 * @param string $orderby Stored value.
	 * @return string
	 */
	private static function orderby($orderby)
	{
		$map = array(
			'id'            => 'ID',
			'title'         => 'title',
			'date'          => 'date',
			'modified'      => 'modified',
			'post_slug'     => 'name',
			'comment_count' => 'comment_count',
			'menu_order'    => 'menu_order',
			'rand'          => 'rand',
		);

		// `_EventStartDate` is what a view imported from Eventful stores.
		return isset($map[$orderby]) ? $map[$orderby] : 'date';
	}

	/**
	 * Filtered content.
	 *
	 * @param array  $view_options  The view's options.
	 * @param int    $id            The view (shortcode) ID.
	 * @param string $layout_preset The layout preset.
	 * @param string $on_screen     'on_mobile' when building the mobile pagination.
	 * @return array WP_Query arguments.
	 */
	public static function get_filtered_content($view_options, $id = '', $layout_preset = 'default', $on_screen = null)
	{
		list($layout_preset) = PostifyFunctions::postify_resolve_layout(
			array(
				'postify_layout_preset' => $layout_preset,
				'carousel_style'        => isset($view_options['carousel_style']) ? $view_options['carousel_style'] : 'standard',
			)
		);
		$postify_post_type = 'post';

		$hide_event_without_thumbnail = !empty($view_options['hide_event_without_thumbnail']) ? $view_options['hide_event_without_thumbnail'] : '';
		$event_limit         = !empty($view_options['postify_event_limit']) ? (int) $view_options['postify_event_limit'] : 10000;
		$event_per_page      = isset($view_options['post_per_page']) ? (int) $view_options['post_per_page'] : 12;
		$postify_sticky_post = isset($view_options['postify_sticky_post']) ? $view_options['postify_sticky_post'] : 0;
		$show_pagination     = isset($view_options['show_post_pagination']) ? $view_options['show_post_pagination'] : false;
		$event_per_page      = ($event_per_page > $event_limit) ? $event_limit : $event_per_page;
		$event_per_page      = (!$show_pagination) ? $event_limit : $event_per_page;

		$pagination_type = isset($view_options['event_pagination_type']) ? $view_options['event_pagination_type'] : '';
		if ('on_mobile' === $on_screen) {
			$pagination_type = isset($view_options['event_pagination_type_mobile']) ? $view_options['event_pagination_type_mobile'] : '';
		}

		if ('no_ajax' === $pagination_type) {
			$paged_var = 'paged' . $id;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
			$paged     = isset($_GET["$paged_var"]) ? absint(wp_unslash($_GET["$paged_var"])) : 1;
		} else {
			$paged            = (get_query_var('paged')) ? get_query_var('paged') : 1;
			$filter_url_value = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : '';
			if (!empty($filter_url_value)) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
				$shortcode_id = isset($_GET['pfp']) ? sanitize_text_field(wp_unslash($_GET['pfp'])) : '';
				if ($shortcode_id == $id) {
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
					$postify_page = isset($_GET['postify_page']) ? absint(wp_unslash($_GET['postify_page'])) : 1;
					if (!empty($postify_page)) {
						$paged = $postify_page;
					}
				}
			}
		}
		$paged          = max(1, (int) $paged);
		$event_per_page = PostifyFunctions::postify_post_per_page($event_limit, $event_per_page, $paged);
		if ($event_per_page < 1) {
			$event_per_page = isset($view_options['post_per_page']) ? (int) $view_options['post_per_page'] : 12;
		}
		// Sticky posts are pinned to the top of the first page only when asked for;
		// otherwise they take their natural place in the order.
		$sticky_post_position = 'top_list' === $postify_sticky_post ? 0 : 1;

		// Horizontal timeline is rendered through the same Swiper carousel template as
		// carousel/slider, so it must follow the same "fetch all, paginate client-side" rule.
		$is_horizontal_timeline = false;
		if ('timeline' === $layout_preset && !empty($id)) {
			$layout_meta            = get_post_meta($id, 'ta_postify_layouts', true);
			$timeline_style         = is_array($layout_meta) && isset($layout_meta['timeline_style']) ? $layout_meta['timeline_style'] : 'vertical';
			$is_horizontal_timeline = ('horizontal' === $timeline_style);
		}
		if ('carousel_layout' === $layout_preset || 'slider' === $layout_preset || $is_horizontal_timeline) {
			$event_per_page = ($event_limit > 0) ? $event_limit : 999999;
			$args          = array(
				'post_type'           => $postify_post_type,
				'suppress_filters'    => false,
				'ignore_sticky_posts' => $sticky_post_position,
				'posts_per_page'      => $event_per_page,
			);
		} else {
			$args = array(
				'post_type'           => $postify_post_type,
				'suppress_filters'    => false,
				'ignore_sticky_posts' => $sticky_post_position,
				'posts_per_page'      => $event_per_page,
				'paged'               => $paged,
			);
		}

		$event_filter = isset($view_options['event_filter']) ? $view_options['event_filter'] : 'latest';
		if ($event_filter == 'specific') {
			// Include specific posts.
			$include_posts = isset($view_options['postify_include_only_posts']) ? $view_options['postify_include_only_posts'] : '';
			$include_posts = !empty($include_posts) ? array_map('intval', (array) $include_posts) : array();

			// Exclude posts.
			$exclude_post_set  = isset($view_options['postify_exclude_post_set']) ? $view_options['postify_exclude_post_set'] : '';
			$exclude_too       = !empty($exclude_post_set['postify_exclude_too']) ? (array) $exclude_post_set['postify_exclude_too'] : array();
			$current_post_id   = in_array('current', $exclude_too, true) && get_the_ID() ? array(get_the_ID()) : array();

			$exclude_posts     = !empty($exclude_post_set['postify_exclude_posts']) ? (array) $exclude_post_set['postify_exclude_posts'] : array();
			$exclude_post_list = array_merge(array_map('intval', $exclude_posts), $current_post_id);
			if (!empty($exclude_post_list) && !empty($include_posts)) {
				$include_posts = array_values(array_diff($include_posts, $exclude_post_list));
				if (empty($include_posts)) {
					$include_posts = array(0);
				}
			} elseif (!empty($exclude_post_list)) {
				$args['post__not_in'] = ($exclude_post_list); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Excludes only a small, user-chosen set of posts.
			}
			if (!empty($include_posts)) {
				$args['post__in'] = $include_posts;
			}

			// Exclude password protected posts.
			if (in_array('password_protected', $exclude_too, true)) {
				$args['has_password'] = false;
			}
		}

		$filter_order_by = isset($view_options['filter_order_by']) ? $view_options['filter_order_by'] : 'date';
		$filter_order    = isset($view_options['filter_order']) && 'ASC' === strtoupper((string) $view_options['filter_order']) ? 'ASC' : 'DESC';
		// The timeline groups posts by month along its line, which only reads
		// correctly in date order — the reason Order By is hidden for it.
		if ('timeline' === $layout_preset) {
			$filter_order_by = 'date';
		}
		$args['post_status'] = 'publish';
		$args['orderby']     = self::orderby($filter_order_by);
		$args['order']       = $filter_order;

		// Sticky posts left out altogether.
		if ('hide' === $postify_sticky_post && 'feature' !== $event_filter) {
			$sticky = array_map('intval', (array) get_option('sticky_posts', array()));
			if (!empty($sticky)) {
				$args['post__not_in'] = array_values(array_unique(array_merge(isset($args['post__not_in']) ? (array) $args['post__not_in'] : array(), $sticky))); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- The site's sticky posts: a short list.
			}
		}

		// Featured = the posts marked sticky. None sticky means none shown, not every post.
		if ($event_filter === 'feature') {
			$sticky = array_map('intval', (array) get_option('sticky_posts', array()));
			$args['post__in']            = !empty($args['post__in']) ? array_values(array_intersect((array) $args['post__in'], $sticky)) : $sticky;
			$args['post__in']            = !empty($args['post__in']) ? $args['post__in'] : array(0);
			$args['ignore_sticky_posts'] = 1;
		}

		$meta_settings = array('relation' => 'AND');
		$date_settings = array('relation' => 'AND');

		$advanced_filters = isset($view_options['postify_advanced_filter']) && !empty($view_options['postify_advanced_filter']) ? (array) $view_options['postify_advanced_filter'] : array();
		foreach ($advanced_filters as $advanced_filter) {
			switch ($advanced_filter) {
				case 'filter_option':
					$taxonomy_types = isset($view_options['postify_filter_options']['filter_options_group']) && !empty($view_options['postify_filter_options']['filter_options_group']) ? $view_options['postify_filter_options']['filter_options_group'] : '';
					if (!$taxonomy_types || !is_array($taxonomy_types)) {
						break;
					}
					$tax_settings = array();
					foreach ($taxonomy_types as $tax_type) {
						$filter_option    = isset($tax_type['filter_option']) ? $tax_type['filter_option'] : '';
						$all_button_label = isset($tax_type['ajax_filter_options']['ajax_rename_all_text']) ? $tax_type['ajax_filter_options']['ajax_rename_all_text'] : '';

						if ('category' === $filter_option || 'event_tag' === $filter_option) {
							$taxonomy = PostifyFunctions::postify_filter_taxonomy($filter_option);
							$selected = 'category' === $filter_option
								? (isset($tax_type['postify_select_categories']) ? $tax_type['postify_select_categories'] : '')
								: (isset($tax_type['postify_select_tags']) ? $tax_type['postify_select_tags'] : '');
							$terms = !empty($selected) ? array_map('intval', (array) $selected) : array();

							// No terms chosen: the filter row only offers live filtering and
							// does not narrow the listing.
							if (empty($terms)) {
								continue;
							}

							$operator = isset($tax_type['filter_option_operator']) ? $tax_type['filter_option_operator'] : 'IN';
							$operator = in_array($operator, array('IN', 'AND', 'NOT IN'), true) ? $operator : 'IN';
							if ('AND' === $operator && 1 === count($terms)) {
								$operator = 'IN';
							}

							$tax_settings[] = array(
								'taxonomy'         => $taxonomy,
								'field'            => 'term_id',
								// Without an "All" button the first term is pre-selected,
								// so the listing opens showing that term — as on Eventful.
								'terms'            => ($all_button_label || 'IN' !== $operator) ? $terms : array($terms[0]),
								'operator'         => $operator,
								'include_children' => ('AND' !== $operator),
							);
						} elseif (in_array($filter_option, array('event_timeframe', 'event_month', 'event_year'), true)) {
							if ('event_timeframe' === $filter_option) {
								$selected = isset($tax_type['select_start_end_date_type']) ? (array) $tax_type['select_start_end_date_type'] : array();
							} elseif ('event_month' === $filter_option) {
								$selected = isset($tax_type['select_event_month']) ? (array) $tax_type['select_event_month'] : array();
							} else {
								$selected = isset($tax_type['select_event_year']) ? (array) $tax_type['select_event_year'] : array();
							}
							// Nothing chosen means every period: no restriction.
							if (empty($selected)) {
								continue;
							}
							$or_group = array('relation' => 'OR');
							foreach ($selected as $single_term) {
								$clause = PostifyFunctions::postify_date_clause($single_term, $view_options, $id);
								if ($clause) {
									$or_group[] = $clause;
								}
							}
							if (count($or_group) > 1) {
								$date_settings[] = $or_group;
							}
						}
					}

					if (!empty($tax_settings)) {
						if (count($tax_settings) > 1) {
							$tax_settings['relation'] = 'AND';
						}
						$args['tax_query'] = $tax_settings; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Filtering posts by taxonomy is the core feature; the query is paginated.
					}
					break;
				case 'event_start_end':
					$clause = self::postify_start_end_date_clause($view_options);
					if ($clause) {
						$date_settings[] = $clause;
					}
					break;
				case 'keyword':
					$keyword_value = isset($view_options['postify_filter_by_keyword']['postify_set_event_keyword']) && !empty($view_options['postify_filter_by_keyword']['postify_set_event_keyword']) ? $view_options['postify_filter_by_keyword']['postify_set_event_keyword'] : '';
					if ($keyword_value) {
						$args['s'] = $keyword_value;
					}
					break;
			}
		}

		// Hide posts without a featured image.
		if (!empty($hide_event_without_thumbnail)) {
			$meta_settings[] = array(
				'key'     => '_thumbnail_id',
				'compare' => 'EXISTS',
			);
		}

		if (count($meta_settings) > 1) {
			$args['meta_query'] = $meta_settings; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only the featured-image check, on an indexed key; the query is paginated.
		}
		if (count($date_settings) > 1) {
			$args['date_query'] = $date_settings;
		}

		// Filters restored from a shared or reloaded URL.
		$filter_url_value = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : '';
		if (!empty($filter_url_value)) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
			$shortcode_id = isset($_GET['pfp']) ? sanitize_text_field(wp_unslash($_GET['pfp'])) : '';
			if ($shortcode_id == $id) {
				$selections = array();

				foreach (array('category', 'post_tag') as $taxonomy) {
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
					$value = isset($_GET["tx_$taxonomy"]) ? sanitize_text_field(wp_unslash($_GET["tx_$taxonomy"])) : '';
					if ('' !== $value) {
						$selections[] = array('taxonomy' => $taxonomy, 'term_id' => implode(',', array_map('absint', explode(',', $value))));
					}
				}

				foreach (array('event_timeframe', 'event_month', 'event_year') as $date_filter) {
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
					$value = isset($_GET["tx_$date_filter"]) ? sanitize_text_field(wp_unslash($_GET["tx_$date_filter"])) : '';
					if ('' !== $value) {
						$selections[] = array('taxonomy' => $date_filter, 'term_id' => implode(',', array_map('sanitize_key', explode(',', $value))));
					}
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
				$keyword = isset($_GET['postify_keyword']) ? sanitize_text_field(wp_unslash($_GET['postify_keyword'])) : '';

				if (!empty($selections) || '' !== $keyword) {
					$args = PostifyFunctions::modify_query_params(
						$args,
						$keyword,
						$selections,
						'',
						isset($args['post__in']) ? $args['post__in'] : array(),
						$view_options,
						$id
					);
				}
			}
		}

		/**
		 * Filter the final query args used to fetch a view's posts.
		 *
		 * @param array  $args          The assembled WP_Query args.
		 * @param array  $view_options  The view options.
		 * @param int    $id            The view (shortcode) ID.
		 * @param string $layout_preset The resolved layout preset.
		 * @param string $on_screen     Screen context ('on_mobile' or null).
		 */
		return apply_filters('postify_query_args', $args, $view_options, $id, $layout_preset, $on_screen);
	}

	/**
	 * The date_query clause for the "Specific Date, Year or Period" filter.
	 *
	 * @param array $view_options The view's options.
	 * @return array|null
	 */
	public static function postify_start_end_date_clause($view_options)
	{
		$settings  = isset($view_options['postify_filter_by_event_start_end_date']) && is_array($view_options['postify_filter_by_event_start_end_date']) ? $view_options['postify_filter_by_event_start_end_date'] : array();
		$date_type = isset($settings['postify_select_start_end_date_type']) ? $settings['postify_select_start_end_date_type'] : '';

		switch ($date_type) {
			case 'specific_date':
				$date = isset($settings['postify_select_start_end_specific_date']) ? $settings['postify_select_start_end_specific_date'] : '';
				$time = $date ? strtotime($date) : false;
				if ($time) {
					return array(
						'year'  => (int) gmdate('Y', $time),
						'month' => (int) gmdate('n', $time),
						'day'   => (int) gmdate('j', $time),
					);
				}
				break;

			case 'specific_year':
				$year = isset($settings['postify_select_start_end_specific_year']['all']) ? absint($settings['postify_select_start_end_specific_year']['all']) : 0;
				if ($year) {
					return array('year' => $year);
				}
				break;

			case 'specific_period':
				$from_to = isset($settings['postify_select_start_end_date_from_to']) ? $settings['postify_select_start_end_date_from_to'] : array();
				if (!empty($from_to['from']) && !empty($from_to['to'])) {
					return array(
						'after'     => sanitize_text_field($from_to['from']) . ' 00:00:00',
						'before'    => sanitize_text_field($from_to['to']) . ' 23:59:59',
						'inclusive' => true,
					);
				}
				break;
		}

		return null;
	}
}
