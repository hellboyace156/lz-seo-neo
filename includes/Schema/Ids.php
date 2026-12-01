<?php
namespace HJL\AnswerReadySEO\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * @id scheme for the graph.
 */
class Ids {

	public function home() {
		return trailingslashit( home_url( '/' ) );
	}

	public function organization() {
		return $this->home() . '#organization';
	}

	public function website() {
		return $this->home() . '#website';
	}

	public function webpage( $url ) {
		return $url . '#webpage';
	}

	public function breadcrumb( $url ) {
		return $url . '#breadcrumb';
	}

	public function location( $loc ) {
		return $this->home() . '#/location/' . sanitize_title( $loc['name'] ) . '-' . (int) $loc['id'];
	}

	public function menu( $url ) {
		return $url . '#menu';
	}

	public function faq( $url ) {
		return $url . '#faq';
	}

	public function person( $nicename ) {
		return $this->home() . '#/person/' . sanitize_title( $nicename );
	}

	public function article( $url ) {
		return $url . '#article';
	}
}
