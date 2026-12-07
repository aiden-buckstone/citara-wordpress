<?php
/**
 * Settings → Citara.
 *
 * @package Citara
 */

namespace Citara\Admin;

use Citara\Connect\Client;
use Citara\Llms\Conflicts;
use Citara\Llms\Spec_Check;
use Citara\Llms\Static_File;
use Citara\Llms\Store;
use Citara\Plugin;
use Citara\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The settings page and its form actions.
 */
class Admin {

	const PAGE       = 'citara';
	const CAPABILITY = 'manage_options';

	/** Actions posted to admin-post.php. Each has its own nonce. */
	const ACTIONS = array( 'check_live', 'rebuild', 'connect', 'disconnect', 'take_over', 'write_static' );

	/**
	 * Hook in.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'activation_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CITARA_FILE ), array( $this, 'action_links' ) );
		foreach ( self::ACTIONS as $action ) {
			add_action( 'admin_post_citara_' . $action, array( $this, 'handle_' . $action ) );
		}
	}

	/**
	 * Add the page under Settings.
	 */
	public function menu() {
		add_options_page(
			__( 'Citara', 'citara' ),
			__( 'Citara', 'citara' ),
			self::CAPABILITY,
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Register the settings option with its sanitiser.
	 */
	public function register_setting() {
		register_setting(
			self::PAGE,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Styles and a little script, on this page only.
	 *
	 * @param string $hook Current admin page.
	 */
	public function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'citara-admin', CITARA_URL . 'assets/admin.css', array(), CITARA_VERSION );
		wp_enqueue_script( 'citara-admin', CITARA_URL . 'assets/admin.js', array(), CITARA_VERSION, true );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Settings', 'citara' ) )
		);
		return $links;
	}

	/**
	 * One notice after activation, saying whether the file is live.
	 */
	public function activation_notice() {
		$state = get_transient( Plugin::NOTICE_TRANSIENT );
		if ( ! $state || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		delete_transient( Plugin::NOTICE_TRANSIENT );
		if ( 'conflict' === $state ) {
			$class   = 'notice-warning';
			$message = __( 'Citara found another llms.txt on this site, so its own file is switched off for now. Review the options to choose which one to keep.', 'citara' );
		} else {
			$class   = 'notice-success';
			$message = __( 'Citara is publishing your llms.txt file.', 'citara' );
		}
		printf(
			'<div class="notice %1$s is-dismissible"><p>%2$s <a href="%3$s">%4$s</a></p></div>',
			esc_attr( $class ),
			esc_html( $message ),
			esc_url( self::page_url() ),
			esc_html__( 'Open Citara settings', 'citara' )
		);
	}

	/**
	 * Render the page.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$settings  = Settings::all();
		$file      = Store::current();
		$check     = ( new Spec_Check() )->check( $file['text'] );
		$conflicts = Conflicts::detect();
		$live      = Conflicts::last_live_check();
		$remote    = Client::last_status();
		$key       = Settings::api_key();
		$view      = array(
			'settings'     => $settings,
			'file'         => $file,
			'check'        => $check,
			'conflicts'    => $conflicts,
			'live'         => $live,
			'bypassed'     => Conflicts::server_bypasses_wordpress( $live ),
			'remote'       => $remote,
			'connected'    => '' !== $key,
			'key_hint'     => '' !== $key ? substr( $key, 0, 17 ) . '…' : '',
			'base_locked'  => defined( 'CITARA_API_BASE' ),
			'api_base'     => Settings::api_base(),
			'file_url'     => home_url( '/llms.txt' ),
			'post_types'   => self::post_type_choices(),
			'message'      => self::flash_message(),
			'static_ours'  => Static_File::is_ours(),
			'foreign_file' => Static_File::foreign_file_exists(),
		);
		require __DIR__ . '/views/settings-page.php';
	}

	/**
	 * Public post types an admin can include.
	 *
	 * @return array<string, string> Slug to label.
	 */
	private static function post_type_choices() {
		$choices = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			$choices[ $type->name ] = $type->labels->name;
		}
		return $choices;
	}

	/**
	 * Re-request /llms.txt and report what answered.
	 */
	public function handle_check_live() {
		self::guard( 'check_live' );
		$live = Conflicts::check_live();
		self::back( ! empty( $live['ours'] ) ? 'live_ok' : 'live_other' );
	}

	/**
	 * Rebuild the file, fetching from Citara when that is the source.
	 */
	public function handle_rebuild() {
		self::guard( 'rebuild' );
		$code = 'rebuilt';
		if ( 'citara' === Settings::get( 'source' ) ) {
			$status = Client::refresh();
			$code   = $status['ok'] ? 'remote_ok' : 'remote_failed';
		}
		Store::invalidate();
		if ( 'static' === Settings::get( 'delivery' ) ) {
			Static_File::write_current();
		}
		self::back( $code );
	}

	/**
	 * Save an API key, switch to the Citara source and fetch the file.
	 */
	public function handle_connect() {
		self::guard( 'connect' );
		$key  = isset( $_POST['citara_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['citara_api_key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$base = isset( $_POST['citara_api_base'] ) ? sanitize_text_field( wp_unslash( $_POST['citara_api_base'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		if ( ! Settings::is_key_shaped( $key ) ) {
			self::back( 'key_malformed' );
		}
		if ( ! defined( 'CITARA_API_BASE' ) ) {
			Settings::update( array( 'api_base' => $base ) );
		}
		if ( '' === Settings::api_base() ) {
			self::back( 'base_missing' );
		}
		Settings::set_api_key( $key );
		$status = Client::refresh();
		if ( $status['ok'] ) {
			Settings::update( array( 'source' => 'citara' ) );
		}
		Client::sync_schedule();
		self::back( $status['ok'] ? 'connected' : 'remote_failed' );
	}

	/**
	 * Forget the key and go back to the basic file.
	 */
	public function handle_disconnect() {
		self::guard( 'disconnect' );
		Settings::set_api_key( '' );
		delete_option( Store::REMOTE_OPTION );
		delete_option( Client::STATUS_OPTION );
		if ( 'citara' === Settings::get( 'source' ) ) {
			Settings::update( array( 'source' => 'basic' ) );
		}
		Client::sync_schedule();
		Store::invalidate();
		self::back( 'disconnected' );
	}

	/**
	 * Rename another llms.txt to llms.txt.bak and turn Citara's file on.
	 */
	public function handle_take_over() {
		self::guard( 'take_over' );
		if ( ! Static_File::back_up_foreign() ) {
			self::back( 'take_over_failed' );
		}
		Settings::update( array( 'enabled' => true ) );
		Conflicts::check_live();
		self::back( 'taken_over' );
	}

	/**
	 * Switch to writing the file to disk, for servers that bypass WordPress.
	 */
	public function handle_write_static() {
		self::guard( 'write_static' );
		Settings::update(
			array(
				'enabled'  => true,
				'delivery' => 'static',
			)
		);
		$result = Static_File::write_current();
		if ( is_wp_error( $result ) || ! $result ) {
			Settings::update( array( 'delivery' => 'dynamic' ) );
			self::back( 'static_failed' );
		}
		Conflicts::check_live();
		self::back( 'static_ok' );
	}

	/**
	 * Stop unless the request is a genuine one from an administrator.
	 *
	 * @param string $action Action name.
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'citara' ), 403 );
		}
		check_admin_referer( 'citara_' . $action );
	}

	/**
	 * Return to the settings page with a message code.
	 *
	 * @param string $code Message code.
	 */
	private static function back( $code ) {
		wp_safe_redirect( add_query_arg( 'citara_msg', $code, self::page_url() ) );
		exit;
	}

	/**
	 * The settings page URL.
	 *
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	/**
	 * The message for the code in the URL, if any.
	 *
	 * @return array{level: string, text: string}|null
	 */
	private static function flash_message() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$code = isset( $_GET['citara_msg'] ) ? sanitize_key( wp_unslash( $_GET['citara_msg'] ) ) : '';
		$all  = array(
			'live_ok'          => array( 'success', __( 'Checked: your site serves Citara’s llms.txt.', 'citara' ) ),
			'live_other'       => array( 'warning', __( 'Checked: something other than Citara answered /llms.txt. See the details below.', 'citara' ) ),
			'rebuilt'          => array( 'success', __( 'The file was rebuilt.', 'citara' ) ),
			'remote_ok'        => array( 'success', __( 'A fresh optimised file was received from Citara.', 'citara' ) ),
			'remote_failed'    => array( 'error', __( 'Citara could not provide a file. See the connection details below.', 'citara' ) ),
			'connected'        => array( 'success', __( 'Connected. Your llms.txt is now the optimised file from Citara.', 'citara' ) ),
			'disconnected'     => array( 'success', __( 'Disconnected. Your llms.txt is back to the basic file.', 'citara' ) ),
			'key_malformed'    => array( 'error', __( 'That does not look like a Citara API key. Copy it again from your Citara account.', 'citara' ) ),
			'base_missing'     => array( 'error', __( 'Enter your Citara address first.', 'citara' ) ),
			'taken_over'       => array( 'success', __( 'The old file was renamed to llms.txt.bak and Citara’s file is now live.', 'citara' ) ),
			'take_over_failed' => array( 'error', __( 'The old file could not be renamed. Rename or remove it with your host’s file manager.', 'citara' ) ),
			'static_ok'        => array( 'success', __( 'llms.txt is now written to your site’s root folder and kept up to date.', 'citara' ) ),
			'static_failed'    => array( 'error', __( 'WordPress could not write to your site’s root folder. Ask your host to allow it, or upload the file yourself.', 'citara' ) ),
		);
		if ( ! isset( $all[ $code ] ) ) {
			return null;
		}
		return array(
			'level' => $all[ $code ][0],
			'text'  => $all[ $code ][1],
		);
	}

	/**
	 * A nonce-protected form button posting to admin-post.php.
	 *
	 * @param string $action  Action name.
	 * @param string $label   Button text.
	 * @param string $classes Button classes.
	 */
	public static function action_button( $action, $label, $classes = 'button' ) {
		printf( '<form method="post" action="%s" class="citara-inline-form">', esc_url( admin_url( 'admin-post.php' ) ) );
		printf( '<input type="hidden" name="action" value="%s" />', esc_attr( 'citara_' . $action ) );
		wp_nonce_field( 'citara_' . $action );
		printf( '<button type="submit" class="%s">%s</button></form>', esc_attr( $classes ), esc_html( $label ) );
	}
}
