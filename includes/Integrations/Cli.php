<?php
namespace HJL\AnswerReadySEO\Integrations;

use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * WP-CLI: wp ars audit | import | flush | llms
 */
class Cli {

	public static function init() {
		\WP_CLI::add_command( 'ars', __CLASS__ );
	}

	/**
	 * Audit published content and print average scores.
	 *
	 * ## OPTIONS
	 *
	 * [--post_type=<type>]
	 * : Post type. Default: page.
	 *
	 * [--limit=<n>]
	 * : Maximum posts. Default: 50.
	 *
	 * @param array $args  Positional.
	 * @param array $assoc Assoc.
	 */
	public function audit( $args, $assoc ) {
		$pt    = isset( $assoc['post_type'] ) ? sanitize_key( $assoc['post_type'] ) : 'page';
		$limit = isset( $assoc['limit'] ) ? max( 1, (int) $assoc['limit'] ) : 50;
		$ids   = get_posts( array( 'post_type' => $pt, 'post_status' => 'publish', 'numberposts' => $limit, 'fields' => 'ids' ) );
		$rows  = array();
		foreach ( $ids as $id ) {
			$res = \HJL\AnswerReadySEO\Rest\RestController::analyze_post( get_post( $id ) );
			$rows[] = array(
				'ID'    => $id,
				'Title' => get_the_title( $id ),
				'SEO'   => $res['scores']['seo'],
				'Read'  => $res['scores']['readability'],
				'AEO'   => $res['scores']['aeo'],
			);
		}
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'ID', 'Title', 'SEO', 'Read', 'AEO' ) );
	}

	/**
	 * Clear all caches (sitemap, llms.txt, markdown, redirect map).
	 */
	public function flush() {
		Options::bump_cache();
		\HJL\AnswerReadySEO\Redirects\RedirectRepository::invalidate();
		\WP_CLI::success( 'Caches cleared.' );
	}

	/**
	 * Import data from another SEO plugin.
	 *
	 * ## OPTIONS
	 *
	 * <source>
	 * : yoast or rankmath.
	 *
	 * [--overwrite]
	 * : Overwrite existing values.
	 *
	 * @param array $args  Positional.
	 * @param array $assoc Assoc.
	 */
	public function import( $args, $assoc ) {
		$src = isset( $args[0] ) ? $args[0] : '';
		$res = \HJL\AnswerReadySEO\Import\Importer::run( $src, array( 'overwrite' => isset( $assoc['overwrite'] ) ) );
		if ( is_wp_error( $res ) ) {
			\WP_CLI::error( $res->get_error_message() );
		}
		\WP_CLI::success( sprintf( 'Imported: %d posts, %d terms, %d redirects.', $res['posts'], $res['terms'], $res['redirects'] ) );
	}
}
