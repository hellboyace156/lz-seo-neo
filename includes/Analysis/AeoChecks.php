<?php
namespace HJL\AnswerReadySEO\Analysis;

use HJL\AnswerReadySEO\Aeo\NapChecker;
use HJL\AnswerReadySEO\Aeo\QuestionBank;

defined( 'ABSPATH' ) || exit;

/**
 * AEO (Answer Engine Optimization) checks. Each check carries an evidence label:
 * G = Google-confirmed, B = best practice, E = experimental (weight 0, not scored).
 */
class AeoChecks {

	public static function run( Document $doc, array $in, array $c ) {
		$r       = array();
		$vi      = $c['is_vi'];
		$profile = $c['profile'];
		$lex     = Language::lexicon();
		$lang    = $vi ? 'vi' : 'en';
		$stop    = Language::stopwords( $lang );
		$total   = $c['tokens'];
		$kw      = $c['kw'];

		// Eligibility.
		$noindex = ! empty( $in['noindex'] );
		$nosnip  = ! empty( $in['nosnippet'] );
		$blocked = isset( $in['ai_search_blocked'] ) ? (array) $in['ai_search_blocked'] : array();
		if ( $noindex || $nosnip ) {
			$st = 'bad';
			$ms = __( 'This page is noindex or nosnippet, so it is not eligible to be shown or quoted in search and AI answers.', 'lz-seo-neo' );
		} elseif ( $blocked ) {
			$st = 'ok';
			$ms = sprintf( /* translators: %s: bot names */ __( 'These AI search crawlers are blocked in robots.txt: %s. Pages they cannot fetch cannot be cited by those engines.', 'lz-seo-neo' ), implode( ', ', $blocked ) );
		} else {
			$st = 'good';
			$ms = __( 'The page is indexable and AI search crawlers are allowed.', 'lz-seo-neo' );
		}
		$r[] = new CheckResult( 'aeo.eligible', 'aeo', $st, 3, 'G', __( 'Eligible for AI answers', 'lz-seo-neo' ), $ms );

		// Answer first.
		$first = '';
		foreach ( $doc->blocks as $b ) {
			if ( 'h' === $b['type'] && $b['level'] >= 2 ) {
				break;
			}
			if ( 'p' === $b['type'] && Tokenizer::count( $b['text'] ) >= 4 ) {
				$first = $b['text'];
				break;
			}
		}
		if ( '' === $first ) {
			$r[] = new CheckResult( 'aeo.answer_first', 'aeo', 'bad', 2, 'B', __( 'Answer first', 'lz-seo-neo' ), __( 'No introductory paragraph before the first subheading. Open with a short, direct answer.', 'lz-seo-neo' ) );
		} else {
			$len     = Tokenizer::count( $first );
			$min     = $vi ? 30 : 20;
			$max     = $vi ? 90 : 60;
			$fluff   = self::is_fluff( $first, $lex, $lang );
			$is_q    = (bool) preg_match( '/\?\s*$/u', $first );
			$topic   = '' !== $kw ? Tokenizer::match_phrase( $first, $kw )[0] : 'none';
			$rel     = 'none' !== $topic;
			if ( ! $rel ) {
				$tt = array_unique( Tokenizer::content_tokens( isset( $in['title'] ) ? $in['title'] : '', $stop ) );
				if ( $tt ) {
					$ft  = array_unique( Tokenizer::content_tokens( $first, $stop ) );
					$rel = count( array_intersect( $tt, $ft ) ) / count( $tt ) >= 0.5;
				}
			}
			if ( $fluff || $is_q ) {
				$st = 'bad';
				$ms = $fluff ? __( 'The opening is filler ("In this article...", "Welcome to..."). State the answer or the key facts in the first sentences.', 'lz-seo-neo' ) : __( 'The opening paragraph ends with a question instead of giving the answer.', 'lz-seo-neo' );
			} elseif ( $rel && $len >= $min && $len <= $max ) {
				$st = 'good';
				$ms = __( 'The page opens with a concise paragraph that addresses the topic.', 'lz-seo-neo' );
			} elseif ( $rel && $len <= $max * 2 ) {
				$st = 'ok';
				$ms = $len < $min ? __( 'The opening paragraph is very short. Add the key facts.', 'lz-seo-neo' ) : __( 'The opening paragraph is answer-like but long. Tighten it to a few sentences.', 'lz-seo-neo' );
			} elseif ( ! $rel && $len >= $min && $len <= $max ) {
				$st = 'ok';
				$ms = __( 'The opening paragraph does not clearly mention the focus topic.', 'lz-seo-neo' );
			} else {
				$st = 'bad';
				$ms = __( 'The opening paragraph does not give a direct, on-topic answer.', 'lz-seo-neo' );
			}
			$r[] = new CheckResult( 'aeo.answer_first', 'aeo', $st, 2, 'B', __( 'Answer first', 'lz-seo-neo' ), $ms, array( 'length' => $len ) );
		}

		// Question headings and direct answers.
		$qh = array();
		foreach ( $doc->headings as $i => $h ) {
			if ( $h['level'] >= 2 && self::is_question( $h['text'], $lex, $vi ) ) {
				$qh[] = $i;
			}
		}
		if ( in_array( $profile, array( 'article', 'page', 'location', 'service' ), true ) ) {
			$r[] = new CheckResult(
				'aeo.question_headings', 'aeo', $qh ? 'good' : 'bad', 2, 'B', __( 'Question headings', 'lz-seo-neo' ),
				$qh ? sprintf( /* translators: %d */ __( '%d subheading(s) are phrased as questions people ask.', 'lz-seo-neo' ), count( $qh ) ) : __( 'No subheading is phrased as a question. Use real customer questions as H2/H3 headings where it fits.', 'lz-seo-neo' )
			);
		}
		if ( $qh ) {
			$good = 0;
			foreach ( $qh as $i ) {
				$h   = $doc->headings[ $i ];
				$nxt = isset( $doc->blocks[ $h['index'] + 1 ] ) ? $doc->blocks[ $h['index'] + 1 ] : null;
				if ( ! $nxt || ! in_array( $nxt['type'], array( 'p', 'li' ), true ) ) {
					continue;
				}
				$sents = Tokenizer::sentences( $nxt['text'] );
				$s1    = $sents ? $sents[0] : '';
				if ( '' === $s1 || Tokenizer::count( $s1 ) > ( $vi ? 45 : 30 ) || preg_match( '/\?\s*$/u', $s1 ) || self::is_fluff( $s1, $lex, $lang ) ) {
					continue;
				}
				$ht = Tokenizer::content_tokens( $h['text'], $stop );
				$st1 = Tokenizer::content_tokens( $s1, $stop );
				if ( $ht && array_intersect( $ht, $st1 ) ) {
					++$good;
				}
			}
			$ratio = $good / count( $qh );
			$r[]   = new CheckResult( 'aeo.direct_answers', 'aeo', $ratio >= 0.7 ? 'good' : ( $ratio >= 0.4 ? 'ok' : 'bad' ), 2, 'B', __( 'Direct answers under questions', 'lz-seo-neo' ), sprintf( /* translators: 1: good, 2: total */ __( '%1$d of %2$d question headings are followed by a short, direct first sentence.', 'lz-seo-neo' ), $good, count( $qh ) ) );
		} elseif ( in_array( $profile, array( 'article', 'page', 'location', 'service' ), true ) ) {
			$r[] = new CheckResult( 'aeo.direct_answers', 'aeo', 'na', 2, 'B', __( 'Direct answers under questions', 'lz-seo-neo' ), __( 'No question headings to check.', 'lz-seo-neo' ) );
		}

		// Micro paragraphs (Google guide rejects chopping content into tiny paragraphs).
		$paras = $doc->paragraphs();
		if ( count( $paras ) >= 8 ) {
			$micro = 0;
			$lim   = $vi ? 18 : 12;
			foreach ( $paras as $p ) {
				if ( Tokenizer::count( $p ) < $lim && count( Tokenizer::sentences( $p ) ) <= 1 ) {
					++$micro;
				}
			}
			$ratio = $micro / count( $paras );
			$r[]   = new CheckResult( 'aeo.no_micro_paragraphs', 'aeo', $ratio > 0.4 ? 'bad' : ( $ratio > 0.25 ? 'ok' : 'good' ), 2, 'G', __( 'No micro-paragraphs', 'lz-seo-neo' ), $ratio > 0.25 ? __( 'Many paragraphs are a single very short sentence. Google advises against splitting content into tiny chunks to be quoted by AI; write natural paragraphs.', 'lz-seo-neo' ) : __( 'Paragraphs are naturally sized.', 'lz-seo-neo' ) );
		} else {
			$r[] = new CheckResult( 'aeo.no_micro_paragraphs', 'aeo', 'na', 2, 'G', __( 'No micro-paragraphs', 'lz-seo-neo' ), __( 'Too few paragraphs to assess.', 'lz-seo-neo' ) );
		}

		// Specifics density.
		$spec = preg_match_all( '/\d[\d.,]*\s?(?:đ|vnd|₫|usd|\$|%|km|m|g|kg|ml|phút|giờ|min|hours?|years?|năm)\b|\b\d{1,2}[:h.]\d{2}\b|\b\d{1,2}\s?(?:am|pm)\b|\b(?:19|20)\d{2}\b|\b\d{3,}\b/iu', $doc->text );
		$per = $total > 0 ? $spec / ( $total / ( $vi ? 225 : 150 ) ) : 0;
		$r[] = new CheckResult( 'aeo.specifics', 'aeo', $per >= 1 ? 'good' : ( $per >= 0.4 ? 'ok' : 'bad' ), 1, 'B', __( 'Concrete facts', 'lz-seo-neo' ), $per >= 1 ? __( 'The page includes concrete facts (numbers, prices, times, dates).', 'lz-seo-neo' ) : __( 'Add concrete, verifiable facts: prices, hours, quantities, dates.', 'lz-seo-neo' ) );

		// Local facts + entity consistency.
		$loc = isset( $in['location'] ) && is_array( $in['location'] ) ? $in['location'] : null;
		if ( 'location' === $profile && $loc ) {
			$found = array();
			$text  = $doc->text;
			$ftext = Text::fold( $text );
			if ( ! empty( $loc['phone'] ) ) {
				$found['phone'] = NapChecker::phone_in_text( $loc['phone'], $text );
			}
			if ( ! empty( $loc['street'] ) ) {
				$st_tokens = array_slice( Tokenizer::folded_tokens( $loc['street'] ), 0, 3 );
				$found['street'] = $st_tokens && false !== strpos( $ftext, implode( ' ', $st_tokens ) );
			}
			if ( ! empty( $loc['district'] ) ) {
				$found['district'] = false !== strpos( $ftext, Text::fold( $loc['district'] ) );
			}
			$found['hours'] = (bool) preg_match( '/\b\d{1,2}[:h.]\d{2}\b|\b\d{1,2}\s?(?:am|pm)\b|\d\s?giờ|mở cửa|opening hours|open daily|open (?:from|until)/iu', $text );
			$res_host       = ! empty( $loc['reservation_url'] ) ? (string) parse_url( $loc['reservation_url'], PHP_URL_HOST ) : '';
			$ltype = ! empty( $loc['business_type'] ) ? $loc['business_type'] : ( isset( $in['business_type'] ) ? (string) $in['business_type'] : '' );
			$food  = \HJL\AnswerReadySEO\Core\Industry::is_food( $ltype );
			$want_booking = $food || ! empty( $loc['reservation_url'] );
			if ( $want_booking ) {
				$found['booking'] = false;
			}
			if ( $food ) {
				$found['menu'] = false;
			}
			foreach ( $doc->links as $l ) {
				$h = strtolower( $l['href'] );
				if ( $want_booking && ( ( '' !== $res_host && false !== strpos( $h, strtolower( $res_host ) ) ) || false !== strpos( $h, 'tablecheck' ) || preg_match( '/reserv|booking|appointment|dat-ban|dat-lich/', $h ) ) ) {
					$found['booking'] = true;
				}
				if ( $food && preg_match( '/menu|thuc-don/', $h ) ) {
					$found['menu'] = true;
				}
			}
			$ok  = count( array_filter( $found ) );
			$tot = count( $found );
			$miss = array_keys( array_filter( $found, static function ( $v ) { return ! $v; } ) );
			$r[] = new CheckResult( 'aeo.local_facts', 'aeo', $ok >= $tot - 1 ? 'good' : ( $ok >= 2 ? 'ok' : 'bad' ), 3, 'B', __( 'Local facts on the page', 'lz-seo-neo' ), $miss ? sprintf( /* translators: %s: list */ __( 'Missing from the visible text or links: %s.', 'lz-seo-neo' ), implode( ', ', $miss ) ) : __( 'The key local facts (phone, address, hours and, where relevant, booking and menu) are all present on the page.', 'lz-seo-neo' ), array( 'found' => $found ) );
		}
		$brand = isset( $in['brand'] ) ? (string) $in['brand'] : '';
		if ( '' !== $brand || ( $loc && ! empty( $loc['phone'] ) ) ) {
			$issues = array();
			if ( '' !== $brand && false === mb_strpos( Text::nfc( $doc->text ), Text::nfc( $brand ), 0, 'UTF-8' ) ) {
				$issues[] = sprintf( /* translators: %s: brand */ __( 'the brand name "%s" is not written as configured', 'lz-seo-neo' ), $brand );
			}
			if ( $loc && ! empty( $loc['phone'] ) ) {
				$phones = NapChecker::phones_in( $doc->text );
				$mine   = NapChecker::phone( $loc['phone'] );
				if ( $phones && ! in_array( $mine, $phones, true ) ) {
					$issues[] = __( 'phone numbers on the page differ from the location record', 'lz-seo-neo' );
				}
			}
			$r[] = new CheckResult( 'aeo.entity_consistency', 'aeo', $issues ? 'ok' : 'good', 2, 'B', __( 'Entity consistency', 'lz-seo-neo' ), $issues ? ucfirst( implode( '; ', $issues ) ) . '.' : __( 'Brand and contact details match the configured records.', 'lz-seo-neo' ) );
		}

		// Question coverage.
		$qs = isset( $in['questions'] ) ? (array) $in['questions'] : array();
		$qs = array_values( array_filter( array_map( 'trim', array_map( 'strval', $qs ) ) ) );
		if ( $qs ) {
			$cov = QuestionBank::coverage( $doc, $qs, $lang );
			$ra  = $cov['ratio'];
			$r[] = new CheckResult( 'aeo.question_coverage', 'aeo', $ra >= 0.8 ? 'good' : ( $ra >= 0.5 ? 'ok' : 'bad' ), 2, 'B', __( 'Question coverage', 'lz-seo-neo' ), sprintf( /* translators: 1: answered, 2: total */ __( '%1$d of %2$d target questions are answered on the page.', 'lz-seo-neo' ), count( $cov['answered'] ), count( $qs ) ), $cov );
		}

		// Structured data.
		$types = isset( $in['schema_types'] ) ? (array) $in['schema_types'] : null;
		if ( null !== $types ) {
			$want = array(
				'article'   => array( 'Article', 'BlogPosting', 'NewsArticle' ),
				'location'  => array_merge( \HJL\AnswerReadySEO\Core\Industry::types(), array( 'FoodEstablishment' ) ),
				'menu_item' => array( 'MenuItem', 'Product' ),
				'product'   => array( 'Product', 'Offer', 'MenuItem' ),
				'service'   => array( 'Service' ),
				'home'      => array_merge( \HJL\AnswerReadySEO\Core\Industry::types(), array( 'WebSite' ) ),
				'page'      => array( 'WebPage' ),
			);
			$exp = isset( $want[ $profile ] ) ? $want[ $profile ] : array( 'WebPage' );
			$has = (bool) array_intersect( $exp, $types );
			$r[] = new CheckResult( 'aeo.structured_data', 'aeo', $has ? 'good' : 'bad', 1, 'G', __( 'Structured data', 'lz-seo-neo' ), $has ? sprintf( /* translators: %s: types */ __( 'Relevant schema found: %s.', 'lz-seo-neo' ), implode( ', ', array_intersect( $exp, $types ) ) ) : __( 'No relevant schema type for this page. Structured data helps rich results and entity clarity; Google says no special markup is required for AI features.', 'lz-seo-neo' ) );
		}

		// Freshness.
		if ( in_array( $profile, array( 'article', 'location', 'service' ), true ) && ! empty( $in['modified_ts'] ) ) {
			$now = ! empty( $in['now_ts'] ) ? (int) $in['now_ts'] : time();
			$age = ( $now - (int) $in['modified_ts'] ) / 86400;
			$r[] = new CheckResult( 'aeo.freshness', 'aeo', $age <= 365 ? 'good' : ( $age <= 730 ? 'ok' : 'bad' ), 1, 'B', __( 'Freshness', 'lz-seo-neo' ), $age <= 365 ? __( 'The page was updated within the last 12 months.', 'lz-seo-neo' ) : __( 'The page has not been updated for over a year. Review hours, prices and facts.', 'lz-seo-neo' ) );
		}

		// Lists and tables.
		$thr = $vi ? 900 : 600;
		if ( $total > $thr ) {
			$has = ( $doc->lists + $doc->tables ) > 0;
			$r[] = new CheckResult( 'aeo.lists_tables', 'aeo', $has ? 'good' : 'bad', 1, 'B', __( 'Lists or tables', 'lz-seo-neo' ), $has ? __( 'The page uses lists or tables for scannable facts.', 'lz-seo-neo' ) : __( 'Long page without any list or table. Present comparable facts in a list or table.', 'lz-seo-neo' ) );
		}

		// Experimental signals (weight 0).
		$r[] = new CheckResult( 'aeo.faq_present', 'aeo', $doc->has_faq ? 'good' : 'ok', 0, 'E', __( 'FAQ section', 'lz-seo-neo' ), $doc->has_faq ? __( 'An FAQ section is present. Note: Google shows FAQ rich results only for a few authoritative site types, so this will not produce a rich result for most restaurants.', 'lz-seo-neo' ) : __( 'No FAQ section. Optional: a visible FAQ can help readers; it is not a ranking requirement.', 'lz-seo-neo' ) );
		if ( array_key_exists( 'llms_listed', $in ) ) {
			$r[] = new CheckResult( 'aeo.llms_listed', 'aeo', ! empty( $in['llms_listed'] ) ? 'good' : 'ok', 0, 'E', __( 'Listed in llms.txt', 'lz-seo-neo' ), ! empty( $in['llms_listed'] ) ? __( 'This page is listed in llms.txt (experimental; no major AI search engine has confirmed using it).', 'lz-seo-neo' ) : __( 'This page is not listed in llms.txt (experimental).', 'lz-seo-neo' ) );
		}
		if ( array_key_exists( 'md_available', $in ) ) {
			$r[] = new CheckResult( 'aeo.markdown', 'aeo', ! empty( $in['md_available'] ) ? 'good' : 'ok', 0, 'E', __( 'Markdown version', 'lz-seo-neo' ), ! empty( $in['md_available'] ) ? __( 'A Markdown version of this page is available (experimental).', 'lz-seo-neo' ) : __( 'No Markdown version of this page (experimental).', 'lz-seo-neo' ) );
		}
		return $r;
	}

	/**
	 * Is the text a question heading (EN or VI)?
	 */
	public static function is_question( $text, array $lex, $vi ) {
		$t = Text::norm( Text::squish( $text ) );
		if ( preg_match( '/\?\s*$/u', $t ) ) {
			return true;
		}
		if ( ! $vi && preg_match( $lex['question_start_en'], $t ) ) {
			return true;
		}
		return (bool) preg_match( $lex['question_vi'], $t );
	}

	/**
	 * Does the text open with filler?
	 */
	public static function is_fluff( $text, array $lex, $lang ) {
		$t = Text::norm( ltrim( $text, " \t\n\r\"“'‘" ) );
		foreach ( $lex['fluff_openers'][ $lang ] as $f ) {
			if ( 0 === strpos( $t, Text::norm( $f ) ) ) {
				return true;
			}
		}
		return false;
	}
}
