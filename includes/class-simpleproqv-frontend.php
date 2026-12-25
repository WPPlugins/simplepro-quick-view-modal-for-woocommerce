<?php
/**
 * Frontend Quick View rendering, shortcode, modal shell, and AJAX loader.
 *
 * @package SIMPLEPROQV_Quick_View
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles frontend button injection, `[simpleproqv_button]` shortcode, asset enqueueing,
 * native `<dialog>` modal shell, and secure AJAX product loading.
 *
 * @since 1.0.0
 */
class SIMPLEPROQV_Frontend {

	/**
	 * Settings instance.
	 *
	 * @var SIMPLEPROQV_Settings
	 */
	private $settings;

	/**
	 * WPML helper instance.
	 *
	 * @var SIMPLEPROQV_WPML
	 */
	private $wpml;

	/**
	 * Tracks whether the modal shell should be rendered in wp_footer.
	 *
	 * @var bool
	 */
	private $needs_modal = false;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 * @param SIMPLEPROQV_Settings $settings Settings handler.
	 * @param SIMPLEPROQV_WPML     $wpml     WPML helper.
	 */
	public function __construct( SIMPLEPROQV_Settings $settings, SIMPLEPROQV_WPML $wpml ) {
		$this->settings = $settings;
		$this->wpml     = $wpml;
	}

	/**
	 * Register frontend and AJAX hooks.
	 *
	 * @since 1.0.0
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ), 20 );

		$this->hook_loop_position();

		// Modern WooCommerce Product Collection / Grid Block injection.
		add_filter( 'woocommerce_blocks_product_grid_item_html', array( $this, 'inject_into_product_grid_block' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-button', array( $this, 'inject_into_product_button_block' ), 10, 2 );

		add_shortcode( 'simpleproqv_button', array( $this, 'render_shortcode' ) );
		add_action( 'wp_footer', array( $this, 'render_modal_shell' ), 20 );

		add_action( 'wp_ajax_simpleproqv_load_product', array( $this, 'ajax_load_product' ) );
		add_action( 'wp_ajax_nopriv_simpleproqv_load_product', array( $this, 'ajax_load_product' ) );
	}

	/**
	 * Register CSS/JS assets so they can be enqueued lazily on demand.
	 *
	 * @since 1.0.0
	 */
	public function register_assets() {
		wp_register_style(
			'simpleproqv-style',
			SIMPLEPROQV_PLUGIN_URL . 'assets/css/simpleproqv-style.css',
			array(),
			SIMPLEPROQV_VERSION
		);

		wp_register_style(
			'simpleproqv-rtl',
			SIMPLEPROQV_PLUGIN_URL . 'assets/css/simpleproqv-rtl.css',
			array( 'simpleproqv-style' ),
			SIMPLEPROQV_VERSION
		);

		wp_register_script(
			'simpleproqv-script',
			SIMPLEPROQV_PLUGIN_URL . 'assets/js/simpleproqv-script.js',
			array( 'jquery' ),
			SIMPLEPROQV_VERSION,
			true
		);

		wp_localize_script(
			'simpleproqv-script',
			'simpleproqvData',
			apply_filters(
				'simpleproqv_frontend_script_data',
				array(
					'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
					'restUrl'          => esc_url_raw( rest_url( 'simpleproqv/v1/product/' ) ),
					'nonce'            => wp_create_nonce( 'simpleproqv_quick_view_nonce' ),
					'effect'           => (string) $this->settings->get( 'popup_effect', 'zoom-in' ),
					'displayMode'      => 'modal',
					'enableNavigation' => (bool) $this->settings->get( 'enable_navigation', 1 ),
					'isRtl'            => is_rtl(),
					'i18n'             => array(
						'loading'      => __( 'Loading product details…', 'simplepro-quick-view-modal-for-woocommerce' ),
						'error'        => __( 'Unable to load this product. Please try again.', 'simplepro-quick-view-modal-for-woocommerce' ),
						'sessionError' => __( 'Your session has expired. Please refresh the page and try again.', 'simplepro-quick-view-modal-for-woocommerce' ),
						'close'        => __( 'Close Quick View', 'simplepro-quick-view-modal-for-woocommerce' ),
						'prevProduct'  => __( 'Previous product', 'simplepro-quick-view-modal-for-woocommerce' ),
						'nextProduct'  => __( 'Next product', 'simplepro-quick-view-modal-for-woocommerce' ),
					),
				)
			)
		);
	}

