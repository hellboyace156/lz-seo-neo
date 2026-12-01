<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Locations\Locations;
use HJL\AnswerReadySEO\Schema\Ids;

defined( 'ABSPATH' ) || exit;

/**
 * Menu / MenuSection / MenuItem from WooCommerce products ("products are menu items" mode).
 */
class Menu {

	const DIETS = array(
		'DiabeticDiet', 'GlutenFreeDiet', 'HalalDiet', 'HinduDiet', 'KosherDiet', 'LowCalorieDiet', 'LowFatDiet',
		'LowLactoseDiet', 'LowSaltDiet', 'VeganDiet', 'VegetarianDiet',
	);

	/**
	 * @return array[]|null Nodes to append to the graph.
	 */
	public static function build( array $ctx, Ids $ids ) {
		if ( ! Options::get( 'schema.menu_mode' ) || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$post = $ctx['post'];
		if ( 'singular' !== $ctx['kind'] || ! $post ) {
			return null;
		}
		// Single dish page.
		if ( 'product' === $post->post_type ) {
			$item = self::item( $post->ID );
			return $item ? array( $item ) : null;
		}
		// A location's menu page, or a front page with a single location (no per-location menu page).
		$loc = Locations::for_menu_page( $post->ID );
		if ( ! $loc ) {
			return null;
		}
		$url   = get_permalink( $post );
		$cache = 'ars_menu_' . (int) $loc['id'] . '_' . \HJL\AnswerReadySEO\Core\Options::cache_ver();
		$menu  = get_transient( $cache );
		if ( ! is_array( $menu ) ) {
			$menu = self::sections( $loc );
			set_transient( $cache, $menu, DAY_IN_SECONDS );
		}
		if ( ! $menu ) {
			return null;
		}
		return array(
			array(
				'@type'          => 'Menu',
				'@id'            => $ids->menu( $url ),
				'name'           => sprintf( /* translators: %s: location name */ __( '%s menu', 'lz-seo-neo' ), $loc['name'] ),
				'url'            => $url,
				'inLanguage'     => str_replace( '_', '-', get_locale() ),
				'hasMenuSection' => $menu,
			),
		);
	}

	/**
	 * Menu sections (one per product category) for a location.
	 */
	public static function sections( array $loc ) {
		$cap  = max( 1, (int) Options::get( 'schema.menu_cap', 300 ) );
		$args = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => $cap,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => true,
			'orderby'                => 'menu_order title',
			'order'                  => 'ASC',
		);
		$tax = (string) Options::get( 'schema.location_tax', 'locations' );
		if ( ! empty( $loc['woo_term_id'] ) && taxonomy_exists( $tax ) ) {
			$args['tax_query'] = array( array( 'taxonomy' => $tax, 'field' => 'term_id', 'terms' => (int) $loc['woo_term_id'] ) );
		}
		$ids = get_posts( $args );
		$by  = array();
		foreach ( $ids as $pid ) {
			$item = self::item( $pid );
			if ( ! $item ) {
				continue;
			}
			$terms = get_the_terms( $pid, 'product_cat' );
			$cat   = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : __( 'Menu', 'lz-seo-neo' );
			unset( $item['@context'] );
			$by[ $cat ][] = $item;
		}
		$out = array();
		foreach ( $by as $cat => $items ) {
			$out[] = array( '@type' => 'MenuSection', 'name' => $cat, 'hasMenuItem' => $items );
		}
		return $out;
	}

	/**
	 * One MenuItem node from a product.
	 */
	public static function item( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return null;
		}
		$item = array(
			'@type' => 'MenuItem',
			'name'  => wp_strip_all_tags( $product->get_name() ),
			'url'   => get_permalink( $product_id ),
		);
		$desc = wp_strip_all_tags( $product->get_short_description() );
		if ( '' === $desc ) {
			$desc = wp_strip_all_tags( $product->get_description() );
		}
		if ( '' !== $desc ) {
			$item['description'] = \HJL\AnswerReadySEO\Core\Replacements::truncate( $desc, 300 );
		}
		$img = wp_get_attachment_image_src( (int) $product->get_image_id(), 'large' );
		if ( $img ) {
			$item['image'] = $img[0];
		}
		$price = $product->get_price();
		if ( '' !== (string) $price ) {
			$item['offers'] = array(
				'@type'         => 'Offer',
				'price'         => (string) $price,
				'priceCurrency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'VND',
				'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			);
		}
		$diets = self::diets( $product_id );
		if ( $diets ) {
			$item['suitableForDiet'] = $diets;
		}
		return $item;
	}

	/**
	 * Map terms of the Diets taxonomy to schema.org RestrictedDiet values.
	 */
	private static function diets( $product_id ) {
		$tax = (string) Options::get( 'schema.diet_tax', 'diets' );
		if ( '' === $tax || ! taxonomy_exists( $tax ) ) {
			return array();
		}
		$terms = get_the_terms( $product_id, $tax );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}
		$map = array();
		foreach ( (array) Options::get( 'schema.diet_map', array() ) as $row ) {
			if ( ! empty( $row['term'] ) && in_array( $row['diet'], self::DIETS, true ) ) {
				$map[ strtolower( $row['term'] ) ] = $row['diet'];
			}
		}
		$out = array();
		foreach ( $terms as $t ) {
			foreach ( array( $t->slug, strtolower( $t->name ) ) as $key ) {
				if ( isset( $map[ $key ] ) ) {
					$out[] = 'https://schema.org/' . $map[ $key ];
					break;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}
}
