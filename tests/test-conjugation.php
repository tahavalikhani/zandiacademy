<?php
/**
 * /conjugation/: the rebuilt tables against Wiktionary, lookups, redirects,
 * every view rendered, and the promises about speed.
 *
 * COMMAND LINE ONLY. The theme directory is served over HTTP, so every file in
 * it has to assume a stranger can request it. `php tests/test-conjugation.php`
 * runs it; a browser gets nothing.
 *
 * It runs against the REAL data in inc/data/conjugation/, and against
 * tests/fixtures/conjugation-sample.json — Wiktionary's ORIGINAL tables for 65
 * verbs, written by tools/conjugation/build.py before anything was compacted.
 * So the first section proves the PHP rebuild (pronouns, compound tenses)
 * produces exactly what Wiktionary printed, not merely what the build script
 * thinks it printed.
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

// Core functions the shared stub does not carry.
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function status_header( $code ) { $GLOBALS['stub_status'] = $code; }
function wp_kses( $html, $allowed ) { return $html; }
function tag_escape( $tag ) { return preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $tag ) ); }
function get_header() {}
function get_footer() {}
function __return_true() { return true; }
function zandi_asset_version( $path = '' ) { return '1'; }
function wp_enqueue_style( $handle ) { $GLOBALS['stub_enqueued'][] = $handle; }
function wp_enqueue_script( $handle ) { $GLOBALS['stub_enqueued'][] = $handle; }

require ZANDI_THEME . '/inc/content.php';
require ZANDI_THEME . '/inc/icons.php';
require ZANDI_THEME . '/inc/template-tags.php';
require ZANDI_THEME . '/inc/dictionary.php';
// Only the part every request carries. The tool itself is loaded below, by
// its own loader, the way a /conjugation/ request loads it.
require ZANDI_THEME . '/inc/conjugation-route.php';

$pass = 0;
$fail = 0;

function check( $label, $got, $want ) {
	global $pass, $fail;
	if ( $got === $want ) { ++$pass; echo "  ok   $label\n"; return; }
	++$fail; echo "  FAIL $label\n       got:  " . var_export( $got, true ) . "\n       want: " . var_export( $want, true ) . "\n";
}

function check_true( $label, $got ) {
	check( $label, (bool) $got, true );
}

/**
 * Sets up a request the way the rewrite rules would.
 *
 * @param string $path Verb segment of the address ('' for none).
 * @param array  $get  Query string.
 */
function visit( $path = '', $get = array() ) {
	$GLOBALS['stub_query_vars'] = array( 'zandi_conjugation' => '1' );

	if ( '' !== $path ) {
		$GLOBALS['stub_query_vars']['zandi_conj_verb'] = $path;
	}

	$_GET = $get;
	unset( $GLOBALS['stub_redirect'], $GLOBALS['stub_status'] );
}

/**
 * Runs the redirect hook and returns where it sent the visitor, or ''.
 */
function redirect_target() {
	try {
		zandi_conjugation_redirect();
	} catch ( Zandi_Stub_Redirect $r ) {
		return $GLOBALS['stub_redirect'];
	}

	return '';
}

/**
 * Renders the whole template and returns the markup.
 */
function render() {
	ob_start();
	include ZANDI_THEME . '/template-conjugation.php';

	return ob_get_clean();
}

/**
 * Prints the head and returns it.
 */
function head() {
	ob_start();
	zandi_conjugation_head();

	return ob_get_clean();
}

/**
 * Every verb in the data.
 *
 * @return string[]
 */
function all_verbs() {
	$out = array();

	foreach ( glob( ZANDI_THEME . '/inc/data/conjugation/v/*.json' ) as $path ) {
		foreach ( array_keys( json_decode( file_get_contents( $path ), true ) ) as $verb ) {
			$out[] = (string) $verb;
		}
	}

	return $out;
}

/**
 * Whether a hook was registered, by callback name.
 */
