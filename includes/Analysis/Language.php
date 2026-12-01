<?php
namespace HJL\AnswerReadySEO\Analysis;

defined( 'ABSPATH' ) || exit;

/**
 * Language detection (vi / en) and language data access.
 */
class Language {

	/** @var array */
	private static $stop = array();

	/**
	 * Detect Vietnamese by density of Vietnamese-specific letters.
	 *
	 * @param string $text Text.
	 * @return string 'vi'|'en'
	 */
	public static function detect( $text ) {
		$text = Text::nfc( (string) $text );
		if ( '' === $text ) {
			return 'en';
		}
		$letters = preg_match_all( '/\p{L}/u', $text );
		if ( ! $letters ) {
			return 'en';
		}
		$vi = preg_match_all( '/[ăâđêôơưĂÂĐÊÔƠƯảãạẳẵặẩẫậẻẽẹểễệỉĩịỏõọổỗộởỡợủũụửữựỷỹỵầấằắềếồốờớừứ]/u', $text );
		return ( $vi / $letters ) > 0.02 ? 'vi' : 'en';
	}

	/**
	 * Resolve an explicit language setting ('auto', 'en', 'vi', 'vi_VN' ...) against text.
	 */
	public static function resolve( $setting, $text ) {
		$setting = strtolower( substr( (string) $setting, 0, 2 ) );
		if ( 'vi' === $setting || 'en' === $setting ) {
			return $setting;
		}
		return self::detect( $text );
	}

	/**
	 * Folded stopword set: token => true.
	 */
	public static function stopwords( $lang ) {
		$lang = 'vi' === $lang ? 'vi' : 'en';
		if ( ! isset( self::$stop[ $lang ] ) ) {
			$list = include __DIR__ . '/data/stopwords-' . $lang . '.php';
			$set  = array();
			foreach ( $list as $w ) {
				$set[ Text::fold( $w ) ] = true;
			}
			self::$stop[ $lang ] = $set;
		}
		return self::$stop[ $lang ];
	}

	/**
	 * Lexicon data (transition words, fluff openers, question patterns, templates).
	 */
	public static function lexicon() {
		static $lex = null;
		if ( null === $lex ) {
			$lex = include __DIR__ . '/data/lexicon.php';
		}
		return $lex;
	}
}
