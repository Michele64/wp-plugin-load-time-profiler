<?php
/**
 * Aufräumen beim Löschen des Plugins.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'plp_settings' );
delete_option( 'plp_samples' );
delete_option( 'plp_version' );
delete_option( 'plp_bench' );
