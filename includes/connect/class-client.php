<?php
/**
 * Talks to the Citara service. Used only after the site owner connects an API key.
 *
 * @package Citara
 */

namespace Citara\Connect;

use Citara\Llms\Collector;
use Citara\Llms\Store;
use Citara\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Requests the optimised llms.txt and records how the last request went.
 */
class Client {

	const STATUS_OPTION = 'citara_remote_status';
	const REFRESH_EVENT = 'citara_refresh_remote';

	/** Seconds to wait: Citara audits the site before answering. */
	const TIMEOUT = 75;

	/**
	 * Hook in.
	 */
	public static function register() {
		add_action( self::REFRESH_EVENT, array( __CLASS__, 'refresh' ) );
	}

	/**
	 * Keep a daily refresh scheduled while the site uses the Citara source.
	 */
	public static function sync_schedule() {
		$wanted = 'citara' === Settings::get( 'source' ) && '' !== Settings::api_key();
		$next   = wp_next_scheduled( self::REFRESH_EVENT );
		if ( $wanted && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::REFRESH_EVENT );
		} elseif ( ! $wanted && $next ) {
			wp_clear_scheduled_hook( self::REFRESH_EVENT );
		}
	}

	/**
	 * Fetch a fresh file from Citara and keep it when the request works.
	 *
	 * @return array{ok: bool, code: string, message: string, upgrade_url: string, at: int}
	 */
	public static function refresh() {
		$status = self::request_manifest();
		update_option( self::STATUS_OPTION, $status, false );
		return $status;
	}

	/**
	 * How the last request went, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function last_status() {
		$status = get_option( self::STATUS_OPTION );
		return is_array( $status ) ? $status : null;
	}

	/**
	 * The request body: the site and its page list. Nothing else leaves the site.
	 *
	 * @return array<string, mixed>
	 */
	public static function payload() {
		$settings = Settings::all();
		$header   = Store::header( $settings );
		$body     = array(
			'url'       => home_url( '/' ),
			'inventory' => array(),
		);
		foreach ( array(
			'site_name' => 'siteName',
			'summary'   => 'summary',
			'notes'     => 'notes',
		) as $from => $to ) {
			if ( '' !== trim( (string) $header[ $from ] ) ) {
				$body[ $to ] = (string) $header[ $from ];
			}
		}
		foreach ( ( new Collector() )->collect() as $item ) {
			$body['inventory'][] = array(
				'url'   => $item['url'],
				'title' => function_exists( 'mb_substr' ) ? mb_substr( $item['title'], 0, 300 ) : substr( $item['title'], 0, 300 ),
				'kind'  => $item['kind'],
			);
		}
		return $body;
	}

	/**
	 * Call the API and save the file on success.
	 *
	 * @return array{ok: bool, code: string, message: string, upgrade_url: string, at: int}
	 */
	private static function request_manifest() {
		$base = Settings::api_base();
		$key  = Settings::api_key();
		if ( '' === $base || '' === $key ) {
			return self::status( false, 'not_connected', __( 'Add your Citara address and API key first.', 'citara' ) );
		}

		$response = wp_remote_post(
			$base . '/api/v1/llms-txt',
			array(
				'timeout'     => self::TIMEOUT,
				'redirection' => 0,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $key,
					'Content-Type'  => 'application/json',
					'User-Agent'    => 'Citara-WordPress/' . CITARA_VERSION,
				),
				'body'        => wp_json_encode( self::payload() ),
				'data_format' => 'body',
			)
		);

		return self::handle_response( $response );
	}

	/**
	 * Turn an HTTP response into a status, saving the file on success.
	 *
	 * @param array<string, mixed>|\WP_Error $response Response from wp_remote_post.
	 * @return array{ok: bool, code: string, message: string, upgrade_url: string, at: int}
	 */
	public static function handle_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return self::status( false, 'unreachable', __( 'Citara could not be reached. The last file stays in place.', 'citara' ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$body = is_array( $body ) ? $body : array();

		if ( 200 === $code && isset( $body['manifest'] ) && is_string( $body['manifest'] ) && '' !== trim( $body['manifest'] ) ) {
			Store::save_remote( $body['manifest'] );
			return self::status( true, 'ok', __( 'Optimised file received from Citara.', 'citara' ) );
		}

		$error   = isset( $body['error'] ) && is_array( $body['error'] ) ? $body['error'] : array();
		$err     = isset( $error['code'] ) ? sanitize_key( $error['code'] ) : 'http_' . $code;
		$message = isset( $error['message'] ) ? sanitize_text_field( $error['message'] ) : '';
		$upgrade = isset( $error['upgradeUrl'] ) ? esc_url_raw( $error['upgradeUrl'] ) : '';

		if ( 401 === $code ) {
			$message = __( 'Citara did not accept this API key. Check it has not been revoked or expired.', 'citara' );
		} elseif ( '' === $message ) {
			/* translators: %d: HTTP status code. */
			$message = sprintf( __( 'Citara answered with an unexpected response (HTTP %d).', 'citara' ), $code );
		}
		return self::status( false, $err, $message, $upgrade );
	}

	/**
	 * A status record.
	 *
	 * @param bool   $ok          Whether it worked.
	 * @param string $code        Short code.
	 * @param string $message     Message for the admin.
	 * @param string $upgrade_url Where to upgrade, if the plan is the problem.
	 * @return array{ok: bool, code: string, message: string, upgrade_url: string, at: int}
	 */
	private static function status( $ok, $code, $message, $upgrade_url = '' ) {
		return array(
			'ok'          => (bool) $ok,
			'code'        => (string) $code,
			'message'     => (string) $message,
			'upgrade_url' => (string) $upgrade_url,
			'at'          => time(),
		);
	}
}
