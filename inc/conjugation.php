<?php
/**
 * صرف فعل — the French conjugation tool at /conjugation/.
 *
 * Conjugation only: no meanings, no translations. The owner asked for exactly
 * that on 7 December 2026 («just conjugation, not dictionary»), and it is what
 * lets this hold 5,244 verbs where the dictionary holds 375 — the dictionary
 * can only include a verb somebody translated into Persian.
 *
 * WHAT IT IS MADE OF
 *
 * French Wiktionary's conjugation tables, extracted and checked offline by
 * tools/conjugation/build.py and committed as small JSON shards under
 * inc/data/conjugation/. That README says what is in, what is left out and why.
 * Wiktionary is CC BY-SA: every page carries the credit line in
 * zandi_conjugation_copy(), and removing it is a licence breach.
 *
 * NOTHING HERE CALLS ANOTHER SERVER, AND NOTHING HERE SLOWS ANY OTHER PAGE
 *
 * The owner's condition, as with the dictionary: «I don't want the website
 * speed to be reduced». So:
 *
 *   - a verb page reads ONE verb shard (tens of KB) plus avoir's and être's for
 *     the compound tenses, all from disk, and renders. No database query, no
 *     outbound request.
 *   - pages set no cookie, so LiteSpeed caches every verb page like any other
 *     anonymous page; after the first visit PHP does not run at all.
 *   - the stylesheet and the script load on these pages and nowhere else.
 *   - suggestions while typing come from one static file,
 *     assets/conjugation/verbs.json, that the browser fetches straight from the
 *     web server, once, on the first keystroke. Typing never runs PHP.
 *   - pronunciation is the browser's own French voice; no audio host.
 *
 * WHAT THE PHP REBUILDS
 *
 * The data stores each verb's simple tenses without pronouns. The pronoun and
 * the eight compound tenses are rebuilt here, by zandi_conjugation_pronoun()
 * and zandi_conjugation_compound(). Both rules are the build script's, and the
 * build refuses to drop Wiktionary's original wherever the rule would differ
 * from it, so the rebuild is exact for every verb shipped.
 * tests/test-conjugation.php checks this file against Wiktionary's original
 * tables (tests/fixtures/conjugation-sample.json). Change a rule here and
 * change it in build.py, or that test fails.
 *
 * THE ROUTE
 *
 *   /conjugation/                   search box and the common verbs
 *   /conjugation/?q=prends          a search: redirects to the verb
 *   /conjugation/{verb}/            one verb's full conjugation
 *
 * A reflexive verb's address spells its pronoun with a hyphen:
 * /conjugation/se-lever/, /conjugation/s-appeler/ — see
 * zandi_conjugation_path().
 *
 * Declared in all three places in functions.php, with a query-string fallback
 * through zandi_conjugation_url(), and given a title filter below — the rules in
 * CLAUDE.md for every route.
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
 * 2. Reading the data
 *
 * One shard per lookup, decoded once per request. A shard is named by the
 * first two letters of the dictionary's own filing key (zandi_dict_fr_shard(),
 * which the build script imports too); a two-letter group the build found too
 * large is split by three letters and listed in meta.json — see
 * zandi_conj_shard(). The name is checked against a pattern before it reaches
 * the filesystem.
 *
 * A verb is filed by its BASE verb's key, so «se lever» lives beside «lever».
 * ====================================================================== */

/**
 * A reflexive verb's base: «se lever» → lever, «s’appeler» → appeler.
 * Anything else is its own base. Mirrors base_of() in build.py.
 *
 * @param string $verb Verb, as the data spells it.
 * @return string
 */
function zandi_conjugation_base( $verb ) {
	$verb = (string) $verb;

	if ( 0 === strpos( $verb, 'se ' ) ) {
		return substr( $verb, 3 );
	}

	if ( 0 === strpos( $verb, 's’' ) ) {
		return substr( $verb, strlen( 's’' ) );
	}

	return $verb;
}

/**
 * The shard a filing key lives in: two letters, or three where the build split
 * the two-letter group (meta.json's «split»). Mirrors shard3() in build.py.
 *
 * @param string $kind 'v' or 'f'.
 * @param string $key  Normalised key.
 * @return string
 */
function zandi_conj_shard( $kind, $key ) {
	$two  = zandi_dict_fr_shard( $key );
	$meta = zandi_conj_read( 'meta' );

	if ( empty( $meta['split'][ $kind ] ) || ! in_array( $two, (array) $meta['split'][ $kind ], true ) ) {
		return $two;
	}

	$three = function_exists( 'mb_substr' ) ? mb_substr( $key . '___', 0, 3, 'UTF-8' ) : substr( $key . '___', 0, 3 );
	$out   = '';

	foreach ( preg_split( '//u', $three, -1, PREG_SPLIT_NO_EMPTY ) as $char ) {
		$out .= ( $char >= 'a' && $char <= 'z' && 1 === strlen( $char ) ) ? $char : '_';
	}

	return $out;
}

