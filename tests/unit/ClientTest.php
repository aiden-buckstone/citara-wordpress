<?php
namespace Citara\Tests;

use Brain\Monkey\Functions;
use Citara\Connect\Client;
use Citara\Llms\Store;

class ClientTest extends TestCase {

	protected function set_up() {
		parent::set_up();
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			static function ( $response ) {
				return $response['response']['code'];
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			static function ( $response ) {
				return $response['body'];
			}
		);
		Functions\when( 'do_action' )->justReturn( null );
	}

	private function response( $code, $body ) {
		return array(
			'response' => array( 'code' => $code ),
			'body'     => wp_json_encode_or_raw( $body ),
		);
	}

	public function test_a_manifest_is_saved_and_reported() {
		$status = Client::handle_response( $this->response( 200, array( 'manifest' => "# Example\n" ) ) );
		$this->assertTrue( $status['ok'] );
		$this->assertSame( "# Example\n", $this->options[ Store::REMOTE_OPTION ]['text'] );
	}

	public function test_an_empty_manifest_is_not_saved() {
		$status = Client::handle_response( $this->response( 200, array( 'manifest' => '   ' ) ) );
		$this->assertFalse( $status['ok'] );
		$this->assertArrayNotHasKey( Store::REMOTE_OPTION, $this->options );
	}

	public function test_plan_errors_carry_the_upgrade_link() {
		$status = Client::handle_response(
			$this->response(
				403,
				array(
					'error' => array(
						'code'       => 'plan_required',
						'message'    => 'Upgrade to use it.',
						'upgradeUrl' => 'https://citara.example.com/pricing',
					),
				)
			)
		);
		$this->assertFalse( $status['ok'] );
		$this->assertSame( 'plan_required', $status['code'] );
		$this->assertSame( 'https://citara.example.com/pricing', $status['upgrade_url'] );
	}

	public function test_a_rejected_key_gets_a_plain_message() {
		$status = Client::handle_response( $this->response( 401, array( 'error' => array( 'code' => 'unauthorized' ) ) ) );
		$this->assertSame( 'unauthorized', $status['code'] );
		$this->assertStringContainsString( 'API key', $status['message'] );
	}

	public function test_network_failures_keep_the_last_file() {
		$this->options[ Store::REMOTE_OPTION ] = array( 'text' => "# Old\n" );
		$status = Client::handle_response( new \WP_Error( 'http_request_failed', 'timeout' ) );
		$this->assertSame( 'unreachable', $status['code'] );
		$this->assertSame( "# Old\n", $this->options[ Store::REMOTE_OPTION ]['text'] );
	}

	public function test_garbage_bodies_are_handled() {
		$status = Client::handle_response( $this->response( 502, '<html>Bad gateway</html>' ) );
		$this->assertFalse( $status['ok'] );
		$this->assertSame( 'http_502', $status['code'] );
	}
}

function wp_json_encode_or_raw( $body ) {
	return is_string( $body ) ? $body : json_encode( $body ); // phpcs:ignore
}
