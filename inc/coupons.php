<?php
/**
 * کد تخفیف — WooCommerce's own coupons, switched on and given a field.
 *
 * WHAT THE OWNER ASKED FOR (17 December 2026)
 *
 * A place at checkout to type a discount code, for the students she gives one
 * to directly; a question in the FAQ explaining it, because they will ask; and
 * full control in wp-admin — how much, how many times, from when to when.
 *
 * WHAT IS WOOCOMMERCE'S, AND WHAT IS ADDED HERE
 *
 * Almost all of it is WooCommerce's. A coupon is made under
 * بازاریابی ← کدهای تخفیف and already carries the amount (a percentage or a
 * fixed sum), an expiry date, a minimum and maximum spend, which products it
 * works on, how many times it may be used in all and by each student, and
 * whether it combines with another code. None of that is re-implemented. This
 * file adds the three things WooCommerce does not have:
 *
 *   the field     WooCommerce's own checkout prompt is a link that opens a
 *                 form hidden with `style="display:none"` — with scripts off,
 *                 or not yet run, it is a link that does nothing, which this
 *                 theme does not ship (CLAUDE.md). The field here is a native
 *                 <details>: it opens without JavaScript, and it posts to
 *                 WooCommerce's own handler (WC_Form_Handler::update_cart_action,
 *                 which reads `apply_coupon` and `coupon_code` on any page), so
 *                 every rule the owner sets on the coupon is applied by the
 *                 code that already applies it.
 *   a start date  WooCommerce has «تاریخ انقضا» only. «از کی» is
 *                 `_zandi_coupon_starts`, typed in Jalali or Gregorian.
 *   phone numbers WooCommerce can tie a code to email addresses, and students
 *                 here sign in by mobile with no email at all. «فقط برای این
 *                 شماره‌ها» ties a code to the numbers the owner gave it to.
 *
 * Both limits are checked inside WooCommerce's own validity test
 * (`woocommerce_coupon_is_valid`), so they hold when the code is typed, when
 * the cart is recalculated, and again when the order is placed.
 *
 * THE FIELD SITS INSIDE THE ORDER SUMMARY, BUT ITS FORM DOES NOT
 *
 * The summary card is inside WooCommerce's checkout <form>, and forms do not
 * nest. So the <form> is printed empty, before the checkout form, and the
 * input and button join it with the `form` attribute. The checkout's own
 * scripts serialise `form.checkout` through `form.elements`, which leaves
 * elements owned by another form out — so the code is never sent with the
 * order, and Enter in the field submits the code, not the order.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================
 * 1. Copy
 * ====================================================================== */

/**
 * Every string the discount codes print, on the checkout page and in wp-admin.
 *
 * @return array<string,string>
 */
