/*!
 * W87 Sona 0.1.0 (experimental) - seamless audio player for WordPress.
 * (c) Wolf 1987 - GPL-2.0-or-later
 *
 * One file, no dependencies. Three roles:
 *   host   - the top-level page. Owns the <audio> element and the player UI.
 *            Once a visitor is listening, same-site links load inside a
 *            full-screen frame ("shell"), so the host page and its audio
 *            never unload. The address bar, title and history follow the frame.
 *   guest  - a page loaded inside the host's frame. Builds no player; its
 *            play buttons drive the host's player.
 *   preview- the admin's live appearance preview.
 */
(function (window, document) {
	'use strict';

	var VERSION = '0.1.0';
	if (window.W87Sona && window.W87Sona.version) {
		return;
	}

	var CFG = window.W87SonaConfig || {};
	var T = CFG.i18n || {};
	var STORE = 'w87sona:v1';
	var VOL = 'w87sona:vol';
	var RESUME_WINDOW = 45000; // ms: auto-resume only right after a full page load

	/* ------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------- */

	function t(key, fallback) {
		return T[key] || fallback || key;
	}

	function sprintf(str) {
		var args = [].slice.call(arguments, 1);
		var i = 0;
		return String(str).replace(/%(\d+)\$[sd]|%[sd]/g, function (m, pos) {
			var v = pos ? args[parseInt(pos, 10) - 1] : args[i++];
			return v === undefined || v === null ? '' : v;
		});
	}

	function assign(target) {
		for (var i = 1; i < arguments.length; i++) {
			var src = arguments[i];
			if (src) {
				for (var k in src) {
					if (Object.prototype.hasOwnProperty.call(src, k)) {
						target[k] = src[k];
					}
				}
			}
		}
		return target;
	}

	function h(tag, attrs, kids) {
		var el = document.createElement(tag);
		if (attrs) {
			for (var k in attrs) {
				var v = attrs[k];
				if (v === null || v === undefined || v === false) {
					continue;
				}
				if (k === 'class') {
					el.className = v;
				} else if (k === 'html') {
					el.innerHTML = v;
				} else if (k === 'text') {
					el.textContent = v;
				} else {
					el.setAttribute(k, v === true ? '' : v);
				}
			}
		}
		if (kids) {
			[].concat(kids).forEach(function (c) {
				if (c) {
					el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
				}
			});
		}
		return el;
	}

	function fmt(sec) {
		sec = isFinite(sec) && sec > 0 ? Math.floor(sec) : 0;
		var hh = Math.floor(sec / 3600);
		var mm = Math.floor((sec % 3600) / 60);
		var ss = sec % 60;
		var s2 = (ss < 10 ? '0' : '') + ss;
		return hh ? hh + ':' + (mm < 10 ? '0' : '') + mm + ':' + s2 : mm + ':' + s2;
	}

	var store = {
		get: function (area, key) {
			try {
				var raw = window[area].getItem(key);
				return raw ? JSON.parse(raw) : null;
			} catch (e) {
				return null;
			}
		},
		set: function (area, key, val) {
			try {
				window[area].setItem(key, JSON.stringify(val));
			} catch (e) { /* private mode or quota: run without persistence */ }
		}
	};

	function rng(seed) {
		var a = (seed * 2654435761) >>> 0 || 1;
		return function () {
			a = (a + 0x6d2b79f5) >>> 0;
			var x = Math.imul(a ^ (a >>> 15), 1 | a);
			x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x;
			return ((x ^ (x >>> 14)) >>> 0) / 4294967296;
		};
	}

	function hexToRgb(hex) {
		var m = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(hex || '');
		if (!m) {
			return null;
		}
		var s = m[1].length === 3 ? m[1].replace(/./g, '$&$&') : m[1];
		var n = parseInt(s, 16);
		return [(n >> 16) & 255, (n >> 8) & 255, n & 255].join(',');
	}

	var ICON = {
		play: '<path class="f" d="M8 5.14v13.72a1 1 0 0 0 1.52.85l10.9-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z"/>',
		pause: '<rect class="f" x="6" y="5" width="4" height="14" rx="1.2"/><rect class="f" x="14" y="5" width="4" height="14" rx="1.2"/>',
		prev: '<path class="f" d="M5.5 5h2.2v14H5.5zM19.5 6.3v11.4a.9.9 0 0 1-1.38.76L9.6 12.76a.9.9 0 0 1 0-1.52l8.52-5.7a.9.9 0 0 1 1.38.76z"/>',
		next: '<path class="f" d="M16.3 5h2.2v14h-2.2zM4.5 6.3v11.4a.9.9 0 0 0 1.38.76l8.52-5.7a.9.9 0 0 0 0-1.52L5.88 5.54a.9.9 0 0 0-1.38.76z"/>',
		shuffle: '<path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>',
		repeat: '<path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/>',
		repeatOne: '<path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/><path d="M11 10.5l1.5-1v5"/>',
		volume: '<path class="f" d="M11 5 6.5 9H3v6h3.5L11 19z"/><path d="M15.5 8.6a4.8 4.8 0 0 1 0 6.8M18.6 5.6a9 9 0 0 1 0 12.8"/>',
		mute: '<path class="f" d="M11 5 6.5 9H3v6h3.5L11 19z"/><path d="M22 9.5l-5 5M17 9.5l5 5"/>',
		list: '<path d="M3 6h12M3 11h12M3 16h7"/><path class="f" d="M17.5 9.5 22 8.2v2.3l-3 .9v6.1a2.4 2.4 0 1 1-1.5-2.2z"/>',
		down: '<path d="M6 9l6 6 6-6"/>',
		up: '<path d="M18 15l-6-6-6 6"/>',
		close: '<path d="M6 6l12 12M18 6 6 18"/>',
		note: '<path d="M9 18V5l11-2v13"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="17.5" cy="16" r="2.5"/>'
	};

	function svg(name) {
		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + ICON[name] + '</svg>';
	}

	function button(cls, icon, label) {
		return h('button', { type: 'button', 'class': 'sona-btn sona-' + cls, 'aria-label': label, title: label, html: svg(icon) });
	}

	/** Mirrors W87_Sona_Frontend::matches() in PHP. */
	function matchRule(rule, url) {
		if (!rule) {
			return false;
		}
		if (rule.charAt(0) === '?') {
			return url.searchParams.has(rule.slice(1));
		}
		var path = url.pathname.replace(/\/+$/, '') || '/';
		if (rule.slice(-1) === '*') {
			return path.indexOf(rule.slice(0, -1)) === 0;
		}
		var r = rule.replace(/\/+$/, '');
		return path === r || path.indexOf(r + '/') === 0;
	}

	function closestEl(target, sel) {
		var el = target && target.nodeType === 1 ? target : target && target.parentElement;
		return el && el.closest ? el.closest(sel) : null;
	}

	function parseTracks(el) {
		try {
			var list = JSON.parse(el.getAttribute('data-sona-tracks') || '[]');
			return Array.isArray(list) ? list : [];
		} catch (e) {
			return [];
		}
	}

	/* ------------------------------------------------------------------
	 * Page triggers (track lists, buttons, "#sona-..." links).
	 * Bound in the host page and in every guest page.
	 * ---------------------------------------------------------------- */

	function bindTriggers(doc, api) {
		doc.addEventListener('click', function (e) {
			if (e.defaultPrevented || e.button !== 0) {
				return;
			}
			var item = closestEl(e.target, '[data-sona-tracks] [data-sona-index], [data-sona-tracks][data-sona-index]');
			if (item) {
				var holder = item.hasAttribute('data-sona-tracks') ? item : item.closest('[data-sona-tracks]');
				var tracks = parseTracks(holder);
				var index = parseInt(item.getAttribute('data-sona-index'), 10) || 0;
				if (tracks[index]) {
					e.preventDefault();
					if (api.isCurrent(tracks[index].id)) {
						api.toggle();
					} else {
						api.play(tracks, index);
					}
				}
				return;
			}
			var a = closestEl(e.target, 'a[href*="#sona-"], [data-sona-play]');
			if (!a) {
				return;
			}
			var ids = a.getAttribute('data-sona-play');
			var action = 'play';
			if (!ids) {
				var m = /#sona-(play|pause|toggle|next|prev|playlist)(?:-([\d,]+))?$/.exec(a.getAttribute('href') || '');
				if (!m) {
					return;
				}
				action = m[1];
				ids = m[2] || '';
			}
			e.preventDefault();
			if (ids) {
				api.play(ids.split(',').map(Number), 0);
			} else if (action === 'next') {
				api.next();
			} else if (action === 'prev') {
				api.prev();
			} else if (action === 'playlist') {
				api.open();
			} else if (action === 'pause') {
				api.pause();
			} else {
				api.toggle();
			}
		});
	}

	/** Mark track lists in a document with the current track and play state. */
	function syncDoc(doc, st) {
		if (!doc || !doc.querySelectorAll) {
			return;
		}
		var items = doc.querySelectorAll('[data-sona-tracks] [data-sona-id], .w87-sona-btn[data-sona-tracks]');
		[].forEach.call(items, function (el) {
			var id = parseInt(el.getAttribute('data-sona-id'), 10);
			if (!id) {
				var first = parseTracks(el)[0];
				id = first ? first.id : 0;
			}
			var current = !!st.id && id === st.id;
			el.classList.toggle('is-current', current);
			el.classList.toggle('is-playing', current && st.playing);
			if (el.hasAttribute('aria-pressed') || current) {
				el.setAttribute('aria-pressed', current && st.playing ? 'true' : 'false');
			}
		});
	}

	/* ------------------------------------------------------------------
	 * Guest mode: this page is loaded inside a Sona host frame.
	 * ---------------------------------------------------------------- */

	function findHost() {
		try {
			var fe = window.frameElement;
			if (fe && fe.classList && fe.classList.contains('w87-sona-frame')) {
				var api = window.parent.W87Sona;
				if (api && api.__host) {
					return api;
				}
			}
		} catch (e) { /* cross-origin parent: not ours */ }
		return null;
	}

	var host = CFG.preview ? null : findHost();
	if (host) {
		document.documentElement.classList.add('w87-sona-guest');
		var guest = {
			version: VERSION,
			guest: true,
			play: function (a, b) { return host.play(a, b); },
			toggle: function () { return host.toggle(); },
			pause: function () { return host.pause(); },
			next: function () { return host.next(); },
			prev: function () { return host.prev(); },
			open: function () { return host.open(); },
			isCurrent: function (id) { return host.isCurrent(id); },
			state: function () { return host.state(); }
		};
		window.W87Sona = guest;
		host.__attach(window);
		bindTriggers(document, guest);
		syncDoc(document, host.state());
		return;
	}

	/* ------------------------------------------------------------------
	 * Player
	 * ---------------------------------------------------------------- */

	function createPlayer(cfg, opts) {
		opts = opts || {};
		var preview = !!opts.preview;
		var P = cfg.player || {};
		var page = cfg.page || {};
		var listeners = [];
		var uid = 'sona' + Math.random().toString(36).slice(2, 8);

		var S = {
			queue: [],
			order: [],
			pos: -1,
			shuffle: false,
			repeat: 'off',
			collapsed: false,
			tempCollapsed: false,
			open: false,
			started: false,
			errors: 0
		};
		var pendingSeek = null;
		var seeking = false;
		var mounted = false;
		var inShell = false;
		var lastSave = 0;

		var audio = document.createElement('audio');
		audio.preload = 'none';
		audio.className = 'w87-sona-audio';
		audio.setAttribute('aria-hidden', 'true');
		var volumeOk = (function () {
			try {
				var v = audio.volume;
				audio.volume = 0.42;
				var ok = Math.abs(audio.volume - 0.42) < 0.01;
				audio.volume = v;
				return ok;
			} catch (e) {
				return false;
			}
		}());

		/* ---------- DOM ---------- */

		var root = h('section', { 'class': 'w87-sona', role: 'region', 'aria-label': t('player'), hidden: true });
		var live = h('div', { 'class': 'sona-sr', 'aria-live': 'polite' });

		function makeSeek(extra) {
			var wrap = h('div', { 'class': 'sona-seek ' + (extra || '') });
			var base = h('div', { 'class': 'sona-wave-base' });
			var fill = h('div', { 'class': 'sona-wave-fill' });
			var wave = h('div', { 'class': 'sona-wave', 'aria-hidden': 'true' }, [base, fill]);
			var line = h('div', { 'class': 'sona-line', 'aria-hidden': 'true' }, [h('div', { 'class': 'sona-line-fill' })]);
			var input = h('input', { type: 'range', 'class': 'sona-range', min: '0', max: '0', step: '1', value: '0', 'aria-label': t('seek') });
			wrap.appendChild(wave);
			wrap.appendChild(line);
			wrap.appendChild(input);
			return { el: wrap, input: input, base: base, fill: fill };
		}

		// Bar.
		var brand = h('div', { 'class': 'sona-brand' });
		var art = h('span', { 'class': 'sona-art', html: svg('note') });
		var title = h('span', { 'class': 'sona-title' });
		var artist = h('span', { 'class': 'sona-artist' });
		var nowBtn = h('button', { type: 'button', 'class': 'sona-now', 'aria-expanded': 'false', 'aria-controls': uid + '-drawer' }, [
			art,
			h('span', { 'class': 'sona-meta' }, [title, artist])
		]);

		var shuffleBtn = button('shuffle', 'shuffle', t('shuffle'));
		var prevBtn = button('prev', 'prev', t('prev'));
		var playBtn = button('play', 'play', t('play'));
		var nextBtn = button('next', 'next', t('next'));
		var repeatBtn = button('repeat', 'repeat', t('repeat'));
		shuffleBtn.setAttribute('aria-pressed', 'false');
		var hint = h('span', { 'class': 'sona-hint', text: t('tapResume') });
		var controls = h('div', { 'class': 'sona-controls' }, [shuffleBtn, prevBtn, playBtn, nextBtn, repeatBtn, hint]);

		var curEl = h('span', { 'class': 'sona-time sona-cur', text: '0:00' });
		var durEl = h('span', { 'class': 'sona-time sona-dur', text: '0:00' });
		var seek = makeSeek('sona-seek-bar');
		var timeline = h('div', { 'class': 'sona-timeline' }, [curEl, seek.el, durEl]);

		var muteBtn = button('mute', 'volume', t('mute'));
		var vol = h('input', { type: 'range', 'class': 'sona-range sona-vol-range', min: '0', max: '100', step: '1', value: '80', 'aria-label': t('volume') });
		var volWrap = h('div', { 'class': 'sona-volume' }, [muteBtn, h('div', { 'class': 'sona-vol' }, [h('div', { 'class': 'sona-line', 'aria-hidden': 'true' }, [h('div', { 'class': 'sona-line-fill' })]), vol])]);
		var listBtn = button('list', 'list', t('playlist'));
		listBtn.setAttribute('aria-expanded', 'false');
		listBtn.setAttribute('aria-controls', uid + '-drawer');
		var collapseBtn = button('collapse', 'down', t('collapse'));
		var extra = h('div', { 'class': 'sona-extra' }, [volWrap, listBtn, collapseBtn]);

		var bar = h('div', { 'class': 'sona-bar' }, [brand, nowBtn, controls, timeline, extra]);

		// Drawer: playlist on desktop; "now playing" sheet + playlist on small screens.
		var npArt = h('span', { 'class': 'sona-np-art', html: svg('note') });
		var npTitle = h('span', { 'class': 'sona-np-title' });
		var npArtist = h('span', { 'class': 'sona-np-artist' });
		var npSeek = makeSeek('sona-np-seek');
		var npCur = h('span', { 'class': 'sona-time', text: '0:00' });
		var npDur = h('span', { 'class': 'sona-time', text: '0:00' });
		var npShuffle = button('shuffle', 'shuffle', t('shuffle'));
		var npPrev = button('prev', 'prev', t('prev'));
		var npPlay = button('play', 'play', t('play'));
		var npNext = button('next', 'next', t('next'));
		var npRepeat = button('repeat', 'repeat', t('repeat'));
		npShuffle.setAttribute('aria-pressed', 'false');
		var np = h('div', { 'class': 'sona-np' }, [
			npArt,
			h('div', { 'class': 'sona-np-text' }, [npTitle, npArtist]),
			npSeek.el,
			h('div', { 'class': 'sona-np-times' }, [npCur, npDur]),
			h('div', { 'class': 'sona-np-controls' }, [npShuffle, npPrev, npPlay, npNext, npRepeat])
		]);
		var qCount = h('span', { 'class': 'sona-q-count' });
		var qClose = button('q-close', 'close', t('close'));
		var queueEl = h('ol', { 'class': 'sona-queue' });
		var drawer = h('div', { 'class': 'sona-drawer', id: uid + '-drawer', hidden: true }, [
			np,
			h('div', { 'class': 'sona-q-head' }, [h('span', { 'class': 'sona-q-title', text: t('upNext') }), qCount, qClose]),
			queueEl
		]);

		// Collapsed pill.
		var miniArt = h('span', { 'class': 'sona-mini-art', html: svg('note') });
		var miniPlay = button('play', 'play', t('play'));
		var miniExpand = button('expand', 'up', t('expand'));
		var mini = h('div', { 'class': 'sona-mini', hidden: true }, [miniArt, miniPlay, miniExpand]);

		root.appendChild(drawer);
		root.appendChild(bar);
		root.appendChild(mini);
		root.appendChild(live);
		root.appendChild(audio);

		var playBtns = [playBtn, npPlay, miniPlay];
		var shuffleBtns = [shuffleBtn, npShuffle];
		var repeatBtns = [repeatBtn, npRepeat];
		var seeks = [seek, npSeek];

		var spacer = null;
		if (preview) {
			root.classList.add('is-preview');
			opts.container.appendChild(root);
		} else {
			document.body.appendChild(root);
			spacer = h('div', { 'class': 'w87-sona-spacer', 'aria-hidden': 'true' });
			document.body.appendChild(spacer);
		}

		/* ---------- Appearance ---------- */

		function applyAppearance(a) {
			a = a || {};
			var ds = root.dataset;
			ds.theme = a.theme || 'signature';
			ds.layout = a.layout || 'floating';
			ds.seek = a.seekbar || 'wave';
			ds.font = a.font || 'jost';
			ds.bg = a.background || 'glass';
			ds.gradient = a.gradient ? '1' : '0';
			var st = root.style;
			st.setProperty('--sona-h', (parseInt(a.height, 10) || 80) + 'px');
			st.setProperty('--sona-alpha', String((parseInt(a.opacity, 10) || 94) / 100));
			st.setProperty('--sona-radius', (parseInt(a.radius, 10) || 0) + 'px');
			st.setProperty('--sona-glow', String((parseInt(a.glow, 10) || 0) / 100));
			['--sona-accent', '--sona-accent-2', '--sona-bg-rgb', '--sona-fg'].forEach(function (p) {
				st.removeProperty(p);
			});
			if (a.custom_colors) {
				if (a.accent) { st.setProperty('--sona-accent', a.accent); }
				if (a.accent2) { st.setProperty('--sona-accent-2', a.accent2); }
				if (hexToRgb(a.bg)) { st.setProperty('--sona-bg-rgb', hexToRgb(a.bg)); }
				if (a.fg) { st.setProperty('--sona-fg', a.fg); }
			}
			var flags = { artwork: a.show_artwork, shuffle: a.show_shuffle, repeat: a.show_repeat, time: a.show_time, volume: a.show_volume && volumeOk, playlist: a.show_playlist, collapse: a.show_collapse };
			Object.keys(flags).forEach(function (k) {
				root.classList.toggle('no-' + k, !flags[k]);
			});

			brand.innerHTML = '';
			brand.hidden = false;
			if (a.branding === 'none') {
				brand.hidden = true;
			} else if (a.branding === 'custom') {
				if (a.brand_logo_url) {
					brand.appendChild(h('img', { 'class': 'sona-logo sona-logo-custom', src: a.brand_logo_url, alt: a.brand_text || '' }));
				} else if (a.brand_text) {
					brand.appendChild(h('span', { 'class': 'sona-word', text: a.brand_text }));
				} else {
					brand.hidden = true;
				}
			} else {
				brand.appendChild(h('img', { 'class': 'sona-logo', src: cfg.logo || '', alt: 'W87', width: '240', height: '85' }));
				brand.appendChild(h('span', { 'class': 'sona-word', text: 'SONA' }));
			}
			if (mounted) {
				requestAnimationFrame(updateOffset);
			}
		}

		/* ---------- Queue ---------- */

		function cur() {
			return S.pos >= 0 && S.pos < S.order.length ? S.queue[S.order[S.pos]] || null : null;
		}

		function curIndex() {
			return S.pos >= 0 ? S.order[S.pos] : -1;
		}

		function shuffleArr(arr) {
			for (var i = arr.length - 1; i > 0; i--) {
				var j = Math.floor(Math.random() * (i + 1));
				var x = arr[i];
				arr[i] = arr[j];
				arr[j] = x;
			}
			return arr;
		}

		function makeOrder(keep) {
			var arr = [];
			for (var i = 0; i < S.queue.length; i++) {
				arr.push(i);
			}
			if (S.shuffle) {
				arr = shuffleArr(arr.filter(function (i) { return i !== keep; }));
				if (keep >= 0) {
					arr.unshift(keep);
				}
				S.order = arr;
				S.pos = 0;
			} else {
				S.order = arr;
				S.pos = keep >= 0 ? keep : 0;
			}
		}

		function renderQueue() {
			queueEl.innerHTML = '';
			S.queue.forEach(function (tr, i) {
				var thumb = tr.thumb || tr.art;
				var b = h('button', { type: 'button', 'class': 'sona-q-item', 'data-i': String(i) }, [
					h('span', { 'class': 'sona-q-num', text: String(i + 1) }),
					h('span', { 'class': 'sona-q-art', html: thumb ? '' : svg('note') }, thumb ? [h('img', { src: thumb, alt: '', loading: 'lazy', decoding: 'async' })] : null),
					h('span', { 'class': 'sona-q-text' }, [h('span', { 'class': 'sona-q-name', text: tr.title || t('untitled') }), h('span', { 'class': 'sona-q-by', text: tr.artist || '' })]),
					h('span', { 'class': 'sona-q-eq', 'aria-hidden': 'true', html: '<i></i><i></i><i></i>' }),
					h('span', { 'class': 'sona-q-dur', text: tr.duration ? fmt(tr.duration) : '' })
				]);
				queueEl.appendChild(h('li', null, [b]));
			});
			qCount.textContent = S.queue.length === 1 ? t('oneTrack') : sprintf(t('tracks'), S.queue.length);
			markQueue();
		}

		function markQueue() {
			var ci = curIndex();
			[].forEach.call(queueEl.querySelectorAll('.sona-q-item'), function (b) {
				var on = parseInt(b.getAttribute('data-i'), 10) === ci;
				b.classList.toggle('is-current', on);
				if (on) {
					b.setAttribute('aria-current', 'true');
				} else {
					b.removeAttribute('aria-current');
				}
			});
		}

		/* ---------- Track display ---------- */

		function setArt(el, src) {
			el.innerHTML = '';
			if (src) {
				el.appendChild(h('img', { src: src, alt: '', decoding: 'async' }));
			} else {
				el.innerHTML = svg('note');
			}
		}

		function buildWave(seedId) {
			var r = rng(parseInt(seedId, 10) || 7);
			var n = 64;
			var prev = 0.5;
			seeks.forEach(function (s) {
				s.base.innerHTML = '';
				s.fill.innerHTML = '';
			});
			for (var i = 0; i < n; i++) {
				var env = 0.5 + 0.5 * Math.sin((i / (n - 1)) * Math.PI);
				var v = Math.max(0.16, Math.min(1, (prev * 0.4 + r() * 0.8) * (0.45 + env * 0.6)));
				prev = v;
				var pct = Math.round(v * 100) + '%';
				seeks.forEach(function (s) {
					var a = document.createElement('i');
					var b = document.createElement('i');
					a.style.height = pct;
					b.style.height = pct;
					b.style.backgroundPosition = ((i / (n - 1)) * 100).toFixed(2) + '% 0';
					s.base.appendChild(a);
					s.fill.appendChild(b);
				});
			}
		}

		function showTrack(tr) {
			var name = tr ? tr.title || t('untitled') : '';
			var by = tr ? tr.artist || '' : '';
			title.textContent = name;
			artist.textContent = by;
			npTitle.textContent = name;
			npArtist.textContent = by;
			var src = tr ? tr.art || tr.thumb || '' : '';
			setArt(art, tr ? tr.thumb || tr.art || '' : '');
			setArt(npArt, src);
			setArt(miniArt, tr ? tr.thumb || tr.art || '' : '');
			nowBtn.setAttribute('aria-label', tr ? sprintf(t('nowPlaying'), by ? sprintf(t('by'), name, by) : name) + '. ' + t('playlist') : t('playlist'));
			buildWave(tr ? tr.id : 7);
			root.classList.toggle('has-art', !!src);
			markQueue();
			updateTime();
		}

		function mediaSession(tr) {
			if (preview || !tr || !('mediaSession' in navigator) || typeof window.MediaMetadata !== 'function') {
				return;
			}
			try {
				navigator.mediaSession.metadata = new window.MediaMetadata({
					title: tr.title || '',
					artist: tr.artist || '',
					album: tr.album || '',
					artwork: tr.art ? [{ src: tr.art }] : []
				});
			} catch (e) { /* ignore */ }
		}

		/* ---------- Transport ---------- */

		function loadCurrent(autoplay, startAt) {
			var tr = cur();
			if (!tr) {
				return;
			}
			pendingSeek = startAt > 0 ? startAt : null;
			root.classList.remove('has-error');
			audio.src = tr.src;
			showTrack(tr);
			mediaSession(tr);
			emit();
			if (autoplay) {
				play();
			}
		}

		function play() {
			if (!cur()) {
				if (!S.queue.length) {
					return;
				}
				S.pos = 0;
				loadCurrent(false);
			}
			mount();
			S.started = true;
			if (audio.preload !== 'auto') {
				audio.preload = 'auto';
			}
			var p;
			try {
				p = audio.play();
			} catch (e) {
				p = null;
			}
			if (p && typeof p.then === 'function') {
				p.then(function () {
					root.classList.remove('needs-tap');
				}, function (err) {
					if (err && err.name === 'NotAllowedError') {
						root.classList.add('needs-tap');
						say(t('tapResume'));
					}
					updatePlayState();
				});
			}
			save(true);
		}

		function pause() {
			audio.pause();
		}

		function toggle() {
			if (!cur() && !S.queue.length) {
				return;
			}
			if (audio.paused || audio.ended) {
				play();
			} else {
				pause();
			}
		}

		function next(auto) {
			if (!S.queue.length) {
				return;
			}
			var keepPlaying = auto === true || !audio.paused;
			if (S.pos < S.order.length - 1) {
				S.pos++;
			} else if (S.repeat === 'all' || auto !== true) {
				if (S.shuffle) {
					makeOrder(-1);
				}
				S.pos = 0;
			} else {
				// End of the list.
				audio.pause();
				try {
					audio.currentTime = 0;
				} catch (e) { /* not loaded */ }
				save(true);
				return;
			}
			loadCurrent(keepPlaying);
			if (keepPlaying) {
				announceTrack();
			}
		}

		function prev() {
			if (!S.queue.length) {
				return;
			}
			var keepPlaying = !audio.paused;
			if (getTime() > 3) {
				seekTo(0);
				return;
			}
			if (S.pos > 0) {
				S.pos--;
			} else if (S.repeat === 'all') {
				S.pos = S.order.length - 1;
			} else {
				seekTo(0);
				return;
			}
			loadCurrent(keepPlaying);
			if (keepPlaying) {
				announceTrack();
			}
		}

		function playIndex(i) {
			if (!S.queue[i]) {
				return;
			}
			var at = S.order.indexOf(i);
			if (S.shuffle) {
				makeOrder(i);
			} else {
				S.pos = at;
			}
			loadCurrent(true);
			announceTrack();
		}

		function setQueue(tracks, index) {
			S.queue = tracks.slice();
			makeOrder(Math.max(0, Math.min(index || 0, tracks.length - 1)));
			renderQueue();
			loadCurrent(true);
			announceTrack();
		}

		function sameQueue(tracks) {
			if (tracks.length !== S.queue.length) {
				return false;
			}
			for (var i = 0; i < tracks.length; i++) {
				if (!S.queue[i] || S.queue[i].id !== tracks[i].id) {
					return false;
				}
			}
			return true;
		}

		function playTracks(list, index) {
			index = index || 0;
			if (sameQueue(list)) {
				playIndex(index);
				return;
			}
			setQueue(list, index);
		}

		function getTime() {
			return pendingSeek !== null ? pendingSeek : audio.currentTime || 0;
		}

		function getDur() {
			var d = audio.duration;
			if (isFinite(d) && d > 0) {
				return d;
			}
			var tr = cur();
			return tr && tr.duration ? tr.duration : 0;
		}

		function seekTo(sec) {
			sec = Math.max(0, Math.min(sec, getDur() || sec));
			if (audio.readyState >= 1) {
				try {
					audio.currentTime = sec;
					pendingSeek = null;
				} catch (e) {
					pendingSeek = sec;
				}
			} else {
				pendingSeek = sec;
			}
			updateTime();
			save(true);
		}

		function toggleShuffle() {
			S.shuffle = !S.shuffle;
			makeOrder(curIndex());
			updateModes();
			save(true);
		}

		function cycleRepeat() {
			S.repeat = S.repeat === 'off' ? 'all' : S.repeat === 'all' ? 'one' : 'off';
			updateModes();
			save(true);
		}

		/* ---------- UI state ---------- */

		function updatePlayState() {
			var playing = !audio.paused && !audio.ended;
			root.classList.toggle('is-playing', playing);
			playBtns.forEach(function (b) {
				b.innerHTML = svg(playing ? 'pause' : 'play');
				b.setAttribute('aria-label', playing ? t('pause') : t('play'));
				b.title = playing ? t('pause') : t('play');
			});
			if (!preview && 'mediaSession' in navigator) {
				try {
					navigator.mediaSession.playbackState = playing ? 'playing' : 'paused';
				} catch (e) { /* ignore */ }
			}
			emit();
		}

		function updateModes() {
			shuffleBtns.forEach(function (b) {
				b.setAttribute('aria-pressed', S.shuffle ? 'true' : 'false');
				b.classList.toggle('is-on', S.shuffle);
			});
			var label = S.repeat === 'all' ? t('repeatAll') : S.repeat === 'one' ? t('repeatOne') : t('repeat');
			repeatBtns.forEach(function (b) {
				b.innerHTML = svg(S.repeat === 'one' ? 'repeatOne' : 'repeat');
				b.classList.toggle('is-on', S.repeat !== 'off');
				b.setAttribute('aria-label', label);
				b.title = label;
			});
		}

		function updateTime() {
			var now = getTime();
			var dur = getDur();
			var p = dur ? Math.min(1, now / dur) : 0;
			var c = fmt(now);
			var d = fmt(dur);
			curEl.textContent = c;
			durEl.textContent = d;
			npCur.textContent = c;
			npDur.textContent = d;
			root.style.setProperty('--p', p.toFixed(4));
			seeks.forEach(function (s) {
				s.el.style.setProperty('--p', p.toFixed(4));
				if (!seeking) {
					s.input.max = String(Math.max(1, Math.floor(dur)));
					s.input.value = String(Math.floor(now));
				}
				s.input.setAttribute('aria-valuetext', sprintf(t('of'), c, d));
			});
		}

		function updateVolume() {
			var v = audio.muted ? 0 : Math.round(audio.volume * 100);
			vol.value = String(v);
			volWrap.style.setProperty('--p', String(v / 100));
			var muted = audio.muted || audio.volume === 0;
			muteBtn.innerHTML = svg(muted ? 'mute' : 'volume');
			muteBtn.setAttribute('aria-label', muted ? t('unmute') : t('mute'));
			muteBtn.title = muted ? t('unmute') : t('mute');
		}

		function say(msg) {
			live.textContent = '';
			setTimeout(function () {
				live.textContent = msg;
			}, 60);
		}

		function announceTrack() {
			var tr = cur();
			if (tr) {
				say(sprintf(t('nowPlaying'), tr.artist ? sprintf(t('by'), tr.title, tr.artist) : tr.title));
			}
		}

		function setOpen(v) {
			v = !!v && mounted;
			if (S.open === v) {
				return;
			}
			S.open = v;
			drawer.hidden = !v;
			root.classList.toggle('is-open', v);
			nowBtn.setAttribute('aria-expanded', v ? 'true' : 'false');
			listBtn.setAttribute('aria-expanded', v ? 'true' : 'false');
			if (v) {
				var on = queueEl.querySelector('.is-current');
				if (on && on.scrollIntoView) {
					on.scrollIntoView({ block: 'nearest' });
				}
			}
		}

		function setCollapsed(v, temp) {
			v = !!v;
			if (!temp) {
				S.tempCollapsed = false;
			}
			if (S.collapsed === v) {
				return;
			}
			S.collapsed = v;
			if (temp) {
				S.tempCollapsed = v;
			}
			if (v) {
				setOpen(false);
			}
			root.classList.toggle('is-collapsed', v);
			mini.hidden = !v;
			updateOffset();
			if (!temp) {
				save(true);
			}
		}

		function mount() {
			if (mounted) {
				return;
			}
			mounted = true;
			root.hidden = false;
			if (!preview) {
				document.documentElement.classList.add('w87-sona-has-bar');
			}
			requestAnimationFrame(updateOffset);
		}

		function updateOffset() {
			if (preview) {
				return;
			}
			var px = 0;
			if (mounted && !S.collapsed) {
				var r = bar.getBoundingClientRect();
				px = Math.max(0, Math.round(window.innerHeight - r.top));
			}
			document.documentElement.style.setProperty('--w87-sona-offset', px + 'px');
		}

		/* ---------- Persistence ---------- */

		function snapshot() {
			return {
				v: 1,
				queue: S.queue,
				order: S.order,
				pos: S.pos,
				shuffle: S.shuffle,
				repeat: S.repeat,
				collapsed: S.collapsed && !S.tempCollapsed,
				started: S.started,
				time: getTime(),
				playing: !audio.paused && !audio.ended,
				at: Date.now()
			};
		}

		function save(force) {
			if (preview || !P.remember || !S.queue.length) {
				return;
			}
			var now = Date.now();
			if (!force && now - lastSave < 2000) {
				return;
			}
			lastSave = now;
			store.set('sessionStorage', STORE, snapshot());
		}

		function restore() {
			var saved = preview || !P.remember ? null : store.get('sessionStorage', STORE);
			if (saved && saved.started && Array.isArray(saved.queue) && saved.queue.length) {
				S.queue = saved.queue;
				S.shuffle = !!saved.shuffle;
				S.repeat = saved.repeat === 'all' || saved.repeat === 'one' ? saved.repeat : 'off';
				if (Array.isArray(saved.order) && saved.order.length === saved.queue.length) {
					S.order = saved.order;
					S.pos = Math.max(0, Math.min(saved.pos || 0, saved.order.length - 1));
				} else {
					makeOrder(0);
				}
				S.started = true;
				S.collapsed = !!saved.collapsed;
				return saved;
			}
			if (cfg.tracks && cfg.tracks.length) {
				S.queue = cfg.tracks.slice();
				makeOrder(0);
				S.collapsed = !!P.startCollapsed;
			}
			return null;
		}

		/* ---------- Events ---------- */

		function emit() {
			var st = api.state();
			listeners.forEach(function (fn) {
				try {
					fn(st);
				} catch (e) { /* listener error */ }
			});
		}

		playBtns.forEach(function (b) { b.addEventListener('click', toggle); });
		[prevBtn, npPrev].forEach(function (b) { b.addEventListener('click', function () { prev(); }); });
		[nextBtn, npNext].forEach(function (b) { b.addEventListener('click', function () { next(false); }); });
		shuffleBtns.forEach(function (b) { b.addEventListener('click', toggleShuffle); });
		repeatBtns.forEach(function (b) { b.addEventListener('click', cycleRepeat); });
		nowBtn.addEventListener('click', function () { setOpen(!S.open); });
		listBtn.addEventListener('click', function () { setOpen(!S.open); });
		qClose.addEventListener('click', function () {
			setOpen(false);
			listBtn.focus();
		});
		collapseBtn.addEventListener('click', function () {
			setCollapsed(true);
			miniExpand.focus();
		});
		miniExpand.addEventListener('click', function () {
			setCollapsed(false);
			collapseBtn.focus();
		});
		queueEl.addEventListener('click', function (e) {
			var b = closestEl(e.target, '.sona-q-item');
			if (!b) {
				return;
			}
			var i = parseInt(b.getAttribute('data-i'), 10);
			if (i === curIndex()) {
				toggle();
			} else {
				playIndex(i);
			}
		});
		root.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && S.open) {
				setOpen(false);
				(window.matchMedia && window.matchMedia('(max-width: 719px)').matches ? nowBtn : listBtn).focus();
			}
		});

		seeks.forEach(function (s) {
			s.input.addEventListener('input', function () {
				seeking = true;
				var v = parseFloat(s.input.value) || 0;
				var dur = getDur();
				seeks.forEach(function (o) {
					o.el.style.setProperty('--p', dur ? String(v / dur) : '0');
				});
				curEl.textContent = fmt(v);
				npCur.textContent = fmt(v);
			});
			s.input.addEventListener('change', function () {
				seeking = false;
				seekTo(parseFloat(s.input.value) || 0);
			});
			s.input.addEventListener('keydown', function (e) {
				var step = { ArrowRight: 5, ArrowUp: 5, ArrowLeft: -5, ArrowDown: -5, PageUp: 30, PageDown: -30 }[e.key];
				if (step) {
					e.preventDefault();
					seekTo(getTime() + step);
				} else if (e.key === 'Home') {
					e.preventDefault();
					seekTo(0);
				} else if (e.key === 'End') {
					e.preventDefault();
					seekTo(Math.max(0, getDur() - 1));
				}
			});
		});

		vol.addEventListener('input', function () {
			var v = (parseInt(vol.value, 10) || 0) / 100;
			audio.volume = v;
			audio.muted = v === 0;
		});
		muteBtn.addEventListener('click', function () {
			if (audio.muted || audio.volume === 0) {
				audio.muted = false;
				if (audio.volume === 0) {
					audio.volume = 0.6;
				}
			} else {
				audio.muted = true;
			}
		});

		audio.addEventListener('play', updatePlayState);
		audio.addEventListener('pause', function () {
			updatePlayState();
			save(true);
		});
		audio.addEventListener('playing', function () {
			S.errors = 0;
			root.classList.remove('is-buffering', 'needs-tap', 'has-error');
		});
		audio.addEventListener('waiting', function () { root.classList.add('is-buffering'); });
		audio.addEventListener('canplay', function () { root.classList.remove('is-buffering'); });
		audio.addEventListener('loadedmetadata', function () {
			if (pendingSeek !== null) {
				var s = pendingSeek;
				pendingSeek = null;
				try {
					audio.currentTime = Math.min(s, Math.max(0, (audio.duration || s) - 0.5));
				} catch (e) { /* ignore */ }
			}
			updateTime();
		});
		audio.addEventListener('durationchange', updateTime);
		audio.addEventListener('timeupdate', function () {
			if (!seeking) {
				updateTime();
			}
			save(false);
		});
		audio.addEventListener('volumechange', function () {
			updateVolume();
			if (!preview) {
				store.set('localStorage', VOL, { v: audio.volume, m: audio.muted });
			}
		});
		audio.addEventListener('ended', function () {
			if (S.repeat === 'one') {
				audio.currentTime = 0;
				play();
			} else if (P.autoplayNext !== false && !(cur() && cur().stop)) {
				// A playlist with autoplay off marks its tracks "stop".
				next(true);
			} else {
				updatePlayState();
			}
		});
		audio.addEventListener('error', function () {
			if (!audio.getAttribute('src')) {
				return;
			}
			root.classList.add('has-error');
			root.classList.remove('is-buffering');
			artist.textContent = t('error');
			say(t('error'));
			S.errors++;
			if (S.errors < S.queue.length && P.autoplayNext !== false && S.started) {
				setTimeout(function () { next(true); }, 1200);
			}
		});

		if (!preview) {
			if ('mediaSession' in navigator) {
				var ms = navigator.mediaSession;
				var set = function (action, fn) {
					try {
						ms.setActionHandler(action, fn);
					} catch (e) { /* unsupported action */ }
				};
				set('play', play);
				set('pause', pause);
				set('previoustrack', prev);
				set('nexttrack', function () { next(false); });
				set('seekto', function (d) { if (d && typeof d.seekTime === 'number') { seekTo(d.seekTime); } });
				set('seekbackward', function (d) { seekTo(getTime() - ((d && d.seekOffset) || 10)); });
				set('seekforward', function (d) { seekTo(getTime() + ((d && d.seekOffset) || 10)); });
			}
			window.addEventListener('pagehide', function () { save(true); });
			document.addEventListener('visibilitychange', function () {
				if (document.visibilityState === 'hidden') {
					save(true);
				}
			});
			window.addEventListener('resize', updateOffset);
			if (window.ResizeObserver) {
				new window.ResizeObserver(function () { updateOffset(); }).observe(bar);
			}
		}

		/* ---------- Public handle ---------- */

		var api = {
			root: root,
			audio: audio,
			play: play,
			pause: pause,
			toggle: toggle,
			next: function () { next(false); },
			prev: prev,
			playTracks: playTracks,
			open: function () {
				mount();
				setCollapsed(false);
				setOpen(true);
			},
			setOpen: setOpen,
			setCollapsed: setCollapsed,
			applyAppearance: applyAppearance,
			hasSession: function () { return S.started && S.queue.length > 0; },
			isCurrent: function (id) {
				var tr = cur();
				return !!tr && tr.id === id;
			},
			state: function () {
				var tr = cur();
				return { id: tr ? tr.id : 0, playing: !audio.paused && !audio.ended, track: tr, time: getTime(), started: S.started };
			},
			onState: function (fn) { listeners.push(fn); },
			save: save,
			setShell: function (on) {
				inShell = on;
				root.classList.toggle('in-shell', on);
				if (spacer) {
					spacer.hidden = on;
				}
				updateOffset();
			},
			pageInfo: function (info) {
				if (!info) {
					return;
				}
				if (info.visible === false && !S.collapsed) {
					setCollapsed(true, true);
				} else if (info.visible !== false && S.tempCollapsed) {
					setCollapsed(false, true);
					S.tempCollapsed = false;
				}
			},
			updateOffset: updateOffset
		};

		/* ---------- Boot ---------- */

		applyAppearance(cfg.appearance);
		var vs = preview ? null : store.get('localStorage', VOL);
		if (vs && typeof vs.v === 'number') {
			audio.volume = Math.max(0, Math.min(1, vs.v));
			audio.muted = !!vs.m;
		} else {
			audio.volume = 0.8;
		}
		updateVolume();

		var saved = restore();
		renderQueue();
		updateModes();
		if (S.queue.length) {
			var startAt = saved ? saved.time || 0 : 0;
			pendingSeek = startAt > 0 ? startAt : null;
			var tr = cur();
			if (tr) {
				audio.src = tr.src;
				showTrack(tr);
				mediaSession(tr);
			}
			updatePlayState();
		}
		root.classList.toggle('is-collapsed', S.collapsed);
		mini.hidden = !S.collapsed;

		var show = preview || (!page.excluded && (api.hasSession() || (page.visible !== false && S.queue.length > 0)));
		if (show) {
			mount();
		}
		if (preview && S.collapsed) {
			setCollapsed(false);
		}

		if (!preview && saved) {
			if (page.excluded) {
				// Checkout, account pages and the like: never resume into them.
				saved.playing = false;
				store.set('sessionStorage', STORE, assign(snapshot(), { playing: false }));
			} else if (saved.playing && P.resume && Date.now() - (saved.at || 0) < RESUME_WINDOW) {
				play();
			}
		}
		updateTime();
		return api;
	}

	/* ------------------------------------------------------------------
	 * Seamless navigation ("shell")
	 * ---------------------------------------------------------------- */

	function createShell(cfg, player) {
		var nav = cfg.nav || {};
		var rules = Array.isArray(nav.exclude) ? nav.exclude : [];
		var active = false;
		var frame = null;
		var loader = null;
		var pending = null;
		var loadTimer = 0;

		function excluded(url) {
			for (var i = 0; i < rules.length; i++) {
				if (matchRule(rules[i], url)) {
					return true;
				}
			}
			return false;
		}

		function wanted() {
			return !!nav.seamless && player.hasSession();
		}

		function breakOut(href, replace) {
			player.save(true);
			if (replace) {
				window.location.replace(href);
			} else {
				window.location.href = href;
			}
		}

		function onClick(e, doc, win, inFrame) {
			if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
				return;
			}
			var a = closestEl(e.target, 'a[href], area[href]');
			if (!a || a.hasAttribute('download')) {
				return;
			}
			var target = (a.getAttribute('target') || '').toLowerCase();
			if (target && target !== '_self') {
				return;
			}
			if (a.closest('[data-sona-nav="off"], .sona-no-nav')) {
				return;
			}
			var raw = (a.getAttribute('href') || '').trim();
			if (!raw || raw.charAt(0) === '#' || /^(javascript|mailto|tel|sms|data|blob|ftp):/i.test(raw)) {
				return;
			}
			var url;
			try {
				url = new URL(a.href, doc.baseURI);
			} catch (x) {
				return;
			}
			if (!/^https?:$/.test(url.protocol)) {
				return;
			}
			if (url.origin !== window.location.origin) {
				if (!inFrame && !(wanted() && nav.external === 'new')) {
					return;
				}
				e.preventDefault();
				if (nav.external === 'new') {
					window.open(url.href, '_blank', 'noopener');
				} else {
					breakOut(url.href);
				}
				return;
			}
			var here = win.location;
			if (url.pathname === here.pathname && url.search === here.search && url.hash) {
				return; // In-page anchor.
			}
			if (excluded(url)) {
				if (inFrame) {
					e.preventDefault();
					breakOut(url.href);
				}
				return;
			}
			if (!inFrame && !wanted()) {
				return;
			}
			e.preventDefault();
			go(url.href, { push: true });
		}

		function loading(on) {
			if (!loader) {
				return;
			}
			clearTimeout(loadTimer);
			loader.classList.toggle('is-on', on);
			if (on) {
				loadTimer = setTimeout(function () { loader.classList.remove('is-on'); }, 15000);
			}
		}

		function activate() {
			active = true;
			try {
				history.replaceState(assign({}, history.state, { sona: 1, url: location.href, scroll: window.scrollY }), '', location.href);
			} catch (x) { /* ignore */ }
			document.documentElement.classList.add('w87-sona-shell');

			// Silence the page we are leaving; it stays in memory behind the frame.
			[].forEach.call(document.querySelectorAll('video, audio'), function (m) {
				if (m !== player.audio) {
					try {
						m.pause();
					} catch (x) { /* ignore */ }
				}
			});
			[].forEach.call(document.querySelectorAll('iframe'), function (f) {
				try {
					f.src = 'about:blank';
				} catch (x) { /* ignore */ }
			});

			frame = h('iframe', {
				'class': 'w87-sona-frame',
				title: t('siteContent'),
				allow: 'autoplay; fullscreen; picture-in-picture; encrypted-media; clipboard-write'
			});
			frame.addEventListener('load', onLoad);
			loader = h('div', { 'class': 'w87-sona-loader', 'aria-hidden': 'true' });
			document.body.appendChild(frame);
			document.body.appendChild(loader);
			if ('scrollRestoration' in history) {
				history.scrollRestoration = 'manual';
			}
			player.setShell(true);
		}

		function go(href, o) {
			o = o || {};
			if (!active) {
				activate();
			} else if (o.push) {
				try {
					history.replaceState(assign({}, history.state, { sona: 1, scroll: frame.contentWindow.scrollY }), '');
				} catch (x) { /* ignore */ }
			}
			if (o.push) {
				history.pushState({ sona: 1, url: href, scroll: 0 }, '', href);
			}
			pending = { url: href, scroll: o.scroll || 0 };
			loading(true);
			player.setOpen(false);
			try {
				frame.contentWindow.location.replace(href);
			} catch (x) {
				frame.src = href;
			}
		}

		function onLoad() {
			var w = frame.contentWindow;
			var d;
			var href;
			try {
				d = frame.contentDocument;
				href = w.location.href;
			} catch (x) {
				// The page refused the frame or redirected off-site: load it normally.
				breakOut(pending ? pending.url : location.href, true);
				return;
			}
			if (!d || !href || href === 'about:blank') {
				return;
			}
			var url;
			try {
				url = new URL(href);
			} catch (x) {
				return;
			}
			if (url.origin !== location.origin || excluded(url) || d.querySelector('meta[name="w87-sona"][content~="no-shell"]')) {
				breakOut(href, true);
				return;
			}
			document.title = d.title || document.title;
			try {
				history.replaceState(assign({}, history.state, { sona: 1, url: href }), '', href);
			} catch (x) { /* ignore */ }
			attach(w);
			var p = pending;
			pending = null;
			loading(false);
			if (p && p.scroll) {
				w.scrollTo(0, p.scroll);
				setTimeout(function () {
					try {
						w.scrollTo(0, p.scroll);
					} catch (x) { /* ignore */ }
				}, 120);
			}
			if (p) {
				try {
					frame.focus();
				} catch (x) { /* ignore */ }
			}
			var gc = w.W87SonaConfig;
			player.pageInfo(gc && gc.page ? gc.page : null);
			syncDoc(d, player.state());
		}

		function attach(w) {
			var d;
			try {
				d = w.document;
			} catch (x) {
				return;
			}
			if (!d || d.__w87sona) {
				return;
			}
			d.__w87sona = true;
			d.addEventListener('click', function (e) { onClick(e, d, w, true); });
			d.addEventListener('pointerdown', function () { player.setOpen(false); }, true);
			d.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') {
					player.setOpen(false);
				}
			});
		}

		window.addEventListener('popstate', function (e) {
			if (!active) {
				return;
			}
			var s = e.state;
			if (s && s.sona && s.url) {
				go(s.url, { push: false, scroll: s.scroll || 0 });
			}
		});
		document.addEventListener('click', function (e) { onClick(e, document, window, false); });
		document.addEventListener('pointerdown', function (e) {
			if (!closestEl(e.target, '.w87-sona')) {
				player.setOpen(false);
			}
		}, true);

		player.onState(function (st) {
			if (frame) {
				try {
					syncDoc(frame.contentDocument, st);
				} catch (x) { /* ignore */ }
			}
		});

		return {
			go: function (href) { go(href, { push: true }); },
			attach: attach,
			isActive: function () { return active; }
		};
	}

	/* ------------------------------------------------------------------
	 * Boot
	 * ---------------------------------------------------------------- */

	var player = null;
	var shell = null;

	function fetchTracks(ids) {
		if (!CFG.rest || !window.fetch) {
			return Promise.resolve([]);
		}
		return window.fetch(CFG.rest + (CFG.rest.indexOf('?') > -1 ? '&' : '?') + 'ids=' + ids.join(','), { credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.json() : []; })
			.catch(function () { return []; });
	}

	function ensurePlayer() {
		if (!player) {
			player = createPlayer(CFG, {});
			player.onState(function (st) { syncDoc(document, st); });
			if (CFG.nav && CFG.nav.seamless && window.top === window) {
				shell = createShell(CFG, player);
			}
		}
		return player;
	}

	var API = {
		version: VERSION,
		__host: !CFG.preview,
		play: function (list, index) {
			if (!list) {
				ensurePlayer().play();
				return;
			}
			list = [].concat(list);
			if (!list.length) {
				return;
			}
			if (typeof list[0] === 'number') {
				// Respect the browser's user-gesture window: start what we can now.
				fetchTracks(list).then(function (tracks) {
					if (tracks.length) {
						ensurePlayer().playTracks(tracks, index || 0);
					}
				});
				return;
			}
			// Lists can come from a guest page; copy them so they outlive that page.
			try {
				list = JSON.parse(JSON.stringify(list));
			} catch (e) {
				return;
			}
			ensurePlayer().playTracks(list, index || 0);
		},
		toggle: function () { ensurePlayer().toggle(); },
		pause: function () { if (player) { player.pause(); } },
		next: function () { ensurePlayer().next(); },
		prev: function () { ensurePlayer().prev(); },
		open: function () { ensurePlayer().open(); },
		isCurrent: function (id) { return !!player && player.isCurrent(id); },
		state: function () { return player ? player.state() : { id: 0, playing: false }; },
		navigate: function (url) {
			if (shell) {
				shell.go(url);
			} else {
				window.location.href = url;
			}
		},
		__attach: function (w) {
			if (shell) {
				shell.attach(w);
			}
		},
		/**
		 * Admin live preview: mounts a fully working player inside `container`.
		 */
		preview: function (container, cfg) {
			var c = assign({}, CFG, cfg || {});
			return createPlayer(c, { preview: true, container: container });
		}
	};
	window.W87Sona = API;

	if (CFG.preview) {
		return;
	}

	function boot() {
		if (!document.body) {
			return;
		}
		ensurePlayer();
		bindTriggers(document, API);
		syncDoc(document, player.state());
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
}(window, document));
