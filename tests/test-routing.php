<?php
use HJL\AnswerReadySEO\Core\Router;
use HJL\AnswerReadySEO\Import\RankMathImporter;
use HJL\AnswerReadySEO\Import\YoastImporter;
use HJL\AnswerReadySEO\Redirects\RedirectRepository;
use HJL\AnswerReadySEO\Sitemap\SitemapRenderer;

t( 'Router::parse classifies virtual files', function () {
	eq( array( 'type' => 'sitemap_index' ), Router::parse( 'sitemap_index.xml' ) );
	eq( array( 'type' => 'sitemap', 'name' => 'page', 'page' => 1 ), Router::parse( 'page-sitemap.xml' ) );
	eq( array( 'type' => 'sitemap', 'name' => 'ars_location', 'page' => 3 ), Router::parse( 'ars_location-sitemap3.xml' ) );
	eq( array( 'type' => 'llms' ), Router::parse( 'llms.txt' ) );
	eq( array( 'type' => 'llms_full' ), Router::parse( '/llms-full.txt/' ) );
	eq( array( 'type' => 'md', 'slug' => 'menu/ribeye' ), Router::parse( 'menu/ribeye.md' ) );
	eq( array( 'type' => 'indexnow' ), Router::parse( 'abc12345def.txt', 'abc12345def' ) );
	eq( null, Router::parse( 'abc12345def.txt', '' ) );
	eq( null, Router::parse( 'about-us' ) );
	eq( null, Router::parse( '../etc/passwd.md' ) );
	eq( null, Router::parse( '' ) );
} );

t( 'SitemapRenderer escapes XML and builds lastmod', function () {
	$xml = SitemapRenderer::urlset( array( array( 'loc' => 'https://e.com/a?x=1&y=2', 'lastmod' => '2026-01-02T03:04:05+00:00', 'images' => array( 'https://e.com/i.jpg' ) ) ) );
	ok( false !== strpos( $xml, 'x=1&amp;y=2' ), $xml );
	ok( false !== strpos( $xml, '<image:loc>https://e.com/i.jpg</image:loc>' ) );
	ok( false !== strpos( $xml, '<lastmod>2026-01-02T03:04:05+00:00</lastmod>' ) );
	$dom = new DOMDocument();
	ok( $dom->loadXML( $xml ), 'urlset is well-formed XML' );
	$idx = SitemapRenderer::index( array( array( 'loc' => 'https://e.com/page-sitemap.xml', 'lastmod' => '' ) ), 'https://e.com/ars-sitemap.xsl' );
	ok( $dom->loadXML( $idx ), 'index is well-formed XML' );
	ok( $dom->loadXML( SitemapRenderer::xsl() ), 'xsl is well-formed XML' );
	eq( '', SitemapRenderer::lastmod( '0000-00-00 00:00:00' ) );
	eq( '2026-03-04T05:06:07+00:00', SitemapRenderer::lastmod( '2026-03-04 05:06:07' ) );
	eq( 'a b', SitemapRenderer::esc( "a\x08 b" ) );
} );

t( 'Yoast mapping: robots, canonical, cornerstone, image', function () {
	$m = YoastImporter::map_post(
		array(
			'_yoast_wpseo_title'                => '%%title%% %%sep%% %%sitename%%',
			'_yoast_wpseo_metadesc'             => 'Prime steaks.',
			'_yoast_wpseo_focuskw'              => 'steakhouse saigon',
			'_yoast_wpseo_meta-robots-noindex'  => '1',
			'_yoast_wpseo_meta-robots-nofollow' => '2',
			'_yoast_wpseo_is_cornerstone'       => '1',
			'_yoast_wpseo_opengraph-image'      => 'https://e.com/x.jpg',
		)
	);
	eq( 'steakhouse saigon', $m['focus_kw'] );
	eq( 1, $m['noindex'] );
	ok( ! isset( $m['nofollow'] ), 'value 2 is not nofollow' );
	eq( 1, $m['cornerstone'] );
	eq( 'https://e.com/x.jpg', $m['og_image_url'] );
	$tm = YoastImporter::map_term( array( 'wpseo_noindex' => 'noindex', 'wpseo_title' => 'T' ) );
	eq( '1', $tm['_ars_noindex'] );
	eq( 'T', $tm['_ars_title'] );
	eq( null, YoastImporter::map_redirect( array( 'origin' => '', 'url' => '/x' ) ) );
	eq( 'regex', YoastImporter::map_redirect( array( 'origin' => '^/a', 'url' => '/b', 'type' => 301, 'format' => 'regex' ) )['match_type'] );
	eq( 410, YoastImporter::map_redirect( array( 'origin' => '/gone', 'url' => '', 'type' => 410 ) )['status'] );
} );

t( 'Rank Math mapping: first keyword, serialized robots, variables, redirects', function () {
	$m = RankMathImporter::map_post(
		array(
			'rank_math_title'         => '%title% %sep% %sitename% %unknown%',
			'rank_math_focus_keyword' => 'prime rib, dry aged',
			'rank_math_robots'        => serialize( array( 'noindex', 'nofollow' ) ),
			'rank_math_pillar_content' => 'on',
		)
	);
	eq( 'prime rib', $m['focus_kw'] );
	eq( 1, $m['noindex'] );
	eq( 1, $m['nofollow'] );
	eq( 1, $m['cornerstone'] );
	eq( '%%title%% %%sep%% %%sitename%% ', $m['title'] );
	$r = RankMathImporter::map_redirect(
		array(
			'status'      => 'active',
			'url_to'      => '/new',
			'header_code' => 301,
			'sources'     => serialize( array( array( 'pattern' => 'old', 'comparison' => 'exact' ), array( 'pattern' => 'blog/', 'comparison' => 'start' ), array( 'pattern' => 'x', 'comparison' => 'contains' ) ) ),
		)
	);
	eq( 2, count( $r ) );
	eq( 'prefix', $r[1]['match_type'] );
	eq( array(), RankMathImporter::map_redirect( array( 'status' => 'inactive', 'url_to' => '/n', 'sources' => array() ) ) );
} );

t( 'CSV formula guard keeps leading slashes and negative numbers', function () {
	eq( "'=cmd", RedirectRepository::csv_safe( '=cmd' ) );
	eq( "'@x", RedirectRepository::csv_safe( '@x' ) );
	eq( '/old', RedirectRepository::csv_safe( '/old' ) );
	eq( '-5', RedirectRepository::csv_safe( '-5' ) );
	eq( 'plain', RedirectRepository::csv_safe( 'plain' ) );
} );
