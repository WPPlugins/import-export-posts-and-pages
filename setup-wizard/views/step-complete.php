<?php
/**
 * View step: Complete & Success for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$spreadsheet_id  = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_spreadsheet' );
$spreadsheet_url = ! empty( $spreadsheet_id ) ? 'https://docs.google.com/spreadsheets/d/' . $spreadsheet_id . '/edit' : '#';
?>
<div class="iepap-core-wizard-step-content wpsslwp-wizard-step-content" id="iepap-core-step-complete" style="text-align: center; padding: 20px 0;">
	<div class="iepap-core-success-badge wpsslwp-success-badge">
		<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#047857" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;">
			<polyline points="20 6 9 17 4 12"></polyline>
		</svg>
	</div>
	<h2><?php esc_html_e( 'You\'re All Set!', 'import-export-posts-and-pages' ); ?></h2>
	<p style="font-size: 16px; color: #475569; max-width: 600px; margin: 0 auto 30px;">
		<?php esc_html_e( 'WordPress post and page synchronization with Google Sheets is now set up and ready to run in real time.', 'import-export-posts-and-pages' ); ?>
	</p>

	<div class="iepap-core-complete-cards" style="display: flex; justify-content: center; gap: 20px; margin-bottom: 40px; flex-wrap: wrap;">
		<button type="button" id="iepap-core-view-settings-btn" class="iepap-core-button wpsslwp-button wpsslwp-button-primary" data-redirect="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-core&tab=settings' ) ); ?>" style="padding: 12px 24px; font-size: 14px;">
			<?php esc_html_e( 'View Settings Page', 'import-export-posts-and-pages' ); ?>
		</button>
	</div>

	<div class="iepap-core-step-help wpsslwp-step-help" style="border-top: 1px solid #e2e8f0; padding-top: 25px; max-width: 600px; margin: 0 auto; text-align: center;">
		<p style="color: #64748b; font-size: 13px;">
			<?php
			/* translators: %s: Documentation URL */
			printf( wp_kses( __( 'Need help or want to export existing posts in bulk? Visit our <a href="%s" target="_blank">Documentation</a>.', 'import-export-posts-and-pages' ), array( 'a' => array( 'href' => array(), 'target' => array() ) ) ), esc_url( IEPAP_CORE_DOCS_LINK ) );
			?>
		</p>
	</div>
</div>
