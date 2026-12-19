<?php
/**
 * What kind of content a post type holds, and what a card for it should show.
 *
 * A blog post, a product, an event and a team member are listed very
 * differently: a product card wants a price and a cart button, not an author
 * and a reading time; an event wants the day it happens, not the day it was
 * published. Each post type is sorted into one of a few kinds, from the
 * popular plugins' slugs and, for any other custom post type, from the words
 * in its slug ("my_events" is an event, "team-members" are people). Anything
 * else is treated as an article.
 *
 * The kind decides:
 * - which pre-made templates are offered for a layout (see templates()),
 * - what the shared pre-made templates show on each card (see rules()),
 * - the content fields a layout starts with when its Post Type is chosen
 *   in the editor (see editor_data()).
 *
 * @package Postify
 */

namespace ThemeAtelier\Postify\Frontend\Helpers;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Post type kinds.
 */
class PostifyPostKinds
{
	/**
	 * Popular plugins' post types, by kind.
	 *
	 * @var array<string,string[]>
	 */
	const SLUGS = array(
		// WooCommerce, Easy Digital Downloads.
		'product'     => array('product', 'download'),
		// The Events Calendar, Events Manager, Modern Events Calendar, Sugar
		// Calendar, EventON, Event Espresso, WP Event Manager, WP Events Manager.
		'event'       => array('tribe_events', 'event', 'events', 'mec-events', 'sc_event', 'ajde_events', 'espresso_events', 'event_listing', 'tp_event'),
		// LearnDash, Tutor LMS, LifterLMS, Sensei, LearnPress, MasterStudy.
		'course'      => array('sfwd-courses', 'courses', 'course', 'lp_course', 'stm-courses'),
		// WP Job Manager, WP Job Openings, Simple Job Board.
		'job'         => array('job_listing', 'awsm_job_openings', 'jobpost'),
		// Jetpack and most themes' portfolios.
		'portfolio'   => array('jetpack-portfolio', 'portfolio', 'project', 'projects'),
		'person'      => array('team', 'team_member', 'staff', 'people'),
		// Jetpack testimonials, Strong Testimonials.
		'testimonial' => array('jetpack-testimonial', 'testimonial', 'testimonials', 'wpm-testimonial'),
		// BetterDocs, Heroic Knowledge Base, weDocs, EazyDocs.
		'document'    => array('docs', 'doc', 'ht_kb', 'kb', 'knowledgebase'),
		'page'        => array('page'),
		'article'     => array('post'),
	);

	/**
	 * Words in a custom post type's slug, by kind.
	 *
	 * @var array<string,string[]>
	 */
	const WORDS = array(
		'product'     => array('product', 'shop', 'merch', 'download'),
		'event'       => array('event', 'concert', 'gig', 'show', 'webinar', 'workshop', 'meetup', 'conference'),
		'course'      => array('course', 'class', 'lesson', 'training'),
		'job'         => array('job', 'career', 'vacancy', 'vacancies', 'opening', 'position'),
		'portfolio'   => array('portfolio', 'project', 'work', 'case', 'gallery', 'showcase'),
		'person'      => array('team', 'staff', 'people', 'person', 'member', 'speaker', 'author', 'instructor', 'doctor', 'agent', 'employee'),
		'testimonial' => array('testimonial', 'review', 'quote', 'feedback'),
		'document'    => array('doc', 'docs', 'documentation', 'kb', 'knowledgebase', 'faq', 'manual', 'guide', 'glossary'),
	);

	/**
	 * The kind of a post type.
	 *
	 * @param string $post_type Post type slug.
	 * @return string One of the keys of labels().
	 */
	public static function kind($post_type)
	{
		static $cache = array();
		$post_type = (string) $post_type;
		if (!isset($cache[$post_type])) {
			$kind = '';
			foreach (self::SLUGS as $candidate => $slugs) {
				if (in_array($post_type, $slugs, true)) {
					$kind = $candidate;
					break;
				}
			}
			$cache[$post_type] = '' !== $kind ? $kind : self::kind_from_words($post_type);
		}
		$kind = $cache[$post_type];

		/**
		 * Filters the kind of content a post type holds.
		 *
		 * It decides which pre-made templates a layout of this type can use
		 * and what its cards show.
		 *
		 * @param string $kind      article, product, event, course, job, portfolio,
		 *                          person, testimonial, document or page.
		 * @param string $post_type Post type slug.
		 */
		$kind = (string) apply_filters('postify_post_type_kind', $kind, $post_type);
		return array_key_exists($kind, self::labels()) ? $kind : 'article';
	}

