<?php
/**
 * Run: php tests/run.php
 */
require __DIR__ . '/bootstrap.php';

foreach ( glob( __DIR__ . '/test-*.php' ) as $file ) {
	echo basename( $file ) . "\n";
	require $file;
}

$r = $GLOBALS['ars_t'];
echo "\n{$r['pass']} passed, {$r['fail']} failed\n";
exit( $r['fail'] ? 1 : 0 );
