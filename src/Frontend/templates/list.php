<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

use ThemeAtelier\Postify\Frontend\Helpers\PostifyLoopHtml;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;

/**
 *  List view file
 *
 * This template can be overridden by copying it to yourtheme/postify/templates/list.php
 *
 * @package    postify
 * @subpackage postify/Frontend/templates
 */

if (!defined('ABSPATH')) {
	exit;
}

$postify_settings                  = get_option('ta_postify_options');
$responsive_screen_setting = isset($postify_settings['responsive_screen_setting']) ? $postify_settings['responsive_screen_setting'] : '';
$desktop_screen_size           = isset($responsive_screen_setting['desktop']) ? $responsive_screen_setting['desktop'] : '1200';
$tablet_screen_size            = isset($responsive_screen_setting['tablet']) ? $responsive_screen_setting['tablet'] : '992';
$mobile_land_screen_size       = isset($responsive_screen_setting['mobile_landscape']) ? $responsive_screen_setting['mobile_landscape'] : '768';
$mobile_screen_size            = isset($responsive_screen_setting['mobile']) ? $responsive_screen_setting['mobile'] : '576';

$template_style = isset($options['template_style']) ? $options['template_style'] : 'custom';

// Initialise all length variables so every branch of the CSS block below has
// defined values. Unit default 'words' matches the settings field defaults.
$event_title_length_limit    = '';
$event_title_length_unit     = 'words';
$event_content_length_limit  = '20';
$event_content_length_unit   = 'words';
$event_content_type          = 'limit_content';
$template_title_length_limit = '';
$template_title_length_unit  = 'words';
$template_content_length_limit = '20';
$template_content_length_unit  = 'words';
$template_content_type         = 'limit_content';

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
	<?php if ($template_title_length_unit === 'lines') { ?>#postify_<?php echo esc_attr($postify_gl_id . ' '); ?>.event__title h2 a {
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
	<?php } ?>
	<?php if ($event_title_length_unit === 'lines') { ?>#postify_<?php echo esc_attr($postify_gl_id . ' '); ?>.postify__item--title a {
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
	<?php } ?>
</style>

<div id="postify_<?php echo esc_attr($postify_gl_id); ?>" class="<?php self::postify_wrapper_classes($options, $layout_preset, $postify_gl_id, $item_same_height_class); ?>" <?php self::wrapper_data($pagination_type, $pagination_type_mobile, $postify_gl_id); ?> data-sid="<?php echo esc_attr($postify_gl_id); ?>" data-lang="<?php echo esc_attr($ta_postify_lang); ?>"
	style="
--desktop_screen_size: <?php echo esc_attr($desktop_screen_size) ?>px;
--tablet_screen_size: <?php echo esc_attr($tablet_screen_size) ?>px;
--mobile_land_screen_size: <?php echo esc_attr($mobile_land_screen_size) ?>px;
--mobile_screen_size: <?php echo esc_attr($mobile_screen_size) ?>px;
--margin_between_event_half: <?php echo esc_attr($margin_between_event_half); ?>px;
">
	<?php
	PostifyLoopHtml::postify_section_title($options, $section_title, $show_section_title);
	PostifyLoopHtml::postify_preloader($show_preloader);
	?>
	<?php require PostifyFunctions::postify_locate_template('filter-bar.php'); ?>
	<div class="postify" style="<?php echo esc_attr($item_style_var) ?>">
		<div class="ta-row ta-<?php echo esc_attr($layout_preset); ?>">
			<?php self::postify_get_posts($options, $layout, $event_content_sorter, $postify_query, $postify_gl_id); ?>
		</div>
		<?php PostifyFunctions::postify_seo_schema_script($postify_query, $options); ?>
	</div>
	<?php require PostifyFunctions::postify_locate_template('pagination.php'); ?>
</div>