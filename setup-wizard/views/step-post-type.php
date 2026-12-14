<?php
/**
 * View step: Post Type & Worksheet Configuration for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$state        = IEPAP_CORE_Setup_Wizard_State::get_state();
$saved_sheets = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheets' );
if ( ! is_array( $saved_sheets ) ) {
	$saved_sheets = array();
}

// Stored keys => display labels.
$default_types = array(
	'Posts' => esc_html__( 'Posts', 'import-export-posts-and-pages' ),
	'Pages' => esc_html__( 'Pages', 'import-export-posts-and-pages' ),
);
?>
<div class="iepap-core-wizard-step-content wpsslwp-wizard-step-content" id="iepap-core-step-post-type">
	<h2><?php esc_html_e( 'Default Post Types as Sheets','import-export-posts-and-pages' ); ?></h2>
	<p><?php esc_html_e( 'Enable this option to automatically create customized spreadsheets and sheets for efficient post/page synchronization & seamless functionality.', 'import-export-posts-and-pages' ); ?></p>

	<form id="iepap-core-post-type-form" method="post" action="">
		<div class="default-post-sheet-box" style="display: flex; gap: 20px; margin-bottom: 30px; flex-wrap: wrap;">
			<?php
			foreach ( $default_types as $key => $val ) {
				$is_checked = array_key_exists( $key, $saved_sheets ) ? 'checked' : '';
				if ( empty( $saved_sheets ) ) {
					$is_checked = 'checked';
				}
				$label_id = strtolower( $key );
				?>
				<div class="default-post-sheet" style="width: 225px; padding: 10px 15px; box-shadow: 0px 1px 3px 0px rgba(23, 57, 97, 0.3); border-radius: 5px; display: flex; justify-content: space-between; align-items: center; background: #ffffff; box-sizing: border-box;">
					<div class="postSheet-left">
						<label for="<?php echo esc_attr( $label_id ); ?>" style="font-weight: 500; font-size: 15px; color: #334155; cursor: pointer; margin: 0;">
							<span class="wootextfield"><?php echo $val; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with esc_html__() above. ?></span>
						</label>
					</div>
					<div class="postSheet-right" style="display: flex; align-items: center;">
						<label class="wpsslwp-switch">
							<input type="checkbox" name="iepap_core_sheets[]" value="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $label_id ); ?>" <?php echo esc_html( $is_checked ); ?>>
							<span class="wpsslwp-slider"></span>
						</label>
						<input type="hidden" name="iepap_core_sheets_custom[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $key ); ?>">
					</div>
				</div>
			<?php } ?>
			<!-- Pro: custom post types as sheets (a teaser). -->
			<div class="default-post-sheet disabled-pro-version" data-iepap-core-pro-feature="<?php esc_attr_e( 'Custom Post Types as Sheets', 'import-export-posts-and-pages' ); ?>" style="width: 225px; padding: 10px 15px; box-shadow: 0px 1px 3px 0px rgba(23, 57, 97, 0.3); border-radius: 5px; display: flex; justify-content: space-between; align-items: center; background: #ffffff; box-sizing: border-box;">
				<div class="postSheet-left">
					<span class="wootextfield" style="font-weight: 500; font-size: 15px; color: #334155;"><?php esc_html_e( 'Custom Post Types', 'import-export-posts-and-pages' ); ?></span>
				</div>
				<span class="iepap-core-pro-badge iepap-core-pro-tag"><?php esc_html_e( 'Pro', 'import-export-posts-and-pages' ); ?></span>
			</div>
		</div>

		<div class="iepap-core-step-actions wpsslwp-step-actions">
			<div class="iepap-core-step-actions-left wpsslwp-step-actions-left">
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpsyncsheets-for-core&exit_wizard=1' ), 'iepap_core_exit_wizard' ) ); ?>" class="iepap-core-exit-link wpsslwp-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard?', 'import-export-posts-and-pages' ) ); ?>');">
					<?php esc_html_e( 'Exit Setup Wizard', 'import-export-posts-and-pages' ); ?>
				</a>
			</div>
			<div class="iepap-core-step-actions-right wpsslwp-step-actions-right">
				<a href="?page=wpsyncsheets-for-core&step=database&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary">
					<?php esc_html_e( '← Back', 'import-export-posts-and-pages' ); ?>
				</a>
				<button type="submit" class="iepap-core-button wpsslwp-button wpsslwp-button-primary">
					<?php esc_html_e( 'Continue to Field Mapping →', 'import-export-posts-and-pages' ); ?>
				</button>
			</div>
		</div>
	</form>
</div>
