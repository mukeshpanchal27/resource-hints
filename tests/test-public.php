<?php
/**
 * Tests for the front-end hint output.
 *
 * @package Resource_Hints
 */

/**
 * Tests Resource_Hints_Public::filter_resource_hints() and the output that core prints.
 */
class Test_Resource_Hints_Public extends WP_UnitTestCase {

	/**
	 * Starts each test with no saved hints.
	 */
	public function set_up() {
		parent::set_up();
		Resource_Hints_Repository::save( array() );
	}

	/**
	 * Returns the resource hints that core prints in the head.
	 *
	 * @return string The HTML.
	 */
	private function get_printed_hints() {
		ob_start();
		wp_resource_hints();
		return ob_get_clean();
	}

	public function test_active_preconnect_hint_is_printed_with_crossorigin() {
		Resource_Hints_Repository::add(
			array(
				'rel'         => 'preconnect',
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			)
		);

		$this->assertStringContainsString(
			"<link href='https://fonts.gstatic.com' crossorigin='anonymous' rel='preconnect' />",
			$this->get_printed_hints()
		);
	}

	public function test_crossorigin_is_left_out_when_empty() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://cdn.example.com',
			)
		);

		$this->assertStringContainsString(
			"<link href='https://cdn.example.com' rel='preconnect' />",
			$this->get_printed_hints()
		);
	}

	public function test_disabled_hint_is_not_printed() {
		Resource_Hints_Repository::add(
			array(
				'rel'     => 'preconnect',
				'href'    => 'https://off.example.com',
				'enabled' => false,
			)
		);

		$this->assertStringNotContainsString( 'off.example.com', $this->get_printed_hints() );
	}

	public function test_hint_is_added_only_for_its_own_relation_type() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://only-preconnect.example.com',
			)
		);

		$this->assertSame( array(), apply_filters( 'wp_resource_hints', array(), 'dns-prefetch' ) );
		$this->assertSame( array(), apply_filters( 'wp_resource_hints', array(), 'prefetch' ) );
		$this->assertSame(
			array( array( 'href' => 'https://only-preconnect.example.com' ) ),
			apply_filters( 'wp_resource_hints', array(), 'preconnect' )
		);
	}

	public function test_as_is_added_only_for_prefetch() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'prefetch',
				'href' => 'https://cdn.example.com/app.js',
				'as'   => 'script',
			)
		);
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://preconnect.example.com',
				'as'   => 'style',
			)
		);

		$this->assertSame(
			array(
				array(
					'href' => 'https://cdn.example.com/app.js',
					'as'   => 'script',
				),
			),
			apply_filters( 'wp_resource_hints', array(), 'prefetch' )
		);
		$this->assertSame(
			array( array( 'href' => 'https://preconnect.example.com' ) ),
			apply_filters( 'wp_resource_hints', array(), 'preconnect' )
		);
	}

	public function test_duplicate_url_is_printed_once() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://twice.example.com',
			)
		);
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://twice.example.com',
			)
		);

		$this->assertSame( 1, substr_count( $this->get_printed_hints(), 'twice.example.com' ) );
	}
}
