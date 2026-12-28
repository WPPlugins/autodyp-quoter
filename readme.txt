=== AutoDyP Quoter ===
Contributors: interactivo
Tags: quote, calculator, auto body, car repair, chile
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Auto body and paint quote calculator: customers tap the damaged parts of a car drawing and see a reference price range and the estimated days.

== Description ==

AutoDyP Quoter ("DyP" stands for "desabolladura y pintura", Spanish for dent repair and paint) adds an interactive quote calculator to your body shop's website. It answers the first question every customer asks after a crash: how much will the repair cost?

The customer taps a part on the drawing of a sedan (top view and both sides), picks the damage level and sees, at once:

* a reference price range with your own rates, with or without tax (IVA);
* the estimated number of business days.

Then the customer can send the quote to your shop with one tap, through their own WhatsApp or email app, with the parts, damage levels, range and days already written.

= Features =

* Interactive sedan drawing with 15 body parts: bumpers, hood, roof, trunk, fenders, doors and rocker panels.
* Three damage levels: paint or scratch only, light dent, heavy hit.
* Your own net rates and base days per part and damage level, with a one-click percentage adjustment and suggested values.
* Tax rate and label, net or tax-included display, range margin (±%) and rounding, currency symbol and decimals.
* "Send by WhatsApp" and "Send by email" buttons that open the customer's own app with the quote written out.
* Shortcode `[autodyp_quoter]` (with optional `title` and `subtitle`) and a "Cotizador DyP" block.
* Works on phones: parts are easy to tap and the layout turns into one column.
* Interface in Spanish, prices in Chilean pesos by default; currency and tax can be changed.

= Reference values only =

Prices are a reference range calculated in the visitor's browser with the rates you enter. The shop confirms the final price when it inspects the vehicle.

= No personal data stored =

AutoDyP Quoter does not collect, store or send any personal data, and it does not connect to any external service. The WhatsApp and email buttons only open the customer's own app (through a wa.me or mailto link) with a pre-written message; nothing is sent until the customer sends it.

= AutoDyP Quoter Pro =

[AutoDyP Quoter Pro](https://interactivo.cl/autodyp-quoter-cotizador-desabolladura-pintura/) adds hatchback, SUV, pickup and motorcycle drawings, exact prices, paint type, part replacement and extra services, volume discounts, photos per part, PDF receipts, quotes stored in WordPress, intake booking based on the shop's capacity, and AI photo review.

== Installation ==

1. Upload the plugin through Plugins > Add New > Upload Plugin, or search for "AutoDyP Quoter".
2. Activate it.
3. Go to AutoDyP Quoter in the admin menu, enter your rates, tax and your shop's WhatsApp number and email, and save.
4. Add the shortcode `[autodyp_quoter]` or the "Cotizador DyP" block to a page, or use the button that creates a draft page with the quoter.

== Frequently Asked Questions ==

= Is the price shown an offer? =

No. It is a reference range calculated with your rates, and the quoter says so. The shop confirms the price after inspecting the vehicle.

= Where do the quotes go? =

To your WhatsApp or email, through the customer's own app, only if the customer sends the message. The plugin does not store them. If you need quotes stored in WordPress, AutoDyP Quoter Pro does that.

= Can I quote SUVs, pickups or motorcycles? =

This edition quotes sedans. AutoDyP Quoter Pro adds hatchback, SUV, pickup and motorcycle drawings.

= Can I change the texts? =

The title and subtitle can be set in the shortcode (`[autodyp_quoter title="..." subtitle="..."]`) or in the block. The text under the range is set in the settings. All texts can be translated.

== Screenshots ==

1. The quoter: the customer marks the damaged parts and sees the reference range, the estimated days and the buttons to send the quote by WhatsApp or email.
2. Settings: net rates and days for each part and damage level.

== Changelog ==

= 1.0.0 =
* First release in the WordPress.org plugin directory.

== Upgrade Notice ==

= 1.0.0 =
First directory release.
