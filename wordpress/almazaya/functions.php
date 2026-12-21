<?php
/**
 * Al Mazaya Islamic School — block theme bootstrap.
 *
 * The approved static design is the source of truth: assets/css/style.css is
 * shipped unchanged and the original section markup is imported as HTML blocks.
 * This file only adds the WordPress integration layer around it.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ALMAZAYA_VERSION', '1.0.0' );

require get_theme_file_path( 'inc/setup.php' );
require get_theme_file_path( 'inc/ppdb.php' );
require get_theme_file_path( 'inc/chrome.php' );
require get_theme_file_path( 'inc/news.php' );
require get_theme_file_path( 'inc/countries.php' );
require get_theme_file_path( 'inc/pages.php' );
require get_theme_file_path( 'inc/admin-content.php' );
require get_theme_file_path( 'inc/blocks.php' );
require get_theme_file_path( 'inc/seo.php' );
require get_theme_file_path( 'inc/importer.php' );
