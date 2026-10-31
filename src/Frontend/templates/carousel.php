<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyLoopHtml;

/**
 *  Carousel view
 *
 * @package    Postify
 * @subpackage Postify/public/template
 */

if (!defined('ABSPATH')) {
	exit;
}
$g_option = get_option('ta_postify_options');
$postify_bx_css    = isset($postify_settings['postify_bx_css']) ? $postify_settings['postify_bx_css'] : true;
if ($postify_bx_css) {
	wp_enqueue_style('postify-bxslider');
}
$postify_swiper_css      = isset($postify_settings['postify_swiper_css']) ? $postify_settings['postify_swiper_css'] : true;
if ($postify_swiper_css) {
	wp_enqueue_style('postify-swiper-bundle');
}
$postify_bx_js    = isset($postify_settings['postify_bx_js']) ? $postify_settings['postify_bx_js'] : true;
if ($postify_bx_js) {
	wp_enqueue_script('postify-bxslider');
}
wp_enqueue_script('postify-swiper-bundle');
// $layout_preset and $carousel_style are pre-resolved by postify_html_show()
// via PostifyFunctions::postify_resolve_layout(). $postify_layout_preset
// below holds the "carousel mode" string (standard/center/ticker/multi-rows) that
// downstream CSS classes and the JS at scripts.js:94 already target.
$_resolved_layout_preset = isset($layout_preset) ? $layout_preset : (isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : 'carousel_layout');
// carousel_style lives in $layout (ta_postify_layouts meta), NOT in $options (ta_postify_view_options).
$_resolved_carousel_style = isset($carousel_style) ? $carousel_style : (isset($layout['carousel_style']) ? $layout['carousel_style'] : 'standard');
if (!isset($layout_preset) || !isset($carousel_style)) {
	list($_resolved_layout_preset, $_resolved_carousel_style) = PostifyFunctions::postify_resolve_layout(array(
		'postify_layout_preset' => $_resolved_layout_preset,
		'carousel_style'         => $_resolved_carousel_style,
	));
}
$postify_layout_preset = isset($layout['postify_layout_preset']) ? $layout['postify_layout_preset'] : 'carousel_layout';
$carousel_autoplay    = (isset($options['postify_autoplay']) && ($options['postify_autoplay'])) ? 'true' : 'false';
$autoplay_speed       = isset($options['postify_autoplay_speed']) ? $options['postify_autoplay_speed'] : '2000';
$carousel_speed       = isset($options['postify_carousel_speed']) ? $options['postify_carousel_speed'] : '600';
$ticker_speed         = isset($options['postify_ticker_speed']) ? $options['postify_ticker_speed'] : '3000';
$pause_hover          = (isset($options['postify_pause_hover']) && ($options['postify_pause_hover'])) ? 'true' : 'false';
$multi_rows_slide_effect         = isset($options['multi_rows_slide_effect']) ? $options['multi_rows_slide_effect'] : 'slide';
$_slides_to_scroll    = isset($options['postify_slides_to_scroll']) ? $options['postify_slides_to_scroll'] : array(
	'lg_desktop'       => '1',
	'desktop'          => '1',
	'tablet'           => '1',
	'mobile_landscape' => '1',
	'mobile'           => '1',
);

$carousel_auto_height = (isset($options['postify_adaptive_height']) && ($options['postify_adaptive_height'])) ? 'true' : 'false';
$number_of_columns    = isset($options['postify_number_of_columns']) ? $options['postify_number_of_columns'] : array();
if ($postify_layout_preset === 'slider') {
	$column_lg_desktop = '1';
	$column_desktop = '1';
	$column_tablet = '1';
	$column_mobile_landscape = '1';
	$column_mobile = '1';
	$slide_effect         = isset($options['slider_style']) ? $options['slider_style'] : 'slide';
} else {
	$slide_effect         = isset($options['postify_slide_effect']) ? $options['postify_slide_effect'] : 'slide';
	$column_lg_desktop = !empty($number_of_columns['lg_desktop']) ? $number_of_columns['lg_desktop'] : '3';
	$column_desktop = !empty($number_of_columns['desktop']) ? $number_of_columns['desktop'] : '3';
	$column_tablet = !empty($number_of_columns['tablet']) ? $number_of_columns['tablet'] : '2';
	$column_mobile_landscape = !empty($number_of_columns['mobile_landscape']) ? $number_of_columns['mobile_landscape'] : '1';
	$column_mobile = !empty($number_of_columns['mobile']) ? $number_of_columns['mobile'] : '1';
}

