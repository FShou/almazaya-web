<?php
/**
 * Country list and map coordinates for overseas destinations.
 *
 * Coordinates are lat/lng from the public country dataset used by the previous
 * theme, projected into the 1000x480 SVG world map. The five destinations
 * already in the approved design keep their hand-tuned coordinates so choosing
 * the same country never shifts them.
 *
 * @package AlMazaya
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Countries available in the destination picker.
 *
 * @return array<string, array{0:string,1:string,2:float|int,3:float|int}>
 */
function almazaya_overseas_countries() {
	return array(
		'AF' => array( 'Afganistan', 'Afghanistan', 33, 65 ),
		'ZA' => array( 'Afrika Selatan', 'South Africa', -29, 24 ),
		'AL' => array( 'Albania', 'Albania', 41, 20 ),
		'DZ' => array( 'Aljazair', 'Algeria', 28, 3 ),
		'US' => array( 'Amerika Serikat', 'United States', 38, -97 ),
		'AD' => array( 'Andorra', 'Andorra', 42.5, 1.5 ),
		'AO' => array( 'Angola', 'Angola', -12.5, 18.5 ),
		'AI' => array( 'Anguilla', 'Anguilla', 18.25, -63.1667 ),
		'AQ' => array( 'Antarktika', 'Antarctica', -90, 0 ),
		'AG' => array( 'Antigua dan Barbuda', 'Antigua and Barbuda', 17.05, -61.8 ),
		'SA' => array( 'Arab Saudi', 'Saudi Arabia', 25, 45 ),
		'AR' => array( 'Argentina', 'Argentina', -34, -64 ),
		'AM' => array( 'Armenia', 'Armenia', 40, 45 ),
		'AW' => array( 'Aruba', 'Aruba', 12.5, -69.9667 ),
		'AU' => array( 'Australia', 'Australia', -27, 133 ),
		'AT' => array( 'Austria', 'Austria', 47.3333, 13.3333 ),
		'AZ' => array( 'Azerbaijan', 'Azerbaijan', 40.5, 47.5 ),
		'BS' => array( 'Bahama', 'Bahamas', 24.25, -76 ),
		'BH' => array( 'Bahrain', 'Bahrain', 26, 50.55 ),
		'BD' => array( 'Bangladesh', 'Bangladesh', 24, 90 ),
		'BB' => array( 'Barbados', 'Barbados', 13.1667, -59.5333 ),
		'NL' => array( 'Belanda', 'Netherlands', 52.5, 5.75 ),
		'BQ' => array( 'Belanda Karibia', 'Caribbean Netherlands', 12.18, -68.25 ),
		'BY' => array( 'Belarus', 'Belarus', 53, 28 ),
		'BE' => array( 'Belgia', 'Belgium', 50.8333, 4 ),
		'BZ' => array( 'Belize', 'Belize', 17.25, -88.75 ),
		'BJ' => array( 'Benin', 'Benin', 9.5, 2.25 ),
		'BM' => array( 'Bermuda', 'Bermuda', 32.3333, -64.75 ),
		'BT' => array( 'Bhutan', 'Bhutan', 27.5, 90.5 ),
		'BO' => array( 'Bolivia', 'Bolivia', -17, -65 ),
		'BA' => array( 'Bosnia dan Herzegovina', 'Bosnia and Herzegovina', 44, 18 ),
		'BW' => array( 'Botswana', 'Botswana', -22, 24 ),
		'BR' => array( 'Brasil', 'Brazil', -10, -55 ),
		'BN' => array( 'Brunei', 'Brunei', 4.5, 114.6667 ),
		'BG' => array( 'Bulgaria', 'Bulgaria', 43, 25 ),
		'BF' => array( 'Burkina Faso', 'Burkina Faso', 13, -2 ),
		'BI' => array( 'Burundi', 'Burundi', -3.5, 30 ),
		'TD' => array( 'Cad', 'Chad', 15, 19 ),
		'CZ' => array( 'Ceko', 'Czechia', 49.75, 15.5 ),
		'CL' => array( 'Cile', 'Chile', -30, -71 ),
		'CW' => array( 'Curaçao', 'Curaçao', 12.1167, -68.9333 ),
		'CI' => array( 'Côte d’Ivoire', 'Ivory Coast', 8, -5 ),
		'DK' => array( 'Denmark', 'Denmark', 56, 10 ),
		'DM' => array( 'Dominika', 'Dominica', 15.4167, -61.3333 ),
		'EC' => array( 'Ekuador', 'Ecuador', -2, -77.5 ),
		'SV' => array( 'El Salvador', 'El Salvador', 13.8333, -88.9167 ),
		'ER' => array( 'Eritrea', 'Eritrea', 15, 39 ),
		'EE' => array( 'Estonia', 'Estonia', 59, 26 ),
		'ET' => array( 'Etiopia', 'Ethiopia', 8, 38 ),
		'FJ' => array( 'Fiji', 'Fiji', -18, 175 ),
		'PH' => array( 'Filipina', 'Philippines', 13, 122 ),
		'FI' => array( 'Finlandia', 'Finland', 64, 26 ),
		'GA' => array( 'Gabon', 'Gabon', -1, 11.75 ),
		'GM' => array( 'Gambia', 'Gambia', 13.4667, -16.5667 ),
		'GE' => array( 'Georgia', 'Georgia', 42, 43.5 ),
		'GS' => array( 'Georgia Selatan & Kep. Sandwich Selatan', 'South Georgia', -54.5, -37 ),
		'GH' => array( 'Ghana', 'Ghana', 8, -2 ),
		'GI' => array( 'Gibraltar', 'Gibraltar', 36.1333, -5.35 ),
		'GD' => array( 'Grenada', 'Grenada', 12.1167, -61.6667 ),
		'GL' => array( 'Grinlandia', 'Greenland', 72, -40 ),
		'GP' => array( 'Guadeloupe', 'Guadeloupe', 16.25, -61.5833 ),
		'GU' => array( 'Guam', 'Guam', 13.4667, 144.7833 ),
		'GT' => array( 'Guatemala', 'Guatemala', 15.5, -90.25 ),
		'GG' => array( 'Guernsey', 'Guernsey', 49.4667, -2.5833 ),
		'GN' => array( 'Guinea', 'Guinea', 11, -10 ),
		'GQ' => array( 'Guinea Ekuatorial', 'Equatorial Guinea', 2, 10 ),
		'GW' => array( 'Guinea-Bissau', 'Guinea-Bissau', 12, -15 ),
		'GY' => array( 'Guyana', 'Guyana', 5, -59 ),
		'GF' => array( 'Guyana Prancis', 'French Guiana', 4, -53 ),
		'HT' => array( 'Haiti', 'Haiti', 19, -72.4167 ),
		'HN' => array( 'Honduras', 'Honduras', 15, -86.5 ),
		'HK' => array( 'Hong Kong DAK Tiongkok', 'Hong Kong', 22.267, 114.188 ),
		'HU' => array( 'Hungaria', 'Hungary', 47, 20 ),
		'IN' => array( 'India', 'India', 20, 77 ),
		'ID' => array( 'Indonesia', 'Indonesia', -5, 120 ),
		'GB' => array( 'Inggris Raya', 'United Kingdom', 54, -2 ),
		'IQ' => array( 'Irak', 'Iraq', 33, 44 ),
		'IR' => array( 'Iran', 'Iran', 32, 53 ),
		'IE' => array( 'Irlandia', 'Ireland', 53, -8 ),
		'IS' => array( 'Islandia', 'Iceland', 65, -18 ),
		'IL' => array( 'Israel', 'Israel', 31.47, 35.13 ),
		'IT' => array( 'Italia', 'Italy', 42.8333, 12.8333 ),
		'JM' => array( 'Jamaika', 'Jamaica', 18.25, -77.5 ),
		'JP' => array( 'Jepang', 'Japan', 36, 138 ),
		'DE' => array( 'Jerman', 'Germany', 51, 9 ),
		'JE' => array( 'Jersey', 'Jersey', 49.25, -2.1667 ),
		'DJ' => array( 'Jibuti', 'Djibouti', 11.5, 43 ),
		'NC' => array( 'Kaledonia Baru', 'New Caledonia', -21.5, 165.5 ),
		'KH' => array( 'Kamboja', 'Cambodia', 13, 105 ),
		'CM' => array( 'Kamerun', 'Cameroon', 6, 12 ),
		'CA' => array( 'Kanada', 'Canada', 60, -95 ),
		'KZ' => array( 'Kazakstan', 'Kazakhstan', 48, 68 ),
		'KE' => array( 'Kenya', 'Kenya', 1, 38 ),
		'AX' => array( 'Kepulauan Aland', 'Åland Islands', 60.1167, 19.9 ),
		'KY' => array( 'Kepulauan Cayman', 'Cayman Islands', 19.5, -80.5 ),
		'CC' => array( 'Kepulauan Cocos (Keeling)', 'Cocos (Keeling) Islands', -12.5, 96.8333 ),
		'CK' => array( 'Kepulauan Cook', 'Cook Islands', -21.2333, -159.7667 ),
		'FK' => array( 'Kepulauan Falkland', 'Falkland Islands', -51.75, -59 ),
		'FO' => array( 'Kepulauan Faroe', 'Faroe Islands', 62, -7 ),
		'MP' => array( 'Kepulauan Mariana Utara', 'Northern Mariana Islands', 15.2, 145.75 ),
		'MH' => array( 'Kepulauan Marshall', 'Marshall Islands', 9, 168 ),
		'NF' => array( 'Kepulauan Norfolk', 'Norfolk Island', -29.0333, 167.95 ),
		'PN' => array( 'Kepulauan Pitcairn', 'Pitcairn Islands', -25.0667, -130.1 ),
		'SB' => array( 'Kepulauan Solomon', 'Solomon Islands', -8, 159 ),
		'SJ' => array( 'Kepulauan Svalbard dan Jan Mayen', 'Svalbard and Jan Mayen', 78, 20 ),
		'UM' => array( 'Kepulauan Terluar A.S.', 'United States Minor Outlying Islands', 19.3, 166.6333 ),
		'TC' => array( 'Kepulauan Turks dan Caicos', 'Turks and Caicos Islands', 21.75, -71.5833 ),
		'VI' => array( 'Kepulauan Virgin Amerika Serikat', 'United States Virgin Islands', 18.35, -64.9333 ),
		'VG' => array( 'Kepulauan Virgin Britania Raya', 'British Virgin Islands', 18.4314, -64.6231 ),
		'WF' => array( 'Kepulauan Wallis dan Futuna', 'Wallis and Futuna', -13.3, -176.2 ),
		'KG' => array( 'Kirgistan', 'Kyrgyzstan', 41, 75 ),
		'KI' => array( 'Kiribati', 'Kiribati', 1.4167, 173 ),
		'CO' => array( 'Kolombia', 'Colombia', 4, -72 ),
		'KM' => array( 'Komoro', 'Comoros', -12.1667, 44.25 ),
		'CG' => array( 'Kongo - Brazzaville', 'Congo', -1, 15 ),
		'CD' => array( 'Kongo - Kinshasa', 'DR Congo', 0, 25 ),
		'KR' => array( 'Korea Selatan', 'South Korea', 37, 127.5 ),
		'KP' => array( 'Korea Utara', 'North Korea', 40, 127 ),
		'CR' => array( 'Kosta Rika', 'Costa Rica', 10, -84 ),
		'HR' => array( 'Kroasia', 'Croatia', 45.1667, 15.5 ),
		'CU' => array( 'Kuba', 'Cuba', 21.5, -80 ),
		'KW' => array( 'Kuwait', 'Kuwait', 29.5, 45.75 ),
		'LA' => array( 'Laos', 'Laos', 18, 105 ),
		'LV' => array( 'Latvia', 'Latvia', 57, 25 ),
		'LB' => array( 'Lebanon', 'Lebanon', 33.8333, 35.8333 ),
		'LS' => array( 'Lesotho', 'Lesotho', -29.5, 28.5 ),
		'LR' => array( 'Liberia', 'Liberia', 6.5, -9.5 ),
		'LY' => array( 'Libia', 'Libya', 25, 17 ),
		'LI' => array( 'Liechtenstein', 'Liechtenstein', 47.2667, 9.5333 ),
		'LT' => array( 'Lituania', 'Lithuania', 56, 24 ),
		'LU' => array( 'Luksemburg', 'Luxembourg', 49.75, 6.1667 ),
		'MG' => array( 'Madagaskar', 'Madagascar', -20, 47 ),
		'MO' => array( 'Makau DAK Tiongkok', 'Macau', 22.1667, 113.55 ),
		'MK' => array( 'Makedonia Utara', 'North Macedonia', 41.8333, 22 ),
		'MV' => array( 'Maladewa', 'Maldives', 3.25, 73 ),
		'MW' => array( 'Malawi', 'Malawi', -13.5, 34 ),
		'MY' => array( 'Malaysia', 'Malaysia', 2.5, 112.5 ),
		'ML' => array( 'Mali', 'Mali', 17, -4 ),
		'MT' => array( 'Malta', 'Malta', 35.8333, 14.5833 ),
		'MA' => array( 'Maroko', 'Morocco', 32, -5 ),
		'MQ' => array( 'Martinik', 'Martinique', 14.6667, -61 ),
		'MR' => array( 'Mauritania', 'Mauritania', 20, -12 ),
		'MU' => array( 'Mauritius', 'Mauritius', -20.2833, 57.55 ),
		'YT' => array( 'Mayotte', 'Mayotte', -12.8333, 45.1667 ),
		'MX' => array( 'Meksiko', 'Mexico', 23, -102 ),
		'EG' => array( 'Mesir', 'Egypt', 27, 30 ),
		'FM' => array( 'Mikronesia', 'Micronesia', 6.9167, 158.25 ),
		'MD' => array( 'Moldova', 'Moldova', 47, 29 ),
		'MC' => array( 'Monako', 'Monaco', 43.7333, 7.4 ),
		'MN' => array( 'Mongolia', 'Mongolia', 46, 105 ),
		'ME' => array( 'Montenegro', 'Montenegro', 42.5, 19.3 ),
		'MS' => array( 'Montserrat', 'Montserrat', 16.75, -62.2 ),
		'MZ' => array( 'Mozambik', 'Mozambique', -18.25, 35 ),
		'MM' => array( 'Myanmar (Burma)', 'Myanmar', 22, 98 ),
		'NA' => array( 'Namibia', 'Namibia', -22, 17 ),
		'NR' => array( 'Nauru', 'Nauru', -0.5333, 166.9167 ),
		'NP' => array( 'Nepal', 'Nepal', 28, 84 ),
		'NE' => array( 'Niger', 'Niger', 16, 8 ),
		'NG' => array( 'Nigeria', 'Nigeria', 10, 8 ),
		'NI' => array( 'Nikaragua', 'Nicaragua', 13, -85 ),
		'NU' => array( 'Niue', 'Niue', -19.0333, -169.8667 ),
		'NO' => array( 'Norwegia', 'Norway', 62, 10 ),
		'OM' => array( 'Oman', 'Oman', 21, 57 ),
		'PK' => array( 'Pakistan', 'Pakistan', 30, 70 ),
		'PW' => array( 'Palau', 'Palau', 7.5, 134.5 ),
		'PA' => array( 'Panama', 'Panama', 9, -80 ),
		'PG' => array( 'Papua Nugini', 'Papua New Guinea', -6, 147 ),
		'PY' => array( 'Paraguay', 'Paraguay', -23, -58 ),
		'PE' => array( 'Peru', 'Peru', -10, -76 ),
		'PL' => array( 'Polandia', 'Poland', 52, 20 ),
		'PF' => array( 'Polinesia Prancis', 'French Polynesia', -15, -140 ),
		'PT' => array( 'Portugal', 'Portugal', 39.5, -8 ),
		'FR' => array( 'Prancis', 'France', 46, 2 ),
		'PR' => array( 'Puerto Riko', 'Puerto Rico', 18.25, -66.5 ),
		'BV' => array( 'Pulau Bouvet', 'Bouvet Island', -54.4333, 3.4 ),
		'HM' => array( 'Pulau Heard dan Kepulauan McDonald', 'Heard Island and McDonald Islands', -53.1, 72.5167 ),
		'IM' => array( 'Pulau Man', 'Isle of Man', 54.25, -4.5 ),
		'CX' => array( 'Pulau Natal', 'Christmas Island', -10.5, 105.6667 ),
		'QA' => array( 'Qatar', 'Qatar', 25.5, 51.25 ),
		'CF' => array( 'Republik Afrika Tengah', 'Central African Republic', 7, 21 ),
		'DO' => array( 'Republik Dominika', 'Dominican Republic', 19, -70.6667 ),
		'RO' => array( 'Rumania', 'Romania', 46, 25 ),
		'RU' => array( 'Rusia', 'Russia', 60, 100 ),
		'RW' => array( 'Rwanda', 'Rwanda', -2, 30 ),
		'RE' => array( 'Réunion', 'Réunion', -21.15, 55.5 ),
		'EH' => array( 'Sahara Barat', 'Western Sahara', 24.5, -13 ),
		'BL' => array( 'Saint Barthélemy', 'Saint Barthélemy', 18.5, -63.4167 ),
		'SH' => array( 'Saint Helena', 'Saint Helena, Ascension and Tristan da Cunha', -15.95, -5.72 ),
		'KN' => array( 'Saint Kitts dan Nevis', 'Saint Kitts and Nevis', 17.3333, -62.75 ),
		'LC' => array( 'Saint Lucia', 'Saint Lucia', 13.8833, -60.9667 ),
		'MF' => array( 'Saint Martin', 'Saint Martin', 18.0833, -63.95 ),
		'PM' => array( 'Saint Pierre dan Miquelon', 'Saint Pierre and Miquelon', 46.8333, -56.3333 ),
		'VC' => array( 'Saint Vincent dan Grenadine', 'Saint Vincent and the Grenadines', 13.25, -61.2 ),
		'WS' => array( 'Samoa', 'Samoa', -13.5833, -172.3333 ),
		'AS' => array( 'Samoa Amerika', 'American Samoa', -14.3333, -170 ),
		'SM' => array( 'San Marino', 'San Marino', 43.7667, 12.4167 ),
		'ST' => array( 'Sao Tome dan Principe', 'São Tomé and Príncipe', 1, 7 ),
		'NZ' => array( 'Selandia Baru', 'New Zealand', -41, 174 ),
		'SN' => array( 'Senegal', 'Senegal', 14, -14 ),
		'RS' => array( 'Serbia', 'Serbia', 44, 21 ),
		'SC' => array( 'Seychelles', 'Seychelles', -4.5833, 55.6667 ),
		'SL' => array( 'Sierra Leone', 'Sierra Leone', 8.5, -11.5 ),
		'SG' => array( 'Singapura', 'Singapore', 1.3667, 103.8 ),
		'SX' => array( 'Sint Maarten', 'Sint Maarten', 18.0333, -63.05 ),
		'CY' => array( 'Siprus', 'Cyprus', 35, 33 ),
		'SK' => array( 'Slovakia', 'Slovakia', 48.6667, 19.5 ),
		'SI' => array( 'Slovenia', 'Slovenia', 46.1167, 14.8167 ),
		'SO' => array( 'Somalia', 'Somalia', 10, 49 ),
		'ES' => array( 'Spanyol', 'Spain', 40, -4 ),
		'LK' => array( 'Sri Lanka', 'Sri Lanka', 7, 81 ),
		'SD' => array( 'Sudan', 'Sudan', 15, 30 ),
		'SS' => array( 'Sudan Selatan', 'South Sudan', 7, 30 ),
		'SY' => array( 'Suriah', 'Syria', 35, 38 ),
		'SR' => array( 'Suriname', 'Suriname', 4, -56 ),
		'SE' => array( 'Swedia', 'Sweden', 62, 15 ),
		'CH' => array( 'Swiss', 'Switzerland', 47, 8 ),
		'TW' => array( 'Taiwan', 'Taiwan', 23.5, 121 ),
		'TJ' => array( 'Tajikistan', 'Tajikistan', 39, 71 ),
		'CV' => array( 'Tanjung Verde', 'Cape Verde', 16, -24 ),
		'TZ' => array( 'Tanzania', 'Tanzania', -6, 35 ),
		'TH' => array( 'Thailand', 'Thailand', 15, 100 ),
		'TL' => array( 'Timor Leste', 'Timor-Leste', -8.8333, 125.9167 ),
		'CN' => array( 'Tiongkok', 'China', 35, 105 ),
		'TG' => array( 'Togo', 'Togo', 8, 1.1667 ),
		'TK' => array( 'Tokelau', 'Tokelau', -9, -172 ),
		'TO' => array( 'Tonga', 'Tonga', -20, -175 ),
		'TT' => array( 'Trinidad dan Tobago', 'Trinidad and Tobago', 11, -61 ),
		'TN' => array( 'Tunisia', 'Tunisia', 34, 9 ),
		'TR' => array( 'Turki', 'Turkey', 39, 35 ),
		'TM' => array( 'Turkimenistan', 'Turkmenistan', 40, 60 ),
		'TV' => array( 'Tuvalu', 'Tuvalu', -8, 178 ),
		'UG' => array( 'Uganda', 'Uganda', 1, 32 ),
		'UA' => array( 'Ukraina', 'Ukraine', 49, 32 ),
		'AE' => array( 'Uni Emirat Arab', 'United Arab Emirates', 24, 54 ),
		'UY' => array( 'Uruguay', 'Uruguay', -33, -56 ),
		'UZ' => array( 'Uzbekistan', 'Uzbekistan', 41, 64 ),
		'VU' => array( 'Vanuatu', 'Vanuatu', -16, 167 ),
		'VA' => array( 'Vatikan', 'Vatican City', 41.9, 12.45 ),
		'VE' => array( 'Venezuela', 'Venezuela', 8, -66 ),
		'VN' => array( 'Vietnam', 'Vietnam', 16.1667, 107.8333 ),
		'IO' => array( 'Wilayah Inggris di Samudra Hindia', 'British Indian Ocean Territory', -6, 71.5 ),
		'PS' => array( 'Wilayah Palestina', 'Palestine', 31.9, 35.2 ),
		'TF' => array( 'Wilayah Selatan Perancis', 'French Southern and Antarctic Lands', -49.25, 69.167 ),
		'YE' => array( 'Yaman', 'Yemen', 15, 48 ),
		'JO' => array( 'Yordania', 'Jordan', 31, 36 ),
		'GR' => array( 'Yunani', 'Greece', 39, 22 ),
		'ZM' => array( 'Zambia', 'Zambia', -15, 30 ),
		'ZW' => array( 'Zimbabwe', 'Zimbabwe', -20, 30 ),
		'SZ' => array( 'eSwatini', 'Eswatini', -26.5, 31.5 ),
	);
}

