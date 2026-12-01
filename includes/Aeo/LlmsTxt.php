<?php
namespace HJL\AnswerReadySEO\Aeo;

defined( 'ABSPATH' ) || exit;

/**
 * llms.txt generation. format() is PURE (llmstxt.org layout):
 * H1 title, blockquote summary, optional paragraph, H2 sections of markdown link lists,
 * with an "Optional" section last.
 */
class LlmsTxt {

	/**
	 * @param array $site     name, summary, intro.
	 * @param array $sections List of [ title, items[] ]; item = [ title, url, note ].
	 * @return string
	 */
	public static function format( array $site, array $sections ) {
		$name    = self::clean( isset( $site['name'] ) ? $site['name'] : 'Website' );
		$summary = self::clean( isset( $site['summary'] ) ? $site['summary'] : '' );
		$intro   = isset( $site['intro'] ) ? trim( (string) $site['intro'] ) : '';

		$out = '# ' . ( '' !== $name ? $name : 'Website' ) . "\n";
		if ( '' !== $summary ) {
			$out .= "\n> " . $summary . "\n";
		}
		if ( '' !== $intro ) {
			$out .= "\n" . preg_replace( '/\r\n?/', "\n", $intro ) . "\n";
		}

		$optional = null;
		foreach ( $sections as $sec ) {
			if ( empty( $sec['items'] ) ) {
				continue;
			}
			if ( isset( $sec['title'] ) && 'Optional' === $sec['title'] ) {
				$optional = $sec;
				continue;
			}
			$out .= self::section( $sec );
		}
		if ( $optional ) {
			$out .= self::section( $optional );
		}
		return rtrim( $out ) . "\n";
	}

	private static function section( array $sec ) {
		$out = "\n## " . self::clean( $sec['title'] ) . "\n";
		foreach ( $sec['items'] as $it ) {
			$title = str_replace( array( '[', ']' ), array( '\\[', '\\]' ), self::clean( $it['title'] ) );
			$line  = '- [' . $title . '](' . trim( $it['url'] ) . ')';
			$note  = isset( $it['note'] ) ? self::clean( $it['note'] ) : '';
			if ( '' !== $note ) {
				$line .= ': ' . $note;
			}
			$out .= $line . "\n";
		}
		return $out;
	}

	private static function clean( $s ) {
		$s = preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string) $s );
		return trim( preg_replace( '/\s+/u', ' ', $s ) );
	}
}
