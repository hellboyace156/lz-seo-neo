<?php
/**
 * CLI test bootstrap: stubs the few WordPress functions used by the pure classes.
 */
define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/includes/Autoloader.php';
\HJL\AnswerReadySEO\Autoloader::register( dirname( __DIR__ ) . '/includes/' );

$GLOBALS['ars_test_options'] = array();

if ( ! function_exists( '__' ) ) {
	function __( $s, $d = '' ) { return $s; }
	function esc_html__( $s, $d = '' ) { return $s; }
	function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
	function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
	function esc_url( $s ) { return (string) $s; }
	function esc_url_raw( $s ) { return (string) $s; }
	function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
	function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); }
	function apply_filters( $tag, $value ) { return $value; }
	function add_filter() {}
	function add_action() {}
	function wp_parse_args( $a, $d = array() ) { return array_merge( $d, (array) $a ); }
	function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
	function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
	function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
	function absint( $n ) { return abs( (int) $n ); }
	function home_url( $p = '' ) { return 'https://example.com' . $p; }
	function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['ars_test_options'] ) ? $GLOBALS['ars_test_options'][ $k ] : $d; }
	function update_option( $k, $v ) { $GLOBALS['ars_test_options'][ $k ] = $v; return true; }
	function number_format_i18n( $n, $d = 0 ) { return number_format( $n, $d ); }
}

/* Tiny test runner. */
$GLOBALS['ars_t'] = array( 'pass' => 0, 'fail' => 0 );

function t( $name, callable $fn ) {
	try {
		$fn();
		++$GLOBALS['ars_t']['pass'];
		echo "  ok   $name\n";
	} catch ( \Throwable $e ) {
		++$GLOBALS['ars_t']['fail'];
		echo "  FAIL $name: " . $e->getMessage() . "\n";
	}
}

function eq( $expected, $actual, $msg = '' ) {
	if ( $expected !== $actual ) {
		throw new \Exception( ( $msg ? $msg . ': ' : '' ) . 'expected ' . var_export( $expected, true ) . ' got ' . var_export( $actual, true ) );
	}
}

function ok( $cond, $msg = 'assertion failed' ) {
	if ( ! $cond ) {
		throw new \Exception( $msg );
	}
}
