# W87 repository changelog

## W87 Core 0.30.3: Forj sends packages to connected sites (13 Dec 2026)

- Forj > Build package: Send a saved setup package to a site from Forj > Connected sites. It lands in that site's Release review under "Sent to this site" and changes nothing until someone there reviews and deploys it as drafts. Merged from main (where it was numbered 0.26.0 in PR #16) onto 0.30.2, the version running on core.wolf1987.com. See plugins/w87-core/CHANGELOG.md.

## CI green again; W87 Core 0.29.1, Tema 1.0.8 (10 Dec 2026)

- composer.json gets back `kit`, `kit-check`, `cs-kit` and `test-kit`, which the README, the Kit README and the checks workflow already use. CI had stopped at `composer kit-check` on every push since.
- The checks workflow also runs `test-kit`, and no longer runs `cs-taso`/`test-taso`: their config and tests left with Taso 0.1 in 136f5bc, and Taso 0.3.0 has none.
- W87 Core 0.29.1: the 52 coding-standard errors and 8 warnings that piled up behind the stopped CI are fixed (Forj module prefixes added to the ruleset). No visible change.
- W87 Tema 1.0.8: the Wellness kit's kit.json, header, footer and 12 images are back (lost by mistake in a0787b9, Tema 1.0.5). A Core test now checks that every kit folder has a kit.json.
- Core unit tests stub the WordPress functions newer code calls (`WP_Error`, `wp_parse_url`, `wp_list_pluck`, `disabled`); all 195 pass.

## Koller kit only for Koller: Core 0.29.0, Tema 1.0.7 (10 Dec 2026)

- Tema kits can list the sites they are for; the Corporate kit (KollerSearch.com) is limited to kollersearch.com and staging.wolf1987.com.
- Core 0.28.1 (folded in): Site Updates offers are never cached, package links carry their version, and sites check with a fresh address.

## W87 Viza 0.5.2 (10 Dec 2026)

- Contact form gets a human check (a small sum, on by default) and the KollerSearch.com field order: Name | Company, Email | Phone.

## W87 Viza 0.5.1 (10 Dec 2026)

- Post list: pick posts by ID, split titles into client and role, optional arrow; post page accepts several split words. Made while matching the Koller Search replica to kollersearch.com.

## Corporate kit finished: Viza 0.5.0, Tema 1.0.6, Core 0.28.0 (9 Dec 2026)

- W87 Viza 0.5.0: built-in contact form in the Form element (email to the owner, copies under Messages, spam protection without a plugin), and the Post page element for single posts.
- W87 Tema 1.0.6: Corporate's Contact form works and its placement pages follow KollerSearch.com; the single template's body is a "Post" part kits can set; Noto favicon fallback.
- W87 Core 0.28.0: kits can set the Post part, and already-published kits receive it once after updating.
- Ships through Site Updates. Not released to any site yet.

## W87 Taso: old 0.1 files taken out of the 0.3.0 folder (7 Dec 2026)

- PR #11 (Taso 0.1 foundation) added `src/`, `uninstall.php`, `README.md`, tests and test configs to `plugins/w87-taso`, next to the Taso 0.3.0 running on wolf1987.com and core.wolf1987.com. 0.3.0 never loads them, but its next zip would have shipped them, and that `uninstall.php` drops the `w87_taso_bookings` table, where 0.3.0 keeps real bookings, when the plugin is deleted.
- Removed them; `plugins/w87-taso` is again identical to the live 0.3.0. The 0.1 code stays in history and on the `claude/project-thread-xdzbzn` branch.
- No Taso version change; nothing to install.

## Synced with wolf1987.com, Core 0.20.0 (6 Dec 2026)

- Repository brought up to the code running on wolf1987.com (Forj package of 6 Dec 2026): W87 Core 0.19.0 (Forj screens), W87 Tema 1.0.1, and W87 Taso 0.3.0 added. Converter, Lumi, Sona, Viza and Tema Child were already identical.
- W87 Core 0.20.0: the W87 Forj plugin's site tools (site packages, backups with undo, connected sites, site release review) merged into Core > Forj. The separate plugin is retired: deactivate it after installing Core 0.20.0. See plugins/w87-core/CHANGELOG.md.
- Core 0.20.0 not released to any site yet.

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
