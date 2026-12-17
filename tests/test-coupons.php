<?php
/**
 * کد تخفیف: the field at checkout, the two limits WooCommerce lacks, the FAQ.
 *
 * COMMAND LINE ONLY. `php tests/test-coupons.php`; a browser gets nothing.
 *
 * The owner, 17 December 2026: a place to type a discount code, a question in
 * the FAQ about it, and full control in wp-admin — «how many, how much, from
 * when to when». WooCommerce's coupons do nearly all of it; inc/coupons.php
 * adds the field, a start date and «only these mobile numbers». Pinned here:
 *
 *   - codes follow WooCommerce's own on/off setting, no longer forced off;
 *   - the field works with scripts off: a native <details>, an input and a
 *     button that belong to a form OUTSIDE the checkout form, posting the two
 *     names WooCommerce's own handler reads;
 *   - a refused code comes back in the field with the reason under it, and the
 *     post is turned into a redirect so a reload cannot resend it;
 *   - the start date and the phone list refuse in the student's words, and
 *     check the ORDER's customer when an admin applies a code in wp-admin;
 *   - the Jalali arithmetic agrees with ICU on every day of 1395–1415;
 *   - the FAQ question is on the homepage list and every course page, and
 *     names the field's own words — and disappears when codes are off.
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

/* ---------------------------------------------------------------------------
 * A WooCommerce small enough to read.
 * ------------------------------------------------------------------------ */

$GLOBALS['stub_options']['woocommerce_enable_coupons'] = 'yes';

function wc_coupons_enabled() {
	return apply_filters( 'woocommerce_coupons_enabled', 'yes' === get_option( 'woocommerce_enable_coupons' ) );
}

function wc_get_checkout_url() { return 'https://example.test/checkout/'; }
function wc_format_coupon_code( $code ) { return strtolower( trim( (string) $code ) ); }
function sanitize_textarea_field( $t ) { return trim( strip_tags( (string) $t ) ); }

$GLOBALS['stub_notices'] = array();
function wc_get_notices( $type = '' ) { return $type ? ( $GLOBALS['stub_notices'][ $type ] ?? array() ) : $GLOBALS['stub_notices']; }
function wc_clear_notices() { $GLOBALS['stub_notices'] = array(); }
function wc_add_notice( $message, $type = 'success', $data = array() ) { $GLOBALS['stub_notices'][ $type ][] = array( 'notice' => $message, 'data' => $data ); }

class Zandi_Stub_Session {
	public $data = array();
	public function get( $k ) { return $this->data[ $k ] ?? null; }
	public function set( $k, $v ) { $this->data[ $k ] = $v; }
}

class Zandi_Stub_Cart {
	public $codes = array();
	public function has_discount( $code ) { return in_array( $code, $this->codes, true ); }
}

class Zandi_Stub_Checkout {
	public function is_registration_enabled() { return false; }
	public function is_registration_required() { return true; }
}

class Zandi_Stub_WC {
	public $cart;
	public $session;
	public function __construct() { $this->cart = new Zandi_Stub_Cart(); $this->session = new Zandi_Stub_Session(); }
	public function checkout() { return new Zandi_Stub_Checkout(); }
}

$GLOBALS['stub_wc'] = new Zandi_Stub_WC();
function WC() { return $GLOBALS['stub_wc']; }

class WC_Coupon {
	public $id;
	public $meta = array();
	public $exclude_sale = false;
	public function __construct( $id = 0 ) { $this->id = $id; }
	public function get_meta( $k ) { return $this->meta[ $k ] ?? ''; }
	public function update_meta_data( $k, $v ) { $this->meta[ $k ] = $v; }
	public function delete_meta_data( $k ) { unset( $this->meta[ $k ] ); }
	public function save_meta_data() {}
	public function get_exclude_sale_items() { return $this->exclude_sale; }
}

class WC_Order {
	public $customer = 0;
	public $billing  = '';
	public function get_customer_id() { return $this->customer; }
	public function get_billing_phone() { return $this->billing; }
}

