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
		'postify_cache_version',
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

	// Each term's own Archive Pages layout.
	delete_metadata( 'term', 0, 'postify_archive_layout', '', true );

	// Cached post counts and ID lists (see PostifyCache). With a persistent
	// object cache they live there and expire on their own.
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_postify_' ) . '%', $wpdb->esc_like( '_transient_timeout_postify_' ) . '%' ) );
}

/**
 * Delete one site's data if its settings ask for it.
 *
 * @return void
 */
function postify_maybe_delete_site_data() {
	$settings = get_option( 'ta_postify_options' );
	if ( is_array( $settings ) && ! empty( $settings['clean_up_data'] ) ) {
		postify_delete_plugin_data();
	}
}

// On a network, each site keeps its own layouts and settings, and decides
// for itself whether they go with the plugin.
if ( is_multisite() ) {
	$postify_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $postify_site_ids as $postify_site_id ) {
		switch_to_blog( $postify_site_id );
		postify_maybe_delete_site_data();
		restore_current_blog();
	}
} else {
	postify_maybe_delete_site_data();
}
