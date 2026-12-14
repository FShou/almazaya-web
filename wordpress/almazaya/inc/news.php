<?php
/**
 * News index and single-post rendering.
 *
 * Cards are real WordPress posts. The six seeded stories keep their original
 * anchors (#prestasi-olimpiade, …) so links from the old static pages resolve.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Labels used by the news UI.
 *
 * @param string $lang id|en.
 * @return array
 */
function almazaya_news_labels( $lang = 'id' ) {
	if ( 'en' === $lang ) {
		return array(
			'all'         => 'All',
			'prestasi'    => 'Achievements',
			'kegiatan'    => 'Events',
			'pengumuman'  => 'Announcements',
			'read_more'   => 'Read more',
			'empty'       => 'No stories published yet.',
			'back'        => 'Back to news',
			'breadcrumb'  => 'News & Activities',
			'home'        => 'Home',
			'photo'       => 'Photo',
		);
	}

	return array(
		'all'        => 'Semua',
		'prestasi'   => 'Prestasi',
		'kegiatan'   => 'Kegiatan',
		'pengumuman' => 'Pengumuman',
		'read_more'  => 'Baca selengkapnya',
		'empty'      => 'Belum ada berita yang diterbitkan.',
		'back'       => 'Kembali ke berita',
		'breadcrumb' => 'Berita & Aktivitas',
		'home'       => 'Beranda',
		'photo'      => 'Foto',
	);
}

/**
 * Human date in the static site's format.
 *
 * @param string $mysql_date Post date.
 * @param string $lang id|en.
 * @return string
 */