function zandi_coupon_copy() {
	return (array) apply_filters(
		'zandi_coupon_copy',
		array(
			// Checkout.
			'toggle'         => 'کد تخفیف داری؟',
			'label'          => 'کد تخفیف',
			'apply'          => 'اعمال',
			'empty'          => 'کد تخفیف رو بنویس، بعد «اعمال» رو بزن.',

			// Refusals — on top of WooCommerce's own, which it translates itself.
			'not_started'    => 'این کد تخفیف هنوز فعال نشده؛ از %s می‌شه ازش استفاده کرد.',
			'not_yours'      => 'این کد تخفیف برای حساب دیگه‌ایه.',
			'sign_in_first'  => 'این کد تخفیف مخصوص یه حساب خاصه؛ اول وارد حسابت شو.',

			// The FAQ. %1$s and %2$s are the toggle and the button, above, so
			// the answer cannot drift from what the page says.
			'faq_q'          => 'کد تخفیف دارم؛ کجا واردش کنم؟',
			'faq_a'          => 'توی صفحه‌ی پرداخت، زیر جمع کل سفارش، روی «%1$s» بزن، کد رو بنویس و «%2$s» رو بزن. تخفیف همون‌جا از مبلغ کم می‌شه و بعد پرداخت می‌کنی. اگه کد قبول نشد، دلیلش زیر همون کادر نوشته می‌شه. اگه باز هم سوال داشتی، از صفحه تماس بپرس.',

			// wp-admin.
			'admin_starts'      => 'تاریخ شروع',
			'admin_starts_help' => 'از ساعت ۰۰:۰۰ همین روز می‌شه ازش استفاده کرد. شمسی (۱۴۰۵/۱۰/۰۱) یا میلادی (2026-12-22)، هر دو قبوله. خالی یعنی از همین الان.',
			'admin_starts_now'  => 'ذخیره‌شده: %1$s (%2$s)',
			'admin_starts_bad'  => 'تاریخ شروع کد تخفیف خونده نشد: «%s». به شکل ۱۴۰۵/۱۰/۰۱ یا 2026-12-22 بنویس.',
			'admin_phones'      => 'فقط برای این شماره‌ها',
			'admin_phones_help' => 'شماره موبایل دانشجوهایی که این کد مال اوناست، هر کدوم توی یه خط یا با ویرگول. فقط با حسابی کار می‌کنه که با همین شماره ساخته شده. خالی یعنی برای همه.',
			'admin_phones_bad'  => 'این‌ها شماره موبایل نیستن و ذخیره نشدن: %s',
			'admin_sale_clash'  => 'تیک «به‌جز محصولات فروش ویژه» خورده، پس این کد روی این دوره‌ها کار نمی‌کنه، چون الان قیمت فروش ویژه دارن: %s',
		)
	);
}

/**
 * Whether discount codes are on.
 *
 * The switch is WooCommerce's own — ووکامرس ← پیکربندی ← همگانی ← «فعال کردن
 * کدهای تخفیف» — read through wc_coupons_enabled(), which the theme's
 * `woocommerce_coupons_enabled` filter now passes through instead of forcing
 * off.
 *
 * @return bool
 */
function zandi_discount_codes_on() {
	return function_exists( 'wc_coupons_enabled' ) && wc_coupons_enabled();
}

/**
 * The FAQ entry, in the `q`/`a` shape the course pages use.
 *
 * Null while codes are off: an answer describing a field that is not there
 * would be the one wrong answer on the page.
 *
 * @return array{q:string,a:string}|null
 */
function zandi_coupon_faq() {
	if ( ! zandi_discount_codes_on() ) {
		return null;
	}

	$copy = zandi_coupon_copy();

	return array(
		'q' => $copy['faq_q'],
		'a' => sprintf( $copy['faq_a'], $copy['toggle'], $copy['apply'] ),
	);
}

/* =========================================================================
 * 2. Dates
 *
 * The owner thinks in Jalali; WooCommerce's own expiry field takes Gregorian
 * (or Jalali, if Persian WooCommerce's date module rewrites it — which cannot
 * be checked from here). So the start date takes either, and says back what
 * it stored in both. The conversion is arithmetic rather than ext-intl, which
 * a host may not have; tests/test-coupons.php checks it against ICU for every
 * day of 1395–1415.
 * ====================================================================== */

/**
 * Jalali to Gregorian.
 *
 * @param int $jy Year.
 * @param int $jm Month, 1–12.
 * @param int $jd Day.
 * @return array{0:int,1:int,2:int} Year, month, day.
 */
