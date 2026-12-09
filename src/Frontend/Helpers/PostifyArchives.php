<?php
/**
 * Archive pages shown with a Postify layout.
 *
 * Settings › Archive Pages picks a layout for the blog page, the category,
 * tag, author and date archives, each post type's archive and each custom
 * taxonomy's archive. On such a page the theme's template is swapped for one
 * that prints the layout, narrowed to the archive: a category's posts, an
 * author's, a year's.
 *
 * The layout runs as a virtual view (see PostifyVirtualViews) whose ID says
 * which archive it lists, so Load More, the live filters and pagination —
 * separate requests that only send that ID — list the same posts:
 *
 *     ID = ID_BASE + kind × KIND_SPAN + value
 *
 * kind 1 the blog page (value 0), 2 a term (its ID), 3 an author (user ID),
 * 4 a date (YYYYMMDD, with 00 for a missing month or day), 5 a post type
 * archive (crc32 of the post type's name), 6 search results (value 0; later
 * requests read the keyword from the page they come from).
 *
 * @package Postify
 */

namespace ThemeAtelier\Postify\Frontend\Helpers;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Replaces archive templates with Postify layouts.
 */
class PostifyArchives
{
	const ID_BASE   = 4000000000000;
	const KIND_SPAN = 100000000000;

	const KIND_HOME      = 1;
	const KIND_TERM      = 2;
	const KIND_AUTHOR    = 3;
	const KIND_DATE      = 4;
	const KIND_POST_TYPE = 5;
	const KIND_SEARCH    = 6;

	/** Term meta holding a term's own layout: an ID, 'none', or '' for the setting. */
	const TERM_META = 'postify_archive_layout';

	/**
	 * The archive the current page is showing with a layout, once worked out.
	 *
	 * @var array|null|false False until worked out; null when there is none.
	 */
	private static $current = false;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init()
	{
		add_filter('template_include', array(__CLASS__, 'template_include'), 999);
		add_filter('postify_resolve_virtual_view', array(__CLASS__, 'resolve'), 10, 2);
		add_filter('postify_query_args', array(__CLASS__, 'query_args'), 10, 2);
		add_action('pre_get_posts', array(__CLASS__, 'align_main_query'));
	}

	/**
	 * Post types whose archive can be replaced: those a layout can show that
	 * have an archive page, besides posts (the blog page) and pages.
	 *
	 * @return array<string,string> Post type => label.
	 */
	public static function archive_post_types()
	{
		$out = array();
		foreach (PostifyFunctions::postify_post_types() as $slug => $label) {
			if (in_array($slug, array('post', 'page'), true)) {
				continue;
			}
			$object = get_post_type_object($slug);
			if ($object && $object->has_archive) {
				$out[$slug] = $label;
			}
		}
		return $out;
	}

	/**
	 * Taxonomies besides Categories and Tags whose archive can be replaced.
	 *
	 * @return array<string,string> Taxonomy => label.
	 */
	public static function archive_taxonomies()
	{
		return PostifyFunctions::postify_custom_filter_taxonomies();
	}

	/**
	 * The setting that holds the layout for an archive.
	 *
	 * @param array $context An archive context.
	 * @return string
	 */
	private static function setting_key(array $context)
	{
		switch ($context['kind']) {
			case self::KIND_HOME:
				return 'archive_layout_home';
			case self::KIND_TERM:
				if (in_array($context['taxonomy'], array('category', 'post_tag'), true)) {
					return 'archive_layout_' . $context['taxonomy'];
				}
				return 'archive_layout_tax_' . $context['taxonomy'];
			case self::KIND_AUTHOR:
				return 'archive_layout_author';
			case self::KIND_DATE:
				return 'archive_layout_date';
			case self::KIND_POST_TYPE:
				return 'archive_layout_type_' . $context['post_type'];
			case self::KIND_SEARCH:
				return 'archive_layout_search';
		}
		return '';
	}

