<?php
/**
 * Setup Wizard Master Layout View for Import Export Posts and Pages (Core)
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended

$state        = IEPAP_CORE_Setup_Wizard_State::get_state();
$current_step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : ( isset( $state['current_step'] ) ? $state['current_step'] : 'api' );
// Steps whose prerequisites are not met fall back to the first incomplete step.
$current_step = IEPAP_CORE_Setup_Wizard::get_allowed_step( $current_step );

$steps = array(
	'api'       => esc_html__( 'API Integration', 'import-export-posts-and-pages' ),
	'database'  => esc_html__( 'Spreadsheet Setup', 'import-export-posts-and-pages' ),
	'post-type' => esc_html__( 'Post Type Sync', 'import-export-posts-and-pages' ),
	'mapping'   => esc_html__( 'Field Mapping', 'import-export-posts-and-pages' ),
	'settings'  => esc_html__( 'Settings', 'import-export-posts-and-pages' ),
	'testing'   => esc_html__( 'Testing', 'import-export-posts-and-pages' ),
	'complete'  => esc_html__( 'Complete', 'import-export-posts-and-pages' ),
);

// Map step list to indices for progress bar calculations
$step_keys     = array_keys( $steps );
$current_index = array_search( $current_step, $step_keys, true );
if ( false === $current_index ) {
	$current_index = 0;
	$current_step  = $step_keys[0];
}
$total_steps   = count( $steps );
$progress      = $total_steps > 1 ? round( ( $current_index / ( $total_steps - 1 ) ) * 100 ) : 0;

// Dynamic connecting line offset: Formula: 100% / ( 2 * total_steps )
// e.g. 7 steps = 7.14%
$step_offset   = $total_steps > 1 ? round( 100 / ( 2 * $total_steps ), 2 ) : 0;
?>
<div class="iepap-core-setup-wizard-overlay wpsslwp-setup-wizard-overlay step-<?php echo esc_attr( $current_step ); ?>">
	<div class="iepap-core-setup-wizard-container wpsslwp-setup-wizard-container step-<?php echo esc_attr( $current_step ); ?>">
		<header class="iepap-core-setup-wizard-header wpsslwp-setup-wizard-header">
			<!-- Brand Logo -->
			<div class="iepap-core-setup-wizard-brand wpsslwp-setup-wizard-brand">
				<img src="<?php echo esc_url( IEPAP_CORE_URL . 'assets/images/logo.svg' ); ?>" alt="<?php esc_attr_e( 'WPSyncSheets logo', 'import-export-posts-and-pages' ); ?>" class="iepap-core-logo wpsslwp-logo" />
			</div>
			
			<!-- Stepper Navigation -->
			<div class="iepap-core-setup-wizard-steps-wrapper wpsslwp-setup-wizard-steps-wrapper">
				<!-- Connecting Progress Bar (Placed OUTSIDE <ul> for valid HTML) -->
				<div class="iepap-core-setup-wizard-progress-bar-container wpsslwp-setup-wizard-progress-bar-container" style="left: <?php echo esc_attr( $step_offset ); ?>%; right: <?php echo esc_attr( $step_offset ); ?>%;">
					<div class="iepap-core-setup-wizard-progress-bar wpsslwp-setup-wizard-progress-bar" style="width: <?php echo esc_attr( $progress ); ?>%;"></div>
				</div>

				<ul class="iepap-core-setup-wizard-steps wpsslwp-setup-wizard-steps">
					<?php
					$index = 0;
					foreach ( $steps as $key => $label ) {
						$classes = array( 'iepap-core-wizard-step', 'wpsslwp-wizard-step' );
						if ( $index < $current_index || ( $key === 'complete' && $current_step === 'complete' ) ) {
							$classes[] = 'completed';
						} elseif ( $key === $current_step ) {
							$classes[] = 'active';
						}
						?>
						<li class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
							<span class="step-badge">
								<?php if ( $index < $current_index || ( $key === 'complete' && $current_step === 'complete' ) ) : ?>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;"><polyline points="20 6 9 17 4 12"></polyline></svg>
								<?php else : ?>
									<?php echo esc_html( $index + 1 ); ?>
								<?php endif; ?>
							</span>
							<span class="step-label"><?php echo esc_html( $label ); ?></span>
						</li>
						<?php
						$index++;
					}
					?>
				</ul>
			</div>

			<!-- Header Action Links -->
			<div class="iepap-core-setup-wizard-header-actions wpsslwp-setup-wizard-header-actions">
				<ul class="iepap-core-wizard-action-links wpsslwp-wizard-action-links">
					<li>
						<a target="_blank" href="<?php echo esc_url( defined( 'IEPAP_CORE_DOCS_LINK' ) ? IEPAP_CORE_DOCS_LINK : IEPAP_CORE_DOC_MENU_URL ); ?>" class="iepap-core-wizard-action-btn wpsslwp-wizard-action-btn" aria-label="<?php esc_attr_e( 'Documentation', 'import-export-posts-and-pages' ); ?>">
							<svg width="18" height="20" viewBox="0 0 15 19" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M4.61806 7.6H5.54167C5.78662 7.6 6.02155 7.49991 6.19476 7.32175C6.36797 7.14359 6.46528 6.90196 6.46528 6.65C6.46528 6.39804 6.36797 6.15641 6.19476 5.97825C6.02155 5.80009 5.78662 5.7 5.54167 5.7H4.61806C4.3731 5.7 4.13817 5.80009 3.96496 5.97825C3.79175 6.15641 3.69444 6.39804 3.69444 6.65C3.69444 6.90196 3.79175 7.14359 3.96496 7.32175C4.13817 7.49991 4.3731 7.6 4.61806 7.6ZM4.61806 9.5C4.3731 9.5 4.13817 9.60009 3.96496 9.77825C3.79175 9.95641 3.69444 10.198 3.69444 10.45C3.69444 10.702 3.79175 10.9436 3.96496 11.1218C4.13817 11.2999 4.3731 11.4 4.61806 11.4H10.1597C10.4047 11.4 10.6396 11.2999 10.8128 11.1218C10.986 10.9436 11.0833 10.702 11.0833 10.45C11.0833 10.198 10.986 9.95641 10.8128 9.77825C10.6396 9.60009 10.4047 9.5 10.1597 9.5H4.61806ZM14.7778 6.593C14.7682 6.50573 14.7496 6.41975 14.7224 6.3365V6.251C14.678 6.15332 14.6187 6.06353 14.5469 5.985L9.00521 0.285C8.92886 0.211105 8.84156 0.150177 8.7466 0.1045C8.71903 0.100472 8.69104 0.100472 8.66347 0.1045C8.56965 0.0491542 8.46603 0.013627 8.35868 0H2.77083C2.03596 0 1.33119 0.300267 0.811558 0.834746C0.291926 1.36922 0 2.09413 0 2.85V16.15C0 16.9059 0.291926 17.6308 0.811558 18.1653C1.33119 18.6997 2.03596 19 2.77083 19H12.0069C12.7418 19 13.4466 18.6997 13.9662 18.1653C14.4859 17.6308 14.7778 16.9059 14.7778 16.15V6.65C14.7778 6.65 14.7778 6.65 14.7778 6.593ZM9.23611 3.2395L11.6283 5.7H10.1597C9.91477 5.7 9.67984 5.59991 9.50663 5.42175C9.33342 5.24359 9.23611 5.00196 9.23611 4.75V3.2395ZM12.9306 16.15C12.9306 16.402 12.8332 16.6436 12.66 16.8218C12.4868 16.9999 12.2519 17.1 12.0069 17.1H2.77083C2.52588 17.1 2.29095 16.9999 2.11774 16.8218C1.94453 16.6436 1.84722 16.402 1.84722 16.15V2.85C1.84722 2.59804 1.94453 2.35641 2.11774 2.17825C2.29095 2.00009 2.52588 1.9 2.77083 1.9H7.38889V4.75C7.38889 5.50587 7.68081 6.23078 8.20045 6.76525C8.72008 7.29973 9.42485 7.6 10.1597 7.6H12.9306V16.15ZM10.1597 13.3H4.61806C4.3731 13.3 4.13817 13.4001 3.96496 13.5782C3.79175 13.7564 3.69444 13.998 3.69444 14.25C3.69444 14.502 3.79175 14.7436 3.96496 14.9218C4.13817 15.0999 4.3731 15.2 4.61806 15.2H10.1597C10.4047 15.2 10.6396 15.0999 10.8128 14.9218C10.986 14.7436 11.0833 14.502 11.0833 14.25C11.0833 13.998 10.986 13.7564 10.8128 13.5782C10.6396 13.4001 10.4047 13.3 10.1597 13.3Z" fill="#464D58" />
							</svg>
							<span class="tooltip-text"><?php esc_html_e( 'Documentation', 'import-export-posts-and-pages' ); ?></span>
						</a>
					</li>
					<li>
						<a target="_blank" href="<?php echo esc_url( defined( 'IEPAP_CORE_SUPPORT_URL' ) ? IEPAP_CORE_SUPPORT_URL : 'https://www.wpsyncsheets.com/support-tickets/' ); ?>" class="iepap-core-wizard-action-btn wpsslwp-wizard-action-btn" aria-label="<?php esc_attr_e( 'Support', 'import-export-posts-and-pages' ); ?>">
							<svg width="19" height="20" viewBox="0 0 19 19" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M13.2708 2.87C13.5005 3.00037 13.7724 3.03464 14.0273 2.96532C14.2821 2.896 14.4992 2.72873 14.6311 2.5C14.7403 2.30736 14.9104 2.15639 15.1146 2.07078C15.3188 1.98517 15.5457 1.96975 15.7597 2.02694C15.9736 2.08414 16.1626 2.21071 16.2968 2.38681C16.4311 2.56291 16.5031 2.77858 16.5015 3C16.5015 3.26522 16.3961 3.51957 16.2086 3.70711C16.021 3.89464 15.7666 4 15.5013 4C15.236 4 14.9816 4.10536 14.794 4.29289C14.6065 4.48043 14.5011 4.73478 14.5011 5C14.5011 5.26522 14.6065 5.51957 14.794 5.70711C14.9816 5.89464 15.236 6 15.5013 6C16.0279 5.99966 16.5452 5.86075 17.0011 5.59723C17.4571 5.33371 17.8356 4.95486 18.0987 4.49875C18.3618 4.04264 18.5002 3.52533 18.5 2.9988C18.4998 2.47227 18.361 1.95507 18.0975 1.49917C17.834 1.04326 17.4552 0.664718 16.9991 0.401563C16.5429 0.138409 16.0255 -8.42941e-05 15.4989 3.84915e-08C14.9723 8.43711e-05 14.4549 0.138743 13.9989 0.402044C13.5428 0.665344 13.1641 1.04401 12.9008 1.5C12.8346 1.61413 12.7917 1.74022 12.7745 1.871C12.7574 2.00178 12.7662 2.13466 12.8006 2.262C12.835 2.38934 12.8943 2.50862 12.975 2.61297C13.0557 2.71732 13.1562 2.80467 13.2708 2.87ZM17.5717 10C17.3092 9.96593 17.0438 10.0373 16.8338 10.1985C16.6239 10.3597 16.4864 10.5976 16.4515 10.86C16.2416 12.5552 15.419 14.1151 14.1386 15.246C12.8583 16.3769 11.2085 17.0007 9.50006 17H3.90889L4.55903 16.35C4.74532 16.1626 4.84988 15.9092 4.84988 15.645C4.84988 15.3808 4.74532 15.1274 4.55903 14.94C3.58378 13.9611 2.92007 12.7156 2.65153 11.3603C2.38298 10.005 2.52159 8.60052 3.04992 7.32383C3.57824 6.04714 4.47263 4.95532 5.62044 4.18589C6.76825 3.41646 8.11813 3.00384 9.50006 3C9.76533 3 10.0197 2.89464 10.2073 2.70711C10.3949 2.51957 10.5003 2.26522 10.5003 2C10.5003 1.73478 10.3949 1.48043 10.2073 1.29289C10.0197 1.10536 9.76533 0.999999 9.50006 0.999999C7.80894 1.00705 6.15401 1.49024 4.72486 2.39419C3.29571 3.29815 2.15016 4.58632 1.41944 6.11112C0.688721 7.63592 0.40239 9.33568 0.593251 11.0157C0.784113 12.6956 1.44445 14.2879 2.4986 15.61L0.788246 17.29C0.64946 17.4306 0.555444 17.6092 0.518062 17.8032C0.48068 17.9972 0.501607 18.1979 0.578203 18.38C0.653238 18.5626 0.780663 18.7189 0.944417 18.8293C1.10817 18.9396 1.30093 18.999 1.49839 19H9.50006C11.692 19.0003 13.8087 18.201 15.4531 16.7521C17.0975 15.3031 18.1567 13.3041 18.4319 11.13C18.4502 10.9993 18.4424 10.8662 18.409 10.7385C18.3756 10.6107 18.3172 10.4909 18.2373 10.3858C18.1573 10.2808 18.0573 10.1926 17.9431 10.1264C17.8289 10.0602 17.7026 10.0172 17.5717 10ZM15.8814 7.07C15.6993 6.98945 15.4973 6.96508 15.3013 7L15.1212 7.06L14.9412 7.15L14.7912 7.28C14.7012 7.37215 14.6299 7.48081 14.5811 7.6C14.522 7.72473 14.4945 7.86212 14.5011 8C14.4982 8.13337 14.522 8.26597 14.5711 8.39C14.6228 8.51002 14.6976 8.61873 14.7912 8.71C14.8846 8.80268 14.9955 8.87601 15.1173 8.92577C15.2392 8.97553 15.3697 9.00076 15.5013 9C15.7666 9 16.021 8.89464 16.2086 8.70711C16.3961 8.51957 16.5015 8.26522 16.5015 8C16.5049 7.86882 16.4775 7.73868 16.4215 7.62C16.314 7.37971 16.1217 7.18745 15.8814 7.08V7.07Z" fill="#464D58" />
							</svg>
							<span class="tooltip-text"><?php esc_html_e( 'Support', 'import-export-posts-and-pages' ); ?></span>
						</a>
					</li>
					<li>
						<a href="#" class="iepap-core-wizard-action-btn wpsslwp-wizard-action-btn whatsNew-toggle" aria-label="<?php esc_attr_e( 'Changelog', 'import-export-posts-and-pages' ); ?>">
							<svg width="18" height="19" viewBox="0 0 17 18" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M15.6111 1.5157e-07C15.4944 -6.7285e-05 15.3787 0.0231658 15.2709 0.0683712C15.163 0.113577 15.065 0.179867 14.9824 0.263454C14.8999 0.34704 14.8344 0.446282 14.7897 0.555505C14.7451 0.664729 14.7222 0.781791 14.7222 0.9V1.47305C13.9725 2.41418 13.025 3.17422 11.9487 3.69785C10.8723 4.22147 9.69415 4.4955 8.5 4.5H3.16667C2.45966 4.50078 1.78183 4.7855 1.2819 5.29167C0.781971 5.79785 0.500772 6.48415 0.5 7.2V9C0.500772 9.71584 0.781971 10.4021 1.2819 10.9083C1.78183 11.4145 2.45966 11.6992 3.16667 11.7H3.5967L1.46094 16.7458C1.4029 16.8826 1.37934 17.0319 1.39237 17.1803C1.40539 17.3286 1.45461 17.4714 1.53558 17.5957C1.61656 17.7201 1.72677 17.8221 1.85631 17.8927C1.98585 17.9632 2.13068 18.0001 2.27778 18H5.83333C6.00734 18.0001 6.17753 17.9484 6.32276 17.8514C6.46799 17.7543 6.58185 17.6162 6.65018 17.4542L9.07129 11.7342C10.1652 11.8155 11.231 12.123 12.203 12.6377C13.1749 13.1524 14.0323 13.8634 14.7222 14.7268V15.3C14.7222 15.5387 14.8159 15.7676 14.9826 15.9364C15.1493 16.1052 15.3754 16.2 15.6111 16.2C15.8469 16.2 16.073 16.1052 16.2396 15.9364C16.4063 15.7676 16.5 15.5387 16.5 15.3V0.9C16.5001 0.781791 16.4771 0.664728 16.4325 0.555504C16.3878 0.44628 16.3224 0.347037 16.2398 0.263451C16.1572 0.179865 16.0592 0.113574 15.9514 0.0683688C15.8435 0.0231639 15.7279 -6.84694e-05 15.6111 1.5157e-07ZM3.16667 9.9C2.93097 9.89984 2.70497 9.80497 2.5383 9.63622C2.37164 9.46747 2.27794 9.23864 2.27778 9V7.2C2.27794 6.96135 2.37164 6.73253 2.5383 6.56378C2.70497 6.39504 2.93097 6.30016 3.16667 6.3H4.05556V9.9H3.16667ZM5.2474 16.2H3.62587L5.53038 11.7H7.15191L5.2474 16.2ZM14.7222 12.1696C12.9696 10.7077 10.7708 9.90565 8.5 9.89995H5.83333V6.29995H8.5C10.7709 6.29408 12.9696 5.4919 14.7222 4.02985V12.1696Z" fill="#464D58" />
							</svg>
							<span class="tooltip-text"><?php esc_html_e( 'Changelog', 'import-export-posts-and-pages' ); ?></span>
						</a>
					</li>
				</ul>

				<!-- Change Log Slide-over Drawer -->
				<div class="whatsNew-block">
					<div class="block-header">
						<h3><?php echo esc_html__( 'Changelog', 'import-export-posts-and-pages' ); ?></h3>
						<button type="button" class="close-block" aria-label="<?php esc_attr_e( 'Close', 'import-export-posts-and-pages' ); ?>">
							<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true" class="h-6 w-6">
								<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
							</svg>
						</button>
					</div>
					<div class="wpssw-block-content changeLog-conntent">
						<?php
						$changelog = \IEPAP_Core_Plugin_Settings::iepap_core_get_plugin_changelog( IEPAP_CORE_PLUGIN_PATH );
						echo wp_kses_post( $changelog );
						?>
					</div>
				</div>
				<div class="whatsNew-backdrop"></div>
			</div>
		</header>

		<main class="iepap-core-setup-wizard-body wpsslwp-setup-wizard-body">
			<?php
			$view_file = plugin_dir_path( __FILE__ ) . 'step-' . $current_step . '.php';
			if ( file_exists( $view_file ) ) {
				include $view_file;
			} else {
				echo '<p>' . esc_html__( 'Invalid step view.', 'import-export-posts-and-pages' ) . '</p>';
			}
			?>
		</main>
	</div>
</div>
