<?php
/**
 * Tests for the admin CSS and JavaScript.
 *
 * @package Resource_Hints
 */

/**
 * Tests how the plugin screen loads its assets.
 */
class Test_Resource_Hints_Admin_Assets extends WP_UnitTestCase {

	/**
	 * The admin class under test.
	 *
	 * @var Resource_Hints_Admin
	 */
	private $admin;

	/**
	 * Registers the plugin screen as an administrator.
	 */
	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->admin = new Resource_Hints_Admin( 'resource-hints', '1.0.0' );
		$this->admin->add_settings_page();
	}

	/**
	 * Removes the assets and menu entries that a test added.
	 */
	public function tear_down() {
		global $menu, $submenu;
		wp_dequeue_script( 'resource-hints' );
		wp_deregister_script( 'resource-hints' );
		wp_dequeue_style( 'resource-hints' );
		wp_deregister_style( 'resource-hints' );
		$menu    = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resets the admin menu between tests.
		$submenu = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resets the admin menu between tests.
		parent::tear_down();
	}

	/**
	 * The script loads in the footer with the defer strategy.
	 */
	public function test_script_is_deferred_in_the_footer() {
		$this->admin->enqueue_scripts( get_plugin_page_hookname( Resource_Hints_Admin::PAGE_SLUG, 'options-general.php' ) );

		$this->assertTrue( wp_script_is( 'resource-hints', 'enqueued' ) );
		$this->assertSame( 1, wp_scripts()->get_data( 'resource-hints', 'group' ) );
		$this->assertSame( 'defer', wp_scripts()->get_data( 'resource-hints', 'strategy' ) );
	}

	/**
	 * The script uses wp-a11y for announcements, and gets the button names.
	 */
	public function test_script_depends_on_wp_a11y_and_gets_labels() {
		$this->admin->enqueue_scripts( get_plugin_page_hookname( Resource_Hints_Admin::PAGE_SLUG, 'options-general.php' ) );

		$this->assertContains( 'wp-a11y', wp_scripts()->registered['resource-hints']->deps );

		$data = (string) wp_scripts()->get_data( 'resource-hints', 'data' );

		$this->assertStringContainsString( '"delete":"Delete %s"', $data );
		$this->assertStringContainsString( '"deleted":"Resource hint deleted."', $data );
	}

	/**
	 * The screen loads the minified files, or the source files when SCRIPT_DEBUG is on.
	 */
	public function test_assets_use_the_suffix_for_script_debug() {
		$hook = get_plugin_page_hookname( Resource_Hints_Admin::PAGE_SLUG, 'options-general.php' );
		$this->admin->enqueue_scripts( $hook );
		$this->admin->enqueue_styles( $hook );

		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		$this->assertSame( $suffix, Resource_Hints_Admin::get_asset_suffix() );
		$this->assertStringEndsWith( '/admin/js/resource-hints-admin' . $suffix . '.js', wp_scripts()->registered['resource-hints']->src );
		$this->assertStringEndsWith( '/admin/css/resource-hints-admin' . $suffix . '.css', wp_styles()->registered['resource-hints']->src );
	}

	/**
	 * Each source file has a minified copy, and the readable source ships next to it.
	 */
	public function test_minified_and_source_files_exist() {
		$admin = dirname( __DIR__ ) . '/admin/';

		foreach ( array( 'js/resource-hints-admin.js', 'js/resource-hints-admin.min.js', 'css/resource-hints-admin.css', 'css/resource-hints-admin.min.css' ) as $file ) {
			$this->assertFileExists( $admin . $file );
		}
	}

	/**
	 * Other admin screens get neither the script nor the stylesheet.
	 */
	public function test_other_screens_get_no_assets() {
		$this->admin->enqueue_scripts( 'index.php' );
		$this->admin->enqueue_styles( 'index.php' );

		$this->assertFalse( wp_script_is( 'resource-hints', 'enqueued' ) );
		$this->assertFalse( wp_style_is( 'resource-hints', 'enqueued' ) );
	}
}
