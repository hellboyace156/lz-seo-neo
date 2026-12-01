<?php
namespace HJL\AnswerReadySEO\Analysis;

defined( 'ABSPATH' ) || exit;

/**
 * Pure text helpers: Unicode normalization, lowercase, diacritic folding (Vietnamese aware).
 */
class Text {

	/** Tone order used in the tables: grave, acute, tilde, hook above, dot below. */
	const TONES = array( "\u{0300}", "\u{0301}", "\u{0303}", "\u{0309}", "\u{0323}" );

	/** @var array|null precomposed => base letter */
	private static $fold = null;
	/** @var array|null decomposed => precomposed */
	private static $compose = null;

	/**
	 * Vietnamese letters with all five tones (lowercase), base => tones string list.
	 *
	 * @return array
	 */
	private static function vi_table() {
		return array(
			'a' => array( 'a', array( 'à', 'á', 'ã', 'ả', 'ạ' ) ),
			'ă' => array( 'a', array( 'ằ', 'ắ', 'ẵ', 'ẳ', 'ặ' ) ),
			'â' => array( 'a', array( 'ầ', 'ấ', 'ẫ', 'ẩ', 'ậ' ) ),
			'e' => array( 'e', array( 'è', 'é', 'ẽ', 'ẻ', 'ẹ' ) ),
			'ê' => array( 'e', array( 'ề', 'ế', 'ễ', 'ể', 'ệ' ) ),
			'i' => array( 'i', array( 'ì', 'í', 'ĩ', 'ỉ', 'ị' ) ),
			'o' => array( 'o', array( 'ò', 'ó', 'õ', 'ỏ', 'ọ' ) ),
			'ô' => array( 'o', array( 'ồ', 'ố', 'ỗ', 'ổ', 'ộ' ) ),
			'ơ' => array( 'o', array( 'ờ', 'ớ', 'ỡ', 'ở', 'ợ' ) ),
			'u' => array( 'u', array( 'ù', 'ú', 'ũ', 'ủ', 'ụ' ) ),
			'ư' => array( 'u', array( 'ừ', 'ứ', 'ữ', 'ử', 'ự' ) ),
			'y' => array( 'y', array( 'ỳ', 'ý', 'ỹ', 'ỷ', 'ỵ' ) ),
		);
	}

	private static function build_tables() {
		if ( null !== self::$fold ) {
			return;
		}
		$fold    = array( 'đ' => 'd', 'Đ' => 'D' );
		$compose = array();
		foreach ( self::vi_table() as $base => $row ) {
			$plain_base = $row[0];
			foreach ( array( false, true ) as $upper ) {
				$b  = $upper ? mb_strtoupper( $base, 'UTF-8' ) : $base;
				$pb = $upper ? mb_strtoupper( $plain_base, 'UTF-8' ) : $plain_base;
				$fold[ $b ] = $pb;
				foreach ( $row[1] as $i => $composed ) {
					$c            = $upper ? mb_strtoupper( $composed, 'UTF-8' ) : $composed;
					$fold[ $c ]   = $pb;
					$compose[ $b . self::TONES[ $i ] ] = $c;
				}
			}
		}
		// Quality marks: â ă ê ô ơ ư (decomposed sequences).
		$quality = array(
			"a\u{0302}" => 'â', "a\u{0306}" => 'ă', "e\u{0302}" => 'ê', "o\u{0302}" => 'ô', "o\u{031B}" => 'ơ', "u\u{031B}" => 'ư',
			"A\u{0302}" => 'Â', "A\u{0306}" => 'Ă', "E\u{0302}" => 'Ê', "O\u{0302}" => 'Ô', "O\u{031B}" => 'Ơ', "U\u{031B}" => 'Ư',
		);
		self::$fold    = $fold;
		self::$compose = array( $quality, $compose );
	}

	/**
	 * NFC normalize. Uses ext-intl when available, otherwise a Vietnamese composition fallback.
	 *
	 * @param string $s Input.
	 * @return string
	 */
	public static function nfc( $s ) {
		$s = (string) $s;
		if ( '' === $s || ! preg_match( '/[\x{0300}-\x{036F}\x{031B}]/u', $s ) ) {
			return $s;
		}
		if ( class_exists( '\Normalizer' ) ) {
			$n = \Normalizer::normalize( $s, \Normalizer::FORM_C );
			if ( false !== $n ) {
				return $n;
			}
		}
		return self::nfc_fallback( $s );
	}

	/**
	 * Pure-PHP fallback (Vietnamese only). Public for tests.
	 *
	 * @param string $s Input.
	 * @return string
	 */
	public static function nfc_fallback( $s ) {
		self::build_tables();
		$s = strtr( $s, self::$compose[0] );
		return strtr( $s, self::$compose[1] );
	}

	public static function lower( $s ) {
		return mb_strtolower( (string) $s, 'UTF-8' );
	}

	/**
	 * Lowercase + NFC.
	 */
	public static function norm( $s ) {
		return self::lower( self::nfc( $s ) );
	}

	/**
	 * Strip diacritics and map đ => d. Used for slug comparison and approximate matches.
	 *
	 * @param string $s Input.
	 * @return string
	 */
	public static function fold( $s ) {
		$s = self::nfc( $s );
		self::build_tables();
		$s = strtr( $s, self::$fold );
		if ( class_exists( '\Normalizer' ) && preg_match( '/[^\x00-\x7F]/', $s ) ) {
			$d = \Normalizer::normalize( $s, \Normalizer::FORM_D );
			if ( false !== $d ) {
				$s = preg_replace( '/\p{Mn}+/u', '', $d );
			}
		}
		return self::lower( $s );
	}

	/**
	 * Collapse whitespace.
	 */
	public static function squish( $s ) {
		return trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
	}

	/**
	 * Character length (multibyte).
	 */
	public static function len( $s ) {
		return mb_strlen( (string) $s, 'UTF-8' );
	}

	/**
	 * Slugify like WordPress would for a Vietnamese phrase (ASCII, hyphen separated).
	 */
	public static function slugify( $s ) {
		$s = self::fold( $s );
		$s = preg_replace( '/[^a-z0-9]+/', '-', $s );
		return trim( $s, '-' );
	}
}
