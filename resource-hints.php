<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://mukeshpanchal.com
 * @since             1.0.0
 * @package           Resource_Hints
 *
 * @wordpress-plugin
 * Plugin Name:       Resource Hints
 * Plugin URI:        https://mukeshpanchal.com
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

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'RESOURCE_HINTS_VERSION', '1.0.0' );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-resource-hints-activator.php
 */
function resource_hints_activate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-resource-hints-activator.php';
	Resource_Hints_Activator::activate();
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-resource-hints-repository.php';
	Resource_Hints_Activator::maybe_upgrade();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-resource-hints-deactivator.php
 */
function resource_hints_deactivate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-resource-hints-deactivator.php';
	Resource_Hints_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'resource_hints_activate' );
register_deactivation_hook( __FILE__, 'resource_hints_deactivate' );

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
