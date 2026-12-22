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

// Exit if this file is loaded directly, outside WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin-specific functionality of the plugin.
 *
 * Adds the plugin screen, and handles its AJAX actions.
 *
 * @package    Resource_Hints
 * @subpackage Resource_Hints/admin
 * @author     Mukesh Panchal <mukeshpanchal27@gmail.com>
 */
class Resource_Hints_Admin {

	/**
	 * Slug of the plugin screen, in the page query argument of its URL.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const PAGE_SLUG = 'resource_hints';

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
	 * @param      string $plugin_name       The name of this plugin.
	 * @param      string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Hook suffix of the plugin screen, set when the menu page is added.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $page_hook    The hook suffix.
	 */
	private $page_hook = '';

	/**
	 * Returns the suffix of the admin asset files to load.
	 *
	 * The minified files load by default. With SCRIPT_DEBUG on, the readable source files load.
	 *
	 * @since 1.0.0
	 * @return string '.min', or an empty string when SCRIPT_DEBUG is on.
	 */
	public static function get_asset_suffix() {
		return defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
	}

	/**
	 * Registers the stylesheet for the plugin screen.
	 *
	 * @since    1.0.0
	 * @param    string $hook_suffix    The hook suffix of the current admin screen.
	 */
	public function enqueue_styles( $hook_suffix ) {
		if ( $hook_suffix !== $this->page_hook ) {
			return;
		}

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/resource-hints-admin' . self::get_asset_suffix() . '.css', array(), $this->version, 'all' );
	}

