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
	 * Other admin screens get neither the script nor the stylesheet.
	 */
	public function test_other_screens_get_no_assets() {
		$this->admin->enqueue_scripts( 'index.php' );
		$this->admin->enqueue_styles( 'index.php' );

		$this->assertFalse( wp_script_is( 'resource-hints', 'enqueued' ) );
		$this->assertFalse( wp_style_is( 'resource-hints', 'enqueued' ) );
	}
}
