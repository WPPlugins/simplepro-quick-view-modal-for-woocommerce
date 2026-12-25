<?php
/**
 * WPML and Polylang compatibility helpers.
 *
 * @package SIMPLEPROQV_Quick_View
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles string registration, translation lookup, and term/product ID mapping
 * for WPML and Polylang multilingual WooCommerce stores.
 *
 * @since 1.0.0
 */
class SIMPLEPROQV_WPML {

	/**
	 * String domain registered with WPML / Polylang.
	 *
	 * @var string
	 */
	const STRING_DOMAIN = 'SimplePro Quick View Modal for WooCommerce';

	/**
	 * Register multilingual hooks.
	 *
	 * @since 1.0.0
	 */
	public function init() {
		add_action( 'update_option_' . SIMPLEPROQV_Settings::OPTION_NAME, array( $this, 'on_settings_updated' ), 10, 2 );
		add_action( 'init', array( $this, 'register_strings_for_polylang' ), 20 );
	}

	/**
	 * Check whether WPML is active.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public function is_wpml_active() {
		return defined( 'ICL_SITEPRESS_VERSION' ) || has_action( 'wpml_register_single_string' );
	}

	/**
	 * Check whether Polylang is active.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public function is_polylang_active() {
		return function_exists( 'pll__' ) && function_exists( 'pll_register_string' );
	}

	/**
	 * Register translatable plugin option strings when settings are saved.
	 *
	 * @since 1.0.0
	 * @param mixed $old_value Previous option value.
	 * @param mixed $new_value New option value.
	 */
	public function on_settings_updated( $old_value, $new_value ) {
		unset( $old_value );

		if ( ! is_array( $new_value ) ) {
			return;
		}

		$button_text = isset( $new_value['button_text'] ) ? (string) $new_value['button_text'] : '';
		$this->register_string( 'button_text', $button_text );

		/**
		 * Fires when SimplePro Quick View registers translatable option strings.
		 *
		 * Pro add-ons can register custom strings such as the View Details button label.
		 *
		 * @since 1.0.0
		 * @param SIMPLEPROQV_WPML $wpml      WPML helper instance.
		 * @param array    $new_value Saved option array.
		 */
		do_action( 'simpleproqv_wpml_register_strings', $this, $new_value );
	}

	/**
	 * Register strings for Polylang on `init` (Polylang requires runtime registration).
	 *
	 * @since 1.0.0
	 */
	public function register_strings_for_polylang() {
		if ( ! $this->is_polylang_active() ) {
			return;
		}

		$options     = get_option( SIMPLEPROQV_Settings::OPTION_NAME, array() );
		$button_text = is_array( $options ) && isset( $options['button_text'] )
			? (string) $options['button_text']
			: __( 'Quick View', 'simplepro-quick-view-modal-for-woocommerce' );

		pll_register_string( 'simpleproqv_button_text', $button_text, self::STRING_DOMAIN, false );

		/**
		 * Fires during Polylang string registration.
		 *
		 * @since 1.0.0
		 * @param SIMPLEPROQV_WPML $wpml    WPML helper instance.
		 * @param array    $options Current Free plugin options.
		 */
		do_action( 'simpleproqv_polylang_register_strings', $this, is_array( $options ) ? $options : array() );
	}

	/**
	 * Register a single dynamic string with WPML and Polylang.
	 *
	 * @since 1.0.0
	 * @param string $name  Unique string identifier.
	 * @param string $value Default string value.
	 */
	public function register_string( $name, $value ) {
		if ( '' === $value ) {
			return;
		}

		if ( has_action( 'wpml_register_single_string' ) ) {
			do_action( 'wpml_register_single_string', self::STRING_DOMAIN, $name, $value );
		}

		if ( function_exists( 'pll_register_string' ) ) {
			pll_register_string( 'simpleproqv_' . $name, $value, self::STRING_DOMAIN, false );
		}
	}

	/**
	 * Translate a registered dynamic string via WPML or Polylang.
	 *
	 * @since 1.0.0
	 * @param string $name  Unique string identifier.
	 * @param string $value Fallback string value.
	 * @return string
	 */
	public function translate_string( $name, $value ) {
		$value = (string) $value;

		if ( has_filter( 'wpml_translate_single_string' ) ) {
			return (string) apply_filters( 'wpml_translate_single_string', $value, self::STRING_DOMAIN, $name );
		}

		if ( function_exists( 'pll__' ) ) {
			return (string) pll__( $value );
		}

		return $value;
	}

	/**
	 * Translate a product ID into the active language.
	 *
	 * @since 1.0.0
	 * @param int $product_id Original product ID.
	 * @return int
	 */
	public function translate_product_id( $product_id ) {
		$product_id = absint( $product_id );
		if ( 0 === $product_id ) {
			return 0;
		}

		if ( has_filter( 'wpml_object_id' ) ) {
			return absint( apply_filters( 'wpml_object_id', $product_id, 'product', true ) );
		}

		if ( function_exists( 'pll_get_post' ) ) {
			$translated = pll_get_post( $product_id );
			if ( $translated ) {
				return absint( $translated );
			}
		}

		return $product_id;
	}

	/**
	 * Expand an array of product_cat term IDs to match their equivalents in the current language.
	 *
	 * @since 1.0.0
	 * @param array<int, int> $term_ids Configured term IDs.
	 * @return array<int, int>
	 */
	public function translate_category_ids( array $term_ids ) {
		$translated_ids = array();

		foreach ( $term_ids as $term_id ) {
			$term_id = absint( $term_id );
			if ( 0 === $term_id ) {
				continue;
			}

			if ( has_filter( 'wpml_object_id' ) ) {
				$mapped = absint( apply_filters( 'wpml_object_id', $term_id, 'product_cat', true ) );
				$translated_ids[] = $mapped ? $mapped : $term_id;
			} elseif ( function_exists( 'pll_get_term' ) ) {
				$mapped = pll_get_term( $term_id );
				$translated_ids[] = $mapped ? absint( $mapped ) : $term_id;
			} else {
				$translated_ids[] = $term_id;
			}
		}

		return array_values( array_unique( $translated_ids ) );
	}
}