class Zandi_Stub_Discounts {
	public $object;
	public function __construct( $object = null ) { $this->object = $object; }
	public function get_object() { return $this->object; }
}

class WC_Admin_Meta_Boxes {
	public static $errors = array();
	public static function add_error( $e ) { self::$errors[] = $e; }
}

class WC_Product {
	public $id;
	public function __construct( $id ) { $this->id = (int) $id; }
	public function is_on_sale() { return ! empty( $GLOBALS['stub_on_sale'][ $this->id ] ); }
	public function get_name() { return 'product ' . $this->id; }
	public function get_price() { return ''; }
	public function get_regular_price() { return ''; }
	public function get_sale_price() { return ''; }
	public function get_meta( $k ) { return ''; }
	public function is_purchasable() { return true; }
}
function wc_get_product( $id ) { return $id ? new WC_Product( $id ) : false; }

$GLOBALS['stub_fields'] = array();
function woocommerce_wp_text_input( $args ) { $GLOBALS['stub_fields'][ $args['id'] ] = $args; }
function woocommerce_wp_textarea_input( $args ) { $GLOBALS['stub_fields'][ $args['id'] ] = $args; }

if ( ! class_exists( 'Walker_Nav_Menu' ) ) {
	class Walker_Nav_Menu {}
}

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

require ZANDI_THEME . '/inc/coupons.php';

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

/** The refusal a limit throws, or '' when the code passes. */
function refusal( $coupon, $discounts = null ) {
	try {
		zandi_coupon_check_limits( true, $coupon, $discounts );
		return '';
	} catch ( Exception $e ) {
		return $e->getMessage();
	}
}

/** What zandi_coupon_after_apply() does with a post, as [redirect, retry]. */
function after_apply( $post ) {
	$_POST = $post;
	WC()->session->set( 'zandi_coupon_retry', null );
	$GLOBALS['stub_redirect'] = null;

	try {
		zandi_coupon_after_apply();
	} catch ( Zandi_Stub_Redirect $r ) {
		// Expected: the post always ends in a redirect.
	}

	$_POST = array();

	return array( $GLOBALS['stub_redirect'], WC()->session->get( 'zandi_coupon_retry' ) );
}

function render_field() {
	ob_start();
	zandi_coupon_field();
	return (string) ob_get_clean();
}

$GLOBALS['stub_logged_in']    = true;
$GLOBALS['stub_current_user'] = 7;
$GLOBALS['stub_caps']         = true;
update_user_meta( 7, 'zandi_phone', '09121234567' );
update_user_meta( 8, 'billing_phone', '+98 912 765 4321' );

/* ---------------------------------------------------------------------- */
echo "\n— On and off: WooCommerce's own switch —\n";

check( 'on when WooCommerce\'s setting is on', zandi_discount_codes_on(), true );
$GLOBALS['stub_options']['woocommerce_enable_coupons'] = 'no';
check( 'off when it is off — no longer forced off by the theme either way', zandi_discount_codes_on(), false );
check( 'no field while off', render_field(), '' );
check( 'no FAQ question while off', zandi_coupon_faq(), null );
check_true( 'the homepage list does not carry it while off', false === strpos( print_r( zandi_faqs(), true ), 'کد تخفیف' ) );
$GLOBALS['stub_options']['woocommerce_enable_coupons'] = 'yes';

$woo = file_get_contents( ZANDI_THEME . '/inc/woocommerce.php' );
check_true( 'the theme filter passes WooCommerce\'s value through', false !== strpos( $woo, "apply_filters( 'zandi_woo_coupons', (bool) \$enabled )" ) );
check_true( 'WooCommerce\'s own JS-only prompt stays removed', false !== strpos( $woo, "remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );" ) );
check_true( 'functions.php loads the file', false !== strpos( file_get_contents( ZANDI_THEME . '/functions.php' ), "require_once get_theme_file_path( 'inc/coupons.php' );" ) );

/* ---------------------------------------------------------------------- */
echo "\n— The field works with scripts off —\n";

