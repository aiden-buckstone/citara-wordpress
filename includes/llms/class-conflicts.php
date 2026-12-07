<?php
/**
 * Finds things that stop the plugin's llms.txt from being the one served.
 *
 * @package Citara
 */

namespace Citara\Llms;

use Citara\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Detects conflicts and checks, over HTTP, which file the site really serves.
 */
class Conflicts {

	const LIVE_TRANSIENT = 'citara_live_check';

	/**
	 * Every known conflict.
	 *
	 * @return array<int, array{code: string, level: string, message: string}>
	 */
	public static function detect() {
		$found = array();

		if ( Static_File::foreign_file_exists() ) {
			$found[] = array(
				'code'    => 'foreign_file',
				'level'   => 'error',
				'message' => __( 'An llms.txt file is already in your site’s root folder. Your web server sends that file instead of Citara’s. Back it up and let Citara take over, or keep it and turn Citara’s file off.', 'citara' ),
			);
		}

		foreach ( self::other_generators() as $name ) {
			$found[] = array(
				'code'    => 'other_plugin',
				'level'   => 'warning',
				/* translators: %s: plugin name. */
				'message' => sprintf( __( '%s is also set to publish llms.txt. Only one can answer: turn off its llms.txt option, or turn Citara’s off.', 'citara' ), $name ),
			);
		}

		$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== trim( $home_path, '/' ) ) {
			$found[] = array(
				'code'    => 'subdirectory',
				'level'   => 'error',
				'message' => __( 'This site lives in a sub-folder, but AI assistants look for llms.txt at the root of the domain. Copy the file below and upload it to the domain root yourself.', 'citara' ),
			);
		}

		if ( '0' === (string) get_option( 'blog_public' ) ) {
			$found[] = array(
				'code'    => 'not_public',
				'level'   => 'warning',
				'message' => __( 'Search engine visibility is turned off (Settings → Reading). AI crawlers are told to stay away, so they may never read llms.txt.', 'citara' ),
			);
		}

		return $found;
	}

	/**
	 * Other active plugins that publish llms.txt themselves.
	 *
	 * @return string[] Plugin names.
	 */
	public static function other_generators() {
		$names = array();

		if ( class_exists( 'WPSEO_Options' ) && method_exists( 'WPSEO_Options', 'get' ) && \WPSEO_Options::get( 'enable_llms_txt', false ) ) {
			$names[] = 'Yoast SEO';
		}

		$rank_math = get_option( 'rank_math_modules', array() );
		if ( defined( 'RANK_MATH_VERSION' ) && is_array( $rank_math ) && in_array( 'llms-txt', $rank_math, true ) ) {
			$names[] = 'Rank Math';
		}

		return (array) apply_filters( 'citara_other_llms_generators', $names );
	}

	/**
	 * Request /llms.txt from this site and record what answered.
	 *
	 * @return array{checked_at: int, status: int, ours: bool, text: bool, error: string}
	 */
	public static function check_live() {
		$response = wp_remote_get(
			home_url( '/llms.txt' ),
			array(
				'timeout'     => 10,
				'redirection' => 0,
				// Core's own filter for loopback requests, as Site Health uses it.
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);

		$result = array(
			'checked_at' => time(),
			'status'     => 0,
			'ours'       => false,
			'text'       => false,
			'error'      => '',
		);
		if ( is_wp_error( $response ) ) {
			$result['error'] = $response->get_error_message();
		} else {
			$type             = (string) wp_remote_retrieve_header( $response, 'content-type' );
			$result['status'] = (int) wp_remote_retrieve_response_code( $response );
			$result['ours']   = 'llms' === wp_remote_retrieve_header( $response, strtolower( Server::MARKER_HEADER ) )
				|| ( Static_File::is_ours() && 200 === $result['status'] );
			$result['text']   = 0 === stripos( $type, 'text/plain' ) || 0 === stripos( $type, 'text/markdown' );
		}

		set_transient( self::LIVE_TRANSIENT, $result, DAY_IN_SECONDS );
		return $result;
	}

	/**
	 * The last live check, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function last_live_check() {
		$result = get_transient( self::LIVE_TRANSIENT );
		return is_array( $result ) ? $result : null;
	}

	/**
	 * Whether a live check suggests the web server answers .txt files itself.
	 *
	 * @param array<string, mixed>|null $live Live check result.
	 * @return bool
	 */
	public static function server_bypasses_wordpress( $live ) {
		return is_array( $live )
			&& Settings::get( 'enabled' )
			&& 'dynamic' === Settings::get( 'delivery' )
			&& empty( $live['ours'] )
			&& 404 === (int) $live['status']
			&& ! Static_File::foreign_file_exists();
	}
}
