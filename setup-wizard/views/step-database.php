<?php
/**
 * View step: Spreadsheet Database Setup for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$google_api         = IEPAP_Core_Plugin_Settings::iepap_core_google_api();
$is_connected       = $google_api->checkcredenatials();
$saved_spreadsheet  = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_spreadsheet' );

$spreadsheets_list = array();
if ( $is_connected ) {
	try {
		$spreadsheets_list = $google_api->get_spreadsheet_listing();
	} catch ( Exception $e ) {
		$spreadsheets_list = array();
	}
}
$selected_mode = ( ! empty( $saved_spreadsheet ) || ! empty( $spreadsheets_list ) ) ? 'existing' : 'new';
?>
<div class="iepap-core-wizard-step-content wpsslwp-wizard-step-content" id="iepap-core-step-database">
	<h2><?php esc_html_e( 'Google Spreadsheet Configuration', 'import-export-posts-and-pages' ); ?></h2>
	<p><?php esc_html_e( 'Select an existing Google Spreadsheet from your Google Drive or create a brand-new one for synchronizing WordPress data.', 'import-export-posts-and-pages' ); ?></p>

	<?php if ( ! $is_connected ) : ?>
		<div class="iepap-core-wizard-alert wpsslwp-wizard-alert warning">
			<p><?php esc_html_e( 'Google Sheets API is not connected yet. Please complete Step 1 first.', 'import-export-posts-and-pages' ); ?></p>
		</div>
		<div class="iepap-core-api-actions wpsslwp-api-actions">
			<a href="?page=wpsyncsheets-for-core&step=api&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary"><?php esc_html_e( '← Go to Step 1', 'import-export-posts-and-pages' ); ?></a>
		</div>
	<?php else : ?>
		<form id="iepap-core-database-form" method="post" action="" novalidate>
			<div class="iepap-core-form-group wpsslwp-form-group">
				<label class="iepap-core-label wpsslwp-label"><?php esc_html_e( 'Choose Spreadsheet Option', 'import-export-posts-and-pages' ); ?></label>
				<div class="iepap-core-radio-card-grid wpsslwp-radio-card-grid">
					<label class="iepap-core-radio-card wpsslwp-radio-card <?php echo ( 'new' === $selected_mode ) ? 'active' : ''; ?>" for="createanew_spreadsheet">
						<input type="radio" name="spreadsheet_mode" value="new" id="createanew_spreadsheet" class="spreadsheet-mode-radio" <?php checked( 'new', $selected_mode ); ?> />
						<span class="iepap-core-radio-circle wpsslwp-radio-circle"></span>
						<div class="iepap-core-radio-card-icon-wrap wpsslwp-radio-card-icon-wrap green-icon">
							<svg width="32" height="42" viewBox="0 0 372 512" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M0 32C0 14.3 14.3 0 32 0H231L372 141V480C372 497.7 357.7 512 340 512H32C14.3 512 0 497.7 0 480V32Z" fill="#0F9D58"/>
								<path d="M231 141H372L231 282V141Z" fill="#0B8043" opacity="0.3"/>
								<path d="M231 0L372 141H256C242.2 141 231 129.8 231 116V0Z" fill="#87D37C"/>
								<rect x="95" y="255" width="182" height="162" rx="14" fill="#FFFFFF"/>
								<rect x="116" y="276" width="59" height="25" rx="4" fill="#0F9D58"/>
								<rect x="197" y="276" width="59" height="25" rx="4" fill="#0F9D58"/>
								<rect x="116" y="323" width="59" height="26" rx="4" fill="#0F9D58"/>
								<rect x="197" y="323" width="59" height="26" rx="4" fill="#0F9D58"/>
								<rect x="116" y="371" width="59" height="25" rx="4" fill="#0F9D58"/>
								<rect x="197" y="371" width="59" height="25" rx="4" fill="#0F9D58"/>
							</svg>
						</div>
						<div class="iepap-core-radio-card-content wpsslwp-radio-card-content">
							<strong class="iepap-core-radio-card-title wpsslwp-radio-card-title"><?php esc_html_e( 'Create New Spreadsheet', 'import-export-posts-and-pages' ); ?></strong>
							<span class="iepap-core-radio-card-desc wpsslwp-radio-card-desc"><?php esc_html_e( 'Automatically create a new spreadsheet in your Google Drive','import-export-posts-and-pages' ); ?></span>
						</div>
					</label>

					<label class="iepap-core-radio-card wpsslwp-radio-card <?php echo ( 'existing' === $selected_mode ) ? 'active' : ''; ?>" for="existing_spreadsheet">
						<input type="radio" name="spreadsheet_mode" value="existing" id="existing_spreadsheet" class="spreadsheet-mode-radio" <?php checked( 'existing', $selected_mode ); ?> />
						<span class="iepap-core-radio-circle wpsslwp-radio-circle"></span>
						<div class="iepap-core-radio-card-icon-wrap wpsslwp-radio-card-icon-wrap blue-icon">
							<svg width="32" height="42" viewBox="0 0 372 512" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M0 32C0 14.3 14.3 0 32 0H231L372 141V480C372 497.7 357.7 512 340 512H32C14.3 512 0 497.7 0 480V32Z" fill="#1D6EF2"/>
								<path d="M231 141H372L231 282V141Z" fill="#1558C0" opacity="0.3"/>
								<path d="M231 0L372 141H256C242.2 141 231 129.8 231 116V0Z" fill="#A8C7FA"/>
								<rect x="95" y="255" width="182" height="162" rx="14" fill="#FFFFFF"/>
								<rect x="116" y="276" width="59" height="25" rx="4" fill="#1D6EF2"/>
								<rect x="197" y="276" width="59" height="25" rx="4" fill="#1D6EF2"/>
								<rect x="116" y="323" width="59" height="26" rx="4" fill="#1D6EF2"/>
								<rect x="197" y="323" width="59" height="26" rx="4" fill="#1D6EF2"/>
								<rect x="116" y="371" width="59" height="25" rx="4" fill="#1D6EF2"/>
								<rect x="197" y="371" width="59" height="25" rx="4" fill="#1D6EF2"/>
							</svg>
						</div>
						<div class="iepap-core-radio-card-content wpsslwp-radio-card-content">
							<strong class="iepap-core-radio-card-title wpsslwp-radio-card-title"><?php esc_html_e( 'Select Existing Spreadsheet', 'import-export-posts-and-pages' ); ?></strong>
							<span class="iepap-core-radio-card-desc wpsslwp-radio-card-desc"><?php esc_html_e( 'Sync posts and pages into an existing spreadsheet','import-export-posts-and-pages' ); ?></span>
						</div>
					</label>
				</div>
			</div>

			<!-- Existing Spreadsheet section -->
			<div id="section-existing-spreadsheet" class="iepap-core-form-group wpsslwp-form-group" style="<?php echo ( 'existing' === $selected_mode ) ? '' : 'display: none;'; ?>">
				<label class="iepap-core-label wpsslwp-label" for="spreadsheet_id"><?php esc_html_e( 'Select Google Spreadsheet', 'import-export-posts-and-pages' ); ?></label>
				<div class="iepap-core-custom-input-box wpsslwp-custom-input-box">
					<span class="iepap-core-box-lead-icon wpsslwp-box-lead-icon">
						<svg width="22" height="20" viewBox="0 0 87.3 78">
							<path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
							<path d="m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44c-.8 1.4-1.2 2.95-1.2 4.5h27.5z" fill="#00ac47"/>
							<path d="m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z" fill="#ea4335"/>
							<path d="m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z" fill="#00832d"/>
							<path d="m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z" fill="#2684fc"/>
							<path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
						</svg>
					</span>
					<?php
					// The saved spreadsheet stays selectable when the list leaves it out (One-Click cannot open it).
					list( $iepap_core_wizard_options, $iepap_core_wizard_missing ) = IEPAP_CORE_Sheet_Picker::options( $spreadsheets_list, (string) $saved_spreadsheet );
					?>
					<select id="spreadsheet_id" name="spreadsheet_id" class="iepap-core-custom-select wpsslwp-custom-select">
						<option value=""><?php esc_html_e( 'Select Google Spreadsheet', 'import-export-posts-and-pages' ); ?></option>
						<?php foreach ( $iepap_core_wizard_options as $s_id => $s_name ) : ?>
							<?php if ( empty( $s_id ) || 0 === $s_id || '0' === (string) $s_id || 'new' === $s_id ) continue; ?>
							<option value="<?php echo esc_attr( $s_id ); ?>" <?php selected( $saved_spreadsheet, $s_id ); ?>>
								<?php echo esc_html( $s_name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<span class="iepap-core-box-tail-chevron wpsslwp-box-tail-chevron">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
					</span>
				</div>
				<?php
				if ( $iepap_core_wizard_missing ) {
					IEPAP_CORE_Sheet_Picker::notice( IEPAP_CORE_Sheet_Picker::missing_message( $saved_spreadsheet, IEPAP_CORE_Sheet_Picker::title( $saved_spreadsheet ) ) );
				}
				IEPAP_CORE_Sheet_Picker::button(
					'spreadsheet_id',
					/* translators: %s: label of the setup wizard's next button. */
					sprintf( __( 'Click "%s" to use it.', 'import-export-posts-and-pages' ), __( 'Continue to Post Type Sync →', 'import-export-posts-and-pages' ) )
				);
				?>
			</div>

			<!-- Create New Spreadsheet section -->
			<div id="section-new-spreadsheet" class="iepap-core-form-group wpsslwp-form-group" style="<?php echo ( 'new' === $selected_mode ) ? '' : 'display: none;'; ?>">
				<label class="iepap-core-label wpsslwp-label" for="new_spreadsheet_name"><?php esc_html_e( 'New Spreadsheet Name', 'import-export-posts-and-pages' ); ?></label>
				<div class="iepap-core-custom-input-box wpsslwp-custom-input-box">
					<span class="iepap-core-box-lead-icon wpsslwp-box-lead-icon">
						<svg width="22" height="20" viewBox="0 0 87.3 78">
							<path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
							<path d="m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44c-.8 1.4-1.2 2.95-1.2 4.5h27.5z" fill="#00ac47"/>
							<path d="m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z" fill="#ea4335"/>
							<path d="m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z" fill="#00832d"/>
							<path d="m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z" fill="#2684fc"/>
							<path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
						</svg>
					</span>
					<input type="text" id="new_spreadsheet_name" name="new_spreadsheet_name" class="iepap-core-custom-input wpsslwp-custom-input" value="" placeholder="<?php esc_attr_e( 'Enter Spreadsheet Name', 'import-export-posts-and-pages' ); ?>" autocomplete="off" />
				</div>
				<small class="description" style="display: block; margin-top: 6px; color: #64748b; font-size: 13px;">
					<?php esc_html_e( 'A new Google Spreadsheet will be generated in your Google Drive automatically.', 'import-export-posts-and-pages' ); ?>
				</small>
			</div>

			<div class="iepap-core-step-actions wpsslwp-step-actions" style="margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
				<div class="iepap-core-step-actions-left wpsslwp-step-actions-left">
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpsyncsheets-for-core&exit_wizard=1' ), 'iepap_core_exit_wizard' ) ); ?>" class="iepap-core-exit-link wpsslwp-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard?', 'import-export-posts-and-pages' ) ); ?>');">
						<?php esc_html_e( 'Exit Setup Wizard', 'import-export-posts-and-pages' ); ?>
					</a>
				</div>
				<div class="iepap-core-step-actions-right wpsslwp-step-actions-right">
					<a href="?page=wpsyncsheets-for-core&step=api&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary">
						<?php esc_html_e( '← Back', 'import-export-posts-and-pages' ); ?>
					</a>
					<button type="submit" class="iepap-core-button wpsslwp-button wpsslwp-button-primary">
						<?php esc_html_e( 'Continue to Post Type Sync →', 'import-export-posts-and-pages' ); ?>
					</button>
				</div>
			</div>
		</form>
	<?php endif; ?>
</div>
