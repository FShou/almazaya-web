<?php
/**
 * Router for PHP's built-in preview server.
 *
 * Serves real files directly and sends everything else through WordPress so
 * pretty permalinks work without Apache or nginx rewrite rules.
 */

$root = rtrim( $_SERVER['DOCUMENT_ROOT'], '/' );
$path = urldecode( (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) );
$file = $root . $path;

if ( '/' !== $path && is_file( $file ) ) {
	return false;
}

if ( is_dir( $file ) && is_file( rtrim( $file, '/' ) . '/index.php' ) ) {
	return false;
}

require $root . '/index.php';
