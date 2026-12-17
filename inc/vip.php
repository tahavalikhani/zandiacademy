<?php
/**
 * VIP — every course in one purchase, under one SpotPlayer licence.
 *
 * WHAT IT IS (owner, 17 December 2026)
 *
 * One product. Buying it unlocks دوره پایه A1, دوره متوسط A2, دوره پیشرفته B1,
 * مکالمه A1 and مکالمه A2, and six months of پادکست Bonjour Monjour. مکالمه B1
 * is not in it: it is «به‌زودی» and cannot be sold to anybody yet. All five
 * courses open under ONE licence — SpotPlayer takes a list of courses per
 * licence, so the student gets one key, not five.
 *
 * WHAT THIS FILE DOES, AND WHAT IT LEAVES TO THE FILES IT ALREADY TRUSTS
 *
 * Nothing here keeps a record of its own. A student is VIP because a paid order
 * holds the VIP product, and that is read from the orders every time, exactly
 * as a course is. So a refund takes the courses and the podcast days back by
 * itself, and there is no second list that can drift from the first.
 *
 *   the link      The VIP product is chosen in the same «دوره‌ی مرتبط» dropdown
 *                 the courses use, as the value `vip`. That buys the link-clash
 *                 notice, the «کپی» protection and the cached map for nothing.
 *   the courses   zandi_student_owns_course() asks zandi_vip_grants_course(),
 *                 so every door that already checks ownership — the enrol
 *                 button, the repurchase block, the panel, the students screen
 *                 mirror — opens for a VIP student without a second code path.
 *   the podcast   zandi_podcast_item_days() adds zandi_vip_product_days(), so
 *                 the 180 days go through the same stacking rule as a plan.
 *                 THE VIP PRODUCT MUST NOT CARRY «روز دسترسی پادکست»: that
 *                 field is what makes a product a plan, and a second product
 *                 with 180 days would take over the six-month plan's button on
 *                 /podcast/. zandi_podcast_product_for_days() skips the VIP
 *                 product for that reason, and wp-admin says so if it is set.
 *   the licence   The SpotPlayer plugin makes one licence per order line from
 *                 the product's own `_zandi_spotplayer_course_id`. On the VIP
 *                 product that field holds the five course IDs separated by
 *                 commas, and zandi_spotplayer_shape_payload() sends them as
 *                 SpotPlayer's `course` array. The product editor prints the
 *                 exact string to paste, read off the five course products, and
 *                 warns while the field and the courses disagree.
 *
 * INERT UNTIL A PRODUCT IS LINKED. With no product carrying `vip`, every
 * function below answers «no» and the site behaves exactly as it did before
 * this file existed.
 *
 * NO PRICE IS WRITTEN HERE. The owner has not set one, and the product's price
 * is the price — the same rule the conversation courses launched under.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================
 * 1. The offer
 * ====================================================================== */

/**
 * The value that links a product to the VIP offer, in the «دوره‌ی مرتبط» field.
 *
 * @return string
 */
function zandi_vip_slug() {
	return 'vip';
}

/**
 * The offer, as the owner described it.
 *
 * `courses` is in catalogue order, which is also the order a page lists them
 * in. `podcast_days` is 180 because the owner said six months and the podcast's
 * own six-month plan is 180 days — the same number, so the two read the same.
 * `private_sessions` and `session_minutes` are the owner's five one-hour,
 * one-to-one online sessions with Shima (17 December 2026). They are part of
 * what VIP buys — never call them free. Nothing on the site books them: the
 * site records that they are owed and says so, and the times are arranged by
 * hand.
 *
 * @return array{courses:array<int,string>,podcast_days:int,private_sessions:int,session_minutes:int}
 */
