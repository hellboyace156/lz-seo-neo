<?php
namespace HJL\AnswerReadySEO\Frontend;

use HJL\AnswerReadySEO\Core\Options;
use HJL\AnswerReadySEO\Core\Replacements;
use HJL\AnswerReadySEO\Locations\Locations;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves titles, descriptions, robots and canonicals for a context (post, term, archive...).
 */
class Meta {

	public static function sep() {
		return (string) Options::get( 'general.separator', '-' );
	}

	public static function site_name() {
		$n = (string) Options::get( 'general.site_name', '' );
		return '' !== $n ? $n : (string) get_bloginfo( 'name' );
	}

	/**
	 * Template for kind+type: per-type override, then generic option.
	 */
	public static function template( $field, $generic_key, $type = '' ) {
		if ( '' !== $type ) {
			foreach ( (array) Options::get( 'titles.overrides', array() ) as $row ) {
				if ( isset( $row['type'] ) && $row['type'] === $type && ! empty( $row[ $field ] ) ) {
					return $row[ $field ];
				}
			}
		}
		return (string) Options::get( 'titles.' . $generic_key, '' );
	}

	/**
	 * Excerpt text of a post (manual excerpt or trimmed content), plain text.
	 */
	public static function excerpt( $post, $max = 155 ) {
		if ( ! $post || ! empty( $post->post_password ) ) {
			return '';
		}
		$text = '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
		$text = preg_replace( '/<!--.*?-->/s', ' ', (string) $text );
		$text = preg_replace( '/\[\/?[a-zA-Z0-9_\-]+[^\]]*\]/', ' ', $text );
		$text = wp_strip_all_tags( $text );
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		return Replacements::truncate( $text, $max );
	}

	public static function vars( array $ctx ) {
		$post = $ctx['post'];
		$v    = array(
			'sitename'    => self::site_name(),
			'sitedesc'    => (string) get_bloginfo( 'description' ),
			'currentyear' => gmdate( 'Y' ),
			'page'        => '',
			'focuskw'     => '',
			'title'       => '',
			'excerpt'     => '',
			'excerpt_only' => '',
			'category'    => '',
			'date'        => '',
			'modified'    => '',
			'name'        => '',
			'term_title'  => '',
			'term_description' => '',
			'pt_single'   => '',
			'pt_plural'   => '',
			'searchphrase' => '',
			'primary_location' => '',
			'city'        => '',
		);
		$primary = Locations::primary();
		if ( $primary ) {
			$v['primary_location'] = $primary['name'];
			$v['city']             = $primary['city'];
		}
		if ( $ctx['paged'] > 1 && ( ! isset( $ctx['max_pages'] ) || $ctx['max_pages'] > 1 ) ) {
			$v['page'] = sprintf( /* translators: 1: current page, 2: total pages */ __( 'Page %1$d of %2$d', 'lz-seo-neo' ), $ctx['paged'], max( $ctx['paged'], (int) $ctx['max_pages'] ) );
		}
		if ( $post instanceof \WP_Post ) {
			$v['title']        = wp_strip_all_tags( get_the_title( $post ) );
			$v['excerpt']      = self::excerpt( $post );
			$v['excerpt_only'] = '' !== trim( (string) $post->post_excerpt ) ? self::excerpt( $post ) : '';
			$v['date']         = get_the_date( '', $post );
			$v['modified']     = get_the_modified_date( '', $post );
			$v['focuskw']      = (string) get_post_meta( $post->ID, '_ars_focus_kw', true );
			$v['name']         = get_the_author_meta( 'display_name', $post->post_author );
			$cats              = get_the_category( $post->ID );
			if ( $cats ) {
				$v['category'] = $cats[0]->name;
			}
			$pto = get_post_type_object( $post->post_type );
			if ( $pto ) {
				$v['pt_single'] = $pto->labels->singular_name;
				$v['pt_plural'] = $pto->labels->name;
			}
		}
		if ( $ctx['term'] instanceof \WP_Term ) {
			$v['term_title']       = $ctx['term']->name;
			$v['term_description'] = Replacements::truncate( wp_strip_all_tags( term_description( $ctx['term']->term_id ) ), 155 );
		}
		if ( $ctx['author'] instanceof \WP_User ) {
			$v['name'] = $ctx['author']->display_name;
		}
		if ( 'pt_archive' === $ctx['kind'] && $ctx['pt'] ) {
			$pto = get_post_type_object( $ctx['pt'] );
			if ( $pto ) {
				$v['pt_plural'] = $pto->labels->name;
				$v['pt_single'] = $pto->labels->singular_name;
			}
		}
		if ( 'search' === $ctx['kind'] ) {
			$v['searchphrase'] = get_search_query( false );
		}
		if ( 'date' === $ctx['kind'] ) {
			$v['date'] = wp_strip_all_tags( get_the_archive_title() );
		}
		return $v;
	}

