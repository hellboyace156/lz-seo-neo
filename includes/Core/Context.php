<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves "what is being viewed" once per request.
 * kind: home | singular | term | author | search | 404 | pt_archive | date | archive | other
 */
class Context {

	/** @var array|null */
	private static $current = null;

	public static function get() {
		if ( null !== self::$current ) {
			return self::$current;
		}
		$c = array(
			'kind'   => 'other',
			'post'   => null,
			'term'   => null,
			'author' => null,
			'pt'     => '',
			'paged'  => max( 1, (int) get_query_var( 'paged' ) ),
			'front'  => false,
		);
		global $wp_query;
		$c['max_pages'] = isset( $wp_query->max_num_pages ) ? (int) $wp_query->max_num_pages : 1;

		if ( is_404() ) {
			$c['kind'] = '404';
		} elseif ( is_search() ) {
			$c['kind'] = 'search';
		} elseif ( is_front_page() && is_home() ) {
			$c['kind'] = 'home';
		} elseif ( is_singular() ) {
			$c['kind']  = 'singular';
			$c['post']  = get_queried_object();
			$c['front'] = is_front_page();
			$c['paged'] = max( 1, (int) get_query_var( 'page' ) );
		} elseif ( is_home() ) {
			$pid = (int) get_option( 'page_for_posts' );
			if ( $pid ) {
				$c['kind'] = 'singular';
				$c['post'] = get_post( $pid );
			} else {
				$c['kind'] = 'home';
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$c['kind'] = 'term';
			$c['term'] = get_queried_object();
		} elseif ( is_post_type_archive() ) {
			$c['kind'] = 'pt_archive';
			$c['pt']   = get_query_var( 'post_type' );
			if ( is_array( $c['pt'] ) ) {
				$c['pt'] = reset( $c['pt'] );
			}
		} elseif ( is_author() ) {
			$c['kind']   = 'author';
			$c['author'] = get_queried_object();
		} elseif ( is_date() ) {
			$c['kind'] = 'date';
		} elseif ( is_archive() ) {
			$c['kind'] = 'archive';
		}
		if ( 'singular' === $c['kind'] && ! ( $c['post'] instanceof \WP_Post ) ) {
			$c['kind'] = 'other';
			$c['post'] = null;
		}
		self::$current = $c;
		return $c;
	}

	/**
	 * Context for a specific post (used by REST preview/analysis and bulk editor).
	 *
	 * @param \WP_Post $post Post.
	 * @return array
	 */
	public static function for_post( $post ) {
		return array(
			'kind'      => 'singular',
			'post'      => $post,
			'term'      => null,
			'author'    => null,
			'pt'        => $post->post_type,
			'paged'     => 1,
			'max_pages' => 1,
			'front'     => (int) get_option( 'page_on_front' ) === (int) $post->ID && 'page' === get_option( 'show_on_front' ),
		);
	}

	public static function reset() {
		self::$current = null;
	}
}
