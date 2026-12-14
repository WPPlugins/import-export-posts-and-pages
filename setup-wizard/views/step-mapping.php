<?php
/**
 * View step: Field Mapping for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$state              = IEPAP_CORE_Setup_Wizard_State::get_state();
$selected_post_type = ! empty( $state['selected_post_type'] ) ? $state['selected_post_type'] : 'post';

// Prepare header fields (same header source as the Settings tab)
$all_fields = IEPAP_CORE_Setting::iepap_core_get_header_label_map();

if ( empty( $all_fields ) ) {
	$all_fields = array(
		'post_title'               => 'Post Title',
		'post_status'              => 'Post Status',
		'post_name'                => 'Post Slug',
		'post_link'                => 'Post Link',
		'post_date'                => 'Created Date',
		'date_modified'            => 'Modified Date',
		'post_excerpt'             => 'Post Excerpt',
		'post_content'             => 'Post Content',
		'raw_image'                => 'Post Featured Image',
		'categories_ids'           => 'Post Categories',
		'tag_ids'                  => 'Post Tags',
		'comment_status'           => 'Allow Comments',
		'ping_status'              => 'Allow Pingbacks & Trackbacks',
		'post_author'              => 'Post Author ID',
		'post_author_display_name' => 'Post Author',
	);
}

$saved_headers = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheet_headers_list' );
$saved_custom  = IEPAP_CORE_Setting::iepap_core_option( 'iepap_core_sheet_headers_list_custom' );
if ( ! is_array( $saved_headers ) || empty( $saved_headers ) ) {
	$saved_headers = array_keys( $all_fields );
	$saved_custom  = array();
}
if ( ! is_array( $saved_custom ) ) {
	$saved_custom = array();
}

// Saved headers are stored as labels (settings format); older wizard saves used keys. Support both.
$label_to_key = array_flip( $all_fields );

// Order fields based on saved mappings order. Sheet headers are always enabled.
$ordered_fields = array();
$displayed_keys = array();
if ( ! empty( $saved_headers ) && is_array( $saved_headers ) ) {
	foreach ( $saved_headers as $h_idx => $field_key ) {
		if ( ! isset( $all_fields[ $field_key ] ) && isset( $label_to_key[ $field_key ] ) ) {
			$field_key = $label_to_key[ $field_key ];
		}
		if ( isset( $all_fields[ $field_key ] ) && ! in_array( $field_key, $displayed_keys, true ) ) {
			$default_label = $all_fields[ $field_key ];
			$custom_label = isset( $saved_custom[ $h_idx ] ) ? $saved_custom[ $h_idx ] : $default_label;
			
			// Fallback: If custom label is equal to the key or matches a default key, use default human-readable label
			if ( isset( $all_fields[ $custom_label ] ) ) {
				$custom_label = $all_fields[ $custom_label ];
			} elseif ( $custom_label === $field_key ) {
				$custom_label = $default_label;
			}

			$ordered_fields[ $field_key ] = array(
				'label'     => $custom_label,
				'is_active' => true,
			);
			$displayed_keys[] = $field_key;
		}
	}
}
foreach ( $all_fields as $field_key => $default_label ) {
	if ( ! in_array( $field_key, $displayed_keys, true ) ) {
		$ordered_fields[ $field_key ] = array(
			'label'     => $default_label,
			'is_active' => true,
		);
	}
}
?>
<div class="iepap-core-wizard-step-content wpsslwp-wizard-step-content" id="iepap-core-step-mapping">
	<div class="td-iepap-core-headers td-wpsslwp-headers">
		<div class="iepap-core-headers wpsslwp_headers">
			<div class="generalSetting-sheet-headers-row">
				<div class="generalSetting-left">
					<h4><?php esc_html_e( 'Sheet Headers', 'import-export-posts-and-pages' ); ?></h4>
					<p><?php esc_html_e( 'All core sheet headers are enabled by default and will stay enabled so your spreadsheet columns remain consistent.', 'import-export-posts-and-pages' ); ?></p>
				</div>
			</div>
			<form id="iepap-core-mapping-form" method="post" action="">
				<input type="hidden" name="iepap_core_total_mapping_fields" value="<?php echo esc_attr( count( $ordered_fields ) ); ?>">

				<ul class="sheet-headers ui-sortable iepap-core-ui-sortable wpsslwp-ui-sortable" id="sortable">
					<?php 
					$i = 0;
					foreach ( $ordered_fields as $key => $data ) : 
						$is_active = $data['is_active'] ? 'checked' : '';
						?>
						<li class="default-form-sheet ui-state-default ui-sortable-handle">
							<div class="orderSheet-left">
								<label for="c_<?php echo esc_attr( $i ); ?>" class="orderSheet-label">
									<span class="contacttextfield"><?php echo esc_html( $data['label'] ); ?></span>
								</label>
							</div>
							<div class="orderSheet-right">
								<span class="ui-icon ui-icon-pencil wpssw-tooltio-link wpss-tooltio-link wpsslwp-tooltio-link disabled-pro-version" data-iepap-core-pro-feature="<?php esc_attr_e( 'Rename Sheet Headers', 'import-export-posts-and-pages' ); ?>">
									<span class="pencil-icon">
										<svg width="12" height="12" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M1.33333 11.6668H2.26667L8.01667 5.91677L7.08333 4.98343L1.33333 10.7334V11.6668ZM10.8667 4.9501L8.03333 2.1501L8.96667 1.21677C9.22222 0.961213 9.53611 0.833435 9.90833 0.833435C10.2806 0.833435 10.5944 0.961213 10.85 1.21677L11.7833 2.1501C12.0389 2.40566 12.1722 2.71399 12.1833 3.0751C12.1944 3.43621 12.0722 3.74455 11.8167 4.0001L10.8667 4.9501ZM9.9 5.93343L2.83333 13.0001H0V10.1668L7.06667 3.1001L9.9 5.93343Z" fill="#64748B" />
										</svg>
									</span>
									<span class="tooltip-text edit-tooltip"><?php esc_html_e( 'Upgrade to Pro', 'import-export-posts-and-pages' ); ?></span>
								</span>
								<label for="c_<?php echo esc_attr( $i ); ?>" style="display:inline-flex; align-items:center; margin:0; cursor:pointer;">
									<input type="hidden" name="active_header_value_<?php echo esc_attr( $i ); ?>" value="1">
									<input type="checkbox" class="wpsslwp_active" id="c_<?php echo esc_attr( $i ); ?>" value="1" checked disabled aria-disabled="true" style="display:none !important;">
									<span class="checkbox-switch-new"></span>
								</label>
								<span class="ui-icon ui-icon-caret-2-n-s wpssw-tooltio-link wpss-tooltio-link wpsslwp-tooltio-link disabled-pro-version" data-iepap-core-pro-feature="<?php esc_attr_e( 'Reorder Sheet Headers', 'import-export-posts-and-pages' ); ?>">
									<svg width="8" height="12" viewBox="0 0 8 12" fill="none" xmlns="http://www.w3.org/2000/svg">
										<path d="M1.95875 11.67C1.55759 11.67 1.21418 11.5272 0.928508 11.2415C0.642836 10.9558 0.5 10.6124 0.5 10.2113C0.5 9.81009 0.642836 9.46668 0.928508 9.18101C1.21418 8.89534 1.55759 8.7525 1.95875 8.7525C2.35991 8.7525 2.70332 8.89534 2.98899 9.18101C3.27466 9.46668 3.4175 9.81009 3.4175 10.2113C3.4175 10.6124 3.27466 10.9558 2.98899 11.2415C2.70332 11.5272 2.35991 11.67 1.95875 11.67ZM6.335 11.67C5.93384 11.67 5.59043 11.5272 5.30476 11.2415C5.01909 10.9558 4.87625 10.6124 4.87625 10.2113C4.87625 9.81009 5.01909 9.46668 5.30476 9.18101C5.59043 8.89534 5.93384 8.7525 6.335 8.7525C6.73616 8.7525 7.07957 8.89534 7.36524 9.18101C7.65091 9.46668 7.79375 9.81009 7.79375 10.2113C7.79375 10.6124 7.65091 10.9558 7.36524 11.2415C7.07957 11.5272 6.73616 11.67 6.335 11.67ZM1.95875 7.29375C1.55759 7.29375 1.21418 7.15091 0.928508 6.86524C0.642836 6.57957 0.5 6.23616 0.5 5.835C0.5 5.43384 0.642836 5.09043 0.928508 4.80476C1.21418 4.51909 1.55759 4.37625 1.95875 4.37625C2.35991 4.37625 2.70332 4.51909 2.98899 4.80476C3.27466 5.09043 3.4175 5.43384 3.4175 5.835C3.4175 6.23616 3.27466 6.57957 2.98899 6.86524C2.70332 7.15091 2.35991 7.29375 1.95875 7.29375ZM6.335 7.29375C5.93384 7.29375 5.59043 7.15091 5.30476 6.86524C5.01909 6.57957 4.87625 6.23616 4.87625 5.835C4.87625 5.43384 5.01909 5.09043 5.30476 4.80476C5.59043 4.51909 5.93384 4.37625 6.335 4.37625C6.73616 4.37625 7.07957 4.51909 7.36524 4.80476C7.65091 5.09043 7.79375 5.43384 7.79375 5.835C7.79375 6.23616 7.65091 6.57957 7.36524 6.86524C7.07957 7.15091 6.73616 7.29375 6.335 7.29375ZM1.95875 2.9175C1.55759 2.9175 1.21418 2.77466 0.928508 2.48899C0.642836 2.20332 0.5 1.85991 0.5 1.45875C0.5 1.05759 0.642836 0.71418 0.928508 0.428508C1.21418 0.142836 1.55759 0 1.95875 0C2.35991 0 2.70332 0.142836 2.98899 0.428508C3.27466 0.71418 3.4175 1.05759 3.4175 1.45875C3.4175 1.85991 3.27466 2.20332 2.98899 2.48899C2.70332 2.77466 2.35991 2.9175 1.95875 2.9175ZM6.335 2.9175C5.93384 2.9175 5.59043 2.77466 5.30476 2.48899C5.01909 2.20332 4.87625 1.85991 4.87625 1.45875C4.87625 1.05759 5.01909 0.71418 5.30476 0.428508C5.59043 0.142836 5.93384 0 6.335 0C6.73616 0 7.07957 0.142836 7.36524 0.428508C7.65091 0.71418 7.79375 1.05759 7.79375 1.45875C7.79375 1.85991 7.65091 2.20332 7.36524 2.48899C7.07957 2.77466 6.73616 2.9175 6.335 2.9175Z" fill="#64748B"/>
									</svg>
									<span class="tooltip-text"><?php esc_html_e( 'Upgrade to Pro', 'import-export-posts-and-pages' ); ?></span>
								</span>
								<input type="hidden" class="header_shortcode" name="header_shortcode_<?php echo esc_attr( $i ); ?>" value="<?php echo esc_attr( $key ); ?>">
								<input type="hidden" class="header_value" name="header_value_<?php echo esc_attr( $i ); ?>" value="<?php echo esc_attr( $data['label'] ); ?>">
							</div>
						</li>
						<?php 
						$i++;
					endforeach; 
					?>
				</ul>

				<div class="iepap-core-step-actions wpsslwp-step-actions" style="margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
					<div class="iepap-core-step-actions-left wpsslwp-step-actions-left">
						<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpsyncsheets-for-core&exit_wizard=1' ), 'iepap_core_exit_wizard' ) ); ?>" class="iepap-core-exit-link wpsslwp-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard?', 'import-export-posts-and-pages' ) ); ?>');">
							<?php esc_html_e( 'Exit Setup Wizard', 'import-export-posts-and-pages' ); ?>
						</a>
					</div>
					<div class="iepap-core-step-actions-right wpsslwp-step-actions-right">
						<a href="?page=wpsyncsheets-for-core&step=post-type&wizard=1" class="iepap-core-button wpsslwp-button wpsslwp-button-secondary">
							<?php esc_html_e( '← Back', 'import-export-posts-and-pages' ); ?>
						</a>
						<button type="submit" class="iepap-core-button wpsslwp-button wpsslwp-button-primary">
							<?php esc_html_e( 'Save & Continue to Settings', 'import-export-posts-and-pages' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>
