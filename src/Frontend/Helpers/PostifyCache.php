<?php
/**
 * A cache for the post counts and ID lists behind layouts and their filters.
 *
 * A filter bar with counts runs one COUNT query per choice, on every page
 * view and every click; on a large site those add up. Results are kept as
 * transients (the object cache, when the site has a persistent one), keyed by
 * the query and a version number that goes up whenever posts, terms or post
 * meta change, so nothing stale is ever served after an edit.
 *
 * Searches are not cached: each keyword would leave a transient behind for a
 * result nobody asks for twice.
 *
 * @package Postify
 */

namespace ThemeAtelier\Postify\Frontend\Helpers;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Query result cache.
 */
class PostifyCache
{
	const VERSION_OPTION = 'postify_cache_version';

	/**
	 * Hook the invalidation in.
	 *
	 * @return void
	 */
	public static function init()
	{
		foreach (array('save_post', 'deleted_post', 'trashed_post', 'untrashed_post', 'set_object_terms', 'created_term', 'edited_term', 'delete_term', 'clean_post_cache') as $hook) {
			add_action($hook, array(__CLASS__, 'flush'), 10, 0);
		}
		foreach (array('added_post_meta', 'updated_post_meta', 'deleted_post_meta') as $hook) {
			add_action($hook, array(__CLASS__, 'flush_for_meta'), 10, 3);
		}
	}

	/**
	 * How long a result is kept, in seconds. 0 turns the cache off.
	 *
	 * Some layouts depend on the time as well as the posts (upcoming events,
	 * "the last 7 days"), so results are not kept for long.
	 *
	 * @return int
	 */
	public static function ttl()
	{
		$settings = get_option('ta_postify_options');
		$enabled  = !is_array($settings) || !isset($settings['cache_queries']) || !empty($settings['cache_queries']);

		/**
		 * Filters how long Postify keeps a post count or ID list.
		 *
		 * @param int $seconds Seconds; 0 turns the cache off. Default 15 minutes,
		 *                     or 0 when Settings › Advanced turns it off.
		 */
		return max(0, (int) apply_filters('postify_cache_ttl', $enabled ? 15 * MINUTE_IN_SECONDS : 0));
	}

	/**
	 * The cached result for a query, computing and storing it when missing.
	 *
	 * @param string   $kind    What is cached ('count', 'ids').
	 * @param array    $args    The WP_Query args.
	 * @param callable $compute Returns the result.
	 * @return mixed
	 */
	public static function remember($kind, array $args, callable $compute)
	{
		$ttl = self::ttl();
		if (!$ttl || !empty($args['s']) || (isset($args['orderby']) && 'rand' === $args['orderby'])) {
			return $compute();
		}

		// Results can depend on who is asking (private posts, a plugin's
		// access rules), so logged-in visitors share nothing.
		$key    = 'postify_' . $kind . '_' . md5(maybe_serialize($args) . '|' . self::version() . '|' . get_current_user_id() . '|' . get_locale());
		$cached = get_transient($key);
		if (false !== $cached) {
			return $cached;
		}

		$value = $compute();
		set_transient($key, $value, $ttl);
		return $value;
	}

	/**
	 * The current cache version.
	 *
	 * @return string
	 */
	public static function version()
	{
		$version = get_option(self::VERSION_OPTION);
		if (!$version) {
			$version = (string) time();
			add_option(self::VERSION_OPTION, $version, '', true);
		}
		return (string) $version;
	}

	/**
	 * Whether this request has already made the cache stale.
	 *
	 * @var bool
	 */
	private static $flushed = false;

	/**
	 * Whether something changed after that, still to be flushed.
	 *
	 * @var bool
	 */
	private static $pending = false;

	/**
	 * Make every cached result stale.
	 *
	 * The first change in a request does it at once. A bulk edit or an import
	 * fires these hooks hundreds of times, so later changes in the same request
	 * are flushed once more when it ends, rather than writing the option each
	 * time; that also covers results other requests cached in between.
	 *
	 * @param bool $now Flush now even if this request already did.
	 * @return void
	 */
	public static function flush($now = false)
	{
		if (self::$flushed && !$now) {
			if (!self::$pending) {
				self::$pending = true;
				add_action('shutdown', array(__CLASS__, 'flush_pending'));
			}
			return;
		}
		self::$flushed = true;
		update_option(self::VERSION_OPTION, uniqid('', true), true);
	}

	/**
	 * The flush left for the end of the request.
	 *
	 * @return void
	 */
	public static function flush_pending()
	{
		if (self::$pending) {
			self::$pending = false;
			self::flush(true);
		}
	}

	/**
	 * Flush on a post meta change, except the editor's own bookkeeping.
	 *
	 * @param int|int[] $meta_id  Meta ID(s).
	 * @param int       $post_id  Post ID.
	 * @param string    $meta_key Meta key.
	 * @return void
	 */
	public static function flush_for_meta($meta_id, $post_id, $meta_key)
	{
		if (in_array($meta_key, array('_edit_lock', '_edit_last', '_wp_old_slug', '_encloseme', '_pingme'), true)) {
			return;
		}
		self::flush();
	}
}
