<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * PURE template engine for title / description templates (%%var%% syntax, compatible with Yoast).
 */
class Replacements {

	/**
	 * @param string $template Template with %%vars%%.
	 * @param array  $vars     name => value.
	 * @param string $sep      Separator value for %%sep%%.
	 * @return string
	 */
	public static function replace( $template, array $vars, $sep = '-' ) {
		$vars['sep'] = $sep;
		$out = preg_replace_callback(
			'/%%([a-z0-9_]+)%%/i',
			static function ( $m ) use ( $vars ) {
				$k = strtolower( $m[1] );
				return isset( $vars[ $k ] ) ? (string) $vars[ $k ] : '';
			},
			(string) $template
		);
		$out = trim( preg_replace( '/\s+/u', ' ', $out ) );
		if ( '' !== $sep ) {
			$q = preg_quote( $sep, '/' );
			// Collapse duplicated separators and trim leading/trailing ones.
			$out = preg_replace( '/(?:\s*' . $q . '\s*){2,}/u', ' ' . $sep . ' ', $out );
			$out = preg_replace( '/^\s*' . $q . '\s*|\s*' . $q . '\s*$/u', '', $out );
		}
		return trim( $out );
	}

	/**
	 * Convert Rank Math %var% to %%var%%.
	 *
	 * @param string $s Template.
	 * @return string
	 */
	public static function from_rankmath( $s ) {
		$map = array(
			'title' => 'title', 'sep' => 'sep', 'sitename' => 'sitename', 'sitedesc' => 'sitedesc', 'excerpt' => 'excerpt',
			'page' => 'page', 'category' => 'category', 'term' => 'term_title', 'name' => 'name', 'date' => 'date',
			'term_description' => 'term_description', 'pt_single' => 'pt_single', 'pt_plural' => 'pt_plural',
			'currentyear' => 'currentyear', 'search_query' => 'searchphrase', 'focuskw' => 'focuskw',
		);
		return preg_replace_callback(
			'/%([a-z_]+)%/i',
			static function ( $m ) use ( $map ) {
				$k = strtolower( $m[1] );
				return isset( $map[ $k ] ) ? '%%' . $map[ $k ] . '%%' : '';
			},
			(string) $s
		);
	}

	/**
	 * Truncate to a character length on a word boundary.
	 */
	public static function truncate( $s, $max = 155 ) {
		$s = trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
		if ( mb_strlen( $s, 'UTF-8' ) <= $max ) {
			return $s;
		}
		$cut = mb_substr( $s, 0, $max, 'UTF-8' );
		$sp  = mb_strrpos( $cut, ' ', 0, 'UTF-8' );
		if ( false !== $sp && $sp > $max * 0.6 ) {
			$cut = mb_substr( $cut, 0, $sp, 'UTF-8' );
		}
		return rtrim( $cut, " ,;:-–—" ) . '…';
	}
}
