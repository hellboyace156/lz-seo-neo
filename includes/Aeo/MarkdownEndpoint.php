<?php
namespace HJL\AnswerReadySEO\Aeo;

use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Core\RenderService;
use HJL\AnswerReadySEO\Core\Router;
use HJL\AnswerReadySEO\Frontend\Meta;

defined( 'ABSPATH' ) || exit;

/**
 * Clean Markdown version of any public post at "<permalink>.md" (experimental AEO feature).
 */
class MarkdownEndpoint {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'link_header' ), 2 );
	}

	/**
	 * Advertise the Markdown alternate in an HTTP Link header.
	 */
	public static function link_header() {
		if ( ! is_singular() || headers_sent() ) {
			return;
		}
		$post = get_queried_object();
		$url  = $post instanceof \WP_Post ? self::url_for_post( $post ) : '';
		if ( '' !== $url ) {
			header( 'Link: <' . esc_url_raw( $url ) . '>; rel="alternate"; type="text/markdown"', false );
		}
	}

	public static function eligible( $post ) {
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return false;
		}
		$pto = get_post_type_object( $post->post_type );
		if ( ! $pto || ! $pto->public || 'attachment' === $post->post_type ) {
			return false;
		}
		if ( '1' === (string) get_post_meta( $post->ID, '_ars_md_off', true ) || '1' === (string) get_post_meta( $post->ID, '_ars_noindex', true ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Markdown URL for a post, or '' when unavailable.
	 */
	public static function url_for_post( $post ) {
		if ( ! Options::get( 'aeo.md_enabled' ) || ! get_option( 'permalink_structure' ) || ! self::eligible( $post ) ) {
			return '';
		}
		$front = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === (int) $post->ID;
		if ( $front ) {
			return home_url( '/index.md' );
		}
		$link = get_permalink( $post );
		if ( ! $link || false !== strpos( $link, '?' ) ) {
			return '';
		}
		return untrailingslashit( $link ) . '.md';
	}

	/**
	 * Full Markdown document for a post.
	 */
	public static function markdown_for_post( $post ) {
		$key = 'ars_md_' . $post->ID . '_' . md5( $post->post_modified_gmt . '|' . Options::cache_ver() . '|' . ARS_VERSION );
		$md  = get_transient( $key );
		if ( false !== $md ) {
			return (string) $md;
		}
		$r    = RenderService::html( $post );
		$body = Markdown::convert( $r['html'], get_permalink( $post ) );
		$desc = (string) get_post_meta( $post->ID, '_ars_desc', true );
		$desc = '' !== $desc ? $desc : Meta::excerpt( $post, 200 );
		$md   = '# ' . trim( wp_strip_all_tags( get_the_title( $post ) ) ) . "\n\n";
		if ( '' !== $desc ) {
			$md .= '> ' . trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $desc ) ) ) . "\n\n";
		}
		$md .= $body . "\n\nSource: " . get_permalink( $post ) . "\n";
		$md  = apply_filters( 'ars_markdown', $md, $post );
		set_transient( $key, $md, DAY_IN_SECONDS );
		return $md;
	}

	/**
	 * Router entry. @return bool handled.
	 */
	public static function serve( $slug ) {
		if ( ! Options::get( 'aeo.md_enabled' ) ) {
			return false;
		}
		$slug = trim( (string) $slug, '/' );
		if ( 'index' === $slug && 'page' === get_option( 'show_on_front' ) ) {
			$id = (int) get_option( 'page_on_front' );
		} else {
			$id = (int) url_to_postid( home_url( '/' . $slug . '/' ) );
		}
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || ! self::eligible( $post ) ) {
			return false;
		}
		$md = self::markdown_for_post( $post );
		Router::send(
			$md,
			'text/markdown; charset=UTF-8',
			200,
			array(
				'X-Robots-Tag' => 'noindex, follow',
				'Link'         => '<' . esc_url_raw( get_permalink( $post ) ) . '>; rel="canonical"',
			)
		);
		return true;
	}
}