function zandi_vip_offer() {
	/**
	 * Filters the VIP offer.
	 *
	 * Adding مکالمه B1 the day it goes on sale is one slug here — and one more
	 * SpotPlayer ID on the VIP product, which the product editor will ask for.
	 *
	 * @param array $offer courses, podcast_days.
	 */
	$offer = (array) apply_filters(
		'zandi_vip_offer',
		array(
			'courses'          => array( 'a1', 'a2', 'b1', 'conversation-a1', 'conversation-a2' ),
			'podcast_days'     => 180,
			'private_sessions' => 5,
			'session_minutes'  => 60,
		)
	);

	return array(
		'courses'          => isset( $offer['courses'] ) ? array_values( array_map( 'strval', (array) $offer['courses'] ) ) : array(),
		'podcast_days'     => isset( $offer['podcast_days'] ) ? max( 0, (int) $offer['podcast_days'] ) : 0,
		'private_sessions' => isset( $offer['private_sessions'] ) ? max( 0, (int) $offer['private_sessions'] ) : 0,
		'session_minutes'  => isset( $offer['session_minutes'] ) ? max( 0, (int) $offer['session_minutes'] ) : 0,
	);
}

/**
 * The course slugs the VIP unlocks, limited to courses that exist.
 *
 * A slug that is not in the catalogue is dropped rather than trusted, so a typo
 * in the filter cannot hand somebody a course that has no page.
 *
 * @return array<int,string>
 */
function zandi_vip_courses() {
	$catalogue = function_exists( 'zandi_courses_raw' ) ? zandi_courses_raw() : zandi_courses_data();

	return array_values( array_filter( zandi_vip_offer()['courses'], function ( $slug ) use ( $catalogue ) {
		return isset( $catalogue[ $slug ] );
	} ) );
}

/**
 * Days of podcast access the VIP carries.
 *
 * @return int
 */
function zandi_vip_podcast_days() {
	return zandi_vip_offer()['podcast_days'];
}

/**
 * How many private sessions with Shima the VIP carries.
 *
 * @return int
 */
function zandi_vip_private_sessions() {
	return zandi_vip_offer()['private_sessions'];
}

/**
 * One session's length, as a reader says it: «یک ساعته», «۹۰ دقیقه‌ای».
 *
 * @return string Empty when no length is set.
 */
function zandi_vip_session_length_text() {
	$minutes = zandi_vip_offer()['session_minutes'];

	if ( $minutes <= 0 ) {
		return '';
	}

	if ( 60 === $minutes ) {
		return 'یک ساعته';
	}

	if ( 0 === $minutes % 60 ) {
		return zandi_fa_digits( (string) ( $minutes / 60 ) ) . ' ساعته';
	}

	return zandi_fa_digits( (string) $minutes ) . ' دقیقه‌ای';
}

/**
 * Whether a course is part of the VIP.
 *
 * @param string $slug Course slug.
 * @return bool
 */
function zandi_vip_includes( $slug ) {
	return in_array( (string) $slug, zandi_vip_courses(), true );
}

/* =========================================================================
 * 2. The product
 * ====================================================================== */

/**
 * The VIP product's ID, or 0 while none is linked.
 *
 * Read through the course map, because the link IS a course link with the value
 * `vip` — see the file header.
 *
 * @return int
 */
function zandi_vip_product_id() {
	if ( ! function_exists( 'zandi_course_product_id' ) || ! zandi_woo_active() ) {
		return 0;
	}

	return zandi_course_product_id( zandi_vip_slug() );
}

/**
 * Whether a product is the VIP.
 *
 * Read straight off the product's own meta rather than through the map, so it
 * answers correctly for a second product somebody linked by mistake — which the
 * clash notice will be shouting about — and costs one meta read.
 *
 * @param int|object $product Product or product ID.
 * @return bool
 */
function zandi_product_is_vip( $product ) {
	$id = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : (int) $product;

	if ( ! $id || ! function_exists( 'zandi_course_meta_key' ) ) {
		return false;
	}

	return zandi_vip_slug() === (string) get_post_meta( $id, zandi_course_meta_key(), true );
}

