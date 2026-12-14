<?php
/**
 * One-click demo content importer.
 *
 * Appearance → Al Mazaya Setup creates/updates:
 *   • six Indonesian pages and six English pages (Indonesian is the front page)
 *   • six real news posts per language, with featured images and old anchors
 *   • Berita/Kegiatan categories and both navigation menus
 *
 * Existing content is never overwritten unless "overwrite" is ticked.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load the generated page manifest.
 *
 * @return array
 */
function almazaya_manifest() {
	static $manifest = null;

	if ( null !== $manifest ) {
		return $manifest;
	}

	$file     = get_theme_file_path( 'inc/content/manifest.json' );
	$manifest = array();

	if ( is_readable( $file ) ) {
		$data = json_decode( (string) file_get_contents( $file ), true );
		if ( is_array( $data ) ) {
			$manifest = $data;
		}
	}

	return $manifest;
}

/**
 * Find an imported object by its stable key.
 *
 * @param string $key page:{lang}:{key} or post:{lang}:{anchor}.
 * @return int
 */
function almazaya_find_key( $key ) {
	$found = get_posts(
		array(
			'post_type'        => array( 'page', 'post' ),
			'post_status'      => 'any',
			'numberposts'      => 1,
			'fields'           => 'ids',
			'meta_key'         => '_almazaya_key',
			'meta_value'       => $key,
			'suppress_filters' => true,
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * Wrap each top-level section in a core/html block.
 *
 * @param string $raw Markup.
 * @return string
 */
function almazaya_wrap_sections( $raw ) {
	$raw = trim( (string) $raw );

	if ( '' === $raw ) {
		return '';
	}

	$out = array();
	$pos = 0;

	if ( preg_match_all( '~<section\b.*?</section>~s', $raw, $matches, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $matches[0] as $match ) {
			$start = $match[1];
			$text  = $match[0];
			$before = trim( substr( $raw, $pos, $start - $pos ) );

			if ( '' !== $before ) {
				$out[] = "<!-- wp:html -->\n" . $before . "\n<!-- /wp:html -->";
			}

			$out[] = "<!-- wp:html -->\n" . $text . "\n<!-- /wp:html -->";
			$pos   = $start + strlen( $text );
		}
	}

	$tail = trim( substr( $raw, $pos ) );
	if ( '' !== $tail ) {
		$out[] = "<!-- wp:html -->\n" . $tail . "\n<!-- /wp:html -->";
	}

	return implode( "\n\n", $out );
}

/**
 * Turn the extracted static markup into editable block content.
 *
 * @param string $raw  Markup.
 * @param string $lang id|en.
 * @return string
 */
function almazaya_prepare_content( $raw, $lang ) {
	$raw = almazaya_rewrite_urls( $raw, $lang );

	if ( false !== strpos( $raw, '<!-- ALMAZAYA_NEWS_INDEX -->' ) ) {
		$parts = explode( '<!-- ALMAZAYA_NEWS_INDEX -->', $raw );
		$out   = array();

		foreach ( $parts as $i => $part ) {
			$out[] = almazaya_wrap_sections( $part );
			if ( $i < count( $parts ) - 1 ) {
				$out[] = '<!-- wp:almazaya/news-index /-->';
			}
		}

		return trim( implode( "\n\n", array_filter( $out ) ) );
	}

	return almazaya_wrap_sections( $raw );
}

/**
 * Find a page by slug under a parent, without creating anything.
 *
 * Used so an existing site keeps its page URLs instead of getting -2 duplicates.
 *
 * @param string $slug   Page slug.
 * @param int    $parent Parent page ID.
 * @return int
 */
function almazaya_find_page( $slug, $parent = 0 ) {
	$found = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'any',
			'numberposts'      => 1,
			'fields'           => 'ids',
			'name'             => $slug,
			'post_parent'      => (int) $parent,
			'suppress_filters' => true,
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * IDs of the demo news posts created by this importer.
 *
 * Filters in PHP on purpose: a `LIKE 'post:%'` meta query is mangled by the
 * SQLite drop-in, and this stays correct on MySQL as well.
 *
 * @return int[]
 */
function almazaya_demo_post_ids() {
	$ids = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'any',
			'numberposts'      => -1,
			'fields'           => 'ids',
			'meta_key'         => '_almazaya_key',
			'suppress_filters' => true,
		)
	);

	return array_values(
		array_filter(
			$ids,
			function ( $id ) {
				return 0 === strpos( (string) get_post_meta( (int) $id, '_almazaya_key', true ), 'post:' );
			}
		)
	);
}

/**
 * Delete only the demo news posts created by this importer.
 *
 * Real posts from the existing site are never touched because they do not carry
 * the _almazaya_key meta value.
 *
 * @return int Number of deleted posts.
 */
function almazaya_delete_demo_posts() {
	$ids = almazaya_demo_post_ids();

	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}

	return count( $ids );
}

/**
 * Create/update all demo content.
 *
 * @param bool $force     Overwrite existing imported pages with the new design.
 * @param bool $seed_news Create the twelve demo news posts. Off by default:
 *                        a live site keeps its existing posts.
 * @return array
 */
function almazaya_run_import( $force = false, $seed_news = false ) {
	$report = array(
		'pages'   => 0,
		'adopted' => 0,
		'posts'   => 0,
		'menus'   => 0,
		'errors'  => array(),
	);

	if ( '/berita/%postname%/' !== get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/berita/%postname%/' );
	}

	// The imported markup relies on the approved inline handlers
	// (onclick="mcSwitch(...)" on the facilities modules). KSES removes those
	// and the inline <script> blocks when no user context is present, so keep
	// the trusted theme markup intact while importing.
	kses_remove_filters();

	$cat_ids = array();
	foreach ( array( 'prestasi' => 'Prestasi', 'kegiatan' => 'Kegiatan', 'pengumuman' => 'Pengumuman' ) as $slug => $name ) {
		$term = term_exists( $slug, 'category' );
		if ( ! $term ) {
			$term = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		}
		if ( is_wp_error( $term ) ) {
			$report['errors'][] = $term->get_error_message();
			continue;
		}
		$cat_ids[ $slug ] = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
	}

	$news_file = get_theme_file_path( 'inc/content/news.json' );
	$news      = is_readable( $news_file ) ? json_decode( (string) file_get_contents( $news_file ), true ) : array();

	foreach ( $seed_news ? (array) $news : array() as $item ) {
		$key      = 'post:' . $item['lang'] . ':' . $item['anchor'];
		$existing = almazaya_find_key( $key );
		$time     = sprintf( '%02d:00:00', max( 1, 13 - (int) $item['order'] ) );
		$content  = "<!-- wp:paragraph -->\n<p>" . esc_html( $item['excerpt'] ) . "</p>\n<!-- /wp:paragraph -->";

		$data = array(
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_title'    => $item['title'],
			'post_name'     => sanitize_title( $item['anchor'] . ( 'en' === $item['lang'] ? '-en' : '' ) ),
			'post_content'  => $content,
			'post_excerpt'  => $item['excerpt'],
			'post_date'     => $item['date'] . ' ' . $time,
			'post_category' => isset( $cat_ids[ $item['category'] ] ) ? array( $cat_ids[ $item['category'] ] ) : array(),
		);

		if ( $existing ) {
			$data['ID'] = $existing;
			$post_id    = wp_update_post( wp_slash( $data ), true );
		} else {
			$post_id = wp_insert_post( wp_slash( $data ), true );
		}

		if ( is_wp_error( $post_id ) ) {
			$report['errors'][] = $post_id->get_error_message();
			continue;
		}

		update_post_meta( $post_id, '_almazaya_key', $key );
		update_post_meta( $post_id, '_almazaya_lang', $item['lang'] );
		update_post_meta( $post_id, '_almazaya_thumb', $item['thumb'] );
		update_post_meta( $post_id, '_almazaya_image_alt', $item['image_alt'] );
		update_post_meta( $post_id, '_almazaya_anchor', $item['anchor'] );

		$report['posts']++;
	}

	$pages = almazaya_manifest();
	$ids   = array();

	foreach ( $pages as $page ) {
		$key     = 'page:' . $page['lang'] . ':' . $page['key'];
		$file    = get_theme_file_path( $page['content'] );
		$raw     = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
		$content = almazaya_prepare_content( $raw, $page['lang'] );

		$parent = 0;
		if ( ! empty( $page['parent'] ) ) {
			$parent_key = 'page:' . $page['lang'] . ':' . $page['parent'];
			$parent     = isset( $ids[ $parent_key ] ) ? (int) $ids[ $parent_key ] : 0;
		}

		$existing = almazaya_find_key( $key );

		// Adopt a page that already uses the same slug (existing site) rather
		// than creating a "-2" duplicate that would break the URL.
		if ( ! $existing ) {
			$existing = almazaya_find_page( $page['slug'], $parent );
			if ( $existing ) {
				$report['adopted']++;
			}
		}

		$data = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page['name'],
			'post_name'    => $page['slug'],
			'post_content' => $content,
			'post_parent'  => $parent,
		);

		if ( $existing ) {
			$ids[ $key ] = $existing;
			if ( $force || '' === trim( (string) get_post_field( 'post_content', $existing ) ) ) {
				$data['ID'] = $existing;
				wp_update_post( wp_slash( $data ) );
			}
		} else {
			$page_id = wp_insert_post( wp_slash( $data ), true );

			if ( is_wp_error( $page_id ) ) {
				$report['errors'][] = $page_id->get_error_message();
				continue;
			}

			$ids[ $key ] = $page_id;
			$report['pages']++;
		}

		$page_id = (int) $ids[ $key ];

		update_post_meta( $page_id, '_almazaya_key', $key );
		update_post_meta( $page_id, '_almazaya_lang', $page['lang'] );
		update_post_meta( $page_id, '_almazaya_title', $page['title'] );
		update_post_meta( $page_id, '_almazaya_description', $page['description'] );
		update_post_meta( $page_id, '_almazaya_content_key', $page['key'] );
	}

	if ( ! empty( $ids['page:id:home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $ids['page:id:home'] );
		update_option( 'page_for_posts', 0 );
	}

	$menu_order = array( 'home', 'tentang', 'jenjang', 'fasilitas', 'berita', 'ppdb' );
	$menus      = array();

	foreach ( array( 'id', 'en' ) as $lang ) {
		$menu_name = ( 'id' === $lang ) ? 'Primary (ID)' : 'Primary (EN)';
		$menu      = wp_get_nav_menu_object( $menu_name );

		if ( $menu ) {
			$menu_id = (int) $menu->term_id;
		} else {
			$menu_id = wp_create_nav_menu( $menu_name );
			if ( is_wp_error( $menu_id ) ) {
				$report['errors'][] = $menu_id->get_error_message();
				continue;
			}
		}

		$menus[ $lang ] = (int) $menu_id;

		if ( ! wp_get_nav_menu_items( $menu_id ) ) {
			$labels = array();
			foreach ( $pages as $page ) {
				if ( $page['lang'] === $lang ) {
					$labels[ $page['key'] ] = $page['menu'];
				}
			}

			foreach ( $menu_order as $page_key ) {
				$page_id = isset( $ids[ 'page:' . $lang . ':' . $page_key ] ) ? (int) $ids[ 'page:' . $lang . ':' . $page_key ] : 0;

				if ( ! $page_id || empty( $labels[ $page_key ] ) ) {
					continue;
				}

				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-title'     => $labels[ $page_key ],
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $page_id,
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
					)
				);
			}

			$report['menus']++;
		}
	}

	$locations = get_theme_mod( 'nav_menu_locations', array() );
	if ( ! empty( $menus['id'] ) ) {
		$locations['primary'] = (int) $menus['id'];
	}
	if ( ! empty( $menus['en'] ) ) {
		$locations['primary-en'] = (int) $menus['en'];
	}
	set_theme_mod( 'nav_menu_locations', $locations );

	flush_rewrite_rules();

	kses_init_filters();

	return $report;
}

