<?php
/**
 * VIP: one purchase, every course, one licence, six months of podcast.
 *
 * COMMAND LINE ONLY. The theme directory is served over HTTP, so every file in
 * it has to assume a stranger can request it. `php tests/test-vip.php` runs it;
 * a browser gets nothing.
 *
 * What is pinned, and why each one would fail silently on the live site:
 *
 *   - With no VIP product linked, nothing changes. The file ships before the
 *     owner has made the product, so it has to be inert until she does.
 *   - A VIP order owns exactly the five courses — and not مکالمه B1, which is
 *     «به‌زودی» and may not be sold to anybody.
 *   - The five courses share ONE licence, the VIP product's, in the panel.
 *   - The VIP's course cards do not claim the courses' thirty-day gift.
 *   - 180 podcast days, through the same stacking rule as a plan, and the VIP
 *     never takes over the six-month plan's button even if days are typed in.
 *   - The SpotPlayer request carries every course ID as a list.
 *   - A refund (no paid order) takes it all back.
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

/* A product: its price and whether WooCommerce would sell it. */
class WC_Product {
	public $id;
	public function __construct( $id ) { $this->id = (int) $id; }
	public function get_id() { return $this->id; }
	public function get_price() { return isset( $GLOBALS['stub_prices'][ $this->id ] ) ? (string) $GLOBALS['stub_prices'][ $this->id ] : ''; }
	public function is_purchasable() { return (bool) apply_filters( 'woocommerce_is_purchasable', true, $this ); }
	public function is_in_stock() { return true; }
}

/* An order line and an order, as much as ownership and the podcast ask. */
class WC_Order_Item_Stub {
	private $product;
	public function __construct( $product ) { $this->product = (int) $product; }
	public function get_product_id() { return $this->product; }
	public function get_quantity() { return 1; }
	public function get_meta( $key ) { return ''; }
}

class WC_Order {
	private $customer;
	private $items;
	private $paid;
	public function __construct( $customer, $products, $paid ) {
		$this->customer = (int) $customer;
		$this->items    = array_map( function ( $p ) { return new WC_Order_Item_Stub( $p ); }, (array) $products );
		$this->paid     = (int) $paid;
	}
	public function get_customer_id() { return $this->customer; }
	public function get_items() { return $this->items; }
	public function get_date_paid() { return ( new DateTimeImmutable() )->setTimestamp( $this->paid ); }
	public function get_date_created() { return $this->get_date_paid(); }
}

function wc_get_product( $id ) { return $id ? new WC_Product( $id ) : false; }
function wc_get_order( $id ) { return false; }

foreach ( array( 'content', 'courses', 'panel', 'icons', 'template-tags', 'auth', 'placement', 'podcast' ) as $zandi_file ) {
	require ZANDI_THEME . '/inc/' . $zandi_file . '.php';
}

$zandi_src = file_get_contents( ZANDI_THEME . '/inc/woocommerce.php' );
$zandi_src = preg_replace( '/^function\s+zandi_woo_active\b/m', 'function _stubbed_zandi_woo_active', $zandi_src );

$GLOBALS['stub_woo_active'] = true;
eval( '?>' . $zandi_src );

require ZANDI_THEME . '/inc/vip.php';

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

/*
 * The catalogue's products. IDs are arbitrary; the link is the meta, exactly as
 * in wp-admin. The map is read once per request and cached, so every product
 * is registered before anything asks — including the VIP, which the first
 * block below hides through the filter instead.
 */
$zandi_products = array(
	'a1'              => 101,
	'a2'              => 102,
	'b1'              => 103,
	'conversation-a1' => 104,
	'conversation-a2' => 105,
	'vip'             => 200,
);
$zandi_spot = array(
	101 => '5d2ee35bcddc092a304ae5a1',
	102 => '5d2ee35bcddc092a304ae5a2',
	103 => '5d2ee35bcddc092a304ae5b1',
	104 => '5d2ee35bcddc092a304ae5c1',
	105 => '5d2ee35bcddc092a304ae5c2',
);

$GLOBALS['stub_product_ids'] = array_values( $zandi_products );

foreach ( $zandi_products as $zandi_slug => $zandi_id ) {
	update_post_meta( $zandi_id, '_zandi_course', $zandi_slug );

	if ( isset( $zandi_spot[ $zandi_id ] ) ) {
		update_post_meta( $zandi_id, '_zandi_spotplayer_course_id', $zandi_spot[ $zandi_id ] );
	}
}

