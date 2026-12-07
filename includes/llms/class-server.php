<?php
/**
 * Answers requests for /llms.txt.
 *
 * @package Citara
 */

namespace Citara\Llms;

use Citara\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Serves the file from WordPress, before any template loads.
 */
class Server {

	/** Sent with every response, so the plugin can tell its own file from another. */
	const MARKER_HEADER = 'X-Citara';

	/**
	 * Hook in.
	 */
	public function register() {
		add_action( 'parse_request', array( $this, 'maybe_serve' ), 0 );
		add_filter( 'redirect_canonical', array( $this, 'no_canonical_redirect' ), 10, 2 );
	}

	/**
	 * Serve the file when the request is for it.
	 */
	public function maybe_serve() {
		if ( ! Settings::get( 'enabled' ) ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) || ! self::is_llms_request( $uri, home_url( '/' ) ) ) {
			return;
		}

		$file = Store::current();
		$etag = '"' . $file['hash'] . '"';
		foreach ( self::headers( $file ) as $name => $value ) {
			header( $name . ': ' . $value );
		}

		$if_none_match = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) : '';
		if ( self::not_modified( $if_none_match, $etag ) ) {
			status_header( 304 );
			$this->finish();
			return;
		}

		status_header( 200 );
		if ( 'HEAD' !== $method ) {
			// Plain text, served as written: escaping it would change the file.
			echo $file['text']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$this->finish();
	}

	/**
	 * Whether a request URI asks for /llms.txt at the site root.
	 *
	 * @param string $uri  Request URI, path and query.
	 * @param string $home Home URL.
	 * @return bool
	 */
	public static function is_llms_request( $uri, $home ) {
		$path      = (string) wp_parse_url( (string) $uri, PHP_URL_PATH );
		$home_path = (string) wp_parse_url( (string) $home, PHP_URL_PATH );
		$expected  = trailingslashit( '' !== $home_path ? $home_path : '/' ) . 'llms.txt';
		return '' !== $path && rawurldecode( $path ) === $expected;
	}

	/**
	 * Response headers for a built file.
	 *
	 * @param array<string, mixed> $file Built file.
	 * @return array<string, string>
	 */
	public static function headers( array $file ) {
		return array(
			'Content-Type'           => 'text/plain; charset=utf-8',
			'X-Robots-Tag'           => 'noindex',
			'Cache-Control'          => 'public, max-age=3600',
			'ETag'                   => '"' . $file['hash'] . '"',
			'Last-Modified'          => gmdate( 'D, d M Y H:i:s', (int) $file['built_at'] ) . ' GMT',
			'X-Content-Type-Options' => 'nosniff',
			self::MARKER_HEADER      => 'llms',
		);
	}

	/**
	 * Whether the browser's copy is current.
	 *
	 * @param string $if_none_match Request header.
	 * @param string $etag          Current ETag.
	 * @return bool
	 */
	public static function not_modified( $if_none_match, $etag ) {
		if ( '' === $if_none_match ) {
			return false;
		}
		foreach ( explode( ',', $if_none_match ) as $candidate ) {
			$candidate = trim( preg_replace( '#^W/#', '', trim( $candidate ) ) );
			if ( '*' === $candidate || $candidate === $etag ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Never add a trailing slash to /llms.txt.
	 *
	 * @param string|false $redirect_url  Where WordPress would redirect.
	 * @param string       $requested_url The URL requested.
	 * @return string|false
	 */
	public function no_canonical_redirect( $redirect_url, $requested_url ) {
		if ( Settings::get( 'enabled' ) && self::is_llms_request( (string) $requested_url, home_url( '/' ) ) ) {
			return false;
		}
		return $redirect_url;
	}

	/**
	 * Stop WordPress after the file is sent.
	 */
	protected function finish() {
		exit;
	}
}
