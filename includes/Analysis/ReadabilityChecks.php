<?php
namespace HJL\AnswerReadySEO\Analysis;

defined( 'ABSPATH' ) || exit;

/**
 * Readability checks (pure). Vietnamese uses syllable thresholds; Flesch and passive voice are English only.
 */
class ReadabilityChecks {

	public static function run( Document $doc, array $in, array $c ) {
		$r     = array();
		$vi    = $c['is_vi'];
		$prose = $doc->prose();
		$text  = implode( ' ', $prose );
		$sents = array();
		foreach ( $prose as $p ) {
			foreach ( Tokenizer::sentences( $p ) as $s ) {
				$sents[] = $s;
			}
		}
		$n_sent = count( $sents );
		if ( $n_sent < 3 ) {
			$r[] = new CheckResult( 'read.enough', 'readability', 'na', 1, 'B', __( 'Readability', 'lz-seo-neo' ), __( 'Not enough text to assess readability.', 'lz-seo-neo' ) );
			return $r;
		}
		$sent_max = $vi ? 35 : 20;
		$para_max = $vi ? 220 : 150;
		$sect_max = $vi ? 450 : 300;

		// Sentence length.
		$long = 0;
		foreach ( $sents as $s ) {
			if ( Tokenizer::count( $s ) > $sent_max ) {
				++$long;
			}
		}
		$pct = $long / $n_sent * 100;
		$r[] = new CheckResult(
			'read.sentence_length', 'readability', $pct <= 25 ? 'good' : ( $pct <= 35 ? 'ok' : 'bad' ), 2, 'B', __( 'Sentence length', 'lz-seo-neo' ),
			sprintf( /* translators: 1: percent, 2: limit, 3: unit */ __( '%1$d%% of sentences are longer than %2$d %3$s. Keep it at 25%% or less.', 'lz-seo-neo' ), round( $pct ), $sent_max, $vi ? __( 'syllables', 'lz-seo-neo' ) : __( 'words', 'lz-seo-neo' ) ),
			array( 'long' => $long, 'total' => $n_sent )
		);

		// Paragraph length.
		$longp = 0;
		foreach ( $doc->paragraphs() as $p ) {
			if ( Tokenizer::count( $p ) > $para_max ) {
				++$longp;
			}
		}
		$r[] = new CheckResult( 'read.paragraph_length', 'readability', 0 === $longp ? 'good' : ( 1 === $longp ? 'ok' : 'bad' ), 2, 'B', __( 'Paragraph length', 'lz-seo-neo' ), 0 === $longp ? __( 'No paragraph is too long.', 'lz-seo-neo' ) : sprintf( /* translators: %d */ __( '%d paragraph(s) are very long. Split them where the topic shifts.', 'lz-seo-neo' ), $longp ) );

		// Subheading distribution.
		$run     = 0;
		$maxrun  = 0;
		foreach ( $doc->blocks as $b ) {
			if ( 'h' === $b['type'] ) {
				$run = 0;
			} else {
				$run   += Tokenizer::count( $b['text'] );
				$maxrun = max( $maxrun, $run );
			}
		}
		$r[] = new CheckResult( 'read.subheading_dist', 'readability', $maxrun <= $sect_max ? 'good' : ( $maxrun <= $sect_max * 1.5 ? 'ok' : 'bad' ), 2, 'B', __( 'Subheading distribution', 'lz-seo-neo' ), $maxrun <= $sect_max ? __( 'Subheadings break up the text well.', 'lz-seo-neo' ) : __( 'A long stretch of text has no subheading. Add headings to help readers and answer engines find sections.', 'lz-seo-neo' ) );

		// Transitions.
		$lex   = Language::lexicon();
		$list  = $lex['transitions'][ $vi ? 'vi' : 'en' ];
		$with  = 0;
		foreach ( $sents as $s ) {
			$ls = Text::norm( $s );
			foreach ( $list as $t ) {
				if ( preg_match( '/(?<![\p{L}])' . preg_quote( Text::norm( $t ), '/' ) . '(?![\p{L}])/u', $ls ) ) {
					++$with;
					break;
				}
			}
		}
		$tp  = $with / $n_sent * 100;
		$r[] = new CheckResult( 'read.transitions', 'readability', $tp >= 20 ? 'good' : ( $tp >= 10 ? 'ok' : 'bad' ), 1, 'B', __( 'Transition words', 'lz-seo-neo' ), sprintf( /* translators: %d: percent */ __( '%d%% of sentences use a transition word (aim for 20%% or more).', 'lz-seo-neo' ), round( $tp ) ) );

		// Consecutive sentence starts.
		$maxc = 1;
		$cur  = 1;
		$prev = '';
		foreach ( $sents as $s ) {
			$t     = Tokenizer::tokens( $s );
			$first = $t ? $t[0] : '';
			if ( '' !== $first && $first === $prev ) {
				++$cur;
			} else {
				$cur = 1;
			}
			$maxc = max( $maxc, $cur );
			$prev = $first;
		}
		$r[] = new CheckResult( 'read.consecutive', 'readability', $maxc < 3 ? 'good' : ( 3 === $maxc ? 'ok' : 'bad' ), 1, 'B', __( 'Consecutive sentences', 'lz-seo-neo' ), $maxc < 3 ? __( 'Sentence openings vary.', 'lz-seo-neo' ) : sprintf( /* translators: %d */ __( '%d sentences in a row start with the same word.', 'lz-seo-neo' ), $maxc ) );

		// English-only checks.
		if ( $vi ) {
			$r[] = new CheckResult( 'read.passive', 'readability', 'na', 1, 'B', __( 'Passive voice', 'lz-seo-neo' ), __( 'Not applicable to Vietnamese.', 'lz-seo-neo' ) );
			$r[] = new CheckResult( 'read.flesch', 'readability', 'na', 1, 'B', __( 'Flesch reading ease', 'lz-seo-neo' ), __( 'Not applicable to Vietnamese.', 'lz-seo-neo' ) );
		} else {
			$irr     = implode( '|', array_map( 'preg_quote', $lex['irregular_participles'] ) );
			$passive = 0;
			foreach ( $sents as $s ) {
				if ( preg_match( '/\b(?:is|are|was|were|be|been|being)\s+(?:\w+ed|' . $irr . ')\b/i', $s ) ) {
					++$passive;
				}
			}
			$pp  = $passive / $n_sent * 100;
			$r[] = new CheckResult( 'read.passive', 'readability', $pp <= 10 ? 'good' : ( $pp <= 20 ? 'ok' : 'bad' ), 1, 'B', __( 'Passive voice', 'lz-seo-neo' ), sprintf( /* translators: %d: percent */ __( '%d%% of sentences use passive voice (aim for 10%% or less).', 'lz-seo-neo' ), round( $pp ) ) );

			$fre = self::flesch( $text, $n_sent );
			$r[] = new CheckResult( 'read.flesch', 'readability', $fre >= 60 ? 'good' : ( $fre >= 50 ? 'ok' : 'bad' ), 1, 'B', __( 'Flesch reading ease', 'lz-seo-neo' ), sprintf( /* translators: %d: score */ __( 'Flesch reading ease score: %d (60 or more is easy to read).', 'lz-seo-neo' ), round( $fre ) ), array( 'score' => round( $fre, 1 ) ) );
		}
		return $r;
	}

	/**
	 * Flesch Reading Ease with a vowel-group syllable heuristic (English).
	 */
	public static function flesch( $text, $sentences ) {
		$words = Tokenizer::tokens( $text );
		$w     = count( $words );
		if ( 0 === $w || $sentences < 1 ) {
			return 0.0;
		}
		$syll = 0;
		foreach ( $words as $word ) {
			$syll += self::syllables( $word );
		}
		return 206.835 - 1.015 * ( $w / $sentences ) - 84.6 * ( $syll / $w );
	}

	public static function syllables( $word ) {
		$word = strtolower( preg_replace( '/[^a-z]/i', '', $word ) );
		if ( '' === $word ) {
			return 1;
		}
		if ( strlen( $word ) <= 3 ) {
			return 1;
		}
		$word = preg_replace( '/(?:[^laeiouy]es|ed|[^laeiouy]e)$/', '', $word );
		$word = preg_replace( '/^y/', '', $word );
		preg_match_all( '/[aeiouy]{1,2}/', $word, $m );
		return max( 1, count( $m[0] ) );
	}
}
