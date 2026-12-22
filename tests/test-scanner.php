<?php
/**
 * Tests for the front-page scanner.
 *
 * @package Resource_Hints
 */

/**
 * Tests Resource_Hints_Scanner and the scan AJAX action.
 */
class Test_Resource_Hints_Scanner extends WP_UnitTestCase {

	/**
	 * URLs that the scanner requested in the current test.
	 *
	 * @var string[]
	 */
	private $requests = array();

	/**
	 * Arguments of each mocked HTTP request, by URL.
	 *
	 * @var array[]
	 */
	private $request_args = array();

	/**
	 * Replaces HTTP requests with fixed responses, and starts with no scan and no hints.
	 */
	public function set_up() {
		parent::set_up();

		delete_transient( Resource_Hints_Scanner::TRANSIENT );
		Resource_Hints_Repository::save( array() );
		$this->requests     = array();
		$this->request_args = array();
		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
	}

	/**
	 * Returns fixed responses for the front page and its stylesheets.
	 *
	 * @param false|array $response Response so far.
	 * @param array       $args     Request arguments.
	 * @param string      $url      Request URL.
	 * @return array The response.
	 */
	public function mock_http( $response, $args, $url ) {
		$this->requests[]           = $url;
		$this->request_args[ $url ] = $args;

		// phpcs:disable WordPress.WP.EnqueuedResources -- Fixture HTML for the scanner, not output.
		$bodies = array(
			home_url( '/' )                     => '<html><head>
				<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter">
				<link rel="stylesheet" href="https://cdn.example.com/theme.css">
				<link rel="stylesheet" href="/wp-content/themes/local.css">
				<script src="https://cdn.example.com/app.js"></script>
				<script src="//stats.example.net/a.js"></script>
				<style>.hero { background: url("https://img.example.org/hero.jpg"); }</style>
				</head><body>
				<img src="https://images.example.org/photo.jpg">
				<img src="data:image/gif;base64,R0lGOD">
				<img src="' . home_url( '/wp-content/uploads/own.jpg' ) . '">
				</body></html>',
			'https://fonts.googleapis.com/css2?family=Inter' => '',
			'https://cdn.example.com/theme.css' => '@font-face { src: url(https://fonts.example.com/inter.woff2) format("woff2"); }',
		);
		// phpcs:enable

		return array(
			'headers'  => array(),
			'body'     => isset( $bodies[ $url ] ) ? $bodies[ $url ] : '',
			'response' => array(
				'code'    => isset( $bodies[ $url ] ) ? 200 : 404,
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	public function test_scan_finds_external_origins_and_their_types() {
		$scan = Resource_Hints_Scanner::scan();

		$this->assertEqualsCanonicalizing(
			array(
				'https://fonts.googleapis.com' => array( 'style' ),
				'https://cdn.example.com'      => array( 'style', 'script' ),
				'http://stats.example.net'     => array( 'script' ),
				'https://img.example.org'      => array( 'image' ),
				'https://images.example.org'   => array( 'image' ),
				'https://fonts.example.com'    => array( 'font' ),
				'https://fonts.gstatic.com'    => array( 'font' ),
				// The relative stylesheet and the absolute image both load from the site.
				home_url()                     => array( 'style', 'image' ),
			),
			$scan['origins']
		);
	}

	public function test_relative_urls_in_a_stylesheet_use_its_origin() {
		$origins = array( 'https://cdn.example.com' => array( 'style' ) );

		Resource_Hints_Scanner::collect_from_css(
			'@font-face { src: url(../webfonts/icons.woff2) format("woff2"); } .logo { background: url("img/logo.png"); }',
			'https://cdn.example.com/css/all.css',
			$origins
		);

		$this->assertSame( array( 'https://cdn.example.com' => array( 'style', 'font', 'image' ) ), $origins );

		$suggestions = Resource_Hints_Scanner::get_suggestions( array( 'origins' => $origins ) );

		$this->assertSame( 'anonymous', $suggestions[0]['crossorigin'] );
	}

	public function test_relative_urls_in_inline_css_use_the_site_origin() {
		$origins = array();

		Resource_Hints_Scanner::collect_from_html( '<style>.hero { background: url(/wp-content/uploads/hero.jpg); }</style>', $origins );

		$this->assertSame( array( home_url() => array( 'image' ) ), $origins );
		$this->assertSame( array(), Resource_Hints_Scanner::get_suggestions( array( 'origins' => $origins ) ) );
	}

	public function test_relative_stylesheets_are_not_fetched() {
		Resource_Hints_Scanner::scan();

		$this->assertNotContains( '/wp-content/themes/local.css', $this->requests );
		$this->assertNotContains( home_url( '/wp-content/themes/local.css' ), $this->requests );
	}

	public function test_suggestions_skip_the_site_and_existing_hints() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'dns-prefetch',
				'href' => 'https://cdn.example.com',
			)
		);

		$origins = wp_list_pluck( Resource_Hints_Scanner::get_suggestions( Resource_Hints_Scanner::scan() ), 'origin' );

		$this->assertNotContains( home_url(), $origins );
		$this->assertNotContains( 'https://cdn.example.com', $origins );
		$this->assertContains( 'https://fonts.googleapis.com', $origins );
	}