/**
 * Process the setup form before any admin output.
 */
add_action(
	'admin_init',
	function () {
		if ( ! isset( $_GET['page'] ) || 'almazaya-setup' !== $_GET['page'] ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['almazaya_cleanup'] ) ) {
			check_admin_referer( 'almazaya_cleanup', 'almazaya_cleanup_nonce' );

			$deleted = almazaya_delete_demo_posts();
			set_transient( 'almazaya_cleanup_count_' . get_current_user_id(), $deleted, 120 );

			wp_safe_redirect(
				add_query_arg(
					array( 'page' => 'almazaya-setup', 'done' => 'cleanup' ),
					admin_url( 'themes.php' )
				)
			);
			exit;
		}

		if ( ! isset( $_POST['almazaya_import'] ) ) {
			return;
		}

		check_admin_referer( 'almazaya_import', 'almazaya_import_nonce' );

		$force  = ! empty( $_POST['force'] );
		$seed   = ! empty( $_POST['seed_news'] );
		$report = almazaya_run_import( $force, $seed );

		set_transient( 'almazaya_import_report_' . get_current_user_id(), $report, 120 );

		wp_safe_redirect(
			add_query_arg(
				array( 'page' => 'almazaya-setup', 'done' => 'import' ),
				admin_url( 'themes.php' )
			)
		);
		exit;
	}
);

