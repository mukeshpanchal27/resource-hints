<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://mukeshpanchal.com
 * @since      1.0.0
 *
 * @package    Resource_Hints
 * @subpackage Resource_Hints/public
 */

// Exit if this file is loaded directly, outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The public-facing functionality of the plugin.
 *
 * Adds the saved hints to the resource hints that core prints.
 *
 * @package    Resource_Hints
 * @subpackage Resource_Hints/public
 * @author     Mukesh Panchal <mukeshpanchal27@gmail.com>
 */
class Resource_Hints_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;


	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string $plugin_name       The name of the plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Adds the saved hints to the hints that core prints.
	 *
	 * Filters wp_resource_hints. Core calls the filter once for each relation type, escapes
	 * the attributes, and removes duplicate URLs.
	 *
	 * @since 1.0.0
	 * @param array  $urls          URLs or attribute arrays for this relation type.
	 * @param string $relation_type The relation type, such as dns-prefetch or preconnect.
	 * @return array The URLs with the saved hints added.
	 */
	public function filter_resource_hints( $urls, $relation_type ) {
		foreach ( $this->get_hints_for_current_page() as $hint ) {
			if ( $hint['rel'] !== $relation_type ) {
				continue;
			}

			$atts = array( 'href' => $hint['href'] );

			// Only prefetch hints use the as attribute.
			if ( 'prefetch' === $hint['rel'] && '' !== $hint['as'] ) {
				$atts['as'] = $hint['as'];
			}

			// An empty crossorigin attribute means anonymous, so add it only when it has a value.
			if ( in_array( $hint['rel'], array( 'preconnect', 'prefetch' ), true ) && in_array( $hint['crossorigin'], array( 'anonymous', 'use-credentials' ), true ) ) {
				$atts['crossorigin'] = $hint['crossorigin'];
			}

			$urls[] = $atts;
		}

		return $urls;
	}
	/**
	 * Adds the saved preload hints to the preload links that core prints.
	 *
	 * Filters wp_preload_resources, which WordPress 6.1 added. Core escapes the attributes,
	 * removes duplicate URLs and skips resources without an as value.
	 *
	 * @since 1.0.0
	 * @param array[] $resources The resources to preload.
	 * @return array[] The resources with the saved preload hints added.
	 */
	public function filter_preload_resources( $resources ) {
		if ( ! is_array( $resources ) ) {
			$resources = array();
		}

		foreach ( $this->get_hints_for_current_page() as $hint ) {
			if ( 'preload' !== $hint['rel'] || '' === $hint['as'] ) {
				continue;
			}

			$resource = array(
				'href' => $hint['href'],
				'as'   => $hint['as'],
			);

			foreach ( array( 'type', 'media' ) as $key ) {
				if ( '' !== $hint[ $key ] ) {
					$resource[ $key ] = $hint[ $key ];
				}
			}

			if ( in_array( $hint['crossorigin'], array( 'anonymous', 'use-credentials' ), true ) ) {
				$resource['crossorigin'] = $hint['crossorigin'];
			}

			$resources[] = $resource;
		}

		return $resources;
	}

	/**
	 * Returns the active hints that apply to the current page.
	 *
	 * @since 1.0.0
	 * @return array[] The hints.
	 */
	private function get_hints_for_current_page() {
		return array_filter( Resource_Hints_Repository::active(), array( 'Resource_Hints_Repository', 'applies_to_current_page' ) );
	}
}
