<?php
/**
 * Uninstall routine for SimplePro Quick View Modal for WooCommerce (Free).
 *
 * Deletes only Free plugin options so removing Free does not destroy
 * unrelated Pro license data or third-party settings.
 *
 * @package SIMPLEPROQV_Quick_View
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$simpleproqv_option_keys = array(
	'simpleproqv_settings',
	'simpleproqv_onboarding_dismissed',
);

foreach ( $simpleproqv_option_keys as $simpleproqv_key ) {
	delete_option( $simpleproqv_key );
}
delete_transient( 'simpleproqv_show_onboarding' );

if ( is_multisite() ) {
	$simpleproqv_sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $simpleproqv_sites as $simpleproqv_site_id ) {
		switch_to_blog( (int) $simpleproqv_site_id );
		foreach ( $simpleproqv_option_keys as $simpleproqv_key ) {
			delete_option( $simpleproqv_key );
		}
		restore_current_blog();
	}
}