// The six-month podcast plan, a real plan product with 180 days.
update_post_meta( 300, '_zandi_podcast_days', 180 );

$GLOBALS['stub_current_user'] = 0;
$GLOBALS['stub_logged_in']    = false;

/* ---------------------------------------------------------------------- */
echo "\n— The offer —\n";

check( 'the five courses the owner named, in catalogue order', zandi_vip_courses(), array( 'a1', 'a2', 'b1', 'conversation-a1', 'conversation-a2' ) );
check_true( 'مکالمه B1 is not in it — it is «به‌زودی»', ! zandi_vip_includes( 'conversation-b1' ) );
check( 'six months of podcast, the length of the six-month plan', zandi_vip_podcast_days(), 180 );
check( 'five private sessions with Shima', zandi_vip_private_sessions(), 5 );
check( 'an hour each, said the way a reader says it', zandi_vip_session_length_text(), 'یک ساعته' );

$zandi_len = function ( $minutes ) {
	return function ( $offer ) use ( $minutes ) {
		$offer['session_minutes'] = $minutes;
		return $offer;
	};
};
foreach ( array( 90 => '۹۰ دقیقه‌ای', 120 => '۲ ساعته', 0 => '' ) as $zandi_min => $zandi_want ) {
	$zandi_f = $zandi_len( $zandi_min );
	add_filter( 'zandi_vip_offer', $zandi_f );
	check( "a {$zandi_min}-minute session reads «{$zandi_want}»", zandi_vip_session_length_text(), $zandi_want );
	remove_filter( 'zandi_vip_offer', $zandi_f );
}
check( 'and the filter is gone again', zandi_vip_session_length_text(), 'یک ساعته' );

$zandi_all_copy = implode( ' ', array_map( 'strval', zandi_vip_copy() ) );
check_true( 'no VIP copy calls the sessions free — they are part of what VIP buys', false === mb_strpos( $zandi_all_copy, 'رایگان' ) );
check_true( '«VIP» is offered in the «دوره‌ی مرتبط» dropdown', isset( zandi_course_link_options()['vip'] ) );
check_true( 'and every course still is', count( array_intersect_key( zandi_course_link_options(), zandi_courses_raw() ) ) === count( zandi_courses_raw() ) );

/* ---------------------------------------------------------------------- */
echo "\n— Inert until a product is linked —\n";

/*
 * Product 200 exists but nobody has chosen «VIP» for it yet. The map is built
 * directly here, not through the cached getter, so the linked state below
 * starts from a cold cache.
 */
$zandi_saved_meta = $GLOBALS['stub_post_meta'][200];
unset( $GLOBALS['stub_post_meta'][200] );
$GLOBALS['stub_product_ids'] = array( 101, 102, 103, 104, 105 );

check( 'no VIP product, no VIP in the map', isset( zandi_build_course_product_map()['vip'] ), false );
check_true( 'an order for an unlinked product is not a VIP', ! zandi_product_is_vip( 200 ) );
check( 'and grants no podcast days', zandi_podcast_item_days( 200 ), 0 );
check( 'and adds nothing to the receipt', zandi_vip_receipt_line( new WC_Order( 1, array( 200 ), 1765000000 ) ), '' );

$GLOBALS['stub_post_meta'][200] = $zandi_saved_meta;
$GLOBALS['stub_product_ids']    = array_values( $zandi_products );

check( 'linked: the map holds the VIP like a course', zandi_course_product_id( 'vip' ), 200 );
check( 'and zandi_vip_product_id() finds it', zandi_vip_product_id(), 200 );
check_true( 'zandi_product_is_vip() reads the link off the product', zandi_product_is_vip( 200 ) && ! zandi_product_is_vip( 101 ) );
check_true( 'a course product is still a course, not a VIP', 'a1' === zandi_product_course_slug( 101 ) && '' === zandi_product_course_slug( 200 ) );

/* ---------------------------------------------------------------------- */
echo "\n— A student who bought the VIP —\n";

$zandi_vip_user = 11;
$GLOBALS['stub_orders'][ $zandi_vip_user ] = array( new WC_Order( $zandi_vip_user, array( 200 ), 1765000000 ) );

check_true( 'is a VIP', zandi_student_is_vip( $zandi_vip_user ) );

foreach ( zandi_vip_courses() as $zandi_slug ) {
	check_true( "owns $zandi_slug", zandi_student_owns_course( $zandi_vip_user, $zandi_slug ) );
}

check_true( 'does NOT own مکالمه B1', ! zandi_student_owns_course( $zandi_vip_user, 'conversation-b1' ) );

