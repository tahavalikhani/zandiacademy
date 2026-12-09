<?php
/**
 * What the site says about itself to machines: the academy and Shima.
 *
 * COMMAND LINE ONLY. The theme directory is served over HTTP, so every file in
 * it has to assume a stranger can request it. `php tests/test-seo.php` runs it;
 * a browser gets nothing.
 *
 * Search engines and AI assistants match a business across sites by name. On
 * 9 December 2026 the owner found that ChatGPT recommends other academies and
 * not this one, so the academy's node now carries its Latin name and Shima's,
 * and is printed on every course and section page rather than on the homepage
 * alone. This file holds that in place, and holds the other half of the same
 * rule: nothing in the markup that is not on a page — no address, no phone, no
 * rating nobody gave.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

require __DIR__ . '/wp-stub.php';

set_error_handler(
	function ( $no, $str, $file, $line ) {
		throw new ErrorException( $str . ' — ' . basename( $file ) . ':' . $line, 0, $no, $file, $line );
	}
);

if ( ! class_exists( 'Walker_Nav_Menu' ) ) {
	class Walker_Nav_Menu {}
}

function is_front_page() { return ! empty( $GLOBALS['stub_front_page'] ); }
function is_singular() { return false; }
function get_query_template( $type ) { return ''; }
function status_header( $code ) {}
function nocache_headers() {}

$GLOBALS['stub_logged_in'] = false;
$GLOBALS['stub_is_admin']  = false;

// functions.php for the routing helpers, the same way test-conversation.php loads it.
$zandi_src = file_get_contents( ZANDI_THEME . '/functions.php' );
$zandi_src = preg_replace( '/^require_once get_theme_file_path\(.*$/m', '', $zandi_src );

foreach ( array( 'zandi_course_url', 'zandi_is_rtl', 'zandi_pretty_permalinks', 'zandi_section_url' ) as $zandi_dupe ) {
	$zandi_src = preg_replace( '/^function\s+' . $zandi_dupe . '\b/m', 'function _stubbed_' . $zandi_dupe, $zandi_src );
}

eval( '?>' . $zandi_src );

foreach ( array( 'content', 'courses', 'icons', 'template-tags', 'seo' ) as $zandi_file ) {
	require ZANDI_THEME . '/inc/' . $zandi_file . '.php';
}

$pass = 0;
$fail = 0;

function check_true( $label, $got ) {
	global $pass, $fail;
	if ( $got ) { ++$pass; echo "  ok   $label\n"; return; }
	++$fail; echo "  FAIL $label\n";
}

/**
 * The JSON-LD graph a page prints, decoded. Null when it is not valid JSON.
 */
function seo_graph( $front, $vars ) {
	$GLOBALS['stub_front_page'] = $front;
	$GLOBALS['stub_query_vars'] = $vars;

	ob_start();
	zandi_schema_head();
	$html = ob_get_clean();

	if ( ! preg_match( '#<script type="application/ld\+json">(.*?)</script>#s', $html, $m ) ) {
		return null;
	}

	$data = json_decode( $m[1], true );

	return isset( $data['@graph'] ) ? $data['@graph'] : null;
}

function seo_nodes_of( $graph, $type ) {
	return array_values(
		array_filter(
			(array) $graph,
			function ( $node ) use ( $type ) {
				return isset( $node['@type'] ) && $type === $node['@type'];
			}
		)
	);
}

/** Every key anywhere in a decoded graph, nested ones included. */
function seo_keys( $data, &$keys = array() ) {
	foreach ( (array) $data as $key => $value ) {
		if ( is_string( $key ) ) {
			$keys[ $key ] = true;
		}
		if ( is_array( $value ) ) {
			seo_keys( $value, $keys );
		}
	}
	return $keys;
}

$org_id = home_url( '/#organization' );

echo "\n— The homepage names the academy and Shima —\n";

$home = seo_graph( true, array() );
check_true( 'the homepage prints valid JSON-LD', is_array( $home ) );

$orgs = seo_nodes_of( $home, 'EducationalOrganization' );
$org  = isset( $orgs[0] ) ? $orgs[0] : array();

check_true( 'one academy node', 1 === count( $orgs ) );
check_true( 'its name is the Persian one', isset( $org['name'] ) && 'آکادمی زندی' === $org['name'] );
check_true( 'it is also «Zandi Academy»', in_array( 'Zandi Academy', (array) ( isset( $org['alternateName'] ) ? $org['alternateName'] : array() ), true ) );
check_true( 'it says what it teaches', in_array( 'French language', (array) ( isset( $org['knowsAbout'] ) ? $org['knowsAbout'] : array() ), true ) );

$founder = isset( $org['founder'] ) ? $org['founder'] : array();
$contact = zandi_contact();

check_true( 'the founder is a Person', isset( $founder['@type'] ) && 'Person' === $founder['@type'] );
check_true( '… named شیما زندی', isset( $founder['name'] ) && 'شیما زندی' === $founder['name'] );
check_true( '… and Shima Zandi, as on her Instagram', isset( $founder['alternateName'] ) && 'Shima Zandi' === $founder['alternateName'] );
check_true( '… who teaches French', isset( $founder['jobTitle'] ) && 'مدرس زبان فرانسه' === $founder['jobTitle'] );
check_true( '… whose profile is the one zandi_contact() holds', isset( $founder['sameAs'] ) && array( $contact['instagram'] ) === $founder['sameAs'] );
check_true( '… and who works for the academy', isset( $founder['worksFor']['@id'] ) && $org_id === $founder['worksFor']['@id'] );

echo "\n— Facts only —\n";

$keys = seo_keys( $home );
foreach ( array( 'telephone', 'address', 'email', 'aggregateRating', 'review', 'foundingDate', 'numberOfEmployees' ) as $zandi_key ) {
	check_true( "no «{$zandi_key}» — the site states none", ! isset( $keys[ $zandi_key ] ) );
}

echo "\n— Every course page says who teaches it —\n";

foreach ( zandi_courses_data() as $zandi_course ) {
	if ( zandi_course_is_draft( $zandi_course['slug'] ) ) {
		continue;
	}

	$graph   = seo_graph( false, array( 'zandi_course' => $zandi_course['slug'] ) );
	$courses = seo_nodes_of( $graph, 'Course' );
	$orgs    = seo_nodes_of( $graph, 'EducationalOrganization' );
	$by      = isset( $courses[0]['provider']['@id'] ) ? $courses[0]['provider']['@id'] : '';

	check_true(
		"/courses/{$zandi_course['slug']}/: the provider it names is on the page",
		1 === count( $courses ) && 1 === count( $orgs ) && $org_id === $by && $org_id === $orgs[0]['@id']
	);
}

echo "\n— And so does every section page —\n";

foreach ( array_keys( zandi_sections() ) as $zandi_slug ) {
	$graph = seo_graph( false, array( 'zandi_section' => $zandi_slug ) );
	check_true( "/{$zandi_slug}/ carries the academy once", 1 === count( seo_nodes_of( $graph, 'EducationalOrganization' ) ) );
}

echo "\n— Pages that are neither print none —\n";

check_true( 'a page with no course or section prints no academy node', null === seo_graph( false, array() ) );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
