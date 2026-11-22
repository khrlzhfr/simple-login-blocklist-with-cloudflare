<?php
/**
 * Plugin Name:       Simple Login Blocklist with Cloudflare
 * Plugin URI:        https://github.com/khrlzhfr/simple-login-blocklist-with-cloudflare
 * Description:       Adds the IP address of anyone who tries to log in or reset a password with a trap username (admin, root…) to a Cloudflare list, so a Cloudflare WAF rule can block them. Status and setup under Tools → Login Blocklist.
 * Version:           2.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Khairil Zhafri
 * Author URI:        https://khrlzh.fr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simple-login-blocklist-with-cloudflare
 */

defined( 'ABSPATH' ) || exit;

define( 'SLBCF_FILE', __FILE__ );
define( 'SLBCF_VERSION', '2.0.0' );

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
