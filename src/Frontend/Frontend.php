<?php

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @link       https://themeatelier.net
 * @since      1.0.0
 *
 * @package postify
 * @subpackage postify/Frontend
 * @author     ThemeAtelier<themeatelierbd@gmail.com>
 */

namespace ThemeAtelier\Postify\Frontend;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyArchives;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyArchiveBlock;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyCache;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyLiveFilter;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyQueryInside;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyLegacyShortcode;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyLoopHtml;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyVirtualViews;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The Frontend class to manage all public facing stuffs.
 *
 * @since 1.0.0
 */
class Frontend
{
	/**
	 * Script and style suffix
	 *
	 * @since 2.2.0
	 * @access protected
	 * @var string
	 */
	protected $suffix;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct()
	{
		$this->load_public_dependencies();
		$this->postify_public_action();
	}

	private function load_public_dependencies()
	{
		new PostifyLiveFilter();
		PostifyArchives::init();
		PostifyCache::init();
		PostifyArchiveBlock::init();
	}

	private function postify_public_action()
	{
		add_action('wp_ajax_postify_post_grid_ajax', array($this, 'postify_post_grid_ajax'));
		add_action('wp_ajax_nopriv_postify_post_grid_ajax', array($this, 'postify_post_grid_ajax'));

		add_action('wp_ajax_postify_post_popup', array($this, 'postify_post_popup'));
		add_action('wp_ajax_nopriv_postify_post_popup', array($this, 'postify_post_popup'));

		add_action('wp_ajax_postify_post_popup_next_prev', array($this, 'postify_post_popup_next_prev'));
		add_action('wp_ajax_nopriv_postify_post_popup_next_prev', array($this, 'postify_post_popup_next_prev'));

		add_action('wp_ajax_postify_post_pagination_bar', array($this, 'postify_post_pagination_bar'));
		add_action('wp_ajax_nopriv_postify_post_pagination_bar', array($this, 'postify_post_pagination_bar'));

		add_action('wp_ajax_postify_post_pagination_bar_mobile', array($this, 'postify_post_pagination_bar_mobile'));
		add_action('wp_ajax_nopriv_postify_post_pagination_bar_mobile', array($this, 'postify_post_pagination_bar_mobile'));

		add_action('wp_ajax_postify_post_order', array($this, 'postify_post_order'));
		add_action('wp_ajax_nopriv_postify_post_order', array($this, 'postify_post_order'));

		add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
		add_action('wp_loaded', array($this, 'register_all_scripts'));

		add_shortcode('postify', array($this, 'postify_shortcode_render'));

		$this->suffix = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || (defined('WP_DEBUG') && WP_DEBUG) ? '' : '.min';

		add_action('wp_footer', [self::class, 'load_font_family']);
	}

	/**
	 * Enqueue the Google Fonts stylesheet for the typography this render used.
	 *
	 * Static, and hooked as such, so the admin preview can call it directly. The
	 * preview builds its own document and never fires `wp_footer`, so without
	 * this its headings fell back to the theme's font while the front end showed
	 * the configured one — the same layout rendered in two typefaces.
	 *
	 * Timing is the whole trick: the global is filled while the templates render,
	 * so this only has anything to enqueue once that has happened. On the front
	 * end `wp_footer` guarantees it; in the preview the markup is rendered before
	 * the document's <head> is printed, which gives the same ordering.
	 *
	 * @return void
	 */
	public static function load_font_family()
	{
		global $postify_google_fonts;

		if (empty($postify_google_fonts)) {
			return;
		}

		// Remove duplicates.
		$fonts = array_unique($postify_google_fonts);

		// Build the Google Fonts URL.
		$google_fonts_url = add_query_arg(
			array(
				'family'  => implode('|', $fonts),
				'display' => 'swap', // optional, but recommended.
			),
			'https://fonts.googleapis.com/css'
		);

		wp_enqueue_style(
			'postify-google-fonts',
			// esc_url_raw, not esc_url: this URL is handed to WordPress, which
			// escapes it itself when it prints the <link>. esc_url() encodes the
			// separators as &#038; first, so the printed href came out doubled —
			// "…:700&#038;&#038;ver=2.4.0#038;display=swap" — with the stray #
			// turning the rest into a fragment and dropping display=swap.
			esc_url_raw($google_fonts_url),
			array(),
			POSTIFY_VERSION
		);
	}

