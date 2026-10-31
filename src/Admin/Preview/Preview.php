<?php

/**
 * The admin backend preview.
 *
 * @link        https://themeatelier.com/
 * @since      2.4.0
 *
 * @package    postify
 * @subpackage postify/Admin
 */

namespace ThemeAtelier\Postify\Admin\Preview;

use ThemeAtelier\Postify\Frontend\Frontend;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyQueryInside;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyLoopHtml;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The admin preview.
 */
class Preview
{

	/**
	 * Script and style suffix
	 *
	 * @since 2.4.0
	 * @access protected
	 * @var string
	 */
	protected $main;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    2.4.0
	 */
	public function __construct()
	{
		$this->postify_preview_action();
		$this->main      = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG || defined('WP_DEBUG') && WP_DEBUG ? '' : '.min';
	}

	/**
	 * Public Action
	 *
	 * @return void
	 */
	private function postify_preview_action()
	{
		add_action('wp_ajax_admin_postify_post_grid_ajax', array($this, 'admin_postify_post_grid_ajax'));

		add_action('wp_ajax_admin_postify_post_popup', array($this, 'admin_postify_post_popup'));

		add_action('wp_ajax_admin_postify_post_popup_next_prev', array($this, 'admin_postify_post_popup_next_prev'));

		add_action('wp_ajax_admin_postify_post_pagination_bar', array($this, 'admin_postify_post_pagination_bar'));

		add_action('wp_ajax_admin_postify_post_pagination_bar_mobile', array($this, 'admin_postify_post_pagination_bar_mobile'));

		add_action('wp_ajax_admin_postify_post_order', array($this, 'admin_postify_post_order'));

		add_shortcode('postify', array($this, 'postify_shortcode_render'));

		// Admin Preview.
		add_action('wp_ajax_postify_admin_preview', array($this, 'postify_admin_preview'));

		// The standalone preview screen, framed by the editor and opened by
		// "open in a new tab".
		//
		// Served from admin-post.php rather than from an admin.php page. An
		// `admin.php?page=` URL has to name a *registered* menu page: wp-admin
		// loads wp-admin/menu.php (admin.php line 163) and calls
		// user_can_access_admin_page(), which dies with "Sorry, you are not
		// allowed to access this page" for any slug that is not in
		// $_registered_pages — and it does that at line 384, before
		// `do_action( 'admin_init' )` on line 180 ever runs. No hook on
		// admin_init, at any priority, can get in front of it.
		//
		// admin-post.php has no menu, no page validation and no screen: it
		// bootstraps WordPress, fires admin_init, and dispatches
		// admin_post_{action} for a logged-in user. That is exactly this.
		add_action('admin_post_' . self::ACTION, array($this, 'render_standalone_preview'));
	}

