<?php
/**
 * Dynamic blocks used by the block templates.
 *
 * They are registered server-side from block.json so the editor recognises
 * them; their markup comes from the approved static design.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render callback: header or footer chrome.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function almazaya_block_site_part( $attributes = array() ) {
	$part = isset( $attributes['part'] ) ? $attributes['part'] : 'header';
	return almazaya_render_site_part( $part );
}

/**
 * Render callback: news index.
 *
 * @return string
 */
function almazaya_block_news_index() {
	return almazaya_render_news_index();
}

/**
 * Render callback: single article.
 *
 * @return string
 */
function almazaya_block_post_single() {
	return almazaya_render_single_post();
}

/**
 * Render callback: 404 panel.
 *
 * @return string
 */
function almazaya_block_not_found() {
	$lang = almazaya_lang();
	$home = almazaya_url( '', $lang );
	$news = almazaya_url( 'berita', $lang );

	if ( 'en' === $lang ) {
		$title      = 'Page not found';
		$text       = 'The page you are looking for has moved or never existed.';
		$back       = 'Back to home';
		$home_label = 'Home';
		$news_label = 'News &amp; Activities';
	} else {
		$title      = 'Halaman tidak ditemukan';
		$text       = 'Halaman yang Anda cari sudah dipindahkan atau tidak pernah ada.';
		$back       = 'Kembali ke beranda';
		$home_label = 'Beranda';
		$news_label = 'Berita &amp; Aktivitas';
	}

	return '<section class="page-hero"><div class="container">'
		. '<p class="breadcrumb"><a href="' . esc_url( $home ) . '">' . esc_html( $home_label ) . '</a> / 404</p>'
		. '<h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $text ) . '</p>'
		. '</div></section>'
		. '<section class="section"><div class="container"><div class="hero-actions">'
		. '<a class="btn btn-primary" href="' . esc_url( $home ) . '">' . esc_html( $back ) . '</a>'
		. '<a class="btn btn-outline" href="' . esc_url( $news ) . '">' . $news_label . '</a>'
		. '</div></div></section>';
}

add_action(
	'init',
	function () {
		$blocks = array(
			'site-part'   => 'almazaya_block_site_part',
			'news-index'  => 'almazaya_block_news_index',
			'post-single' => 'almazaya_block_post_single',
			'not-found'   => 'almazaya_block_not_found',
			'page'        => 'almazaya_block_page',
		);

		foreach ( $blocks as $block => $callback ) {
			$path = get_theme_file_path( 'blocks/' . $block );
			if ( ! is_dir( $path ) ) {
				continue;
			}

			// Explicit callback keeps rendering working on WP < 6.1, where
			// block.json "render" files were not available yet.
			register_block_type( $path, array( 'render_callback' => $callback ) );
		}
	}
);