	/**
	 * A custom post type's kind from the words in its slug.
	 *
	 * @param string $post_type Post type slug.
	 * @return string The kind, or 'article'.
	 */
	private static function kind_from_words($post_type)
	{
		$words = preg_split('/[^a-z0-9]+/', strtolower($post_type), -1, PREG_SPLIT_NO_EMPTY);
		foreach ($words as $word) {
			// "events", "courses", "vacancies": compare the singular too.
			$forms = array($word, preg_replace('/(ies)$/', 'y', $word), preg_replace('/s$/', '', $word));
			foreach (self::WORDS as $kind => $list) {
				if (array_intersect($forms, $list)) {
					return $kind;
				}
			}
		}
		return 'article';
	}

	/**
	 * Every kind, with a name for it.
	 *
	 * @return array<string,string>
	 */
	public static function labels()
	{
		return array(
			'article'     => __('Articles', 'postify'),
			'product'     => __('Products', 'postify'),
			'event'       => __('Events', 'postify'),
			'course'      => __('Courses', 'postify'),
			'job'         => __('Jobs', 'postify'),
			'portfolio'   => __('Portfolio', 'postify'),
			'person'      => __('People', 'postify'),
			'testimonial' => __('Testimonials', 'postify'),
			'document'    => __('Docs', 'postify'),
			'page'        => __('Pages', 'postify'),
		);
	}

	/**
	 * What the shared pre-made templates show on a card of this kind.
	 *
	 * - author, reading_time, comments: the meta beside the title;
	 * - date: the badge on the image: 'post' (published), 'event' (when it
	 *   happens) or '' (none);
	 * - button: whether there is a button to the item's page;
	 * - label: the button's text when the layout keeps the default one.
	 *
	 * @param string $kind A kind.
	 * @return array{author:bool,reading_time:bool,comments:bool,date:string,button:bool,label:string}
	 */
	public static function rules($kind)
	{
		$rules = array(
			'article'     => array(true, true, true, 'post', true, __('Read More', 'postify')),
			'page'        => array(false, true, false, '', true, __('Read More', 'postify')),
			'product'     => array(false, false, false, '', true, __('View Product', 'postify')),
			'event'       => array(false, false, false, 'event', true, __('View Event', 'postify')),
			'course'      => array(true, false, false, '', true, __('View Course', 'postify')),
			'job'         => array(false, false, false, 'post', true, __('View Job', 'postify')),
			'portfolio'   => array(false, false, false, '', true, __('View Project', 'postify')),
			'person'      => array(false, false, false, '', true, __('View Profile', 'postify')),
			'testimonial' => array(false, false, false, '', false, __('Read More', 'postify')),
			'document'    => array(false, true, false, '', true, __('Read', 'postify')),
		);
		$row = isset($rules[$kind]) ? $rules[$kind] : $rules['article'];
		return array_combine(array('author', 'reading_time', 'comments', 'date', 'button', 'label'), $row);
	}

