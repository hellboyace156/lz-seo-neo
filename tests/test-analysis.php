<?php
use HJL\AnswerReadySEO\Analysis\Analyzer;
use HJL\AnswerReadySEO\Analysis\AeoChecks;
use HJL\AnswerReadySEO\Analysis\CheckResult;
use HJL\AnswerReadySEO\Analysis\Document;
use HJL\AnswerReadySEO\Analysis\Language;
use HJL\AnswerReadySEO\Aeo\QuestionBank;

function ars_find( $res, $id ) {
	foreach ( $res['results'] as $r ) {
		if ( $r['id'] === $id ) {
			return $r;
		}
	}
	return null;
}

function ars_en_html() {
	return '<h1>Best steakhouse</h1>'
		. '<p>The best steakhouse in Saigon serves dry-aged USDA Prime beef from 11:30 to 22:00 daily, with prices from 1.200.000đ per person. Book a table online in seconds.</p>'
		. '<h2>What are the opening hours?</h2><p>We are open every day from 11:30 until 22:00. Last orders are taken at 21:30.</p>'
		. '<h2>How do I reserve a table?</h2><p>You can reserve a table online through our booking page or by calling 028 3823 1234. Walk-ins are welcome when seats are free.</p>'
		. '<h2>Menu highlights</h2><ul><li>Ribeye 350g</li><li>Filet mignon 220g</li></ul>'
		. '<p><a href="/menu/">See the menu</a> and <a href="https://tablecheck.com/x">reserve</a>.</p>'
		. '<img src="a.jpg" alt="Best steakhouse dining room">';
}

t( 'Document extracts blocks, headings, links, images', function () {
	$d = Document::from_html( ars_en_html(), 'example.com' );
	eq( 1, $d->h1_count );
	eq( 4, count( $d->headings ) );
	eq( 2, count( $d->links ) );
	ok( $d->links[0]['internal'] );
	ok( ! $d->links[1]['internal'] );
	eq( 1, count( $d->images ) );
	ok( $d->lists > 0 );
} );

t( 'Document keeps orphan text (Divi-style div text) as a paragraph', function () {
	$d = Document::from_html( '<div class="et_pb_text_inner">Welcome to <b>our</b> beautiful restaurant in the city centre.</div>' );
	eq( 1, count( $d->blocks ) );
	ok( false !== strpos( $d->blocks[0]['text'], 'our beautiful' ) );
} );

t( 'Analyzer scores a good English page highly and returns all groups', function () {
	$res = Analyzer::run( array(
		'html' => ars_en_html(), 'host' => 'example.com', 'title' => 'Best steakhouse', 'seo_title' => 'Best steakhouse in Saigon | Grill',
		'desc' => 'Best steakhouse in Saigon: dry-aged USDA Prime beef, open daily 11:30-22:00. Reserve your table online in seconds today.',
		'slug' => 'best-steakhouse', 'focus_kw' => 'best steakhouse', 'profile' => 'location', 'brand' => 'Grill', 'og_image' => true,
		'questions' => array( 'What are the opening hours?', 'Is there parking?' ),
	) );
	eq( 'en', $res['lang'] );
	ok( null !== $res['scores']['seo'] && null !== $res['scores']['aeo'] );
	eq( 'good', ars_find( $res, 'aeo.answer_first' )['status'] );
	eq( 'good', ars_find( $res, 'aeo.question_headings' )['status'] );
	eq( 'good', ars_find( $res, 'seo.kw_title' )['status'] );
	eq( 'ok', ars_find( $res, 'aeo.question_coverage' )['status'] );
} );

t( 'answer-first flags filler openers in English and Vietnamese', function () {
	$en = Analyzer::run( array( 'html' => '<h1>T</h1><p>In this article we will talk about many different things related to the topic of steak and more.</p><h2>A</h2><p>x</p>', 'focus_kw' => 'steak' ) );
	eq( 'bad', ars_find( $en, 'aeo.answer_first' )['status'] );
	$vi = Analyzer::run( array( 'html' => '<h1>T</h1><p>Trong bài viết này chúng tôi sẽ giới thiệu về nhà hàng bít tết ngon nhất thành phố cho bạn.</p><h2>A</h2><p>x</p>', 'focus_kw' => 'bít tết' ) );
	eq( 'vi', $vi['lang'] );
	eq( 'bad', ars_find( $vi, 'aeo.answer_first' )['status'] );
} );

