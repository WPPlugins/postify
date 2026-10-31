<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 *  Carousel view
 *
 * @package    Postify
 * @subpackage Postify/public/template
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyLoopHtml;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;

if (!defined('ABSPATH')) {
	exit;
}
$timeline_style = isset($layout['timeline_style']) ? $layout['timeline_style'] : 'vertical';
$postify_settings         = get_option('ta_postify_options');
$responsive_screen_setting	   = isset($postify_settings['responsive_screen_setting']) ? $postify_settings['responsive_screen_setting'] : '';
$desktop_screen_size           = isset($responsive_screen_setting['desktop']) ? $responsive_screen_setting['desktop'] : '1200';
$tablet_screen_size            = isset($responsive_screen_setting['tablet']) ? $responsive_screen_setting['tablet'] : '992';
$mobile_land_screen_size       = isset($responsive_screen_setting['mobile_landscape']) ? $responsive_screen_setting['mobile_landscape'] : '768';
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
$vertical_timeline_style = isset($options['vertical_timeline_style']) ? $options['vertical_timeline_style'] : 'style_01';
$horizontal_timeline_style = isset($options['horizontal_timeline_style']) ? $options['horizontal_timeline_style'] : 'style_01';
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
		if ($event_title_length_unit === 'lines') { ?>#postify_<?php echo esc_attr($postify_gl_id . ' '); ?>.postify__item--title a {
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

<?php if ($timeline_style === 'horizontal') {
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

	$carousel_autoplay    = 'false';
	$autoplay_speed       = '2000';
	$carousel_speed       = '600';
	$ticker_speed         = '3000';
	$pause_hover          = 'true';
	$multi_rows_slide_effect         = 'slide';

	$carousel_auto_height = 'false';
	$number_of_columns    = isset($options['postify_number_of_columns']) ? $options['postify_number_of_columns'] : array();

	$slide_effect         = 'slide';
	$column_lg_desktop = !empty($number_of_columns['lg_desktop']) ? $number_of_columns['lg_desktop'] : '3';
	$column_desktop = !empty($number_of_columns['desktop']) ? $number_of_columns['desktop'] : '3';
	$column_tablet = !empty($number_of_columns['tablet']) ? $number_of_columns['tablet'] : '2';
	$column_mobile_landscape = !empty($number_of_columns['mobile_landscape']) ? $number_of_columns['mobile_landscape'] : '1';
	$column_mobile = !empty($number_of_columns['mobile']) ? $number_of_columns['mobile'] : '1';
	$infinite_loop        = 'true';
	$ticker_slide_width   = '450';
	$lazy_load            = (isset($options['postify_lazy_load']) && ($options['postify_lazy_load'])) ? 'true' : 'false';
	if ('cube' === $slide_effect || 'flip' === $slide_effect) {
		$carousel_auto_height = 'false';
		$lazy_load            = 'false';
	}
	$ta_postify_fade_class = '';
	if ('fade' === $slide_effect) {
		$ta_postify_fade_class = ' postify-carousel-fade';
	}

	$carousel_nav_position = PostifyFunctions::postify_metabox_value('postify_carousel_nav_position', $options, 'top_right');
	$postify_nav_position = 'initial';
	if ('vertically_center_outer' === $carousel_nav_position) {
		$postify_nav_position = 'static';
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
	$ta_postify_class = '';
	if ('hide_on_mobile' === $_navigation) {
		$ta_postify_class .= ' navigation_hide_on_mobile';
	}

	$dynamic_bullets    = (isset($options['postify_dynamicBullets']) && ($options['postify_dynamicBullets'])) ? 'true' : 'false';
	$bullet_types       = (isset($options['bullet_types'])) ? $options['bullet_types'] : '';
	$postify_accessibility  = (isset($options['postify_accessibility']) && ($options['postify_accessibility'])) ? 'true' : 'false';
	$touch_swipe        = (isset($options['touch_swipe']) && ($options['touch_swipe'])) ? 'true' : 'false';
	$slider_draggable   = (isset($options['slider_draggable']) && ($options['slider_draggable'])) ? 'true' : 'false';
	$slider_mouse_wheel = (isset($options['slider_mouse_wheel']) && ($options['slider_mouse_wheel'])) ? 'true' : 'false';
	$center_mode        = 'false';
	$mobile_landscape   = isset($number_of_columns['mobile_landscape']) ? $number_of_columns['mobile_landscape'] : '2';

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
} ?>


<div id="postify_<?php echo esc_attr($postify_gl_id); ?>" class="<?php echo esc_attr($timeline_style) ?>_timeline <?php self::postify_wrapper_classes($options, $layout_preset, $postify_gl_id); ?>" <?php self::wrapper_data($pagination_type, $pagination_type_mobile, $postify_gl_id); ?> data-lang="<?php echo esc_attr($ta_postify_lang); ?>" data-layout="<?php echo esc_attr($layout_preset) ?>"
	style="
--desktop_screen_size: <?php echo esc_attr($desktop_screen_size); ?>px;
--tablet_screen_size: <?php echo esc_attr($tablet_screen_size); ?>px;
--mobile_land_screen_size: <?php echo esc_attr($mobile_land_screen_size); ?>px;
--mobile_screen_size: <?php echo esc_attr($mobile_screen_size); ?>px;
--margin_between_event_half: <?php echo esc_attr($margin_between_event_half); ?>px;
">
	<?php
	PostifyLoopHtml::postify_section_title($options, $section_title, $show_section_title);
	PostifyLoopHtml::postify_preloader($show_preloader);
	?>
	<?php require PostifyFunctions::postify_locate_template('filter-bar.php');

	if ($timeline_style === 'vertical') {
	?>
		<div class="postify" style="<?php echo esc_attr($item_style_var) ?>">
			<div class="ta-row layout_timeline <?php echo esc_attr($vertical_timeline_style) ?>">
				<?php self::postify_get_posts($options, $layout, $event_content_sorter, $postify_query, $postify_gl_id); ?>
			</div>
			<?php PostifyFunctions::postify_seo_schema_script($postify_query, $options); ?>
		</div>
		<?php require PostifyFunctions::postify_locate_template('pagination.php'); ?>
	<?php
	} else {
	?>
		<div class="postify event_<?php echo esc_attr($layout_preset);
									echo $carousel_nav_position === 'vertically_center_outer' ? 'vertically_center_outer' : '' ?>" style="<?php echo esc_attr($item_style_var) ?>">
			<div style="--nav-position:<?php echo esc_attr($postify_nav_position); ?>" id="ta-postify-id-<?php echo esc_html($postify_gl_id); ?>" class=" layout_timeline <?php echo esc_attr($horizontal_timeline_style) ?> ta-postify-swiper ta-postify-carousel <?php echo esc_html($swiper_class . $carousel_nav_position . $ta_postify_fade_class . $ta_postify_class); ?>" dir="ltr" data-carousel='{"mode":"standard", "speed":<?php echo esc_html($carousel_speed); ?>, "ticker_speed":<?php echo esc_html($ticker_speed); ?>, "ticker_width":<?php echo esc_html($ticker_slide_width); ?>, "items":3, "spaceBetween":<?php echo esc_html($margin_between_event); ?>, "navigation":<?php echo esc_html($navigation); ?>, "pagination": false, "autoplay": <?php echo esc_html($carousel_autoplay); ?>, "autoplay_speed": <?php echo esc_html($autoplay_speed); ?>, "loop": false, "autoHeight": <?php echo esc_html($carousel_auto_height); ?>, "lazy":  <?php echo esc_html($lazy_load); ?>, "effect": "<?php echo esc_html($slide_effect); ?>", "simulateTouch": <?php echo esc_html($slider_draggable); ?>, "slider_mouse_wheel": <?php echo esc_html($slider_mouse_wheel); ?>, "allowTouchMove": <?php echo esc_html($touch_swipe); ?>, "dynamicBullets": <?php echo esc_html($dynamic_bullets); ?>, "bullet_types": "<?php echo esc_html($bullet_types); ?>", "center_mode": <?php echo esc_html($center_mode); ?>, "slidesRow": {"lg_desktop": 1, "desktop": 1, "tablet": 1, "mobile_landscape": 1, "mobile": 1}, "responsive": {"lg_desktop": <?php echo esc_html($desktop_screen_size); ?>, "desktop": <?php echo esc_html($tablet_screen_size); ?>, "tablet": <?php echo esc_html($mobile_land_screen_size); ?>, "mobile_landscape": <?php echo esc_html($mobile_screen_size); ?>}, "slidesPerView": {"lg_desktop": <?php echo esc_html($column_lg_desktop); ?>, "desktop": <?php echo esc_html($column_desktop); ?>, "tablet": <?php echo esc_html($column_tablet); ?>, "mobile_landscape": <?php echo esc_html($column_mobile_landscape); ?>, "mobile": <?php echo esc_html($column_mobile); ?>}, "slideToScroll": {"lg_desktop": 1, "desktop": 1, "tablet": 1, "mobile_landscape": 1, "mobile": 1 }, "navigation_mobile": <?php echo esc_html($navigation_mobile); ?>, "pagination_mobile": false, "stop_onHover": <?php echo esc_html($pause_hover); ?>, "enabled": false, "prevSlideMessage": "", "nextSlideMessage": "", "firstSlideMessage": "", "lastSlideMessage": "","keyboard": true, "paginationBulletMessage": "" }'>
				<div class="swiper-wrapper">
					<?php self::postify_get_posts($options, $layout, $event_content_sorter, $postify_query, $postify_gl_id); ?>
				</div>
				<?php PostifyFunctions::postify_seo_schema_script($postify_query, $options); ?>

					<div
						style="--nav_hide_on_mobile:<?php echo esc_attr($nav_hide_on_mobile); ?>;--nav_icon_radius:<?php echo esc_attr($nav_icon_radius); ?>;--nav_color:<?php echo esc_attr($nav_color); ?>;--nav_color_hover:<?php echo esc_attr($nav_color_hover); ?>;--nav_color_bg:<?php echo esc_attr($nav_color_bg); ?>;--nav_color_bg_hover:<?php echo esc_attr($nav_color_bg_hover); ?>;--nav_color_border:<?php echo esc_attr($nav_color_border); ?>;--nav_color_hover_border:<?php echo esc_attr($nav_color_hover_border); ?>;--nav_icon_size: <?php echo esc_attr($nav_icon_size); ?>px;"
						class="postify-button-next horizontal_timeline_next swiper-button-next <?php echo esc_html($carousel_nav_position); ?>"><i class="<?php echo esc_html($navigation_icons); ?>-right"></i></div>
					<div
						style="--nav_hide_on_mobile:<?php echo esc_attr($nav_hide_on_mobile); ?>;--nav_icon_radius:<?php echo esc_attr($nav_icon_radius); ?>;--nav_color:<?php echo esc_attr($nav_color); ?>;--nav_color_hover:<?php echo esc_attr($nav_color_hover); ?>;--nav_color_bg:<?php echo esc_attr($nav_color_bg); ?>;--nav_color_bg_hover:<?php echo esc_attr($nav_color_bg_hover); ?>;--nav_color_border:<?php echo esc_attr($nav_color_border); ?>;--nav_color_hover_border:<?php echo esc_attr($nav_color_hover_border); ?>;--nav_icon_size: <?php echo esc_attr($nav_icon_size); ?>px;"
						class="postify-button-prev horizontal_timeline_prev swiper-button-prev <?php echo esc_html($carousel_nav_position); ?>"><i class="<?php echo esc_html($navigation_icons); ?>-left"></i></div>
			</div>
		</div>
	<?php
	}
	?>
</div>