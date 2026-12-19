<?php

namespace ThemeAtelier\Postify\Frontend\Helpers;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.


/**
 * The file functions.
 *
 * @package postify
 * @subpackage postify/Frontend/Helpers
 *
 * @since 2.0.0
 */

/**
 * Event views helper method.
 *
 * @since 2.0.0
 */
class PostifyFunctions
{
	/**
	 * How deep Postify is inside rendering a post's own content.
	 *
	 * Non-zero while postify_content() expands shortcodes in a post shown by a
	 * view; the [postify] handler prints nothing then, so a post that embeds a
	 * view cannot make that view render itself recursively.
	 *
	 * @var int
	 */
	public static $rendering_content = 0;

	/**
	 * Event title character limit.
	 *
	 * @param string  $postify_title The post title.
	 * @param integer $limit_length The length for the title.
	 * @param string  $postify_after_string The string after title.
	 * @return statement
	 */
	public static function event_title_limit($postify_title, $limit_length, $postify_after_string = '...')
	{
		return mb_strimwidth($postify_title, 0, $limit_length, apply_filters('postify_event_title_ellipsis', $postify_after_string));
	}

	/**
	 * Tag name to full tag conversion.
	 *
	 * @param array $meta_tag Tag option.
	 * @return string
	 */
	public static function short_tag_to_html($meta_tag)
	{
		$exclude_tag_string = '';
		foreach ($meta_tag as $key => $value) {
			$exclude_tag_string .= '<' . $value . '>,';
		}
		return $exclude_tag_string;
	}

	/**
	 * Limit the the text.
	 *
	 * @param mixed  $text The text you want to limit.
	 * @param int    $limit The number of words to display.
	 * @param string $ellipsis The ellipsis at the end of the text.
	 * @return statement
	 */
	public static function postify_limit_text($text, $limit, $ellipsis = '...')
	{
		$text  = self::postify_clean_text($text);
		$limit = (int) $limit;

		if ($limit < 1 || '' === $text) {
			return $text;
		}

		$word_arr = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
		if (count($word_arr) > $limit) {
			// Drop a trailing . , ; or : so a cut at a sentence end reads "end..." not "end....".
			return rtrim(implode(' ', array_slice($word_arr, 0, $limit)), '.,;: ') . $ellipsis;
		}

		return $text;
	}

	/**
	 * Characters Limit of the text.
	 *
	 * Truncates on the visible, rendered text (HTML tags and block markup are
	 * removed first) so the limit always counts real characters and never cuts
	 * through a tag, attribute or block delimiter. Cuts at the nearest preceding
	 * word boundary so words are not split awkwardly, and only appends the
	 * ellipsis when the content is actually shortened.
	 *
	 * @param mixed  $text The text you want to limit.
	 * @param int    $limit The number of characters to display.
	 * @param string $ellipsis The ellipsis at the end of the text.
	 * @return string
	 */
	public static function limit_content_chr($text, $limit, $ellipsis = '...')
	{
		$text  = self::postify_clean_text($text);
		$limit = (int) $limit;

		if ($limit < 1 || '' === $text) {
			return $text;
		}

		// Multibyte-safe length so accented/non-latin characters count as one.
		if (function_exists('mb_strlen')) {
			if (mb_strlen($text) <= $limit) {
				return $text; // Already within the limit, nothing to trim.
			}
			$visible = mb_substr($text, 0, $limit);
		} else {
			if (strlen($text) <= $limit) {
				return $text;
			}
			$visible = substr($text, 0, $limit);
		}

		// Avoid cutting a word in half: step back to the last whole word when
		// the cut lands inside one (skip if the limit is shorter than a word).
		$last_space = function_exists('mb_strrpos') ? mb_strrpos($visible, ' ') : strrpos($visible, ' ');
		if (false !== $last_space && $last_space > 0) {
			$visible = function_exists('mb_substr') ? mb_substr($visible, 0, $last_space) : substr($visible, 0, $last_space);
		}

		return rtrim($visible, ".,;: \t\n\r\0\x0B") . $ellipsis;
	}

	/**
	 * Normalise raw post content into clean, visible plain text.
	 *
	 * Mirrors the core excerpt pipeline: drop shortcodes, strip the blocks that
	 * should not appear in a preview, render the remaining blocks, then remove
	 * every tag and HTML/block comment. This guarantees character/word limits
	 * are applied to real text and never to markup such as `<img class="align…`
	 * or `<!-- wp:tribe/event-… -->`.
	 *
	 * @param string $text Raw content.
	 * @return string Clean, single-spaced plain text.
	 */
	private static function postify_clean_text($text)
	{
		if (!is_string($text) || '' === $text) {
			return '';
		}

		$text = strip_shortcodes($text);

		if (function_exists('excerpt_remove_footnotes')) {
			$text = excerpt_remove_footnotes($text);
		}
		if (function_exists('excerpt_remove_blocks')) {
			$text = excerpt_remove_blocks($text);
		}
		if (function_exists('do_blocks')) {
			$text = do_blocks($text);
		}

		// Keep a space where a paragraph, heading, list item or line break ended,
		// or "end.</p><p>Next" would strip to "end.Next".
		$text = preg_replace('#</(p|div|h[1-6]|li|blockquote|figcaption|td|th)>|<br\s*/?>#i', ' ', $text);
		// wp_strip_all_tags() also removes HTML comments (block delimiters).
		$text = wp_strip_all_tags($text, true);
		// Collapse any remaining runs of whitespace into single spaces.
		$text = preg_replace('/\s+/u', ' ', $text);

		return trim($text);
	}

	/**
	 * Allowed tags function of the Plugin.
	 *
	 * @since 2.0.0
	 * @return array allowed tags
	 */
	public static function allowed_tags()
	{
		$allowed_tags           = wp_kses_allowed_html('post');
		$allowed_tags['iframe'] = array(
			'src'             => array(),
			'height'          => array(),
			'width'           => array(),
			'frameborder'     => array(),
			'allowfullscreen' => array(),
			'title'           => array(),
			'alt'             => array(),
		);

		$allowed_tags['style'] = array();

		return $allowed_tags;
	}

	/**
	 * Content function.
	 *
	 * @param array  $options Read more options array.
	 * @param string $type Content type.
	 * @param  mixed  $event post.
	 * @return content
	 */
	public static function postify_content($event_content_setting, $options, $type, $event)
	{
		$postify_content_length      = isset($event_content_setting['postify_content_length']) ? $event_content_setting['postify_content_length'] : '';
		$template_content_length_limit      = isset($postify_content_length['all']) ? $postify_content_length['all'] : '20';
		$template_content_length_unit      = isset($postify_content_length['unit']) ? $postify_content_length['unit'] : 'words';

		$event_content_ellipsis        = isset($event_content_setting['post_content_ellipsis']) ? $event_content_setting['post_content_ellipsis'] : '';
		$postify_strip_tags               = isset($event_content_setting['postify_strip_tags']) ? $event_content_setting['postify_strip_tags'] : '';
		$postify_allow_tag_name           = isset($event_content_setting['postify_allow_tag_name']) ? $event_content_setting['postify_allow_tag_name'] : '';
		$allowed_tags                 = explode(',', $postify_allow_tag_name);

		$is_page_content = false;
		$is_page_content = apply_filters('postify_strip_shortcode_in_page_content', $is_page_content);

		global $wp_embed;
		if ('excerpt' === $type) {
			$postify_post_content = get_the_excerpt($event);
		} elseif ('full_content' === $type) {
			if ($is_page_content) {
				$event_content = apply_filters('postify_the_content', strip_shortcodes($event->post_content));
			} else {
				$event_content = apply_filters('postify_the_content', $event->post_content);
			}
			if ('allow_some' === $postify_strip_tags) {
				$postify_post_content = strip_tags($event_content, self::short_tag_to_html($allowed_tags));
			} elseif ('strip_all' === $postify_strip_tags) {
				$postify_post_content = wp_strip_all_tags($event_content);
			} else {
				$postify_post_content = $event_content;
			}
		} else {
			if ($is_page_content) {
				$event_content = apply_filters('postify_the_content', strip_shortcodes($event->post_content));
			} else {
				$event_content = apply_filters('postify_the_content', $event->post_content);
			}

			if ($template_content_length_limit > 0) {
				if ('characters' === $template_content_length_unit) {
					$_trimmed_content = ('strip_all' === $postify_strip_tags) ? wp_html_excerpt($event_content, $template_content_length_limit, $event_content_ellipsis) : self::limit_content_chr($event_content, $template_content_length_limit, $event_content_ellipsis);
				} else if ('words' === $template_content_length_unit) {
					$_trimmed_content = self::postify_limit_text($event_content, $template_content_length_limit, $event_content_ellipsis);
				} else {
					$_trimmed_content = $event_content;
				}
			} else {
				$_trimmed_content = $event_content;
			}

			if ('allow_some' === $postify_strip_tags) {
				$postify_post_content = strip_tags($_trimmed_content, self::short_tag_to_html($allowed_tags));
			} elseif ('strip_all' === $postify_strip_tags) {
				$postify_post_content = wp_strip_all_tags($_trimmed_content);
			} else {
				$postify_post_content = $_trimmed_content;
			}
			$postify_post_content = force_balance_tags($postify_post_content);
		}
		// A post can itself contain a [postify] shortcode — a related-posts
		// carousel, say. Expanding it here would render a view inside a view
		// that lists that same post again, without end. The flag tells the
		// shortcode handler to print nothing while a post's content renders.
		self::$rendering_content++;
		try {
			$postify_post_content = do_shortcode($wp_embed->autoembed($postify_post_content));
		} finally {
			self::$rendering_content--;
		}
		return $postify_post_content;
	}

	/**
	 * Get the ID by the Image URL.
	 *
	 * @param mixed $url The image url.
	 * @param int   $event_id The image url.
	 * @return statement
	 */
	public static function postify_image_id_by_url($url, $event_id = null)
	{
		global $wpdb;

		// If the URL is auto-generated thumbnail, remove the sizes and get the URL of the original image.
		$url       = preg_replace('/-\d+x\d+(?=\.(png|jp(e|g|eg)|gif|bmp|ico|webp|svg)$)/i', '', $url);
		$cache_key = 'postify_content_img_url_to_id' . $event_id;
		$img_cache = wp_cache_get($cache_key);
		if (false === $img_cache) {
			$image = $wpdb->get_col($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE guid=%s;", $url)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- No core API returns this; the query is prepared.
			wp_cache_set($cache_key, $img_cache);
		}
		if (!empty($image)) {
			return $image[0];
		}
		return false;
	}
	/**
	 * Thumb alter text
	 *
	 * @param integer $slide_id The slide/post ID.
	 *
	 * @return string
	 */
	public static function postify_thumb_alter_text($slide_id)
	{
		$image_id = get_post_thumbnail_id($slide_id);
		$alt_text = get_post_meta($image_id, '_wp_attachment_image_alt', true);
		return $alt_text;
	}

	/**
	 * The years that actually have published posts of a type, newest first.
	 *
	 * One DISTINCT query over the posts table instead of loading every post, so
	 * it scales on large blogs. Cached per post type for the current request.
	 *
	 * @param string $post_type Post type. Default 'post'.
	 * @return array List of 4-digit year strings (descending).
	 */
	public static function postify_get_post_years($post_type = 'post')
	{
		static $years_cache = array();
		$post_type = is_string($post_type) && '' !== $post_type ? $post_type : 'post';
		if (isset($years_cache[$post_type])) {
			return $years_cache[$post_type];
		}

		global $wpdb;

		$results = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- No core API returns distinct post years; cached for the request.
			$wpdb->prepare(
				"SELECT DISTINCT YEAR(post_date) AS post_year
				FROM {$wpdb->posts}
				WHERE post_type = %s
					AND post_status = 'publish'
				ORDER BY post_year DESC",
				$post_type
			)
		);

		$years = array();
		if (!empty($results)) {
			foreach ($results as $year) {
				if (preg_match('/^\d{4}$/', (string) $year)) {
					$years[] = (string) $year;
				}
			}
		}

		$years_cache[$post_type] = $years;
		return $years;
	}

	/**
	 * The post being viewed, for "Related" layouts and "Exclude current post".
	 *
	 * On a page load that is the singular post the page shows. Pagination,
	 * Load More and the live filters run over AJAX, where there is no queried
	 * post: the page that made the request is read from its referer instead,
	 * so page two of a related list stays related to the same post.
	 *
	 * @return int Post ID, 0 when there is none.
	 */
	public static function postify_current_post_id()
	{
		if (wp_doing_ajax()) {
			$referer = wp_get_raw_referer();
			if ($referer && wp_parse_url($referer, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST)) {
				$id = url_to_postid($referer);
				$id = (int) apply_filters('postify_current_post_id', $id, $referer);
				return $id > 0 ? $id : 0;
			}
			return 0;
		}
		if (is_singular()) {
			return (int) get_queried_object_id();
		}
		// A shortcode in the content of a post an archive lists.
		$id = in_the_loop() ? get_the_ID() : 0;
		return $id ? (int) $id : 0;
	}

