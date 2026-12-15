<?php
/**
 * Theme supports, assets and global WordPress tweaks.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( array( 'assets/css/style.css', 'assets/css/wp.css' ) );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support(
			'html5',
			array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
		);

		register_nav_menus(
			array(
				'primary'    => __( 'Primary menu (Indonesian)', 'almazaya' ),
				'primary-en' => __( 'Primary menu (English)', 'almazaya' ),
			)
		);

		load_theme_textdomain( 'almazaya', get_template_directory() . '/languages' );
	}
);

/**
 * Pattern category used by the bundled patterns.
 */
add_action(
	'init',
	function () {
		if ( function_exists( 'register_block_pattern_category' ) ) {
			register_block_pattern_category(
				'almazaya-sections',
				array( 'label' => __( 'Al Mazaya sections', 'almazaya' ) )
			);
		}
	}
);

/**
 * Keep the approved copy typographically unchanged.
 *
 * WordPress runs wptexturize() over the whole block template, which turns the
 * straight quotes used by the static design into curly ones. Skip it for pages
 * imported by this theme so the rendered text matches the approved copy.
 */
add_action(
	'wp',
	function () {
		if ( ! is_singular() ) {
			return;
		}

		if ( get_post_meta( get_queried_object_id(), '_almazaya_content_key', true ) ) {
			add_filter( 'run_wptexturize', '__return_false' );
			// The approved section markup already carries its own paragraphs.
			remove_filter( 'the_content', 'wpautop', 10 );
			remove_filter( 'the_content', 'shortcode_unautop', 10 );
		}
	}
);

/**
 * The design already ships its own localized "Lewati ke konten" link.
 * Remove WordPress's extra English skip link so it does not appear twice.
 */
add_action(
	'init',
	function () {
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
		remove_action( 'wp_footer', 'the_block_template_skip_link' );
	}
);

/**
 * Front-end assets: one stylesheet, one script, Google Fonts.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = get_stylesheet_directory();
		$uri = get_stylesheet_directory_uri();

		wp_enqueue_style(
			'almazaya-fonts',
			'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap',
			array(),
			null
		);

		wp_enqueue_style(
			'almazaya-style',
			$uri . '/assets/css/style.css',
			array( 'almazaya-fonts' ),
			(string) filemtime( $dir . '/assets/css/style.css' )
		);

		wp_enqueue_style(
			'almazaya-wp',
			$uri . '/assets/css/wp.css',
			array( 'almazaya-style' ),
			(string) filemtime( $dir . '/assets/css/wp.css' )
		);

		wp_enqueue_script(
			'almazaya-main',
			$uri . '/assets/js/main.js',
			array(),
			(string) filemtime( $dir . '/assets/js/main.js' ),
			true
		);
	}
);

/**
 * Preconnect to the font CDN.
 */
add_filter(
	'wp_resource_hints',
	function ( $urls, $relation ) {
		if ( 'preconnect' === $relation ) {
			$urls[] = 'https://fonts.googleapis.com';
			$urls[] = array(
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			);
		}
		return $urls;
	},
	10,
	2
);

/**
 * Favicon from the theme until a Site Icon is configured in the customizer.
 */
add_action(
	'wp_head',
	function () {
		if ( has_site_icon() ) {
			return;
		}
		printf(
			'<link rel="icon" type="image/svg+xml" href="%s">' . "\n",
			esc_url( get_theme_file_uri( 'assets/img/favicon.svg' ) )
		);
	},
	4
);

/**
 * The static design scopes all home-page rules under body.home.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'lang-' . almazaya_lang();

		if ( is_front_page() || almazaya_is_en_home() ) {
			$classes[] = 'home';
		}

		return $classes;
	}
);

/**
 * Serve lang="id" / lang="en" instead of a locale such as en_US.
 */
add_filter(
	'language_attributes',
	function () {
		return 'lang="' . ( 'en' === almazaya_lang() ? 'en' : 'id' ) . '"';
	}
);

/**
 * Drop the WordPress emoji payload; the design does not use it.
 */
add_action(
	'init',
	function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
	}
);
