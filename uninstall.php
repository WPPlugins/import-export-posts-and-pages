<?php
/**
 * Uninstall Import Export Posts and Pages.
 *
 * Runs only when the plugin is deleted from the Plugins screen (not on deactivation).
 *
 * Removes the plugin's own data: Google connection details (client credentials, tokens,
 * account email, installation ID), sync/import settings, Setup Wizard state, review notice
 * state, cached transients and the image source post meta. The connection is also revoked
 * (Google token for Manual Setup, relay registration for One-Click).
 *
 * Kept on purpose:
 * - Everything, when WPSyncSheets For Core (Pro) is installed, because it can use the same
 *   Google connection and settings. Only temporary data is removed in that case.
 * - Shared "active" flags (iepap_active_core, active_wpsyncsheets_core*) used by other
 *   WPSyncSheets plugins, and legacy wpss_* options that may belong to them.
 * - Posts, pages and the Google Spreadsheet itself.
 *
 * To keep all data when deleting the plugin, add this to wp-config.php:
 * define( 'IEPAP_CORE_KEEP_DATA_ON_UNINSTALL', true );
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( defined( 'IEPAP_CORE_KEEP_DATA_ON_UNINSTALL' ) && IEPAP_CORE_KEEP_DATA_ON_UNINSTALL ) {
	return;
}

if ( ! function_exists( 'iepap_core_uninstall_pro_installed' ) ) {
	/**
	 * Whether WPSyncSheets For Core (Pro) is installed (active or not).
	 *
	 * @return bool
	 */
	function iepap_core_uninstall_pro_installed() {
		return defined( 'WP_PLUGIN_DIR' ) && file_exists( WP_PLUGIN_DIR . '/wpsyncsheets-for-core/wpsyncsheets-for-core.php' );
	}
}

if ( ! function_exists( 'iepap_core_uninstall_delete_like' ) ) {
	/**
	 * Delete options whose names start with one of the given prefixes on the current site.
	 *
	 * @param string[] $prefixes Option name prefixes.
	 * @param string[] $keep     Option names that must not be deleted.
	 */
	function iepap_core_uninstall_delete_like( $prefixes, $keep = array() ) {
		global $wpdb;
		foreach ( $prefixes as $prefix ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
			foreach ( (array) $names as $name ) {
				if ( ! in_array( $name, $keep, true ) ) {
					delete_option( $name );
				}
			}
		}
	}
}

if ( ! function_exists( 'iepap_core_uninstall_revoke_connection' ) ) {
	/**
	 * Revoke the Google connection of the current site (best effort, never blocks uninstall).
	 */
	function iepap_core_uninstall_revoke_connection() {
		$mode = get_option( 'iepap_core_oauth_mode' );

		if ( 'direct' === $mode ) {
			$installation_id = get_option( 'iepap_core_installation_id' );
			if ( is_string( $installation_id ) && '' !== $installation_id ) {
				$relay_url = defined( 'WPS_CENTRAL_OAUTH_URL' ) ? WPS_CENTRAL_OAUTH_URL : 'https://api.wpsyncsheets.com/server-relay/oauth.php';
				wp_remote_post(
					add_query_arg( 'action', 'disconnect', $relay_url ),
					array(
						'timeout'  => 5,
						'blocking' => false,
						'body'     => array(
							'plugin_id'       => 'wpsyncsheets-core-lite',
							'installation_id' => $installation_id,
						),
					)
				);
			}
			return;
		}

		// Manual Setup: revoke the Google token (refresh token revokes the whole grant).
		$token = get_option( 'iepap_core_google_accessToken' );
		$token = is_string( $token ) && '' !== $token ? json_decode( $token, true ) : null;
		if ( ! is_array( $token ) ) {
			return;
		}
		$revoke = '';
		if ( ! empty( $token['refresh_token'] ) && is_string( $token['refresh_token'] ) ) {
			$revoke = $token['refresh_token'];
		} elseif ( ! empty( $token['access_token'] ) && is_string( $token['access_token'] ) ) {
			$revoke = $token['access_token'];
		}
		if ( '' !== $revoke ) {
			wp_remote_post(
				'https://oauth2.googleapis.com/revoke',
				array(
					'timeout'  => 5,
					'blocking' => false,
					'headers'  => array( 'Content-Type' => 'application/x-www-form-urlencoded' ),
					'body'     => array( 'token' => $revoke ),
				)
			);
		}
	}
}

if ( ! function_exists( 'iepap_core_uninstall_site' ) ) {
	/**
	 * Remove the plugin data of the current site.
	 *
	 * @param bool $keep_settings Keep settings and the Google connection (Pro installed).
	 */
	function iepap_core_uninstall_site( $keep_settings ) {
		// Temporary data is always removed: transients (and their timeouts).
		iepap_core_uninstall_delete_like(
			array(
				'_transient_iepap_core_',
				'_transient_timeout_iepap_core_',
			)
		);
		delete_transient( 'wpss_core_google_auth_state' );

		if ( $keep_settings ) {
			return;
		}

		iepap_core_uninstall_revoke_connection();

		// Plugin options: iepap_core_* (settings, connection, wizard), iepap_post_* / iepap_user_* (sync and import schedules).
		// Shared flags used by other WPSyncSheets plugins are kept.
		iepap_core_uninstall_delete_like(
			array( 'iepap_core_', 'iepap_post_', 'iepap_user_' ),
			array()
		);
		delete_option( 'iepap_active_core_lite' );

		// Source URL stored on attachments created by the image import.
		delete_post_meta_by_key( '_iepap_core_attachment_source' );
		delete_post_meta_by_key( '_wpss_core_attachment_source' );
	}
}

$iepap_core_keep_settings = iepap_core_uninstall_pro_installed();

if ( is_multisite() ) {
	$iepap_core_site_ids = get_sites(
		array(
			'fields'                 => 'ids',
			'number'                 => 0,
			'update_site_meta_cache' => false,
		)
	);
	foreach ( $iepap_core_site_ids as $iepap_core_site_id ) {
		switch_to_blog( $iepap_core_site_id );
		iepap_core_uninstall_site( $iepap_core_keep_settings );
		restore_current_blog();
	}
} else {
	iepap_core_uninstall_site( $iepap_core_keep_settings );
}

if ( ! $iepap_core_keep_settings ) {
	// Review notice state is stored network-wide (site options).
	delete_site_option( 'iepap_core_lite_active_time' );
	delete_site_option( 'iepap_core_lite_review_dismiss' );

	// Setup Wizard "in progress" marker stored per user.
	delete_metadata( 'user', 0, 'iepap_core_wizard_in_progress_until', '', true );
}
