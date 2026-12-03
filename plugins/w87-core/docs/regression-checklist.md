# W87 Core 0.8.0 manual regression checklist

Run on core.wolf1987.com (development) after installing. Tick each line.

Every admin-shell check says which **shell mode** it needs:

| Tag | Admin Shell mode | Who sees the shell |
| --- | --- | --- |
| **[Off]** | Off (default) | Nobody. wp-admin is native WordPress. |
| **[Preview]** | Preview | Only a signed-in user who opened an admin page with `?w87cc=preview`, in that browser, until the browser closes. |
| **[On]** | On | Everyone who uses wp-admin. |
| **[Any]** | Any mode | Check in all three. |

Start every run in **Off** and finish in **Off**. Dashboard and login redirects stay **off** the whole time unless a section says otherwise, and go back off afterwards.

## 1. Install, upgrade and rollback

Keep the previous zips at hand: `w87-platform/core-0.4.1/w87-core-0.4.1.zip`, `core-0.4.0/w87-core-0.4.0.zip`, `core-0.3.0/w87-core-0.3.0.zip` and `milestone-1/w87-core-0.2.0.zip`.

Before upgrading: W87 Core > Site Profile > **Download profile** and keep the file. It is the reference for the checks below.

- [ ] **Upgrade 0.4.1 → 0.5.0.** Plugins > Add New Plugin > Upload Plugin, choose `w87-core-0.5.0.zip`, **Replace current with uploaded**. No errors; the plugin stays active.
- [ ] **Upgrade 0.3.0 → 0.5.0** (on a site still on 0.3.0): same steps. The Migrations record keeps `0.3.0-profile` and nothing reruns.
- [ ] The Plugins screen shows W87 Core 0.5.0, active.
- [ ] W87 Core > Settings: both redirects are still off.
- [ ] W87 Core > Admin Shell: Mode is still what it was before the upgrade (Off on a fresh upgrade).
- [ ] **Profile survives the upgrade.** Download the profile again. Every value matches the file from before, and the only new line (when coming from 0.4.0 or 0.3.0) is `branding.appearance: ""`.
- [ ] **Rollback to 0.4.1, 0.4.0 or 0.3.0.** Upload the older zip the same way. Site Profile lists the same values. 0.3.0 does not know `branding.appearance` and ignores it.
- [ ] **Re-upgrade to 0.5.0.** The profile is unchanged. If appearance had been set, it falls back to light, and everything else is kept.
- [ ] **Rollback to 0.2.0.** The Command Center loads. 0.2.0 ignores `w87_profile`, `w87_profile_checkpoint`, `w87_core_jobs`, `w87_core_migrations` and `w87cc_settings`, and the shell is gone with it. Upload 0.5.0 again and the profile and shell settings are as they were.
- [ ] Automated proof of the profile round trip: the `ProfileUpgradeTest` unit test runs the real 0.3.0 schema code against 0.5.0 profiles.

## 2. Site profile [Any]
- [ ] W87 Core > Site Profile loads and lists the current profile.
- [ ] **Download profile** saves JSON with `"format": "w87-profile"` and `"schema": 1`.
- [ ] Change one value in the file, choose it, then **Check file**. Only that line is listed and nothing is saved yet.
- [ ] **Cancel**: the notice says nothing changed.
- [ ] Check again, then **Import**. A success notice appears, the new value shows, and "Undo the last import" appears.
- [ ] **Restore previous profile**: the old value is back.
- [ ] Invalid JSON gives a plain error and changes nothing. A file with `"schema": 2` is refused.
- [ ] Import `"branding": {"appearance": "neon"}`: a warning appears and appearance is ignored.
- [ ] As an Editor, Site Profile is not in the menu and its URL is refused.

