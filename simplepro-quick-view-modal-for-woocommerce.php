<?php
/**
 * Plugin Name:       SimplePro Quick View Modal for WooCommerce
 * Plugin URI:        https://simpleproplugins.com/product/simplepro-quick-view-modal-pro/
 * Description:       Fast, accessible, and customizable Quick View modal for WooCommerce products with 8 CSS3 transitions, keyboard navigation, shortcode support, WPML/Polylang, and RTL compatibility.
 * Version:           1.2.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Mohit Agarwal
 * Author URI:        https://simpleproplugins.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simplepro-quick-view-modal-for-woocommerce
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   9.5
 *
 * @package SIMPLEPROQV_Quick_View
 */

defined( 'ABSPATH' ) || exit;

define( 'SIMPLEPROQV_VERSION', '1.2.0' );
define( 'SIMPLEPROQV_PLUGIN_FILE', __FILE__ );
define( 'SIMPLEPROQV_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SIMPLEPROQV_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SIMPLEPROQV_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'SIMPLEPROQV_MIN_WC_VERSION', '7.0' );

/**
 * Declare compatibility with WooCommerce features (HPOS and Cart/Checkout Blocks).
 *
 * @since 1.0.0
 */
function simpleproqv_declare_wc_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			SIMPLEPROQV_PLUGIN_FILE,
			true
		);
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'cart_checkout_blocks',
			SIMPLEPROQV_PLUGIN_FILE,
			true
		);
	}
}
add_action( 'before_woocommerce_init', 'simpleproqv_declare_wc_compatibility' );

/**
 * Check whether WooCommerce is active and meets the minimum version.
 *
 * @since 1.0.0
 * @return bool
 */
function simpleproqv_is_woocommerce_active() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return false;
	}

	if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, SIMPLEPROQV_MIN_WC_VERSION, '<' ) ) {
		return false;
	}

	return true;
}

/**
 * Display an admin notice when WooCommerce is missing or outdated.
 *
 * @since 1.0.0
 */
function simpleproqv_missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		$message = sprintf(
			/* translators: %s: WooCommerce plugin link. */
			esc_html__( 'SimplePro Quick View Modal for WooCommerce requires %s to be installed and active.', 'simplepro-quick-view-modal-for-woocommerce' ),
			'<a href="' . esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ) . '">' . esc_html__( 'WooCommerce', 'simplepro-quick-view-modal-for-woocommerce' ) . '</a>'
		);
	} else {
		$message = sprintf(
			/* translators: 1: Minimum WooCommerce version, 2: Current WooCommerce version. */
			esc_html__( 'SimplePro Quick View Modal for WooCommerce requires WooCommerce %1$s or higher. You are running version %2$s.', 'simplepro-quick-view-modal-for-woocommerce' ),
			esc_html( SIMPLEPROQV_MIN_WC_VERSION ),
			esc_html( defined( 'WC_VERSION' ) ? WC_VERSION : 'unknown' )
		);
	}

	printf( '<div class="notice notice-error"><p>%s</p></div>', wp_kses_post( $message ) );
}

/**
 * Bootstrap the plugin after all plugins are loaded.
 *
 * Note: WordPress.org auto-loads plugin translations since WP 4.6, so Free
 * intentionally omits load_plugin_textdomain() for Plugin Check compliance.
 *
 * @since 1.0.0
 */
function simpleproqv_bootstrap() {
	if ( ! simpleproqv_is_woocommerce_active() ) {
		add_action( 'admin_notices', 'simpleproqv_missing_woocommerce_notice' );
		return;
	}

	require_once SIMPLEPROQV_PLUGIN_DIR . 'includes/class-simpleproqv-wpml.php';
	require_once SIMPLEPROQV_PLUGIN_DIR . 'includes/class-simpleproqv-settings.php';
	require_once SIMPLEPROQV_PLUGIN_DIR . 'includes/class-simpleproqv-frontend.php';
	require_once SIMPLEPROQV_PLUGIN_DIR . 'includes/class-simpleproqv-rest.php';
	require_once SIMPLEPROQV_PLUGIN_DIR . 'includes/class-simpleproqv-plugin.php';

	$plugin = SIMPLEPROQV_Plugin::instance();
	$plugin->init();

	/**
	 * Fires after SimplePro Quick View Modal for WooCommerce (Free) has finished loading.
	 *
	 * Pro add-ons and third-party extensions should hook here to register
	 * additional settings tabs, filters, and frontend enhancements.
	 *
	 * @since 1.0.0
	 * @param SIMPLEPROQV_Plugin $plugin Main Free plugin instance.
	 */
	do_action( 'simpleproqv_free_loaded', $plugin );
}
add_action( 'plugins_loaded', 'simpleproqv_bootstrap', 20 );

/**
 * Register default plugin options on activation.
 *
 * @since 1.0.0
 */
function simpleproqv_activate() {
	if ( false === get_option( 'simpleproqv_settings', false ) ) {
		require_once SIMPLEPROQV_PLUGIN_DIR . 'includes/class-simpleproqv-settings.php';
		add_option( 'simpleproqv_settings', SIMPLEPROQV_Settings::get_defaults() );
	}
	if ( false === get_option( 'simpleproqv_onboarding_dismissed', false ) ) {
		set_transient( 'simpleproqv_show_onboarding', 1, DAY_IN_SECONDS );
	}
}
register_activation_hook( SIMPLEPROQV_PLUGIN_FILE, 'simpleproqv_activate' );

/**
 * Add quick link to plugin settings from the Plugins screen.
 *
 * @since 1.0.0
 * @param array<int, string> $links Existing plugin action links.
 * @return array<int, string>
 */
function simpleproqv_plugin_action_links( $links ) {
	if ( simpleproqv_is_woocommerce_active() ) {
		$settings_url = admin_url( 'admin.php?page=simpleproqv-settings' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'simplepro-quick-view-modal-for-woocommerce' ) . '</a>'
		);
	}

	return $links;
}
add_filter( 'plugin_action_links_' . SIMPLEPROQV_PLUGIN_BASENAME, 'simpleproqv_plugin_action_links' );
