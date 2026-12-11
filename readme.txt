=== khrlzhfr Simple Login Blocklist with Cloudflare ===
Contributors: khrlzhfr
Tags: security, login, brute force, cloudflare, waf
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds the IP address of anyone who tries to log in as a trap username (admin, root…) to a Cloudflare list, so a Cloudflare WAF rule can block them.

== Description ==

Nobody legitimate logs in as "admin" or "root" on a site that has no such account, so whoever tries is almost certainly a bot. khrlzhfr Simple Login Blocklist with Cloudflare adds their IP address to a list in your Cloudflare account. A Cloudflare WAF custom rule then blocks everything on that list at Cloudflare's edge, before it reaches your server.

* **Trap usernames:** admin, administrator, root and webmaster by default; change them in wp-config.php.
* **Covers** the login form, XML-RPC, application passwords and the lost password form.
* **Never locks you out:** a trap username that belongs to a real account on the site is ignored, and an allow list keeps your own addresses off the list.
* **Can't be tricked:** the visitor's address is read from Cloudflare's `CF-Connecting-IP` header only when the request really comes from Cloudflare.
* **Light:** each address is sent to Cloudflare at most once an hour. The plugin never blocks anyone itself and never changes the login result.
* **Tools → Login Blocklist** shows recent attempts and step-by-step setup, with a Check connection button. Administrators only.
* **Multisite:** one setting for every site, with per-site overrides.

This plugin is not affiliated with or endorsed by Cloudflare, Inc.

== Installation ==

1. Install and activate the plugin.
2. Open Tools → Login Blocklist → Setup and follow the steps:
   * create an IP list in your Cloudflare account, for example `wp_login_blocklist`;
   * add a WAF custom rule to each domain: `(ip.src in $wp_login_blocklist)` with the action Block;
   * create an API token with the permission Account → Account Filter Lists → Edit;
   * add the settings to wp-config.php.

Settings go in `wp-config.php`, above the line that says "That's all, stop editing!":

    define( 'SLBCF_CONFIG', [
        'token'   => 'cfut_your-api-token',
        'account' => 'your-cloudflare-account-id',
        'list'    => 'wp_login_blocklist', // name or 32-character ID

        // Optional
        'usernames' => [ 'admin', 'administrator', 'root', 'webmaster' ],
        'allow'     => [ '203.0.113.10', '198.51.100.0/24', '2001:db8::/32' ],
    ] );

On multisite, the top-level settings apply to every site. Add an entry keyed by site ID to replace some of them for that site (for example `3 => [ 'list' => 'another_list' ]`), or `5 => false` to switch the plugin off for site 5.

== Frequently Asked Questions ==

= Does the plugin block anyone itself? =

No. It only adds addresses to your Cloudflare list. The WAF custom rule that references the list does the blocking, at Cloudflare's edge.

= How do I unblock someone? =

Delete their address from the list in the Cloudflare dashboard. If they need to keep using a trap username, add their address to `allow`.

= I have a real account called admin =

Attempts with a trap username that belongs to a real account are ignored, so you can't block yourself by mistyping your password. The Tools page warns you about it. It's still better to rename that account and keep "admin" as a trap.

= Will it slow down the login page? =

Only attempts with a trap username call Cloudflare, with a 5-second limit, and each address at most once an hour. Everyone else is unaffected.

= Does it work if my site isn't behind Cloudflare? =

The addresses are still added to the list, but the WAF rule can only block traffic that goes through Cloudflare.

= I used CF Login Guard =

This is CF Login Guard 1.0 under a new name. WordPress sees it as a different plugin, so deactivate and delete CF Login Guard, then install this one. Replace the old `CFLG_` constants in wp-config.php with `SLBCF_CONFIG`: `CFLG_API_TOKEN` becomes `token`, `CFLG_ACCOUNT_ID` becomes `account`, `CFLG_LIST_ID` becomes `list`, `CFLG_BLOCKED_USERNAMES` becomes `usernames` and `CFLG_ALLOWED_IPS` becomes `allow` (both now arrays). `CFLG_LOG_ENABLED` is gone; attempts are shown under Tools → Login Blocklist. Addresses already on your Cloudflare list stay there.

== External services ==

This plugin connects to the Cloudflare API (api.cloudflare.com), using the API token and account ID you put in wp-config.php.

* When someone tries to log in or reset a password with a trap username, it sends their IP address, the username they tried, this site's domain, the form used and the time to Cloudflare, which adds the address to your list.
* When the list is set by name, and when you select Check connection, it reads the list's name, ID and size.

Nothing is sent for any other login, and nothing is sent until you add the settings. Cloudflare's terms: https://www.cloudflare.com/website-terms/ Privacy policy: https://www.cloudflare.com/privacypolicy/

== Changelog ==

= 2.1.0 =
* Renamed to khrlzhfr Simple Login Blocklist with Cloudflare. The folder and text domain are now `khrlzhfr-simple-login-blocklist-with-cloudflare`. To switch a site, install this version, then delete the old copy: settings and data are kept.
* If two copies are installed, only one runs and the Plugins screen says which. Deleting a copy no longer removes data another installed copy still uses.

= 2.0.0 =
* Renamed from CF Login Guard to Simple Login Blocklist with Cloudflare.
* Settings now go in one `SLBCF_CONFIG` array, with per-site overrides on multisite.
* New Tools → Login Blocklist page: recent attempts, setup steps and a Check connection button.
* The `CF-Connecting-IP` header is trusted only when the request comes from Cloudflare, so nobody can get someone else's address listed by faking it.
* Trap usernames that belong to real accounts are ignored.
* The allow list understands IPv6 ranges.
* Each address is sent to Cloudflare at most once an hour.
* The list can be set by name instead of ID.
* Updates from GitHub Releases (or WordPress.org, once approved).

= 1.0.0 =
* First release, as CF Login Guard.

== Upgrade Notice ==

= 2.1.0 =
New name and folder. Install this version first, then delete the old copy; your settings and data are kept.

= 2.0.0 =
Renamed from CF Login Guard. Delete CF Login Guard and replace the CFLG_ constants in wp-config.php with SLBCF_CONFIG.
