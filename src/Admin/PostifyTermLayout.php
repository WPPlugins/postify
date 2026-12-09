<?php
/**
 * A "Postify Layout" choice on category, tag and custom taxonomy terms.
 *
 * Settings › Archive Pages picks a layout per taxonomy; this lets one term
 * use a different layout, or keep the theme's template, without changing
 * the others.
 *
 * @package Postify
 */

namespace ThemeAtelier\Postify\Admin;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyArchives;

if (!defined('ABSPATH')) {
	die;
}

/**
 * Term screen field.
 */
class PostifyTermLayout
{
	const NONCE = 'postify_term_layout_nonce';

	/**
	 * Hook the field into every taxonomy whose archive Postify can show.
	 *
	 * @return void
	 */
	public static function init()
	{
		foreach (self::taxonomies() as $taxonomy) {
			add_action("{$taxonomy}_add_form_fields", array(__CLASS__, 'add_field'));
			add_action("{$taxonomy}_edit_form_fields", array(__CLASS__, 'edit_field'));
			add_action("created_{$taxonomy}", array(__CLASS__, 'save'));
			add_action("edited_{$taxonomy}", array(__CLASS__, 'save'));
		}
	}

	/**
	 * Taxonomies with the field.
	 *
	 * @return string[]
	 */
	public static function taxonomies()
	{
		return array_merge(array('category', 'post_tag'), array_keys(PostifyArchives::archive_taxonomies()));
	}

	/**
	 * The choices: follow the setting, keep the theme's template, or a layout.
	 *
	 * @return array<string,string>
	 */
	private static function choices()
	{
		$out = array(
			''     => __('Same as Archive Pages setting', 'postify'),
			'none' => __('Theme default', 'postify'),
		);
		$views = get_posts(array(
			'post_type'      => 'postify_view',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		));
		foreach ($views as $view) {
			/* translators: %d: layout ID. */
			$out[(string) $view->ID] = '' !== $view->post_title ? $view->post_title : sprintf(__('(no title) #%d', 'postify'), $view->ID);
		}
		return $out;
	}

	/**
	 * The select.
	 *
	 * @param string $value Current value.
	 * @return void
	 */
	private static function select($value)
	{
		wp_nonce_field('postify_term_layout', self::NONCE);
		echo '<select name="postify_archive_layout" id="postify_archive_layout">';
		foreach (self::choices() as $key => $label) {
			echo '<option value="' . esc_attr($key) . '"' . selected((string) $value, (string) $key, false) . '>' . esc_html($label) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * The field on the "Add New" form.
	 *
	 * @return void
	 */
	public static function add_field()
	{
		echo '<div class="form-field term-postify-layout-wrap"><label for="postify_archive_layout">' . esc_html__('Postify Layout', 'postify') . '</label>';
		self::select('');
		echo '<p>' . esc_html__('The layout this term\'s archive page is shown with.', 'postify') . '</p></div>';
	}

	/**
	 * The field on the edit screen.
	 *
	 * @param \WP_Term $term The term.
	 * @return void
	 */
	public static function edit_field($term)
	{
		echo '<tr class="form-field term-postify-layout-wrap"><th scope="row"><label for="postify_archive_layout">' . esc_html__('Postify Layout', 'postify') . '</label></th><td>';
		self::select((string) get_term_meta($term->term_id, PostifyArchives::TERM_META, true));
		echo '<p class="description">' . esc_html__('The layout this term\'s archive page is shown with. "Same as Archive Pages setting" uses the layout chosen for the whole taxonomy in Postify › Settings › Archive Pages.', 'postify') . '</p></td></tr>';
	}

	/**
	 * Save the choice.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public static function save($term_id)
	{
		if (!isset($_POST[self::NONCE], $_POST['postify_archive_layout']) || !wp_verify_nonce(sanitize_key(wp_unslash($_POST[self::NONCE])), 'postify_term_layout') || !current_user_can('edit_term', $term_id)) {
			return;
		}
		$value = sanitize_key(wp_unslash($_POST['postify_archive_layout']));
		if ('' === $value) {
			delete_term_meta($term_id, PostifyArchives::TERM_META);
			return;
		}
		if ('none' !== $value && 'postify_view' !== get_post_type(absint($value))) {
			return;
		}
		update_term_meta($term_id, PostifyArchives::TERM_META, 'none' === $value ? 'none' : (string) absint($value));
	}
}
