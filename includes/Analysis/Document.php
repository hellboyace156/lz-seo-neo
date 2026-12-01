<?php
namespace HJL\AnswerReadySEO\Analysis;

defined( 'ABSPATH' ) || exit;

/**
 * Parsed representation of rendered HTML used by all checks (pure PHP, DOM extension).
 */
class Document {

	/** @var array[] type: h|p|li|table|quote, text, level (for h) */
	public $blocks = array();
	/** @var array[] level, text, index (block index) */
	public $headings = array();
	/** @var array[] href, text, internal(bool), pdf(bool) */
	public $links = array();
	/** @var array[] src, alt (null when missing) */
	public $images = array();
	public $h1_count = 0;
	public $lists    = 0;
	public $tables   = 0;
	public $has_faq  = false;
	/** @var string */
	public $text = '';

	private static $inline = array( 'b', 'strong', 'em', 'i', 'span', 'small', 'u', 'mark', 'font', 'sup', 'sub', 'abbr', 'cite', 'code', 'time', 'bdi' );

	/**
	 * @param string $html Rendered HTML (fragment).
	 * @param string $host Site host, used to classify internal links.
	 * @return self
	 */
	public static function from_html( $html, $host = '' ) {
		$doc  = new self();
		$html = (string) $html;
		if ( '' === trim( $html ) ) {
			return $doc;
		}
		$dom = new \DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$xp = new \DOMXPath( $dom );

		foreach ( $xp->query( '//script|//style|//noscript|//template|//svg|//iframe|//nav|//*[contains(concat(" ",normalize-space(@class)," ")," breadcrumb ") or contains(@class,"breadcrumbs") or contains(@class,"ars-breadcrumbs")]' ) as $n ) {
			if ( $n->parentNode ) {
				$n->parentNode->removeChild( $n );
			}
		}

		$doc->h1_count = $xp->query( '//h1|//*[@role="heading"][@aria-level="1"]' )->length;
		$doc->lists    = $xp->query( '//ul|//ol' )->length;
		$doc->tables   = $xp->query( '//table' )->length;
		$doc->has_faq  = $xp->query( '//details|//*[contains(@class,"ars-faq")]|//*[contains(@class,"et_pb_toggle")]|//*[contains(@class,"et_pb_accordion")]|//*[contains(@class,"wp-block-yoast-faq-block")]|//*[contains(@class,"schema-faq")]' )->length > 0;

		foreach ( $xp->query( '//a[@href]' ) as $a ) {
			$href = trim( $a->getAttribute( 'href' ) );
			if ( '' === $href || '#' === $href[0] || 0 === stripos( $href, 'mailto:' ) || 0 === stripos( $href, 'tel:' ) || 0 === stripos( $href, 'javascript:' ) ) {
				continue;
			}
			$h        = parse_url( $href, PHP_URL_HOST );
			$internal = ( null === $h || false === $h ) ? true : ( '' !== $host && self::same_host( $h, $host ) );
			$path     = (string) parse_url( $href, PHP_URL_PATH );
			$doc->links[] = array(
				'href'     => $href,
				'text'     => Text::squish( $a->textContent ),
				'internal' => $internal,
				'pdf'      => (bool) preg_match( '/\.pdf$/i', $path ),
			);
		}
		foreach ( $xp->query( '//img' ) as $img ) {
			$src = $img->getAttribute( 'src' );
			if ( '' === $src || 0 === strpos( $src, 'data:' ) ) {
				foreach ( array( 'data-src', 'data-lazy-src', 'data-orig-src', 'data-lazy' ) as $lazy ) {
					if ( '' !== $img->getAttribute( $lazy ) ) {
						$src = $img->getAttribute( $lazy );
						break;
					}
				}
			}
			$doc->images[] = array(
				'src' => $src,
				'alt' => $img->hasAttribute( 'alt' ) ? Text::squish( $img->getAttribute( 'alt' ) ) : null,
			);
		}

		$not = 'ancestor::*[@role="heading"] or ancestor::p or ancestor::li or ancestor::h1 or ancestor::h2 or ancestor::h3 or ancestor::h4 or ancestor::h5 or ancestor::h6 or ancestor::table or ancestor::blockquote or ancestor::a or ancestor::button or ancestor::label or ancestor::option or ancestor::select or ancestor::figcaption';
		$nodes = $xp->query( '//h1|//h2|//h3|//h4|//h5|//h6|//*[@role="heading"]|//p|//li|//table|//blockquote|//text()[normalize-space() and not(' . $not . ')]' );

		$buffer = '';
		$root   = null;
		$flush  = static function () use ( &$buffer, &$doc ) {
			$t = Text::squish( $buffer );
			if ( '' !== $t && Tokenizer::count( $t ) >= 3 ) {
				$doc->blocks[] = array( 'type' => 'p', 'text' => Text::nfc( $t ), 'level' => 0 );
			}
			$buffer = '';
		};

		foreach ( $nodes as $node ) {
			if ( XML_TEXT_NODE === $node->nodeType ) {
				$r = $node->parentNode;
				while ( $r && XML_ELEMENT_NODE === $r->nodeType && in_array( strtolower( $r->nodeName ), self::$inline, true ) && $r->parentNode ) {
					$r = $r->parentNode;
				}
				if ( $root !== $r ) {
					$flush();
					$root = $r;
				}
				$buffer .= ' ' . $node->nodeValue;
				continue;
			}
			$flush();
			$root = null;
			$name = strtolower( $node->nodeName );
			if ( 'p' === $name && $xp->query( 'ancestor::li|ancestor::blockquote|ancestor::table', $node )->length ) {
				continue;
			}
			if ( 'li' === $name && $xp->query( 'ancestor::li', $node )->length ) {
				continue;
			}
			if ( 'blockquote' === $name && $xp->query( 'ancestor::blockquote', $node )->length ) {
				continue;
			}
			$text = Text::nfc( Text::squish( $node->textContent ) );
			if ( '' === $text ) {
				continue;
			}
			$lvl = 0;
			if ( preg_match( '/^h([1-6])$/', $name, $m ) ) {
				$lvl = (int) $m[1];
			} elseif ( 'heading' === $node->getAttribute( 'role' ) ) {
				$lvl = max( 1, min( 6, (int) $node->getAttribute( 'aria-level' ) ?: 2 ) );
			}
			if ( $lvl ) {
				$doc->blocks[]   = array( 'type' => 'h', 'text' => $text, 'level' => $lvl );
				$doc->headings[] = array( 'level' => $lvl, 'text' => $text, 'index' => count( $doc->blocks ) - 1 );
			} elseif ( 'li' === $name ) {
				$doc->blocks[] = array( 'type' => 'li', 'text' => $text, 'level' => 0 );
			} elseif ( 'table' === $name ) {
				$doc->blocks[] = array( 'type' => 'table', 'text' => $text, 'level' => 0 );
			} elseif ( 'blockquote' === $name ) {
				$doc->blocks[] = array( 'type' => 'quote', 'text' => $text, 'level' => 0 );
			} elseif ( Tokenizer::count( $text ) >= 2 ) {
				$doc->blocks[] = array( 'type' => 'p', 'text' => $text, 'level' => 0 );
			}
		}
		$flush();

		$parts = array();
		foreach ( $doc->blocks as $b ) {
			$parts[] = $b['text'];
		}
		$doc->text = implode( "\n", $parts );
		return $doc;
	}

