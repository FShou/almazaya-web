<?php
/**
 * Editable page sections.
 *
 * Each imported page is stored as one almazaya/page block. The approved
 * markup lives in inc/content/{lang}/{key}.html with {{t1}} style tokens, and
 * inc/content/fields/{lang}/{key}.json describes every editable value. Saved
 * edits live in the page meta _almazaya_fields, so the approved design remains
 * the default and a page can always be reset field by field.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read the field manifest for one page.
 *
 * @param string $key  Page key (home, tentang, …).
 * @param string $lang id|en.
 * @return array
 */
function almazaya_page_manifest( $key, $lang ) {
	static $cache = array();

	$lang = ( 'en' === $lang ) ? 'en' : 'id';
	$key  = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $key ) );

	if ( '' === $key ) {
		return array( 'key' => '', 'lang' => $lang, 'sections' => array(), 'fields' => array() );
	}

	$id = $lang . ':' . $key;

	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}

	$file = get_theme_file_path( 'inc/content/fields/' . $lang . '/' . $key . '.json' );
	$data = array( 'key' => $key, 'lang' => $lang, 'sections' => array(), 'fields' => array() );

	if ( is_readable( $file ) ) {
		$json = json_decode( (string) file_get_contents( $file ), true );
		if ( is_array( $json ) && isset( $json['fields'] ) && is_array( $json['fields'] ) ) {
			$data = $json;
		}
	}

	$cache[ $id ] = $data;

	return $data;
}

/**
 * Read the token template for one page.
 *
 * @param string $key  Page key.
 * @param string $lang id|en.
 * @return string
 */
function almazaya_page_template( $key, $lang ) {
	static $cache = array();

	$lang = ( 'en' === $lang ) ? 'en' : 'id';
	$key  = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $key ) );

	if ( '' === $key ) {
		return '';
	}

	$id = $lang . ':' . $key;

	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}

	$file = get_theme_file_path( 'inc/content/' . $lang . '/' . $key . '.html' );
	$html = is_readable( $file ) ? (string) file_get_contents( $file ) : '';

	$cache[ $id ] = $html;

	return $html;
}

/**
 * Resolve the page key, language and post ID for a render.
 *
 * The block attributes win, then post meta, then the current query. The
 * editor preview passes post_id through the block-renderer REST request.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Optional page key.
 * @param string $lang    Optional language.
 * @return array
 */
function almazaya_page_context( $post_id = 0, $key = '', $lang = '' ) {
	$post_id = (int) $post_id;

	if ( ! $post_id ) {
		$post_id = (int) get_the_ID();
	}

	if ( ! $post_id && isset( $_GET['post_id'] ) && defined( 'REST_REQUEST' ) && REST_REQUEST ) { // phpcs:ignore WordPress.Security.NonceVerification
		$post_id = (int) $_GET['post_id']; // phpcs:ignore WordPress.Security.NonceVerification
	}

	if ( ! $post_id && is_singular() ) {
		$post_id = (int) get_queried_object_id();
	}

	if ( ! $key && $post_id ) {
		$key = (string) get_post_meta( $post_id, '_almazaya_content_key', true );
	}

	if ( ! $lang && $post_id ) {
		$lang = (string) get_post_meta( $post_id, '_almazaya_lang', true );
	}

	if ( ! $key && $post_id ) {
		$slug = (string) get_post_field( 'post_name', $post_id );
		$key  = ( 'en' === $slug ) ? 'home' : $slug;
	}

	if ( ! $lang ) {
		$lang = almazaya_lang();
	}

	return array(
		'post_id' => $post_id,
		'key'     => (string) $key,
		'lang'    => ( 'en' === $lang ) ? 'en' : 'id',
	);
}

/**
 * Inline HTML allowed inside an edited text field.
 *
 * Matches the approved copy: gold <span>s, bold/italic accents, line breaks,
 * the breadcrumb link and the small inline map icon.
 *
 * @return array
 */
function almazaya_allowed_inline_html() {
	return array(
		'span'   => array( 'class' => true, 'style' => true, 'aria-hidden' => true ),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'u'      => array(),
		'sup'    => array(),
		'sub'    => array(),
		'cite'   => array(),
		'mark'   => array( 'class' => true ),
		'small'  => array( 'class' => true ),
		'br'     => array(),
		'a'      => array( 'href' => true, 'target' => true, 'rel' => true, 'class' => true, 'style' => true ),
		'svg'    => array(
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'class'           => true,
			'style'           => true,
			'aria-hidden'     => true,
			'xmlns'           => true,
		),
		'path'   => array(
			'd'               => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		),
		'circle' => array(
			'cx'           => true,
			'cy'           => true,
			'r'            => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
		),
	);
}

