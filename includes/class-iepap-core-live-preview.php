<?php
/**
 * Live Preview on wordpress.org (WordPress Playground).
 *
 * A preview site runs in the visitor's browser and has no address the WPSyncSheets relay could send the browser back
 * to after the Google sign-in. In a preview, "Connect with Google" therefore opens the sign-in in a new tab with
 * handoff=poll: the relay ends the sign-in on its own page and keeps the one-time exchange code for this site, which
 * collects it with action=poll and the secret only it knows (or the visitor pastes the code the relay page shows).
 * The connection is then saved exactly as after a normal sign-in (IEPAP_CORE_Setup_Wizard::complete_direct_exchange()).
 *
 * Nothing here runs on a real site.
 *
 * @package import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class IEPAP_CORE_Live_Preview.
 */
final class IEPAP_CORE_Live_Preview {

	/**
	 * Hosts WordPress Playground serves a preview site from.
	 */
	const HOSTS = array( 'playground.wordpress.net', 'wpsandbox.wordpress.net' );

	/**
	 * Nonce action of the preview's AJAX requests.
	 */
	const NONCE = 'iepap_core_live_preview';

	/**
	 * Transient prefix of the poll secret (one per administrator).
	 */
	const SECRET = 'iepap_core_preview_poll_';

	/**
	 * Hook the handlers (only in a preview).
	 */
	public static function init() {
		if ( ! self::active() ) {
			return;
		}
		add_action( 'wp_ajax_iepap_core_preview_start', array( __CLASS__, 'ajax_start' ) );
		add_action( 'wp_ajax_iepap_core_preview_poll', array( __CLASS__, 'ajax_poll' ) );
		add_action( 'wp_ajax_iepap_core_preview_code', array( __CLASS__, 'ajax_code' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 30 );
	}

	/**
	 * Whether this site is a Live Preview: the blueprint's constant, or a Playground host.
	 *
	 * @return bool
	 */
	public static function active() {
		if ( defined( 'IEPAP_CORE_PLAYGROUND' ) && IEPAP_CORE_PLAYGROUND ) {
			return true;
		}
		$host = wp_parse_url( site_url(), PHP_URL_HOST );
		return is_string( $host ) && in_array( strtolower( $host ), self::HOSTS, true );
	}

	/**
	 * Stop a request that is not from an administrator of this preview with a valid nonce.
	 */
	protected static function verify() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'import-export-posts-and-pages' ) ), 403 );
		}
	}

	/**
	 * AJAX: start the sign-in. Registers the site with the relay and answers with the sign-in address (handoff=poll).
	 */
	public static function ajax_start() {
		self::verify();
		// Where to go afterwards, as for a normal sign-in: the wizard's next step, or API Integration.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in self::verify().
		if ( empty( $_POST['from_settings'] ) ) {
			set_transient( 'iepap_core_oauth_from_wizard', 1, 600 );
		} else {
			delete_transient( 'iepap_core_oauth_from_wizard' );
		}

		$auth_url = IEPAP_Core_Plugin_Settings::iepap_core_google_api()->start_direct_connection();
		if ( is_wp_error( $auth_url ) ) {
			wp_send_json_error( array( 'message' => wp_strip_all_tags( $auth_url->get_error_message() ) ) );
		}
		if ( ! filter_var( $auth_url, FILTER_VALIDATE_URL ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to generate Google direct auth URL.', 'import-export-posts-and-pages' ) ) );
		}

		// The secret stays here; the relay only gets its hash, and releases the code to whoever proves the secret.
		$secret = wp_generate_password( 48, false, false );
		set_transient( self::SECRET . get_current_user_id(), $secret, 15 * MINUTE_IN_SECONDS );
		$auth_url = add_query_arg(
			array(
				'handoff'   => 'poll',
				'poll_hash' => hash( 'sha256', $secret ),
			),
			$auth_url
		);
		wp_send_json_success( array( 'auth_url' => $auth_url ) );
	}

	/**
	 * AJAX: ask the relay whether the sign-in is done; when it is, save the connection.
	 */
	public static function ajax_poll() {
		self::verify();
		$secret = (string) get_transient( self::SECRET . get_current_user_id() );
		if ( '' === $secret ) {
			wp_send_json_error( array( 'message' => __( 'The sign-in has expired. Click "Connect with Google" again.', 'import-export-posts-and-pages' ) ) );
		}

		$response = wp_remote_post(
			add_query_arg( 'action', 'poll', WPS_CENTRAL_OAUTH_URL ),
			array(
				'timeout' => 15,
				'body'    => array(
					'plugin_id'       => 'wpsyncsheets-core-lite',
					'installation_id' => IEPAP_CORE_Google_API_Functions::get_installation_id(),
					'poll_secret'     => $secret,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			// A network hiccup: the script simply asks again.
			wp_send_json_success( array( 'ready' => false ) );
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data = is_array( $data ) && ! empty( $data['success'] ) && isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
		if ( empty( $data['ready'] ) ) {
			wp_send_json_success( array( 'ready' => false ) );
		}

		delete_transient( self::SECRET . get_current_user_id() );
		if ( ! empty( $data['error'] ) ) {
			/* translators: %s: reason from Google, e.g. access_denied */
			wp_send_json_error( array( 'message' => sprintf( __( 'Google sign-in was not completed (%s). Click "Connect with Google" to try again.', 'import-export-posts-and-pages' ), sanitize_text_field( (string) $data['error'] ) ) ) );
		}
		self::finish( isset( $data['code'] ) ? (string) $data['code'] : '' );
	}

	/**
	 * AJAX: the code from the relay page, pasted by the visitor.
	 */
	public static function ajax_code() {
		self::verify();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in self::verify().
		$code = isset( $_POST['code'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['code'] ) ) : '';
		if ( strlen( $code ) < 20 ) {
			wp_send_json_error( array( 'message' => __( 'That code is not complete. Copy it again from the WPSyncSheets page.', 'import-export-posts-and-pages' ) ) );
		}
		delete_transient( self::SECRET . get_current_user_id() );
		self::finish( $code );
	}

	/**
	 * Save the connection from an exchange code and answer with where to go next.
	 *
	 * @param string $code One-time exchange code.
	 */
	protected static function finish( $code ) {
		if ( '' === $code ) {
			wp_send_json_error( array( 'message' => __( 'Google did not return a connection code. Click "Connect with Google" to try again.', 'import-export-posts-and-pages' ) ) );
		}
		$error = IEPAP_CORE_Setup_Wizard::complete_direct_exchange( $code );
		if ( '' !== $error ) {
			wp_send_json_error( array( 'message' => wp_strip_all_tags( $error ) ) );
		}
		wp_send_json_success(
			array(
				'ready'    => true,
				'redirect' => IEPAP_CORE_Setup_Wizard::after_connection_url(),
			)
		);
	}

	/**
	 * The preview's script on the plugin's screens (settings and setup wizard).
	 */
	public static function enqueue() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen.
		if ( ! isset( $_GET['page'] ) || 'wpsyncsheets-for-core' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$js  = IEPAP_CORE_PLUGIN_PATH . '/assets/js/iepap-core-live-preview.js';
		$css = IEPAP_CORE_PLUGIN_PATH . '/assets/css/iepap-core-live-preview.css';
		wp_enqueue_style( 'iepap-core-live-preview', IEPAP_CORE_URL . 'assets/css/iepap-core-live-preview.css', array(), IEPAP_CORE_VERSION . '-' . ( file_exists( $css ) ? filemtime( $css ) : '0' ) );
		wp_enqueue_script( 'iepap-core-live-preview', IEPAP_CORE_URL . 'assets/js/iepap-core-live-preview.js', array( 'jquery' ), IEPAP_CORE_VERSION . '-' . ( file_exists( $js ) ? filemtime( $js ) : '0' ), true );
		wp_localize_script(
			'iepap-core-live-preview',
			'iepapCoreLivePreview',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'i18n'    => array(
					'notice'   => __( 'This is a temporary Live Preview site. Your Google account is connected to it only until you close this preview. Spreadsheets you create stay in your Google Drive.', 'import-export-posts-and-pages' ),
					'waiting'  => __( 'Waiting for Google sign-in…', 'import-export-posts-and-pages' ),
					'steps'    => __( 'Sign in with Google in the new tab, then come back here. This page finishes connecting by itself.', 'import-export-posts-and-pages' ),
					'pasteLbl' => __( 'Or paste the code shown after signing in:', 'import-export-posts-and-pages' ),
					'pasteBtn' => __( 'Connect with code', 'import-export-posts-and-pages' ),
					'cancel'   => __( 'Cancel', 'import-export-posts-and-pages' ),
					'blocked'  => __( 'The browser blocked the new tab. Allow pop-ups for this site, or open the sign-in here:', 'import-export-posts-and-pages' ),
					'openLink' => __( 'Open Google sign-in', 'import-export-posts-and-pages' ),
					'starting' => __( 'Opening Google sign-in…', 'import-export-posts-and-pages' ),
					'done'     => __( 'Connected. Loading…', 'import-export-posts-and-pages' ),
					'timeout'  => __( 'Still waiting. If you finished signing in, paste the code shown on the WPSyncSheets page.', 'import-export-posts-and-pages' ),
					'failed'   => __( 'Could not reach the connection service. Please try again.', 'import-export-posts-and-pages' ),
				),
			)
		);
	}
}
IEPAP_CORE_Live_Preview::init();
