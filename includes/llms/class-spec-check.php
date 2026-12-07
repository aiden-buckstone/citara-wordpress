<?php
/**
 * A light check of the llms.txt structure described at https://llmstxt.org.
 *
 * @package Citara
 */

namespace Citara\Llms;

defined( 'ABSPATH' ) || exit;

/**
 * Checks that a file has a title, a summary and links. It is a guide for
 * editing, not a score.
 */
class Spec_Check {

	/**
	 * Check a file.
	 *
	 * @param string $text File contents.
	 * @return array{ok: bool, links: int, sections: int, issues: array<int, array{level: string, message: string}>}
	 */
	public function check( $text ) {
		$lines    = preg_split( '/\r?\n/', (string) $text );
		$issues   = array();
		$links    = 0;
		$sections = 0;
		$first    = null;
		$summary  = false;

		foreach ( $lines as $line ) {
			$trimmed = trim( $line );
			if ( '' === $trimmed ) {
				continue;
			}
			if ( null === $first ) {
				$first = $trimmed;
				continue;
			}
			if ( ! $summary && 0 === strpos( $trimmed, '>' ) ) {
				$summary = true;
			}
			if ( preg_match( '/^##\s+\S/', $trimmed ) ) {
				++$sections;
			}
			$links += preg_match_all( '/\[[^\]]+\]\([^)\s]+\)/', $trimmed );
		}

		if ( null === $first || ! preg_match( '/^#\s+\S/', $first ) ) {
			$issues[] = array(
				'level'   => 'error',
				'message' => __( 'Start the file with a title line: # followed by the site name.', 'citara' ),
			);
		}
		if ( ! $summary ) {
			$issues[] = array(
				'level'   => 'warning',
				'message' => __( 'Add a one-line summary starting with > under the title.', 'citara' ),
			);
		}
		if ( 0 === $links ) {
			$issues[] = array(
				'level'   => 'error',
				'message' => __( 'Add links to your key pages, written as [Title](https://…).', 'citara' ),
			);
		} elseif ( 0 === $sections ) {
			$issues[] = array(
				'level'   => 'warning',
				'message' => __( 'Group links under ## section headings.', 'citara' ),
			);
		}

		$errors = array_filter(
			$issues,
			static function ( $issue ) {
				return 'error' === $issue['level'];
			}
		);

		return array(
			'ok'       => empty( $errors ),
			'links'    => $links,
			'sections' => $sections,
			'issues'   => $issues,
		);
	}
}
