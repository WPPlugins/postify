<?php

namespace ThemeAtelier\Postify\Admin\Views\Generator;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The Carousel building class.
 */

class PostifyCarousel
{
	/**
	 * Carousel section metabox.
	 *
	 * @param string $prefix The metabox key.
	 * @return void
	 */
	public static function section($prefix)
	{
		SchemaRegistry::createSection(
			$prefix,
			array(
				'id'     => 'carousel-controls',
				'title'  => esc_html__('Carousel Controls', 'postify'),
				'icon'   => 'icofont-settings',
				'class'   => 'carousel_controls',
				'fields' => array(
					array(
						// An id of its own, so the admin can remember which of
						// these tabs was last open. The strip is keyed on it and
						// stores nothing without one. No value is ever saved
						// under it — a section_tab holds tabs, not a setting.
						'id'   => 'carousel_controls_tabs',
						'type' => 'section_tab',
						'tabs' => array(

							array(
								'title' => esc_html__('Carousel Control', 'postify'),
								'icon'  => 'icofont-settings',
								'fields' => array(
									array(
										'type'    => 'subheading',
										'content' => esc_html__('Slides', 'postify'),
									),
									array(
										'id'       => 'postify_number_of_row',
										'type'     => 'column',
										'title'    => esc_html__('Rows', 'postify'),
										'desc' => esc_html__('How many rows of posts the carousel shows on each screen size.', 'postify'),
										'title_help' => '<i class="icofont-imac"></i> <b>' . esc_html__('Large Desktop', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 1200px<br>' . '<i class="icofont-monitor"></i> <b>' . esc_html__('Desktop', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 992px<br>' . '<i class="icofont-laptop-alt"></i> <b>' . esc_html__('Tablet', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 768px<br>' . '<i class="icofont-ipad"></i> <b>' . esc_html__('Mobile Landscape', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 576px<br>' . '<i class="icofont-android-tablet"></i> <b>' . esc_html__('Mobile', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &lt;= 576px',
										'default'  => array(
											'lg_desktop'       => '2',
											'desktop'          => '2',
											'tablet'           => '2',
											'mobile_landscape' => '1',
											'mobile'           => '1',
										),
										'min'      => '1',
										'dependency' => array('postify_layout_preset|carousel_style', 'any|any', 'carousel_layout|multi_row', true),
									),
									array(
										'id'         => 'postify_slides_to_scroll',
										'type'       => 'column',
										'title'      => esc_html__('Slides To Scroll', 'postify'),
										'desc'   => esc_html__('How many posts move with each arrow click or swipe.', 'postify'),
										'title_help' => '<i class="icofont-imac"></i> <b>' . esc_html__('Large Desktop', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 1200px<br>' . '<i class="icofont-monitor"></i> <b>' . esc_html__('Desktop', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 992px<br>' . '<i class="icofont-laptop-alt"></i> <b>' . esc_html__('Tablet', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 768px<br>' . '<i class="icofont-ipad"></i> <b>' . esc_html__('Mobile Landscape', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &gt; 576px<br>' . '<i class="icofont-android-tablet"></i> <b>' . esc_html__('Mobile', 'postify') . '</b> - ' . esc_html__('width', 'postify') . ' &lt;= 576px',
										'unit'       => false,
										'default'    => array(
											'lg_desktop' => '1',
											'desktop'    => '1',
											'tablet'     => '1',
											'mobile_landscape'     => '1',
											'mobile'     => '1',
										),
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_ticker_speed',
										'type'       => 'spinner',
										'title'      => esc_html__('Ticker Speed', 'postify'),
										'subtitle' => esc_html__('Lower is faster. This is the time the ticker takes to travel its own width.', 'postify'),
										'sanitize'   => 'postify_sanitize_number_field',
										'default'    => '3000',
										'min'        => 0,
										'max'        => 50000,
										'step'       => 100,
										'unit'       => 'ms',
										'dependency' => array('postify_layout_preset|carousel_style', 'any|==', 'carousel_layout|ticker', 'any'),
									),
									array(
										'id'         => 'postify_ticker_slide_width',
										'type'       => 'spinner',
										'title'      => esc_html__('Column Width', 'postify'),
										'subtitle' => esc_html__('Define a fixed width for each ticker column.', 'postify'),
										'sanitize'   => 'postify_sanitize_number_field',
										'default'    => '380',
										'min'        => 0,
										'max'        => 1000,
										'step'       => 10,
										'unit'       => 'px',
										'dependency' => array('postify_layout_preset|carousel_style', 'any|==', 'carousel_layout|ticker', 'any'),
									),
									array(
										'type'    => 'subheading',
										'content' => esc_html__('Playback', 'postify'),
									),
									array(
										'id'         => 'postify_autoplay',
										'type'       => 'switcher',
										'title'      => esc_html__('AutoPlay', 'postify'),
										'subtitle' => esc_html__('Enable or disable automatic slide rotation.', 'postify'),
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'default'    => true,
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_autoplay_speed',
										'type'       => 'spinner',
										'title'      => esc_html__('AutoPlay Speed', 'postify'),
										'subtitle' => esc_html__('How long each slide stays before the next one, in milliseconds (1000 = 1 second).', 'postify'),
										'sanitize'   => 'postify_sanitize_number_field',
										'default'    => '2000',
										'min'        => 0,
										'max'        => 10000,
										'step'       => 100,
										'unit'       => 'ms',
										'dependency' => array('postify_autoplay|postify_layout_preset|carousel_style', '==|()|()', 'true|postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_carousel_speed',
										'type'       => 'spinner',
										'title'      => esc_html__('Carousel Speed', 'postify'),
										'subtitle' => esc_html__('How long the move from one slide to the next takes, in milliseconds.', 'postify'),
										'sanitize'   => 'postify_sanitize_number_field',
										'default'    => '600',
										'min'        => 0,
										'max'        => 20000,
										'step'       => 100,
										'unit'       => 'ms',
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_pause_hover',
										'type'       => 'switcher',
										'title'      => esc_html__('Pause on Hover', 'postify'),
										'subtitle' => esc_html__('Stop the carousel while the pointer is over it, so a visitor can read without it moving on.', 'postify'),
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'default'    => true,
										'dependency' => array('postify_autoplay', '==', 'true', 'any'),
									),
									array(
										'id'         => 'postify_infinite_loop',
										'type'       => 'switcher',
										'title'      => esc_html__('Infinite Loop', 'postify'),
										'subtitle' => esc_html__('Run the carousel continuously, rejoining the first post after the last.', 'postify'),
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'default'    => true,
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker_multirow|postify_not_ticker_multirow', 'any'),
									),
									array(
										'type'    => 'subheading',
										'content' => esc_html__('Loading', 'postify'),
									),
									array(
										'id'         => 'postify_lazy_load',
										'type'       => 'switcher',
										'title'      => esc_html__('Lazy Load', 'postify'),
										'subtitle' => esc_html__('Load each post\'s image only as it comes into view, which lightens the first paint.', 'postify'),
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'default'    => true,
										'dependency' => array('postify_layout_preset|carousel_style|postify_slide_effect', '()|()|not-any', 'postify_not_ticker|postify_not_ticker|cube,flip', 'any'),
									),
									array(
										'id'         => 'preloader_color',
										'type'       => 'color',
										'title'      => esc_html__('Lazy Preloader Color', 'postify'),
										'subtitle' => esc_html__('Set the color of the image preloader shown while slides are loading.', 'postify'),
										'dependency' => array('postify_layout_preset|carousel_style|postify_slide_effect|postify_lazy_load', '()|()|not-any|==', 'postify_not_ticker|postify_not_ticker|cube,flip|true', 'any'),
									),

									array(
										'type'    => 'subheading',
										'content' => esc_html__('Movement', 'postify'),
									),
									array(
										'id'         => 'postify_carousel_direction',
										'type'       => 'button_set',
										'title'      => esc_html__('Carousel Direction', 'postify'),
										'subtitle' => esc_html__('Left to Right suits most sites. Use Right to Left on Arabic, Hebrew or other right-to-left sites; it also reverses the slide order.', 'postify'),
										'options'    => array(
											'ltr' => esc_html__('Left to Right', 'postify'),
											'rtl' => esc_html__('Right to Left', 'postify'),
										),
										'default'    => 'ltr',
									),
									array(
										'id'         => 'postify_slide_effect',
										'type'       => 'select',
										'title'      => esc_html__('Transition Effect', 'postify'),
										'subtitle' => esc_html__('Select how slides transition between each other (e.g., fade, cube, or flip).', 'postify'),
										'options'    => array(
											'slide'     => esc_html__('Slide', 'postify'),
											'fade'      => esc_html__('Fade', 'postify'),
											'coverflow' => esc_html__('Coverflow', 'postify'),
											'cube'      => esc_html__('Cube', 'postify'),
											'flip'      => esc_html__('Flip', 'postify'),
										),
										'default'    => 'slide',
										'dependency' => array('postify_layout_preset|carousel_style', 'any|any', 'carousel_layout|standard', 'any'),
									),
									array(
										'id'         => 'slider_style',
										'type'       => 'layout_preset',
										'title'      => esc_html__('Slider Style', 'postify'),
										'subtitle' => esc_html__('How the slider moves from one post to the next.', 'postify'),
										'options'    => array(
											'slide'  => array(
												'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/slider.svg',
												'text'  => esc_html__('Slide', 'postify'),
											),
											'fade'  => array(
												'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/fade.svg',
												'text'  => esc_html__('Fade', 'postify'),
											),
											'coverflow'  => array(
												'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/coverflow.svg',
												'text'  => esc_html__('Cover Flow', 'postify'),
											),
											'cube'  => array(
												'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/cube.svg',
												'text'  => esc_html__('Cube', 'postify'),
											),
											'flip'  => array(
												'image' => POSTIFY_DIR_URL . 'src/Admin/assets/images/fields/flip.svg',
												'text'  => esc_html__('Flip', 'postify'),
											),
										),
										'default'    => 'slide',
										'dependency' => array('postify_layout_preset', 'any', 'slider', 'any'),
									),
									array(
										'id'         => 'multi_rows_slide_effect',
										'type'       => 'select',
										'title'      => esc_html__('Transition Effect', 'postify'),
										'subtitle' => esc_html__('Choose a transition effect supported by multi-row layouts.', 'postify'),
										'options'    => array(
											'slide'     => esc_html__('Slide', 'postify'),
											'coverflow' => esc_html__('Coverflow', 'postify'),
										),
										'default'    => 'slide',
										'dependency' => array('postify_layout_preset|carousel_style', 'any|any', 'carousel_layout|multi_row', 'any'),
									),
								),
							),
							array(
								'title' => esc_html__('Navigation', 'postify'),
								'icon'  => 'icofont-rounded-double-right',
								'fields' => array(
									// Navigation Settings.
									array(
										'id'         => 'postify_navigation',
										'type'       => 'button_set',
										'title'      => esc_html__('Navigation', 'postify'),
										'subtitle' => esc_html__('Show or hide the carousel navigation arrows.', 'postify'),
										'options'    => array(
											'show'           => esc_html__('Show', 'postify'),
											'hide'           => esc_html__('Hide', 'postify'),
											'hide_on_mobile' => esc_html__('Hide on Mobile', 'postify'),
										),
										'default'    => 'show',
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_carousel_nav_position',
										'type'       => 'select',
										'title'      => esc_html__('Select Position', 'postify'),
										'subtitle' => esc_html__('Choose where the navigation arrows appear in the carousel.', 'postify'),
										'options'    => array(
											'top_right'                   => esc_html__('Top right', 'postify'),
											'top_center'                  => esc_html__('Top center', 'postify'),
											'top_left'                    => esc_html__('Top left', 'postify'),
											'bottom_left'                 => esc_html__('Bottom left', 'postify'),
											'bottom_center'               => esc_html__('Bottom center', 'postify'),
											'bottom_right'                => esc_html__('Bottom right', 'postify'),
											'vertically_center_outer'     => esc_html__('Vertically center outer', 'postify'),
											'vertical_center_inner'       => esc_html__('Vertically center inner', 'postify'),
											'vertical_center_inner_hover' => esc_html__('Vertically center inner on hover', 'postify'),
										),
										'default'    => 'top_right',
										'dependency' => array('postify_navigation|postify_layout_preset|carousel_style', '!=|()|()', 'hide|postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'navigation_icons',
										'type'       => 'button_set',
										'title'      => esc_html__('Choose an Icon', 'postify'),
										'subtitle' => esc_html__('Select an icon style for the navigation arrows.', 'postify'),
										'options'    => array(
											'icofont-rounded'   => '<i class="icofont-rounded-right"></i>',
											'icofont-double'    => '<i class="icofont-double-right"></i>',
											'icofont-bubble'    => '<i class="icofont-bubble-right"></i>',
											'icofont-long-arrow' => '<i class="icofont-long-arrow-right"></i>',
											'icofont-arrow'     => '<i class="icofont-arrow-right"></i>',
											'icofont-caret'     => '<i class="icofont-caret-right"></i>',
											'icofont-thin'      => '<i class="icofont-thin-right"></i>',
										),
										'default'    => 'icofont-rounded',
										'dependency' => array('postify_navigation|postify_layout_preset|carousel_style', '!=|()|()', 'hide|postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_nav_icon_size',
										'type'       => 'spinner',
										'title'      => esc_html__('Arrow Icon Size', 'postify'),
										'subtitle' => esc_html__('Set the size of the navigation arrow icons.', 'postify'),
										'sanitize'   => 'postify_sanitize_number_field',
										'default'    => '18',
										'min'        => 0,
										'max'        => 100,
										'unit'       => 'px',
										'dependency' => array('postify_navigation|postify_layout_preset|carousel_style', '!=|()|()', 'hide|postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'navigation_icons_border_radius',
										'type'       => 'spacing',
										'title'      => esc_html__('Navigation Border Radius', 'postify'),
										'subtitle' => esc_html__('Control the border radius of navigation arrow backgrounds.', 'postify'),
										'sanitize'   => 'postify_sanitize_number_array_field',
										'all'        => true,
										'min'        => 0,
										'max'        => 100,
										'units'      => array('px', '%'),
										'default'    => array(
											'all' => '0',
										),
										'dependency' => array('postify_navigation|postify_layout_preset|carousel_style', '!=|()|()', 'hide|postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_nav_colors',
										'type'       => 'color_group',
										'title'      => esc_html__('Navigation Color', 'postify'),
										'subtitle' => esc_html__('Set colors for navigation icons, background, border, and hover states.', 'postify'),
										'options'    => array(
											'color'              => esc_html__('Color', 'postify'),
											'hover-color'        => esc_html__('Hover Color', 'postify'),
											'bg'                 => esc_html__('Background', 'postify'),
											'hover-bg'           => esc_html__('Hover Background', 'postify'),
											'border-color'       => esc_html__('Border', 'postify'),
											'hover-border-color' => esc_html__('Hover Border', 'postify'),
										),
										'dependency' => array('postify_navigation|postify_layout_preset|carousel_style', '!=|()|()', 'hide|postify_not_ticker|postify_not_ticker', 'any'),
									),
								),
							),
							array(
								'title' => esc_html__('Pagination', 'postify'),
								'icon'  => 'icofont-flikr',
								'fields' => array(
									// Pagination Settings.
									array(
										'id'         => 'postify_pagination',
										'type'       => 'button_set',
										'title'      => esc_html__('Pagination', 'postify'),
										'subtitle' => esc_html__('Show or hide the carousel pagination indicators.', 'postify'),
										'options'    => array(
											'show'           => esc_html__('Show', 'postify'),
											'hide'           => esc_html__('Hide', 'postify'),
											'hide_on_mobile' => esc_html__('Hide on Mobile', 'postify'),
										),
										'default'    => 'show',
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'bullet_types',
										'type'       => 'button_set',
										'title'      => esc_html__('Pagination Type', 'postify'),
										'subtitle' => esc_html__('Choose the style of pagination to display.', 'postify'),
										'options'    => array(
											'dots'   => esc_html__('Dots', 'postify'),
											'number' => esc_html__('Number', 'postify'),
										),
										'default'    => 'dots',
										'dependency' => array('postify_pagination|postify_layout_preset|carousel_style', '!=|()|()', 'hide|postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_pagination_color_set',
										'type'       => 'fieldset',
										'class'      => 'postify-pagination-color-set',
										'title'      => esc_html__('Pagination Color', 'postify'),
										'subtitle' => esc_html__('Customize colors for pagination dots or numbers.', 'postify'),
										'fields'     => array(
											array(
												'id'         => 'postify_pagination_color',
												'type'       => 'color_group',
												'options'    => array(
													'color'        => esc_html__('Color', 'postify'),
													'active-color' => esc_html__('Active Color', 'postify'),
												),
												'dependency' => array('bullet_types', '==', 'dots', 'any'),
											),
											array(
												'id'         => 'postify_pagination_number_color',
												'type'       => 'color_group',
												'options'    => array(
													'color'       => esc_html__('Color', 'postify'),
													'hover-color' => esc_html__('Hover Color', 'postify'),
													'bg'          => esc_html__('Background', 'postify'),
													'hover-bg'    => esc_html__('Hover Background', 'postify'),
												),
												'dependency' => array('bullet_types', '==', 'number', 'any'),
											),
										),
										'dependency' => array('postify_pagination|postify_layout_preset|carousel_style', '!=|()|()', 'hide|postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'postify_dynamicBullets',
										'type'       => 'checkbox',
										'title'      => esc_html__('Dynamic Pagination', 'postify'),
										'subtitle' => esc_html__('Enable dynamic pagination bullets for better navigation with large slide sets.', 'postify'),
										'default'    => false,
										'dependency' => array('postify_pagination|postify_layout_preset|carousel_style', '!=|()|()', 'hide|postify_not_ticker|postify_not_ticker', 'any'),
									),
								),
							),
							array(
								'title' => esc_html__('Miscellaneous', 'postify'),
								'icon'  => 'icofont-listine-dots',
								'fields' => array(
									// Miscellaneous Settings.
									array(
										'id'         => 'postify_adaptive_height',
										'type'       => 'switcher',
										'title'      => esc_html__('Adaptive Carousel Height', 'postify'),
										'subtitle' => esc_html__('Dynamically adjust the post carousel height based on each slide’s content height.', 'postify'),
										'default'    => false,
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'dependency' => array('postify_layout_preset|carousel_style|postify_slide_effect', '()|()|not-any', 'postify_not_ticker|postify_not_ticker|flip,cube', 'any'),
									),
									array(
										'id'         => 'postify_accessibility',
										'type'       => 'switcher',
										'title'      => esc_html__('Tab and Key Navigation', 'postify'),
										'subtitle' => esc_html__('Enable keyboard navigation using tab and arrow keys for carousel accessibility.', 'postify'),
										'default'    => true,
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'touch_swipe',
										'type'       => 'switcher',
										'title'      => esc_html__('Touch Swipe', 'postify'),
										'subtitle' => esc_html__('Allow users to navigate the carousel using touch gestures on mobile devices.', 'postify'),
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'default'    => true,
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'slider_draggable',
										'type'       => 'switcher',
										'title'      => esc_html__('Mouse Draggable', 'postify'),
										'subtitle' => esc_html__('Enable dragging slides using the mouse on desktop devices.', 'postify'),
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'default'    => true,
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
									array(
										'id'         => 'slider_mouse_wheel',
										'type'       => 'switcher',
										'title'      => esc_html__('Mouse Wheel', 'postify'),
										'subtitle' => esc_html__('Navigate carousel slides using the mouse wheel.', 'postify'),
										'text_on'    => esc_html__('Enabled', 'postify'),
										'text_off'   => esc_html__('Disabled', 'postify'),
										'text_width' => 94,
										'default'    => false,
										'dependency' => array('postify_layout_preset|carousel_style', '()|()', 'postify_not_ticker|postify_not_ticker', 'any'),
									),
								), // End of fields array.
							),
						),
					),
				),
			)
		); // Carousel Controls section end.
	}
}
