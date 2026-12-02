/* W87 Sona admin: playlist manager, live preview, page picker, small helpers. */
(function () {
	'use strict';

	var cfg = window.w87SonaAdmin || {};
	var t = cfg.i18n || {};
	var $ = window.jQuery;
	var scope = document.querySelector('.w87-sona-admin');
	if (!scope) {
		return;
	}

	/* ------------------------------------------------------------------
	 * Small helpers
	 * ---------------------------------------------------------------- */

	scope.querySelectorAll('.w87-range').forEach(function (wrap) {
		var input = wrap.querySelector('input');
		var out = wrap.querySelector('output');
		var unit = wrap.getAttribute('data-unit') || '';
		input.addEventListener('input', function () {
			out.textContent = input.value + unit;
		});
	});

	var reset = scope.querySelector('.w87-reset');
	if (reset) {
		reset.addEventListener('click', function (e) {
			if (!window.confirm(t.confirm || 'Reset this tab?')) {
				e.preventDefault();
			}
		});
	}

	function isDefaultIcon(src) {
		return !src || src.indexOf('/wp-includes/images/media/') !== -1;
	}

	/* ------------------------------------------------------------------
	 * Playlist
	 * ---------------------------------------------------------------- */

	var list = document.getElementById('w87-tracks');
	var tpl = document.getElementById('w87-track-tpl');
	var addBtn = document.getElementById('w87-add-tracks');

	if (list && tpl && addBtn && window.wp && window.wp.media) {
		if ($ && $.fn.sortable) {
			$(list).sortable({ handle: '.w87-handle', axis: 'y', placeholder: 'w87-track-placeholder', tolerance: 'pointer' });
		}

		list.addEventListener('click', function (e) {
			var rm = e.target.closest('.w87-track-remove');
			if (!rm) {
				return;
			}
			var row = rm.closest('.w87-track');
			var nextFocus = row.nextElementSibling || row.previousElementSibling;
			row.parentNode.removeChild(row);
			(nextFocus ? nextFocus.querySelector('.w87-track-remove') : addBtn).focus();
		});

		var frame = null;
		addBtn.addEventListener('click', function () {
			if (!frame) {
				frame = window.wp.media({
					title: t.addTracks || 'Add tracks',
					button: { text: t.addButton || 'Add' },
					library: { type: 'audio' },
					multiple: 'add'
				});
				frame.on('select', function () {
					var have = Array.prototype.map.call(list.querySelectorAll('.w87-track'), function (r) {
						return r.getAttribute('data-id');
					});
					frame.state().get('selection').each(function (m) {
						var a = m.toJSON();
						if (have.indexOf(String(a.id)) !== -1) {
							return;
						}
						var row = tpl.content.firstElementChild.cloneNode(true);
						var meta = a.meta || {};
						row.setAttribute('data-id', String(a.id));
						row.querySelector('strong').textContent = a.title || t.untitled || '';
						row.querySelector('.w87-track-text span').textContent = [meta.artist, meta.album].filter(Boolean).join(' · ');
						row.querySelector('.w87-track-dur').textContent = a.fileLength || '';
						var thumb = a.thumb && a.thumb.src;
						if (!isDefaultIcon(thumb)) {
							var art = row.querySelector('.w87-track-art');
							art.innerHTML = '';
							var img = document.createElement('img');
							img.src = thumb;
							img.alt = '';
							art.appendChild(img);
						}
						var edit = row.querySelector('.w87-track-edit');
						edit.href = a.editLink || '#';
						edit.setAttribute('aria-label', (t.edit || 'Edit') + ': ' + (a.title || ''));
						var rm = row.querySelector('.w87-track-remove');
						rm.setAttribute('aria-label', (t.remove || 'Remove') + ' ' + (a.title || ''));
						row.querySelector('input').value = String(a.id);
						list.appendChild(row);
						have.push(String(a.id));
					});
				});
			}
			frame.open();
		});
	}

	/* ------------------------------------------------------------------
	 * Appearance: live preview
	 * ---------------------------------------------------------------- */

	var stage = document.getElementById('w87-stage');
	var preview = null;

	/** A silent WAV so the preview works before any track is uploaded. */
	function silence(seconds) {
		var rate = 8000;
		var n = rate * seconds;
		var buf = new ArrayBuffer(44 + n);
		var v = new DataView(buf);
		var w = function (o, s) {
			for (var i = 0; i < s.length; i++) {
				v.setUint8(o + i, s.charCodeAt(i));
			}
		};
		w(0, 'RIFF');
		v.setUint32(4, 36 + n, true);
		w(8, 'WAVE');
		w(12, 'fmt ');
		v.setUint32(16, 16, true);
		v.setUint16(20, 1, true);
		v.setUint16(22, 1, true);
		v.setUint32(24, rate, true);
		v.setUint32(28, rate, true);
		v.setUint16(32, 1, true);
		v.setUint16(34, 8, true);
		w(36, 'data');
		v.setUint32(40, n, true);
		new Uint8Array(buf, 44).fill(128);
		return URL.createObjectURL(new Blob([buf], { type: 'audio/wav' }));
	}

	function formValues(form) {
		var a = {};
		form.querySelectorAll('[data-key]').forEach(function (el) {
			var k = el.getAttribute('data-key');
			if (el.type === 'checkbox') {
				a[k] = el.checked ? 1 : 0;
			} else if (el.type === 'radio') {
				if (el.checked) {
					a[k] = el.value;
				}
			} else {
				a[k] = el.value;
			}
		});
		var img = document.querySelector('#w87-brand-thumb img');
		a.brand_logo_url = img ? img.src : '';
		return a;
	}

	if (stage && window.W87Sona && window.W87Sona.preview) {
		var form = scope.querySelector('.w87-form');
		var pc = window.W87SonaConfig || {};
		var tracks = (pc.tracks || []).map(function (tr) {
			return Object.assign({}, tr);
		});
		tracks.forEach(function (tr) {
			if (!tr.src || tr.src.indexOf('data:') === 0) {
				tr.src = silence(Math.min(tr.duration || 30, 240));
			}
		});
		preview = window.W87Sona.preview(stage, { tracks: tracks, appearance: formValues(form) });

		var colors = document.getElementById('w87-colors');
		var brandCustom = document.getElementById('w87-brand-custom');
		var note = document.getElementById('w87-preview-note');
		var dirty = false;
		var update = function () {
			var a = formValues(form);
			if (colors) {
				colors.classList.toggle('is-off', !a.custom_colors);
			}
			if (brandCustom) {
				brandCustom.hidden = a.branding !== 'custom';
			}
			preview.applyAppearance(a);
			if (!dirty && note && t.unsaved) {
				dirty = true;
				note.textContent = t.unsaved;
			}
		};
		form.addEventListener('input', update);
		form.addEventListener('change', update);

		// Desktop preview: a 1024px-wide stage scaled down to the card width.
		var wrap = stage.parentNode;
		var fit = function () {
			if (stage.classList.contains('is-phone')) {
				stage.style.transform = '';
				wrap.style.height = '';
				return;
			}
			var inner = wrap.clientWidth - 28;
			var k = Math.min(1, inner / 1024);
			stage.style.transform = 'scale(' + k.toFixed(4) + ')';
			wrap.style.height = Math.round(420 * k + 28) + 'px';
		};
		stage.classList.add('is-desktop');
		fit();
		if (window.ResizeObserver) {
			new window.ResizeObserver(fit).observe(wrap);
		} else {
			window.addEventListener('resize', fit);
		}
		scope.querySelectorAll('input[name="w87_preview_size"]').forEach(function (r) {
			r.addEventListener('change', function () {
				if (!r.checked) {
					return;
				}
				stage.classList.toggle('is-phone', r.value === 'phone');
				stage.classList.toggle('is-desktop', r.value !== 'phone');
				fit();
			});
		});
		scope.querySelectorAll('input[name="w87_preview_site"]').forEach(function (r) {
			r.addEventListener('change', function () {
				stage.classList.toggle('is-light-site', r.value === 'light' && r.checked);
			});
		});

		// Client logo.
		var choose = document.getElementById('w87-brand-choose');
		var clear = document.getElementById('w87-brand-clear');
		var logoInput = document.getElementById('w87-brand-logo');
		var thumb = document.getElementById('w87-brand-thumb');
		var logoFrame = null;
		if (choose && window.wp && window.wp.media) {
			choose.addEventListener('click', function () {
				if (!logoFrame) {
					logoFrame = window.wp.media({
						title: t.pickLogo || 'Choose a logo',
						button: { text: t.useLogo || 'Use this logo' },
						library: { type: 'image' },
						multiple: false
					});
					logoFrame.on('select', function () {
						var a = logoFrame.state().get('selection').first().toJSON();
						var size = (a.sizes && (a.sizes.medium || a.sizes.full)) || a;
						logoInput.value = String(a.id);
						thumb.innerHTML = '';
						var img = document.createElement('img');
						img.src = size.url;
						img.alt = '';
						thumb.appendChild(img);
						clear.hidden = false;
						update();
					});
				}
				logoFrame.open();
			});
			clear.addEventListener('click', function () {
				logoInput.value = '0';
				thumb.innerHTML = '';
				clear.hidden = true;
				update();
			});
		}
	}

	/* ------------------------------------------------------------------
	 * Navigation: visibility rules + page picker
	 * ---------------------------------------------------------------- */

	var pagesWrap = document.getElementById('w87-pages-wrap');
	if (pagesWrap) {
		scope.querySelectorAll('input[data-key="visibility"]').forEach(function (r) {
			r.addEventListener('change', function () {
				if (r.checked) {
					pagesWrap.hidden = r.value === 'all';
				}
			});
		});
	}

	scope.querySelectorAll('.w87-picker').forEach(function (picker) {
		var input = picker.querySelector('.w87-search-input');
		var results = picker.querySelector('.w87-results');
		var chips = picker.querySelector('.w87-chips');
		var timer = null;
		var active = -1;
		var reqId = 0;
		var listId = 'w87-results-' + picker.getAttribute('data-key');
		results.id = listId;
		input.setAttribute('aria-controls', listId);

		function ids() {
			return Array.prototype.map.call(chips.querySelectorAll('.w87-chip'), function (c) {
				return parseInt(c.getAttribute('data-id'), 10);
			});
		}

		function addChip(id, title) {
			if (ids().indexOf(id) !== -1) {
				return;
			}
			var li = document.createElement('li');
			li.className = 'w87-chip is-new';
			li.setAttribute('data-id', String(id));
			li.innerHTML = '<span class="dashicons dashicons-media-default" aria-hidden="true"></span><span class="w87-chip-label"></span><input type="hidden"><button type="button" class="w87-chip-remove">×</button>';
			li.querySelector('.w87-chip-label').textContent = title;
			var hidden = li.querySelector('input');
			hidden.name = picker.getAttribute('data-name');
			hidden.value = String(id);
			li.querySelector('button').setAttribute('aria-label', (t.remove || 'Remove') + ' ' + title);
			chips.appendChild(li);
		}

		chips.addEventListener('click', function (e) {
			var b = e.target.closest('.w87-chip-remove');
			if (b) {
				var chip = b.closest('.w87-chip');
				chip.parentNode.removeChild(chip);
				var first = chips.querySelector('.w87-chip-remove');
				(first || input).focus();
			}
		});

		function close() {
			results.hidden = true;
			input.setAttribute('aria-expanded', 'false');
			input.removeAttribute('aria-activedescendant');
			active = -1;
		}

		function highlight(i) {
			var items = results.querySelectorAll('li[data-id]');
			if (!items.length) {
				return;
			}
			active = (i + items.length) % items.length;
			items.forEach(function (li, n) {
				li.setAttribute('aria-selected', n === active ? 'true' : 'false');
			});
			input.setAttribute('aria-activedescendant', items[active].id);
			items[active].scrollIntoView({ block: 'nearest' });
		}

		function choose(li) {
			addChip(parseInt(li.getAttribute('data-id'), 10), li.getAttribute('data-title'));
			input.value = '';
			close();
			input.focus();
		}

		function render(rows) {
			results.innerHTML = '';
			var have = ids();
			if (!rows.length) {
				var empty = document.createElement('li');
				empty.className = 'is-empty';
				empty.textContent = t.noResults || 'No pages found.';
				results.appendChild(empty);
			}
			rows.forEach(function (r, n) {
				var li = document.createElement('li');
				li.id = listId + '-' + n;
				li.setAttribute('role', 'option');
				li.setAttribute('data-id', String(r.id));
				li.setAttribute('data-title', r.title);
				li.setAttribute('aria-selected', 'false');
				li.textContent = r.title;
				if (have.indexOf(r.id) !== -1) {
					var s = document.createElement('span');
					s.className = 'w87-added';
					s.textContent = '✓';
					li.appendChild(s);
				}
				li.addEventListener('mousedown', function (e) {
					e.preventDefault();
					choose(li);
				});
				results.appendChild(li);
			});
			results.hidden = false;
			input.setAttribute('aria-expanded', 'true');
			active = -1;
		}

		function search() {
			var my = ++reqId;
			var url = cfg.ajax + '?action=w87_sona_pages&nonce=' + encodeURIComponent(cfg.nonce) + '&q=' + encodeURIComponent(input.value.trim());
			fetch(url, { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (my === reqId && res && res.success) {
						render(res.data || []);
					}
				})
				.catch(function () {});
		}

		input.addEventListener('input', function () {
			clearTimeout(timer);
			timer = setTimeout(search, 220);
		});
		input.addEventListener('focus', search);
		input.addEventListener('blur', function () {
			setTimeout(close, 120);
		});
		input.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown') {
				e.preventDefault();
				if (results.hidden) {
					search();
				} else {
					highlight(active + 1);
				}
			} else if (e.key === 'ArrowUp') {
				e.preventDefault();
				highlight(active - 1);
			} else if (e.key === 'Enter') {
				e.preventDefault();
				var items = results.querySelectorAll('li[data-id]');
				if (!results.hidden && items.length) {
					choose(items[active >= 0 ? active : 0]);
				}
			} else if (e.key === 'Escape') {
				close();
			}
		});
	});
})();