	/**
	 * Enqueue assets automatically on WooCommerce archive/product views.
	 *
	 * @since 1.0.0
	 */
	public function maybe_enqueue_assets() {
		if ( is_shop() || is_product_taxonomy() || is_product() || is_cart() || is_front_page() ) {
			$this->enqueue_assets();
		}
	}

	/**
	 * Convert a hex color + opacity percentage into an rgba() CSS value.
	 *
	 * @since 1.0.0
	 * @param string $hex     Hex color string.
	 * @param int    $opacity Opacity 0-100.
	 * @return string
	 */
	private function hex_to_rgba( $hex, $opacity ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return 'rgba(15, 23, 42, 0.6)';
		}
		$r     = hexdec( substr( $hex, 0, 2 ) );
		$g     = hexdec( substr( $hex, 2, 2 ) );
		$b     = hexdec( substr( $hex, 4, 2 ) );
		$alpha = round( max( 0, min( 100, (int) $opacity ) ) / 100, 2 );
		return sprintf( 'rgba(%d, %d, %d, %s)', $r, $g, $b, $alpha );
	}

	/**
	 * Build sanitized inline CSS custom properties from Free appearance settings.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function get_dynamic_css() {
		$defaults   = SIMPLEPROQV_Settings::get_defaults();
		$modal_bg   = sanitize_hex_color( (string) $this->settings->get( 'modal_bg_color', $defaults['modal_bg_color'] ) );
		$overlay    = sanitize_hex_color( (string) $this->settings->get( 'overlay_color', $defaults['overlay_color'] ) );
		$opacity    = (int) $this->settings->get( 'overlay_opacity', $defaults['overlay_opacity'] );
		$close_col  = sanitize_hex_color( (string) $this->settings->get( 'close_icon_color', $defaults['close_icon_color'] ) );
		$btn_bg     = sanitize_hex_color( (string) $this->settings->get( 'button_bg_color', $defaults['button_bg_color'] ) );
		$btn_text   = sanitize_hex_color( (string) $this->settings->get( 'button_text_color', $defaults['button_text_color'] ) );

		$vars = array(
			'--simpleproqv-bg:' . ( $modal_bg ? $modal_bg : '#ffffff' ),
			'--simpleproqv-backdrop:' . $this->hex_to_rgba( $overlay ? $overlay : '#0f172a', $opacity ),
			'--simpleproqv-close-color:' . ( $close_col ? $close_col : '#1f2937' ),
			'--simpleproqv-btn-bg:' . ( $btn_bg ? $btn_bg : '#111827' ),
			'--simpleproqv-btn-color:' . ( $btn_text ? $btn_text : '#ffffff' ),
		);

		$css = ':root{' . implode( ';', $vars ) . ';}';

		if ( ! (int) $this->settings->get( 'enable_mobile', 1 ) ) {
			$css .= '@media (max-width:767px){.simpleproqv-trigger,.simpleproqv-image-trigger-wrap{display:none !important;}}';
		}

		/**
		 * Filter dynamic CSS appended inline to `simpleproqv-style`.
		 *
		 * @since 1.0.0
		 * @param string       $css      Inline CSS rules.
		 * @param SIMPLEPROQV_Settings $settings Free settings instance.
		 */
		return (string) apply_filters( 'simpleproqv_dynamic_css', $css, $this->settings );
	}

	/**
	 * Enqueue Quick View assets and flag the footer modal for rendering.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_assets() {
		$already_queued = $this->needs_modal;
		$this->needs_modal = true;

		wp_enqueue_style( 'simpleproqv-style' );
		if ( ! $already_queued ) {
			wp_add_inline_style( 'simpleproqv-style', $this->get_dynamic_css() );
		}
		if ( is_rtl() ) {
			wp_enqueue_style( 'simpleproqv-rtl' );
		}

		// Ensure variable product variation script is ready when modal opens.
		if ( wp_script_is( 'wc-add-to-cart-variation', 'registered' ) ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}

		wp_enqueue_script( 'simpleproqv-script' );

		/**
		 * Fires after SimplePro Quick View Free assets have been enqueued.
		 *
		 * @since 1.0.0
		 * @param SIMPLEPROQV_Frontend $frontend Frontend handler instance.
		 */
		do_action( 'simpleproqv_enqueue_assets', $this );
	}

	/**
	 * Attach the trigger button callback to the configured WooCommerce loop hook.
	 *
	 * @since 1.0.0
	 */
	private function hook_loop_position() {
		$position = (string) $this->settings->get( 'button_position', 'after_add_to_cart' );

		switch ( $position ) {
			case 'before_add_to_cart':
				add_action( 'woocommerce_after_shop_loop_item', array( $this, 'render_loop_button' ), 8 );
				break;
			case 'on_image':
				add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'render_on_image_button' ), 12 );
				break;
			case 'after_add_to_cart':
			default:
				add_action( 'woocommerce_after_shop_loop_item', array( $this, 'render_loop_button' ), 15 );
				break;
		}
	}

	/**
	 * Determine whether a product is eligible for Quick View under category rules.
	 *
	 * @since 1.0.0
	 * @param WC_Product $product Product object.
	 * @return bool
	 */
	public function is_product_allowed( WC_Product $product ) {
		$allowed = $this->settings->get( 'allowed_categories', array() );
		$allowed = is_array( $allowed ) ? array_filter( array_map( 'absint', $allowed ) ) : array();

		if ( empty( $allowed ) ) {
			return (bool) apply_filters( 'simpleproqv_is_product_allowed', true, $product );
		}

		$allowed       = $this->wpml->translate_category_ids( $allowed );
		$product_cats  = wc_get_product_term_ids( $product->get_id(), 'product_cat' );
		$matches       = ! empty( array_intersect( $allowed, $product_cats ) );

		/**
		 * Filter whether Quick View should be shown for a given product.
		 *
		 * @since 1.0.0
		 * @param bool       $matches Whether product matches category visibility rules.
		 * @param WC_Product $product Product object.
		 */
		return (bool) apply_filters( 'simpleproqv_is_product_allowed', $matches, $product );
	}

	/**
	 * Inject Quick View trigger into legacy WooCommerce Product Grid blocks.
	 *
	 * @since 1.2.0
	 * @param string     $html    Rendered block item HTML.
	 * @param object     $data    Item fragment data.
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public function inject_into_product_grid_block( $html, $data, $product ) {
		unset( $data );

		if ( ! $product instanceof WC_Product ) {
			return $html;
		}

		$position = (string) $this->settings->get( 'button_position', 'after_add_to_cart' );
		if ( 'on_image' === $position ) {
			$trigger = '<div class="simpleproqv-image-trigger-wrap">' . $this->get_trigger_html( $product, array( 'extra_class' => 'simpleproqv-trigger--on-image' ) ) . '</div>';
			return (string) preg_replace( '/<\/li>\s*$/', $trigger . '</li>', $html );
		}

		$trigger = '<div class="simpleproqv-block-trigger-wrap">' . $this->get_trigger_html( $product ) . '</div>';
		return (string) preg_replace( '/<\/li>\s*$/', $trigger . '</li>', $html );
	}

	/**
	 * Inject Quick View trigger next to `woocommerce/product-button` in Product Collection blocks.
	 *
	 * @since 1.2.0
	 * @param string               $block_content Rendered block HTML.
	 * @param array<string, mixed> $block         Parsed block data.
	 * @return string
	 */
	public function inject_into_product_button_block( $block_content, $block ) {
		unset( $block );

		if ( is_admin() || '' === trim( $block_content ) ) {
			return $block_content;
		}

		global $product;
		$target = $product instanceof WC_Product ? $product : wc_get_product( get_the_ID() );
		if ( ! $target instanceof WC_Product ) {
			return $block_content;
		}

		// Do not inject Quick View next to the main product's own Add to Cart button on single product pages.
		if ( is_product() && get_queried_object_id() === $target->get_id() ) {
			return $block_content;
		}

		$trigger = $this->get_trigger_html( $target );
		if ( '' === $trigger ) {
			return $block_content;
		}

		$position = (string) $this->settings->get( 'button_position', 'after_add_to_cart' );
		if ( 'before_add_to_cart' === $position ) {
			return '<div class="simpleproqv-block-trigger-wrap">' . $trigger . '</div>' . $block_content;
		}

		if ( 'on_image' === $position ) {
			return $block_content . '<div class="simpleproqv-image-trigger-wrap">' . $this->get_trigger_html( $target, array( 'extra_class' => 'simpleproqv-trigger--on-image' ) ) . '</div>';
		}

		return $block_content . '<div class="simpleproqv-block-trigger-wrap">' . $trigger . '</div>';
	}

	/**
	 * Render trigger button on shop loop items.
	 *
	 * @since 1.0.0
	 */
	public function render_loop_button() {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		echo $this->get_trigger_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside get_trigger_html().
	}

	/**
	 * Render trigger button wrapped for product image overlay placement.
	 *
	 * @since 1.0.0
	 */
	public function render_on_image_button() {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$button = $this->get_trigger_html( $product, array( 'extra_class' => 'simpleproqv-trigger--on-image' ) );
		if ( '' === $button ) {
			return;
		}

		echo '<div class="simpleproqv-image-trigger-wrap">' . $button . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside get_trigger_html().
	}

	/**
	 * Shortcode handler: `[simpleproqv_button id="" text="" type="" class=""]`.
	 *
	 * @since 1.0.0
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'text'  => '',
				'type'  => '',
				'class' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'simpleproqv_button'
		);

		$product_id = absint( $atts['id'] );
		if ( 0 === $product_id ) {
			global $product;
			if ( $product instanceof WC_Product ) {
				$product_id = $product->get_id();
			} elseif ( get_the_ID() ) {
				$product_id = absint( get_the_ID() );
			}
		}

		$product_id = $this->wpml->translate_product_id( $product_id );
		if ( 0 === $product_id ) {
			return '';
		}

		$target_product = wc_get_product( $product_id );
		if ( ! $target_product instanceof WC_Product ) {
			return '';
		}

		$args = array(
			'text'        => sanitize_text_field( $atts['text'] ),
			'type'        => sanitize_key( $atts['type'] ),
			'extra_class' => sanitize_html_class( $atts['class'] ),
			'is_shortcode' => true,
		);

		return $this->get_trigger_html( $target_product, $args );
	}

	/**
	 * Build escaped HTML for a Quick View trigger control.
	 *
	 * @since 1.0.0
	 * @param WC_Product           $product Target WooCommerce product.
	 * @param array<string, mixed> $args    Optional overrides (text, type, extra_class, is_shortcode).
	 * @return string
	 */
	public function get_trigger_html( WC_Product $product, array $args = array() ) {
		if ( empty( $args['is_shortcode'] ) && ! $this->is_product_allowed( $product ) ) {
			return '';
		}

		/**
		 * Filter trigger arguments before rendering (used by Pro per-product overrides).
		 *
		 * @since 1.2.0
		 * @param array<string, mixed> $args    Trigger overrides.
		 * @param WC_Product           $product Target product.
		 */
		$args = (array) apply_filters( 'simpleproqv_trigger_attributes', $args, $product );

		$this->enqueue_assets();

		$valid_types = array_keys( SIMPLEPROQV_Settings::get_trigger_types() );
		$type        = ! empty( $args['type'] ) && in_array( $args['type'], $valid_types, true )
			? $args['type']
			: (string) $this->settings->get( 'trigger_type', 'button' );

		$label = ! empty( $args['text'] )
			? (string) $args['text']
			: $this->settings->get_button_text();

		$extra_class = ! empty( $args['extra_class'] ) ? (string) $args['extra_class'] : '';
		$product_id  = $product->get_id();
		$aria_label  = sprintf(
			/* translators: 1: Action label (e.g. Quick View), 2: Product title. */
			__( '%1$s: %2$s', 'simplepro-quick-view-modal-for-woocommerce' ),
			$label,
			$product->get_name()
		);

		$button_style = sanitize_key( (string) $this->settings->get( 'button_style', 'solid' ) );
		if ( ! in_array( $button_style, array( 'solid', 'outline', 'inherit' ), true ) ) {
			$button_style = 'solid';
		}

		$classes = array( 'simpleproqv-trigger', 'simpleproqv-trigger--' . $type, 'simpleproqv-trigger--style-' . $button_style );
		if ( 'button' === $type ) {
			$classes[] = 'button';
		}
		if ( '' !== $extra_class ) {
			$classes[] = $extra_class;
		}

		$icon_html = '<svg class="simpleproqv-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';

		/**
		 * Filter the icon HTML rendered inside Quick View triggers.
		 *
		 * Pro add-ons use this filter to supply an uploaded custom icon.
		 *
		 * @since 1.0.0
		 * @param string     $icon_html Default SVG eye icon markup.
		 * @param string     $type      Trigger type (`button`, `link`, or `popup`).
		 * @param WC_Product $product   Target product object.
		 */
		$icon_html = (string) apply_filters( 'simpleproqv_trigger_icon_html', $icon_html, $type, $product );
		$icon_html = wp_kses(
			$icon_html,
			array(
				'svg'    => array(
					'class'       => true,
					'width'       => true,
					'height'      => true,
					'viewbox'     => true,
					'fill'        => true,
					'stroke'      => true,
					'stroke-width' => true,
					'stroke-linecap' => true,
					'stroke-linejoin' => true,
					'aria-hidden' => true,
					'focusable'   => true,
				),
				'path'   => array( 'd' => true ),
				'circle' => array(
					'cx' => true,
					'cy' => true,
					'r'  => true,
				),
				'img'    => array(
					'src'         => true,
					'srcset'      => true,
					'sizes'       => true,
					'alt'         => true,
					'class'       => true,
					'width'       => true,
					'height'      => true,
					'loading'     => true,
					'decoding'    => true,
					'aria-hidden' => true,
				),
			)
		);

		$mode_attr = '';
		if ( ! empty( $args['data_mode'] ) && in_array( $args['data_mode'], array( 'modal', 'drawer', 'inline' ), true ) ) {
			$mode_attr = ' data-simpleproqv-mode-override="' . esc_attr( (string) $args['data_mode'] ) . '"';
		}

		if ( 'link' === $type ) {
			return sprintf(
				'<a href="%1$s" class="%2$s" data-simpleproqv-product-id="%3$d"%4$s aria-label="%5$s" aria-haspopup="dialog" rel="nofollow">%6$s</a>',
				esc_url( get_permalink( $product_id ) ),
				esc_attr( implode( ' ', $classes ) ),
				absint( $product_id ),
				$mode_attr,
				esc_attr( $aria_label ),
				esc_html( $label )
			);
		}

		$inner = 'popup' === $type
			? $icon_html . '<span class="simpleproqv-sr-only">' . esc_html( $label ) . '</span>'
			: $icon_html . '<span class="simpleproqv-trigger__label">' . esc_html( $label ) . '</span>';

		return sprintf(
			'<button type="button" class="%1$s" data-simpleproqv-product-id="%2$d"%3$s aria-label="%4$s" aria-haspopup="dialog">%5$s</button>',
			esc_attr( implode( ' ', $classes ) ),
			absint( $product_id ),
			$mode_attr,
			esc_attr( $aria_label ),
			$inner
		);
	}

	/**
	 * Render the native `<dialog>` Quick View modal shell in `wp_footer`.
	 *
	 * @since 1.0.0
	 */
	public function render_modal_shell() {
		if ( ! $this->needs_modal || is_admin() ) {
			return;
		}

		$effect        = (string) $this->settings->get( 'popup_effect', 'zoom-in' );
		$show_nav      = (bool) $this->settings->get( 'enable_navigation', 1 );
		$display_mode  = (string) apply_filters( 'simpleproqv_display_mode', 'modal' );
		$dialog_class  = 'simpleproqv-modal simpleproqv-effect-' . sanitize_html_class( $effect ) . ' simpleproqv-mode-' . sanitize_html_class( $display_mode );
		?>
		<dialog
			id="simpleproqv-modal"
			class="<?php echo esc_attr( $dialog_class ); ?>"
			closedby="any"
			aria-labelledby="simpleproqv-modal-title"
			data-simpleproqv-effect="<?php echo esc_attr( $effect ); ?>"
			data-simpleproqv-mode="<?php echo esc_attr( $display_mode ); ?>"
		>
			<div class="simpleproqv-modal__surface">
				<button
					type="button"
					class="simpleproqv-modal__close"
					data-simpleproqv-close
					aria-label="<?php esc_attr_e( 'Close Quick View', 'simplepro-quick-view-modal-for-woocommerce' ); ?>"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<path d="M18 6 6 18"/><path d="m6 6 12 12"/>
					</svg>
				</button>

				<?php if ( $show_nav ) : ?>
					<button
						type="button"
						class="simpleproqv-nav simpleproqv-nav--prev"
						data-simpleproqv-nav="prev"
						aria-label="<?php esc_attr_e( 'Previous product', 'simplepro-quick-view-modal-for-woocommerce' ); ?>"
					>
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<path d="m15 18-6-6 6-6"/>
						</svg>
					</button>
					<button
						type="button"
						class="simpleproqv-nav simpleproqv-nav--next"
						data-simpleproqv-nav="next"
						aria-label="<?php esc_attr_e( 'Next product', 'simplepro-quick-view-modal-for-woocommerce' ); ?>"
					>
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<path d="m9 18 6-6-6-6"/>
						</svg>
					</button>
				<?php endif; ?>

				<div class="simpleproqv-modal__body" data-simpleproqv-body aria-live="polite">
					<h1 id="simpleproqv-modal-title" class="simpleproqv-sr-only"><?php esc_html_e( 'Product Quick View', 'simplepro-quick-view-modal-for-woocommerce' ); ?></h1>
				</div>
			</div>
		</dialog>
		<?php
	}

	/**
	 * AJAX endpoint returning rendered Quick View markup for a single product.
	 *
	 * @since 1.0.0
	 */
	public function ajax_load_product() {
		if ( ! check_ajax_referer( 'simpleproqv_quick_view_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array(
					'code'    => 'invalid_nonce',
					'message' => __( 'Your session has expired. Please refresh the page and try again.', 'simplepro-quick-view-modal-for-woocommerce' ),
				),
				403
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified immediately above.
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$result     = $this->build_product_response( $product_id );

		if ( is_wp_error( $result ) ) {
			$status = (int) ( $result->get_error_data()['status'] ?? 400 );
			wp_send_json_error(
				array(
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				),
				$status
			);
		}

		wp_send_json_success( $result );
	}

	/**
	 * Shared builder for both AJAX and REST product preview responses.
	 *
	 * @since 1.2.0
	 * @param int $product_id Requested product ID.
	 * @return array<string, mixed>|WP_Error
	 */
	public function build_product_response( $product_id ) {
		$product_id = $this->wpml->translate_product_id( absint( $product_id ) );

		if ( 0 === $product_id ) {
			return new WP_Error(
				'invalid_product',
				__( 'Invalid product ID.', 'simplepro-quick-view-modal-for-woocommerce' ),
				array( 'status' => 400 )
			);
		}

		$post = get_post( $product_id );
		if ( ! $post || 'product' !== $post->post_type ) {
			return new WP_Error(
				'not_found',
				__( 'Product not found.', 'simplepro-quick-view-modal-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $product_id ) ) {
			return new WP_Error(
				'forbidden',
				__( 'This product is not available.', 'simplepro-quick-view-modal-for-woocommerce' ),
				array( 'status' => 403 )
			);
		}

		if ( 'publish' === $post->post_status && post_password_required( $post ) && ! current_user_can( 'edit_post', $product_id ) ) {
			return new WP_Error(
				'simpleproqv_password_protected',
				__( 'This product is password protected.', 'simplepro-quick-view-modal-for-woocommerce' ),
				array( 'status' => 403 )
			);
		}

		$product_obj = wc_get_product( $product_id );
		if ( ! $product_obj instanceof WC_Product ) {
			return new WP_Error(
				'not_found',
				__( 'Product could not be loaded.', 'simplepro-quick-view-modal-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		$html = $this->render_product_template( $product_obj, $post );

		/**
		 * Fires when a product preview payload is generated (used by Pro analytics).
		 *
		 * @since 1.2.0
		 * @param int        $product_id  Product ID.
		 * @param WC_Product $product_obj Product object.
		 */
		do_action( 'simpleproqv_product_previewed', $product_id, $product_obj );

		return array(
			'product_id'   => $product_id,
			'product_type' => $product_obj->get_type(),
			'title'        => $product_obj->get_name(),
			'permalink'    => get_permalink( $product_id ),
			'html'         => $html,
		);
	}

	/**
	 * Render `templates/popup-content.php` cleanly with isolated post/product context.
	 *
	 * @since 1.0.0
	 * @param WC_Product $simpleproqv_product Product object.
	 * @param WP_Post    $simpleproqv_post    Product post object.
	 * @return string
	 */
	private function render_product_template( WC_Product $simpleproqv_product, WP_Post $simpleproqv_post ) {
		global $post, $product;

		$previous_post    = $post;
		$previous_product = $product;

		// Temporarily set WooCommerce loop globals inside try/finally so core template tags work reliably.
		$post    = $simpleproqv_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored in finally block.
		$product = $simpleproqv_product;
		setup_postdata( $simpleproqv_post );

		$template = SIMPLEPROQV_Plugin::locate_template( 'popup-content.php' );

		$simpleproqv_image_size    = (string) $this->settings->get( 'image_size', 'woocommerce_single' );
		$simpleproqv_desc_source   = (string) $this->settings->get( 'description_source', 'short' );

		ob_start();
		try {
			/**
			 * Filter ordered summary fields displayed inside the Quick View modal.
			 *
			 * @since 1.0.0
			 * @param array<int, string> $fields  Default summary field keys.
			 * @param WC_Product         $product Current product object.
			 */
			$simpleproqv_summary_fields = (array) apply_filters(
				'simpleproqv_summary_fields',
				array( 'title', 'rating', 'price', 'excerpt', 'add_to_cart', 'meta' ),
				$simpleproqv_product
			);

			/**
			 * Fires right before rendering popup-content.php (used by Pro for scoped filters).
			 *
			 * @since 1.0.0
			 * @param WC_Product $simpleproqv_product Product object.
			 */
			do_action( 'simpleproqv_before_render_template', $simpleproqv_product );

			if ( file_exists( $template ) ) {
				include $template;
			}
		} finally {
			/**
			 * Fires right after rendering popup-content.php (used by Pro to clean up scoped filters).
			 *
			 * @since 1.0.0
			 * @param WC_Product $simpleproqv_product Product object.
			 */
			do_action( 'simpleproqv_after_render_template', $simpleproqv_product );

			$post    = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring original global.
			$product = $previous_product;
			wp_reset_postdata();
		}

		return (string) ob_get_clean();
	}
}
