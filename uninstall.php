<?php
/**
 * Removes the plugin's data on every site: the attempt log and cached lookups.
 * IP addresses already on the Cloudflare list stay there.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/** Cleans up the current site. */
function slbcf_uninstall_site() {
	global $wpdb;

	delete_option( 'slbcf_log' );
	// Cached list lookups, "already sent" markers and notices have hashed or per-user names, so remove them by prefix.
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_slbcf\\_%' OR option_name LIKE '\\_transient\\_timeout\\_slbcf\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/** Cleans up every site on a network, or the single site. */
function slbcf_uninstall() {
	if ( is_multisite() ) {
		foreach ( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $site_id ) {
			switch_to_blog( $site_id );
			slbcf_uninstall_site();
			restore_current_blog();
		}
	} else {
		slbcf_uninstall_site();
	}
}

slbcf_uninstall();
