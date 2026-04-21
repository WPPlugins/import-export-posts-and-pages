<?php
/**
 * Plugin Name: Import Export Posts and Pages
 * Plugin URI: https://www.wpsyncsheets.com/wpsyncsheets-for-core/
 * Description: Sync your WordPress posts and pages with a single Google Spreadsheet.
 * Author: Creative Werk Designs
 * Author URI: https://www.creativewerkdesigns.com/
 * Text Domain: import-export-posts-and-pages
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Version: 1.0.0
 * 
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 * @author      Creative Werk Designs
 * @category    Plugin
 * @copyright   Copyright (c) 2021 Creative Werk Designs
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}
require_once trailingslashit(dirname(__FILE__)) . 'includes/class-iepap-core-dependencies.php';

$iepap_core_is_active = get_option( 'iepap_active_core', null );
if ( null === $iepap_core_is_active ) {
	$iepap_core_is_active = get_option( 'active_' . 'wpsync' . 'sheets_core', false );
}

if ( ! $iepap_core_is_active && ! IEPAP_CORE_Dependencies::iepap_core_is_plugin_active( 'wpsyncsheets-for-core/wpsyncsheets-for-core.php' ) ) {
	define('IEPAP_CORE_VERSION', '1.0.0');
	define('IEPAP_CORE_URL', plugin_dir_url(__FILE__));
	define('IEPAP_CORE_DIR', plugin_dir_path(__FILE__));
	define('IEPAP_CORE_PLUGIN_SECURITY', 1);
	define('IEPAP_CORE_PLUGIN_ID', '');
	define('IEPAP_CORE_PLUGIN_ITEM_ID', '');
	define('IEPAP_CORE_STORE_URL', 'https://www.wpsyncsheets.com/');
	define('IEPAP_CORE_PLUGIN_NAME', 'Import Export Posts and Pages');
	define('IEPAP_CORE_PLUGIN_PATH', untrailingslashit(plugin_dir_path(__FILE__)));
	define('IEPAP_CORE_DIRECTORY', dirname(plugin_basename(__FILE__)));
	define('IEPAP_CORE_PLUGIN_SLUG', IEPAP_CORE_DIRECTORY . '/' . basename(__FILE__));
	define('IEPAP_CORE_BASE_FILE', __FILE__);
	define('IEPAP_CORE_ROOT', dirname(__FILE__));
	define('IEPAP_CORE_DOCS_LINK', 'https://docs.wpsyncsheets.com/wpss-core-introduction/');
	define('IEPAP_CORE_DOC_SHEET_SETTING_URL', 'https://docs.wpsyncsheets.com/wpss-core-google-sheets-api-settings/');
	define('IEPAP_CORE_SUPPORT_URL', 'https://www.wpsyncsheets.com/support-tickets/');
	define('IEPAP_CORE_PLUGIN_SETTING_URL', 'https://docs.wpsyncsheets.com/wpss-core-plugin-settings/');
	define('IEPAP_CORE_DOC_MENU_URL', 'https://docs.wpsyncsheets.com');
	define('IEPAP_CORE_SUPPORT_MENU_URL', 'https://www.wpsyncsheets.com/support-tickets/');
	define('IEPAP_CORE_PRO_VERSION_URL', 'https://www.wpsyncsheets.com/wpsyncsheets-for-core');
	define('IEPAP_CORE_PRO_VERSION_BUY_URL', 'https://www.wpsyncsheets.com/wpsyncsheets-for-core/?utm_source=liteplugin&utm_medium=admindescription&utm_campaign=wpsyncsheets_lite_for_core');


	// Add methods .
	add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'iepap_core_add_action_links');
	/**
	 * Add Settings Link.
	 *
	 * @param array $links Links array.
	 */
	function iepap_core_add_action_links($links)
	{
		$mylinks = array(
			'<a href="' . admin_url('admin.php?page=wpsyncsheets-for-core') . '">Settings</a>',
			'<a style="font-weight:bold; color: #0040ff;" target="_blank" href="' . IEPAP_CORE_PRO_VERSION_BUY_URL . '">Upgrade to Pro</a>',
		);
		return array_merge($links, $mylinks);
	}
	require_once dirname(__FILE__) . '/src/class-wpsyncsheetscore.php';

	/**
	 * The function which returns the one iepap_core instance.
	 *
	 * @since 1.0.0
	 */
	function iepap_core()
	{
		return WPSyncSheetsCore\WPSyncSheetsCore::instance();
	}
	class_alias('WPSyncSheetsCore\WPSyncSheetsCore', 'WPSyncSheetsCore');

	iepap_core();
}
