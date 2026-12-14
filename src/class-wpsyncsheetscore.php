<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

namespace WPSyncSheetsCore;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

/**
 * Main WPSyncSheetsCore class.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */
final class WPSyncSheetsCore
{
	/**
	 * Instance of this class.
	 *
	 * @since 1.0.0
	 *
	 * @var \WPSyncSheetsCore\WPSyncSheetsCore
	 */
	private static $instance;
	/**
	 * Plugin version for enqueueing, etc.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	public $version = '';
	/**
	 * Main WPSyncSheetsCore Instance.
	 * Only one instance of WPSyncSheetsCore exists in memory at any one time.
	 * Also prevent the need to define globals all over the place.
	 *
	 * @since 1.0.0
	 *
	 * @return WPSyncSheetsCore
	 */
	public static function instance()
	{
		if (null === self::$instance || !self::$instance instanceof self) {
			self::$instance = new self();
			self::$instance->constants();
			self::$instance->includes();
		}
		return self::$instance;
	}

	/**
	 * Setup plugin constants.
	 * All the path/URL related constants are defined in main plugin file.
	 *
	 * @since 1.0.0
	 */
	private function constants()
	{
		$this->version = IEPAP_CORE_VERSION;
	}
	/**
	 * Include files.
	 *
	 * @since 1.0.0
	 */
	private function includes()
	{
		// Global Includes.
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/class-iepap-core-include-action.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/class-iepap-core-google-api.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/class-iepap-core-google-api-functions.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/class-iepap-core-sheet-picker.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/class-iepap-core-setting.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/class-iepap-core-plugin-settings.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/class-iepap-core-notification.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/feedback/class-iepap-core-usersfeedback.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/setup-wizard/class-iepap-core-setup-wizard.php';
		require_once IEPAP_CORE_PLUGIN_PATH . '/includes/class-iepap-core-live-preview.php';
		$this->iepap_include_module_files();
		$this->iepap_core_include_import_files();
	}
	/**
	 * Include Module files.
	 *
	 * @since 1.0.0
	 */
	private function iepap_include_module_files()
	{
		foreach (glob(IEPAP_CORE_PLUGIN_PATH . '/includes/modules/*.php') as $filename) {
			include $filename;
		}

	}
	/**
	 * Include import files.
	 */
	private function iepap_core_include_import_files()
	{
		foreach (glob(IEPAP_CORE_PLUGIN_PATH . '/includes/posts/import/*.php') as $filename) {
			include $filename;
		}
	}
}
