<?php
namespace HJL\AnswerReadySEO\Integrations;

use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Divi / page-builder friendliness.
 *  - Shortcode-based builders keep page text inside shortcodes, so the analyzer should read rendered output
 *    (RenderService does that); this class only adds light hooks.
 *  - Divi prints its own Open Graph-less head; nothing to disable. We ensure the meta box is shown in Divi's backend builder.
 */
class Divi {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'setup' ), 20 );
	}

	public static function active() {
		return function_exists( 'et_setup_theme' ) || defined( 'ET_BUILDER_VERSION' ) || 'Divi' === wp_get_theme()->get( 'Name' ) || 'Divi' === wp_get_theme()->get_template();
	}

	public static function setup() {
		if ( ! self::active() ) {
			return;
		}
		// Divi's frontend builder loads the page with ?et_fb=1; keep SEO output out of that preview.
		add_filter( 'ars_output_enabled', array( __CLASS__, 'allow_output' ) );
		add_action( 'save_post', array( __CLASS__, 'on_save' ), 20, 2 );
	}

	public static function allow_output( $enabled ) {
		if ( isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
			return false;
		}
		return $enabled;
	}

	/**
	 * Divi saves content through the builder; make sure derived caches (markdown, llms.txt, sitemap) refresh.
	 */
	public static function on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || ! $post || 'publish' !== $post->post_status ) {
			return;
		}
		Options::bump_cache();
	}
}
