<?php
/**
 * Wires the plugin together.
 *
 * @package Citara
 */

namespace Citara;

use Citara\Admin\Admin;
use Citara\Admin\Site_Health;
use Citara\Connect\Client;
use Citara\Llms\Conflicts;
use Citara\Llms\Server;
use Citara\Llms\Static_File;
use Citara\Llms\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Entry point. Each feature registers its own hooks here; later versions add
 * the markdown mirror and the score panel beside the llms.txt module.
 */
class Plugin {

	const NOTICE_TRANSIENT = 'citara_activation_notice';

	/**
	 * Register hooks once WordPress has loaded plugins.
	 */
	public static function boot() {
		load_plugin_textdomain( 'citara', false, dirname( plugin_basename( CITARA_FILE ) ) . '/languages' );

		( new Server() )->register();
		Static_File::register();
		Client::register();

		foreach ( array( 'save_post', 'deleted_post', 'wp_update_nav_menu', 'switch_theme' ) as $hook ) {
			add_action( $hook, array( Store::class, 'invalidate' ) );
		}
		add_action( 'transition_post_status', array( __CLASS__, 'on_status_change' ), 10, 3 );
		foreach ( array( 'blogname', 'blogdescription', 'page_on_front', 'page_for_posts', Settings::OPTION ) as $option ) {
			add_action( 'update_option_' . $option, array( Store::class, 'invalidate' ) );
		}
		add_action( 'update_option_' . Settings::OPTION, array( __CLASS__, 'on_settings_change' ), 20, 2 );
		add_action( 'citara_llms_invalidated', array( __CLASS__, 'purge_page_caches' ) );

		if ( is_admin() ) {
			( new Admin() )->register();
			( new Site_Health() )->register();
		}
	}

	/**
	 * Rebuild only when a post enters or leaves the published state.
	 *
	 * @param string $new_status New status.
	 * @param string $old_status Old status.
	 */
	public static function on_status_change( $new_status, $old_status ) {
		if ( $new_status !== $old_status && ( 'publish' === $new_status || 'publish' === $old_status ) ) {
			Store::invalidate();
		}
	}

	/**
	 * Keep the schedule and the static file in step with the settings.
	 *
	 * @param mixed $old_value Previous settings.
	 * @param mixed $new_value New settings.
	 */
	public static function on_settings_change( $old_value, $new_value ) {
		Client::sync_schedule();
		$new = is_array( $new_value ) ? $new_value : array();
		if ( empty( $new['enabled'] ) || ( isset( $new['delivery'] ) && 'static' !== $new['delivery'] ) ) {
			Static_File::remove();
		}
	}

	/**
	 * Clear page caches that would keep an old copy of /llms.txt.
	 */
	public static function purge_page_caches() {
		$url = home_url( '/llms.txt' );
		if ( function_exists( 'rocket_clean_files' ) ) {
			rocket_clean_files( array( $url ) );
		}
		do_action( 'litespeed_purge_url', $url ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's purge action.
	}

	/**
	 * On activation, stand back if something else already publishes llms.txt.
	 */
	public static function activate() {
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}
		if ( Static_File::foreign_file_exists() || array() !== Conflicts::other_generators() ) {
			Settings::update( array( 'enabled' => false ) );
			set_transient( self::NOTICE_TRANSIENT, 'conflict', HOUR_IN_SECONDS );
		} else {
			set_transient( self::NOTICE_TRANSIENT, 'live', HOUR_IN_SECONDS );
		}
		delete_option( Store::BUILT_OPTION );
	}

	/**
	 * On deactivation, stop scheduled work and remove a file this plugin wrote.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( Client::REFRESH_EVENT );
		wp_clear_scheduled_hook( Static_File::EVENT );
		Static_File::remove();
		delete_option( Store::BUILT_OPTION );
	}
}
