=== Schedule Harbor ===
Contributors: robbiecalvin
Tags: scheduling, appointments, consultation, booking
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Collect consultation requests, review them in WordPress, and optionally offer payment through WooCommerce.

== Description ==

Embed an appointment request form with [schedule_harbor], or create a page from the Schedule Harbor page template. Visitors select a preferred date and time in your site's timezone. Review the requests in the WordPress dashboard and optionally receive administrator notifications.

With Quote Harbor 1.0.1 or later, you can accept signed consultation links from estimates. Enable the integration in Schedule Harbor and configure the scheduling page in Quote Harbor. A valid link can prefill contact details and include the consultation quote amount due.

If WooCommerce payments are enabled, requests with an amount due generate a pending WooCommerce payment order. Guests follow the payment link to pay. Payment does not confirm the requested time.

== Installation ==

1. Upload and activate Schedule Harbor.
2. Configure your fee and optional integrations under Schedule Harbor Settings.
3. Add [schedule_harbor] or [schedule_harbor_page] to a WordPress page.

If upgrading from Quick Schedule, deactivate Quick Schedule before activating Schedule Harbor. Existing appointment records, booking field choices, and the original booking and page shortcodes carry over. Replace old cart-based payment links before collecting payment.

== Privacy ==

Schedule Harbor stores contact information, preferred times, notes, and payment references in the WordPress database. Notification email goes to the administrator address when enabled. When WooCommerce payments are enabled, contact details and amounts are also stored in the linked WooCommerce order.

== Changelog ==

= 1.0.0 =
* Initial standalone WordPress.org edition.