	/**
	 * The card rules for one post, with what its type supports.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $options The layout's view options.
	 * @return array See rules().
	 */
	public static function card_rules($post, $options = array())
	{
		$type  = $post instanceof \WP_Post ? $post->post_type : 'post';
		$rules = self::rules(self::kind($type));

		$rules['author']   = $rules['author'] && post_type_supports($type, 'author');
		$rules['comments'] = $rules['comments'] && post_type_supports($type, 'comments');
		if ('event' === $rules['date'] && null === self::event_start($post)) {
			$rules['date'] = '';
		}
		// A product card has its own Add to Cart button; a second one to the
		// product page is clutter.
		if ('product' === self::kind($type) && PostifyPostTypeSupport::is_product($type)) {
			$rules['button'] = isset($options['product_show_cart']) && empty($options['product_show_cart']);
		}
		// Nowhere to go for a type with no page of its own.
		if (!is_post_type_viewable($type)) {
			$rules['button'] = false;
		}

		/**
		 * Filters what a pre-made template shows on one card.
		 *
		 * @param array    $rules   See PostifyPostKinds::rules().
		 * @param \WP_Post $post    The post.
		 * @param array    $options The layout's view options.
		 */
		return (array) apply_filters('postify_card_rules', $rules, $post, $options);
	}

	/**
	 * The button text for a card: the layout's own, or the kind's when the
	 * layout keeps the default "Read More".
	 *
	 * @param string $label The layout's label.
	 * @param string $kind  A kind.
	 * @return string
	 */
	public static function button_label($label, $kind)
	{
		$label = trim((string) $label);
		if ('' === $label || 'Read More' === $label || __('Read More', 'postify') === $label) {
			return self::rules($kind)['label'];
		}
		return $label;
	}

	/**
	 * When an event starts, from whichever events plugin it belongs to.
	 *
	 * @param \WP_Post|int $post The event.
	 * @return array{time:int,all_day:bool}|null Local time as a timestamp, or
	 *                                           null when no date is known.
	 */
	public static function event_start($post)
	{
		$post = get_post($post);
		if (!$post) {
			return null;
		}
		$id      = $post->ID;
		$all_day = false;
		$local   = '';

		if ('tribe_events' === $post->post_type) {
			$local   = (string) get_post_meta($id, '_EventStartDate', true);
			$all_day = 'yes' === get_post_meta($id, '_EventAllDay', true);
		} elseif (metadata_exists('post', $id, '_event_start_local')) {
			// Events Manager.
			$local   = (string) get_post_meta($id, '_event_start_local', true);
			$all_day = (bool) get_post_meta($id, '_event_all_day', true);
		} elseif (metadata_exists('post', $id, '_event_start_date')) {
			$local   = trim(get_post_meta($id, '_event_start_date', true) . ' ' . get_post_meta($id, '_event_start_time', true));
			$all_day = (bool) get_post_meta($id, '_event_all_day', true);
		} elseif (metadata_exists('post', $id, 'mec_start_date')) {
			// Modern Events Calendar: the date, and the time as seconds into it.
			$seconds = (int) get_post_meta($id, 'mec_start_day_seconds', true);
			$all_day = (bool) get_post_meta($id, 'mec_allday', true);
			$local   = get_post_meta($id, 'mec_start_date', true) . ' ' . gmdate('H:i:s', $seconds);
		} elseif (metadata_exists('post', $id, 'evcal_srow')) {
			// EventON stores a timestamp of the local time.
			$time = (int) get_post_meta($id, 'evcal_srow', true);
			return $time ? array('time' => $time, 'all_day' => 'yes' === get_post_meta($id, 'evcal_allday', true)) : null;
		} elseif (metadata_exists('post', $id, '_event_start_date_time')) {
			// WP Event Manager.
			$local = (string) get_post_meta($id, '_event_start_date_time', true);
		} else {
			foreach (array('event_start_date', 'event_date', 'start_date', 'date_start', 'event_start') as $key) {
				$value = get_post_meta($id, $key, true);
				if (is_string($value) && '' !== $value) {
					// ACF stores date pickers as Ymd.
					$local = preg_match('/^\d{8}$/', $value) ? substr($value, 0, 4) . '-' . substr($value, 4, 2) . '-' . substr($value, 6, 2) : $value;
					break;
				}
			}
		}

		$time = '' !== trim($local) ? strtotime(trim($local) . ' UTC') : false;
		if (!$time) {
			return null;
		}

		/**
		 * Filters when an event starts.
		 *
		 * @param array    $start array( 'time' => local timestamp, 'all_day' => bool ).
		 * @param \WP_Post $post  The event.
		 */
		return apply_filters('postify_event_start', array('time' => $time, 'all_day' => $all_day), $post);
	}

