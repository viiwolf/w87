/*!
 * W87 Kit 0.1.0: W87 Admin Design System behaviour.
 * Range outputs, reset confirmation and page pickers inside every .w87-kit
 * screen. Configuration comes from the screen's data-w87-kit attribute, so
 * there are no globals and two products never collide.
 */
(function () {
	'use strict';

	document.querySelectorAll('.w87-kit').forEach(function (root) {
		var cfg = {};
		try {
			cfg = JSON.parse(root.getAttribute('data-w87-kit') || '{}');
		} catch (e) {
			cfg = {};
		}
		var t = cfg.i18n || {};

		/* Range output: value plus the unit in data-unit (default %). */
		root.querySelectorAll('.w87-range').forEach(function (wrap) {
			var input = wrap.querySelector('input');
			var out = wrap.querySelector('output');
			var unit = wrap.hasAttribute('data-unit') ? wrap.getAttribute('data-unit') : '%';
			input.addEventListener('input', function () {
				out.textContent = input.value + unit;
			});
		});

		/* Reset confirmation */
		root.querySelectorAll('.w87-reset').forEach(function (reset) {
			reset.addEventListener('click', function (e) {
				if (!window.confirm(t.confirm || 'Reset this tab?')) {
					e.preventDefault();
				}
			});
		});

		/* Page pickers */
		var pickers = Array.prototype.slice.call(root.querySelectorAll('.w87-picker'));

		function chipIds(picker) {
			return Array.prototype.map.call(picker.querySelectorAll('.w87-chip'), function (c) {
				return parseInt(c.getAttribute('data-id'), 10);
			});
		}

		function removeChip(chip) {
			var list = chip.parentNode;
			chip.parentNode.removeChild(chip);
			var first = list.querySelector('.w87-chip-remove');
			if (first) {
				first.focus();
			}
		}

		function addChip(picker, id, title) {
			if (chipIds(picker).indexOf(id) !== -1) {
				return;
			}
			// Pickers that share a data-exclusive group hold each page once.
			var group = picker.getAttribute('data-exclusive');
			if (group) {
				pickers.forEach(function (other) {
					if (other !== picker && other.getAttribute('data-exclusive') === group) {
						var dup = other.querySelector('.w87-chip[data-id="' + id + '"]');
						if (dup) {
							dup.parentNode.removeChild(dup);
						}
					}
				});
			}
			var li = document.createElement('li');
			li.className = 'w87-chip is-new';
			li.setAttribute('data-id', String(id));
			var icon = document.createElement('span');
			icon.className = 'dashicons dashicons-media-default';
			icon.setAttribute('aria-hidden', 'true');
			var label = document.createElement('span');
			label.className = 'w87-chip-label';
			label.textContent = title;
			var input = document.createElement('input');
			input.type = 'hidden';
			input.name = picker.getAttribute('data-name');
			input.value = String(id);
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'w87-chip-remove';
			btn.setAttribute('aria-label', (t.remove || 'Remove') + ' ' + title);
			btn.textContent = '×';
			li.appendChild(icon);
			li.appendChild(label);
			li.appendChild(input);
			li.appendChild(btn);
			picker.querySelector('.w87-chips').appendChild(li);
		}

		pickers.forEach(function (picker) {
			var input = picker.querySelector('.w87-search-input');
			var list = picker.querySelector('.w87-results');
			var timer = null;
			var active = -1;
			var reqId = 0;
			var listId = 'w87-results-' + picker.getAttribute('data-key');
			list.id = listId;
			input.setAttribute('aria-controls', listId);

			picker.querySelector('.w87-chips').addEventListener('click', function (e) {
				var b = e.target.closest('.w87-chip-remove');
				if (b) {
					removeChip(b.closest('.w87-chip'));
				}
			});

			function close() {
				list.hidden = true;
				input.setAttribute('aria-expanded', 'false');
				input.removeAttribute('aria-activedescendant');
				active = -1;
			}

			function highlight(i) {
				var items = list.querySelectorAll('li[data-id]');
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
				addChip(picker, parseInt(li.getAttribute('data-id'), 10), li.getAttribute('data-title'));
				input.value = '';
				close();
				input.focus();
			}

			function render(rows) {
				list.innerHTML = '';
				var have = chipIds(picker);
				if (!rows.length) {
					var empty = document.createElement('li');
					empty.className = 'is-empty';
					empty.textContent = t.noResults || 'No pages found.';
					list.appendChild(empty);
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
					list.appendChild(li);
				});
				list.hidden = false;
				input.setAttribute('aria-expanded', 'true');
				active = -1;
			}

			function search() {
				if (!cfg.ajax || !cfg.action) {
					return;
				}
				var my = ++reqId;
				var url = cfg.ajax + '?action=' + encodeURIComponent(cfg.action) + '&nonce=' + encodeURIComponent(cfg.nonce || '') + '&q=' + encodeURIComponent(input.value.trim());
				fetch(url, { credentials: 'same-origin' })
					.then(function (r) {
						return r.json();
					})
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
					if (list.hidden) {
						search();
					} else {
						highlight(active + 1);
					}
				} else if (e.key === 'ArrowUp') {
					e.preventDefault();
					highlight(active - 1);
				} else if (e.key === 'Enter') {
					// Never submit the settings form from the search box.
					e.preventDefault();
					var items = list.querySelectorAll('li[data-id]');
					if (!list.hidden && items.length) {
						choose(items[active >= 0 ? active : 0]);
					}
				} else if (e.key === 'Escape') {
					close();
				}
			});
		});
	});
})();
