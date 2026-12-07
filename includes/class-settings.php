<?php
/**
 * Plugin settings: one option array, with defaults and sanitising.
 *
 * @package Citara
 */

namespace Citara;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the `citara_settings` option.
 */
class Settings {

	const OPTION = 'citara_settings';

	/** The API key lives in its own option so it is never autoloaded. */
	const KEY_OPTION = 'citara_api_key';

	const SOURCES    = array( 'basic', 'custom', 'citara' );
	const DELIVERIES = array( 'dynamic', 'static' );

	/**
	 * Defaults for every setting.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'       => true,
			'source'        => 'basic',
			'delivery'      => 'dynamic',
			'site_name'     => '',
			'summary'       => '',
			'notes'         => '',
			'custom_text'   => '',
			'post_types'    => array( 'page', 'post', 'product' ),
			'post_limit'    => 20,
			'product_limit' => 30,
			'exclude_ids'   => array(),
			'api_base'      => '',
		);
	}

	/**
	 * All settings, with defaults filled in.
	 *
	 * @return array<string, mixed>
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Merge and save settings.
	 *
	 * @param array<string, mixed> $changes Settings to change.
	 */
	public static function update( array $changes ) {
		update_option( self::OPTION, self::sanitize( array_merge( self::all(), $changes ) ) );
	}

	/**
	 * Clean a settings array from a form or from code.
	 *
	 * @param mixed $input Raw settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array();

		$clean['enabled'] = ! empty( $input['enabled'] );

		$source          = isset( $input['source'] ) ? sanitize_key( $input['source'] ) : $defaults['source'];
		$clean['source'] = in_array( $source, self::SOURCES, true ) ? $source : $defaults['source'];

		$delivery          = isset( $input['delivery'] ) ? sanitize_key( $input['delivery'] ) : $defaults['delivery'];
		$clean['delivery'] = in_array( $delivery, self::DELIVERIES, true ) ? $delivery : $defaults['delivery'];

		$clean['site_name'] = isset( $input['site_name'] ) ? self::limit( sanitize_text_field( $input['site_name'] ), 200 ) : '';
		$clean['summary']   = isset( $input['summary'] ) ? self::limit( sanitize_text_field( $input['summary'] ), 500 ) : '';
		$clean['notes']     = isset( $input['notes'] ) ? self::limit( sanitize_textarea_field( $input['notes'] ), 2000 ) : '';

		// Plain text served as-is: keep line breaks and markdown, drop tags and control characters.
		$custom               = isset( $input['custom_text'] ) ? (string) $input['custom_text'] : '';
		$custom               = wp_strip_all_tags( str_replace( "\r\n", "\n", $custom ) );
		$clean['custom_text'] = self::limit( preg_replace( '/[^\P{C}\n\t]/u', '', $custom ), 200000 );

		$types               = isset( $input['post_types'] ) ? (array) $input['post_types'] : array();
		$clean['post_types'] = array_values( array_unique( array_filter( array_map( 'sanitize_key', $types ) ) ) );

		$clean['post_limit']    = self::clamp( isset( $input['post_limit'] ) ? $input['post_limit'] : $defaults['post_limit'], 0, 100 );
		$clean['product_limit'] = self::clamp( isset( $input['product_limit'] ) ? $input['product_limit'] : $defaults['product_limit'], 0, 200 );

		$ids = isset( $input['exclude_ids'] ) ? $input['exclude_ids'] : array();
		if ( is_string( $ids ) ) {
			$ids = preg_split( '/[\s,]+/', $ids );
		}
		$clean['exclude_ids'] = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );

		// The address is set from the connection form; the main form leaves it out, so keep what is stored.
		if ( array_key_exists( 'api_base', $input ) ) {
			$base = esc_url_raw( trim( (string) $input['api_base'] ), array( 'https' ) );
		} else {
			$stored = get_option( self::OPTION, array() );
			$base   = is_array( $stored ) && isset( $stored['api_base'] ) ? (string) $stored['api_base'] : '';
		}
		$clean['api_base'] = untrailingslashit( $base );

		return $clean;
	}

	/**
	 * The Citara address to call: the CITARA_API_BASE constant, then the setting, then the filter.
	 *
	 * @return string Address without a trailing slash, or '' when none is set.
	 */
	public static function api_base() {
		$base = defined( 'CITARA_API_BASE' ) ? (string) CITARA_API_BASE : (string) self::get( 'api_base' );
		return untrailingslashit( (string) apply_filters( 'citara_api_base', $base ) );
	}

	/**
	 * The stored API key, or ''.
	 *
	 * @return string
	 */
	public static function api_key() {
		return (string) get_option( self::KEY_OPTION, '' );
	}

	/**
	 * Store or clear the API key.
	 *
	 * @param string $key The key, or '' to disconnect.
	 */
	public static function set_api_key( $key ) {
		$key = trim( (string) $key );
		if ( '' === $key ) {
			delete_option( self::KEY_OPTION );
			return;
		}
		update_option( self::KEY_OPTION, $key, false );
	}

	/**
	 * Whether an API key looks well formed. Only shape is checked here; Citara decides if it works.
	 *
	 * @param string $key Candidate key.
	 * @return bool
	 */
	public static function is_key_shaped( $key ) {
		return 1 === preg_match( '/^lst_live_[a-z0-9]{8}_[A-Za-z0-9_-]{43}$/', (string) $key );
	}

	/**
	 * Cut a string to a number of characters.
	 *
	 * @param string $value Text.
	 * @param int    $max   Characters.
	 * @return string
	 */
	private static function limit( $value, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( (string) $value, 0, $max ) : substr( (string) $value, 0, $max );
	}

	/**
	 * Clamp a number into a range.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $min   Lowest.
	 * @param int   $max   Highest.
	 * @return int
	 */
	private static function clamp( $value, $min, $max ) {
		return max( $min, min( $max, (int) $value ) );
	}
}