t( 'question heading detection in EN and VI', function () {
	$lex = Language::lexicon();
	ok( AeoChecks::is_question( 'How do I book a table', $lex, false ) );
	ok( AeoChecks::is_question( 'Nhà hàng mở cửa mấy giờ', $lex, true ) );
	ok( AeoChecks::is_question( 'Có chỗ đậu xe không?', $lex, true ) );
	ok( AeoChecks::is_question( 'Giá bao nhiêu một người', $lex, true ) );
	ok( ! AeoChecks::is_question( 'Our signature dishes', $lex, false ) );
	ok( ! AeoChecks::is_question( 'Thực đơn đặc biệt', $lex, true ) );
} );

t( 'micro-paragraph rule triggers when most paragraphs are tiny', function () {
	$html = '<h1>T</h1>';
	for ( $i = 0; $i < 10; $i++ ) {
		$html .= '<p>Short line number ' . $i . ' here.</p>';
	}
	$res = Analyzer::run( array( 'html' => $html, 'focus_kw' => 'x' ) );
	eq( 'bad', ars_find( $res, 'aeo.no_micro_paragraphs' )['status'] );
} );

t( 'scoring excludes na and weight-0 (experimental) checks', function () {
	$r = array(
		new CheckResult( 'a', 'seo', 'good', 2, 'B', 'a', '' ),
		new CheckResult( 'b', 'seo', 'bad', 2, 'B', 'b', '' ),
		new CheckResult( 'c', 'seo', 'na', 5, 'B', 'c', '' ),
		new CheckResult( 'd', 'aeo', 'bad', 0, 'E', 'd', '' ),
	);
	$s = Analyzer::scores( $r );
	eq( 50, $s['seo'] );
	eq( null, $s['aeo'] );
	eq( 'good', Analyzer::band( 80 ) );
	eq( 'ok', Analyzer::band( 60 ) );
	eq( 'bad', Analyzer::band( 10 ) );
} );

t( 'no keyphrase makes keyphrase checks n/a and kw_set bad', function () {
	$res = Analyzer::run( array( 'html' => ars_en_html(), 'focus_kw' => '' ) );
	eq( 'bad', ars_find( $res, 'seo.kw_set' )['status'] );
	eq( 'na', ars_find( $res, 'seo.kw_density' )['status'] );
} );

t( 'Vietnamese: readability flesch is n/a, folded match is only ok', function () {
	$html = '<h1>Nhà hàng bít tết</h1><p>Nhà hàng bít tết của chúng tôi phục vụ thịt bò Mỹ cao cấp mỗi ngày. Chúng tôi mở cửa từ 11:30 đến 22:00. Bạn có thể đặt bàn trực tuyến rất nhanh chóng và dễ dàng.</p><h2>Thực đơn</h2><p>Món ăn đa dạng với giá từ 500.000đ. Phục vụ tận tình và chu đáo cho mọi thực khách ghé thăm.</p>';
	$res  = Analyzer::run( array( 'html' => $html, 'seo_title' => 'Nha hang bit tet ngon', 'focus_kw' => 'nhà hàng bít tết' ) );
	eq( 'vi', $res['lang'] );
	eq( 'na', ars_find( $res, 'read.flesch' )['status'] );
	eq( 'ok', ars_find( $res, 'seo.kw_title' )['status'] );
} );

t( 'question bank coverage by heading overlap and section content', function () {
	$d   = Document::from_html( ars_en_html() );
	$cov = QuestionBank::coverage( $d, array( 'What are the opening hours?', 'How do I reserve a table?', 'Is there valet parking?' ), 'en' );
	eq( 2, count( $cov['answered'] ) );
	eq( array( 'Is there valet parking?' ), $cov['unanswered'] );
} );

t( 'question templates fill brand and location', function () {
	$q = QuestionBank::templates( 'location', 'en', 'Grill', 'Saigon' );
	ok( count( $q ) >= 8 );
	ok( false !== strpos( $q[0], 'Grill Saigon' ) );
	$v = QuestionBank::templates( 'location', 'vi', 'Grill', 'Q1' );
	ok( false !== strpos( $v[0], 'mở cửa' ) );
} );
