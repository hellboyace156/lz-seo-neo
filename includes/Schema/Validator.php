<?php
namespace HJL\AnswerReadySEO\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Required / recommended property checks per schema type (used by the editor Schema tab and the audit).
 * Pure PHP.
 */
class Validator {

	public static function rules() {
		return array(
			'Restaurant'     => array(
				'required'    => array( 'name', 'address', 'telephone' ),
				'recommended' => array( 'geo', 'openingHoursSpecification', 'servesCuisine', 'priceRange', 'image', 'url', 'acceptsReservations', 'hasMenu' ),
			),
			'LocalBusiness'  => array(
				'required'    => array( 'name', 'address' ),
				'recommended' => array( 'telephone', 'geo', 'openingHoursSpecification', 'priceRange', 'image', 'url' ),
			),
			'Organization'   => array(
				'required'    => array( 'name' ),
				'recommended' => array( 'url', 'logo', 'sameAs' ),
			),
			'WebSite'        => array(
				'required'    => array( 'name', 'url' ),
				'recommended' => array( 'potentialAction' ),
			),
			'WebPage'        => array(
				'required'    => array( 'name', 'url' ),
				'recommended' => array( 'description', 'breadcrumb', 'datePublished', 'dateModified' ),
			),
			'BlogPosting'    => array(
				'required'    => array( 'headline', 'datePublished', 'author' ),
				'recommended' => array( 'image', 'dateModified', 'publisher', 'description' ),
			),
			'Service'        => array(
				'required'    => array( 'name', 'provider' ),
				'recommended' => array( 'description', 'areaServed', 'url', 'image' ),
			),
			'BreadcrumbList' => array(
				'required'    => array( 'itemListElement' ),
				'recommended' => array(),
			),
			'FAQPage'        => array(
				'required'    => array( 'mainEntity' ),
				'recommended' => array(),
			),
			'Menu'           => array(
				'required'    => array( 'name', 'hasMenuSection' ),
				'recommended' => array( 'url' ),
			),
			'MenuItem'       => array(
				'required'    => array( 'name' ),
				'recommended' => array( 'description', 'offers', 'image', 'suitableForDiet' ),
			),
		);
	}

	/**
	 * @param array $graph JSON-LD document with @graph.
	 * @return array[] list of [ type, level (error|warning), property ]
	 */
	public static function validate( array $graph ) {
		$rules  = self::rules();
		$issues = array();
		$nodes  = isset( $graph['@graph'] ) ? $graph['@graph'] : array();
		self::walk( $nodes, $rules, $issues );
		return $issues;
	}

	private static function walk( array $nodes, array $rules, array &$issues ) {
		foreach ( $nodes as $n ) {
			if ( ! is_array( $n ) ) {
				continue;
			}
			if ( isset( $n['@type'] ) ) {
				foreach ( (array) $n['@type'] as $raw_type ) {
					$type = self::rule_key( $raw_type, $rules );
					if ( null !== $type ) {
						foreach ( $rules[ $type ]['required'] as $p ) {
							if ( self::empty_prop( $n, $p ) ) {
								$issues[] = array( 'type' => $raw_type, 'level' => 'error', 'property' => $p );
							}
						}
						foreach ( $rules[ $type ]['recommended'] as $p ) {
							if ( self::empty_prop( $n, $p ) ) {
								$issues[] = array( 'type' => $raw_type, 'level' => 'warning', 'property' => $p );
							}
						}
						break;
					}
				}
			}
			foreach ( $n as $k => $v ) {
				if ( 'hasMenuSection' === $k || 'hasMenuItem' === $k ) {
					self::walk( is_array( $v ) && isset( $v[0] ) ? $v : array( $v ), $rules, $issues );
				}
			}
		}
	}

	/**
	 * Map a node type to a rule set: exact match, Article variants, food businesses, other local businesses.
	 */
	public static function rule_key( $type, array $rules ) {
		if ( isset( $rules[ $type ] ) ) {
			return $type;
		}
		if ( in_array( $type, array( 'Article', 'NewsArticle' ), true ) ) {
			return 'BlogPosting';
		}
		if ( in_array( $type, array( 'AboutPage', 'ContactPage', 'CollectionPage', 'ProfilePage', 'SearchResultsPage' ), true ) ) {
			return 'WebPage';
		}
		if ( \HJL\AnswerReadySEO\Core\Industry::is_food( $type ) ) {
			return 'Restaurant';
		}
		if ( \HJL\AnswerReadySEO\Core\Industry::valid_type( $type ) && 'Organization' !== $type ) {
			return 'LocalBusiness';
		}
		return null;
	}

	private static function empty_prop( array $n, $p ) {
		return ! isset( $n[ $p ] ) || '' === $n[ $p ] || array() === $n[ $p ];
	}
}