/**
 * How many days of podcast one order line is worth because it is the VIP.
 *
 * The gift is attached to the offer, not to the number of copies, so quantity
 * does not multiply it — the same rule a course's thirty days follow.
 *
 * @param int $product_id Product on the order line.
 * @return int
 */
function zandi_vip_product_days( $product_id ) {
	return zandi_product_is_vip( $product_id ) ? zandi_vip_podcast_days() : 0;
}

/**
 * The VIP's price in تومان, from the product, or 0 when there is none to print.
 *
 * @return int
 */
function zandi_vip_price() {
	$product_id = zandi_vip_product_id();

	if ( ! $product_id || ! function_exists( 'wc_get_product' ) ) {
		return 0;
	}

	$product = wc_get_product( $product_id );

	if ( ! $product || ! method_exists( $product, 'get_price' ) || '' === (string) $product->get_price() ) {
		return 0;
	}

	return max( 0, (int) round( (float) $product->get_price() ) );
}

/**
 * What everything in the VIP costs bought one by one, in تومان.
 *
 * Every course's live price — the product's when one is linked, the
 * catalogue's figure otherwise, exactly what each course page prints — plus the
 * podcast plan of the same length. ZERO WHEN ANY PART HAS NO PRICE: a sum with a
 * piece missing is a smaller number than the truth, and printing it beside the
 * VIP price would understate the very thing it is there to show.
 *
 * @return int
 */
function zandi_vip_separate_total() {
	$total = 0;

	foreach ( zandi_vip_courses() as $slug ) {
		$course = zandi_get_course( $slug );
		$price  = $course && function_exists( 'zandi_course_price' ) ? zandi_course_price( $course ) : 0;

		if ( $price <= 0 ) {
			return 0;
		}

		$total += $price;
	}

	$days = zandi_vip_podcast_days();

	if ( $days && function_exists( 'zandi_podcast_plans' ) ) {
		$plan = null;

		foreach ( zandi_podcast_plans() as $candidate ) {
			if ( (int) $candidate['days'] === $days ) {
				$plan = $candidate;
				break;
			}
		}

		$price = $plan ? zandi_podcast_plan_price( $plan ) : 0;

		if ( $price <= 0 ) {
			return 0;
		}

		$total += $price;
	}

	return $total;
}

/**
 * Whether the VIP can be bought right now.
 *
 * @return bool
 */
function zandi_vip_on_sale() {
	$product_id = zandi_vip_product_id();
	$on_sale    = false;

	if ( $product_id && zandi_vip_courses() && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $product_id );
		$on_sale = $product && $product->is_purchasable() && $product->is_in_stock();
	}

	/**
	 * Filters whether the VIP may be bought.
	 *
	 * @param bool $on_sale Whether it is on sale.
	 */
	return (bool) apply_filters( 'zandi_vip_on_sale', $on_sale );
}

/* =========================================================================
 * 3. Who has it
 * ====================================================================== */

/**
 * Whether a student has paid for the VIP.
 *
 * @param int $user_id Student.
 * @return bool
 */
function zandi_student_is_vip( $user_id ) {
	$user_id    = (int) $user_id;
	$product_id = zandi_vip_product_id();

	if ( ! $user_id || ! $product_id || ! function_exists( 'zandi_student_product_ids' ) ) {
		return false;
	}

	return in_array( $product_id, zandi_student_product_ids( $user_id ), true );
}

/**
 * Whether the VIP is what gives this student this course.
 *
 * Asked by zandi_student_owns_course() after its own product check, so a course
 * bought on its own is still owned when the VIP is refunded.
 *
 * @param int    $user_id Student.
 * @param string $slug    Course slug.
 * @return bool
 */
function zandi_vip_grants_course( $user_id, $slug ) {
	return zandi_vip_includes( $slug ) && zandi_student_is_vip( $user_id );
}