/**
 * Reads one data file, memoised for the request.
 *
 * @param string $kind  'v' (verbs), 'f' (typed forms) or 'meta'.
 * @param string $shard Shard name ('' for meta).
 * @return array
 */
function zandi_conj_read( $kind, $shard = '' ) {
	static $cache = array();

	$id = $kind . '/' . $shard;

	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}

	$cache[ $id ] = array();

	if ( 'meta' === $kind ) {
		$relative = 'inc/data/conjugation/meta.json';
	} elseif ( in_array( $kind, array( 'v', 'f' ), true ) && preg_match( '/^[a-z_]{2,3}$/', $shard ) ) {
		$relative = 'inc/data/conjugation/' . $kind . '/' . $shard . '.json';
	} else {
		return $cache[ $id ];
	}

	$path = get_theme_file_path( $relative );

	if ( ! is_readable( $path ) ) {
		return $cache[ $id ];
	}

	$data = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local theme file.

	$cache[ $id ] = is_array( $data ) ? $data : array();

	return $cache[ $id ];
}

/**
 * Whether the data is installed at all.
 *
 * @return bool
 */
function zandi_conj_available() {
	$meta = zandi_conj_read( 'meta' );

	return ! empty( $meta['counts']['verbs'] );
}

/**
 * The stored record for exactly this verb, or null.
 *
 * @param string $verb Verb, as the data spells it.
 * @return array|null
 */
function zandi_conj_record( $verb ) {
	$verb = (string) $verb;

	if ( '' === $verb ) {
		return null;
	}

	$key   = zandi_dict_norm_fr( zandi_conjugation_base( $verb ) );
	$shard = zandi_conj_read( 'v', zandi_conj_shard( 'v', $key ) );

	return isset( $shard[ $verb ] ) ? (array) $shard[ $verb ] : null;
}

/**
 * The verbs filed under the same key as a typed word: «etre» → être,
 * «pecher» → pécher and pêcher.
 *
 * @param string $text Word as typed.
 * @return string[]
 */
function zandi_conj_verbs_by_key( $text ) {
	$key = zandi_dict_norm_fr( $text );

	if ( '' === $key ) {
		return array();
	}

	// Filed by the base's key: «se lever» is in «lever»'s shard.
	$base = preg_replace( "/^(se |s')/", '', $key );
	$out  = array();

	foreach ( array_keys( zandi_conj_read( 'v', zandi_conj_shard( 'v', $base ) ) ) as $verb ) {
		if ( zandi_dict_norm_fr( (string) $verb ) === $key ) {
			$out[] = (string) $verb;
		}
	}

	return $out;
}

/**
 * The verbs a typed form belongs to, most common first: «prends» → prendre,
 * «suis» → être, suivre.
 *
 * A form shard is a list of [verb, "form form form"] rows, so this is one
 * string search per verb — see build.py for why.
 *
 * @param string $text Form as typed.
 * @return string[]
 */
function zandi_conj_verbs_of_form( $text ) {
	$key = zandi_dict_norm_fr( $text );

	if ( '' === $key || false !== strpos( $key, ' ' ) ) {
		return array();
	}

	$out = array();

	foreach ( zandi_conj_read( 'f', zandi_conj_shard( 'f', $key ) ) as $row ) {
		if ( false !== strpos( ' ' . $row[1] . ' ', ' ' . $key . ' ' ) ) {
			$out[] = (string) $row[0];
		}
	}

	return $out;
}

/**
 * Where a typed word should go.
 *
 * @param string $query Word as typed.
 * @return array{type:string,verb?:string,verbs?:string[],from?:string}
 *               type is 'verb' (one verb, by its own spelling or by its key),
 *               'form' (a form of one verb), 'choices' or 'none'.
 */
function zandi_conj_resolve( $query ) {
	$query = zandi_dictionary_clean_query( $query );

	if ( '' === $query || zandi_dict_is_persian( $query ) ) {
		return array( 'type' => 'none' );
	}

	if ( zandi_conj_record( $query ) ) {
		return array(
			'type' => 'verb',
			'verb' => $query,
		);
	}

	$by_key  = zandi_conj_verbs_by_key( $query );
	$by_form = array_values( array_diff( zandi_conj_verbs_of_form( $query ), $by_key ) );
	$all     = array_merge( $by_key, $by_form );

	if ( 1 === count( $all ) ) {
		return $by_key
			? array(
				'type' => 'verb',
				'verb' => $all[0],
			)
			: array(
				'type' => 'form',
				'verb' => $all[0],
				'from' => $query,
			);
	}

	return $all
		? array(
			'type'  => 'choices',
			'verbs' => $all,
		)
		: array( 'type' => 'none' );
}

