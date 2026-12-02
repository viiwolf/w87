# W87 Sona 0.1.0: experimental prototype

Sona is a seamless audio player for WordPress. It is a persistent player docked at the bottom of the screen, and it keeps playing while visitors move between pages.

The prototype is built on the W87 WebP&M Converter 1.5.1 codebase. Sona is where the converter grows. The converter code ships inside Sona unchanged; this experiment covers only the player.

**Status:** experimental. It is not a commercial release and has no licensing or edition limits. Do not install it on client sites yet.

---

## 1. Quick start

1. Upload `w87-sona-0.1.0.zip` under **Plugins › Add New › Upload** and activate it.
2. Go to **W87 Sona › Playlist › Add tracks** and pick audio files from the Media Library.
   - Title, artist, album and cover art come from each file's ID3 tags.
3. Visit the site and press play, then click around. The music keeps playing.
4. Optional ways to play from pages:

   ```
   [w87_sona]                                         track grid of the default playlist
   [w87_sona ids="12,15" layout="list" title="Mixes"]  any tracks, as a list
   [w87_sona_button ids="12" label="Listen now"]      a button
   ```

   An Avada button, or any link, can use these as its URL:

   ```
   #sona-play        play / pause
   #sona-play-12     play attachment 12
   #sona-next  #sona-prev  #sona-playlist
   ```

If **W87 WebP&M Converter** is still active as its own plugin, Sona leaves the converter to it. **W87 Sona › Converter › Hand the converter over to Sona** deactivates the standalone plugin. Settings, conversion records and every WebP/WebM file carry over, because both copies use the same data.

---

## 2. Architecture decisions

### 2.1 Seamless playback uses a frame shell, not AJAX content swapping

The brief asked for uninterrupted playback during AJAX page navigation. I tested the idea against how WordPress sites, Avada in particular, actually work, and used a different technique.

The common approach is AJAX content swapping, as used by Barba, Swup and Turbo. It fetches the next page, replaces the content and re-runs scripts. It breaks Avada and most page builders:
- Every element (sliders, counters, carousels, animations, menus, forms, Lumi) initialises on page load and would need re-initialising.
- Page-specific CSS would need merging.
- Global event handlers get bound twice.

The result would be a long list of incompatible pages.

**What Sona does instead:**
- **Until a visitor presses play, nothing changes.** Normal links, normal page loads, zero risk.
- **Once they are listening, same-site links load inside a full-screen `<iframe>`.**
  - The original page, which holds the `<audio>` element, never unloads.
  - The frame ends exactly where the player begins, so nothing sits under the bar.
- **Each page loads in full in the frame, with all of its own scripts and styles.** Avada, WooCommerce and W87 Lumi work unmodified. Lumi was tested: the lightbox opens inside the frame while the music plays.
- **The address bar, page title and history follow the frame:**
  - Every hop adds one history entry.
  - Back and forward work, with scroll position restored.
  - Links stay shareable.
  - Reloading lands on the right page.
  - Form submissions (search, comments) inside the frame are mirrored in the address bar too.
- **Pages loaded in the frame build no second player.** Their play buttons drive the main player.

This keeps one mechanism that works with any theme, instead of per-theme fixes. The trade-offs are in section 3.

### 2.2 Pages that always load normally

The following open with a normal full page load:
- **Checkout and account pages:** WooCommerce and Easy Digital Downloads, detected automatically.
- **Core WordPress paths:** wp-admin, login, the REST API and `?wc-api` / `?wc-ajax`.
- **Any extra paths** entered under **Navigation**:
  - A path matches itself and everything below it.
  - `/path*` is a wildcard.
  - `?param` matches a URL parameter.

On these pages the player is not shown and never resumes, so payment and login flows are never framed and never get music.

The frame also hands control back to a normal page load when:
- a page redirects into an excluded path (for example, login);
- a page refuses to be framed (`X-Frame-Options` / CSP `frame-ancestors`);
- a page leaves the site;
- a page contains `<meta name="w87-sona" content="no-shell">`.

Opt-outs for individual links:
- Add `data-sona-nav="off"` or the class `sona-no-nav` to a link or any of its containers.
- Links with `target`, `download`, modifier keys (new tab) or in-page anchors behave as normal.

### 2.3 State and autoplay

- **State is kept per browser tab** (`sessionStorage`): queue, track, position, shuffle, repeat and minimised state. Volume is kept across visits (`localStorage`).
- **After a full page load** (reload, an excluded page, a site without seamless mode), the player restores the track and position.
  - It tries to resume only if it was playing less than 45 seconds earlier.
  - If the browser blocks autoplay, the play button pulses with "Press play to continue listening". Sona never forces playback.
- **No audio is downloaded until the visitor presses play** (`preload="none"`).
- **Lock-screen and headset controls** work through the Media Session API: title, artist, artwork, play/pause, next/previous and seek.

### 2.4 Converter: carried over, not changed

- **The 1.5.1 converter lives in `modules/converter/`, byte-for-byte identical.**
- **Sona loads it only when the standalone plugin is not active.** Detection is by its main file name, so a renamed folder is still found.
- **Activation and deactivation are passed through:**
  - Sona's activation writes the converter's `.htaccess` rule.
  - Deactivating Sona removes that rule only if Sona's copy wrote it.
- **The hand-over action** deactivates the standalone plugin and writes the delivery rule back once.
- **Uninstalling Sona removes only Sona's own settings.** Converter data is shared and stays.

### 2.5 Other choices

- **No W87 Core dependency, no third-party libraries.**
  - One vanilla JavaScript file (29 KB minified), one CSS file, no jQuery on the front end.
  - The admin uses jQuery UI Sortable and the media modal from WordPress.
