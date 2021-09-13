<?php 
global $wpdb;
require_once('../../../../wp-load.php');

$Unchecked_id = $_POST['Unchecked_id'];
foreach( $Unchecked_id as $value ){
    $table_name = $wpdb->prefix . 'resource_hints_table';
    $wpdb->update( 
        $table_name, 
        array( 
            'status' => 0,  
        ), 
        array( 'id' => $value )
    );
}