$infinite_loop        = (isset($options['postify_infinite_loop']) && ($options['postify_infinite_loop'])) ? 'true' : 'false';

// Collapse (layout_preset, carousel_style) into the legacy "mode" string that downstream
// CSS classes (.center, .ticker — _carousel.scss) and the JS dispatcher at scripts.js:94
// (which still matches "standard" / "center" / "ticker" / "multi-rows") expect.
if ('carousel_layout' === $_resolved_layout_preset) {
	switch ($_resolved_carousel_style) {
		case 'ticker':
			$postify_layout_preset = 'ticker';
			break;
		case 'center':
			$postify_layout_preset = 'center';
			break;
		case 'multi_row':
			// CSS/JS still target the legacy hyphenated form; only the stored option key changed.
			$postify_layout_preset = 'multi-rows';
			break;
		case 'standard':
		default:
			$postify_layout_preset = 'standard';
			break;
	}
} elseif ('slider' === $_resolved_layout_preset) {
	$postify_layout_preset = 'standard';
}
if ($postify_layout_preset === 'multi-rows') {
	$slide_effect = $multi_rows_slide_effect;
	$infinite_loop = 'false';
}
if ($postify_layout_preset === 'center') {
	$slide_effect = 'slide';
}

$ticker_slide_width   = isset($options['postify_ticker_slide_width']) ? $options['postify_ticker_slide_width'] : '450';
$lazy_load            = (isset($options['postify_lazy_load']) && ($options['postify_lazy_load'])) ? 'true' : 'false';
if ('cube' === $slide_effect || 'flip' === $slide_effect) {
	$carousel_auto_height = 'false';
	$lazy_load            = 'false';
}
$ta_postify_fade_class = '';
if ('fade' === $slide_effect) {
	$ta_postify_fade_class = ' postify-carousel-fade';
}

$postify_pagination	= isset($options['postify_pagination']) ? $options['postify_pagination'] : 'show';
$ta_postify_class = '';
if ('hide' !== $postify_pagination && 'ticker' !== $postify_layout_preset) {
	$ta_postify_class = ' pb_60';
}
if ('hide_on_mobile' === $postify_pagination) {
	$ta_postify_class .= ' pagination_hide_on_mobile';
}

$carousel_nav_position = PostifyFunctions::postify_metabox_value('postify_carousel_nav_position', $options, 'top_right');
$postify_nav_position = 'initial';
if ('vertically_center_outer' === $carousel_nav_position) {
	$postify_nav_position = 'static';
}

// Direction.
$carousel_direction = (isset($options['postify_carousel_direction'])) ? $options['postify_carousel_direction'] : 'ltr';
if ('ticker' === $postify_layout_preset) {
	$carousel_direction = 'rtl' === $carousel_direction ? 'prev' : 'next';
}
$is_carousel_accessibility            = (isset($postify_settings['accessibility']) && ($postify_settings['accessibility'])) ? 'true' : 'false';
$accessibility_prev_slide_text        = isset($postify_settings['prev_slide_message']) ? $postify_settings['prev_slide_message'] : '';
$accessibility_next_slide_text        = isset($postify_settings['next_slide_message']) ? $postify_settings['next_slide_message'] : '';
$accessibility_first_slide_text       = isset($postify_settings['first_slide_message']) ? $postify_settings['first_slide_message'] : '';
$accessibility_last_slide_text        = isset($postify_settings['last_slide_message']) ? $postify_settings['last_slide_message'] : '';
$accessibility_pagination_bullet_text = isset($postify_settings['pagination_bullet_message']) ? $postify_settings['pagination_bullet_message'] : '';

$responsive_screen_setting = isset($postify_settings['responsive_screen_setting']) ? $postify_settings['responsive_screen_setting'] : '';
$desktop_screen_size           = isset($responsive_screen_setting['desktop']) ? $responsive_screen_setting['desktop'] : '1200';
$tablet_screen_size            = isset($responsive_screen_setting['tablet']) ? $responsive_screen_setting['tablet'] : '980';
$mobile_land_screen_size       = isset($responsive_screen_setting['mobile_landscape']) ? $responsive_screen_setting['mobile_landscape'] : '736';
$mobile_screen_size            = isset($responsive_screen_setting['mobile']) ? $responsive_screen_setting['mobile'] : '576';