## 3. Shared appearance (Light and Dark) [Off]
One token stylesheet (`w87-core-tokens`) serves every W87 screen. There are no per-product light or dark files.
- [ ] Default: `<body>` has `w87-appearance-light` and the Command Center looks as before.
- [ ] Import a profile with `branding.appearance: "dark"`. The Command Center, Site Profile and other W87 Core screens switch to dark neutrals. Brand magenta, cyan, pink and navy are unchanged, and text stays readable (cards, notices, status pills, Integrations card).
- [ ] `"auto"` follows the operating system's light or dark setting. Switch the OS setting and reload.
- [ ] Set it back to `""` (light) afterwards.
- [ ] Known limit: the admin shell keeps its light look in 0.5.0. Its remaining fixed colours move onto the tokens in a later release.

## 4. Integrations and jobs [Off]
- [ ] The Studio Command Center shows the Integrations card, and Avada and WooCommerce match what is installed.
- [ ] The card shows the job runner (Action Scheduler or WP-Cron) and counts of 0 waiting and 0 failed.
- [ ] W87 Modules lists Lumi, Sona, WebP&M Converter, Tema, Viza, Medi, Noto, Taso and Forj, each with the right state.

## 5. Command Center [Off] then [Preview]
- [ ] The Studio view loads as admin with no PHP notices in the debug log.
- [ ] The numbers match the Pages, Posts, Media, Users and Comments screens. No invented figures anywhere.
- [ ] System Diagnostics shows the essentials first (WordPress, PHP, HTTPS, Environment: Development, search indexing), with the rest behind "Show more details". Any check that needs attention is always shown.
- [ ] The welcome banner is short: a one-line heading, a one-line intro and a small badge.
- [ ] Client preview shows the Client layout.
- [ ] Every sidebar link and quick action opens the right native screen.
- [ ] **[Preview]** The Command Center fills the page with its own sidebar. There is no empty band on the left and no second header. (This was a bug in 0.4.0 and is fixed in 0.4.1.)
- [ ] At phone width (390px) there is no sideways scrolling.

## 5b. Studio dashboard (new in 0.10.0) [Off]

- [ ] W87 Core > Command Center shows the mockup layout: sidebar, welcome header, wolf hero, five stat cards, five tiles, Project Overview, Quick Actions, Task Board, W87 Ecosystem.
- [ ] Connected Sites, Active Projects and Open Tasks match Sites / Projects / Tasks lists (published and private only, drafts excluded).
- [ ] Plugin Updates matches Dashboard > Updates; System Health matches Tools > Site Health (or reads "Not checked yet").
- [ ] Ticking a task's box moves it to Done and the counts update; ticking a Done task moves it back to To Do.
- [ ] "Add Task" under a column opens a new task with that column preselected (sites where Core provides the records).
- [ ] Site Profile appearance Light, Dark and Auto all render; phone width stacks without sideways scrolling.
- [ ] Client preview still shows the Client layout.

## 5c. Sites, Projects and Tasks (new in 0.11.0) [Off]

- [ ] W87 Core > Sites, Projects and Tasks open inside the Command Center frame; the WordPress menu is hidden on wide screens and the current item is highlighted.
- [ ] Sites: counts match the records; status chips filter; search narrows the cards; Visit and WP Admin open the site in a new tab; Edit opens the record.
- [ ] Projects: overdue pill and Deadlines match the due dates; Open board shows only that project's tasks.
- [ ] Tasks: Mine matches your login, display name or first name; Overdue skips Done; Site and Project filters apply on change.
- [ ] Tasks: clicking a card fills Task details; Save changes keeps the task selected after reload; a bad date shows a message; the checkbox still moves a task to Done.
- [ ] List view shows the same tasks as the board.
- [ ] Light, Dark and Auto; 1280 to 1500 px laptop widths keep the header on one line.

