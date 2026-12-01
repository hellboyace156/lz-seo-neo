<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Frontend\Meta;
use HJL\AnswerReadySEO\Locations\Locations;
use HJL\AnswerReadySEO\Schema\Ids;

defined( 'ABSPATH' ) || exit;

class WebPage {

	const TYPES = array( 'WebPage', 'AboutPage', 'ContactPage', 'FAQPage', 'CollectionPage', 'ProfilePage', 'SearchResultsPage' );

	public static function page_url( array $ctx ) {
		$url = Meta::canonical( $ctx );
		if ( '' === $url ) {
			$url = home_url( '/' );
		}
		return $url;
	}

	public static function build( array $ctx, Ids $ids ) {
		$url  = self::page_url( $ctx );
		$type = 'WebPage';
		$post = $ctx['post'];
		if ( 'search' === $ctx['kind'] ) {
			$type = 'SearchResultsPage';
		} elseif ( in_array( $ctx['kind'], array( 'term', 'pt_archive', 'author', 'date', 'archive', 'home' ), true ) ) {
			$type = 'CollectionPage';
		} elseif ( 'singular' === $ctx['kind'] && $post ) {
			$type = \HJL\AnswerReadySEO\Schema\Types::page_for( $post );
		}
		$node = array(
			'@type'      => $type,
			'@id'        => $ids->webpage( $url ),
			'url'        => $url,
			'name'       => Meta::title( $ctx ),
			'isPartOf'   => array( '@id' => $ids->website() ),
			'inLanguage' => str_replace( '_', '-', get_locale() ),
		);
		$desc = Meta::description( $ctx );
		if ( '' !== $desc ) {
			$node['description'] = $desc;
		}
		$img = Meta::image( $ctx );
		if ( $img ) {
			$node['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $img['url'] );
		}
		if ( 'singular' === $ctx['kind'] && $post ) {
			$node['datePublished'] = get_post_time( 'c', true, $post );
			$node['dateModified']  = get_post_modified_time( 'c', true, $post );
			$loc                   = Locations::for_page( $post->ID );
			if ( $loc ) {
				$node['about'] = array( '@id' => $ids->location( $loc ) );
			}
		}
		$node['breadcrumb'] = array( '@id' => $ids->breadcrumb( $url ) );
		if ( 'singular' === $ctx['kind'] && 'post' === ( $post ? $post->post_type : '' ) ) {
			unset( $node['about'] );
		}
		return $node;
	}
}
