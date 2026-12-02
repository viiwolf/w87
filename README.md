# W87

Source of record for the Wolf 1987 W87 platform. Every installable zip is built from here; nothing is edited on a live site and copied back.

## What is in here

| Folder | What it is | Version | Taken from |
| --- | --- | --- | --- |
| `plugins/w87-core` | W87 Core | 0.3.0 | Started from the 0.2.0 release source of 30 Nov 2026 |
| `plugins/w87-lumi` | W87 Lumi, standalone | 1.0.2 | Started from 1.0.1 on wakunah.com (copy of 2 Dec 2026) |
| `plugins/w87-converter` | W87 WebP&M Converter, standalone | 2.0.0 | Started from 1.5.1 on wakunah.com (copy of 2 Dec 2026) |
| `plugins/w87-sona` | W87 Sona (Experimental) | 0.1.1 | Started from Vincent's 0.1.0 zip. Bundles the converter 2.0.0 in `modules/converter` (keep it identical to `plugins/w87-converter`). |
| `legacy/w87-command-center` | Wolf1987 Command Center | 1.0.1 | Product zip. Not built; it is the source the W87 Shell will be ported from. |

All names use W87. Converter 2.0.0 moved to the folder `w87-converter`; its one-time upgrade (`includes/class-w87-converter-migration.php`) carries over data saved by 1.x, and that file is the only place the 1.x names still appear. Lumi's migration file and Core's product detection keep the old identifiers only to find earlier installs. `legacy/w87-command-center` is unchanged reference code and is not built.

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