function zandi_jalali_to_gregorian( $jy, $jm, $jd ) {
	$jy  = (int) $jy + 1595;
	$jm  = (int) $jm;
	$jd  = (int) $jd;
	$day = -355668 + ( 365 * $jy ) + ( intdiv( $jy, 33 ) * 8 ) + intdiv( ( $jy % 33 ) + 3, 4 ) + $jd
		+ ( $jm < 7 ? ( $jm - 1 ) * 31 : ( ( $jm - 7 ) * 30 ) + 186 );

	$gy   = 400 * intdiv( $day, 146097 );
	$day %= 146097;

	if ( $day > 36524 ) {
		--$day;
		$gy  += 100 * intdiv( $day, 36524 );
		$day %= 36524;

		if ( $day >= 365 ) {
			++$day;
		}
	}

	$gy  += 4 * intdiv( $day, 1461 );
	$day %= 1461;

	if ( $day > 365 ) {
		$gy += intdiv( $day - 1, 365 );
		$day = ( $day - 1 ) % 365;
	}

	$gd     = $day + 1;
	$leap   = ( 0 === $gy % 4 && 0 !== $gy % 100 ) || 0 === $gy % 400;
	$months = array( 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
	$gm     = 1;

	foreach ( $months as $length ) {
		if ( $gd <= $length ) {
			break;
		}

		$gd -= $length;
		++$gm;
	}

	return array( $gy, $gm, $gd );
}

/**
 * Gregorian to Jalali.
 *
 * @param int $gy Year.
 * @param int $gm Month, 1–12.
 * @param int $gd Day.
 * @return array{0:int,1:int,2:int} Year, month, day.
 */
function zandi_gregorian_to_jalali( $gy, $gm, $gd ) {
	$gy   = (int) $gy;
	$gm   = (int) $gm;
	$gd   = (int) $gd;
	$g_dm = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
	$gy2  = $gm > 2 ? $gy + 1 : $gy;
	$day  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_dm[ $gm - 1 ];

	$jy   = -1595 + ( 33 * intdiv( $day, 12053 ) );
	$day %= 12053;
	$jy  += 4 * intdiv( $day, 1461 );
	$day %= 1461;

	if ( $day > 365 ) {
		$jy += intdiv( $day - 1, 365 );
		$day = ( $day - 1 ) % 365;
	}

	if ( $day < 186 ) {
		$jm = 1 + intdiv( $day, 31 );
		$jd = 1 + ( $day % 31 );
	} else {
		$jm = 7 + intdiv( $day - 186, 30 );
		$jd = 1 + ( ( $day - 186 ) % 30 );
	}

	return array( $jy, $jm, $jd );
}

/**
 * Reads a date the owner typed: Jalali or Gregorian, Persian or Latin digits.
 *
 * A year below 1700 is Jalali. Any of / - . or a space separates.
 *
 * @param string $raw What was typed.
 * @return int|null Unix time of 00:00 that day in the site's timezone; 0 for
 *                  an empty field; null when it cannot be read.
 */
function zandi_coupon_parse_date( $raw ) {
	$raw = trim(
		str_replace(
			array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ),
			array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
			(string) $raw
		)
	);

	if ( '' === $raw ) {
		return 0;
	}

	if ( ! preg_match( '#^(\d{4})\s*[/\-.\s]\s*(\d{1,2})\s*[/\-.\s]\s*(\d{1,2})$#', $raw, $m ) ) {
		return null;
	}

	list( $y, $mo, $d ) = array( (int) $m[1], (int) $m[2], (int) $m[3] );

	if ( $y < 1700 ) {
		if ( $mo < 1 || $mo > 12 || $d < 1 || $d > ( $mo <= 6 ? 31 : 30 ) ) {
			return null;
		}

		list( $y, $mo, $d ) = zandi_jalali_to_gregorian( $y, $mo, $d );
	}

	if ( ! checkdate( $mo, $d, $y ) ) {
		return null;
	}

	$date = date_create_immutable( sprintf( '%04d-%02d-%02d 00:00:00', $y, $mo, $d ), wp_timezone() );

	return $date ? $date->getTimestamp() : null;
}

/**
 * A stored start date, in the two forms the owner may compare it against.
 *
 * @param int $timestamp Unix time.
 * @return array{jalali:string,gregorian:string} «۱۴۰۵/۱۰/۰۱» and «2026-12-22».
 */
function zandi_coupon_date_forms( $timestamp ) {
	$date = ( new DateTimeImmutable( '@' . (int) $timestamp ) )->setTimezone( wp_timezone() );

	list( $jy, $jm, $jd ) = zandi_gregorian_to_jalali( (int) $date->format( 'Y' ), (int) $date->format( 'n' ), (int) $date->format( 'j' ) );

	return array(
		'jalali'    => zandi_fa_digits( sprintf( '%04d/%02d/%02d', $jy, $jm, $jd ) ),
		'gregorian' => $date->format( 'Y-m-d' ),
	);
}

