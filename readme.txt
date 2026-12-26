=== FormChime Volume Discounts and Shipping Progress ===
Contributors: formchime
Tags: volume discount, quantity discount, free shipping bar, bulk discount, tiered pricing
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Quantity discount for WooCommerce with a product-page tier table, plus a free-shipping progress bar for product and cart pages.

== Description ==

This plugin adds two related features to a WooCommerce store: a quantity discount and a free-shipping progress bar. Everything described on this page is included and works in this plugin.

**Volume discount**

Set one store-wide discount tier, for example "Buy 2, save 10%". The offer is shown in a small table on each product page, and the discount is applied automatically in the cart when a shopper adds the required quantity of a product.

* Variations of the same product count together toward the tier quantity.
* The variation the shopper chose never changes — only its price changes.
* Prices are recalculated from the catalog price each time, so the discount does not compound when the cart is updated.
* Coupon codes still work on top of the discounted price.

**Free shipping progress bar**

Set a free-shipping threshold, for example 50 in your store currency. A progress bar on product pages and in the cart shows how close the cart subtotal is to that threshold, with messages you can edit, such as "You're {amount} away from free shipping" before the threshold and "You've unlocked free shipping!" after it. The bar updates after AJAX add-to-cart, and you can also place it anywhere with the shortcode `[formchime_shipping_bar]`.

The bar is display-only: it does not create a shipping rate. Set your actual free-shipping rate in WooCommerce > Settings > Shipping, using the same threshold.

**How to set it up**

1. Install and activate WooCommerce, then install and activate this plugin.
2. Go to WooCommerce > Volume & Shipping Progress.
3. Set the buy quantity and save percentage for the discount tier, and keep "Enable volume discount" checked.
4. Set the free-shipping threshold and messages, choose whether the bar shows on product pages and in the cart, and pick a bar color.
5. In WooCommerce > Settings > Shipping, make sure a free-shipping rate exists with the same threshold.
6. Save, then view a product page and the cart to see the tier table and progress bar.

**Pro Version**

A separate, optional Pro plugin from FormChime, FormChime Volume Discounts and Shipping Progress Pro, adds a multi-rule priority engine for products and categories, B2B and user-role tiers, scheduled campaigns, a progress bar with up to 5 tiers including a free gift and an extra percentage discount, per-currency thresholds, and local conversion analytics. None of those features are included in, or required by, this plugin. Details and checkout: https://checkout.freemius.com/plugin/49000/plan/86536/

Built by FormChime, a solo indie developer.

== Installation ==

1. Install and activate WooCommerce.
2. Upload this plugin or install it from WordPress.org, then activate it.
3. Go to WooCommerce > Volume & Shipping Progress.
4. Set your discount tier (for example Buy 2, save 10%) and your free-shipping threshold.
5. Make sure WooCommerce > Settings > Shipping has a matching free-shipping rate.

== Frequently Asked Questions ==

= Does it change the variation my customer picked? =
No. Only the price changes. Variations of the same product count together toward the tier quantity.

= Do coupon codes still work? =
Yes. Coupons apply on top of the discounted price as usual; this plugin does not block them.

= Does the bar create a free-shipping rate? =
No, it only displays progress toward the threshold you set. Create the free-shipping rate in WooCommerce > Settings > Shipping and use the same threshold in the bar settings.

= Where does the bar appear? =
On product pages and in the cart, if those options are enabled in the settings. You can also place it anywhere with the shortcode `[formchime_shipping_bar]`.

= What data does it collect? =
None. This plugin makes no external calls and stores only its settings in your WordPress database. The settings are removed when the plugin is uninstalled.

== Screenshots ==

1. Tier table on the product page: Buy 2, save 10%.
2. Cart with the tier discount applied automatically.
3. Free-shipping progress bar in the cart.
4. Settings page: discount tier, bar placement, threshold, and messages on one page.

== Changelog ==

= 1.0.2 =
* Added an optional "Upgrade to Pro" card on this plugin's own settings page and an "Upgrade to Pro" link on the Plugins screen. Both link to the separate Pro plugin and are hidden when that plugin is active.

= 1.0.1 =
* Renamed to FormChime Volume Discounts and Shipping Progress.
* This plugin now contains only the features described above, with no licensing code: one store-wide discount tier and one free-shipping progress goal, both fully usable. Additional features are offered in a separate Pro plugin.
* Fixed the Plugin URI, removed the manual text-domain loading call, and added direct-access guards to all PHP files.

= 1.0.0 =
* Initial release.
