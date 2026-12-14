<?php
/**
 * Google Drive file picker for the One-Click connection.
 *
 * The One-Click connection uses WPSyncSheets' central Google app with Google's drive.file permission: it sees only the
 * spreadsheets it created and those the user picked for it. A spreadsheet chosen while the site used its own Google
 * Cloud project (Manual) is therefore missing from the "Select Existing Spreadsheet" list, and syncing to it fails.
 * "Choose from Google Drive" opens the Google Picker on the relay (api.wpsyncsheets.com) in a popup, because the
 * Picker only runs on origins registered with the central app. The spreadsheet picked there is granted to the app,
 * posted back to this site's callback, remembered for the connected Google account and selected in the list.
 *
 * Manual connections already list every spreadsheet and never show the picker.
 *
 * As in WPSyncSheets For Core (WPSS_CORE_Sheet_Picker), which shares this plugin's One-Click connection.
 *
 * @package import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class IEPAP_CORE_Sheet_Picker.
 */
final class IEPAP_CORE_Sheet_Picker {

	/**
	 * AJAX action that starts a picker request (nonce and manage_options).
	 */
	const ACTION_TOKEN = 'iepap_core_picker_token';

	/**
	 * AJAX action the relay's picker popup posts the picked spreadsheet to.
	 */
	const ACTION_CALLBACK = 'iepap_core_picker_callback';

	/**
	 * Nonce action of the token request.
	 */
	const NONCE = 'iepap_core_picker_nonce';

	/**
	 * Script handle of the shared picker script.
	 */
	const SCRIPT = 'iepap-core-sheet-picker';

	/**
	 * Prefix of the one-time picker secrets (transients) and of the browser storage keys.
	 */
	const PREFIX = 'iepap_core_picker_';

	/**
	 * Seconds a picker request stays open.
	 */
	const TTL = 900;

	/**
	 * The relay identity this plugin connects with (shared with WPSyncSheets For Core).
	 */
	const PLUGIN_ID = 'wpsyncsheets-core-lite';

	/**
	 * Option holding the spreadsheets picked for the connected Google account: array( owner, files: id => name ).
	 */
	const PICKED_OPTION = 'iepap_core_picked_spreadsheets';

	/**
	 * Option holding the last known name of spreadsheets (id => name, the latest 200), so a spreadsheet that cannot be
	 * opened any more can still be named.
	 */
	const TITLES_OPTION = 'iepap_core_spreadsheet_titles';

