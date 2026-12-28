<?php
/**
 * Uninstall: removes the settings only when the admin ticked "Borrar los ajustes".
 * If AutoDyP Quoter Pro is active, nothing is removed, because both share the settings.
 *
 * @package AutoDyPQuoter
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$autodyp_quoter_settings = get_option( 'autodyp_settings', array() );
$autodyp_quoter_active   = (array) get_option( 'active_plugins', array() );

if ( ! empty( $autodyp_quoter_settings['delete_on_uninstall'] ) && ! in_array( 'auto-dyp-quoter/auto-dyp-quoter.php', $autodyp_quoter_active, true ) ) {
	delete_option( 'autodyp_settings' );
	delete_option( 'autodyp_page_id' );
}
