# RM Booking Application

This custom Wordpress plugin powers the Concierge Dry Cleaners booking
experience at https://conciergedrycleaners.com.au/booking/. It provides a
full-scale workflow for selling weekly subscriptions and one-off laundry
pickups, collecting customization add-ons, persisting data as
Gutenberg-friendly CPTs, sending branded notifications, and visualizing
bookings on an internal calendar.

## Requirements

- WordPress 6.4+
- PHP 8.1+
- Advanced Custom Fields PRO (for Gutenberg integration)
- Cron enabled on the server (for reminder & recurring invoices)

## Installation

1. Copy the plugin folder `rm-booking/` into
   `wp-content/plugins/rm-booking`.
2. In wp-admin, activate **RM Booking Application**.
3. Visit **Bookings → Booking Calendar** to confirm the FullCalendar view
   loads.
4. Ensure Elementor caches / LiteSpeed caches are cleared so the React
   booking form assets load on the front-end (the shortcode is
   `[rm_booking_form]`).

## Shortcode & Gutenberg Blocks

### Booking Form

- Use `[rm_booking_form]` on any page.
- The shortcode self-enqueues a React front-end (`assets/js/booking-form.js`)
  which mirrors the LaundryPickup layout:
  - Subscription selector
  - Package selector (auto-hidden for one-off plans)
  - Customizations grid
  - Service area & schedule inputs
  - Upload control
  - Live price breakdown
- AJAX submission hits `admin-ajax.php?action=rm_booking_submit`, stores the
  booking in the `rmb_booking` CPT, uploads the optional photo, and triggers
  email notifications.

## Custom Post Types & Meta

| CPT                  | Purpose                                     |
|----------------------|---------------------------------------------|
| `rmb_subscription`   | Weekly vs. One-Off plans + description      |
| `rmb_package`        | Weight tiers, price per kg, billing type    |
| `rmb_customization`  | Optional add-ons with per-kg or flat pricing|
| `rmb_booking`        | Actual customer bookings                    |

Bookings capture:

- Customer contact info
- Service address
- Pickup date/time
- Selected subscription/package/customizations
- Optional photo
- Derived totals (zone fee, base price, custom price, grand total)

## Email Notifications

`includes/class-rmb-emailer.php` sends fully branded HTML emails using the
Concierge Dry Cleaners logo. The template is shared by:

- Admin notification
- Customer confirmation
- Recurring invoice reminder
- Day-before pickup reminder (from daily cron)

## Cron Jobs

- `rmb_daily_booking_reminder`
  - Sends tomorrow reminders
  - Processes recurring invoices
  - Scheduled on activation, unscheduled on deactivation

## Admin Booking Calendar

- Located at **Bookings → Booking Calendar**
- Powered by FullCalendar via a CDN and a REST endpoint
  (`/wp-json/rm-booking/v1/events`)
- Weekly bookings show repeated 7-day occurrences
- Clicking an event opens the booking editor in a new tab

## Development Notes

- React form relies on `wp-element`; ensure no plugin/theme dequeues it.
- If using LiteSpeed or other page optimizers, exclude the following from
  "Delay JS":
  - `/wp-includes/js/dist/element.min.js`
  - `/wp-content/plugins/rm-booking/assets/js/booking-form.js`
- REST namespace `rm-booking/v1` currently serves calendar events. Extend it
  as needed for future AJAX integrations.

## Shortcode Parameters (future-ready)

Currently the shortcode has no attributes. If required, register filters for
`rmb_booking_should_enqueue_assets` or extend `Frontend::build_subscription_payload()`.

## Support

For concierge dry cleaners staging/prod issues, contact
mariel.upward@gmail.com or the RM Dev team. For plugin bugs, open an issue in
the repo or email richard.medina@rmdev.com.

# booking