	public static function title( array $ctx ) {
		$vars = self::vars( $ctx );
		$sep  = self::sep();
		$post = $ctx['post'];
		$tpl  = '';
		switch ( $ctx['kind'] ) {
			case 'singular':
				$stored = $post ? (string) get_post_meta( $post->ID, '_ars_title', true ) : '';
				if ( ! empty( $ctx['front'] ) && '' === $stored ) {
					$tpl = self::template( 'title', 'title_home' );
				} else {
					$tpl = '' !== $stored ? $stored : self::template( 'title', 'title_single', $post ? $post->post_type : '' );
				}
				break;
			case 'home':
				$tpl = self::template( 'title', 'title_home' );
				break;
			case 'term':
				$stored = (string) get_term_meta( $ctx['term']->term_id, '_ars_title', true );
				$tpl    = '' !== $stored ? $stored : self::template( 'title', 'title_term', $ctx['term']->taxonomy );
				break;
			case 'author':
				$tpl = self::template( 'title', 'title_author' );
				break;
			case 'search':
				$tpl = self::template( 'title', 'title_search' );
				break;
			case '404':
				$tpl = self::template( 'title', 'title_404' );
				break;
			case 'pt_archive':
				$tpl = self::template( 'title', 'title_archive', $ctx['pt'] );
				break;
			case 'date':
				$tpl = self::template( 'title', 'title_date' );
				break;
			default:
				$tpl = '%%title%% %%sep%% %%sitename%%';
		}
		$title = Replacements::replace( $tpl, $vars, $sep );
		if ( '' !== $vars['page'] && false === strpos( $tpl, '%%page%%' ) ) {
			$title .= ' ' . $sep . ' ' . $vars['page'];
		}
		return (string) apply_filters( 'ars_title', $title, $ctx );
	}

	public static function description( array $ctx ) {
		$vars = self::vars( $ctx );
		$post = $ctx['post'];
		$tpl  = '';
		switch ( $ctx['kind'] ) {
			case 'singular':
				$stored = $post ? (string) get_post_meta( $post->ID, '_ars_desc', true ) : '';
				if ( ! empty( $ctx['front'] ) && '' === $stored ) {
					$tpl = self::template( 'desc', 'desc_home' );
				} else {
					$tpl = '' !== $stored ? $stored : self::template( 'desc', 'desc_single', $post ? $post->post_type : '' );
				}
				break;
			case 'home':
				$tpl = self::template( 'desc', 'desc_home' );
				break;
			case 'term':
				$stored = (string) get_term_meta( $ctx['term']->term_id, '_ars_desc', true );
				$tpl    = '' !== $stored ? $stored : self::template( 'desc', 'desc_term', $ctx['term']->taxonomy );
				break;
			default:
				return '';
		}
		$d = Replacements::replace( $tpl, $vars, self::sep() );
		return (string) apply_filters( 'ars_description', Replacements::truncate( $d, 300 ), $ctx );
	}

