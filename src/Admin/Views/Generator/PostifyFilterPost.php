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
		// Build the "Choose Year(s)" options from the years that actually have
		// published posts (deduped, newest → oldest).
		$postify_year_options = array();
		if (class_exists('\ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions')) {
			foreach (\ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions::postify_get_post_years() as $postify_year) {
				$postify_year_options[$postify_year] = $postify_year;
			}
		}

		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'     => 'filter-posts',
				'title'  => esc_html__('Filter Posts', 'postify'),
				'icon'   => 'icofont-filter',
				'fields' => array(
					array(
						'id'    => 'event_filter',
						'type'  => 'select',
						'title' => esc_html__('Filter Posts', 'postify'),
						'title_help' => esc_html__('Select how posts should be chosen: the latest posts, sticky (featured) posts, or posts you pick by hand.', 'postify') . ' <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/filter-posts/?ref=1') . '">' . esc_html__('Open Docs', 'postify') . '</a> <a class="tooltip_btn_secondary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'specific-posts/?ref=1') . '">' . esc_html__('Open Demo', 'postify') . '</a>',
						'subtitle' => esc_html__('Filter the posts you want to show.', 'postify'),
						'options' => array(
							'latest'   => esc_html__('Latest', 'postify'),
							'feature'  => esc_html__('Featured (Sticky)', 'postify'),
							'specific' => esc_html__('Specific', 'postify'),
						),
						'attributes' => array(
							'style' => 'width: 200px;',
						),
						'placeholder' => esc_html__('Select a filter', 'postify'),
						// "latest" is what the front end falls back to for anything that is
						// not "feature" or "specific".
						'default' => 'latest',
					),
					array(
						'id'    => 'postify_include_only_posts',
						'type'  => 'select',
						'title' => esc_html__('Include Only', 'postify'),
						'subtitle' => esc_html__('Manually choose specific posts to include in the listing. Only selected posts will be shown.', 'postify'),
						'options'     => 'posts',
						'ajax'        => false,
						'sortable'    => true,
						'chosen'      => true,
						'multiple'    => true,
						'empty_message'	=> esc_html__('No posts found.', 'postify'),
						'query_args'  => array(
							'post_type'      => 'post',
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
						'subtitle' => esc_html__('Exclude selected posts from appearing in the listing.', 'postify'),
						'class'  => 'postify_exclude_post_set',
						'fields' => array(
							array(
								'id'          => 'postify_exclude_posts',
								'type'        => 'select',
								'options'     => 'posts',
								'chosen'      => true,
								'class'       => 'postify_exclude_posts',
								'multiple'    => true,
								'ajax'        => false,
								'placeholder' => esc_html__('Choose posts to exclude', 'postify'),
								'query_args'  => array(
									'post_type'      => 'post',
									'posts_per_page' => -1,
									'cache_results'  => false,
									'no_found_rows'  => true,
								),
								'dependency' => array('postify_include_only_posts', '==', '', true),
							),
							array(
								'id'      => 'postify_exclude_too',
								'type'    => 'checkbox',
								'options' => array(
									'current'            => esc_html__('Current Post', 'postify'),
									'password_protected' => esc_html__('Password Protected Posts', 'postify'),
								),
							),
						),
						'dependency' => array('event_filter', 'any', 'specific'),
					),
					array(
						'id'       => 'postify_sticky_post',
						'type'     => 'button_set',
						'title'    => esc_html__('Sticky Posts', 'postify'),
						'subtitle' => esc_html__('Choose how posts marked "Stick to the top of the blog" are shown.', 'postify'),
						'options'  => array(
							'normal'   => esc_html__('Normal Order', 'postify'),
							'top_list' => esc_html__('Pin to Top', 'postify'),
							'hide'     => esc_html__('Hide', 'postify'),
						),
						'default'    => 'normal',
						'dependency' => array('event_filter', '!=', 'feature'),
					),
					array(
						'id'         => 'hide_event_without_thumbnail',
						'type'       => 'checkbox',
						'title'      => esc_html__('Hide Posts Without Featured Images', 'postify'),
						'subtitle' 	=> esc_html__('Hide posts that have no featured image.', 'postify'),
					),
					array(
						'id'    => 'filter_order_by',
						'type'  => 'select',
						'title' => esc_html__('Order By', 'postify'),
						'subtitle' => esc_html__('Set a order by option.', 'postify'),
						'options' => array(
							'id'            => esc_html__('ID', 'postify'),
							'title'         => esc_html__('Title', 'postify'),
							'date'          => esc_html__('Published Date', 'postify'),
							'modified'      => esc_html__('Modified Date', 'postify'),
							'post_slug'     => esc_html__('Post Slug', 'postify'),
							'comment_count' => esc_html__('Comment Count', 'postify'),
							'menu_order'    => esc_html__('Menu Order', 'postify'),
							'rand'          => esc_html__('Random', 'postify'),
						),
						'default' => 'date',
						'dependency' => array('postify_layout_preset', '!=', 'timeline', true),
					),
					array(
						'id'    => 'filter_order',
						'type'  => 'select',
						'title' => esc_html__('Order', 'postify'),
						'subtitle' => esc_html__('Choose ascending or descending order for posts.', 'postify'),
						'options' => array(
							'ASC'  => esc_html__('Ascending', 'postify'),
							'DESC' => esc_html__('Descending', 'postify'),
						),
						'default' => 'DESC',
					),
					array(
						'id'    => 'postify_event_limit',
						'type'  => 'spinner',
						'title' => esc_html__('Limit', 'postify'),
						'title_help' => '<div class="postify-info-content">' . esc_html__('Set the maximum number of posts to display. Leave empty to show all posts.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/filter-posts/?ref=1') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'subtitle' => esc_html__('Set the total number of posts to display.', 'postify'),
						'sanitize' => 'postify_sanitize_number_field',
						'default'  => 15,
						'min'      => 1,
					),
					array(
						'id'         => 'seo_schema',
						'type'       => 'switcher',
						'title'      => esc_html__('SEO Schema Markup', 'postify'),
						'subtitle' 	=> esc_html__('Enable/Disable schema markup.', 'postify'),
						'title_help' => '<div class="postify-info-label">' . esc_html__('Schema Markup', 'postify') . '</div><div class="postify-info-content">'.__('<b>Schema Markup</b> adds structured data (an ItemList of BlogPosting) to your post showcase, helping search engines understand and display it.','postify').'</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/advanced/?ref=1') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'text_on'    => esc_html__('Enabled', 'postify'),
						'text_off'   => esc_html__('Disabled', 'postify'),
						'text_width' => 100,
						'default'    => true,
					),
					array(
						'type'    => 'subheading',
						'content' => esc_html__('Filtering', 'postify'),
					),
					array(
						'id'       => 'postify_advanced_filter',
						'type'     => 'checkbox',
						'class'    => 'postify_column_2 postify_advanced_filter',
						'title'    => esc_html__('Filter Type', 'postify'),
						'title_help' => '<div class="postify-info-label">' . esc_html__('Filter Type', 'postify') . '</div> <div>'.__('Enable <b>Keyword Search</b> to let visitors filter posts by search terms with a search bar. Enable <b>Advanced Filtering</b> to add filters such as categories, tags, timeframe, month and year.', 'postify').'</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'ajax-live-filter/?ref=1') . '">' . esc_html__('Demo', 'postify') . '</a> <a class="tooltip_btn_secondary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/filter-posts/?ref=1') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
						'subtitle' => esc_html__('Turn on the ways visitors can narrow this listing. Each one you enable adds its own settings below. They work together — enabling two gives visitors both.', 'postify'),
						// Each option describes what it does, so the control renders as
						// rows rather than three bare tickboxes whose labels are the only
						// clue. See the `checkbox` case in FieldRenderer: an option that
						// carries `text`/`desc` gets the row treatment, a plain string
						// stays an ordinary checkbox.
						'options'  => array(
							'keyword'         => array(
								'text' => esc_html__('Keyword Search', 'postify'),
								'desc' => esc_html__('A search box visitors type into, and a fixed keyword to narrow the listing before they do.', 'postify'),
							),
							'filter_option'   => array(
								'text' => esc_html__('Advanced Filtering', 'postify'),
								'desc' => esc_html__('Filter controls built from your post data — categories, tags, timeframe, month or year.', 'postify'),
							),
							'event_start_end' => array(
								'text' => esc_html__('Specific Date, Year or Period', 'postify'),
								'desc' => esc_html__('Restrict the listing to one date, one year, or a period you choose.', 'postify'),
							),
						),
					),
					array(
						'id'         => 'postify_filter_by_keyword',
						'type'       => 'accordion',
						'class'      => 'padding-t-0 postify-opened-accordion',
						'accordions' => array(
							array(
								'title' => esc_html__('Keyword Search or Filter', 'postify'),
								'icon'  => 'icofont-key',
								'fields' => array(
									array(
										'id'         => 'postify_set_event_keyword',
										'type'       => 'text',
										'title'      => esc_html__('Type Keyword', 'postify'),
										'desc'   => esc_html__('Enter a keyword to display posts that match this keyword.', 'postify'),
										'title_help' => '<div class="postify-info-content">' . esc_html__('Enter a keyword to search post titles and content.', 'postify') . '</div> <a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/filter-posts/?ref=1#advanced-filtering-keyword-search') . '">' . esc_html__('Open Docs', 'postify') . '</a> <a class="tooltip_btn_secondary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'ajax-live-filter/') . '">' . esc_html__('Demo', 'postify') . '</a>',
									),
									array(
										'id'         => 'add_search_filter_post',
										'type'       => 'checkbox',
										'title'      => esc_html__('Show Search Bar', 'postify'),
										'desc' => esc_html__('Check this option to display a keyword search input for filtering posts.', 'postify'),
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
								'title'  => esc_html__('Advanced Filtering', 'postify'),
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
												'title'   => esc_html__('Select Option', 'postify'),
												'desc' 	  => esc_html__('Select which post data you want to filter by.', 'postify'),
												'options' => array(
													'category'        => esc_html__('Categories', 'postify'),
													'event_tag'       => esc_html__('Tags', 'postify'),
													'event_timeframe' => esc_html__('Post Timeframe', 'postify'),
													'event_month'     => esc_html__('Post Month', 'postify'),
													'event_year'      => esc_html__('Post Year', 'postify'),
												),
												'attributes' => array(
													'style' => 'width: 200px;',
												),
											),
											array(
												'id'       => 'postify_select_categories',
												'type'     => 'select',
												'title'    => esc_html__('Choose Category(s)', 'postify'),
												'desc' => esc_html__('Choose the category(s) to show posts from. Leave empty to display posts from all categories.', 'postify'),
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
												'title'    => esc_html__('Choose Tag(s)', 'postify'),
												'desc' => esc_html__('Choose the tags to show posts from. Leave empty to include posts from all tags.', 'postify'),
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
												'options'  => $postify_year_options,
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
												'title_help' => '<div class="postify-info-contnet">' . esc_html__('IN - Show posts which belong to one or more of the terms', 'postify') . '<br>' . esc_html__('AND - Show posts which match all terms', 'postify') . '<br>' . esc_html__('NOT IN - Show posts which don\'t match the terms', 'postify') . '</div><a class="tooltip_btn_primary" target="_blank" href="' . esc_url(POSTIFY_DEMO_URL . 'docs/filter-posts/?ref=1#advanced-filtering-taxonomy') . '">' . esc_html__('Open Docs', 'postify') . '</a>',
												'options' => array(
													'IN'     => esc_html__('IN', 'postify'),
													'AND'    => esc_html__('AND', 'postify'),
													'NOT IN' => esc_html__('NOT IN', 'postify'),
												),
												'default' => 'IN',
												'dependency' => array('filter_option', 'not-any', 'event_timeframe,event_month,event_year'),
											),
											array(
												'id'    => 'add_filter_option_event',
												'type'  => 'checkbox',
												'title' => esc_html__('Show Ajax Live Filter', 'postify'),
												'desc' => esc_html__('Check this option to show this filter to visitors as an Ajax live filter.', 'postify'),
												'dependency' => array('filter_option', '!=', ''),
											),
											array(
												'id'     => 'ajax_filter_options',
												'type'   => 'fieldset',
												'title'  => esc_html__('Ajax Live Filter Options', 'postify'),
												'class'  => 'ajax_live_filter_fieldset',
												'dependency' => array('add_filter_option_event', '==', 'true'),
												'fields' => array(
													array(
														'id'       => 'ajax_filter_style',
														'type'     => 'layout_preset',
														'title'    => esc_html__('Filter Type', 'postify'),
														'subtitle' => esc_html__('Select a type for live filter.', 'postify'),
														'class'    => 'filter_type',
														'options' => array(
															'fl_btn'  => array(
																'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/filter-type/button.svg',
																'text'  => esc_html__('Button', 'postify'),
																'option_demo_url' => POSTIFY_DEMO_URL . 'posts-carousel/#button',
															),
															'fl_dropdown' => array(
																'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/filter-type/dropdown.svg',
																'text'  => esc_html__('Dropdown', 'postify'),
																'option_demo_url' => POSTIFY_DEMO_URL . 'ajax-live-filter/',
																'pro_only' => true,
															),
															'fl_radio' => array(
																'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/filter-type/radio.svg',
																'text'  => esc_html__('Radio', 'postify'),
																'option_demo_url' => POSTIFY_DEMO_URL . 'posts-list/',
																'pro_only' => true,
															),
															'fl_checkbox' => array(
																'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/filter-type/check.svg',
																'text'  => esc_html__('Checkbox', 'postify'),
																'option_demo_url' => POSTIFY_DEMO_URL . 'center-carousel/#checkbox',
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
														'title'    => esc_html__('Rename "All" Text', 'postify'),
														'subtitle' => esc_html__('Rename the "All" text shown in the filter. Leave empty to hide.', 'postify'),
														'default'  => esc_html__('All', 'postify'),
														'dependency' => array('ajax_filter_style', '!=', 'fl_checkbox'),
													),
													array(
														'id'       => 'ajax_hide_empty',
														'type'     => 'checkbox',
														'title'    => esc_html__('Hide Empty Option(s)', 'postify'),
														'subtitle' => esc_html__('Check to hide filter options with no posts.', 'postify'),
													),
													array(
														'id'       => 'ajax_show_count',
														'type'     => 'checkbox',
														'title'    => esc_html__('Show Post Count', 'postify'),
														'subtitle' => esc_html__('Check to show the number of posts for each filter option.', 'postify'),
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
										'default'   => array(
											array(
												'filter_option' => 'category',
												'filter_option_operator' => 'IN',
												'add_orderby_filter_post' => true,
												'add_filter_option_event' => true,
												'ajax_filter_options' => array(
													'ajax_filter_style' => 'fl_btn',
													'ajax_filter_icon' => 'icofont-ui-folder',
													'ajax_rename_all_text' => esc_html__('All Category', 'postify'),
													'ajax_show_count' => true,
												)
											),
											array(
												'filter_option' => 'event_tag',
												'filter_option_operator' => 'IN',
												'add_orderby_filter_post' => true,
												'add_filter_option_event' => true,
												'ajax_filter_options' => array(
													'ajax_filter_style' => 'fl_btn',
													'ajax_filter_icon' => 'icofont-tags',
													'ajax_rename_all_text' => esc_html__('All Tags', 'postify'),
													'ajax_show_count' => true,
												)
											),
										),
									), // Group field end.

									array(
										'id'       => 'filter_option_columns',
										'type'     => 'column',
										'title'    => esc_html__('Filter Option Column(s)', 'postify'),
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
									),
									array(
										'id'              => 'margin_between_filter',
										'type'            => 'spacing',
										'title'           => esc_html__('Margin Between Columns', 'postify'),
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
						'id'         => 'postify_filter_by_event_start_end_date',
						'type'       => 'accordion',
						'class'      => 'padding-t-0 postify-opened-accordion',
						'accordions' => array(
							array(
								'title'  => esc_html__('Specific Date, Year or Period', 'postify'),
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
										),
										'default' => 'this_year',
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
						'dependency' => array('postify_advanced_filter', 'any', 'event_start_end'),
					),
					array(
						'id'       => 'advance_filter_reset_button',
						'type'     => 'switcher',
						'title'    => esc_html__('Advance Filter Reset Button', 'postify'),
						'subtitle' => esc_html__('Enable to show a reset button for advanced filters.', 'postify'),
						'text_on'  => esc_html__('Enabled', 'postify'),
						'text_off' => esc_html__('Disabled', 'postify'),
						'text_width' => 100,
						'default'  => true,
						'dependency' => array('postify_advanced_filter', 'any', 'filter_option,keyword'),
					),

					array(
						'id'       => 'advance_filter_wrapper_margin',
						'type'     => 'spacing',
						'title'    => esc_html__('Filter Wrapper Margin Bottom', 'postify'),
						'subtitle' => esc_html__('Set the bottom margin for the advanced filter wrapper.', 'postify'),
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
						'title'    => esc_html__('Show Hide Filter Button', 'postify'),
						'subtitle' => esc_html__('Display a button to toggle the advanced filter panel.', 'postify'),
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
						'title'    => esc_html__('Show Hide Filter Button Background', 'postify'),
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
				),
			)
		); // Filter settings section end.
	}
}
