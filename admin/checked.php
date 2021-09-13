<?php echo"ok";

$checked_id= $_POST['checked_id'];

require_once('../../../../wp-load.php');

global $wpdb;


foreach ( $checked_id as $value ){
    $wpdb->update( 
        'link_types', 
        array( 
            'status' => 1,  
        ), 
        array( 'id' => $value )
    ); 
}

