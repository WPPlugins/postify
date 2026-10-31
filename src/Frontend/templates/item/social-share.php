<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template files are included from inside a method, so these variables are local, not globals. Their names are part of the theme-override contract.

/**
 * Social share
 *
 * This template can be overridden by copying it to yourtheme/postify/templates/item/social-share.php
 *
 * @package    postify
 * @subpackage postify/Frontend/templates
 */

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;
if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

$template_style   = isset($options['template_style']) ? $options['template_style'] : 'custom';
$postify_event_social_share   = PostifyFunctions::postify_metabox_value('postify_event_social_share', $sorter);
$social_share_media   = PostifyFunctions::postify_metabox_value('social_sharing_media', $postify_event_social_share);
$social_icon_shape    = PostifyFunctions::postify_metabox_value('social_icon_shape', $postify_event_social_share);
$show_social_media    = PostifyFunctions::postify_metabox_value('show_social_media', $postify_event_social_share);

$event_social_share_margin = PostifyFunctions::postify_metabox_value('social_margin', $postify_event_social_share);
$event_social_share_margin_top = PostifyFunctions::postify_metabox_value('top', $event_social_share_margin);
$event_social_share_margin_right = PostifyFunctions::postify_metabox_value('right', $event_social_share_margin);
$event_social_share_margin_bottom = PostifyFunctions::postify_metabox_value('bottom', $event_social_share_margin);
$event_social_share_margin_left = PostifyFunctions::postify_metabox_value('left', $event_social_share_margin);
if ('custom' === $template_style) {
	$event_social_share_margin = "{$event_social_share_margin_top}px {$event_social_share_margin_right}px {$event_social_share_margin_bottom}px {$event_social_share_margin_left}px;";
} else {
	$event_social_share_margin = '';
}
$g_option = get_option('ta_postify_options');
$g_social_icon_color = isset($g_option['g_social_icon_color']) ? $g_option['g_social_icon_color'] : '';
$icon_color = isset($g_social_icon_color['icon_color']) ? $g_social_icon_color['icon_color'] : '#ffffff';
$icon_hover_color = isset($g_social_icon_color['icon_hover_color']) ? $g_social_icon_color['icon_hover_color'] : '#ffffff';
$icon_bg = isset($g_social_icon_color['icon_bg']) ? $g_social_icon_color['icon_bg'] : '#222222';
$icon_bg_hover = isset($g_social_icon_color['icon_bg_hover']) ? $g_social_icon_color['icon_bg_hover'] : '#263ad0';

$social_icon_color = PostifyFunctions::postify_metabox_value('social_icon_color', $postify_event_social_share);
$social_icon_icon_color = !empty($social_icon_color['icon_color']) ? $social_icon_color['icon_color'] : $icon_color;
$social_icon_icon_hover_color = !empty($social_icon_color['icon_hover_color']) ? $social_icon_color['icon_hover_color'] : $icon_hover_color;
$social_icon_icon_bg = !empty($social_icon_color['icon_bg']) ? $social_icon_color['icon_bg'] : $icon_bg;
$social_icon_icon_bg_hover = !empty($social_icon_color['icon_bg_hover']) ? $social_icon_color['icon_bg_hover'] : $icon_bg_hover;
$social_icon_border =  isset($postify_event_social_share['social_icon_border']) ? $postify_event_social_share['social_icon_border'] : '';
$social_icon_border_all = isset($social_icon_border['all']) ? $social_icon_border['all'] . 'px' : '';
$social_icon_border_style = isset($social_icon_border['style']) ? $social_icon_border['style'] : '';

$social_icon_border = isset($g_option['social_icon_border_color']) ? $g_option['social_icon_border_color'] : '';
$icon_border_color = isset($social_icon_border['color']) ? $social_icon_border['color'] : '#222222';
$icon_border_hover_color = isset($social_icon_border['hover_color']) ? $social_icon_border['hover_color'] : '#222222';
$social_icon_border_color = !empty($social_icon_border['color']) ? $social_icon_border['color'] : $icon_border_color;
$social_icon_border_hover_color = !empty($social_icon_border['hover_color']) ? $social_icon_border['hover_color'] : $icon_border_hover_color;

$social_icon_custom_color = PostifyFunctions::postify_metabox_value('social_icon_custom_color', $postify_event_social_share);
$social_position = PostifyFunctions::postify_metabox_value('social_position', $postify_event_social_share);
$custom_colors_class = "";
$custom_colors = "";
if ($social_icon_custom_color === 'custom') {
	$custom_colors_class = "custom_color";
	$custom_colors = "--social_icon_icon_color: $social_icon_icon_color; --social_icon_icon_hover_color: $social_icon_icon_hover_color; --social_icon_icon_bg: $social_icon_icon_bg; --social_icon_icon_bg_hover: $social_icon_icon_bg_hover;--social_icon_border_all: $social_icon_border_all;--social_icon_border_style: $social_icon_border_style;--social_icon_border_color: $social_icon_border_color;--social_icon_border_hover_color: $social_icon_border_hover_color;";
}