$zandi_cards = zandi_student_courses( $zandi_vip_user );
check( 'the panel lists exactly the five', array_column( $zandi_cards, 'slug' ), zandi_vip_courses() );
check_true( 'each card is marked as part of the VIP', count( array_filter( array_column( $zandi_cards, 'vip' ) ) ) === 5 );
check_true( 'each card takes its licence from the VIP product', array_column( $zandi_cards, 'licence_from' ) === array_fill( 0, 5, array( 200 ) ) );
check( 'no card claims a course\'s thirty-day gift', array_sum( array_column( $zandi_cards, 'podcast_days' ) ), 0 );

$GLOBALS['stub_current_user'] = $zandi_vip_user;
$GLOBALS['stub_logged_in']    = true;
check( 'every course page offers «رفتن به دوره»', array_unique( array_map( 'zandi_course_enrol_state', zandi_vip_courses() ) ), array( 'owned' ) );
check( 'the VIP itself reads as owned', zandi_vip_enrol_state(), 'owned' );
check_true( 'the shop will not sell them the VIP again', ! ( new WC_Product( 200 ) )->is_purchasable() );
check_true( 'nor any course in it', ! ( new WC_Product( 101 ) )->is_purchasable() && ! ( new WC_Product( 105 ) )->is_purchasable() );
$GLOBALS['stub_current_user'] = 0;
$GLOBALS['stub_logged_in']    = false;

/* ---------------------------------------------------------------------- */
echo "\n— One licence —\n";

/*
 * The SpotPlayer plugin keeps licences in its own table and hands them back
 * per product. Stubbed with one licence on the VIP product — the only one the
 * plugin would make for a VIP order.
 */
function zandi_spotplayer_get_user_licenses( $user_id ) {
	return isset( $GLOBALS['stub_spot'][ $user_id ] ) ? $GLOBALS['stub_spot'][ $user_id ] : array();
}

/*
 * A new student: the bridge caches a student's licences for the request, and
 * the one above was already read before it had any.
 */
$zandi_licensed = 15;
$GLOBALS['stub_orders'][ $zandi_licensed ] = array( new WC_Order( $zandi_licensed, array( 200 ), 1765000000 ) );
$GLOBALS['stub_spot'][ $zandi_licensed ]   = array(
	(object) array(
		'product_id'   => 200,
		'license_key'  => 'VIP-KEY-0001',
		'download_url' => '/5e07/91d0/',
	),
);

$zandi_cards = zandi_student_courses( $zandi_licensed );
check( 'all five cards show the same one key', array_unique( array_column( $zandi_cards, 'licence' ) ), array( 'VIP-KEY-0001' ) );
check( 'and the same player link', array_unique( array_column( $zandi_cards, 'player' ) ), array( 'https://dl.spotplayer.ir/5e07/91d0/' ) );

$zandi_payload = zandi_spotplayer_shape_payload(
	array( 'course_id' => 'x' ),
	array(
		'course_id' => implode( ', ', $zandi_spot ),
		'phone'     => '09120000000',
	)
);
check( 'the SpotPlayer request lists every course ID, in one licence', $zandi_payload['course'], array_values( $zandi_spot ) );
check_true( 'and keeps the phone as the watermark', '09120000000' === $zandi_payload['watermark']['texts'][0]['text'] );

check(
	'a careless paste still parses: Persian comma, spaces, newlines, a repeat',
	zandi_spotplayer_course_ids( "aaa، bbb\nccc ;aaa" ),
	array( 'aaa', 'bbb', 'ccc' )
);
check( 'a single course\'s ID is still a list of one', zandi_spotplayer_shape_payload( array(), array( 'course_id' => 'abc' ) )['course'], array( 'abc' ) );

update_post_meta( 200, '_zandi_spotplayer_course_id', implode( ',', array( $zandi_spot[101], $zandi_spot[102], $zandi_spot[103], $zandi_spot[104] ) ) );
$zandi_check = zandi_vip_licence_check( 200 );
check( 'the editor notices the VIP product is missing مکالمه A2\'s ID', $zandi_check['absent'], array( 'conversation-a2' ) );
check( 'and offers the exact line to paste', $zandi_check['expected'], implode( ',', $zandi_spot ) );

update_post_meta( 200, '_zandi_spotplayer_course_id', $zandi_check['expected'] );
$zandi_check = zandi_vip_licence_check( 200 );
check_true( 'pasted: nothing absent, nothing extra', ! $zandi_check['absent'] && ! $zandi_check['extra'] && ! $zandi_check['missing'] );

