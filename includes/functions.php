<?php
defined( 'ABSPATH' ) || exit;

/**
 * Public template tags.
 */

/**
 * Print or return the breadcrumb trail.
 *
 * @param bool $echo Echo the markup (default) or return it.
 * @return string
 */
function ars_breadcrumbs( $echo = true ) {
	$html = \HJL\AnswerReadySEO\Frontend\Breadcrumbs::render();
	if ( $echo ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in renderer.
		return '';
	}
	return $html;
}

/**
 * Read a stored SEO meta value for a post.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Key without the _ars_ prefix (title, desc, focus_kw ...).
 * @return mixed
 */
function ars_get_meta( $post_id, $key ) {
	return get_post_meta( (int) $post_id, '_ars_' . sanitize_key( $key ), true );
}

/**
 * Alias of ars_breadcrumbs() for theme templates.
 *
 * @param bool $echo Echo or return.
 * @return string
 */
function lz_seo_breadcrumbs( $echo = true ) {
	return ars_breadcrumbs( $echo );
}
