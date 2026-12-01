<?php
namespace HJL\AnswerReadySEO\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Site-wide audit: runs the analysis for all content in batches and lists scores.
 */
class AuditPage {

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
		echo '<div class="wrap ars-wrap"><h1>' . esc_html__( 'Site audit', 'lz-seo-neo' ) . '</h1>';
		echo '<p class="description">' . esc_html__( 'Analyzes published content in small batches and stores the scores. It uses the fast "post content" render mode; open a page in the editor for the most accurate result with page builders.', 'lz-seo-neo' ) . '</p>';
		echo '<p id="ars-audit-types">';
		foreach ( $types as $slug => $label ) {
			echo '<label style="margin-right:1em"><input type="checkbox" value="' . esc_attr( $slug ) . '" ' . checked( in_array( $slug, array( 'page', 'post', 'ars_location', 'product' ), true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</p><p><button class="button button-primary" id="ars-audit-start">' . esc_html__( 'Run audit', 'lz-seo-neo' ) . '</button> <button class="button" id="ars-audit-stop" disabled>' . esc_html__( 'Stop', 'lz-seo-neo' ) . '</button> <span class="ars-status" id="ars-audit-status"></span></p>';
		echo '<div class="ars-progress"><div class="ars-progress-bar" id="ars-audit-bar"></div></div>';
		echo '<table class="widefat striped" id="ars-audit-table"><thead><tr><th>' . esc_html__( 'Page', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Type', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'SEO', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Readability', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'AEO', 'lz-seo-neo' ) . '</th><th>' . esc_html__( 'Problems', 'lz-seo-neo' ) . '</th></tr></thead><tbody>';
		// Previously stored scores (lowest SEO first).
		$q = new \WP_Query(
			array(
				'post_type'      => array_keys( $types ),
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'meta_key'       => '_ars_score_seo', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'        => 'meta_value_num',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $q->posts as $p ) {
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></td><td>' . esc_html( $p->post_type ) . '</td><td>' . Ui::score_badge( self::meta( $p->ID, '_ars_score_seo' ) ) . '</td><td>' . Ui::score_badge( self::meta( $p->ID, '_ars_score_read' ) ) . '</td><td>' . Ui::score_badge( self::meta( $p->ID, '_ars_score_aeo' ) ) . '</td><td>–</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui.
		}
		echo '</tbody></table></div>';
	}

	private static function meta( $id, $key ) {
		$v = get_post_meta( $id, $key, true );
		return '' === $v ? null : (int) $v;
	}
}