/**
 * Sanitize inline field HTML.
 *
 * @param string $value Raw value.
 * @return string
 */
function almazaya_kses_inline( $value ) {
	$clean = wp_kses( (string) $value, almazaya_allowed_inline_html() );

	// KSES lower-cases attribute names, but SVG attribute names are
	// case-sensitive and a lowercase viewBox breaks icon scaling.
	$clean = str_replace(
		array( 'viewbox=', 'preserveaspectratio=' ),
		array( 'viewBox=', 'preserveAspectRatio=' ),
		$clean
	);

	return $clean;
}

/**
 * Sanitize one submitted field according to its type.
 *
 * @param array  $field Field metadata.
 * @param string $value Submitted value.
 * @return string
 */
function almazaya_sanitize_field_value( $field, $value ) {
	$value = str_replace( array( "\r\n", "\r" ), "\n", (string) $value );
	$value = trim( $value );
	$type  = isset( $field['type'] ) ? $field['type'] : 'text';

	if ( 'text' === $type ) {
		if ( ! empty( $field['raw'] ) ) {
			return almazaya_kses_inline( $value );
		}
		return sanitize_text_field( $value );
	}

	if ( 'image' === $type || 'url' === $type ) {
		$value = sanitize_text_field( $value );
		if ( preg_match( '~^\s*(?:javascript|vbscript|data):~i', $value ) ) {
			return '';
		}
		return $value;
	}

	return sanitize_text_field( $value );
}

/**
 * Is this field still at its approved default?
 *
 * @param array  $field Field metadata.
 * @param string $value Candidate value.
 * @return bool
 */
function almazaya_field_is_default( $field, $value ) {
	$default = str_replace(
		array( "\r\n", "\r" ),
		"\n",
		isset( $field['value'] ) ? (string) $field['value'] : ''
	);

	return (string) $value === $default;
}

/**
 * Render one imported page with saved overrides applied.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Optional page key.
 * @param string $lang    Optional language.
 * @return string
 */
function almazaya_render_page( $post_id = 0, $key = '', $lang = '' ) {
	$context = almazaya_page_context( $post_id, $key, $lang );

	if ( '' === $context['key'] ) {
		return '';
	}

	$template = almazaya_page_template( $context['key'], $context['lang'] );
	if ( '' === $template ) {
		return '';
	}

	$manifest  = almazaya_page_manifest( $context['key'], $context['lang'] );
	$overrides = $context['post_id'] ? get_post_meta( $context['post_id'], '_almazaya_fields', true ) : array();

	if ( ! is_array( $overrides ) ) {
		$overrides = array();
	}

	$map = array();

	foreach ( $manifest['fields'] as $field ) {
		if ( empty( $field['id'] ) ) {
			continue;
		}

		$id      = (string) $field['id'];
		$type    = isset( $field['type'] ) ? $field['type'] : 'text';
		$raw     = ! empty( $field['raw'] );
		$changed = array_key_exists( $id, $overrides );
		$value   = $changed ? $overrides[ $id ] : ( isset( $field['value'] ) ? $field['value'] : '' );

		if ( ! is_string( $value ) ) {
			$value = (string) $value;
		}

		if ( $changed ) {
			if ( 'text' === $type ) {
				$value = $raw ? almazaya_kses_inline( $value ) : esc_html( $value );
			} else {
				$value = esc_attr( $value );
			}
		} elseif ( 'text' === $type ) {
			// Raw defaults are approved markup; plain defaults are text.
			$value = $raw ? $value : esc_html( $value );
		} else {
			$value = esc_attr( $value );
		}

		$map[ '{{' . $id . '}}' ] = $value;
	}

	$html = strtr( $template, $map );

	// Default href/src values use the static paths; make them WordPress URLs
	// after substitution so edited links get the same treatment.
	$html = almazaya_rewrite_urls( $html, $context['lang'] );

	$marker = '<!-- ALMAZAYA_NEWS_INDEX -->';
	if ( false !== strpos( $html, $marker ) ) {
		$parts = explode( $marker, $html );
		$html  = $parts[0] . almazaya_render_news_index() . ( isset( $parts[1] ) ? $parts[1] : '' );
	}

	return $html;
}