/**
 * Register the setup screen under Appearance.
 */
add_action(
	'admin_menu',
	function () {
		add_theme_page(
			'Al Mazaya Setup',
			'Al Mazaya Setup',
			'manage_options',
			'almazaya-setup',
			'almazaya_setup_page'
		);
	}
);

/**
 * Setup screen.
 */
function almazaya_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$report = get_transient( 'almazaya_import_report_' . get_current_user_id() );
	if ( $report ) {
		delete_transient( 'almazaya_import_report_' . get_current_user_id() );
	}

	$cleanup = get_transient( 'almazaya_cleanup_count_' . get_current_user_id() );
	if ( false !== $cleanup ) {
		delete_transient( 'almazaya_cleanup_count_' . get_current_user_id() );
	}

	$demo_count = count( almazaya_demo_post_ids() );

	$pages = almazaya_manifest();
	?>
	<div class="wrap">
		<h1>Al Mazaya — Setup</h1>

		<?php if ( $report ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>
					<strong>Import selesai.</strong>
					<?php echo esc_html( $report['pages'] ); ?> halaman dibuat,
					<?php echo esc_html( $report['adopted'] ); ?> halaman lama dipakai ulang,
					<?php echo esc_html( $report['posts'] ); ?> berita contoh diproses,
					<?php echo esc_html( $report['menus'] ); ?> menu dibuat.
				</p>
				<?php if ( ! empty( $report['errors'] ) ) : ?>
					<p><strong>Catatan:</strong> <?php echo esc_html( implode( ' · ', $report['errors'] ) ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( false !== $cleanup ) : ?>
			<div class="notice notice-success is-dismissible">
				<p><strong><?php echo esc_html( $cleanup ); ?> berita contoh dihapus.</strong> Berita asli tidak disentuh.</p>
			</div>
		<?php endif; ?>

		<p style="max-width:760px">
			Importer ini membuat enam halaman Indonesia, enam halaman Inggris,
			kategori, dan menu. Desain dan teks diambil dari situs statis yang sudah
			disetujui. Halaman Beranda otomatis dipasang sebagai beranda situs, dan
			Bahasa Indonesia menjadi bahasa utama.
		</p>
		<p style="max-width:760px">
			<strong>Berita asli tetap dipakai.</strong> Halaman Berita menampilkan
			semua pos yang sudah ada di WordPress ini. Berita contoh di bawah hanya
			untuk demo dan tidak perlu dibuat di situs produksi.
		</p>

		<h2>Status halaman</h2>
		<table class="widefat striped" style="max-width:1000px">
			<thead>
				<tr><th>Bahasa</th><th>Halaman</th><th>URL</th><th>Status</th></tr>
			</thead>
			<tbody>
			<?php foreach ( $pages as $page ) : ?>
				<?php
				$key      = 'page:' . $page['lang'] . ':' . $page['key'];
				$existing = almazaya_find_key( $key );
				?>
				<tr>
					<td><?php echo 'en' === $page['lang'] ? 'EN' : 'ID'; ?></td>
					<td><?php echo esc_html( $page['name'] ); ?></td>
					<td>
						<?php if ( $existing ) : ?>
							<a href="<?php echo esc_url( get_permalink( $existing ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_parse_url( get_permalink( $existing ), PHP_URL_PATH ) ); ?></a>
						<?php else : ?>
							<span style="color:#787c82">—</span>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( $existing ) : ?>
							<span style="color:#1a7f37">Terpasang</span> ·
							<a href="<?php echo esc_url( get_edit_post_link( $existing ) ); ?>">Edit</a>
						<?php else : ?>
							<span style="color:#996800">Belum diimpor</span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<form method="post" style="margin-top:1.6rem">
			<?php wp_nonce_field( 'almazaya_import', 'almazaya_import_nonce' ); ?>
			<p>
				<label>
					<input type="checkbox" name="force" value="1">
					Timpa konten halaman yang sudah ada dengan desain baru.
				</label>
			</p>
			<p>
				<label>
					<input type="checkbox" name="seed_news" value="1">
					Buat 12 berita contoh untuk demo (jangan dicentang di situs produksi).
				</label>
			</p>
			<?php submit_button( 'Impor sekarang', 'primary', 'almazaya_import', false ); ?>
			<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener" style="margin-left:8px">Lihat situs</a>
		</form>

		<?php if ( $demo_count > 0 ) : ?>
			<h2 style="margin-top:2.5rem">Bersihkan berita demo</h2>
			<p style="max-width:760px">
				Ada <?php echo esc_html( $demo_count ); ?> berita contoh yang dibuat importer.
				Berita asli dari situs ini tidak akan tersentuh.
			</p>
			<form method="post">
				<?php wp_nonce_field( 'almazaya_cleanup', 'almazaya_cleanup_nonce' ); ?>
				<?php submit_button( 'Hapus berita contoh', 'delete', 'almazaya_cleanup', false ); ?>
			</form>
		<?php endif; ?>

		<h2 style="margin-top:2.5rem">Yang perlu diketahui</h2>
		<ul style="max-width:760px;list-style:disc;padding-left:1.2rem">
			<li>Berita yang sudah ada di situs ini tetap tampil di halaman Berita. Tidak ada yang ditimpa.</li>
			<li>Berita contoh hanya berisi ringkasan kartu statis. Gunakan tombol hapus di atas untuk membuangnya.</li>
			<li>Gambar masih dilayani dari folder tema (<code>assets/img/</code>). Pindahkan ke Media Library saat konten final.</li>
			<li>Halaman dapat diedit di editor blok; setiap section adalah blok HTML agar desain tetap identik.</li>
			<li>Menu Polylang belum aktif. Bila plugin dipasang, tema sudah memakai bahasa Polylang untuk header/footer.</li>
		</ul>
	</div>
	<?php
}

/**
 * Point people at the importer right after activation.
 */
add_action(
	'after_switch_theme',
	function () {
		set_transient( 'almazaya_just_activated', 1, 300 );
	}
);

add_action(
	'admin_notices',
	function () {
		if ( ! get_transient( 'almazaya_just_activated' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$url = add_query_arg( 'page', 'almazaya-setup', admin_url( 'themes.php' ) );

		echo '<div class="notice notice-warning"><p><strong>Al Mazaya aktif.</strong> '
			. 'Buka <a href="' . esc_url( $url ) . '">Al Mazaya Setup</a> untuk membuat halaman ID/EN dan berita contoh.</p></div>';
	}
);
