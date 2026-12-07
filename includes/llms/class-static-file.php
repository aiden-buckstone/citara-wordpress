<?php
/**
 * Writes llms.txt to disk for servers that never pass .txt requests to WordPress.
 *
 * @package Citara
 */

namespace Citara\Llms;

use Citara\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The plugin only ever writes, rewrites or deletes a file it wrote itself,
 * recognised by the hash it stored when writing it.
 */
class Static_File {

	const HASH_OPTION = 'citara_static_hash';
	const EVENT       = 'citara_write_static';

	/**
	 * Hook in.
	 */
	public static function register() {
		add_action( self::EVENT, array( __CLASS__, 'write_current' ) );
	}

	/**
	 * The file's path at the site root.
	 *
	 * @return string
	 */
	public static function path() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		return trailingslashit( get_home_path() ) . 'llms.txt';
	}

	/**
	 * Whether a file exists that this plugin did not write.
	 *
	 * @return bool
	 */
	public static function foreign_file_exists() {
		return file_exists( self::path() ) && ! self::is_ours();
	}

	/**
	 * Whether the file on disk is the one this plugin wrote.
	 *
	 * @return bool
	 */
	public static function is_ours() {
		$hash = (string) get_option( self::HASH_OPTION, '' );
		$path = self::path();
		return '' !== $hash && file_exists( $path ) && md5_file( $path ) === $hash;
	}

	/**
	 * Rewrite the file in a few seconds, once, however many changes arrive.
	 */
	public static function schedule_write() {
		if ( ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_single_event( time() + 30, self::EVENT );
		}
	}

	/**
	 * Write the current file now.
	 *
	 * @return bool|\WP_Error
	 */
	public static function write_current() {
		if ( ! Settings::get( 'enabled' ) || 'static' !== Settings::get( 'delivery' ) ) {
			return false;
		}
		return self::write( Store::current()['text'] );
	}

	/**
	 * Write text to the file.
	 *
	 * @param string $text File contents.
	 * @return bool|\WP_Error
	 */
	public static function write( $text ) {
		if ( self::foreign_file_exists() ) {
			return new \WP_Error( 'citara_foreign_file', __( 'An llms.txt file that Citara did not write is already in place.', 'citara' ) );
		}
		$filesystem = self::filesystem();
		if ( ! $filesystem ) {
			return new \WP_Error( 'citara_filesystem', __( 'WordPress cannot write files to the site root on this server.', 'citara' ) );
		}
		if ( ! $filesystem->put_contents( self::path(), $text, FS_CHMOD_FILE ) ) {
			return new \WP_Error( 'citara_write_failed', __( 'The llms.txt file could not be written to the site root.', 'citara' ) );
		}
		update_option( self::HASH_OPTION, md5( $text ), false );
		return true;
	}

	/**
	 * Delete the file if this plugin wrote it.
	 */
	public static function remove() {
		if ( self::is_ours() ) {
			wp_delete_file( self::path() );
		}
		delete_option( self::HASH_OPTION );
	}

	/**
	 * Rename a file the plugin did not write to llms.txt.bak, so the plugin can take over.
	 *
	 * @return bool
	 */
	public static function back_up_foreign() {
		if ( ! self::foreign_file_exists() ) {
			return true;
		}
		$filesystem = self::filesystem();
		$path       = self::path();
		return $filesystem && $filesystem->move( $path, $path . '.bak', true );
	}

	/**
	 * Direct filesystem access, or null where WordPress would ask for FTP details.
	 *
	 * @return \WP_Filesystem_Base|null
	 */
	private static function filesystem() {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( 'direct' !== get_filesystem_method() || ! WP_Filesystem() ) {
			return null;
		}
		return $wp_filesystem;
	}
}
