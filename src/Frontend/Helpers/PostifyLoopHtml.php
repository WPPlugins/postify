<?php

namespace ThemeAtelier\Postify\Frontend\Helpers;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyQueryInside;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The file of query insides.
 *
 * @package Postify
 * @subpackage Postify/public
 *
 * @since 2.0.0
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
	die;
}
/**
 * Event all html method.
 *
 * @since 2.0.0
 */
class PostifyLoopHtml
{
	/**
	 * Event title html.
	 *
	 * @param string $layout layout preset.
	 * @return void
	 */
	public static function postify_event_title($sorter, $layout, $options, $event)
	{
		ob_start();
		include PostifyFunctions::postify_locate_template('item/title.php');
		$title = apply_filters('postify_item_title', ob_get_clean());
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template output; escaped in item/title.php.
		echo $title;
	}

	/**
	 * Show Event Content html.
	 *
	 * @param array $options options.
	 * @return void
	 */
	public static function postify_content_html($sorter, $options, $event)
	{
		ob_start();
		include PostifyFunctions::postify_locate_template('item/content.php');
		$description = apply_filters('postify_item_description', ob_get_clean());
		echo wp_kses_post($description);
	}

	/**
	 * Read more function
	 *
	 * @param array $content_type The content type.
	 * @param array $options The parent of this field.
	 */
	public static function postify_readmore($event_content_setting, $options, $content_type, $event)
	{
		ob_start();
		include PostifyFunctions::postify_locate_template('item/read-more.php');
		$read_more_button = apply_filters('postify_read_more_btn', ob_get_clean(), $link = get_permalink($event));
		echo wp_kses_post($read_more_button);
	}

