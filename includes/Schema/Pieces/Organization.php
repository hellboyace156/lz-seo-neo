<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Frontend\Meta;
use HJL\AnswerReadySEO\Schema\Ids;

defined( 'ABSPATH' ) || exit;

class Organization {

	public static function build( Ids $ids ) {
		$name = (string) Options::get( 'general.org_name', '' );
		if ( '' === $name ) {
			$name = Meta::site_name();
		}
		$node = array(
			'@type' => 'Organization',
			'@id'   => $ids->organization(),
			'name'  => $name,
			'url'   => $ids->home(),
		);
		$logo = (int) Options::get( 'general.org_logo_id', 0 );
		if ( $logo ) {
			$src = wp_get_attachment_image_src( $logo, 'full' );
			if ( $src ) {
				$node['logo'] = array(
					'@type'      => 'ImageObject',
					'@id'        => $ids->home() . '#logo',
					'url'        => $src[0],
					'contentUrl' => $src[0],
					'width'      => (int) $src[1],
					'height'     => (int) $src[2],
				);
				$node['image'] = array( '@id' => $ids->home() . '#logo' );
			}
		}
		$same = array_values( array_filter( array_map( 'esc_url_raw', (array) Options::get( 'general.same_as', array() ) ) ) );
		if ( $same ) {
			$node['sameAs'] = $same;
		}
		return $node;
	}
}