/* =========================================================================
 * 3. The two limits WooCommerce does not have
 * ====================================================================== */

/**
 * When a coupon becomes usable. 0 for «from the moment it is published».
 *
 * @param WC_Coupon $coupon Coupon.
 * @return int
 */
function zandi_coupon_starts( $coupon ) {
	return (int) $coupon->get_meta( '_zandi_coupon_starts' );
}

/**
 * The mobile numbers a coupon is tied to; empty for «anybody».
 *
 * @param WC_Coupon $coupon Coupon.
 * @return array<int,string>
 */
function zandi_coupon_phones( $coupon ) {
	$phones = $coupon->get_meta( '_zandi_coupon_phones' );

	return is_array( $phones ) ? array_values( array_filter( array_map( 'strval', $phones ) ) ) : array();
}

/**
 * The mobile number of whoever is using a coupon.
 *
 * At checkout that is the signed-in student. When an administrator applies a
 * code to an order in wp-admin it is the order's customer — not the
 * administrator, whose own number would refuse every tied code.
 *
 * @param object|null $discounts WC_Discounts, whose object is the cart or an order.
 * @return string Normalised number, or ''.
 */
function zandi_coupon_customer_phone( $discounts = null ) {
	$object = ( $discounts && method_exists( $discounts, 'get_object' ) ) ? $discounts->get_object() : null;

	if ( is_object( $object ) && class_exists( 'WC_Order' ) && $object instanceof WC_Order ) {
		$phone = $object->get_customer_id() ? zandi_user_phone( $object->get_customer_id() ) : '';

		if ( '' === $phone ) {
			$phone = zandi_normalize_phone( (string) $object->get_billing_phone() );
		}

		return zandi_is_valid_phone( $phone ) ? $phone : '';
	}

	return is_user_logged_in() ? zandi_user_phone( get_current_user_id() ) : '';
}

/**
 * Refuses a code before its start date, or from a number it is not tied to.
 *
 * Throwing is WooCommerce's documented way to give a refusal its own words:
 * the filter runs inside WC_Discounts::is_coupon_valid()'s try block, which
 * turns the exception's message into the notice the student sees.
 *
 * @param bool      $valid     Valid so far.
 * @param WC_Coupon $coupon    Coupon.
 * @param object    $discounts WC_Discounts.
 * @return bool
 * @throws Exception The refusal, in the student's words.
 */
function zandi_coupon_check_limits( $valid, $coupon, $discounts = null ) {
	if ( ! $valid || ! is_object( $coupon ) || ! method_exists( $coupon, 'get_meta' ) ) {
		return $valid;
	}

	$copy   = zandi_coupon_copy();
	$starts = zandi_coupon_starts( $coupon );

	if ( $starts && time() < $starts ) {
		$forms = zandi_coupon_date_forms( $starts );

		throw new Exception( esc_html( sprintf( $copy['not_started'], $forms['jalali'] ) ) );
	}

	$phones = zandi_coupon_phones( $coupon );

	if ( $phones ) {
		$phone = zandi_coupon_customer_phone( $discounts );

		if ( '' === $phone ) {
			throw new Exception( esc_html( $copy['sign_in_first'] ) );
		}

		if ( ! in_array( $phone, $phones, true ) ) {
			throw new Exception( esc_html( $copy['not_yours'] ) );
		}
	}

	return $valid;
}
add_filter( 'woocommerce_coupon_is_valid', 'zandi_coupon_check_limits', 10, 3 );

/* =========================================================================
 * 4. The field at checkout
 * ====================================================================== */

/**
 * Whether the checkout page is showing its form to this visitor.
 *
 * @return bool
 */
function zandi_coupon_field_shown() {
	if ( ! zandi_discount_codes_on() || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}

	return ! ( function_exists( 'zandi_woo_checkout_needs_login' ) && zandi_woo_checkout_needs_login() );
}

/**
 * The empty form the field's input and button belong to.
 *
 * Printed before the checkout form because it cannot be inside it. It posts
 * back to checkout, where WooCommerce's handler applies the code, and the
 * marker tells zandi_coupon_after_apply() the post came from here.
 *
 * @return void
 */
