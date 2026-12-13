# Changelog

All notable changes to W87 Core. Versions follow semantic versioning.

## 0.30.3

### Added
- **Forj: send to a connected site.** Saved packages on Forj > Build package get a Send button with the sites from Forj > Connected sites (the `forj1.` connection key link). The source POSTs the `.forj` file to the destination's `POST w87-forj/v1/remote/receive`, signed with HMAC-SHA256 over `w87-forj-send|time`, the route and the body's SHA-256 (the key is never sent; signatures older than 5 minutes are refused). The destination works out the checksum itself, refuses when "Let other sites with the key connect" is off, and answers 404 on Core before 0.30.3, which the source reports as "needs W87 Core 0.30.3".
- **Forj inbox.** The destination reads and verifies the package exactly like an upload (`Archive::read`), keeps it in `uploads/w87-forj/` as `inbox-….forj` (newest 10, option `w87_forj_inbox`, the same package twice kept once) and lists it on Release review under "Sent to this site". Review opens the usual Package > Destination > Preflight > Approval flow; deploying marks it deployed. Receiving never changes the site.
- Sends are recorded on the package (newest 10: site, time, outcome) and shown as "Sent to …" and in Overview activity, with received packages. Only `https://` destinations are sent to, plus `http://` for localhost and `.test` sites.
- The Overview "A connected site" tile goes to Build package once a site is connected.

### Tests
- `tests/unit/ForjTest.php`: signing, addresses, version gate, messages, inbox entries, delivered sends.

## 0.30.2

### Changed
- Tema → Theme Settings → Header: the phone menu is always full screen; the "Simple list" (drop-down) choice is removed. A saved choice is ignored.

## 0.30.1

### Fixed
- Site Updates: a theme sent together with plugins (for example Tema with Core) was skipped but logged as installed. Themes now install first, and the log says "installed" only when the new version is really there.

## 0.30.0

### Added
- Tema → Theme Settings has a Header card: choose whether the header stays on top while visitors scroll or scrolls away, and whether the phone menu opens full screen in the brand colours or as a simple list. Defaults: stays on top, full screen. Needs W87 Tema 1.0.10.

## 0.29.1

### Fixed
- Coding standards pass again (CI had not reached them since the Forj merge). No visible change. The upload check confirms `$_FILES['packages']['tmp_name']` exists before reading it, and Client Command Center text uses `wp_strip_all_tags()`.

## 0.29.0

### Added
- **Kits for named sites.** `Library::clean_sites()` reads a kit's `sites` list (hosts; scheme, `www.` and paths dropped; up to 20). `Library::kit_allowed()` lets a kit with a list show only on those hosts. `Library::kits()` skips kits this site may not use, so the Tema screen, preview, apply, publish, kit styles and new parts all follow it.

## 0.28.1

### Fixed
- **Stale update offers.** `Releases::rest_offers()` sends no-cache headers (`Cache-Control: no-store …`). `Releases::offers_for()` adds `?v=` (first 12 of the SHA-256) to each package link. `Client::refresh()` adds `w87t=<time>` and `Cache-Control: no-cache` to its request. Seen on core.wolf1987.com: staging kept receiving Viza 0.5.1 after 0.5.2 was uploaded.

## 0.28.0