/**
 * A few verbs that start like the query, for a page that found nothing.
 *
 * Reads the same static list the browser uses, shortening the query until
 * something matches, so «prendrions» still offers prendre. Runs only on a
 * miss, never on a verb page.
 *
 * @param string $query Word as typed.
 * @param int    $limit How many.
 * @return string[]
 */
function zandi_conj_suggestions( $query, $limit = 8 ) {
	$key  = zandi_dict_norm_fr( $query );
	$path = get_theme_file_path( 'assets/conjugation/verbs.json' );

	if ( '' === $key || ! is_readable( $path ) ) {
		return array();
	}

	$verbs  = (array) json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local theme file.
	$keys   = array_map( 'zandi_dict_norm_fr', $verbs );
	$out    = array();
	$length = function_exists( 'mb_strlen' ) ? mb_strlen( $key ) : strlen( $key );

	for ( $cut = $length; $cut >= 2 && ! $out; $cut-- ) {
		$prefix = function_exists( 'mb_substr' ) ? mb_substr( $key, 0, $cut ) : substr( $key, 0, $cut );

		foreach ( $keys as $i => $verb_key ) {
			if ( 0 === strpos( $verb_key, $prefix ) ) {
				$out[] = (string) $verbs[ $i ];

				if ( count( $out ) >= $limit ) {
					break;
				}
			}
		}
	}

	return $out;
}

/* =========================================================================
 * 3. The table — rebuilt from the stored simple tenses
 *
 * MUST MATCH tools/conjugation/build.py: SIMPLE, COMPOUND, pronoun(),
 * compound(). tests/test-conjugation.php holds this to Wiktionary's originals.
 * ====================================================================== */

/**
 * The simple tenses, in the order a record's "s" list stores them.
 *
 * @return string[]
 */
function zandi_conjugation_simple_tenses() {
	return array( 'present', 'imparfait', 'futur', 'conditionnel', 'subjonctif', 'imperatif', 'passe_simple', 'subjonctif_imparfait' );
}

/**
 * Each compound tense and the helper verb's simple tense it is built on.
 *
 * @return array<string,string>
 */
function zandi_conjugation_compound_tenses() {
	return array(
		'passe_compose'               => 'present',
		'plus_que_parfait'            => 'imparfait',
		'futur_anterieur'             => 'futur',
		'conditionnel_passe'          => 'conditionnel',
		'subjonctif_passe'            => 'subjonctif',
		'passe_anterieur'             => 'passe_simple',
		'subjonctif_plus_que_parfait' => 'subjonctif_imparfait',
		'imperatif_passe'             => 'imperatif',
	);
}

/**
 * Whether «je», «me» and «que» lose their vowel before a form.
 *
 * No «y»: «je yodle». An h elides only when the verb's h is mute, which the
 * build read off Wiktionary's own table («j’habite», but «je hais»).
 *
 * @param string $form   Verb form.
 * @param bool   $mute_h Whether the verb's h is mute.
 * @return bool
 */
function zandi_conjugation_elides( $form, $mute_h ) {
	$first = function_exists( 'mb_substr' ) ? mb_substr( (string) $form, 0, 1, 'UTF-8' ) : substr( (string) $form, 0, 1 );
	$first = function_exists( 'mb_strtolower' ) ? mb_strtolower( $first, 'UTF-8' ) : strtolower( $first );

	if ( '' === $first ) {
		return false;
	}

	if ( 'h' === $first ) {
		return (bool) $mute_h;
	}

	return false !== strpos( 'aeiouàâäéèêëîïôöùûüœæ', $first );
}

/**
 * The pronoun before form $i of a tense: «j’», «que tu», «qu’il/elle/on se».
 *
 * @param string $tense      Tense name.
 * @param int    $i          Person, 0–5.
 * @param string $form       The form it stands before.
 * @param bool   $mute_h     Whether the verb's h is mute.
 * @param bool   $reflexive  Whether the verb is reflexive.
 * @param bool   $impersonal Whether the verb only has «il».
 * @return string
 */
function zandi_conjugation_pronoun( $tense, $i, $form, $mute_h, $reflexive, $impersonal ) {
	if ( 0 === strpos( $tense, 'imperatif' ) ) {
		return '';
	}

	$subj = 0 === strpos( $tense, 'subjonctif' );

	if ( $impersonal ) {
		return $subj ? 'qu’il' : 'il';
	}

	$persons = array( 'je', 'tu', 'il/elle/on', 'nous', 'vous', 'ils/elles' );
	$elides  = zandi_conjugation_elides( $form, $mute_h );

	if ( $reflexive ) {
		$refl = array( 'me', 'te', 'se', 'nous', 'vous', 'se' );
		$r    = $refl[ $i ];

		if ( in_array( $i, array( 0, 1, 2, 5 ), true ) && $elides ) {
			$r = $r[0] . '’';
		}

		$out = $persons[ $i ] . ' ' . $r;
	} else {
		$out = ( 0 === $i && $elides ) ? 'j’' : $persons[ $i ];
	}

	if ( $subj ) {
		$out = ( in_array( $i, array( 2, 5 ), true ) ? 'qu’' : 'que ' ) . $out;
	}

	return $out;
}

