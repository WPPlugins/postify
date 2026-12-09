<?php

/**
 * Export Import class.
 *
 * @link       https://themeatelier.net/
 * @since      2.1.5
 *
 * @package    Postify
 * @subpackage Postify/includes
 */

namespace ThemeAtelier\Postify\Includes;

use ThemeAtelier\Postify\Frontend\Helpers\PostifyFunctions;

// don't call the file directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Import Export
 */
class Import_Export
{
	/**
	 * Export
	 *
	 * @param  mixed $shortcode_ids Export Shortcode ids.
	 * @return object
	 */
	public function export($shortcode_ids)
	{
		$export = array();
		if (! empty($shortcode_ids)) {

			$post_in    = 'all_shortcodes' === $shortcode_ids ? '' : $shortcode_ids;
			$args       = array(
				'post_type'        => 'postify_view',
				'post_status'      => array('inherit', 'publish'),
				'orderby'          => 'modified',
				'suppress_filters' => 1, // wpml, ignore language filter.
				'posts_per_page'   => 600,
				'post__in'         => $post_in,
			);
			$shortcodes = get_posts($args);
			if (! empty($shortcodes)) {
				foreach ($shortcodes as $shortcode) {
					$shortcode_export = array(
						'title'       => $shortcode->post_title,
						'original_id' => $shortcode->ID,
						'meta'        => array(),
					);
					foreach (get_post_meta($shortcode->ID) as $metakey => $value) {
						$shortcode_export['meta'][$metakey] = $value[0];
					}
					$export['shortcode'][] = $shortcode_export;
					unset($shortcode_export);
				}
				$export['metadata'] = array(
					'version' => POSTIFY_VERSION,
					'date'    => gmdate('Y/m/d'),
				);
			}
			return $export;
		}
	}

	/**
	 * Export postify by ajax.
	 *
	 * @return void
	 */
	public function export_shortcodes()
	{
		// The nonce alone let any logged-in user who held one export every layout.
		$this->verify_settings_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce is checked on the line above.
		$shortcode_ids = '';
		if (isset($_POST['postify_ids'])) {
			$shortcode_ids = is_array($_POST['postify_ids']) ? wp_unslash(array_map('absint', $_POST['postify_ids'])) : sanitize_text_field(wp_unslash($_POST['postify_ids']));
		}
		
		$export = $this->export($shortcode_ids);

		if (is_wp_error($export)) {
			wp_send_json_error(
				array(
					'message' => $export->get_error_message(),
				),
				400
			);
		}

		if (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) {
			// @codingStandardsIgnoreLine
			echo wp_json_encode($export, JSON_PRETTY_PRINT);
			die;
		}

		wp_send_json($export, 200);
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Import shortcode.
	 *
	 * @param  mixed $shortcodes Import sliders shortcode array.
	 *
	 * @throws \Exception If the import fails.
	 * @return object
	 */
	public function import($shortcodes)
	{
		$errors = array();
		foreach ($shortcodes as $index => $shortcode) {
			$errors[$index] = array();
			$new_shortcode_id = 0;
			try {
				$new_shortcode_id = wp_insert_post(
					array(
						'post_title'  => isset($shortcode['title']) ? $shortcode['title'] : '',
						'post_status' => 'publish',
						'post_type'   => 'postify_view',
					),
					true
				);
				if (is_wp_error($new_shortcode_id)) {
					throw new \Exception($new_shortcode_id->get_error_message());
				}

				if (isset($shortcode['meta']) && is_array($shortcode['meta'])) {
					foreach ($shortcode['meta'] as $key => $value) {
						$key = self::import_meta_key($key);
						if (! $key) {
							continue;
						}
						update_post_meta(
							$new_shortcode_id,
							$key,
							self::import_meta_value($value, $new_shortcode_id)
						);
					}
				}
			} catch (\Exception $e) {
				array_push($errors[$index], $e->getMessage());

				// If there was a failure somewhere, clean up.
				wp_trash_post($new_shortcode_id);
			}

			// If no errors, remove the index.
			if (! count($errors[$index])) {
				unset($errors[$index]);
			}

			// External modules manipulate data here.
			do_action('postify_imported', $new_shortcode_id);
		}

		$errors = reset($errors);
		return isset($errors[0]) ? new \WP_Error('import_postify_error', $errors[0]) : '';
	}

	/**
	 * The meta key an imported value is stored under, or '' to skip it.
	 *
	 * Only a view's own settings are imported — never arbitrary meta from the
	 * file. A layout exported from Eventful Pro carries the same settings
	 * under Eventful's keys, so those are read too; event-only layouts it may
	 * use render as Grid (see PostifyFunctions::postify_resolve_layout()).
	 *
	 * @param string $key The key in the file.
	 * @return string
	 */
	private static function import_meta_key($key)
	{
		$map = array(
			'ta_postify_layouts'           => 'ta_postify_layouts',
			'ta_postify_view_options'      => 'ta_postify_view_options',
			'ta_postify_display_shortcode' => 'ta_postify_display_shortcode',
			'eventful_layouts'             => 'ta_postify_layouts',
			'eventful_view_options'        => 'ta_postify_view_options',
			'eventful_display_shortcode'   => 'ta_postify_display_shortcode',
		);

		return isset($map[$key]) ? $map[$key] : '';
	}

	/**
	 * Decode one imported meta value.
	 *
	 * Exports store values serialized. They are decoded with objects refused
	 * outright, so a crafted file cannot instantiate a class on this site.
	 *
	 * @param mixed $value  The value in the file.
	 * @param int   $new_id The new view's ID, substituted for {#ID#}.
	 * @return mixed
	 */
	private static function import_meta_value($value, $new_id)
	{
		if (! is_string($value)) {
			return is_array($value) ? $value : '';
		}

		$value = str_replace('{#ID#}', (string) $new_id, $value);

		if (is_serialized($value)) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- objects are refused via allowed_classes.
			$decoded = @unserialize(trim($value), array('allowed_classes' => false));
			if (false === $decoded && 'b:0;' !== trim($value)) {
				return '';
			}
			// allowed_classes stops an object being built, but leaves a
			// __PHP_Incomplete_Class in its place — and settings never hold
			// objects — so a value carrying one is dropped whole.
			return self::contains_object($decoded) ? '' : $decoded;
		}

		return $value;
	}

