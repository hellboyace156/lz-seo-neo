<?php
namespace HJL\AnswerReadySEO\Analysis;

defined( 'ABSPATH' ) || exit;

/**
 * Orchestrates SEO + readability + AEO checks and computes the three scores.
 */
class Analyzer {

	/** Minimum text length per profile: [EN words, VI syllables]. */
	const MIN_LENGTH = array(
		'article'   => array( 300, 450 ),
		'page'      => array( 250, 375 ),
		'location'  => array( 150, 225 ),
		'menu_item' => array( 25, 40 ),
		'home'      => array( 200, 300 ),
		'service'   => array( 300, 450 ),
		'product'   => array( 80, 120 ),
	);

	/**
	 * @param array $in Input. Keys: html, host, title, seo_title, desc, slug, focus_kw, lang, profile,
	 *                  brand, location, questions, noindex, nosnippet, og_image, kw_used_elsewhere,
	 *                  modified_ts, now_ts, schema_types, ai_search_blocked, llms_listed, md_available, title_px.
	 * @return array{results:array,scores:array,lang:string,profile:string,tokens:int}
	 */
	public static function run( array $in ) {
		$html = isset( $in['html'] ) ? (string) $in['html'] : '';
		$doc  = Document::from_html( $html, isset( $in['host'] ) ? (string) $in['host'] : '' );

		$setting = isset( $in['lang'] ) ? $in['lang'] : 'auto';
		$lang    = Language::resolve( $setting, $doc->text . ' ' . ( isset( $in['title'] ) ? $in['title'] : '' ) );
		$profile = isset( $in['profile'] ) && isset( self::MIN_LENGTH[ $in['profile'] ] ) ? $in['profile'] : 'article';

		$c = array(
			'lang'       => $lang,
			'is_vi'      => 'vi' === $lang,
			'profile'    => $profile,
			'kw'         => isset( $in['focus_kw'] ) ? trim( (string) $in['focus_kw'] ) : '',
			'tokens'     => $doc->token_count(),
			'min_length' => self::MIN_LENGTH[ $profile ][ 'vi' === $lang ? 1 : 0 ],
		);

		$results = array_merge(
			SeoChecks::run( $doc, $in, $c ),
			ReadabilityChecks::run( $doc, $in, $c ),
			AeoChecks::run( $doc, $in, $c )
		);

		return array(
			'results' => array_map(
				static function ( CheckResult $r ) {
					return $r->to_array();
				},
				$results
			),
			'scores'  => self::scores( $results ),
			'lang'    => $lang,
			'profile' => $profile,
			'tokens'  => $c['tokens'],
		);
	}

	/**
	 * Score formula: 100 * sum(w*p) / sum(w) over checks with status != na and w > 0.
	 * p: good = 1, ok = 0.5, bad = 0.
	 *
	 * @param CheckResult[] $results Results.
	 * @return array group => int|null
	 */
	public static function scores( array $results ) {
		$acc = array( 'seo' => array( 0, 0 ), 'readability' => array( 0, 0 ), 'aeo' => array( 0, 0 ) );
		$p   = array( 'good' => 1, 'ok' => 0.5, 'bad' => 0 );
		foreach ( $results as $r ) {
			if ( 'na' === $r->status || $r->weight <= 0 || ! isset( $acc[ $r->group ] ) ) {
				continue;
			}
			$acc[ $r->group ][0] += $r->weight * $p[ $r->status ];
			$acc[ $r->group ][1] += $r->weight;
		}
		$out = array();
		foreach ( $acc as $g => $v ) {
			$out[ $g ] = $v[1] > 0 ? (int) round( 100 * $v[0] / $v[1] ) : null;
		}
		return $out;
	}

	/**
	 * Band for a score.
	 */
	public static function band( $score ) {
		if ( null === $score ) {
			return 'na';
		}
		return $score >= 75 ? 'good' : ( $score >= 50 ? 'ok' : 'bad' );
	}
}
