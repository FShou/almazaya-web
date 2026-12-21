<?php
/**
 * Shared header / footer rendering and static-link rewriting.
 *
 * The header, footer and mobile drawer markup is taken verbatim from the
 * approved static pages. Only href/src values and the active states are
 * rewritten here, so the design stays pixel-identical.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Current content language: id (default) or en. Polylang-aware when present.
 *
 * @return string
 */
function almazaya_lang() {
	static $lang = null;

	if ( null !== $lang ) {
		return $lang;
	}

	if ( function_exists( 'pll_current_language' ) ) {
		$pll = pll_current_language( 'slug' );
		if ( $pll ) {
			$lang = ( 'en' === $pll ) ? 'en' : 'id';
			return $lang;
		}
	}

	$lang = 'id';

	if ( is_page() ) {
		$page_id = get_queried_object_id();
		$seen    = array( $page_id );
		$seen    = array_merge( $seen, get_post_ancestors( $page_id ) );

		foreach ( $seen as $id ) {
			if ( 'en' === get_post_field( 'post_name', $id ) ) {
				$lang = 'en';
				break;
			}
		}
	}

	if ( is_singular( 'post' ) && 'en' === get_post_meta( get_queried_object_id(), '_almazaya_lang', true ) ) {
		$lang = 'en';
	}

	return $lang;
}

/**
 * Is the current request the English landing page (/en/)?
 *
 * @return bool
 */
function almazaya_is_en_home() {
	return is_page() && 'en' === get_post_field( 'post_name', get_queried_object_id() );
}

/**
 * Build a front-end URL for one of the six pages.
 *
 * @param string $slug Page slug; '' or 'home' for the landing page.
 * @param string $lang id|en.
 * @return string
 */
function almazaya_url( $slug = '', $lang = 'id' ) {
	$slug = trim( (string) $slug, '/' );

	if ( '' === $slug || 'home' === $slug || 'index' === $slug ) {
		return 'en' === $lang ? home_url( '/en/' ) : home_url( '/' );
	}

	return 'en' === $lang
		? home_url( '/en/' . $slug . '/' )
		: home_url( '/' . $slug . '/' );
}

/**
 * Theme asset URL from a theme-relative path such as assets/img/x.jpg.
 *
 * @param string $path Relative path.
 * @return string
 */
function almazaya_theme_image( $path ) {
	$path = ltrim( (string) $path, '/' );
	return get_theme_file_uri( $path );
}

/**
 * Rewrite static-site links and asset paths for WordPress.
 *
 * Handles: index.html, tentang.html#sejarah, en/berita.html, ../index.html,
 * assets/img/* and ../assets/img/*. External links are untouched.
 *
 * @param string $html Markup.
 * @param string $lang Language of the containing page.
 * @return string
 */
function almazaya_rewrite_urls( $html, $lang = 'id' ) {
	if ( '' === trim( (string) $html ) ) {
		return '';
	}

	return preg_replace_callback(
		'~\b(href|src)="([^"]*)"~i',
		function ( $m ) use ( $lang ) {
			$attr = strtolower( $m[1] );
			$url  = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );

			if ( '' === $url || '#' === $url[0] ) {
				return $m[0];
			}

			if ( preg_match( '~^(https?:|mailto:|tel:|data:|//)~i', $url ) ) {
				return $m[0];
			}

			if ( preg_match( '~^(?:\.\./)*assets/img/(.+)$~i', $url, $img ) ) {
				return $attr . '="' . esc_url( get_theme_file_uri( 'assets/img/' . $img[1] ) ) . '"';
			}

			if ( preg_match( '~^(?:\.\./)*(en/)?([a-z0-9_-]+)\.html(#[^"]*)?$~i', $url, $page ) ) {
				$is_en  = ( '' !== $page[1] ) || ( 'en' === $lang );
				$slug   = strtolower( $page[2] );
				$anchor = isset( $page[3] ) ? $page[3] : '';
				$target = almazaya_url( 'index' === $slug ? '' : $slug, $is_en ? 'en' : 'id' );

				return $attr . '="' . esc_url( $target ) . $anchor . '"';
			}

			return $m[0];
		},
		$html
	);
}