/**
 * Block render callback for almazaya/page.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function almazaya_block_page( $attributes = array() ) {
	$post_id = isset( $attributes['post_id'] ) ? (int) $attributes['post_id'] : 0;

	return almazaya_render_page(
		$post_id,
		isset( $attributes['key'] ) ? $attributes['key'] : '',
		isset( $attributes['lang'] ) ? $attributes['lang'] : ''
	);
}

/**
 * Register the "Konten halaman" meta box on managed pages.
 */
add_action(
	'add_meta_boxes_page',
	function ( $post ) {
		if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}

		if ( ! get_post_meta( $post->ID, '_almazaya_content_key', true ) ) {
			return;
		}

		add_meta_box(
			'almazaya-page-fields',
			__( 'Konten halaman', 'almazaya' ),
			'almazaya_render_fields_metabox',
			'page',
			'normal',
			'high'
		);
	}
);

/**
 * Is the field a long, multi-line copy field?
 *
 * @param array $field Field metadata.
 * @return bool
 */
function almazaya_field_is_long( $field ) {
	$tag = isset( $field['tag'] ) ? $field['tag'] : '';

	if ( in_array( $tag, array( 'p', 'li', 'td', 'th', 'blockquote', 'dd', 'dt', 'summary', 'figcaption', 'div' ), true ) ) {
		return true;
	}

	return false;
}

/**
 * Turn a stored image value into a preview URL.
 *
 * @param string $value Image path or URL.
 * @return string
 */
function almazaya_field_image_url( $value ) {
	$value = (string) $value;

	if ( preg_match( '~^(https?:)?//~i', $value ) || 0 === strpos( $value, '/' ) ) {
		return $value;
	}

	return almazaya_theme_image( $value );
}

/**
 * Render the meta box.
 *
 * @param WP_Post $post Current page.
 */