	/**
	 * Whether a decoded value holds an object anywhere inside it.
	 *
	 * @param mixed $value Decoded value.
	 * @return bool
	 */
	private static function contains_object($value)
	{
		if (is_object($value)) {
			return true;
		}
		if (is_array($value)) {
			foreach ($value as $item) {
				if (self::contains_object($item)) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Import postify by ajax.
	 *
	 * @return void
	 */
	public function import_shortcodes()
	{
		// The nonce alone let any logged-in user who held one create layouts.
		$this->verify_settings_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce is checked on the line above.
		// Don't worry sanitize after JSON decode below.
		// phpcs:ignore
		$data         = isset($_POST['shortcode']) ? $_POST['shortcode'] : '';
		$data         = json_decode(wp_unslash($data), true);
		$import_value = apply_filters('postify_allow_import_tags', false);
		$shortcodes   = $import_value ? $data['shortcode'] : wp_kses_post_deep($data['shortcode']);
		if (! $data) {
			wp_send_json_error(
				array(
					'message' => __('Nothing to import.', 'postify'),
				),
				400
			);
		}

		$status = $this->import($shortcodes);

		if (is_wp_error($status)) {
			wp_send_json_error(
				array(
					'message' => $status->get_error_message(),
				),
				400
			);
		}

		wp_send_json_success($status, 200);
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * The option keys handled by the settings export/import.
	 *
	 * @return array
	 */
	public function settings_options()
	{
		return (array) apply_filters('postify_settings_backup_options', array('ta_postify_options'));
	}

	/**
	 * Verify a tools request (nonce + capability): layout and settings
	 * import/export alike.
	 *
	 * Sends a JSON error and dies when the request is not allowed.
	 *
	 * @return void
	 */
	private function verify_settings_request()
	{
		$nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';

		if (! wp_verify_nonce($nonce, 'postify_options_nonce')) {
			wp_send_json_error(array('message' => esc_html__('Error: Invalid nonce verification.', 'postify')), 401);
		}

		if (! current_user_can(PostifyFunctions::postify_dashboard_capability())) {
			wp_send_json_error(array('message' => esc_html__('Error: You are not allowed to do this.', 'postify')), 403);
		}
	}

	/**
	 * Recursively sanitize the imported settings without changing value types.
	 *
	 * @param mixed $value The value to sanitize.
	 * @return mixed
	 */
	private function sanitize_settings_deep($value)
	{
		if (is_array($value)) {
			return array_map(array($this, 'sanitize_settings_deep'), $value);
		}

		if (is_string($value)) {
			return wp_kses_post($value);
		}

		return $value;
	}

	/**
	 * Export the settings page options by ajax.
	 *
	 * @return void
	 */
	public function export_settings()
	{
		$this->verify_settings_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce is checked on the line above.

		$export = array(
			'options'  => array(),
			'metadata' => array(
				'type'    => 'ta_postify_options',
				'version' => POSTIFY_VERSION,
				'date'    => gmdate('Y/m/d'),
			),
		);

		foreach ($this->settings_options() as $option) {
			$value                      = get_option($option);
			$export['options'][$option] = is_array($value) ? $value : array();
		}

		wp_send_json($export, 200);
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Import the settings page options by ajax.
	 *
	 * @return void
	 */
	public function import_settings()
	{
		$this->verify_settings_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce is checked on the line above.

		// Sanitized after the JSON decode below; the nonce and capability are
		// checked by verify_settings_request() at the top of this method.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
		$raw  = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : '';
		$data = json_decode($raw, true);

		if (empty($data) || ! is_array($data)) {
			wp_send_json_error(
				array(
					'message' => esc_html__('Error: The file is not a valid Postify settings export.', 'postify'),
				),
				400
			);
		}

		$options = isset($data['options']) && is_array($data['options']) ? $data['options'] : array('ta_postify_options' => $data);
		$allowed = $this->settings_options();
		$updated = 0;

		foreach ($options as $option => $value) {
			if (! in_array($option, $allowed, true) || ! is_array($value)) {
				continue;
			}

			// Without unfiltered_html a settings file cannot change the script
			// every visitor runs; the stored value stays as it was.
			if ('ta_postify_options' === $option && ! current_user_can('unfiltered_html')) {
				$current = get_option('ta_postify_options', array());
				unset($value['postify_custom_js']);
				if (is_array($current) && isset($current['postify_custom_js'])) {
					$value['postify_custom_js'] = $current['postify_custom_js'];
				}
			}

			update_option($option, $this->sanitize_settings_deep($value));
			$updated++;
		}

		if (! $updated) {
			wp_send_json_error(
				array(
					'message' => esc_html__('Error: No Postify settings were found in the file.', 'postify'),
				),
				400
			);
		}

		// External modules manipulate data here.
		do_action('postify_settings_imported', $options);

		wp_send_json_success(
			array(
				'message' => esc_html__('Settings imported successfully!', 'postify'),
			),
			200
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}
}