	/**
	 * Hook the handlers.
	 */
	public static function init() {
		add_action( 'wp_ajax_' . self::ACTION_TOKEN, array( __CLASS__, 'token' ) );
		// The relay posts back from its own site without a WordPress session: the one-time secret in "state", issued
		// to an administrator by the token action, is what authorises the callback.
		add_action( 'wp_ajax_' . self::ACTION_CALLBACK, array( __CLASS__, 'callback' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION_CALLBACK, array( __CLASS__, 'callback' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register_script' ), 1 );
	}

	/**
	 * Whether "Choose from Google Drive" is offered: a One-Click connection that is in place.
	 *
	 * @return bool
	 */
	public static function available() {
		// Not in a Live Preview: the relay cannot post a pick back to a preview site (and it has no older spreadsheets).
		if ( class_exists( 'IEPAP_CORE_Live_Preview' ) && IEPAP_CORE_Live_Preview::active() ) {
			return false;
		}
		if ( ! class_exists( 'IEPAP_CORE_Google_API_Functions' ) || 'direct' !== IEPAP_CORE_Google_API_Functions::iepap_core_get_oauth_mode() ) {
			return false;
		}
		$token = IEPAP_CORE_Google_API_Functions::iepap_core_option( 'iepap_core_google_accessToken' );
		return ! empty( $token ) && '""' !== $token;
	}

	// ---- Picked spreadsheets and names ----------------------------------------------------------------------------

	/**
	 * Who the picked list belongs to: this installation and the connected Google account. A list made with another
	 * account (after reconnecting) names files this connection cannot open, so it is not shown then.
	 *
	 * @return string
	 */
	protected static function owner() {
		$installation = (string) get_option( 'iepap_core_installation_id', '' );
		return md5( $installation . '|' . strtolower( (string) get_option( 'iepap_core_google_account_email', '' ) ) );
	}

	/**
	 * Spreadsheets picked for the connected Google account.
	 *
	 * @return array id => name.
	 */
	public static function picked() {
		$saved = get_option( self::PICKED_OPTION, array() );
		if ( ! is_array( $saved ) || ! isset( $saved['owner'], $saved['files'] ) || ! is_array( $saved['files'] ) || self::owner() !== $saved['owner'] ) {
			return array();
		}
		return $saved['files'];
	}

	/**
	 * Remember a picked spreadsheet for the connected account.
	 *
	 * @param string $id   Spreadsheet ID.
	 * @param string $name Spreadsheet title.
	 */
	public static function remember( $id, $name ) {
		if ( ! self::valid_id( $id ) ) {
			return;
		}
		$files        = self::picked();
		$name         = sanitize_text_field( (string) $name );
		$files[ $id ] = '' !== $name ? $name : ( isset( $files[ $id ] ) ? $files[ $id ] : $id );
		update_option(
			self::PICKED_OPTION,
			array(
				'owner' => self::owner(),
				'files' => $files,
			),
			false
		);
	}

	/**
	 * Forget every picked spreadsheet.
	 */
	public static function forget() {
		delete_option( self::PICKED_OPTION );
	}

	/**
	 * Add the picked spreadsheets to a Drive listing (One-Click only; a Manual connection lists every spreadsheet).
	 *
	 * @param array|false $list id => name from Drive (first entry the placeholder), or false when the listing failed.
	 * @return array|false
	 */
	public static function with_picked( $list ) {
		if ( ! is_array( $list ) || ! self::available() ) {
			return $list;
		}
		foreach ( self::picked() as $id => $name ) {
			if ( ! isset( $list[ $id ] ) ) {
				$list[ $id ] = $name;
			}
		}
		return $list;
	}

	/**
	 * Remember the name of one spreadsheet (the latest 200 are kept, not autoloaded).
	 *
	 * @param string $id    Spreadsheet ID.
	 * @param string $title Its name.
	 */
	public static function remember_title( $id, $title ) {
		$id    = (string) $id;
		$title = trim( wp_strip_all_tags( (string) $title ) );
		if ( '' === $id || 'new' === $id || '' === $title ) {
			return;
		}
		$titles = get_option( self::TITLES_OPTION, array() );
		$titles = is_array( $titles ) ? $titles : array();
		if ( isset( $titles[ $id ] ) && $titles[ $id ] === $title ) {
			return;
		}
		unset( $titles[ $id ] ); // The newest goes last, so the oldest are the ones dropped.
		$titles[ $id ] = $title;
		update_option( self::TITLES_OPTION, array_slice( $titles, -200, null, true ), false );
	}

	/**
	 * Last known name of a spreadsheet, or ''.
	 *
	 * @param string $id Spreadsheet ID.
	 * @return string
	 */
	public static function title( $id ) {
		$titles = get_option( self::TITLES_OPTION, array() );
		return is_array( $titles ) && isset( $titles[ (string) $id ] ) ? (string) $titles[ (string) $id ] : '';
	}

	/**
	 * Whether a value looks like a Google spreadsheet ID.
	 *
	 * @param string $id Value.
	 * @return bool
	 */
	public static function valid_id( $id ) {
		$id = (string) $id;
		return strlen( $id ) <= 200 && 1 === preg_match( '/^[A-Za-z0-9_-]{20,}$/', $id );
	}

	// ---- Messages --------------------------------------------------------------------------------------------------

	/**
	 * Whether the site used a Manual connection: its Client ID and Secret stay saved when it switches to One-Click.
	 *
	 * @return bool
	 */
	public static function was_manual() {
		$settings = IEPAP_CORE_Google_API_Functions::iepap_core_option( 'iepap_core_google_settings' );
		return is_array( $settings ) && ! empty( $settings[0] ) && ! empty( $settings[1] );
	}

	/**
	 * What to say about a saved spreadsheet that cannot be opened, one paragraph per line.
	 *
	 * With One-Click, Google answers "not found" both for a spreadsheet that was deleted and for one the One-Click app
	 * was never given (e.g. made under a Manual connection), so the message covers both and claims neither: choosing it
	 * in Google Drive (which lists only spreadsheets that still exist), or choosing another spreadsheet.
	 *
	 * @param string $id    Spreadsheet ID.
	 * @param string $title Its remembered name ('' when unknown).
	 * @return string[]
	 */
	public static function missing_message( $id, $title = '' ) {
		$title = (string) $title;
		if ( ! self::available() ) {
			return array(
				sprintf(
					/* translators: %s: spreadsheet title or ID. */
					__( 'The saved spreadsheet "%s" cannot be opened with the connected Google account. Share it with that account, or choose another spreadsheet.', 'import-export-posts-and-pages' ),
					'' !== $title ? $title : (string) $id
				),
			);
		}
		if ( '' !== $title ) {
			/* translators: %s: spreadsheet name. */
			$first = sprintf( __( 'The saved spreadsheet "%s" can\'t be opened with the One-Click connection.', 'import-export-posts-and-pages' ), $title );
			/* translators: %s: spreadsheet name. */
			$still = sprintf( __( 'Still have it? Click "Choose from Google Drive" and select "%s". Nothing in the spreadsheet changes.', 'import-export-posts-and-pages' ), $title );
		} else {
			$first = __( 'The saved spreadsheet can\'t be opened with the One-Click connection.', 'import-export-posts-and-pages' );
			$still = __( 'Still have it? Click "Choose from Google Drive" and select it. Nothing in the spreadsheet changes.', 'import-export-posts-and-pages' );
		}
		if ( self::was_manual() ) {
			$first .= ' ' . __( 'It may have been set up with your Manual connection.', 'import-export-posts-and-pages' );
		}
		return array(
			$first,
			$still,
			__( 'Deleted it, or can\'t find it? Choose another spreadsheet, or create a new one.', 'import-export-posts-and-pages' ),
		);
	}

	/**
	 * Print a notice: an icon and its lines, the first in bold when there are several.
	 *
	 * @param string[] $lines Text lines.
	 * @param string   $type  warning, success or error.
	 * @param string   $class Extra class.
	 */
	public static function notice( array $lines, $type = 'warning', $class = '' ) {
		$type  = in_array( $type, array( 'warning', 'success', 'error' ), true ) ? $type : 'warning';
		$icons = array(
			'warning' => 'dashicons-warning',
			'success' => 'dashicons-yes-alt',
			'error'   => 'dashicons-dismiss',
		);
		?>
		<div class="<?php echo esc_attr( trim( 'iepap-core-sheet-notice iepap-core-sheet-notice--' . $type . ' ' . $class ) ); ?>" role="alert">
			<span class="iepap-core-sheet-notice__icon dashicons <?php echo esc_attr( $icons[ $type ] ); ?>" aria-hidden="true"></span>
			<div class="iepap-core-sheet-notice__body">
				<?php foreach ( array_values( $lines ) as $i => $line ) : ?>
					<p<?php echo count( $lines ) > 1 && 0 === $i ? ' class="iepap-core-sheet-notice__title"' : ''; ?>><?php echo esc_html( $line ); ?></p>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * The options of a spreadsheet <select>: the list, and the saved spreadsheet when it is not in it (kept selectable,
	 * named by its remembered name), followed by the "cannot be opened" notice for it.
	 *
	 * @param array|false $list     id => name, as get_spreadsheet_listing() returns it (first entry the placeholder).
	 * @param string      $selected Saved spreadsheet ID.
	 * @return array array( options id => name, bool missing ).
	 */
	public static function options( $list, $selected ) {
		$list     = is_array( $list ) ? $list : array();
		$selected = (string) $selected;
		foreach ( $list as $id => $name ) {
			if ( (string) $id === $selected ) {
				self::remember_title( $id, $name );
			}
		}
		$missing = count( $list ) > 1 && '' !== $selected && 'new' !== $selected && self::valid_id( $selected ) && ! isset( $list[ $selected ] );
		if ( $missing ) {
			$title             = self::title( $selected );
			$list[ $selected ] = '' !== $title ? $title : $selected;
		}
		return array( $list, $missing );
	}

	// ---- Button ----------------------------------------------------------------------------------------------------

	/**
	 * "Choose from Google Drive" under a spreadsheet list.
	 *
	 * @param string $target    ID of the <select> the picked spreadsheet goes into.
	 * @param string $next_step What to do after picking (e.g. 'Click "Save" to use it.').
	 */
	public static function button( $target, $next_step = '' ) {
		if ( ! self::available() ) {
			return;
		}
		?>
		<div class="iepap-core-sheet-picker">
			<button type="button" class="iepap-core-sheet-picker__button" data-iepap-core-picker-target="#<?php echo esc_attr( $target ); ?>"<?php echo '' !== $next_step ? ' data-iepap-core-picker-next="' . esc_attr( $next_step ) . '"' : ''; ?>>
				<img class="iepap-core-sheet-picker__icon" src="<?php echo esc_url( IEPAP_CORE_URL . 'assets/images/google-drive.svg' ); ?>" width="20" height="18" alt="">
				<span class="iepap-core-sheet-picker__label"><?php esc_html_e( 'Choose from Google Drive', 'import-export-posts-and-pages' ); ?></span>
			</button>
			<p class="iepap-core-sheet-picker__text"><?php esc_html_e( 'Not in the list? Spreadsheets you used before One-Click appear here once you choose them in Google Drive.', 'import-export-posts-and-pages' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Register the shared picker script and its stylesheet (enqueued by the screens that show a picker button).
	 */
	public static function register_script() {
		$js  = IEPAP_CORE_PLUGIN_PATH . '/assets/js/iepap-core-sheet-picker.js';
		$css = IEPAP_CORE_PLUGIN_PATH . '/assets/css/iepap-core-sheet-picker.css';
		wp_register_style( self::SCRIPT, IEPAP_CORE_URL . 'assets/css/iepap-core-sheet-picker.css', array( 'dashicons' ), IEPAP_CORE_VERSION . '-' . ( file_exists( $css ) ? filemtime( $css ) : '0' ) );
		wp_register_script( self::SCRIPT, IEPAP_CORE_URL . 'assets/js/iepap-core-sheet-picker.js', array( 'jquery' ), IEPAP_CORE_VERSION . '-' . ( file_exists( $js ) ? filemtime( $js ) : '0' ), true );
		wp_localize_script(
			self::SCRIPT,
			'iepapCorePicker',
			array(
				'ajaxurl'   => admin_url( 'admin-ajax.php' ),
				'action'    => self::ACTION_TOKEN,
				'nonce'     => wp_create_nonce( self::NONCE ),
				'available' => self::available() ? 1 : 0,
				'driveIcon' => IEPAP_CORE_URL . 'assets/images/google-drive.svg',
				'i18n'      => array(
					'button'      => __( 'Choose from Google Drive', 'import-export-posts-and-pages' ),
					'opening'     => __( 'Opening Google Drive…', 'import-export-posts-and-pages' ),
					'blocked'     => __( 'The Google Drive window was blocked by the browser. Allow pop-ups for this site and try again.', 'import-export-posts-and-pages' ),
					'failed'      => __( 'Google Drive could not be opened. Please try again.', 'import-export-posts-and-pages' ),
					'picked'      => __( 'Spreadsheet selected:', 'import-export-posts-and-pages' ),
					/* translators: %s: spreadsheet name. */
					'pickedTitle' => __( 'Spreadsheet selected: %s', 'import-export-posts-and-pages' ),
					'pickedNext'  => __( 'Click "Save" to use it.', 'import-export-posts-and-pages' ),
				),
			)
		);
	}

	/**
	 * Enqueue the shared picker script and stylesheet.
	 */
	public static function enqueue() {
		if ( ! wp_script_is( self::SCRIPT, 'registered' ) ) {
			self::register_script();
		}
		wp_enqueue_style( self::SCRIPT );
		wp_enqueue_script( self::SCRIPT );
	}

	// ---- Endpoints -------------------------------------------------------------------------------------------------

	/**
	 * Encode a state payload the way the relay reads it: URL-safe base64 of JSON.
	 *
	 * @param array $payload Payload.
	 * @return string
	 */
	protected static function encode_state( array $payload ) {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The relay's state format is base64 JSON; nothing is hidden by it.
		return rtrim( strtr( base64_encode( (string) wp_json_encode( $payload ) ), '+/', '-_' ), '=' );
	}

	/**
	 * Decode a state payload; an empty array when it is not one.
	 *
	 * @param string $raw Encoded state.
	 * @return array
	 */
	protected static function decode_state( $raw ) {
		$data  = strtr( (string) $raw, '-_', '+/' );
		$data .= str_repeat( '=', ( 4 - strlen( $data ) % 4 ) % 4 );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding the relay's base64 JSON state format.
		$decoded = json_decode( (string) base64_decode( $data, true ), true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * AJAX: the relay URL that opens the Google Picker for this site.
	 */
	public static function token() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'import-export-posts-and-pages' ) ), 403 );
		}
		if ( ! self::available() ) {
			wp_send_json_error( array( 'message' => __( 'Choosing from Google Drive needs the One-Click Google connection. Connect it under Google API Settings.', 'import-export-posts-and-pages' ) ) );
		}
		$installation = IEPAP_CORE_Google_API_Functions::get_installation_id();
		// A one-time secret, so only the picker this administrator opened can report back (the installation ID alone
		// is visible in the popup address and would let anyone post a callback).
		$secret = wp_generate_password( 32, false, false );
		set_transient( self::PREFIX . $secret, get_current_user_id(), self::TTL );
		$storage_key = self::PREFIX . strtolower( wp_generate_password( 10, false, false ) );

		$state = self::encode_state(
			array(
				'plugin_id'       => self::PLUGIN_ID,
				'installation_id' => $installation,
				'storage_key'     => $storage_key,
				'secret'          => $secret,
				'site_url'        => site_url(),
			)
		);
		$url   = add_query_arg(
			array(
				'action'          => 'picker',
				'plugin_id'       => self::PLUGIN_ID,
				'installation_id' => rawurlencode( $installation ),
				'return_url'      => rawurlencode( admin_url( 'admin-ajax.php?action=' . self::ACTION_CALLBACK ) ),
				'state'           => rawurlencode( $state ),
			),
			WPS_CENTRAL_OAUTH_URL
		);
		wp_send_json_success(
			array(
				'popup_url'   => $url,
				'storage_key' => $storage_key,
			)
		);
	}

	/**
	 * The relay's picker popup lands here with the picked spreadsheet: check the one-time secret, remember the
	 * spreadsheet, hand it to the page that opened the picker through browser storage and close the popup.
	 */
	public static function callback() {
		// phpcs:disable WordPress.Security.NonceVerification -- Posted by the relay (no WordPress session); the one-time secret and the installation ID in "state" are checked below.
		$field = function ( $name ) {
			if ( isset( $_POST[ $name ] ) ) {
				return sanitize_text_field( wp_unslash( $_POST[ $name ] ) );
			}
			return isset( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
		};
		// phpcs:enable WordPress.Security.NonceVerification
		$id    = $field( 'sheet_id' );
		$name  = mb_substr( $field( 'sheet_name' ), 0, 200 );
		$state = self::decode_state( $field( 'state' ) );

		$installation = (string) get_option( 'iepap_core_installation_id', '' );
		$secret       = isset( $state['secret'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) $state['secret'] ) : '';
		$valid        = '' !== $secret
			&& false !== get_transient( self::PREFIX . $secret )
			&& isset( $state['installation_id'] )
			&& '' !== $installation
			&& hash_equals( $installation, (string) $state['installation_id'] );
		if ( $valid ) {
			delete_transient( self::PREFIX . $secret ); // One use only.
		}
		$key = isset( $state['storage_key'] ) ? sanitize_key( (string) $state['storage_key'] ) : '';
		$key = 0 === strpos( $key, self::PREFIX ) ? $key : '';

		$picked = $valid && self::valid_id( $id );
		if ( $picked ) {
			self::remember( $id, $name );
			self::remember_title( $id, $name );
		}
		$payload = array(
			'valid'      => $valid ? 1 : 0,
			'success'    => $picked ? 1 : 0,
			'sheet_id'   => $picked ? $id : '',
			'sheet_name' => $picked ? $name : '',
		);

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $picked ? __( 'Spreadsheet selected', 'import-export-posts-and-pages' ) : __( 'WPSyncSheets', 'import-export-posts-and-pages' ) ); ?></title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; padding: 24px; color: #1e293b;">
	<p><?php echo esc_html( $picked ? __( 'Spreadsheet selected. You can close this window.', 'import-export-posts-and-pages' ) : __( 'This selection could not be confirmed (it may have expired). Close this window and try again.', 'import-export-posts-and-pages' ) ); ?></p>
	<script>
		( function () {
			var storageKey = <?php echo wp_json_encode( $key, $json ); ?>;
			var data       = <?php echo wp_json_encode( $payload, $json ); ?>;
			if ( storageKey && data.valid ) {
				try {
					window.localStorage.setItem( storageKey, JSON.stringify( data ) );
				} catch ( e ) {}
			}
			if ( data.success ) {
				window.close();
			}
		}() );
	</script>
</body>
</html>
		<?php
		exit;
	}
}
IEPAP_CORE_Sheet_Picker::init();
