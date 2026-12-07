# Changelog

## 1.1.3 — 2026-12-06

### Changed
- Built on W87 Kit 0.1.0, bundled in `kit/` as Lumi's own copy (`W87\Lumi\Kit`). The settings store (tab-scoped saving, reset, type cleaning), the screen building blocks (header, tabs, cards, switches, page pickers, form footer), the page search, and the admin stylesheet and script now come from Kit. Lumi keeps its schema, menus, tab content, migration notice and live preview.
- `W87_Lumi_Settings` keeps its public methods; it now delegates to the Kit store (`W87_Lumi_Settings::store()`).
- Admin markup uses the shared `w87-` design-system classes. Lumi-only pieces keep `lumi-` classes: theme swatches, the Studio pill colour, preview buttons.

### Unchanged
- What you see: all 30 settings-screen screenshots (5 tabs × Lumi alone, with W87 Core light, with W87 Core dark × 1440 and 782 px) are pixel-identical to 1.1.2.
- Behaviour: settings saving, reset, page rules, migration from the earlier lightbox plugin, activation, deactivation and uninstall match 1.1.2. Front-end viewer, phone and WooCommerce checks pass as before.
- Works on its own. W87 Core stays optional.

## 1.1.2 — 2026-12-03

### Fixed
- Dark appearance: the code-example headings on the Advanced tab were near-black on the dark card.

## 1.1.1 — 2026-12-03

### Changed
- With W87 Core active, the settings screen follows the Light, Dark or Auto appearance chosen in W87 Core > Settings (Core's `w87-appearance-*` body class). Without Core the screen stays light, so Lumi still works on its own.
- Switches use the shared W87 switch style from Core Settings (cyan when on).
- Fixed colours on the settings screen are now variables, so dark mode covers tabs, chips, search results, pickers and notes.

## 1.1.0 — 2026-12-02

### Added
- Galleries from W87 Medi folders, built to the Galleries mockup approved on 2 Dec 2026 (needs W87 Core 0.13 or later): `[w87_lumi folder="slug"]` and the "W87 Lumi Gallery" block. Order, layout, columns, viewer mode and captions come from the gallery's settings in W87 Medi > Lumi > Galleries; shortcode attributes win when given.
- Masonry layout (`layout="masonry"`), with images at their natural shape.
- The `w87_lumi_admin_viewer` action loads the viewer in the admin for "Preview in Lumi".

### Unchanged
- Without W87 Core, Lumi works exactly as 1.0.3 and the block is not registered.

## 1.0.3 — 2026-12-02

### Changed
- With W87 Core 0.7 or later active, the settings screen sits under W87 Medi > Lumi Settings instead of its own top-level menu, so the sidebar shows Lumi once. Same page and URL (`admin.php?page=w87-lumi`), same settings. Without Core the plugin keeps its own menu. Filter `w87_lumi_in_medi` to opt out.

## 1.0.2 — 2026-12-02

### Changed
- Wording only: the plugin Lumi replaces is now called "the earlier lightbox plugin". No behaviour change; its old settings and link attributes are still imported and honoured.

## 1.0.1 — 2026-11-26

### Changed
- Thumbnail strip is centred under the media when it fits; it still scrolls from the first item when it doesn't.
- Browser tab title shows the open settings tab (was always "General").

### Verified
- Safari on iPhone and macOS (reported by the site owner on wakunah.com).

## 1.0.0 — 2026-11-26

First release of W87 Lumi, the successor to the earlier lightbox plugin.

### Added
- One viewer for images, self-hosted video (MP4/WebM/OGG/MOV), YouTube (privacy-enhanced) and Vimeo (do-not-track), including mixed galleries.
- **Studio Mode:** W87-branded header, zoom in/out, fullscreen, slideshow with progress bar, caption with accent bar, `01 / 05` counter, scrollable thumbnail strip with video play badges, MP4 durations and page dots.
- **Minimal Mode:** close, arrows, caption and counter over the media; no branding or thumbnails; native video controls kept clear.
- Mode precedence: gallery override → page rule → phone & tablet rule → global default.
- Page rules with a searchable, keyboard-accessible page picker for each mode (persisted page IDs; a page can only be in one list).
- Themes: Signature (magenta-to-cyan), Dark, Light; accent colour, backdrop opacity, blur, corner radius, optional branding, per-control switches.
- `[w87_lumi]` shortcode for ordered mixed galleries (attachment IDs and video URLs).
- `data-lumi-*` attributes, custom include/exclude selectors, JavaScript API (`W87Lumi.open/next/prev/close/isOpen/mode`) and `lumi:open/change/close` events.
- Adapters: Avada (opt-in replacement of iLightBox, deep linking off) and WooCommerce (opt-in replacement of PhotoSwipe, slider and zoom kept, zoom overlay clicks handled).
- Admin: W87 Lumi menu with General, Display Modes, Page Rules, Integrations and Advanced tabs, official W87 logo, live preview, per-tab reset.
- Migration from the earlier lightbox plugin: settings import, old plugin paused while Lumi is active, nonce-protected one-click deactivate notice, legacy `wsl` attributes still honoured.
- Accessibility: modal dialog semantics, focus trap and restore, live announcements, keyboard controls, reduced-motion and forced-colours support.
- Video lifecycle: playback stops and the player is removed on close and on slide change.

### Tested (local WordPress 6.8, Twenty Twenty-Five, Chrome desktop and phone emulation)
- 55 automated checks: admin (16), desktop viewer (25), mobile and device rule (11), WooCommerce 9.9.5 adapter off and on (3).
- Activation, deactivation, reactivation, uninstall and fresh-install defaults; migration from the earlier lightbox plugin 1.0.1.

### Not yet tested
- Safari (macOS / iOS) and Firefox. Avada versions other than 7.16.