	/**
	 * The layout chosen for an archive, if it is one a visitor may see.
	 *
	 * @param array $context An archive context.
	 * @return int Layout ID, or 0.
	 */
	public static function layout_for(array $context)
	{
		if (PostifyFunctions::$rendering_content > 0) {
			return 0;
		}
		$settings = get_option('ta_postify_options');
		$key      = self::setting_key($context);
		$id       = is_array($settings) && $key && !empty($settings[$key]) ? absint($settings[$key]) : 0;

		// A term's own choice wins over the setting for its taxonomy.
		if (self::KIND_TERM === $context['kind']) {
			$own = (string) get_term_meta($context['term_id'], self::TERM_META, true);
			if ('none' === $own) {
				return 0;
			}
			if ('' !== $own && absint($own)) {
				$id = absint($own);
			}
		}
		if (!$id || 'postify_view' !== get_post_type($id) || 'publish' !== get_post_status($id)) {
			return 0;
		}

		// Only archives the settings offer: a post type or taxonomy whose
		// plugin is switched off keeps the theme's template.
		if (self::KIND_POST_TYPE === $context['kind'] && !isset(self::archive_post_types()[$context['post_type']])) {
			return 0;
		}
		if (self::KIND_TERM === $context['kind'] && !in_array($context['taxonomy'], array('category', 'post_tag'), true) && !isset(self::archive_taxonomies()[$context['taxonomy']])) {
			return 0;
		}

		/**
		 * Filters the layout an archive is shown with.
		 *
		 * @param int   $id      Layout ID; 0 keeps the theme's template.
		 * @param array $context The archive: kind, and term_id + taxonomy,
		 *                       author, year/month/day or post_type.
		 */
		return absint(apply_filters('postify_archive_layout', $id, $context));
	}

	/**
	 * The archive the main query is showing, or null.
	 *
	 * @return array|null
	 */
	public static function current_context()
	{
		if (is_feed() || is_embed() || is_404() || is_singular() || is_admin()) {
			return null;
		}

		if (is_search()) {
			return array('kind' => self::KIND_SEARCH, 'search' => (string) get_search_query(false));
		}

		if (is_home()) {
			return array('kind' => self::KIND_HOME);
		}

		if (is_category() || is_tag() || is_tax()) {
			$term = get_queried_object();
			if ($term instanceof \WP_Term) {
				return array('kind' => self::KIND_TERM, 'term_id' => (int) $term->term_id, 'taxonomy' => $term->taxonomy);
			}
			return null;
		}

		if (is_author()) {
			$author = (int) get_query_var('author');
			return $author ? array('kind' => self::KIND_AUTHOR, 'author' => $author) : null;
		}

		if (is_date()) {
			$year  = (int) get_query_var('year');
			$month = (int) get_query_var('monthnum');
			$day   = (int) get_query_var('day');
			$m     = preg_replace('/\D/', '', (string) get_query_var('m'));
			if (!$year && strlen($m) >= 4) {
				$year  = (int) substr($m, 0, 4);
				$month = strlen($m) >= 6 ? (int) substr($m, 4, 2) : 0;
				$day   = strlen($m) >= 8 ? (int) substr($m, 6, 2) : 0;
			}
			return $year ? array('kind' => self::KIND_DATE, 'year' => $year, 'month' => $month, 'day' => $day) : null;
		}

		if (is_post_type_archive()) {
			$type = get_query_var('post_type');
			$type = is_array($type) ? reset($type) : $type;
			return $type ? array('kind' => self::KIND_POST_TYPE, 'post_type' => (string) $type) : null;
		}

		return null;
	}

	/**
	 * The view ID for an archive.
	 *
	 * @param array $context An archive context.
	 * @return int
	 */
	public static function view_id(array $context)
	{
		switch ($context['kind']) {
			case self::KIND_TERM:
				$value = $context['term_id'];
				break;
			case self::KIND_AUTHOR:
				$value = $context['author'];
				break;
			case self::KIND_DATE:
				$value = $context['year'] * 10000 + $context['month'] * 100 + $context['day'];
				break;
			case self::KIND_POST_TYPE:
				$value = crc32($context['post_type']);
				break;
			default:
				$value = 0;
		}
		return self::ID_BASE + $context['kind'] * self::KIND_SPAN + (int) $value;
	}