/* ---------------------------------------------------------------------- */
echo "\n— Six months of podcast —\n";

check( 'the VIP line is worth 180 days', zandi_podcast_item_days( 200 ), 180 );
check( 'two in one order still 180 — the gift is the offer\'s', zandi_podcast_item_days( 200, 2 ), 180 );
check( 'a course line is still its own thirty', zandi_podcast_item_days( 101 ), 30 );

$zandi_paid = 1765000000;
check( 'the expiry is 180 days after paying', zandi_podcast_compute_expiry( $zandi_vip_user ), $zandi_paid + 180 * DAY_IN_SECONDS );

$zandi_both = 12;
$GLOBALS['stub_orders'][ $zandi_both ] = array(
	new WC_Order( $zandi_both, array( 300 ), $zandi_paid ),
	new WC_Order( $zandi_both, array( 200 ), $zandi_paid + 10 * DAY_IN_SECONDS ),
);
check( 'bought during a running plan, it stacks on the end instead of burning it', zandi_podcast_compute_expiry( $zandi_both ), $zandi_paid + 360 * DAY_IN_SECONDS );

/*
 * The mistake the admin notice exists for: «روز دسترسی پادکست» typed into the
 * VIP product as well. The plan map is keyed by days and the last product wins,
 * so without the skip the six-month card on /podcast/ would sell the VIP.
 */
function wc_get_products( $args ) { return array( new WC_Product( 300 ), new WC_Product( 200 ) ); }
update_post_meta( 200, '_zandi_podcast_days', 180 );
check( 'the six-month plan card sells the plan, never the VIP', zandi_podcast_product_for_days( 180 ), 300 );
unset( $GLOBALS['stub_post_meta'][200]['_zandi_podcast_days'] );

/* ---------------------------------------------------------------------- */
echo "\n— Bought one course first, then the VIP —\n";

$zandi_upgrade = 13;
$GLOBALS['stub_orders'][ $zandi_upgrade ] = array(
	new WC_Order( $zandi_upgrade, array( 101 ), $zandi_paid ),
	new WC_Order( $zandi_upgrade, array( 200 ), $zandi_paid + DAY_IN_SECONDS ),
);
$GLOBALS['stub_spot'][ $zandi_upgrade ] = array(
	(object) array( 'product_id' => 101, 'license_key' => 'A1-OWN', 'download_url' => '' ),
	(object) array( 'product_id' => 200, 'license_key' => 'VIP-KEY-0002', 'download_url' => '' ),
);
$zandi_cards = array_column( zandi_student_courses( $zandi_upgrade ), null, 'slug' );
check( 'A1 keeps the licence they bought it with', $zandi_cards['a1']['licence'], 'A1-OWN' );
check( 'the rest open with the VIP\'s', $zandi_cards['b1']['licence'], 'VIP-KEY-0002' );
check( 'A1 keeps its own thirty-day gift card', $zandi_cards['a1']['podcast_days'], 30 );
check( 'the podcast is both: thirty, then 180 on the end', zandi_podcast_compute_expiry( $zandi_upgrade ), $zandi_paid + 210 * DAY_IN_SECONDS );

/* ---------------------------------------------------------------------- */
echo "\n— Refunded —\n";

$zandi_refunded = 14;
$GLOBALS['stub_orders'][ $zandi_refunded ] = array(); // No paid order any more.
check_true( 'not a VIP', ! zandi_student_is_vip( $zandi_refunded ) );
check_true( 'owns none of the five', ! array_filter( array_map( function ( $s ) use ( $zandi_refunded ) { return zandi_student_owns_course( $zandi_refunded, $s ); }, zandi_vip_courses() ) ) );
check( 'no podcast days', zandi_podcast_compute_expiry( $zandi_refunded ), 0 );

/* ---------------------------------------------------------------------- */
echo "\n— The owner's students screen —\n";

zandi_sync_owned_courses( $zandi_vip_user );
$zandi_owned = get_user_meta( $zandi_vip_user, 'zandi_course_owned' );
sort( $zandi_owned );
$zandi_want = array_merge( array( 'vip' ), zandi_vip_courses() );
sort( $zandi_want );
check( 'the mirror holds «vip» and the five, so the screen can filter by either', $zandi_owned, $zandi_want );
check( '«vip» reads as VIP, not as a slug', zandi_link_label( 'vip' ), 'VIP' );

/* ---------------------------------------------------------------------- */
echo "\n— The receipt —\n";

