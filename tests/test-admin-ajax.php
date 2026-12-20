<?php
/**
 * Tests for the admin AJAX actions.
 *
 * @package Resource_Hints
 */

/**
 * Tests the save, toggle and delete AJAX actions.
 *
 * @group ajax
 */
class Test_Resource_Hints_Admin_Ajax extends WP_Ajax_UnitTestCase {

	/**
	 * Starts each test as an administrator with no saved hints.
	 */
	public function set_up() {
		parent::set_up();
		Resource_Hints_Repository::save( array() );
		$this->_setRole( 'administrator' );
	}

	/**
	 * Runs an AJAX action and returns the decoded JSON response.
	 *
	 * @param string $action The action name.
	 * @param array  $data   The POST fields. A valid nonce is added unless the fields set one.
	 * @return array|null The decoded response.
	 */
	private function request( $action, array $data ) {
		$_POST = array_merge( array( 'nonce' => wp_create_nonce( 'resource_hints_form' ) ), $data );

		try {
			$this->_handleAjax( $action );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		}

		$response             = json_decode( $this->_last_response, true );
		$this->_last_response = '';

		return $response;
	}

	/**
	 * Returns invalid form input and the message each one gets.
	 *
	 * @return array[] Test cases.
	 */
	public function data_invalid_input() {
		return array(
			'no hint type'          => array( array( 'href' => 'https://example.com' ), 'Choose a hint type.' ),
			'unknown hint type'     => array(
				array(
					'rel'  => 'stylesheet',
					'href' => 'https://example.com',
				),
				'Choose a hint type.',
			),
			'javascript URL'        => array(
				array(
					'rel'  => 'preconnect',
					'href' => 'javascript:alert(1)',
				),
				'Enter a full URL that starts with http:// or https://.',
			),
			'empty URL'             => array(
				array(
					'rel'  => 'preconnect',
					'href' => '',
				),
				'Enter a full URL that starts with http:// or https://.',
			),
			'old crossorigin value' => array(
				array(
					'rel'         => 'preconnect',
					'href'        => 'https://example.com',
					'crossorigin' => 'true',
				),
				'Choose a valid crossorigin value.',
			),
			'unknown as value'      => array(
				array(
					'rel'  => 'prefetch',
					'href' => 'https://example.com/font.woff2',
					'as'   => 'font',
				),
				'Choose a valid "as" value.',
			),
		);
	}

	/**
	 * @dataProvider data_invalid_input
	 *
	 * @param array  $data    The POST fields.
	 * @param string $message The expected error message.
	 */
	public function test_save_rejects_invalid_input( $data, $message ) {
		$response = $this->request( 'resource_hints_form', $data );

		$this->assertFalse( $response['success'] );
		$this->assertSame( $message, $response['data']['message'] );
		$this->assertSame( array(), Resource_Hints_Repository::all() );
	}