	/**
	 * Post types that are never content to list: WordPress internals, shop
	 * records, forms, page builders' templates and Postify's own layouts.
	 *
	 * @var string[]
	 */
	const POSTIFY_INTERNAL_POST_TYPES = array(
		'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request',
		'postify_view', 'product_variation', 'shop_order', 'shop_order_refund', 'shop_coupon', 'shop_order_placehold', 'shop_subscription',
		'scheduled-action', 'wpcf7_contact_form', 'wpforms', 'frm_form', 'nf_sub', 'feedback', 'mc4wp-form',
		'elementor_library', 'e-landing-page', 'e-floating-buttons', 'elementor_font', 'elementor_icons', 'elementor_snippet',
		'et_pb_layout', 'et_template', 'et_header_layout', 'et_body_layout', 'et_footer_layout', 'fl-builder-template', 'fl-theme-layout',
		'ct_template', 'oxy_user_library', 'bricks_template', 'brizy_template', 'brizy-global-block', 'kadence_element', 'kadence_conversions',
		'gp_elements', 'astra-advanced-hook', 'us_page_block', 'vc_grid_item', 'templately_library', 'jet-theme-core', 'jet-engine', 'jet-popup',
		'tribe-ea-record', 'deleted_event', 'tec_calendar_embed', 'edd_payment', 'edd_log', 'edd_discount', 'give_payment',
		'acf-field-group', 'acf-field', 'acf-post-type', 'acf-taxonomy', 'acf-ui-options-page', 'jp_pay_order', 'jp_pay_product',
	);

	/**
	 * Whether a post type holds content a layout could list.
	 *
	 * Public types count, and so do the ones that are managed in the dashboard
	 * without a page of their own (testimonials, team members): their cards
	 * just have no link. Internal records, forms and page builders' templates
	 * do not.
	 *
	 * @param \WP_Post_Type $object The post type.
	 * @return bool
	 */
	public static function postify_listable_post_type($object)
	{
		$slug = $object->name;
		if (in_array($slug, self::POSTIFY_INTERNAL_POST_TYPES, true) || 0 === strpos($slug, 'wp_')) {
			return false;
		}
		// Builders and form plugins name their record types after what they are.
		if (preg_match('/(^|[-_])(templates?|library|layouts?|blocks?|snippets?|popups?|forms?|logs?|payments?|orders?|coupons?|elements?|hooks?|fonts?|icons?|entries|submissions?)([-_]|$)/', $slug)) {
			return false;
		}
		if ($object->public) {
			return true;
		}
		return $object->show_ui && !empty($object->show_in_menu) && post_type_supports($slug, 'title');
	}

	/**
	 * Post types a layout can show: public content types, and the ones managed
	 * in the dashboard without a page of their own.
	 *
	 * Read on demand rather than cached: plugins register their post types on
	 * `init`, after Postify loads.
	 *
	 * @return array<string,string> Post type slug => plural label.
	 */
	public static function postify_post_types()
	{
		$types = array();
		foreach (get_post_types(array(), 'objects') as $slug => $object) {
			if (self::postify_listable_post_type($object)) {
				$types[$slug] = $object->labels->name;
			}
		}

		/**
		 * Filters the post types a Postify layout can show.
		 *
		 * @param array<string,string> $types Post type slug => label.
		 */
		$types = (array) apply_filters('postify_post_types', $types);

		// A filter can add back a public type the rules leave out (a builder's
		// templates, say), but never internal records or private types.
		foreach (array_keys($types) as $slug) {
			$object = is_string($slug) ? get_post_type_object($slug) : null;
			if (!$object || in_array($slug, self::POSTIFY_INTERNAL_POST_TYPES, true) || (!is_post_type_viewable($object) && !self::postify_listable_post_type($object))) {
				unset($types[$slug]);
			}
		}

		return $types;
	}

	/**
	 * Post types left out of the Post Type list (Settings › Advanced). A
	 * layout that already shows one keeps it.
	 *
	 * @return string[]
	 */
	public static function postify_hidden_post_types()
	{
		$settings = get_option('ta_postify_options');
		$hidden   = is_array($settings) && isset($settings['hidden_post_types']) ? $settings['hidden_post_types'] : array('page');
		return array_values(array_filter(array_map('strval', (array) $hidden)));
	}

	/**
	 * The Post Type list: every type a layout can show, less the hidden ones.
	 *
	 * @param string $keep A type to keep even if hidden (the layout's own).
	 * @return array<string,string>
	 */
	public static function postify_picker_post_types($keep = '')
	{
		$types = self::postify_post_types();
		foreach (self::postify_hidden_post_types() as $hidden) {
			if ($hidden !== $keep && count($types) > 1) {
				unset($types[$hidden]);
			}
		}
		return $types;
	}

	/**
	 * The post type a layout shows: its "Post Type" setting when that type is
	 * still available, 'post' for layouts saved before the setting existed.
	 *
	 * @param array $options The layout's view options.
	 * @return string|null The post type, or null when the saved one is no longer
	 *                     available (its plugin was deactivated, say).
	 */
	public static function postify_layout_post_type($options)
	{
		$type = is_array($options) && !empty($options['postify_post_type']) ? sanitize_key((string) $options['postify_post_type']) : 'post';
		return array_key_exists($type, self::postify_post_types()) ? $type : null;
	}

	/**
	 * Taxonomies besides Categories and Tags that a filter can use: the public
	 * taxonomies of the post types a layout can show.
	 *
	 * @return array<string,string> Taxonomy slug => "Genres (Books)".
	 */
	public static function postify_custom_filter_taxonomies()
	{
		$post_types = self::postify_post_types();
		$reserved   = array('category', 'post_tag', 'post_format', 'event_tag', 'event_timeframe', 'event_month', 'event_year');
		$out        = array();

		foreach (get_taxonomies(array('public' => true), 'objects') as $slug => $taxonomy) {
			if (in_array($slug, $reserved, true) || !is_taxonomy_viewable($taxonomy)) {
				continue;
			}
			$types = array_values(array_intersect((array) $taxonomy->object_type, array_keys($post_types)));
			if (!$types) {
				continue;
			}
			$type_labels = array();
			foreach ($types as $type) {
				$type_labels[] = $post_types[$type];
			}
			/* translators: 1: taxonomy name, 2: post type name(s). */
			$out[$slug] = sprintf(__('%1$s (%2$s)', 'postify'), $taxonomy->labels->name, implode(', ', $type_labels));
		}

		return $out;
	}

	/**
	 * Whether a filter row filters by a taxonomy (as opposed to a date).
	 *
	 * @param string $filter_option The row's "Select Option" value.
	 * @return bool
	 */
	public static function postify_is_taxonomy_filter($filter_option)
	{
		return in_array($filter_option, array('category', 'event_tag'), true)
			|| array_key_exists((string) $filter_option, self::postify_custom_filter_taxonomies());
	}

	/**
	 * The terms a filter row was limited to in the editor.
	 *
	 * Categories and Tags keep their own pickers. Every other taxonomy shares
	 * one picker listing the terms of all of them, so only the ones that belong
	 * to this row's taxonomy count.
	 *
	 * @param array  $item          The filter row.
	 * @param string $filter_option The row's "Select Option" value.
	 * @return int[] Term IDs; empty for "all terms".
	 */
	public static function postify_filter_selected_terms($item, $filter_option)
	{
		if ('category' === $filter_option) {
			$selected = isset($item['postify_select_categories']) ? $item['postify_select_categories'] : array();
		} elseif ('event_tag' === $filter_option) {
			$selected = isset($item['postify_select_tags']) ? $item['postify_select_tags'] : array();
		} else {
			$selected = isset($item['postify_select_terms']) ? $item['postify_select_terms'] : array();
		}
		$selected = array_values(array_filter(array_map('intval', (array) $selected)));
		if (!$selected || in_array($filter_option, array('category', 'event_tag'), true)) {
			return $selected;
		}

		$in_taxonomy = get_terms(array(
			'taxonomy'   => self::postify_filter_taxonomy($filter_option),
			'include'    => $selected,
			'fields'     => 'ids',
			'hide_empty' => false,
		));
		if (is_wp_error($in_taxonomy)) {
			return array();
		}
		// Keep the editor's order.
		return array_values(array_intersect($selected, array_map('intval', $in_taxonomy)));
	}

	/**
	 * The taxonomy a post's "category" badge shows: Categories when its type
	 * has them, else its first hierarchical public taxonomy, else its first
	 * public one.
	 *
	 * @param string $post_type Post type.
	 * @return string Taxonomy slug, or '' when the type has none.
	 */
	public static function postify_primary_taxonomy($post_type)
	{
		if (is_object_in_taxonomy($post_type, 'category')) {
			return 'category';
		}
		$fallback = '';
		foreach (get_object_taxonomies($post_type, 'objects') as $slug => $taxonomy) {
			if ('post_format' === $slug || !is_taxonomy_viewable($taxonomy)) {
				continue;
			}
			if ($taxonomy->hierarchical) {
				return $slug;
			}
			if ('' === $fallback) {
				$fallback = $slug;
			}
		}
		return $fallback;
	}

	/**
	 * The taxonomy to print for a post when a layout asks for one.
	 *
	 * The requested one when the post's type has it. "Categories" (the
	 * default) falls back to the type's primary taxonomy, so a layout of
	 * products or portfolio items shows their categories without extra
	 * settings. Anything else the type lacks shows nothing.
	 *
	 * @param \WP_Post $post      The post.
	 * @param string   $requested The taxonomy the layout asks for.
	 * @return string Taxonomy slug, or '' for none.
	 */
	public static function postify_display_taxonomy($post, $requested)
	{
		$requested = is_string($requested) && '' !== $requested ? $requested : 'category';
		if (taxonomy_exists($requested) && is_taxonomy_viewable($requested) && is_object_in_taxonomy($post->post_type, $requested)) {
			return $requested;
		}
		return 'category' === $requested ? self::postify_primary_taxonomy($post->post_type) : '';
	}

	/**
	 * Run an ID-only post query and memoize the result for the current request.
	 *
	 * The live filter and the AJAX search endpoints re-run the *same* expensive
	 * query many times per request (once for the base set, then once per filter
	 * group and once per term to build the counts). Each of those queries carries
	 * the full `post__in` set plus the meta/tax joins, so re-running them is what
	 * turns a single keystroke into dozens of heavy database round trips.
	 *
	 * Results are keyed on the query arguments, so identical queries within the
	 * same request hit memory instead of MySQL. Nothing is cached across requests,
	 * so filter counts stay accurate the moment an event changes.
	 *
	 * @since 2.3.8
	 *
	 * @param array $args WP_Query/get_posts arguments.
	 * @return array List of post IDs.
	 */
	public static function postify_get_ids($args)
	{
		static $ids_cache = array();

		$args                          = is_array($args) ? $args : array();
		$args['fields']                = 'ids';
		$args['no_found_rows']         = true;
		$args['ignore_sticky_posts']   = true;
		$args['update_post_meta_cache'] = false;
		$args['update_post_term_cache'] = false;

		$cache_key = md5(maybe_serialize($args));
		if (isset($ids_cache[$cache_key])) {
			return $ids_cache[$cache_key];
		}

		$ids = PostifyCache::remember('ids', $args, static function () use ($args) {
			$found = get_posts($args);
			return is_array($found) ? array_map('intval', $found) : array();
		});
		$ids_cache[$cache_key] = $ids;

		return $ids;
	}