$zandi_line = zandi_vip_receipt_line( new WC_Order( 1, array( 200 ), $zandi_paid ) );
check( 'says what opened, and the sessions', $zandi_line, 'هر ۵ دوره با یک لایسنس برات باز شد، به علاوه‌ی ۱۸۰ روز اشتراک پادکست. ۵ جلسه‌ی خصوصی یک ساعته با شیما هم جزو خریدته؛ برای زمانشون از صفحه تماس هماهنگ کن.' );

$zandi_none = function ( $offer ) {
	$offer['private_sessions'] = 0;
	return $offer;
};
add_filter( 'zandi_vip_offer', $zandi_none );
check( 'a VIP without sessions says nothing about them', zandi_vip_receipt_line( new WC_Order( 1, array( 200 ), $zandi_paid ) ), 'هر ۵ دوره با یک لایسنس برات باز شد، به علاوه‌ی ۱۸۰ روز اشتراک پادکست.' );
remove_filter( 'zandi_vip_offer', $zandi_none );
check( 'and says nothing on a course order', zandi_vip_receipt_line( new WC_Order( 1, array( 101 ), $zandi_paid ) ), '' );

/* ---------------------------------------------------------------------- */
echo "\n— What it costs bought one by one —\n";

$zandi_sum = 0;
foreach ( zandi_vip_courses() as $zandi_slug ) {
	$zandi_sum += (int) zandi_courses_raw()[ $zandi_slug ]['price_toman'];
}
$zandi_sum += 1990000; // The six-month plan's quoted price.
check( 'the five courses plus the six-month plan', zandi_vip_separate_total(), $zandi_sum );

$GLOBALS['stub_prices'][101] = '8500000';
check( 'a linked product\'s price wins, as on the course page', zandi_vip_separate_total(), $zandi_sum - 8970000 + 8500000 );

$GLOBALS['stub_prices'][103] = '0';
check( 'a part with no price means no total, rather than a smaller one', zandi_vip_separate_total(), 0 );

check( 'no VIP price is invented while the product has none', zandi_vip_price(), 0 );
$GLOBALS['stub_prices'][200] = '30000000';
check( 'the product\'s price is the VIP\'s price', zandi_vip_price(), 30000000 );

/* ---------------------------------------------------------------------- */
echo "\n— The pages: /vip/, the tile, the pass (owner's choice, 17 December 2026) —\n";

function vip_render( $slug, $args = array() ) {
	ob_start();
	get_template_part( $slug, null, $args );
	return (string) ob_get_clean();
}

function vip_page() {
	$html = '';
	foreach ( array( 'hero', 'what', 'courses', 'buy', 'steps', 'faq' ) as $part ) {
		$html .= vip_render( 'template-parts/vip/' . $part );
	}
	return $html;
}

// The owner's price of 19 December 2026, ۱۰۰ میلیون تومان, set on the product.
$GLOBALS['stub_prices'][200] = '100000000';
$GLOBALS['stub_current_user'] = 0;
$GLOBALS['stub_logged_in']    = false;

$functions = file_get_contents( ZANDI_THEME . '/functions.php' );
check_true( 'a rewrite rule for /vip/', false !== strpos( $functions, "add_rewrite_rule( zandi_vip_page_slug() . '/?$', 'index.php?zandi_vip=1', 'top' );" ) );
check_true( 'a query var', false !== strpos( $functions, "\$vars[] = 'zandi_vip';" ) );
check_true( 'a parse_request entry, so a plugin flushing the rules cannot kill it', false !== strpos( $functions, "\$wp->query_vars['zandi_vip'] = '1';" ) );
check_true( 'a title filter — a virtual route without one has no <title>', false !== strpos( $functions, "add_filter( 'document_title_parts', 'zandi_vip_title' );" ) );
check_true( 'the virtual-page and canonical guards know it', 2 === substr_count( $functions, 'zandi_is_vip_page() || zandi_is_dictionary()' ) + substr_count( $functions, '! zandi_is_vip_page() && ! zandi_is_dictionary()' ) );
check_true( 'the stylesheet is enqueued by its mtime, never the bare constant', false !== strpos( $functions, "zandi_asset_version( 'assets/css/vip.css' )" ) );
check_true( 'the sitemap lists it only while it is indexable', false !== strpos( file_get_contents( ZANDI_THEME . '/inc/class-zandi-sitemap-provider.php' ), '! zandi_vip_noindex()' ) );

