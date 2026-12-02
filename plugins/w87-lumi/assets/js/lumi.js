/*!
 * W87 Lumi v1.0.1 - visual media engine for WordPress
 * (c) Wolf 1987 - GPL-2.0-or-later
 */
(function (window, document) {
	'use strict';

	if (window.W87Lumi) {
		return;
	}

	var cfg = window.w87LumiConfig || {};
	var t = cfg.i18n || {};
	var studioCfg = cfg.studio || {};
	var minimalCfg = cfg.minimal || {};
	var mqReduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

	function reduceMotion() {
		return !!(mqReduce && mqReduce.matches);
	}

	/* ------------------------------------------------------------------
	 * Media detection (allow-listed providers only)
	 * ---------------------------------------------------------------- */

	var RE_IMG = /\.(avif|webp|jpe?g|jfif|jpe|png|gif|bmp|tiff?|svg)(?:[?#].*)?$/i;
	var RE_VID = /\.(mp4|m4v|webm|ogv|ogg|mov)(?:[?#].*)?$/i;
	var RE_YT = /^https?:\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|v\/)|youtube-nocookie\.com\/embed\/|youtu\.be\/)([\w-]{11})/i;
	var RE_VM = /^https?:\/\/(?:www\.|player\.)?vimeo\.com\/(?:video\/)?(\d{4,12})/i;
	var RE_REL = /^(?:iLightbox|prettyPhoto)(?:\[([^\]]*)\])?/;
	var TYPES = { image: 1, video: 1, youtube: 1, vimeo: 1 };

	var OWN = 'a[data-lumi]:not([data-lumi="off"]),[data-lumi]:not([data-lumi="off"]),a.wsl,[data-wsl]:not([data-wsl="off"])';
	var EXCLUDE = '.lumi-off,[data-lumi="off"],.no-lightbox,.fusion-no-lightbox,[data-wsl="off"]';
	var CORE_GALLERY = '.wp-block-gallery,.gallery,.blocks-gallery-grid,.tiled-gallery';
	var GROUP_SCOPE = '[data-lumi-gallery],[data-wsl-gallery],' + CORE_GALLERY + ',.woocommerce-product-gallery,.lumi-grid';

	function safeJoin(list) {
		return (list || []).filter(function (s) {
			try {
				document.createDocumentFragment().querySelector(s);
				return true;
			} catch (e) {
				return false;
			}
		}).join(',');
	}

	var extraSel = safeJoin(cfg.selectors);
	var excludeSel = EXCLUDE + (safeJoin(cfg.exclude) ? ',' + safeJoin(cfg.exclude) : '');
	var explicitSel = OWN + (extraSel ? ',' + extraSel : '');

	function absUrl(u) {
		try {
			return new URL(u, window.location.href).href;
		} catch (e) {
			return '';
		}
	}

	function safeUrl(u) {
		if (!u || typeof u !== 'string' || !u.trim()) {
			return ''; // An empty value must not resolve to the current page URL.
		}
		var a = absUrl(u.trim());
		return /^https?:\/\//i.test(a) ? a : '';
	}

	function detectType(src) {
		if (RE_YT.test(src)) {
			return 'youtube';
		}
		if (RE_VM.test(src)) {
			return 'vimeo';
		}
		var path = src.split(/[?#]/)[0];
		if (RE_IMG.test(path)) {
			return 'image';
		}
		if (RE_VID.test(path)) {
			return 'video';
		}
		return '';
	}

	function plain(str) {
		if (!str) {
			return '';
		}
		var d = document.createElement('div');
		d.innerHTML = String(str);
		return (d.textContent || '').replace(/\s+/g, ' ').trim();
	}

	function fmt(str) {
		var args = Array.prototype.slice.call(arguments, 1);
		return String(str || '').replace(/%(\d)\$s/g, function (m, n) {
			return args[n - 1] !== undefined ? args[n - 1] : '';
		});
	}

	function pad(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function duration(sec) {
		if (!isFinite(sec) || sec <= 0) {
			return '';
		}
		sec = Math.round(sec);
		var h = Math.floor(sec / 3600);
		var m = Math.floor((sec % 3600) / 60);
		var s = sec % 60;
		return (h ? h + ':' + pad(m) : pad(m)) + ':' + pad(s);
	}

	function el(tag, cls, attrs) {
		var n = document.createElement(tag);
		if (cls) {
			n.className = cls;
		}
		if (attrs) {
			Object.keys(attrs).forEach(function (k) {
				n.setAttribute(k, attrs[k]);
			});
		}
		return n;
	}

	var ICON = {
		close: '<path d="M6 6l12 12M18 6L6 18"/>',
		prev: '<path d="M15 5l-7 7 7 7"/>',
		next: '<path d="M9 5l7 7-7 7"/>',
		zoomIn: '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5M11 8v6M8 11h6"/>',
		zoomOut: '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5M8 11h6"/>',
		full: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
		exitFull: '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>',
		play: '<path d="M8 5.5v13l11-6.5z"/>',
		pause: '<path d="M8 5v14M16 5v14"/>',
		image: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5.5-5.5L6 19"/>'
	};

	function svg(name) {
		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + ICON[name] + '</svg>';
	}

	function button(cls, label, icon) {
		var b = el('button', 'lumi-btn ' + cls, { type: 'button', 'aria-label': label, title: label });
		b.innerHTML = svg(icon);
		return b;
	}

	function setBtn(b, label, icon) {
		b.setAttribute('aria-label', label);
		b.title = label;
		b.innerHTML = svg(icon);
	}

	/* ------------------------------------------------------------------
	 * Triggers and items
	 * ---------------------------------------------------------------- */

	function attr(n, names) {
		for (var i = 0; i < names.length; i++) {
			var v = n.getAttribute(names[i]);
			if (v) {
				return v;
			}
		}
		return '';
	}

	function sourceOf(node) {
		var src = attr(node, ['data-lumi-src', 'data-wsl-src']) || (node.tagName === 'A' ? node.getAttribute('href') : '');
		if (!src) {
			var img = node.tagName === 'IMG' ? node : node.querySelector('img');
			if (img) {
				src = img.getAttribute('data-full') || img.getAttribute('data-large_image') || img.currentSrc || img.src;
			}
		}
		if (!src || src.charAt(0) === '#') {
			return '';
		}
		return safeUrl(src);
	}

	function typeFor(node, src) {
		var forced = attr(node, ['data-lumi-type', 'data-wsl-type']);
		var type = TYPES[forced] ? forced : detectType(src);
		if (type && type !== 'image' && cfg.video === false) {
			return '';
		}
		return type;
	}

	function inCoreGallery(node) {
		return cfg.coreGalleries !== false && !!node.closest(CORE_GALLERY);
	}

	function isTrigger(node) {
		if (!node || node.nodeType !== 1) {
			return false;
		}
		if (node.closest('.lumi-root') || node.matches(excludeSel) || node.closest(excludeSel)) {
			return false;
		}
		var src = sourceOf(node);
		var type = src && typeFor(node, src);
		if (!type) {
			return false;
		}
		if (node.matches(explicitSel)) {
			return true;
		}
		if (node.tagName !== 'A' || node.hasAttribute('download') || !node.querySelector('img') || type !== 'image') {
			return false;
		}
		return inCoreGallery(node) || cfg.autoImages !== false;
	}

	var proxySel = safeJoin(cfg.proxies);

	function triggerFrom(target) {
		if (!target || !target.closest) {
			return null;
		}
		var node = target.closest('a,[data-lumi],[data-wsl]');
		if (!node && proxySel) {
			// e.g. WooCommerce zoom overlay sitting beside the slide's link.
			var box = target.closest(proxySel);
			node = box && box.querySelector('a[href]');
		}
		return isTrigger(node) ? node : null;
	}

	function groupOf(node) {
		var g = attr(node, ['data-lumi-gallery', 'data-wsl-group']);
		if (g) {
			return { key: 'g:' + g };
		}
		var rel = node.getAttribute('data-rel') || node.getAttribute('rel') || '';
		var m = rel.match(RE_REL);
		if (m && m[1]) {
			return { key: 'r:' + m[1] };
		}
		var scope = node.closest(GROUP_SCOPE);
		if (scope) {
			var named = scope.getAttribute('data-lumi-gallery') || scope.getAttribute('data-wsl-gallery');
			return named ? { key: 'g:' + named } : { scope: scope };
		}
		return null;
	}

	function sameGroup(a, b) {
		if (!a || !b) {
			return false;
		}
		if (a.scope || b.scope) {
			return a.scope === b.scope;
		}
		return a.key === b.key;
	}

	function itemFrom(node) {
		var src = sourceOf(node);
		var type = typeFor(node, src);
		var img = node.tagName === 'IMG' ? node : node.querySelector('img');
		var fig = node.closest('figure,.wp-caption,.gallery-item,.fusion-gallery-image,.fusion-image-wrapper,.woocommerce-product-gallery__image');
		var title = plain(attr(node, ['data-lumi-title', 'data-title', 'title']) || (img && img.getAttribute('alt')) || '');
		var caption = plain(attr(node, ['data-lumi-caption', 'data-caption']));
		if (!caption && fig) {
			var c = fig.querySelector('figcaption,.wp-caption-text,.gallery-caption,.wp-element-caption');
			caption = c ? plain(c.textContent) : '';
		}
		if (caption === title) {
			caption = '';
		}
		var thumb = safeUrl(attr(node, ['data-lumi-thumb'])) || (img ? safeUrl(img.currentSrc || img.src) : '');
		var poster = safeUrl(attr(node, ['data-lumi-poster'])) || (type !== 'image' ? thumb : '');
		if (!thumb && type === 'youtube') {
			thumb = 'https://i.ytimg.com/vi/' + src.match(RE_YT)[1] + '/hqdefault.jpg';
			poster = poster || thumb;
		}
		var ratio = parseFloat(attr(node, ['data-lumi-ratio', 'data-wsl-ratio'])) || 0;
		if (!ratio && type === 'image' && img && img.naturalWidth && img.naturalHeight) {
			ratio = img.naturalWidth / img.naturalHeight;
		}
		return {
			src: src,
			type: type,
			title: title,
			caption: caption,
			alt: plain((img && img.getAttribute('alt')) || title),
			thumb: thumb,
			poster: poster,
			ratio: ratio,
			node: node
		};
	}

	function collect(trigger) {
		var group = groupOf(trigger);
		var clicked = itemFrom(trigger);
		if (!group) {
			return { items: [clicked], index: 0 };
		}
		var root = group.scope || document;
		var nodes = root.querySelectorAll('a,[data-lumi],[data-wsl]');
		var items = [];
		var seen = {};
		var index = 0;
		for (var i = 0; i < nodes.length; i++) {
			var n = nodes[i];
			if (n !== trigger) {
				if (n.closest('.swiper-slide-duplicate,.slick-cloned,.clone') || !isTrigger(n) || !sameGroup(groupOf(n), group)) {
					continue;
				}
			}
			var src = sourceOf(n);
			if (seen[src] !== undefined) {
				if (n === trigger) {
					index = seen[src];
				}
				continue;
			}
			seen[src] = items.length;
			if (n === trigger) {
				index = items.length;
			}
			items.push(n === trigger ? clicked : itemFrom(n));
		}
		if (!items.length) {
			items = [clicked];
		}
		return { items: items, index: index };
	}

	/* ------------------------------------------------------------------
	 * Mode: gallery > page > device > global
	 * ---------------------------------------------------------------- */

	function isHandheld() {
		if (!window.matchMedia) {
			return false;
		}
		return window.matchMedia('(hover: none) and (pointer: coarse)').matches || window.matchMedia('(max-width: 767px)').matches;
	}

	function validMode(m) {
		return m === 'studio' || m === 'minimal' ? m : '';
	}

	function resolveMode(trigger, explicit) {
		var m = validMode(explicit);
		if (m) {
			return m;
		}
		if (trigger && cfg.galleryOverride !== false) {
			var holder = trigger.closest('[data-lumi-mode]');
			m = holder && validMode(holder.getAttribute('data-lumi-mode'));
			if (m) {
				return m;
			}
		}
		m = validMode(cfg.pageMode);
		if (m) {
			return m;
		}
		if (cfg.deviceMinimal && isHandheld()) {
			return 'minimal';
		}
		return validMode(cfg.defaultMode) || 'studio';
	}

	/* ------------------------------------------------------------------
	 * State + DOM
	 * ---------------------------------------------------------------- */

	var ui = null;
	var S = {
		open: false,
		mode: 'studio',
		items: [],
		index: 0,
		lastFocus: null,
		pushed: false,
		scale: 1,
		tx: 0,
		ty: 0,
		media: null,
		token: 0,
		slideshow: false,
		timer: null,
		durations: {}
	};

	function build() {
		if (ui) {
			return ui;
		}
		var root = el('div', 'lumi-root', { role: 'dialog', 'aria-modal': 'true', 'aria-label': t.dialog || 'Media viewer', tabindex: '-1' });
		root.hidden = true;

		var backdrop = el('div', 'lumi-backdrop');

		// Top bar
		var bar = el('div', 'lumi-bar');
		var brand = el('div', 'lumi-brand');
		if (cfg.logo) {
			var logo = el('img', 'lumi-logo', { alt: 'W87', width: '120', height: '42', decoding: 'async' });
			logo.src = cfg.logo;
			if (cfg.logo2x) {
				logo.srcset = cfg.logo + ' 1x, ' + cfg.logo2x + ' 2x';
			}
			brand.appendChild(logo);
		}
		var word = el('span', 'lumi-word');
		word.textContent = 'LUMI';
		brand.appendChild(word);
		var actions = el('div', 'lumi-actions');
		var zoomIn = button('lumi-zoom-in', t.zoomIn || 'Zoom in', 'zoomIn');
		var zoomOut = button('lumi-zoom-out', t.zoomOut || 'Zoom out', 'zoomOut');
		var full = button('lumi-full', t.fullscreen || 'Fullscreen', 'full');
		var play = button('lumi-play', t.play || 'Start slideshow', 'play');
		var close = button('lumi-close', t.close || 'Close', 'close');
		[zoomIn, zoomOut, full, play, close].forEach(function (b) {
			actions.appendChild(b);
		});
		bar.appendChild(brand);
		bar.appendChild(actions);
		var progress = el('div', 'lumi-progress', { 'aria-hidden': 'true' });
		bar.appendChild(progress);

		// Stage
		var stage = el('div', 'lumi-stage');
		var frame = el('div', 'lumi-frame');
		var slot = el('div', 'lumi-slot');
		frame.appendChild(slot);
		var spinner = el('div', 'lumi-spinner', { role: 'status', 'aria-label': t.loading || 'Loading' });
		var error = el('div', 'lumi-error');
		error.hidden = true;
		var prev = button('lumi-prev', t.prev || 'Previous', 'prev');
		var next = button('lumi-next', t.next || 'Next', 'next');
		stage.appendChild(frame);
		stage.appendChild(spinner);
		stage.appendChild(error);
		stage.appendChild(prev);
		stage.appendChild(next);

		// Caption + counter
		var meta = el('div', 'lumi-meta');
		var cap = el('div', 'lumi-caption');
		var capTitle = el('span', 'lumi-caption-title');
		var capText = el('span', 'lumi-caption-text');
		cap.appendChild(capTitle);
		cap.appendChild(capText);
		var counter = el('div', 'lumi-counter', { 'aria-hidden': 'true' });
		meta.appendChild(cap);
		meta.appendChild(counter);

		// Thumbnails
		var thumbsWrap = el('div', 'lumi-thumbs-wrap');
		var tPrev = button('lumi-tscroll lumi-tscroll-prev', t.scrollPrev || 'Scroll thumbnails back', 'prev');
		var tNext = button('lumi-tscroll lumi-tscroll-next', t.scrollNext || 'Scroll thumbnails forward', 'next');
		var thumbs = el('div', 'lumi-thumbs', { role: 'group', 'aria-label': t.thumbs || 'Gallery thumbnails' });
		var dots = el('div', 'lumi-dots', { 'aria-hidden': 'true' });
		thumbsWrap.appendChild(tPrev);
		thumbsWrap.appendChild(thumbs);
		thumbsWrap.appendChild(tNext);
		thumbsWrap.appendChild(dots);

		var live = el('div', 'lumi-sr', { 'aria-live': 'polite', 'aria-atomic': 'true' });

		var shell = el('div', 'lumi-shell');
		shell.appendChild(bar);
		shell.appendChild(stage);
		shell.appendChild(meta);
		shell.appendChild(thumbsWrap);

		root.appendChild(backdrop);
		root.appendChild(shell);
		root.appendChild(live);
		document.body.appendChild(root);

		close.addEventListener('click', function () {
			closeViewer();
		});
		backdrop.addEventListener('click', function () {
			if (cfg.closeBackdrop !== false) {
				closeViewer();
			}
		});
		prev.addEventListener('click', function () {
			go(-1, true);
		});
		next.addEventListener('click', function () {
			go(1, true);
		});
		zoomIn.addEventListener('click', function () {
			zoomTo(S.scale * 1.6);
		});
		zoomOut.addEventListener('click', function () {
			zoomTo(S.scale / 1.6);
		});
		full.addEventListener('click', toggleFullscreen);
		play.addEventListener('click', function () {
			setSlideshow(!S.slideshow);
		});
		tPrev.addEventListener('click', function () {
			thumbs.scrollBy({ left: -thumbs.clientWidth * 0.8, behavior: reduceMotion() ? 'auto' : 'smooth' });
		});
		tNext.addEventListener('click', function () {
			thumbs.scrollBy({ left: thumbs.clientWidth * 0.8, behavior: reduceMotion() ? 'auto' : 'smooth' });
		});
		thumbs.addEventListener('scroll', updateDots, { passive: true });
		thumbs.addEventListener('click', function (e) {
			var b = e.target.closest('.lumi-thumb');
			if (b) {
				var i = parseInt(b.getAttribute('data-index'), 10);
				if (i !== S.index) {
					show(i, i > S.index ? 1 : -1, true);
				}
			}
		});
		document.addEventListener('fullscreenchange', updateFullBtn);
		document.addEventListener('webkitfullscreenchange', updateFullBtn);

		bindGestures(stage);

		ui = {
			root: root, shell: shell, bar: bar, brand: brand, stage: stage, frame: frame, slot: slot,
			spinner: spinner, error: error, prev: prev, next: next, meta: meta, cap: cap,
			capTitle: capTitle, capText: capText, counter: counter, thumbsWrap: thumbsWrap,
			thumbs: thumbs, dots: dots, tPrev: tPrev, tNext: tNext, zoomIn: zoomIn, zoomOut: zoomOut,
			full: full, play: play, close: close, progress: progress, live: live
		};
		return ui;
	}

	/* ------------------------------------------------------------------
	 * Mode / chrome
	 * ---------------------------------------------------------------- */

	function fullscreenSupported() {
		return !!(document.fullscreenEnabled || document.webkitFullscreenEnabled);
	}

	function applyMode() {
		var r = ui.root;
		var studio = S.mode === 'studio';
		var many = S.items.length > 1;
		r.setAttribute('data-mode', S.mode);
		r.setAttribute('data-theme', cfg.theme === 'dark' || cfg.theme === 'light' ? cfg.theme : 'signature');
		r.classList.toggle('lumi-has-brand', studio && cfg.branding !== false);
		r.classList.toggle('lumi-has-thumbs', studio && many && studioCfg.thumbnails !== false);

		ui.brand.hidden = !(studio && cfg.branding !== false);
		ui.zoomIn.hidden = ui.zoomOut.hidden = !(studio && cfg.zoom !== false && studioCfg.zoomButtons !== false);
		ui.full.hidden = !(studio && studioCfg.fullscreen !== false && fullscreenSupported());
		ui.play.hidden = !(studio && many && studioCfg.slideshow !== false);
		ui.thumbsWrap.hidden = !(studio && many && studioCfg.thumbnails !== false);
		ui.prev.hidden = ui.next.hidden = !many;

		// Minimal: caption + counter float over the media.
		if (studio) {
			if (ui.meta.parentNode !== ui.shell) {
				ui.shell.insertBefore(ui.meta, ui.thumbsWrap);
			}
		} else if (ui.meta.parentNode !== ui.frame) {
			ui.frame.appendChild(ui.meta);
		}
	}

	function counterOn() {
		return S.items.length > 1 && (S.mode === 'studio' ? studioCfg.counter !== false : minimalCfg.counter !== false);
	}

	function captionOn() {
		return cfg.captions !== false && (S.mode === 'studio' || minimalCfg.caption !== false);
	}

	function setText() {
		var it = S.items[S.index];
		var n = S.items.length;
		var showCap = captionOn();
		ui.capTitle.textContent = showCap && it.title ? it.title : '';
		ui.capText.textContent = showCap && it.caption ? it.caption : '';
		ui.cap.hidden = !(showCap && (it.title || it.caption));
		ui.counter.hidden = !counterOn();
		ui.counter.innerHTML = '<b>' + pad(S.index + 1) + '</b><i>/</i>' + pad(n);
		ui.meta.hidden = ui.cap.hidden && ui.counter.hidden;
		var looping = cfg.loop !== false;
		ui.prev.disabled = !looping && S.index === 0;
		ui.next.disabled = !looping && S.index === n - 1;
		var spoken = n > 1 ? fmt(t.counter || 'Item %1$s of %2$s', S.index + 1, n) : '';
		var label = it.title || it.alt || (it.type !== 'image' ? t.video || 'Video' : '');
		ui.live.textContent = [spoken, label].filter(Boolean).join(': ');
	}

	/* ------------------------------------------------------------------
	 * Thumbnails
	 * ---------------------------------------------------------------- */

	function buildThumbs() {
		var box = ui.thumbs;
		box.innerHTML = '';
		if (ui.thumbsWrap.hidden) {
			return;
		}
		S.items.forEach(function (it, i) {
			var b = el('button', 'lumi-thumb' + (it.type !== 'image' ? ' is-video' : ''), {
				type: 'button',
				'data-index': String(i),
				'aria-label': fmt(t.goTo || 'Go to item %1$s: %2$s', i + 1, it.title || it.alt || (it.type !== 'image' ? t.video || 'Video' : ''))
			});
			var src = it.thumb || (it.type === 'image' ? it.src : '');
			if (src) {
				var im = el('img', '', { alt: '', loading: 'lazy', decoding: 'async', draggable: 'false' });
				im.src = src;
				b.appendChild(im);
			} else {
				var ph = el('span', 'lumi-thumb-ph', { 'aria-hidden': 'true' });
				ph.innerHTML = svg(it.type === 'image' ? 'image' : 'play');
				b.appendChild(ph);
			}
			if (it.type !== 'image') {
				var badge = el('span', 'lumi-thumb-play', { 'aria-hidden': 'true' });
				badge.innerHTML = svg('play');
				b.appendChild(badge);
				var dur = el('span', 'lumi-thumb-dur', { 'aria-hidden': 'true' });
				b.appendChild(dur);
				if (it.type === 'video') {
					loadDuration(it.src, dur);
				}
			}
			box.appendChild(b);
		});
		requestAnimationFrame(updateDots);
	}

	// Read MP4/WebM length from metadata only (no full download). YouTube/Vimeo
	// lengths would need their APIs, so those show the play badge alone.
	function loadDuration(src, target) {
		if (S.durations[src] !== undefined) {
			target.textContent = S.durations[src];
			return;
		}
		var v = document.createElement('video');
		v.preload = 'metadata';
		v.muted = true;
		v.addEventListener('loadedmetadata', function () {
			S.durations[src] = duration(v.duration);
			target.textContent = S.durations[src];
			v.removeAttribute('src');
			v.load();
		});
		v.addEventListener('error', function () {
			S.durations[src] = '';
		});
		v.src = src;
	}

	function markThumb() {
		if (ui.thumbsWrap.hidden) {
			return;
		}
		var bs = ui.thumbs.querySelectorAll('.lumi-thumb');
		for (var i = 0; i < bs.length; i++) {
			var on = i === S.index;
			bs[i].classList.toggle('is-active', on);
			if (on) {
				bs[i].setAttribute('aria-current', 'true');
				var box = ui.thumbs;
				var left = bs[i].offsetLeft - (box.clientWidth - bs[i].offsetWidth) / 2;
				box.scrollTo({ left: Math.max(0, left), behavior: reduceMotion() ? 'auto' : 'smooth' });
			} else {
				bs[i].removeAttribute('aria-current');
			}
		}
	}

	function updateDots() {
		if (!ui || ui.thumbsWrap.hidden) {
			return;
		}
		var box = ui.thumbs;
		var pages = box.clientWidth ? Math.ceil(box.scrollWidth / box.clientWidth - 0.02) : 1;
		var cur = box.clientWidth ? Math.round(box.scrollLeft / box.clientWidth) : 0;
		var overflow = pages > 1;
		ui.tPrev.hidden = ui.tNext.hidden = !overflow;
		ui.tPrev.disabled = box.scrollLeft <= 2;
		ui.tNext.disabled = box.scrollLeft + box.clientWidth >= box.scrollWidth - 2;
		if (ui.dots.childNodes.length !== (overflow ? pages : 0)) {
			ui.dots.innerHTML = '';
			for (var i = 0; overflow && i < pages; i++) {
				ui.dots.appendChild(el('span', 'lumi-dot'));
			}
		}
		Array.prototype.forEach.call(ui.dots.childNodes, function (d, i) {
			d.classList.toggle('is-active', i === Math.min(cur, pages - 1));
		});
	}

	/* ------------------------------------------------------------------
	 * Layout, zoom and pan
	 * ---------------------------------------------------------------- */

	// Usable media area: the stage minus its padding (room for the arrows).
	function area() {
		var cs = window.getComputedStyle(ui.stage);
		var w = ui.stage.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
		var h = ui.stage.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
		return { w: Math.max(80, w), h: Math.max(80, h) };
	}

	function sizeFrame() {
		if (!S.open) {
			return;
		}
		var it = S.items[S.index];
		var m = S.media;
		var ratio = it.ratio;
		var natW = 0;
		if (m && it.type === 'image' && m.naturalWidth) {
			ratio = m.naturalWidth / m.naturalHeight;
			natW = m.wlPlaceholder ? 0 : m.naturalWidth;
		} else if (m && it.type === 'video' && m.videoWidth) {
			ratio = m.videoWidth / m.videoHeight;
		}
		if (!ratio) {
			ratio = it.type === 'image' ? 3 / 2 : 16 / 9;
		}
		var a = area();
		var w = Math.min(a.w, a.h * ratio);
		if (natW && natW < w) {
			w = natW;
		}
		ui.frame.style.width = Math.round(w) + 'px';
		ui.frame.style.height = Math.round(w / ratio) + 'px';
		ui.root.style.setProperty('--lumi-frame-w', Math.round(w) + 'px');
		clampPan();
		applyTransform();
	}

	function canZoom() {
		var it = S.items[S.index];
		return !!(cfg.zoom !== false && it && it.type === 'image' && S.media && !S.media.lumiFailed);
	}

	function maxScale() {
		var m = S.media;
		if (!m || !m.naturalWidth) {
			return 2;
		}
		var shown = ui.frame.getBoundingClientRect().width || 1;
		return Math.max(2, Math.min(5, m.naturalWidth / shown));
	}

	function applyTransform(animate) {
		var zoomable = canZoom();
		ui.zoomIn.disabled = !zoomable || S.scale >= maxScale() - 0.01;
		ui.zoomOut.disabled = !zoomable || S.scale <= 1.01;
		ui.root.classList.toggle('lumi-zoomed', S.scale > 1.01);
		var m = S.media;
		if (!m || m.tagName !== 'IMG') {
			return;
		}
		m.style.transition = animate && !reduceMotion() ? 'transform .28s cubic-bezier(.2,.8,.2,1)' : 'none';
		m.style.transform = 'translate3d(' + S.tx + 'px,' + S.ty + 'px,0) scale(' + S.scale + ')';
	}

	function clampPan() {
		var f = ui.frame.getBoundingClientRect();
		var a = area();
		var mx = Math.max(0, (f.width * S.scale - a.w) / 2 + (a.w - f.width) / 2);
		var my = Math.max(0, (f.height * S.scale - a.h) / 2 + (a.h - f.height) / 2);
		if (S.scale <= 1) {
			mx = my = 0;
		}
		S.tx = Math.max(-mx, Math.min(mx, S.tx));
		S.ty = Math.max(-my, Math.min(my, S.ty));
	}

	function zoomTo(scale, px, py, animate) {
		if (!canZoom()) {
			return;
		}
		scale = Math.max(1, Math.min(maxScale(), scale));
		var f = ui.frame.getBoundingClientRect();
		var cx = f.left + f.width / 2;
		var cy = f.top + f.height / 2;
		if (px === undefined) {
			px = cx;
			py = cy;
		}
		var qx = (px - cx - S.tx) / S.scale;
		var qy = (py - cy - S.ty) / S.scale;
		S.scale = scale;
		S.tx = scale === 1 ? 0 : px - cx - qx * scale;
		S.ty = scale === 1 ? 0 : py - cy - qy * scale;
		clampPan();
		applyTransform(animate !== false);
		if (S.scale > 1.01) {
			pauseTimer();
		} else if (S.slideshow) {
			armTimer();
		}
	}

	/* ------------------------------------------------------------------
	 * Gestures
	 * ---------------------------------------------------------------- */

	function bindGestures(stage) {
		var pts = {};
		var g = null;
		var lastTap = { time: 0, x: 0, y: 0 };

		function count() {
			return Object.keys(pts).length;
		}
		function two() {
			var k = Object.keys(pts);
			return [pts[k[0]], pts[k[1]]];
		}
		function dist(a, b) {
			return Math.hypot(a.x - b.x, a.y - b.y);
		}

		stage.addEventListener('pointerdown', function (e) {
			if (e.pointerType === 'mouse' && e.button !== 0) {
				return;
			}
			if (e.target.closest('video,iframe,button,.lumi-meta')) {
				return;
			}
			pts[e.pointerId] = { x: e.clientX, y: e.clientY };
			try {
				stage.setPointerCapture(e.pointerId);
			} catch (err) {}
			if (count() === 1) {
				g = { type: 'drag', sx: e.clientX, sy: e.clientY, tx0: S.tx, ty0: S.ty, t0: Date.now(), moved: false, onMedia: !!e.target.closest('.lumi-frame'), pointerType: e.pointerType };
				if (S.media && S.media.tagName === 'IMG') {
					S.media.style.transition = 'none';
				}
			} else if (count() === 2 && canZoom() && cfg.gestures !== false) {
				var p = two();
				g = { type: 'pinch', d0: dist(p[0], p[1]) || 1, s0: S.scale, moved: true };
				ui.frame.style.transform = '';
			}
		});

		stage.addEventListener('pointermove', function (e) {
			if (!pts[e.pointerId] || !g) {
				return;
			}
			pts[e.pointerId] = { x: e.clientX, y: e.clientY };
			if (g.type === 'pinch' && count() >= 2) {
				var p = two();
				zoomTo(g.s0 * (dist(p[0], p[1]) / g.d0), (p[0].x + p[1].x) / 2, (p[0].y + p[1].y) / 2, false);
				return;
			}
			if (g.type !== 'drag') {
				return;
			}
			var dx = e.clientX - g.sx;
			var dy = e.clientY - g.sy;
			if (!g.moved && Math.hypot(dx, dy) > 6) {
				g.moved = true;
				ui.root.classList.add('lumi-dragging');
			}
			if (!g.moved) {
				return;
			}
			if (S.scale > 1.01) {
				S.tx = g.tx0 + dx;
				S.ty = g.ty0 + dy;
				clampPan();
				applyTransform(false);
			} else if (cfg.gestures !== false) {
				var down = Math.max(0, dy);
				var horiz = Math.abs(dx) > Math.abs(dy);
				ui.frame.style.transition = 'none';
				ui.frame.style.transform = horiz ? 'translate3d(' + dx + 'px,0,0)' : 'translate3d(0,' + down + 'px,0) scale(' + (1 - Math.min(down, 400) / 2000) + ')';
				ui.root.style.setProperty('--lumi-drag-fade', horiz ? '1' : String(1 - Math.min(down, 300) / 450));
			}
		});

		function end(e) {
			if (!pts[e.pointerId]) {
				return;
			}
			delete pts[e.pointerId];
			ui.root.classList.remove('lumi-dragging');
			if (!g) {
				return;
			}
			if (g.type === 'pinch') {
				if (count() === 0) {
					if (S.scale < 1.05) {
						zoomTo(1);
					}
					g = null;
				}
				return;
			}
			var dx = e.clientX - g.sx;
			var dy = e.clientY - g.sy;
			var fast = Date.now() - g.t0 < 320;
			ui.frame.style.transition = reduceMotion() ? 'none' : 'transform .26s cubic-bezier(.2,.8,.2,1)';
			ui.frame.style.transform = '';
			ui.root.style.removeProperty('--lumi-drag-fade');

			if (g.moved && S.scale <= 1.01 && cfg.gestures !== false) {
				var horiz = Math.abs(dx) > Math.abs(dy);
				if (horiz && (Math.abs(dx) > 70 || (fast && Math.abs(dx) > 30)) && S.items.length > 1) {
					go(dx < 0 ? 1 : -1, true);
				} else if (!horiz && (dy > 110 || (fast && dy > 50))) {
					closeViewer();
				}
			} else if (!g.moved) {
				tap(e, g);
			}
			g = null;
		}

		function tap(e, gs) {
			var now = Date.now();
			var dbl = now - lastTap.time < 300 && Math.hypot(e.clientX - lastTap.x, e.clientY - lastTap.y) < 30;
			lastTap = { time: now, x: e.clientX, y: e.clientY };
			if (!gs.onMedia) {
				if (cfg.closeBackdrop !== false) {
					closeViewer();
				}
				return;
			}
			if (!canZoom()) {
				return;
			}
			var target = S.scale > 1.01 ? 1 : Math.min(maxScale(), 2.5);
			if (gs.pointerType === 'mouse') {
				zoomTo(target, e.clientX, e.clientY);
			} else if (dbl) {
				zoomTo(target, e.clientX, e.clientY);
				lastTap.time = 0;
			}
		}

		stage.addEventListener('pointerup', end);
		stage.addEventListener('pointercancel', end);

		// Swipes that start on a self-hosted <video>: observe passively so taps
		// still reach the native controls, but a clear swipe changes slide or
		// closes. (YouTube/Vimeo iframes are cross-origin: their touches can't be
		// seen; the arrows and the area around the player still work.)
		var vt = null;
		stage.addEventListener('touchstart', function (e) {
			vt = e.touches.length === 1 && e.target.closest('video') ? { x: e.touches[0].clientX, y: e.touches[0].clientY, t: Date.now() } : null;
		}, { passive: true });
		stage.addEventListener('touchend', function (e) {
			if (!vt || cfg.gestures === false || !e.changedTouches.length) {
				vt = null;
				return;
			}
			var dx = e.changedTouches[0].clientX - vt.x;
			var dy = e.changedTouches[0].clientY - vt.y;
			var quick = Date.now() - vt.t < 600;
			vt = null;
			if (!quick) {
				return;
			}
			if (Math.abs(dx) > 70 && Math.abs(dx) > Math.abs(dy) * 1.5 && S.items.length > 1) {
				go(dx < 0 ? 1 : -1, true);
			} else if (dy > 110 && dy > Math.abs(dx) * 1.5) {
				closeViewer();
			}
		}, { passive: true });
		stage.addEventListener('wheel', function (e) {
			if (!S.open) {
				return;
			}
			e.preventDefault();
			if (canZoom()) {
				zoomTo(S.scale * Math.exp(-e.deltaY * (e.ctrlKey ? 0.01 : 0.0025)), e.clientX, e.clientY, false);
			}
		}, { passive: false });
	}

	/* ------------------------------------------------------------------
	 * Rendering + video lifecycle
	 * ---------------------------------------------------------------- */

	function stopMedia() {
		var slot = ui.slot;
		var v = slot.querySelector('video');
		if (v) {
			try {
				v.pause();
				v.removeAttribute('src');
				v.load();
			} catch (e) {}
		}
		while (slot.firstChild) {
			slot.removeChild(slot.firstChild);
		}
		S.media = null;
	}

	function showError() {
		ui.spinner.hidden = true;
		ui.error.hidden = false;
		ui.error.textContent = t.error || 'This item could not be loaded.';
		if (S.media) {
			S.media.lumiFailed = true;
		}
		applyTransform();
	}

	function embedUrl(it, autoplay) {
		var a = autoplay ? 1 : 0;
		if (it.type === 'youtube') {
			return 'https://www.youtube-nocookie.com/embed/' + it.src.match(RE_YT)[1] + '?autoplay=' + a + '&rel=0&playsinline=1&modestbranding=1';
		}
		return 'https://player.vimeo.com/video/' + it.src.match(RE_VM)[1] + '?autoplay=' + a + '&dnt=1';
	}

	function startVideo(it, token) {
		stopMedia();
		var media;
		if (it.type === 'video') {
			media = el('video', 'lumi-media', { controls: '', playsinline: '', preload: 'metadata' });
			if (it.poster) {
				media.poster = it.poster;
			}
			media.src = it.src;
			media.addEventListener('loadedmetadata', function () {
				if (token === S.token) {
					ui.spinner.hidden = true;
					sizeFrame();
				}
			});
			media.addEventListener('canplay', function () {
				ui.spinner.hidden = true;
			});
			media.addEventListener('error', function () {
				if (token === S.token) {
					showError();
				}
			});
			media.addEventListener('ended', function () {
				if (S.slideshow && token === S.token) {
					go(1);
				}
			});
			S.media = media;
			ui.slot.appendChild(media);
			var p = media.play();
			if (p && p.catch) {
				p.catch(function () {
					ui.spinner.hidden = true; // Autoplay blocked: native controls remain.
				});
			}
		} else {
			media = el('iframe', 'lumi-media', {
				src: embedUrl(it, true),
				title: it.title || t.video || 'Video',
				allow: 'autoplay; fullscreen; picture-in-picture; encrypted-media',
				allowfullscreen: '',
				referrerpolicy: 'strict-origin-when-cross-origin',
				loading: 'eager'
			});
			media.addEventListener('load', function () {
				ui.spinner.hidden = true;
			});
			S.media = media;
			ui.slot.appendChild(media);
		}
		sizeFrame();
	}

	function showPoster(it, token) {
		var wrap = el('div', 'lumi-poster');
		if (it.poster) {
			var im = el('img', '', { alt: '', draggable: 'false', decoding: 'async' });
			im.src = it.poster;
			wrap.appendChild(im);
		}
		var b = el('button', 'lumi-bigplay', { type: 'button', 'aria-label': (t.playVideo || 'Play video') + (it.title ? ': ' + it.title : '') });
		b.innerHTML = svg('play');
		b.addEventListener('click', function () {
			ui.spinner.hidden = false;
			startVideo(it, token);
		});
		wrap.appendChild(b);
		S.media = wrap;
		ui.slot.appendChild(wrap);
		ui.spinner.hidden = true;
		sizeFrame();
	}

	function render(dir) {
		var it = S.items[S.index];
		var token = ++S.token;
		stopMedia();
		S.scale = 1;
		S.tx = S.ty = 0;
		ui.error.hidden = true;
		ui.spinner.hidden = false;
		ui.frame.className = 'lumi-frame lumi-type-' + it.type;
		ui.frame.style.transform = '';
		if (dir && !reduceMotion()) {
			ui.frame.classList.add(dir > 0 ? 'lumi-in-next' : 'lumi-in-prev');
		}
		setText();
		markThumb();

		if (it.type === 'image') {
			var media = el('img', 'lumi-media', { alt: it.alt || '', draggable: 'false', decoding: 'async' });
			if (it.thumb && it.thumb !== it.src) {
				media.src = it.thumb;
				media.wlPlaceholder = true;
				media.classList.add('lumi-placeholder');
			}
			var full = new Image();
			full.decoding = 'async';
			full.onload = function () {
				if (token !== S.token) {
					return;
				}
				media.src = it.src;
				media.wlPlaceholder = false;
				media.classList.remove('lumi-placeholder');
				ui.spinner.hidden = true;
				requestAnimationFrame(sizeFrame);
			};
			full.onerror = function () {
				if (token === S.token) {
					showError();
				}
			};
			full.src = it.src;
			if (!media.getAttribute('src')) {
				media.src = it.src;
			}
			media.addEventListener('load', function () {
				if (token === S.token) {
					sizeFrame();
				}
			});
			S.media = media;
			ui.slot.appendChild(media);
			sizeFrame();
		} else if (cfg.autoplay !== false) {
			startVideo(it, token);
		} else {
			showPoster(it, token);
		}
		preload();
		armTimer();
	}

	function preload() {
		var n = S.items.length;
		if (n < 2) {
			return;
		}
		[1, -1].forEach(function (d) {
			var it = S.items[(S.index + d + n) % n];
			if (it && it.type === 'image') {
				var im = new Image();
				im.decoding = 'async';
				im.src = it.src;
			}
		});
	}

	/* ------------------------------------------------------------------
	 * Slideshow + fullscreen
	 * ---------------------------------------------------------------- */

	function pauseTimer() {
		clearTimeout(S.timer);
		S.timer = null;
		ui.progress.classList.remove('is-running');
	}

	function armTimer() {
		pauseTimer();
		if (!S.slideshow || !S.open) {
			return;
		}
		var it = S.items[S.index];
		if (it.type !== 'image') {
			return; // Self-hosted video advances on "ended"; embeds wait for the visitor.
		}
		if (cfg.loop === false && S.index === S.items.length - 1) {
			setSlideshow(false);
			return;
		}
		var ms = Math.max(2000, cfg.slideshowSpeed || 5000);
		ui.progress.style.setProperty('--lumi-ss', ms + 'ms');
		void ui.progress.offsetWidth;
		ui.progress.classList.add('is-running');
		S.timer = setTimeout(function () {
			go(1);
		}, ms);
	}

	function setSlideshow(on) {
		S.slideshow = !!on && S.items.length > 1;
		ui.root.classList.toggle('lumi-playing', S.slideshow);
		setBtn(ui.play, S.slideshow ? t.pause || 'Pause slideshow' : t.play || 'Start slideshow', S.slideshow ? 'pause' : 'play');
		ui.play.setAttribute('aria-pressed', S.slideshow ? 'true' : 'false');
		if (S.slideshow) {
			armTimer();
		} else {
			pauseTimer();
		}
	}

	function fullscreenElement() {
		return document.fullscreenElement || document.webkitFullscreenElement || null;
	}

	function toggleFullscreen() {
		var r = ui.root;
		if (fullscreenElement()) {
			(document.exitFullscreen || document.webkitExitFullscreen).call(document);
		} else if (r.requestFullscreen) {
			r.requestFullscreen().catch(function () {});
		} else if (r.webkitRequestFullscreen) {
			r.webkitRequestFullscreen();
		}
	}

	function updateFullBtn() {
		if (!ui) {
			return;
		}
		var on = fullscreenElement() === ui.root;
		setBtn(ui.full, on ? t.exitFull || 'Exit fullscreen' : t.fullscreen || 'Fullscreen', on ? 'exitFull' : 'full');
		setTimeout(sizeFrame, 60);
	}

	/* ------------------------------------------------------------------
	 * Open / close / navigate
	 * ---------------------------------------------------------------- */

	var lock = { overflow: '', padding: '' };

	function lockScroll() {
		var html = document.documentElement;
		var sbw = window.innerWidth - html.clientWidth;
		lock.overflow = html.style.overflow;
		lock.padding = document.body.style.paddingRight;
		html.style.overflow = 'hidden';
		if (sbw > 0) {
			document.body.style.paddingRight = sbw + 'px';
		}
		html.classList.add('lumi-is-open');
	}

	function unlockScroll() {
		var html = document.documentElement;
		html.style.overflow = lock.overflow;
		document.body.style.paddingRight = lock.padding;
		html.classList.remove('lumi-is-open');
	}

	function emit(name) {
		try {
			document.dispatchEvent(new CustomEvent(name, { detail: { index: S.index, item: S.items[S.index], items: S.items, mode: S.mode } }));
		} catch (e) {}
	}

	function openViewer(items, index, mode, viaKeyboard) {
		items = (items || []).filter(function (it) {
			return it && it.src && TYPES[it.type];
		});
		if (!items.length) {
			return;
		}
		build();
		var wasOpen = S.open;
		S.items = items;
		S.index = Math.max(0, Math.min(items.length - 1, index || 0));
		S.mode = validMode(mode) || 'studio';
		applyMode();
		buildThumbs();

		if (!wasOpen) {
			S.lastFocus = document.activeElement;
			S.open = true;
			lockScroll();
			ui.root.hidden = false;
			ui.root.classList.remove('lumi-closing');
			void ui.root.offsetWidth;
			ui.root.classList.add('lumi-visible');
			document.addEventListener('keydown', onKey, true);
			window.addEventListener('resize', onResize);
			if (cfg.history !== false && window.history && history.pushState) {
				try {
					history.pushState({ lumi: true }, '');
					S.pushed = true;
				} catch (e) {
					S.pushed = false;
				}
			}
		}
		setSlideshow(false);
		render(0);
		(viaKeyboard ? ui.close : ui.root).focus({ preventScroll: true });
		emit('lumi:open');
	}

	function onResize() {
		sizeFrame();
		updateDots();
	}

	function closeViewer(fromHistory) {
		if (!S.open) {
			return;
		}
		S.open = false;
		S.token++;
		setSlideshow(false);
		document.removeEventListener('keydown', onKey, true);
		window.removeEventListener('resize', onResize);
		if (fullscreenElement() === ui.root) {
			try {
				(document.exitFullscreen || document.webkitExitFullscreen).call(document);
			} catch (e) {}
		}
		stopMedia(); // Stop sound immediately, before the fade-out.
		ui.root.classList.remove('lumi-visible');
		ui.root.classList.add('lumi-closing');
		var done = function () {
			ui.root.hidden = true;
			ui.root.classList.remove('lumi-closing');
			ui.thumbs.innerHTML = '';
			unlockScroll();
			var f = S.lastFocus;
			if (f && f.focus && document.contains(f)) {
				f.focus({ preventScroll: true });
			}
			emit('lumi:close');
		};
		if (reduceMotion()) {
			done();
		} else {
			setTimeout(done, 220);
		}
		if (S.pushed && !fromHistory && history.state && history.state.lumi) {
			S.pushed = false;
			history.back();
		}
		S.pushed = false;
	}

	function show(i, dir, manual) {
		S.index = i;
		render(dir);
		if (manual && S.slideshow) {
			armTimer();
		}
		emit('lumi:change');
	}

	function go(dir, manual) {
		var n = S.items.length;
		if (n < 2) {
			return;
		}
		var i = S.index + dir;
		if (cfg.loop === false) {
			if (i < 0 || i >= n) {
				if (S.slideshow) {
					setSlideshow(false);
				}
				return;
			}
		} else {
			i = (i + n) % n;
		}
		show(i, dir, manual);
	}

	function focusables() {
		return Array.prototype.filter.call(ui.root.querySelectorAll('button,video,iframe,[tabindex]:not([tabindex="-1"])'), function (n) {
			return !n.hidden && !n.disabled && n.offsetParent !== null;
		});
	}

	function onKey(e) {
		if (!S.open) {
			return;
		}
		var k = e.key;
		var inMedia = e.target && e.target.closest && e.target.closest('video,iframe');
		if (k === 'Escape') {
			e.preventDefault();
			e.stopPropagation();
			if (S.scale > 1.01) {
				zoomTo(1);
			} else {
				closeViewer();
			}
		} else if (k === 'ArrowRight' && !inMedia) {
			e.preventDefault();
			go(1, true);
		} else if (k === 'ArrowLeft' && !inMedia) {
			e.preventDefault();
			go(-1, true);
		} else if (k === 'Home' && S.items.length > 1 && !inMedia) {
			e.preventDefault();
			show(0, -1, true);
		} else if (k === 'End' && S.items.length > 1 && !inMedia) {
			e.preventDefault();
			show(S.items.length - 1, 1, true);
		} else if (k === '+' || k === '=') {
			e.preventDefault();
			zoomTo(S.scale * 1.5);
		} else if (k === '-' || k === '_') {
			e.preventDefault();
			zoomTo(S.scale / 1.5);
		} else if (k === '0') {
			zoomTo(1);
		} else if ((k === 'f' || k === 'F') && !ui.full.hidden && !e.metaKey && !e.ctrlKey) {
			e.preventDefault();
			toggleFullscreen();
		} else if (k === 'Tab') {
			var f = focusables();
			if (!f.length) {
				e.preventDefault();
				return;
			}
			var first = f[0];
			var last = f[f.length - 1];
			var inside = ui.root.contains(document.activeElement);
			if (e.shiftKey && (document.activeElement === first || !inside || document.activeElement === ui.root)) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && (document.activeElement === last || !inside)) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	window.addEventListener('popstate', function () {
		if (S.open && S.pushed) {
			S.pushed = false;
			closeViewer(true);
		}
	});

	/* ------------------------------------------------------------------
	 * Activation: capture phase on window, so Lumi runs before any script
	 * bound to the link itself (e.g. Avada iLightBox) and stops it.
	 * ---------------------------------------------------------------- */

	function openFrom(trigger, viaKeyboard) {
		var set = collect(trigger);
		openViewer(set.items, set.index, resolveMode(trigger), viaKeyboard);
	}

	window.addEventListener('click', function (e) {
		if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
			return;
		}
		var trig = triggerFrom(e.target);
		if (!trig) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		if (e.stopImmediatePropagation) {
			e.stopImmediatePropagation();
		}
		openFrom(trig, e.detail === 0);
	}, true);

	var touch = null;
	window.addEventListener('touchstart', function (e) {
		if (e.touches.length !== 1) {
			touch = null;
			return;
		}
		var trig = triggerFrom(e.target);
		touch = trig ? { trig: trig, x: e.touches[0].clientX, y: e.touches[0].clientY, t: Date.now() } : null;
	}, { capture: true, passive: true });

	window.addEventListener('touchmove', function (e) {
		if (touch && e.touches.length === 1) {
			var p = e.touches[0];
			if (Math.hypot(p.clientX - touch.x, p.clientY - touch.y) > 10) {
				touch.moved = true;
			}
		}
	}, { capture: true, passive: true });

	window.addEventListener('touchend', function (e) {
		var trig = triggerFrom(e.target);
		var isTap = trig && touch && touch.trig === trig && !touch.moved && e.changedTouches.length === 1 && Date.now() - touch.t < 700;
		touch = null;
		if (!isTap) {
			return;
		}
		e.stopPropagation();
		if (e.stopImmediatePropagation) {
			e.stopImmediatePropagation();
		}
		if (e.cancelable) {
			e.preventDefault();
		}
		openFrom(trig, false);
	}, { capture: true, passive: false });

	/* ------------------------------------------------------------------
	 * Public API
	 * ---------------------------------------------------------------- */

	function normalise(x) {
		if (typeof x === 'string') {
			x = { src: x };
		}
		var src = safeUrl(x && x.src);
		var type = x && TYPES[x.type] ? x.type : detectType(src);
		var thumb = safeUrl(x.thumb || '');
		if (!thumb && type === 'youtube') {
			thumb = 'https://i.ytimg.com/vi/' + src.match(RE_YT)[1] + '/hqdefault.jpg';
		}
		return {
			src: src,
			type: type,
			title: plain(x.title || ''),
			caption: plain(x.caption || ''),
			alt: plain(x.alt || x.title || ''),
			thumb: thumb,
			poster: safeUrl(x.poster || '') || (type !== 'image' ? thumb : ''),
			ratio: x.ratio || 0
		};
	}

	window.W87Lumi = {
		version: '1.0.1',
		/**
		 * open(element) or open([{src, type?, title?, caption?, thumb?, poster?}], index, {mode})
		 */
		open: function (what, index, opts) {
			if (what && what.nodeType === 1) {
				var set = collect(what);
				openViewer(set.items, set.index, resolveMode(what, opts && opts.mode), false);
				return;
			}
			var list = (Array.isArray(what) ? what : [what]).map(normalise);
			openViewer(list, index || 0, resolveMode(null, opts && opts.mode), false);
		},
		close: function () {
			closeViewer();
		},
		next: function () {
			go(1, true);
		},
		prev: function () {
			go(-1, true);
		},
		isOpen: function () {
			return S.open;
		},
		mode: function () {
			return S.mode;
		}
	};
})(window, document);
