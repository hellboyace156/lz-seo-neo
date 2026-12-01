<?php
namespace HJL\AnswerReadySEO\Schema;

use HJL\AnswerReadySEO\Core\Compat;
use HJL\AnswerReadySEO\Core\Context;
use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Schema\Pieces\Article;
use HJL\AnswerReadySEO\Schema\Pieces\BreadcrumbList;
use HJL\AnswerReadySEO\Schema\Pieces\FaqPage;
use HJL\AnswerReadySEO\Schema\Pieces\Menu;
use HJL\AnswerReadySEO\Schema\Pieces\Organization;
use HJL\AnswerReadySEO\Schema\Pieces\Restaurant;
use HJL\AnswerReadySEO\Schema\Pieces\Service;
use HJL\AnswerReadySEO\Schema\Pieces\WebPage;
use HJL\AnswerReadySEO\Schema\Pieces\WebSite;

defined( 'ABSPATH' ) || exit;

/**
 * JSON-LD @graph builder and printer.
 */
class Graph {

	public static function init() {
		if ( Compat::owns( 'schema' ) && Options::get( 'schema.enabled' ) ) {
			add_action( 'wp_head', array( __CLASS__, 'print_graph' ), 30 );
		}
	}

	public static function print_graph() {
		if ( ! apply_filters( 'ars_output_enabled', true ) ) {
			return;
		}
		$ctx = Context::get();
		if ( 'other' === $ctx['kind'] || '404' === $ctx['kind'] ) {
			return;
		}
		$graph = self::build( $ctx );
		if ( ! $graph ) {
			return;
		}
		echo '<script type="application/ld+json" class="ars-schema-graph">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n";
	}

	/**
	 * Build the JSON-LD document for a context.
	 *
	 * @param array $ctx Context.
	 * @return array|null
	 */
	public static function build( array $ctx ) {
		$nodes = array();
		$ids   = new Ids();

		$org = Organization::build( $ids );
		if ( $org ) {
			$nodes[] = $org;
		}
		$nodes[] = WebSite::build( $ids );

		$page = WebPage::build( $ctx, $ids );
		if ( $page ) {
			$nodes[] = $page;
		}
		$bc = BreadcrumbList::build( $ctx, $ids );
		if ( $bc ) {
			$nodes[] = $bc;
		}
		if ( 'singular' === $ctx['kind'] && $ctx['post'] ) {
			$art = Article::build( $ctx['post'], $ids );
			if ( $art ) {
				$nodes[] = $art;
			}
			$svc = Service::build( $ctx['post'], $ids );
			if ( $svc ) {
				$nodes[] = $svc;
			}
			$faq = FaqPage::build( $ctx['post'], $ids );
			if ( $faq ) {
				$nodes[] = $faq;
			}
		}
		foreach ( Restaurant::nodes( $ctx, $ids ) as $n ) {
			$nodes[] = $n;
		}
		$menu = Menu::build( $ctx, $ids );
		if ( $menu ) {
			foreach ( $menu as $n ) {
				$nodes[] = $n;
			}
		}
		$nodes = apply_filters( 'ars_schema_nodes', array_values( array_filter( $nodes ) ), $ctx );
		if ( ! $nodes ) {
			return null;
		}
		return array( '@context' => 'https://schema.org', '@graph' => $nodes );
	}

	/**
	 * Types present in a graph (for the AEO structured-data check).
	 */
	public static function types( array $graph ) {
		$types = array();
		foreach ( isset( $graph['@graph'] ) ? $graph['@graph'] : array() as $n ) {
			foreach ( (array) ( isset( $n['@type'] ) ? $n['@type'] : array() ) as $t ) {
				$types[ $t ] = true;
			}
		}
		return array_keys( $types );
	}
}
