<?php
/**
 * Main plugin coordinator for SimplePro Quick View Modal for WooCommerce.
 *
 * @package SIMPLEPROQV_Quick_View
 */

defined( 'ABSPATH' ) || exit;

/**
 * Singleton plugin container coordinating settings, frontend, and WPML modules.
 *
 * @since 1.0.0
 */
final class SIMPLEPROQV_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var SIMPLEPROQV_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings handler instance.
	 *
	 * @var SIMPLEPROQV_Settings|null
	 */
	public $settings = null;

	/**
	 * Frontend handler instance.
	 *
	 * @var SIMPLEPROQV_Frontend|null
	 */
	public $frontend = null;

	/**
	 * WPML/Polylang compatibility handler instance.
	 *
	 * @var SIMPLEPROQV_WPML|null
	 */
	public $wpml = null;

	/**
	 * REST API handler instance.
	 *
	 * @var SIMPLEPROQV_REST|null
	 */
	public $rest = null;

	/**
	 * Retrieve the singleton instance.
	 *
	 * @since 1.0.0
	 * @return SIMPLEPROQV_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Prevent direct instantiation.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning.
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing.
	 */
	public function __wakeup() {
		throw new \RuntimeException( 'Cannot unserialize singleton.' );
	}

	/**
	 * Initialize all plugin modules.
	 *
	 * @since 1.0.0
	 */
	public function init() {
		$this->wpml     = new SIMPLEPROQV_WPML();
		$this->settings = new SIMPLEPROQV_Settings( $this->wpml );
		$this->frontend = new SIMPLEPROQV_Frontend( $this->settings, $this->wpml );
		$this->rest     = new SIMPLEPROQV_REST( $this->frontend );

		$this->wpml->init();
		$this->settings->init();
		$this->frontend->init();
		$this->rest->init();
	}

	/**
	 * Resolve a template file, allowing theme overrides and extension filters.
	 *
	 * Lookup order:
	 * 1. `yourtheme/simplepro-quick-view-modal-for-woocommerce/{$template_name}`
	 * 2. Filter `simpleproqv_locate_template`
	 * 3. `simplepro-quick-view-modal-for-woocommerce/templates/{$template_name}`
	 *
	 * @since 1.0.0
	 * @param string $template_name Relative template path inside `templates/`.
	 * @return string Absolute path to template file.
	 */
	public static function locate_template( $template_name ) {
		$template_name = ltrim( $template_name, '/' );
		$theme_path    = locate_template( array( 'simplepro-quick-view-modal-for-woocommerce/' . $template_name ) );
		$default_path  = SIMPLEPROQV_PLUGIN_DIR . 'templates/' . $template_name;

		$resolved = $theme_path ? $theme_path : $default_path;

		/**
		 * Filter the resolved template path for SimplePro Quick View.
		 *
		 * @since 1.0.0
		 * @param string $resolved      Resolved absolute file path.
		 * @param string $template_name Relative template name.
		 * @param string $default_path  Default plugin template path.
		 */
		return (string) apply_filters( 'simpleproqv_locate_template', $resolved, $template_name, $default_path );
	}
}