$template_style = isset($options['template_style']) ? $options['template_style'] : 'custom';
if ($template_style === 'custom') {
	$postify_event_title            = isset($event_content_sorter['postify_event_title']) ? $event_content_sorter['postify_event_title'] : '';
	$event_title_length     = isset($postify_event_title['postify_title_length']) ? $postify_event_title['postify_title_length'] : '';
	$event_title_length_limit = isset($event_title_length['all']) ? $event_title_length['all'] : '';
	$event_title_length_unit = isset($event_title_length['unit']) ? $event_title_length['unit'] : 'words';

	$postify_event_content            = isset($event_content_sorter['postify_event_content']) ? $event_content_sorter['postify_event_content'] : '';
	$event_content_length     = isset($postify_event_content['postify_content_length']) ? $postify_event_content['postify_content_length'] : '';
	$event_content_length_limit = isset($event_content_length['all']) ? $event_content_length['all'] : '20';
	$event_content_length_unit = isset($event_content_length['unit']) ? $event_content_length['unit'] : 'words';
	$event_content_type = isset($postify_event_content['post_content_type']) ? $postify_event_content['post_content_type'] : 'limit_content';
} else {
	$template_title_limit = isset($options['template_title_limit']) ? $options['template_title_limit'] : '';
	$template_title_length_limit = isset($template_title_limit['all']) ? $template_title_limit['all'] : '';
	$template_title_length_unit = isset($template_title_limit['unit']) ? $template_title_limit['unit'] : '';
	$template_content_limit = isset($options['template_content_length_type']) ? $options['template_content_length_type'] : '';
	$template_content_length_limit = isset($template_content_limit['all']) ? $template_content_limit['all'] : '20';
	$template_content_length_unit = isset($template_content_limit['unit']) ? $template_content_limit['unit'] : '';
	$template_content_type = isset($options['template_content_type']) ? $options['template_content_type'] : 'limit_content';
}
?>
<style>
	<?php
	if ('pre-made' == $template_style) {

		if ($template_title_length_unit === 'lines') { ?>#postify_<?php echo esc_attr($postify_gl_id . ' '); ?>.event__title h2 a {
		overflow: hidden;
		display: -webkit-box;
		-webkit-line-clamp: <?php echo esc_attr($template_title_length_limit); ?>;
		line-clamp: <?php echo esc_attr($template_title_length_limit); ?>;
		-webkit-box-orient: vertical;
	}

	<?php }
		if ($template_content_length_unit === 'lines' && 'limit_content' === $template_content_type) { ?>#postify_<?php echo esc_attr($postify_gl_id . ' '); ?>.event__content {
		overflow: hidden;
		display: -webkit-box;
		-webkit-line-clamp: <?php echo esc_attr($template_content_length_limit); ?>;
		line-clamp: <?php echo esc_attr($template_content_length_limit); ?>;
		-webkit-box-orient: vertical;
	}

	<?php }
	} else {

	?><?php if ($event_title_length_unit === 'lines') { ?>#postify_<?php echo esc_attr($postify_gl_id . ' '); ?>.postify__item--title a {
		overflow: hidden;
		display: -webkit-box;
		-webkit-line-clamp: <?php echo esc_attr($event_title_length_limit); ?>;
		line-clamp: <?php echo esc_attr($event_title_length_limit); ?>;
		-webkit-box-orient: vertical;
	}

	<?php }
		if ($event_content_length_unit === 'lines' && 'limit_content' === $event_content_type) { ?>#postify_<?php echo esc_attr($postify_gl_id . ' '); ?>.postify__item__content {
		overflow: hidden;
		display: -webkit-box;
		-webkit-line-clamp: <?php echo esc_attr($event_content_length_limit); ?>;
		line-clamp: <?php echo esc_attr($event_content_length_limit); ?>;
		-webkit-box-orient: vertical;
	}

	<?php }
	}
	?>
