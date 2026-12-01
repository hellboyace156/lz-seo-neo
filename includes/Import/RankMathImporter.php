<?php
namespace HJL\AnswerReadySEO\Import;

use HJL\AnswerReadySEO\Core\Replacements;

defined( 'ABSPATH' ) || exit;

/**
 * Rank Math field mapping. map_* methods are PURE.
 */
class RankMathImporter {

	const POST_KEYS = array(
		'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword', 'rank_math_canonical_url',
		'rank_math_robots', 'rank_math_facebook_title', 'rank_math_facebook_description', 'rank_math_facebook_image_id',
		'rank_math_twitter_title', 'rank_math_twitter_description', 'rank_math_pillar_content', 'rank_math_breadcrumb_title',
	);

	public static function map_post( array $m ) {
		$g   = static function ( $k ) use ( $m ) {
			return isset( $m[ $k ] ) && ! is_array( $m[ $k ] ) ? trim( (string) $m[ $k ] ) : '';
		};
		$out = array();
		$map = array(
			'title'     => 'rank_math_title',
			'desc'      => 'rank_math_description',
			'canonical' => 'rank_math_canonical_url',
			'og_title'  => 'rank_math_facebook_title',
			'og_desc'   => 'rank_math_facebook_description',
			'tw_title'  => 'rank_math_twitter_title',
			'tw_desc'   => 'rank_math_twitter_description',
			'bc_title'  => 'rank_math_breadcrumb_title',
		);
		foreach ( $map as $to => $from ) {
			if ( '' !== $g( $from ) ) {
				$out[ $to ] = in_array( $to, array( 'title', 'desc', 'og_title', 'og_desc', 'tw_title', 'tw_desc' ), true ) ? Replacements::from_rankmath( $g( $from ) ) : $g( $from );
			}
		}
		if ( '' !== $g( 'rank_math_focus_keyword' ) ) {
			$parts           = explode( ',', $g( 'rank_math_focus_keyword' ) );
			$out['focus_kw'] = trim( $parts[0] );
		}
		$robots = isset( $m['rank_math_robots'] ) ? $m['rank_math_robots'] : array();
		if ( is_string( $robots ) ) {
			$un     = @unserialize( $robots ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.DiscouragedPHPFunctions -- legacy serialized meta, read only.
			$robots = is_array( $un ) ? $un : array();
		}
		if ( in_array( 'noindex', (array) $robots, true ) ) {
			$out['noindex'] = 1;
		}
		if ( in_array( 'nofollow', (array) $robots, true ) ) {
			$out['nofollow'] = 1;
		}
		if ( 'on' === $g( 'rank_math_pillar_content' ) ) {
			$out['cornerstone'] = 1;
		}
		if ( (int) $g( 'rank_math_facebook_image_id' ) > 0 ) {
			$out['og_image_id'] = (int) $g( 'rank_math_facebook_image_id' );
		}
		return $out;
	}

	/**
	 * @param array $row rank_math_redirections row: sources (serialized or array), url_to, header_code, status.
	 * @return array[] List of [ source, target, status, match_type ].
	 */
	public static function map_redirect( array $row ) {
		if ( isset( $row['status'] ) && 'active' !== $row['status'] ) {
			return array();
		}
		$sources = isset( $row['sources'] ) ? $row['sources'] : array();
		if ( is_string( $sources ) ) {
			$un      = @unserialize( $sources ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.DiscouragedPHPFunctions -- legacy serialized data, read only.
			$sources = is_array( $un ) ? $un : array();
		}
		$code = isset( $row['header_code'] ) ? (int) $row['header_code'] : 301;
		if ( ! in_array( $code, array( 301, 302, 307, 410, 451 ), true ) ) {
			$code = 301;
		}
		$to  = isset( $row['url_to'] ) ? trim( (string) $row['url_to'] ) : '';
		$out = array();
		foreach ( $sources as $s ) {
			$pattern = isset( $s['pattern'] ) ? trim( (string) $s['pattern'] ) : '';
			$cmp     = isset( $s['comparison'] ) ? (string) $s['comparison'] : 'exact';
			if ( '' === $pattern || ( '' === $to && ! in_array( $code, array( 410, 451 ), true ) ) ) {
				continue;
			}
			$type = array( 'exact' => 'exact', 'start' => 'prefix', 'regex' => 'regex' );
			if ( ! isset( $type[ $cmp ] ) ) {
				continue; // "contains" / "end" have no safe equivalent.
			}
			$out[] = array( 'source' => $pattern, 'target' => $to, 'status' => $code, 'match_type' => $type[ $cmp ] );
		}
		return $out;
	}
}