	/**
	 * Count the posts matching a query without loading them.
	 *
	 * Returns what count(get_posts($args)) would, including its posts_per_page,
	 * paged and offset window, but lets MySQL do the counting: the query asks
	 * for one ID and reads the total from found_posts. Fetching every matching
	 * ID just to count them meant shipping up to thousands of IDs into PHP on
	 * each filter click, search keystroke and page of Load More.
	 *
	 * Memoized for the current request.
	 *
	 * @param array $args WP_Query arguments.
	 * @return int Number of matching posts.
	 */
	public static function postify_count_events($args)
	{
		static $count_cache = array();

		$args = is_array($args) ? $args : array();

		$cache_key = md5(maybe_serialize($args));
		if (isset($count_cache[$cache_key])) {
			return $count_cache[$cache_key];
		}

		// The window get_posts() would have returned: its default of five
		// posts, WP_Query's 0 → 1 rule, and offset taking precedence over paged.
		if (isset($args['posts_per_page'])) {
			$per_page = (int) $args['posts_per_page'];
		} elseif (isset($args['numberposts'])) {
			$per_page = (int) $args['numberposts'];
		} else {
			$per_page = 5;
		}
		if (0 === $per_page) {
			$per_page = 1;
		} elseif ($per_page < -1) {
			$per_page = abs($per_page);
		}
		$skip = 0;
		if ($per_page > 0) {
			if (!empty($args['offset'])) {
				$skip = absint($args['offset']);
			} elseif (!empty($args['paged'])) {
				$skip = (max(1, absint($args['paged'])) - 1) * $per_page;
			}
		}

		// get_posts() defaults; WP_Query alone would read a tax query as 'any'.
		if (empty($args['post_type'])) {
			$args['post_type'] = 'post';
		}
		if (empty($args['post_status'])) {
			$args['post_status'] = 'publish';
		}
		$args['fields']                 = 'ids';
		$args['posts_per_page']         = 1;
		$args['paged']                  = 1;
		$args['no_found_rows']          = false;
		$args['ignore_sticky_posts']    = true;
		$args['update_post_meta_cache'] = false;
		$args['update_post_term_cache'] = false;
		$args['suppress_filters']       = false;
		unset($args['offset'], $args['numberposts'], $args['nopaging']);

		$total = (int) PostifyCache::remember('count', $args, static function () use ($args) {
			return (int) (new \WP_Query($args))->found_posts;
		});
		$found = max(0, $total - $skip);
		$count = $per_page > 0 ? min($per_page, $found) : $found;

		$count_cache[$cache_key] = $count;

		return $count;
	}

	/**
	 * The IDs a layout's Limit allows, to scope AJAX queries to them.
	 *
	 * With a Limit, a layout shows only its first N posts, so filtering, search
	 * and pagination must stay inside those N: their IDs become `post__in`.
	 * Without one, that set is simply every post the same query matches, so it
	 * would narrow nothing; returning null skips fetching it and keeps a
	 * `post__in` list of thousands of IDs out of every query that follows.
	 *
	 * @param array $query_args The layout's query, from get_filtered_content().
	 * @param array $options    The layout's view options.
	 * @return int[]|null The allowed IDs, or null when there is no Limit.
	 */
	public static function postify_limited_ids($query_args, $options)
	{
		$limit = !empty($options['postify_event_limit']) ? absint($options['postify_event_limit']) : 0;
		if (!$limit) {
			return null;
		}

		$query_args['posts_per_page'] = $limit;

		return self::postify_get_ids($query_args);
	}

	/**
	 * Resolve the link for a post based on the "Detail Page Link Type" setting.
	 *
	 * When the link type is "custom", the value of the selected custom/meta field
	 * is used as the link — but only if it holds a valid URL. If the field is
	 * empty, missing, or not a valid URL, we transparently fall back to the
	 * post's permalink. For every other link type the default
	 * permalink is returned, preserving existing behaviour.
	 *
	 * @param  int|\WP_Post $event   Post object or ID.
	 * @param  array        $options Layout view options.
	 * @return string The resolved URL.
	 */
	public static function postify_event_link($event, $options = array())
	{
		$event_id     = is_object($event) ? $event->ID : $event;
		$default_link = get_the_permalink($event_id);

		$link_type = isset($options['postify_page_link_type']) ? $options['postify_page_link_type'] : 'single_page';
		if ('custom' !== $link_type) {
			return $default_link;
		}

		$custom_field = isset($options['select_custom_field']) ? $options['select_custom_field'] : '';
		if (empty($custom_field)) {
			return $default_link;
		}

		$custom_value = get_post_meta($event_id, $custom_field, true);
		if (is_array($custom_value)) {
			$custom_value = reset($custom_value);
		}
		$custom_value = is_string($custom_value) ? trim($custom_value) : '';

		// Only use the custom value when it is a valid URL, otherwise fall back.
		if ('' !== $custom_value && filter_var($custom_value, FILTER_VALIDATE_URL)) {
			return esc_url_raw($custom_value);
		}

		return $default_link;
	}

	/**
	 * The period a Post Timeframe option covers, in site time.
	 *
	 * `post_date` is stored in local time, so the period is worked out in the
	 * site's timezone too.
	 *
	 * @param string $timeframe Timeframe key, e.g. 'this_week'.
	 * @return array|null array( start, end ) as 'Y-m-d H:i:s', or null when the key
	 *                    is not a bounded period (today_onwards, currently_happening…).
	 */
	public static function postify_timeframe_period($timeframe)
	{
		$now = new \DateTimeImmutable('now', wp_timezone());

		switch ($timeframe) {
			case 'yesterday':
				$from = $now->modify('-1 day');
				$to   = $from;
				break;
			case 'today_only':
				$from = $now;
				$to   = $now;
				break;
			case 'this_week':
				$from = $now->modify('monday this week');
				$to   = $now->modify('sunday this week');
				break;
			case 'next_week':
				$from = $now->modify('monday next week');
				$to   = $now->modify('sunday next week');
				break;
			case 'upcoming_weekend':
				$from = $now->modify('saturday this week');
				$to   = $now->modify('sunday this week');
				break;
			case 'this_month':
				$from = $now->modify('first day of this month');
				$to   = $now->modify('last day of this month');
				break;
			case 'next_month':
				$from = $now->modify('first day of next month');
				$to   = $now->modify('last day of next month');
				break;
			case 'this_year':
				$from = $now->setDate((int) $now->format('Y'), 1, 1);
				$to   = $now->setDate((int) $now->format('Y'), 12, 31);
				break;
			case 'week_ago':
				$from = $now->modify('-1 week');
				$to   = $now;
				break;
			case 'month_ago':
				$from = $now->modify('-1 month');
				$to   = $now;
				break;
			case 'year_ago':
				$from = $now->modify('-1 year');
				$to   = $now;
				break;
			default:
				return null;
		}

		return array($from->format('Y-m-d 00:00:00'), $to->format('Y-m-d 23:59:59'));
	}

	/**
	 * date_query clause matching the posts published in a Post Timeframe option.
	 *
	 * The one place the condition is built: the listing, the live filter and
	 * its counts all use it, so a button's count always agrees with what the
	 * button shows.
	 *
	 * @param string $timeframe    Timeframe key, e.g. 'this_week'.
	 * @param array  $view_options The view's options.
	 * @param int    $layout_id    The view (shortcode) ID.
	 * @return array|null The clause, or null for an unknown key.
	 */
	public static function postify_timeframe_date_query($timeframe, $view_options = array(), $layout_id = 0)
	{
		$period = self::postify_timeframe_period($timeframe);
		if (null === $period) {
			return null;
		}
		list($period_start, $period_end) = $period;

		$clause = array(
			'after'     => $period_start,
			'before'    => $period_end,
			'inclusive' => true,
		);

		/**
		 * Filters the date_query clause for one Post Timeframe option.
		 *
		 * Applied to the listing and to the live filter counts alike, so a change
		 * here keeps the two in step.
		 *
		 * @param array  $clause       The date_query clause.
		 * @param string $timeframe    Timeframe key, e.g. 'this_week'.
		 * @param string $period_start Period start, 'Y-m-d H:i:s' in site time.
		 * @param string $period_end   Period end, 'Y-m-d H:i:s' in site time.
		 * @param int    $layout_id    The view (shortcode) ID.
		 */
		return apply_filters('postify_timeframe_date_query', $clause, $timeframe, $period_start, $period_end, (int) $layout_id);
	}

	/**
	 * date_query clause for one value of a timeframe, month or year filter.
	 *
	 * @param string $value        A timeframe key, an English month name, or a 4-digit year.
	 * @param array  $view_options The view's options.
	 * @param int    $layout_id    The view (shortcode) ID.
	 * @return array|null
	 */
	public static function postify_date_clause($value, $view_options = array(), $layout_id = 0)
	{
		$value  = strtolower(trim((string) $value));
		$months = array('january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december');

		$month = array_search($value, $months, true);
		if (false !== $month) {
			return array('month' => $month + 1);
		}

		if (preg_match('/^\d{4}$/', $value)) {
			return array('year' => (int) $value);
		}

		return self::postify_timeframe_date_query($value, $view_options, $layout_id);
	}

	/**
	 * A filter's name for screen readers when it has no visible label.
	 *
	 * @param string $filter_option The filter option key or taxonomy.
	 * @return string
	 */
	public static function postify_filter_label($filter_option)
	{
		$names = array(
			'postify_author'  => __('Author', 'postify'),
			'postify_sort'    => __('Sort by', 'postify'),
			'event_timeframe' => __('Publish date', 'postify'),
			'event_month'     => __('Month', 'postify'),
			'event_year'      => __('Year', 'postify'),
		);
		if (isset($names[$filter_option])) {
			return $names[$filter_option];
		}
		$taxonomy = get_taxonomy(self::postify_filter_taxonomy($filter_option));
		return $taxonomy ? $taxonomy->labels->name : __('Filter', 'postify');
	}

	/**
	 * The WordPress taxonomy behind a filter option key.
	 *
	 * @param string $filter_option category | event_tag (or the taxonomy itself).
	 * @return string
	 */
	public static function postify_filter_taxonomy($filter_option)
	{
		if ('event_tag' === $filter_option || 'post_tag' === $filter_option) {
			return 'post_tag';
		}
		if (is_string($filter_option) && array_key_exists($filter_option, self::postify_custom_filter_taxonomies())) {
			return $filter_option;
		}
		return 'category';
	}

	/**
	 * Apply the visitor's live filter selections and search keyword to a query.
	 *
	 * @param  array  $query_args         query_args.
	 * @param  string $keyword            keyword.
	 * @param  array  $selected_term_list Selections: each { taxonomy, term_id }.
	 *                                    `taxonomy` is a taxonomy, `event_timeframe`,
	 *                                    `event_month` or `event_year`.
	 * @param  string $lang               current lang.
	 * @param  array  $event_in           post__in.
	 * @param  array  $view_options       the view's options.
	 * @param  int    $layout_id          the view (shortcode) ID.
	 * @return array
	 */
	public static function modify_query_params($query_args, $keyword, $selected_term_list, $lang = '', $event_in = null, $view_options = array(), $layout_id = 0)
	{
		if (!empty($keyword)) {
			$query_args['s'] = $keyword;
		}
		if (!empty($lang)) {
			$query_args['lang'] = $lang;
		}
		// Null: no Limit to scope to (see postify_limited_ids()).
		if (null !== $event_in) {
			// An empty list means "none of them", but WP_Query reads an empty
			// post__in as no restriction at all and returns everything.
			$query_args['post__in'] = $event_in ? $event_in : array(0);
		}

		if (empty($selected_term_list) || !is_array($selected_term_list)) {
			return $query_args;
		}

		$tax_settings  = !empty($query_args['tax_query']) ? $query_args['tax_query'] : array();
		$date_settings = !empty($query_args['date_query']) ? $query_args['date_query'] : array();

		$tax_settings['relation']  = 'AND';
		$date_settings['relation'] = 'AND';

		// Each group's Match: "AND" means a post must have every term the
		// visitor ticked; otherwise any of them.
		$match = array();
		$rows  = isset($view_options['postify_filter_options']['filter_options_group']) && is_array($view_options['postify_filter_options']['filter_options_group']) ? $view_options['postify_filter_options']['filter_options_group'] : array();
		foreach ($rows as $row) {
			if (is_array($row) && !empty($row['filter_option']) && self::postify_is_taxonomy_filter($row['filter_option']) && isset($row['filter_option_operator']) && 'AND' === $row['filter_option_operator']) {
				$match[self::postify_filter_taxonomy($row['filter_option'])] = 'AND';
			}
		}

		foreach ($selected_term_list as $tax_type) {
			if (!is_array($tax_type) || empty($tax_type['taxonomy']) || !isset($tax_type['term_id']) || '' === (string) $tax_type['term_id']) {
				continue;
			}
			$taxonomy   = (string) $tax_type['taxonomy'];
			$terms_list = array_filter(array_map('trim', explode(',', (string) $tax_type['term_id'])), 'strlen');

			if (empty($terms_list)) {
				continue;
			}

			if ('postify_author' === $taxonomy) {
				// The visitor's pick, within the authors the layout allows.
				$picked = array_values(array_filter(array_map('absint', $terms_list)));
				if (!empty($query_args['author__in'])) {
					$picked = array_values(array_intersect($picked, array_map('intval', (array) $query_args['author__in'])));
				}
				if (!empty($query_args['author__not_in'])) {
					$picked = array_values(array_diff($picked, array_map('intval', (array) $query_args['author__not_in'])));
				}
				$query_args['author__in'] = $picked ? $picked : array(0);
			} elseif ('postify_sort' === $taxonomy) {
				$key     = sanitize_key((string) reset($terms_list));
				$choices = PostifyPostTypeSupport::sort_choices();
				$type    = isset($query_args['post_type']) && is_string($query_args['post_type']) ? $query_args['post_type'] : 'post';
				if (isset($choices[$key]) && (empty($choices[$key]['types']) || in_array($type, $choices[$key]['types'], true))) {
					unset($query_args['meta_key'], $query_args['meta_type']);
					$query_args = array_merge($query_args, (array) PostifyPostTypeSupport::sort_args($key));
				}
			} elseif (in_array($taxonomy, array('event_timeframe', 'event_month', 'event_year'), true)) {
				$or_group = array('relation' => 'OR');
				foreach ($terms_list as $single_term) {
					$clause = self::postify_date_clause($single_term, $view_options, $layout_id);
					if ($clause) {
						$or_group[] = $clause;
					}
				}
				if (count($or_group) > 1) {
					$date_settings[] = $or_group;
				}
			} elseif (in_array($taxonomy, array('category', 'post_tag'), true) || array_key_exists($taxonomy, self::postify_custom_filter_taxonomies())) {
				// Only taxonomies a filter can offer. Selections come from the
				// visitor's request, and a non-public taxonomy accepted here would
				// let anyone probe which posts carry its terms.
				// Named, so a filter's own counts can set it aside
				// (PostifyLiveFilter::postify_without_filter()).
				$terms_ids = array_map('absint', $terms_list);
				if (isset($tax_settings['visitor_' . $taxonomy]['terms'])) {
					// A count adding one choice to an "AND" group's ticks.
					$terms_ids = array_values(array_unique(array_merge((array) $tax_settings['visitor_' . $taxonomy]['terms'], $terms_ids)));
				}
				$tax_settings['visitor_' . $taxonomy] = array(
					'taxonomy'         => $taxonomy,
					'field'            => 'term_id',
					'terms'            => $terms_ids,
					'operator'         => isset($match[$taxonomy]) && count($terms_ids) > 1 ? 'AND' : 'IN',
					'include_children' => false,
				);
			}
		}

		$query_args['tax_query']  = $tax_settings; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Filtering posts by taxonomy is the core feature; the query is paginated.
		$query_args['date_query'] = $date_settings;

		return $query_args;
	}


