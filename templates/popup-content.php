<?php
/**
 * Quick View modal content template.
 *
 * This template can be overridden by copying it to:
 * `yourtheme/simplepro-quick-view-modal-for-woocommerce/popup-content.php`.
 *
 * Available variables:
 * - WC_Product        $simpleproqv_product        Current product object.
 * - WP_Post           $simpleproqv_post           Current product post object.
 * - array<int,string> $simpleproqv_summary_fields Ordered summary field keys from `simpleproqv_summary_fields` filter.
 *
 * @package SIMPLEPROQV_Quick_View
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $simpleproqv_product ) || ! $simpleproqv_product instanceof WC_Product ) {
	return;
}

$simpleproqv_fields = isset( $simpleproqv_summary_fields ) && is_array( $simpleproqv_summary_fields )
	? $simpleproqv_summary_fields
	: array( 'title', 'rating', 'price', 'excerpt', 'add_to_cart', 'meta' );

$simpleproqv_product_id     = $simpleproqv_product->get_id();
$simpleproqv_image_id       = $simpleproqv_product->get_image_id();
$simpleproqv_img_size       = isset( $simpleproqv_image_size ) && is_string( $simpleproqv_image_size ) ? $simpleproqv_image_size : 'woocommerce_single';
$simpleproqv_description_by = isset( $simpleproqv_desc_source ) && is_string( $simpleproqv_desc_source ) ? $simpleproqv_desc_source : 'short';
$simpleproqv_title_rendered = false;
?>
<div class="simpleproqv-product" data-simpleproqv-product-id="<?php echo esc_attr( (string) $simpleproqv_product_id ); ?>" data-simpleproqv-product-type="<?php echo esc_attr( $simpleproqv_product->get_type() ); ?>">
	<div class="simpleproqv-product__grid">
		<div class="simpleproqv-product__media">
			<?php
			/**
			 * Fires before the product image inside the Quick View modal.
			 *
			 * @since 1.0.0
			 * @param WC_Product $simpleproqv_product Current product object.
			 */
			do_action( 'simpleproqv_before_product_image', $simpleproqv_product );
			?>

			<div class="simpleproqv-product__image-wrap">
				<?php if ( $simpleproqv_product->is_on_sale() ) : ?>
					<span class="simpleproqv-sale-badge"><?php esc_html_e( 'Sale', 'simplepro-quick-view-modal-for-woocommerce' ); ?></span>
				<?php endif; ?>

				<?php
				if ( $simpleproqv_image_id ) {
					$simpleproqv_full_src = wp_get_attachment_image_url( $simpleproqv_image_id, 'full' );
					echo wp_get_attachment_image(
						$simpleproqv_image_id,
						$simpleproqv_img_size,
						false,
						array(
							'class'                => 'simpleproqv-product__image',
							'data-simpleproqv-full-image'  => $simpleproqv_full_src ? esc_url( $simpleproqv_full_src ) : '',
							'decoding'             => 'async',
						)
					);
				} else {
					echo wp_kses_post( wc_placeholder_img( $simpleproqv_img_size, array( 'class' => 'simpleproqv-product__image' ) ) );
				}
				?>
			</div>

			<?php
			/**
			 * Fires after the product image inside the Quick View modal.
			 *
			 * Pro add-ons can output gallery thumbnails here.
			 *
			 * @since 1.0.0
			 * @param WC_Product $simpleproqv_product Current product object.
			 */
			do_action( 'simpleproqv_after_product_image', $simpleproqv_product );
			?>
		</div>

		<div class="simpleproqv-product__summary summary entry-summary">
			<?php
			foreach ( $simpleproqv_fields as $simpleproqv_field ) {
				switch ( $simpleproqv_field ) {
					case 'title':
						$simpleproqv_title_rendered = true;
						?>
						<h1 id="simpleproqv-modal-title" class="simpleproqv-product__title product_title entry-title">
							<a href="<?php echo esc_url( get_permalink( $simpleproqv_product_id ) ); ?>">
								<?php echo esc_html( $simpleproqv_product->get_name() ); ?>
							</a>
						</h1>
						<?php
						break;

					case 'rating':
						if ( wc_review_ratings_enabled() ) {
							$simpleproqv_rating_count = $simpleproqv_product->get_rating_count();
							$simpleproqv_average      = $simpleproqv_product->get_average_rating();
							if ( $simpleproqv_rating_count > 0 ) {
								?>
								<div class="simpleproqv-product__rating woocommerce-product-rating">
									<?php echo wc_get_rating_html( $simpleproqv_average, $simpleproqv_rating_count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WC helper returns escaped HTML. ?>
									<a href="<?php echo esc_url( get_permalink( $simpleproqv_product_id ) . '#reviews' ); ?>" class="simpleproqv-product__review-link">
										<?php
										printf(
											/* translators: %d: Number of customer reviews. */
											esc_html( _n( '(%d review)', '(%d reviews)', $simpleproqv_rating_count, 'simplepro-quick-view-modal-for-woocommerce' ) ),
											absint( $simpleproqv_rating_count )
										);
										?>
									</a>
								</div>
								<?php
							}
						}
						break;

					case 'price':
						?>
						<div class="simpleproqv-product__price price">
							<?php echo wp_kses_post( $simpleproqv_product->get_price_html() ); ?>
						</div>
						<?php
						break;

					case 'excerpt':
						if ( 'none' === $simpleproqv_description_by ) {
							break;
						}
						$simpleproqv_excerpt = 'full' === $simpleproqv_description_by
							? $simpleproqv_product->get_description()
							: $simpleproqv_product->get_short_description();
						if ( '' !== trim( $simpleproqv_excerpt ) ) {
							?>
							<div class="simpleproqv-product__excerpt woocommerce-product-details__short-description">
								<?php echo wp_kses_post( wpautop( wptexturize( $simpleproqv_excerpt ) ) ); ?>
							</div>
							<?php
						}
						break;

					case 'add_to_cart':
						?>
						<div class="simpleproqv-product__cart">
							<?php
							if ( has_action( 'simpleproqv_render_add_to_cart' ) ) {
								/**
								 * Render the Add to Cart control inside the Quick View modal.
								 *
								 * Pro add-ons may hook here to swap single-product forms for
								 * archive/AJAX add-to-cart behavior.
								 *
								 * @since 1.0.0
								 * @param WC_Product $simpleproqv_product Current product object.
								 */
								do_action( 'simpleproqv_render_add_to_cart', $simpleproqv_product );
							} else {
								woocommerce_template_single_add_to_cart();
							}
							?>
						</div>
						<?php
						break;

					case 'meta':
						?>
						<div class="simpleproqv-product__meta product_meta">
							<?php if ( wc_product_sku_enabled() && ( $simpleproqv_product->get_sku() || $simpleproqv_product->is_type( 'variable' ) ) ) : ?>
								<span class="sku_wrapper">
									<?php esc_html_e( 'SKU:', 'simplepro-quick-view-modal-for-woocommerce' ); ?>
									<span class="sku"><?php echo esc_html( $simpleproqv_product->get_sku() ? $simpleproqv_product->get_sku() : __( 'N/A', 'simplepro-quick-view-modal-for-woocommerce' ) ); ?></span>
								</span>
							<?php endif; ?>

							<?php
							$simpleproqv_cats = wc_get_product_category_list( $simpleproqv_product_id, ', ', '<span class="posted_in">' . esc_html( _n( 'Category:', 'Categories:', count( $simpleproqv_product->get_category_ids() ), 'simplepro-quick-view-modal-for-woocommerce' ) ) . ' ', '</span>' );
							if ( $simpleproqv_cats ) {
								echo wp_kses_post( $simpleproqv_cats );
							}

							$simpleproqv_tags = wc_get_product_tag_list( $simpleproqv_product_id, ', ', '<span class="tagged_as">' . esc_html( _n( 'Tag:', 'Tags:', count( $simpleproqv_product->get_tag_ids() ), 'simplepro-quick-view-modal-for-woocommerce' ) ) . ' ', '</span>' );
							if ( $simpleproqv_tags ) {
								echo wp_kses_post( $simpleproqv_tags );
							}
							?>
						</div>
						<?php
						break;

					default:
						/**
						 * Render a custom summary field registered via `simpleproqv_summary_fields`.
						 *
						 * @since 1.0.0
						 * @param string     $simpleproqv_field   Field key.
						 * @param WC_Product $simpleproqv_product Current product object.
						 */
						do_action( 'simpleproqv_render_summary_field_' . sanitize_key( $simpleproqv_field ), $simpleproqv_product );
						break;
				}
			}

			if ( ! $simpleproqv_title_rendered ) {
				?>
				<h1 id="simpleproqv-modal-title" class="simpleproqv-sr-only"><?php echo esc_html( $simpleproqv_product->get_name() ); ?></h1>
				<?php
			}

			/**
			 * Fires after the summary fields inside the Quick View modal.
			 *
			 * Pro add-ons use this hook for the "View Product Details" button.
			 *
			 * @since 1.0.0
			 * @param WC_Product $simpleproqv_product Current product object.
			 */
			do_action( 'simpleproqv_after_summary', $simpleproqv_product );
			?>
		</div>
	</div>

	<?php
	/**
	 * Fires after the main two-column product grid inside the Quick View modal.
	 *
	 * Pro add-ons use this hook to render Related Products.
	 *
	 * @since 1.0.0
	 * @param WC_Product $simpleproqv_product Current product object.
	 */
	do_action( 'simpleproqv_after_product_content', $simpleproqv_product );
	?>
</div>
