# W87 Core 0.2.0 manual regression checklist

Run on core.wolf1987.com after installing. Tick each line.

## Install and rollback
- [ ] Upload the zip over 0.1.0 with "Replace current with uploaded". No errors.
- [ ] Plugins screen shows W87 Core 0.2.0, active, with an "Open Command Center" link.
- [ ] W87 Core > Settings shows both redirects off.
- [ ] Rollback: upload 0.1.0 the same way; the old screen loads; upload 0.2.0 again.

## Command Center (redirects off)
- [ ] Studio view loads as admin, no PHP notices in the debug log.
- [ ] Numbers match Pages, Posts, Media, Users and Comments screens.
- [ ] W87 Modules lists Core active, Lumi and Sona as installed or not, Theme and Visual Builder planned.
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
