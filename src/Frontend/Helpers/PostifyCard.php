<?php
/**
 * The pieces of a pre-made card: image, title, text, link, button, colours.
 *
 * The first pre-made templates each carry their own copy of this code. The
 * templates made for one kind of post type (Shop card, Ticket, Job board, …)
 * share it instead, so they stay short enough to copy into a theme and edit.
 *
 * Every piece follows the layout's Display settings for pre-made templates:
 * Thumbnail Size, Title and Content limits, Content Type, Read More, colours.
 *
 * @package Postify
 */

namespace ThemeAtelier\Postify\Frontend\Helpers;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Card building blocks for pre-made templates.
 */
class PostifyCard
{
	/**
	 * The card's opening tag, with the template's classes and colours.
	 *
	 * @param \WP_Post $post          The post.
	 * @param array    $options       The layout's view options.
	 * @param string   $wrapper_class The loop's item classes.
	 * @param string   $template      Template key, e.g. 'product-one'.
	 * @param string   $family        'grid' or 'minimal_list'.
	 * @return string
	 */
	public static function open($post, $options, $wrapper_class, $template, $family)
	{
		$settings     = get_option('ta_postify_options');
		$scheme       = is_array($settings) && isset($settings['pre_made_theme_color_scheme']) ? (array) $settings['pre_made_theme_color_scheme'] : array();
		$own          = isset($options['event_thumb_meta_color']) ? (array) $options['event_thumb_meta_color'] : array();
		$featured     = !empty($own['featured']) ? $own['featured'] : (!empty($scheme['featured']) ? $scheme['featured'] : '#222222');
		$non_featured = !empty($own['non_featured']) ? $own['non_featured'] : (!empty($scheme['non_featured']) ? $scheme['non_featured'] : '#222222');
		$align        = isset($options['content_alignment']) && in_array($options['content_alignment'], array('left', 'center', 'right'), true) ? $options['content_alignment'] : 'left';
		$family_class = 'minimal_list' === $family ? 'list' : 'grid';

		$classes = trim($wrapper_class) . ' ' . $template . ' postify-card postify-card--' . $family_class . '-' . $template . ' content_' . $align;
		if ('minimal_list' === $family && !empty($options['list_template'])) {
			$classes .= ' ' . $options['list_template'];
		}

		return sprintf(
			'<div style="--featured: %1$s; --non_featured: %2$s; --content_alignment: %3$s;" class="%4$s" data-id="%5$d">',
			esc_attr($featured),
			esc_attr($non_featured),
			esc_attr($align),
			esc_attr($classes),
			(int) $post->ID
		);
	}

	/**
	 * The card's image, sized by the layout's Thumbnail Size.
	 *
	 * @param \WP_Post $post          The post.
	 * @param array    $options       The layout's view options.
	 * @param string   $layout_preset The layout.
	 * @return array{src:string,src2x:string,width:int|string,height:int|string,alt:string,has_image:bool}
	 */
	public static function image($post, $options, $layout_preset = '')
	{
		$thumb_id    = get_post_thumbnail_id($post->ID);
		$placeholder = apply_filters('postify_no_thumb_placeholder', POSTIFY_DIR_URL . 'src/Frontend/assets/img/placeholder.png');

		if ('slider' === $layout_preset) {
			$size   = isset($options['slider_thumbnail_size']) ? $options['slider_thumbnail_size'] : 'full';
			$custom = isset($options['slider_thumbnail_custom_size']) ? (array) $options['slider_thumbnail_custom_size'] : array();
		} else {
			$size   = isset($options['thumbnail_size']) ? $options['thumbnail_size'] : 'custom';
			$custom = isset($options['thumbnail_custom_size']) ? (array) $options['thumbnail_custom_size'] : array();
		}
		$width  = isset($custom['top']) ? (int) $custom['top'] : 0;
		$height = isset($custom['right']) ? (int) $custom['right'] : 0;
		$crop   = isset($custom['style']) && 'Hard-crop' === $custom['style'];
		$load2x = !empty($options['thumbnail_load_2x']);

		$out = array(
			'src'       => $placeholder,
			'src2x'     => '',
			'width'     => $width ? $width : 600,
			'height'    => $height ? $height : 450,
			'alt'       => wp_strip_all_tags(get_the_title($post)),
			'has_image' => (bool) $thumb_id,
		);
		if (!$thumb_id) {
			return $out;
		}

		$full = wp_get_attachment_image_src($thumb_id, 'full');
		if ('custom' === $size && $width && $height && $full && $full[1] >= $width && $full[2] >= $height) {
			$out['src'] = PostifyFunctions::postify_resize($full[0], $width, $height, $crop);
			if ($load2x && $full[1] >= $width * 2 && $full[2] >= $height * 2) {
				$out['src2x'] = PostifyFunctions::postify_resize($full[0], $width * 2, $height * 2, $crop);
			}
			return $out;
		}

		$sized = wp_get_attachment_image_src($thumb_id, 'custom' === $size ? 'large' : $size);
		if ($sized) {
			$out['src']    = $sized[0];
			$out['width']  = $sized[1];
			$out['height'] = $sized[2];
		}
		$alt = get_post_meta($thumb_id, '_wp_attachment_image_alt', true);
		if (is_string($alt) && '' !== trim($alt)) {
			$out['alt'] = $alt;
		}
		return $out;
	}

