<?php
/**
 * «قیمت جدید به‌زودی»: today's price, and the coming one crossed under it.
 *
 * COMMAND LINE ONLY. `php tests/test-prices.php`; a browser gets nothing.
 *
 * The owner, 17 December 2026: the main courses go up «soon» — A1 to
 * ۱۳٬۹۹۰٬۰۰۰، A2 to ۱۵٬۹۹۰٬۰۰۰، B1 to ۱۷٬۹۹۰٬۰۰۰ تومان — and until then each
 * page shows the new price crossed out, labelled «قیمت جدید به‌زودی:», with
 * today's price bolder above it. NO DATE: she struck it out of the design.
 *
 * The coming prices are in inc/courses.php (since 18 December 2026: from a
 * WooCommerce sale alone, nothing showed until six fields were filled in
 * wp-admin, and her A1 page had no line). A sale on the product still names its
 * own. Setting a product's price to the new figure IS the rise. What is pinned:
 *
 *   - the catalogue announces A1, A2 and B1 with nothing set in wp-admin, and
 *     never a conversation course;
 *   - a crossed price shows only while it is above today's live price, so
 *     raising the product's price ends the line by itself;
 *   - a product on sale names its own coming price, over the catalogue's;
 *   - the hero, the closing block and the other-courses row all print it, and
 *     a course with no rise prints exactly what it printed before;
 *   - no date, no countdown, nothing that can go stale;
 *   - the crossed figure is a span with a drawn line, not <s> or <del>, so a
 *     screen reader reads the label and the price rather than «deleted».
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

/* A product with a regular price, an optional sale price and a course link. */
class WC_Product {
	public $id;
	public function __construct( $id ) { $this->id = (int) $id; }
	public function get_id() { return $this->id; }
	public function get_regular_price() { return isset( $GLOBALS['stub_regular'][ $this->id ] ) ? (string) $GLOBALS['stub_regular'][ $this->id ] : ''; }
	public function get_sale_price() { return isset( $GLOBALS['stub_sale'][ $this->id ] ) ? (string) $GLOBALS['stub_sale'][ $this->id ] : ''; }
	public function is_on_sale() { return '' !== $this->get_sale_price() && (float) $this->get_sale_price() < (float) $this->get_regular_price(); }
	public function get_price() { return $this->is_on_sale() ? $this->get_sale_price() : $this->get_regular_price(); }
	public function get_meta( $key ) { return get_post_meta( $this->id, $key, true ); }
	public function is_purchasable() { return (bool) apply_filters( 'woocommerce_is_purchasable', true, $this ); }
	public function is_in_stock() { return true; }
}

function wc_get_product( $id ) { return $id ? new WC_Product( $id ) : false; }
function wc_price( $amount ) { return '<span class="amount">' . number_format( (float) $amount ) . '</span>'; }
function status_header( $code ) {}
function nocache_headers() {}
function get_query_template( $type ) { return ''; }
function is_front_page() { return false; }
function is_singular() { return false; }
function comments_open() { return false; }

$GLOBALS['stub_logged_in'] = false;
$GLOBALS['stub_is_admin']  = false;

$zandi_src = file_get_contents( ZANDI_THEME . '/functions.php' );
$zandi_src = preg_replace( '/^require_once get_theme_file_path\(.*$/m', '', $zandi_src );
foreach ( array( 'zandi_course_url', 'zandi_is_rtl', 'zandi_pretty_permalinks', 'zandi_section_url' ) as $zandi_dupe ) {
	$zandi_src = preg_replace( '/^function\s+' . $zandi_dupe . '\b/m', 'function _stubbed_' . $zandi_dupe, $zandi_src );
}
eval( '?>' . $zandi_src );

foreach ( array( 'content', 'courses', 'panel', 'icons', 'template-tags', 'auth', 'placement', 'podcast' ) as $zandi_file ) {
	require ZANDI_THEME . '/inc/' . $zandi_file . '.php';
}

