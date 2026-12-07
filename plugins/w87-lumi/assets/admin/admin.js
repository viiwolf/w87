/* W87 Lumi admin: live preview. Page pickers, ranges and reset come from W87 Kit (kit/assets/kit-admin.js). */
(function () {
	'use strict';

	var cfg = window.w87LumiAdmin || {};

	document.querySelectorAll('.w87-lumi-admin .lumi-preview-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (window.W87Lumi && cfg.preview && cfg.preview.length) {
				window.W87Lumi.open(cfg.preview, 0, { mode: btn.getAttribute('data-mode') });
			}
		});
	});
})();
