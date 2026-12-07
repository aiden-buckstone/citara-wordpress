<?php
/**
 * Base test case: Brain Monkey plus simple stand-ins for common WordPress helpers.
 *
 * @package Citara
 */

namespace Citara\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Yoast\PHPUnitPolyfills\TestCases\TestCase as PolyfillTestCase;

abstract class TestCase extends PolyfillTestCase {

	/** @var array<string, mixed> Options for get_option/update_option. */
	protected $options = array();

	protected function set_up() {
		parent::set_up();
		Monkey\setUp();
		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\stubs(
			array(
				'wp_parse_url'        => static function ( $url, $component = -1 ) {
					return parse_url( $url, $component ); // phpcs:ignore
				},
				'trailingslashit'     => static function ( $value ) {
					return rtrim( $value, '/\\' ) . '/';
				},
				'untrailingslashit'   => static function ( $value ) {
					return rtrim( $value, '/\\' );
				},
				'wp_strip_all_tags'   => static function ( $text ) {
					return trim( strip_tags( $text ) ); // phpcs:ignore
				},
				'sanitize_key'        => static function ( $key ) {
					return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
				},
				'sanitize_text_field' => static function ( $text ) {
					return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $text ) ) ); // phpcs:ignore
				},
				'sanitize_textarea_field' => static function ( $text ) {
					return trim( strip_tags( (string) $text ) ); // phpcs:ignore
				},
				'esc_url_raw'         => static function ( $url, $protocols = null ) {
					$scheme = parse_url( (string) $url, PHP_URL_SCHEME ); // phpcs:ignore
					return ( $protocols && ! in_array( $scheme, $protocols, true ) ) ? '' : (string) $url;
				},
				'absint'              => static function ( $value ) {
					return abs( (int) $value );
				},
				'is_wp_error'         => static function ( $thing ) {
					return $thing instanceof \WP_Error;
				},
				'home_url'            => static function ( $path = '' ) {
					return 'https://example.com' . $path;
				},
				'get_option'          => function ( $name, $fallback = false ) {
					return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $fallback;
				},
				'update_option'       => function ( $name, $value ) {
					$this->options[ $name ] = $value;
					return true;
				},
				'delete_option'       => function ( $name ) {
					unset( $this->options[ $name ] );
					return true;
				},
			)
		);
	}

	protected function tear_down() {
		Monkey\tearDown();
		parent::tear_down();
	}
}
