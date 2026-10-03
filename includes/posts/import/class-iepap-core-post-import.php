<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
if ( ! class_exists( 'IEPAP_CORE_Post_Import' ) ) :
	/**
	 * Class IEPAP_CORE_Post_Import.
	 */
	class IEPAP_CORE_Post_Import extends IEPAP_CORE_Setting {
		/**
		 * Instance of IEPAP_CORE_Google_API_Functions
		 *
		 * @var $instance_api
		 */
		protected static $instance_api = null;
		/**
		 * Initialization
		 */
		public function __construct() {
			self::iepap_core_google_api();
			$iepap_core_include = new IEPAP_CORE_Include_Action();
			$iepap_core_include->iepap_core_include_post_import_ajax_hook();
		}
		/**
		 * Create Google Api Instance.
		 */
		public static function iepap_core_google_api() {
			if ( null === self::$instance_api ) {
				self::$instance_api = new \IEPAP_CORE_Google_API_Functions();
			}
			return self::$instance_api;
		}
		/**
		 * Get products count for syncronization
		 */
		public static function iepap_core_get_posts_import_count() {
			if ( ! current_user_can( 'manage_options' ) ) {
				echo 'permissionerror';
				die();
			}
			if ( ! isset( $_POST['iepap_core_general_settings'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iepap_core_general_settings'] ) ), 'save_general_settings' ) ) {
				echo 'nonceerror';
				die();
			}
			if ( ! self::$instance_api->checkcredenatials() ) {
				echo 'checkcredenatials';
				die();
			}
			$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );
			$spreadsheets_list       = self::$instance_api->get_spreadsheet_listing();
			if ( ! is_array( $spreadsheets_list ) ) {
				$spreadsheets_list = array();
			}
			if ( ! empty( $iepap_core_spreadsheetid ) && ! array_key_exists( $iepap_core_spreadsheetid, $spreadsheets_list ) ) {
				echo 'spreadsheetnotexist';
				die;
			}
			$iepap_core_sheets = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheets' ) );
			$iepap_core_insert_enabled = 1 === (int) self::iepap_core_option( 'iepap_core_post_insert' );
			$iepap_core_update_enabled = 1 === (int) self::iepap_core_option( 'iepap_core_post_update' );
			$iepap_core_delete_enabled = 1 === (int) self::iepap_core_option( 'iepap_core_post_delete' );
			if ( ! is_array( $iepap_core_sheets ) ) {
				$iepap_core_sheets = array();
			}
			$iepap_core_getactivesheets = array();
			foreach ( $iepap_core_sheets as $sheet => $iepap_core_sheetname ) {
				if ( ! self::iepap_core_check_sheet_exist( $iepap_core_spreadsheetid, $iepap_core_sheetname ) ) {
					continue;
				}
				$iepap_core_getactivesheets[] = $iepap_core_sheetname;
			}
			if ( empty( $iepap_core_getactivesheets ) ) {
				// Nothing to import: the JS shows its "no import columns" hint for an empty list.
				echo wp_json_encode( array() );
				die;
			}
			/*Get First Column Value from all sheets*/
			$iepap_core_response = false;
			try {
				$param                  = array();
				$param['spreadsheetid'] = $iepap_core_spreadsheetid;
				$param['ranges']        = array( 'ranges' => $iepap_core_getactivesheets );
				$iepap_core_response     = self::$instance_api->getbatchvalues( $param );
			} catch ( Exception $e ) {
				/* translators: %s: Error message */
				echo esc_html( sprintf( __( 'Error: %s', 'import-export-posts-and-pages' ), $e->getMessage() ) );
				die;
			}
			if ( ! $iepap_core_response || ! is_object( $iepap_core_response ) || ! method_exists( $iepap_core_response, 'getValueRanges' ) ) {
				// Google API call failed; this token is understood by the import-count JS handler.
				echo 'checkcredenatials';
				die;
			}
			$iepap_core_existingposts = array();
			$response                = array();
			$iepap_core_value_ranges = $iepap_core_response->getValueRanges();
			if ( ! is_array( $iepap_core_value_ranges ) ) {
				$iepap_core_value_ranges = array();
			}
			foreach ( $iepap_core_value_ranges as $iepap_core_post ) {
				if ( false !== strpos( $iepap_core_post->range, "'!A" ) ) {
					$iepap_core_rangetitle = explode( "'!A", $iepap_core_post->range );
				} else {
					$iepap_core_rangetitle = explode( '!A', $iepap_core_post->range );
				}
				$iepap_core_sheettitle = str_replace( "'", '', $iepap_core_rangetitle[0] );
				$iepap_core_data = $iepap_core_post->values;
				if ( ! is_array( $iepap_core_data ) || empty( $iepap_core_data ) ) {
					continue;
				}
				$iepap_core_existingposts[ $iepap_core_sheettitle ] = $iepap_core_data;
				$iepap_core_headers                                = array_shift( $iepap_core_data );
				if ( ! is_array( $iepap_core_headers ) ) {
					continue;
				}
				$iepap_core_update_posts                           = array();
				$iepap_core_delete_posts                           = array();
				$iepap_core_insert_posts                           = array();
				if ( $iepap_core_insert_enabled && in_array( 'Insert', $iepap_core_headers, true ) ) {
					$iepap_core_insert_key   = array_search( 'Insert', $iepap_core_headers, true );
					$iepap_core_insert_posts = array_values( array_filter( array_column( $iepap_core_data, $iepap_core_insert_key ) ) );
					$iepap_core_insert_posts = array_keys( parent::iepap_core_convert_int( $iepap_core_insert_posts ), 1, true );
				}
				if ( $iepap_core_update_enabled && in_array( 'Update', $iepap_core_headers, true ) ) {
					$iepap_core_update_key   = array_search( 'Update', $iepap_core_headers, true );
					$iepap_core_update_values = array_column( $iepap_core_data, $iepap_core_update_key );
					$iepap_core_update_posts  = array_keys( parent::iepap_core_convert_int( $iepap_core_update_values ), 1, true );
				}
				if ( $iepap_core_delete_enabled && in_array( 'Delete', $iepap_core_headers, true ) ) {
					$iepap_core_delete_key   = array_search( 'Delete', $iepap_core_headers, true );
					$iepap_core_delete_values = array_column( $iepap_core_data, $iepap_core_delete_key );
					$iepap_core_delete_posts  = array_keys( parent::iepap_core_convert_int( $iepap_core_delete_values ), 1, true );
				}
				$iepap_core_result_array = array();
				$totalimportposts       = 0;
				if ( count( $iepap_core_insert_posts ) > 0 ) {
					$iepap_core_result_array['insertposts'] = count( $iepap_core_insert_posts );
					$totalimportposts                     += count( $iepap_core_insert_posts );
				}
				if ( count( $iepap_core_update_posts ) > 0 ) {
					$iepap_core_result_array['updateposts'] = count( $iepap_core_update_posts );
					$totalimportposts                     += count( $iepap_core_update_posts );
				}
				if ( count( $iepap_core_delete_posts ) > 0 ) {
					$iepap_core_result_array['deleteposts'] = count( $iepap_core_delete_posts );
					$totalimportposts                     += count( $iepap_core_delete_posts );
				}
				if ( count( $iepap_core_insert_posts ) > 0 || count( $iepap_core_update_posts ) > 0 || count( $iepap_core_delete_posts ) > 0 ) {
					$iepap_core_result_array['sheet_name']       = $iepap_core_sheettitle;
					$iepap_core_result_array['totalimportposts'] = $totalimportposts;
					$response[]                                 = $iepap_core_result_array;
				}
			}
			echo wp_json_encode( $response );
			die;
		}
		/**
		 * Import product
		 */
		public static function iepap_core_post_import() {
			if ( ! current_user_can( 'manage_options' ) ) {
				echo 'permissionerror';
				die();
			}
			if ( ! isset( $_POST['iepap_core_general_settings'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iepap_core_general_settings'] ) ), 'save_general_settings' ) ) {
				echo 'nonceerror';
				die();
			}
			if ( ! self::$instance_api->checkcredenatials() ) {
				echo 'checkcredenatials';
				die();
			}
			$iepap_core_spreadsheetid   = self::iepap_core_option( 'iepap_core_spreadsheet' );
			$iepap_core_sheetname       = isset( $_POST['sheetname'] ) ? sanitize_text_field( wp_unslash( $_POST['sheetname'] ) ) : '';
			$iepap_core_existingposts   = array();
			$iepap_core_importpostcount = isset( $_POST['importpostcount'] ) ? sanitize_text_field( wp_unslash( $_POST['importpostcount'] ) ) : '';
			$iepap_core_importpostlimit = isset( $_POST['importpostlimit'] ) ? absint( wp_unslash( $_POST['importpostlimit'] ) ) : 0;
			if ( $iepap_core_importpostlimit < 1 ) {
				$iepap_core_importpostlimit = 100;
			}
			$iepap_core_woo_selections  = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheet_headers_list' ) );
			$iepap_core_insert_enabled  = 1 === (int) self::iepap_core_option( 'iepap_core_post_insert' );
			$iepap_core_update_enabled  = 1 === (int) self::iepap_core_option( 'iepap_core_post_update' );
			$iepap_core_delete_enabled  = 1 === (int) self::iepap_core_option( 'iepap_core_post_delete' );
			if ( ! $iepap_core_woo_selections || ! is_array( $iepap_core_woo_selections ) ) {
				echo 'savesettings';
				die();
			}
			$iepap_core_sheets = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheets' ) );
			if ( ! is_array( $iepap_core_sheets ) ) {
				$iepap_core_sheets = array();
			}
			$iepap_core_sheet_slug = array_search( $iepap_core_sheetname, $iepap_core_sheets, true );
			$post_type            = '';
			if ( false !== $iepap_core_sheet_slug ) {
				if ( in_array( strtolower( $iepap_core_sheet_slug ), array( 'posts', 'pages' ), true ) ) {
					$post_type = strtolower( rtrim( $iepap_core_sheet_slug, 's' ) );
				} else {
					$post_type = $iepap_core_sheet_slug;
				}
			}
			if ( empty( $post_type ) ) {
				echo 'savesettings';
				die();
			}
			array_unshift( $iepap_core_woo_selections, IEPAP_CORE_Setting::POST_ID_HEADER );
			$iepap_core_sheet    = "'" . $iepap_core_sheetname . "'!A:A";
			$iepap_core_allentry = self::$instance_api->get_row_list( $iepap_core_spreadsheetid, $iepap_core_sheetname );
			if ( ! $iepap_core_allentry ) {
				echo 'savesettings';
				die();
			}
			$iepap_core_data     = $iepap_core_allentry->getValues();
			if ( ! is_array( $iepap_core_data ) || empty( $iepap_core_data ) ) {
				echo 'savesettings';
				die();
			}
			$iepap_core_response            = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
			$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $iepap_core_response );
			// A sheetId of 0 is valid (first tab of a spreadsheet), so use null for "missing".
			$iepap_core_sheetid             = ( is_array( $iepap_core_existingsheetsnames ) && isset( $iepap_core_existingsheetsnames[ $iepap_core_sheetname ] ) && '' !== (string) $iepap_core_existingsheetsnames[ $iepap_core_sheetname ] ) ? $iepap_core_existingsheetsnames[ $iepap_core_sheetname ] : null;
			$iepap_core_has_sheetid         = null !== $iepap_core_sheetid;
			if ( ! $iepap_core_has_sheetid ) {
				echo 'sheeterror';
				die;
			}
			$iepap_core_post_ids = array_map(
				function( $iepap_core_element ) {
					if ( isset( $iepap_core_element[0] ) ) {
						return $iepap_core_element[0];
					} else {
						return '';
					}
				},
				$iepap_core_data
			);
				$iepap_core_sheetheaders = array_shift( $iepap_core_data );
				$iepap_core_insert_posts = array();
				$iepap_core_update_posts = array();
				$iepap_core_delete_posts = array();
			if ( ! is_array( $iepap_core_sheetheaders ) ) {
				$iepap_core_sheetheaders = array();
			}
			if ( $iepap_core_insert_enabled && in_array( 'Insert', $iepap_core_sheetheaders, true ) ) {
				$iepap_core_insert_key   = array_search( 'Insert', $iepap_core_sheetheaders, true );
				$iepap_core_insert_posts = array_map(
					function( $iepap_core_element ) use ( $iepap_core_insert_key ) {
						if ( isset( $iepap_core_element[ $iepap_core_insert_key ] ) ) {
							return $iepap_core_element[ $iepap_core_insert_key ];
						} else {
							return '';
						}
					},
					$iepap_core_data
				);
				$iepap_core_insert_posts = array_filter( $iepap_core_insert_posts );
				$iepap_core_insert_posts = array_filter(
					$iepap_core_insert_posts,
					function( $value ) {
						return 1 === (int) $value;
					}
				);
			}
			if ( $iepap_core_update_enabled && in_array( 'Update', $iepap_core_sheetheaders, true ) ) {
				$iepap_core_update_key   = array_search( 'Update', $iepap_core_sheetheaders, true );
				$iepap_core_update_posts = array_map(
					function( $iepap_core_element ) use ( $iepap_core_update_key ) {
						if ( isset( $iepap_core_element[ $iepap_core_update_key ] ) ) {
							return $iepap_core_element[ $iepap_core_update_key ];
						} else {
							return '';
						}
					},
					$iepap_core_data
				);
				$iepap_core_update_posts = array_filter( $iepap_core_update_posts );
				$iepap_core_update_posts = array_filter(
					$iepap_core_update_posts,
					function( $value ) {
						return 1 === (int) $value;
					}
				);
			}
			if ( $iepap_core_delete_enabled && in_array( 'Delete', $iepap_core_sheetheaders, true ) ) {
				$iepap_core_delete_key   = array_search( 'Delete', $iepap_core_sheetheaders, true );
				$iepap_core_delete_posts = array_map(
					function( $iepap_core_element ) use ( $iepap_core_delete_key ) {
						if ( isset( $iepap_core_element[ $iepap_core_delete_key ] ) ) {
							return $iepap_core_element[ $iepap_core_delete_key ];
						} else {
							return '';
						}
					},
					$iepap_core_data
				);
				$iepap_core_delete_posts = array_filter( $iepap_core_delete_posts );
				$iepap_core_delete_posts = array_filter(
					$iepap_core_delete_posts,
					function( $value ) {
						return 1 === (int) $value;
					}
				);
			}
				$error_message      = array();
				$deleterequestarray = array();
				$update_post_ids    = array();
				$delete_row_indexes = array();
				$newimportpost      = 0;
			if ( ! empty( $iepap_core_update_posts ) && empty( $error_message ) ) {
				foreach ( $iepap_core_update_posts as $iepap_core_postid => $iepap_core_val ) {
					// Stop once exactly "limit" rows have been processed in this batch.
					if ( $newimportpost >= $iepap_core_importpostlimit ) {
						break;
					}
					if ( 1 !== (int) $iepap_core_val ) {
						continue;
					}
					$iepap_core_post_index = $iepap_core_postid + 1;
					if ( ! isset( $iepap_core_data[ $iepap_core_postid ] ) ) {
						continue;
					}
					if ( isset( $iepap_core_post_ids[ $iepap_core_post_index ] ) && ! empty( $iepap_core_post_ids[ $iepap_core_post_index ] ) ) {
						$post_id = $iepap_core_post_ids[ $iepap_core_post_index ];
						$iepap_core_post_values = $iepap_core_data[ $iepap_core_postid ];
						$iepap_core_post = is_numeric( $post_id ) ? get_post( absint( $post_id ) ) : null;
						if ( is_null( $iepap_core_post ) ) {
							$error_message[] = 'notexists';
							continue;
						}
						$post_id = (int) $iepap_core_post->ID;
						// Skip rows whose post belongs to another post type or that the user cannot edit.
						if ( (string) $post_type !== (string) $iepap_core_post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
							$error_message[] = 'postNotEditable';
							continue;
						}
						if ( 'trash' !== (string) $iepap_core_post->post_status ) {
							$update_result = self::iepap_core_update_post( $post_id, $iepap_core_data[ $iepap_core_postid ] );
							if ( ! $update_result ) {
								$error_message[] = 'updatefailed';
								continue;
							}
							$update_post_ids[] = $post_id;
							if ( $iepap_core_has_sheetid ) {
								$delete_row_indexes[] = $iepap_core_postid + 1;
							}
						} else {
							$error_message[] = 'notexists';
							continue;
						}
					} else {
						$error_message[] = 'addpostId';
							continue;
					}
					$newimportpost++;
				}
			}
			if ( ! empty( $iepap_core_delete_posts ) ) {
				foreach ( $iepap_core_delete_posts as $iepap_core_postid => $iepap_core_val ) {
					if ( $newimportpost >= $iepap_core_importpostlimit ) {
						break;
					}
					if ( 1 !== (int) $iepap_core_val ) {
						continue;
					}
					if ( ! isset( $iepap_core_data[ $iepap_core_postid ] ) ) {
						continue;
					}
					$iepap_core_post_index = $iepap_core_postid + 1;
					if ( isset( $iepap_core_post_ids[ $iepap_core_post_index ] ) && ! empty( $iepap_core_post_ids[ $iepap_core_post_index ] ) ) {
						$post_id = $iepap_core_post_ids[ $iepap_core_post_index ];
						$iepap_core_post = is_numeric( $post_id ) ? get_post( absint( $post_id ) ) : null;
						if ( is_null( $iepap_core_post ) ) {
							$error_message[] = 'notexists';
							continue;
						}
						$post_id = (int) $iepap_core_post->ID;
						// Skip rows whose post belongs to another post type or that the user cannot delete.
						if ( (string) $post_type !== (string) $iepap_core_post->post_type || ! current_user_can( 'delete_post', $post_id ) ) {
							continue;
						}
						if ( 'trash' !== (string) $iepap_core_post->post_status ) {
							remove_action( 'wp_trash_post', 'IEPAP_CORE_Setting::iepap_core_wcgs_trash', 10 );
							$trashed_post = wp_trash_post( $post_id );
							if ( ! $trashed_post || is_wp_error( $trashed_post ) ) {
								$error_message[] = 'trashfailed';
								continue;
							}
							if ( $iepap_core_has_sheetid ) {
								$delete_row_indexes[] = $iepap_core_postid + 1;
							}
						} else {
							$error_message[] = 'notexists';
							continue;
						}
					} else {
						$error_message[] = 'addpostId';
							continue;
					}
					$newimportpost++;
				}
			}
			if ( ! empty( $iepap_core_insert_posts ) && empty( $error_message ) ) {
				foreach ( $iepap_core_insert_posts as $iepap_core_post_index => $iepap_core_val ) {
					if ( $newimportpost >= $iepap_core_importpostlimit ) {
						break;
					}
					if ( 1 !== (int) $iepap_core_val ) {
						continue;
					}
					if ( ! isset( $iepap_core_data[ $iepap_core_post_index ] ) ) {
						continue;
					}
					$iepap_core_post_values   = $iepap_core_data[ $iepap_core_post_index ];
					$iepap_core_post_name_key = array_search( 'Post Title', $iepap_core_woo_selections, true );
					$iepap_core_post_name     = isset( $iepap_core_post_values[ $iepap_core_post_name_key ] ) ? self::iepap_core_sanitize_imported_field( 'post_title', $iepap_core_post_values[ $iepap_core_post_name_key ] ) : '';
					$iepap_core_post_id = isset( $iepap_core_post_values[0] ) ? $iepap_core_post_values[0] : '';
					if ( ! empty( $iepap_core_post_name ) && empty( $iepap_core_post_id ) ) {
						$new_post = array(
							'post_title'  => $iepap_core_post_name,
							'post_type'   => $post_type,
							'post_status' => 'publish',
						);
						// Creating the post (wp_insert_post expects slashed data).
						$post_id = wp_insert_post( wp_slash( $new_post ) );
						if ( is_wp_error( $post_id ) || ! $post_id ) {
							continue;
						}
						if ( $iepap_core_has_sheetid ) {
							$delete_row_indexes[] = $iepap_core_post_index + 1;
						}
						self::iepap_core_update_post( $post_id, $iepap_core_post_values, 'insert' );
						$update_post_ids[] = $post_id;
					} elseif ( ! empty( $iepap_core_post_id ) ) {
						$error_message[] = 'postIdexist';
							continue;
					} elseif ( false === $iepap_core_post_name_key ) {
						$error_message[] = 'addpostnamecolumn';
							continue;
					} else {
						$error_message[] = 'addpostname';
							continue;
					}
					$newimportpost++;
				}
			}
			if ( ! empty( $delete_row_indexes ) ) {
				sort( $delete_row_indexes );
				$delete_row_indexes_count = count( $delete_row_indexes );
				$requests                 = array();
				for ( $i = 0;$i < $delete_row_indexes_count;$i++ ) {
					if ( 0 === (int) $i ) {
						$startindex = $delete_row_indexes[0];
					} elseif ( $delete_row_indexes[ $i ] - $delete_row_indexes[ $i - 1 ] > 1 ) {
						$requests[] = array(
							'startIndex' => $startindex,
							'endIndex'   => $delete_row_indexes[ $i - 1 ] + 1,
						);
						$startindex = $delete_row_indexes[ $i ];
					}
					if ( count( $delete_row_indexes ) - 1 === (int) $i ) {
						$requests[] = array(
							'startIndex' => $startindex,
							'endIndex'   => $delete_row_indexes[ $i ] + 1,
						);
					}
				}
				array_multisort( array_column( $requests, 'startIndex' ), SORT_DESC, $requests );
				foreach ( $requests as $request ) {
					$param                = array();
					$param                = self::$instance_api->prepare_param( $iepap_core_sheetid, $request['startIndex'], $request['endIndex'] );
					$deleterequestarray[] = self::$instance_api->deleteDimensionrequests( $param, 'ROWS' );
				}
				if ( ! empty( $deleterequestarray ) ) {
					$param                  = array();
					$param['spreadsheetid'] = $iepap_core_spreadsheetid;
					$param['requestarray']  = $deleterequestarray;
					$iepap_core_response     = self::$instance_api->updatebachrequests( $param );
					if ( false === $iepap_core_response ) {
						if ( defined( 'WP_DEBUG' ) && WP_DEBUG && '' !== (string) IEPAP_CORE_Google_API_Functions::$last_error ) {
							// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
							error_log( 'WPSyncSheets post import row deletion failed: ' . IEPAP_CORE_Google_API_Functions::$last_error );
						}
						echo 'googleerror';
						die;
					}
				}
			}
			if ( ! empty( $update_post_ids ) ) {
				$update_post_ids = array_filter( parent::iepap_core_convert_int( $update_post_ids ) );
				sort( $update_post_ids );
				$iepap_core_multiple_post_data              = array();
				$iepap_core_multiple_post_data['sheetname'] = $iepap_core_sheetname;
				$iepap_core_multiple_post_data['posts']     = $update_post_ids;
				IEPAP_CORE_Setting::iepap_core_multiple_post_update( $iepap_core_multiple_post_data );
			}
			if ( ! empty( $error_message ) ) {
				echo esc_html( $error_message[0] );
				die;
			}
			// Protocol token compared in JS; must not be translated.
			echo 'successful';
			die;
		}
		/**
		 * Update imported product
		 *
		 * @param int    $iepap_core_postid product id.
		 * @param array  $iepap_core_data product data array.
		 * @param string $iepap_core_opration opration to perform on product.
		 */
		public static function iepap_core_update_post( $iepap_core_postid, $iepap_core_data, $iepap_core_opration = 'update' ) {
			
			if ( ! self::$instance_api->checkcredenatials() || (int) $iepap_core_postid < 1 ) {
				return;
			}
			$iepap_core_woo_selections = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheet_headers_list' ) );
			if ( ! $iepap_core_woo_selections ) {
				return;
			}
			array_unshift( $iepap_core_woo_selections, IEPAP_CORE_Setting::POST_ID_HEADER );
			$iepap_core_include = new IEPAP_CORE_Include_Action();
			$iepap_core_include->iepap_core_include_compatibility_files();
			$iepap_core_headers        = apply_filters( 'iepap_core_headers', array() ); // phpcs:ignore
			$iepap_core_default_header = ( isset( $iepap_core_headers['IEPAP_CORE_Default_Headers'] ) && is_array( $iepap_core_headers['IEPAP_CORE_Default_Headers'] ) ) ? $iepap_core_headers['IEPAP_CORE_Default_Headers'] : array();
			$iepap_core_acf_headers = isset( $iepap_core_headers['IEPAP_CORE_ACF'] ) ? IEPAP_CORE_Setting::iepap_core_postarray_flatten( $iepap_core_headers['IEPAP_CORE_ACF'] ) : array();
			foreach ( $iepap_core_acf_headers as $acf_key => $acf_value ) {
				if ( is_numeric( $acf_key ) ) {
					unset( $iepap_core_acf_headers[ $acf_key ] );
				}
			}
			$iepap_core_wpeventin_headers = isset( $iepap_core_headers['IEPAP_CORE_Wpeventin'] ) ? IEPAP_CORE_Setting::iepap_core_postarray_flatten( $iepap_core_headers['IEPAP_CORE_Wpeventin'] ) : array();
			foreach ( $iepap_core_wpeventin_headers as $wpeventin_key => $wpeventin_value ) {
				if ( is_numeric( $wpeventin_key ) ) {
					unset( $iepap_core_wpeventin_headers[ $wpeventin_key ] );
				}
			}
			
			$iepap_core_wpsyncsheets_headers = isset( $iepap_core_headers['IEPAP_CORE_Custom_Meta_Headers'] ) ? IEPAP_CORE_Setting::iepap_core_postarray_flatten( $iepap_core_headers['IEPAP_CORE_Custom_Meta_Headers'] ) : array();
			foreach ( $iepap_core_wpsyncsheets_headers as $key => $acf_value ) {
				if ( is_numeric( $key ) ) {
					unset( $iepap_core_wpsyncsheets_headers[ $key ] );
				}
			}
			$iepap_core_updated_array  = array();
			$iepap_core_crud_operation = array( 'Insert', 'Update', 'Delete' );
			$exclude_metakeys = array( 'post_link', 'date_modified', 'post_author_display_name' );
			foreach ( $iepap_core_woo_selections as $iepap_core_key => $iepap_core_header ) {
				if ( in_array( $iepap_core_header, $iepap_core_crud_operation, true ) ) {
					continue;
				}
				if ( in_array( $iepap_core_header, $iepap_core_wpsyncsheets_headers, true ) ) {
					$iepap_core_meta_key = array_search( $iepap_core_header, $iepap_core_wpsyncsheets_headers, true );
					self::iepap_core_update_post_meta( $iepap_core_postid, $iepap_core_meta_key, isset( $iepap_core_data[ $iepap_core_key ] ) ? $iepap_core_data[ $iepap_core_key ] : '' );
					continue;
				}
				if ( in_array( $iepap_core_header, $iepap_core_default_header, true ) ) {
					$iepap_core_meta_key = array_search( $iepap_core_header, $iepap_core_default_header, true );
					$iepap_core_data[ $iepap_core_key ] = isset( $iepap_core_data[ $iepap_core_key ] ) ? (string) $iepap_core_data[ $iepap_core_key ] : '';
					if ( in_array( $iepap_core_meta_key, $exclude_metakeys, true ) || ( 'post_title' === (string) $iepap_core_meta_key && empty( $iepap_core_data[ $iepap_core_key ] ) ) ) {
						continue;
					}
					if ( 'post_status' === (string) $iepap_core_meta_key ) {
						if ( ! empty( $iepap_core_data[ $iepap_core_key ] ) ) {
							// Accept only public/registered non-internal statuses (no trash, inherit, auto-draft).
							$iepap_core_status         = strtolower( trim( $iepap_core_data[ $iepap_core_key ] ) );
							$iepap_core_allowed_status = get_post_stati( array( 'internal' => false ) );
							if ( isset( $iepap_core_allowed_status[ $iepap_core_status ] ) && 'trash' !== $iepap_core_status ) {
								$iepap_core_updated_array['post_status'] = $iepap_core_status;
							} elseif ( 'insert' === (string) $iepap_core_opration ) {
								$iepap_core_updated_array['post_status'] = 'publish';
							}
						} else {
							$iepap_core_updated_array['post_status'] = 'publish';
						}
						continue;
					}
					if ( 'raw_image' === (string) $iepap_core_meta_key ) {
						$iepap_core_image = '';
						if ( ! empty( $iepap_core_data[ $iepap_core_key ] ) ) {
							$iepap_core_image = $iepap_core_data[ $iepap_core_key ];
						}
						self::iepap_core_set_image_data( $iepap_core_postid, $iepap_core_image );
						continue;
					}
					if ( 'post_date' === (string) $iepap_core_meta_key ) {
						if ( ! empty( $iepap_core_data[ $iepap_core_key ] ) ) {
							$iepap_core_created_date = date_create( $iepap_core_data[ $iepap_core_key ] );
							// Skip the date for this row if it cannot be parsed.
							if ( false === $iepap_core_created_date ) {
								continue;
							}
							$iepap_core_data[ $iepap_core_key ]         = date_format( $iepap_core_created_date, 'Y-m-d H:i:s' );
							$iepap_core_updated_array['post_date']     = $iepap_core_data[ $iepap_core_key ];
							$iepap_core_updated_array['post_date_gmt'] = get_gmt_from_date( $iepap_core_data[ $iepap_core_key ] );
						}
						continue;
					}
					if ( 'post_author' === (string) $iepap_core_meta_key ) {
						$iepap_core_author_id = trim( $iepap_core_data[ $iepap_core_key ] );
						// Only accept an existing user who can edit posts; otherwise ignore the value.
						if ( '' !== $iepap_core_author_id && ctype_digit( $iepap_core_author_id ) && get_userdata( (int) $iepap_core_author_id ) && user_can( (int) $iepap_core_author_id, 'edit_posts' ) ) {
							$iepap_core_updated_array['post_author'] = (int) $iepap_core_author_id;
						}
						continue;
					}
					if ( 'post_name' === (string) $iepap_core_meta_key ) {
						if ( ! empty( $iepap_core_data[ $iepap_core_key ] ) && trim( $iepap_core_data[ $iepap_core_key ] ) !== get_post_field( 'post_name', $iepap_core_postid ) ) {
							// For updates use this.
							wp_update_post(
								array(
									'post_name' => trim( $iepap_core_data[ $iepap_core_key ] ),
									'ID'        => $iepap_core_postid,
								)
							);
						} elseif ( empty( $iepap_core_data[ $iepap_core_key ] ) ) {
							// For updates use this.
							wp_update_post(
								array(
									'post_name' => get_the_title( $iepap_core_postid ),
									'ID'        => $iepap_core_postid,
								)
							);
						}
						continue;
					}
					if ( 'comment_status' === (string) $iepap_core_meta_key || 'ping_status' === (string) $iepap_core_meta_key ) {
						if ( ! empty( $iepap_core_data[ $iepap_core_key ] ) ) {
							if ( 'yes' === strtolower( trim( $iepap_core_data[ $iepap_core_key ] ) ) ) {
								$iepap_core_data[ $iepap_core_key ] = 'open';
							} else {
								$iepap_core_data[ $iepap_core_key ] = 'closed';
							}
						} else {
							$iepap_core_data[ $iepap_core_key ] = 'closed';
						}
						$iepap_core_updated_array[ $iepap_core_meta_key ] = self::iepap_core_sanitize_imported_field( $iepap_core_meta_key, $iepap_core_data[ $iepap_core_key ] );
						continue;
					}
					if ( 'tag_ids' === (string) $iepap_core_meta_key ) {
						if ( ! empty( $iepap_core_data[ $iepap_core_key ] ) ) {
							$iepap_core_tag = array_filter( array_map( 'trim', explode( ',', wp_strip_all_tags( $iepap_core_data[ $iepap_core_key ] ) ) ), 'strlen' );
						} else {
							$iepap_core_tag = array();
						}
						wp_set_object_terms( $iepap_core_postid, $iepap_core_tag, 'post_tag', false );
						continue;
					}
					if ( 'categories_ids' === (string) $iepap_core_meta_key ) {
						if ( ! empty( $iepap_core_data[ $iepap_core_key ] ) ) {
							$iepap_core_category = explode( ',', wp_strip_all_tags( $iepap_core_data[ $iepap_core_key ] ) );
							$iepap_core_category = IEPAP_CORE_Setting::iepap_core_parse_categories_field($iepap_core_category, $iepap_core_postid);
						} else {
							$iepap_core_category = array();
						}
						wp_set_object_terms( $iepap_core_postid, $iepap_core_category, 'category', false );
						continue;
					}
					
					if ( ! is_numeric( $iepap_core_meta_key ) ) {
						$iepap_core_clean_value = self::iepap_core_sanitize_imported_field( $iepap_core_meta_key, $iepap_core_data[ $iepap_core_key ] );
						// Keep the existing title when the cell contained only markup.
						if ( 'post_title' === (string) $iepap_core_meta_key && '' === $iepap_core_clean_value ) {
							continue;
						}
						$iepap_core_updated_array[ $iepap_core_meta_key ] = $iepap_core_clean_value;
					}
				}
				if ( class_exists( 'IEPAP_CORE_ACF' ) && in_array( $iepap_core_header, $iepap_core_acf_headers, true ) ) {
					$iepap_core_meta_val = isset( $iepap_core_data[ $iepap_core_key ] ) ? $iepap_core_data[ $iepap_core_key ] : '';
					IEPAP_CORE_ACF::iepap_core_import_acf_fields( $iepap_core_postid, $iepap_core_header, $iepap_core_meta_val, $iepap_core_data );
					continue;
				}
				if ( class_exists( 'IEPAP_CORE_Wpeventin' ) && in_array( $iepap_core_header, $iepap_core_wpeventin_headers, true ) ) {
					$iepap_core_meta_val = isset( $iepap_core_data[ $iepap_core_key ] ) ? $iepap_core_data[ $iepap_core_key ] : '';
					IEPAP_CORE_Wpeventin::iepap_core_import_wpeventin_fields( $iepap_core_postid, $iepap_core_header, $iepap_core_meta_val, $iepap_core_data, $iepap_core_woo_selections );
					continue;
				}
			}
			$post_type = get_post_type( $iepap_core_postid );
			if ( class_exists( 'IEPAP_CORE_GeoDirectory' ) && function_exists( 'geodir_is_gd_post_type' ) && geodir_is_gd_post_type( $post_type ) ) {
				IEPAP_CORE_GeoDirectory::iepap_core_import_gd_fields($iepap_core_postid, $post_type, $iepap_core_data );
			}
			$iepap_core_updated_array['ID'] = $iepap_core_postid;
			$update_result = wp_update_post( wp_slash( $iepap_core_updated_array ) );
			return is_wp_error( $update_result ) ? false : (int) $update_result;
		}
		/**
		 * Set image data for product
		 *
		 * @param int   $iepap_core_postid product id for which image data need to set.
		 * @param array $iepap_core_image image url.
		 */
		public static function iepap_core_set_image_data( $iepap_core_postid, $iepap_core_image ) {
			$iepap_core_product = get_post( $iepap_core_postid );
			if ( IEPAP_CORE_Setting::iepap_core_check_plugin_active( 'featured-image-from-url/featured-image-from-url.php' ) ) {
				if ( function_exists( 'fifu_dev_set_image' ) ) {
					fifu_dev_set_image( $iepap_core_postid, $iepap_core_image );
				}
				return;
			}
			// Image URLs need converting to IDs before inserting.
			if ( '' !== $iepap_core_image ) {
				$iepap_core_image_id = self::iepap_core_get_attachment_id_from_url( $iepap_core_image, $iepap_core_postid );
				if ( $iepap_core_image_id ) {
					set_post_thumbnail( $iepap_core_postid, $iepap_core_image_id );
				} else {
					delete_post_thumbnail( $iepap_core_postid );
				}
			} else {
				delete_post_thumbnail( $iepap_core_postid );
			}
		}
		/**
		 * Get image attachment id from image url
		 *
		 * @param string $url image url.
		 * @param int    $post_id .
		 */
		public static function iepap_core_get_attachment_id_from_url( $url, $post_id ) {
			if ( empty( $url ) ) {
				return 0;
			}
			$id         = 0;
			$upload_dir = wp_upload_dir( null, false );
			
			$base_url   = $upload_dir['baseurl'] . '/';
			
			$args = array(
				'post_type'   => 'attachment',
				'post_status' => 'any',
				'fields'      => 'ids',
			);
			// Check first if attachment is inside the WordPress uploads directory, or we're given a filename only.
			if ( false !== strpos( $url, $base_url ) || false === strpos( $url, '://' ) ) {
				// Search for yyyy/mm/slug.extension or slug.extension - remove the base URL.
				$file = str_replace( $base_url, '', $url );
				$args['meta_query'] = array( // @codingStandardsIgnoreLine.
					'relation' => 'OR',
					array(
						'key'     => '_wp_attached_file',
						'value'   => $file,
						'compare' => '=',
					),
				);
				foreach ( IEPAP_CORE_Setting::iepap_core_get_attachment_source_meta_keys() as $iepap_core_meta_key ) {
					$args['meta_query'][] = array(
						'key'     => $iepap_core_meta_key,
						'value'   => '/' . $file,
						'compare' => '=',
					);
				}
			} else {
				// This is an external URL, so compare to source.
				$args['meta_query'] = array( // @codingStandardsIgnoreLine.
					'relation' => 'OR',
				);
				foreach ( IEPAP_CORE_Setting::iepap_core_get_attachment_source_meta_keys() as $iepap_core_meta_key ) {
					$args['meta_query'][] = array(
						'value' => $url,
						'key'   => $iepap_core_meta_key,
						'compare' => '=',
					);
				}
			}
			
			$ids = get_posts($args); // @codingStandardsIgnoreLine.
			
			if ( $ids && ! is_wp_error( $ids ) ) {
		        $id = (int) $ids[0];
		    }
			// Upload if attachment does not exists.
			if ( ! $id && stristr( $url, '://' ) ) {
				// Do not download URLs whose extension maps to a known non-image type (pdf, zip, ...).
				// URLs without a recognised extension (e.g. Google Drive links) are validated after download.
				$iepap_core_url_path = wp_parse_url( $url, PHP_URL_PATH );
				if ( is_string( $iepap_core_url_path ) && '' !== $iepap_core_url_path ) {
					$iepap_core_filetype = wp_check_filetype( $iepap_core_url_path );
					if ( ! empty( $iepap_core_filetype['type'] ) && 0 !== strpos( $iepap_core_filetype['type'], 'image/' ) ) {
						return 0;
					}
				}
				$upload = IEPAP_CORE_Setting::iepap_core_upload_image_from_url( $url, $post_id );

				if ( is_wp_error( $upload ) || ! $upload ) {
		            return 0;
		        }
				$id = IEPAP_CORE_Setting::iepap_core_set_uploaded_image_as_attachment( $upload, $post_id );
				
				if ( ! wp_attachment_is_image( $id ) ) {
					return 0;
				}
				// Save attachment source for future reference.
				IEPAP_CORE_Setting::iepap_core_store_attachment_source( $id, $url );
			}
			
			return $id ? $id : 0;
		}
		/**
		 * Update post meta
		 *
		 * @param int          $iepap_core_postid post id to update post meta.
		 * @param string       $iepap_core_meta_key meta key to update.
		 * @param string|array $iepap_core_data value for meta key.
		 */
		public static function iepap_core_update_post_meta( $iepap_core_postid, $iepap_core_meta_key, $iepap_core_data ) {
			if ( ! $iepap_core_postid || ! $iepap_core_meta_key || is_numeric( $iepap_core_meta_key ) ) {
				return;
			}
			update_post_meta( $iepap_core_postid, $iepap_core_meta_key, wp_slash( $iepap_core_data ) );
		}
		/**
		 * Sanitize a post field value imported from Google Sheets.
		 *
		 * Anyone who can edit the spreadsheet controls these values, and the import runs as an
		 * administrator (who has unfiltered_html), so WordPress does not filter them itself.
		 * Content and excerpt are filtered with the same rules WordPress applies to users
		 * without unfiltered_html. Titles are plain text: tags are removed but characters
		 * such as "&" are kept as typed so they sync back to the sheet unchanged.
		 * Other values are returned unchanged.
		 *
		 * @param string $iepap_core_field Post field name (e.g. post_title).
		 * @param mixed  $iepap_core_value Value from the sheet.
		 * @return mixed
		 */
		public static function iepap_core_sanitize_imported_field( $iepap_core_field, $iepap_core_value ) {
			if ( ! in_array( (string) $iepap_core_field, array( 'post_title', 'post_content', 'post_excerpt' ), true ) ) {
				return $iepap_core_value;
			}
			$iepap_core_value = is_scalar( $iepap_core_value ) ? (string) $iepap_core_value : '';
			/**
			 * Filter whether imported post HTML is saved without filtering.
			 *
			 * Only enable this when every person who can edit the linked spreadsheet is trusted
			 * to add scripts and other unfiltered HTML to the site.
			 *
			 * @param bool   $allow Whether to skip HTML filtering. Default false.
			 * @param string $field Post field name.
			 */
			if ( apply_filters( 'iepap_core_import_allow_unfiltered_html', false, $iepap_core_field ) ) {
				return $iepap_core_value;
			}
			if ( 'post_title' === (string) $iepap_core_field ) {
				return trim( wp_strip_all_tags( $iepap_core_value ) );
			}
			return wp_kses_post( $iepap_core_value );
		}
	}
	new IEPAP_CORE_Post_Import();
endif;
