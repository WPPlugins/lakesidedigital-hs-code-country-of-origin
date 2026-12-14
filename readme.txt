=== LakesideDigital HS Code & Country of Origin for Online Shops ===
Contributors: lakesidedigital
Tags: hs code, country of origin, customs, tariff, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add HS tariff codes, country of origin and customs descriptions to products and variations for international shipping and customs forms.

== Description ==

Every parcel that leaves the EU, the UK or the US needs a customs declaration, and carriers ask for the HS code (Harmonized System tariff number) and the country of origin of each item. Since 2021 the EU and the UK reject many shipments without them. This plugin stores both on every WooCommerce product and variation, fills gaps with category and shop defaults, and keeps the values with each order, so you, your invoice plugin and your shipping label tool always have them.

**On your products**

* **HS code, country of origin and customs description** in the Shipping tab of every product.
* **Per variation** – a variation can have its own code or origin, or use the product's.
* **Category defaults** – give a product category an HS code and origin once, and all its products without their own values use it.
* **Shop defaults** – one HS code and country of origin for everything else, e.g. if you make all products yourself.
* **Validation** – 6 to 14 digits; dots and spaces are optional and shown as 6109.10.00 in a readable format.

**Fast editing**

* **Products list column** "HS code / Origin" – inherited values are shown in grey.
* **Quick edit** and **bulk edit** – set the HS code or country of origin of hundreds of products in one step.
* **Customs Data screen** (WooCommerce > Customs Data) – how many physical products still lack an HS code or a country of origin, with a list to fix them.

**In orders**

* **Saved with each order item** – HS code, country of origin and customs description at the time of the order, even if you change the product later.
* **Shown in the admin order screen** below each item.
* **Optionally in order emails** and on the customer's order page.
* **Stored as order item meta** (`_ldhs_hs_code`, `_ldhs_origin`, `_ldhs_customs_desc`), so invoice, packing slip and label plugins that read item meta can print them.

**In your shop**

* **Country of origin** ("Made in") in the "Additional information" tab – and the HS code if you want to show it.
* **Variations** – the values change with the selected variation.
* **Shortcode** `[ldhs_customs_info id="123" show="hs,origin,desc"]` for custom layouts.
* **REST API** – the product meta is available in the WordPress REST API for your own integrations.
* **HPOS compatible.**

The free plugin is fully functional and has no limits on products or orders.

**Pro version**

* CSV import and export of HS codes, origins and descriptions by SKU
* Country-specific tariff numbers (e.g. 10-digit US HTS and 8-digit EU CN codes next to the 6-digit HS code)
* Commercial invoice / customs declaration per order, ready to print
* Missing-data report with CSV export
* Pass the values to shipping label integrations

The plugin stores the values you enter. It does not classify products or give customs advice; check the correct tariff number with your customs authority.

== Installation ==

1. Install and activate the plugin. WooCommerce is required.
2. Optional: open WooCommerce > Settings > Products > HS code & origin and set a default HS code and country of origin.
3. Set HS codes on product categories (Products > Categories) or directly in the Shipping tab of each product.
4. Check WooCommerce > Customs Data for products that still lack data.

== Frequently Asked Questions ==

= What is an HS code? =

The Harmonized System code is the international tariff number of a product. The first 6 digits are the same in over 200 countries; many countries add more digits (the EU uses 8 for the CN code, the US 10 for the HTS code). You can enter up to 14 digits.

= Where do I find the right HS code? =

In the tariff database of your customs authority, for example the EU TARIC database, the UK Trade Tariff or the US HTS search. The plugin stores the code; it does not choose it for you.

= Which value is used when a product has none? =

Variation → product → product category → shop default. The first value found is used. In the products list, inherited values are shown in grey.

= Are old orders updated when I change a product? =

No. The values are saved with each order item when the order is placed. For orders placed before the plugin was active, the admin order screen shows the current product values and marks them as such.

= Can my invoice or shipping plugin print the values? =

Plugins that print order item meta can use `_ldhs_hs_code`, `_ldhs_origin` (ISO country code) and `_ldhs_customs_desc`. Developers can also use the `ldhs_product_data` filter.

== External services ==

The plugin includes the Freemius SDK. Only if you opt in on the activation screen, basic site and account data is sent to Freemius (freemius.com) for license management and product improvement. If you skip the opt-in, nothing is sent. Terms: https://freemius.com/terms/ – Privacy: https://freemius.com/privacy/

== Screenshots ==

1. HS code, country of origin and customs description in the product's Shipping tab.
2. Products list with the HS code / Origin column and bulk edit.
3. Customs Data screen with products that lack data.
4. Country of origin in the "Additional information" tab.

== Changelog ==

= 1.0.1 =
* Wider HS code column in the product list.

= 1.0.0 =
* First release.