	/**
	 * Resolve the thumbnail size settings for the Pre-made Templates template type.
	 *
	 * Pre-made Templates keep their own Thumbnail Size / Custom Size options
	 * (`thumbnail_size` + `thumbnail_custom_size`, or the `slider_` prefixed pair on the
	 * slider layout) in the shortcode's view options. These are deliberately separate from
	 * the Custom template type's settings, which live in the Content Fields sorter's
	 * `postify_event_thumb` group — so the two template types never share a size.
	 *
	 * Returned in the shape `postify_sized_thumb()` accepts as its size override, or an
	 * empty array meaning "no pre-made size applies — keep the existing behaviour".
	 *
	 * @param array  $options The shortcode view options.
	 * @param string $layout  Resolved layout preset.
	 *
	 * @return array
	 */
	public static function postify_premade_thumb_size($options, $layout)
	{
		// The table layout deliberately exposes no pre-made Thumbnail Size field (see the
		// `thumbnail_size` dependency in PostifyDisplay, which excludes table_layout) — its
		// thumbnail column is driven by the Content Fields sorter instead. Returning an empty
		// override keeps the table on the sorter's size rather than an unset, unsized value.
		if ('table_layout' === $layout) {
			return array();
		}

		if ('slider' === $layout) {
			$size   = isset($options['slider_thumbnail_size']) ? $options['slider_thumbnail_size'] : 'full';
			$custom = isset($options['slider_thumbnail_custom_size']) ? $options['slider_thumbnail_custom_size'] : array();
		} else {
			$size   = isset($options['thumbnail_size']) ? $options['thumbnail_size'] : 'custom';
			$custom = isset($options['thumbnail_custom_size']) ? $options['thumbnail_custom_size'] : array();
		}

		return array(
			'image_sizes' => $size,
			'width'       => isset($custom['top']) ? $custom['top'] : '',
			'height'      => isset($custom['right']) ? $custom['right'] : '',
			'crop'        => isset($custom['style']) ? $custom['style'] : '',
			'load_2x'     => isset($options['thumbnail_load_2x']) ? $options['thumbnail_load_2x'] : false,
		);
	}

	/**
	 * Thumb Sized function
	 *
	 * @param array   $event_thumb_setting Thumbnails options array.
	 * @param integer $slide_id The slide/post ID.
	 * @param string  $layout The resolved layout preset.
	 * @param array   $size_override Optional. Size settings to use instead of the ones in
	 *                $event_thumb_setting — see postify_premade_thumb_size(). Everything
	 *                else (thumbnail replacement, video/audio, placeholder fallback) is
	 *                unchanged. Defaults to null, which keeps the original behaviour.
	 *
	 * @return string
	 */
	public static function postify_sized_thumb($event_thumb_setting, $slide_id, $layout, $size_override = null)
	{
		$thumb_id                  = '';
		$image                     = '';
		$postify_thumb_src_replace     = isset($event_thumb_setting['postify_thumb_src_replace']) ? $event_thumb_setting['postify_thumb_src_replace'] : '';
		$event_featured_thumb_found = isset($event_thumb_setting['post_featured_thumb_found']) ? $event_thumb_setting['post_featured_thumb_found'] : 'no_featured_img_found';
		$show_2x_image             = isset($event_thumb_setting['load_2x_image']) ? $event_thumb_setting['load_2x_image'] : false;
		$image_resize_2x_url       = '';
		if ('even_featured_img_found' === $event_featured_thumb_found && is_array($postify_thumb_src_replace)) {
			$replace_thumb = self::postify_thumb_replace($event_thumb_setting, $slide_id);
			$thumb_id      = $replace_thumb['id'];
		} elseif (!has_post_thumbnail($slide_id) && 'no_featured_img_found' === $event_featured_thumb_found) {
			$replace_thumb = self::postify_thumb_replace($event_thumb_setting, $slide_id);
			$thumb_id      = $replace_thumb['id'];
		} else {
			if (has_post_thumbnail($slide_id)) {
				$thumb_id = get_post_thumbnail_id($slide_id);
			}
		}
		// Events with no featured image render no <img> at all by default. The bundled
		// placeholder is 600x450 (4:3) and can never be resized to the configured crop —
		// PostifyImageResizer::process() rejects anything outside wp-content/uploads —
		// so it rendered several times taller than real thumbnails. In a carousel the
		// .swiper-wrapper flex row takes the tallest slide, so one placeholder inflated
		// every slide and left a large empty area under the normal cards.
		// Return a URL from this filter to restore a placeholder.
		$placeholder_img = '';
		if (apply_filters('postify_show_no_thumb_placeholder', false)) {
			// Postify's own placeholder — not WooCommerce's product image, which is
			// what a blog post would otherwise borrow on a shop site.
			$placeholder_img = POSTIFY_DIR_URL . 'src/Frontend/assets/img/placeholder.png';
		}

		$placeholder_img = apply_filters('postify_no_thumb_placeholder', $placeholder_img);

		if (empty($thumb_id) && !empty($placeholder_img)) {
			$thumb_id = attachment_url_to_postid($placeholder_img);
		}
		if (is_array($size_override) && !empty($size_override)) {
			// Pre-made Templates supply their own size settings (see
			// postify_premade_thumb_size); they must never fall back to the Custom
			// template type's sorter values below.
			$image_sizes        = isset($size_override['image_sizes']) ? $size_override['image_sizes'] : 'custom';
			$event_image_width  = isset($size_override['width']) ? $size_override['width'] : '';
			$event_image_height = isset($size_override['height']) ? $size_override['height'] : '';
			$event_image_crop   = isset($size_override['crop']) ? $size_override['crop'] : '';
			$show_2x_image      = isset($size_override['load_2x']) ? $size_override['load_2x'] : false;
		} else {
			$image_sizes       = isset($event_thumb_setting['postify_thumb_sizes']) ? $event_thumb_setting['postify_thumb_sizes'] : 'custom';
			$event_image_width  = isset($event_thumb_setting['postify_image_crop_size']['top']) ? $event_thumb_setting['postify_image_crop_size']['top'] : '';
			$event_image_height = isset($event_thumb_setting['postify_image_crop_size']['right']) ? $event_thumb_setting['postify_image_crop_size']['right'] : '';
			$event_image_crop   = isset($event_thumb_setting['postify_image_crop_size']['style']) ? $event_thumb_setting['postify_image_crop_size']['style'] : '';
			if ($layout === 'slider') {
				$image_sizes       = isset($event_thumb_setting['postify_slider_thumb_sizes']) ? $event_thumb_setting['postify_slider_thumb_sizes'] : 'full';
				$event_image_width  = isset($event_thumb_setting['postify_slider_image_crop_size']['top']) ? $event_thumb_setting['postify_slider_image_crop_size']['top'] : '';
				$event_image_height = isset($event_thumb_setting['postify_slider_image_crop_size']['right']) ? $event_thumb_setting['postify_slider_image_crop_size']['right'] : '';
				$event_image_crop   = isset($event_thumb_setting['postify_slider_image_crop_size']['style']) ? $event_thumb_setting['postify_slider_image_crop_size']['style'] : '';
			}
		}
		$hard_crop = 'Hard-crop' === $event_image_crop ? true : false;
		if (!empty($thumb_id)) {
			$thumb_full_src    = wp_get_attachment_image_src($thumb_id, 'full');
			$thumb_full_src    = is_array($thumb_full_src) ? $thumb_full_src : array('', '', '');
			$image_src         = wp_get_attachment_image_src($thumb_id, $image_sizes);
			$image_src         = is_array($image_src) ? $image_src : array('', '', '');

			if (('custom' === $image_sizes) && (!empty($event_image_width) && $thumb_full_src[1] >= $event_image_width) && (!empty($event_image_height) && $thumb_full_src[2] >= $event_image_height)) {

				$image = self::postify_resize($thumb_full_src[0], $event_image_width, $event_image_height, $hard_crop);
				if ($show_2x_image && ($thumb_full_src[1] >= ($event_image_width * 2)) && $thumb_full_src[2] >= ($event_image_height * 2)) {
					$image_resize_2x_url = self::postify_resize($thumb_full_src[0], $event_image_width * 2, $event_image_height * 2, $hard_crop);
				} elseif ($show_2x_image && (($event_image_width * 2) === $thumb_full_src[1]) && ($event_image_height * 2) === $thumb_full_src[2]) {
					$image_resize_2x_url = $thumb_full_src[0];
				}
				$image_width  = $event_image_width;
				$image_height = $event_image_height;
			} else {
				$image        = !empty($image_src[0]) ? $image_src[0] : $placeholder_img;
				$image_width  = !empty($image_src[1]) ? $image_src[1] : 600;
				$image_height = !empty($image_src[2]) ? $image_src[2] : 450;
			}
		} else {
			$image        = $placeholder_img;
			$image_width  = $event_image_width;
			$image_height = $event_image_height;
		}
		$postify_image_attr = array(
			'src'        => $image,
			'2x_src'     => $image_resize_2x_url,
			'width'      => $image_width,
			'height'     => $image_height,
			'video'      => !empty($replace_thumb['video']) ? $replace_thumb['video'] : '',
			'audio'      => !empty($replace_thumb['audio']) ? $replace_thumb['audio'] : '',
			'aria_label' => !empty($replace_thumb['aria_label']) ? $replace_thumb['aria_label'] : 'feature_image',
		);

		return $postify_image_attr;
	}


