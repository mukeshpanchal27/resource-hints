<?php
/**
 * Fired during plugin activation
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
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Resource_Hints
 * @subpackage Resource_Hints/includes
 * @author     Mukesh Panchal <mukeshpanchal27@gmail.com>
 */
class Resource_Hints_Activator {

	/**
	 * Version of the stored data. Raise it when an upgrade step is added to maybe_upgrade().
	 *
	 * This is the version of the data format, not of the plugin. Data versions 1.1.0 and
	 * 1.2.0 upgrade the data of the plugin version that was on GitHub before the first
	 * WordPress.org release. Sites store this value, so do not lower or renumber it.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const DB_VERSION = '1.2.0';

	/**
	 * Name of the option that stores the data version of the site.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const DB_VERSION_OPTION = 'resource_hints_db_version';

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
	}

	/**
	 * Runs each data upgrade step once, when the stored data version is older than DB_VERSION.
	 *
	 * Activation hooks do not run when a plugin is updated, so this runs on plugins_loaded.
	 *
	 * @since 1.0.0
	 */
	public static function maybe_upgrade() {
		$version = get_option( self::DB_VERSION_OPTION, '1.0.0' );

		if ( version_compare( $version, self::DB_VERSION, '>=' ) ) {
			return;
		}

		global $wpdb;
		$table_name = self::legacy_table_name();
		$has_table  = self::legacy_table_exists();

		if ( $has_table && version_compare( $version, '1.1.0', '<' ) ) {
			// The GitHub version saved crossorigin as "true" or "false", which browsers do not recognize.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- One-time upgrade of the old table.
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET crossorigin = %s WHERE crossorigin = %s', $table_name, 'anonymous', 'true' ) );
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET crossorigin = %s WHERE crossorigin = %s', $table_name, '', 'false' ) );
			// phpcs:enable
		}

		if ( $has_table && version_compare( $version, '1.2.0', '<' ) ) {
			// Data version 1.2.0 stores hints in an option. Copy the rows, then drop the table.
			$rows  = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $table_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time upgrade of the old table.
			$hints = Resource_Hints_Repository::all();

			foreach ( $rows as $row ) {
				$hints[] = array(
					'id'          => wp_generate_uuid4(),
					'rel'         => $row->rel,
					'href'        => $row->href,
					'crossorigin' => $row->crossorigin,
					'as'          => $row->as,
					'enabled'     => '1' === (string) $row->status,
					'created'     => $row->date,
				);
			}

			// Keep the table when the copy fails, so no hint is lost.
			if ( ! Resource_Hints_Repository::save( $hints ) ) {
				return;
			}

			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- One-time removal of the old table.
		}

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Returns the name of the table that the GitHub version of the plugin used.
	 *
	 * @since 1.0.0
	 * @return string The table name.
	 */
	public static function legacy_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'resource_hints_table';
	}

	/**
	 * Checks whether the table from the GitHub version of the plugin exists.
	 *
	 * @since 1.0.0
	 * @return bool Whether the table exists.
	 */
	public static function legacy_table_exists() {
		global $wpdb;
		$table_name = self::legacy_table_name();
		return $table_name === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Runs only during upgrades.
	}
}
