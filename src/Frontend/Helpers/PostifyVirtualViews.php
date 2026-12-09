<?php
/**
 * Views that are not `postify_view` posts.
 *
 * The templates, the query builder and every AJAX handler read a layout's
 * settings by view ID through post meta. A view assembled somewhere else — a
 * Postify 1.x shortcode's attributes, an Elementor widget's controls — gets
 * an ID no real post can have, and its settings are answered for that ID
 * through `get_post_metadata`, so all of that code works on it unchanged.
 *
 * An integration whose views must keep working in later requests (Load More,
 * live filters, pagination, popups) hooks `postify_resolve_virtual_view` and
 * registers the view again when it recognises the ID.
 *
 * @package Postify
 */

namespace ThemeAtelier\Postify\Frontend\Helpers;

use ThemeAtelier\Postify\Admin\Rest\AbstractRestController;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Registry of virtual views for the current request.
 */
class PostifyVirtualViews
{
	/**
	 * Views registered in this request: ID => meta key => value.
	 *
	 * @var array<int,array<string,array>>
	 */
	private static $views = array();

	/**
	 * Register a view's settings under an ID.
	 *
	 * @param int   $id      Virtual view ID.
	 * @param array $layouts What a view stores under `ta_postify_layouts`.
	 * @param array $options What a view stores under `ta_postify_view_options`.
	 * @return void
	 */
	public static function register($id, array $layouts, array $options)
	{
		self::$views[(int) $id] = array(
			'ta_postify_layouts'      => $layouts,
			'ta_postify_view_options' => $options,
		);

		// Checked each time rather than remembered: whatever unhooks it, the
		// next registration hooks it again.
		if (false === has_filter('get_post_metadata', array(__CLASS__, 'virtual_meta'))) {
			add_filter('get_post_metadata', array(__CLASS__, 'virtual_meta'), 10, 4);
		}
	}

	/**
	 * Whether an ID is a view registered in this request.
	 *
	 * @param int $id View ID.
	 * @return bool
	 */
	public static function has($id)
	{
		return isset(self::$views[(int) $id]);
	}

	/**
	 * Make an ID's settings readable if it belongs to a virtual view.
	 *
	 * @param int $id View ID from a request.
	 * @return bool Whether the ID is now a registered virtual view.
	 */
	public static function resolve($id)
	{
		$id = (int) $id;
		if (!$id) {
			return false;
		}
		if (self::has($id)) {
			return true;
		}

		/**
		 * Recognise a virtual view ID and register its settings.
		 *
		 * Return true after calling PostifyVirtualViews::register() for the ID.
		 *
		 * @param bool $resolved Whether an earlier callback resolved it.
		 * @param int  $id       The view ID from the request.
		 */
		return (bool) apply_filters('postify_resolve_virtual_view', false, $id) && self::has($id);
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
	 * The settings of a brand new view, as the layout editor would save them.
	 *
	 * @return array{0:array,1:array} [layouts, options]
	 */
	public static function defaults()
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
}
