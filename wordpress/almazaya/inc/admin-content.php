<?php
/**
 * Dedicated admin menus for repeatable page content.
 *
 * The page meta box remains the place for one-off text and photos. These
 * screens give each collection its own menu, so staff can add, edit, reorder
 * and remove items without hunting through a long page form.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collections exposed as their own admin screens.
 *
 * @return array
 */
function almazaya_content_screens() {
	return array(
		'home-slides'        => array(
			'label' => __( 'Slide Hero', 'almazaya' ),
			'menu'  => __( 'Slide Beranda', 'almazaya' ),
			'key'   => 'home',
			'group' => 'g1',
			'help'  => __( 'Slide pertama memakai judul utama halaman. Daftar ini mengatur slide kedua dan seterusnya.', 'almazaya' ),
		),
		'home-benefits'      => array(
			'label' => __( 'Keunggulan Hero', 'almazaya' ),
			'menu'  => __( 'Keunggulan Beranda', 'almazaya' ),
			'key'   => 'home',
			'group' => 'g2',
			'help'  => __( 'Tiga sampai empat poin singkat di bawah hero.', 'almazaya' ),
		),
		'home-pillars'       => array(
			'label' => __( 'Kartu Pilar', 'almazaya' ),
			'menu'  => __( 'Pilar Beranda', 'almazaya' ),
			'key'   => 'home',
			'group' => 'g3',
			'help'  => __( 'Kartu pilar dengan foto, nomor, dan kutipan.', 'almazaya' ),
		),
		'home-programs'      => array(
			'label' => __( 'Program', 'almazaya' ),
			'menu'  => __( 'Program Beranda', 'almazaya' ),
			'key'   => 'home',
			'group' => 'g4',
			'help'  => __( 'Tab program, panel detail, pratinjau, dan lightbox.', 'almazaya' ),
		),
		'home-overseas'      => array(
			'label' => __( 'Destinasi Overseas', 'almazaya' ),
			'menu'  => __( 'Destinasi Overseas', 'almazaya' ),
			'key'   => 'home',
			'group' => 'g5',
			'help'  => __( 'Titik peta, chip negara, dan kartu modal destinasi.', 'almazaya' ),
		),
		'home-partners'      => array(
			'label' => __( 'Mitra', 'almazaya' ),
			'menu'  => __( 'Mitra Beranda', 'almazaya' ),
			'key'   => 'home',
			'group' => 'g6',
			'help'  => __( 'Kartu mitra beserta logo dan tautan website.', 'almazaya' ),
		),
		'home-facilities'    => array(
			'label' => __( 'Fasilitas Beranda', 'almazaya' ),
			'menu'  => __( 'Fasilitas Beranda', 'almazaya' ),
			'key'   => 'home',
			'group' => 'g7',
			'help'  => __( 'Kartu fasilitas di rail beranda dan lightbox-nya.', 'almazaya' ),
		),
		'home-stats'         => array(
			'label' => __( 'Statistik', 'almazaya' ),
			'menu'  => __( 'Statistik Beranda', 'almazaya' ),
			'key'   => 'home',
			'group' => 'g8',
			'help'  => __( 'Angka statistik di bawah hero.', 'almazaya' ),
		),
		'tentang-history'    => array(
			'label' => __( 'Sejarah', 'almazaya' ),
			'menu'  => __( 'Sejarah Tentang', 'almazaya' ),
			'key'   => 'tentang',
			'group' => 'g1',
			'help'  => __( 'Baris sejarah di halaman Tentang Kami.', 'almazaya' ),
		),
		'fasilitas-explorer' => array(
			'label' => __( 'Explorer Fasilitas', 'almazaya' ),
			'menu'  => __( 'Explorer Fasilitas', 'almazaya' ),
			'key'   => 'fasilitas',
			'group' => 'g1',
			'help'  => __( 'Kartu besar fasilitas, panel detail, dan lightbox.', 'almazaya' ),
		),
		'fasilitas-chips'    => array(
			'label' => __( 'Chip Fasilitas', 'almazaya' ),
			'menu'  => __( 'Chip Fasilitas', 'almazaya' ),
			'key'   => 'fasilitas',
			'group' => 'g2',
			'help'  => __( 'Chip pendukung di bawah explorer fasilitas.', 'almazaya' ),
		),
		'ppdb-steps'         => array(
			'label' => __( 'Langkah PPDB', 'almazaya' ),
			'menu'  => __( 'Langkah PPDB', 'almazaya' ),
			'key'   => 'ppdb',
			'group' => 'g1',
			'help'  => __( 'Langkah pendaftaran pada timeline PPDB.', 'almazaya' ),
		),
		'ppdb-checklist'     => array(
			'label' => __( 'Checklist PPDB', 'almazaya' ),
			'menu'  => __( 'Checklist PPDB', 'almazaya' ),
			'key'   => 'ppdb',
			'group' => 'g2',
			'help'  => __( 'Daftar dokumen dan persyaratan PPDB.', 'almazaya' ),
		),
		'ppdb-schedule'      => array(
			'label' => __( 'Jadwal PPDB', 'almazaya' ),
			'menu'  => __( 'Jadwal PPDB', 'almazaya' ),
			'key'   => 'ppdb',
			'group' => 'g3',
			'help'  => __( 'Baris tabel jadwal PPDB.', 'almazaya' ),
		),
		'ppdb-faq'           => array(
			'label' => __( 'FAQ PPDB', 'almazaya' ),
			'menu'  => __( 'FAQ PPDB', 'almazaya' ),
			'key'   => 'ppdb',
			'group' => 'g4',
			'help'  => __( 'Pertanyaan dan jawaban yang sering ditanyakan.', 'almazaya' ),
		),
	);
}