ob_start();
zandi_coupon_form_tag();
$form = (string) ob_get_clean();
check_true( 'an empty form, posting back to checkout', 0 === strpos( $form, '<form id="zandi-coupon-form" class="zandi-coupon-form" method="post" action="https://example.test/checkout/">' ) );
check_true( 'carrying the marker the redirect looks for', false !== strpos( $form, '<input type="hidden" name="zandi_coupon" value="1">' ) );

$field = render_field();
check_true( 'a native <details>, so it opens without JavaScript', false !== strpos( $field, '<details class="zandi-coupon__details">' ) );
check_true( 'closed by default — nobody is sent hunting for a code', false === strpos( $field, '<details class="zandi-coupon__details" open>' ) );
check_true( '«کد تخفیف داری؟» on the toggle', false !== strpos( $field, '<summary class="zandi-coupon__toggle">کد تخفیف داری؟</summary>' ) );
check_true( 'the input is named coupon_code, the name WooCommerce reads', false !== strpos( $field, 'name="coupon_code"' ) );
check_true( 'the button is named apply_coupon, the other name it reads', false !== strpos( $field, 'name="apply_coupon"' ) );
check( 'both belong to the outside form, not the checkout form', substr_count( $field, 'form="zandi-coupon-form"' ), 2 );
check_true( 'the input has a visible label', false !== strpos( $field, '<label class="zandi-coupon__label" for="zandi-coupon-code">کد تخفیف</label>' ) );
check_true( 'no <form> inside the field — it sits inside the checkout form', false === strpos( $field, '<form' ) );
check_true( 'no WooCommerce .input-text class, so checkout.js does not validate it as a billing field', false === strpos( $field, 'input-text' ) );

$GLOBALS['stub_logged_in'] = false;
check( 'nothing for a signed-out visitor stopped at the sign-in gate', render_field(), '' );
$GLOBALS['stub_logged_in'] = true;

/* ---------------------------------------------------------------------- */
echo "\n— After the post: a redirect, and a refusal in the field —\n";

WC()->cart->codes = array( 'yalda' );
$GLOBALS['stub_notices'] = array( 'success' => array( array( 'notice' => 'کد تخفیف با موفقیت اعمال شد.', 'data' => array() ) ) );
list( $to, $retry ) = after_apply( array( 'zandi_coupon' => '1', 'apply_coupon' => '1', 'coupon_code' => 'YALDA' ) );
check( 'an applied code goes back to the order summary', $to, 'https://example.test/checkout/#order_review' );
check( 'with nothing to retry', $retry, null );
check( 'and WooCommerce\'s success notice left where it is', count( wc_get_notices( 'success' ) ), 1 );

WC()->cart->codes = array();
$GLOBALS['stub_notices'] = array(
	'error'  => array( array( 'notice' => 'کد تخفیف "nope" وجود ندارد!', 'data' => array() ) ),
	'notice' => array( array( 'notice' => 'something else', 'data' => array() ) ),
);
list( $to, $retry ) = after_apply( array( 'zandi_coupon' => '1', 'apply_coupon' => '1', 'coupon_code' => 'nope' ) );
check( 'a refused code goes back to the field', $to, 'https://example.test/checkout/#zandi-coupon' );
check( 'remembering what was typed', $retry['code'] ?? null, 'nope' );
check( 'and WooCommerce\'s reason', $retry['errors'] ?? null, array( 'کد تخفیف "nope" وجود ندارد!' ) );
check( 'the reason is moved out of the notices at the top', wc_get_notices( 'error' ), array() );
check( 'every other notice is kept', count( wc_get_notices( 'notice' ) ), 1 );

$field = render_field();
check_true( 'the field opens by itself after a refusal', false !== strpos( $field, '<details class="zandi-coupon__details" open>' ) );
check_true( 'with the code still in it', false !== strpos( $field, 'value="nope"' ) );
check_true( 'the reason under it, announced', false !== strpos( $field, 'role="alert"' ) && false !== strpos( $field, 'وجود ندارد' ) );
check_true( 'and tied to the input', false !== strpos( $field, 'aria-invalid="true" aria-describedby="zandi-coupon-error"' ) );
check_true( 'shown once — the next view is clean', false === strpos( render_field(), 'open>' ) );

