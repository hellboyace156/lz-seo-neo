<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Single options array (ars_options) with typed schema, defaults and sanitizer.
 */
class Options {
	const KEY = 'ars_options';

	/** @var array|null */
	private static $cache = null;

	/**
	 * Schema: section => key => [default, type, extra].
	 * Types: bool, int, text, textarea, url, lines, ids, enum, rows.
	 *
	 * @return array
	 */
	public static function defs() {
		return array(
			'general'     => array(
				'site_name'        => array( '', 'text' ),
				'separator'        => array( '-', 'enum', array( '-', '|', '–', '—', '·', '•', '»', '/' ) ),
				'org_name'         => array( '', 'text' ),
				'org_logo_id'      => array( 0, 'int' ),
				'default_image_id' => array( 0, 'int' ),
				'same_as'          => array( array(), 'lines' ),
				'industry'         => array( 'general', 'enum', array_keys( \HJL\AnswerReadySEO\Core\Industry::presets() ) ),
				'title_fix'        => array( true, 'bool' ),
				'render_mode'      => array( 'auto', 'enum', array( 'auto', 'content', 'live' ) ),
				'content_lang'     => array( 'auto', 'enum', array( 'auto', 'en', 'vi' ) ),
			),
			'titles'      => array(
				'title_home'   => array( '%%sitename%% %%sep%% %%sitedesc%%', 'text' ),
				'desc_home'    => array( '%%sitedesc%%', 'text' ),
				'title_single' => array( '%%title%% %%sep%% %%sitename%%', 'text' ),
				'desc_single'  => array( '%%excerpt%%', 'text' ),
				'title_term'   => array( '%%term_title%% %%sep%% %%sitename%%', 'text' ),
				'desc_term'    => array( '%%term_description%%', 'text' ),
				'title_author' => array( '%%name%% %%sep%% %%sitename%%', 'text' ),
				'title_search' => array( 'Search results for %%searchphrase%% %%sep%% %%sitename%%', 'text' ),
				'title_404'    => array( 'Page not found %%sep%% %%sitename%%', 'text' ),
				'title_archive' => array( '%%pt_plural%% %%sep%% %%sitename%%', 'text' ),
				'title_date'   => array( '%%date%% %%sep%% %%sitename%%', 'text' ),
				'overrides'    => array( array(), 'rows', array( 'type', 'title', 'desc' ) ),
			),
			'robots'      => array(
				'noindex_author'     => array( true, 'bool' ),
				'noindex_date'       => array( true, 'bool' ),
				'noindex_search'     => array( true, 'bool' ),
				'noindex_attachment' => array( true, 'bool' ),
				'noindex_post_types' => array( array(), 'lines' ),
				'noindex_taxonomies' => array( array( 'post_tag' ), 'lines' ),
				'max_snippet'        => array( true, 'bool' ),
			),
			'social'      => array(
				'og_enabled'   => array( true, 'bool' ),
				'twitter_card' => array( 'summary_large_image', 'enum', array( 'summary', 'summary_large_image' ) ),
				'twitter_site' => array( '', 'text' ),
				'fb_app_id'    => array( '', 'text' ),
			),
			'verification' => array(
				'google'    => array( '', 'text' ),
				'bing'      => array( '', 'text' ),
				'yandex'    => array( '', 'text' ),
				'baidu'     => array( '', 'text' ),
				'pinterest' => array( '', 'text' ),
				'facebook'  => array( '', 'text' ),
				'custom'    => array( array(), 'rows', array( 'name', 'content' ) ),
			),
			'sitemap'     => array(
				'enabled'        => array( true, 'bool' ),
				'per_page'       => array( 1000, 'int' ),
				'images'         => array( true, 'bool' ),
				'exclude_types'  => array( array( 'attachment' ), 'lines' ),
				'exclude_taxes'  => array( array( 'post_format', 'post_tag' ), 'lines' ),
			),
			'robots_txt'  => array(
				'custom' => array( '', 'textarea' ),
			),
			'schema'      => array(
				'enabled'       => array( true, 'bool' ),
				'org_type'      => array( 'LocalBusiness', 'enum', \HJL\AnswerReadySEO\Core\Industry::types() ),
				'pt_types'      => array( array(), 'rows', array( 'type', 'schema' ) ),
				'area_served'   => array( array(), 'lines' ),
				'menu_mode'     => array( false, 'bool' ),
				'location_tax'  => array( 'locations', 'text' ),
				'diet_tax'      => array( 'diets', 'text' ),
				'diet_map'      => array( array(), 'rows', array( 'term', 'diet' ) ),
				'menu_cap'      => array( 300, 'int' ),
			),
			'aeo'         => array(
				'llms_enabled'  => array( true, 'bool' ),
				'llms_mode'     => array( 'auto', 'enum', array( 'auto', 'manual' ) ),
				'llms_summary'  => array( '', 'textarea' ),
				'llms_intro'    => array( '', 'textarea' ),
				'llms_latest'   => array( 20, 'int' ),
				'llms_manual'   => array( array(), 'ids' ),
				'llms_optional' => array( array(), 'ids' ),
				'llms_full'     => array( false, 'bool' ),
				'md_enabled'    => array( true, 'bool' ),
				'bot_preset'    => array( 'allow_all', 'enum', array( 'allow_all', 'allow_answer', 'block_all' ) ),
				'bot_overrides' => array( array(), 'map' ),
				'bot_logging'   => array( true, 'bool' ),
				'questions_default' => array( array(), 'lines' ),
			),
			'redirects'   => array(
				'auto_slug'  => array( true, 'bool' ),
				'regex_all'  => array( false, 'bool' ),
				'monitor_404' => array( true, 'bool' ),
				'ignore_404' => array( array(), 'lines' ),
			),
			'retention'   => array(
				'log404_days'      => array( 90, 'int' ),
				'bots_days'        => array( 180, 'int' ),
				'delete_on_uninstall' => array( false, 'bool' ),
			),
			'compat'      => array(
				'mode' => array( 'auto', 'enum', array( 'auto', 'off', 'aeo_only' ) ),
			),
			'hreflang'    => array(
				'enabled'     => array( true, 'bool' ),
				'xdefault'    => array( true, 'bool' ),
			),
			'breadcrumbs' => array(
				'separator'  => array( '›', 'text' ),
				'home_label' => array( 'Home', 'text' ),
			),
			'indexnow'    => array(
				'enabled' => array( false, 'bool' ),
				'key'     => array( '', 'text' ),
			),
		);
	}

