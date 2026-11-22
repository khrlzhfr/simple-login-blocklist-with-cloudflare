<?php
defined( 'ABSPATH' ) || exit;

/**
 * Recent attempts with a trap username, newest first, kept per site.
 */
final class SLBCF_Log {

	const OPTION = 'slbcf_log';
	const MAX    = 500;

	public static function entries() {
		$log = get_option( self::OPTION, [] );
		return is_array( $log ) ? $log : [];
	}

	/**
	 * @param string $result  added, failed or allowed.
	 * @param string $message Error details for failed attempts.
	 */
	public static function add( $ip, $username, $form, $result, $message = '' ) {
		$log = self::entries();
		array_unshift(
			$log,
			[
				'time'     => time(),
				'ip'       => (string) $ip,
				'username' => (string) $username,
				'form'     => (string) $form,
				'result'   => (string) $result,
				'message'  => (string) $message,
			]
		);
		update_option( self::OPTION, array_slice( $log, 0, self::MAX ), false );
	}

	public static function clear() {
		delete_option( self::OPTION );
	}
}
