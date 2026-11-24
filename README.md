# khrlzhfr Simple Login Blocklist with Cloudflare

By [Khairil Zhafri](https://khrlzh.fr). Version 2.1.0. Requires WordPress 6.4+ and PHP 7.4+. Folder and text domain: `khrlzhfr-simple-login-blocklist-with-cloudflare`; main file `simple-login-blocklist-with-cloudflare.php`. Formerly **CF Login Guard**.

Adds the IP address of anyone who tries to log in or reset a password as a trap username (`admin`, `administrator`, `root`, `webmaster` by default) to a Cloudflare IP list. A Cloudflare WAF custom rule blocks everything on the list at the edge. The plugin never blocks anyone itself and never changes the login result.

- Covers the login form, XML-RPC, application passwords and the lost password form.
- Ignores trap usernames that belong to real accounts, and anything on the allow list (IPv4 and IPv6 ranges).
- Trusts `CF-Connecting-IP` only when the request comes from a [Cloudflare IP](https://www.cloudflare.com/ips/), so the header can't be faked to list someone else.
- Sends each address at most once an hour.
- **Tools → Login Blocklist** (administrators): recent attempts, setup steps, Check connection.

## Setup

1. In Cloudflare, create an IP list (account **Settings → Lists**), for example `wp_login_blocklist`.
2. On each domain, add a WAF custom rule `(ip.src in $wp_login_blocklist)` with the action **Block**.
3. Create an API token with **Account → Account Filter Lists → Edit**.
4. Add to `wp-config.php`:

```php
define( 'SLBCF_CONFIG', [
	'token'   => 'cfut_your-api-token',
	'account' => 'your-cloudflare-account-id',
	'list'    => 'wp_login_blocklist', // name or 32-character ID

	// Optional
	'usernames' => [ 'admin', 'administrator', 'root', 'webmaster' ],
	'allow'     => [ '203.0.113.10', '198.51.100.0/24', '2001:db8::/32' ],

	// Multisite: per-site overrides, or false to switch a site off
	// 3 => [ 'list' => 'another_list' ],
	// 5 => false,
] );
```

### Moving from CF Login Guard

Delete CF Login Guard, install this, and replace the `CFLG_` constants: `CFLG_API_TOKEN` → `token`, `CFLG_ACCOUNT_ID` → `account`, `CFLG_LIST_ID` → `list`, `CFLG_BLOCKED_USERNAMES` → `usernames` (array), `CFLG_ALLOWED_IPS` → `allow` (array). `CFLG_LOG_ENABLED` is gone; see Tools → Login Blocklist instead.

## Installing

**From GitHub (gets updates straight away):** download `khrlzhfr-simple-login-blocklist-with-cloudflare.zip` from the [latest release](https://github.com/khrlzhfr/simple-login-blocklist-with-cloudflare/releases/latest), then upload it under Plugins → Add New → Upload Plugin. New versions appear under Dashboard → Updates as soon as they are released on GitHub; select **Enable auto-updates** next to the plugin to install them automatically.

**From WordPress.org:** once approved in the Plugin Directory, install **Simple Login Blocklist with Cloudflare** from Plugins → Add New. Updates arrive through WordPress.org.

Both are the same plugin. The GitHub copy also contains an updater (`includes/github-updater.php` and `lib/plugin-update-checker`, [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker), MIT). WordPress.org doesn't allow updaters, so its copy leaves out everything listed in `.distignore`.

### Releasing a new version

1. Bump `Version:` and `SLBCF_VERSION` in `simple-login-blocklist-with-cloudflare.php`, `Stable tag:` in `readme.txt`, and add a changelog entry to both readmes.
2. Commit, then publish a release with a matching tag (for example `v2.0.1`) on GitHub's Releases page, or push the tag.
3. The Release workflow checks the version and attaches `khrlzhfr-simple-login-blocklist-with-cloudflare.zip`. Sites installed from GitHub see the update straight away.
4. Once the plugin is approved on WordPress.org, copy the same version to its SVN repository, leaving out the files in `.distignore`.

If Cloudflare changes its [IP ranges](https://www.cloudflare.com/ips/), update `SLBCF_Guard::CLOUDFLARE_RANGES`.

Deleting the plugin removes its log and cached lookups from every site. Addresses already on the Cloudflare list stay there.

## Changelog

**2.1.0** — Renamed to khrlzhfr Simple Login Blocklist with Cloudflare. The folder and text domain are now `khrlzhfr-simple-login-blocklist-with-cloudflare`. To switch a site, install this version, then delete the old copy: settings and data are kept; If two copies are installed, only one runs and the Plugins screen says which. Deleting a copy no longer removes data another installed copy still uses.

**2.0.0** — Renamed from CF Login Guard; `SLBCF_CONFIG` array with multisite overrides; Tools page with recent attempts and setup; `CF-Connecting-IP` trusted only from Cloudflare; real accounts never trapped; IPv6 allow ranges; one call per address per hour; list by name; GitHub updates.

**1.0.0** — First release, as CF Login Guard.

## Licence

GPL-2.0-or-later.
