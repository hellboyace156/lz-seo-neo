<?php
namespace HJL\AnswerReadySEO\Admin;

use HJL\AnswerReadySEO\Core\PostMeta;
use HJL\AnswerReadySEO\Frontend\Meta;

defined( 'ABSPATH' ) || exit;

/**
 * Spreadsheet-style editor for SEO title, description, focus keyphrase and noindex.
 */
class BulkEditor {

	const PER_PAGE = 20;

	public static function render() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( 'attachment' !== $pt->name ) {
				$types[ $pt->name ] = $pt->labels->name;
			}
		}
		$pt     = isset( $_GET['pt'] ) ? sanitize_key( wp_unslash( $_GET['pt'] ) ) : 'page'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pt     = isset( $types[ $pt ] ) ? $pt : 'page';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged  = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$q      = new \WP_Query(
			array(
				'post_type'      => $pt,
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => self::PER_PAGE,
				'paged'          => $paged,
				's'              => $search,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		echo '<div class="wrap ars-wrap"><h1>' . esc_html__( 'Bulk editor', 'lz-seo-neo' ) . '</h1>';
		echo '<form method="get" class="ars-filter"><input type="hidden" name="page" value="ars-bulk"><select name="pt">';
		foreach ( $types as $slug => $label ) {
			echo '<option value="' . esc_attr( $slug ) . '" ' . selected( $pt, $slug, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> <input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search…', 'lz-seo-neo' ) . '"> <button class="button">' . esc_html__( 'Filter', 'lz-seo-neo' ) . '</button></form>';
		echo '<table class="widefat striped ars-bulk" id="ars-bulk"><thead><tr><th>' . esc_html__( 'Page', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'SEO title', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Meta description', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Focus keyphrase', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Noindex', 'lz-seo-neo' ) . '</th></tr></thead><tbody>';
		foreach ( $q->posts as $p ) {
			$m   = PostMeta::get( $p->ID );
			$ctx = \HJL\AnswerReadySEO\Core\Context::for_post( $p );
			echo '<tr data-id="' . esc_attr( (string) $p->ID ) . '"><td><strong><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></strong><br><span class="description">' . esc_html( $p->post_status ) . '</span></td>';
			echo '<td><input type="text" class="widefat" data-f="title" value="' . esc_attr( $m['title'] ) . '" placeholder="' . esc_attr( Meta::title( $ctx ) ) . '"><span class="ars-count"></span></td>';
			echo '<td><textarea class="widefat" rows="2" data-f="desc" placeholder="' . esc_attr( Meta::excerpt( $p, 155 ) ) . '">' . esc_textarea( $m['desc'] ) . '</textarea><span class="ars-count"></span></td>';
			echo '<td><input type="text" class="widefat" data-f="focus_kw" value="' . esc_attr( $m['focus_kw'] ) . '"></td>';
			echo '<td><input type="checkbox" data-f="noindex" ' . checked( ! empty( $m['noindex'] ), true, false ) . '></td></tr>';
		}
		if ( ! $q->posts ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No items found.', 'lz-seo-neo' ) . '</td></tr>';
		}
		echo '</tbody></table><p><button class="button button-primary" id="ars-bulk-save">' . esc_html__( 'Save changes', 'lz-seo-neo' ) . '</button> <span class="ars-status" id="ars-bulk-status"></span></p>';
		$links = paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => (int) $q->max_num_pages ) );
		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
		}
		echo '</div>';
	}
}
