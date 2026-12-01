<?php
namespace HJL\AnswerReadySEO\Aeo;

use HJL\AnswerReadySEO\Analysis\Document;
use HJL\AnswerReadySEO\Analysis\Language;
use HJL\AnswerReadySEO\Analysis\Text;
use HJL\AnswerReadySEO\Analysis\Tokenizer;

defined( 'ABSPATH' ) || exit;

/**
 * Per-post question bank: templates, coverage computation (PURE).
 */
class QuestionBank {

	/**
	 * Question templates for a profile.
	 *
	 * @param string $profile  location|menu_item|article...
	 * @param string $lang     en|vi
	 * @param string $brand    Brand name.
	 * @param string $location Location label (e.g. "Saigon Centre").
	 * @return string[]
	 */
	public static function templates( $profile, $lang, $brand = '', $location = '' ) {
		$lex  = Language::lexicon();
		$lang = 'vi' === $lang ? 'vi' : 'en';
		$tpl  = isset( $lex['question_templates'][ $profile ][ $lang ] ) ? $lex['question_templates'][ $profile ][ $lang ] : array();
		$out  = array();
		foreach ( $tpl as $q ) {
			$q     = str_replace( array( '{brand}', '{location}' ), array( $brand, $location ), $q );
			$out[] = trim( preg_replace( '/\s+/u', ' ', $q ) );
		}
		return $out;
	}

	/**
	 * Which questions does the document answer?
	 * A question is answered when a heading matches with >= 70% token overlap, or one heading
	 * section contains >= 60% of the question's content tokens.
	 *
	 * @param Document $doc       Parsed document.
	 * @param string[] $questions Questions.
	 * @param string   $lang      en|vi.
	 * @return array{answered:string[],unanswered:string[],ratio:float}
	 */
	public static function coverage( Document $doc, array $questions, $lang ) {
		$stop       = Language::stopwords( $lang );
		$answered   = array();
		$unanswered = array();
		$head_tokens = array();
		foreach ( $doc->headings as $i => $h ) {
			$head_tokens[ $i ] = Tokenizer::content_tokens( $h['text'], $stop );
		}
		$questions = array_values( array_filter( array_map( 'trim', $questions ) ) );
		foreach ( $questions as $q ) {
			$qt = array_values( array_unique( Tokenizer::content_tokens( $q, $stop ) ) );
			if ( ! $qt ) {
				$unanswered[] = $q;
				continue;
			}
			$ok = false;
			foreach ( $doc->headings as $i => $h ) {
				$ht = $head_tokens[ $i ];
				if ( $ht && count( array_intersect( $qt, $ht ) ) / count( $qt ) >= 0.7 ) {
					$ok = true;
					break;
				}
			}
			if ( ! $ok ) {
				foreach ( $doc->headings as $i => $h ) {
					$st = array_unique( Tokenizer::content_tokens( $h['text'] . ' ' . $doc->section_text( $i ), $stop ) );
					if ( $st && count( array_intersect( $qt, $st ) ) / count( $qt ) >= 0.6 ) {
						$ok = true;
						break;
					}
				}
			}
			if ( $ok ) {
				$answered[] = $q;
			} else {
				$unanswered[] = $q;
			}
		}
		$total = count( $answered ) + count( $unanswered );
		return array(
			'answered'   => $answered,
			'unanswered' => $unanswered,
			'ratio'      => $total ? count( $answered ) / $total : 0.0,
		);
	}
}
