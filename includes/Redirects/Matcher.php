<?php
namespace HJL\AnswerReadySEO\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * PURE redirect matching.
 */
class Matcher {

	/**
	 * Normalize a path or URL to a comparable form: leading slash, no query/fragment,
	 * no trailing slash (except root), lowercase.
	 */
	public static function normalize( $path ) {
		$path = (string) $path;
		if ( preg_match( '~^[a-z][a-z0-9+.-]*://~i', $path ) ) {
			$path = (string) parse_url( $path, PHP_URL_PATH );
		}
		$path = preg_replace( '/[?#].*$/', '', $path );
		$path = rawurldecode( $path );
		$path = '/' . ltrim( $path, '/' );
		if ( '/' !== $path ) {
			$path = rtrim( $path, '/' );
		}
		return mb_strtolower( $path, 'UTF-8' );
	}

	/**
	 * Wrap a user-entered regex (no delimiters) for preg_*. Returns null when invalid.
	 */
	public static function compile_regex( $pattern ) {
		$pattern = (string) $pattern;
		if ( '' === $pattern || strlen( $pattern ) > 250 ) {
			return null;
		}
		$re = '#' . str_replace( '#', '\\#', $pattern ) . '#iu';
		return false === @preg_match( $re, '' ) ? null : $re; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	/**
	 * Find the first matching rule.
	 *
	 * @param array[] $rules Each: source, match_type, target, status.
	 * @param string  $path  Request path (will be normalized).
	 * @return array|null    Rule with resolved 'target'.
	 */
	public static function match( array $rules, $path ) {
		$path = self::normalize( $path );
		// Exact first, then prefix (longest wins), then regex.
		foreach ( $rules as $rule ) {
			if ( 'exact' === $rule['match_type'] && self::normalize( $rule['source'] ) === $path ) {
				return $rule;
			}
		}
		$best = null;
		foreach ( $rules as $rule ) {
			if ( 'prefix' !== $rule['match_type'] ) {
				continue;
			}
			$src = self::normalize( $rule['source'] );
			if ( $path === $src || 0 === strpos( $path, rtrim( $src, '/' ) . '/' ) ) {
				if ( ! $best || strlen( $src ) > strlen( self::normalize( $best['source'] ) ) ) {
					$best = $rule;
				}
			}
		}
		if ( $best ) {
			return $best;
		}
		foreach ( $rules as $rule ) {
			if ( 'regex' !== $rule['match_type'] ) {
				continue;
			}
			$re = self::compile_regex( $rule['source'] );
			if ( $re && preg_match( $re, $path, $m ) ) {
				$target = (string) $rule['target'];
				$target = preg_replace_callback(
					'/\$(\d+)/',
					static function ( $mm ) use ( $m ) {
						return isset( $m[ (int) $mm[1] ] ) ? $m[ (int) $mm[1] ] : '';
					},
					$target
				);
				$rule['target'] = $target;
				return $rule;
			}
		}
		return null;
	}

	public static function valid_status( $s ) {
		return in_array( (int) $s, array( 301, 302, 307, 410, 451 ), true );
	}
}
