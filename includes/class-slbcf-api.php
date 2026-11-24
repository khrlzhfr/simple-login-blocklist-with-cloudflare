<?php
defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper around the Cloudflare v4 Lists API.
 *
 * @link https://developers.cloudflare.com/api/resources/rules/subresources/lists/
 */
final class SLBCF_API {

	const BASE = 'https://api.cloudflare.com/client/v4';

	private $token;
	private $account;

	public function __construct( $token, $account ) {
		$this->token   = (string) $token;
		$this->account = (string) $account;
	}

	/** API client for the current site, or null when Cloudflare isn't configured. */
	public static function for_site() {
		$cf = SLBCF_Config::cloudflare();
		return $cf ? new self( $cf['token'], $cf['account'] ) : null;
	}

	/**
	 * @return array|WP_Error Decoded response on success.
	 */
	public function request( $method, $path, $body = null, $timeout = 10 ) {
		$args = [
			'method'  => $method,
			'timeout' => $timeout,
			'headers' => [
				'Authorization' => 'Bearer ' . $this->token,
				'Content-Type'  => 'application/json',
			],
		];
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$res = wp_remote_request( self::BASE . '/accounts/' . rawurlencode( $this->account ) . $path, $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( wp_remote_retrieve_body( $res ), true );

		if ( ! is_array( $data ) ) {
			/* translators: %d: HTTP status code */
			return new WP_Error( 'slbcf_bad_response', sprintf( __( 'Unexpected response from Cloudflare (HTTP %d).', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ), $code ), [ 'status' => $code ] );
		}

		if ( empty( $data['success'] ) ) {
			$msgs = [];
			foreach ( (array) ( $data['errors'] ?? [] ) as $e ) {
				$msgs[] = ( isset( $e['code'] ) ? $e['code'] . ': ' : '' ) . ( $e['message'] ?? '' );
			}
			return new WP_Error( 'slbcf_api_error', $msgs ? implode( '; ', $msgs ) : sprintf( 'HTTP %d', $code ), [ 'status' => $code ] );
		}

		return $data;
	}

	/**
	 * The list's details, looked up by ID (32 hex characters) or by name. Cached for a day.
	 *
	 * @return array{id:string,name:string,kind:string,num_items:int}|WP_Error
	 */
	public function find_list( $list, $refresh = false ) {
		$key = 'slbcf_list_' . md5( $this->account . '|' . $list );
		if ( ! $refresh ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		if ( preg_match( '/^[a-f0-9]{32}$/i', $list ) ) {
			$res = $this->request( 'GET', '/rules/lists/' . strtolower( $list ) );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$found = (array) $res['result'];
		} else {
			$res = $this->request( 'GET', '/rules/lists' );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$found = null;
			foreach ( (array) $res['result'] as $l ) {
				if ( isset( $l['name'] ) && 0 === strcasecmp( $l['name'], $list ) ) {
					$found = $l;
					break;
				}
			}
			if ( ! $found ) {
				/* translators: %s: list name */
				return new WP_Error( 'slbcf_no_list', sprintf( __( 'No list named %s was found in this Cloudflare account.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ), $list ) );
			}
		}

		$out = [
			'id'        => (string) ( $found['id'] ?? '' ),
			'name'      => (string) ( $found['name'] ?? '' ),
			'kind'      => (string) ( $found['kind'] ?? '' ),
			'num_items' => (int) ( $found['num_items'] ?? 0 ),
		];
		if ( 'ip' !== $out['kind'] ) {
			/* translators: %s: list name */
			return new WP_Error( 'slbcf_wrong_kind', sprintf( __( 'The Cloudflare list %s is not an IP list.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ), $out['name'] ) );
		}

		set_transient( $key, $out, DAY_IN_SECONDS );
		return $out;
	}

	/** Adds one IP address to a list. Cloudflare keeps a single entry if it is already there. */
	public function add_ip( $list_id, $ip, $comment ) {
		$res = $this->request(
			'POST',
			'/rules/lists/' . rawurlencode( $list_id ) . '/items',
			[
				[
					'ip'      => $ip,
					'comment' => $comment,
				],
			],
			5
		);
		return is_wp_error( $res ) ? $res : true;
	}
}
