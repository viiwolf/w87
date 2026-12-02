=== W87 WebP&M Converter ===
Contributors: wolf1987
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv2 or later

Converts the existing Media Library and new uploads to WebP. Originals are never modified.

== How it works ==

* Every JPEG/PNG (full size, pre-scaled original and every thumbnail size) gets a sibling copy: photo.jpg -> photo.jpg.webp
* Originals and all image URLs stored in pages, Avada layouts and WooCommerce products stay exactly the same.
* Browsers that support WebP receive the .webp file automatically:
  - Apache / LiteSpeed: a rule in wp-content/uploads/.htaccess
  - Nginx: image links are rewritten in the page HTML
* If the WebP would be larger than the original, it's discarded and the original is kept.
* Deactivating the plugin removes the .htaccess rule instantly, so the site falls back to originals.

== Replace mode (1.1.0) ==

Media > W87 WebP&M Converter > "Replace originals with WebP":

* photo.jpg becomes photo.webp in the Media Library (file, all sizes, metadata, MIME type).
* Every link in posts, pages, Avada layouts, post meta, term meta and options is updated
  (serialized and JSON-escaped data handled safely).
* Originals are MOVED to wp-content/uploads/w87c-originals/ and can be restored with one click.
* "Delete backed-up originals" frees the disk space permanently (no restore after that).
* Apache/LiteSpeed: old .jpg/.png links (external sites, theme files) 301-redirect to the .webp.
* New uploads can be set to "Replace the original with WebP" under Settings.
* Avada, LiteSpeed, WP Super Cache and WP Rocket caches are cleared after each run.

Not covered: image URLs hardcoded in theme/plugin files (CSS, PHP). On Apache/LiteSpeed
these are redirected; on Nginx, update them by hand.

== Smaller resized sizes (1.5.0) ==

Settings > "Resized sizes": when on (the default), WordPress saves the thumbnails and
resized sizes of NEW uploads directly as WebP, using the Quality setting. The uploaded
original is kept and still gets its WebP copy. Images already in the library are not changed.
Only active when the server's image editor can write WebP.

== Using it ==

1. Upload and activate. Coming from 1.x: activate 2.0.0; the earlier copy is turned off and its data carried over.
2. Media > W87 WebP&M Converter > Convert library. Keep the tab open; pause any time.
3. Click "Test delivery".
4. Purge any page cache / CDN cache.

== Notes ==

* Behind Cloudflare or another CDN, make sure the CDN respects "Vary: Accept" or use the Page HTML rewrite mode.
* Don't run it alongside another WebP plugin (ShortPixel, Imagify, LiteSpeed image optimization, etc.).

== Changelog ==

= 2.0.1 =
* The admin screen now uses the shared W87 design tokens (Jost, W87 palette, cards and buttons), with W87 brand fallbacks when W87 Core is not installed. With W87 Core it follows the Light, Dark and Auto appearance. No change to how images are converted.

= 2.0.0 =
* Every name now uses W87: plugin folder w87-converter, settings, image records, backup folder (uploads/w87c-originals), the uploads/.htaccess rule and the admin page (Media > W87 WebP&M Converter).
* One-time upgrade on first load: settings, image and video records, backed-up originals, the server rule and the scheduled video check carry over from 1.x. Nothing in the Media Library changes. If the backup folder cannot be renamed, the earlier one keeps being used.
* Turns off a 1.x copy of the plugin if it is still active, and old links to the converter screen still open it.
* An ffmpeg path set in wp-config.php under the 1.x constant name still works; W87_CONVERTER_FFMPEG is the new name.
* Rollback: run `wp eval 'W87_Converter_Migration::reverse();'`, then install 1.5.1.

= 1.5.1 =
* Fix: WebP files, replaced images and new uploads are now always web-readable (0644 minimum). On hosts with 0711 upload folders they were saved as 0600 and returned 403.
