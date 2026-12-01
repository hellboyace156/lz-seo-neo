<?php
namespace HJL\AnswerReadySEO\Import;

use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Core\PostMeta;
use HJL\AnswerReadySEO\Redirects\RedirectRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Imports post/term meta, redirects and basic title templates from Yoast SEO or Rank Math.
 * Source data is never modified or deleted.
 */
class Importer {

	/**
	 * What can be imported from each source (counts of posts that carry data).
	 */
	public static function detect() {
		global $wpdb;
		$out = array();
		foreach ( array( 'yoast' => YoastImporter::POST_KEYS, 'rankmath' => RankMathImporter::POST_KEYS ) as $src => $keys ) {
			$in           = "'" . implode( "','", array_map( 'esc_sql', $keys ) ) . "'";
			$out[ $src ] = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key IN ({$in}) AND meta_value <> ''" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return $out;
	}

	/**
	 * @param string $source yoast|rankmath.
	 * @param array  $opts   overwrite(bool), step(string|null) for batching: posts|terms|redirects|titles.
	 * @return array|\WP_Error
	 */
	public static function run( $source, array $opts = array() ) {
		if ( ! in_array( $source, array( 'yoast', 'rankmath' ), true ) ) {
			return new \WP_Error( 'ars_import_source', 'Unknown import source.' );
		}
		$overwrite = ! empty( $opts['overwrite'] );
		$res       = array( 'posts' => 0, 'terms' => 0, 'redirects' => 0, 'titles' => 0 );
		$res['posts']     = self::posts( $source, $overwrite );
		$res['terms']     = self::terms( $source, $overwrite );
		$res['redirects'] = self::redirects( $source );
		$res['titles']    = self::titles( $source, $overwrite );
		Options::bump_cache();
		return $res;
	}

	private static function keys( $source ) {
		return 'yoast' === $source ? YoastImporter::POST_KEYS : RankMathImporter::POST_KEYS;
	}

	private static function posts( $source, $overwrite ) {
		global $wpdb;
		$in    = "'" . implode( "','", array_map( 'esc_sql', self::keys( $source ) ) ) . "'";
		$ids   = $wpdb->get_col( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ({$in}) AND meta_value <> '' ORDER BY post_id ASC LIMIT 20000" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = 0;
		foreach ( array_chunk( array_map( 'intval', $ids ), 200 ) as $chunk ) {
			update_meta_cache( 'post', $chunk );
			foreach ( $chunk as $id ) {
				if ( ! get_post( $id ) ) {
					continue;
				}
				$raw = array();
				foreach ( self::keys( $source ) as $k ) {
					$raw[ $k ] = get_post_meta( $id, $k, true );
				}
				$map = 'yoast' === $source ? YoastImporter::map_post( $raw ) : RankMathImporter::map_post( $raw );
				if ( isset( $map['og_image_url'] ) ) {
					$att = attachment_url_to_postid( $map['og_image_url'] );
					if ( $att ) {
						$map['og_image_id'] = $att;
					}
					unset( $map['og_image_url'] );
				}
				if ( ! $overwrite ) {
					$current = PostMeta::get( $id );
					foreach ( $map as $f => $v ) {
						if ( ! empty( $current[ $f ] ) ) {
							unset( $map[ $f ] );
						}
					}
				}
				if ( $map ) {
					PostMeta::save( $id, $map );
					++$count;
				}
			}
		}
		return $count;
	}

	private static function terms( $source, $overwrite ) {
		$count = 0;
		if ( 'yoast' === $source ) {
			$all = get_option( 'wpseo_taxonomy_meta', array() );
			foreach ( (array) $all as $tax => $terms ) {
				foreach ( (array) $terms as $term_id => $data ) {
					$count += self::save_term( (int) $term_id, YoastImporter::map_term( (array) $data ), $overwrite ) ? 1 : 0;
				}
			}
			return $count;
		}
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT term_id, meta_key, meta_value FROM {$wpdb->termmeta} WHERE meta_key IN ('rank_math_title','rank_math_description','rank_math_canonical_url','rank_math_robots') LIMIT 20000", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$by   = array();
		foreach ( (array) $rows as $r ) {
			$by[ (int) $r['term_id'] ][ $r['meta_key'] ] = $r['meta_value'];
		}
		foreach ( $by as $term_id => $m ) {
			$map = RankMathImporter::map_post( $m );
			$new = array();
			foreach ( array( 'title' => '_ars_title', 'desc' => '_ars_desc', 'canonical' => '_ars_canonical' ) as $f => $k ) {
				if ( isset( $map[ $f ] ) ) {
					$new[ $k ] = $map[ $f ];
				}
			}
			if ( ! empty( $map['noindex'] ) ) {
				$new['_ars_noindex'] = '1';
			}
			$count += self::save_term( $term_id, $new, $overwrite ) ? 1 : 0;
		}
		return $count;
	}

	private static function save_term( $term_id, array $meta, $overwrite ) {
		$wrote = false;
		foreach ( $meta as $k => $v ) {
			if ( ! $overwrite && '' !== (string) get_term_meta( $term_id, $k, true ) ) {
				continue;
			}
			update_term_meta( $term_id, $k, $k === '_ars_canonical' ? esc_url_raw( $v ) : sanitize_text_field( $v ) );
			$wrote = true;
		}
		return $wrote;
	}

	private static function redirects( $source ) {
		$count = 0;
		if ( 'yoast' === $source ) {
			$list = get_option( 'wpseo-premium-redirects-base', array() );
			foreach ( (array) $list as $r ) {
				$m = is_array( $r ) ? YoastImporter::map_redirect( $r ) : null;
				if ( $m && RedirectRepository::save( $m['source'], $m['target'], $m['status'], $m['match_type'], 'import-yoast' ) ) {
					++$count;
				}
			}
			return $count;
		}
		global $wpdb;
		$table = $wpdb->prefix . 'rank_math_redirections';
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
			return 0;
		}
		$rows = $wpdb->get_results( "SELECT sources, url_to, header_code, status FROM {$table} LIMIT 5000", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( (array) $rows as $row ) {
			foreach ( RankMathImporter::map_redirect( $row ) as $m ) {
				if ( RedirectRepository::save( $m['source'], $m['target'], $m['status'], $m['match_type'], 'import-rankmath' ) ) {
					++$count;
				}
			}
		}
		return $count;
	}

	/**
	 * Homepage and per-post-type title templates.
	 */
	private static function titles( $source, $overwrite ) {
		$set = array();
		if ( 'yoast' === $source ) {
			$t = get_option( 'wpseo_titles', array() );
			if ( ! empty( $t['title-home-wpseo'] ) ) {
				$set['title_home'] = $t['title-home-wpseo'];
			}
			if ( ! empty( $t['metadesc-home-wpseo'] ) ) {
				$set['desc_home'] = $t['metadesc-home-wpseo'];
			}
			if ( ! empty( $t['title-post'] ) ) {
				$set['title_single'] = $t['title-post'];
			}
			if ( ! empty( $t['metadesc-post'] ) ) {
				$set['desc_single'] = $t['metadesc-post'];
			}
		} else {
			$t = get_option( 'rank-math-options-titles', array() );
			$m = array( 'homepage_title' => 'title_home', 'homepage_description' => 'desc_home', 'pt_post_title' => 'title_single', 'pt_post_description' => 'desc_single' );
			foreach ( $m as $from => $to ) {
				if ( ! empty( $t[ $from ] ) ) {
					$set[ $to ] = \HJL\AnswerReadySEO\Core\Replacements::from_rankmath( $t[ $from ] );
				}
			}
		}
		$n   = 0;
		$def = Options::defaults();
		foreach ( $set as $k => $v ) {
			$cur = Options::get( 'titles.' . $k );
			if ( $overwrite || ( isset( $def['titles'][ $k ] ) && $cur === $def['titles'][ $k ] ) ) {
				Options::update( array( 'titles' => array( $k => $v ) ) );
				++$n;
			}
		}
		return $n;
	}
}
