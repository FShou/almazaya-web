<?php
/**
 * Create or reset the local preview database on MySQL/MariaDB.
 *
 * Invoked by run.sh. Uses mysqli because WordPress itself uses mysqli.
 */

$host = getenv( 'DB_HOST' ) ?: '127.0.0.1';
$port = (int) ( getenv( 'DB_PORT' ) ?: 3306 );
$user = getenv( 'DB_USER' ) ?: 'root';
$pass = getenv( 'DB_PASSWORD' ) ?: '';
$name = getenv( 'DB_NAME' ) ?: 'almazaya_preview';
$drop = '1' === getenv( 'DB_RESET' );

if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $name ) ) {
	fwrite( STDERR, "Invalid database name: {$name}\n" );
	exit( 1 );
}

if ( ! extension_loaded( 'mysqli' ) ) {
	fwrite( STDERR, "The PHP binary has no mysqli extension, which WordPress needs for MySQL.\n" );
	exit( 1 );
}

mysqli_report( MYSQLI_REPORT_OFF );
$db = @new mysqli( $host, $user, $pass, '', $port );

if ( $db->connect_errno ) {
	fwrite( STDERR, "MySQL connection failed: {$db->connect_error}\n" );
	fwrite( STDERR, "Host: {$host}:{$port}, user: {$user}\n" );
	fwrite( STDERR, "Start MySQL/MariaDB, set DB_USER/DB_PASSWORD/DB_HOST/DB_PORT, or run ./run.sh --sqlite.\n" );
	exit( 1 );
}

if ( $drop ) {
	$db->query( "DROP DATABASE IF EXISTS `{$name}`" );
}

$sql = "CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";

if ( ! $db->query( $sql ) ) {
	fwrite( STDERR, "Could not create database {$name}: {$db->error}\n" );
	exit( 1 );
}

echo "MySQL ready: {$name} on {$host}:{$port}\n";
