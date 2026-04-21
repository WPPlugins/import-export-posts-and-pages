<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

/**
 * IEPAP_CORE Dependency Checker
 */
class IEPAP_CORE_Dependencies {
	/**
	 * Active plugins
	 *
	 * @var $active_plugins
	 */
	private static $active_plugins;
	/**
	 * Initialization
	 */
	public static function init() {
		if ( is_multisite() ) {
		    // Get both network-wide and site-specific plugins
		    $network_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );
		    $site_plugins    = (array) get_option( 'active_plugins', array() );

		    // Network plugins array keys are plugin file paths, values are timestamps
		    $network_plugins = array_keys( $network_plugins );

		    // Merge and deduplicate
		    self::$active_plugins = array_unique( array_merge( $network_plugins, $site_plugins ) );

		} else {
		    self::$active_plugins = (array) get_option( 'active_plugins', array() );
		}
	}
	/**
	 * Get the active plugin basenames for the current site.
	 *
	 * @return array
	 */
	private static function iepap_core_get_active_plugins() {
		if ( null === self::$active_plugins ) {
			self::init();
		}

		return (array) self::$active_plugins;
	}
	/**
	 * Check whether a plugin is active.
	 *
	 * @param string $plugin_name Plugin basename.
	 * @return bool
	 */
	public static function iepap_core_is_plugin_active( $plugin_name ) {
		if ( ! $plugin_name ) {
			return false;
		}

		return in_array( $plugin_name, self::iepap_core_get_active_plugins(), true );
	}
	/**
	 * Check woocommerce exist
	 *
	 * @return Boolean
	 */
	public static function iepap_core_plugin_active_check($plugin_name) {
		return self::iepap_core_is_plugin_active( $plugin_name );
	}
	/**
	 * Check if woocommerce active
	 *
	 * @return Boolean
	 */
	public static function iepap_core_is_woocommerce_active() {
		$plugin_name = 'woocommerce/woocommerce.php';
		return self::iepap_core_plugin_active_check($plugin_name);
	}
}
