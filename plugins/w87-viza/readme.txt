=== W87 Viza ===
Contributors: wolf1987
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.6.1
License: GPLv2 or later

The W87 visual builder.

== Description ==

* A full-window builder: open it from W87 Core > Tema > Builder, "Edit in Viza" on Pages or on a Site Kit page.
* Build live on the page: click any element to select it, type straight into headings and text, and change the rest in the Inspector (Content, Style, Advanced).
* Avada-style layout: Section > Columns > elements. Columns 1 to 4 with one click, up to six per section, each with its own width.
* Elements: Heading, Text, Button, Image, Card, Icon, Video, Quote, Testimonial, Spacer, Divider, Form (a built-in contact form, or your form plugin's shortcode) and Map.
* Ready-made sections: Hero, Features, Text and image, Testimonials, Call to action, Contact.
* Navigator: the page's structure, drag to reorder.
* Desktop, tablet and mobile views. Library and Inspector can be hidden; with the library hidden the Inspector floats over the page.
* Stored as [w87_*] shortcodes in the page content, like Avada.
* Saves a draft as you work. On a published page the draft waits beside the live page and only Preview shows it. Publish makes it live; WordPress keeps the previous version as a revision. Discard draft goes back.
* Pages made with the WordPress editor can be brought in: their content comes along as one block you can build around.
* The W87 blocks from Viza 0.1 (Hero, Grid, Card, Testimonial, Pricing, Team, Call to Action, Icon, Map) keep working in the block editor.

== Changelog ==

= 0.6.1 =
* Menu element: the phone menu is always full screen; the "Menu on phones" drop-down option is removed.

= 0.6.0 =
* New Menu element: the site logo, a menu and an optional button, for headers built in Viza. Switches for "Stays on top while scrolling" (keeps its section at the top of the screen) and "Menu on phones": full screen in the brand colours, or a simple list. Light or dark colours.

= 0.5.2 =
* Contact form: a human check ("Human check: 5 + 7 = ?"), on by default and switchable in the Form element. The numbers come from the form's signed time stamp, so the answer is checked without storing anything and cached pages keep working. A wrong answer brings the visitor back with a clear note.
* Contact form fields read across in pairs like KollerSearch.com: Name | Company, then Email | Phone.

= 0.5.1 =
* Post list: "Show these posts" picks posts by ID, in the order given, in place of the latest posts.
* Post list: "Split titles at" (for example Hires|Appoints) shows the part before the word in bold and the rest on its own line, as client and role.
* Post list: an optional arrow after each post.
* Post page: several split words, separated by |.

= 0.5.0 =
* Form element: a built-in contact form (name, email, optional phone and company, message). Messages are emailed to the address set on the element, or the site's admin email, with Reply-To set to the visitor. Every message is also kept under Messages in the dashboard, so nothing is lost if the host can't send email.
* Spam protection without a plugin or a puzzle: a hidden field, a signed time stamp (too fast or older than a week is refused) and at most 5 messages per visitor in 10 minutes. The address messages go to never appears in the page. Works on cached pages.
* A form plugin's shortcode can still be pasted in, and then shows in place of the built-in form.
* New Post page element ([w87_post]) for a theme's single-post template: hero with title, date, the post, related posts. Posts in a chosen category get the announcement layout: a client panel (logo, or the client name), Client, Role and Status, and related announcements. Client and role come from the w87_client field or the title ("Acme Hires Chief Executive Officer").

= 0.4.3 =
* Posts element: the logo panel link is no longer underlined, so a client name shows cleanly.

= 0.4.2 =
* Columns get the Advanced fields (anchor, CSS class, hide on phones), so kit classes on columns are kept.
* Posts element: a post without a featured image shows its client name (the w87_client field) in the logo panel.
* Primary button shadow follows the brand colour instead of a fixed magenta.

= 0.4.1 =
* Logo wall: screen readers announce when a search or filter matches nothing.

= 0.4.0 =
* New elements: List (points with icons, 1 to 4 columns, or icons above), Number (a figure with label and text, or the number of posts in a category), Logo wall (client logos as tiles or a strip, optional filter buttons and search, grey until hovered), and Post list (latest posts of a category as cards, small tiles or rows, with a "Load more" button).
* Sections with a photo can shade it evenly or fade from the left or right, in any palette colour.
* Headings: eyebrow with lines either side, a bar on the left, or a short line above.
* Cards: Profile (round photo on a tinted panel) and Photo header looks.
* 20 more icons, among them handshake, target, document, database, scales, search, trend, trophy, building, bridge, palm, LinkedIn, briefcase, idea, coins, video, megaphone, gear, arrow and quote.
* Line breaks inside settings are kept when a page is saved.
* A page whose content starts with a Viza section (saved by an import, the REST API or a Tema kit) becomes a Viza page by itself.
* Viza pages run edge to edge: the theme's side padding no longer boxes the sections in.

= 0.3.0 =
* Rebuilt to Vincent's Viza mockups (9 screens, 3 Dec 2026). Roomy Studio on wide windows: Page tools and Settings sit beside the canvas, shown and hidden with "Hide library" and "Show settings". Canvas First below 1280px: the panels stay tucked away and float over the canvas with a Collapse button.
* Settings no longer open by themselves when you select something; open them with "Show settings" or the pen on the canvas toolbar.
* Canvas toolbar from the mockup: move, settings, duplicate and more, with "Add column" under it. A selected section shows its box, its label and a Columns 2 / 3 / 4 row.
* Library: the mockup's six Essentials, "Existing blocks still supported" (each one adds that part), then the other elements. Ready-made sections renamed, with two new ones: Quote & image, and Contact strip.
* Navigator shows the page structure: each section with its parts on one line, the selected one marked, the theme's header and footer when the page has them. Drag sections to reorder.
* Click the page title at the top to open Page settings.
* Follows W87 Core's Appearance (Light, Dark or Auto). Dark is the mockup.
* Publish stays bright; with nothing new it says so instead of doing nothing.
* The whole app scales down in steps on smaller windows.

= 0.2.2 =
* Click any text on the page and type: it is editable straight away, with no need to select it first.
* Settings changes show on the page faster.
* Sidebars: Page tools and the Inspector collapse to a thin strip with an arrow, Viza remembers how you left them, ⌘/Ctrl \\ and ⌘/Ctrl I toggle them, and on narrow windows they start closed.

= 0.2.1 =
* Columns 1-4 and Add column change only the side-by-side columns; a full-width column (such as a heading above cards) stays as it is.
* Headings keep the case you type, whatever the theme does to headings.
* The Inspector's "Selected on page" shows a snippet of the element's text.

= 0.2.0 =
* New builder, built to the Viza mockups: full window, live on the page, plain JavaScript and jQuery, [w87_*] shortcodes. Replaces the 0.1 block-editor builder; the 0.1 blocks stay.

= 0.1.2 =
* "Unsaved changes" clears when you undo back to the saved page. Compact Tema tabs on the Builder screen.

= 0.1.1 =
* Discard draft. Settings panel titles are readable in the Command Center look.

= 0.1.0 =
* First release: the Builder for pages and the W87 blocks.
