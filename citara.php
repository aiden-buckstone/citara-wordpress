<?php
/**
 * Plugin Name:       Citara
 * Plugin URI:        https://github.com/aiden-buckstone/citara-wordpress
 * Description:       Publishes an llms.txt file at the root of your site so AI assistants can find the pages that matter. Optionally connects to Citara for an optimised file.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Citara
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       citara
 * Domain Path:       /languages
 *
 * @package Citara
 */

defined( 'ABSPATH' ) || exit;

define( 'CITARA_VERSION', '0.1.0' );
define( 'CITARA_FILE', __FILE__ );
define( 'CITARA_DIR', plugin_dir_path( __FILE__ ) );
define( 'CITARA_URL', plugin_dir_url( __FILE__ ) );

require_once CITARA_DIR . 'includes/autoload.php';

register_activation_hook( __FILE__, array( 'Citara\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Citara\\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'Citara\\Plugin', 'boot' ) );