	/**
	 * The <img> tag for image().
	 *
	 * @param array  $image See image().
	 * @param string $class Extra class.
	 * @return string
	 */
	public static function img($image, $class = '')
	{
		return sprintf(
			'<img src="%1$s"%2$s alt="%3$s" width="%4$s" height="%5$s" loading="lazy" decoding="async"%6$s />',
			esc_url($image['src']),
			'' !== $image['src2x'] ? ' srcset="' . esc_url($image['src']) . ' 1x, ' . esc_url($image['src2x']) . ' 2x"' : '',
			esc_attr($image['alt']),
			esc_attr((string) $image['width']),
			esc_attr((string) $image['height']),
			'' !== $class ? ' class="' . esc_attr($class) . '"' : ''
		);
	}

	/**
	 * The title, cut to the layout's Title Length, or '' when the title is hidden.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $options The layout's view options.
	 * @return string Plain text.
	 */
	public static function title($post, $options)
	{
		if (isset($options['event_title_display']) && !$options['event_title_display']) {
			return '';
		}
		$title = wp_strip_all_tags(get_the_title($post));
		$limit = isset($options['template_title_limit']) ? (array) $options['template_title_limit'] : array();
		$count = isset($limit['all']) ? (int) $limit['all'] : 0;
		$unit  = isset($limit['unit']) ? $limit['unit'] : 'words';
		if ($count > 0) {
			$after = apply_filters('postify_event_title_limit_after', '...');
			if ('words' === $unit) {
				$title = wp_trim_words($title, $count, $after);
			} elseif ('characters' === $unit) {
				$title = wp_html_excerpt($title, $count, $after);
			}
		}
		return $title;
	}

	/**
	 * The text under the title, per the layout's Content settings, or '' when
	 * the content is hidden.
	 *
	 * @param \WP_Post $post          The post.
	 * @param array    $options       The layout's view options.
	 * @param int      $default_words Length when the layout sets none.
	 * @return string HTML.
	 */
	public static function text($post, $options, $default_words = 20)
	{
		if (isset($options['event_content_display']) && !$options['event_content_display']) {
			return '';
		}
		$type   = isset($options['template_content_type']) ? $options['template_content_type'] : 'limit_content';
		$limit  = isset($options['template_content_length_type']) ? (array) $options['template_content_length_type'] : array();
		$count  = isset($limit['all']) && '' !== $limit['all'] ? (int) $limit['all'] : $default_words;
		$unit   = isset($limit['unit']) ? $limit['unit'] : 'words';
		$strip  = apply_filters('postify_strip_shortcode_in_page_content', false);
		$source = $strip ? strip_shortcodes($post->post_content) : $post->post_content;

		if ('excerpt' === $type) {
			return wp_kses_post(get_the_excerpt($post));
		}
		$content = apply_filters('postify_the_content', $source);
		if ('full_content' === $type) {
			return wp_kses_post($content);
		}
		if ($count <= 0) {
			return wp_kses_post($content);
		}
		if ('characters' === $unit) {
			$content = PostifyFunctions::limit_content_chr($content, $count, ' [...]');
		} elseif ('lines' === $unit) {
			$content = PostifyFunctions::postify_line_clamp_text($content, $count);
		} else {
			$content = wp_trim_words(wp_strip_all_tags(strip_shortcodes($content)), $count, '…');
		}
		return wp_kses_post(force_balance_tags($content));
	}

	/**
	 * The attributes of a link to the item, per the layout's Detail Page
	 * settings (page, popup or none).
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $options The layout's view options.
	 * @param string   $class   Class for the link.
	 * @return string
	 */
	public static function link_attr($post, $options, $class = '')
	{
		return PostifyFunctions::postify_premade_link_attr($post, $options, $class);
	}

