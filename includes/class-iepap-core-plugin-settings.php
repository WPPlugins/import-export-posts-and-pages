<?php
/**
 * Main WPSyncSheetsCore\IEPAP_CORE_Google_API namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}
/**
 * Handle plugin installation upon activation.
 *
 * @since 1.0.0
 */
class IEPAP_Core_Plugin_Settings
{
	/**
	 * Plugin documentation URL
	 *
	 * @var $documentation
	 */
	protected static $documentation = 'https://docs.wpsyncsheets.com/wpss-core-introduction/';
	/**
	 * Plugin sheet setting URL
	 *
	 * @var $doc_sheet_setting
	 */
	protected static $doc_sheet_setting = 'https://docs.wpsyncsheets.com/wpss-core-google-sheets-api-settings/';
	/**
	 * Plugin support URL
	 *
	 * @var $submit_ticket
	 */
	protected static $submit_ticket = 'https://www.wpsyncsheets.com/support-tickets/';
	/**
	 * Register Link
	 *
	 * @var $iepap_core_register_link
	 */
	protected static $iepap_core_register_link = '';

	/**
	 * Plugin Store URL
	 *
	 * @var $iepap_core_store_url
	 */
	protected static $iepap_core_store_url = IEPAP_CORE_STORE_URL;
	/**
	 * Instance of class.
	 *
	 * @var $instance Instance variable of class.
	 */
	private static $instance = null;
	/**
	 * Instance of IEPAP_CORE_Google_API_Functions class.
	 *
	 * @var $instance_api Instance variable of IEPAP_CORE_Google_API_Functions class.
	 */
	private static $instance_api = null;