</style>
<?php
// Row.
if ('multi-rows' === $postify_layout_preset) {
	$carousel_row = (isset($options['postify_number_of_row'])) ? $options['postify_number_of_row'] : array(
		'lg_desktop'       => '1',
		'desktop'          => '1',
		'tablet'           => '1',
		'mobile_landscape' => '1',
		'mobile'           => '1',
	);
} else {
	$carousel_row = array(
		'lg_desktop'       => '1',
		'desktop'          => '1',
		'tablet'           => '1',
		'mobile_landscape' => '1',
		'mobile'           => '1',
	);
}
$postify_swiper_js = isset($postify_settings['postify_swiper_js']) ? $postify_settings['postify_swiper_js'] : '';
$postify_bx_js = isset($postify_settings['postify_bx_js']) ? $postify_settings['postify_bx_js'] : '';
if ($postify_swiper_js) {
	wp_enqueue_script('postify_swiper');
}
if ($postify_bx_js) {
	wp_enqueue_script('postify_bxslider');
}
// Navigation.
$_navigation = isset($options['postify_navigation']) ? $options['postify_navigation'] : '';
$navigation        = 'true';
$navigation_mobile = 'true';
switch ($_navigation) {
	case 'show':
		$navigation        = 'true';
		$navigation_mobile = 'true';
		break;
	case 'hide':
		$navigation        = 'false';
		$navigation_mobile = 'false';
		break;
	case 'hide_on_mobile':
		$navigation        = 'true';
		$navigation_mobile = 'false';
		break;
}
$nav_hide_on_mobile = '';
if ($navigation_mobile) {
	$nav_hide_on_mobile = 'none';
}

$navigation_icons      = isset($options['navigation_icons']) ? $options['navigation_icons'] : 'icofont-rounded-right';
$carousel_nav_position = isset($options['postify_carousel_nav_position']) ? $options['postify_carousel_nav_position'] : 'top_right';
if ('hide' !== $_navigation && 'hide_on_mobile' !== $_navigation && 'ticker' !== $postify_layout_preset) {
	if ($carousel_nav_position === 'top_right' || $carousel_nav_position === 'top_center' || $carousel_nav_position === 'top_left') {
		$ta_postify_class .= ' pt_60';
	}
} elseif ('hide_on_mobile' == $_navigation && 'ticker' !== $postify_layout_preset) {
	if ($carousel_nav_position === 'top_right' || $carousel_nav_position === 'top_center' || $carousel_nav_position === 'top_left') {
		$ta_postify_class .= ' pt_md_60';
	}
}

if ('hide_on_mobile' === $_navigation) {
	$ta_postify_class .= ' navigation_hide_on_mobile';
}

// Pagination Settings.
$_pagination = isset($options['postify_pagination']) ? $options['postify_pagination'] : '';
$pagination        = 'true';
$pagination_mobile = 'true';
switch ($_pagination) {
	case 'show':
		$pagination        = 'true';
		$pagination_mobile = 'true';
		break;
	case 'hide':
		$pagination        = 'false';
		$pagination_mobile = 'false';
		break;
	case 'hide_on_mobile':
		$pagination        = 'true';
		$pagination_mobile = 'false';
		break;
}

$dynamic_bullets    = (isset($options['postify_dynamicBullets']) && ($options['postify_dynamicBullets'])) ? 'true' : 'false';
$bullet_types       = (isset($options['bullet_types'])) ? $options['bullet_types'] : '';
$postify_accessibility  = (isset($options['postify_accessibility']) && ($options['postify_accessibility'])) ? 'true' : 'false';
$touch_swipe        = (isset($options['touch_swipe']) && ($options['touch_swipe'])) ? 'true' : 'false';
$slider_draggable   = (isset($options['slider_draggable']) && ($options['slider_draggable'])) ? 'true' : 'false';
$slider_mouse_wheel = (isset($options['slider_mouse_wheel']) && ($options['slider_mouse_wheel'])) ? 'true' : 'false';
$center_mode        = 'false';
$mobile_landscape   = isset($number_of_columns['mobile_landscape']) ? $number_of_columns['mobile_landscape'] : '2';
if ('center' === $postify_layout_preset) {
	$center_mode = 'true';
}



$carousel_pagination_color         = isset($g_option['carousel_pagination_color']) ? $g_option['carousel_pagination_color'] : array();
$pagination_color         = isset($carousel_pagination_color['color']) ? $carousel_pagination_color['color'] : '#cccccc';
$pagination_active_color  = isset($carousel_pagination_color['active-color']) ? $carousel_pagination_color['active-color'] : '#222222';