	/**
	 * Some markup linked to the item, or in a <span> when the layout's
	 * Detail Page Link Type is "None" (and for types with no page of their own).
	 *
	 * @param string   $html    Escaped markup.
	 * @param \WP_Post $post    The post.
	 * @param array    $options The layout's view options.
	 * @param string   $class   Class for the link.
	 * @param string   $extra   More escaped attributes, e.g. an aria-label.
	 * @return string
	 */
	public static function linked($html, $post, $options, $class = '', $extra = '')
	{
		$type = isset($options['postify_page_link_type']) ? $options['postify_page_link_type'] : 'single_page';
		if ('none' === $type) {
			return '' !== $class || '' !== $html ? '<span' . ('' !== $class ? ' class="' . esc_attr($class) . '"' : '') . '>' . $html . '</span>' : '';
		}
		return '<a ' . self::link_attr($post, $options, $class) . ('' !== $extra ? ' ' . $extra : '') . '>' . $html . '</a>';
	}

	/**
	 * The button to the item's page, or '' when the layout or the post's
	 * kind has none.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $options The layout's view options.
	 * @param string   $class   Class for the button.
	 * @param bool     $arrow   Add an arrow after the text.
	 * @return string
	 */
	public static function button($post, $options, $class = 'postify-card__btn', $arrow = false)
	{
		$show = !isset($options['event_read_more_button_display']) || !empty($options['event_read_more_button_display']);
		if (!$show || !PostifyPostKinds::card_rules($post, $options)['button']) {
			return '';
		}
		$label = PostifyPostKinds::button_label(isset($options['event_read_more_button_label']) ? $options['event_read_more_button_label'] : '', PostifyPostKinds::kind($post->post_type));
		return '<a ' . self::link_attr($post, $options, $class) . '>' . esc_html($label) . ($arrow ? '<i class="icofont-long-arrow-right" aria-hidden="true"></i>' : '') . '</a>';
	}

	/**
	 * The post's first term in its main taxonomy, linked, or ''.
	 *
	 * @param \WP_Post $post    The post.
	 * @param array    $options The layout's view options.
	 * @return string HTML.
	 */
	public static function term($post, $options)
	{
		if (isset($options['event_category_display']) && !$options['event_category_display']) {
			return '';
		}
		$taxonomy = PostifyFunctions::postify_primary_taxonomy($post->post_type);
		$terms    = $taxonomy ? get_the_terms($post, $taxonomy) : false;
		if (!$terms || is_wp_error($terms)) {
			return '';
		}
		$term = reset($terms);
		$link = get_term_link($term);
		return is_wp_error($link) ? esc_html($term->name) : '<a href="' . esc_url($link) . '">' . esc_html($term->name) . '</a>';
	}

	/**
	 * A product's price, rating, cart button and badges, per the layout's
	 * product options.
	 *
	 * @param \WP_Post $post    The product.
	 * @param array    $options The layout's view options.
	 * @return array{price:string,rating:string,cart:string,sale:bool,sold_out:bool,rating_value:float}
	 */
	public static function product($post, $options)
	{
		$out = array('price' => '', 'rating' => '', 'cart' => '', 'sale' => false, 'sold_out' => false, 'rating_value' => 0.0);
		$on  = static function ($key) use ($options) {
			return !isset($options[$key]) || !empty($options[$key]);
		};

		if (PostifyPostTypeSupport::is_product($post->post_type)) {
			$product = wc_get_product($post);
			if (!$product) {
				return $out;
			}
			$out['sale']     = $product->is_on_sale();
			$out['sold_out'] = !$product->is_in_stock();
			if ($on('product_show_price')) {
				$out['price'] = wp_kses_post($product->get_price_html());
			}
			if ($on('product_show_rating') && $product->get_rating_count() > 0 && function_exists('wc_get_rating_html')) {
				$out['rating']       = wp_kses_post(wc_get_rating_html($product->get_average_rating(), $product->get_rating_count()));
				$out['rating_value'] = (float) $product->get_average_rating();
			}
			if ($on('product_show_cart')) {
				$out['cart'] = PostifyPostTypeSupport::add_to_cart_button($product);
			}
		} elseif ('download' === $post->post_type && function_exists('edd_price') && $on('product_show_price')) {
			ob_start();
			edd_price($post->ID);
			$out['price'] = wp_kses_post(ob_get_clean());
		}
		return $out;
	}
}
