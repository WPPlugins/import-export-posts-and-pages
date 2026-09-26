<?php
/**
 * Handling all the Notification calls in WPSyncSheets.
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

if ( ! class_exists( 'IEPAP_CORE_Notification' ) ) :

	/**
	 * Handle Notification for Inline.
	 */
	class IEPAP_CORE_Notification {
		/**
		 * Read a renamed site option with legacy fallback.
		 *
		 * @param string $key Site option key.
		 * @param mixed  $iepap_default Default value.
		 * @return mixed
		 */
		private function iepap_core_get_site_option( $key, $iepap_default = false ) {
			$value = get_site_option( $key, null );
			if ( null !== $value ) {
				return $value;
			}

			if ( 0 === strpos( $key, 'iepap_' ) ) {
				$legacy_value = get_site_option( 'wpss' . '_' . substr( $key, 6 ), null );
				if ( null !== $legacy_value ) {
					return $legacy_value;
				}
			}

			return $iepap_default;
		}

		/**
		 * Update the renamed site option key.
		 *
		 * @param string $key Site option key.
		 * @param mixed  $value Value to store.
		 * @return void
		 */
		private function iepap_core_update_site_option( $key, $value ) {
			update_site_option( $key, $value );
		}

		/**
		 * Class constructor
		 */
		public function __construct() {

			$this->notification_hooks();
		}

		/**
		 * Hook into actions and filters
		 *
		 * @since  1.3.3.5
		 */
		private function notification_hooks() {
			add_action( 'admin_init', array( $this, 'maybe_run_review_notice' ) );
		}

		public function maybe_run_review_notice() {
			global $pagenow;
			// Skip everything unless on the Plugins page.
			if ( 'plugins.php' !== $pagenow ) {
				return;
			}
			$this->iepap_core_review_notice();
		}

		/**
		 * Ask users to review our plugin on wordpress.org
		 *
		 * @since 1.3.3.5
		 * @version 1.3.3.5
		 */
		public function iepap_core_review_notice() {

			$this->iepap_core_review_dismissal();
			$this->iepap_core_review_pending();

			$activation_time  = $this->iepap_core_get_site_option( 'iepap_core_lite_active_time' );
			$review_dismissal = $this->iepap_core_get_site_option( 'iepap_core_lite_review_dismiss' );

			// Update the $review_dismissal value in 1.3.3.5
			if ( 'yes_v2_1_0' === $review_dismissal ) :
				return;
			endif;

			if ( ! $activation_time ) :

				$activation_time = time();
				$this->iepap_core_update_site_option( 'iepap_core_lite_active_time', $activation_time );
			endif;

			// 1296000 = 15 Days in seconds.
			if ( ( time() - $activation_time > 1296000 ) && current_user_can( 'manage_options' ) ) :

				wp_enqueue_style( 'iepap_core_lite_review_style', IEPAP_CORE_URL . 'assets/css/iepap-core-admin-review.css', array(), IEPAP_CORE_VERSION );
				add_action( 'admin_notices', array( $this, 'iepap_core_review_notice_message' ) );
			endif;
		}

		/**
		 * Check and Dismiss review message.
		 *
		 * @since 1.3.3.5
		 * @version 1.3.3.5
		 */
		private function iepap_core_review_dismissal() {
			if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
				return;
			}

			if ( ! isset( $_GET['iepap_core_lite_review_dismiss'] ) ) {
				return;
			}

			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'iepap-core-review-nonce' ) ) {
				return;
			}

			// Update the $review_dismissal value in 1.3.3.5
			$this->iepap_core_update_site_option( 'iepap_core_lite_review_dismiss', 'yes_v2_1_0' );
		}

		/**
		 * Set time to current so review notice will popup after 14 days
		 *
		 * @since 1.3.3.5
		 */
		private function iepap_core_review_pending() {
			if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
				return;
			}

			if ( ! isset( $_GET['iepap_core_lite_review_later'] ) ) {
				return;
			}

			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'iepap-core-review-nonce' ) ) {
				return;
			}

			// Reset Time to current time.
			$this->iepap_core_update_site_option( 'iepap_core_lite_active_time', time() );
		}

		/**
		 * Review notice message
		 *
		 * @since 1.3.3.5
		 * @version 1.3.3.5
		 */
		public function iepap_core_review_notice_message() {

			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			$dismiss_url = wp_nonce_url(
				add_query_arg( 'iepap_core_lite_review_dismiss', 'yes_v2_1_0', $request_uri ),
				'iepap-core-review-nonce'
			);
			$later_url = wp_nonce_url(
				add_query_arg( 'iepap_core_lite_review_later', 'yes', $request_uri ),
				'iepap-core-review-nonce'
			);
			?>

			<div class="wpss-core-review-notice notice ">
				<div class="wpss-core-review-thumbnail">
				<img src="<?php echo esc_url( IEPAP_CORE_URL . 'assets/images/logo.svg' ); ?>" alt="<?php esc_attr_e( 'WPSyncSheets logo', 'import-export-posts-and-pages' ); ?>">
				</div>
				<div class="wpss-core-review-text">
					<h3><?php esc_html_e( 'Leave a Review?', 'import-export-posts-and-pages' ); ?></h3>
					<p><?php esc_html_e( 'We hope you\'ve enjoyed using Import Export Posts and Pages! Would you consider leaving us a review on WordPress.org?', 'import-export-posts-and-pages' ); ?></p>
					<ul class="wpss-core-review-ul">
						<li><a href="https://wordpress.org/support/plugin/import-export-posts-and-pages/reviews/" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-external"></span><?php esc_html_e( 'Sure! I\'d love to!', 'import-export-posts-and-pages' ); ?></a></li>
						<li><a href="<?php echo esc_url( $dismiss_url ); ?>"><span class="dashicons dashicons-smiley"></span><?php esc_html_e( 'I\'ve already left a review', 'import-export-posts-and-pages' ); ?></a></li>
						<li><a href="<?php echo esc_url( $later_url ); ?>"><span class="dashicons dashicons-calendar-alt"></span><?php esc_html_e( 'Maybe later', 'import-export-posts-and-pages' ); ?></a></li>
						<li><a href="<?php echo esc_url( $dismiss_url ); ?>"><span class="dashicons dashicons-dismiss"></span><?php esc_html_e( 'Never show again', 'import-export-posts-and-pages' ); ?></a></li>
					</ul>
				</div>
			</div>
			<?php
		}
	}
endif;
new IEPAP_CORE_Notification();
