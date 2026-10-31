<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Nothing is removed unless "Delete All Data On Uninstall" is ticked under
 * Settings → Advanced. Deleting a plugin to reinstall it is common, and losing
 * every view along the way is not what anyone expects from that.
 *
 * @package Postify
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete every option, view and view meta Postify owns.
 *
 * Includes the keys earlier development builds wrote (`ta_postify_settings`,
 * `ta_postify_version`, `ta_postify_upgraded_from_legacy` and the
 * `postify_view_options` meta), since a site owner asking for all of Postify's
 * data to go means all of it.
 *
 * @return void
 */
function postify_delete_plugin_data() {
	$options = array(
		'ta_postify_options',
		'ta_postify_installed_version',
		'ta_postify_db_version',
		'ta_postify_first_version',
		'ta_postify_activated_at',
		'ta_postify_settings',
		'ta_postify_version',
		'ta_postify_upgraded_from_legacy',
	);

	foreach ( $options as $option_name ) {
		delete_option( $option_name );
		delete_site_option( $option_name );
	}

	delete_transient( 'ta_postify_activation_redirect' );

	$view_ids = get_posts(
		array(
			'post_type'        => 'postify_view',
			'numberposts'      => -1,
			'post_status'      => 'any,trash,auto-draft',
			'fields'           => 'ids',
			'suppress_filters' => false,
		)
	);

	foreach ( $view_ids as $view_id ) {
		// wp_delete_post() removes the view's meta along with it.
		wp_delete_post( $view_id, true );
	}
}

$postify_plugin_settings = get_option( 'ta_postify_options' );
$postify_data_delete     = is_array( $postify_plugin_settings ) && ! empty( $postify_plugin_settings['clean_up_data'] );

if ( $postify_data_delete ) {
	postify_delete_plugin_data();
}
