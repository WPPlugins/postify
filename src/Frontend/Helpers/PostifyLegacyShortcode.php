<?php
/**
 * Postify 1.x shortcodes, rendered by the 2.x engine.
 *
 * Postify 1.x kept nothing in the database. Its whole configuration lived in
 * the attributes of the `[postify]` shortcodes people typed into their
 * content — `[postify layout="carousel" theme="2" slides_perview="4"]` and so
 * on — so those shortcodes are the only thing an upgraded site has to keep
 * working. Nothing is migrated: each one is translated, every time it
 * renders, into the options of a 2.x view and drawn by the same templates a
 * saved view uses. The text in the post is never touched, so reverting to
 * 1.x would still find it intact.
 *
 * The translation reproduces 1.1.1 exactly where it mattered to how a page
 * looked:
 *
 * - An attribute left out takes the 1.1.1 default, not the 2.x one — so a
 *   bare `[postify]` is still a three-column grid of every post.
 * - 1.1.1 tested its switches with `== 'true'`, so only `true`/"true" turned
 *   one on; "1" or "yes" did not, and still do not.
 * - Theme 2 ignored `show_category` and `autoplay`, always showed the
 *   category, author and date, and never the excerpt or the button.
 * - Carousel speeds were 2000ms (theme 1) or 1000ms (themes 2 and 3), with a
 *   30px gap, looping, and autoplay pausing on hover.
 *
 * Each shortcode is given a virtual view ID that no real post can have, and
 * the view's options are answered for that ID through `get_post_metadata`, so
 * the templates — which read options by view ID — work unchanged.
 *
 * @package Postify
 */

namespace ThemeAtelier\Postify\Frontend\Helpers;

use ThemeAtelier\Postify\Admin\Rest\AbstractRestController;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Translate and render a pre-2.0 `[postify]` shortcode.
 */
class PostifyLegacyShortcode
{
	/**
	 * The first virtual view ID. Real post IDs never reach two billion on any
	 * site this would run on, and it still fits a 32-bit integer.
	 */
	const VIRTUAL_ID_BASE = 2000000000;

	/**
	 * The shortcode defaults of Postify 1.1.1, verbatim.
	 *
	 * @var array<string,mixed>
	 */
	const LEGACY_DEFAULTS = array(
		'posts_per_page' => -1,
		'excerpt_length' => 20,
		'layout'         => 'grid',
		'show_button'    => true,
		'show_category'  => true,
		'theme'          => 1,
		'image_width'    => 600,
		'image_height'   => 400,
		'slides_perview' => 3,
		'navigation'     => true,
		'pagination'     => true,
		'autoplay'       => true,
		'background'     => '#4F868F',
		'color'          => '#ffffff',
	);

	/**
	 * Virtual views registered in this request: ID => array( layouts, options ).
	 *
	 * @var array<int,array>
	 */
	private static $views = array();

	/**
	 * Whether the meta filter is hooked.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Whether a shortcode's attributes are the 1.x form (no saved view ID).
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return bool
	 */
	public static function is_legacy($atts)
	{
		return !is_array($atts) || empty($atts['id']);
	}

	/**
	 * Render a 1.x shortcode.
	 *
	 * @param array|string $atts Shortcode attributes as WordPress passed them.
	 * @return string
	 */
	public static function render($atts)
	{
		$atts = shortcode_atts(self::LEGACY_DEFAULTS, is_array($atts) ? $atts : array(), 'postify');

		list($layouts, $options) = self::translate($atts);

		$view_id                = self::VIRTUAL_ID_BASE + count(self::$views) + 1;
		self::$views[$view_id]  = array(
			'ta_postify_layouts'      => $layouts,
			'ta_postify_view_options' => $options,
		);

		if (!self::$hooked) {
			add_filter('get_post_metadata', array(__CLASS__, 'virtual_meta'), 10, 4);
			self::$hooked = true;
		}

		// 1.1.1 drew a placeholder for posts with no featured image. Saved views
		// leave it off (see postify_sized_thumb()), so it is on only while a
		// 1.x shortcode renders.
		add_filter('postify_show_no_thumb_placeholder', '__return_true');
		ob_start();
		try {
			PostifyLoopHtml::postify_html_show($options, $layouts, $view_id, '');
		} finally {
			remove_filter('postify_show_no_thumb_placeholder', '__return_true');
		}
		return ob_get_clean();
	}

