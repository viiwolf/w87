=== Wolf1987 Command Center ===
Contributors: wolf1987
Tags: admin theme, dashboard, white label, admin menu, branding
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A branded WordPress admin: dark command sidebar, skyline header, live stat cards, richer Pages and Plugins screens and a Command Center dashboard.

== Description ==

Wolf1987 Command Center restyles the whole of wp-admin without replacing any WordPress screen. Every menu item, capability check, list table and form still comes from WordPress; the plugin groups, re-skins and adds information on top.

* Grouped sidebar (Command, Manage, Analytics, WordPress, Configure) with line icons, brand block and promo card.
* Skyline header with search (Cmd/Ctrl + K), update bell and account menu on every screen.
* Stat cards built from real site data: page and post counts with 8-week sparklines, plugin totals, updates and auto-updates.
* Pages and Posts: thumbnail, author avatar, template, status pill, last-modified date and a transparent six-point SEO check.
* Plugins: icons from WordPress.org, version and status columns, switch-style auto-update toggles, styled update notices.
* Command Center dashboard: connected sites, project overview, quick actions, task board and analytics. Sites, projects and tasks read from the Wolf Shark Universal records (ws_site, ws_project, ws_task) when present. Anything without a data source is shown as "Not connected yet", never as sample numbers.
* Page builders and the block editor keep their own canvas: the header and content skin step aside on Avada, Fusion Builder, Elementor, the Site Editor and the Customizer.

== Turning it off ==

From gentlest to strongest:

1. Add ?w87cc=off to any admin URL. Only that browser sees the native admin until it visits ?w87cc=on.
2. Settings > Admin Theme > Mode: Off (or Preview only, then visit ?w87cc=preview to see it).
3. Add define( 'W87CC_DISABLE', true ); to wp-config.php.
4. Deactivate the plugin.

== Rebranding for a client ==

Settings > Admin Theme holds every brand string: brand name, sidebar caption, logo (Media Library ID), welcome line, sidebar card, support link and footer text. Developers can also filter w87cc_menu_groups, w87cc_menu_icons, w87cc_screen_context, w87cc_screen_support, w87cc_list_types, w87cc_has_records and w87cc_enabled.

== Credits ==

Line icons follow the Lucide icon set (https://lucide.dev), ISC License.
Fonts: Jost and Alata from Google Fonts (SIL Open Font License).

== Changelog ==

= 1.0.1 =
* List tables: long titles no longer collapse or overlap; minor columns step aside on narrower screens.
* Plugins: names wrap to two lines beside their icon, long descriptions get Show more.
* Bundled Wolf 1987 logo as the default sidebar logo.

= 1.0.0 =
* First release.
