<?php
/**
 * Builds an llms.txt file following the format at https://llmstxt.org.
 *
 * @package Citara
 */

namespace Citara\Llms;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a page list into llms.txt text: a title, a summary, optional notes,
 * then one section of links per group.
 */
class Basic_Builder {

	/** Links in the whole file, so it stays one short, unpaginated index. */
	const MAX_LINKS = 300;

	/** Characters kept from each description. */
	const MAX_DESCRIPTION = 160;

	/**
	 * Build the file.
	 *
	 * @param array<string, string>             $header site_name, summary and notes.
	 * @param array<int, array<string, string>> $items  Pages from the collector, best first.
	 * @return string
	 */
	public function build( array $header, array $items ) {
		$name    = Collector::clean( isset( $header['site_name'] ) ? $header['site_name'] : '' );
		$summary = Collector::clean( isset( $header['summary'] ) ? $header['summary'] : '' );
		$notes   = trim( isset( $header['notes'] ) ? (string) $header['notes'] : '' );

		$lines = array( '# ' . ( '' !== $name ? $name : __( 'Untitled site', 'citara' ) ), '' );
		if ( '' === $summary ) {
			/* translators: %s: site name. */
			$summary = sprintf( __( 'Key pages of %s.', 'citara' ), '' !== $name ? $name : __( 'this site', 'citara' ) );
		}
		$lines[] = '> ' . $summary;

		if ( '' !== $notes ) {
			$lines[] = '';
			$lines[] = $notes;
		}

		$groups = array();
		foreach ( array_slice( $items, 0, self::MAX_LINKS ) as $item ) {
			$group              = isset( $item['group'] ) ? $item['group'] : 'pages';
			$groups[ $group ][] = $item;
		}

		foreach ( self::group_titles() as $group => $title ) {
			if ( empty( $groups[ $group ] ) ) {
				continue;
			}
			$lines[] = '';
			$lines[] = '## ' . $title;
			$lines[] = '';
			foreach ( $groups[ $group ] as $item ) {
				$lines[] = self::link_line( $item );
			}
		}

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Section titles in the order they appear.
	 *
	 * @return array<string, string>
	 */
	public static function group_titles() {
		return array(
			'main'     => __( 'Main pages', 'citara' ),
			'pages'    => __( 'Pages', 'citara' ),
			'posts'    => __( 'Posts', 'citara' ),
			'products' => __( 'Products', 'citara' ),
		);
	}

	/**
	 * One markdown list item: - [Title](url): description.
	 *
	 * @param array<string, string> $item Page.
	 * @return string
	 */
	public static function link_line( array $item ) {
		$title = str_replace( array( '[', ']' ), '', Collector::clean( isset( $item['title'] ) ? $item['title'] : '' ) );
		if ( '' === $title ) {
			$title = __( 'Untitled', 'citara' );
		}
		$url  = str_replace( array( ' ', '(', ')' ), array( '%20', '%28', '%29' ), (string) $item['url'] );
		$line = '- [' . $title . '](' . $url . ')';

		$description = Collector::clean( isset( $item['description'] ) ? $item['description'] : '' );
		if ( '' !== $description ) {
			if ( self::length( $description ) > self::MAX_DESCRIPTION ) {
				$description = rtrim( self::cut( $description, self::MAX_DESCRIPTION - 1 ) ) . '…';
			}
			$line .= ': ' . $description;
		}
		return $line;
	}

	/**
	 * Characters in a string.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	private static function length( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
	}

	/**
	 * The first characters of a string.
	 *
	 * @param string $text Text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	private static function cut( $text, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}
}
