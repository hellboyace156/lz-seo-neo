<?php
namespace HJL\AnswerReadySEO\Aeo;

use HJL\AnswerReadySEO\Core\Installer;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * AI bot visit logger. Stores a daily aggregate per (bot, path, status): no IP, no full user agent,
 * no query string. Counts are a lower bound when pages are served from a page cache.
 */
class BotLogger {

	public static function init() {
		if ( Options::get( 'aeo.bot_logging' ) ) {
			add_action( 'template_redirect', array( __CLASS__, 'maybe_log' ), 1 );
		}
	}

	public static function maybe_log() {
		if ( is_admin() ) {
			return;
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only used for token matching.
		if ( '' === $ua ) {
			return;
		}
		$bot = AiCrawlers::match_ua( $ua );
		if ( ! $bot ) {
			return;
		}
		$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		self::log( $bot, $path, is_404() ? 404 : 200 );
	}

	/**
	 * Record one hit (also used by the Router for llms.txt / .md / sitemap requests).
	 */
	public static function log( $bot, $path, $status = 200 ) {
		global $wpdb;
		$t    = Installer::table( 'bot_hits' );
		$path = substr( '/' . ltrim( (string) $path, '/' ), 0, 255 );
		$now  = current_time( 'mysql', true );
		$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare(
				"INSERT INTO {$t} (day, bot, path_hash, path, status, hits, last_seen) VALUES (%s, %s, %s, %s, %d, 1, %s) ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen)",
				gmdate( 'Y-m-d' ),
				substr( $bot, 0, 40 ),
				md5( $path ),
				$path,
				(int) $status,
				$now
			)
		);
	}

	/**
	 * Hits per bot over the last N days.
	 */
	public static function totals( $days = 30 ) {
		global $wpdb;
		$t = Installer::table( 'bot_hits' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT bot, SUM(hits) AS hits, MAX(last_seen) AS last_seen FROM {$t} WHERE day >= %s GROUP BY bot ORDER BY hits DESC", gmdate( 'Y-m-d', time() - (int) $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Hits per day (all bots) for charts.
	 */
	public static function daily( $days = 30 ) {
		global $wpdb;
		$t = Installer::table( 'bot_hits' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(hits) AS hits FROM {$t} WHERE day >= %s GROUP BY day ORDER BY day ASC", gmdate( 'Y-m-d', time() - (int) $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function top_paths( $days = 30, $bot = '', $limit = 25 ) {
		global $wpdb;
		$t      = Installer::table( 'bot_hits' );
		$params = array( gmdate( 'Y-m-d', time() - (int) $days * DAY_IN_SECONDS ) );
		$where  = 'day >= %s';
		if ( '' !== $bot ) {
			$where   .= ' AND bot = %s';
			$params[] = $bot;
		}
		$params[] = (int) $limit;
		return $wpdb->get_results( $wpdb->prepare( "SELECT bot, path, status, SUM(hits) AS hits FROM {$t} WHERE {$where} GROUP BY bot, path, status ORDER BY hits DESC LIMIT %d", $params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function fetched_special( $days = 90 ) {
		global $wpdb;
		$t = Installer::table( 'bot_hits' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT bot, path, SUM(hits) AS hits FROM {$t} WHERE day >= %s AND (path = '/llms.txt' OR path = '/llms-full.txt' OR path LIKE %s) GROUP BY bot, path ORDER BY hits DESC LIMIT 50", gmdate( 'Y-m-d', time() - (int) $days * DAY_IN_SECONDS ), '%.md' ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function export_csv( $days = 90 ) {
		global $wpdb;
		$t    = Installer::table( 'bot_hits' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT day, bot, path, status, hits FROM {$t} WHERE day >= %s ORDER BY day DESC, hits DESC LIMIT 20000", gmdate( 'Y-m-d', time() - (int) $days * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = fopen( 'php://temp', 'r+' );
		fputcsv( $out, array( 'day', 'bot', 'path', 'status', 'hits' ) );
		foreach ( (array) $rows as $r ) {
			fputcsv( $out, $r );
		}
		rewind( $out );
		$csv = stream_get_contents( $out );
		fclose( $out );
		return $csv;
	}
}
