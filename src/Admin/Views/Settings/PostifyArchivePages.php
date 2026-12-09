<?php

namespace ThemeAtelier\Postify\Admin\Views\Settings;

use ThemeAtelier\Postify\Admin\Schema\SchemaRegistry;
use ThemeAtelier\Postify\Frontend\Helpers\PostifyArchives;

if (!defined('ABSPATH')) {
	die;
} // Cannot access directly.

/**
 * The "Archive Pages" settings tab: which layout replaces the theme's blog
 * page, category, tag, author and date archives, each post type's archive and
 * each custom taxonomy's archive.
 */
class PostifyArchivePages
{
	/**
	 * Register the section.
	 *
	 * The fields list every post type and taxonomy, which plugins register on
	 * `init`; the settings are built on `after_setup_theme`, before that. So
	 * the section is added once `init` has run.
	 *
	 * @param string $prefix The settings key.
	 * @return void
	 */
	public static function section($prefix)
	{
		if (did_action('init')) {
			self::add($prefix);
			return;
		}
		add_action(
			'init',
			static function () use ($prefix) {
				self::add($prefix);
			},
			PHP_INT_MAX
		);
	}

	/**
	 * Add the section before the Advanced tab.
	 *
	 * @param string $prefix The settings key.
	 * @return void
	 */
	private static function add($prefix)
	{
		$section = array(
			'id'     => 'archive_pages',
			'title'  => esc_html__('Archive Pages', 'postify'),
			'icon'   => 'icofont-folder-open',
			'fields' => self::fields(),
		);

		$sections = isset(SchemaRegistry::$sections[$prefix]) ? SchemaRegistry::$sections[$prefix] : array();
		foreach ($sections as $existing) {
			if (isset($existing['id']) && 'archive_pages' === $existing['id']) {
				return;
			}
		}
		$at = count($sections);
		foreach ($sections as $index => $existing) {
			if (isset($existing['id']) && 'advanced' === $existing['id']) {
				$at = $index;
				break;
			}
		}
		array_splice($sections, $at, 0, array($section));
		SchemaRegistry::$sections[$prefix] = $sections;
	}

	/**
	 * A layout select for one archive.
	 *
	 * @param string $id    Setting key.
	 * @param string $title Field title.
	 * @param string $help  What the archive is.
	 * @return array
	 */
	private static function layout_field($id, $title, $help)
	{
		return array(
			'id'          => $id,
			'type'        => 'select',
			'title'       => $title,
			'options'     => 'postify_views',
			'default'     => '0',
			'chosen'      => true,
			'attributes'  => array(
				'style' => 'width: 280px;',
			),
			'title_help'  => '<div class="postify-info-desc">' . esc_html($help) . '</div>',
		);
	}

	/**
	 * The section's fields.
	 *
	 * @return array
	 */
	private static function fields()
	{
		$fields = array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => esc_html__('Pick a layout to show an archive with it instead of the theme\'s template. The layout lists the archive\'s posts: a category page shows that category\'s posts, an author page that author\'s, and so on, with the layout\'s own filters, sorting and pagination. Leave an archive on "Theme default" to keep the theme\'s template.', 'postify'),
			),
			array(
				'id'         => 'archive_show_header',
				'type'       => 'switcher',
				'title'      => esc_html__('Archive Title and Description', 'postify'),
				'text_on'    => esc_html__('Show', 'postify'),
				'text_off'   => esc_html__('Hide', 'postify'),
				'text_width' => 80,
				'default'    => true,
				'title_help' => '<div class="postify-info-desc">' . esc_html__('Show the archive\'s title (such as "Category: News") and description above the layout.', 'postify') . '</div>',
			),
			array(
				'id'         => 'archive_page_links',
				'type'       => 'switcher',
				'title'      => esc_html__('Crawlable Page Links', 'postify'),
				'text_on'    => esc_html__('Enabled', 'postify'),
				'text_off'   => esc_html__('Disabled', 'postify'),
				'text_width' => 100,
				'default'    => true,
				'title_help' => '<div class="postify-info-desc">' . esc_html__('Recommended for SEO. The layout\'s page numbers and Load More link to the archive\'s real pages (/page/2/ and so on), so search engines can reach every post, while visitors still page through without a reload. Each page also opens on its own, with the matching posts.', 'postify') . '</div>',
			),
			array(
				'type'    => 'submessage',
				'style'   => 'normal',
				'content' => esc_html__('A single category, tag or term can use a different layout, or keep the theme\'s template: edit the term and pick one under "Postify Layout".', 'postify'),
			),
			array(
				'type'    => 'subheading',
				'content' => esc_html__('Posts', 'postify'),
			),
			self::layout_field('archive_layout_home', esc_html__('Posts Page', 'postify'), __('The blog page: the page set as "Posts page" in Settings › Reading, or the front page when it shows your latest posts.', 'postify')),
			self::layout_field('archive_layout_category', esc_html__('Category Archive', 'postify'), __('The page listing the posts of one category.', 'postify')),
			self::layout_field('archive_layout_post_tag', esc_html__('Tag Archive', 'postify'), __('The page listing the posts of one tag.', 'postify')),
			self::layout_field('archive_layout_author', esc_html__('Author Archive', 'postify'), __('The page listing one author\'s posts.', 'postify')),
			self::layout_field('archive_layout_date', esc_html__('Date Archive', 'postify'), __('The pages listing the posts of one year, month or day.', 'postify')),
			self::layout_field('archive_layout_search', esc_html__('Search Results', 'postify'), __('The page listing what a visitor searched for, across every post type that appears in search.', 'postify')),
		);

		$post_types = PostifyArchives::archive_post_types();
		if ($post_types) {
			$fields[] = array(
				'type'    => 'subheading',
				'content' => esc_html__('Post Type Archives', 'postify'),
			);
			foreach ($post_types as $slug => $label) {
				$fields[] = self::layout_field(
					'archive_layout_type_' . $slug,
					$label,
					/* translators: %s: post type name, such as "Products". */
					sprintf(__('The page listing every item of the "%s" post type.', 'postify'), $label)
				);
			}
		}

		$taxonomies = PostifyArchives::archive_taxonomies();
		if ($taxonomies) {
			$fields[] = array(
				'type'    => 'subheading',
				'content' => esc_html__('Taxonomy Archives', 'postify'),
			);
			foreach ($taxonomies as $slug => $label) {
				$object   = get_taxonomy($slug);
				$name     = $object ? $object->labels->name : $label;
				$fields[] = self::layout_field(
					'archive_layout_tax_' . $slug,
					$label,
					/* translators: %s: taxonomy name, such as "Product categories". */
					sprintf(__('The page listing the items of one term of "%s".', 'postify'), $name)
				);
			}
		}

		return $fields;
	}
}
