<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Item thumbnail
 *
 * This template can be overridden by copying it to yourtheme/postify/templates/item/thumbnail.php
 *
 * @package    postify
 * @subpackage postify/Frontend/templates
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

$_event_thumb_setting     = PostifyFunctions::postify_metabox_value('postify_event_thumb', $sorter);
$postify_link_rel        = PostifyFunctions::postify_metabox_value('postify_link_rel', $sorter);
$postify_page_link_type  = PostifyFunctions::postify_metabox_value('postify_page_link_type', $options);
$template_style           = isset($options['template_style']) ? $options['template_style'] : 'custom';

$lazy_load = isset($_event_thumb_setting['postify_img_lazy_load'])
	? $_event_thumb_setting['postify_img_lazy_load']
	: true;
$lazy_load = apply_filters('postify_img_lazy_load', $lazy_load);

$event_thumb_margin        = isset($_event_thumb_setting['event_thumb_margin']) ? $_event_thumb_setting['event_thumb_margin'] : array();
$event_thumb_margin_top    = ! empty($event_thumb_margin['top']) ? $event_thumb_margin['top'] : '0';
$event_thumb_margin_right = ! empty($event_thumb_margin['right']) ? $event_thumb_margin['right'] : '0';
$event_thumb_margin_bottom = ! empty($event_thumb_margin['bottom']) ? $event_thumb_margin['bottom'] : '0';
$event_thumb_margin_left  = ! empty($event_thumb_margin['left']) ? $event_thumb_margin['left'] : '0';
$event_thumb_margin       = "{$event_thumb_margin_top}px {$event_thumb_margin_right}px {$event_thumb_margin_bottom}px {$event_thumb_margin_left}px;";
$event_thumb_border_radius        = isset($_event_thumb_setting['event_thumb_border_radius']) ? $_event_thumb_setting['event_thumb_border_radius'] : array();
$event_thumb_border_radius_top    = ! empty($event_thumb_border_radius['top']) ? $event_thumb_border_radius['top'] : '0';
$event_thumb_border_radius_right  = ! empty($event_thumb_border_radius['right']) ? $event_thumb_border_radius['right'] : '0';
$event_thumb_border_radius_bottom = ! empty($event_thumb_border_radius['bottom']) ? $event_thumb_border_radius['bottom'] : '0';
$event_thumb_border_radius_left   = ! empty($event_thumb_border_radius['left']) ? $event_thumb_border_radius['left'] : '0';
$event_thumb_border_radius_unit   = ! empty($event_thumb_border_radius['unit']) ? $event_thumb_border_radius['unit'] : 'px';
$event_thumb_border_radius        = "{$event_thumb_border_radius_top}{$event_thumb_border_radius_unit} {$event_thumb_border_radius_right}{$event_thumb_border_radius_unit} {$event_thumb_border_radius_bottom}{$event_thumb_border_radius_unit} {$event_thumb_border_radius_left}{$event_thumb_border_radius_unit}";
$event_thumb_border = isset($_event_thumb_setting['event_thumb_border']) ? $_event_thumb_setting['event_thumb_border'] : array();
$border_all         = isset($event_thumb_border['all']) ? $event_thumb_border['all'] : '';
$border_style       = isset($event_thumb_border['style']) ? $event_thumb_border['style'] : 'solid';
$border_color       = isset($event_thumb_border['color']) ? $event_thumb_border['color'] : 'transparent';
$event_thumb_border = "{$border_all}px {$border_style} {$border_color};";
$thumbnail_background = isset($_event_thumb_setting['thumbnail_background']) ? $_event_thumb_setting['thumbnail_background'] : '';
$postify_lazy_load   = isset($options['postify_lazy_load']) ? $options['postify_lazy_load'] : '';

$g_option = get_option('ta_postify_options');
$carousel_preloader_color = isset($g_option['carousel_preloader_color']) ? $g_option['carousel_preloader_color'] : '';

$preloader_color      = isset($options['preloader_color']) ? $options['preloader_color'] : $carousel_preloader_color;
$postify_link_rel_text  = '' !== PostifyFunctions::postify_link_rel_value($options) ? 'rel="' . esc_attr(PostifyFunctions::postify_link_rel_value($options)) . '"' : ''; // Pre-escaped attribute.
$postify_link_target   = PostifyFunctions::postify_metabox_value('postify_link_target', $options);

