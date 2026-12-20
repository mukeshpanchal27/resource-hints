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

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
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
	 * Active hints, loaded once per request.
	 *
	 * @since    1.1.0
	 * @access   private
	 * @var      object[]|null    $active_hints    Rows from the hints table, or null before the first load.
	 */
	private $active_hints = null;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Resource_Hints_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Resource_Hints_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/resource-hints-public.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Resource_Hints_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Resource_Hints_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/resource-hints-public.js', array( 'jquery' ), $this->version, false );

	}

	/**
	 * Adds the saved hints to the hints that core prints.
	 *
	 * Filters wp_resource_hints. Core calls the filter once for each relation type, escapes
	 * the attributes, and removes duplicate URLs.
	 *
	 * @since 1.1.0
	 * @param array  $urls          URLs or attribute arrays for this relation type.
	 * @param string $relation_type The relation type, such as dns-prefetch or preconnect.
	 * @return array The URLs with the saved hints added.
	 */
	public function filter_resource_hints( $urls, $relation_type ) {
		foreach ( $this->get_active_hints() as $hint ) {
			if ( $hint->rel !== $relation_type ) {
				continue;
			}

			$atts = array( 'href' => $hint->href );

			// Only prefetch hints use the as attribute.
			if ( 'prefetch' === $hint->rel && '' !== $hint->as ) {
				$atts['as'] = $hint->as;
			}

			// An empty crossorigin attribute means anonymous, so add it only when it has a value.
			if ( in_array( $hint->rel, array( 'preconnect', 'prefetch' ), true ) && in_array( $hint->crossorigin, array( 'anonymous', 'use-credentials' ), true ) ) {
				$atts['crossorigin'] = $hint->crossorigin;
			}

			$urls[] = $atts;
		}

		return $urls;
	}

	/**
	 * Returns the hints that are switched on.
	 *
	 * @since 1.1.0
	 * @return object[] Rows from the hints table.
	 */
	private function get_active_hints() {
		if ( null === $this->active_hints ) {
			global $wpdb;
			$table_name         = $wpdb->prefix . 'resource_hints_table';
			$this->active_hints = (array) $wpdb->get_results( "SELECT rel, `as`, crossorigin, href FROM `$table_name` WHERE status = '1'" );
		}

		return $this->active_hints;
	}

}
