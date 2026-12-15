=== Inventory Guardian for WooCommerce ===
Contributors: syslantic
Tags: woocommerce, inventory, purchase orders, suppliers, stock
Requires at least: 6.6
Tested up to: 7.2
Stable tag: 1.0.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Suppliers, purchase orders, low-stock alerts and supplier bills for WooCommerce — in plain words, with big buttons.

== Description ==

WooCommerce knows how many products you have. It does not know who you buy them from, it cannot make a purchase order, and it cannot watch a supplier's bill for you. Inventory Guardian adds exactly those things, in plain everyday words, with very big buttons.

**What it does**

* **Today** — one screen that shows what needs you now: what is running low, which bills are late or due soon, and the money you still have to pay.
* **Running low — order more** — products that reach your low-stock line, grouped by supplier, each with "Only X left!" and "Order this many: N" already worked out for you.
* **Make an order in one tap** — one big button turns a supplier's low products into an order. Mark it "Sent — on its way" when you have told your supplier, and "Arrived ✓" when the boxes come in — the stock goes back into WooCommerce by itself.
* **Bills to pay** — every supplier bill in one list, with its pay-by date. Late bills are marked in red with the words "Not paid yet — late!". One big "I paid this ✓" button per bill.
* **Where money went** — what you spent with each supplier, side by side.
* **Suppliers** — the shops and people you buy from, kept in one list.
* **Bring suppliers in** — import your supplier list from a CSV file (for example, one exported from Stocky or a spreadsheet), with a plain report of what was added and what was skipped.

**Made to be simple**

Every screen does one job. Every button is big. Every colour signal comes with words — red is never the only message. If you can read a shopping list, you can use this plugin.

**Good to know**

* Works with WooCommerce's own stock settings: the low-stock line is the one you already set per product or shop-wide.
* High-Performance Order Storage (HPOS) compatible. Supplier orders live in this plugin's own tables and never touch WooCommerce order storage.
* No accounts, no tracking, no phone-home: the plugin makes no external connections at all.
* You tell your supplier about an order yourself (phone, email, message). This free plugin does not send email to suppliers.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it through Plugins > Add New.
2. Activate it. WooCommerce must be installed and active.
3. Find **Inventory Guardian** under the WooCommerce menu.
4. Add your suppliers, then open each product and set "Buy this from" in the Inventory tab.

== Frequently Asked Questions ==

= Does this plugin send my orders to suppliers? =

No. Making an order writes it down inside your shop. You tell your supplier yourself — by phone, email or message — and then mark the order "Sent" here.

= Where does the "Order this many" number come from? =

From your own numbers. On each product you can set "Order back up to". When stock falls to the low-stock line, we suggest ordering enough to get back up to that level. If you do not set one, we use three times the low-stock line.

= What happens when I mark an order "Arrived ✓"? =

Every line on the order is added back into that product's WooCommerce stock, using WooCommerce's own stock functions.

= Does it work with HPOS (High-Performance Order Storage)? =

Yes. The plugin declares HPOS compatibility and never reads or writes WooCommerce order storage. Its suppliers, orders and bills live in its own database tables.

= What is removed if I delete the plugin? =

Everything this plugin stored: its four tables and the three per-product fields (supplier, order-up-to level, cost price). Deactivating removes nothing — your data survives an accidental deactivation.

= Does the plugin collect any data about my shop? =

No. It makes no external connections, has no analytics, and shows no advertising.

== Screenshots ==

1. Today — what needs you now: running low, bills due, and money you still have to pay.
2. Running low — order more — low products grouped by supplier, with the order quantities worked out.
3. Orders — every order you made to a supplier, and where each one is.
4. Bills to pay — every bill, its pay-by date, and one big "I paid this" button.
5. Where money went — spend per supplier, side by side.
6. Suppliers — the shops and people you buy from.

== Changelog ==

= 1.0.2 =
* Removed the Plugin URI and Author URI headers, which pointed to a domain that does not resolve yet.

= 1.0.1 =
* All stored names now use the igfwc prefix (tables, product fields, admin screens). Shops upgrading from 1.0.0 keep their data: the old names are moved across on activation.
* The plugin header now declares the WooCommerce dependency.

= 1.0.0 =
* First release: Today, Running low, Orders, Bills to pay, Suppliers, Where money went, and CSV supplier import.

== Upgrade Notice ==

= 1.0.0 =
First release.
