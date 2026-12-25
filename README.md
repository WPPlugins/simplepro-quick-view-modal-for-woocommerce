# SimplePro Quick View Modal for WooCommerce (Free Core)

Lightweight, accessible, WordPress.org-ready Quick View plugin for WooCommerce built on a **Core (Free) + [Pro Add-on](https://simpleproplugins.com/product/simplepro-quick-view-modal-pro/)** architecture.

- **Live Demo & Comparison:** [Try SimplePro Quick View Modal Demo](https://simpleproplugins.com/simplepro-quick-view-modal-demo/)
- **Pro Add-on:** [SimplePro Quick View Modal Pro for WooCommerce](https://simpleproplugins.com/product/simplepro-quick-view-modal-pro/)

## Requirements
- WordPress 6.2+
- PHP 7.4+
- WooCommerce 7.0+ (HPOS & Cart/Checkout Blocks compatibility declared)

## Installation
1. Copy `simplepro-quick-view-modal-for-woocommerce/` into `wp-content/plugins/`.
2. Activate **WooCommerce** and then **SimplePro Quick View Modal for WooCommerce**.
3. Open **WooCommerce → Quick View** to configure trigger type, position, button text, category visibility, popup transition effect, and Next/Previous navigation.

## Shortcode Usage
```text
[simpleproqv_button]
[simpleproqv_button id="123"]
[simpleproqv_button id="123" text="Preview" type="link" class="my-custom-class"]
```
- `id` — WooCommerce product ID (defaults to current product in loop/single templates).
- `text` — Optional override for trigger label.
- `type` — Optional override: `button`, `link`, or `popup`.
- `class` — Optional extra CSS class.

## Template Override
Copy `templates/popup-content.php` to:
```text
wp-content/themes/your-theme/simplepro-quick-view-modal-for-woocommerce/popup-content.php
```

## PHP Hooks & Filters

### Actions
- `simpleproqv_free_loaded( SIMPLEPROQV_Plugin $plugin )` — Fires after the Free core initializes (primary entrypoint for Pro add-ons).
- `simpleproqv_enqueue_assets( SIMPLEPROQV_Frontend $frontend )` — Fires after Free CSS/JS assets are enqueued.
- `simpleproqv_before_render_template( WC_Product $product )` / `simpleproqv_after_render_template( WC_Product $product )` — Scoped hooks around template rendering (used by Pro for modal-only filters).
- `simpleproqv_before_product_image( WC_Product $product )` — Before product image inside modal.
- `simpleproqv_after_product_image( WC_Product $product )` — After product image (used by Pro for gallery thumbnails).
- `simpleproqv_render_add_to_cart( WC_Product $product )` — Replaces default `woocommerce_template_single_add_to_cart()` when hooked.
- `simpleproqv_render_summary_field_{key}( WC_Product $product )` — Renders custom field keys added via `simpleproqv_summary_fields`.
- `simpleproqv_after_summary( WC_Product $product )` — After summary column (used by Pro for View Product Details button).
- `simpleproqv_after_product_content( WC_Product $product )` — After product grid (used by Pro for Related Products).
- `simpleproqv_settings_tab_content_{tab_slug}( SIMPLEPROQV_Settings $settings )` — Renders custom tabs on **WooCommerce → Quick View**.
- `simpleproqv_wpml_register_strings( SIMPLEPROQV_WPML $wpml, array $options )` — Fires when dynamic WPML strings are registered.
- `simpleproqv_polylang_register_strings( SIMPLEPROQV_WPML $wpml, array $options )` — Fires when Polylang strings are registered.

### Filters
- `simpleproqv_summary_fields( array $fields, WC_Product $product )` — Control order and visibility of modal summary fields (`title`, `rating`, `price`, `excerpt`, `add_to_cart`, `meta`).
- `simpleproqv_trigger_icon_html( string $icon_html, string $type, WC_Product $product )` — Replace the default eye SVG icon inside triggers.
- `simpleproqv_display_mode( string $mode )` — Switch between `modal`, `drawer`, and `inline` display modes.
- `simpleproqv_dynamic_css( string $css, SIMPLEPROQV_Settings $settings )` — Append custom CSS custom properties inline to `simpleproqv-style`.
- `simpleproqv_frontend_script_data( array $data )` — Filter localized `simpleproqvData` configuration object.
- `simpleproqv_settings_tabs( array $tabs )` — Register additional tabs in the settings screen.
- `simpleproqv_locate_template( string $resolved, string $template_name, string $default_path )` — Override resolved template file path.
- `simpleproqv_is_product_allowed( bool $allowed, WC_Product $product )` — Override category visibility rules.
- `simpleproqv_pro_upgrade_url( string $url )` — Customize Pro upgrade link in the upsell tab.

## JavaScript Events (on `document`)
- `simpleproqv_popup_before_load` — Fired before replacing modal HTML (tear down per-product listeners here).
- `simpleproqv_popup_loaded` — Fired after new product markup is mounted and WooCommerce variation forms are re-initialized. Detail: `{ dialog, content, productId, trigger }`.
- `simpleproqv_popup_before_close` — Fired just before the modal closes.

## Multilingual (WPML / Polylang) & RTL
- `wpml-config.xml` registers `simpleproqv_settings.button_text`, `simpleproqv_pro_settings.view_details_text`, and the `[simpleproqv_button text="..."]` shortcode attribute.
- `SIMPLEPROQV_WPML` translates product IDs and `product_cat` filter IDs into the active language automatically.
- `assets/css/simpleproqv-rtl.css` loads automatically when `is_rtl()` is true and mirrors icons, close button, navigation arrows, and horizontal slide transitions.
