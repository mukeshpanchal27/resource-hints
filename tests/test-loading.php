<?php
/**
 * Tests for which code the plugin loads on each kind of request.
 *
 * @package Resource_Hints
 */

/**
 * Tests that the front end gets only the public hooks.
 */
class Test_Resource_Hints_Loading extends WP_UnitTestCase {

	/**
	 * Returns the hook names that a plugin instance registers.
	 *
	 * @param Resource_Hints $plugin The plugin instance.
	 * @return string[] The hook names.
	 */
	private function get_hook_names( Resource_Hints $plugin ) {
		$loader = $plugin->get_loader();
		$names  = array();

		foreach ( array( 'actions', 'filters' ) as $property ) {
			$reflection = new ReflectionProperty( $loader, $property );
			$reflection->setAccessible( true );
			$names = array_merge( $names, wp_list_pluck( $reflection->getValue( $loader ), 'hook' ) );
		}

		return $names;
	}

	/**
	 * A front-end request registers the output filters and no admin hooks.
	 */
	public function test_front_end_registers_only_public_hooks() {
		$this->assertFalse( is_admin() );

		$names = $this->get_hook_names( new Resource_Hints() );

		$this->assertContains( 'wp_resource_hints', $names );
		$this->assertContains( 'wp_preload_resources', $names );
		$this->assertContains( 'wp_speculation_rules_configuration', $names );
		$this->assertNotContains( 'admin_menu', $names );
		$this->assertNotContains( 'wp_ajax_resource_hints_form', $names );
		$this->assertNotContains( 'admin_post_resource_hints_speculation', $names );
	}

	/**
	 * An admin request also registers the admin hooks.
	 */
	public function test_admin_registers_admin_hooks() {
		set_current_screen( 'dashboard' );

		$names = $this->get_hook_names( new Resource_Hints() );

		$this->assertContains( 'wp_resource_hints', $names );
		$this->assertContains( 'admin_menu', $names );
		$this->assertContains( 'wp_ajax_resource_hints_form', $names );
		$this->assertContains( 'admin_post_resource_hints_speculation', $names );
	}

	/**
	 * Resets the screen after each test.
	 */
	public function tear_down() {
		set_current_screen( 'front' );
		unset( $GLOBALS['current_screen'] );
		parent::tear_down();
	}
}
