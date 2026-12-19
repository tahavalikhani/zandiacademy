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
 * this file existed: no tile under a course's button, no band on /courses/, no
 * VIP panel. /vip/ itself still answers, so the owner can read it before
 * linking the product, but it is noindex and out of the sitemap until then.
 *
 * THE PAGES (owner's choice of the designs, 17 December 2026)
 *
 *   /vip/         a short page: what VIP is, the five courses with a link to
 *                 each, the price, four steps after buying, four questions.
 *                 template-vip.php and template-parts/vip/, assets/css/vip.css.
 *   the tile      navy with a gold edge, under the FIRST enrol button of a
 *                 course page only — zandi_vip_tile(). In courses.css.
 *   the pass      an ivory ticket at the top of /courses/ — zandi_vip_pass().
 *                 In vip.css, which /courses/ loads only while it can show.
 *   the panel     option B, the quiet one: a «عضو VIP» pill, ONE key card for
 *                 all five courses instead of the same key five times, the
 *                 courses as tiles, and a card for the private sessions.
 *                 template-parts/panel/vip-*.php, in panel.css.
 *
 * Every count on them is read from zandi_vip_offer(), and every course line
 * from the catalogue, so adding مکالمه B1 when it launches changes the pages by
 * itself.
 *
 * NO TOMAN PRICE IS WRITTEN HERE. The product's price is the price — the same
 * rule the conversation courses launched under — because it is what checkout
 * charges. The owner's figure (۱۰۰ میلیون، 19 December 2026) is set on the
 * product in wp-admin, and the pages print it «۱۰۰ میلیون تومان», at her
 * request. The EURO price is written here, in zandi_vip_offer(), because
 * WooCommerce sells in تومان and has nowhere to hold it — the same reason each
 * course's euro price is in inc/courses.php.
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
 * `price_euro` is the owner's €1000 (19 December 2026), for students paying
 * from outside Iran. 0 prints no euro line.
 *
 * @return array{courses:array<int,string>,podcast_days:int,private_sessions:int,session_minutes:int,price_euro:int}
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
			'price_euro'       => 1000,
		)
	);

	return array(
		'courses'          => isset( $offer['courses'] ) ? array_values( array_map( 'strval', (array) $offer['courses'] ) ) : array(),
		'podcast_days'     => isset( $offer['podcast_days'] ) ? max( 0, (int) $offer['podcast_days'] ) : 0,
		'private_sessions' => isset( $offer['private_sessions'] ) ? max( 0, (int) $offer['private_sessions'] ) : 0,
		'session_minutes'  => isset( $offer['session_minutes'] ) ? max( 0, (int) $offer['session_minutes'] ) : 0,
		'price_euro'       => isset( $offer['price_euro'] ) ? max( 0, (int) $offer['price_euro'] ) : 0,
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
 * The enrol handler sends a course back to its own page; the VIP goes back to
 * /vip/, where the bounce notice is printed above the button.
 *
 * @param string $back Where the handler would send them.
 * @param string $slug What was being bought.
 * @return string
 */
function zandi_vip_enrol_back( $back, $slug ) {
	if ( zandi_vip_slug() !== $slug ) {
		return $back;
	}

	return (string) apply_filters( 'zandi_vip_back_url', zandi_vip_url() );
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

/* =========================================================================
 * 8. The pages: /vip/, the tile, the pass and the panel
 *
 * The owner's choices of 17 December 2026 — see the file header. Nothing here
 * prints while the VIP cannot be bought, except /vip/ itself.
 * ====================================================================== */

/**
 * The VIP page's slug.
 *
 * @return string
 */
function zandi_vip_page_slug() {
	return (string) apply_filters( 'zandi_vip_page_slug', 'vip' );
}

/**
 * Whether the current request is /vip/.
 *
 * @return bool
 */
function zandi_is_vip_page() {
	return (bool) get_query_var( 'zandi_vip' );
}

/**
 * The VIP page's address, with the «ساده» permalink fallback every route has.
 *
 * @return string
 */
function zandi_vip_url() {
	return zandi_pretty_permalinks()
		? home_url( '/' . zandi_vip_page_slug() . '/' )
		: home_url( '/?zandi_vip=1' );
}

/**
 * Whether /vip/ asks search engines to stay away.
 *
 * True until the product is linked and can be bought. Before that the page
 * answers so the owner can read it, but it sells something nobody can buy, so
 * it is neither indexed nor in the sitemap. The day the product is on sale it
 * is both, with nothing to change here.
 *
 * @return bool
 */
function zandi_vip_noindex() {
	return (bool) apply_filters( 'zandi_vip_noindex', ! zandi_vip_on_sale() );
}

/**
 * Whether to offer the VIP to whoever is looking: it is on sale and they do
 * not have it. The tile and the pass both ask this.
 *
 * @return bool
 */
function zandi_vip_offer_visible() {
	if ( ! zandi_vip_on_sale() ) {
		return false;
	}

	return ! ( is_user_logged_in() && zandi_student_is_vip( get_current_user_id() ) );
}

/**
 * A count as a word, the way the headlines say it: «پنج دوره».
 *
 * @param int $count Count.
 * @return string Persian digits past ten.
 */
function zandi_vip_count_word( $count ) {
	$words = array( 1 => 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه', 'ده' );
	$count = (int) $count;

	return isset( $words[ $count ] ) ? $words[ $count ] : zandi_fa_digits( (string) $count );
}

/**
 * A count, in words or in Persian digits.
 *
 * @param int    $count Count.
 * @param string $style 'word' or 'digit'.
 * @return string
 */
function zandi_vip_count( $count, $style = 'word' ) {
	return 'word' === $style ? zandi_vip_count_word( $count ) : zandi_fa_digits( (string) (int) $count );
}

/**
 * The podcast's length as the page says it: 180 days is «شش ماه».
 *
 * A length that is not whole months is said in days rather than rounded.
 *
 * @param string $style 'word' or 'digit'.
 * @return array{count:string,unit:string} Both empty when there is no podcast.
 */
function zandi_vip_podcast_length( $style = 'word' ) {
	$days = zandi_vip_podcast_days();

	if ( $days <= 0 ) {
		return array( 'count' => '', 'unit' => '' );
	}

	if ( 0 === $days % 30 ) {
		return array( 'count' => zandi_vip_count( intdiv( $days, 30 ), $style ), 'unit' => 'ماه' );
	}

	return array( 'count' => zandi_fa_digits( (string) $days ), 'unit' => 'روز' );
}

/**
 * One session's length as a noun: «یک ساعت», «۹۰ دقیقه».
 *
 * zandi_vip_session_length_text() is the adjective, «یک ساعته».
 *
 * @return string Empty when no length is set.
 */
function zandi_vip_session_length_noun() {
	$minutes = zandi_vip_offer()['session_minutes'];

	if ( $minutes <= 0 ) {
		return '';
	}

	return 60 === $minutes ? 'یک ساعت' : zandi_fa_digits( (string) $minutes ) . ' دقیقه';
}

/**
 * Joins Persian list items: «الف، ب و ج».
 *
 * @param array<int,string> $items Items.
 * @param string            $last  What goes before the last item.
 * @return string
 */
function zandi_vip_join( $items, $last = ' و ' ) {
	$items = array_values( array_filter( array_map( 'strval', (array) $items ), 'strlen' ) );

	if ( count( $items ) < 2 ) {
		return implode( '', $items );
	}

	$end = array_pop( $items );

	return implode( '، ', $items ) . $last . $end;
}

/**
 * What the VIP holds, in the words every headline is built from.
 *
 * Built rather than written out, so a VIP with a sixth course, or without the
 * sessions, says so everywhere at once.
 *
 * @param string $style 'word' for «پنج دوره», 'digit' for «۵ دوره».
 * @return array{courses:string,sessions:string,podcast:string}
 */
function zandi_vip_parts( $style = 'word' ) {
	$sessions = zandi_vip_private_sessions();
	$podcast  = zandi_vip_podcast_length( $style );

	return array(
		'courses'  => zandi_vip_count( count( zandi_vip_courses() ), $style ) . ' دوره',
		'sessions' => $sessions ? zandi_vip_count( $sessions, $style ) . ' جلسه‌ی خصوصی با شیما' : '',
		'podcast'  => '' !== $podcast['count'] ? $podcast['count'] . ' ' . $podcast['unit'] . ' پادکست' : '',
	);
}

/**
 * The headline: «پنج دوره و پنج جلسه‌ی خصوصی با شیما، با یک خرید».
 *
 * @return string
 */
function zandi_vip_headline() {
	$parts = zandi_vip_parts( 'word' );

	return zandi_vip_join( array( $parts['courses'], $parts['sessions'] ) ) . '، با یک خرید';
}

/**
 * The line under a headline: «و شش ماه پادکست، همه با یک خرید».
 *
 * @param string $ending What everything comes with — «یک خرید», «یک لایسنس».
 * @return string
 */
function zandi_vip_podcast_line( $ending ) {
	$parts = zandi_vip_parts( 'word' );

	return '' !== $parts['podcast']
		? 'و ' . $parts['podcast'] . '، همه با ' . $ending
		: 'همه با ' . $ending;
}

/**
 * The VIP's courses by their short names: «پایه A1، متوسط A2، … و مکالمه A2».
 *
 * @return string Unescaped. Pass it through zandi_bidi().
 */
function zandi_vip_course_names() {
	$names = array();

	foreach ( zandi_vip_courses() as $slug ) {
		$course = zandi_get_course( $slug );

		if ( $course ) {
			$name    = isset( $course['short_name'] ) ? $course['short_name'] : $course['title'];
			$names[] = (string) preg_replace( '/^دوره\s+/u', '', $name );
		}
	}

	return zandi_vip_join( $names );
}

/**
 * A course's title without the emoji the course page ends it with.
 *
 * The page title is «… 🇫🇷»; in a list of five the flags would be five more
 * things to look at.
 *
 * @param string $title Title.
 * @return string
 */
function zandi_vip_plain_title( $title ) {
	return trim( (string) preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}\s]+$/u', '', (string) $title ) );
}

/**
 * The VIP's courses, grouped the way the page lists them.
 *
 * Every line is the catalogue's own: the course's title, and its sessions and
 * hours for a main course. A conversation course has no session count, so its
 * first fact is a short «for whom» from the copy.
 *
 * @return array<string,array{title:string,note:string,courses:array}> Empty groups are left out.
 */
function zandi_vip_course_groups() {
	$copy   = zandi_vip_page_copy();
	$groups = array(
		'main'         => array(
			'title'   => $copy['main_title'],
			'note'    => $copy['main_note'],
			'courses' => array(),
		),
		'conversation' => array(
			'title'   => $copy['conv_title'],
			'note'    => $copy['conv_note'],
			'courses' => array(),
		),
	);

	foreach ( zandi_vip_courses() as $slug ) {
		$course = zandi_get_course( $slug );

		if ( ! $course ) {
			continue;
		}

		$family = ( isset( $course['family'] ) && 'conversation' === $course['family'] ) ? 'conversation' : 'main';
		$first  = 'conversation' === $family
			? ( isset( $copy['conv_lines'][ $slug ] ) ? $copy['conv_lines'][ $slug ] : '' )
			: ( isset( $course['sessions_text'] ) ? $course['sessions_text'] : '' );

		$groups[ $family ]['courses'][] = array(
			'slug'  => $slug,
			'level' => isset( $course['level'] ) ? (string) $course['level'] : '',
			'name'  => isset( $course['short_name'] ) ? $course['short_name'] : $course['title'],
			'line'  => zandi_vip_plain_title( $course['title'] ),
			// «،» and not «·»: a middle dot before «۱۶» reads as a Persian zero.
			'meta'  => implode( '، ', array_filter( array( $first, isset( $course['hours_text'] ) ? (string) $course['hours_text'] : '' ) ) ),
			'url'   => zandi_course_url( $slug ),
		);
	}

	return array_filter(
		$groups,
		function ( $group ) {
			return (bool) $group['courses'];
		}
	);
}

/**
 * The four numbers under the VIP headline.
 *
 * @return array<int,array{value:string,label:string}>
 */
function zandi_vip_stats() {
	$stats   = array();
	$stats[] = array(
		'value' => zandi_fa_digits( (string) count( zandi_vip_courses() ) ),
		'label' => 'دوره',
	);

	if ( zandi_vip_private_sessions() ) {
		$stats[] = array(
			'value' => zandi_fa_digits( (string) zandi_vip_private_sessions() ),
			'label' => 'جلسه‌ی خصوصی',
		);
	}

	$podcast = zandi_vip_podcast_length( 'digit' );

	if ( '' !== $podcast['count'] ) {
		$stats[] = array(
			'value' => $podcast['count'],
			'label' => $podcast['unit'] . ' پادکست',
		);
	}

	$stats[] = array(
		'value' => '۱',
		'label' => 'کلید لایسنس',
	);

	return $stats;
}

/**
 * The «what is in it» lines on the price card.
 *
 * @return array<int,string> Unescaped. Pass each through zandi_bidi().
 */
function zandi_vip_includes_list() {
	$items   = array( sprintf( '%s دوره با یک کلید لایسنس اسپات‌پلیر', zandi_vip_count_word( count( zandi_vip_courses() ) ) ) );
	$length  = zandi_vip_session_length_text();
	$podcast = zandi_vip_podcast_length( 'word' );

	if ( zandi_vip_private_sessions() ) {
		$items[] = trim( sprintf( '%1$s جلسه‌ی خصوصی %2$s با شیما', zandi_vip_count_word( zandi_vip_private_sessions() ), $length ) );
	}

	if ( '' !== $podcast['count'] ) {
		$items[] = 'ماه' === $podcast['unit']
			? sprintf( '%1$s ماه (%2$s روز) پادکست Bonjour Monjour', $podcast['count'], zandi_fa_digits( (string) zandi_vip_podcast_days() ) )
			: sprintf( '%s روز پادکست Bonjour Monjour', $podcast['count'] );
	}

	return array_map( 'zandi_vip_tidy', $items );
}

/**
 * Collapses the double space an empty slot leaves.
 *
 * @param string $text Text.
 * @return string
 */
function zandi_vip_tidy( $text ) {
	return trim( (string) preg_replace( '/\s{2,}/u', ' ', (string) $text ) );
}

/**
 * The three explainers under «VIP یعنی چی؟».
 *
 * @return array<int,array{icon:string,title:string,body:string}>
 */
function zandi_vip_explainers() {
	$copy    = zandi_vip_page_copy();
	$courses = zandi_vip_count_word( count( zandi_vip_courses() ) );
	$items   = array(
		array(
			'icon'  => 'key',
			'title' => sprintf( $copy['explain_key_title'], $courses ),
			'body'  => sprintf( $copy['explain_key_body'], $courses ),
		),
	);

	if ( zandi_vip_private_sessions() ) {
		$items[] = array(
			'icon'  => 'user',
			'title' => sprintf( $copy['explain_sessions_title'], zandi_vip_count_word( zandi_vip_private_sessions() ) ),
			'body'  => zandi_vip_tidy( sprintf( $copy['explain_sessions_body'], zandi_vip_count_word( zandi_vip_private_sessions() ), zandi_vip_session_length_noun() ) ),
		);
	}

	$podcast = zandi_vip_podcast_length( 'word' );

	if ( '' !== $podcast['count'] ) {
		$items[] = array(
			'icon'  => 'mic',
			'title' => sprintf( $copy['explain_podcast_title'], $podcast['count'] . ' ' . $podcast['unit'] ),
			'body'  => sprintf( $copy['explain_podcast_body'], zandi_fa_digits( (string) zandi_vip_podcast_days() ) ),
		);
	}

	return $items;
}

/**
 * The four steps after buying.
 *
 * @return array<int,array{text:string,link:string,url:string}>
 */
function zandi_vip_steps() {
	$copy  = zandi_vip_page_copy();
	$count = zandi_vip_count_word( count( zandi_vip_courses() ) );
	$steps = array(
		array( 'text' => $copy['step_key'] ),
		array( 'text' => sprintf( $copy['step_player'], $count ) ),
	);

	if ( zandi_vip_podcast_days() ) {
		$steps[] = array( 'text' => $copy['step_podcast'] );
	}

	if ( zandi_vip_private_sessions() ) {
		$steps[] = array(
			'text' => $copy['step_sessions'],
			'link' => $copy['step_sessions_link'],
			'url'  => zandi_support_url(),
		);
	}

	return $steps;
}

/**
 * The questions at the foot of /vip/.
 *
 * The one about a course that is not in it is asked only while such a course
 * exists and is «به‌زودی» — today مکالمه B1. The day it joins, the question goes.
 *
 * @return array<int,array{q:string,a:string}>
 */
function zandi_vip_faq() {
	$copy  = zandi_vip_page_copy();
	$count = zandi_vip_count_word( count( zandi_vip_courses() ) );
	$faq   = array(
		array(
			'q' => $copy['faq_licence_q'],
			'a' => sprintf( $copy['faq_licence_a'], $count ),
		),
	);

	if ( zandi_vip_private_sessions() ) {
		$faq[] = array(
			'q' => $copy['faq_sessions_q'],
			'a' => zandi_vip_tidy( sprintf( $copy['faq_sessions_a'], zandi_vip_session_length_noun() ) ),
		);
	}

	$faq[] = array(
		'q' => $copy['faq_support_q'],
		'a' => $copy['faq_support_a'],
	);

	$catalogue = function_exists( 'zandi_courses_raw' ) ? zandi_courses_raw() : zandi_courses_data();

	foreach ( $catalogue as $slug => $course ) {
		if ( zandi_vip_includes( $slug ) || empty( $course['coming_soon'] ) || ! empty( $course['draft'] ) ) {
			continue;
		}

		$name  = (string) preg_replace( '/^دوره\s+/u', '', isset( $course['short_name'] ) ? $course['short_name'] : $course['title'] );
		$faq[] = array(
			'q' => sprintf( $copy['faq_missing_q'], $name ),
			'a' => sprintf( $copy['faq_missing_a'], $name ),
		);
	}

	return $faq;
}

/**
 * The VIP's buy control.
 *
 * A form to the same handler every course's button posts to, with `vip` as the
 * course — zandi_woo_handle_enrol() reads the product through the course map,
 * and the VIP is linked in that map. A student who has it gets their panel
 * instead, and while it cannot be bought the contact page, which is staffed.
 *
 * @param array $args `id` and `class`.
 * @return void
 */
function zandi_vip_control( $args = array() ) {
	$args  = wp_parse_args(
		$args,
		array(
			'id'    => '',
			'class' => '',
		)
	);
	$copy  = zandi_vip_page_copy();
	$state = zandi_vip_enrol_state();
	$id    = $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '"' : '';
	$class = trim( 'vip-btn ' . $args['class'] );

	if ( 'owned' === $state ) {
		printf(
			'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
			esc_attr( $class ),
			esc_url( zandi_panel_url() . '#vip-key' ),
			$id, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			esc_html( $copy['owned_cta'] )
		);
		return;
	}

	if ( 'unavailable' === $state ) {
		printf(
			'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
			esc_attr( $class ),
			esc_url( zandi_support_url() ),
			$id, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			esc_html( $copy['unavailable_cta'] )
		);
		return;
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="vip-form"<?php echo $id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
		<input type="hidden" name="action" value="zandi_enrol">
		<input type="hidden" name="course" value="<?php echo esc_attr( zandi_vip_slug() ); ?>">
		<?php wp_nonce_field( 'zandi_enrol', 'zandi_enrol_nonce', false ); ?>
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $copy['buy'] ); ?></button>
	</form>
	<?php
}

/**
 * The VIP's price in millions — «۱۰۰ میلیون» — or '' when the product has none.
 *
 * In words at the owner's request (19 December 2026): «۱۰۰ میلیون تومان»,
 * not «۱۰۰٬۰۰۰٬۰۰۰» and not «۱۰۰م». The templates print «تومان» after it.
 *
 * @return string
 */
function zandi_vip_price_text() {
	$price = zandi_vip_price();

	return $price > 0 ? zandi_price_toman_short( $price ) : '';
}

/**
 * The VIP's euro price, «۱۰۰۰ €», or '' when the offer carries none.
 *
 * Written the way a course page writes its euro line: Persian digits, no
 * thousands separator, the sign after a no-break space. The caller isolates it
 * left-to-right so the sign stays on the number's own side.
 *
 * @return string
 */
function zandi_vip_price_euro_text() {
	$offer = zandi_vip_offer();

	return $offer['price_euro'] > 0 ? zandi_fa_digits( (string) $offer['price_euro'] ) . "\u{00A0}€" : '';
}

/**
 * The tile under a course page's FIRST enrol button.
 *
 * Only there: under the other three it would be four offers of something else
 * on a page that is selling this course. Only for a course the VIP holds, only
 * while the VIP can be bought, and never to a student who already has it.
 *
 * A link, all of it, because the owner asked for a square to tap. It sits
 * UNDER the button, never between the price and it.
 *
 * @param array|string $course Course array or slug.
 * @return void
 */
function zandi_vip_tile( $course ) {
	$slug = is_array( $course ) && isset( $course['slug'] ) ? (string) $course['slug'] : (string) $course;

	if ( ! zandi_vip_includes( $slug ) || ! zandi_vip_offer_visible() ) {
		return;
	}

	$copy  = zandi_vip_page_copy();
	$parts = zandi_vip_parts( 'digit' );
	$title = $parts['sessions'] ? $parts['courses'] . ' + ' . $parts['sessions'] : $parts['courses'];
	?>
	<a class="c-vip-tile" href="<?php echo esc_url( zandi_vip_url() ); ?>">
		<span class="c-vip-tile__stub">
			<?php zandi_icon( 'sparkle', array( 'class' => 'c-vip-tile__star', 'fill' => 'currentColor', 'stroke' => 0 ) ); ?>
			<span class="c-vip-tile__mark" dir="ltr" lang="en">VIP</span>
		</span>
		<span class="c-vip-tile__body">
			<span class="c-vip-tile__eyebrow"><?php echo esc_html( $copy['tile_eyebrow'] ); ?></span>
			<span class="c-vip-tile__title"><?php echo esc_html( $title ); ?></span>
			<span class="c-vip-tile__note"><?php echo esc_html( zandi_vip_podcast_line( 'یک خرید' ) ); ?></span>
			<span class="c-vip-tile__more"><?php echo esc_html( $copy['tile_more'] ); ?><?php zandi_icon( zandi_chevron_forward(), array( 'class' => 'c-vip-tile__chev' ) ); ?></span>
		</span>
	</a>
	<?php
}

/**
 * The guilloché lines on the pass's stub — the engraving on a ticket.
 *
 * @return string SVG markup.
 */
function zandi_vip_guilloche() {
	$width  = 96;
	$height = 150;
	$paths  = '';

	for ( $y = -7; $y < $height + 14; $y += 7 ) {
		$paths .= sprintf( '<path d="M0 %1$d Q 24 %2$d 48 %1$d T 96 %1$d"/>', $y, $y - 6 );
		$paths .= sprintf( '<path d="M0 %1$d Q 24 %2$d 48 %1$d T 96 %1$d"/>', $y + 3, $y + 9 );
	}

	return sprintf(
		'<svg class="vip-pass__lines" viewBox="0 0 %1$d %2$d" preserveAspectRatio="none" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="0.7">%3$s</svg>',
		$width,
		$height,
		$paths
	);
}

/**
 * The rosette — rotated ellipses, the engraving on a banknote — that sits
 * faintly in a corner of the VIP's navy panels. Decoration only.
 *
 * @param string $class Class for the wrapper.
 * @return void
 */
function zandi_vip_rosette( $class ) {
	$rings = '';

	for ( $angle = 0; $angle < 180; $angle += 9 ) {
		$rings .= sprintf( '<ellipse cx="100" cy="100" rx="92" ry="38" transform="rotate(%d 100 100)"/>', $angle );
	}

	printf(
		'<svg class="%1$s" viewBox="0 0 200 200" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="0.35">%2$s</svg>',
		esc_attr( 'vip-rosette ' . $class ),
		$rings // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from integers above.
	);
}

/**
 * The pass at the top of /courses/.
 *
 * @return void
 */
function zandi_vip_pass() {
	if ( ! zandi_vip_offer_visible() ) {
		return;
	}

	$copy = zandi_vip_page_copy();
	?>
	<section class="vip-pass-band" aria-label="<?php echo esc_attr( $copy['pass_label'] ); ?>">
		<div class="container">
			<a class="vip-pass" href="<?php echo esc_url( zandi_vip_url() ); ?>">
				<span class="vip-pass__stub" aria-hidden="true">
					<?php echo zandi_vip_guilloche(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from integers above. ?>
					<span class="vip-pass__mark" dir="ltr">VIP</span>
					<span class="vip-pass__word" dir="ltr">PASS</span>
				</span>
				<span class="vip-pass__body">
					<span class="vip-pass__title"><?php echo esc_html( zandi_vip_headline() ); ?></span>
					<span class="vip-pass__note"><?php echo esc_html( zandi_vip_podcast_line( 'یک لایسنس' ) ); ?></span>
					<span class="vip-pass__more"><?php echo zandi_bidi( $copy['pass_more'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?><?php zandi_icon( zandi_chevron_forward(), array( 'class' => 'vip-pass__chev' ) ); ?></span>
				</span>
			</a>
			<p class="vip-pass-band__list"><?php echo zandi_bidi( zandi_vip_course_names() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside zandi_bidi(). ?></p>
		</div>
	</section>
	<?php
}

/**
 * The VIP's own licence for a student: its key and the player's download link.
 *
 * Read off the VIP product, not off a course: a student who bought A1 before
 * the VIP has A1's own key on the A1 entry, and this is the key that opens all
 * five. From the same two places the course cards read, in the same order —
 * the SpotPlayer plugin's own table first (zandi_spotplayer_fill_licences()),
 * then the licence saved on the order line.
 *
 * @param int $user_id Student.
 * @return array{code:string,download:string} Both empty while SpotPlayer has not issued it.
 */
function zandi_vip_licence( $user_id ) {
	$user_id    = (int) $user_id;
	$product_id = zandi_vip_product_id();
	$none       = array(
		'code'     => '',
		'download' => '',
	);

	if ( ! $user_id || ! $product_id ) {
		return $none;
	}

	if ( function_exists( 'zandi_spotplayer_licences_by_product' ) ) {
		$spot = zandi_spotplayer_licences_by_product( $user_id );

		if ( ! empty( $spot[ $product_id ]['code'] ) ) {
			return array(
				'code'     => (string) $spot[ $product_id ]['code'],
				'download' => isset( $spot[ $product_id ]['download'] ) ? (string) $spot[ $product_id ]['download'] : '',
			);
		}
	}

	if ( function_exists( 'zandi_student_purchases' ) ) {
		$purchases = zandi_student_purchases( $user_id );

		if ( ! empty( $purchases['licences'][ $product_id ] ) ) {
			return array(
				'code'     => (string) $purchases['licences'][ $product_id ],
				'download' => '',
			);
		}
	}

	return $none;
}

/**
 * Adds «جلسه‌های خصوصی» to the panel's tabs, after «دوره‌های من», for a
 * student who has the VIP — the card it points at is drawn in that order.
 *
 * @param array $items Tabs.
 * @return array
 */
function zandi_vip_panel_nav( $items ) {
	if ( ! zandi_vip_private_sessions() || ! is_user_logged_in() || ! zandi_student_is_vip( get_current_user_id() ) ) {
		return $items;
	}

	$copy = zandi_vip_page_copy();

	array_splice(
		$items,
		1,
		0,
		array(
			array(
				'label' => $copy['panel_nav'],
				'url'   => '#vip-sessions',
			),
		)
	);

	return $items;
}
add_filter( 'zandi_panel_nav', 'zandi_vip_panel_nav' );

/**
 * Every word the VIP's pages print.
 *
 * Counts are slots, filled from zandi_vip_offer(), so a sixth course or a
 * change to the sessions reaches every sentence. The sessions are never called
 * «رایگان»: they are part of what VIP buys (owner, 17 December 2026), and
 * tests/test-vip.php fails on the word anywhere in here.
 *
 * Booking the sessions through /contact/ is a placeholder until the owner
 * says how she wants them booked.
 *
 * @return array<string,mixed>
 */
function zandi_vip_page_copy() {
	return (array) apply_filters(
		'zandi_vip_page_copy',
		array(
			// <head>.
			'title'                  => 'VIP — همه‌ی دوره‌ها با یک خرید',
			'meta'                   => 'VIP آکادمی زندی: %1$s، %2$s و %3$s Bonjour Monjour، با یک کلید لایسنس و یک خرید.',
			'crumb'                  => 'VIP',

			// The hero.
			'lead_sessions'          => '%1$s جلسه‌ی %2$s و یک به یک با خود شیما',
			'price_label'            => 'یک بار پرداخت',
			'unit'                   => 'تومان',
			'or'                     => 'یا',
			'buy'                    => 'خرید VIP',
			'owned_cta'              => 'رفتن به پنل',
			'owned_note'             => 'تو عضو VIP هستی. کلید و دوره‌هات توی پنلت منتظرتن.',
			'unavailable_cta'        => 'خرید با هماهنگی',

			// VIP یعنی چی؟
			'what_eyebrow'           => 'VIP یعنی چی؟',
			'what_title'             => '%s چیز، با یک خرید',
			'explain_key_title'      => 'یک کلید، %s دوره',
			'explain_key_body'       => 'بعد از خرید یه کلید لایسنس توی پنلت می‌گیری. یک بار واردش کنی، هر %1$s دوره توی اسپات‌پلیر برات باز می‌شه؛ لازم نیست %1$s تا کلید نگه داری.',
			'explain_sessions_title' => '%s جلسه‌ی خصوصی با شیما',
			'explain_sessions_body'  => '%1$s جلسه‌ی آنلاین و یک به یک با خود شیما، هر کدوم %2$s. زمان هر جلسه رو با هم هماهنگ می‌کنیم.',
			'explain_podcast_title'  => '%s پادکست Bonjour Monjour',
			'explain_podcast_body'   => '%s روز عضویت گروه پادکست: ۱۰۰ قسمت کوتاه با متن کامل، هر قسمت حدود ۱۵ دقیقه.',

			// The courses.
			'courses_eyebrow'        => 'دوره‌های VIP',
			'courses_title'          => '%s دوره، در دو مسیر',
			'main_title'             => 'دوره‌های اصلی',
			'main_note'              => 'پشتیبانی ۲۴ ساعته و مصاحبه‌ی پایان دوره',
			'conv_title'             => 'دوره‌های مکالمه',
			'conv_note'              => 'تمرکز کامل روی صحبت کردن',
			'conv_lines'             => array(
				'conversation-a1' => 'برای کسی که پایه A1 رو داره',
				'conversation-a2' => 'هم‌زمان با دوره متوسط A2',
				'conversation-b1' => 'هم‌زمان با دوره پیشرفته B1',
			),
			'course_more'            => 'جزئیات دوره',
			'course_more_sr'         => 'جزئیات %s',

			// The price card.
			'price_eyebrow'          => 'قیمت VIP',
			'pay'                    => 'پرداخت از ایران: درگاه بانکی · پرداخت از خارج: کارت به کارت',

			// After buying.
			'steps_eyebrow'          => 'بعد از خرید',
			'steps_title'            => '%s قدم تا شروع',
			'step_key'               => 'بعد از پرداخت، کلید لایسنس توی «پنل من» ظاهر می‌شه.',
			'step_player'            => 'اسپات‌پلیر رو نصب کن و همون یک کلید رو واردش کن؛ هر %s دوره اضافه می‌شن.',
			'step_podcast'           => 'از «پادکست من» تلگرامت رو وصل کن تا گروه پادکست برات باز بشه.',
			'step_sessions'          => 'برای زمان جلسه‌های خصوصی، از %s با ما هماهنگ کن.',
			'step_sessions_link'     => 'صفحه تماس',

			// Questions.
			'faq_eyebrow'            => 'سوال‌های رایج',
			'faq_title'              => 'قبل از خرید بدون',
			'faq_licence_q'          => 'لایسنس VIP چطوری کار می‌کنه؟',
			'faq_licence_a'          => 'یه کلید می‌گیری که هر %1$s دوره رو با هم باز می‌کنه. اسپات‌پلیر رو نصب می‌کنی، کلید رو واردش می‌کنی و هر %1$s دوره توش ظاهر می‌شن.',
			'faq_sessions_q'         => 'جلسه‌های خصوصی چطوری برگزار می‌شه؟',
			'faq_sessions_a'         => 'آنلاین و یک به یک با خود شیما، هر جلسه %s. بعد از خرید، زمانشون رو از صفحه تماس هماهنگ می‌کنی.',
			'faq_support_q'          => 'پشتیبانی و مصاحبه‌ی پایان دوره چی؟',
			'faq_support_a'          => 'دوره‌های اصلی A1، A2 و B1 پشتیبانی ۲۴ ساعته و مصاحبه‌ی پایان دوره دارن، درست مثل وقتی جداگونه خریده بشن. دوره‌های مکالمه این دو تا رو ندارن.',
			'faq_missing_q'          => '%s هم توشه؟',
			'faq_missing_a'          => 'نه. %s هنوز منتشر نشده و جزو VIP نیست.',
			'all_courses'            => 'همه‌ی دوره‌ها رو جداگونه ببین',

			// The tile under a course page's first button.
			'tile_eyebrow'           => 'یا همه با هم',
			'tile_more'              => 'ببین چی داره',

			// The pass on /courses/.
			'pass_label'             => 'VIP — همه‌ی دوره‌ها با یک خرید',
			'pass_more'              => 'ببین VIP چی داره',

			// The panel.
			'panel_badge'            => 'عضو VIP',
			'panel_nav'              => 'جلسه‌های خصوصی',
			'key_title'              => 'کلید VIP',
			'key_label'              => 'کلید لایسنس اسپات پلیر · یکی برای هر %s دوره',
			'key_sr'                 => 'کپی کلید VIP',
			'key_pending'            => 'کلید VIP داره ساخته می‌شه',
			'key_pending_body'       => 'معمولاً چند ثانیه بعد از پرداخت آماده می‌شه. اگه چند دقیقه گذشت و هنوز نیومد، از صفحه تماس بگو.',
			'key_download'           => 'دانلود پلیر',
			'key_help'               => 'چطور دوره‌ها رو باز کنم؟',
			'key_steps'              => array(
				'پلیر اسپات پلیر رو روی گوشی یا کامپیوترت نصب کن.',
				'کلید لایسنس بالا رو کپی کن.',
				'پلیر رو باز کن و کلید رو وارد کن تا هر %s دوره اضافه بشن.',
			),
			'tiles_note'             => 'هر %s دوره با همون یک کلید باز می‌شن',
			'sessions_title'         => 'جلسه‌های خصوصی با شیما',
			'sessions_count'         => '%1$s جلسه‌ی %2$s',
			'sessions_body'          => 'آنلاین و یک به یک با خود شیما. زمان هر جلسه رو با ما هماهنگ کن.',
			'sessions_cta'           => 'هماهنگ کردن جلسه',
		)
	);
}

/**
 * The meta description for /vip/.
 *
 * @return string
 */
function zandi_vip_meta_description() {
	$copy  = zandi_vip_page_copy();
	$parts = zandi_vip_parts( 'word' );

	return zandi_vip_tidy( sprintf( $copy['meta'], $parts['courses'] . ' فرانسه (' . zandi_vip_course_names() . ')', $parts['sessions'], $parts['podcast'] ) );
}

/**
 * The hero's lead: «پنج دوره با یک کلید لایسنس، پنج جلسه‌ی یک ساعته و یک به یک
 * با خود شیما، و شش ماه پادکست Bonjour Monjour.»
 *
 * @return string Unescaped. Pass it through zandi_bidi().
 */
function zandi_vip_lead() {
	$copy     = zandi_vip_page_copy();
	$parts    = zandi_vip_parts( 'word' );
	$items    = array( $parts['courses'] . ' با یک کلید لایسنس' );
	$sessions = zandi_vip_private_sessions();

	if ( $sessions ) {
		$items[] = zandi_vip_tidy( sprintf( $copy['lead_sessions'], zandi_vip_count_word( $sessions ), zandi_vip_session_length_text() ) );
	}

	if ( '' !== $parts['podcast'] ) {
		$items[] = $parts['podcast'] . ' Bonjour Monjour';
	}

	return zandi_vip_join( $items, '، و ' ) . '.';
}
