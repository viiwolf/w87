# W87 Taso 0.1.0 — Foundation

Taso is W87's booking, scheduling, and reservation product. It is intended to reduce dependence on per-site booking software such as Amelia while keeping the familiar WordPress workflow.

## What this first build establishes

- Separate catalog entries for bookable services, practitioners, and group events such as classes and workshops.
- Service duration, price in the site's smallest currency unit, and buffer metadata.
- Group event capacity and price metadata.
- A private booking table for appointment and event reservations. Customer contact details do not live in public post metadata.
- A foundation admin area that states clearly that public booking, availability, confirmations, and payments are not ready yet.

## Solace-informed product flow

Solace's current public journey establishes the first experience to support:

1. Choose a service or group experience.
2. For appointments, select a practitioner, date, and available time. For events, select a scheduled session.
3. Confirm and receive appointment details and next steps.

The public classes page is a separate event-list workflow. Taso should treat events as capacity-limited group registrations, not as appointments with a different label. Solace already relies on WooCommerce for checkout, coupons, gift cards, and related customer accounts, so WooCommerce is the planned payment bridge instead of a new payment processor.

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
