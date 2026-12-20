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
}
