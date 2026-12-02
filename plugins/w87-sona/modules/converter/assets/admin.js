/* global jQuery, W87C */
(function ($) {
	'use strict';

	var running = false;
	var replacing = false;
	var failures = 0;
	var $start = $('#w87c-start');
	var $pause = $('#w87c-pause');
	var $status = $('#w87c-status');
	var $log = $('#w87c-log');

	function num(n) {
		return Number(n || 0).toLocaleString();
	}

	function render(s) {
		$('[data-stat="saved_h"]').text(s.saved ? s.saved_h : '0 B');
		$('[data-stat="percent_label"]').text(s.percent ? ', ' + s.percent + '% smaller' : '');
		['total', 'converted', 'remaining', 'skipped', 'errors'].forEach(function (k) {
			$('[data-stat="' + k + '"]').text(num(s[k]));
		});
		$('.w87c-bar').attr('aria-valuenow', s.progress).find('span').css('width', s.progress + '%');
		['replaced', 'to_replace', 'backups'].forEach(function (k) {
			$('[data-stat="' + k + '"]').text(num(s[k]));
		});
		$('#w87c-retry').prop('disabled', (s.skipped + s.errors) === 0);
		$('#w87c-revert').prop('disabled', !s.copies);
		if (!replacing) {
			$('#w87c-replace').prop('disabled', !s.to_replace);
			$('#w87c-restore').prop('disabled', !s.replaced);
			$('#w87c-purge').prop('disabled', !s.backups);
		}
		$start.text(s.converted ? 'Convert remaining images' : 'Convert library');
	}

	function refresh() {
		$.post(W87C.ajax, { action: 'w87c_stats', nonce: W87C.nonce }).done(function (res) {
			if (res && res.success) {
				render(res.data.stats);
			}
		});
	}

	function logLine(item, $target) {
		$target = $target || $log;
		var text = item.title || ('Image #' + item.id);
		var detail = {
			converted: item.saved ? 'saved ' + item.saved : 'converted',
			replaced: 'replaced' + (item.note ? ', ' + item.note : ''),
			restored: 'original restored',
			skipped: 'kept original',
			error: 'failed'
		}[item.status] || item.status;
		var $li = $('<li/>').addClass('is-' + item.status);
		$li.append($('<span/>').text(text));
		$li.append($('<em/>').text(detail));
		if (item.note && item.status !== 'converted' && item.status !== 'replaced') {
			$li.attr('title', item.note);
		}
		$target.prepend($li);
		$target.children().slice(12).remove();
	}

	function setRunning(on) {
		running = on;
		$start.prop('hidden', on);
		$pause.prop('hidden', !on);
		$('#w87c-revert, #w87c-retry, #w87c-replace, #w87c-restore, #w87c-purge').prop('disabled', on);
	}

	function step() {
		if (!running) {
			return;
		}
		$.post(W87C.ajax, { action: 'w87c_convert_batch', nonce: W87C.nonce })
			.done(function (res) {
				if (!res || !res.success) {
					setRunning(false);
					$status.text((res && res.data && res.data.message) || 'The conversion stopped. Reload the page and try again.');
					return;
				}
				failures = 0;
				res.data.log.forEach(logLine);
				render(res.data.stats);
				if (res.data.stats.remaining > 0 && res.data.log.length) {
					$status.text('Converting… ' + num(res.data.stats.remaining) + ' left. Keep this tab open.');
					setTimeout(step, 150);
				} else {
					setRunning(false);
					$start.prop('disabled', true);
					$status.text('Done. Every image has been processed. Purge your page cache so visitors get the new files.');
				}
			})
			.fail(function () {
				failures++;
				if (failures < 4) {
					$status.text('The server took too long on one step. Retrying…');
					setTimeout(step, 2000 * failures);
				} else {
					setRunning(false);
					$status.text('The server keeps timing out. Lower "Images per step" to 1 or 2, save, and start again.');
				}
			});
	}

	$start.on('click', function () {
		failures = 0;
		setRunning(true);
		$status.text('Starting…');
		step();
	});

	$pause.on('click', function () {
		setRunning(false);
		$status.text('Paused. Pick up any time with the button above.');
	});

	function revertStep() {
		$.post(W87C.ajax, { action: 'w87c_revert_batch', nonce: W87C.nonce })
			.done(function (res) {
				if (!res || !res.success) {
					$status.text('Removing stopped. Reload the page and try again.');
					return;
				}
				var s = res.data.stats;
				render(s);
				if (s.total - s.remaining > 0) {
					$status.text('Removing WebP copies… ' + num(s.total - s.remaining) + ' left.');
					setTimeout(revertStep, 150);
				} else {
					$start.prop('disabled', s.total === 0);
					$log.empty();
					$status.text('All WebP copies removed. Visitors now get the original files.');
				}
			})
			.fail(function () {
				$status.text('The server timed out while removing files. Click the button again to continue.');
				$('#w87c-revert').prop('disabled', false);
			});
	}

	$('#w87c-revert').on('click', function () {
		if (!window.confirm('Remove every WebP copy? Your original images stay exactly as they are.')) {
			return;
		}
		$(this).prop('disabled', true);
		$start.prop('disabled', true);
		revertStep();
	});

	$('#w87c-retry').on('click', function () {
		var $b = $(this).prop('disabled', true);
		$.post(W87C.ajax, { action: 'w87c_retry_skipped', nonce: W87C.nonce }).done(function (res) {
			if (res && res.success) {
				render(res.data.stats);
				$start.prop('disabled', res.data.stats.remaining === 0);
				$status.text('Kept and failed images are queued again. Press convert to retry them.');
			} else {
				$b.prop('disabled', false);
			}
		});
	});

	$('#w87c-test').on('click', function () {
		var $b = $(this).prop('disabled', true);
		var $r = $('#w87c-test-result').removeClass('is-ok is-bad').text('Testing…');
		$.post(W87C.ajax, { action: 'w87c_test_delivery', nonce: W87C.nonce })
			.done(function (res) {
				var d = (res && res.data) || {};
				var ok = res && res.success && d.ok;
				$r.addClass(ok ? 'is-ok' : 'is-bad').text(d.message || 'The test could not run.');
			})
			.fail(function () {
				$r.addClass('is-bad').text('The test request failed. Try again in a moment.');
			})
			.always(function () {
				$b.prop('disabled', false);
			});
	});

	/* ---------------- Replace originals ---------------- */

	var $rStatus = $('#w87c-replace-status');
	var $rLog = $('#w87c-replace-log');
	var rFailures = 0;
	var rowsChanged = 0;

	function setReplacing(on) {
		replacing = on;
		$('#w87c-replace').prop('hidden', on);
		$('#w87c-replace-pause').prop('hidden', !on);
		$('#w87c-restore, #w87c-purge, #w87c-start, #w87c-revert, #w87c-retry').prop('disabled', on);
	}

	function finish(message) {
		$rStatus.text('Clearing Avada and page caches…');
		$.post(W87C.ajax, { action: 'w87c_finish', nonce: W87C.nonce }).always(function (res) {
			if (res && res.success) {
				render(res.data.stats);
			}
			$rStatus.text(message);
		});
	}

	function replaceStep() {
		if (!replacing) {
			return;
		}
		$.post(W87C.ajax, { action: 'w87c_replace_batch', nonce: W87C.nonce })
			.done(function (res) {
				if (!res || !res.success) {
					setReplacing(false);
					$rStatus.text((res && res.data && res.data.message) || 'Replacing stopped. Reload the page and try again.');
					return;
				}
				rFailures = 0;
				rowsChanged += res.data.rows || 0;
				res.data.log.forEach(function (item) { logLine(item, $rLog); });
				render(res.data.stats);
				if (res.data.stats.to_replace > 0 && res.data.log.length) {
					$rStatus.text('Replacing… ' + num(res.data.stats.to_replace) + ' left. Keep this tab open.');
					setTimeout(replaceStep, 200);
				} else {
					setReplacing(false);
					render(res.data.stats);
					finish('Done. ' + num(res.data.stats.replaced) + ' images are now WebP and ' + num(rowsChanged) + ' database entries were updated. Check a few pages, then purge any CDN cache.');
				}
			})
			.fail(function () {
				rFailures++;
				if (rFailures < 4) {
					$rStatus.text('The server took too long on one step. Retrying…');
					setTimeout(replaceStep, 2000 * rFailures);
				} else {
					setReplacing(false);
					refresh();
					$rStatus.text('The server keeps timing out. Lower "Images per step" to 1 or 2, save, and continue.');
				}
			});
	}

	$('#w87c-replace').on('click', function () {
		if (!window.confirm('Replace your JPEG and PNG files with WebP?\n\nOriginals are moved to a backup folder and can be restored. Make sure you have a full site backup first.')) {
			return;
		}
		rFailures = 0;
		rowsChanged = 0;
		setReplacing(true);
		$rStatus.text('Starting…');
		replaceStep();
	});

	$('#w87c-replace-pause').on('click', function () {
		setReplacing(false);
		$('#w87c-replace, #w87c-restore').prop('disabled', false);
		finish('Paused. Everything replaced so far is live. Pick up any time.');
	});

	function restoreStep() {
		$.post(W87C.ajax, { action: 'w87c_restore_batch', nonce: W87C.nonce })
			.done(function (res) {
				if (!res || !res.success) {
					setReplacing(false);
					$rStatus.text('Restoring stopped. Reload the page and try again.');
					return;
				}
				res.data.log.forEach(function (item) { logLine(item, $rLog); });
				render(res.data.stats);
				if (res.data.stats.replaced > 0 && res.data.log.length) {
					$rStatus.text('Restoring originals… ' + num(res.data.stats.replaced) + ' left.');
					setTimeout(restoreStep, 200);
				} else {
					setReplacing(false);
					render(res.data.stats);
					finish('Originals restored. Pages point to the JPEG and PNG files again, and the WebP versions are kept as copies.');
				}
			})
			.fail(function () {
				setReplacing(false);
				refresh();
				$rStatus.text('The server timed out. Click "Restore originals" again to continue.');
			});
	}

	$('#w87c-restore').on('click', function () {
		if (!window.confirm('Put the original JPEG and PNG files back and point every page to them again?')) {
			return;
		}
		setReplacing(true);
		$('#w87c-replace-pause').prop('hidden', true);
		restoreStep();
	});

	function purgeStep() {
		$.post(W87C.ajax, { action: 'w87c_purge_batch', nonce: W87C.nonce })
			.done(function (res) {
				if (!res || !res.success) {
					setReplacing(false);
					$rStatus.text('Deleting stopped. Reload the page and try again.');
					return;
				}
				render(res.data.stats);
				if (res.data.stats.backups > 0) {
					$rStatus.text('Deleting backed-up originals… ' + num(res.data.stats.backups) + ' left.');
					setTimeout(purgeStep, 150);
				} else {
					setReplacing(false);
					render(res.data.stats);
					$rStatus.text('Backed-up originals deleted. The WebP images are now permanent.');
				}
			})
			.fail(function () {
				setReplacing(false);
				refresh();
				$rStatus.text('The server timed out. Click the button again to continue.');
			});
	}

	$('#w87c-purge').on('click', function () {
		if (!window.confirm('Permanently delete the backed-up original files?\n\nThis frees disk space, but you will no longer be able to restore the originals. This cannot be undone.')) {
			return;
		}
		setReplacing(true);
		$('#w87c-replace-pause').prop('hidden', true);
		purgeStep();
	});

	$(window).on('beforeunload', function () {
		if (running || replacing) {
			return 'Conversion is still running.';
		}
	});
})(jQuery);
