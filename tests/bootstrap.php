<?php
/**
 * Unit test bootstrap: Brain Monkey stands in for WordPress.
 *
 * @package Citara
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/citara-abspath/' );
}
if ( ! defined( 'CITARA_VERSION' ) ) {
	define( 'CITARA_VERSION', '0.0.0-test' );
}

require_once dirname( __DIR__ ) . '/includes/autoload.php';
require_once __DIR__ . '/unit/stubs.php';
require_once __DIR__ . '/unit/TestCase.php';
