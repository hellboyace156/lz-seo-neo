<?php
namespace HJL\AnswerReadySEO\Admin;

use HJL\AnswerReadySEO\Core\Compat;

defined( 'ABSPATH' ) || exit;

/**
 * Admin menus, assets, list-table columns and global notices.
 */
class Admin {

	const CAP = 'manage_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ARS_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_post_ars_save_settings', array( SettingsPage::class, 'save' ) );
		add_action( 'admin_post_ars_tools', array( ToolsPage::class, 'handle' ) );
		add_action( 'admin_post_ars_redirects_io', array( RedirectsPage::class, 'handle_io' ) );
		add_action( 'admin_post_ars_bots_export', array( LogsPage::class, 'export' ) );
		PostMetaBox::init();
		TermFields::init();
		self::columns();
	}

	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M10 1c2.6 1.8 4 4.6 4 7.6 0 1.2-.2 2.3-.6 3.4H6.6C6.2 10.900 6 9.800 6 8.600 6 5.600 7.400 2.800 10 1zm0 4.200a1.600 1.600 0 100 3.200 1.600 1.600 0 000-3.200zM5.400 11.800l-2 3.200 2.600-.4zM14.600 11.800l2 3.200-2.600-.4zM8.200 14.300h3.600L10 19z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- static inline menu icon.
		add_menu_page( __( 'Lz SEO Neo', 'lz-seo-neo' ), __( 'Lz SEO Neo', 'lz-seo-neo' ), self::CAP, 'ars-settings', array( SettingsPage::class, 'render' ), $icon, 80 );
		add_submenu_page( 'ars-settings', __( 'Settings', 'lz-seo-neo' ), __( 'Settings', 'lz-seo-neo' ), self::CAP, 'ars-settings', array( SettingsPage::class, 'render' ) );
		add_submenu_page( 'ars-settings', __( 'Site audit', 'lz-seo-neo' ), __( 'Site audit', 'lz-seo-neo' ), 'edit_others_posts', 'ars-audit', array( AuditPage::class, 'render' ) );
		add_submenu_page( 'ars-settings', __( 'Bulk editor', 'lz-seo-neo' ), __( 'Bulk editor', 'lz-seo-neo' ), 'edit_others_posts', 'ars-bulk', array( BulkEditor::class, 'render' ) );
		add_submenu_page( 'ars-settings', __( 'Redirects & 404', 'lz-seo-neo' ), __( 'Redirects & 404', 'lz-seo-neo' ), 'ars_manage_redirects', 'ars-redirects', array( RedirectsPage::class, 'render' ) );
		add_submenu_page( 'ars-settings', __( 'AI bots', 'lz-seo-neo' ), __( 'AI bots', 'lz-seo-neo' ), self::CAP, 'ars-bots', array( LogsPage::class, 'render' ) );
		add_submenu_page( 'ars-settings', __( 'Tools', 'lz-seo-neo' ), __( 'Tools', 'lz-seo-neo' ), self::CAP, 'ars-tools', array( ToolsPage::class, 'render' ) );
	}

	public static function is_ars_screen( $hook ) {
		return false !== strpos( (string) $hook, 'ars-' ) || false !== strpos( (string) $hook, 'lz-seo-neo' );
	}

	public static function assets( $hook ) {
		$is_editor = in_array( $hook, array( 'post.php', 'post-new.php' ), true );
		$is_term   = in_array( $hook, array( 'term.php', 'edit-tags.php' ), true );
		$ours      = self::is_ars_screen( $hook );
		if ( ! $is_editor && ! $ours && ! $is_term && 'edit.php' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'ars-admin', ARS_URL . 'assets/css/admin.css', array(), ARS_VERSION );
		if ( $is_editor || $ours || $is_term ) {
			if ( $is_editor || $is_term ) {
				wp_enqueue_media();
			}
			wp_enqueue_script( 'ars-admin', ARS_URL . 'assets/js/admin.js', array( 'jquery' ), ARS_VERSION, true );
			wp_localize_script(
				'ars-admin',
				'arsAdmin',
				array(
					'rest'  => esc_url_raw( rest_url( 'lz-seo-neo/v1/' ) ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
					'i18n'  => array(
						'saved'    => __( 'Saved', 'lz-seo-neo' ),
						'error'    => __( 'Something went wrong. Please try again.', 'lz-seo-neo' ),
						'working'  => __( 'Working…', 'lz-seo-neo' ),
						'done'     => __( 'Done', 'lz-seo-neo' ),
						'confirm'  => __( 'Are you sure?', 'lz-seo-neo' ),
						'noResult' => __( 'Nothing to show.', 'lz-seo-neo' ),
					),
				)
			);
		}
		if ( $is_editor ) {
			wp_enqueue_script( 'ars-editor', ARS_URL . 'assets/js/editor.js', array( 'jquery' ), ARS_VERSION, true );
			wp_localize_script(
				'ars-editor',
				'arsEditor',
				array(
					'rest'   => esc_url_raw( rest_url( 'lz-seo-neo/v1/' ) ),
					'nonce'  => wp_create_nonce( 'wp_rest' ),
					'postId' => isset( $GLOBALS['post'] ) ? (int) $GLOBALS['post']->ID : 0,
					'sep'    => \HJL\AnswerReadySEO\Frontend\Meta::sep(),
					'site'   => \HJL\AnswerReadySEO\Frontend\Meta::site_name(),
					'i18n'   => array(
						'analyzing' => __( 'Analyzing…', 'lz-seo-neo' ),
						'error'     => __( 'Analysis failed. Save the post and retry.', 'lz-seo-neo' ),
						'good'      => __( 'Good', 'lz-seo-neo' ),
						'ok'        => __( 'Needs work', 'lz-seo-neo' ),
						'bad'       => __( 'Problem', 'lz-seo-neo' ),
						'seo'       => __( 'SEO', 'lz-seo-neo' ),
						'read'      => __( 'Readability', 'lz-seo-neo' ),
						'aeo'       => __( 'AEO', 'lz-seo-neo' ),
						'evidence'  => array(
							'G' => __( 'Google-confirmed guidance', 'lz-seo-neo' ),
							'B' => __( 'Best practice', 'lz-seo-neo' ),
							'E' => __( 'Experimental (not scored)', 'lz-seo-neo' ),
						),
					),
				)
			);
		}
	}

	public static function notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'ars-' ) ) {
			return;
		}
		$text = Compat::notice_text();
		if ( '' !== $text ) {
			Ui::notice( 'info', $text );
		}
		if ( isset( $_GET['ars_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			Ui::notice( 'success', sanitize_text_field( rawurldecode( wp_unslash( $_GET['ars_msg'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=ars-settings' ) ) . '">' . esc_html__( 'Settings', 'lz-seo-neo' ) . '</a>' );
		return $links;
	}

	/**
	 * Score columns on post lists.
	 */
	private static function columns() {
		add_action(
			'admin_init',
			static function () {
				foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
					if ( 'attachment' === $pt ) {
						continue;
					}
					add_filter( "manage_{$pt}_posts_columns", array( __CLASS__, 'add_columns' ) );
					add_action( "manage_{$pt}_posts_custom_column", array( __CLASS__, 'render_column' ), 10, 2 );
				}
			}
		);
	}

	public static function add_columns( $cols ) {
		$cols['ars_seo'] = __( 'SEO', 'lz-seo-neo' );
		$cols['ars_aeo'] = __( 'AEO', 'lz-seo-neo' );
		return $cols;
	}

	public static function render_column( $col, $post_id ) {
		if ( 'ars_seo' === $col ) {
			$v = get_post_meta( $post_id, '_ars_score_seo', true );
			echo Ui::score_badge( '' === $v ? null : (int) $v ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui.
		} elseif ( 'ars_aeo' === $col ) {
			$v = get_post_meta( $post_id, '_ars_score_aeo', true );
			echo Ui::score_badge( '' === $v ? null : (int) $v ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}
