<?php
namespace HJL\AnswerReadySEO\Aeo;

defined( 'ABSPATH' ) || exit;

/**
 * PURE HTML -> Markdown converter (DOM based).
 */
class Markdown {

	private static $drop = array( 'script', 'style', 'iframe', 'form', 'svg', 'nav', 'noscript', 'template', 'button', 'select', 'input', 'textarea' );

	/**
	 * @param string $html     HTML fragment.
	 * @param string $base_url Used to absolutize relative URLs.
	 * @return string
	 */
	public static function convert( $html, $base_url = '' ) {
		$html = (string) $html;
		if ( '' === trim( $html ) ) {
			return '';
		}
		$dom  = new \DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $body ) {
			return '';
		}
		$md = self::children( $body, $base_url, 0 );
		$md = preg_replace( '/[ \t]+\n/', "\n", $md );
		$md = preg_replace( "/\n{3,}/", "\n\n", $md );
		return trim( $md ) . "\n";
	}

	private static function children( \DOMNode $node, $base, $depth ) {
		$out = '';
		foreach ( $node->childNodes as $child ) {
			$out .= self::node( $child, $base, $depth );
		}
		return $out;
	}

	private static function inline( \DOMNode $node, $base ) {
		$s = self::children( $node, $base, 0 );
		return trim( preg_replace( '/\s+/u', ' ', $s ) );
	}

	private static function node( \DOMNode $n, $base, $depth ) {
		if ( XML_TEXT_NODE === $n->nodeType ) {
			return preg_replace( '/\s+/u', ' ', $n->nodeValue );
		}
		if ( XML_ELEMENT_NODE !== $n->nodeType ) {
			return '';
		}
		$name = strtolower( $n->nodeName );
		if ( in_array( $name, self::$drop, true ) ) {
			return '';
		}
		switch ( $name ) {
			case 'h1':
			case 'h2':
			case 'h3':
			case 'h4':
			case 'h5':
			case 'h6':
				$t = self::inline( $n, $base );
				return '' === $t ? '' : "\n\n" . str_repeat( '#', (int) $name[1] ) . ' ' . $t . "\n\n";
			case 'p':
			case 'div':
			case 'section':
			case 'article':
			case 'main':
			case 'figure':
			case 'figcaption':
			case 'address':
				$t = trim( self::children( $n, $base, $depth ) );
				return '' === $t ? '' : "\n\n" . $t . "\n\n";
			case 'br':
				return "  \n";
			case 'hr':
				return "\n\n---\n\n";
			case 'strong':
			case 'b':
				$t = self::inline( $n, $base );
				return '' === $t ? '' : '**' . $t . '**';
			case 'em':
			case 'i':
				$t = self::inline( $n, $base );
				return '' === $t ? '' : '*' . $t . '*';
			case 'code':
				return '`' . trim( $n->textContent ) . '`';
			case 'pre':
				return "\n\n```\n" . trim( $n->textContent ) . "\n```\n\n";
			case 'a':
				$href = trim( $n->getAttribute( 'href' ) );
				$t    = self::inline( $n, $base );
				if ( '' === $href || '#' === $href[0] || 0 === stripos( $href, 'javascript:' ) ) {
					return $t;
				}
				if ( '' === $t ) {
					return '';
				}
				return '[' . str_replace( array( '[', ']' ), array( '\\[', '\\]' ), $t ) . '](' . self::abs( $href, $base ) . ')';
			case 'img':
				$src = $n->getAttribute( 'src' );
				if ( '' === $src ) {
					$src = $n->getAttribute( 'data-src' );
				}
				return '' === $src ? '' : '![' . trim( $n->getAttribute( 'alt' ) ) . '](' . self::abs( $src, $base ) . ')';
			case 'ul':
			case 'ol':
				return self::lst( $n, $base, $depth, 'ol' === $name );
			case 'blockquote':
				$t = trim( self::children( $n, $base, $depth ) );
				if ( '' === $t ) {
					return '';
				}
				return "\n\n> " . str_replace( "\n", "\n> ", $t ) . "\n\n";
			case 'table':
				return self::table( $n, $base );
			default:
				return self::children( $n, $base, $depth );
		}
	}

	private static function lst( \DOMNode $n, $base, $depth, $ordered ) {
		$out = '';
		$i   = 1;
		foreach ( $n->childNodes as $li ) {
			if ( XML_ELEMENT_NODE !== $li->nodeType || 'li' !== strtolower( $li->nodeName ) ) {
				continue;
			}
			$text   = '';
			$nested = '';
			foreach ( $li->childNodes as $c ) {
				if ( XML_ELEMENT_NODE === $c->nodeType && in_array( strtolower( $c->nodeName ), array( 'ul', 'ol' ), true ) ) {
					$nested .= self::lst( $c, $base, $depth + 1, 'ol' === strtolower( $c->nodeName ) );
				} else {
					$text .= self::node( $c, $base, $depth + 1 );
				}
			}
			$text   = trim( preg_replace( '/\s+/u', ' ', $text ) );
			$marker = $ordered ? ( $i++ ) . '.' : '-';
			$out   .= str_repeat( '  ', $depth ) . $marker . ' ' . $text . "\n" . $nested;
		}
		return $depth > 0 ? $out : "\n\n" . $out . "\n";
	}

	private static function table( \DOMNode $table, $base ) {
		$rows = array();
		foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
			$cells = array();
			foreach ( $tr->childNodes as $cell ) {
				if ( XML_ELEMENT_NODE === $cell->nodeType && in_array( strtolower( $cell->nodeName ), array( 'td', 'th' ), true ) ) {
					$cells[] = str_replace( '|', '\\|', self::inline( $cell, $base ) );
				}
			}
			if ( $cells ) {
				$rows[] = $cells;
			}
		}
		if ( ! $rows ) {
			return '';
		}
		$cols = max( array_map( 'count', $rows ) );
		$out  = "\n\n";
		foreach ( $rows as $i => $cells ) {
			$cells = array_pad( $cells, $cols, '' );
			$out  .= '| ' . implode( ' | ', $cells ) . " |\n";
			if ( 0 === $i ) {
				$out .= '|' . str_repeat( ' --- |', $cols ) . "\n";
			}
		}
		return $out . "\n";
	}

	private static function abs( $url, $base ) {
		$url = trim( $url );
		if ( '' === $base || preg_match( '~^(?:[a-z][a-z0-9+.-]*:|//)~i', $url ) ) {
			return $url;
		}
		$p = parse_url( $base );
		if ( empty( $p['scheme'] ) || empty( $p['host'] ) ) {
			return $url;
		}
		$root = $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
		if ( '/' === $url[0] ) {
			return $root . $url;
		}
		$dir = isset( $p['path'] ) ? preg_replace( '~/[^/]*$~', '/', $p['path'] ) : '/';
		return $root . $dir . $url;
	}
}
