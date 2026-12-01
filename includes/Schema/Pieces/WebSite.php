<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Frontend\Meta;
use HJL\AnswerReadySEO\Schema\Ids;

defined( 'ABSPATH' ) || exit;

class WebSite {

	public static function build( Ids $ids ) {
		$node = array(
			'@type'       => 'WebSite',
			'@id'         => $ids->website(),
			'url'         => $ids->home(),
			'name'        => Meta::site_name(),
			'description' => (string) get_bloginfo( 'description' ),
			'publisher'   => array( '@id' => $ids->organization() ),
			'inLanguage'  => str_replace( '_', '-', get_locale() ),
		);
		if ( '' === $node['description'] ) {
			unset( $node['description'] );
		}
		$node['potentialAction'] = array(
			'@type'       => 'SearchAction',
			'target'      => array( '@type' => 'EntryPoint', 'urlTemplate' => $ids->home() . '?s={search_term_string}' ),
			'query-input' => 'required name=search_term_string',
		);
		return $node;
	}
}