	/**
	 * The archive a view ID stands for, if it still exists.
	 *
	 * @param int $id View ID.
	 * @return array|null
	 */
	public static function context_from_id($id)
	{
		$id = (int) $id;
		if ($id < self::ID_BASE + self::KIND_SPAN || $id >= self::ID_BASE + 7 * self::KIND_SPAN) {
			return null;
		}
		$kind  = intdiv($id - self::ID_BASE, self::KIND_SPAN);
		$value = ($id - self::ID_BASE) % self::KIND_SPAN;

		switch ($kind) {
			case self::KIND_HOME:
				return 0 === $value ? array('kind' => self::KIND_HOME) : null;

			case self::KIND_TERM:
				$term = get_term($value);
				return $term instanceof \WP_Term && is_taxonomy_viewable($term->taxonomy)
					? array('kind' => self::KIND_TERM, 'term_id' => (int) $term->term_id, 'taxonomy' => $term->taxonomy)
					: null;

			case self::KIND_AUTHOR:
				return get_userdata($value) ? array('kind' => self::KIND_AUTHOR, 'author' => (int) $value) : null;

			case self::KIND_DATE:
				$year  = intdiv($value, 10000);
				$month = intdiv($value % 10000, 100);
				$day   = $value % 100;
				return $year >= 1000 && $year <= 9999 && $month <= 12 && $day <= 31
					? array('kind' => self::KIND_DATE, 'year' => $year, 'month' => $month, 'day' => $day)
					: null;

			case self::KIND_POST_TYPE:
				foreach (array_keys(self::archive_post_types()) as $type) {
					if (crc32($type) === $value) {
						return array('kind' => self::KIND_POST_TYPE, 'post_type' => $type);
					}
				}
				return null;

			case self::KIND_SEARCH:
				return 0 === $value ? array('kind' => self::KIND_SEARCH, 'search' => self::referer_search()) : null;
		}
		return null;
	}

	/**
	 * Register the virtual view that lists an archive with its layout.
	 *
	 * @param array $context An archive context.
	 * @return int The view ID, or 0 when the archive has no layout.
	 */
	public static function register(array $context)
	{
		$layout_id = self::layout_for($context);
		if (!$layout_id) {
			return 0;
		}

		$layouts = get_post_meta($layout_id, 'ta_postify_layouts', true);
		$options = get_post_meta($layout_id, 'ta_postify_view_options', true);
		$layouts = is_array($layouts) ? $layouts : array();
		$options = is_array($options) ? $options : array();

		/** This filter is documented in src/Frontend/Frontend.php */
		$options = (array) apply_filters('postify_view_options', $options, $layout_id);

		// An archive lists its own posts: a hand-picked list or the posts
		// related to the one being viewed mean nothing here.
		if (isset($options['event_filter']) && in_array($options['event_filter'], array('specific', 'related'), true)) {
			$options['event_filter'] = 'latest';
		}

		$types = PostifyFunctions::postify_post_types();
		switch ($context['kind']) {
			case self::KIND_HOME:
				$options['postify_post_type'] = 'post';
				break;

			case self::KIND_POST_TYPE:
				$options['postify_post_type'] = $context['post_type'];
				break;

			case self::KIND_TERM:
				// The archive's term replaces the layout's own term narrowing.
				unset($options['postify_query_categories'], $options['postify_query_tags'], $options['postify_query_terms']);
				$taxonomy = get_taxonomy($context['taxonomy']);
				$current  = PostifyFunctions::postify_layout_post_type($options);
				if ($taxonomy && (!$current || !in_array($current, (array) $taxonomy->object_type, true))) {
					foreach ((array) $taxonomy->object_type as $type) {
						if (isset($types[$type])) {
							$options['postify_post_type'] = $type;
							break;
						}
					}
				}
				break;

			case self::KIND_AUTHOR:
				unset($options['postify_authors']);
				break;
		}

		$options = self::hide_own_filters($options, $context);
		$options['postify_archive_context'] = $context;

		$id = self::view_id($context);
		PostifyVirtualViews::register($id, $layouts, $options);
		return $id;
	}

	/**
	 * Recognise an archive view ID in a later request (Load More, filters).
	 *
	 * @param bool $resolved Whether an earlier callback resolved the ID.
	 * @param int  $id       The view ID.
	 * @return bool
	 */
	public static function resolve($resolved, $id)
	{
		if ($resolved) {
			return $resolved;
		}
		$context = self::context_from_id($id);
		return $context ? self::register($context) === (int) $id : false;
	}

