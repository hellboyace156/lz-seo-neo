<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Daily maintenance: retention pruning.
 */
class Cron {

	public static function init() {
		add_action( 'ars_daily_maintenance', array( __CLASS__, 'run' ) );
	}

	public static function run() {
		global $wpdb;
		$ret = Options::get( 'retention' );

		$days = max( 7, (int) $ret['log404_days'] );
		$t404 = Installer::table( '404_log' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$t404} WHERE last_seen < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t404}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $count > 5000 ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t404} ORDER BY hits ASC, last_seen ASC LIMIT %d", $count - 5000 ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		$bdays = max( 7, (int) $ret['bots_days'] );
		$tbot  = Installer::table( 'bot_hits' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$tbot} WHERE day < %s", gmdate( 'Y-m-d', time() - $bdays * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
