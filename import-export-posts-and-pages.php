<?php
/**
 * Plugin Name: Import Export Posts and Pages
 * Plugin URI: https://www.wpsyncsheets.com/wpsyncsheets-for-core/
 * Description: Sync your WordPress posts and pages with a single Google Spreadsheet.
 * Author: Creative Werk Designs
 * Author URI: https://www.creativewerkdesigns.com/
 * Text Domain: import-export-posts-and-pages
 * Domain Path: /languages
 * Requires at least: 5.3
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Version: 1.1.2
 * 
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 * @author      Creative Werk Designs
 * @category    Plugin
 * @copyright   Copyright (c) 2026 Creative Werk Designs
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
	define('IEPAP_CORE_VERSION', '1.1.2');

	// Central Google OAuth Server endpoints
	if ( ! defined( 'WPS_CENTRAL_OAUTH_URL' ) ) {
		define( 'WPS_CENTRAL_OAUTH_URL', 'https://api.wpsyncsheets.com/server-relay/oauth.php' );
	}
	if ( ! defined( 'WPS_CENTRAL_OAUTH_CALLBACK' ) ) {
		define( 'WPS_CENTRAL_OAUTH_CALLBACK', 'https://api.wpsyncsheets.com/server-relay/callback.php' );
	}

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
	define('IEPAP_CORE_DOCS_LINK', 'https://docs.wpsyncsheets.com/wpss-core-plugin-features/');
	define('IEPAP_CORE_DOC_SHEET_SETTING_URL', 'https://docs.wpsyncsheets.com/wpss-core-google-sheets-api-settings/');
	define('IEPAP_CORE_SUPPORT_URL', 'https://www.wpsyncsheets.com/support-tickets/');
	define('IEPAP_CORE_PLUGIN_SETTING_URL', 'https://docs.wpsyncsheets.com/wpss-core-plugin-settings/');
	define('IEPAP_CORE_DOC_MENU_URL', 'https://docs.wpsyncsheets.com');
	define('IEPAP_CORE_SUPPORT_MENU_URL', 'https://www.wpsyncsheets.com/support-tickets/');
	define('IEPAP_CORE_PRO_VERSION_URL', 'https://www.wpsyncsheets.com/wpsyncsheets-for-core');
	// Where the Pro popup's "Buy Pro" goes.
	define('IEPAP_CORE_PRO_PRICING_URL', 'https://www.wpsyncsheets.com/wpsyncsheets-for-core/#pricing_section');
	define('IEPAP_CORE_PRO_VERSION_BUY_URL', 'https://www.wpsyncsheets.com/wpsyncsheets-for-core/?utm_source=liteplugin&utm_medium=admindescription&utm_campaign=wpsyncsheets_lite_for_core');


	/**
	 * Set transient to trigger setup wizard redirect on activation for fresh installs only
	 */
	function iepap_core_setup_wizard_activation() {
		if ( ! class_exists( 'IEPAP_CORE_Setup_Wizard_State' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'setup-wizard/class-iepap-core-setup-wizard-state.php';
		}

		if ( class_exists( 'IEPAP_CORE_Setup_Wizard_State' ) ) {
			if ( IEPAP_CORE_Setup_Wizard_State::has_existing_setup() ) {
				IEPAP_CORE_Setup_Wizard_State::mark_completed();
				delete_transient( 'iepap_core_setup_wizard_redirect' );
				return;
			}

			IEPAP_CORE_Setup_Wizard_State::reset();
		}

		set_transient( 'iepap_core_setup_wizard_redirect', true, 60 );
	}
	register_activation_hook( __FILE__, 'iepap_core_setup_wizard_activation' );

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
			'<a href="' . esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-core' ) ) . '">' . esc_html__( 'Settings', 'import-export-posts-and-pages' ) . '</a>',
			'<a style="font-weight:bold; color: #0040ff;" target="_blank" href="' . esc_url( IEPAP_CORE_PRO_VERSION_BUY_URL ) . '">' . esc_html__( 'Upgrade to Pro', 'import-export-posts-and-pages' ) . '</a>',
		);
		return array_merge( $links, $mylinks );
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
} elseif ( $iepap_core_is_active && ! IEPAP_CORE_Dependencies::iepap_core_is_plugin_active( 'wpsyncsheets-for-core/wpsyncsheets-for-core.php' ) ) {
	/**
	 * Explain why the plugin is inactive when WPSyncSheets For Core was detected but is no longer active.
	 */
	function iepap_core_inactive_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p><?php esc_html_e( 'Import Export Posts and Pages is inactive because WPSyncSheets For Core was detected. If you removed WPSyncSheets For Core, deactivate and reactivate this plugin.', 'import-export-posts-and-pages' ); ?></p>
		</div>
		<?php
	}
	add_action( 'admin_notices', 'iepap_core_inactive_notice' );

	/**
	 * On reactivation, clear the stale "WPSyncSheets For Core active" flag left behind when that plugin was removed without being deactivated.
	 */
	function iepap_core_clear_stale_core_flag() {
		if ( ! IEPAP_CORE_Dependencies::iepap_core_is_plugin_active( 'wpsyncsheets-for-core/wpsyncsheets-for-core.php' ) ) {
			delete_option( 'iepap_active_core' );
			delete_option( 'active_' . 'wpsync' . 'sheets_core' );
		}
	}
	register_activation_hook( __FILE__, 'iepap_core_clear_stale_core_flag' );
}