	/**
	 * Narrow an archive view's query to the archive.
	 *
	 * @param array $args         WP_Query args.
	 * @param array $view_options The view's options.
	 * @return array
	 */
	public static function query_args($args, $view_options)
	{
		if (empty($view_options['postify_archive_context']) || !is_array($view_options['postify_archive_context'])) {
			return $args;
		}
		$context = $view_options['postify_archive_context'];

		switch (isset($context['kind']) ? (int) $context['kind'] : 0) {
			case self::KIND_TERM:
				$tax_query = !empty($args['tax_query']) && is_array($args['tax_query']) ? $args['tax_query'] : array();
				if (isset($tax_query['relation']) && 'AND' !== strtoupper($tax_query['relation'])) {
					$tax_query = array($tax_query);
				}
				// Named, so the visitor filters' own clauses keep their keys.
				$tax_query['postify_archive'] = array(
					'taxonomy'         => $context['taxonomy'],
					'field'            => 'term_id',
					'terms'            => array((int) $context['term_id']),
					'include_children' => true,
				);
				$tax_query['relation'] = 'AND';
				$args['tax_query']     = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- A term archive lists that term's posts.
				break;

			case self::KIND_AUTHOR:
				$author = (int) $context['author'];
				if (!empty($args['author__in'])) {
					$args['author__in'] = in_array($author, array_map('intval', (array) $args['author__in']), true) ? array($author) : array(0);
				} else {
					$args['author__in'] = array($author);
				}
				break;

			case self::KIND_SEARCH:
				// A keyword typed into the layout's own search box replaces the
				// one the visitor searched for.
				if (empty($args['s']) && '' !== (string) $context['search']) {
					$args['s'] = (string) $context['search'];
				}
				$types = self::search_post_types();
				if ($types) {
					$args['post_type'] = $types;
				}
				// Products hidden from search stay hidden.
				if (in_array('product', $types, true) && taxonomy_exists('product_visibility')) {
					$hidden = get_term_by('slug', 'exclude-from-search', 'product_visibility');
					if ($hidden) {
						$tax_query = !empty($args['tax_query']) && is_array($args['tax_query']) ? $args['tax_query'] : array();
						if (isset($tax_query['relation']) && 'AND' !== strtoupper($tax_query['relation'])) {
							$tax_query = array($tax_query);
						}
						$tax_query['postify_search_visibility'] = array(
							'taxonomy' => 'product_visibility',
							'field'    => 'term_taxonomy_id',
							'terms'    => array((int) $hidden->term_taxonomy_id),
							'operator' => 'NOT IN',
						);
						$tax_query['relation'] = 'AND';
						$args['tax_query']     = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Keeps products hidden from search out of search results.
					}
				}
				break;

			case self::KIND_DATE:
				$args['year'] = (int) $context['year'];
				if (!empty($context['month'])) {
					$args['monthnum'] = (int) $context['month'];
				}
				if (!empty($context['day'])) {
					$args['day'] = (int) $context['day'];
				}
				break;
		}

		return $args;
	}

	/**
	 * Swap the theme's template for the layout's on an archive that has one.
	 *
	 * @param string $template The template WordPress picked.
	 * @return string
	 */
	public static function template_include($template)
	{
		$context = self::current_context();
		if (!$context || !self::layout_for($context)) {
			return $template;
		}
		self::$current = $context;

		// Block themes: the "Postify Archive" block template, editable in the
		// Site Editor. A theme template that already holds the block is kept.
		if (function_exists('wp_is_block_theme') && wp_is_block_theme() && function_exists('register_block_template')) {
			// WordPress's own globals, set the way locate_block_template() sets them.
			global $_wp_current_template_content, $_wp_current_template_id; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			if (!empty($_wp_current_template_content) && has_block(PostifyArchiveBlock::BLOCK, $_wp_current_template_content)) {
				return $template;
			}
			$block_template = PostifyArchiveBlock::template();
			if ($block_template && !empty($block_template->content)) {
				$_wp_current_template_content = $block_template->content; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
				$_wp_current_template_id      = $block_template->id; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
				return ABSPATH . WPINC . '/template-canvas.php';
			}
		}

		$theme = locate_template('postify/archive.php');
		return $theme ? $theme : POSTIFY_DIR_PATH . 'src/Frontend/templates/archive.php';
	}

