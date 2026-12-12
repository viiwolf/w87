=== W87 Tema ===

The W87 block theme: industry site kits, patterns, templates and global sections. Runs through W87 Core (Tema screens, kits, preview and restore points) and takes its colours and logo from W87 Noto. Works on its own with the Wolf 1987 palette.

== Changelog ==

= 1.0.11 =
* The phone menu is always full screen; the drop-down option is removed.

= 1.0.10 =
* Header options: under Tema → Theme Settings → Header (W87 Core 0.30.0), the header can stay on top while visitors scroll (the default) or scroll away, and the phone menu can open full screen (the default) or as a simple list.

= 1.0.9 =
* Phone menu: the header's menu opens full screen in the site's colours (the deep colour with a glow of the Noto primary and secondary), with large links that slide in and a round close button. Works in every kit; a kit or site can restyle it.

= 1.0.8 =
* The Wellness kit is whole again: its kit.json, header, footer and images had been dropped by mistake in 1.0.5, leaving only its pages, so it didn't show under Tema → Site kits.

= 1.0.7 =
* The Corporate kit is Koller Search's: it now shows only on kollersearch.com and staging.wolf1987.com. Other sites don't see it under Tema → Site kits. Needs W87 Core 0.29.0 (older Core still lists it everywhere).

= 1.0.6 =
* Corporate kit: the same navy header on every page (the home and contact pages no longer switch to a white header).
* Corporate kit finished: the Contact page's form works (built into W87 Viza 0.5.0, no form plugin), and placement pages follow KollerSearch.com: a navy hero, the date, the announcement or a one-line summary, a client panel with logo or name, Client, Role and Status, and three related placements. Other posts show as articles. Needs W87 Viza 0.5.0 and W87 Core 0.28.0.
* The single post template's body is now the "Post" template part, so a kit (or the Site Editor) can give posts their own layout. Unchanged for sites that don't.
* Favicon: when no Site Icon is set in WordPress, the browser icon is the Noto favicon (or the Noto mark), the same way the logo already falls back to Noto.

= 1.0.5 =
* The Recruiting kit is now called Corporate and follows KollerSearch.com exactly. Installing it also creates its menu, a Placements category and the Guided client Command Center with Team, Placements and Clients quick actions. Needs W87 Core 0.27.0.
* Button shadows follow the Noto primary colour instead of a fixed magenta, so another brand never shows a pink glow.
* Corporate kit: the phone menu opens full screen in the brand's navy and accent colours, with the logo in white and large menu links.

= 1.0.4 =
* New site kit: Recruiting (now Corporate). Eight pages for an executive search or recruiting firm (Home, Expertise, Values, Clients, Placements, Team, a sample profile, Contact), built in W87 Viza so every page opens in the builder. Navy and accent colours from Noto, its own header, footer and stylesheet. Needs W87 Viza 0.4.0 and W87 Core 0.26.0.

= 1.0.3 =
* Images keep their proportions: an image with width and height in its HTML no longer stretches when its width shrinks. The rule has no weight, so any page or block style that sizes an image still wins.

= 1.0.2 =
* Design system effects 2026.12.06.1, moved into the theme from the W87 Header + Styles block on wolf1987.com:
* Buttons use the new Action gradient (magenta to blue), and outline buttons fill with it on hover and keyboard focus.
* The site name in headers and footers uses the signature Wordmark gradient.
* Cards and panels show the Neon Orbit ring on hover and keyboard focus. It stays still, and cards stop lifting, when the system asks for reduced motion.
* Both gradients follow the W87 Noto brand colours, like the button gradient already did.

= 1.0.1 =
* Kit acceptance testing fixes. The site name in the headers and footers of seven kits (all but Creative Agency) was still a page heading, so their pages had three main headings; it is now plain text, so each kit page has one.
* Kit heroes have more room above the small heading, so long headlines (Wellness, Hospitality, Restaurant) no longer sit tight under the site header.

= 1.0.0 =
* The default header and footer show only real site content. The footer lists the site's own published pages, the contact email from W87 Core (Tema > Theme Settings > Site contact) and a Get in touch button; the header button goes to the Contact page. Anything the site does not have is left out: no sample email, no links to pages that do not exist, no agency text.
* The footer's bottom bar links the Privacy Policy when the site has a published one.
* The contact section pattern uses the site's contact email.
* The site name in headers and footers is no longer a page heading, so each page has one main heading.
* Needs W87 Core 0.17.7 or later for the contact email (without it the email is simply left out).

= 1.0.0-rc4 =
* Kits bring their own header and footer. No white strip between header, page and footer.