/**
 * What the VIP's buy control should offer.
 *
 * The course pages' zandi_course_enrol_state() answers for a course; this is the
 * same question for the offer that is not one.
 *
 * @return string 'buy', 'owned' or 'unavailable'.
 */
function zandi_vip_enrol_state() {
	if ( is_user_logged_in() && zandi_student_is_vip( get_current_user_id() ) ) {
		$state = 'owned';
	} else {
		$state = zandi_vip_on_sale() ? 'buy' : 'unavailable';
	}

	/**
	 * Filters what the VIP control offers.
	 *
	 * @param string $state 'buy', 'owned' or 'unavailable'.
	 */
	return (string) apply_filters( 'zandi_vip_enrol_state', $state );
}

/* =========================================================================
 * 4. The shop
 * ====================================================================== */

/**
 * A VIP student cannot buy the VIP a second time.
 *
 * zandi_woo_block_repurchase() does this for a course, through the course slug —
 * which the VIP product does not have, so it says it here.
 *
 * @param bool   $purchasable Whether the product can be bought.
 * @param object $product     Product.
 * @return bool
 */
function zandi_vip_block_repurchase( $purchasable, $product ) {
	if ( $purchasable && is_user_logged_in() && zandi_product_is_vip( $product ) && zandi_student_is_vip( get_current_user_id() ) ) {
		return false;
	}

	return $purchasable;
}
add_filter( 'woocommerce_is_purchasable', 'zandi_vip_block_repurchase', 10, 2 );

/**
 * Where a bounced VIP purchase returns to.
 *
 * The enrol handler sends a course back to its own page. The VIP has no page
 * yet — that is the design still waiting for the owner's choice — so until it
 * does, /courses/ is the honest place to land.
 *
 * @param string $back Where the handler would send them.
 * @param string $slug What was being bought.
 * @return string
 */
function zandi_vip_enrol_back( $back, $slug ) {
	if ( zandi_vip_slug() !== $slug ) {
		return $back;
	}

	return (string) apply_filters( 'zandi_vip_back_url', zandi_section_url( 'courses' ) );
}
add_filter( 'zandi_enrol_back_url', 'zandi_vip_enrol_back', 10, 2 );

/**
 * Announces a paid VIP, the way zandi_woo_announce_purchase() announces a course.
 *
 * A separate action on purpose. `zandi_course_purchased` fires once per course,
 * and anything listening to it to make a licence would make five; the whole
 * point of the VIP is one.
 *
 * @param int|object $order Order or order ID.
 * @return void
 */
function zandi_vip_announce_purchase( $order ) {
	$order = is_numeric( $order ) && function_exists( 'wc_get_order' ) ? wc_get_order( $order ) : $order;

	if ( ! is_object( $order ) || ! method_exists( $order, 'get_items' ) ) {
		return;
	}

	foreach ( $order->get_items() as $item ) {
		if ( zandi_product_is_vip( (int) $item->get_product_id() ) ) {
			/**
			 * Fires once when a VIP is paid for.
			 *
			 * @param object             $order   Order.
			 * @param array<int,string>  $courses Course slugs it unlocks.
			 */
			do_action( 'zandi_vip_purchased', $order, zandi_vip_courses() );
			return;
		}
	}
}
add_action( 'woocommerce_order_status_processing', 'zandi_vip_announce_purchase' );
add_action( 'woocommerce_order_status_completed', 'zandi_vip_announce_purchase' );

/* =========================================================================
 * 5. The licence
 *
 * One SpotPlayer licence for every course in the VIP. SpotPlayer's `course`
 * field is a list, and zandi_spotplayer_course_ids() turns the VIP product's
 * comma-separated field into that list. This section only helps the owner fill
 * the field correctly, and notices when it does not match.
 * ====================================================================== */

/**
 * The product meta the SpotPlayer plugin reads a course ID from.
 *
 * @return string
 */
