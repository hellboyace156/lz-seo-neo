<?php
namespace HJL\AnswerReadySEO\Analysis;

use HJL\AnswerReadySEO\Aeo\AiCrawlers;
use HJL\AnswerReadySEO\Aeo\MarkdownEndpoint;
use HJL\AnswerReadySEO\Aeo\QuestionBank;
use HJL\AnswerReadySEO\Core\Context;
use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Core\PostMeta;
use HJL\AnswerReadySEO\Core\RenderService;
use HJL\AnswerReadySEO\Frontend\Meta;
use HJL\AnswerReadySEO\Locations\Locations;
use HJL\AnswerReadySEO\Schema\Graph;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress glue: builds Analyzer input for a post and runs it.
 */
class PostAnalysis {

	public static function profile( $post ) {
		$stored = (string) get_post_meta( $post->ID, '_ars_page_type', true );
		if ( '' !== $stored ) {
			return $stored;
		}
		if ( Locations::CPT === $post->post_type ) {
			return 'location';
		}
		if ( 'product' === $post->post_type ) {
			return \HJL\AnswerReadySEO\Integrations\WooCommerce::menu_mode() ? 'menu_item' : 'product';
		}
		if ( 'Service' === \HJL\AnswerReadySEO\Schema\Types::entity_for( $post ) ) {
			return 'service';
		}
		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
			return 'home';
		}
		return 'post' === $post->post_type ? 'article' : 'page';
	}

	public static function location_for( $post ) {
		if ( Locations::CPT === $post->post_type ) {
			return Locations::get( $post->ID );
		}
		return Locations::for_page( $post->ID );
	}

	public static function brand() {
		$b = (string) Options::get( 'general.org_name' );
		if ( '' === $b ) {
			$b = (string) Options::get( 'general.site_name' );
		}
		return '' !== $b ? $b : get_bloginfo( 'name' );
	}

	/**
	 * @param \WP_Post $post      Post.
	 * @param array    $overrides Unsaved editor values: content, title, seo_title, desc, slug, focus_kw, noindex, profile.
	 * @return array Analyzer input.
	 */
	public static function input( $post, array $overrides = array() ) {
		$meta    = PostMeta::get( $post->ID );
		$profile = isset( $overrides['profile'] ) && '' !== $overrides['profile'] ? $overrides['profile'] : self::profile( $post );
		$content = array_key_exists( 'content', $overrides ) ? (string) $overrides['content'] : null;
		$render  = RenderService::html( $post, $content, isset( $overrides['render_mode'] ) ? $overrides['render_mode'] : null );
		$ctx     = Context::for_post( $post );

		$kw = isset( $overrides['focus_kw'] ) ? (string) $overrides['focus_kw'] : $meta['focus_kw'];
		$ex = 0;
		if ( '' !== $kw ) {
			$ex = count(
				get_posts(
					array(
						'post_type'   => 'any',
						'post_status' => 'publish',
						'post__not_in' => array( $post->ID ),
						'meta_key'    => '_ars_focus_kw', // phpcs:ignore WordPress.DB.SlowDBQuery
						'meta_value'  => $kw, // phpcs:ignore WordPress.DB.SlowDBQuery
						'fields'      => 'ids',
						'numberposts' => 5,
					)
				)
			);
		}

		$seo_title = isset( $overrides['seo_title'] ) && '' !== $overrides['seo_title'] ? (string) $overrides['seo_title'] : Meta::title( $ctx );
		$desc      = isset( $overrides['desc'] ) ? (string) $overrides['desc'] : ( '' !== $meta['desc'] ? $meta['desc'] : '' );
		$loc       = self::location_for( $post );

		$graph = null;
		if ( 'publish' === $post->post_status ) {
			$graph = Graph::build( $ctx );
		}
		$questions = array_filter( array_map( 'trim', explode( "\n", $meta['questions'] ) ) );
		if ( ! $questions ) {
			$questions = (array) Options::get( 'aeo.questions_default' );
		}

		$policy = AiCrawlers::policy( Options::get( 'aeo.bot_preset' ), (array) Options::get( 'aeo.bot_overrides' ) );
		$cl     = '' !== $meta['content_lang'] ? $meta['content_lang'] : Options::get( 'general.content_lang', 'auto' );

		$in = array(
			'html'              => $render['html'],
			'h1_from_theme'     => 'live' !== $render['mode'],
			'host'              => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			'title'             => isset( $overrides['title'] ) ? (string) $overrides['title'] : get_the_title( $post ),
			'seo_title'         => $seo_title,
			'desc'              => $desc,
			'slug'              => isset( $overrides['slug'] ) ? (string) $overrides['slug'] : (string) $post->post_name,
			'focus_kw'          => $kw,
			'lang'              => $cl,
			'profile'           => $profile,
			'brand'             => self::brand(),
			'business_type'     => \HJL\AnswerReadySEO\Schema\Pieces\Restaurant::type( $loc ? $loc : array() ),
			'location'          => $loc ? $loc : null,
			'questions'         => array_values( $questions ),
			'noindex'           => isset( $overrides['noindex'] ) ? ! empty( $overrides['noindex'] ) : ! empty( $meta['noindex'] ),
			'nosnippet'         => ! empty( $meta['robots_adv']['nosnippet'] ),
			'og_image'          => (bool) ( $meta['og_image_id'] || has_post_thumbnail( $post ) || Options::get( 'general.default_image_id' ) ),
			'kw_used_elsewhere' => $ex,
			'modified_ts'       => strtotime( $post->post_modified_gmt . ' UTC' ),
			'status'            => $post->post_status,
			'ai_search_blocked' => AiCrawlers::blocked_search_bots( $policy ),
			'llms_listed'       => (bool) Options::get( 'aeo.llms_enabled' ) && ! $meta['llms'] && ! $meta['noindex'],
			'md_available'      => '' !== MarkdownEndpoint::url_for_post( $post ),
		);
		if ( $graph ) {
			$in['schema_types'] = Graph::types( $graph );
		}
		return array( 'input' => $in, 'render_mode' => $render['mode'] );
	}

	/**
	 * Run the analysis and return the REST-ready structure.
	 */
	public static function run( $post, array $overrides = array() ) {
		$built = self::input( $post, $overrides );
		$res   = Analyzer::run( $built['input'] );
		$res['render_mode'] = $built['render_mode'];
		$res['seo_title']   = $built['input']['seo_title'];
		$res['desc']        = '' !== $built['input']['desc'] ? $built['input']['desc'] : Meta::excerpt( $post, 155 );
		return $res;
	}

	/**
	 * Persist the three scores for the audit list.
	 */
	public static function store_scores( $post_id, array $scores ) {
		$map = array( 'seo' => '_ars_score_seo', 'readability' => '_ars_score_read', 'aeo' => '_ars_score_aeo' );
		foreach ( $map as $k => $meta_key ) {
			if ( isset( $scores[ $k ] ) && null !== $scores[ $k ] ) {
				update_post_meta( $post_id, $meta_key, (int) $scores[ $k ] );
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}
	}
}
