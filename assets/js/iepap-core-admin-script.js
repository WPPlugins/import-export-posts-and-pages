/**
 * Admin Enqueue Script
 *
 * @package wpsyncsheets-import-export-posts-and-pages
 */

(function ($) {
	"use strict";
	var i18n = ( typeof iepap_core_ajax_object !== "undefined" && iepap_core_ajax_object.i18n ) ? iepap_core_ajax_object.i18n : {};
	// Replace %s / %1$s placeholders in a translated string.
	function iepapCoreSprintf(str) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var index = 0;
		return String( str ).replace(
			/%(\d+\$)?s/g,
			function (match, position) {
				return position ? args[ parseInt( position, 10 ) - 1 ] : args[ index++ ];
			}
		);
	}
	// Escape a dynamic value (e.g. a sheet name) before inserting it into HTML.
	function iepapCoreEscapeHtml(value) {
		return String( value ).replace(
			/[&<>"']/g,
			function (chr) {
				return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ chr ];
			}
		);
	}
	// Map a plain-text AJAX response token to a translated message.
	function iepapCoreResponseMessage(response, fallback) {
		var token = String( response ).trim();
		if ("permissionerror" === token) {
			return i18n.permissionError;
		}
		if ("-1" === token || "nonceerror" === token) {
			return i18n.nonceError;
		}
		return fallback;
	}
	$( document ).ready(
		function () {
			if ($( '#googleapi-settings' ).length && ! $( '.iepap-core-setup-wizard-overlay' ).length) {
				var apiI18n = ( typeof iepap_core_ajax_object !== 'undefined' && iepap_core_ajax_object.apiI18n ) ? iepap_core_ajax_object.apiI18n : {};

				$( document ).on(
					'click',
					'#googleapi-settings #iepap-core-toggle-to-manual',
					function (e) {
						e.preventDefault();
						$( '#iepap-core-direct-setup-section' ).hide();
						$( '#iepap-core-manual-setup-section' ).show();
					}
				);

				$( document ).on(
					'click',
					'#googleapi-settings #iepap-core-toggle-to-direct',
					function (e) {
						e.preventDefault();
						$( '#iepap-core-manual-setup-section' ).hide();
						$( '#iepap-core-direct-setup-section' ).show();
					}
				);

				$( document ).on(
					'click',
					'#googleapi-settings #iepap-core-api-connect-direct',
					function (e) {
						e.preventDefault();

						var $button = $( this );
						var nonce = ( typeof iepap_core_ajax_object !== 'undefined' && iepap_core_ajax_object.setupWizardNonce ) ? iepap_core_ajax_object.setupWizardNonce : '';

						if ( ! nonce) {
							alert( apiI18n.tokenMissing );
							return;
						}

						$button.prop( 'disabled', true ).text( apiI18n.connecting );

						$.ajax(
							{
								url: iepap_core_ajax_object.ajaxurl,
								type: 'POST',
								dataType: 'json',
								data: {
									action: 'iepap_core_setup_wizard_save_api_direct',
									nonce: nonce,
									from_settings: 1
								},
								success: function (response) {
									if (response.success && response.data && response.data.auth_url) {
										window.location.href = response.data.auth_url;
										return;
									}

									alert( response.data && response.data.message ? response.data.message : apiI18n.connectFailed );
									$button.prop( 'disabled', false ).text( apiI18n.connectWithGoogle );
								},
								error: function () {
									alert( apiI18n.connectInitFailed );
									$button.prop( 'disabled', false ).text( apiI18n.connectWithGoogle );
								}
							}
						);
					}
				);

				$( document ).on(
					'submit',
					'#googleapi-settings #iepap-core-api-form',
					function (e) {
						e.preventDefault();

						var $form = $( this );
						var $button = $form.find( 'button[type="submit"]' );
						var nonce = ( typeof iepap_core_ajax_object !== 'undefined' && iepap_core_ajax_object.setupWizardNonce ) ? iepap_core_ajax_object.setupWizardNonce : '';

						if ( ! nonce) {
							alert( apiI18n.tokenMissing );
							return;
						}

						$button.prop( 'disabled', true ).text( apiI18n.savingCredentials );

						$.ajax(
							{
								url: iepap_core_ajax_object.ajaxurl,
								type: 'POST',
								dataType: 'json',
								data: {
									action: 'iepap_core_setup_wizard_save_api',
									nonce: nonce,
									client_id: $form.find( '#client_id' ).val(),
									client_secret: $form.find( '#client_secret' ).val(),
									from_settings: 1
								},
								success: function (response) {
									if (response.success && response.data && response.data.auth_url) {
										window.location.href = response.data.auth_url;
										return;
									}

									alert( response.data && response.data.message ? response.data.message : apiI18n.saveCredentialsFailed );
									$button.prop( 'disabled', false ).text( apiI18n.authorizeConnect );
								},
								error: function () {
									alert( apiI18n.saveCredentialsRetry );
									$button.prop( 'disabled', false ).text( apiI18n.authorizeConnect );
								}
							}
						);
					}
				);

				$( document ).on(
					'click',
					'#googleapi-settings #iepap-core-api-reset, #googleapi-settings #iepap-core-api-reset-manual',
					function (e) {
						e.preventDefault();

						if ( ! confirm( apiI18n.disconnectConfirm )) {
							return;
						}

						var $button = $( this );
						var nonce = ( typeof iepap_core_ajax_object !== 'undefined' && iepap_core_ajax_object.setupWizardNonce ) ? iepap_core_ajax_object.setupWizardNonce : '';

						$button.prop( 'disabled', true ).text( apiI18n.disconnecting );

						$.ajax(
							{
								url: iepap_core_ajax_object.ajaxurl,
								type: 'POST',
								dataType: 'json',
								data: {
									action: 'iepap_core_setup_wizard_reset_api',
									nonce: nonce,
									from_settings: 1
								},
								success: function (response) {
									if (response.success) {
										if (response.data && response.data.redirect_url) {
											window.location.href = response.data.redirect_url;
										} else {
											// Drop any stale error= parameter so the old connection error is not shown again.
											var cleanUrl = window.location.href.split( '#' )[0];
											cleanUrl     = cleanUrl.replace( /([?&])error=[^&]*(&|$)/, function (match, before, after) {
												return after ? before : '';
											} );
											window.location.href = cleanUrl;
										}
										return;
									}

									alert( response.data && response.data.message ? response.data.message : apiI18n.disconnectFailed );
									$button.prop( 'disabled', false ).text( apiI18n.disconnect );
								},
								error: function () {
									alert( apiI18n.disconnectRetry );
									$button.prop( 'disabled', false ).text( apiI18n.disconnect );
								}
							}
						);
					}
				);
			}

			// Enable/Disable Header field input.
			$( 'input[name="spreadsheetselection"]' ).on(
				"change",
				function () {
					var newRequest = $( this ).val();
					if (String( newRequest ) === "new") {
						$( "#header_fields" ).prop( "disabled", false );
						$( "#newsheet" ).show();
						$( ".synctr" ).hide();
						$( ".post_import_row" ).hide();
						$( "#view_spreadsheet" ).hide();
						$( "#clear_spreadsheet" ).hide();
						$( "#down_spreadsheet" ).hide();
						$( "#iepap_core_spreadsheet_container" ).hide();
						$( "#iepap-core-sortable" ).sortable(
							{
								disabled: false,
							}
						);
						$( ".headers_chk" ).attr( "disabled", false );
						$( "#iepap-core-headers-notice" ).hide();
					} else {
						$( "#header_fields" ).prop( "disabled", "disabled" );
						$( "#newsheet" ).hide();
						$( "#view_spreadsheet" ).show();
						$( "#clear_spreadsheet" ).show();
						$( "#down_spreadsheet" ).show();
						$( "#iepap_core_spreadsheet_container" ).show();
						$( "#iepap-core-sortable" ).sortable(
							{
								disabled: true,
							}
						);
						$( "#iepap-core-headers-notice" ).show();
						if (String( newRequest ) === "" || parseInt( newRequest ) === 0) {
							$( "#synctr" ).hide();
							$( ".post_import_row" ).hide();
						} else {
							$( ".synctr" ).show();
							if (
							$( "#import_checkbox" ).is( ":checked" ) &&
							($( "#insert_checkbox" ).is( ":checked" ) ||
							$( "#update_checkbox" ).is( ":checked" ) ||
							$( "#delete_checkbox" ).is( ":checked" ))
							) {
								$( ".post_import_row" ).show();
							}
						}
					}
				}
			);

			var existingSheets = "";
			existingSheets     = $( "#existing_sheets option" )
			.map(
				function () {
					return $( this ).val();
				}
			)
			.get();

			$( document ).on(
				"change",
				".sheets_chk",
				function (e) {
					if ($( this ).is( ":checked" )) {
						$( this ).siblings( ":checkbox" ).prop( "checked", true );
					} else if ($( this ).is( ":not(:checked)" )) {
						$( this ).siblings( ":checkbox" ).prop( "checked", false );
					}
				}
			);

			// Sheet headers are always enabled and cannot be switched off.
			$( "#iepap-core-sortable" ).find( ".headers_chk, .headers_chk1" ).prop( "checked", true );
			$( document ).on(
				"click",
				"#iepap-core-sortable .headers_chk",
				function (e) {
					e.preventDefault();
				}
			);
			$( document ).on(
				"change",
				"#iepap-core-sortable .headers_chk",
				function () {
					$( this ).prop( "checked", true ).siblings( ".headers_chk1" ).prop( "checked", true );
				}
			);

			$( document ).on(
				"change",
				"#post_settings_checkbox",
				function (e) {
					if ($( this ).is( ":checked" )) {
						$( ".post_spreadsheet_inputrow" ).removeClass( "post_spreadsheet_row" );
						$( ".post_spreadsheet_row" ).fadeIn();

						var order_spreadsheet = $( "#iepap_core_spreadsheet" ).val();
						if (String( order_spreadsheet ) === "new") {
							$( ".post_spreadsheet_inputrow" ).show();
						} else if (String( order_spreadsheet ) === "") {
							$( ".post_import_row.import_row" ).hide();
							if ($( "#import_checkbox" ).is( ":checked" )) {
								$( ".iepap_core_crud_post_row.iepap_core_all_crud_row" ).show();
							} else {
								$( ".iepap_core_crud_post_row.iepap_core_all_crud_row" ).hide();
							}
						} else {
							if ($( "#import_checkbox" ).is( ":checked" )) {
								$( ".iepap_core_crud_post_row.iepap_core_all_crud_row" ).show();
								if (
								$( "#insert_checkbox" ).is( ":checked" ) ||
								$( "#update_checkbox" ).is( ":checked" ) ||
								$( "#delete_checkbox" ).is( ":checked" )
										) {
									$( ".post_import_row.import_row" ).show();
								} else {
									$( ".post_import_row.import_row" ).hide();
								}
							} else {
								$( ".post_import_row.import_row" ).hide();
								$( ".iepap_core_crud_post_row.iepap_core_all_crud_row" ).hide();
							}
						}
					} else if ($( this ).is( ":not(:checked)" )) {
						$( ".post_spreadsheet_inputrow" ).addClass( "post_spreadsheet_row" );
						$( ".post_spreadsheet_row" ).fadeOut();
					}
				}
			);

			// Validate newsheet name.
			$( "#mainform" ).on(
				"submit",
				function () {
					var is_enable = $( "#post_settings_checkbox" ).is( ":checked" );
					if ( ! is_enable) {
					} else {
						var isFormValid = true;
						var newRequest  = $( "#iepap_core_spreadsheet" ).val();

						var sheetSelection = $(
							'input[name="spreadsheetselection"]:checked'
						).val();

						if (String( sheetSelection ) === "new") {
							if (parseInt( $( "#spreadsheetname" ).val().length ) === 0) {
								$( "#newsheet" ).addClass( "highlight" );
								isFormValid = false;
							} else {
								$( this ).removeClass( "highlight" );
							}
							if ( ! isFormValid) {
								alert( i18n.enterSpreadsheetName );
								$( "html, body" ).animate(
									{
										scrollTop: 0,
									},
									1200
								);
								$( "#spreadsheetname" ).focus();
								return false;
							}
						} else {
							if (String( newRequest ) === "" || parseInt( newRequest ) === 0) {
								alert( i18n.selectSpreadsheet );
								$( "html, body" ).animate(
									{
										scrollTop: 0,
									},
									1200
								);
								$( "#iepap_core_spreadsheet" ).focus();
								return false;
							}
						}
						if (
						parseInt(
							$( ".default-post-sheet-section" ).find(
								"input[type=checkbox]:checked"
							).length
						) === 0
						) {
							var postSheetPresent = false;
							if (
							$( ".custom-post-sheet-section" ).length > 0 &&
							parseInt(
								$( ".custom-post-sheet-section" ).find(
									"input[type=checkbox]:checked"
								).length
							) > 0
							) {
								postSheetPresent = true;
							}
							if (Boolean( postSheetPresent ) === false) {
								alert(
									i18n.selectSheet
								);
								$( "html, body" ).animate(
									{
										scrollTop:
										$( ".default-post-sheet-section" ).first().offset().top - 140,
									},
									1200
								);
								setTimeout(
									function () {
										$( ".default-post-sheet-section" )
										.first()
										.css( "bpost", "1px solid #ff5859" );
									},
									1000
								);
								$( ".default-post-sheet-section" ).first().focus();
								return false;
							}
						}

						if (
						$( "#iepap-core-sortable" ).length > 0 &&
						parseInt(
							$( "#iepap-core-sortable" ).find( "input[type=checkbox]:checked" ).length
						) <= 6
						) {
							var count = 0;
							if ($( "#insert_checkbox" ).is( ":checked" )) {
								count = count + 2;
							}
							if ($( "#update_checkbox" ).is( ":checked" )) {
								count = count + 2;
							}
							if ($( "#delete_checkbox" ).is( ":checked" )) {
								count = count + 2;
							}
							var length = parseInt(
								$( "#iepap-core-sortable" ).find( "input[type=checkbox]:checked" ).length
							);
							if (length == count) {
								alert(
									i18n.selectSheetHeaders
								);
								$( "html, body" ).animate(
									{
										scrollTop: $( "#iepap-core-sortable" ).offset().top - 140,
									},
									1200
								);
								setTimeout(
									function () {
										$( "#iepap-core-sortable" ).css( "border", "1px solid #ff5859" );
									},
									1000
								);
								$( "#iepap-core-sortable" ).focus();
								return false;
							}
						}
						if ($( "#import_checkbox" ).is( ":checked" )) {
							if (
							$( "#insert_checkbox" ).is( ":checked" ) ||
							$( "#update_checkbox" ).is( ":checked" ) ||
							$( "#delete_checkbox" ).is( ":checked" )
							) {
							} else {
								alert(
									i18n.enableCrudOption
								);
								return false;
							}
						}
					}
				}
			);

			// Video Tutorial Js
			$('.play-icon').click(function(e){
				e.preventDefault();
				var videoId = $(this).data('video-id');
				var videoURL = 'https://www.youtube.com/embed/' + videoId + '?autoplay=1';
				$('#youtube-video').attr('src', videoURL);

				// Add flex display before fadeIn
				$('#video-popup').css('display', 'flex').hide().fadeIn();
			});

			$('.close, #video-popup').click(function(){
				$('#youtube-video').attr('src', '');
				$('#video-popup').fadeOut(function(){
					$(this).css('display', 'none'); // optional cleanup
				});
			});

			$( '.iepap-core-header-section .whatsNew-toggle, .iepap-core-header-section .close-block' ).on(
				'click',
				function () {
					$( '.iepap-core-header-section .iepap-core-header-right' ).toggleClass( 'active' );
					$( '.iepap-core-header-section .whatsNew-toggle' ).toggleClass( 'active' );
				}
			);

			jQuery(document).on('click change input keydown', '.disabled-pro-version, .disabled-pro-version input,.disabled-pro-version select,.disabled-pro-version button, .disabled-pro-version .checkbox-switch, .disabled-pro-version .checkbox-switch-new', function(e) {
			    e.preventDefault();
			    e.stopPropagation();
			    return false;
			});

		}
	);
	$( document ).ready(
		function () {
			$( "#reset_settings" ).on(
				"click",
				function (e) {
					e.preventDefault();
					jQuery.ajax(
						{
							url: iepap_core_ajax_object.ajaxurl,
							type: "post",
							data: "action=iepap_core_reset_settings&iepap_core_nonce_token=" + iepap_core_ajax_object.iepap_core_nonce_token,
							beforeSend: function () {
								if (
								confirm(
									i18n.resetConfirm
								)
								) {
								} else {
									return false;
								}
							},
							success: function (response) {
								if (String( response ) === "successful") {
									window.location.href = iepap_core_ajax_object.adminSettingsPageUrl;
								} else {
									alert( iepapCoreResponseMessage( response, i18n.error ) );
								}
							},
							error: function (s) {
								alert( i18n.error );
							},
						}
					);
				}
			);
			$( "#sync" ).on(
				"click",
				function (e) {
					doAjax();
				}
			);

			var totalSheet = 0;
			var syncSheet  = 0;
			var postLimit  = 500;
			var postCount  = 0;
			var nextSheet  = 1;
			var obj;
			function doAjax(args) {
				var wpsscoreGeneralSettings = $( "#iepap_core_general_settings" ).val();
				var syncAll                 = $( 'input[name="sync_range"]:checked' ).val();
				var syncAllFromdate         = $( "#sync_all_fromdate" ).val();
				var syncAllTodate           = $( "#sync_all_todate" ).val();

				if (
				parseInt( syncAll ) === 0 &&
				(String( syncAllFromdate ) === "" || String( syncAllTodate ) === "")
				) {
					alert( i18n.dateBlank );
					return false;
				} else if (parseInt( syncAll ) === 0 && ( syncAllFromdate > syncAllTodate ) ) {
					alert( i18n.dateOrder );
					return false;
				} else {
					$( "#syncloader" ).show();
					$( "#synctext" ).show();
					$( "#sync" ).hide();
					$.ajax(
						{
							url: iepap_core_ajax_object.ajaxurl,
							type: "post",
							data:
							"action=iepap_core_get_posts_count&iepap_core_general_settings=" +
							wpsscoreGeneralSettings +
							"&sync_all_fromdate=" +
							syncAllFromdate +
							"&sync_all_todate=" +
							syncAllTodate +
							"&sync_all=" +
							syncAll,
							success: function (response) {

								if (String( response ) === "error") {
									// Not connected, no permission or a Google API failure.
									alert( i18n.checkApiSettings );
									displaypostsync();
									resetpostsync();
								} else if ("permissionerror" === String( response ) || "-1" === String( response )) {
									alert( iepapCoreResponseMessage( response, i18n.syncFailed ) );
									displaypostsync();
									resetpostsync();
								} else if (String( response ) === "nopostsfound") {
									alert( i18n.noPostsFound );
									displaypostsync();
									resetpostsync();
								} else if (String( response ) === "spreadsheetnotexist") {
									alert( i18n.saveSettingsFirst );
									displaypostsync();
									resetpostsync();
									$( "html, body" ).animate(
										{
											scrollTop: $( "html, body" ).get( 0 ).scrollHeight,
										},
										2000
									);
									return false;
								} else if (String( response ) === "sheetnotexist") {
									alert(
										i18n.sheetNotExistSync
									);
									displaypostsync();
									resetpostsync();
									$( "html, body" ).animate(
										{
											scrollTop: $( "html, body" ).get( 0 ).scrollHeight,
										},
										2000
									);
									return false;
								} else {
									try {
										obj = JSON.parse( response );
									} catch (parseError) {
										obj = null;
									}
									if ( ! obj || "object" !== typeof obj) {
										alert( i18n.syncFailed );
										displaypostsync();
										resetpostsync();
										return false;
									}
									totalSheet = Object.keys( obj ).length;
									if (totalSheet > 0) {
										var sheetName  = obj[syncSheet]["sheet_name"];
										var sheetSlug  = obj[syncSheet]["sheet_slug"];
										var totalPosts = obj[syncSheet]["totalposts"];
										postLimit      = parseInt( obj[syncSheet]["postlimit"], 10 ) || 500;
										if (parseInt( totalPosts ) < 2000) {
											postLimit = 200;
											if (parseInt( totalPosts ) < 200) {
												postLimit = parseInt( totalPosts );
											}
										}
										syncData(
											sheetName,
											sheetSlug,
											totalPosts,
											postLimit,
											syncAll,
											syncAllFromdate,
											syncAllTodate
										);
									} else {
										alert( i18n.syncSuccess );
										displaypostsync();
										resetpostsync();
									}
								}
							},
						}
					).fail(
						function () {
							alert( i18n.error );
							displaypostsync();
							resetpostsync();
						}
					);
				}
			}
			function syncData(
			sheetName,
			sheetSlug,
			totalPosts,
			postLimit,
			syncAll,
			syncAllFromdate,
			syncAllTodate
			) {
				if (parseInt( totalPosts ) < 2000) {
					postLimit = 200;
					if (parseInt( totalPosts ) < 200) {
						postLimit = parseInt( totalPosts );
					}
				}
				if (totalPosts > postCount) {
					postCount = postCount + postLimit;
				} else if (
				totalPosts < postCount &&
				parseInt( nextSheet ) === 1 &&
				totalSheet != syncSheet + 1
				) {
					postCount = postCount + postLimit;
					nextSheet = 0;
				}
				if (totalPosts > postLimit && postCount < totalPosts) {
					$( "#synctext" ).html(
						iepapCoreSprintf( i18n.synchronizingProgress, iepapCoreEscapeHtml( postCount ), iepapCoreEscapeHtml( totalPosts ), iepapCoreEscapeHtml( sheetName ) )
					);
				} else {
					$( "#synctext" ).html(
						iepapCoreSprintf( i18n.synchronizingProgress, iepapCoreEscapeHtml( totalPosts ), iepapCoreEscapeHtml( totalPosts ), iepapCoreEscapeHtml( sheetName ) )
					);
				}
				var iepap_core_nonce_token;
				iepap_core_nonce_token = iepap_core_ajax_object.iepap_core_nonce_token;
				$.ajax(
					{
						url: iepap_core_ajax_object.ajaxurl,
						type: "post",
						data:
						"action=iepap_core_sync_sheetswise&sheetslug=" +
						encodeURIComponent( sheetSlug ) +
						"&sheetname=" +
						encodeURIComponent( sheetName ) +
						"&postlimit=" +
						postLimit +
						"&postcount=" +
						postCount +
						"&sync_all_fromdate=" +
						syncAllFromdate +
						"&sync_all_todate=" +
						syncAllTodate +
						"&sync_all=" +
						syncAll +
						"&iepap_core_nonce_token=" +
						iepap_core_nonce_token,
						success: function (response) {
							var syncResponse = String( response );
							// Stop on a failed batch instead of continuing and only reporting at the end.
							if ( "successful" !== syncResponse && "nopostsfound" !== syncResponse && ! ( parseInt( totalSheet ) === syncSheet + 1 && totalPosts <= postCount ) ) {
								alert( "error" === syncResponse ? i18n.apiLimit : iepapCoreResponseMessage( response, i18n.syncFailed ) );
								displaypostsync();
								resetpostsync(); // Clears obj, so complete() schedules no further batches.
								return;
							}
							if (
							parseInt( totalSheet ) === syncSheet + 1 &&
							totalPosts <= postCount
							) {
								totalSheet = 0;
								syncSheet  = 0;
								postLimit  = 500;
								postCount  = 0;
								nextSheet  = 1;
								obj        = {};
								if (String( response ) === "successful") {
									alert( i18n.syncSuccess );
									displaypostsync();
									resetpostsync();
								} else if (String( response ) === "nopostsfound") {
									alert( i18n.noPostsFound );
									displaypostsync();
									resetpostsync();
								} else if (String( response ) === "error") {
									// Google API failure (e.g. rate limit).
									alert(
										i18n.apiLimit
									);
									displaypostsync();
									resetpostsync();
								} else {
									alert( iepapCoreResponseMessage( response, i18n.syncFailed ) );
									displaypostsync();
									resetpostsync();
								}
							}
						},
						complete: function () {
							var objLength = Object.keys( obj ).length;
							if (0 !== objLength) {
								var sheetName  = obj[syncSheet]["sheet_name"];
								var sheetSlug  = obj[syncSheet]["sheet_slug"];
								var totalPosts = obj[syncSheet]["totalposts"];
								postLimit      = parseInt( obj[syncSheet]["postlimit"], 10 ) || 500;
								if (totalPosts > postCount) {
									setTimeout(
										function () {
											syncData(
												sheetName,
												sheetSlug,
												totalPosts,
												postLimit,
												syncAll,
												syncAllFromdate,
												syncAllTodate
											);
										},
										2000
									);
								} else if (
								totalPosts < postCount &&
								parseInt( nextSheet ) === 1 &&
								totalSheet != syncSheet + 1
								) {
										setTimeout(
											function () {
													syncData(
														sheetName,
														sheetSlug,
														totalPosts,
														postLimit,
														syncAll,
														syncAllFromdate,
														syncAllTodate
													);
											},
											2000
										);
								} else {
									if (totalSheet > syncSheet + 1) {
										syncSheet      = syncSheet + 1;
										postCount      = 0;
										nextSheet      = 1;
										var sheetName  = obj[syncSheet]["sheet_name"];
										var sheetSlug  = obj[syncSheet]["sheet_slug"];
										var totalPosts = obj[syncSheet]["totalposts"];
										postLimit      = parseInt( obj[syncSheet]["postlimit"], 10 ) || 500;
										setTimeout(
											function () {
												syncData(
													sheetName,
													sheetSlug,
													totalPosts,
													postLimit,
													syncAll,
													syncAllFromdate,
													syncAllTodate
												);
											},
											2000
										);
									}
								}
							}
						},
					}
				).fail(
					function () {
						alert( i18n.error );
						displaypostsync();
						resetpostsync();
					}
				);
			}

			function displaypostsync() {
				$( "#syncloader" ).hide();
				$( "#synctext" ).hide();
				$( "#synctext" ).html( i18n.synchronizing );
				document.getElementById( "sync" ).style.display = "inline-block";
			}
			function resetpostsync(){
				totalSheet = 0;
				syncSheet  = 0;
				postLimit  = 500;
				postCount  = 0;
				nextSheet  = 1;
				obj        = {};
			}

			$( document ).on(
				"click",
				".iepap_core_new_token",
				function (e) {
					e.preventDefault();
					$( ".tablinks.googleapi-settings" ).addClass( "active" );
				}
			);

			$( document ).on(
				"click",
				"#clear_spreadsheet",
				function (e) {
					e.preventDefault();
					var wpsscoreGeneralSettings = $( "#iepap_core_general_settings" ).val();
					$.ajax(
						{
							url: iepap_core_ajax_object.ajaxurl,
							type: "post",
							data:
							"action=iepap_core_clear_all_sheet&iepap_core_general_settings=" +
							wpsscoreGeneralSettings,

							beforeSend: function () {
								if (
								confirm(
									i18n.clearConfirm
								)
								) {
									$( "#clearloader" ).attr( "src", iepap_core_ajax_object.adminSpinnerUrl );
									$( "#clearloader" ).show();
								} else {
									return false;
								}
							},
							success: function (response) {
								$( "#clearloader" ).hide();
								if (String( response ) === "successful") {
									alert( i18n.clearSuccess );
								} else if (String( response ) === "spreadsheetnotexist") {
									alert( i18n.saveSettingsFirst );
									return false;
								} else if (String( response ) === "sheetnotexist") {
									alert(
										i18n.sheetNotExistClear
									);
									$( "html, body" ).animate(
										{
											scrollTop: $( "html, body" ).get( 0 ).scrollHeight,
										},
										3000
									);
									return false;
								} else {
									alert( iepapCoreResponseMessage( response, i18n.error ) );
								}
							},
							error: function (s) {
								alert( i18n.error );
								$( "#clearloader" ).hide();
							},
						}
					);
				}
			);

			// Import posts code start.
			$( "#importsync" ).on(
				"click",
				function (e) {
					if (confirm( i18n.importConfirm )) {
						$( "#importsyncloader" ).show();
						$( "#importsynctext" ).html( i18n.checking );
						$( "#importsynctext" ).show();
						$( this ).hide();
						doImportAjax();
					} else {
						return false;
					}
				}
			);
			$( "#importsyncbtm" ).on(
				"click",
				function (e) {
					$( "#importsyncloader" ).show();
					$( "#importsynctext" ).html( i18n.importing );
					$( "#importsynctext" ).show();
					$( "#cancelsyncbtm" ).hide();
					$( this ).hide();
					doImportpostsAjax();
				}
			);
			$( "#cancelsyncbtm" ).on(
				"click",
				function (e) {
					$( this ).hide();
					$( "#importsyncbt" ).hide();
					$( "#importsynctext" ).html( i18n.checking );
					$( "#importsynctext" ).hide();
					$( "#importsyncbtm" ).hide();
					document.getElementById( "importsync" ).style.display = "inline-block";
				}
			);
			var post_import_obj;
			var importPostLimit   = 100;
			var importPostCount   = 0;
			var post_import_sheet = 0;
			var totalImportSheet  = 0;
			var nextImportSheet   = 1;

			function doImportAjax(args) {
				var postnonce = $( "#iepap_core_general_settings" ).val();
				$.ajax(
					{
						url: iepap_core_ajax_object.ajaxurl,
						type: "post",
						data:
						"action=iepap_core_get_posts_import_count&iepap_core_general_settings=" +
						postnonce,
						success: function (response) {
							if ("nonceerror" === response) {
								alert( i18n.nonceError );
								displayimportbtn();
								return false;
							} else if ("checkcredenatials" === response) {
								alert( i18n.checkApiSettings );
								displayimportbtn();
								return false;
							} else if ("spreadsheetnotexist" === response) {
								alert(
									i18n.spreadsheetNotExistImport
								);
								displayimportbtn();
								return false;
							} else if ("permissionerror" === response) {
								alert( i18n.permissionError );
								displayimportbtn();
								return false;
							} else {
								try {
									post_import_obj = JSON.parse( response );
								} catch (parseError) {
									post_import_obj = null;
								}
								if ( ! post_import_obj || "object" !== typeof post_import_obj) {
									var responseText = String( response ).trim();
									// Show the server's plain-text message (alert() does not render HTML); fall back to a generic error.
									alert( responseText ? responseText : i18n.error );
									post_import_obj = {};
									displayimportbtn();
									return false;
								}
								totalImportSheet = Object.keys( post_import_obj ).length;
								if (totalImportSheet > 0) {
									var totalimportposts =
									post_import_obj[post_import_sheet]["totalimportposts"];
									var msg              = [];
									$.each(
										post_import_obj,
										function (key, value) {
											var sheetName = value["sheet_name"];

											// Translated strings are already HTML-escaped; escape the dynamic parts.
											if (
											"insertposts" in value ||
											"updateposts" in value ||
											"deleteposts" in value
											) {
												msg.push( iepapCoreEscapeHtml( sheetName ) );
											}
											if ("insertposts" in value) {
												msg.push( iepapCoreSprintf( i18n.insertDocuments, iepapCoreEscapeHtml( value.insertposts ) ) );
											}
											if ("updateposts" in value) {
												msg.push( iepapCoreSprintf( i18n.updateDocuments, iepapCoreEscapeHtml( value.updateposts ) ) );
											}
											if ("deleteposts" in value) {
												msg.push( iepapCoreSprintf( i18n.deleteDocuments, iepapCoreEscapeHtml( value.deleteposts ) ) );
											}
										}
									);

									if (msg.length === 0) {
										alert(
											i18n.importColumnsHint
										);
										displayimportbtn();
										return false;
									} else {
										if (parseInt( totalimportposts ) < 500) {
											if (parseInt( totalimportposts ) > 100) {
												importPostLimit = 100;
											}
											if (parseInt( totalimportposts ) <= 100) {
												importPostLimit = parseInt( totalimportposts );
											}
										}
										document.getElementById( "importsyncbtm" ).style.display =
										"inline-block";
										document.getElementById( "cancelsyncbtm" ).style.display =
										"inline-block";
										$( "#importsyncloader" ).hide();
										$( "#importsynctext" ).html( "<b>" + msg.join( "<br>" ) + "</b>" );
									}
								} else {
									alert(
										i18n.importColumnsHint
									);
									displayimportbtn();
									return false;
								}
							}
						},
						error: function (s) {
							alert( i18n.error );
							displayimportbtn();
							return false;
						},
					}
				).fail(
					function () {
						alert( i18n.error );
						displayimportbtn();
						return false;
					}
				);
			}
			function doImportpostsAjax() {
				totalImportSheet = Object.keys( post_import_obj ).length;
				if (totalImportSheet > 0) {
					var sheetName = post_import_obj[post_import_sheet]["sheet_name"];
					importPostData( sheetName );
				} else {
					alert(
						i18n.importColumnsHint
					);
					displayimportbtn();
				}
			}
			function importPostData(sheetName) {
				var postnonce        = $( "#iepap_core_general_settings" ).val();
				var totalimportposts =
				post_import_obj[post_import_sheet]["totalimportposts"];
				if (totalimportposts > importPostCount) {
					if (parseInt( totalimportposts ) < 500) {
						if (parseInt( totalimportposts ) > 100) {
							importPostLimit = 100;
						}
						if (parseInt( totalimportposts ) <= 100) {
							importPostLimit = parseInt( totalimportposts );
						}
					} else {
						importPostLimit = 100;
					}
					importPostCount = importPostCount + importPostLimit;
				} else if (totalimportposts < importPostCount) {
					importPostCount = importPostCount + importPostLimit;
					if (
					parseInt( nextImportSheet ) === 1 &&
					totalImportSheet != post_import_sheet + 1
					) {
						nextImportSheet = 0;
					}
				}

				$.ajax(
					{
						url: iepap_core_ajax_object.ajaxurl,
						type: "post",
						data:
						"action=iepap_core_post_import&importpostlimit=" +
						importPostLimit +
						"&importpostcount=" +
						importPostCount +
						"&iepap_core_general_settings=" +
						postnonce +
						"&sheetname=" +
						encodeURIComponent( sheetName ),
						success: function (response) {
							if (
							parseInt( totalImportSheet ) === post_import_sheet + 1 &&
							totalimportposts <= importPostCount
							) {
								if (response == "successful") {
									alert( i18n.importSuccess );
									displayimportbtn();
									resetimportparams();
								}
							}
							if ("successful" !== response) {
								if ("nonceerror" === response) {
									alert( i18n.nonceError );
								} else if ("checkcredenatials" === response) {
									alert( i18n.checkApiSettings );
								} else if ("savesettings" === response) {
									alert( i18n.saveSettingsRetry );
								} else if (response == "addpostname") {
									var name = jQuery( "#post_title" )
									.siblings( 'input[name="header_fields_custom[]"]' )
									.val();
									if (name.length > 0) {
										name = name.toLowerCase();
									} else {
										name = i18n.postTitleLower;
									}
									alert( iepapCoreSprintf( i18n.addPostName, name ) );
								} else if (response == "addpostnamecolumn") {
									var name      = jQuery( "#post_title" )
									.siblings( 'input[name="header_fields_custom[]"]' )
									.val();
									var nameLower = i18n.postTitleLower;
									if (name.length > 0) {
										nameLower = name.toLowerCase();
									} else {
										name = i18n.documentTitle;
									}
									alert(
										iepapCoreSprintf( i18n.enableTitleHeader, name, nameLower )
									);
									$( "html, body" ).animate(
										{
											scrollTop: $( "#iepap-core-sortable" ).offset().top - 140,
										},
										1200
									);
									setTimeout(
										function () {
											$( "#iepap-core-sortable" ).css( "border", "1px solid #ff5859" );
										},
										1000
									);
									$( "#iepap-core-sortable" ).focus();
								} else if (response == "postIdexist") {
									alert(
										i18n.removePostId
									);
								} else if (response == "addpostId") {
									alert(
										i18n.addPostId
									);
								} else if (response == "notexists") {
									alert( i18n.postNotExists );
								} else if (response == "postNotEditable") {
									alert( i18n.postNotEditable );
								} else if (response == "updatefailed") {
									alert( i18n.postUpdateFailed );
								} else if (response == "trashfailed") {
									alert( i18n.postTrashFailed );
								} else if (response == "googleerror") {
									alert( i18n.googleRowDeleteFailed );
								} else if (response == "sheeterror") {
									alert( i18n.importSheetUnavailable );
								} else if (response == "error") {
									// Google API failure (e.g. rate limit).
									alert(
										i18n.apiLimit
									);
								} else {
									alert( iepapCoreResponseMessage( response, i18n.syncFailed ) );
								}

								displayimportbtn();
								resetimportparams();
								return false;
							}
						},
						complete: function () {
							var importObjLength = Object.keys( post_import_obj ).length;
							if (0 !== importObjLength) {
								var sheetName        = post_import_obj[post_import_sheet]["sheet_name"];
								var totalimportposts =
								post_import_obj[post_import_sheet]["totalimportposts"];
								if (parseInt( totalimportposts ) < 500) {
									if (parseInt( totalimportposts ) > 100) {
										importPostLimit = 100;
									}
									if (parseInt( totalimportposts ) <= 100) {
										importPostLimit = parseInt( totalimportposts );
									}
								} else {
									importPostLimit = 100;
								}
								if (
								totalimportposts > importPostCount ||
								(totalimportposts < importPostCount &&
								parseInt( nextImportSheet ) === 1 &&
								nextImportSheet != post_import_sheet + 1)
								) {
									setTimeout(
										function () {
											importPostData( sheetName );
										},
										2000
									);
								} else {
									if (totalImportSheet > post_import_sheet + 1) {
										post_import_sheet    = post_import_sheet + 1;
										importPostCount      = 0;
										nextImportSheet      = 1;
										var sheetName        =
										post_import_obj[post_import_sheet]["sheet_name"];
										var totalimportposts =
										post_import_obj[post_import_sheet]["totalimportposts"];
										setTimeout(
											function () {
												importPostData( sheetName );
											},
											2000
										);
									}
								}
							}
						},
					}
				).fail(
					function (xhr) {
						alert( iepapCoreSprintf( i18n.importRequestFailed, xhr.status || 0 ) );
						displayimportbtn();
						resetimportparams();
						return false;
					}
				);
			}

			function displayimportbtn() {
				$( "#importsyncloader" ).hide();
				$( "#importsynctext" ).hide();
				$( "#importsynctext" ).html( i18n.importing );
				document.getElementById( "importsync" ).style.display = "inline-block";
			}

			function resetimportparams() {
				importPostLimit   = 100;
				importPostCount   = 0;
				post_import_obj   = {};
				post_import_sheet = 0;
				totalImportSheet  = 0;
				nextImportSheet   = 1;
			}

			// Import posts code end.
		}
	);
	// Check for existing sheets.
	$( document ).ready(
		function () {
			var prevSheetId = $( "#iepap_core_spreadsheet" ).val();
			$( "#iepap_core_spreadsheet" ).on(
				"change",
				function () {
					var sheetId = $( this ).val();
					if (String( sheetId ) === prevSheetId) {
						$( "#header_fields" ).prop( "disabled", "disabled" );
						$( "#newsheet" ).hide();
						$( "#view_spreadsheet" ).show();
						$( "#clear_spreadsheet" ).show();
						$( "#down_spreadsheet" ).show();
						$( "#iepap_core_spreadsheet_container" ).show();
						$( "#iepap-core-sortable" ).sortable(
							{
								disabled: true,
							}
						);
						$( "#iepap-core-headers-notice" ).show();
						$( ".synctr" ).show();
						if (
						$( "#import_checkbox" ).is( ":checked" ) &&
						($( "#insert_checkbox" ).is( ":checked" ) ||
							$( "#update_checkbox" ).is( ":checked" ) ||
							$( "#delete_checkbox" ).is( ":checked" ))
						) {
								$( ".post_import_row" ).show();
						}
						return true;
					}

					var iepap_core_nonce_token;
					iepap_core_nonce_token = iepap_core_ajax_object.iepap_core_nonce_token;
					if (sheetId != null && sheetId != "" && sheetId != "new") {
						$.ajax(
							{
								url: iepap_core_ajax_object.ajaxurl,
								type: "post",
								data: {
									action: "iepap_core_check_existing_sheet",
									id: sheetId,
									iepap_core_nonce_token: iepap_core_nonce_token,
								},
								success: function (response) {
									if (String( response ) === "successful") {
										alert(
											i18n.spreadsheetMismatch
										);
										$( "#iepap_core_spreadsheet" ).val( prevSheetId );
									} else if (String( response )) {
										alert( iepapCoreResponseMessage( response, String( response ) ) );
										$( "#iepap_core_spreadsheet" ).val( prevSheetId );
									} else {
										$( "#header_fields" ).prop( "disabled", false );
										$( ".synctr" ).css( "display", "none" );
										$( ".post_import_row" ).css( "display", "none" );
									}
								},
							}
						);
					}
				}
			);
		}
	);
	$( document ).ready(
		function () {
			$( "#authlink" ).on(
				"click",
				function (e) {
					$( "#authbtn" ).hide();
					document.getElementById( "authtext" ).style.display = "inline-block";
				}
			);
			$( "#revoke" ).on(
				"click",
				function (e) {
					document.getElementById( "authtext" ).style.display     = "none";
					document.getElementById( "client_token" ).style.display = "none";
				}
			);
		}
	);

	$( document ).ready(
		function () {
			var client_token = "";
			var client_id = $( "#client_id" ).val();
			if ($( "#client_token" ).length > 0) {
				client_token = $( "#client_token" ).val();
			}
			
			var tokenError = $( "#token-error" ).val();
			var navtab = iepapCoreGetParameterByName( "navtab" );
			var tab = iepapCoreGetParameterByName( "tab" );
			var isConnected = $( "#iepap-core-is-connected" ).val() === "1";
			var oauthMode = $( "#iepap-core-oauth-mode" ).val();

			var savedTab = null;
			if ( typeof localStorage !== 'undefined' ) {
				savedTab = localStorage.getItem( 'iepap_core_active_tab' );
			}

			var hasError = iepapCoreGetParameterByName( "error" ) !== null;

			var activeNavTab = "";

			// Priority 1: Explicit URL parameter or error
			var currentTabParam = navtab || tab;
			if ( hasError || 1 === parseInt( tokenError ) || currentTabParam === 'iepap-core-nav-googleapi' || currentTabParam === 'googleapi' || currentTabParam === 'api' ) {
				activeNavTab = 'iepap-core-nav-googleapi';
			} else if ( currentTabParam === 'iepap-core-nav-dashboard' || currentTabParam === 'dashboard' ) {
				activeNavTab = 'iepap-core-nav-dashboard';
			} else if ( currentTabParam === 'iepap-core-nav-freevspro' || currentTabParam === 'freevspro' ) {
				activeNavTab = 'iepap-core-nav-freevspro';
			} else if ( ( currentTabParam === 'iepap-core-nav-settings' || currentTabParam === 'settings' || currentTabParam === 'post-settings' || currentTabParam === 'user-settings' || currentTabParam === 'general-settings' ) && $( '#iepap-core-nav-settings' ).length ) {
				// The Settings tab is only rendered when the API connection works; otherwise fall back to the tab PHP selected.
				activeNavTab = 'iepap-core-nav-settings';
			}
			// Priority 2: Saved tab state in localStorage (only when the URL does not ask for a tab).
			// The saved tab must exist in the DOM and must not be the disabled Settings button.
			else if (
				! currentTabParam &&
				savedTab &&
				/^iepap-core-nav-[a-z0-9_-]+$/.test( savedTab ) &&
				$( '#' + savedTab ).length > 0 &&
				! $( 'button.navtablinks.' + savedTab ).is( ':disabled, .disabled' )
			) {
				activeNavTab = savedTab;
			}
			// Priority 3: Pre-rendered active tab by PHP
			if ( ! activeNavTab && $( ".navtablinks.active" ).length > 0 ) {
				var match = $( ".navtablinks.active" ).attr( "class" ).match( /iepap-core-nav-[a-z0-9_-]+/ );
				if ( match && match[0] && $( '#' + match[0] ).length > 0 ) {
					activeNavTab = match[0];
				}
			}
			// Priority 4: Fallback based on connection mode
			if ( ! activeNavTab ) {
				if ( oauthMode === 'direct' ) {
					if ( ! isConnected ) {
						activeNavTab = 'iepap-core-nav-dashboard';
					} else {
						activeNavTab = 'iepap-core-nav-settings';
					}
				} else {
					if ( client_id == "" ) {
						activeNavTab = 'iepap-core-nav-dashboard';
					} else if ( client_token == "" ) {
						activeNavTab = 'iepap-core-nav-googleapi';
					} else {
						activeNavTab = 'iepap-core-nav-settings';
					}
				}
			}

			// Activate main tab
			iepapCoreNavTab( null, activeNavTab );
			$( "." + activeNavTab ).addClass( "active" );

			// Handle Settings sub-tabs if Settings tab is active
			if ( activeNavTab === 'iepap-core-nav-settings' ) {
				var subtabParam = iepapCoreGetParameterByName( "subtab" );
				var savedSubTab = ( typeof localStorage !== 'undefined' ) ? localStorage.getItem( 'iepap_core_active_subtab' ) : null;
				var activeSubTab = "post-settings";

				if ( subtabParam && document.getElementById( subtabParam ) ) {
					activeSubTab = subtabParam;
				} else if ( tab && tab !== 'settings' && tab !== 'iepap-core-nav-settings' && document.getElementById( tab ) ) {
					activeSubTab = tab;
				} else if ( tab === "iepap-core-nav-license" ) {
					activeSubTab = "post-settings";
				} else if ( savedSubTab && document.getElementById( savedSubTab ) ) {
					activeSubTab = savedSubTab;
				}

				iepapCoreTab( null, activeSubTab );
				$( "button." + activeSubTab ).addClass( "active" );
			}
			var closeLabel = iepapCoreEscapeHtml( i18n.close || 'Close' );
			if ($( "#error-message" ).length > 0) {
				var message = $( "#error-message" ).val();
				$( ".alert-messages .container" ).append(
					'<div class="alert alert-danger fade in alert-dismissible" role="alert"><svg width="32" height="32" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg"><defs><style>.cls-1{fill:none;stroke:#721c24;stroke-linecap:round;stroke-linejoin:round;stroke-width:20px;}</style></defs><g data-name="Layer 2" id="Layer_2"><g data-name="E410, Error, Media, media player, multimedia" id="E410_Error_Media_media_player_multimedia"><circle class="cls-1" cx="256" cy="256" r="246"/><line class="cls-1" x1="371.47" x2="140.53" y1="140.53" y2="371.47"/><line class="cls-1" x1="371.47" x2="140.53" y1="371.47" y2="140.53"/></g></g></svg>' +
					'<span class="alert-message-text">' + message + '</span>' +
					'<a href="#" class="close" data-dismiss="alert" aria-label="' + closeLabel + '" title="' + closeLabel + '">×</a></div>'
				);
			}
			if ($( "#success-message" ).length > 0) {
				var message = $( "#success-message" ).val();
				$( ".alert-messages .container" ).append(
					'<div class="alert alert-success fade in alert-dismissible" role="alert"><svg fill="#000000" height="32" width="32" version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"  viewBox="0 0 52 52" xml:space="preserve"><g><path d="M26,0C11.664,0,0,11.663,0,26s11.664,26,26,26s26-11.663,26-26S40.336,0,26,0z M26,50C12.767,50,2,39.233,2,26S12.767,2,26,2s24,10.767,24,24S39.233,50,26,50z"/><path d="M38.252,15.336l-15.369,17.29l-9.259-7.407c-0.43-0.345-1.061-0.274-1.405,0.156c-0.345,0.432-0.275,1.061,0.156,1.406l10,8C22.559,34.928,22.78,35,23,35c0.276,0,0.551-0.114,0.748-0.336l16-18c0.367-0.412,0.33-1.045-0.083-1.411C39.251,14.885,38.62,14.922,38.252,15.336z"/></g></svg>' +
					'<span class="alert-message-text">' + message + '</span>' +
					'<a href="#" class="close" data-dismiss="alert" aria-label="' + closeLabel + '" title="' + closeLabel + '">×</a></div>'
				);
			}
			if ($( "#info-message" ).length > 0) {
				var message = $( "#info-message" ).val();
				$( ".alert-messages .container" ).append(
					'<div class="alert alert-info fade in alert-dismissible"><svg fill="#000000" width="32" height="32" viewBox="0 0 1920 1920" xmlns="http://www.w3.org/2000/svg"><path d="M960 0c530.193 0 960 429.807 960 960s-429.807 960-960 960S0 1490.193 0 960 429.807 0 960 0Zm0 101.053c-474.384 0-858.947 384.563-858.947 858.947S485.616 1818.947 960 1818.947 1818.947 1434.384 1818.947 960 1434.384 101.053 960 101.053Zm-42.074 626.795c-85.075 39.632-157.432 107.975-229.844 207.898-10.327 14.249-10.744 22.907-.135 30.565 7.458 5.384 11.792 3.662 22.656-7.928 1.453-1.562 1.453-1.562 2.94-3.174 9.391-10.17 16.956-18.8 33.115-37.565 53.392-62.005 79.472-87.526 120.003-110.867 35.075-20.198 65.9 9.485 60.03 47.471-1.647 10.664-4.483 18.534-11.791 35.432-2.907 6.722-4.133 9.646-5.496 13.23-13.173 34.63-24.269 63.518-47.519 123.85l-1.112 2.886c-7.03 18.242-7.03 18.242-14.053 36.48-30.45 79.138-48.927 127.666-67.991 178.988l-1.118 3.008a10180.575 10180.575 0 0 0-10.189 27.469c-21.844 59.238-34.337 97.729-43.838 138.668-1.484 6.37-1.484 6.37-2.988 12.845-5.353 23.158-8.218 38.081-9.82 53.42-2.77 26.522-.543 48.24 7.792 66.493 9.432 20.655 29.697 35.43 52.819 38.786 38.518 5.592 75.683 5.194 107.515-2.048 17.914-4.073 35.638-9.405 53.03-15.942 50.352-18.932 98.861-48.472 145.846-87.52 41.11-34.26 80.008-76 120.788-127.872 3.555-4.492 3.555-4.492 7.098-8.976 12.318-15.707 18.352-25.908 20.605-36.683 2.45-11.698-7.439-23.554-15.343-19.587-3.907 1.96-7.993 6.018-14.22 13.872-4.454 5.715-6.875 8.77-9.298 11.514-9.671 10.95-19.883 22.157-30.947 33.998-18.241 19.513-36.775 38.608-63.656 65.789-13.69 13.844-30.908 25.947-49.42 35.046-29.63 14.559-56.358-3.792-53.148-36.635 2.118-21.681 7.37-44.096 15.224-65.767 17.156-47.367 31.183-85.659 62.216-170.048 13.459-36.6 19.27-52.41 26.528-72.201 21.518-58.652 38.696-105.868 55.04-151.425 20.19-56.275 31.596-98.224 36.877-141.543 3.987-32.673-5.103-63.922-25.834-85.405-22.986-23.816-55.68-34.787-96.399-34.305-45.053.535-97.607 15.256-145.963 37.783Zm308.381-388.422c-80.963-31.5-178.114 22.616-194.382 108.33-11.795 62.124 11.412 115.76 58.78 138.225 93.898 44.531 206.587-26.823 206.592-130.826.005-57.855-24.705-97.718-70.99-115.729Z" fill-rule="evenodd"/></svg>' +
					'<span class="alert-message-text">' + message + '</span>' +
					'<a href="#" class="close" data-dismiss="alert" aria-label="' + closeLabel + '" title="' + closeLabel + '">×</a></div>'
				);
			}
		}
	);
	$( window ).on(
		'load',
		function () {
			$( ".synctr" ).hide();
			$( ".post_import_row" ).hide();
			$( ".iepap_core_crud_post_row" ).hide();
			$( ".cust_import_row" ).hide();
			$( ".iepap_core_crud_cust_row" ).hide();
			$( "#iepap-core-headers-notice" ).hide();

			$( "#iepap-core-sortable" ).sortable(
				{
					disabled: false,
				}
			);
			$( "#woo-user-sortable" ).sortable(
				{
					disabled: false,
				}
			);
			$("#iepap-core-sortable").sortable("destroy");
			$("#woo-user-sortable").sortable("destroy");

			if ($( "#post_settings_checkbox" ).is( ":checked" )) {
				$( ".post_spreadsheet_row" ).show();
			} else {
				$( ".post_spreadsheet_row" ).hide();
			}
			

			var prevSheetId = $( "#iepap_core_spreadsheet" ).val();

			if (prevSheetId != "") {
				$( ".synctr" ).show();
				$( "#iepap-core-headers-notice" ).show();
			}

			if (
			$( "#post_settings_checkbox" ).is( ":checked" ) &&
			$( "#import_checkbox" ).is( ":checked" )
			) {
				$( ".iepap_core_crud_post_row" ).show();
			} else {
				$( ".iepap_core_crud_post_row" ).hide();
			}

			if ($( "#import_checkbox" ).is( ":checked" )) {
				$( ".iepap_core_crud_post_row" ).show();
				if (
				$( "#insert_checkbox" ).is( ":checked" ) ||
				$( "#update_checkbox" ).is( ":checked" ) ||
				$( "#delete_checkbox" ).is( ":checked" )
				) {
					$( ".post_import_row" ).show();
				} else {
					$( ".post_import_row" ).hide();
				}
			} else {
				$( ".post_import_row" ).hide();
				$( ".iepap_core_crud_post_row" ).hide();
			}

			var i        = 1;
			var temp     = 0;
			var tblCount = $( "#mainform > table" ).length;
			$( "#mainform table" ).each(
				function () {
					if (parseInt( tblCount ) === i) {
						$( this ).addClass( "iepap-core-section-last" );
					} else {
						if (tblCount > 5 && parseInt( i ) === 3) {
							$( this ).addClass( "iepap-core-section-2" );
							temp = 1;
						} else {
							$( this ).addClass( "iepap-core-section-" + (i - temp) );
						}
					}
					i++;
				}
			);
			$(
				".iepap-core-section-4 label input[type='checkbox'],.iepap-core-section-last label input[type='checkbox'],#product_names_as_sheet"
			).after( "<span class='checkbox-switch'></span>" );
		}
	);
	
	$( document ).ready(
		function () {

			$( "#import_checkbox" ).on(
				"change",
				function () {
					if (this.checked) {
						$( ".iepap_core_crud_post_row" ).fadeIn();
						if (
						$( "#insert_checkbox" ).is( ":checked" ) ||
						$( "#update_checkbox" ).is( ":checked" ) ||
						$( "#delete_checkbox" ).is( ":checked" )
						) {
							$( ".post_import_row" ).fadeIn();
						} else {
							$( ".post_import_row" ).fadeOut();
						}
					} else {
						$( ".iepap_core_crud_post_row" ).fadeOut();
						$( ".post_import_row" ).fadeOut();
						$( "#insert_checkbox" ).prop( "checked", false ); // Unchecks it.
						$( "#update_checkbox" ).prop( "checked", false ); // Unchecks it.
						$( "#delete_checkbox" ).prop( "checked", false ); // Unchecks it.
						$( "li.insertpost" ).remove();
						$( "li.updatepost" ).remove();
						$( "li.deletepost" ).remove();
					}
				}
			);
			$( "#insert_checkbox" ).on(
				"change",
				function () {
					if (this.checked) {
						var inserttext = "Insert";
						$( "#iepap-core-sortable" ).append(
							'<li class="default-post-sheet ui-state-default ui-sortable-handle insertpost">  <label> <span class="postSheet-left">  <span class="wootextfield">' +
							inserttext +
							'</span> </span> <span class="postSheet-right"> <input type="checkbox" name="header_fields_custom[]" value="' +
							inserttext +
							'" class="headers_chk1" hidden="true" checked><input type="checkbox" name="header_fields[]" id="" class="headers_chk" value="' +
							inserttext +
							'" checked>  <span class="ui-icon ui-icon-caret-2-n-s iepap-core-tooltio-link">   <svg width="17" height="16" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg"> <mask id="mask0_384_3228" style="mask-type:alpha" maskUnits="userSpaceOnUse" x="0" y="0" width="17" height="16"> <rect x="0.5" width="16" height="16" fill="#D9D9D9"/> </mask> <g mask="url(#mask0_384_3228)"> <path d="M5.95875 13.67C5.55759 13.67 5.21418 13.5272 4.92851 13.2415C4.64284 12.9558 4.5 12.6124 4.5 12.2113C4.5 11.8101 4.64284 11.4667 4.92851 11.181C5.21418 10.8953 5.55759 10.7525 5.95875 10.7525C6.35991 10.7525 6.70332 10.8953 6.98899 11.181C7.27466 11.4667 7.4175 11.8101 7.4175 12.2113C7.4175 12.6124 7.27466 12.9558 6.98899 13.2415C6.70332 13.5272 6.35991 13.67 5.95875 13.67ZM10.335 13.67C9.93384 13.67 9.59043 13.5272 9.30476 13.2415C9.01909 12.9558 8.87625 12.6124 8.87625 12.2113C8.87625 11.8101 9.01909 11.4667 9.30476 11.181C9.59043 10.8953 9.93384 10.7525 10.335 10.7525C10.7362 10.7525 11.0796 10.8953 11.3652 11.181C11.6509 11.4667 11.7937 11.8101 11.7937 12.2113C11.7937 12.6124 11.6509 12.9558 11.3652 13.2415C11.0796 13.5272 10.7362 13.67 10.335 13.67ZM5.95875 9.29375C5.55759 9.29375 5.21418 9.15091 4.92851 8.86524C4.64284 8.57957 4.5 8.23616 4.5 7.835C4.5 7.43384 4.64284 7.09043 4.92851 6.80476C5.21418 6.51909 5.55759 6.37625 5.95875 6.37625C6.35991 6.37625 6.70332 6.51909 6.98899 6.80476C7.27466 7.09043 7.4175 7.43384 7.4175 7.835C7.4175 8.23616 7.27466 8.57957 6.98899 8.86524C6.70332 9.15091 6.35991 9.29375 5.95875 9.29375ZM10.335 9.29375C9.93384 9.29375 9.59043 9.15091 9.30476 8.86524C9.01909 8.57957 8.87625 8.23616 8.87625 7.835C8.87625 7.43384 9.01909 7.09043 9.30476 6.80476C9.59043 6.51909 9.93384 6.37625 10.335 6.37625C10.7362 6.37625 11.0796 6.51909 11.3652 6.80476C11.6509 7.09043 11.7937 7.43384 11.7937 7.835C11.7937 8.23616 11.6509 8.57957 11.3652 8.86524C11.0796 9.15091 10.7362 9.29375 10.335 9.29375ZM5.95875 4.9175C5.55759 4.9175 5.21418 4.77466 4.92851 4.48899C4.64284 4.20332 4.5 3.85991 4.5 3.45875C4.5 3.05759 4.64284 2.71418 4.92851 2.42851C5.21418 2.14284 5.55759 2 5.95875 2C6.35991 2 6.70332 2.14284 6.98899 2.42851C7.27466 2.71418 7.4175 3.05759 7.4175 3.45875C7.4175 3.85991 7.27466 4.20332 6.98899 4.48899C6.70332 4.77466 6.35991 4.9175 5.95875 4.9175ZM10.335 4.9175C9.93384 4.9175 9.59043 4.77466 9.30476 4.48899C9.01909 4.20332 8.87625 3.85991 8.87625 3.45875C8.87625 3.05759 9.01909 2.71418 9.30476 2.42851C9.59043 2.14284 9.93384 2 10.335 2C10.7362 2 11.0796 2.14284 11.3652 2.42851C11.6509 2.71418 11.7937 3.05759 11.7937 3.45875C11.7937 3.85991 11.6509 4.20332 11.3652 4.48899C11.0796 4.77466 10.7362 4.9175 10.335 4.9175Z" fill="#64748B"/></g></svg></svg><span class="tooltip-text">' + i18n.dragDrop + '</span></span></span></label></li>'
						);
					} else {
						$( "li.insertpost" ).remove();
					}
				}
			);
			$( "#update_checkbox" ).on(
				"change",
				function () {
					if (this.checked) {
						var updatetext = "Update";
						$( "#iepap-core-sortable" ).append(
							'<li class="default-post-sheet ui-state-default ui-sortable-handle updatepost">  <label> <span class="postSheet-left">  <span class="wootextfield">' +
							updatetext +
							'</span> </span> <span class="postSheet-right"> <input type="checkbox" name="header_fields_custom[]" value="' +
							updatetext +
							'" class="headers_chk1" hidden="true" checked><input type="checkbox" name="header_fields[]" id="" class="headers_chk" value="' +
							updatetext +
							'" checked>  <span class="ui-icon ui-icon-caret-2-n-s iepap-core-tooltio-link">   <svg width="17" height="16" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg"> <mask id="mask0_384_3228" style="mask-type:alpha" maskUnits="userSpaceOnUse" x="0" y="0" width="17" height="16"> <rect x="0.5" width="16" height="16" fill="#D9D9D9"/> </mask> <g mask="url(#mask0_384_3228)"> <path d="M5.95875 13.67C5.55759 13.67 5.21418 13.5272 4.92851 13.2415C4.64284 12.9558 4.5 12.6124 4.5 12.2113C4.5 11.8101 4.64284 11.4667 4.92851 11.181C5.21418 10.8953 5.55759 10.7525 5.95875 10.7525C6.35991 10.7525 6.70332 10.8953 6.98899 11.181C7.27466 11.4667 7.4175 11.8101 7.4175 12.2113C7.4175 12.6124 7.27466 12.9558 6.98899 13.2415C6.70332 13.5272 6.35991 13.67 5.95875 13.67ZM10.335 13.67C9.93384 13.67 9.59043 13.5272 9.30476 13.2415C9.01909 12.9558 8.87625 12.6124 8.87625 12.2113C8.87625 11.8101 9.01909 11.4667 9.30476 11.181C9.59043 10.8953 9.93384 10.7525 10.335 10.7525C10.7362 10.7525 11.0796 10.8953 11.3652 11.181C11.6509 11.4667 11.7937 11.8101 11.7937 12.2113C11.7937 12.6124 11.6509 12.9558 11.3652 13.2415C11.0796 13.5272 10.7362 13.67 10.335 13.67ZM5.95875 9.29375C5.55759 9.29375 5.21418 9.15091 4.92851 8.86524C4.64284 8.57957 4.5 8.23616 4.5 7.835C4.5 7.43384 4.64284 7.09043 4.92851 6.80476C5.21418 6.51909 5.55759 6.37625 5.95875 6.37625C6.35991 6.37625 6.70332 6.51909 6.98899 6.80476C7.27466 7.09043 7.4175 7.43384 7.4175 7.835C7.4175 8.23616 7.27466 8.57957 6.98899 8.86524C6.70332 9.15091 6.35991 9.29375 5.95875 9.29375ZM10.335 9.29375C9.93384 9.29375 9.59043 9.15091 9.30476 8.86524C9.01909 8.57957 8.87625 8.23616 8.87625 7.835C8.87625 7.43384 9.01909 7.09043 9.30476 6.80476C9.59043 6.51909 9.93384 6.37625 10.335 6.37625C10.7362 6.37625 11.0796 6.51909 11.3652 6.80476C11.6509 7.09043 11.7937 7.43384 11.7937 7.835C11.7937 8.23616 11.6509 8.57957 11.3652 8.86524C11.0796 9.15091 10.7362 9.29375 10.335 9.29375ZM5.95875 4.9175C5.55759 4.9175 5.21418 4.77466 4.92851 4.48899C4.64284 4.20332 4.5 3.85991 4.5 3.45875C4.5 3.05759 4.64284 2.71418 4.92851 2.42851C5.21418 2.14284 5.55759 2 5.95875 2C6.35991 2 6.70332 2.14284 6.98899 2.42851C7.27466 2.71418 7.4175 3.05759 7.4175 3.45875C7.4175 3.85991 7.27466 4.20332 6.98899 4.48899C6.70332 4.77466 6.35991 4.9175 5.95875 4.9175ZM10.335 4.9175C9.93384 4.9175 9.59043 4.77466 9.30476 4.48899C9.01909 4.20332 8.87625 3.85991 8.87625 3.45875C8.87625 3.05759 9.01909 2.71418 9.30476 2.42851C9.59043 2.14284 9.93384 2 10.335 2C10.7362 2 11.0796 2.14284 11.3652 2.42851C11.6509 2.71418 11.7937 3.05759 11.7937 3.45875C11.7937 3.85991 11.6509 4.20332 11.3652 4.48899C11.0796 4.77466 10.7362 4.9175 10.335 4.9175Z" fill="#64748B"/></g></svg></svg><span class="tooltip-text">' + i18n.dragDrop + '</span></span></span></label></li>'
						);
					} else {
						$( "li.updatepost" ).remove();
					}
				}
			);
			$( "#delete_checkbox" ).on(
				"change",
				function () {
					if (this.checked) {
						var deletetext = "Delete";
						$( "#iepap-core-sortable" ).append(
							'<li class="default-post-sheet ui-state-default ui-sortable-handle deletepost">  <label> <span class="postSheet-left">  <span class="wootextfield">' +
							deletetext +
							'</span> </span> <span class="postSheet-right"> <input type="checkbox" name="header_fields_custom[]" value="' +
							deletetext +
							'" class="headers_chk1" hidden="true" checked><input type="checkbox" name="header_fields[]" id="" class="headers_chk" value="' +
							deletetext +
							'" checked>  <span class="ui-icon ui-icon-caret-2-n-s iepap-core-tooltio-link">   <svg width="17" height="16" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg"> <mask id="mask0_384_3228" style="mask-type:alpha" maskUnits="userSpaceOnUse" x="0" y="0" width="17" height="16"> <rect x="0.5" width="16" height="16" fill="#D9D9D9"/> </mask> <g mask="url(#mask0_384_3228)"> <path d="M5.95875 13.67C5.55759 13.67 5.21418 13.5272 4.92851 13.2415C4.64284 12.9558 4.5 12.6124 4.5 12.2113C4.5 11.8101 4.64284 11.4667 4.92851 11.181C5.21418 10.8953 5.55759 10.7525 5.95875 10.7525C6.35991 10.7525 6.70332 10.8953 6.98899 11.181C7.27466 11.4667 7.4175 11.8101 7.4175 12.2113C7.4175 12.6124 7.27466 12.9558 6.98899 13.2415C6.70332 13.5272 6.35991 13.67 5.95875 13.67ZM10.335 13.67C9.93384 13.67 9.59043 13.5272 9.30476 13.2415C9.01909 12.9558 8.87625 12.6124 8.87625 12.2113C8.87625 11.8101 9.01909 11.4667 9.30476 11.181C9.59043 10.8953 9.93384 10.7525 10.335 10.7525C10.7362 10.7525 11.0796 10.8953 11.3652 11.181C11.6509 11.4667 11.7937 11.8101 11.7937 12.2113C11.7937 12.6124 11.6509 12.9558 11.3652 13.2415C11.0796 13.5272 10.7362 13.67 10.335 13.67ZM5.95875 9.29375C5.55759 9.29375 5.21418 9.15091 4.92851 8.86524C4.64284 8.57957 4.5 8.23616 4.5 7.835C4.5 7.43384 4.64284 7.09043 4.92851 6.80476C5.21418 6.51909 5.55759 6.37625 5.95875 6.37625C6.35991 6.37625 6.70332 6.51909 6.98899 6.80476C7.27466 7.09043 7.4175 7.43384 7.4175 7.835C7.4175 8.23616 7.27466 8.57957 6.98899 8.86524C6.70332 9.15091 6.35991 9.29375 5.95875 9.29375ZM10.335 9.29375C9.93384 9.29375 9.59043 9.15091 9.30476 8.86524C9.01909 8.57957 8.87625 8.23616 8.87625 7.835C8.87625 7.43384 9.01909 7.09043 9.30476 6.80476C9.59043 6.51909 9.93384 6.37625 10.335 6.37625C10.7362 6.37625 11.0796 6.51909 11.3652 6.80476C11.6509 7.09043 11.7937 7.43384 11.7937 7.835C11.7937 8.23616 11.6509 8.57957 11.3652 8.86524C11.0796 9.15091 10.7362 9.29375 10.335 9.29375ZM5.95875 4.9175C5.55759 4.9175 5.21418 4.77466 4.92851 4.48899C4.64284 4.20332 4.5 3.85991 4.5 3.45875C4.5 3.05759 4.64284 2.71418 4.92851 2.42851C5.21418 2.14284 5.55759 2 5.95875 2C6.35991 2 6.70332 2.14284 6.98899 2.42851C7.27466 2.71418 7.4175 3.05759 7.4175 3.45875C7.4175 3.85991 7.27466 4.20332 6.98899 4.48899C6.70332 4.77466 6.35991 4.9175 5.95875 4.9175ZM10.335 4.9175C9.93384 4.9175 9.59043 4.77466 9.30476 4.48899C9.01909 4.20332 8.87625 3.85991 8.87625 3.45875C8.87625 3.05759 9.01909 2.71418 9.30476 2.42851C9.59043 2.14284 9.93384 2 10.335 2C10.7362 2 11.0796 2.14284 11.3652 2.42851C11.6509 2.71418 11.7937 3.05759 11.7937 3.45875C11.7937 3.85991 11.6509 4.20332 11.3652 4.48899C11.0796 4.77466 10.7362 4.9175 10.335 4.9175Z" fill="#64748B"/></g></svg></svg><span class="tooltip-text">' + i18n.dragDrop + '</span></span></span></label></li>'
						);
					} else {
						$( "li.deletepost" ).remove();
					}
				}
			);

			iepapCoreAddScheduleWeeklyDays( "post_autoimport_" );
			var val = $(
				'input[name="post_autoimport_scheduling_enable"]:checked'
			).val();
			iepapCoreShowSchedule( val, "post", "auto_import" );

			if (
			$( "#user_settings_checkbox" ).is( ":checked" ) &&
			$( "#import_user_checkbox" ).is( ":checked" )
			) {
				$( ".iepap_core_crud_user_row" ).show();
			} else {
				$( ".iepap_core_crud_user_row" ).hide();
			}

			iepapCoreAddScheduleWeeklyDays( "user_autosync_" );
			iepapCoreAddScheduleWeeklyDays( "user_autoimport_" );

			
			var val = $( 'input[name="user_autosync_scheduling_enable"]:checked' ).val();
			iepapCoreShowSchedule( val, "user", "auto_sync" );
			var val = $(
				'input[name="user_autoimport_scheduling_enable"]:checked'
			).val();
			iepapCoreShowSchedule( val, "user", "auto_import" );

		}
	);

	$( document ).ready(
		function () {
			$( ".sync_all_fromtodate" ).hide();

		}
	);
	$( document ).ready(
		function () {
			var newRequest = $( "#iepap_core_spreadsheet" ).val();
			if (newRequest != "new" && newRequest != "" && newRequest != 0) {
				var slink =
				'<a id="view_spreadsheet" target="_blank" href="https://docs.google.com/spreadsheets/d/' +
				newRequest +
				'" class="iepap-core-button iepap-core-tooltio-link view_spreadsheet"><svg width="19" height="14" viewBox="0 0 19 14" fill="none" xmlns="http://www.w3.org/2000/svg"> <path d="M9.49967 10.8334C10.5413 10.8334 11.4268 10.4688 12.1559 9.73962C12.8851 9.01046 13.2497 8.12504 13.2497 7.08337C13.2497 6.04171 12.8851 5.15629 12.1559 4.42712C11.4268 3.69796 10.5413 3.33337 9.49967 3.33337C8.45801 3.33337 7.57259 3.69796 6.84342 4.42712C6.11426 5.15629 5.74967 6.04171 5.74967 7.08337C5.74967 8.12504 6.11426 9.01046 6.84342 9.73962C7.57259 10.4688 8.45801 10.8334 9.49967 10.8334ZM9.49967 9.33337C8.87467 9.33337 8.34343 9.11462 7.90593 8.67712C7.46843 8.23962 7.24967 7.70837 7.24967 7.08337C7.24967 6.45837 7.46843 5.92712 7.90593 5.48962C8.34343 5.05212 8.87467 4.83337 9.49967 4.83337C10.1247 4.83337 10.6559 5.05212 11.0934 5.48962C11.5309 5.92712 11.7497 6.45837 11.7497 7.08337C11.7497 7.70837 11.5309 8.23962 11.0934 8.67712C10.6559 9.11462 10.1247 9.33337 9.49967 9.33337ZM9.49967 13.3334C7.4719 13.3334 5.62467 12.7674 3.95801 11.6355C2.29134 10.5035 1.08301 8.98615 0.333008 7.08337C1.08301 5.1806 2.29134 3.66324 3.95801 2.53129C5.62467 1.39935 7.4719 0.833374 9.49967 0.833374C11.5275 0.833374 13.3747 1.39935 15.0413 2.53129C16.708 3.66324 17.9163 5.1806 18.6663 7.08337C17.9163 8.98615 16.708 10.5035 15.0413 11.6355C13.3747 12.7674 11.5275 13.3334 9.49967 13.3334ZM9.49967 11.6667C11.0691 11.6667 12.5101 11.2535 13.8226 10.4271C15.1351 9.60073 16.1386 8.48615 16.833 7.08337C16.1386 5.6806 15.1351 4.56601 13.8226 3.73962C12.5101 2.91323 11.0691 2.50004 9.49967 2.50004C7.93023 2.50004 6.48926 2.91323 5.17676 3.73962C3.86426 4.56601 2.86079 5.6806 2.16634 7.08337C2.86079 8.48615 3.86426 9.60073 5.17676 10.4271C6.48926 11.2535 7.93023 11.6667 9.49967 11.6667Z" fill="#383E46"/> </svg><span class="tooltip-text">' + i18n.viewSpreadsheet + '</span></a><a id="clear_spreadsheet" href="" class="iepap-core-button iepap-core-tooltio-link"><svg width="19" height="19" viewBox="0 0 19 19" fill="none" xmlns="http://www.w3.org/2000/svg"> <path d="M8.66674 8.66671H10.3334V2.83337C10.3334 2.59726 10.2535 2.39935 10.0938 2.23962C9.9341 2.0799 9.73619 2.00004 9.50008 2.00004C9.26397 2.00004 9.06605 2.0799 8.90633 2.23962C8.7466 2.39935 8.66674 2.59726 8.66674 2.83337V8.66671ZM3.66674 12H15.3334V10.3334H3.66674V12ZM2.45841 17H4.50008V15.3334C4.50008 15.0973 4.57994 14.8993 4.73966 14.7396C4.89938 14.5799 5.0973 14.5 5.33341 14.5C5.56952 14.5 5.76744 14.5799 5.92716 14.7396C6.08688 14.8993 6.16674 15.0973 6.16674 15.3334V17H8.66674V15.3334C8.66674 15.0973 8.7466 14.8993 8.90633 14.7396C9.06605 14.5799 9.26397 14.5 9.50008 14.5C9.73619 14.5 9.9341 14.5799 10.0938 14.7396C10.2535 14.8993 10.3334 15.0973 10.3334 15.3334V17H12.8334V15.3334C12.8334 15.0973 12.9133 14.8993 13.073 14.7396C13.2327 14.5799 13.4306 14.5 13.6667 14.5C13.9029 14.5 14.1008 14.5799 14.2605 14.7396C14.4202 14.8993 14.5001 15.0973 14.5001 15.3334V17H16.5417L15.7084 13.6667H3.29174L2.45841 17ZM16.5417 18.6667H2.45841C1.91674 18.6667 1.47924 18.4514 1.14591 18.0209C0.812577 17.5903 0.715354 17.1112 0.854243 16.5834L2.00008 12V10.3334C2.00008 9.87504 2.16327 9.48268 2.48966 9.15629C2.81605 8.8299 3.20841 8.66671 3.66674 8.66671H7.00008V2.83337C7.00008 2.13893 7.24313 1.54865 7.72924 1.06254C8.21535 0.57643 8.80563 0.333374 9.50008 0.333374C10.1945 0.333374 10.7848 0.57643 11.2709 1.06254C11.757 1.54865 12.0001 2.13893 12.0001 2.83337V8.66671H15.3334C15.7917 8.66671 16.1841 8.8299 16.5105 9.15629C16.8369 9.48268 17.0001 9.87504 17.0001 10.3334V12L18.1459 16.5834C18.3265 17.1112 18.2466 17.5903 17.9063 18.0209C17.566 18.4514 17.1112 18.6667 16.5417 18.6667Z" fill="#383E46"/> </svg><span class="tooltip-text">' + i18n.clearSpreadsheet + '</span> </a><img src="" id="clearloader"><a id="down_spreadsheet" target="_blank" href="https://docs.google.com/spreadsheets/d/' +
				newRequest +
				'/export?format=xlsx" class="iepap-core-button iepap-core-tooltio-link down_spreadsheet"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="none" stroke="#383E46" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 3.33c2.98 1.72 5 4.96 5 8.66 0 5.52-4.48 10-10 10 -5.53 0-10-4.48-10-10 0-3.71 2.01-6.94 5-8.67m1 8.66l4 4m0 0l4-4m-4 4v-14"/></svg><span class="tooltip-text">' + i18n.downloadSpreadsheet + '</span></a> ';
				$( "#iepap_core_spreadsheet" ).after( slink );
			}

		}
	);

	$( document ).ready(
		function () {
			$( ".custom-post-input-div" ).hide();
		}
	);
})( jQuery );

