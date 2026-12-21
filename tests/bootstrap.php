<?php
/**
 * PHPUnit bootstrap file.
 *
 * @package Resource_Hints
 */

$resource_hints_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $resource_hints_tests_dir ) {
	$resource_hints_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( "{$resource_hints_tests_dir}/includes/functions.php" ) ) {
	echo "Could not find {$resource_hints_tests_dir}/includes/functions.php. Set WP_TESTS_DIR, or run the tests with wp-env." . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once "{$resource_hints_tests_dir}/includes/functions.php";

tests_add_filter(
	'muplugins_loaded',
	function () {
		// Load the plugin as in an admin request, so it also loads its admin code and hooks.
		// is_admin() asks the current screen when one is set.
		$GLOBALS['current_screen'] = new class() { // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Removed again below.
			/**
			 * Reports an admin screen.
			 *
			 * @return bool Always true.
			 */
			public function in_admin() {
				return true;
			}
		};

		require dirname( __DIR__ ) . '/resource-hints.php';

		unset( $GLOBALS['current_screen'] );
	}
);

require "{$resource_hints_tests_dir}/includes/bootstrap.php";
