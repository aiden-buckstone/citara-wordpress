<?php
/**
 * Lists the site's public pages, most important first.
 *
 * @package Citara
 */

namespace Citara\Llms;

use Citara\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Collects pages from the front page, menus, pages, posts and products.
 *
 * Each item is an array with url, title, kind, group and description.
 * group is the section the basic file uses: main, pages, posts or products.
 */
class Collector {

	/** Upper bound on items, whatever the settings say. */
	const MAX_ITEMS = 2000;

	/** Pages read from the database in one query. */
	const MAX_PAGES = 500;

	/**
	 * The ordered page list.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function collect() {
		$settings = Settings::all();
		$types    = (array) $settings['post_types'];
		$excluded = array_map( 'intval', (array) $settings['exclude_ids'] );

		$items = array();
		$seen  = array();
		$add   = function ( $url, $title, $kind, $group, $description = '' ) use ( &$items, &$seen ) {
			$key = untrailingslashit( strtok( (string) $url, '#' ) );
			if ( '' === $key || isset( $seen[ $key ] ) || ! $this->same_origin( $url ) ) {
				return;
			}
			$seen[ $key ] = true;
			$items[]      = array(
				'url'         => (string) $url,
				'title'       => self::clean( $title ),
				'kind'        => $kind,
				'group'       => $group,
				'description' => self::clean( $description ),
			);
		};

		// The home page, then the pages people reach from the menus.
		$add( home_url( '/' ), get_bloginfo( 'name' ), 'page', 'main' );
		$front_id = (int) get_option( 'page_on_front' );
		if ( $front_id && $this->include_post( $front_id, $excluded ) ) {
			$add( get_permalink( $front_id ), get_the_title( $front_id ), 'page', 'main', $this->description( $front_id ) );
		}
		$posts_id = (int) get_option( 'page_for_posts' );
		if ( $posts_id && $this->include_post( $posts_id, $excluded ) ) {
			$add( get_permalink( $posts_id ), get_the_title( $posts_id ), 'page', 'main', $this->description( $posts_id ) );
		}
		foreach ( $this->menu_items( $excluded ) as $entry ) {
			$add( $entry['url'], $entry['title'], $entry['kind'], 'main', $entry['description'] );
		}

		if ( in_array( 'page', $types, true ) ) {
			foreach ( $this->query(
				'page',
				self::MAX_PAGES,
				array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				$excluded
			) as $id ) {
				$add( get_permalink( $id ), get_the_title( $id ), 'page', 'pages', $this->description( $id ) );
			}
		}

		if ( in_array( 'post', $types, true ) && $settings['post_limit'] > 0 ) {
			foreach ( $this->query( 'post', (int) $settings['post_limit'], array( 'date' => 'DESC' ), $excluded ) as $id ) {
				$add( get_permalink( $id ), get_the_title( $id ), 'post', 'posts', $this->description( $id ) );
			}
		}

		if ( in_array( 'product', $types, true ) && post_type_exists( 'product' ) && $settings['product_limit'] > 0 ) {
			foreach ( $this->products( (int) $settings['product_limit'], $excluded ) as $id ) {
				$add( get_permalink( $id ), get_the_title( $id ), 'product', 'products', $this->description( $id ) );
			}
		}

		// Other public post types the admin switched on.
		foreach ( $types as $type ) {
			if ( in_array( $type, array( 'page', 'post', 'product' ), true ) || ! post_type_exists( $type ) ) {
				continue;
			}
			$object = get_post_type_object( $type );
			if ( ! $object || ! $object->public ) {
				continue;
			}
			foreach ( $this->query( $type, (int) $settings['post_limit'], array( 'date' => 'DESC' ), $excluded ) as $id ) {
				$add( get_permalink( $id ), get_the_title( $id ), 'other', 'pages', $this->description( $id ) );
			}
		}

		$items = (array) apply_filters( 'citara_llms_items', $items );
		return array_slice( $items, 0, self::MAX_ITEMS );
	}

	/**
	 * Published post ids of one type.
	 *
	 * @param string                $type     Post type.
	 * @param int                   $limit    Most to return.
	 * @param array<string, string> $orderby Order.
	 * @param int[]                 $excluded Ids to leave out.
	 * @return int[]
	 */
	private function query( $type, $limit, array $orderby, array $excluded ) {
		if ( $limit <= 0 ) {
			return array();
		}
		$ids = get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => 'publish',
				'has_password'     => false,
				'posts_per_page'   => $limit,
				'orderby'          => $orderby,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
				// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- small admin-chosen list.
				'post__not_in'     => $excluded,
			)
		);
		return array_values( array_filter( array_map( 'intval', $ids ), array( $this, 'is_indexable' ) ) );
	}

	/**
	 * WooCommerce products, best sellers first.
	 *
	 * @param int   $limit    Most to return.
	 * @param int[] $excluded Ids to leave out.
	 * @return int[]
	 */
	private function products( $limit, array $excluded ) {
		$ids = get_posts(
			array(
				'post_type'        => 'product',
				'post_status'      => 'publish',
				'has_password'     => false,
				'posts_per_page'   => $limit,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce's own sales index.
				'meta_key'         => 'total_sales',
				'orderby'          => array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				),
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
				// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- small admin-chosen list.
				'post__not_in'     => $excluded,
			)
		);
		return array_values( array_filter( array_map( 'intval', $ids ), array( $this, 'is_indexable' ) ) );
	}

	/**
	 * Items from every menu assigned to a theme location.
	 *
	 * @param int[] $excluded Ids to leave out.
	 * @return array<int, array<string, string>>
	 */
	private function menu_items( array $excluded ) {
		$entries   = array();
		$locations = get_nav_menu_locations();
		foreach ( array_unique( array_filter( (array) $locations ) ) as $menu_id ) {
			$items = wp_get_nav_menu_items( $menu_id );
			if ( ! is_array( $items ) ) {
				continue;
			}
			foreach ( $items as $item ) {
				$object_id = (int) $item->object_id;
				if ( 'post_type' === $item->type ) {
					if ( ! $this->include_post( $object_id, $excluded ) ) {
						continue;
					}
					$entries[] = array(
						'url'         => get_permalink( $object_id ),
						'title'       => $item->title ? $item->title : get_the_title( $object_id ),
						'kind'        => 'product' === $item->object ? 'product' : ( 'post' === $item->object ? 'post' : 'page' ),
						'description' => $this->description( $object_id ),
					);
				} elseif ( 'custom' === $item->type || 'taxonomy' === $item->type ) {
					$entries[] = array(
						'url'         => $item->url,
						'title'       => $item->title,
						'kind'        => 'other',
						'description' => '',
					);
				}
			}
		}
		return $entries;
	}

	/**
	 * Whether a post id may be listed.
	 *
	 * @param int   $id       Post id.
	 * @param int[] $excluded Ids to leave out.
	 * @return bool
	 */
	private function include_post( $id, array $excluded ) {
		if ( in_array( $id, $excluded, true ) ) {
			return false;
		}
		$post = get_post( $id );
		return $post && 'publish' === $post->post_status && '' === $post->post_password && $this->is_indexable( $id );
	}

	/**
	 * False when an SEO plugin marks the post noindex.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	public function is_indexable( $id ) {
		$noindex = false;
		if ( '1' === (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			$noindex = true;
		}
		$rank_math = get_post_meta( $id, 'rank_math_robots', true );
		if ( is_array( $rank_math ) && in_array( 'noindex', $rank_math, true ) ) {
			$noindex = true;
		}
		return ! (bool) apply_filters( 'citara_llms_is_noindex', $noindex, $id );
	}

	/**
	 * A one-line description: the SEO description, then the excerpt.
	 *
	 * @param int $id Post id.
	 * @return string
	 */
	private function description( $id ) {
		foreach ( array( '_yoast_wpseo_metadesc', 'rank_math_description' ) as $key ) {
			$value = get_post_meta( $id, $key, true );
			if ( is_string( $value ) && '' !== trim( $value ) && false === strpos( $value, '%' ) ) {
				return $value;
			}
		}
		$post = get_post( $id );
		return $post && '' !== $post->post_excerpt ? $post->post_excerpt : '';
	}

	/**
	 * Whether a URL is on this site's origin.
	 *
	 * @param string $url Absolute URL.
	 * @return bool
	 */
	private function same_origin( $url ) {
		$home = wp_parse_url( home_url( '/' ) );
		$test = wp_parse_url( (string) $url );
		if ( ! is_array( $home ) || ! is_array( $test ) || empty( $test['host'] ) ) {
			return false;
		}
		return strtolower( $home['host'] ) === strtolower( $test['host'] )
			&& ( isset( $home['port'] ) ? $home['port'] : null ) === ( isset( $test['port'] ) ? $test['port'] : null );
	}

	/**
	 * One line of plain text.
	 *
	 * @param string $text Raw text.
	 * @return string
	 */
	public static function clean( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	}
}
