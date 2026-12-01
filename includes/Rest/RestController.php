<?php
namespace HJL\AnswerReadySEO\Rest;

use HJL\AnswerReadySEO\Aeo\BotLogger;
use HJL\AnswerReadySEO\Aeo\LlmsService;
use HJL\AnswerReadySEO\Analysis\PostAnalysis;
use HJL\AnswerReadySEO\Core\Context;
use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Core\PostMeta;
use HJL\AnswerReadySEO\Import\Importer;
use HJL\AnswerReadySEO\Redirects\NotFoundMonitor;
use HJL\AnswerReadySEO\Redirects\RedirectRepository;
use HJL\AnswerReadySEO\Schema\Graph;
use HJL\AnswerReadySEO\Schema\Validator;

defined( 'ABSPATH' ) || exit;

/**
 * REST API: namespace lz-seo-neo/v1.
 */
class RestController {

	const NS = 'lz-seo-neo/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		$edit_post = array( __CLASS__, 'can_edit_post' );
		$manage    = array( __CLASS__, 'can_manage' );
		$redir     = array( __CLASS__, 'can_redirects' );

		register_rest_route( self::NS, '/analyze', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'analyze' ), 'permission_callback' => $edit_post ) );
		register_rest_route( self::NS, '/schema/(?P<id>\d+)', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'schema' ), 'permission_callback' => $edit_post ) );
		register_rest_route( self::NS, '/links/(?P<id>\d+)', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'links' ), 'permission_callback' => $edit_post ) );
		register_rest_route( self::NS, '/bulk', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'bulk' ), 'permission_callback' => array( __CLASS__, 'can_bulk' ) ) );
		register_rest_route( self::NS, '/doctor', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'doctor' ), 'permission_callback' => array( __CLASS__, 'can_manage' ) ) );
		register_rest_route( self::NS, '/audit', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'audit' ), 'permission_callback' => array( __CLASS__, 'can_bulk' ) ) );
		register_rest_route( self::NS, '/llms/preview', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'llms_preview' ), 'permission_callback' => $manage ) );
		register_rest_route( self::NS, '/bots/stats', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'bots_stats' ), 'permission_callback' => $manage ) );
		register_rest_route( self::NS, '/import/(?P<source>[a-z]+)', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'import' ), 'permission_callback' => $manage ) );

		register_rest_route( self::NS, '/redirects', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'redirects_list' ), 'permission_callback' => $redir ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'redirects_save' ), 'permission_callback' => $redir ),
		) );
		register_rest_route( self::NS, '/redirects/(?P<id>\d+)', array(
			array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'redirects_delete' ), 'permission_callback' => $redir ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'redirects_toggle' ), 'permission_callback' => $redir ),
		) );
		register_rest_route( self::NS, '/404', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'nf_list' ), 'permission_callback' => $redir ),
			array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'nf_clear' ), 'permission_callback' => $redir ),
		) );
		register_rest_route( self::NS, '/404/(?P<id>\d+)', array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'nf_delete' ), 'permission_callback' => $redir ) );
	}

	/* ---------- permissions ---------- */

	public static function can_edit_post( $req ) {
		$id = (int) $req->get_param( 'post_id' );
		if ( ! $id ) {
			$id = (int) $req->get_param( 'id' );
		}
		return $id ? current_user_can( 'edit_post', $id ) : false;
	}

	public static function can_bulk() {
		return current_user_can( 'edit_others_posts' );
	}

	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	public static function can_redirects() {
		return current_user_can( 'ars_manage_redirects' ) || current_user_can( 'manage_options' );
	}

	/* ---------- handlers ---------- */

	/**
	 * Used by WP-CLI and the audit.
	 */
	public static function analyze_post( $post, array $overrides = array() ) {
		return PostAnalysis::run( $post, $overrides );
	}

	public static function analyze( \WP_REST_Request $req ) {
		$post = get_post( (int) $req->get_param( 'post_id' ) );
		if ( ! $post ) {
			return new \WP_Error( 'ars_not_found', 'Post not found.', array( 'status' => 404 ) );
		}
		$ov = array();
		foreach ( array( 'content', 'title', 'seo_title', 'desc', 'slug', 'focus_kw', 'profile' ) as $k ) {
			if ( null !== $req->get_param( $k ) ) {
				$ov[ $k ] = (string) $req->get_param( $k );
			}
		}
		if ( null !== $req->get_param( 'noindex' ) ) {
			$ov['noindex'] = (bool) $req->get_param( 'noindex' );
		}
		$res = PostAnalysis::run( $post, $ov );
		if ( empty( $ov ) || ( 1 === count( $ov ) && isset( $ov['profile'] ) ) ) {
			PostAnalysis::store_scores( $post->ID, $res['scores'] );
		}
		return rest_ensure_response( $res );
	}

	public static function schema( \WP_REST_Request $req ) {
		$post = get_post( (int) $req['id'] );
		if ( ! $post ) {
			return new \WP_Error( 'ars_not_found', 'Post not found.', array( 'status' => 404 ) );
		}
		$graph = Graph::build( Context::for_post( $post ) );
		return rest_ensure_response(
			array(
				'graph'  => $graph,
				'issues' => $graph ? Validator::validate( $graph ) : array(),
				'types'  => $graph ? Graph::types( $graph ) : array(),
			)
		);
	}

	/**
	 * Internal link suggestions + orphan check.
	 */
	public static function links( \WP_REST_Request $req ) {
		global $wpdb;
		$post = get_post( (int) $req['id'] );
		if ( ! $post ) {
			return new \WP_Error( 'ars_not_found', 'Post not found.', array( 'status' => 404 ) );
		}
		$kw    = (string) get_post_meta( $post->ID, '_ars_focus_kw', true );
		$query = '' !== $kw ? $kw : $post->post_title;
		$types = array_values( get_post_types( array( 'public' => true ) ) );
		$types = array_diff( $types, array( 'attachment' ) );
		$q     = new \WP_Query(
			array(
				's'                      => $query,
				'post_type'              => $types,
				'post_status'            => 'publish',
				'post__not_in'           => array( $post->ID ),
				'posts_per_page'         => 8,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
		$sug = array();
		foreach ( $q->posts as $p ) {
			$sug[] = array( 'id' => $p->ID, 'title' => get_the_title( $p ), 'url' => get_permalink( $p ), 'type' => $p->post_type );
		}
		$path     = (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH );
		$incoming = 0;
		if ( '' !== $path && '/' !== $path ) {
			$incoming = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND ID <> %d AND post_type NOT IN ('revision','nav_menu_item') AND post_content LIKE %s", $post->ID, '%' . $wpdb->esc_like( $path ) . '%' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return rest_ensure_response( array( 'suggestions' => $sug, 'incoming' => $incoming, 'orphan' => 0 === $incoming ) );
	}

	/**
	 * Bulk edit: rows = [ { id, title, desc, focus_kw, noindex } ].
	 */
	public static function bulk( \WP_REST_Request $req ) {
		$rows  = (array) $req->get_param( 'rows' );
		$saved = array();
		foreach ( array_slice( $rows, 0, 200 ) as $row ) {
			$id = isset( $row['id'] ) ? (int) $row['id'] : 0;
			if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$data = array_intersect_key( (array) $row, array_flip( array( 'title', 'desc', 'focus_kw', 'noindex', 'canonical' ) ) );
			if ( PostMeta::save( $id, $data ) ) {
				$saved[] = $id;
			}
		}
		return rest_ensure_response( array( 'saved' => $saved ) );
	}

	/**
	 * Batch audit. Request: post_types[], offset, limit. Always uses the fast "content" render mode.
	 */
	public static function doctor() {
		return rest_ensure_response( array( 'reports' => \HJL\AnswerReadySEO\Admin\HeadDoctor::run() ) );
	}

	public static function audit( \WP_REST_Request $req ) {
		$types  = (array) $req->get_param( 'post_types' );
		$types  = $types ? array_values( array_intersect( array_map( 'sanitize_key', $types ), get_post_types( array( 'public' => true ) ) ) ) : array( 'page', 'post' );
		$offset = max( 0, (int) $req->get_param( 'offset' ) );
		$limit  = max( 1, min( 25, (int) $req->get_param( 'limit' ) ) );
		$q      = new \WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'offset'         => $offset,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$rows = array();
		foreach ( $q->posts as $p ) {
			$res = PostAnalysis::run( $p, array( 'render_mode' => 'content' ) );
			PostAnalysis::store_scores( $p->ID, $res['scores'] );
			$fails = 0;
			foreach ( $res['results'] as $r ) {
				if ( 'bad' === $r['status'] ) {
					++$fails;
				}
			}
			$rows[] = array(
				'id'     => $p->ID,
				'title'  => get_the_title( $p ),
				'type'   => $p->post_type,
				'scores' => $res['scores'],
				'issues' => $fails,
				'url'    => get_edit_post_link( $p->ID, 'raw' ),
			);
		}
		return rest_ensure_response(
			array(
				'rows'  => $rows,
				'total' => (int) $q->found_posts,
				'next'  => $offset + count( $rows ) < (int) $q->found_posts ? $offset + count( $rows ) : null,
			)
		);
	}

	public static function llms_preview() {
		delete_transient( 'ars_llms_s_' . Options::cache_ver() );
		$txt = LlmsService::build();
		return rest_ensure_response( array( 'text' => $txt, 'bytes' => strlen( $txt ), 'url' => home_url( '/llms.txt' ) ) );
	}

	public static function bots_stats( \WP_REST_Request $req ) {
		$days = max( 1, min( 365, (int) ( $req->get_param( 'days' ) ? $req->get_param( 'days' ) : 30 ) ) );
		return rest_ensure_response(
			array(
				'totals'  => BotLogger::totals( $days ),
				'daily'   => BotLogger::daily( $days ),
				'paths'   => BotLogger::top_paths( $days ),
				'special' => BotLogger::fetched_special( 90 ),
			)
		);
	}

	public static function import( \WP_REST_Request $req ) {
		$res = Importer::run( (string) $req['source'], array( 'overwrite' => (bool) $req->get_param( 'overwrite' ) ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
	}

	public static function redirects_list( \WP_REST_Request $req ) {
		$search = sanitize_text_field( (string) $req->get_param( 'search' ) );
		$page   = max( 1, (int) $req->get_param( 'page' ) );
		$per    = 50;
		return rest_ensure_response(
			array(
				'rows'  => RedirectRepository::list_rows( array( 'search' => $search, 'per_page' => $per, 'offset' => ( $page - 1 ) * $per ) ),
				'total' => RedirectRepository::count( $search ),
			)
		);
	}

	public static function redirects_save( \WP_REST_Request $req ) {
		$id = RedirectRepository::save(
			(string) $req->get_param( 'source' ),
			(string) $req->get_param( 'target' ),
			(int) ( $req->get_param( 'status' ) ? $req->get_param( 'status' ) : 301 ),
			(string) ( $req->get_param( 'match_type' ) ? $req->get_param( 'match_type' ) : 'exact' ),
			'manual',
			(string) $req->get_param( 'note' )
		);
		if ( ! $id ) {
			return new \WP_Error( 'ars_redirect_invalid', 'Invalid redirect. Check the source, target and status.', array( 'status' => 400 ) );
		}
		return rest_ensure_response( array( 'id' => $id ) );
	}

	public static function redirects_delete( \WP_REST_Request $req ) {
		RedirectRepository::delete( (int) $req['id'] );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function redirects_toggle( \WP_REST_Request $req ) {
		RedirectRepository::toggle( (int) $req['id'], (bool) $req->get_param( 'enabled' ) );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public static function nf_list( \WP_REST_Request $req ) {
		$page = max( 1, (int) $req->get_param( 'page' ) );
		return rest_ensure_response( array( 'rows' => NotFoundMonitor::rows( 100, ( $page - 1 ) * 100 ), 'total' => NotFoundMonitor::count() ) );
	}

	public static function nf_delete( \WP_REST_Request $req ) {
		NotFoundMonitor::delete( (int) $req['id'] );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function nf_clear() {
		NotFoundMonitor::clear();
		return rest_ensure_response( array( 'cleared' => true ) );
	}
}
