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

	public function test_font_preload_is_printed_with_all_attributes() {
		Resource_Hints_Repository::add(
			array(
				'rel'         => 'preload',
				'href'        => 'https://example.com/font.woff2',
				'as'          => 'font',
				'type'        => 'font/woff2',
				'crossorigin' => 'anonymous',
			)
		);

		ob_start();
		wp_preload_resources();
		$html = ob_get_clean();

		$this->assertStringContainsString( "rel='preload'", $html );
		$this->assertStringContainsString( "href='https://example.com/font.woff2'", $html );
		$this->assertStringContainsString( "as='font'", $html );
		$this->assertStringContainsString( "type='font/woff2'", $html );
		$this->assertStringContainsString( "crossorigin='anonymous'", $html );
	}

	public function test_preload_hints_do_not_appear_in_resource_hints() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'preload',
				'href' => 'https://example.com/app.js',
				'as'   => 'script',
			)
		);

		foreach ( array( 'dns-prefetch', 'preconnect', 'prefetch', 'prerender' ) as $relation_type ) {
			$this->assertSame( array(), apply_filters( 'wp_resource_hints', array(), $relation_type ) );
		}
	}

	public function test_other_hints_do_not_appear_in_preload_resources() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'prefetch',
				'href' => 'https://example.com/app.js',
				'as'   => 'script',
			)
		);

		$this->assertSame( array(), apply_filters( 'wp_preload_resources', array() ) );
	}

	public function test_preload_adds_media_and_leaves_out_empty_attributes() {
		Resource_Hints_Repository::add(
			array(
				'rel'   => 'preload',
				'href'  => 'https://example.com/hero.jpg',
				'as'    => 'image',
				'media' => '(min-width: 600px)',
			)
		);

		$this->assertSame(
			array(
				array(
					'href'  => 'https://example.com/hero.jpg',
					'as'    => 'image',
					'media' => '(min-width: 600px)',
				),
			),
			apply_filters( 'wp_preload_resources', array() )
		);
	}

	public function test_existing_prerender_hint_still_prints() {
		Resource_Hints_Repository::add(
			array(
				'rel'  => 'prerender',
				'href' => 'https://example.com/next/',
			)
		);

		$this->assertSame(
			array( array( 'href' => 'https://example.com/next/' ) ),
			apply_filters( 'wp_resource_hints', array(), 'prerender' )
		);
	}

	/**
	 * Returns page types, the page to visit, and whether a hint for that page type prints there.
	 *
	 * @return array[] Test cases.
	 */
	public function data_load_on() {
		return array(
			'all pages on a post'      => array( 'all', 'post', true ),
			'front page on front page' => array( 'front_page', 'front', true ),
			'front page on a post'     => array( 'front_page', 'post', false ),
			'single on a post'         => array( 'single', 'post', true ),
			'single on a page'         => array( 'single', 'page', false ),
			'page on a page'           => array( 'page', 'page', true ),
			'page on a post'           => array( 'page', 'post', false ),
			'archive on a category'    => array( 'archive', 'category', true ),
			'archive on a post'        => array( 'archive', 'post', false ),
		);
	}

	/**
	 * @dataProvider data_load_on
	 *
	 * @param string $load_on  The page type of the hint.
	 * @param string $visit    The page to visit: front, post, page or category.
	 * @param bool   $expected Whether the hint prints.
	 */
	public function test_hint_prints_only_on_its_page_type( $load_on, $visit, $expected ) {
		$post_id     = self::factory()->post->create();
		$page_id     = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$category_id = self::factory()->category->create();
		wp_set_post_categories( $post_id, array( $category_id ) );

		$urls = array(
			'front'    => home_url( '/' ),
			'post'     => get_permalink( $post_id ),
			'page'     => get_permalink( $page_id ),
			'category' => get_category_link( $category_id ),
		);
		$this->go_to( $urls[ $visit ] );

		Resource_Hints_Repository::add(
			array(
				'rel'     => 'preconnect',
				'href'    => 'https://load-on.example.com',
				'load_on' => $load_on,
			)
		);

		$printed = false !== strpos( $this->get_printed_hints(), 'load-on.example.com' );
		$this->assertSame( $expected, $printed );
	}

	public function test_existing_hints_without_load_on_print_everywhere() {
		update_option(
			Resource_Hints_Repository::OPTION,
			array(
				array(
					'id'      => 'old',
					'rel'     => 'preconnect',
					'href'    => 'https://old.example.com',
					'enabled' => true,
				),
			)
		);
		$this->go_to( get_permalink( self::factory()->post->create() ) );

		$this->assertSame( 'all', Resource_Hints_Repository::get( 'old' )['load_on'] );
		$this->assertStringContainsString( 'old.example.com', $this->get_printed_hints() );
	}
}