function hooked( $hook, $callback ) {
	foreach ( array_merge( (array) ( $GLOBALS['stub_actions'] ?? array() ), array_map( function ( $f ) use ( $hook ) { return array( $hook, $f[0] ); }, (array) ( $GLOBALS['stub_filters'][ $hook ] ?? array() ) ) ) as $entry ) {
		if ( $entry[0] === $hook && $entry[1] === $callback ) {
			return true;
		}
	}

	return false;
}

echo "Loaded only for /conjugation/ — the owner's «lazy load it»\n";
check( 'every other page carries only the address part', function_exists( 'zandi_conjugation_table' ) || function_exists( 'zandi_conj_read' ) || function_exists( 'zandi_conjugation_head' ), false );
check_true( 'which knows the address and the sitemap', function_exists( 'zandi_conjugation_url' ) && function_exists( 'zandi_conjugation_sitemap_urls' ) && function_exists( 'zandi_is_conjugation' ) );
check_true( 'and puts its loader on parse_request', hooked( 'parse_request', 'zandi_conjugation_maybe_load' ) );
zandi_conjugation_maybe_load( (object) array( 'query_vars' => array( 'pagename' => 'about' ) ) );
zandi_conjugation_maybe_load( (object) array( 'query_vars' => array() ) );
zandi_conjugation_maybe_load( (object) array( 'query_vars' => array( 'zandi_dictionary' => '1' ) ) );
check( 'the homepage, a page, the dictionary: the tool is not loaded', function_exists( 'zandi_conjugation_table' ), false );
check( 'and none of its hooks exist', hooked( 'template_redirect', 'zandi_conjugation_redirect' ) || hooked( 'wp_enqueue_scripts', 'zandi_conjugation_assets' ) || hooked( 'wp_head', 'zandi_conjugation_head' ) || hooked( 'template_include', 'zandi_conjugation_template' ), false );
zandi_conjugation_maybe_load( (object) array( 'query_vars' => array( 'zandi_conjugation' => '1', 'zandi_conj_verb' => 'prendre' ) ) );
check_true( 'a /conjugation/ request loads it', function_exists( 'zandi_conjugation_table' ) );
check_true( 'and its hooks, every one after parse_request', hooked( 'template_redirect', 'zandi_conjugation_redirect' ) && hooked( 'wp', 'zandi_conjugation_status' ) && hooked( 'wp_enqueue_scripts', 'zandi_conjugation_assets' ) && hooked( 'wp_head', 'zandi_conjugation_head' ) && hooked( 'template_include', 'zandi_conjugation_template' ) && hooked( 'document_title_parts', 'zandi_conjugation_title' ) );
$functions_php = file_get_contents( ZANDI_THEME . '/functions.php' );
check_true( 'functions.php requires the address part and never the tool', false !== strpos( $functions_php, "inc/conjugation-route.php'" ) && false === strpos( $functions_php, "inc/conjugation.php'" ) );
$requirers = array();
foreach ( array_merge( glob( ZANDI_THEME . '/*.php' ), glob( ZANDI_THEME . '/inc/*.php' ), glob( ZANDI_THEME . '/template-parts/*/*.php' ) ) as $file ) {
	if ( preg_match( "#(require|include)(_once)?\\s*\\(?[^;]*inc/conjugation\\.php#", file_get_contents( $file ) ) ) {
		$requirers[] = str_replace( ZANDI_THEME . '/', '', $file );
	}
}
check( 'nothing but the loader requires the tool', $requirers, array( 'inc/conjugation-route.php' ) );

echo "\nThe data is installed\n";
$meta = zandi_conj_read( 'meta' );
check_true( 'meta.json reads', zandi_conj_available() );
check_true( 'thousands of verbs — not only the dictionary\'s 375', $meta['counts']['verbs'] > 4000 );
check( 'the common list starts where French does', array_slice( $meta['common'], 0, 2 ), array( 'avoir', 'être' ) );
check_true( 'and lists reflexive verbs too', in_array( 's’appeler', $meta['reflexive'], true ) );
check( 'a shard name cannot climb out', zandi_conj_read( 'v', '../' ), array() );
check( 'nor can a kind', zandi_conj_read( '../inc', 'pr' ), array() );