if ($show_social_media && !empty($social_share_media) && is_array($social_share_media)) {
	echo '<div class="postify__item__social-share ' . esc_attr($custom_colors_class) . '"
style="
--event_social_share_margin: ' . esc_attr($event_social_share_margin) . ';
' . wp_kses_post($custom_colors) . ';
--social_position: ' . esc_attr($social_position) . ';
"
>';
	do_action('postify_add_first_socials');
	foreach ($social_share_media as $style_key => $style_value) {
		switch ($style_value) {
			case 'facebook':
?>
				<a target="_blank" title="<?php echo esc_attr('Facebook', 'postify') ?>" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo esc_attr(get_the_permalink($event)); ?>" class="postify-social-icon postify-facebook <?php echo esc_attr($social_icon_shape); ?>" onClick="window.open('https://www.facebook.com/sharer.php?u=<?php echo esc_attr(get_the_permalink($event)); ?>','Facebook','width=450,height=300,left='+(screen.availWidth/2-300)+',top='+(screen.availHeight/2-150)+''); return false;"><i class="icofont-facebook"></i></a>
			<?php
				break;
			case 'twitter':
			?>
				<a target="_blank" title="<?php echo esc_attr('Twitter', 'postify') ?>" onClick="window.open('https://twitter.com/share?url=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;text=<?php echo esc_attr(get_the_title($event)); ?>','Twitter share','width=450,height=300,left='+(screen.availWidth/2-300)+',top='+(screen.availHeight/2-150)+''); return false;" href="https://twitter.com/share?url=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;text=<?php echo esc_attr(get_the_title($event)); ?>" class="postify-social-icon postify-twitter <?php echo esc_attr($social_icon_shape); ?>"> <i class="icofont-twitter"></i></a>
			<?php
				break;
			case 'linkedIn':
			?>
				<a target="_blank" title="<?php echo esc_attr('linkedIn', 'postify') ?>" href="https://www.linkedin.com/shareArticle?mini=true&amp;url=<?php echo esc_attr(get_the_permalink($event)); ?>" class="postify-social-icon postify-linkedin <?php echo esc_attr($social_icon_shape); ?>" onClick="window.open('https://www.linkedin.com/shareArticle?mini=true&amp;url=<?php echo esc_attr(get_the_permalink($event)); ?>','Linkedin','width=450,height=300,left='+(screen.availWidth/2-431)+',top='+(screen.availHeight/2-250)+''); return false;" href="https://www.linkedin.com/shareArticle?mini=true&amp;url=<?php echo esc_attr(get_the_permalink($event)); ?>"> <i class="icofont-linkedin"></i></a>
			<?php
				break;
			case 'pinterest':
			?>
				<a target="_blank" title="<?php echo esc_attr('Pinterest', 'postify') ?>" href='javascript:void((function()%7Bvar%20e=document.createElement(&apos;script&apos;);e.setAttribute(&apos;type&apos;,&apos;text/javascript&apos;);e.setAttribute(&apos;charset&apos;,&apos;UTF-8&apos;);e.setAttribute(&apos;src&apos;,&apos;https://assets.pinterest.com/js/pinmarklet.js?r=&apos;+Math.random()*99999999);document.body.appendChild(e)%7D)());' class="postify-social-icon postify-pinterest <?php echo esc_attr($social_icon_shape); ?>"> <i class="icofont-pinterest"></i></a>
			<?php
				break;
			case 'email':
			?>
				<a target="_blank" title="<?php echo esc_attr('Email', 'postify') ?>" href="mailto:?Subject=<?php echo esc_attr(get_the_title($event)); ?>&amp;Body=<?php echo esc_attr(get_the_permalink($event)); ?>" class="postify-social-icon postify-envelope <?php echo esc_attr($social_icon_shape); ?>"> <i class="icofont-envelope"></i></a>
			<?php
				break;
			case 'instagram':
			?>
				<a target="_blank" title="<?php echo esc_attr('Instagram', 'postify') ?>" onClick="window.open('https://instagram.com/?url=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;text=<?php echo esc_attr(get_the_title($event)); ?>','Twitter share','width=450,height=300,left='+(screen.availWidth/2-300)+',top='+(screen.availHeight/2-150)+''); return false;" href="https://instagram.com/?url=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;text=<?php echo esc_attr(get_the_title($event)); ?>" class="postify-social-icon postify-instagram <?php echo esc_attr($social_icon_shape); ?>"> <i class="icofont-instagram" aria-hidden="true"></i></a>
			<?php
				break;
			case 'whatsapp':
			?>
				<a target="_blank" title="<?php echo esc_attr('WhatsApp', 'postify') ?>" href="https://api.whatsapp.com/send?text=<?php echo esc_attr(get_the_title($event)); ?>%20<?php echo esc_attr(get_the_permalink($event)); ?>" onClick="window.open('https://api.whatsapp.com/send?text=<?php echo esc_attr(get_the_title($event)); ?>%20<?php echo esc_attr(get_the_permalink($event)); ?>','whatsapp','width=450,height=300,left='+(screen.availWidth/2-431)+',top='+(screen.availHeight/2-250)+''); return false;" class="postify-social-icon postify-whatsapp <?php echo esc_attr($social_icon_shape); ?>"> <i class="icofont-brand-whatsapp"></i></a>
			<?php
				break;
			case 'reddit':
			?>
				<a target="_blank" title="<?php echo esc_attr('Reddit', 'postify') ?>" href="https://reddit.com/submit?url=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;title=<?php echo esc_attr(get_the_title($event)); ?>" onClick="window.open('https://reddit.com/submit?url=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;title=<?php echo esc_attr(get_the_title($event)); ?>','reddit','width=450,height=300,left='+(screen.availWidth/2-431)+',top='+(screen.availHeight/2-250)+''); return false;" class="postify-social-icon postify-reddit <?php echo esc_attr($social_icon_shape); ?>"> <i class="icofont-reddit"></i></a>
			<?php
				break;
			case 'tumblr':
			?>
				<a target="_blank" title="<?php echo esc_attr('tumblr', 'postify') ?>" href="https://www.tumblr.com/widgets/share/tool?canonicalUrl=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;title=<?php echo esc_attr(get_the_title($event)); ?>" onClick="window.open('https://www.tumblr.com/widgets/share/tool?canonicalUrl=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;title=<?php echo esc_attr(get_the_title($event)); ?>','tumblr','width=450,height=300,left='+(screen.availWidth/2-431)+',top='+(screen.availHeight/2-250)+''); return false;" class="postify-social-icon postify-tumblr <?php echo esc_attr($social_icon_shape); ?>"><i class="icofont-tumblr"></i></a>
			<?php
				break;
			case 'digg':
			?>
				<a target="_blank" title="<?php echo esc_html('digg', 'postify') ?>" href="https://digg.com/submit?url=<?php echo esc_attr(get_the_permalink($event)); ?>%&amp;title=<?php echo esc_attr(get_the_title($event)); ?>" onClick="window.open('https://digg.com/submit?url=<?php echo esc_attr(get_the_permalink($event)); ?>%&amp;title=<?php echo esc_attr(get_the_title($event)); ?>','Digg','width=450,height=300,left='+(screen.availWidth/2-431)+',top='+(screen.availHeight/2-250)+''); return false;" class="postify-social-icon postify-digg <?php echo esc_attr($social_icon_shape); ?>"><i class="icofont-digg"></i></a>
			<?php
				break;
			case 'vk':
			?>
				<a target="_blank" title="<?php echo esc_attr('VK', 'postify') ?>" href="https://vk.com/share.php?url=<?php echo esc_attr(get_the_permalink($event)); ?>&amp;title=<?php echo esc_attr(get_the_title($event)); ?>&amp;comment=" onClick="window.open('https://vk.com/share.php','VK','width=450,height=300,left='+(screen.availWidth/2-431)+',top='+(screen.availHeight/2-250)+''); return false;" class="postify-social-icon postify-vk <?php echo esc_attr($social_icon_shape); ?>"> <i class="icofont-vk"></i></a>
			<?php
				break;
			case 'xing':
			?>
				<a target="_blank" title="<?php echo esc_attr('Xing', 'postify') ?>" href="https://www.xing.com/spi/shares/new?url=<?php echo esc_attr(get_the_permalink($event)); ?>" onClick="window.open('https://www.xing.com/spi/shares/new?url=<?php echo esc_attr(get_the_permalink($event)); ?>','xing','width=450,height=300,left='+(screen.availWidth/2-431)+',top='+(screen.availHeight/2-250)+''); return false;" class="postify-social-icon postify-xing <?php echo esc_attr($social_icon_shape); ?>"><i class="icofont-xing"></i></a>
			<?php
				break;
			case 'pocket':
			?>
				<a target="_blank" title="<?php echo esc_attr('Pocket', 'postify') ?>" href="https://getpocket.com/edit?url=<?php echo esc_attr(get_the_permalink($event)); ?>" onClick="window.open('https://getpocket.com/edit?url=<?php echo esc_attr(get_the_permalink($event)); ?>','ocket','width=450,height=300,left='+(screen.availWidth/2-431)+',top='+(screen.availHeight/2-250)+''); return false;" class="postify-social-icon postify-pocket <?php echo esc_attr($social_icon_shape); ?>"> <i class="icofont-brand-target"></i></a>
	<?php
				break;
		}
	}
	do_action('postify_add_last_socials');
	?>
	</div>

<?php }
