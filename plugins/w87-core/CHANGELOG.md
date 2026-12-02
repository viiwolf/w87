# Changelog

All notable changes to W87 Core. Versions follow semantic versioning.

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