	/**
	 * Live preview Scripts and Styles.
	 */
	public function admin_scripts()
	{
		$current_screen        = get_current_screen();
		$the_current_post_type = is_object($current_screen) ? $current_screen->post_type : '';

		// The React admin is a single top-level page, so its screen carries no
		// post type — the `postify` check alone would leave the layout editor's
		// preview with none of the styles or scripts it renders with on the
		// front end, which is to say not a preview at all. The classic screens
		// still match on post type.
		$is_react_admin = is_object($current_screen)
			&& \ThemeAtelier\Postify\Admin\Assets::PAGE_SLUG === $current_screen->id
			|| ( is_object($current_screen)
				&& 'toplevel_page_' . \ThemeAtelier\Postify\Admin\Assets::PAGE_SLUG === $current_screen->id );

		if ('postify_view' === $the_current_post_type || $is_react_admin) {
			// CSS Files.
			wp_enqueue_style('postify-icofont');
			wp_enqueue_style('postify-swiper-bundle');
			wp_enqueue_style('postify-bxslider');
			wp_enqueue_style('postify-magnific-popup');
			wp_enqueue_style('postify-grid');
			wp_enqueue_style('postify-style');

			// JS Files.
			wp_enqueue_script('postify-swiper-bundle');
			wp_enqueue_script('postify-bxslider');
			wp_enqueue_script('postify-magnific-popup');
			wp_enqueue_script('postify-lazy');
			wp_enqueue_script('jquery-masonry');
			wp_enqueue_script('postify-script');
		}
	}

	/**
	 * Register the All scripts for the public-facing side of the site.
	 *
	 * @since    2.2.0
	 */
	public function register_all_scripts()
	{
		wp_register_style('postify-icofont', POSTIFY_DIR_URL . 'src/Frontend/assets/css/icofont.min.css', array(), POSTIFY_VERSION, 'all');
		wp_register_style('postify-swiper-bundle', POSTIFY_DIR_URL . 'src/Frontend/assets/css/swiper-bundle' . $this->suffix . '.css', array(), POSTIFY_VERSION, 'all');
		wp_register_style('postify-bxslider', POSTIFY_DIR_URL . 'src/Frontend/assets/css/jquery.bxslider' . $this->suffix . '.css', array(), POSTIFY_VERSION, 'all');
		wp_register_style('postify-magnific-popup', POSTIFY_DIR_URL . 'src/Frontend/assets/css/magnific-popup' . $this->suffix . '.css', array(), POSTIFY_VERSION, 'all');

		wp_register_style('postify-grid', POSTIFY_DIR_URL . 'src/Frontend/assets/css/ta-grid' . $this->suffix . '.css', array(), POSTIFY_VERSION, 'all');
		wp_register_style('postify-style', POSTIFY_DIR_URL . 'src/Frontend/assets/css/postify' . $this->suffix . '.css', array('postify-swiper-bundle'), POSTIFY_VERSION, 'all');

		$g_option         = get_option('ta_postify_options');
		$postify_custom_css  = isset($g_option['postify_custom_css']) ? $g_option['postify_custom_css'] : '';
		if (!empty($postify_custom_css)) {
			wp_add_inline_style('postify-style', $postify_custom_css);
		}

		// ==================== //

		wp_register_script('postify-swiper-bundle', POSTIFY_DIR_URL . 'src/Frontend/assets/js/swiper-bundle' . $this->suffix . '.js', array('jquery'), POSTIFY_VERSION, true);
		wp_register_script('postify-bxslider', POSTIFY_DIR_URL . 'src/Frontend/assets/js/jquery.bxslider' . $this->suffix . '.js', array('jquery'), POSTIFY_VERSION, true);
		wp_register_script('postify-magnific-popup', POSTIFY_DIR_URL . 'src/Frontend/assets/js/jquery.magnific-popup' . $this->suffix . '.js', array('jquery'), POSTIFY_VERSION, true);
		wp_register_script('postify-lazy', POSTIFY_DIR_URL . 'src/Frontend/assets/js/postify-lazyload' . $this->suffix . '.js', array('jquery'), POSTIFY_VERSION, true);
		wp_register_script('postify-script', POSTIFY_DIR_URL . 'src/Frontend/assets/js/scripts' . $this->suffix . '.js', array('jquery'), POSTIFY_VERSION, true);
		wp_localize_script(
			'postify-script',
			'ta_postify',
			array(
				'ajaxurl' => admin_url('admin-ajax.php'),
				'nonce'   => wp_create_nonce('postify_nonce'),
				'i18n'    => array(
					/* translators: %d: number of posts. Read out by screen readers after filtering. */
					'shown'  => __('%d posts found.', 'postify'),
					/* translators: %d: number of posts. Read out by screen readers after Load More. */
					'loaded' => __('%d posts shown.', 'postify'),
					'none'   => __('No posts found.', 'postify'),
				),
			)
		);

		$postify_custom_js = isset($g_option['postify_custom_js']) ? $g_option['postify_custom_js'] : '';
		if (!empty($postify_custom_js)) {
			wp_add_inline_script('postify-script', $postify_custom_js);
		}
	}


