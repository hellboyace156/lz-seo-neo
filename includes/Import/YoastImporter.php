<?php
namespace HJL\AnswerReadySEO\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Yoast SEO field mapping. map_* methods are PURE (testable without WordPress).
 */
class YoastImporter {

	const POST_KEYS = array(
		'_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw', '_yoast_wpseo_canonical',
		'_yoast_wpseo_meta-robots-noindex', '_yoast_wpseo_meta-robots-nofollow', '_yoast_wpseo_opengraph-title',
		'_yoast_wpseo_opengraph-description', '_yoast_wpseo_opengraph-image', '_yoast_wpseo_twitter-title',
		'_yoast_wpseo_twitter-description', '_yoast_wpseo_bctitle', '_yoast_wpseo_is_cornerstone',
	);

	/**
	 * @param array $m meta_key => string value.
	 * @return array ARS fields (+ og_image_url).
	 */
	public static function map_post( array $m ) {
		$g   = static function ( $k ) use ( $m ) {
			return isset( $m[ $k ] ) ? trim( (string) $m[ $k ] ) : '';
		};
		$out = array();
		$map = array(
			'title'     => '_yoast_wpseo_title',
			'desc'      => '_yoast_wpseo_metadesc',
			'focus_kw'  => '_yoast_wpseo_focuskw',
			'canonical' => '_yoast_wpseo_canonical',
			'og_title'  => '_yoast_wpseo_opengraph-title',
			'og_desc'   => '_yoast_wpseo_opengraph-description',
			'tw_title'  => '_yoast_wpseo_twitter-title',
			'tw_desc'   => '_yoast_wpseo_twitter-description',
			'bc_title'  => '_yoast_wpseo_bctitle',
		);
		foreach ( $map as $to => $from ) {
			if ( '' !== $g( $from ) ) {
				$out[ $to ] = $g( $from );
			}
		}
		if ( '1' === $g( '_yoast_wpseo_meta-robots-noindex' ) ) {
			$out['noindex'] = 1;
		}
		if ( '1' === $g( '_yoast_wpseo_meta-robots-nofollow' ) ) {
			$out['nofollow'] = 1;
		}
		if ( '1' === $g( '_yoast_wpseo_is_cornerstone' ) ) {
			$out['cornerstone'] = 1;
		}
		if ( '' !== $g( '_yoast_wpseo_opengraph-image' ) ) {
			$out['og_image_url'] = $g( '_yoast_wpseo_opengraph-image' );
		}
		return $out;
	}

	/**
	 * @param array $t One entry of the wpseo_taxonomy_meta option.
	 * @return array Term meta (ars key => value).
	 */
	public static function map_term( array $t ) {
		$out = array();
		$map = array(
			'wpseo_title'     => '_ars_title',
			'wpseo_desc'      => '_ars_desc',
			'wpseo_canonical' => '_ars_canonical',
		);
		foreach ( $map as $from => $to ) {
			if ( ! empty( $t[ $from ] ) ) {
				$out[ $to ] = trim( (string) $t[ $from ] );
			}
		}
		if ( isset( $t['wpseo_noindex'] ) && 'noindex' === $t['wpseo_noindex'] ) {
			$out['_ars_noindex'] = '1';
		}
		return $out;
	}

	/**
	 * @param array $r Premium redirect row: origin, url, type, format.
	 * @return array|null [ source, target, status, match_type ]
	 */
	public static function map_redirect( array $r ) {
		$origin = isset( $r['origin'] ) ? trim( (string) $r['origin'] ) : '';
		$url    = isset( $r['url'] ) ? trim( (string) $r['url'] ) : '';
		$type   = isset( $r['type'] ) ? (int) $r['type'] : 301;
		if ( '' === $origin ) {
			return null;
		}
		$fmt = isset( $r['format'] ) && 'regex' === $r['format'] ? 'regex' : 'exact';
		if ( ! in_array( $type, array( 301, 302, 307, 410, 451 ), true ) ) {
			$type = 301;
		}
		if ( '' === $url && ! in_array( $type, array( 410, 451 ), true ) ) {
			return null;
		}
		return array( 'source' => $origin, 'target' => $url, 'status' => $type, 'match_type' => $fmt );
	}
}
