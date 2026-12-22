<?php
/**
 * Tests for the markup of the plugin screen.
 *
 * @package Resource_Hints
 */

/**
 * Tests the accessible names on the plugin screen.
 */
class Test_Resource_Hints_Admin_Screen extends WP_UnitTestCase {

	/**
	 * Renders the plugin screen as an administrator.
	 *
	 * @return string The HTML.
	 */
	private function render() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		ob_start();
		( new Resource_Hints_Admin( 'resource-hints', '1.0.0' ) )->resource_hints_callback();
		return (string) ob_get_clean();
	}

	/**
	 * Starts each test with no hints.
	 */
	public function set_up() {
		parent::set_up();
		Resource_Hints_Repository::save( array() );
	}

	public function test_row_actions_name_the_hint_url() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://fonts.gstatic.com',
			)
		);
		Resource_Hints_Repository::add(
			array(
				'rel'     => 'dns-prefetch',
				'href'    => 'https://cdn.example.com',
				'enabled' => false,
			)
		);

		$html = $this->render();

		$this->assertStringContainsString( 'aria-label="Turn off https://fonts.gstatic.com"', $html );
		$this->assertStringContainsString( 'aria-label="Delete https://fonts.gstatic.com"', $html );
		$this->assertStringContainsString( 'aria-label="Turn on https://cdn.example.com"', $html );
		$this->assertStringContainsString( 'aria-label="Delete https://cdn.example.com"', $html );
	}

	public function test_row_action_labels_escape_the_url() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://example.com/"onmouseover="x',
			)
		);

		$html = $this->render();

		$this->assertStringNotContainsString( '"onmouseover="', $html );
		$this->assertStringContainsString( 'aria-label="Delete https://example.com/&quot;onmouseover=&quot;x"', $html );
	}

	public function test_hints_heading_can_take_focus() {
		$this->assertStringContainsString( '<h2 id="resource-hints-list-heading" tabindex="-1">', $this->render() );
	}
}
