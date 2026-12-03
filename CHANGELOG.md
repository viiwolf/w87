# W87 repository changelog

## Taso 0.1.1, foundation fixes (3 Dec 2026)

- W87 Taso 0.1.1 (from Vincent's 0.1.0): no client names in the admin; catalogue stays private (no public pages, archives, search, sitemaps or anonymous REST) until booking works, with /services/, /practitioners/ and /classes/ ready for later; prices stored in the currency's own minor unit with the currency code, rounded half up, and refused (never capped) when too large; catalogue editing limited to Administrators and Editors; database upgrade on update; uninstall removes its data; personal data export and erase for booking customers. UI unchanged: the W87 design waits for Taso mockups.
- Taso passes WordPress Coding Standards (0.1.0 had 25 errors, 13 warnings) and PHP 7.4+ compatibility; 39 unit tests pass.
- Not installed on any site.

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
