=== W87 Sona (Experimental) ===
Contributors: wolf1987
Tags: audio player, music, persistent player, seamless playback, playlist
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Experimental seamless audio player. A persistent player docked at the bottom of the screen keeps playing while visitors move between pages.

== Description ==

Proof of concept by Wolf 1987. Not a commercial release.

* Persistent player: artwork, title, artist, play, pause, previous, next, shuffle, repeat, seek, time, volume, playlist, minimise.
* Seamless playback across pages, with working address bar, page titles and back/forward buttons.
* Checkout and account pages always load normally.
* Themes: W87 Signature, Dark, Light, Minimal. Custom colours, gradients, typography, height, opacity, radius, glow, control visibility, W87 or client branding.
* Live appearance preview in the admin, with a phone view.
* Includes the W87 WebP&M Converter 2.0.0 media converter.

See README.md for architecture decisions, limitations and deviations from the mockups.

== Changelog ==

= 0.2.2 =
* Dark appearance: section headings in the code examples are readable.

= 0.2.1 =
* With W87 Core active, the Sona settings screen follows the Light, Dark or Auto appearance chosen in W87 Core > Settings. Without Core it stays light.
* Switches use the shared W87 switch style.

= 0.2.0 =
* Playlists from W87 Medi folders (needs W87 Core 0.12 or later). A playlist is a Medi folder: its audio files, in the order set in W87 Medi > Sona > Playlists.
* New "W87 Sona Playlist" block and `[w87_sona folder="slug"]` shortcode (also on `[w87_sona_button]`).
* The site player can play a Medi playlist; Sona's own default playlist is used when none is chosen.
* A playlist with "Autoplay next track" off stops after each track.
* Without W87 Core nothing changes: the default playlist, shortcodes and player work as before, and the block is not offered.

= 0.1.2 =
* Bundled converter updated to 2.0.1 (admin screen on the shared W87 design tokens).
* With W87 Core 0.7 or later active, Sona's settings move under W87 Medi > Sona Settings instead of a second top-level menu (same page and URL). Without Core nothing changes. Filter `w87_sona_in_medi` to opt out.

= 0.1.1 =
* Bundled converter updated to W87 WebP&M Converter 2.0.0 (W87 names; data saved by 1.x is carried over automatically).

= 0.1.0 =
* First experimental prototype.
