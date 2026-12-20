<?php
/**
 * Plugin Name: Resource Hints local loopback (wp-env only)
 * Description: Lets the wp-env site fetch its own pages. Development only, never shipped with the plugin.
 *
 * In wp-env, the site URL is http://localhost:8888, but port 8888 exists only on the host
 * computer. Inside the containers, nothing listens on it, so requests from WordPress to its
 * own URL fail. The front-page scan of the Resource Hints plugin needs those requests.
 *
 * This must-use plugin sends requests for the site's own URL to port 80 of the web server
 * container, and keeps the original Host header so WordPress answers normally.
 *
 * @package Resource_Hints
 */

if ( 'local' !== wp_get_environment_type() ) {
	return;
}

add_filter(
	'pre_http_request',
	/**
	 * Sends requests for the site's own URL to the web server container.
	 *
	 * @param false|array|WP_Error $response Response so far. False means no other filter answered.
	 * @param array                $args     Request arguments.
	 * @param string               $url      Request URL.
	 * @return false|array|WP_Error The response.
	 */
	function ( $response, $args, $url ) {
		// PHPUnit tests replace HTTP requests themselves, so stay out of their way.
		if ( false !== $response || function_exists( 'tests_add_filter' ) ) {
			return $response;
		}

		$home = wp_parse_url( home_url() );

		if ( empty( $home['port'] ) || 'localhost' !== $home['host'] ) {
			return $response;
		}

		$site = $home['scheme'] . '://localhost:' . $home['port'];

		if ( 0 !== strpos( $url, $site ) ) {
			return $response;
		}

		$args['headers']         = isset( $args['headers'] ) ? (array) $args['headers'] : array();
		$args['headers']['Host'] = 'localhost:' . $home['port'];

		// The web server container's Docker service name works from both the web and cli containers.
		return wp_remote_request( 'http://wordpress' . substr( $url, strlen( $site ) ), $args );
	},
	10,
	3
);
