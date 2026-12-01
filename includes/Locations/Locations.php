<?php
namespace HJL\AnswerReadySEO\Locations;

use HJL\AnswerReadySEO\Schema\OpeningHours;

defined( 'ABSPATH' ) || exit;

/**
 * Private "Location" post type (multi-location restaurants) + repository.
 */
class Locations {

	const CPT = 'ars_location';

	/** @var array|null */
	private static $cache = null;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'flush_cache' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flush_cache' ) );
		if ( is_admin() ) {
			LocationMetaBox::init();
		}
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'       => array(
					'name'          => __( 'Locations', 'lz-seo-neo' ),
					'singular_name' => __( 'Location', 'lz-seo-neo' ),
					'add_new'       => __( 'Add location', 'lz-seo-neo' ),
					'add_new_item'  => __( 'Add new location', 'lz-seo-neo' ),
					'edit_item'     => __( 'Edit location', 'lz-seo-neo' ),
					'all_items'     => __( 'Locations', 'lz-seo-neo' ),
					'search_items'  => __( 'Search locations', 'lz-seo-neo' ),
					'not_found'     => __( 'No locations found.', 'lz-seo-neo' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'show_in_rest' => false,
				'supports'     => array( 'title', 'thumbnail' ),
				'capability_type' => 'post',
				'map_meta_cap' => true,
				'rewrite'      => false,
				'query_var'    => false,
			)
		);
	}

	public static function flush_cache() {
		self::$cache = null;
		\HJL\AnswerReadySEO\Core\Options::bump_cache();
	}

	/**
	 * Default record structure.
	 */
	/**
	 * Country code from the site locale (en_US -> US, vi -> VN fallback table), or ''.
	 */
	public static function default_country() {
		$loc = (string) get_locale();
		if ( preg_match( '/^[a-z]{2,3}[_-]([A-Za-z]{2})/', $loc, $m ) ) {
			return strtoupper( $m[1] );
		}
		$map = array( 'vi' => 'VN', 'th' => 'TH', 'id' => 'ID', 'ja' => 'JP', 'ko' => 'KR' );
		$l   = strtolower( substr( $loc, 0, 2 ) );
		return isset( $map[ $l ] ) ? $map[ $l ] : '';
	}

	public static function defaults() {
		return array(
			'street' => '', 'ward' => '', 'district' => '', 'city' => '', 'region' => '', 'postal' => '', 'country' => '',
			'business_type' => '', 'lat' => '', 'lng' => '', 'phone' => '', 'email' => '',
			'hours' => array(), 'special_hours' => array(),
			'cuisine' => array(), 'price_range' => '', 'reservation_url' => '',
			'location_page_id' => 0, 'menu_page_id' => 0, 'image_id' => 0,
			'same_as' => array(), 'woo_term_id' => 0, 'is_primary' => 0,
			'gbp' => array( 'name' => '', 'address' => '', 'phone' => '', 'url' => '' ),
		);
	}

	/**
	 * All published/draft-free locations, normalized.
	 *
	 * @return array[]
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$out = array();
		if ( post_type_exists( self::CPT ) ) {
			$posts = get_posts(
				array(
					'post_type'   => self::CPT,
					'post_status' => 'publish',
					'numberposts' => 50,
					'orderby'     => 'menu_order title',
					'order'       => 'ASC',
				)
			);
			foreach ( $posts as $p ) {
				$meta = get_post_meta( $p->ID, '_ars_loc', true );
				$meta = is_array( $meta ) ? $meta : array();
				$rec  = array_replace_recursive( self::defaults(), $meta );
				$rec['id']   = $p->ID;
				$rec['name'] = $p->post_title;
				if ( ! $rec['image_id'] ) {
					$rec['image_id'] = (int) get_post_thumbnail_id( $p->ID );
				}
				$out[ $p->ID ] = $rec;
			}
		}
		self::$cache = $out;
		return $out;
	}

	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ (int) $id ] ) ? $all[ (int) $id ] : null;
	}

	/**
	 * Primary location (flagged, else the first).
	 */
	public static function primary() {
		$all = self::all();
		foreach ( $all as $l ) {
			if ( ! empty( $l['is_primary'] ) ) {
				return $l;
			}
		}
		return $all ? reset( $all ) : null;
	}

	/**
	 * Location whose location page or menu page is this post.
	 *
	 * @param int $post_id Page ID.
	 * @return array|null
	 */
	public static function for_page( $post_id ) {
		$post_id = (int) $post_id;
		$linked  = (int) get_post_meta( $post_id, '_ars_location_id', true );
		if ( $linked && self::get( $linked ) ) {
			return self::get( $linked );
		}
		foreach ( self::all() as $l ) {
			if ( (int) $l['location_page_id'] === $post_id ) {
				return $l;
			}
		}
		return null;
	}

	/**
	 * Location whose menu page is this post.
	 */
	public static function for_menu_page( $post_id ) {
		foreach ( self::all() as $l ) {
			if ( (int) $l['menu_page_id'] === (int) $post_id ) {
				return $l;
			}
		}
		return null;
	}

	public static function for_term( $term_id ) {
		foreach ( self::all() as $l ) {
			if ( (int) $l['woo_term_id'] === (int) $term_id && $term_id ) {
				return $l;
			}
		}
		return null;
	}

	/**
	 * One-line address.
	 */
	public static function address_line( array $l ) {
		$parts = array_filter( array( $l['street'], $l['ward'], $l['district'], $l['city'] ) );
		return implode( ', ', $parts );
	}

	/**
	 * Sanitize a record from POST data.
	 *
	 * @param array $in Raw.
	 * @return array
	 */
	public static function sanitize( array $in ) {
		$d   = self::defaults();
		$out = $d;
		foreach ( array( 'street', 'ward', 'district', 'city', 'region', 'postal', 'country', 'price_range' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
		}
		$out['country']       = '' !== $out['country'] ? strtoupper( substr( $out['country'], 0, 2 ) ) : self::default_country();
		$out['business_type'] = isset( $in['business_type'] ) && \HJL\AnswerReadySEO\Core\Industry::valid_type( $in['business_type'] ) ? (string) $in['business_type'] : '';
		foreach ( array( 'lat', 'lng' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : '';
			$out[ $k ] = is_numeric( $v ) ? (string) (float) $v : '';
		}
		$out['phone'] = isset( $in['phone'] ) ? preg_replace( '/[^+\d\s().\-]/', '', (string) $in['phone'] ) : '';
		$out['email'] = isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
		$out['reservation_url'] = isset( $in['reservation_url'] ) ? esc_url_raw( $in['reservation_url'] ) : '';
		$out['cuisine'] = array();
		if ( isset( $in['cuisine'] ) ) {
			$c = is_array( $in['cuisine'] ) ? $in['cuisine'] : explode( ',', (string) $in['cuisine'] );
			foreach ( $c as $x ) {
				$x = sanitize_text_field( $x );
				if ( '' !== $x ) {
					$out['cuisine'][] = $x;
				}
			}
		}
		foreach ( array( 'location_page_id', 'menu_page_id', 'image_id', 'woo_term_id' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? absint( $in[ $k ] ) : 0;
		}
		$out['is_primary'] = empty( $in['is_primary'] ) ? 0 : 1;
		$out['same_as']    = array();
		if ( isset( $in['same_as'] ) ) {
			$lines = is_array( $in['same_as'] ) ? $in['same_as'] : preg_split( '/\r\n|\r|\n/', (string) $in['same_as'] );
			foreach ( $lines as $u ) {
				$u = esc_url_raw( trim( (string) $u ) );
				if ( '' !== $u ) {
					$out['same_as'][] = $u;
				}
			}
		}
		// Hours: hours[day][i][opens|closes].
		$out['hours'] = array();
		if ( isset( $in['hours'] ) && is_array( $in['hours'] ) ) {
			foreach ( array_keys( OpeningHours::DAYS ) as $day ) {
				if ( empty( $in['hours'][ $day ] ) || ! is_array( $in['hours'][ $day ] ) ) {
					continue;
				}
				foreach ( $in['hours'][ $day ] as $range ) {
					$o = isset( $range['opens'] ) ? OpeningHours::time( $range['opens'] ) : '';
					$c = isset( $range['closes'] ) ? OpeningHours::time( $range['closes'] ) : '';
					if ( '' !== $o && '' !== $c ) {
						$out['hours'][ $day ][] = array( 'opens' => $o, 'closes' => $c );
					}
				}
			}
		}
		$out['special_hours'] = array();
		if ( isset( $in['special_hours'] ) && is_array( $in['special_hours'] ) ) {
			foreach ( $in['special_hours'] as $row ) {
				$from = isset( $row['date_from'] ) ? OpeningHours::date( $row['date_from'] ) : '';
				if ( '' === $from ) {
					continue;
				}
				$out['special_hours'][] = array(
					'date_from' => $from,
					'date_to'   => isset( $row['date_to'] ) ? OpeningHours::date( $row['date_to'] ) : '',
					'closed'    => empty( $row['closed'] ) ? 0 : 1,
					'opens'     => isset( $row['opens'] ) ? OpeningHours::time( $row['opens'] ) : '',
					'closes'    => isset( $row['closes'] ) ? OpeningHours::time( $row['closes'] ) : '',
					'label'     => isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '',
				);
			}
		}
		$out['gbp'] = $d['gbp'];
		if ( isset( $in['gbp'] ) && is_array( $in['gbp'] ) ) {
			$out['gbp'] = array(
				'name'    => isset( $in['gbp']['name'] ) ? sanitize_text_field( $in['gbp']['name'] ) : '',
				'address' => isset( $in['gbp']['address'] ) ? sanitize_text_field( $in['gbp']['address'] ) : '',
				'phone'   => isset( $in['gbp']['phone'] ) ? preg_replace( '/[^+\d\s().\-]/', '', (string) $in['gbp']['phone'] ) : '',
				'url'     => isset( $in['gbp']['url'] ) ? esc_url_raw( $in['gbp']['url'] ) : '',
			);
		}
		return $out;
	}
}
