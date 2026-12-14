<?php
/**
 * View step: API Integration for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$google_api                    = IEPAP_Core_Plugin_Settings::iepap_core_google_api();
$iepap_core_google_settings    = $google_api->iepap_core_option( 'iepap_core_google_settings' );
$client_id                     = isset( $iepap_core_google_settings[0] ) ? $iepap_core_google_settings[0] : '';
$client_secret                 = isset( $iepap_core_google_settings[1] ) ? $iepap_core_google_settings[1] : '';
$is_connected                  = $google_api->checkcredenatials();
$oauth_mode                    = IEPAP_CORE_Google_API_Functions::iepap_core_get_oauth_mode();
$google_email                  = $google_api->get_google_account_email();
$site_url                      = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : '';
$site_url                      = str_replace( 'www.', '', $site_url );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External OAuth error redirect parameter.
// Only known error codes produce specific messages; the ?error= text itself is never printed.
$error_code    = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
$error_message = isset( $_GET['error'] ) ? IEPAP_CORE_Setup_Wizard::get_connection_error_message( '' !== $error_code ? $error_code : 'unknown' ) : '';
$error_title   = ( 'access_denied' === $error_code ) ? __( 'Connection Cancelled:', 'import-export-posts-and-pages' ) : __( 'Connection Error:', 'import-export-posts-and-pages' );
// One-click setup is the default when not connected; the saved mode only matters for an active connection.
$show_direct = ( ! $is_connected || 'direct' === $oauth_mode );
?>
<div class="iepap-core-wizard-step-content wpsslwp-wizard-step-content" id="iepap-core-step-api" data-oauth-mode="<?php echo esc_attr( $oauth_mode ); ?>">
	<h2><?php esc_html_e( 'Connect Google Sheets API', 'import-export-posts-and-pages' ); ?></h2>
	<p><?php esc_html_e( 'Connect your WordPress site to Google Sheets to enable automated post and page synchronization.', 'import-export-posts-and-pages' ); ?></p>

	<?php if ( ! empty( $error_message ) ) : ?>
		<div class="iepap-core-wizard-alert wpsslwp-wizard-alert error">
			<span class="iepap-core-alert-icon wpsslwp-alert-icon">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
			</span>
			<span class="iepap-core-wizard-alert-text wpsslwp-wizard-alert-text">
				<strong><?php echo esc_html( $error_title ); ?></strong> <?php echo esc_html( $error_message ); ?>
			</span>
			<button type="button" class="iepap-core-wizard-alert-close wpsslwp-wizard-alert-close" aria-label="<?php esc_attr_e( 'Dismiss alert', 'import-export-posts-and-pages' ); ?>">&times;</button>
		</div>
	<?php endif; ?>

	<!-- Direct setup section -->
	<div id="iepap-core-direct-setup-section" class="iepap-core-api-section wpsslwp-api-section" style="<?php echo $show_direct ? '' : 'display: none;'; ?>">
		<div class="iepap-core-connection-status wpsslwp-connection-status <?php echo $is_connected ? 'connected' : 'ready'; ?>">
			<span class="status-indicator"></span>
			<span class="status-text">
				<?php if ( $is_connected ) : ?>
					<strong><?php esc_html_e( 'Google Sheets Connected', 'import-export-posts-and-pages' ); ?> <span aria-hidden="true">✓</span></strong>
				<?php else : ?>
					<strong><?php esc_html_e( 'Ready to connect', 'import-export-posts-and-pages' ); ?></strong>
				<?php endif; ?>
			</span>
		</div>

		<?php if ( $is_connected && ! empty( $google_email ) ) : ?>
			<div class="iepap-core-connected-account-info wpsslwp-connected-account-info">
				<span class="iepap-core-account-email-label wpsslwp-account-email-label"><?php esc_html_e( 'Connected Account:', 'import-export-posts-and-pages' ); ?></span>
				<span class="iepap-core-account-email wpsslwp-account-email"><?php echo esc_html( $google_email ); ?></span>
				<span class="iepap-core-account-verified-icon wpsslwp-account-verified-icon">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;"><circle cx="12" cy="12" r="10"></circle><polyline points="8 12 11 15 16 9"></polyline></svg>
				</span>
			</div>
		<?php endif; ?>

		<div class="iepap-core-api-actions wpsslwp-api-actions">
			<?php if ( $is_connected ) : ?>
				<a href="?page=wpsyncsheets-for-core&step=database&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-primary"><?php esc_html_e( 'Continue →', 'import-export-posts-and-pages' ); ?></a>
				<button type="button" id="iepap-core-api-reset" class="iepap-core-button wpsslwp-button wpsslwp-button-danger"><?php esc_html_e( 'Disconnect', 'import-export-posts-and-pages' ); ?></button>
			<?php else : ?>
				<button type="button" id="iepap-core-api-connect-direct" class="iepap-core-button wpsslwp-button wpsslwp-button-primary wpsslwp-button-large">
					<?php esc_html_e( 'Connect with Google', 'import-export-posts-and-pages' ); ?>
				</button>
			<?php endif; ?>
		</div>

		<?php if ( ! $is_connected && ! ( class_exists( 'IEPAP_CORE_Live_Preview' ) && IEPAP_CORE_Live_Preview::active() ) ) : // Not in a Live Preview: own credentials cannot return to a preview site. ?>
			<div class="iepap-core-advanced-toggle-container wpsslwp-advanced-toggle-container">
				<h4><?php esc_html_e( 'Advanced Setup', 'import-export-posts-and-pages' ); ?></h4>
				<p><?php esc_html_e( 'For users who already have their own Google OAuth credentials.', 'import-export-posts-and-pages' ); ?></p>
				<button type="button" id="iepap-core-toggle-to-manual" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary">
					<?php esc_html_e( 'Use Manual Setup', 'import-export-posts-and-pages' ); ?>
				</button>
			</div>
		<?php endif; ?>
	</div>

	<!-- Manual / Legacy setup section -->
	<div id="iepap-core-manual-setup-section" class="iepap-core-api-section wpsslwp-api-section" style="<?php echo $show_direct ? 'display: none;' : ''; ?>">
		<div class="iepap-core-connection-status wpsslwp-connection-status <?php echo $is_connected ? 'connected' : 'disconnected'; ?>">
			<span class="status-indicator"></span>
			<span class="status-text">
				<?php if ( $is_connected ) : ?>
					<strong><?php esc_html_e( 'Google Sheets Connected', 'import-export-posts-and-pages' ); ?> <span aria-hidden="true">✓</span></strong>
				<?php else : ?>
					<strong><?php esc_html_e( 'Not Connected', 'import-export-posts-and-pages' ); ?></strong>
				<?php endif; ?>
			</span>
		</div>

		<?php if ( $is_connected && ! empty( $google_email ) ) : ?>
			<div class="iepap-core-connected-account-info wpsslwp-connected-account-info">
				<span class="iepap-core-account-email-label wpsslwp-account-email-label"><?php esc_html_e( 'Connected Account:', 'import-export-posts-and-pages' ); ?></span>
				<span class="iepap-core-account-email wpsslwp-account-email"><?php echo esc_html( $google_email ); ?></span>
				<span class="iepap-core-account-verified-icon wpsslwp-account-verified-icon">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;"><circle cx="12" cy="12" r="10"></circle><polyline points="8 12 11 15 16 9"></polyline></svg>
				</span>
			</div>
		<?php endif; ?>

		<form id="iepap-core-api-form" method="post" action="">
			<div class="iepap-core-form-group wpsslwp-form-group">
				<label for="client_id"><?php esc_html_e( 'Google Client ID', 'import-export-posts-and-pages' ); ?></label>
				<input type="text" id="client_id" name="client_id" value="<?php echo esc_attr( $client_id ); ?>" placeholder="<?php esc_attr_e( 'Enter your Google Client ID', 'import-export-posts-and-pages' ); ?>" required <?php disabled( $is_connected ); ?> />
			</div>

			<div class="iepap-core-form-group wpsslwp-form-group">
				<label for="client_secret"><?php esc_html_e( 'Google Client Secret', 'import-export-posts-and-pages' ); ?></label>
				<input type="password" id="client_secret" name="client_secret" value="<?php echo esc_attr( $client_secret ); ?>" placeholder="<?php esc_attr_e( 'Enter your Google Client Secret', 'import-export-posts-and-pages' ); ?>" required <?php disabled( $is_connected ); ?> />
			</div>

			<div class="iepap-core-api-actions wpsslwp-api-actions">
				<?php if ( $is_connected ) : ?>
					<a href="?page=wpsyncsheets-for-core&step=database&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary"><?php esc_html_e( 'Skip / Continue →', 'import-export-posts-and-pages' ); ?></a>
					<button type="button" id="iepap-core-api-reset-manual" class="iepap-core-button wpsslwp-button wpsslwp-button-danger"><?php esc_html_e( 'Disconnect', 'import-export-posts-and-pages' ); ?></button>
				<?php else : ?>
					<button type="button" id="iepap-core-toggle-to-direct" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary">
						<?php esc_html_e( '← Use One-Click Setup', 'import-export-posts-and-pages' ); ?>
					</button>
					<button type="submit" class="iepap-core-button wpsslwp-button wpsslwp-button-primary">
						<?php esc_html_e( 'Authorize & Connect', 'import-export-posts-and-pages' ); ?>
					</button>
				<?php endif; ?>
			</div>
		</form>
	</div>

	<!-- Universal Help Card -->
	<div class="iepap-core-step-help wpsslwp-step-help">
		<h4><?php esc_html_e( 'Need help obtaining Google API credentials?', 'import-export-posts-and-pages' ); ?></h4>
		<p><?php
		/* translators: %s: Google Sheets API Setup Documentation URL */
		printf( wp_kses( __( 'Please follow our step-by-step <a href="%s" target="_blank">Google Sheets API Setup Documentation</a> to create your OAuth 2.0 Client Credentials in Google Cloud Console.', 'import-export-posts-and-pages' ), array( 'a' => array( 'href' => array(), 'target' => array() ) ) ), esc_url( IEPAP_CORE_DOC_SHEET_SETTING_URL ) );
		?></p>
	</div>

	<!-- Universal Authorized Domain and URI Table -->
	<div class="iepap-core-api-settings-panel wpsslwp-api-settings-panel" style="margin-top: 20px;">
		<div class="generalSetting-section copy-url-table">
			<ul>
				<li>
					<label><?php esc_html_e( 'Authorized domain:','import-export-posts-and-pages' ); ?></label>
					<div class="copy-url-text">
						<span id="authorized_domain"><?php echo esc_html( $site_url ); ?></span>
						<span class="copy-icon" id="a_domain" onclick="iepapCoreCopy('authorized_domain','a_domain');">
							<svg width="15" height="18" viewBox="0 0 15 18" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M2.16667 17.3334C1.70833 17.3334 1.31597 17.1702 0.989583 16.8438C0.663194 16.5174 0.5 16.1251 0.5 15.6667V4.00008H2.16667V15.6667H11.3333V17.3334H2.16667ZM5.5 14.0001C5.04167 14.0001 4.64931 13.8369 4.32292 13.5105C3.99653 13.1841 3.83333 12.7917 3.83333 12.3334V2.33341C3.83333 1.87508 3.99653 1.48272 4.32292 1.15633C4.64931 0.829942 5.04167 0.666748 5.5 0.666748H13C13.4583 0.666748 13.8507 0.829942 14.1771 1.15633C14.5035 1.48272 14.6667 1.87508 14.6667 2.33341V12.3334C14.6667 12.7917 14.5035 13.1841 14.1771 13.5105C13.8507 13.8369 13.4583 14.0001 13 14.0001H5.5ZM5.5 12.3334H13V2.33341H5.5V12.3334Z" fill="#383E46"/>
							</svg>
							<span class="tooltip-text"><?php esc_html_e( 'Copied', 'import-export-posts-and-pages' ); ?></span>
						</span>
					</div>
				</li>
				<li>
					<label><?php esc_html_e( 'Authorized redirect URIs:', 'import-export-posts-and-pages' ); ?></label>
					<div class="copy-url-text">
						<span id="authorized_uri"><?php 
						$redirect_uri = admin_url( 'admin.php?page=wpsyncsheets-for-core' );
						if ( is_ssl() ) {
							$redirect_uri = str_replace( 'http://', 'https://', $redirect_uri );
						}
						echo esc_html( $redirect_uri ); 
						?></span>
						<span class="copy-icon" onclick="iepapCoreCopy('authorized_uri','a_uri');" id="a_uri">
							<svg width="15" height="18" viewBox="0 0 15 18" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M2.16667 17.3334C1.70833 17.3334 1.31597 17.1702 0.989583 16.8438C0.663194 16.5174 0.5 16.1251 0.5 15.6667V4.00008H2.16667V15.6667H11.3333V17.3334H2.16667ZM5.5 14.0001C5.04167 14.0001 4.64931 13.8369 4.32292 13.5105C3.99653 13.1841 3.83333 12.7917 3.83333 12.3334V2.33341C3.83333 1.87508 3.99653 1.48272 4.32292 1.15633C4.64931 0.829942 5.04167 0.666748 5.5 0.666748H13C13.4583 0.666748 13.8507 0.829942 14.1771 1.15633C14.5035 1.48272 14.6667 1.87508 14.6667 2.33341V12.3334C14.6667 12.7917 14.5035 13.1841 14.1771 13.5105C13.8507 13.8369 13.4583 14.0001 13 14.0001H5.5ZM5.5 12.3334H13V2.33341H5.5V12.3334Z" fill="#383E46"/>
							</svg>
							<span class="tooltip-text"><?php esc_html_e( 'Copied', 'import-export-posts-and-pages' ); ?></span>
						</span>
					</div>
				</li>
			</ul>
		</div>
	</div>

	<!-- Step Actions Bar with Exit Link -->
	<div class="iepap-core-step-actions wpsslwp-step-actions" style="margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
		<div class="iepap-core-step-actions-left wpsslwp-step-actions-left">
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpsyncsheets-for-core&exit_wizard=1' ), 'iepap_core_exit_wizard' ) ); ?>" class="iepap-core-exit-link wpsslwp-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard?', 'import-export-posts-and-pages' ) ); ?>');">
				<?php esc_html_e( 'Exit Setup Wizard', 'import-export-posts-and-pages' ); ?>
			</a>
		</div>
		<div class="iepap-core-step-actions-right wpsslwp-step-actions-right">
			<?php if ( $is_connected ) : ?>
				<a href="?page=wpsyncsheets-for-core&step=database&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-primary">
					<?php esc_html_e( 'Continue →', 'import-export-posts-and-pages' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</div>
