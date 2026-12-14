<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
/**
 * Class IEPAP_CORE_Include_Action.
 */
class IEPAP_CORE_Include_Action {
	/**
	 * Include compatibility files.
	 */
	public function iepap_core_include_compatibility_files() {
		// The compatibility files only need to be loaded once per request.
		static $iepap_core_included = false;
		if ( $iepap_core_included ) {
			return;
		}
		$iepap_core_included = true;
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/posts/class-iepap-core-utils.php';
		foreach ( (array) glob( IEPAP_CORE_PLUGIN_PATH . '/includes/posts/compatibility/*.php' ) as $filename ) {
			include_once $filename;
		}
	}
	/**
	 * Include User compatibility files.
	 */
	public function iepap_include_user_compatibility_files() {
		// The compatibility files only need to be loaded once per request.
		static $iepap_user_included = false;
		if ( $iepap_user_included ) {
			return;
		}
		$iepap_user_included = true;
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/user/class-iepap-user-utils.php';
		foreach ( (array) glob( IEPAP_CORE_PLUGIN_PATH . '/includes/user/compatibility/*.php' ) as $filename ) {
			include_once $filename;
		}
	}
	/**
	 * Include post hooks.
	 */
	public function iepap_core_include_post_hook() {
		add_action( 'save_post', 'IEPAP_CORE_Setting::iepap_core_save_edit_post', 9999, 3 );
		add_action( 'wp_trash_post', 'IEPAP_CORE_Setting::iepap_core_wcgs_trash', 10 );
		add_action( 'before_delete_post', 'IEPAP_CORE_Setting::iepap_core_delete_post', 10, 1 );
	}


	/**
	 * Include post ajax hooks.
	 */
	public function iepap_core_include_post_ajax_hook() {
		add_action( 'wp_ajax_iepap_core_check_existing_sheet', 'IEPAP_CORE_Setting::iepap_core_check_existing_sheet' );
		add_action( 'wp_ajax_iepap_core_get_posts_count', 'IEPAP_CORE_Setting::iepap_core_get_posts_count' );
		add_action( 'wp_ajax_iepap_core_sync_sheetswise', 'IEPAP_CORE_Setting::iepap_core_sync_sheetswise' );
		add_action( 'wp_ajax_iepap_core_clear_all_sheet', 'IEPAP_CORE_Setting::iepap_core_clear_all_sheet' );
	}
	/**
	 * Include Post import ajax hooks.
	 */
	public function iepap_core_include_post_import_ajax_hook() {
		add_action( 'wp_ajax_iepap_core_get_posts_import_count', 'IEPAP_CORE_Post_Import::iepap_core_get_posts_import_count' );
		add_action( 'wp_ajax_iepap_core_post_import', 'IEPAP_CORE_Post_Import::iepap_core_post_import' );
	}
	/**
	 * Include Plugin hooks.
	 */
	public function iepap_core_include_plugin_hook() {
		add_action( 'admin_menu', 'IEPAP_Core_Plugin_Settings::iepap_core_menu_page', 20 );
		add_action( 'admin_enqueue_scripts', 'IEPAP_Core_Plugin_Settings::iepap_core_load_wp_admin_style', 30 );
		add_action( 'admin_enqueue_scripts', 'IEPAP_Core_Plugin_Settings::iepap_core_enqueue_pro_popup', 30 );
		add_filter( 'plugin_row_meta', 'IEPAP_Core_Plugin_Settings::iepap_core_plugin_row_meta', 10, 2 );
		add_action( 'wp_ajax_iepap_core_reset_settings', 'IEPAP_Core_Plugin_Settings::iepap_core_reset_settings' );
		register_activation_hook( IEPAP_CORE_BASE_FILE, 'IEPAP_Core_Plugin_Settings::iepap_core_activation' );
		register_deactivation_hook( IEPAP_CORE_BASE_FILE, 'IEPAP_Core_Plugin_Settings::iepap_core_deactivation' );
	}
}
