<?php
/**
 * A thin stand-in for the WordPress functions the students screen touches,
 * so the new code can be run outside an install. Not a WordPress emulator —
 * just enough to exercise it.
 *
 * COMMAND LINE ONLY. The theme directory is served over HTTP, so every file in
 * it has to assume a stranger can request it. the test files require it;
 * a browser gets nothing.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

/*
 * ABSPATH has to be a real directory: zandi_students_render_list() requires
 * wp-admin/includes/class-wp-list-table.php out of it. The class itself comes
 * from this file, so the scaffolding is an empty placeholder built in the
 * system temp directory rather than committed into the theme.
 */
$zandi_stub_root = rtrim( sys_get_temp_dir(), '/' ) . '/zandi-wp-stub/';

if ( ! is_dir( $zandi_stub_root . 'wp-admin/includes' ) ) {
	mkdir( $zandi_stub_root . 'wp-admin/includes', 0777, true );
}

file_put_contents( $zandi_stub_root . 'wp-admin/includes/class-wp-list-table.php', '<?php // WP_List_Table is defined in tests/wp-stub.php.' );

define( 'ZANDI_THEME', dirname( __DIR__ ) );
define( 'ABSPATH', $zandi_stub_root );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'YEAR_IN_SECONDS', 31536000 );
define( 'COOKIEPATH', '/' );
define( 'COOKIE_DOMAIN', 'example.test' );

$GLOBALS['stub_meta']    = array();
$GLOBALS['stub_options'] = array();
$GLOBALS['stub_actions'] = array();
$GLOBALS['stub_filters'] = array();
$GLOBALS['stub_caps']    = true;

function add_action( $h, $c, $p = 10, $a = 1 ) { $GLOBALS['stub_actions'][] = array( $h, $c ); }

/*
 * Hooks do not run, but firing one is recorded, so a test can prove the theme
 * spoke to a plugin — litespeed_control_set_nocache above all, which is the
 * only thing that keeps LiteSpeed from caching the login page.
 */
function do_action( $h ) { $GLOBALS['stub_did'][] = $h; }

/*
 * Filters actually run. Nearly every getter in this theme returns through
 * apply_filters(), and a stub that swallowed them would be testing a version of
 * the theme that does not exist — zandi_student_courses() is empty until the
 * WooCommerce bridge answers on its filter, so a passthrough would have made
 * the panel's course card untestable.
 */
function add_filter( $h, $c, $p = 10, $a = 1 ) { $GLOBALS['stub_filters'][ $h ][] = array( $c, $a ); }

function remove_filter( $h, $c, $p = 10 ) {
	if ( empty( $GLOBALS['stub_filters'][ $h ] ) ) {
		return;
	}

	foreach ( $GLOBALS['stub_filters'][ $h ] as $index => $entry ) {
		if ( $entry[0] === $c ) {
			unset( $GLOBALS['stub_filters'][ $h ][ $index ] );
		}
	}
}

