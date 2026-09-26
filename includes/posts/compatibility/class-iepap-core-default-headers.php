<?php
/**
 * Main WPSyncSheetsCore namespace.
 *
 * @since 1.0.0
 * @package wpsyncsheets-import-export-posts-and-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
if ( ! class_exists( 'IEPAP_CORE_Default_Headers' ) ) :
	/**
	 * Class IEPAP_CORE_Default_Headers.
	 */
	class IEPAP_CORE_Default_Headers extends IEPAP_CORE_Utils {
		/**
		 * Store header list.
		 *
		 * @var array $iepap_core_headers.
		 */
		public static $iepap_core_headers = array();
		/**
		 * Class Contructor.
		 */
		public function __construct() {
			$this->prepare_headers();

			add_filter( 'iepap_core_headers', __CLASS__ . '::get_header_list', 10, 1 );
		}
		/**
		 * Prepare Header List.
		 */
		protected function prepare_headers() {

			$headers                 = array(
				'post_title'     => 'Post Title',
				'post_status'    => 'Post Status',
				'post_name'      => 'Post Slug',
				'post_link'      => 'Post Link',
				'post_date'      => 'Created Date',
				'date_modified'  => 'Modified Date',
				'post_excerpt'   => 'Post Excerpt',
				'post_content'   => 'Post Content',
				'raw_image'      => 'Post Featured Image',
				'categories_ids' => 'Post Categories',
				'tag_ids'        => 'Post Tags',
				'comment_status' => 'Allow Comments',
				'ping_status'    => 'Allow Pingbacks & Trackbacks',
				'post_author'    => 'Post Author ID',
				'post_author_display_name' => 'Post Author',
			);
			if (function_exists('pll_get_post_language')) {
				$headers['post_poly_lang'] = 'Post Language';
			}			

			self::$iepap_core_headers = $headers;
		}
		/**
		 * Get Header List.
		 *
		 * @param array $headers .
		 * @return array $headers
		 */
		public static function get_header_list( $headers = array() ) {
			if ( ! empty( self::$iepap_core_headers ) ) {
				$headers['IEPAP_CORE_Default_Headers'] = self::$iepap_core_headers;
			}
			return $headers;
		}

		/**
		 * Get Value for given header name.
		 *
		 * @param string $iepap_core_headers_name Header name.
		 * @param object $iepap_core_post post object.
		 */
		public static function get_value( $iepap_core_headers_name, $iepap_core_post, $iepap_core_custom_value ) {
			return self::prepare_value( $iepap_core_headers_name, $iepap_core_post, $iepap_core_custom_value );
		}
		/**
		 * Prepare Value for given header name.
		 *
		 * @param string $iepap_core_headers_name Header name.
		 * @param object $iepap_core_post post object.
		 * @param array  $iepap_core_custom_value custom value.
		 */
		public static function prepare_value( $iepap_core_headers_name, $iepap_core_post, $iepap_core_custom_value ) {

			$iepap_core_value   = '';
			$iepap_core_post_id = $iepap_core_post->ID;

			if ( isset( self::$iepap_core_headers[ $iepap_core_headers_name ] ) ) {
				$iepap_core_headers_name = self::$iepap_core_headers[ $iepap_core_headers_name ];
			}
			
			if ( 'Post Title' === (string) $iepap_core_headers_name ) {
				$iepap_core_value = ucfirst( $iepap_core_post->post_title );
				return $iepap_core_value;
			}
			if ( 'Post Status' === (string) $iepap_core_headers_name ) {
				$iepap_core_value = ucfirst( $iepap_core_post->post_status );
				return $iepap_core_value;
			}
			if ( 'Post Slug' === (string) $iepap_core_headers_name ) {
				$iepap_core_value = $iepap_core_post->post_name;
				return $iepap_core_value;
			}
			if ( 'Post Link' === (string) $iepap_core_headers_name ) {
				$iepap_core_value = get_permalink( $iepap_core_post_id );
				return $iepap_core_value;
			}
			if ( 'Created Date' === (string) $iepap_core_headers_name ) {
				$date            = date_create( $iepap_core_post->post_date );
				$iepap_core_value = $date->format( 'm/d/Y' );
				return $iepap_core_value;
			}
			if ( 'Modified Date' === (string) $iepap_core_headers_name ) {
				$date            = date_create( $iepap_core_post->post_modified );
				$iepap_core_value = $date->format( 'm/d/Y' );
				return $iepap_core_value;
			}
			if ( 'Post Excerpt' === (string) $iepap_core_headers_name ) {
				$iepap_core_value = $iepap_core_post->post_excerpt;
				return $iepap_core_value;
			}
			if ( 'Post Content' === (string) $iepap_core_headers_name ) {
				$iepap_core_value = $iepap_core_post->post_content;
				return $iepap_core_value;
			}
			if ( 'Post Featured Image' === (string) $iepap_core_headers_name ) {

				if ( IEPAP_CORE_Setting::iepap_core_check_plugin_active( 'featured-image-from-url/featured-image-from-url.php' ) ) {
					$iepap_core_value = get_post_meta( $iepap_core_post_id, 'fifu_image_url', true );
					return $iepap_core_value;
				}

				$attachment[0]    = '';
				$image_attachment = array();
				if ( has_post_thumbnail( $iepap_core_post_id ) ) {
					$attachment_ids = get_post_thumbnail_id( $iepap_core_post_id );
					$attachment     = wp_get_attachment_image_src( $attachment_ids, 'full' );
					if ( ! isset( $attachment[0] ) ) {
						$attachment[0] = '';
					}
					$image_attachment[] = $attachment[0];
				}

				if ( is_array( $image_attachment ) && ! empty( $image_attachment ) ) {
					$images = implode( '|', $image_attachment );
				} else {
					$images = '';
				}
				$iepap_core_value = $images;
				return $iepap_core_value;
			}
			if ( 'Post Tags' === (string) $iepap_core_headers_name ) {
				$taglist = array();
				// get an array of the WP_Term objects for a defined post ID.
				$terms = wp_get_post_terms( $iepap_core_post_id, 'post_tag' );

				// Loop through each post tag for the current post.
				if ( count( $terms ) > 0 ) {
					foreach ( $terms as $term ) {
						$term_name = $term->name; // Post tag Name.
						// Set the post tag names in an array.
						$taglist[] = $term_name;
					}
				}
				$iepap_core_value = implode( ', ', $taglist );
				return $iepap_core_value;
			}
			if ( 'Post Categories' === (string) $iepap_core_headers_name ) {
				$catlist = array();
				// get an array of the WP_Term objects for a defined post ID.
				$terms = wp_get_post_terms( $iepap_core_post_id, 'category' );

				// Loop through each post tag for the current post.
				if ( count( $terms ) > 0 ) {
					foreach ( $terms as $term ) {
						$term_name = $term->name; // Post tag Name.
						// Set the post tag names in an array.
						$catlist[] = $term_name;
					}
				}
				$iepap_core_value = implode( ', ', $catlist );
				return $iepap_core_value;
			}
			if ( 'Post Language' === (string) $iepap_core_headers_name ) {
				if (function_exists('pll_get_post_language')) {
					$lang = pll_get_post_language($iepap_core_post_id); // Returns language slug (e.g., 'en', 'fr', etc.)					
					// Optionally get full language object.
					$lang_obj = PLL()->model->get_language($lang);					
					// Get full polylang langues name.
					$iepap_core_value = ( is_object( $lang_obj ) && isset( $lang_obj->name ) ) ? (string) $lang_obj->name : '';
				}
				return $iepap_core_value;
			}
			if ( 'Allow Comments' === (string) $iepap_core_headers_name ) {
				$iepap_core_insert_val = $iepap_core_post->comment_status;
				if ( 'open' === $iepap_core_insert_val ) {
					$iepap_core_value = 'Yes';
				} else {
					$iepap_core_value = 'No';
				}
				return $iepap_core_value;
			}
			if ( 'Allow Pingbacks & Trackbacks' === (string) $iepap_core_headers_name || 'Allow pingbacks & trackbacks' === (string) $iepap_core_headers_name ) {
				$iepap_core_insert_val = $iepap_core_post->ping_status;
				if ( 'open' === $iepap_core_insert_val ) {
					$iepap_core_value = 'Yes';
				} else {
					$iepap_core_value = 'No';
				}
				return $iepap_core_value;
			}
			if ( 'Post Author ID' === (string) $iepap_core_headers_name ) {
				$iepap_core_value = get_post_field( 'post_author', $iepap_core_post_id );
				return $iepap_core_value;
			}
			if ( 'Post Author' === (string) $iepap_core_headers_name ) {
				$author_id = get_post_field( 'post_author', $iepap_core_post_id );
				$iepap_core_value = get_the_author_meta( 'display_name', $author_id );				
				return $iepap_core_value;
			}
		}
	}
	new IEPAP_CORE_Default_Headers();
endif;
