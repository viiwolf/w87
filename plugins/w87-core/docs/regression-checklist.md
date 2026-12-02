# W87 Core 0.4.0 manual regression checklist

Run on core.wolf1987.com after installing. Tick each line.

## Install and rollback
- [ ] Upload the zip over 0.2.0 with "Replace current with uploaded". No errors.
- [ ] Plugins screen shows W87 Core 0.3.0, active, with an "Open Command Center" link.
- [ ] W87 Core > Settings shows both redirects off (unchanged from before the upgrade).
- [ ] Rollback: upload 0.2.0 the same way; the Command Center loads; upload 0.3.0 again.

## Site profile (new in 0.3.0)
- [ ] W87 Core > Site Profile loads and lists the current profile.
- [ ] Download profile saves a JSON file with "format": "w87-profile" and "schema": 1.
- [ ] Change one value in the file (for example modules.lumi to true), choose it, Check file: the change list shows only that line. Nothing is saved yet.
- [ ] Cancel: notice says nothing changed; the profile is unchanged.
- [ ] Check again and Import: success notice; the profile shows the new value; "Undo the last import" appears.
- [ ] Restore previous profile: the old value is back and the undo section is gone.
- [ ] Paste invalid JSON: a plain error, no change. A file with "schema": 2 is refused.
- [ ] Signed in as an Editor, W87 Core > Site Profile is not in the menu and the URL is refused.

## Integrations and jobs (new in 0.3.0)
- [ ] Studio Command Center shows the Integrations card; Avada and WooCommerce match what is installed.
- [ ] The card says "Background jobs: 0 waiting, 0 failed."
- [ ] Studio view: W87 Modules lists Lumi, Sona, WebP&M Converter, Tema, Viza, Medi, Noto, Taso, Forj with the right states.

## Command Center (redirects off)
- [ ] Studio view loads as admin, no PHP notices in the debug log.
- [ ] Numbers match Pages, Posts, Media, Users and Comments screens.
- [ ] Site Performance says "Not connected yet". No invented figures anywhere.
- [ ] System Diagnostics shows Environment: Development.
- [ ] Client preview shows the Client layout and the preview notice.
- [ ] Every sidebar and quick action link opens the right native screen.
- [ ] Phone width (390px): no sideways scrolling, all links reachable.
- [ ] Other admin screens (Posts, Plugins, Novamira, Vibe AI) look unchanged.
- [ ] The front end of the site looks unchanged.

## Permissions (test Editor account)
- [ ] Editor sees the Client view only; `&w87_view=studio` does not show Studio.
- [ ] Editor sees no Modules, System, Updates cards and no Plugins, Users, Appearance or Settings links.
- [ ] Editor gets 403 from `/wp-json/w87/v1/modules`, `/products`, `/system`.
- [ ] Editor cannot open W87 Core > Settings.
- [ ] A subscriber cannot open the Command Center.

## Recovery path (check before turning redirects on)
- [ ] `/wp-admin/index.php?w87_native=1` opens the native Dashboard.
- [ ] Novamira or the Plugins screen can deactivate W87 Core.

## Redirects on
- [ ] Admin login with no destination opens the Command Center.
- [ ] `/wp-admin/` opens the Command Center; `?w87_native=1` still opens native.
- [ ] Login from a link to another admin page (redirect_to) lands on that page.
- [ ] Login with a front-end redirect_to lands on that page.
- [ ] Lost password and reset links work as normal.
- [ ] Session-expired re-login popup closes as normal.
- [ ] cPanel WP Toolkit "Log in" opens wp-admin as normal.
- [ ] Profile option "Use the classic WordPress Dashboard" keeps native for that user.
- [ ] `define( 'W87_CORE_DISABLE_REDIRECTS', true );` in wp-config switches all redirects off.
- [ ] Turn redirects off again when done (default state).

## Admin shell (new in 0.4.0)
- [ ] After the upgrade, wp-admin looks exactly as before (shell off).
- [ ] W87 Core > Admin Shell loads; Mode shows Off.
- [ ] Visit any admin page with ?w87cc=preview while Mode is Preview: the shell appears for this browser only; ?w87cc=off turns it off again.
- [ ] Mode On: grouped sidebar (Command, Manage, WordPress, Configure), W87 badge, header with search, bell and account menu on Posts, Pages, Media, Users, Plugins.
- [ ] Pages and Posts lists show thumbnails, status pills, modified dates and the SEO check; Plugins shows icons and auto-update switches.
- [ ] W87 Core's Command Center, Settings and Site Profile keep their own header (no second header on top).
- [ ] Block editor, Site Editor and Customizer are unaffected.
- [ ] No request to fonts.googleapis.com in the browser's network tab.
- [ ] Phone width (390px): sidebar and header usable, no sideways scrolling.
- [ ] define( 'W87CC_DISABLE', true ); in wp-config.php turns the shell off even with Mode On.
