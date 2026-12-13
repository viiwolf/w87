=== W87 Core ===
Contributors: wolf1987
Tags: admin, dashboard, command center
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.30.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The Wolf 1987 Command Center and the shared services W87 products build on.

== Description ==

W87 Core adds the W87 Command Center to WordPress. It works with any theme and never changes the front end.

* Studio view for administrators, Client view for content editors.
* Real WordPress figures only. Nothing is invented or estimated.
* Detects W87 products (Lumi, Sona, Tema, Viza, Medi, Noto, Forj, Taso) without needing them.
* One site profile with export, import preview and undo.
* Optional W87 admin shell for all of wp-admin, off until you turn it on.
* Integrations, design tokens and background jobs for W87 products.
* Optional Dashboard and login redirects, off until you turn them on.
* Native WordPress is always one click away.

== Installation ==

1. Plugins > Add New > Upload Plugin, choose `w87-core-0.3.0.zip`, Install Now.
2. If an older version is installed, choose "Replace current with uploaded". WordPress keeps a temporary copy of the old version during the replace.
3. Activate. Open W87 Core > Command Center.
4. Optional: W87 Core > Settings to turn on the Dashboard and login redirects.

Rollback: upload the 0.2.0 zip the same way and choose "Replace current with uploaded". 0.2.0 ignores the options 0.3.0 adds (w87_profile, w87_profile_checkpoint, w87_core_jobs, w87_core_migrations).

== Frequently Asked Questions ==

= How do I get the normal Dashboard back? =

Open `/wp-admin/index.php?w87_native=1`, tick "Use the classic WordPress Dashboard" on your profile, switch the redirects off in settings, or add `define( 'W87_CORE_DISABLE_REDIRECTS', true );` to wp-config.php.

= Who sees the Studio view? =

Users with `manage_options`. Users with `edit_posts` see the Client view. Others keep native WordPress.

== Changelog ==

= 0.30.3 =
* Forj: send a saved package straight to a connected site (Forj > Build package > Send). It waits in that site's Release review; nothing changes there until someone reviews and deploys it as drafts.
* Forj > Release review lists packages sent to this site, with Review and Remove.
* Sends are signed with the connection key over the package's SHA-256, so a package cannot be swapped on the way. Only HTTPS addresses (or local test sites) are sent to.

= 0.30.2 =
* Phone menus are always full screen: the "Simple list" choice is gone from Tema → Theme Settings → Header.

= 0.30.1 =
* Site Updates: themes sent together with plugins are no longer skipped; the log reports what really got installed.

= 0.30.0 =
* Tema → Theme Settings → Header: the header stays on top or scrolls away, and the phone menu opens full screen or as a simple list.

= 0.29.1 =
* Code-standards fixes only; no visible change.

= 0.29.0 =
* Tema kits can be limited to named sites. A kit whose kit.json lists "sites" appears (and can be applied or published) only on those addresses; www. and http(s):// are ignored. The Corporate kit, modelled on KollerSearch.com, is now only for kollersearch.com and staging.wolf1987.com.

= 0.28.1 =
* Site Updates: a site could keep seeing an older release after a new zip was uploaded, because a cache in front of the hub answered with the earlier offer. The hub now marks offers as never-cache, each package link carries its version, and sites ask with a fresh address every time.

= 0.28.0 =
* Site kits can bring a third template part, "post" (post.html), the body of Tema's single post template. A kit that is already published gets a new part like this once, after Tema or Core updates, unless the site already has its own; the earlier state stays a restore point.

