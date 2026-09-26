<?php
/**
 * View step: Testing Connection for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$state          = IEPAP_CORE_Setup_Wizard_State::get_state();
$post_type      = ! empty( $state['selected_post_type'] ) ? $state['selected_post_type'] : 'post';
$sheet_name     = ! empty( $state['selected_sheet_name'] ) ? $state['selected_sheet_name'] : 'Posts';
$spreadsheet_id = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_spreadsheet' );
$post_type_obj  = get_post_type_object( $post_type );
$post_type_label = ( $post_type_obj && isset( $post_type_obj->labels->singular_name ) ) ? $post_type_obj->labels->singular_name : $post_type;
?>
<div class="iepap-core-wizard-step-content wpsslwp-wizard-step-content" id="iepap-core-step-testing">
	<h2><?php esc_html_e( 'Test Integration & Live Sync', 'import-export-posts-and-pages' ); ?></h2>
	<p><?php esc_html_e( 'Verify that your Google Sheets connection and column mappings are working perfectly by running an automated test synchronization.', 'import-export-posts-and-pages' ); ?></p>

	<div class="iepap-core-test-card wpsslwp-test-card">
		<div class="iepap-core-test-card-header wpsslwp-test-card-header">
			<div class="iepap-core-target-config wpsslwp-target-config">
				<h4><?php esc_html_e( 'Target Configuration', 'import-export-posts-and-pages' ); ?></h4>
				<span><?php
				/* translators: 1: Post type name, 2: Sheet tab name */
				printf( esc_html__( 'Post Type: %1$s | Sheet Tab: %2$s', 'import-export-posts-and-pages' ), '<strong>' . esc_html( $post_type_label ) . '</strong>', '<strong>' . esc_html( $sheet_name ) . '</strong>' );
				?></span>
			</div>
			<button type="button" id="iepap-core-run-test-btn" class="iepap-core-button wpsslwp-button wpsslwp-button-primary">
				<?php esc_html_e( 'Run Test Sync', 'import-export-posts-and-pages' ); ?>
			</button>
		</div>

		<div id="iepap-core-test-result" class="wpsslwp-test-result" style="display: none;"></div>
	</div>

	<div class="iepap-core-step-actions wpsslwp-step-actions">
		<div class="iepap-core-step-actions-left wpsslwp-step-actions-left">
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpsyncsheets-for-core&exit_wizard=1' ), 'iepap_core_exit_wizard' ) ); ?>" class="iepap-core-exit-link wpsslwp-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard?', 'import-export-posts-and-pages' ) ); ?>');">
				<?php esc_html_e( 'Exit Setup Wizard', 'import-export-posts-and-pages' ); ?>
			</a>
		</div>
		<div class="iepap-core-step-actions-right wpsslwp-step-actions-right">
			<a href="?page=wpsyncsheets-for-core&step=settings&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary">
				<?php esc_html_e( '← Back', 'import-export-posts-and-pages' ); ?>
			</a>
			<a href="?page=wpsyncsheets-for-core&step=complete&wizard=1" id="iepap-core-continue-complete-btn" class="iepap-core-button wpsslwp-button wpsslwp-button-primary">
				<?php esc_html_e( 'Skip / Finish Setup', 'import-export-posts-and-pages' ); ?>
			</a>
		</div>
	</div>
</div>