	public function test_save_stores_a_valid_hint() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'         => 'preconnect',
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( $response['data'], Resource_Hints_Repository::get( $response['data']['id'] ) );
		$this->assertSame( 'anonymous', $response['data']['crossorigin'] );
	}

	public function test_save_clears_attributes_that_do_not_apply() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'         => 'dns-prefetch',
				'href'        => 'https://example.com',
				'as'          => 'style',
				'crossorigin' => 'anonymous',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( '', $response['data']['as'] );
		$this->assertSame( '', $response['data']['crossorigin'] );
	}

	public function test_save_rejects_users_without_manage_options() {
		$this->_setRole( 'subscriber' );

		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'  => 'preconnect',
				'href' => 'https://example.com',
			)
		);

		$this->assertFalse( $response['success'] );
		$this->assertSame( array(), Resource_Hints_Repository::all() );
	}

	public function test_save_rejects_a_wrong_nonce() {
		$this->expectException( WPAjaxDieStopException::class );

		$_POST = array(
			'nonce' => 'wrong',
			'rel'   => 'preconnect',
			'href'  => 'https://example.com',
		);
		$this->_handleAjax( 'resource_hints_form' );
	}

	public function test_toggle_switches_a_hint_off_and_on() {
		$hint = Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://example.com',
			)
		);

		$response = $this->request(
			'resource_hints_toggle',
			array(
				'id'     => $hint['id'],
				'status' => '0',
			)
		);
		$this->assertTrue( $response['success'] );
		$this->assertFalse( Resource_Hints_Repository::get( $hint['id'] )['enabled'] );

		$response = $this->request(
			'resource_hints_toggle',
			array(
				'id'     => $hint['id'],
				'status' => '1',
			)
		);
		$this->assertTrue( $response['success'] );
		$this->assertTrue( Resource_Hints_Repository::get( $hint['id'] )['enabled'] );
	}

	public function test_toggle_rejects_an_unknown_id() {
		$response = $this->request(
			'resource_hints_toggle',
			array(
				'id'     => 'unknown',
				'status' => '1',
			)
		);

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid resource hint.', $response['data']['message'] );
	}

	public function test_delete_removes_the_hint() {
		$hint = Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://example.com',
			)
		);

		$response = $this->request( 'resource_hints_delete', array( 'id' => $hint['id'] ) );

		$this->assertTrue( $response['success'] );
		$this->assertNull( Resource_Hints_Repository::get( $hint['id'] ) );
	}

	public function test_delete_rejects_users_without_manage_options() {
		$hint = Resource_Hints_Repository::add(
			array(
				'rel'  => 'preconnect',
				'href' => 'https://example.com',
			)
		);
		$this->_setRole( 'subscriber' );

		$response = $this->request( 'resource_hints_delete', array( 'id' => $hint['id'] ) );

		$this->assertFalse( $response['success'] );
		$this->assertNotNull( Resource_Hints_Repository::get( $hint['id'] ) );
	}

	public function test_save_rejects_a_preload_without_as() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'  => 'preload',
				'href' => 'https://example.com/app.js',
			)
		);

		$this->assertFalse( $response['success'] );
		$this->assertStringContainsString( 'A preload hint needs an "as" value', $response['data']['message'] );
	}

	public function test_save_sets_anonymous_crossorigin_on_a_font_preload() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'  => 'preload',
				'href' => 'https://example.com/font.woff2',
				'as'   => 'font',
				'type' => 'font/woff2',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'anonymous', $response['data']['crossorigin'] );
		$this->assertSame( 'font/woff2', $response['data']['type'] );
	}

	public function test_save_rejects_an_invalid_mime_type() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'  => 'preload',
				'href' => 'https://example.com/font.woff2',
				'as'   => 'font',
				'type' => 'not a type',
			)
		);

		$this->assertFalse( $response['success'] );
	}

	public function test_save_clears_type_and_media_on_other_hints() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'   => 'preconnect',
				'href'  => 'https://example.com',
				'type'  => 'font/woff2',
				'media' => 'print',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( '', $response['data']['type'] );
		$this->assertSame( '', $response['data']['media'] );
	}

	public function test_save_rejects_a_new_prerender_hint() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'  => 'prerender',
				'href' => 'https://example.com/next/',
			)
		);

		$this->assertFalse( $response['success'] );
		$this->assertSame( array(), Resource_Hints_Repository::all() );
	}

	public function test_save_stores_load_on() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'     => 'preconnect',
				'href'    => 'https://example.com',
				'load_on' => 'front_page',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'front_page', $response['data']['load_on'] );
	}

	public function test_save_rejects_an_unknown_load_on() {
		$response = $this->request(
			'resource_hints_form',
			array(
				'rel'     => 'preconnect',
				'href'    => 'https://example.com',
				'load_on' => 'everywhere',
			)
		);

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Choose where the hint loads.', $response['data']['message'] );
	}
}
