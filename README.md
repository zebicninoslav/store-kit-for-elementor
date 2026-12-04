# Store Kit for Elementor

Focused Elementor widgets for WooCommerce stores and business sites. Each widget does one job well, loads its CSS and JavaScript only on pages that use it, and can be switched off completely.

**[Try the live demo →](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/zebicninoslav/store-kit-for-elementor/main/playground/blueprint.json)** (opens WordPress Playground in your browser, nothing to install)

## Widgets

| Widget | What it does | Needs |
|---|---|---|
| **AJAX Product Grid** | Product grid with category tabs, a price range and a sort menu. Filtering and "Load more" never reload the page. | WooCommerce |
| **Frequently Bought Together** | The product plus two or three matches (cross-sells, upsells, related or hand-picked), a live total, and one button that adds the checked ones through WooCommerce's own AJAX add to cart. | WooCommerce |
| **Free Shipping Bar** | "Add €15 more for free shipping" with a progress bar. Reads the minimum from the customer's shipping zone and updates live from the Store API, also on the block cart and checkout. | WooCommerce |
| **ACF Repeater Grid** | Any ACF repeater as cards or as an accordion, with optional FAQPage schema. Handles text, WYSIWYG, image (array, ID or URL) and link sub-fields. | ACF PRO or Secure Custom Fields |
| **Pricing Table** | Plans with a monthly / yearly switch, a highlighted plan and a feature list. Both prices are in the HTML, so it works before JavaScript loads. | – |

## How it's built

- **Classic Elementor widgets** (`Widget_Base`), which work side by side with Elementor 4's Atomic elements.
- **Logic separate from the widget.** Each widget has a plain PHP class (query, HTML, REST route) and a thin Elementor class (controls and render). The first page renders in PHP; every next page comes from the same code over REST, so the markup is identical.
- **Assets only where used.** Scripts and styles are registered once and enqueued by Elementor through `get_script_depends()` / `get_style_depends()`.
- **Switch widgets off** under *Settings → Store Kit*. A switched-off widget loads no PHP, CSS or JS.
- **Safe input.** Every REST parameter is validated by its schema and normalized again in PHP (whitelisted sort keys and image sizes, capped page size, integer category ids). Output is escaped field by field.
- **Accessible.** Real buttons with `aria-pressed` for tabs, labelled price inputs, a live region for result counts, visible focus styles, and focus moves to the first new product after "Load more".
- **WooCommerce friendly.** Uses WooCommerce's own AJAX add to cart and fires its `added_to_cart` event, so mini carts and counters update. The shipping bar uses the same maths as WooCommerce's Free Shipping method. Respects catalog visibility and the "hide out of stock" setting, and declares HPOS compatibility.
- **Editor friendly.** Widgets that depend on data show a short hint in the Elementor editor when something is missing, and nothing at all to visitors. Dynamic widgets opt out of Elementor's element cache.

## Structure

```
store-kit.php                  Plugin header, constants, bootstrap
includes/
  class-store-kit-plugin.php   Registers the category, widgets and assets
  class-store-kit-widgets.php  Widget list, requirements, active widgets
  class-store-kit-settings.php Settings → Store Kit
assets/store-kit.js / .css     Shared helpers: init per widget, REST requests, price format
widgets/<widget>/
  <widget>.php                 Logic without Elementor (queries, HTML, REST)
  widget.php                   Elementor controls and render
  <widget>.css / .js           Loaded only where the widget is used
playground/                    Demo shop for WordPress Playground
```

## Requirements

WordPress 6.6+, PHP 7.4+, Elementor 3.20+. WooCommerce for the store widgets, ACF PRO or Secure Custom Fields (both include the repeater field) for the ACF widget.

## Author

Ninoslav Zebic, WordPress & WooCommerce developer: [zebicninoslav.github.io](https://zebicninoslav.github.io/)

License: GPL-2.0-or-later