function zandi_spotplayer_course_meta_key() {
	/**
	 * Filters the meta key the SpotPlayer plugin keeps its course ID under.
	 *
	 * @param string $key Default '_zandi_spotplayer_course_id'.
	 */
	return (string) apply_filters( 'zandi_spotplayer_course_meta_key', '_zandi_spotplayer_course_id' );
}

/**
 * The SpotPlayer course IDs the VIP licence should open, read off the courses.
 *
 * @return array{ids:array<string,array<int,string>>,missing:array<int,string>}
 *         ids: course slug => its IDs. missing: courses with no product or no ID.
 */
function zandi_vip_expected_spotplayer_ids() {
	$ids     = array();
	$missing = array();
	$key     = zandi_spotplayer_course_meta_key();

	foreach ( zandi_vip_courses() as $slug ) {
		$product_id = function_exists( 'zandi_course_product_id' ) ? zandi_course_product_id( $slug ) : 0;
		$found      = $product_id ? zandi_spotplayer_course_ids( (string) get_post_meta( $product_id, $key, true ) ) : array();

		if ( $found ) {
			$ids[ $slug ] = $found;
		} else {
			$missing[] = $slug;
		}
	}

	return array(
		'ids'     => $ids,
		'missing' => $missing,
	);
}

/**
 * What is wrong with the VIP product's SpotPlayer field, if anything.
 *
 * @param int $product_id The VIP product.
 * @return array{absent:array<int,string>,extra:array<int,string>,missing:array<int,string>,expected:string}
 *         absent: courses whose ID the field lacks. extra: IDs in the field that
 *         belong to no VIP course. missing: VIP courses with no ID to compare.
 *         expected: the string to paste.
 */
function zandi_vip_licence_check( $product_id ) {
	$expected = zandi_vip_expected_spotplayer_ids();
	$have     = zandi_spotplayer_course_ids( (string) get_post_meta( (int) $product_id, zandi_spotplayer_course_meta_key(), true ) );
	$absent   = array();
	$known    = array();

	foreach ( $expected['ids'] as $slug => $ids ) {
		$known = array_merge( $known, $ids );

		if ( array_diff( $ids, $have ) ) {
			$absent[] = $slug;
		}
	}

	return array(
		'absent'   => $absent,
		'extra'    => array_values( array_diff( $have, $known ) ),
		'missing'  => $expected['missing'],
		'expected' => implode( ',', array_values( array_unique( $known ) ) ),
	);
}

/* =========================================================================
 * 6. wp-admin
 * ====================================================================== */

/**
 * Adds «VIP» to the «دوره‌ی مرتبط» dropdown.
 *
 * @param array<string,string> $options Value => label.
 * @return array<string,string>
 */
function zandi_vip_link_option( $options ) {
	$options[ zandi_vip_slug() ] = zandi_vip_copy()['admin_option'];

	return $options;
}
add_filter( 'zandi_course_link_options', 'zandi_vip_link_option' );

/**
 * A short name for a course slug, «VIP» included.
 *
 * @param string $slug Course slug or `vip`.
 * @return string
 */
function zandi_link_label( $slug ) {
	if ( zandi_vip_slug() === $slug ) {
		return 'VIP';
	}

	$course = zandi_get_course( $slug );

	return $course && ! empty( $course['short_name'] ) ? (string) $course['short_name'] : (string) $slug;
}

/**
 * The guide under the dropdown on the VIP product: what it unlocks, and the
 * SpotPlayer IDs to paste.
 *
 * Printed only on a product already linked to the VIP — so after choosing «VIP»
 * in the dropdown the owner presses «به‌روزرسانی» once and this appears. Static
 * text, no script.
 *
 * @return void
 */
