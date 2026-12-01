<?php
namespace HJL\AnswerReadySEO\Admin;

use HJL\AnswerReadySEO\Aeo\QuestionBank;
use HJL\AnswerReadySEO\Analysis\PostAnalysis;
use HJL\AnswerReadySEO\Core\PostMeta;

defined( 'ABSPATH' ) || exit;

/**
 * SEO / readability / AEO meta box shown on every public post type.
 */
class PostMetaBox {

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
	}

	public static function post_types() {
		$types = array();
		foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
			if ( 'attachment' !== $pt ) {
				$types[] = $pt;
			}
		}
		$types[] = \HJL\AnswerReadySEO\Locations\Locations::CPT;
		return array_unique( $types );
	}

	public static function register() {
		foreach ( self::post_types() as $pt ) {
			add_meta_box( 'ars-seo', __( 'Lz SEO Neo', 'lz-seo-neo' ), array( __CLASS__, 'render' ), $pt, 'normal', 'high' );
		}
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['ars_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ars_meta_nonce'] ) ), 'ars_meta_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in   = isset( $_POST['ars_meta'] ) && is_array( $_POST['ars_meta'] ) ? wp_unslash( $_POST['ars_meta'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field in PostMeta::clean().
		$data = array();
		foreach ( array_keys( PostMeta::fields() ) as $name ) {
			$data[ $name ] = array_key_exists( $name, $in ) ? $in[ $name ] : '';
		}
		PostMeta::save( $post_id, $data );
	}

	private static function text( $name, $label, $val, $extra = '', $help = '' ) {
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html( $label ) . '</span><input type="text" class="widefat" name="ars_meta[' . esc_attr( $name ) . ']" value="' . esc_attr( $val ) . '" ' . $extra . '></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is a fixed attribute string from this class.
		if ( '' !== $help ) {
			echo '<span class="description">' . esc_html( $help ) . '</span>';
		}
		echo '</p>';
	}

	private static function check( $name, $label, $on ) {
		echo '<p class="ars-field"><label><input type="checkbox" name="ars_meta[' . esc_attr( $name ) . ']" value="1" ' . checked( ! empty( $on ), true, false ) . '> ' . esc_html( $label ) . '</label></p>';
	}

	public static function render( $post ) {
		wp_nonce_field( 'ars_meta_' . $post->ID, 'ars_meta_nonce' );
		$m       = PostMeta::get( $post->ID );
		$profile = PostAnalysis::profile( $post );
		$loc     = PostAnalysis::location_for( $post );
		$brand   = PostAnalysis::brand();
		$place   = $loc ? get_the_title( $post ) : '';
		$sug     = array();
		foreach ( array( 'en', 'vi' ) as $lg ) {
			$sug[ $lg ] = QuestionBank::templates( $profile, $lg, $brand, $place );
			if ( 'location' === $profile && $loc && \HJL\AnswerReadySEO\Core\Industry::is_food( \HJL\AnswerReadySEO\Schema\Pieces\Restaurant::type( $loc ) ) ) {
				$sug[ $lg ] = array_merge( $sug[ $lg ], QuestionBank::templates( 'location_food', $lg, $brand, $place ) );
			}
		}
		echo '<div class="ars-box" data-post="' . esc_attr( (string) $post->ID ) . '" data-suggest="' . esc_attr( wp_json_encode( $sug ) ) . '">';
		echo '<div class="ars-box-main"><nav class="ars-tabs" role="tablist">';
		foreach ( array( 'seo' => __( 'SEO', 'lz-seo-neo' ), 'social' => __( 'Social', 'lz-seo-neo' ), 'aeo' => __( 'AEO', 'lz-seo-neo' ), 'adv' => __( 'Advanced', 'lz-seo-neo' ) ) as $k => $l ) {
			echo '<button type="button" class="ars-tab' . ( 'seo' === $k ? ' is-active' : '' ) . '" data-tab="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</button>';
		}
		echo '</nav>';

		echo '<div class="ars-pane is-active" data-pane="seo">';
		echo '<div class="ars-snippet" aria-hidden="true"><div class="ars-snippet-url"></div><div class="ars-snippet-title"></div><div class="ars-snippet-desc"></div></div>';
		self::text( 'focus_kw', __( 'Focus keyphrase', 'lz-seo-neo' ), $m['focus_kw'], 'id="ars-focus-kw"', __( 'The main phrase this page should be found for.', 'lz-seo-neo' ) );
		self::text( 'title', __( 'SEO title', 'lz-seo-neo' ), $m['title'], 'id="ars-title" placeholder="' . esc_attr__( 'Uses the title template if empty', 'lz-seo-neo' ) . '"' );
		echo '<p class="ars-meter" data-for="ars-title" data-min="30" data-max="60"></p>';
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Meta description', 'lz-seo-neo' ) . '</span><textarea class="widefat" rows="3" id="ars-desc" name="ars_meta[desc]" placeholder="' . esc_attr__( 'Uses the excerpt if empty', 'lz-seo-neo' ) . '">' . esc_textarea( $m['desc'] ) . '</textarea></label></p>';
		echo '<p class="ars-meter" data-for="ars-desc" data-min="70" data-max="160"></p>';
		self::text( 'canonical', __( 'Canonical URL', 'lz-seo-neo' ), $m['canonical'], '', __( 'Leave empty to use the page URL.', 'lz-seo-neo' ) );
		echo '</div>';

		echo '<div class="ars-pane" data-pane="social">';
		self::text( 'og_title', __( 'Facebook / Open Graph title', 'lz-seo-neo' ), $m['og_title'] );
		self::text( 'og_desc', __( 'Facebook / Open Graph description', 'lz-seo-neo' ), $m['og_desc'] );
		echo '<p class="ars-field"><span class="ars-label">' . esc_html__( 'Social image', 'lz-seo-neo' ) . '</span><input type="hidden" name="ars_meta[og_image_id]" value="' . esc_attr( (string) $m['og_image_id'] ) . '" class="ars-media-id"><button type="button" class="button ars-media-pick">' . esc_html__( 'Choose image', 'lz-seo-neo' ) . '</button> <button type="button" class="button-link ars-media-clear">' . esc_html__( 'Remove', 'lz-seo-neo' ) . '</button><span class="ars-media-preview">';
		if ( $m['og_image_id'] ) {
			echo wp_get_attachment_image( $m['og_image_id'], array( 120, 120 ) );
		}
		echo '</span></p>';
		self::text( 'tw_title', __( 'X / Twitter title', 'lz-seo-neo' ), $m['tw_title'] );
		self::text( 'tw_desc', __( 'X / Twitter description', 'lz-seo-neo' ), $m['tw_desc'] );
		echo '</div>';

		echo '<div class="ars-pane" data-pane="aeo">';
		echo '<p class="description">' . esc_html__( 'List the questions a customer or an AI assistant would ask about this page, one per line. The AEO checks verify the page answers each one in a heading and a direct first sentence.', 'lz-seo-neo' ) . '</p>';
		echo '<p class="ars-field"><textarea class="widefat" rows="6" id="ars-questions" name="ars_meta[questions]">' . esc_textarea( $m['questions'] ) . '</textarea></p>';
		echo '<p><button type="button" class="button" id="ars-suggest">' . esc_html__( 'Suggest questions', 'lz-seo-neo' ) . '</button></p>';
		self::check( 'llms', __( 'Exclude from llms.txt', 'lz-seo-neo' ), $m['llms'] );
		self::check( 'md_off', __( 'Disable the Markdown version of this page', 'lz-seo-neo' ), $m['md_off'] );
		echo '</div>';

		echo '<div class="ars-pane" data-pane="adv">';
		self::check( 'noindex', __( 'Hide this page from search engines (noindex)', 'lz-seo-neo' ), $m['noindex'] );
		self::check( 'nofollow', __( 'Do not follow links on this page (nofollow)', 'lz-seo-neo' ), $m['nofollow'] );
		foreach ( array( 'noimageindex' => __( 'No image indexing', 'lz-seo-neo' ), 'nosnippet' => __( 'No snippet (also prevents AI Overview use)', 'lz-seo-neo' ), 'noarchive' => __( 'No cached copy', 'lz-seo-neo' ) ) as $k => $l ) {
			echo '<p class="ars-field"><label><input type="checkbox" name="ars_meta[robots_adv][' . esc_attr( $k ) . ']" value="1" ' . checked( ! empty( $m['robots_adv'][ $k ] ), true, false ) . '> ' . esc_html( $l ) . '</label></p>';
		}
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Schema: page type', 'lz-seo-neo' ) . '</span><select name="ars_meta[schema_page]">';
		foreach ( array( '' => __( 'Default (WebPage)', 'lz-seo-neo' ), 'AboutPage' => __( 'About page', 'lz-seo-neo' ), 'ContactPage' => __( 'Contact page', 'lz-seo-neo' ), 'CollectionPage' => __( 'Collection / listing page', 'lz-seo-neo' ), 'ProfilePage' => __( 'Profile page', 'lz-seo-neo' ) ) as $v => $l ) {
			echo '<option value="' . esc_attr( $v ) . '" ' . selected( $m['schema_page'], $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Schema: main entity', 'lz-seo-neo' ) . '</span><select name="ars_meta[schema_type]">';
		foreach ( array( '' => __( 'Default for this content type', 'lz-seo-neo' ), 'none' => __( 'None (WebPage only)', 'lz-seo-neo' ), 'BlogPosting' => 'BlogPosting', 'Article' => 'Article', 'NewsArticle' => 'NewsArticle', 'Service' => 'Service' ) as $v => $l ) {
			echo '<option value="' . esc_attr( $v ) . '" ' . selected( $m['schema_type'], $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p>';
		self::text( 'bc_title', __( 'Breadcrumb title', 'lz-seo-neo' ), $m['bc_title'] );
		self::check( 'cornerstone', __( 'Cornerstone content (key page)', 'lz-seo-neo' ), $m['cornerstone'] );
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Page type for analysis', 'lz-seo-neo' ) . '</span><select name="ars_meta[page_type]">';
		foreach ( array( '' => sprintf( /* translators: %s: detected type */ __( 'Auto (%s)', 'lz-seo-neo' ), $profile ), 'article' => __( 'Article', 'lz-seo-neo' ), 'page' => __( 'Page', 'lz-seo-neo' ), 'location' => __( 'Location', 'lz-seo-neo' ), 'service' => __( 'Service', 'lz-seo-neo' ), 'product' => __( 'Product', 'lz-seo-neo' ), 'menu_item' => __( 'Menu item', 'lz-seo-neo' ), 'home' => __( 'Home', 'lz-seo-neo' ) ) as $v => $l ) {
			echo '<option value="' . esc_attr( $v ) . '" ' . selected( $m['page_type'], $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p class="ars-field"><label><span class="ars-label">' . esc_html__( 'Content language', 'lz-seo-neo' ) . '</span><select name="ars_meta[content_lang]">';
		foreach ( array( '' => __( 'Site default', 'lz-seo-neo' ), 'auto' => __( 'Auto-detect', 'lz-seo-neo' ), 'en' => 'English', 'vi' => 'Tiếng Việt' ) as $v => $l ) {
			echo '<option value="' . esc_attr( $v ) . '" ' . selected( $m['content_lang'], $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p></div>';
		echo '</div>';

		echo '<aside class="ars-box-side"><div class="ars-scores" id="ars-scores"></div><p><button type="button" class="button" id="ars-reanalyze">' . esc_html__( 'Analyze', 'lz-seo-neo' ) . '</button> <span class="ars-status" id="ars-status"></span></p><div id="ars-results"></div><div id="ars-links"></div></aside></div>';
	}
}