	/**
	 * Post modal.
	 */
	public static function postify_post_popup()
	{
		PostifyFunctions::postify_verify_public_ajax();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above: read-only, and a failed check answers as a logged-out visitor.
		$event_id              = isset($_POST['event_id']) ? absint($_POST['event_id']) : '';
		$views_id             = PostifyFunctions::postify_request_view_id('scode_id');
		$options         	  = get_post_meta($views_id, 'ta_postify_view_options', true);
		$popup_content_sorter = isset($options['popup_event_content_sorter']) ? $options['popup_event_content_sorter'] : '';
		$popup_type           = isset($options['postify_popup_type']) ? $options['postify_popup_type'] : 'single_popup';
		$postify_post             = PostifyFunctions::postify_viewable_event($event_id, PostifyFunctions::postify_layout_post_type($options));
		if (!$postify_post) {
			wp_send_json_error(array('message' => esc_html__('Post not found.', 'postify')), 404);
		}

		$g_option = get_option('ta_postify_options');
		$g_popup_content_color = isset($g_option['g_popup_content_color']) ? $g_option['g_popup_content_color'] : '';
		$event_title = isset($g_popup_content_color['event_title']) ? $g_popup_content_color['event_title'] : '#111111';
		$event_meta = isset($g_popup_content_color['event_meta']) ? $g_popup_content_color['event_meta'] : '#111111';
		$event_meta_hover = isset($g_popup_content_color['event_meta_hover']) ? $g_popup_content_color['event_meta_hover'] : '#0015b5';
		$event_content = isset($g_popup_content_color['event_content']) ? $g_popup_content_color['event_content'] : '#444444';
		$g_popup_bg_color = isset($g_option['g_popup_bg_color']) ? $g_option['g_popup_bg_color'] : '';
		$g_popup_overlay_color = isset($g_option['g_popup_overlay_color']) ? $g_option['g_popup_overlay_color'] : 'rgba(11,11,11,0.8)';

		$popup_content_color = isset($options['popup_content_color']) ? $options['popup_content_color'] : '';
		$popup_event_title = !empty($popup_content_color['event_title']) ? $popup_content_color['event_title'] : $event_title;
		$popup_event_meta = !empty($popup_content_color['event_meta']) ? $popup_content_color['event_meta'] : $event_meta;
		$popup_event_meta_hover = !empty($popup_content_color['event_meta_hover']) ? $popup_content_color['event_meta_hover'] : $event_meta_hover;
		$popup_event_content = !empty($popup_content_color['event_content']) ? $popup_content_color['event_content'] : $event_content;
		$popup_bg_color = !empty($options['popup_bg_color']) ? $options['popup_bg_color'] : $g_popup_bg_color;

		$popup_overlay_color = !empty($options['popup_overlay_color']) ? $options['popup_overlay_color'] : $g_popup_overlay_color;
		$popup_close_button = isset($options['popup_close_button']) ? $options['popup_close_button'] : '';

		$popup_close_button_color = isset($g_option['g_popup_close_button_color']) ? $g_option['g_popup_close_button_color'] : array();
		$close_button_color = isset($popup_close_button_color['color']) ? $popup_close_button_color['color'] : '#111';
		$close_button_hover_color = isset($popup_close_button_color['hover_color']) ? $popup_close_button_color['hover_color'] : '#111';
		$popup_close_button_color = isset($options['popup_close_button_color']) ? $options['popup_close_button_color'] : array();
		$close_button_color = !empty($popup_close_button_color['color']) ? $popup_close_button_color['color'] : $close_button_color;
		$close_button_hover_color = !empty($popup_close_button_color['hover_color']) ? $popup_close_button_color['hover_color'] : $close_button_hover_color;

		$g_popup_nav_color = isset($g_option['g_popup_nav_color']) ? $g_option['g_popup_nav_color'] : '';
		$next_prev_color = isset($g_popup_nav_color['color']) ? $g_popup_nav_color['color'] : '#ffffff';
		$next_prev_hover_color = isset($g_popup_nav_color['hover_color']) ? $g_popup_nav_color['hover_color'] : '#ffffff';
		$next_prev_bg = isset($g_popup_nav_color['bg']) ? $g_popup_nav_color['bg'] : 'rgba(0,0,0,0.5)';
		$next_prev_hover_bg = isset($g_popup_nav_color['hover_bg']) ? $g_popup_nav_color['hover_bg'] : 'rgba(0,0,0,0.6)';

		$popup_nav_color = isset($options['popup_nav_color']) ? $options['popup_nav_color'] : '';
		$next_prev_color = !empty($popup_nav_color['color']) ? $popup_nav_color['color'] : $next_prev_color;
		$next_prev_hover_color = !empty($popup_nav_color['hover_color']) ? $popup_nav_color['hover_color'] : $next_prev_hover_color;
		$next_prev_bg = !empty($popup_nav_color['bg']) ? $popup_nav_color['bg'] : $next_prev_bg;
		$next_prev_hover_bg = !empty($popup_nav_color['hover_bg']) ? $popup_nav_color['hover_bg'] : $next_prev_hover_bg;

		$postify_popup_width = isset($options['postify_popup_width']) ? $options['postify_popup_width'] : '';
		$postify_popup_width_all = isset($postify_popup_width['all']) ? $postify_popup_width['all'] : '1024';
		$postify_popup_width_unit = isset($postify_popup_width['unit']) ? $postify_popup_width['unit'] : 'px';
		$postify_popup_width = $postify_popup_width_all . $postify_popup_width_unit;
		$postify_popup_height = isset($options['postify_popup_height']) ? $options['postify_popup_height'] : '';
		$postify_popup_height_all = isset($postify_popup_height['all']) ? $postify_popup_height['all'] : '1024';
		$postify_popup_height_unit = isset($postify_popup_height['unit']) ? $postify_popup_height['unit'] : 'px';
		$postify_popup_height = $postify_popup_height_all . $postify_popup_height_unit;
		echo '<div class="postify__modal postify__modal-' . esc_attr($views_id) . ' white-popup"
		style="--popup_event_title: ' . esc_attr($popup_event_title) . ';--popup_event_meta: ' . esc_attr($popup_event_meta) . ';--popup_event_meta_hover: ' . esc_attr($popup_event_meta_hover) . ';--popup_event_content: ' . esc_attr($popup_event_content) . ';--popup_bg_color: ' . esc_attr($popup_bg_color) . ';--popup_overlay_color: ' . esc_attr($popup_overlay_color) . ';--popup_close_button: ' . esc_attr($popup_close_button) . ';--close_button_color: ' . esc_attr($close_button_color) . ';--close_button_hover_color: ' . esc_attr($close_button_hover_color) . ';--next_prev_color: ' . esc_attr($next_prev_color) . ';--next_prev_hover_color: ' . esc_attr($next_prev_hover_color) . ';--next_prev_bg: ' . esc_attr($next_prev_bg) . ';--next_prev_hover_bg: ' . esc_attr($next_prev_hover_bg) . ';--postify_popup_width: ' . esc_attr($postify_popup_width) . ';--postify_popup_height: ' . esc_attr($postify_popup_height) . ';"
		>';
		echo '<div class="popup_ajax_content">';
		PostifyLoopHtml::postify_single_event($postify_post, $popup_content_sorter, $options);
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
		wp_die();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}
	/**
	 * Post next prev modal.
	 */
	public static function postify_post_popup_next_prev()
	{
		PostifyFunctions::postify_verify_public_ajax();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above: read-only, and a failed check answers as a logged-out visitor.
		$event_id              	= isset($_POST['event_id']) ? absint($_POST['event_id']) : '';
		$views_id             	= PostifyFunctions::postify_request_view_id('scode_id');
		$options         		= get_post_meta($views_id, 'ta_postify_view_options', true);
		$popup_content_sorter 	= isset($options['popup_event_content_sorter']) ? $options['popup_event_content_sorter'] : '';
		$postify_post             = PostifyFunctions::postify_viewable_event($event_id, PostifyFunctions::postify_layout_post_type($options));
		if (!$postify_post) {
			wp_send_json_error(array('message' => esc_html__('Post not found.', 'postify')), 404);
		}
		PostifyLoopHtml::postify_single_event($postify_post, $popup_content_sorter, $options);
		wp_die();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Post Ajax Pagination.
	 */
	public static function postify_post_grid_ajax()
	{
		PostifyFunctions::postify_verify_public_ajax();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above: read-only, and a failed check answers as a logged-out visitor.
		$views_id            = PostifyFunctions::postify_request_view_id();
		$keyword             = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$taxonomy            = isset($_POST['taxonomy']) ? sanitize_text_field(wp_unslash($_POST['taxonomy'])) : '';
		$term_id             = isset($_POST['term_id']) ? sanitize_text_field(wp_unslash($_POST['term_id'])) : '';
		$postify_lang            = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		// A missing or non-numeric page means the first page; the arithmetic below needs an int.
		$paged               = isset($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list  = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		if (!$views_id || ('postify_view' !== get_post_type($views_id) && !PostifyVirtualViews::has($views_id))) {
			wp_send_json_error(array('message' => esc_html__('Layout not found.', 'postify')), 400);
		}
		$layout        = get_post_meta($views_id, 'ta_postify_layouts', true);
		$layout_preset = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		$options  = get_post_meta($views_id, 'ta_postify_view_options', true);
		$event_content_sorter              = isset($options['event_content_sorter']) ? $options['event_content_sorter'] : '';
		$query_args                       = PostifyQueryInside::get_filtered_content($options, $views_id, $layout_preset);
		$event_limit                       = isset($options['postify_event_limit']) && !empty($options['postify_event_limit']) ? $options['postify_event_limit'] : 10000;
		$query_event_ids                   = PostifyFunctions::postify_limited_ids($query_args, $options);
		$query_args                       = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $options, $views_id);
		$new_query_args                   = $query_args;
		$new_query_args['posts_per_page'] = $event_limit;
		$total_posts                      = PostifyFunctions::postify_count_events($new_query_args);

		$event_limit                       = $total_posts;
		if ($event_limit > 0) {
			// No per-page setting (older layouts): show everything on one page rather than divide by zero.
			$event_per_page = !empty($options['post_per_page']) ? absint($options['post_per_page']) : $event_limit;
			$event_per_page = ($event_per_page > $event_limit) ? $event_limit : $event_per_page;
			if ($event_limit < 1) {
				$total_page = 0;
			} else {
				$total_page = PostifyFunctions::postify_max_pages($event_limit, $event_per_page);
			}
			$postify_last_page_post   = PostifyFunctions::postify_last_page_post($event_limit, $event_per_page, $total_page);
			$offset               = (int) $event_per_page * ($paged - 1);
			$query_args['offset'] = (int) $offset + (int) 0;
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
		// Continue the timeline-left/timeline-right alternation from where the previous
		// page left off so AJAX Load More doesn't break the layout when items-per-page
		// is odd. $offset is set above (line ~330) as $event_per_page * ($paged - 1).
		$start_count = isset($offset) ? (int) $offset + 1 : 1;
		PostifyLoopHtml::postify_get_posts($options, $layout, $event_content_sorter, $postify_query->posts, $views_id, $start_count);
		wp_die();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}


	/**
	 * Post Ajax Pagination.
	 */
	public static function postify_post_pagination_bar()
	{
		PostifyFunctions::postify_verify_public_ajax();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above: read-only, and a failed check answers as a logged-out visitor.
		$views_id            = PostifyFunctions::postify_request_view_id();
		$keyword             = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$postify_lang            = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		$paged               = isset($_POST['page']) ? sanitize_text_field(wp_unslash($_POST['page'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list  = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		$options        = get_post_meta($views_id, 'ta_postify_view_options', true);
		$layout              = get_post_meta($views_id, 'ta_postify_layouts', true);
		$layout_preset       = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		$query_args          = PostifyQueryInside::get_filtered_content($options, $views_id, $layout_preset);
		$query_event_ids                   = PostifyFunctions::postify_limited_ids($query_args, $options);
		$query_args         = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $options, $views_id);
		$query_args['lang'] = '';
		// Without a Limit, count up to the same 10000 the listing itself pages through.
		$query_args['posts_per_page'] = null === $query_event_ids ? 10000 : -1;
		$events_found          = PostifyFunctions::postify_count_events($query_args);
		PostifyLoopHtml::postify_pagination_bar($events_found, $options, $layout, $views_id, $paged);
		wp_die();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Post Ajax mobile Pagination.
	 */
	public static function postify_post_pagination_bar_mobile()
	{
		PostifyFunctions::postify_verify_public_ajax();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above: read-only, and a failed check answers as a logged-out visitor.
		$views_id            = PostifyFunctions::postify_request_view_id();
		$keyword             = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$postify_lang            = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		$paged               = isset($_POST['page']) ? sanitize_text_field(wp_unslash($_POST['page'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list  = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		$options        = get_post_meta($views_id, 'ta_postify_view_options', true);
		$layout              = get_post_meta($views_id, 'ta_postify_layouts', true);
		$layout_preset       = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		$query_args          = PostifyQueryInside::get_filtered_content($options, $views_id, $layout_preset, 'on_mobile');
		// The listing's own IDs, exactly as the desktop bar computes them. An
		// array('') here became `ID IN (0)` and counted nothing.
		$query_event_ids                   = PostifyFunctions::postify_limited_ids($query_args, $options);
		$query_args = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $options, $views_id);
		// Without a Limit, count up to the same 10000 the listing itself pages through.
		$query_args['posts_per_page'] = null === $query_event_ids ? 10000 : -1;
		$events_found  = PostifyFunctions::postify_count_events($query_args);
		PostifyLoopHtml::postify_pagination_bar($events_found, $options, $layout, $views_id, $paged, 'on_mobile');
		wp_die();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Post Ajax filter.
	 */
	public static function postify_post_order()
	{
		PostifyFunctions::postify_verify_public_ajax();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above: read-only, and a failed check answers as a logged-out visitor.
		$views_id               = PostifyFunctions::postify_request_view_id();
		$keyword                = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';
		$postify_lang               = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized leaf by leaf by postify_sanitize_term_list().
		$selected_term_list     = isset($_POST['term_list']) ? PostifyFunctions::postify_sanitize_term_list(wp_unslash($_POST['term_list'])) : '';
		$layout                 = get_post_meta($views_id, 'ta_postify_layouts', true);
		$layout_preset          = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		$options           		= get_post_meta($views_id, 'ta_postify_view_options', true);
		$event_content_sorter    = isset($options['event_content_sorter']) ? $options['event_content_sorter'] : '';
		$query_args             = PostifyQueryInside::get_filtered_content($options, $views_id, $layout_preset);

		$query_event_ids                   = PostifyFunctions::postify_limited_ids($query_args, $options);
		$query_args                       = PostifyFunctions::modify_query_params($query_args, $keyword, $selected_term_list, $postify_lang, $query_event_ids, $options, $views_id);

		$postify_query                        = new \WP_Query($query_args);
		PostifyLoopHtml::postify_get_posts($options, $layout, $event_content_sorter, $postify_query->posts, $views_id);
		wp_die();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Function get layout from atts and create class depending on it.
	 *
	 * @since 2.0
	 * @param array $attribute attribute of this shortcode.
	 */
	public function postify_shortcode_render($attribute)
	{
		// A view printed inside the content of a post another view is showing
		// would list that post again, and so on without end.
		if (PostifyFunctions::$rendering_content > 0) {
			return '';
		}

		// `[postify]` with no id is a Postify 1.x shortcode, still sitting in the
		// content of every site that used 1.x.
		if (PostifyLegacyShortcode::is_legacy($attribute)) {
			return PostifyLegacyShortcode::render($attribute);
		}

		$postify_gl_id = absint($attribute['id']); // Postify global ID for Shortcode meta boxes.
		if (!$postify_gl_id || 'postify_view' !== get_post_type($postify_gl_id)) {
			return '';
		}
		// A draft or trashed view renders nothing for visitors.
		if ('publish' !== get_post_status($postify_gl_id) && !current_user_can(PostifyFunctions::postify_dashboard_capability())) {
			return '';
		}
		// Preset Layouts.
		$layout        	= get_post_meta($postify_gl_id, 'ta_postify_layouts', true);
		$options  		= get_post_meta($postify_gl_id, 'ta_postify_view_options', true);

		/**
		 * Adjust a view's options before the shortcode renders.
		 *
		 * @param array $options          The layout view options from post meta.
		 * @param int   $postify_gl_id The layout/shortcode post ID.
		 */
		$options = apply_filters('postify_view_options', $options, $postify_gl_id);

		$section_title 	= get_the_title($postify_gl_id);
		ob_start();
		PostifyLoopHtml::postify_html_show($options, $layout, $postify_gl_id, $section_title);
		return ob_get_clean();
	}
}