check( 'its address', zandi_vip_url(), 'https://example.test/vip/' );
$GLOBALS['stub_options']['permalink_structure'] = '';
check( 'and the «ساده» permalink fallback', zandi_vip_url(), 'https://example.test/?zandi_vip=1' );
unset( $GLOBALS['stub_options']['permalink_structure'] );
check( 'a bounced purchase comes back to /vip/', zandi_vip_enrol_back( 'x', 'vip' ), 'https://example.test/vip/' );
check( 'and a course still to its own page', zandi_vip_enrol_back( 'x', 'a1' ), 'x' );

check( 'the headline, as approved', zandi_vip_headline(), 'پنج دوره و پنج جلسه‌ی خصوصی با شیما، با یک خرید' );
check( 'the lead, as approved', zandi_vip_lead(), 'پنج دوره با یک کلید لایسنس، پنج جلسه‌ی یک ساعته و یک به یک با خود شیما، و شش ماه پادکست Bonjour Monjour.' );
check( 'four numbers', array_column( zandi_vip_stats(), 'value' ), array( '۵', '۵', '۶', '۱' ) );
check( 'the courses by name', zandi_vip_course_names(), 'پایه A1، متوسط A2، پیشرفته B1، مکالمه A1 و مکالمه A2' );

$zandi_page_copy = print_r( zandi_vip_page_copy(), true ) . vip_page();
check_true( 'no page copy calls the sessions free', false === mb_strpos( $zandi_page_copy, 'رایگان' ) );
check_true( 'no «اگه جداگونه بخری»: the VIP costs more than its parts', false === mb_strpos( $zandi_page_copy, 'جداگونه بخری' ) );

$zandi_html = vip_page();
// In millions, the owner's way (19 December 2026): «۱۰۰ میلیون تومان», never
// the full figure, and not «۱۰۰م» — her first wording, which also reads «صدم».
check_true( 'the page prints the product\'s price, short', false !== strpos( $zandi_html, "۱۰۰\u{00A0}میلیون <span class=\"vip-hero__unit\">تومان</span>" ) );
check( 'twice — the hero and the price card', preg_match_all( "/۱۰۰\u{00A0}میلیون <span class=\"vip-(hero|buy)__unit\">تومان</u", $zandi_html ), 2 );
check_true( 'never «۱۰۰,۰۰۰,۰۰۰»', false === strpos( $zandi_html, '۱۰۰,۰۰۰,۰۰۰' ) );
check_true( 'never «۱۰۰م»', false === strpos( $zandi_html, '۱۰۰م' ) );
check( 'the euro price from the offer', zandi_vip_offer()['price_euro'], 1000 );
check( 'written as a course page writes its euro', zandi_vip_price_euro_text(), "۱۰۰۰\u{00A0}€" );
check( 'under both Toman prices, isolated left-to-right', substr_count( $zandi_html, 'یا <span dir="ltr" class="latin">۱۰۰۰' . "\u{00A0}" . '€</span>' ), 2 );

$zandi_no_euro = function ( $offer ) { $offer['price_euro'] = 0; return $offer; };
add_filter( 'zandi_vip_offer', $zandi_no_euro );
check( 'no euro figure, no euro line', preg_match( '/vip-(hero|buy)__alt/', vip_page() ), 0 );
remove_filter( 'zandi_vip_offer', $zandi_no_euro );

check( 'short: a whole number of millions', zandi_price_toman_short( 100000000 ), "۱۰۰\u{00A0}میلیون" );
check( 'short: a fraction keeps its digits, with the Persian separator', zandi_price_toman_short( 99900000 ), "۹۹٫۹\u{00A0}میلیون" );
check( 'short: down to the thousand', zandi_price_toman_short( 8970000 ), "۸٫۹۷\u{00A0}میلیون" );
check( 'short: under a million is the full figure', zandi_price_toman_short( 590000 ), '۵۹۰,۰۰۰' );
check( 'two buy buttons, both posting `vip` to the course handler', substr_count( $zandi_html, 'name="course" value="vip"' ), 2 );
check( 'and only one carries #enrol', substr_count( $zandi_html, 'id="enrol"' ), 1 );
foreach ( zandi_vip_courses() as $zandi_slug ) {
	check_true( "links to $zandi_slug's own page", false !== strpos( $zandi_html, 'href="' . zandi_course_url( $zandi_slug ) . '"' ) );
}
check( 'five quiet «جزئیات دوره» links, not buttons', substr_count( $zandi_html, 'class="vip-course__more"' ), 5 );
check_true( 'each course line is the catalogue\'s, without its flag', false !== strpos( $zandi_html, 'از صفر فرانسه یاد بگیر، بدون اینکه اول از همه بترسی</p>' ) );
check_true( 'it asks about مکالمه B1 while it is «به‌زودی»', false !== mb_strpos( $zandi_html, 'هنوز منتشر نشده و جزو' ) );
check_true( 'the sessions are booked through /contact/ for now', false !== strpos( $zandi_html, 'href="' . zandi_support_url() . '"' ) );
check_true( 'no .reveal anywhere on it', false === strpos( $zandi_html, 'reveal' ) );
check_true( 'it is indexable once the product is on sale', ! zandi_vip_noindex() );

