<?php
namespace HJL\AnswerReadySEO\Admin;

use HJL\AnswerReadySEO\Core\Compat;
use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Import\Importer;
use HJL\AnswerReadySEO\Integrations\IndexNow;

defined( 'ABSPATH' ) || exit;

/**
 * Import, export, caches, IndexNow key, previews and system info.
 */
class ToolsPage {

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap ars-wrap"><h1>' . esc_html__( 'Tools', 'lz-seo-neo' ) . '</h1>';

		// Import.
		$detected = Importer::detect();
		echo '<div class="ars-card"><h2>' . esc_html__( 'Import from another SEO plugin', 'lz-seo-neo' ) . '</h2><p class="description">' . esc_html__( 'Copies titles, descriptions, focus keyphrases, robots flags, social fields, term data and redirects. The other plugin\'s data is left untouched. Existing values are kept unless you tick overwrite.', 'lz-seo-neo' ) . '</p>';
		foreach ( array( 'yoast' => 'Yoast SEO', 'rankmath' => 'Rank Math' ) as $src => $label ) {
			echo '<p><button class="button ars-import" data-source="' . esc_attr( $src ) . '"' . ( empty( $detected[ $src ] ) ? ' disabled' : '' ) . '>' . esc_html( sprintf( /* translators: %s: plugin name */ __( 'Import from %s', 'lz-seo-neo' ), $label ) ) . '</button> <span class="description">' . esc_html( sprintf( /* translators: %d: number of posts */ _n( '%d post with data found', '%d posts with data found', (int) $detected[ $src ], 'lz-seo-neo' ), (int) $detected[ $src ] ) ) . '</span></p>';
		}
		echo '<p><label><input type="checkbox" id="ars-import-overwrite"> ' . esc_html__( 'Overwrite existing values', 'lz-seo-neo' ) . '</label> <span class="ars-status" id="ars-import-status"></span></p></div>';

		// llms.txt preview.
		echo '<div class="ars-card"><h2>' . esc_html__( 'llms.txt preview', 'lz-seo-neo' ) . '</h2><p><button class="button" id="ars-llms-preview">' . esc_html__( 'Generate preview', 'lz-seo-neo' ) . '</button> <a class="button-link" target="_blank" rel="noopener" href="' . esc_url( home_url( '/llms.txt' ) ) . '">' . esc_html__( 'Open live file', 'lz-seo-neo' ) . '</a></p><pre id="ars-llms-out" class="ars-pre" hidden></pre></div>';

		// Files and validators.
		$home = home_url( '/' );
		echo '<div class="ars-card"><h2>' . esc_html__( 'Check your site', 'lz-seo-neo' ) . '</h2><ul>';
		foreach ( array( '/sitemap_index.xml', '/robots.txt', '/llms.txt' ) as $path ) {
			echo '<li><a target="_blank" rel="noopener" href="' . esc_url( home_url( $path ) ) . '">' . esc_html( $path ) . '</a></li>';
		}
		echo '<li><a target="_blank" rel="noopener" href="' . esc_url( 'https://search.google.com/test/rich-results?url=' . rawurlencode( $home ) ) . '">' . esc_html__( 'Google Rich Results Test (home page)', 'lz-seo-neo' ) . '</a></li>';
		echo '<li><a target="_blank" rel="noopener" href="' . esc_url( 'https://validator.schema.org/#url=' . rawurlencode( $home ) ) . '">' . esc_html__( 'Schema Markup Validator (home page)', 'lz-seo-neo' ) . '</a></li></ul></div>';