/**
 * Row $i of a compound tense: the helper verb's simple tense + the participle,
 * which takes an «s» in the plural with être.
 *
 * @param string $aux        'avoir' or 'être'.
 * @param string $simple     The helper's simple tense.
 * @param int    $i          Person.
 * @param string $pp         Past participle.
 * @param bool   $impersonal Whether the verb only has «il».
 * @return string '' when the helper's tense is missing.
 */
function zandi_conjugation_compound( $aux, $simple, $i, $pp, $impersonal ) {
	$helper = zandi_conj_record( $aux );
	$index  = array_search( $simple, zandi_conjugation_simple_tenses(), true );

	if ( ! $helper || false === $index || empty( $helper['s'][ $index ] ) ) {
		return '';
	}

	$rows = $helper['s'][ $index ];
	$row  = $impersonal ? 2 : (int) $i;

	if ( ! isset( $rows[ $row ] ) ) {
		return '';
	}

	$plural = 'imperatif' === $simple ? $i >= 1 : $i >= 3;
	$last   = substr( (string) $pp, -1 );

	if ( 'être' === $aux && $plural && ! $impersonal && 's' !== $last && 'x' !== $last ) {
		$pp .= 's';
	}

	return $rows[ $row ] . ' ' . $pp;
}

/**
 * A verb's whole conjugation, every tense in the order a learner meets them.
 *
 * @param string $verb Verb, as the data spells it.
 * @return array<string,array<int,array{0:string,1:string}>>|null
 *               tense => rows of [pronoun, form]; null for an unknown verb.
 */
function zandi_conjugation_table( $verb ) {
	$v = zandi_conj_record( $verb );

	if ( ! $v ) {
		return null;
	}

	$simple     = zandi_conjugation_simple_tenses();
	$compound   = zandi_conjugation_compound_tenses();
	$missing    = isset( $v['x'] ) ? (array) $v['x'] : array();
	$reflexive  = zandi_conjugation_path( $verb ) !== $verb;
	$impersonal = ! empty( $v['i'] );
	$mute_h     = ! empty( $v['h'] );
	$aux        = isset( $v['aux'] ) ? (string) $v['aux'] : '';
	$pp         = isset( $v['pp'] ) ? (string) $v['pp'] : '';
	$table      = array();

	foreach ( array_keys( zandi_dictionary_tenses() ) as $name ) {
		if ( in_array( $name, $missing, true ) ) {
			continue;
		}

		$forms = array();
		$index = array_search( $name, $simple, true );

		if ( false !== $index ) {
			$forms = isset( $v['s'][ $index ] ) ? (array) $v['s'][ $index ] : array();
		} elseif ( isset( $v['t'][ $name ] ) ) {
			$forms = (array) $v['t'][ $name ];
		} elseif ( isset( $compound[ $name ] ) ) {
			$count = 0 === strpos( $name, 'imperatif' ) ? 3 : 6;
			$count = $impersonal ? 1 : $count;

			for ( $i = 0; $i < $count; $i++ ) {
				$forms[] = zandi_conjugation_compound( $aux, $compound[ $name ], $i, $pp, $impersonal );
			}

			if ( in_array( '', $forms, true ) ) {
				$forms = array();
			}
		}

		if ( ! $forms ) {
			continue;
		}

		$rows = array();

		foreach ( array_values( $forms ) as $i => $form ) {
			$pronoun = isset( $v['p'][ $name ][ $i ] )
				? (string) $v['p'][ $name ][ $i ]
				: zandi_conjugation_pronoun( $name, $i, (string) $form, $mute_h, $reflexive, $impersonal );
			$rows[]  = array( $pronoun, (string) $form );
		}

		$table[ $name ] = $rows;
	}

	return $table;
}

/**
 * The facts under a verb's name.
 *
 * @param string $verb Verb.
 * @return array{aux:string,pp:string,ppr:string,ger:string,group:int,reflexive:bool,impersonal:bool,agrees:bool,base:string,partner:string}
 *               partner is the verb's reflexive form, or a reflexive verb's
 *               base, when the data has it — '' otherwise.
 */