$zandi_off = function () { return false; };
add_filter( 'zandi_vip_on_sale', $zandi_off );
$zandi_html = vip_page();
check_true( 'not on sale: noindex', zandi_vip_noindex() );
check_true( 'and no buy form, the contact page instead', false === strpos( $zandi_html, 'value="vip"' ) && false !== strpos( $zandi_html, 'خرید با هماهنگی' ) );
check( 'no tile under a course button', trim( vip_tile_html( 'a1' ) ), '' );
check( 'no pass on /courses/', trim( vip_pass_html() ), '' );
remove_filter( 'zandi_vip_on_sale', $zandi_off );

function vip_tile_html( $slug ) {
	ob_start();
	zandi_vip_tile( zandi_get_course( $slug ) );
	return (string) ob_get_clean();
}

function vip_pass_html() {
	ob_start();
	zandi_vip_pass();
	return (string) ob_get_clean();
}

$zandi_tile = vip_tile_html( 'a1' );
check_true( 'the tile, on sale, under A1\'s button', false !== strpos( $zandi_tile, 'class="c-vip-tile" href="https://example.test/vip/"' ) );
check_true( 'it says what VIP is in digits', false !== strpos( $zandi_tile, '۵ دوره + ۵ جلسه‌ی خصوصی با شیما' ) );
check_true( 'and the podcast in words', false !== strpos( $zandi_tile, 'و شش ماه پادکست، همه با یک خرید' ) );
check( 'no tile on مکالمه B1, which the VIP does not hold', trim( vip_tile_html( 'conversation-b1' ) ), '' );

$zandi_pass = vip_pass_html();
check_true( 'the pass on /courses/ links to /vip/', false !== strpos( $zandi_pass, 'class="vip-pass" href="https://example.test/vip/"' ) );
check_true( 'and names the five courses, the codes isolated', false !== strpos( $zandi_pass, 'vip-pass-band__list' ) && false !== strpos( $zandi_pass, 'dir="ltr"' ) );

$hero = file_get_contents( ZANDI_THEME . '/template-parts/course/hero.php' );
check_true( 'the hero\'s button no longer carries the podcast gift', false !== strpos( $hero, "'perk'  => false," ) );
check_true( 'and the tile sits under it', false !== strpos( $hero, 'zandi_vip_tile( $course );' ) );
check_true( 'the section page prints the pass on /courses/ only', false !== strpos( file_get_contents( ZANDI_THEME . '/template-section.php' ), "if ( 'courses' === \$zandi_section['slug'] && function_exists( 'zandi_vip_pass' ) )" ) );

$style = file_get_contents( ZANDI_THEME . '/style.css' );
check_true( 'the centred stats and closing link are in style.css\'s restore list', false !== strpos( $style, "\t.vip-stats\n) :is(" ) && false !== strpos( $style, "\n.vip-all,\n" ) );

/* ---------------------------------------------------------------------- */
echo "\n— A VIP student, on the pages and in the panel (option B) —\n";

$zandi_vip_panel_user = 31;
$GLOBALS['stub_orders'][ $zandi_vip_panel_user ] = array( new WC_Order( $zandi_vip_panel_user, array( 200 ), 1765000000 ) );
$GLOBALS['stub_spot'][ $zandi_vip_panel_user ]   = array(
	(object) array(
		'product_id'   => 200,
		'license_key'  => 'VIPKEY-0123456789abcdef',
		'download_url' => '/5e07/91d0/',
	),
);
$GLOBALS['stub_current_user'] = $zandi_vip_panel_user;
$GLOBALS['stub_logged_in']    = true;

check( 'the tile is not offered to somebody who has it', trim( vip_tile_html( 'a1' ) ), '' );
check( 'nor the pass', trim( vip_pass_html() ), '' );
$zandi_html = vip_render( 'template-parts/vip/hero' );
check_true( '/vip/ sends them to their panel instead of selling it again', false !== strpos( $zandi_html, '#vip-key' ) && false === strpos( $zandi_html, 'value="vip"' ) );

