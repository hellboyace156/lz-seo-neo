<?php
namespace HJL\AnswerReadySEO\Integrations;

use HJL\AnswerReadySEO\Core\Compat;
use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Theme and page-builder compatibility (Flatsome, Divi, custom themes and others).
 */
class Themes {

	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'title_fix' ), 99 );
		add_filter( 'ars_output_enabled', array( __CLASS__, 'allow_output' ) );
	}

	/**
	 * Current theme: slug, label and parent slug.
	 */
	public static function current() {
		$t      = wp_get_theme();
		$parent = $t->parent();
		$slug   = strtolower( (string) $t->get_template() );
		return array(
			'slug'   => $slug,
			'name'   => $parent ? $parent->get( 'Name' ) : $t->get( 'Name' ),
			'child'  => (bool) $parent,
			'family' => self::family( $slug ),
		);
	}

	/**
	 * PURE: friendly family for a theme slug.
	 */
	public static function family( $slug ) {
		$map = array(
			'flatsome'       => 'Flatsome (UX Builder)',
			'divi'           => 'Divi',
			'extra'          => 'Divi (Extra)',
			'avada'          => 'Avada (Fusion Builder)',
			'astra'          => 'Astra',
			'generatepress'  => 'GeneratePress',
			'kadence'        => 'Kadence',
			'oceanwp'        => 'OceanWP',
			'blocksy'        => 'Blocksy',
			'bricks'         => 'Bricks',
			'hello-elementor' => 'Hello Elementor',
			'betheme'        => 'Betheme',
			'the7'           => 'The7',
			'salient'        => 'Salient',
		);
		return isset( $map[ $slug ] ) ? $map[ $slug ] : '';
	}

	/**
	 * Turn on title-tag support for themes that lack it, so the SEO title applies.
	 * (A theme that still prints its own hard-coded <title> is caught by Head Doctor.)
	 */
	public static function title_fix() {
		if ( ! Options::get( 'general.title_fix' ) || ! Compat::owns( 'meta' ) || current_theme_supports( 'title-tag' ) ) {
			return;
		}
		add_theme_support( 'title-tag' );
	}

	/**
	 * Keep SEO output out of builder preview frames.
	 */
	public static function allow_output( $enabled ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only detection of preview mode.
		$app = isset( $_GET['app'] ) ? sanitize_key( wp_unslash( $_GET['app'] ) ) : '';
		if ( 'uxbuilder' === $app || isset( $_GET['elementor-preview'] ) || isset( $_GET['bricks'] ) || isset( $_GET['fb-edit'] ) || isset( $_GET['ct_builder'] ) ) {
			return false;
		}
		// phpcs:enable
		return $enabled;
	}
}