	/**
	 * Event thumb HTML.
	 *
	 * @param int   $scode_id Shortcode ID.
	 * @param int   $slide_id The slide/post ID.
	 * @param array $options The slide/post ID.
	 * @return void
	 */
	public static function postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout)
	{
		ob_start();
		include PostifyFunctions::postify_locate_template('item/thumbnail.php');
		$item_thumb = apply_filters('postify_item_thumbnail', ob_get_clean());
		echo $item_thumb; // phpcs:ignore
	}

	/**
	 * Event Social Html
	 *
	 * @param array  $field_id post content option array.
	 * @param array  $options options.
	 * @param object $postify_post post.
	 * @return void
	 */
	public static function postify_social_share_html($sorter, $options, $event)
	{
		ob_start();
		include PostifyFunctions::postify_locate_template('item/social-share.php');
		$social_share = apply_filters('postify_item_social_share', ob_get_clean());
		echo wp_kses_post($social_share);
	}

	/**
	 * If there is more than a plugin for Custom field: Pods, WP Types, ACF.
	 *
	 * @return statement
	 */
	public static function postify_cf_multiple_plugins()
	{
		$count = 0;

		$count += (int) function_exists('pods');
		$count += (int) shortcode_exists('types');
		$count += (int) function_exists('get_field_object');

		return $count > 0;
	}

	/**
	 * The function to provide custom meta output.
	 *
	 * @param object  $object The post object.
	 * @param boolean $is_post Check whether it is a post or not.
	 * @param boolean $is_table Check table layout or not.
	 */
	public static function postify_custom_field_html($sorter, $event, $options, $is_post = true)
	{
		ob_start();
		include PostifyFunctions::postify_locate_template('item/custom-field.php');
		$custom_field = apply_filters('postify_item_meta', ob_get_clean());
		echo wp_kses_post($custom_field);
	}

	/**
	 * Event fildes HTML
	 *
	 * @return void
	 */
	public static function postify_event_meta_html($sorter, $options, $event)
	{
		ob_start();
		include PostifyFunctions::postify_locate_template('item/event-meta.php');
		$item_meta = apply_filters('postify_item_meta', ob_get_clean());
		echo wp_kses_post($item_meta);
	}

	/**
	 * Event content with thumb.
	 *
	 * @param string $layout_preset Layout preset.
	 * @param int    $scode_id The Shortcode ID.
	 * @param object $event The Event object.
	 * @return void
	 */
	public static function postify_post_content_with_thumb($sorter, $layout_preset, $scode_id, $event, $options)
	{
		$postify_event_meta 	= PostifyFunctions::postify_metabox_value('postify_event_meta', $sorter);
		$event_fildes_fields 	= PostifyFunctions::postify_metabox_value('postify_event_fildes_group', $postify_event_meta);
		$show_event_fildes   	= PostifyFunctions::postify_metabox_value('show_event_fildes', $postify_event_meta);
		$postify_event_social_share   = PostifyFunctions::postify_metabox_value('postify_event_social_share', $sorter);
		$show_social_media    = PostifyFunctions::postify_metabox_value('show_social_media', $postify_event_social_share);
		$postify_custom_fields   = PostifyFunctions::postify_metabox_value('postify_custom_fields', $sorter);
		$show_custom_field    = PostifyFunctions::postify_metabox_value('show_custom_field', $postify_custom_fields);
		if ($sorter) {
			foreach ($sorter as $style_key => $style_value) {
				switch ($style_key) {
					case 'postify_event_thumb':
						self::postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout_preset);
						break;
					case 'postify_event_title':
						self::postify_event_title($sorter, $layout_preset, $options, $event);
						// Price, rating and cart for products; date and venue for events.
						echo wp_kses(PostifyPostTypeSupport::card_details($event, $options), PostifyPostTypeSupport::allowed_html());
						break;
					case 'postify_event_content':
						self::postify_content_html($sorter, $options, $event);
						break;
					case 'postify_event_meta':
						if ($event_fildes_fields && $show_event_fildes) {
							self::postify_event_meta_html($sorter, $options, $event);
						}
						break;
					case 'postify_event_social_share':
						if ($show_social_media) {
							self::postify_social_share_html($sorter, $options, $event);
						}
						break;
					case 'postify_custom_fields':
						if ($show_custom_field) {
							self::postify_custom_field_html($sorter, $event, $options);
						}
						break;
				}
			}
		}
	}

	/**
	 * Event content without thumb.
	 *
	 * @param string $layout_preset Layout preset.
	 * @param object $event visitor number.
	 * @param array  $options Shortcode options.
	 * @return void
	 */
	public static function postify_post_content_without_thumb($sorter, $layout_preset, $scode_id, $event, $options)
	{
		$postify_event_meta 	= PostifyFunctions::postify_metabox_value('postify_event_meta', $sorter);
		$event_fildes_fields 	= PostifyFunctions::postify_metabox_value('postify_event_fildes_group', $postify_event_meta);
		$show_event_fildes   	= PostifyFunctions::postify_metabox_value('show_event_fildes', $postify_event_meta);
		$postify_event_social_share   = PostifyFunctions::postify_metabox_value('postify_event_social_share', $sorter);
		$show_social_media    = PostifyFunctions::postify_metabox_value('show_social_media', $postify_event_social_share);
		$postify_custom_fields   = PostifyFunctions::postify_metabox_value('postify_custom_fields', $sorter);
		$show_custom_field    = PostifyFunctions::postify_metabox_value('show_custom_field', $postify_custom_fields);
		if ($sorter) {
			foreach ($sorter as $style_key => $style_value) {
				switch ($style_key) {
					case 'postify_event_title':
						self::postify_event_title($sorter, $layout_preset, $options, $event);
						// Price, rating and cart for products; date and venue for events.
						echo wp_kses(PostifyPostTypeSupport::card_details($event, $options), PostifyPostTypeSupport::allowed_html());
						break;
					case 'postify_event_content':
						self::postify_content_html($sorter, $options, $event);
						break;
					case 'postify_event_meta':
						if ($event_fildes_fields && $show_event_fildes) {
							self::postify_event_meta_html($sorter, $options, $event);
						}
						break;
					case 'postify_event_social_share':
						if ($show_social_media) {
							self::postify_social_share_html($sorter, $options, $event);
						}
						break;
					case 'postify_custom_fields':
						if ($show_custom_field) {
							self::postify_custom_field_html($sorter, $event, $options);
						}
						break;
				}
			}
		}
	}

	/**
	 * The thumbnail aspect ratio as a CSS variable.
	 *
	 * When the thumbnail size is "Custom", every image is meant to be
	 * width × height. The resizer can only crop images at least that large, so
	 * smaller uploads and the no-image placeholder used to come out at their
	 * own proportions and leave cards in a row at different heights. The
	 * stylesheet uses this ratio to frame every thumbnail the same way.
	 *
	 * @param array  $options       View options.
	 * @param string $layout_preset Resolved layout.
	 * @return string `--postify-thumb-ratio: W / H;` or ''.
	 */
	public static function postify_thumb_ratio_var($options, $layout_preset)
	{
		if (!is_array($options)) {
			return '';
		}
		$is_slider = ('slider' === $layout_preset);
		if (isset($options['template_style']) && 'pre-made' === $options['template_style']) {
			$size = $is_slider
				? (isset($options['slider_thumbnail_size']) ? $options['slider_thumbnail_size'] : 'full')
				: (isset($options['thumbnail_size']) ? $options['thumbnail_size'] : 'custom');
			$dims = $is_slider
				? (isset($options['slider_thumbnail_custom_size']) ? $options['slider_thumbnail_custom_size'] : array())
				: (isset($options['thumbnail_custom_size']) ? $options['thumbnail_custom_size'] : array());
		} else {
			$thumb = isset($options['event_content_sorter']['postify_event_thumb']) ? $options['event_content_sorter']['postify_event_thumb'] : array();
			$size  = $is_slider
				? (isset($thumb['postify_slider_thumb_sizes']) ? $thumb['postify_slider_thumb_sizes'] : 'full')
				: (isset($thumb['postify_thumb_sizes']) ? $thumb['postify_thumb_sizes'] : 'custom');
			$dims  = $is_slider
				? (isset($thumb['postify_slider_image_crop_size']) ? $thumb['postify_slider_image_crop_size'] : array())
				: (isset($thumb['postify_image_crop_size']) ? $thumb['postify_image_crop_size'] : array());
		}
		$width  = isset($dims['top']) ? (int) $dims['top'] : 0;
		$height = isset($dims['right']) ? (int) $dims['right'] : 0;
		if ('custom' !== $size || $width <= 0 || $height <= 0) {
			return '';
		}
		return "--postify-thumb-ratio: {$width} / {$height};";
	}

	/**
	 * Light-text modifier for Overlay cards.
	 *
	 * Overlay cards put the text on top of the image, so the dark title, meta
	 * and content colours meant for a plain card are unreadable there. When
	 * the view has not chosen its own colours in Typography, the card gets
	 * `postify-overlay-light` and the stylesheet switches its text to white.
	 * A colour the user did pick always wins.
	 *
	 * @param array $options View options.
	 * @return string Leading-space class name, or ''.
	 */
	public static function postify_overlay_color_class($options)
	{
		foreach (array('event_title_typography', 'event_meta_typography', 'event_content_typography') as $key) {
			if (!empty($options[$key]['color'])) {
				return '';
			}
		}
		return ' postify-overlay-light';
	}

	/**
	 * HTML classes for Event.
	 *
	 * @return string
	 */
	public static function postify_alt_post_class($options, $layout_preset)
	{
		list($layout_preset) = PostifyFunctions::postify_resolve_layout(
			array('postify_layout_preset' => $layout_preset)
		);
		if ('list_layout' === $layout_preset || 'minimal_list' === $layout_preset) {
			if ('left_thumb' === PostifyFunctions::postify_metabox_value('post_list_orientation', $options)) {
				$postify_alt_post_class = 'postify__item left_thumb';
			} else {
				$postify_alt_post_class = 'right_thumb postify__item';
			}
		} elseif ('carousel_layout' === $layout_preset || 'slider' === $layout_preset || 'grid_layout' === $layout_preset || 'masonry_layout' === $layout_preset) {
			if ('overlay' === PostifyFunctions::postify_metabox_value('content_template_style', $options)) {
				$postify_alt_post_class = 'ta-overlay postify__item';
			} else {
				$postify_alt_post_class = 'postify__item';
			}
		} else {
			$postify_alt_post_class = 'postify__item';
		}
		return apply_filters('post_post_class_name', $postify_alt_post_class); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invokes a core / third-party hook, or a public hook kept unchanged for backward compatibility.
	}

	/**
	 * Pagination function
	 *
	 * @param object $loop Query array.
	 * @param array  $layout layout.
	 * @param array  $views_id id.
	 * @param array  $paged paged.
	 * @param array  $on_screen screen type.
	 */
	public static function postify_pagination_bar($events_found, $options, $layout, $views_id, $paged = null, $on_screen = null)
	{
		$event_offset   = 0;
		$events_found   = (int) $events_found - (int) $event_offset;
		$event_limit    = !empty($options['postify_event_limit']) ? $options['postify_event_limit'] : 100000;
		$event_limit    = ($event_limit > 0 && $events_found > $event_limit) ? $event_limit : $events_found;
		$event_per_page = isset($options['post_per_page']) ? $options['post_per_page'] : 12;
		$event_per_page = ($event_per_page > $event_limit) ? $event_limit : $event_per_page;

		$layout_preset = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '';
		// Event display settings.
		$pagination_type = isset($options['event_pagination_type']) ? $options['event_pagination_type'] : 'ajax_load_more';
		if ('on_mobile' === $on_screen) {
			$pagination_type = isset($options['event_pagination_type_mobile']) ? $options['event_pagination_type_mobile'] : 'infinite_scroll';
		}
		$event_limit = (int) $event_limit;
		if ($event_limit < 1) {
			$pages = 0;
		} else {
			$pages = PostifyFunctions::postify_max_pages($event_limit, $event_per_page);
		}
		$big = 999999999; // need an unlikely integer.
		if ($pages > 1) {
			$page_current     = max(1, get_query_var('paged'));
			$filter_url_value = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : ''; //phpcs:ignore
			if (!empty($filter_url_value)) {
				$shortcode_id = isset($_GET['pfp']) ? sanitize_text_field(wp_unslash($_GET['pfp'])) : ''; //phpcs:ignore
				if ($shortcode_id == $views_id) {
					$postify_page = isset($_GET['postify_page']) ? sanitize_text_field(wp_unslash($_GET['postify_page'])) : ''; //phpcs:ignore
					if (!empty($postify_page)) {
						$page_current = $postify_page;
					}
				}
			}


			if ('ajax_pagination' === $pagination_type || 'ajax_load_more' === $pagination_type || 'infinite_scroll' === $pagination_type) {
				$page_links = paginate_links(
					array(
						'base'      => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
						'format'    => '?paged=%#%',
						'current'   => $page_current,
						'total'     => $pages,
						'show_all'  => true,
						'prev_next' => false,
						'type'      => 'array',
						'prev_text' => '<i class="icofont-rounded-left"></i>',
						'next_text' => '<i class="icofont-rounded-right"></i>',
					)
				);
				$prev_link  = '<a class="next page-numbers" href="#"><i class="icofont-rounded-right"></i></a>';
				$next_link  = '<a class="prev page-numbers active" href="#"><i class="icofont-rounded-left"></i></a>';
				array_unshift($page_links, $next_link);
				$page_links[] = $prev_link;
				$html         = '';
				$p_num        = 0;
				foreach ($page_links as $link) {
					$class = 'page-numbers ';
					if (strpos($link, 'current') !== false) {
						$class .= 'active';
					}
					if (strpos($link, 'next') !== false) {
						$data_page = 'data-page="next"';
						$class    .= 'postify_next ';
					} elseif (strpos($link, 'prev') !== false) {
						$data_page = 'data-page="prev"';
						$class    .= 'postify_prev';
					} else {
						$data_page = 'data-page="' . $p_num . '"';
					}
					// On an archive, a page number links to that page of the
					// archive, so search engines can follow it; script still
					// pages without a reload.
					$href  = '#';
					$attrs = '';
					if (strpos($data_page, '"next"') !== false) {
						$attrs = ' aria-label="' . esc_attr__('Next page', 'postify') . '"';
					} elseif (strpos($data_page, '"prev"') !== false) {
						$attrs = ' aria-label="' . esc_attr__('Previous page', 'postify') . '"';
					} else {
						$archive_link = PostifyArchives::page_link($views_id, $p_num);
						$href         = $archive_link ? $archive_link : '#';
						/* translators: %d: page number. */
						$attrs = ' aria-label="' . esc_attr(sprintf(__('Page %d', 'postify'), $p_num)) . '"' . (strpos($class, 'active') !== false ? ' aria-current="page"' : '');
					}
					$open  = '<a href="' . esc_url($href) . '" class="' . $class . '" ' . $data_page . $attrs . '>';
					$link  = preg_replace('/<span[^>]*>/', $open, $link);
					$link  = preg_replace('/<a [^>]*>/', $open, $link);
					$link  = str_replace('</span>', '</a>', $link);
					$html .= $link;
					$p_num++;
				}
				echo wp_kses_post($html); //phpcs:ignore
			} else {

				$paged_var    = 'paged' . $views_id;
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only value taken from the URL for display; no state is changed here.
				$page_current = (!empty($_GET["$paged_var"])) ? sanitize_text_field(wp_unslash($_GET["$paged_var"])) : 1;

				$page_links = paginate_links(
					array(
						'format'    => '?' . $paged_var . '=%#%',
						'current'   => $page_current,
						'total'     => $pages,
						'show_all'  => false,
						'prev_next' => true,
						'end_size'  => 2,
						'mid_size'  => 1,
						'type'      => 'array',
						'prev_text' => '<i class="icofont-rounded-left"></i>',
						'next_text' => '<i class="icofont-rounded-right"></i>',
					)
				);
				echo implode($page_links); //phpcs:ignore
			}
		}
	}

	/**
	 * Section title
	 *
	 * @param int $postify_id Shortcode id.
	 * @return void
	 */

	public static function postify_section_title($options, $section_title_text, $show_section_title)
	{
		if ($show_section_title) {
			$section_title_text = apply_filters('postify_section_title_text', $section_title_text);
			ob_start();
			do_action('postify_before_section_title');
			include PostifyFunctions::postify_locate_template('section-title.php');
			do_action('postify_after_section_title');
			$section_title = apply_filters('postify_filter_section_title', ob_get_clean());
			echo wp_kses_post($section_title);
		}
	}

	/**
	 * Preloader
	 *
	 * @param bool $preloader show preloader.
	 * @return void
	 */
	public static function postify_preloader($preloader)
	{
		if ($preloader) {
			ob_start();
			include PostifyFunctions::postify_locate_template('preloader.php');
			$preloader = apply_filters('postify_preloader', ob_get_clean());
			echo wp_kses_post($preloader);
		}
	}

	/**
	 * Get all query posts.
	 *
	 * @param array  $options Views options.
	 * @param array  $layout Layout preset.
	 * @param object $postify_query post query.
	 * @param int    $view_id Shortcode ID.
	 * @return void
	 */
	public static function postify_get_posts($options, $layout, $sorter, $postify_query, $view_id, $start_count = 1)
	{
		// $start_count lets AJAX "Load More" continue the timeline-left/timeline-right
		// alternation from where the previous batch ended. Without it, every batch
		// restarts at 1 and the first item of an odd-sized batch repeats the previous
		// batch's last position, breaking the timeline layout.
		$postify_count = (int) $start_count > 0 ? (int) $start_count : 1;
		list($layout_preset) = PostifyFunctions::postify_resolve_layout(
			array(
				'postify_layout_preset' => isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '',
				'carousel_style'         => isset($layout['carousel_style']) ? $layout['carousel_style'] : 'standard',
			)
		);
		$timeline_style = isset($layout['timeline_style']) ? $layout['timeline_style'] : 'vertical';
		$timeline_show_month_separator = isset($options['timeline_show_month_separator']) ? $options['timeline_show_month_separator'] : '';
		$vertical_timeline_style = isset($options['vertical_timeline_style']) ? $options['vertical_timeline_style'] : 'style_01';

		$show_separator = (
			'timeline' === $layout_preset &&
			'vertical' === $timeline_style &&
			!empty($timeline_show_month_separator)
		);
		$prev_month_year = '';

		foreach ($postify_query as $key => $event) {
			if ($show_separator) {
				$current_month_year = get_the_date('M Y', $event);
				if ($current_month_year !== $prev_month_year) {
					echo '<div class="timeline-month-separator"><span>' . esc_html($current_month_year) . '</span></div>';
					$prev_month_year = $current_month_year;
					// style_02 and style_03 use a 2-column grid where dot position depends on
					// which column the item lands in. Reset the counter so each month's first
					// event is always timeline-left (dot at right edge of col 1 = center line).
					if (in_array($vertical_timeline_style, array('style_02', 'style_03'), true)) {
						$postify_count = 1;
					}
				}
			}
			self::postify_post_loop($options, $layout, $sorter, $postify_count, $view_id, $event);
			$postify_count++;
		}
	}


	/**
	 * Event responsive columns class.
	 *
	 * @param string $layout Layout preset.
	 * @param string $columns Columns number.
	 * @return string
	 */
	public static function postify_post_responsive_columns($layout, $columns)
	{
		list($layout_preset) = PostifyFunctions::postify_resolve_layout(
			array('postify_layout_preset' => !empty($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : '')
		);
		$timeline_style	= !empty($layout['timeline_style']) ? $layout['timeline_style'] : "";
		$column_lg_desktop = !empty($columns['lg_desktop']) ? $columns['lg_desktop'] : '3';
		$column_desktop = !empty($columns['desktop']) ? $columns['desktop'] : '3';
		$column_tablet = !empty($columns['tablet']) ? $columns['tablet'] : '2';
		$column_mobile_landscape = !empty($columns['mobile_landscape']) ? $columns['mobile_landscape'] : '1';
		$column_mobile = !empty($columns['mobile']) ? $columns['mobile'] : '1';

		$postify_post_columns = '';
		if ('carousel_layout' === $layout_preset || 'slider' === $layout_preset) {
			$postify_post_columns .= 'swiper-slide swiper-lazy postify__carousel_item';
		} elseif ('minimal_list' === $layout_preset) {
			$postify_post_columns = 'ta-col-xs-1 minimal_list';
		} elseif ('timeline' === $layout_preset) {
			if ($timeline_style == 'vertical') {
				$postify_post_columns = 'ta-col-xs-1 timeline_layout';
			} else {
				$postify_post_columns .= 'swiper-slide swiper-lazy postify__carousel_item timeline_layout';
			}
		} else {
			$postify_post_columns .= " ta-col-xs-$column_mobile ta-col-sm-$column_mobile_landscape ta-col-md-$column_tablet ta-col-lg-$column_desktop ta-col-xl-$column_lg_desktop";
		}
		return $postify_post_columns;
	}

	/**
	 * Event Loop.
	 *
	 * @param array  $options Views options.
	 * @param string $layout Layout preset.
	 * @param int    $scode_id Shortcode ID.
	 * @return void
	 */
	public static function postify_post_loop($options, $layout, $sorter, $postify_count, $scode_id, $event)
	{
		list($layout_preset) = PostifyFunctions::postify_resolve_layout(
			array(
				'postify_layout_preset' => isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : 'carousel_layout',
				'carousel_style'         => isset($layout['carousel_style']) ? $layout['carousel_style'] : 'standard',
			)
		);
		$number_of_columns = PostifyFunctions::postify_metabox_value('postify_number_of_columns', $options);
		// A post type with no page of its own (testimonials, team members) has
		// nothing to link to.
		if (!is_post_type_viewable($event->post_type) && (empty($options['postify_page_link_type']) || 'single_page' === $options['postify_page_link_type'])) {
			$options['postify_page_link_type'] = 'none';
		}
		$template_style         = isset($options['template_style']) ? $options['template_style'] : 'custom';
		$content_template_style         = isset($options['content_template_style']) ? $options['content_template_style'] : 'default';
		// The chosen pre-made template, or one that suits this post's type
		// when the chosen one was made for another (a Shop card on posts).
		$theme_style         = PostifyPostKinds::template_for('grid', isset($options['theme_style']) ? (string) $options['theme_style'] : 'theme-one', $event->post_type);
		$theme_style_list         = isset($options['theme_style_list']) ? $options['theme_style_list'] : 'theme-one';
		$theme_style_minimal_list         = PostifyPostKinds::template_for('minimal_list', isset($options['theme_style_minimal_list']) ? (string) $options['theme_style_minimal_list'] : 'theme-one', $event->post_type);
		$list_template         = isset($options['list_template']) ? $options['list_template'] : 'left_thumb';
		$_event_thumb_setting = PostifyFunctions::postify_metabox_value('postify_event_thumb', $sorter);
		$event_thumb_zoom        = isset($_event_thumb_setting['event_thumb_zoom']) ? $_event_thumb_setting['event_thumb_zoom'] : 'none';
		$event_thumb_gray_scale        = isset($_event_thumb_setting['event_thumb_gray_scale']) ? $_event_thumb_setting['event_thumb_gray_scale'] : 'none';
		// Items main class
		$item_wrapper_class = "postify__item postify-item-{$event->ID}";
		// Sticky posts take the "featured" styling (Featured Posts Background).
		if (is_sticky($event->ID)) {
			$item_wrapper_class .= " postify_featured";
		}
		if ($event_thumb_zoom != "none") {
			$item_wrapper_class .= " {$event_thumb_zoom}";
		}
		if ($event_thumb_gray_scale != "none") {
			$item_wrapper_class .= " {$event_thumb_gray_scale}";
		}

		if ('carousel_layout' === $layout_preset || 'slider' === $layout_preset || 'grid_layout' === $layout_preset || 'masonry_layout' === $layout_preset) {
			echo '<div class="'
				. ($layout_preset === 'masonry_layout' ? 'ta-masonry-item ' : '')
				. esc_attr(self::postify_post_responsive_columns($layout, $number_of_columns))
				. '">';
			if ('custom' === $template_style) {
				if ('on_right' === $content_template_style) {
					echo '<div class="' . esc_attr($item_wrapper_class) . ' left_thumb" data-id="' . esc_attr($event->ID) . '">';
					self::postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout_preset);
					echo '<div class="postify__item__details list_layout">';
					self::postify_post_content_without_thumb($sorter, $layout_preset, $scode_id, $event, $options);
					echo '</div></div>';
				} elseif ('on_left' === $content_template_style) {
					echo '<div class="' . esc_attr($item_wrapper_class) . ' right_thumb" data-id="' . esc_attr($event->ID) . '">';
					self::postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout_preset);
					echo '<div class="postify__item__details list_layout">';
					self::postify_post_content_without_thumb($sorter, $layout_preset, $scode_id, $event, $options);
					echo '</div></div>';
				} elseif ('overlay' === $content_template_style) {
					$animation_class = ('on_hover' === PostifyFunctions::postify_metabox_value('post_overlay_content_visibility', $options)) ? PostifyFunctions::postify_metabox_value('post_animation', $options) . ' animated' : '';
					echo '<div class="' . esc_attr($item_wrapper_class . ' ta-overlay' . self::postify_overlay_color_class($options)) . '" data-id="' . esc_attr($event->ID) . '">';
					self::postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout_preset);
					echo '<div class="' . esc_attr(trim('postify__item__details ' . $animation_class)) . '">';
					self::postify_post_content_without_thumb($sorter, $layout_preset, $scode_id, $event, $options);
					echo '</div></div>';
				} else {
					echo '<div class="' . esc_attr($item_wrapper_class) . '" data-id="' . esc_attr($event->ID) . '">';
					self::postify_post_content_with_thumb($sorter, $layout_preset, $scode_id, $event, $options);
					echo '</div>';
				}
			} else {
				if ($theme_style) {
					include PostifyFunctions::postify_locate_template('theme/grid/' . esc_attr($theme_style) . '.php');
				}
			}
			echo '</div>';
		} else if ('minimal_list' === $layout_preset) {
			echo '<div class="' . esc_attr(self::postify_post_responsive_columns($layout, $number_of_columns)) . '">';
			if ('custom' === $template_style) {
				echo '<div class="' . esc_attr($item_wrapper_class) . ' ' . esc_attr($list_template) . '" data-id="' . esc_attr($event->ID) . '">';
				self::postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout_preset);
				echo '<div class="postify__item__details minimal_list">';
				self::postify_post_content_without_thumb($sorter, $layout_preset, $scode_id, $event, $options);
				echo '</div></div>';
			} else {
				include PostifyFunctions::postify_locate_template('theme/minimal-list/' . esc_attr($theme_style_minimal_list) . '.php');
			}
			echo '</div>';
		} else if ('timeline' === $layout_preset) {
			$position_class       = ($postify_count % 2 !== 0) ? 'timeline-left' : 'timeline-right';
			echo '<div class="' . esc_attr(self::postify_post_responsive_columns($layout, $number_of_columns) . ' ' . $position_class) . '">';
			if ('custom' === $template_style) {
				if ('on_right' === $content_template_style) {
					echo '<div class="' . esc_attr($item_wrapper_class) . ' left_thumb" data-id="' . esc_attr($event->ID) . '">';
					self::postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout_preset);
					echo '<div class="postify__item__details list_layout">';
					self::postify_post_content_without_thumb($sorter, $layout_preset, $scode_id, $event, $options);
					echo '</div></div>';
				} elseif ('on_left' === $content_template_style) {
					echo '<div class="' . esc_attr($item_wrapper_class) . ' right_thumb" data-id="' . esc_attr($event->ID) . '">';
					self::postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout_preset);
					echo '<div class="postify__item__details list_layout">';
					self::postify_post_content_without_thumb($sorter, $layout_preset, $scode_id, $event, $options);
					echo '</div></div>';
				} elseif ('overlay' === $content_template_style) {
					$animation_class = ('on_hover' === PostifyFunctions::postify_metabox_value('post_overlay_content_visibility', $options)) ? PostifyFunctions::postify_metabox_value('post_animation', $options) . ' animated' : '';
					echo '<div class="' . esc_attr($item_wrapper_class . ' ta-overlay' . self::postify_overlay_color_class($options)) . '" data-id="' . esc_attr($event->ID) . '">';
					self::postify_event_thumb_html($sorter, $scode_id, $event, $options, $layout_preset);
					echo '<div class="' . esc_attr(trim('postify__item__details ' . $animation_class)) . '">';
					self::postify_post_content_without_thumb($sorter, $layout_preset, $scode_id, $event, $options);
					echo '</div></div>';
				} else {
					echo '<div class="' . esc_attr($item_wrapper_class) . '" data-id="' . esc_attr($event->ID) . '">';
					self::postify_post_content_with_thumb($sorter, $layout_preset, $scode_id, $event, $options);
					echo '</div>';
				}
			} else {
				include PostifyFunctions::postify_locate_template('theme/grid/' . esc_attr($theme_style) . '.php');
			}
			echo '</div>';
		}
	}

	/**
	 * Postify shortcode markup wrapper classes.
	 *
	 * @param string $layout_preset The selected layout name.
	 * @param int    $shortcode_id The shortcode ID.
	 *
	 */
	public static function postify_wrapper_classes($options, $layout_preset, $postify_gl_id, $item_same_height_class = '')
	{
		list($layout_preset) = PostifyFunctions::postify_resolve_layout(
			array('postify_layout_preset' => $layout_preset)
		);
		// Layout and template hooks for the stylesheet (and for theme authors):
		// e.g. `postify-layout-grid_layout postify-template-pre-made`.
		$template_type = (is_array($options) && isset($options['template_style']) && 'pre-made' === $options['template_style']) ? 'pre-made' : 'custom';
		$wrapper_class = "ta-postify-section ta-container postify-wrapper-{$postify_gl_id} postify-layout-{$layout_preset} postify-template-{$template_type}";
		switch ($layout_preset) {
			case 'carousel_layout':
			case 'slider':
				$wrapper_class .= " postify__carousel_wrapper{$item_same_height_class}";
				break;
			case 'grid_layout':
			case 'masonry_layout':
				$wrapper_class .= 'masonry_layout' === $layout_preset ? ' postify-masonry' : '';
				$wrapper_class .= $item_same_height_class;
				break;
			case 'minimal_list':
				$wrapper_class .= $item_same_height_class;
				break;
			case 'timeline':
				$wrapper_class .= $item_same_height_class;
				break;
		}
		echo esc_attr($wrapper_class);
	}

	/**
	 * Shortcode Wrapper data attributes.
	 *
	 * @param int    $shortcode_id The shortcode ID.
	 * @return void
	 */
	public static function wrapper_data($pagination_type, $pagination_type_mobile, $shortcode_id)
	{
		$wrapper_data = '';
		if ($pagination_type) {
			$wrapper_data .= " data-pagination={$pagination_type}";
		}
		if ($pagination_type_mobile) {
			$wrapper_data .= " data-pagination_mobile={$pagination_type_mobile}";
		}
		if ($shortcode_id) {
			$wrapper_data .= " data-sid={$shortcode_id}";
		}
		echo esc_html($wrapper_data);
	}
	/**
	 * Full html show.
	 *
	 * @param array  $options all options.
	 * @param array  $layout show layout.
	 * @param array  $postify_gl_id Shortcode ID.
	 * @param array  $section_title section title.
	 * @param object $query layout query.
	 */
	public static function postify_html_show($options, $layout, $postify_gl_id, $section_title = '', $query = array())
	{
		// Normalize layout via BC shim: legacy `ticker`/`center`/`multi-rows` values
		// stored in postify_layout_preset are folded into `carousel_layout` + carousel_style.
		// Both postify_layout_preset and carousel_style live in the `ta_postify_layouts`
		// metabox (the $layout array), NOT in `ta_postify_view_options` ($options).
		list($layout_preset, $carousel_style) = PostifyFunctions::postify_resolve_layout(
			array(
				'postify_layout_preset' => isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : 'carousel_layout',
				'carousel_style'         => isset($layout['carousel_style']) ? $layout['carousel_style'] : 'standard',
			)
		);
		$g_option         = get_option('ta_postify_options');
		$event_content_sorter  = isset($options['event_content_sorter']) ? $options['event_content_sorter'] : '';
		$show_section_title   = isset($options['section_title']) ? $options['section_title'] : false;
		$postify_content_position = isset($options['post_content_orientation']) ? $options['post_content_orientation'] : '';
		$margin_between_event  = isset($options['margin_between_event']['all']) ? $options['margin_between_event']['all'] : '';
		$show_preloader       = isset($options['show_preloader']) ? $options['show_preloader'] : 0;

		$item_same_height_class = isset($options['item_same_height']) && $options['item_same_height'] ? ' postify_same_height ' : '';

		if (is_object($query) && !empty($query)) {
			$query_args       = array();
			$postify_query        = $query;
			$events_found = $postify_query->post_count;
		} else {
			$query_args       = PostifyQueryInside::get_filtered_content($options, $postify_gl_id, $layout_preset);
			$postify_query        = (new \WP_Query($query_args))->posts;
			$query_args['posts_per_page'] = -1;
			unset($query_args['paged']);
			// Count via IDs only — hydrating every post (plus its meta and terms)
			// just to call count() on the result is what makes this the heaviest
			// query on the page.
			$events_found = PostifyFunctions::postify_count_events($query_args);
		}

		// Pagination.
		$show_pagination = isset($options['show_post_pagination']) ? $options['show_post_pagination'] : true;

		$pagination_type        = isset($options['event_pagination_type']) ? $options['event_pagination_type'] : 'ajax_load_more';
		$pagination_type_mobile = isset($options['event_pagination_type_mobile']) ? $options['event_pagination_type_mobile'] : 'infinite_scroll';

		$advanced_filter = isset($options['postify_advanced_filter']) ? $options['postify_advanced_filter'] : false;
		// Enqueue Settings.
		$swiper_js   = isset($g_option['postify_swiper_js']) ? $g_option['postify_swiper_js'] : true;
		$bx_js       = isset($g_option['postify_bx_js']) ? $g_option['postify_bx_js'] : true;

		$postify_icofont_css = isset($g_option['postify_icofont_css']) ? $g_option['postify_icofont_css'] : true;
		if ($postify_icofont_css) {
			wp_enqueue_style('postify-icofont');
		}

		wp_enqueue_style('postify-magnific-popup');
		wp_enqueue_style('postify-grid');
		wp_enqueue_style('postify-style');

		global $postify_google_fonts;
		if (! isset($postify_google_fonts)) {
			$postify_google_fonts = array();
		}

		$section_title_typography = isset($options['section_title_typography']) ? $options['section_title_typography'] : array();
		$event_title_typography   = isset($options['event_title_typography']) ? $options['event_title_typography'] : array();
		$event_content_typography = isset($options['event_content_typography']) ? $options['event_content_typography'] : array();
		$read_more_typography     = isset($options['read_more_typography']) ? $options['read_more_typography'] : array();

		$postify_typography = array(
			$section_title_typography,
			$event_title_typography,
			$event_content_typography,
			$read_more_typography,
		);

		foreach ($postify_typography as $font) {
			if (isset($font['font-family'], $font['type']) && 'google' === $font['type'] && ! empty($font['font-family'])) {
				$family  = str_replace(' ', '+', $font['font-family']);
				$variant = ! empty($font['font-weight']) ? ':' . $font['font-weight'] : '';
				$postify_google_fonts[] = $family . $variant;
			}
		}

		wp_enqueue_script('postify-magnific-popup');
		wp_enqueue_script('postify-lazy');
		wp_enqueue_script('jquery-masonry');
		wp_enqueue_script('postify-script');

		$ta_postify_lang = '';
		if (function_exists('pll_current_language')) {
			$ta_postify_lang = pll_current_language();
		}

		$margin_between_event      = isset($options['margin_between_event']['all']) ? (int) $options['margin_between_event']['all'] : 20;
		$margin_between_event_half = $margin_between_event / 2;

		$postify_background_overlay       = PostifyFunctions::postify_metabox_value('postify_background_overlay', $options);
		$event_inner_padding       = PostifyFunctions::postify_metabox_value('postify_event_inner_padding', $options);
		$event_inner_padding_top = isset($event_inner_padding['top']) ? $event_inner_padding['top'] : '0';
		$event_inner_padding_right = isset($event_inner_padding['right']) ? $event_inner_padding['right'] : '0';
		$event_inner_padding_bottom = isset($event_inner_padding['bottom']) ? $event_inner_padding['bottom'] : '0';
		$event_inner_padding_left = isset($event_inner_padding['left']) ? $event_inner_padding['left'] : '0';

		$event_inner_padding = "{$event_inner_padding_top}px {$event_inner_padding_right}px {$event_inner_padding_bottom}px {$event_inner_padding_left}px";

		$emit_inner_padding = true;

		$event_alignment         = isset($options['event_alignment']) ? $options['event_alignment'] : 'left';
		// Left and right follow the reading direction, so RTL sites line text up on the right.
		$event_alignment         = 'left' === $event_alignment ? 'start' : ('right' === $event_alignment ? 'end' : $event_alignment);
		$content_template_style         = PostifyFunctions::postify_metabox_value('content_template_style', $options);
		$postify_event_background         = isset($options['postify_event_background']) ? $options['postify_event_background'] : '';
		$postify_event_background_color         = isset($postify_event_background['color']) ? $postify_event_background['color'] : '';
		$postify_event_background_hover_color         = isset($postify_event_background['hover_color']) ? $postify_event_background['hover_color'] : '';
		$postify_featured_event_background         = isset($options['postify_featured_event_background']) ? $options['postify_featured_event_background'] : 'transparent';
		$postify_featured_event_background_color         = !empty($postify_featured_event_background['color']) ? $postify_featured_event_background['color'] : $postify_event_background_color;
		$postify_featured_event_background_hover_color         = !empty($postify_featured_event_background['hover_color']) ? $postify_featured_event_background['hover_color'] : $postify_event_background_hover_color;
		$show_postify_event_box_shadow = PostifyFunctions::postify_metabox_value('show_postify_event_box_shadow', $options, false);
		$postify_event_box_shadow_property = '';
		if ($show_postify_event_box_shadow) {
			$postify_event_box_shadow = PostifyFunctions::postify_metabox_value(
				'postify_event_box_shadow',
				$options,
				array(
					'horizontal' => '0',
					'vertical'   => '2',
					'blur'       => '8',
					'spread'     => '-2',
					'color'      => 'rgb(187, 187, 187)',
					'style'      => 'outset',
				)
			);
			$box_shadow_h             = PostifyFunctions::postify_metabox_value('horizontal', $postify_event_box_shadow);
			$box_shadow_v             = PostifyFunctions::postify_metabox_value('vertical', $postify_event_box_shadow);
			$box_shadow_blur          = PostifyFunctions::postify_metabox_value('blur', $postify_event_box_shadow);
			$box_shadow_spread        = PostifyFunctions::postify_metabox_value('spread', $postify_event_box_shadow);
			$box_shadow_color         = PostifyFunctions::postify_metabox_value('color', $postify_event_box_shadow);
			// Shortcodes saved before the box-shadow field had a style, and the default array
			// above, carry no `style` key at all — read it the same guarded way as the values
			// above. "outset" is the CSS default, so it is emitted as no keyword.
			$_box_shadow_style        = PostifyFunctions::postify_metabox_value('style', $postify_event_box_shadow, 'outset');
			$box_shadow_style         = 'outset' === $_box_shadow_style ? '' : $_box_shadow_style;
			$box_shadow_margin_top    = 'inset' === $box_shadow_style ? '0' : ($box_shadow_spread - $box_shadow_v + 0.5 * $box_shadow_blur);
			$box_shadow_margin_right  = 'inset' === $box_shadow_style ? '0' : ($box_shadow_spread + $box_shadow_h + 0.5 * $box_shadow_blur);
			$box_shadow_margin_bottom = 'inset' === $box_shadow_style ? '0' : ($box_shadow_spread + $box_shadow_v + 0.5 * $box_shadow_blur);
			$box_shadow_margin_left   = 'inset' === $box_shadow_style ? '0' : ($box_shadow_spread - $box_shadow_h + 0.5 * $box_shadow_blur);

			$event_item_box_shadow = "{$box_shadow_h}px {$box_shadow_v}px {$box_shadow_blur}px {$box_shadow_spread}px {$box_shadow_color} {$box_shadow_style}";
			$event_item_box_margin = "{$box_shadow_margin_top}px {$box_shadow_margin_right}px {$box_shadow_margin_bottom}px {$box_shadow_margin_left}px";
			$postify_event_box_shadow_property = "--postify_box_shadow: $event_item_box_shadow; --postify_box_margin: $event_item_box_margin;";
		}
		$_postify_event_border_radius         = PostifyFunctions::postify_metabox_value(
			'postify_event_border_radius',
			$options,
			array(
				'all' => '0',
			)
		);
		$postify_event_border_radius_unit     = PostifyFunctions::postify_metabox_value('unit', $_postify_event_border_radius);
		$postify_event_border_radius_length   = PostifyFunctions::postify_metabox_value('all', $_postify_event_border_radius);
		// The Post Box radius field stores no unit (its value is just {"all": "10"}),
		// and a bare number is not a valid border-radius — every card rendered
		// square. Default to px, the field's only unit.
		if ('' === (string) $postify_event_border_radius_unit || !in_array($postify_event_border_radius_unit, array('px', '%', 'em', 'rem'), true)) {
			$postify_event_border_radius_unit = 'px';
		}
		$postify_event_border_radius = $postify_event_border_radius_length > 0 ? (float) $postify_event_border_radius_length . $postify_event_border_radius_unit : '0';

		$postify_event_border     = PostifyFunctions::postify_metabox_value(
			'postify_event_border',
			$options,
			array(
				'all' => '0',
				'style' => 'solid',
				'color' => 'transparent',
			)
		);
		$all     = PostifyFunctions::postify_metabox_value('all', $postify_event_border);
		$style   = PostifyFunctions::postify_metabox_value('style', $postify_event_border);
		$color   = PostifyFunctions::postify_metabox_value('color', $postify_event_border);
		$postify_event_border = "{$all}px {$style} {$color}";
		$inner_padding_css = $emit_inner_padding ? "--event_inner_padding: $event_inner_padding;" : '';
		$item_style_var = "--postify_event_border: $postify_event_border;--postify_event_border_radius: $postify_event_border_radius;{$inner_padding_css}$postify_event_box_shadow_property;--postify_event_alignment: $event_alignment;";
		$item_style_var .= self::postify_thumb_ratio_var($options, $layout_preset);
		if ('minimal_list' !== $layout_preset && 'overlay' === $content_template_style) {
			// Overlay text needs breathing room even when Inner Padding is 0 (its default).
			if ('0px 0px 0px 0px' !== $event_inner_padding) {
				$item_style_var .= "--postify-overlay-padding: $event_inner_padding;";
			}
			$item_style_var .= "--postify_background_overlay:  $postify_background_overlay;--margin_between_event: {$margin_between_event}px;";
		} else {
			$item_style_var .= "--postify_event_background_color: $postify_event_background_color;--postify_event_background_hover_color: $postify_event_background_hover_color;--postify_featured_event_background_color: $postify_featured_event_background_color;--postify_featured_event_background_hover_color: $postify_featured_event_background_hover_color;--margin_between_event: {$margin_between_event}px;";
		}

		if ('timeline' === $layout_preset) {
			$g_option = get_option('ta_postify_options');
			$timeline_colors = isset($g_option['timeline_colors']) ? $g_option['timeline_colors'] : '';
			$timeline_colors_date_badge = isset($timeline_colors['date_badge']) ? $timeline_colors['date_badge'] : '#1e1e2f';
			$timeline_colors_timeline_line = isset($timeline_colors['timeline_line']) ? $timeline_colors['timeline_line'] : '#1e1e2f';
			$timeline_colors_event_dot = isset($timeline_colors['event_dot']) ? $timeline_colors['event_dot'] : '#1e1e2f';
			$timeline_colors_navigation = isset($timeline_colors['navigation']) ? $timeline_colors['navigation'] : '#1e1e2f';

			$timeline_date_badge_color = !empty($options['date_badge_color']) ? $options['date_badge_color'] : $timeline_colors_date_badge;
			$timeline_line_thickness       = PostifyFunctions::postify_metabox_value('timeline_line_thickness', $options, array('all' => 5));
			$timeline_line_thickness       = !empty($timeline_line_thickness['all']) ? $timeline_line_thickness['all'] . 'px' : '5px';
			$timeline_line_color       = !empty($options['timeline_line_color']) ? $options['timeline_line_color'] : $timeline_colors_timeline_line;
			$timeline_event_dot_color  = !empty($options['event_dot_color']) ? $options['event_dot_color'] : $timeline_colors_event_dot;
			$timeline_navigation_color  = !empty($options['timeline_navigation_color']) ? $options['timeline_navigation_color'] : $timeline_colors_navigation;
			$item_style_var .= "--date_badge_color: {$timeline_date_badge_color};--timeline_line_thickness: {$timeline_line_thickness};--timeline_line_color: {$timeline_line_color};--event_dot_color: {$timeline_event_dot_color};--timeline_navigation_color: {$timeline_navigation_color};";
		}
		if ($postify_query) {
			// Legacy `ticker`/`center`/`multi-rows` values were normalized to `carousel_layout`
			// upstream by postify_resolve_layout(), so we don't branch on them here.
			if ('carousel_layout' === $layout_preset || 'slider' === $layout_preset) {
				include PostifyFunctions::postify_locate_template('carousel.php');
			} elseif ('minimal_list' === $layout_preset) {
				include PostifyFunctions::postify_locate_template('list.php');
			} elseif ('grid_layout' === $layout_preset || 'masonry_layout' === $layout_preset) {
				include PostifyFunctions::postify_locate_template('grid.php');
			} elseif ('timeline' === $layout_preset) {
				include PostifyFunctions::postify_locate_template('timeline.php');
			}
		} else {
			echo '<div style="text-align: center;">' . esc_html__('No posts found based on your criteria.', 'postify') . '</div>';
		}
	}

	/**
	 * Event popup views.
	 *
	 * @param object $event post query.
	 * @param array  $popup_content_sorter The upper level field ID.
	 * @param array  $options Shortcode options.
	 */
	public static function postify_single_event($event, $popup_content_sorter, $options)
	{
		$event_id = $event->ID;
		// Fixed Visual composer shortcode during using ajax popup.
		if (class_exists('WPBMap') && method_exists('WPBMap', 'addAllMappedShortcodes')) {
			WPBMap::addAllMappedShortcodes();
		}
		$popup_close_button  = isset($options['popup_close_button']) ? $options['popup_close_button'] : false;

		$event_content_sorter  = isset($options['event_content_sorter']) ? $options['event_content_sorter'] : '';
		$postify_event_thumb  = isset($event_content_sorter['postify_event_thumb']) ? $event_content_sorter['postify_event_thumb'] : '';
		$postify_event_title  = isset($event_content_sorter['postify_event_title']) ? $event_content_sorter['postify_event_title'] : '';
		$postify_event_meta  = isset($event_content_sorter['postify_event_meta']) ? $event_content_sorter['postify_event_meta'] : '';
		$postify_event_content  = isset($event_content_sorter['postify_event_content']) ? $event_content_sorter['postify_event_content'] : '';
		$postify_event_social_share  = isset($event_content_sorter['postify_event_social_share']) ? $event_content_sorter['postify_event_social_share'] : '';

		$event_thumb_margin        = isset($postify_event_thumb['event_thumb_margin']) ? $postify_event_thumb['event_thumb_margin'] : array();
		$event_thumb_margin_top = !empty($event_thumb_margin['top']) ? $event_thumb_margin['top'] : '0';
		$event_thumb_margin_right = !empty($event_thumb_margin['right']) ? $event_thumb_margin['right'] : '0';
		$event_thumb_margin_bottom = !empty($event_thumb_margin['bottom']) ? $event_thumb_margin['bottom'] : '15';
		$event_thumb_margin_left = !empty($event_thumb_margin['left']) ? $event_thumb_margin['left'] : '0';
		$event_thumb_margin = "{$event_thumb_margin_top}px {$event_thumb_margin_right}px {$event_thumb_margin_bottom}px {$event_thumb_margin_left}px;";
		$event_thumb_border_radius        = isset($postify_event_thumb['event_thumb_border_radius']) ? $postify_event_thumb['event_thumb_border_radius'] : array();
		$event_thumb_border_radius_top = !empty($event_thumb_border_radius['top']) ? $event_thumb_border_radius['top'] : '0';
		$event_thumb_border_radius_right = !empty($event_thumb_border_radius['right']) ? $event_thumb_border_radius['right'] : '0';
		$event_thumb_border_radius_bottom = !empty($event_thumb_border_radius['bottom']) ? $event_thumb_border_radius['bottom'] : '0';
		$event_thumb_border_radius_left = !empty($event_thumb_border_radius['left']) ? $event_thumb_border_radius['left'] : '0';
		$event_thumb_border_radius_unit = !empty($event_thumb_border_radius['unit']) ? $event_thumb_border_radius['unit'] : 'px';
		$event_thumb_border_radius = "{$event_thumb_border_radius_top}{$event_thumb_border_radius_unit} {$event_thumb_border_radius_right}{$event_thumb_border_radius_unit} {$event_thumb_border_radius_bottom}{$event_thumb_border_radius_unit} {$event_thumb_border_radius_left}{$event_thumb_border_radius_unit}";
		$event_thumb_border        = isset($postify_event_thumb['event_thumb_border']) ? $postify_event_thumb['event_thumb_border'] : array();
		$all        = isset($event_thumb_border['all']) ? $event_thumb_border['all'] : '';
		$style        = isset($event_thumb_border['style']) ? $event_thumb_border['style'] : 'solid';
		$color        = isset($event_thumb_border['color']) ? $event_thumb_border['color'] : 'transparent';
		$event_thumb_border = "{$all}px {$style} {$color};";


		$event_title_margin = PostifyFunctions::postify_metabox_value('event_title_margin', $postify_event_title);
		$event_title_margin_top = PostifyFunctions::postify_metabox_value('top', $event_title_margin);
		$event_title_margin_right = PostifyFunctions::postify_metabox_value('right', $event_title_margin);
		$event_title_margin_bottom = PostifyFunctions::postify_metabox_value('bottom', $event_title_margin);
		$event_title_margin_left = PostifyFunctions::postify_metabox_value('left', $event_title_margin);
		$event_title_margin = "{$event_title_margin_top}px {$event_title_margin_right}px {$event_title_margin_bottom}px {$event_title_margin_left}px;";

		$_event_title_typography = PostifyFunctions::postify_metabox_value('event_title_typography', $options);
		$event_title_font_family = PostifyFunctions::postify_metabox_value('font-family', $_event_title_typography);
		$event_title_font_weight = ! empty($_event_title_typography['font-weight']) ? $_event_title_typography['font-weight'] : '400';
		$event_title_font_style  = ! empty($_event_title_typography['font-style']) ? $_event_title_typography['font-style'] : 'normal';
		$event_title_subset = PostifyFunctions::postify_metabox_value('subset', $_event_title_typography);
		$event_title_font_size = PostifyFunctions::postify_metabox_value('font-size', $_event_title_typography);
		$event_title_tablet_font_size = PostifyFunctions::postify_metabox_value('tablet-font-size', $_event_title_typography);
		$event_title_mobile_font_size = PostifyFunctions::postify_metabox_value('mobile-font-size', $_event_title_typography);
		$event_title_line_height = PostifyFunctions::postify_metabox_value('line-height', $_event_title_typography);
		$event_title_tablet_line_height = PostifyFunctions::postify_metabox_value('tablet-line-height', $_event_title_typography);
		$event_title_mobile_line_height = PostifyFunctions::postify_metabox_value('mobile-line-height', $_event_title_typography);
		$event_title_letter_spacing = PostifyFunctions::postify_metabox_value('letter-spacing', $_event_title_typography);
		$event_title_text_align = PostifyFunctions::postify_metabox_value('text-align', $_event_title_typography);
		$event_title_text_transform = PostifyFunctions::postify_metabox_value('text-transform', $_event_title_typography);

		$title_typography = '';
		if ($event_title_font_family) {
			$title_typography = "--event_title_font_family: $event_title_font_family;";
		}

		$event_content_margin        = isset($postify_event_content['event_content_margin']) ? $postify_event_content['event_content_margin'] : array();
		$event_content_margin_top = !empty($event_content_margin['top']) ? $event_content_margin['top'] : '0';
		$event_content_margin_right = !empty($event_content_margin['right']) ? $event_content_margin['right'] : '0';
		$event_content_margin_bottom = !empty($event_content_margin['bottom']) ? $event_content_margin['bottom'] : '15';
		$event_content_margin_left = !empty($event_content_margin['left']) ? $event_content_margin['left'] : '0';
		$event_content_margin = "{$event_content_margin_top}px {$event_content_margin_right}px {$event_content_margin_bottom}px {$event_content_margin_left}px;";


		$_event_content_typography   = isset($options['event_content_typography']) ? $options['event_content_typography'] : array();
		$event_content_font_family = isset($_event_content_typography['font-family']) ? $_event_content_typography['font-family'] : '';
		$event_content_font_weight = !empty($_event_content_typography['font-weight']) ? $_event_content_typography['font-weight'] : '400';
		$event_content_font_style = !empty($_event_content_typography['font-style']) ? $_event_content_typography['font-style'] : 'normal';
		$event_content_subset = isset($_event_content_typography['subset']) ? $_event_content_typography['subset'] : '';
		$event_content_font_size = isset($_event_content_typography['font-size']) ? $_event_content_typography['font-size'] : '16';
		$event_content_tablet_font_size = isset($_event_content_typography['tablet-font-size']) ? $_event_content_typography['tablet-font-size'] : '14';
		$event_content_mobile_font_size = isset($_event_content_typography['mobile-font-size']) ? $_event_content_typography['mobile-font-size'] : '12';
		$event_content_line_height = isset($_event_content_typography['line-height']) ? $_event_content_typography['line-height'] : '22';
		$event_content_tablet_line_height = isset($_event_content_typography['tablet-line-height']) ? $_event_content_typography['tablet-line-height'] : '18';
		$event_content_mobile_line_height = isset($_event_content_typography['mobile-line-height']) ? $_event_content_typography['mobile-line-height'] : '18';
		$event_content_letter_spacing = isset($_event_content_typography['letter-spacing']) ? $_event_content_typography['letter-spacing'] : '0';
		$event_content_text_align = isset($_event_content_typography['text-align']) ? $_event_content_typography['text-align'] : 'left';
		$event_content_text_transform = isset($_event_content_typography['text-transform']) ? $_event_content_typography['text-transform'] : 'none';

		$content_typography = '';
		if ($event_content_font_family) {
			$content_typography = "--event_content_font_family: $event_content_font_family;";
		}

		$event_meta_margin        = isset($postify_event_meta['event_meta_margin']) ? $postify_event_meta['event_meta_margin'] : array();
		$event_meta_margin_top = !empty($event_meta_margin['top']) ? $event_meta_margin['top'] : '0';
		$event_meta_margin_right = !empty($event_meta_margin['right']) ? $event_meta_margin['right'] : '0';
		$event_meta_margin_bottom = !empty($event_meta_margin['bottom']) ? $event_meta_margin['bottom'] : '15';
		$event_meta_margin_left = !empty($event_meta_margin['left']) ? $event_meta_margin['left'] : '0';
		$event_meta_margin = "{$event_meta_margin_top}px {$event_meta_margin_right}px {$event_meta_margin_bottom}px {$event_meta_margin_left}px;";

		$_event_meta_typography   = isset($options['event_meta_typography']) ? $options['event_meta_typography'] : array();
		$event_meta_font_family = isset($_event_meta_typography['font-family']) ? $_event_meta_typography['font-family'] : '';
		$event_meta_font_weight = !empty($_event_meta_typography['font-weight']) ? $_event_meta_typography['font-weight'] : '400';
		$event_meta_font_style = !empty($_event_meta_typography['font-style']) ? $_event_meta_typography['font-style'] : 'normal';
		$event_meta_subset = isset($_event_meta_typography['subset']) ? $_event_meta_typography['subset'] : '';
		$event_meta_font_size = isset($_event_meta_typography['font-size']) ? $_event_meta_typography['font-size'] : '16';
		$event_meta_tablet_font_size = isset($_event_meta_typography['tablet-font-size']) ? $_event_meta_typography['tablet-font-size'] : '14';
		$event_meta_mobile_font_size = isset($_event_meta_typography['mobile-font-size']) ? $_event_meta_typography['mobile-font-size'] : '12';
		$event_meta_line_height = isset($_event_meta_typography['line-height']) ? $_event_meta_typography['line-height'] : '22';
		$event_meta_tablet_line_height = isset($_event_meta_typography['tablet-line-height']) ? $_event_meta_typography['tablet-line-height'] : '18';
		$event_meta_mobile_line_height = isset($_event_meta_typography['mobile-line-height']) ? $_event_meta_typography['mobile-line-height'] : '18';
		$event_meta_letter_spacing = isset($_event_meta_typography['letter-spacing']) ? $_event_meta_typography['letter-spacing'] : '0';
		$event_meta_text_align = isset($_event_meta_typography['text-align']) ? $_event_meta_typography['text-align'] : 'left';
		$event_meta_text_transform = isset($_event_meta_typography['text-transform']) ? $_event_meta_typography['text-transform'] : 'none';

		$meta_typography = '';
		if ($event_meta_font_family) {
			$meta_typography = "--event_meta_font_family: $event_meta_font_family;";
		}

		$g_option         = get_option('ta_postify_options');
		$popup_close_button_color = isset($g_option['g_popup_close_button_color']) ? $g_option['g_popup_close_button_color'] : array();
		$close_button_color = isset($popup_close_button_color['color']) ? $popup_close_button_color['color'] : '#111';
		$close_button_hover_color = isset($popup_close_button_color['hover_color']) ? $popup_close_button_color['hover_color'] : '#111';

		$popup_close_button_colors = isset($g_option['g_popup_close_button_color']) ? $g_option['g_popup_close_button_color'] : '';
		$popup_close_button_color = isset($popup_close_button_colors['color']) ? $popup_close_button_colors['color'] : $close_button_color;
		$popup_close_button_hover_color = isset($popup_close_button_colors['hover_color']) ? $popup_close_button_colors['hover_color'] : $close_button_hover_color;

		$popup_close_button_colors = PostifyFunctions::postify_metabox_value('popup_close_button_color', $options);
		$popup_close_button_color = !empty($popup_close_button_colors['color']) ? $popup_close_button_colors['color'] : $popup_close_button_color;
		$popup_close_button_hover_color = !empty($popup_close_button_colors['hover_color']) ? $popup_close_button_colors['hover_color'] : $popup_close_button_hover_color;
		$postify_post_type        = isset($options['postify_select_post_type']) && ! empty($options['postify_select_post_type']) ? $options['postify_select_post_type'] : 'any';
		$is_attachment        = false;
		if ('attachment' === $postify_post_type) {
			$is_attachment = true;
		}
		$postify_image_attr = PostifyFunctions::postify_sized_popup_thumb($options, $event_id, $is_attachment);
		$popup_thumb    = '';
		if (isset($postify_image_attr['src']) && ! empty($postify_image_attr['src'])) {
			$popup_thumb = '<img width="' . esc_attr($postify_image_attr['width']) . '" height="' . esc_attr($postify_image_attr['height']) . '" src="' . esc_url($postify_image_attr['src']) . '" class="postify-popup-image" alt="">';
		}

		$popup_event_content_sorter  = PostifyFunctions::postify_metabox_value('popup_event_content_sorter', $options);
		$popup_show_event_meta  = PostifyFunctions::postify_metabox_value('popup_show_event_meta', $popup_event_content_sorter);
		$popup_show_social_share    = PostifyFunctions::postify_metabox_value('popup_show_social_share', $popup_event_content_sorter);
		$popup_show_custom_fields    = PostifyFunctions::postify_metabox_value('popup_show_custom_fields', $popup_event_content_sorter);
?>
		<div class="postify__event postify">
			<?php
			if ($popup_content_sorter) {
				foreach ($popup_content_sorter as $sorter_key => $sorter_value) {
					if ($sorter_value) {
						switch ($sorter_key) {
							case 'popup_show_event_thumb':
			?>
								<div class="postify__event__thumb"
									style="
										--event_thumb_margin: <?php echo esc_attr($event_thumb_margin); ?>;
										--event_thumb_border: <?php echo esc_attr($event_thumb_border); ?>;
										--event_thumb_border_radius: <?php echo esc_attr($event_thumb_border_radius); ?>;
										">
									<?php
									$popup_thumb = apply_filters('postify_event_thumb_popup', $popup_thumb);
									if (! empty($popup_thumb)) {
										echo wp_kses_post($popup_thumb);
									}
									?>
								</div>
				<?php
								break;
							case 'popup_show_event_title':
								echo '<h2 class="postify__event__title" style="--event_title_margin:' . esc_attr($event_title_margin) . ';' . esc_attr($title_typography) . ';--event_title_font_weight:' . esc_attr($event_title_font_weight) . ';--event_title_font_style:' . esc_attr($event_title_font_style) . ';--event_title_subset:' . esc_attr($event_title_subset) . ';--event_title_font_size:' . esc_attr($event_title_font_size) . 'px;--event_title_tablet_font_size:' . esc_attr($event_title_tablet_font_size) . 'px;--event_title_mobile_font_size:' . esc_attr($event_title_mobile_font_size) . 'px;--event_title_line_height:' . esc_attr($event_title_line_height) . 'px;--event_title_tablet_line_height:' . esc_attr($event_title_tablet_line_height) . 'px;--event_title_mobile_line_height:' . esc_attr($event_title_mobile_line_height) . 'px;--event_title_letter_spacing:' . esc_attr($event_title_letter_spacing) . 'px;--event_title_text_align:' . esc_attr($event_title_text_align) . ';--event_title_text_transform:' . esc_attr($event_title_text_transform) . ';">';
								echo wp_kses_post($event->post_title);
								echo '</h2>';
								break;
							case 'popup_show_event_meta':
								if ($popup_show_event_meta) {
									self::postify_event_meta_html($event_content_sorter, $options, $event);
								}
								break;
							case 'popup_show_event_content':
								$postify_post_content = isset($options['postify_post_content']) ? $options['postify_post_content'] : '';
								$postify_content_type = PostifyFunctions::postify_metabox_value('post_content_type', $postify_post_content);
								$popup_content    = $event->post_content;
								if (apply_filters('postify_use_the_content_hook_in_poupup', true)) {
									$popup_content = apply_filters('the_content', $event->post_content); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invokes a core / third-party hook, or a public hook kept unchanged for backward compatibility.
								}
								$popup_content = apply_filters('postify_the_content', $popup_content);
								$popup_excerpt = apply_filters('postify_the_excerpt', $event->post_excerpt);
								echo '<div class="postify__event__content" style="--event_content_margin:' . esc_attr($event_content_margin) . ';' . esc_attr($content_typography) . ';--event_content_font_weight:' . esc_attr($event_content_font_weight) . ';--event_content_font_style:' . esc_attr($event_content_font_style) . ';--event_content_subset:' . esc_attr($event_content_subset) . ';--event_content_font_size:' . esc_attr($event_content_font_size) . 'px;--event_content_tablet_font_size:' . esc_attr($event_content_tablet_font_size) . 'px;--event_content_mobile_font_size:' . esc_attr($event_content_mobile_font_size) . 'px;--event_content_line_height:' . esc_attr($event_content_line_height) . 'px;--event_content_tablet_line_height:' . esc_attr($event_content_tablet_line_height) . 'px;--event_content_mobile_line_height:' . esc_attr($event_content_mobile_line_height) . 'px;--event_content_letter_spacing:' . esc_attr($event_content_letter_spacing) . 'px;--event_content_text_align:' . esc_attr($event_content_text_align) . ';--event_content_text_transform:' . esc_attr($event_content_text_transform) . ';">';

								if ($popup_content) {
									echo $popup_content; //phpcs:ignore
								} else {
									echo wp_kses_post($popup_excerpt);
								}
								echo '</div>';
								break;
							case 'popup_show_social_share':
								if ($popup_show_social_share) {
									self::postify_social_share_html($event_content_sorter, $options, $event);
								}
								break;
							case 'popup_show_custom_fields':
								if ($popup_show_custom_fields) {
									self::postify_custom_field_html($event_content_sorter, $event, $options);
								}
								break;
						}
					}
				}
			}
			echo '</div>';
			if ($popup_close_button) {
				?>
				<button title="<?php echo esc_html__('Close (Esc)', 'postify') ?>" type="button" class="mfp-close postify-popup-close"
					style="--popup_close_button_color: <?php echo esc_attr($popup_close_button_color); ?>; --popup_close_button_hover_color: <?php echo esc_attr($popup_close_button_hover_color); ?>;">&#215;</button>
	<?php
			}
		}
	}