$verbs = all_verbs();
check( 'the shards hold every counted verb', count( $verbs ), (int) $meta['counts']['verbs'] );

echo "\nThe rebuild is Wiktionary's table, row for row\n";
$fixture = json_decode( file_get_contents( ZANDI_THEME . '/tests/fixtures/conjugation-sample.json' ), true );
check_true( 'the fixture holds a real sample', count( $fixture ) > 50 );

$bad = array();

foreach ( $fixture as $verb => $original ) {
	$table = zandi_conjugation_table( $verb );

	if ( null === $table ) {
		$bad[] = $verb . ': missing';
		continue;
	}

	if ( array_keys( $original ) != array_keys( $table ) && count( array_diff_key( $original, $table ) + array_diff_key( $table, $original ) ) ) {
		$bad[] = $verb . ': tenses ' . implode( ',', array_keys( array_diff_key( $original, $table ) + array_diff_key( $table, $original ) ) );
		continue;
	}

	foreach ( $original as $tense => $rows ) {
		if ( $rows !== $table[ $tense ] ) {
			$bad[] = $verb . ' ' . $tense . ': ' . json_encode( $table[ $tense ], JSON_UNESCAPED_UNICODE ) . ' ≠ ' . json_encode( $rows, JSON_UNESCAPED_UNICODE );
		}
	}
}
check( 'every fixture verb, every tense, every pronoun and form', array_slice( $bad, 0, 5 ), array() );

// The shapes the fixture exists to cover, by name.
$t = zandi_conjugation_table( 'aller' );
check( 'être verbs agree in the plural', array( $t['passe_compose'][0], $t['passe_compose'][3] ), array( array( 'je', 'suis allé' ), array( 'nous', 'sommes allés' ) ) );
$t = zandi_conjugation_table( 'avoir' );
check( 'elision before a vowel', $t['present'][0], array( 'j’', 'ai' ) );
check( 'subjunctive pronouns', array( $t['subjonctif'][0], $t['subjonctif'][2] ), array( array( 'que j’', 'aie' ), array( 'qu’il/elle/on', 'ait' ) ) );
check( 'no pronoun in the imperative', $t['imperatif'][0], array( '', 'aie' ) );
$t = zandi_conjugation_table( 'habiter' );
check( 'a mute h elides', $t['present'][0], array( 'j’', 'habite' ) );
$t = zandi_conjugation_table( 'haïr' );
check( 'an aspirate h does not', $t['present'][0], array( 'je', 'hais' ) );
$t = zandi_conjugation_table( 'se lever' );
check( 'a reflexive verb', array( $t['present'][0], $t['passe_compose'][3] ), array( array( 'je me', 'lève' ), array( 'nous nous', 'sommes levés' ) ) );
check_true( 'and has no impératif passé', ! isset( $t['imperatif_passe'] ) );
$t = zandi_conjugation_table( 's’appeler' );
check( 'a reflexive verb that elides', $t['present'][0], array( 'je m’', 'appelle' ) );
$t = zandi_conjugation_table( 'falloir' );
check( 'an impersonal verb', array( $t['present'], $t['subjonctif'], $t['passe_compose'] ), array( array( array( 'il', 'faut' ) ), array( array( 'qu’il', 'faille' ) ), array( array( 'il', 'a fallu' ) ) ) );
check_true( 'with no imperative', ! isset( $t['imperatif'] ) );
$t = zandi_conjugation_table( 'se parler' );
check( 'an invariable participle is shown as Wiktionary has it', $t['passe_compose'][3], array( 'nous nous', 'sommes parlé' ) );
if ( zandi_conj_record( 'évoluer' ) ) {
	$t = zandi_conjugation_table( 'évoluer' );
	check( 'Wiktionary\'s «que je évolue» comes out elided', $t['subjonctif'][0], array( 'que j’', 'évolue' ) );
}

