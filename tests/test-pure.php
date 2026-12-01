<?php
use HJL\AnswerReadySEO\Aeo\AiCrawlers;
use HJL\AnswerReadySEO\Aeo\LlmsTxt;
use HJL\AnswerReadySEO\Aeo\Markdown;
use HJL\AnswerReadySEO\Aeo\NapChecker;
use HJL\AnswerReadySEO\Frontend\RobotsTxt;
use HJL\AnswerReadySEO\Redirects\Matcher;
use HJL\AnswerReadySEO\Schema\OpeningHours;

t( 'Markdown: headings, lists, nested lists, tables, links, images; scripts dropped', function () {
	$md = Markdown::convert( '<h2>Menu</h2><p>Try <strong>ribeye</strong> and <a href="/menu/">the menu</a>.</p><ul><li>One<ul><li>Nested</li></ul></li><li>Two</li></ul><table><tr><th>Dish</th><th>Price</th></tr><tr><td>Steak</td><td>100</td></tr></table><img src="/a.jpg" alt="Photo"><script>alert(1)</script>', 'https://example.com/page/' );
	ok( false !== strpos( $md, '## Menu' ), $md );
	ok( false !== strpos( $md, '**ribeye**' ) );
	ok( false !== strpos( $md, '[the menu](https://example.com/menu/)' ), $md );
	ok( false !== strpos( $md, "- One\n  - Nested\n- Two" ), $md );
	ok( false !== strpos( $md, '| Dish | Price |' ) && false !== strpos( $md, '| --- | --- |' ), $md );
	ok( false !== strpos( $md, '![Photo](https://example.com/a.jpg)' ), $md );
	ok( false === strpos( $md, 'alert' ) );
} );

t( 'llms.txt format: H1 first, blockquote second, Optional last, brackets escaped', function () {
	$txt = LlmsTxt::format(
		array( 'name' => 'My Grill', 'summary' => 'Steakhouse in Saigon.', 'intro' => 'Open daily.' ),
		array(
			array( 'title' => 'Optional', 'items' => array( array( 'title' => 'Blog', 'url' => 'https://e.com/blog.md' ) ) ),
			array( 'title' => 'Key pages', 'items' => array( array( 'title' => 'Menu [new]', 'url' => 'https://e.com/menu.md', 'note' => 'Full menu' ) ) ),
			array( 'title' => 'Empty', 'items' => array() ),
		)
	);
	$lines = explode( "\n", $txt );
	eq( '# My Grill', $lines[0] );
	eq( '> Steakhouse in Saigon.', $lines[2] );
	ok( strpos( $txt, '## Key pages' ) < strpos( $txt, '## Optional' ) );
	ok( false !== strpos( $txt, '[Menu \\[new\\]](https://e.com/menu.md): Full menu' ), $txt );
	ok( false === strpos( $txt, '## Empty' ) );
} );

t( 'OpeningHours merges identical ranges across days and splits lunch/dinner', function () {
	$h = array();
	foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri' ) as $d ) {
		$h[ $d ] = array( array( 'opens' => '11:30', 'closes' => '14:00' ), array( 'opens' => '17:30', 'closes' => '22:00' ) );
	}
	$h['sat'] = array( array( 'opens' => '17:30', 'closes' => '23:00' ) );
	$spec     = OpeningHours::build( $h );
	eq( 3, count( $spec ) );
	$lunch = array_values( array_filter( $spec, function ( $s ) { return '11:30' === $s['opens']; } ) )[0];
	eq( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ), $lunch['dayOfWeek'] );
	eq( '09:05', OpeningHours::time( '9h05' ) );
	eq( '', OpeningHours::time( '25:99' ) );
	$sp = OpeningHours::special( array( array( 'date_from' => '2027-02-06', 'date_to' => '2027-02-10', 'closed' => 1 ) ) );
	eq( '00:00', $sp[0]['opens'] );
	eq( '2027-02-10', $sp[0]['validThrough'] );
} );

t( 'NAP: phone and address normalization', function () {
	eq( NapChecker::phone( '028 3823 1234' ), NapChecker::phone( '+84 28 3823 1234' ) );
	ok( NapChecker::address_similarity( 'Q.1, TP.HCM', 'Quận 1, Thành phố Hồ Chí Minh' ) >= 0.9 );
	ok( NapChecker::address_similarity( 'Quận 1, TP.HCM', 'Quận 7, TP.HCM' ) < 0.8 );
	ok( NapChecker::phone_in_text( '028 3823 1234', 'Call us: +84 28 3823 1234 today' ) );
	$c = NapChecker::compare( array( 'name' => 'Grill', 'address' => 'Q.1', 'phone' => '0283823 1234' ), array( 'name' => 'GRILL', 'address' => 'Quận 1', 'phone' => '+84 28 3823 1234' ) );
	eq( 'match', $c['name']['status'] );
	eq( 'match', $c['phone']['status'] );
	eq( 'match', $c['address']['status'] );
} );