function almazaya_render_fields_metabox( $post ) {
	$key  = (string) get_post_meta( $post->ID, '_almazaya_content_key', true );
	$lang = (string) get_post_meta( $post->ID, '_almazaya_lang', true );
	$lang = ( 'en' === $lang ) ? 'en' : 'id';

	if ( '' === $key ) {
		echo '<p>' . esc_html__( 'Halaman ini belum memiliki kunci konten Al Mazaya.', 'almazaya' ) . '</p>';
		return;
	}

	$manifest = almazaya_page_manifest( $key, $lang );

	if ( empty( $manifest['fields'] ) ) {
		echo '<p>' . esc_html__( 'Data konten halaman tidak ditemukan. Jalankan ulang generator tema.', 'almazaya' ) . '</p>';
		return;
	}

	$saved = get_post_meta( $post->ID, '_almazaya_fields', true );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$by_section = array();

	foreach ( $manifest['fields'] as $field ) {
		$section = isset( $field['section'] ) ? (int) $field['section'] : -1;
		$by_section[ $section ][] = $field;
	}

	wp_nonce_field( 'almazaya_fields_' . $post->ID, 'almazaya_fields_nonce' );

	$open_section = -1;
	foreach ( $manifest['sections'] as $section ) {
		if ( (int) $section['id'] > -1 ) {
			$open_section = (int) $section['id'];
			break;
		}
	}

	echo '<div class="almazaya-fields" data-key="' . esc_attr( $key ) . '" data-lang="' . esc_attr( $lang ) . '" data-theme-uri="' . esc_url( get_theme_file_uri( 'assets/img/' ) ) . '">';
	echo '<div class="almazaya-fields__bar">';
	echo '<input type="search" class="almazaya-fields__search" placeholder="' . esc_attr__( 'Cari teks, gambar atau tautan…', 'almazaya' ) . '" aria-label="' . esc_attr__( 'Cari field', 'almazaya' ) . '">';
	echo '<span class="almazaya-fields__count">' . esc_html( sprintf( '%d field', count( $manifest['fields'] ) ) ) . '</span>';
	echo '<button type="button" class="button" data-action="expand">' . esc_html__( 'Buka semua', 'almazaya' ) . '</button>';
	echo '<button type="button" class="button" data-action="collapse">' . esc_html__( 'Tutup semua', 'almazaya' ) . '</button>';
	echo '<a class="button" href="' . esc_url( get_permalink( $post ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Lihat halaman', 'almazaya' ) . '</a>';
	echo '</div>';
	echo '<p class="almazaya-fields__intro">' . esc_html__( 'Ubah teks, foto, dan tautan di bawah. Klik “Asli” untuk mengembalikan satu isian ke konten yang disetujui. Teks boleh memakai HTML sebaris seperti <span class="tone">…</span>.', 'almazaya' ) . '</p>';
	echo '<p class="almazaya-fields__empty" hidden>' . esc_html__( 'Tidak ada field yang cocok.', 'almazaya' ) . '</p>';

	$section_meta = array();
	foreach ( $manifest['sections'] as $section ) {
		$section_meta[ (int) $section['id'] ] = $section;
	}

	foreach ( $by_section as $section_id => $fields ) {
		$meta     = isset( $section_meta[ $section_id ] ) ? $section_meta[ $section_id ] : array( 'title' => 'Lainnya', 'subtitle' => '', 'fields' => count( $fields ) );
		$title    = isset( $meta['title'] ) && '' !== $meta['title'] ? $meta['title'] : 'Lainnya';
		$subtitle = isset( $meta['subtitle'] ) ? $meta['subtitle'] : '';

		echo '<details class="almazaya-section" data-section="' . esc_attr( $section_id ) . '"' . ( $section_id === $open_section ? ' open' : '' ) . '>';
		echo '<summary><span class="almazaya-section__title">' . esc_html( $title ) . '</span>';
		if ( '' !== $subtitle ) {
			echo ' <span class="almazaya-section__subtitle">' . esc_html( $subtitle ) . '</span>';
		}
		echo ' <span class="almazaya-section__count">' . esc_html( sprintf( '%d field', count( $fields ) ) ) . '</span></summary>';
		echo '<div class="almazaya-section__body">';

		foreach ( $fields as $field ) {
			$id      = (string) $field['id'];
			$type    = isset( $field['type'] ) ? $field['type'] : 'text';
			$raw     = ! empty( $field['raw'] );
			$default = isset( $field['value'] ) ? (string) $field['value'] : '';
			$value   = array_key_exists( $id, $saved ) ? (string) $saved[ $id ] : $default;
			$label   = isset( $field['label'] ) ? $field['label'] : $id;
			$hint    = isset( $field['hint'] ) ? $field['hint'] : '';
			$search  = strtolower( $label . ' ' . $hint . ' ' . $value . ' ' . $id );
			$changed = array_key_exists( $id, $saved );

			echo '<div class="almazaya-field' . ( $changed ? ' is-changed' : '' ) . '" data-type="' . esc_attr( $type ) . '" data-search="' . esc_attr( $search ) . '">';
			echo '<div class="almazaya-field__head"><label for="almazaya-field-' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			echo '<span class="almazaya-field__id" title="' . esc_attr__( 'ID field', 'almazaya' ) . '">' . esc_html( $id ) . '</span>';
			echo '<button type="button" class="button-link almazaya-reset" title="' . esc_attr__( 'Kembalikan ke konten asli', 'almazaya' ) . '">' . esc_html__( 'Asli', 'almazaya' ) . '</button></div>';
			echo '<div class="almazaya-field__control">';

			if ( 'image' === $type ) {
				echo '<div class="almazaya-field__image">';
				if ( '' !== $value ) {
					echo '<img src="' . esc_url( almazaya_field_image_url( $value ) ) . '" alt="" loading="lazy" decoding="async" width="84" height="60">';
				}
				echo '<div class="almazaya-field__image-input">';
				echo '<input type="text" id="almazaya-field-' . esc_attr( $id ) . '" name="almazaya_field[' . esc_attr( $id ) . ']" value="' . esc_attr( $value ) . '" data-default="' . esc_attr( $default ) . '">';
				echo '<button type="button" class="button almazaya-pick">' . esc_html__( 'Pilih gambar', 'almazaya' ) . '</button>';
				echo '</div></div>';
			} elseif ( 'text' === $type && ! almazaya_field_is_long( $field ) && false === strpos( $default, "\n" ) ) {
				echo '<input type="text" id="almazaya-field-' . esc_attr( $id ) . '" name="almazaya_field[' . esc_attr( $id ) . ']" value="' . esc_attr( $value ) . '" data-default="' . esc_attr( $default ) . '">';
			} elseif ( 'text' === $type ) {
				echo '<textarea id="almazaya-field-' . esc_attr( $id ) . '" name="almazaya_field[' . esc_attr( $id ) . ']" rows="' . esc_attr( $raw ? '4' : '3' ) . '" data-default="' . esc_attr( $default ) . '">' . esc_textarea( $value ) . '</textarea>';
			} else {
				echo '<input type="text" id="almazaya-field-' . esc_attr( $id ) . '" name="almazaya_field[' . esc_attr( $id ) . ']" value="' . esc_attr( $value ) . '" data-default="' . esc_attr( $default ) . '">';
			}

			echo '</div>';

			if ( '' !== $hint && $hint !== $value ) {
				echo '<p class="almazaya-field__hint">' . esc_html( $hint ) . '</p>';
			}

			echo '</div>';
		}

		echo '</div></details>';
	}

	echo '</div>';
}

/**
 * Save the meta box fields.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 * @param bool    $update  Whether this is an update.
 */
function almazaya_save_fields_metabox( $post_id, $post, $update ) {
	if ( ! isset( $_POST['almazaya_fields_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['almazaya_fields_nonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'almazaya_fields_' . $post_id ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) || ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $post_id ) ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$key = (string) get_post_meta( $post_id, '_almazaya_content_key', true );
	if ( '' === $key ) {
		return;
	}

	$lang = (string) get_post_meta( $post_id, '_almazaya_lang', true );
	$lang = ( 'en' === $lang ) ? 'en' : 'id';
	$manifest = almazaya_page_manifest( $key, $lang );

	if ( empty( $manifest['fields'] ) ) {
		return;
	}

	$raw = isset( $_POST['almazaya_field'] ) && is_array( $_POST['almazaya_field'] )
		? wp_unslash( $_POST['almazaya_field'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		: array();

	$saved = array();

	foreach ( $manifest['fields'] as $field ) {
		$id = isset( $field['id'] ) ? (string) $field['id'] : '';

		if ( '' === $id || ! array_key_exists( $id, $raw ) || ! is_string( $raw[ $id ] ) ) {
			continue;
		}

		$input = str_replace( array( "\r\n", "\r" ), "\n", (string) $raw[ $id ] );

		if ( almazaya_field_is_default( $field, $input ) ) {
			continue;
		}

		$clean = almazaya_sanitize_field_value( $field, $input );

		if ( almazaya_field_is_default( $field, $clean ) ) {
			continue;
		}

		$type = isset( $field['type'] ) ? $field['type'] : 'text';

		// An empty image, link or map label is almost always accidental; keep
		// the approved default instead of breaking the section.
		if ( in_array( $type, array( 'image', 'url', 'attr' ), true ) && '' === $clean ) {
			continue;
		}

		$saved[ $id ] = $clean;
	}

	if ( $saved ) {
		update_post_meta( $post_id, '_almazaya_fields', $saved );
	} else {
		delete_post_meta( $post_id, '_almazaya_fields' );
	}
}
add_action( 'save_post_page', 'almazaya_save_fields_metabox', 10, 3 );

/**
 * Load the editor assets only on managed pages.
 *
 * @param string $hook Current admin page.
 */
function almazaya_fields_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ! $screen || 'page' !== $screen->post_type ) {
		return;
	}

	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification

	if ( ! $post_id || ! get_post_meta( $post_id, '_almazaya_content_key', true ) ) {
		return;
	}

	$css = get_theme_file_path( 'assets/css/admin-fields.css' );
	$js  = get_theme_file_path( 'assets/js/admin-fields.js' );

	wp_enqueue_media();

	if ( is_readable( $css ) ) {
		wp_enqueue_style( 'almazaya-admin-fields', get_theme_file_uri( 'assets/css/admin-fields.css' ), array(), (string) filemtime( $css ) );
	}

	if ( is_readable( $js ) ) {
		wp_enqueue_script( 'almazaya-admin-fields', get_theme_file_uri( 'assets/js/admin-fields.js' ), array(), (string) filemtime( $js ), true );
	}
}
add_action( 'admin_enqueue_scripts', 'almazaya_fields_admin_assets' );
