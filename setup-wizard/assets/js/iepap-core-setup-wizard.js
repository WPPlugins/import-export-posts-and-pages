jQuery(document).ready(function($) {
	// Setup wizard parameters localized in PHP
	var ajaxUrl  = iepap_core_wizard_params.ajax_url;
	var nonce    = iepap_core_wizard_params.nonce;
	var adminUrl = iepap_core_wizard_params.admin_url;
	var i18n     = iepap_core_wizard_params.i18n || {};

	// Ensure body class and zero left padding on #wpcontent for full-bleed layout next to sidebar
	if ($('.iepap-core-setup-wizard-overlay, .wpsslwp-setup-wizard-overlay').length) {
		$('body').addClass('wpsyncsheets-wizard-active');
		$('#wpcontent').css('padding-left', '0');
	}

	// Helper: Show alert banner
	function showAlert(type, message, container) {
		$('.iepap-core-wizard-alert, .wpsslwp-wizard-alert').remove();
		var iconSvg = '';
		if (type === 'error') {
			iconSvg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
		} else if (type === 'warning') {
			iconSvg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
		} else {
			iconSvg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';
		}
		// Dynamic parts (message, labels) are set as text so server messages are never parsed as HTML.
		var $alert = $('<div class="iepap-core-wizard-alert wpsslwp-wizard-alert"></div>').addClass(String(type));
		$('<span class="iepap-core-alert-icon wpsslwp-alert-icon"></span>').html(iconSvg).appendTo($alert);
		$('<span class="iepap-core-wizard-alert-text wpsslwp-wizard-alert-text"></span>').text(message).appendTo($alert);
		$('<button type="button" class="iepap-core-wizard-alert-close wpsslwp-wizard-alert-close">&times;</button>').attr('aria-label', i18n.dismissAlert || '').appendTo($alert);
		if (container) {
			$(container).prepend($alert);
		} else {
			$('.iepap-core-wizard-step-content, .wpsslwp-wizard-step-content').prepend($alert);
		}
	}

	// Helper: allow only http(s) links.
	function safeUrl(url) {
		return (typeof url === 'string' && /^https?:\/\//i.test(url)) ? url : '';
	}

	// Helper: Field-level inline validation error matching Elementor / CF7 / WPForms
	function clearFieldError($input) {
		var $box = $input.closest('.iepap-core-custom-input-box, .wpsslwp-custom-input-box');
		$box.removeClass('has-error');
		$box.next('.iepap-core-field-error-msg, .wpsslwp-field-error-msg').remove();
	}

	function showFieldError($input, msg) {
		clearFieldError($input);
		var $box = $input.closest('.iepap-core-custom-input-box, .wpsslwp-custom-input-box');
		$box.addClass('has-error');
		var $error = $('<div class="iepap-core-field-error-msg wpsslwp-field-error-msg"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg> </div>');
		$error.append(document.createTextNode(msg));
		$box.after($error);
		if ($box.length) {
			var boxTop = $box.offset().top;
			if (boxTop < $(window).scrollTop() + 50 || boxTop > $(window).scrollTop() + $(window).height() - 50) {
				$('html, body').animate({ scrollTop: Math.max(0, boxTop - 80) }, 200);
			}
		}
		if ($input[0] && typeof $input[0].focus === 'function') {
			$input[0].focus({ preventScroll: true });
		} else {
			$input.trigger('focus');
		}
	}

	$(document).on('input', '#new_spreadsheet_name', function () {
		clearFieldError($(this));
	});

	$(document).on('change', '#spreadsheet_id', function () {
		clearFieldError($(this));
	});

	// Suppress lingering third-party admin notices outside the setup wizard container
	$('.notice, .updated, .error, .update-nag, .elementor-message, .e-notice').not('.iepap-core-wizard-alert, .wpsslwp-wizard-alert').remove();

	// Change Log Slide-over Drawer
	$(document).on('click', '.whatsNew-toggle', function(e) {
		e.preventDefault();
		$('.whatsNew-block, .whatsNew-backdrop').addClass('active');
	});

	$(document).on('click', '.close-block, .whatsNew-backdrop', function(e) {
		e.preventDefault();
		$('.whatsNew-block, .whatsNew-backdrop').removeClass('active');
	});

	// ----------------------------------------------------
	// STEP 1: API INTEGRATION
	// ----------------------------------------------------
	$(document).on('click', '#wpsslwp-toggle-to-manual, #iepap-core-toggle-to-manual', function(e) {
		e.preventDefault();
		$('#wpsslwp-direct-setup-section, #iepap-core-direct-setup-section').hide();
		$('#wpsslwp-manual-setup-section, #iepap-core-manual-setup-section').show();
	});

	$(document).on('click', '#wpsslwp-toggle-to-direct, #iepap-core-toggle-to-direct', function(e) {
		e.preventDefault();
		$('#wpsslwp-manual-setup-section, #iepap-core-manual-setup-section').hide();
		$('#wpsslwp-direct-setup-section, #iepap-core-direct-setup-section').show();
	});

	$(document).on('click', '#wpsslwp-api-connect-direct, #iepap-core-api-connect-direct', function(e) {
		e.preventDefault();
		var btn = $(this);
		btn.prop('disabled', true).text(i18n.connecting);

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'iepap_core_setup_wizard_save_api_direct',
				nonce: nonce
			},
			success: function(response) {
				if (response.success && response.data.auth_url) {
					window.location.href = response.data.auth_url;
				} else {
					showAlert('error', (response.data && response.data.message) ? response.data.message : i18n.connectFailed);
					btn.prop('disabled', false).text(i18n.connectWithGoogle);
				}
			},
			error: function() {
				showAlert('error', i18n.connectServerError);
				btn.prop('disabled', false).text(i18n.connectWithGoogle);
			}
		});
	});

	$(document).on('submit', '#wpsslwp-api-form, #iepap-core-api-form', function(e) {
		e.preventDefault();
		var clientId = $('#client_id').val();
		var clientSecret = $('#client_secret').val();
		var btn = $(this).find('button[type="submit"]');

		btn.prop('disabled', true).text(i18n.savingCredentials);

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'iepap_core_setup_wizard_save_api',
				nonce: nonce,
				client_id: clientId,
				client_secret: clientSecret
			},
			success: function(response) {
				if (response.success && response.data.auth_url) {
					window.location.href = response.data.auth_url;
				} else {
					showAlert('error', (response.data && response.data.message) ? response.data.message : i18n.saveCredentialsFailed);
					btn.prop('disabled', false).text(i18n.authorizeConnect);
				}
			},
			error: function() {
				showAlert('error', i18n.connectUnexpectedError);
				btn.prop('disabled', false).text(i18n.authorizeConnect);
			}
		});
	});

	// Reset / Disconnect handler
	$(document).on('click', '#wpsslwp-api-reset, #wpsslwp-api-reset-manual, #iepap-core-api-reset, #iepap-core-api-reset-manual', function(e) {
		e.preventDefault();
		if (!confirm(i18n.disconnectConfirm)) {
			return;
		}

		var btn = $(this);
		btn.prop('disabled', true).text(i18n.disconnecting);

		var isFromSettings = btn.closest('.iepap-core-main-wrap').length > 0;
		var ajaxData = {
			action: 'iepap_core_setup_wizard_reset_api',
			nonce: nonce
		};
		if (isFromSettings) {
			ajaxData.from_settings = 1;
		}

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: ajaxData,
			success: function(response) {
				if (response.success) {
					if (response.data && response.data.redirect_url) {
						window.location.href = response.data.redirect_url;
						return;
					}

					if (isFromSettings) {
						window.location.href = adminUrl + '&navtab=iepap-core-nav-googleapi';
					} else {
						window.location.href = adminUrl + (adminUrl.indexOf('?') > -1 ? '&' : '?') + 'wizard=1';
					}
				} else {
					showAlert('error', (response.data && response.data.message) ? response.data.message : i18n.disconnectFailed);
					btn.prop('disabled', false).text(i18n.disconnect);
				}
			},
			error: function() {
				showAlert('error', i18n.resetFailed);
				btn.prop('disabled', false).text(i18n.disconnect);
			}
		});
	});

	// ----------------------------------------------------
	// STEP 2: SPREADSHEET DATABASE SETUP
	// ----------------------------------------------------
	$(document).on('click', '.iepap-core-radio-card, .wpsslwp-radio-card', function (e) {
		var $radio = $(this).find('input[type="radio"]');
		if (!$radio.prop('checked')) {
			$radio.prop('checked', true).trigger('change');
		}
	});

	$(document).on('change', 'input[name="spreadsheet_mode"]', function() {
		var mode = $(this).val();
		$('.iepap-core-radio-card, .wpsslwp-radio-card').removeClass('active');
		$(this).closest('.iepap-core-radio-card, .wpsslwp-radio-card').addClass('active');

		if (mode === 'new') {
			$('#section-existing-spreadsheet').hide();
			$('#section-new-spreadsheet').show();
		} else {
			$('#section-new-spreadsheet').hide();
			$('#section-existing-spreadsheet').show();
		}
	});

	$(document).on('submit', '#iepap-core-database-form, #wpsslwp-database-form', function(e) {
		e.preventDefault();
		var $form = $(this);
		$form.find('.iepap-core-custom-input-box, .wpsslwp-custom-input-box').removeClass('has-error');
		$form.find('.iepap-core-field-error-msg, .wpsslwp-field-error-msg').remove();
		$('.iepap-core-wizard-alert, .wpsslwp-wizard-alert').remove();

		var mode = $('input[name="spreadsheet_mode"]:checked').val() || 'existing';
		var spreadsheetId = $('#spreadsheet_id').val();
		var newSpreadsheetName = ($('#new_spreadsheet_name').val() || '').trim();
		var btn = $(this).find('button[type="submit"]');

		if (mode === 'existing' && !spreadsheetId) {
			showFieldError($('#spreadsheet_id'), i18n.selectSpreadsheet);
			return;
		}

		if (mode === 'new' && !newSpreadsheetName) {
			showFieldError($('#new_spreadsheet_name'), i18n.enterSpreadsheetName);
			return;
		}

		btn.prop('disabled', true).text(i18n.savingSpreadsheet);

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'iepap_core_setup_wizard_save_database',
				nonce: nonce,
				spreadsheet_mode: mode,
				spreadsheet_id: spreadsheetId,
				new_spreadsheet_name: newSpreadsheetName
			},
			success: function(response) {
				if (response.success) {
					window.location.href = adminUrl + '&step=post-type&wizard=1';
				} else {
					showAlert('error', (response.data && response.data.message) ? response.data.message : i18n.saveSpreadsheetFailed);
					btn.prop('disabled', false).text(i18n.continueToPostType);
				}
			},
			error: function() {
				showAlert('error', i18n.serverCommunicationError);
				btn.prop('disabled', false).text(i18n.continueToPostType);
			}
		});
	});

	// ----------------------------------------------------
	// STEP 3: POST TYPE CONFIGURATION
	// ----------------------------------------------------
	$(document).on('submit', '#iepap-core-post-type-form, #wpsslwp-post-type-form', function(e) {
		e.preventDefault();
		var btn = $(this).find('button[type="submit"]');

		btn.prop('disabled', true).text(i18n.savingPostType);

		var data = $(this).serialize() + '&action=iepap_core_setup_wizard_save_post_type&nonce=' + nonce;

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: data,
			success: function(response) {
				if (response.success) {
					window.location.href = adminUrl + '&step=mapping&wizard=1';
				} else {
					showAlert('error', (response.data && response.data.message) ? response.data.message : i18n.saveSettingsFailed);
					btn.prop('disabled', false).text(i18n.continueToMapping);
				}
			},
			error: function() {
				showAlert('error', i18n.savePostTypeServerError);
				btn.prop('disabled', false).text(i18n.continueToMapping);
			}
		});
	});

	// ----------------------------------------------------
	// STEP 4: FIELD MAPPING & DRAG-AND-DROP SORTING
	// ----------------------------------------------------
	if ($('#iepap-core-sortable, #sortable').length && typeof $.fn.sortable !== 'undefined') {
		$('#iepap-core-sortable, #sortable').sortable({
			placeholder: 'ui-state-highlight',
			handle: '.drag-handle:not(.disabled-pro-version), .ui-icon-caret-2-n-s:not(.disabled-pro-version)',
			cursor: 'move',
			axis: 'y'
		});
	}

	$(document).on('submit', '#iepap-core-mapping-form, #wpsslwp-mapping-form', function(e) {
		e.preventDefault();
		var btn = $(this).find('button[type="submit"]');
		// Mapping already saved with a notice: continue on the next click.
		if (btn.data('iepapContinue')) {
			window.location.href = adminUrl + '&step=settings&wizard=1';
			return;
		}
		btn.prop('disabled', true).text(i18n.updatingHeaders);

		var data = $(this).serialize() + '&action=iepap_core_setup_wizard_save_mapping&nonce=' + nonce;

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: data,
			success: function(response) {
				if (response.success) {
					if (response.data && response.data.notice) {
						showAlert('warning', response.data.notice);
						btn.data('iepapContinue', true).prop('disabled', false).text(i18n.continueToSettings);
						return;
					}
					window.location.href = adminUrl + '&step=settings&wizard=1';
				} else {
					showAlert('error', (response.data && response.data.message) ? response.data.message : i18n.saveMappingFailed);
					btn.prop('disabled', false).text(i18n.saveContinueToSettings);
				}
			},
			error: function() {
				showAlert('error', i18n.saveMappingServerError);
				btn.prop('disabled', false).text(i18n.saveContinueToSettings);
			}
		});
	});

	// ----------------------------------------------------
	// STEP 5: SYNC SETTINGS
	// ----------------------------------------------------
	$(document).on('submit', '#iepap-core-settings-form, #wpsslwp-settings-form', function(e) {
		e.preventDefault();
		var freezeHeader = $('input[name="freeze_header"]').is(':checked') ? 1 : 0;
		var btn = $(this).find('button[type="submit"]');

		btn.prop('disabled', true).text(i18n.savingSettings);

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'iepap_core_setup_wizard_save_settings',
				nonce: nonce,
				freeze_header: freezeHeader
			},
			success: function(response) {
				if (response.success) {
					window.location.href = adminUrl + '&step=testing&wizard=1';
				} else {
					showAlert('error', (response.data && response.data.message) ? response.data.message : i18n.saveSettingsFailed);
					btn.prop('disabled', false).text(i18n.saveContinue);
				}
			},
			error: function() {
				showAlert('error', i18n.saveSettingsServerError);
				btn.prop('disabled', false).text(i18n.saveContinue);
			}
		});
	});

	// ----------------------------------------------------
	// STEP 6: TEST LIVE SYNC
	// ----------------------------------------------------
	// Build a result card; the title label and message are set as text.
	function buildTestResultCard(type, label, message) {
		var icon = (type === 'success')
			? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#00a32a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M8 12l3 3 5-6"></path></svg>'
			: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d63638" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M15 9l-6 6M9 9l6 6"></path></svg>';
		var $card = $('<div class="wpsslwp-test-result-card"></div>').addClass(type === 'success' ? 'success' : 'error');
		var $header = $('<div class="wpsslwp-test-result-header"></div>').appendTo($card);
		$('<span class="wpsslwp-test-result-icon"></span>').html(icon).appendTo($header);
		var $title = $('<div class="wpsslwp-test-result-title"></div>').appendTo($header);
		$('<strong></strong>').text(label).appendTo($title);
		$title.append(document.createTextNode(' ' + message));
		return $card;
	}

	$(document).on('click', '#iepap-core-run-test-btn, #wpsslwp-run-test-btn', function(e) {
		e.preventDefault();
		var btn = $(this);
		var resultDiv = $('#iepap-core-test-result, #wpsslwp-test-result');

		btn.prop('disabled', true).text(i18n.sendingTestData);
		resultDiv.hide();

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'iepap_core_setup_wizard_run_test',
				nonce: nonce
			},
			success: function(response) {
				btn.prop('disabled', false).text(i18n.runTestSync);
				if (response.success) {
					var data = response.data || {};
					var $card = buildTestResultCard('success', i18n.success, data.message || '');
					var $row = $('<div class="wpsslwp-test-result-row"></div>');
					var $info = $('<div class="wpsslwp-test-target-info"></div>');
					$('<strong></strong>').text(i18n.itemSynced).appendTo($info);
					$info.append(document.createTextNode(' '));
					$('<span class="wpsslwp-test-sheet-name"></span>').text(data.test_item || i18n.postRow).appendTo($info);
					$row.append($info);
					var sheetUrl = safeUrl(data.spreadsheet_url);
					if (sheetUrl) {
						$('<a target="_blank" rel="noopener noreferrer" class="wpsslwp-test-sheet-link"></a>')
							.attr('href', sheetUrl)
							.text(i18n.viewInGoogleSheets + ' ')
							.append('<svg width="13" height="13" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M1.5 10.5L10.5 1.5M10.5 1.5H3.75M10.5 1.5V8.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>')
							.appendTo($row);
					}
					var $links = $('<div class="wpsslwp-test-result-links"></div>').append($row);
					if ($.isArray(data.skipped) && data.skipped.length) {
						var $skipped = $('<div class="wpsslwp-test-result-row"></div>');
						var $skippedInfo = $('<div class="wpsslwp-test-target-info"></div>');
						$('<strong></strong>').text(i18n.skipped).appendTo($skippedInfo);
						$skippedInfo.append(document.createTextNode(' '));
						$('<span class="wpsslwp-test-sheet-name"></span>').text(data.skipped.join(' ')).appendTo($skippedInfo);
						$links.append($skipped.append($skippedInfo));
					}
					$card.append($links);
					resultDiv.empty().append($card).fadeIn();
					$('#iepap-core-continue-complete-btn, #wpsslwp-continue-complete-btn').text(i18n.finishSetup);
				} else {
					var message = (response.data && response.data.message) ? response.data.message : i18n.unknownTestError;
					resultDiv.empty().append(buildTestResultCard('error', i18n.testFailed, message)).fadeIn();
				}
			},
			error: function() {
				btn.prop('disabled', false).text(i18n.runTestSync);
				resultDiv.empty().append(buildTestResultCard('error', i18n.error, i18n.testServerError)).fadeIn();
			}
		});
	});

	// ----------------------------------------------------
	// STEP 7: COMPLETE & FINISH
	// ----------------------------------------------------
	$(document).on('click', '#iepap-core-finish-wizard-btn, #iepap-core-view-settings-btn, #wpsslwp-finish-wizard-btn', function(e) {
		e.preventDefault();
		var btn = $(this);
		var redirectUrl = btn.data('redirect');
		btn.prop('disabled', true).text(i18n.finalizingSetup);

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: {
				action: 'iepap_core_setup_wizard_complete',
				nonce: nonce
			},
			success: function(response) {
				if (redirectUrl) {
					window.location.href = redirectUrl;
				} else if (response.success && response.data.redirect_url) {
					window.location.href = response.data.redirect_url;
				} else {
					window.location.href = adminUrl;
				}
			},
			error: function() {
				window.location.href = redirectUrl || adminUrl;
			}
		});
	});
});

window.iepapCoreCopy = function (id, targetid) {
	var copyText = document.getElementById(id);
	if (!copyText) return;
	var textArea = document.createElement("textarea");
	textArea.value = copyText.textContent.trim();
	document.body.appendChild(textArea);
	textArea.select();
	document.execCommand("Copy");
	textArea.remove();
	if (!jQuery("#" + targetid).hasClass("tooltip-click")) {
		jQuery("#" + targetid).addClass("tooltip-click");
		setTimeout(function () {
			jQuery("#" + targetid).removeClass("tooltip-click");
		}, 1000);
	}
};
window.wpsslwpCopy = window.iepapCoreCopy;
