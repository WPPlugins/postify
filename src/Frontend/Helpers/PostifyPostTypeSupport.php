<?php

namespace ThemeAtelier\Postify\Frontend\Helpers;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * Extras for post types that carry more than a title and an excerpt.
 *
 * A layout can show any public post type. Two of them are common enough, and
 * different enough from a blog post, to deserve their own handling:
 *
 * - WooCommerce products: which products (on sale, featured), stock, the
 *   catalog visibility shoppers expect, price/popularity/rating ordering, and
 *   the price, rating and Add to Cart button on each card.
 * - The Events Calendar events: upcoming or past events, ordering by the event
 *   date rather than the publish date, and the date and venue on each card.
 *
 * Everything here is keyed on the layout's post type, so a layout of posts is
 * untouched, and on the plugin being active, so a layout saved while it was
 * active degrades to a plain listing when it is not.
 *
 * @package Postify
 */
class PostifyPostTypeSupport
{
	/**
	 * Whether a layout shows WooCommerce products.
	 *
	 * @param string $post_type The layout's post type.
	 * @return bool
	 */
	public static function is_product($post_type)
	{
		return 'product' === $post_type && class_exists('WooCommerce') && function_exists('wc_get_product');
	}

	/**
	 * Whether a layout shows The Events Calendar events.
	 *
	 * @param string $post_type The layout's post type.
	 * @return bool
	 */
	public static function is_event($post_type)
	{
		return 'tribe_events' === $post_type && post_type_exists('tribe_events');
	}

	/**
	 * The "Order By" choices that only make sense for one post type.
	 *
	 * @return array<string,string[]> Order By value => post types it applies to.
	 */
	public static function orderby_post_types()
	{
		return array(
			'price'      => array('product'),
			'popularity' => array('product'),
			'rating'     => array('product'),
			'event_date' => array('tribe_events'),
		);
	}

	/**
	 * Narrow and order a layout's query for its post type.
	 *
	 * @param array  $args      WP_Query arguments built so far.
	 * @param array  $options   The layout's view options.
	 * @param string $post_type The layout's post type.
	 * @return array
	 */
	public static function query_args($args, $options, $post_type)
	{
		if (self::is_product($post_type)) {
			$tax = array();

			// What the shop itself hides: products set to "Search results
			// only" or "Hidden" in their catalog visibility.
			$tax[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array('exclude-from-catalog'),
				'operator' => 'NOT IN',
			);

			if (!empty($options['product_hide_out_of_stock']) || 'yes' === get_option('woocommerce_hide_out_of_stock_items')) {
				$tax[] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array('outofstock'),
					'operator' => 'NOT IN',
				);
			}

			$show = isset($options['product_show']) ? $options['product_show'] : 'all';
			if ('featured' === $show) {
				$tax[] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array('featured'),
					'operator' => 'IN',
				);
			} elseif ('on_sale' === $show && function_exists('wc_get_product_ids_on_sale')) {
				$on_sale          = array_map('intval', wc_get_product_ids_on_sale());
				$args['post__in'] = !empty($args['post__in']) ? array_values(array_intersect((array) $args['post__in'], $on_sale)) : $on_sale;
				if (empty($args['post__in'])) {
					$args['post__in'] = array(0);
				}
			}