function zandi_conjugation_info( $verb ) {
	$v         = (array) zandi_conj_record( $verb );
	$reflexive = zandi_conjugation_path( $verb ) !== $verb;
	$base      = zandi_conjugation_base( $verb );
	$ppr       = isset( $v['ppr'] ) ? (string) $v['ppr'] : '';
	$partner   = '';

	if ( $reflexive ) {
		$partner = zandi_conj_record( $base ) ? $base : '';
	} else {
		foreach ( array( 'se ' . $verb, 's’' . $verb ) as $candidate ) {
			if ( zandi_conj_record( $candidate ) ) {
				$partner = $candidate;
				break;
			}
		}
	}

	return array(
		'aux'        => isset( $v['aux'] ) ? (string) $v['aux'] : '',
		'pp'         => isset( $v['pp'] ) ? (string) $v['pp'] : '',
		'ppr'        => $ppr,
		'ger'        => isset( $v['ger'] ) ? (string) $v['ger'] : ( '' !== $ppr ? 'en ' . $ppr : '' ),
		'group'      => isset( $v['g'] ) ? (int) $v['g'] : 0,
		'reflexive'  => $reflexive,
		'impersonal' => ! empty( $v['i'] ),
		// Agreement with être is the rule; a verb whose participle Wiktionary
		// leaves invariable («nous nous sommes parlé») stores its compound
		// tenses, and the note about agreement would be wrong for it.
		'agrees'     => isset( $v['aux'] ) && 'être' === $v['aux'] && empty( $v['t'] ) && empty( $v['i'] ),
		'base'       => $base,
		'partner'    => $partner,
	);
}

/**
 * Whether a form is the one a search came from: «prends» marks «je prends»,
 * «tu prends» and the imperative «prends».
 *
 * Only a whole form counts, so «pris» marks the passé simple and the
 * participle, not every «ai pris» of the compound tenses — those would mark
 * half the page and tell the reader nothing.
 *
 * @param string $form     Form.
 * @param string $from_key Filing key of the searched form, or ''.
 * @return bool
 */
function zandi_conjugation_form_matches( $form, $from_key ) {
	return '' !== $from_key && zandi_dict_norm_fr( $form ) === $from_key;
}

/**
 * One row of a tense as markup: the pronoun muted, the form in weight.
 *
 * «j’» is joined to its form with no space; every other pronoun takes one.
 *
 * @param string $pronoun  Pronoun, '' for the imperative.
 * @param string $form     Form.
 * @param string $from_key Filing key of a searched form, or ''.
 * @return string Escaped HTML.
 */
function zandi_conjugation_row( $pronoun, $form, $from_key = '' ) {
	$pronoun = (string) $pronoun;
	$joiner  = ( '' === $pronoun || '’' === substr( $pronoun, -3 ) ) ? '' : ' ';
	$class   = zandi_conjugation_form_matches( $form, $from_key ) ? 'conj-row is-match' : 'conj-row';

	return '<li class="' . $class . '">'
		. ( '' !== $pronoun ? '<span class="conj-row__pron">' . esc_html( $pronoun ) . '</span>' . $joiner : '' )
		. '<b class="conj-row__form">' . esc_html( (string) $form ) . '</b></li>';
}

/**
 * Whether a searched form appears only among the tenses drawn closed, so the
 * page opens them rather than marking a row nobody can see.
 *
 * @param array  $table    zandi_conjugation_table() output.
 * @param string $from_key Filing key of the searched form.
 * @return bool
 */
function zandi_conjugation_from_in_more( $table, $from_key ) {
	$tenses = zandi_dictionary_tenses();
	$open   = false;
	$closed = false;

	foreach ( (array) $table as $name => $rows ) {
		foreach ( $rows as $row ) {
			if ( zandi_conjugation_form_matches( $row[1], $from_key ) ) {
				if ( ! empty( $tenses[ $name ]['main'] ) ) {
					$open = true;
				} else {
					$closed = true;
				}
			}
		}
	}

	return $closed && ! $open;
}

/**
 * Tenses grouped by mood, in the order a learner meets them.
 *
 * @param string[] $names Tense names present in a table.
 * @return array<string,string[]> mood => tense names; empty moods left out.
 */
function zandi_conjugation_by_mood( $names ) {
	$groups = array(
		'indicatif'    => array(),
		'subjonctif'   => array(),
		'conditionnel' => array(),
		'imperatif'    => array(),
	);

	foreach ( (array) $names as $name ) {
		foreach ( array_keys( $groups ) as $mood ) {
			if ( 0 === strpos( $name, $mood ) ) {
				$groups[ $mood ][] = $name;
				continue 2;
			}
		}

		$groups['indicatif'][] = $name;
	}

	return array_filter( $groups );
}

/**
 * How a verb page lays out its tenses.
 *
 * TEMPORARY, for the owner's choice between three layouts (7 December 2026):
 * 'cards' — the seven common tenses as cards, the rest behind «زمان‌های
 * دیگر»; 'pairs' — the same with the six persons in two columns; 'moods' —
 * every tense, grouped under its mood. Once she picks, the other two and this
 * switch go.
 *
 * @return string
 */
