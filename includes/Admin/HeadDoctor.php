<?php
namespace HJL\AnswerReadySEO\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Head Doctor: fetches front-end pages and reports duplicate or missing SEO tags
 * (typical when a theme or another plugin prints its own title, description, canonical or schema).
 */
class HeadDoctor {

	/**
	 * PURE: analyse the HTML of one page.
	 *
	 * @param string $html Page HTML.
	 * @return array{counts:array,issues:array,ours:bool,generators:array,types:array,title:string}
	 */
	public static function analyze( $html ) {
		$head = $html;
		if ( preg_match( '/<head[^>]*>(.*?)<\/head>/is', $html, $m ) ) {
			$head = $m[1];
		}
		$c = array(
			'title'       => preg_match_all( '/<title[^>]*>(.*?)<\/title>/is', $head, $titles ),
			'description' => preg_match_all( '/<meta[^>]+name=["\']description["\'][^>]*>/i', $head ),
			'canonical'   => preg_match_all( '/<link[^>]+rel=["\']canonical["\'][^>]*>/i', $head ),
			'robots'      => preg_match_all( '/<meta[^>]+name=["\']robots["\'][^>]*>/i', $head, $robots ),
			'og_title'    => preg_match_all( '/<meta[^>]+property=["\']og:title["\'][^>]*>/i', $head ),
			'og_image'    => preg_match_all( '/<meta[^>]+property=["\']og:image["\'][^>]*>/i', $head ),
			'jsonld'      => 0,
		);
		$ours = false !== stripos( $head, '<!-- Lz SEO Neo' );

		$gens = array();
		foreach ( array(
			'yoast-schema-graph' => 'Yoast SEO',
			'rank-math-schema'   => 'Rank Math',
			'aioseo-schema'      => 'All in One SEO',
			'ars-schema-graph'   => 'Lz SEO Neo',
			'slim-seo-schema'    => 'Slim SEO',
			'seopress'           => 'SEOPress',
		) as $needle => $label ) {
			if ( false !== stripos( $head, $needle ) ) {
				$gens[ $label ] = true;
			}
		}

		$types = array();
		$other_blocks = 0;
		if ( preg_match_all( '/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $blocks ) ) {
			$c['jsonld'] = count( $blocks[1] );
			foreach ( $blocks[1] as $raw ) {
				$data = json_decode( trim( $raw ), true );
				if ( ! is_array( $data ) ) {
					continue;
				}
				$nodes = isset( $data['@graph'] ) && is_array( $data['@graph'] ) ? $data['@graph'] : array( $data );
				foreach ( $nodes as $n ) {
					if ( isset( $n['@type'] ) ) {
						foreach ( (array) $n['@type'] as $t ) {
							$types[ $t ] = isset( $types[ $t ] ) ? $types[ $t ] + 1 : 1;
						}
					}
				}
			}
		}

		$issues = array();
		$add    = static function ( $level, $code, $msg ) use ( &$issues ) {
			$issues[] = array( 'level' => $level, 'code' => $code, 'message' => $msg );
		};
		if ( 0 === $c['title'] ) {
			$add( 'error', 'title_missing', __( 'No <title> tag found. The theme may not support title-tag; enable "Theme title fix" in Settings.', 'lz-seo-neo' ) );
		} elseif ( $c['title'] > 1 ) {
			$add( 'error', 'title_duplicate', sprintf( /* translators: %d: count */ __( '%d <title> tags found. The theme (header.php) or another plugin prints its own title; remove the hard-coded <title> from the theme.', 'lz-seo-neo' ), $c['title'] ) );
		}
		if ( 0 === $c['description'] ) {
			$add( 'warning', 'description_missing', __( 'No meta description found on this page.', 'lz-seo-neo' ) );
		} elseif ( $c['description'] > 1 ) {
			$add( 'error', 'description_duplicate', sprintf( /* translators: %d: count */ __( '%d meta descriptions found. Search engines may use the wrong one; find which theme option or plugin adds the extra tag.', 'lz-seo-neo' ), $c['description'] ) );
		}
		if ( 0 === $c['canonical'] ) {
			$add( 'warning', 'canonical_missing', __( 'No canonical link found.', 'lz-seo-neo' ) );
		} elseif ( $c['canonical'] > 1 ) {
			$add( 'error', 'canonical_duplicate', sprintf( /* translators: %d: count */ __( '%d canonical links found. Conflicting canonicals can make Google ignore them.', 'lz-seo-neo' ), $c['canonical'] ) );
		}
		if ( $c['og_title'] > 1 ) {
			$add( 'warning', 'og_duplicate', __( 'Open Graph tags are printed more than once (theme or another SEO/social plugin).', 'lz-seo-neo' ) );
		}
		if ( ! empty( $robots[0] ) && preg_match( '/noindex/i', implode( ' ', $robots[0] ) ) ) {
			$add( 'warning', 'noindex', __( 'This page is set to noindex. That is expected only for private or utility pages.', 'lz-seo-neo' ) );
		}
		if ( count( $gens ) > 1 ) {
			$add( 'warning', 'schema_multi', sprintf( /* translators: %s: list of plugins */ __( 'Structured data from several sources: %s. Duplicate Organization or WebSite nodes can confuse parsers.', 'lz-seo-neo' ), implode( ', ', array_keys( $gens ) ) ) );
		}
		foreach ( array( 'WebSite', 'Organization' ) as $t ) {
			if ( isset( $types[ $t ] ) && $types[ $t ] > 1 ) {
				$add( 'warning', 'schema_dup_' . strtolower( $t ), sprintf( /* translators: 1: type, 2: count */ __( 'The %1$s schema type appears %2$d times on this page.', 'lz-seo-neo' ), $t, $types[ $t ] ) );
			}
		}
		if ( ! $ours ) {
			$add( 'info', 'ours_missing', __( 'Lz SEO Neo output was not found in the head. This is normal when compatibility mode defers to another SEO plugin, when the page is cached, or when the theme does not call wp_head().', 'lz-seo-neo' ) );
		}

		return array(
			'counts'     => $c,
			'issues'     => $issues,
			'ours'       => $ours,
			'generators' => array_keys( $gens ),
			'types'      => $types,
			'title'      => ! empty( $titles[1][0] ) ? trim( html_entity_decode( wp_strip_all_tags( $titles[1][0] ) ) ) : '',
		);
	}

	/**
	 * Sample URLs: home, a page, a post and a location (when they exist).
	 */
	public static function sample_urls() {
		$urls = array( 'Home' => home_url( '/' ) );
		foreach ( array( 'page' => 'Page', 'post' => 'Post', 'ars_location' => 'Location', 'product' => 'Product' ) as $pt => $label ) {
			if ( ! post_type_exists( $pt ) ) {
				continue;
			}
			$ids = get_posts( array( 'post_type' => $pt, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC', 'has_password' => false ) );
			if ( $ids && (int) get_option( 'page_on_front' ) !== (int) $ids[0] ) {
				$urls[ $label ] = get_permalink( $ids[0] );
			}
		}
		return $urls;
	}

	/**
	 * Fetch and analyse the sample URLs.
	 *
	 * @return array[] label => report or error.
	 */
	public static function run() {
		$out = array();
		foreach ( self::sample_urls() as $label => $url ) {
			$res = wp_remote_get(
				add_query_arg( 'ars_doctor', time(), $url ),
				array(
					'timeout'    => 10,
					'user-agent' => 'LzSEONeo-HeadDoctor/' . ARS_VERSION,
					'sslverify'  => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
				)
			);
			if ( is_wp_error( $res ) ) {
				$out[ $label ] = array( 'url' => $url, 'error' => $res->get_error_message() );
				continue;
			}
			$code = (int) wp_remote_retrieve_response_code( $res );
			if ( 200 !== $code ) {
				$out[ $label ] = array( 'url' => $url, 'error' => sprintf( /* translators: %d: HTTP status */ __( 'HTTP status %d (a login wall, maintenance mode or firewall may be blocking the check).', 'lz-seo-neo' ), $code ) );
				continue;
			}
			$report        = self::analyze( (string) wp_remote_retrieve_body( $res ) );
			$report['url'] = $url;
			$out[ $label ] = $report;
		}
		return $out;
	}
}