function almazaya_post_date( $mysql_date, $lang = 'id' ) {
	$date = date_create( $mysql_date );
	if ( ! $date ) {
		return '';
	}

	$id_months = array( 1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des' );
	$en_months = array( 1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' );

	$day   = (int) $date->format( 'j' );
	$month = (int) $date->format( 'n' );
	$year  = $date->format( 'Y' );

	if ( 'en' === $lang ) {
		return $en_months[ $month ] . ' ' . $day . ', ' . $year;
	}

	return $day . ' ' . $id_months[ $month ] . ' ' . $year;
}

/**
 * Category label translated for the current language.
 *
 * @param WP_Term|null $term Category.
 * @param string       $lang id|en.
 * @return string
 */
function almazaya_category_label( $term, $lang = 'id' ) {
	if ( ! $term ) {
		return '';
	}

	if ( 'en' === $lang ) {
		$map = array(
			'prestasi'   => 'Achievement',
			'kegiatan'   => 'Event',
			'pengumuman' => 'Announcement',
		);
		return isset( $map[ $term->slug ] ) ? $map[ $term->slug ] : $term->name;
	}

	return $term->name;
}

/**
 * One post card, matching the v127 news markup.
 *
 * @param WP_Post $post    Post.
 * @param string  $variant lead|brief|grid.
 * @param string  $lang    id|en.
 * @param int     $index   Position, used for reveal delay classes.
 * @return string
 */
function almazaya_post_card( $post, $variant = 'grid', $lang = 'id', $index = 0 ) {
	$labels   = almazaya_news_labels( $lang );
	$cats     = get_the_category( $post->ID );
	$cat      = $cats ? $cats[0] : null;
	$cat_name = almazaya_category_label( $cat, $lang );
	$gold     = ( $cat && 'prestasi' === $cat->slug ) ? ' gold' : '';
	$date     = almazaya_post_date( $post->post_date, $lang );
	$link     = get_permalink( $post );
	$anchor   = get_post_meta( $post->ID, '_almazaya_anchor', true );
	$thumb    = get_post_meta( $post->ID, '_almazaya_thumb', true );
	$alt      = get_post_meta( $post->ID, '_almazaya_image_alt', true );
	$img_url  = '';

	if ( $thumb ) {
		$img_url = almazaya_theme_image( $thumb );
	} elseif ( has_post_thumbnail( $post ) ) {
		$img_url = get_the_post_thumbnail_url( $post, 'large' );
	}

	if ( ! $alt ) {
		$alt = $post->post_title;
	}

	$excerpt = $post->post_excerpt ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 28, '…' );

	$classes = array( 'post-card' );
	$delay   = '';

	if ( 'lead' === $variant ) {
		$classes[] = 'news-lead';
		$classes[] = 'reveal';
	} elseif ( 'brief' === $variant ) {
		$classes[] = 'news-brief';
		$classes[] = 'reveal';
		$delay     = ( $index % 2 ) ? 'd2' : 'd1';
	} else {
		$classes[] = 'reveal';
		$delay     = ( 1 === $index % 3 ) ? 'd1' : ( ( 2 === $index % 3 ) ? 'd2' : '' );
	}

	if ( $delay ) {
		$classes[] = $delay;
	}

	$media_class = $img_url ? 'has-photo post-thumb img-slot' : 'post-thumb img-slot warm';
	if ( 'brief' === $variant && $img_url ) {
		$media_class = 'has-photo post-thumb img-slot';
	}

	$markup  = '<article class="' . esc_attr( implode( ' ', $classes ) ) . '"' . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . '>';
	$markup .= '<div class="' . esc_attr( $media_class ) . '">';
	if ( $img_url ) {
		$markup .= '<img class="slot-photo" src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $alt ) . '">';
	}
	$markup .= esc_html( $labels['photo'] ) . '</div>';
	$markup .= '<div class="post-body">';
	$markup .= '<div class="post-meta">';
	if ( $cat_name ) {
		$markup .= '<span class="chip' . esc_attr( $gold ) . '">' . esc_html( $cat_name ) . '</span>';
	}
	$markup .= ' ' . esc_html( $date ) . '</div>';
	$markup .= '<h3><a href="' . esc_url( $link ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>';
	$markup .= '<p>' . esc_html( $excerpt ) . '</p>';
	$markup .= '<a class="more-link" href="' . esc_url( $link ) . '">' . esc_html( $labels['read_more'] ) . ' →</a>';
	$markup .= '</div></article>';

	return $markup;
}

/**
 * Render the news index block (filters + lead/briefs/grid + pagination).
 *
 * @return string
 */
function almazaya_render_news_index() {
	$lang   = almazaya_lang();
	$labels = almazaya_news_labels( $lang );
	$base   = almazaya_url( 'berita', $lang );

	$cat  = isset( $_GET['kategori'] ) ? sanitize_key( wp_unslash( $_GET['kategori'] ) ) : '';
	$cat  = in_array( $cat, array( 'prestasi', 'kegiatan', 'pengumuman' ), true ) ? $cat : '';
	$page = isset( $_GET['hal'] ) ? max( 1, absint( $_GET['hal'] ) ) : 1;

	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 6,
		'paged'               => $page,
		'ignore_sticky_posts' => true,
		'orderby'             => 'date',
		'order'               => 'DESC',
	);

	if ( $cat ) {
		$args['category_name'] = $cat;
	}

	// Polylang filters WP_Query by the current language on its own. Only add
	// our own meta filter when no multilingual plugin is managing the site.
	$has_polylang = function_exists( 'pll_current_language' );

	if ( $has_polylang ) {
		// Nothing to add.
	} elseif ( 'en' === $lang ) {
		$args['meta_key']   = '_almazaya_lang';
		$args['meta_value'] = 'en';
	} else {
		$args['meta_query'] = array(
			'relation' => 'OR',
			array(
				'key'     => '_almazaya_lang',
				'value'   => 'en',
				'compare' => '!=',
			),
			array(
				'key'     => '_almazaya_lang',
				'compare' => 'NOT EXISTS',
			),
		);
	}

	$query = new WP_Query( $args );
	$posts = $query->posts;

	$chips = array(
		''           => $labels['all'],
		'prestasi'   => $labels['prestasi'],
		'kegiatan'   => $labels['kegiatan'],
		'pengumuman' => $labels['pengumuman'],
	);

	$html  = '<div class="filter-row reveal">';
	foreach ( $chips as $slug => $label ) {
		$href = $slug ? add_query_arg( 'kategori', $slug, $base ) : $base;
		$html .= '<a class="filter-chip' . ( $cat === $slug ? ' active' : '' ) . '" href="' . esc_url( $href ) . '">' . esc_html( $label ) . '</a>';
	}
	$html .= '</div>';

	if ( ! $posts ) {
		$html .= '<p class="news-empty">' . esc_html( $labels['empty'] ) . '</p>';
		wp_reset_postdata();
		return $html;
	}

	$lead   = $posts[0];
	$briefs = array_slice( $posts, 1, 2 );
	$grid   = array_slice( $posts, 3, 3 );

	$html .= '<div class="news-index">';
	$html .= almazaya_post_card( $lead, 'lead', $lang, 0 );

	if ( $briefs ) {
		$html .= '<div class="news-side">';
		foreach ( $briefs as $i => $brief ) {
			$html .= almazaya_post_card( $brief, 'brief', $lang, $i );
		}
		$html .= '</div>';
	}

	if ( $grid ) {
		$html .= '<div class="news-grid">';
		foreach ( $grid as $i => $card ) {
			$html .= almazaya_post_card( $card, 'grid', $lang, $i );
		}
		$html .= '</div>';
	}

	$html .= '</div>';

	if ( $query->max_num_pages > 1 ) {
		$html .= '<nav class="pagination reveal" aria-label="' . esc_attr( 'en' === $lang ? 'Page navigation' : 'Navigasi halaman' ) . '">';
		for ( $i = 1; $i <= (int) $query->max_num_pages; $i++ ) {
			$href = $i > 1 ? add_query_arg( 'hal', $i, $cat ? add_query_arg( 'kategori', $cat, $base ) : $base ) : ( $cat ? add_query_arg( 'kategori', $cat, $base ) : $base );
			$html .= '<a class="page-btn' . ( $page === $i ? ' current' : '' ) . '" href="' . esc_url( $href ) . '"' . ( $page === $i ? ' aria-current="page"' : '' ) . '>' . (int) $i . '</a>';
		}
		$html .= '</nav>';
	}

	wp_reset_postdata();

	return $html;
}

/**
 * Render a single news article in the approved design language.
 *
 * @return string
 */
function almazaya_render_single_post() {
	$post = get_queried_object();

	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	$lang   = almazaya_lang();
	$labels = almazaya_news_labels( $lang );
	$cats   = get_the_category( $post->ID );
	$cat    = $cats ? $cats[0] : null;
	$date   = almazaya_post_date( $post->post_date, $lang );
	$news   = almazaya_url( 'berita', $lang );
	$home   = almazaya_url( '', $lang );
	$thumb  = get_post_meta( $post->ID, '_almazaya_thumb', true );

	if ( ! $thumb && has_post_thumbnail( $post ) ) {
		$thumb = get_the_post_thumbnail_url( $post, 'full' );
	} elseif ( $thumb ) {
		$thumb = almazaya_theme_image( $thumb );
	}

	$html  = '<article class="single-post">';
	$html .= '<section class="page-hero"><div class="container">';
	$html .= '<p class="breadcrumb"><a href="' . esc_url( $home ) . '">' . $labels['home'] . '</a> / <a href="' . esc_url( $news ) . '">' . $labels['breadcrumb'] . '</a></p>';
	$html .= '<h1>' . esc_html( get_the_title( $post ) ) . '</h1>';
	$html .= '<p class="single-meta">';
	if ( $cat ) {
		$html .= '<span class="chip' . ( 'prestasi' === $cat->slug ? ' gold' : '' ) . '">' . esc_html( almazaya_category_label( $cat, $lang ) ) . '</span>';
	}
	$html .= '<span>' . esc_html( $date ) . '</span></p>';
	$html .= '</div></section>';

	$html .= '<section class="section"><div class="container single-wrap">';
	if ( $thumb ) {
		$html .= '<div class="single-hero-img img-slot has-photo"><img class="slot-photo" src="' . esc_url( $thumb ) . '" alt="' . esc_attr( get_the_title( $post ) ) . '"></div>';
	}
	$html .= '<div class="single-body">' . apply_filters( 'the_content', $post->post_content ) . '</div>';
	$html .= '<p class="single-back"><a class="btn btn-outline" href="' . esc_url( $news ) . '">← ' . esc_html( $labels['back'] ) . '</a></p>';
	$html .= '</div></section>';
	$html .= '</article>';

	return $html;
}
