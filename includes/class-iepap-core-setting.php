<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
if ( ! class_exists( 'IEPAP_CORE_Setting' ) ) :
	/**
	 * Class IEPAP_CORE_Setting.
	 */
	class IEPAP_CORE_Setting {
		/**
		 * Instance of IEPAP_CORE_Google_API_Functions
		 *
		 * @var $instance_api
		 */
		protected static $instance_api = null;
		/**
		 * Default sheets array.
		 *
		 * @var $iepap_core_default_sheets
		 */
		public static $iepap_core_default_sheets = array( 'Posts', 'Pages' );
		/**
		 * Initialization
		 */
		public static function init() {
			$iepap_core_include = new IEPAP_CORE_Include_Action();
			$iepap_core_include->iepap_core_include_post_hook();
			$iepap_core_include->iepap_core_include_post_ajax_hook();
			self::iepap_core_google_api();
		}
		/**
		 * Add/Update post data into sheet whenever post or page is added or updated.
		 *
		 * @param int    $post_ID .
		 * @param object $post .
		 * @param bool   $update .
		 */
		public static function iepap_core_save_edit_post( $post_ID, $post, $update ) {

			if ( ! self::$instance_api->checkcredenatials() || 'trash' === $post->post_status || 'revision' === $post->post_type ) {
				return;
			}
			if ( ! current_user_can( 'edit_post', $post_ID ) ) {
				return;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_REQUEST['action'] ) && 'iepap_core_post_import' === sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) ) {
				return;
			}
			
			$post_type = $post->post_type;

			$iepap_core_sheets = self::iepap_core_option( 'iepap_core_sheets' );
			if ( ! is_array( $iepap_core_sheets ) ) {
				$iepap_core_sheets = array();
			}
			$sheet = '';
			if ( in_array( $post_type, array( 'post', 'page' ), true ) && array_key_exists( ucfirst( $post_type ) . 's', $iepap_core_sheets ) ) {
				$sheet = $iepap_core_sheets[ ucfirst( $post_type ) . 's' ];
			} elseif ( array_key_exists( $post_type, $iepap_core_sheets ) ) {
				$sheet = $iepap_core_sheets[ $post_type ];
			} else {
				return;
			}

			$iepap_core_request_nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
			if ( ! empty( $iepap_core_request_nonce ) ) {
				$iepap_core_nonce_valid   = false;
				foreach ( self::iepap_core_get_bulk_request_nonce_actions( $post_ID ) as $iepap_core_nonce_action ) {
					if ( wp_verify_nonce( $iepap_core_request_nonce, $iepap_core_nonce_action ) ) {
						$iepap_core_nonce_valid = true;
						break;
					}
				}
				if ( $iepap_core_nonce_valid ) {
					// @codingStandardsIgnoreStart.
					if ( ( isset( $_REQUEST['post'] ) && is_array( $_REQUEST['post'] ) && count( $_REQUEST['post'] ) > 0 && isset( $_REQUEST['paged'] ) && ! empty( sanitize_text_field( wp_unslash( $_REQUEST['paged'] ) ) ) ) || ( isset( $_REQUEST['doaction'] ) && 'undo' === sanitize_text_field( wp_unslash( $_REQUEST['doaction'] ) ) && isset( $_REQUEST['ids'] ) && ! empty( $_REQUEST['ids'] ) ) ) {
						if ( isset( $_REQUEST['doaction'] ) && 'undo' === sanitize_text_field( wp_unslash( $_REQUEST['doaction'] ) ) && isset( $_REQUEST['ids'] ) && ! empty( $_REQUEST['ids'] ) ) {
							$changed_posts = explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['ids'] ) ) );
						} else {
							$changed_posts = array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['post'] ) );
						}
						if ( isset( $_REQUEST['action'] ) && ( 'trash' !== sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) && 'ununtash' !== sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) ) ) {
							sort( $changed_posts );
						}
						// @codingStandardsIgnoreEnd.

						if ( (int) $post_ID === (int) $changed_posts[ count( $changed_posts ) - 1 ] ) {
							$iepap_core_multiple_post_data['sheetname'] = $sheet;
							$iepap_core_multiple_post_data['posts']     = $changed_posts;
							self::iepap_core_multiple_post_update( $iepap_core_multiple_post_data );
						}
						return;
					}
				}
			}

			if ( ! empty( $sheet ) ) {

				$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );

				if ( '' !== (string) $iepap_core_spreadsheetid && 0 !== (int) $iepap_core_spreadsheetid && self::iepap_core_check_sheet_exist( $iepap_core_spreadsheetid, $sheet ) ) {
					$iepap_core_response            = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
					$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $iepap_core_response );

					$iepap_core_sheetid = $iepap_core_existingsheetsnames[ $sheet ];

					if ( ! empty( $iepap_core_sheetid ) ) {
						$iepap_core_values = self::iepap_core_make_value_array( 'update', $post_ID );

						$iepap_core_allentry = self::$instance_api->get_row_list( $iepap_core_spreadsheetid, $sheet . '!A:A' );
						$iepap_core_data     = $iepap_core_allentry->getValues();
						$iepap_core_data     = array_map(
							function( $element ) {
								if ( isset( $element['0'] ) && is_numeric( $element['0'] ) ) {
									return $element['0'];
								} else {
									return '';
								}
							},
							$iepap_core_data
						);

						$iepap_core_num = array_search( (int) $post_ID, self::iepap_core_convert_int( $iepap_core_data ), true );

						if ( $iepap_core_num > 0 ) {
							$iepap_core_rownum        = $iepap_core_num + 1;
							$iepap_core_rangetoupdate = $sheet . '!A' . $iepap_core_rownum;
							$iepap_core_requestbody   = self::$instance_api->valuerangeobject( $iepap_core_values );
							$iepap_core_params        = array( 'valueInputOption' => 'USER_ENTERED' );
							$param                   = array();
							$param                   = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $iepap_core_rangetoupdate, $iepap_core_requestbody, $iepap_core_params );

							$iepap_core_response = self::$instance_api->updateentry( $param );

						} else {
							$highest_id = max( $iepap_core_data );

							$iepap_core_append = 0;
							if ( $highest_id && $post_ID < $highest_id ) {
								foreach ( $iepap_core_data as $iepap_core_key => $iepap_core_value ) {
									if ( ! empty( $iepap_core_value ) ) {
										if ( (int) $post_ID < (int) $iepap_core_value ) {
											$iepap_core_append = 1;

											$iepap_core_startindex = $iepap_core_key;
											$iepap_core_endindex   = $iepap_core_key + 1;

											$param                          = array();
											$param                          = self::$instance_api->prepare_param( $iepap_core_sheetid, $iepap_core_startindex, $iepap_core_endindex );
											$iepap_core_batchupdaterequest   = self::$instance_api->insertdimensionobject( $param );
											$requestobject                  = array();
											$requestobject['spreadsheetid'] = $iepap_core_spreadsheetid;
											$requestobject['requestbody']   = $iepap_core_batchupdaterequest;
											$iepap_core_response             = self::$instance_api->formatsheet( $requestobject );
											$iepap_core_start_index          = $iepap_core_startindex + 1;
											$iepap_core_rangetoupdate        = $sheet . '!A' . $iepap_core_start_index;
											$iepap_core_requestbody          = self::$instance_api->valuerangeobject( $iepap_core_values );
											$iepap_core_params               = array( 'valueInputOption' => 'USER_ENTERED' );
											$param                          = array();
											$param                          = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $iepap_core_rangetoupdate, $iepap_core_requestbody, $iepap_core_params );
											$iepap_core_response             = self::$instance_api->updateentry( $param );
											break;
										}
									}
								}
							}
							if ( 0 === (int) $iepap_core_append ) {
								$iepap_core_requestbody = self::$instance_api->valuerangeobject( $iepap_core_values );
								$iepap_core_params      = array( 'valueInputOption' => 'USER_ENTERED' );
								$param                 = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $sheet, $iepap_core_requestbody, $iepap_core_params );
								$iepap_core_response    = self::$instance_api->appendentry( $param );
							}
						}
					}
				}
			}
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
		 * Insert Post data into sheet provided by $iepap_core_sheetname.
		 *
		 * @param int    $iepap_core_post_id .
		 * @param string $iepap_core_sheetname .
		 * @param int    $iepap_core_flag .
		 */
		public static function iepap_core_insert_data_into_sheet( $iepap_core_post_id, $iepap_core_sheetname, $iepap_core_flag = 0 ) {
			if ( ! self::$instance_api->checkcredenatials() ) {
				return;
			}
			$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );
			$iepap_core_inputoption   = 'USER_ENTERED';

			$iepap_core_post         = get_post( $iepap_core_post_id );
			$iepap_core_headers_name = self::iepap_core_option( 'iepap_core_sheet_headers_list' );
			if ( ! empty( $iepap_core_spreadsheetid ) ) {
				$iepap_core_prdarray = self::iepap_core_make_value_array( 'insert', $iepap_core_post_id );

				if ( 1 === (int) $iepap_core_flag ) {
					return $iepap_core_prdarray;
				}
				if ( 0 === (int) $iepap_core_flag ) {
					$iepap_core_values              = $iepap_core_prdarray;
					$iepap_core_sheet               = "'" . $iepap_core_sheetname . "'!A:A";
					$iepap_core_allentry            = self::$instance_api->get_row_list( $iepap_core_spreadsheetid, $iepap_core_sheet );
					$iepap_core_data                = $iepap_core_allentry->getValues();
					$iepap_core_data                = array_map(
						function( $iepap_core_element ) {
							if ( isset( $iepap_core_element['0'] ) ) {
								return $iepap_core_element['0'];
							} else {
								return '';
							}
						},
						$iepap_core_data
					);
					$response                      = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
					$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $response );
					$iepap_core_sheetid             = $iepap_core_existingsheetsnames[ $iepap_core_sheetname ];
					$iepap_core_append              = 0;
					$iepap_core_num                 = array_search( (int) $iepap_core_post_id, self::iepap_core_convert_int( $iepap_core_data ), true );

					foreach ( $iepap_core_data as $iepap_core_key => $iepap_core_value ) {
						if ( ! empty( $iepap_core_value ) ) {
							if ( ( (int) $iepap_core_post_id < (int) $iepap_core_value ) && $iepap_core_num < 1 ) {
								$iepap_core_append = 1;

								$iepap_core_startindex = $iepap_core_key;
								$iepap_core_endindex   = $iepap_core_key + 1;

								$param                          = array();
								$param                          = self::$instance_api->prepare_param( $iepap_core_sheetid, $iepap_core_startindex, $iepap_core_endindex );
								$iepap_core_batchupdaterequest   = self::$instance_api->insertdimensionobject( $param );
								$requestobject                  = array();
								$requestobject['spreadsheetid'] = $iepap_core_spreadsheetid;
								$requestobject['requestbody']   = $iepap_core_batchupdaterequest;
								$iepap_core_response             = self::$instance_api->formatsheet( $requestobject );
								$iepap_core_start_index          = $iepap_core_startindex + 1;
								$iepap_core_rangetoupdate        = $iepap_core_sheetname . '!A' . $iepap_core_start_index;
								$iepap_core_requestbody          = self::$instance_api->valuerangeobject( $iepap_core_values );
								$iepap_core_params               = array( 'valueInputOption' => $iepap_core_inputoption );
								$param                          = array();
								$param                          = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $iepap_core_rangetoupdate, $iepap_core_requestbody, $iepap_core_params );
								$iepap_core_response             = self::$instance_api->updateentry( $param );
								break;
							}
						}
					}
					if ( 0 === (int) $iepap_core_append ) {
						$iepap_core_isupdated   = 0;
						$iepap_core_requestbody = self::$instance_api->valuerangeobject( $iepap_core_values );
						$iepap_core_params      = array( 'valueInputOption' => $iepap_core_inputoption );
						if ( count( $iepap_core_data ) > 1 ) {
							$iepap_core_num = array_search( (int) $iepap_core_post_id, self::iepap_core_convert_int( $iepap_core_data ), true );
							if ( $iepap_core_num > 0 ) {
								$iepap_core_rangetoupdate = $iepap_core_sheetname . '!A' . ( $iepap_core_num + 1 );
							} else {
								$iepap_core_rangetoupdate = $iepap_core_sheetname . '!A' . ( count( $iepap_core_data ) + 1 );
							}
							$param               = array();
							$param               = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $iepap_core_rangetoupdate, $iepap_core_requestbody, $iepap_core_params );
							$iepap_core_response  = self::$instance_api->updateentry( $param );
							$iepap_core_isupdated = 1;
						}
						if ( 0 === (int) $iepap_core_isupdated ) {
							$param              = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $iepap_core_sheetname, $iepap_core_requestbody, $iepap_core_params );
							$iepap_core_response = self::$instance_api->appendentry( $param );
						}
					}
				}
			}
		}
		/**
		 * Prepare array value of post data to insert into sheet.
		 *
		 * @param string $iepap_core_operation operation to perfom on sheet.
		 * @param int    $iepap_core_post_id .
		 */
		public static function iepap_core_make_value_array( $iepap_core_operation = 'insert', $iepap_core_post_id = 0 ) {

			if ( ! $iepap_core_post_id ) {
				return array();
			}
			$iepap_core_include = new IEPAP_CORE_Include_Action();
			$iepap_core_include->iepap_core_include_compatibility_files();
			$iepap_core_post           = get_post( $iepap_core_post_id );
			$iepap_core_woo_selections = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheet_headers_list' ) );
			$iepap_core_headers        = apply_filters( 'iepap_core_headers', array() ); // phpcs:ignore

			$iepap_core_classarray     = array();

			$iepap_core_woo_selections_count = count( $iepap_core_woo_selections );
			for ( $i = 0; $i < $iepap_core_woo_selections_count; $i++ ) {
				$iepap_core_classarray[ $iepap_core_woo_selections[ $i ] ] = self::iepap_core_find_class( $iepap_core_headers, $iepap_core_woo_selections[ $i ] );
			}

			$iepap_core_post_row   = array();
			$iepap_core_post_row[] = $iepap_core_post_id;
			$iepap_core_custom_value = '';

			foreach ( $iepap_core_classarray as $headername => $classname ) {
				if ( ! empty( $classname ) ) {
					$header_val = $classname::get_value( $headername, $iepap_core_post, $iepap_core_custom_value );
					if (strlen($header_val) < 50000) {
						$iepap_core_post_row[] = $header_val;
					}
					$header_val = null;
				} else {
					$iepap_core_post_row[] = '';
				}
			}

			$iepap_core_post_row = self::iepap_core_clean_array( $iepap_core_post_row, count( $iepap_core_woo_selections ) + 1 );
			return array( $iepap_core_post_row );
		}
		/**
		 * Check for existing spreadsheet
		 */
		public static function iepap_core_check_existing_sheet() {

			if ( ! isset( $_POST['iepap_core_nonce_token'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iepap_core_nonce_token'] ) ), 'iepap_core_nonce' )
			) {
				echo esc_html__( 'Sorry, your nonce did not verify.', 'import-export-posts-and-pages' );
				die();
			}
			$iepap_core_sheetnames = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheets' ) );
			if ( ! isset( $_POST['id'] ) ) {
				echo esc_html__( 'Spreadsheet id not found.', 'import-export-posts-and-pages' );
				die();
			}
			$iepap_core_spreadsheetid = sanitize_text_field( wp_unslash( $_POST['id'] ) );
			if ( 'new' !== (string) $iepap_core_spreadsheetid && 0 !== (int) $iepap_core_spreadsheetid ) {
				$iepap_core_exist               = 0;
				$iepap_core_response            = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
				$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $iepap_core_response );
				$iepap_core_existingsheetsnames = array_flip( $iepap_core_existingsheetsnames );

				foreach ( $iepap_core_existingsheetsnames as $sheetname ) {
					if ( in_array( $sheetname, $iepap_core_sheetnames, true ) ) {
						$iepap_core_exist = 1;
						break;
					}
				}
				if ( $iepap_core_exist ) {
					echo 'successful';
					die();
				}
			}
			die();
		}
		/**
		 * Clean Post data array.
		 *
		 * @param array $iepap_core_array Post data array.
		 * @return array $iepap_core_array
		 */
		public static function iepap_core_clean_array( $iepap_core_array ) {
			$iepap_core_max = count( self::iepap_core_option( 'iepap_core_sheet_headers_list' ) ) + 1;
			for ( $i = 0; $i < $iepap_core_max; $i++ ) {
				if ( ! isset( $iepap_core_array[ $i ] ) || is_null( $iepap_core_array[ $i ] ) ) {
					$iepap_core_array[ $i ] = '';
				} else {
					$iepap_core_array[ $i ] = trim( $iepap_core_array[ $i ] );
				}
			}
			ksort( $iepap_core_array );
			return $iepap_core_array;
		}
		/**
		 *
		 * Move a post to the Trash
		 *
		 * @param int $iepap_core_post_id .
		 */
		public static function iepap_core_wcgs_trash( $iepap_core_post_id ) {
			if ( ! self::$instance_api->checkcredenatials() ) {
				return;
			}
			if ( ! current_user_can( 'delete_post', $iepap_core_post_id ) ) {
				return;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_REQUEST['action'] ) && 'iepap_core_post_import' === sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) ) {
				return;
			}
			$iepap_core_post = get_post( $iepap_core_post_id );

			if ( ! is_wp_error( $iepap_core_post ) && ! empty( $iepap_core_post ) ) {
				$post_type = $iepap_core_post->post_type;

				$iepap_core_sheets = self::iepap_core_option( 'iepap_core_sheets' );
				if ( ! is_array( $iepap_core_sheets ) ) {
					$iepap_core_sheets = array();
				}
				$iepap_core_sheetname = '';
				if ( in_array( $post_type, array( 'post', 'page' ), true ) && array_key_exists( ucfirst( $post_type ) . 's', $iepap_core_sheets ) ) {
					$iepap_core_sheetname = $iepap_core_sheets[ ucfirst( $post_type ) . 's' ];
				} elseif ( array_key_exists( $post_type, $iepap_core_sheets ) ) {
					$iepap_core_sheetname = $iepap_core_sheets[ $post_type ];
				} else {
					return;
				}

				if ( ! empty( $iepap_core_sheetname ) ) {
					$iepap_core_request_nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
					if ( ! empty( $iepap_core_request_nonce ) ) {
						$iepap_core_nonce_valid   = false;
						foreach ( self::iepap_core_get_bulk_request_nonce_actions( $iepap_core_post_id ) as $iepap_core_nonce_action ) {
							if ( wp_verify_nonce( $iepap_core_request_nonce, $iepap_core_nonce_action ) ) {
								$iepap_core_nonce_valid = true;
								break;
							}
						}
						if ( $iepap_core_nonce_valid ) {
							// @codingStandardsIgnoreStart.
							if ( ( isset( $_REQUEST['post'] ) && is_array( $_REQUEST['post'] ) && count( $_REQUEST['post'] ) > 0 && isset( $_REQUEST['paged'] ) && ! empty( sanitize_text_field( wp_unslash( $_REQUEST['paged'] ) ) ) ) || ( isset( $_REQUEST['doaction'] ) && 'undo' === sanitize_text_field( wp_unslash( $_REQUEST['doaction'] ) ) && isset( $_REQUEST['ids'] ) && ! empty( $_REQUEST['ids'] ) ) ) {
								if ( isset( $_REQUEST['doaction'] ) && 'undo' === sanitize_text_field( wp_unslash( $_REQUEST['doaction'] ) ) && isset( $_REQUEST['ids'] ) && ! empty( $_REQUEST['ids'] ) ) {
									$changed_posts = explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['ids'] ) ) );
								} else {
									$changed_posts = array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['post'] ) );
								}
								if ( isset( $_REQUEST['action'] ) && ( 'trash' !== sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) && 'untrash' !== sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) ) ) {
									sort( $changed_posts );
								}
								// @codingStandardsIgnoreEnd.

								if ( (int) $iepap_core_post_id === (int) $changed_posts[ count( $changed_posts ) - 1 ] ) {
									$iepap_core_multiple_post_data['sheetname'] = $iepap_core_sheetname;
									$iepap_core_multiple_post_data['posts']     = $changed_posts;
									self::iepap_core_multiple_post_update( $iepap_core_multiple_post_data );
								}
								return;
							}
						}
					} else {
						if ( isset( $GLOBALS['iepap_core_multiple_post_data'] ) ) {
							unset( $GLOBALS['iepap_core_multiple_post_data'] );
						}
					}
					$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );

					if ( '' !== (string) $iepap_core_spreadsheetid && 0 !== (int) $iepap_core_spreadsheetid && self::iepap_core_check_sheet_exist( $iepap_core_spreadsheetid, $iepap_core_sheetname ) ) {

						$iepap_core_allentry            = self::$instance_api->get_row_list( $iepap_core_spreadsheetid, $iepap_core_sheetname );
						$iepap_core_data                = $iepap_core_allentry->getValues();
						$iepap_core_data                = array_map(
							function( $iepap_core_element ) {
								if ( isset( $iepap_core_element['0'] ) ) {
									return $iepap_core_element['0'];
								} else {
									return '';
								}
							},
							$iepap_core_data
						);
						$response                      = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
						$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $response );
						$iepap_core_sheetid             = $iepap_core_existingsheetsnames[ $iepap_core_sheetname ];

						$iepap_core_num = array_search( (int) $iepap_core_post_id, self::iepap_core_convert_int( $iepap_core_data ), true );
						if ( $iepap_core_num > 0 ) {
							$iepap_core_startindex   = $iepap_core_num;
							$iepap_core_endindex     = $iepap_core_num + 1;
							$param                  = array();
							$param                  = self::$instance_api->prepare_param( $iepap_core_sheetid, $iepap_core_startindex, $iepap_core_endindex );
							$iepap_core_requestbody  = self::$instance_api->deleteDimensionrequests( $param, 'ROWS' );
							$param                  = array();
							$param['spreadsheetid'] = $iepap_core_spreadsheetid;
							$param['requestarray']  = $iepap_core_requestbody;

							self::$instance_api->updatebachrequests( $param );
						}
					}
				}
			}
		}
		/**
		 * Convert a multi-dimensional array into a single-dimensional array.
		 *
		 * @param array $iepap_core_array .
		 * @return array
		 */
		public static function iepap_core_array_flatten( $iepap_core_array ) {
			if ( ! is_array( $iepap_core_array ) ) {
				return false;
			}
			$iepap_core_result = array();
			foreach ( $iepap_core_array as $iepap_core_key => $iepap_core_value ) {
				if ( is_array( $iepap_core_value ) ) {
					$iepap_core_result = array_merge( $iepap_core_result, self::iepap_core_array_flatten( array_values( $iepap_core_value ) ) );
				} else {
					$iepap_core_result[ $iepap_core_key ] = trim( $iepap_core_value );
				}
			}
			return $iepap_core_result;
		}
		/**
		 * Convert a multi-dimensional array into a single-dimensional array.
		 *
		 * @param array $iepap_core_array .
		 * @return array
		 */
		public static function iepap_core_postarray_flatten( $iepap_core_array ) {
			if ( ! is_array( $iepap_core_array ) ) {
				return false;
			}
			$iepap_core_result = array();
			foreach ( $iepap_core_array as $iepap_core_key => $iepap_core_value ) {
				if ( is_array( $iepap_core_value ) ) {
					$iepap_core_result = $iepap_core_result + self::iepap_core_array_flatten( $iepap_core_value );
				} else {
					$iepap_core_result[ $iepap_core_key ] = trim( $iepap_core_value );
				}
			}
			return $iepap_core_result;
		}
		/**
		 * Reset Google API Settings
		 */
		public static function iepap_core_reset_settings() {
			if ( ! current_user_can( 'manage_options' ) ) {
				echo 'permissionerror';
				wp_die();
			}
			check_ajax_referer( 'iepap_core_nonce', 'iepap_core_nonce_token' );
			try {
				$iepap_core_google_settings = self::iepap_core_option( 'iepap_core_google_settings' );
				$settings                  = array();
				foreach ( $iepap_core_google_settings as $key => $value ) {
					$settings[ $key ] = '';
				}
				self::iepap_core_update_option( 'iepap_core_google_settings', $settings );
				self::iepap_core_update_option( 'iepap_core_google_accessToken', '' );
			} catch ( Exception $e ) {
				echo esc_html( 'Message: ' . $e->getMessage() );
			}
			echo 'successful';
			wp_die();
		}


		/**
		 * Freeze the headers of the sheet
		 *
		 * @param string $iepap_core_spreadsheetid .
		 * @param int    $iepap_core_freeze .
		 * @param int    $iepap_core_freeze_header .
		 * @param array  $iepap_core_editednames .
		 */
		public static function iepap_core_freeze_header( $iepap_core_spreadsheetid, $iepap_core_freeze, $iepap_core_freeze_header, $iepap_core_editednames ) {
			$iepap_core_response = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
			foreach ( $iepap_core_response->getSheets() as $iepap_core_key => $iepap_core_value ) {
				// TODO: Assign values to desired properties of `requestBody`.
				if ( $iepap_core_freeze_header ) {
					if ( ! in_array( $iepap_core_value['properties']['title'], $iepap_core_editednames, true ) ) {
						continue;
					}
					$iepap_core_requestbody = self::$instance_api->freezeobject( $iepap_core_value['properties']['sheetId'], $iepap_core_freeze );
					try {
						$requestobject                  = array();
						$requestobject['spreadsheetid'] = $iepap_core_spreadsheetid;
						$requestobject['requestbody']   = $iepap_core_requestbody;
						$iepap_core_response             = self::$instance_api->formatsheet( $requestobject );
					} catch ( Exception $e ) {
						echo esc_html( 'Message: ' . $e->getMessage() );
					}
				}
			}
		}
		/**
		 * Check that given spreadsheet and sheet exists or not.
		 *
		 * @param string $iepap_core_spreadsheetid Spreadsheet ID.
		 * @param string $iepap_core_sheetname Sheet Name.
		 */
		public static function iepap_core_check_sheet_exist( $iepap_core_spreadsheetid, $iepap_core_sheetname ) {
			$iepap_core_spreadsheets_list = self::$instance_api->get_spreadsheet_listing();
			if ( empty( $iepap_core_spreadsheetid ) || empty( $iepap_core_sheetname ) ) {
				return false;
			}
			if ( ! array_key_exists( $iepap_core_spreadsheetid, $iepap_core_spreadsheets_list ) ) {
				return false;
			} else {
				$iepap_core_response            = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
				$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $iepap_core_response );
				$iepap_core_existingsheets      = array_flip( $iepap_core_existingsheetsnames );
				if ( ! in_array( $iepap_core_sheetname, $iepap_core_existingsheets, true ) ) {
					return false;
				}
			}
			return true;
		}
		/**
		 * Convert to Integer.
		 *
		 * @param string $data Entry ids array.
		 */
		public static function iepap_core_convert_int( $data ) {
			$data = array_map(
				function( $element ) {
					return ( is_numeric( $element ) ? (int) $element : $element );
				},
				$data
			);
			return $data;
		}
		/**
		 * Delete sheets from spreadsheet
		 *
		 * @param string $iepap_core_spreadsheetid .
		 * @param array  $iepap_core_remove_sheet .
		 * @param array  $iepap_core_existingsheets .
		 */
		public static function iepap_core_delete_sheet( $iepap_core_spreadsheetid, $iepap_core_remove_sheet = array(), $iepap_core_existingsheets = array() ) {
			foreach ( $iepap_core_remove_sheet as $iepap_core_sheetname ) {
				$iepap_core_sid = array_search( $iepap_core_sheetname, $iepap_core_existingsheets, true );
				try {
					$param                  = array();
					$param['spreadsheetid'] = $iepap_core_spreadsheetid;
					$iepap_core_response     = self::$instance_api->deletesheetobject( $param, $iepap_core_sid );
				} catch ( Exception $e ) {
					echo esc_html( 'Message: ' . $e->getMessage() );
				}
			}
		}

		/**
		 * Get posts count for syncronization
		 *
		 * @param bool $iepap_core_getfirst .
		 */
		public static function iepap_core_get_posts_count( $iepap_core_getfirst = false ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				echo 'error';
				die();
			}
			$iepap_core_fromdate = '';
			$iepap_core_todate   = '';
			$iepap_core_syncall  = '';
			if ( ! $iepap_core_getfirst ) {
				check_ajax_referer( 'save_general_settings', 'iepap_core_general_settings' );
				$iepap_core_fromdate = isset( $_POST['sync_all_fromdate'] ) ? sanitize_text_field( wp_unslash( $_POST['sync_all_fromdate'] ) ) : '';
				$iepap_core_todate   = isset( $_POST['sync_all_todate'] ) ? sanitize_text_field( wp_unslash( $_POST['sync_all_todate'] ) ) : '';
				$iepap_core_syncall  = isset( $_POST['sync_all'] ) ? sanitize_text_field( wp_unslash( $_POST['sync_all'] ) ) : '';
			}
			if ( ! self::$instance_api->checkcredenatials() ) {
				return;
			}
			$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );
			$spreadsheets_list       = self::$instance_api->get_spreadsheet_listing();
			if ( ! empty( $iepap_core_spreadsheetid ) && ! array_key_exists( $iepap_core_spreadsheetid, $spreadsheets_list ) ) {
				echo 'spreadsheetnotexist';
				die;
			}
			$iepap_core_sheets = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheets' ) );

			foreach ( $iepap_core_sheets as $sheet => $iepap_core_sheetname ) {
				if ( ! self::iepap_core_check_sheet_exist( $iepap_core_spreadsheetid, $iepap_core_sheetname ) ) {
					echo 'sheetnotexist';
					die;
				}
				$iepap_core_activesheets[ $sheet ] = $iepap_core_sheetname;
				$iepap_core_getactivesheets[]      = "'" . $iepap_core_sheetname . "'!A:A";
			}
			/*Get First Column Value from all sheets*/
			try {
				$param                  = array();
				$param['spreadsheetid'] = $iepap_core_spreadsheetid;
				$param['ranges']        = array( 'ranges' => $iepap_core_getactivesheets );
				$iepap_core_response     = self::$instance_api->getbatchvalues( $param );
			} catch ( Exception $e ) {
				echo esc_html( 'Message: ' . $e->getMessage() );
			}
			$iepap_core_existingposts = array();
			foreach ( $iepap_core_response->getValueRanges() as $iepap_core_post ) {
				$iepap_core_rangetitle                             = explode( '!A', str_replace( "'", '', $iepap_core_post->range ) );
				$iepap_core_sheettitle                             = isset( $iepap_core_rangetitle[0] ) ? $iepap_core_rangetitle[0] : '';
				
				$iepap_core_data                                   = array_map(
					function( $iepap_core_element ) {
						if ( isset( $iepap_core_element['0'] ) ) {
							return $iepap_core_element['0'];
						} else {
							return '';
						}
					},
					$iepap_core_post->values
				); 
				$iepap_core_existingposts[ $iepap_core_sheettitle ] = $iepap_core_data;
			}
			if ( $iepap_core_getfirst ) {
				return $iepap_core_existingposts;
			}
			$response = array();

			foreach ( $iepap_core_activesheets as $iepap_core_sheet_slug => $iepap_core_sheetname ) {
				$post_type = '';
				if ( in_array( $iepap_core_sheet_slug, array( 'Posts', 'Pages' ), true ) ) {
					$post_type = strtolower( substr( $iepap_core_sheet_slug, 0, -1 ) );
				} elseif ( array_key_exists( $iepap_core_sheet_slug, $iepap_core_sheets ) ) {
					$post_type = $iepap_core_sheet_slug;
				}

				$iepap_core_query_args = array();
				if ( ! empty( $post_type ) ) {
					if ( isset( $iepap_core_fromdate ) && isset( $iepap_core_todate ) ) {
						$iepap_core_query_args = array(
							'post_type'      => $post_type,
							'posts_per_page' => -1,
							'order'          => 'ASC',
							'orderby'        => 'ID',
							'date_query'     => array(
								array(
									'after'     => $iepap_core_fromdate,
									'before'    => $iepap_core_todate,
									'inclusive' => true,
								),
							),
						);
					} else {
						$iepap_core_query_args = array(
							'post_type'      => $post_type,
							'posts_per_page' => -1,
							'order'          => 'ASC',
							'orderby'        => 'ID',
						);
					}
				}
				if ( empty( $iepap_core_query_args ) ) {
					continue;
				}
				$iepap_core_query_args['fields'] = 'ids';
				$all_post_statuses = get_post_stati(array());
				
				$excluded_statuses = array('auto-draft', 'inherit', 'request-pending', 'request-confirmed', 'request-failed', 'request-completed', 'trash');

				// Filter out the excluded statuses.
				$filtered_post_statuses = array_diff($all_post_statuses, $excluded_statuses);
				
				$iepap_core_query_args['post_status'] = array_values($filtered_post_statuses);
				$iepap_core_custom_query         = new WP_Query( $iepap_core_query_args );
				$iepap_core_all_posts            = $iepap_core_custom_query->posts;
				if ( empty( $iepap_core_all_posts ) ) {
					continue;
				}
				$iepap_core_values_array = array();
				$postcount              = 0;
				foreach ( $iepap_core_all_posts as $iepap_core_post_id ) {
					if ( in_array( (int) $iepap_core_post_id, self::iepap_core_convert_int( $iepap_core_existingposts[ $iepap_core_sheetname ] ), true ) ) {
						continue;
					}
					$iepap_core_post = get_post( $iepap_core_post_id );
					if ( 'false' === (string) $iepap_core_syncall ) {
						$iepap_core_postdate = new DateTime( date_create( $iepap_core_post->post_date )->format( 'Y-m-d' ) );
						$iepap_core_datefrom = new DateTime( $iepap_core_fromdate );

						$iepap_core_dateto = new DateTime( $iepap_core_todate );
						if ( $iepap_core_postdate < $iepap_core_datefrom || $iepap_core_postdate > $iepap_core_dateto ) {
							continue;
						}
					}
					$postcount++;
				}
				if ( $postcount > 0 ) {
					$response[] = array(
						'sheet_name' => $iepap_core_sheetname,
						'sheet_slug' => $iepap_core_sheet_slug,
						'totalposts' => $postcount,
					);
				}
			}

			if ( empty( $response ) || array_sum( array_column( $response, 'totalposts' ) ) < 1 ) {
				echo 'nopostsfound';
				die();
			}

			echo wp_json_encode( $response );
			die;
		}
		/**
		 * Syncronize post data sheetwise
		 */
		public static function iepap_core_sync_sheetswise() {

			if ( ! current_user_can( 'manage_options' ) ) {
				echo esc_html__( 'Sorry, you are not allowed to perform this action.', 'import-export-posts-and-pages' );
				die();
			}
			if ( ! isset( $_POST['iepap_core_nonce_token'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iepap_core_nonce_token'] ) ), 'iepap_core_nonce' )
			) {
				echo esc_html__( 'Sorry, your nonce did not verify.', 'import-export-posts-and-pages' );
				die();
			}
			if ( ! self::$instance_api->checkcredenatials() ) {
				return;
			}
			$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );
			$iepap_core_fromdate      = isset( $_POST['sync_all_fromdate'] ) ? sanitize_text_field( wp_unslash( $_POST['sync_all_fromdate'] ) ) : '';
			$iepap_core_todate        = isset( $_POST['sync_all_todate'] ) ? sanitize_text_field( wp_unslash( $_POST['sync_all_todate'] ) ) : '';
			$iepap_core_syncall       = isset( $_POST['sync_all'] ) ? sanitize_text_field( wp_unslash( $_POST['sync_all'] ) ) : '';

			$iepap_core_inputoption = 'USER_ENTERED';

			$iepap_core_sheet_slug = isset( $_POST['sheetslug'] ) ? sanitize_text_field( wp_unslash( $_POST['sheetslug'] ) ) : '';
			$iepap_core_sheetname  = isset( $_POST['sheetname'] ) ? sanitize_text_field( wp_unslash( $_POST['sheetname'] ) ) : '';
			$iepap_core_postcount  = isset( $_POST['postcount'] ) ? sanitize_text_field( wp_unslash( $_POST['postcount'] ) ) : '';
			$iepap_core_postlimit  = isset( $_POST['postlimit'] ) ? sanitize_text_field( wp_unslash( $_POST['postlimit'] ) ) : '';
			$iepap_core_query_args = array();
			$post_type            = '';
			$iepap_core_sheets     = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheets' ) );
			if ( ! $iepap_core_sheets ) {
				$iepap_core_sheets = array();
			}
			if ( in_array( $iepap_core_sheet_slug, array( 'Posts', 'Pages' ), true ) ) {
				$post_type = strtolower( substr( $iepap_core_sheet_slug, 0, -1 ) );
			} elseif ( array_key_exists( $iepap_core_sheet_slug, $iepap_core_sheets ) ) {
				$post_type = $iepap_core_sheet_slug;
			}
			$iepap_core_query_args = array();
			if ( ! empty( $post_type ) ) {
				if ( isset( $iepap_core_fromdate ) && isset( $iepap_core_todate ) ) {
					$iepap_core_query_args = array(
						'post_type'      => $post_type,
						'posts_per_page' => -1,
						'order'          => 'ASC',
						'orderby'        => 'ID',
						'date_query'     => array(
							array(
								'after'     => $iepap_core_fromdate,
								'before'    => $iepap_core_todate,
								'inclusive' => true,
							),
						),
					);
				} else {
					$iepap_core_query_args = array(
						'post_type'      => $post_type,
						'posts_per_page' => -1,
						'order'          => 'ASC',
						'orderby'        => 'ID',
					);
				}
			}
			if ( empty( $iepap_core_query_args ) ) {
				echo 'nopostsfound';
				die;
			}
			$iepap_core_query_args['fields'] = 'ids';
			$all_post_statuses = get_post_stati(array());
			$excluded_statuses = array('auto-draft', 'inherit', 'request-pending', 'request-confirmed', 'request-failed', 'request-completed', 'trash');

			// Filter out the excluded statuses.
			$filtered_post_statuses = array_diff($all_post_statuses, $excluded_statuses);

			$iepap_core_query_args['post_status'] = array_values($filtered_post_statuses);
			
			$iepap_core_custom_query         = new WP_Query( $iepap_core_query_args );
			$iepap_core_all_posts            = $iepap_core_custom_query->posts;
			if ( empty( $iepap_core_all_posts ) ) {
				echo 'nopostsfound';
				die();
			}
			$iepap_core_response            = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
			$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $iepap_core_response );
			$iepap_core_sheetid             = $iepap_core_existingsheetsnames[ $iepap_core_sheetname ];
			$iepap_core_sheet               = "'" . $iepap_core_sheetname . "'!A:A";
			$iepap_core_allentry            = self::$instance_api->get_row_list( $iepap_core_spreadsheetid, $iepap_core_sheet );
			$iepap_core_data                = $iepap_core_allentry->getValues();
			$iepap_core_data                = array_map(
				function( $iepap_core_element ) {
					if ( isset( $iepap_core_element['0'] ) ) {
						return $iepap_core_element['0'];
					} else {
						return '';
					}
				},
				$iepap_core_data
			);
			$iepap_core_values_array        = array();
			$newpost                       = 0;
			foreach ( $iepap_core_all_posts as $iepap_core_post_id ) {
				if ( in_array( (int) $iepap_core_post_id, self::iepap_core_convert_int( $iepap_core_data ), true ) ) {
					continue;
				}
				$iepap_core_post = get_post( $iepap_core_post_id );
				if ( 'false' === (string) $iepap_core_syncall ) {
					$iepap_core_postdate = new DateTime( date_create( $iepap_core_post->post_date )->format( 'Y-m-d' ) );
					$iepap_core_datefrom = new DateTime( $iepap_core_fromdate );
					$iepap_core_dateto   = new DateTime( $iepap_core_todate );
					if ( $iepap_core_postdate < $iepap_core_datefrom || $iepap_core_postdate > $iepap_core_dateto ) {
						continue;
					}
				}
				if ( $newpost < $iepap_core_postlimit ) {
					$iepap_core_value = self::iepap_core_make_value_array( 'insert', $iepap_core_post_id );

					$iepap_core_values_array = array_merge( $iepap_core_values_array, $iepap_core_value );
					$newpost++;
				}
			}
			if ( ! empty( $iepap_core_values_array ) ) {
				try {
					$rangetofind           = $iepap_core_sheetname . '!A:A';
					$iepap_core_params      = array( 'valueInputOption' => $iepap_core_inputoption );
					$iepap_core_requestbody = self::$instance_api->valuerangeobject( $iepap_core_values_array );
					$param                 = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $rangetofind, $iepap_core_requestbody, $iepap_core_params );
					$iepap_core_response    = self::$instance_api->appendentry( $param );
				} catch ( Exception $e ) {
					echo esc_html( 'Message: ' . $e->getMessage() );
				}
			}
			echo 'successful';
			die;
		}
		/**
		 * Clear General settings sheets
		 */
		public static function iepap_core_clear_all_sheet() {

			if ( ! isset( $_POST['iepap_core_general_settings'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iepap_core_general_settings'] ) ), 'save_general_settings' ) ) {
				echo esc_html__( 'Sorry, your nonce did not verify.', 'import-export-posts-and-pages' );
				die();
			}
			$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );
			$requestbody             = self::$instance_api->clearobject();
			$total_headers           = count( self::iepap_core_option( 'iepap_core_sheet_headers_list' ) ) + 1;

			$last_column = self::iepap_core_get_column_index( $total_headers );

			$iepap_core_sheets = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheets' ) );
			foreach ( $iepap_core_sheets as $iepap_core_sheetname ) {
				if ( ! self::iepap_core_check_sheet_exist( $iepap_core_spreadsheetid, $iepap_core_sheetname ) ) {
					echo 'sheetnotexist';
					die;
				}
				try {
					$range                  = $iepap_core_sheetname . '!A2:' . $last_column . '100000';
					$param                  = array();
					$param['spreadsheetid'] = $iepap_core_spreadsheetid;
					$param['sheetname']     = $range;
					$param['requestbody']   = $requestbody;
					$response               = self::$instance_api->clear( $param );
				} catch ( Exception $e ) {
					echo esc_html( 'Message: ' . $e->getMessage() );
				}
			}
			echo 'successful';
			die();
		}
		/**
		 * Get Sheet's Column index from total headers
		 *
		 * @param int $number .
		 * @return string $letter
		 */
		public static function iepap_core_get_column_index( $number ) {
			if ( $number <= 0 ) {
				return null;
			}
			$temp;
			$letter = '';
			while ( $number > 0 ) {
				$temp   = ( $number - 1 ) % 26;
				$letter = chr( $temp + 65 ) . $letter;
				$number = ( $number - $temp - 1 ) / 26;
			}
			return $letter;
		}
		/**
		 * Find Related Class.
		 *
		 * @param array  $headers Headers array.
		 * @param string $headername Header Name.
		 */
		public static function iepap_core_find_class( $headers, $headername ) {
			foreach ( $headers as $classname => $classheaders ) {
				if ( in_array( $headername, $classheaders, true ) ) {
					return $classname;
				}
			}
			return '';
		}

		/**
		 * Get iepap_core options from database
		 *
		 * @param string $key .
		 * @param string $type .
		 * @return string
		 */
		public static function iepap_core_option( $key = '', $type = '' ) {
			$value = self::$instance_api->iepap_core_option( $key, $type );
			return $value;
		}
		/**
		 * Update iepap_core options
		 *
		 * @param string $key .
		 * @param string $value .
		 */
		public static function iepap_core_update_option( $key = '', $value = '' ) {
			self::$instance_api->iepap_core_update_option( $key, $value );
		}

		/**
		 * Update sheet on multiple posts update.
		 *
		 * @param array $iepap_core_multiple_post_data updated posts data.
		 */
		public static function iepap_core_multiple_post_update( $iepap_core_multiple_post_data ) {

			if ( ! isset( $iepap_core_multiple_post_data['posts'] ) || empty( $iepap_core_multiple_post_data['posts'] ) || ! isset( $iepap_core_multiple_post_data['sheetname'] ) || empty( $iepap_core_multiple_post_data['sheetname'] ) ) {
				return;
			}

			$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );

			$iepap_core_spreadsheets_list = self::$instance_api->get_spreadsheet_listing();
			if ( ! array_key_exists( $iepap_core_spreadsheetid, $iepap_core_spreadsheets_list ) ) {
				return;
			}

			$response                      = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
			$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $response );
			$sheet_name                    = $iepap_core_multiple_post_data['sheetname'];
			if ( ! array_key_exists( $sheet_name, $iepap_core_existingsheetsnames ) ) {
				return;
			}
			$iepap_core_sheetid  = $iepap_core_existingsheetsnames[ $sheet_name ];
			$delete_row_indexes = array();
			$deleterequestarray = array();

			$iepap_core_allentry  = self::$instance_api->get_row_list( $iepap_core_spreadsheetid, $sheet_name );
			$existingposts_sheet = $iepap_core_allentry->getValues();
			$existingposts_sheet = array_map(
				function( $iepap_core_element ) {
					if ( isset( $iepap_core_element['0'] ) && is_numeric( $iepap_core_element['0'] ) ) {
						return (int) $iepap_core_element['0'];
					} else {
						return '';
					}
				},
				$existingposts_sheet
			);
			foreach ( $iepap_core_multiple_post_data['posts'] as $post_id ) {
				if ( in_array( (int) $post_id, $existingposts_sheet, true ) ) {
					$iepap_core_num        = array_search( (int) $post_id, $existingposts_sheet, true );
					$delete_row_indexes[] = $iepap_core_num;
				}
			}
			sort( $delete_row_indexes );
			if ( count( $delete_row_indexes ) > 1 ) {
				$requests                 = array();
				$delete_row_indexes_count = count( $delete_row_indexes );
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
			} elseif ( 1 === (int) count( $delete_row_indexes ) ) {
				$param              = array();
				$startindex         = $delete_row_indexes[0];
				$endindex           = $delete_row_indexes[0] + 1;
				$param              = self::$instance_api->prepare_param( $iepap_core_sheetid, $startindex, $endindex );
				$deleterequestarray = self::$instance_api->deleteDimensionrequests( $param, 'ROWS' );
			}

			if ( ! empty( $deleterequestarray ) ) {
				$param                  = array();
				$param['spreadsheetid'] = $iepap_core_spreadsheetid;
				$param['requestarray']  = $deleterequestarray;
				$iepap_core_response     = self::$instance_api->updatebachrequests( $param );
			}
			// phpcs:ignore
			if ( isset( $_REQUEST['action'] ) && 'trash' === sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) ) {
					return;
			}

			if ( ! empty( $delete_row_indexes ) ) {
				$iepap_core_allentry  = self::$instance_api->get_row_list( $iepap_core_spreadsheetid, $sheet_name );
				$existingposts_sheet = $iepap_core_allentry->getValues();
				$existingposts_sheet = array_map(
					function( $iepap_core_element ) {
						if ( isset( $iepap_core_element['0'] ) && is_numeric( $iepap_core_element['0'] ) ) {
							return (int) $iepap_core_element['0'];
						} else {
							return '';
						}
					},
					$existingposts_sheet
				);
			}

			$insert_row_indexes = array();
			$update_row_indexes = array();
			$insertrequestarray = array();
			$highest_post_id    = max( $existingposts_sheet );
			foreach ( $iepap_core_multiple_post_data['posts'] as $post_id ) {
				if ( ! $post_id || $post_id < 1 || 'trash' === (string) get_post_status( $post_id ) || false === get_post_status( $post_id ) ) {
					continue;
				}

				$iepap_core_insert_value = self::iepap_core_make_value_array( 'insert', $post_id );

				$iepap_core_append = 0;
				$iepap_core_post   = get_post( $post_id );

				if ( ( $highest_post_id ) && $post_id < $highest_post_id ) {
					foreach ( $existingposts_sheet as $iepap_core_key => $iepap_core_value ) {
						if ( ! empty( $iepap_core_value ) ) {

							$iepap_core_startindex = $iepap_core_key + 1;

							if ( ( (int) $post_id < (int) $iepap_core_value ) ) {
								$iepap_core_append     = 1;
								$insert_row_indexes[] = $iepap_core_key;
								$update_row_indexes[] = array(
									'start_index' => $iepap_core_key + 1,
									'values'      => $iepap_core_insert_value,
									'post_id'     => $post_id,
								);
								break;
							}
						}
					}
				}

				if ( 0 === (int) $iepap_core_append ) {
					$insert_row_indexes[] = count( $existingposts_sheet );
					$update_row_indexes[] = array(
						'start_index' => count( $existingposts_sheet ) + 1,
						'values'      => $iepap_core_insert_value,
						'post_id'     => $post_id,
					);
				}
			}
			rsort( $insert_row_indexes );
			if ( count( $insert_row_indexes ) > 0 ) {
				foreach ( $insert_row_indexes as $insert_row_start_index ) {
					$param                = array();
					$param                = self::$instance_api->prepare_param( $iepap_core_sheetid, $insert_row_start_index, $insert_row_start_index + 1 );
					$insertrequestarray[] = self::$instance_api->insertdimensionrequests( $param, 'ROWS' );
				}
			}

			if ( ! empty( $insertrequestarray ) ) {
				$param                  = array();
				$param['spreadsheetid'] = $iepap_core_spreadsheetid;
				$param['requestarray']  = $insertrequestarray;
				$iepap_core_response     = self::$instance_api->updatebachrequests( $param );
			}

			$update_row_data = array();

			$update_row_indexes_new = array();
			if ( ! empty( $update_row_indexes ) ) {
				if ( count( $update_row_indexes ) > 1 ) {

					array_multisort( array_column( $update_row_indexes, 'start_index' ), SORT_ASC, $update_row_indexes );

					$requests                 = array();
					$update_row_indexes_count = count( $update_row_indexes );
					for ( $i = 0;$i < $update_row_indexes_count;$i++ ) {
						$new_start               = $update_row_indexes[ $i ]['start_index'];
						$same_startindex_rowkeys = array_keys( self::iepap_core_convert_int( array_column( $update_row_indexes, 'start_index' ) ), (int) $update_row_indexes[ $i ]['start_index'], true );
						for ( $j = 0;$j < $update_row_indexes_count;$j++ ) {
							if ( $j < $i ) {
								$new_start++;
							}
							if ( ( 0 === (int) $i || ( $i === $update_row_indexes_count - 1 && $j === $i ) ) && count( $same_startindex_rowkeys ) < 2 ) {
								$param = array();
								if ( 0 === (int) $i ) {
									$param['range'] = $sheet_name . '!A' . $update_row_indexes[ $i ]['start_index'];
								} else {
									$param['range'] = $sheet_name . '!A' . $new_start;
								}
								$param['values']   = $update_row_indexes[ $i ]['values'];
								$update_row_data[] = self::$instance_api->multirangevalueobject( $param, 'ROWS' );
								break;
							}
							if ( (int) $update_row_indexes[ $i ]['start_index'] === (int) $update_row_indexes[ $j ]['start_index'] && $update_row_indexes[ $i ]['post_id'] !== $update_row_indexes[ $j ]['post_id'] ) {
								break;
							}

							if ( $update_row_indexes[ $i ]['start_index'] < $update_row_indexes[ $j ]['start_index'] ) {
								$param             = array();
								$param['range']    = $sheet_name . '!A' . $new_start;
								$param['values']   = $update_row_indexes[ $i ]['values'];
								$update_row_data[] = self::$instance_api->multirangevalueobject( $param, 'ROWS' );
								break;
							}
							if ( count( $same_startindex_rowkeys ) > 1 ) {
								$same_rows = array();
								foreach ( $same_startindex_rowkeys as $same_rowkey ) {
									$same_rows[ $update_row_indexes[ $same_rowkey ]['post_id'] ] = $update_row_indexes[ $same_rowkey ];
								}
								ksort( $same_rows );

								$same_rows       = array_column( $same_rows, 'values' );
								$same_rows_value = array();
								foreach ( $same_rows as $same_row ) {
									$same_rows_value = array_merge( $same_rows_value, array_values( $same_row ) );
								}

								$new_start = $update_row_indexes[ $same_startindex_rowkeys[0] ]['start_index'];

								for ( $k = ( $same_startindex_rowkeys[0] - 1 );$k >= 0;$k-- ) {
									if ( $update_row_indexes[ $same_startindex_rowkeys[0] ]['start_index'] > $update_row_indexes[ $k ]['start_index'] ) {
										$new_start++;
									}
								}
								$param             = array();
								$param['range']    = $sheet_name . '!A' . $new_start;
								$param['values']   = $same_rows_value;
								$update_row_data[] = self::$instance_api->multirangevalueobject( $param, 'ROWS' );
								break;
							}
						}
					}
				} else {
					$param             = array();
					$param['range']    = $sheet_name . '!A' . $update_row_indexes[0]['start_index'];
					$param['values']   = $update_row_indexes[0]['values'];
					$update_row_data[] = self::$instance_api->multirangevalueobject( $param, 'ROWS' );
				}
			}
			if ( ! empty( $update_row_data ) ) {

				$iepap_core_inputoption = self::iepap_core_option( 'iepap_core_inputoption' );
				if ( ! $iepap_core_inputoption ) {
					$iepap_core_inputoption = 'USER_ENTERED';
				}

				$param                 = array();
				$param                 = array(
					'valueInputOption' => $iepap_core_inputoption,
					'data'             => $update_row_data,
				);
				$iepap_core_requestbody = self::$instance_api->multirangevaluerequestbody( $param );

				$requestobject                  = array();
				$requestobject['spreadsheetid'] = $iepap_core_spreadsheetid;
				$requestobject['requestbody']   = $iepap_core_requestbody;

				$iepap_core_response = self::$instance_api->multirangevalueupdate( $requestobject );
			}
		}
		/**
		 * Check plugin active or not
		 *
		 * @param string $plugin plugin name.
		 */
		public static function iepap_core_check_plugin_active( $plugin ) {
			return IEPAP_CORE_Dependencies::iepap_core_is_plugin_active( $plugin );
		}

		/**
		 * Verify that a request came from a trusted bulk action.
		 *
		 * @param int $post_id Post ID used to derive action-specific nonce names.
		 * @return bool
		 */
		private static function iepap_core_get_bulk_request_nonce_actions( $post_id = 0 ) {
			$actions = array(
				'bulk-posts',
				'bulk-pages',
			);

			if ( $post_id ) {
				$post_id = absint( $post_id );
				$actions = array_merge(
					$actions,
					array(
						'edit-post_' . $post_id,
						'trash-post_' . $post_id,
						'untrash-post_' . $post_id,
						'delete-post_' . $post_id,
					)
				);
			}

			return array_unique( $actions );
		}

		/**
		 * Verify that a request came from a trusted bulk action.
		 *
		 * @param int $post_id Post ID used to derive action-specific nonce names.
		 * @return bool
		 */
		private static function iepap_core_verify_bulk_request_nonce( $post_id = 0 ) {
			if ( ! isset( $_REQUEST['_wpnonce'] ) ) {
				return false;
			}

			$nonce = sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) );
			if ( empty( $nonce ) ) {
				return false;
			}

			foreach ( self::iepap_core_get_bulk_request_nonce_actions( $post_id ) as $action ) {
				if ( wp_verify_nonce( $nonce, $action ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Get all meta values for post
		 *
		 * @param string $include_post_types post types to exclude from search.
		 * @return array $iepap_core_post_metakeys meta keys array
		 */
		public static function iepap_core_get_all_post_metas( $include_post_types = array() ) {
			static $iepap_core_post_metas_cache = array();

			$iepap_core_post_metakeys = array();
			$include_post_types      = array_values( array_filter( array_map( 'sanitize_key', (array) $include_post_types ) ) );
			if ( empty( $include_post_types ) ) {
				$include_post_types = array_values( get_post_types( array(), 'names' ) );
			}

			sort( $include_post_types );
			$cache_key = md5( implode( '|', $include_post_types ) );

			if ( isset( $iepap_core_post_metas_cache[ $cache_key ] ) ) {
				return $iepap_core_post_metas_cache[ $cache_key ];
			}

			$post_ids = get_posts(
				array(
					'post_type'              => $include_post_types,
					'post_status'            => array_values( get_post_stati( array(), 'names' ) ),
					'posts_per_page'         => -1,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'suppress_filters'       => false,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => false,
				)
			);

			if ( ! empty( $post_ids ) ) {
				foreach ( $post_ids as $post_id ) {
					$post_metas = get_post_meta( $post_id );
					if ( empty( $post_metas ) || ! is_array( $post_metas ) ) {
						continue;
					}

					foreach ( array_keys( $post_metas ) as $metakey ) {
						if ( false !== strpos( $metakey, 'wpsyncsheets_' ) && 1 === strpos( $metakey, 'psyncsheets_' ) ) {
							if ( ! array_key_exists( $metakey, $iepap_core_post_metakeys ) ) {
								$metakey_value                       = ucwords( str_replace( array( '-', '_' ), ' ', str_replace( 'wpsyncsheets_', '', $metakey ) ) );
								$iepap_core_post_metakeys[ $metakey ] = $metakey_value;
							}
						}
					}
				}
				$iepap_core_post_metakeys = array_unique( $iepap_core_post_metakeys );
			}

			$iepap_core_post_metas_cache[ $cache_key ] = $iepap_core_post_metakeys;
			return $iepap_core_post_metakeys;
		}
		/**
		 * Get all custom post types
		 *
		 * @return array $custom_post_types custom post types array
		 */
		public static function iepap_core_get_custom_post_types() {
			$args = array(
				'public'   => true,
				'_builtin' => false, // Exclude built-in post types.
			);

			$custom_post_types  = get_post_types( $args );
			$exclude_post_types = array( 'product', 'custom_order_status', 'gravityview' );
			$custom_post_types  = $custom_post_types ? array_diff( $custom_post_types, $exclude_post_types ) : array();

			return $custom_post_types;
		}

		/**
		 * Print HTML of post settings
		 */
		public static function iepap_core_get_post_settings() {
			$spreadsheets_list        = self::$instance_api->get_spreadsheet_listing();
			$iepap_core_spreadsheet_id = self::iepap_core_option( 'iepap_core_spreadsheet' );

			$iepap_core_post_spreadsheet_setting = self::iepap_core_check_post_spreadsheet_setting();
			$iepap_core_post_settings_checked    = '';
			if ( 'yes' === (string) $iepap_core_post_spreadsheet_setting ) {
				$iepap_core_post_settings_checked = 'checked';
			}

			?>
			<div class="generalSetting-section">
				<div class="generalSetting-left">
					<h4><?php echo esc_html__( 'Post Settings', 'import-export-posts-and-pages' ); ?></h4>
					<p><?php echo esc_html__( 'This settings will automatically create customized spreadsheet and sheet for efficient post management & seamless functionality.', 'import-export-posts-and-pages' ); ?></p>
				</div>
				<div class="generalSetting-right">
					<label for="post_settings_checkbox">
						<input name="post_settings_checkbox" id="post_settings_checkbox" type="checkbox" class="" value="1" <?php echo esc_attr( $iepap_core_post_settings_checked ); ?>>
						<span class="checkbox-switch"></span>
					</label>
				</div>
			</div>
			<div class="generalSetting-section googleSpreadsheet-section post_spreadsheet_row">
				<div class="generalSetting-left">
					<h4><?php echo esc_html__( 'Google Spreadsheet Settings', 'import-export-posts-and-pages' ); ?></h4>
					<p><?php echo esc_html__( 'Your chosen Google Spreadsheet automatically generates a sheet with customized headers based on the below-mentioned settings. Whenever a new post is placed, WPSyncSheets creates a new row to accommodate it with the spreadsheet.', 'import-export-posts-and-pages' ); ?></p>
					<div class="createanew-radio">
						<div class="createanew-radio-box">
							<input type="radio" name="spreadsheetselection" value="new" id="createanew">
							<label for="createanew"><?php echo esc_html__( 'Create New Spreadsheet', 'import-export-posts-and-pages' ); ?></label>
						</div>
						<div class="createanew-radio-box">
							<input type="radio" name="spreadsheetselection" value="existing" id="existing" checked="checked">
							<label for="existing"><?php echo esc_html__( 'Select Existing Spreadsheet', 'import-export-posts-and-pages' ); ?></label>
						</div>
					</div>
					<div id="iepap_core_spreadsheet_container" class="spreadsheet-form">
						<select name="iepap_core_spreadsheet" id="iepap_core_spreadsheet"  class="">
							<?php
							$selected = '';
							foreach ( $spreadsheets_list as $spreadsheetid => $spreadsheetname ) {
								if ( (string) $iepap_core_spreadsheet_id === $spreadsheetid ) {
									$selected = 'selected="selected"';
								}
								?>
								<option value="<?php echo esc_attr( $spreadsheetid ); ?>" <?php echo esc_attr( $selected ); ?>><?php echo esc_html( $spreadsheetname ); ?></option>
							<?php $selected = ''; } ?>
						</select>
					</div>
					<div valign="top" id="newsheet" class="newsheetinput spreadsheet-form post_spreadsheet_inputrow">
						<input class="input-text" name="spreadsheetname" id="spreadsheetname" type="text" placeholder="<?php echo esc_html__( 'Enter Spreadsheet Name', 'import-export-posts-and-pages' ); ?>">
					</div>
				</div>
				<!-- </div> -->
			</div>

			<?php
			$iepap_core_sheets          = array();
			$iepap_core_sheets          = self::$iepap_core_default_sheets;
			$iepap_core_sheets_selected = array();
			$iepap_core_sheets_selected = array_filter( (array) self::iepap_core_option( 'iepap_core_sheets' ) );

			if ( ! $iepap_core_sheets_selected ) {
				$iepap_core_sheets_selected = array();
			}
			$iepap_core_existingsheetsnames = array();
			if ( ! empty( $iepap_core_spreadsheet_id ) && array_key_exists( $iepap_core_spreadsheet_id, $spreadsheets_list ) ) {
				$iepap_core_response            = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheet_id );
				$iepap_core_existingsheetsnames = self::$instance_api->get_sheet_list( $iepap_core_response );
				$iepap_core_existingsheetsnames = array_flip( $iepap_core_existingsheetsnames );
			}
			?>
			<select id="existing_sheets" hidden="true">
			<?php
			foreach ( $iepap_core_existingsheetsnames as $iepap_core_existingsheet ) {
				?>
					<option value="<?php echo esc_attr( trim( $iepap_core_existingsheet ) ); ?>"><?php echo esc_attr( $iepap_core_existingsheet ); ?></option>
				<?php } ?>
			</select>
			<?php
			if ( ! empty( $iepap_core_sheets ) ) {
				?>
				<div class="generalSetting-section iepap-core-section-2 default-post-sheet-section post_spreadsheet_row iepap-hide-checkbox-switch-new">
					<div class="generalSetting-left">
						<h4><?php echo esc_html__( 'Default Post Type as Sheets', 'import-export-posts-and-pages' ); ?></h4>
						<div class="default-post-sheet-box">
							<?php
							foreach ( $iepap_core_sheets as $iepap_core_key => $iepap_core_val ) {

								$iepap_core_is_check = '';
								$iepap_core_labelid  = strtolower( str_replace( ' ', '_', $iepap_core_val ) );
								if ( array_key_exists( $iepap_core_val, $iepap_core_sheets_selected ) ) {
									$iepap_core_is_check  = 'checked';
									$iepap_core_customval = $iepap_core_sheets_selected[ $iepap_core_val ];
								} else {
									$iepap_core_customval = $iepap_core_val;
								}

								?>
								<div class="default-post-sheet">
									<div class="postSheet-left">
										<label for="<?php echo esc_attr( $iepap_core_labelid ); ?>">
											<span class="wootextfield"><?php echo esc_html( $iepap_core_customval ); ?></span>
										</label>
									</div>
									<div class="postSheet-right forminp forminp-checkbox inside-checkbox">
										<fieldset>
											<label for="<?php echo esc_attr( $iepap_core_labelid ); ?>">
											<input type="checkbox" name="iepap_core_sheets_custom[]" value="<?php echo esc_attr( $iepap_core_customval ); ?>" class="sheets_chk1" <?php echo esc_html( $iepap_core_is_check ); ?> hidden="true">
											<input type="checkbox" name="iepap_core_sheets[]" value="<?php echo esc_attr( $iepap_core_val ); ?>" id="<?php echo esc_attr( $iepap_core_labelid ); ?>" class="sheets_chk" <?php echo esc_html( $iepap_core_is_check ); ?>>
											<span class="checkbox-switch-new"></span>
											</label>
										</fieldset>
									</div>
								</div>

								<?php
							}
							?>
						</div>
					</div>
				</div>
				<?php
			}

			// Custom post type sheets code start.
			$custom_post_types  = self::iepap_core_get_custom_post_types();

			if ( $custom_post_types ) {

				?>
			<div class="generalSetting-section custom-post-sheet-section post_spreadsheet_row">
				<div class="generalSetting-left">
					<h4>
						<span class="iepap-core-tooltio-link tooltip-right">
							<?php echo esc_html__( 'Custom Post Type as Sheets', 'import-export-posts-and-pages' ); ?><span class="tooltip-text">Pro</span>
						</span>
					</h4>
					<p><?php echo esc_html__( 'This option displays the list of custom post types created by the third-party plugin. Selected sheets will be created in your Google Spreadsheets, organizing post based on their types.', 'import-export-posts-and-pages' ); ?></p>
					<div class="default-post-sheet-box">
						<?php
						foreach ( $custom_post_types as $iepap_core_key => $iepap_core_val ) {

							$iepap_core_val      = ucwords( str_replace( array( '_', '-' ), ' ', $iepap_core_val ) );
							$iepap_core_is_check = '';
							$iepap_core_labelid  = strtolower( str_replace( ' ', '_', $iepap_core_key ) );
							if ( array_key_exists( $iepap_core_key, $iepap_core_sheets_selected ) ) {
								$iepap_core_is_check  = 'checked';
								$iepap_core_customval = $iepap_core_sheets_selected[ $iepap_core_key ];
							} else {
								$iepap_core_customval = $iepap_core_val;
							}
							?>
							<div class="custom-post-sheet default-post-sheet disabled-pro-version">
								<div class="postSheet-left">
									<label for="<?php echo esc_attr( $iepap_core_labelid ); ?>">
										<span class="wootextfield"><?php echo esc_attr( $iepap_core_customval ); ?></span>
									</label>
								</div>
								<div class="forminp forminp-checkbox postSheet-right inside-checkbox">
									<fieldset>
										<label for="<?php echo esc_attr( $iepap_core_labelid ); ?>">
											<input type="checkbox"  value="<?php echo esc_attr( $iepap_core_customval ); ?>" class="customsheets_chk1" <?php echo esc_html( $iepap_core_is_check ); ?> hidden="true">
											<input type="checkbox"  value="<?php echo esc_attr( $iepap_core_key ); ?>" id="<?php echo esc_attr( $iepap_core_labelid ); ?>" class="customsheets_chk" <?php echo esc_html( $iepap_core_is_check ); ?>>
											<span class="checkbox-switch-new"></span>
										</label>
									</fieldset>
								</div>
							</div>
							<?php
						}
						?>
					</div>
				</div>
			</div>
				<?php
			}

			// Custom post type sheets code end.

			$iepap_core_include = new IEPAP_CORE_Include_Action();
			$iepap_core_include->iepap_core_include_compatibility_files();

			$iepap_core_headers = array();
			$iepap_core_headers = apply_filters( 'iepap_core_headers', array() ); // phpcs:ignore

			$iepap_core_headers    = array_unique( array_values( self::iepap_core_array_flatten( $iepap_core_headers ) ) );
			$iepap_core_selections = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheet_headers_list' ) );
			if ( ! $iepap_core_selections ) {
				$iepap_core_selections = array();
			}
			$iepap_core_selections_custom = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheet_headers_list_custom' ) );
			if ( ! $iepap_core_selections_custom ) {
				$iepap_core_selections_custom = array();
			}

			if ( count( $iepap_core_headers ) > 1 ) {
				$desired_key = 'IEPAP_CORE_Default_Headers'; // The key you want to move to the start.

				// Check if the desired key exists in the array.
				if ( array_key_exists( $desired_key, $iepap_core_headers ) ) {
					// Remove the desired key-value pair from the array.
					$desired_value = $iepap_core_headers[ $desired_key ];
					unset( $iepap_core_headers[ $desired_key ] );

					// Re-insert the desired key-value pair at the beginning of the array.
					$iepap_core_headers = array( $desired_key => $desired_value ) + $iepap_core_headers;
				}
			}

			$iepap_core_headers = self::iepap_core_array_flatten( $iepap_core_headers );
			$iepap_core_headers = stripslashes_deep( $iepap_core_headers );

			$iepap_core_static_post_header        = stripslashes_deep( self::iepap_core_option( 'iepap_core_post_static_header' ) );
			$iepap_core_static_post_header_values = stripslashes_deep( self::iepap_core_option( 'iepap_core_static_post_header_values' ) );
			if ( ! $iepap_core_static_post_header ) {
				$iepap_core_static_post_header = array();
			}
			$iepap_core_post_custom_value = array();
			if ( ! $iepap_core_static_post_header_values ) {
				$iepap_core_static_post_header_values = array();
			}
			if ( ! empty( $iepap_core_static_post_header_values ) ) {
				foreach ( $iepap_core_static_post_header_values as $iepap_core_static_post_header_value ) {
					if ( strpos( $iepap_core_static_post_header_value, ',(static_header),' ) ) {
						$iepap_core_static_post_header_value = str_replace( ',(static_header),', ',', $iepap_core_static_post_header_value );
						$iepap_core_post_custom_value[]      = explode( ',', $iepap_core_static_post_header_value );
					}
				}
			}

			?>
			<div class="generalSetting-section sheetHeaders-section post_spreadsheet_row iepap-hide-checkbox-switch-new">
				<div class="td-iepap-core-headers">
					<div class='iepap_core_headers'>
						<div class="generalSetting-sheet-headers-row">
							<div class="generalSetting-left">
								<h4><?php echo esc_html__( 'Sheet Headers', 'import-export-posts-and-pages' ); ?></h4>
								<p><?php echo esc_html__( 'If you disable any sheet headers, they will be automatically removed from the current spreadsheet. You can always re-enable the headers you need, save the settings, and update the spreadsheet with the latest data. Clear the existing spreadsheet and click the "Click to Sync" button to initiate the sync process.', 'import-export-posts-and-pages' ); ?></p>
							</div>
						</div>
						<div class="selectall-btnset">
						</div>
						<div class="sheetHeaders-main" >
							<ul id="iepap-core-sortable" class="sheetHeaders-box">
								<?php
								$iepap_core_operation = array( 'Insert', 'Update', 'Delete' );
								if ( ! empty( $iepap_core_selections ) ) {
									foreach ( $iepap_core_selections as $iepap_core_key => $iepap_core_val ) {

										$iepap_core_is_check = 'checked';
										$iepap_core_labelid  = strtolower( str_replace( ' ', '_', $iepap_core_val ) );

										$iepap_core_display   = true;
										$iepap_core_classname = '';
										if ( in_array( $iepap_core_val, $iepap_core_operation, true ) ) {
											$iepap_core_display   = false;
											$iepap_core_labelid   = '';
											$iepap_core_classname = strtolower( $iepap_core_val ) . 'post';
										}
										?>
										<li class="default-post-sheet ui-state-default <?php echo esc_html( $iepap_core_classname ); ?>">
											<label>
												<span class="postSheet-left">
													<span class="wootextfield"><?php echo isset( $iepap_core_selections_custom[ $iepap_core_key ] ) ? esc_attr( $iepap_core_selections_custom[ $iepap_core_key ] ) : esc_attr( $iepap_core_val ); ?></span>
												</span>
												<span class="postSheet-right">
													<input type="checkbox" name="header_fields_custom[]" value="<?php echo isset( $iepap_core_selections_custom[ $iepap_core_key ] ) ? esc_attr( $iepap_core_selections_custom[ $iepap_core_key ] ) : esc_attr( $iepap_core_val ); ?>" class="headers_chk1" <?php echo esc_html( $iepap_core_is_check ); ?> hidden="true">
													<?php 
													if ( in_array( $iepap_core_val, $iepap_core_static_post_header, true ) ) {
														?>
														<input type="checkbox" name="post_header_fields_static[]" value="<?php echo esc_attr( $iepap_core_val ); ?>" hidden="true" checked>
															<?php
													}
													if ( in_array( $iepap_core_val, array_column( $iepap_core_post_custom_value, 0 ), true ) ) {
														$search_key          = array_search( $iepap_core_val, array_column( $iepap_core_post_custom_value, 0 ), true );
														$iepap_core_search_array  = $iepap_core_post_custom_value[ $search_key ];
														$iepap_core_search_keyval = implode( ',(static_header),', $iepap_core_search_array );
														?>
														<input type="checkbox" name="iepap_core_static_post_header_values[]" value="<?php echo esc_attr( $iepap_core_search_keyval ); ?>" hidden="true" checked>
															<?php
													} ?>		
													<input type="checkbox" name="header_fields[]" value="<?php echo esc_attr( $iepap_core_val ); ?>" id="<?php echo esc_attr( $iepap_core_labelid ); ?>" class="headers_chk" <?php echo esc_html( $iepap_core_is_check ); ?>>
													<?php if ( $iepap_core_display ) { ?>
													<span class="checkbox-switch-new  disabled-pro-version"></span>
													<?php } ?>
												</span>
											</label>
										</li>
										<?php
									}
								}
								if ( ! empty( $iepap_core_headers ) ) {
									foreach ( $iepap_core_headers as $iepap_core_key => $iepap_core_val ) {
										$iepap_core_is_check = '';
										if ( in_array( $iepap_core_val, $iepap_core_selections, true ) ) {
											continue;
										}
										$iepap_core_labelid = strtolower( str_replace( ' ', '_', $iepap_core_val ) );

										$iepap_core_is_check = 'checked';
										$iepap_core_display   = true;
										?>
										<li class="default-post-sheet ui-state-default">
											<label for="<?php echo esc_attr( $iepap_core_labelid ); ?>">
												<span class="postSheet-left">
													<span class="wootextfield"><?php echo esc_html( $iepap_core_val ); ?></span>
												</span>
												<span class="postSheet-right">
													<input type="checkbox" name="header_fields_custom[]" value="<?php echo esc_attr( $iepap_core_val ); ?>" class="headers_chk1" <?php echo esc_html( $iepap_core_is_check ); ?> hidden="true"><input type="checkbox" name="header_fields[]" value="<?php echo esc_attr( $iepap_core_val ); ?>" id="<?php echo esc_attr( $iepap_core_labelid ); ?>" class="headers_chk" <?php echo esc_html( $iepap_core_is_check ); ?>>
													<?php if ( $iepap_core_display ) { ?>
													<span class="checkbox-switch-new disabled-pro-version"></span>
													<?php } ?>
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
			<div class="generalSetting-section prd_spreadsheet_row post_spreadsheet_row ">
				<div scope="row" class="titledesc generalSetting-left">
					<h4 for="custom_post_header_action">
						<span class="iepap-core-tooltio-link tooltip-right">
							<?php echo esc_html__( 'Add Custom Headers from Metadata', 'import-export-posts-and-pages' ); ?><span class="tooltip-text">Pro</span>
						</span>
					</h4>
					<p><?php echo esc_html__( 'You can enable this option to include your preferred custom headers for further customization. With the "Add" button, you can effortlessly add static header-value pairs to the list.', 'import-export-posts-and-pages' ); ?></p>
				</div>
				<div class="forminp iepap-corepd15 generalSetting-right disabled-pro-version">              
					<label for="custom_post_header_action" class="iepap-core-ajax-checkbox-row">
						<input name="custom_post_header_action" id="custom_post_header_action" type="checkbox" class="" value="1"><span class="checkbox-switch"></span> 							
					</label>
				</div>
			</div>

			<?php
			$iepap_core_post_import = self::iepap_core_option( 'iepap_core_post_import' );
			$iepap_core_post_insert = self::iepap_core_option( 'iepap_core_post_insert' );
			$iepap_core_post_update = self::iepap_core_option( 'iepap_core_post_update' );
			$iepap_core_post_delete = self::iepap_core_option( 'iepap_core_post_delete' );

			$iepap_core_post_spreadsheet_setting = self::iepap_core_check_post_spreadsheet_setting();
			?>
			<div class="generalSetting-section post-import-section-row import-section-row post_spreadsheet_row" id="import_checkbox_row">
				<div>
					<div class="post-import-section import-section">
						<div class="generalSetting-left">
							<h4>
								<span class="iepap-core-tooltio-link tooltip-right">
									<?php esc_html_e( 'Import Posts', 'import-export-posts-and-pages' ); ?>
									<span class="tooltip-text">Import</span>
								</span>
							</h4>
							<p><?php echo esc_html__( "Enable this option to import post from Google Sheets to your site. Before clicking the import button it's essential to take a database backup.", 'import-export-posts-and-pages' ); ?> 
							<a href="<?php echo esc_url( 'https://docs.wpsyncsheets.com/how-to-import-posts/' ); ?>" target="_blank"><?php echo esc_html__( 'How to Import Posts?', 'import-export-posts-and-pages' ); ?></a></p>
						</div>
						<div class="generalSetting-right">     
							<label for="import_checkbox">
								<input name="import_checkbox" id="import_checkbox" type="checkbox" class="" value="1" 
								<?php
								if ( $iepap_core_post_import ) {
									echo 'checked="checked"';}
								?>
								><span class="checkbox-switch"></span><span class="checkbox-switch"></span> 		
							</label> 
						</div>
					</div>
					<div class="generalSetting-section post_import_options_row import_options_row">
						<div valign="top" id="insert_checkbox_row" class="iepap_core_crud_post_row iepap_core_all_crud_row" >
							<div class="generalSetting-left">
								<label for="insert_checkbox"><?php esc_html_e( 'Insert', 'import-export-posts-and-pages' ); ?></label>
							</div>
							<div class="generalSetting-right inside-checkbox">    
								<label for="insert_checkbox">
									<input name="insert_checkbox" id="insert_checkbox" type="checkbox" class="" value="1" 
									<?php
									if ( $iepap_core_post_insert ) {
										echo 'checked="checked"';}
									?>
									><span class="checkbox-switch-new"></span>
								</label> 
							</div>
						</div>
						<div valign="top" id="update_checkbox_row" class="iepap_core_crud_post_row iepap_core_all_crud_row" >
							<div  class="generalSetting-left">
								<label for="update_checkbox"><?php esc_html_e( 'Update', 'import-export-posts-and-pages' ); ?></label>
							</div>
							<div class="generalSetting-right inside-checkbox">    
								<label for="update_checkbox">
									<input name="update_checkbox" id="update_checkbox" type="checkbox" class="" value="1" 
									<?php
									if ( $iepap_core_post_update ) {
										echo 'checked="checked"';}
									?>
									><span class="checkbox-switch-new"></span>
								</label> 
							</div>
						</div>
						<div valign="top" id="delete_checkbox_row" class="iepap_core_crud_post_row iepap_core_all_crud_row" >
							<div class="generalSetting-left">
								<label for="delete_checkbox"><?php esc_html_e( 'Delete', 'import-export-posts-and-pages' ); ?></label>
							</div>
							<div class="generalSetting-right inside-checkbox">     
								<label for="delete_checkbox">
									<input name="delete_checkbox" id="delete_checkbox" type="checkbox" class="" value="1" 
									<?php
									if ( $iepap_core_post_delete ) {
										echo 'checked="checked"';}
									?>
									><span class="checkbox-switch-new"></span>
								</label> 
							</div>
						</div>
					</div>
					<?php if ( 'yes' === (string) $iepap_core_post_spreadsheet_setting && ( 1 === (int) $iepap_core_post_insert || 1 === (int) $iepap_core_post_update || 1 === (int) $iepap_core_post_delete ) ) { ?>
					<div valign="top" class="post_import_row generalSetting-section import_row">
						<div class="generalSetting-left">
							<img src="<?php echo esc_url( admin_url( 'images/spinner.gif' ) ); ?>" id="importsyncloader">
							<span id="importsynctext"><?php esc_html_e( 'Checking...', 'import-export-posts-and-pages' ); ?></span>
							<a class="iepap-core-button iepap-core-button-secondary" href="javascript:void(0)" id="importsync"><?php echo esc_html__( 'Import Post', 'import-export-posts-and-pages' ); ?></a>
							<br />
							<a class="iepap-core-button iepap-core-button-secondary" href="javascript:void(0)" id="importsyncbtm"><?php esc_html_e( 'Proceed', 'import-export-posts-and-pages' ); ?></a>
							<a class="iepap-core-button iepap-core-button-secondary" href="javascript:void(0)" id="cancelsyncbtm"><?php esc_html_e( 'Cancel', 'import-export-posts-and-pages' ); ?></a>
						</div>
						<div class="generalSetting-right">   
						</div>
					</div>
					<?php } ?>
				</div>
			</div>

			<?php
			if ( ! empty( $iepap_core_selections ) && 'yes' === (string) $iepap_core_post_spreadsheet_setting ) {
				

				if ( 1 === (int) $iepap_core_post_insert || 1 === (int) $iepap_core_post_update || 1 === (int) $iepap_core_post_delete ) {

					IEPAP_CORE_Setting::iepap_core_auto_sync_setting(
						'post',
						array(
							'id'    => 'postimporttr',
							'class' => 'iepap_crud_user_row post_spreadsheet_row',
						),
						'import'
					);
				}
				?>
				<div class="generalSetting-section synctr post_spreadsheet_row">
					<div class="generalSetting-left">
						<h4>
							<span class="iepap-core-tooltio-link tooltip-right">
								<?php echo esc_html__( 'Sync Posts', 'import-export-posts-and-pages' ); ?>
								<span class="tooltip-text">Export</span>
							</span>
						</h4>
						<p><?php echo esc_html__( "By clicking the 'Click to Sync' button, all posts or posts within the custom date range that are not already present in the sheet will be appended. The existing posts in the sheet will not be updated, providing a seamless synchronization process.", 'import-export-posts-and-pages' ); ?></p>
						<p><b><?php echo esc_html__( "Note:", 'import-export-posts-and-pages' ); ?> </b><?php echo esc_html__( "Google Sheets limit: 50,000 characters per cell. Content beyond this will not be added to the sheet.", 'import-export-posts-and-pages' ); ?></p>
						<div class="sync_all_fromtodate-main">
						<div class="syncall-radio">
							<div class="syncall-radio-box">
								<input type="radio" name="sync_range" value="1" id="sync_all" checked="checked">
								<label for="sync_all"><?php echo esc_html__( 'All Posts', 'import-export-posts-and-pages' ); ?></label>
							</div>
							<div class="syncall-radio-box  disabled-pro-version">
								<input type="radio" name="sync_range" value="0" id="sync_daterange">
								<label for="sync_daterange" class="disabled-pro-version">
									<span class="iepap-core-tooltio-link tooltip-right">
										<?php echo esc_html__( 'Date Range', 'import-export-posts-and-pages' ); ?><span class="tooltip-text">Pro</span>
									</span>
								</label>
							</div>
						</div>
						<div class="forminp forminp-select sync_all_fromtodate"> 
							<label for="sync_all_fromdate" >
								<?php echo esc_html__( 'From :', 'import-export-posts-and-pages' ); ?>   <input name="sync_all_fromdate" id="sync_all_fromdate" class="sync_all_fromdate" type="date" >
							</label>
							<label for="sync_all_todate" class="sync_todate_label">
								<?php echo esc_html__( 'To :', 'import-export-posts-and-pages' ); ?> <input name="sync_all_todate" id="sync_all_todate" class="sync_all_todate" type="date" >
							</label>
						</div>
						</div>
						<div class="sync-button-box">              
							<img src="<?php echo esc_url( admin_url( 'images/spinner.gif' ) ); ?>" id="syncloader"><span id="synctext"><?php echo esc_html__( 'Synchronizing...', 'import-export-posts-and-pages' ); ?></span>
							<a class="iepap-core-button iepap-core-button-secondary" href="javascript:void(0)" id="sync">
							<?php
							esc_html_e( 'Click to Sync', 'import-export-posts-and-pages' );
							?>
							</a>
						</div>
					</div>
				</div>
				<?php
			}

		}

		/**
		 * Check whether post setting is enabled or not.
		 */
		public static function iepap_core_check_post_spreadsheet_setting() {

			// @codingStandardsIgnoreStart.

			$iepap_core_spreadsheetid = self::iepap_core_option( 'iepap_core_spreadsheet' );
			$iepap_core_selections    = self::iepap_core_option( 'iepap_core_sheet_headers_list' );
			if ( ! $iepap_core_selections || ! is_array( $iepap_core_selections ) ) {
				$iepap_core_selections = array();
			} else {
				$iepap_core_selections = stripslashes_deep( $iepap_core_selections );
			}
			$iepap_core_post_spreadsheet_setting = self::iepap_core_option( 'iepap_core_post_spreadsheet_setting' );


			if ( 'yes' === (string) $iepap_core_post_spreadsheet_setting || ( empty( $iepap_core_post_spreadsheet_setting ) && ( ! empty( $iepap_core_selections ) || '' !== $iepap_core_spreadsheetid ) ) ) {
				return 'yes';
			} else {
				return 'no';
			}

			// @codingStandardsIgnoreEnd.
		}
		/**
		 * Auto Sync settings code.
		 *
		 * @param string $setting setting name in which ayto sync need to add.
		 * @param array  $row_attr row attributes like class and id etc.
		 * @param string $setting_type the type of setting need to add like sync or import.
		 */
		public static function iepap_core_auto_sync_setting( $setting = '', $row_attr = array(), $setting_type = '' ) {
			$setting_class     = '';
			$setting_classdash = '';
			$row_id            = '';
			$row_class         = '';
			$option_prefix     = '';
			if ( $row_attr ) {
				$row_id    = isset( $row_attr['id'] ) ? $row_attr['id'] : '';
				$row_class = isset( $row_attr['class'] ) ? $row_attr['class'] : '';
			}
			if ( 'import' === (string) $setting_type ) {
				if ( 'post' === (string) $setting ) {
					$setting_class     = 'post_autoimport_';
					$setting_classdash = 'post-autoimport-';
					$option_prefix     = 'post_autoimport';
				} elseif ( 'user' === (string) $setting ) {
					$setting_class     = 'user_autoimport_';
					$setting_classdash = 'user-autoimport-';
					$option_prefix     = 'user_autoimport';
				}
				$tr_row_class            = $row_class . ' ' . $setting_class . 'autoimporttr auto_import_scheduling';
				$schedulecontainer_class = 'auto_import_schedulecontainer';
				$label                   = esc_html__( 'Schedule Auto Import', 'import-export-posts-and-pages' );
				$tooltip                 = esc_html__( 'Import', 'import-export-posts-and-pages' );
				$description             = esc_html__( 'Enable this feature and allow automatic import at your preferred intervals.', 'import-export-posts-and-pages' );
			} else {
				if ( 'post' === (string) $setting ) {
					$setting_class     = 'post_autosync_';
					$setting_classdash = 'post-autosync-';
					$option_prefix     = 'post_autosync';
				} elseif ( 'user' === (string) $setting ) {
					$setting_class     = 'user_autosync_';
					$setting_classdash = 'user-autosync-';
					$option_prefix     = 'user_autosync';
				}
				$tr_row_class            = $row_class . ' ' . $setting_class . 'autosynctr auto_sync_scheduling';
				$schedulecontainer_class = 'auto_sync_schedulecontainer';
				$label                   = esc_html__( 'Schedule Auto Sync', 'import-export-posts-and-pages' );
				$tooltip                 = esc_html__( 'Export', 'import-export-posts-and-pages' );
				$description             = esc_html__( 'Stay updated with automatic synchronization by setting specific intervals to sync the data effortlessly.', 'import-export-posts-and-pages' );
			}

			$iepap_core_scheduling_enable      = self::iepap_core_option( 'iepap_' . $option_prefix . '_scheduling_enable' );
			$iepap_core_scheduling_run_on      = self::iepap_core_option( 'iepap_' . $option_prefix . '_scheduling_run_on' );
			$iepap_core_schedule_recurrence    = self::iepap_core_option( 'iepap_' . $option_prefix . '_schedule_recurrence' );
			$iepap_core_scheduling_weekly_days = self::iepap_core_option( 'iepap_' . $option_prefix . '_scheduling_weekly_days' );
			$iepap_core_scheduling_date        = self::iepap_core_option( 'iepap_' . $option_prefix . '_scheduling_date' );
			$iepap_core_scheduling_time        = self::iepap_core_option( 'iepap_' . $option_prefix . '_scheduling_time' );

			if ( 'onetime' === (string) $iepap_core_scheduling_run_on && $iepap_core_scheduling_date && $iepap_core_scheduling_time ) {
				$starttime = strtotime( $iepap_core_scheduling_date . ' ' . $iepap_core_scheduling_time );
				if ( date_i18n( 'Y-m-d H:i' ) > date_i18n( 'Y-m-d H:i', $starttime ) ) {
					self::iepap_core_update_option( 'iepap_' . $option_prefix . '_scheduling_date', '' );
					self::iepap_core_update_option( 'iepap_' . $option_prefix . '_scheduling_time', '' );
					self::iepap_core_update_option( 'iepap_' . $option_prefix . '_scheduling_run_on', '' );
					self::iepap_core_update_option( 'iepap_' . $option_prefix . '_scheduling_enable', '' );

					$iepap_core_scheduling_date   = '';
					$iepap_core_scheduling_time   = '';
					$iepap_core_scheduling_run_on = '';
					$iepap_core_scheduling_enable = '';
				}
			}

			$iepap_core_scheduling_weekly_days_array = array();
			if ( ! empty( $iepap_core_scheduling_weekly_days ) ) {
				$iepap_core_scheduling_weekly_days_array = explode( ',', $iepap_core_scheduling_weekly_days );
			}
			$iepap_core_active     = '';
			$iepap_core_deactive   = '';
			$iepap_core_recurrence = '';
			$iepap_core_weekly     = '';
			$iepap_core_onetime    = '';

			$iepap_core_scheduling_enable = 1; //For Pro Settings.
			if ( 'post' === (string) $setting ) {
				$tooltip = esc_html__( 'Pro', 'import-export-posts-and-pages' );
			}

			if ( 1 === (int) $iepap_core_scheduling_enable ) {
				$iepap_core_active = 'checked=checked';
			} else {
				$iepap_core_deactive = 'checked=checked';
			}

			if ( 'recurrence' === (string) $iepap_core_scheduling_run_on ) {
				$iepap_core_recurrence = 'checked=checked';
				$iepap_core_recurrence = 'checked=checked';
			}
			if ( 'onetime' === (string) $iepap_core_scheduling_run_on ) {
				$iepap_core_onetime = 'checked=checked';
				$iepap_core_onetime = 'checked=checked';
			}
			if ( 'weekly' === (string) $iepap_core_scheduling_run_on ) {
				$iepap_core_weekly = 'checked=checked';
				$iepap_core_weekly = 'checked=checked';
			}
			if ( empty( $iepap_core_recurrence ) && empty( $iepap_core_onetime ) && empty( $iepap_core_weekly ) ) {
				$iepap_core_recurrence = 'checked=checked';
			}

			$iepap_core_interval = array(
				'ten_minutes'    => 'Every Ten Minutes',
				'thirty_minutes' => 'Every Thirty Minutes',
				'once_daily'     => 'Once Daily',
				'twice_daily'    => 'Twice Daily',
				'fifteen_days'   => 'Every Fifteen Days',
				'monthly'        => 'Monthly',
			);
			$iepap_core_weekday  = array(
				'monday'    => 'Mon',
				'tuesday'   => 'Tue',
				'wednesday' => 'Wed',
				'thursday'  => 'Thu',
				'friday'    => 'Fri',
				'saturday'  => 'Sat',
				'sunday'    => 'Sun',
			);

			?>
			<div class="generalSetting-section <?php echo esc_attr( $tr_row_class ); ?>" id="<?php echo esc_html( $row_id ); ?>">
				<div class="generalSetting-left">
					<h4>
						<span class="iepap-core-tooltio-link tooltip-right">
							<?php echo esc_html( $label ); ?>
							<span class="tooltip-text"><?php echo esc_html( $tooltip ); ?></span>
						</span>
					</h4>
					<p><?php echo esc_html( $description ); ?></p>
					<div class="bg-gray disabled-pro-version">
						<div class="generalSetting-autosynctr-row td-radio-btn-row mb-0">     
							<div class="<?php echo esc_attr( $schedulecontainer_class ); ?> <?php echo esc_html( $setting_class ); ?>schedulecontainer mb-0">
								<input type="radio" name="<?php echo esc_html( $setting_class ); ?>scheduling_enable" value="1" id="<?php echo esc_html( $setting_class ); ?>autoschedule" <?php echo esc_attr( $iepap_core_active ); ?>>
								<label for="<?php echo esc_html( $setting_class ); ?>autoschedule"><?php echo esc_html__( 'Automatic Scheduling', 'import-export-posts-and-pages' ); ?></label>
							</div>	
							<div class="<?php echo esc_html( $setting_class ); ?>schedulecontainer <?php echo esc_attr( $schedulecontainer_class ); ?> mb-0">
								<input type="radio" name="<?php echo esc_html( $setting_class ); ?>scheduling_enable" value="0" <?php echo esc_attr( $iepap_core_deactive ); ?> id="<?php echo esc_html( $setting_class ); ?>donotschedule">
								<label for="<?php echo esc_html( $setting_class ); ?>donotschedule"><?php echo esc_html__( 'Do Not Schedule', 'import-export-posts-and-pages' ); ?></label>
							</div>
						</div>
						<div id="<?php echo esc_html( $setting_classdash ); ?>automatic-scheduling" class="automatic_scheduling_container">
							<div class="<?php echo esc_attr( $schedulecontainer_class ); ?> <?php echo esc_html( $setting_class ); ?>schedulecontainer">
								<div class="input">
									<input type="radio" name="<?php echo esc_html( $setting_class ); ?>scheduling_run_on" value="recurrence" id="<?php echo esc_html( $setting_class ); ?>recurrenceradio" <?php echo esc_attr( $iepap_core_recurrence ); ?> >
									<label for="<?php echo esc_html( $setting_class ); ?>recurrenceradio"><?php echo esc_html__( 'Schedule Recurrence', 'import-export-posts-and-pages' ); ?></label>
								</div>
								<select name="<?php echo esc_html( $setting_class ); ?>schedule_recurrence" id="<?php echo esc_html( $setting_class ); ?>schedule_recurrence" class="schedule_recurrence">
									<?php
									foreach ( $iepap_core_interval as $intkey => $intvalue ) {
										$selected = '';
										if ( (string) $intkey === (string) $iepap_core_schedule_recurrence ) {
											$selected = 'selected="selected"';
										}
										?>
										<option value="<?php echo esc_attr( $intkey ); ?>" <?php echo esc_attr( $selected ); ?>><?php echo esc_html( $intvalue ); ?></option>
									<?php } ?>
								</select>
							</div>
							<div class="<?php echo esc_attr( $schedulecontainer_class ); ?> <?php echo esc_html( $setting_class ); ?>schedulecontainer">
								<div class="input">
									<input type="radio" name="<?php echo esc_html( $setting_class ); ?>scheduling_run_on" value="weekly" id="<?php echo esc_html( $setting_class ); ?>weeklyradio" <?php echo esc_attr( $iepap_core_weekly ); ?>>
									<label for="<?php echo esc_html( $setting_class ); ?>weeklyradio"><?php echo esc_html__( 'Every week on...', 'import-export-posts-and-pages' ); ?></label>
								</div>
								<input type="hidden" name="<?php echo esc_html( $setting_class ); ?>scheduling_weekly_days" value="<?php echo esc_attr( $iepap_core_scheduling_weekly_days ); ?>" id="<?php echo esc_html( $setting_class ); ?>weekly_days">
								<ul class="days-of-week <?php echo esc_html( $setting_classdash ); ?>days-of-week" id="<?php echo esc_html( $setting_class ); ?>weekly">
									<?php
									foreach ( $iepap_core_weekday as $weekname => $weekshortname ) {
										$selectedday = '';
										if ( in_array( $weekname, $iepap_core_scheduling_weekly_days_array, true ) ) {
											$selectedday = 'selected';
										}
										?>
									<li data-day="<?php echo esc_attr( $weekname ); ?>" class="<?php echo esc_attr( $selectedday ); ?>"><?php echo esc_html( $weekshortname ); ?></li>
								<?php } ?>
								</ul>
							</div>
							<div class="<?php echo esc_attr( $schedulecontainer_class ); ?> <?php echo esc_html( $setting_class ); ?>schedulecontainer">
								<div class="input">
									<input type="radio" name="<?php echo esc_html( $setting_class ); ?>scheduling_run_on" value="onetime" id="<?php echo esc_html( $setting_class ); ?>onetime" <?php echo esc_attr( $iepap_core_onetime ); ?>>
									<label for="<?php echo esc_html( $setting_class ); ?>onetime"><?php echo esc_html__( 'One time run at', 'import-export-posts-and-pages' ); ?></label>
								</div>
								<div id="<?php echo esc_html( $setting_class ); ?>scheduling_date" class="scheduling_date">
								<?php
								$timezone = wp_timezone_string();
								if ( ! $iepap_core_scheduling_date ) {
									$iepap_core_scheduling_date = date_format( date_create( 'now', timezone_open( $timezone ) ), 'Y-m-d' );
								}
								if ( ! $iepap_core_scheduling_time ) {
									$iepap_core_scheduling_time = date_format( date_create( 'now', timezone_open( $timezone ) ), 'H:i' );
								}
								?>
									<input type="date" name="<?php echo esc_html( $setting_class ); ?>scheduling_date" autocomplete="off" value="<?php echo esc_attr( $iepap_core_scheduling_date ); ?>">
									<input type="time" name="<?php echo esc_html( $setting_class ); ?>scheduling_time" autocomplete="off" value="<?php echo esc_attr( $iepap_core_scheduling_time ); ?>">
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php
		}
		/**
		 * Save Settings
		 */
		public static function iepap_core_update_settings() {

			

			if ( ! isset( $_POST['iepap_core_general_settings'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iepap_core_general_settings'] ) ), 'save_general_settings' ) ) {
				echo esc_html__( 'Sorry, your nonce did not verify.', 'import-export-posts-and-pages' );
				die();
			}

			if ( isset( $_POST['post_settings_checkbox'] ) ) {
				self::iepap_core_update_option( 'iepap_core_post_spreadsheet_setting', 'yes' );

				if ( isset( $_POST['header_fields'] ) ) {
					$_POST['iepap_core_header_list']   = array_map( 'sanitize_text_field', wp_unslash( $_POST['header_fields'] ) );
					$_POST['iepap_core_custom_header'] = isset( $_POST['header_fields_custom'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['header_fields_custom'] ) ) : array_map( 'sanitize_text_field', wp_unslash( $_POST['header_fields'] ) );
				}

				$iepap_core_spreadsheetid = self::iepap_core_create_sheet( map_deep( wp_unslash( $_POST ), 'sanitize_text_field' ) );
				if ( isset( $_POST['iepap_core_header_list'] ) ) {
					$iepap_core_header        = array();
					$iepap_core_header_custom = array();
					$iepap_core_header        = isset( $_POST['iepap_core_header_list'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['iepap_core_header_list'] ) ) : array();
					$iepap_core_header_custom = isset( $_POST['iepap_core_custom_header'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['iepap_core_custom_header'] ) ) : array();

					$iepap_core_my_headers = stripslashes_deep( $iepap_core_header );
					self::iepap_core_update_option( 'iepap_core_sheet_headers_list', $iepap_core_my_headers );
					$iepap_core_mycustom_headers = stripslashes_deep( $iepap_core_header_custom );
					self::iepap_core_update_option( 'iepap_core_sheet_headers_list_custom', $iepap_core_mycustom_headers );
					self::iepap_core_update_option( 'iepap_core_spreadsheet', $iepap_core_spreadsheetid );

					$iepap_core_sheet_names = isset( $_POST['iepap_core_sheets'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['iepap_core_sheets'] ) ) : array();
					$iepap_core_sheets      = array();
					if ( isset( $_POST['iepap_core_customsheets'] ) && ! empty( $_POST['iepap_core_customsheets'] ) ) {
						$iepap_core_defaultnames            = array_merge( $iepap_core_sheet_names, array_map( 'sanitize_text_field', wp_unslash( $_POST['iepap_core_customsheets'] ) ) );
						$iepap_core_sheet_customnames       = isset( $_POST['iepap_core_sheets_custom'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['iepap_core_sheets_custom'] ) ) : array();
						$iepap_core_customsheet_customnames = isset( $_POST['iepap_core_customsheets_custom'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['iepap_core_customsheets_custom'] ) ) : array();
						$iepap_core_editednames             = array_merge( $iepap_core_sheet_customnames, $iepap_core_customsheet_customnames );
						$iepap_core_sheets                  = array_combine( $iepap_core_defaultnames, $iepap_core_editednames );
					} else {
						$iepap_core_defaultnames = $iepap_core_sheet_names;
						$iepap_core_editednames  = isset( $_POST['iepap_core_sheets_custom'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['iepap_core_sheets_custom'] ) ) : $iepap_core_sheet_names;
						$iepap_core_sheets       = array_combine( $iepap_core_defaultnames, $iepap_core_editednames );
					}

					if ( ! $iepap_core_sheets ) {
						$iepap_core_sheets = array();
					}
					self::iepap_core_update_option( 'iepap_core_sheets', $iepap_core_sheets );
				}
				if ( isset( $_POST['import_checkbox'] ) ) {
					self::iepap_core_update_option( 'iepap_core_post_import', 1 );

				} else {

					self::iepap_core_update_option( 'iepap_core_post_import', '' );
				}

				if ( isset( $_POST['insert_checkbox'] ) ) {

					self::iepap_core_update_option( 'iepap_core_post_insert', 1 );

				} else {

					self::iepap_core_update_option( 'iepap_core_post_insert', '' );

				}

				if ( isset( $_POST['update_checkbox'] ) ) {

					self::iepap_core_update_option( 'iepap_core_post_update', 1 );

				} else {

					self::iepap_core_update_option( 'iepap_core_post_update', '' );

				}

				if ( isset( $_POST['delete_checkbox'] ) ) {

					self::iepap_core_update_option( 'iepap_core_post_delete', 1 );

				} else {

					self::iepap_core_update_option( 'iepap_core_post_delete', '' );

				}				
				/*
				 * Update Static Headers
				 */
				if ( isset( $_POST['post_header_fields_static'] ) && is_array( $_POST['post_header_fields_static'] ) ) {
					$iepap_core_post_static_header = array_map( 'sanitize_text_field', wp_unslash( $_POST['post_header_fields_static'] ) );
					self::iepap_core_update_option( 'iepap_core_post_static_header', $iepap_core_post_static_header );
				}
				if ( isset( $_POST['iepap_core_static_post_header_values'] ) && is_array( $_POST['iepap_core_static_post_header_values'] ) ) {
					$iepap_core_static_post_header_values = array_map( 'sanitize_text_field', wp_unslash( $_POST['iepap_core_static_post_header_values'] ) );
					self::iepap_core_update_option( 'iepap_core_static_post_header_values', $iepap_core_static_post_header_values );
				}
			} else {
				self::iepap_core_update_option( 'iepap_core_post_spreadsheet_setting', 'no' );
			}

		}

		/**
		 * Create new sheets in selected spreadsheet for General settings
		 *
		 * @param array $iepap_core_data .
		 * @return string $iepap_core_spreadsheetid
		 */
		public static function iepap_core_create_sheet( $iepap_core_data ) {
			$iepap_core_data = map_deep( $iepap_core_data, 'sanitize_text_field' );

			if ( 'new' === (string) $iepap_core_data['spreadsheetselection'] ) {
				$iepap_core_newsheetname = trim( $iepap_core_data['spreadsheetname'] );

				/*
				*Create new spreadsheet
				*/
				$requestbody             = self::$instance_api->createspreadsheetobject( $iepap_core_newsheetname );
				$iepap_core_response      = self::$instance_api->createspreadsheet( $requestbody );
				$iepap_core_spreadsheetid = $iepap_core_response['spreadsheetId'];
			} else {
				$iepap_core_spreadsheetid = $iepap_core_data['iepap_core_spreadsheet'];
			}
			if ( ! empty( $iepap_core_data['iepap_core_header_list'] ) ) {
				$iepap_core_headers       = stripslashes_deep( $iepap_core_data['iepap_core_header_list'] );
				$iepap_core_header_custom = stripslashes_deep( $iepap_core_data['iepap_core_custom_header'] );
			} else {
				$iepap_core_headers       = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheet_headers_list' ) );
				$iepap_core_header_custom = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheet_headers_list_custom' ) );
			}
			if ( count( $iepap_core_headers ) > 0 ) {
				array_unshift( $iepap_core_headers, 'Post Id' );
				$iepap_core_value = array( $iepap_core_headers );
			}
			if ( count( $iepap_core_header_custom ) > 0 ) {
				array_unshift( $iepap_core_header_custom, 'Post Id' );
				$iepap_core_value_custom = array( $iepap_core_header_custom );
			}

			$iepap_core_remove_sheet   = array();
			$iepap_core_default_sheets = self::$iepap_core_default_sheets;

			if ( isset( $iepap_core_data['iepap_core_customsheets'] ) && ! empty( $iepap_core_data['iepap_core_customsheets'] ) ) {

				$iepap_core_defaultnames        = isset( $iepap_core_data['iepap_core_sheets'] ) ? array_merge( $iepap_core_data['iepap_core_sheets'], $iepap_core_data['iepap_core_customsheets'] ) : stripslashes_deep( $iepap_core_data['iepap_core_customsheets'] );
				$iepap_core_customsheets_custom = isset( $iepap_core_data['iepap_core_customsheets_custom'] ) ? $iepap_core_data['iepap_core_customsheets_custom'] : array();
				$iepap_core_editednames         = isset( $iepap_core_data['iepap_core_sheets_custom'] ) ? array_merge( $iepap_core_data['iepap_core_sheets_custom'], $iepap_core_customsheets_custom ) : stripslashes_deep( $iepap_core_customsheets_custom );

				$iepap_core_sheets = array_combine( $iepap_core_defaultnames, $iepap_core_editednames );

				$iepap_core_default_sheets = $iepap_core_defaultnames;

			} else {
				$iepap_core_defaultnames = isset( $iepap_core_data['iepap_core_sheets'] ) ? stripslashes_deep( $iepap_core_data['iepap_core_sheets'] ) : array();
				$iepap_core_editednames  = isset( $iepap_core_data['iepap_core_sheets_custom'] ) ? stripslashes_deep( $iepap_core_data['iepap_core_sheets_custom'] ) : $iepap_core_defaultnames;
				$iepap_core_sheets       = array_combine( $iepap_core_defaultnames, $iepap_core_editednames );

			}

			$iepap_core_old_sheets = stripslashes_deep( self::iepap_core_option( 'iepap_core_sheets' ) );

			if ( ! $iepap_core_sheets ) {
				$iepap_core_sheets = array();
			}
			if ( ! $iepap_core_old_sheets || ! is_array( $iepap_core_old_sheets ) ) {
				$iepap_core_old_sheets = array();
			}
			$response                 = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
			$iepap_core_existingsheets = self::$instance_api->get_sheet_list( $response );

			if ( 'new' !== (string) $iepap_core_data['iepap_core_spreadsheet'] ) {
				foreach ( $iepap_core_sheets as $sheetkey => $sheetname ) {
					if ( array_key_exists( $sheetkey, $iepap_core_old_sheets ) ) {
						if ( $sheetname !== $iepap_core_old_sheets[ $sheetkey ] ) {
							$iepap_core_sheetid = isset( $iepap_core_existingsheets[ $iepap_core_old_sheets[ $sheetkey ] ] ) ? $iepap_core_existingsheets[ $iepap_core_old_sheets[ $sheetkey ] ] : '';
							if ( $iepap_core_sheetid && $sheetname ) {
								$param                  = array();
								$param['spreadsheetid'] = $iepap_core_spreadsheetid;
								$param['sheetid']       = $iepap_core_sheetid;
								$param['newsheetname']  = trim( $sheetname );
								$iepap_core_response     = self::$instance_api->updatesheetnameobject( $param );
							}
						}
					}
				}
			}
			$response                 = self::$instance_api->get_sheet_listing( $iepap_core_spreadsheetid );
			$iepap_core_existingsheets = self::$instance_api->get_sheet_list( $response );
			$iepap_core_existingsheets = array_flip( $iepap_core_existingsheets );
			$iepap_core_sheetnames     = array();
			$iepap_core_sheet_array    = array();

			$iepap_core_all_sheets = array();
			$iepap_core_all_sheets = array_merge( $iepap_core_sheets, $iepap_core_old_sheets );

			$iepap_core_all_sheets = array_filter( array_unique( $iepap_core_all_sheets ) );

			foreach ( $iepap_core_all_sheets as $all_sheet_key => $all_sheet_val ) {
				$iepap_core_val = is_numeric( $all_sheet_key ) ? $all_sheet_val : $all_sheet_key;
				$old_key_exist = array_key_exists( $iepap_core_val, $iepap_core_old_sheets );
				$new_key_exist = array_key_exists( $iepap_core_val, $iepap_core_sheets );
				if ( true === $new_key_exist ) {
					$iepap_core_sheet_array[] = 1;
					$iepap_core_sheetnames[]  = $iepap_core_sheets[ $iepap_core_val ];
				}
				if ( false === $new_key_exist && true === $old_key_exist ) {
					$iepap_core_remove_sheet[] = $iepap_core_old_sheets[ $iepap_core_val ];
				}
			}

			if ( 'new' !== (string) $iepap_core_data['iepap_core_spreadsheet'] ) {

				$iepap_core_sheetnames_count = count( $iepap_core_sheetnames );
				for ( $i = 0; $i < $iepap_core_sheetnames_count; $i++ ) {
					$sheet = '';
					if ( in_array( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true ) ) {
						$iepap_core_sheet_array[ $i ] = 0;
					} else {
						if ( 1 === (int) $iepap_core_sheet_array[ $i ] && ! in_array( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true ) ) {
							$iepap_core_sheet_array[ $i ] = 1;
						}
					}
				}
			}

			$iepap_core_newsheet = 0;

			$iepap_core_sheet_array_count = count( $iepap_core_sheet_array );
			$iepap_core_inputoption       = 'USER_ENTERED';
			for ( $i = 0; $i < $iepap_core_sheet_array_count; $i++ ) {
				$i                   = (int) $i;
				$iepap_core_sheetname = $iepap_core_sheetnames[ $i ];
				if ( 1 === (int) $iepap_core_sheet_array[ $i ] ) {
					$param                  = array();
					$param['spreadsheetid'] = $iepap_core_spreadsheetid;
					$param['sheetname']     = $iepap_core_sheetname;
					$iepap_core_response     = self::$instance_api->newsheetobject( $param );
					$iepap_core_range        = trim( $iepap_core_sheetname ) . '!A1';
					$iepap_core_params       = array( 'valueInputOption' => $iepap_core_inputoption );
					$iepap_core_requestbody  = self::$instance_api->valuerangeobject( $iepap_core_value_custom );
					$param                  = array();
					$param                  = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $iepap_core_range, $iepap_core_requestbody, $iepap_core_params );
					$iepap_core_response     = self::$instance_api->appendentry( $param );
					$iepap_core_newsheet     = 1;
				}
			}

			if ( 'new' === (string) $iepap_core_data['spreadsheetselection'] ) {
				$param                  = array();
				$param['spreadsheetid'] = $iepap_core_spreadsheetid;
				$iepap_core_response     = self::$instance_api->deletesheetobject( $param );
			}
			if ( 'new' !== (string) $iepap_core_data['iepap_core_spreadsheet'] ) {
				$requestarray         = array();
				$deleterequestarray   = array();
				$iepap_core_old_header = self::iepap_core_option( 'iepap_core_sheet_headers_list' );
				$iepap_core_old_header = is_array( $iepap_core_old_header ) ? $iepap_core_old_header : array();

				array_unshift( $iepap_core_old_header, 'Post Id' );
				if ( $iepap_core_old_header !== $iepap_core_headers ) {
					// Delete deactivate column from sheet.
					$iepap_core_column = array_diff( $iepap_core_old_header, $iepap_core_headers );

					if ( ! empty( $iepap_core_column ) ) {
						$iepap_core_column = array_reverse( $iepap_core_column, true );

						foreach ( $iepap_core_column as $columnindex => $columnval ) {
							unset( $iepap_core_old_header[ $columnindex ] );
							$iepap_core_old_header       = array_values( $iepap_core_old_header );
							$iepap_core_sheetnames_count = count( $iepap_core_sheetnames );
							for ( $i = 0; $i < $iepap_core_sheetnames_count; $i++ ) {
								if ( in_array( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true ) ) {
									$iepap_core_sheetid = array_search( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true );
									if ( $iepap_core_sheetid ) {
										$param                = array();
										$startindex           = $columnindex;
										$endindex             = $columnindex + 1;
										$param                = self::$instance_api->prepare_param( $iepap_core_sheetid, $startindex, $endindex );
										$deleterequestarray[] = self::$instance_api->deleteDimensionrequests( $param );
									}
								}
							}
						}
					}
					try {
						if ( ! empty( $deleterequestarray ) ) {
							$param                  = array();
							$param['spreadsheetid'] = $iepap_core_spreadsheetid;
							$param['requestarray']  = $deleterequestarray;
							$iepap_core_response     = self::$instance_api->updatebachrequests( $param );
						}
					} catch ( Exception $e ) {
						echo esc_html( 'Message: ' . $e->getMessage() );
					}
				}
				if ( $iepap_core_old_header !== $iepap_core_headers ) {
					foreach ( $iepap_core_headers as $key => $hname ) {
						if ( 'Post Id' === (string) $hname ) {
							continue;
						}
						$iepap_core_startindex = array_search( $hname, $iepap_core_old_header, true );

						if ( false !== $iepap_core_startindex && ( isset( $iepap_core_old_header[ $key ] ) && $iepap_core_old_header[ $key ] !== $hname ) ) {
							unset( $iepap_core_old_header[ $iepap_core_startindex ] );
							$iepap_core_old_header       = array_merge( array_slice( $iepap_core_old_header, 0, $key ), array( 0 => $hname ), array_slice( $iepap_core_old_header, $key, count( $iepap_core_old_header ) - $key ) );
							$iepap_core_endindex         = $iepap_core_startindex + 1;
							$iepap_core_destindex        = $key;
							$iepap_core_sheetnames_count = count( $iepap_core_sheetnames );
							for ( $i = 0; $i < $iepap_core_sheetnames_count; $i++ ) {
								if ( in_array( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true ) ) {
									$iepap_core_sheetid = array_search( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true );
									if ( $iepap_core_sheetid ) {
										$param              = array();
										$param              = self::$instance_api->prepare_param( $iepap_core_sheetid, $iepap_core_startindex, $iepap_core_endindex );
										$param['destindex'] = $iepap_core_destindex;
										$requestarray[]     = self::$instance_api->moveDimensionrequests( $param );
									}
								}
							}
						} elseif ( false === (bool) $iepap_core_startindex ) {
							$iepap_core_old_header       = array_merge( array_slice( $iepap_core_old_header, 0, $key ), array( 0 => $hname ), array_slice( $iepap_core_old_header, $key, count( $iepap_core_old_header ) - $key ) );
							$iepap_core_sheetnames_count = count( $iepap_core_sheetnames );
							for ( $i = 0; $i < $iepap_core_sheetnames_count; $i++ ) {
								if ( in_array( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true ) ) {
									$iepap_core_sheetid = array_search( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true );
									if ( $iepap_core_sheetid ) {
										$param                = array();
										$iepap_core_startindex = $key;
										$iepap_core_endindex   = $key + 1;
										$param                = self::$instance_api->prepare_param( $iepap_core_sheetid, $iepap_core_startindex, $iepap_core_endindex );
										$requestarray[]       = self::$instance_api->insertdimensionrequests( $param );
									}
								}
							}
						}
					}
					if ( ! empty( $requestarray ) ) {
						$param                  = array();
						$param['spreadsheetid'] = $iepap_core_spreadsheetid;
						$param['requestarray']  = $requestarray;
						$iepap_core_response     = self::$instance_api->updatebachrequests( $param );
					}
				}
			}
			$iepap_core_sheetnames_count = count( $iepap_core_sheetnames );
			for ( $i = 0; $i < $iepap_core_sheetnames_count; $i++ ) {
				if ( in_array( $iepap_core_sheetnames[ $i ], $iepap_core_existingsheets, true ) && 0 === (int) $iepap_core_sheet_array[ $i ] ) {
					$iepap_core_range       = trim( $iepap_core_sheetnames[ $i ] ) . '!A1';
					$iepap_core_requestbody = self::$instance_api->valuerangeobject( $iepap_core_value_custom );
					$iepap_core_params      = array( 'valueInputOption' => $iepap_core_inputoption );
					$param                 = self::$instance_api->setparamater( $iepap_core_spreadsheetid, $iepap_core_range, $iepap_core_requestbody, $iepap_core_params );
					$iepap_core_response    = self::$instance_api->updateentry( $param );
				}
			}
			if ( ! empty( $iepap_core_remove_sheet ) ) {
				foreach ( $iepap_core_remove_sheet as $key => $name ) {
					if ( ! in_array( $name, $iepap_core_existingsheets, true ) ) {
						unset( $iepap_core_remove_sheet[ $key ] );
					}
				}
				$iepap_core_remove_sheet = array_values( $iepap_core_remove_sheet );
			}
			if ( ! empty( $iepap_core_remove_sheet ) && 'new' !== (string) $iepap_core_data['iepap_core_spreadsheet'] ) {
				self::iepap_core_delete_sheet( $iepap_core_spreadsheetid, $iepap_core_remove_sheet, $iepap_core_existingsheets );
			}

			$freeze_header = self::iepap_core_option( 'iepap_core_freeze_header' );
			if ( $freeze_header ) {
				$iepap_core_data['freeze_header'] = $freeze_header;
			}
			if ( isset( $iepap_core_data['freeze_header'] ) ) {
				$iepap_core_freeze = 1;
			} else {
				$iepap_core_freeze = 0;
			}
			$iepap_core_freeze_header = 1;
			if ( ( $iepap_core_freeze && 1 === (int) $freeze_header ) || ( ! $iepap_core_freeze && 1 !== (int) $freeze_header ) ) {
				$iepap_core_freeze_header = 0;
			}
			if ( 'new' === (string) $iepap_core_data['iepap_core_spreadsheet'] || $iepap_core_newsheet ) {
				$iepap_core_freeze_header = 1;
			}
			if ( $iepap_core_freeze_header ) {
				self::iepap_core_freeze_header( $iepap_core_spreadsheetid, $iepap_core_freeze, $iepap_core_freeze_header, $iepap_core_editednames );
			}
			return $iepap_core_spreadsheetid;
		}
		/**
		 * Return trimed string value.
		 * 
		 * @param mix $item item value.
		 */
		public static function iepap_core_trim_and_implode_recursive( $item ) {
			if ( is_string( $item ) ) {
		        return trim( $item );
		    } elseif ( is_array( $item ) ) {
		        // Recursively clean every item inside.
		        $item = array_map( 'IEPAP_CORE_Setting::iepap_core_trim_and_implode_recursive', $item );
		        // After cleaning, implode them.
		        return implode( ',', $item );
		    }
		    return $item;
		}
		/**
		 * Get image id from url.
		 * 
		 * @param string $url image url.
		 */
		public static function iepap_core_upload_image_from_url( $url, $post_id = 0  ) {
		    if ( empty( $url ) ) {
		        return;
		    }
		    // Check if it's a Google Drive link.
			if ( strpos( $url, 'drive.google.com' ) !== false ) {
				preg_match( '/(?:\/d\/|id=)([a-zA-Z0-9_-]+)/', $url, $matches );
				if ( ! empty( $matches[1] ) ) {
					$file_id   = $matches[1];
					$drive_url = "https://drive.google.com/uc?export=download&id={$file_id}";
					$tmp = download_url( $drive_url );
					if ( is_wp_error( $tmp ) ) {
						return;
					}
					$filename = 'google-drive-image.jpg'; // fallback.
					$headers = get_headers( $drive_url, 1 );
					if ( isset( $headers['Content-Disposition'] ) ) {
						$disposition = $headers['Content-Disposition'];
						if ( preg_match( '/filename="([^"]+)"/', $disposition, $matches ) ) {
							$filename = sanitize_file_name( $matches[1] );
						}
					}
					$file_array = array(
						'name'     => $filename,
						'tmp_name' => $tmp,
					);
					
					$id = media_handle_sideload( $file_array, $post_id );
					
					if ( is_wp_error( $id ) ) {
						wp_delete_file( $tmp );
						return 0;
					}
					// Save attachment source for future reference.
					self::iepap_core_store_attachment_source( $id, $url );
					return $id;
				}
			}

		    // Download file to temp location.
		    $tmp = download_url( $url );

		    if ( is_wp_error( $tmp ) ) {
		        return $tmp;
		    }

		    // Get file name and type from URL.
		    $file_array         = array();
		    $file_array['name'] = basename( parse_url( $url, PHP_URL_PATH ) ); // phpcs:ignore
		    $file_array['tmp_name'] = $tmp;

		    // Check file type and extension.
		    $file_info = wp_check_filetype( $file_array['name'] );
		    if ( ! $file_info['ext'] ) {
		        wp_delete_file( $file_array['tmp_name'] );
		        return 0;
		    }

		    // Upload into Media Library.
		    $id = media_handle_sideload( $file_array, $post_id );

		    // Cleanup if error.
		    if ( is_wp_error( $id ) ) {
		        wp_delete_file( $file_array['tmp_name'] );
		        return $id;
		    }
		    return $id;
		}

		/**
		 * Attachment source meta keys, including the legacy key for lookups.
		 *
		 * @return array
		 */
		public static function iepap_core_get_attachment_source_meta_keys() {
			return array(
				'_iepap_core_attachment_source',
				'_' . 'wpss' . '_core_attachment_source',
			);
		}

		/**
		 * Store the original source URL for an attachment.
		 *
		 * @param int    $attachment_id Attachment ID.
		 * @param string $source_url Original source URL.
		 * @return void
		 */
		public static function iepap_core_store_attachment_source( $attachment_id, $source_url ) {
			if ( ! $attachment_id || empty( $source_url ) ) {
				return;
			}

			update_post_meta( $attachment_id, '_iepap_core_attachment_source', esc_url_raw( $source_url ) );
		}

		/**
		 * Set an uploaded image as an attachment for a post.
		 *
		 * @param int   $attachment_id Attachment ID.
		 * @param int   $post_id       Post ID (e.g., product, post, etc.).
		 * @param array $data          Optional. Extra data like alt text.
		 * @return int|\WP_Error       Attachment ID or error.
		 */
		public static function iepap_core_set_uploaded_image_as_attachment( $attachment_id, $post_id, $data = array() ) {
		    $attachment = get_post( $attachment_id );

		    if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
		        return new WP_Error( 'invalid_attachment', __( 'Invalid attachment.', 'import-export-posts-and-pages' ) );
		    }

		    // Set parent post if not already.
		    if ( empty( $attachment->post_parent ) || (int) $attachment->post_parent !== (int) $post_id ) {
		        wp_update_post(
		            array(
		                'ID'          => $attachment_id,
		                'post_parent' => (int) $post_id,
		            )
		        );
		    }

		    // Update alt text if provided.
		    if ( ! empty( $data['alt_text'] ) ) {
		        update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $data['alt_text'] ) );
		    }

		    return $attachment_id;
		}
		/**
		 * Parse categories field
		 *
		 * @param array $value category value array.
		 * @param int   $post_id id of post to being processed.
		 */
		public static function iepap_core_parse_categories_field( $value, $post_id = 0 ) {
			if ( empty( $value ) ) {
				return array();
			}
			$row_terms           = $value;
			$categories          = array();
			$iepap_core_allcategories = array();
			foreach ( $row_terms as $row_term ) {
				$parent = null;
				$_terms = array_map( 'trim', explode( '>', $row_term ) );
				$total  = count( $_terms );
				foreach ( $_terms as $index => $_term ) {
					// Check if category exists. Parent must be empty string or null if doesn't exists.
					$term = term_exists( $_term, 'category', $parent );
					if ( is_array( $term ) ) {
						$term_id = $term['term_id'];
					} else {
						$term = wp_insert_term( $_term, 'category', array( 'parent' => intval( $parent ) ) );
						if ( is_wp_error( $term ) ) {
							break; // We cannot continue if the term cannot be inserted.
						}
						$term_id = $term['term_id'];						
					}
					$term_id = intval($term_id);
					// Only requires assign the last category.
					if ( ( 1 + $index ) === $total ) {
						$categories[] = $term_id;
					} else {
						// Store parent to be able to insert or query categories based in parent ID.
						$parent = $term_id;
					}
				}
			}
			return $categories;
		}
	}
	IEPAP_CORE_Setting::init();
	endif;
