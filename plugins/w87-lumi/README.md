# W87 Lumi

**Visual media engine for WordPress** by Wolf 1987.
One viewer for images, video and mixed galleries, with **Studio** and **Minimal** modes, page rules, and optional Avada and WooCommerce adapters.

- No jQuery, no libraries: one script (~9.7 KB gzipped) and one stylesheet.
- Works on any theme. Avada and WooCommerce support is opt-in and never required.
- Replaces the earlier lightbox plugin (settings are imported automatically).

---

## Contents

1. [Install](#install)
2. [Coming from the earlier lightbox plugin](#coming-from-the-earlier-lightbox-plugin)
3. [Modes and how Lumi chooses one](#modes-and-how-lumi-chooses-one)
4. [What opens in Lumi](#what-opens-in-lumi)
5. [Trigger examples](#trigger-examples)
6. [Shortcode examples](#shortcode-examples)
7. [JavaScript API and events](#javascript-api-and-events)
8. [PHP filters](#php-filters)
9. [Integrations](#integrations)
10. [Accessibility and privacy](#accessibility-and-privacy)
11. [Compatibility and known limitations](#compatibility-and-known-limitations)
12. [File map](#file-map)

Settings are documented in [docs/SETTINGS.md](docs/SETTINGS.md). Changes are in [CHANGELOG.md](CHANGELOG.md).

---

## Install

1. **Plugins → Add New → Upload Plugin**, choose `w87-lumi-x.y.z.zip`, **Install**, **Activate**.
2. Open **W87 Lumi** in the admin menu. The defaults work out of the box: Studio Mode, Signature theme, W87 branding.
3. On an Avada site, switch on **Integrations → Avada → Replace the Avada lightbox**.

Requires WordPress 5.8+ and PHP 7.4+.

## Coming from the earlier lightbox plugin

- On first activation Lumi imports the old `wsl_settings` (accent colour, backdrop opacity, blur, radius, loop, zoom, back button, backdrop click, linked images, captions, Avada takeover).
- While both plugins are active, Lumi pauses the old one, so only one viewer ever runs.
- An admin notice offers a one-click (nonce-protected) **Deactivate the earlier lightbox plugin**.
- Links using the old `class="wsl"`, `data-wsl-group`, `data-wsl-src`, `data-wsl-type` and `data-wsl="off"` keep working.

## Modes and how Lumi chooses one

| Mode | What you get |
|---|---|
| **Studio** | Header with W87 logo (optional), zoom in/out, fullscreen, slideshow, close; arrows; caption with accent bar; `01 / 05` counter; thumbnail strip with video badges and MP4 durations. |
| **Minimal** | Close button, arrows, caption and counter floating over the media. No branding, no thumbnails. Video keeps its native playback controls. |

Precedence, highest first:

1. **Gallery override:** `data-lumi-mode="minimal|studio"` on a link or any parent (needs *Allow gallery-level overrides*).
2. **Page rule:** the page is listed under *Apply Minimal Mode to* or *Apply Studio Mode to*.
3. **Device:** *Use Minimal Mode on phones and tablets* (decided in the browser, so it works with full-page caching).
4. **Global default:** Display Modes → Global Default Mode.

A page can only be in one list. Adding it to one removes it from the other.

## What opens in Lumi

Lumi **never** intercepts ordinary navigation. A click opens Lumi only when the link points to an image, a self-hosted video (MP4/WebM/OGG/MOV), a YouTube URL or a Vimeo URL, **and** one of these is true:

- the link has `data-lumi` (or the legacy `class="wsl"`);
- it matches an enabled adapter (Avada, WooCommerce) or a custom selector from *Advanced*;
- it wraps an image and sits in a WordPress gallery (*WordPress galleries* on);
- it wraps an image and links to an image file (*Linked images* on).

Never opened: `data-lumi="off"`, `.lumi-off`, `.no-lightbox`, `.fusion-no-lightbox`, `download` links, `javascript:` / `mailto:` / `tel:` links, *Advanced → Never open these* selectors, and (when its adapter is off) Avada or WooCommerce gallery links.

Modifier clicks (Ctrl/⌘/Shift/Alt) and middle clicks always behave normally (open in new tab, etc.).

## Trigger examples

```html
<!-- Single image -->
<a href="/uploads/etosha.jpg" data-lumi data-lumi-title="Etosha" data-lumi-caption="Sunset game drive">
  <img src="/uploads/etosha-300x200.jpg" alt="Etosha">
</a>

<!-- A mixed gallery: same data-lumi-gallery name -->
<a href="/uploads/dunes.jpg" data-lumi data-lumi-gallery="tour"><img src="/uploads/dunes-thumb.jpg" alt="Dunes"></a>
<a href="https://youtu.be/VIDEO_ID" data-lumi data-lumi-gallery="tour" data-lumi-poster="/uploads/poster.jpg">Watch the tour</a>
<a href="https://vimeo.com/123456789" data-lumi data-lumi-gallery="tour" data-lumi-thumb="/uploads/vimeo-thumb.jpg">Drone film</a>
<a href="/uploads/lodge.mp4" data-lumi data-lumi-gallery="tour" data-lumi-title="Lodge walkthrough">Lodge</a>

<!-- Group by container instead of by name -->
<div data-lumi-gallery="fleet"> …links… </div>

<!-- Force a mode for one gallery -->
<div data-lumi-mode="minimal"> …links… </div>

<!-- Opt out -->
<a href="/uploads/brochure.jpg" data-lumi="off">Download brochure</a>

<!-- Any element can trigger; the source comes from data-lumi-src -->
<button type="button" data-lumi data-lumi-src="/uploads/map.png" data-lumi-title="Route map">Show route</button>
```

All attributes: `data-lumi`, `data-lumi-gallery`, `data-lumi-mode`, `data-lumi-src`, `data-lumi-type` (`image|video|youtube|vimeo`), `data-lumi-title`, `data-lumi-caption`, `data-lumi-thumb`, `data-lumi-poster`, `data-lumi-ratio` (e.g. `1.5`). Titles fall back to `data-title`, `title`, then the image `alt`. Captions fall back to `data-caption`, then the nearest `figcaption`.

## Shortcode examples

`[w87_lumi]` renders a responsive grid that opens as one gallery. Put one item per line, in any order: an **attachment ID** (image or video) or a **video URL**, optionally followed by `| Title` and `| poster attachment ID`.

```
[w87_lumi columns="3"]
123
https://www.youtube.com/watch?v=VIDEO_ID | Sunset drive
456
https://vimeo.com/123456789 | Dune flight | 789
/wp-content/uploads/2026/11/lodge.mp4 | Lodge tour | 790
[/w87_lumi]
```

```
[w87_lumi ids="12,15,18" columns="4" mode="minimal"]
[w87_lumi ids="12,15" videos="https://youtu.be/VIDEO_ID|Welcome, https://vimeo.com/123456789"]
```

| Attribute | Default | Notes |
|---|---|---|
| `ids` | | Comma-separated attachment IDs (images or videos). |
| `videos` | | Comma-separated video URLs, each optionally `URL|Title`. |
| `columns` | `3` | 1–6. Phones always show 2. |
| `size` | `medium_large` | Thumbnail image size. |
| `mode` | | `studio` or `minimal` for this gallery (a gallery override). |
| `captions` | `yes` | `no` hides attachment captions. |
| `class` | | Extra classes on the grid. |

Only YouTube, Vimeo and direct video files over http(s) are accepted. Anything else is skipped. YouTube thumbnails come from `i.ytimg.com`. Vimeo items need a poster ID to show a thumbnail; otherwise a branded placeholder is shown.

## JavaScript API and events

```js
W87Lumi.open(element);                                     // open from a link element
W87Lumi.open([{ src: '/a.jpg', title: 'A' }, { src: 'https://youtu.be/ID' }], 0, { mode: 'minimal' });
W87Lumi.next(); W87Lumi.prev(); W87Lumi.close();
W87Lumi.isOpen(); W87Lumi.mode();

document.addEventListener('lumi:open',   e => console.log(e.detail.mode, e.detail.index));
document.addEventListener('lumi:change', e => console.log(e.detail.item));
document.addEventListener('lumi:close',  () => {});
```

Item fields: `src` (required), `type`, `title`, `caption`, `alt`, `thumb`, `poster`, `ratio`.

Keyboard: ← → previous/next, Home/End, Esc (zoom out, then close), + − 0 zoom, F fullscreen, Tab cycles controls.

## PHP filters

| Filter | Use |
|---|---|
| `w87_lumi_load` | Return `false` to skip Lumi on the current request. |
| `w87_lumi_config` | Modify the front-end configuration array. |
| `w87_lumi_page_mode` | Change the page-rule mode (`'studio'`, `'minimal'`, `''`) for a page ID. |
| `w87_lumi_rule_page_id` | Change which page ID page rules look at. |
| `w87_lumi_adapters` | Add or replace integration adapters (implement `W87_Lumi_Adapter`). |
| `w87_lumi_load_in_customizer` | Return `false` to keep Lumi out of the Customizer preview. |

## Integrations

**Avada (opt-in).** Avada galleries, image frames, rollover icons, portfolio and carousel lightbox links open in Lumi. Avada still renders its markup unchanged; Lumi takes over the click or tap in the capture phase, before iLightBox sees it. Avada's own scripts are deliberately not removed, because several Avada modules call iLightBox directly. Avada's URL-hash deep linking is switched off while active. Switching the adapter off restores Avada's lightbox completely.

**WooCommerce (opt-in).** The single-product gallery opens in Lumi. Only the PhotoSwipe lightbox theme support is removed; the gallery slider and hover zoom keep working. A click anywhere on the photo, including WooCommerce's zoom overlay, opens Lumi.

**WordPress.** Gallery blocks, classic `[gallery]` and images set to *Link to: Media File*.

**Page builders.** Lumi does not load inside the Avada Live, Elementor, Beaver Builder, Divi, Bricks, Oxygen or Breakdance editing canvases.

## Accessibility and privacy

- The viewer is a modal dialog with labelled controls. Focus stays inside while it is open and returns to the link that opened it. A polite live region announces "Item 2 of 5: title".
- Keyboard users land on Close. Mouse and touch users get no stray focus ring.
- Respects *reduce motion* (no animations) and forced-colours mode. Touch targets are 40–52 px.
- Video stops (and is removed from the page) when you close the viewer or change slides. Autoplay follows browser rules; if blocked, native controls stay.
- YouTube uses `youtube-nocookie.com`; Vimeo uses `dnt=1`. Nothing loads from either until a video slide is shown (YouTube thumbnails excepted).
- The admin uses the Settings API, capability checks (`manage_options`), nonces on the page-search AJAX and the deactivate action, and sanitises every value (selectors are stripped of `< > { } ; \ \``).

## Compatibility and known limitations

Tested in a local WordPress 6.8 install (Twenty Twenty-Five, SQLite) with Chrome on desktop and phone emulation, WooCommerce 9.9.5, migration from the earlier lightbox plugin 1.0.1, activation, deactivation and uninstall. See CHANGELOG for the test summary.

- **Avada:** verified on a live Avada 7.16 site (wakunah.com) after release. Other Avada versions are untested.
- **Safari:** confirmed working on iPhone and macOS. iPhone Safari has no element fullscreen, so the Fullscreen button hides itself there.
- **Firefox:** not tested yet.
- **YouTube / Vimeo durations** are not shown (that needs their APIs). MP4/WebM durations are read from file metadata.
- **Swipes on YouTube/Vimeo players** cannot be detected (cross-origin iframes). Arrows and the area around the player still work. Swipes on self-hosted video work.
- **Slideshow** pauses on YouTube/Vimeo slides. Self-hosted video advances when it ends.
- **Stage 2 (not in 1.0):** post-type rules, visitor mode switching, a gallery-override UI, a per-gallery settings screen.

## File map

```
w87-lumi.php                         bootstrap
kit/                                 W87 Kit, Lumi's own copy: settings store, admin building blocks, design system (generated, do not edit)
includes/class-w87-lumi-settings.php Lumi's settings schema and API (saving and cleaning via W87 Kit)
includes/class-w87-lumi-rules.php    page rules
includes/class-w87-lumi-frontend.php asset loading + viewer config
includes/class-w87-lumi-shortcode.php [w87_lumi]
includes/class-w87-lumi-migration.php the earlier lightbox plugin import + coexistence
includes/adapters/                   adapter interface, Avada, WooCommerce
includes/admin/class-w87-lumi-admin.php settings screen: menus, tab content, notices, preview
assets/js/lumi.js / .min.js          viewer
assets/css/lumi.css / .min.css       viewer + grid styles
assets/admin/                        Lumi-only admin styles (swatches, preview buttons) + preview script
assets/img/w87-logo-*.webp           official W87 logo (from the supplied file)
uninstall.php                        removes settings unless "Keep settings" is on
```

Load the readable `lumi.js`/`lumi.css` by setting `SCRIPT_DEBUG` to `true`.
