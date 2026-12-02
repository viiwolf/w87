# W87

Source of record for the Wolf 1987 W87 platform. Every installable zip is built from here; nothing is edited on a live site and copied back.

## What is in here

| Folder | What it is | Version | Taken from |
| --- | --- | --- | --- |
| `plugins/w87-core` | W87 Core | 0.2.0 | Release source zip of 30 Nov 2026 (identical to what runs on core.wolf1987.com) |
| `plugins/w87-lumi` | W87 Lumi, standalone | 1.0.1 | wakunah.com, read-only copy of 2 Dec 2026 (same version as gdsstore.com) |
| `plugins/wolfshark-webp` | W87 WebP&M Converter, standalone | 1.5.1 | wakunah.com, read-only copy of 2 Dec 2026 (newer than the 1.5.0 zip in project files) |
| `plugins/w87-sona` | W87 Sona (Experimental) | 0.1.0 | Zip supplied by Vincent, 2 Dec 2026. Bundles the converter 1.5.1 unchanged in `modules/converter`. |
| `legacy/w87-command-center` | Wolf1987 Command Center | 1.0.1 | Product zip. Not built; it is the source the W87 Shell will be ported from. |

The converter keeps its folder name `wolfshark-webp` so an installed copy updates in place.

## Commands

```
composer install     # test tools (as root: COMPOSER_ALLOW_SUPERUSER=1)
composer lint        # PHP syntax, all plugins
composer cs          # WordPress coding standards, W87 Core
composer test        # unit tests, W87 Core
composer build       # zips + SHA256SUMS in dist/
```

Builds are reproducible: the same source always produces byte-identical zips.

## Rules

- Change the source here, bump the version, build, then install the zip. Never patch a live site.
- Each release adds a CHANGELOG entry in its plugin folder.
- Development installs go to core.wolf1987.com only.
