<?php

namespace ThemeAtelier\Postify\Frontend\Helpers;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport;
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
		// The layout's post type. One that is no longer registered (its plugin
		// was switched off) shows nothing rather than falling back to posts.
		$postify_post_type = PostifyFunctions::postify_layout_post_type($view_options);
		$no_post_type      = null === $postify_post_type;
		if ($no_post_type) {
			$postify_post_type = 'post';
		}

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
			// These render every post into the page and page through them in the
			// browser, so "no Limit" used to mean every post on the site: on a
			// large blog, thousands of slides in one page. Without a Limit they
			// show at most this many; a Limit, when set, applies as is.
			if (!empty($view_options['postify_event_limit'])) {
				$event_per_page = $event_limit;
			} else {
				/**
				 * Filters how many posts a Carousel, Slider or horizontal Timeline
				 * shows when its Limit is empty.
				 *
				 * @param int   $max          Maximum number of posts. Default 100.
				 * @param int   $id           The layout ID.
				 * @param array $view_options The layout's view options.
				 */
				$event_per_page = max(1, (int) apply_filters('postify_carousel_max_posts', 100, $id, $view_options));
			}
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
		$current_id   = PostifyFunctions::postify_current_post_id();

		if ('specific' === $event_filter) {
			// Include specific posts.
			$include_posts = isset($view_options['postify_include_only_posts']) ? $view_options['postify_include_only_posts'] : '';
			$include_posts = !empty($include_posts) ? array_map('intval', (array) $include_posts) : array();
			if (!empty($include_posts)) {
				$args['post__in'] = $include_posts;
			}
		}

		// Exclusions apply to every source but Featured, which lists exactly
		// the sticky posts. They used to apply to "Specific" only; the field
		// was hidden for the others, so no saved layout relied on that.
		if ('feature' !== $event_filter) {
			$exclude_post_set = isset($view_options['postify_exclude_post_set']) && is_array($view_options['postify_exclude_post_set']) ? $view_options['postify_exclude_post_set'] : array();
			$exclude_too      = !empty($exclude_post_set['postify_exclude_too']) ? (array) $exclude_post_set['postify_exclude_too'] : array();
			$exclude_list     = !empty($exclude_post_set['postify_exclude_posts']) ? array_map('intval', (array) $exclude_post_set['postify_exclude_posts']) : array();
			// Related posts never list the post they are related to.
			if ($current_id && (in_array('current', $exclude_too, true) || 'related' === $event_filter)) {
				$exclude_list[] = $current_id;
			}
			$exclude_list = array_values(array_unique(array_filter($exclude_list)));

			if (!empty($exclude_list) && !empty($args['post__in'])) {
				$args['post__in'] = array_values(array_diff($args['post__in'], $exclude_list));
				if (empty($args['post__in'])) {
					$args['post__in'] = array(0);
				}
			} elseif (!empty($exclude_list)) {
				$args['post__not_in'] = $exclude_list; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Excludes only a small, user-chosen set of posts.
			}

			// Exclude password protected posts.
			if (in_array('password_protected', $exclude_too, true)) {
				$args['has_password'] = false;
			}
		}

		// Related: posts sharing a term with the post being viewed. Anywhere
		// else (an archive, the home page) there is nothing to relate to, and
		// the layout lists the latest posts instead.
		if ('related' === $event_filter && $current_id) {
			$related_by = isset($view_options['postify_related_by']) ? (string) $view_options['postify_related_by'] : 'category';
			$taxonomies = 'all' === $related_by
				? array_keys(array_filter(get_object_taxonomies(get_post_type($current_id), 'objects'), function ($taxonomy) {
					return 'post_format' !== $taxonomy->name && is_taxonomy_viewable($taxonomy);
				}))
				: array(PostifyFunctions::postify_filter_taxonomy($related_by));
			$related = array('relation' => 'OR');
			foreach ($taxonomies as $taxonomy) {
				if (!is_object_in_taxonomy($postify_post_type, $taxonomy)) {
					continue;
				}
				$terms = wp_get_post_terms($current_id, $taxonomy, array('fields' => 'ids'));
				if (!is_wp_error($terms) && !empty($terms)) {
					$related[] = array(
						'taxonomy' => $taxonomy,
						'field'    => 'term_id',
						'terms'    => array_map('intval', $terms),
					);
				}
			}
			if (count($related) > 1) {
				$args = PostifyPostTypeSupport::add_tax_clauses($args, array($related));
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
		if (in_array($filter_order_by, array('meta_value', 'meta_value_num'), true)) {
			$order_meta_key = isset($view_options['filter_order_meta_key']) ? sanitize_text_field((string) $view_options['filter_order_meta_key']) : '';
			if ('' !== $order_meta_key) {
				$args['meta_key'] = $order_meta_key; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Ordering by a custom field the user chose.
				$args['orderby']  = $filter_order_by;
			}
		} elseif (isset(PostifyPostTypeSupport::orderby_post_types()[$filter_order_by])) {
			$types = PostifyPostTypeSupport::orderby_post_types()[$filter_order_by];
			if (in_array($postify_post_type, $types, true)) {
				$args = array_merge($args, (array) PostifyPostTypeSupport::sort_args($filter_order_by, $filter_order));
			}
		}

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
		$limit_by_date = !empty($view_options['postify_limit_by_date']);
		$row_authors_in = array();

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

						if (PostifyFunctions::postify_is_taxonomy_filter($filter_option)) {
							$taxonomy = PostifyFunctions::postify_filter_taxonomy($filter_option);
							$terms    = PostifyFunctions::postify_filter_selected_terms($tax_type, $filter_option);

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
						} elseif ('postify_author' === $filter_option) {
							// Like a taxonomy row: the authors it offers are the ones listed.
							$row_authors = !empty($tax_type['postify_select_authors']) ? array_values(array_filter(array_map('intval', (array) $tax_type['postify_select_authors']))) : array();
							if ($row_authors) {
								$row_authors_in = $row_authors;
							}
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
						// Added to, not in place of, the Related clause above.
						$args = PostifyPostTypeSupport::add_tax_clauses($args, $tax_settings);
					}
					break;
				case 'event_start_end':
					// Layouts saved before "Limit by Date" moved to the Posts tab;
					// handled below with the setting that replaced it.
					$limit_by_date = true;
					break;
				case 'keyword':
					$keyword_value = isset($view_options['postify_filter_by_keyword']['postify_set_event_keyword']) && !empty($view_options['postify_filter_by_keyword']['postify_set_event_keyword']) ? $view_options['postify_filter_by_keyword']['postify_set_event_keyword'] : '';
					if ($keyword_value) {
						$args['s'] = $keyword_value;
					}
					break;
			}
		}

		if ($limit_by_date) {
			$clause = self::postify_start_end_date_clause($view_options);
			if ($clause) {
				$date_settings[] = $clause;
			}
		}

		// Narrow by taxonomy terms chosen on the Posts tab.
		$query_terms = array();
		foreach (array('postify_query_categories' => 'category', 'postify_query_tags' => 'post_tag') as $key => $taxonomy) {
			if (!empty($view_options[$key]) && is_object_in_taxonomy($postify_post_type, $taxonomy)) {
				$query_terms[$taxonomy] = array_map('intval', (array) $view_options[$key]);
			}
		}
		if (!empty($view_options['postify_query_terms'])) {
			$terms = get_terms(array(
				'include'    => array_map('intval', (array) $view_options['postify_query_terms']),
				'hide_empty' => false,
			));
			if (!is_wp_error($terms)) {
				foreach ($terms as $term) {
					if (is_object_in_taxonomy($postify_post_type, $term->taxonomy) && !in_array($term->taxonomy, array('category', 'post_tag'), true)) {
						$query_terms[$term->taxonomy][] = (int) $term->term_id;
					}
				}
			}
		}
		if (!empty($query_terms)) {
			$exclude = isset($view_options['postify_query_tax_operator']) && 'NOT IN' === $view_options['postify_query_tax_operator'];
			$clauses = array();
			foreach ($query_terms as $taxonomy => $ids) {
				$clauses[] = array(
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => array_values(array_unique($ids)),
					'operator' => $exclude ? 'NOT IN' : 'IN',
				);
			}
			// Including: a post in any of the chosen terms. Excluding: in none.
			if (!$exclude && count($clauses) > 1) {
				$clauses = array(array_merge(array('relation' => 'OR'), $clauses));
			}
			$args = PostifyPostTypeSupport::add_tax_clauses($args, $clauses);
		}

		// Narrow by author.
		$authors = !empty($view_options['postify_authors']) ? array_values(array_filter(array_map('intval', (array) $view_options['postify_authors']))) : array();
		if (!empty($authors)) {
			if (isset($view_options['postify_authors_mode']) && 'exclude' === $view_options['postify_authors_mode']) {
				$args['author__not_in'] = $authors;
			} else {
				$args['author__in'] = $authors;
			}
		}
		if (!empty($row_authors_in)) {
			$args['author__in'] = !empty($args['author__in']) ? array_values(array_intersect($args['author__in'], $row_authors_in)) : $row_authors_in;
			if (empty($args['author__in'])) {
				$args['author__in'] = array(0);
			}
		}

		// Narrow by a custom field.
		if (!empty($view_options['postify_meta_filter'])) {
			$clause = self::postify_meta_condition($view_options);
			if ($clause) {
				$meta_settings[] = $clause;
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

		// Products (on sale, featured, stock) and events (upcoming, past).
		$args = PostifyPostTypeSupport::query_args($args, $view_options, $postify_post_type);

		// Skip the first N posts. Done by excluding their IDs rather than with
		// WP_Query's `offset`, which breaks `paged` pagination.
		$offset = !empty($view_options['postify_offset']) ? absint($view_options['postify_offset']) : 0;
		if ($offset > 0 && !$no_post_type) {
			$skip_args                   = $args;
			$skip_args['posts_per_page'] = $offset;
			$skip_args['paged']          = 1;
			$skip_args['ignore_sticky_posts'] = $sticky_post_position;
			$skip = PostifyFunctions::postify_get_ids($skip_args);
			if (!empty($skip)) {
				if (!empty($args['post__in'])) {
					$args['post__in'] = array_values(array_diff((array) $args['post__in'], $skip));
					if (empty($args['post__in'])) {
						$args['post__in'] = array(0);
					}
				} else {
					$args['post__not_in'] = array_values(array_unique(array_merge(isset($args['post__not_in']) ? (array) $args['post__not_in'] : array(), $skip))); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- At most the few posts the Offset skips.
				}
			}
		}

		// Filters restored from a shared or reloaded URL.
		$filter_url_value = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : '';
		if (!empty($filter_url_value)) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
			$shortcode_id = isset($_GET['pfp']) ? sanitize_text_field(wp_unslash($_GET['pfp'])) : '';
			if ($shortcode_id == $id) {
				$selections = array();

				foreach (array_merge(array('category', 'post_tag'), array_keys(PostifyFunctions::postify_custom_filter_taxonomies())) as $taxonomy) {
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
					$value = isset($_GET["tx_$taxonomy"]) ? sanitize_text_field(wp_unslash($_GET["tx_$taxonomy"])) : '';
					if ('' !== $value) {
						$selections[] = array('taxonomy' => $taxonomy, 'term_id' => implode(',', array_map('absint', explode(',', $value))));
					}
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
				$value = isset($_GET['tx_postify_author']) ? sanitize_text_field(wp_unslash($_GET['tx_postify_author'])) : '';
				if ('' !== $value) {
					$selections[] = array('taxonomy' => 'postify_author', 'term_id' => implode(',', array_map('absint', explode(',', $value))));
				}
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
				$value = isset($_GET['tx_postify_sort']) ? sanitize_key(wp_unslash($_GET['tx_postify_sort'])) : '';
				if ('' !== $value) {
					$selections[] = array('taxonomy' => 'postify_sort', 'term_id' => $value);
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
						isset($args['post__in']) ? $args['post__in'] : null,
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
		if ($no_post_type) {
			$args['post__in'] = array(0);
		}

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

			case 'last_days':
				$days = isset($settings['postify_select_start_end_last_days']) ? absint($settings['postify_select_start_end_last_days']) : 0;
				if ($days) {
					return array(
						'after'     => gmdate('Y-m-d 00:00:00', (int) current_time('timestamp') - ($days - 1) * DAY_IN_SECONDS), // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- post_date is in site time.
						'inclusive' => true,
					);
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

	/**
	 * The meta_query clause for the "Custom Field" condition.
	 *
	 * @param array $view_options The view's options.
	 * @return array|null
	 */
	public static function postify_meta_condition($view_options)
	{
		$key = isset($view_options['postify_meta_key']) ? sanitize_text_field((string) $view_options['postify_meta_key']) : '';
		if ('' === $key) {
			return null;
		}
		$compare = isset($view_options['postify_meta_compare']) ? (string) $view_options['postify_meta_compare'] : '=';
		$allowed = array('=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'EXISTS', 'NOT EXISTS');
		if (!in_array($compare, $allowed, true)) {
			$compare = '=';
		}
		$clause = array(
			'key'     => $key,
			'compare' => $compare,
		);
		if (!in_array($compare, array('EXISTS', 'NOT EXISTS'), true)) {
			$value           = isset($view_options['postify_meta_value']) ? sanitize_text_field((string) $view_options['postify_meta_value']) : '';
			$clause['value'] = $value;
			// Compare numbers as numbers, so 10 sorts above 9.
			if (in_array($compare, array('>', '>=', '<', '<='), true) && is_numeric($value)) {
				$clause['type'] = 'NUMERIC';
			}
		}
		return $clause;
	}
}
