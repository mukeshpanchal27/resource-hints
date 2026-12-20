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
	 * @since 1.1.0
	 * @var string
	 */
	const DB_VERSION = '1.2.0';

	/**
	 * Name of the option that stores the data version of the site.
	 *
	 * @since 1.1.0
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
	 * @since 1.1.0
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
			// 1.0.0 saved crossorigin as "true" or "false", which browsers do not recognize.
			// The table name cannot be a placeholder: %i needs WordPress 6.2, and the plugin supports 6.1.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->query( "UPDATE `$table_name` SET crossorigin = 'anonymous' WHERE crossorigin = 'true'" );
			$wpdb->query( "UPDATE `$table_name` SET crossorigin = '' WHERE crossorigin = 'false'" );
			// phpcs:enable
		}

		if ( $has_table && version_compare( $version, '1.2.0', '<' ) ) {
			// 1.2.0 stores hints in an option. Copy the rows, then drop the table.
			$rows  = (array) $wpdb->get_results( "SELECT * FROM `$table_name` ORDER BY id ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- One-time upgrade of the old table.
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

			$wpdb->query( "DROP TABLE IF EXISTS `$table_name`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- One-time removal of the old table.
		}

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Returns the name of the table that versions before 1.2.0 used.
	 *
	 * @since 1.2.0
	 * @return string The table name.
	 */
	public static function legacy_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'resource_hints_table';
	}

	/**
	 * Checks whether the table from versions before 1.2.0 exists.
	 *
	 * @since 1.2.0
	 * @return bool Whether the table exists.
	 */
	public static function legacy_table_exists() {
		global $wpdb;
		$table_name = self::legacy_table_name();
		return $table_name === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Runs only during upgrades.
	}
}