function apply_filters( $h, $v ) {
	$args = func_get_args();

	if ( empty( $GLOBALS['stub_filters'][ $h ] ) ) {
		return $v;
	}

	foreach ( $GLOBALS['stub_filters'][ $h ] as $entry ) {
		$params    = array_slice( $args, 1, max( 1, (int) $entry[1] ) );
		$params[0] = $v;
		$v         = call_user_func_array( $entry[0], $params );
	}

	return $v;
}
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ) { return esc_html( $t ); }
function esc_url( $u ) { return $u; }
function esc_url_raw( $u ) { return $u; }
function wp_kses_post( $t ) { return $t; }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_key( $t ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $t ) ); }
function wp_unslash( $t ) { return $t; }
function absint( $n ) { return abs( (int) $n ); }
function number_format_i18n( $n ) { return number_format( $n ); }
function get_user_meta( $id, $key, $single = false ) {
	$v = isset( $GLOBALS['stub_meta'][ $id ][ $key ] ) ? $GLOBALS['stub_meta'][ $id ][ $key ] : array();
	return $single ? ( $v ? $v[0] : '' ) : $v;
}
function update_user_meta( $id, $key, $value ) { $GLOBALS['stub_meta'][ $id ][ $key ] = array( $value ); }
function add_user_meta( $id, $key, $value ) { $GLOBALS['stub_meta'][ $id ][ $key ][] = $value; }
function delete_user_meta( $id, $key ) { unset( $GLOBALS['stub_meta'][ $id ][ $key ] ); }
function get_option( $k, $d = false ) { return isset( $GLOBALS['stub_options'][ $k ] ) ? $GLOBALS['stub_options'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['stub_options'][ $k ] = $v; }
function get_transient( $k ) { return false; }
function set_transient( $k, $v, $t ) {}
function delete_transient( $k ) {}
function current_user_can( $cap ) { return $GLOBALS['stub_caps']; }
function user_can( $user, $cap ) { return isset( $GLOBALS['stub_user_caps'] ) ? (bool) $GLOBALS['stub_user_caps'] : false; }
function get_current_user_id() { return isset( $GLOBALS['stub_current_user'] ) ? (int) $GLOBALS['stub_current_user'] : 0; }
function wp_date( $f, $t = null ) { return gmdate( $f, $t ); }
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function get_theme_file_path( $p = '' ) { return ZANDI_THEME . '/' . $p; }
function get_theme_file_uri( $p = '' ) { return 'https://example.test/' . $p; }
/*
 * Faithful to WordPress, and the fidelity is the point: core's add_query_arg()
 * does NOT urlencode its values — build_query() calls _http_build_query() with
 * $urlencode = false. A stub that encoded them would hide the exact bug that
 * truncates a destination carrying its own query string.
 */
function add_query_arg( $args, $url = '' ) {
	if ( ! is_array( $args ) ) {
		$args = array( $args => func_get_arg( 1 ) );
		$url  = func_num_args() > 2 ? func_get_arg( 2 ) : '';
	}

	$parts    = explode( '?', $url, 2 );
	$base     = $parts[0];
	$existing = array();

	if ( isset( $parts[1] ) && '' !== $parts[1] ) {
		foreach ( explode( '&', $parts[1] ) as $pair ) {
			$bits = explode( '=', $pair, 2 );
			$existing[ $bits[0] ] = isset( $bits[1] ) ? $bits[1] : '';
		}
	}

	$merged = array_merge( $existing, $args );
	$query  = array();

	foreach ( $merged as $key => $value ) {
		if ( null === $value || false === $value ) {
			continue;
		}

		$query[] = $key . '=' . $value;
	}

	return $query ? $base . '?' . implode( '&', $query ) : $base;
}

function remove_query_arg( $keys, $url = '' ) {
	foreach ( (array) $keys as $key ) {
		$url = add_query_arg( array( $key => false ), $url );
	}

	return $url;
}
function admin_url( $p = '' ) { return 'https://example.test/wp-admin/' . $p; }
function home_url( $p = '/' ) { return 'https://example.test' . $p; }
function wp_nonce_url( $u, $a ) { return add_query_arg( '_wpnonce', 'stub', $u ); }
function get_edit_user_link( $id ) { return admin_url( 'user-edit.php?user_id=' . $id ); }
function selected( $a, $b, $e = true ) { return $a === $b ? ' selected' : ''; }
function submit_button() {}
function wp_list_pluck( $rows, $field ) { return array_map( function ( $r ) use ( $field ) { return is_object( $r ) ? $r->$field : $r[ $field ]; }, $rows ); }
function cache_users( $ids ) {}
function wp_generate_password( $l = 12, $s = true ) { return substr( str_repeat( 'abc123', 10 ), 0, $l ); }
function wp_hash( $d ) { return md5( $d ); }
function is_user_logged_in() { return isset( $GLOBALS['stub_logged_in'] ) ? (bool) $GLOBALS['stub_logged_in'] : true; }
function is_admin() { return isset( $GLOBALS['stub_is_admin'] ) ? (bool) $GLOBALS['stub_is_admin'] : true; }
function get_query_var( $var, $default = '' ) { return isset( $GLOBALS['stub_query_vars'][ $var ] ) ? $GLOBALS['stub_query_vars'][ $var ] : $default; }
function is_ssl() { return isset( $GLOBALS['stub_is_ssl'] ) ? (bool) $GLOBALS['stub_is_ssl'] : true; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function wp_get_referer() { return isset( $_SERVER['HTTP_REFERER'] ) ? $_SERVER['HTTP_REFERER'] : false; }
function wp_get_raw_referer() { return isset( $_SERVER['HTTP_REFERER'] ) ? $_SERVER['HTTP_REFERER'] : false; }
function is_wp_error( $t ) { return $t instanceof WP_Error; }
function untrailingslashit( $s ) { return rtrim( (string) $s, '/' ); }

/*
 * Media Library lookups. Nothing is registered by default, which is the honest
 * default state of a fresh install: zandi_media() answers '' and every caller
 * has to cope with that. A test wanting a file to exist registers one in
 * $GLOBALS['stub_posts']['attachment'][ $slug ].
 */
if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

$GLOBALS['stub_posts'] = array();

function get_page_by_path( $path, $output = OBJECT, $type = 'page' ) {
	$type = is_array( $type ) ? reset( $type ) : $type;

	return isset( $GLOBALS['stub_posts'][ $type ][ $path ] ) ? $GLOBALS['stub_posts'][ $type ][ $path ] : null;
}

/*
 * The two fallback queries zandi_media_lookup() makes when the slug misses —
 * exact title, then a REGEXP over `_wp_attached_file`. This matches those two
 * shapes and nothing else on purpose: the moment it starts answering arbitrary
 * WP_Query arguments it is a second, worse WordPress. A test registers rows in
 * $GLOBALS['stub_attachment_rows'] as objects carrying ID, post_title and file.
 */
$GLOBALS['stub_attachment_rows'] = array();

function get_posts( $args = array() ) {
	/*
	 * A third shape: zandi_course_product_claims() asks for every product
	 * carrying the course link, as IDs, newest first. A test lists them in
	 * $GLOBALS['stub_product_ids'] in that order and sets the link with
	 * update_post_meta(); the stub does no ordering of its own.
	 */
	if ( isset( $args['post_type'] ) && 'product' === $args['post_type'] ) {
		return isset( $GLOBALS['stub_product_ids'] ) ? $GLOBALS['stub_product_ids'] : array();
	}

	$rows = isset( $GLOBALS['stub_attachment_rows'] ) ? $GLOBALS['stub_attachment_rows'] : array();

	if ( ! isset( $args['post_type'] ) || 'attachment' !== $args['post_type'] ) {
		return array();
	}

	foreach ( $rows as $row ) {
		if ( isset( $args['title'] ) ) {
			if ( isset( $row->post_title ) && $row->post_title === $args['title'] ) {
				return array( $row );
			}

			continue;
		}

		if ( isset( $args['meta_query'][0]['value'] ) && isset( $row->file ) ) {
			if ( preg_match( '#' . $args['meta_query'][0]['value'] . '#', $row->file ) ) {
				return array( $row );
			}
		}
	}

	return array();
}

function wp_get_attachment_url( $id ) {
	return isset( $GLOBALS['stub_attachments'][ $id ]['url'] ) ? $GLOBALS['stub_attachments'][ $id ]['url'] : '';
}

function get_post_time( $format, $gmt = false, $post = null ) { return gmdate( 'c' ); }
function get_post_mime_type( $post = null ) { return 'audio/mpeg'; }

/*
 * Outbound HTTP is recorded rather than sent, so a test can read the body that
 * would have gone out. That is the only way to prove what the bridge actually
 * says — the shape of that payload is the contract between the site and a bot
 * on another continent, and getting it wrong fails silently.
 */
$GLOBALS['stub_http'] = array();

function wp_remote_post( $url, $args = array() ) {
	$GLOBALS['stub_http'][] = array( 'url' => $url, 'args' => $args );

	return array( 'response' => array( 'code' => 200 ), 'body' => '' );
}

function wp_remote_get( $url, $args = array() ) {
	$GLOBALS['stub_http'][] = array( 'url' => $url, 'args' => $args );

	return array( 'response' => array( 'code' => 200 ), 'body' => '' );
}
/* Core checks the host and lets either scheme through, so a destination recorded off an http page is still valid. */
function wp_validate_redirect( $url, $fallback = '' ) { return preg_match( '#^https?://example\.test(?:[/?\#:]|$)#i', (string) $url ) ? $url : $fallback; }

/* Records instead of redirecting, so a test can see where a request would go. */
function wp_safe_redirect( $url, $status = 302 ) {
	$GLOBALS['stub_redirect'] = $url;

	throw new Zandi_Stub_Redirect( (string) $url );
}

class Zandi_Stub_Redirect extends Exception {}
function wp_doing_ajax() { return false; }
function is_feed() { return false; }
function get_userdata( $id ) { return isset( $GLOBALS['stub_users'][ $id ] ) ? $GLOBALS['stub_users'][ $id ] : false; }
function get_user_by( $f, $v ) { return false; }
/*
 * Empty by default. A test that wants students registers their IDs in
 * $GLOBALS['stub_users']; the meta filter is not emulated, because every caller
 * here asks for the same EXISTS filter and emulating it badly would prove less
 * than emulating it not at all.
 */
function get_users( $args ) {
	return isset( $GLOBALS['stub_users'] ) ? (array) $GLOBALS['stub_users'] : array();
}

function wp_next_scheduled( $hook, $args = array() ) { return false; }
function wp_schedule_event( $when, $recurrence, $hook, $args = array() ) { return true; }
function wp_remote_retrieve_response_code( $response ) { return (int) ( $response['response']['code'] ?? 0 ); }
/*
 * Empty unless a test hands it orders: $GLOBALS['stub_orders'][ $customer_id ]
 * is a list of objects shaped like WC_Order. Added for the VIP, whose whole
 * meaning is «a paid order holds this product». Statuses are not filtered —
 * a test lists only the orders it means to be paid.
 */
function wc_get_orders( $args ) {
	$customer = isset( $args['customer_id'] ) ? (int) $args['customer_id'] : 0;

	return isset( $GLOBALS['stub_orders'][ $customer ] ) ? (array) $GLOBALS['stub_orders'][ $customer ] : array();
}

/*
 * Post meta, backed by a global the tests write directly. Added for the podcast
 * bundle: zandi_podcast_item_days() reads a product's `_zandi_podcast_days` and
 * there was no way to give it one. Kept as dumb as get_user_meta() above —
 * anything cleverer starts being a second implementation of WordPress.
 */
function get_post_meta( $id, $key = '', $single = false ) {
	$all = isset( $GLOBALS['stub_post_meta'][ $id ] ) ? $GLOBALS['stub_post_meta'][ $id ] : array();

	if ( '' === $key ) {
		return $all;
	}

	$value = isset( $all[ $key ] ) ? $all[ $key ] : '';

	return $single ? $value : ( '' === $value ? array() : array( $value ) );
}

function update_post_meta( $id, $key, $value ) { $GLOBALS['stub_post_meta'][ $id ][ $key ] = $value; }
function class_exists_stub() {}

/** A stand-in for the bits of WP_User the screen reads. */
class WP_User {
	public $ID = 0;
	public $display_name = '';
	public $user_login = '';
	public $user_email = '';
	public $user_registered = '2026-08-01 09:00:00';
	public $first_name = '';
	public $roles = array( 'subscriber' );
}

/** Enough of WP_List_Table to instantiate the subclass and call its columns. */
class WP_List_Table {
	public $items = array();
	public $_column_headers = array();
	protected $_args = array();
	public function __construct( $args = array() ) { $this->_args = $args; }
	public function get_items_per_page( $o, $d = 20 ) { return $d; }
	public function get_pagenum() { return 1; }
	public function set_pagination_args( $a ) {}
	public function row_actions( $a, $always = false ) { return '<div class="row-actions">' . implode( ' | ', $a ) . '</div>'; }
	public function has_items() { return (bool) $this->items; }
	public function search_box( $t, $i ) {}
	public function display() {}
}

function wp_json_encode( $v ) { return json_encode( $v, JSON_UNESCAPED_UNICODE ); }

/** Enough of WP_User_Query for the tiles and the backfill. */
class WP_User_Query {
	public $args = array();
	public function __construct( $args = array() ) { $this->args = $args; }
	public function get_results() {
		$rows = isset( $GLOBALS['stub_user_results'] ) ? $GLOBALS['stub_user_results'] : array();

		// The real query returns integers for fields => ids, and the backfill
		// depends on that, so the stub has to honour it too.
		if ( isset( $this->args['fields'] ) && 'ids' === $this->args['fields'] ) {
			return array_map( function ( $u ) { return is_object( $u ) ? (int) $u->ID : (int) $u; }, $rows );
		}

		return $rows;
	}
	public function get_total() { return isset( $GLOBALS['stub_user_total'] ) ? $GLOBALS['stub_user_total'] : 0; }
}

/** Enough of $wpdb for the revenue sum. */
class Stub_WPDB {
	public $usermeta = 'wp_usermeta';
	public function prepare( $sql ) { return $sql; }
	public function get_var( $sql ) { return 9600000; }
}

$GLOBALS['wpdb'] = new Stub_WPDB();

/*
 * WooCommerce is deliberately absent: this is the degraded path. A test that
 * loads the bridge itself — test-conversation.php — can switch it on for the
 * one function that asks, by setting $GLOBALS['stub_woo_active'].
 */
function zandi_woo_active() { return ! empty( $GLOBALS['stub_woo_active'] ); }

/* Defined in functions.php, which the tests do not load. */
/*
 * Pretty by default, so every existing test is unaffected — but a test that
 * sets permalink_structure to '' gets the «ساده» behaviour, which is a real
 * configuration and the one where a route helper that forgets its query-string
 * fallback 404s at the web server before PHP ever runs.
 */
function zandi_pretty_permalinks() {
	return ! isset( $GLOBALS['stub_options']['permalink_structure'] ) || (bool) $GLOBALS['stub_options']['permalink_structure'];
}
function zandi_is_rtl() { return true; }
function zandi_course_url( $slug ) { return home_url( '/courses/' . $slug . '/' ); }
function zandi_section_url( $slug ) { return home_url( '/' . $slug . '/' ); }
function user_trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }
function trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }

function wp_parse_args( $args, $defaults = array() ) { return array_merge( $defaults, (array) $args ); }

/*
 * Partials include partials. $args is named to match so it lands in the
 * included file's scope the way WordPress's own extract does.
 */
function get_template_part( $slug, $name = null, $args = array() ) {
	$file = ZANDI_THEME . '/' . $slug . ( $name ? '-' . $name : '' ) . '.php';

	if ( file_exists( $file ) ) {
		include $file;
	}
}

function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) {
	$field = '<input type="hidden" name="' . esc_attr( $name ) . '" value="stubnonce">';

	if ( $display ) {
		echo $field;
	}

	return $field;
}
function checked( $a, $b = true, $e = true ) { return $a === $b ? ' checked' : ''; }
function get_avatar( $id, $size = 96 ) { return ''; }

function is_rtl() { return true; }
function get_locale() { return 'fa_IR'; }
