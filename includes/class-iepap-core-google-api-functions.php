<?php
/**
 * Main WPSyncSheetsCore\IEPAP_CORE_Google_API_Functions namespace.
 *
 * @since 1.0.0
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
if ( ! defined( 'IEPAP_CORE_DIRECT_REDIRECT_URI' ) ) {
	define( 'IEPAP_CORE_DIRECT_REDIRECT_URI', WPS_CENTRAL_OAUTH_CALLBACK );
}

/**
 * Google API Method Class
 *
 * @since 1.0.0
 */
class IEPAP_CORE_Google_API_Functions extends \IEPAP_CORE_Google_API {
	/**
	 * Google Sheet Object
	 *
	 * @var object
	 * @since 1.0.0
	 */
	private static $instance_service = null;
	/**
	 * Google Drive Object
	 *
	 * @var object
	 * @since 1.0.0
	 */
	private static $instance_drive = null;
	/**
	 * Last API error message.
	 *
	 * @var string
	 */
	public static $last_error = '';
	/**
	 * Per-request cache of the checkcredenatials() result (null = not checked yet).
	 *
	 * @var bool|null
	 */
	private static $credentials_valid = null;
	/**
	 * Error message captured while computing the cached credentials result.
	 *
	 * @var string
	 */
	private static $credentials_error = '';
	/**
	 * True while this class itself writes a refreshed token, so the option hooks
	 * do not discard the objects that are being built.
	 *
	 * @var bool
	 */
	private static $internal_token_write = false;
	/**
	 * Whether the option change hooks have been registered.
	 *
	 * @var bool
	 */
	private static $hooks_registered = false;
	/**
	 * Transient that remembers a failed token refresh/exchange for a short time.
	 */
	const TOKEN_FAILURE_TRANSIENT = 'iepap_core_token_refresh_failed';
	/**
	 * Transient that remembers a failed Google account email lookup.
	 */
	const EMAIL_FAILURE_TRANSIENT = 'iepap_core_google_email_lookup_failed';
	/**
	 * Primary class constructor.
	 *
	 * The constructor is intentionally cheap (no network calls). The Google client
	 * and service objects are created lazily when an API method is used.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		self::iepap_core_register_option_hooks();
		self::iepap_core_register_library_autoloader();
	}
	/**
	 * Load the bundled Google API library on first use of a Google class, so
	 * helper methods that build request objects keep working with lazy init.
	 *
	 * @return void
	 */
	public static function iepap_core_register_library_autoloader() {
		static $registered = false;
		if ( $registered ) {
			return;
		}
		$registered = true;
		spl_autoload_register(
			function ( $class_name ) {
				static $loading = false;
				if ( $loading || ( 0 !== strpos( $class_name, 'Google_' ) && 0 !== strpos( $class_name, 'Google\\' ) ) ) {
					return;
				}
				if ( class_exists( 'ComposerAutoloaderInita672e4231f706419bd66ef535c4ab40e', false ) ) {
					return;
				}
				$loading = true;
				require_once IEPAP_CORE_PLUGIN_PATH . '/lib/vendor/autoload.php';
				// Retry with the autoloaders the library just registered.
				class_exists( $class_name ) || interface_exists( $class_name );
				$loading = false;
			}
		);
	}
	/**
	 * Register hooks that reset cached connection state whenever the stored
	 * credentials, token or connection mode change.
	 *
	 * @return void
	 */
	public static function iepap_core_register_option_hooks() {
		if ( self::$hooks_registered || ! function_exists( 'add_action' ) ) {
			return;
		}
		self::$hooks_registered = true;
		add_action( 'added_option', array( __CLASS__, 'iepap_core_on_option_change' ), 10, 1 );
		add_action( 'updated_option', array( __CLASS__, 'iepap_core_on_option_change' ), 10, 1 );
		add_action( 'deleted_option', array( __CLASS__, 'iepap_core_on_option_change' ), 10, 1 );
	}
	/**
	 * Reset cached connection state when a connection related option changes.
	 *
	 * @param string $option Option name.
	 * @return void
	 */
	public static function iepap_core_on_option_change( $option ) {
		$watched = array( 'iepap_core_google_accessToken', 'iepap_core_google_settings', 'iepap_core_oauth_mode' );
		if ( ! in_array( $option, $watched, true ) ) {
			return;
		}
		if ( self::$internal_token_write ) {
			// A token was refreshed successfully by this class.
			delete_transient( self::TOKEN_FAILURE_TRANSIENT );
			return;
		}
		self::iepap_core_reset_connection_cache();
	}
	/**
	 * Clear per-request and short-lived cached connection state.
	 *
	 * @return void
	 */
	public static function iepap_core_reset_connection_cache() {
		self::$credentials_valid = null;
		self::$credentials_error = '';
		self::$instance_service  = null;
		self::$instance_drive    = null;
		delete_transient( self::TOKEN_FAILURE_TRANSIENT );
		delete_transient( self::EMAIL_FAILURE_TRANSIENT );
	}
	/**
	 * Store a refreshed token without resetting the objects being built.
	 *
	 * @param string $value JSON encoded token.
	 * @return void
	 */
	private static function iepap_core_store_refreshed_token( $value ) {
		self::$internal_token_write = true;
		try {
			parent::iepap_core_update_option( 'iepap_core_google_accessToken', $value );
		} finally {
			self::$internal_token_write = false;
		}
		delete_transient( self::TOKEN_FAILURE_TRANSIENT );
	}
	/**
	 * Remember a failed token refresh so later requests skip the network call.
	 *
	 * @param string $message Error message.
	 * @return void
	 */
	private static function iepap_core_remember_token_failure( $message ) {
		$message = is_string( $message ) && '' !== $message ? $message : __( 'Failed to refresh the Google access token.', 'import-export-posts-and-pages' );
		self::$last_error = $message;
		set_transient( self::TOKEN_FAILURE_TRANSIENT, $message, 5 * MINUTE_IN_SECONDS );
	}
	/**
	 * Return the remembered token failure message, if any.
	 *
	 * @return string|false
	 */
	private static function iepap_core_get_token_failure() {
		$failure = get_transient( self::TOKEN_FAILURE_TRANSIENT );
		if ( false === $failure ) {
			return false;
		}
		return is_string( $failure ) && '' !== $failure ? $failure : __( 'Failed to refresh the Google access token.', 'import-export-posts-and-pages' );
	}
	/**
	 * Make sure the Google Sheets service object is available.
	 *
	 * @return bool True when the service object is ready.
	 */
	private function iepap_core_ensure_service() {
		if ( null === self::$instance_service ) {
			if ( ! $this->checkcredenatials() ) {
				if ( '' === self::$last_error ) {
					self::$last_error = __( 'Google API is not connected.', 'import-export-posts-and-pages' );
				}
				return false;
			}
			$this->get_client_object();
		}
		if ( ! self::$instance_service instanceof \Google_Service_Sheets ) {
			if ( '' === self::$last_error ) {
				self::$last_error = __( 'Google API is not connected.', 'import-export-posts-and-pages' );
			}
			return false;
		}
		return true;
	}
	/**
	 * Load Google API Library.
	 *
	 * @since 1.0.0
	 */
	public function loadobject() {
		self::$instance_service = self::get_client_object();
		self::$instance_drive   = self::get_drive_object();
	}
	/**
	 * Generate an OAuth authorization URL with a request state token.
	 *
	 * @param \Google_Client $client Google client instance.
	 * @return string
	 */
	private function iepap_core_get_auth_url( \Google_Client $client ) {
		$client->setState( wp_json_encode( self::iepap_core_create_google_auth_state_payload() ) );
		return $client->createAuthUrl();
	}
	/**
	 * Build a signed state payload for the Google auth callback.
	 *
	 * @return array
	 */
	public static function iepap_core_create_google_auth_state_payload() {
		$token = self::generate_random_password( 32, false, false );
		set_transient( 'iepap_core_google_auth_state', $token, HOUR_IN_SECONDS );
		return array(
			'token' => $token,
			'nonce' => wp_create_nonce( 'iepap_core_google_auth' ),
		);
	}
	/**
	 * Parse the Google auth callback state payload.
	 *
	 * @param string $state Raw state string.
	 * @return array
	 */
	public static function iepap_core_parse_google_auth_state( $state ) {
		$state_data = array();
		if ( ! empty( $state ) ) {
			$state_data = json_decode( $state, true );
			if ( ! is_array( $state_data ) ) {
				$state_data = json_decode( rawurldecode( $state ), true );
			}
		}
		return array(
			'token' => isset( $state_data['token'] ) ? sanitize_text_field( $state_data['token'] ) : '',
			'nonce' => isset( $state_data['nonce'] ) ? sanitize_text_field( $state_data['nonce'] ) : '',
		);
	}
	/**
	 * Read the currently saved Google auth state token, falling back to legacy storage.
	 *
	 * @return string|false
	 */
	public static function iepap_core_get_saved_google_auth_state() {
		$saved_state = get_transient( 'iepap_core_google_auth_state' );
		if ( false !== $saved_state ) {
			return $saved_state;
		}
		return get_transient( 'wpss' . '_core_google_auth_state' );
	}
	/**
	 * Remove all saved Google auth state tokens.
	 *
	 * @return void
	 */
	public static function iepap_core_delete_saved_google_auth_state() {
		delete_transient( 'iepap_core_google_auth_state' );
		delete_transient( 'wpss' . '_core_google_auth_state' );
	}
	/**
	 * Include Google API Library.
	 *
	 * @since 1.0.0
	 */
	public function iepap_core_load_library() {
		if ( ! class_exists( 'ComposerAutoloaderInita672e4231f706419bd66ef535c4ab40e' ) ) {
			require_once IEPAP_CORE_PLUGIN_PATH . '/lib/vendor/autoload.php';
		}
	}
	/**
	 * In a Live Preview (WordPress Playground), send Google requests through PHP streams.
	 *
	 * Playground's curl cannot reuse a connection for a POST after a GET: the request never completes, and the
	 * preview's PHP dies with it (the wizard's Settings step reads the sheet list, then posts the frozen header
	 * row on the same client). PHP streams have no such problem there. Real sites keep the Google client's default.
	 *
	 * @param \Google_Client $client Google client.
	 */
	private static function iepap_core_live_preview_http( \Google_Client $client ) {
		if ( ! class_exists( 'IEPAP_CORE_Live_Preview' ) || ! IEPAP_CORE_Live_Preview::active() ) {
			return;
		}
		if ( ! class_exists( 'GuzzleHttp\Client' ) || ! class_exists( 'GuzzleHttp\Handler\StreamHandler' ) ) {
			return;
		}
		$client->setHttpClient(
			new \GuzzleHttp\Client(
				array(
					'base_uri'    => $client->getConfig( 'base_path' ),
					'http_errors' => false,
					'handler'     => \GuzzleHttp\HandlerStack::create( new \GuzzleHttp\Handler\StreamHandler() ),
					'timeout'     => 30,
				)
			)
		);
	}
	/**
	 * Generate Google Sheet Object.
	 *
	 * @since 1.0.0
	 */
	public function get_client_object() {
		if ( null === self::$instance_service ) {
			$client = self::getClient();
			if ( $client instanceof \Google_Client ) {
				self::$instance_service = new \Google_Service_Sheets( $client );
			}
		}
		return self::$instance_service;
	}
	/**
	 * Regenerate Google Sheet Object.
	 *
	 * @since 1.0.0
	 */
	public function refreshobject() {
		if ( ! $this->checkcredenatials() ) {
			self::$instance_service = null;
			return;
		}
		self::$instance_service = null;
		self::get_client_object();
	}
	/**
	 * Regenerate Google Drive Object.
	 *
	 * @since 1.0.0
	 */
	public function get_drive_object() {
		if ( null === self::$instance_drive ) {
			$client = self::getClient();
			if ( $client instanceof \Google_Client ) {
				self::$instance_drive = new \Google_Service_Drive( $client );
			}
		}
		return self::$instance_drive;
	}
	/**
	 * Check Google Credenatials.
	 *
	 * @since 1.0.0
	 */
	public function checkcredenatials() {
		self::iepap_core_register_option_hooks();
		if ( null !== self::$credentials_valid ) {
			if ( ! self::$credentials_valid && '' !== self::$credentials_error ) {
				self::$last_error = self::$credentials_error;
			}
			return self::$credentials_valid;
		}
		self::$credentials_error = '';
		self::$credentials_valid = $this->iepap_core_check_credentials_uncached();
		if ( ! self::$credentials_valid ) {
			self::$credentials_error = (string) self::$last_error;
		}
		return self::$credentials_valid;
	}
	/**
	 * Check Google credentials without using the per-request cache.
	 *
	 * @return bool
	 */
	private function iepap_core_check_credentials_uncached() {
		if ( 'direct' === IEPAP_CORE_Google_API_Functions::iepap_core_get_oauth_mode() ) {
			$auth_token = self::iepap_core_option( 'iepap_core_google_accessToken' );
			if ( empty( $auth_token ) ) {
				return false;
			}
			try {
				$client = self::getClient();
				return ( $client instanceof \Google_Client );
			} catch ( \Throwable $e ) {
				self::$last_error = $e->getMessage();
				return false;
			}
		}

		$iepap_core_google_settings_value = self::iepap_core_option( 'iepap_core_google_settings' );
		$clientid                        = isset( $iepap_core_google_settings_value[0] ) ? $iepap_core_google_settings_value[0] : '';
		$clientsecert                    = isset( $iepap_core_google_settings_value[1] ) ? $iepap_core_google_settings_value[1] : '';
		$auth_token                      = isset( $iepap_core_google_settings_value[2] ) ? $iepap_core_google_settings_value[2] : '';
		if ( empty( $clientid ) || empty( $clientsecert ) || ( empty( $auth_token ) && ! self::iepap_core_option( 'iepap_core_google_accessToken' ) ) ) {
			return false;
		} else {
			try {
				$client = self::getClient();
				return ( $client instanceof \Google_Client );
			} catch ( \Throwable $e ) {
				self::$last_error = $e->getMessage();
				return false;
			}
		}
	}
	/**
	 * Get meta vlaue.
	 *
	 * @param object $key plugin meta key.
	 * @param string $type boolean value.
	 */
	public static function iepap_core_option( $key = '', $type = '' ) {
		$old_keys = array_keys( self::iepap_core_old_option_keys() );
		if ( in_array( $key, $old_keys, true ) ) {
			self::iepap_core_database_update();
		}
		$value = parent::iepap_core_option( $key, $type );
		return $value;
	}
	/**
	 * Update meta value.
	 *
	 * @param object $key plugin meta key.
	 * @param string $value plugin meta value.
	 */
	public static function iepap_core_update_option( $key = '', $value = '' ) {
		$old_keys = array_keys( self::iepap_core_old_option_keys() );
		if ( in_array( $key, $old_keys, true ) ) {
			self::iepap_core_database_update();
		}
		$value = parent::iepap_core_update_option( $key, $value );
		return $value;
	}
	/**
	 * Update database with old option keys.
	 */
	public static function iepap_core_database_update() {
		$is_updated = get_option( 'iepap_core_database_updated' );
		if ( ! $is_updated ) {
			$old_keys = self::iepap_core_old_option_keys();

			foreach ( $old_keys as $newkey => $oldkey ) {
				$new_val = get_option( $newkey, null );
				$old_val = get_option( $oldkey, null );

				if ( null !== $old_val && '' !== $old_val && false !== $old_val ) {
					if ( null === $new_val || '' === $new_val || false === $new_val ) {
						update_option( $newkey, $old_val );
						delete_option( $oldkey );
					}
				}
			}

			if ( is_multisite() ) {
				foreach ( $old_keys as $newkey => $oldkey ) {
					$new_val = get_site_option( $newkey, null );
					$old_val = get_site_option( $oldkey, null );
					if ( null !== $old_val && '' !== $old_val && false !== $old_val ) {
						if ( null === $new_val || '' === $new_val || false === $new_val ) {
							update_site_option( $newkey, $old_val );
							delete_site_option( $oldkey );
						}
					}
				}
			}

			update_option( 'iepap_core_database_updated', 1 );
		}
	}
	/**
	 * Return old option keys.
	 *
	 * @return array
	 */
	public static function iepap_core_old_option_keys() {
		return array(
			'iepap_core_google_settings'     => 'wpss_core_google_settings',
			'iepap_core_google_accessToken'  => 'wpss_core_google_accessToken',
			'iepap_core_spreadsheet'         => 'wpss_core_spreadsheet',
			'iepap_core_sheets'              => 'wpss_core_sheets',
			'iepap_core_sheet_headers_list'  => 'wpss_core_sheet_headers_list',
			'iepap_core_custom_fields'       => 'wpss_core_custom_fields',
			'iepap_post_spreadsheet_setting' => 'wpss_post_spreadsheet_setting',
		);
	}
	/**
	 * Generate token for the user and refresh the token if it's expired.
	 *
	 * @param int $flag for getting error code.
	 * @return array
	 */
	public function getClient( $flag = 0 ) {
		$this->iepap_core_load_library();
		$mode = self::iepap_core_get_oauth_mode();

		if ( 'direct' === $mode ) {
			$cached_token_str = self::iepap_core_option( 'iepap_core_google_accessToken' );
			$cached_token     = ! empty( $cached_token_str ) ? json_decode( $cached_token_str, true ) : null;

			if ( empty( $cached_token ) || ! isset( $cached_token['access_token'] ) || $this->is_token_expired( $cached_token ) ) {
				// A recent refresh failed: do not hit the network again yet.
				$failure = self::iepap_core_get_token_failure();
				if ( false !== $failure ) {
					self::$last_error = $failure;
					return $flag ? $failure : false;
				}
				$refresh_token = ( is_array( $cached_token ) && isset( $cached_token['refresh_token'] ) ) ? $cached_token['refresh_token'] : '';
				$cached_token = $this->fetch_token_from_central_server( $refresh_token );
				if ( ! is_array( $cached_token ) || isset( $cached_token['error'] ) ) {
					$error_message = ( is_array( $cached_token ) && isset( $cached_token['error'] ) && is_string( $cached_token['error'] ) && '' !== $cached_token['error'] ) ? $cached_token['error'] : __( 'Failed to retrieve access token from central server.', 'import-export-posts-and-pages' );
					self::iepap_core_remember_token_failure( $error_message );
					if ( $flag ) {
						return $error_message;
					}
					return false;
				}
				if ( empty( $cached_token['refresh_token'] ) && ! empty( $refresh_token ) ) {
					$cached_token['refresh_token'] = $refresh_token;
				}
				self::iepap_core_store_refreshed_token( wp_json_encode( $cached_token ) );
			}

			// Initialize Google_Client using retrieved access token
			try {
				$client = new \Google_Client();
				self::iepap_core_live_preview_http( $client );
				$client->setAccessToken( $cached_token );
				return $client;
			} catch ( \Throwable $e ) {
				self::$last_error = $e->getMessage();
				if ( $flag ) {
					return $e->getMessage();
				}
				return false;
			}
		}

		$iepap_core_google_settings_value = self::iepap_core_option( 'iepap_core_google_settings' );
		$clientid                        = isset( $iepap_core_google_settings_value[0] ) ? $iepap_core_google_settings_value[0] : '';
		$clientsecert                    = isset( $iepap_core_google_settings_value[1] ) ? $iepap_core_google_settings_value[1] : '';
		$auth_token                      = isset( $iepap_core_google_settings_value[2] ) ? $iepap_core_google_settings_value[2] : '';
		$client = new \Google_Client();
		self::iepap_core_live_preview_http( $client );
		$client->setApplicationName( 'WPSyncSheets Lite For Core - WordPress Google Spreadsheet Addon' );
		$client->setScopes( \Google_Service_Sheets::SPREADSHEETS_READONLY );
		$client->setScopes( \Google_Service_Drive::DRIVE_METADATA_READONLY );
		$client->addScope( \Google_Service_Sheets::SPREADSHEETS );
		$client->setClientId( $clientid );
		$client->setClientSecret( $clientsecert );
		$client->setRedirectUri( admin_url( 'admin.php?page=wpsyncsheets-for-core' ) );
		$client->setAccessType( 'offline' );
		$client->setPrompt('consent');
		// Load previously authorized credentials from a database.
		try {
			if ( empty( $auth_token ) && ! self::iepap_core_option( 'iepap_core_google_accessToken' ) ) {
				return $this->iepap_core_get_auth_url( $client );
			}
			$iepap_core_accesstoken = self::iepap_core_option( 'iepap_core_google_accessToken' );
			if ( ! empty( $iepap_core_accesstoken ) ) {
				$accesstoken = json_decode( $iepap_core_accesstoken, true );
			} else {
				if ( empty( $auth_token ) ) {
					return $this->iepap_core_get_auth_url( $client );
				} else {
					// A recent exchange failed: do not hit the network again yet.
					$failure = self::iepap_core_get_token_failure();
					if ( false !== $failure ) {
						self::$last_error = $failure;
						return $flag ? $failure : false;
					}
					$authcode = trim( $auth_token );
					// Exchange authorization code for an access token.
					$accesstoken = $client->fetchAccessTokenWithAuthCode( $authcode );
					if ( is_array( $accesstoken ) && ! empty( $accesstoken['error'] ) ) {
						self::iepap_core_remember_token_failure( is_string( $accesstoken['error'] ) ? $accesstoken['error'] : '' );
					}
					if ( is_array( $accesstoken ) && ( ! isset( $accesstoken['refresh_token'] ) || empty( $accesstoken['refresh_token'] ) ) ) {
						$accesstoken['refresh_token'] = $client->getRefreshToken();
					}
					// Store the credentials to disk.
					if ( ! empty( $accesstoken['access_token'] ) && empty( $accesstoken['error'] ) ) {
						self::iepap_core_store_refreshed_token( wp_json_encode( $accesstoken ) );
					}
				}
			}
			// Check for invalid token.
			if ( is_array( $accesstoken ) && isset( $accesstoken['error'] ) && ! empty( $accesstoken['error'] ) ) {
				self::$last_error = is_string( $accesstoken['error'] ) ? $accesstoken['error'] : '';
				if ( $flag ) {
					return $accesstoken['error'];
				}
				return false;
			}
			$client->setAccessToken( $accesstoken );
			// Refresh the token if it's expired.
			if ( $client->isAccessTokenExpired() ) {
				// save refresh token to some variable.
				$refreshtokensaved =  ( isset( $accesstoken['refresh_token'] ) && !empty( $accesstoken['refresh_token'] ) ) ? $accesstoken['refresh_token'] : $client->getRefreshToken();

				if( Null === $refreshtokensaved || empty( $refreshtokensaved ) ){
					$m = __( 'Your Google authorization has expired. Please disconnect and connect again.', 'import-export-posts-and-pages' );
					self::$last_error = $m;
					if ( $flag ) {
						return $m;
					} else {
						return false;
					}
				}
				// A recent refresh failed: do not hit the network again yet.
				$failure = self::iepap_core_get_token_failure();
				if ( false !== $failure ) {
					self::$last_error = $failure;
					return $flag ? $failure : false;
				}
				$newaccesstoken = $client->fetchAccessTokenWithRefreshToken( $refreshtokensaved );
				if ( is_array( $newaccesstoken ) && isset( $newaccesstoken['error'] ) && ! empty( $newaccesstoken['error'] ) ) {
					self::iepap_core_remember_token_failure( is_string( $newaccesstoken['error'] ) ? $newaccesstoken['error'] : '' );
					if ( $flag ) {
						return $newaccesstoken['error'];
					}
					return false;
				}

				// pass access token to some variable.
				$accesstokenupdated = $client->getAccessToken();
				if(! isset( $accesstokenupdated['refresh_token'] ) ){
					// append refresh token.
					$accesstokenupdated['refresh_token'] = $refreshtokensaved;
				}
				// Set the new acces token.
				self::iepap_core_store_refreshed_token( wp_json_encode( $accesstokenupdated ) );
				$accesstoken = json_decode( wp_json_encode( $accesstokenupdated ), true );
				$client->setAccessToken( $accesstoken );
			}
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			// Network/HTTP failures during exchange or refresh must not be retried on every request.
			if ( ! $e instanceof \InvalidArgumentException ) {
				self::iepap_core_remember_token_failure( $e->getMessage() );
			}
			if ( $flag ) {
				return $e->getMessage();
			} else {
				return false;
			}
		}
		return $client;
	}

