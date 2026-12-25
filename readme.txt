=== SimplePro Quick View Modal for WooCommerce ===
Contributors: imemine
Tags: woocommerce, quick view, product preview, popup, modal
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fast, accessible Quick View modal for WooCommerce products with 8 CSS3 transitions, keyboard navigation, shortcode support, WPML/Polylang, and RTL.

== Description ==

**SimplePro Quick View Modal for WooCommerce** lets shoppers preview product details in a responsive, keyboard-accessible modal directly from your shop, category archives, or any page using a shortcode—without leaving the current listing.

**[Try the Live Demo & Compare Free vs. Pro →](https://simpleproplugins.com/simplepro-quick-view-modal-demo/)**

= Free Features =

* Three trigger types: **Button**, **Text Link**, or **Popup Icon Trigger**
* Flexible shop loop placement: **Before Add to Cart**, **After Add to Cart**, or **Overlay on Product Image**
* Manual placement anywhere via `[simpleproqv_button id="123"]` shortcode (optional `text`, `type`, `class` attributes)
* Editable & translatable button text
* Category visibility control (show only in selected `product_cat` terms; empty = all products)
* **8 CSS3 popup transitions**: `fade`, `zoom-in`, `zoom-out`, `slide-up`, `slide-down`, `slide-left`, `slide-right`, `flip`
* **Next / Previous product navigation** across visible products on the page
* **Mobile toggle**: enable or disable Quick View on small screens
* **Description source**: choose Short Description, Full Description, or Hidden
* **Product image size selector**: WooCommerce Single, Large, Medium Large, or Full
* **Appearance & Color controls**: modal background, overlay color & opacity, close icon color, and Quick View button colors
* Keyboard support (`Esc`, `Left`, `Right`) and reduced-motion friendly animations
* Built on native HTML `<dialog>` for proper focus management and screen-reader support
* Full **HPOS (High-Performance Order Storage)** compatibility
* **WPML & Polylang** ready (`wpml-config.xml` included)
* **RTL stylesheet** included

= Optional Pro Add-on =

Need deeper customization? **[SimplePro Quick View Modal Pro for WooCommerce](https://simpleproplugins.com/product/simplepro-quick-view-modal-pro/)** extends this lightweight core with:

* Reorderable summary fields (Title, Rating, Price, Excerpt, Add to Cart, Meta)
* Custom uploaded trigger icon & hover-only image overlay mode
* Gutenberg block (`simpleproqv/quick-view-button`) with live inspector settings
* Three display modes: Centered Modal, Slide-Over Sidebar Drawer, or Inline Cascading Preview
* Custom modal width and max height controls
* Product image gallery modes (Hidden, Classic Grid, or Interactive Slider), hover zoom, and fullscreen lightbox
* Related products section with configurable count
* Archive / AJAX Add to Cart inside the modal (including variable products), post-cart actions (stay, auto-close, redirect to checkout), and custom Add to Cart button label/colors
* Privacy-friendly social share icons (Facebook, X, Pinterest, WhatsApp, Email, Copy Link)
* Customizable "View Product Details" button (visibility, label, target)
* Automatic updates & priority support

[Explore SimplePro Quick View Modal Pro →](https://simpleproplugins.com/product/simplepro-quick-view-modal-pro/)

== Installation ==

1. Upload the `simplepro-quick-view-modal-for-woocommerce` folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Ensure **WooCommerce 7.0+** is active.
3. Activate **SimplePro Quick View Modal for WooCommerce**.
4. Configure options under **WooCommerce → Quick View**.

== Frequently Asked Questions ==

= Does this plugin support HPOS (High-Performance Order Storage)? =

Yes. It declares compatibility with `custom_order_tables` and `cart_checkout_blocks`.

= Can I override the popup template in my theme? =

Yes. Copy `simplepro-quick-view-modal-for-woocommerce/templates/popup-content.php` to `yourtheme/simplepro-quick-view-modal-for-woocommerce/popup-content.php`.

= Is it compatible with WPML and Polylang? =

Yes. A `wpml-config.xml` file is bundled and dynamic option strings are automatically registered for translation.

== Changelog ==

= 1.2.0 =
* Added cache-safe read-only REST endpoint (`GET /wp-json/simpleproqv/v1/product/<id>`) with automatic AJAX fallback.
* Added button style presets: Solid, Outline, and Inherit Active Theme Button.
* Added automatic trigger injection for WooCommerce Product Collection / Grid blocks.
* Added live interactive preview card inside WooCommerce -> Quick View settings.
* Added one-time dismissible onboarding welcome notice.

= 1.0.0 =
* Initial release.
