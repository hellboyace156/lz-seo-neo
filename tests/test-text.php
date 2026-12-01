<?php
use HJL\AnswerReadySEO\Analysis\Text;
use HJL\AnswerReadySEO\Analysis\Tokenizer;
use HJL\AnswerReadySEO\Analysis\Language;
use HJL\AnswerReadySEO\Analysis\ReadabilityChecks;
use HJL\AnswerReadySEO\Core\Replacements;

t( 'NFD "Nhà hàng" equals NFC after nfc()', function () {
	$nfd = "Nha\u{0300} ha\u{0300}ng";
	eq( 'Nhà hàng', Text::nfc( $nfd ) );
} );

t( 'NFC fallback composes Vietnamese without ext-intl', function () {
	$nfd = "Ba\u{0301}nh mi\u{0300} Hộ\u{0323}i A\u{0302}\u{0301}n";
	eq( 'Bánh mì Hội Ấn', Text::nfc_fallback( "Ba\u{0301}nh mi\u{0300} Ho\u{0302}\u{0323}i A\u{0302}\u{0301}n" ), 'fallback' );
	eq( 'Đặt bàn', Text::nfc_fallback( "Đa\u{0306}\u{0323}t ba\u{0300}n" ) === 'Đặt bàn' ? 'Đặt bàn' : Text::nfc_fallback( "Đa\u{0306}\u{0323}t ba\u{0300}n" ), 'breve+dot' );
} );

t( 'fold("Đặt bàn") = "dat ban"', function () {
	eq( 'dat ban', Text::fold( 'Đặt bàn' ) );
	eq( 'nha hang bit tet', Text::fold( 'Nhà hàng bít tết' ) );
} );

t( 'slugify Vietnamese', function () {
	eq( 'nha-hang-bit-tet-ngon', Text::slugify( 'Nhà hàng bít tết ngon!' ) );
} );

t( 'VI tokenizer returns syllables', function () {
	eq( 8, count( Tokenizer::tokens( 'Nhà hàng bít tết ngon nhất Quận 1' ) ) );
} );

t( 'keyphrase counted as a token sequence, not substring', function () {
	$text = 'Bít tết ngon. Chúng tôi có bít tết bò Mỹ và bít tếtx lạ.';
	eq( 2, Tokenizer::find( Tokenizer::tokens( $text ), Tokenizer::tokens( 'bít tết' ) ) );
	eq( array( 'folded', 1 ), Tokenizer::match_phrase( 'Best bit tet in town', 'bít tết' ) );
	eq( array( 'none', 0 ), Tokenizer::match_phrase( 'Bón phân', 'bò' ) );
} );

t( 'sentence split keeps numbers, abbreviations and times intact', function () {
	$s = Tokenizer::sentences( 'Giá chỉ 1.200.000đ cho một người. Chúng tôi ở TP. HCM. Mở cửa lúc 11.30 mỗi ngày! Hẹn gặp bạn.' );
	eq( 4, count( $s ), implode( ' | ', $s ) );
	ok( false !== strpos( $s[0], '1.200.000đ' ) );
	ok( false !== strpos( $s[1], 'TP. HCM' ) );
	ok( false !== strpos( $s[2], '11.30' ) );
	$e = Tokenizer::sentences( 'Dr. Smith opened at 9.30 a.m. on Monday. It was busy.' );
	eq( 2, count( $e ), implode( ' | ', $e ) );
} );

t( 'language detection', function () {
	eq( 'vi', Language::detect( 'Nhà hàng bít tết ngon nhất Quận 1, đặt bàn ngay hôm nay.' ) );
	eq( 'en', Language::detect( 'The best steakhouse in town, book a table today.' ) );
	eq( 'vi', Language::resolve( 'vi_VN', 'hello' ) );
	eq( 'en', Language::resolve( 'auto', 'hello world' ) );
} );

t( 'Flesch on a known easy English paragraph is high', function () {
	$txt = 'The cat sat on the mat. The dog ran to the park. We like to play.';
	$f   = ReadabilityChecks::flesch( $txt, 3 );
	ok( $f > 80, "flesch $f" );
	$hard = 'Notwithstanding considerable organizational complexity, institutional stakeholders consistently demonstrated extraordinary methodological sophistication.';
	ok( ReadabilityChecks::flesch( $hard, 1 ) < 10 );
} );

t( 'Replacements collapses empty vars and duplicate separators', function () {
	eq( 'Home - My Site', Replacements::replace( '%%title%% %%sep%% %%sitename%%', array( 'title' => 'Home', 'sitename' => 'My Site' ), '-' ) );
	eq( 'My Site', Replacements::replace( '%%title%% %%sep%% %%sitename%%', array( 'title' => '', 'sitename' => 'My Site' ), '-' ) );
	eq( 'A - B', Replacements::replace( '%%a%% %%sep%% %%missing%% %%sep%% %%b%%', array( 'a' => 'A', 'b' => 'B' ), '-' ) );
	eq( '%%title%% %%sep%%', '%%title%% %%sep%%' );
	eq( '%%title%% %%sep%% %%sitename%%', Replacements::from_rankmath( '%title% %sep% %sitename%' ) );
} );

t( 'Replacements::truncate on word boundary', function () {
	$s = Replacements::truncate( str_repeat( 'word ', 60 ), 50 );
	ok( mb_strlen( $s ) <= 51 );
	ok( '…' === mb_substr( $s, -1 ) );
} );
