<?php
namespace HJL\AnswerReadySEO\Analysis;

defined( 'ABSPATH' ) || exit;

/**
 * On-page SEO checks (pure).
 */
class SeoChecks {

	/**
	 * @param Document $doc Document.
	 * @param array    $in  Input.
	 * @param array    $c   Computed context from Analyzer.
	 * @return CheckResult[]
	 */
	public static function run( Document $doc, array $in, array $c ) {
		$r        = array();
		$kw       = $c['kw'];
		$has_kw   = '' !== $kw;
		$profile  = $c['profile'];
		$title    = isset( $in['seo_title'] ) ? (string) $in['seo_title'] : '';
		$desc     = isset( $in['desc'] ) ? (string) $in['desc'] : '';
		$slug     = isset( $in['slug'] ) ? (string) $in['slug'] : '';
		$vi       = $c['is_vi'];
		$total    = $c['tokens'];
		$na_kw    = static function ( $id, $label, $w ) {
			return new CheckResult( $id, 'seo', 'na', $w, 'B', $label, __( 'Set a focus keyphrase to run this check.', 'lz-seo-neo' ) );
		};

		// Keyphrase set.
		$r[] = new CheckResult(
			'seo.kw_set', 'seo', $has_kw ? 'good' : 'bad', 1, 'B', __( 'Focus keyphrase', 'lz-seo-neo' ),
			$has_kw ? __( 'A focus keyphrase is set.', 'lz-seo-neo' ) : __( 'Set a focus keyphrase for a full analysis.', 'lz-seo-neo' )
		);

		// Indexable.
		$noindex = ! empty( $in['noindex'] ) && ( empty( $in['status'] ) || 'publish' === $in['status'] );
		$r[]     = new CheckResult(
			'seo.indexable', 'seo', $noindex ? 'bad' : 'good', 3, 'G', __( 'Indexability', 'lz-seo-neo' ),
			$noindex ? __( 'This page is set to noindex, so it cannot appear in search results or AI answers built on the search index.', 'lz-seo-neo' ) : __( 'Search engines are allowed to index this page.', 'lz-seo-neo' )
		);

		// Keyphrase in title.
		if ( $has_kw ) {
			list( $m, $cnt ) = Tokenizer::match_phrase( $title, $kw );
			$pos             = self::position_ratio( $title, $kw );
			if ( 'exact' === $m ) {
				$st = $pos <= 0.5 ? 'good' : 'ok';
				$ms = $pos <= 0.5 ? __( 'The keyphrase appears near the start of the SEO title.', 'lz-seo-neo' ) : __( 'The keyphrase is in the SEO title, but toward the end. Move it closer to the start.', 'lz-seo-neo' );
			} elseif ( 'folded' === $m ) {
				$st = 'ok';
				$ms = __( 'The title contains the keyphrase only without diacritics or tone marks. Use the exact form.', 'lz-seo-neo' );
			} else {
				$st = 'bad';
				$ms = __( 'The SEO title does not contain the focus keyphrase.', 'lz-seo-neo' );
			}
			$r[] = new CheckResult( 'seo.kw_title', 'seo', $st, 3, 'B', __( 'Keyphrase in SEO title', 'lz-seo-neo' ), $ms );
		} else {
			$r[] = $na_kw( 'seo.kw_title', __( 'Keyphrase in SEO title', 'lz-seo-neo' ), 3 );
		}

		// Title length.
		$tlen = Text::len( $title );
		if ( isset( $in['title_px'] ) && $in['title_px'] > 0 ) {
			$px = (int) $in['title_px'];
			$st = ( $px >= 200 && $px <= 580 ) ? 'good' : ( ( $px >= 120 && $px <= 640 ) ? 'ok' : 'bad' );
			$ms = sprintf( /* translators: %d: pixel width. */ __( 'The SEO title is about %d px wide (ideal 200-580 px).', 'lz-seo-neo' ), $px );
		} else {
			$max = $vi ? 70 : 60;
			$st  = ( $tlen >= 30 && $tlen <= $max ) ? 'good' : ( ( $tlen >= 15 && $tlen <= $max + 10 ) ? 'ok' : 'bad' );
			$ms  = sprintf( /* translators: 1: characters, 2: max */ __( 'The SEO title is %1$d characters (ideal 30-%2$d).', 'lz-seo-neo' ), $tlen, $max );
		}
		$r[] = new CheckResult( 'seo.title_length', 'seo', '' === $title ? 'bad' : $st, 2, 'B', __( 'SEO title length', 'lz-seo-neo' ), '' === $title ? __( 'The SEO title is empty.', 'lz-seo-neo' ) : $ms );

		// Brand in title.
		$brand = isset( $in['brand'] ) ? (string) $in['brand'] : '';
		if ( '' !== $brand ) {
			$has = false !== mb_stripos( Text::nfc( $title ), Text::nfc( $brand ), 0, 'UTF-8' );
			$r[] = new CheckResult( 'seo.title_brand', 'seo', $has ? 'good' : 'ok', 1, 'B', __( 'Brand in SEO title', 'lz-seo-neo' ), $has ? __( 'The brand name appears in the title.', 'lz-seo-neo' ) : __( 'Consider adding the brand name to the title.', 'lz-seo-neo' ) );
		}

		// Description.
		$dlen = Text::len( $desc );
		$r[]  = new CheckResult(
			'seo.desc_present', 'seo', '' === $desc ? 'bad' : 'good', 2, 'B', __( 'Meta description', 'lz-seo-neo' ),
			'' === $desc ? __( 'No meta description. Search engines will generate one from the page.', 'lz-seo-neo' ) : __( 'A meta description is set.', 'lz-seo-neo' )
		);
		if ( '' !== $desc ) {
			$st  = ( $dlen >= 120 && $dlen <= 156 ) ? 'good' : ( ( $dlen >= 70 && $dlen <= 180 ) ? 'ok' : 'bad' );
			$r[] = new CheckResult(
				'seo.desc_length', 'seo', $st, 1, 'B', __( 'Meta description length', 'lz-seo-neo' ),
				sprintf( /* translators: %d: characters */ __( 'The meta description is %d characters (ideal 120-156).', 'lz-seo-neo' ), $dlen )
			);
			if ( $has_kw ) {
				list( $m ) = Tokenizer::match_phrase( $desc, $kw );
				$r[]       = new CheckResult( 'seo.kw_desc', 'seo', 'exact' === $m ? 'good' : ( 'folded' === $m ? 'ok' : 'bad' ), 1, 'B', __( 'Keyphrase in meta description', 'lz-seo-neo' ), 'none' === $m ? __( 'The meta description does not contain the keyphrase.', 'lz-seo-neo' ) : __( 'The keyphrase appears in the meta description.', 'lz-seo-neo' ) );
			} else {
				$r[] = $na_kw( 'seo.kw_desc', __( 'Keyphrase in meta description', 'lz-seo-neo' ), 1 );
			}
		}

		// Keyphrase in intro.
		$intro = '';
		foreach ( $doc->blocks as $b ) {
			if ( 'p' === $b['type'] && Tokenizer::count( $b['text'] ) >= 5 ) {
				$intro = $b['text'];
				break;
			}
		}
		if ( $has_kw ) {
			list( $m ) = Tokenizer::match_phrase( $intro, $kw );
			$r[]       = new CheckResult( 'seo.kw_intro', 'seo', 'exact' === $m ? 'good' : ( 'folded' === $m ? 'ok' : 'bad' ), 2, 'B', __( 'Keyphrase in introduction', 'lz-seo-neo' ), 'none' === $m ? __( 'The first paragraph does not mention the keyphrase.', 'lz-seo-neo' ) : __( 'The keyphrase appears in the first paragraph.', 'lz-seo-neo' ) );

			// Density.
			$kt = Tokenizer::tokens( $kw );
			$ct = Tokenizer::find( Tokenizer::tokens( $doc->text ), $kt );
			if ( 0 === $ct ) {
				$ct = Tokenizer::find( Tokenizer::folded_tokens( $doc->text ), Tokenizer::folded_tokens( $kw ) );
			}
			$d = $total > 0 ? ( $ct * count( $kt ) / $total ) * 100 : 0;
			if ( $d >= 0.5 && $d <= 3 ) {
				$st = 'good';
			} elseif ( ( $d >= 0.2 && $d < 0.5 ) || ( $d > 3 && $d <= 4 ) ) {
				$st = 'ok';
			} else {
				$st = 'bad';
			}
			$r[] = new CheckResult(
				'seo.kw_density', 'seo', $st, 2, 'B', __( 'Keyphrase density', 'lz-seo-neo' ),
				sprintf( /* translators: 1: count, 2: percent */ __( 'The keyphrase appears %1$d times (%2$s%% of the text). Aim for roughly 0.5-3%%, written naturally.', 'lz-seo-neo' ), $ct, number_format_i18n_safe( $d ) ),
				array( 'count' => $ct, 'density' => round( $d, 2 ) )
			);

			// Subheadings.
			$subs = array();
			foreach ( $doc->headings as $h ) {
				if ( $h['level'] >= 2 && $h['level'] <= 3 ) {
					$subs[] = $h['text'];
				}
			}
			if ( $subs ) {
				$hit = 0;
				foreach ( $subs as $s ) {
					list( $m ) = Tokenizer::match_phrase( $s, $kw );
					if ( 'none' !== $m ) {
						++$hit;
					}
				}
				$st  = ( $hit >= 1 && $hit / count( $subs ) <= 0.75 ) ? 'good' : ( $hit >= 1 ? 'ok' : 'bad' );
				$r[] = new CheckResult( 'seo.kw_subheadings', 'seo', $st, 1, 'B', __( 'Keyphrase in subheadings', 'lz-seo-neo' ), 0 === $hit ? __( 'No H2/H3 subheading contains the keyphrase.', 'lz-seo-neo' ) : ( $st === 'ok' ? __( 'Most subheadings repeat the keyphrase. Vary them.', 'lz-seo-neo' ) : __( 'The keyphrase appears in a subheading.', 'lz-seo-neo' ) ) );
			} else {
				$r[] = new CheckResult( 'seo.kw_subheadings', 'seo', 'na', 1, 'B', __( 'Keyphrase in subheadings', 'lz-seo-neo' ), __( 'No H2/H3 subheadings found.', 'lz-seo-neo' ) );
			}

			// Slug.
			if ( '' !== $slug ) {
				$kf  = Tokenizer::folded_tokens( $kw );
				$sf  = preg_split( '/[^a-z0-9]+/', Text::fold( $slug ), -1, PREG_SPLIT_NO_EMPTY );
				$all = $kf && ! array_diff( $kf, $sf );
				$r[] = new CheckResult( 'seo.kw_slug', 'seo', $all ? 'good' : 'ok', 1, 'B', __( 'Keyphrase in URL', 'lz-seo-neo' ), $all ? __( 'The URL slug contains the keyphrase.', 'lz-seo-neo' ) : __( 'The URL slug does not contain all keyphrase words.', 'lz-seo-neo' ) );
			}

			// Unique.
			$used = isset( $in['kw_used_elsewhere'] ) ? (int) $in['kw_used_elsewhere'] : 0;
			$r[]  = new CheckResult( 'seo.kw_unique', 'seo', 0 === $used ? 'good' : 'bad', 1, 'B', __( 'Unique keyphrase', 'lz-seo-neo' ), 0 === $used ? __( 'This keyphrase has not been used on another page.', 'lz-seo-neo' ) : sprintf( /* translators: %d: count */ __( 'The same keyphrase is the focus of %d other page(s). They may compete.', 'lz-seo-neo' ), $used ) );
		} else {
			foreach ( array(
				array( 'seo.kw_intro', __( 'Keyphrase in introduction', 'lz-seo-neo' ), 2 ),
				array( 'seo.kw_density', __( 'Keyphrase density', 'lz-seo-neo' ), 2 ),
				array( 'seo.kw_subheadings', __( 'Keyphrase in subheadings', 'lz-seo-neo' ), 1 ),
				array( 'seo.kw_slug', __( 'Keyphrase in URL', 'lz-seo-neo' ), 1 ),
				array( 'seo.kw_unique', __( 'Unique keyphrase', 'lz-seo-neo' ), 1 ),
			) as $x ) {
				$r[] = $na_kw( $x[0], $x[1], $x[2] );
			}
		}

		// Length.
		$min = $c['min_length'];
		$st  = $total >= $min ? 'good' : ( $total >= $min * 0.6 ? 'ok' : 'bad' );
		$r[] = new CheckResult(
			'seo.length', 'seo', $st, 2, 'B', __( 'Text length', 'lz-seo-neo' ),
			sprintf( /* translators: 1: count, 2: unit, 3: min */ __( 'The page has %1$d %2$s (recommended at least %3$d for this type of page).', 'lz-seo-neo' ), $total, $vi ? __( 'syllables', 'lz-seo-neo' ) : __( 'words', 'lz-seo-neo' ), $min )
		);

		// Links.
		$internal = 0;
		$external = 0;
		foreach ( $doc->links as $l ) {
			if ( $l['internal'] ) {
				++$internal;
			} else {
				++$external;
			}
		}
		$r[] = new CheckResult( 'seo.internal_links', 'seo', $internal > 0 ? 'good' : 'bad', 2, 'G', __( 'Internal links', 'lz-seo-neo' ), $internal > 0 ? sprintf( /* translators: %d */ __( '%d internal link(s) found.', 'lz-seo-neo' ), $internal ) : __( 'No internal links. Link to related pages with descriptive anchor text.', 'lz-seo-neo' ) );
		if ( 'article' === $profile ) {
			$r[] = new CheckResult( 'seo.outbound_links', 'seo', $external > 0 ? 'good' : 'ok', 1, 'B', __( 'Outbound links', 'lz-seo-neo' ), $external > 0 ? __( 'The page links to external sources.', 'lz-seo-neo' ) : __( 'Consider linking to a relevant external source.', 'lz-seo-neo' ) );
		}

		// Images.
		$imgs = count( $doc->images );
		if ( in_array( $profile, array( 'article', 'location', 'service', 'product' ), true ) ) {
			$r[] = new CheckResult( 'seo.images', 'seo', $imgs > 0 ? 'good' : 'bad', 1, 'B', __( 'Images', 'lz-seo-neo' ), $imgs > 0 ? __( 'The page includes images.', 'lz-seo-neo' ) : __( 'No images found. Add at least one relevant image.', 'lz-seo-neo' ) );
		}
		if ( $imgs > 0 ) {
			$missing = 0;
			$kw_alt  = false;
			foreach ( $doc->images as $im ) {
				if ( null === $im['alt'] || '' === $im['alt'] ) {
					++$missing;
				} elseif ( $has_kw ) {
					list( $m ) = Tokenizer::match_phrase( $im['alt'], $kw );
					$kw_alt    = $kw_alt || 'none' !== $m;
				}
			}
			$r[] = new CheckResult( 'seo.image_alt', 'seo', 0 === $missing ? 'good' : ( $missing <= max( 1, (int) floor( $imgs * 0.25 ) ) ? 'ok' : 'bad' ), 2, 'G', __( 'Image alt text', 'lz-seo-neo' ), 0 === $missing ? __( 'All images have alt text.', 'lz-seo-neo' ) : sprintf( /* translators: 1: missing, 2: total */ __( '%1$d of %2$d images have no alt text.', 'lz-seo-neo' ), $missing, $imgs ), array( 'missing' => $missing ) );
			if ( $has_kw ) {
				$r[] = new CheckResult( 'seo.kw_alt', 'seo', $kw_alt ? 'good' : 'ok', 1, 'B', __( 'Keyphrase in image alt', 'lz-seo-neo' ), $kw_alt ? __( 'An image alt text contains the keyphrase.', 'lz-seo-neo' ) : __( 'No image alt text contains the keyphrase.', 'lz-seo-neo' ) );
			}
		}

		// H1. Outside live mode the theme template (not the content) prints the post title as H1.
		if ( 0 === $doc->h1_count && ! empty( $in['h1_from_theme'] ) && '' !== trim( (string) $in['title'] ) ) {
			$doc->h1_count = 1;
		}
		$r[] = new CheckResult( 'seo.h1', 'seo', 1 === $doc->h1_count ? 'good' : ( 0 === $doc->h1_count ? 'ok' : 'ok' ), 1, 'B', __( 'Main heading (H1)', 'lz-seo-neo' ), 1 === $doc->h1_count ? __( 'The page has a single H1.', 'lz-seo-neo' ) : ( 0 === $doc->h1_count ? __( 'No H1 found in the main content (your theme may print it outside the content).', 'lz-seo-neo' ) : __( 'Multiple H1 headings found. Google accepts this, but one clear H1 is simpler.', 'lz-seo-neo' ) ) );

		// Social image.
		$r[] = new CheckResult( 'seo.og_image', 'seo', ! empty( $in['og_image'] ) ? 'good' : 'ok', 1, 'B', __( 'Social image', 'lz-seo-neo' ), ! empty( $in['og_image'] ) ? __( 'A social sharing image is available.', 'lz-seo-neo' ) : __( 'No featured or default image for social sharing.', 'lz-seo-neo' ) );

		// Text not image (menus / hours only in PDF or images).
		if ( in_array( $profile, array( 'location', 'page', 'home', 'service' ), true ) ) {
			$pdf  = 0;
			foreach ( $doc->links as $l ) {
				if ( $l['pdf'] ) {
					++$pdf;
				}
			}
			$thin = $total < $min * 0.5;
			$bad  = $thin && ( $pdf > 0 || $imgs >= 3 );
			$r[]  = new CheckResult( 'seo.text_not_image', 'seo', $bad ? 'bad' : 'good', 2, 'G', __( 'Content as text', 'lz-seo-neo' ), $bad ? __( 'Key information (such as a menu) appears to live in images or a PDF. Put it in page text so search and AI systems can read it.', 'lz-seo-neo' ) : __( 'Key information is available as text.', 'lz-seo-neo' ) );
		}

		return $r;
	}

	/**
	 * Relative position (0..1) of the first phrase occurrence in the text, by tokens.
	 */
	private static function position_ratio( $text, $phrase ) {
		$t  = Tokenizer::tokens( $text );
		$p  = Tokenizer::tokens( $phrase );
		$n  = count( $p );
		$len = count( $t );
		if ( ! $n || ! $len ) {
			return 1.0;
		}
		for ( $i = 0; $i <= $len - $n; $i++ ) {
			if ( array_slice( $t, $i, $n ) === $p ) {
				return $i / max( 1, $len );
			}
		}
		return 1.0;
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\number_format_i18n_safe' ) ) {
	/**
	 * number_format_i18n when available (WordPress), otherwise plain formatting (tests).
	 */
	function number_format_i18n_safe( $n ) {
		return function_exists( 'number_format_i18n' ) ? number_format_i18n( $n, 1 ) : number_format( $n, 1 );
	}
}