function zandi_vip_product_guide() {
	global $post;

	if ( ! $post || ! zandi_product_is_vip( (int) $post->ID ) ) {
		return;
	}

	$copy  = zandi_vip_copy();
	$check = zandi_vip_licence_check( (int) $post->ID );
	$names = array_map( 'zandi_link_label', zandi_vip_courses() );

	echo '<div class="options_group zandi-vip-guide" style="padding:12px 12px 4px;">';

	printf( '<p><strong>%s</strong> %s</p>', esc_html( $copy['admin_guide_title'] ), esc_html( sprintf( $copy['admin_guide_body'], implode( '، ', $names ), zandi_fa_digits( (string) zandi_vip_podcast_days() ) ) ) );

	if ( '' !== $check['expected'] ) {
		printf(
			'<p>%s</p><p><code dir="ltr" style="user-select:all;word-break:break-all;">%s</code></p>',
			esc_html( $copy['admin_ids_label'] ),
			esc_html( $check['expected'] )
		);
	}

	if ( $check['missing'] ) {
		printf( '<p style="color:#b32d2e;">%s</p>', esc_html( sprintf( $copy['admin_ids_missing'], implode( '، ', array_map( 'zandi_link_label', $check['missing'] ) ) ) ) );
	}

	printf( '<p>%s</p>', esc_html( $copy['admin_days_note'] ) );

	if ( zandi_vip_private_sessions() > 0 ) {
		printf( '<p>%s</p>', esc_html( zandi_vip_sessions_sentence( $copy['admin_sessions'] ) ) );
	}

	echo '</div>';
}
add_action( 'woocommerce_product_options_general_product_data', 'zandi_vip_product_guide', 15 );

/**
 * Warns in wp-admin while the VIP product would sell something it cannot deliver.
 *
 * Two mistakes, both silent on the front end:
 *
 *   - its SpotPlayer field lacks a course's ID, so the one licence opens four
 *     courses and the buyer cannot play the fifth — and nothing tells anyone;
 *   - it carries «روز دسترسی پادکست», which makes it a podcast plan as well:
 *     the days would count twice, and a 180 there competes with the real
 *     six-month plan for the plan card on /podcast/.
 *
 * @return void
 */
function zandi_vip_admin_notice() {
	if ( ! function_exists( 'zandi_woo_notice_screen' ) || ! zandi_woo_notice_screen() ) {
		return;
	}

	$product_id = zandi_vip_product_id();

	if ( ! $product_id ) {
		return;
	}

	$copy     = zandi_vip_copy();
	$check    = zandi_vip_licence_check( $product_id );
	$problems = array();

	if ( $check['absent'] ) {
		$problems[] = sprintf( $copy['admin_ids_absent'], implode( '، ', array_map( 'zandi_link_label', $check['absent'] ) ) );
	}

	if ( $check['extra'] ) {
		$problems[] = sprintf( $copy['admin_ids_extra'], implode( '، ', $check['extra'] ) );
	}

	if ( function_exists( 'zandi_podcast_product_days' ) && zandi_podcast_product_days( $product_id ) ) {
		$problems[] = $copy['admin_days_set'];
	}

	if ( ! $problems ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p><strong>%s</strong> <a href="%s">%s</a></p><ul style="list-style:disc;padding-inline-start:20px;">',
		esc_html( 'آکادمی زندی:' ),
		esc_url( (string) get_edit_post_link( $product_id ) ),
		esc_html( $copy['admin_notice_title'] )
	);

	foreach ( $problems as $problem ) {
		printf( '<li>%s</li>', esc_html( $problem ) );
	}

	echo '</ul></div>';
}
add_action( 'admin_notices', 'zandi_vip_admin_notice' );

/* =========================================================================
 * 7. Copy
 * ====================================================================== */

/**
 * Every word this file prints.
 *
 * Only what the backend needs: the receipt, the panel's data and wp-admin. The
 * VIP's own page, the square under the course pages' button and the band on
 * /courses/ come with the design the owner chooses.
 *
 * @return array<string,string>
 */
