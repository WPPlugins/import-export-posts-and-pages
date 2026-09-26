<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * IEPAP_CORE_Google_API class.
 *
 * @file class-wpssl-core-google-api.php
 * @package wpsyncsheets-import-export-posts-and-pages
 */
abstract class IEPAP_CORE_Google_API {
	/**
	 * Map a renamed option key back to its legacy storage key.
	 *
	 * @param string $key Option key.
	 * @return string
	 */
	private static function iepap_core_get_legacy_option_key( $key = '' ) {
		if ( 'iepap_active_core' === $key ) {
			return 'active_' . 'wpsync' . 'sheets_core';
		}

		if ( 'iepap_active_core_lite' === $key ) {
			return 'active_' . 'wpsync' . 'sheets_core_lite';
		}

		if ( 0 === strpos( $key, 'iepap_core_' ) ) {
			return 'wpss' . '_core_' . substr( $key, 11 );
		}

		if ( 0 === strpos( $key, 'iepap_' ) ) {
			return 'wpss' . '_' . substr( $key, 6 );
		}

		return '';
	}

	/**
	 * Get meta vlaue.
	 *
	 * @param object $key plugin meta key.
	 * @param string $type boolean value.
	 */
	public static function iepap_core_option( $key = '', $type = '' ) {
		$value = get_option( $key, null );
		// An existing option always wins, even when it is intentionally empty.
		if ( null !== $value ) {
			return $value;
		}

		$legacy_key = self::iepap_core_get_legacy_option_key( $key );
		if ( ! empty( $legacy_key ) ) {
			$legacy_value = get_option( $legacy_key, null );
			if ( null !== $legacy_value ) {
				// One-time migration of the legacy value to the new key.
				update_option( $key, $legacy_value );
				// Keep "active_*" flags, they may belong to another WPSyncSheets plugin.
				if ( 0 !== strpos( $legacy_key, 'active_' ) ) {
					delete_option( $legacy_key );
				}
				return $legacy_value;
			}
		}

		return $type;
	}

	/**
	 * Update meta value.
	 *
	 * @param object $key plugin meta key.
	 * @param string $value plugin meta value.
	 */
	public static function iepap_core_update_option( $key = '', $value = '' ) {
		update_option( $key, $value );
	}

	/**
	 * Retrieve the list of sheets from the Google Spreadsheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param string $spreadsheetid Spreadsheet id.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function get_sheets( $service, $spreadsheetid ) {
		return $service->spreadsheets->get( $spreadsheetid );
	}

	/**
	 * Create New Spreadsheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param object $requestbody Google_Service_Sheets_Spreadsheet object.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function create_spreadsheet( $service, $requestbody ) {
		return $service->spreadsheets->create( $requestbody );
	}

	/**
	 * Append new entry to google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,range,requestbody,params.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function append_entry( $service, $param ) {
		return $service->spreadsheets_values->append( $param['spreadsheetid'], $param['range'], $param['requestbody'], $param['params'] );
	}

	/**
	 * Update entry to google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,range,requestbody,params.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function update_entry( $service, $param ) {
		return $service->spreadsheets_values->update( $param['spreadsheetid'], $param['range'], $param['requestbody'], $param['params'] );
	}


	/**
	 * Update entry to google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,requestbody.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function batchupdate( $service, $param ) {
		return $service->spreadsheets->batchUpdate( $param['spreadsheetid'], $param['requestbody'] );
	}

	/**
	 * Get rows from google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,sheetname.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function get_values( $service, $param ) {
		return $service->spreadsheets_values->get( $param['spreadsheetid'], $param['sheetname'] );
	}

	/**
	 * Clear google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,sheetname.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function clearsheet( $service, $param ) {
		return $service->spreadsheets_values->clear( $param['spreadsheetid'], $param['sheetname'], $param['requestbody'] );
	}

	/**
	 * Get Values from multiple sheets.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param Spreadsheetid, Ranges.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function batchget( $service, $param ) {
		return $service->spreadsheets_values->batchGet( $param['spreadsheetid'], $param['ranges'] );
	}
	/**
	 * Update entry to google sheet.
	 *
	 * @param object $service Google_Service_Sheets.
	 * @param array  $param spreadsheetid,requestbody.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function batchupdatevalues( $service, $param ) {
		return $service->spreadsheets_values->batchUpdate( $param['spreadsheetid'], $param['requestbody'] );
	}
}