	/**
	 * Answer post meta reads for a virtual view.
	 *
	 * @param mixed  $value     Short-circuit value; null to carry on.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Whether a single value is wanted.
	 * @return mixed
	 */
	public static function virtual_meta($value, $object_id, $meta_key, $single)
	{
		if (!isset(self::$views[$object_id])) {
			return $value;
		}

		$meta = self::$views[$object_id];

		if ('' === $meta_key) {
			$all = array();
			foreach ($meta as $key => $stored) {
				$all[$key] = array($stored);
			}
			return $all;
		}

		if (!isset($meta[$meta_key])) {
			return $single ? '' : array();
		}

		// get_metadata() unwraps index 0 when a single value is asked for.
		return array($meta[$meta_key]);
	}

	/**
	 * 1.1.1 tested switches with `== 'true'`: true or "true" is on, anything else off.
	 *
	 * @param mixed $value Attribute value.
	 * @return bool
	 */
	private static function is_on($value)
	{
		return true === $value || 'true' === $value;
	}

	/**
	 * A hex colour from an attribute, or the 1.1.1 default when it is not one.
	 *
	 * @param mixed  $value    Attribute value.
	 * @param string $fallback Default.
	 * @return string
	 */
	private static function color($value, $fallback)
	{
		$color = is_string($value) ? sanitize_hex_color($value) : null;
		return $color ? $color : $fallback;
	}

	/**
	 * The defaults of a new 2.x view, as the editor would save them.
	 *
	 * @return array{0:array,1:array} [layouts, options]
	 */
	private static function view_defaults()
	{
		static $defaults = null;

		if (null === $defaults) {
			$schema = new class extends AbstractRestController {
				public function __construct()
				{
					// Read the schema only; no routes.
				}

				public function register_routes(): void
				{
				}
			};

			$defaults = array(
				$schema->collect_defaults($schema->get_registered_sections('ta_postify_layouts')),
				$schema->collect_defaults($schema->get_registered_sections('ta_postify_view_options')),
			);
		}

		return $defaults;
	}