function zandi_vip_copy() {
	return (array) apply_filters(
		'zandi_vip_copy',
		array(
			'admin_option'       => 'VIP — همه‌ی دوره‌ها با یک لایسنس',
			'admin_guide_title'  => 'این محصول VIP است.',
			'admin_guide_body'   => 'با خریدش این دوره‌ها باز می‌شن: %1$s — و %2$s روز اشتراک پادکست.',
			'admin_ids_label'    => 'شناسه‌ی دوره‌های اسپات‌پلیر، برای یک لایسنس مشترک. همین خط رو کامل کپی کن و توی فیلد «شناسه دوره اسپات‌پلیر» همین محصول بذار:',
			'admin_ids_missing'  => 'این دوره‌ها هنوز شناسه‌ی اسپات‌پلیر ندارن (یا محصولشون وصل نیست)، پس توی خط بالا نیستن: %s. اول توی محصول خود اون دوره واردش کن.',
			'admin_days_note'    => '«روز دسترسی پادکست» این محصول رو خالی بذار. روزهای پادکست VIP خودکار حساب می‌شن.',
			'admin_sessions'     => '%1$s جلسه‌ی خصوصی %2$s با شیما هم جزو VIP است. سایت این جلسه‌ها رو رزرو نمی‌کنه؛ زمانشون رو خودت با دانشجو هماهنگ کن.',
			'admin_notice_title' => 'محصول VIP یه مشکل داره',
			'admin_ids_absent'   => 'شناسه‌ی اسپات‌پلیر این دوره‌ها توی محصول VIP نیست، پس لایسنس VIP بازشون نمی‌کنه: %s.',
			'admin_ids_extra'    => 'این شناسه‌ها توی محصول VIP هستن ولی مال هیچ‌کدوم از دوره‌های VIP نیستن: %s.',
			'admin_days_set'     => 'فیلد «روز دسترسی پادکست» محصول VIP پر شده. خالیش کن؛ وگرنه روزها دو بار حساب می‌شن.',

			// The receipt, beside the licence note.
			'receipt'            => 'هر %1$s دوره با یک لایسنس برات باز شد، به علاوه‌ی %2$s روز اشتراک پادکست.',
			// Arranging the times through /contact/ is a placeholder until the
			// owner says how she wants them booked.
			'receipt_sessions'   => '%1$s جلسه‌ی خصوصی %2$s با شیما هم جزو خریدته؛ برای زمانشون از صفحه تماس هماهنگ کن.',
		)
	);
}

/**
 * A sentence about the private sessions, from a pattern with two slots:
 * how many, and how long each is.
 *
 * @param string $pattern sprintf pattern, %1$s count, %2$s length.
 * @return string
 */
function zandi_vip_sessions_sentence( $pattern ) {
	$length = zandi_vip_session_length_text();
	$text   = sprintf( $pattern, zandi_fa_digits( (string) zandi_vip_private_sessions() ), $length );

	// No length set: drop the slot rather than leave a double space.
	return '' === $length ? (string) preg_replace( '/\s{2,}/u', ' ', $text ) : $text;
}

/**
 * The VIP's sentence on the WooCommerce receipt.
 *
 * @param object|null $order The order just paid for.
 * @return string Empty when the order holds no VIP.
 */
function zandi_vip_receipt_line( $order ) {
	if ( ! is_object( $order ) || ! method_exists( $order, 'get_items' ) ) {
		return '';
	}

	foreach ( $order->get_items() as $item ) {
		if ( zandi_product_is_vip( (int) $item->get_product_id() ) ) {
			$copy = zandi_vip_copy();
			$line = sprintf(
				$copy['receipt'],
				zandi_fa_digits( (string) count( zandi_vip_courses() ) ),
				zandi_fa_digits( (string) zandi_vip_podcast_days() )
			);

			if ( zandi_vip_private_sessions() > 0 ) {
				$line .= ' ' . zandi_vip_sessions_sentence( $copy['receipt_sessions'] );
			}

			return $line;
		}
	}

	return '';
}
