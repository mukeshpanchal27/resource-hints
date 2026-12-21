<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * When populating this file, consider the following flow
 * of control:
 *
 * - This method should be static
 * - Check if the $_REQUEST content actually is the plugin name
 * - Run an admin referrer check to make sure it goes through authentication
 * - Verify the output of $_GET makes sense
 * - Repeat with other user roles. Best directly by using the links/query string parameters.
 * - Repeat things for multisite. Once for a single site in the network, once sitewide.
 *
 * This file may be updated more in future version of the Boilerplate; however, this is the
 * general skeleton and outline for how the file should work.
 *
 * For more information, see the following discussion:
 * https://github.com/tommcfarlin/WordPress-Plugin-Boilerplate/pull/123#issuecomment-28541913
 *
 * @link       https://mukeshpanchal.com
 * @since      1.0.0
 *
 * @package    Resource_Hints
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes the plugin data of the current site.
 *
 * @since 1.0.0
 */
function resource_hints_uninstall_site() {
	global $wpdb;

	delete_option( 'resource_hints' );
	delete_option( 'resource_hints_db_version' );
	delete_option( 'resource_hints_speculative_loading' );
	delete_transient( 'resource_hints_scan' );

	// The GitHub version of the plugin stored hints in a custom table.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'resource_hints_table' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removes the table that the GitHub version used.
}

if ( is_multisite() ) {
	$resource_hints_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $resource_hints_site_ids as $resource_hints_site_id ) {
		switch_to_blog( $resource_hints_site_id );
		resource_hints_uninstall_site();
		restore_current_blog();
	}
} else {
	resource_hints_uninstall_site();
}
