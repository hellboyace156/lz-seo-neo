<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Frontend\Breadcrumbs;
use HJL\AnswerReadySEO\Schema\Ids;

defined( 'ABSPATH' ) || exit;

class BreadcrumbList {

	public static function build( array $ctx, Ids $ids ) {
		$trail = Breadcrumbs::trail( $ctx );
		if ( count( $trail ) < 2 ) {
			return null;
		}
		$url   = WebPage::page_url( $ctx );
		$items = array();
		foreach ( $trail as $i => $it ) {
			$entry = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $it[0],
			);
			$item_url = '' !== $it[1] ? (string) $it[1] : $url;
			if ( '' !== $item_url ) {
				$entry['item'] = $item_url;
			}
			$items[] = $entry;
		}
		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $ids->breadcrumb( $url ),
			'itemListElement' => $items,
		);
	}
}
