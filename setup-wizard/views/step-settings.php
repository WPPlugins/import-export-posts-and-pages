<?php
/**
 * View step: Sync Settings for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$freeze_header = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_freeze_header' );
// Stored as 1/0; older wizard versions saved 'yes'/'no'. Enabled by default when never saved.
$freeze_enabled = ( '' === (string) $freeze_header || false === $freeze_header || null === $freeze_header || 'yes' === $freeze_header || 1 === (int) $freeze_header );
?>
<div class="iepap-core-wizard-step-content wpsslwp-wizard-step-content" id="iepap-core-step-settings">
	<h2><?php esc_html_e( 'Spreadsheet Settings','import-export-posts-and-pages' ); ?></h2>
	<p><?php esc_html_e( 'Configure spreadsheet appearance and formatting options for clean data organization.', 'import-export-posts-and-pages' ); ?></p>

	<form id="iepap-core-settings-form" method="post" action="">
		<div class="iepap-core-setting-panel wpsslwp-setting-panel">
			<div class="iepap-core-setting-copy wpsslwp-setting-copy">
				<strong><?php esc_html_e( 'Freeze Header Row', 'import-export-posts-and-pages' ); ?></strong>
				<p><?php esc_html_e( 'Lock the top header row so column names remain visible when scrolling down large spreadsheets.', 'import-export-posts-and-pages' ); ?></p>
			</div>
			<div class="iepap-core-setting-control wpsslwp-setting-control">
				<label class="iepap-core-switch">
					<input type="checkbox" name="freeze_header" value="1" <?php checked( $freeze_enabled ); ?> />
					<span class="iepap-core-slider wpsslwp-slider"></span>
				</label>
			</div>
		</div>



		<div class="iepap-core-step-actions wpsslwp-step-actions">
			<div class="iepap-core-step-actions-left wpsslwp-step-actions-left">
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpsyncsheets-for-core&exit_wizard=1' ), 'iepap_core_exit_wizard' ) ); ?>" class="iepap-core-exit-link wpsslwp-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard?', 'import-export-posts-and-pages' ) ); ?>');">
					<?php esc_html_e( 'Exit Setup Wizard', 'import-export-posts-and-pages' ); ?>
				</a>
			</div>
			<div class="iepap-core-step-actions-right wpsslwp-step-actions-right">
				<a href="?page=wpsyncsheets-for-core&step=mapping&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary">
					<?php esc_html_e( '← Back', 'import-export-posts-and-pages' ); ?>
				</a>
				<button type="submit" class="iepap-core-button wpsslwp-button wpsslwp-button-primary">
					<?php esc_html_e( 'Save & Continue', 'import-export-posts-and-pages' ); ?>
				</button>
			</div>
		</div>
	</form>
</div>
