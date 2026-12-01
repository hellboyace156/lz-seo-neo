<?php
namespace HJL\AnswerReadySEO\Aeo;

use HJL\AnswerReadySEO\Analysis\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Name / Address / Phone normalization and comparison (PURE).
 */
class NapChecker {

	/**
	 * Normalize a phone number to a national, digits-only form (Vietnam aware).
	 *
	 * @param string $s Raw phone.
	 * @return string
	 */
	public static function phone( $s ) {
		$d = preg_replace( '/\D+/', '', (string) $s );
		if ( 0 === strpos( $d, '00' ) ) {
			$d = substr( $d, 2 );
		}
		if ( 0 === strpos( $d, '84' ) && strlen( $d ) >= 10 ) {
			$d = '0' . substr( $d, 2 );
		}
		return $d;
	}

	/**
	 * All phone-like numbers found in a text, normalized and unique.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function phones_in( $text ) {
		$out = array();
		if ( preg_match_all( '/(?<![\d.])\+?\d[\d\s().\-]{6,}\d(?![\d])/', (string) $text, $m ) ) {
			foreach ( $m[0] as $raw ) {
				$n = self::phone( $raw );
				$l = strlen( $n );
				if ( $l >= 8 && $l <= 12 && ! preg_match( '/^(19|20)\d{2}$/', $n ) ) {
					$out[ $n ] = true;
				}
			}
		}
		return array_keys( $out );
	}

	public static function phone_in_text( $phone, $text ) {
		$p = self::phone( $phone );
		return '' !== $p && in_array( $p, self::phones_in( $text ), true );
	}

	/**
	 * Normalize an address (Vietnamese abbreviations, diacritics, city aliases).
	 *
	 * @param string $s Address.
	 * @return string[] tokens
	 */
	public static function address_tokens( $s ) {
		$s = Text::fold( $s );
		$s = preg_replace( '/\b(?:tp\.?\s*hcm[c]?|tp\.?\s*ho chi minh|thanh pho ho chi minh|ho chi minh city|hochiminh|hcmc|hcm)\b/u', ' ho chi minh ', $s );
		$s = preg_replace( '/\b(?:district|quan|q)\.?\s*(\d+)/u', ' quan $1 ', $s );
		$s = preg_replace( '/\b(?:ward|phuong|p)\.?\s*(\d+)/u', ' phuong $1 ', $s );
		$s = preg_replace( '/\b(?:thanh pho|city|vietnam|viet nam|vn|tp)\b/u', ' ', $s );
		preg_match_all( '/[a-z0-9]+/', $s, $m );
		return $m[0];
	}

	/**
	 * Jaccard similarity of two addresses (0..1).
	 */
	public static function address_similarity( $a, $b ) {
		$ta = array_unique( self::address_tokens( $a ) );
		$tb = array_unique( self::address_tokens( $b ) );
		if ( ! $ta || ! $tb ) {
			return 0.0;
		}
		$inter = count( array_intersect( $ta, $tb ) );
		$union = count( array_unique( array_merge( $ta, $tb ) ) );
		return $union ? $inter / $union : 0.0;
	}

	/**
	 * Compare two NAP records (e.g. location record vs. Google Business Profile values).
	 *
	 * @param array $a name,address,phone.
	 * @param array $b name,address,phone.
	 * @return array field => array( 'status' => match|mismatch|missing, 'a' => .., 'b' => .. )
	 */
	public static function compare( array $a, array $b ) {
		$out = array();
		foreach ( array( 'name', 'address', 'phone' ) as $f ) {
			$va = isset( $a[ $f ] ) ? trim( (string) $a[ $f ] ) : '';
			$vb = isset( $b[ $f ] ) ? trim( (string) $b[ $f ] ) : '';
			if ( '' === $va || '' === $vb ) {
				$status = 'missing';
			} elseif ( 'phone' === $f ) {
				$status = self::phone( $va ) === self::phone( $vb ) ? 'match' : 'mismatch';
			} elseif ( 'address' === $f ) {
				$status = self::address_similarity( $va, $vb ) >= 0.6 ? 'match' : 'mismatch';
			} else {
				$status = Text::fold( $va ) === Text::fold( $vb ) ? 'match' : 'mismatch';
			}
			$out[ $f ] = array( 'status' => $status, 'a' => $va, 'b' => $vb );
		}
		return $out;
	}
}
