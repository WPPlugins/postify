<?php

namespace ThemeAtelier\Postify\Frontend\Helpers;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyQueryInside;
use ThemeAtelier\Postify\Admin\Preview\Preview;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The file of live filter.
 *
 * @package Postify
 * @subpackage Postify/public/helper
 *
 * @since 4.0.0
 */

/**
 * Live filter helper method.
 *
 * @since 4.0.0
 */
class PostifyLiveFilter
{
	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    4.0.0
	 */
	public function __construct()
	{
		add_action('wp_ajax_postify_live_filter_reset', array($this, 'postify_live_filter_reset'));
		add_action('wp_ajax_postify_admin_live_filter_reset', array($this, 'postify_admin_live_filter_reset'));
		add_action('wp_ajax_nopriv_postify_live_filter_reset', array($this, 'postify_live_filter_reset'));
	}
	/**
	 * Live filter markup style.
	 *
	 * @param string $btn_type Filter type.
	 * @param string $taxonomy Current taxonomy to view.
	 * @param string $label filter label.
	 * @param string $all_text all text.
	 * @param string $align alignment.
	 * @param bool   $show_count show hide post count.
	 * @param int    $term term id.
	 * @param string $name term name.
	 * @param int    $p_count term found post.
	 * @param int    $id   post id.
	 * @param string $pre_selected selected.
	 * @param string $pre_checked  checked.
	 * @return array
	 */
	public static function postify_filter_style($number_of_columns, $taxonomy_types_index, $btn_type, $ajax_filter_icon, $taxonomy, $label, $all_text, $align = 'center', $show_count = false, $term = null, $name = null, $p_count = null, $id = '', $pre_selected = '', $pre_checked = '', $query_args = array())
	{
		if ($show_count) {
			$event_count_markup = '<span class="postify-count">(' . esc_html($p_count) . ')</span>';
		} else {
			$event_count_markup = '';
		}
		$ajax_filter_options = isset($taxonomy_types_index['ajax_filter_options']) ? $taxonomy_types_index['ajax_filter_options'] : array();
		$postify_filter_btn_color = isset($ajax_filter_options['postify_filter_btn_color']) ? $ajax_filter_options['postify_filter_btn_color'] : '';
		$g_option = get_option('ta_postify_options');
		$filter_bar_button_color = isset($g_option['filter_bar_button_color']) ? $g_option['filter_bar_button_color'] : '';
		$btn_text_color = isset($filter_bar_button_color['text_color']) ? $filter_bar_button_color['text_color'] : '#5e5e5e';
		$btn_text_acolor = isset($filter_bar_button_color['text_acolor']) ? $filter_bar_button_color['text_acolor'] : '#ffffff';
		$btn_border_color = isset($filter_bar_button_color['border_color']) ? $filter_bar_button_color['border_color'] : '#bbbbbb';
		$btn_border_acolor = isset($filter_bar_button_color['border_acolor']) ? $filter_bar_button_color['border_acolor'] : '#222222';
		$btn_background = isset($filter_bar_button_color['background']) ? $filter_bar_button_color['background'] : '#ffffff';
		$btn_active_background = isset($filter_bar_button_color['active_background']) ? $filter_bar_button_color['active_background'] : '#222222';

		$filter_btn_text_color = !empty($postify_filter_btn_color['text_color']) ? $postify_filter_btn_color['text_color'] : $btn_text_color;
		$filter_btn_text_acolor = !empty($postify_filter_btn_color['text_acolor']) ? $postify_filter_btn_color['text_acolor'] : $btn_text_acolor;
		$filter_btn_border_color = !empty($postify_filter_btn_color['border_color']) ? $postify_filter_btn_color['border_color'] : $btn_border_color;
		$filter_btn_border_acolor = !empty($postify_filter_btn_color['border_acolor']) ? $postify_filter_btn_color['border_acolor'] : $btn_border_acolor;
		$filter_btn_background = !empty($postify_filter_btn_color['background']) ? $postify_filter_btn_color['background'] : $btn_background;
		$filter_btn_active_background = !empty($postify_filter_btn_color['active_background']) ? $postify_filter_btn_color['active_background'] : $btn_active_background;


		$is_checked       = $pre_checked;
		$is_selected      = $pre_selected;
		$checked          = $pre_checked;
		$selected         = $pre_selected;
		$filter_url_value = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : '';
		if (!empty($filter_url_value)) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
			$shortcode_id = isset($_GET['pfp']) ? sanitize_text_field(wp_unslash($_GET['pfp'])) : '';
			if ($shortcode_id == $id) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
				$filter_url_value = isset($_GET["tx_$taxonomy"]) ? sanitize_text_field(wp_unslash($_GET["tx_$taxonomy"])) : '';
				if (!empty($filter_url_value)) {
					if (strpos($filter_url_value, ',') !== false) {
						$filter_url_value = explode(',', $filter_url_value);
					}
					if (is_array($filter_url_value)) {
						if (in_array($term, $filter_url_value)) {
							$is_checked  = 'checked';
							$is_selected = 'selected';
						} else {
							$is_checked  = $pre_checked;
							$is_selected = $pre_selected;
						}
					} else {
						if ($filter_url_value == $term) {
							$is_checked  = 'checked';
							$is_selected = 'selected';
						} else {
							$is_checked  = $pre_checked;
							$is_selected = $pre_selected;
						}
					}
				}
			}
		}

		$checked  = $pre_checked;
		$selected = $pre_selected;

		if ('fl_checkbox' === $btn_type) {
			$all_label  = !empty($all_text) ? esc_html($all_text) : '';
			$all_button = !empty($all_text) ? '<div class="fl_checkbox"><label><input checked type="checkbox" name="' . esc_attr($taxonomy) . '" data-taxonomy="' . esc_attr($taxonomy) . '"value="all">' . $all_label . '</label></div>' : '';
			$first_item = '<form class="postify__filter_by-checkbox postify__bar ' . esc_attr(PostifyLoopHtml::postify_post_responsive_columns($layout = "", $number_of_columns)) . '" data-taxonomy="' . esc_attr($taxonomy) . '" style="text-align:' . esc_attr($align) . ';">';
			if ($label) {
				$first_item .= '<p>' . esc_html($label) . '</p>';
			}

			$push_item  = '<div class="fl_checkbox"><label><input ' . esc_attr($is_checked) . ' name="' . esc_attr($taxonomy) . '" type="checkbox" ' . esc_attr($checked) . ' data-taxonomy="' . esc_attr($taxonomy) . '" value="' . esc_attr($term) . '">' . esc_html($name) . $event_count_markup . '</span></label></div>';
		} elseif ('fl_radio' === $btn_type) {
			$all_label  = !empty($all_text) ? esc_html($all_text) : '';
			$all_button = !empty($all_text) ? '<div class="fl_radio"><label><input checked type="radio" name="' . esc_attr($taxonomy) . '" data-taxonomy="' . esc_attr($taxonomy) . '"value="all">' . $all_label . '</label></div>' : '';
			$first_item = '<form class="postify__filter_by postify__bar ' . esc_attr(PostifyLoopHtml::postify_post_responsive_columns($layout = "", $number_of_columns)) . '" style="text-align:' . esc_attr($align) . ';"> <p>' . esc_html($label) . '</p>' . $all_button;
			$push_item  = '<div class="fl_radio"><label><input ' . esc_attr($is_checked) . ' name="' . esc_attr($taxonomy) . '" type="radio" ' . esc_attr($checked) . ' data-taxonomy="' . esc_attr($taxonomy) . '" value="' . esc_attr($term) . '">' . esc_html($name) . $event_count_markup . '</span></label></div>';
		} elseif ('fl_btn' === $btn_type) {
			$all_label  = !empty($all_text) ? '<div><i class="' . esc_attr($ajax_filter_icon) . '"></i>' . esc_html($all_text) . '</div>' : '';
			$all_button = !empty($all_text) ? '<div class="fl_radio"><label><input checked type="radio" name="' . esc_attr($taxonomy) . '" data-taxonomy="' . esc_attr($taxonomy) . '" value="all">' . $all_label . '</label></div>' : '';

			$first_item = '<form class="postify__filter_by postify__bar ' . esc_attr(PostifyLoopHtml::postify_post_responsive_columns($layout = "", $number_of_columns)) . ' fl_button filter-' . esc_attr($taxonomy) . '" 
				style="
					text-align: ' . esc_attr($align) . ';
					--postify-filter-btn-text-color: ' . esc_attr($filter_btn_text_color) . ';
					--postify_filter_btn_text_acolor: ' . esc_attr($filter_btn_text_acolor) . ';
					--postify_filter_btn_border_color: ' . esc_attr($filter_btn_border_color) . ';
					--postify_filter_btn_border_acolor: ' . esc_attr($filter_btn_border_acolor) . ';
					--postify_filter_btn_background: ' . esc_attr($filter_btn_background) . ';
					--postify_filter_btn_active_background: ' . esc_attr($filter_btn_active_background) . ';">';
			if (!empty($label)) {
				$first_item .= '<p>' . esc_html($label) . '</p>';
			}
			$first_item .= $all_button;

			$push_item  = '<div class="fl_radio"><label><input ' . esc_attr($is_checked) . ' name="' . esc_attr($taxonomy) . '" type="radio" ' . esc_attr($checked) . ' data-taxonomy="' . esc_attr($taxonomy) . '" value="' . esc_attr($term) . '"><div>' . esc_html($name) . $event_count_markup . '</div></label></div>';
		} else {
			$all_label  = !empty($all_text) ? esc_html($all_text) : '';
			$all_button = !empty($all_text) ? '<option value="all"  data-taxonomy="' . esc_attr($taxonomy) . '">' . $all_label . '</option>' : '';

			$first_item = '<form class="postify__filter_by postify__bar ' . esc_attr(PostifyLoopHtml::postify_post_responsive_columns($layout = "", $number_of_columns)) . '" style="text-align:' . esc_attr($align) . ';">';

			if ($label) {
				$first_item .= '<label for="' . esc_attr($taxonomy) . '" class="postify-label">' . esc_html($label) . '</label>';
			}
			$first_item .= '<div class="postify_select_area"> <i class="' . esc_attr($ajax_filter_icon) . '"></i><select id="' . esc_attr($taxonomy) . '">' . $all_button;
			$push_item  = '<option data-taxonomy="' . esc_attr($taxonomy) . '" ' . esc_attr($selected) . ' ' . esc_attr($is_selected) . ' value="' . esc_attr($term) . '">' . esc_html($name) . $event_count_markup . '</option>';
		}
		$filter_output = array(
			'first_item' => $first_item,
			'push_item'  => $push_item,
		);

		return $filter_output;
	}
	/**
	 * Live Filter reset after ajax request.
	 */
	public static function postify_live_filter_reset()
	{
		if (! check_ajax_referer('postify_nonce', 'nonce', false)) {
			PostifyFunctions::postify_ajax_denied();
		}
		$postify_gl_id           = isset($_POST['id']) ? absint($_POST['id']) : '';
		$keyword             = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$postify_lang            = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		$last_filter         = isset($_POST['last_filter']) ? sanitize_text_field(wp_unslash($_POST['last_filter'])) : '';
		$selected_term_list  = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : ''; //phpcs:ignore
		$options                 	= get_post_meta($postify_gl_id, 'ta_postify_view_options', true);
		$query_args                   = PostifyQueryInside::get_filtered_content($options, $postify_gl_id);
		$query_args['fields']         = 'ids';
		$event_limit                   = isset($options['postify_event_limit']) && !empty($options['postify_event_limit']) ? $options['postify_event_limit'] : 10000;
		$query_args['posts_per_page'] = $event_limit;
		$query_event_ids               = PostifyFunctions::postify_get_ids($query_args);

		$query_args = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $options, $postify_gl_id);

		self::postify_live_filter_options($options, $query_args, $postify_gl_id, $selected_term_list, $last_filter);
		wp_die();
	}

	/**
	 * Filter Options.
	 *
	 * @param array  $options options array.
	 * @param  array  $query_args  query array.
	 * @param  string $id shortcode id.
	 * @param  bool   $is_term_intersect is_ajax.
	 * @param  array  $selected_term_list selected term list.
	 * @param  string $last_filter last filter.
	 * @return void
	 */
	public static function postify_live_filter_options($options, $query_args = '', $id = '', $selected_term_list = array(), $last_filter = '')
	{
		$filter_by                    = isset($options['postify_advanced_filter']) ? $options['postify_advanced_filter'] : array();
		$event_limit                   = isset($options['postify_event_limit']) && !empty($options['postify_event_limit']) ? $options['postify_event_limit'] : 10000;
		$new_query_args = $query_args;
		$query_args['posts_per_page'] = $event_limit;
		$query_args['fields']         = 'ids';
		if (in_array('filter_option', $filter_by, true)) {

			$postify_filter_options = isset($options['postify_filter_options']) ? $options['postify_filter_options'] : '';
			$filter_options_group = isset($postify_filter_options['filter_options_group']) ? $postify_filter_options['filter_options_group'] : '';
			$relation = 'AND';

			$filter_option_columns = isset($postify_filter_options['filter_option_columns']) ? $postify_filter_options['filter_option_columns'] : '';

			if (!empty($filter_options_group)) {
				$output         = '';
				$newterm_array  = array();
				$index          = 0;
				$taxonomies     = array();
				$options_count = count($filter_options_group);
				while ($index < $options_count) {
					$item = $filter_options_group[$index];
					$add_filter = isset($filter_options_group[$index]['add_filter_option_event']) ? $filter_options_group[$index]['add_filter_option_event'] : '';
					if ($add_filter) {
						$filter_option = isset($item['filter_option']) ? $item['filter_option'] : '';
						$terms = self::postify_filter_terms($item, $filter_option);
						if ('category' === $filter_option || 'event_tag' === $filter_option) {
							$filter_option = PostifyFunctions::postify_filter_taxonomy($filter_option);
						} elseif (!in_array($filter_option, array('event_timeframe', 'event_month', 'event_year'), true)) {
							// Filters Postify does not offer (venue, organizer and the like
							// from a view imported from Eventful) are skipped.
							$index++;
							continue;
						}

						$all_post_ids = PostifyFunctions::postify_get_ids($query_args);
						$event_limit = count($all_post_ids);
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
						$url_last_filter = isset($_GET['slf']) ? sanitize_text_field(wp_unslash($_GET['slf'])) : '';

						if (! empty($selected_term_list) && is_array($selected_term_list)) {
							if ($last_filter == $filter_option && 'AND' === $relation) {
								$new_query = $query_args;
								$all_post_ids = PostifyFunctions::postify_get_ids(self::postify_without_filter($new_query, $filter_option));
								$event_limit  = count($all_post_ids);
							}
						} elseif ($url_last_filter == $filter_option && 'AND' === $relation) {
							$new_query = $query_args;
							$all_post_ids = PostifyFunctions::postify_get_ids(self::postify_without_filter($new_query, $filter_option));
							$event_limit  = count($all_post_ids);
						}

						$filter_options = isset($item['ajax_filter_options']) ? $item['ajax_filter_options'] : '';
						$all_text = !empty($filter_options['ajax_rename_all_text']) ? $filter_options['ajax_rename_all_text'] : '';

						$btn_style = isset($filter_options['ajax_filter_style']) ? $filter_options['ajax_filter_style'] : 'fl_dropdown';
						$ajax_filter_icon = isset($filter_options['ajax_filter_icon']) ? $filter_options['ajax_filter_icon'] : 'icofont-filter';
						$label = !empty($filter_options['ajax_filter_label']) ? $filter_options['ajax_filter_label'] : '';
						$hide_empty = isset($filter_options['ajax_hide_empty']) ? $filter_options['ajax_hide_empty'] : '';
						$show_count = isset($filter_options['ajax_show_count']) ? $filter_options['ajax_show_count'] : '';
						$align = isset($filter_options['postify_live_filter_align']) ? $filter_options['postify_live_filter_align'] : 'center';

						if (!empty($terms) && !empty($filter_option)) {
							$filter_item = self::postify_filter_style($filter_option_columns, $item, $btn_style, $ajax_filter_icon, $filter_option, $label, $all_text, $align);
							$newterm_array[$index] = array($filter_item['first_item']);

							foreach ($terms as $term) {
								$selected = '';
								$checked = '';
								if (! empty($selected_term_list) && is_array($selected_term_list)) {
									foreach ($selected_term_list as $tax_type) {
										$cr_taxonomy = $tax_type['taxonomy'];
										$cr_terms = is_array($tax_type['term_id']) ? $tax_type['term_id'] : explode(',', $tax_type['term_id']);

										if ($cr_taxonomy === $filter_option && in_array($term, $cr_terms)) {
											$selected = 'selected';
											$checked = 'checked';
											break;
										}
									}
								}
								$term_name = self::postify_term_name($filter_option, $term);
								if (null === $term_name) {
									continue;
								}

								// The count is only rendered with "show count" on and only used
								// with "hide empty" on; skipping the query otherwise keeps a
								// keystroke from fanning out into a query per term.
								$term_post_count = 0;
								if ($show_count || $hide_empty) {
									$count_query = PostifyFunctions::modify_query_params(
										self::postify_without_filter($query_args, $filter_option),
										'',
										array(array('taxonomy' => $filter_option, 'term_id' => (string) $term)),
										'',
										isset($query_args['post__in']) ? $query_args['post__in'] : array(),
										$options,
										$id
									);
									$count_posts     = PostifyFunctions::postify_get_ids($count_query);
									$term_post_count = count(array_intersect($count_posts, $all_post_ids));
								}

								if (!$hide_empty || ($hide_empty && $term_post_count > 0)) {
									$push_item = self::postify_filter_style($filter_option_columns, $item, $btn_style, $ajax_filter_icon, $filter_option, $label, $all_text, $align, $show_count, $term, $term_name, $term_post_count, $id, $selected, $checked, $new_query_args)['push_item'];
									array_push($newterm_array[$index], $push_item);
								}
							}
							if (!$all_text) {
								$newterm_array[$index][1] = preg_replace('/ type=/i', ' selected checked type=', $newterm_array[$index][1]);
							}

							$tax_html = implode('', $newterm_array[$index]);

							$output .= force_balance_tags($tax_html);
						}
					}
					$index++;
				}
				echo wp_kses($output, PostifyFunctions::postify_filter_bar_allowed_tags());
			}
		}
	}

	/**
	 * The values a filter row offers: the ones chosen in the editor, or every
	 * value there is when none were chosen.
	 *
	 * @param array  $item          The filter row.
	 * @param string $filter_option category | event_tag | event_timeframe | event_month | event_year.
	 * @return array
	 */
	private static function postify_filter_terms($item, $filter_option)
	{
		switch ($filter_option) {
			case 'category':
			case 'event_tag':
				$key      = 'category' === $filter_option ? 'postify_select_categories' : 'postify_select_tags';
				$selected = !empty($item[$key]) ? (array) $item[$key] : array();
				if ($selected) {
					return $selected;
				}
				$all = get_terms(array('taxonomy' => PostifyFunctions::postify_filter_taxonomy($filter_option), 'fields' => 'ids', 'hide_empty' => false));
				return is_wp_error($all) ? array() : $all;
			case 'event_timeframe':
				return !empty($item['select_start_end_date_type']) ? (array) $item['select_start_end_date_type'] : array('yesterday', 'today_only', 'this_week', 'this_month', 'this_year', 'week_ago', 'month_ago', 'year_ago');
			case 'event_month':
				return !empty($item['select_event_month']) ? (array) $item['select_event_month'] : array('january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december');
			case 'event_year':
				// A manual selection narrows the years; empty means every year with posts.
				return !empty($item['select_event_year']) ? (array) $item['select_event_year'] : PostifyFunctions::postify_get_post_years();
		}
		return array();
	}

	/**
	 * The label a filter value is shown with, or null when it should not be shown.
	 *
	 * @param string     $filter_option Taxonomy or a date filter key.
	 * @param int|string $term          The value.
	 * @return string|null
	 */
	private static function postify_term_name($filter_option, $term)
	{
		if ('event_timeframe' === $filter_option) {
			$labels = array(
				'yesterday'  => __('Yesterday', 'postify'),
				'today_only' => __('Today Only', 'postify'),
				'this_week'  => __('This Week', 'postify'),
				'this_month' => __('This Month', 'postify'),
				'this_year'  => __('This Year', 'postify'),
				'week_ago'   => __('1 Week ago to today', 'postify'),
				'month_ago'  => __('1 month ago to today', 'postify'),
				'year_ago'   => __('1 year ago to today', 'postify'),
			);
			return isset($labels[$term]) ? $labels[$term] : null;
		}
		if ('event_month' === $filter_option) {
			$months = array('january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december');
			$index  = array_search((string) $term, $months, true);
			// Localised through the site's own month names.
			return false === $index ? null : date_i18n('F', mktime(0, 0, 0, $index + 1, 1));
		}
		if ('event_year' === $filter_option) {
			return preg_match('/^\d{4}$/', (string) $term) ? (string) $term : null;
		}
		$p_term = get_term((int) $term, $filter_option);
		return ($p_term && !is_wp_error($p_term)) ? $p_term->name : null;
	}

	/**
	 * A query with one filter's own constraint removed, so that filter's
	 * buttons count against everything else the visitor has chosen.
	 *
	 * @param array  $query_args    The query.
	 * @param string $filter_option Taxonomy or a date filter key.
	 * @return array
	 */
	private static function postify_without_filter($query_args, $filter_option)
	{
		if (in_array($filter_option, array('event_timeframe', 'event_month', 'event_year'), true)) {
			return $query_args;
		}
		if (!empty($query_args['tax_query']) && is_array($query_args['tax_query'])) {
			foreach ($query_args['tax_query'] as $key => $value) {
				if (is_array($value) && isset($value['taxonomy']) && $value['taxonomy'] === $filter_option) {
					unset($query_args['tax_query'][$key]);
				}
			}
		}
		return $query_args;
	}

	/**
	 * Live Filter reset after ajax request.
	 */
	public static function postify_admin_live_filter_reset()
	{
		if (! check_ajax_referer('postify_nonce', 'nonce', false)) {
			PostifyFunctions::postify_ajax_denied();
		}
		PostifyFunctions::postify_verify_admin_capability();
		$postify_gl_id           = isset($_POST['id']) ? absint($_POST['id']) : '';
		$keyword             = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$postify_lang   = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		$last_filter         = isset($_POST['last_filter']) ? sanitize_text_field(wp_unslash($_POST['last_filter'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list  = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		$settings            = array(); //phpcs:ignore
		// The standalone preview document has no `form#post` for preview.js to
		// serialize, so `data` arrives empty and this handler used to rebuild the
		// filter bar from an empty options array — no keyword box and no filter
		// bars, which is what made Advanced Filtering look broken. Every other
		// admin preview endpoint already resolves its settings through
		// Preview::ajax_settings(), which falls back to the parked draft and then
		// to saved meta; this one was missed because it lives here rather than in
		// Preview.php.
		$posted_data             = isset($_POST['data']) ? wp_unslash($_POST['data']) : ''; //phpcs:ignore
		$settings = Preview::ajax_settings($postify_gl_id, $posted_data);
		$options                 = isset($settings['ta_postify_view_options']) ? $settings['ta_postify_view_options'] : array();
		$query_args                   = PostifyQueryInside::get_filtered_content($options, $postify_gl_id);
		$query_args['fields']         = 'ids';
		$event_limit                   = isset($options['postify_event_limit']) && !empty($options['postify_event_limit']) ? $options['postify_event_limit'] : 10000;
		$query_args['posts_per_page'] = $event_limit;
		$query_event_ids               = PostifyFunctions::postify_get_ids($query_args);

		$query_args = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $options, $postify_gl_id);
		self::postify_live_filter_options($options, $query_args, $postify_gl_id, $selected_term_list, $last_filter);
		wp_die();
	}

	/**
	 * Live search bar
	 *
	 * @param int    $options options.
	 * @param string $sid shortcode id.
	 * @return void
	 */
	public static function postify_live_search_bar($options, $sid = null)
	{
		$filter_by        = isset($options['postify_advanced_filter']) ? $options['postify_advanced_filter'] : array();
		$show_button_text = isset($options['show_button_text']) ? $options['show_button_text'] : 'Show Filter';
		$hide_button_text = isset($options['hide_button_text']) ? $options['hide_button_text'] : 'Hide Filter';

		$g_option = get_option('ta_postify_options');
		$g_show_hide_filter_button = isset($g_option['g_show_hide_filter_button']) ? $g_option['g_show_hide_filter_button'] : '';
		$show_hide_filter_button_text = isset($g_show_hide_filter_button['text']) ? $g_show_hide_filter_button['text'] : '#ffffff';
		$show_hide_filter_button_hover_text = isset($g_show_hide_filter_button['hover_text']) ? $g_show_hide_filter_button['hover_text'] : '#ffffff';
		$show_hide_filter_button_color = isset($g_show_hide_filter_button['color']) ? $g_show_hide_filter_button['color'] : '#222222';
		$show_hide_filter_button_hover_color = isset($g_show_hide_filter_button['hover_color']) ? $g_show_hide_filter_button['hover_color'] : '#222222';

		$final_keyword    = '';
		$filter_url_value = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : '';
		if (!empty($filter_url_value)) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
			$shortcode_id = isset($_GET['pfp']) ? sanitize_text_field(wp_unslash($_GET['pfp'])) : '';
			if ($shortcode_id == $sid) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
				$final_keyword = isset($_GET['postify_keyword']) ? sanitize_text_field(wp_unslash($_GET['postify_keyword'])) : '';
			}
		}
		$show_hide_filter_button        = isset($options['show_hide_filter_button']) ? $options['show_hide_filter_button'] : '';
		$background_color        = !empty($options['show_hide_filter_button_background']['color']) ? $options['show_hide_filter_button_background']['color'] : $show_hide_filter_button_color;
		$hover_background_color        = !empty($options['show_hide_filter_button_background']['hover_color']) ? $options['show_hide_filter_button_background']['hover_color'] : $show_hide_filter_button_hover_color;
		$text_color        = !empty($options['show_hide_filter_button_background']['text']) ? $options['show_hide_filter_button_background']['text'] : $show_hide_filter_button_text;
		$hover_text_color        = !empty($options['show_hide_filter_button_background']['hover_text']) ? $options['show_hide_filter_button_background']['hover_text'] : $show_hide_filter_button_hover_text;
		if (in_array('keyword', $filter_by, true)) {
			$postify_filter_by_keyword = isset($options['postify_filter_by_keyword']) ? $options['postify_filter_by_keyword'] : '';
			$add_filter_post       = isset($postify_filter_by_keyword['add_search_filter_post']) ? $postify_filter_by_keyword['add_search_filter_post'] : '';
			if ($add_filter_post) {
				$ajax_filter_options   = isset($postify_filter_by_keyword['ajax_filter_options']) ? $postify_filter_by_keyword['ajax_filter_options'] : '';
				$placeholder                 = isset($ajax_filter_options['ajax_filter_placeholder']) && !empty($ajax_filter_options['ajax_filter_placeholder']) ? $ajax_filter_options['ajax_filter_placeholder'] : 'Search...';
				$label = isset($ajax_filter_options['ajax_search_filter_label']) && !empty($ajax_filter_options['ajax_search_filter_label']) ? $ajax_filter_options['ajax_search_filter_label'] : '';
				$postify_live_filter_align = isset($ajax_filter_options['postify_live_filter_align']) ? $ajax_filter_options['postify_live_filter_align'] : 'center';
				echo '<div style="text-align:' . esc_attr($postify_live_filter_align) . ';">';
				if ($label) {
					echo '<label for="search_event">' . esc_html($label) . '</label>';
				}

				echo '<div class="postify-ajax-search postify__bar">
				<div class="search_input_area"><i class="icofont-search-1"></i><input id="search_event" type="text" value="' . esc_attr($final_keyword) . '" class="postify-search-field" placeholder="' . esc_attr($placeholder) . '"></div>';

				$keyword = isset($filter_by[0]) ? $filter_by[0] : '';
				$filter_option = isset($filter_by[1]) ? $filter_by[1] : '';
				if ($keyword && $filter_option && $show_hide_filter_button && $add_filter_post) {
					echo '<button data-show_button="' . esc_attr($show_button_text) . '" data-hide_button="' . esc_attr($hide_button_text) . '" style="--background_color: ' . esc_attr($background_color) . ';--hover_background_color: ' . esc_attr($hover_background_color) . ';--text_color: ' . esc_attr($text_color) . ';--hover_text_color: ' . esc_attr($hover_text_color) . '" class="show_hide_filter">' . esc_html($show_button_text) . '</button>';
				}
				echo '</div></div>';
			}
		}
	}
}