function zandi_coupon_form_tag() {
	if ( ! zandi_coupon_field_shown() ) {
		return;
	}

	printf(
		'<form id="zandi-coupon-form" class="zandi-coupon-form" method="post" action="%s"><input type="hidden" name="zandi_coupon" value="1"></form>',
		esc_url( wc_get_checkout_url() )
	);
}
add_action( 'woocommerce_before_checkout_form', 'zandi_coupon_form_tag', 20 );

/**
 * The field, inside the order summary, under the totals.
 *
 * Between the totals table (priority 10) and the payment block (20): those two
 * are what WooCommerce replaces when it recalculates, so anything between them
 * survives a recalculation instead of being wiped half-typed.
 *
 * Closed unless a code was just refused, in which case it opens with that code
 * still in it and the reason under it. An applied code needs no message here:
 * the totals right above it now carry a «کد تخفیف» row and a smaller total.
 *
 * @return void
 */
function zandi_coupon_field() {
	if ( ! zandi_coupon_field_shown() ) {
		return;
	}

	$copy   = zandi_coupon_copy();
	$retry  = WC()->session ? WC()->session->get( 'zandi_coupon_retry' ) : null;
	$code   = is_array( $retry ) && isset( $retry['code'] ) ? (string) $retry['code'] : '';
	$errors = is_array( $retry ) && ! empty( $retry['errors'] ) ? (array) $retry['errors'] : array();

	if ( $retry && WC()->session ) {
		WC()->session->set( 'zandi_coupon_retry', null );
	}
	?>
	<div class="zandi-coupon" id="zandi-coupon">
		<details class="zandi-coupon__details"<?php echo $errors ? ' open' : ''; ?>>
			<summary class="zandi-coupon__toggle"><?php echo esc_html( $copy['toggle'] ); ?></summary>

			<div class="zandi-coupon__body">
				<label class="zandi-coupon__label" for="zandi-coupon-code"><?php echo esc_html( $copy['label'] ); ?></label>

				<div class="zandi-coupon__row">
					<input class="zandi-coupon__input" type="text" id="zandi-coupon-code" name="coupon_code" form="zandi-coupon-form" value="<?php echo esc_attr( $code ); ?>" dir="auto" autocomplete="off" autocapitalize="none" spellcheck="false"<?php echo $errors ? ' aria-invalid="true" aria-describedby="zandi-coupon-error"' : ''; ?>>
					<button class="button zandi-coupon__apply" type="submit" name="apply_coupon" value="1" form="zandi-coupon-form"><?php echo esc_html( $copy['apply'] ); ?></button>
				</div>

				<?php if ( $errors ) : ?>
					<div class="zandi-coupon__error" id="zandi-coupon-error" role="alert">
						<?php foreach ( $errors as $zandi_error ) : ?>
							<p><?php echo wp_kses_post( $zandi_error ); ?></p>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</details>
	</div>
	<?php
}
add_action( 'woocommerce_checkout_order_review', 'zandi_coupon_field', 15 );

/**
 * After WooCommerce has applied (or refused) a code posted from the field.
 *
 * WooCommerce's handler runs on `wp_loaded` at 20 and then lets the POST render
 * the page, so a reload would post the code again. This sends the browser back
 * to checkout with a GET instead.
 *
 * A refusal is moved out of the notices at the top of the page, which on a
 * phone are a screen away from the field, and into the field itself.
 *
 * @return void
 */