	/**
	 * Registers the JavaScript for the plugin screen.
	 *
	 * @since    1.0.0
	 * @param    string $hook_suffix    The hook suffix of the current admin screen.
	 */
	public function enqueue_scripts( $hook_suffix ) {
		if ( $hook_suffix !== $this->page_hook ) {
			return;
		}

		wp_enqueue_script(
			$this->plugin_name,
			plugin_dir_url( __FILE__ ) . 'js/resource-hints-admin' . self::get_asset_suffix() . '.js',
			array( 'wp-a11y' ),
			$this->version,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_localize_script(
			$this->plugin_name,
			'resourceHintsAdmin',
			array(
				'i18n'   => array(
					'confirmDelete' => __( 'Delete this resource hint?', 'resource-hints' ),
					'deleteFailed'  => __( 'The resource hint could not be deleted.', 'resource-hints' ),
					'saveFailed'    => __( 'The resource hint could not be saved.', 'resource-hints' ),
					'turnOn'        => __( 'Turn on', 'resource-hints' ),
					'turnOff'       => __( 'Turn off', 'resource-hints' ),
					'active'        => __( 'Active', 'resource-hints' ),
					'inactive'      => __( 'Inactive', 'resource-hints' ),
					'toggleFailed'  => __( 'The resource hint could not be changed.', 'resource-hints' ),
					'added'         => __( 'Resource hint added.', 'resource-hints' ),
					'turnedOn'      => __( 'Resource hint turned on.', 'resource-hints' ),
					'turnedOff'     => __( 'Resource hint turned off.', 'resource-hints' ),
					'deleted'       => __( 'Resource hint deleted.', 'resource-hints' ),
					'scanning'      => __( 'Scanning the front page…', 'resource-hints' ),
					/* translators: %s: Date and time of the scan. */
					'scannedAt'     => __( 'Results from the scan at %s.', 'resource-hints' ),
					'noSuggestions' => __( 'No other origins need a preconnect hint.', 'resource-hints' ),
					'scanFailed'    => __( 'The front page could not be scanned.', 'resource-hints' ),
					'addPreconnect' => __( 'Add as preconnect', 'resource-hints' ),
				),
				'loadOn' => $this->get_load_on_labels(),
				'labels' => $this->get_row_action_labels(),
			)
		);
	}

	/**
	 * Adds the plugin screen to the Settings menu.
	 *
	 * The plugin has one screen, so it uses a submenu instead of its own top-level menu.
	 *
	 * @since 1.0.0
	 */
	public function add_settings_page() {
		$this->page_hook = add_options_page(
			__( 'Resource Hints', 'resource-hints' ),
			__( 'Resource Hints', 'resource-hints' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'resource_hints_callback' )
		);
	}

	/**
	 * Returns the URL of the plugin screen.
	 *
	 * @since 1.0.0
	 * @return string The URL.
	 */
	public static function get_page_url() {
		return admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * Adds a Settings link to the plugin's row on the Plugins screen.
	 *
	 * @since 1.0.0
	 * @param string[] $links The plugin action links.
	 * @return string[] The links, with the Settings link first.
	 */
	public function add_action_links( $links ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$settings = '<a href="' . esc_url( self::get_page_url() ) . '">' . esc_html__( 'Settings', 'resource-hints' ) . '</a>';

		return array_merge( array( 'settings' => $settings ), $links );
	}


	/**
	 * Hint types the admin form accepts.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	const ALLOWED_RELS = array( 'dns-prefetch', 'preconnect', 'prefetch', 'preload' );

	/**
	 * Values the admin form accepts for the as attribute of a prefetch hint.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	const ALLOWED_AS = array( 'style', 'script', 'image' );

	/**
	 * Values the admin form accepts for the as attribute of a preload hint.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	const ALLOWED_PRELOAD_AS = array( 'font', 'image', 'script', 'style', 'fetch' );

	/**
	 * Values the admin form accepts for the crossorigin attribute.
	 *
	 * An empty string means the attribute is not printed.
	 *
	 * @since 1.0.0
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
		$href        = isset( $_POST['href'] ) ? esc_url_raw( sanitize_text_field( wp_unslash( $_POST['href'] ) ), array( 'http', 'https' ) ) : '';
		$type        = isset( $_POST['type'] ) ? strtolower( sanitize_text_field( wp_unslash( $_POST['type'] ) ) ) : '';
		$media       = isset( $_POST['media'] ) ? sanitize_text_field( wp_unslash( $_POST['media'] ) ) : '';
		$load_on     = isset( $_POST['load_on'] ) && '' !== $_POST['load_on'] ? sanitize_key( wp_unslash( $_POST['load_on'] ) ) : 'all';

		if ( ! in_array( $rel, self::ALLOWED_RELS, true ) ) {
			$this->send_validation_error( __( 'Choose a hint type.', 'resource-hints' ) );
		}

		if ( '' === $href ) {
			$this->send_validation_error( __( 'Enter a full URL that starts with http:// or https://.', 'resource-hints' ) );
		}

		// Only prefetch and preload hints use the as attribute. Preload requires it.
		if ( 'preload' === $rel ) {
			if ( ! in_array( $as, self::ALLOWED_PRELOAD_AS, true ) ) {
				$this->send_validation_error( __( 'A preload hint needs an "as" value: font, image, script, style or fetch.', 'resource-hints' ) );
			}
		} elseif ( 'prefetch' !== $rel ) {
			$as = '';
		} elseif ( '' !== $as && ! in_array( $as, self::ALLOWED_AS, true ) ) {
			$this->send_validation_error( __( 'Choose a valid "as" value.', 'resource-hints' ) );
		}

		// Only preconnect, prefetch and preload hints use the crossorigin attribute.
		if ( ! in_array( $rel, array( 'preconnect', 'prefetch', 'preload' ), true ) ) {
			$crossorigin = '';
		} elseif ( ! in_array( $crossorigin, self::ALLOWED_CROSSORIGIN, true ) ) {
			$this->send_validation_error( __( 'Choose a valid crossorigin value.', 'resource-hints' ) );
		}

		// Browsers fetch fonts in CORS mode, so a font preload without crossorigin is never used.
		if ( 'preload' === $rel && 'font' === $as && '' === $crossorigin ) {
			$crossorigin = 'anonymous';
		}

		// Only preload hints use the type and media attributes.
		if ( 'preload' !== $rel ) {
			$type  = '';
			$media = '';
		} elseif ( '' !== $type && ! preg_match( '#^[a-z0-9.+-]+/[a-z0-9.+-]+$#', $type ) ) {
			$this->send_validation_error( __( 'Enter a valid MIME type, such as font/woff2, or leave it empty.', 'resource-hints' ) );
		}

		if ( ! in_array( $load_on, Resource_Hints_Repository::LOAD_ON, true ) ) {
			$this->send_validation_error( __( 'Choose where the hint loads.', 'resource-hints' ) );
		}

		$hint = Resource_Hints_Repository::add(
			array(
				'rel'         => $rel,
				'as'          => $as,
				'crossorigin' => $crossorigin,
				'href'        => $href,
				'type'        => $type,
				'media'       => $media,
				'load_on'     => $load_on,
			)
		);

		if ( false === $hint ) {
			wp_send_json_error(
				array( 'message' => __( 'The resource hint could not be saved.', 'resource-hints' ) ),
				500
			);
		}

		wp_send_json_success( $hint );
	}

	/**
	 * Sends a 400 JSON error with a message for the admin form, and stops.
	 *
	 * @since 1.0.0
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
	 * @since 1.0.0
	 */
	public function resource_hints_toggle() {

		check_ajax_referer( 'resource_hints_form', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to change resource hints.', 'resource-hints' ) ),
				403
			);
		}

		$id      = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$enabled = ! empty( $_POST['status'] );

		if ( '' === $id || null === Resource_Hints_Repository::get( $id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid resource hint.', 'resource-hints' ) ),
				400
			);
		}

		$hint = Resource_Hints_Repository::update( $id, array( 'enabled' => $enabled ) );

		if ( false === $hint ) {
			wp_send_json_error(
				array( 'message' => __( 'The resource hint could not be updated.', 'resource-hints' ) ),
				500
			);
		}

		wp_send_json_success( $hint );
	}

	/**
	 * Deletes one hint.
	 *
	 * Handles the resource_hints_delete AJAX action.
	 *
	 * @since 1.0.0
	 */
	public function resource_hints_delete() {

		check_ajax_referer( 'resource_hints_form', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to delete resource hints.', 'resource-hints' ) ),
				403
			);
		}

		$id = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';

		if ( '' === $id || null === Resource_Hints_Repository::get( $id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid resource hint.', 'resource-hints' ) ),
				400
			);
		}

		if ( ! Resource_Hints_Repository::delete( $id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'The resource hint could not be deleted.', 'resource-hints' ) ),
				500
			);
		}

		wp_send_json_success( array( 'id' => $id ) );
	}

	/**
	 * Scans the front page and returns preconnect suggestions.
	 *
	 * Handles the resource_hints_scan AJAX action.
	 *
	 * @since 1.0.0
	 */
	public function resource_hints_scan() {

		check_ajax_referer( 'resource_hints_form', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to scan the front page.', 'resource-hints' ) ),
				403
			);
		}

		$scan = Resource_Hints_Scanner::scan( ! empty( $_POST['refresh'] ) );

		if ( is_wp_error( $scan ) ) {
			wp_send_json_error(
				array(
					/* translators: %s: Error message. */
					'message' => sprintf( __( 'The front page could not be scanned: %s', 'resource-hints' ), $scan->get_error_message() ),
				),
				502
			);
		}

		wp_send_json_success(
			array(
				'scanned_at'  => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $scan['scanned_at'] ),
				'suggestions' => Resource_Hints_Scanner::get_suggestions( $scan ),
			)
		);
	}

	/**
	 * Prints the section that suggests preconnect hints.
	 *
	 * @since 1.0.0
	 */
	private function print_scanner_section() {
		?>
		<h2 id="resource-hints-suggestions"><?php esc_html_e( 'Suggested preconnect hints', 'resource-hints' ); ?></h2>
		<p><?php esc_html_e( 'Scan the front page to find the other sites it loads scripts, styles, fonts and images from. A preconnect hint for the most important of them can make the page load faster. Origins that already have a preconnect or dns-prefetch hint are not listed.', 'resource-hints' ); ?></p>
		<p>
			<button type="button" class="button" id="resource-hints-scan"><?php esc_html_e( 'Scan front page', 'resource-hints' ); ?></button>
			<button type="button" class="button-link" id="resource-hints-rescan" hidden><?php esc_html_e( 'Scan again', 'resource-hints' ); ?></button>
		</p>
		<div class="notice notice-error inline" id="resource-hints-scan-error" role="alert" hidden><p></p></div>
		<p id="resource-hints-scan-status" aria-live="polite"></p>
		<table class="widefat striped" id="resource-hints-suggestions-table" hidden>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Origin', 'resource-hints' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Loads', 'resource-hints' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'resource-hints' ); ?></span></th>
				</tr>
			</thead>
			<tbody></tbody>
		</table>
		<?php
	}

	/**
	 * Returns the labels of the page types a hint can load on.
	 *
	 * @since 1.0.0
	 * @return string[] Labels, keyed by the values in Resource_Hints_Repository::LOAD_ON.
	 */
	private function get_load_on_labels() {
		return array(
			'all'        => __( 'All pages', 'resource-hints' ),
			'front_page' => __( 'Front page', 'resource-hints' ),
			'single'     => __( 'Single posts', 'resource-hints' ),
			'page'       => __( 'Pages', 'resource-hints' ),
			'archive'    => __( 'Archives and the blog page', 'resource-hints' ),
		);
	}

	/**
	 * Most preconnect hints a page should get. Lighthouse warns above this number.
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const MAX_PRECONNECTS = 4;

	/**
	 * Prints a warning when a page gets more preconnect hints than MAX_PRECONNECTS.
	 *
	 * @since 1.0.0
	 */
	private function print_preconnect_warning() {
		$count = Resource_Hints_Repository::max_preconnects_per_page();

		if ( $count <= self::MAX_PRECONNECTS ) {
			return;
		}
		?>
		<div class="notice notice-warning inline resource-hints-preconnect-warning">
			<p>
				<?php
				printf(
					/* translators: 1: Number of preconnect hints. 2: Recommended maximum. */
					esc_html__( 'Some pages get %1$d preconnect hints. Each preconnect opens a connection early, and too many of them slow down the important ones. Keep %2$d or fewer for each page.', 'resource-hints' ),
					(int) $count,
					(int) self::MAX_PRECONNECTS
				);
				?>
			</p>
			<p><?php esc_html_e( 'Switch less important origins to dns-prefetch, which costs much less, or load them only on the page type that needs them.', 'resource-hints' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Prints the Speculative Loading settings section.
	 *
	 * @since 1.0.0
	 */
	private function print_speculation_section() {
		?>
		<h2 id="resource-hints-speculative-loading"><?php esc_html_e( 'Speculative Loading', 'resource-hints' ); ?></h2>
		<?php
		if ( Resource_Hints_Speculation::is_standalone_plugin_active() ) {
			?>
			<div class="notice notice-info inline">
				<p>
					<?php
					printf(
						/* translators: %s: Link to the Reading settings screen. */
						esc_html__( 'The Speculative Loading plugin is active. Change its settings on the %s screen.', 'resource-hints' ),
						'<a href="' . esc_url( admin_url( 'options-reading.php' ) ) . '">' . esc_html__( 'Reading settings', 'resource-hints' ) . '</a>'
					);
					?>
				</p>
			</div>
			<?php
			return;
		}

		$settings = Resource_Hints_Speculation::get_settings();

		$modes = array(
			'default'   => __( 'WordPress default', 'resource-hints' ),
			'prefetch'  => __( 'Prefetch', 'resource-hints' ),
			'prerender' => __( 'Prerender', 'resource-hints' ),
			'disabled'  => __( 'Off', 'resource-hints' ),
		);

		$eagerness = array(
			'default'      => __( 'WordPress default', 'resource-hints' ),
			'conservative' => __( 'Conservative (when the user clicks or taps a link)', 'resource-hints' ),
			'moderate'     => __( 'Moderate (also when the user hovers over a link)', 'resource-hints' ),
			'eager'        => __( 'Eager (as soon as possible)', 'resource-hints' ),
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message after a redirect.
		if ( isset( $_GET['resource-hints-updated'] ) ) {
			?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Speculative Loading settings saved.', 'resource-hints' ); ?></p></div>
			<?php
		}
		?>
		<p>
			<?php esc_html_e( 'WordPress loads the next page in the background when a visitor is likely to open it. Prefetch downloads the page. Prerender also renders it, which is faster but uses more resources. WordPress always turns speculative loading off for logged-in users and for sites without pretty permalinks.', 'resource-hints' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="resource_hints_speculation">
			<?php wp_nonce_field( 'resource_hints_speculation' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="resource-hints-speculation-mode"><?php esc_html_e( 'Mode', 'resource-hints' ); ?></label></th>
					<td>
						<select id="resource-hints-speculation-mode" name="mode">
							<?php foreach ( $modes as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['mode'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="resource-hints-speculation-eagerness"><?php esc_html_e( 'Eagerness', 'resource-hints' ); ?></label></th>
					<td>
						<select id="resource-hints-speculation-eagerness" name="eagerness">
							<?php foreach ( $eagerness as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['eagerness'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="resource-hints-speculation-exclude"><?php esc_html_e( 'Never load these paths', 'resource-hints' ); ?></label></th>
					<td>
						<textarea id="resource-hints-speculation-exclude" name="exclude_paths" rows="5" cols="50" class="code" aria-describedby="resource-hints-speculation-exclude-description"><?php echo esc_textarea( implode( "\n", $settings['exclude_paths'] ) ); ?></textarea>
						<p class="description" id="resource-hints-speculation-exclude-description">
							<?php esc_html_e( 'One path per line. Each path must start with a slash. Use * as a wildcard, for example /cart/* or /my-account/*. WordPress already never loads admin, login and file URLs this way.', 'resource-hints' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save Speculative Loading settings', 'resource-hints' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Saves the Speculative Loading settings.
	 *
	 * Handles the resource_hints_speculation admin-post action.
	 *
	 * @since 1.0.0
	 */
	public function save_speculation_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'resource-hints' ), 403 );
		}

		check_admin_referer( 'resource_hints_speculation' );

		Resource_Hints_Speculation::save_settings(
			array(
				'mode'          => isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'default',
				'eagerness'     => isset( $_POST['eagerness'] ) ? sanitize_key( wp_unslash( $_POST['eagerness'] ) ) : 'default',
				// Resource_Hints_Speculation::sanitize_paths() cleans each line.
				'exclude_paths' => isset( $_POST['exclude_paths'] ) ? sanitize_textarea_field( wp_unslash( $_POST['exclude_paths'] ) ) : '',
			)
		);

		wp_safe_redirect( add_query_arg( 'resource-hints-updated', '1', self::get_page_url() ) . '#resource-hints-speculative-loading' );
		exit;
	}

	/**
	 * Returns the attributes of a hint that apply on top of rel and href.
	 *
	 * @since 1.0.0
	 * @param array $hint The hint.
	 * @return string[] Values such as as="font", keyed by attribute name.
	 */
	private function get_hint_details( array $hint ) {
		$details = array();

		foreach ( array( 'as', 'crossorigin', 'type', 'media' ) as $key ) {
			if ( isset( $hint[ $key ] ) && '' !== $hint[ $key ] ) {
				$details[ $key ] = $key . '="' . $hint[ $key ] . '"';
			}
		}

		return $details;
	}

	/**
	 * Returns the accessible names of the row action buttons.
	 *
	 * Each name says which hint the button acts on, because every row has the same button text.
	 * The JavaScript gets the same strings for the rows that it adds.
	 *
	 * @since 1.0.0
	 * @return string[] Names with a %s placeholder for the hint URL, keyed by action.
	 */
	private function get_row_action_labels() {
		return array(
			/* translators: %s: URL of the resource hint. */
			'turnOn'        => __( 'Turn on %s', 'resource-hints' ),
			/* translators: %s: URL of the resource hint. */
			'turnOff'       => __( 'Turn off %s', 'resource-hints' ),
			/* translators: %s: URL of the resource hint. */
			'delete'        => __( 'Delete %s', 'resource-hints' ),
			/* translators: %s: Origin, such as https://fonts.gstatic.com. */
			'addPreconnect' => __( 'Add a preconnect hint for %s', 'resource-hints' ),
		);
	}

	/**
	 * Prints one row of the hints table.
	 *
	 * The screen also prints an empty row in a template element. The JavaScript clones it
	 * for hints that it adds, and fills the elements that have a data-field attribute.
	 *
	 * @since 1.0.0
	 * @param array $hint The hint. Empty for the template row.
	 */
	private function print_hint_row( array $hint ) {
		$hint = wp_parse_args(
			$hint,
			array(
				'id'      => '',
				'rel'     => '',
				'href'    => '',
				'load_on' => 'all',
				'enabled' => true,
				'created' => '',
			)
		);

		$labels      = $this->get_load_on_labels();
		$labels_aria = $this->get_row_action_labels();
		$enabled     = (bool) $hint['enabled'];
		?>
		<tr class="<?php echo esc_attr( $enabled ? 'active' : 'inactive' ); ?>" data-id="<?php echo esc_attr( $hint['id'] ); ?>">
			<td class="column-href column-primary">
				<strong data-field="href"><?php echo esc_html( $hint['href'] ); ?></strong>
				<div class="row-actions">
					<span class="toggle">
						<button type="button" class="button-link resource-hints-toggle" data-id="<?php echo esc_attr( $hint['id'] ); ?>" data-enabled="<?php echo $enabled ? '1' : '0'; ?>" aria-label="<?php echo esc_attr( sprintf( $enabled ? $labels_aria['turnOff'] : $labels_aria['turnOn'], $hint['href'] ) ); ?>"><?php echo $enabled ? esc_html__( 'Turn off', 'resource-hints' ) : esc_html__( 'Turn on', 'resource-hints' ); ?></button> |
					</span>
					<span class="delete">
						<button type="button" class="button-link button-link-delete resource-hints-delete" data-id="<?php echo esc_attr( $hint['id'] ); ?>" aria-label="<?php echo esc_attr( sprintf( $labels_aria['delete'], $hint['href'] ) ); ?>"><?php esc_html_e( 'Delete', 'resource-hints' ); ?></button>
					</span>
				</div>
				<button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e( 'Show more details', 'resource-hints' ); ?></span></button>
			</td>
			<td class="column-rel" data-colname="<?php esc_attr_e( 'Type', 'resource-hints' ); ?>">
				<span data-field="rel"><?php echo esc_html( $hint['rel'] ); ?></span>
			</td>
			<td class="column-details" data-colname="<?php esc_attr_e( 'Attributes', 'resource-hints' ); ?>" data-field="details">
				<?php foreach ( $this->get_hint_details( $hint ) as $detail ) : ?>
					<code><?php echo esc_html( $detail ); ?></code>
				<?php endforeach; ?>
			</td>
			<td class="column-load-on" data-colname="<?php esc_attr_e( 'Load on', 'resource-hints' ); ?>" data-field="load_on"><?php echo esc_html( isset( $labels[ $hint['load_on'] ] ) ? $labels[ $hint['load_on'] ] : $hint['load_on'] ); ?></td>
			<td class="column-status" data-colname="<?php esc_attr_e( 'Status', 'resource-hints' ); ?>" data-field="status"><?php echo $enabled ? esc_html__( 'Active', 'resource-hints' ) : esc_html__( 'Inactive', 'resource-hints' ); ?></td>
			<td class="column-created" data-colname="<?php esc_attr_e( 'Added', 'resource-hints' ); ?>" data-field="created"><?php echo esc_html( $hint['created'] ); ?></td>
		</tr>
		<?php
	}

	/**
	 * Prints the plugin screen.
	 *
	 * @since 1.0.0
	 */
	public function resource_hints_callback() {
		// Newest first, which matches where the JavaScript adds new hints.
		$hints = array_reverse( Resource_Hints_Repository::all() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Resource Hints', 'resource-hints' ); ?></h1>

			<?php $this->print_preconnect_warning(); ?>

			<h2><?php esc_html_e( 'Add a hint', 'resource-hints' ); ?></h2>

			<form method="post" id="resource_hints_form_id" data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
				<?php wp_nonce_field( 'resource_hints_form', 'resource_hints_nonce' ); ?>
				<div class="notice notice-error inline resource-hints-error" role="alert" hidden><p></p></div>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="rel"><?php esc_html_e( 'Hint type', 'resource-hints' ); ?></label></th>
						<td>
							<select id="rel" name="rel" required>
								<option value=""><?php esc_html_e( 'Choose a hint type', 'resource-hints' ); ?></option>
								<option value="dns-prefetch">dns-prefetch</option>
								<option value="preconnect">preconnect</option>
								<option value="prefetch">prefetch</option>
								<option value="preload">preload</option>
							</select>
							<p class="description"><?php esc_html_e( 'dns-prefetch and preconnect set up a connection to another site early. prefetch downloads a file that the next page will probably need. preload downloads a file that this page needs soon.', 'resource-hints' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="href"><?php esc_html_e( 'URL', 'resource-hints' ); ?></label></th>
						<td>
							<input type="url" id="href" name="href" class="regular-text code" placeholder="https://example.com" required>
							<p class="description"><?php esc_html_e( 'For dns-prefetch and preconnect, enter the origin only, such as https://fonts.gstatic.com.', 'resource-hints' ); ?></p>
						</td>
					</tr>
					<tr id="as">
						<th scope="row"><label for="resource-hints-as"><?php esc_html_e( 'Resource type (as)', 'resource-hints' ); ?></label></th>
						<td>
							<select id="resource-hints-as" name="as">
								<option value=""><?php esc_html_e( 'None', 'resource-hints' ); ?></option>
								<option value="style">style</option>
								<option value="script">script</option>
								<option value="image">image</option>
								<option value="font" data-preload-only="1">font</option>
								<option value="fetch" data-preload-only="1">fetch</option>
							</select>
							<p class="description"><?php esc_html_e( 'A preload hint needs this value.', 'resource-hints' ); ?></p>
						</td>
					</tr>
					<tr id="crossorigin">
						<th scope="row"><label for="resource-hints-crossorigin"><?php esc_html_e( 'Cross-origin mode', 'resource-hints' ); ?></label></th>
						<td>
							<select id="resource-hints-crossorigin" name="crossorigin">
								<option value=""><?php esc_html_e( 'None', 'resource-hints' ); ?></option>
								<option value="anonymous">anonymous</option>
								<option value="use-credentials">use-credentials</option>
							</select>
							<p class="description"><?php esc_html_e( 'Choose anonymous for fonts and other files that load in CORS mode. Font preloads get it automatically.', 'resource-hints' ); ?></p>
						</td>
					</tr>
					<tbody id="preload-fields">
						<tr>
							<th scope="row"><label for="resource-hints-type"><?php esc_html_e( 'MIME type', 'resource-hints' ); ?></label></th>
							<td>
								<input type="text" id="resource-hints-type" name="type" class="regular-text code" placeholder="font/woff2">
								<p class="description"><?php esc_html_e( 'Optional. Browsers skip the preload when they do not support this type.', 'resource-hints' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="resource-hints-media"><?php esc_html_e( 'Media query', 'resource-hints' ); ?></label></th>
							<td>
								<input type="text" id="resource-hints-media" name="media" class="regular-text code" placeholder="(min-width: 600px)">
								<p class="description"><?php esc_html_e( 'Optional. The browser preloads the file only when the media query matches.', 'resource-hints' ); ?></p>
							</td>
						</tr>
					</tbody>
					<tr>
						<th scope="row"><label for="resource-hints-load-on"><?php esc_html_e( 'Load on', 'resource-hints' ); ?></label></th>
						<td>
							<select id="resource-hints-load-on" name="load_on">
								<?php foreach ( $this->get_load_on_labels() as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>

				<p class="submit">
					<input type="submit" class="button button-primary resource_hints_form_submit" value="<?php esc_attr_e( 'Add hint', 'resource-hints' ); ?>">
				</p>
			</form>

			<h2 id="resource-hints-list-heading" tabindex="-1"><?php esc_html_e( 'Hints', 'resource-hints' ); ?></h2>

			<table class="wp-list-table widefat fixed striped resource-hints-table">
				<thead>
					<tr>
						<th scope="col" class="column-href column-primary"><?php esc_html_e( 'URL', 'resource-hints' ); ?></th>
						<th scope="col" class="column-rel"><?php esc_html_e( 'Type', 'resource-hints' ); ?></th>
						<th scope="col" class="column-details"><?php esc_html_e( 'Attributes', 'resource-hints' ); ?></th>
						<th scope="col" class="column-load-on"><?php esc_html_e( 'Load on', 'resource-hints' ); ?></th>
						<th scope="col" class="column-status"><?php esc_html_e( 'Status', 'resource-hints' ); ?></th>
						<th scope="col" class="column-created"><?php esc_html_e( 'Added', 'resource-hints' ); ?></th>
					</tr>
				</thead>
				<tbody id="table_data">
					<?php
					foreach ( $hints as $hint ) {
						$this->print_hint_row( $hint );
					}
					?>
					<tr class="no-items"<?php echo $hints ? ' hidden' : ''; ?>>
						<td colspan="6"><?php esc_html_e( 'No hints yet. Add one with the form above.', 'resource-hints' ); ?></td>
					</tr>
				</tbody>
			</table>

			<template id="resource-hints-row-template">
				<?php $this->print_hint_row( array() ); ?>
			</template>

			<?php $this->print_scanner_section(); ?>

			<?php $this->print_speculation_section(); ?>
		</div>
		<?php
	}
}
