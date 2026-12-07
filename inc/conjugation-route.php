<?php
/**
 * صرف فعل — the part of the conjugation tool every request carries.
 *
 * Only what a page that is NOT the tool can need: the slug (the rewrite rules
 * in functions.php), zandi_is_conjugation() (functions.php asks it on every
 * request), the addresses, the noindex switch and the sitemap list (core's
 * sitemap, on a sitemap request). And the loader.
 *
 * The tool itself — the data, the tables, the page state, the head, the
 * template and the assets — is inc/conjugation.php, and zandi_conjugation_maybe_load()
 * requires it on `parse_request` only for a /conjugation/ address. The owner
 * asked on 7 December 2026 that it «doesn't load with the actual website»;
 * this split is how that is kept. Do not move a function here unless a page
 * outside the tool has to call it, and do not require inc/conjugation.php
 * from anywhere else. tests/test-conjugation.php fails if a request for
 * another page loads it.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================
 * 1. The route
 * ====================================================================== */

/**
 * The slug the tool answers on.
 *
 * @return string
 */
function zandi_conjugation_slug() {
	return (string) apply_filters( 'zandi_conjugation_slug', 'conjugation' );
}

/**
 * Whether the current request is any conjugation page.
 *
 * @return bool
 */
function zandi_is_conjugation() {
	return (bool) get_query_var( 'zandi_conjugation' );
}

/**
 * The verb segment of the address, decoded, or ''.
 *
 * WordPress hands the rewrite capture over percent-encoded or decoded
 * depending on which of its two matches succeeded — the dictionary's note.
 *
 * @return string
 */
function zandi_conjugation_request_path() {
	$path = wp_unslash( (string) get_query_var( 'zandi_conj_verb' ) );

	if ( false !== strpos( $path, '%' ) ) {
		$path = rawurldecode( $path );
	}

	return zandi_dictionary_clean_query( $path );
}

/**
 * The address segment for a verb: «se lever» → se-lever, «s’appeler» →
 * s-appeler, anything else → itself.
 *
 * A space or a curly apostrophe in an address is percent-encoded into
 * something nobody can read or type, and these are the only two a verb in the
 * data contains. No other verb in the data starts with «se-» or «s-», which
 * tests/test-conjugation.php checks, so the mapping is one-to-one.
 *
 * @param string $verb Verb.
 * @return string
 */
function zandi_conjugation_path( $verb ) {
	$verb = (string) $verb;

	if ( 0 === strpos( $verb, 'se ' ) ) {
		return 'se-' . substr( $verb, 3 );
	}

	if ( 0 === strpos( $verb, 's’' ) ) {
		return 's-' . substr( $verb, strlen( 's’' ) );
	}

	return $verb;
}

/**
 * The verb an address segment names: the inverse of zandi_conjugation_path().
 *
 * @param string $path Address segment.
 * @return string
 */
function zandi_conjugation_verb_of_path( $path ) {
	$path = (string) $path;

	if ( 0 === strpos( $path, 'se-' ) ) {
		return 'se ' . substr( $path, 3 );
	}

	if ( 0 === strpos( $path, 's-' ) ) {
		return 's’' . substr( $path, 2 );
	}

	return $path;
}

/**
 * The URL of the tool, or of one verb.
 *
 * `add_query_arg()` does not urlencode (CLAUDE.md), so the plain-permalink
 * branch builds its query string by hand with rawurlencode().
 *
 * @param string $verb Verb, or '' for the front page.
 * @return string
 */
function zandi_conjugation_url( $verb = '' ) {
	$segment = '' === (string) $verb ? '' : zandi_conjugation_path( $verb );

	if ( zandi_pretty_permalinks() ) {
		return home_url( '/' . zandi_conjugation_slug() . '/' . ( '' === $segment ? '' : rawurlencode( $segment ) . '/' ) );
	}

	return home_url( '/?zandi_conjugation=1' . ( '' === $segment ? '' : '&zandi_conj_verb=' . rawurlencode( $segment ) ) );
}

/**
 * Whether the tool is hidden from search engines.
 *
 * False: the owner's word on 6 December 2026 was «google should be able to
 * find everything», and a page per verb is what people find by searching
 * «صرف فعل prendre». Return true from the filter to hide the whole tool.
 * A search, a «which verb?» page and a miss are noindex whatever this says.
 *
 * @return bool
 */
function zandi_conjugation_noindex() {
	return (bool) apply_filters( 'zandi_conjugation_noindex', false );
}

/* =========================================================================
 * 2. The sitemap list
 * ====================================================================== */

/**
 * Every verb's address, most common first, for the sitemap.
 *
 * Reads the suggestion list — the one file that holds every verb in order —
 * and only when a sitemap is requested.
 *
 * @return string[]
 */
function zandi_conjugation_sitemap_urls() {
	if ( zandi_conjugation_noindex() ) {
		return array();
	}

	$path = get_theme_file_path( 'assets/conjugation/verbs.json' );

	if ( ! is_readable( $path ) ) {
		return array();
	}

	$urls = array( zandi_conjugation_url() );

	foreach ( (array) json_decode( (string) file_get_contents( $path ), true ) as $verb ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local theme file.
		$urls[] = zandi_conjugation_url( (string) $verb );
	}

	return $urls;
}

/* =========================================================================
 * 3. The loader
 * ====================================================================== */

/**
 * Loads the tool. Safe to call twice.
 *
 * @return void
 */
function zandi_conjugation_load() {
	require_once get_theme_file_path( 'inc/conjugation.php' );
}

/**
 * Loads the tool for a /conjugation/ request and for nothing else.
 *
 * `parse_request` is the first moment the address is known — the rewrite
 * rules and zandi_parse_request() (priority 10) have both set the query var
 * by now — and it comes before every hook inc/conjugation.php registers:
 * `wp`, `template_redirect`, `template_include`, `wp_enqueue_scripts`,
 * `wp_head` and `document_title_parts`.
 *
 * @param WP $wp The request.
 * @return void
 */
function zandi_conjugation_maybe_load( $wp ) {
	if ( is_object( $wp ) && ! empty( $wp->query_vars['zandi_conjugation'] ) ) {
		zandi_conjugation_load();
	}
}
add_action( 'parse_request', 'zandi_conjugation_maybe_load', 20 );
