<?php
/**
 * Plugin Name:       khrlzhfr Simple Login Blocklist with Cloudflare
 * Plugin URI:        https://github.com/khrlzhfr/simple-login-blocklist-with-cloudflare
 * Description:       Adds the IP address of anyone who tries to log in or reset a password with a trap username (admin, root…) to a Cloudflare list, so a Cloudflare WAF rule can block them. Status and setup under Tools → Login Blocklist.
 * Version:           2.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Khairil Zhafri
 * Author URI:        https://khrlzh.fr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       khrlzhfr-simple-login-blocklist-with-cloudflare
 */

defined( 'ABSPATH' ) || exit;

// Another copy of this plugin is already running (for example one installed under its earlier folder name): stay inactive and say so on the Plugins screen.
if ( defined( 'SLBCF_FILE' ) ) {
	add_action(
		'admin_notices',
		static function () {
			global $pagenow;
			if ( 'plugins.php' !== $pagenow || ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: plugin name, 2: folder of the copy that is running */
						__( '%1$s is installed twice. The copy in the %2$s folder is running. Deactivate and delete the other copy; its settings and data are kept.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
						'khrlzhfr Simple Login Blocklist with Cloudflare',
						dirname( plugin_basename( SLBCF_FILE ) )
					)
				)
			);
		}
	);
	return;
}

define( 'SLBCF_FILE', __FILE__ );
define( 'SLBCF_VERSION', '2.1.0' );

require_once __DIR__ . '/includes/class-slbcf-config.php';
require_once __DIR__ . '/includes/class-slbcf-api.php';
require_once __DIR__ . '/includes/class-slbcf-log.php';
require_once __DIR__ . '/includes/class-slbcf-guard.php';

// Copies installed from GitHub update from GitHub Releases; the WordPress.org build leaves this file out.
if ( file_exists( __DIR__ . '/includes/github-updater.php' ) ) {
	require_once __DIR__ . '/includes/github-updater.php';
}

SLBCF_Guard::init();

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-slbcf-admin.php';
	SLBCF_Admin::init();
}