function zandi_conjugation_layout() {
	$layout = (string) apply_filters( 'zandi_conjugation_layout', 'cards' );

	return in_array( $layout, array( 'cards', 'pairs', 'moods' ), true ) ? $layout : 'cards';
}

/* =========================================================================
 * 4. The page's state
 * ====================================================================== */

/**
 * The «q» of a search, cleaned, or ''.
 *
 * @return string
 */
function zandi_conjugation_query() {
	return isset( $_GET['q'] ) ? zandi_dictionary_clean_query( sanitize_text_field( wp_unslash( $_GET['q'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A read-only search.
}

/**
 * What this request shows, worked out once.
 *
 * @return array{view:string,verb?:string,table?:array,info?:array,verbs?:string[],query?:string,from?:string}
 *               view is 'home', 'verb', 'choices', 'notfound' or 'unavailable'.
 */
function zandi_conjugation_state() {
	static $state     = null;
	static $signature = null;

	$asked = wp_json_encode(
		array(
			zandi_conjugation_request_path(),
			zandi_conjugation_query(),
			isset( $_GET['from'] ) ? (string) $_GET['from'] : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- Only compared, never used.
		)
	);

	if ( null !== $state && $signature === $asked ) {
		return $state;
	}

	$signature = $asked;

	if ( ! zandi_conj_available() ) {
		$state = array( 'view' => 'unavailable' );

		return $state;
	}

	$path = zandi_conjugation_request_path();

	if ( '' === $path ) {
		$query = zandi_conjugation_query();

		if ( '' === $query ) {
			$state = array( 'view' => 'home' );

			return $state;
		}

		$found = zandi_conj_resolve( $query );
		$state = 'choices' === $found['type']
			? array(
				'view'  => 'choices',
				'verbs' => $found['verbs'],
				'query' => $query,
			)
			: array(
				'view'  => 'notfound',
				'query' => $query,
			);

		return $state;
	}

	$verb = zandi_conjugation_verb_of_path( $path );

	if ( ! zandi_conj_record( $verb ) ) {
		$found = zandi_conj_resolve( $verb );
		$state = 'choices' === $found['type']
			? array(
				'view'  => 'choices',
				'verbs' => $found['verbs'],
				'query' => $verb,
			)
			: array(
				'view'  => 'notfound',
				'query' => $verb,
			);

		return $state;
	}

	$state = array(
		'view'  => 'verb',
		'verb'  => $verb,
		'table' => zandi_conjugation_table( $verb ),
		'info'  => zandi_conjugation_info( $verb ),
	);

	$from = isset( $_GET['from'] ) ? zandi_dictionary_clean_query( sanitize_text_field( wp_unslash( $_GET['from'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.

	// Only repeat a «from» that really is a form of this verb.
	if ( '' !== $from && in_array( $verb, zandi_conj_verbs_of_form( $from ), true ) ) {
		$state['from'] = $from;
	}

	return $state;
}

/**
 * Sends a search, or an address in a spelling other than the verb's own, to
 * the verb's page.
 *
 * A search box that answered on its own URL would give every typed word a
 * page of its own at /conjugation/?q=…, none canonical. So a search that finds
 * one verb redirects to it, «/conjugation/etre/» is a 301 to être, and a form
 * («prends») goes to its verb with ?from=prends so the page can show where it
 * is. The dictionary does the same, for the same reason.
 *
 * @return void
 */
function zandi_conjugation_redirect() {
	if ( ! zandi_is_conjugation() || ! zandi_conj_available() ) {
		return;
	}

	$path = zandi_conjugation_request_path();

	if ( '' === $path ) {
		$query = zandi_conjugation_query();

		if ( '' === $query ) {
			return;
		}

		$found = zandi_conj_resolve( $query );
	} else {
		$verb = zandi_conjugation_verb_of_path( $path );

		if ( zandi_conj_record( $verb ) ) {
			// The verb, but not spelled as its address: «se%20lever».
			if ( zandi_conjugation_path( $verb ) !== $path ) {
				wp_safe_redirect( zandi_conjugation_url( $verb ), 301 );
				exit;
			}

			return;
		}

		$found = zandi_conj_resolve( $verb );
	}

	if ( 'verb' === $found['type'] ) {
		wp_safe_redirect( zandi_conjugation_url( $found['verb'] ), '' === $path ? 302 : 301 );
		exit;
	}

	if ( 'form' === $found['type'] ) {
		$url = zandi_conjugation_url( $found['verb'] );
		wp_safe_redirect( $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . 'from=' . rawurlencode( $found['from'] ), 302 );
		exit;
	}
}
add_action( 'template_redirect', 'zandi_conjugation_redirect', 5 );

/**
 * A verb address the tool does not have answers 404, not 200.
 *
 * Runs after zandi_prepare_virtual_page() has set every virtual page to 200.
 * A «not found» page that answered 200 would be a soft 404 to a search engine.
 *
 * @return void
 */
function zandi_conjugation_status() {
	if ( ! zandi_is_conjugation() ) {
		return;
	}

	$state = zandi_conjugation_state();

	if ( 'notfound' === $state['view'] && '' !== zandi_conjugation_request_path() ) {
		status_header( 404 );
	}
}
add_action( 'wp', 'zandi_conjugation_status', 20 );

/* =========================================================================
 * 5. Copy
 * ====================================================================== */

/**
 * Every string the tool prints. Tense names and their one-line uses are the
 * dictionary's, from zandi_dictionary_tenses(), so the site names a tense one
 * way.
 *
 * @return array<string,mixed>
 */
function zandi_conjugation_copy() {
	return apply_filters(
		'zandi_conjugation_copy',
		array(
			'title'          => 'صرف فعل‌های فرانسوی',
			'eyebrow'        => 'صرف فعل',
			'lead'           => 'یک فعل فرانسوی بنویس و صرفش رو در همه‌ی زمان‌ها ببین، از présent تا subjonctif، با توضیح فارسی هر زمان.',
			'meta'           => 'صرف کامل %s فعل فرانسوی در همه‌ی زمان‌ها، با توضیح فارسی هر زمان. رایگان، از آکادمی زندی.',
			'search_label'   => 'یک فعل فرانسوی بنویس',
			'search_hint'    => 'مصدر یا هر شکل صرف‌شده‌ش: «prends» تو رو به prendre می‌بره. بدون علامت‌ها هم پیدا می‌شه.',
			'search_button'  => 'صرف کن',
			'accents_label'  => 'حروف فرانسوی',
			'suggest_label'  => 'پیشنهادها',
			'common_title'   => 'فعل‌های پرکاربرد',
			'reflexive_title' => 'فعل‌های ضمیری پرکاربرد',
			'moods'          => array(
				'indicatif'    => array( 'وجه اخباری', 'Indicatif' ),
				'subjonctif'   => array( 'وجه التزامی', 'Subjonctif' ),
				'conditionnel' => array( 'وجه شرطی', 'Conditionnel' ),
				'imperatif'    => array( 'وجه امری', 'Impératif' ),
			),
			'stats'          => '%s فعل فرانسوی، با صرف کامل در همه‌ی زمان‌ها.',
			'verb_title'     => 'صرف فعل',
			'listen'         => 'شنیدن تلفظ',
			'aux'            => 'فعل کمکی',
			'pp'             => 'اسم مفعول',
			'ppr'            => 'اسم فاعل',
			'ger'            => 'ژروندیف',
			'group'          => 'گروه',
			'groups'         => array(
				1 => 'اول، باقاعده',
				2 => 'دوم، باقاعده',
				3 => 'سوم، بی‌قاعده',
			),
			'agree_note'     => 'این فعل با être صرف می‌شه: در زمان‌های مرکب، اسم مفعول با فاعل مطابقت می‌کنه و برای فاعل مؤنث e و برای جمع s می‌گیره.',
			'impersonal'     => 'این فعل فقط با il صرف می‌شه.',
			'partner_refl'   => 'شکل ضمیری این فعل',
			'partner_base'   => 'شکل بدون ضمیر',
			'from_note'      => '«%1$s» یکی از شکل‌های صرف‌شده‌ی %2$s است. جاهایی که اومده پررنگ شده.',
			'jump_label'     => 'رفتن به زمان',
			'more'           => 'زمان‌های دیگر',
			'more_hint'      => 'زمان‌های مرکب دیگر و زمان‌های ادبی',
			'choices_title'  => 'کدوم فعل؟',
			'choices_lead'   => '«%s» به چند فعل می‌خوره:',
			'notfound_title' => 'این فعل رو پیدا نکردیم',
			'notfound_lead'  => '«%s» در فهرست فعل‌ها نیست. شاید یکی از این‌ها منظورت باشه:',
			'notfound_none'  => '«%s» در فهرست فعل‌ها نیست. املای فعل رو یک بار دیگه نگاه کن، یا مصدرش رو بنویس.',
			'unavailable'    => 'صرف فعل در حال به‌روزرسانیه. چند دقیقه‌ی دیگه دوباره سر بزن.',
			'credit'         => 'منبع: جدول‌های صرف از <a href="https://fr.wiktionary.org/" rel="noopener">ویکی‌واژه‌ی فرانسوی</a>، با مجوز <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.fa" rel="license noopener">CC BY-SA</a>. این داده‌ها با همان مجوز در دسترس‌اند.',
		)
	);
}

/* =========================================================================
 * 6. Head and title
 * ====================================================================== */

/**
 * The page's title, as the browser tab and a search result show it.
 *
 * @return string
 */
function zandi_conjugation_page_title() {
	$copy  = zandi_conjugation_copy();
	$state = zandi_conjugation_state();

	switch ( $state['view'] ) {
		case 'verb':
			return sprintf( 'صرف فعل %s در همه‌ی زمان‌ها', $state['verb'] );
		case 'notfound':
		case 'choices':
			return $copy['notfound_title'];
		default:
			return $copy['title'];
	}
}

/**
 * Sets the browser title on every conjugation page — without this filter a
 * virtual route's title is the site name alone (CLAUDE.md).
 *
 * @param array $parts Title parts.
 * @return array
 */
function zandi_conjugation_title( $parts ) {
	if ( zandi_is_conjugation() ) {
		$parts['title'] = zandi_conjugation_page_title();
	}

	return $parts;
}
add_filter( 'document_title_parts', 'zandi_conjugation_title' );

/**
 * A one-line description, from the verb's own facts.
 *
 * @return string
 */
function zandi_conjugation_description() {
	$copy  = zandi_conjugation_copy();
	$state = zandi_conjugation_state();

	if ( 'verb' === $state['view'] ) {
		$info = $state['info'];
		$line = sprintf( 'صرف کامل فعل فرانسوی %s در همه‌ی زمان‌ها: présent، passé composé، imparfait، futur، conditionnel و subjonctif.', $state['verb'] );

		if ( '' !== $info['aux'] && '' !== $info['pp'] ) {
			$line .= sprintf( ' فعل کمکی %1$s، اسم مفعول %2$s.', $info['aux'], $info['pp'] );
		}

		return $line;
	}

	$meta = zandi_conj_read( 'meta' );

	return sprintf( $copy['meta'], zandi_fa_number( isset( $meta['counts']['verbs'] ) ? (int) $meta['counts']['verbs'] : 0 ) );
}

/**
 * The address this page should be known by.
 *
 * @return string
 */
function zandi_conjugation_canonical() {
	$state = zandi_conjugation_state();

	return 'verb' === $state['view'] ? zandi_conjugation_url( $state['verb'] ) : zandi_conjugation_url();
}

/**
 * Head tags.
 *
 * The robots tag is printed whether or not an SEO plugin is installed — the
 * dictionary's rule — because a search or a miss must never be indexed.
 *
 * @return void
 */
function zandi_conjugation_head() {
	if ( ! zandi_is_conjugation() ) {
		return;
	}

	$state = zandi_conjugation_state();

	if ( zandi_conjugation_noindex() || in_array( $state['view'], array( 'notfound', 'choices', 'unavailable' ), true ) ) {
		echo '<meta name="robots" content="noindex, follow">' . "\n";
	}

	if ( function_exists( 'zandi_seo_plugin_active' ) && zandi_seo_plugin_active() ) {
		return;
	}

	printf( '<meta name="description" content="%s">' . "\n", esc_attr( zandi_conjugation_description() ) );
	printf( '<link rel="canonical" href="%s">' . "\n", esc_url( zandi_conjugation_canonical() ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( zandi_conjugation_page_title() ) );
	printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( zandi_conjugation_description() ) );
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( zandi_conjugation_canonical() ) );
}
add_action( 'wp_head', 'zandi_conjugation_head', 3 );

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
 * 7. Template and assets
 * ====================================================================== */

/**
 * Routes every conjugation address to its one template.
 *
 * @param string $template Template path chosen by WordPress.
 * @return string
 */
function zandi_conjugation_template( $template ) {
	if ( ! zandi_is_conjugation() ) {
		return $template;
	}

	return get_theme_file_path( 'template-conjugation.php' );
}
add_filter( 'template_include', 'zandi_conjugation_template' );

/**
 * The tool's stylesheet and script, on its pages and nowhere else.
 *
 * @return void
 */
function zandi_conjugation_assets() {
	if ( ! zandi_is_conjugation() ) {
		return;
	}

	wp_enqueue_style(
		'zandi-conjugation',
		get_theme_file_uri( 'assets/css/conjugation.css' ),
		array( 'zandi-style', 'zandi-rtl' ),
		zandi_asset_version( 'assets/css/conjugation.css' )
	);

	wp_enqueue_script(
		'zandi-conjugation',
		get_theme_file_uri( 'assets/js/conjugation.js' ),
		array(),
		zandi_asset_version( 'assets/js/conjugation.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'zandi_conjugation_assets', 20 );

/**
 * The version the browser appends to verbs.json: its own mtime, the rule for
 * every asset here.
 *
 * @return string
 */
function zandi_conjugation_data_version() {
	return (string) zandi_asset_version( 'assets/conjugation/verbs.json' );
}
