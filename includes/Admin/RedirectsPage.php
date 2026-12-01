<?php
namespace HJL\AnswerReadySEO\Admin;

use HJL\AnswerReadySEO\Redirects\NotFoundMonitor;
use HJL\AnswerReadySEO\Redirects\RedirectRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Redirect manager + 404 log.
 */
class RedirectsPage {

	public static function render() {
		if ( ! current_user_can( 'ars_manage_redirects' ) ) {
			return;
		}
		$tab = isset( $_GET['tab'] ) && 'log' === $_GET['tab'] ? 'log' : 'redirects'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="wrap ars-wrap"><h1>' . esc_html__( 'Redirects & 404 log', 'lz-seo-neo' ) . '</h1><nav class="nav-tab-wrapper">';
		echo '<a class="nav-tab' . ( 'redirects' === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=ars-redirects' ) ) . '">' . esc_html__( 'Redirects', 'lz-seo-neo' ) . '</a>';
		echo '<a class="nav-tab' . ( 'log' === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=ars-redirects&tab=log' ) ) . '">' . esc_html__( '404 log', 'lz-seo-neo' ) . '</a></nav>';
		if ( 'log' === $tab ) {
			self::log_tab();
		} else {
			self::redirects_tab();
		}
		echo '</div>';
	}

	private static function redirects_tab() {
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged  = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$source = isset( $_GET['source'] ) ? sanitize_text_field( wp_unslash( $_GET['source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<h2>' . esc_html__( 'Add redirect', 'lz-seo-neo' ) . '</h2>';
		echo '<form id="ars-redirect-form" class="ars-inline-form"><input type="text" name="source" value="' . esc_attr( $source ) . '" placeholder="/old-url" required> <input type="text" name="target" placeholder="/new-url or https://…"> <select name="status"><option value="301">301 ' . esc_html__( 'Permanent', 'lz-seo-neo' ) . '</option><option value="302">302 ' . esc_html__( 'Found', 'lz-seo-neo' ) . '</option><option value="307">307 ' . esc_html__( 'Temporary', 'lz-seo-neo' ) . '</option><option value="410">410 ' . esc_html__( 'Gone', 'lz-seo-neo' ) . '</option><option value="451">451 ' . esc_html__( 'Unavailable for legal reasons', 'lz-seo-neo' ) . '</option></select> <select name="match_type"><option value="exact">' . esc_html__( 'Exact', 'lz-seo-neo' ) . '</option><option value="prefix">' . esc_html__( 'Starts with', 'lz-seo-neo' ) . '</option><option value="regex">' . esc_html__( 'Regex', 'lz-seo-neo' ) . '</option></select> <input type="text" name="note" placeholder="' . esc_attr__( 'Note (optional)', 'lz-seo-neo' ) . '"> <button class="button button-primary">' . esc_html__( 'Add', 'lz-seo-neo' ) . '</button> <span class="ars-status" id="ars-redirect-status"></span></form>';
		$per  = 50;
		$rows = RedirectRepository::list_rows( array( 'search' => $search, 'per_page' => $per, 'offset' => ( $paged - 1 ) * $per ) );
		$tot  = RedirectRepository::count( $search );
		echo '<form method="get" class="ars-filter"><input type="hidden" name="page" value="ars-redirects"><input type="search" name="s" value="' . esc_attr( $search ) . '"> <button class="button">' . esc_html__( 'Search', 'lz-seo-neo' ) . '</button></form>';
		echo '<table class="widefat striped" id="ars-redirects-table"><thead><tr><th>' . esc_html__( 'Source', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Target', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Status', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Type', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Hits', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Origin', 'lz-seo-neo' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr data-id="' . esc_attr( $r['id'] ) . '"><td><code>' . esc_html( $r['source'] ) . '</code></td><td>' . esc_html( $r['target'] ) . '</td><td>' . esc_html( $r['status'] ) . '</td><td>' . esc_html( $r['match_type'] ) . '</td><td>' . esc_html( (string) (int) $r['hits'] ) . '</td><td>' . esc_html( $r['origin'] ) . '</td><td><label><input type="checkbox" class="ars-redirect-toggle" ' . checked( (int) $r['enabled'], 1, false ) . '> ' . esc_html__( 'Active', 'lz-seo-neo' ) . '</label> <button class="button-link ars-redirect-delete">' . esc_html__( 'Delete', 'lz-seo-neo' ) . '</button></td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="7">' . esc_html__( 'No redirects yet.', 'lz-seo-neo' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		$links = paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => max( 1, (int) ceil( $tot / $per ) ) ) );
		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
		}
		echo '<h2>' . esc_html__( 'Import / export CSV', 'lz-seo-neo' ) . '</h2><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'ars_redirects_io' );
		echo '<input type="hidden" name="action" value="ars_redirects_io"><input type="file" name="csv" accept=".csv,text/csv"> <button class="button" name="op" value="import">' . esc_html__( 'Import', 'lz-seo-neo' ) . '</button> <button class="button" name="op" value="export">' . esc_html__( 'Export CSV', 'lz-seo-neo' ) . '</button><p class="description">' . esc_html__( 'Columns: source, target, status, match_type, note.', 'lz-seo-neo' ) . '</p></form>';
	}

	private static function log_tab() {
		$rows = NotFoundMonitor::rows( 100, 0 );
		echo '<p class="description">' . esc_html__( 'Broken URLs visitors and crawlers requested. One line per URL; no IP addresses are stored.', 'lz-seo-neo' ) . '</p>';
		echo '<p><button class="button" id="ars-404-clear">' . esc_html__( 'Clear log', 'lz-seo-neo' ) . '</button></p>';
		echo '<table class="widefat striped" id="ars-404-table"><thead><tr><th>' . esc_html__( 'URL', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Hits', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Last seen', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Visitor', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Referrer', 'lz-seo-neo' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr data-id="' . esc_attr( $r['id'] ) . '"><td><code>' . esc_html( $r['url'] ) . '</code></td><td>' . esc_html( (string) (int) $r['hits'] ) . '</td><td>' . esc_html( get_date_from_gmt( $r['last_seen'], 'Y-m-d H:i' ) ) . '</td><td>' . esc_html( $r['agent_class'] ) . '</td><td>' . esc_html( $r['referrer'] ) . '</td><td><a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=ars-redirects&source=' . rawurlencode( $r['url'] ) ) ) . '">' . esc_html__( 'Redirect', 'lz-seo-neo' ) . '</a> <button class="button-link ars-404-delete">' . esc_html__( 'Dismiss', 'lz-seo-neo' ) . '</button></td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="6">' . esc_html__( 'No 404 errors logged.', 'lz-seo-neo' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function handle_io() {
		if ( ! current_user_can( 'ars_manage_redirects' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'lz-seo-neo' ), 403 );
		}
		check_admin_referer( 'ars_redirects_io' );
		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		if ( 'export' === $op ) {
			nocache_headers();
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="ars-redirects-' . gmdate( 'Ymd' ) . '.csv"' );
			echo RedirectRepository::to_csv(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download.
			exit;
		}
		$msg = __( 'No file uploaded.', 'lz-seo-neo' );
		if ( 'import' === $op && ! empty( $_FILES['csv']['tmp_name'] ) && is_uploaded_file( $_FILES['csv']['tmp_name'] ) && (int) $_FILES['csv']['size'] < 2 * MB_IN_BYTES ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$csv                 = (string) file_get_contents( $_FILES['csv']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			list( $added, $skip ) = RedirectRepository::import_csv( $csv );
			/* translators: 1: imported count, 2: skipped count */
			$msg = sprintf( __( 'Imported %1$d redirects, skipped %2$d.', 'lz-seo-neo' ), $added, $skip );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'ars-redirects', 'ars_msg' => rawurlencode( $msg ) ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
