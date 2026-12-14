<?php
/**
 * Titles, descriptions, hreflang and archive redirects.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta description for the current request.
 *
 * @return string
 */
function almazaya_meta_description() {
	if ( is_singular() ) {
		$desc = get_post_meta( get_queried_object_id(), '_almazaya_description', true );
		if ( $desc ) {
			return $desc;
		}
		if ( is_singular( 'post' ) ) {
			$post = get_queried_object();
			$text = $post->post_excerpt ? $post->post_excerpt : $post->post_content;
			return wp_trim_words( wp_strip_all_tags( $text ), 30, '…' );
		}
	}

	return get_bloginfo( 'description', 'display' );
}

/**
 * Keep the approved <title> strings from the static pages.
 */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( is_singular() ) {
			$custom = get_post_meta( get_queried_object_id(), '_almazaya_title', true );
			if ( $custom ) {
				return $custom;
			}
		}

		if ( is_singular( 'post' ) ) {
			return get_the_title() . ' — Al Mazaya Islamic School';
		}

		return $title;
	}
);

/**
 * Meta description, Open Graph and hreflang.
 */
add_action(
	'wp_head',
	function () {
		$desc = almazaya_meta_description();

		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}

		$title = wp_get_document_title();
		$url   = almazaya_canonical_url();
		$image = almazaya_social_image();

		printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		if ( $desc ) {
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		printf( '<meta property="og:type" content="%s">' . "\n", is_singular( 'post' ) ? 'article' : 'website' );
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		printf( '<meta property="og:locale" content="%s">' . "\n", 'en' === almazaya_lang() ? 'en_US' : 'id_ID' );

		$pairs = almazaya_hreflang_pairs();
		if ( $pairs ) {
			printf( '<link rel="alternate" hreflang="id" href="%s">' . "\n", esc_url( $pairs['id'] ) );
			printf( '<link rel="alternate" hreflang="en" href="%s">' . "\n", esc_url( $pairs['en'] ) );
			printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( $pairs['id'] ) );
		}
	},
	2
);

/**
 * Canonical URL for the current request.
 *
 * @return string
 */
function almazaya_canonical_url() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}

	if ( is_singular() ) {
		return get_permalink();
	}

	return home_url( add_query_arg( array(), $GLOBALS['wp']->request ) );
}

/**
 * Social sharing image: featured/meta image or the school logo.
 *
 * @return string
 */
function almazaya_social_image() {
	if ( is_singular() ) {
		$id    = get_queried_object_id();
		$thumb = get_post_meta( $id, '_almazaya_thumb', true );

		if ( $thumb ) {
			return almazaya_theme_image( $thumb );
		}

		if ( has_post_thumbnail( $id ) ) {
			return get_the_post_thumbnail_url( $id, 'large' );
		}
	}

	return get_theme_file_uri( 'assets/img/logo.jpeg' );
}

/**
 * ID/EN URL pair for the current page.
 *
 * @return array|false
 */
function almazaya_hreflang_pairs() {
	$key = almazaya_current_key();

	if ( ! in_array( $key, array( 'home', 'tentang', 'jenjang', 'fasilitas', 'berita', 'ppdb' ), true ) ) {
		return false;
	}

	$slug = ( 'home' === $key ) ? '' : $key;

	return array(
		'id' => almazaya_url( $slug, 'id' ),
		'en' => almazaya_url( $slug, 'en' ),
	);
}

/**
 * Old static URLs (/tentang.html, /en/berita.html, …) redirect to the new
 * clean permalinks so existing links and search results keep working.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || is_preview() || is_feed() || is_robots() ) {
			return;
		}

		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';

		if ( ! preg_match( '~\.html$~i', $path ) ) {
			return;
		}

		$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home_path = trailingslashit( $home_path );

		if ( '' !== $home_path && '/' !== $home_path && 0 === strpos( $path, $home_path ) ) {
			$rel = substr( $path, strlen( $home_path ) );
		} else {
			$rel = ltrim( $path, '/' );
		}

		$lang = 'id';
		if ( 0 === strpos( $rel, 'en/' ) ) {
			$lang = 'en';
			$rel  = substr( $rel, 3 );
		}

		$slug  = strtolower( basename( $rel, '.html' ) );
		$hash  = '';
		$extra = array();

		if ( '' === $slug || 'index' === $slug ) {
			$slug = '';
		} elseif ( 'akademik' === $slug ) {
			$slug = 'jenjang';
		} elseif ( 'galeri' === $slug ) {
			$slug  = 'berita';
			$hash  = '#aktivitas';
		} elseif ( 'style-guide' === $slug ) {
			return;
		} elseif ( ! in_array( $slug, array( 'tentang', 'jenjang', 'fasilitas', 'berita', 'ppdb' ), true ) ) {
			return;
		}

		$target = almazaya_url( $slug, $lang ) . $hash;

		if ( ! empty( $_GET ) ) {
			$target = add_query_arg( wp_unslash( $_GET ), $target );
		}

		wp_safe_redirect( $target, 301 );
		exit;
	},
	1
);

/**
 * Category/tag/date archives fold back into the news page.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || is_feed() || is_robots() || is_preview() ) {
			return;
		}

		if ( is_category() || is_tag() || is_date() || is_author() ) {
			$args = array();

			if ( is_category() ) {
				$term = get_queried_object();
				if ( $term instanceof WP_Term && in_array( $term->slug, array( 'prestasi', 'kegiatan', 'pengumuman' ), true ) ) {
					$args['kategori'] = $term->slug;
				}
			}

			$target = almazaya_url( 'berita', 'en' === almazaya_lang() ? 'en' : 'id' );
			wp_safe_redirect( add_query_arg( $args, $target ), 301 );
			exit;
		}
	}
);