function zandi_coupon_after_apply() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce's own handler takes this post without a nonce; this only redirects after it.
	if ( empty( $_POST['zandi_coupon'] ) || wp_doing_ajax() || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}

	$code = isset( $_POST['coupon_code'] ) ? wc_format_coupon_code( wp_unslash( $_POST['coupon_code'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wc_format_coupon_code() is WooCommerce's sanitiser for exactly this.
	// phpcs:enable

	$copy = zandi_coupon_copy();

	if ( '' === $code ) {
		$errors = array( esc_html( $copy['empty'] ) );
	} elseif ( WC()->cart->has_discount( $code ) ) {
		$errors = array();
	} else {
		$errors = array();
		$all    = function_exists( 'wc_get_notices' ) ? wc_get_notices() : array();

		foreach ( isset( $all['error'] ) ? (array) $all['error'] : array() as $notice ) {
			$errors[] = is_array( $notice ) ? (string) $notice['notice'] : (string) $notice;
		}

		// Keep every other notice; only the refusal moves.
		if ( $errors && function_exists( 'wc_clear_notices' ) ) {
			wc_clear_notices();

			foreach ( $all as $type => $notices ) {
				if ( 'error' === $type ) {
					continue;
				}

				foreach ( (array) $notices as $notice ) {
					wc_add_notice( is_array( $notice ) ? $notice['notice'] : $notice, $type, is_array( $notice ) && isset( $notice['data'] ) ? $notice['data'] : array() );
				}
			}
		}
	}

	if ( $errors && WC()->session ) {
		WC()->session->set(
			'zandi_coupon_retry',
			array(
				'code'   => $code,
				'errors' => $errors,
			)
		);
	}

	wp_safe_redirect( wc_get_checkout_url() . ( $errors ? '#zandi-coupon' : '#order_review' ) );
	exit;
}
add_action( 'wp_loaded', 'zandi_coupon_after_apply', 30 );

/* =========================================================================
 * 5. wp-admin: the coupon editor
 * ====================================================================== */

/**
 * «تاریخ شروع», under WooCommerce's «تاریخ انقضا» in the «همگانی» tab.
 *
 * @param int       $coupon_id Coupon ID.
 * @param WC_Coupon $coupon    Coupon.
 * @return void
 */
function zandi_coupon_starts_field( $coupon_id, $coupon = null ) {
	$coupon = $coupon ? $coupon : new WC_Coupon( $coupon_id );
	$copy   = zandi_coupon_copy();
	$starts = zandi_coupon_starts( $coupon );
	$forms  = $starts ? zandi_coupon_date_forms( $starts ) : null;

	woocommerce_wp_text_input(
		array(
			'id'          => 'zandi_coupon_starts',
			'value'       => $forms ? $forms['jalali'] : '',
			'label'       => $copy['admin_starts'],
			'placeholder' => '۱۴۰۵/۱۰/۰۱',
			'description' => $forms
				? $copy['admin_starts_help'] . ' ' . sprintf( $copy['admin_starts_now'], $forms['jalali'], $forms['gregorian'] )
				: $copy['admin_starts_help'],
		)
	);
}
add_action( 'woocommerce_coupon_options', 'zandi_coupon_starts_field', 10, 2 );

/**
 * «فقط برای این شماره‌ها», in the «محدودیت استفاده» tab beside WooCommerce's
 * email restriction.
 *
 * @param int       $coupon_id Coupon ID.
 * @param WC_Coupon $coupon    Coupon.
 * @return void
 */
function zandi_coupon_phones_field( $coupon_id, $coupon = null ) {
	$coupon = $coupon ? $coupon : new WC_Coupon( $coupon_id );
	$copy   = zandi_coupon_copy();

	echo '<div class="options_group">';

	woocommerce_wp_textarea_input(
		array(
			'id'          => 'zandi_coupon_phones',
			'value'       => implode( "\n", zandi_coupon_phones( $coupon ) ),
			'label'       => $copy['admin_phones'],
			'placeholder' => '09121234567',
			'description' => $copy['admin_phones_help'],
			'style'       => 'direction: ltr; min-height: 5em;',
		)
	);

	echo '</div>';
}
add_action( 'woocommerce_coupon_options_usage_restriction', 'zandi_coupon_phones_field', 10, 2 );

/**
 * Saves both fields, and says so when something typed could not be kept.
 *
 * Runs from WooCommerce's own meta-box save, after its nonce and capability
 * checks; the capability is checked again here because this function is also
 * public API.
 *
 * @param int       $post_id Coupon ID.
 * @param WC_Coupon $coupon  Coupon.
 * @return void
 */
function zandi_coupon_save_fields( $post_id, $coupon = null ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$coupon = $coupon ? $coupon : new WC_Coupon( $post_id );
	$copy   = zandi_coupon_copy();
	$errors = array();

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WC_Admin_Meta_Boxes::save_meta_boxes() before this action fires.
	if ( isset( $_POST['zandi_coupon_starts'] ) ) {
		$typed  = sanitize_text_field( wp_unslash( $_POST['zandi_coupon_starts'] ) );
		$starts = zandi_coupon_parse_date( $typed );

		if ( null === $starts ) {
			$errors[] = sprintf( $copy['admin_starts_bad'], $typed );
		} elseif ( $starts ) {
			$coupon->update_meta_data( '_zandi_coupon_starts', $starts );
		} else {
			$coupon->delete_meta_data( '_zandi_coupon_starts' );
		}
	}

	if ( isset( $_POST['zandi_coupon_phones'] ) ) {
		/*
		 * One number per line or between commas. Spaces are NOT separators:
		 * «۰۹۱۲ ۱۲۳ ۴۵۶۷» is one number the way people write it. Only a line
		 * that is not a number as a whole is tried again split on spaces, for
		 * «09121234567 09350000000» pasted on one line.
		 */
		$typed  = preg_split( '/[\r\n,،;]+/u', sanitize_textarea_field( wp_unslash( $_POST['zandi_coupon_phones'] ) ) );
		$phones = array();
		$bad    = array();

		foreach ( array_filter( array_map( 'trim', (array) $typed ) ) as $entry ) {
			$phone = zandi_normalize_phone( $entry );

			if ( zandi_is_valid_phone( $phone ) ) {
				$phones[] = $phone;
				continue;
			}

			foreach ( preg_split( '/\s+/u', $entry ) as $part ) {
				$phone = zandi_normalize_phone( $part );

				if ( zandi_is_valid_phone( $phone ) ) {
					$phones[] = $phone;
				} elseif ( '' !== $part ) {
					$bad[] = $part;
				}
			}
		}

		if ( $bad ) {
			$errors[] = sprintf( $copy['admin_phones_bad'], implode( '، ', $bad ) );
		}

		if ( $phones ) {
			$coupon->update_meta_data( '_zandi_coupon_phones', array_values( array_unique( $phones ) ) );
		} else {
			$coupon->delete_meta_data( '_zandi_coupon_phones' );
		}
	}
	// phpcs:enable

	$coupon->save_meta_data();

	$clash = zandi_coupon_sale_clash( $coupon );

	if ( $clash ) {
		$errors[] = sprintf( $copy['admin_sale_clash'], implode( '، ', $clash ) );
	}

	if ( $errors && class_exists( 'WC_Admin_Meta_Boxes' ) ) {
		foreach ( $errors as $error ) {
			WC_Admin_Meta_Boxes::add_error( esc_html( $error ) );
		}
	}
}
add_action( 'woocommerce_coupon_options_save', 'zandi_coupon_save_fields', 10, 2 );

/**
 * The courses a coupon set to «به‌جز محصولات فروش ویژه» would silently skip.
 *
 * «قیمت جدید به‌زودی» is a WooCommerce sale (CLAUDE.md), so while it is on,
 * A1, A2 and B1 ARE sale items — and a code that excludes them applies to
 * nothing the owner meant it for, with WooCommerce's refusal as the only
 * clue. Named when the coupon is saved, so it is caught in wp-admin instead.
 *
 * @param WC_Coupon $coupon Coupon.
 * @return array<int,string> Course names.
 */
function zandi_coupon_sale_clash( $coupon ) {
	if ( ! $coupon->get_exclude_sale_items() || ! function_exists( 'zandi_course_product_map' ) ) {
		return array();
	}

	$names = array();

	foreach ( zandi_course_product_map() as $slug => $product_id ) {
		$product = $product_id ? wc_get_product( $product_id ) : null;
		$course  = zandi_get_course( $slug );

		if ( $product && $course && $product->is_on_sale() ) {
			$names[] = isset( $course['short_name'] ) ? $course['short_name'] : $product->get_name();
		}
	}

	return $names;
}