## 6. Admin shell switches and isolation
- [ ] **[Off]** After the upgrade, wp-admin looks exactly as before.
- [ ] **[Off]** Opening any admin page with `?w87cc=preview` changes nothing, and no preview cookie is stored.
- [ ] **[Preview]** An admin page without the switch looks native.
- [ ] **[Preview]** With `?w87cc=preview` the shell appears, and it stays on while you browse in that browser.
- [ ] **[Preview] Other users are unaffected.** In a second browser (or a private window) signed in as another user, wp-admin is native.
- [ ] **[Preview] Same browser, different user.** Sign out, then sign in as another user in the same browser: wp-admin is native, because the preview cookie belongs to the first account.
- [ ] **[Preview]** Closing the browser ends the preview (session cookie).
- [ ] **[Preview]** `?w87cc=off` turns the shell off for that browser, and `?w87cc=on` clears the switch.
- [ ] **[On]** Everyone sees the grouped sidebar (Command, Manage, WordPress, Configure), the W87 badge, and the header with search, bell and account menu.
- [ ] **[On]** `?w87cc=off` still gives one browser the native admin.
- [ ] Finish: set Mode back to **Off**.

## 6b. Toolbar menu and notices inbox (new in 0.5.0) [Preview]
- [ ] When "Hide the black WordPress toolbar" is ticked, a toolbar button (grid icon) sits in the header. It lists Novamira's status and its links, + New with Post, Media, Page and User, and Comments. The logo, account, search and updates entries are not repeated there.
- [ ] Every link in the toolbar menu opens the same page the black toolbar would.
- [ ] Untick the toolbar setting: the black toolbar comes back and the toolbar button disappears.
- [ ] The bell opens a panel with the updates line and the "Notices" list. With no notices it says "No notices right now."
- [ ] Trigger a success notice (for example, save Settings > General). It appears under the bell with a count instead of on the page.
- [ ] An error notice (for example, an invalid email in Settings > General) stays on the page.
- [ ] Dismissing a notice inside the panel removes it and updates the count.
- [ ] Untick "Notices" in Admin Shell settings: notices stay on the page and the bell links straight to Updates.
- [ ] Only one header menu (account, toolbar, bell) is open at a time. Esc and a click elsewhere close it.

## 6c. Lumi media gallery (0.6.0, moved under W87 Medi in 0.7.0) [Any]
Automated: `MediTest` covers the folder tree, query cleaning, SEO checks and usage matching.
- [ ] W87 Medi > W87 Lumi opens for an Administrator and an Editor; an Author sees only their own uploads' edit buttons; a Subscriber cannot open it.
- [ ] Tabs: Gallery, Videos, Convert (WebP+M), Favicon, Settings. Videos lists only videos. Convert links to the converter when Sona or the converter is active, and says so when it is not.
- [ ] Create a folder, a subfolder, rename one, delete one. Then open Media > Library: every file is still there, and the file URL of a file that was in the deleted folder is unchanged.
- [ ] Moving files between folders (bulk "Move to folder" and drag onto a folder) never changes a file's URL. Check one URL before and after.
- [ ] Folder counts include subfolders. "Not in a folder" counts files with no folder.
- [ ] Upload two files while a folder is open: they land in that folder and in Media > Library.
- [ ] Grid and List views, sort, per page and search all work, and the view and per page are remembered after a reload.
- [ ] Details: editing Title, Alt Text, Caption and Description saves and shows in Media > Library.
- [ ] SEO tab: a file named IMG_1234.jpg with no alt text fails the name and alt checks; a WebP under 500 KB with real alt text passes them all.
- [ ] Usage tab lists a page that shows the image (block editor and Avada) and the post that uses it as a featured image.
- [ ] "Delete permanently" asks first and says it cannot be undone.
- [ ] Light and Dark appearance (W87 Core profile) both read clearly. No other page changes look.
- [ ] Keyboard: Tab reaches folders, tabs, view buttons, search, each file and the details form, with visible focus.

