<?php
/**
 * Checkout's shape: one card of fields, then the summary, with nothing between.
 *
 * COMMAND LINE ONLY. `php tests/test-checkout.php`; a browser gets nothing.
 *
 * The owner's phone, 17 December 2026: wide empty bands between the billing
 * card, a «توضیحات تکمیلی» heading over an empty card, and the summary; a
 * summary table drawn as a spreadsheet in two-thirds of its card; and «ایمیل
 * (اختیاری) (اختیاری)». Pinned here:
 *
 *   - the swap hands core the SHORTCODE, not the rendered form, so wpautop —
 *     which wrapped everything printed between WooCommerce's blocks in <p> and
 *     <br> — never sees the checkout. The rendered form is what it used to
 *     return;
 *   - the order-notes block is switched off at the source and hidden by CSS
 *     if anything still prints it with no field in it;
 *   - the email label leaves «(اختیاری)» to WooCommerce;
 *   - shop.css keeps the summary a full-width table without the post-content
 *     borders, gives #customer_details no padding, and spaces the summary's
 *     heading by its own margins.
 *
 * What this cannot see is a plugin's output on the checkout hooks (Digits'
 * phone field among it). The fix does not depend on knowing it: nothing
 * between WooCommerce's blocks is run through wpautop any more.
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

/* Where the request is, as the swap asks it. */
$GLOBALS['stub_page'] = array(
	'loop'     => true,
	'main'     => true,
	'checkout' => true,
	'cart'     => false,
	'endpoint' => false,
	'blocks'   => array( 'woocommerce/checkout' ),
);
function in_the_loop() { return $GLOBALS['stub_page']['loop']; }
function is_main_query() { return $GLOBALS['stub_page']['main']; }
function is_checkout() { return $GLOBALS['stub_page']['checkout']; }
function is_cart() { return $GLOBALS['stub_page']['cart']; }
function is_wc_endpoint_url( $endpoint = false ) { return $GLOBALS['stub_page']['endpoint']; }
function has_block( $name ) { return in_array( $name, $GLOBALS['stub_page']['blocks'], true ); }
function do_shortcode( $content ) { return '<form class="checkout">rendered</form>'; }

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

function page( $overrides ) {
	$GLOBALS['stub_page'] = array_merge(
		array( 'loop' => true, 'main' => true, 'checkout' => false, 'cart' => false, 'endpoint' => false, 'blocks' => array() ),
		$overrides
	);
}

/* ---------------------------------------------------------------------------
 * 1. The swap hands back the shortcode
 * ------------------------------------------------------------------------ */

echo "The block page becomes the shortcode, which core renders after wpautop\n";

$zandi_block = '<!-- wp:woocommerce/checkout --><div class="wp-block-woocommerce-checkout"></div><!-- /wp:woocommerce/checkout -->';

page( array( 'checkout' => true, 'blocks' => array( 'woocommerce/checkout' ) ) );
check( 'checkout: the tag, for do_shortcode at 11 — never the rendered form', zandi_woo_classic_content( $zandi_block ), '[woocommerce_checkout]' );

page( array( 'cart' => true, 'blocks' => array( 'woocommerce/cart' ) ) );
check( 'cart: the same', zandi_woo_classic_content( '<!-- wp:woocommerce/cart /-->' ), '[woocommerce_cart]' );

page( array( 'checkout' => true, 'endpoint' => true, 'blocks' => array( 'woocommerce/checkout' ) ) );
check( 'order-received and order-pay keep their own output', zandi_woo_classic_content( 'endpoint' ), 'endpoint' );

page( array( 'checkout' => true, 'loop' => false, 'blocks' => array( 'woocommerce/checkout' ) ) );
check( 'outside the loop nothing is swapped', zandi_woo_classic_content( $zandi_block ), $zandi_block );

page( array( 'checkout' => true, 'blocks' => array() ) );
check( 'a checkout page that already holds the shortcode is left alone', zandi_woo_classic_content( '[woocommerce_checkout]' ), '[woocommerce_checkout]' );

/*
 * Core's order on the_content: do_blocks at 9, wpautop at 10, do_shortcode at
 * 11 (wp-includes/default-filters.php). The swap has to run before do_blocks,
 * or the block renders; returning the tag is what keeps the form after wpautop.
 */