	/**
	 * An event's start, formatted.
	 *
	 * @param \WP_Post|int $post   The event.
	 * @param string       $format Date format; the site's date (and time) format by default.
	 * @return string
	 */
	public static function event_date($post, $format = '')
	{
		$start = self::event_start($post);
		if (!$start) {
			return '';
		}
		if ('' === $format) {
			$format = get_option('date_format') . ($start['all_day'] ? '' : ' ' . get_option('time_format'));
		}
		return date_i18n($format, $start['time']);
	}

	/**
	 * The date a card shows: when an event happens, when anything else was
	 * published.
	 *
	 * @param \WP_Post $post   The post.
	 * @param string   $format Date format; the site's by default.
	 * @return string
	 */
	public static function card_date($post, $format = '')
	{
		$start = 'event' === self::kind($post->post_type) ? self::event_start($post) : null;
		if ($start) {
			return date_i18n('' !== $format ? $format : get_option('date_format'), $start['time']);
		}
		return (string) get_the_date($format, $post);
	}

	/**
	 * Where an event takes place.
	 *
	 * @param \WP_Post $post The event.
	 * @return string
	 */
	public static function event_venue($post)
	{
		if (!$post instanceof \WP_Post) {
			return '';
		}
		if ('tribe_events' === $post->post_type && function_exists('tribe_get_venue')) {
			return wp_strip_all_tags((string) tribe_get_venue($post->ID));
		}
		$location = (int) get_post_meta($post->ID, '_location_id', true);
		if ($location && function_exists('em_get_location')) {
			$object = em_get_location($location);
			return $object && !empty($object->location_name) ? wp_strip_all_tags($object->location_name) : '';
		}
		return self::first_meta($post->ID, array('_event_location', 'mec_location', 'event_location', 'venue', 'location'));
	}

	/**
	 * A job's company, location and type.
	 *
	 * @param \WP_Post $post The job.
	 * @return array{company:string,location:string,type:string,remote:bool}
	 */
	public static function job_details($post)
	{
		$type  = '';
		$terms = get_the_terms($post, 'job_listing_type');
		if (!$terms || is_wp_error($terms)) {
			$taxonomy = PostifyFunctions::postify_primary_taxonomy($post->post_type);
			$terms    = $taxonomy ? get_the_terms($post, $taxonomy) : array();
		}
		if ($terms && !is_wp_error($terms)) {
			$type = reset($terms)->name;
		}
		return array(
			'company'  => self::first_meta($post->ID, array('_company_name', 'company_name', 'company', 'awsm_job_company')),
			'location' => self::first_meta($post->ID, array('_job_location', 'job_location', 'location', 'awsm_job_location')),
			'type'     => $type,
			'remote'   => (bool) get_post_meta($post->ID, '_remote_position', true),
		);
	}

	/**
	 * A person's role or a reviewer's company.
	 *
	 * @param \WP_Post $post The person.
	 * @return string
	 */
	public static function person_role($post)
	{
		$role = self::first_meta($post->ID, array('position', 'role', 'designation', 'job_title', '_position', '_role', 'title', 'company', '_testimonial_company', 'client_name'));
		if ('' !== $role) {
			return $role;
		}
		$taxonomy = PostifyFunctions::postify_primary_taxonomy($post->post_type);
		$terms    = $taxonomy ? get_the_terms($post, $taxonomy) : array();
		return $terms && !is_wp_error($terms) ? reset($terms)->name : '';
	}

	/**
	 * The first of some meta keys that holds a plain value.
	 *
	 * @param int      $post_id Post ID.
	 * @param string[] $keys    Meta keys, in order.
	 * @return string
	 */
	private static function first_meta($post_id, $keys)
	{
		foreach ($keys as $key) {
			$value = get_post_meta($post_id, $key, true);
			if (is_scalar($value) && '' !== trim((string) $value)) {
				return wp_strip_all_tags((string) $value);
			}
		}
		return '';
	}

