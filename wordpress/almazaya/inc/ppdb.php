<?php
/**
 * PPDB registration link setting.
 *
 * One URL drives every registration button in the header, footer, mobile
 * menu, home page and PPDB page (Indonesian and English). Leaves the previous
 * PSB portal as the default until staff paste a Google Form link.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Approved default registration URL.
 *
 * @return string
 */
function almazaya_ppdb_default_url() {
	return 'https://psb.almazayaislamicschool.sch.id';
}

/**
 * Current registration URL (Google Form when configured).
 *
 * @return string
 */
function almazaya_ppdb_form_url() {
	$url = get_option( 'almazaya_ppdb_form_url', '' );
	$url = is_string( $url ) ? trim( $url ) : '';

	if ( '' === $url ) {
		return almazaya_ppdb_default_url();
	}

	$clean = esc_url_raw( $url, array( 'http', 'https' ) );

	return '' !== $clean ? $clean : almazaya_ppdb_default_url();
}

/**
 * Swap the default registration URL in static chrome markup.
 *
 * @param string $html Markup.
 * @return string
 */
function almazaya_ppdb_replace_url( $html ) {
	$url = almazaya_ppdb_form_url();

	if ( $url === almazaya_ppdb_default_url() ) {
		return $html;
	}

	return str_replace( almazaya_ppdb_default_url(), esc_url( $url ), $html );
}
