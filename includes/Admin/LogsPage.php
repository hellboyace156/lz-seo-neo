<?php
namespace HJL\AnswerReadySEO\Admin;

use HJL\AnswerReadySEO\Aeo\AiCrawlers;
use HJL\AnswerReadySEO\Aeo\BotLogger;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * AI bot visit report.
 */
class LogsPage {

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$days = isset( $_GET['days'] ) ? max( 1, min( 365, (int) $_GET['days'] ) ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$reg  = AiCrawlers::registry();
		echo '<div class="wrap ars-wrap"><h1>' . esc_html__( 'AI bot visits', 'lz-seo-neo' ) . '</h1>';
		if ( ! Options::get( 'aeo.bot_logging' ) ) {
			Ui::notice( 'warning', __( 'Bot logging is turned off. Enable it under Settings → AI & AEO.', 'lz-seo-neo' ) );
		}
		echo '<p class="description">' . esc_html__( 'Counts are a lower bound: visits answered by a page cache or CDN never reach WordPress. Only crawlers that identify themselves are counted, and user-triggered fetchers may not follow robots.txt.', 'lz-seo-neo' ) . '</p>';
		echo '<form method="get" class="ars-filter"><input type="hidden" name="page" value="ars-bots"><select name="days">';
		foreach ( array( 7, 30, 90, 180 ) as $d ) {
			echo '<option value="' . esc_attr( (string) $d ) . '" ' . selected( $days, $d, false ) . '>' . esc_html( sprintf( /* translators: %d: days */ _n( 'Last %d day', 'Last %d days', $d, 'lz-seo-neo' ), $d ) ) . '</option>';
		}
		echo '</select> <button class="button">' . esc_html__( 'Apply', 'lz-seo-neo' ) . '</button></form>';

		$totals = BotLogger::totals( $days );
		echo '<h2>' . esc_html__( 'By crawler', 'lz-seo-neo' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Crawler', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Operator', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Purpose', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Visits', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Last seen', 'lz-seo-neo' ) . '</th></tr></thead><tbody>';
		foreach ( $totals as $t ) {
			$r = isset( $reg[ $t['bot'] ] ) ? $reg[ $t['bot'] ] : array( 'label' => $t['bot'], 'operator' => '', 'purpose' => '' );
			echo '<tr><td><strong>' . esc_html( $r['label'] ) . '</strong></td><td>' . esc_html( $r['operator'] ) . '</td><td>' . esc_html( $r['purpose'] ) . '</td><td>' . esc_html( number_format_i18n( (int) $t['hits'] ) ) . '</td><td>' . esc_html( get_date_from_gmt( $t['last_seen'], 'Y-m-d H:i' ) ) . '</td></tr>';
		}
		if ( ! $totals ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No AI crawler visits recorded in this period.', 'lz-seo-neo' ) . '</td></tr>';
		}
		echo '</tbody></table>';

		$daily = BotLogger::daily( $days );
		if ( $daily ) {
			$max = 1;
			foreach ( $daily as $d ) {
				$max = max( $max, (int) $d['hits'] );
			}
			echo '<h2>' . esc_html__( 'Visits per day', 'lz-seo-neo' ) . '</h2><div class="ars-bars">';
			foreach ( $daily as $d ) {
				$h = max( 2, (int) round( 100 * (int) $d['hits'] / $max ) );
				echo '<span class="ars-bar" title="' . esc_attr( $d['day'] . ': ' . $d['hits'] ) . '" style="height:' . esc_attr( (string) $h ) . '%"></span>';
			}
			echo '</div>';
		}

		$paths = BotLogger::top_paths( $days, '', 25 );
		if ( $paths ) {
			echo '<h2>' . esc_html__( 'Most requested URLs', 'lz-seo-neo' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'URL', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Crawler', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Status', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Visits', 'lz-seo-neo' ) . '</th></tr></thead><tbody>';
			foreach ( $paths as $p ) {
				echo '<tr><td><code>' . esc_html( $p['path'] ) . '</code></td><td>' . esc_html( $p['bot'] ) . '</td><td>' . esc_html( $p['status'] ) . '</td><td>' . esc_html( number_format_i18n( (int) $p['hits'] ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}

		$special = BotLogger::fetched_special( 90 );
		echo '<h2>' . esc_html__( 'Fetches of llms.txt and Markdown pages (90 days)', 'lz-seo-neo' ) . '</h2>';
		if ( $special ) {
			echo '<table class="widefat striped"><tbody>';
			foreach ( $special as $s ) {
				echo '<tr><td>' . esc_html( $s['bot'] ) . '</td><td><code>' . esc_html( $s['path'] ) . '</code></td><td>' . esc_html( (string) (int) $s['hits'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'No AI crawler has requested llms.txt or a Markdown page yet. This is useful evidence of whether these experimental files are used at all.', 'lz-seo-neo' ) . '</p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'ars_bots_export' );
		echo '<input type="hidden" name="action" value="ars_bots_export"><p><button class="button">' . esc_html__( 'Export CSV (90 days)', 'lz-seo-neo' ) . '</button></p></form></div>';
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'lz-seo-neo' ), 403 );
		}
		check_admin_referer( 'ars_bots_export' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="ars-ai-bots-' . gmdate( 'Ymd' ) . '.csv"' );
		echo BotLogger::export_csv( 90 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download.
		exit;
	}
}
