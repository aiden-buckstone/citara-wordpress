<?php
/**
 * Removes everything the plugin stored, and the llms.txt file only if the plugin wrote it.
 *
 * @package Citara
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$citara_hash = (string) get_option( 'citara_static_hash', '' );
if ( '' !== $citara_hash ) {
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$citara_path = trailingslashit( get_home_path() ) . 'llms.txt';
	if ( file_exists( $citara_path ) && md5_file( $citara_path ) === $citara_hash ) {
		wp_delete_file( $citara_path );
	}
}

foreach ( array( 'citara_settings', 'citara_api_key', 'citara_llms_built', 'citara_llms_remote', 'citara_remote_status', 'citara_static_hash' ) as $citara_option ) {
	delete_option( $citara_option );
}
delete_transient( 'citara_live_check' );
delete_transient( 'citara_activation_notice' );
wp_clear_scheduled_hook( 'citara_refresh_remote' );
wp_clear_scheduled_hook( 'citara_write_static' );
