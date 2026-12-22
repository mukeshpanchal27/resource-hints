<?php
/**
 * Reads and writes the saved resource hints.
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
 * Stores all hints as one array in an autoloaded option.
 *
 * Each hint is an array with these keys:
 * - id          (string) Stable ID.
 * - rel         (string) Relation type, such as preconnect.
 * - href        (string) URL.
 * - crossorigin (string) Empty, anonymous or use-credentials.
 * - as          (string) Empty, or the as value of a prefetch or preload hint.
 * - type        (string) Empty, or the MIME type of a preload hint.
 * - media       (string) Empty, or the media query of a preload hint.
 * - load_on     (string) The page type the hint prints on. One of the keys of LOAD_ON.
 * - enabled     (bool)   Whether the hint is printed.
 * - created     (string) Date and time in the MySQL format, in the site time zone.
 *
 * @since      1.0.0
 * @package    Resource_Hints
 * @subpackage Resource_Hints/includes
 */
class Resource_Hints_Repository {

	/**
	 * Name of the option that stores the hints.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const OPTION = 'resource_hints';

	/**
	 * Page types a hint can be restricted to. applies_to_current_page() checks each one.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	const LOAD_ON = array( 'all', 'front_page', 'single', 'page', 'archive' );

	/**
	 * Returns all hints, in the order they were added.
	 *
	 * @since 1.0.0
	 * @return array[] The hints.
	 */
	public static function all() {
		$hints = get_option( self::OPTION, array() );

		if ( ! is_array( $hints ) ) {
			return array();
		}

		return array_values( array_map( array( __CLASS__, 'normalize' ), $hints ) );
	}

	/**
	 * Returns the hints that are switched on.
	 *
	 * @since 1.0.0
	 * @return array[] The hints.
	 */
	public static function active() {
		return array_values(
			array_filter(
				self::all(),
				function ( $hint ) {
					return $hint['enabled'];
				}
			)
		);
	}

	/**
	 * Returns the most active preconnect hints that any one page gets.
	 *
	 * A page gets the hints for all pages plus the hints for its own page type. The front
	 * page has two page types: it is also a page when it shows a static page, and the blog
	 * page when it shows the latest posts.
	 *
	 * @since 1.0.0
	 * @return int The number of preconnect hints.
	 */
	public static function max_preconnects_per_page() {
		$counts = array_fill_keys( self::LOAD_ON, 0 );

		foreach ( self::active() as $hint ) {
			if ( 'preconnect' === $hint['rel'] ) {
				++$counts[ $hint['load_on'] ];
			}
		}

		// Matches applies_to_current_page(): is_page() or is_home() is also true on the front page.
		$front_page_also = 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ? 'page' : 'archive';

		return $counts['all'] + max(
			$counts['single'],
			$counts['page'],
			$counts['archive'],
			$counts['front_page'] + $counts[ $front_page_also ]
		);
	}

	/**
	 * Checks whether a hint should print on the current page.
	 *
	 * Uses conditional tags, so call it only after the main query runs, such as in wp_head.
	 *
	 * @since 1.0.0
	 * @param array $hint The hint.
	 * @return bool Whether the hint applies to the current page.
	 */
	public static function applies_to_current_page( array $hint ) {
		switch ( isset( $hint['load_on'] ) ? $hint['load_on'] : 'all' ) {
			case 'front_page':
				return is_front_page();
			case 'single':
				return is_single();
			case 'page':
				return is_page();
			case 'archive':
				return is_archive() || is_home();
			default:
				return true;
		}
	}

	/**
	 * Returns one hint.
	 *
	 * @since 1.0.0
	 * @param string $id The hint ID.
	 * @return array|null The hint, or null when no hint has this ID.
	 */
	public static function get( $id ) {
		foreach ( self::all() as $hint ) {
			if ( $hint['id'] === $id ) {
				return $hint;
			}
		}

		return null;
	}

	/**
	 * Adds a hint.
	 *
	 * The caller must validate the values first.
	 *
	 * @since 1.0.0
	 * @param array $data The hint values. id and created are filled in when missing.
	 * @return array|false The saved hint, or false when saving failed.
	 */
	public static function add( array $data ) {
		$defaults = array(
			'id'      => wp_generate_uuid4(),
			'enabled' => true,
			'created' => current_time( 'mysql' ),
		);
		$hint     = self::normalize( array_merge( $defaults, $data ) );

		$hints   = self::all();
		$hints[] = $hint;

		return self::save( $hints ) ? $hint : false;
	}

	/**
	 * Changes the values of one hint.
	 *
	 * @since 1.0.0
	 * @param string $id      The hint ID.
	 * @param array  $changes The values to change. The id cannot change.
	 * @return array|false The updated hint, or false when the hint does not exist or saving failed.
	 */
	public static function update( $id, array $changes ) {
		unset( $changes['id'] );

		$hints   = self::all();
		$updated = false;

		foreach ( $hints as $index => $hint ) {
			if ( $hint['id'] === $id ) {
				$hints[ $index ] = self::normalize( array_merge( $hint, $changes ) );
				$updated         = $hints[ $index ];
				break;
			}
		}

		if ( false === $updated || ! self::save( $hints ) ) {
			return false;
		}

		return $updated;
	}

	/**
	 * Deletes one hint.
	 *
	 * @since 1.0.0
	 * @param string $id The hint ID.
	 * @return bool Whether the hint existed and was deleted.
	 */
	public static function delete( $id ) {
		$hints     = self::all();
		$remaining = array_values(
			array_filter(
				$hints,
				function ( $hint ) use ( $id ) {
					return $hint['id'] !== $id;
				}
			)
		);

		if ( count( $remaining ) === count( $hints ) ) {
			return false;
		}

		return self::save( $remaining );
	}

	/**
	 * Replaces all hints.
	 *
	 * @since 1.0.0
	 * @param array[] $hints The hints.
	 * @return bool Whether the hints are stored. True also when nothing changed.
	 */
	public static function save( array $hints ) {
		$hints = array_values( array_map( array( __CLASS__, 'normalize' ), $hints ) );

		// update_option() returns false when the value did not change, so compare first.
		if ( get_option( self::OPTION ) === $hints ) {
			return true;
		}

		return update_option( self::OPTION, $hints, true );
	}

	/**
	 * Gives a hint every key with the right type.
	 *
	 * @since 1.0.0
	 * @param array $hint A stored or new hint.
	 * @return array The hint.
	 */
	private static function normalize( $hint ) {
		$hint = (array) $hint;

		return array(
			'id'          => isset( $hint['id'] ) ? (string) $hint['id'] : '',
			'rel'         => isset( $hint['rel'] ) ? (string) $hint['rel'] : '',
			'href'        => isset( $hint['href'] ) ? (string) $hint['href'] : '',
			'crossorigin' => isset( $hint['crossorigin'] ) ? (string) $hint['crossorigin'] : '',
			'as'          => isset( $hint['as'] ) ? (string) $hint['as'] : '',
			'type'        => isset( $hint['type'] ) ? (string) $hint['type'] : '',
			'media'       => isset( $hint['media'] ) ? (string) $hint['media'] : '',
			'load_on'     => isset( $hint['load_on'] ) && in_array( $hint['load_on'], self::LOAD_ON, true ) ? $hint['load_on'] : 'all',
			'enabled'     => ! empty( $hint['enabled'] ),
			'created'     => isset( $hint['created'] ) ? (string) $hint['created'] : '',
		);
	}
}