/**
 * Point both language toggle instances at the current page's counterpart.
 *
 * @param string $html Markup.
 * @param string $lang Current language.
 * @param string $key  Current page key (home, tentang, …).
 * @return string
 */
function almazaya_fix_lang_toggle( $html, $lang, $key ) {
	$id_url = almazaya_url( 'home' === $key ? '' : $key, 'id' );
	$en_url = almazaya_url( 'home' === $key ? '' : $key, 'en' );

	$toggle = sprintf(
		'<a class="%1$s" href="%2$s" title="Bahasa Indonesia">ID</a><a class="%3$s" href="%4$s" title="English">EN</a>',
		'id' === $lang ? 'active' : '',
		esc_url( $id_url ),
		'en' === $lang ? 'active' : '',
		esc_url( $en_url )
	);

	return preg_replace_callback(
		'~(<span class="lang-toggle[^"]*"[^>]*>).*?(</span>)~s',
		function ( $m ) use ( $toggle ) {
			return $m[1] . $toggle . $m[2];
		},
		$html
	);
}

/**
 * Add class="active" to the current page's main/mobile nav item.
 *
 * @param string $html Markup.
 * @return string
 */
function almazaya_mark_active( $html ) {
	$url = almazaya_current_url();

	if ( '' === $url ) {
		return $html;
	}

	return preg_replace_callback(
		'~<nav class="(?:main-nav|mobile-links)".*?</nav>~s',
		function ( $m ) use ( $url ) {
			$nav = str_replace( ' aria-current="page"', '', $m[0] );
			$nav = str_replace( ' class="active"', '', $nav );
			$nav = preg_replace(
				'~<a href="' . preg_quote( $url, '~' ) . '"~',
				'<a href="' . esc_url( $url ) . '" class="active" aria-current="page"',
				$nav,
				1
			);
			return $nav;
		},
		$html
	);
}

/**
 * Canonical URL used for active navigation.
 *
 * @return string
 */
function almazaya_current_url() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}

	if ( is_singular( 'post' ) ) {
		return almazaya_url( 'berita', almazaya_lang() );
	}

	if ( is_page() ) {
		return get_permalink();
	}

	if ( is_archive() || is_search() ) {
		return almazaya_url( 'berita', almazaya_lang() );
	}

	return '';
}

/**
 * Current page key for the six-page IA.
 *
 * @return string home|tentang|jenjang|fasilitas|berita|ppdb
 */
function almazaya_current_key() {
	if ( is_front_page() ) {
		return 'home';
	}

	if ( is_page() ) {
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		return 'en' === $slug ? 'home' : $slug;
	}

	if ( is_singular( 'post' ) || is_archive() || is_search() ) {
		return 'berita';
	}

	return 'home';
}

/**
 * Read one extracted chrome fragment.
 *
 * @param string $lang id|en.
 * @param string $part top|footer|mobile.
 * @return string
 */
function almazaya_chrome( $lang, $part ) {
	static $cache = array();

	$lang = ( 'en' === $lang ) ? 'en' : 'id';
	$part = in_array( $part, array( 'top', 'footer', 'mobile' ), true ) ? $part : 'top';
	$key  = $lang . ':' . $part . ':' . md5( almazaya_ppdb_form_url() );

	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$file = get_theme_file_path( 'inc/chrome/' . $lang . '-' . $part . '.html' );
	$html = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
	$html = almazaya_rewrite_urls( $html, $lang );
	$html = almazaya_ppdb_replace_url( $html );
	$html = almazaya_fix_lang_toggle( $html, $lang, almazaya_current_key() );
	$html = almazaya_mark_active( $html );

	$cache[ $key ] = $html;

	return $html;
}

/**
 * Render the header or footer template part.
 *
 * @param string $part header|footer.
 * @return string
 */
function almazaya_render_site_part( $part = 'header' ) {
	$lang = almazaya_lang();

	if ( 'header' === $part ) {
		$skip = ( 'en' === $lang ) ? 'Skip to content' : 'Lewati ke konten';
		return '<a class="skip-link" href="#main-content">' . esc_html( $skip ) . '</a>' . "\n"
			. almazaya_chrome( $lang, 'top' );
	}

	return almazaya_chrome( $lang, 'footer' ) . "\n" . almazaya_chrome( $lang, 'mobile' );
}
