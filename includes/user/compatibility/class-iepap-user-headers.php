<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

if ( ! class_exists( 'IEPAP_User_Headers' ) ) :
	/**
	 * Class IEPAP_User_Headers.
	 */
	class IEPAP_User_Headers extends IEPAP_User_Utils {
		/**
		 * Store header list.
		 *
		 * @var array $iepap_headers.
		 */
		public static $iepap_headers = array();

		/**
		 * Class Contructor.
		 */
		public function __construct() {
			$this->prepare_headers();
			add_filter( 'iepap_core_user_headers', __CLASS__ . '::get_header_list', 10, 1 );
		}

		/**
		 * Prepare Header List.
		 */
		protected function prepare_headers() {
			self::$iepap_headers = array(
				'user_login'          => 'User Username',
				'role'                => 'User Role',
				'first_name'          => 'User First Name',
				'last_name'           => 'User Last Name',
				'nickname'            => 'User Nickname',
				'user_email'          => 'User Email',
				'user_url'            => 'User Website',
				'description'         => 'User Biographical Info',
				'profile_image'       => 'User Profile Image',
			);

			// Conditionally add WooCommerce billing/shipping fields if WooCommerce is active
			if ( IEPAP_CORE_Dependencies::iepap_core_is_woocommerce_active() ) {
				$woo_fields = array(
					'billing_first_name'  => 'Billing First Name',
					'billing_last_name'   => 'Billing Last Name',
					'billing_company'     => 'Billing Company Name',
					'billing_address_1'   => 'Billing Address 1',
					'billing_address_2'   => 'Billing Address 2',
					'billing_city'        => 'Billing City',
					'billing_postcode'    => 'Billing Postcode / ZIP',
					'billing_country'     => 'Billing Country',
					'billing_state'       => 'Billing State',
					'billing_phone'       => 'Billing Phone Number',
					'billing_email'       => 'Billing Email',
					'shipping_first_name' => 'Shipping First Name',
					'shipping_last_name'  => 'Shipping Last Name',
					'shipping_company'    => 'Shipping Company Name',
					'shipping_address_1'  => 'Shipping Address 1',
					'shipping_address_2'  => 'Shipping Address 2',
					'shipping_city'       => 'Shipping City',
					'shipping_postcode'   => 'Shipping Postcode / ZIP',
					'shipping_country'    => 'Shipping Country',
					'shipping_state'      => 'Shipping State',
				);

				self::$iepap_headers = array_merge( self::$iepap_headers, $woo_fields );

			}

		}

		/**
		 * Get Header List.
		 *
		 * @param array $headers .
		 */
		public static function get_header_list( $headers = array() ) {
			if ( ! empty( self::$iepap_headers ) ) {
				$headers['IEPAP_User_Headers'] = self::$iepap_headers;
			}
			return $headers;
		}
	}
	new IEPAP_User_Headers();
endif;