$zandi_src = file_get_contents( ZANDI_THEME . '/inc/woocommerce.php' );
$zandi_src = preg_replace( '/^function\s+zandi_woo_active\b/m', 'function _stubbed_zandi_woo_active', $zandi_src );
$GLOBALS['stub_woo_active'] = true;
eval( '?>' . $zandi_src );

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

function render_part( $name, $course ) {
	ob_start();
	get_template_part( 'template-parts/course/' . $name, null, array( 'course' => $course ) );
	return (string) ob_get_clean();
}

/* ---------------------------------------------------------------------- */
echo "\n— The two helpers —\n";

check( 'a higher coming price is returned', zandi_course_next_price( array( 'price_toman' => 8970000, 'price_next_toman' => 13990000 ) ), 13990000 );
check( 'no coming price, nothing', zandi_course_next_price( array( 'price_toman' => 8970000 ) ), 0 );
check( 'a coming price that is not higher is not a rise', zandi_course_next_price( array( 'price_toman' => 8970000, 'price_next_toman' => 8970000 ) ), 0 );
check( 'and a course with no price of its own has nothing to compare', zandi_course_next_price( array( 'price_toman' => 0, 'price_next_toman' => 13990000 ) ), 0 );

$zandi_line = zandi_price_next_markup( 13990000 );
check_true( 'the owner\'s words: «قیمت جدید به‌زودی:»', false !== strpos( $zandi_line, '<span class="c-price-next__label">قیمت جدید به‌زودی:</span>' ) );
check_true( 'the figure in Persian digits', false !== strpos( $zandi_line, '<span class="c-price-next__amount">۱۳,۹۹۰,۰۰۰</span>' ) );
check_true( 'no <s> or <del> — a screen reader would say «deleted»', false === strpos( $zandi_line, '<s>' ) && false === strpos( $zandi_line, '<del' ) );
check( 'nothing at all for no rise', zandi_price_next_markup( 0 ), '' );
check_true( 'a span when it sits inside WooCommerce\'s own <p>', 0 === strpos( zandi_price_next_markup( 15990000, 'x', 'span' ), '<span class="c-price-next x">' ) );

$zandi_copy = implode( ' ', zandi_price_next_copy() );
check_true( 'no date in the copy — she struck it out', 0 === preg_match( '/[۰-۹0-9]|(?<!\p{L})(دی|بهمن|روز|تا)(?!\p{L})/u', $zandi_copy ) );

/* ---------------------------------------------------------------------- */
echo "\n— From the catalogue, with nothing set in wp-admin —\n";

/*
 * 18 December 2026: the owner's A1 page showed no line. It came only from a
 * WooCommerce sale on the product, and none had been set. Her figures are now
 * in inc/courses.php, so the line is there the moment the theme is.
 *
 * Asked in a process of its own, with no WooCommerce file loaded:
 * zandi_courses_data() and the product map are both cached for the request,
 * so asking here would fix them as «nothing linked» for every check below.
 */
$zandi_probe = shell_exec(
	escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg(
		'require ' . var_export( __DIR__ . '/wp-stub.php', true ) . '; foreach ( array( "content", "courses" ) as $f ) { require ZANDI_THEME . "/inc/$f.php"; } $o = array(); foreach ( zandi_courses_data() as $s => $c ) { $o[ $s ] = zandi_course_next_price( $c ); } echo json_encode( $o );'
	)
);
$zandi_catalogue = (array) json_decode( (string) $zandi_probe, true );
check( 'A1 announces ۱۳٬۹۹۰٬۰۰۰ with no product linked', $zandi_catalogue['a1'] ?? null, 13990000 );
check( 'A2 announces ۱۵٬۹۹۰٬۰۰۰', $zandi_catalogue['a2'] ?? null, 15990000 );
check( 'B1 announces ۱۷٬۹۹۰٬۰۰۰', $zandi_catalogue['b1'] ?? null, 17990000 );
foreach ( array( 'conversation-a1', 'conversation-a2', 'conversation-b1' ) as $zandi_conv_slug ) {
	check( $zandi_conv_slug . ' announces nothing — not part of the rise', $zandi_catalogue[ $zandi_conv_slug ] ?? null, 0 );
}