### Added
- **Kit post part.** `Sections::KIT_AREAS` adds `post` to header and footer; a kit folder's `post.html` is set as the `post` template part (area uncategorized) when the kit is published. `Sections::title()` names parts.
- **New parts for published kits.** `Kits::new_parts()` runs on `init` only when the Tema or Core version changed (`w87_tema_kit_parts_seen`). For each published kit it sets parts the kit gained since it was published (tracked in the kit's `parts` record; older records count as header and footer), skipping any part the site already has. Each is a restore point.

## 0.27.0

### Added
- **Kit menus.** `menu` in kit.json (up to 8 kit pages, optional labels) becomes a navigation when the kit is published; `{{menu}}` in the kit's header.html and footer.html is its ID (left out when a kit has no menu).
- **Kit backend.** `backend.categories` creates missing post categories; `backend.command_center` (text, actions, hidden) switches the client Command Center to Guided through a profile import, so the earlier profile stays restorable. `{{edit:page}}` in a quick action path becomes that kit page's edit screen.

## 0.26.0

### Added
- **Kit stylesheets.** A kit folder may hold `kit.css`; `Kits::styles()` enqueues it site-wide (after Tema, versioned by file time) for every applied kit.
- **Viza kit pages.** When a kit page's content is W87 Viza shortcodes, applying the kit marks the page with `_w87_viza`, so Viza draws and edits it.

## 0.25.0

### Added
- **Site Updates (hub side).** W87 › Site Updates on the hub takes W87 plugin and theme zips (folders named `w87-…`, up to 50 MB), reads their name, type and version, and keeps them in `uploads/w87-fleet/` under random names. Each release is offered only to the connected sites chosen for it ("All sites" selects every connected site). A new upload of the same item replaces the old one and keeps its sites. Needs `manage_options` and `update_plugins`.
- **Updates from the hub (site side).** The Reporting screen gets three modes: Off (default), Show in Updates (hub releases appear in Dashboard › Updates) and Install automatically. Offers come from `GET /w87/v1/fleet/offers` with the site's existing report key; zips from `GET /w87/v1/fleet/package/{type}/{slug}`, which answers 404 to any site the release is not offered to. Only W87 items already installed and older than the release are offered; downloads are checked against the release's SHA-256 before WordPress unpacks them, and installs use WordPress's own upgraders.
- **Update now.** The hub signs `POST /w87/v1/fleet/check` with an HMAC of the time and site host, keyed by the stored hash of the site's key (never sent). Sites refuse a wrong or older-than-5-minutes signature and more than one check a minute; the request carries no package, it only makes the site ask its own hub.
- Reports include `w87` (installed W87 plugin and theme versions) and `fleet` (the site's mode), so the hub shows Up to date, Waiting, Not installed, Updates off on site, or Needs Core 0.25.0 for each site.

### Tests
- `tests/unit/FleetTest.php` (8 tests).

## 0.24.0

### Changed
- **Client Command Center templates are registered and versioned.** `ClientCenter::templates()` lists Classic 1.0.0 and Guided 1.0.0; other plugins add templates with `w87_core_client_templates` (id, label, version, description, file). Built-in templates cannot be replaced. The screen carries `data-w87-template="guided@1.0.0"`.
- **Settings live in the site profile** under `client.template` and `client.guided` (text, actions, hidden widgets), cleaned by the profile schema. Saving the Settings card goes through a profile import, so the previous profile becomes the Settings > Backup restore point. Migration `0.24.0-client-template` moves 0.23.0's `w87_core_client_center` option into the profile and leaves the option in place.
- **Per-client quick actions** (`client.guided.actions`, up to 6): `content-list`, `content-add` (a post type), `pages`, `home`, `media`, and `link` (a wp-admin path only, with the capability it needs). With none configured, they come from the site's own content.
- **Capabilities**: each quick action, the hero button, "Open all pages", and overview links are shown only to people who can open them; actions for missing content types or a missing homepage are left out, and the client preview says how many. The screen itself still needs `w87_view_command_center`; settings still need `manage_options` and a nonce.
- **Branding** comes from Noto: the design tokens are now also printed on `.w87-gc`, so the guided screen uses the profile's navy and cyan, or the W87 defaults.
- **Navigation**: the guided screen keeps the WordPress admin menu (body class `w87-gc-screen` instead of `w87-cc-frame`) and links to the native WordPress Dashboard; the Studio view is unchanged.

### Fixed
- `Schema::flatten()` lists records inside lists (such as quick actions) one path per field, so profile change previews no longer show "Array" or raise a PHP warning.

### Tests
- `tests/unit/ClientCenterTest.php` (11 tests). Synthetic fixtures in `tests/fixtures/client-center/`: a fictional "Northwind Talent" profile and a development-only plugin with a sample content type. No client data.

## 0.23.0

### Added
- **Guided client Command Center** (`src/ClientCenter.php`, `templates/command-center-guided.php`, `assets/css/client-center.css`), modelled on the Koller Search Command Center at kollersearch.com. A second layout for the client view, chosen under **Settings > General > Client Command Center** (Classic stays the default).
  - Banner: label, title and text from settings; the Noto "dark" logo (then primary, mark, site icon); the tagline under it; a button for the site's main content.
  - Quick actions: worked out from the site. Its most-used content types (custom types first, then Posts), Manage Pages, Edit Homepage in the site's builder, Media Library.
  - Page Management Guide: four steps worded for the builder the site uses (Viza, Elementor, or the block editor), and an Important note.
  - Website Overview: status (Online, or Hidden from search), published counts, page builder, and the last Forj backup.
  - Tip box for the main content type, with wording from settings.
  - Filter `w87_core_client_center` changes anything it shows.

## 0.22.1

### Fixed
- `og:image:type` names the type of the file actually served, read from its URL, and falls back to the upload's type only when the URL has no known extension. On wolf1987.com the homepage image was uploaded as PNG and is served as WebP, so the tag said `image/png`.

## 0.22.0

### Added
- **Search and sharing tags** (`src/Seo.php`): the page `<title>`, meta description, Open Graph tags (title, description, URL, type, image with size and type) and the Twitter card, printed early in `wp_head`.
  - Sources, in order: the page's own fields (`_w87_seo_title`, `_w87_seo_description`, `_w87_seo_image`); the SEO fields an earlier Avada install left in the page's `_fusion` data (`seo_title`, `meta_description`, `meta_og_image`), so sites moving off Avada keep them; the excerpt and featured image; then the site-wide `w87_core_seo_description` and `w87_core_seo_image` options (the description default applies to the front page only, so pages don't all repeat one description), with the site icon as the last image.
  - Stays off when Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework is active (filter: `w87_core_seo_other_plugin`).

## 0.21.0

### Added
- **Design system effects 2026.12.06.1**, moved into Core from the "W87 Header + Styles" block on wolf1987.com:
  - New tokens: `--w87-action-gradient` (one gradient for every primary action), `--w87-wordmark-gradient` (the signature wordmark) and `--w87-orbit-glow`.
  - **Neon Orbit:** `.w87-card` shows a turning gradient ring on hover and when something inside it has keyboard focus. It stays still when the system asks for reduced motion, and browsers without mask compositing simply show no ring.

### Changed
- Primary buttons (`.w87-btn--primary`) use the action gradient instead of the magenta-to-pink gradient. Switches, steppers and other accents keep `--w87-grad`.

## 0.20.0

### Added
- **Forj site tools, merged from the W87 Forj plugin 0.1.0.** W87 Core > Forj gains four tabs next to Overview, Build package, Release review and History:
  - **Site release:** the step-by-step review for moving a whole site: package, destination, five preflight checks, the content changes, then approve.
  - **Site packages:** whole-site snapshots (database, themes, plugins, media) made in small steps so big sites do not time out, with a checked manifest.
  - **Backups:** restore a package here. The old database is kept until you choose "Keep it and clean up", so a restore can be undone.
  - **Connected sites:** connect a destination with its signed Forj key, and test the link.
- Overview: "A connected site", "Site migration", and the Site cloner, Migration and Backups tools now open these screens. Before, they said "Coming later".

### Changed
- If the separate W87 Forj plugin is still active, Core leaves the site tools to it and shows a notice asking for it to be deactivated. Packages, backups, keys and connected sites carry over, because the stored data and the `w87-forj/v1` link are the same.
- The site tools use their own form action, `w87_forj_site`. Before, both Forj screens answered `w87_forj`, so a form on one could also run the other's handler.
- Site packages and restores leave out W87 Core itself, as they already left out the Forj plugin, so a restore never replaces the code that is running it. Install the same W87 Core on the destination first.

## 0.19.0

### Added
- **W87 Forj**, built to Vincent's two Forj mockups (3 Dec 2026): W87 Core > Forj with Overview (the Forj Command Center), Build package, Release review and History.
  - A Forj package (`.forj`) carries configuration and images only, never code: the site profile, the active Noto brand with its logo files, Tema settings with this site's header and footer, chosen pages, and the images they use. Requirements (W87 Core, W87 Tema, plugins whose blocks the pages use) are listed, never bundled.
  - Every file has a SHA-256 in the manifest. Reading a package never extracts to disk; names, sizes, checksums and image types are checked, and anything else (code, SVG, unlisted files, path tricks) is refused.
  - Release review shows source and destination, preflight checks and every change before anything happens. Deploy saves a restore point first, adds pages as drafts, Tema settings as a Tema draft, touches the header and footer only while Tema is not live, adds the brand to Noto (active only when ticked), and puts images in a Medi folder "Forj: <package>". The same package cannot be deployed twice while it is in place.
  - History lists every deploy with Undo: pages go to the trash, the profile, brands, Tema draft, header and footer go back. Images stay in Media.
  - Overview: project queue from Core projects with real task progress, package builder, destinations, Forj tools, recent activity and real counts. Sending to a connected site, site cloner, migration and backups say "Coming later".
- Forj is now part of Core in Settings > Products and the dashboard (no longer "Planned").

## 0.18.6

### Fixed
- Settings > Admin Shell: the three mode buttons (On for everyone, Preview only, Off) share one row at laptop widths, as in the mockup. Off no longer wraps to a second line.
- Every screen under W87 Medi, including the Lumi and Sona settings, now gets the dark page background in Dark (and Auto at night), not only Core's own screens.

## 0.18.5

Vincent's 0.18.4 plus what 0.17.8 added (0.18.x was built without it): the Settings screen and the website status labels.

### Added
- **W87 Core > Settings**, built to Vincent's five Settings mockups: one screen with General, Admin Shell, Products, Backup and Help tabs.
  - General: start-screen switches, Light/Dark/Auto appearance, and **Use WordPress default appearance** (site-wide: the Admin Shell stays off for everyone while it is on, and the saved shell mode comes back when it is turned off; W87 screens keep their design).
  - Admin Shell: mode (On for everyone, Preview only, Off) and the four switches. The brand is managed in W87 Noto.
  - Products: Lumi and Sona on/off switches (only when installed and active), links to Medi, Noto and Tema, and Viza when its plugin is active.
  - Backup: export, import with a check before applying, and restore the profile from before the last import.
  - Help: a direct link to the WordPress Dashboard and troubleshooting notes.
- The old Site Profile and Admin Shell screens now open the matching tab, so old links keep working.
- Projects > Details has two new fields: **W87 product** and **Website label**. On the front end, any status pill marked `data-w87-product="<product>"` inside a Custom HTML block shows the label of the project that tracks that product (newest change wins). Pills without a linked project keep the text written on the page, so nothing breaks without Core. Only labels from a fixed list can appear; no free text reaches the website.

## 0.18.4

### Changed
- The W87 Ecosystem sidebar (`templates/parts/studio-sidebar.php`) is no longer drawn on any Command Center screen: Dashboard, Sites, Projects, Tasks, Reporting, Noto and Tema. The main WordPress sidebar on the left keeps the W87 navigation. A site can bring it back with `add_filter( 'w87_core_ecosystem_sidebar', '__return_true' )`.

## 0.18.3

### Fixed
- Hide the duplicate W87 Ecosystem sidebar on Tema Builder, where Viza provides its own editor navigation. Other Tema screens retain the sidebar.

## 0.18.2

### Fixed
- The W87 Ecosystem sidebar is back on every Command Center screen, with or without the W87 admin shell (undoes 0.18.1).
- Dashboard W87 Ecosystem: adds **Tema** (Theme & Site Kits) and **Viza** (Visual Builder) with their versions and links, and **Noto** next to Medi as In Core. More Tools counted Medi and Noto as planned; they ship in Core (new product status `in-core`, "In Core"), so it now counts Forj and Taso. The strip fits any number of cards.
- Tema tabs: one row however many tabs there are (eight with W87 Viza), instead of seven and one wrapped below.

## 0.18.1

### Changed
- With the W87 admin shell on, the Command Center's W87 Ecosystem sidebar is not drawn on any Command Center screen (Dashboard, Sites, Projects, Tasks, Reporting, Noto, Tema). The shell's sidebar already has the W87 navigation; the screen uses the full width. With the shell off, nothing changes.

## 0.18.0

For W87 Viza 0.1.0.

### Added
- Tema > **Builder** tab, shown only when W87 Viza is active (`W87_VIZA_VERSION`). Core gives it its place in Tema; Viza mounts the builder through the `w87_tema_builder` action.
- `Tema::viza()` and `Tema::builder_url( $post_id )`.
- Site Kits: each applied page's link reads **Edit in Viza** and opens it in the Builder; the kit's **Edit in Viza** button opens its first page. Without Viza they stay as before.
- Sidebar: **Viza** opens the Builder when Viza is active (no Planned badge).

## 0.17.7

For W87 Tema 1.0.0.

### Added
- Site Profile: `site.email`, the site's contact email (checked; '' when unset). Set it in Tema > Theme Settings > Site contact; it saves with any button on that form.
- Tema kits: applying a kit, previewing it and publishing its header and footer put the contact email in place of the kits' sample `hello@example.com`. Without an email the sample stays, ready to replace.

## 0.17.6

### Fixed
- Tema: undoing a kit (or its publish) now also undoes the restore points that came with it, newest first: the publish and the kit's header and footer. A header or footer you chose after the kit is left alone. Works for restore points saved by earlier versions too.
- Tema: publishing a kit no longer gives a page a "-2" address when the site already has a page with that address; the kit's name goes in front instead ("restaurant-home").

### Changed
- Tema: a kit applied as drafts shows **Publish** on its card, which opens the kit with the publish box in view.
- Shell: the sidebar card's View Portfolio link defaults to https://wolf1987.com/portfolio/ (a value saved in Settings still wins).

## 0.17.5

### Fixed
- Tema > Site Kits: **Use Kit** on a kit card only opened the kit's details, so nothing was created unless you also found Apply Site Kit further down. It now applies the kit after a quick confirm: pages as drafts, images in Medi, a restore point. You land back on that kit, which then shows Manage and Publish. Works on Overview and Site Kits, with Tema active or not.

## 0.17.4

Kits bring their own header and footer (W87 Tema 1.0.0-rc4).

### Added
- Each industry kit has its own header button (for example "Book a table" or "Book a treatment") and its own footer links and tagline. The preview shows them, and publishing the kit makes them the site's header and footer, each with a restore point. Header & Footer shows "From the … kit".

### Fixed
- Theme: no white strip between the header, the page and the footer.

## 0.17.3

W87 Tema Child 1.0.0.

### Added
- **W87 Tema Child** theme (`themes/w87-tema-child`): the place for a site's own CSS and PHP, which W87 Tema updates never touch.
- When the child is installed, Tema runs through it: Activate switches to the child (with a restore point), previews and header/footer assignments use it, and Overview shows "+ child theme".
- Activating the child from Appearance > Themes also keeps a restore point.

## 0.17.2

All eight W87 Tema site kits (theme 1.0.0-rc3).

### Added
- Seven new kits, each with five pages and twelve owned images: Wellness, E-commerce, Hospitality, Restaurant, Transportation & Tourism, Music & Entertainment, and Photography & Visual Arts.
- Theme: photo and square cards, a photo call-to-action band and a restaurant menu section.
- `tools/tema-kits.py` builds the kits from the image folders; every page passes block validation.

### Changed
- Overview shows the first four kits; Site Kits lists all of them. "Coming next" only lists kits the installed theme does not have.

## 0.17.1

Fixes from the first check on core.wolf1987.com (W87 Tema 1.0.0-rc2).

### Fixed
- Activating W87 Tema from Appearance > Themes now saves a restore point too, so it can be undone from Tema > Overview.
- Tema screens fit the space next to the WordPress menu and the W87 sidebar (kit cards, the three steps and the search box no longer squeeze).
- The Universal Preview covers the screen fully.
- Theme: pages built on the W87 canvas template (such as W87 Home) keep their own header and full width under Tema, using the new "Tema blank" template; the header fits on phones.

## 0.17.0

W87 Tema screens, built to Vincent's six Tema mockups (3 Dec 2026), with one Universal Preview and restore points for every live change. Ships with the W87 Tema theme 1.0.0-rc1 (internal acceptance build).

### Added
- **W87 Tema** (W87 Core > Tema): Overview, Site Kits, Templates, Patterns, Global Sections, Header & Footer and Theme Settings, all counted from the real theme and site (no sample numbers).
- **Universal Preview**: one dialog for kits, templates, patterns, sections, headers, footers and settings, on desktop, tablet and mobile, in Noto branding or the original design. Previews switch the theme for that single signed request only, are noindex and never change the live site.
- **Explicit activation**: Tema is only activated by the Activate button in Theme Settings. The previous theme and front page settings are saved as a restore point.
- **Restore points** (Overview): theme activation, kit apply and publish, settings publish and header/footer changes can each be undone. The newest 20 are kept.
- **Site Kits**: Creative Agency kit (5 pages, 12 owned images). Applying a kit creates draft pages and puts its images in the Medi folder "Tema kit: Creative Agency"; publishing is a separate step, with an optional front page switch.
- **Theme Settings**: layout, container width, section spacing, corner radius, component and brand switches. Save Draft keeps visitors on the published settings; Publish goes live with a restore point; Discard drops the draft.
- **Header & Footer**: main, transparent and centred headers, columns and minimal footers, staged as native template parts and edited in the Site Editor.
- **Global Sections**: turn a pattern into a synced pattern, see where it is used, and edit it once.
- Native WordPress blocks, patterns and templates are kept throughout. Viza editing is shown as Planned; editing uses the Site Editor until then.

## 0.16.0

W87 Noto, built to Vincent's Noto mockup (3 Dec 2026), and the W87 Ecosystem sidebar.

### Added
- **W87 Noto** (W87 Core > Noto): Brand, Colors, Typography, Assets, Components, Templates, Themes, Export and Settings.
  - Brand: active brand switcher with its banner or logo, palette, Jost typography, brand asset counts from the brand's Medi folder, style kits, quick actions (new brand, import assets, export kit, duplicate) and a system overview, plus Manage Brands (add, make active, delete).
  - Colors: five roles (Primary, Secondary, Accent, Deep, Light) with a picker, hex field and the readable text colour and WCAG contrast ratio for each.
  - Assets: brand name, Medi folder and five logo slots (primary, on dark, mark, favicon, banner) picked from the Media Library and used exactly as uploaded.
  - Export: a brand kit JSON per brand (name, colours, typeface, logo addresses; no secrets or customer data).
  - Settings: Light/Dark/Auto for W87 screens, and the brand favicon as the WordPress Site Icon (opt-in).
  - Templates, theme presets and more style kits show honest empty states: they arrive with W87 Tema.
- **Light** colour token (`--w87-light`, #F3F0FA), the light-mode page colour.

### Changed
- One source of truth: the active brand's colours live in the Site Profile (`branding.colors`); Noto keeps the brand list, logos and folders in `w87_noto`. Lumi and Sona read the colours through W87 Core.
- **Sidebar:** the Command Center sidebar is now the W87 Ecosystem list from the mockup. Core opens to Dashboard, Sites, Projects, Tasks, Clients, Site Health, Reporting, Tools and Settings; Tema, Viza, Forj and Taso are marked Planned; Noto opens to Brands, Style Kits, Assets, Templates and Settings.

## 0.15.0

Medi Convert, built to the mockup Vincent approved on 3 Dec 2026. The W87 WebP&M Converter now lives on the W87 Medi Convert tab, in the Medi design.

### Added
- **Convert tab:** savings and progress meter (images, converted, left to do, kept, failed), Convert library / Pause in the title bar, the latest images with their before and after sizes, and the failures with the converter's reason.
- **Videos card:** phone MP4 + WebM copies per video with Convert, Convert again and Remove copies, Convert all videos, the automatic toggle and the large video upload (up to 4 GB, sent in pieces).
- **Replace originals** (marked optional, with the backup warning), **Settings** (quality slider, new uploads, resized sizes, delivery, images per step), **Server check** with Test delivery, and **Start over**.

### Changed
- One engine, one set of settings: the tab reads the converter's own numbers, saves through its registered `w87c_settings` option and runs its own AJAX actions and `admin.js`. Nothing is converted or stored twice, and the converter still works on its own without W87 Core.
- The sidebar's Convert (WebP+M) item and the Medi section strip open the tab. The old `upload.php?page=w87-converter` address redirects there. An older converter that Medi cannot draw keeps its own page.
- Wording: Medi now says a phone MP4 and a WebM are made for videos (it said MP4 only).

## 0.14.0

Site Reporting, built to the design note and mockups Vincent approved on 2 and 3 Dec 2026. Each site sends its own report to the hub (core.wolf1987.com), so the Sites screen shows real Updates and Health per site. Our own monitoring: no third-party service.

### Added
- **Hub side (Sites screen):** each site card shows its reporting state: Not connected, Waiting for the first report, Reported X ago, or Last report X ago in amber after two days. Details lists the site's WordPress, PHP and W87 Core versions and the plugins with updates. Connect makes a key for a site and shows it once in a dialog with Copy and the two steps; the dialog notices the first report and closes by itself. Make a new key replaces the old one at once; Disconnect forgets the key and the reported numbers.
- The Updates and Health summary cards add up the sites that report ("from 2 of 6 sites").
- **Site side:** new W87 Core > Reporting screen on every site (and a Reporting item in the Command Center sidebar): Reporting on, hub address, connection key, Status, Last report, Next report, Save, Send report now, Disconnect, and the lists of what is sent and never sent. Saving with Reporting on sends a report straight away; after that WordPress sends one twice a day.
- REST: `POST /wp-json/w87/v1/report` (bearer key) and `GET /wp-json/w87/v1/sites/{id}/report` (manage_options).

### Security
- Keys are `w87k_` plus 48 random hex characters. The hub stores only a SHA-256 hash and cannot show a key again. A key never travels in a URL.
- Reports go only over HTTPS (plain HTTP only to localhost, `*.localhost` and `*.test`), never follow redirects, and count as accepted only when the hub answers like a W87 hub.
- The hub refuses a report whose address does not match the site record, more than one report a minute per site, and bodies over 16 KB. Every field is cleaned and capped; anything not on the list is dropped.
- A site that is its own hub stores its report directly, with no request.

### Notes
- Stored on the hub as post meta on the site record (`ws_report_key_hash`, `ws_report`, `ws_reported_at`, `ws_report_key_at`, plus `ws_updates` and `ws_health`). Stored on the site in the option `w87_core_reporting` (not autoloaded). Uninstall removes the option and the schedule; deactivating stops the schedule.
- Includes the gallery tile fix from the Lumi thread: logos and transparent images fit inside their tiles.

## 0.13.0

Lumi galleries from Medi folders, built to the Galleries mockup Vincent approved on 2 Dec 2026. A gallery is a Medi folder: its photos and videos, with a small settings record saved on the folder. No second gallery store.

### Added
- **W87 Medi > Lumi > Galleries** (new Lumi tab): every folder that holds photos or videos, the open gallery as tiles (number, type, duration on videos), and Gallery settings: layout (Grid or Masonry), columns (2 to 6), order (manual, newest, oldest, by title), viewer (site default, Studio, Minimal), show captions, include subfolders, the block and shortcode, Save changes and Open in Library.
- Manual order by drag and drop, by Alt + arrow keys on a focused tile, or from each tile's ⋯ menu. The menu also opens the file in the Library and removes it from the gallery (the file stays in the Media Library).
- Preview in Lumi: opens the gallery in the W87 Lumi viewer, in the chosen mode (needs W87 Lumi 1.1).
- REST: `GET /wp-json/w87/v1/medi/galleries`, `GET` and `POST /wp-json/w87/v1/medi/galleries/{id}` (upload_files).
- Filter for W87 Lumi 1.1: `w87_medi_gallery` (a gallery by folder ID or slug). Action `w87_lumi_admin_viewer` on the Galleries screen.

### Notes
- Settings are stored as term meta `w87_gallery` on the folder. Galleries hold up to 300 items.

## 0.12.0

Sona playlists from Medi folders, built to the Playlists mockup Vincent approved on 2 Dec 2026. A playlist is a Medi folder, so there is no second playlist store: tracks, titles and artwork come from the Media Library, and the only extra data is a small settings record saved on the folder.

### Added
- **W87 Medi > Sona > Playlists:** every folder that holds audio, the open playlist (cover, track count, total length, Play, Shuffle, Add tracks) with its tracks, and Playlist settings: track order (manual, newest, oldest, by title), use as site player playlist (administrators only), autoplay next track, include subfolders, the block and shortcode to place it, Save changes and Open in Library.
- Manual order by drag and drop, by Alt + up or down arrow on a focused track, or from each track's ⋯ menu (move to top, up, down, bottom). The menu also opens the track in the Library and removes it from the playlist (the file stays in the Media Library).
- Play and Shuffle preview the playlist in the admin page only.
- New playlist folder from the Playlists column.
- REST: `GET /wp-json/w87/v1/medi/playlists`, `GET` and `POST /wp-json/w87/v1/medi/playlists/{id}` (upload_files; the site player choice needs manage_options).
- Filters for W87 Sona 0.2: `w87_medi_playlist` (a playlist by folder ID or slug) and `w87_sona_site_playlist` (the site player's playlist). A deleted folder stops being the site playlist.
- Library links accept `&folder=ID` to open a folder.

### Notes
- Settings are stored as term meta `w87_playlist` on the folder; the site player choice is the option `w87_medi_site_playlist`.
- Playlists hold up to 300 tracks.

## 0.11.0

Sites, Projects and Tasks screens, built to the mockups Vincent approved on 2 Dec 2026. They sit inside the Command Center frame (same sidebar and header) and read and write the same `ws_site`, `ws_project` and `ws_task` records, so there is still one data model.

### Added
- **Sites** (W87 Core > Sites): summary cards, status filter chips, search, and a card per site with its address, status, open tasks, linked projects, Visit, WP Admin and Edit. Updates and health show only when the site record holds them; otherwise "—" with a note.
- **Projects:** summary cards (active, on track, overdue, completed), status chips, search, project cards with status, days overdue, site, progress bar, due date, linked task counts per column, Open board and Edit, plus a Deadlines panel of open projects and unfinished tasks with due dates.
- **Tasks:** All / Mine / Overdue chips, Site and Project filters, Board and List views, search, due date and checklist on cards, and a Task details panel that edits title, column, due date, site, project, assignee and notes in place. Filters work without JavaScript.
- `POST /wp-json/w87/v1/tasks/{id}` now also accepts `title`, `site`, `project`, `assignee`, `due` and `notes`; site and project must be records of the right type.
- Icons: pen, x, warn.

### Changed
- Sidebar links, stat cards and tiles for Sites, Projects and Tasks open the new screens. Each screen links to the plain WordPress list for bulk edits.
- The shared sidebar and header are template parts, used by the dashboard and the new screens.
- Screens in the Command Center frame get the `w87-cc-frame` body class.

## 0.10.1

### Fixed
- Command Center on laptop widths (about 1280 to 1500 px, as seen on core.wolf1987.com): the header tools, the Task Board head and the column titles stay on one line.

## 0.10.0

The Command Center's Studio view rebuilt to Vincent's Command Center mockup (2 Dec 2026). Every number is counted from the site itself; trend arrows from the mockup are left out because there is no history to compare against yet. The Client view is unchanged.

### Added
- **Studio dashboard:** sidebar (Dashboard, Sites, Projects, Tasks, Media Library, Clients, Site Health, W87 Tools, Settings, version card with health state), welcome header with search, client preview, updates bell and account, a hero with Vincent's neon wolf skyline art (unaltered), five stat cards (Connected Sites, Active Projects, Open Tasks, Plugin Updates, System Health), five workspace tiles, Project Overview donut, Quick Actions, a four-column Task Board and the W87 Ecosystem strip. Light, Dark and Auto follow Site Profile.
- **Sites, projects and tasks (`Workspace`):** reads the existing `ws_site`, `ws_project` and `ws_task` records with their field names unchanged (one data model with wolf1987.com). Where no other plugin registers these types, Core registers them (administrators only, not public) with a Details box for status, progress, site, project, assignee and due date. Drafts are not counted.
- **Task Board checkbox:** marks a task Done, or moves it back to To Do, through `POST /wp-json/w87/v1/tasks/{id}` (needs Studio access and permission to edit that task).
- **System Health** uses WordPress's own Site Health result and the same scoring as the Site Health screen; it shows "Not checked yet" until WordPress has run the check.
- Icons: globe, tasks, puzzle, pulse, bell, headset, refresh, wrench, box, kanban, arrow, folder-plus, calendar, image, zap, upload, monitor.

### Changed
- Modules, diagnostics and activity from earlier versions sit in a folded section under the ecosystem strip.
- The Command Center no longer inherits the admin shell's 26 px left padding.

### Fixed
- `UI::icon()` ignores letter case, so the WordPress icon shows again (coding standards had rewritten its name).

## 0.9.1

### Added
- **Appearance switch on W87 Core > Site Profile:** Light, Dark or Auto for every W87 screen. Until now it could only be set through a profile import.

### Changed
- **The Medi Library and Medi Settings now live on the W87 Medi page** (`admin.php?page=w87-core-medi&tab=library` and `&tab=settings`), so the sidebar keeps W87 Medi open and lights Media Library while you are there. The 0.9.0 address `page=w87-core-library` redirects.
- Denser toolbar, panels and tiles on screens up to 1500 px wide, so the toolbar stays on one line and more tiles fit.

## 0.9.0

W87 Medi built to Vincent's approved Media Library mockup. The sidebar is unchanged. Shared tokens and components only; the shell and the redirects are still off by default.

### Added
- **Medi section strip on every Medi screen:** Lumi (Photos & Video), Sona (Audio & Podcasts), Library (All Media), Convert (WebP + More) and Settings (Medi Options), each with icon, label and caption. The active section is a gradient pill with a soft neon glow. The strip also sits above the converter page.
- **Medi Library:** every file in one browser (images, video, audio and documents), at `admin.php?page=w87-core-library`. It has no sidebar entry of its own; it is reached from the strip.
- **Header search with ⌘K / Ctrl+K**, searching the current screen as you type.
- **Tiles like the mockup:** type badge (PNG, JPG, MP4, MP3…) and duration on the image, play marker on video, a play button on audio, a neon waveform for audio without a poster, and an early video frame when a video has no poster.
- **Toolbar:** select all, Sort, View (Small, Medium, Large), item count, and Tiles, List, Tiles with names and Focus (hides both side panels) buttons. Items per page moved next to the pager.
- **Folder panel:** All Media and Not in a folder on top, a collapsible My Folders tree, count pills, a collapse button in the panel head, and a New Folder button.
- **Details inspector:** large preview, file facts, Details / SEO / Usage tabs, label-and-field rows, a full-width Save Changes button and a ⋯ menu (Edit in WordPress, Open file, Copy URL).
- Icons: camera, wave, search, expand, collapse, dots, cards, file.

### Changed
- Lumi's own tabs are Gallery, Videos and Favicon; Convert and Settings live in the strip. Old `&tab=convert` and `&tab=settings` addresses on the Lumi and Sona pages redirect to their new homes.
- The inspector preview uses the large image size.

## 0.8.0

Visual refinement pass against the approved Lumi and Sona mockups. Everything goes through the shared tokens and components; no design plugins and no override layers. The shell and the redirects are still off by default.

### Changed
- **Sidebar logo about 40% smaller** (custom logo 172 → 104 px, default badge 112 → 68 px), with a tighter brand block.
- **Denser Medi screens that use the full width:** smaller gutters, panels and cards; the app no longer leaves an empty right margin.
- **Adaptive thumbnail grid** with Small, Medium and Large sizes (remembered per browser). Tiles fill each row at any width.
- **Collapsible folder panel and details inspector**, from two buttons in the title bar. The inspector also hides itself when nothing is selected, and opens again when you pick a file.
- **W87 product screens draw themselves.** The shell now steps aside (no skin) on every `w87-` screen: Medi, the Lumi and Sona plugin settings and the converter. This fixes the near-invisible "SONA" heading on the Sona settings banner, which the shell skin had turned dark.
- **Dark appearance covers the whole page** of W87 screens, not only the app panel (tokens apply to `body.w87-core-screen`).
- **Converter folded into W87 Medi.** With the converter active, it is listed once, as W87 Medi > Convert (WebP+M), and no longer under Media. Its page and URL are unchanged, and W87 Medi stays highlighted while it is open.

### Added
- `folder` and `inspector` icons in the shared icon set.

## 0.7.1

### Changed
- W87 Medi now holds the Lumi and Sona plugins' settings too (Lumi 1.0.3 and Sona 0.1.2 move their menus under W87 Medi when Core is active), so the sidebar lists each product once.
- Lumi's and Sona's Settings tabs link to the plugin settings when the plugin is active, and Sona's Player tab links to today's player settings.

## 0.7.0

W87 Sona's Audio Library, built on the same Medi browser as Lumi, and both screens brought up to the Medi branding requirements. The shell and the redirects are still off by default.

### Added
- **W87 Medi menu** with W87 Lumi, W87 Sona, Media Library and (when the converter is active) Convert (WebP+M). The gallery moved here from W87 Core > Media Gallery.
- **Sona Audio Library** (W87 Medi > W87 Sona) with Library, Playlists, Podcasts, Player, Metadata (SEO) and Settings tabs.
  - Audio folders with counts of audio files only. Folders are the same labels Lumi uses, so a file can be found from either product.
  - Track cards with the track poster, duration and a play button (one track plays at a time).
  - Track Details: Title, Artist, Album, Genre and Description. Artist, album and genre are saved where WordPress keeps ID3 tags, so the native screens and players see them.
  - Track Poster: the track's featured image, chosen from the Media Library or uploaded, and removable.
  - Metadata (SEO) checks: title that is not the file name, artist, album, description, poster, and a format every browser plays.
  - Playlists, Podcasts, Player and the site-wide Metadata view say plainly what is coming and what works today.
- Folder counts follow the screen: Lumi counts photos and video, Sona counts audio.
- Product accents as shared tokens (`--w87-grad-lumi`, `--w87-grad-sona`): one palette, one design system, a recognisable lead colour per product.

### Changed
- Lumi's Gallery shows photos and video. Documents stay in the Media Library.
- Logos and transparent images (SVG, and PNG or WebP with an alpha channel) show whole instead of cropped. Only the file header is read to tell.
- Light, Dark and Auto appearance come from the Site Profile, as on every other W87 Core screen.

## 0.6.0

The first W87 Medi release: the Lumi media gallery, built from the mockup. The shell and the redirects are still off by default.

### Added
- **Media Gallery** (W87 Core > Media Gallery) with Gallery, Videos, Convert (WebP+M), Favicon and Settings tabs.
- **Virtual folders.** Folders are labels on your media (a private attachment taxonomy). Creating, renaming, nesting, moving or deleting a folder never moves a file or changes a URL. Counts include subfolders, and "Not in a folder" shows unfiled media.
- Grid and list views, search, sort, 24/48/96 per page, select all, bulk move, drag files onto a folder, and permanent delete behind a confirmation.
- Upload Media puts new files straight into the open folder.
- **Details panel** with Details (title, alt text, caption, description), **SEO** (descriptive file name, alt text present and meaningful, under 500 KB, no wider than 2560 px, WebP/AVIF/SVG) and **Usage** (featured images and post content, including block editor and Avada image markers).
- REST routes under `w87/v1/medi`, all requiring `upload_files` and checking `edit_post` per file.
- Styles use only the shared Light/Dark tokens.

### Fixed
- The Comments entry in the shell toolbar menu read "00 Comments in moderation". It now uses WordPress's own sentence.

### Not yet
- Replace file, the converter as a built-in pipeline, and favicon generation (with W87 Noto) come in later Medi releases.

## 0.5.1

### Fixed
- The toolbar menu in the shell header was missing. WordPress empties its toolbar list once the black bar has drawn, so the items are now copied just before that happens.
- The welcome banner heading wraps in balanced lines.

## 0.5.0

Finishes the Shell milestone from the architecture report. The shell and the redirects are still off by default.

### Added
- **The admin bar now lives inside the shell.** When the shell hides the black toolbar, the items that plugins put there (Novamira's status, + New, comments and so on) appear in a toolbar menu in the shell header, so nothing is lost. The skip list and grouping logic is a pure function with tests.
- **Notices inbox.** Admin notices are gathered behind the bell, with a count, next to the updates line. Error notices stay on the page, and so do notices inside forms or marked inline. It is on by default whenever the shell is on, and you can switch it off in W87 Core > Admin Shell.
- **Diagnostics shows the essentials first.** WordPress, PHP, HTTPS, environment and search indexing come first, plus anything that needs attention. The other checks sit behind "Show more details".
- Header menus (account, toolbar and inbox) only open one at a time. Esc closes them, a click elsewhere closes them, and they show visible focus rings.

### Changed
- The Command Center welcome banner is shorter: a one-line heading, a one-line intro and a smaller badge.

### Not yet
- The horizontal W87 wordmark in the banner is waiting for the transparent logo files.
- Dark appearance for the shell is waiting until its remaining fixed colours are on tokens and have been checked on screen.

## 0.4.1

Fixes found while checking 0.4.0 on core.wolf1987.com in Preview mode, and the groundwork for a shared light and dark look. The shell and the redirects are still off by default.

### Fixed
- With the shell on, the Command Center was pushed right by the shell's sidebar space, leaving an empty band on the left. It now fills the page again.
- The Dashboard's "Welcome to WordPress!" heading was dark text on a dark panel under the shell. It is light again.
- A preview could carry over. Opening `?w87cc=preview` while Mode was Off stored a cookie, and that cookie switched the shell on as soon as Mode became Preview. Now nothing is stored unless Mode is Preview.

### Changed
- Preview cookies belong to one account. The cookie holds a per-user token, so someone else signing in on the same browser does not inherit a preview. Cookies from 0.4.0 are ignored.
- The on/off decision (`w87cc_decide`) and the step-aside rules (`w87cc_decide_support`) are now pure functions, covered by unit tests: the mode matrix, preview isolation, recovery switches, every step-aside screen, and the shell and redirect recovery paths kept independent.
- The admin shell reads brand colours, neutrals and the font from Core's `w87-core-tokens` instead of keeping its own copy. Shell-only values (neon cyan, menu width, sidebar gradient) stay in the shell stylesheet.
- Keyboard: Esc closes the account menu (focus returns to it) and leaves the header search.

### Added
- **Shared appearance.** A new profile field `branding.appearance` takes `auto`, `light` (the default) or `dark`. It is additive, so the schema stays at 1. Core adds one body class (`w87-appearance-*`), and `tokens.css` holds the dark neutrals and status colours, so no product needs its own light or dark stylesheet. Dark applies to W87 Core screens in this release; the admin shell follows once its remaining fixed colours are on tokens.
- Profile upgrade and rollback test: it runs the real 0.3.0 schema code against 0.4.1 profiles, in both directions.
- The regression checklist has been rewritten. Each check is tagged Off, Preview or On, and it adds install and rollback for 0.3.0 and 0.4.0, preview isolation, keyboard, admin performance, independent recovery, and a compatibility plan for Avada, WooCommerce and Amelia.

## 0.4.0

The W87 admin shell joins Core. Nothing changes on a site until someone turns the shell on.

### Added
- **Admin shell** (W87 Core > Admin Shell), ported from the Wolf1987 Command Center 1.0.1 plugin: grouped sidebar with line icons, header with search (Cmd/Ctrl + K), update bell and account menu, stat cards from real site data, richer Pages, Posts and Plugins lists, and the transparent six-point SEO check. Page builders, the block editor, the Customizer and W87 Core's own screens keep their own canvas.
- **Off by default.** Modes: off, preview (visit any admin page with `?w87cc=preview`) or on. Ways back: `?w87cc=off` for one browser, the Mode setting, `define( 'W87CC_DISABLE', true );` in wp-config.php, or deactivating Core.
- Settings stay in the `w87cc_settings` option, so a site that ran the standalone Command Center keeps its brand strings and switches. While the standalone plugin is active, the built-in shell stays off and says so on W87 Core screens.
- The welcome line uses the site profile: `site.label` for everyone, `client.welcome` for Client users when set. Profile color overrides reach the shell too.
- Background jobs use Action Scheduler when it is present (it ships with WooCommerce), otherwise WP-Cron. `w87/v1/jobs` reports which one.

### Changed from the standalone Command Center
- Its separate dashboard, the "Command Center" menu entry and the after-login redirect are gone: W87 Core's Command Center and its redirect settings (still off by default) replace them.
- Connected Sites, Projects, Tasks, Clients, Reports and Portfolio Analytics shortcuts, and every link to the older "Universal" plugin, are removed.
- No Google Fonts request: Jost ships with Core. The sidebar uses the round W87 badge, unaltered, until transparent logos arrive.

## 0.3.0 (2026-12-02)

Shared services from the W87 1.0 architecture report. Nothing on the front end changes, and redirects stay off.

### Added
- **Site profile** (`W87\Core\Profile`): one versioned settings document (`w87_profile`, schema 1) for modules, client view, brand colors and font, integrations and kit. Unknown keys are dropped with a warning. Holds no secrets and never includes the redirect settings.
- **W87 Core > Site Profile** screen: download the profile as JSON, import a file or pasted JSON with a full list of changes before anything is saved, and undo the last import (checkpoint in `w87_profile_checkpoint`). Files from a newer schema are refused.
- **Integrations** (`W87\Core\Integrations`): `Adapter` contract (same shape as Lumi 1.0.1's adapters), a registry that refuses duplicate ids, boots only available and enabled adapters on `init`, and skips an adapter that throws. Detection adapters for WooCommerce, Avada, Amelia and The Events Calendar. New Studio card "Integrations" and the `w87_core_register_integrations` action.
- **Design tokens** (`W87\Core\Tokens`): the official palette (#09132F, #C90078, #008FE0, #F84DB3) and Jost in one place. Profile overrides are added to the `w87-core-tokens` style only when they differ. Filter `w87_core_tokens`.
- **Background jobs** (`W87\Core\Jobs`): a queue on one WP-Cron event with a 20 second budget, a lock, three attempts and pruning of old finished jobs. Handlers register on `w87_core_job_handlers`. The option is not autoloaded.
- **Migrations** (`W87\Core\Migrations`): named steps that run once, in order, from the upgrade routine. First step creates the profile with defaults.
- REST: `GET w87/v1/integrations`, `/jobs`, `/profile` (Studio); `POST /profile/preview`, `/profile/import`, `/profile/restore` (`manage_options`).
- Unit tests for every new service, plus template and boot smoke tests (49 tests).

### Changed
- Product detection uses the official names: Lumi, Sona, WebP&M Converter, Tema, Viza, Medi, Noto, Forj, Taso. Medi, Noto and Forj are listed as planned Core modules; W87 Taso (booking) as a planned plugin. Retired header values (`theme`, `visual-builder`, `forge` and others) still match.
- `uninstall.php` also removes the profile, checkpoint, jobs and migration records and the scheduled job event.

## 0.2.0 (2026-11-30)

### Added
- Command Center rebuilt as services under the `W87\Core` namespace, with a small autoloader and no third-party runtime dependencies.
- Studio and Client experiences based on WordPress capabilities. Studio: `manage_options`. Client: `edit_posts` without `manage_options`. Both are filterable (`w87_core_studio_capability`, `w87_core_client_capability`).
- Virtual capabilities `w87_view_command_center` and `w87_view_studio`, granted at runtime. No roles are changed in the database. An explicit grant or denial on a role wins.
- Module registry (`w87_core_register_modules`) with a `Module` interface, an `AbstractModule` base and a `CallbackModule` helper. Each module renders inside an error guard.
- Product detection for W87 Lumi, Sona, Theme and Visual Builder via a `W87 Product:` plugin or theme header, with known folder names as a fallback. Reports active, installed but inactive, not installed, needs update or planned. Never installs or activates anything.
- Real WordPress figures: published and draft pages and posts, media, pending comments, users, your drafts, recently changed content, available updates and WordPress's own Site Health result. "Not checked yet" where WordPress has no value.
- Read-only System Diagnostics for Studio users.
- REST routes `w87/v1/overview` (Command Center access) and `w87/v1/modules`, `/products`, `/system` (Studio only).
- Dashboard and login redirects to the Command Center. **Both off by default.** Settings screen at W87 Core > Settings.
- Ways back to native WordPress: `?w87_native=1`, a WordPress Dashboard link, a per-user "classic Dashboard" profile option, the settings switch, `define( 'W87_CORE_DISABLE_REDIRECTS', true );`, or deactivating the plugin.
- W87 Admin Design System: `tokens.css`, `components.css`, `command-center.css` (style handles `w87-core-tokens`, `w87-core-components` for W87 products). Jost bundled locally.
- Official round W87 badge, used unaltered, as a temporary logo.
- `uninstall.php` removes only W87 Core options and user meta.
- Unit tests (PHPUnit with Brain Monkey) and a manual regression checklist.

### Changed
- Admin page slug `w87-command-center` renamed to `w87-core` so it cannot clash with the W87 Command Center admin theme. The old URL forwards when no other plugin owns it.
- Layout follows the approved Studio Command Center mockup.
- Brand colours set to the handoff values (`#09132F`, `#C90078`, `#008FE0`, `#F84DB3`).

### Removed
- Google Fonts request. Jost now ships with the plugin.
- The "W87 Hospitality" planned card.
- The text monogram that imitated the logo.

## 0.1.0

- First development foundation: one Command Center screen, Studio and Client preview, content counts, Lumi and Sona detection by plugin path.