	/**
	 * @return array
	 */
	public static function defaults() {
		$out = array();
		foreach ( self::defs() as $section => $keys ) {
			foreach ( $keys as $key => $def ) {
				$out[ $section ][ $key ] = $def[0];
			}
		}
		return $out;
	}

	/**
	 * All options merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$stored = get_option( self::KEY, array() );
			if ( ! is_array( $stored ) ) {
				$stored = array();
			}
			$merged = self::defaults();
			foreach ( $merged as $section => $keys ) {
				if ( isset( $stored[ $section ] ) && is_array( $stored[ $section ] ) ) {
					$merged[ $section ] = array_merge( $keys, array_intersect_key( $stored[ $section ], $keys ) );
				}
			}
			self::$cache = $merged;
		}
		return self::$cache;
	}

	/**
	 * Get "section.key" or a whole section.
	 *
	 * @param string $path    Dot path.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( $path, $default = null ) {
		$all   = self::all();
		$parts = explode( '.', $path, 2 );
		if ( ! isset( $all[ $parts[0] ] ) ) {
			return $default;
		}
		if ( 1 === count( $parts ) ) {
			return $all[ $parts[0] ];
		}
		return array_key_exists( $parts[1], $all[ $parts[0] ] ) ? $all[ $parts[0] ][ $parts[1] ] : $default;
	}

	/**
	 * Save a (possibly partial) set of sections after sanitizing.
	 *
	 * @param array $input Raw input: section => key => value.
	 * @param bool  $merge Merge with stored values (true) or replace listed sections only.
	 */
	public static function update( array $input, $merge = true ) {
		$current = self::all();
		$clean   = self::sanitize( $input, $current );
		$new     = $merge ? array_replace_recursive( $current, array() ) : $current;
		foreach ( $clean as $section => $keys ) {
			foreach ( $keys as $key => $value ) {
				$new[ $section ][ $key ] = $value;
			}
		}
		update_option( self::KEY, $new, true );
		self::$cache = null;
		self::bump_cache();
	}

