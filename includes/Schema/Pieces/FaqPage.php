<?php
namespace HJL\AnswerReadySEO\Schema\Pieces;

use HJL\AnswerReadySEO\Frontend\Faq;
use HJL\AnswerReadySEO\Schema\Ids;

defined( 'ABSPATH' ) || exit;

/**
 * FAQPage node, emitted only when the Q&A is visibly rendered (block or [ars_faq] shortcode).
 * Note: Google shows FAQ rich results only for a few authoritative site types; the markup is
 * still valid structured data that describes the on-page content.
 */
class FaqPage {

	public static function build( $post, Ids $ids ) {
		$items = Faq::items_for_post( $post );
		if ( ! $items ) {
			return null;
		}
		$url   = get_permalink( $post );
		$list  = array();
		foreach ( $items as $it ) {
			$list[] = array(
				'@type'          => 'Question',
				'name'           => $it['q'],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_kses( $it['a'], array( 'a' => array( 'href' => true ), 'p' => array(), 'br' => array(), 'strong' => array(), 'em' => array(), 'ul' => array(), 'ol' => array(), 'li' => array() ) ) ),
			);
		}
		return array(
			'@type'      => 'FAQPage',
			'@id'        => $ids->faq( $url ),
			'isPartOf'   => array( '@id' => $ids->webpage( $url ) ),
			'mainEntity' => $list,
		);
	}
}
