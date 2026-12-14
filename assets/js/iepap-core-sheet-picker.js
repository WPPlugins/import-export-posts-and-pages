/**
 * "Choose from Google Drive": the Google Picker for the One-Click connection (IEPAP_CORE_Sheet_Picker), on Post
 * Settings and the setup wizard's spreadsheet step.
 *
 * The picker runs in a popup on the WPSyncSheets relay; when a spreadsheet is picked, the relay posts it back to this
 * site, whose callback writes it to browser storage under the key this script was given and closes the popup. This
 * script watches that key (storage event and polling) and reports the pick.
 *
 * window.iepapCoreOpenSheetPicker( { button: element, onPicked: function ( sheet ) {}, onError: function ( message ) {} } )
 * window.iepapCorePickerSelect( $select, sheet )            sheet = { id: '…', name: '…' }
 * window.iepapCoreSheetNotice( lines, type, className )    the plugin's notice (warning, success, error)
 *
 * As in WPSyncSheets For Core (wpss-core-sheet-picker.js).
 */
( function ( $, window ) {
	"use strict";

	var settings = window.iepapCorePicker || {};
	var i18n     = settings.i18n || {};

	function text( key, fallback ) {
		return i18n[ key ] || fallback;
	}

	function busy( button, on ) {
		if ( ! button ) {
			return;
		}
		var $b = $( button );
		// Only the words change, so the Drive icon stays.
		var $label = $b.find( ".iepap-core-sheet-picker__label" );
		var $text  = $label.length ? $label : $b;
		if ( on ) {
			$b.data( "iepap-core-picker-label", $text.text() ).prop( "disabled", true ).attr( "aria-busy", "true" );
			$text.text( text( "opening", "Opening Google Drive…" ) );
		} else {
			$b.prop( "disabled", false ).removeAttr( "aria-busy" );
			if ( $b.data( "iepap-core-picker-label" ) ) {
				$text.text( $b.data( "iepap-core-picker-label" ) );
			}
		}
	}

	function watch( storageKey, popup, button, onPicked, onError ) {
		var done = false;

		function finish( raw ) {
			if ( done ) {
				return;
			}
			done = true;
			window.removeEventListener( "storage", onStorage );
			window.clearInterval( timer );
			busy( button, false );
			try {
				window.localStorage.removeItem( storageKey );
			} catch ( e ) {}
			if ( null === raw ) {
				return; // The popup was closed without a pick.
			}
			var data = null;
			try {
				data = JSON.parse( raw );
			} catch ( e ) {}
			if ( data && data.success && data.sheet_id ) {
				onPicked( { id: String( data.sheet_id ), name: String( data.sheet_name || data.sheet_id ) } );
			} else {
				onError( text( "failed", "Google Drive could not be opened. Please try again." ) );
			}
		}

		function onStorage( e ) {
			if ( e.key === storageKey && e.newValue ) {
				finish( e.newValue );
			}
		}

		window.addEventListener( "storage", onStorage );
		var timer = window.setInterval(
			function () {
				var raw = null;
				try {
					raw = window.localStorage.getItem( storageKey );
				} catch ( e ) {}
				if ( raw ) {
					finish( raw );
				} else if ( popup && popup.closed ) {
					// One last look: the callback may have written just before the popup closed itself.
					window.clearInterval( timer );
					window.setTimeout(
						function () {
							var last = null;
							try {
								last = window.localStorage.getItem( storageKey );
							} catch ( e ) {}
							finish( last );
						},
						400
					);
				}
			},
			700
		);
	}

	window.iepapCoreOpenSheetPicker = function ( options ) {
		options      = options || {};
		var button   = options.button || null;
		var onPicked = "function" === typeof options.onPicked ? options.onPicked : function () {};
		var onError  = "function" === typeof options.onError ? options.onError : function ( message ) {
			window.alert( message ); // eslint-disable-line no-alert -- only when a caller gave no error handler.
		};

		// Open the window now, inside the click, so the browser does not block it; its address is set once the server
		// has answered.
		var width  = 820;
		var height = 650;
		var left   = Math.max( 0, ( window.screen.width - width ) / 2 );
		var top    = Math.max( 0, ( window.screen.height - height ) / 2 );
		var popup  = window.open( "", "iepap_core_google_picker", "width=" + width + ",height=" + height + ",top=" + top + ",left=" + left + ",menubar=no,status=no,toolbar=no" );
		if ( ! popup ) {
			onError( text( "blocked", "The Google Drive window was blocked by the browser. Allow pop-ups for this site and try again." ) );
			return;
		}
		try {
			popup.document.title = text( "opening", "Opening Google Drive…" );
		} catch ( e ) {}
		busy( button, true );

		$.post( settings.ajaxurl, { action: settings.action || "iepap_core_picker_token", nonce: settings.nonce || "" } )
			.done(
				function ( response ) {
					var answer = response && response.data;
					if ( response && response.success && answer && answer.popup_url && answer.storage_key ) {
						popup.location.href = answer.popup_url;
						watch( answer.storage_key, popup, button, onPicked, onError );
						return;
					}
					popup.close();
					busy( button, false );
					onError( ( answer && answer.message ) || text( "failed", "Google Drive could not be opened. Please try again." ) );
				}
			)
			.fail(
				function ( jqXHR ) {
					popup.close();
					busy( button, false );
					var answer = jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.data;
					onError( ( answer && answer.message ) || text( "failed", "Google Drive could not be opened. Please try again." ) );
				}
			);
	};

	/**
	 * Put a picked spreadsheet into a <select> (plain or select2) and select it.
	 *
	 * @param {jQuery} $select The spreadsheet list.
	 * @param {Object} sheet   { id, name }.
	 */
	window.iepapCorePickerSelect = function ( $select, sheet ) {
		if ( ! $select || ! $select.length || ! sheet || ! sheet.id ) {
			return;
		}
		// A fresh option, not the old one renamed: select2 keeps showing the text it read from an option before (the
		// long ID of a saved spreadsheet that could not be opened, for the spreadsheet just picked).
		$select.find( "option" ).filter(
			function () {
				return this.value === sheet.id;
			}
		).remove();
		$select.append( new window.Option( sheet.name, sheet.id, true, true ) );
		$select.val( sheet.id ).trigger( "change" );
		// For the screen to confirm the pick.
		$select.trigger( "iepap-core-sheet-picked", [ sheet ] );
	};

	/**
	 * The plugin's notice: an icon and stacked lines, the first in bold when there are several. Text only.
	 *
	 * @param {string[]|string} lines     Lines.
	 * @param {string}          type      warning, success or error.
	 * @param {string}          className Extra class.
	 * @return {jQuery}
	 */
	window.iepapCoreSheetNotice = function ( lines, type, className ) {
		type      = ( "error" === type || "success" === type ) ? type : "warning";
		lines     = $.isArray( lines ) ? lines : [ lines ];
		var icons = { error: "dashicons-dismiss", success: "dashicons-yes-alt", warning: "dashicons-warning" };
		var $notice = $( '<div class="iepap-core-sheet-notice" role="alert"></div>' ).addClass( "iepap-core-sheet-notice--" + type ).addClass( className || "" );
		$( '<span class="iepap-core-sheet-notice__icon dashicons" aria-hidden="true"></span>' ).addClass( icons[ type ] ).appendTo( $notice );
		var $body = $( '<div class="iepap-core-sheet-notice__body"></div>' ).appendTo( $notice );
		$.each(
			lines,
			function ( i, line ) {
				var $p = $( "<p></p>" ).toggleClass( "iepap-core-sheet-notice__title", lines.length > 1 && 0 === i ).appendTo( $body );
				noticeText( $p, String( line ) );
			}
		);
		return $notice;
	};

	// The picker button a notice's "Choose from Google Drive" stands for: the one under the same list.
	function pickerFor( $p ) {
		return $p.closest( ".spreadsheet-form, #section-existing-spreadsheet, form" ).find( "[data-iepap-core-picker-target]" ).first();
	}

	/**
	 * A notice line as text, with "Choose from Google Drive" (and its quotes) shown as a small button that opens the
	 * picker, or in bold where the picker is not on the page.
	 *
	 * @param {jQuery} $p   Paragraph (already in the page or not yet).
	 * @param {string} line Text.
	 */
	function noticeText( $p, line ) {
		var label = text( "button", "Choose from Google Drive" );
		var at    = line.indexOf( label );
		$p.empty();
		if ( -1 === at ) {
			$p.text( line );
			return;
		}
		var end = at + label.length;
		if ( at > 0 && /["“]/.test( line.charAt( at - 1 ) ) && /["”]/.test( line.charAt( end ) ) ) {
			at--;
			end++;
		}
		$p.append( document.createTextNode( line.slice( 0, at ) ) );
		if ( settings.available ) {
			var $btn = $( '<button type="button" class="iepap-core-sheet-notice__action"></button>' );
			if ( settings.driveIcon ) {
				$( '<img width="14" height="13" alt="">' ).attr( "src", settings.driveIcon ).appendTo( $btn );
			}
			$( "<span></span>" ).text( label ).appendTo( $btn );
			$btn.on(
				"click",
				function () {
					pickerFor( $p ).trigger( "click" );
				}
			);
			$p.append( $btn );
		} else {
			$p.append( $( "<strong></strong>" ).text( label ) );
		}
		$p.append( document.createTextNode( line.slice( end ) ) );
	}
	window.iepapCoreNoticeText = noticeText;

	// Any button with data-iepap-core-picker-target="<select>" opens the picker and selects the pick in that list; the
	// list's own change handling then runs as for any other choice.
	$( document ).on(
		"click",
		"[data-iepap-core-picker-target]",
		function ( e ) {
			e.preventDefault();
			var button  = this;
			var $where  = $( button ).closest( ".iepap-core-sheet-picker" );
			var $select = $( $( button ).attr( "data-iepap-core-picker-target" ) );
			$where.find( ".iepap-core-sheet-picker-error" ).remove();
			window.iepapCoreOpenSheetPicker(
				{
					button: button,
					onPicked: function ( sheet ) {
						window.iepapCorePickerSelect( $select, sheet );
						if ( window.wp && window.wp.a11y && window.wp.a11y.speak ) {
							window.wp.a11y.speak( text( "picked", "Spreadsheet selected:" ) + " " + sheet.name, "polite" );
						}
					},
					onError: function ( message ) {
						window.iepapCoreSheetNotice( [ message ], "error", "iepap-core-sheet-picker-error" ).appendTo( $where );
					}
				}
			);
		}
	);

	// Picked: the "cannot be opened" warning no longer applies; say what was chosen and what to do next.
	$( document ).on(
		"iepap-core-sheet-picked",
		"select",
		function ( event, sheet ) {
			var $select = $( this );
			var $button = $( '[data-iepap-core-picker-target="#' + this.id + '"]' ).first();
			var $where  = $button.closest( ".iepap-core-sheet-picker" );
			if ( ! $where.length ) {
				return;
			}
			$where.parent().find( ".iepap-core-sheet-notice" ).remove();
			var next = $button.attr( "data-iepap-core-picker-next" ) || text( "pickedNext", 'Click "Save" to use it.' );
			window.iepapCoreSheetNotice( [ text( "pickedTitle", "Spreadsheet selected: %s" ).replace( "%s", sheet.name ), next ], "success", "iepap-core-sheet-picked-notice" )
				.attr( "data-sheet", sheet.id )
				.insertBefore( $where );
			// Another choice afterwards ends the confirmation.
			$select.off( "change.iepapCorePicked" ).on(
				"change.iepapCorePicked",
				function () {
					if ( String( $select.val() ) !== String( sheet.id ) ) {
						$where.parent().find( ".iepap-core-sheet-picked-notice" ).remove();
						$select.off( "change.iepapCorePicked" );
					}
				}
			);
		}
	);

	// Notices printed with the page get the same inline button.
	$(
		function () {
			$( ".iepap-core-sheet-notice__body p" ).each(
				function () {
					noticeText( $( this ), $( this ).text() );
				}
			);
		}
	);
}( jQuery, window ) );