	/**
	 * The pre-made templates, for the grid-style layouts or the minimal list.
	 *
	 * Templates with no kinds suit any post type; the rest are offered only for
	 * layouts of those kinds.
	 *
	 * @param string $family 'grid' (Carousel, Slider, Grid, Masonry, Timeline) or 'minimal_list'.
	 * @return array<string,array{label:string,kinds:string[]}>
	 */
	public static function templates($family)
	{
		if ('minimal_list' === $family) {
			$templates = array(
				'theme-one'   => array(__('Date strip', 'postify'), array()),
				'theme-two'   => array(__('Compact thumbnail', 'postify'), array()),
				'theme-three' => array(__('Agenda', 'postify'), array()),
				'theme-four'  => array(__('Index table', 'postify'), array()),
				'product-one' => array(__('Price list', 'postify'), array('product')),
				'event-one'   => array(__('Event schedule', 'postify'), array('event')),
				'job-one'     => array(__('Job board', 'postify'), array('job')),
			);
		} else {
			$templates = array(
				'theme-one'   => array(__('Classic card', 'postify'), array()),
				'theme-two'   => array(__('Editorial', 'postify'), array()),
				'theme-three' => array(__('Date badge', 'postify'), array()),
				'tile-one'    => array(__('Image tile', 'postify'), array()),
				'product-one' => array(__('Shop card', 'postify'), array('product')),
				'product-two' => array(__('Boutique', 'postify'), array('product')),
				'event-one'   => array(__('Ticket', 'postify'), array('event')),
				'event-two'   => array(__('Poster', 'postify'), array('event')),
				'profile-one' => array(__('Profile card', 'postify'), array('person')),
				'quote-one'   => array(__('Quote card', 'postify'), array('testimonial')),
			);
		}

		$out = array();
		foreach ($templates as $key => $template) {
			$out[$key] = array('label' => $template[0], 'kinds' => $template[1]);
		}
		return $out;
	}

	/**
	 * Template choices for the editor: value => label.
	 *
	 * @param string $family See templates().
	 * @return array<string,string>
	 */
	public static function template_choices($family)
	{
		return wp_list_pluck(self::templates($family), 'label');
	}

	/**
	 * The template a card is drawn with: the chosen one when it suits the
	 * post's type, otherwise the first one that does.
	 *
	 * A layout switched from Products to Posts can still have "Shop card"
	 * saved; its posts get the Classic card rather than a price-less shop card.
	 *
	 * @param string $family    See templates().
	 * @param string $chosen    The saved template.
	 * @param string $post_type The post's type.
	 * @return string
	 */
	public static function template_for($family, $chosen, $post_type)
	{
		$templates = self::templates($family);
		$kind      = self::kind($post_type);
		if (isset($templates[$chosen]) && (!$templates[$chosen]['kinds'] || in_array($kind, $templates[$chosen]['kinds'], true))) {
			return $chosen;
		}
		// A template a theme added under its own name is the theme's business.
		if (!isset($templates[$chosen]) && '' !== $chosen && preg_match('/^[a-z0-9-]+$/', $chosen)) {
			return $chosen;
		}
		return 'theme-one';
	}

	/**
	 * Which post types each template suits, for the editor to narrow its
	 * choices to the layout's Post Type.
	 *
	 * @param string $family See templates().
	 * @return array<string,string[]> Template => post types; templates for any type are left out.
	 */
	public static function template_post_types($family)
	{
		$types = array_keys(PostifyFunctions::postify_post_types());
		$map   = array();
		foreach (self::templates($family) as $key => $template) {
			if (!$template['kinds']) {
				continue;
			}
			$map[$key] = array_values(array_filter($types, static function ($type) use ($template) {
				return in_array(self::kind($type), $template['kinds'], true);
			}));
		}
		return $map;
	}

