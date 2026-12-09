<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

use ThemeAtelier\Postify\Frontend\Helpers\PostifyLiveFilter;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 *  Shuffle filter bar file
 *
 * This template can be overridden by copying it to yourtheme/postify/templates/filter-bar.php
 *
 * @package    Postify
 * @subpackage Postify/public/template
 */

if (is_array($advanced_filter)) {
	ob_start();
	PostifyLiveFilter::postify_live_filter_options($options, $query_args, $postify_gl_id);
	$filter_bar = ob_get_clean();

	ob_start();
	PostifyLiveFilter::postify_live_search_bar($options, $postify_gl_id);
	$ex_filter_bar = ob_get_clean();

	$postify_advanced_filter = isset($options['postify_advanced_filter']) ? $options['postify_advanced_filter'] : '';
	$show_hide_filter_button = isset($options['show_hide_filter_button']) ? $options['show_hide_filter_button'] : '';

	$advance_filter_wrapper_margin = isset($options['advance_filter_wrapper_margin']) ? $options['advance_filter_wrapper_margin'] : '';
	$margin_bottom = isset($advance_filter_wrapper_margin['bottom']) ? $advance_filter_wrapper_margin['bottom'] : '';
	$margin_unit = isset($advance_filter_wrapper_margin['unit']) ? $advance_filter_wrapper_margin['unit'] : '';
	$wrapper_margin = $margin_bottom . $margin_unit;

	// Membership, not position. `postify_advanced_filter` is a checkbox list,
	// so reading [0] and [1] only lined up when the two ticked happened to be
	// these two in this order: ticking "Advanced Filtering" alone put
	// 'filter_option' in slot 0 and read it as the keyword filter, and any pair
	// involving "Specific Date" reported both of these as on when neither was.
	$filter_by     = is_array($postify_advanced_filter) ? $postify_advanced_filter : array();
	$keyword       = in_array('keyword', $filter_by, true) ? 'keyword' : '';
	$filter_option = in_array('filter_option', $filter_by, true) ? 'filter_option' : '';

	$postify_filter_by_keyword = isset($options['postify_filter_by_keyword']) ? $options['postify_filter_by_keyword'] : '';
	$add_filter_post       = isset($postify_filter_by_keyword['add_search_filter_post']) ? $postify_filter_by_keyword['add_search_filter_post'] : '';
	$ajax_filter_options   = isset($postify_filter_by_keyword['ajax_filter_options']) ? $postify_filter_by_keyword['ajax_filter_options'] : '';
	$search_bar_width   = !empty($ajax_filter_options['search_bar_width']['width']) ? $ajax_filter_options['search_bar_width']['width'] : '';
	$search_br_unit   = isset($ajax_filter_options['search_bar_width']['unit']) ? $ajax_filter_options['search_bar_width']['unit'] : '';
	if ($search_bar_width  == '') {
		$search_bar_width = '100%';
	} else {
		$search_bar_width = $search_bar_width . $search_br_unit;
	}
	$live_filter_align   = !empty($ajax_filter_options['postify_live_filter_align']) && in_array($ajax_filter_options['postify_live_filter_align'], array('left', 'center', 'right'), true) ? $ajax_filter_options['postify_live_filter_align'] : 'center';
	$show_hide_button = '';
	if ($keyword && $filter_option && $show_hide_filter_button && $add_filter_post) {
		$show_hide_button = 'activate_show_hide_button';
	}

	$advance_filter_reset_button = isset($options['advance_filter_reset_button']) ? $options['advance_filter_reset_button'] : true;
	// "inline": the search box and every filter on one wrapping toolbar.
	// "stacked": each filter on a row of its own, as layouts made before 2.2 show them.
	$filter_bar_layout = isset($options['filter_bar_layout']) && 'inline' === $options['filter_bar_layout'] ? 'inline' : 'stacked';
	if (! empty($ex_filter_bar) || ! empty($filter_bar)) {
		echo '<div class="postify_filter_wrapper postify_filter_' . esc_attr($filter_bar_layout) . ' ' . esc_attr($show_hide_button) . '" style="--wrapper_margin: ' . esc_attr($wrapper_margin) . ';--search_bar_width: ' . esc_attr($search_bar_width) . ';">';

		if (! empty($ex_filter_bar)) { ?>
			<div class="postify_ex_filter_bar <?php echo esc_attr('align_' . $live_filter_align); ?>">
				<?php $allowed_tags = array(
					'div'   => array('class' => array(), 'role' => array()),
					'label' => array('for' => array(), 'class' => array()),
					'i'     => array('class' => array(), 'aria-hidden' => array()),
					'input' => array(
						'id'          => array(),
						'type'        => array(),
						'value'       => array(),
						'class'       => array(),
						'placeholder' => array(),
						'aria-label'  => array(),
					),
					'button' => array('class' => array(),'style' => array(),'data-show_button' => array(),'data-hide_button' => array(),'type' => array(),'aria-expanded' => array()),
				);
				echo wp_kses($ex_filter_bar, $allowed_tags); ?>
			</div>
		<?php }
		if (! empty($filter_bar)) {
			$postify_filter_options = isset($options['postify_filter_options']) ? $options['postify_filter_options'] : '';
			$margin_between_filter = isset($postify_filter_options['margin_between_filter']['all']) ? $postify_filter_options['margin_between_filter']['all'] : 20;
			$margin_between_filter_half = $margin_between_filter / 2;
		?>
			<div class="postify__filter_bar ta-row" style="--margin_between_event: <?php echo esc_attr($margin_between_filter); ?>px;--margin_between_event_half: <?php echo esc_attr($margin_between_filter_half); ?>px;">
				<?php
				$allowed_tags = PostifyFunctions::postify_filter_bar_allowed_tags();

				echo wp_kses($filter_bar, $allowed_tags);
				?>
			</div>
		<?php }
		if ($advance_filter_reset_button) {
			echo '<div class="search_filter"><button type="button" class="reset_search_filter"><i class="icofont-ui-reply" aria-hidden="true"></i> ' . esc_html__('Reset', 'postify') . '</button></div>';
		}
		echo '</div>';
	}
} ?>