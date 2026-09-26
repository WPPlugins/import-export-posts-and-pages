<?php
/**
 * Setup Wizard State Manager for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class IEPAP_CORE_Setup_Wizard_State {

	/**
	 * Option keys.
	 */
	const STATE_OPTION = 'iepap_core_setup_wizard_state';
	const COMPLETED_OPTION = 'iepap_core_setup_wizard_completed';

	/**
	 * User meta key holding the timestamp until which the user is considered mid-wizard.
	 */
	const IN_PROGRESS_META = 'iepap_core_wizard_in_progress_until';

	/**
	 * Legacy site-wide in-progress transient (replaced by per-user meta).
	 */
	const LEGACY_IN_PROGRESS_TRANSIENT = 'iepap_core_wizard_in_progress';

	/**
	 * How long a wizard session stays active without activity (seconds).
	 */
	const IN_PROGRESS_TTL = 1800;

	/**
	 * Whether a user is currently working through the wizard.
	 *
	 * @param int $user_id User ID. Defaults to the current user.
	 * @return bool
	 */
	public static function is_in_progress( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		if ( ! $user_id ) {
			return false;
		}
		$until = (int) get_user_meta( $user_id, self::IN_PROGRESS_META, true );
		return $until > time();
	}

	/**
	 * Mark (or keep) the current user as mid-wizard. Called on every wizard page load and AJAX step.
	 *
	 * @return void
	 */
	public static function refresh_in_progress() {
		$user_id = get_current_user_id();
		if ( $user_id ) {
			update_user_meta( $user_id, self::IN_PROGRESS_META, time() + self::IN_PROGRESS_TTL );
		}
	}

	/**
	 * Clear the in-progress flag of the current user.
	 *
	 * @return void
	 */
	public static function clear_in_progress() {
		$user_id = get_current_user_id();
		if ( $user_id ) {
			delete_user_meta( $user_id, self::IN_PROGRESS_META );
		}
		delete_transient( self::LEGACY_IN_PROGRESS_TRANSIENT );
	}

	/**
	 * Whether any user is currently mid-wizard.
	 *
	 * @return bool
	 */
	public static function is_any_user_in_progress() {
		if ( self::is_in_progress() ) {
			return true;
		}
		$users = get_users(
			array(
				'meta_key'     => self::IN_PROGRESS_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'   => time(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'meta_compare' => '>',
				'meta_type'    => 'NUMERIC',
				'number'       => 1,
				'fields'       => 'ID',
			)
		);
		return ! empty( $users );
	}

	/**
	 * Get option (multisite aware).
	 */
	private static function get_opt( $key, $default = false ) {
		// Core settings are site-local; include renamed and older network options.
		$keys = array( $key );
		if ( 0 === strpos( $key, 'iepap_core_' ) ) {
			$keys[] = 'wpss_core_' . substr( $key, 11 );
		} elseif ( 0 === strpos( $key, 'iepap_' ) ) {
			$keys[] = 'wpss_' . substr( $key, 6 );
		}
		foreach ( $keys as $option_key ) {
			$value = get_option( $option_key, null );
			if ( null !== $value ) {
				return $value;
			}
		}
		if ( is_multisite() ) {
			foreach ( $keys as $option_key ) {
				$value = get_site_option( $option_key, null );
				if ( null !== $value ) {
					return $value;
				}
			}
		}
		return $default;
	}

	/**
	 * Update option (multisite aware).
	 */
	private static function update_opt( $key, $value ) {
		return update_option( $key, $value );
	}

	/**
	 * Delete option (multisite aware).
	 */
	private static function delete_opt( $key ) {
		return delete_option( $key );
	}

	/**
	 * Get the current wizard state.
	 *
	 * @return array
	 */
	public static function get_state() {
		$default = array(
			'current_step'        => 'api',
			'selected_post_type'  => 'post',
			'selected_sheet_name' => 'Posts',
		);

		$state = self::get_opt( self::STATE_OPTION, array() );
		if ( ! is_array( $state ) ) {
			$state = array();
		}

		return wp_parse_args( $state, $default );
	}

	/**
	 * Update the wizard state.
	 *
	 * @param array $new_state State updates.
	 * @return bool
	 */
	public static function update_state( $new_state ) {
		$state = self::get_state();
		$updated = array_merge( $state, $new_state );
		return self::update_opt( self::STATE_OPTION, $updated );
	}

	/**
	 * Get currently selected post type.
	 *
	 * @return string
	 */
	public static function get_selected_post_type() {
		$state = self::get_state();
		return ! empty( $state['selected_post_type'] ) ? sanitize_key( $state['selected_post_type'] ) : 'post';
	}

	/**
	 * Check whether this site already has Core sync settings or connected Google API.
	 *
	 * @return bool
	 */
	public static function has_existing_setup() {
		// Detect saved setup without refreshing tokens or contacting Google.
		// 2. Check Google settings (new and legacy keys).
		$google_settings = self::get_opt( 'iepap_core_google_settings' );
		if ( empty( $google_settings ) ) {
			$google_settings = self::get_opt( 'wpss_core_google_settings' );
		}
		if ( is_array( $google_settings ) ) {
			// Client ID or Token present
			if ( ! empty( $google_settings[0] ) || ! empty( $google_settings[1] ) || ! empty( $google_settings[2] ) ) {
				return true;
			}
		}

		// 3. Check Google access token (new and legacy keys).
		$google_token = self::get_opt( 'iepap_core_google_accessToken' );
		if ( empty( $google_token ) ) {
			$google_token = self::get_opt( 'wpss_core_google_accessToken' );
		}
		if ( ! empty( $google_token ) && '""' !== $google_token && '[]' !== $google_token ) {
			return true;
		}

		// 4. Check Google account email.
		$google_email = self::get_opt( 'iepap_core_google_account_email' );
		if ( ! empty( $google_email ) ) {
			return true;
		}

		// 5. Check spreadsheet settings.
		$spreadsheet = self::get_opt( 'iepap_core_spreadsheet' );
		if ( empty( $spreadsheet ) ) {
			$spreadsheet = self::get_opt( 'wpss_core_spreadsheet' );
		}
		if ( ! empty( $spreadsheet ) ) {
			return true;
		}

		// 6. Check sheets or sheet headers list or post spreadsheet settings.
		$sheets = self::get_opt( 'iepap_core_sheets' );
		$headers = self::get_opt( 'iepap_core_sheet_headers_list' );
		$post_setting = self::get_opt( 'iepap_post_spreadsheet_setting' );
		if ( ! empty( $sheets ) || ! empty( $headers ) || ! empty( $post_setting ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if wizard is completed.
	 *
	 * @return bool
	 */
	public static function is_completed() {
		// 1. If the current user is actively working through the wizard, it is NOT completed for them.
		if ( self::is_in_progress() ) {
			return false;
		}

		// 2. If site already has an existing setup or connected account, it is ALWAYS completed.
		if ( self::has_existing_setup() ) {
			$completed = self::get_opt( self::COMPLETED_OPTION, null );
			// Do not auto-complete (and delete the saved state) while another admin is mid-wizard.
			if ( 1 !== (int) $completed && ! self::is_any_user_in_progress() ) {
				self::mark_completed();
			}
			return true;
		}

		// 3. If wizard was marked completed (1), return true.
		$completed = self::get_opt( self::COMPLETED_OPTION, null );
		if ( 1 === (int) $completed ) {
			return true;
		}

		// 4. Otherwise (fresh site with no existing setup), return false so wizard runs.
		return false;
	}

	/**
	 * Initialize helper to explicitly lock wizard to running status (0) on first load.
	 */
	public static function initialize() {
		if ( self::is_in_progress() ) {
			// Keep the current user's wizard session alive on every wizard page load.
			self::refresh_in_progress();
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['wizard'] ) && self::has_existing_setup() ) {
			if ( ! self::is_any_user_in_progress() ) {
				self::mark_completed();
			}
			return;
		}

		self::refresh_in_progress();
		$completed = self::get_opt( self::COMPLETED_OPTION, null );
		if ( null === $completed ) {
			self::update_opt( self::COMPLETED_OPTION, 0 );
		}
	}

	/**
	 * Mark wizard as completed.
	 *
	 * @return bool
	 */
	public static function mark_completed() {
		self::clear_in_progress();
		self::delete_opt( self::STATE_OPTION );
		return self::update_opt( self::COMPLETED_OPTION, 1 );
	}

	/**
	 * Reset wizard.
	 *
	 * @return bool
	 */
	public static function reset() {
		self::clear_in_progress();
		self::update_opt( self::COMPLETED_OPTION, 0 );
		return self::update_opt( self::STATE_OPTION, array(
			'current_step'        => 'api',
			'selected_post_type'  => 'post',
			'selected_sheet_name' => 'Posts',
		) );
	}
}
