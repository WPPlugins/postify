<?php

namespace ThemeAtelier\Postify\Admin\Views\Generator;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

/**
 * The Filter Posts meta-box configurations.
 *
 * @package Postify
 * @subpackage admin
 */

if (!defined('ABSPATH')) {
	die;
} // Cannot access pages directly.

/**
 * The Filter post building class.
 */
class PostifyFilterPost
{

	/**
	 * Filter Posts section metabox.
	 *
	 * @param string $prefix The metabox key.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'     => 'filter-posts',
				'title'  => esc_html__('Filter Posts', 'postify'),
				'icon'   => 'icofont-filter',
				'fields' => array(
					array(
						// Two tabs: which posts the layout lists, and the controls
						// visitors use on the page. The fields keep their own ids,
						// so they still save flat into the view options.
						'id'   => 'filter_posts_tabs',
						'type' => 'section_tab',
						'tabs' => array(
							array(
								'title'  => esc_html__('Posts', 'postify'),
								'icon'   => 'icofont-papers',
								'fields' => self::posts_fields(),
							),
							array(
								'title'  => esc_html__('Visitor Filters', 'postify'),
								'icon'   => 'icofont-filter',
								'fields' => self::visitor_fields(),
							),
						),
					),
				),
			)
		); // Filter settings section end.
	}

	/**
	 * The Posts tab: which posts the layout lists, and in what order.
	 *
	 * @return array
	 */
	private static function posts_fields()
	{
		return array(
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Source', 'postify'),
					),
					array(
						'id'       => 'postify_post_type',
						'type'     => 'select',
						'title'    => esc_html__('Post Type', 'postify'),
						'subtitle' => esc_html__('What this layout lists: posts, products, events, or any other post type on the site.', 'postify'),
						'title_help' => '<div class="postify-info-content">' . esc_html__('Every content type is listed, including the ones you or other plugins add. Options and templates that suit only one kind (prices for products, dates for events) appear when you choose it, and the card fields change to fit. Types with no page of their own, such as testimonials, are shown without a link. Hide types you never list, such as Pages, under Settings › Advanced.', 'postify') . '</div>',
						// Resolved per request: plugins register their post types on `init`.
						'options'  => 'post_types',
						// Left out of the list unless the layout already shows one.
						'hidden_options' => 'hidden_post_types',
						'default'  => 'post',
						'attributes' => array(
							'style' => 'width: 200px;',
						),
					),
					array(
						'id'    => 'event_filter',
						'type'  => 'select',
						'title' => esc_html__('Show', 'postify'),
						'subtitle' => esc_html__('Start from the latest posts, the sticky ones, posts you pick by hand, or posts related to the one being viewed.', 'postify'),
						'options' => array(
							'latest'   => esc_html__('Latest', 'postify'),
							'feature'  => esc_html__('Sticky posts only', 'postify'),
							'specific' => esc_html__('Hand-picked posts', 'postify'),
							'related'  => esc_html__('Related to the current post', 'postify'),
						),
						// Only posts can be made sticky.
						'option_post_types' => array(
							'feature' => array('post'),
						),
						'attributes' => array(
							'style' => 'width: 240px;',
						),
						'placeholder' => esc_html__('Select a filter', 'postify'),
						// "latest" is what the front end falls back to for anything that is
						// not one of the others.
						'default' => 'latest',
					),
					array(
						'id'       => 'postify_related_by',
						'type'     => 'select',
						'title'    => esc_html__('Related By', 'postify'),
						'subtitle' => esc_html__('Posts that share a term with the post being viewed. On pages that are not a single post, the latest posts show instead.', 'postify'),
						'options'  => 'related_taxonomies',
						'default'  => 'category',
						'attributes' => array(
							'style' => 'width: 240px;',
						),
						'dependency' => array('event_filter', '==', 'related'),
					),
					array(
						'id'    => 'postify_include_only_posts',
						'type'  => 'select',
						'title' => esc_html__('Posts to Show', 'postify'),
						'subtitle' => esc_html__('Pick the posts this layout shows. Drag to change their order when Order By is set to "Menu Order".', 'postify'),
						// Items of every post type a layout can show, the type named
						// beside the ones that are not posts; only the chosen type's apply.
						'options'     => 'layout_posts',
						'ajax'        => false,
						'sortable'    => true,
						'chosen'      => true,
						'multiple'    => true,
						'empty_message'	=> esc_html__('No posts found.', 'postify'),
						'query_args'  => array(
							'posts_per_page' => -1,
							'cache_results'  => false,
							'no_found_rows'  => true,
						),
						'dependency'  => array('event_filter', 'any', 'specific'),
					),
					array(
						'id'    => 'postify_exclude_post_set',
						'type'  => 'fieldset',
						'title' => esc_html__('Exclude', 'postify'),
						'subtitle' => esc_html__('Posts this layout never shows.', 'postify'),
						'class'  => 'postify_exclude_post_set',
						'fields' => array(
							array(
								'id'          => 'postify_exclude_posts',
								'type'        => 'select',
								'options'     => 'layout_posts',
								'chosen'      => true,
								'class'       => 'postify_exclude_posts',
								'multiple'    => true,
								'ajax'        => false,
								'placeholder' => esc_html__('Choose posts to exclude', 'postify'),
								'query_args'  => array(
									'posts_per_page' => -1,
									'cache_results'  => false,
									'no_found_rows'  => true,
								),
							),
							array(
								'id'      => 'postify_exclude_too',
								'type'    => 'checkbox',
								'options' => array(
									'current'            => esc_html__('The post being viewed', 'postify'),
									'password_protected' => esc_html__('Password protected posts', 'postify'),
								),
							),
						),
						'dependency' => array('event_filter', '!=', 'feature'),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Narrow Down', 'postify'),
					),
					array(
						'id'          => 'postify_query_categories',
						'type'        => 'select',
						'title'       => esc_html__('Categories', 'postify'),
						'subtitle'    => esc_html__('Leave empty for every category.', 'postify'),
						'options'     => 'categories',
						'multiple'    => true,
						'chosen'      => true,
						'placeholder' => esc_html__('All categories', 'postify'),
						'empty_message' => esc_html__('No categories found.', 'postify'),
						'post_types'  => 'taxonomy:category',
					),
					array(
						'id'          => 'postify_query_tags',
						'type'        => 'select',
						'title'       => esc_html__('Tags', 'postify'),
						'subtitle'    => esc_html__('Leave empty for every tag.', 'postify'),
						'options'     => 'tags',
						'multiple'    => true,
						'chosen'      => true,
						'placeholder' => esc_html__('All tags', 'postify'),
						'empty_message' => esc_html__('No tags found.', 'postify'),
						'post_types'  => 'taxonomy:post_tag',
					),
					array(
						'id'          => 'postify_query_terms',
						'type'        => 'select',
						'title'       => esc_html__('Terms', 'postify'),
						'subtitle'    => esc_html__('Product categories, genres, event categories… whatever this post type is organised by. Leave empty for all.', 'postify'),
						// "Genres › Fiction" for every custom taxonomy; only the
						// chosen post type's are offered.
						'options'     => 'custom_terms',
						'multiple'    => true,
						'chosen'      => true,
						'placeholder' => esc_html__('All terms', 'postify'),
						'hide_when_no_options' => true,
					),
					array(
						'id'       => 'postify_query_tax_operator',
						'type'     => 'button_set',
						'title'    => esc_html__('Terms Above', 'postify'),
						'subtitle' => esc_html__('Show only posts in the terms you chose, or every post except those.', 'postify'),
						'options'  => array(
							'IN'     => esc_html__('Show only these', 'postify'),
							'NOT IN' => esc_html__('Leave these out', 'postify'),
						),
						'default'    => 'IN',
						'dependency' => array('postify_query_terms', '()', 'postify_has_query_terms'),
					),
					array(
						'id'          => 'postify_authors',
						'type'        => 'select',
						'title'       => esc_html__('Authors', 'postify'),
						'subtitle'    => esc_html__('Leave empty for every author.', 'postify'),
						'options'     => 'authors',
						'multiple'    => true,
						'chosen'      => true,
						'placeholder' => esc_html__('All authors', 'postify'),
						'empty_message' => esc_html__('No authors found.', 'postify'),
					),
					array(
						'id'       => 'postify_authors_mode',
						'type'     => 'button_set',
						'title'    => esc_html__('Authors Above', 'postify'),
						'options'  => array(
							'include' => esc_html__('Show only theirs', 'postify'),
							'exclude' => esc_html__('Leave theirs out', 'postify'), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A choice's key, not a query argument.
						),
						'default'    => 'include',
						'dependency' => array('postify_authors', 'not-empty', ''),
					),
					array(
						'id'       => 'product_show',
						'type'     => 'button_set',
						'title'    => esc_html__('Products', 'postify'),
						'subtitle' => esc_html__('Products hidden from your shop catalog are never shown.', 'postify'),
						'options'  => array(
							'all'      => esc_html__('All', 'postify'),
							'on_sale'  => esc_html__('On sale', 'postify'),
							'featured' => esc_html__('Featured', 'postify'),
						),
						'default'    => 'all',
						'dependency' => array('postify_post_type', '==', 'product'),
					),
					array(
						'id'         => 'product_hide_out_of_stock',
						'type'       => 'switcher',
						'title'      => esc_html__('Hide Out of Stock', 'postify'),
						'subtitle'   => esc_html__('Leave out products that cannot be bought right now.', 'postify'),
						'default'    => false,
						'dependency' => array('postify_post_type', '==', 'product'),
					),
					array(
						'id'       => 'postify_event_period',
						'type'     => 'button_set',
						'title'    => esc_html__('Events', 'postify'),
						'subtitle' => esc_html__('Upcoming includes events happening now.', 'postify'),
						'options'  => array(
							'upcoming' => esc_html__('Upcoming', 'postify'),
							'past'     => esc_html__('Past', 'postify'),
							'all'      => esc_html__('All', 'postify'),
						),
						'default'    => 'upcoming',
						'dependency' => array('postify_post_type', '==', 'tribe_events'),
					),
					array(
						'id'       => 'postify_sticky_post',
						'type'     => 'button_set',
						'title'    => esc_html__('Sticky Posts', 'postify'),
						'subtitle' => esc_html__('Posts marked "Stick to the top of the blog": in their normal place, pinned first, or left out.', 'postify'),
						'options'  => array(
							'normal'   => esc_html__('Normal Order', 'postify'),
							'top_list' => esc_html__('Pin to Top', 'postify'),
							'hide'     => esc_html__('Hide', 'postify'),
						),
						'default'    => 'normal',
						'dependency' => array(
							array('event_filter', '!=', 'feature'),
							array('postify_post_type', '==', 'post'),
						),
					),
					array(
						'id'         => 'hide_event_without_thumbnail',
						'type'       => 'checkbox',
						'title'      => esc_html__('Only Posts With an Image', 'postify'),
						'subtitle' 	=> esc_html__('Skip posts without a featured image, so every card has a picture.', 'postify'),
					),
					array(
						'id'         => 'postify_limit_by_date',
						'type'       => 'switcher',
						'title'      => esc_html__('Limit by Date', 'postify'),
						'subtitle'   => esc_html__('Only posts published on a date, in a year, in a period, or in the last few days.', 'postify'),
						'default'    => false,
					),
					array(
						'id'         => 'postify_filter_by_event_start_end_date',
						'type'       => 'accordion',
						'class'      => 'padding-t-0 postify-opened-accordion',
						'accordions' => array(
							array(
								'title'  => esc_html__('Date', 'postify'),
								'icon'   => 'icofont-calendar',
								
								'fields' => array(
									array(
										'id'      => 'postify_select_start_end_date_type',
										'type'    => 'radio',
										'class'   => 'postify_column_2',
										'options' => array(
											'specific_date' => esc_html__('Specific Date', 'postify'),
											'specific_year' => esc_html__('Specific Year', 'postify'),
											'specific_period' => esc_html__('Specific Period ( From & To )', 'postify'),
											'last_days'       => esc_html__('Last … Days', 'postify'),
										),
										'default' => 'last_days',
									),
									array(
										'id'         => 'postify_select_start_end_last_days',
										'type'       => 'spinner',
										'title'      => esc_html__('Days', 'postify'),
										'subtitle'   => esc_html__('Posts published in this many days, today included.', 'postify'),
										'unit'       => esc_html__('days', 'postify'),
										'min'        => 1,
										'default'    => 30,
										'dependency' => array('postify_select_start_end_date_type', '==', 'last_days'),
									),
									array(
										'id'          => 'postify_select_start_end_date_from_to',
										'type'        => 'date',
										'title'       => esc_html__('Set Period', 'postify'),
										'from_to'     => true,
										'text_from'   => esc_html__('From:', 'postify'),
										'text_to'     => esc_html__('To:', 'postify'),
										'settings'    => array(
											'dateFormat'  => 'yy-mm-dd',
											'changeMonth' => true,
											'changeYear'  => true,
										),
										'placeholder' => esc_html__('yy-mm-dd', 'postify'),
										'dependency'  => array('postify_select_start_end_date_type', '==', 'specific_period'),
									),
									array(
										'id'          => 'postify_select_start_end_specific_date',
										'type'        => 'date',
										'title'       => esc_html__('Select Date', 'postify'),
										'settings'    => array(
											'dateFormat'  => 'yy-mm-dd',
											'changeMonth' => true,
											'changeYear'  => true,
										),
										'placeholder' => esc_html__('yy-mm-dd', 'postify'),
										'dependency'  => array('postify_select_start_end_date_type', '==', 'specific_date'),
									),
									
									array(
										'id'              => 'postify_select_start_end_specific_year',
										'type'            => 'spacing',
										'title'           => esc_html__('Set Year', 'postify'),
										'sanitize'        => 'postify_sanitize_number_array_field',
										'all'             => true,
										'all_icon'        => false,
										'all_placeholder' => gmdate('Y'),
										'show_units'      => false,
										'default'         => array(
											'all' => '2025',
										),
										'min'             => '1990',
										'dependency'      => array('postify_select_start_end_date_type', '==', 'specific_year'),
									),
								), // Fields.
							),
						), // Accordions.
						'dependency' => array('postify_limit_by_date', '==', 'true'),
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Sort & Limit', 'postify'),
					),
					array(
						'id'    => 'filter_order_by',
						'type'  => 'select',
						'title' => esc_html__('Order By', 'postify'),
						'subtitle' => esc_html__('What the posts are sorted by.', 'postify'),
						'options' => array(
							'date'           => esc_html__('Published Date', 'postify'),
							'modified'       => esc_html__('Modified Date', 'postify'),
							'title'          => esc_html__('Title', 'postify'),
							'comment_count'  => esc_html__('Comment Count', 'postify'),
							'menu_order'     => esc_html__('Menu Order', 'postify'),
							'rand'           => esc_html__('Random', 'postify'),
							'id'             => esc_html__('ID', 'postify'),
							'post_slug'      => esc_html__('Post Slug', 'postify'),
							'price'          => esc_html__('Price', 'postify'),
							'popularity'     => esc_html__('Sales (best selling)', 'postify'),
							'rating'         => esc_html__('Average Rating', 'postify'),
							'event_date'     => esc_html__('Event Date', 'postify'),
							'meta_value'     => esc_html__('Custom Field (text)', 'postify'), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- A choice's key, not a query argument.
							'meta_value_num' => esc_html__('Custom Field (number)', 'postify'),
						),
						// Shown only for the post type they belong to.
						'option_post_types' => \ThemeAtelier\Postify\Frontend\Helpers\PostifyPostTypeSupport::orderby_post_types(),
						'default' => 'date',
						'dependency' => array('postify_layout_preset', '!=', 'timeline', true),
					),
					array(
						'id'          => 'filter_order_meta_key',
						'type'        => 'text',
						'title'       => esc_html__('Custom Field Name', 'postify'),
						'subtitle'    => esc_html__('The meta key to sort by, such as "price" or "_event_date". Posts without it are left out.', 'postify'),
						'placeholder' => esc_html__('meta_key', 'postify'),
						'dependency'  => array('filter_order_by', 'any', 'meta_value,meta_value_num'),
					),
					array(
						'id'    => 'filter_order',
						'type'  => 'button_set',
						'title' => esc_html__('Order', 'postify'),
						'subtitle' => esc_html__('Descending puts the newest, highest or Z first.', 'postify'),
						'options' => array(
							'DESC' => esc_html__('Descending', 'postify'),
							'ASC'  => esc_html__('Ascending', 'postify'),
						),
						'default' => 'DESC',
					),
					array(
						'id'    => 'postify_event_limit',
						'type'  => 'spinner',
						'title' => esc_html__('Limit', 'postify'),
						'title_help' => '<div class="postify-info-content">' . esc_html__('Set the maximum number of posts to display. Leave empty to show all posts — except Carousel, Slider and horizontal Timeline, which show up to 100 because they load every post into the page at once.', 'postify') . '</div>',
						'subtitle' => esc_html__('The most posts this layout shows in total, across all pages. Leave empty for no limit (carousels, sliders and the horizontal timeline stop at 100).', 'postify'),
						'sanitize' => 'postify_sanitize_number_field',
						'default'  => 15,
						'min'      => 1,
					),
					array(
						'type'       => 'notice',
						'style'      => 'info',
						'content'    => esc_html__('With Limit empty, this layout shows up to 100 posts: it loads every post into the page at once, so a site-wide "all" would slow the page down. Set a Limit to choose another number.', 'postify'),
						'class'      => 'postify-info-box',
						'dependency' => array('postify_layout_preset', 'any', 'carousel_layout,slider', true),
					),
					array(
						'id'       => 'postify_offset',
						'type'     => 'spinner',
						'title'    => esc_html__('Skip First', 'postify'),
						'subtitle' => esc_html__('Leave out the first few posts, for example when another layout above already shows them.', 'postify'),
						'unit'     => esc_html__('posts', 'postify'),
						'sanitize' => 'postify_sanitize_number_field',
						'min'      => 0,
						'default'  => 0,
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Advanced', 'postify'),
					),
					array(
						'id'       => 'postify_meta_filter',
						'type'     => 'switcher',
						'title'    => esc_html__('Custom Field Condition', 'postify'),
						'subtitle' => esc_html__('Only posts whose custom field matches a value, such as "featured is yes" or "price below 50".', 'postify'),
						'default'  => false,
					),
					array(
						'id'          => 'postify_meta_key',
						'type'        => 'text',
						'title'       => esc_html__('Field Name', 'postify'),
						'placeholder' => esc_html__('meta_key', 'postify'),
						'dependency'  => array('postify_meta_filter', '==', 'true'),
					),
					array(
						'id'      => 'postify_meta_compare',
						'type'    => 'select',
						'title'   => esc_html__('Condition', 'postify'),
						'options' => array(
							'='          => esc_html__('is', 'postify'),
							'!='         => esc_html__('is not', 'postify'),
							'>'          => esc_html__('is greater than', 'postify'),
							'>='         => esc_html__('is at least', 'postify'),
							'<'          => esc_html__('is less than', 'postify'),
							'<='         => esc_html__('is at most', 'postify'),
							'LIKE'       => esc_html__('contains', 'postify'),
							'NOT LIKE'   => esc_html__('does not contain', 'postify'),
							'EXISTS'     => esc_html__('has any value', 'postify'),
							'NOT EXISTS' => esc_html__('is not set', 'postify'),
						),
						'default'    => '=',
						'attributes' => array(
							'style' => 'width: 200px;',
						),
						'dependency' => array('postify_meta_filter', '==', 'true'),
					),
					array(
						'id'         => 'postify_meta_value',
						'type'       => 'text',
						'title'      => esc_html__('Value', 'postify'),
						'dependency' => array(
							array('postify_meta_filter', '==', 'true'),
							array('postify_meta_compare', 'not-any', 'EXISTS,NOT EXISTS'),
						),
					),
		);
	}

	/**
	 * The Visitor Filters tab: the search box and filters shown on the page.
	 *
	 * @return array
	 */
	private static function visitor_fields()
	{
		return array(
					array(
						'id'       => 'postify_advanced_filter',
						'type'     => 'checkbox',
						'class'    => 'postify_column_2 postify_advanced_filter',
						'title'    => esc_html__('Show Visitors', 'postify'),
						'subtitle' => esc_html__('Controls on the page that let visitors find what they want. Turn on either or both.', 'postify'),
						// Each option describes what it does, so the control renders as
						// rows rather than bare tickboxes. See the `checkbox` case in
						// FieldRenderer. "Specific Date, Year or Period" used to be a
						// third option here; it is a restriction on the listing, not
						// something visitors use, and is now "Limit by Date" on the
						// Posts tab (LayoutsRest::normalize_legacy_options moves it).
						'options'  => array(
							'keyword'       => array(
								'text' => esc_html__('Search box', 'postify'),
								'desc' => esc_html__('Visitors type to search the listing.', 'postify'),
							),
							'filter_option' => array(
								'text' => esc_html__('Filters', 'postify'),
								'desc' => esc_html__('Buttons or dropdowns for categories, tags, author, date, sort order and more.', 'postify'),
							),
						),
					),
					array(
						'id'       => 'filter_bar_layout',
						'type'     => 'button_set',
						'title'    => esc_html__('Filter Bar Layout', 'postify'),
						'subtitle' => esc_html__('Inline puts the search box and dropdowns on one row, with button groups beneath. Stacked gives every filter its own row.', 'postify'),
						'options'  => array(
							'inline'  => esc_html__('Inline', 'postify'),
							'stacked' => esc_html__('Stacked', 'postify'),
						),
						'default'    => 'inline',
						'dependency' => array('postify_advanced_filter', 'any', 'keyword,filter_option'),
					),
					array(
						'id'         => 'postify_filter_by_keyword',
						'type'       => 'accordion',
						'class'      => 'padding-t-0 postify-opened-accordion',
						'accordions' => array(
							array(
								'title' => esc_html__('Search Box', 'postify'),
								'icon'  => 'icofont-key',
								'fields' => array(
									array(
										'id'         => 'postify_set_event_keyword',
										'type'       => 'text',
										'title'      => esc_html__('Fixed Keyword', 'postify'),
										'desc'   => esc_html__('Optional. Only posts matching this keyword are listed, before visitors search.', 'postify'),
									),
									array(
										'id'         => 'add_search_filter_post',
										'type'       => 'checkbox',
										'title'      => esc_html__('Show Search Bar', 'postify'),
										'desc' => esc_html__('Show the search box above the posts. Untick to keep only the fixed keyword.', 'postify'),
										'default'    => true,
									),
									array(
										'id'         => 'ajax_filter_options',
										'type'       => 'fieldset',
										'title'      => esc_html__('Search Bar', 'postify'),
										'dependency' => array('add_search_filter_post', '==', 'true', true),
										'fields'     => array(
											array(
												'id'         => 'ajax_search_filter_label',
												'type'       => 'text',
												'title'      => esc_html__('Label', 'postify'),
												'desc' => esc_html__('Set a label text displayed above or beside the search input field.', 'postify'),
											),
											array(
												'id'         => 'ajax_filter_placeholder',
												'type'       => 'text',
												'title'      => esc_html__('Placeholder', 'postify'),
												'desc' => esc_html__('Define the placeholder text shown inside the search input field.', 'postify'),
											),
											array(
												'id'      => 'postify_live_filter_align',
												'type'    => 'button_set',
												'title'   => esc_html__('Alignment', 'postify'),
												'options'    => array(
													'left'   => wp_kses(__('<i class="icofont-align-left" title="Left"></i>', 'postify'), array('i' => array('class' => array()))),
													'center' => wp_kses(__('<i class="icofont-align-center" title="Center"></i>', 'postify'), array('i' => array('class' => array()))),
													'right'  => wp_kses(__('<i class="icofont-align-right" title="Right"></i>', 'postify'), array('i' => array('class' => array()))),
												),
												'default' => 'center',
											),

											array(
												'id'       => 'search_bar_width',
												'title'    => esc_html__('Max Width', 'postify'),
												'desc' => esc_html__('Set the maximum width of the search field.', 'postify'),
												'type'     => 'dimensions',
												'height'	=> false,
											),
											
										),
									),
								),
							),
						),
						// Shown when its own filter type is on. These three rules used
						// to read "not either of the other two", which is how a set of
						// radio buttons would be written — but `postify_advanced_filter`
						// is a checkbox list, and the front end enables each key
						// independently (PostifyQueryInside loops the array; the live
						// filter does in_array()). So ticking two types hid both of their
						// panels, and ticking none showed all three.
						'dependency' => array('postify_advanced_filter', 'any', 'keyword'),
					),
					array(
						'id'         => 'postify_filter_options',
						'type'       => 'accordion',
						'class'      => 'padding-t-0 postify-opened-accordion',
						'accordions' => array(
							array(
								'title'  => esc_html__('Filters', 'postify'),
								'icon'   => "icofont-filter",
								'fields' => array(
									// The Group Fields.
									array(
										'id'     => 'filter_options_group',
										'type'   => 'group',
										'accordion_title_auto' => true,
										'fields' => array(
											array(
												'id'      => 'filter_option',
												'type'    => 'select',
												'title'   => esc_html__('Filter By', 'postify'),
												'desc' 	  => esc_html__('What visitors filter the listing by. Only what the chosen post type has is offered.', 'postify'),
												// Categories, Tags, the dates, then every custom
												// taxonomy ("Genres (Books)"), resolved per request.
												'options' => 'filter_options',
												'attributes' => array(
													'style' => 'width: 200px;',
												),
											),
											array(
												'id'       => 'postify_select_categories',
												'type'     => 'select',
												'title'    => esc_html__('Only These Categories', 'postify'),
												'desc' => esc_html__('Offer just these categories. Leave empty to offer them all.', 'postify'),
												'empty_message' => esc_html__('No categories found.', 'postify'),
												'placeholder'   => esc_html__('Select Category(s)', 'postify'),
												'options'  => 'categories',
												'query_args' => array(
													'post_type'      => 'post',
													'taxonomy'       => 'category',
													'posts_per_page' => -1,
												),
												'width'    => '300px',
												'multiple' => true,
												'sortable' => true,
												'chosen'   => true,
												'dependency'    => array('filter_option', '==', 'category'),
											),
											array(
												'id'       => 'postify_select_tags',
												'type'     => 'select',
												'title'    => esc_html__('Only These Tags', 'postify'),
												'desc' => esc_html__('Offer just these tags. Leave empty to offer them all.', 'postify'),
												'empty_message' => esc_html__('No tags found.', 'postify'),
												'placeholder'   => esc_html__('Select Tag(s)', 'postify'),
												'options'  => 'tags',
												'query_args' => array(
													'post_type'      => 'post',
													'taxonomy'       => 'post_tag',
													'posts_per_page' => -1,
												),
												'width'    => '300px',
												'multiple' => true,
												'sortable' => true,
												'chosen'   => true,
												'dependency'    => array('filter_option', '==', 'event_tag'),
											),
											array(
												'id'       => 'postify_select_terms',
												'type'     => 'select',
												'title'    => esc_html__('Only These Terms', 'postify'),
												'desc'     => esc_html__('Offer just these terms. Leave empty to offer them all. Only terms of the taxonomy chosen above apply.', 'postify'),
												'empty_message' => esc_html__('No terms found.', 'postify'),
												'placeholder'   => esc_html__('Select Term(s)', 'postify'),
												// "Genres › Fiction" for every custom taxonomy.
												'options'  => 'custom_terms',
												'width'    => '300px',
												'multiple' => true,
												'sortable' => true,
												'chosen'   => true,
												'dependency'    => array('filter_option', 'not-any', 'category,event_tag,event_timeframe,event_month,event_year,postify_author,postify_sort'),
											),
											array(
												'id'       => 'postify_select_authors',
												'type'     => 'select',
												'title'    => esc_html__('Only These Authors', 'postify'),
												'desc'     => esc_html__('Offer just these authors. Leave empty to offer everyone who has published one.', 'postify'),
												'empty_message' => esc_html__('No authors found.', 'postify'),
												'placeholder'   => esc_html__('All authors', 'postify'),
												'options'  => 'authors',
												'width'    => '300px',
												'multiple' => true,
												'sortable' => true,
												'chosen'   => true,
												'dependency' => array('filter_option', '==', 'postify_author'),
											),
											array(
												'id'       => 'postify_sort_choices',
												'type'     => 'select',
												'title'    => esc_html__('Sort Choices', 'postify'),
												'desc'     => esc_html__('The orders visitors can pick from. Leave empty for newest, oldest and title.', 'postify'),
												'placeholder' => esc_html__('Newest, oldest, title', 'postify'),
												'options'  => 'sort_choices',
												'multiple' => true,
												'sortable' => true,
												'chosen'   => true,
												'dependency' => array('filter_option', '==', 'postify_sort'),
											),
											array(
												'id'       => 'select_start_end_date_type',
												'type'     => 'select',
												'title'    => esc_html__('Choose Timeframe(s)', 'postify'),
												'subtitle' => esc_html__('Choose publish-date timeframes to filter posts by. Leave empty to include posts from any timeframe.', 'postify'),
												'placeholder' => esc_html__('Select Timeframe', 'postify'),
												'options' => array(
													'yesterday'  => esc_html__('Yesterday', 'postify'),
													'today_only' => esc_html__('Today Only', 'postify'),
													'this_week'  => esc_html__('This Week', 'postify'),
													'this_month' => esc_html__('This Month', 'postify'),
													'this_year'  => esc_html__('This Year', 'postify'),
													'week_ago'   => esc_html__('1 Week ago to today', 'postify'),
													'month_ago'  => esc_html__('1 month ago to today', 'postify'),
													'year_ago'   => esc_html__('1 year ago to today', 'postify'),
												),
												'multiple' => true,
												'sortable' => true,
												'chosen'   => true,
												'dependency' => array('filter_option', '==', 'event_timeframe'),
											),
											array(
												'id'       => 'select_event_month',
												'type'     => 'select',
												'title'    => esc_html__('Choose Month(s)', 'postify'),
												'subtitle' => esc_html__('Choose publish months to filter posts by. Leave empty to include posts from any month.', 'postify'),
												'placeholder' => esc_html__('Select Month', 'postify'),
												'options' => array(
													'january'  => esc_html__('January', 'postify'),
													'february'  => esc_html__('February', 'postify'),
													'march'  => esc_html__('March', 'postify'),
													'april'  => esc_html__('April', 'postify'),
													'may'  => esc_html__('May', 'postify'),
													'june'  => esc_html__('June', 'postify'),
													'july'  => esc_html__('July', 'postify'),
													'august'  => esc_html__('August', 'postify'),
													'september'  => esc_html__('September', 'postify'),
													'october'  => esc_html__('October', 'postify'),
													'november'  => esc_html__('November', 'postify'),
													'december'  => esc_html__('December', 'postify'),
												),
												'multiple' => true,
												'sortable' => true,
												'chosen'   => true,
												'dependency' => array('filter_option', '==', 'event_month'),
											),
											array(
												'id'       => 'select_event_year',
												'type'     => 'select',
												'title'    => esc_html__('Choose Year(s)', 'postify'),
												'subtitle' => esc_html__('Choose publish years to filter posts by. Leave empty to include posts from every year.', 'postify'),
												'placeholder' => esc_html__('Select Year', 'postify'),
												'empty_message' => esc_html__('No post years found.', 'postify'),
												// Years with published items of any post type a layout can show.
												'options'  => 'post_years',
												'multiple' => true,
												'sortable' => true,
												'chosen'   => true,
												'dependency' => array('filter_option', '==', 'event_year'),
											),
											array(
												'id'      => 'filter_option_operator',
												'subtitle' => esc_html__('How several selections combine: IN shows posts matching one of them, AND only posts matching every one.', 'postify'),
												'type'    => 'select',
												'title'   => esc_html__('Match', 'postify'),
												'title_help' => '<div class="postify-info-contnet">' . esc_html__('IN - Show posts which belong to one or more of the terms', 'postify') . '<br>' . esc_html__('AND - Show posts which match all terms', 'postify') . '<br>' . esc_html__('NOT IN - Show posts which don\'t match the terms', 'postify') . '</div>',
												'options' => array(
													'IN'     => esc_html__('IN', 'postify'),
													'AND'    => esc_html__('AND', 'postify'),
													'NOT IN' => esc_html__('NOT IN', 'postify'),
												),
												'default' => 'IN',
												'dependency' => array('filter_option', 'not-any', 'event_timeframe,event_month,event_year,postify_author,postify_sort'),
											),
											array(
												'id'    => 'add_filter_option_event',
												'type'  => 'checkbox',
												'title' => esc_html__('Show to Visitors', 'postify'),
												'desc' => esc_html__('Untick to only narrow the listing to the choices above, without showing a filter.', 'postify'),
												'dependency' => array('filter_option', '!=', ''),
											),
											array(
												'id'     => 'ajax_filter_options',
												'type'   => 'fieldset',
												'title'  => esc_html__('Appearance', 'postify'),
												'class'  => 'ajax_live_filter_fieldset',
												'dependency' => array('add_filter_option_event', '==', 'true'),
												'fields' => array(
													array(
														'id'       => 'ajax_filter_style',
														'type'     => 'layout_preset',
														'title'    => esc_html__('Style', 'postify'),
														'subtitle' => esc_html__('Buttons suit a handful of choices; a dropdown suits a long list.', 'postify'),
														'class'    => 'filter_type',
														'options' => array(
															'fl_btn'  => array(
																'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/filter-type/button.svg',
																'text'  => esc_html__('Button', 'postify'),
															),
															'fl_dropdown' => array(
																'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/filter-type/dropdown.svg',
																'text'  => esc_html__('Dropdown', 'postify'),
																'pro_only' => true,
															),
															'fl_radio' => array(
																'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/filter-type/radio.svg',
																'text'  => esc_html__('Radio', 'postify'),
																'pro_only' => true,
															),
															'fl_checkbox' => array(
																'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/filter-type/check.svg',
																'text'  => esc_html__('Checkbox', 'postify'),
																'pro_only' => true,
															),
														),
														'default' => 'fl_btn',
													),
													array(
														'id'      => 'ajax_filter_icon',
														'class'   => 'select_event_filter_icon',
														'type'    => 'icon',
														'title'   => esc_html__('Filter Icon', 'postify'),
														'subtitle' => esc_html__('Select an icon for the filter button.', 'postify'),
														'default' => 'icofont-filter',
														'dependency' => array('ajax_filter_style', 'any', 'fl_btn,fl_dropdown'),
													),
													array(
														'id'       => 'postify_filter_btn_color',
														'type'     => 'color_group',
														'title'    => esc_html__('Button Color', 'postify'),
														'subtitle' => esc_html__('Set the color for the button text, border, background, and hover states.', 'postify'),
														'dependency' => array('ajax_filter_style', '==', 'fl_btn'),
														'options'  => array(
															'text_color'        => esc_html__('Text', 'postify'),
															'text_acolor'       => esc_html__('Text Active', 'postify'),
															'border_color'      => esc_html__('Border', 'postify'),
															'border_acolor'     => esc_html__('Border Active', 'postify'),
															'background'        => esc_html__('Background', 'postify'),
															'active_background' => esc_html__('Active Background', 'postify'),
														),
													),
													array(
														'id'       => 'ajax_filter_label',
														'type'     => 'text',
														'title'    => esc_html__('Label', 'postify'),
														'subtitle' => esc_html__('Enter the label to show before the live filter.', 'postify'),
													),
													array(
														'id'       => 'ajax_rename_all_text',
														'type'     => 'text',
														'title'    => esc_html__('"All" Option', 'postify'),
														'subtitle' => esc_html__('The choice that clears this filter. Leave empty to hide it.', 'postify'),
														'default'  => esc_html__('All', 'postify'),
														'dependency' => array('ajax_filter_style', '!=', 'fl_checkbox'),
													),
													array(
														'id'       => 'ajax_hide_empty',
														'type'     => 'checkbox',
														'title'    => esc_html__('Hide Empty Choices', 'postify'),
														'subtitle' => esc_html__('Leave out choices with no posts, such as an unused "Uncategorized".', 'postify'),
													),
													array(
														'id'       => 'ajax_show_count',
														'type'     => 'checkbox',
														'title'    => esc_html__('Show Post Count', 'postify'),
														'subtitle' => esc_html__('Show how many posts each choice has. Not shown for Sort.', 'postify'),
														'default'  => true,
													),
													array(
														'id'       => 'postify_live_filter_align',
														'type'     => 'button_set',
														'title'    => esc_html__('Alignment', 'postify'),
														'subtitle' => esc_html__('Set alignment of the live filter buttons.', 'postify'),
														'options'  => array(
															'left'   => wp_kses(__('<i class="icofont-align-left" title="Left"></i>', 'postify'), array('i' => array('class' => array()))),
															'center' => wp_kses(__('<i class="icofont-align-center" title="Center"></i>', 'postify'), array('i' => array('class' => array()))),
															'right'  => wp_kses(__('<i class="icofont-align-right" title="Right"></i>', 'postify'), array('i' => array('class' => array()))),
														),
														'dependency' => array('ajax_filter_style', '!=', 'fl_dropdown'),
														'default' => 'center',
													),
												),
											),
										),
										// A new layout: categories as buttons, and the
										// tags (of which a blog soon has dozens) in a
										// dropdown, so the bar never becomes a wall of buttons.
										'default'   => array(
											array(
												'filter_option' => 'category',
												'filter_option_operator' => 'IN',
												'add_orderby_filter_post' => true,
												'add_filter_option_event' => true,
												'ajax_filter_options' => array(
													'ajax_filter_style' => 'fl_btn',
													'ajax_filter_icon' => '',
													'ajax_rename_all_text' => esc_html__('All', 'postify'),
													'ajax_hide_empty' => true,
													'ajax_show_count' => false,
													'postify_live_filter_align' => 'left',
												)
											),
											array(
												'filter_option' => 'event_tag',
												'filter_option_operator' => 'IN',
												'add_orderby_filter_post' => true,
												'add_filter_option_event' => true,
												'ajax_filter_options' => array(
													'ajax_filter_style' => 'fl_dropdown',
													'ajax_filter_icon' => 'icofont-tags',
													'ajax_rename_all_text' => esc_html__('All tags', 'postify'),
													'ajax_hide_empty' => true,
													'ajax_show_count' => true,
												)
											),
										),
									), // Group field end.

									array(
										'id'       => 'filter_option_columns',
										'type'     => 'column',
										'title'    => esc_html__('Filters Per Row', 'postify'),
										'desc' => esc_html__('Set the number of column(s) in different devices for a responsive view.', 'postify'),
										'title_help' => '<i class="icofont-imac"></i> <b>' . esc_html__('Large Desktop', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 1200px<br>' . '<i class="icofont-monitor"></i> <b>' . esc_html__('Desktop', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 992px<br>' . '<i class="icofont-laptop-alt"></i> <b>' . esc_html__('Tablet', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 768px<br>' .
											'<i class="icofont-ipad"></i> <b>' . esc_html__('Mobile Landscape', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 576px<br>' . '<i class="icofont-android-tablet"></i> <b>' . esc_html__('Mobile', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &lt;= 576px',
										'default'  => array(
											'lg_desktop'       => '1',
											'desktop'          => '1',
											'tablet'           => '1',
											'mobile_landscape' => '1',
											'mobile'           => '1',
										),
										'min'      => '1',
										'dependency' => array('filter_bar_layout', '==', 'stacked'),
									),
									array(
										'id'              => 'margin_between_filter',
										'type'            => 'spacing',
										'title'           => esc_html__('Space Between Filters', 'postify'),
										'desc' => esc_html__('Adjust the spacing between each filter column. Use px values only.', 'postify'),
										'all_placeholder' => esc_html__('Margin', 'postify'),
										'all'             => true,
										'all_icon'        => '<i class="icofont-drag"></i>',
										'units'           => array('px'),
										'default'         => array(
											'all' => '20',
										),
									),

								), // Fields array.
							),
						), // Accordions end.
						'dependency' => array('postify_advanced_filter', 'any', 'filter_option'),
					),
					array(
						'id'       => 'advance_filter_reset_button',
						'type'     => 'switcher',
						'title'    => esc_html__('Reset Link', 'postify'),
						'subtitle' => esc_html__('A link that clears the search and every filter. It appears once something is chosen.', 'postify'),
						'text_on'  => esc_html__('Enabled', 'postify'),
						'text_off' => esc_html__('Disabled', 'postify'),
						'text_width' => 100,
						'default'  => true,
						'dependency' => array('postify_advanced_filter', 'any', 'filter_option,keyword'),
					),

					array(
						'id'       => 'advance_filter_wrapper_margin',
						'type'     => 'spacing',
						'title'    => esc_html__('Space Below Filters', 'postify'),
						'subtitle' => esc_html__('The gap between the filter bar and the posts.', 'postify'),
						'left'     => false,
						'top'      => false,
						'right'    => false,
						'default'  => array(
							'top'    => '0',
							'right'  => '0',
							'bottom' => '30',
							'left'   => '0',
							'unit'   => 'px',
						),
						'dependency' => array('postify_advanced_filter', 'any', 'keyword,filter_option'),
					),

					array(
						'id'       => 'show_hide_filter_button',
						'type'     => 'switcher',
						'title'    => esc_html__('Collapse Filters', 'postify'),
						'subtitle' => esc_html__('Hide the filters behind a button beside the search box. Handy on long filter bars.', 'postify'),
						'text_on'  => esc_html__('Show', 'postify'),
						'text_off' => esc_html__('Hide', 'postify'),
						'text_width' => 75,
						'dependency' => array('add_search_filter_post|postify_advanced_filter', '==|any', 'true|filter_option'),
					),

					array(
						'id'       => 'show_button_text',
						'type'     => 'text',
						'title'    => esc_html__('Show Button Text', 'postify'),
						'subtitle' => esc_html__('Text displayed on the button when the filter is hidden.', 'postify'),
						'default'  => esc_html__('Show Filter', 'postify'),
						'dependency' => array(
							array('postify_advanced_filter', 'any', 'keyword,filter_option'),
							array('add_search_filter_post', '==', true),
							array('show_hide_filter_button', '==', true),
						),
					),

					array(
						'id'       => 'hide_button_text',
						'type'     => 'text',
						'title'    => esc_html__('Hide Button Text', 'postify'),
						'subtitle' => esc_html__('Text displayed on the button when the filter is visible.', 'postify'),
						'default'  => esc_html__('Hide Filter', 'postify'),
						'dependency' => array(
							array('postify_advanced_filter', 'any', 'keyword,filter_option'),
							array('add_search_filter_post', '==', true),
							array('show_hide_filter_button', '==', true),
						),
					),

					array(
						'id'       => 'show_hide_filter_button_background',
						'type'     => 'color_group',
						'title'    => esc_html__('Show/Hide Toggle Colors', 'postify'),
						'subtitle' => esc_html__('Set the color and hover color for the Show/Hide filter button.', 'postify'),
						'options'  => array(
							'text'       => esc_html__('Color', 'postify'),
							'hover_text' => esc_html__('Hover Color', 'postify'),
							'color'       => esc_html__('Background', 'postify'),
							'hover_color' => esc_html__('Hover Background', 'postify'),
						),
						'dependency' => array(
							array('postify_advanced_filter', 'any', 'keyword,filter_option'),
							array('add_search_filter_post', '==', true),
							array('show_hide_filter_button', '==', true),
						),
					),
		);
	}
}