$zandi_fn = file_get_contents( ZANDI_THEME . '/inc/woocommerce.php' );
check_true( 'the swap still runs before do_blocks (9)', false !== strpos( $zandi_fn, "add_filter( 'the_content', 'zandi_woo_classic_content', 5 );" ) );
preg_match( '/function zandi_woo_classic_content\(.*?\n}\n/s', $zandi_fn, $zandi_m );
check( 'and renders nothing itself', false === strpos( $zandi_m[0], 'do_shortcode(' ), true );

/* ---------------------------------------------------------------------------
 * 2. The fields
 * ------------------------------------------------------------------------ */

echo "\nOne card of fields\n";

check( 'the order-notes block is switched off', apply_filters( 'woocommerce_enable_order_notes_field', true ), false );

$GLOBALS['stub_logged_in'] = false;
$zandi_fields = zandi_woo_checkout_fields(
	array(
		'billing'  => array(
			'billing_first_name' => array( 'label' => 'First name', 'required' => true ),
			'billing_last_name'  => array( 'label' => 'Last name', 'required' => true ),
			'billing_company'    => array( 'label' => 'Company' ),
			'billing_country'    => array( 'label' => 'Country', 'required' => true ),
			'billing_address_1'  => array( 'label' => 'Street', 'required' => true ),
			'billing_city'       => array( 'label' => 'City', 'required' => true ),
			'billing_postcode'   => array( 'label' => 'Postcode', 'required' => true ),
			'billing_phone'      => array( 'label' => 'Phone', 'required' => false ),
			'billing_email'      => array( 'label' => 'Email', 'required' => true ),
		),
		'shipping' => array( 'shipping_first_name' => array() ),
		'order'    => array( 'order_comments' => array( 'type' => 'textarea' ) ),
	)
);
check( 'four fields, in order', array_keys( $zandi_fields['billing'] ), array( 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email' ) );
check( 'no order field is left to print', $zandi_fields['order'], array() );
check( 'no shipping', $zandi_fields['shipping'], array() );
check( 'the email label is «ایمیل»: WooCommerce adds «(اختیاری)» itself', $zandi_fields['billing']['billing_email']['label'], 'ایمیل' );
check( 'and the email is optional, so it does', $zandi_fields['billing']['billing_email']['required'], false );
check( 'the mobile is required', $zandi_fields['billing']['billing_phone']['required'], true );
$GLOBALS['stub_logged_in'] = true;

/* ---------------------------------------------------------------------------
 * 3. The stylesheet
 * ------------------------------------------------------------------------ */

echo "\nshop.css\n";

$css = file_get_contents( ZANDI_THEME . '/assets/css/shop.css' );

check(
	'the summary table is never made a block (its rows shrank to their contents)',
	(bool) preg_match( '/\.woocommerce-checkout-review-order-table\s*,?[^{]*\{[^}]*display:\s*block/s', $css ),
	false
);
check(
	'nor the order-details table',
	(bool) preg_match( '/\.woocommerce-table--order-details\s*,?[^{]*\{[^}]*display:\s*block/s', $css ),
	false
);
check_true(
	'the summary\'s cells drop .entry__content\'s borders and grey fill',
	preg_match( '/\.woocommerce-checkout-review-order-table td \{[^}]*border: 0;[^}]*border-block-end: 1px solid var\(--hairline\);[^}]*background: none;/s', $css )
);
check(
	'#customer_details gets no padding (it made the billing card narrower than the summary)',
	(bool) preg_match( '/\.shop-page #customer_details\s*[,{][^}]*padding:\s*[1-9]/s', $css ),
	false
);
check_true(
	'the notes and shipping blocks hide when they hold no control',
	false !== strpos( $css, ".shop-page .woocommerce-additional-fields:not(:has(textarea, select, input:not([type='hidden'])))" )
		&& false !== strpos( $css, ".shop-page .woocommerce-shipping-fields:not(:has(textarea, select, input:not([type='hidden'])))" )
);
check_true(
	'the checkout grid has no row gap: headings carry the spacing',
	preg_match( '/\.shop-page form\.checkout \{[^}]*gap: 0;/s', $css )
		&& ! preg_match( '/\.shop-page form\.checkout \{[^}]*gap: 1\.5rem 2\.5rem/s', $css )
);
check_true(
	'«سفارش شما» has 2rem above it in one column, and none beside the fields',
	preg_match( '/\.shop-page #order_review_heading \{\s*margin-block-start: 2rem;/s', $css )
		&& preg_match( '/@media \(min-width: 60rem\) \{\s*\.shop-page #order_review_heading \{\s*margin-block-start: 0;/s', $css )
);

echo "\n" . $pass . ' passed, ' . $fail . " failed\n";
exit( $fail ? 1 : 0 );
