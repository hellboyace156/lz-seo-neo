<?php
namespace HJL\AnswerReadySEO\Analysis;

defined( 'ABSPATH' ) || exit;

/**
 * Pure tokenizer. In Vietnamese a token is a syllable (no word segmentation).
 */
class Tokenizer {

	const PROTECT = "\x01";

	/**
	 * Lowercased NFC tokens.
	 *
	 * @param string $s Text.
	 * @return string[]
	 */
	public static function tokens( $s ) {
		$s = Text::norm( $s );
		if ( '' === $s ) {
			return array();
		}
		preg_match_all( '/[\p{L}\p{N}]+/u', $s, $m );
		return $m[0];
	}

	/**
	 * Folded tokens (no diacritics).
	 */
	public static function folded_tokens( $s ) {
		$s = Text::fold( $s );
		if ( '' === $s ) {
			return array();
		}
		preg_match_all( '/[\p{L}\p{N}]+/u', $s, $m );
		return $m[0];
	}

	public static function count( $s ) {
		return count( self::tokens( $s ) );
	}

	/**
	 * Count occurrences of a token sequence inside a token array (sliding window).
	 *
	 * @param string[] $haystack Tokens.
	 * @param string[] $needle   Phrase tokens.
	 * @return int
	 */
	public static function find( array $haystack, array $needle ) {
		$n = count( $needle );
		$h = count( $haystack );
		if ( 0 === $n || $h < $n ) {
			return 0;
		}
		$count = 0;
		$first = $needle[0];
		for ( $i = 0; $i <= $h - $n; $i++ ) {
			if ( $haystack[ $i ] !== $first ) {
				continue;
			}
			$ok = true;
			for ( $j = 1; $j < $n; $j++ ) {
				if ( $haystack[ $i + $j ] !== $needle[ $j ] ) {
					$ok = false;
					break;
				}
			}
			if ( $ok ) {
				++$count;
				$i += $n - 1;
			}
		}
		return $count;
	}

	/**
	 * Match a phrase in text: returns 'exact' (diacritics respected), 'folded' or 'none', plus count.
	 *
	 * @param string $text   Text.
	 * @param string $phrase Phrase.
	 * @return array{0:string,1:int}
	 */
	public static function match_phrase( $text, $phrase ) {
		$pt = self::tokens( $phrase );
		if ( ! $pt ) {
			return array( 'none', 0 );
		}
		$c = self::find( self::tokens( $text ), $pt );
		if ( $c > 0 ) {
			return array( 'exact', $c );
		}
		$c = self::find( self::folded_tokens( $text ), self::folded_tokens( $phrase ) );
		return $c > 0 ? array( 'folded', $c ) : array( 'none', 0 );
	}

	/**
	 * Split text into sentences, protecting numbers, abbreviations, URLs and times.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function sentences( $text ) {
		$text = Text::nfc( Text::squish( $text ) );
		if ( '' === $text ) {
			return array();
		}
		$p = self::PROTECT;
		// URLs and emails.
		$text = preg_replace_callback(
			'~(?:https?://|www\.)\S+|[\w.+-]+@[\w-]+\.[\w.-]+~u',
			static function ( $m ) use ( $p ) {
				return str_replace( '.', $p, $m[0] );
			},
			$text
		);
		// Numbers with separators (1.200.000, 3,5, 11.30).
		$text = preg_replace_callback(
			'/\d+(?:[.,]\d+)+/u',
			static function ( $m ) use ( $p ) {
				return str_replace( '.', $p, $m[0] );
			},
			$text
		);
		// Abbreviations.
		$abbr = 'Mr|Mrs|Ms|Dr|St|Prof|Sr|Jr|vs|etc|TP|Tp|Q|P|ThS|TS|GS|PGS|BS|Th|No|Co|Ltd|Inc';
		$text = preg_replace( '/\b(' . $abbr . ')\./u', '$1' . $p, $text );
		$text = preg_replace( '/\b([ae])\.([gi])\./iu', '$1' . $p . '$2' . $p, $text );
		$text = preg_replace( '/\b([ap])\.m\./iu', '$1' . $p . 'm' . $p, $text );

		$parts = preg_split( '/(?<=[.!?…])\s+(?=[\p{Lu}\p{N}"“\'‘(])/u', $text );
		$out   = array();
		foreach ( $parts as $s ) {
			$s = trim( str_replace( $p, '.', $s ) );
			if ( '' !== $s ) {
				$out[] = $s;
			}
		}
		return $out;
	}

	/**
	 * Non-stopword folded tokens.
	 *
	 * @param string   $text Text.
	 * @param string[] $stop Stopword set (folded).
	 * @return string[]
	 */
	public static function content_tokens( $text, array $stop ) {
		$out = array();
		foreach ( self::folded_tokens( $text ) as $t ) {
			if ( ! isset( $stop[ $t ] ) && mb_strlen( $t, 'UTF-8' ) > 1 ) {
				$out[] = $t;
			}
		}
		return $out;
	}
}