	public function test_font_origins_get_anonymous_crossorigin() {
		$suggestions = array();
		foreach ( Resource_Hints_Scanner::get_suggestions( Resource_Hints_Scanner::scan() ) as $suggestion ) {
			$suggestions[ $suggestion['origin'] ] = $suggestion['crossorigin'];
		}

		$this->assertSame( 'anonymous', $suggestions['https://fonts.gstatic.com'] );
		$this->assertSame( 'anonymous', $suggestions['https://fonts.example.com'] );
		$this->assertSame( '', $suggestions['https://fonts.googleapis.com'] );
	}

	public function test_stylesheet_requests_reject_unsafe_urls() {
		Resource_Hints_Scanner::scan();

		$this->assertArrayHasKey( 'https://cdn.example.com/theme.css', $this->request_args );
		$this->assertTrue(
			$this->request_args['https://cdn.example.com/theme.css']['reject_unsafe_urls'],
			'Stylesheet URLs come from page content, so they should use wp_safe_remote_get().'
		);
	}

	public function test_scan_is_kept_for_an_hour() {
		Resource_Hints_Scanner::scan();
		$first_count = count( $this->requests );

		Resource_Hints_Scanner::scan();
		$this->assertCount( $first_count, $this->requests, 'A second scan should use the stored result.' );

		Resource_Hints_Scanner::scan( true );
		$this->assertGreaterThan( $first_count, count( $this->requests ), 'A refresh should fetch the page again.' );
	}

	public function test_scan_returns_an_error_when_the_front_page_fails() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		add_filter(
			'pre_http_request',
			function () {
				return array(
					'headers'  => array(),
					'body'     => '',
					'response' => array(
						'code'    => 500,
						'message' => '',
					),
					'cookies'  => array(),
					'filename' => null,
				);
			}
		);

		$this->assertWPError( Resource_Hints_Scanner::scan() );
		$this->assertFalse( get_transient( Resource_Hints_Scanner::TRANSIENT ) );
	}

	public function test_get_origin() {
		$this->assertSame( 'https://example.com', Resource_Hints_Scanner::get_origin( 'https://EXAMPLE.com/path?x=1' ) );
		$this->assertSame( 'http://example.com:8080', Resource_Hints_Scanner::get_origin( 'http://example.com:8080/' ) );
		$this->assertSame( '', Resource_Hints_Scanner::get_origin( '/relative/path' ) );
		$this->assertSame( '', Resource_Hints_Scanner::get_origin( 'javascript:alert(1)' ) );
	}
}