/* ---------------------------------------------------------------------- */
echo "\n— From the product: WooCommerce's own sale —\n";

$zandi_products = array(
	'a1' => 101,
	'a2' => 102,
	'b1' => 103,
);
$GLOBALS['stub_product_ids'] = array_values( $zandi_products );
foreach ( $zandi_products as $zandi_slug => $zandi_id ) {
	update_post_meta( $zandi_id, '_zandi_course', $zandi_slug );
}

$GLOBALS['stub_regular'] = array(
	101 => '13990000',
	102 => '15990000',
	103 => '17990000',
);
$GLOBALS['stub_sale'] = array(
	101 => '8970000',
	102 => '9970000',
	103 => '',
);

$a1 = zandi_get_course( 'a1' );
$a2 = zandi_get_course( 'a2' );
$b1 = zandi_get_course( 'b1' );

check( 'A1: today\'s price is the sale price', (int) $a1['price_toman'], 8970000 );
check( 'A1: the coming price is the regular price', zandi_course_next_price( $a1 ), 13990000 );
check( 'A2: the same, with its own figures', array( (int) $a2['price_toman'], zandi_course_next_price( $a2 ) ), array( 9970000, 15990000 ) );
check( 'B1 with no sale price: the new price IS the price, and nothing is crossed', array( (int) $b1['price_toman'], zandi_course_next_price( $b1 ) ), array( 17990000, 0 ) );

/*
 * The products as the owner has them before touching the rise: linked, priced
 * at today's figure, no sale. The catalogue's figure stands.
 */
/*
 * The products as the owner has them before touching the rise: linked, priced
 * at today's figure, no sale. The course data is cached for the request, so
 * these go through the price filter itself, the way a fresh page load would.
 */
$zandi_saved     = array( $GLOBALS['stub_regular'], $GLOBALS['stub_sale'] );
$zandi_catalogue = array(
	'a1' => array( 'slug' => 'a1', 'price_toman' => 8970000, 'price_next_toman' => 13990000 ),
	'a2' => array( 'slug' => 'a2', 'price_toman' => 9970000, 'price_next_toman' => 15990000 ),
	'b1' => array( 'slug' => 'b1', 'price_toman' => 11970000, 'price_next_toman' => 17990000 ),
);
$zandi_load = function ( $slug ) use ( $zandi_catalogue ) {
	$courses = zandi_woo_live_prices( $zandi_catalogue );
	return $courses[ $slug ];
};

$GLOBALS['stub_regular'] = array( 101 => '8970000', 102 => '9970000', 103 => '11970000' );
$GLOBALS['stub_sale']    = array();
check(
	'linked, today\'s price, no sale: the catalogue\'s coming prices show',
	array( zandi_course_next_price( $zandi_load( 'a1' ) ), zandi_course_next_price( $zandi_load( 'a2' ) ), zandi_course_next_price( $zandi_load( 'b1' ) ) ),
	array( 13990000, 15990000, 17990000 )
);

$GLOBALS['stub_regular'][101] = '13990000';
check( 'the rise: A1\'s price set to ۱۳٬۹۹۰٬۰۰۰ — the line goes by itself', zandi_course_next_price( $zandi_load( 'a1' ) ), 0 );
check( 'and A1 now costs it', (int) $zandi_load( 'a1' )['price_toman'], 13990000 );

$GLOBALS['stub_regular'][101] = '14500000';
check( 'a rise to another figure ends the line too — never a cross under a price that arrived', zandi_course_next_price( $zandi_load( 'a1' ) ), 0 );

$GLOBALS['stub_regular'] = array( 101 => '12500000' );
$GLOBALS['stub_sale']    = array( 101 => '8970000' );
check( 'a sale set in wp-admin names its own coming price, over the catalogue\'s', zandi_course_next_price( $zandi_load( 'a1' ) ), 12500000 );

list( $GLOBALS['stub_regular'], $GLOBALS['stub_sale'] ) = $zandi_saved;

/* ---------------------------------------------------------------------- */
echo "\n— On the page —\n";

