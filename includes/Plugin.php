<?php
namespace HJL\AnswerReadySEO;

use HJL\AnswerReadySEO\Core\Compat;
use HJL\AnswerReadySEO\Core\Installer;

defined( 'ABSPATH' ) || exit;

/**
 * Bootstraps all modules.
 */
class Plugin {

	/** @var Plugin|null */
	private static $instance = null;
	private $booted          = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function boot() {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		Installer::maybe_upgrade();
		Compat::detect();

		add_action( 'init', array( $this, 'load_textdomain' ), 1 );

		// Always on.
		Locations\Locations::init();
		Redirects\Redirector::init();
		Redirects\NotFoundMonitor::init();
		Core\Cron::init();
		Core\Router::init();
		Aeo\BotLogger::init();
		Aeo\MarkdownEndpoint::init();
		Frontend\RobotsTxt::init();
		Frontend\Breadcrumbs::init();
		Frontend\Faq::init();
		Integrations\WooCommerce::init();
		Integrations\Themes::init();
		Core\RenderToken::init();
		Integrations\Divi::init();
		Integrations\IndexNow::init();
		Rest\RestController::init();

		// Front end output (each class checks Compat::owns itself).
		if ( ! is_admin() ) {
			Frontend\Head::init();
			Frontend\Social::init();
			Frontend\Hreflang::init();
			Schema\Graph::init();
		}
		Sitemap\Sitemap::init();

		if ( is_admin() ) {
			Admin\Admin::init();
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			Integrations\Cli::init();
		}
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'lz-seo-neo', false, dirname( plugin_basename( ARS_FILE ) ) . '/languages' );
	}

	/**
	 * Register hidden post/term meta (not exposed in REST; saving happens through our own routes/forms).
	 */
	public function register_meta() {
		$keys = array(
			'_ars_title', '_ars_desc', '_ars_focus_kw', '_ars_canonical', '_ars_noindex', '_ars_nofollow',
			'_ars_og_title', '_ars_og_desc', '_ars_og_image_id', '_ars_tw_title', '_ars_tw_desc', '_ars_bc_title',
			'_ars_cornerstone', '_ars_page_type', '_ars_content_lang', '_ars_location_id', '_ars_llms', '_ars_md_off',
			'_ars_score_seo', '_ars_score_read', '_ars_score_aeo',
		);
		$auth = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};
		foreach ( $keys as $key ) {
			register_post_meta( '', $key, array( 'single' => true, 'show_in_rest' => false, 'auth_callback' => $auth ) );
		}
	}
}
