<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Detects other SEO / multilingual / cache plugins and gates our outputs.
 */
class Compat {
	/** @var array|null */
	private static $detected = null;

	/** Features that overlap with other SEO plugins. */
	const OVERLAP = array( 'meta', 'robots', 'canonical', 'social', 'verification', 'sitemap', 'schema', 'hreflang' );

	/**
	 * @return array slug => label of detected plugins.
	 */
	public static function detect() {
		if ( null !== self::$detected ) {
			return self::$detected;
		}
		$found = array();
		if ( defined( 'WPSEO_VERSION' ) ) {
			$found['yoast'] = 'Yoast SEO';
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$found['rankmath'] = 'Rank Math';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			$found['aioseo'] = 'All in One SEO';
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			$found['seopress'] = 'SEOPress';
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			$found['tsf'] = 'The SEO Framework';
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			$found['wpml'] = 'WPML';
		}
		if ( function_exists( 'pll_the_languages' ) ) {
			$found['polylang'] = 'Polylang';
		}
		if ( defined( 'WP_ROCKET_VERSION' ) ) {
			$found['wprocket'] = 'WP Rocket';
		}
		if ( defined( 'LSCWP_V' ) ) {
			$found['litespeed'] = 'LiteSpeed Cache';
		}
		self::$detected = $found;
		return $found;
	}

	/**
	 * @return array Detected SEO plugins only (slug => label).
	 */
	public static function other_seo() {
		return array_intersect_key( self::detect(), array_flip( array( 'yoast', 'rankmath', 'aioseo', 'seopress', 'tsf' ) ) );
	}

	public static function is_multilingual() {
		$d = self::detect();
		return isset( $d['wpml'] ) || isset( $d['polylang'] );
	}

	public static function has( $slug ) {
		$d = self::detect();
		return isset( $d[ $slug ] );
	}

	/**
	 * Does this plugin own (output) the given feature?
	 *
	 * @param string $feature meta|robots|canonical|social|verification|sitemap|schema|hreflang|...
	 * @return bool
	 */
	public static function owns( $feature ) {
		if ( 'hreflang' === $feature && self::is_multilingual() ) {
			return false;
		}
		if ( ! in_array( $feature, self::OVERLAP, true ) ) {
			return true;
		}
		$mode = Options::get( 'compat.mode', 'auto' );
		if ( 'off' === $mode ) {
			return true;
		}
		if ( 'aeo_only' === $mode ) {
			return false;
		}
		return empty( self::other_seo() );
	}

	/**
	 * Human text describing what is switched off.
	 *
	 * @return string
	 */
	public static function notice_text() {
		$others = self::other_seo();
		if ( empty( $others ) || 'off' === Options::get( 'compat.mode' ) ) {
			return '';
		}
		return sprintf(
			/* translators: %s: list of plugin names. */
			__( 'Compatibility mode: %s is active. Lz SEO Neo is not printing titles, meta tags, canonical, social tags, sitemaps or the schema graph, to avoid duplicates. AEO analysis, llms.txt, the Markdown endpoint, AI crawler controls, AI bot logging, redirects, 404 monitor and locations keep working.', 'lz-seo-neo' ),
			implode( ', ', $others )
		);
	}
}
