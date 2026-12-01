<?php
namespace HJL\AnswerReadySEO\Core;

use HJL\AnswerReadySEO\Aeo\AiCrawlers;
use HJL\AnswerReadySEO\Aeo\BotLogger;

defined( 'ABSPATH' ) || exit;

/**
 * Virtual-file router (no rewrite rules, no flushes): sitemaps, llms.txt, llms-full.txt, *.md, IndexNow key.
 * Runs on parse_request, so it works with any permalink structure.
 */
class Router {

	public static function init() {
		add_action( 'parse_request', array( __CLASS__, 'dispatch' ), 1 );
	}

	/**
	 * PURE: classify a request path (relative to home, no leading slash).
	 *
	 * @param string $path     Path such as "llms.txt" or "menu/steak.md".
	 * @param string $indexnow IndexNow key (empty when disabled).
	 * @return array|null
	 */
	public static function parse( $path, $indexnow = '' ) {
		$path = trim( (string) $path, '/' );
		if ( '' === $path ) {
			return null;
		}
		if ( 'sitemap_index.xml' === $path || 'sitemap.xml' === $path ) {
			return array( 'type' => 'sitemap_index' );
		}
		if ( 'ars-sitemap.xsl' === $path ) {
			return array( 'type' => 'sitemap_xsl' );
		}
		if ( preg_match( '~^([a-z0-9_\-]+?)-sitemap([0-9]*)\.xml$~', $path, $m ) ) {
			return array(
				'type' => 'sitemap',
				'name' => $m[1],
				'page' => '' === $m[2] ? 1 : max( 1, (int) $m[2] ),
			);
		}
		if ( 'llms.txt' === $path ) {
			return array( 'type' => 'llms' );
		}
		if ( 'llms-full.txt' === $path ) {
			return array( 'type' => 'llms_full' );
		}
		if ( '' !== $indexnow && $path === $indexnow . '.txt' ) {
			return array( 'type' => 'indexnow' );
		}
		if ( strlen( $path ) > 3 && '.md' === substr( $path, -3 ) && false === strpos( $path, '..' ) ) {
			return array( 'type' => 'md', 'slug' => substr( $path, 0, -3 ) );
		}
		return null;
	}

	/**
	 * Request path relative to the site root (case preserved, query stripped).
	 */
	public static function request_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parsed below.
		$path = rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( '' !== $home && 0 === strpos( $path, $home . '/' ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		return trim( $path, '/' );
	}

	public static function dispatch() {
		if ( is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}
		$key   = Options::get( 'indexnow.enabled' ) ? (string) Options::get( 'indexnow.key' ) : '';
		$route = self::parse( self::request_path(), $key );
		if ( ! $route ) {
			return;
		}
		$handled = false;
		switch ( $route['type'] ) {
			case 'sitemap_index':
			case 'sitemap':
			case 'sitemap_xsl':
				$handled = \HJL\AnswerReadySEO\Sitemap\Sitemap::serve( $route );
				break;
			case 'llms':
			case 'llms_full':
				$handled = \HJL\AnswerReadySEO\Aeo\LlmsService::serve( 'llms_full' === $route['type'] );
				break;
			case 'md':
				$handled = \HJL\AnswerReadySEO\Aeo\MarkdownEndpoint::serve( $route['slug'] );
				break;
			case 'indexnow':
				self::send( $key, 'text/plain; charset=utf-8', 200, array( 'X-Robots-Tag' => 'noindex' ), false );
				$handled = true;
				break;
		}
		if ( $handled ) {
			exit;
		}
	}

	/**
	 * Send a response body with caching headers and optional bot logging, then return (caller exits).
	 *
	 * @param string $body    Body.
	 * @param string $type    Content-Type.
	 * @param int    $status  HTTP status.
	 * @param array  $headers Extra headers.
	 * @param bool   $log     Log AI bot hits.
	 */
	public static function send( $body, $type, $status = 200, array $headers = array(), $log = true ) {
		if ( $log && Options::get( 'aeo.bot_logging' ) ) {
			$ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$bot = '' !== $ua ? AiCrawlers::match_ua( $ua ) : '';
			if ( $bot ) {
				BotLogger::log( $bot, '/' . self::request_path(), $status );
			}
		}
		status_header( $status );
		header( 'Content-Type: ' . $type );
		$etag = '"' . md5( $body ) . '"';
		if ( 200 === $status ) {
			header( 'ETag: ' . $etag );
			header( 'Cache-Control: public, max-age=3600' );
			$inm = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? trim( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( $inm === $etag ) {
				status_header( 304 );
				return;
			}
		} else {
			nocache_headers();
		}
		foreach ( $headers as $k => $v ) {
			header( $k . ': ' . $v );
		}
		header( 'X-Content-Type-Options: nosniff' );
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'HEAD' === $_SERVER['REQUEST_METHOD'] ) {
			return;
		}
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text / XML generated by the plugin and escaped upstream.
	}
}
