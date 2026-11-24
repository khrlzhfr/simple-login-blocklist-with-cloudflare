<?php
defined( 'ABSPATH' ) || exit;

/**
 * Watches login and password reset attempts and sends the IP address of anyone
 * using a trap username to the Cloudflare list. Never changes the login result.
 */
final class SLBCF_Guard {

	/** Don't send the same IP address again within this time. */
	const RESEND_AFTER = HOUR_IN_SECONDS;

	/** Cloudflare's published edge ranges (https://www.cloudflare.com/ips/). */
	const CLOUDFLARE_RANGES = [
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	];

	public static function init() {
		add_filter( 'authenticate', [ __CLASS__, 'on_authenticate' ], 1, 2 );
		add_action( 'lostpassword_post', [ __CLASS__, 'on_lost_password' ], 1, 2 );
	}

	/**
	 * Login form, XML-RPC and application passwords all pass through here.
	 *
	 * @param WP_User|WP_Error|null $user     Passed through unchanged.
	 * @param string                $username Submitted username or email.
	 */
	public static function on_authenticate( $user, $username = '' ) {
		self::check( (string) $username, 'login' );
		return $user;
	}

	/**
	 * Lost password form.
	 *
	 * @param WP_Error      $errors    Unused.
	 * @param WP_User|false $user_data Unused.
	 */
	public static function on_lost_password( $errors = null, $user_data = false ) {
		// WordPress core verifies this form; the value is only compared with the trap usernames.
		$login = isset( $_POST['user_login'] ) ? sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		self::check( $login, 'lost_password' );
	}

	/** Whether a username is one of the trap usernames for this site. */
	public static function is_trap( $username ) {
		$username = strtolower( trim( (string) $username ) );
		return '' !== $username && in_array( $username, SLBCF_Config::usernames(), true );
	}

	/** Trap usernames that belong to a real account on this site (they are never acted on). */
	public static function real_accounts() {
		return array_values( array_filter( SLBCF_Config::usernames(), 'username_exists' ) );
	}

	private static function check( $username, $form ) {
		if ( SLBCF_Config::is_off() || ! self::is_trap( $username ) ) {
			return;
		}
		$username = strtolower( trim( $username ) );

		// A real account with this name: its owner mistyping a password must not be blocked.
		if ( username_exists( $username ) ) {
			return;
		}

		$ip = self::visitor_ip();
		if ( '' === $ip ) {
			return;
		}

		if ( self::is_allowed( $ip ) ) {
			SLBCF_Log::add( $ip, $username, $form, 'allowed' );
			return;
		}

		// Already sent recently: no need to call Cloudflare (or log) again.
		$sent_key = 'slbcf_sent_' . md5( $ip );
		if ( get_transient( $sent_key ) ) {
			return;
		}

		$api = SLBCF_API::for_site();
		if ( ! $api ) {
			SLBCF_Log::add( $ip, $username, $form, 'failed', __( 'Cloudflare is not set up yet.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ) );
			return;
		}

		$cf   = SLBCF_Config::cloudflare();
		$list = $api->find_list( $cf['list'] );
		if ( ! is_wp_error( $list ) ) {
			$comment = sprintf( 'Trap username "%s" on %s (%s), %s UTC', $username, wp_parse_url( home_url(), PHP_URL_HOST ), str_replace( '_', ' ', $form ), gmdate( 'Y-m-d H:i' ) );
			$list    = $api->add_ip( $list['id'], $ip, substr( $comment, 0, 500 ) );
		}

		if ( is_wp_error( $list ) ) {
			SLBCF_Log::add( $ip, $username, $form, 'failed', $list->get_error_message() );
			return;
		}

		set_transient( $sent_key, 1, self::RESEND_AFTER );
		SLBCF_Log::add( $ip, $username, $form, 'added' );
	}

	/**
	 * The visitor's IP address.
	 *
	 * The CF-Connecting-IP header is trusted only when the request really came
	 * from Cloudflare. Otherwise anyone reaching the server directly could put
	 * someone else's address on the list.
	 */
	public static function visitor_ip() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( ! filter_var( $remote, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && self::in_ranges( $remote, self::CLOUDFLARE_RANGES ) ) {
			$cf = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $cf, FILTER_VALIDATE_IP ) ) {
				return $cf;
			}
		}

		return $remote;
	}

	public static function is_allowed( $ip ) {
		return self::in_ranges( $ip, SLBCF_Config::allowed() );
	}

	/** Whether an IP address matches any address or CIDR range in the list (IPv4 and IPv6). */
	public static function in_ranges( $ip, array $ranges ) {
		$bin = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- returns false for invalid input; the warning adds nothing.
		if ( false === $bin ) {
			return false;
		}

		foreach ( $ranges as $range ) {
			$parts  = explode( '/', trim( $range ), 2 );
			$subnet = @inet_pton( $parts[0] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( false === $subnet || strlen( $subnet ) !== strlen( $bin ) ) {
				continue;
			}

			$max  = strlen( $bin ) * 8;
			$bits = isset( $parts[1] ) && is_numeric( $parts[1] ) ? (int) $parts[1] : $max;
			if ( $bits < 0 || $bits > $max ) {
				continue;
			}

			$bytes = intdiv( $bits, 8 );
			if ( substr( $bin, 0, $bytes ) !== substr( $subnet, 0, $bytes ) ) {
				continue;
			}
			$rest = $bits % 8;
			if ( 0 === $rest ) {
				return true;
			}
			$mask = chr( ( 0xff << ( 8 - $rest ) ) & 0xff );
			if ( ( $bin[ $bytes ] & $mask ) === ( $subnet[ $bytes ] & $mask ) ) {
				return true;
			}
		}

		return false;
	}
}