	private static function same_host( $a, $b ) {
		$a = preg_replace( '/^www\./i', '', strtolower( $a ) );
		$b = preg_replace( '/^www\./i', '', strtolower( $b ) );
		return $a === $b;
	}

	/**
	 * Text of a heading's section: following blocks until a heading of the same or higher level.
	 *
	 * @param int $heading_idx Index within $this->headings.
	 * @return string
	 */
	public function section_text( $heading_idx ) {
		if ( ! isset( $this->headings[ $heading_idx ] ) ) {
			return '';
		}
		$h     = $this->headings[ $heading_idx ];
		$out   = array();
		$count = count( $this->blocks );
		for ( $i = $h['index'] + 1; $i < $count; $i++ ) {
			$b = $this->blocks[ $i ];
			if ( 'h' === $b['type'] && $b['level'] <= $h['level'] ) {
				break;
			}
			$out[] = $b['text'];
		}
		return implode( "\n", $out );
	}

	/**
	 * Paragraph blocks only (type p).
	 *
	 * @return string[]
	 */
	public function paragraphs() {
		$out = array();
		foreach ( $this->blocks as $b ) {
			if ( 'p' === $b['type'] ) {
				$out[] = $b['text'];
			}
		}
		return $out;
	}

	/**
	 * Text blocks that are prose (p, li, quote).
	 *
	 * @return string[]
	 */
	public function prose() {
		$out = array();
		foreach ( $this->blocks as $b ) {
			if ( in_array( $b['type'], array( 'p', 'li', 'quote' ), true ) ) {
				$out[] = $b['text'];
			}
		}
		return $out;
	}

	public function token_count() {
		return Tokenizer::count( $this->text );
	}
}
