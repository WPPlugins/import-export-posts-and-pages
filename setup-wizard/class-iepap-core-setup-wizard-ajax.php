<?php
/**
 * Setup Wizard AJAX Handlers for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class IEPAP_CORE_Setup_Wizard_AJAX {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$actions = array(
			'save_api',
			'save_api_direct',
			'reset_api',
			'save_database',
			'save_post_type',
			'save_mapping',
			'save_settings',
			'run_test',
			'complete',
		);

		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_iepap_core_setup_wizard_' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Security & capability check helper.
	 */
	private function verify_request() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'import-export-posts-and-pages' ) ) );
		}

		// Keep the wizard session of this user alive (requests from the Settings page are not wizard steps).
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( empty( $_POST['from_settings'] ) ) {
			IEPAP_CORE_Setup_Wizard_State::refresh_in_progress();
		}
	}

	/**
	 * Send a JSON error when the prerequisites of a wizard step are not met.
	 *
	 * @param string $step Step key.
	 */
	private function require_step( $step ) {
		$error = IEPAP_CORE_Setup_Wizard::get_step_prerequisite_error( $step );
		if ( '' !== $error ) {
			wp_send_json_error( array( 'message' => $error ) );
		}
	}

	/**
	 * Plain-text message of the last Google API error, with a fallback.
	 *
	 * @param string $fallback Fallback message.
	 * @return string
	 */
	private function get_api_error( $fallback ) {
		$error = (string) IEPAP_CORE_Google_API_Functions::$last_error;
		return '' !== $error ? wp_strip_all_tags( $error ) : $fallback;
	}

	/**
	 * Quote a sheet name for use in an A1 range.
	 *
	 * @param string $sheet_name Sheet name.
	 * @param string $range      Cell range.
	 * @return string
	 */
	private function sheet_range( $sheet_name, $range ) {
		return "'" . str_replace( "'", "''", (string) $sheet_name ) . "'!" . $range;
	}

	/**
	 * Step 1: Save Google API Client ID / Secret and return auth URL.
	 */
	public function save_api() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$client_id     = isset( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
		$client_secret = isset( $_POST['client_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['client_secret'] ) ) : '';

		if ( empty( $client_id ) || empty( $client_secret ) ) {
			wp_send_json_error( array( 'message' => __( 'Client ID and Client Secret are required.', 'import-export-posts-and-pages' ) ) );
		}

		$google_api = IEPAP_Core_Plugin_Settings::iepap_core_google_api();

		// Reset old tokens
		$google_api->iepap_core_update_option( 'iepap_core_google_accessToken', '' );

		// Update mode to manual
		update_option( 'iepap_core_oauth_mode', 'manual' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( empty( $_POST['from_settings'] ) ) {
			set_transient( 'iepap_core_oauth_from_wizard', 1, 600 );
		} else {
			delete_transient( 'iepap_core_oauth_from_wizard' );
		}

		// Save credentials
		$iepap_core_google_settings = array( $client_id, $client_secret, '' );
		$google_api->iepap_core_update_option( 'iepap_core_google_settings', $iepap_core_google_settings );

		// Generate auth URL
		$auth_url = $google_api->getClient( 1 );

		if ( filter_var( $auth_url, FILTER_VALIDATE_URL ) ) {
			IEPAP_CORE_Setup_Wizard_State::update_state( array(
				'current_step' => 'api',
			) );

			wp_send_json_success( array(
				'auth_url' => $auth_url,
			) );
		} else {
			$error_msg = __( 'Failed to generate Google auth URL. Please check your credentials.', 'import-export-posts-and-pages' );
			if ( is_string( $auth_url ) && ! empty( $auth_url ) ) {
				$error_msg = sprintf(
					/* translators: 1: Error message about the credentials, 2: Error returned by Google */
					__( '%1$s Error: %2$s', 'import-export-posts-and-pages' ),
					$error_msg,
					wp_strip_all_tags( $auth_url )
				);
			}
			wp_send_json_error( array(
				'message' => $error_msg,
			) );
		}
	}

	/**
	 * Step 1: Save Google API connection mode to direct and return auth URL.
	 */
	public function save_api_direct() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$google_api = IEPAP_Core_Plugin_Settings::iepap_core_google_api();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( empty( $_POST['from_settings'] ) ) {
			set_transient( 'iepap_core_oauth_from_wizard', 1, 600 );
		} else {
			delete_transient( 'iepap_core_oauth_from_wizard' );
		}


		$auth_url = $google_api->start_direct_connection();

		if ( is_wp_error( $auth_url ) ) {
			wp_send_json_error( array(
				'message' => wp_strip_all_tags( $auth_url->get_error_message() ),
			) );
		}

		if ( filter_var( $auth_url, FILTER_VALIDATE_URL ) ) {
			IEPAP_CORE_Setup_Wizard_State::update_state( array(
				'current_step' => 'api',
			) );

			wp_send_json_success( array(
				'auth_url' => $auth_url,
			) );
		} else {
			wp_send_json_error( array(
				'message' => __( 'Failed to generate Google direct auth URL.', 'import-export-posts-and-pages' ),
			) );
		}
	}

	/**
	 * Step 1: Reset Google API Credentials.
	 */
	public function reset_api() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$google_api = IEPAP_Core_Plugin_Settings::iepap_core_google_api();

		// Remotely disconnect direct connection if active, and reset options locally
		$google_api->disconnect_site();

		// Also make sure settings are cleared
		$google_api->iepap_core_update_option( 'iepap_core_google_settings', array( '', '', '' ) );

		if ( ! empty( $_POST['from_settings'] ) ) {
			IEPAP_CORE_Setup_Wizard_State::update_state( array(
				'current_step' => 'api',
			) );
		} else {
			IEPAP_CORE_Setup_Wizard_State::reset();
		}


		wp_send_json_success( array(
			'message'      => __( 'Credentials reset successfully.', 'import-export-posts-and-pages' ),
			'redirect_url' => ! empty( $_POST['from_settings'] ) ? admin_url( 'admin.php?page=wpsyncsheets-for-core&navtab=iepap-core-nav-googleapi' ) : admin_url( 'admin.php?page=wpsyncsheets-for-core&step=api&wizard=1' ),
		) );
	}

	/**
	 * Step 2: Save Spreadsheet Setup (Select existing or Create New).
	 */
	public function save_database() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();
		$this->require_step( 'database' );

		$mode                 = isset( $_POST['spreadsheet_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_mode'] ) ) : 'existing';
		$spreadsheet_id       = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
		$new_spreadsheet_name = isset( $_POST['new_spreadsheet_name'] ) ? sanitize_text_field( wp_unslash( $_POST['new_spreadsheet_name'] ) ) : '';

		$google_api = IEPAP_Core_Plugin_Settings::iepap_core_google_api();

		try {
			if ( 'new' === $mode ) {
				if ( empty( $new_spreadsheet_name ) ) {
					wp_send_json_error( array( 'message' => __( 'Please enter a name for the new spreadsheet.', 'import-export-posts-and-pages' ) ) );
				}

				// Create Spreadsheet with initial default sheet "Posts"
				$requestbody = $google_api->newspreadsheetobject( $new_spreadsheet_name, 'Posts' );
				$response    = $google_api->createspreadsheet( $requestbody );

				if ( empty( $response ) || empty( $response['spreadsheetId'] ) ) {
					wp_send_json_error( array( 'message' => $this->get_api_error( __( 'Failed to create spreadsheet on Google Drive.', 'import-export-posts-and-pages' ) ) ) );
				}

				$spreadsheet_id = $response['spreadsheetId'];
			}

			if ( empty( $spreadsheet_id ) ) {
				wp_send_json_error( array( 'message' => __( 'Spreadsheet must be selected or created.', 'import-export-posts-and-pages' ) ) );
			}

			// Save to plugin settings
			IEPAP_CORE_Setting::iepap_core_update_option( 'iepap_core_spreadsheet', $spreadsheet_id );

			// Update state
			IEPAP_CORE_Setup_Wizard_State::update_state( array(
				'current_step' => 'post-type',
			) );

			wp_send_json_success( array(
				'spreadsheet_id' => $spreadsheet_id,
				'message'        => __( 'Spreadsheet configured successfully!', 'import-export-posts-and-pages' ),
			) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => wp_strip_all_tags( $e->getMessage() ) ) );
		}
	}

	/**
	 * Step 3: Save Post Type Configuration & Sheet Tab.
	 */
	public function save_post_type() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();
		$this->require_step( 'post-type' );

		$selected_sheets = isset( $_POST['iepap_core_sheets'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['iepap_core_sheets'] ) ) : array();
		$custom_names    = isset( $_POST['iepap_core_sheets_custom'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['iepap_core_sheets_custom'] ) ) : array();

		// Only the default post type sheets can be configured in the wizard.
		$selected_sheets = array_values( array_intersect( $selected_sheets, array( 'Posts', 'Pages' ) ) );

		if ( empty( $selected_sheets ) ) {
			wp_send_json_error( array( 'message' => __( 'Please select at least one post type to synchronize.', 'import-export-posts-and-pages' ) ) );
		}

		$new_sheets     = array();
		$spreadsheet_id = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_spreadsheet' );
		$google_api     = IEPAP_Core_Plugin_Settings::iepap_core_google_api();
		$saved_sheets   = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheets' );
		if ( ! is_array( $saved_sheets ) ) {
			$saved_sheets = array();
		}

		foreach ( $selected_sheets as $sheet ) {
			if ( isset( $saved_sheets[ $sheet ] ) && '' !== trim( (string) $saved_sheets[ $sheet ] ) ) {
				// Keep the tab name saved from the Settings page for a post type that stays selected.
				$custom_name = (string) $saved_sheets[ $sheet ];
			} else {
				$custom_name = ( isset( $custom_names[ $sheet ] ) && '' !== trim( $custom_names[ $sheet ] ) ) ? $custom_names[ $sheet ] : $sheet;
			}
			$new_sheets[ $sheet ] = $custom_name;
		}

		// Create the tabs that do not exist yet.
		try {
			$response = $google_api->get_sheet_listing( $spreadsheet_id );
			if ( ! $response ) {
				wp_send_json_error( array( 'message' => $this->get_api_error( __( 'Could not read the tabs of the selected spreadsheet.', 'import-export-posts-and-pages' ) ) ) );
			}
			$existing_tabs = $google_api->get_sheet_list( $response );

			foreach ( $new_sheets as $sheet_name ) {
				if ( ! array_key_exists( $sheet_name, $existing_tabs ) ) {
					$google_api->newsheetobject(
						array(
							'spreadsheetid' => $spreadsheet_id,
							'sheetname'     => $sheet_name,
						)
					);
				}
			}
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => wp_strip_all_tags( $e->getMessage() ) ) );
		}

		IEPAP_CORE_Setting::iepap_core_update_option( 'iepap_core_sheets', $new_sheets );

		// Select the first active post type for wizard state configuration
		$keys             = array_keys( $new_sheets );
		$first_sheet_name = $new_sheets[ $keys[0] ];
		$first_post_type  = ( 'Pages' === $keys[0] ) ? 'page' : 'post';

		// Update wizard state
		IEPAP_CORE_Setup_Wizard_State::update_state( array(
			'current_step'        => 'mapping',
			'selected_post_type'  => $first_post_type,
			'selected_sheet_name' => $first_sheet_name,
		) );

		wp_send_json_success( array(
			'message' => __( 'Post type settings saved successfully!', 'import-export-posts-and-pages' ),
		) );
	}

	/**
	 * Merge the posted headers into the saved header list.
	 *
	 * Saved entries that are not regular headers (e.g. Insert/Update/Delete) keep their positions;
	 * regular headers take the posted order; new headers are appended.
	 *
	 * @param array $saved_headers  Saved header labels.
	 * @param array $saved_custom   Saved custom header labels.
	 * @param array $posted_headers Posted header labels.
	 * @param array $posted_custom  Posted custom header labels.
	 * @return array Array of headers and custom headers.
	 */
	private function merge_saved_headers( $saved_headers, $saved_custom, $posted_headers, $posted_custom ) {
		$known   = array_unique( array_merge( array_values( IEPAP_CORE_Setting::iepap_core_get_header_label_map() ), $posted_headers ) );
		$queue_h = array_values( $posted_headers );
		$queue_c = array_values( $posted_custom );
		$headers = array();
		$custom  = array();

		foreach ( array_values( $saved_headers ) as $index => $label ) {
			if ( ! is_scalar( $label ) || '' === (string) $label ) {
				continue;
			}
			if ( in_array( $label, $known, true ) ) {
				if ( ! empty( $queue_h ) ) {
					$headers[] = array_shift( $queue_h );
					$custom[]  = array_shift( $queue_c );
				}
			} elseif ( ! in_array( $label, $headers, true ) ) {
				$headers[] = (string) $label;
				$custom[]  = ( isset( $saved_custom[ $index ] ) && '' !== (string) $saved_custom[ $index ] ) ? (string) $saved_custom[ $index ] : (string) $label;
			}
		}

		foreach ( $queue_h as $index => $label ) {
			$headers[] = $label;
			$custom[]  = isset( $queue_c[ $index ] ) ? $queue_c[ $index ] : $label;
		}

		return array( $headers, $custom );
	}

	/**
	 * Step 4: Save Field & Header Mapping.
	 */
	public function save_mapping() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();
		$this->require_step( 'mapping' );

		$headers_keys   = array();
		$custom_labels  = array();

		$total_fields = isset( $_POST['iepap_core_total_mapping_fields'] ) ? intval( $_POST['iepap_core_total_mapping_fields'] ) : 0;

		for ( $i = 0; $i < $total_fields; $i++ ) {
			if ( isset( $_POST['header_value_' . $i] ) && isset( $_POST['header_shortcode_' . $i] ) ) {
				$shortcode = sanitize_text_field( wp_unslash( $_POST['header_shortcode_' . $i] ) );
				$value     = sanitize_text_field( wp_unslash( $_POST['header_value_' . $i] ) );

				if ( empty( $value ) || empty( $shortcode ) ) {
					continue;
				}

				// Sheet headers are always enabled, so every posted field is mapped.
				$headers_keys[]  = $shortcode;
				$custom_labels[] = $value;
			}
		}

		// Store header labels (the format used by the Settings tab, sync and import) and include any missing header.
		list( $posted_headers, $posted_custom ) = IEPAP_CORE_Setting::iepap_core_ensure_all_headers( $headers_keys, $custom_labels );

		// Keep saved entries that are not regular headers (e.g. Insert/Update/Delete) at their positions.
		$saved_headers = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheet_headers_list' );
		$saved_custom  = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheet_headers_list_custom' );
		$saved_headers = is_array( $saved_headers ) ? array_values( IEPAP_CORE_Setting::iepap_core_normalize_header_list( $saved_headers ) ) : array();
		$saved_custom  = is_array( $saved_custom ) ? array_values( $saved_custom ) : array();

		list( $headers_keys, $custom_labels ) = $this->merge_saved_headers( $saved_headers, $saved_custom, $posted_headers, $posted_custom );

		if ( empty( $headers_keys ) ) {
			wp_send_json_error( array( 'message' => __( 'No sheet headers are available to map to your spreadsheet.', 'import-export-posts-and-pages' ) ) );
		}

		$headers_changed = ( $saved_headers !== $headers_keys );

		$spreadsheet_id = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_spreadsheet' );
		$sheets         = array_filter( array_map( 'strval', (array) IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheets' ) ) );
		$google_api     = IEPAP_Core_Plugin_Settings::iepap_core_google_api();

		$header_row = array( IEPAP_CORE_Setting::POST_ID_HEADER );
		foreach ( $headers_keys as $idx => $hkey ) {
			$header_row[] = ( isset( $custom_labels[ $idx ] ) && '' !== (string) $custom_labels[ $idx ] ) ? (string) $custom_labels[ $idx ] : (string) $hkey;
		}

		$sheets_to_write  = array();
		$sheets_with_data = array();

		try {
			foreach ( $sheets as $sheet_name ) {
				$current = $google_api->get_row_list( $spreadsheet_id, $this->sheet_range( $sheet_name, 'A1:ZZ1' ) );
				if ( ! $current ) {
					wp_send_json_error( array( 'message' => $this->get_api_error( __( 'Could not read the header row of the sheet.', 'import-export-posts-and-pages' ) ) ) );
				}
				$values      = $current->getValues();
				$current_row = ( is_array( $values ) && isset( $values[0] ) && is_array( $values[0] ) ) ? array_map( 'trim', array_map( 'strval', $values[0] ) ) : array();
				while ( ! empty( $current_row ) && '' === end( $current_row ) ) {
					array_pop( $current_row );
				}

				// Header row already up to date.
				if ( $current_row === $header_row ) {
					continue;
				}

				if ( ! empty( $current_row ) ) {
					$data_rows = $google_api->get_row_list( $spreadsheet_id, $this->sheet_range( $sheet_name, 'A2:A' ) );
					if ( ! $data_rows ) {
						wp_send_json_error( array( 'message' => $this->get_api_error( __( 'Could not read the rows of the sheet.', 'import-export-posts-and-pages' ) ) ) );
					}
					$has_data = false;
					foreach ( (array) $data_rows->getValues() as $row ) {
						if ( '' !== trim( implode( '', array_map( 'strval', (array) $row ) ) ) ) {
							$has_data = true;
							break;
						}
					}
					// Rewriting the header row would not move the data columns: leave it to the Settings page.
					if ( $has_data ) {
						$sheets_with_data[] = $sheet_name;
						continue;
					}
				}

				$sheets_to_write[] = $sheet_name;
			}

			// When columns of sheets with data must change, keep the saved headers so saving the Settings page moves the columns.
			if ( empty( $sheets_with_data ) || empty( $saved_headers ) || ! $headers_changed ) {
				IEPAP_CORE_Setting::iepap_core_update_option( 'iepap_core_sheet_headers_list', $headers_keys );
				IEPAP_CORE_Setting::iepap_core_update_option( 'iepap_core_sheet_headers_list_custom', $custom_labels );
			}

			$body = $google_api->valuerangeobject( array( $header_row ) );
			foreach ( $sheets_to_write as $sheet_name ) {
				$cleared = $google_api->clear(
					array(
						'spreadsheetid' => $spreadsheet_id,
						'sheetname'     => $this->sheet_range( $sheet_name, 'A1:ZZ1' ),
						'requestbody'   => $google_api->clearobject(),
					)
				);
				if ( false === $cleared ) {
					wp_send_json_error( array( 'message' => $this->get_api_error( __( 'Could not update the sheet headers.', 'import-export-posts-and-pages' ) ) ) );
				}

				$param   = $google_api->setparamater( $spreadsheet_id, $this->sheet_range( $sheet_name, 'A1' ), $body, array( 'valueInputOption' => 'USER_ENTERED' ) );
				$updated = $google_api->updateentry( $param );
				if ( false === $updated ) {
					wp_send_json_error( array( 'message' => $this->get_api_error( __( 'Could not update the sheet headers.', 'import-export-posts-and-pages' ) ) ) );
				}
			}
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => wp_strip_all_tags( $e->getMessage() ) ) );
		}

		IEPAP_CORE_Setup_Wizard_State::update_state( array(
			'current_step' => 'settings',
		) );

		$response = array(
			'message' => __( 'Header mapping saved successfully!', 'import-export-posts-and-pages' ),
		);
		if ( ! empty( $sheets_with_data ) ) {
			$response['notice'] = sprintf(
				/* translators: %s: Comma-separated list of sheet names */
				__( 'The header row of these sheets was not changed because they already contain data: %s. Save the settings once from the Settings page to update the sheet columns.', 'import-export-posts-and-pages' ),
				implode( ', ', $sheets_with_data )
			);
		}

		wp_send_json_success( $response );
	}

	/**
	 * Step 5: Save Settings.
	 */
	public function save_settings() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();
		$this->require_step( 'settings' );

		$freeze_value = isset( $_POST['freeze_header'] ) ? sanitize_text_field( wp_unslash( $_POST['freeze_header'] ) ) : '';
		// Stored as 1/0 like the Settings page ('yes' is accepted from older wizard scripts).
		$freeze = in_array( strtolower( $freeze_value ), array( '1', 'yes', 'on', 'true' ), true ) ? 1 : 0;

		IEPAP_CORE_Setting::iepap_core_update_option( 'iepap_core_freeze_header', $freeze );

		// Apply (or remove) the frozen header row on every configured sheet.
		$spreadsheet_id = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_spreadsheet' );
		$sheets         = array_values( array_filter( array_map( 'strval', (array) IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheets' ) ) ) );
		$buffering = false;
		try {
			IEPAP_CORE_Google_API_Functions::$last_error = '';
			// The helper echoes exception messages; keep them out of the JSON response.
			ob_start();
			$buffering = true;
			IEPAP_CORE_Setting::iepap_core_freeze_header( $spreadsheet_id, $freeze, 1, $sheets );
			ob_end_clean();
			$buffering = false;
			if ( '' !== (string) IEPAP_CORE_Google_API_Functions::$last_error ) {
				wp_send_json_error( array( 'message' => $this->get_api_error( __( 'Could not update the frozen header row.', 'import-export-posts-and-pages' ) ) ) );
			}
		} catch ( \Throwable $e ) {
			if ( $buffering ) {
				ob_end_clean();
			}
			wp_send_json_error( array( 'message' => wp_strip_all_tags( $e->getMessage() ) ) );
		}

		IEPAP_CORE_Setup_Wizard_State::update_state( array(
			'current_step' => 'testing',
		) );

		wp_send_json_success( array(
			'message' => __( 'Settings saved successfully!', 'import-export-posts-and-pages' ),
		) );
	}

	/**
	 * Step 6: Test Row Sync.
	 */
	public function run_test() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();
		$this->require_step( 'testing' );

		$spreadsheet_id = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_spreadsheet' );
		$sheets         = array_filter( array_map( 'strval', (array) IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheets' ) ) );

		// Sheet keys are the default sheet names; map them to post types.
		$post_types = array(
			'Posts' => 'post',
			'Pages' => 'page',
		);

		$test_names = array();
		$skipped    = array();
		$google_api = IEPAP_Core_Plugin_Settings::iepap_core_google_api();

		try {
			$listing = $google_api->get_sheet_listing( $spreadsheet_id );
			if ( ! $listing ) {
				wp_send_json_error( array( 'message' => $this->get_api_error( __( 'Could not read the tabs of the selected spreadsheet.', 'import-export-posts-and-pages' ) ) ) );
			}
			$existing_tabs = $google_api->get_sheet_list( $listing );

			foreach ( $sheets as $sheet_key => $s_name ) {
				$p_type = isset( $post_types[ $sheet_key ] ) ? $post_types[ $sheet_key ] : sanitize_key( $sheet_key );
				if ( ! post_type_exists( $p_type ) ) {
					continue;
				}

				// Use the most recent existing post of this type; never write sample rows to the live sheet.
				$posts = get_posts( array(
					'post_type'        => $p_type,
					'posts_per_page'   => 1,
					'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				) );

				if ( empty( $posts[0] ) ) {
					$type_object = get_post_type_object( $p_type );
					$type_label  = ( $type_object && isset( $type_object->labels->name ) ) ? $type_object->labels->name : $p_type;
					$skipped[]   = sprintf(
						/* translators: %s: Post type name (plural), e.g. Pages */
						__( 'No %s found to test. Create one and run the test again.', 'import-export-posts-and-pages' ),
						$type_label
					);
					continue;
				}

				$sample_post = $posts[0];

				if ( ! array_key_exists( $s_name, $existing_tabs ) ) {
					wp_send_json_error( array(
						'message' => sprintf(
							/* translators: %s: Sheet name */
							__( 'The sheet "%s" does not exist in the selected spreadsheet. Go back to the Post Type Sync step and save it again.', 'import-export-posts-and-pages' ),
							$s_name
						),
					) );
				}

				IEPAP_CORE_Google_API_Functions::$last_error = '';
				IEPAP_CORE_Setting::iepap_core_insert_data_into_sheet( $sample_post->ID, $s_name );
				// The helper returns nothing; failed Google API calls record their error.
				if ( '' !== (string) IEPAP_CORE_Google_API_Functions::$last_error ) {
					wp_send_json_error( array(
						'message' => $this->get_api_error( __( 'Test synchronization failed.', 'import-export-posts-and-pages' ) ),
					) );
				}

				$test_names[] = sprintf(
					/* translators: 1: Post title, 2: Post ID, 3: Sheet name */
					__( '%1$s (ID: %2$d) [%3$s]', 'import-export-posts-and-pages' ),
					wp_strip_all_tags( $sample_post->post_title ),
					$sample_post->ID,
					$s_name
				);
			}
		} catch ( \Throwable $e ) {
			wp_send_json_error( array(
				'message' => wp_strip_all_tags( $e->getMessage() ),
			) );
		}

		if ( empty( $test_names ) ) {
			wp_send_json_error( array(
				'message' => ! empty( $skipped ) ? implode( ' ', $skipped ) : __( 'Nothing could be tested.', 'import-export-posts-and-pages' ),
			) );
		}

		IEPAP_CORE_Setup_Wizard_State::update_state( array(
			'current_step' => 'complete',
		) );

		wp_send_json_success( array(
			'message'         => __( 'Test synchronization completed successfully!', 'import-export-posts-and-pages' ),
			'spreadsheet_url' => 'https://docs.google.com/spreadsheets/d/' . rawurlencode( $spreadsheet_id ) . '/edit',
			'test_item'       => implode( ', ', $test_names ),
			'skipped'         => $skipped,
		) );
	}

	/**
	 * Step 7: Finish & Complete Wizard.
	 */
	public function complete() {
		check_ajax_referer( 'iepap_core_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		IEPAP_CORE_Setup_Wizard_State::mark_completed();

		wp_send_json_success( array(
			'redirect_url' => admin_url( 'admin.php?page=wpsyncsheets-for-core' ),
			'message'      => __( 'Setup Wizard completed!', 'import-export-posts-and-pages' ),
		) );
	}
}

// Instantiate.
new IEPAP_CORE_Setup_Wizard_AJAX();