/**
 * Existing hand-tuned map positions for destinations shipped in the design.
 *
 * @return array<string, array<string, string>>
 */
function almazaya_overseas_country_overrides() {
	return array(
		'SG' => array( 'x' => '788.3', 'y' => '283.4', 'lx' => '768.3', 'ly' => '271.4', 'anchor' => 'end' ),
		'JP' => array( 'x' => '881.0', 'y' => '160.4', 'lx' => '865.0', 'ly' => '147.4', 'anchor' => 'end' ),
		'MY' => array( 'x' => '804.6', 'y' => '274.5', 'lx' => '820.6', 'ly' => '258.5', 'anchor' => 'middle' ),
		'AU' => array( 'x' => '872.8', 'y' => '374.0', 'lx' => '872.8', 'ly' => '392.0', 'anchor' => 'middle' ),
		'TR' => array( 'x' => '596.9', 'y' => '154.4', 'lx' => '596.9', 'ly' => '134.4', 'anchor' => 'middle' ),
	);
}

/**
 * Flag emoji for a two-letter country code.
 *
 * @param string $code ISO code.
 * @return string
 */
function almazaya_overseas_flag( $code ) {
	$code = strtoupper( (string) $code );

	if ( 2 !== strlen( $code ) ) {
		return '';
	}

	$flag = '';

	for ( $i = 0; $i < 2; $i++ ) {
		$flag .= html_entity_decode( '&#' . ( 127397 + ord( $code[ $i ] ) ) . ';', ENT_QUOTES, 'UTF-8' );
	}

	return $flag;
}

