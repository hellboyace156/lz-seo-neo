<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Short-lived signed token that lets our own loopback request render any post (including drafts,
 * so page-builder and custom-theme pages can be analysed before they are published).
 */
class RenderToken {

	const TTL = 300;

	/** PURE: build a token "expires.hmac". */
	public static function make( $post_id, $secret, $now ) {
		$exp = (int) $now + self::TTL;
		return $exp . '.' . hash_hmac( 'sha256', (int) $post_id . '|' . $exp, (string) $secret );
	}

	/** PURE: validate a token for a post. */
	public static function valid( $token, $post_id, $secret, $now ) {
		$parts = explode( '.', (string) $token, 2 );
		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) || (int) $parts[0] < (int) $now ) {
			return false;
		}
		$calc = hash_hmac( 'sha256', (int) $post_id . '|' . (int) $parts[0], (string) $secret );
		return hash_equals( $calc, $parts[1] );
	}

	public static function init() {
		add_action( 'pre_get_posts', array( __CLASS__, 'allow_unpublished' ), 1 );
		add_filter( 'redirect_canonical', array( __CLASS__, 'no_redirect' ) );
	}

	public static function for_post( $post_id ) {
		return self::make( $post_id, wp_salt( 'auth' ), time() );
	}

	/** Token present and valid for the queried post id (reads the query vars only). */
	private static function request_id() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- signed token, not a nonce.
		if ( empty( $_GET['ars_render'] ) || empty( $_GET['ars_pid'] ) ) {
			return 0;
		}
		$id    = (int) $_GET['ars_pid'];
		$token = sanitize_text_field( wp_unslash( $_GET['ars_render'] ) );
		// phpcs:enable
		return self::valid( $token, $id, wp_salt( 'auth' ), time() ) ? $id : 0;
	}

	public static function allow_unpublished( $q ) {
		if ( ! $q->is_main_query() || is_admin() ) {
			return;
		}
		$id = self::request_id();
		if ( ! $id ) {
			return;
		}
		$q->set( 'p', $id );
		$q->set( 'post_type', 'any' );
		$q->set( 'post_status', array( 'publish', 'draft', 'pending', 'future', 'private' ) );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		add_filter( 'wp_robots', static function ( $r ) {
			$r['noindex'] = true;
			return $r;
		} );
	}

	public static function no_redirect( $url ) {
		return self::request_id() ? false : $url;
	}
}
