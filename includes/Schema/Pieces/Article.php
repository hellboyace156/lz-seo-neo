<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Frontend\Meta;
use HJL\AnswerReadySEO\Schema\Ids;
use HJL\AnswerReadySEO\Schema\Types;

defined( 'ABSPATH' ) || exit;

class Article {

	public static function build( $post, Ids $ids ) {
		$type = Types::entity_for( $post );
		if ( ! in_array( $type, array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) ) {
			return null;
		}
		$url  = get_permalink( $post );
		$ctx  = array( 'kind' => 'singular', 'post' => $post, 'term' => null, 'author' => null, 'pt' => $post->post_type, 'paged' => 1, 'max_pages' => 1, 'front' => false );
		$node = array(
			'@type'            => $type,
			'@id'              => $ids->article( $url ),
			'isPartOf'         => array( '@id' => $ids->webpage( $url ) ),
			'mainEntityOfPage' => array( '@id' => $ids->webpage( $url ) ),
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'datePublished'    => get_post_time( 'c', true, $post ),
			'dateModified'     => get_post_modified_time( 'c', true, $post ),
			'author'           => array(
				'@type' => 'Person',
				'@id'   => $ids->person( get_the_author_meta( 'user_nicename', $post->post_author ) ),
				'name'  => get_the_author_meta( 'display_name', $post->post_author ),
			),
			'publisher'        => array( '@id' => $ids->organization() ),
			'inLanguage'       => str_replace( '_', '-', get_locale() ),
		);
		$img = Meta::image( $ctx );
		if ( $img ) {
			$node['image'] = array( '@type' => 'ImageObject', 'url' => $img['url'], 'width' => $img['width'], 'height' => $img['height'] );
		}
		$desc = Meta::description( $ctx );
		if ( '' !== $desc ) {
			$node['description'] = $desc;
		}
		return $node;
	}
}
