<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Core\Industry;
use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Locations\Locations;
use HJL\AnswerReadySEO\Schema\Ids;
use HJL\AnswerReadySEO\Schema\OpeningHours;

defined( 'ABSPATH' ) || exit;

/**
 * Restaurant / LocalBusiness nodes for configured locations.
 */
class Restaurant {

	/**
	 * Schema type of a location: its own business type, else the site default.
	 */
	public static function type( array $l = array() ) {
		if ( ! empty( $l['business_type'] ) && Industry::valid_type( $l['business_type'] ) ) {
			return $l['business_type'];
		}
		$t = (string) Options::get( 'schema.org_type', 'LocalBusiness' );
		return Industry::valid_type( $t ) && 'Organization' !== $t ? $t : 'LocalBusiness';
	}

	/**
	 * Which location nodes belong in the graph for this context.
	 *
	 * @return array[]
	 */
	public static function nodes( array $ctx, Ids $ids ) {
		$all = Locations::all();
		if ( ! $all ) {
			return array();
		}
		$out  = array();
		$post = $ctx['post'];
		if ( 'singular' === $ctx['kind'] && $post ) {
			if ( ! empty( $ctx['front'] ) ) {
				$prim = Locations::primary();
				foreach ( $all as $l ) {
					$out[] = self::node( $l, $ids, $prim && (int) $prim['id'] === (int) $l['id'] );
				}
				return $out;
			}
			$loc = Locations::for_page( $post->ID );
			if ( ! $loc ) {
				$loc = Locations::for_menu_page( $post->ID );
			}
			if ( $loc ) {
				$out[] = self::node( $loc, $ids, true );
			}
			return $out;
		}
		if ( 'home' === $ctx['kind'] ) {
			$prim = Locations::primary();
			foreach ( $all as $l ) {
				$out[] = self::node( $l, $ids, $prim && (int) $prim['id'] === (int) $l['id'] );
			}
		}
		return $out;
	}

	/**
	 * Build one location node.
	 *
	 * @param array $l    Location record.
	 * @param Ids   $ids  Id helper.
	 * @param bool  $full Full node (true) or compact reference.
	 * @return array
	 */
	public static function node( array $l, Ids $ids, $full = true ) {
		$type = self::type( $l );
		$food = Industry::is_food( $type );
		$node = array(
			'@type'  => $type,
			'@id'    => $ids->location( $l ),
			'name'   => $l['name'],
			'parentOrganization' => array( '@id' => $ids->organization() ),
		);
		$page_id = (int) $l['location_page_id'];
		$node['url'] = $page_id ? get_permalink( $page_id ) : $ids->home();
		$addr = array( '@type' => 'PostalAddress' );
		$street = trim( $l['street'] . ( '' !== $l['ward'] ? ', ' . $l['ward'] : '' ), ', ' );
		if ( '' !== $street ) {
			$addr['streetAddress'] = $street;
		}
		if ( '' !== $l['district'] ) {
			$addr['addressLocality'] = $l['district'];
		}
		$region = '' !== $l['region'] ? $l['region'] : $l['city'];
		if ( '' !== $region ) {
			$addr['addressRegion'] = $region;
		}
		if ( '' !== $l['postal'] ) {
			$addr['postalCode'] = $l['postal'];
		}
		if ( '' !== $l['country'] ) {
			$addr['addressCountry'] = $l['country'];
		}
		if ( count( $addr ) > 1 ) {
			$node['address'] = $addr;
		}
		if ( '' !== $l['phone'] ) {
			$node['telephone'] = $l['phone'];
		}
		if ( ! $full ) {
			return $node;
		}
		if ( '' !== $l['email'] ) {
			$node['email'] = $l['email'];
		}
		if ( '' !== $l['lat'] && '' !== $l['lng'] ) {
			$node['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $l['lat'], 'longitude' => (float) $l['lng'] );
		}
		if ( $l['image_id'] ) {
			$src = wp_get_attachment_image_src( (int) $l['image_id'], 'full' );
			if ( $src ) {
				$node['image'] = $src[0];
			}
		}
		$spec = OpeningHours::build( (array) $l['hours'] );
		if ( $spec ) {
			$node['openingHoursSpecification'] = $spec;
		}
		$special = OpeningHours::special( (array) $l['special_hours'] );
		if ( $special ) {
			$node['specialOpeningHoursSpecification'] = $special;
		}
		if ( $food && $l['cuisine'] ) {
			$node['servesCuisine'] = array_values( $l['cuisine'] );
		}
		if ( '' !== $l['price_range'] ) {
			$node['priceRange'] = $l['price_range'];
		}
		if ( '' !== $l['reservation_url'] ) {
			if ( $food ) {
				$node['acceptsReservations'] = $l['reservation_url'];
			}
			$node['potentialAction']     = array(
				'@type'  => 'ReserveAction',
				'target' => array(
					'@type'          => 'EntryPoint',
					'urlTemplate'    => $l['reservation_url'],
					'inLanguage'     => str_replace( '_', '-', get_locale() ),
					'actionPlatform' => array(
						'http://schema.org/DesktopWebPlatform',
						'http://schema.org/MobileWebPlatform',
					),
				),
				'result' => array(
					'@type' => Industry::reservation_result( $type ),
					'name'  => $food ? __( 'Reserve a table', 'lz-seo-neo' ) : __( 'Book online', 'lz-seo-neo' ),
				),
			);
		}
		if ( $food && (int) $l['menu_page_id'] ) {
			$menu_url          = get_permalink( (int) $l['menu_page_id'] );
			$node['hasMenu']   = $ids->menu( $menu_url );
		}
		if ( $l['same_as'] ) {
			$node['sameAs'] = array_values( $l['same_as'] );
		}
		return apply_filters( 'ars_schema_location_node', $node, $l );
	}
}
