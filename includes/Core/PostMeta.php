<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Single place that defines, reads and saves per-post SEO fields (meta box, bulk editor and REST all use it).
 */
class PostMeta {

	/**
	 * field => [ meta_key, type, allowed (enum) ]
	 */
	public static function fields() {
		return array(
			'title'       => array( '_ars_title', 'text' ),
			'desc'        => array( '_ars_desc', 'text' ),
			'focus_kw'    => array( '_ars_focus_kw', 'text' ),
			'canonical'   => array( '_ars_canonical', 'url' ),
			'noindex'     => array( '_ars_noindex', 'flag' ),
			'nofollow'    => array( '_ars_nofollow', 'flag' ),
			'og_title'    => array( '_ars_og_title', 'text' ),
			'og_desc'     => array( '_ars_og_desc', 'text' ),
			'og_image_id' => array( '_ars_og_image_id', 'int' ),
			'tw_title'    => array( '_ars_tw_title', 'text' ),
			'tw_desc'     => array( '_ars_tw_desc', 'text' ),
			'bc_title'    => array( '_ars_bc_title', 'text' ),
			'cornerstone' => array( '_ars_cornerstone', 'flag' ),
			'page_type'   => array( '_ars_page_type', 'enum', array( '', 'article', 'page', 'location', 'menu_item', 'home', 'service', 'product' ) ),
			'content_lang' => array( '_ars_content_lang', 'enum', array( '', 'auto', 'en', 'vi' ) ),
			'llms'        => array( '_ars_llms', 'flag' ),
			'md_off'      => array( '_ars_md_off', 'flag' ),
			'questions'   => array( '_ars_questions', 'textarea' ),
			'robots_adv'  => array( '_ars_robots_adv', 'adv' ),
			'schema_type' => array( '_ars_schema_type', 'enum', array( '', 'none', 'Article', 'BlogPosting', 'NewsArticle', 'Service' ) ),
			'schema_page' => array( '_ars_schema_page', 'enum', array( '', 'WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'ProfilePage' ) ),
		);
	}

	public static function get( $post_id ) {
		$out = array();
		foreach ( self::fields() as $name => $def ) {
			$v = get_post_meta( $post_id, $def[0], true );
			switch ( $def[1] ) {
				case 'int':
					$v = (int) $v;
					break;
				case 'flag':
					$v = '1' === (string) $v ? 1 : 0;
					break;
				case 'adv':
					$v = is_array( $v ) ? $v : array();
					break;
				default:
					$v = (string) $v;
			}
			$out[ $name ] = $v;
		}
		return $out;
	}

	/**
	 * Sanitize one value.
	 */
	public static function clean( $name, $value ) {
		$fields = self::fields();
		if ( ! isset( $fields[ $name ] ) ) {
			return null;
		}
		$def = $fields[ $name ];
		switch ( $def[1] ) {
			case 'url':
				return esc_url_raw( (string) $value );
			case 'int':
				return max( 0, (int) $value );
			case 'flag':
				return ! empty( $value ) && '0' !== (string) $value ? '1' : '';
			case 'enum':
				return in_array( (string) $value, $def[2], true ) ? (string) $value : '';
			case 'textarea':
				return implode( "\n", array_filter( array_map( 'trim', explode( "\n", sanitize_textarea_field( (string) $value ) ) ) ) );
			case 'adv':
				$o = array();
				foreach ( array( 'noimageindex', 'nosnippet', 'noarchive' ) as $k ) {
					if ( is_array( $value ) && ! empty( $value[ $k ] ) ) {
						$o[ $k ] = 1;
					}
				}
				return $o;
			default:
				return trim( wp_strip_all_tags( sanitize_text_field( (string) $value ) ) );
		}
	}

	/**
	 * Save provided fields only (missing keys are left untouched).
	 *
	 * @return string[] Names of the fields that were written.
	 */
	public static function save( $post_id, array $data ) {
		$saved = array();
		foreach ( self::fields() as $name => $def ) {
			if ( ! array_key_exists( $name, $data ) ) {
				continue;
			}
			$v = self::clean( $name, $data[ $name ] );
			if ( null === $v ) {
				continue;
			}
			if ( '' === $v || 0 === $v || array() === $v ) {
				delete_post_meta( $post_id, $def[0] );
			} else {
				update_post_meta( $post_id, $def[0], $v );
			}
			$saved[] = $name;
		}
		if ( $saved ) {
			Options::bump_cache();
		}
		return $saved;
	}
}
