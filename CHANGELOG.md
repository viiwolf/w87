# W87 repository changelog

## Core 0.3.0, shared services (2 Dec 2026)

- W87 Core 0.3.0: site profile with export, import preview and undo; integrations registry; design tokens; background jobs; migrations; official product names. See plugins/w87-core/CHANGELOG.md.
- Other plugins unchanged.

## Milestone 1, foundation (2 Dec 2026)

- Added W87 Sona (Experimental) 0.1.0 from Vincent's zip. Its bundled converter is identical to the standalone 1.5.1. Built zip is identical to the supplied one.

- Created this repository with the newest known source of W87 Core 0.2.0, W87 Lumi 1.0.1, W87 WebP&M Converter 1.5.1 and Wolf1987 Command Center 1.0.1.
- No plugin code changed. Built zips are file-for-file identical to the copies running on the sites.
- Added reproducible build (`tools/build.sh`), PHP syntax check (`tools/lint.sh`), Composer test tools (`composer lint`, `cs`, `compat`, `test`, `build`) and a GitHub Actions workflow (PHP 7.4 and 8.3).
- Results: PHP syntax passes for all plugins; W87 Core passes WordPress Coding Standards; all three plugins pass the PHP 7.4+ compatibility check; W87 Core unit tests 24 of 24 pass.
