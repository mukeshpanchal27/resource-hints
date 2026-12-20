<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://mukeshpanchal.com
 * @since      1.0.0
 *
 * @package    Resource_Hints
 * @subpackage Resource_Hints/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Resource_Hints
 * @subpackage Resource_Hints/admin
 * @author     Mukesh Panchal <mukeshpanchal27@gmail.com>
 */
class Resource_Hints_Admin {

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
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;
		
		add_action('wp_head',[$this,'resource_hints_master_header_link']);
	}

	/**
	 * Register the stylesheets for the admin area.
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

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/resource-hints-admin.css', array(), $this->version, 'all' );
		

	}

	/**
	 * Register the JavaScript for the admin area.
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

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/resource-hints-admin.js', array( 'jquery' ), $this->version, false );

	}

	public function resource_hints_master_admin_menu_page() {
		add_menu_page(
			__('Resource Hints','my-plugin'), 
			'Resource Hints',
			'manage_options',
			'resource_hints',
			array( $this, 'resource_hints_callback' ),
			'dashicons-admin-site',         
		 );
	}

	
    public function resource_hints_master_header_link(){
        
		global $wpdb;                        
		$table_name = $wpdb->prefix . 'resource_hints_table';    
        $result = $wpdb->get_results("SELECT * FROM $table_name ");               
        foreach( $result as $value ){                                      
            $rel = $value->rel;
            $as = $value->as;
            $crossorigin = $value->crossorigin;
            $href = $value->href;
            $status = isset( $value->status ) ? $value->status : false ;
            
            if ( ! $status ) {
                continue;
            }

            $link = '<link rel="' . esc_attr( $rel ) . '" href="' . esc_url( $href ) . '"';

            // Only prefetch hints use the as attribute.
            if ( 'prefetch' === $rel && '' !== $as ) {
                $link .= ' as="' . esc_attr( $as ) . '"';
            }

            // An empty crossorigin attribute means anonymous, so print it only when it has a value.
            if ( in_array( $rel, array( 'preconnect', 'prefetch' ), true ) && in_array( $crossorigin, array( 'anonymous', 'use-credentials' ), true ) ) {
                $link .= ' crossorigin="' . esc_attr( $crossorigin ) . '"';
            }

            echo $link . ">\n";
            
        }
    }

	/**
	 * Hint types the admin form accepts.
	 *
	 * @since 1.1.0
	 * @var string[]
	 */
	const ALLOWED_RELS = array( 'dns-prefetch', 'preconnect', 'prefetch', 'prerender' );

	/**
	 * Values the admin form accepts for the as attribute of a prefetch hint.
	 *
	 * @since 1.1.0
	 * @var string[]
	 */
	const ALLOWED_AS = array( 'style', 'script', 'image' );

	/**
	 * Values the admin form accepts for the crossorigin attribute.
	 *
	 * An empty string means the attribute is not printed.
	 *
	 * @since 1.1.0
	 * @var string[]
	 */
	const ALLOWED_CROSSORIGIN = array( '', 'anonymous', 'use-credentials' );

	/**
	 * Saves a new hint.
	 *
	 * Handles the resource_hints_form AJAX action.
	 *
	 * @since 1.0.0
	 */
	public function resource_hints_form() {

		check_ajax_referer( 'resource_hints_form', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to add resource hints.', 'resource-hints' ) ),
				403
			);
		}

		$rel         = isset( $_POST['rel'] ) ? sanitize_key( wp_unslash( $_POST['rel'] ) ) : '';
		$as          = isset( $_POST['as'] ) ? sanitize_key( wp_unslash( $_POST['as'] ) ) : '';
		$crossorigin = isset( $_POST['crossorigin'] ) ? sanitize_key( wp_unslash( $_POST['crossorigin'] ) ) : '';
		$href        = isset( $_POST['href'] ) ? esc_url_raw( trim( wp_unslash( $_POST['href'] ) ), array( 'http', 'https' ) ) : '';

		if ( ! in_array( $rel, self::ALLOWED_RELS, true ) ) {
			$this->send_validation_error( __( 'Choose a hint type.', 'resource-hints' ) );
		}

		if ( '' === $href ) {
			$this->send_validation_error( __( 'Enter a full URL that starts with http:// or https://.', 'resource-hints' ) );
		}

		// Only prefetch hints use the as attribute.
		if ( 'prefetch' !== $rel ) {
			$as = '';
		} elseif ( '' !== $as && ! in_array( $as, self::ALLOWED_AS, true ) ) {
			$this->send_validation_error( __( 'Choose a valid "as" value.', 'resource-hints' ) );
		}

		// Only preconnect and prefetch hints use the crossorigin attribute.
		if ( ! in_array( $rel, array( 'preconnect', 'prefetch' ), true ) ) {
			$crossorigin = '';
		} elseif ( ! in_array( $crossorigin, self::ALLOWED_CROSSORIGIN, true ) ) {
			$this->send_validation_error( __( 'Choose a valid crossorigin value.', 'resource-hints' ) );
		}

		global $wpdb;
		$hint = array(
			'rel'         => $rel,
			'as'          => $as,
			'crossorigin' => $crossorigin,
			'href'        => $href,
			'date'        => current_time( 'mysql' ),
			'status'      => 1,
		);

		$inserted = $wpdb->insert( $wpdb->prefix . 'resource_hints_table', $hint );

		if ( false === $inserted ) {
			wp_send_json_error(
				array( 'message' => __( 'The resource hint could not be saved.', 'resource-hints' ) ),
				500
			);
		}

		$hint['id'] = $wpdb->insert_id;

		wp_send_json_success( $hint );
	}

	/**
	 * Sends a 400 JSON error with a message for the admin form, and stops.
	 *
	 * @since 1.1.0
	 * @param string $message The message to show.
	 */
	private function send_validation_error( $message ) {
		wp_send_json_error( array( 'message' => $message ), 400 );
	}

	/**
	 * Switches one hint on or off.
	 *
	 * Handles the resource_hints_toggle AJAX action.
	 *
	 * @since 1.1.0
	 */
	public function resource_hints_toggle() {

		check_ajax_referer( 'resource_hints_form', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to change resource hints.', 'resource-hints' ) ),
				403
			);
		}

		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$status = ! empty( $_POST['status'] ) ? 1 : 0;

		if ( ! $id ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid resource hint.', 'resource-hints' ) ),
				400
			);
		}

		global $wpdb;
		$updated = $wpdb->update(
			$wpdb->prefix . 'resource_hints_table',
			array( 'status' => $status ),
			array( 'id' => $id ),
			array( '%d' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			wp_send_json_error(
				array( 'message' => __( 'The resource hint could not be updated.', 'resource-hints' ) ),
				500
			);
		}

		wp_send_json_success(
			array(
				'id'     => $id,
				'status' => $status,
			)
		);
	}

	function resource_hints_callback(){

		$datalink = admin_url('admin-ajax.php');
		
	?>

		<div class="wrap">

			<form method="post" class="resource_hints_form" id="resource_hints_form_id" data-url="<?php echo esc_attr( $datalink);  ?>">
				<?php wp_nonce_field( 'resource_hints_form', 'resource_hints_nonce' ); ?>
				<div class="notice notice-error inline resource-hints-error" role="alert" hidden><p></p></div>

				<div class="form-row align-items-center">

					<section class="option_section">

						<div class="resource_hints_select">
							<select  id="rel" name="rel" class="resource_hints_selected">
								<option value="" selected> <?php _e( 'Rel' ); ?></option>
								<option value="dns-prefetch"> <?php _e( 'dns-prefetch' ); ?></option>
								<option value="preconnect"> <?php _e( 'preconnect' ); ?></option>
								<option value="prefetch"> <?php _e( 'prefetch' ); ?></option>
								<option value="prerender"><?php _e( 'prerender' ); ?></option>
							</select>
						</div>

						<div class="resource_hints_select" id="as">
							<select name="as" class="resource_hints_selected">
								<option value="" selected><?php _e( 'As' ); ?> </option>
								<option value="style"> <?php _e( 'style' ); ?></option>
								<option value="script"> <?php _e( 'script' ); ?> </option>
								<option value="image"> <?php _e( 'image' ); ?> </option>
							</select>
						</div>

						<div  class="resource_hints_select" id="crossorigin" >
							<select name="crossorigin"  class="resource_hints_selected">
								<option value="" selected><?php _e( 'Crossorigin' ); ?></option>
								<option value="anonymous">anonymous</option>
								<option value="use-credentials">use-credentials</option>
							</select>
						</div>
						
					</section>    

					<section class="input_section">
						<div class="col-auto"  style="width: 50%;">
							<input type="text" class="resource_hints_form_input"" name="href" id="href" placeholder="Enter The Link">
						</div>

						<div class="col-auto">
							<input type="submit" class="resource_hints_form_submit" name="submit" value="Submit">
						</div>
					</section>
				
					<div class="resource-hints-table-section">

						<table class="resource-hints-table">
							<thead class="resource-hints-table-head">
								<tr>
									<th scope="col"><?php _e( 'Status' ); ?></th>                         
									<th scope="col"><?php _e( 'Rel' ); ?></th>
									<th scope="col"><?php _e( 'As' ); ?></th>
									<th scope="col"><?php _e( 'Crossorigin' ); ?></th>
									<th scope="col"><?php _e( 'Href' ); ?></th>
									<th scope="col"><?php _e( 'Date' ); ?></th>
								</tr>
							</thead>
							<tbody class="resource-hints-table-body" id="table_data">

								<?php  
									global $wpdb;     
									$table_name = $wpdb->prefix . 'resource_hints_table';      
									$result = $wpdb->get_results("SELECT * FROM $table_name ");               
									foreach( $result as $value ){
										$id = $value->id;                            
										$rel = $value->rel;
										$as = $value->as;
										$crossorigin = $value->crossorigin;
										$href = $value->href;
										$date = $value->date;                                                                
										$status = $value->status; 
																							
								?>
								<tr>     
									<td>
										
										<label class="resource-hints-switch">
											<input type="checkbox" class="checkbox" name="checkbox"
											value="<?php echo esc_attr( $id ); ?>"
											<?php echo ( isset( $status ) && ( 1 == $status ) ) ? ' checked="checked"' : ''; ?>>
											<div class="resource-hints-slider"></div>
										</label>    
									</td>                                        
									<td><?php echo esc_html( $rel ); ?></td>
									<td><?php echo esc_html( $as ); ?></td>
									<td><?php echo esc_html( $crossorigin ); ?></td>
									<td><?php echo esc_html( $href ); ?></td>
									<td><?php echo esc_html( $date ); ?></td>
								</tr>
								<?php } ?>                   
							</tbody>
						</table>
					</div>
				</div>

				<input type="hidden" name="action" value="resource_hints_form">
			</form>

		</div>										 

	<?php
	}

}
