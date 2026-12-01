<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Frontend\Meta;
use HJL\AnswerReadySEO\Schema\Ids;
use HJL\AnswerReadySEO\Schema\Types;

defined( 'ABSPATH' ) || exit;

/**
 * Service node for pages mapped to the "Service" entity type.
 */
class Service {

	public static function build( $post, Ids $ids ) {
		if ( 'Service' !== Types::entity_for( $post ) ) {
			return null;
		}
		$url = get_permalink( $post );
		$ctx = array( 'kind' => 'singular', 'post' => $post, 'term' => null, 'author' => null, 'pt' => $post->post_type, 'paged' => 1, 'max_pages' => 1, 'front' => false );
		$node = array(
			'@type'            => 'Service',
			'@id'              => $url . '#service',
			'name'             => wp_strip_all_tags( get_the_title( $post ) ),
			'url'              => $url,
			'mainEntityOfPage' => array( '@id' => $ids->webpage( $url ) ),
			'provider'         => array( '@id' => $ids->organization() ),
		);
		$desc = Meta::description( $ctx );
		if ( '' !== $desc ) {
			$node['description'] = $desc;
		}
		$img = Meta::image( $ctx );
		if ( $img ) {
			$node['image'] = $img['url'];
		}
		$area = array_values( array_filter( (array) Options::get( 'schema.area_served', array() ) ) );
		if ( $area ) {
			$node['areaServed'] = count( $area ) > 1 ? $area : $area[0];
		}
		return apply_filters( 'ars_schema_service_node', $node, $post );
	}
}