	/**
	 * Thumb Sized function
	 *
	 * @param  array $options options array.
	 * @param  int   $slide_id post id.
	 * @param  bool  $is_attachment type attachment.
	 * @return array
	 */
	public static function postify_sized_popup_thumb($options, $slide_id, $is_attachment = false)
	{
		$thumb_id     = '';
		$image        = '';
		$image_height = '';
		$image_width  = '';
		if (has_post_thumbnail($slide_id)) {
			$thumb_id = get_post_thumbnail_id($slide_id);
		}
		if ($is_attachment) {
			$thumb_id = $slide_id;
		}
		if (!empty($thumb_id)) {
			$event_content_sorter = isset($options['event_content_sorter']) ? $options['event_content_sorter'] : array();
			$postify_event_thumb = isset($event_content_sorter['postify_event_thumb']) ? $event_content_sorter['postify_event_thumb'] : array();
			$image_sizes = isset($postify_event_thumb['postify_thumb_sizes']) ? $postify_event_thumb['postify_thumb_sizes'] : 'full';
			$event_image_width  = isset($postify_event_thumb['postify_image_crop_size']['top']) ? $postify_event_thumb['postify_image_crop_size']['top'] : '';
			$event_image_height = isset($postify_event_thumb['postify_image_crop_size']['right']) ? $postify_event_thumb['postify_image_crop_size']['right'] : '';
			$event_image_crop   = isset($postify_event_thumb['postify_image_crop_size']['style']) ? $postify_event_thumb['postify_image_crop_size']['style'] : '';
			$thumb_full_src    = wp_get_attachment_image_src($thumb_id, 'full');
			$thumb_full_src    = is_array($thumb_full_src) ? $thumb_full_src : array('', '', '');
			$image_src         = wp_get_attachment_image_src($thumb_id, $image_sizes);
			$image_src         = is_array($image_src) ? $image_src : array('', '', '');
			if (('custom' === $image_sizes) && (!empty($event_image_width) && $thumb_full_src[1] >= $event_image_width) && (!empty($event_image_height) && $thumb_full_src[2] >= $event_image_height)) {
				$hard_crop = 'Hard-crop' === $event_image_crop ? true : false;

				$image        = self::postify_resize($thumb_full_src[0], $event_image_width, $event_image_height, $hard_crop);
				$image_width  = $event_image_width;
				$image_height = $event_image_height;
			} else {
				$image        = !empty($image_src[0]) ? $image_src[0] : '';
				$image_width  = !empty($image_src[1]) ? $image_src[1] : 600;
				$image_height = !empty($image_src[2]) ? $image_src[2] : 450;
			}
		}
		return array(
			'src'    => $image,
			'width'  => $image_width,
			'height' => $image_height,
		);
	}
	/**
	 * Thumb Sized function
	 *
	 * @param array   $event_thumb_setting Thumbnails options array.
	 * @param integer $slide_id The slide/post ID.
	 *
	 * @return string
	 */
	public static function postify_thumb_replace($event_thumb_setting, $slide_id)
	{
		$postify_thumb_src_replace = isset($event_thumb_setting['postify_thumb_src_replace']) ? $event_thumb_setting['postify_thumb_src_replace'] : '';

		if (is_array($postify_thumb_src_replace)) {
			$image_src    = in_array('image', $postify_thumb_src_replace, true) ? true : false;
			$video_src    = in_array('video', $postify_thumb_src_replace, true) ? true : false;
			$audio_src    = in_array('audio', $postify_thumb_src_replace, true) ? true : false;
			$content_post = get_post($slide_id);
			$content      = $content_post->post_content;

			$test          = preg_match_all(
				'((https?|ftp|gopher|telnet|file|notes|ms-help):' .
					'((//)|(\\\\))+[\w\d:#@%/;$()~_?\+-=\\\.&]*)',
				$content,
				$matches,
				PREG_PATTERN_ORDER
			);
			$first_content = 'image';

			if (!empty($matches[0][0])) {
				if (strpos($matches[0][0], '.jpg') || strpos($matches[0][0], '.jpeg') || strpos($matches[0][0], '.gif') || strpos($matches[0][0], '.png') || strpos($matches[0][0], '.eps')) {
					$first_content = 'image';
				}
				if (strpos($matches[0][0], 'video') || strpos($matches[0][0], 'youtube') || strpos($matches[0][0], 'vimeo') || strpos($matches[0][0], '.mp4')) {
					$first_content = 'video';
				}
				if (strpos($matches[0][0], 'audio') || strpos($matches[0][0], 'soundcloud')) {
					$first_content = 'audio';
				}
			}
			$image_id = 'image' === $first_content ? self::postify_get_img_from_post($event_thumb_setting, $slide_id) : '';
			$is_video = 'video' === $first_content ? self::postify_get_video_from_post($slide_id) : '';
			$is_audio = 'audio' === $first_content ? self::postify_get_audios_from_post($slide_id) : '';

			if ($image_src && $video_src && $audio_src) {
				$thumb_id    = $image_id;
				$video_thumb = $is_video;
				$audio_thumb = $is_audio;
			}
			if ($image_src && $video_src) {
				$thumb_id    = $image_id;
				$video_thumb = $is_video;
			}
			if ($image_src && $audio_src) {
				$thumb_id    = $image_id;
				$audio_thumb = $is_audio;
			}
			if ($audio_src && $video_src) {
				$video_thumb = $is_video;
				$audio_thumb = $is_audio;
			}
			if ($image_src) {
				$thumb_id = self::postify_get_img_from_post($event_thumb_setting, $slide_id);
			}
			if ($video_src && (empty($matches[1][0]) || !$image_src)) {
				$video_thumb = self::postify_get_video_from_post($slide_id);
			}
			if ($audio_src && empty($video_thumb) && (empty($matches[1][0]) || !$image_src)) {
				$audio_thumb = self::postify_get_audios_from_post($slide_id);
			}
		}
		$postify_thumbs_replace_src = array(
			'id'         => !empty($thumb_id) ? $thumb_id : '',
			'video'      => !empty($video_thumb) ? $video_thumb : '',
			'audio'      => !empty($audio_thumb) ? $audio_thumb : '',
			'aria_label' => !empty($first_content) ? $first_content : '',
		);
		return $postify_thumbs_replace_src;
	}

	/**
	 * Get first image from post content
	 *
	 * @since 1.0
	 * @param array  $event_thumb_setting Thumbnails options array.
	 * @param  number $slide_id Event id.
	 * @return mixed
	 */
	public static function postify_get_img_from_post($event_thumb_setting, $slide_id)
	{
		$postify_thumb_src = isset($event_thumb_setting['postify_thumb_src']) ? $event_thumb_setting['postify_thumb_src'] : 'featured_image';
		$content_post  = get_post($slide_id);
		$content       = $content_post->post_content;
		$images        = preg_match_all('/<img[^>]* src=\"([^\"]*)\"[^>]*>/i', $content, $matches);
		if ($images) {
			$img_url  = 'last_img_content' === $postify_thumb_src ? array_values(array_slice($matches[1], -1)) : $matches[1][0];
			$thumb_id = self::postify_image_id_by_url($img_url, $slide_id);
		}
		if (!empty($thumb_id)) {
			return $thumb_id;
		}
	}

	/**
	 * Get first video from post content
	 *
	 * @since 1.0
	 * @param  number $slide_id Event id.
	 * @return mixed
	 */
	public static function postify_get_video_from_post($slide_id)
	{
		$event    = get_post($slide_id);
		self::$rendering_content++; // See $rendering_content: no view inside a view.
		try {
			$content = do_shortcode(apply_filters('the_content', $event->post_content)); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invokes a core / third-party hook, or a public hook kept unchanged for backward compatibility.
		} finally {
			self::$rendering_content--;
		}
		$embeds  = apply_filters('postify_get_post_video', get_media_embedded_in_content($content));

		if (empty($embeds)) {
			return '';
		}

		// check what is the first embed containg video tag, youtube or vimeo.
		foreach ($embeds as $embed) {
			if (strpos($embed, 'video') || strpos($embed, 'youtube') || strpos($embed, 'vimeo') || strpos($embed, '.mp4')) {
				return $embed;
			}
		}
	}

	/**
	 * Get audio files from post content
	 *
	 * @param  number $slide_id Event id.
	 * @return mixed          Iframe.
	 */
	public static function postify_get_audios_from_post($slide_id)
	{
		// For audio post type - grab.
		$event    = get_post($slide_id);
		self::$rendering_content++; // See $rendering_content: no view inside a view.
		try {
			$content = do_shortcode(apply_filters('postify_the_content', $event->post_content));
		} finally {
			self::$rendering_content--;
		}
		$embeds  = apply_filters('postify_get_post_audio', get_media_embedded_in_content($content));
		if (empty($embeds)) {
			return '';
		}

		// check what is the first embed containg video tag, youtube or vimeo.
		foreach ($embeds as $embed) {
			if (strpos($embed, 'audio') || strpos($embed, 'soundcloud')) {
				return $embed;
			}
		}
	}

	/**
	 * Estimated reading time of a post, in whole minutes (at least one).
	 *
	 * @param WP_Post $post The post.
	 * @return int
	 */
	public static function postify_reading_time($post)
	{
		$words = str_word_count(wp_strip_all_tags(strip_shortcodes((string) $post->post_content)));

		/**
		 * Filters the reading speed, in words per minute, used for Reading Time.
		 *
		 * @param int $wpm Words per minute. Default 200.
		 */
		$wpm = max(1, (int) apply_filters('postify_reading_words_per_minute', 200));

		return max(1, (int) ceil($words / $wpm));
	}

	/**
	 * Print the meta fields chosen for a post.
	 *
	 * @param object $event The post.
	 * @param array  $event_fildes_fields The meta fields to show, in order.
	 * @param string $event_meta_separator The separator printed between them.
	 * @return void
	 */
	public static function postify_get_event_fildes($event, $event_fildes_fields, $event_meta_separator)
	{
		$meta_wrapper_start_tag = apply_filters('postify_event_fildes_wrapper_start', '<span class="event_meta_wrapper">');
		$meta_wrapper_end_tag   = apply_filters('postify_event_fildes_wrapper_end', '</span>');
		echo wp_kses_post($meta_wrapper_start_tag);
		$allowed_html = array(
			'a'    => array(
				'href'  => array(),
				'title' => array(),
			),
			'i'    => array(
				'class' => array(),
				'id'    => array(),
			),
			'span' => array(
				'class' => array(),
				'id'    => array(),
			),
			'img'  => array(
				'src'    => array(),
				'srcset' => array(),
				'class'  => array(),
				'alt'    => array(),
				'width'  => array(),
				'height' => array(),
			),
		);
		// Views imported from Eventful name event fields; each shows its nearest post field.
		$legacy = array(
			'venue'      => 'author',
			'organizer'  => 'author',
			'event_time' => 'post_date',
			'price'      => 'comments',
		);

		$i = 0;
		foreach ((array) $event_fildes_fields as $each_meta) {
			$selected_meta = isset($each_meta['select_event_fildes']) ? $each_meta['select_event_fildes'] : '';
			$selected_meta = isset($legacy[$selected_meta]) ? $legacy[$selected_meta] : $selected_meta;
			$meta_icon     = !empty($each_meta['select_event_fildes_icon']) ? '<i class="' . esc_attr($each_meta['select_event_fildes_icon']) . '"></i>' : '';
			$meta_tag_start = apply_filters('postify_event_fildes_html_tag_start', '<span class="event_meta_address">');
			$meta_tag_end   = apply_filters('postify_event_fildes_html_tag_end', '</span>');
			$html           = '';

			switch ($selected_meta) {
				case 'author':
					$author_id = (int) $event->post_author;
					$name      = get_the_author_meta('display_name', $author_id);
					if ('' !== (string) $name) {
						$icon = !empty($each_meta['meta_author_avatar'])
							? get_avatar($author_id, 24, '', $name, array('class' => 'postify-author-avatar'))
							: $meta_icon;
						$html = $icon . '<a href="' . esc_url(get_author_posts_url($author_id)) . '">' . esc_html($name) . '</a>';
					}
					break;

				case 'post_date':
					$date_type     = isset($each_meta['event_meta_fildes_date_type']) ? $each_meta['event_meta_fildes_date_type'] : 'published';
					$format_option = isset($each_meta['event_meta_fildes_date_format']) ? $each_meta['event_meta_fildes_date_format'] : 'default';
					$format        = 'custom' === $format_option
						? (isset($each_meta['event_meta_fildes_custom_date_format']) ? $each_meta['event_meta_fildes_custom_date_format'] : '')
						: $format_option;
					// Event formats carry a time; a view imported from Eventful keeps working.
					$format = self::postify_date_format($format);

					if ('time_ago' === $date_type) {
						$date_text = sprintf(
							/* translators: %s: human-readable time difference, e.g. "3 days". */
							__('%s ago', 'postify'),
							human_time_diff((int) get_post_time('U', true, $event), time())
						);
						$datetime  = get_the_date('c', $event);
					} elseif ('modified' === $date_type) {
						$date_text = get_the_modified_date($format, $event);
						$datetime  = get_the_modified_date('c', $event);
					} else {
						$date_text = get_the_date($format, $event);
						$datetime  = get_the_date('c', $event);
					}
					$html = $meta_icon . '<time class="entry-date published updated" datetime="' . esc_attr($datetime) . '">' . esc_html($date_text) . '</time>';
					break;

				case 'taxonomy':
					$taxonomy = isset($each_meta['postify_meta_select_taxonomy']) ? $each_meta['postify_meta_select_taxonomy'] : 'category';
					$taxonomy = self::postify_display_taxonomy($event, $taxonomy);
					$terms    = $taxonomy ? get_the_terms($event->ID, $taxonomy) : false;

					if (!empty($terms) && !is_wp_error($terms)) {
						$term_links = array();
						foreach ($terms as $term) {
							$term_link = get_term_link($term);
							if (!is_wp_error($term_link)) {
								$term_links[] = '<a href="' . esc_url($term_link) . '">' . esc_html($term->name) . '</a>';
							}
						}
						if ($term_links) {
							$html = $meta_icon . implode(', ', $term_links);
						}
					}
					break;

				case 'comments':
					$count = self::postify_comment_count($event);
					if ('' !== $count) {
						$label = sprintf(
							/* translators: %s: number of comments. */
							_n('%s Comment', '%s Comments', (int) $count, 'postify'),
							number_format_i18n((int) $count)
						);
						$html = $meta_icon . '<a href="' . esc_url(get_comments_link($event->ID)) . '">' . esc_html($label) . '</a>';
					}
					break;

				case 'reading_time':
					$minutes = self::postify_reading_time($event);
					$html    = $meta_icon . '<span>' . esc_html(
						sprintf(
							/* translators: %s: number of minutes. */
							_n('%s min read', '%s min read', $minutes, 'postify'),
							number_format_i18n($minutes)
						)
					) . '</span>';
					break;
			}

			if ('' === $html) {
				continue;
			}
			if (0 < $i) {
				echo wp_kses_post($event_meta_separator);
			}
			echo wp_kses_post($meta_tag_start) . wp_kses($html, $allowed_html) . wp_kses_post($meta_tag_end);
			++$i;
		}
		echo wp_kses_post($meta_wrapper_end_tag);
	}