$_pagination_color_set         = isset($options['postify_pagination_color_set']) ? $options['postify_pagination_color_set'] : '';
$_pagination_colors            = isset($_pagination_color_set['postify_pagination_color']) ? $_pagination_color_set['postify_pagination_color'] : '';
$pagination_color              = !empty($_pagination_colors['color']) ? $_pagination_colors['color'] : $pagination_color;
$pagination_color_active       = !empty($_pagination_colors['active-color']) ? $_pagination_colors['active-color'] : $pagination_active_color;

$number_pagination_colors         = isset($g_option['carousel_number_pagination_color']) ? $g_option['carousel_number_pagination_color'] : array();
$number_pagination_color         = isset($number_pagination_colors['color']) ? $number_pagination_colors['color'] : '#ffffff';
$number_pagination_hover_color         = isset($number_pagination_colors['hover-color']) ? $number_pagination_colors['hover-color'] : '#ffffff';
$number_pagination_bg         = isset($number_pagination_colors['bg']) ? $number_pagination_colors['bg'] : '#cccccc';
$number_pagination_hover_bg         = isset($number_pagination_colors['hover-bg']) ? $number_pagination_colors['hover-bg'] : '#222222';

$_pagination_number_colors     = isset($_pagination_color_set['postify_pagination_number_color']) ? $_pagination_color_set['postify_pagination_number_color'] : array();
$pagination_number_color       = !empty($_pagination_number_colors['color']) ? $_pagination_number_colors['color'] : $number_pagination_color;
$pagination_number_hover_color = !empty($_pagination_number_colors['hover-color']) ? $_pagination_number_colors['hover-color'] : $number_pagination_hover_color;
$pagination_number_bg          = !empty($_pagination_number_colors['bg']) ? $_pagination_number_colors['bg'] : $number_pagination_bg;
$pagination_number_hover_bg    = !empty($_pagination_number_colors['hover-bg']) ? $_pagination_number_colors['hover-bg'] : $number_pagination_hover_bg;

$_nav_icon_radius              = PostifyFunctions::postify_metabox_value(
	'navigation_icons_border_radius',
	$options,
	array(
		'all'  => '0',
		'unit' => 'px',
	)
);

$nav_icon_radius_all = !empty($_nav_icon_radius['all']) ? $_nav_icon_radius['all'] : '0';
$nav_icon_radius_unit = !empty($_nav_icon_radius['unit']) ? $_nav_icon_radius['unit'] : 'px';
$nav_icon_radius = "{$nav_icon_radius_all}{$nav_icon_radius_unit}";
$carousel_navigation_colors = isset($g_option['carousel_navigation_colors']) ? $g_option['carousel_navigation_colors'] : '';
$navigation_color = isset($carousel_navigation_colors['color']) ? $carousel_navigation_colors['color'] : '#aaa';
$navigation_hover_color = isset($carousel_navigation_colors['hover-color']) ? $carousel_navigation_colors['hover-color'] : '#fff';
$navigation_bg = isset($carousel_navigation_colors['bg']) ? $carousel_navigation_colors['bg'] : '#fff';
$navigation_hover_bg = isset($carousel_navigation_colors['hover-bg']) ? $carousel_navigation_colors['hover-bg'] : '#222222';
$navigation_border = isset($carousel_navigation_colors['border-color']) ? $carousel_navigation_colors['border-color'] : '#aaa';
$navigation_hover_border = isset($carousel_navigation_colors['hover-border-color']) ? $carousel_navigation_colors['hover-border-color'] : '#222222';

$_nav_colors                   = isset($options['postify_nav_colors']) ? $options['postify_nav_colors'] : '';
$nav_color                     = !empty($_nav_colors['color']) ? $_nav_colors['color'] : $navigation_color;
$nav_color_hover               = !empty($_nav_colors['hover-color']) ? $_nav_colors['hover-color'] : $navigation_hover_color;
$nav_color_bg                  = !empty($_nav_colors['bg']) ? $_nav_colors['bg'] : $navigation_bg;
$nav_color_bg_hover            = !empty($_nav_colors['hover-bg']) ? $_nav_colors['hover-bg'] : $navigation_hover_bg;
$nav_color_border              = !empty($_nav_colors['border-color']) ? $_nav_colors['border-color'] : $navigation_border;
$nav_color_hover_border        = !empty($_nav_colors['hover-border-color']) ? $_nav_colors['hover-border-color'] : $navigation_hover_border;
$nav_icon_size                 = PostifyFunctions::postify_metabox_value('postify_nav_icon_size', $options);

