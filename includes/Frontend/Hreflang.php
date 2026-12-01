<?php
namespace HJL\AnswerReadySEO\Frontend;

use HJL\AnswerReadySEO\Core\Compat;
use HJL\AnswerReadySEO\Core\Context;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Manual hreflang pairs (EN/VI). Turns itself off when WPML or Polylang is active.
 */
class Hreflang {

	public static function init() {
		if ( Options::get( 'hreflang.enabled' ) && Compat::owns( 'hreflang' ) ) {
			add_action( 'wp_head', array( __CLASS__, 'output' ), 3 );
		}
	}

	/**
	 * Normalise a language code: en, vi, en-US, x-default.
	 */
	public static function clean_lang( $l ) {
		$l = trim( (string) $l );
		if ( 'x-default' === strtolower( $l ) ) {
			return 'x-default';
		}
		return preg_match( '/^[a-z]{2,3}([-_][A-Za-z]{2,4})?$/', $l ) ? str_replace( '_', '-', $l ) : '';
	}

	public static function pairs( $post_id ) {
		$raw = get_post_meta( $post_id, '_ars_hreflang', true );
		$out = array();
		if ( is_array( $raw ) ) {
			foreach ( $raw as $lang => $url ) {
				$lang = self::clean_lang( $lang );
				$url  = esc_url_raw( (string) $url );
				if ( '' !== $lang && '' !== $url ) {
					$out[ $lang ] = $url;
				}
			}
		}
		return $out;
	}

	public static function output() {
		$ctx = Context::get();
		if ( 'singular' !== $ctx['kind'] || ! $ctx['post'] ) {
			return;
		}
		$pairs = self::pairs( $ctx['post']->ID );
		if ( ! $pairs ) {
			return;
		}
		$self_lang = self::clean_lang( (string) get_post_meta( $ctx['post']->ID, '_ars_content_lang', true ) );
		if ( '' === $self_lang || 'auto' === $self_lang ) {
			$self_lang = self::clean_lang( get_locale() );
		}
		if ( '' !== $self_lang && ! isset( $pairs[ $self_lang ] ) ) {
			$pairs[ $self_lang ] = get_permalink( $ctx['post'] );
		}
		if ( Options::get( 'hreflang.xdefault' ) && ! isset( $pairs['x-default'] ) ) {
			$first = reset( $pairs );
			$pairs['x-default'] = isset( $pairs['en'] ) ? $pairs['en'] : $first;
		}
		foreach ( $pairs as $lang => $url ) {
			echo '<link rel="alternate" hreflang="' . esc_attr( $lang ) . '" href="' . esc_url( $url ) . '">' . "\n";
		}
	}
}