	/**
	 * Maximum pages.
	 *
	 * @param int $total_post Number of total posts.
	 * @param int $event_per_page Events per page.
	 *
	 * @return void
	 */
	public static function postify_max_pages($total_post, $event_per_page)
	{
		if (!$total_post) {
			return;
		}
		$max_num_pages = ceil($total_post / $event_per_page);
		return (int) $max_num_pages;
	}

	/**
	 * Event per page.
	 *
	 * @param int $limit Event Limit.
	 * @param int $event_per_page post per page.
	 * @param int $page paged number.
	 *
	 * @return int
	 */
	public static function postify_post_per_page($limit, $event_per_page, $page)
	{
		$limit               = (empty($limit) || '-1' === $limit) ? 10000000 : $limit;
		$offset              = (int) $event_per_page * ($page - 1);
		$final_post_per_page = $event_per_page;
		if (intval($event_per_page) > $limit - $offset) {
			$final_post_per_page = $limit - $offset;
		}
		return $final_post_per_page;
	}

	/**
	 * Pagination last page post
	 *
	 * @param [type] $limit total post limit.
	 * @param [type] $event_per_page post per page.
	 * @param [type] $total_page last post page.
	 *
	 * @return int.
	 */
	public static function postify_last_page_post($limit, $event_per_page, $total_page)
	{
		$limit              = (empty($limit) || '-1' === $limit) ? 10000000 : $limit;
		$offset             = $event_per_page * ($total_page - 1);
		$postify_last_page_post = $limit - $offset;
		return $postify_last_page_post;
	}

	/**
	 * Get view option from view ID
	 *
	 * @param string $postify_gl_id ID of custom field.
	 *
	 * @return array
	 */
	public static function view_options($postify_gl_id)
	{
		if (!$postify_gl_id) {
			return;
		}
		$view_options = get_post_meta($postify_gl_id, 'ta_postify_view_options', true);
		return $view_options;
	}

	/**
	 * Get value of a setting from global settings array
	 *
	 * @param string     $field        The full name of setting to get value.
	 * @param array      $array_to_get Array to get values of wanted setting.
	 * @param mixed|null $assign       The value to assign if setting is not found.
	 */
	public static function postify_metabox_value($field, $array_to_get = null, $assign = null)
	{
		global $postify_gl_id;
		if (empty($array_to_get)) {
			$array_to_get = self::view_options($postify_gl_id);
		}
		return isset($array_to_get[$field]) ? $array_to_get[$field] : $assign;
	}

	/**
	 * The layout presets Postify renders, in the order the editor offers them.
	 *
	 * @return string[]
	 */
	public static function postify_layout_presets()
	{
		return array('carousel_layout', 'slider', 'grid_layout', 'minimal_list', 'timeline', 'masonry_layout');
	}

	/**
	 * Resolve a stored layout preset into the (layout_preset, carousel_style) pair Postify renders.
	 *
	 * Two kinds of stored value need translating:
	 *
	 * - The single-value carousel modes `ticker`, `center` and `multi-rows`,
	 *   which name a carousel style rather than a layout.
	 * - Any preset that is not one of the six Postify offers — the List,
	 *   Table, Accordion and Calendar layouts of a view imported from Eventful,
	 *   for instance. These render as Grid, which shows every content field
	 *   those layouts did. The stored value is left as it is, so nothing is
	 *   lost if the layout returns.
	 *
	 * @param array $options The ta_postify_view_options array (or any array with the keys).
	 * @return array{0:string,1:string} [layout_preset, carousel_style]
	 */
	public static function postify_resolve_layout($options)
	{
		$layout_preset  = isset($options['postify_layout_preset']) && is_string($options['postify_layout_preset']) ? $options['postify_layout_preset'] : 'carousel_layout';
		$carousel_style = isset($options['carousel_style']) && is_string($options['carousel_style']) ? $options['carousel_style'] : 'standard';

		$legacy_map = array(
			'ticker'     => 'ticker',
			'center'     => 'center',
			'multi-rows' => 'multi_row',
		);

		if (isset($legacy_map[$layout_preset])) {
			$carousel_style = $legacy_map[$layout_preset];
			$layout_preset  = 'carousel_layout';
		} elseif (!in_array($layout_preset, self::postify_layout_presets(), true)) {
			$layout_preset = 'grid_layout';
		}

		if (!in_array($carousel_style, array('standard', 'ticker', 'center', 'multi_row'), true)) {
			$carousel_style = 'standard';
		}

		return array($layout_preset, $carousel_style);
	}

	/**
	 * Convert the slug text to a name.
	 *
	 * @param string $slug The slug string.
	 * @return string
	 */
	public static function slug_string_to_name($slug)
	{
		$slug = preg_replace('/[_\-]+/', ' ', $slug);

		return ucwords($slug);
	}

	/**
	 * Custom Template locator .
	 *
	 * @param  mixed $template_name template name .
	 * @param  mixed $template_path template path .
	 * @param  mixed $default_path default path .
	 * @return string
	 */
	public static function postify_locate_template($template_name, $template_path = '', $default_path = '')
	{
		if (!$template_path) {
			$template_path = 'postify/templates';
		}

		if (!$default_path) {
			$default_path = POSTIFY_PATH . '/src/Frontend/templates/';
		}
		$template = locate_template(trailingslashit($template_path) . $template_name);
		// Get default template.
		if (!$template) {
			$template = $default_path . $template_name;
		}
		// Return what we found.
		return $template;
	}

	/**
	 * Show out from ACF
	 *
	 * @param object $field_object The field object.
	 * @return mixed
	 */
	public static function show_acf_output($field_object)
	{
		if (! $field_object) {
			return '';
		}

		$value = $field_object['value'];
		$type  = $field_object['type'];

		if ('true_false' !== $type && empty($value)) {
			return '';
		}

		$separator = ',';
		switch ($type) {
			case 'select':
			case 'checkbox':
			case 'radio':
				$result = array();
				foreach ((array) $value as $key) {
					$result[] = isset($field_object['choices'][$key]) ? $field_object['choices'][$key] : '';
				}
				$value = implode($separator, $result);
				break;
			case 'true_false':
				$value = $value ? __('Yes', 'postify') : __('No', 'postify');
				break;
			case 'date_picker':
				if (isset($field_object['date_format'], $field_object['display_format'])) {
					$date = \DateTime::createFromFormat(self::date_js_to_php($field_object['date_format']), $value);
					// Show date with 'display_format'.
					if ($date) {
						$value = $date->format(self::date_js_to_php($field_object['display_format']));
					}
				}
				break;
			case 'color_picker':
				$value = sprintf('<div class="%1$s" style="height:%2$s;width:%2$s;background:%3$s;"></div>', 'sp-pcp-cf-color', '25px', $value);
				break;
			case 'page_link':
				$value = sprintf('<a href="%s" target="_blank">%s</a>', esc_url($value), __('Click here', 'postify'));
				break;
			case 'post_object':
				if (! is_array($value)) {
					$value = array($value);
				}

				$result = array();
				foreach ($value as $post_object) {
					$output   = sprintf('<a href="%s" target="_blank">%s</a>', get_permalink($post_object->ID), get_the_post_thumbnail($post_object->ID) . get_the_title($post_object->ID));
					$result[] = apply_filters('sp_pcp_acf_post_object_output', $output, $post_object); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Invokes a core / third-party hook, or a public hook kept unchanged for backward compatibility.
				}
				$value = implode($separator, $result);
				break;

			// Custom output from file.
			case 'image':
			case 'file':
			case 'relationship':
			case 'taxonomy':
				break;
		}

		return $value;
	}

	/**
	 * Convert date JS to PHP
	 *
	 * @param string $date Date.
	 * @return string
	 */
	private static function date_js_to_php($date)
	{
		return str_replace(array('yy', 'mm', 'dd'), array('Y', 'm', 'd'), $date);
	}

	/**
	 * The capability needed to manage Postify: its admin screens, REST routes,
	 * the admin preview, and the `postify_view` post type.
	 *
	 * Filter it to hand Postify to another role, for example Editors:
	 *
	 *     add_filter( 'postify_dashboard_capability', fn() => 'edit_pages' );
	 *
	 * Add the filter before `init` (a theme's functions.php or a plugin's main
	 * file): the post type copies the value when it registers on `init`.
	 * Saving Custom JavaScript still needs `unfiltered_html`.
	 *
	 * @return string
	 */
	public static function postify_dashboard_capability()
	{
		return apply_filters('postify_dashboard_capability', 'manage_options');
	}

	/**
	 * Reject an AJAX request that failed verification.
	 *
	 * @since 4.0.0
	 * @param string $message Reason to return to the caller.
	 * @return void
	 */
	public static function postify_ajax_denied($message = '')
	{
		if ('' === $message) {
			$message = esc_html__('Your session has expired. Please reload the page and try again.', 'postify');
		}

		wp_send_json_error(array('message' => $message), 403);
	}

	/**
	 * Check a front-end AJAX request (filters, search, sorting, pagination,
	 * load more, popup) and settle whose eyes it is answered for.
	 *
	 * These requests only read: a layout's posts, a pagination bar, one post in
	 * a popup. A valid `postify_nonce` proves the request came from a page this
	 * user loaded, so it is answered for them (a logged-in user's private posts
	 * included). A missing or expired one is common and harmless: a page cache
	 * serves the same HTML, nonce and all, for longer than a nonce lives (12–24
	 * hours), and every logged-out visitor shares one nonce anyway. Rejecting
	 * those left every filter and button on a cached page dead. So the request
	 * is answered as for a logged-out visitor instead, which can never show
	 * more than the public page already does.
	 *
	 * @return void
	 */
	public static function postify_verify_public_ajax()
	{
		if (check_ajax_referer('postify_nonce', 'nonce', false)) {
			return;
		}
		if (is_user_logged_in()) {
			wp_set_current_user(0);
		}
	}