function iepapCoreTab(evt, tabName) {
	"use strict";
	var targetEl = document.getElementById( tabName );
	if ( ! targetEl ) {
		return;
	}
	var i, tabContent, tabLinks;
	tabContent           = document.getElementsByClassName( "tabcontent" );
	var tabContentlength = tabContent.length;
	for (i = 0; i < tabContentlength; i++) {
		tabContent[i].style.display = "none";
	}
	tabLinks      = document.getElementsByClassName( "tablinks" );
	var tablength = tabLinks.length;
	for (i = 0; i < tablength; i++) {
		tabLinks[i].className = tabLinks[i].className.replace( " active", "" );
	}
	targetEl.style.display = "block";
	if (evt && evt.currentTarget) {
		evt.currentTarget.className += " active";
	} else {
		var activeBtn = document.querySelector( "button." + tabName );
		if (activeBtn) {
			activeBtn.className += " active";
		}
	}
	if ( typeof localStorage !== 'undefined' ) {
		localStorage.setItem( 'iepap_core_active_subtab', tabName );
	}
	if ( window.history.replaceState ) {
		var url = new URL( window.location.href );
		url.searchParams.set( 'subtab', tabName );
		window.history.replaceState( {}, document.title, url.pathname + url.search );
	}
}
function iepapCoreNavTab(evt, tabName) { 
	"use strict";
	var i, tabContent, tabLinks;
	tabContent           = document.getElementsByClassName( "navtabcontent" );
	var tabContentlength = tabContent.length;
	for (i = 0; i < tabContentlength; i++) {
		// Skip currently visible tab.
		if (tabContent[i].id === tabName && tabContent[i].style.display === "block") {
			continue;
		}
		tabContent[i].style.display = "none";
	}
	tabLinks      = document.getElementsByClassName( "navtablinks" );
	var tablength = tabLinks.length;
	for (i = 0; i < tablength; i++) {
		// Skip currently active link.
		if (
			evt &&
			typeof evt !== "undefined" &&
			tabLinks[i] === evt.currentTarget &&
			tabLinks[i].className.indexOf(" active") !== -1
		) {
			continue;
		}
		tabLinks[i].className = tabLinks[i].className.replace( " active", "" );
	}
	var element = document.getElementById( tabName );
	if (!element && tabName.indexOf('iepap-core-nav-') === -1) {
		element = document.getElementById('iepap-core-nav-' + tabName);
		tabName = 'iepap-core-nav-' + tabName;
	}
	if (element) {
		element.style.display = "block";
	}
	if (evt && evt.currentTarget) {
		evt.currentTarget.className += " active";
	} else {
		var activeBtn = document.querySelector( "button." + tabName );
		if (activeBtn && !activeBtn.classList.contains("active")) {
			activeBtn.className += " active";
		}
	}
	if (tabName) {
		if ( typeof localStorage !== 'undefined' ) {
			localStorage.setItem( 'iepap_core_active_tab', tabName );
		}
		if ( window.history.replaceState ) {
			var publicTabName = tabName.replace( 'iepap-core-nav-', '' );
			var url = new URL( window.location.href );
			url.searchParams.set( 'tab', publicTabName );
			window.history.replaceState( {}, document.title, url.pathname + url.search );
		}
	}
}
function iepapCoreNavTabFreeVsPro(evt, tabName) {
	"use strict";
	iepapCoreNavTab( null, tabName );
	var btn = document.querySelector( "button.iepap-core-nav-freevspro" );
	if ( btn && ! btn.classList.contains( "active" ) ) {
		btn.className += " active";
	}
	window.scrollTo({
		top: 0,
		behavior: 'smooth'
	});
}
function iepapCoreNavTabLetsBegin(evt, tabName) {
	"use strict";
	iepapCoreNavTab( null, tabName );
	var btn = document.querySelector( "button.iepap-core-nav-googleapi" );
	if ( btn && ! btn.classList.contains( "active" ) ) {
		btn.className += " active";
	}
	window.scrollTo({
		top: 0,
		behavior: 'smooth'
	});
}