t( 'Matcher: normalization, exact, prefix, regex with $1, 410', function () {
	eq( '/a/b', Matcher::normalize( 'https://example.com/A/B/?x=1#h' ) );
	eq( '/', Matcher::normalize( '' ) );
	$rules = array(
		array( 'source' => '/old-menu', 'match_type' => 'exact', 'target' => '/menu/', 'status' => 301 ),
		array( 'source' => '/blog', 'match_type' => 'prefix', 'target' => '/news/', 'status' => 301 ),
		array( 'source' => '^/p/(\d+)$', 'match_type' => 'regex', 'target' => '/post/$1/', 'status' => 302 ),
		array( 'source' => '/gone', 'match_type' => 'exact', 'target' => '', 'status' => 410 ),
	);
	eq( '/menu/', Matcher::match( $rules, '/Old-Menu/' )['target'] );
	eq( 301, Matcher::match( $rules, '/blog/hello' )['status'] );
	eq( '/post/42/', Matcher::match( $rules, '/p/42' )['target'] );
	eq( 410, Matcher::match( $rules, '/gone' )['status'] );
	eq( null, Matcher::match( $rules, '/blogger' ) );
	eq( null, Matcher::compile_regex( '(' ) );
} );

t( 'AiCrawlers: presets, UA matching, longest token wins', function () {
	$reg = AiCrawlers::registry();
	ok( count( $reg ) >= 20 );
	$p = AiCrawlers::policy( 'allow_answer', array( 'CCBot' => 'allow' ), $reg );
	eq( 'disallow', $p['GPTBot'] );
	eq( 'default', $p['OAI-SearchBot'] );
	eq( 'default', $p['ChatGPT-User'] );
	eq( 'allow', $p['CCBot'] );
	$b = AiCrawlers::policy( 'block_all', array(), $reg );
	eq( 'disallow', $b['PerplexityBot'] );
	eq( 'default', $b['Applebot'] );
	eq( 'ClaudeBot', AiCrawlers::match_ua( 'Mozilla/5.0 AppleWebKit/537.36; compatible; ClaudeBot/1.0; +claudebot@anthropic.com', $reg ) );
	eq( 'OAI-SearchBot', AiCrawlers::match_ua( 'Mozilla/5.0 (compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot)', $reg ) );
	eq( null, AiCrawlers::match_ua( 'Mozilla/5.0 (Windows NT 10.0) Chrome/120 Safari/537.36', $reg ) );
	eq( null, AiCrawlers::match_ua( 'Mozilla/5.0 (compatible; Google-Extended)', $reg ) ); // Not loggable (control token).
	eq( array( 'PerplexityBot' ), array_map( function ( $l ) { return $l; }, AiCrawlers::blocked_search_bots( $b, $reg ) ) === array( 'OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot' ) ? array( 'PerplexityBot' ) : array() );
} );

t( 'RobotsTxt build: custom rules, AI blocks, sitemap line', function () {
	$reg    = AiCrawlers::registry();
	$policy = AiCrawlers::policy( 'allow_answer', array(), $reg );
	$out    = RobotsTxt::build( "User-agent: *\nDisallow: /wp-admin/\n", "Disallow: /private/", $policy, $reg, 'https://example.com/sitemap_index.xml' );
	ok( false !== strpos( $out, "User-agent: GPTBot\n" ), $out );
	ok( false !== strpos( $out, "User-agent: Google-Extended\n" ) );
	ok( false === strpos( $out, "User-agent: OAI-SearchBot" ) );
	ok( false !== strpos( $out, "Disallow: /private/" ) );
	ok( substr_count( $out, "Disallow: /\n" ) === 1 );
	ok( false !== strpos( $out, "Sitemap: https://example.com/sitemap_index.xml" ) );
	$none = RobotsTxt::build( "User-agent: *\n", '', AiCrawlers::policy( 'allow_all', array(), $reg ), $reg, '' );
	ok( false === strpos( $none, 'AI crawlers' ) );
} );