	/**
	 * The archive the template is printing.
	 *
	 * @return array|null
	 */
	public static function current()
	{
		if (false === self::$current) {
			self::$current = self::current_context();
		}
		return self::$current;
	}

	/**
	 * The heading above the layout: the archive's title and description.
	 *
	 * @param array $context An archive context.
	 * @return array{0:string,1:string} [title, description HTML]
	 */
	public static function heading(array $context)
	{
		if (self::KIND_HOME === $context['kind']) {
			$page = (int) get_option('page_for_posts');
			return array($page && !is_front_page() ? get_the_title($page) : '', '');
		}
		if (self::KIND_POST_TYPE === $context['kind']) {
			return array((string) post_type_archive_title('', false), (string) get_the_post_type_description());
		}
		if (self::KIND_SEARCH === $context['kind']) {
			/* translators: %s: what the visitor searched for. */
			return array(sprintf(__('Search results for: %s', 'postify'), esc_html($context['search'])), '');
		}
		return array((string) get_the_archive_title(), (string) get_the_archive_description());
	}

	/**
	 * Post types search results list: the ones a layout can show that are
	 * not excluded from search.
	 *
	 * @return string[]
	 */
	public static function search_post_types()
	{
		$searchable = get_post_types(array('exclude_from_search' => false));
		return array_values(array_intersect(array_keys(PostifyFunctions::postify_post_types()), $searchable));
	}

	/**
	 * The keyword of the search results page a request comes from.
	 *
	 * @return string
	 */
	private static function referer_search()
	{
		if (!wp_doing_ajax()) {
			return (string) get_search_query(false);
		}
		$referer = wp_get_raw_referer();
		if (!$referer || wp_parse_url($referer, PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST)) {
			return '';
		}
		$query = (string) wp_parse_url($referer, PHP_URL_QUERY);
		parse_str($query, $vars);
		if (isset($vars['s']) && is_string($vars['s'])) {
			return sanitize_text_field($vars['s']);
		}
		// Pretty search links: /search/keyword/.
		$path = (string) wp_parse_url($referer, PHP_URL_PATH);
		if (preg_match('#/search/([^/]+)#', $path, $m)) {
			return sanitize_text_field(urldecode($m[1]));
		}
		return '';
	}

	/**
	 * Leave out the filter rows that would fight the archive: on a category
	 * page, picking another category would only ever show nothing.
	 *
	 * @param array $options View options.
	 * @param array $context An archive context.
	 * @return array
	 */
	public static function hide_own_filters(array $options, array $context)
	{
		switch ($context['kind']) {
			case self::KIND_TERM:
				$own = 'post_tag' === $context['taxonomy'] ? array('event_tag', 'post_tag') : array($context['taxonomy']);
				break;
			case self::KIND_AUTHOR:
				$own = array('postify_author');
				break;
			case self::KIND_DATE:
				$own = array('event_year', 'event_month', 'event_timeframe');
				break;
			default:
				return $options;
		}

		if (empty($options['postify_filter_options']['filter_options_group']) || !is_array($options['postify_filter_options']['filter_options_group'])) {
			return $options;
		}
		foreach ($options['postify_filter_options']['filter_options_group'] as $index => $row) {
			if (is_array($row) && isset($row['filter_option']) && in_array($row['filter_option'], $own, true)) {
				$options['postify_filter_options']['filter_options_group'][$index]['add_filter_option_event'] = false;
			}
		}
		return $options;
	}

	/**
	 * Whether archive page numbers link to the archive's real pages.
	 *
	 * @return bool
	 */
	public static function page_links_enabled()
	{
		$settings = get_option('ta_postify_options');
		return !is_array($settings) || !isset($settings['archive_page_links']) || !empty($settings['archive_page_links']);
	}