function iepapCoreGetParameterByName(name, url) {
	"use strict";
	if ( ! url) {
		url = window.location.href;
	}
	name      = name.replace( /[\[\]]/g, "\\jQuery&" );
	var regex = new RegExp( "[?&]" + name + "(=([^&#]*)|&|#|jQuery)" ),
	results   = regex.exec( url );
	if ( ! results) {
		return null;
	}
	if ( ! results[2]) {
		return "";
	}
	return decodeURIComponent( results[2].replace( /\+/g, " " ) );
}

function iepapCoreCopy(id, targetid) {
	var copyText   = document.getElementById( id );
	var textArea   = document.createElement( "textarea" );
	textArea.value = copyText.textContent;
	document.body.appendChild( textArea );
	textArea.select();
	document.execCommand( "Copy" );
	textArea.remove();
	if ( ! jQuery( "#" + targetid ).hasClass( "tooltip-click" )) {
		jQuery( "#" + targetid ).addClass( "tooltip-click" );
		setTimeout(
			function () {
				jQuery( "#" + targetid ).removeClass( "tooltip-click" );
			},
			1000
		);
	}
}


function iepapCoreShowSchedule(val, setting, schedule_type) {
	var idPrefix   = "";
	var namePrefix = "";
	if ("post" == setting) {
		if ("auto_sync" == schedule_type) {
			idPrefix   = "post-autosync-";
			namePrefix = "post_autosync_";
		} else if ("auto_import" == schedule_type) {
			idPrefix   = "post-autoimport-";
			namePrefix = "post_autoimport_";
		}
	} else if ("user" == setting) {
		if ("auto_sync" == schedule_type) {
			idPrefix   = "user-autosync-";
			namePrefix = "user_autosync_";
		} else if ("auto_import" == schedule_type) {
			idPrefix   = "user-autoimport-";
			namePrefix = "user_autoimport_";
		}
	}

	var intervalval = jQuery(
		'input[name="' + namePrefix + 'scheduling_run_on"]:checked'
	).val();
	iepapCoreShowInterval( intervalval, setting, schedule_type );
	if (val == "0") {
		jQuery( "#" + idPrefix + "automatic-scheduling" ).slideUp();
	} else if (val == "1") {
		jQuery( "#" + idPrefix + "automatic-scheduling" ).slideDown();
	}
}
function iepapCoreShowInterval(val, setting, schedule_type) {
	var idPrefix = "";
	if ("post" == setting) {
		if ("auto_sync" == schedule_type) {
			idPrefix = "post_autosync_";
		} else if ("auto_import" == schedule_type) {
			idPrefix = "post_autoimport_";
		}
	} else if ("user" == setting) {
		if ("auto_sync" == schedule_type) {
			idPrefix = "user_autosync_";
		} else if ("auto_import" == schedule_type) {
			idPrefix = "user_autoimport_";
		}
	}

	if (val == "weekly") {
		jQuery( "#" + idPrefix + "weekly" ).slideDown( 200 );
		jQuery( "#" + idPrefix + "scheduling_date" ).slideUp( 175 );
		jQuery( "#" + idPrefix + "schedule_recurrence" ).slideUp( 175 );
	} else if (val == "onetime") {
		jQuery( "#" + idPrefix + "scheduling_date" ).slideDown( 200 );
		jQuery( "#" + idPrefix + "weekly" ).slideUp( 175 );
		jQuery( "#" + idPrefix + "schedule_recurrence" ).slideUp( 175 );
	} else if (val == "recurrence") {
		jQuery( "#" + idPrefix + "schedule_recurrence" ).slideDown( 200 );
		jQuery( "#" + idPrefix + "weekly" ).slideUp( 175 );
		jQuery( "#" + idPrefix + "scheduling_date" ).slideUp( 175 );
	}
}
function iepapCoreAddScheduleWeeklyDays(idPrefix = "") {
	jQuery( "#" + idPrefix + "weekly li" ).click(
		function () {
			if (jQuery( this ).hasClass( "selected" )) {
				jQuery( this ).removeClass( "selected" );
			} else {
				jQuery( this ).addClass( "selected" );
			}
			jQuery( "#" + idPrefix + "weekly_days" ).val( "" );

			jQuery( "#" + idPrefix + "weekly li.selected" ).each(
				function () {
					var val = jQuery( this ).data( "day" );
					jQuery( "#" + idPrefix + "weekly_days" ).val(
						jQuery( "#" + idPrefix + "weekly_days" ).val() + val + ","
					);
				}
			);
			jQuery( "#" + idPrefix + "weekly_days" ).val(
				jQuery( "#" + idPrefix + "weekly_days" )
				.val()
				.slice( 0, -1 )
			);
		}
	);
}

function iepapCoreCloseTopHeader() {
	"use strict";
	var header = document.querySelector( ".iepap_core_order_top_header" );
	if (header) {
		header.style.display = "none";
	}
}
