<?php
/**
 * Deletes the plugin data when an administrator deletes the plugin.
 *
 * WordPress runs this file itself, after it checks that the user may delete plugins. It removes
 * the hints, the Speculative Loading settings and the cached scan, on every site of a network.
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
	delete_option( 'resource_hints' );
	delete_option( 'resource_hints_speculative_loading' );
	delete_transient( 'resource_hints_scan' );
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