$zandi_user = (object) array(
	'ID'           => $zandi_vip_panel_user,
	'display_name' => 'سارا',
	'first_name'   => 'سارا',
);
$zandi_args = array(
	'user' => $zandi_user,
	'vip'  => zandi_student_is_vip( $zandi_vip_panel_user ),
);
check_true( 'the dashboard asks once and passes it down', $zandi_args['vip'] && false !== strpos( file_get_contents( ZANDI_THEME . '/template-dashboard.php' ), "'vip'  => function_exists( 'zandi_student_is_vip' )" ) );

$zandi_panel = vip_render( 'template-parts/panel/welcome', $zandi_args )
	. vip_render( 'template-parts/panel/vip-key', $zandi_args )
	. vip_render( 'template-parts/panel/courses', $zandi_args )
	. vip_render( 'template-parts/panel/vip-sessions', $zandi_args );

check_true( 'a «عضو VIP» pill in place of the red badge', false !== strpos( $zandi_panel, 'panel-vip-badge' ) && false === strpos( $zandi_panel, 'badge--rouge' ) );
check_true( '«جلسه‌های خصوصی» joins the tabs, after «دوره‌های من»', false !== strpos( $zandi_panel, '#my-courses">دوره‌های من</a>' ) && strpos( $zandi_panel, '#vip-sessions">' ) > strpos( $zandi_panel, '#my-courses">' ) );
check( 'the key is printed ONCE, not once per course', substr_count( $zandi_panel, 'VIPKEY-0123456789abcdef' ), 1 );
check_true( 'in the licence block theme.js copies from', false !== strpos( $zandi_panel, '<code class="panel-licence__key" dir="ltr">VIPKEY-0123456789abcdef</code>' ) && false !== strpos( $zandi_panel, 'panel-licence__copy' ) );
check_true( 'and the player\'s download link from the same licence', false !== strpos( $zandi_panel, 'دانلود پلیر' ) && false !== strpos( $zandi_panel, '/5e07/91d0/' ) );
check( 'five course tiles', substr_count( $zandi_panel, 'class="panel-vip-course"' ), 5 );
check( 'no full course cards beside them', substr_count( $zandi_panel, 'class="card panel-course"' ), 0 );
check_true( 'the group label is the panel\'s own — the one string allowed to name the app', false !== strpos( $zandi_panel, zandi_panel_copy()['course_group'] ) );
check_true( 'a card for the private sessions, to /contact/ for now', false !== strpos( $zandi_panel, 'id="vip-sessions"' ) && false !== strpos( $zandi_panel, '۵ جلسه‌ی یک ساعته' ) );
check_true( 'never «رایگان»', false === mb_strpos( $zandi_panel, 'رایگان' ) );

// A second VIP, paid a moment ago: SpotPlayer has not issued the key yet.
$zandi_waiting = 33;
$GLOBALS['stub_orders'][ $zandi_waiting ] = array( new WC_Order( $zandi_waiting, array( 200 ), 1765000000 ) );
$GLOBALS['stub_current_user'] = $zandi_waiting;
$zandi_wait = vip_render( 'template-parts/panel/vip-key', array( 'user' => (object) array( 'ID' => $zandi_waiting ), 'vip' => true ) );
check_true( 'paid, key not issued yet: says so rather than drawing a blank card', false !== strpos( $zandi_wait, 'panel-licence--pending' ) );

$zandi_plain_user = 32;
$GLOBALS['stub_orders'][ $zandi_plain_user ] = array( new WC_Order( $zandi_plain_user, array( 101 ), 1765000000 ) );
$GLOBALS['stub_current_user'] = $zandi_plain_user;
$zandi_plain_args = array(
	'user' => (object) array(
		'ID'           => $zandi_plain_user,
		'display_name' => 'علی',
		'first_name'   => 'علی',
	),
	'vip'  => zandi_student_is_vip( $zandi_plain_user ),
);
$zandi_plain = vip_render( 'template-parts/panel/welcome', $zandi_plain_args ) . vip_render( 'template-parts/panel/courses', $zandi_plain_args );
check_true( 'everybody else\'s panel carries none of it', false === strpos( $zandi_plain, 'panel-vip' ) && false === strpos( $zandi_plain, '#vip-sessions' ) );
check_true( 'and keeps its course card', 1 === substr_count( $zandi_plain, 'class="card panel-course"' ) );

$GLOBALS['stub_current_user'] = 0;
$GLOBALS['stub_logged_in']    = false;

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
