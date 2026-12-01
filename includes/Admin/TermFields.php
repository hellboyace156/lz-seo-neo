<?php
namespace HJL\AnswerReadySEO\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * SEO fields on taxonomy term edit screens.
 */
class TermFields {

	const KEYS = array(
		'_ars_title'       => 'text',
		'_ars_desc'        => 'text',
		'_ars_canonical'   => 'url',
		'_ars_noindex'     => 'flag',
		'_ars_og_image_id' => 'int',
	);

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $tax ) {
			add_action( "{$tax}_edit_form_fields", array( __CLASS__, 'render' ), 20, 2 );
			add_action( "edited_{$tax}", array( __CLASS__, 'save' ) );
		}
	}

	public static function render( $term ) {
		wp_nonce_field( 'ars_term_' . $term->term_id, 'ars_term_nonce' );
		$v = array();
		foreach ( self::KEYS as $k => $t ) {
			$v[ $k ] = get_term_meta( $term->term_id, $k, true );
		}
		echo '<tr class="form-field"><th colspan="2"><h2>' . esc_html__( 'Lz SEO Neo', 'lz-seo-neo' ) . '</h2></th></tr>';
		echo '<tr class="form-field"><th><label for="ars_t_title">' . esc_html__( 'SEO title', 'lz-seo-neo' ) . '</label></th><td><input type="text" id="ars_t_title" name="ars_term[_ars_title]" value="' . esc_attr( (string) $v['_ars_title'] ) . '"></td></tr>';
		echo '<tr class="form-field"><th><label for="ars_t_desc">' . esc_html__( 'Meta description', 'lz-seo-neo' ) . '</label></th><td><textarea id="ars_t_desc" rows="3" name="ars_term[_ars_desc]">' . esc_textarea( (string) $v['_ars_desc'] ) . '</textarea></td></tr>';
		echo '<tr class="form-field"><th><label for="ars_t_canon">' . esc_html__( 'Canonical URL', 'lz-seo-neo' ) . '</label></th><td><input type="url" id="ars_t_canon" name="ars_term[_ars_canonical]" value="' . esc_attr( (string) $v['_ars_canonical'] ) . '"></td></tr>';
		echo '<tr class="form-field"><th>' . esc_html__( 'Visibility', 'lz-seo-neo' ) . '</th><td><label><input type="checkbox" name="ars_term[_ars_noindex]" value="1" ' . checked( '1', (string) $v['_ars_noindex'], false ) . '> ' . esc_html__( 'Noindex this archive and leave it out of the sitemap', 'lz-seo-neo' ) . '</label></td></tr>';
		echo '<tr class="form-field"><th>' . esc_html__( 'Social image', 'lz-seo-neo' ) . '</th><td><input type="hidden" class="ars-media-id" name="ars_term[_ars_og_image_id]" value="' . esc_attr( (string) (int) $v['_ars_og_image_id'] ) . '"><button type="button" class="button ars-media-pick">' . esc_html__( 'Choose image', 'lz-seo-neo' ) . '</button> <button type="button" class="button-link ars-media-clear">' . esc_html__( 'Remove', 'lz-seo-neo' ) . '</button><span class="ars-media-preview">' . ( (int) $v['_ars_og_image_id'] ? wp_get_attachment_image( (int) $v['_ars_og_image_id'], array( 100, 100 ) ) : '' ) . '</span></td></tr>';
	}

	public static function save( $term_id ) {
		if ( ! isset( $_POST['ars_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ars_term_nonce'] ) ), 'ars_term_' . $term_id ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$in = isset( $_POST['ars_term'] ) && is_array( $_POST['ars_term'] ) ? wp_unslash( $_POST['ars_term'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		foreach ( self::KEYS as $k => $type ) {
			$raw = isset( $in[ $k ] ) ? $in[ $k ] : '';
			switch ( $type ) {
				case 'url':
					$val = esc_url_raw( (string) $raw );
					break;
				case 'int':
					$val = absint( $raw );
					break;
				case 'flag':
					$val = ! empty( $raw ) ? '1' : '';
					break;
				default:
					$val = sanitize_text_field( (string) $raw );
			}
			if ( '' === $val || 0 === $val ) {
				delete_term_meta( $term_id, $k );
			} else {
				update_term_meta( $term_id, $k, $val );
			}
		}
		\HJL\AnswerReadySEO\Core\Options::bump_cache();
	}
}
