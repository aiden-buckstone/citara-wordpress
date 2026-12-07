<?php
/**
 * Tools → Site Health checks.
 *
 * @package Citara
 */

namespace Citara\Admin;

use Citara\Llms\Conflicts;
use Citara\Llms\Spec_Check;
use Citara\Llms\Store;
use Citara\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * One test: is llms.txt published, valid and the file this plugin built?
 */
class Site_Health {

	/**
	 * Hook in.
	 */
	public function register() {
		add_filter( 'site_status_tests', array( $this, 'add_tests' ) );
	}

	/**
	 * Add the test.
	 *
	 * @param array<string, mixed> $tests Existing tests.
	 * @return array<string, mixed>
	 */
	public function add_tests( $tests ) {
		$tests['direct']['citara_llms_txt'] = array(
			'label' => __( 'llms.txt', 'citara' ),
			'test'  => array( $this, 'test' ),
		);
		return $tests;
	}

	/**
	 * Run the test.
	 *
	 * @return array<string, mixed>
	 */
	public function test() {
		$result = array(
			'label'       => __( 'Your site publishes llms.txt', 'citara' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Search and AI', 'citara' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html__( 'AI assistants read /llms.txt to find the pages worth reading on your site.', 'citara' ) . '</p>',
			'actions'     => sprintf( '<p><a href="%s">%s</a></p>', esc_url( Admin::page_url() ), esc_html__( 'Citara settings', 'citara' ) ),
			'test'        => 'citara_llms_txt',
		);

		if ( ! Settings::get( 'enabled' ) ) {
			$result['status'] = 'recommended';
			$result['label']  = __( 'Citara’s llms.txt is switched off', 'citara' );
			return $result;
		}

		$conflicts = Conflicts::detect();
		$live      = Conflicts::check_live();
		$check     = ( new Spec_Check() )->check( Store::current()['text'] );

		if ( empty( $live['ours'] ) || ! $check['ok'] ) {
			$result['status'] = 'recommended';
			$result['label']  = __( 'Your llms.txt needs attention', 'citara' );
			$messages         = array_map(
				static function ( $conflict ) {
					return $conflict['message'];
				},
				$conflicts
			);
			if ( empty( $live['ours'] ) && ! $messages ) {
				$messages[] = __( 'Requesting /llms.txt did not return Citara’s file.', 'citara' );
			}
			foreach ( $check['issues'] as $issue ) {
				$messages[] = $issue['message'];
			}
			$result['description'] .= '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $messages ) ) . '</li></ul>';
		}
		return $result;
	}
}
