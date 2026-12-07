=== W87 Lumi ===
Contributors: wolf1987
Tags: lightbox, gallery, video, avada, woocommerce
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Visual media engine for WordPress: one viewer for images, video and mixed galleries, with Studio and Minimal modes and page rules.

== Description ==

W87 Lumi opens images, self-hosted video, YouTube and Vimeo in one fast, accessible viewer.

* Studio Mode: branded header, zoom, fullscreen, slideshow, captions, counter and a thumbnail strip with video badges.
* Minimal Mode: distraction-free; close, arrows, caption and counter only.
* Page rules: choose Studio or Minimal per page, with an optional Minimal-on-phones rule.
* Optional Avada and WooCommerce adapters; works on any theme without them.
* [w87_lumi] shortcode for mixed galleries, data-lumi attributes, a JavaScript API.
* No jQuery or libraries.

Full documentation: README.md and docs/SETTINGS.md inside the plugin folder.

== Installation ==

1. Upload the zip under Plugins > Add New > Upload Plugin and activate.
2. Open W87 Lumi in the admin menu.
3. On Avada sites, enable Integrations > Avada > Replace the Avada lightbox.

== Changelog ==
= 1.1.3 =
* Internal: the settings framework and the admin design system now come from W87 Kit 0.1.0, bundled inside Lumi (kit/). No change to what you see or how settings save.

= 1.1.2 =
* Dark appearance: section headings in the code examples are readable.

= 1.1.1 =
* With W87 Core active, the Lumi settings screen follows the Light, Dark or Auto appearance chosen in W87 Core > Settings. Without Core it stays light.
* Switches use the shared W87 switch style.

= 1.1.0 =
* Galleries from W87 Medi folders (needs W87 Core 0.13 or later): `[w87_lumi folder="slug"]` and the new "W87 Lumi Gallery" block. Order, layout, columns, viewer and captions come from the gallery's settings in W87 Medi > Lumi > Galleries.
* New Masonry layout: `layout="masonry"` on [w87_lumi].
* "Preview in Lumi" on the Galleries screen opens this viewer.
* Without W87 Core nothing changes, and the block is not offered.

= 1.0.3 =
* With W87 Core 0.7 or later active, Lumi's settings move under W87 Medi > Lumi Settings instead of a second top-level menu. Without Core nothing changes.

= 1.0.2 =
* Wording only: no more old brand names in the admin.

= 1.0.1 =
* Thumbnail strip is centred when it doesn't need to scroll.
* Browser tab title shows the open settings tab.

= 1.0.0 =
* First release; replaces the earlier lightbox plugin (settings imported automatically).
