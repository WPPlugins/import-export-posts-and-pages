<?php
/**
 * Setup Wizard main class for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! defined( 'WPS_CENTRAL_OAUTH_URL' ) ) {
	define( 'WPS_CENTRAL_OAUTH_URL', 'https://api.wpsyncsheets.com/server-relay/oauth.php' );
}
if ( ! defined( 'WPS_CENTRAL_OAUTH_CALLBACK' ) ) {
	define( 'WPS_CENTRAL_OAUTH_CALLBACK', 'https://api.wpsyncsheets.com/server-relay/callback.php' );
}

class IEPAP_CORE_Setup_Wizard {

	/**
	 * Instance of this class.
	 *
	 * @var IEPAP_CORE_Setup_Wizard
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Define which steps this plugin uses dynamically.
	 *
	 * @return array
	 */
	public static function get_wizard_steps() {
		return apply_filters( 'iepap_core_wizard_steps', array(
			'api'       => array(
				'title' => esc_html__( 'API Integration', 'import-export-posts-and-pages' ),
				'view'  => 'step-api.php',
			),
			'database'  => array(
				'title' => esc_html__( 'Spreadsheet Setup', 'import-export-posts-and-pages' ),
				'view'  => 'step-database.php',
			),
			'post-type' => array(
				'title' => esc_html__( 'Post Type Sync', 'import-export-posts-and-pages' ),
				'view'  => 'step-post-type.php',
			),
			'mapping'   => array(
				'title' => esc_html__( 'Field Mapping', 'import-export-posts-and-pages' ),
				'view'  => 'step-mapping.php',
			),
			'settings'  => array(
				'title' => esc_html__( 'Settings', 'import-export-posts-and-pages' ),
				'view'  => 'step-settings.php',
			),
			'testing'   => array(
				'title' => esc_html__( 'Testing', 'import-export-posts-and-pages' ),
				'view'  => 'step-testing.php',
			),
			'complete'  => array(
				'title' => esc_html__( 'Complete', 'import-export-posts-and-pages' ),
				'view'  => 'step-complete.php',
			),
		) );
	}

	/**
	 * Get the next step dynamically.
	 *
	 * @param string $current_step Current step key.
	 * @return string
	 */
	public static function get_next_step( $current_step ) {
		$keys = array_keys( self::get_wizard_steps() );
		$pos  = array_search( $current_step, $keys, true );
		return ( false !== $pos && isset( $keys[ $pos + 1 ] ) ) ? $keys[ $pos + 1 ] : 'complete';
	}

	/**
	 * Get the previous step dynamically.
	 *
	 * @param string $current_step Current step key.
	 * @return string|false
	 */
	public static function get_prev_step( $current_step ) {
		$keys = array_keys( self::get_wizard_steps() );
		$pos  = array_search( $current_step, $keys, true );
		return ( false !== $pos && isset( $keys[ $pos - 1 ] ) ) ? $keys[ $pos - 1 ] : false;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Include state manager.
		require_once plugin_dir_path( __FILE__ ) . 'class-iepap-core-setup-wizard-state.php';
		// Include AJAX handlers.
		require_once plugin_dir_path( __FILE__ ) . 'class-iepap-core-setup-wizard-ajax.php';

		add_action( 'admin_init', array( $this, 'maybe_init_wizard' ), 4 );
		add_action( 'admin_init', array( $this, 'handle_wizard_actions' ), 5 );
		add_action( 'admin_init', array( $this, 'handle_activation_redirect' ) );
		add_action( 'admin_init', array( $this, 'handle_oauth_callback' ), 9 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'in_admin_header', array( $this, 'suppress_external_admin_notices' ), 1 );
		add_filter( 'admin_body_class', array( $this, 'add_wizard_body_class' ) );
	}

	/**
	 * Automatically detect existing setup on admin_init.
	 * If existing setup exists, mark wizard completed and delete redirect transient.
	 */
	public function maybe_init_wizard() {
		if ( IEPAP_CORE_Setup_Wizard_State::is_in_progress() ) {
			return;
		}

		if ( IEPAP_CORE_Setup_Wizard_State::has_existing_setup() ) {
			delete_transient( 'iepap_core_setup_wizard_redirect' );
			$completed = get_option( IEPAP_CORE_Setup_Wizard_State::COMPLETED_OPTION, null );
			// Never auto-complete (which deletes the saved wizard state) while an admin is mid-wizard.
			if ( 1 !== (int) $completed && ! IEPAP_CORE_Setup_Wizard_State::is_any_user_in_progress() ) {
				IEPAP_CORE_Setup_Wizard_State::mark_completed();
			}
		}
	}

	/**
	 * Cached connection check result for the current request.
	 *
	 * @var bool|null
	 */
	private static $is_connected = null;

	/**
	 * Whether Google Sheets is connected (cached per request).
	 *
	 * @return bool
	 */
	public static function is_google_connected() {
		if ( null === self::$is_connected ) {
			try {
				self::$is_connected = (bool) IEPAP_Core_Plugin_Settings::iepap_core_google_api()->checkcredenatials();
			} catch ( \Throwable $e ) {
				self::$is_connected = false;
			}
		}
		return self::$is_connected;
	}

	/**
	 * Return a translated message when the prerequisites of a wizard step are not met.
	 *
	 * Prerequisites: database requires a working connection, post-type requires a spreadsheet,
	 * mapping and every later step require at least one configured sheet.
	 *
	 * @param string $step Step key.
	 * @return string Empty string when the step can be used.
	 */
	public static function get_step_prerequisite_error( $step ) {
		$keys = array_keys( self::get_wizard_steps() );
		$pos  = array_search( $step, $keys, true );
		if ( false === $pos ) {
			return '';
		}

		$database_pos  = array_search( 'database', $keys, true );
		$post_type_pos = array_search( 'post-type', $keys, true );
		$mapping_pos   = array_search( 'mapping', $keys, true );

		if ( false !== $database_pos && $pos >= $database_pos && ! self::is_google_connected() ) {
			return __( 'Google Sheets is not connected. Please complete the API Integration step first.', 'import-export-posts-and-pages' );
		}

		if ( false !== $post_type_pos && $pos >= $post_type_pos && '' === (string) IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_spreadsheet' ) ) {
			return __( 'No spreadsheet is configured. Please complete the Spreadsheet Setup step first.', 'import-export-posts-and-pages' );
		}

		if ( false !== $mapping_pos && $pos >= $mapping_pos ) {
			$sheets = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheets' );
			if ( ! is_array( $sheets ) || ! array_filter( $sheets ) ) {
				return __( 'No post types are selected. Please complete the Post Type Sync step first.', 'import-export-posts-and-pages' );
			}
		}

		return '';
	}

	/**
	 * Return the requested wizard step when its prerequisites are met, otherwise the first incomplete step.
	 *
	 * @param string $requested_step Requested step key.
	 * @return string
	 */
	public static function get_allowed_step( $requested_step ) {
		$keys           = array_keys( self::get_wizard_steps() );
		$requested_step = sanitize_key( (string) $requested_step );

		if ( ! in_array( $requested_step, $keys, true ) ) {
			$state          = IEPAP_CORE_Setup_Wizard_State::get_state();
			$requested_step = ( isset( $state['current_step'] ) && in_array( $state['current_step'], $keys, true ) ) ? $state['current_step'] : reset( $keys );
		}

		if ( '' === self::get_step_prerequisite_error( $requested_step ) ) {
			return $requested_step;
		}

		// First step whose next step is blocked (i.e. the first incomplete step).
		foreach ( $keys as $index => $key ) {
			if ( ! isset( $keys[ $index + 1 ] ) || '' !== self::get_step_prerequisite_error( $keys[ $index + 1 ] ) ) {
				return $key;
			}
		}

		return reset( $keys );
	}

	/**
	 * Early intercept for wizard exit/reset parameters.
	 */
	public function handle_wizard_actions() {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'wpsyncsheets-for-core' === $_GET['page'] ) {
			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

			// Requests without a valid nonce are ignored.
			if ( isset( $_GET['exit_wizard'] ) && wp_verify_nonce( $nonce, 'iepap_core_exit_wizard' ) ) {
				IEPAP_CORE_Setup_Wizard_State::mark_completed();
				wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-core' ) );
				exit;
			}

			if ( isset( $_GET['reset_wizard'] ) && wp_verify_nonce( $nonce, 'iepap_core_reset_wizard' ) ) {
				IEPAP_CORE_Setup_Wizard_State::reset();
				wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-core&wizard=1' ) );
				exit;
			}
		}
	}

	/**
	 * Handle redirect on activation.
	 */
	public function handle_activation_redirect() {
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Do not redirect while bulk activating plugins or in the network admin.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['activate-multi'] ) || is_network_admin() ) {
			delete_transient( 'iepap_core_setup_wizard_redirect' );
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'wpsyncsheets-core-cleaner' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		if ( IEPAP_CORE_Setup_Wizard_State::has_existing_setup() ) {
			delete_transient( 'iepap_core_setup_wizard_redirect' );
			return;
		}

		if ( get_transient( 'iepap_core_setup_wizard_redirect' ) ) {
			delete_transient( 'iepap_core_setup_wizard_redirect' );

			if ( ! IEPAP_CORE_Setup_Wizard_State::is_completed() ) {
				wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-core&wizard=1' ) );
				exit;
			}
		}
	}

	/**
	 * Intercept OAuth code callback if redirecting to main plugin page.
	 */
	public function handle_oauth_callback() {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['code'] ) && isset( $_GET['page'] ) && 'wpsyncsheets-for-core' === $_GET['page'] ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
			$google_api = IEPAP_Core_Plugin_Settings::iepap_core_google_api();

			// Raw state: base64 encoded JSON (direct mode) or JSON (manual mode). sanitize_text_field() keeps JSON quotes and braces.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$state_param = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';

			// Direct Mode Callback Verification
			$saved_state = get_transient( 'iepap_core_oauth_state' );
			$data = str_replace( array( '-', '_' ), array( '+', '/' ), $state_param );
			$mod4 = strlen( $data ) % 4;
			if ( $mod4 ) {
				$data .= substr( '====', $mod4 );
			}
			$decoded_state = json_decode( base64_decode( $data ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$incoming_secret = ( is_array( $decoded_state ) && isset( $decoded_state['state'] ) && is_string( $decoded_state['state'] ) ) ? $decoded_state['state'] : $state_param;

			if ( is_string( $saved_state ) && '' !== $saved_state && '' !== $incoming_secret && hash_equals( $saved_state, $incoming_secret ) ) {
				delete_transient( 'iepap_core_oauth_state' );

				$error = self::complete_direct_exchange( $code );
				if ( '' !== $error ) {
					self::redirect_connection_error( 'connection_failed', $error );
				}

				self::redirect_after_connection();
			}

			// Legacy/Manual Mode Callback: only accepted with the state token and nonce created when the auth URL was generated.
			if ( ! self::is_valid_manual_oauth_state( $state_param ) ) {
				// Do not change the mode, settings or tokens.
				self::redirect_connection_error( 'invalid_state' );
			}

			update_option( 'iepap_core_oauth_mode', 'manual' );

			$wpsslc_google_settings = $google_api->iepap_core_option( 'iepap_core_google_settings' );
			if ( ! is_array( $wpsslc_google_settings ) ) {
				$wpsslc_google_settings = array( '', '', '' );
			}
			$wpsslc_google_settings[2] = $code;
			$google_api->iepap_core_update_option( 'iepap_core_google_settings', $wpsslc_google_settings );

			// Clear access token to force fresh exchange
			$google_api->iepap_core_update_option( 'iepap_core_google_accessToken', '' );

			// Exchange token
			$result = $google_api->getClient( 1 );

			if ( is_string( $result ) && ! empty( $result ) ) {
				// Exchange error (known Google error codes get their own message).
				if ( in_array( $result, array( 'invalid_grant', 'access_denied' ), true ) ) {
					self::redirect_connection_error( $result );
				}
				self::redirect_connection_error( 'connection_failed', $result );
			}
			self::redirect_after_connection();
		}
	}

	/**
	 * Validate the state of a manual (own credentials) OAuth callback.
	 *
	 * @param string $raw_state Raw state parameter (JSON with token and nonce).
	 * @return bool
	 */
	public static function is_valid_manual_oauth_state( $raw_state ) {
		$state_data  = IEPAP_CORE_Google_API_Functions::iepap_core_parse_google_auth_state( $raw_state );
		$saved_state = IEPAP_CORE_Google_API_Functions::iepap_core_get_saved_google_auth_state();

		$is_valid = (
			! empty( $state_data['token'] ) &&
			! empty( $state_data['nonce'] ) &&
			is_string( $saved_state ) &&
			'' !== $saved_state &&
			hash_equals( $saved_state, (string) $state_data['token'] ) &&
			false !== wp_verify_nonce( $state_data['nonce'], 'iepap_core_google_auth' )
		);

		IEPAP_CORE_Google_API_Functions::iepap_core_delete_saved_google_auth_state();

		return $is_valid;
	}

	/**
	 * Whether the current Google connection attempt belongs to the setup wizard.
	 *
	 * @return bool
	 */
	private static function is_connection_from_wizard() {
		return (bool) get_transient( 'iepap_core_oauth_from_wizard' ) || ! IEPAP_CORE_Setup_Wizard_State::is_completed();
	}

	/**
	 * Transient key holding a connection error message for the current user.
	 *
	 * @return string
	 */
	private static function get_oauth_error_transient_key() {
		return 'iepap_core_oauth_error_' . get_current_user_id();
	}

	/**
	 * Redirect back to where the connection was started with a known error code.
	 *
	 * The from-wizard transient is kept so the user can retry.
	 *
	 * @param string $error_code Known error code.
	 * @param string $message    Optional plain-text message generated by this plugin (stored for 5 minutes).
	 */
	private static function redirect_connection_error( $error_code, $message = '' ) {
		if ( '' !== (string) $message ) {
			set_transient( self::get_oauth_error_transient_key(), sanitize_text_field( (string) $message ), 5 * MINUTE_IN_SECONDS );
			$error_code = 'connection_failed';
		}

		if ( self::is_connection_from_wizard() ) {
			$url = admin_url( 'admin.php?page=wpsyncsheets-for-core&step=api&wizard=1' );
		} else {
			$url = admin_url( 'admin.php?page=wpsyncsheets-for-core&tab=googleapi' );
		}

		wp_safe_redirect( add_query_arg( 'error', rawurlencode( sanitize_key( $error_code ) ), $url ) );
		exit;
	}

	/**
	 * Translated message for a Google connection error code (?error=).
	 *
	 * Only known codes produce specific messages; any other value shows a generic message.
	 * For 'connection_failed' the message stored by this plugin's own redirect is returned once.
	 *
	 * @param string $error_code Error code.
	 * @return string Plain text (escape on output).
	 */
	public static function get_connection_error_message( $error_code ) {
		$error_code = sanitize_key( (string) $error_code );
		switch ( $error_code ) {
			case '':
				return '';
			case 'access_denied':
				return __( 'The Google Sheets connection was cancelled. Click "Connect with Google" to try again.', 'import-export-posts-and-pages' );
			case 'invalid_grant':
				return __( 'The authorization code is invalid or has expired. Please try connecting again.', 'import-export-posts-and-pages' );
			case 'invalid_state':
				return __( 'The authorization request could not be validated. Please try connecting again.', 'import-export-posts-and-pages' );
			case 'connection_failed':
				$key     = self::get_oauth_error_transient_key();
				$message = get_transient( $key );
				if ( is_string( $message ) && '' !== $message ) {
					delete_transient( $key );
					return $message;
				}
				break;
		}
		return __( 'Could not connect to Google. Please try again.', 'import-export-posts-and-pages' );
	}

	/**
	 * Swap a One-Click exchange code for the connection and save it (the relay's action=exchange). Used by the
	 * return from Google and by the Live Preview, whose code arrives by polling (IEPAP_CORE_Live_Preview).
	 *
	 * @param string $code One-time exchange code from the relay.
	 * @return string '' when connected, otherwise the error message.
	 */
	public static function complete_direct_exchange( $code ) {
		$google_api = IEPAP_Core_Plugin_Settings::iepap_core_google_api();

		// Perform one-time exchange POST call
		$response = wp_remote_post( add_query_arg( 'action', 'exchange', WPS_CENTRAL_OAUTH_URL ), array(
			'timeout' => 15,
			'body'    => array(
				'plugin_id'       => 'wpsyncsheets-core-lite',
				'installation_id' => $google_api->get_installation_id(),
				'code'            => $code,
			),
		) );

		if ( is_wp_error( $response ) ) {
			return $response->get_error_message();
		}

		$body = wp_remote_retrieve_body( $response );
		
		// Clean and decode JSON safely (bypassing any whitespace/PHP warnings)
		$data = null;
		$start = strpos( $body, '{' );
		$end   = strrpos( $body, '}' );
		if ( false !== $start && false !== $end ) {
			$data = json_decode( substr( $body, $start, $end - $start + 1 ), true );
		}

		if ( ! is_array( $data ) || ! isset( $data['success'] ) || ! $data['success'] ) {
			$error_msg = ( is_array( $data ) && isset( $data['data']['message'] ) && is_scalar( $data['data']['message'] ) ) ? (string) $data['data']['message'] : __( 'Exchange rejected by central server.', 'import-export-posts-and-pages' );
			return $error_msg;
		}

		// Validate the relay token types before saving anything.
		$relay_data    = ( isset( $data['data'] ) && is_array( $data['data'] ) ) ? $data['data'] : array();
		$access_token  = ( isset( $relay_data['access_token'] ) && is_string( $relay_data['access_token'] ) ) ? $relay_data['access_token'] : '';
		$refresh_token = ( isset( $relay_data['refresh_token'] ) && is_string( $relay_data['refresh_token'] ) ) ? $relay_data['refresh_token'] : '';
		$expires_in    = ( isset( $relay_data['expires_in'] ) && is_numeric( $relay_data['expires_in'] ) && (int) $relay_data['expires_in'] > 0 ) ? (int) $relay_data['expires_in'] : 3600;
		if ( '' === $access_token ) {
			return __( 'Exchange rejected by central server.', 'import-export-posts-and-pages' );
		}

		// Save success connection details
		$google_email = ( isset( $relay_data['google_email'] ) && is_string( $relay_data['google_email'] ) ) ? sanitize_email( $relay_data['google_email'] ) : '';
		update_option( 'iepap_core_google_account_email', $google_email );

		// Keep manual credentials and populate the direct access token cache
		update_option( 'iepap_core_oauth_mode', 'direct' );
		
		// Save stateless tokens received from the exchange response
		$token_array = array(
			'access_token'  => $access_token,
			'refresh_token' => $refresh_token,
			'expires_in'    => $expires_in,
			'created'       => time(),
		);
		$google_api->iepap_core_update_option( 'iepap_core_google_accessToken', wp_json_encode( $token_array ) );

		// Triggers local option pre-fetch
		$result = $google_api->getClient( 1 );

		if ( is_string( $result ) && ! empty( $result ) ) {
			return $result;
		}

		return '';
	}

	/**
	 * Redirect after a successful Google connection.
	 *
	 * Connections started in the Setup Wizard (or before the wizard is completed) continue at Step 2.
	 * Connections started from the Settings page API Integration tab return to that tab.
	 */
	private static function redirect_after_connection() {
		wp_safe_redirect( self::after_connection_url() );
		exit;
	}

	/**
	 * Where to go once Google is connected: the wizard's next step, or API Integration (and the wizard state moves on).
	 *
	 * @return string
	 */
	public static function after_connection_url() {
		$from_wizard = (bool) get_transient( 'iepap_core_oauth_from_wizard' );
		delete_transient( 'iepap_core_oauth_from_wizard' );

		if ( $from_wizard || ! IEPAP_CORE_Setup_Wizard_State::is_completed() ) {
			IEPAP_CORE_Setup_Wizard_State::update_state( array(
				'current_step' => 'database',
			) );
			return admin_url( 'admin.php?page=wpsyncsheets-for-core&step=database&wizard=1' );
		}

		return admin_url( 'admin.php?page=wpsyncsheets-for-core&tab=googleapi' );
	}

	/**
	 * Enqueue assets only on main plugin page if setup not completed or in wizard mode.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'wpsyncsheets-for-core' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$is_wizard = ( ! IEPAP_CORE_Setup_Wizard_State::is_completed() || isset( $_GET['wizard'] ) );

			if ( $is_wizard ) {
				// Inter is bundled with the plugin (no request to Google Fonts).
				wp_enqueue_style( 'iepap-core-setup-wizard-fonts', plugins_url( 'assets/css/iepap-core-inter-font.css', __FILE__ ), array(), IEPAP_CORE_VERSION . '-' . filemtime( dirname( __FILE__ ) . '/assets/css/iepap-core-inter-font.css' ) );
				wp_enqueue_style( 'iepap-core-setup-wizard-css', plugins_url( 'assets/css/iepap-core-setup-wizard.css', __FILE__ ), array(), IEPAP_CORE_VERSION . '-' . filemtime( dirname( __FILE__ ) . '/assets/css/iepap-core-setup-wizard.css' ) );

				wp_enqueue_script( 'jquery' );
				wp_enqueue_script( 'jquery-ui-sortable' );
				wp_enqueue_script( 'iepap-core-setup-wizard-js', plugins_url( 'assets/js/iepap-core-setup-wizard.js', __FILE__ ), array( 'jquery', 'jquery-ui-sortable' ), IEPAP_CORE_VERSION . '-' . filemtime( dirname( __FILE__ ) . '/assets/js/iepap-core-setup-wizard.js' ), true );
				if ( class_exists( 'IEPAP_CORE_Sheet_Picker' ) && IEPAP_CORE_Sheet_Picker::available() ) {
					IEPAP_CORE_Sheet_Picker::enqueue(); // "Choose from Google Drive" on the spreadsheet step (One-Click only).
				}

				wp_localize_script( 'iepap-core-setup-wizard-js', 'iepap_core_wizard_params', array(
					'ajax_url'   => admin_url( 'admin-ajax.php' ),
					'nonce'      => wp_create_nonce( 'iepap_core_setup_wizard_nonce' ),
					'admin_url'  => admin_url( 'admin.php?page=wpsyncsheets-for-core' ),
					'i18n'       => self::get_js_i18n(),
				) );
			}
		}
	}

	/**
	 * Translatable strings used by the setup wizard script.
	 *
	 * All strings are plain text: the script sets them with .text(), .attr() or confirm(),
	 * so entities are never displayed literally.
	 *
	 * @return array
	 */
	private static function get_js_i18n() {
		return array(
			// Step 1: API integration.
			'connecting'               => __( 'Connecting...', 'import-export-posts-and-pages' ),
			'connectFailed'            => __( 'Failed to connect with Google.', 'import-export-posts-and-pages' ),
			'connectServerError'       => __( 'Server error during connection request.', 'import-export-posts-and-pages' ),
			'connectWithGoogle'        => __( 'Connect with Google', 'import-export-posts-and-pages' ),
			'savingCredentials'        => __( 'Saving credentials...', 'import-export-posts-and-pages' ),
			'saveCredentialsFailed'    => __( 'Failed to save credentials.', 'import-export-posts-and-pages' ),
			'connectUnexpectedError'   => __( 'An unexpected connection error occurred. Please try again.', 'import-export-posts-and-pages' ),
			'authorizeConnect'         => __( 'Authorize & Connect', 'import-export-posts-and-pages' ),
			'disconnectConfirm'        => __( 'Are you sure you want to disconnect Google Sheets? This will remove the saved credentials and authentication tokens.', 'import-export-posts-and-pages' ),
			'disconnecting'            => __( 'Disconnecting...', 'import-export-posts-and-pages' ),
			'disconnectFailed'         => __( 'Failed to disconnect.', 'import-export-posts-and-pages' ),
			'resetFailed'              => __( 'Failed to reset credentials. Please try again.', 'import-export-posts-and-pages' ),
			'disconnect'               => __( 'Disconnect', 'import-export-posts-and-pages' ),
			// Step 2: Spreadsheet setup.
			'selectSpreadsheet'        => __( 'Please select an existing spreadsheet from the list.', 'import-export-posts-and-pages' ),
			'enterSpreadsheetName'     => __( 'Please enter a name for the new spreadsheet.', 'import-export-posts-and-pages' ),
			'savingSpreadsheet'        => __( 'Saving spreadsheet...', 'import-export-posts-and-pages' ),
			'saveSpreadsheetFailed'    => __( 'Failed to save spreadsheet.', 'import-export-posts-and-pages' ),
			'serverCommunicationError' => __( 'Failed to communicate with server. Please try again.', 'import-export-posts-and-pages' ),
			'continueToPostType'       => __( 'Continue to Post Type Sync →', 'import-export-posts-and-pages' ),
			// Step 3: Post type sync.
			'savingPostType'           => __( 'Saving post type settings...', 'import-export-posts-and-pages' ),
			'saveSettingsFailed'       => __( 'Failed to save settings.', 'import-export-posts-and-pages' ),
			'savePostTypeServerError'  => __( 'Server error while saving post type.', 'import-export-posts-and-pages' ),
			'continueToMapping'        => __( 'Continue to Field Mapping →', 'import-export-posts-and-pages' ),
			// Step 4: Field mapping.
			'updatingHeaders'          => __( 'Updating sheet headers...', 'import-export-posts-and-pages' ),
			'saveMappingFailed'        => __( 'Failed to save mapping.', 'import-export-posts-and-pages' ),
			'saveMappingServerError'   => __( 'Server error while saving mapping.', 'import-export-posts-and-pages' ),
			'saveContinueToSettings'   => __( 'Save & Continue to Settings', 'import-export-posts-and-pages' ),
			'continueToSettings'       => __( 'Continue to Settings →', 'import-export-posts-and-pages' ),
			// Step 5: Settings.
			'savingSettings'           => __( 'Saving settings...', 'import-export-posts-and-pages' ),
			'saveSettingsServerError'  => __( 'Server error while saving settings.', 'import-export-posts-and-pages' ),
			'saveContinue'             => __( 'Save & Continue', 'import-export-posts-and-pages' ),
			// Step 6: Testing.
			'sendingTestData'          => __( 'Sending test data to Google Sheets...', 'import-export-posts-and-pages' ),
			'runTestSync'              => __( 'Run Test Sync', 'import-export-posts-and-pages' ),
			'itemSynced'               => __( 'Item Synced:', 'import-export-posts-and-pages' ),
			'postRow'                  => __( 'Post Row', 'import-export-posts-and-pages' ),
			'skipped'                  => __( 'Skipped:', 'import-export-posts-and-pages' ),
			'viewInGoogleSheets'       => __( 'View in Google Sheets', 'import-export-posts-and-pages' ),
			'success'                  => __( 'Success:', 'import-export-posts-and-pages' ),
			'finishSetup'              => __( 'Finish Setup', 'import-export-posts-and-pages' ),
			'testFailed'               => __( 'Test Failed:', 'import-export-posts-and-pages' ),
			'unknownTestError'         => __( 'Unknown error during test sync.', 'import-export-posts-and-pages' ),
			'error'                    => __( 'Error:', 'import-export-posts-and-pages' ),
			'testServerError'          => __( 'Server connection failed while executing test sync.', 'import-export-posts-and-pages' ),
			// Step 7: Complete.
			'finalizingSetup'          => __( 'Finalizing setup...', 'import-export-posts-and-pages' ),
			// Alerts.
			'dismissAlert'             => __( 'Dismiss alert', 'import-export-posts-and-pages' ),
		);
	}

	/**
	 * Suppress third-party plugin notices (e.g. Elementor Pro, theme nags) on setup wizard screen.
	 */
	public function suppress_external_admin_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'wpsyncsheets-for-core' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( class_exists( 'IEPAP_CORE_Setup_Wizard_State' ) && ( ! IEPAP_CORE_Setup_Wizard_State::is_completed() || isset( $_GET['wizard'] ) ) ) {
				remove_all_actions( 'admin_notices' );
				remove_all_actions( 'all_admin_notices' );
				remove_all_actions( 'user_admin_notices' );
				remove_all_actions( 'network_admin_notices' );
			}
		}
	}

	/**
	 * Append setup wizard body class when wizard is active.
	 *
	 * @param string $classes Space-separated list of admin body classes.
	 * @return string
	 */
	public function add_wizard_body_class( $classes ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'wpsyncsheets-for-core' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( class_exists( 'IEPAP_CORE_Setup_Wizard_State' ) && ( ! IEPAP_CORE_Setup_Wizard_State::is_completed() || isset( $_GET['wizard'] ) ) ) {
				$classes .= ' wpsyncsheets-wizard-active ';
			}
		}
		return $classes;
	}
}

// Instantiate.
IEPAP_CORE_Setup_Wizard::get_instance();