echo "\nEvery verb renders whole\n";
$broken  = array();
$persons = array();

foreach ( $verbs as $verb ) {
	$table = zandi_conjugation_table( $verb );

	if ( ! $table || ! isset( $table['present'], $table['passe_compose'] ) ) {
		$broken[] = $verb;
		continue;
	}

	$impersonal = ! empty( zandi_conj_record( $verb )['i'] );

	foreach ( $table as $tense => $rows ) {
		$want = $impersonal ? 1 : ( 0 === strpos( $tense, 'imperatif' ) ? 3 : 6 );

		if ( count( $rows ) !== $want ) {
			$broken[] = $verb . ' ' . $tense;
		}

		foreach ( $rows as $row ) {
			if ( '' === $row[1] ) {
				$broken[] = $verb . ' ' . $tense . ' empty';
			}
		}
	}
}
check( 'every verb has a present, a passé composé and full tenses', array_slice( $broken, 0, 5 ), array() );

echo "\nAddresses\n";
check( 'a verb', zandi_conjugation_url( 'prendre' ), 'https://example.test/conjugation/prendre/' );
check( 'accents are encoded', zandi_conjugation_url( 'être' ), 'https://example.test/conjugation/%C3%AAtre/' );
check( 'a reflexive verb reads as words', zandi_conjugation_url( 'se lever' ), 'https://example.test/conjugation/se-lever/' );
check( 'an elided one too', zandi_conjugation_url( 's’appeler' ), 'https://example.test/conjugation/s-appeler/' );
check( 'the front page', zandi_conjugation_url(), 'https://example.test/conjugation/' );
$GLOBALS['stub_options']['permalink_structure'] = '';
check( '«ساده» permalinks fall back to a query string', zandi_conjugation_url( 'se lever' ), 'https://example.test/?zandi_conjugation=1&zandi_conj_verb=se-lever' );
unset( $GLOBALS['stub_options']['permalink_structure'] );

$clash = array();
$seen  = array();
foreach ( $verbs as $verb ) {
	$path = zandi_conjugation_path( $verb );
	if ( zandi_conjugation_verb_of_path( $path ) !== $verb || isset( $seen[ $path ] ) ) {
		$clash[] = $verb;
	}
	$seen[ $path ] = true;
}
check( 'every verb has one address, and the address names it back', array_slice( $clash, 0, 5 ), array() );

$misfiled = array();
foreach ( glob( ZANDI_THEME . '/inc/data/conjugation/v/*.json' ) as $path ) {
	foreach ( array_keys( json_decode( file_get_contents( $path ), true ) ) as $verb ) {
		// Filed by the BASE verb's key, in a two- or three-letter shard.
		if ( zandi_conj_shard( 'v', zandi_dict_norm_fr( zandi_conjugation_base( (string) $verb ) ) ) !== basename( $path, '.json' ) ) {
			$misfiled[] = $verb;
		}
	}
}
check( 'every verb filed where PHP looks', array_slice( $misfiled, 0, 5 ), array() );
check_true( 'a reflexive verb sits beside its base', array_key_exists( 'se lever', zandi_conj_read( 'v', zandi_conj_shard( 'v', 'lever' ) ) ) );

// Every typed form is filed where PHP looks too: walk each form shard and ask
// the lookup for one form of each row.
$lost = array();
foreach ( glob( ZANDI_THEME . '/inc/data/conjugation/f/*.json' ) as $path ) {
	foreach ( json_decode( file_get_contents( $path ), true ) as $row ) {
		$form = strtok( $row[1], ' ' );
		if ( ! in_array( $row[0], zandi_conj_verbs_of_form( $form ), true ) ) {
			$lost[] = $form . ' → ' . $row[0];
		}
	}
}
check( 'every typed form filed where PHP looks', array_slice( $lost, 0, 5 ), array() );
check_true( 'a split group is read from its three-letter shard', in_array( 'revenir', zandi_conj_verbs_by_key( 'revenir' ), true ) && 'rev' === zandi_conj_shard( 'v', 'revenir' ) );