	/**
	 * The content fields a layout starts with for each kind, applied in the
	 * editor when its Post Type changes.
	 *
	 * Paths are dot-separated keys into the layout's view options.
	 *
	 * @param string $kind A kind.
	 * @return array<string,mixed> Path => value.
	 */
	public static function preset($kind)
	{
		$meta = array(
			'author'   => array('select_event_fildes' => 'author', 'select_event_fildes_icon' => 'icofont-user-alt-3'),
			'date'     => array('select_event_fildes' => 'post_date', 'event_meta_fildes_date_type' => 'published', 'event_meta_fildes_date_format' => 'default', 'select_event_fildes_icon' => 'icofont-calendar'),
			'ago'      => array('select_event_fildes' => 'post_date', 'event_meta_fildes_date_type' => 'time_ago', 'event_meta_fildes_date_format' => 'default', 'select_event_fildes_icon' => 'icofont-clock-time'),
			'updated'  => array('select_event_fildes' => 'post_date', 'event_meta_fildes_date_type' => 'modified', 'event_meta_fildes_date_format' => 'default', 'select_event_fildes_icon' => 'icofont-refresh'),
			'terms'    => array('select_event_fildes' => 'taxonomy', 'postify_meta_select_taxonomy' => 'category', 'select_event_fildes_icon' => 'icofont-ui-folder'),
			'comments' => array('select_event_fildes' => 'comments', 'select_event_fildes_icon' => 'icofont-comment'),
			'reading'  => array('select_event_fildes' => 'reading_time', 'select_event_fildes_icon' => 'icofont-clock-time'),
		);
		$by_kind = array(
			// meta row, show text, words of text, show button.
			'article'     => array(array('author', 'date', 'comments'), true, 20, true),
			'page'        => array(array(), true, 20, true),
			'product'     => array(array('terms'), false, 12, false),
			'event'       => array(array(), true, 16, true),
			'course'      => array(array('author', 'terms'), true, 16, true),
			'job'         => array(array('terms', 'ago'), false, 16, true),
			'portfolio'   => array(array('terms'), false, 12, true),
			'person'      => array(array('terms'), true, 18, false),
			'testimonial' => array(array(), true, 40, false),
			'document'    => array(array('updated', 'reading'), true, 18, true),
		);
		list($fields, $text, $words, $button) = isset($by_kind[$kind]) ? $by_kind[$kind] : $by_kind['article'];
		$rules = self::rules($kind);

		$preset = array(
			'event_content_sorter.postify_event_meta.show_event_fildes'           => (bool) $fields,
			'event_content_sorter.postify_event_meta.postify_event_fildes_group'  => array_map(static function ($key) use ($meta) {
				return $meta[$key];
			}, $fields),
			'event_content_sorter.postify_event_content.show_event_content'       => $text,
			'event_content_sorter.postify_event_content.postify_content_length'   => array('all' => (string) $words, 'unit' => 'words'),
			'event_content_sorter.postify_event_content.show_read_more'           => $button,
			'event_content_sorter.postify_event_content.postify_read_label'       => $rules['label'],
			'event_read_more_button_label'                                        => $rules['label'],
			'event_price_display'                                                 => $rules['comments'],
		);

		/**
		 * Filters the content fields a layout starts with for a kind of post type.
		 *
		 * @param array  $preset Dot-separated option path => value.
		 * @param string $kind   The kind.
		 */
		return (array) apply_filters('postify_kind_preset', $preset, $kind);
	}

	/**
	 * What the editor needs: each post type's kind and each kind's preset.
	 *
	 * @return array{types:array<string,string>,presets:array<string,array>,labels:array<string,string>}
	 */
	public static function editor_data()
	{
		$types = array();
		foreach (array_keys(PostifyFunctions::postify_post_types()) as $type) {
			$types[$type] = self::kind($type);
		}
		$presets = array();
		foreach (array_unique(array_merge(array('article'), array_values($types))) as $kind) {
			$presets[$kind] = self::preset($kind);
		}
		$templates = array();
		foreach (array('grid', 'minimal_list') as $family) {
			foreach (self::templates($family) as $key => $template) {
				$templates[$family][$key] = $template['kinds'];
			}
		}
		return array(
			'types'     => $types,
			'presets'   => $presets,
			'labels'    => self::labels(),
			'templates' => $templates,
		);
	}
}