## 6d. Sona Audio Library (new in 0.7.0) [Any]
Automated: `MediTest` covers the product tabs, audio checks, type filters and transparent-image detection.
- [ ] The W87 Medi menu lists W87 Lumi, W87 Sona, Media Library and, when the converter is active, Convert (WebP+M). W87 Core no longer lists Media Gallery.
- [ ] With Lumi 1.0.3 and Sona 0.1.2 active, W87 Medi also lists Lumi Settings and Sona Settings, and there is no separate W87 Lumi or W87 Sona top-level menu. Their pages open at the same URLs as before and save as before. Deactivate W87 Core: both plugins get their own top-level menus back.
- [ ] The two panel buttons in the title bar hide and show the folder panel and the details inspector; the file grid widens to fill the space. With no file selected, the inspector is hidden. Clicking a file opens it again.
- [ ] S, M and L change the thumbnail size; the choice and the panel state survive a reload.
- [ ] The Medi menu lists Convert (WebP+M) once and Media no longer lists the converter. upload.php?page=w87-converter still opens, with W87 Medi highlighted and the page title "Convert (WebP+M)".
- [ ] The converter screen uses Jost, W87 cards and gradient buttons; every button and setting still works (Test delivery, Save settings).
- [ ] The Sona plugin settings banner shows "SONA" in white.
- [ ] Sidebar logo is about 40% smaller than in 0.7.
- [ ] Sona shows only audio. Lumi's Gallery shows only photos and video. Folder counts match on each screen.
- [ ] Upload Audio adds the file to the open folder. The file picker offers audio files.
- [ ] Play starts a track, a second Play stops the first, and Pause stops it.
- [ ] Edit Title, Artist, Album, Genre and Description, save, reload: the values stay. Open the file in Media > Library: Artist and Album show the same values.
- [ ] Track Poster: Choose Image sets it from the library; Upload Image uploads and sets it; × removes it. The poster shows on the card and in the details. The image itself is not deleted.
- [ ] Metadata (SEO) checks update after saving.
- [ ] Playlists, Podcasts, Player and Metadata tabs show a "Coming in a later release" panel with a link back to the Library.
- [ ] A transparent PNG or WebP logo and an SVG show whole in Lumi; photos still fill their tiles.
- [ ] Site Profile appearance Light, Dark and Auto: both products read clearly in each (Auto follows the system setting).

## 7. Screens where the shell steps aside [Preview]
Automated: `ShellTest::test_step_aside_rules` covers each rule below.
- [ ] W87 Core's Command Center and Site Profile keep their own header and styling. The shell adds no header or skin.
- [ ] Avada / Fusion screens: no content skin.
- [ ] Fusion Builder Live, Site Editor and Customizer: no header and no skin.
- [ ] Block editor: no header and no skin.
- [ ] Novamira, WP Toolkit, WPVibe and Elementor: no content skin.
- [ ] The Dashboard welcome panel heading is readable. (This was dark-on-dark in 0.4.0 and is fixed in 0.4.1.)
- [ ] Posts, Pages, Media, Users and Plugins get the full skin, with stat cards from real data.

## 8. Recovery: two independent paths
The shell and the redirects have separate switches. Neither one reads the other (enforced by `ShellTest::test_shell_and_redirect_recovery_are_independent`).

Shell:
- [ ] `?w87cc=off` turns it off for one browser.
- [ ] Setting Mode to Off turns it off for everyone.
- [ ] `define( 'W87CC_DISABLE', true );` in wp-config.php turns it off even when Mode is On.
- [ ] Deactivating W87 Core turns it off.

Redirects:
- [ ] `/wp-admin/index.php?w87_native=1` opens the native Dashboard.
- [ ] `define( 'W87_CORE_DISABLE_REDIRECTS', true );` turns off all redirects. It leaves the shell's mode alone.
- [ ] `W87CC_DISABLE` leaves the redirect settings alone.

## 9. Keyboard and accessibility [Preview]
- [ ] Tab moves through the sidebar, header search, bell, account menu and page content in a sensible order. Every focused item shows a visible focus ring.
- [ ] Cmd+K or Ctrl+K moves focus to the header search. Esc leaves it.
- [ ] The account menu opens with Enter or Space and closes with Esc, and its links can be reached with Tab.
- [ ] Sidebar submenus can be reached and used without a mouse.
- [ ] In the Command Center **[Off]**, the Studio / Client preview toggle and every quick action work from the keyboard.
- [ ] Group headings in the sidebar (Command, Manage...) are not announced as links.
- [ ] Text contrast is readable on the hero, the stat cards and the pills.

