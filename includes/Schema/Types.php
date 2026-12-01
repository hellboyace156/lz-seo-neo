<?php
namespace HJL\AnswerReadySEO\Schema;

use HJL\AnswerReadySEO\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Which schema nodes a post gets (main entity type and WebPage subtype).
 * Resolution order: per-post setting, then the post-type mapping in Settings, then a default.
 */
class Types {

	/** Main entity types a post or post type can be mapped to. '' = WebPage only. */
	const ENTITY = array( '', 'Article', 'BlogPosting', 'NewsArticle', 'Service' );

	const PAGE = array( 'WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'ProfilePage' );

	/**
	 * PURE: resolve an entity type.
	 *
	 * @param string $per_post Stored per-post value ('' inherit, 'none' to suppress).
	 * @param string $mapped   Value from the post-type mapping ('' when unmapped).
	 * @param string $pt       Post type slug.
	 * @return string One of ENTITY.
	 */
	public static function resolve( $per_post, $mapped, $pt ) {
		if ( 'none' === $per_post ) {
			return '';
		}
		if ( '' !== $per_post && in_array( $per_post, self::ENTITY, true ) ) {
			return $per_post;
		}
		if ( '' !== $mapped ) {
			return 'none' === $mapped || ! in_array( $mapped, self::ENTITY, true ) ? '' : $mapped;
		}
		return 'post' === $pt ? 'BlogPosting' : '';
	}

	/**
	 * Mapping rows (type => schema) from Options.
	 */
	public static function mapping() {
		$out = array();
		foreach ( (array) Options::get( 'schema.pt_types', array() ) as $row ) {
			if ( ! empty( $row['type'] ) ) {
				$out[ sanitize_key( $row['type'] ) ] = isset( $row['schema'] ) ? trim( (string) $row['schema'] ) : '';
			}
		}
		return $out;
	}

	public static function entity_for( $post ) {
		$map = self::mapping();
		return self::resolve( (string) get_post_meta( $post->ID, '_ars_schema_type', true ), isset( $map[ $post->post_type ] ) ? $map[ $post->post_type ] : '', $post->post_type );
	}

	public static function page_for( $post ) {
		$t = (string) get_post_meta( $post->ID, '_ars_schema_page', true );
		return in_array( $t, self::PAGE, true ) ? $t : 'WebPage';
	}
}