list( $to, $retry ) = after_apply( array( 'zandi_coupon' => '1', 'apply_coupon' => '1', 'coupon_code' => '' ) );
check( 'an empty field says what to do', $retry['errors'] ?? null, array( 'کد تخفیف رو بنویس، بعد «اعمال» رو بزن.' ) );

list( $to, $retry ) = after_apply( array( 'apply_coupon' => '1', 'coupon_code' => 'x' ) );
check( 'a post without the marker is not this field\'s — no redirect', $to, null );

/* ---------------------------------------------------------------------- */
echo "\n— From when: the start date —\n";

$coupon = new WC_Coupon( 1 );
check( 'no start date, no refusal', refusal( $coupon ), '' );

$coupon->meta['_zandi_coupon_starts'] = time() + 3 * DAY_IN_SECONDS;
$msg = refusal( $coupon );
check_true( 'refused before it starts', 0 === strpos( $msg, 'این کد تخفیف هنوز فعال نشده؛ از ' ) );
check_true( 'naming the day, in Jalali and Persian digits', (bool) preg_match( '#از [۰-۹]{4}/[۰-۹]{2}/[۰-۹]{2} می‌شه#u', $msg ) );

$coupon->meta['_zandi_coupon_starts'] = time() - 60;
check( 'usable once it has started', refusal( $coupon ), '' );
check( 'an earlier refusal is left alone', zandi_coupon_check_limits( false, $coupon ), false );

/* ---------------------------------------------------------------------- */
echo "\n— For whom: the mobile numbers —\n";

$coupon = new WC_Coupon( 2 );
$coupon->meta['_zandi_coupon_phones'] = array( '09121234567' );
check( 'the student it was given to can use it', refusal( $coupon ), '' );

$GLOBALS['stub_current_user'] = 9;
update_user_meta( 9, 'zandi_phone', '09350000000' );
check( 'anybody else is told it is not theirs', refusal( $coupon ), 'این کد تخفیف برای حساب دیگه‌ایه.' );

$GLOBALS['stub_logged_in'] = false;
check( 'a signed-out visitor is asked to sign in', refusal( $coupon ), 'این کد تخفیف مخصوص یه حساب خاصه؛ اول وارد حسابت شو.' );
$GLOBALS['stub_logged_in'] = true;

$order           = new WC_Order();
$order->customer = 7;
check( 'in wp-admin, the ORDER\'s customer is checked, not the admin', refusal( $coupon, new Zandi_Stub_Discounts( $order ) ), '' );
$order->customer = 0;
$order->billing  = '0912 123 4567';
check( 'a guest order is checked by its billing number', refusal( $coupon, new Zandi_Stub_Discounts( $order ) ), '' );
$GLOBALS['stub_current_user'] = 7;

/* ---------------------------------------------------------------------- */
echo "\n— wp-admin: typing the limits —\n";

$coupon = new WC_Coupon( 3 );
$_POST  = array(
	'zandi_coupon_starts' => '۱۴۰۵/۱۰/۰۱',
	'zandi_coupon_phones' => "۰۹۱۲ ۱۲۳ ۴۵۶۷\n+98 935 000 0000, 0912 1234567،not-a-phone",
);
WC_Admin_Meta_Boxes::$errors = array();
zandi_coupon_save_fields( 3, $coupon );
check( 'a Jalali date is stored as 00:00 that day — 1 Dey 1405 is 22 December 2026', $coupon->meta['_zandi_coupon_starts'] ?? null, gmmktime( 0, 0, 0, 12, 22, 2026 ) );
check( 'numbers in any shape, de-duplicated', $coupon->meta['_zandi_coupon_phones'] ?? null, array( '09121234567', '09350000000' ) );
check_true( 'and what was not a number is named back', 1 === count( WC_Admin_Meta_Boxes::$errors ) && false !== strpos( WC_Admin_Meta_Boxes::$errors[0], 'not-a-phone' ) );

