<?php
namespace HJL\AnswerReadySEO\Frontend;

use HJL\AnswerReadySEO\Core\Compat;
use HJL\AnswerReadySEO\Core\Context;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Title, meta description, robots, canonical, verification tags and AI alternates.
 */
class Head {

	public static function init() {
		if ( Compat::owns( 'meta' ) ) {
			add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ), 15 );
			add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 20 );
			remove_action( 'wp_head', 'rel_canonical' );
		}
		add_action( 'wp_head', array( __CLASS__, 'output' ), 1 );
	}

	public static function title( $title ) {
		$ctx = Context::get();
		if ( 'other' === $ctx['kind'] ) {
			return $title;
		}
		$t = Meta::title( $ctx );
		return '' !== $t ? $t : $title;
	}

	public static function robots( $robots ) {
		$ctx = Context::get();
		$r   = Meta::robots( $ctx );
		if ( $r['noindex'] ) {
			$robots['noindex'] = true;
			unset( $robots['max-image-preview'] );
		}
		if ( $r['nofollow'] ) {
			$robots['nofollow'] = true;
		}
		foreach ( $r['extra'] as $k => $v ) {
			$robots[ $k ] = $v;
		}
		// Per-post advanced directives.
		if ( 'singular' === $ctx['kind'] && $ctx['post'] ) {
			$adv = get_post_meta( $ctx['post']->ID, '_ars_robots_adv', true );
			if ( is_array( $adv ) ) {
				foreach ( array( 'noimageindex', 'nosnippet', 'noarchive' ) as $d ) {
					if ( ! empty( $adv[ $d ] ) ) {
						$robots[ $d ] = true;
					}
				}
			}
		}
		return $robots;
	}

	public static function output() {
		if ( ! apply_filters( 'ars_output_enabled', true ) ) {
			return;
		}
		$ctx = Context::get();
		echo "\n<!-- Lz SEO Neo " . esc_html( ARS_VERSION ) . " -->\n";
		if ( Compat::owns( 'meta' ) && 'other' !== $ctx['kind'] ) {
			$desc = Meta::description( $ctx );
			if ( '' !== $desc ) {
				echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
			}
		}
		if ( Compat::owns( 'canonical' ) && 'other' !== $ctx['kind'] ) {
			$canon = Meta::canonical( $ctx );
			if ( '' !== $canon ) {
				echo '<link rel="canonical" href="' . esc_url( $canon ) . '">' . "\n";
			}
		}
		if ( Compat::owns( 'verification' ) ) {
			self::verification();
		}
		if ( Options::get( 'aeo.md_enabled' ) && 'singular' === $ctx['kind'] && $ctx['post'] ) {
			$md = \HJL\AnswerReadySEO\Aeo\MarkdownEndpoint::url_for_post( $ctx['post'] );
			if ( '' !== $md ) {
				echo '<link rel="alternate" type="text/markdown" href="' . esc_url( $md ) . '">' . "\n";
			}
		}
		echo "<!-- / Lz SEO Neo -->\n";
	}

	private static function verification() {
		$v    = Options::get( 'verification' );
		$map  = array(
			'google'    => 'google-site-verification',
			'bing'      => 'msvalidate.01',
			'yandex'    => 'yandex-verification',
			'baidu'     => 'baidu-site-verification',
			'pinterest' => 'p:domain_verify',
			'facebook'  => 'facebook-domain-verification',
		);
		if ( ! is_front_page() ) {
			return;
		}
		foreach ( $map as $key => $name ) {
			if ( ! empty( $v[ $key ] ) ) {
				echo '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( $v[ $key ] ) . '">' . "\n";
			}
		}
		foreach ( (array) $v['custom'] as $row ) {
			if ( ! empty( $row['name'] ) && ! empty( $row['content'] ) ) {
				echo '<meta name="' . esc_attr( $row['name'] ) . '" content="' . esc_attr( $row['content'] ) . '">' . "\n";
			}
		}
	}
}