$swiper_class = 'swiper ';
if ('ticker' === $postify_layout_preset) {
	$swiper_class = '';
}
?>
<!-- Markup Starts -->
<div id="postify_<?php echo esc_html($postify_gl_id); ?>" class="<?php self::postify_wrapper_classes($options, $layout_preset, $postify_gl_id, $item_same_height_class); ?> <?php echo esc_html($postify_layout_preset); ?>" <?php self::wrapper_data($pagination_type, $pagination_type_mobile, $postify_gl_id); ?> data-sid="<?php echo esc_html($postify_gl_id); ?>">

	<?php
	PostifyLoopHtml::postify_section_title($options, $section_title, $show_section_title);
	PostifyLoopHtml::postify_preloader($show_preloader);

	require PostifyFunctions::postify_locate_template('filter-bar.php'); ?>
	<div class="postify event_<?php echo esc_attr($layout_preset); echo $carousel_nav_position === 'vertically_center_outer' ? 'vertically_center_outer' : '' ?>" style="<?php echo esc_attr($item_style_var) ?>">
		<div style="--nav-position:<?php echo esc_attr($postify_nav_position); ?>" id="ta-postify-id-<?php echo esc_html($postify_gl_id); ?>" class=" ta-postify-swiper ta-postify-carousel <?php echo esc_html($swiper_class . $carousel_nav_position . $ta_postify_fade_class . $ta_postify_class); ?>" dir="<?php echo esc_html($carousel_direction); ?>" data-carousel='{"mode":"<?php echo esc_html($postify_layout_preset); ?>", "speed":<?php echo esc_html($carousel_speed); ?>, "ticker_speed":<?php echo esc_html($ticker_speed); ?>, "ticker_width":<?php echo esc_html($ticker_slide_width); ?>, "items":<?php echo esc_html($column_lg_desktop); ?>, "spaceBetween":<?php echo esc_html($margin_between_event); ?>, "navigation":<?php echo esc_html($navigation); ?>, "pagination": <?php echo esc_html($pagination); ?>, "autoplay": <?php echo esc_html($carousel_autoplay); ?>, "autoplay_speed": <?php echo esc_html($autoplay_speed); ?>, "loop": <?php echo esc_html($infinite_loop); ?>, "autoHeight": <?php echo esc_html($carousel_auto_height); ?>, "lazy":  <?php echo esc_html($lazy_load); ?>, "effect": "<?php echo esc_html($slide_effect); ?>", "simulateTouch": <?php echo esc_html($slider_draggable); ?>, "slider_mouse_wheel": <?php echo esc_html($slider_mouse_wheel); ?>, "allowTouchMove": <?php echo esc_html($touch_swipe); ?>, "dynamicBullets": <?php echo esc_html($dynamic_bullets); ?>, "bullet_types": "<?php echo esc_html($bullet_types); ?>", "center_mode": <?php echo esc_html($center_mode); ?>, "slidesRow": {"lg_desktop": <?php echo esc_html($carousel_row['lg_desktop']); ?>, "desktop": <?php echo esc_html($carousel_row['desktop']); ?>, "tablet": <?php echo esc_html($carousel_row['tablet']); ?>, "mobile_landscape": <?php echo esc_html($carousel_row['mobile_landscape']); ?>, "mobile": <?php echo esc_html($carousel_row['mobile']); ?>}, "responsive": {"lg_desktop": <?php echo esc_html($desktop_screen_size); ?>, "desktop": <?php echo esc_html($tablet_screen_size); ?>, "tablet": <?php echo esc_html($mobile_land_screen_size); ?>, "mobile_landscape": <?php echo esc_html($mobile_screen_size); ?>}, "slidesPerView": {"lg_desktop": <?php echo esc_html($column_lg_desktop); ?>, "desktop": <?php echo esc_html($column_desktop); ?>, "tablet": <?php echo esc_html($column_tablet); ?>, "mobile_landscape": <?php echo esc_html($column_mobile_landscape); ?>, "mobile": <?php echo esc_html($column_mobile); ?>}, "slideToScroll": {"lg_desktop": <?php echo esc_html($_slides_to_scroll['lg_desktop']); ?>, "desktop": <?php echo esc_html($_slides_to_scroll['desktop']); ?>, "tablet": <?php echo esc_html($_slides_to_scroll['tablet']); ?>, "mobile_landscape": <?php echo esc_html($_slides_to_scroll['mobile_landscape']); ?>, "mobile": <?php echo esc_html($_slides_to_scroll['mobile']); ?> }, "navigation_mobile": <?php echo esc_html($navigation_mobile); ?>, "pagination_mobile": <?php echo esc_html($pagination_mobile); ?>, "stop_onHover": <?php echo esc_html($pause_hover); ?>, "enabled": <?php echo esc_html($is_carousel_accessibility); ?>, "prevSlideMessage": "<?php echo esc_html($accessibility_prev_slide_text); ?>", "nextSlideMessage": "<?php echo esc_html($accessibility_next_slide_text); ?>", "firstSlideMessage": "<?php echo esc_html($accessibility_first_slide_text); ?>", "lastSlideMessage": "<?php echo esc_html($accessibility_last_slide_text); ?>","keyboard": "<?php echo esc_html($postify_accessibility); ?>", "paginationBulletMessage": "<?php echo esc_html($accessibility_pagination_bullet_text); ?>" }'>
			<div class="swiper-wrapper">
				<?php self::postify_get_posts($options, $layout, $event_content_sorter, $postify_query, $postify_gl_id); ?>
			</div>
			<?php PostifyFunctions::postify_seo_schema_script($postify_query, $options); ?>
			<?php
			if ('true' === $pagination && 'ticker' !== $postify_layout_preset) {
			?>
				<div class="postify-pagination swiper-pagination <?php echo esc_html($bullet_types); ?>"
					style="--pagination_color: <?php echo esc_attr($pagination_color); ?>;--pagination_color_active: <?php echo esc_attr($pagination_color_active); ?>;--pagination_number_color: <?php echo esc_attr($pagination_number_color); ?>;--pagination_number_hover_color: <?php echo esc_attr($pagination_number_hover_color); ?>;--pagination_number_bg: <?php echo esc_attr($pagination_number_bg); ?>;--pagination_number_hover_bg: <?php echo esc_attr($pagination_number_hover_bg); ?>;
				"></div>
			<?php
			}
			if ('true' === $navigation && 'ticker' !== $postify_layout_preset) { ?>
				<div style="--nav_hide_on_mobile:<?php echo esc_attr($nav_hide_on_mobile); ?>;--nav_icon_radius:<?php echo esc_attr($nav_icon_radius); ?>;--nav_color:<?php echo esc_attr($nav_color); ?>;--nav_color_hover:<?php echo esc_attr($nav_color_hover); ?>;--nav_color_bg:<?php echo esc_attr($nav_color_bg); ?>;--nav_color_bg_hover:<?php echo esc_attr($nav_color_bg_hover); ?>;--nav_color_border:<?php echo esc_attr($nav_color_border); ?>;--nav_color_hover_border:<?php echo esc_attr($nav_color_hover_border); ?>;--nav_icon_size: <?php echo esc_attr($nav_icon_size); ?>px;
					"
					class="postify-button-next swiper-button-next <?php echo esc_html($carousel_nav_position); ?>"><i class="<?php echo esc_html($navigation_icons); ?>-right"></i></div>
				<div
					style="--nav_hide_on_mobile:<?php echo esc_attr($nav_hide_on_mobile); ?>; --nav_icon_radius:<?php echo esc_attr($nav_icon_radius); ?>;--nav_color:<?php echo esc_attr($nav_color); ?>;--nav_color_hover:<?php echo esc_attr($nav_color_hover); ?>;--nav_color_bg:<?php echo esc_attr($nav_color_bg); ?>;--nav_color_bg_hover:<?php echo esc_attr($nav_color_bg_hover); ?>;--nav_color_border:<?php echo esc_attr($nav_color_border); ?>;--nav_color_hover_border:<?php echo esc_attr($nav_color_hover_border); ?>;--nav_icon_size: <?php echo esc_attr($nav_icon_size); ?>px;
					"
					class="postify-button-prev swiper-button-prev <?php echo esc_html($carousel_nav_position); ?>"><i class="<?php echo esc_html($navigation_icons); ?>-left"></i></div><?php } ?>
		</div>
	</div>
</div>