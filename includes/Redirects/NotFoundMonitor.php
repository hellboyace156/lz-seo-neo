<?php
namespace HJL\AnswerReadySEO\Redirects;

use HJL\AnswerReadySEO\Aeo\AiCrawlers;
use HJL\AnswerReadySEO\Core\Installer;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregated 404 log (one row per URL).
 */
class NotFoundMonitor {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_log' ), 99 );
	}

	public static function ignored( $path ) {
		if ( preg_match( '~/(wp-content|wp-includes|wp-admin|wp-json)/|\.(map|php|ico|woff2?|ttf|eot|map|txt|xml)$~i', $path ) ) {
			return true;
		}
		foreach ( (array) Options::get( 'redirects.ignore_404', array() ) as $pattern ) {
			if ( '' !== $pattern && false !== stripos( $path, $pattern ) ) {
				return true;
			}
		}
		return false;
	}

	public static function agent_class( $ua ) {
		if ( AiCrawlers::match_ua( $ua ) ) {
			return 'ai';
		}
		if ( preg_match( '/bot|crawl|spider|slurp|fetch|monitor|curl|wget|python|scrapy/i', (string) $ua ) ) {
			return 'bot';
		}
		return 'human';
	}

	public static function maybe_log() {
		if ( ! is_404() || ! Options::get( 'redirects.monitor_404' ) ) {
			return;
		}
		$path = Redirector::request_path();
		if ( self::ignored( $path ) ) {
			return;
		}
		global $wpdb;
		$t    = Installer::table( '404_log' );
		$ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$ref  = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$ref  = $ref ? substr( preg_replace( '/[?#].*$/', '', $ref ), 0, 255 ) : '';
		$now  = current_time( 'mysql', true );
		$url  = substr( $path, 0, 2048 );
		$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare(
				"INSERT INTO {$t} (url_hash, url, referrer, agent_class, hits, first_seen, last_seen) VALUES (%s, %s, %s, %s, 1, %s, %s) ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen), referrer = IF(VALUES(referrer) <> '', VALUES(referrer), referrer)",
				md5( $url ),
				$url,
				$ref,
				self::agent_class( $ua ),
				$now,
				$now
			)
		);
	}

	public static function rows( $limit = 100, $offset = 0 ) {
		global $wpdb;
		$t = Installer::table( '404_log' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} ORDER BY hits DESC, last_seen DESC LIMIT %d OFFSET %d", (int) $limit, (int) $offset ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function count() {
		global $wpdb;
		$t = Installer::table( '404_log' );
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( Installer::table( '404_log' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	public static function clear() {
		global $wpdb;
		$t = Installer::table( '404_log' );
		$wpdb->query( "TRUNCATE TABLE {$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
