# W87

Source of record for the Wolf 1987 W87 platform. Every installable zip is built from here; nothing is edited on a live site and copied back.

## What is in here

| Folder | What it is | Version | Notes |
| --- | --- | --- | --- |
| `plugins/w87-core` | W87 Core, the Command Center plugin | 0.18.6 | Optional for every product: products work alone and join Core when it is active |
| `packages/w87-kit` | W87 Kit: shared settings framework and W87 Admin Design System | 0.1.0 | Not a plugin. Each product carries its own copy in `kit/`, made by `composer kit` |
| `plugins/w87-lumi` | W87 Lumi | 1.1.3 | Built on W87 Kit (its copy: `plugins/w87-lumi/kit`) |
| `plugins/w87-converter` | W87 WebP&M Converter, standalone | 2.0.1 | |
| `plugins/w87-sona` | W87 Sona (Experimental) | 0.2.2 | Bundles the converter in `modules/converter` (keep it identical to `plugins/w87-converter`) |
| `plugins/w87-viza` | W87 Viza | 0.3.0 | |
| `themes/w87-tema`, `themes/w87-tema-child` | W87 Tema and its child theme | 1.0.0 | |
| `legacy/w87-command-center` | Wolf1987 Command Center | 1.0.1 | Product zip. Not built; reference code. |

All names use W87. Converter 2.0.0 moved to the folder `w87-converter`; its one-time upgrade (`includes/class-w87-converter-migration.php`) carries over data saved by 1.x, and that file is the only place the 1.x names still appear. Lumi's migration file and Core's product detection keep the old identifiers only to find earlier installs. `legacy/w87-command-center` is unchanged reference code and is not built.

## Commands

```
composer install     # test tools (as root: COMPOSER_ALLOW_SUPERUSER=1)
composer lint        # PHP syntax, all plugins
composer kit         # copy packages/w87-kit into every product listed in tools/kit-products.txt
composer kit-check   # fail if a product's Kit copy differs from packages/w87-kit
composer cs          # WordPress coding standards, W87 Core
composer cs-kit      # WordPress coding standards, W87 Kit
composer test        # unit tests, W87 Core
composer test-kit    # unit tests, W87 Kit
composer build       # zips + SHA256SUMS in dist/
```

Builds are reproducible: the same source always produces byte-identical zips.

## Rules

- Change the source here, bump the version, build, then install the zip. Never patch a live site.
- Shared admin code lives in `packages/w87-kit`. Never edit a product's `kit/` folder; change Kit and run `composer kit`.
- Each release adds a CHANGELOG entry in its plugin folder.
- Development installs go to core.wolf1987.com only.