	/**
	 * Check if a cached access token is expired.
	 */
	private function is_token_expired( $token ) {
		if ( ! is_array( $token ) || ! isset( $token['created'] ) || ! isset( $token['expires_in'] ) ) {
			return true;
		}
		// Consider token expired 5 minutes early for safety margin
		return ( $token['created'] + $token['expires_in'] - 300 ) < time();
	}

	/**
	 * Retrieve a fresh temporary access token from central server.
	 */
	private function fetch_token_from_central_server( $refresh_token = '' ) {
		$installation_id = self::get_installation_id();

		$response = wp_remote_post( add_query_arg( 'action', 'token', WPS_CENTRAL_OAUTH_URL ), array(
			'timeout' => 15,
			'body'    => array(
				'plugin_id'       => 'wpsyncsheets-core-lite',
				'installation_id' => $installation_id,
				'refresh_token'   => $refresh_token,
			),
		) );

		if ( is_wp_error( $response ) ) {
			return array( 'error' => $response->get_error_message() );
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
			$msg = ( is_array( $data ) && isset( $data['data']['message'] ) && is_string( $data['data']['message'] ) && '' !== $data['data']['message'] ) ? sanitize_text_field( $data['data']['message'] ) : __( 'Invalid response from central token server.', 'import-export-posts-and-pages' );
			return array( 'error' => $msg );
		}

		// Validate the relay payload before storing anything.
		if ( ! isset( $data['data'] ) || ! is_array( $data['data'] ) || empty( $data['data']['access_token'] ) || ! is_string( $data['data']['access_token'] ) ) {
			return array( 'error' => __( 'Invalid response from central token server.', 'import-export-posts-and-pages' ) );
		}

		$returned_refresh = ( isset( $data['data']['refresh_token'] ) && is_string( $data['data']['refresh_token'] ) && '' !== $data['data']['refresh_token'] ) ? $data['data']['refresh_token'] : $refresh_token;

		$expires_in = 3600;
		if ( isset( $data['data']['expires_in'] ) && is_numeric( $data['data']['expires_in'] ) && (int) $data['data']['expires_in'] > 0 ) {
			$expires_in = (int) $data['data']['expires_in'];
		}

		return array(
			'access_token'  => $data['data']['access_token'],
			'refresh_token' => $returned_refresh,
			'expires_in'    => $expires_in,
			'created'       => time(),
		);
	}
	/**
	 * Fetch Spreadsheet list from Google Drive.
	 *
	 * @param array $sheetarray Spreadsheet array.
	 * @since 1.0.0
	 *
	 * @return array.
	 */
	public function get_spreadsheet_listing( $sheetarray = array() ) {
		self::$last_error = '';
		if ( self::checkcredenatials() ) {
			self::loadobject();
		} else {
			return $sheetarray;
		}
		if ( ! self::$instance_drive instanceof \Google_Service_Drive ) {
			if ( '' === self::$last_error ) {
				self::$last_error = __( 'Google API is not connected.', 'import-export-posts-and-pages' );
			}
			return false;
		}
		try {
			$optparams    = array(
				'fields'   => 'nextPageToken, files(id, name, mimeType)',
				'q'        => "mimeType='application/vnd.google-apps.spreadsheet' and trashed = false",
				'pageSize' => 1000,
			);
			$sheetarray[] = __( 'Select Google Spreadsheet', 'import-export-posts-and-pages' );
			$page_token   = null;
			$max_pages    = 50; // Safety limit (50,000 spreadsheets).
			do {
				if ( ! empty( $page_token ) ) {
					$optparams['pageToken'] = $page_token;
				}
				$results = self::$instance_drive->files->listFiles( $optparams );
				$files   = $results->getFiles();
				if ( is_array( $files ) && count( $files ) > 0 ) {
					foreach ( $files as $file ) {
						$sheetarray[ $file->getId() ] = $file->getName();
					}
				}
				$page_token = $results->getNextPageToken();
				$max_pages--;
			} while ( ! empty( $page_token ) && $max_pages > 0 );
			// One-Click: spreadsheets picked in Google Drive stay listed even when Drive's answer leaves them out.
			return class_exists( 'IEPAP_CORE_Sheet_Picker' ) ? IEPAP_CORE_Sheet_Picker::with_picked( $sheetarray ) : $sheetarray;
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Retrieve the list of sheets from the Google Spreadsheet.
	 *
	 * @param string $spreadsheetid Spreadsheet id.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function get_sheet_listing( $spreadsheetid = '' ) {
		self::$last_error = '';
		try {
			self::refreshobject();
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			return parent::get_sheets( self::$instance_service, $spreadsheetid );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Fetch row from Google Sheet.
	 *
	 * @param array $spreadsheetid Spreadsheet ID.
	 * @param array $sheetname Sheet Name.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function get_row_list( $spreadsheetid, $sheetname ) {
		self::$last_error = '';
		try {
			self::refreshobject();
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			$param                  = array();
			$param['spreadsheetid'] = trim( $spreadsheetid );
			$param['sheetname']     = trim( $sheetname );
			return parent::get_values( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Create sheet array.
	 *
	 * @param object $response_object google sheet object.
	 * @since 1.0.0
	 *
	 * @return array.
	 */
	public function get_sheet_list( $response_object ) {
		$sheets = array();
		if ( $response_object ) {
			foreach ( $response_object->getSheets() as $key => $value ) {
				$sheets[ $value['properties']['title'] ] = $value['properties']['sheetId'];
			}
		}
		return $sheets;
	}
	/**
	 * Create deleteDimension Object.
	 *
	 * @param array  $param contains sheetid,startindex,endindex.
	 * @param string $dimension either COLUMN or ROW for request dimension.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function deleteDimensionrequests( $param = array(), $dimension = 'COLUMNS' ) {
		$requests = array(
			'deleteDimension' => array(
				'range' => array(
					'sheetId'    => $param['sheetid'],
					'dimension'  => $dimension,
					'startIndex' => $param['startindex'],
					'endIndex'   => $param['endindex'],
				),
			),
		);
		return $requests;
	}
	/**
	 * Create insertDimension Object.
	 *
	 * @param array $param contains sheetid,startindex,endindex.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function insertdimensionobject( $param = array() ) {
		$requests           = $this->insertdimensionrequests( $param, 'ROWS' );
		$batchupdaterequest = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => $requests,
			)
		);
		return $batchupdaterequest;
	}
	/**
	 * Freeze Row Object
	 *
	 * @param int $sheetid Sheet ID.
	 * @param int $iepap_core_freeze 0 - Unfreeze Row, 1 - Freeze Row.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function freezeobject( $sheetid = 0, $iepap_core_freeze = 0 ) {
		$requestbody = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => array(
					'updateSheetProperties' => array(
						'properties' => array(
							'sheetId'        => $sheetid,
							'gridProperties' => array(
								'frozenRowCount' => $iepap_core_freeze,
							),
						),
						'fields'     => 'gridProperties.frozenRowCount',
					),
				),
			)
		);
		return $requestbody;
	}
	/**
	 * Google_Service_Sheets_Spreadsheet Object
	 *
	 * @param string $spreadsheetname Spreadsheet Name.
	 * @param string $sheetname Sheet Name.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function newspreadsheetobject( $spreadsheetname = '', $sheetname = '' ) {
		$requestbody = new \Google_Service_Sheets_Spreadsheet(
			array(
				'properties' => array(
					'title' => $spreadsheetname,
				),
				'sheets'     => array(
					'properties' => array(
						'title' => $sheetname,
					),
				),
			)
		);
		return $requestbody;
	}
	/**
	 * Prepare parameter array.
	 *
	 * @param string $spreadsheetid Spreadsheet Name.
	 * @param string $range Sheet Name.
	 * @param array  $requestbody requestbody param.
	 * @param array  $params array.
	 * @since 1.0.0
	 *
	 * @return array.
	 */
	public function setparamater( $spreadsheetid = '', $range = '', $requestbody = array(), $params = array() ) {
		$param                  = array();
		$param['spreadsheetid'] = $spreadsheetid;
		$param['range']         = $range;
		$param['requestbody']   = $requestbody;
		$param['params']        = $params;
		return $param;
	}
	/**
	 * Prepare parameter array.
	 *
	 * @param int $sheetid Sheet ID.
	 * @param int $startindex Start Index.
	 * @param int $endindex End Index.
	 * @since 1.0.0
	 *
	 * @return array.
	 */
	public function prepare_param( $sheetid, $startindex, $endindex ) {
		$param               = array();
		$param['sheetid']    = $sheetid;
		$param['startindex'] = $startindex;
		$param['endindex']   = $endindex;
		return $param;
	}
	/**
	 * Google_Service_Sheets_Spreadsheet Object
	 *
	 * @param string $spreadsheetname Spreadsheet Name.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function createspreadsheetobject( $spreadsheetname = '' ) {
		$iepap_core_requestbody = new \Google_Service_Sheets_Spreadsheet(
			array(
				'properties' => array(
					'title' => $spreadsheetname,
				),
			)
		);
		return $iepap_core_requestbody;
	}
	/**
	 * Create new sheet
	 *
	 * @param string $param .
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function newsheetobject( $param = array() ) {
		self::$last_error = '';
		if ( ! $this->iepap_core_ensure_service() ) {
			return false;
		}
		$batchupdaterequest   = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => array(
					'addSheet' => array(
						'properties' => array(
							'title' => $param['sheetname'],
						),
					),
				),
			)
		);
		$param['requestbody'] = $batchupdaterequest;
		return parent::batchupdate( self::$instance_service, $param );
	}
	/**
	 * Update batch requests.
	 *
	 * @param array $param contains requests.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function updatebachrequests( $param = array() ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			$batchupdaterequest            = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
				array(
					'requests' => $param['requestarray'],
				)
			);
			$requestobject['spreadsheetid'] = $param['spreadsheetid'];
			$requestobject['requestbody']   = $batchupdaterequest;
			return parent::batchupdate( self::$instance_service, $requestobject );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Create moveDimension Object.
	 *
	 * @param array $param contains sheetid,startindex,endindex,destinationIndex.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function moveDimensionrequests( $param = array() ) {
		$requests = new \Google_Service_Sheets_Request(
			array(
				'moveDimension' => array(
					'source'           => array(
						'dimension'  => 'COLUMNS',
						'sheetId'    => $param['sheetid'],
						'startIndex' => $param['startindex'],
						'endIndex'   => $param['endindex'],
					),
					'destinationIndex' => $param['destindex'],
				),
			)
		);
		return $requests;
	}
	/**
	 * Create insertDimension Object.
	 *
	 * @param array  $param contains sheetid,startindex,endindex.
	 * @param string $dimension either COLUMN or ROW for request dimension.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function insertdimensionrequests( $param = array(), $dimension = 'COLUMNS' ) {
		$requests = array(
			'insertDimension' => array(
				'range'             => array(
					'sheetId'    => $param['sheetid'],
					'dimension'  => $dimension,
					'startIndex' => $param['startindex'],
					'endIndex'   => $param['endindex'],
				),
				'inheritFromBefore' => true,
			),
		);
		return $requests;
	}
	/**
	 * Get Values from multiple sheets.
	 *
	 * @param array $param contains spreadsheetid,ranges.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function getbatchvalues( $param = array() ) {
		self::$last_error = '';
		try {
			self::refreshobject();
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			return parent::batchget( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Create Google_Service_Sheets_ValueRange Object.
	 *
	 * @param array $values_data Values Array.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function valuerangeobject( $values_data = array() ) {
		$requestbody = new \Google_Service_Sheets_ValueRange( array( 'values' => $values_data ) );
		return $requestbody;
	}
	/**
	 * Create Google_Service_Sheets_ClearValuesRequest Object.
	 *
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function clearobject() {
		$requestbody = new \Google_Service_Sheets_ClearValuesRequest();
		return $requestbody;
	}
	/**
	 * Insert new column, Freeze first row to google spreadsheet.
	 *
	 * @param array $param contains spreadsheetid,requestbody.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function formatsheet( $param = array() ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			return parent::batchupdate( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Update entry to google sheet.
	 *
	 * @param array $param contains spreadsheetid, range, requestbody, params.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function updateentry( $param = array() ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			return parent::update_entry( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Append entry to google sheet.
	 *
	 * @param array $param contains spreadsheetid, range, requestbody, params.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function appendentry( $param = array() ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			return parent::append_entry( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Create new spreadsheet in Google Drive.
	 *
	 * @param array $requestbody requestbody object.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function createspreadsheet( $requestbody = array() ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			return parent::create_spreadsheet( self::$instance_service, $requestbody );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Clear Sheet Value.
	 *
	 * @param array $param spreadsheetid,sheetname,requestbody.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function clear( $param = array() ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			return parent::clearsheet( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Delete embeded object
	 *
	 * @param string $param .
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function deleteembeddedobject( $param = array() ) {
		self::$last_error = '';
		if ( ! $this->iepap_core_ensure_service() ) {
			return false;
		}
		$batchupdaterequest   = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => array(
					'deleteEmbeddedObject' => array(
						'objectId' => $param['chart_ID'],
					),
				),
			)
		);
		$param['requestbody'] = $batchupdaterequest;
		return parent::batchupdate( self::$instance_service, $param );
	}
	/**
	 * Create AddChart object.
	 *
	 * @param string $param .
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function addchartobject( $param = array() ) {
		self::$last_error = '';
		if ( ! $this->iepap_core_ensure_service() ) {
			return false;
		}
		$batchupdaterequest   = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => array(
					'addChart' => array(
						'chart' => array(
							'spec'     => array(
								'title'      => $param['graph_title'],
								'basicChart' => array(
									'chartType'      => $param['graph_type'],
									'legendPosition' => 'BOTTOM_LEGEND',
									'axis'           => array(
										array(
											'position' => 'BOTTOM_AXIS',
											'title'    => $param['bottom_axisname'],
										),
										array(
											'position' => 'LEFT_AXIS',
											'title'    => $param['left_axisname'],
										),
									),
									'domains'        => array(
										'domain' => array(
											'sourceRange' => array(
												'sources' => array(
													'sheetId' => $param['graph_sheetID'],
													'startRowIndex' => $param['startRowIndex'],
													'endRowIndex' => $param['endRowIndex'],
													'startColumnIndex' => 0,
													'endColumnIndex' => 1,
												),
											),
										),
									),
									'series'         => array(
										'series'     => array(
											'sourceRange' => array(
												'sources' => array(
													'sheetId' => $param['graph_sheetID'],
													'startRowIndex' => $param['startRowIndex'],
													'endRowIndex' => $param['endRowIndex'],
													'startColumnIndex' => 1,
													'endColumnIndex' => $param['endColumnIndex'],
												),
											),
										),
										'targetAxis' => 'LEFT_AXIS',
									),
									'headerCount'    => 1,
								),
							),
							'position' => array(
								'overlayPosition' => array(
									'anchorCell'   => array(
										'sheetId'     => $param['graph_sheetID'],
										'rowIndex'    => $param['row_overlayPosition'],
										'columnIndex' => 1,
									),
									'widthPixels'  => 1215,
									'heightPixels' => 450,
								),
							),
						),
					),
				),
			)
		);
		$param['requestbody'] = $batchupdaterequest;
		return parent::batchupdate( self::$instance_service, $param );
	}
	/**
	 * Delete default sheet
	 *
	 * @param string $param .
	 * @param int    $sheetid Sheet id.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function deletesheetobject( $param = array(), $sheetid = 0 ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			$batchupdaterequest  = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
				array(
					'requests' => array(
						'deleteSheet' => array(
							'sheetId' => $sheetid,
						),
					),
				)
			);
			$param['requestbody'] = $batchupdaterequest;
			return parent::batchupdate( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Create Conditional Format Rule object.
	 *
	 * @param string $param .
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function addconditionalformatrule( $param = array() ) {
		$requests             = array(
			new Google_Service_Sheets_Request(
				array(
					'addConditionalFormatRule' => array(
						'rule' => array(
							'ranges'      => array( $param['range'] ),
							'booleanRule' => array(
								'condition' => array(
									'type'   => 'CUSTOM_FORMULA',
									'values' => array( array( 'userEnteredValue' => '=MOD($A:$A;2)=1' ) ),
								),
								'format'    => array(
									'backgroundColor' => array(
										'red'   => $param['r'] / 255,
										'green' => $param['g'] / 255,
										'blue'  => $param['b'] / 255,
									),
								),
							),
						),
					),
				)
			),
			new Google_Service_Sheets_Request(
				array(
					'addConditionalFormatRule' => array(
						'rule' => array(
							'ranges'      => array( $param['range'] ),
							'booleanRule' => array(
								'condition' => array(
									'type'   => 'CUSTOM_FORMULA',
									'values' => array( array( 'userEnteredValue' => '=MOD($A:$A;2)=0' ) ),
								),
								'format'    => array(
									'backgroundColor' => array(
										'red'   => $param['er'] / 255,
										'green' => $param['eg'] / 255,
										'blue'  => $param['eb'] / 255,
									),
								),
							),
						),
					),
				)
			),
			new Google_Service_Sheets_Request(
				array(
					'addConditionalFormatRule' => array(
						'rule' => array(
							'ranges'      => array( $param['range'] ),
							'booleanRule' => array(
								'condition' => array(
									'type'   => 'CUSTOM_FORMULA',
									'values' => array( array( 'userEnteredValue' => '=$A:$A=""' ) ),
								),
								'format'    => array(
									'backgroundColor' => array(
										'red'   => 255 / 255,
										'green' => 255 / 255,
										'blue'  => 255 / 255,
									),
								),
							),
						),
					),
				)
			),
		);
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			$batchupdaterequest   = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
				array(
					'requests' => $requests,
				)
			);
			$param['requestbody'] = $batchupdaterequest;
			return parent::batchupdate( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Update sheetname
	 *
	 * @param string $param .
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function updatesheetnameobject( $param = array() ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			$batchupdaterequest             = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
				array(
					'requests' => array(
						'updateSheetProperties' => array(
							'properties' => array(
								'sheetId' => $param['sheetid'],
								'title'   => $param['newsheetname'],
							),
							'fields'     => 'title',
						),
					),
				)
			);
			$requestobject['spreadsheetid'] = $param['spreadsheetid'];
			$requestobject['requestbody']   = $batchupdaterequest;
			return parent::batchupdate( self::$instance_service, $requestobject );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Create Google_Service_Sheets_ValueRange request object.
	 *
	 * @param array  $param contains range,values.
	 * @param string $dimension either COLUMN or ROW for request dimension..
	 *
	 * @return object.
	 */
	public function multirangevalueobject( $param = array(), $dimension = 'COLUMN' ) {
		$requestbody = new \Google_Service_Sheets_ValueRange(
			array(
				'range'          => $param['range'],
				'majorDimension' => $dimension,
				'values'         => $param['values'],
			)
		);
		return $requestbody;
	}
	/**
	 * Create Google_Service_Sheets_BatchUpdateValuesRequest request object.
	 *
	 * @param array $param contains input option,data array.
	 *
	 * @return object.
	 */
	public function multirangevaluerequestbody( $param = array() ) {
		$requestbody = new Google_Service_Sheets_BatchUpdateValuesRequest(
			array(
				'valueInputOption' => $param['valueInputOption'],
				'data'             => $param['data'],
			)
		);
		return $requestbody;
	}
	/**
	 * Insert new column, Freeze first row to google spreadsheet.
	 *
	 * @param array $param contains spreadsheetid,requestbody.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function multirangevalueupdate( $param = array() ) {
		self::$last_error = '';
		try {
			if ( ! $this->iepap_core_ensure_service() ) {
				return false;
			}
			return parent::batchupdatevalues( self::$instance_service, $param );
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
			return false;
		}
	}
	/**
	 * Clean raw Google API exceptions into user-friendly notices.
	 *
	 * @param string $error_msg Raw error message from Google API.
	 * @return string Cleaned warning message.
	 */
	public static function clean_api_error_message( $error_msg ) {
		$error = json_decode( $error_msg, true );
		$reason = '';
		if ( isset( $error['error'] ) && is_array( $error['error'] ) ) {
			$errors = isset( $error['error']['errors'] ) ? $error['error']['errors'] : array();
			foreach ( $errors as $err ) {
				$reason = isset( $err['reason'] ) ? $err['reason'] : '';
			}
		} elseif ( isset( $error['error'] ) ) {
			$reason = $error['error'];
		}
		if ( 'accessNotConfigured' === (string) $reason || 'SERVICE_DISABLED' === (string) $reason || strpos( $error_msg, 'SERVICE_DISABLED' ) !== false || strpos( $error_msg, 'disabled' ) !== false || strpos( $error_msg, 'accessNotConfigured' ) !== false ) {
			return sprintf(
				wp_kses_post(
					/* translators: %s: Link to the Google Sheets API Settings documentation */
					__( 'Error: Access not configured. Please enable the Google Sheets API and Google Drive API. Follow the %s to enable the APIs.', 'import-export-posts-and-pages' )
				),
				'<a target="_blank" rel="noopener noreferrer" href="' . esc_url( 'https://docs.wpsyncsheets.com/wpss-core-google-sheets-api-settings/' ) . '" style="color:#000;">' . esc_html__( 'Google Sheets API Settings documentation', 'import-export-posts-and-pages' ) . '</a>'
			);
		}
		return esc_html( $error_msg );
	}

	/**
	 * Get current OAuth connection mode.
	 *
	 * @return string 'direct'|'manual'
	 */
	public static function iepap_core_get_oauth_mode() {
		$mode = self::iepap_core_option( 'iepap_core_oauth_mode' );
		if ( ! $mode ) {
			$settings = self::iepap_core_option( 'iepap_core_google_settings' );
			$clientid = isset( $settings[0] ) ? $settings[0] : '';
			$clientsecert = isset( $settings[1] ) ? $settings[1] : '';
			if ( ! empty( $clientid ) && ! empty( $clientsecert ) ) {
				$mode = 'manual';
				update_option( 'iepap_core_oauth_mode', 'manual' );
			} else {
				$mode = 'direct';
			}
		}
		return $mode;
	}

	/**
	 * Safe random string generator.
	 *
	 * @param int  $length Length of the password/token.
	 * @param bool $special_chars Whether to include special characters.
	 * @param bool $extra_special_chars Whether to include extra special characters.
	 * @return string
	 */
	public static function generate_random_password( $length = 12, $special_chars = false, $extra_special_chars = false ) {
		$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
		if ( $special_chars ) {
			$chars .= '!@#$%^&*()';
		}
		if ( $extra_special_chars ) {
			$chars .= '-_ []{}<>~`+=,.;:/?|';
		}
		$str = '';
		$max = strlen( $chars ) - 1;
		for ( $i = 0; $i < $length; $i++ ) {
			$rand = \wp_rand( 0, $max );
			$str .= $chars[ $rand ];
		}
		return $str;
	}

	public static function get_installation_id() {
		$inst_id = get_option( 'iepap_core_installation_id' );
		if ( empty( $inst_id ) ) {
			// Generates "IEPAP-XXXXXXXXXXXX"
			$inst_id = 'IEPAP-' . strtoupper( self::generate_random_password( 12, false, false ) );
			update_option( 'iepap_core_installation_id', $inst_id );
		}
		return $inst_id;
	}

	public function start_direct_connection() {
		self::iepap_core_reset_connection_cache();
		$installation_id = self::get_installation_id();

		// 1. Backend registration request
		$register_response = wp_remote_post( add_query_arg( 'action', 'register', WPS_CENTRAL_OAUTH_URL ), array(
			'timeout' => 15,
			'body'    => array(
				'plugin_id'       => 'wpsyncsheets-core-lite',
				'installation_id' => $installation_id,
				'site_url'        => site_url(),
				'home_url'        => home_url(),
				'plugin_version'  => IEPAP_CORE_VERSION,
			),
		) );

		if ( is_wp_error( $register_response ) ) {
			return new \WP_Error(
				'register_failed',
				sprintf(
					/* translators: %s: Error message */
					__( 'Connection error: %s', 'import-export-posts-and-pages' ),
					$register_response->get_error_message()
				)
			);
		}

		$register_body = wp_remote_retrieve_body( $register_response );
		
		// Clean and decode JSON safely (bypassing any whitespace/PHP warnings)
		$register_data = null;
		$start = strpos( $register_body, '{' );
		$end   = strrpos( $register_body, '}' );
		if ( false !== $start && false !== $end ) {
			$register_data = json_decode( substr( $register_body, $start, $end - $start + 1 ), true );
		}

		if ( ! is_array( $register_data ) || ! isset( $register_data['success'] ) || ! $register_data['success'] ) {
			if ( is_array( $register_data ) && isset( $register_data['data']['message'] ) && is_string( $register_data['data']['message'] ) ) {
				$error_msg = sanitize_text_field( $register_data['data']['message'] );
			} else {
				$error_msg = sprintf(
					/* translators: %s: Server response */
					__( 'Registration was rejected by the server: %s', 'import-export-posts-and-pages' ),
					substr( wp_strip_all_tags( $register_body ), 0, 300 )
				);
			}
			return new \WP_Error( 'register_failed', $error_msg );
		}

		// 2. Build secure base64 state parameters
		$return_url = admin_url( 'admin.php?page=wpsyncsheets-for-core' );
		$state_secret = self::generate_random_password( 24, false );
		set_transient( 'iepap_core_oauth_state', $state_secret, 600 ); // Save local state check

		$state_payload = array(
			'plugin_id'       => 'wpsyncsheets-core-lite',
			'installation_id' => $installation_id,
			'return_url'      => $return_url,
			'state'           => $state_secret,
			'site_url'        => site_url(),
		);
		$state = str_replace( array( '+', '/', '=' ), array( '-', '_', '' ), base64_encode( wp_json_encode( $state_payload ) ) );

		// 3. Generate redirect start URL
		$auth_url = add_query_arg( array(
			'action'          => 'start',
			'plugin_id'       => 'wpsyncsheets-core-lite',
			'installation_id' => $installation_id,
			'state'           => $state,
			'return_url'      => $return_url,
		), WPS_CENTRAL_OAUTH_URL );

		return $auth_url; // Redirect client browser to this URL
	}

	public function disconnect_site() {
		$mode = self::iepap_core_option( 'iepap_core_oauth_mode' );
		if ( 'direct' === $mode ) {
			wp_remote_post( add_query_arg( 'action', 'disconnect', WPS_CENTRAL_OAUTH_URL ), array(
				'timeout' => 15,
				'body'    => array(
					'plugin_id'       => 'wpsyncsheets-core-lite',
					'installation_id' => self::get_installation_id(),
				),
			) );
		} else {
			// Manual mode: revoke the Google token so it cannot be reused. Never block the disconnect.
			$stored_token = self::iepap_core_option( 'iepap_core_google_accessToken' );
			$token_data   = ! empty( $stored_token ) && is_string( $stored_token ) ? json_decode( $stored_token, true ) : null;
			if ( is_array( $token_data ) && ( ! empty( $token_data['refresh_token'] ) || ! empty( $token_data['access_token'] ) ) ) {
				try {
					$this->iepap_core_load_library();
					$client = new \Google_Client();
					if ( class_exists( 'GuzzleHttp\Client' ) ) {
						$client->setHttpClient( new \GuzzleHttp\Client( array( 'timeout' => 10 ) ) );
					}
					$client->revokeToken( $token_data );
				} catch ( \Throwable $e ) {
					self::$last_error = $e->getMessage();
				}
			}
		}

		// Clean local database settings
		delete_option( 'iepap_core_google_account_email' );
		parent::iepap_core_update_option( 'iepap_core_google_accessToken', '' );
		// Next connection defaults to one-click (direct) mode.
		delete_option( 'iepap_core_oauth_mode' );
		// Drop the stored authorization code; client ID/secret are cleared by the reset flows themselves.
		$google_settings = self::iepap_core_option( 'iepap_core_google_settings' );
		if ( is_array( $google_settings ) && ! empty( $google_settings[2] ) ) {
			$google_settings[2] = '';
			parent::iepap_core_update_option( 'iepap_core_google_settings', $google_settings );
		}
		self::iepap_core_reset_connection_cache();
	}

	/**
	 * Get connected Google account email from cache or the active access token.
	 *
	 * @return string
	 */
	public function get_google_account_email() {
		$cached_email = get_option( 'iepap_core_google_account_email', '' );
		if ( ! empty( $cached_email ) ) {
			return sanitize_email( $cached_email );
		}

		// A recent lookup failed: do not retry the network calls on every render.
		if ( false !== get_transient( self::EMAIL_FAILURE_TRANSIENT ) ) {
			return '';
		}

		if ( ! $this->checkcredenatials() ) {
			return '';
		}

		try {
			$client = self::getClient();
			if ( ! $client instanceof \Google_Client ) {
				return '';
			}

			$token = $client->getAccessToken();
			if ( ! is_array( $token ) ) {
				set_transient( self::EMAIL_FAILURE_TRANSIENT, 1, 5 * MINUTE_IN_SECONDS );
				return '';
			}

			if ( ! empty( $token['id_token'] ) ) {
				$id_parts = explode( '.', $token['id_token'] );
				if ( isset( $id_parts[1] ) ) {
					$payload = json_decode( base64_decode( strtr( $id_parts[1], '-_', '+/' ) ), true );
					if ( is_array( $payload ) && ! empty( $payload['email'] ) && is_string( $payload['email'] ) ) {
						update_option( 'iepap_core_google_account_email', sanitize_email( $payload['email'] ) );
						return sanitize_email( $payload['email'] );
					}
				}
			}

			if ( ! empty( $token['access_token'] ) ) {
				$email = $this->fetch_google_account_email( $token['access_token'] );
				if ( ! empty( $email ) ) {
					update_option( 'iepap_core_google_account_email', sanitize_email( $email ) );
					return sanitize_email( $email );
				}
			}

			// Drive fallback to get email address without extra scopes (matching WPForms)
			try {
				$drive = new \Google_Service_Drive( $client );
				$about = $drive->about->get( array( 'fields' => 'user(emailAddress)' ) );
				if ( $about && $about->getUser() && $about->getUser()->getEmailAddress() ) {
					$email = sanitize_email( $about->getUser()->getEmailAddress() );
					update_option( 'iepap_core_google_account_email', $email );
					return $email;
				}
			} catch ( \Throwable $e ) {
				// Fall through.
			}
		} catch ( \Throwable $e ) {
			self::$last_error = $e->getMessage();
		}

		set_transient( self::EMAIL_FAILURE_TRANSIENT, 1, 5 * MINUTE_IN_SECONDS );
		return '';
	}

	/**
	 * Fetch connected Google account email.
	 */
	public function fetch_google_account_email( $access_token ) {
		$response = wp_remote_get( 'https://www.googleapis.com/oauth2/v2/userinfo', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $access_token,
			),
		) );

		if ( is_wp_error( $response ) ) {
			return '';
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		return ( is_array( $data ) && isset( $data['email'] ) && is_string( $data['email'] ) ) ? sanitize_email( $data['email'] ) : '';
	}
}

// Reset cached connection state whenever credentials/tokens are saved, even before an API object exists.
IEPAP_CORE_Google_API_Functions::iepap_core_register_option_hooks();
IEPAP_CORE_Google_API_Functions::iepap_core_register_library_autoloader();
