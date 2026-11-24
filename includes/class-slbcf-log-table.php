<?php
defined( 'ABSPATH' ) || exit;

/**
 * Recent attempts with a trap username. Loaded only on Tools → Login Blocklist.
 */
final class SLBCF_Log_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			[
				'singular' => 'attempt',
				'plural'   => 'attempts',
				'ajax'     => false,
			]
		);
	}

	public function get_columns() {
		return [
			'time'     => __( 'Date', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
			'ip'       => __( 'IP address', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
			'username' => __( 'Username tried', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
			'form'     => __( 'Form', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
			'result'   => __( 'Result', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ),
		];
	}

	public function prepare_items() {
		$this->_column_headers = [ $this->get_columns(), [], [], 'ip' ];

		$all      = SLBCF_Log::entries();
		$per_page = 50;
		$page     = $this->get_pagenum();

		$this->items = array_slice( $all, ( $page - 1 ) * $per_page, $per_page );
		$this->set_pagination_args(
			[
				'total_items' => count( $all ),
				'per_page'    => $per_page,
			]
		);
	}

	public function no_items() {
		esc_html_e( 'No attempts with a trap username yet.', 'khrlzhfr-simple-login-blocklist-with-cloudflare' );
	}

	public function column_time( $e ) {
		return esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $e['time'] ) );
	}

	public function column_ip( $e ) {
		return '<code>' . esc_html( $e['ip'] ) . '</code>';
	}

	public function column_username( $e ) {
		return esc_html( $e['username'] );
	}

	public function column_form( $e ) {
		return 'lost_password' === $e['form'] ? esc_html__( 'Lost password', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ) : esc_html__( 'Login', 'khrlzhfr-simple-login-blocklist-with-cloudflare' );
	}

	public function column_result( $e ) {
		switch ( $e['result'] ) {
			case 'added':
				return esc_html__( 'Added to the Cloudflare list', 'khrlzhfr-simple-login-blocklist-with-cloudflare' );
			case 'allowed':
				return esc_html__( 'Not added: on the allow list', 'khrlzhfr-simple-login-blocklist-with-cloudflare' );
			default:
				return esc_html__( 'Failed:', 'khrlzhfr-simple-login-blocklist-with-cloudflare' ) . ' ' . esc_html( (string) $e['message'] );
		}
	}
}
