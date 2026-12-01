<?php
namespace HJL\AnswerReadySEO\Redirects;

use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end redirect handler and automatic redirect on slug / parent change.
 */
class Redirector {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 0 );
		add_action( 'post_updated', array( __CLASS__, 'on_post_updated' ), 10, 3 );
	}

	/**
	 * Request path relative to the site home (supports subdirectory installs).
	 */
	public static function request_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- normalized below.
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home = rtrim( $home, '/' );
		if ( '' !== $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		return Matcher::normalize( $path );
	}

	public static function handle() {
		if ( is_admin() || is_customize_preview() || ( isset( $_SERVER['REQUEST_METHOD'] ) && ! in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) ) {
			return;
		}
		$map = RedirectRepository::map();
		if ( empty( $map['exact'] ) && empty( $map['prefix'] ) && empty( $map['regex'] ) ) {
			return;
		}
		$path = self::request_path();
		$hit  = null;
		$key  = md5( $path );
		if ( isset( $map['exact'][ $key ] ) ) {
			$hit = $map['exact'][ $key ];
		} else {
			$rules = $map['prefix'];
			if ( is_404() || Options::get( 'redirects.regex_all' ) ) {
				$rules = array_merge( $rules, $map['regex'] );
			}
			if ( $rules ) {
				$hit = Matcher::match( $rules, $path );
			}
		}
		if ( ! $hit ) {
			return;
		}
		$status = (int) $hit['status'];
		if ( isset( $hit['id'] ) ) {
			RedirectRepository::hit( $hit['id'] );
		}
		if ( in_array( $status, array( 410, 451 ), true ) ) {
			status_header( $status );
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 410 === $status ? 'Gone' : 'Unavailable for legal reasons';
			exit;
		}
		$target = (string) $hit['target'];
		if ( '' === $target ) {
			return;
		}
		if ( '/' === $target[0] ) {
			$target = home_url( $target );
		}
		// Avoid redirecting to the same URL.
		if ( Matcher::normalize( $target ) === $path && ! preg_match( '~^https?://(?!' . preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '~' ) . ')~i', $target ) ) {
			return;
		}
		wp_redirect( $target, $status, 'Lz SEO Neo' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- targets are set by administrators.
		exit;
	}

	/**
	 * Create a 301 when a published post's URL changes.
	 *
	 * @param int      $post_id     ID.
	 * @param \WP_Post $post_after  After.
	 * @param \WP_Post $post_before Before.
	 */
	public static function on_post_updated( $post_id, $post_after, $post_before ) {
		if ( ! Options::get( 'redirects.auto_slug' ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( 'publish' !== $post_after->post_status || 'publish' !== $post_before->post_status ) {
			return;
		}
		$pto = get_post_type_object( $post_after->post_type );
		if ( ! $pto || ! $pto->public || 'attachment' === $post_after->post_type ) {
			return;
		}
		if ( $post_after->post_name === $post_before->post_name && (int) $post_after->post_parent === (int) $post_before->post_parent ) {
			return;
		}
		$old = get_permalink( $post_before );
		$new = get_permalink( $post_after );
		if ( ! $old || ! $new || $old === $new ) {
			return;
		}
		$old_path = Matcher::normalize( (string) wp_parse_url( $old, PHP_URL_PATH ) );
		$new_path = Matcher::normalize( (string) wp_parse_url( $new, PHP_URL_PATH ) );
		if ( $old_path === $new_path || '/' === $old_path ) {
			return;
		}
		RedirectRepository::delete_source( $new_path );
		RedirectRepository::save( $old_path, $new, 301, 'exact', 'auto-slug', 'Automatic: URL changed' );
	}
}
