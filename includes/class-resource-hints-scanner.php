<?php
/**
 * Finds third-party origins on the front page.
 *
 * @link       https://mukeshpanchal.com
 * @since      1.0.0
 *
 * @package    Resource_Hints
 * @subpackage Resource_Hints/includes
 */

// Exit if this file is loaded directly, outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches the front page, collects the origins of its external scripts, stylesheets,
 * fonts and images, and suggests a preconnect hint for each origin without a hint.
 *
 * @since      1.0.0
 * @package    Resource_Hints
 * @subpackage Resource_Hints/includes
 */
class Resource_Hints_Scanner {

	/**
	 * Name of the transient that keeps the last scan.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const TRANSIENT = 'resource_hints_scan';

	/**
	 * Most external stylesheets to fetch in one scan, to find font and image origins.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const MAX_STYLESHEETS = 5;

	/**
	 * File extensions of web fonts.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	const FONT_EXTENSIONS = array( 'woff2', 'woff', 'ttf', 'otf', 'eot' );

	/**
	 * Returns the last scan, or scans the front page when there is none.
	 *
	 * @since 1.0.0
	 * @param bool $refresh Whether to scan again even when a recent scan exists.
	 * @return array|WP_Error The scan, with scanned_at (Unix time) and origins (origin => list of
	 *                        resource types) keys, or an error when the front page cannot be fetched.
	 */
	public static function scan( $refresh = false ) {
		$cached = get_transient( self::TRANSIENT );

		if ( ! $refresh && is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get(
			home_url( '/' ),
			array(
				'timeout'   => 10,
				// Matches core's loopback requests, which do not verify local certificates.
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			return new WP_Error(
				'resource_hints_scan_failed',
				/* translators: %d: HTTP status code. */
				sprintf( __( 'The front page returned HTTP status %d.', 'resource-hints' ), $code )
			);
		}

		$origins     = array();
		$stylesheets = self::collect_from_html( wp_remote_retrieve_body( $response ), $origins );

		foreach ( array_slice( $stylesheets, 0, self::MAX_STYLESHEETS ) as $stylesheet ) {
			// The URL comes from page content, so refuse local and private network addresses.
			$css = wp_safe_remote_get( $stylesheet, array( 'timeout' => 5 ) );

			if ( ! is_wp_error( $css ) && 200 === wp_remote_retrieve_response_code( $css ) ) {
				self::collect_from_css( wp_remote_retrieve_body( $css ), $stylesheet, $origins );
			}
		}

		// Google Fonts stylesheets load their font files from fonts.gstatic.com.
		if ( isset( $origins['https://fonts.googleapis.com'] ) ) {
			self::add_origin( $origins, 'https://fonts.gstatic.com', 'font' );
		}

		$scan = array(
			'scanned_at' => time(),
			'origins'    => $origins,
		);

		set_transient( self::TRANSIENT, $scan, HOUR_IN_SECONDS );

		return $scan;
	}

	/**
	 * Turns a scan into preconnect suggestions.
	 *
	 * Leaves out the site's own origin and origins that already have a preconnect or
	 * dns-prefetch hint. Suggests crossorigin="anonymous" for origins that serve fonts,
	 * because browsers fetch fonts in CORS mode.
	 *
	 * @since 1.0.0
	 * @param array $scan A scan from scan().
	 * @return array[] Suggestions with origin, types and crossorigin keys.
	 */
	public static function get_suggestions( array $scan ) {
		$skip = array( self::get_origin( home_url( '/' ) ) );

		foreach ( Resource_Hints_Repository::all() as $hint ) {
			if ( in_array( $hint['rel'], array( 'preconnect', 'dns-prefetch' ), true ) ) {
				$skip[] = self::get_origin( $hint['href'] );
			}
		}

		$suggestions = array();

		foreach ( $scan['origins'] as $origin => $types ) {
			if ( in_array( $origin, $skip, true ) ) {
				continue;
			}

			$suggestions[] = array(
				'origin'      => $origin,
				'types'       => array_values( $types ),
				'crossorigin' => in_array( 'font', $types, true ) ? 'anonymous' : '',
			);
		}

		return $suggestions;
	}

	/**
	 * Collects origins from the HTML of a page.
	 *
	 * @since 1.0.0
	 * @param string $html    The HTML.
	 * @param array  $origins Origins found so far. Changed in place.
	 * @return string[] URLs of the external stylesheets on the page.
	 */
	public static function collect_from_html( $html, array &$origins ) {
		$stylesheets = array();
		$base        = home_url( '/' );
		$tags        = new WP_HTML_Tag_Processor( $html );

		while ( $tags->next_tag() ) {
			$tag = $tags->get_tag();

			if ( 'SCRIPT' === $tag ) {
				self::add_url( $origins, $tags->get_attribute( 'src' ), $base, 'script' );
			} elseif ( 'IMG' === $tag ) {
				self::add_url( $origins, $tags->get_attribute( 'src' ), $base, 'image' );
			} elseif ( 'LINK' === $tag ) {
				$rel  = strtolower( (string) $tags->get_attribute( 'rel' ) );
				$href = $tags->get_attribute( 'href' );

				if ( preg_match( '/\bstylesheet\b/', $rel ) ) {
					$url = self::add_url( $origins, $href, $base, 'style' );

					if ( $url ) {
						$stylesheets[] = $url;
					}
				} elseif ( preg_match( '/\bpreload\b/', $rel ) && 'font' === $tags->get_attribute( 'as' ) ) {
					self::add_url( $origins, $href, $base, 'font' );
				}
			}
		}

		// Inline style elements can load fonts and images too.
		if ( preg_match_all( '#<style\b[^>]*>(.*?)</style>#is', $html, $matches ) ) {
			foreach ( $matches[1] as $css ) {
				self::collect_from_css( $css, $base, $origins );
			}
		}

		return $stylesheets;
	}

	/**
	 * Collects font and image origins from the url() values in CSS.
	 *
	 * @since 1.0.0
	 * @param string $css     The CSS.
	 * @param string $base    URL that relative URLs in the CSS are relative to.
	 * @param array  $origins Origins found so far. Changed in place.
	 */
	public static function collect_from_css( $css, $base, array &$origins ) {
		if ( ! preg_match_all( '/url\(\s*[\'"]?([^\'")\s]+)[\'"]?\s*\)/i', $css, $matches ) ) {
			return;
		}

		foreach ( $matches[1] as $url ) {
			$path      = (string) wp_parse_url( $url, PHP_URL_PATH );
			$extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			$type      = in_array( $extension, self::FONT_EXTENSIONS, true ) ? 'font' : 'image';

			self::add_url( $origins, $url, $base, $type );
		}
	}

	/**
	 * Returns the origin of a URL.
	 *
	 * @since 1.0.0
	 * @param string $url An absolute or protocol-relative URL.
	 * @return string The origin, such as https://example.com, or an empty string.
	 */
	public static function get_origin( $url ) {
		$parts = wp_parse_url( $url );

		if ( empty( $parts['host'] ) ) {
			return '';
		}

		$scheme = isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : 'https';

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}

		$origin = $scheme . '://' . strtolower( $parts['host'] );

		if ( isset( $parts['port'] ) ) {
			$origin .= ':' . $parts['port'];
		}

		return $origin;
	}

	/**
	 * Adds the origin of a URL found on the page.
	 *
	 * @since 1.0.0
	 * @param array       $origins Origins found so far. Changed in place.
	 * @param string|null $url     The URL from the page.
	 * @param string      $base    URL of the page or stylesheet that contains the URL. A relative
	 *                             URL loads from its origin, and a protocol-relative URL takes its
	 *                             scheme.
	 * @param string      $type    The resource type: script, style, font or image.
	 * @return string|null The absolute URL when it has an origin, or else null. Relative URLs
	 *                     return null, so the scanner does not fetch them as stylesheets.
	 */
	private static function add_url( array &$origins, $url, $base, $type ) {
		if ( ! is_string( $url ) || '' === $url || 0 === stripos( $url, 'data:' ) ) {
			return null;
		}

		$parts = wp_parse_url( $url );

		if ( false === $parts ) {
			return null;
		}

		// A relative URL, such as ../fonts/icon.woff2 in a CDN stylesheet, loads from the origin of its base.
		if ( empty( $parts['scheme'] ) && empty( $parts['host'] ) ) {
			$origin = self::get_origin( $base );

			if ( '' !== $origin ) {
				self::add_origin( $origins, $origin, $type );
			}

			return null;
		}

		if ( 0 === strpos( $url, '//' ) ) {
			$url = ( wp_parse_url( $base, PHP_URL_SCHEME ) ? wp_parse_url( $base, PHP_URL_SCHEME ) : 'https' ) . ':' . $url;
		}

		$origin = self::get_origin( $url );

		if ( '' === $origin ) {
			return null;
		}

		self::add_origin( $origins, $origin, $type );

		return $url;
	}

	/**
	 * Records that an origin serves a resource type.
	 *
	 * @since 1.0.0
	 * @param array  $origins Origins found so far. Changed in place.
	 * @param string $origin  The origin.
	 * @param string $type    The resource type.
	 */
	private static function add_origin( array &$origins, $origin, $type ) {
		if ( ! isset( $origins[ $origin ] ) ) {
			$origins[ $origin ] = array();
		}

		if ( ! in_array( $type, $origins[ $origin ], true ) ) {
			$origins[ $origin ][] = $type;
		}
	}
}
