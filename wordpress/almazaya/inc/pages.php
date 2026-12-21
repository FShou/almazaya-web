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

	$value = (string) $value;

	if ( $value === $default ) {
		return true;
	}

	// Rich inline HTML may contain a bare & in the approved source while
	// KSES stores the same text as &amp; after a save. Treat both as the
	// approved default so untouched content is never saved as an override.
	if ( ! empty( $field['raw'] ) ) {
		return html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' )
			=== html_entity_decode( $default, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	return false;
}

/**
 * Escape one field value for output.
 *
 * Defaults are approved markup and stay byte-for-byte identical; edited
 * values are sanitized again at render time so a bad database value can never
 * break the page.
 *
 * @param array  $field      Field metadata.
 * @param string $value      Value.
 * @param bool   $is_default Whether this is still the approved default.
 * @return string
 */
function almazaya_render_value( $field, $value, $is_default ) {
	if ( ! empty( $field['ppdb_link'] ) ) {
		return esc_url( almazaya_ppdb_form_url() );
	}

	$type = isset( $field['type'] ) ? $field['type'] : 'text';
	$raw  = ! empty( $field['raw'] );

	if ( 'text' === $type ) {
		if ( $is_default ) {
			return $raw ? (string) $value : esc_html( (string) $value );
		}
		return $raw ? almazaya_kses_inline( (string) $value ) : esc_html( (string) $value );
	}

	return esc_attr( (string) $value );
}

/**
 * Items for one repeat group, with saved overrides applied.
 *
 * @param array $group     Group manifest.
 * @param array $overrides Saved page fields.
 * @return array
 */
function almazaya_group_items( $group, $overrides ) {
	$gid = isset( $group['id'] ) ? (string) $group['id'] : '';

	if ( '' === $gid ) {
		return array();
	}

	if ( isset( $overrides[ $gid ] ) && is_array( $overrides[ $gid ] ) ) {
		return array_values( $overrides[ $gid ] );
	}

	return isset( $group['items'] ) && is_array( $group['items'] ) ? $group['items'] : array();
}

/**
 * State class/attribute for one item of a repeat zone.
 *
 * @param array $zone  Zone metadata.
 * @param int   $index Item index.
 * @return string
 */
function almazaya_group_state( $zone, $index ) {
	if ( empty( $zone['state'] ) || ! is_array( $zone['state'] ) ) {
		return '';
	}

	$state = $zone['state'];
	$on    = ( 0 === (int) $index ) ? ! empty( $state['first'] ) : empty( $state['first'] );

	if ( ! $on ) {
		return '';
	}

	if ( isset( $state['type'] ) && 'class' === $state['type'] ) {
		$value = isset( $state['class'] ) ? (string) $state['class'] : '';
	} else {
		$value = isset( $state['attr'] ) ? (string) $state['attr'] : '';
	}

	// Templates place the placeholder straight after the existing class
	// list or attributes, so the leading space is part of the state.
	return '' !== $value ? ' ' . $value : '';
}

/**
 * Stable, safe key for one repeat item.
 *
 * @param array $item  Item values.
 * @param int   $index Item index.
 * @return string
 */
function almazaya_group_key( $item, $index ) {
	$key = isset( $item['_key'] ) ? (string) $item['_key'] : '';
	$key = preg_replace( '/[^A-Za-z0-9_-]/', '', $key );

	return '' !== $key ? $key : 'item-' . ( (int) $index + 1 );
}

/**
 * Render one repeat group into the page template.
 *
 * @param string $template  Page template.
 * @param array  $group     Group manifest.
 * @param array  $overrides Saved page fields.
 * @return string
 */
function almazaya_render_group( $template, $group, $overrides ) {
	$gid = isset( $group['id'] ) ? (string) $group['id'] : '';

	if ( '' === $gid || empty( $group['zones'] ) || empty( $group['fields'] ) ) {
		return $template;
	}

	$fields = array();
	foreach ( $group['fields'] as $field ) {
		if ( ! empty( $field['id'] ) ) {
			$fields[ (string) $field['id'] ] = $field;
		}
	}

	$zones = array();
	foreach ( $group['zones'] as $zone ) {
		$name   = isset( $zone['name'] ) ? (string) $zone['name'] : '';
		$open   = '{{#' . $gid . ':' . $name . '}}';
		$close  = '{{/' . $gid . ':' . $name . '}}';
		$start  = strpos( $template, $open );
		$finish = false === $start ? false : strpos( $template, $close, $start + strlen( $open ) );

		if ( false === $start || false === $finish ) {
			continue;
		}

		$zones[ $name ] = array(
			'zone'     => $zone,
			'open'     => $open,
			'close'    => $close,
			'fragment' => substr( $template, $start + strlen( $open ), $finish - $start - strlen( $open ) ),
			'html'     => '',
		);
	}

	if ( ! $zones ) {
		return $template;
	}

	$items = almazaya_group_items( $group, $overrides );
	$used  = array();

	foreach ( $items as $index => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$key = almazaya_group_key( $item, $index );

		// Duplicate keys would make two cards share one id; keep them unique.
		$base = $key;
		$n    = 2;
		while ( isset( $used[ $key ] ) ) {
			$key = $base . '-' . $n;
			$n++;
		}
		$used[ $key ] = true;

		$map = array(
			'{{@key}}'   => esc_attr( $key ),
			'{{@index}}' => (string) $index,
		);

		foreach ( $fields as $id => $field ) {
			$default = isset( $field['value'] ) ? (string) $field['value'] : '';
			$value   = array_key_exists( $id, $item ) && is_string( $item[ $id ] ) ? $item[ $id ] : $default;
			$map[ '{{' . $id . '}}' ] = almazaya_render_value( $field, $value, (string) $value === $default );
		}

		foreach ( $zones as $name => $data ) {
			$zone_map                 = $map;
			$zone_map['{{@state}}']   = almazaya_group_state( $data['zone'], $index );
			$zones[ $name ]['html'] .= strtr( $data['fragment'], $zone_map );
		}
	}

	foreach ( $zones as $data ) {
		$template = str_replace(
			$data['open'] . $data['fragment'] . $data['close'],
			$data['html'],
			$template
		);
	}

	return $template;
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

	// Repeat groups first: their loops contain field tokens of their own.
	$groups = isset( $manifest['groups'] ) && is_array( $manifest['groups'] ) ? $manifest['groups'] : array();

	foreach ( $groups as $group ) {
		$template = almazaya_render_group( $template, $group, $overrides );
	}

	$map = array();

	foreach ( $manifest['fields'] as $field ) {
		if ( empty( $field['id'] ) ) {
			continue;
		}

		$id      = (string) $field['id'];
		$changed = array_key_exists( $id, $overrides );
		$value   = $changed ? $overrides[ $id ] : ( isset( $field['value'] ) ? $field['value'] : '' );

		if ( ! is_string( $value ) ) {
			$value = (string) $value;
		}

		$map[ '{{' . $id . '}}' ] = almazaya_render_value( $field, $value, ! $changed );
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
 * Render one editable field row.
 *
 * @param array  $field       Field metadata.
 * @param string $value       Current value.
 * @param string $name        Input name.
 * @param string $dom_id      Input id.
 * @param string $default     Approved default.
 * @param bool   $changed     Whether the value differs from the default.
 * @param string $search_extra Extra search text.
 */
function almazaya_render_field_row( $field, $value, $name, $dom_id, $default, $changed, $search_extra = '' ) {
	$id    = isset( $field['id'] ) ? (string) $field['id'] : '';
	$type  = isset( $field['type'] ) ? $field['type'] : 'text';
	$raw   = ! empty( $field['raw'] );
	$label = isset( $field['label'] ) ? $field['label'] : $id;
	$hint  = isset( $field['hint'] ) ? $field['hint'] : '';
	$value = (string) $value;
	$search = strtolower( $label . ' ' . $hint . ' ' . $value . ' ' . $id . ' ' . $search_extra );

	echo '<div class="almazaya-field' . ( $changed ? ' is-changed' : '' ) . '" data-type="' . esc_attr( $type ) . '" data-search="' . esc_attr( $search ) . '">';
	echo '<div class="almazaya-field__head"><label for="' . esc_attr( $dom_id ) . '">' . esc_html( $label ) . '</label>';
	echo '<span class="almazaya-field__id" title="' . esc_attr__( 'ID field', 'almazaya' ) . '">' . esc_html( $id ) . '</span>';
	echo '<button type="button" class="button-link almazaya-reset" title="' . esc_attr__( 'Kembalikan ke konten asli', 'almazaya' ) . '">' . esc_html__( 'Asli', 'almazaya' ) . '</button></div>';
	echo '<div class="almazaya-field__control">';

	if ( 'image' === $type ) {
		echo '<div class="almazaya-field__image">';
		if ( '' !== $value ) {
			echo '<img src="' . esc_url( almazaya_field_image_url( $value ) ) . '" alt="" loading="lazy" decoding="async" width="84" height="60">';
		}
		echo '<div class="almazaya-field__image-input">';
		echo '<input type="text" id="' . esc_attr( $dom_id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-default="' . esc_attr( $default ) . '">';
		echo '<button type="button" class="button almazaya-pick">' . esc_html__( 'Pilih gambar', 'almazaya' ) . '</button>';
		echo '</div></div>';
	} elseif ( 'text' === $type && ! almazaya_field_is_long( $field ) && false === strpos( $default, "\n" ) ) {
		echo '<input type="text" id="' . esc_attr( $dom_id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-default="' . esc_attr( $default ) . '">';
	} elseif ( 'text' === $type ) {
		echo '<textarea id="' . esc_attr( $dom_id ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( $raw ? '4' : '3' ) . '" data-default="' . esc_attr( $default ) . '">' . esc_textarea( $value ) . '</textarea>';
	} else {
		echo '<input type="text" id="' . esc_attr( $dom_id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-default="' . esc_attr( $default ) . '">';
	}

	echo '</div>';

	if ( '' !== $hint && $hint !== $value ) {
		echo '<p class="almazaya-field__hint">' . esc_html( $hint ) . '</p>';
	}

	echo '</div>';
}

/**
 * Summary line for one repeat item.
 *
 * @param array $group Group manifest.
 * @param array $item  Item values.
 * @return string
 */
function almazaya_group_item_summary( $group, $item ) {
	if ( empty( $group['fields'] ) ) {
		return '';
	}

	foreach ( $group['fields'] as $field ) {
		if ( isset( $field['type'] ) && 'text' !== $field['type'] ) {
			continue;
		}

		$id = isset( $field['id'] ) ? (string) $field['id'] : '';

		if ( '' === $id || ! isset( $item[ $id ] ) ) {
			continue;
		}

		$text = trim( wp_strip_all_tags( (string) $item[ $id ] ) );

		if ( '' !== $text ) {
			return wp_html_excerpt( $text, 70, '…' );
		}
	}

	return '';
}

/**
 * Country picker for one overseas destination.
 *
 * Choosing a country fills the map marker/label coordinates in JavaScript so
 * staff never edit raw SVG numbers.
 *
 * @param array $item        Destination item values.
 * @param bool  $is_template Whether this is the hidden prototype.
 */
function almazaya_render_overseas_country_picker( $item, $is_template = false ) {
	$countries = almazaya_overseas_countries();
	$overrides = almazaya_overseas_country_overrides();
	$selected  = $is_template ? '' : almazaya_overseas_country_code_for_item( $item );

	echo '<div class="almazaya-country">';
	echo '<label class="almazaya-country__label"><span>' . esc_html__( 'Negara destinasi', 'almazaya' ) . '</span>';
	echo '<select class="almazaya-country__pick" data-selected="' . esc_attr( $selected ) . '"' . ( $is_template ? ' required' : '' ) . '>';
	echo '<option value="">' . esc_html__( '— Pilih negara —', 'almazaya' ) . '</option>';

	foreach ( $countries as $code => $country ) {
		$flag  = almazaya_overseas_flag( $code );
		$text  = trim( $flag . ' ' . $country[0] . ( $country[1] !== $country[0] ? ' — ' . $country[1] : '' ) );
		$attrs = ' value="' . esc_attr( $code ) . '"'
			. ' data-en="' . esc_attr( $country[1] ) . '"'
			. ' data-idn="' . esc_attr( $country[0] ) . '"'
			. ' data-lat="' . esc_attr( (string) $country[2] ) . '"'
			. ' data-lng="' . esc_attr( (string) $country[3] ) . '"'
			. ' data-flag="' . esc_attr( $flag ) . '"';

		if ( isset( $overrides[ $code ] ) ) {
			foreach ( array( 'x', 'y', 'lx', 'ly', 'anchor' ) as $coord_key ) {
				$attrs .= ' data-' . $coord_key . '="' . esc_attr( $overrides[ $code ][ $coord_key ] ) . '"';
			}
		}

		if ( $code === $selected ) {
			$attrs .= ' selected';
		}

		echo '<option' . $attrs . '>' . esc_html( $text ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	echo '</select></label>';
	echo '<p class="almazaya-country__hint">' . esc_html__( 'Posisi penanda dan label peta terisi otomatis dari negara yang dipilih.', 'almazaya' ) . '</p>';
	echo '</div>';
}

/**
 * Render one repeat item panel.
 *
 * @param array $group        Group manifest.
 * @param array $item         Item values.
 * @param int|string $index   Item index (or __i__ for the template).
 * @param array $default_item Approved defaults for this item.
 * @param bool  $is_template  Whether this is the hidden prototype.
 */
function almazaya_render_group_item( $group, $item, $index, $default_item, $is_template = false ) {
	$gid       = isset( $group['id'] ) ? (string) $group['id'] : '';
	$label     = isset( $group['item_label'] ) ? $group['item_label'] : 'Item';
	$key       = isset( $item['_key'] ) ? (string) $item['_key'] : '';
	$summary   = almazaya_group_item_summary( $group, $item );
	$num       = $is_template ? '' : (string) ( (int) $index + 1 );
	$zone_open = '';

	echo '<details class="almazaya-item" data-index="' . esc_attr( (string) $index ) . '">';
	echo '<summary><span class="almazaya-item__num">' . esc_html( $num ) . '</span>';
	echo '<span class="almazaya-item__title">' . esc_html( $label ) . ( '' !== $summary ? ' — ' . esc_html( $summary ) : '' ) . '</span>';
	echo '<span class="almazaya-item__key">' . esc_html( $key ) . '</span></summary>';
	echo '<div class="almazaya-item__body">';
	echo '<div class="almazaya-item__tools">';
	echo '<button type="button" class="button button-small" data-move="-1" title="' . esc_attr__( 'Naikkan', 'almazaya' ) . '">↑</button>';
	echo '<button type="button" class="button button-small" data-move="1" title="' . esc_attr__( 'Turunkan', 'almazaya' ) . '">↓</button>';
	echo '<button type="button" class="button button-small" data-duplicate>' . esc_html__( 'Duplikat', 'almazaya' ) . '</button>';
	echo '<button type="button" class="button button-small button-link-delete" data-remove>' . esc_html__( 'Hapus item', 'almazaya' ) . '</button>';
	echo '</div>';
	echo '<input type="hidden" class="almazaya-item__key-input" name="almazaya_group[' . esc_attr( $gid ) . '][' . esc_attr( (string) $index ) . '][_key]" value="' . esc_attr( $key ) . '">';

	if ( 'g5' === $gid ) {
		almazaya_render_overseas_country_picker( $item, $is_template );
	}

	foreach ( $group['fields'] as $field ) {
		$fid     = isset( $field['id'] ) ? (string) $field['id'] : '';
		$zone    = isset( $field['zone_label'] ) ? (string) $field['zone_label'] : '';
		$default = isset( $default_item[ $fid ] ) ? (string) $default_item[ $fid ] : ( isset( $field['value'] ) ? (string) $field['value'] : '' );
		$value   = array_key_exists( $fid, $item ) ? (string) $item[ $fid ] : $default;
		$name    = 'almazaya_group[' . $gid . '][' . $index . '][' . $fid . ']';

		// Registration links are managed from one screen (Link Formulir PPDB).
		if ( ! empty( $field['ppdb_link'] ) ) {
			continue;
		}

		// Overseas map coordinates come from the country picker, not hand-typed
		// SVG numbers. Keep them in the form as hidden values for saving.
		if ( 'g5' === $gid && in_array( $fid, array( 'd2', 'd3', 'd4', 'd5', 'd6' ), true ) ) {
			echo '<input type="hidden" class="almazaya-auto-field" data-auto-field="' . esc_attr( $fid ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
			continue;
		}

		if ( '' !== $zone && $zone !== $zone_open ) {
			if ( '' !== $zone_open ) {
				echo '</div>';
			}
			echo '<div class="almazaya-zone" data-zone="' . esc_attr( $zone ) . '"><h4 class="almazaya-zone__title">' . esc_html( $zone ) . '</h4>';
			$zone_open = $zone;
		}

		$dom_id = 'almazaya-group-' . $gid . '-' . $index . '-' . $fid;
		$extra  = $group['title'] . ' ' . $label . ' ' . $summary . ' ' . $key;

		almazaya_render_field_row( $field, $value, $name, $dom_id, $default, $value !== $default, $extra );
	}

	if ( '' !== $zone_open ) {
		echo '</div>';
	}

	echo '</div></details>';
}

/**
 * Render one repeat group with its items and hidden prototype.
 *
 * @param WP_Post $post   Current page.
 * @param array   $group  Group manifest.
 * @param array   $saved  Saved page fields.
 */
function almazaya_render_group_box( $post, $group, $saved ) {
	$gid   = isset( $group['id'] ) ? (string) $group['id'] : '';
	$title = isset( $group['title'] ) ? $group['title'] : $gid;
	$label = isset( $group['item_label'] ) ? $group['item_label'] : 'Item';

	if ( '' === $gid ) {
		return;
	}

	$items    = almazaya_group_items( $group, $saved );
	$defaults = array();

	foreach ( isset( $group['items'] ) ? $group['items'] : array() as $default ) {
		if ( isset( $default['_key'] ) ) {
			$defaults[ (string) $default['_key'] ] = $default;
		}
	}

	echo '<div class="almazaya-group" data-group="' . esc_attr( $gid ) . '" data-label="' . esc_attr( $label ) . '">';
	echo '<input type="hidden" name="almazaya_group_present[' . esc_attr( $gid ) . ']" value="1">';
	echo '<input type="hidden" class="almazaya-group__reset-flag" name="almazaya_group_reset[' . esc_attr( $gid ) . ']" value="" disabled>';
	echo '<div class="almazaya-group__head"><span class="almazaya-group__title">' . esc_html( $title ) . '</span>';
	echo '<span class="almazaya-group__count" data-count>' . esc_html( sprintf( '%d item', count( $items ) ) ) . '</span>';
	echo '<span class="almazaya-group__actions">';
	echo '<button type="button" class="button almazaya-add">+ ' . esc_html( $label ) . '</button>';
	echo '<button type="button" class="button-link almazaya-group-reset" title="' . esc_attr__( 'Kembalikan seluruh daftar ke konten asli', 'almazaya' ) . '">' . esc_html__( 'Asli', 'almazaya' ) . '</button>';
	echo '</span>';
	echo '<span class="almazaya-group__note" hidden>' . esc_html__( 'Daftar akan dikembalikan ke konten asli saat halaman disimpan.', 'almazaya' ) . '</span>';
	echo '</div>';
	echo '<div class="almazaya-items">';

	foreach ( $items as $index => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$key      = isset( $item['_key'] ) ? (string) $item['_key'] : '';
		$defaults_for = isset( $defaults[ $key ] ) ? $defaults[ $key ] : array();
		almazaya_render_group_item( $group, $item, $index, $defaults_for );
	}

	echo '</div>';

	$prototype = array( '_key' => '' );
	foreach ( $group['fields'] as $field ) {
		$prototype[ (string) $field['id'] ] = isset( $field['value'] ) ? $field['value'] : '';
	}

	echo '<template class="almazaya-item-template">';
	almazaya_render_group_item( $group, $prototype, '__i__', array(), true );
	echo '</template>';
	echo '</div>';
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

	if ( empty( $manifest['fields'] ) && empty( $manifest['groups'] ) ) {
		echo '<p>' . esc_html__( 'Data konten halaman tidak ditemukan. Jalankan ulang generator tema.', 'almazaya' ) . '</p>';
		return;
	}

	$saved = get_post_meta( $post->ID, '_almazaya_fields', true );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$groups = isset( $manifest['groups'] ) && is_array( $manifest['groups'] ) ? $manifest['groups'] : array();
	$by_section = array();

	foreach ( $manifest['fields'] as $field ) {
		$section = isset( $field['section'] ) ? (int) $field['section'] : -1;
		$order   = isset( $field['order'] ) ? (int) $field['order'] : 0;
		$by_section[ $section ][] = array( 'kind' => 'field', 'order' => $order, 'field' => $field );
	}

	foreach ( $groups as $group ) {
		$section = isset( $group['section'] ) ? (int) $group['section'] : -1;
		$order   = isset( $group['order'] ) ? (int) $group['order'] : 0;
		$by_section[ $section ][] = array( 'kind' => 'group', 'order' => $order, 'group' => $group );
	}

	foreach ( $by_section as &$entries ) {
		usort(
			$entries,
			function ( $a, $b ) {
				return $a['order'] <=> $b['order'];
			}
		);
	}
	unset( $entries );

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
	echo '<span class="almazaya-fields__count">' . esc_html( sprintf( '%d isian, %d koleksi', count( $manifest['fields'] ), count( $groups ) ) ) . '</span>';
	echo '<button type="button" class="button" data-action="expand">' . esc_html__( 'Buka semua', 'almazaya' ) . '</button>';
	echo '<button type="button" class="button" data-action="collapse">' . esc_html__( 'Tutup semua', 'almazaya' ) . '</button>';
	echo '<a class="button" href="' . esc_url( get_permalink( $post ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Lihat halaman', 'almazaya' ) . '</a>';
	echo '</div>';
	echo '<p class="almazaya-fields__intro">' . esc_html__( 'Ubah teks, foto, dan tautan di bawah. “Asli” mengembalikan satu isian ke konten yang disetujui. Bagian berulang (slide, program, mitra, destinasi, fasilitas, FAQ) bisa ditambah, dihapus, diduplikat, dan diurutkan.', 'almazaya' ) . '</p>';

	$has_ppdb_link = false;
	foreach ( $manifest['fields'] as $check_field ) {
		if ( ! empty( $check_field['ppdb_link'] ) ) {
			$has_ppdb_link = true;
			break;
		}
	}
	foreach ( $groups as $check_group ) {
		if ( $has_ppdb_link ) {
			break;
		}
		foreach ( isset( $check_group['fields'] ) ? $check_group['fields'] : array() as $check_field ) {
			if ( ! empty( $check_field['ppdb_link'] ) ) {
				$has_ppdb_link = true;
				break;
			}
		}
	}

	if ( $has_ppdb_link ) {
		echo '<p class="almazaya-fields__ppdb">' . esc_html__( 'Tautan pendaftaran PPDB diatur dari satu tempat agar semua tombol mengikuti alamat yang sama.', 'almazaya' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=almazaya-content-ppdb-link' ) ) . '">' . esc_html__( 'Buka Link Formulir PPDB', 'almazaya' ) . '</a></p>';
	}

	echo '<p class="almazaya-fields__empty" hidden>' . esc_html__( 'Tidak ada field yang cocok.', 'almazaya' ) . '</p>';

	$section_meta = array();
	foreach ( $manifest['sections'] as $section ) {
		$section_meta[ (int) $section['id'] ] = $section;
	}

	foreach ( $by_section as $section_id => $entries ) {
		$meta     = isset( $section_meta[ $section_id ] ) ? $section_meta[ $section_id ] : array( 'title' => 'Lainnya', 'subtitle' => '' );
		$title    = isset( $meta['title'] ) && '' !== $meta['title'] ? $meta['title'] : 'Lainnya';
		$subtitle = isset( $meta['subtitle'] ) ? $meta['subtitle'] : '';
		$count    = 0;

		foreach ( $entries as $entry ) {
			$count += 'group' === $entry['kind'] ? 1 : 1;
		}

		echo '<details class="almazaya-section" data-section="' . esc_attr( $section_id ) . '"' . ( $section_id === $open_section ? ' open' : '' ) . '>';
		echo '<summary><span class="almazaya-section__title">' . esc_html( $title ) . '</span>';
		if ( '' !== $subtitle ) {
			echo ' <span class="almazaya-section__subtitle">' . esc_html( $subtitle ) . '</span>';
		}
		echo ' <span class="almazaya-section__count">' . esc_html( sprintf( '%d isian', $count ) ) . '</span></summary>';
		echo '<div class="almazaya-section__body">';

		foreach ( $entries as $entry ) {
			if ( 'group' === $entry['kind'] ) {
				almazaya_render_group_box( $post, $entry['group'], $saved );
				continue;
			}

			$field   = $entry['field'];
			$id      = (string) $field['id'];
			$default = isset( $field['value'] ) ? (string) $field['value'] : '';
			$value   = array_key_exists( $id, $saved ) ? (string) $saved[ $id ] : $default;

			if ( ! empty( $field['ppdb_link'] ) ) {
				continue;
			}

			almazaya_render_field_row(
				$field,
				$value,
				'almazaya_field[' . $id . ']',
				'almazaya-field-' . $id,
				$default,
				array_key_exists( $id, $saved )
			);
		}

		echo '</div></details>';
	}

	echo '</div>';
}

/**
 * Does one submitted repeat item still match the approved item?
 *
 * @param array $item    Submitted item.
 * @param array $default Approved item.
 * @return bool
 */
function almazaya_group_item_is_default( $item, $default ) {
	foreach ( $default as $key => $value ) {
		if ( ! array_key_exists( $key, $item ) || (string) $item[ $key ] !== (string) $value ) {
			return false;
		}
	}

	foreach ( $item as $key => $value ) {
		if ( ! array_key_exists( $key, $default ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Is a whole repeat group still at its approved default?
 *
 * @param array $group Group manifest.
 * @param array $items Submitted items.
 * @return bool
 */
function almazaya_group_is_default( $group, $items ) {
	$defaults = isset( $group['items'] ) && is_array( $group['items'] )
		? array_values( $group['items'] )
		: array();

	if ( count( $items ) !== count( $defaults ) ) {
		return false;
	}

	foreach ( $items as $index => $item ) {
		if ( ! is_array( $item ) || ! almazaya_group_item_is_default( $item, $defaults[ $index ] ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Sanitize one submitted repeat group into full item arrays.
 *
 * Items are stored in full (not only changed fields) because staff can add,
 * remove and reorder them.
 *
 * @param array $group     Group manifest.
 * @param array $raw_items Submitted items.
 * @return array
 */
function almazaya_prepare_group_items( $group, $raw_items ) {
	$fields = array();

	foreach ( isset( $group['fields'] ) ? $group['fields'] : array() as $field ) {
		if ( ! empty( $field['id'] ) ) {
			$fields[ (string) $field['id'] ] = $field;
		}
	}

	// Approved defaults are per item, not per shared field definition.
	$defaults_by_key = array();

	foreach ( isset( $group['items'] ) && is_array( $group['items'] ) ? $group['items'] : array() as $default_item ) {
		if ( is_array( $default_item ) && isset( $default_item['_key'] ) ) {
			$defaults_by_key[ (string) $default_item['_key'] ] = $default_item;
		}
	}

	$items = array();
	$used  = array();

	foreach ( array_values( is_array( $raw_items ) ? $raw_items : array() ) as $raw_item ) {
		if ( ! is_array( $raw_item ) ) {
			continue;
		}

		$key = isset( $raw_item['_key'] ) && is_string( $raw_item['_key'] ) ? $raw_item['_key'] : '';
		$key = preg_replace( '/[^A-Za-z0-9_-]/', '', $key );

		if ( '' === $key ) {
			$key = 'item-' . ( count( $items ) + 1 );
		}

		$base = $key;
		$n    = 2;

		while ( isset( $used[ $key ] ) ) {
			$key = $base . '-' . $n;
			$n++;
		}

		$used[ $key ] = true;

		$item     = array( '_key' => $key );
		$defaults = isset( $defaults_by_key[ $key ] ) ? $defaults_by_key[ $key ] : array();

		foreach ( $fields as $fid => $field ) {
			$default = array_key_exists( $fid, $defaults )
				? (string) $defaults[ $fid ]
				: ( isset( $field['value'] ) ? (string) $field['value'] : '' );
			$input   = isset( $raw_item[ $fid ] ) && is_string( $raw_item[ $fid ] )
				? str_replace( array( "\r\n", "\r" ), "\n", $raw_item[ $fid ] )
				: $default;

			$cmp          = $field;
			$cmp['value'] = $default;

			if ( almazaya_field_is_default( $cmp, $input ) ) {
				$item[ $fid ] = $default;
				continue;
			}

			$clean = almazaya_sanitize_field_value( $field, $input );
			$type  = isset( $field['type'] ) ? $field['type'] : 'text';

			// Empty image, link or label would break the item; keep the
			// approved value instead.
			if ( in_array( $type, array( 'image', 'url', 'attr' ), true ) && '' === $clean ) {
				$clean = $default;
			}

			if ( almazaya_field_is_default( $cmp, $clean ) ) {
				$item[ $fid ] = $default;
				continue;
			}

			$item[ $fid ] = $clean;
		}

		$items[] = $item;
	}

	return $items;
}

/**
 * Save one repeat group without touching the page's other content.
 *
 * @param int   $post_id   Page ID.
 * @param array $group     Group manifest.
 * @param array $raw_items Submitted items.
 * @param bool  $reset     Whether to discard overrides for this group.
 * @return bool
 */
function almazaya_update_group( $post_id, $group, $raw_items, $reset = false ) {
	$gid = isset( $group['id'] ) ? (string) $group['id'] : '';

	if ( '' === $gid ) {
		return false;
	}

	$saved = get_post_meta( $post_id, '_almazaya_fields', true );

	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	if ( $reset ) {
		unset( $saved[ $gid ] );
	} else {
		$items = almazaya_prepare_group_items( $group, $raw_items );

		if ( almazaya_group_is_default( $group, $items ) ) {
			unset( $saved[ $gid ] );
		} else {
			$saved[ $gid ] = $items;
		}
	}

	if ( $saved ) {
		update_post_meta( $post_id, '_almazaya_fields', $saved );
	} else {
		delete_post_meta( $post_id, '_almazaya_fields' );
	}

	return true;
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

	if ( empty( $manifest['fields'] ) && empty( $manifest['groups'] ) ) {
		return;
	}

	$raw = isset( $_POST['almazaya_field'] ) && is_array( $_POST['almazaya_field'] )
		? wp_unslash( $_POST['almazaya_field'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		: array();

	$saved = array();

	foreach ( $manifest['fields'] as $field ) {
		$id = isset( $field['id'] ) ? (string) $field['id'] : '';

		if ( '' === $id || ! empty( $field['ppdb_link'] ) || ! array_key_exists( $id, $raw ) || ! is_string( $raw[ $id ] ) ) {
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

	// Repeat groups: every group posts its items as an ordered list. Items are
	// stored in full (not only changed fields) because staff can add, remove
	// and reorder them.
	$group_raw = isset( $_POST['almazaya_group'] ) && is_array( $_POST['almazaya_group'] )
		? wp_unslash( $_POST['almazaya_group'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		: array();
	$group_present = isset( $_POST['almazaya_group_present'] ) && is_array( $_POST['almazaya_group_present'] )
		? wp_unslash( $_POST['almazaya_group_present'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		: array();
	$group_reset = isset( $_POST['almazaya_group_reset'] ) && is_array( $_POST['almazaya_group_reset'] )
		? wp_unslash( $_POST['almazaya_group_reset'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		: array();

	$groups = isset( $manifest['groups'] ) && is_array( $manifest['groups'] ) ? $manifest['groups'] : array();

	foreach ( $groups as $group ) {
		$gid = isset( $group['id'] ) ? (string) $group['id'] : '';

		if ( '' === $gid || empty( $group_present[ $gid ] ) ) {
			continue;
		}

		// "Asli" on the group header discards every change in this list.
		if ( ! empty( $group_reset[ $gid ] ) ) {
			continue;
		}

		$raw_items = isset( $group_raw[ $gid ] ) && is_array( $group_raw[ $gid ] )
			? $group_raw[ $gid ]
			: array();

		$items = almazaya_prepare_group_items( $group, $raw_items );

		if ( almazaya_group_is_default( $group, $items ) ) {
			unset( $saved[ $gid ] );
			continue;
		}

		$saved[ $gid ] = $items;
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
	$page             = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$is_content_admin = 0 === strpos( $page, 'almazaya-content' );

	if ( ! $is_content_admin ) {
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