- **Jost is bundled** under the SIL Open Font License, so no font service is contacted.
  - Its family name is "W87 Jost", so it never clashes with a theme's own Jost.
- **Responsive layout uses container queries.** The same CSS drives the phone layout on the site and in the admin's phone preview.
- **The admin follows the W87 Admin Design System, with Lumi 1.0.1 as the reference.** It copies Lumi's components under generic `w87-` class names, ready to move into W87 Core later; Lumi is untouched.
- **Builder previews and Customizer are skipped.** Sona does not load in Avada Live, Elementor previews or the Customizer.

---

## 3. Technical limitations

| Area | Limitation |
| --- | --- |
| Shell | Reload, excluded pages and same-tab links to other sites stop the music, as on any site. Sona restores the track and position; resuming may need a tap (Safari always needs one). |
| Shell | While listening, the original page stays in memory, hidden. Its timers keep running, and Sona pauses its media and blanks its embeds. |
| Shell | On phones the browser address bar does not collapse while scrolling, because scrolling happens inside the frame. |
| Shell | A page with a "frame-busting" script takes over the window and stops the music. |
| Analytics | Each page loads its own analytics, so page views count normally. Session-recording or heatmap tools may treat the frame as a separate window. |
| Seeking | The web server must support HTTP range requests (Apache, Nginx and LiteSpeed all do). PHP's built-in development server does not. |
| Hash links | `#sona-play-123` fetches track data first. On iOS Safari the first tap may not start audio (gesture window). Shortcode lists embed their data and are not affected. |
| Volume | iOS ignores page volume, so the slider is hidden automatically. |
| Browsers | Needs container queries: Safari 16+, Chrome 105+, Firefox 110+. Older browsers show the desktop bar on phones. |
| Converter | While Sona runs the converter, WordPress refuses to activate the standalone plugin (the duplicate code causes a fatal error, caught safely by WordPress's activation sandbox). Activating it from WP-CLI would fail with that fatal error. |
| Content | One global playlist plus shortcode lists. No playlist post type yet. |
| Waveform | The wave seek bar is decorative, drawn per track. Real peaks need audio analysis on the server, a natural job for Sona's converter (ffmpeg). |

---

## 4. Deviations from the supplied mockups

| Mockup | Prototype | Why |
| --- | --- | --- |
| All-dark admin (dashboard stats, processing queue, storage, users and licenses, automation, integrations) | Light-card admin: Playlist, Appearance, Navigation, Converter, Experiment notes | The brief names Lumi 1.0.1 as the visual reference. Converter, licensing and automation screens are outside this experiment. |
| Themes "W87 Neon, Deep Blue, Midnight" | W87 Signature, Dark, Light, Minimal | Followed the written brief |
| Layout styles Default, Compact, Expanded, Minimal | Floating or Docked, plus a height slider and the Minimal theme | Same range of looks, with fewer settings |
| Accent colour swatch row | Two accents, background and text colour pickers, a gradient toggle and background style (glass, gradient, solid) | Covers custom colours and gradients from the brief |
| Real waveform | Decorative wave, or a plain line | See limitations |
| Heart / favourite button | Not built | Needs visitor accounts or storage |
| "Sona Editions" switcher and "Active" badges | Not built | The brief: no editions or licensing yet |
| "Seamless Playback · Page Persistent" badge in the bar | Not shown | Space; the behaviour speaks for itself |
| Full transport on the phone bar | Compact phone bar (art, title, play, next), plus a now-playing sheet with all controls and the playlist | Fits a 390 px screen with 44 px touch targets |
| Photography of people (covers, hero) | Generated abstract test covers | No stock or real-person images used |
| Notifications and Permissions tabs | Not built | Outside this experiment |
| Converter inside Sona's dashboard | Converter keeps its own screen, unchanged | The brief: converter outside this experiment |

---

## 5. Developer reference

**JavaScript:** `window.W87Sona`
- `play(tracks | ids, index)`: tracks are `{id, src, title, artist, album, duration, art, thumb}`.
- `toggle()`, `pause()`, `next()`, `prev()`, `open()`
- `state()`: returns `{id, playing, track, time}`.
- `navigate(url)`

**PHP filters**
- `w87_sona_should_run` (bool): run the player on this request.
- `w87_sona_exclusions` (string[]): paths that always load normally.
- `w87_sona_load_converter` (bool): load the converter module.

**REST**
- `GET /wp-json/w87-sona/v1/tracks?ids=1,2`: public, audio attachments only.

**Build**
- `sh build.sh` minifies with esbuild.
- `SCRIPT_DEBUG` loads the unminified files.

---

## 6. Testing

Tested on a local WordPress 6.8 site with WooCommerce 9.9.5 and W87 Lumi 1.0.1, in Chrome via Playwright. All automated checks pass: 80 of 80.

| Suite | Result | Covers |
| --- | --- | --- |
| Desktop front end | 44 / 44 | Playback; seamless navigation (5 hops with no interruption, history, back/forward, scroll restore); guest pages; hash links; all controls; keyboard seek; drawer; collapse; visibility rules; form submissions; Lumi in the frame; excluded pages; restore and resume; external links |
| Phone | 7 / 7 | Compact bar, now-playing sheet, sheet controls and playlist, seamless navigation |
| Admin | 29 / 29 | All tabs; converter hand-over and refusal of a duplicate activation; playlist add, remove and reorder; live preview (theme, height, colours, phone layout, playback); tab-scoped save and reset; exclusions; page picker |

Themes:
- **Twenty Twenty-Five (block theme):** the suites above.
- **Twenty Twenty-One (classic theme):** the first 33 desktop checks and all phone checks.

**Not yet tested:**
- real iPhone, iPad and Android devices;
- Safari and Firefox;
- Avada (no licence in the test environment);
- live hosting.
