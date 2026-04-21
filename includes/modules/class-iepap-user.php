<?php
/**
 * Main WPSyncSheets_For_User namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
if ( ! class_exists( 'IEPAP_User' ) ) :
	/**
	 * Class IEPAP_User.
	 */
	class IEPAP_User extends IEPAP_CORE_Setting {
		/**
		 * Initialization
		 */
		public function __construct() {
		}
	}
	new IEPAP_User();
endif;
