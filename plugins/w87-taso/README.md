# W87 Taso 0.1.1 — Foundation

Taso is W87's booking, scheduling, and reservation product. It is intended to reduce dependence on per-site booking software such as Amelia while keeping the familiar WordPress workflow.

## What this first build establishes

- Separate catalog entries for bookable services, practitioners, and group events such as classes and workshops.
- Service duration, price, and buffer metadata. Prices are whole numbers of the currency's ISO 4217 minor unit (cents for USD) with the currency code saved beside them, so WooCommerce's display setting for decimals never changes a stored price.
- Group event capacity and price metadata.
- A private booking table for appointment and event reservations. Customer contact details do not live in public post metadata.
- A foundation admin area that states clearly that public booking, availability, confirmations, and payments are not ready yet.

## A sample booking journey

The first experience to support:

1. Choose a service or group experience.
2. For appointments, select a practitioner, date, and available time. For events, select a scheduled session.
3. Confirm and receive appointment details and next steps.

The public classes page is a separate event-list workflow. Taso should treat events as capacity-limited group registrations, not as appointments with a different label. Many sites already rely on WooCommerce for checkout, coupons, gift cards, and customer accounts, so WooCommerce is the planned payment bridge instead of a new payment processor.

## Privacy and access (0.1.1)

- The catalogue is private until the public booking flow exists: no front-end pages, archives, search results or sitemap entries, and the REST API answers only people who can edit it. When it goes public its addresses are `/services/`, `/practitioners/` and `/classes/`. Sites that already use those addresses can change them with the `w87_taso_catalogue_slugs` filter. The `w87_taso_catalogue_public` filter turns public pages on.
- Only Administrators and Editors can manage the catalogue (their own `*_w87_taso_items` capabilities). The `w87_taso_catalogue_roles` filter changes which roles get them.
- Booking customers are covered by Tools > Export Personal Data and Erase Personal Data. Erasing anonymises the name, email and phone but keeps the booking row so schedules stay correct. Suggested privacy policy text is added under Settings > Privacy.
- Updating the plugin by uploading a new zip runs any needed database upgrade on the next page load.
- Deleting the plugin from Plugins removes its bookings table, catalogue, settings and capabilities. Add `define( 'W87_TASO_KEEP_DATA', true );` to wp-config.php first to keep them.

## Development sequence

1. **Catalog and data foundation** — this build: services, practitioners, group events, private reservation storage.
2. **Availability** — practitioner weekly hours, service duration and buffer, time zone handling, closures, holidays, and overlapping-booking protection.
3. **Booking flow** — accessible service/practitioner/date/time steps, privacy-conscious customer fields, confirmation, cancellation, and rescheduling.
4. **Commerce** — optional WooCommerce checkout, deposits/full payment, coupons, and gift cards; graceful operation for businesses that do not take online payment.
5. **Operations** — email/SMS notifications, staff views, reporting, exports, retention controls, and migration/import tools.
6. **Classes and workshops** — session schedules, attendee capacity, waitlists, group registration, and event reminders.
7. **Amelia migration and compatibility** — staged export/import, preserve existing bookings, and verify a full sample workflow before considering any live replacement.

## Current limits

This is an internal development foundation, not a replacement ready for client or live booking use. It does not yet expose a public booking form, calculate availability, accept payment, send confirmations, or import Amelia records. Activating it on a live site would only add the catalog types and storage table; it would not replace Amelia.

## Technical direction

- PHP 7.4+ and WordPress 6.5+.
- Works without W87 Core; Core may detect the `W87 Product: taso` header.
- Catalog content uses WordPress post types and REST fields for Viza and the block editor.
- Reservation records use a dedicated indexed table to support date/time queries and customer privacy. Store times in UTC and display them in the site's selected time zone.
- WooCommerce remains the optional commerce layer; Taso should never store card details.
- Keep Amelia integration isolated to a future import/migration adapter. Taso must own its own services and booking records.