			$args = self::add_tax_clauses($args, $tax);
		}

		if (self::is_event($post_type)) {
			// Missing means "all": layouts saved before this setting existed
			// listed every event, past and future.
			$period = isset($options['postify_event_period']) ? $options['postify_event_period'] : 'all';
			$now    = current_time('mysql');
			if ('upcoming' === $period) {
				$args = self::add_meta_clause($args, array(
					'key'     => '_EventEndDate',
					'value'   => $now,
					'compare' => '>=',
					'type'    => 'DATETIME',
				));
			} elseif ('past' === $period) {
				$args = self::add_meta_clause($args, array(
					'key'     => '_EventEndDate',
					'value'   => $now,
					'compare' => '<',
					'type'    => 'DATETIME',
				));
			} else {
				// The Events Calendar limits any events query without a date
				// clause to upcoming events; "all" means past ones too.
				$args['tribe_suppress_query_filters'] = true;
			}
		}

		return $args;
	}

	/**
	 * WP_Query ordering for a sort key: the layout's Order By, or a visitor's
	 * choice in a Sort filter.
	 *
	 * @param string $key   Sort key.
	 * @param string $order ASC or DESC, for keys that do not fix their own.
	 * @return array|null orderby/order (and meta_key) arguments, or null when
	 *                    the key is not one of these.
	 */
	public static function sort_args($key, $order = 'DESC')
	{
		switch ($key) {
			case 'price':
				return array('meta_key' => '_price', 'orderby' => 'meta_value_num', 'order' => $order); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Sorting products by price is what was asked for.
			case 'price_asc':
				return array('meta_key' => '_price', 'orderby' => 'meta_value_num', 'order' => 'ASC'); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- As above.
			case 'price_desc':
				return array('meta_key' => '_price', 'orderby' => 'meta_value_num', 'order' => 'DESC'); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- As above.
			case 'popularity':
				return array('meta_key' => 'total_sales', 'orderby' => 'meta_value_num', 'order' => $order); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- As above.
			case 'rating':
				return array('meta_key' => '_wc_average_rating', 'orderby' => 'meta_value_num', 'order' => $order); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- As above.
			case 'event_date':
				return array('meta_key' => '_EventStartDate', 'orderby' => 'meta_value', 'meta_type' => 'DATETIME', 'order' => $order); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Events are listed by when they happen.
			case 'event_soonest':
				return array('meta_key' => '_EventStartDate', 'orderby' => 'meta_value', 'meta_type' => 'DATETIME', 'order' => 'ASC'); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- As above.
			case 'newest':
				return array('orderby' => 'date', 'order' => 'DESC');
			case 'oldest':
				return array('orderby' => 'date', 'order' => 'ASC');
			case 'title_asc':
				return array('orderby' => 'title', 'order' => 'ASC');
			case 'title_desc':
				return array('orderby' => 'title', 'order' => 'DESC');
			case 'comments':
				return array('orderby' => 'comment_count', 'order' => 'DESC');
			case 'modified':
				return array('orderby' => 'modified', 'order' => 'DESC');
		}
		return null;
	}

	/**
	 * Choices a visitor's "Sort by" filter can offer, with the post types each
	 * applies to (none: every type).
	 *
	 * @return array<string,array{label:string,types:string[]}>
	 */
	public static function sort_choices()
	{
		return array(
			'newest'        => array('label' => __('Newest', 'postify'), 'types' => array()),
			'oldest'        => array('label' => __('Oldest', 'postify'), 'types' => array()),
			'title_asc'     => array('label' => __('Title (A–Z)', 'postify'), 'types' => array()),
			'title_desc'    => array('label' => __('Title (Z–A)', 'postify'), 'types' => array()),
			'comments'      => array('label' => __('Most commented', 'postify'), 'types' => array()),
			'modified'      => array('label' => __('Recently updated', 'postify'), 'types' => array()),
			'price_asc'     => array('label' => __('Price: low to high', 'postify'), 'types' => array('product')),
			'price_desc'    => array('label' => __('Price: high to low', 'postify'), 'types' => array('product')),
			'popularity'    => array('label' => __('Best selling', 'postify'), 'types' => array('product')),
			'rating'        => array('label' => __('Top rated', 'postify'), 'types' => array('product')),
			'event_soonest' => array('label' => __('Event date', 'postify'), 'types' => array('tribe_events')),
		);
	}

	/**
	 * The product or event details printed under a card's title.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $options The layout's view options.
	 * @return string HTML, empty for any other post type.
	 */
	public static function card_details($post, $options)
	{
		if (!$post instanceof \WP_Post) {
			return '';
		}
		$options = is_array($options) ? $options : array();
		$html    = '';

		if (self::is_product($post->post_type)) {
			$product = wc_get_product($post);
			if (!$product) {
				return '';
			}
			$parts = array();
			if (self::enabled($options, 'product_show_price')) {
				$price = $product->get_price_html();
				if ('' !== $price) {
					$sale    = $product->is_on_sale() ? '<span class="postify-product__sale">' . esc_html__('Sale', 'postify') . '</span>' : '';
					$parts[] = '<span class="postify-product__price">' . $sale . wp_kses_post($price) . '</span>';
				}
			}
			if (self::enabled($options, 'product_show_rating') && $product->get_rating_count() > 0 && function_exists('wc_get_rating_html')) {
				$parts[] = '<span class="postify-product__rating">' . wp_kses_post(wc_get_rating_html($product->get_average_rating(), $product->get_rating_count())) . '</span>';
			}
			if (self::enabled($options, 'product_show_cart')) {
				$parts[] = self::add_to_cart_button($product);
			}
			$parts = array_filter($parts);
			if ($parts) {
				$html = '<div class="postify-product">' . implode('', $parts) . '</div>';
			}
		} else {
			$html = self::kind_details($post, $options);
		}

		/**
		 * Filters the product/event details printed under a card's title.
		 *
		 * @param string   $html    The details markup.
		 * @param \WP_Post $post    The post.
		 * @param array    $options The layout's view options.
		 */
		return (string) apply_filters('postify_card_details', $html, $post, $options);
	}

	/**
	 * The details of a card that is not a WooCommerce product: an event's
	 * date and venue (from any events plugin), an Easy Digital Downloads
	 * price, a job's company, location and type, a person's role.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $options The layout's view options.
	 * @return string
	 */
	private static function kind_details($post, $options)
	{
		$kind  = PostifyPostKinds::kind($post->post_type);
		$parts = array();
		$wrap  = 'postify-' . $kind;

		if ('event' === $kind) {
			$wrap = 'postify-event';
			if (self::enabled($options, 'tec_show_date')) {
				$date = PostifyPostKinds::event_date($post);
				if ('' !== $date) {
					$parts[] = '<span class="postify-event__date"><i class="icofont-calendar"></i>' . esc_html($date) . '</span>';
				}
			}
			if (self::enabled($options, 'tec_show_venue')) {
				$venue = PostifyPostKinds::event_venue($post);
				if ('' !== $venue) {
					$parts[] = '<span class="postify-event__venue"><i class="icofont-location-pin"></i>' . esc_html($venue) . '</span>';
				}
			}
		} elseif ('product' === $kind && 'download' === $post->post_type && function_exists('edd_price')) {
			$wrap = 'postify-product';
			if (self::enabled($options, 'product_show_price')) {
				ob_start();
				edd_price($post->ID);
				$parts[] = '<span class="postify-product__price">' . wp_kses_post(ob_get_clean()) . '</span>';
			}
		} elseif ('job' === $kind) {
			$job = PostifyPostKinds::job_details($post);
			if ('' !== $job['company']) {
				$parts[] = '<span class="postify-job__company">' . esc_html($job['company']) . '</span>';
			}
			if ('' !== $job['location'] || $job['remote']) {
				$parts[] = '<span class="postify-job__location"><i class="icofont-location-pin"></i>' . esc_html('' !== $job['location'] ? $job['location'] : __('Remote', 'postify')) . '</span>';
			}
			if ('' !== $job['type']) {
				$parts[] = '<span class="postify-job__type">' . esc_html($job['type']) . '</span>';
			}
		} elseif (in_array($kind, array('person', 'testimonial'), true)) {
			$role = PostifyPostKinds::person_role($post);
			if ('' !== $role) {
				$parts[] = '<span class="postify-' . esc_attr($kind) . '__role">' . esc_html($role) . '</span>';
			}
		}

		return $parts ? '<div class="' . esc_attr($wrap) . '">' . implode('', $parts) . '</div>' : '';
	}

	/**
	 * Allowed tags for card_details() output.
	 *
	 * @return array
	 */
	public static function allowed_html()
	{
		$allowed = wp_kses_allowed_html('post');
		$allowed['a'] = array_merge(isset($allowed['a']) ? $allowed['a'] : array(), array(
			'data-quantity'    => true,
			'data-product_id'  => true,
			'data-product_sku' => true,
			'aria-label'       => true,
			'rel'              => true,
			'class'            => true,
			'href'             => true,
		));
		$allowed['bdi'] = array();
		return $allowed;
	}

	/**
	 * A toggle that defaults to on when the layout has not set it.
	 *
	 * @param array  $options The layout's view options.
	 * @param string $key     Option key.
	 * @return bool
	 */
	private static function enabled($options, $key)
	{
		return !isset($options[$key]) || !empty($options[$key]);
	}

	/**
	 * The shop's own Add to Cart link: AJAX for simple products, a link to the
	 * product for variable ones.
	 *
	 * @param \WC_Product $product The product.
	 * @return string
	 */
	public static function add_to_cart_button($product)
	{
		if (!$product->is_purchasable() && !$product->is_type('external')) {
			return '';
		}
		$ajax    = $product->supports('ajax_add_to_cart') && $product->is_purchasable() && $product->is_in_stock();
		$classes = array('button', 'postify-product__cart', 'product_type_' . $product->get_type());
		if ($ajax) {
			$classes[] = 'add_to_cart_button';
			$classes[] = 'ajax_add_to_cart';
			wp_enqueue_script('wc-add-to-cart');
		}
		$url = $product->add_to_cart_url();
		// WooCommerce builds the link from the current request, which for a
		// filter, sort or Load More is admin-ajax.php. Use the visitor's page.
		if (wp_doing_ajax() && false !== strpos($url, 'admin-ajax.php')) {
			$page = wp_get_referer();
			$url  = add_query_arg('add-to-cart', $product->get_id(), $page ? remove_query_arg('added-to-cart', $page) : $product->get_permalink());
		}
		return sprintf(
			'<a href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="%4$s" aria-label="%5$s" rel="nofollow">%6$s</a>',
			esc_url($url),
			(int) $product->get_id(),
			esc_attr($product->get_sku()),
			esc_attr(implode(' ', $classes)),
			esc_attr(wp_strip_all_tags($product->add_to_cart_description())),
			esc_html($product->add_to_cart_text())
		);
	}

	/**
	 * An event's start date (and time, unless it lasts all day).
	 *
	 * @param \WP_Post $post The event.
	 * @return string
	 */
	public static function event_date($post)
	{
		return PostifyPostKinds::event_date($post);
	}

	/**
	 * Append tax_query clauses, keeping whatever the query already has.
	 *
	 * @param array $args    WP_Query arguments.
	 * @param array $clauses Clauses to add.
	 * @return array
	 */
	public static function add_tax_clauses($args, $clauses)
	{
		if (empty($clauses)) {
			return $args;
		}
		$existing = !empty($args['tax_query']) && is_array($args['tax_query']) ? $args['tax_query'] : array();
		if (isset($existing['relation']) && 'AND' !== strtoupper($existing['relation'])) {
			// An OR group stays one clause of the new AND.
			$existing = array($existing);
		}
		unset($existing['relation']);
		$merged             = array_merge(array_values($existing), array_values($clauses));
		$merged['relation'] = 'AND';
		$args['tax_query']  = $merged; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Narrowing the listing by taxonomy is the point.
		return $args;
	}

	/**
	 * Append a meta_query clause, keeping whatever the query already has.
	 *
	 * @param array $args   WP_Query arguments.
	 * @param array $clause Clause to add.
	 * @return array
	 */
	public static function add_meta_clause($args, $clause)
	{
		$existing = !empty($args['meta_query']) && is_array($args['meta_query']) ? $args['meta_query'] : array();
		if (isset($existing['relation']) && 'AND' !== strtoupper($existing['relation'])) {
			$existing = array($existing);
		}
		unset($existing['relation']);
		$existing[]         = $clause;
		$existing['relation'] = 'AND';
		$args['meta_query'] = $existing; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Narrowing the listing by a field is the point.
		return $args;
	}
}