echo "\nLookups\n";
check( 'a verb as spelled', zandi_conj_resolve( 'prendre' ), array( 'type' => 'verb', 'verb' => 'prendre' ) );
check( 'without accents', zandi_conj_resolve( 'etre' ), array( 'type' => 'verb', 'verb' => 'être' ) );
check( 'in capitals', zandi_conj_resolve( 'Être' ), array( 'type' => 'verb', 'verb' => 'être' ) );
check( 'a form', zandi_conj_resolve( 'prends' ), array( 'type' => 'form', 'verb' => 'prendre', 'from' => 'prends' ) );
check( 'a form typed without its accent', zandi_conj_resolve( 'etais' ), array( 'type' => 'form', 'verb' => 'être', 'from' => 'etais' ) );
check( 'a form two verbs share', zandi_conj_resolve( 'suis' ), array( 'type' => 'choices', 'verbs' => array( 'être', 'suivre' ) ) );
check( 'a reflexive verb typed with a plain apostrophe', zandi_conj_resolve( "s'appeler" ), array( 'type' => 'verb', 'verb' => 's’appeler' ) );
check( 'nothing', zandi_conj_resolve( 'xyzzyq' ), array( 'type' => 'none' ) );
check( 'Persian is not French', zandi_conj_resolve( 'رفتن' ), array( 'type' => 'none' ) );
check_true( 'a miss still offers the verb it starts like', in_array( 'prendre', zandi_conj_suggestions( 'prendrionsx' ), true ) );

echo "\nRedirects\n";
visit( '', array( 'q' => 'prends' ) );
check( 'a search for a form goes to its verb, saying so', redirect_target(), 'https://example.test/conjugation/prendre/?from=prends' );
visit( '', array( 'q' => 'etre' ) );
check( 'a search for a verb goes to it', redirect_target(), 'https://example.test/conjugation/%C3%AAtre/' );
visit( '', array( 'q' => 'suis' ) );
check( 'a search two verbs fit stays to ask', redirect_target(), '' );
visit( 'etre' );
check( 'an address without accents is moved to the verb', redirect_target(), 'https://example.test/conjugation/%C3%AAtre/' );
visit( 'se lever' );
check( 'a reflexive address with a space is moved to the hyphen', redirect_target(), 'https://example.test/conjugation/se-lever/' );
visit( 'prendre' );
check( 'the verb\'s own address stays', redirect_target(), '' );
visit( 'se-lever' );
check( 'so does a reflexive one', redirect_target(), '' );
visit( 'xyzzyq' );
check( 'a miss stays', redirect_target(), '' );
zandi_conjugation_status();
check( 'and answers 404', isset( $GLOBALS['stub_status'] ) ? $GLOBALS['stub_status'] : null, 404 );
visit( '', array( 'q' => 'xyzzyq' ) );
zandi_conjugation_status();
check( 'a search miss is not a 404 — the page is the search', isset( $GLOBALS['stub_status'] ) ? $GLOBALS['stub_status'] : null, null );

echo "\nThe pages\n";
visit();
$html = render();
check_true( 'the front page lists the common verbs', false !== strpos( $html, 'href="https://example.test/conjugation/faire/"' ) );
check_true( 'and the reflexive ones', false !== strpos( $html, 'href="https://example.test/conjugation/s-appeler/"' ) );
check_true( 'and says how many, in Persian digits', false !== strpos( $html, zandi_fa_number( (int) $meta['counts']['verbs'] ) ) );
check_true( 'the credit line is on every page — the licence requires it', false !== strpos( $html, 'creativecommons.org/licenses/by-sa/4.0' ) );
check_true( 'the suggestion list is a static file, versioned', false !== strpos( $html, 'data-verbs="https://example.test/assets/conjugation/verbs.json?ver=' ) );
check_true( 'controls that need JS ship hidden', 3 === preg_match_all( '/class="conj-(suggest|accents)"[^>]*hidden|class="conj-search__hint"/', $html ) );

