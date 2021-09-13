<?php 
global $wpdb;
require_once('../../../../wp-load.php');

$Unchecked_id = $_POST['Unchecked_id'];
foreach( $Unchecked_id as $value ){
    $wpdb->update( 
        'link_types', 
        array( 
            'status' => 0,  
        ), 
        array( 'id' => $value )
    );
}

