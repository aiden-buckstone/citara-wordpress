<?php
namespace Citara\Tests;

use Citara\Llms\Basic_Builder;
use Citara\Llms\Spec_Check;

class BasicBuilderTest extends TestCase {

	private function item( $url, $title, $group, $description = '' ) {
		return compact( 'url', 'title', 'group', 'description' );
	}

	public function test_builds_title_summary_notes_and_ordered_sections() {
		$text = ( new Basic_Builder() )->build(
			array(
				'site_name' => 'Example Co',
				'summary'   => 'Widgets for everyone.',
				'notes'     => 'Prices include VAT.',
			),
			array(
				$this->item( 'https://example.com/blog/hello', 'Hello', 'posts' ),
				$this->item( 'https://example.com/', 'Example Co', 'main' ),
				$this->item( 'https://example.com/about', 'About', 'pages', 'Who we are.' ),
			)
		);

		$expected = implode(
			"\n",
			array(
				'# Example Co',
				'',
				'> Widgets for everyone.',
				'',
				'Prices include VAT.',
				'',
				'## Main pages',
				'',
				'- [Example Co](https://example.com/)',
				'',
				'## Pages',
				'',
				'- [About](https://example.com/about): Who we are.',
				'',
				'## Posts',
				'',
				'- [Hello](https://example.com/blog/hello)',
				'',
			)
		);
		$this->assertSame( $expected, $text );
		$this->assertTrue( ( new Spec_Check() )->check( $text )['ok'] );
	}

	public function test_falls_back_to_a_generated_summary() {
		$text = ( new Basic_Builder() )->build( array( 'site_name' => 'Example' ), array() );
		$this->assertStringStartsWith( "# Example\n\n> Key pages of Example.", $text );
	}

	public function test_link_lines_are_safe_markdown() {
		$line = Basic_Builder::link_line(
			array(
				'url'         => 'https://example.com/a (b)',
				'title'       => '<b>[Sale]</b> now',
				'description' => str_repeat( 'x', 200 ),
			)
		);
		$this->assertStringStartsWith( '- [Sale now](https://example.com/a%20%28b%29): ', $line );
		$this->assertSame( 160, mb_strlen( substr( $line, strpos( $line, '): ' ) + 3 ) ) );
		$this->assertStringEndsWith( '…', $line );
	}

	public function test_caps_the_number_of_links() {
		$items = array();
		for ( $i = 0; $i < Basic_Builder::MAX_LINKS + 50; $i++ ) {
			$items[] = $this->item( "https://example.com/p/$i", "Page $i", 'pages' );
		}
		$text = ( new Basic_Builder() )->build( array( 'site_name' => 'Example' ), $items );
		$this->assertSame( Basic_Builder::MAX_LINKS, substr_count( $text, "\n- [" ) );
	}
}
