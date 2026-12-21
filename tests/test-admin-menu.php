<?php
/**
 * Tests for the admin menu entry and the Plugins screen link.
 *
 * @package Resource_Hints
 */

/**
 * Tests where the plugin screen appears in the admin.
 */
class Test_Resource_Hints_Admin_Menu extends WP_UnitTestCase {

	/**
	 * The admin class under test.
	 *
	 * @var Resource_Hints_Admin
	 */
	private $admin;

	/**
	 * Creates the admin class for each test.
	 */
	public function set_up() {
		parent::set_up();
		$this->admin = new Resource_Hints_Admin( 'resource-hints', '1.0.0' );
	}

	/**
	 * Removes the menu entries that a test added.
	 */
	public function tear_down() {
		global $menu, $submenu;
		$menu    = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resets the admin menu between tests.
		$submenu = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Resets the admin menu between tests.
		parent::tear_down();
	}

	/**
	 * The plugin screen is a submenu of Settings, not a top-level menu.
	 */
	public function test_screen_is_under_the_settings_menu() {
		global $menu, $submenu;
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->admin->add_settings_page();

		$this->assertContains( Resource_Hints_Admin::PAGE_SLUG, wp_list_pluck( $submenu['options-general.php'], 2 ) );
		$this->assertNotContains( Resource_Hints_Admin::PAGE_SLUG, wp_list_pluck( (array) $menu, 2 ) );
	}

	/**
	 * The screen URL points to the Settings submenu.
	 */
	public function test_page_url_uses_options_general() {
		$this->assertSame( admin_url( 'options-general.php?page=resource_hints' ), Resource_Hints_Admin::get_page_url() );
	}

	/**
	 * Administrators get a Settings link before the other plugin action links.
	 */
	public function test_action_links_start_with_settings() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$links = $this->admin->add_action_links( array( 'deactivate' => '<a href="#">Deactivate</a>' ) );

		$this->assertSame( array( 'settings', 'deactivate' ), array_keys( $links ) );
		$this->assertStringContainsString( 'href="' . esc_url( Resource_Hints_Admin::get_page_url() ) . '"', $links['settings'] );
		$this->assertStringContainsString( '>Settings</a>', $links['settings'] );
	}

	/**
	 * Users who cannot open the screen get no Settings link.
	 */
	public function test_action_links_skip_users_without_manage_options() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$links = array( 'deactivate' => '<a href="#">Deactivate</a>' );

		$this->assertSame( $links, $this->admin->add_action_links( $links ) );
	}

	/**
	 * The plugin hooks the link into the filter for its own row.
	 */
	public function test_action_links_filter_is_registered() {
		$this->assertTrue( has_filter( 'plugin_action_links_resource-hints/resource-hints.php' ) );
	}
}