	/**
	 * The URL of page $page of the archive a view lists, or '' when the view
	 * is not an archive's (or the links are turned off).
	 *
	 * @param int $view_id View ID.
	 * @param int $page    Page number.
	 * @return string
	 */
	public static function page_link($view_id, $page)
	{
		if (!self::context_kind($view_id) || !self::page_links_enabled()) {
			return '';
		}
		$page = max(1, (int) $page);
		if (!wp_doing_ajax()) {
			return get_pagenum_link($page, false);
		}

		// In a later request the page is the one the request came from.
		$referer = wp_get_raw_referer();
		if (!$referer || wp_parse_url($referer, PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST)) {
			return '';
		}
		$parts = explode('?', $referer, 2);
		$base  = preg_replace('#/page/\d+/?$#', '/', $parts[0]);
		$query = isset($parts[1]) ? remove_query_arg('paged', '?' . $parts[1]) : '';
		if ($page > 1) {
			global $wp_rewrite;
			$base = $wp_rewrite && $wp_rewrite->using_permalinks()
				? trailingslashit($base) . user_trailingslashit('page/' . $page, 'paged')
				: $base;
			if (!$wp_rewrite || !$wp_rewrite->using_permalinks()) {
				$query = add_query_arg('paged', $page, '' !== $query ? $query : '?');
			}
		}
		return $base . ('?' === $query ? '' : $query);
	}

	/**
	 * The archive kind a view ID stands for, without loading anything.
	 *
	 * @param int $view_id View ID.
	 * @return int 0 when it is not an archive view.
	 */
	public static function context_kind($view_id)
	{
		$view_id = (int) $view_id;
		if ($view_id < self::ID_BASE + self::KIND_SPAN || $view_id >= self::ID_BASE + 7 * self::KIND_SPAN) {
			return 0;
		}
		return intdiv($view_id - self::ID_BASE, self::KIND_SPAN);
	}

	/**
	 * Page the main query by the layout's posts per page, so the archive has
	 * a /page/N/ for every page the layout shows (and none of them is a 404).
	 *
	 * @param \WP_Query $query The query about to run.
	 * @return void
	 */
	public static function align_main_query($query)
	{
		if (is_admin() || !$query->is_main_query() || !self::page_links_enabled()) {
			return;
		}
		$context = self::current_context();
		$layout  = $context ? self::layout_for($context) : 0;
		if (!$layout) {
			return;
		}
		$options  = get_post_meta($layout, 'ta_postify_view_options', true);
		$per_page = is_array($options) && isset($options['post_per_page']) ? (int) $options['post_per_page'] : 0;
		if ($per_page > 0 && !empty($options['show_post_pagination'])) {
			$query->set('posts_per_page', $per_page);
		}
	}

	/**
	 * The archive page's content: its title and description, then the layout.
	 *
	 * @param array|null $context An archive context; the current one if null.
	 * @return string HTML, or '' when the archive has no layout.
	 */
	public static function render_content($context = null)
	{
		$context = $context ? $context : self::current();
		$view_id = $context ? self::register($context) : 0;
		if (!$view_id) {
			return '';
		}

		$settings    = get_option('ta_postify_options');
		$show_header = !is_array($settings) || !isset($settings['archive_show_header']) || !empty($settings['archive_show_header']);
		list($title, $description) = self::heading($context);

		ob_start();
		echo '<div class="postify-archive-page">';
		if ($show_header && ('' !== $title || '' !== $description)) {
			echo '<header class="postify-archive-page__header">';
			if ('' !== $title) {
				echo '<h1 class="postify-archive-page__title">' . wp_kses_post($title) . '</h1>';
			}
			if ('' !== $description) {
				echo '<div class="postify-archive-page__description">' . wp_kses_post(wpautop($description)) . '</div>';
			}
			echo '</header>';
		}
		PostifyLoopHtml::postify_html_show(
			get_post_meta($view_id, 'ta_postify_view_options', true),
			get_post_meta($view_id, 'ta_postify_layouts', true),
			$view_id,
			wp_strip_all_tags((string) $title)
		);
		echo '</div>';

		wp_register_style('postify-archive-page', false, array(), POSTIFY_VERSION);
		wp_enqueue_style('postify-archive-page');
		wp_add_inline_style(
			'postify-archive-page',
			'.postify-archive-page{box-sizing:border-box;width:100%;max-width:var(--postify-archive-width,1200px);margin:0 auto;padding:clamp(24px,5vw,56px) 20px}'
			. '.wp-block-postify-archive-layout .postify-archive-page{padding-left:0;padding-right:0}'
			. '.postify-archive-page__header{margin-bottom:32px}'
			. '.postify-archive-page__title{margin:0 0 8px}'
			. '.postify-archive-page__description{opacity:.8}.postify-archive-page__description>:last-child{margin-bottom:0}'
		);

		return (string) ob_get_clean();
	}
}