	/**
	 * Initialization
	 */
	public function __construct()
	{
		$iepap_core_include = new IEPAP_CORE_Include_Action();
		$iepap_core_include->iepap_core_include_plugin_hook();
		self::iepap_core_google_api();
	}
	/**
	 * Main IEPAP_Core_Plugin_Settings Instance.
	 *
	 * @since 1.0.0
	 *
	 * @return instance
	 */
	public static function instance()
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}
	/**
	 * Get an instance of IEPAP_CORE_Google_API_Functions class.
	 *
	 * @return IEPAP_CORE_Google_API_Functions class instance
	 */
	public static function iepap_core_google_api()
	{
		if (null === self::$instance_api) {
			self::$instance_api = new \IEPAP_CORE_Google_API_Functions();
		}
		return self::$instance_api;
	}
	/**
	 * IEPAP_CORE Plugin Activation Hook
	 */
	public static function iepap_core_activation()
	{
		update_option('iepap_active_core_lite', 1);
	}
	/**
	 * IEPAP_CORE Plugin Deactivation Hook
	 */
	public static function iepap_core_deactivation()
	{
		update_option('iepap_active_core_lite', '');
	}
	/**
	 * Register a custom menu page.
	 */
	public static function iepap_core_menu_page()
	{
		global $admin_page_hooks, $_parent_pages;
		if (!isset($admin_page_hooks['wpsyncsheets_lite'])) {
			$wpsscore_page = add_menu_page(
				__('WPSyncSheets Lite', 'import-export-posts-and-pages'),
				__('WPSyncSheets Lite', 'import-export-posts-and-pages'),
				'manage_options',
				'wpsyncsheets_lite',
				'',
				IEPAP_CORE_URL . 'assets/images/dashicons-wpsyncsheets.svg',
				90
			);
		}
		add_submenu_page('wpsyncsheets_lite', __('WPSyncSheets Lite For Core', 'import-export-posts-and-pages'), __('For Core', 'import-export-posts-and-pages'), 'manage_options', 'wpsyncsheets-for-core', __CLASS__ . '::iepap_core_plugin_page', 1);
		self::remove_duplicate_submenu_page();
	}
	/**
	 * Remove duplicate submenu
	 * Submenu page hack: Remove the duplicate WPSyncSheets Plugin link on subpages
	 */
	public static function remove_duplicate_submenu_page()
	{
		remove_submenu_page('wpsyncsheets_lite', 'wpsyncsheets_lite');
	}
	/**
	 * The Pro popup (iepap-core-pro-popup.js and .css) on the plugin's settings and setup wizard.
	 */
	public static function iepap_core_enqueue_pro_popup()
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'wpsyncsheets-for-core' !== $page ) {
			return;
		}
		// Pro features (the settings and the setup wizard) open the Pro popup, whose "Buy Pro" opens the pricing in a
		// new tab. Its own files, versioned by their modification time, so a browser never keeps an older copy.
		$js     = IEPAP_CORE_PLUGIN_PATH . '/assets/js/iepap-core-pro-popup.js';
		$css    = IEPAP_CORE_PLUGIN_PATH . '/assets/css/iepap-core-pro-popup.css';
		$symbol = IEPAP_CORE_PLUGIN_PATH . '/assets/images/iepap-core-sync-symbol.svg';
		wp_enqueue_style( 'iepap-core-pro-popup', IEPAP_CORE_URL . 'assets/css/iepap-core-pro-popup.css', array(), IEPAP_CORE_VERSION . '-' . ( file_exists( $css ) ? filemtime( $css ) : '0' ) );
		wp_enqueue_script( 'iepap-core-pro-popup', IEPAP_CORE_URL . 'assets/js/iepap-core-pro-popup.js', array(), IEPAP_CORE_VERSION . '-' . ( file_exists( $js ) ? filemtime( $js ) : '0' ), true );
		wp_localize_script(
			'iepap-core-pro-popup',
			'iepapCoreProTag',
			array(
				'url'    => IEPAP_CORE_PRO_PRICING_URL,
				// The sync symbol of the WPSyncSheets logo, at the top of the popup; versioned like the script.
				'symbol' => add_query_arg( 'ver', (string) ( file_exists( $symbol ) ? filemtime( $symbol ) : IEPAP_CORE_VERSION ), IEPAP_CORE_URL . 'assets/images/iepap-core-sync-symbol.svg' ),
				'i18n'   => array(
					'brand'      => __( 'WPSyncSheets', 'import-export-posts-and-pages' ),
					'tag'        => __( 'Pro', 'import-export-posts-and-pages' ),
					'hint'       => __( 'Available in Pro', 'import-export-posts-and-pages' ),
					'pill'       => __( 'PRO FEATURE', 'import-export-posts-and-pages' ),
					/* translators: %s: feature name, e.g. Custom Post Types as Sheets */
					'titleNamed' => __( 'Unlock %s with Pro', 'import-export-posts-and-pages' ),
					'title'      => __( 'Unlock this feature with Pro', 'import-export-posts-and-pages' ),
					/* translators: 1: feature name, e.g. Custom Post Types as Sheets, 2: the plugin name, WPSyncSheets For Core Pro */
					'leadNamed'  => __( '%1$s is available in %2$s. Upgrade to use it, along with every other Pro feature.', 'import-export-posts-and-pages' ),
					/* translators: %2$s: the plugin name, WPSyncSheets For Core Pro */
					'lead'       => __( 'This feature is available in %2$s. Upgrade to use it, along with every other Pro feature.', 'import-export-posts-and-pages' ),
					'product'    => __( 'WPSyncSheets For Core Pro', 'import-export-posts-and-pages' ),
					'listTitle'  => __( 'Also included in Pro:', 'import-export-posts-and-pages' ),
					'features'   => array(
						__( 'Export and import users with Google Sheets', 'import-export-posts-and-pages' ),
						__( 'Scheduled auto sync, auto import and a cron URL', 'import-export-posts-and-pages' ),
						__( 'Custom post types and custom headers from metadata', 'import-export-posts-and-pages' ),
						__( 'Rename, reorder and switch sheet columns', 'import-export-posts-and-pages' ),
						__( 'Connection status, Test connection and data clean-up on uninstall', 'import-export-posts-and-pages' ),
					),
					'buy'        => __( 'Buy Pro', 'import-export-posts-and-pages' ),
					'later'      => __( 'Maybe later', 'import-export-posts-and-pages' ),
					'close'      => __( 'Close', 'import-export-posts-and-pages' ),
					'note'       => __( 'Opens the pricing in a new tab. Your settings here stay as they are.', 'import-export-posts-and-pages' ),
				),
			)
		);
	}

	/**
	 * Enqueue css and js files
	 */
	public static function iepap_core_load_wp_admin_style()
	{
		$page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';// phpcs:ignore
		// @codingStandardsIgnoreStart.
		if ($page && $page === "wpsyncsheets-for-core") {
			// Setup Wizard assets are enqueued by IEPAP_CORE_Setup_Wizard::enqueue_assets() in wizard mode only.
			// Loading them on the settings page leaks wizard styles and binds duplicate API handlers.
			if ( class_exists( 'IEPAP_CORE_Setup_Wizard_State' ) && ( ! IEPAP_CORE_Setup_Wizard_State::is_completed() || isset( $_GET['wizard'] ) ) ) {
				return;
			}
			wp_enqueue_script( 'jquery' );
			// @codingStandardsIgnoreEnd.
			wp_register_script('iepap-core-wp-adminui-script', IEPAP_CORE_URL . 'assets/js/iepap-core-ui.js', array('jquery'),IEPAP_CORE_VERSION, true);
			wp_enqueue_script('iepap-core-wp-adminui-script');
			wp_register_style('iepap-core-wp-adminui-style', IEPAP_CORE_URL . 'assets/css/iepap-core-ui.css', false, IEPAP_CORE_VERSION);
			wp_enqueue_style('iepap-core-wp-adminui-style');
			wp_register_style('iepap-core-wp-admin-style', IEPAP_CORE_URL . 'assets/css/iepap-core-admin-style.css', false, IEPAP_CORE_VERSION . '-' . filemtime( IEPAP_CORE_PLUGIN_PATH . '/assets/css/iepap-core-admin-style.css' ));
			wp_enqueue_style('iepap-core-wp-admin-style');
			wp_register_script('iepap-core-wp-admin-script', IEPAP_CORE_URL . 'assets/js/iepap-core-admin-script.js', array('jquery'),IEPAP_CORE_VERSION . '-' . filemtime( IEPAP_CORE_PLUGIN_PATH . '/assets/js/iepap-core-admin-script.js' ), true);
			wp_localize_script(
				'iepap-core-wp-admin-script',
				'iepap_core_ajax_object',
				array(
					'ajaxurl' => admin_url('admin-ajax.php'),
					'iepap_core_nonce_token' => wp_create_nonce('iepap_core_nonce'),
					'setupWizardNonce' => wp_create_nonce('iepap_core_setup_wizard_nonce'),
					'adminSettingsPageUrl' => admin_url('admin.php?page=wpsyncsheets-for-core'),
					'adminSpinnerUrl' => admin_url('images/spinner.gif'),
					// API Integration tab messages (used in alert(), confirm() and .text(), so not HTML-escaped).
					'apiI18n' => array(
						'tokenMissing'          => __('Connection security token is missing. Please reload the page and try again.', 'import-export-posts-and-pages'),
						'connecting'            => __('Connecting...', 'import-export-posts-and-pages'),
						'connectFailed'         => __('Failed to connect with Google.', 'import-export-posts-and-pages'),
						'connectInitFailed'     => __('Failed to initialize Google connection. Please try again.', 'import-export-posts-and-pages'),
						'connectWithGoogle'     => __('Connect with Google', 'import-export-posts-and-pages'),
						'savingCredentials'     => __('Saving credentials...', 'import-export-posts-and-pages'),
						'saveCredentialsFailed' => __('Failed to save credentials.', 'import-export-posts-and-pages'),
						'saveCredentialsRetry'  => __('Failed to save credentials. Please try again.', 'import-export-posts-and-pages'),
						'authorizeConnect'      => __('Authorize & Connect', 'import-export-posts-and-pages'),
						'disconnectConfirm'     => __('Are you sure you want to disconnect Google Sheets? This will remove the saved credentials and authentication tokens.', 'import-export-posts-and-pages'),
						'disconnecting'         => __('Disconnecting...', 'import-export-posts-and-pages'),
						'disconnectFailed'      => __('Failed to disconnect.', 'import-export-posts-and-pages'),
						'disconnectRetry'       => __('Failed to disconnect. Please try again.', 'import-export-posts-and-pages'),
						'disconnect'            => __('Disconnect', 'import-export-posts-and-pages'),
					),
					// Settings, sync and import messages. alert()/confirm() strings are not HTML-escaped; strings inserted into markup are.
					'i18n' => array(
						// Settings validation.
						'enterSpreadsheetName'      => __('Please enter a spreadsheet name.', 'import-export-posts-and-pages'),
						'selectSpreadsheet'         => __('Please select a spreadsheet.', 'import-export-posts-and-pages'),
						'selectSheet'               => __('Please select at least one sheet.', 'import-export-posts-and-pages'),
						'selectSheetHeaders'        => __('Please select at least one sheet header.', 'import-export-posts-and-pages'),
						'enableCrudOption'          => __('Please enable at least one of these options: Insert, Update, or Delete.', 'import-export-posts-and-pages'),
						'resetConfirm'              => __('Are you sure you want to reset settings?', 'import-export-posts-and-pages'),
						'error'                     => __('Error', 'import-export-posts-and-pages'),
						'close'                     => __('Close', 'import-export-posts-and-pages'),
						'nonceError'                => __('Security check failed. Please reload the page and try again.', 'import-export-posts-and-pages'),
						'permissionError'           => __('You do not have permission to perform this action.', 'import-export-posts-and-pages'),
						'saveSettingsFirst'         => __('Please save your settings first and try again.', 'import-export-posts-and-pages'),
						'apiLimit'                  => __('Your Google Sheets API limit has been reached. Please take a look at our FAQ.', 'import-export-posts-and-pages'),
						'syncFailed'                => __('Synchronization failed. Please try again.', 'import-export-posts-and-pages'),
						// Sync.
						'dateBlank'                 => __('From date and To date cannot be blank.', 'import-export-posts-and-pages'),
						'dateOrder'                 => __('From date cannot be later than To date.', 'import-export-posts-and-pages'),
						'noPostsFound'              => __('No posts found for synchronization.', 'import-export-posts-and-pages'),
						'sheetNotExistSync'         => __('The sheet does not exist in your spreadsheet. To sync posts, save your settings first and try again.', 'import-export-posts-and-pages'),
						'syncSuccess'               => __('All posts were synchronized successfully.', 'import-export-posts-and-pages'),
						/* translators: 1: Number of posts synchronized so far, 2: Total number of posts, 3: Sheet name */
						'synchronizingProgress'     => esc_html__('Synchronizing %3$s: %1$s / %2$s', 'import-export-posts-and-pages'),
						'synchronizing'             => esc_html__('Synchronizing...', 'import-export-posts-and-pages'),
						// Clear spreadsheet.
						'clearConfirm'              => __('Are you sure you want to clear the spreadsheet? This will remove all your post data from the spreadsheet, and only the sheet headers will remain.', 'import-export-posts-and-pages'),
						'clearSuccess'              => __('Spreadsheet cleared successfully.', 'import-export-posts-and-pages'),
						'sheetNotExistClear'        => __('The sheet does not exist in your spreadsheet. To clear the spreadsheet, save your settings first and try again.', 'import-export-posts-and-pages'),
						'spreadsheetMismatch'       => __('The selected spreadsheet does not match your post data and sheet headers. Please create a new spreadsheet or select a different one.', 'import-export-posts-and-pages'),
						// Import.
						'importConfirm'             => __('Are you sure?', 'import-export-posts-and-pages'),
						'checking'                  => esc_html__('Checking...', 'import-export-posts-and-pages'),
						'importing'                 => esc_html__('Importing...', 'import-export-posts-and-pages'),
						'checkApiSettings'          => __('Please check your Google API settings.', 'import-export-posts-and-pages'),
						'spreadsheetNotExistImport' => __('The selected spreadsheet does not exist. Please save your settings first and try again.', 'import-export-posts-and-pages'),
						/* translators: %s: Number of posts */
						'insertDocuments'           => esc_html__('Posts to insert: %s', 'import-export-posts-and-pages'),
						/* translators: %s: Number of posts */
						'updateDocuments'           => esc_html__('Posts to update: %s', 'import-export-posts-and-pages'),
						/* translators: %s: Number of posts */
						'deleteDocuments'           => esc_html__('Posts to delete: %s', 'import-export-posts-and-pages'),
						'importColumnsHint'         => __('To perform the import function, make sure you have added 1 to the respective columns of the spreadsheet.', 'import-export-posts-and-pages'),
						'importSuccess'             => __('All posts were imported successfully.', 'import-export-posts-and-pages'),
						'saveSettingsRetry'         => __('Please save your settings and try again later.', 'import-export-posts-and-pages'),
						/* translators: %s: Post title header name */
						'addPostName'               => __('Please add a %s to insert a post.', 'import-export-posts-and-pages'),
						/* translators: 1: Post title header name, 2: Post title header name in lowercase */
						'enableTitleHeader'         => __('Please enable the %1$s header and add a %2$s to insert a post.', 'import-export-posts-and-pages'),
						'postTitleLower'            => __('post title', 'import-export-posts-and-pages'),
						'documentTitle'             => __('Post Title', 'import-export-posts-and-pages'),
						'removePostId'              => __('Please make sure you have removed the Post ID from the first column of the spreadsheet.', 'import-export-posts-and-pages'),
						'addPostId'                 => __('Please make sure you have added the Post ID to the first column of the spreadsheet.', 'import-export-posts-and-pages'),
						'postNotExists'             => __('Post does not exist.', 'import-export-posts-and-pages'),
						'postNotEditable'           => __('The selected post does not match this sheet’s post type, or your account cannot edit it. Check the Post ID and permissions.', 'import-export-posts-and-pages'),
						'postUpdateFailed'          => __('WordPress could not update the selected post. Check the Post ID and imported field values.', 'import-export-posts-and-pages'),
						'postTrashFailed'           => __('WordPress could not move the selected post to the Trash. Check the post permissions and try again.', 'import-export-posts-and-pages'),
						'googleRowDeleteFailed'     => __('The post was moved to the Trash, but its row could not be removed from Google Sheets. Check the server error log and try again.', 'import-export-posts-and-pages'),
						'importSheetUnavailable'    => __('The selected Google Sheets tab could not be verified. No posts were imported; check your connection and try again.', 'import-export-posts-and-pages'),
						/* translators: %s: HTTP response status code */
						'importRequestFailed'       => __('The import request failed (HTTP %s). Check the server error log for details.', 'import-export-posts-and-pages'),
						// Tooltips.
						'viewSpreadsheet'           => esc_html__('View Spreadsheet', 'import-export-posts-and-pages'),
						'clearSpreadsheet'          => esc_html__('Clear Spreadsheet', 'import-export-posts-and-pages'),
						'downloadSpreadsheet'       => esc_html__('Download Spreadsheet', 'import-export-posts-and-pages'),
						'dragDrop'                  => esc_html__('Drag & Drop', 'import-export-posts-and-pages'),
					),
				)
			);
			wp_enqueue_script('iepap-core-wp-admin-script');
			if ( IEPAP_CORE_Sheet_Picker::available() ) {
				IEPAP_CORE_Sheet_Picker::enqueue(); // "Choose from Google Drive" (One-Click only).
			}
		}
		wp_register_script('iepap-core-general-script', IEPAP_CORE_URL . 'assets/js/iepap-core-general.js', array(), IEPAP_CORE_VERSION, true);
		wp_enqueue_script('iepap-core-general-script');

		wp_add_inline_style(
			'wp-admin',
			'#toplevel_page_wpsyncsheets_lite .wp-menu-image img {
	            width: 20px;
	            height: auto;
	            filter: brightness(100);
	        }
	        #toplevel_page_wpsyncsheets_lite:hover .wp-menu-image img {
	            filter: unset;
	        }
	        #toplevel_page_wpsyncsheets_lite.wp-has-current-submenu .wp-menu-image img {
	            filter: brightness(100) !important;
	        }'
		);
	}

	/**
	 * Show row meta on the plugin screen.
	 *
	 * @param mixed $iepap_core_links Plugin Row Meta.
	 * @param mixed $iepap_core_file  Plugin Base file.
	 * @return  array
	 */
	public static function iepap_core_plugin_row_meta($iepap_core_links, $iepap_core_file)
	{
		if (plugin_basename(IEPAP_CORE_BASE_FILE) === (string) $iepap_core_file) {
			$iepap_core_row_meta = array(
				'docs' => '<a href="' . esc_url(IEPAP_CORE_DOCS_LINK) . '" title="' . esc_attr(__('View Documentation', 'import-export-posts-and-pages')) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View Documentation', 'import-export-posts-and-pages') . '</a>',
			);
			return array_merge($iepap_core_links, $iepap_core_row_meta);
		}
		return (array) $iepap_core_links;
	}
	/**
	 * Show iepap-core plugin screen.
	 */
	public static function iepap_core_plugin_page()
	{

		if ( class_exists( 'IEPAP_CORE_Setup_Wizard_State' ) && ( ! IEPAP_CORE_Setup_Wizard_State::is_completed() || isset( $_GET['wizard'] ) ) ) {
			IEPAP_CORE_Setup_Wizard_State::initialize();
			// Sync step from query parameter if present
			if ( isset( $_GET['step'] ) ) {
				$step = sanitize_key( $_GET['step'] );
				$step = method_exists( 'IEPAP_CORE_Setup_Wizard', 'get_allowed_step' ) ? IEPAP_CORE_Setup_Wizard::get_allowed_step( $step ) : $step;
				$allowed_steps = array( 'api', 'database', 'post-type', 'mapping', 'settings', 'testing', 'complete' );
				if ( in_array( $step, $allowed_steps, true ) ) {
					IEPAP_CORE_Setup_Wizard_State::update_state( array(
						'current_step' => $step,
					) );
				}
			}
			$state = IEPAP_CORE_Setup_Wizard_State::get_state();
			include IEPAP_CORE_PLUGIN_PATH . '/setup-wizard/views/wizard.php';
			return;
		}

		$iepap_core_error = '';
		$iepap_core_token_error = false;
		$iepap_core_error_general = '';
		if (!isset($_GET['tab'])) {
			// Google API Settings Tab.
			if (isset($_POST['submit']) || isset($_POST['revoke'])) {
				if (!isset($_POST['iepap_core_api_settings']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['iepap_core_api_settings'])), 'save_api_settings')) {
					$iepap_core_error = '<div class=""><strong class="err-msg">' . esc_html__('Error: Security check failed. Please reload the page and try again.', 'import-export-posts-and-pages') . '</strong></div>';
				} else {
					if (isset($_POST['client_token'])) {
						$iepap_core_clienttoken = sanitize_text_field(wp_unslash($_POST['client_token']));
					} else {
						$iepap_core_clienttoken = '';
					}
					if (isset($_POST['client_id']) && isset($_POST['client_secret'])) {
						$iepap_core_google_settings = array(sanitize_text_field(wp_unslash($_POST['client_id'])), sanitize_text_field(wp_unslash($_POST['client_secret'])), $iepap_core_clienttoken);
					} else {
						$iepap_core_google_settings_value = IEPAP_CORE_Setting::iepap_core_option('iepap_core_google_settings');
						$iepap_core_google_settings = array($iepap_core_google_settings_value[0], $iepap_core_google_settings_value[1], $iepap_core_clienttoken);
					}

					IEPAP_CORE_Setting::iepap_core_update_option('iepap_core_google_settings', $iepap_core_google_settings);

					if (isset($_POST['revoke'])) {
						$iepap_core_google_settings = IEPAP_CORE_Setting::iepap_core_option('iepap_core_google_settings');
						$iepap_core_google_settings[2] = '';
						IEPAP_CORE_Setting::iepap_core_update_option('iepap_core_google_settings', $iepap_core_google_settings);
						IEPAP_CORE_Setting::iepap_core_update_option('iepap_core_google_accessToken', '');
					}
				}
			}
		}

		if (isset($_GET['code'])) {
			$iepap_core_code = sanitize_text_field(wp_unslash($_GET['code'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$iepap_core_state = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$iepap_core_state_data = IEPAP_CORE_Google_API_Functions::iepap_core_parse_google_auth_state($iepap_core_state);
			$iepap_core_saved_state = IEPAP_CORE_Google_API_Functions::iepap_core_get_saved_google_auth_state();
			IEPAP_CORE_Google_API_Functions::iepap_core_delete_saved_google_auth_state();

			if (
				!current_user_can('manage_options') ||
				empty($iepap_core_code) ||
				empty($iepap_core_state_data['token']) ||
				empty($iepap_core_state_data['nonce']) ||
				empty($iepap_core_saved_state) ||
				!hash_equals($iepap_core_saved_state, $iepap_core_state_data['token']) ||
				!wp_verify_nonce($iepap_core_state_data['nonce'], 'iepap_core_google_auth')
			) {
				$iepap_core_error = '<div class=""><strong class="err-msg">' . esc_html__('Error: The authorization request could not be validated.', 'import-export-posts-and-pages') . '</strong></div>';
			} else {
				$iepap_core_token_value = $iepap_core_code;
				$iepap_core_google_settings = IEPAP_CORE_Setting::iepap_core_option('iepap_core_google_settings');
				$iepap_core_google_settings[2] = $iepap_core_code;
				IEPAP_CORE_Setting::iepap_core_update_option('iepap_core_google_settings', $iepap_core_google_settings);

				wp_safe_redirect(admin_url('admin.php?page=wpsyncsheets-for-core&navtab=iepap-core-nav-googleapi'));
				exit;
			}
		}

		$enable = true;

		// General Settings Tab.
		if (isset($_GET['tab']) && 'post-settings' === (string) sanitize_text_field(wp_unslash($_GET['tab']))) {
			if (isset($_POST['submit'])) {
				if (!isset($_POST['iepap_core_general_settings']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['iepap_core_general_settings'])), 'save_general_settings')) {
					$iepap_core_error_general = '<strong class="err-msg">' . esc_html__('Error: Security check failed. Please reload the page and try again.', 'import-export-posts-and-pages') . '</strong>';
				} else {
					IEPAP_CORE_Setting::iepap_core_update_settings();
					// Show sheet creation/update failures in the standard alert instead of the success message.
					if (property_exists('IEPAP_CORE_Setting', 'iepap_core_settings_error') && '' !== (string) IEPAP_CORE_Setting::$iepap_core_settings_error) {
						$iepap_core_error_general = '<strong class="err-msg">' . esc_html(IEPAP_CORE_Setting::$iepap_core_settings_error) . '</strong>';
					}
				}
			}
		} elseif (isset($_GET['tab']) && 'general-settings' === (string) sanitize_text_field(wp_unslash($_GET['tab']))) {
			if (isset($_POST['submit'])) {
				if (!isset($_POST['iepap_core_general_settings']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['iepap_core_general_settings'])), 'save_general_settings')) {
					$iepap_core_error_general = '<div class=""><strong class="err-msg">' . esc_html__('Error: Security check failed. Please reload the page and try again.', 'import-export-posts-and-pages') . '</strong>';
				} else {
					IEPAP_CORE_General::iepap_core_update_general_settings();
				}
			}
		}

		$iepap_core_google_settings_value = IEPAP_CORE_Setting::iepap_core_option('iepap_core_google_settings');

		$oauth_mode = IEPAP_CORE_Google_API_Functions::iepap_core_get_oauth_mode();
		if ( 'direct' === $oauth_mode ) {
			$has_token = ! empty( self::$instance_api->iepap_core_option( 'iepap_core_google_accessToken' ) );
		} else {
			$has_token = ! empty( $iepap_core_google_settings_value[2] );
		}

		if ($has_token) {
			if (!self::$instance_api->checkcredenatials()) {
				$iepap_core_error = self::$instance_api->getClient(1);
				if ('Invalid token format' === (string) $iepap_core_error) {
					$iepap_core_error = '<div class=""><strong class="err-msg">' . esc_html__('Error: Invalid token. Disconnect and connect your Google account again.', 'import-export-posts-and-pages') . '</strong></div>';
				} elseif (!is_string($iepap_core_error) || '' === trim($iepap_core_error)) {
					$iepap_core_error = '<div class=""><strong class="err-msg">' . esc_html__('Error: Could not connect to Google Sheets. Please disconnect and connect again.', 'import-export-posts-and-pages') . '</strong></div>';
				} else {
					/* translators: %s: Error message */
					$iepap_core_error = '<div class=""><strong class="err-msg">' . sprintf(esc_html__('Error: %s', 'import-export-posts-and-pages'), esc_html($iepap_core_error)) . '</strong></div>';
				}
				$iepap_core_token_error = true;
			}
		}


		if (empty($iepap_core_error) && $enable && $has_token) {
			try {
				// Fetched once per request and reused by the settings views below.
				$spreadsheets_list = self::$instance_api->get_spreadsheet_listing();
				if ( false === $spreadsheets_list ) {
					throw new \Exception( (string) self::$instance_api::$last_error );
				}

				// Verify the Sheets API is enabled with a lightweight probe. A successful probe is cached for
				// 10 minutes per connection so each settings page load does not repeat the extra Google request.
				$iepap_core_probe_key = 'iepap_core_sheets_api_probe_' . md5( wp_json_encode( array( $oauth_mode, $iepap_core_google_settings_value ) ) );
				if ( 'ok' !== get_transient( $iepap_core_probe_key ) ) {
					$test_sheet = self::$instance_api->get_sheet_listing( 'wpss-core-sheets-api-connection-test' );
					$error_msg  = ( false === $test_sheet ) ? (string) self::$instance_api::$last_error : '';
					$error      = ( '' !== $error_msg ) ? json_decode( $error_msg, true ) : null;
					$reason     = '';
					if ( is_array( $error ) && isset( $error['error'] ) && is_array( $error['error'] ) ) {
						$errors = ( isset( $error['error']['errors'] ) && is_array( $error['error']['errors'] ) ) ? $error['error']['errors'] : array();
						foreach ( $errors as $err ) {
							$reason = ( is_array( $err ) && isset( $err['reason'] ) ) ? (string) $err['reason'] : '';
						}
					} elseif ( is_array( $error ) && isset( $error['error'] ) && is_scalar( $error['error'] ) ) {
						$reason = (string) $error['error'];
					}

					// Ignore 400/404 sheet-specific validation errors; only capture 403 API-disabled errors
					if ( 'accessNotConfigured' === (string) $reason || 'SERVICE_DISABLED' === (string) $reason || strpos( $error_msg, 'SERVICE_DISABLED' ) !== false || strpos( $error_msg, 'disabled' ) !== false || strpos( $error_msg, 'accessNotConfigured' ) !== false ) {
						throw new \Exception( $error_msg );
					}
					set_transient( $iepap_core_probe_key, 'ok', 10 * MINUTE_IN_SECONDS );
				}
			} catch (\Exception $e) {

				$error_msg = (string) $e->getMessage();
				$error = ( '' !== $error_msg ) ? json_decode($error_msg, true) : null;
				$reason = '';

				if (is_array($error) && isset($error['error']) && is_array($error['error'])) {
					$errors = (isset($error['error']['errors']) && is_array($error['error']['errors'])) ? $error['error']['errors'] : array();
					foreach ( $errors as $err ) {
						$reason = ( is_array( $err ) && isset( $err['reason'] ) ) ? (string) $err['reason'] : '';
					}
				} elseif (is_array($error) && isset($error['error']) && is_scalar($error['error'])) {
					$reason = (string) $error['error'];
				}
				if ('insufficientPermissions' === (string) $reason) {
					$iepap_core_error = '<div class=""><strong class="err-msg">' . esc_html__('Error: Insufficient permissions. Disconnect, then connect again and allow all requested permissions.', 'import-export-posts-and-pages') . '</strong></div>';
				}
				if ('accessNotConfigured' === (string) $reason || 'SERVICE_DISABLED' === (string) $reason || strpos( $error_msg, 'SERVICE_DISABLED' ) !== false || strpos( $error_msg, 'disabled' ) !== false || strpos( $error_msg, 'accessNotConfigured' ) !== false) {
					$iepap_core_error = '<div class=""><strong class="err-msg">' . sprintf(
						/* translators: %s: Link to the Google Sheets API Settings documentation */
						esc_html__('Error: Access not configured. Please enable the Google Sheets API and Google Drive API. Follow the %s to enable the APIs.', 'import-export-posts-and-pages'),
						'<a target="_blank" href="' . esc_url(self::$doc_sheet_setting) . '" style="color:#000;" rel="noopener noreferrer">' . esc_html__('Google Sheets API Settings documentation', 'import-export-posts-and-pages') . '</a>'
					) . '</strong></div>';
				}
				if ('forbidden' === (string) $reason) {
					$iepap_core_error = '<div class=""><strong class="err-msg">' . esc_html__('The connected Google account does not have access to the saved spreadsheet. Please use a different spreadsheet.', 'import-export-posts-and-pages') . '</strong></div>';
				}
				if (empty($iepap_core_error) && '' !== (string) $reason) {
					$iepap_core_error = '<div class=""><strong class="err-msg">' . esc_html__('Error: Invalid credentials. Disconnect and connect again.', 'import-export-posts-and-pages') . '</strong></div>';
				}
				if (empty($iepap_core_error)) {
					$iepap_core_error = '<div class=""><strong class="err-msg">' . esc_html__('Error: Could not connect to Google Sheets. Please disconnect and connect again.', 'import-export-posts-and-pages') . '</strong></div>';
				}
				$iepap_core_token_error = true;
			}
		}
		$show_settings = false;
		if (false === (bool) $iepap_core_token_error && $enable && $has_token) {
			$show_settings = true;
		}

		$disbledbtn = '';
		if (!$enable) {
			$disbledbtn = 'disabled';
		}

		$get_tab = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['tab'] ) ) {
			$get_tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} elseif ( isset( $_GET['navtab'] ) ) {
			$get_tab = sanitize_key( wp_unslash( $_GET['navtab'] ) );
		}

		$show_tab = 'dashboard';

		if ( 'iepap-core-nav-dashboard' === $get_tab || 'dashboard' === $get_tab ) {
			$show_tab = 'dashboard';
		} elseif ( 'iepap-core-nav-googleapi' === $get_tab || 'googleapi' === $get_tab || 'api' === $get_tab || $iepap_core_token_error || isset( $_GET['error'] ) ) {
			$show_tab = 'api';
		} elseif ( ( 'iepap-core-nav-settings' === $get_tab || 'settings' === $get_tab || in_array( $get_tab, array( 'post-settings', 'user-settings', 'general-settings' ), true ) ) && $show_settings ) {
			$show_tab = 'settings';
		} elseif ( 'iepap-core-nav-freevspro' === $get_tab || 'freevspro' === $get_tab ) {
			$show_tab = 'freevspro';
		} elseif ( true === $show_settings ) {
			$show_tab = 'settings';
		} else {
			$show_tab = 'dashboard';
		}

		?>

		<!-- .wrap -->
		<div class="iepap-core-main-wrap">
			<div class="iepap_core_order_top_header"> <!-- ONLY this will be hidden -->
				<div class="iepap_core_top_header_content_wrapper">
					<p class="iepap_core_top_header_text">
						<?php
						echo wp_kses(
							sprintf(
								/* translators: %s: Upgrade URL */
								__('You\'re using our free version. To unlock more features, <a href="%s" target="_blank" rel="noopener noreferrer">upgrade to Pro</a> &rarr;', 'import-export-posts-and-pages'),
								esc_url(IEPAP_CORE_PRO_VERSION_BUY_URL)
							),
							array(
								'a' => array(
									'href'   => array(),
									'target' => array(),
									'rel'    => array(),
								),
							)
						);
						?>
					</p>
				</div>
				<button type="button" class="iepap_core_close_btn" onclick="iepapCoreCloseTopHeader()">&times;</button>
			</div>
			<div class="iepap-core-header-main">
				<div class="container">
					<div class="iepap-core-header-section">
						<div class="iepap-core-header-left">
							<div class="iepap-core-logo-section">
								<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/logo.svg?ver=' . IEPAP_CORE_VERSION); ?>"
									alt="<?php esc_attr_e('WPSyncSheets logo', 'import-export-posts-and-pages'); ?>">
							</div>
							<div class="iepap-core-nav-top">
								<ul>
									<li>
										<button type="button" class="navtablinks iepap-core-nav-dashboard <?php
										if ('dashboard' === $show_tab) {
											echo ' active';
										}
										?>" onclick="iepapCoreNavTab(event, 'iepap-core-nav-dashboard')">
											<svg width="18" height="18" viewBox="0 0 18 18" fill="none"
												xmlns="http://www.w3.org/2000/svg">
												<g clip-path="url(#clip0_269_64)">
													<path
														d="M6.75 0.462891C7.73721 0.462891 8.53711 1.26279 8.53711 2.25V8.4375C8.53711 9.42471 7.73721 10.2246 6.75 10.2246H2.25C1.26279 10.2246 0.462891 9.42471 0.462891 8.4375V2.25C0.462891 1.26279 1.26279 0.462891 2.25 0.462891H6.75ZM2.25 1.78711C1.99457 1.78711 1.78711 1.99457 1.78711 2.25V8.4375C1.78711 8.69294 1.99457 8.90039 2.25 8.90039H6.75C7.00544 8.90039 7.21289 8.69294 7.21289 8.4375V2.25C7.21289 1.99457 7.00544 1.78711 6.75 1.78711H2.25Z"
														fill="#64748B" stroke="#64748B" stroke-width="0.2" />
													<path
														d="M15.75 7.77539C16.7372 7.77539 17.5371 8.57529 17.5371 9.5625V15.75C17.5371 16.7372 16.7372 17.5371 15.75 17.5371H11.25C10.2628 17.5371 9.46289 16.7372 9.46289 15.75V9.5625C9.46289 8.57529 10.2628 7.77539 11.25 7.77539H15.75ZM11.25 9.09961C10.9946 9.09961 10.7871 9.30706 10.7871 9.5625V15.75C10.7871 16.0054 10.9946 16.2129 11.25 16.2129H15.75C16.0054 16.2129 16.2129 16.0054 16.2129 15.75V9.5625C16.2129 9.30706 16.0054 9.09961 15.75 9.09961H11.25Z"
														fill="#64748B" stroke="#64748B" stroke-width="0.2" />
													<path
														d="M6.75 11.1504C7.73721 11.1504 8.53711 11.9503 8.53711 12.9375V15.75C8.53711 16.7372 7.73721 17.5371 6.75 17.5371H2.25C1.26279 17.5371 0.462891 16.7372 0.462891 15.75V12.9375C0.462891 11.9503 1.26279 11.1504 2.25 11.1504H6.75ZM2.25 12.4746C1.99457 12.4746 1.78711 12.6821 1.78711 12.9375V15.75C1.78711 16.0054 1.99457 16.2129 2.25 16.2129H6.75C7.00544 16.2129 7.21289 16.0054 7.21289 15.75V12.9375C7.21289 12.6821 7.00544 12.4746 6.75 12.4746H2.25Z"
														fill="#64748B" stroke="#64748B" stroke-width="0.2" />
													<path
														d="M15.75 0.462891C16.7372 0.462891 17.5371 1.26279 17.5371 2.25V5.0625C17.5371 6.04971 16.7372 6.84961 15.75 6.84961H11.25C10.2628 6.84961 9.46289 6.04971 9.46289 5.0625V2.25C9.46289 1.26279 10.2628 0.462891 11.25 0.462891H15.75ZM11.25 1.78711C10.9946 1.78711 10.7871 1.99457 10.7871 2.25V5.0625C10.7871 5.31794 10.9946 5.52539 11.25 5.52539H15.75C16.0054 5.52539 16.2129 5.31794 16.2129 5.0625V2.25C16.2129 1.99457 16.0054 1.78711 15.75 1.78711H11.25Z"
														fill="#64748B" stroke="#64748B" stroke-width="0.2" />
												</g>
												<defs>
													<clipPath id="clip0_269_64">
														<rect width="18" height="18" fill="white" />
													</clipPath>
												</defs>
											</svg>
											<?php esc_html_e('Dashboard', 'import-export-posts-and-pages'); ?>
										</button>
									</li>
									<li>
										<button type="button" class="navtablinks iepap-core-nav-googleapi <?php
										if ('api' === $show_tab) {
											echo ' active';
										}
										?>" onclick="iepapCoreNavTab(event, 'iepap-core-nav-googleapi')">
											<svg width="21" height="19" viewBox="0 0 21 19" fill="none"
												xmlns="http://www.w3.org/2000/svg">
												<path
													d="M5.21777 19C3.83444 19 2.65527 18.5125 1.68027 17.5375C0.705273 16.5625 0.217773 15.3833 0.217773 14C0.217773 12.7833 0.59694 11.7208 1.35527 10.8125C2.11361 9.90417 3.06777 9.33333 4.21777 9.1V11.175C3.63444 11.375 3.15527 11.7333 2.78027 12.25C2.40527 12.7667 2.21777 13.35 2.21777 14C2.21777 14.8333 2.50944 15.5417 3.09277 16.125C3.67611 16.7083 4.38444 17 5.21777 17C6.05111 17 6.75944 16.7083 7.34277 16.125C7.92611 15.5417 8.21777 14.8333 8.21777 14V13H14.0928C14.2261 12.85 14.3886 12.7292 14.5803 12.6375C14.7719 12.5458 14.9844 12.5 15.2178 12.5C15.6344 12.5 15.9886 12.6458 16.2803 12.9375C16.5719 13.2292 16.7178 13.5833 16.7178 14C16.7178 14.4167 16.5719 14.7708 16.2803 15.0625C15.9886 15.3542 15.6344 15.5 15.2178 15.5C14.9844 15.5 14.7719 15.4542 14.5803 15.3625C14.3886 15.2708 14.2261 15.15 14.0928 15H10.1178C9.88444 16.15 9.31361 17.1042 8.40527 17.8625C7.49694 18.6208 6.43444 19 5.21777 19ZM15.2178 19C14.2844 19 13.4386 18.7708 12.6803 18.3125C11.9219 17.8542 11.3261 17.25 10.8928 16.5H13.5678C13.8011 16.6667 14.0594 16.7917 14.3428 16.875C14.6261 16.9583 14.9178 17 15.2178 17C16.0511 17 16.7594 16.7083 17.3428 16.125C17.9261 15.5417 18.2178 14.8333 18.2178 14C18.2178 13.1667 17.9261 12.4583 17.3428 11.875C16.7594 11.2917 16.0511 11 15.2178 11C14.8844 11 14.5761 11.0458 14.2928 11.1375C14.0094 11.2292 13.7428 11.3667 13.4928 11.55L10.4428 6.475C10.0928 6.40833 9.80111 6.24167 9.56777 5.975C9.33444 5.70833 9.21777 5.38333 9.21777 5C9.21777 4.58333 9.36361 4.22917 9.65527 3.9375C9.94694 3.64583 10.3011 3.5 10.7178 3.5C11.1344 3.5 11.4886 3.64583 11.7803 3.9375C12.0719 4.22917 12.2178 4.58333 12.2178 5V5.2125C12.2178 5.27083 12.2011 5.34167 12.1678 5.425L14.3428 9.075C14.4761 9.04167 14.6178 9.02083 14.7678 9.0125C14.9178 9.00417 15.0678 9 15.2178 9C16.6011 9 17.7803 9.4875 18.7553 10.4625C19.7303 11.4375 20.2178 12.6167 20.2178 14C20.2178 15.3833 19.7303 16.5625 18.7553 17.5375C17.7803 18.5125 16.6011 19 15.2178 19ZM5.21777 15.5C4.80111 15.5 4.44694 15.3542 4.15527 15.0625C3.86361 14.7708 3.71777 14.4167 3.71777 14C3.71777 13.6333 3.83444 13.3167 4.06777 13.05C4.30111 12.7833 4.58444 12.6083 4.91777 12.525L7.26777 8.625C6.78444 8.175 6.40527 7.6375 6.13027 7.0125C5.85527 6.3875 5.71777 5.71667 5.71777 5C5.71777 3.61667 6.20527 2.4375 7.18027 1.4625C8.15527 0.4875 9.33444 0 10.7178 0C12.1011 0 13.2803 0.4875 14.2553 1.4625C15.2303 2.4375 15.7178 3.61667 15.7178 5H13.7178C13.7178 4.16667 13.4261 3.45833 12.8428 2.875C12.2594 2.29167 11.5511 2 10.7178 2C9.88444 2 9.17611 2.29167 8.59277 2.875C8.00944 3.45833 7.71777 4.16667 7.71777 5C7.71777 5.71667 7.93444 6.34583 8.36777 6.8875C8.80111 7.42917 9.35111 7.775 10.0178 7.925L6.64277 13.55C6.67611 13.6333 6.69694 13.7083 6.70527 13.775C6.71361 13.8417 6.71777 13.9167 6.71777 14C6.71777 14.4167 6.57194 14.7708 6.28027 15.0625C5.98861 15.3542 5.63444 15.5 5.21777 15.5Z"
													fill="#64748B" />
											</svg>

											<?php esc_html_e('API Integration', 'import-export-posts-and-pages'); ?>
										</button>
									</li>
										<li class="<?php echo $show_settings ? '' : 'iepap-core-settings-disabled-wrap'; ?>" <?php echo $show_settings ? '' : 'title="' . esc_attr__( 'Please connect the API integration first.', 'import-export-posts-and-pages' ) . '"'; ?>>
											<button type="button" class="navtablinks iepap-core-nav-settings <?php
											if ('settings' === $show_tab) {
												echo ' active';
											}
											if ( ! $show_settings ) {
												echo ' disabled';
											}
											?>" <?php echo $show_settings ? 'onclick="iepapCoreNavTab(event, \'iepap-core-nav-settings\')"' : 'disabled="disabled" aria-disabled="true"'; ?>>
												<svg width="21" height="20" viewBox="0 0 21 20" fill="none"
													xmlns="http://www.w3.org/2000/svg">
													<path
														d="M7.46797 20L7.06797 16.8C6.8513 16.7167 6.64714 16.6167 6.45547 16.5C6.2638 16.3833 6.0763 16.2583 5.89297 16.125L2.91797 17.375L0.167969 12.625L2.74297 10.675C2.7263 10.5583 2.71797 10.4458 2.71797 10.3375V9.6625C2.71797 9.55417 2.7263 9.44167 2.74297 9.325L0.167969 7.375L2.91797 2.625L5.89297 3.875C6.0763 3.74167 6.26797 3.61667 6.46797 3.5C6.66797 3.38333 6.86797 3.28333 7.06797 3.2L7.46797 0H12.968L13.368 3.2C13.5846 3.28333 13.7888 3.38333 13.9805 3.5C14.1721 3.61667 14.3596 3.74167 14.543 3.875L17.518 2.625L20.268 7.375L17.693 9.325C17.7096 9.44167 17.718 9.55417 17.718 9.6625V10.3375C17.718 10.4458 17.7013 10.5583 17.668 10.675L20.243 12.625L17.493 17.375L14.543 16.125C14.3596 16.2583 14.168 16.3833 13.968 16.5C13.768 16.6167 13.568 16.7167 13.368 16.8L12.968 20H7.46797ZM10.268 13.5C11.2346 13.5 12.0596 13.1583 12.743 12.475C13.4263 11.7917 13.768 10.9667 13.768 10C13.768 9.03333 13.4263 8.20833 12.743 7.525C12.0596 6.84167 11.2346 6.5 10.268 6.5C9.28464 6.5 8.45547 6.84167 7.78047 7.525C7.10547 8.20833 6.76797 9.03333 6.76797 10C6.76797 10.9667 7.10547 11.7917 7.78047 12.475C8.45547 13.1583 9.28464 13.5 10.268 13.5Z"
														fill="#64748B" />
												</svg>
												<?php esc_html_e('Settings', 'import-export-posts-and-pages'); ?>
											</button>
										</li>
									<li>
										<button type="button" class="navtablinks iepap-core-nav-freevspro <?php
										if ('freevspro' === $show_tab) {
											echo ' active';
										}
										?>"
											onclick="iepapCoreNavTab(event, 'iepap-core-nav-freevspro')">
											<svg width="21" height="21" viewBox="0 0 18 18" fill="none"
												xmlns="http://www.w3.org/2000/svg">
												<path
													d="M6.53411 8.4773H3.94319C3.42782 8.4773 2.93357 8.27257 2.56915 7.90815C2.20473 7.54373 2 7.04948 2 6.53411V3.94319C2 3.42782 2.20473 2.93357 2.56915 2.56915C2.93357 2.20473 3.42782 2 3.94319 2H6.53411C7.04948 2 7.54373 2.20473 7.90815 2.56915C8.27257 2.93357 8.4773 3.42782 8.4773 3.94319V6.53411C8.4773 7.04948 8.27257 7.54373 7.90815 7.90815C7.54373 8.27257 7.04948 8.4773 6.53411 8.4773ZM3.94319 3.29546C3.7714 3.29546 3.60665 3.3637 3.48518 3.48518C3.3637 3.60665 3.29546 3.7714 3.29546 3.94319V6.53411C3.29546 6.7059 3.3637 6.87065 3.48518 6.99212C3.60665 7.1136 3.7714 7.18184 3.94319 7.18184H6.53411C6.7059 7.18184 6.87065 7.1136 6.99212 6.99212C7.1136 6.87065 7.18184 6.7059 7.18184 6.53411V3.94319C7.18184 3.7714 7.1136 3.60665 6.99212 3.48518C6.87065 3.3637 6.7059 3.29546 6.53411 3.29546H3.94319ZM14.3069 8.4773H11.716C11.2006 8.4773 10.7063 8.27257 10.3419 7.90815C9.97749 7.54373 9.77276 7.04948 9.77276 6.53411V3.94319C9.77276 3.42782 9.97749 2.93357 10.3419 2.56915C10.7063 2.20473 11.2006 2 11.716 2H14.3069C14.8222 2 15.3165 2.20473 15.6809 2.56915C16.0453 2.93357 16.2501 3.42782 16.2501 3.94319V6.53411C16.2501 7.04948 16.0453 7.54373 15.6809 7.90815C15.3165 8.27257 14.8222 8.4773 14.3069 8.4773ZM11.716 3.29546C11.5442 3.29546 11.3794 3.3637 11.2579 3.48518C11.1365 3.60665 11.0682 3.7714 11.0682 3.94319V6.53411C11.0682 6.7059 11.1365 6.87065 11.2579 6.99212C11.3794 7.1136 11.5442 7.18184 11.716 7.18184H14.3069C14.4787 7.18184 14.6434 7.1136 14.7649 6.99212C14.8864 6.87065 14.9546 6.7059 14.9546 6.53411V3.94319C14.9546 3.7714 14.8864 3.60665 14.7649 3.48518C14.6434 3.3637 14.4787 3.29546 14.3069 3.29546H11.716ZM6.53411 16.2501H3.94319C3.42782 16.2501 2.93357 16.0453 2.56915 15.6809C2.20473 15.3165 2 14.8222 2 14.3069V11.716C2 11.2006 2.20473 10.7063 2.56915 10.3419C2.93357 9.97749 3.42782 9.77276 3.94319 9.77276H6.53411C7.04948 9.77276 7.54373 9.97749 7.90815 10.3419C8.27257 10.7063 8.4773 11.2006 8.4773 11.716V14.3069C8.4773 14.8222 8.27257 15.3165 7.90815 15.6809C7.54373 16.0453 7.04948 16.2501 6.53411 16.2501ZM3.94319 11.0682C3.7714 11.0682 3.60665 11.1365 3.48518 11.2579C3.3637 11.3794 3.29546 11.5442 3.29546 11.716V14.3069C3.29546 14.4787 3.3637 14.6434 3.48518 14.7649C3.60665 14.8864 3.7714 14.9546 3.94319 14.9546H6.53411C6.7059 14.9546 6.87065 14.8864 6.99212 14.7649C7.1136 14.6434 7.18184 14.4787 7.18184 14.3069V11.716C7.18184 11.5442 7.1136 11.3794 6.99212 11.2579C6.87065 11.1365 6.7059 11.0682 6.53411 11.0682H3.94319ZM14.3069 16.2501H11.716C11.2006 16.2501 10.7063 16.0453 10.3419 15.6809C9.97749 15.3165 9.77276 14.8222 9.77276 14.3069V11.716C9.77276 11.2006 9.97749 10.7063 10.3419 10.3419C10.7063 9.97749 11.2006 9.77276 11.716 9.77276H14.3069C14.8222 9.77276 15.3165 9.97749 15.6809 10.3419C16.0453 10.7063 16.2501 11.2006 16.2501 11.716V14.3069C16.2501 14.8222 16.0453 15.3165 15.6809 15.6809C15.3165 16.0453 14.8222 16.2501 14.3069 16.2501ZM11.716 11.0682C11.5442 11.0682 11.3794 11.1365 11.2579 11.2579C11.1365 11.3794 11.0682 11.5442 11.0682 11.716V14.3069C11.0682 14.4787 11.1365 14.6434 11.2579 14.7649C11.3794 14.8864 11.5442 14.9546 11.716 14.9546H14.3069C14.4787 14.9546 14.6434 14.8864 14.7649 14.7649C14.8864 14.6434 14.9546 14.4787 14.9546 14.3069V11.716C14.9546 11.5442 14.8864 11.3794 14.7649 11.2579C14.6434 11.1365 14.4787 11.0682 14.3069 11.0682H11.716Z"
													fill="#64748B" />
											</svg>
											<?php esc_html_e('Free vs Pro', 'import-export-posts-and-pages'); ?>
										</button>
									</li>
								</ul>
							</div>
						</div>
						<div class="iepap-core-header-right">
							<ul class="iepap-core-header-links">
								<li class="version"><span><?php
								/* translators: %s: Plugin version */
								echo esc_html(sprintf(__('V%s', 'import-export-posts-and-pages'), IEPAP_CORE_VERSION));
								?></span></li>
								<li id="wpsscoreBtn">
									<a target="_blank" href="<?php echo esc_url(self::$documentation); ?>"
										rel="noopener noreferrer">
										<svg width="16" height="20" viewBox="0 0 15 19" fill="none"
											xmlns="http://www.w3.org/2000/svg">
											<path
												d="M4.61806 7.6H5.54167C5.78662 7.6 6.02155 7.49991 6.19476 7.32175C6.36797 7.14359 6.46528 6.90196 6.46528 6.65C6.46528 6.39804 6.36797 6.15641 6.19476 5.97825C6.02155 5.80009 5.78662 5.7 5.54167 5.7H4.61806C4.3731 5.7 4.13817 5.80009 3.96496 5.97825C3.79175 6.15641 3.69444 6.39804 3.69444 6.65C3.69444 6.90196 3.79175 7.14359 3.96496 7.32175C4.13817 7.49991 4.3731 7.6 4.61806 7.6ZM4.61806 9.5C4.3731 9.5 4.13817 9.60009 3.96496 9.77825C3.79175 9.95641 3.69444 10.198 3.69444 10.45C3.69444 10.702 3.79175 10.9436 3.96496 11.1218C4.13817 11.2999 4.3731 11.4 4.61806 11.4H10.1597C10.4047 11.4 10.6396 11.2999 10.8128 11.1218C10.986 10.9436 11.0833 10.702 11.0833 10.45C11.0833 10.198 10.986 9.95641 10.8128 9.77825C10.6396 9.60009 10.4047 9.5 10.1597 9.5H4.61806ZM14.7778 6.593C14.7682 6.50573 14.7496 6.41975 14.7224 6.3365V6.251C14.678 6.15332 14.6187 6.06353 14.5469 5.985L9.00521 0.285C8.92886 0.211105 8.84156 0.150177 8.7466 0.1045C8.71903 0.100472 8.69104 0.100472 8.66347 0.1045C8.56965 0.0491542 8.46603 0.013627 8.35868 0H2.77083C2.03596 0 1.33119 0.300267 0.811558 0.834746C0.291926 1.36922 0 2.09413 0 2.85V16.15C0 16.9059 0.291926 17.6308 0.811558 18.1653C1.33119 18.6997 2.03596 19 2.77083 19H12.0069C12.7418 19 13.4466 18.6997 13.9662 18.1653C14.4859 17.6308 14.7778 16.9059 14.7778 16.15V6.65C14.7778 6.65 14.7778 6.65 14.7778 6.593ZM9.23611 3.2395L11.6283 5.7H10.1597C9.91477 5.7 9.67984 5.59991 9.50663 5.42175C9.33342 5.24359 9.23611 5.00196 9.23611 4.75V3.2395ZM12.9306 16.15C12.9306 16.402 12.8332 16.6436 12.66 16.8218C12.4868 16.9999 12.2519 17.1 12.0069 17.1H2.77083C2.52588 17.1 2.29095 16.9999 2.11774 16.8218C1.94453 16.6436 1.84722 16.402 1.84722 16.15V2.85C1.84722 2.59804 1.94453 2.35641 2.11774 2.17825C2.29095 2.00009 2.52588 1.9 2.77083 1.9H7.38889V4.75C7.38889 5.50587 7.68081 6.23078 8.20045 6.76525C8.72008 7.29973 9.42485 7.6 10.1597 7.6H12.9306V16.15ZM10.1597 13.3H4.61806C4.3731 13.3 4.13817 13.4001 3.96496 13.5782C3.79175 13.7564 3.69444 13.998 3.69444 14.25C3.69444 14.502 3.79175 14.7436 3.96496 14.9218C4.13817 15.0999 4.3731 15.2 4.61806 15.2H10.1597C10.4047 15.2 10.6396 15.0999 10.8128 14.9218C10.986 14.7436 11.0833 14.502 11.0833 14.25C11.0833 13.998 10.986 13.7564 10.8128 13.5782C10.6396 13.4001 10.4047 13.3 10.1597 13.3Z"
												fill="#464D58" />
										</svg>
										<span
											class="tooltip-text"><?php esc_html_e('Documentation', 'import-export-posts-and-pages'); ?></span>
									</a>

								</li>
								<li>
									<a target="_blank" href="<?php echo esc_url(self::$submit_ticket); ?>"
										rel="noopener noreferrer">
										<svg width="20" height="20" viewBox="0 0 19 19" fill="none"
											xmlns="http://www.w3.org/2000/svg">
											<path
												d="M13.2708 2.87C13.5005 3.00037 13.7724 3.03464 14.0273 2.96532C14.2821 2.896 14.4992 2.72873 14.6311 2.5C14.7403 2.30736 14.9104 2.15639 15.1146 2.07078C15.3188 1.98517 15.5457 1.96975 15.7597 2.02694C15.9736 2.08414 16.1626 2.21071 16.2968 2.38681C16.4311 2.56291 16.5031 2.77858 16.5015 3C16.5015 3.26522 16.3961 3.51957 16.2086 3.70711C16.021 3.89464 15.7666 4 15.5013 4C15.236 4 14.9816 4.10536 14.794 4.29289C14.6065 4.48043 14.5011 4.73478 14.5011 5C14.5011 5.26522 14.6065 5.51957 14.794 5.70711C14.9816 5.89464 15.236 6 15.5013 6C16.0279 5.99966 16.5452 5.86075 17.0011 5.59723C17.4571 5.33371 17.8356 4.95486 18.0987 4.49875C18.3618 4.04264 18.5002 3.52533 18.5 2.9988C18.4998 2.47227 18.361 1.95507 18.0975 1.49917C17.834 1.04326 17.4552 0.664718 16.9991 0.401563C16.5429 0.138409 16.0255 -8.42941e-05 15.4989 3.84915e-08C14.9723 8.43711e-05 14.4549 0.138743 13.9989 0.402044C13.5428 0.665344 13.1641 1.04401 12.9008 1.5C12.8346 1.61413 12.7917 1.74022 12.7745 1.871C12.7574 2.00178 12.7662 2.13466 12.8006 2.262C12.835 2.38934 12.8943 2.50862 12.975 2.61297C13.0557 2.71732 13.1562 2.80467 13.2708 2.87ZM17.5717 10C17.3092 9.96593 17.0438 10.0373 16.8338 10.1985C16.6239 10.3597 16.4864 10.5976 16.4515 10.86C16.2416 12.5552 15.419 14.1151 14.1386 15.246C12.8583 16.3769 11.2085 17.0007 9.50006 17H3.90889L4.55903 16.35C4.74532 16.1626 4.84988 15.9092 4.84988 15.645C4.84988 15.3808 4.74532 15.1274 4.55903 14.94C3.58378 13.9611 2.92007 12.7156 2.65153 11.3603C2.38298 10.005 2.52159 8.60052 3.04992 7.32383C3.57824 6.04714 4.47263 4.95532 5.62044 4.18589C6.76825 3.41646 8.11813 3.00384 9.50006 3C9.76533 3 10.0197 2.89464 10.2073 2.70711C10.3949 2.51957 10.5003 2.26522 10.5003 2C10.5003 1.73478 10.3949 1.48043 10.2073 1.29289C10.0197 1.10536 9.76533 0.999999 9.50006 0.999999C7.80894 1.00705 6.15401 1.49024 4.72486 2.39419C3.29571 3.29815 2.15016 4.58632 1.41944 6.11112C0.688721 7.63592 0.40239 9.33568 0.593251 11.0157C0.784113 12.6956 1.44445 14.2879 2.4986 15.61L0.788246 17.29C0.64946 17.4306 0.555444 17.6092 0.518062 17.8032C0.48068 17.9972 0.501607 18.1979 0.578203 18.38C0.653238 18.5626 0.780663 18.7189 0.944417 18.8293C1.10817 18.9396 1.30093 18.999 1.49839 19H9.50006C11.692 19.0003 13.8087 18.201 15.4531 16.7521C17.0975 15.3031 18.1567 13.3041 18.4319 11.13C18.4502 10.9993 18.4424 10.8662 18.409 10.7385C18.3756 10.6107 18.3172 10.4909 18.2373 10.3858C18.1573 10.2808 18.0573 10.1926 17.9431 10.1264C17.8289 10.0602 17.7026 10.0172 17.5717 10ZM15.8814 7.07C15.6993 6.98945 15.4973 6.96508 15.3013 7L15.1212 7.06L14.9412 7.15L14.7912 7.28C14.7012 7.37215 14.6299 7.48081 14.5811 7.6C14.522 7.72473 14.4945 7.86212 14.5011 8C14.4982 8.13337 14.522 8.26597 14.5711 8.39C14.6228 8.51002 14.6976 8.61873 14.7912 8.71C14.8846 8.80268 14.9955 8.87601 15.1173 8.92577C15.2392 8.97553 15.3697 9.00076 15.5013 9C15.7666 9 16.021 8.89464 16.2086 8.70711C16.3961 8.51957 16.5015 8.26522 16.5015 8C16.5049 7.86882 16.4775 7.73868 16.4215 7.62C16.314 7.37971 16.1217 7.18745 15.8814 7.08V7.07Z"
												fill="#464D58" />
										</svg>
										<span
											class="tooltip-text"><?php esc_html_e('Support', 'import-export-posts-and-pages'); ?></span>
									</a>
								</li>
								<li>
									<a class="whatsNew-toggle" href="#">
										<svg width="17" height="18" viewBox="0 0 17 18" fill="none"
											xmlns="http://www.w3.org/2000/svg">
											<path
												d="M15.6111 1.5157e-07C15.4944 -6.7285e-05 15.3787 0.0231658 15.2709 0.0683712C15.163 0.113577 15.065 0.179867 14.9824 0.263454C14.8999 0.34704 14.8344 0.446282 14.7897 0.555505C14.7451 0.664729 14.7222 0.781791 14.7222 0.9V1.47305C13.9725 2.41418 13.025 3.17422 11.9487 3.69785C10.8723 4.22147 9.69415 4.4955 8.5 4.5H3.16667C2.45966 4.50078 1.78183 4.7855 1.2819 5.29167C0.781971 5.79785 0.500772 6.48415 0.5 7.2V9C0.500772 9.71584 0.781971 10.4021 1.2819 10.9083C1.78183 11.4145 2.45966 11.6992 3.16667 11.7H3.5967L1.46094 16.7458C1.4029 16.8826 1.37934 17.0319 1.39237 17.1803C1.40539 17.3286 1.45461 17.4714 1.53558 17.5957C1.61656 17.7201 1.72677 17.8221 1.85631 17.8927C1.98585 17.9632 2.13068 18.0001 2.27778 18H5.83333C6.00734 18.0001 6.17753 17.9484 6.32276 17.8514C6.46799 17.7543 6.58185 17.6162 6.65018 17.4542L9.07129 11.7342C10.1652 11.8155 11.231 12.123 12.203 12.6377C13.1749 13.1524 14.0323 13.8634 14.7222 14.7268V15.3C14.7222 15.5387 14.8159 15.7676 14.9826 15.9364C15.1493 16.1052 15.3754 16.2 15.6111 16.2C15.8469 16.2 16.073 16.1052 16.2396 15.9364C16.4063 15.7676 16.5 15.5387 16.5 15.3V0.9C16.5001 0.781791 16.4771 0.664728 16.4325 0.555504C16.3878 0.44628 16.3224 0.347037 16.2398 0.263451C16.1572 0.179865 16.0592 0.113574 15.9514 0.0683688C15.8435 0.0231639 15.7279 -6.84694e-05 15.6111 1.5157e-07ZM3.16667 9.9C2.93097 9.89984 2.70497 9.80497 2.5383 9.63622C2.37164 9.46747 2.27794 9.23864 2.27778 9V7.2C2.27794 6.96135 2.37164 6.73253 2.5383 6.56378C2.70497 6.39504 2.93097 6.30016 3.16667 6.3H4.05556V9.9H3.16667ZM5.2474 16.2H3.62587L5.53038 11.7H7.15191L5.2474 16.2ZM14.7222 12.1696C12.9696 10.7077 10.7708 9.90565 8.5 9.89995H5.83333V6.29995H8.5C10.7709 6.29408 12.9696 5.4919 14.7222 4.02985V12.1696Z"
												fill="#464D58" />
										</svg>
										<span
											class="tooltip-text"><?php esc_html_e('Changelog', 'import-export-posts-and-pages'); ?></span>
									</a>
								</li>
							</ul>
							<div class="whatsNew-block">
								<div class="block-header">
									<h3><?php esc_html_e('Changelog', 'import-export-posts-and-pages'); ?></h3>
									<button type="button" class="close-block">
										<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
											stroke="currentColor" aria-hidden="true" class="h-6 w-6">
											<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12">
											</path>
										</svg>
									</button>
								</div>
								<div class="iepap-core-block-content changeLog-conntent">
									<?php
									$changelog = self::iepap_core_get_plugin_changelog(IEPAP_CORE_PLUGIN_PATH);
									echo wp_kses_post($changelog);
									?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<!-- messages html -->
			<div class="alert-messages">
				<div class="container">
				</div>
			</div>
			<!-- messages html end-->
			<div class="iepap-core-tabs-main">

				<!-- DashBoard html start   -->
				<div id="iepap-core-nav-dashboard" class="navtabcontent vertical-tabs" <?php
				if ('dashboard' !== $show_tab) {
					echo "style='display:none;'";
				} else {
					echo "style='display:block;'";
				}
				?>>
					<div class="iepap-core-dashboard-container">

						<!-- Welcome html start -->
						<div class="iepap-core-dashboard-left-content">
							<div class="iepap-core-dashboard-navtabcontent">
								<!-- Header Section -->
								<div class="welcome-wpsyncsheets-section">
									<div class="welcome-data">
										<div class="welcome-title">
											<span><?php esc_html_e('Welcome to WPSyncSheets', 'import-export-posts-and-pages'); ?></span>
										</div>
										<p>
											<?php esc_html_e('WPSyncSheets Lite For Core is designed to simplify your workflow by syncing your WordPress data, such as posts and pages, directly with Google Sheets. To explore all its features, check out the official documentation and video tutorials.', 'import-export-posts-and-pages'); ?>
										</p>
									</div>
									<div class="unlock-pro-button-section">
										<a class="underline" href="javascript:void(0)"
											onclick="iepapCoreNavTabLetsBegin(event, 'iepap-core-nav-googleapi')">
											<?php esc_html_e("Let's Connect", 'import-export-posts-and-pages'); ?>
										</a>
									</div>
								</div>
							</div>

							<div class="iepap-core-setup-guide-navtabcontent">
								<!-- Header Section -->
								<div class="setup-guide-section">
									<div class="setup-guide-data">
										<div class="setup-guide-title">
											<span><?php esc_html_e('Setup Guide', 'import-export-posts-and-pages'); ?></span>
										</div>
										<p>
											<?php esc_html_e('Sync WordPress data with Google Sheets in real time, effortlessly and accurately.', 'import-export-posts-and-pages'); ?>
										</p>
									</div>
									<div class="setup-content-data">
										<div class="setup-row">
											<div class="google-api-setting-guide">
												<h1><?php esc_html_e('Connecting Google Account', 'import-export-posts-and-pages'); ?>
												</h1>
												<ul>
													<li><a href="<?php echo esc_url(self::$doc_sheet_setting); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('Google API Settings Guide', 'import-export-posts-and-pages'); ?></a>
													</li>
													<li><a href="<?php echo esc_url('https://www.wpsyncsheets.com/how-to-resolve-google-oauth-2-authorization-error-redirect_uri_mismatch/'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to resolve 400 redirect_uri_mismatch?', 'import-export-posts-and-pages'); ?></a>
													</li>
													<li><a href="<?php echo esc_url('https://docs.wpsyncsheets.com/wpss-core-faq/#appverified'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to resolve "This app isn\'t verified"?', 'import-export-posts-and-pages'); ?></a>
													</li>
													<li><a href="<?php echo esc_url('https://docs.wpsyncsheets.com/wpss-core-faq/#rangeexceed'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to resolve "range exceeds grid limits"?', 'import-export-posts-and-pages'); ?></a>
													</li>
												</ul>
											</div>
											<div class="google-api-setting-guide">
												<h1><?php esc_html_e('Export', 'import-export-posts-and-pages'); ?></h1>
												<ul>
													<li><a href="<?php echo esc_url('https://docs.wpsyncsheets.com/how-to-export-posts/'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to Export Posts?', 'import-export-posts-and-pages'); ?></a>
													</li>
													<li><a href="<?php echo esc_url('https://docs.wpsyncsheets.com/how-to-export-pages/'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to Export Pages?', 'import-export-posts-and-pages'); ?></a>
													</li>
													<li><a href="<?php echo esc_url('https://docs.wpsyncsheets.com/how-to-export-users/'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to Export Users?', 'import-export-posts-and-pages'); ?><span class="iepap-core-pro-tag" data-iepap-core-pro-feature="<?php esc_attr_e( 'Export Users', 'import-export-posts-and-pages' ); ?>"><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></span></a>
													</li>
												</ul>
											</div>
										</div>
										<div class="setup-row">
											<div class="google-api-setting-guide">
												<h1><?php esc_html_e('Import', 'import-export-posts-and-pages'); ?></h1>
												<ul>
													<li><a href="<?php echo esc_url('https://docs.wpsyncsheets.com/how-to-import-posts/'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to Import Posts?', 'import-export-posts-and-pages'); ?></a>
													</li>
													<li><a href="<?php echo esc_url('https://docs.wpsyncsheets.com/how-to-import-pages/'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to Import Pages?', 'import-export-posts-and-pages'); ?></a>
													</li>
													<li><a href="<?php echo esc_url('https://docs.wpsyncsheets.com/how-to-import-users/'); ?>"
															target="_blank"
															rel="noopener noreferrer"><?php esc_html_e('How to Import Users?', 'import-export-posts-and-pages'); ?><span class="iepap-core-pro-tag" data-iepap-core-pro-feature="<?php esc_attr_e( 'Import Users', 'import-export-posts-and-pages' ); ?>"><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></span></a>
													</li>
												</ul>
											</div>
										</div>
									</div>
								</div>
							</div>

						</div>

						<!-- Import Export plugin -->
						<!-- Import Export plugin -->
						<div class="iepap-dashboard-right-content">
							<div class="iepap-dashboard-related-plugins">
								<div class="iepap-import-export-plugins">
									<h1 class="import-export-title">
										<?php esc_html_e('Automated Sync for WordPress Data with Google Sheets', 'import-export-posts-and-pages'); ?>
									</h1>

									<!-- Gravity Form -->
									<div class="import-export-plugin-section">
										<div class="free-right-title">
											<span><?php esc_html_e('Free', 'import-export-posts-and-pages'); ?></span>
										</div>
										<div class="import-export-plugin-info">
											<div class="import-export-feature-img">
												<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/woocommerce-icon.svg'); ?>"
													alt="<?php esc_attr_e('WooCommerce icon', 'import-export-posts-and-pages'); ?>">
											</div>
											<div class="import-export-box-border">
												<div class="import-export-pro-content">
													<h1><?php esc_html_e('WPSyncSheets For WooCommerce', 'import-export-posts-and-pages'); ?>
													</h1>
												</div>
												<p class="text">
													<?php esc_html_e('Sync WooCommerce orders, products, and customers with Google Sheets. Automate data management through real-time imports and exports.', 'import-export-posts-and-pages'); ?>
												</p>

												<div class="import-export-button-section">
													<a class="underline"
														href="<?php echo esc_url('https://www.wpsyncsheets.com/wpsyncsheets-for-woocommerce/'); ?>"
														target="_blank" rel="noopener noreferrer">
														<?php echo esc_html__('Learn More', 'import-export-posts-and-pages'); ?>
													</a>
												</div>
											</div>
										</div>
									</div>

									<!-- Elementor -->
									<div class="import-export-plugin-section">
										<div class="free-left-title">
											<span><?php esc_html_e('Free', 'import-export-posts-and-pages'); ?></span>
										</div>
										<div class="import-export-plugin-info">
											<div class="import-export-box-border">
												<div class="import-export-pro-content">
													<h1><?php esc_html_e('WPSyncSheets For Elementor', 'import-export-posts-and-pages'); ?>
													</h1>
												</div>
												<p class="text">
													<?php esc_html_e('Sync Elementor Form submissions with Google Sheets. Automate data management through real-time imports and exports.', 'import-export-posts-and-pages'); ?>
												</p>

												<div class="import-export-button-section">
													<a class="underline"
														href="<?php echo esc_url('https://www.wpsyncsheets.com/wpsyncsheets-for-elementor/'); ?>"
														target="_blank" rel="noopener noreferrer">
														<?php echo esc_html__('Learn More', 'import-export-posts-and-pages'); ?>
													</a>
												</div>
											</div>
											<div class="import-export-feature-img">
												<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/Elementor-icon.svg'); ?>"
													alt="<?php esc_attr_e('Elementor icon', 'import-export-posts-and-pages'); ?>">
											</div>
										</div>
									</div>

									<!-- Contact Form -->
									<div class="import-export-plugin-section">
										<div class="free-right-title">
											<span><?php esc_html_e('Free', 'import-export-posts-and-pages'); ?></span>
										</div>
										<div class="import-export-plugin-info">
											<div class="import-export-feature-img">
												<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/GravityForms-icon.svg'); ?>"
													alt="<?php esc_attr_e('Gravity Forms icon', 'import-export-posts-and-pages'); ?>">
											</div>
											<div class="import-export-box-border">
												<div class="import-export-pro-content">
													<h1><?php esc_html_e('WPSyncSheets For Gravity Forms', 'import-export-posts-and-pages'); ?>
													</h1>
												</div>
												<p class="text">
													<?php esc_html_e('Sync Gravity Forms submissions with Google Sheets. Automate data management through real-time exports.', 'import-export-posts-and-pages'); ?>
												</p>

												<div class="import-export-button-section">
													<a class="underline"
														href="<?php echo esc_url('https://www.wpsyncsheets.com/wpsyncsheets-for-gravity-forms/'); ?>"
														target="_blank" rel="noopener noreferrer">
														<?php echo esc_html__('Learn More', 'import-export-posts-and-pages'); ?>
													</a>
												</div>
											</div>
										</div>
									</div>

									<!-- WPForms -->
									<div class="import-export-plugin-section">
										<div class="free-left-title">
											<span><?php esc_html_e('Free', 'import-export-posts-and-pages'); ?></span>
										</div>
										<div class="import-export-plugin-info">
											<div class="import-export-box-border">
												<div class="import-export-pro-content">
													<h1><?php esc_html_e('WPSyncSheets For WPForms', 'import-export-posts-and-pages'); ?>
													</h1>
												</div>
												<p class="text">
													<?php esc_html_e('Sync WPForms submissions with Google Sheets. Automate data management through real-time exports.', 'import-export-posts-and-pages'); ?>
												</p>
												<div class="import-export-button-section">
													<a class="underline"
														href="<?php echo esc_url('https://www.wpsyncsheets.com/wpsyncsheets-for-wpforms/'); ?>"
														target="_blank" rel="noopener noreferrer">
														<?php echo esc_html__('Learn More', 'import-export-posts-and-pages'); ?>
													</a>
												</div>
											</div>
											<div class="import-export-feature-img">
												<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/WPForms-icon.svg'); ?>"
													alt="<?php esc_attr_e('WPForms icon', 'import-export-posts-and-pages'); ?>">
											</div>
										</div>
									</div>

								</div>
							</div>
						</div>

					</div>
					<!-- Video Tutorial html start -->
					<div class="iepap-core-dashboard-bottom-content">
						<div class="iepap-core-dashboard-related-video">
							<!-- Header Section -->
							<div class="video-tutorial-section">
								<div class="video-title">
									<span><?php esc_html_e('Video Tutorials', 'import-export-posts-and-pages'); ?></span>
								</div>
								<div class="video-grid">
									<div class="video-item">
										<a href="#" class="play-icon" data-video-id="Z6-wzgpRlLE">
											<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/WPSyncSheets-Intro.jpg'); ?>"
												alt="<?php esc_attr_e('WPSyncSheets introduction video thumbnail', 'import-export-posts-and-pages'); ?>">
										</a>
									</div>
									<div class="video-item">
										<a href="#" class="play-icon" data-video-id="EFLcBu-Jgp8">
											<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/client-id-client-secret.jpg'); ?>"
												alt="<?php esc_attr_e('Client ID and client secret video thumbnail', 'import-export-posts-and-pages'); ?>">
										</a>
									</div>
								</div>
								<div id="video-popup">
									<div class="popup-inner">
										<span class="close">&times;</span>
										<div class="video-wrapper">
											<iframe id="youtube-video" src="" frameborder="0" allowfullscreen
												allow="autoplay"></iframe>
										</div>
									</div>
								</div>
							</div>

							<!-- Export Video Section -->
							<div class="export-video-tutorial-section">
								<div class="video-title">
									<span><?php esc_html_e('Export Video Tutorials', 'import-export-posts-and-pages'); ?></span>
								</div>
								<div class="video-grid">
									<div class="video-item">
										<a href="#" class="play-icon" data-video-id="U3Ut-TD-1_k">
											<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/export-wordpress-posts.jpg'); ?>"
												alt="<?php esc_attr_e('Export WordPress posts video thumbnail', 'import-export-posts-and-pages'); ?>">
										</a>
									</div>
									<div class="video-item">
										<a href="#" class="play-icon" data-video-id="gBALJKjKTiw">
											<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/export-wordpress-pages.jpg'); ?>"
												alt="<?php esc_attr_e('Export WordPress pages video thumbnail', 'import-export-posts-and-pages'); ?>">
										</a>
									</div>
								</div>
								<div id="video-popup">
									<div class="popup-inner">
										<span class="close">&times;</span>
										<div class="video-wrapper">
											<iframe id="youtube-video" src="" frameborder="0" allowfullscreen
												allow="autoplay"></iframe>
										</div>
									</div>
								</div>
							</div>
							<!-- Import Video Section -->
							<div class="import-video-tutorial-section">
								<div class="video-title">
									<span><?php esc_html_e('Import Video Tutorials', 'import-export-posts-and-pages'); ?></span>
								</div>
								<div class="video-grid">
									<div class="video-item">
										<a href="#" class="play-icon" data-video-id="yYb2Qnmn5gw">
											<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/import-wordpress-posts.jpg'); ?>"
												alt="<?php esc_attr_e('Import WordPress posts video thumbnail', 'import-export-posts-and-pages'); ?>">
										</a>
									</div>
								</div>
								<div id="video-popup">
									<div class="popup-inner">
										<span class="close">&times;</span>
										<div class="video-wrapper">
											<iframe id="youtube-video" src="" frameborder="0" allowfullscreen
												allow="autoplay"></iframe>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div id="iepap-core-nav-googleapi" class="navtabcontent vertical-tabs" <?php
				if ('api' !== $show_tab) {
					echo "style='display:none;'";
				} else {
					echo "style='display:block;'";
				}
				?>>
					<div id="googleapi-settings" class="iepap-core-navtabcontent">
						<?php
						$site_url = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';
						$site_url = str_replace('www.', '', $site_url);
						$is_connected = self::$instance_api->checkcredenatials();
						$oauth_mode = IEPAP_CORE_Google_API_Functions::iepap_core_get_oauth_mode();
						$google_email = self::$instance_api->get_google_account_email();
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended
						$error_code    = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
						// Same messages as the Setup Wizard API step: only known error codes are shown, never the raw ?error= text.
						$error_message = ( '' !== $error_code && method_exists( 'IEPAP_CORE_Setup_Wizard', 'get_connection_error_message' ) ) ? IEPAP_CORE_Setup_Wizard::get_connection_error_message( $error_code ) : '';
						
						$iepap_core_google_settings_value = self::$instance_api->iepap_core_option( 'iepap_core_google_settings' );
						$client_id = isset( $iepap_core_google_settings_value[0] ) ? $iepap_core_google_settings_value[0] : '';
						$client_secret = isset( $iepap_core_google_settings_value[1] ) ? $iepap_core_google_settings_value[1] : '';
						// One-click setup is the default when not connected; the saved mode only matters for an active connection.
						$show_direct = ( ! $is_connected || 'direct' === $oauth_mode );
						?>

						<div class="wpsslwp-settings-connection-container wpsslwp-wizard-step-content" data-oauth-mode="<?php echo esc_attr( $oauth_mode ); ?>">
							<h2><?php echo esc_html__('Connect Google Sheets API', 'import-export-posts-and-pages'); ?></h2>
							<p><?php echo esc_html__('Connect your WordPress site to Google Sheets to enable automated post and page synchronization.', 'import-export-posts-and-pages'); ?></p>

							<?php if ( ! empty( $error_message ) ) : ?>
								<div class="wpsslwp-wizard-alert error">
									<p><strong><?php esc_html_e( 'Connection Error:', 'import-export-posts-and-pages' ); ?></strong> <?php echo esc_html( $error_message ); ?></p>
								</div>
							<?php endif; ?>

							<div id="iepap-core-direct-setup-section" class="wpsslwp-api-section" style="<?php echo $show_direct ? '' : 'display: none;'; ?>">
								<div class="wpsslwp-connection-status <?php echo $is_connected ? 'connected' : 'ready'; ?>">
									<span class="status-indicator"></span>
									<span class="status-text">
										<?php if ( $is_connected ) : ?>
											<strong><?php esc_html_e( 'Google Sheets Connected', 'import-export-posts-and-pages' ); ?></strong>
										<?php else : ?>
											<strong><?php esc_html_e( 'Ready to connect', 'import-export-posts-and-pages' ); ?></strong>
										<?php endif; ?>
									</span>
								</div>

								<?php if ( $is_connected && ! empty( $google_email ) ) : ?>
									<div class="wpsslwp-connected-account-info">
										<span class="wpsslwp-account-email-label"><?php esc_html_e( 'Connected Account:', 'import-export-posts-and-pages' ); ?></span>
										<span class="wpsslwp-account-email"><?php echo esc_html( $google_email ); ?></span>
										<span class="wpsslwp-account-verified-icon">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;"><circle cx="12" cy="12" r="10"></circle><polyline points="8 12 11 15 16 9"></polyline></svg>
										</span>
									</div>
								<?php endif; ?>

								<div class="wpsslwp-api-actions">
									<?php if ( $is_connected ) : ?>
										<button type="button" id="iepap-core-api-reset" class="wpsslwp-button wpsslwp-button-danger"><?php esc_html_e( 'Disconnect', 'import-export-posts-and-pages' ); ?></button>
									<?php else : ?>
										<button type="button" id="iepap-core-api-connect-direct" class="wpsslwp-button wpsslwp-button-primary wpsslwp-button-large">
											<?php esc_html_e( 'Connect with Google', 'import-export-posts-and-pages' ); ?>
										</button>
									<?php endif; ?>
								</div>

								<?php if ( ! $is_connected && ! ( class_exists( 'IEPAP_CORE_Live_Preview' ) && IEPAP_CORE_Live_Preview::active() ) ) : // Not in a Live Preview: own credentials cannot return to a preview site. ?>
									<div class="wpsslwp-advanced-toggle-container">
										<h4><?php esc_html_e( 'Advanced Setup', 'import-export-posts-and-pages' ); ?></h4>
										<p><?php esc_html_e( 'For users who already have their own Google OAuth credentials.', 'import-export-posts-and-pages' ); ?></p>
										<button type="button" id="iepap-core-toggle-to-manual" class="wpsslwp-button wpsslwp-button-secondary">
											<?php esc_html_e( 'Use Manual Setup', 'import-export-posts-and-pages' ); ?>
										</button>
									</div>
								<?php endif; ?>
							</div>

							<div id="iepap-core-manual-setup-section" class="wpsslwp-api-section" style="<?php echo $show_direct ? 'display: none;' : ''; ?>">
								<div class="wpsslwp-connection-status <?php echo $is_connected ? 'connected' : 'disconnected'; ?>">
									<span class="status-indicator"></span>
									<span class="status-text">
										<?php if ( $is_connected ) : ?>
											<strong><?php esc_html_e( 'Google Sheets Connected', 'import-export-posts-and-pages' ); ?></strong>
										<?php else : ?>
											<strong><?php esc_html_e( 'Not Connected', 'import-export-posts-and-pages' ); ?></strong>
										<?php endif; ?>
									</span>
								</div>

								<?php if ( $is_connected && ! empty( $google_email ) ) : ?>
									<div class="wpsslwp-connected-account-info">
										<span class="wpsslwp-account-email-label"><?php esc_html_e( 'Connected Account:', 'import-export-posts-and-pages' ); ?></span>
										<span class="wpsslwp-account-email"><?php echo esc_html( $google_email ); ?></span>
										<span class="wpsslwp-account-verified-icon">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;"><circle cx="12" cy="12" r="10"></circle><polyline points="8 12 11 15 16 9"></polyline></svg>
										</span>
									</div>
								<?php endif; ?>

								<form id="iepap-core-api-form" method="post" action="">
									<div class="wpsslwp-form-group">
										<label for="client_id"><?php esc_html_e( 'Google Client ID', 'import-export-posts-and-pages' ); ?></label>
										<input type="text" id="client_id" name="client_id" value="<?php echo esc_attr( $client_id ); ?>" placeholder="<?php esc_attr_e( 'Enter your Google Client ID', 'import-export-posts-and-pages' ); ?>" required <?php disabled( $is_connected ); ?> autocomplete="new-password" />
									</div>

									<div class="wpsslwp-form-group">
										<label for="client_secret"><?php esc_html_e( 'Google Client Secret', 'import-export-posts-and-pages' ); ?></label>
										<input type="password" id="client_secret" name="client_secret" value="" placeholder="<?php echo ( $is_connected && '' !== (string) $client_secret ) ? esc_attr__( 'Saved (hidden)', 'import-export-posts-and-pages' ) : esc_attr__( 'Enter your Google Client Secret', 'import-export-posts-and-pages' ); ?>" required <?php disabled( $is_connected ); ?> autocomplete="new-password" />
									</div>

									<div class="wpsslwp-api-actions">
										<?php if ( $is_connected ) : ?>
											<button type="button" id="iepap-core-api-reset-manual" class="wpsslwp-button wpsslwp-button-danger"><?php esc_html_e( 'Disconnect', 'import-export-posts-and-pages' ); ?></button>
										<?php else : ?>
											<button type="button" id="iepap-core-toggle-to-direct" class="wpsslwp-button wpsslwp-button-secondary">
												<?php esc_html_e( '← Use One-Click Setup', 'import-export-posts-and-pages' ); ?>
											</button>
											<button type="submit" class="wpsslwp-button wpsslwp-button-primary">
												<?php esc_html_e( 'Authorize & Connect', 'import-export-posts-and-pages' ); ?>
											</button>
										<?php endif; ?>
									</div>
								</form>
							</div>

							<!-- Pro: connection status and Test connection (a teaser). -->
							<div class="generalSetting-section iepap-core-pro-teaser" data-iepap-core-pro-feature="<?php esc_attr_e( 'Connection Status & Test Connection', 'import-export-posts-and-pages' ); ?>">
								<div class="generalSetting-left">
									<h4>
										<span class="iepap-core-tooltio-link tooltip-right">
											<?php esc_html_e( 'Connection Status & Test Connection', 'import-export-posts-and-pages' ); ?><span class="tooltip-text iepap-core-pro-tag"><?php esc_html_e( 'Pro', 'import-export-posts-and-pages' ); ?></span>
										</span>
									</h4>
									<p><?php esc_html_e( 'See the connected Google account and every spreadsheet in use, and test that each one opens and can be edited. Nothing is written.', 'import-export-posts-and-pages' ); ?></p>
								</div>
								<div class="generalSetting-right disabled-pro-version">
									<button type="button" class="iepap-core-button iepap-core-button-secondary" tabindex="-1" aria-disabled="true"><?php esc_html_e( 'Test connection', 'import-export-posts-and-pages' ); ?></button>
								</div>
							</div>

							<div class="wpsslwp-step-help">
								<h4><?php esc_html_e( 'Need help obtaining Google API credentials?', 'import-export-posts-and-pages' ); ?></h4>
								<p><?php
								/* translators: %s: Google Sheets API Setup Documentation URL */
								printf( wp_kses( __( 'Please follow our step-by-step <a href="%s" target="_blank">Google Sheets API Setup Documentation</a> to create your OAuth 2.0 Client Credentials in Google Cloud Console.', 'import-export-posts-and-pages' ), array( 'a' => array( 'href' => array(), 'target' => array() ) ) ), esc_url( IEPAP_CORE_DOC_SHEET_SETTING_URL ) );
								?></p>
							</div>

						<div class="generalSetting-section copy-url-table">
							<ul>
								<li>
									<label><?php echo esc_html__('Authorized domain:', 'import-export-posts-and-pages'); ?></label>
									<div class="copy-url-text">
										<span id="authorized_domain"><?php echo esc_html($site_url); ?></span>
										<span class="copy-icon iepap-core-button" id="a_domain"
											onclick="iepapCoreCopy('authorized_domain','a_domain');">
											<svg width="15" height="18" viewBox="0 0 15 18" fill="none"
												xmlns="http://www.w3.org/2000/svg">
												<path
													d="M2.16667 17.3334C1.70833 17.3334 1.31597 17.1702 0.989583 16.8438C0.663194 16.5174 0.5 16.1251 0.5 15.6667V4.00008H2.16667V15.6667H11.3333V17.3334H2.16667ZM5.5 14.0001C5.04167 14.0001 4.64931 13.8369 4.32292 13.5105C3.99653 13.1841 3.83333 12.7917 3.83333 12.3334V2.33341C3.83333 1.87508 3.99653 1.48272 4.32292 1.15633C4.64931 0.829942 5.04167 0.666748 5.5 0.666748H13C13.4583 0.666748 13.8507 0.829942 14.1771 1.15633C14.5035 1.48272 14.6667 1.87508 14.6667 2.33341V12.3334C14.6667 12.7917 14.5035 13.1841 14.1771 13.5105C13.8507 13.8369 13.4583 14.0001 13 14.0001H5.5ZM5.5 12.3334H13V2.33341H5.5V12.3334Z"
													fill="#383E46" />
											</svg>
											<span
												class="tooltip-text"><?php esc_html_e('Copied', 'import-export-posts-and-pages'); ?></span>
										</span>
									</div>
								</li>
								<li>
									<label><?php echo esc_html__('Authorized redirect URIs:', 'import-export-posts-and-pages'); ?></label>
									<div class="copy-url-text">
										<span
											id="authorized_uri"><?php echo esc_html(admin_url('admin.php?page=wpsyncsheets-for-core')); ?></span>
										<span class="copy-icon iepap-core-button tooltip-click1"
											onclick="iepapCoreCopy('authorized_uri','a_uri');" id="a_uri">
											<svg width="15" height="18" viewBox="0 0 15 18" fill="none"
												xmlns="http://www.w3.org/2000/svg">
												<path
													d="M2.16667 17.3334C1.70833 17.3334 1.31597 17.1702 0.989583 16.8438C0.663194 16.5174 0.5 16.1251 0.5 15.6667V4.00008H2.16667V15.6667H11.3333V17.3334H2.16667ZM5.5 14.0001C5.04167 14.0001 4.64931 13.8369 4.32292 13.5105C3.99653 13.1841 3.83333 12.7917 3.83333 12.3334V2.33341C3.83333 1.87508 3.99653 1.48272 4.32292 1.15633C4.64931 0.829942 5.04167 0.666748 5.5 0.666748H13C13.4583 0.666748 13.8507 0.829942 14.1771 1.15633C14.5035 1.48272 14.6667 1.87508 14.6667 2.33341V12.3334C14.6667 12.7917 14.5035 13.1841 14.1771 13.5105C13.8507 13.8369 13.4583 14.0001 13 14.0001H5.5ZM5.5 12.3334H13V2.33341H5.5V12.3334Z"
													fill="#383E46" />
											</svg>
											<span
												class="tooltip-text"><?php esc_html_e('Copied', 'import-export-posts-and-pages'); ?></span>
										</span>
									</div>
								</li>
							</ul>
						</div>
					</div>
				</div>
			</div>
				<?php if (true === (bool) $show_settings) { ?>
					<div id="iepap-core-nav-settings" class="navtabcontent iepap-core-nav-settings-content" <?php
					if ('settings' !== $show_tab) {
						echo "style='display:none;'";
					} else {
						echo "style='display:block;'";
					}
					?>>
						<div class="vertical-tabs">
							<div class="tab">
								<button type="button" class="tablinks post-settings active"
									onclick="iepapCoreTab(event, 'post-settings')" <?php
									if (!empty($iepap_core_error) || !empty($disbledbtn)) {
										echo 'disabled="disabled"';
									}
									?>> <span class="tabicon">
										<span class="wp-menu-image dashicons-before dashicons-admin-post"></span>
									</span>
									<?php esc_html_e('Post Settings', 'import-export-posts-and-pages'); ?></button>

								<button type="button" class="tablinks user-settings" onclick="iepapCoreTab(event, 'user-settings')"
									<?php
									if (!empty($iepap_core_error) || !empty($disbledbtn)) {
										echo 'disabled="disabled"';
									}
									?>> <span class="tabicon">
										<svg width="24" height="24" viewBox="0 0 24 24" fill="none"
											xmlns="http://www.w3.org/2000/svg">
											<mask id="mask0_423_2547" style="mask-type:alpha" maskUnits="userSpaceOnUse" x="0" y="0"
												width="24" height="24">
												<rect width="24" height="24" fill="#D9D9D9" />
											</mask>
											<g mask="url(#mask0_423_2547)">
												<path
													d="M10 12C8.9 12 7.95833 11.6083 7.175 10.825C6.39167 10.0417 6 9.1 6 8C6 6.9 6.39167 5.95833 7.175 5.175C7.95833 4.39167 8.9 4 10 4C11.1 4 12.0417 4.39167 12.825 5.175C13.6083 5.95833 14 6.9 14 8C14 9.1 13.6083 10.0417 12.825 10.825C12.0417 11.6083 11.1 12 10 12ZM3 20C2.71667 20 2.47917 19.9042 2.2875 19.7125C2.09583 19.5208 2 19.2833 2 19V17.2C2 16.65 2.14167 16.1333 2.425 15.65C2.70833 15.1667 3.1 14.8 3.6 14.55C4.45 14.1167 5.40833 13.75 6.475 13.45C7.54167 13.15 8.71667 13 10 13H10.35C10.45 13 10.55 13.0167 10.65 13.05C10.5167 13.35 10.4042 13.6625 10.3125 13.9875C10.2208 14.3125 10.15 14.65 10.1 15H10C8.81667 15 7.75417 15.15 6.8125 15.45C5.87083 15.75 5.1 16.05 4.5 16.35C4.35 16.4333 4.22917 16.55 4.1375 16.7C4.04583 16.85 4 17.0167 4 17.2V18H10.3C10.4 18.35 10.5333 18.6958 10.7 19.0375C10.8667 19.3792 11.05 19.7 11.25 20H3ZM10 10C10.55 10 11.0208 9.80417 11.4125 9.4125C11.8042 9.02083 12 8.55 12 8C12 7.45 11.8042 6.97917 11.4125 6.5875C11.0208 6.19583 10.55 6 10 6C9.45 6 8.97917 6.19583 8.5875 6.5875C8.19583 6.97917 8 7.45 8 8C8 8.55 8.19583 9.02083 8.5875 9.4125C8.97917 9.80417 9.45 10 10 10ZM17 18C17.55 18 18.0208 17.8042 18.4125 17.4125C18.8042 17.0208 19 16.55 19 16C19 15.45 18.8042 14.9792 18.4125 14.5875C18.0208 14.1958 17.55 14 17 14C16.45 14 15.9792 14.1958 15.5875 14.5875C15.1958 14.9792 15 15.45 15 16C15 16.55 15.1958 17.0208 15.5875 17.4125C15.9792 17.8042 16.45 18 17 18ZM15.7 19.5C15.5 19.4167 15.3125 19.3292 15.1375 19.2375C14.9625 19.1458 14.7833 19.0333 14.6 18.9L13.525 19.225C13.4083 19.2583 13.3 19.2542 13.2 19.2125C13.1 19.1708 13.0167 19.1 12.95 19L12.35 18C12.2833 17.9 12.2625 17.7917 12.2875 17.675C12.3125 17.5583 12.375 17.4583 12.475 17.375L13.3 16.65C13.2667 16.4167 13.25 16.2 13.25 16C13.25 15.8 13.2667 15.5833 13.3 15.35L12.475 14.625C12.375 14.5417 12.3125 14.4417 12.2875 14.325C12.2625 14.2083 12.2833 14.1 12.35 14L12.95 13C13.0167 12.9 13.1 12.8292 13.2 12.7875C13.3 12.7458 13.4083 12.7417 13.525 12.775L14.6 13.1C14.7833 12.9667 14.9625 12.8542 15.1375 12.7625C15.3125 12.6708 15.5 12.5833 15.7 12.5L15.925 11.4C15.9583 11.2833 16.0167 11.1875 16.1 11.1125C16.1833 11.0375 16.2833 11 16.4 11H17.6C17.7167 11 17.8167 11.0375 17.9 11.1125C17.9833 11.1875 18.0417 11.2833 18.075 11.4L18.3 12.5C18.5 12.5833 18.6875 12.675 18.8625 12.775C19.0375 12.875 19.2167 13 19.4 13.15L20.45 12.775C20.5667 12.725 20.6792 12.725 20.7875 12.775C20.8958 12.825 20.9833 12.9 21.05 13L21.65 14.05C21.7167 14.15 21.7417 14.2583 21.725 14.375C21.7083 14.4917 21.65 14.5917 21.55 14.675L20.7 15.4C20.7333 15.6 20.75 15.8083 20.75 16.025C20.75 16.2417 20.7333 16.45 20.7 16.65L21.525 17.375C21.625 17.4583 21.6875 17.5583 21.7125 17.675C21.7375 17.7917 21.7167 17.9 21.65 18L21.05 19C20.9833 19.1 20.9 19.1708 20.8 19.2125C20.7 19.2542 20.5917 19.2583 20.475 19.225L19.4 18.9C19.2167 19.0333 19.0375 19.1458 18.8625 19.2375C18.6875 19.3292 18.5 19.4167 18.3 19.5L18.075 20.6C18.0417 20.7167 17.9833 20.8125 17.9 20.8875C17.8167 20.9625 17.7167 21 17.6 21H16.4C16.2833 21 16.1833 20.9625 16.1 20.8875C16.0167 20.8125 15.9583 20.7167 15.925 20.6L15.7 19.5Z"
													fill="#222222" />
											</g>
										</svg>
									</span>
									<span class="iepap-core-tooltio-link tooltip-right">
											<?php esc_html_e('User Settings', 'import-export-posts-and-pages'); ?><span
											class="tooltip-text iepap-core-pro-tag"><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></span>
									</span>
								</button>
								<button type="button" class="tablinks general-settings"
									onclick="iepapCoreTab(event, 'general-settings')" <?php
									if (!empty($iepap_core_error) || !empty($disbledbtn)) {
										echo 'disabled="disabled"';
									}
									?>> <span class="tabicon">
										<svg width="24" height="24" viewBox="0 0 24 24" fill="none"
											xmlns="http://www.w3.org/2000/svg">
											<mask id="mask0_423_2471" style="mask-type:alpha" maskUnits="userSpaceOnUse" x="0" y="0"
												width="24" height="24">
												<rect width="24" height="24" fill="#D9D9D9" />
											</mask>
											<g mask="url(#mask0_423_2471)">
												<path
													d="M13.8753 22H10.1253C9.87534 22 9.65867 21.9167 9.47534 21.75C9.292 21.5833 9.18367 21.375 9.15034 21.125L8.85034 18.8C8.63367 18.7167 8.4295 18.6167 8.23784 18.5C8.04617 18.3833 7.85867 18.2583 7.67534 18.125L5.50034 19.025C5.267 19.1083 5.03367 19.1167 4.80034 19.05C4.567 18.9833 4.38367 18.8417 4.25034 18.625L2.40034 15.4C2.267 15.1833 2.22534 14.95 2.27534 14.7C2.32534 14.45 2.45034 14.25 2.65034 14.1L4.52534 12.675C4.50867 12.5583 4.50034 12.4458 4.50034 12.3375V11.6625C4.50034 11.5542 4.50867 11.4417 4.52534 11.325L2.65034 9.9C2.45034 9.75 2.32534 9.55 2.27534 9.3C2.22534 9.05 2.267 8.81667 2.40034 8.6L4.25034 5.375C4.367 5.14167 4.54617 4.99583 4.78784 4.9375C5.0295 4.87917 5.267 4.89167 5.50034 4.975L7.67534 5.875C7.85867 5.74167 8.05034 5.61667 8.25034 5.5C8.45034 5.38333 8.65034 5.28333 8.85034 5.2L9.15034 2.875C9.18367 2.625 9.292 2.41667 9.47534 2.25C9.65867 2.08333 9.87534 2 10.1253 2H13.8753C14.1253 2 14.342 2.08333 14.5253 2.25C14.7087 2.41667 14.817 2.625 14.8503 2.875L15.1503 5.2C15.367 5.28333 15.5712 5.38333 15.7628 5.5C15.9545 5.61667 16.142 5.74167 16.3253 5.875L18.5003 4.975C18.7337 4.89167 18.967 4.88333 19.2003 4.95C19.4337 5.01667 19.617 5.15833 19.7503 5.375L21.6003 8.6C21.7337 8.81667 21.7753 9.05 21.7253 9.3C21.6753 9.55 21.5503 9.75 21.3503 9.9L19.4753 11.325C19.492 11.4417 19.5003 11.5542 19.5003 11.6625V12.3375C19.5003 12.4458 19.4837 12.5583 19.4503 12.675L21.3253 14.1C21.5253 14.25 21.6503 14.45 21.7003 14.7C21.7503 14.95 21.7087 15.1833 21.5753 15.4L19.7253 18.6C19.592 18.8167 19.4045 18.9625 19.1628 19.0375C18.9212 19.1125 18.6837 19.1083 18.4503 19.025L16.3253 18.125C16.142 18.2583 15.9503 18.3833 15.7503 18.5C15.5503 18.6167 15.3503 18.7167 15.1503 18.8L14.8503 21.125C14.817 21.375 14.7087 21.5833 14.5253 21.75C14.342 21.9167 14.1253 22 13.8753 22ZM12.0503 15.5C13.017 15.5 13.842 15.1583 14.5253 14.475C15.2087 13.7917 15.5503 12.9667 15.5503 12C15.5503 11.0333 15.2087 10.2083 14.5253 9.525C13.842 8.84167 13.017 8.5 12.0503 8.5C11.067 8.5 10.2378 8.84167 9.56284 9.525C8.88784 10.2083 8.55034 11.0333 8.55034 12C8.55034 12.9667 8.88784 13.7917 9.56284 14.475C10.2378 15.1583 11.067 15.5 12.0503 15.5ZM12.0503 13.5C11.6337 13.5 11.2795 13.3542 10.9878 13.0625C10.6962 12.7708 10.5503 12.4167 10.5503 12C10.5503 11.5833 10.6962 11.2292 10.9878 10.9375C11.2795 10.6458 11.6337 10.5 12.0503 10.5C12.467 10.5 12.8212 10.6458 13.1128 10.9375C13.4045 11.2292 13.5503 11.5833 13.5503 12C13.5503 12.4167 13.4045 12.7708 13.1128 13.0625C12.8212 13.3542 12.467 13.5 12.0503 13.5ZM11.0003 20H12.9753L13.3253 17.35C13.842 17.2167 14.3212 17.0208 14.7628 16.7625C15.2045 16.5042 15.6087 16.1917 15.9753 15.825L18.4503 16.85L19.4253 15.15L17.2753 13.525C17.3587 13.2917 17.417 13.0458 17.4503 12.7875C17.4837 12.5292 17.5003 12.2667 17.5003 12C17.5003 11.7333 17.4837 11.4708 17.4503 11.2125C17.417 10.9542 17.3587 10.7083 17.2753 10.475L19.4253 8.85L18.4503 7.15L15.9753 8.2C15.6087 7.81667 15.2045 7.49583 14.7628 7.2375C14.3212 6.97917 13.842 6.78333 13.3253 6.65L13.0003 4H11.0253L10.6753 6.65C10.1587 6.78333 9.6795 6.97917 9.23784 7.2375C8.79617 7.49583 8.392 7.80833 8.02534 8.175L5.55034 7.15L4.57534 8.85L6.72534 10.45C6.642 10.7 6.58367 10.95 6.55034 11.2C6.517 11.45 6.50034 11.7167 6.50034 12C6.50034 12.2667 6.517 12.525 6.55034 12.775C6.58367 13.025 6.642 13.275 6.72534 13.525L4.57534 15.15L5.55034 16.85L8.02534 15.8C8.392 16.1833 8.79617 16.5042 9.23784 16.7625C9.6795 17.0208 10.1587 17.2167 10.6753 17.35L11.0003 20Z"
													fill="#222222" />
											</g>
										</svg>
									</span>
									<?php esc_html_e('General Settings', 'import-export-posts-and-pages'); ?></button>
							</div>

							<!-- Post Settings html start. -->
							<div id="post-settings" class="tabcontent active">
								<?php
								$iepap_core_google_settings = IEPAP_CORE_Setting::iepap_core_option('iepap_core_google_settings');
								if ($has_token) {
									?>
									<form method="post"
										action="<?php echo esc_url(admin_url('admin.php?page=wpsyncsheets-for-core&tab=post-settings')); ?>"
										id="mainform">
										<?php
										wp_nonce_field('save_general_settings', 'iepap_core_general_settings');
										if (self::$instance_api->checkcredenatials()) {
											IEPAP_CORE_Setting::iepap_core_get_post_settings();
											?>
											<div class="submit-section">
												<p class="submit"><input type="submit" name="submit" id="submit"
														class="iepap-core-button iepap-core-button-primary"
														value="<?php echo esc_attr__('Save', 'import-export-posts-and-pages'); ?>"></p>
											</div>
											<?php
										}
										?>
									</form>
									<?php
								} else {
									?>
									<div class="generalSetting-section generalSetting-section-message">
										<h4><?php
											echo wp_kses(
												sprintf(
													/* translators: %s: API Integration tab URL */
													__('Please connect your Google account on the <a href="%s">API Integration</a> tab.', 'import-export-posts-and-pages'),
													esc_url(admin_url('admin.php?page=wpsyncsheets-for-core&tab=googleapi'))
												),
												array('a' => array('href' => array()))
											);
										?></h4>
									</div>
								<?php } ?>
							</div>
							<!-- Post Settings html end. -->

							<!-- User Settings html start. -->
							<div id="user-settings" class="tabcontent">
								<?php

								$iepap_user_spreadsheet_setting = IEPAP_CORE_Setting::iepap_core_option('iepap_user_spreadsheet_setting');
								$iepap_user_spreadsheet_id = IEPAP_CORE_Setting::iepap_core_option('iepap_user_spreadsheet_id');
								$iepap_custsheet_id = $iepap_user_spreadsheet_id;
								$iepap_usersheet_name = '';
								if (IEPAP_CORE_Setting::iepap_core_check_sheet_exist($iepap_custsheet_id, 'All Users')) {
									$iepap_usersheet_name = 'All Users';
								}

								if (empty($iepap_user_spreadsheet_id)) {
									$iepap_user_spreadsheet_id = $iepap_user_spreadsheet_id;
								}
								$iepap_user_checked = '';
								if ('yes' === (string) $iepap_user_spreadsheet_setting) {
									$iepap_user_checked = 'checked';
								}

								$iepap_user_checked = 'checked';

								$iepap_user_custom_value = array();

								$iepap_user_import = IEPAP_CORE_Setting::iepap_core_option('iepap_user_import');
								$iepap_user_insert = IEPAP_CORE_Setting::iepap_core_option('iepap_user_insert');
								$iepap_user_update = IEPAP_CORE_Setting::iepap_core_option('iepap_user_update');
								$iepap_user_delete = IEPAP_CORE_Setting::iepap_core_option('iepap_user_delete');

								?>
								<?php
								if ($has_token) {
									?>
									<form method="post"
										action="<?php echo esc_url(admin_url('admin.php?page=wpsyncsheets-for-core&tab=user-settings')); ?>"
										id="userform" class="disabled-pro-version">
										<?php wp_nonce_field('save_user_settings', 'iepap_user_settings'); ?>
										<input name="user_sheet" id="user_sheet" type="hidden" class=""
											value="<?php echo esc_attr($iepap_usersheet_name); ?>">
										<div valign="top" class="checkbox_margin generalSetting-section">
											<div scope="row" class="titledesc generalSetting-left">
												<h4>
													<span class="iepap-core-tooltio-link tooltip-right">
														<?php echo esc_html__('User Settings', 'import-export-posts-and-pages'); ?><span
															class="tooltip-text iepap-core-pro-tag"><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></span>
													</span>
												</h4>
												<p><?php echo esc_html__('Enable this option to automatically generate customized spreadsheets, including the essential "All Users" sheet.', 'import-export-posts-and-pages'); ?>
												</p>
											</div>
											<div class="forminp generalSetting-right">
												<label for="user_settings_checkbox">
													<input name="user_settings_checkbox" id="user_settings_checkbox" type="checkbox"
														class="" value="1" <?php echo esc_attr($iepap_user_checked); ?>><span
														class="checkbox-switch"></span><span class="checkbox-switch"></span>
												</label>
											</div>
										</div>
										<?php
										// Reuse the listing fetched above in this request instead of calling Google again.
									if (!isset($spreadsheets_list) || !is_array($spreadsheets_list)) {
										$spreadsheets_list = self::$instance_api->get_spreadsheet_listing();
									}
									if (!is_array($spreadsheets_list)) {
										$spreadsheets_list = array();
									}

										?>
										<div class="generalSetting-section user_spreadsheet_row googleSpreadsheet-section">
											<div class="generalSetting-left">
												<h4><?php echo esc_html__('Google Spreadsheet Settings', 'import-export-posts-and-pages'); ?>
												</h4>
												<p><?php echo esc_html__('When you assign a spreadsheet, the plugin automatically creates the "All Users" sheet with the selected sheet headers. Whenever new users are created, WPSyncSheets adds new rows to keep everything up to date.', 'import-export-posts-and-pages'); ?>
												</p>
												<div class="createanew-radio">
													<div class="createanew-radio-box">
														<input type="radio" name="usersheetselection" value="new" id="usercreateanew">
														<label
															for="usercreateanew"><?php echo esc_html__('Create New Spreadsheet', 'import-export-posts-and-pages'); ?></label>
													</div>
													<div class="createanew-radio-box">
														<input type="radio" name="usersheetselection" value="existing" id="userexisting"
															checked="checked">
														<label
															for="userexisting"><?php echo esc_html__('Select Existing Spreadsheet', 'import-export-posts-and-pages'); ?></label>
													</div>
												</div>
												<div id="user_spreadsheet_container" class="spreadsheet-form">
													<select name="user_spreadsheet" id="user_spreadsheet" style="min-width:150px;"
														class="">
														<?php
														$selected = '';
														foreach ($spreadsheets_list as $spreadsheetid => $spreadsheetname) {
															if ((string) $iepap_user_spreadsheet_id === $spreadsheetid) {
																$selected = 'selected="selected"';
															}
															?>
															<option value="<?php echo esc_attr($spreadsheetid); ?>" <?php echo esc_attr($selected); ?>><?php echo esc_html($spreadsheetname); ?></option>
															<?php $selected = '';
														} ?>
													</select>
												</div>
												<div valign="top" id="user_newsheet"
													class="newsheetinput spreadsheet-form user_spreadsheet_inputrow">
													<input name="user_spreadsheet_name" id="user_spreadsheet_name" type="text"
														class="input-text" value=""
														placeholder="<?php echo esc_attr__('Enter Spreadsheet Name', 'import-export-posts-and-pages'); ?>"><span
														class="checkbox-switch"></span><span class="checkbox-switch"></span>
												</div>
											</div>
										</div>
										<div class="user_spreadsheet_row generalSetting-section sheetHeaders-section">
											<div class="td-iepap-core-headers">
												<div class="iepap_core_headers">
													<div class="generalSetting-sheet-headers-row">
														<div class="generalSetting-left">
															<h4><?php echo esc_html__('Sheet Headers', 'import-export-posts-and-pages'); ?>
															</h4>
															<p><?php echo esc_html__('Any disabled sheet headers will be automatically removed from the current spreadsheet. Re-enable the desired headers, save the settings, and your spreadsheet will be updated with the latest data with a single click of the "Click to Sync" button.', 'import-export-posts-and-pages'); ?>
															</p>
														</div>
													</div>
													<div class="selectall-btnset ">
														<button type="button" class="iepap-core-button iepap-core-button-primary"
															id="woo-userselectall"><?php echo esc_html__('Select All', 'import-export-posts-and-pages'); ?></button>
														<button type="button" class="iepap-core-button iepap-core-button-secondary"
															id="woo-userselectnone"><?php echo esc_html__('Select None', 'import-export-posts-and-pages'); ?></button>
													</div>
													<div class="sheetHeaders-main ">
														<ul id="woo-user-sortable" class="sheetHeaders-box">
															<?php
															$iepap_user_is_checked = '';
															$iepap_user_selections = stripslashes_deep(IEPAP_CORE_Setting::iepap_core_option('iepap_user_headers'));
															if (!$iepap_user_selections) {
																$iepap_user_selections = array();
															}
															$iepap_user_selections_custom = stripslashes_deep(IEPAP_CORE_Setting::iepap_core_option('iepap_user_headers_custom'));
															if (!$iepap_user_selections_custom) {
																$iepap_user_selections_custom = array();
															}

															$iepap_user_include = new IEPAP_CORE_Include_Action();
															$iepap_user_include->iepap_include_user_compatibility_files();
															$iepap_user_woouser_headers = apply_filters('iepap_core_user_headers', array()); // phpcs:ignore
											
															$iepap_user_woouser_headers = IEPAP_CORE_Setting::iepap_core_array_flatten($iepap_user_woouser_headers);

															$iepap_user_operation = array('Insert', 'Update', 'Delete');
															if (!empty($iepap_user_selections)) {
																foreach ($iepap_user_selections as $iepap_user_key => $iepap_user_val) {
																	$iepap_user_is_checked = 'checked';
																	$iepap_user_labelid = strtolower(str_replace(' ', '_', $iepap_user_val));
																	$iepap_user_display = true;
																	$iepap_user_classname = '';
																	if (in_array($iepap_user_val, $iepap_user_operation, true)) {
																		$iepap_user_display = false;
																		$iepap_user_labelid = '';
																		$iepap_user_classname = strtolower($iepap_user_val) . 'user';
																	}

																	?>
																	<li
																		class="default-post-sheet ui-state-default <?php echo esc_attr($iepap_user_classname); ?>">
																		<label for="woo-<?php echo esc_attr($iepap_user_labelid); ?>">
																			<span class="postSheet-left">
																				<span
																					class="wootextfield"><?php echo isset($iepap_user_selections_custom[$iepap_user_key]) ? esc_html($iepap_user_selections_custom[$iepap_user_key]) : esc_html($iepap_user_val); ?></span>
																			</span>
																			<span class="postSheet-right">
																				<input type="checkbox" name="woouser_custom[]"
																					value="<?php echo isset($iepap_user_selections_custom[$iepap_user_key]) ? esc_attr($iepap_user_selections_custom[$iepap_user_key]) : esc_attr($iepap_user_val); ?>"
																					class="woo-user-headers-chk1" <?php echo esc_attr($iepap_user_is_checked); ?> hidden="true">
																				<input type="checkbox" name="woouser_header_list[]"
																					value="<?php echo esc_attr($iepap_user_val); ?>"
																					id="woo-<?php echo esc_attr($iepap_user_labelid); ?>"
																					class="woo-user-headers-chk" <?php echo esc_attr($iepap_user_is_checked); ?>>
																				<?php if ($iepap_user_display) { ?>
																					<span class="checkbox-switch-new "></span>
																				<?php } ?>
																				<span
																					class="ui-icon ui-icon-caret-2-n-s iepap-core-tooltio-link">
																					<svg width="8" height="12" viewBox="0 0 8 12" fill="none"
																						xmlns="http://www.w3.org/2000/svg">
																						<path
																							d="M1.95875 11.67C1.55759 11.67 1.21418 11.5272 0.928508 11.2415C0.642836 10.9558 0.5 10.6124 0.5 10.2113C0.5 9.81009 0.642836 9.46668 0.928508 9.18101C1.21418 8.89534 1.55759 8.7525 1.95875 8.7525C2.35991 8.7525 2.70332 8.89534 2.98899 9.18101C3.27466 9.46668 3.4175 9.81009 3.4175 10.2113C3.4175 10.6124 3.27466 10.9558 2.98899 11.2415C2.70332 11.5272 2.35991 11.67 1.95875 11.67ZM6.335 11.67C5.93384 11.67 5.59043 11.5272 5.30476 11.2415C5.01909 10.9558 4.87625 10.6124 4.87625 10.2113C4.87625 9.81009 5.01909 9.46668 5.30476 9.18101C5.59043 8.89534 5.93384 8.7525 6.335 8.7525C6.73616 8.7525 7.07957 8.89534 7.36524 9.18101C7.65091 9.46668 7.79375 9.81009 7.79375 10.2113C7.79375 10.6124 7.65091 10.9558 7.36524 11.2415C7.07957 11.5272 6.73616 11.67 6.335 11.67ZM1.95875 7.29375C1.55759 7.29375 1.21418 7.15091 0.928508 6.86524C0.642836 6.57957 0.5 6.23616 0.5 5.835C0.5 5.43384 0.642836 5.09043 0.928508 4.80476C1.21418 4.51909 1.55759 4.37625 1.95875 4.37625C2.35991 4.37625 2.70332 4.51909 2.98899 4.80476C3.27466 5.09043 3.4175 5.43384 3.4175 5.835C3.4175 6.23616 3.27466 6.57957 2.98899 6.86524C2.70332 7.15091 2.35991 7.29375 1.95875 7.29375ZM6.335 7.29375C5.93384 7.29375 5.59043 7.15091 5.30476 6.86524C5.01909 6.57957 4.87625 6.23616 4.87625 5.835C4.87625 5.43384 5.01909 5.09043 5.30476 4.80476C5.59043 4.51909 5.93384 4.37625 6.335 4.37625C6.73616 4.37625 7.07957 4.51909 7.36524 4.80476C7.65091 5.09043 7.79375 5.43384 7.79375 5.835C7.79375 6.23616 7.65091 6.57957 7.36524 6.86524C7.07957 7.15091 6.73616 7.29375 6.335 7.29375ZM1.95875 2.9175C1.55759 2.9175 1.21418 2.77466 0.928508 2.48899C0.642836 2.20332 0.5 1.85991 0.5 1.45875C0.5 1.05759 0.642836 0.71418 0.928508 0.428508C1.21418 0.142836 1.55759 0 1.95875 0C2.35991 0 2.70332 0.142836 2.98899 0.428508C3.27466 0.71418 3.4175 1.05759 3.4175 1.45875C3.4175 1.85991 3.27466 2.20332 2.98899 2.48899C2.70332 2.77466 2.35991 2.9175 1.95875 2.9175ZM6.335 2.9175C5.93384 2.9175 5.59043 2.77466 5.30476 2.48899C5.01909 2.20332 4.87625 1.85991 4.87625 1.45875C4.87625 1.05759 5.01909 0.71418 5.30476 0.428508C5.59043 0.142836 5.93384 0 6.335 0C6.73616 0 7.07957 0.142836 7.36524 0.428508C7.65091 0.71418 7.79375 1.05759 7.79375 1.45875C7.79375 1.85991 7.65091 2.20332 7.36524 2.48899C7.07957 2.77466 6.73616 2.9175 6.335 2.9175Z"
																							fill="#64748B" />
																					</svg>
																					<span
																						class="tooltip-text"><?php esc_html_e('Drag & Drop', 'import-export-posts-and-pages'); ?></span>

																				</span>
																			</span>
																		</label>
																	</li>
																	<?php
																}
															}
															if (!empty($iepap_user_woouser_headers)) {
																foreach ($iepap_user_woouser_headers as $iepap_user_key => $iepap_user_val) {
																	$iepap_user_is_checked = '';
																	if (in_array($iepap_user_val, $iepap_user_selections, true)) {
																		continue;
																	}
																	$iepap_user_labelid = strtolower(str_replace(' ', '_', $iepap_user_val));
																	?>
																	<li class="default-post-sheet ui-state-default">
																		<label for="woo-<?php echo esc_attr($iepap_user_labelid); ?>">
																			<span class="postSheet-left">
																				<span
																					class="wootextfield"><?php echo esc_html($iepap_user_val); ?></span>
																			</span>
																			<span class="postSheet-right">
																				<input type="checkbox" name="woouser_custom[]"
																					value="<?php echo esc_attr($iepap_user_val); ?>"
																					class="woo-user-headers-chk1" <?php echo esc_attr($iepap_user_is_checked); ?> hidden="true">
																				<input type="checkbox" name="woouser_header_list[]"
																					value="<?php echo esc_attr($iepap_user_val); ?>"
																					id="woo-<?php echo esc_attr($iepap_user_labelid); ?>"
																					class="woo-user-headers-chk" <?php echo esc_attr($iepap_user_is_checked); ?>>
																				<span class="checkbox-switch-new"></span>
																				<span
																					class="ui-icon ui-icon-caret-2-n-s iepap-core-tooltio-link ">
																					<svg width="8" height="12" viewBox="0 0 8 12" fill="none"
																						xmlns="http://www.w3.org/2000/svg">
																						<path
																							d="M1.95875 11.67C1.55759 11.67 1.21418 11.5272 0.928508 11.2415C0.642836 10.9558 0.5 10.6124 0.5 10.2113C0.5 9.81009 0.642836 9.46668 0.928508 9.18101C1.21418 8.89534 1.55759 8.7525 1.95875 8.7525C2.35991 8.7525 2.70332 8.89534 2.98899 9.18101C3.27466 9.46668 3.4175 9.81009 3.4175 10.2113C3.4175 10.6124 3.27466 10.9558 2.98899 11.2415C2.70332 11.5272 2.35991 11.67 1.95875 11.67ZM6.335 11.67C5.93384 11.67 5.59043 11.5272 5.30476 11.2415C5.01909 10.9558 4.87625 10.6124 4.87625 10.2113C4.87625 9.81009 5.01909 9.46668 5.30476 9.18101C5.59043 8.89534 5.93384 8.7525 6.335 8.7525C6.73616 8.7525 7.07957 8.89534 7.36524 9.18101C7.65091 9.46668 7.79375 9.81009 7.79375 10.2113C7.79375 10.6124 7.65091 10.9558 7.36524 11.2415C7.07957 11.5272 6.73616 11.67 6.335 11.67ZM1.95875 7.29375C1.55759 7.29375 1.21418 7.15091 0.928508 6.86524C0.642836 6.57957 0.5 6.23616 0.5 5.835C0.5 5.43384 0.642836 5.09043 0.928508 4.80476C1.21418 4.51909 1.55759 4.37625 1.95875 4.37625C2.35991 4.37625 2.70332 4.51909 2.98899 4.80476C3.27466 5.09043 3.4175 5.43384 3.4175 5.835C3.4175 6.23616 3.27466 6.57957 2.98899 6.86524C2.70332 7.15091 2.35991 7.29375 1.95875 7.29375ZM6.335 7.29375C5.93384 7.29375 5.59043 7.15091 5.30476 6.86524C5.01909 6.57957 4.87625 6.23616 4.87625 5.835C4.87625 5.43384 5.01909 5.09043 5.30476 4.80476C5.59043 4.51909 5.93384 4.37625 6.335 4.37625C6.73616 4.37625 7.07957 4.51909 7.36524 4.80476C7.65091 5.09043 7.79375 5.43384 7.79375 5.835C7.79375 6.23616 7.65091 6.57957 7.36524 6.86524C7.07957 7.15091 6.73616 7.29375 6.335 7.29375ZM1.95875 2.9175C1.55759 2.9175 1.21418 2.77466 0.928508 2.48899C0.642836 2.20332 0.5 1.85991 0.5 1.45875C0.5 1.05759 0.642836 0.71418 0.928508 0.428508C1.21418 0.142836 1.55759 0 1.95875 0C2.35991 0 2.70332 0.142836 2.98899 0.428508C3.27466 0.71418 3.4175 1.05759 3.4175 1.45875C3.4175 1.85991 3.27466 2.20332 2.98899 2.48899C2.70332 2.77466 2.35991 2.9175 1.95875 2.9175ZM6.335 2.9175C5.93384 2.9175 5.59043 2.77466 5.30476 2.48899C5.01909 2.20332 4.87625 1.85991 4.87625 1.45875C4.87625 1.05759 5.01909 0.71418 5.30476 0.428508C5.59043 0.142836 5.93384 0 6.335 0C6.73616 0 7.07957 0.142836 7.36524 0.428508C7.65091 0.71418 7.79375 1.05759 7.79375 1.45875C7.79375 1.85991 7.65091 2.20332 7.36524 2.48899C7.07957 2.77466 6.73616 2.9175 6.335 2.9175Z"
																							fill="#64748B" />
																					</svg>
																					<span
																						class="tooltip-text"><?php esc_html_e('Drag & Drop', 'import-export-posts-and-pages'); ?></span>
																				</span>
																			</span>
																		</label>
																	</li>
																	<?php
																}
															}
															?>
														</ul>
													</div>
												</div>
											</div>
										</div>
										<div valign="top" id="import_user_checkbox_row"
											class="user_spreadsheet_row user-import-section-row import-section-row checkbox_margin generalSetting-section">
											<div>
												<div class="post-import-section import-section">
													<div class="titledesc generalSetting-left">
														<h4>
															<span class="iepap-core-tooltio-link tooltip-right">
																<?php esc_html_e('Import Users', 'import-export-posts-and-pages'); ?>
																<span
																	class="tooltip-text iepap-core-pro-tag"><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></span>
															</span>
														</h4>
														<p>
															<?php
															$timezone = wp_timezone_string();
															echo esc_html(
																sprintf(
																	/* translators: %s: Example date */
																	__('Easily import users from your spreadsheet to this site. Remember to take a database backup before clicking the import button as a precautionary measure. Also, use the "m/d/Y" date format while importing. Preview: %s', 'import-export-posts-and-pages'),
																	date_format(date_create('now', timezone_open($timezone)), 'm/d/Y')
																)
															);
															?>
															<a href="<?php echo esc_url('https://docs.wpsyncsheets.com/how-to-import-users/'); ?>"
																target="_blank"
																rel="noopener noreferrer"><?php echo esc_html__('How to Import Users?', 'import-export-posts-and-pages'); ?></a>
														</p>
													</div>
													<div class="forminp generalSetting-right ">
														<label for="import_user_checkbox">
															<input name="import_user_checkbox" id="import_user_checkbox" type="checkbox"
																class="" value="1" <?php
																if ($iepap_user_import) {
																	echo 'checked="checked"';
																}
																?>><span class="checkbox-switch"></span><span
																class="checkbox-switch"></span>
														</label>
													</div>
												</div>
												<div>
													<div class="generalSetting-section user_import_options_row import_options_row">
														<div valign="top" id="insert_user_checkbox_row"
															class="user_spreadsheet_row iepap_core_crud_user_row checkbox_margin iepap_core_all_crud_row">
															<div class="titledesc generalSetting-left">
																<label
																	for="insert_user_checkbox"><?php esc_html_e('Insert', 'import-export-posts-and-pages'); ?></label>
															</div>
															<div class="forminp generalSetting-right inside-checkbox">
																<label for="insert_user_checkbox">
																	<input name="insert_user_checkbox" id="insert_user_checkbox"
																		type="checkbox" class="" value="1" <?php
																		if ($iepap_user_insert) {
																			echo 'checked="checked"';
																		}
																		?> /><span
																		class="checkbox-switch-new"></span>
																</label>
															</div>
														</div>
														<div valign="top" id="update_user_checkbox_row"
															class="user_spreadsheet_row iepap_core_crud_user_row checkbox_margin iepap_core_all_crud_row">
															<div class="titledesc generalSetting-left">
																<label
																	for="update_user_checkbox"><?php esc_html_e('Update', 'import-export-posts-and-pages'); ?></label>
															</div>
															<div class="forminp generalSetting-right inside-checkbox">
																<label for="update_user_checkbox">
																	<input name="update_user_checkbox" id="update_user_checkbox"
																		type="checkbox" class="" value="1" <?php
																		if ($iepap_user_update) {
																			echo 'checked="checked"';
																		}
																		?>><span
																		class="checkbox-switch-new"></span>
																</label>
															</div>
														</div>
														<div valign="top" id="delete_user_checkbox_row"
															class="user_spreadsheet_row iepap_core_crud_user_row checkbox_margin iepap_core_all_crud_row">
															<div scope="row" class="titledesc generalSetting-left">
																<label
																	for="delete_user_checkbox"><?php esc_html_e('Delete', 'import-export-posts-and-pages'); ?></label>
															</div>
															<div class="forminp generalSetting-right inside-checkbox">
																<label for="delete_user_checkbox">
																	<input name="delete_user_checkbox" id="delete_user_checkbox"
																		type="checkbox" class="" value="1" <?php
																		if ($iepap_user_delete) {
																			echo 'checked="checked"';
																		}
																		?>><span
																		class="checkbox-switch-new"></span>
																</label>
															</div>
														</div>
													</div>
													<?php if ((!empty($iepap_custsheet_id) && !empty($iepap_usersheet_name)) && (1 === (int) $iepap_user_insert || 1 === (int) $iepap_user_update || 1 === (int) $iepap_user_delete)) { ?>
														<div valign="top"
															class="iepap_core_crud_user_row user_spreadsheet_row generalSetting-section user_import_row import_row">
															<div scope="row" class="titledesc generalSetting-left">
																<img src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>"
																	id="userimportsyncloader">
																<span
																	id="userimportsynctext"><?php esc_html_e('Checking...', 'import-export-posts-and-pages'); ?></span>
																<a class="iepap-core-button iepap-core-button-secondary"
																	href="javascript:void(0)"
																	id="userimportsync"><?php echo esc_html__('Import Users', 'import-export-posts-and-pages'); ?></a>
																<br />
																<a class="iepap-core-button iepap-core-button-secondary"
																	href="javascript:void(0)"
																	id="userimportsyncbtm"><?php esc_html_e('Proceed', 'import-export-posts-and-pages'); ?></a>
																<a class="iepap-core-button iepap-core-button-secondary"
																	href="javascript:void(0)"
																	id="usercancelsyncbtm"><?php esc_html_e('Cancel', 'import-export-posts-and-pages'); ?></a>
															</div>
														</div>
													<?php } ?>
												</div>
											</div>
										</div>
										<?php
										if (1 === (int) $iepap_user_insert || 1 === (int) $iepap_user_update || 1 === (int) $iepap_user_delete) {

											IEPAP_CORE_Setting::iepap_core_auto_sync_setting(
												'user',
												array(
													'id' => 'userimporttr',
													'class' => 'iepap_crud_user_row user_spreadsheet_row',
												),
												'import'
											);
										}
										if (!empty($iepap_custsheet_id) && !empty($iepap_usersheet_name)) {
											?>
											<div valign="top" id="usersynctr"
												class="user_spreadsheet_row checkbox_margin generalSetting-section">
												<div class="titledesc generalSetting-left">
													<h4>
														<span class="iepap-core-tooltio-link tooltip-right">
															<?php echo esc_html__('Sync Users', 'import-export-posts-and-pages'); ?>
															<span
																class="tooltip-text iepap-core-pro-tag"><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></span>
														</span>
													</h4>
													<p><?php echo esc_html__('Add new users to your spreadsheet without modifying existing ones by clicking the "Click to Sync" button. This will automatically append all users in the selected date range not already in the sheet.', 'import-export-posts-and-pages'); ?>
													</p>
													<div class="sync_all_fromtodate-main ">
														<div class="syncall-radio">
															<div class="syncall-radio-box">
																<input type="radio" name="user_sync_all_checkbox" value="1"
																	id="user_sync_all" checked="checked">
																<label
																	for="user_sync_all"><?php echo esc_html__('All Users', 'import-export-posts-and-pages'); ?></label>
															</div>
															<div class="syncall-radio-box">
																<input type="radio" name="user_sync_all_checkbox" value="0"
																	id="user_sync_daterange">
																<label
																	for="user_sync_daterange"><?php echo esc_html__('Date Range', 'import-export-posts-and-pages'); ?></label>
															</div>
														</div>
														<div class="forminp forminp-select user_sync_all_fromtodate sync_all_fromtodate">
															<label for="user_sync_all_fromdate">
																<?php echo esc_html__('From:', 'import-export-posts-and-pages'); ?>
																<input name="user_sync_all_fromdate" id="user_sync_all_fromdate"
																	class="user_sync_all_fromdate" type="date">
															</label>
															<label for="user_sync_all_todate" class="user_sync_todate_label">
																<?php echo esc_html__('To:', 'import-export-posts-and-pages'); ?> <input
																	name="user_sync_all_todate" id="user_sync_all_todate"
																	class="user_sync_all_todate" type="date">
															</label>
														</div>
													</div>
													<div class="sync-button-box">
														<img src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>"
															id="usersyncloader">
														<span
															id="usersynctext"><?php echo esc_html__('Synchronizing...', 'import-export-posts-and-pages'); ?></span>
														<a class="iepap-core-button  iepap-core-button-secondary" href="javascript:void(0)"
															id="usersync">
															<?php echo esc_html__('Click to Sync', 'import-export-posts-and-pages'); ?>
														</a>
													</div>
												</div>
											</div>
											<?php
										}
										IEPAP_CORE_Setting::iepap_core_auto_sync_setting(
											'user',
											array(
												'id' => 'userautosynctr',
												'class' => 'user_spreadsheet_row',
											)
										);
										?>
										<div class="submit-section disabled-pro-version">
											<p class="submit"><input type="submit" name="submit" id="submit"
													class="iepap-core-button iepap-core-button-primary"
													value="<?php echo esc_attr__('Save', 'import-export-posts-and-pages'); ?>"></p>
										</div>
									</form>
									<?php
								} else {
									?>
									<div class="generalSetting-section generalSetting-section-message">
										<h4><?php
											echo wp_kses(
												sprintf(
													/* translators: %s: API Integration tab URL */
													__('Please connect your Google account on the <a href="%s">API Integration</a> tab.', 'import-export-posts-and-pages'),
													esc_url(admin_url('admin.php?page=wpsyncsheets-for-core&tab=googleapi'))
												),
												array('a' => array('href' => array()))
											);
										?></h4>
									</div>
								<?php } ?>
							</div>
							<!-- User Settings html end. -->

							<!-- General Settings html start. -->
							<div id="general-settings" class="tabcontent">
								<form method="post"
									action="<?php echo esc_url(admin_url('admin.php?page=wpsyncsheets-for-core&tab=general-settings')); ?>"
									id="mainform">
									<?php
									wp_nonce_field('save_general_settings', 'iepap_core_general_settings');

									$freeze_header = IEPAP_CORE_Setting::iepap_core_option('iepap_core_freeze_header');

									?>
									<div class="generalSetting-section">
										<div class="generalSetting-left">
											<h4><?php echo esc_html__('Freeze Header Row', 'import-export-posts-and-pages'); ?></h4>
											<p><?php echo esc_html__('By enabling this feature, the first row containing the header (or title) information will remain fixed at the top of the sheet even while scrolling down, providing easy access to essential details.', 'import-export-posts-and-pages'); ?>
											</p>
										</div>
										<div class="generalSetting-right">
											<label for="freeze_header">
												<input name="freeze_header" id="freeze_header" type="checkbox" class="" value="yes"
													<?php
													if ($freeze_header) {
														echo 'checked';
													}
													?>><span
													class="checkbox-switch"></span>
											</label>
										</div>
									</div>
									<!-- Pro: delete data on uninstall (a teaser; nothing here is saved). -->
									<div class="generalSetting-section">
										<div class="generalSetting-left">
											<h4>
												<span class="iepap-core-tooltio-link tooltip-right">
													<?php echo esc_html__('Delete Data on Uninstall', 'import-export-posts-and-pages'); ?><span
														class="tooltip-text iepap-core-pro-tag"><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></span>
												</span>
											</h4>
											<p><?php echo esc_html__('Choose whether deleting the plugin also deletes all its data (settings, the Google connection and schedules), or keeps it for a reinstall.', 'import-export-posts-and-pages'); ?></p>
										</div>
										<div class="generalSetting-right disabled-pro-version">
											<label>
												<input type="checkbox" tabindex="-1" aria-disabled="true"><span class="checkbox-switch"></span>
											</label>
										</div>
									</div>
									<div class="generalSetting-section copy-url-table crongenerate-generalSetting-section">
										<div class="generalSetting-left">
											<h4 for="custom_post_header_action">
												<span class="iepap-core-tooltio-link tooltip-right">
													<?php echo esc_html__('Generate Cron URL', 'import-export-posts-and-pages'); ?><span
														class="tooltip-text iepap-core-pro-tag"><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></span>
												</span>
											</h4>
											<p><?php echo esc_html__('Select a task type and click Generate to get a unique cron URL to add to your cPanel or server cron manager.', 'import-export-posts-and-pages'); ?>
											</p>
											<ul class="wpsscore_cronjob_url_ul disabled-pro-version">
												<li>
													<label><?php echo esc_html__('Cron URL:', 'import-export-posts-and-pages'); ?></label>
													<div class="copy-url-text">
														<span id="wpsscore_cronjob_url"></span>
														<span class="copy-icon iepap-core-button" id="wpsscore_cronjob_url_span"
															onclick="iepapCoreCopy('wpsscore_cronjob_url','wpsscore_cronjob_url_span');">
															<svg width="15" height="18" viewBox="0 0 15 18" fill="none"
																xmlns="http://www.w3.org/2000/svg">
																<path
																	d="M2.16667 17.3334C1.70833 17.3334 1.31597 17.1702 0.989583 16.8438C0.663194 16.5174 0.5 16.1251 0.5 15.6667V4.00008H2.16667V15.6667H11.3333V17.3334H2.16667ZM5.5 14.0001C5.04167 14.0001 4.64931 13.8369 4.32292 13.5105C3.99653 13.1841 3.83333 12.7917 3.83333 12.3334V2.33341C3.83333 1.87508 3.99653 1.48272 4.32292 1.15633C4.64931 0.829942 5.04167 0.666748 5.5 0.666748H13C13.4583 0.666748 13.8507 0.829942 14.1771 1.15633C14.5035 1.48272 14.6667 1.87508 14.6667 2.33341V12.3334C14.6667 12.7917 14.5035 13.1841 14.1771 13.5105C13.8507 13.8369 13.4583 14.0001 13 14.0001H5.5ZM5.5 12.3334H13V2.33341H5.5V12.3334Z"
																	fill="#383E46" />
															</svg>
															<span
																class="tooltip-text"><?php esc_html_e('Copied', 'import-export-posts-and-pages'); ?></span>
														</span>
													</div>
												</li>
											</ul>
										</div>
										<div class="generalSetting-right disabled-pro-version">
											<div class="cronjobname-div">
												<select name="wpsscore_cronjobselect" id="wpsscore_cronjobselect">
													<option value="">
														<?php echo esc_html__('-- Please Select --', 'import-export-posts-and-pages'); ?>
													</option>
													<option value="import_posts">
														<?php echo esc_html__('Import Posts', 'import-export-posts-and-pages'); ?>
													</option>
													<option value="export_posts">
														<?php echo esc_html__('Export Posts', 'import-export-posts-and-pages'); ?>
													</option>
													<option value="export_users">
														<?php echo esc_html__('Export Users', 'import-export-posts-and-pages'); ?>
													</option>
													<option value="import_users">
														<?php echo esc_html__('Import Users', 'import-export-posts-and-pages'); ?>
													</option>
												</select>
												<img src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>"
													id="cronjobselectloader">
												<button type="button"
													class="iepap-core-button iepap-core-button-primary cronjobselectbtn disabled-pro-version"
													value="<?php echo esc_attr__('Generate', 'import-export-posts-and-pages'); ?>"><?php esc_html_e('Generate', 'import-export-posts-and-pages'); ?></button>
											</div>
										</div>
									</div>

									<div class="submit-section">
										<p class="submit"><input type="submit" name="submit" id="submit"
												class="iepap-core-button iepap-core-button-primary"
												value="<?php echo esc_attr__('Save', 'import-export-posts-and-pages'); ?>"></p>
									</div>
								</form>
							</div>
							<!-- General Settings html end. -->
						</div>
					</div>
				<?php } ?>
				<!-- Free Vs Pro html start   -->
				<div id="iepap-core-nav-freevspro" class="navtabcontent vertical-tabs" <?php
				if ('freevspro' !== $show_tab) {
					echo "style='display:none;'";
				} else {
					echo "style='display:block;'";
				}
				?>>
					<div class="iepap-core-navtabcontent">
						<!-- Header Section -->
						<div class="free-pro-header">
							<div class="free-pro-data">
								<div class="free-pro-title">
									<span><?php esc_html_e('Free vs Pro', 'import-export-posts-and-pages'); ?></span>
								</div>
								<p>
									<?php esc_html_e('Compare the features to find the best option for your website.', 'import-export-posts-and-pages'); ?>
								</p>
							</div>
							<div class="unlock-pro-button-section">
								<a class="underline" href="<?php echo esc_url(IEPAP_CORE_PRO_VERSION_BUY_URL); ?>"
									target="_blank" rel="noopener noreferrer">
									<?php esc_html_e('Upgrade Now', 'import-export-posts-and-pages'); ?>
								</a>
							</div>
						</div>

						<!-- Comparison Table -->
						<div class="pro-free-features">
							<!-- Table Header Row -->
							<div class="dynamic-content">
								<p><?php esc_html_e('General Features', 'import-export-posts-and-pages'); ?></p>
								<div class="free-title">
									<p><?php esc_html_e('Free', 'import-export-posts-and-pages'); ?></p>
									<p><?php esc_html_e('Pro', 'import-export-posts-and-pages'); ?></p>
								</div>
							</div>

							<!-- Feature: Automatically Create New Google Spreadsheet -->
							<div class="feature-data">
								<p><?php esc_html_e('Automatically Create New Google Spreadsheet', 'import-export-posts-and-pages'); ?>
								</p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Automatcailly Create New Google Sheets -->
							<div class="feature-data">
								<p><?php esc_html_e('Automatically Create New Google Sheets', 'import-export-posts-and-pages'); ?>
								</p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Download Excel & CSV -->
							<div class="feature-data">
								<p><?php esc_html_e('Download Excel & CSV', 'import-export-posts-and-pages'); ?></p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Automatically Clear Google Spreadsheet -->
							<div class="feature-data">
								<p><?php esc_html_e('Automatically Clear Google Spreadsheet', 'import-export-posts-and-pages'); ?>
								</p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Freeze Headers (First Row of the Google Spreadsheet) -->
							<div class="feature-data">
								<p><?php esc_html_e('Freeze Header Row', 'import-export-posts-and-pages'); ?>
								</p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>


							<!-- Feature: Enable/Disable Sheet Headers -->
							<div class="feature-data">
								<p><?php esc_html_e('Enable/Disable Sheet Headers', 'import-export-posts-and-pages'); ?></p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-x">
										<path d="M18 6 6 18"></path>
										<path d="m6 6 12 12"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Reorder Sheet Headers (Spreadsheet Columns) -->
							<div class="feature-data">
								<p><?php esc_html_e('Reorder Sheet Headers (Spreadsheet Columns)', 'import-export-posts-and-pages'); ?>
								</p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-x">
										<path d="M18 6 6 18"></path>
										<path d="m6 6 12 12"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Add Custom Headers from Metadata -->
							<div class="feature-data">
								<p><?php esc_html_e('Add Custom Headers from Metadata', 'import-export-posts-and-pages'); ?>
								</p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-x">
										<path d="M18 6 6 18"></path>
										<path d="m6 6 12 12"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Custom Post Types as Sheets -->
							<div class="feature-data">
								<p><?php esc_html_e('Custom Post Types as Sheets', 'import-export-posts-and-pages'); ?></p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-x">
										<path d="M18 6 6 18"></path>
										<path d="m6 6 12 12"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Schedule Auto Sync (Export) -->
							<div class="feature-data">
								<p><?php esc_html_e('Schedule Auto Sync (Export)', 'import-export-posts-and-pages'); ?></p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-x">
										<path d="M18 6 6 18"></path>
										<path d="m6 6 12 12"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: Schedule Auto Import -->
							<div class="feature-data">
								<p><?php esc_html_e('Schedule Auto Import', 'import-export-posts-and-pages'); ?></p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-x">
										<path d="M18 6 6 18"></path>
										<path d="m6 6 12 12"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

							<!-- Feature: User Settings Option -->
							<div class="feature-data">
								<p><?php esc_html_e('User Settings', 'import-export-posts-and-pages'); ?></p>
								<div class="feature-icon">
									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-x">
										<path d="M18 6 6 18"></path>
										<path d="m6 6 12 12"></path>
									</svg>

									<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
										fill="none" stroke="#16A34A" stroke-width="2" stroke-linecap="round"
										stroke-linejoin="round" class="lucide lucide-check">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
								</div>
							</div>

						</div>
					</div>
				</div>
				<?php

				if (!empty($iepap_core_error) || !empty($iepap_core_error_general)) {
					// Keep only links (e.g. the documentation link); all other markup is removed.
					$error_allowed_html = array(
						'a' => array(
							'href'   => true,
							'target' => true,
							'rel'    => true,
						),
					);
					$error_msg = trim(wp_kses(!empty($iepap_core_error_general) ? $iepap_core_error_general : $iepap_core_error, $error_allowed_html));
					if ($error_msg) {
						// Double-encode so entities escaped earlier are not turned back into markup when the script reads the value.
						?>
						<input type="hidden" id="error-message" value="<?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8', true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Double-encoded; contents already filtered by wp_kses(). ?>">
						<?php
					}
					?>
				<?php } elseif (isset($_POST['submit'])) { ?>
					<input type="hidden" id="success-message"
						value="<?php echo esc_attr__('Settings saved successfully.', 'import-export-posts-and-pages'); ?>">
					<?php
				}
				$token_error_val = 0;
				if ($iepap_core_token_error) {
					$token_error_val = 1;
				}
				?>
				<input type="hidden" id="token-error" value="<?php echo esc_attr($token_error_val); ?>">
				<input type="hidden" id="iepap-core-is-connected" value="<?php echo self::$instance_api->checkcredenatials() ? '1' : '0'; ?>">
				<input type="hidden" id="iepap-core-oauth-mode" value="<?php echo esc_attr($oauth_mode); ?>">
				<div class="clear"></div>
			</div>
			<div class="clear"></div>

			<!-- Unlock Pro Features -->
			<div class="iepap-core-tabs-main iepap-core-pro-main">
				<div class="upgrade-pro-navtabcontent">
					<div class="iepap-core-navtabcontent">
						<div class="generalSetting-section">
							<div class="box-border">
								<div class="unlock-pro-content">
									<div class="unlock-pro-title">
										<svg width="64" height="56" viewBox="0 0 64 56" fill="none"
											xmlns="http://www.w3.org/2000/svg">
											<path
												d="M20.9521 4.49219C26.2038 1.9958 32.146 1.35206 37.8105 2.66504C43.4752 3.97804 48.5287 7.17034 52.1465 11.7227C55.3478 15.7509 57.2568 20.6337 57.6543 25.7334H54.2324C53.8432 21.4057 52.198 17.2692 49.4766 13.8447C46.3383 9.89585 41.9548 7.12637 37.041 5.9873C32.1271 4.84831 26.9717 5.40664 22.416 7.57227C20.0832 8.68124 17.6708 10.5132 15.5957 12.5684C14.1879 13.9626 12.8819 15.5127 11.833 17.0889L9.59082 15.082C12.1905 10.477 16.1542 6.77301 20.9521 4.49219Z"
												fill="#4169E1" stroke="#4169E1" stroke-width="4" />
											<path
												d="M9.48975 29.7333C9.8653 33.9608 11.4252 38.012 14.0103 41.412C17.0007 45.3451 21.1975 48.1897 25.9585 49.5106C30.7195 50.8315 35.7822 50.5565 40.3716 48.7264C42.7389 47.7824 45.2135 46.1131 47.3716 44.2225C48.8135 42.9593 50.1674 41.5489 51.2935 40.1122L53.2524 42.2411C50.3731 46.4591 46.2973 49.7365 41.5327 51.6366C36.307 53.7205 30.5417 54.0342 25.1206 52.5302C19.6996 51.0261 14.9211 47.7867 11.5161 43.3085C8.51618 39.3629 6.72919 34.6468 6.34619 29.7333H9.48975Z"
												fill="#4169E1" stroke="#4169E1" stroke-width="4" />
											<path
												d="M47.0158 27.1168L55.4635 36.9778L64.0003 27.0222H58.6144H52.6613H46.9336L47.0158 27.1168Z"
												fill="#4169E1" />
											<path
												d="M16.9846 31.1943L8.53702 21.3333L0.000234604 31.2888L5.38608 31.2888L11.3392 31.2888L17.0669 31.2888L16.9846 31.1943Z"
												fill="#4169E1" />
										</svg>
										<span><?php esc_html_e('Unlock Pro Features', 'import-export-posts-and-pages'); ?></span>
									</div>
									<h1><?php esc_html_e('Supercharge Your Data Sync with WPSyncSheets Pro!', 'import-export-posts-and-pages'); ?>
									</h1>
								</div>
								<p class="text">
									<?php esc_html_e('Sync post and page data with Google Sheets in real time, effortlessly and accurately.', 'import-export-posts-and-pages'); ?>
								</p>

								<ul class="pro-features-content">
									<li>
										<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
											fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
											stroke-linejoin="round" class="lucide lucide-check text-brand-primary-600">
											<path d="M20 6 9 17l-5-5"></path>
										</svg><span><?php esc_html_e('Reorder Sheet Headers (Spreadsheet Columns)', 'import-export-posts-and-pages'); ?></span>
									</li>
									<li>
										<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
											fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
											stroke-linejoin="round" class="lucide lucide-check text-brand-primary-600">
											<path d="M20 6 9 17l-5-5"></path>
										</svg><span><?php esc_html_e('Add Custom Headers from Metadata', 'import-export-posts-and-pages'); ?></span>
									</li>
									<li>
										<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
											fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
											stroke-linejoin="round" class="lucide lucide-check text-brand-primary-600">
											<path d="M20 6 9 17l-5-5"></path>
										</svg><span><?php esc_html_e('User Settings', 'import-export-posts-and-pages'); ?></span>
									</li>
									<li>
										<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
											fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
											stroke-linejoin="round" class="lucide lucide-check text-brand-primary-600">
											<path d="M20 6 9 17l-5-5"></path>
										</svg><span><?php esc_html_e('And More...', 'import-export-posts-and-pages'); ?></span>
									</li>
								</ul>

								<div class="unlock-pro-button-section">
									<a class="underline" href="<?php echo esc_url(IEPAP_CORE_PRO_VERSION_BUY_URL); ?>"
										target="_blank" rel="noopener noreferrer">
										<?php esc_html_e('Upgrade Now', 'import-export-posts-and-pages'); ?>
									</a>
									<a class="no-underline" href="javascript:void(0)"
										onclick="iepapCoreNavTabFreeVsPro(event, 'iepap-core-nav-freevspro')">
										<?php esc_html_e('Free vs Pro', 'import-export-posts-and-pages'); ?>
									</a>
								</div>
							</div>

							<div class="pro-feature-img">
								<img src="<?php echo esc_url(IEPAP_CORE_URL . 'assets/images/pro.png'); ?>"
									alt="<?php esc_attr_e('WPSyncSheets Pro preview', 'import-export-posts-and-pages'); ?>">
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
	/**
	 * Reset Google API Settings
	 */
	public static function iepap_core_reset_settings()
	{
		if ( ! current_user_can( 'manage_options' ) ) {
			echo 'permissionerror';
			wp_die();
		}
		check_ajax_referer( 'iepap_core_nonce', 'iepap_core_nonce_token' );
		try {
			$iepap_core_google_settings = IEPAP_CORE_Setting::iepap_core_option('iepap_core_google_settings');
			$settings = array();
			foreach ((array) $iepap_core_google_settings as $key => $value) {
				$settings[$key] = '';
			}
			IEPAP_CORE_Setting::iepap_core_update_option('iepap_core_google_settings', $settings);
			IEPAP_CORE_Setting::iepap_core_update_option('iepap_core_google_accessToken', '');
			// Match the Disconnect flow: forget the connected account and the saved connection mode.
			delete_option( 'iepap_core_google_account_email' );
			delete_option( 'iepap_core_oauth_mode' );
			if ( method_exists( 'IEPAP_CORE_Google_API_Functions', 'iepap_core_reset_connection_cache' ) ) {
				IEPAP_CORE_Google_API_Functions::iepap_core_reset_connection_cache();
			}
		} catch (Exception $e) {
			/* translators: %s: Error message */
			echo esc_html(sprintf(__('Error: %s', 'import-export-posts-and-pages'), $e->getMessage()));
			wp_die();
		}
		echo 'successful';
		wp_die();
	}
	/**
	 * Get changelog.
	 *
	 * @param string $plugin_path plugin path.
	 */
	public static function iepap_core_get_plugin_changelog($plugin_path)
	{
		// Path to the readme.txt file.
		$readme_file = $plugin_path . '/readme.txt';

		// Check if the file exists.
		if (!file_exists($readme_file)) {
			return '';
		}

		// Read the file content.
		$content = file_get_contents($readme_file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if (!$content || is_wp_error($content)) {
			return '';
		}

		// Regular expression to extract the Changelog section.
		$pattern = '/==\s*Changelog\s*==\s*(.*?)(==|$)/is';

		// Match the pattern.
		if (preg_match($pattern, $content, $matches)) {
			// Extracted Changelog section.
			$changelog_content = trim($matches[1]);

			// Regular expression to parse individual versions.
			$version_pattern = '/=+\s*([^\=]+?)\s*=+\s*(.*?)(?==+\s*[^\=]+?\s*=+|$)/is';
			preg_match_all($version_pattern, $changelog_content, $version_matches, PREG_SET_ORDER);

			$html_output = '';

			foreach ($version_matches as $version_match) {
				$version = trim($version_match[1] ? $version_match[1] : '');
				$changes = trim($version_match[2] ? $version_match[2] : '');

				if (empty($version) || empty($changes)) {
					continue;
				}

				// Convert changes to list items.
				$change_items = preg_split('/\r\n|\r|\n/', $changes);
				$change_items = array_filter(array_map('trim', $change_items));

				/* translators: %s: Plugin version number */
				$html_output .= '<h5><strong>' . sprintf(esc_html__('Version %s', 'import-export-posts-and-pages'), esc_html($version)) . "</strong></h5>\n<ol>\n";

				foreach ($change_items as $item) {
					// Remove leading '*' and trim the item.
					$item = ltrim($item, '* ');
					if (!empty($item)) {
						$html_output .= '<li>' . esc_html($item) . "</li>\n";
					}
				}

				$html_output .= "</ol>\n<hr class=\"wp-block-separator has-css-opacity\">\n";
			}

			// Remove any unintended <br> tags.
			return str_replace(array('<br>', '<br/>', '<br />'), '', $html_output);
		} else {
			return '';
		}
	}
}
new IEPAP_Core_Plugin_Settings();
