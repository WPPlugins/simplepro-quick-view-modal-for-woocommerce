<?php
/**
 * Cache-safe read-only REST endpoint for Quick View product content.
 *
 * Full-page caches (Cloudflare, WP Rocket, LiteSpeed) can serve HTML older
 * than WordPress's 12–24 hour nonce lifetime. This read-only endpoint serves
 * publicly published products without requiring a stale frontend nonce, while
 * strictly enforcing read_post capability checks for non-published products.
 *
 * @package SIMPLEPROQV_Quick_View
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers `GET /wp-json/simpleproqv/v1/product/<id>`.
 *
 * @since 1.2.0
 */
class SIMPLEPROQV_REST {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'simpleproqv/v1';

	/**
	 * Frontend handler instance.
	 *
	 * @var SIMPLEPROQV_Frontend
	 */
	private $frontend;

	/**
	 * Constructor.
	 *
	 * @since 1.2.0
	 * @param SIMPLEPROQV_Frontend $frontend Frontend handler.
	 */
	public function __construct( SIMPLEPROQV_Frontend $frontend ) {
		$this->frontend = $frontend;
	}

	/**
	 * Register REST hooks.
	 *
	 * @since 1.2.0
	 */
	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register public read-only product preview route with explicit argument schema.
	 *
	 * @since 1.2.0
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/product/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_product_preview' ),
				'permission_callback' => array( $this, 'check_product_permission' ),
				'args'                => array(
					'id' => array(
						'description'       => __( 'WooCommerce product ID to preview.', 'simplepro-quick-view-modal-for-woocommerce' ),
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
						'validate_callback' => array( $this, 'validate_product_id' ),
					),
				),
			)
		);
	}

	/**
	 * Validate the `id` route parameter is a positive integer.
	 *
	 * @since 1.2.0
	 * @param mixed $value Raw parameter value.
	 * @return bool
	 */
	public function validate_product_id( $value ) {
		return is_numeric( $value ) && (int) $value > 0;
	}

	/**
	 * Check permission: public read for published products, read_post capability otherwise.
	 *
	 * @since 1.2.0
	 * @param WP_REST_Request $request REST request object.
	 * @return true|WP_Error
	 */
	public function check_product_permission( WP_REST_Request $request ) {
		$product_id = absint( $request->get_param( 'id' ) );
		$post       = get_post( $product_id );

		if ( ! $post || 'product' !== $post->post_type ) {
			return new WP_Error(
				'simpleproqv_not_found',
				__( 'Product not found.', 'simplepro-quick-view-modal-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		if ( 'publish' !== $post->post_status ) {
			if ( current_user_can( 'read_post', $product_id ) ) {
				return true;
			}

			return new WP_Error(
				'simpleproqv_forbidden',
				__( 'This product is not available.', 'simplepro-quick-view-modal-for-woocommerce' ),
				array( 'status' => 403 )
			);
		}

		if ( post_password_required( $post ) && ! current_user_can( 'edit_post', $product_id ) ) {
			return new WP_Error(
				'simpleproqv_password_protected',
				__( 'This product is password protected.', 'simplepro-quick-view-modal-for-woocommerce' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Return rendered Quick View product payload.
	 *
	 * @since 1.2.0
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_product_preview( WP_REST_Request $request ) {
		$product_id = absint( $request->get_param( 'id' ) );
		$result     = $this->frontend->build_product_response( $product_id );

		if ( is_wp_error( $result ) ) {
			$status = (int) ( $result->get_error_data()['status'] ?? 404 );
			return new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => $status ) );
		}

		$response = new WP_REST_Response( $result, 200 );
		// Allow short CDN/browser caching only for public, non-password-protected published products.
		$post = get_post( $product_id );
		if ( $post && 'publish' === $post->post_status && '' === $post->post_password ) {
			$response->header( 'Cache-Control', 'public, max-age=120' );
		} else {
			$response->header( 'Cache-Control', 'private, no-store' );
		}

		return $response;
	}
}
