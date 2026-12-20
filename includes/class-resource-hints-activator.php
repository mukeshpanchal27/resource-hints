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
	const DB_VERSION = '1.1.0';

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
		$table_name = $wpdb->prefix . 'resource_hints_table';

		if ( version_compare( $version, '1.1.0', '<' ) ) {
			// 1.0.0 saved crossorigin as "true" or "false", which browsers do not recognize.
			$wpdb->query( "UPDATE `$table_name` SET crossorigin = 'anonymous' WHERE crossorigin = 'true'" );
			$wpdb->query( "UPDATE `$table_name` SET crossorigin = '' WHERE crossorigin = 'false'" );
		}

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}


	public static function resource_hints_master_create_db() {

		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		require_once( ABSPATH . '/wp-admin/includes/upgrade.php' );

		//* Create the teams table
		$table_name = $wpdb->prefix . 'resource_hints_table';
		
			$sql = "CREATE TABLE $table_name (
				`id` int(11) NOT NULL AUTO_INCREMENT,
				`rel` mediumtext NOT NULL,
				`as` varchar(250) NOT NULL,
				`crossorigin` varchar(250) NOT NULL,
				`href` mediumtext NOT NULL,
				`date` text NOT NULL,
				`status` varchar(250) NOT NULL,
				PRIMARY KEY  (id)
			) $charset_collate;";
		dbDelta( $sql );
	}

}
