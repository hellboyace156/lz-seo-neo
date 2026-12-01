<?php
use HJL\AnswerReadySEO\Admin\HeadDoctor;
use HJL\AnswerReadySEO\Core\Industry;
use HJL\AnswerReadySEO\Integrations\Themes;
use HJL\AnswerReadySEO\Schema\Types;

t( 'Industry: food and lodging gating, valid types, reservation result', function () {
	ok( Industry::is_food( 'Restaurant' ) );
	ok( ! Industry::is_food( 'Dentist' ) );
	ok( Industry::valid_type( 'Dentist' ) );
	ok( ! Industry::valid_type( 'NotAType' ) );
	eq( 'FoodEstablishmentReservation', Industry::reservation_result( 'Restaurant' ) );
	eq( 'Reservation', Industry::reservation_result( 'Dentist' ) );
	ok( count( Industry::types() ) >= 60 );
} );

t( 'Types::resolve: per-post beats mapping beats default', function () {
	eq( 'NewsArticle', Types::resolve( 'NewsArticle', 'Service', 'post' ) );
	eq( 'Service', Types::resolve( '', 'Service', 'page' ) );
	eq( 'BlogPosting', Types::resolve( '', '', 'post' ) );
	eq( '', Types::resolve( '', '', 'page' ) );
	eq( '', Types::resolve( 'none', 'Service', 'post' ) );
} );

t( 'Themes::family maps known themes', function () {
	eq( 'Flatsome (UX Builder)', Themes::family( 'flatsome' ) );
	eq( 'Divi', Themes::family( 'divi' ) );
	eq( '', Themes::family( 'my-custom-theme' ) );
} );

t( 'HeadDoctor: detects duplicate title, description and canonical', function () {
	$html = '<html><head><title>A</title><title>B</title><meta name="description" content="x"><meta name="description" content="y"><link rel="canonical" href="/a"><link rel="canonical" href="/b"></head><body></body></html>';
	$r    = HeadDoctor::analyze( $html );
	$codes = array();
	foreach ( $r['issues'] as $i ) {
		$codes[] = $i['code'];
	}
	ok( in_array( 'title_duplicate', $codes, true ), implode( ',', $codes ) );
	ok( in_array( 'description_duplicate', $codes, true ) );
	ok( in_array( 'canonical_duplicate', $codes, true ) );
	ok( in_array( 'ours_missing', $codes, true ) );
} );

t( 'HeadDoctor: clean page and duplicate schema nodes', function () {
	$ld   = '<script type="application/ld+json">{"@graph":[{"@type":"WebSite"},{"@type":"WebSite"},{"@type":"Organization"}]}</script>';
	$html = '<html><head><!-- Lz SEO Neo 1.1.0 --><title>Hi</title><meta name="description" content="d"><link rel="canonical" href="/a">' . $ld . '</head></html>';
	$r    = HeadDoctor::analyze( $html );
	$codes = array();
	foreach ( $r['issues'] as $i ) {
		$codes[] = $i['code'];
	}
	ok( $r['ours'] );
	eq( 'Hi', $r['title'] );
	ok( in_array( 'schema_dup_website', $codes, true ), implode( ',', $codes ) );
	ok( ! in_array( 'title_duplicate', $codes, true ) );
} );
