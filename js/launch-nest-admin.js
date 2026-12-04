/**
 * LaunchNest Security — admin UX (fast nav, wizard AJAX, polished panels)
 */
(function ($) {
	'use strict';

	var cfg = window.lnSecurityAdmin || {};

	function ensureProgress() {
		var $bar = $('#ln-nav-progress');
		if (!$bar.length) {
			$bar = $('<div id="ln-nav-progress" aria-hidden="true"><i></i></div>').appendTo('body');
		}
		return $bar;
	}

	function startProgress() {
		var $bar = ensureProgress().addClass('is-active is-indeterminate');
		$bar.find('i').css('width', '18%');
		window.setTimeout(function () {
			$bar.find('i').css('width', '62%');
		}, 120);
	}

	function finishProgress() {
		var $bar = $('#ln-nav-progress');
		if (!$bar.length) {
			return;
		}
		$bar.removeClass('is-indeterminate').find('i').css('width', '100%');
		window.setTimeout(function () {
			$bar.removeClass('is-active');
			$bar.find('i').css('width', '0%');
		}, 280);
	}

	function toast(message, type) {
		var $stack = $('#ln-toast-stack');
		if (!$stack.length) {
			$stack = $('<div id="ln-toast-stack"></div>').appendTo('body');
		}
		var $item = $('<div class="ln-toast ln-toast--' + (type || 'info') + '"></div>').text(message);
		$stack.append($item);
		window.setTimeout(function () {
			$item.addClass('is-in');
		}, 10);
		window.setTimeout(function () {
			$item.removeClass('is-in').addClass('is-out');
			window.setTimeout(function () {
				$item.remove();
			}, 280);
		}, 3200);
	}

	// Instant feedback when leaving for another LaunchNest admin screen
	$(document).on('click', '#adminmenu a[href*="page=lnsec"], #ln-security-wrap a[href*="page=lnsec"]', function (e) {
		if (e.metaKey || e.ctrlKey || e.shiftKey || e.which === 2) {
			return;
		}
		var href = $(this).attr('href') || '';
		if (!href || href.charAt(0) === '#') {
			return;
		}
		startProgress();
	});

	$(window).on('pageshow', finishProgress);

	// Side panel switches — fade instead of hard cut
	$(document).on('click', '#ln-security-wrap .ln-rules li', function () {
		var $panel = $('#ln-security-wrap .ln-settings');
		$panel.addClass('ln-panel-switching');
		window.setTimeout(function () {
			$panel.removeClass('ln-panel-switching');
		}, 220);
	});

	// DB prefix choice cards
	function syncDbPrefixCards() {
		var randomOn = $('#ln_enable_random_prefix').prop('checked');
		var $manual = $('#ln_new_manual_db_prefix');
		$manual.prop('disabled', !!randomOn);
		$('.ln-db-prefix-card').removeClass('is-selected');
		if (randomOn) {
			$('#ln_enable_random_prefix').closest('.ln-db-prefix-card').addClass('is-selected');
		} else if (($manual.val() || '').length) {
			$manual.closest('.ln-db-prefix-card').addClass('is-selected');
		}
	}

	$(document).on('change', '#ln_enable_random_prefix', syncDbPrefixCards);
	$(document).on('input', '#ln_new_manual_db_prefix', function () {
		if ($(this).val()) {
			$('#ln_enable_random_prefix').prop('checked', false).prop('disabled', true);
		} else {
			$('#ln_enable_random_prefix').prop('disabled', false);
		}
		syncDbPrefixCards();
	});
	syncDbPrefixCards();

	// Setup wizard — AJAX steps (no full reload wait)
	function wizardRoot() {
		return $('#ln-wizard-root');
	}

	function renderWizardHtml(html) {
		var $root = wizardRoot();
		if (!$root.length) {
			return;
		}
		$root.addClass('is-loading');
		window.setTimeout(function () {
			var $next = $(html);
			if ($next.filter('#ln-wizard-root').length) {
				$root.replaceWith($next.filter('#ln-wizard-root').first());
			} else if ($next.find('#ln-wizard-root').length) {
				$root.replaceWith($next.find('#ln-wizard-root').first());
			} else {
				$root.html(html).removeClass('is-loading');
			}
			finishProgress();
		}, 80);
	}

	$(document).on('submit', '#ln-wizard-root form', function (e) {
		var $form = $(this);
		if (!$form.find('[name="ln_setup_action"]').length) {
			return;
		}
		if (!cfg.ajaxUrl || !cfg.wizardNonce) {
			return;
		}
		e.preventDefault();
		startProgress();
		wizardRoot().addClass('is-loading');

		$.ajax({
			url: cfg.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'ln_setup_wizard',
				nonce: cfg.wizardNonce,
				ln_setup_action: $form.find('[name="ln_setup_action"]').val()
			}
		}).done(function (resp) {
			if (resp && resp.success && resp.data && resp.data.html) {
				renderWizardHtml(resp.data.html);
				if (resp.data.message) {
					toast(resp.data.message, 'success');
				}
				return;
			}
			finishProgress();
			wizardRoot().removeClass('is-loading');
			toast((resp && resp.data && resp.data.message) || (cfg.i18n && cfg.i18n.error) || 'Something went wrong.', 'error');
		}).fail(function () {
			finishProgress();
			wizardRoot().removeClass('is-loading');
			toast((cfg.i18n && cfg.i18n.error) || 'Something went wrong.', 'error');
		});
	});

	// Soften BlockUI on LN pages — still show progress bar
	if (window.jQuery && $.blockUI) {
		$(document).ajaxSend(function (_e, _xhr, settings) {
			var data = settings && settings.data ? String(settings.data) : '';
			if (data.indexOf('action=ln_') === 0 || data.indexOf('action=ln_') > -1 || data.indexOf('action=ln') > -1 || data.indexOf('action=ln_') > -1) {
				startProgress();
			}
		});
		$(document).ajaxComplete(function () {
			finishProgress();
		});
	}
})(jQuery);
