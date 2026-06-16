/**
 * Mail Inspector - Admin Javascript
 */
(function($) {
	'use strict';

	$(document).ready(function() {

		// ----------------------------------------------------
		// CUSTOM PREMIUM ALERT/TOAST SYSTEM
		// ----------------------------------------------------
		function showCustomAlert(type, message) {
			$('.mi-alert').remove();

			var alertClass = type === 'success' ? 'mi-alert-success' : 'mi-alert-error';
			var icon = type === 'success' 
				? '<span class="dashicons dashicons-yes-alt" style="margin-right:10px; font-size:20px; width:20px; height:20px; vertical-align:middle;"></span>' 
				: '<span class="dashicons dashicons-warning" style="margin-right:10px; font-size:20px; width:20px; height:20px; vertical-align:middle;"></span>';
			
			var alertHtml = $(
				'<div class="mi-alert ' + alertClass + '">' +
					'<div>' + icon + '<span>' + message + '</span></div>' +
					'<button class="mi-alert-close">&times;</button>' +
				'</div>'
			);

			$('.mi-wrap').prepend(alertHtml);

			alertHtml.find('.mi-alert-close').on('click', function() {
				alertHtml.fadeOut(function() { $(this).remove(); });
			});

			$('html, body').animate({ scrollTop: 0 }, 'fast');

			if (type === 'success') {
				setTimeout(function() {
					alertHtml.fadeOut(function() { $(this).remove(); });
				}, 4000);
			}
		}

		// ----------------------------------------------------
		// TAB SYSTEM (SETTINGS & SECTIONS)
		// ----------------------------------------------------
		$('.mi-nav-tab').on('click', function(e) {
			e.preventDefault();
			var target = $(this).attr('data-tab');

			$('.mi-nav-tab').removeClass('active');
			$(this).addClass('active');

			$('.mi-tab-content').removeClass('active');
			$('#' + target).addClass('active');
		});

		// ----------------------------------------------------
		// MAILER PRESET SWITCHER
		// ----------------------------------------------------
		function toggleMailerFields(mailer) {
			$('.mi-mailer-fields').hide();
			$('#mi-mailer-fields-' + mailer).show();
		}

		// Initial display check
		var activeMailer = $('input[name="settings[mailer]"]:checked').val();
		if (activeMailer) {
			toggleMailerFields(activeMailer);
		}

		$('.mi-mailer-option').on('click', function() {
			var radio = $(this).find('input[type="radio"]');
			radio.prop('checked', true);
			
			$('.mi-mailer-option').removeClass('active');
			$(this).addClass('active');

			toggleMailerFields(radio.val());
		});

		// ----------------------------------------------------
		// REPORT SETTINGS TOGGLE
		// ----------------------------------------------------
		$('#report_enabled').on('change', function() {
			if ($(this).is(':checked')) {
				$('#mi-report-sub-settings').slideDown();
			} else {
				$('#mi-report-sub-settings').slideUp();
			}
		});

		// ----------------------------------------------------
		// SEND DIGEST REPORT NOW
		// ----------------------------------------------------
		$('#mi-send-report-now-btn').on('click', function(e) {
			e.preventDefault();
			var btn = $(this);
			var form = $('#mi-settings-form');

			// Clear previous inline errors
			$('.mi-error-message').remove();
			$('.mi-input-error').removeClass('mi-input-error');

			btn.addClass('loading').prop('disabled', true);

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: form.serialize() + '&action=mail_inspector_send_report_now&nonce=' + mailInspectorData.nonce,
				success: function(response) {
					btn.removeClass('loading').prop('disabled', false);
					if (response.success) {
						showCustomAlert('success', response.data.message);
					} else {
						if (response.data && response.data.errors) {
							// Highlight fields and show inline validation messages
							$.each(response.data.errors, function(key, msg) {
								var field = $('[name="settings[' + key + ']"]');
								if (field.length > 0) {
									field.addClass('mi-input-error');
									var errorEl = $('<div class="mi-error-message" style="color:var(--mi-critical); font-size:12px; margin-top:4px; font-weight:600;">' + msg + '</div>');
									field.after(errorEl);
								}
							});
							showCustomAlert('error', 'Please correct the validation errors.');
						} else {
							showCustomAlert('error', response.data.message || 'Failed to send digest report.');
						}
					}
				},
				error: function() {
					btn.removeClass('loading').prop('disabled', false);
					showCustomAlert('error', 'An error occurred while sending the digest report.');
				}
			});
		});

		// ----------------------------------------------------
		// COPY TO CLIPBOARD
		// ----------------------------------------------------
		$(document).on('click', '.mi-copy-btn', function() {
			var btn = $(this);
			var codeBox = btn.closest('.mi-code-box').find('code');
			var text = codeBox.text();

			var tempInput = $('<input>');
			$('body').append(tempInput);
			tempInput.val(text).select();
			document.execCommand('copy');
			tempInput.remove();

			var originalText = btn.text();
			btn.text(mailInspectorData.strings.copied);
			btn.css('background-color', '#10b981');

			setTimeout(function() {
				btn.text(originalText);
				btn.css('background-color', '');
			}, 2000);
		});

		// ----------------------------------------------------
		$('#mi-settings-form').on('submit', function(e) {
			e.preventDefault();
			var form = $(this);
			var submitBtn = form.find('button[type="submit"]');

			// Clear previous inline errors and alert states
			$('.mi-error-message').remove();
			$('.mi-input-error').removeClass('mi-input-error');

			submitBtn.addClass('loading').prop('disabled', true);

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: form.serialize() + '&action=mail_inspector_save_settings&nonce=' + mailInspectorData.nonce,
				success: function(response) {
					submitBtn.removeClass('loading').prop('disabled', false);
					if (response.success) {
						showCustomAlert('success', response.data.message);
					} else {
						if (response.data && response.data.errors) {
							// Highlight fields and show inline validation messages
							$.each(response.data.errors, function(key, msg) {
								var field = $('[name="settings[' + key + ']"]');
								if (field.length > 0) {
									field.addClass('mi-input-error');
									var errorEl = $('<div class="mi-error-message" style="color:var(--mi-critical); font-size:12px; margin-top:4px; font-weight:600;">' + msg + '</div>');
									field.after(errorEl);
								}
							});
							showCustomAlert('error', 'Please correct the validation errors below.');
						} else {
							showCustomAlert('error', response.data.message || 'An error occurred while saving settings.');
						}
					}
				},
				error: function() {
					submitBtn.removeClass('loading').prop('disabled', false);
					showCustomAlert('error', 'An error occurred while saving settings.');
				}
			});
		});

		// ----------------------------------------------------
		// SMTP CONNECTION TESTER
		// ----------------------------------------------------
		$('#mi-run-tester-btn').on('click', function(e) {
			e.preventDefault();
			var btn = $(this);
			var debugConsole = $('#mi-test-debug-console');
			
			btn.addClass('loading').prop('disabled', true);
			debugConsole.hide().text('');

			// Reset steps indicators
			$('.mi-test-step-item').each(function() {
				var icon = $(this).find('.mi-step-icon');
				icon.removeClass('running pass fail skip').addClass('pending').text('•');
				$(this).find('.mi-step-desc').text($(this).attr('data-pending-desc'));
				$(this).find('.mi-step-time').text('');
			});

			// Step 1 UI Update
			setStepState('dns', 'running', 'Resolving server host...');

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: {
					action: 'mail_inspector_test_connection',
					nonce: mailInspectorData.nonce
				},
				success: function(response) {
					btn.removeClass('loading').prop('disabled', false);

					if (response.success) {
						var res = response.data;
						
						if (res.steps && Object.keys(res.steps).length > 0) {
							// Update each step
							$.each(res.steps, function(step, data) {
								setStepState(step, data.status, data.message, data.time ? data.time + 's' : '');
							});
						}

						// Display full transcript
						if (res.debug_log) {
							debugConsole.text(res.debug_log).fadeIn();
						}
					} else {
						// Process failures
						var res = response.data;
						if (res && res.steps) {
							$.each(res.steps, function(step, data) {
								setStepState(step, data.status, data.message, data.time ? data.time + 's' : '');
							});
						}
						if (res && res.debug_log) {
							debugConsole.text(res.debug_log).fadeIn();
						} else {
							debugConsole.text('Testing failed with an unexpected server response.').fadeIn();
						}
					}
				},
				error: function() {
					btn.removeClass('loading').prop('disabled', false);
					showCustomAlert('error', 'AJAX request failed.');
				}
			});
		});

		function setStepState(step, state, desc, time) {
			var row = $('#mi-step-' + step);
			if (row.length === 0) return;

			var icon = row.find('.mi-step-icon');
			icon.removeClass('pending running pass fail skip');

			if (state === 'running') {
				icon.addClass('running').text('↻');
			} else if (state === 'pass') {
				icon.addClass('pass').text('✓');
			} else if (state === 'fail') {
				icon.addClass('fail').text('✗');
			} else if (state === 'skip') {
				icon.addClass('skip').text('—');
			} else {
				icon.addClass('pending').text('•');
			}

			if (desc) {
				row.find('.mi-step-desc').html(desc);
			}
			if (time) {
				row.find('.mi-step-time').text(time);
			}
		}

		// ----------------------------------------------------
		// SEND TEST EMAIL
		// ----------------------------------------------------
		$('#mi-send-test-form').on('submit', function(e) {
			e.preventDefault();
			var form = $(this);
			var btn = form.find('button[type="submit"]');
			var debugConsole = $('#mi-test-email-console');

			btn.addClass('loading').prop('disabled', true);
			debugConsole.hide().text('');

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: form.serialize() + '&action=mail_inspector_send_test_email&nonce=' + mailInspectorData.nonce,
				success: function(response) {
					btn.removeClass('loading').prop('disabled', false);
					
					if (response.success) {
						var res = response.data;
						var statusText = res.success ? 'SUCCESS' : 'FAILED';
						
						var output = '=== Outbound Deliverability Test ===\n';
						output += 'Status: ' + statusText + '\n';
						output += 'Mailer Used: ' + res.mailer + '\n';
						output += 'Duration: ' + res.duration + 's\n';
						if (res.error) {
							output += 'Error Message: ' + res.error + '\n';
						}
						output += '\n=== SMTP Debug Logs ===\n';
						output += res.debug_log;

						debugConsole.text(output).fadeIn();
					} else {
						debugConsole.text('Error: ' + response.data.message).fadeIn();
					}
				},
				error: function() {
					btn.removeClass('loading').prop('disabled', false);
					showCustomAlert('error', 'Failed to send test email.');
				}
			});
		});

		// ----------------------------------------------------
		// DYNAMIC AJAX LOGS LOADING & PAGINATION
		// ----------------------------------------------------
		var currentLogPage = 1;

		function loadLogs(paged) {
			if (paged) {
				currentLogPage = paged;
			}
			
			var filterForm = $('#mi-logs-filter-form');
			if (filterForm.length === 0) return; // not on logs page

			var search = filterForm.find('[name="s"]').val();
			var status = filterForm.find('[name="status"]').val();
			var mailer = filterForm.find('[name="mailer"]').val();
			var limit = $('#mi-logs-limit-select').val();

			// Show loading opacity on table body
			var tbody = $('#mi-logs-table-body');
			tbody.css('opacity', '0.5');

			// Check if reset button should show
			if (search || status || mailer || (limit && parseInt(limit) !== 20)) {
				$('#mi-logs-reset-btn').show();
			} else {
				$('#mi-logs-reset-btn').hide();
			}

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: {
					action: 'mail_inspector_get_logs',
					nonce: mailInspectorData.nonce,
					s: search,
					status: status,
					mailer: mailer,
					limit: limit,
					paged: currentLogPage
				},
				success: function(response) {
					tbody.css('opacity', '1');
					if (response.success) {
						tbody.html(response.data.html);
						$('#mi-logs-pagination').html(response.data.pagination_html);
						$('#mi-logs-total-count').text(response.data.total_text);
					} else {
						showCustomAlert('error', response.data.message || 'Failed to load logs.');
					}
				},
				error: function() {
					tbody.css('opacity', '1');
					showCustomAlert('error', 'An error occurred while loading logs.');
				}
			});
		}

		// Initial load if we are on logs screen
		if ($('#mi-logs-filter-form').length > 0) {
			loadLogs(1);
		}

		// Search/filter submit handler
		$('#mi-logs-filter-form').on('submit', function(e) {
			e.preventDefault();
			loadLogs(1);
		});

		// Auto-load when status/mailer filters change (no need to click button!)
		$('#mi-logs-filter-form').find('select').on('change', function() {
			loadLogs(1);
		});

		// Limit select handler
		$(document).on('change', '#mi-logs-limit-select', function() {
			loadLogs(1);
		});

		// Pagination click handler
		$(document).on('click', '#mi-logs-pagination .prev-page, #mi-logs-pagination .next-page', function(e) {
			e.preventDefault();
			var page = $(this).attr('data-page');
			if (page) {
				loadLogs(parseInt(page));
			}
		});

		// Reset filters handler
		$(document).on('click', '#mi-logs-reset-btn', function(e) {
			e.preventDefault();
			var filterForm = $('#mi-logs-filter-form');
			filterForm.find('[name="s"]').val('');
			filterForm.find('[name="status"]').val('');
			filterForm.find('[name="mailer"]').val('');
			$('#mi-logs-limit-select').val(20);
			loadLogs(1);
		});

		// ----------------------------------------------------
		// EMAIL LOGS - DETAIL MODAL
		// ----------------------------------------------------
		$(document).on('click', '.mi-action-link.view', function(e) {
			e.preventDefault();
			var logId = $(this).attr('data-id');
			var modal = $('#mi-log-modal');

			// Clear modal contents first
			modal.find('.mi-detail-value').text('...');
			$('#mi-modal-analyzer-block').hide();
			$('#mi-modal-attachments-block').hide();
			$('#mi-modal-body-preview').html('');

			modal.addClass('active');

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: {
					action: 'mail_inspector_get_log_details',
					id: logId,
					nonce: mailInspectorData.nonce
				},
				success: function(response) {
					if (response.success) {
						var log = response.data;

						$('#mi-modal-id').text('#' + log.id);
						$('#mi-modal-date').text(log.created_at);
						$('#mi-modal-recipient').text(log.recipient);
						$('#mi-modal-subject').text(log.subject);
						$('#mi-modal-duration').text(log.execution_time + 's');
						$('#mi-modal-source').text(log.source);
						$('#mi-modal-mailer').text(log.mailer);

						// Render Status Badge
						var statusBadge = $('#mi-modal-status');
						statusBadge.removeClass('badge-success badge-critical').addClass(log.status === 'success' ? 'badge-success' : 'badge-critical');
						statusBadge.text(log.status.toUpperCase());

						// Retry Queue status
						$('#mi-modal-retry-status').text(log.retry_status.toUpperCase() + ' (Attempts: ' + log.retry_count + ')');
						if (log.next_retry_at) {
							$('#mi-modal-retry-next').text(log.next_retry_at).parent().show();
						} else {
							$('#mi-modal-retry-next').parent().hide();
						}

						// Headers
						$('#mi-modal-headers').text(log.headers);

						// Email Body Content
						var bodyPreview = $('#mi-modal-body-preview');
						if (log.body) {
							var isHtml = /<\/?[a-z][\s\S]*>/i.test(log.body);
							if (isHtml) {
								var iframe = document.createElement('iframe');
								iframe.style.width = '100%';
								iframe.style.height = '350px';
								iframe.style.border = 'none';
								iframe.style.background = '#ffffff';
								iframe.style.borderRadius = '6px';
								
								bodyPreview.empty().append(iframe);
								
								var doc = iframe.contentDocument || iframe.contentWindow.document;
								doc.open();
								doc.write(log.body);
								doc.close();
							} else {
								bodyPreview.empty().html('<pre style="white-space: pre-wrap; font-family: inherit; margin: 0; background: none; border: none; padding: 0; color: inherit;">' + log.body + '</pre>');
							}
						} else {
							bodyPreview.empty().text('[No body content logged]');
						}

						// Failure Reason Analyzer block
						if (log.status === 'failed') {
							$('#mi-modal-raw-error').text(log.response);
							$('#mi-modal-cause').text(log.cause);
							$('#mi-modal-suggestion').text(log.suggestion);
							$('#mi-modal-analyzer-block').fadeIn();
						}

						// Attachments block
						if (log.attachments && log.attachments.length > 0) {
							var list = $('#mi-modal-attachments-list');
							list.empty();
							$.each(log.attachments, function(i, filename) {
								list.append('<li><span class="dashicons dashicons-paperclip" style="font-size:16px;width:16px;height:16px;vertical-align:middle;margin-right:4px;"></span> ' + filename + '</li>');
							});
							$('#mi-modal-attachments-block').show();
						}

					} else {
						showCustomAlert('error', response.data.message);
						modal.removeClass('active');
					}
				},
				error: function() {
					showCustomAlert('error', 'Failed to retrieve log details.');
					modal.removeClass('active');
				}
			});
		});

		// Close modal
		$('.mi-modal-close, .mi-modal').on('click', function(e) {
			if (e.target === this || $(this).hasClass('mi-modal-close')) {
				$('.mi-modal').removeClass('active');
			}
		});

		// ----------------------------------------------------
		// EMAIL LOGS - SINGLE DELETE
		// ----------------------------------------------------
		$(document).on('click', '.mi-action-link.delete', function(e) {
			e.preventDefault();
			var link = $(this);
			var logId = link.attr('data-id');

			if (!confirm(mailInspectorData.strings.confirm_delete)) {
				return;
			}

			link.addClass('loading');

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: {
					action: 'mail_inspector_delete_log',
					id: logId,
					nonce: mailInspectorData.nonce
				},
				success: function(response) {
					if (response.success) {
						link.closest('tr').fadeOut(function() {
							$(this).remove();
							loadLogs(currentLogPage);
						});
					} else {
						link.removeClass('loading');
						showCustomAlert('error', response.data.message);
					}
				},
				error: function() {
					link.removeClass('loading');
					showCustomAlert('error', 'Failed to delete log entry.');
				}
			});
		});

		// ----------------------------------------------------
		// EMAIL LOGS - CLEAR ALL
		// ----------------------------------------------------
		$('#mi-clear-logs-btn').on('click', function(e) {
			e.preventDefault();
			var btn = $(this);

			if (!confirm(mailInspectorData.strings.confirm_clear)) {
				return;
			}

			btn.addClass('loading').prop('disabled', true);

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: {
					action: 'mail_inspector_clear_logs',
					nonce: mailInspectorData.nonce
				},
				success: function(response) {
					btn.removeClass('loading').prop('disabled', false);
					if (response.success) {
						loadLogs(1);
					} else {
						showCustomAlert('error', response.data.message);
					}
				},
				error: function() {
					btn.removeClass('loading').prop('disabled', false);
					showCustomAlert('error', 'Failed to clear logs.');
				}
			});
		});

		// ----------------------------------------------------
		// EMAIL LOGS - RETRY SEND
		// ----------------------------------------------------
		$(document).on('click', '.mi-action-link.retry, #mi-retry-all-failed-btn', function(e) {
			e.preventDefault();
			var element = $(this);
			var isBulk = element.attr('id') === 'mi-retry-all-failed-btn';
			var data = {};

			if (isBulk) {
				data.action = 'mail_inspector_bulk_retry';
				element.addClass('loading').prop('disabled', true);
			} else {
				data.action = 'mail_inspector_retry_log';
				data.id = element.attr('data-id');
				element.addClass('loading').text('Retrying...');
			}

			data.nonce = mailInspectorData.nonce;

			$.ajax({
				url: mailInspectorData.ajaxurl,
				type: 'POST',
				data: data,
				success: function(response) {
					if (isBulk) {
						element.removeClass('loading').prop('disabled', false);
						if (response.success) {
							showCustomAlert('success', response.data.message);
							loadLogs(1);
						} else {
							showCustomAlert('error', response.data.message);
						}
					} else {
						element.removeClass('loading');
						if (response.success) {
							element.text('Resent!').css('color', '#10b981');
							setTimeout(function() {
								loadLogs(currentLogPage);
							}, 1500);
						} else {
							element.text('Failed').css('color', '#ef4444');
							showCustomAlert('error', response.data.message);
							setTimeout(function() {
								element.text('Retry');
								element.css('color', '');
							}, 3000);
						}
					}
				},
				error: function() {
					if (isBulk) {
						element.removeClass('loading').prop('disabled', false);
					} else {
						element.removeClass('loading').text('Retry').css('color', '');
					}
					showCustomAlert('error', 'Retry request failed.');
				}
			});
		});

	});
})(jQuery);
