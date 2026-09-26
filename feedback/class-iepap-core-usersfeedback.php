<?php

namespace WPSyncSheetsCore\Feedback;

// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit;
}

class IEPAP_CORE_UsersFeedback
{

	private $plugin_url = IEPAP_CORE_URL;
	private $plugin_version = IEPAP_CORE_VERSION;
	private $plugin_name = 'Import Export Posts and Pages';
	private $plugin_slug = 'import-export-posts-and-pages';
	private $plugin_download_id = IEPAP_CORE_PLUGIN_ITEM_ID;
	private $plugin_type = 'lite';
	private $ajax_action = 'iepap_core_submit_deactivation_response';

	public function __construct()
	{
		add_action('admin_enqueue_scripts', array($this, 'enqueue_feedback_scripts'));
		add_action('wp_ajax_' . $this->ajax_action, array($this, 'submit_deactivation_response'));
		add_action('admin_init', array($this, 'on_init'));
	}

	public function on_init()
	{
		add_action('admin_head', array($this, 'show_deactivate_feedback_popup'));
	}

	/*
	 |-----------------------------------------------------------------|
	 |   Enqueue all scripts and styles to required page only          |
	 |-----------------------------------------------------------------|
	 */
	public function enqueue_feedback_scripts()
	{
		$screen = get_current_screen();
		if (isset($screen) && 'plugins' === $screen->id) {
			$script_handle = esc_attr($this->plugin_slug . '-feedback-script');
			wp_enqueue_script(
				$script_handle,
				esc_url($this->plugin_url . 'feedback/js/admin-feedback.js?core'),
				array('jquery'),
				esc_attr($this->plugin_version),
				true
			);
			wp_localize_script(
				$script_handle,
				'iepapCoreFeedback',
				array(
					'ajaxAction' => $this->ajax_action,
					'i18n'       => array(
						'clarification' => __( 'We would appreciate further clarification.', 'import-export-posts-and-pages' ),
						'consent'       => __( 'Please provide your consent to proceed.', 'import-export-posts-and-pages' ),
						'deactivating'  => __( 'Deactivating...', 'import-export-posts-and-pages' ),
						'deactivated'   => __( 'Deactivated', 'import-export-posts-and-pages' ),
					),
				)
			);
			wp_enqueue_style(
				esc_attr($this->plugin_slug . '-feedback-style'),
				esc_url($this->plugin_url . 'feedback/css/admin-feedback.css'),
				null,
				esc_attr($this->plugin_version)
			);
		}
	}

