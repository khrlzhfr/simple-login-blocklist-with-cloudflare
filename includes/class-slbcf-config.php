<?php
defined( 'ABSPATH' ) || exit;

/**
 * Reads SLBCF_CONFIG from wp-config.php.
 *
 * Top-level string keys are the defaults (and the whole config on a single
 * site). On multisite, an entry keyed by site ID replaces any of those keys it
 * sets; `false` switches the plugin off for that site.
 */
final class SLBCF_Config {

	const DEFAULT_USERNAMES = [ 'admin', 'administrator', 'root', 'webmaster' ];

	private static $cache = [];

	private static function raw() {
		return ( defined( 'SLBCF_CONFIG' ) && is_array( SLBCF_CONFIG ) ) ? SLBCF_CONFIG : [];
	}

	/** Merged settings for the current site, or null if switched off. */
	public static function site() {
		$blog = get_current_blog_id();
		if ( array_key_exists( $blog, self::$cache ) ) {
			return self::$cache[ $blog ];
		}

		$raw = self::raw();
		$c   = array_filter( $raw, 'is_string', ARRAY_FILTER_USE_KEY );

		if ( is_multisite() && array_key_exists( $blog, $raw ) ) {
			if ( false === $raw[ $blog ] ) {
				self::$cache[ $blog ] = null;
				return null;
			}
			if ( is_array( $raw[ $blog ] ) ) {
				$c = array_merge( $c, array_filter( $raw[ $blog ], 'is_string', ARRAY_FILTER_USE_KEY ) );
			}
		}

		self::$cache[ $blog ] = $c;
		return $c;
	}

	public static function is_off() {
		return null === self::site();
	}

	/** @return array{token:string,account:string,list:string}|null Null when Cloudflare isn't fully configured. */
	public static function cloudflare() {
		$c = self::site();
		if ( ! $c ) {
			return null;
		}
		$out = [
			'token'   => trim( (string) ( $c['token'] ?? '' ) ),
			'account' => strtolower( trim( (string) ( $c['account'] ?? '' ) ) ),
			'list'    => trim( (string) ( $c['list'] ?? '' ) ),
		];
		return in_array( '', $out, true ) ? null : $out;
	}

	/** Usernames that put an IP on the list, lower case. */
	public static function usernames() {
		$c    = self::site();
		$list = isset( $c['usernames'] ) ? (array) $c['usernames'] : self::DEFAULT_USERNAMES;
		return array_values( array_unique( array_filter( array_map( 'strtolower', array_map( 'trim', array_filter( $list, 'is_string' ) ) ) ) ) );
	}

	/** IP addresses and CIDR ranges that are never added. */
	public static function allowed() {
		$c = self::site();
		return array_values( array_filter( array_map( 'trim', array_filter( (array) ( $c['allow'] ?? [] ), 'is_string' ) ) ) );
	}
}