## 10. Admin performance [Off] vs [Preview]
Measure the same screen in both modes, in the same browser, signed in as admin.
- [ ] Posts list, Pages list and Plugins: page load time (DevTools > Network > the document's "Waiting for server response") is within about 150 ms of the Off figure.
- [ ] Query count (Query Monitor on the dev site only, removed afterwards; or `SAVEQUERIES` in a dev wp-config) rises by no more than about 10 queries per screen. The stat cards use counts, not full post loads.
- [ ] No new requests to outside hosts (fonts, CDNs, analytics) in the Network tab.
- [ ] The Command Center **[Off]** loads with no console errors.
- [ ] Reference (2 Dec 2026, Off, Posts list with 1 post): the document responds in about 0.6 s.

## 11. Permissions (Editor test account)
- [ ] An Editor sees only the Client view, and `&w87_view=studio` does not change that.
- [ ] An Editor gets 403 from `/wp-json/w87/v1/modules`, `/products`, `/system`, `/profile`.
- [ ] An Editor cannot open W87 Core > Settings, Site Profile or Admin Shell.
- [ ] A subscriber cannot open the Command Center.

## 12. Redirects on (only after section 8 passes)
- [ ] An admin login with no destination opens the Command Center, and `/wp-admin/` does too.
- [ ] `?w87_native=1` still opens the native Dashboard.
- [ ] A login with `redirect_to` set (admin or front end) lands on that page.
- [ ] Lost-password links, reset links, the session-expired popup and WP Toolkit "Log in" work as normal.
- [ ] The profile option "Use the classic WordPress Dashboard" keeps native for that user.
- [ ] **Turn redirects off again** (default).

## 13. Compatibility plan: Avada, WooCommerce and Amelia
Never test on a live client site. Use one of these controlled environments:
1. core.wolf1987.com (development), with the plugin installed and removed again afterwards.
2. A staging copy made with WP Toolkit's Clone on the same cPanel account, with search engines blocked.
3. A local site (for example LocalWP) for anything that needs sample orders or bookings.

Only use sample data. No production databases, customer records or keys.

| Product | Install | What to check | Shell modes |
| --- | --- | --- | --- |
| **Avada** (theme + Fusion Core + Fusion Builder, licensed copy) | Staging clone of wolf1987.com, or core with Avada activated | Avada dashboard, Options, Layouts and Fusion Builder Live open and save. No content skin on Avada screens and no header in Live. Page edits save. The front end is unchanged. The Integrations card shows Avada with its version. | Off, Preview |
| **WooCommerce** (current) | core or staging | Orders, Products and Settings list screens are usable with the skin, and bulk actions work. A sample order (Cash on delivery) goes through checkout. The background job runner switches to Action Scheduler. Tools > Scheduled Actions has no failed `w87-core` jobs. The Integrations card shows WooCommerce. | Off, Preview, On |
| **Amelia** (Lite on core; licensed tier only on staging) | core or staging, sample services only | Amelia's own app screens load with no broken layout (add Amelia to the step-aside list if the skin interferes). Booking a sample appointment from the front end works. The Integrations card shows Amelia. No Amelia data enters the profile export. | Off, Preview |

Record the result for each product with versions, date and screenshots in `w87-platform/compat/`. Anything that fails becomes a step-aside rule or a fix before Mode On is offered to anyone.

## 14. Front end [Any]
- [ ] The public site looks unchanged in every shell mode.
- [ ] No W87 admin CSS or JS loads on the front end. Check the page source for `w87cc` and `w87-core`.

## 15. W87 Medi 0.9.x (approved Media Library mockup) [Core]
- [ ] The sidebar is unchanged: W87 Medi > W87 Lumi, W87 Sona, Media Library, Convert (WebP+M), plus Lumi Settings and Sona Settings when those plugins are active.
- [ ] The section strip (Lumi, Sona, Library, Convert, Settings) shows on Lumi, Sona, the Medi Library, Settings and above the converter, with the current section lit.
- [ ] Library shows images, video, audio and documents together; folder counts match.
- [ ] Tiles show the type badge; video and audio show durations; audio play works; a video without a poster shows a frame.
- [ ] View: Small, Medium, Large; Tiles, List, Tiles with names; Focus hides and restores both panels; choices persist after reload.
- [ ] Folders panel collapses from its « button and reopens from the toolbar folder button. My Folders collapses.
- [ ] Inspector: Details, SEO, Usage; Save Changes saves title, alt, caption, description (and artist, album, genre on audio); ⋯ menu opens Edit, Open file, Copy URL.
- [ ] Header search filters as you type; ⌘K or Ctrl+K focuses it.
- [ ] Old links `page=w87-core-medi&tab=convert` and `&tab=settings`, and Sona `&tab=settings`, land on the converter and Medi Settings.
- [ ] Light, Dark and Auto all read well (Site Profile appearance).
- [ ] On the Medi Library and Medi Settings the sidebar keeps W87 Medi open; Library lights Media Library.
- [ ] W87 Core > Site Profile > Appearance: Light, Dark and Auto save and apply on the next page load.

## 16. Sona Playlists 0.12.0 [Core + Sona 0.2]
- [ ] W87 Medi > Sona > Playlists lists every folder that holds audio, with track count and total length; empty folders do not show.
- [ ] Opening a playlist shows its tracks; Play and Shuffle preview in the page; the playing track is marked.
- [ ] Manual order: drag a track, or focus it and press Alt + up or down; the ⋯ menu moves to top, up, down, bottom. Save changes keeps the order after reload.
- [ ] A file uploaded to the folder later appears at the end of a manual playlist.
- [ ] Newest, Oldest and By title sort automatically and turn dragging off.
- [ ] Remove from playlist takes the file out of the folder only; it stays in the Media Library.
- [ ] Include subfolders adds tracks from folders below.
- [ ] Use as site player playlist (admin only): the docked Sona player plays that folder in that order; Sona > Player shows a note naming it. Switching it off brings back Sona's own default playlist.
- [ ] Autoplay next track off: the player stops after each track of that playlist.
- [ ] Block "W87 Sona Playlist": pick a folder, choose List or Grid, optional heading; the page shows the tracks and plays them in Sona.
- [ ] `[w87_sona folder="slug"]` and `[w87_sona_button folder="slug"]` work; the slug shown on the Playlists screen is the one to use.
- [ ] Deleting a folder that is the site playlist returns the player to Sona's own list.
- [ ] Sona 0.2 without W87 Core: the player, default playlist and shortcodes work as before and the block is not offered.
- [ ] Light, Dark and Auto read well; the screen fits laptop widths (1280 to 1500 px).

## 17. Lumi Galleries 0.13.0 [Core + Lumi 1.1]
- [ ] W87 Medi > Lumi shows a Galleries tab; it lists every folder with photos or videos, with counts; empty folders do not show.
- [ ] Opening a gallery shows its tiles with number, type badge and video duration.
- [ ] Manual order: drag a tile, or focus it and press Alt + arrow keys; the ⋯ menu moves first, earlier, later, last. Save changes keeps the order after reload.
- [ ] A file added to the folder later appears at the end of a manual gallery.
- [ ] Grid and Masonry, and 2 to 6 columns, change the tiles at once and on the page after saving.
- [ ] Preview in Lumi opens the viewer at the first item; clicking a tile opens at that item; the chosen viewer mode is used.
- [ ] Remove from gallery takes the file out of the folder only.
- [ ] Block "W87 Lumi Gallery": pick a folder; the page shows the gallery with its saved layout, columns, order, captions and viewer mode.
- [ ] `[w87_lumi folder="slug"]` works; attributes such as `columns="2"` or `layout="masonry"` override the saved settings.
- [ ] Lumi 1.1 without W87 Core: existing [w87_lumi] galleries and the viewer work as before and the block is not offered.
- [ ] Light, Dark and Auto read well; the screen fits laptop widths.

## 18. Site Reporting 0.14.0 [Core]
- [ ] Sites: a site without a key shows "Not connected" and a Connect button.
- [ ] Connect shows the dialog with the key once; Copy copies it; the address bar never contains the key; reloading the page does not show it again.
- [ ] On the site: W87 Core > Reporting, paste the hub address and key, turn Reporting on, Save. The flash says the report was sent and accepted; Status shows Connected and Next report shows a time.
- [ ] The open Connect dialog notices the first report within about 10 seconds and closes by itself.
- [ ] The site card shows "Reported X ago"; Details lists WordPress, PHP, W87 Core and plugin updates; the Updates and Health numbers come from the report.
- [ ] Send report now twice within a minute: the second one says reports are limited to one a minute.
- [ ] A wrong key, an http:// address (not local) and a wrong hub address are refused with a plain message.
- [ ] Make a new key: the old key stops working at once and the card waits for a report again.
- [ ] Disconnect on the hub clears the card's numbers; Disconnect on the site forgets the hub and key and stops the schedule.
- [ ] A site that has not reported for two days shows "Last report X ago" in amber.
- [ ] Core reporting to itself (hub address = its own address) works without a network request.
- [ ] Light, Dark and Auto read well; the screens fit laptop widths.

## 19. Medi Convert 0.15.0 [Core + converter or Sona]
- [ ] W87 Medi > Convert (sidebar item and section strip) opens the Convert tab in the Medi design; the old Media > W87 WebP&M Converter address opens the same tab.
- [ ] The meter shows the converter's real numbers; Convert library starts, the numbers and bar move, Pause stops; the latest images list fills as it runs.
- [ ] Show failures lists failed images with the converter's reason.
- [ ] Settings: change quality, new uploads, resized sizes, delivery and images per step, Save; the page comes back with "Settings saved." and the values kept.
- [ ] Test delivery answers in the Server check card.
- [ ] Videos: Convert, Convert again, Remove copies and Convert all videos come back to the Videos card; the automatic toggle saves on change; a large upload shows progress, Cancel works, Done reloads.
- [ ] Replace originals, Restore originals and Delete backed-up originals ask first and run (staging only).
- [ ] Retry kept and failed images and Remove all WebP copies ask first and run.
- [ ] An editor (no manage_options) sees a plain note, not the controls.
- [ ] The standalone converter without W87 Core keeps its own page and works as before.
- [ ] Light, Dark and Auto read well; the screen fits laptop widths.

## 20. W87 Noto and Ecosystem sidebar 0.16.0 [Core]
- [ ] The sidebar shows W87 Ecosystem: Core, Tema, Viza, Forj, Taso (Planned), Medi, Lumi, Sona, Noto. Core opens on Dashboard, Sites, Projects, Tasks and Reporting with the right sub-item highlighted; Noto opens on every Noto tab.
- [ ] W87 Core > Noto opens the Brand tab; the hero, tab tiles and cards match the mockup in Light and Dark.
- [ ] A fresh site shows one brand named after the site with the W87 palette and no logos; nothing on other screens changes colour.
- [ ] Colors: change Primary, Save; the Command Center buttons and highlights use the new colour. Reset returns the W87 palette.
- [ ] Assets: choose each logo from the Media Library, Save; the banner shows on the Brand tab; Remove clears a slot. Logos are not cropped or recoloured.
- [ ] Add brand, Make active (colours switch), Duplicate, Delete (asks first; the active brand cannot be deleted).
- [ ] Export downloads a brand kit JSON with no keys or customer data.
- [ ] Settings: Appearance saves; the favicon option sets the Site Icon only when ticked.
- [ ] Templates, Themes and Components show the "arrives with W87 Tema" notes, no sample items.
- [ ] An editor (no manage_options) cannot open Noto.