/**
 * Human label for a page key.
 *
 * @param string $key Page key.
 * @return string
 */
function almazaya_content_page_label( $key ) {
	$labels = array(
		'home'      => __( 'Beranda', 'almazaya' ),
		'tentang'   => __( 'Tentang Kami', 'almazaya' ),
		'jenjang'   => __( 'Jenjang Pendidikan', 'almazaya' ),
		'fasilitas' => __( 'Fasilitas Sekolah', 'almazaya' ),
		'berita'    => __( 'Berita & Aktivitas', 'almazaya' ),
		'ppdb'      => __( 'PPDB', 'almazaya' ),
	);

	return isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
}

/**
 * Find the imported page for a content key and language.
 *
 * @param string $key  Content key.
 * @param string $lang Language code.
 * @return WP_Post|null
 */
function almazaya_content_page_for( $key, $lang ) {
	global $wpdb;

	// Query the meta table directly so Polylang's admin language filter can
	// never hide the other language's page from these screens.
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT p.ID
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = '_almazaya_content_key' AND k.meta_value = %s
			INNER JOIN {$wpdb->postmeta} l ON l.post_id = p.ID AND l.meta_key = '_almazaya_lang' AND l.meta_value = %s
			WHERE p.post_type = 'page'
			AND p.post_status IN ( 'publish', 'draft', 'pending', 'private', 'future' )
			ORDER BY p.ID ASC
			LIMIT 1",
			$key,
			$lang
		)
	);

	return $ids ? get_post( (int) $ids[0] ) : null;
}

/**
 * Register the Al Mazaya admin menu.
 */
function almazaya_register_content_admin() {
	$capability = 'edit_pages';

	add_menu_page(
		__( 'Konten Al Mazaya', 'almazaya' ),
		__( 'Al Mazaya', 'almazaya' ),
		$capability,
		'almazaya-content',
		'almazaya_render_content_admin',
		'dashicons-building',
		58
	);

	add_submenu_page(
		'almazaya-content',
		__( 'Ringkasan Konten', 'almazaya' ),
		__( 'Ringkasan', 'almazaya' ),
		$capability,
		'almazaya-content',
		'almazaya_render_content_admin'
	);

	foreach ( almazaya_content_screens() as $slug => $screen ) {
		add_submenu_page(
			'almazaya-content',
			$screen['label'],
			$screen['menu'],
			$capability,
			'almazaya-content-' . $slug,
			'almazaya_render_content_admin'
		);
	}

	add_submenu_page(
		'almazaya-content',
		__( 'Teks & Foto Halaman', 'almazaya' ),
		__( 'Teks & Foto Halaman', 'almazaya' ),
		$capability,
		'edit.php?post_type=page'
	);

	add_submenu_page(
		'almazaya-content',
		__( 'Berita', 'almazaya' ),
		__( 'Berita', 'almazaya' ),
		'edit_posts',
		'edit.php'
	);
}
add_action( 'admin_menu', 'almazaya_register_content_admin' );

/**
 * Render the overview or one collection screen.
 */
