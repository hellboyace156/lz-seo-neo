<?php
namespace HJL\AnswerReadySEO\Frontend;

use HJL\AnswerReadySEO\Core\Context;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Breadcrumb trail builder (shared with schema), shortcode, dynamic block and template tag.
 */
class Breadcrumbs {

	public static function init() {
		add_shortcode( 'ars_breadcrumbs', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'lz_breadcrumbs', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			ARS_DIR . 'blocks/breadcrumbs',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
	}

	public static function render_block() {
		return self::render();
	}

	public static function shortcode() {
		return self::render();
	}

	/**
	 * Ordered list of [ title, url ]. The last item is the current page (url may be '').
	 *
	 * @param array|null $ctx Context (defaults to the current request).
	 * @return array[]
	 */
	public static function trail( $ctx = null ) {
		$ctx   = $ctx ? $ctx : Context::get();
		$items = array();
		$items[] = array( (string) Options::get( 'breadcrumbs.home_label', 'Home' ), home_url( '/' ) );
		$post    = $ctx['post'];

		switch ( $ctx['kind'] ) {
			case 'singular':
				if ( ! $post || ! empty( $ctx['front'] ) ) {
					return array( $items[0] );
				}
				foreach ( self::post_ancestors( $post ) as $a ) {
					$items[] = $a;
				}
				$items[] = array( self::post_title( $post ), '' );
				break;
			case 'term':
				foreach ( self::term_chain( $ctx['term'], false ) as $a ) {
					$items[] = $a;
				}
				$items[] = array( self::term_title( $ctx['term'] ), '' );
				break;
			case 'pt_archive':
				$pto     = get_post_type_object( $ctx['pt'] );
				$items[] = array( $pto ? $pto->labels->name : $ctx['pt'], '' );
				break;
			case 'author':
				$items[] = array( $ctx['author']->display_name, '' );
				break;
			case 'search':
				$items[] = array( sprintf( /* translators: %s: search query */ __( 'Search results for "%s"', 'lz-seo-neo' ), get_search_query( false ) ), '' );
				break;
			case '404':
				$items[] = array( __( 'Page not found', 'lz-seo-neo' ), '' );
				break;
			case 'date':
				$items[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
				break;
			case 'home':
				$items = array( array( (string) Options::get( 'breadcrumbs.home_label', 'Home' ), '' ) );
				break;
			default:
				break;
		}
		return apply_filters( 'ars_breadcrumb_trail', $items, $ctx );
	}

	private static function post_title( $post ) {
		$t = (string) get_post_meta( $post->ID, '_ars_bc_title', true );
		return '' !== $t ? $t : wp_strip_all_tags( get_the_title( $post ) );
	}

	private static function term_title( $term ) {
		$t = (string) get_term_meta( $term->term_id, '_ars_bc_title', true );
		return '' !== $t ? $t : $term->name;
	}

	private static function post_ancestors( $post ) {
		$out = array();
		if ( is_post_type_hierarchical( $post->post_type ) ) {
			$ids = array_reverse( get_post_ancestors( $post ) );
			foreach ( $ids as $id ) {
				$out[] = array( self::post_title( get_post( $id ) ), get_permalink( $id ) );
			}
			return $out;
		}
		$pto = get_post_type_object( $post->post_type );
		if ( 'post' === $post->post_type ) {
			$blog = (int) get_option( 'page_for_posts' );
			if ( $blog ) {
				$out[] = array( self::post_title( get_post( $blog ) ), get_permalink( $blog ) );
			}
		} elseif ( $pto && $pto->has_archive ) {
			$link = get_post_type_archive_link( $post->post_type );
			if ( $link ) {
				$out[] = array( $pto->labels->name, $link );
			}
		} elseif ( 'product' === $post->post_type && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
			$shop = wc_get_page_id( 'shop' );
			$out[] = array( self::post_title( get_post( $shop ) ), get_permalink( $shop ) );
		}
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
			if ( ! $tax->public || ! $tax->hierarchical ) {
				continue;
			}
			$terms = wp_get_post_terms( $post->ID, $tax->name, array( 'orderby' => 'parent' ) );
			if ( is_wp_error( $terms ) || ! $terms ) {
				continue;
			}
			// Deepest term.
			$deep = $terms[0];
			foreach ( $terms as $t ) {
				if ( count( get_ancestors( $t->term_id, $tax->name ) ) > count( get_ancestors( $deep->term_id, $tax->name ) ) ) {
					$deep = $t;
				}
			}
			foreach ( self::term_chain( $deep, true ) as $a ) {
				$out[] = $a;
			}
			break;
		}
		return $out;
	}

	/**
	 * Ancestors of a term (root first). With $include_self the term itself is included with a link.
	 */
	private static function term_chain( $term, $include_self ) {
		$out = array();
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy ) ) as $id ) {
			$t = get_term( $id, $term->taxonomy );
			if ( $t && ! is_wp_error( $t ) ) {
				$out[] = array( self::term_title( $t ), get_term_link( $t ) );
			}
		}
		if ( $include_self ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				$out[] = array( self::term_title( $term ), $link );
			}
		}
		return $out;
	}

	/**
	 * HTML for the current request.
	 */
	public static function render( $ctx = null ) {
		$items = self::trail( $ctx );
		if ( count( $items ) < 2 && ! is_404() ) {
			return '';
		}
		$sep  = (string) Options::get( 'breadcrumbs.separator', '›' );
		$html = '<nav class="ars-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'lz-seo-neo' ) . '"><ol>';
		$last = count( $items ) - 1;
		foreach ( $items as $i => $it ) {
			if ( $i === $last || '' === $it[1] ) {
				$html .= '<li aria-current="page"><span>' . esc_html( $it[0] ) . '</span></li>';
			} else {
				$html .= '<li><a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a><span class="ars-bc-sep" aria-hidden="true">' . esc_html( $sep ) . '</span></li>';
			}
		}
		$html .= '</ol></nav>';
		wp_enqueue_style( 'ars-frontend', ARS_URL . 'assets/css/frontend.css', array(), ARS_VERSION );
		return $html;
	}
}