visit( 'prendre' );
$html = render();
check_true( 'a verb page renders its table', false !== strpos( $html, '<b class="conj-row__form">prends</b>' ) );
check( 'every tense is on the page', substr_count( $html, 'class="conj-tense"' ), 16 );
// The owner's choice of three (7 December 2026): the seven tenses taught in
// class open, the other nine folded under «زمان‌های دیگر».
$parts = explode( '<details class="conj-more"', $html, 2 );
check( 'seven tenses open', substr_count( $parts[0], 'class="conj-tense"' ), 7 );
check( 'nine behind «زمان‌های دیگر», closed', array( substr_count( $parts[1], 'class="conj-tense"' ), 0 === strpos( $parts[1], '>' ) ), array( 9, true ) );

visit( 'prendre' );
$html = render();
check_true( 'the verb is the heading', (bool) preg_match( '#<h1 class="conj-verb__title">.*?<span class="conj-verb__word" lang="fr" dir="ltr">prendre</span>#s', $html ) );
check_true( 'its forms read left to right', false !== strpos( $html, '<ul class="conj-rows" dir="ltr" lang="fr">' ) );
check_true( 'its facts are shown', false !== strpos( $html, '>pris</dd>' ) && false !== strpos( $html, '>avoir</dd>' ) && false !== strpos( $html, '>en prenant</dd>' ) );
check_true( 'and its group', false !== strpos( $html, 'گروه سوم، بی‌قاعده' ) );
check_true( 'the listen button ships hidden', (bool) preg_match( '/<button class="conj-listen" type="button" data-say="prendre" hidden>/', $html ) );
check_true( 'no meaning anywhere — conjugation only', false === strpos( $html, 'dict-sense' ) && false === strpos( $html, 'معنی' ) );
check_true( 'no «with être» note on an avoir verb', false === strpos( $html, 'با être صرف می‌شه' ) );

visit( 'prendre', array( 'from' => 'prends' ) );
$html = render();
check( 'a searched form is marked where it appears: je, tu, and the imperative', substr_count( $html, 'conj-row is-match' ), 3 );
check_true( 'and the page says what happened', false !== strpos( $html, 'conj-note is-match' ) );
visit( 'prendre', array( 'from' => 'mange' ) );
check_true( 'a «from» that is not a form of the verb is ignored', false === strpos( render(), 'is-match' ) );
visit( 'prendre', array( 'from' => 'prîmes' ) );
check_true( 'a form only in the closed tenses opens them', false !== strpos( render(), '<details class="conj-more" open>' ) );

visit( 'aller' );
check_true( 'an être verb says its participle agrees', false !== strpos( render(), 'اسم مفعول با فاعل مطابقت' ) );
visit( 'se-parler' );
check_true( 'but not one whose participle does not', false === strpos( render(), 'اسم مفعول با فاعل مطابقت' ) );
visit( 'falloir' );
check_true( 'an impersonal verb says so', false !== strpos( render(), 'این فعل فقط با' ) );
visit( 'prendre' );
check_true( 'and an avoir verb says neither', false === strpos( render(), 'اسم مفعول با فاعل مطابقت' ) && false === strpos( render(), 'این فعل فقط با' ) );
visit( 'lever' );
check_true( 'a verb links its reflexive form', false !== strpos( render(), 'href="https://example.test/conjugation/se-lever/"' ) );
visit( 'se-lever' );
check_true( 'and back', false !== strpos( render(), 'href="https://example.test/conjugation/lever/"' ) );

visit( 'xyzzyq' );
$html = render();
check_true( 'a miss is still the tool, with its search box', false !== strpos( $html, 'این فعل رو پیدا نکردیم' ) && false !== strpos( $html, 'class="conj-search"' ) );
visit( '', array( 'q' => 'suis' ) );
$html = render();
check_true( 'a search two verbs fit offers both', false !== strpos( $html, '/conjugation/%C3%AAtre/' ) && false !== strpos( $html, '/conjugation/suivre/' ) );