	/**
	 * Translate 1.1.1 attributes (defaults already applied) into view settings.
	 *
	 * @param array $atts Attributes.
	 * @return array{0:array,1:array} [layouts, options]
	 */
	public static function translate(array $atts)
	{
		list($layouts, $options) = self::view_defaults();

		$theme       = in_array((string) $atts['theme'], array('1', '2', '3'), true) ? (int) $atts['theme'] : 1;
		$is_carousel = 'carousel' === $atts['layout'];
		$accent      = self::color($atts['background'], '#4F868F');
		$accent_text = self::color($atts['color'], '#ffffff');
		$hover_dark  = '#14141F'; // 1.1.1's hover colour for its arrow buttons.
		$per_page    = (int) $atts['posts_per_page'];
		$excerpt_len = max(0, (int) $atts['excerpt_length']);
		$img_w       = max(1, absint($atts['image_width']));
		$img_h       = max(1, absint($atts['image_height']));
		$per_view    = max(1, min(8, absint($atts['slides_perview'])));
		$show_button = 2 !== $theme && self::is_on($atts['show_button']);
		// Theme 2 always showed the category; themes 1 and 3 followed the switch.
		$show_cat    = 2 === $theme || self::is_on($atts['show_category']);

		// ── Layout ──────────────────────────────────────────────────────────
		$layouts['postify_layout_preset'] = $is_carousel ? 'carousel_layout' : 'grid_layout';
		$layouts['carousel_style']        = 'standard';

		// ── Which posts ─────────────────────────────────────────────────────
		$options['event_filter']            = 'latest';
		$options['filter_order_by']         = 'date';
		$options['filter_order']            = 'DESC';
		$options['postify_event_limit']     = $per_page > 0 ? $per_page : '';
		$options['postify_advanced_filter'] = array();
		// 1.1.1's query left WordPress's sticky handling on: sticky posts first.
		$options['postify_sticky_post']     = 'top_list';
		$options['show_post_pagination']    = false;
		$options['section_title']           = false;
		$options['seo_schema']              = false;
		$options['show_preloader']          = false;

		// ── Grid and box ────────────────────────────────────────────────────
		// 1.1.1's grid was col-lg-4 / col-md-6 / col-sm-6: three, two, two, one.
		// Its carousel showed the same count everywhere; the smaller screens now
		// step down rather than squeeze three cards onto a phone.
		$options['postify_number_of_columns'] = $is_carousel
			? array(
				'lg_desktop'       => (string) $per_view,
				'desktop'          => (string) $per_view,
				'tablet'           => (string) min($per_view, 2),
				'mobile_landscape' => (string) min($per_view, 2),
				'mobile'           => '1',
			)
			: array(
				'lg_desktop'       => '3',
				'desktop'          => '3',
				'tablet'           => '2',
				'mobile_landscape' => '2',
				'mobile'           => '1',
			);
		$options['margin_between_event']          = array('all' => '30');
		$options['item_same_height']              = false;
		$options['postify_event_border']          = array('all' => '0', 'style' => 'solid', 'color' => 'transparent');
		$options['postify_event_border_radius']   = array('all' => '5', 'unit' => 'px');
		$options['show_postify_event_box_shadow'] = true;
		$options['postify_event_box_shadow']      = array(
			'horizontal' => '0',
			'vertical'   => '2',
			'blur'       => '8',
			'spread'     => '-2',
			'color'      => 'rgba(20,20,31,0.3)',
			'style'      => 'outset',
		);
		$options['postify_event_inner_padding'] = array('top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px');
		// 1.1.1 cards had no background of their own. A colour here would also
		// paint over the image of theme 2's overlay.
		$options['postify_event_background']    = array('color' => '', 'hover_color' => '');
		$options['event_alignment']             = 'left';

		$crop = array('top' => (string) $img_w, 'right' => (string) $img_h, 'style' => 'Hard-crop', 'unit' => 'px');

		// ── Template ────────────────────────────────────────────────────────
		if (3 === $theme) {
			// Theme 3: the day/month badge over the image — pre-made Template Three.
			$options['template_style']                 = 'pre-made';
			$options['theme_style']                    = 'theme-three';
			$options['event_thumb_meta_color']         = array('featured' => $accent, 'non_featured' => $accent);
			$options['content_alignment']              = 'left';
			$options['thumbnail_size']                 = 'custom';
			$options['thumbnail_custom_size']          = $crop;
			$options['event_category_display']         = $show_cat;
			$options['event_title_display']            = true;
			$options['event_content_display']          = true;
			$options['template_content_type']          = 'limit_content';
			$options['template_content_length_type']   = array('all' => (string) $excerpt_len, 'unit' => 'words');
			$options['event_price_display']            = false;
			$options['event_read_more_button_display'] = $show_button;
			$options['event_read_more_button_label']   = __('Read more', 'postify');
		} else {
			$options['template_style']         = 'custom';
			$options['content_template_style'] = 2 === $theme ? 'overlay' : 'default';
			if (2 === $theme) {
				$options['postify_background_overlay'] = 'rgba(20,20,31,0.5)';
			}
		}

		// Content fields, in 1.1.1's order: image, category and date, title, excerpt, button.
		$sorter = isset($options['event_content_sorter']) && is_array($options['event_content_sorter']) ? $options['event_content_sorter'] : array();

		$thumb                              = isset($sorter['postify_event_thumb']) ? $sorter['postify_event_thumb'] : array();
		$thumb['event_thumb_show']          = true;
		$thumb['postify_thumb_sizes']       = 'custom';
		$thumb['postify_image_crop_size']   = $crop;
		$thumb['postify_slider_thumb_sizes'] = 'custom';
		$thumb['postify_slider_image_crop_size'] = $crop;
		$thumb['event_thumb_margin']        = array('top' => '0', 'right' => '0', 'bottom' => '20', 'left' => '0');
		$thumb['event_thumb_zoom']          = 'none';

		$meta_rows = array();
		if ($show_cat) {
			$meta_rows[] = array(
				'select_event_fildes'          => 'taxonomy',
				'postify_meta_select_taxonomy' => 'category',
				'select_event_fildes_icon'     => 'icofont-ui-folder',
			);
		}
		if (2 === $theme) {
			$meta_rows[] = array(
				'select_event_fildes'      => 'author',
				'select_event_fildes_icon' => 'icofont-user-alt-3',
			);
		}
		$meta_rows[] = array(
			'select_event_fildes'           => 'post_date',
			'event_meta_fildes_date_type'   => 'published',
			'event_meta_fildes_date_format' => 'default',
			'select_event_fildes_icon'      => 'icofont-calendar',
		);

		$meta                               = isset($sorter['postify_event_meta']) ? $sorter['postify_event_meta'] : array();
		$meta['show_event_fildes']          = true;
		$meta['postify_event_fildes_group'] = $meta_rows;
		$meta['event_meta_separator']       = ' ';
		$meta['event_meta_margin']          = array('top' => '0', 'right' => '30', 'bottom' => '10', 'left' => '30');

		$title                     = isset($sorter['postify_event_title']) ? $sorter['postify_event_title'] : array();
		$title['show_event_title'] = true;
		$title['event_title_tag']  = 'h3';
		$title['event_title_margin'] = array('top' => '0', 'right' => '30', 'bottom' => '10', 'left' => '30');

		$content = isset($sorter['postify_event_content']) ? $sorter['postify_event_content'] : array();
		// Theme 2 showed neither excerpt nor button.
		$content['show_event_content']     = 2 !== $theme;
		$content['post_content_type']      = 'limit_content';
		$content['postify_content_length'] = array('all' => (string) $excerpt_len, 'unit' => 'words');
		$content['postify_strip_tags']     = 'strip_all';
		$content['post_content_ellipsis']  = '…';
		$content['event_content_margin']   = array('top' => '0', 'right' => '30', 'bottom' => '20', 'left' => '30');
		$content['show_read_more']         = $show_button;
		$content['read_more_type']         = 'button';
		$content['postify_read_label']     = __('Read more', 'postify');
		$content['readmore_color_button']  = array('text' => $accent_text, 'hover_text' => $accent_text, 'bg' => $accent, 'hover_bg' => $hover_dark);
		$content['read_more_btn_border']   = array('all' => '0', 'style' => 'solid', 'color' => $accent, 'hover_color' => $hover_dark, 'border_radius' => 3 === $theme ? '30' : '4', 'unit' => 'px');
		$content['readmore_padding']       = array('top' => '8', 'right' => '16', 'bottom' => '8', 'left' => '16');
		$content['event_readmore_margin']  = array('top' => '0', 'right' => '30', 'bottom' => '30', 'left' => '30');

		$social                      = isset($sorter['postify_event_social_share']) ? $sorter['postify_event_social_share'] : array();
		$social['show_social_media'] = false;
		$custom                      = isset($sorter['postify_custom_fields']) ? $sorter['postify_custom_fields'] : array();
		$custom['show_custom_field'] = false;

		// Key order is render order.
		$options['event_content_sorter'] = array(
			'postify_event_thumb'        => $thumb,
			'postify_event_meta'         => $meta,
			'postify_event_title'        => $title,
			'postify_event_content'      => $content,
			'postify_event_social_share' => $social,
			'postify_custom_fields'      => $custom,
		);

		// ── Typography: 1.1.1's colours ─────────────────────────────────────
		// Theme 2 set white text over the image; the others dark on white.
		$on_image = 2 === $theme;
		$options['event_title_typography']   = array_merge((array) $options['event_title_typography'], array('color' => $on_image ? '#ffffff' : '#14141F', 'hover_color' => $on_image ? '#ffffff' : $accent, 'font-size' => '22'));
		$options['event_meta_typography']    = array_merge((array) $options['event_meta_typography'], array('color' => $on_image ? '#ffffff' : '#808080', 'hover_color' => $on_image ? '#ffffff' : $accent));
		$options['event_content_typography'] = array_merge((array) $options['event_content_typography'], array('color' => '#808080', 'font-size' => '16'));
		// "Read more" as 1.1.1 wrote it: sentence case at body size, not small capitals.
		$options['read_more_typography']     = array_merge((array) $options['read_more_typography'], array('font-size' => '16', 'tablet-font-size' => '15', 'mobile-font-size' => '14', 'line-height' => '24', 'text-transform' => 'none', 'font-weight' => '500'));

		// ── Links ───────────────────────────────────────────────────────────
		$options['postify_page_link_type'] = 'single_page';
		$options['postify_link_target']    = '_self';

		// ── Carousel ────────────────────────────────────────────────────────
		// Theme 1 passed `autoplay` straight to Swiper (default 3s delay, 2s
		// slide); themes 2 and 3 always autoplayed every 2s with a 1s slide.
		$options['postify_autoplay']       = 1 === $theme ? self::is_on($atts['autoplay']) : true;
		$options['postify_autoplay_speed'] = 1 === $theme ? '3000' : '2000';
		$options['postify_carousel_speed'] = 1 === $theme ? '2000' : '1000';
		$options['postify_pause_hover']    = true;
		$options['postify_infinite_loop']  = true;
		$options['postify_lazy_load']      = false;
		$options['postify_slide_effect']   = 'slide';
		$options['postify_slides_to_scroll'] = array('lg_desktop' => '1', 'desktop' => '1', 'tablet' => '1', 'mobile_landscape' => '1', 'mobile' => '1');

		$options['postify_navigation']             = self::is_on($atts['navigation']) ? 'show' : 'hide';
		$options['postify_carousel_nav_position']  = 'top_right';
		$options['navigation_icons']               = 'icofont-rounded';
		$options['postify_nav_icon_size']          = '16';
		$options['navigation_icons_border_radius'] = array('all' => '50', 'unit' => '%');
		$options['postify_nav_colors']             = array(
			'color'              => $accent_text,
			'hover-color'        => '#ffffff',
			'bg'                 => $accent,
			'hover-bg'           => $hover_dark,
			'border-color'       => $accent,
			'hover-border-color' => $hover_dark,
		);

		$options['postify_pagination']           = self::is_on($atts['pagination']) ? 'show' : 'hide';
		$options['bullet_types']                 = 'dots';
		$options['postify_pagination_color_set'] = array(
			'postify_pagination_color' => array('color' => $accent, 'active-color' => $accent),
		);

		/**
		 * Filters the 2.x settings a Postify 1.x shortcode is rendered with.
		 *
		 * @param array $settings array( 'layouts' => …, 'options' => … ).
		 * @param array $atts     The shortcode's attributes, 1.1.1 defaults applied.
		 */
		$settings = apply_filters(
			'postify_legacy_shortcode_settings',
			array(
				'layouts' => $layouts,
				'options' => $options,
			),
			$atts
		);

		return array($settings['layouts'], $settings['options']);
	}
}
