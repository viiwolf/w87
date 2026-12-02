# W87 Lumi settings reference

All settings live in one option, `w87_lumi_settings`. Each admin tab saves only its own settings, so switching something off on one tab never changes another tab.

## General

| Setting | Key | Default | What it does |
|---|---|---|---|
| Enable W87 Lumi | `enabled` | on | Master switch. When off, Lumi loads nothing on the front end. |
| Video support | `video` | on | YouTube, Vimeo and self-hosted video open in Lumi. When off, video links behave like normal links. |
| Touch gestures | `gestures` | on | Swipe to change, swipe down to close, pinch to zoom. |
| Image zoom | `zoom` | on | Click (desktop), double-tap or pinch (touch), mouse wheel or trackpad pinch; drag to pan. |
| Captions | `captions` | on | Show titles and captions. |
| Loop galleries | `loop` | on | Next on the last item goes to the first. |
| Start videos when shown | `video_autoplay` | on | Starts playback when a video slide appears. Off shows the poster with a play button. Browsers may still block autoplay with sound; native controls stay. |
| Back button closes the viewer | `history` | on | Adds one history entry while open, so Back closes the viewer instead of leaving the page. |
| Close on backdrop click | `close_backdrop` | on | Clicking or tapping outside the media closes the viewer. |
| Slideshow speed | `slideshow_speed` | 5 s | 2–30 seconds per image. Self-hosted video advances when it ends; YouTube/Vimeo slides wait for the visitor. |

**Live Preview** opens the real viewer in the admin with your six newest media items, using the saved settings.

## Display Modes

| Setting | Key | Default | What it does |
|---|---|---|---|
| Global Default Mode | `default_mode` | Studio | Used when no gallery, page or device rule decides. |
| Theme | `theme` | Signature | **Signature**: W87 magenta-to-cyan glow. **Dark**: neutral, uses the accent colour. **Light**: bright, uses the accent colour. |
| Accent colour | `accent_color` | `#ff2e9a` | Dark and Light themes: counter, active thumbnail, focus ring, progress bar. |
| Backdrop opacity | `backdrop_opacity` | 94 % | 40–100 %. |
| Blur the page behind | `backdrop_blur` | on | Frosted-glass backdrop. |
| W87 branding | `branding` | on | W87 logo and LUMI wordmark in the Studio header. Never shown in Minimal Mode. |
| Corner radius | `radius` | 14 px | 0–32 px, for the media frame. |
| Studio: thumbnail strip | `studio_thumbnails` | on | |
| Studio: zoom buttons | `studio_zoom_btns` | on | Zoom still works by click, wheel and pinch when the buttons are hidden. |
| Studio: fullscreen button | `studio_fullscreen` | on | Hidden automatically where the browser can't do element fullscreen (iPhone). |
| Studio: slideshow button | `studio_slideshow` | on | |
| Studio: counter | `studio_counter` | on | |
| Minimal: counter | `minimal_counter` | on | |
| Minimal: caption | `minimal_caption` | on | Hidden over video slides so the player controls stay clear. |

## Page Rules

| Setting | Key | Default | What it does |
|---|---|---|---|
| Enable page-based mode control | `page_rules` | on | Turns the page lists (and the phone & tablet option) on or off. |
| Apply Minimal Mode to | `minimal_pages` | none | Searchable list of pages. Stored as page IDs. |
| Apply Studio Mode to | `studio_pages` | none | Same, for Studio. A page in both lists is kept in Minimal only. |
| Use Minimal Mode on phones and tablets | `device_minimal` | off | Touch devices and screens up to 767 px get Minimal when no gallery or page rule decides. Decided in the browser, so it works with page caching. |
| Allow gallery-level overrides | `gallery_overrides` | on | `data-lumi-mode` on a link or container (and `[w87_lumi mode="…"]`) wins over everything. |

The page search covers published, private, draft, scheduled and pending pages. Search by title or type a page ID. The WooCommerce shop page, a static front page and a static posts page can all be targeted.

## Integrations

| Setting | Key | Default | What it does |
|---|---|---|---|
| WordPress galleries | `core_galleries` | on | Image links inside Gallery blocks and `[gallery]` open as one gallery. |
| Linked images | `auto_images` | on | An image that links straight to an image file opens in Lumi. |
| Replace the Avada lightbox | `avada_replace` | off | See README → Integrations. Shows "Avada x.y detected" or "not detected". |
| Open product galleries in Lumi | `woo_gallery` | off | See README → Integrations. Shows the detected WooCommerce version. |

## Advanced

| Setting | Key | Default | What it does |
|---|---|---|---|
| Also open these links in Lumi | `custom_selectors` | empty | CSS selectors, one per line (up to 30). The link must still point to supported media. |
| Never open these in Lumi | `exclude_selectors` | empty | CSS selectors, one per line. Matches the link or any parent. |
| Keep settings when the plugin is deleted | `keep_data` | off | When off, deleting the plugin removes `w87_lumi_settings`. |

**Reset this tab** restores only the current tab's defaults (after a confirmation).
