<?php
/**
 * Holds the built llms.txt text and decides which source it comes from.
 *
 * @package Citara
 */

namespace Citara\Llms;

use Citara\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The built file is kept in an option and thrown away when content changes.
 * The next request rebuilds it.
 */
class Store {

	const BUILT_OPTION  = 'citara_llms_built';
	const REMOTE_OPTION = 'citara_llms_remote';

	/**
	 * The current file, building it if needed.
	 *
	 * @return array{text: string, hash: string, built_at: int, source: string}
	 */
	public static function current() {
		$built = get_option( self::BUILT_OPTION );
		if ( is_array( $built ) && isset( $built['text'], $built['hash'], $built['built_at'], $built['source'] ) ) {
			return $built;
		}
		$built = self::build();
		update_option( self::BUILT_OPTION, $built, false );
		return $built;
	}

	/**
	 * Build the file from the chosen source without saving it.
	 *
	 * @return array{text: string, hash: string, built_at: int, source: string}
	 */
	public static function build() {
		$settings = Settings::all();
		$source   = $settings['source'];
		$text     = '';

		if ( 'custom' === $source && '' !== trim( $settings['custom_text'] ) ) {
			$text = rtrim( $settings['custom_text'] ) . "\n";
		} elseif ( 'citara' === $source ) {
			$remote = get_option( self::REMOTE_OPTION );
			if ( is_array( $remote ) && ! empty( $remote['text'] ) ) {
				$text = (string) $remote['text'];
			}
		}

		if ( '' === $text ) {
			// Basic is both the default and the fallback for an empty custom or remote file.
			$source = 'basic';
			$text   = self::basic_text( $settings );
		}

		$text = (string) apply_filters( 'citara_llms_text', $text, $source );

		return array(
			'text'     => $text,
			'hash'     => md5( $text ),
			'built_at' => time(),
			'source'   => $source,
		);
	}

	/**
	 * The basic file for the current settings.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	public static function basic_text( array $settings ) {
		$builder = new Basic_Builder();
		return $builder->build( self::header( $settings ), ( new Collector() )->collect() );
	}

	/**
	 * Title, summary and notes, from the settings or the site.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, string>
	 */
	public static function header( array $settings ) {
		return array(
			'site_name' => '' !== $settings['site_name'] ? $settings['site_name'] : get_bloginfo( 'name' ),
			'summary'   => '' !== $settings['summary'] ? $settings['summary'] : get_bloginfo( 'description' ),
			'notes'     => $settings['notes'],
		);
	}

	/**
	 * Forget the built file. Static mode rewrites its file shortly after.
	 */
	public static function invalidate() {
		delete_option( self::BUILT_OPTION );
		if ( Settings::get( 'enabled' ) && 'static' === Settings::get( 'delivery' ) ) {
			Static_File::schedule_write();
		}
		do_action( 'citara_llms_invalidated' );
	}

	/**
	 * Keep a file fetched from Citara.
	 *
	 * @param string $text Manifest text.
	 */
	public static function save_remote( $text ) {
		update_option(
			self::REMOTE_OPTION,
			array(
				'text'       => (string) $text,
				'fetched_at' => time(),
			),
			false
		);
		self::invalidate();
	}
}
