<?php
/**
 * Tests for the hint storage.
 *
 * @package Resource_Hints
 */

/**
 * Tests Resource_Hints_Repository.
 */
class Test_Resource_Hints_Repository extends WP_UnitTestCase {

	/**
	 * Starts each test with no saved hints.
	 */
	public function set_up() {
		parent::set_up();
		Resource_Hints_Repository::save( array() );
	}

	public function test_add_fills_in_id_enabled_and_created() {
		$hint = Resource_Hints_Repository::add(
			array(
				'rel'  => 'dns-prefetch',
				'href' => 'https://example.com',
			)
		);

		$this->assertTrue( wp_is_uuid( $hint['id'] ) );
		$this->assertTrue( $hint['enabled'] );
		$this->assertNotEmpty( $hint['created'] );
		$this->assertSame( $hint, Resource_Hints_Repository::get( $hint['id'] ) );
	}

	public function test_update_changes_values_but_not_the_id() {
		$hint    = Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://example.com',
			)
		);
		$updated = Resource_Hints_Repository::update(
			$hint['id'],
			array(
				'id'      => 'changed',
				'enabled' => false,
			)
		);

		$this->assertSame( $hint['id'], $updated['id'] );
		$this->assertFalse( $updated['enabled'] );
		$this->assertSame( array(), Resource_Hints_Repository::active() );
	}

	public function test_update_of_unknown_hint_returns_false() {
		$this->assertFalse( Resource_Hints_Repository::update( 'unknown', array( 'enabled' => false ) ) );
	}

	public function test_delete_removes_only_that_hint() {
		$first  = Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://one.example.com',
			)
		);
		$second = Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://two.example.com',
			)
		);

		$this->assertTrue( Resource_Hints_Repository::delete( $first['id'] ) );
		$this->assertSame( array( $second ), Resource_Hints_Repository::all() );
		$this->assertFalse( Resource_Hints_Repository::delete( $first['id'] ) );
	}

	public function test_save_without_changes_returns_true() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://example.com',
			)
		);

		$this->assertTrue( Resource_Hints_Repository::save( Resource_Hints_Repository::all() ) );
	}

	public function test_all_ignores_an_invalid_option_value() {
		update_option( Resource_Hints_Repository::OPTION, 'not an array' );

		$this->assertSame( array(), Resource_Hints_Repository::all() );
	}

	/**
	 * Adds preconnect hints.
	 *
	 * @param string $load_on The page type.
	 * @param int    $count   How many hints to add.
	 * @param bool   $enabled Whether the hints are switched on.
	 */
	private function add_preconnects( $load_on, $count, $enabled = true ) {
		for ( $i = 0; $i < $count; $i++ ) {
			Resource_Hints_Repository::add(
				array(
					'rel'     => 'preconnect',
					'href'    => "https://{$load_on}-{$i}.example.com",
					'load_on' => $load_on,
					'enabled' => $enabled,
				)
			);
		}
	}

	public function test_max_preconnects_counts_all_pages_plus_one_page_type() {
		$this->add_preconnects( 'all', 2 );
		$this->add_preconnects( 'front_page', 3 );
		$this->add_preconnects( 'single', 1 );

		$this->assertSame( 5, Resource_Hints_Repository::max_preconnects_per_page() );
	}

	public function test_max_preconnects_ignores_other_hints_and_disabled_hints() {
		$this->add_preconnects( 'all', 2 );
		$this->add_preconnects( 'all', 3, false );
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'dns-prefetch',
				'href' => 'https://dns.example.com',
			)
		);

		$this->assertSame( 2, Resource_Hints_Repository::max_preconnects_per_page() );
	}

	public function test_max_preconnects_is_zero_without_hints() {
		$this->assertSame( 0, Resource_Hints_Repository::max_preconnects_per_page() );
	}
}
