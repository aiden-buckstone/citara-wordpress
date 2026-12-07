<?php
namespace Citara\Tests;

use Citara\Llms\Server;

class ServerTest extends TestCase {

	/**
	 * @dataProvider requests
	 */
	public function test_matches_only_llms_txt_at_the_site_root( $uri, $home, $expected ) {
		$this->assertSame( $expected, Server::is_llms_request( $uri, $home ) );
	}

	public function requests() {
		return array(
			'root'                => array( '/llms.txt', 'https://example.com/', true ),
			'with query'          => array( '/llms.txt?ref=x', 'https://example.com/', true ),
			'home without slash'  => array( '/llms.txt', 'https://example.com', true ),
			'trailing slash'      => array( '/llms.txt/', 'https://example.com/', false ),
			'other file'          => array( '/llms-full.txt', 'https://example.com/', false ),
			'nested'              => array( '/blog/llms.txt', 'https://example.com/', false ),
			'subdirectory home'   => array( '/wp/llms.txt', 'https://example.com/wp/', true ),
			'root, subdir home'   => array( '/llms.txt', 'https://example.com/wp/', false ),
			'encoded'             => array( '/llms%2Etxt', 'https://example.com/', true ),
			'empty'               => array( '', 'https://example.com/', false ),
		);
	}

	public function test_headers_mark_the_file_as_text_and_as_ours() {
		$headers = Server::headers(
			array(
				'hash'     => 'abc',
				'built_at' => 0,
			)
		);
		$this->assertSame( 'text/plain; charset=utf-8', $headers['Content-Type'] );
		$this->assertSame( '"abc"', $headers['ETag'] );
		$this->assertSame( 'Thu, 01 Jan 1970 00:00:00 GMT', $headers['Last-Modified'] );
		$this->assertSame( 'llms', $headers[ Server::MARKER_HEADER ] );
		$this->assertSame( 'nosniff', $headers['X-Content-Type-Options'] );
	}

	public function test_not_modified_compares_etags() {
		$this->assertTrue( Server::not_modified( '"abc"', '"abc"' ) );
		$this->assertTrue( Server::not_modified( 'W/"abc"', '"abc"' ) );
		$this->assertTrue( Server::not_modified( '"x", "abc"', '"abc"' ) );
		$this->assertTrue( Server::not_modified( '*', '"abc"' ) );
		$this->assertFalse( Server::not_modified( '"x"', '"abc"' ) );
		$this->assertFalse( Server::not_modified( '', '"abc"' ) );
	}
}
