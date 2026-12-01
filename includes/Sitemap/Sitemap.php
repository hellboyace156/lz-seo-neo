<?php
namespace HJL\AnswerReadySEO\Sitemap;

use HJL\AnswerReadySEO\Core\Compat;
use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Core\Router;

defined( 'ABSPATH' ) || exit;

/**
 * XML sitemap index + per-type sitemaps, cached by ars_cache_ver.
 */
class Sitemap {

	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'on_post_change' ), 10, 3 );
		add_action( 'deleted_post', array( Options::class, 'bump_cache' ) );
		foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $hook ) {
			add_action( $hook, array( Options::class, 'bump_cache' ) );
		}
		add_action( 'update_option_ars_options', array( Options::class, 'bump_cache' ) );
		if ( self::active() ) {
			add_filter( 'wp_sitemaps_enabled', '__return_false' );
			remove_action( 'init', 'wp_sitemaps_get_server' );
		}
	}

	public static function active() {
		return (bool) Options::get( 'sitemap.enabled' ) && Compat::owns( 'sitemap' );
	}

	public static function on_post_change( $new, $old, $post ) {
		if ( 'publish' === $new || 'publish' === $old ) {
			Options::bump_cache();
		}
	}

	/**
	 * Public post types included in the sitemap.
	 */
	public static function post_types() {
		$exclude = array_merge( (array) Options::get( 'sitemap.exclude_types' ), (array) Options::get( 'robots.noindex_post_types' ) );
		$types   = array();
		foreach ( get_post_types( array( 'public' => true ), 'names' ) as $pt ) {
			if ( ! in_array( $pt, $exclude, true ) ) {
				$types[] = $pt;
			}
		}
		return apply_filters( 'ars_sitemap_post_types', $types );
	}

	public static function taxonomies() {
		$exclude = array_merge( (array) Options::get( 'sitemap.exclude_taxes' ), (array) Options::get( 'robots.noindex_taxonomies' ) );
		$taxes   = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $tax ) {
			if ( ! in_array( $tax, $exclude, true ) ) {
				$taxes[] = $tax;
			}
		}
		return apply_filters( 'ars_sitemap_taxonomies', $taxes );
	}

	private static function per_page() {
		return max( 100, min( 2000, (int) Options::get( 'sitemap.per_page' ) ) );
	}

	private static function file_url( $name, $page ) {
		return home_url( '/' . $name . '-sitemap' . ( $page > 1 ? $page : '' ) . '.xml' );
	}

	/**
	 * @param array $route Router route.
	 * @return bool Handled.
	 */
	public static function serve( array $route ) {
		if ( ! self::active() ) {
			return false;
		}
		$headers = array( 'X-Robots-Tag' => 'noindex, follow' );
		$type    = 'text/xml; charset=UTF-8';
		if ( 'sitemap_xsl' === $route['type'] ) {
			Router::send( SitemapRenderer::xsl(), 'text/xsl; charset=UTF-8', 200, $headers, false );
			return true;
		}
		$xsl = home_url( '/ars-sitemap.xsl' );
		$ver = \HJL\AnswerReadySEO\Core\Options::cache_ver();
		$key = 'ars_sm_' . md5( wp_json_encode( $route ) . '|' . $ver );
		$xml = get_transient( $key );
		if ( false === $xml ) {
			$xml = 'sitemap_index' === $route['type'] ? self::build_index( $xsl ) : self::build_one( $route['name'], (int) $route['page'], $xsl );
			if ( null !== $xml ) {
				set_transient( $key, $xml, DAY_IN_SECONDS );
			}
		}
		if ( null === $xml ) {
			return false; // Falls through to the normal 404.
		}
		Router::send( $xml, $type, 200, $headers );
		return true;
	}

	public static function build_index( $xsl ) {
		global $wpdb;
		$per     = self::per_page();
		$entries = array();

		foreach ( self::post_types() as $pt ) {
			$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->prepare( "SELECT COUNT(*) AS c, MAX(post_modified_gmt) AS m FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' AND post_password = ''", $pt ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);
			$count = $row ? (int) $row->c : 0;
			if ( 'page' === $pt && 'posts' === get_option( 'show_on_front' ) ) {
				++$count;
			}
			if ( $count < 1 ) {
				continue;
			}
			$pages = (int) ceil( $count / $per );
			for ( $i = 1; $i <= $pages; $i++ ) {
				$entries[] = array( 'loc' => self::file_url( $pt, $i ), 'lastmod' => SitemapRenderer::lastmod( $row ? $row->m : '' ) );
			}
		}
		foreach ( self::taxonomies() as $tax ) {
			$count = (int) wp_count_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) );
			if ( $count < 1 ) {
				continue;
			}
			$pages = (int) ceil( $count / $per );
			for ( $i = 1; $i <= $pages; $i++ ) {
				$entries[] = array( 'loc' => self::file_url( $tax, $i ), 'lastmod' => '' );
			}
		}
		if ( ! Options::get( 'robots.noindex_author' ) ) {
			$authors = count_users();
			if ( ! empty( $authors['total_users'] ) ) {
				$entries[] = array( 'loc' => self::file_url( 'author', 1 ), 'lastmod' => '' );
			}
		}
		return SitemapRenderer::index( $entries, $xsl );
	}

	/**
	 * @return string|null XML or null when the name is unknown.
	 */
	public static function build_one( $name, $page, $xsl ) {
		$per = self::per_page();
		if ( in_array( $name, self::post_types(), true ) ) {
			return SitemapRenderer::urlset( self::post_urls( $name, $page, $per ), $xsl );
		}
		if ( in_array( $name, self::taxonomies(), true ) ) {
			return SitemapRenderer::urlset( self::term_urls( $name, $page, $per ), $xsl );
		}
		if ( 'author' === $name && ! Options::get( 'robots.noindex_author' ) ) {
			return SitemapRenderer::urlset( self::author_urls( $page, $per ), $xsl );
		}
		return null;
	}

	private static function post_urls( $pt, $page, $per ) {
		$urls   = array();
		$offset = ( $page - 1 ) * $per;
		if ( 'page' === $pt && 'posts' === get_option( 'show_on_front' ) ) {
			if ( 1 === $page ) {
				$urls[] = array( 'loc' => home_url( '/' ), 'lastmod' => '' );
				--$per;
			} else {
				--$offset;
			}
		}
		$q = new \WP_Query(
			array(
				'post_type'              => $pt,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => max( 1, $per ),
				'offset'                 => max( 0, $offset ),
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'ignore_sticky_posts'    => true,
				'suppress_filters'       => true,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array( 'key' => '_ars_noindex', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_ars_noindex', 'value' => '1', 'compare' => '!=' ),
				),
			)
		);
		$images = (bool) Options::get( 'sitemap.images' );
		$front  = (int) get_option( 'page_on_front' );
		foreach ( $q->posts as $p ) {
			$loc = (int) $p->ID === $front && 'page' === get_option( 'show_on_front' ) ? home_url( '/' ) : get_permalink( $p );
			if ( ! $loc ) {
				continue;
			}
			$urls[] = array(
				'loc'     => $loc,
				'lastmod' => SitemapRenderer::lastmod( $p->post_modified_gmt ),
				'images'  => $images ? self::post_images( $p ) : array(),
			);
		}
		return apply_filters( 'ars_sitemap_urls', $urls, $pt, $page );
	}

	public static function post_images( $p ) {
		$out = array();
		$id  = (int) get_post_thumbnail_id( $p );
		if ( $id ) {
			$u = wp_get_attachment_url( $id );
			if ( $u ) {
				$out[] = $u;
			}
		}
		if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $p->post_content, $m ) ) {
			$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
			foreach ( $m[1] as $src ) {
				$h = (string) wp_parse_url( $src, PHP_URL_HOST );
				if ( '' === $h || $h === $host ) {
					$out[] = 0 === strpos( $src, '//' ) ? 'https:' . $src : ( 0 === strpos( $src, '/' ) ? home_url( $src ) : $src );
				}
			}
		}
		return array_slice( array_values( array_unique( $out ) ), 0, 10 );
	}

	private static function term_urls( $tax, $page, $per ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => true,
				'number'     => $per,
				'offset'     => ( $page - 1 ) * $per,
				'orderby'    => 'term_id',
			)
		);
		$urls = array();
		if ( is_wp_error( $terms ) ) {
			return $urls;
		}
		foreach ( $terms as $t ) {
			if ( '1' === (string) get_term_meta( $t->term_id, '_ars_noindex', true ) ) {
				continue;
			}
			$link = get_term_link( $t );
			if ( ! is_wp_error( $link ) ) {
				$urls[] = array( 'loc' => $link, 'lastmod' => '' );
			}
		}
		return $urls;
	}

	private static function author_urls( $page, $per ) {
		$users = get_users(
			array(
				'has_published_posts' => true,
				'number'              => $per,
				'paged'               => $page,
				'fields'              => array( 'ID' ),
				'orderby'             => 'ID',
			)
		);
		$urls = array();
		foreach ( $users as $u ) {
			$urls[] = array( 'loc' => get_author_posts_url( $u->ID ), 'lastmod' => '' );
		}
		return $urls;
	}
}
