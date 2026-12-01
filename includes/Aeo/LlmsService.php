<?php
namespace HJL\AnswerReadySEO\Aeo;

use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Core\Router;
use HJL\AnswerReadySEO\Frontend\Meta;
use HJL\AnswerReadySEO\Locations\Locations;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress side of llms.txt / llms-full.txt (format is produced by the pure LlmsTxt class).
 */
class LlmsService {

	const MAX_FULL_BYTES = 400000;

	/**
	 * Router entry. @return bool handled.
	 */
	public static function serve( $full ) {
		if ( ! Options::get( 'aeo.llms_enabled' ) || ( $full && ! Options::get( 'aeo.llms_full' ) ) ) {
			return false;
		}
		Router::send( self::get( $full ), 'text/plain; charset=UTF-8', 200, array( 'X-Robots-Tag' => 'noindex, follow' ) );
		return true;
	}

	public static function get( $full = false ) {
		$key = 'ars_llms_' . ( $full ? 'f' : 's' ) . '_' . Options::cache_ver();
		$out = get_transient( $key );
		if ( false === $out ) {
			$out = $full ? self::build_full() : self::build();
			set_transient( $key, $out, DAY_IN_SECONDS );
		}
		return (string) $out;
	}

	private static function site() {
		$name    = (string) Options::get( 'general.site_name' );
		$summary = (string) Options::get( 'aeo.llms_summary' );
		return array(
			'name'    => '' !== $name ? $name : get_bloginfo( 'name' ),
			'summary' => '' !== $summary ? $summary : get_bloginfo( 'description' ),
			'intro'   => (string) Options::get( 'aeo.llms_intro' ),
		);
	}

	private static function item( $post ) {
		$desc = (string) get_post_meta( $post->ID, '_ars_desc', true );
		$url  = MarkdownEndpoint::url_for_post( $post );
		return array(
			'title' => wp_strip_all_tags( get_the_title( $post ) ),
			'url'   => '' !== $url ? $url : get_permalink( $post ),
			'note'  => '' !== $desc ? $desc : Meta::excerpt( $post, 140 ),
			'post'  => $post,
		);
	}

	private static function usable( $post ) {
		return $post instanceof \WP_Post
			&& 'publish' === $post->post_status
			&& '' === $post->post_password
			&& '1' !== (string) get_post_meta( $post->ID, '_ars_llms', true )
			&& '1' !== (string) get_post_meta( $post->ID, '_ars_noindex', true );
	}

	/**
	 * Section structure shared by short and full output.
	 *
	 * @return array List of [ title, items[] ].
	 */
	public static function sections() {
		$sections = array();
		$seen     = array();
		$take     = function ( array $posts ) use ( &$seen ) {
			$items = array();
			foreach ( $posts as $p ) {
				if ( isset( $seen[ $p->ID ] ) || ! self::usable( $p ) ) {
					continue;
				}
				$seen[ $p->ID ] = true;
				$items[]        = self::item( $p );
			}
			return $items;
		};

		if ( 'manual' === Options::get( 'aeo.llms_mode' ) ) {
			$posts = array();
			foreach ( (array) Options::get( 'aeo.llms_manual' ) as $id ) {
				$posts[] = get_post( (int) $id );
			}
			$sections[] = array( 'title' => 'Key pages', 'items' => $take( array_filter( $posts ) ) );
		} else {
			$locs = array();
			if ( post_type_exists( Locations::CPT ) ) {
				$locs = get_posts( array( 'post_type' => Locations::CPT, 'post_status' => 'publish', 'numberposts' => 50, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
			}
			$key = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 60, 'orderby' => 'menu_order title', 'order' => 'ASC', 'meta_key' => '_ars_cornerstone', 'meta_value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 60, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
			$sections[] = array( 'title' => 'Key pages', 'items' => $take( $key ) );
			$sections[] = array( 'title' => 'Locations', 'items' => $take( $locs ) );
			$sections[] = array( 'title' => 'Pages', 'items' => $take( $pages ) );
			$latest     = max( 0, min( 100, (int) Options::get( 'aeo.llms_latest' ) ) );
			if ( $latest ) {
				$posts      = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => $latest ) );
				$sections[] = array( 'title' => 'Latest posts', 'items' => $take( $posts ) );
			}
		}
		$opt = array();
		foreach ( (array) Options::get( 'aeo.llms_optional' ) as $id ) {
			$opt[] = get_post( (int) $id );
		}
		$sections[] = array( 'title' => 'Optional', 'items' => $take( array_filter( $opt ) ) );
		return apply_filters( 'ars_llms_sections', $sections );
	}

	public static function build() {
		$sections = self::sections();
		foreach ( $sections as &$s ) {
			foreach ( $s['items'] as &$it ) {
				unset( $it['post'] );
			}
			unset( $it );
		}
		unset( $s );
		return LlmsTxt::format( self::site(), $sections );
	}

	public static function build_full() {
		$site = self::site();
		$out  = '# ' . $site['name'] . "\n";
		if ( '' !== $site['summary'] ) {
			$out .= "\n> " . $site['summary'] . "\n";
		}
		foreach ( self::sections() as $s ) {
			foreach ( $s['items'] as $it ) {
				if ( empty( $it['post'] ) ) {
					continue;
				}
				$md = MarkdownEndpoint::markdown_for_post( $it['post'] );
				// Demote headings so the document keeps one H1.
				$md = preg_replace( '/^(#{1,5}) /m', '#$1 ', $md );
				$out .= "\n---\n\n" . $md;
				if ( strlen( $out ) > self::MAX_FULL_BYTES ) {
					$out = substr( $out, 0, self::MAX_FULL_BYTES ) . "\n";
					break 2;
				}
			}
		}
		return $out;
	}
}
