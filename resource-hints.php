<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also loads the plugin and defines a function that starts it.
 *
 * @since             1.0.0
 * @package           Resource_Hints
 *
 * @wordpress-plugin
 * Plugin Name:       Resource Hints
 * Description:       Add dns-prefetch, preconnect, prefetch and preload hints to your site from an admin screen.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * Author:            Mukesh Panchal
 * Author URI:        https://mukeshpanchal.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       resource-hints
 * Domain Path:       /languages
 */

// Exit if this file is loaded directly, outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin version. It follows Semantic Versioning, https://semver.org.
 */
define( 'RESOURCE_HINTS_VERSION', '1.0.0' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-resource-hints.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function resource_hints_run() {

	$plugin = new Resource_Hints();
	$plugin->run();
}
resource_hints_run();
