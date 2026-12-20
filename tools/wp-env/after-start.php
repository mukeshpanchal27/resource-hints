<?php
/**
 * Runs after `wp-env start`, through the afterStart lifecycle script in .wp-env.json.
 *
 * A fresh wp-env site can have no working theme and no permalink structure, which leaves the
 * front page empty and turns Speculative Loading off. This script fixes both, and only when
 * they are missing, so it never overrides a theme or permalinks that a developer chose.
 *
 * Run it with: wp eval-file wp-content/plugins/resource-hints/tools/wp-env/after-start.php
 *
 * @package Resource_Hints
 */

if ( ! wp_get_theme()->exists() ) {
	switch_theme( 'twentytwentyfive' );
	WP_CLI::log( 'Activated the Twenty Twenty-Five theme.' );
}

if ( ! get_option( 'permalink_structure' ) ) {
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	flush_rewrite_rules();
	WP_CLI::log( 'Set the permalink structure to /%postname%/.' );
}