echo "\nHead\n";
visit( 'prendre' );
$head = head();
check_true( 'a verb page is indexable', false === strpos( $head, 'noindex' ) );
check_true( 'with its own canonical', false !== strpos( $head, '<link rel="canonical" href="https://example.test/conjugation/prendre/">' ) );
check( 'and its own title', zandi_conjugation_title( array( 'title' => '' ) )['title'], 'صرف فعل prendre در همه‌ی زمان‌ها' );
visit( 'prendre', array( 'from' => 'prends' ) );
check_true( 'a «from» page points at the verb', false !== strpos( head(), 'href="https://example.test/conjugation/prendre/"' ) );
visit( 'xyzzyq' );
check_true( 'a miss is noindex', false !== strpos( head(), 'noindex' ) );
visit( '', array( 'q' => 'suis' ) );
check_true( 'so is a «which verb?» page', false !== strpos( head(), 'noindex' ) );
$GLOBALS['stub_filters']['zandi_conjugation_noindex'] = array( array( '__return_true', 1 ) );
visit( 'prendre' );
check_true( 'the one switch hides the whole tool', false !== strpos( head(), 'noindex' ) );
check( 'and empties its sitemap', zandi_conjugation_sitemap_urls(), array() );
unset( $GLOBALS['stub_filters']['zandi_conjugation_noindex'] );
$urls = zandi_conjugation_sitemap_urls();
check( 'the sitemap lists the front page and every verb', count( $urls ), count( $verbs ) + 1 );
check( 'most common first', array_slice( $urls, 0, 3 ), array( 'https://example.test/conjugation/', 'https://example.test/conjugation/avoir/', 'https://example.test/conjugation/%C3%AAtre/' ) );

echo "\nSpeed: nothing here can slow another page\n";
$GLOBALS['stub_enqueued']   = array();
$GLOBALS['stub_query_vars'] = array();
zandi_conjugation_assets();
check( 'no stylesheet or script anywhere else', $GLOBALS['stub_enqueued'], array() );
visit( 'prendre' );
zandi_conjugation_assets();
check( 'and both on its own pages', $GLOBALS['stub_enqueued'], array( 'zandi-conjugation', 'zandi-conjugation' ) );

$code = '';
foreach ( array_merge( array( 'inc/conjugation.php', 'template-conjugation.php', 'assets/js/conjugation.js' ), array_map( function ( $p ) { return substr( $p, strlen( ZANDI_THEME ) + 1 ); }, glob( ZANDI_THEME . '/template-parts/conjugation/*.php' ) ) ) as $file ) {
	$code .= file_get_contents( ZANDI_THEME . '/' . $file );
}
check_true( 'no request to another server', ! preg_match( '/wp_remote_|curl_|file_get_contents\(\s*[\'"]https?:/', $code ) );
check_true( 'no cookie, so every page is page-cacheable', ! preg_match( '/setcookie|\$_COOKIE|document\.cookie|localStorage/', $code ) );
check_true( 'no database query', ! preg_match( '/\$wpdb|WP_Query|get_posts\(/', $code ) );

$largest = 0;
foreach ( glob( ZANDI_THEME . '/inc/data/conjugation/v/*.json' ) as $path ) {
	$largest = max( $largest, filesize( $path ) );
}
foreach ( glob( ZANDI_THEME . '/inc/data/conjugation/f/*.json' ) as $path ) {
	$largest = max( $largest, filesize( $path ) );
}
// build.py's SHARD_LIMIT. A page decodes the whole file, so this is the
// ceiling on what one lookup costs.
check_true( 'the largest shard a page reads is under 100 KB (' . round( $largest / 1024 ) . ' KB)', $largest <= 100 * 1024 );

echo "\n" . $pass . ' passed, ' . $fail . " failed\n";
exit( $fail ? 1 : 0 );