$_POST = array( 'zandi_coupon_phones' => '09121234567 09350000000' );
zandi_coupon_save_fields( 3, $coupon );
check( 'two numbers pasted on one line are both kept', $coupon->meta['_zandi_coupon_phones'] ?? null, array( '09121234567', '09350000000' ) );

$_POST = array( 'zandi_coupon_starts' => '2026-12-25', 'zandi_coupon_phones' => '' );
zandi_coupon_save_fields( 3, $coupon );
check( 'a Gregorian date is read too', $coupon->meta['_zandi_coupon_starts'] ?? null, gmmktime( 0, 0, 0, 12, 25, 2026 ) );
check( 'an empty list removes the restriction', isset( $coupon->meta['_zandi_coupon_phones'] ), false );

WC_Admin_Meta_Boxes::$errors = array();
$_POST = array( 'zandi_coupon_starts' => '1405/13/01' );
zandi_coupon_save_fields( 3, $coupon );
check( 'a date that is not a date keeps the old one', $coupon->meta['_zandi_coupon_starts'] ?? null, gmmktime( 0, 0, 0, 12, 25, 2026 ) );
check_true( 'and says so', 1 === count( WC_Admin_Meta_Boxes::$errors ) && false !== strpos( WC_Admin_Meta_Boxes::$errors[0], '1405/13/01' ) );

$_POST = array( 'zandi_coupon_starts' => '' );
zandi_coupon_save_fields( 3, $coupon );
check( 'emptied, it starts at once', isset( $coupon->meta['_zandi_coupon_starts'] ), false );
$_POST = array();

$GLOBALS['stub_caps'] = false;
$_POST = array( 'zandi_coupon_starts' => '1405/10/01' );
zandi_coupon_save_fields( 3, $coupon );
check( 'nothing is saved without the right to edit the coupon', isset( $coupon->meta['_zandi_coupon_starts'] ), false );
$GLOBALS['stub_caps'] = true;
$_POST = array();

$coupon->meta['_zandi_coupon_starts'] = gmmktime( 0, 0, 0, 12, 22, 2026 );
zandi_coupon_starts_field( 3, $coupon );
check( 'the editor shows the stored day back in Jalali', $GLOBALS['stub_fields']['zandi_coupon_starts']['value'] ?? null, '۱۴۰۵/۱۰/۰۱' );
check_true( 'and in Gregorian, to compare with WooCommerce\'s expiry field', false !== strpos( $GLOBALS['stub_fields']['zandi_coupon_starts']['description'], '2026-12-22' ) );

/* «به‌جز محصولات فروش ویژه» against the price-rise sale. */
update_option( 'zandi_course_product_map', array( 'a1' => 101, 'a2' => 102, 'vip' => 200 ) );
$GLOBALS['stub_on_sale'] = array( 101 => true, 200 => true );
$coupon = new WC_Coupon( 4 );
check( 'no warning while sale items are allowed', zandi_coupon_sale_clash( $coupon ), array() );
$coupon->exclude_sale = true;
$clash = zandi_coupon_sale_clash( $coupon );
check( 'excluding sale items names the course on its «قیمت جدید به‌زودی» sale', count( $clash ), 1 );
check_true( 'by its name', isset( $clash[0] ) && false !== strpos( $clash[0], 'A1' ) );

/* ---------------------------------------------------------------------- */
echo "\n— The Jalali arithmetic, against ICU —\n";

