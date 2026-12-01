<?php
namespace HJL\AnswerReadySEO;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal PSR-4 style autoloader: HJL\AnswerReadySEO\X\Y => includes/X/Y.php
 */
class Autoloader {
	const PREFIX = 'HJL\\AnswerReadySEO\\';

	/** @var string */
	private static $base = '';

	public static function register( $base_dir ) {
		self::$base = rtrim( $base_dir, '/\\' ) . '/';
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	public static function load( $class ) {
		if ( 0 !== strpos( $class, self::PREFIX ) ) {
			return;
		}
		$relative = substr( $class, strlen( self::PREFIX ) );
		$file     = self::$base . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
