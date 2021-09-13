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
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
					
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
				PRIMARY KEY (`id`)
			  ) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci $charset_collate;";
		dbDelta( $sql );
	}

}