$zandi_hero = render_part( 'hero', $a1 );
check_true( 'the hero sets today\'s price in the heavier class', false !== strpos( $zandi_hero, 'class="c-price c-price--now"' ) );
check_true( 'and today\'s figure is the one in it', false !== strpos( $zandi_hero, '۸,۹۷۰,۰۰۰' ) );
check_true( 'the coming price is under it, crossed', false !== strpos( $zandi_hero, '<span class="c-price-next__amount">۱۳,۹۹۰,۰۰۰</span>' ) );
check_true( 'today\'s comes first', strpos( $zandi_hero, '۸,۹۷۰,۰۰۰' ) < strpos( $zandi_hero, '۱۳,۹۹۰,۰۰۰' ) );
check_true( 'the euro is untouched — «Eu not now»', false !== strpos( $zandi_hero, '۲۱۹' ) );

$zandi_closing = render_part( 'closing', $a1 );
check_true( 'the closing block says it too, above its button', false !== strpos( $zandi_closing, 'c-price-next c-price-next--center' ) && strpos( $zandi_closing, 'c-price-next' ) < strpos( $zandi_closing, 'c-btn' ) );
check_true( 'and its button charges today\'s price', false !== strpos( $zandi_closing, '۸,۹۷۰,۰۰۰ تومان' ) );

$zandi_b1_hero = render_part( 'hero', $b1 );
check_true( 'a course with no rise: no heavier class', false === strpos( $zandi_b1_hero, 'c-price--now' ) );
check_true( 'and no crossed line', false === strpos( $zandi_b1_hero, 'c-price-next' ) );

$zandi_conv = render_part( 'hero', zandi_get_course( 'conversation-a1' ) );
check_true( 'the conversation courses are not part of it', false === strpos( $zandi_conv, 'c-price-next' ) );

check_true( 'the other-courses row prints it under each card\'s price', false !== strpos( file_get_contents( ZANDI_THEME . '/template-parts/course/other-courses.php' ), "zandi_price_next_markup( \$zandi_next, 'c-price-next--sm' )" ) );

/* ---------------------------------------------------------------------- */
echo "\n— /shop/ and the product page —\n";

$zandi_shop = zandi_woo_course_sale_price_html( '<del>13,990,000</del> <ins>8,970,000</ins>', new WC_Product( 101 ) );
check_true( 'WooCommerce\'s own strike is replaced by the same line', false !== strpos( $zandi_shop, 'c-price-next--shop' ) && false === strpos( $zandi_shop, '<del>' ) );
check_true( 'as spans, because it sits inside WooCommerce\'s <p>', false === strpos( $zandi_shop, '<p' ) );
check( 'a course not on sale keeps WooCommerce\'s own markup', zandi_woo_course_sale_price_html( 'as-is', new WC_Product( 103 ) ), 'as-is' );
check( 'and so does a product that is not a course', zandi_woo_course_sale_price_html( 'as-is', new WC_Product( 999 ) ), 'as-is' );

/* ---------------------------------------------------------------------- */
echo "\n— The cross itself —\n";

$zandi_style   = file_get_contents( ZANDI_THEME . '/style.css' );
$zandi_courses = file_get_contents( ZANDI_THEME . '/assets/css/courses.css' );
check_true( 'is drawn diagonally — a level line hides the Persian zero, a mid-height dot', false !== strpos( $zandi_style, '--cross: linear-gradient(to bottom right' ) );
check_true( 'and courses.css draws it with that token', false !== strpos( $zandi_courses, 'background: var(--cross);' ) );
check_true( 'today\'s price is Peyda\'s heaviest weight', false !== strpos( $zandi_courses, "font-weight: 900;" ) && false !== strpos( file_get_contents( ZANDI_THEME . '/functions.php' ), "900 => array( 'PeydaWeb-Black', 'Peyda-Black' )" ) );
check_true( 'and that weight ships in the theme', file_exists( ZANDI_THEME . '/assets/fonts/peyda/PeydaWeb-Black.woff2' ) );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