if (PostifyFunctions::postify_metabox_value('event_thumb_show', $_event_thumb_setting)) :

	// Pre-made Templates carry their own Thumbnail Size / Custom Size options, kept entirely
	// separate from the Custom template type's (which live in the Content Fields sorter).
	// Without this the pre-made layouts would silently render at the Custom type's size.
	$postify_image_attr = PostifyFunctions::postify_sized_thumb(
		$_event_thumb_setting,
		$event->ID,
		$layout,
		'pre-made' === $template_style
			? PostifyFunctions::postify_premade_thumb_size($options, $layout)
			: null
	);


	$thumb_url      = $postify_image_attr['src'];
	$retina_img_src = $postify_image_attr['2x_src'];

	$retina_img_attr = '';
	if (! empty($retina_img_src)) {
		$retina_img_attr = 'srcset="' . esc_attr($thumb_url) . ', ' . esc_attr($retina_img_src) . ' 2x"';
	}

	$alter_text = PostifyFunctions::postify_thumb_alter_text($event->ID);

	// NOTE: the accordion layout is intentionally excluded from the JS lazy-loader. Its
	// panels are collapsed (display:none) until expanded, and the scroll-based lazy-loader
	// can't detect a hidden image as "in view" — so images only appeared after an unrelated
	// scroll fired the scan. Accordion thumbnails fall through to the normal <img src> path
	// (with native loading="lazy" when enabled), which loads correctly when a panel opens.
	if (('grid_layout' === $layout || 'masonry_layout' === $layout || 'list_layout' === $layout || 'minimal_list' === $layout) && $lazy_load && ! is_admin()) {
		wp_enqueue_script('postify-lazy');
		$image = sprintf(
			'<img data-postify_src="%1$s" %5$s class="postify-lazyload" width="%2$s" height="%3$s" alt="%4$s">',
			esc_url($thumb_url),
			esc_attr($postify_image_attr['width']),
			esc_attr($postify_image_attr['height']),
			esc_attr($alter_text),
			$retina_img_attr
		);
	} else {
		$lazy_loading = $postify_lazy_load ? 'loading="lazy"' : '';
		$image = sprintf(
			'<img %6$s %5$s src="%1$s" width="%2$s" height="%3$s" alt="%4$s">',
			esc_url($thumb_url),
			esc_attr($postify_image_attr['width']),
			esc_attr($postify_image_attr['height']),
			esc_attr($alter_text),
			$retina_img_attr,
			wp_kses_post($lazy_loading)
		);
	}

	// With no featured image (and no video/audio thumb) there is nothing to show, so the
	// whole thumbnail wrapper is skipped rather than emitting an empty bordered box. This
	// lets image-less cards collapse to their natural height; in a carousel the
	// .swiper-wrapper flex row is sized by its tallest slide, so a stray oversized
	// placeholder used to inflate every slide.
	$_thumb_has_media = ! empty($thumb_url)
		|| ! empty($postify_image_attr['video'])
		|| ! empty($postify_image_attr['audio']);

	if ($_thumb_has_media) :
?>

	<div class="postify__item--thumbnail"
		style="
			--postify-thumb-background: <?php echo esc_attr($thumbnail_background); ?>;
			--event_thumb_margin: <?php echo esc_attr($event_thumb_margin); ?>;
			--event_thumb_border: <?php echo esc_attr($event_thumb_border); ?>;
			--event_thumb_border_radius: <?php echo esc_attr($event_thumb_border_radius); ?>;
			--preloader_color: <?php echo esc_attr($preloader_color); ?>;
		">

		<?php
		// Show swiper lazy preloader for carousel-family layouts except ticker.
		// $layout is the resolved preset string (always 'carousel_layout' for ticker after PR1),
		// so we must read carousel_style from the ta_postify_layouts post meta to detect ticker.
		// carousel_style lives in ta_postify_layouts, NOT ta_postify_view_options ($options).
		$_thumb_layout_meta        = $scode_id ? get_post_meta($scode_id, 'ta_postify_layouts', true) : array();
		list($_thumb_layout, $_thumb_carousel_style) = PostifyFunctions::postify_resolve_layout(array(
			'postify_layout_preset' => $layout,
			'carousel_style'         => is_array($_thumb_layout_meta) && isset($_thumb_layout_meta['carousel_style']) ? $_thumb_layout_meta['carousel_style'] : 'standard',
		));
		$_thumb_is_carousel_family = in_array($_thumb_layout, array('carousel_layout', 'slider'), true);
		$_thumb_is_ticker          = ('carousel_layout' === $_thumb_layout && 'ticker' === $_thumb_carousel_style);
		?>
		<?php if ($postify_lazy_load && $_thumb_is_carousel_family && !$_thumb_is_ticker) : ?>
			<div class="swiper-lazy-preloader"
				style="--swiper-preloader-color: <?php echo esc_attr($preloader_color); ?>"></div>
		<?php endif; ?>

		<?php
		$tag       = 'a';
		$href      = '';
		$extra_cls = '';

		if ('popup' === $postify_page_link_type) {
			$extra_cls = 'popup-modal';
		} elseif ('none' === $postify_page_link_type) {
			$tag = 'span';
		} else {
			$href = PostifyFunctions::postify_event_link($event, $options);
		}
		?>

		<<?php echo esc_html($tag); ?>
			class="ta-postify-thumb <?php echo esc_attr($extra_cls); ?>"
			aria-label="<?php echo esc_attr($postify_image_attr['aria_label']); ?>"
			<?php if ($href) : ?>
			href="<?php echo esc_url($href); ?>"
			target="<?php echo esc_attr($postify_link_target); ?>"
			<?php endif; ?>
			<?php echo $postify_link_rel_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped rel attribute. ?>>

			<?php
			if (empty($postify_image_attr['video']) && empty($postify_image_attr['audio'])) {
				echo wp_kses($image, [
					'img' => [
						'src' => true,
						'srcset' => true,
						'alt' => true,
						'width' => true,
						'height' => true,
						'class' => true,
						'style' => true,
						'data-postify_src' => true,
						'loading' => true,
					],
				]);
			} elseif (! empty($postify_image_attr['video'])) {
				echo '<div class="ta-postify-post-video-thumb-area">' . wp_kses_post($postify_image_attr['video']) . '</div>';
			} elseif (! empty($postify_image_attr['audio'])) {
				echo '<div class="ta-postify-post-audio-thumb-area">' . wp_kses_post($postify_image_attr['audio']) . '</div>';
			}
			?>

		</<?php echo esc_html($tag); ?>>

	</div>

<?php
	endif; // $_thumb_has_media
endif; // event_thumb_show
?>