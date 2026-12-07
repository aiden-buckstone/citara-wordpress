<?php
namespace Citara\Tests;

use Citara\Llms\Spec_Check;

class SpecCheckTest extends TestCase {

	public function test_a_well_formed_file_passes() {
		$result = ( new Spec_Check() )->check( "# Example\n\n> Widgets.\n\n## Pages\n\n- [Home](https://example.com/)\n- [About](https://example.com/about): Who we are.\n" );
		$this->assertTrue( $result['ok'] );
		$this->assertSame( 2, $result['links'] );
		$this->assertSame( 1, $result['sections'] );
		$this->assertSame( array(), $result['issues'] );
	}

	public function test_a_missing_title_or_links_is_an_error() {
		$result = ( new Spec_Check() )->check( "Example\n\n> Widgets.\n" );
		$this->assertFalse( $result['ok'] );
		$levels = array_column( $result['issues'], 'level' );
		$this->assertSame( array( 'error', 'error' ), $levels );
	}

	public function test_a_missing_summary_or_sections_is_a_warning() {
		$result = ( new Spec_Check() )->check( "# Example\n\n- [Home](https://example.com/)\n" );
		$this->assertTrue( $result['ok'] );
		$this->assertSame( array( 'warning', 'warning' ), array_column( $result['issues'], 'level' ) );
	}

	public function test_an_empty_file_fails() {
		$this->assertFalse( ( new Spec_Check() )->check( '' )['ok'] );
	}
}