	/**
	 * @return array{noindex:bool,nofollow:bool,extra:string[]}
	 */
	public static function robots( array $ctx ) {
		$o    = Options::get( 'robots' );
		$post = $ctx['post'];
		$no   = false;
		$nf   = false;
		$extra = array();
		switch ( $ctx['kind'] ) {
			case 'singular':
				if ( $post ) {
					$m = (string) get_post_meta( $post->ID, '_ars_noindex', true );
					if ( '1' === $m ) {
						$no = true;
					} elseif ( '0' === $m ) {
						$no = false;
					} else {
						$no = in_array( $post->post_type, (array) $o['noindex_post_types'], true ) || ( 'attachment' === $post->post_type && $o['noindex_attachment'] );
					}
					$nf = '1' === (string) get_post_meta( $post->ID, '_ars_nofollow', true );
				}
				break;
			case 'term':
				$m = (string) get_term_meta( $ctx['term']->term_id, '_ars_noindex', true );
				if ( '1' === $m ) {
					$no = true;
				} elseif ( '0' !== $m ) {
					$no = in_array( $ctx['term']->taxonomy, (array) $o['noindex_taxonomies'], true );
				}
				break;
			case 'author':
				$no = (bool) $o['noindex_author'];
				break;
			case 'date':
				$no = (bool) $o['noindex_date'];
				break;
			case 'search':
				$no = (bool) $o['noindex_search'];
				break;
			case '404':
				$no = true;
				break;
		}
		if ( ! empty( $o['max_snippet'] ) && ! $no ) {
			$extra = array( 'max-snippet' => '-1', 'max-video-preview' => '-1' );
		}
		return array( 'noindex' => $no, 'nofollow' => $nf, 'extra' => $extra );
	}

	public static function canonical( array $ctx ) {
		$url  = '';
		$post = $ctx['post'];
		switch ( $ctx['kind'] ) {
			case 'singular':
				if ( $post ) {
					$stored = (string) get_post_meta( $post->ID, '_ars_canonical', true );
					$url    = '' !== $stored ? $stored : get_permalink( $post );
					if ( empty( $ctx['front'] ) && '' === $stored && $ctx['paged'] > 1 ) {
						$url = trailingslashit( $url ) . user_trailingslashit( (int) $ctx['paged'], 'single_paged' );
					}
				}
				break;
			case 'home':
				$url = home_url( '/' );
				if ( $ctx['paged'] > 1 ) {
					$url = get_pagenum_link( $ctx['paged'] );
				}
				break;
			case 'term':
				$stored = (string) get_term_meta( $ctx['term']->term_id, '_ars_canonical', true );
				$url    = '' !== $stored ? $stored : get_term_link( $ctx['term'] );
				if ( is_wp_error( $url ) ) {
					$url = '';
				} elseif ( $ctx['paged'] > 1 && '' === $stored ) {
					$url = get_pagenum_link( $ctx['paged'] );
				}
				break;
			case 'pt_archive':
				$url = get_post_type_archive_link( $ctx['pt'] );
				break;
			case 'author':
				$url = get_author_posts_url( $ctx['author']->ID );
				break;
		}
		return (string) apply_filters( 'ars_canonical', is_string( $url ) ? $url : '', $ctx );
	}

	/**
	 * Social image URL + size for a context.
	 *
	 * @return array{url:string,width:int,height:int}|null
	 */
	public static function image( array $ctx ) {
		$id = 0;
		if ( 'singular' === $ctx['kind'] && $ctx['post'] ) {
			$id = (int) get_post_meta( $ctx['post']->ID, '_ars_og_image_id', true );
			if ( ! $id ) {
				$id = (int) get_post_thumbnail_id( $ctx['post'] );
			}
		} elseif ( 'term' === $ctx['kind'] ) {
			$id = (int) get_term_meta( $ctx['term']->term_id, '_ars_og_image_id', true );
		}
		if ( ! $id ) {
			$id = (int) Options::get( 'general.default_image_id', 0 );
		}
		if ( ! $id ) {
			return null;
		}
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( ! $src ) {
			return null;
		}
		return array( 'url' => $src[0], 'width' => (int) $src[1], 'height' => (int) $src[2], 'id' => $id );
	}
}
