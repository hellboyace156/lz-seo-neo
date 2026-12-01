<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Produces the HTML we analyse / convert to Markdown.
 *
 * Modes (general.render_mode):
 *  - content: run the content through the_content filters only (fast; no theme wrapper).
 *  - live:    fetch the published URL by loopback (sees page-builder output such as Divi); falls back to content.
 *  - auto:    live for published posts when the content contains builder markup, otherwise content.
 */
class RenderService {

	/**
	 * Main-content HTML for a post.
	 *
	 * @param \WP_Post    $post    Post.
	 * @param string|null $content Unsaved editor content (analysis of dirty state). Null = saved content.
	 * @param string|null $mode    Override mode.
	 * @return array{html:string,mode:string}
	 */
	public static function html( $post, $content = null, $mode = null ) {
		$mode = $mode ? $mode : Options::get( 'general.render_mode', 'auto' );
		$raw  = null === $content ? (string) $post->post_content : (string) $content;

		$use_live = false;
		if ( null === $content && 'content' !== $mode && ! in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			$use_live = 'live' === $mode || self::needs_live( $post, $raw );
		}
		if ( $use_live ) {
			$live = self::loopback( $post );
			if ( '' !== $live ) {
				return array( 'html' => $live, 'mode' => 'live' );
			}
		}
		$html = self::filter_content( $post, $raw );
		if ( '' === trim( wp_strip_all_tags( $html ) ) && '' !== trim( $raw ) ) {
			$html = self::fallback( $raw );
			return array( 'html' => $html, 'mode' => 'fallback' );
		}
		return array( 'html' => $html, 'mode' => 'content' );
	}

	/**
	 * Builder or custom-theme page: the real content only exists in the rendered page.
	 */
	public static function needs_live( $post, $raw ) {
		if ( self::has_builder_markup( $raw ) ) {
			return true;
		}
		foreach ( array( '_et_pb_use_builder' => 'on', '_elementor_edit_mode' => 'builder', '_fl_builder_enabled' => '1', '_fusion' => '', '_bricks_page_content_2' => '', '_wpb_vc_js_status' => 'true' ) as $key => $val ) {
			$v = get_post_meta( $post->ID, $key, true );
			if ( '' !== $v && ( '' === $val || (string) $v === $val ) ) {
				return true;
			}
		}
		// Little or no text in post_content: content likely lives in custom fields or theme templates.
		return str_word_count( wp_strip_all_tags( strip_shortcodes( $raw ) ) ) < 40 && '' !== trim( $raw ) || '' === trim( $raw );
	}

	public static function has_builder_markup( $raw ) {
		return (bool) preg_match( '/\[(et_pb_|vc_|fusion_|elementor|fl_builder|section|row|col|ux_|avada|bricks)[\s\]_]/i', $raw );
	}

	/**
	 * Apply the the_content filter chain safely (do_blocks, shortcodes, wpautop…).
	 */
	public static function filter_content( $post, $raw ) {
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- required so shortcodes and blocks see the right post.
		setup_postdata( $post );
		$html = '';
		try {
			$html = (string) apply_filters( 'the_content', $raw );
		} catch ( \Throwable $e ) {
			$html = '';
		}
		wp_reset_postdata();
		return $html;
	}

	/**
	 * Regex fallback: strip shortcode tags, keep inner text.
	 */
	public static function fallback( $raw ) {
		$raw = preg_replace( '/\[\/?[a-zA-Z0-9_\-]+[^\]]*\]/', "\n", $raw );
		return wpautop( (string) $raw );
	}

	/**
	 * Fetch the rendered page and return the main content region (<main>, <article>, #main-content, or <body>).
	 */
	public static function loopback( $post ) {
		$url = 'publish' === $post->post_status ? get_permalink( $post ) : add_query_arg( 'p', $post->ID, home_url( '/' ) );
		if ( ! $url ) {
			return '';
		}
		$res = wp_remote_get(
			add_query_arg( array( 'ars_render' => RenderToken::for_post( $post->ID ), 'ars_pid' => $post->ID ), $url ),
			array(
				'timeout'     => 8,
				'redirection' => 2,
				'user-agent'  => 'LzSEONeo/' . ARS_VERSION . '; ' . home_url( '/' ),
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return '';
		}
		return self::extract_main( (string) wp_remote_retrieve_body( $res ) );
	}

	/**
	 * Pure: reduce a full HTML page to its main content region.
	 */
	public static function extract_main( $page ) {
		if ( '' === trim( $page ) || ! class_exists( '\DOMDocument' ) ) {
			return '';
		}
		$dom = new \DOMDocument();
		$old = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $page );
		libxml_clear_errors();
		libxml_use_internal_errors( $old );
		$xp = new \DOMXPath( $dom );
		foreach ( $xp->query( '//script|//style|//noscript|//template|//iframe' ) as $n ) {
			$n->parentNode->removeChild( $n );
		}
		$queries = array(
			'//*[@id="et-main-area"]//*[@id="main-content"]',
			'//*[@id="main-content"]',
			'//main',
			'//*[@id="main"]',
			'//*[@id="content"]',
			'//article',
			'//body',
		);
		foreach ( $queries as $q ) {
			$nodes = $xp->query( $q );
			if ( $nodes && $nodes->length ) {
				$node = $nodes->item( 0 );
				// Drop header/footer/nav/aside inside the region.
				$chrome = './/footer|.//nav|.//aside|.//*[@role="navigation"]|.//*[@role="contentinfo"]|.//*[@role="complementary"]|.//header[not(ancestor::article) and not(.//h1) and not(.//h2)]|.//*[@role="banner"][not(.//h1) and not(.//h2)]';
				if ( '//body' === $q ) {
					$chrome .= '|.//*[@id="header" or @id="masthead" or @id="footer" or @id="colophon" or @id="sidebar" or @id="wpadminbar" or @id="top-header" or @id="main-header" or @id="main-footer" or @id="et-top-navigation"]|.//*[contains(concat(" ",normalize-space(@class)," ")," site-header ") or contains(concat(" ",normalize-space(@class)," ")," site-footer ") or contains(concat(" ",normalize-space(@class)," ")," header-wrapper ") or contains(concat(" ",normalize-space(@class)," ")," footer-wrapper ") or contains(concat(" ",normalize-space(@class)," ")," widget-area ") or contains(concat(" ",normalize-space(@class)," ")," cookie-notice ")]';
				}
				foreach ( $xp->query( $chrome, $node ) as $junk ) {
					if ( $junk->parentNode ) {
						$junk->parentNode->removeChild( $junk );
					}
				}
				$html = '';
				foreach ( $node->childNodes as $child ) {
					$html .= $dom->saveHTML( $child );
				}
				if ( strlen( trim( wp_strip_all_tags( $html ) ) ) > 20 ) {
					return $html;
				}
			}
		}
		return '';
	}
}
