<?php
namespace HJL\AnswerReadySEO\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * FAQ: dynamic block + [ars_faq] shortcode backed by a per-post repeater (_ars_faq).
 * FAQPage schema is emitted only when the Q&A is visibly rendered on the page.
 */
class Faq {

	public static function init() {
		add_shortcode( 'ars_faq', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'lz_faq', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'ars-blocks', ARS_URL . 'assets/js/blocks.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), ARS_VERSION, true );
		register_block_type(
			ARS_DIR . 'blocks/faq',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
	}

	/**
	 * Sanitize a list of Q&A items.
	 *
	 * @param mixed $items Raw items: list of [q, a].
	 * @return array[]
	 */
	public static function sanitize_items( $items ) {
		$out = array();
		foreach ( (array) $items as $it ) {
			if ( ! is_array( $it ) ) {
				continue;
			}
			$q = isset( $it['q'] ) ? sanitize_text_field( $it['q'] ) : '';
			$a = isset( $it['a'] ) ? wp_kses_post( $it['a'] ) : '';
			if ( '' !== $q && '' !== trim( wp_strip_all_tags( $a ) ) ) {
				$out[] = array( 'q' => $q, 'a' => $a );
			}
		}
		return $out;
	}

	public static function html( array $items ) {
		if ( ! $items ) {
			return '';
		}
		wp_enqueue_style( 'ars-frontend', ARS_URL . 'assets/css/frontend.css', array(), ARS_VERSION );
		$out = '<div class="ars-faq">';
		foreach ( $items as $it ) {
			$out .= '<details class="ars-faq-item"><summary>' . esc_html( $it['q'] ) . '</summary><div class="ars-faq-answer">' . wp_kses_post( wpautop( $it['a'] ) ) . '</div></details>';
		}
		return $out . '</div>';
	}

	public static function render_block( $attrs ) {
		$items = isset( $attrs['items'] ) ? self::sanitize_items( $attrs['items'] ) : array();
		return self::html( $items );
	}

	public static function shortcode( $atts ) {
		$post = get_post();
		if ( ! $post ) {
			return '';
		}
		$items = self::sanitize_items( get_post_meta( $post->ID, '_ars_faq', true ) );
		return self::html( $items );
	}

	/**
	 * FAQ items that are visibly rendered on a post: block items plus shortcode repeater items.
	 *
	 * @param \WP_Post $post Post.
	 * @return array[]
	 */
	public static function items_for_post( $post ) {
		$items   = array();
		$content = (string) $post->post_content;
		if ( function_exists( 'has_blocks' ) && has_blocks( $content ) ) {
			$items = array_merge( $items, self::from_blocks( parse_blocks( $content ) ) );
		}
		if ( false !== strpos( $content, '[ars_faq' ) ) {
			$items = array_merge( $items, self::sanitize_items( get_post_meta( $post->ID, '_ars_faq', true ) ) );
		}
		return $items;
	}

	private static function from_blocks( array $blocks ) {
		$out = array();
		foreach ( $blocks as $b ) {
			if ( isset( $b['blockName'] ) && 'ars/faq' === $b['blockName'] && ! empty( $b['attrs']['items'] ) ) {
				$out = array_merge( $out, self::sanitize_items( $b['attrs']['items'] ) );
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				$out = array_merge( $out, self::from_blocks( $b['innerBlocks'] ) );
			}
		}
		return $out;
	}
}