	/**
	 * The layout ID a public AJAX request names, with a virtual view's settings
	 * made readable (see PostifyVirtualViews) — an Elementor widget, say.
	 *
	 * Call after postify_verify_public_ajax(), so a virtual view is resolved
	 * for the user the request is answered as.
	 *
	 * @param string $key The POST field holding the ID.
	 * @return int|string The ID, or '' when the request has none.
	 */
	public static function postify_request_view_id($key = 'id')
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by postify_verify_public_ajax() first.
		if (!isset($_POST[$key])) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- As above.
		$id = absint(wp_unslash($_POST[$key]));
		PostifyVirtualViews::resolve($id);
		return $id;
	}

	/**
	 * The post a public popup request asks for, if the visitor may see it.
	 *
	 * @param int    $event_id  The requested post ID.
	 * @param string $post_type The post type the layout shows.
	 * @return \WP_Post|null The post, or null when it is missing or not viewable.
	 */
	public static function postify_viewable_event($event_id, $post_type = 'post')
	{
		$event = $event_id ? get_post($event_id) : null;
		if (!$event || !$post_type || $post_type !== $event->post_type) {
			return null;
		}
		if (!is_post_publicly_viewable($event) && !current_user_can('read_post', $event->ID)) {
			return null;
		}
		if (post_password_required($event)) {
			return null;
		}

		return $event;
	}

	/**
	 * Verify the caller may manage Postify views.
	 *
	 * The admin AJAX endpoints rebuild a layout from settings supplied in the
	 * request, so a valid nonce is not enough on its own. Call this straight after
	 * the nonce check in each of those handlers.
	 *
	 * @since 4.0.0
	 * @return void
	 */
	public static function postify_verify_admin_capability()
	{
		if (! current_user_can(self::postify_dashboard_capability())) {
			self::postify_ajax_denied(esc_html__('You are not allowed to do this.', 'postify'));
		}
	}

	/**
	 * Sanitize the selected filter term list sent with an AJAX request.
	 *
	 * The payload is an array of array( 'taxonomy' => string, 'term_id' => string|array ),
	 * and it feeds straight into the tax/meta query, so every leaf is sanitized here
	 * rather than relying on the query builder further down.
	 *
	 * @since 4.0.0
	 * @param mixed $raw Unslashed value straight off the request.
	 * @return array
	 */
	public static function postify_sanitize_term_list($raw)
	{
		if (! is_array($raw)) {
			return array();
		}

		$clean = array();

		foreach ($raw as $key => $tax_type) {
			if (! is_array($tax_type) || ! isset($tax_type['taxonomy'], $tax_type['term_id'])) {
				continue;
			}

			// term_id arrives either as a comma separated string or as an array,
			// depending on the filter style; both shapes are kept intact.
			$term_id = is_array($tax_type['term_id'])
				? array_map('sanitize_text_field', $tax_type['term_id'])
				: sanitize_text_field($tax_type['term_id']);

			$clean[$key] = array(
				'taxonomy' => sanitize_text_field($tax_type['taxonomy']),
				'term_id'  => $term_id,
			);
		}

		return $clean;
	}

	/**
	 * Allowed HTML for the live filter bar markup.
	 *
	 * Shared by the template and by the AJAX response so both paths sanitize the
	 * same way. The AJAX path used to `echo $output` raw, which turned a filter
	 * label supplied in the request into stored/reflected HTML.
	 *
	 * @since 4.0.0
	 * @return array
	 */
	public static function postify_filter_bar_allowed_tags()
	{
		return array(
			'form'   => array('class' => array(), 'style' => array(), 'data-taxonomy' => array(), 'role' => array(), 'aria-label' => array()),
			'div'    => array('class' => array(), 'style' => array(), 'data-taxonomy' => array(), 'role' => array()),
			'i'      => array('class' => array(), 'aria-hidden' => array()),
			'p'      => array('class' => array()),
			'label'  => array('class' => array(), 'for' => array()),
			'span'   => array('class' => array()),
			'select' => array('id' => array(), 'class' => array(), 'data-taxonomy' => array(), 'aria-label' => array()),
			'option' => array('value' => array(), 'selected' => array(), 'hidden' => array(), 'data-taxonomy' => array()),
			'input'  => array(
				'id'            => array(),
				'class'         => array(),
				'type'          => array(),
				'name'          => array(),
				'value'         => array(),
				'checked'       => array(),
				'data-taxonomy' => array(),
				'placeholder'   => array(),
				'aria-label'    => array(),
			),
		);
	}

	/**
	 * This is just a tiny wrapper function for the class above so that there is no
	 * need to change any code in your own WP themes. Usage is still the same :)
	 *
	 * @param  mixed $url image url.
	 * @param  mixed $width image width.
	 * @param  mixed $height height.
	 * @param  mixed $crop crop.
	 * @param  mixed $single single.
	 * @param  mixed $upscale upscale.
	 * @return statement
	 */
	public static function postify_resize($url, $width = null, $height = null, $crop = null, $single = true, $upscale = false)
	{
		// Jetpack Site Accelerator (Photon, on by default on WordPress.com) rewrites
		// attachment URLs on the frontend to https://i0.wp.com/{host}/{path}?{args}.
		// Map them back to the local uploads URL first, otherwise they are treated as
		// remote images below and the resizer can't find the file.
		if (preg_match('#^(?:https?:)?//i[0-9]\.wp\.com/([^?]+)#i', $url, $photon)) {
			$url = set_url_scheme('http://' . $photon[1]);
		}

		if (filter_var($url, FILTER_VALIDATE_URL) && strpos($url, home_url()) === false) {

			$upload_dir = wp_upload_dir();
			$temp_file  = download_url($url);

			if (is_wp_error($temp_file)) {
				return $url; // fallback
			}

			// filename generate
			$file_array = array();
			$file_array['name']     = basename($url);
			$file_array['tmp_name'] = $temp_file;

			// move to uploads
			$attachment_id = media_handle_sideload($file_array, 0);

			if (is_wp_error($attachment_id)) {
				wp_delete_file($temp_file);
				return $url;
			}

			// now get local URL
			$url = wp_get_attachment_url($attachment_id);
		}

		$postify_resize = PostifyImageResizer::getInstance();
		$resized             = $postify_resize->process($url, $width, $height, $crop, $single, $upscale);

		// The resizer returns false when it can't resize (e.g. a CDN URL it can't map back
		// to uploads), which printed as src="". Fall back to the original image instead.
		if (false === $resized && $single) {
			return $url;
		}
		return $resized;
	}
	/**
	 * The schema.org type for one item of a layout's ItemList: BlogPosting for
	 * posts, WebPage for pages, CreativeWork for anything else. Typed schemas
	 * such as Product need fields Postify does not have (price, availability),
	 * so they are left to the plugin that owns the post type.
	 *
	 * @param \WP_Post $post The item.
	 * @return string
	 */
	public static function postify_schema_type($post)
	{
		$types = array('post' => 'BlogPosting', 'page' => 'WebPage');
		$type  = isset($types[$post->post_type]) ? $types[$post->post_type] : 'CreativeWork';
		if ('product' === $post->post_type && function_exists('wc_get_product') && wc_get_product($post)) {
			$type = 'Product';
		} elseif ('tribe_events' === $post->post_type && function_exists('tribe_get_start_date') && tribe_get_start_date($post, false, 'c')) {
			$type = 'Event';
		}

		/**
		 * Filters the schema.org type of an item in a layout's ItemList.
		 *
		 * @param string   $type The type.
		 * @param \WP_Post $post The item.
		 */
		return (string) apply_filters('postify_schema_type', $type, $post);
	}

	/**
	 * A WooCommerce product as a schema.org Product with its offer.
	 *
	 * @param \WP_Post   $post      The product.
	 * @param string     $url       Its link.
	 * @param array|bool $thumb_src Its image.
	 * @return array
	 */
	public static function postify_product_schema($post, $url, $thumb_src)
	{
		$product = wc_get_product($post);
		$data    = array(
			'@type'       => 'Product',
			'name'        => wp_strip_all_tags($product->get_name()),
			'description' => wp_strip_all_tags($product->get_short_description() ? $product->get_short_description() : get_the_excerpt($post)),
			'url'         => $url,
			'image'       => !empty($thumb_src[0]) ? array($thumb_src[0]) : null,
			'sku'         => $product->get_sku(),
		);
		$price = $product->get_price();
		if ('' !== (string) $price) {
			$data['offers'] = array(
				'@type'         => 'Offer',
				'price'         => wc_format_decimal($price, wc_get_price_decimals()),
				'priceCurrency' => get_woocommerce_currency(),
				'availability'  => 'https://schema.org/' . ($product->is_in_stock() ? 'InStock' : 'OutOfStock'),
				'url'           => $url,
			);
		}
		if ($product->get_review_count() > 0 && $product->get_average_rating() > 0) {
			$data['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => (float) $product->get_average_rating(),
				'reviewCount' => (int) $product->get_review_count(),
			);
		}
		return array_filter($data);
	}

	/**
	 * An event of The Events Calendar as a schema.org Event.
	 *
	 * @param \WP_Post   $post      The event.
	 * @param string     $url       Its link.
	 * @param array|bool $thumb_src Its image.
	 * @return array
	 */
	public static function postify_event_schema($post, $url, $thumb_src)
	{
		$data = array(
			'@type'       => 'Event',
			'name'        => wp_strip_all_tags(get_the_title($post)),
			'description' => wp_strip_all_tags(get_the_excerpt($post)),
			'url'         => $url,
			'image'       => !empty($thumb_src[0]) ? array($thumb_src[0]) : null,
			'startDate'   => tribe_get_start_date($post, false, 'c'),
			'endDate'     => function_exists('tribe_get_end_date') ? tribe_get_end_date($post, false, 'c') : null,
			'eventStatus' => 'https://schema.org/EventScheduled',
		);
		$venue = function_exists('tribe_get_venue') ? wp_strip_all_tags((string) tribe_get_venue($post->ID)) : '';
		if ('' !== $venue) {
			$address = function_exists('tribe_get_full_address') ? wp_strip_all_tags((string) tribe_get_full_address($post->ID)) : '';
			$data['location'] = array_filter(array(
				'@type'   => 'Place',
				'name'    => $venue,
				'address' => '' !== trim($address) ? preg_replace('/\s+/', ' ', trim($address)) : $venue,
			));
		} else {
			$data['location'] = array(
				'@type' => 'VirtualLocation',
				'url'   => $url,
			);
		}
		return array_filter($data);
	}

	/**
	 * Print the view's posts as schema.org structured data.
	 *
	 * One ItemList of BlogPosting entries, so search engines read the view as
	 * the list of articles it is rather than as unrelated fragments.
	 *
	 * @param WP_Post[] $postify_query The posts shown.
	 * @param array     $options       The view's options.
	 * @return void
	 */
	public static function postify_seo_schema_script($postify_query, $options)
	{
		$seo_schema = isset($options['seo_schema']) ? $options['seo_schema'] : true;
		// Settings › Advanced › Schema Markup turns it off for every layout.
		$settings = get_option('ta_postify_options');
		if (is_array($settings) && isset($settings['schema_markup']) && empty($settings['schema_markup'])) {
			$seo_schema = false;
		}
		if (!$seo_schema || empty($postify_query)) {
			return;
		}

		$publisher = array(
			'@type' => 'Organization',
			'name'  => get_bloginfo('name'),
			'url'   => home_url('/'),
		);
		$logo_id = (int) get_theme_mod('custom_logo');
		$logo    = $logo_id ? wp_get_attachment_image_src($logo_id, 'full') : false;
		if ($logo) {
			$publisher['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo[0],
			);
		}

		$items    = array();
		$position = 0;
		foreach ($postify_query as $event) {
			if (!$event instanceof \WP_Post) {
				continue;
			}
			$thumb_src = wp_get_attachment_image_src(get_post_thumbnail_id($event->ID), 'full');
			// A type with no page of its own (testimonials, team) has no URL to give.
			$url       = is_post_type_viewable($event->post_type) ? get_permalink($event) : null;
			$author    = get_the_author_meta('display_name', (int) $event->post_author);

			$type = self::postify_schema_type($event);
			if ('Product' === $type || 'Event' === $type) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => ++$position,
					'item'     => 'Product' === $type ? self::postify_product_schema($event, $url, $thumb_src) : self::postify_event_schema($event, $url, $thumb_src),
				);
				continue;
			}

			$article = array_filter(array(
				'@type'            => $type,
				'headline'         => wp_strip_all_tags(get_the_title($event)),
				'description'      => wp_strip_all_tags(get_the_excerpt($event)),
				'url'              => $url,
				'mainEntityOfPage' => $url,
				'datePublished'    => get_the_date('c', $event),
				'dateModified'     => get_the_modified_date('c', $event),
				'image'            => !empty($thumb_src[0]) ? array($thumb_src[0]) : null,
				'author'           => '' !== (string) $author ? array(
					'@type' => 'Person',
					'name'  => $author,
					'url'   => get_author_posts_url((int) $event->post_author),
				) : null,
				'publisher'        => $publisher,
			));

			$items[] = array(
				'@type'    => 'ListItem',
				'position' => ++$position,
				'item'     => $article,
			);
		}

		if (empty($items)) {
			return;
		}

		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'ItemList',
			'itemListElement' => $items,
		);

		echo '<script type="application/ld+json">'
			. wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
			. '</script>';
	}

	/**
	 * Print one of the meta badges a pre-made template lays over the thumbnail.
	 *
	 * @param WP_Post $event    The post.
	 * @param string  $type     taxonomy | date | author | social_media. `venue` and
	 *                          `organizer` (stored by views imported from Eventful)
	 *                          print the author.
	 * @param string  $position Corner class, e.g. top_left.
	 * @param string  $taxonomy Taxonomy for the taxonomy badge.
	 * @return void
	 */
	public static function postify_thumb_meta(
		$event,
		$type,
		$position,
		$taxonomy = '',
		$side = '',
		$background_color = '',
		$background_gradient_color = '',
		$background_gradient_direction = '',
		$gradient = false,
		$theme_style = '',
		$options = ''
	) {
		// Pre-made templates show no author. A view imported from Eventful may
		// still ask for its venue or organizer badge; it is left out.
		if (in_array($type, array('venue', 'organizer', 'author'), true)) {
			return;
		}
		// No date badge on a product or a portfolio item (see PostifyPostKinds::rules()).
		if ('date' === $type && '' === PostifyPostKinds::card_rules($event)['date']) {
			return;
		}
		if ('taxonomy' === $type) {
			$taxonomy = self::postify_display_taxonomy($event, in_array($taxonomy, array('category', 'post_tag'), true) ? $taxonomy : 'category');
			if ('' === $taxonomy) {
				return;
			}
		}

		// Gradient styles
		$gradient_style = '';
		if ($gradient) {
			$gradient_style = '--gradient_bg_start: ' . esc_attr($background_color) . ';  --gradient_bg_end: ' . esc_attr($background_gradient_color) . '; --gradient_direction: ' . esc_attr($background_gradient_direction) . ';';
		}

		// Base icon markup
		$icon = '';
		if ($type === 'taxonomy') {
			$icon = 'post_tag' === $taxonomy ? '<i class="icofont-tags"></i>' : '<i class="icofont-ui-folder"></i>';
		} elseif ($type === 'date') {
			$icon = '<i class="icofont-clock-time"></i>';
		} elseif ($type === 'author') {
			$icon = '<i class="icofont-user-alt-3"></i>';
		} elseif ($type === 'social_media') {
			$icon = '<i class="icofont-ui-social-link"></i>';
		}

		$content = '';

		if ($type === 'taxonomy') {
			$terms = get_the_terms($event->ID, $taxonomy);

			if (!empty($terms) && !is_wp_error($terms)) {
				$first = reset($terms);
				$link  = get_term_link($first);

				if ($first && !is_wp_error($link)) {
					$content = '<a href="' . esc_url($link) . '"><span class="meta_wrapper">' .
						$icon . esc_html($first->name) .
						'</span></a>';
				}
			}
		} elseif ($type === 'date') {
			// An event's badge shows when it happens, not when it was published.
			$start = 'event' === PostifyPostKinds::kind($event->post_type) ? PostifyPostKinds::event_start($event) : null;
			if ($theme_style === 'theme-two') {
				$meta_date_format   = PostifyFunctions::postify_metabox_value('event_thumb_meta_date_format', $options);
				$custom_date_format = PostifyFunctions::postify_metabox_value('event_thumb_meta_custom_date_format', $options);
				$format             = 'custom' === $meta_date_format ? $custom_date_format : $meta_date_format;
				$event_date         = $start ? date_i18n(self::postify_date_format($format), $start['time']) : get_the_date(self::postify_date_format($format), $event);

				$content = '<span class="meta_wrapper">' . $icon . '
	            <span class="date">' . esc_html($event_date) . '</span></span>
	        ';
			} else {
				$content = '<span class="meta_wrapper">
				<span class="day">' . esc_html($start ? date_i18n('d', $start['time']) : get_the_date('d', $event)) . '</span><br>
				<span class="month">' . esc_html($start ? date_i18n('M', $start['time']) : get_the_date('M', $event)) . '</span>
				</span>';
			}
		} elseif ($type === 'author') {
			$content = '<a href="' . esc_url(get_author_posts_url((int) $event->post_author)) . '"><span class="meta_wrapper">' . $icon . esc_html(get_the_author_meta('display_name', (int) $event->post_author)) . '</span></a>';
		} elseif ($type === 'social_media') {
			$permalink = esc_url(get_permalink($event));
			$title     = esc_attr(get_the_title($event));
			$content = '<div class="social_media_wrapper">
							<div class="meta_wrapper">' . $icon . '</div>
							<ul class="social_media">
								<li><a href="https://www.facebook.com/sharer/sharer.php?u=' . $permalink . '" target="_blank" rel="nofollow noopener" title="' . esc_attr__('Facebook', 'postify') . '" onclick="window.open(this.href, \'facebook-share\', \'width=450,height=300,left=\'+(screen.availWidth/2-225)+\',top=\'+(screen.availHeight/2-150)); return false;"> <i  class="icofont-facebook"></i></a></li>
								<li> <a href="https://twitter.com/share?url=' . $permalink . '&text=' . $title . '" target="_blank" rel="nofollow noopener" title="' . esc_attr__('Twitter', 'postify') . '" onclick="window.open(this.href, \'twitter-share\', \'width=450,height=300,left=\'+(screen.availWidth/2-225)+\',top=\'+(screen.availHeight/2-150)); return false;"> <i class="icofont-twitter"></i> </a></li>
								<li><a href="https://www.linkedin.com/shareArticle?mini=true&url=' . $permalink . '" target="_blank" rel="nofollow noopener" title="' . esc_attr__('LinkedIn', 'postify') . '" onclick="window.open(this.href, \'linkedin-share\', \'width=550,height=400,left=\'+(screen.availWidth/2-275)+\',top=\'+(screen.availHeight/2-200)); return false;"><i class="icofont-linkedin"></i></a></li>
								<li><a href="mailto:?subject=' . rawurlencode($title) . '&body=' . rawurlencode($permalink) . '" title="' . esc_attr__('Email', 'postify') . '"><i class="icofont-envelope"></i></a></li>
								<li><a href="https://api.whatsapp.com/send?text=' . rawurlencode($title . ' ' . $permalink) . '" target="_blank" rel="nofollow noopener" title="' . esc_attr__('WhatsApp', 'postify') . '" onclick="window.open(this.href, \'whatsapp-share\', \'width=450,height=300,left=\'+(screen.availWidth/2-225)+\',top=\'+(screen.availHeight/2-150)); return false;"><i class="icofont-whatsapp"></i></a></li>
							</ul>
						</div>';
		}
		?>
		<div class="postify__item__thumb_meta <?php echo esc_attr($position . ' ' . $side . ' ' . $type); ?>"
			style="<?php echo wp_kses_post($gradient_style); ?>">
			<?php if (!empty($content)) : ?>
				<?php echo wp_kses_post($content); ?>
			<?php endif; ?>
		</div>
<?php
	}

	/**
	 * Print the post's category: the first one, or every one linked. Post
	 * types without Categories use their primary taxonomy instead.
	 *
	 * @param WP_Post $event The post.
	 * @param bool    $all   Whether to print every category.
	 * @return void
	 */
	public static function category($event, $all = false)
	{
		$taxonomy = self::postify_primary_taxonomy($event->post_type);
		$terms    = $taxonomy ? get_the_terms($event->ID, $taxonomy) : false;

		if (empty($terms) || is_wp_error($terms)) {
			return;
		}

		if ($all) {
			$term_links = array();

			foreach ($terms as $term) {
				$term_link = get_term_link($term);

				if (!is_wp_error($term_link)) {
					$term_links[] = '<a href="' . esc_url($term_link) . '">' . esc_html($term->name) . '</a>';
				}
			}

			echo wp_kses_post(implode(', ', $term_links));
			return;
		}

		$first = reset($terms);
		$link  = get_term_link($first);

		if ($first && !is_wp_error($link)) {
			echo '<a class="event_category" href="' . esc_url($link) . '">' . esc_html($first->name) . '</a>';
		}
	}

	/**
	 * Print the post's published date, the way the pre-made templates show it.
	 *
	 * @param WP_Post $event The post.
	 * @return void
	 */
	public static function date($event)
	{
		echo '<span class="event_date"><i class="icofont-clock-time"></i>' . esc_html(get_the_date('', $event)) . '</span>';
	}

	/**
	 * Post content prepared for a "Lines" length limit.
	 *
	 * Lines are cut by CSS (line-clamp), which can only clamp running text: the
	 * full post HTML would bring its images, headings and embeds into the card.
	 * This returns the content as plain text, capped at a word count no
	 * N-line card can show, so the clamp always ends on its own ellipsis.
	 *
	 * @param string $content The post content (already filtered).
	 * @param int    $lines   Number of lines the card shows.
	 * @return string Plain text.
	 */
	public static function postify_line_clamp_text($content, $lines)
	{
		// Keep a space where a paragraph, heading, list item or line break ended,
		// or "end.</p><p>Next" would strip to "end.Next".
		$content = preg_replace('#</(p|div|h[1-6]|li|blockquote|figcaption|td|th)>|<br\s*/?>#i', ' ', strip_shortcodes((string) $content));
		$text    = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($content)));
		$words = max(40, (int) $lines * 30);
		return wp_trim_words($text, $words, '');
	}

	/**
	 * Print the post's author, the way the pre-made templates show it.
	 *
	 * Templates whose image already carries the date (a date badge or band)
	 * show the author in the meta row instead, so the date is not repeated.
	 *
	 * @param WP_Post $event The post.
	 * @return void
	 */
	public static function author($event)
	{
		// Not on a product, an event or a portfolio item (see PostifyPostKinds::rules()).
		if (!PostifyPostKinds::card_rules($event)['author']) {
			return;
		}
		$name = get_the_author_meta('display_name', $event->post_author);
		if ('' === (string) $name) {
			return;
		}
		echo '<span class="event_author"><i class="icofont-user-alt-3"></i>' . esc_html($name) . '</span>';
	}

	/**
	 * Print the post's reading time, the way the pre-made templates show it.
	 *
	 * @param WP_Post $event The post.
	 * @return void
	 */
	public static function reading_time($event)
	{
		if (!PostifyPostKinds::card_rules($event)['reading_time']) {
			return;
		}
		$minutes = self::postify_reading_time($event);
		echo '<span class="event_reading_time"><i class="icofont-book-mark"></i>' . esc_html(
			sprintf(
				/* translators: %s: number of minutes. */
				_n('%s min read', '%s min read', $minutes, 'postify'),
				number_format_i18n($minutes)
			)
		) . '</span>';
	}

	/**
	 * The `rel` value for a link to a post's detail page.
	 *
	 * Honours "Mark Links As Nofollow" (stored as `true`, `'1'` or `array('1')`
	 * depending on which release saved the view) and adds `noopener` when the
	 * link opens in a new tab.
	 *
	 * @param array $options View options.
	 * @return string Space-separated rel tokens, or '' for none.
	 */
	public static function postify_link_rel_value($options)
	{
		$rel_option = isset($options['postify_link_rel']) ? $options['postify_link_rel'] : false;
		if (is_array($rel_option)) {
			$rel_option = !empty($rel_option);
		}
		$tokens = array();
		if (true === $rel_option || '1' === $rel_option || 1 === $rel_option || 'true' === $rel_option) {
			$tokens[] = 'nofollow';
		}
		$target = isset($options['postify_link_target']) ? $options['postify_link_target'] : '_self';
		if ('_blank' === $target) {
			$tokens[] = 'noopener';
		}
		return implode(' ', $tokens);
	}

	/**
	 * Escaped attributes for a pre-made template's link to a post.
	 *
	 * Popup → the popup trigger class; None → no link target at all; Single
	 * page or Custom link → href plus the view's Target and Nofollow settings.
	 *
	 * @param WP_Post $event   The post.
	 * @param array   $options View options.
	 * @param string  $class   Extra class names for the link.
	 * @return string Attribute string, already escaped.
	 */
	public static function postify_premade_link_attr($event, $options, $class = '')
	{
		$type    = isset($options['postify_page_link_type']) ? $options['postify_page_link_type'] : 'single_page';
		$classes = trim($class . ('popup' === $type ? ' popup-modal' : ''));
		$attr    = '' !== $classes ? 'class="' . esc_attr($classes) . '"' : '';

		if ('popup' === $type || 'none' === $type) {
			return $attr;
		}

		$target = isset($options['postify_link_target']) ? $options['postify_link_target'] : '_self';
		if (!in_array($target, array('_self', '_blank', '_parent', '_top'), true)) {
			$target = '_self';
		}
		$attr .= ' href="' . esc_url(self::postify_event_link($event, $options)) . '" target="' . esc_attr($target) . '"';
		$rel   = self::postify_link_rel_value($options);
		if ('' !== $rel) {
			$attr .= ' rel="' . esc_attr($rel) . '"';
		}
		return trim($attr);
	}

	/**
	 * A date format, with "default" (or an empty value) meaning the site's own.
	 *
	 * @param string $format A PHP date format, "default" or empty.
	 * @return string
	 */
	public static function postify_date_format($format)
	{
		if (empty($format) || 'default' === $format || !is_string($format)) {
			return (string) get_option('date_format');
		}
		return $format;
	}

	/**
	 * The post's approved comment count, or an empty string when comments are
	 * closed and there are none — so no "0" chip appears on posts that never
	 * took comments.
	 *
	 * @param WP_Post $event The post.
	 * @return string
	 */
	public static function postify_comment_count($event)
	{
		$count = (int) get_comments_number($event);

		if (0 === $count && !comments_open($event)) {
			return '';
		}

		return (string) $count;
	}

	/**
	 * The comment-count chip pre-made templates print beside Read More.
	 *
	 * Fills the place the ticket price held in Eventful's templates, and keeps
	 * its markup so the same styles apply.
	 *
	 * @param string $event_price The comment count from postify_comment_count().
	 * @param int    $event_id    The post ID.
	 * @return string
	 */
	public static function event_price_content($event_price, $event_id)
	{
		$post = get_post($event_id);
		if ('' === (string) $event_price || !$post || !PostifyPostKinds::card_rules($post)['comments']) {
			return '';
		}

		$count = (int) $event_price;
		$label = sprintf(
			/* translators: %s: number of comments. */
			_n('%s Comment', '%s Comments', $count, 'postify'),
			number_format_i18n($count)
		);

		return '<span class="event_price"><a href="' . esc_url(get_comments_link($event_id)) . '"><i class="icofont-comment"></i>' . esc_html($label) . '</a></span>';
	}
}