	/**
	 * Sanitize input using the schema. Missing bool keys within a posted section become false
	 * (checkbox semantics) only when the section is present in the input.
	 *
	 * @param array $input   Raw.
	 * @param array $current Current options (for fallbacks).
	 * @return array
	 */
	public static function sanitize( array $input, array $current = array() ) {
		$out = array();
		foreach ( self::defs() as $section => $keys ) {
			if ( ! isset( $input[ $section ] ) || ! is_array( $input[ $section ] ) ) {
				continue;
			}
			foreach ( $keys as $key => $def ) {
				$type = $def[1];
				if ( ! array_key_exists( $key, $input[ $section ] ) ) {
					if ( 'bool' === $type && ! empty( $input[ $section ]['__posted'] ) ) {
						$out[ $section ][ $key ] = false;
					}
					continue;
				}
				$out[ $section ][ $key ] = self::sanitize_value( $input[ $section ][ $key ], $def );
			}
		}
		return $out;
	}

	/**
	 * @param mixed $value Raw.
	 * @param array $def   Definition.
	 * @return mixed
	 */
	public static function sanitize_value( $value, array $def ) {
		switch ( $def[1] ) {
			case 'bool':
				return ! empty( $value ) && 'false' !== $value && '0' !== $value;
			case 'int':
				return max( 0, (int) $value );
			case 'url':
				return esc_url_raw( (string) $value );
			case 'textarea':
				return sanitize_textarea_field( (string) $value );
			case 'enum':
				$value = (string) $value;
				return in_array( $value, $def[2], true ) ? $value : $def[0];
			case 'lines':
				if ( is_string( $value ) ) {
					$value = preg_split( '/\r\n|\r|\n/', $value );
				}
				$lines = array();
				foreach ( (array) $value as $line ) {
					$line = sanitize_text_field( (string) $line );
					if ( '' !== $line ) {
						$lines[] = $line;
					}
				}
				return array_values( array_unique( $lines ) );
			case 'ids':
				if ( is_string( $value ) ) {
					$value = preg_split( '/[\s,]+/', $value );
				}
				return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
			case 'map':
				$map = array();
				foreach ( (array) $value as $k => $v ) {
					$k = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $k );
					if ( '' !== $k ) {
						$map[ $k ] = sanitize_text_field( (string) $v );
					}
				}
				return $map;
			case 'rows':
				$cols = $def[2];
				$rows = array();
				foreach ( (array) $value as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$clean = array();
					$any   = false;
					foreach ( $cols as $col ) {
						$clean[ $col ] = isset( $row[ $col ] ) ? sanitize_text_field( (string) $row[ $col ] ) : '';
						$any           = $any || '' !== $clean[ $col ];
					}
					if ( $any ) {
						$rows[] = $clean;
					}
				}
				return $rows;
			case 'text':
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Invalidate all version-keyed caches (sitemap, llms, menu).
	 */
	public static function bump_cache() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		update_option( 'ars_cache_ver', (int) get_option( 'ars_cache_ver', 1 ) + 1, true );
	}

	public static function cache_ver() {
		return (int) get_option( 'ars_cache_ver', 1 );
	}

	public static function flush() {
		self::$cache = null;
	}
}
