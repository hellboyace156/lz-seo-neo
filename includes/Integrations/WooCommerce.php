<?php
namespace HJL\AnswerReadySEO\Integrations;

use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce "products are menu items" mode.
 * Our schema emits Menu/MenuItem; WooCommerce's own Product JSON-LD would describe dishes as shop products
 * (Offers, availability) which is wrong for a restaurant menu, so it is removed while menu mode is on.
 */
class WooCommerce {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'setup' ), 20 );
		add_action( 'woocommerce_after_product_object_save', array( 'HJL\AnswerReadySEO\Core\Options', 'bump_cache' ) );
	}

	public static function active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	/**
	 * Menu mode only makes sense for food businesses; true when enabled in Settings.
	 */
	public static function menu_mode() {
		return self::active() && (bool) Options::get( 'schema.menu_mode' );
	}

	public static function setup() {
		if ( ! self::active() || ! Options::get( 'schema.menu_mode' ) ) {
			return;
		}
		add_action( 'wp', array( __CLASS__, 'remove_wc_structured_data' ) );
		add_filter( 'woocommerce_structured_data_product', '__return_empty_array', 99 );
		add_filter( 'woocommerce_structured_data_product_offer', '__return_empty_array', 99 );
	}

	public static function remove_wc_structured_data() {
		if ( ! function_exists( 'WC' ) || ! is_object( WC()->structured_data ) ) {
			return;
		}
		$sd = WC()->structured_data;
		remove_action( 'woocommerce_single_product_summary', array( $sd, 'generate_product_data' ), 60 );
		remove_action( 'woocommerce_shop_loop', array( $sd, 'generate_product_data' ), 10 );
		remove_action( 'wp_footer', array( $sd, 'output_structured_data' ), 10 );
		remove_action( 'woocommerce_email_order_details', array( $sd, 'output_email_structured_data' ), 30 );
	}

	/**
	 * Taxonomies usable as the "Locations" and "Diets" sources (Settings dropdowns).
	 */
	public static function product_taxonomies() {
		if ( ! self::active() ) {
			return array();
		}
		$out = array();
		foreach ( get_object_taxonomies( 'product', 'objects' ) as $tax ) {
			$out[ $tax->name ] = $tax->label . ' (' . $tax->name . ')';
		}
		return $out;
	}
}
