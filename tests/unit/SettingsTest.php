<?php
namespace Citara\Tests;

use Brain\Monkey\Functions;
use Citara\Settings;

class SettingsTest extends TestCase {

	public function test_sanitize_fills_defaults_and_rejects_unknown_values() {
		$clean = Settings::sanitize(
			array(
				'source'        => 'sneaky',
				'delivery'      => 'static',
				'post_limit'    => 5000,
				'product_limit' => -4,
				'exclude_ids'   => '12, 7 x 12',
				'post_types'    => array( 'page', 'Bad Type!' ),
				'site_name'     => '<script>x</script>Example',
				'api_base'      => 'http://insecure.example.com/',
			)
		);
		$this->assertFalse( $clean['enabled'] );
		$this->assertSame( 'basic', $clean['source'] );
		$this->assertSame( 'static', $clean['delivery'] );
		$this->assertSame( 100, $clean['post_limit'] );
		$this->assertSame( 0, $clean['product_limit'] );
		$this->assertSame( array( 12, 7 ), $clean['exclude_ids'] );
		$this->assertSame( array( 'page', 'badtype' ), $clean['post_types'] );
		$this->assertSame( 'xExample', $clean['site_name'] );
		$this->assertSame( '', $clean['api_base'], 'Only https addresses are accepted.' );
	}

	public function test_sanitize_keeps_the_stored_address_when_the_form_omits_it() {
		$this->options[ Settings::OPTION ] = array( 'api_base' => 'https://citara.example.com' );
		$this->assertSame( 'https://citara.example.com', Settings::sanitize( array() )['api_base'] );
		$this->assertSame( '', Settings::sanitize( array( 'api_base' => '' ) )['api_base'] );
	}

	public function test_custom_text_keeps_markdown_and_line_breaks_but_drops_tags() {
		$clean = Settings::sanitize( array( 'custom_text' => "# Title\r\n\r\n> Sum <b>mary</b>\n- [A](https://example.com/a)\x07" ) );
		$this->assertSame( "# Title\n\n> Sum mary\n- [A](https://example.com/a)", $clean['custom_text'] );
	}

	public function test_api_key_shape() {
		$this->assertTrue( Settings::is_key_shaped( 'lst_live_ab12cd34_' . str_repeat( 'A', 43 ) ) );
		$this->assertFalse( Settings::is_key_shaped( 'lst_live_ab12cd34_' . str_repeat( 'A', 42 ) ) );
		$this->assertFalse( Settings::is_key_shaped( 'lst_live_AB12CD34_' . str_repeat( 'A', 43 ) ) );
		$this->assertFalse( Settings::is_key_shaped( 'sk_live_whatever' ) );
	}

	public function test_api_base_comes_from_the_setting_through_the_filter() {
		$this->options[ Settings::OPTION ] = array( 'api_base' => 'https://citara.example.com/' );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		$this->assertSame( 'https://citara.example.com', Settings::api_base() );
	}
}
