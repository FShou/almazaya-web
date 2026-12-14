<?php
/**
 * Build the disposable local preview database and import the demo content.
 *
 * Invoked by run.sh. Safe to run repeatedly.
 */

$wp_dir = getenv( 'ALMAZAYA_WP_DIR' );
if ( ! $wp_dir || ! is_dir( $wp_dir ) ) {
	fwrite( STDERR, "ALMAZAYA_WP_DIR is not set or does not exist.\n" );
	exit( 1 );
}

define( 'WP_INSTALLING', true );
require $wp_dir . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';

if ( ! is_blog_installed() ) {
	$result = wp_install(
		'Al Mazaya Islamic School',
		'admin',
		'admin@example.com',
		true,
		'',
		'adminpass123'
	);

	if ( is_wp_error( $result ) ) {
		fwrite( STDERR, 'Install failed: ' . $result->get_error_message() . "\n" );
		exit( 1 );
	}

	echo "WordPress installed.\n";
} else {
	echo "WordPress database already installed.\n";
}

switch_theme( 'almazaya' );

// Remove the default posts/pages so the preview only shows the demo set.
foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ), array( 'privacy-policy', 'page' ) ) as $default ) {
	$default_post = get_page_by_path( $default[0], OBJECT, $default[1] );
	if ( $default_post ) {
		wp_delete_post( $default_post->ID, true );
	}
}

$theme_functions = WP_CONTENT_DIR . '/themes/almazaya/functions.php';
if ( ! function_exists( 'almazaya_run_import' ) && is_readable( $theme_functions ) ) {
	require_once $theme_functions;
}

if ( ! function_exists( 'almazaya_run_import' ) ) {
	fwrite( STDERR, "Could not load the Al Mazaya theme functions.\n" );
	exit( 1 );
}

update_option( 'blog_public', 0 );

if ( ! almazaya_find_key( 'page:id:home' ) ) {
	$report = almazaya_run_import( false, true );
	echo "Imported {$report['pages']} pages and {$report['posts']} demo posts.\n";
	if ( ! empty( $report['errors'] ) ) {
		echo 'Notes: ' . implode( ' | ', $report['errors'] ) . "\n";
	}
} else {
	echo "Demo content already imported.\n";
}

flush_rewrite_rules();

echo "Home:  " . home_url( '/' ) . "\n";
echo "Admin: " . admin_url( '/', 'admin' ) . "\n";