function almazaya_render_content_admin() {
	$page_slug = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'almazaya-content'; // phpcs:ignore WordPress.Security.NonceVerification

	if ( 'almazaya-content' === $page_slug ) {
		almazaya_render_content_overview();
		return;
	}

	$slug = substr( $page_slug, strlen( 'almazaya-content-' ) );
	$screens = almazaya_content_screens();

	if ( ! isset( $screens[ $slug ] ) ) {
		echo '<div class="wrap"><h1>' . esc_html__( 'Konten tidak ditemukan', 'almazaya' ) . '</h1></div>';
		return;
	}

	$screen = $screens[ $slug ];
	$lang   = isset( $_GET['lang'] ) && 'en' === sanitize_key( wp_unslash( $_GET['lang'] ) ) ? 'en' : 'id'; // phpcs:ignore WordPress.Security.NonceVerification
	$post   = almazaya_content_page_for( $screen['key'], $lang );
	$updated = isset( $_GET['updated'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$reset   = isset( $_GET['reset'] ); // phpcs:ignore WordPress.Security.NonceVerification

	echo '<div class="wrap almazaya-admin">';
	echo '<h1>' . esc_html( $screen['label'] ) . '</h1>';
	echo '<p class="almazaya-admin__intro">' . esc_html( $screen['help'] ) . '</p>';

	$base = admin_url( 'admin.php?page=' . $page_slug );
	echo '<nav class="nav-tab-wrapper almazaya-admin__tabs">';
	foreach ( array( 'id' => __( 'Indonesia', 'almazaya' ), 'en' => __( 'English', 'almazaya' ) ) as $code => $label ) {
		$class = $code === $lang ? ' nav-tab-active' : '';
		echo '<a class="nav-tab' . esc_attr( $class ) . '" href="' . esc_url( add_query_arg( 'lang', $code, $base ) ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</nav>';

	if ( $updated ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Konten tersimpan.', 'almazaya' ) . '</p></div>';
	}

	if ( $reset ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Konten dikembalikan ke versi asli.', 'almazaya' ) . '</p></div>';
	}

	if ( ! $post ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Halaman untuk konten ini belum diimpor. Jalankan Appearance → Al Mazaya Setup terlebih dahulu.', 'almazaya' ) . '</p></div></div>';
		return;
	}

	$manifest = almazaya_page_manifest( $screen['key'], $lang );
	$group    = null;

	foreach ( isset( $manifest['groups'] ) ? $manifest['groups'] : array() as $candidate ) {
		if ( isset( $candidate['id'] ) && $screen['group'] === $candidate['id'] ) {
			$group = $candidate;
			break;
		}
	}

	if ( ! $group ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Data koleksi tidak ditemukan. Jalankan ulang generator tema.', 'almazaya' ) . '</p></div></div>';
		return;
	}

	$saved = get_post_meta( $post->ID, '_almazaya_fields', true );

	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$edit_url = get_edit_post_link( $post->ID, 'url' );

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="almazaya-admin__form">';
	echo '<input type="hidden" name="action" value="almazaya_save_group">';
	echo '<input type="hidden" name="screen" value="' . esc_attr( $slug ) . '">';
	echo '<input type="hidden" name="lang" value="' . esc_attr( $lang ) . '">';
	echo '<input type="hidden" name="page_id" value="' . esc_attr( (string) $post->ID ) . '">';
	wp_nonce_field( 'almazaya_save_group_' . $post->ID . '_' . $group['id'], 'almazaya_group_nonce' );

	echo '<div class="almazaya-fields" data-theme-uri="' . esc_url( get_theme_file_uri( 'assets/img/' ) ) . '">';
	almazaya_render_group_box( $post, $group, $saved );
	echo '</div>';

	echo '<p class="submit">';
	echo '<button type="submit" class="button button-primary">' . esc_html__( 'Simpan perubahan', 'almazaya' ) . '</button> ';
	echo '<a class="button" href="' . esc_url( get_permalink( $post ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Lihat halaman', 'almazaya' ) . '</a>';

	if ( $edit_url ) {
		echo ' <a class="button-link" href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit teks & foto halaman', 'almazaya' ) . '</a>';
	}

	echo '</p>';
	echo '</form>';
	echo '</div>';
}

/**
 * Overview of every collection and its language links.
 */
function almazaya_render_content_overview() {
	$screens = almazaya_content_screens();

	echo '<div class="wrap almazaya-admin">';
	echo '<h1>' . esc_html__( 'Konten Al Mazaya', 'almazaya' ) . '</h1>';
	echo '<p class="almazaya-admin__intro">' . esc_html__( 'Setiap koleksi punya menu sendiri. Pilih konten, lalu tambah, ubah, duplikat, urutkan, atau hapus item. Teks dan foto satu-off tetap ada di halaman masing-masing.', 'almazaya' ) . '</p>';
	echo '<table class="widefat striped almazaya-admin__table"><thead><tr>';
	echo '<th>' . esc_html__( 'Konten', 'almazaya' ) . '</th>';
	echo '<th>' . esc_html__( 'Halaman', 'almazaya' ) . '</th>';
	echo '<th>' . esc_html__( 'Jumlah item', 'almazaya' ) . '</th>';
	echo '<th>' . esc_html__( 'Buka', 'almazaya' ) . '</th>';
	echo '</tr></thead><tbody>';

	foreach ( $screens as $slug => $screen ) {
		$manifest = almazaya_page_manifest( $screen['key'], 'id' );
		$count    = 0;

		foreach ( isset( $manifest['groups'] ) ? $manifest['groups'] : array() as $group ) {
			if ( isset( $group['id'] ) && $screen['group'] === $group['id'] ) {
				$count = isset( $group['items'] ) ? count( $group['items'] ) : 0;
				break;
			}
		}

		$url = admin_url( 'admin.php?page=almazaya-content-' . $slug );

		echo '<tr>';
		echo '<td><strong>' . esc_html( $screen['label'] ) . '</strong></td>';
		echo '<td>' . esc_html( almazaya_content_page_label( $screen['key'] ) ) . '</td>';
		echo '<td>' . esc_html( (string) $count ) . '</td>';
		echo '<td><a class="button button-small" href="' . esc_url( $url ) . '">' . esc_html__( 'Kelola', 'almazaya' ) . '</a> ';
		echo '<a class="button button-small" href="' . esc_url( add_query_arg( 'lang', 'en', $url ) ) . '">EN</a></td>';
		echo '</tr>';
	}

	echo '</tbody></table>';
	echo '</div>';
}

/**
 * Save one collection from its dedicated screen.
 */
function almazaya_handle_save_content_group() {
	$slug = isset( $_POST['screen'] ) ? sanitize_key( wp_unslash( $_POST['screen'] ) ) : '';
	$screens = almazaya_content_screens();

	if ( ! isset( $screens[ $slug ] ) ) {
		wp_die( esc_html__( 'Konten tidak dikenal.', 'almazaya' ), 400 );
	}

	$screen  = $screens[ $slug ];
	$page_id = isset( $_POST['page_id'] ) ? (int) $_POST['page_id'] : 0;
	$lang    = isset( $_POST['lang'] ) && 'en' === sanitize_key( wp_unslash( $_POST['lang'] ) ) ? 'en' : 'id';
	$post    = get_post( $page_id );

	if ( ! $post || 'page' !== $post->post_type ) {
		wp_die( esc_html__( 'Halaman tidak ditemukan.', 'almazaya' ), 404 );
	}

	if ( ! current_user_can( 'edit_post', $page_id ) ) {
		wp_die( esc_html__( 'Anda tidak punya izin mengedit halaman ini.', 'almazaya' ), 403 );
	}

	check_admin_referer( 'almazaya_save_group_' . $page_id . '_' . $screen['group'], 'almazaya_group_nonce' );

	if ( (string) get_post_meta( $page_id, '_almazaya_content_key', true ) !== $screen['key']
		|| (string) get_post_meta( $page_id, '_almazaya_lang', true ) !== $lang ) {
		wp_die( esc_html__( 'Halaman ini bukan konten yang dimaksud.', 'almazaya' ), 400 );
	}

	$manifest = almazaya_page_manifest( $screen['key'], $lang );
	$group    = null;

	foreach ( isset( $manifest['groups'] ) ? $manifest['groups'] : array() as $candidate ) {
		if ( isset( $candidate['id'] ) && $screen['group'] === $candidate['id'] ) {
			$group = $candidate;
			break;
		}
	}

	if ( ! $group ) {
		wp_die( esc_html__( 'Data koleksi tidak ditemukan.', 'almazaya' ), 500 );
	}

	$gid       = $group['id'];
	$raw_items = isset( $_POST['almazaya_group'][ $gid ] ) && is_array( $_POST['almazaya_group'][ $gid ] )
		? wp_unslash( $_POST['almazaya_group'][ $gid ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		: array();
	$reset     = ! empty( $_POST['almazaya_group_reset'][ $gid ] );

	almazaya_update_group( $page_id, $group, $raw_items, $reset );

	$notice  = $reset ? 'reset' : 'updated';
	$redirect = add_query_arg(
		array(
			'page' => 'almazaya-content-' . $slug,
			'lang' => $lang,
			$notice => '1',
		),
		admin_url( 'admin.php' )
	);

	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_almazaya_save_group', 'almazaya_handle_save_content_group' );
