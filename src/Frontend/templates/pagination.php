<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

use ThemeAtelier\Postify\Frontend\Helpers\PostifyLoopHtml;

/**
 * Pagination display provider
 *
 * This template can be overridden by copying it to yourtheme/postify/templates/pagination.php
 *
 * @package    Postify
 * @subpackage Postify/public
 */

if (! defined('ABSPATH')) {
	exit;
}

if ($show_pagination) {
	// Paged argument.
	if (get_query_var('paged')) {
		$postify_paged = get_query_var('paged');
	} elseif (get_query_var('page')) {
		$postify_paged = get_query_var('page');
	} else {
		$postify_paged = 1;
	}
	$setting_options = get_option('ta_postify_options');
	$load_more_button_color = isset($setting_options['load_more_button_color']) ? $setting_options['load_more_button_color'] : array();
	$load_more_text_color = isset($load_more_button_color['text_color']) ? $load_more_button_color['text_color'] : '#5e5e5e';
	$load_more_text_hover = isset($load_more_button_color['text_hover']) ? $load_more_button_color['text_hover'] : '#ffffff';
	$load_more_border_color = isset($load_more_button_color['border_color']) ? $load_more_button_color['border_color'] : '#bbbbbb';
	$load_more_border_hover = isset($load_more_button_color['border_hover']) ? $load_more_button_color['border_hover'] : '#222222';
	$load_more_background = isset($load_more_button_color['background']) ? $load_more_button_color['background'] : '#ffffff';
	$load_more_active_background = isset($load_more_button_color['active_background']) ? $load_more_button_color['active_background'] : '#222222';
	$preloader_color = isset($load_more_button_color['preloader_color']) ? $load_more_button_color['preloader_color'] : '#222222';

	$g_pagination_color = isset($setting_options['g_pagination_color']) ? $setting_options['g_pagination_color'] : array();
	$pagination_btn_text_color = isset($g_pagination_color['text_color']) ? $g_pagination_color['text_color'] : '#5e5e5e';
	$pagination_btn_text_acolor = isset($g_pagination_color['text_acolor']) ? $g_pagination_color['text_acolor'] : '#ffffff';
	$pagination_btn_border_color = isset($g_pagination_color['border_color']) ? $g_pagination_color['border_color'] : '#bbbbbb';
	$pagination_btn_border_acolor = isset($g_pagination_color['border_acolor']) ? $g_pagination_color['border_acolor'] : '#0015b5';
	$pagination_btn_background = isset($g_pagination_color['background']) ? $g_pagination_color['background'] : '#ffffff';
	$pagination_btn_active_background = isset($g_pagination_color['active_background']) ? $g_pagination_color['active_background'] : '#0015b5';

	$load_more_button_text    = isset($options['load_more_button_text']) ? $options['load_more_button_text'] : 'Load More';
	$load_more_ending_message = isset($options['load_more_ending_message']) ? $options['load_more_ending_message'] : 'No more events available';
	$pagination_alignment = isset($options['pagination_alignment']) ? $options['pagination_alignment'] : 'left';

	$postify_loadmore_btn_color = isset($options['postify_loadmore_btn_color']) ? $options['postify_loadmore_btn_color'] : array();
	$load_more_text_color = !empty($postify_loadmore_btn_color['text_color']) ? $postify_loadmore_btn_color['text_color'] : $load_more_text_color;
	$load_more_text_hcolor = !empty($postify_loadmore_btn_color['text_hcolor']) ? $postify_loadmore_btn_color['text_hcolor'] : $load_more_text_hover;
	$load_more_border_color = !empty($postify_loadmore_btn_color['border_color']) ? $postify_loadmore_btn_color['border_color'] : $load_more_border_color;
	$load_more_border_hcolor = !empty($postify_loadmore_btn_color['border_hcolor']) ? $postify_loadmore_btn_color['border_hcolor'] : $load_more_border_hover;
	$load_more_background = !empty($postify_loadmore_btn_color['background']) ? $postify_loadmore_btn_color['background'] : $load_more_background;
	$load_more_active_background = !empty($postify_loadmore_btn_color['active_background']) ? $postify_loadmore_btn_color['active_background'] : $load_more_active_background;

	$postify_pagination_btn_color = isset($options['postify_pagination_btn_color']) ? $options['postify_pagination_btn_color'] : array();
	$pagination_btn_text_color = !empty($postify_pagination_btn_color['text_color']) ? $postify_pagination_btn_color['text_color'] : $pagination_btn_text_color;
	$pagination_btn_text_acolor = !empty($postify_pagination_btn_color['text_acolor']) ? $postify_pagination_btn_color['text_acolor'] : $pagination_btn_text_acolor;
	$pagination_btn_border_color = !empty($postify_pagination_btn_color['border_color']) ? $postify_pagination_btn_color['border_color'] : $pagination_btn_border_color;
	$pagination_btn_border_acolor = !empty($postify_pagination_btn_color['border_acolor']) ? $postify_pagination_btn_color['border_acolor'] : $pagination_btn_border_acolor;
	$pagination_btn_background = !empty($postify_pagination_btn_color['background']) ? $postify_pagination_btn_color['background'] : $pagination_btn_background;
	$pagination_btn_active_background = !empty($postify_pagination_btn_color['active_background']) ? $postify_pagination_btn_color['active_background'] : $pagination_btn_active_background;
	$pagination_border = isset($options['pagination_border']) ? $options['pagination_border'] : array();
	$pagination_border_all = isset($pagination_border['all']) ? $pagination_border['all'] : '';
	$pagination_border_style = isset($pagination_border['style']) ? $pagination_border['style'] : '';
	$pagination_border_color = !empty($pagination_border['color']) ? $pagination_border['color'] : $pagination_btn_border_color;
	$pagination_border_hover_color = !empty($pagination_border['hover_color']) ? $pagination_border['hover_color'] : $pagination_btn_border_acolor;
	$pagination_border = $pagination_border_all . 'px ' . $pagination_border_style . ' ' . $pagination_border_color;

	echo '<div class="ta-row">
		<div class="ta-col-xs-1 postify_py_0">
		<div style="
	--load_more_text_color: ' . esc_attr($load_more_text_color) . ';
	--load_more_text_hcolor: ' . esc_attr($load_more_text_hcolor) . ';
	--load_more_border_color: ' . esc_attr($load_more_border_color) . ';
	--load_more_border_hcolor: ' . esc_attr($load_more_border_hcolor) . ';
	--load_more_background: ' . esc_attr($load_more_background) . ';
	--load_more_active_background: ' . esc_attr($load_more_active_background) . ';
	--preloader_color: ' . esc_attr($preloader_color) . ';
	--pagination_btn_text_color: ' . esc_attr($pagination_btn_text_color) . ';
	--pagination_btn_text_acolor: ' . esc_attr($pagination_btn_text_acolor) . ';
	--pagination_btn_background: ' . esc_attr($pagination_btn_background) . ';
	--pagination_btn_active_background: ' . esc_attr($pagination_btn_active_background) . ';
	--pagination_alignment: ' . esc_attr($pagination_alignment) . ';
	--pagination_border: ' . esc_attr($pagination_border) . ';
	--pagination_border_hover_color: ' . esc_attr($pagination_border_hover_color) . ';
	">';
?>
	<span class="ta-postify-pagination-data" style="display:none;" data-loadmoretext="<?php echo esc_attr($load_more_button_text); ?>" data-endingtext="<?php echo esc_attr($load_more_ending_message); ?>"></span>

	<nav class="postify__event_pagination postify-on-desktop <?php echo esc_attr($pagination_type); ?>" aria-label="<?php esc_attr_e('Pagination', 'postify'); ?>">
		<?php PostifyLoopHtml::postify_pagination_bar($events_found, $options, $layout, $postify_gl_id, $postify_paged); ?>
	</nav>
<?php
	echo '</div></div>		
		</div>';
}
?>