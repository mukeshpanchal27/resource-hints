<?php
/**
 * Tests for the Speculative Loading settings.
 *
 * @package Resource_Hints
 */

/**
 * Tests Resource_Hints_Speculation.
 */
class Test_Resource_Hints_Speculation extends WP_UnitTestCase {

	/**
	 * Starts each test with no saved settings, a logged-out user and pretty permalinks.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! Resource_Hints_Speculation::is_supported() ) {
			$this->markTestSkipped( 'Speculative Loading needs WordPress 6.8 or later.' );
		}

		delete_option( Resource_Hints_Speculation::OPTION );
		wp_set_current_user( 0 );
		$this->set_permalink_structure( '/%postname%/' );
	}

	public function test_default_settings_keep_the_core_configuration() {
		$this->assertSame(
			wp_get_speculation_rules_default_configuration(),
			wp_get_speculation_rules_configuration()
		);
	}

	public function test_settings_override_mode_and_eagerness() {
		Resource_Hints_Speculation::save_settings(
			array(
				'mode'      => 'prerender',
				'eagerness' => 'moderate',
			)
		);

		$this->assertSame(
			array(
				'mode'      => 'prerender',
				'eagerness' => 'moderate',
			),
			wp_get_speculation_rules_configuration()
		);
	}

	public function test_default_eagerness_keeps_the_core_eagerness() {
		Resource_Hints_Speculation::save_settings( array( 'mode' => 'prerender' ) );

		$config = wp_get_speculation_rules_configuration();

		$this->assertSame( 'prerender', $config['mode'] );
		$this->assertSame( wp_get_speculation_rules_default_configuration()['eagerness'], $config['eagerness'] );
	}

	public function test_disabled_turns_speculative_loading_off() {
		Resource_Hints_Speculation::save_settings( array( 'mode' => 'disabled' ) );

		$this->assertNull( wp_get_speculation_rules_configuration() );
	}

	public function test_settings_do_not_turn_it_on_for_logged_in_users() {
		Resource_Hints_Speculation::save_settings(
			array(
				'mode'      => 'prerender',
				'eagerness' => 'eager',
			)
		);
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertNull( wp_get_speculation_rules_configuration() );
	}

	public function test_unknown_values_become_default() {
		$this->assertSame(
			array(
				'mode'      => 'default',
				'eagerness' => 'default',
			),
			Resource_Hints_Speculation::sanitize(
				array(
					'mode'      => 'everything',
					'eagerness' => 'immediate',
				)
			)
		);
	}
}
