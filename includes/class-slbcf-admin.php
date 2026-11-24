<?php
defined( 'ABSPATH' ) || exit;

/**
 * Tools → Login Blocklist: recent attempts and setup steps. Administrators only.
 */
final class SLBCF_Admin {

	const SLUG = 'slbcf-login-blocklist';

	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_post_slbcf_check', [ __CLASS__, 'handle_check' ] );
		add_action( 'admin_post_slbcf_clear_log', [ __CLASS__, 'handle_clear_log' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( SLBCF_FILE ), [ __CLASS__, 'action_links' ] );
	}

	public static function menu() {
		if ( SLBCF_Config::is_off() ) {
			return;
		}
		add_management_page(
			__( 'Login Blocklist', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
			__( 'Login Blocklist', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
			'manage_options',
			self::SLUG,
			[ __CLASS__, 'render_page' ]
		);
	}

	public static function action_links( $links ) {
		if ( ! SLBCF_Config::is_off() && current_user_can( 'manage_options' ) ) {
			array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Login Blocklist', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ) ) );
		}
		return $links;
	}

	public static function page_url( $args = [] ) {
		return add_query_arg( array_merge( [ 'page' => self::SLUG ], $args ), admin_url( 'tools.php' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Notices (carried across the redirect after a form)
	 * ------------------------------------------------------------------ */

	private static function notice( $type, $message ) {
		set_transient( 'slbcf_notice_' . get_current_user_id(), [ 'type' => $type, 'message' => $message ], 60 );
	}

	private static function render_notices() {
		$key = 'slbcf_notice_' . get_current_user_id();
		$n   = get_transient( $key );
		if ( $n ) {
			delete_transient( $key );
			wp_admin_notice( esc_html( $n['message'] ), [ 'type' => $n['type'], 'dismissible' => true ] );
		}
	}

	private static function require_cap() {
		if ( SLBCF_Config::is_off() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ), 403 );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Actions
	 * ------------------------------------------------------------------ */

	/** Setup tab: look up the list again and report whether the token can reach it. */
	public static function handle_check() {
		self::require_cap();
		check_admin_referer( 'slbcf_check' );

		$api = SLBCF_API::for_site();
		if ( ! $api ) {
			self::notice( 'warning', __( 'Cloudflare is not set up yet. Follow the steps on this page first.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ) );
		} else {
			$cf   = SLBCF_Config::cloudflare();
			$list = $api->find_list( $cf['list'], true );
			if ( is_wp_error( $list ) ) {
				self::notice( 'error', __( 'Cloudflare could not be reached:', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ) . ' ' . $list->get_error_message() );
			} else {
				/* translators: 1: list name, 2: number of IP addresses in it */
				self::notice( 'success', sprintf( _n( 'Connected. The list %1$s has %2$s IP address.', 'Connected. The list %1$s has %2$s IP addresses.', $list['num_items'], 'khrlzhfr-simple-login-blocklist-with-cloudflare' ), $list['name'], number_format_i18n( $list['num_items'] ) ) );
			}
		}

		wp_safe_redirect( self::page_url( [ 'tab' => 'setup' ] ) );
		exit;
	}

	public static function handle_clear_log() {
		self::require_cap();
		check_admin_referer( 'slbcf_clear_log' );
		SLBCF_Log::clear();
		self::notice( 'success', __( 'The log has been cleared. IP addresses already on the Cloudflare list stay there.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ) );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/* ------------------------------------------------------------------ *
	 * Page
	 * ------------------------------------------------------------------ */

	public static function render_page() {
		if ( SLBCF_Config::is_off() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$ready = (bool) SLBCF_Config::cloudflare();
		$tabs  = [
			'log'   => __( 'Recent attempts', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
			'setup' => __( 'Setup', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
		];
		$tab   = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: picks which tab to show.
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = $ready ? 'log' : 'setup';
		}
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Login Blocklist', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></h1>
			<?php if ( 'log' === $tab && SLBCF_Log::entries() ) : ?>
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=slbcf_clear_log' ), 'slbcf_clear_log' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Clear Log', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></a>
			<?php endif; ?>
			<hr class="wp-header-end">
			<?php
			self::render_notices();
			self::render_real_account_warning();
			?>

			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Secondary menu', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( self::page_url( [ 'tab' => $key ] ) ); ?>" class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'setup' === $tab ) {
				self::render_setup();
			} else {
				self::render_log();
			}
			?>
		</div>
		<?php
	}

	/** Trap usernames that are real accounts are skipped; say so, because it is easy to miss. */
	private static function render_real_account_warning() {
		$real = SLBCF_Guard::real_accounts();
		if ( ! $real ) {
			return;
		}
		wp_admin_notice(
			esc_html(
				sprintf(
					/* translators: %s: comma-separated usernames */
					__( 'These trap usernames belong to real accounts on this site, so attempts with them are ignored: %s. Rename those accounts, or remove the names from the usernames setting.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
					implode( ', ', $real )
				)
			),
			[ 'type' => 'warning' ]
		);
	}

	private static function render_log() {
		if ( ! class_exists( 'WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}
		require_once __DIR__ . '/class-slbcf-log-table.php';

		if ( ! SLBCF_Config::cloudflare() ) {
			wp_admin_notice( esc_html__( 'Cloudflare is not set up yet, so no IP addresses are being added. See the Setup tab.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ), [ 'type' => 'warning', 'additional_classes' => [ 'inline' ] ] );
		}
		?>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: comma-separated usernames */
					__( 'Anyone who tries to log in or reset a password as %s has their IP address added to your Cloudflare list. Each address is sent at most once an hour.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
					implode( ', ', SLBCF_Config::usernames() )
				)
			);
			?>
		</p>
		<?php
		$table = new SLBCF_Log_Table();
		$table->prepare_items();
		?>
		<form method="get">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
			<input type="hidden" name="tab" value="log">
			<?php $table->display(); ?>
		</form>
		<?php
	}

	private static function render_setup() {
		$single = "define( 'SLBCF_CONFIG', [\n"
			. "\t'token'   => 'cfut_your-api-token',\n"
			. "\t'account' => 'your-cloudflare-account-id',\n"
			. "\t'list'    => 'wp_login_blocklist',\n"
			. "] );";

		$site  = get_current_blog_id();
		$multi = "define( 'SLBCF_CONFIG', [\n"
			. "\t// Defaults for every site\n"
			. "\t'token'   => 'cfut_your-api-token',\n"
			. "\t'account' => 'your-cloudflare-account-id',\n"
			. "\t'list'    => 'wp_login_blocklist',\n\n"
			. "\t// This site (ID {$site}): replaces only the keys it sets\n"
			. "\t{$site} => [\n"
			. "\t\t'list' => 'another_list',\n"
			. "\t],\n\n"
			. "\t// Switch a site off entirely\n"
			. "\t// 5 => false,\n"
			. "] );";

		$optional = "\t// Optional: trap usernames (default admin, administrator, root, webmaster)\n"
			. "\t'usernames' => [ 'admin', 'administrator', 'root', 'webmaster' ],\n\n"
			. "\t// Optional: IP addresses or ranges that are never added\n"
			. "\t'allow'     => [ '203.0.113.10', '198.51.100.0/24', '2001:db8::/32' ],";
		?>
		<?php if ( ! SLBCF_Config::cloudflare() ) : ?>
			<?php wp_admin_notice( esc_html__( 'Cloudflare is not set up for this site yet. Follow the steps below, then reload this page.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ), [ 'type' => 'warning', 'additional_classes' => [ 'inline' ] ] ); ?>
		<?php else : ?>
			<p>
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=slbcf_check' ), 'slbcf_check' ) ); ?>" class="button"><?php esc_html_e( 'Check connection', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></a>
			</p>
		<?php endif; ?>

		<p><?php esc_html_e( 'Nobody legitimate logs in as “admin” or “root” on a site that has no such account, so whoever tries is almost certainly a bot. This plugin adds their IP address to a list in your Cloudflare account. A Cloudflare WAF rule then blocks everything on that list before it reaches this server. The plugin never blocks anyone itself and never changes the login result.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></p>

		<h2><?php esc_html_e( '1. Create the list', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Log in to the Cloudflare dashboard and open your account (not a domain).', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Go to Settings (Manage Account → Configurations on older dashboards), select Lists, then Create new list.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Name it wp_login_blocklist (lower case letters, numbers and underscores only), choose IP as the content type, and create it. It can stay empty.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
		</ol>

		<h2><?php esc_html_e( '2. Block the list with a WAF rule', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Open the domain, go to Security → WAF → Custom rules, and select Create rule.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Name it “WordPress login blocklist”, select Edit expression, and enter:', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
		</ol>
		<pre><code>(ip.src in $wp_login_blocklist)</code></pre>
		<ol start="3">
			<li><?php esc_html_e( 'Choose Block as the action and deploy. Repeat for each domain that should use the list; one list can serve every site in the account.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
		</ol>

		<h2><?php esc_html_e( '3. Create an API token', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Open My Profile → API Tokens, select Create Token, then Get started next to Create Custom Token.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Give the token a name, for example “WordPress login blocklist – your site name”.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Under Permissions, add one row: Account → Account Filter Lists → Edit.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Under Account Resources, choose Include → your account.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Optional: under Client IP Address Filtering, allow only this web server’s IP address.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Select Continue to summary, then Create Token. Copy the token now; Cloudflare shows it only once. It starts with cfut_.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
		</ol>

		<h2><?php esc_html_e( '4. Add the settings to wp-config.php', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Copy your Account ID. It is on the domain’s Overview page, in the API section on the right.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Open wp-config.php and paste the following above the line that says “That’s all, stop editing!”:', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
		</ol>
		<pre><code><?php echo esc_html( is_multisite() ? $multi : $single ); ?></code></pre>
		<ol start="3">
			<li><?php esc_html_e( 'Replace the token and account ID with your own. list is the list’s name, or its 32-character ID.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Save the file, reload this page and select Check connection.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
		</ol>

		<h2><?php esc_html_e( 'Optional settings', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></h2>
		<p><?php esc_html_e( 'Add these inside SLBCF_CONFIG to change the trap usernames or keep some addresses off the list, such as your office network:', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></p>
		<pre><code><?php echo esc_html( $optional ); ?></code></pre>

		<h2><?php esc_html_e( 'Good to know', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></h2>
		<ul class="ul-disc">
			<li><?php esc_html_e( 'A trap username that belongs to a real account on this site is ignored, so its owner can never be blocked by mistyping a password.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'The visitor’s address is read from Cloudflare’s CF-Connecting-IP header only when the request really comes from Cloudflare. Requests that reach the server directly are judged by their own address, so nobody can get someone else listed by faking the header.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'To unblock someone, delete their address from the list in the Cloudflare dashboard.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'An account API token (Manage Account → Account API Tokens, starts with cfat_) also works, with the same permission.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<li><?php esc_html_e( 'Only administrators can see this page.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<?php if ( is_multisite() ) : ?>
				<li><?php esc_html_e( 'On multisite, the top-level settings apply to every site. An entry keyed by site ID replaces only the settings it lists for that site; false switches the plugin off for that site.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ); ?></li>
			<?php endif; ?>
		</ul>
		<?php
	}
}