	/**
	 * Event Ajax Pagination.
	 */
	public static function admin_postify_post_grid_ajax()
	{
		if (! check_ajax_referer('postify_nonce', 'nonce', false)) {
			PostifyFunctions::postify_ajax_denied();
		}
		PostifyFunctions::postify_verify_admin_capability();
		$views_id            = isset($_POST['id']) ? absint($_POST['id']) : '';
		$keyword             = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$taxonomy            = isset($_POST['taxonomy']) ? sanitize_text_field(wp_unslash($_POST['taxonomy'])) : '';
		$term_id             = isset($_POST['term_id']) ? sanitize_text_field(wp_unslash($_POST['term_id'])) : '';
		$postify_lang            = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		$paged               = isset($_POST['page']) ? sanitize_text_field(wp_unslash($_POST['page'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list  = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		$settings = array();
		// `data` is absent whenever this endpoint is reached outside the admin
		// preview. Reading it unguarded raises "Undefined array key" on PHP 8 and
		// passing null to parse_str() is deprecated on 8.1.
		$posted_data = isset($_POST['data']) ? wp_unslash($_POST['data']) : ''; // phpcs:ignore
		$settings = self::ajax_settings($views_id, $posted_data);
		$layout         = isset($settings['ta_postify_layouts']) ? $settings['ta_postify_layouts'] : array();
		$layout_preset  = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		$view_options         = isset($settings['ta_postify_view_options']) ? $settings['ta_postify_view_options'] : array();
		// Event display settings.
		$pagination_type        = isset($view_options['event_pagination_type']) ? $view_options['event_pagination_type'] : '';
		$pagination_type_mobile = isset($view_options['event_pagination_type_mobile']) ? $view_options['event_pagination_type_mobile'] : '';

		if ('ajax_number' === $pagination_type) {
			if (empty($paged)) {
				$paged = isset($_POST['page']) ? sanitize_text_field(wp_unslash($_POST['page'])) : '';
			}
		}
		$event_content_sorter              = isset($view_options['event_content_sorter']) ? $view_options['event_content_sorter'] : '';
		$query_args                       = PostifyQueryInside::get_filtered_content($view_options, $views_id, $layout_preset);
		$event_limit                       = isset($view_options['postify_event_limit']) && !empty($view_options['postify_event_limit']) ? $view_options['postify_event_limit'] : 10000;
		$new_query_args                   = $query_args;
		$new_query_args['fields']         = 'ids';
		$new_query_args['posts_per_page'] = $event_limit;
		$query_event_ids                   = get_posts($new_query_args);
		$query_args                       = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $view_options, $views_id);
		$new_query_args                   = $query_args;
		$new_query_args['fields']         = 'ids';
		$new_query_args['posts_per_page'] = $event_limit;
		$total_posts                      = PostifyFunctions::postify_count_events($new_query_args);
		$event_offset   = 0;

		$event_limit                       = $total_posts;
		if ($event_limit > 0) {
			$event_per_page = isset($view_options['post_per_page']) ? $view_options['post_per_page'] : '';
			$event_per_page = ($event_per_page > $event_limit) ? $event_limit : $event_per_page;
			if ($event_limit < 1) {
				$total_page = 0;
			} else {
				$total_page = PostifyFunctions::postify_max_pages($event_limit, $event_per_page);
			}
			$postify_last_page_post   = PostifyFunctions::postify_last_page_post($event_limit, $event_per_page, $total_page);
			if ($total_page == $paged) {
				$query_args['posts_per_page'] = $postify_last_page_post;
			}
			if ($paged > $total_page) {
				return false;
			}
		}
		$query_args['paged'] = $paged;
		// Featured (sticky) posts are already narrowed by get_filtered_content().
		$postify_query           = new \WP_Query($query_args);

		PostifyLoopHtml::postify_get_posts($view_options, $layout, $event_content_sorter, $postify_query->posts, $views_id);
		die();
	}

	/**
	 * Admin Event Popup.
	 */
	public static function admin_postify_post_popup()
	{
		if (! check_ajax_referer('postify_nonce', 'nonce', false)) {
			PostifyFunctions::postify_ajax_denied();
		}
		PostifyFunctions::postify_verify_admin_capability();
		$event_id              = isset($_POST['event_id']) ? absint($_POST['event_id']) : '';
		$views_id             = isset($_POST['scode_id']) ? absint($_POST['scode_id']) : '';
		$settings = array();
		// `data` is absent whenever this endpoint is reached outside the admin
		// preview. Reading it unguarded raises "Undefined array key" on PHP 8 and
		// passing null to parse_str() is deprecated on 8.1.
		$posted_data = isset($_POST['data']) ? wp_unslash($_POST['data']) : ''; // phpcs:ignore
		$settings = self::ajax_settings($views_id, $posted_data);
		$view_options         = isset($settings['ta_postify_view_options']) ? $settings['ta_postify_view_options'] : array();
		$popup_content_sorter = isset($view_options['popup_event_content_sorter']) ? $view_options['popup_event_content_sorter'] : '';
		$popup_type           = isset($view_options['postify_popup_type']) ? $view_options['postify_popup_type'] : 'single_popup';
		$postify_post             = get_post($event_id);

		$g_option = get_option('ta_postify_options');
		$g_popup_content_color = isset($g_option['g_popup_content_color']) ? $g_option['g_popup_content_color'] : '';
		$event_title = isset($g_popup_content_color['event_title']) ? $g_popup_content_color['event_title'] : '#111111';
		$event_meta = isset($g_popup_content_color['event_meta']) ? $g_popup_content_color['event_meta'] : '#111111';
		$event_meta_hover = isset($g_popup_content_color['event_meta_hover']) ? $g_popup_content_color['event_meta_hover'] : '#0015b5';
		$event_content = isset($g_popup_content_color['event_content']) ? $g_popup_content_color['event_content'] : '#444444';
		$g_popup_bg_color = isset($g_option['g_popup_bg_color']) ? $g_option['g_popup_bg_color'] : '';
		$g_popup_overlay_color = isset($g_option['g_popup_overlay_color']) ? $g_option['g_popup_overlay_color'] : 'rgba(11,11,11,0.8)';

		$popup_content_color = isset($view_options['popup_content_color']) ? $view_options['popup_content_color'] : '';
		$popup_event_title = !empty($popup_content_color['event_title']) ? $popup_content_color['event_title'] : $event_title;
		$popup_event_meta = !empty($popup_content_color['event_meta']) ? $popup_content_color['event_meta'] : $event_meta;
		$popup_event_meta_hover = !empty($popup_content_color['event_meta_hover']) ? $popup_content_color['event_meta_hover'] : $event_meta_hover;
		$popup_event_content = !empty($popup_content_color['event_content']) ? $popup_content_color['event_content'] : $event_content;
		$popup_bg_color = !empty($view_options['popup_bg_color']) ? $view_options['popup_bg_color'] : $g_popup_bg_color;

		$popup_overlay_color = !isset($view_options['popup_overlay_color']) ? $view_options['popup_overlay_color'] : $g_popup_overlay_color;
		$popup_close_button = isset($view_options['popup_close_button']) ? $view_options['popup_close_button'] : '';

		$popup_close_button_color = isset($g_option['g_popup_close_button_color']) ? $g_option['g_popup_close_button_color'] : array();
		$close_button_color = isset($popup_close_button_color['color']) ? $popup_close_button_color['color'] : '#111';
		$close_button_hover_color = isset($popup_close_button_color['hover_color']) ? $popup_close_button_color['hover_color'] : '#111';
		$popup_close_button_color = isset($view_options['popup_close_button_color']) ? $view_options['popup_close_button_color'] : array();
		$close_button_color = !empty($popup_close_button_color['color']) ? $popup_close_button_color['color'] : $close_button_color;
		$close_button_hover_color = !empty($popup_close_button_color['hover_color']) ? $popup_close_button_color['hover_color'] : $close_button_hover_color;

		$g_popup_nav_color = isset($g_option['g_popup_nav_color']) ? $g_option['g_popup_nav_color'] : '';
		$next_prev_color = isset($g_popup_nav_color['color']) ? $g_popup_nav_color['color'] : '#ffffff';
		$next_prev_hover_color = isset($g_popup_nav_color['hover_color']) ? $g_popup_nav_color['hover_color'] : '#ffffff';
		$next_prev_bg = isset($g_popup_nav_color['bg']) ? $g_popup_nav_color['bg'] : 'rgba(0,0,0,0.6)';
		$next_prev_hover_bg = isset($g_popup_nav_color['hover_bg']) ? $g_popup_nav_color['hover_bg'] : 'rgba(0,0,0,0.6)';

		$popup_nav_color = isset($view_options['popup_nav_color']) ? $view_options['popup_nav_color'] : '';
		$next_prev_color = !empty($popup_nav_color['color']) ? $popup_nav_color['color'] : $next_prev_color;
		$next_prev_hover_color = !empty($popup_nav_color['hover_color']) ? $popup_nav_color['hover_color'] : $next_prev_hover_color;
		$next_prev_bg = !empty($popup_nav_color['bg']) ? $popup_nav_color['bg'] : $next_prev_bg;
		$next_prev_hover_bg = !empty($popup_nav_color['hover_bg']) ? $popup_nav_color['hover_bg'] : $next_prev_hover_bg;
		$postify_popup_width = isset($view_options['postify_popup_width']) ? $view_options['postify_popup_width'] : '';
		$postify_popup_width_all = isset($postify_popup_width['all']) ? $postify_popup_width['all'] : '1024';
		$postify_popup_width_unit = isset($postify_popup_width['unit']) ? $postify_popup_width['unit'] : 'px';
		$postify_popup_width = $postify_popup_width_all . $postify_popup_width_unit;
		$postify_popup_height = isset($view_options['postify_popup_height']) ? $view_options['postify_popup_height'] : '';
		$postify_popup_height_all = isset($postify_popup_height['all']) ? $postify_popup_height['all'] : '1024';
		$postify_popup_height_unit = isset($postify_popup_height['unit']) ? $postify_popup_height['unit'] : 'px';
		$postify_popup_height = $postify_popup_height_all . $postify_popup_height_unit;
		echo '<div class="postify__modal postify__modal-' . esc_attr($views_id) . ' white-popup"
		style="--popup_event_title: ' . esc_attr($popup_event_title) . ';--popup_event_meta: ' . esc_attr($popup_event_meta) . ';--popup_event_meta_hover: ' . esc_attr($popup_event_meta_hover) . ';--popup_event_content: ' . esc_attr($popup_event_content) . ';--popup_bg_color: ' . esc_attr($popup_bg_color) . ';--popup_overlay_color: ' . esc_attr($popup_overlay_color) . ';--popup_close_button: ' . esc_attr($popup_close_button) . ';--close_button_color: ' . esc_attr($close_button_color) . ';--close_button_hover_color: ' . esc_attr($close_button_hover_color) . ';--next_prev_color: ' . esc_attr($next_prev_color) . ';--next_prev_hover_color: ' . esc_attr($next_prev_hover_color) . ';--next_prev_bg: ' . esc_attr($next_prev_bg) . ';--next_prev_hover_bg: ' . esc_attr($next_prev_hover_bg) . ';--postify_popup_width: ' . esc_attr($postify_popup_width) . ';--postify_popup_height: ' . esc_attr($postify_popup_height) . ';"
		">';
		echo '<div class="popup_ajax_content">';
		PostifyLoopHtml::postify_single_event($postify_post, $popup_content_sorter, $view_options);
		echo '</div>';
		if ('multi_popup' === $popup_type) {
?>
			<div class="postify-popup-button-prev"><i class="icofont-rounded-left"></i></div>
			<div class="postify-popup-button-next"><i class="icofont-simple-right"></i></div>
		<?php
		}
		?>
		</div>
	<?php
		die();
	}
	/**
	 * Admin Event Next Prev Popup.
	 */
	public static function admin_postify_post_popup_next_prev()
	{
		if (! check_ajax_referer('postify_nonce', 'nonce', false)) {
			PostifyFunctions::postify_ajax_denied();
		}
		PostifyFunctions::postify_verify_admin_capability();
		$event_id              = isset($_POST['event_id']) ? absint($_POST['event_id']) : '';
		$views_id             = isset($_POST['scode_id']) ? absint($_POST['scode_id']) : '';
		$settings = array();
		// `data` is absent whenever this endpoint is reached outside the admin
		// preview. Reading it unguarded raises "Undefined array key" on PHP 8 and
		// passing null to parse_str() is deprecated on 8.1.
		$posted_data = isset($_POST['data']) ? wp_unslash($_POST['data']) : ''; // phpcs:ignore
		$settings = self::ajax_settings($views_id, $posted_data);
		$view_options         = isset($settings['ta_postify_view_options']) ? $settings['ta_postify_view_options'] : array();
		$popup_content_sorter = isset($view_options['popup_event_content_sorter']) ? $view_options['popup_event_content_sorter'] : '';
		$postify_post             = get_post($event_id);
		PostifyLoopHtml::postify_single_event($postify_post, $popup_content_sorter, $view_options);
		die();
	}

	/**
	 * Admin Event Ajax Pagination.
	 */
	public static function admin_postify_post_pagination_bar()
	{
		if (! check_ajax_referer('postify_nonce', 'nonce', false)) {
			PostifyFunctions::postify_ajax_denied();
		}
		PostifyFunctions::postify_verify_admin_capability();
		$views_id            = isset($_POST['id']) ? absint($_POST['id']) : '';
		$keyword             = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$taxonomy            = isset($_POST['taxonomy']) ? sanitize_text_field(wp_unslash($_POST['taxonomy'])) : '';
		$term_id             = isset($_POST['term_id']) ? sanitize_text_field(wp_unslash($_POST['term_id'])) : '';
		$postify_lang            = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		$paged               = isset($_POST['page']) ? sanitize_text_field(wp_unslash($_POST['page'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list  = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		$settings 			 = array();
		// `data` is absent whenever this endpoint is reached outside the admin
		// preview. Reading it unguarded raises "Undefined array key" on PHP 8 and
		// passing null to parse_str() is deprecated on 8.1.
		$posted_data = isset($_POST['data']) ? wp_unslash($_POST['data']) : ''; // phpcs:ignore
		$settings = self::ajax_settings($views_id, $posted_data);
		$view_options         = isset($settings['ta_postify_view_options']) ? $settings['ta_postify_view_options'] : array();
		$layout         = isset($settings['ta_postify_layouts']) ? $settings['ta_postify_layouts'] : array();
		$layout_preset       = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		$pagination_type     = isset($view_options['event_pagination_type']) ? $view_options['event_pagination_type'] : '';
		$pagination_type     = isset($view_options['event_pagination_type_mobile']) ? $view_options['event_pagination_type_mobile'] : '';
		$query_args          = PostifyQueryInside::get_filtered_content($view_options, $views_id, $layout_preset);

		$new_query_args                   = $query_args;
		$new_query_args['fields']         = 'ids';
		$event_limit                       = isset($view_options['postify_event_limit']) && !empty($view_options['postify_event_limit']) ? $view_options['postify_event_limit'] : 10000;
		$new_query_args['posts_per_page'] = $event_limit;
		$query_event_ids                   = get_posts($new_query_args);
		$query_args         = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $view_options, $views_id);
		$query_args['lang'] = '';
		$query_args['posts_per_page'] = -1;
		$events_found          = PostifyFunctions::postify_count_events($query_args);
		PostifyLoopHtml::postify_pagination_bar($events_found, $view_options, $layout, $views_id, $paged);
		die();
	}

	/**
	 * Admin Event Ajax Pagination Mobile.
	 */
	public static function admin_postify_post_pagination_bar_mobile()
	{
		if (! check_ajax_referer('postify_nonce', 'nonce', false)) {
			PostifyFunctions::postify_ajax_denied();
		}
		PostifyFunctions::postify_verify_admin_capability();
		$views_id            = isset($_POST['id']) ? absint($_POST['id']) : '';
		$keyword             = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$taxonomy            = isset($_POST['taxonomy']) ? sanitize_text_field(wp_unslash($_POST['taxonomy'])) : '';
		$term_id             = isset($_POST['term_id']) ? sanitize_text_field(wp_unslash($_POST['term_id'])) : '';
		$postify_lang            = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		$paged               = isset($_POST['page']) ? sanitize_text_field(wp_unslash($_POST['page'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list  = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		$settings = array();
		// `data` is absent whenever this endpoint is reached outside the admin
		// preview. Reading it unguarded raises "Undefined array key" on PHP 8 and
		// passing null to parse_str() is deprecated on 8.1.
		$posted_data = isset($_POST['data']) ? wp_unslash($_POST['data']) : ''; // phpcs:ignore
		$settings = self::ajax_settings($views_id, $posted_data);
		$view_options         = isset($settings['ta_postify_view_options']) ? $settings['ta_postify_view_options'] : array();
		$layout         	= isset($settings['ta_postify_layouts']) ? $settings['ta_postify_layouts'] : array();
		$layout_preset       = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		$pagination_type     = isset($view_options['event_pagination_type']) ? $view_options['event_pagination_type'] : '';
		$pagination_type     = isset($view_options['event_pagination_type_mobile']) ? $view_options['event_pagination_type_mobile'] : '';
		$query_args          = PostifyQueryInside::get_filtered_content($view_options, $views_id, $layout_preset, 'on_mobile');
		// The listing's own IDs, exactly as the desktop bar computes them. An
		// array('') here became `ID IN (0)` and counted nothing.
		$new_query_args                   = $query_args;
		$new_query_args['fields']         = 'ids';
		$new_query_args['posts_per_page'] = isset($view_options['postify_event_limit']) && !empty($view_options['postify_event_limit']) ? $view_options['postify_event_limit'] : 10000;
		$query_event_ids                   = PostifyFunctions::postify_get_ids($new_query_args);
		$query_args = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $view_options, $views_id);
		$query_args['posts_per_page'] = -1;
		$events_found  = PostifyFunctions::postify_count_events($query_args);
		PostifyLoopHtml::postify_pagination_bar($events_found, $view_options, $layout, $views_id, $paged, 'on_mobile');
		die();
	}

	/**
	 * Admin Event Ajax filter.
	 */
	public static function admin_postify_post_order()
	{
		if (! check_ajax_referer('postify_nonce', 'nonce', false)) {
			PostifyFunctions::postify_ajax_denied();
		}
		PostifyFunctions::postify_verify_admin_capability();
		$views_id               = isset($_POST['id']) ? absint($_POST['id']) : '';
		$keyword                = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$taxonomy               = isset($_POST['taxonomy']) ? sanitize_text_field(wp_unslash($_POST['taxonomy'])) : '';
		$term_id                = isset($_POST['term_id']) ? sanitize_text_field(wp_unslash($_POST['term_id'])) : '';
		$postify_lang               = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list     = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		$settings = array();
		// `data` is absent whenever this endpoint is reached outside the admin
		// preview. Reading it unguarded raises "Undefined array key" on PHP 8 and
		// passing null to parse_str() is deprecated on 8.1.
		$posted_data = isset($_POST['data']) ? wp_unslash($_POST['data']) : ''; // phpcs:ignore
		$settings = self::ajax_settings($views_id, $posted_data);
		$view_options         	= isset($settings['ta_postify_view_options']) ? $settings['ta_postify_view_options'] : array();
		$layout         		= isset($settings['ta_postify_layouts']) ? $settings['ta_postify_layouts'] : array();
		$layout_preset          = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		$pagination_type        = isset($view_options['event_pagination_type']) ? $view_options['event_pagination_type'] : '';
		$pagination_type_mobile = isset($view_options['event_pagination_type_mobile']) ? $view_options['event_pagination_type_mobile'] : '';
		$event_content_sorter    = isset($view_options['event_content_sorter']) ? $view_options['event_content_sorter'] : '';
		$query_args             = PostifyQueryInside::get_filtered_content($view_options, $views_id, $layout_preset);
		$new_query_args                   = $query_args;
		$new_query_args['fields']         = 'ids';
		$event_limit                       = isset($view_options['postify_event_limit']) && !empty($view_options['postify_event_limit']) ? $view_options['postify_event_limit'] : 10000;
		$new_query_args['posts_per_page'] = $event_limit;
		$query_event_ids                   = get_posts($new_query_args);
		$query_args                       = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $view_options, $views_id);
		$postify_query                        = new \WP_Query($query_args);
		PostifyLoopHtml::postify_get_posts($view_options, $layout, $event_content_sorter, $postify_query->posts, $views_id);
		die();
	}

	/**
	 * Postify Admin Preview.
	 *
	 * @since 2.4.0
	 */
	public function postify_admin_preview()
	{
		$nonce = isset($_POST['ajax_nonce']) ? sanitize_text_field(wp_unslash($_POST['ajax_nonce'])) : ''; // phpcs:ignore
		if (! wp_verify_nonce($nonce, 'postify_metabox_nonce')) {
			return;
		}
		// A valid nonce alone is not enough: this renders a preview out of
		// view settings taken straight from the request body.
		if (! current_user_can(PostifyFunctions::postify_dashboard_capability())) {
			return;
		}
		$setting = array();
		// XSS ok.
		// No worries, This "POST" requests is sanitizing in the below array map.
		$data = ! empty($_POST['data']) ? wp_unslash($_POST['data'])  : ''; // phpcs:ignore
		parse_str($data, $setting);
		$event_id            = isset($setting['post_ID']) ? $setting['post_ID'] : '';
		// Preset Layouts.
		$options  			= isset($setting['ta_postify_view_options']) ? $setting['ta_postify_view_options'] : array();
		$layouts            = isset($setting['ta_postify_layouts']) ? $setting['ta_postify_layouts'] : array();

		echo self::render_preview_html($options, $layouts, $event_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		die();
	}


	/**
	 * The view settings an admin AJAX request should render with.
	 *
	 * These endpoints were written for the previous admin, where the preview
	 * sat inside the classic edit screen and `preview.js` could serialize
	 * `form#post` and post it as `data`. The preview is now a document of its
	 * own, so there is no form to serialize and `data` arrives empty — which
	 * left filtering, pagination and the popup re-rendering with no
	 * configuration at all. That is what made them appear broken while the
	 * front end was fine.
	 *
	 * So when `data` carries nothing, fall back to the draft the editor parked
	 * for this user — the very values the preview was rendered from — and then
	 * to what is saved. A filter click now returns the same view the preview
	 * already shows, which is the whole point of previewing.
	 *
	 * @param int    $views_id    The layout being previewed.
	 * @param string $posted_data The serialized form, when there is one.
	 * @return array
	 */
	/**
	 * Carry the active theme's stylesheets into the preview.
	 *
	 * The preview loads the plugin's own CSS and the layout's Google fonts, but
	 * nothing from the theme — so every string the plugin does not style itself
	 * fell back to the browser default, which is a serif. On the site those same
	 * strings inherit the theme's font stack, so the event meta and excerpts
	 * rendered in Times here and in the theme's sans-serif there: the same
	 * layout in two typefaces.
	 *
	 * The theme only registers its stylesheet during `wp_enqueue_scripts`, which
	 * a standalone preview never fires, so the hook is run here and the result
	 * filtered down to the theme's own handles. Everything else that hook
	 * enqueued — WooCommerce, page builders, whatever else is installed — is put
	 * back exactly as it was: this is a preview of a layout, not of the site.
	 *
	 * @return void
	 */
	protected static function enqueue_theme_styles()
	{
		$styles  = wp_styles();
		$scripts = wp_scripts();

		// What the preview itself asked for, before anything else joins in.
		$own_styles  = $styles->queue;
		$own_scripts = $scripts->queue;

		// Front-end territory: third-party callbacks may assume a main query or
		// a template context that does not exist here. A failure in one of them
		// must not take the preview down, so nothing past this point is trusted.
		try {
			do_action('wp_enqueue_scripts'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invokes a core / third-party hook, or a public hook kept unchanged for backward compatibility.
		} catch (\Throwable $e) {
			$styles->queue  = $own_styles;
			$scripts->queue = $own_scripts;
			return;
		}

		$slugs = array_unique(array(get_template(), get_stylesheet()));
		$sheet = get_stylesheet_uri();
		$keep  = $own_styles;

		foreach ($styles->queue as $handle) {
			$src = isset($styles->registered[$handle]) ? $styles->registered[$handle]->src : '';

			foreach ($slugs as $slug) {
				if ($handle === $slug || 0 === strpos($handle, $slug . '-')) {
					$keep[] = $handle;
				}
			}

			// A classic theme that ships everything in style.css registers it
			// under a handle that need not resemble the theme slug.
			if ($src && $src === $sheet) {
				$keep[] = $handle;
			}
		}

		// A kept stylesheet is only complete with whatever it was registered
		// against; dropping a dependency would stop it printing at all.
		$resolve = static function ($handles) use ($styles) {
			$out  = array();
			$seen = array();
			$walk = static function ($list) use (&$walk, $styles, &$out, &$seen) {
				foreach ($list as $handle) {
					if (isset($seen[$handle])) {
						continue;
					}
					$seen[$handle] = true;
					$out[]         = $handle;
					if (isset($styles->registered[$handle])) {
						$walk($styles->registered[$handle]->deps);
					}
				}
			};
			$walk($handles);
			return $out;
		};

		$keep = $resolve(array_unique($keep));

		foreach ($styles->queue as $handle) {
			if (! in_array($handle, $keep, true)) {
				wp_dequeue_style($handle);
			}
		}

		// Scripts are restored wholesale. Nothing about typography needs them,
		// and the preview runs its own script whose front-end twin must not be
		// loaded alongside it.
		$scripts->queue = $own_scripts;
	}

	public static function ajax_settings($views_id, $posted_data)
	{
		$settings = array();

		if ('' !== (string) $posted_data) {
			parse_str((string) $posted_data, $settings);
		}

		if (! empty($settings['ta_postify_layouts']) || ! empty($settings['ta_postify_view_options'])) {
			return $settings;
		}

		$views_id = (int) $views_id;

		$draft = get_transient(self::draft_key($views_id, get_current_user_id()));
		if (is_array($draft) && isset($draft['layouts'], $draft['options'])) {
			return array(
				'ta_postify_layouts'      => (array) $draft['layouts'],
				'ta_postify_view_options' => (array) $draft['options'],
			);
		}

		$layouts = get_post_meta($views_id, 'ta_postify_layouts', true);
		$options = get_post_meta($views_id, 'ta_postify_view_options', true);

		return array(
			'ta_postify_layouts'      => is_array($layouts) ? $layouts : array(),
			'ta_postify_view_options' => is_array($options) ? $options : array(),
		);
	}

	/**
	 * The admin-post action the standalone preview is served on.
	 */
	const ACTION = 'postify_preview';

	/**
	 * Where an editor's unsaved state is parked for the preview to pick up.
	 *
	 * Per layout and per user: two people editing the same layout must not see
	 * each other's half-finished changes.
	 *
	 * @param int $layout_id The layout being previewed.
	 * @param int $user_id   The editor.
	 * @return string
	 */
	public static function draft_key($layout_id, $user_id)
	{
		return 'postify_preview_' . (int) $layout_id . '_' . (int) $user_id;
	}

	/**
	 * The URL of the standalone preview for a layout.
	 *
	 * @param int $layout_id The layout.
	 * @return string
	 */
	public static function preview_url($layout_id)
	{
		// Built with add_query_arg() rather than wp_nonce_url(), which returns
		// an esc_html()'d URL. That is right for printing into markup and wrong
		// for handing to JavaScript: React assigns href as a DOM property, so
		// the `&amp;` entities would survive verbatim and every parameter after
		// the first would arrive named "amp;layout" and "amp;_wpnonce".
		return esc_url_raw(
			add_query_arg(
				array(
					'action'   => self::ACTION,
					'layout'   => (int) $layout_id,
					'_wpnonce' => wp_create_nonce(self::ACTION . '_' . (int) $layout_id),
				),
				admin_url('admin-post.php')
			)
		);
	}


	/**
	 * Render the layout on a page of its own, then end the request.
	 *
	 * Shows the editor's unsaved state when there is some parked for this user,
	 * and the saved layout otherwise — so the tab agrees with what the editor
	 * is showing rather than with what was last written to the database.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function render_standalone_preview()
	{
		$layout_id = isset($_GET['layout']) ? (int) $_GET['layout'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if (! current_user_can(PostifyFunctions::postify_dashboard_capability())) {
			wp_die(esc_html__('You are not allowed to preview Postify layouts.', 'postify'), 403);
		}

		// The capability check above is the access control; the nonce is what
		// stops the screen being opened from somewhere else on the reader's
		// behalf. The editor re-mints it on every refresh, so the URL it holds
		// cannot go stale while the pane is open.
		$nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
		if (! wp_verify_nonce($nonce, self::ACTION . '_' . $layout_id)) {
			wp_die(esc_html__('This preview link has expired. Reopen it from the layout editor.', 'postify'), 403);
		}

		$post = get_post($layout_id);
		if (! $post || 'postify_view' !== $post->post_type) {
			wp_die(esc_html__('That layout no longer exists.', 'postify'), 404);
		}

		$draft = get_transient(self::draft_key($layout_id, get_current_user_id()));

		if (is_array($draft) && isset($draft['layouts'], $draft['options'])) {
			$layouts = (array) $draft['layouts'];
			$options = (array) $draft['options'];
		} else {
			$layouts = get_post_meta($layout_id, 'ta_postify_layouts', true);
			$options = get_post_meta($layout_id, 'ta_postify_view_options', true);
			$layouts = is_array($layouts) ? $layouts : array();
			$options = is_array($options) ? $options : array();
		}

		// The same styles and scripts the front end renders this with, so the
		// tab shows the layout rather than an unstyled outline of it.
		wp_enqueue_style('postify-icofont');
		wp_enqueue_style('postify-swiper-bundle');
		wp_enqueue_style('postify-bxslider');
		wp_enqueue_style('postify-magnific-popup');
		wp_enqueue_style('postify-grid');
		wp_enqueue_style('postify-style');

		// The behaviour the rendered markup needs — carousel and accordion
		// setup, the filter bar, the popup. `postify-preview` is
		// registered here with its real dependencies, rather than printed
		// inside the fragment: this is a whole document, and a
		// fragment-printed tag would sit above jQuery in the body and throw
		// before any of it ran.
		$suffix = ( defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ) || ( defined('WP_DEBUG') && WP_DEBUG ) ? '' : '.min';
		wp_register_script(
			'postify-preview',
			POSTIFY_PLUGINS_URL . '/src/Admin/assets/js/preview' . $suffix . '.js',
			array('jquery'),
			POSTIFY_VERSION,
			true
		);

		wp_enqueue_script('jquery');
		wp_enqueue_script('postify-swiper-bundle');
		wp_enqueue_script('postify-bxslider');
		wp_enqueue_script('postify-magnific-popup');
		wp_enqueue_script('postify-lazy');
		wp_enqueue_script('jquery-masonry');
		wp_enqueue_script('postify-preview');

		// preview.js reads the same object scripts.js does. It is localized on
		// this handle because the front-end script — which normally carries it —
		// is deliberately not loaded here.
		wp_localize_script(
			'postify-preview',
			'ta_postify',
			array(
				'ajaxurl' => admin_url('admin-ajax.php'),
				'nonce'   => wp_create_nonce('postify_nonce'),
			)
		);

		$html = self::render_preview_html($options, $layouts, $layout_id, false);

		// The renderer enqueues the front-end script itself (PostifyLoopHtml),
		// so dropping it above is not enough — it has to come back out after the
		// render. Loading both binds two handlers to every filter button and
		// pagination link, and the front-end one posts `postify_post_grid_ajax`, which
		// re-renders from *saved* meta and ignores the draft being previewed.
		// That is what made filtering and pagination misbehave here.
		wp_dequeue_script('postify-script');


		while (ob_get_level()) {
			ob_end_clean();
		}

		nocache_headers();
		header('Content-Type: text/html; charset=' . get_bloginfo('charset'));
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html(sprintf(
		/* translators: %s: the layout's title. */
		__('Preview: %s', 'postify'),
		$post->post_title
	)); ?></title>
	<?php
	// Print exactly the way a page does. An earlier attempt named the handles
	// instead, to avoid firing `wp_print_styles` — which still carries core's
	// deprecated print_emoji_styles() and wrote a deprecation notice into the
	// preview. Naming them also skipped whatever else the enqueued assets rely
	// on being printed alongside, and the preview came back unstyled and inert.
	//
	// So: the standard calls, and the one offending callback removed. That
	// keeps the notice away without changing how anything is printed.
	remove_action('wp_print_styles', 'print_emoji_styles');

	// This runs through admin-post.php, so WordPress has enqueued the admin
	// bar's stylesheet — and that sheet reserves room for a bar this document
	// never renders: `html { margin-top: 32px !important }`, or 46px on a
	// narrow viewport. It was pushing the whole layout down inside the iframe
	// and reading as an unexplained gap. Dashicons goes with it; it is loaded
	// for the bar, and the preview draws its icons from icofont.
	wp_dequeue_style('admin-bar');
	wp_dequeue_style('dashicons');

	// The typography the layout is configured with, enqueued from the same
	// place the front end gets it. The markup was rendered further up, which is
	// what fills the font list, so by here there is something to enqueue; on the
	// front end `wp_footer` does this, and that hook never runs in a standalone
	// preview. Without it the preview drew every heading in the theme's font
	// while the site drew the configured one.
	// The theme's stylesheet first, so its font stack is the base the
	// layout's own typography sits on top of — the order the front end
	// prints them in.
	self::enqueue_theme_styles();

	\ThemeAtelier\Postify\Frontend\Frontend::load_font_family();

	wp_print_styles();
	?>
	<style>
		body { margin: 0; padding: 24px; background: #fff; }
	</style>
</head>
<body class="postify-standalone-preview">
	<?php
	// The plugin's own renderer output, produced above.
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wp_print_scripts();
	?>
</body>
</html>
<?php
		exit;
	}

	/**
	 * Render an Postify view to HTML from a set of layout/option values.
	 *
	 * Extracted from the admin-ajax handler above so the React editor's REST
	 * preview endpoint and the legacy AJAX action render through exactly the
	 * same code. Two renderers would drift, and a preview that disagrees with
	 * the front end is worse than no preview.
	 *
	 * Nothing is persisted: the values are rendered as given.
	 *
	 * @since 2.4.0
	 * @param array      $options       The `ta_postify_view_options` values.
	 * @param array      $layouts       The `ta_postify_layouts` values.
	 * @param int|string $event_id      The view (post) id being previewed.
	 * @param bool       $print_script  Whether to print `preview.js` into the
	 *   fragment. True for the admin-ajax path, whose response is injected with
	 *   jQuery's `.html()` and so has no other way to load it. False when the
	 *   caller is building a whole document and will print its scripts itself —
	 *   printing here would put `preview.js` above jQuery in the markup, and it
	 *   would throw before anything on the page had a chance to initialise.
	 * @return string The rendered HTML fragment.
	 */
	public static function render_preview_html($options, $layouts, $event_id, $print_script = true)
	{
		$suffix = ( defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ) || ( defined('WP_DEBUG') && WP_DEBUG ) ? '' : '.min';

		ob_start();
		$enqueue_fonts             = array();
		// Google fonts.
		$section_title_typography              = isset($options['section_title_typography']) ? $options['section_title_typography'] : '';
		$thumb_archive_typography                  = isset($options['thumb_archive_typography']) ? $options['thumb_archive_typography'] : '';
		$event_title_typography                   = isset($options['event_title_typography']) ? $options['event_title_typography'] : '';
		$event_fildes_typography         = isset($options['event_fildes_typography']) ? $options['event_fildes_typography'] : '';
		$event_content_typography   = isset($options['event_content_typography']) ? $options['event_content_typography'] : '';
		$all_fonts                        = array();
		$postify_typography   = array();
		$postify_typography[] = $section_title_typography;
		$postify_typography[] = $thumb_archive_typography;
		$postify_typography[] = $event_title_typography;
		$postify_typography[] = $event_fildes_typography;
		$postify_typography[] = $event_content_typography;
		$postify_typography[] = isset($options['read_more_typography']) ? $options['read_more_typography'] : array(
			'font-family'        => '',
			'font-weight'        => '600',
			'subset'             => '',
			'font-size'          => '12',
			'tablet-font-size'   => '12',
			'mobile-font-size'   => '10',
			'line-height'        => '18',
			'tablet-line-height' => '18',
			'mobile-line-height' => '16',
			'letter-spacing'     => '0',
			'text-align'         => 'left',
			'text-transform'     => 'uppercase',
			'type'               => '',
			'unit'               => 'px',
		);

		if (! empty($postify_typography)) {
			foreach ($postify_typography as $font) {
				if (isset($font['font-family']) && isset($font['type']) && 'google' === $font['type']) {
					$variant     = (isset($font['font-weight']) && '' !== $font['font-weight']) ? ':' . $font['font-weight'] : '';
					$all_fonts[] = $font['font-family'] . $variant;
				}
			}
		}
		if ($all_fonts) {
			$enqueue_fonts[] = $all_fonts;
		}

		// Enqueue Google fonts.
		if (! empty($enqueue_fonts)) {
			// Registered and printed rather than echoed, so the handle goes through
			// the normal styles API. wp_enqueue_style() alone cannot be used here:
			// this is an AJAX fragment, so there is no wp_head() to print it.
			$postify_fonts_url = add_query_arg(
				'family',
				implode('|', array_merge(...$enqueue_fonts)),
				'https://fonts.googleapis.com/css'
			);
			wp_register_style('postify-preview-fonts', $postify_fonts_url, array(), POSTIFY_VERSION, 'all');
			wp_print_styles('postify-preview-fonts');
		}
	?>
		<div class="postify_preview_header">
			<div class="postify_dot_wrap">
				<span class="dot dot-red"></span>
				<span class="dot dot-yellow"></span>
				<span class="dot dot-success"></span>
			</div>
		</div>
		<?php
		$section_title = get_the_title($event_id);
		PostifyLoopHtml::postify_html_show($options, $layouts, $event_id, $section_title);

		if ($print_script) {
			// Printed rather than enqueued: this is an AJAX fragment, so there is
			// no wp_footer() for wp_enqueue_script() to hook into.
			//
			// Registered with NO dependencies on purpose. In an admin-ajax request
			// nothing is marked done yet, so declaring 'jquery' here would make
			// wp_print_scripts() emit jQuery into this fragment as well. The
			// response is injected with .html(), which runs those tags, so a second
			// jQuery would replace the page's instance and take every jQuery plugin
			// registered against it with it -- that is what stopped $.fn.bxSlider
			// (ticker mode) from existing by the time preview.js ran. jQuery is
			// already on the page.
			wp_register_script('postify-preview', POSTIFY_PLUGINS_URL . '/src/Admin/assets/js/preview' . $suffix . '.js', array(), POSTIFY_VERSION, true);
			wp_print_scripts('postify-preview');
		}

		return (string) ob_get_clean();
	}
}