		// IndexNow + caches + settings export.
		echo '<div class="ars-card"><h2>' . esc_html__( 'Maintenance', 'lz-seo-neo' ) . '</h2>';
		self::button_form( 'generate_key', __( 'Generate IndexNow key', 'lz-seo-neo' ) );
		self::button_form( 'flush', __( 'Clear sitemap, llms.txt and Markdown caches', 'lz-seo-neo' ) );
		self::button_form( 'export_settings', __( 'Export settings (JSON)', 'lz-seo-neo' ) );
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'ars_tools' );
		echo '<input type="hidden" name="action" value="ars_tools"><input type="hidden" name="op" value="import_settings"><p><input type="file" name="json" accept=".json,application/json"> <button class="button">' . esc_html__( 'Import settings', 'lz-seo-neo' ) . '</button></p></form>';
		$last = IndexNow::last();
		if ( $last ) {
			echo '<p class="description">' . esc_html( sprintf( /* translators: 1: date, 2: HTTP code, 3: URL count */ __( 'Last IndexNow ping: %1$s, HTTP %2$d, %3$d URLs.', 'lz-seo-neo' ), wp_date( 'Y-m-d H:i', (int) $last['time'] ), (int) $last['code'], (int) $last['count'] ) ) . '</p>';
		}
		echo '</div>';

		// Head Doctor.
		echo '<div class="ars-card"><h2>' . esc_html__( 'Head Doctor', 'lz-seo-neo' ) . '</h2><p class="description">' . esc_html__( 'Checks your home page and a sample page, post and location for duplicate or missing titles, descriptions, canonicals and schema. Useful with Flatsome, Divi or a custom theme that prints its own tags.', 'lz-seo-neo' ) . '</p>';
		$theme = \HJL\AnswerReadySEO\Integrations\Themes::current();
		echo '<p>' . esc_html( sprintf( /* translators: %s: theme */ __( 'Active theme: %s', 'lz-seo-neo' ), $theme['name'] . ( $theme['family'] ? ' (' . $theme['family'] . ')' : '' ) ) ) . '</p>';
		echo '<p><button class="button button-primary" id="ars-doctor-run">' . esc_html__( 'Run Head Doctor', 'lz-seo-neo' ) . '</button> <span class="ars-status" id="ars-doctor-status"></span></p><div id="ars-doctor-out"></div></div>';

		// System info.
		global $wp_version;
		echo '<div class="ars-card"><h2>' . esc_html__( 'System', 'lz-seo-neo' ) . '</h2><table class="widefat striped"><tbody>';
		$rows = array(
			__( 'Plugin version', 'lz-seo-neo' )  => ARS_VERSION,
			__( 'WordPress', 'lz-seo-neo' )       => $wp_version,
			__( 'PHP', 'lz-seo-neo' )             => PHP_VERSION,
			__( 'DOM / mbstring / intl', 'lz-seo-neo' ) => ( class_exists( '\DOMDocument' ) ? 'DOM ' : 'no-DOM ' ) . ( function_exists( 'mb_strlen' ) ? 'mb ' : 'no-mb ' ) . ( class_exists( '\Normalizer' ) ? 'intl' : 'no-intl (fallback in use)' ),
			__( 'Other SEO plugins', 'lz-seo-neo' ) => Compat::other_seo() ? implode( ', ', Compat::other_seo() ) : __( 'None detected', 'lz-seo-neo' ),
			__( 'Permalinks', 'lz-seo-neo' )      => get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : __( 'Plain (Markdown pages need pretty permalinks)', 'lz-seo-neo' ),
			__( 'Search visibility', 'lz-seo-neo' ) => get_option( 'blog_public' ) ? __( 'Visible to search engines', 'lz-seo-neo' ) : __( 'Discouraged in Settings → Reading', 'lz-seo-neo' ),
		);
		foreach ( $rows as $k => $v ) {
			echo '<tr><th>' . esc_html( $k ) . '</th><td>' . esc_html( (string) $v ) . '</td></tr>';
		}
		echo '</tbody></table></div></div>';
	}

	private static function button_form( $op, $label ) {
		echo '<form method="post" style="display:inline-block;margin:0 8px 8px 0" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'ars_tools' );
		echo '<input type="hidden" name="action" value="ars_tools"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><button class="button">' . esc_html( $label ) . '</button></form>';
	}

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'lz-seo-neo' ), 403 );
		}
		check_admin_referer( 'ars_tools' );
		$op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$msg = '';
		switch ( $op ) {
			case 'generate_key':
				Options::update( array( 'indexnow' => array( 'key' => IndexNow::generate_key(), 'enabled' => true ) ) );
				$msg = __( 'IndexNow key generated and enabled.', 'lz-seo-neo' );
				break;
			case 'flush':
				Options::bump_cache();
				\HJL\AnswerReadySEO\Redirects\RedirectRepository::invalidate();
				$msg = __( 'Caches cleared.', 'lz-seo-neo' );
				break;
			case 'export_settings':
				nocache_headers();
				header( 'Content-Type: application/json; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="ars-settings-' . gmdate( 'Ymd' ) . '.json"' );
				$out = Options::all();
				unset( $out['indexnow']['key'] );
				echo wp_json_encode( array( 'plugin' => 'lz-seo-neo', 'version' => ARS_VERSION, 'options' => $out ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
				exit;
			case 'import_settings':
				$msg = __( 'No valid file uploaded.', 'lz-seo-neo' );
				if ( ! empty( $_FILES['json']['tmp_name'] ) && is_uploaded_file( $_FILES['json']['tmp_name'] ) && (int) $_FILES['json']['size'] < MB_IN_BYTES ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
					$data = json_decode( (string) file_get_contents( $_FILES['json']['tmp_name'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
					if ( is_array( $data ) && isset( $data['plugin'], $data['options'] ) && in_array( $data['plugin'], array( 'lz-seo-neo', 'answer-ready-seo' ), true ) && is_array( $data['options'] ) ) {
						$opts = $data['options'];
						unset( $opts['indexnow']['key'] );
						foreach ( $opts as $section => $vals ) {
							if ( is_array( $vals ) ) {
								$opts[ $section ]['__posted'] = 1;
							}
						}
						Options::update( $opts );
						$msg = __( 'Settings imported.', 'lz-seo-neo' );
					}
				}
				break;
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'ars-tools', 'ars_msg' => rawurlencode( $msg ) ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
