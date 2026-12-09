<?php
/**
 * Archive pages in the Site Editor (block themes).
 *
 * - The "Postify Archive Layout" block prints the archive's title and
 *   description and the layout chosen for it in Settings › Archive Pages. It
 *   can go in any template: a theme's own Category template, say.
 * - The "Postify Archive" template (header, the block, footer) is what block
 *   themes show an archive with when a layout is chosen for it. It is listed
 *   under Appearance › Editor › Templates, where it can be edited like any
 *   other template.
 *
 * @package Postify
 */

namespace ThemeAtelier\Postify\Frontend\Helpers;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Block and template registration.
 */
class PostifyArchiveBlock
{
	const BLOCK    = 'postify/archive-layout';
	const TEMPLATE = 'postify-archive';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init()
	{
		add_action('init', array(__CLASS__, 'register'));
	}

	/**
	 * Register the block and the template.
	 *
	 * @return void
	 */
	public static function register()
	{
		wp_register_script(
			'postify-archive-layout-editor',
			POSTIFY_DIR_URL . 'src/Frontend/assets/js/archive-layout-block.js',
			array('wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor'),
			POSTIFY_VERSION,
			true
		);
		wp_set_script_translations('postify-archive-layout-editor', 'postify');

		register_block_type(
			self::BLOCK,
			array(
				'api_version'     => 3,
				'title'           => __('Postify Archive Layout', 'postify'),
				'description'     => __('The archive being viewed, shown with the layout chosen for it in Postify › Settings › Archive Pages.', 'postify'),
				'category'        => 'postify',
				'icon'            => 'grid-view',
				'keywords'        => array('archive', 'category', 'blog', 'postify'),
				'supports'        => array(
					'align'    => array('wide', 'full'),
					'html'     => false,
					'multiple' => false,
				),
				'editor_script'   => 'postify-archive-layout-editor',
				'render_callback' => array(__CLASS__, 'render'),
			)
		);

		if (function_exists('register_block_template')) {
			register_block_template(
				'postify//' . self::TEMPLATE,
				array(
					'title'       => __('Postify Archive', 'postify'),
					'description' => __('Shows blog, category, tag, author, date, search and post type archives with the layouts chosen in Postify › Settings › Archive Pages.', 'postify'),
					'content'     => self::template_content(),
				)
			);
		}
	}

	/**
	 * The template's default content.
	 *
	 * @return string
	 */
	public static function template_content()
	{
		return '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->'
			. "\n" . '<!-- wp:group {"tagName":"main","align":"full","layout":{"type":"constrained"}} -->'
			. "\n" . '<main class="wp-block-group alignfull"><!-- wp:' . self::BLOCK . ' {"align":"wide"} /--></main>'
			. "\n" . '<!-- /wp:group -->'
			. "\n" . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
	}

	/**
	 * The block on the front end.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render($attributes = array())
	{
		$html = PostifyArchives::render_content();
		if ('' === $html) {
			// Placed on a page that has no layout chosen: say so to those who can fix it.
			if (current_user_can('manage_options')) {
				return '<p class="postify-archive-layout-empty">' . esc_html__('Postify Archive Layout: choose a layout for this kind of page in Postify › Settings › Archive Pages.', 'postify') . '</p>';
			}
			return '';
		}
		$align = isset($attributes['align']) && in_array($attributes['align'], array('wide', 'full'), true) ? ' align' . $attributes['align'] : '';
		return '<div class="wp-block-postify-archive-layout' . esc_attr($align) . '">' . $html . '</div>';
	}

	/**
	 * The block template to show an archive with, in a block theme.
	 *
	 * The site's edited copy when there is one, else the default.
	 *
	 * @return \WP_Block_Template|null
	 */
	public static function template()
	{
		if (!function_exists('get_block_templates')) {
			return null;
		}
		$templates = get_block_templates(array('slug__in' => array(self::TEMPLATE)), 'wp_template');
		return $templates ? reset($templates) : null;
	}
}
