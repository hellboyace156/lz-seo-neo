<?php
namespace HJL\AnswerReadySEO\Frontend;

use HJL\AnswerReadySEO\Core\Compat;
use HJL\AnswerReadySEO\Core\Context;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Open Graph and Twitter/X cards.
 */
class Social {

	public static function init() {
		if ( Compat::owns( 'social' ) && Options::get( 'social.og_enabled' ) ) {
			add_action( 'wp_head', array( __CLASS__, 'output' ), 2 );
		}
	}

	private static function tag( $prop, $value, $attr = 'property' ) {
		if ( '' === (string) $value ) {
			return;
		}
		echo '<meta ' . esc_attr( $attr ) . '="' . esc_attr( $prop ) . '" content="' . esc_attr( $value ) . '">' . "\n";
	}

	public static function output() {
		$ctx = Context::get();
		if ( 'other' === $ctx['kind'] || '404' === $ctx['kind'] ) {
			return;
		}
		$post  = $ctx['post'];
		$title = Meta::title( $ctx );
		$desc  = Meta::description( $ctx );
		$type  = 'website';
		if ( 'singular' === $ctx['kind'] && $post ) {
			$ot = (string) get_post_meta( $post->ID, '_ars_og_title', true );
			$od = (string) get_post_meta( $post->ID, '_ars_og_desc', true );
			$title = '' !== $ot ? $ot : $title;
			$desc  = '' !== $od ? $od : $desc;
			$type  = 'post' === $post->post_type ? 'article' : 'website';
		}
		$url = Meta::canonical( $ctx );
		if ( '' === $url ) {
			$url = home_url( add_query_arg( array() ) );
		}
		self::tag( 'og:locale', str_replace( '-', '_', get_locale() ) );
		self::tag( 'og:type', $type );
		self::tag( 'og:title', $title );
		self::tag( 'og:description', $desc );
		self::tag( 'og:url', $url );
		self::tag( 'og:site_name', Meta::site_name() );
		$img = Meta::image( $ctx );
		if ( $img ) {
			self::tag( 'og:image', $img['url'] );
			if ( $img['width'] ) {
				self::tag( 'og:image:width', (string) $img['width'] );
				self::tag( 'og:image:height', (string) $img['height'] );
			}
		}
		if ( 'article' === $type && $post ) {
			self::tag( 'article:published_time', get_post_time( 'c', true, $post ) );
			self::tag( 'article:modified_time', get_post_modified_time( 'c', true, $post ) );
		}
		$fb = (string) Options::get( 'social.fb_app_id' );
		self::tag( 'fb:app_id', $fb );

		// Twitter / X.
		$tt = $title;
		$td = $desc;
		if ( 'singular' === $ctx['kind'] && $post ) {
			$x1 = (string) get_post_meta( $post->ID, '_ars_tw_title', true );
			$x2 = (string) get_post_meta( $post->ID, '_ars_tw_desc', true );
			$tt = '' !== $x1 ? $x1 : $tt;
			$td = '' !== $x2 ? $x2 : $td;
		}
		self::tag( 'twitter:card', $img ? Options::get( 'social.twitter_card' ) : 'summary', 'name' );
		self::tag( 'twitter:title', $tt, 'name' );
		self::tag( 'twitter:description', $td, 'name' );
		if ( $img ) {
			self::tag( 'twitter:image', $img['url'], 'name' );
		}
		$site = ltrim( (string) Options::get( 'social.twitter_site' ), '@' );
		if ( '' !== $site ) {
			self::tag( 'twitter:site', '@' . $site, 'name' );
		}
	}
}
