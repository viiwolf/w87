# W87 repository changelog

## W87 Kit 0.1.0 and Lumi 1.1.3 (6 Dec 2026)

- New `packages/w87-kit`: the shared code from the approved architecture, named W87 Kit so it is never confused with W87 Core.
  - Settings store, admin screen building blocks, page search, and the W87 Admin Design System stylesheet and script.
  - Extracted from Lumi 1.1.2.
- Each product carries its own copy:
  - `tools/kit.sh` writes it, renaming the namespace to `W87\<Product>\Kit` and setting the text domain to the product's.
  - No product depends on another plugin, and two products can carry different Kit versions on one site.
  - `tools/kit-products.txt` lists the products; today that is Lumi.
- W87 Lumi 1.1.3: built on its Kit copy.
  - All 30 settings-screen screenshots are pixel-identical to 1.1.2: 5 tabs; Lumi alone, with Core light and with Core dark; 1440 and 782 px.
  - Admin behaviour (19 checks, alone and with Core), the front-end viewer (25), phone (11) and WooCommerce (3) suites pass as on 1.1.2.
  - Migration and lifecycle results are identical.
- CI: `composer kit-check`, `composer cs-kit` and `composer test-kit` (10 unit tests).
- Next: Sona moves onto Kit; then the converter.
- No change to W87 Core, Sona, the converter, Viza or the themes. Not released to any live site.

## W87 Viza 0.3.0, built to the mockup (3 Dec 2026)

- W87 Viza 0.3.0: the builder screen rebuilt to Vincent's nine Viza mockups (top bar, page bar, rail, Page tools, Navigator, Settings, canvas toolbar). Roomy Studio on wide windows, Canvas First below 1280px. Follows Core's Light/Dark/Auto. Same [w87_*] storage and REST routes as 0.2.2; no data changes. See plugins/w87-viza/readme.txt.
- Mockups: project files w87-platform/viza-mockups/vincent/.
- No Core change.

## No more WolfShark names (2 Dec 2026)

- W87 WebP&M Converter 2.0.0: folder `w87-converter`, classes `W87_Converter*`, settings `w87c_*`, image records `_w87c_*`, backups in `uploads/w87c-originals`, server rule marker "W87 Converter", admin page `w87-converter`. A one-time upgrade carries over everything saved by 1.x, turns off a 1.x copy, and keeps the 1.x ffmpeg constant and admin link working. Rollback: `wp eval 'W87_Converter_Migration::reverse();'`, then install 1.5.1.
- W87 Sona 0.1.1: bundles converter 2.0.0.
- W87 Lumi 1.0.2: wording only.
- W87 Core 0.3.0: detects the converter in its new folder (and a 1.x install).
- Not released to any live site.

## Core 0.3.0, shared services (2 Dec 2026)

- W87 Core 0.3.0: site profile with export, import preview and undo; integrations registry; design tokens; background jobs; migrations; official product names. See plugins/w87-core/CHANGELOG.md.
- Other plugins unchanged.

## Milestone 1, foundation (2 Dec 2026)

- Added W87 Sona (Experimental) 0.1.0 from Vincent's zip. Its bundled converter is identical to the standalone 1.5.1. Built zip is identical to the supplied one.

- Created this repository with the newest known source of W87 Core 0.2.0, W87 Lumi 1.0.1, W87 WebP&M Converter 1.5.1 and Wolf1987 Command Center 1.0.1.
- No plugin code changed. Built zips are file-for-file identical to the copies running on the sites.
- Added reproducible build (`tools/build.sh`), PHP syntax check (`tools/lint.sh`), Composer test tools (`composer lint`, `cs`, `compat`, `test`, `build`) and a GitHub Actions workflow (PHP 7.4 and 8.3).
- Results: PHP syntax passes for all plugins; W87 Core passes WordPress Coding Standards; all three plugins pass the PHP 7.4+ compatibility check; W87 Core unit tests 24 of 24 pass.