if ( class_exists( 'IntlDateFormatter' ) ) {
	$fmt = new IntlDateFormatter( 'en_US@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', IntlDateFormatter::TRADITIONAL, 'y/M/d' );
	$bad = 0;
	$day = gmmktime( 12, 0, 0, 3, 20, 2016 ); // 1 Farvardin 1395.
	$end = gmmktime( 12, 0, 0, 3, 20, 2037 );
	for ( ; $day < $end; $day += DAY_IN_SECONDS ) {
		list( $y, $m, $d ) = array_map( 'intval', explode( '/', $fmt->format( $day ) ) );
		$g = array( (int) gmdate( 'Y', $day ), (int) gmdate( 'n', $day ), (int) gmdate( 'j', $day ) );
		if ( zandi_jalali_to_gregorian( $y, $m, $d ) !== $g || zandi_gregorian_to_jalali( $g[0], $g[1], $g[2] ) !== array( $y, $m, $d ) ) {
			++$bad;
		}
	}
	check( 'every day of 1395–1415 converts both ways as ICU says', $bad, 0 );
} else {
	echo "  skip ext-intl is not installed\n";
}
check( '1 Farvardin 1405 is 21 March 2026', zandi_jalali_to_gregorian( 1405, 1, 1 ), array( 2026, 3, 21 ) );
check( 'a leap year\'s 30 Esfand: 1403', zandi_jalali_to_gregorian( 1403, 12, 30 ), array( 2025, 3, 20 ) );
check( 'Persian digits and dashes', zandi_coupon_parse_date( '۱۴۰۵-۱۰-۰۱' ), gmmktime( 0, 0, 0, 12, 22, 2026 ) );
check( 'month 7 has 30 days, so 1405/07/31 is refused', zandi_coupon_parse_date( '1405/07/31' ), null );
check( 'free text is refused', zandi_coupon_parse_date( 'next week' ), null );

/* ---------------------------------------------------------------------- */
echo "\n— The FAQ: «they will ask it» —\n";

$faq = zandi_coupon_faq();
check( 'the question', $faq['q'] ?? null, 'کد تخفیف دارم؛ کجا واردش کنم؟' );
check_true( 'the answer names the toggle the page shows', false !== strpos( $faq['a'], '«کد تخفیف داری؟»' ) );
check_true( 'and the button', false !== strpos( $faq['a'], '«اعمال»' ) );
check_true( 'and sends a question to the contact page, never a channel', false !== strpos( $faq['a'], 'از صفحه تماس بپرس' ) && false === strpos( $faq['a'], 't.me' ) );

$home = zandi_faqs();
$qs   = array_column( $home, 'question' );
check_true( 'on the homepage and /contact/ list', in_array( 'کد تخفیف دارم؛ کجا واردش کنم؟', $qs, true ) );
check( 'right after the instalments question', array_search( 'کد تخفیف دارم؛ کجا واردش کنم؟', $qs, true ), array_search( 'پرداخت اقساطی دارید؟', $qs, true ) + 1 );
check( 'and every entry still has both halves', count( array_filter( $home, function ( $f ) { return ! empty( $f['question'] ) && ! empty( $f['answer'] ); } ) ), count( $home ) );

check_true( 'on the main course pages', in_array( 'کد تخفیف دارم؛ کجا واردش کنم؟', array_column( zandi_course_faq(), 'q' ), true ) );

$conv = zandi_get_course( 'conversation-a1' );
check_true( 'and the conversation courses, which carry their own list', $conv && in_array( 'کد تخفیف دارم؛ کجا واردش کنم؟', array_column( (array) $conv['faq'], 'q' ), true ) );

check_true( 'never «رایگان» — a code is not a free course', false === strpos( implode( ' ', zandi_coupon_copy() ), 'رایگان' ) );

/* ---------------------------------------------------------------------- */
echo "\n— The page —\n";

$css = file_get_contents( ZANDI_THEME . '/assets/css/shop.css' );
check_true( 'the outside form takes no space', false !== strpos( $css, ".shop-page .zandi-coupon-form {\n\tdisplay: none;" ) );
check_true( 'the button beats the shop\'s filled pill — «ثبت سفارش» is the one filled button', false !== strpos( $css, '.shop-page button.zandi-coupon__apply {' ) );
check_true( 'the input is 16px, so mobile Safari does not zoom', (bool) preg_match( '/\.zandi-coupon__input \{[^}]*font-size: 1rem;/s', $css ) );

echo "\n" . $pass . ' passed, ' . $fail . " failed\n";
exit( $fail ? 1 : 0 );