= 0.27.0 =
* Site kits can set up the backend when published: a menu of kit pages (used by the kit's header and footer), post categories, and the client Command Center (template, texts and quick actions, restorable from Settings > Backup).

= 0.26.0 =
* Site kits can bring a stylesheet (kit.css), loaded on the whole site once the kit is applied.
* Kit pages written in W87 Viza open in Viza straight away.

= 0.25.0 =
* Site Updates (hub): upload W87 plugin and theme zips once, choose connected sites (or all), and update them. "Update now" asks each site to check straight away.
* Updates from the hub (each site's Reporting screen): Off (default), Show in Updates, or Install automatically. Only W87 items already on the site are updated, and each zip is checked against the hub's SHA-256 first.
* Reports now include the installed W87 plugin and theme versions, so the hub shows which sites are up to date.

= 0.24.0 =
* Client Command Center templates, each with its own version: Classic 1.0.0 (unchanged default) and Guided 1.0.0 (modelled on the Koller Search Command Center). The choice and all per-client settings now live in the site profile, so they export, import, preview and restore with it; 0.23.0's setting moves over by itself.
* Guided keeps the WordPress menu, hides any quick action a person cannot use or whose content type is missing, uses Noto colours and logo with the W87 defaults, and links to the native WordPress Dashboard.
* Profile change previews list each quick action instead of "Array".

= 0.23.0 =
* Guided client Command Center, modelled on the Koller Search Command Center: a welcome banner with the brand logo, quick actions for this site's own content, a four-step safe editing guide for the page builder the site uses (Viza, Elementor or the block editor), a live overview (status, counts, builder, last Forj backup) and a tip box. Choose Classic or Guided, and change the wording, under Settings > General > Client Command Center.

= 0.22.1 =
* Sharing tags: og:image:type now names the type of the file actually served. A PNG upload that a converter replaced with WebP was reported as PNG.

= 0.22.0 =
* Search and sharing tags: the page title, meta description, and the Open Graph and Twitter tags that set the text and picture shown when a page is shared. Each page can have its own (_w87_seo_title, _w87_seo_description, _w87_seo_image); otherwise Core uses the SEO fields an earlier Avada install left on the page, then the excerpt and featured image, then the site-wide defaults (w87_core_seo_description, w87_core_seo_image). Off when Yoast, Rank Math, AIOSEO, SEOPress or The SEO Framework is active.

= 0.21.0 =
* Design system effects 2026.12.06.1: primary buttons use the one action gradient, cards show the Neon Orbit ring on hover and keyboard focus (still when the system asks for reduced motion), and the wordmark gradient is a shared token.

= 0.20.0 =
* Forj site tools (whole-site packages, backups with undo, connected sites, site release review) are now part of Core, merged from the W87 Forj plugin. Deactivate that plugin after updating.

= 0.19.0 =
* New: W87 Forj (Overview, Build package, Release review, History). Package a site setup (profile, Noto brand and logos, Tema settings, chosen pages and images) and deploy it to the next site as drafts, with checks, a restore point and Undo.

= 0.18.6 =
* Settings > Admin Shell: the On for everyone, Preview only and Off buttons sit on one row, as in the mockup.
* Screens under W87 Medi, including Lumi and Sona settings, get the dark page background in Dark and Auto.

= 0.18.5 =
* Includes everything in 0.18.4, plus the 0.17.8 changes below that 0.18.x was built without.
* New W87 Core > Settings screen with General, Admin Shell, Products, Backup and Help tabs. The old Site Profile and Admin Shell screens open the matching tab.
* Use WordPress default appearance: one switch gives the whole site plain WordPress screens (Admin Shell off) without losing the shell settings.
* Projects can be linked to a W87 product and given a website label (Planned, In development, In testing, Experimental, Live on this site, In use on our sites, Released). Status pills on the website marked with that product follow the project, so the site updates as the work moves.

= 0.18.4 =
* The W87 Ecosystem sidebar is gone from every Command Center screen. The main sidebar on the left keeps all the W87 navigation, and each screen gets the full width.

= 0.18.3 =
* Hide the duplicate W87 Ecosystem sidebar on Tema Builder; Viza provides its own editor navigation. Other Tema screens retain the sidebar.

= 0.18.2 =
* The W87 Ecosystem sidebar is back on every Command Center screen (undoes 0.18.1).
* Dashboard W87 Ecosystem: Tema and Viza with their versions, Noto alongside Medi as "In Core", and More Tools counts only what is really planned (Forj and Taso).
* Tema's tabs stay on one row with the Builder tab added.

= 0.18.1 =
* One sidebar: with the W87 admin shell on, Command Center screens no longer draw their own W87 Ecosystem sidebar, so the page gets the full width.

= 0.18.0 =
* Ready for W87 Viza: with the Viza plugin active, Tema gets a Builder tab, kit pages and the Pages list get "Edit in Viza", and Viza in the sidebar opens the Builder instead of showing Planned.

= 0.17.7 =
* Tema > Theme Settings has a Site contact email. W87 Tema 1.0.0 shows it in the footer and contact sections, and every kit you apply uses it instead of the sample address.

= 0.17.6 =
* Undoing a kit now undoes everything it changed: its publish and the header and footer it set (unless you picked another header or footer since).
* A kit card shows Publish once its pages are drafts, and opens straight at the publish box.
* Published kit pages keep tidy addresses: when a page such as "home" already exists, the kit's page becomes "restaurant-home", not "home-2".
* The sidebar's View Portfolio card links to https://wolf1987.com/portfolio/ by default.

= 0.17.5 =
* Use Kit on a kit card now applies the kit (after a quick confirm): its pages are added as drafts and its images go to Medi. You land on that kit, ready to check and publish.

= 0.17.4 =
* Every kit brings its own header button and footer, shown in the preview and set when you publish the kit (with restore points). No more white strip between header, page and footer.

= 0.17.3 =
* Supports the new W87 Tema Child theme for a site's own CSS and code. When it is installed, Tema's Activate button uses it.

= 0.17.2 =
* All eight W87 Tema site kits: Creative Agency, Wellness, E-commerce, Hospitality, Restaurant, Transportation & Tourism, Music & Entertainment, and Photography & Visual Arts.

= 0.17.1 =
* Activating W87 Tema from Appearance > Themes now also saves a restore point. Tema screens fit next to both sidebars, and the preview covers the screen.

= 0.17.0 =
* W87 Tema: Overview, Site Kits, Templates, Patterns, Global Sections, Header & Footer and Theme Settings, built to Vincent's Tema mockups, with one Universal Preview (desktop, tablet, mobile; Noto or original design) that never changes the live site.
* Tema is only activated from its Activate button. Every live change (activation, kits, settings, header and footer) saves a restore point you can undo from Overview.
* First site kit: Creative Agency, applied as draft pages with its images in a Medi folder.

= 0.16.0 =
* W87 Noto: brands, palette, typography, logos and brand kits in one place, built to Vincent's Noto mockup. The active brand colours every W87 screen through the Site Profile. Templates, theme presets and more style kits show honest "arrives with W87 Tema" notes.
* New W87 Ecosystem sidebar on every Command Center screen: Core (with Dashboard, Sites, Projects, Tasks, Reporting and more), Tema, Viza, Forj and Taso marked Planned, Medi, Lumi, Sona and Noto.

= 0.15.0 =
* Medi Convert: the WebP&M converter now opens on the W87 Medi Convert tab in the Medi design: savings and progress, latest images, videos (phone MP4 + WebM, large uploads), Replace originals, settings, server check and start over. Same engine and settings as before; the old converter address opens the tab.

= 0.14.0 =
* Site Reporting: each site sends core its updates waiting, Site Health and versions twice a day, over HTTPS with its own key. The Sites screen shows real Updates and Health per site, when each site last reported, and a Connect dialog. New W87 Core > Reporting screen on every site.

= 0.13.0 =
* Lumi Galleries: a gallery is a Medi folder. Order by dragging, choose Grid or Masonry, columns, viewer and captions, preview in Lumi, and place it with the W87 Lumi Gallery block or [w87_lumi folder="..."] (W87 Lumi 1.1).

= 0.12.0 =
* Sona Playlists: a playlist is a Medi folder. Order tracks by dragging, choose the site player playlist, autoplay and subfolders, and place a playlist with the W87 Sona Playlist block or [w87_sona folder="..."] (W87 Sona 0.2).

= 0.9.1 =
* Appearance switch (Light, Dark, Auto) on the Site Profile screen. The Medi Library and Settings live on the W87 Medi page so the sidebar stays highlighted. Denser layout on laptop screens.

= 0.9.0 =
* W87 Medi built to the approved Media Library mockup: section strip (Lumi, Sona, Library, Convert, Settings) on every Medi screen, an all-media Library, header search, mockup tiles, toolbar, folder panel and details inspector. Sidebar unchanged.

= 0.8.0 =
Visual refinement pass: denser Medi with collapsible panels and thumbnail sizes, smaller sidebar logo, dark page around W87 screens, converter folded into W87 Medi. See CHANGELOG.md.

= 0.7.1 =
Links to the Lumi and Sona plugin settings from W87 Medi. See CHANGELOG.md.

= 0.7.0 =
W87 Medi menu, Sona Audio Library (track details, poster, play, metadata checks), logos shown whole in Lumi. See CHANGELOG.md.

= 0.6.0 =
Lumi media gallery: virtual folders, grid and list views, bulk actions, details with SEO and usage. See CHANGELOG.md.

= 0.5.1 =
The toolbar menu in the shell header now shows its items.

= 0.5.0 =
Admin bar inside the shell, notices inbox, diagnostics essentials first, shorter welcome banner. See CHANGELOG.md.

= 0.4.1 =
Fixes from the 0.4.0 check (Command Center layout under the shell, welcome panel contrast, preview cookie carry-over), per-user preview cookies, shared light/dark appearance tokens. See CHANGELOG.md.

= 0.4.0 =
W87 admin shell built in (off by default); background jobs on Action Scheduler when available. See CHANGELOG.md.

= 0.3.0 =
Site profile, integrations, design tokens, background jobs, migrations, official product names. See CHANGELOG.md.

= 0.2.0 =
See CHANGELOG.md.

= 0.1.0 =
First development foundation.