	/*
	 |-----------------------------------------------------------------|
	 |   HTML for creating feedback popup form                         |
	 |-----------------------------------------------------------------|
	 */
	public function show_deactivate_feedback_popup()
	{

		$screen = get_current_screen();
		if (!isset($screen) || 'plugins' !== $screen->id) {
			return;
		}

		$deactivate_reasons = self::get_deactivate_reasons_arr();
		?>
		<div id="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-wrapper" class="hide-feedback-popup">
			<div class="<?php echo esc_attr($this->plugin_slug); ?>-deactivation-container">
				<div class="<?php echo esc_attr($this->plugin_slug); ?>-deactivation-response">
					<div id="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-header">
						<div class="<?php echo esc_attr($this->plugin_slug); ?>-form-title--icon-wrapper">
							<img class="<?php echo esc_attr($this->plugin_slug); ?>-icon"
								src="<?php echo esc_url( IEPAP_CORE_URL . 'feedback/images/deactive-header-logo.png' ); ?>"
								alt="<?php echo esc_attr__('Header Logo', 'import-export-posts-and-pages'); ?>">
							<h2 class="<?php echo esc_attr($this->plugin_slug); ?>-title">
								<?php echo esc_html__('Quick Feedback', 'import-export-posts-and-pages'); ?></h2>
						</div>
						<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
							stroke="currentColor"
							class="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-close">
							<path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"></path>
						</svg>
					</div>
					<div id="<?php echo esc_attr($this->plugin_slug); ?>-loader-wrapper">
						<div class="<?php echo esc_attr($this->plugin_slug); ?>-loader-container">
							<img class="<?php echo esc_attr($this->plugin_slug); ?>-preloader"
								src="<?php echo esc_url($this->plugin_url . 'feedback/images/preloader.gif'); ?>" alt="">
						</div>
					</div>
					<div id="<?php echo esc_attr($this->plugin_slug); ?>-form-wrapper"
						class="<?php echo esc_attr($this->plugin_slug); ?>-form-wrapper-cls">
						<form id="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-form" method="post">
							<?php wp_nonce_field('iepap_core_deactivate_feedback_nonce', esc_attr($this->plugin_slug . '-wpnonce')); ?>
							<input type="hidden" name="action" value="<?php echo esc_attr( $this->ajax_action ); ?>" />
							<div id="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-form-caption">
								<?php echo esc_html__('If you have a moment, please share why you are deactivating this plugin.', 'import-export-posts-and-pages'); ?>
							</div>
							<div id="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-form-body">
								<?php
								foreach ($deactivate_reasons as $reason_key => $reason):
									?>
									<div
										class="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-input-wrapper">
										<input
											id="<?php echo esc_attr($this->plugin_slug . '-deactivate-feedback-' . $reason_key); ?>"
											class="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-input"
											type="radio" name="reason_key" value="<?php echo esc_attr($reason_key); ?>" />
										<label
											for="<?php echo esc_attr($this->plugin_slug . '-deactivate-feedback-' . $reason_key); ?>"
											class="<?php echo esc_attr($this->plugin_slug); ?>-deactivate-feedback-dialog-label"><?php echo esc_html($reason['title']); ?></label>
										<?php if (!empty($reason['input_placeholder'])): ?>
											<textarea class="<?php echo esc_attr($this->plugin_slug); ?>-feedback-text"
												name="reason_<?php echo esc_attr($reason_key); ?>"
												placeholder="<?php echo esc_attr($reason['input_placeholder']); ?>"></textarea>
										<?php endif; ?>
										<?php if (!empty($reason['alert'])): ?>
											<div class="<?php echo esc_attr($this->plugin_slug); ?>-feedback-text">
												<?php echo esc_html($reason['alert']); ?></div>
											<?php
										endif; ?>
									</div>
									<?php
								endforeach; ?>
								<input class="<?php echo esc_attr($this->plugin_slug); ?>-GDPR-data-notice"
									id="<?php echo esc_attr($this->plugin_slug); ?>-GDPR-data-notice" type="checkbox">
								<label
									for="<?php echo esc_attr($this->plugin_slug); ?>-GDPR-data-notice"><?php echo esc_html__('I consent to WPSyncSheets plugins collecting all the information I submit through this form and using it to respond to my inquiry.', 'import-export-posts-and-pages'); ?></label>
								<div class="<?php echo esc_attr($this->plugin_slug); ?>-uninstall-feedback-privacy-policy">
									<?php echo esc_html__('Your feedback, admin email address and site URL will be sent to WPSyncSheets so we can respond.', 'import-export-posts-and-pages'); ?>
									<a href="<?php echo esc_url('https://www.wpsyncsheets.com/privacy-policy/'); ?>"
										target="_blank"><?php echo esc_html__('Privacy Policy', 'import-export-posts-and-pages'); ?></a>
								</div>
								<div class="<?php echo esc_attr($this->plugin_slug); ?>-required-field-messages"></div>
							</div>
							<div class="<?php echo esc_attr($this->plugin_slug); ?>-plugin-popup-button-wrapper">
								<a class="<?php echo esc_attr($this->plugin_slug); ?>-button"
									id="<?php echo esc_attr($this->plugin_slug); ?>-plugin-submitNdeactivate"><?php echo esc_html__('Submit and Deactivate', 'import-export-posts-and-pages'); ?></a>
								<a class="<?php echo esc_attr($this->plugin_slug); ?>-button"
									id="<?php echo esc_attr($this->plugin_slug); ?>-plugin-skipNdeactivate"><?php echo esc_html__('Skip and Deactivate', 'import-export-posts-and-pages'); ?></a>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function submit_deactivation_response()
	{
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'import-export-posts-and-pages' ) ), 403 );
		}

		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'iepap_core_deactivate_feedback_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid nonce.', 'import-export-posts-and-pages' ) ), 403 );
		}

		if ( empty( $_POST['consent'] ) || '1' !== sanitize_text_field( wp_unslash( $_POST['consent'] ) ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please provide your consent to proceed.', 'import-export-posts-and-pages' ) ), 400 );
		}

		$reason = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$deactivate_reasons = self::get_deactivate_reasons_arr();
		$deativation_reason = array_key_exists( $reason, $deactivate_reasons ) ? $reason : 'other';
		$sanitized_message = $message ? $message : 'N/A';
		$admin_email = sanitize_email( get_option( 'admin_email' ) );
		$site_url = site_url();
		$feedback_url = 'https://feedback.wpsyncsheets.com/wp-json/wpssplugins-feedback/v1/feedback';

		$response = wp_remote_post(
			$feedback_url,
			array(
				'timeout' => 30,
				'body' => array(
					'plugin_version' => $this->plugin_version,
					'plugin_name' => $this->plugin_name,
					'plugin_download_id' => $this->plugin_download_id,
					'plugin_type' => $this->plugin_type,
					'plugin_slug' => $this->plugin_slug,
					'reason' => $deativation_reason,
					'review' => $sanitized_message,
					'email' => $admin_email,
					'domain' => $site_url,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ), 500 );
		}

		wp_send_json_success();
	}

	public function get_deactivate_reasons_arr()
	{
		$deactivate_reasons = array(
			'didnt_work_as_expected' => array(
				'title' => __('The plugin didn\'t work as expected', 'import-export-posts-and-pages'),
				'input_placeholder' => __('What did you expect?', 'import-export-posts-and-pages'),
			),
			'found_a_better_plugin' => array(
				'title' => __('I found a better plugin', 'import-export-posts-and-pages'),
				'input_placeholder' => __('Please tell us which plugin', 'import-export-posts-and-pages'),
			),
			'couldnt_get_the_plugin_to_work' => array(
				'title' => __('The plugin is not working', 'import-export-posts-and-pages'),
				'input_placeholder' => __('Please describe the issue so we can fix it for other users.', 'import-export-posts-and-pages'),
			),
			'temporary_deactivation' => array(
				'title' => __('It\'s a temporary deactivation', 'import-export-posts-and-pages'),
				'input_placeholder' => '',
			),
			'other' => array(
				'title' => __('Other', 'import-export-posts-and-pages'),
				'input_placeholder' => __('Please share the reason', 'import-export-posts-and-pages'),
			),
		);
		return $deactivate_reasons;
	}
}

new IEPAP_CORE_UsersFeedback();