/**
 * Find the selected country code for one destination item.
 *
 * @param array $item Destination item values.
 * @return string
 */
function almazaya_overseas_country_code_for_item( $item ) {
	$countries = almazaya_overseas_countries();
	$aliases   = array(
		'singapore' => 'SG',
		'japan'     => 'JP',
		'malaysia'  => 'MY',
		'australia' => 'AU',
		'turkey'    => 'TR',
	);

	$key = isset( $item['_key'] ) ? strtolower( (string) $item['_key'] ) : '';

	if ( isset( $aliases[ $key ] ) ) {
		return $aliases[ $key ];
	}

	if ( 2 === strlen( $key ) && isset( $countries[ strtoupper( $key ) ] ) ) {
		return strtoupper( $key );
	}

	$candidates = array();

	foreach ( array( 'd7', 't41', 't43' ) as $fid ) {
		if ( isset( $item[ $fid ] ) && '' !== trim( (string) $item[ $fid ] ) ) {
			$candidates[] = trim( wp_strip_all_tags( (string) $item[ $fid ] ) );
		}
	}

	foreach ( $candidates as $candidate ) {
		$clean = preg_replace( '/^[^\p{L}]+/u', '', $candidate );
		$clean = function_exists( 'mb_strtolower' ) ? mb_strtolower( $clean, 'UTF-8' ) : strtolower( $clean );

		foreach ( $countries as $code => $names ) {
			$idn = function_exists( 'mb_strtolower' ) ? mb_strtolower( $names[0], 'UTF-8' ) : strtolower( $names[0] );
			$en  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $names[1], 'UTF-8' ) : strtolower( $names[1] );

			if ( $clean === $idn || $clean === $en ) {
				return $code;
			}
		}
	}

	return '';
}
