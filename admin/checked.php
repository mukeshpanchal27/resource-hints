<?php echo"ok";

$checked_id= $_POST['checked_id'];

require_once('../../../../wp-load.php');

global $wpdb;


foreach ( $checked_id as $value ){
    $table_name = $wpdb->prefix . 'resource_hints_table';
    $wpdb->update( 
        $table_name, 
        array( 
            'status' => 1,  
        ), 
        array( 'id' => $value )
    ); 
}

