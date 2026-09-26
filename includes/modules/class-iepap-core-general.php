<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
if ( ! class_exists( 'IEPAP_CORE_General' ) ) :
	/**
	 * Class IEPAP_CORE_General.
	 */
	class IEPAP_CORE_General extends IEPAP_CORE_Setting {
		/**
		 * Initialization
		 */
		public function __construct() {
		}
		/**
		 * Save Settings of General settings tab.
		 */
		public static function iepap_core_update_general_settings() {
			if ( ! isset( $_POST['iepap_core_general_settings'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iepap_core_general_settings'] ) ), 'save_general_settings' ) ) {
				echo esc_html__( 'Security check failed. Please reload the page and try again.', 'import-export-posts-and-pages' );
				die();
			}
			if ( isset( $_POST['freeze_header'] ) ) {
				$iepap_core_freeze = 1;
				parent::iepap_core_update_option( 'iepap_core_freeze_header', 1 );
			} else {
				$iepap_core_freeze = 0;
				parent::iepap_core_update_option( 'iepap_core_freeze_header', 0 );
			}
			$iepap_core_freeze_header = 1;
			$iepap_core_settings          = array(
				'iepap_core_post_spreadsheet_setting' => array(
					'spreadsheet' => 'iepap_core_spreadsheet',
					'settings'    => 'iepap_core_post_override',
					'sheetname'   => 'iepap_core_sheets',
				),
				'iepap_user_spreadsheet_setting'      => array(
					'spreadsheet' => 'iepap_user_spreadsheet_id',
					'settings'    => 'iepap_user_override',
					'sheetname'   => 'All Users',
				),
			);
			$iepap_core_spreadsheets_list = self::$instance_api->get_spreadsheet_listing();
			if ( ! is_array( $iepap_core_spreadsheets_list ) ) {
				$iepap_core_spreadsheets_list = array();
			}
			foreach ( $iepap_core_settings as $key => $values ) {
				$is_active = parent::iepap_core_option( $key );
				$settings  = $values['settings'];
				if ( 'iepap_core_post_spreadsheet_setting' === (string) $key ) {
					$is_active = parent::iepap_core_check_post_spreadsheet_setting();
				}
				$iepap_core_spreadsheetid = parent::iepap_core_option( $values['spreadsheet'] );
				if ( 'yes' !== (string) $is_active || 'yes' === (string) $settings || '' === (string) $iepap_core_spreadsheetid || 'new' === $iepap_core_spreadsheetid || ! array_key_exists( $iepap_core_spreadsheetid, $iepap_core_spreadsheets_list ) ) {
					continue;
				}
				$sheetname = $values['sheetname'];
				if ( 'iepap_core_sheets' === (string) $sheetname ) {
					$iepap_core_sheets = array_filter( (array) parent::iepap_core_option( $sheetname ) );
					if ( 'iepap_core_sheets' === (string) $sheetname && ! $iepap_core_sheets ) {
						// Lite has no custom sheet preparation: fall back to the default sheet names (Posts, Pages).
						$iepap_core_sheets = parent::$iepap_core_default_sheets;
					}
				} else {
					$iepap_core_sheets = array( $sheetname );
				}
				$iepap_core_order_spreadsheet = parent::iepap_core_freeze_header( $iepap_core_spreadsheetid, $iepap_core_freeze, $iepap_core_freeze_header, $iepap_core_sheets );
			}
		}
	}
	new IEPAP_CORE_General();
endif;
