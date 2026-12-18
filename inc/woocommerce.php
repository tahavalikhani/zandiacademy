<?php
/**
 * WooCommerce integration.
 *
 * WHAT THIS FILE IS FOR
 *
 * The academy sells three digital courses. WooCommerce is here to take money
 * and to remember who paid — nothing else. Everything a visitor reads about a
 * course still comes from inc/courses.php, and every course page is still
 * template-course.php. WooCommerce owns price and entitlement; the theme owns
 * design and copy. That split is the whole design of this file.
 *
 * WHY COURSES ARE NOT PRODUCTS
 *
 * A course is a rewrite rule and a PHP array, not a post — see
 * zandi_courses_data() and zandi_course_template(). Turning them into products
 * would mean rebuilding fourteen section partials against post meta and moving
 * copy out of the filtered getters this theme is built on. Instead each course
 * is *linked* to a product, and the link is what carries money.
 *
 * HOW THE LINK IS STORED, AND WHY IT IS NOT THE SKU
 *
 * The link lives in `_zandi_course` post meta, set from a dropdown on the
 * product editor's «عمومی» tab.
 *
 * It was the SKU first — course 'a1' to SKU 'zandi-a1' — and that was wrong in
 * a way worth recording. The SKU is a free-text field any admin can edit or
 * clear in one click, and clearing it did not fail loudly: prices reverted to
 * the hard-coded figures, the enrol button reverted to «pending», and
 * zandi_student_owns_course() started answering false — so a student who had
 * already paid lost the course from their panel. A field that easy to change
 * must not be able to revoke a purchase.
 *
 * The SKU is still read **once**, as a migration: a product carrying the old
 * `zandi-{slug}` SKU and no meta gets the meta written on first resolve. So an
 * install set up the old way keeps working and heals itself.
 *
 * Nothing breaks when a course has no product at all: prices fall back to the
 * hard-coded `price_toman` and the enrol button falls back to its old
 * behaviour. An admin notice says so rather than leaving it silent.
 *
 * WHAT IS DELIBERATELY SWITCHED OFF
 *
 * Reviews, shipping, weights, related products, sorting, result counts, the
 * sidebar and the product gallery zoom. (Coupons were on this list until the
 * owner asked for discount codes — inc/coupons.php.) A course is not a physical
 * good and every one of those controls invites the site to look like a shop.
 *
 * Everything here is behind `class_exists( 'WooCommerce' )` — the theme must
 * still render if the plugin is deactivated.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether WooCommerce is active and usable.
 *
 * Called on nearly every hook below, so it is worth being cheap and explicit
 * rather than relying on function_exists() of whichever helper is nearest.
 *
 * @return bool
 */
function zandi_woo_active() {
	return class_exists( 'WooCommerce' );
}

if ( ! zandi_woo_active() ) {
	return;
}

/* =========================================================================
 * 1. Theme support
 *
 * Declaring support is what stops WooCommerce loading its own page template
 * and lets woocommerce.php in the theme root take over. The gallery features
 * are left OFF on purpose: they pull in PhotoSwipe and flexslider, which is
 * ~40 KB of JavaScript to zoom a course thumbnail nobody needs to zoom.
 * ====================================================================== */

/**
 * Declares WooCommerce support and the shop's markup shape.
 *
 * @return void
 */
function zandi_woo_setup() {
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 640,
			'single_image_width'    => 960,

			// The archive is a course grid, laid out by CSS grid, not by Woo.
			'product_grid'          => array(
				'default_columns' => 3,
				'min_columns'     => 1,
				'max_columns'     => 3,
			),
		)
	);
}
add_action( 'after_setup_theme', 'zandi_woo_setup' );

/* =========================================================================
 * 2. The course <-> product link
 * ====================================================================== */

/**
 * The meta key holding a product's course slug.
 *
 * @return string
 */
function zandi_course_meta_key() {
	/**
	 * Filters the post-meta key that links a product to a course.
	 *
	 * Changing this after products exist orphans the existing links; migrate
	 * the meta first.
	 *
	 * @param string $key Meta key. Default '_zandi_course'.
	 */
	return (string) apply_filters( 'zandi_course_meta_key', '_zandi_course' );
}

/**
 * The legacy SKU for a course, read once to migrate an older install.
 *
 * @param string $slug Course slug, e.g. 'a1'.
 * @return string
 */
function zandi_course_sku( $slug ) {
	/**
	 * Filters the legacy SKU a course is migrated from.
	 *
	 * Only consulted when a course has no product carrying the meta key. New
	 * links are stored as meta and never read back through here.
	 *
	 * @param string $sku  Default 'zandi-{slug}'.
	 * @param string $slug Course slug.
	 */
	return (string) apply_filters( 'zandi_course_sku', 'zandi-' . $slug, $slug );
}

/**
 * Every course slug that has a product, as slug => product ID.
 *
 * One query for the whole map rather than one per course, cached in an option
 * so an ordinary page load costs nothing. The cache is dropped whenever a
 * product is saved, trashed or deleted, so it cannot go stale behind an edit.
 *
 * @return array<string,int>
 */
function zandi_course_product_map() {
	static $map = null;

	if ( null !== $map ) {
		return $map;
	}

	if ( ! zandi_woo_active() ) {
		$map = array();

		return $map;
	}

	$cached = get_option( 'zandi_course_product_map', false );

	if ( is_array( $cached ) ) {
		$map = $cached;

		return $map;
	}

	$map = zandi_build_course_product_map();

	update_option( 'zandi_course_product_map', $map, false );

	return $map;
}

/**
 * Resolves the course/product map from the database.
 *
 * Reads the meta first. Any course still unlinked is then looked up by its
 * legacy SKU, and when that finds a product the meta is written — so the
 * migration happens once, on the first page load after this file ships, and
 * never again.
 *
 * @return array<string,int>
 */
function zandi_build_course_product_map() {
	$map = array();
	$key = zandi_course_meta_key();

	// First one wins, so a duplicated link cannot flip between page loads.
	foreach ( zandi_course_product_claims() as $slug => $product_ids ) {
		$map[ $slug ] = $product_ids[0];
	}

	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return $map;
	}

	foreach ( array_keys( zandi_courses_raw() ) as $slug ) {
		if ( isset( $map[ $slug ] ) ) {
			continue;
		}

		$product_id = (int) wc_get_product_id_by_sku( zandi_course_sku( $slug ) );

		if ( $product_id ) {
			update_post_meta( $product_id, $key, $slug );
			$map[ $slug ] = $product_id;
		}
	}

	return $map;
}

/**
 * Every product linked to a course, as slug => product IDs, newest first.
 *
 * The first ID is the one the map uses. More than one is a mistake —
 * zandi_woo_link_clash_notice() says so — and the newest winning is what the
 * query always did: a product made today takes the course's page, its price
 * and its owners from the one that has been selling for months. That is how
 * مکالمه A2 put its ۴٬۹۹۷٬۰۰۰ on the main A2 page on 29 October 2026, as a
 * «کپی» of the A2 product that carried A2's link with it.
 *
 * @return array<string,int[]>
 */
function zandi_course_product_claims() {
	$key    = zandi_course_meta_key();
	$claims = array();
	$rows   = get_posts(
		array(
			'post_type'        => 'product',
			'post_status'      => array( 'publish', 'private', 'draft' ),
			'numberposts'      => 100,
			'meta_key'         => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Indexed lookup over a handful of products, cached in an option.
			'orderby'          => 'date',
			'order'            => 'DESC',
			'fields'           => 'ids',
			'suppress_filters' => false,
		)
	);

	foreach ( $rows as $product_id ) {
		$slug = (string) get_post_meta( $product_id, $key, true );

		if ( '' !== $slug ) {
			$claims[ $slug ][] = (int) $product_id;
		}
	}

	return $claims;
}

/**
 * Drops the cached map.
 *
 * @return void
 */
function zandi_flush_course_product_map() {
	delete_option( 'zandi_course_product_map' );
}
add_action( 'save_post_product', 'zandi_flush_course_product_map' );
add_action( 'deleted_post', 'zandi_flush_course_product_map' );
add_action( 'trashed_post', 'zandi_flush_course_product_map' );
add_action( 'untrashed_post', 'zandi_flush_course_product_map' );

/**
 * The product ID for a course, or 0 when none is linked yet.
 *
 * @param string $slug Course slug.
 * @return int Product ID, or 0.
 */
function zandi_course_product_id( $slug ) {
	/**
	 * Short-circuits the course/product lookup.
	 *
	 * Return a product ID to link a course some other way — a stored option, a
	 * different meta key — without touching this file.
	 *
	 * @param int    $product_id Zero to continue with the normal lookup.
	 * @param string $slug       Course slug.
	 */
	$filtered = (int) apply_filters( 'zandi_course_product_id', 0, $slug );

	if ( $filtered > 0 ) {
		return $filtered;
	}

	$map = zandi_course_product_map();

	return isset( $map[ $slug ] ) ? (int) $map[ $slug ] : 0;
}

/**
 * The course slug behind a product, or '' when the product is not a course.
 *
 * One meta read. This used to compare the product's SKU against every course in
 * turn, which meant loading zandi_courses_data() — and that fires the price
 * filter, which resolves all three products. It is hooked to
 * `woocommerce_is_purchasable`, so that ran per product per loop.
 *
 * @param int|WC_Product $product Product or product ID.
 * @return string Course slug, or ''.
 */
function zandi_product_course_slug( $product ) {
	/*
	 * PHP declares top-level functions at compile time, so the `return` at the
	 * top of this file stops the hooks registering but does NOT stop these
	 * functions existing. Anything that reaches a WooCommerce API directly has
	 * to say so itself, or a snippet calling this with the plugin off is a
	 * fatal rather than an empty answer.
	 */
	if ( ! zandi_woo_active() ) {
		return '';
	}

	$product_id = is_numeric( $product ) ? (int) $product : 0;

	if ( ! $product_id && $product instanceof WC_Product ) {
		$product_id = (int) $product->get_id();
	}

	if ( ! $product_id ) {
		return '';
	}

	$slug = (string) get_post_meta( $product_id, zandi_course_meta_key(), true );

	return isset( zandi_courses_raw()[ $slug ] ) ? $slug : '';
}

/**
 * Course data with the price filter bypassed.
 *
 * zandi_woo_live_prices() is hooked to `zandi_courses_data`, and it needs the
 * course list itself. Calling the filtered getter from inside the lookup path
 * is what made the old reverse lookup expensive; this returns the same keys
 * without the round trip.
 *
 * @return array<string,array<string,mixed>>
 */
function zandi_courses_raw() {
	static $raw = null;

	if ( null === $raw ) {
		remove_filter( 'zandi_courses_data', 'zandi_woo_live_prices', 20 );
		$raw = zandi_courses_data();
		add_filter( 'zandi_courses_data', 'zandi_woo_live_prices', 20 );
	}

	return $raw;
}

/**
 * The live price of a course, in Toman, taking WooCommerce as the truth.
 *
 * IMPORTANT — units. `price_toman` in inc/courses.php is Toman, and this
 * returns Toman, because the store is configured in Toman via the Persian
 * WooCommerce plugin. Gateways that settle in Rial multiply by ten themselves;
 * do NOT add a conversion here or the site bills at ten times or a tenth. See
 * docs/wordpress-iran-stack.md.
 *
 * Falls back to the hard-coded figure whenever no product is linked, so a
 * course page never renders a blank or a zero price.
 *
 * @param array<string,mixed> $course Course array from zandi_courses_data().
 * @return int Price in Toman.
 */
function zandi_course_price( $course ) {
	$fallback = isset( $course['price_toman'] ) ? (int) $course['price_toman'] : 0;

	if ( empty( $course['slug'] ) ) {
		return $fallback;
	}

	$product_id = zandi_course_product_id( $course['slug'] );

	if ( ! $product_id ) {
		return $fallback;
	}

	$product = wc_get_product( $product_id );

	if ( ! $product instanceof WC_Product ) {
		return $fallback;
	}

	$price = $product->get_price();

	return '' === $price ? $fallback : (int) $price;
}

/**
 * The price a linked course goes up to, in Toman, or 0.
 *
 * The product's «قیمت عادی» while a «قیمت فروش ویژه» below it is running —
 * WooCommerce's own sale. When there is none, the course's own
 * `price_next_toman` in inc/courses.php stands instead;
 * zandi_course_next_price() there says how the two fit together.
 *
 * is_on_sale() is WooCommerce's test, so a sale given an end date in the
 * product editor («زمان‌بندی») stops showing the cross on that date by itself.
 *
 * @param array<string,mixed> $course Course array from zandi_courses_data().
 * @return int
 */
function zandi_course_price_next( $course ) {
	if ( empty( $course['slug'] ) ) {
		return 0;
	}

	$product_id = zandi_course_product_id( $course['slug'] );
	$product    = $product_id ? wc_get_product( $product_id ) : false;

	if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
		return 0;
	}

	$regular = (int) $product->get_regular_price();
	$now     = (int) $product->get_price();

	return $regular > $now ? $regular : 0;
}

/**
 * Makes WooCommerce the single source of price across the whole site.
 *
 * Four templates render a price — course/hero.php, course/closing.php,
 * course/other-courses.php and the card getter in inc/content.php — and every
 * one of them reads `$course['price_toman']`. Rewriting that one key at the
 * source updates all four with no template change at all, and means the owner
 * changes a price in محصولات rather than in a PHP file.
 *
 * Prices that have no linked product keep their hard-coded value, so a course
 * page never renders «۰ تومان» while a product is still being set up.
 *
 * @param array<string,array<string,mixed>> $courses Course data.
 * @return array<string,array<string,mixed>>
 */
function zandi_woo_live_prices( $courses ) {
	/*
	 * zandi_course_price() reads zandi_courses_data() nowhere, so there is no
	 * recursion — but this filter runs on every course lookup on the page, and
	 * the guard keeps a future change from turning that into one.
	 */
	static $running = false;

	if ( $running ) {
		return $courses;
	}

	$running = true;

	foreach ( $courses as $slug => $course ) {
		$product_id = zandi_course_product_id( $slug );

		if ( ! $product_id ) {
			continue;
		}

		$courses[ $slug ]['price_toman'] = zandi_course_price( $course );

		/*
		 * A sale on the product names the coming price; without one the
		 * catalogue's own figure stands. Writing 0 over it here is what kept
		 * «قیمت جدید به‌زودی» off every page until a sale was set in wp-admin.
		 */
		$next = zandi_course_price_next( $course );

		if ( $next > 0 ) {
			$courses[ $slug ]['price_next_toman'] = $next;
		}
	}

	$running = false;

	return $courses;
}
add_filter( 'zandi_courses_data', 'zandi_woo_live_prices', 20 );

/* -------------------------------------------------------------------------
 * The admin side of the link
 * ---------------------------------------------------------------------- */

/**
 * Everything a product can be linked to, as value => label.
 *
 * The courses, then whatever else sells through the same link — the VIP, from
 * inc/vip.php. One list, read by the dropdown and by the save handler, so the
 * two cannot disagree about what is allowed.
 *
 * @return array<string,string>
 */
function zandi_course_link_options() {
	$options = array();

	foreach ( zandi_courses_raw() as $slug => $course ) {
		$label            = isset( $course['short_name'] ) ? $course['short_name'] : $slug;
		$options[ $slug ] = $label . ' (' . $slug . ')';
	}

	/**
	 * Filters what a product can be linked to.
	 *
	 * @param array<string,string> $options Value => label.
	 */
	return (array) apply_filters( 'zandi_course_link_options', $options );
}

/**
 * The course dropdown on the product editor's «عمومی» tab.
 *
 * Placed with the price fields rather than in a meta box of its own, because
 * this is part of deciding what the product *is* — and an admin setting a price
 * is the same admin who needs to say which course it belongs to.
 *
 * @return void
 */
function zandi_woo_course_field() {
	$options = array( '' => '— هیچ‌کدام (محصول معمولی) —' ) + zandi_course_link_options();

	woocommerce_wp_select(
		array(
			'id'          => zandi_course_meta_key(),
			'label'       => 'دوره‌ی مرتبط',
			'description' => 'این محصول کدوم دوره‌ی سایته؟ قیمت، دسترسی دانشجو و دکمه‌ی ثبت‌نام همه از همین وصل می‌شن.',
			'desc_tip'    => true,
			'options'     => $options,
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'zandi_woo_course_field' );

/**
 * Saves the course dropdown.
 *
 * @param int $product_id Product being saved.
 * @return void
 */
function zandi_woo_save_course_field( $product_id ) {
	$key = zandi_course_meta_key();

	/*
	 * Nonce verification is WooCommerce's job here — this fires inside
	 * WC_Meta_Box_Product_Data::save(), which has already checked it.
	 */
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$slug = isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : '';

	if ( '' === $slug || ! isset( zandi_course_link_options()[ $slug ] ) ) {
		delete_post_meta( $product_id, $key );
	} else {
		update_post_meta( $product_id, $key, $slug );
	}

	zandi_flush_course_product_map();
}
add_action( 'woocommerce_process_product_meta', 'zandi_woo_save_course_field' );

/**
 * A copy of a product starts linked to no course.
 *
 * WooCommerce's «کپی» copies every custom field, this one included, and saves
 * the copy as a draft — which the map counts. So copying the A2 product to make
 * مکالمه A2 moved main A2's page onto the copy the moment it was made, before a
 * price had been typed. The link is a decision about what a product IS, and a
 * copy has not been told yet.
 *
 * @param string[] $exclude Meta keys WooCommerce leaves off the copy.
 * @return string[]
 */
function zandi_woo_duplicate_unlinks( $exclude ) {
	$exclude[] = zandi_course_meta_key();

	return $exclude;
}
add_filter( 'woocommerce_duplicate_product_exclude_meta', 'zandi_woo_duplicate_unlinks' );

/**
 * Whether the current wp-admin screen is one where a product notice can be acted on.
 *
 * @return bool
 */
function zandi_woo_notice_screen() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return false;
	}

	$screen = get_current_screen();

	// Only where it is actionable: the products list and the WooCommerce pages.
	return $screen && in_array( $screen->id, array( 'edit-product', 'product', 'woocommerce_page_wc-settings', 'dashboard' ), true );
}

/**
 * Warns in wp-admin when more than one product is linked to the same course.
 *
 * Silent on the front end in the worst way: the newest product takes the
 * course's page and its price, and a student who bought the older one stops
 * seeing the course in their panel, because ownership is checked against the
 * product the map holds.
 *
 * @return void
 */
function zandi_woo_link_clash_notice() {
	if ( ! zandi_woo_notice_screen() ) {
		return;
	}

	$courses = zandi_courses_raw();

	foreach ( zandi_course_product_claims() as $slug => $product_ids ) {
		if ( count( $product_ids ) < 2 ) {
			continue;
		}

		$links = array();

		foreach ( $product_ids as $product_id ) {
			$links[] = sprintf( '<a href="%s">«%s»</a>', esc_url( (string) get_edit_post_link( $product_id ) ), esc_html( get_the_title( $product_id ) ) );
		}

		printf(
			'<div class="notice notice-error"><p><strong>%s</strong> %s %s</p><p>%s</p></div>',
			esc_html( 'آکادمی زندی:' ),
			esc_html( sprintf( 'بیشتر از یک محصول به «%s» وصل شده:', function_exists( 'zandi_link_label' ) ? zandi_link_label( $slug ) : ( isset( $courses[ $slug ]['short_name'] ) ? $courses[ $slug ]['short_name'] : $slug ) ) ),
			implode( '، ', $links ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each link escaped above.
			esc_html( sprintf( 'صفحه‌ی دوره قیمت %s رو نشون می‌ده، و کسی که اون یکی رو خریده این دوره رو توی پنلش نمی‌بینه. محصولی که مال این دوره نیست رو باز کن و «دوره‌ی مرتبط»ش رو درست کن.', '«' . get_the_title( $product_ids[0] ) . '»' ) )
		);
	}
}
add_action( 'admin_notices', 'zandi_woo_link_clash_notice' );

/**
 * Warns in wp-admin when a course has no product behind it.
 *
 * The whole reason the link moved off the SKU: an unlinked course fails
 * silently on the front end — the old price shows, the enrol button goes back
 * to «pending» and a student who paid stops seeing the course in their panel.
 * None of that is visible from the admin, so it is said out loud here.
 *
 * @return void
 */
function zandi_woo_unlinked_notice() {
	if ( ! zandi_woo_notice_screen() ) {
		return;
	}

	$map     = zandi_course_product_map();
	$missing = array();

	foreach ( zandi_courses_raw() as $slug => $course ) {
		/*
		 * A course that is not on sale is supposed to have no product — the
		 * warning would be permanent, and a warning that is always there is
		 * one nobody reads.
		 */
		if ( ! zandi_course_on_sale( $slug ) ) {
			continue;
		}

		if ( empty( $map[ $slug ] ) ) {
			$missing[] = isset( $course['short_name'] ) ? $course['short_name'] : $slug;
		}
	}

	if ( ! $missing ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%s</strong> %s</p><p>%s</p></div>',
		esc_html( 'آکادمی زندی:' ),
		esc_html( sprintf( 'این دوره‌ها هنوز به هیچ محصولی وصل نشدن و قابل خرید نیستن: %s.', implode( '، ', $missing ) ) ),
		esc_html( 'برای وصل کردن: محصولات ← ویرایش محصول ← بخش «اطلاعات محصول» ← تب «عمومی» ← «دوره‌ی مرتبط».' )
	);
}
add_action( 'admin_notices', 'zandi_woo_unlinked_notice' );

/* -------------------------------------------------------------------------
 * Cart and checkout on the classic templates
 *
 * WooCommerce now creates both pages holding a *block* — `wp:woocommerce/
 * checkout` — instead of the `[woocommerce_checkout]` shortcode. The block
 * renders its own React form from the Store API and honours none of the
 * server-side hooks a theme has always used: `woocommerce_checkout_fields`
 * does nothing to it. So the field reduction never applied, the account
 * details were never prefilled, and assets/css/shop.css was styling markup
 * that is never emitted — which is why checkout asked for a province and a
 * postcode before selling a video.
 *
 * WHY THIS SWAPS AT RENDER TIME AND NOT IN THE DATABASE
 *
 * The first attempt rewrote the two pages' `post_content` on admin_init,
 * guarded so it would only touch a page that was "nothing but the block". The
 * guard stripped block comments and checked the remainder was empty — and
 * WooCommerce's checkout page is not empty by that test. It ships a wrapper
 * `<div class="wp-block-woocommerce-checkout ...">` and a dozen inner blocks,
 * so the check said "this page has the owner's content in it" and skipped
 * every time. It failed safe, and silently, which is the worst combination.
 *
 * Swapping the rendered output instead has no guard to get wrong. Nothing in
 * the database changes, the pages stay exactly as WooCommerce wrote them, and
 * turning the theme off restores the block. There is no state to migrate and
 * nothing to undo.
 *
 * WHY IT HANDS BACK THE SHORTCODE AND NOT THE FORM
 *
 * Until 17 December 2026 it returned `do_shortcode()`'s output, rendered here
 * at priority 5. That ran the whole checkout through `wpautop()` at 10, which
 * a classic page never does: core runs shortcodes at 11, AFTER wpautop, and
 * `do_blocks()` at 9 only switches wpautop off when the content it is handed
 * still holds blocks — and by then it held the checkout. wpautop wrapped every
 * bit of inline output between WooCommerce's blocks in `<p>` and turned line
 * breaks into `<br>`: WooCommerce's own order-attribution stamp, the place-order
 * button, the nonce inputs, and whatever Digits and the other plugins print on
 * the checkout hooks. On a phone that was bands of empty space between the
 * billing card, the notes heading and the order summary (the owner's
 * screenshots, 17 December 2026). Returning the tag puts the page back on core's
 * own order: wpautop wraps `[woocommerce_checkout]` in a paragraph,
 * `shortcode_unautop()` takes it off again, and the form is rendered at 11,
 * exactly as on a page that held the shortcode all along.
 * ---------------------------------------------------------------------- */

/**
 * Renders the classic cart and checkout in place of the blocks.
 *
 * @param string $content Post content.
 * @return string
 */
function zandi_woo_classic_content( $content ) {
	// The main post being rendered on its own page, not an excerpt or a widget.
	if ( ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	/*
	 * is_checkout() is also true on order-received and order-pay, which are
	 * endpoints hanging off the same page. Those must keep rendering their own
	 * output — order-received is where a student lands back from the gateway.
	 */
	if ( is_checkout() && ! is_wc_endpoint_url() && has_block( 'woocommerce/checkout' ) ) {
		return '[woocommerce_checkout]';
	}

	if ( is_cart() && has_block( 'woocommerce/cart' ) ) {
		return '[woocommerce_cart]';
	}

	return $content;
}
add_filter( 'the_content', 'zandi_woo_classic_content', 5 );

/**
 * Drops the block checkout's own scripts and styles once it is not rendering.
 *
 * ~200 KB of React and Store API client that nothing on the page uses any
 * more. Left alone on the endpoints, which still render WooCommerce's markup.
 *
 * @return void
 */
function zandi_woo_drop_block_assets() {
	if ( ! function_exists( 'is_checkout' ) ) {
		return;
	}

	$classic_checkout = is_checkout() && ! is_wc_endpoint_url();

	if ( ! $classic_checkout && ! is_cart() ) {
		return;
	}

	foreach ( array( 'wc-blocks-style', 'wc-blocks-style-cart', 'wc-blocks-style-checkout', 'wc-blocks-packages-style' ) as $handle ) {
		wp_dequeue_style( $handle );
	}

	foreach ( array( 'wc-cart-block', 'wc-checkout-block', 'wc-blocks-registry', 'wc-settings' ) as $handle ) {
		wp_dequeue_script( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'zandi_woo_drop_block_assets', 100 );

/**
 * Whether a course can actually be bought right now.
 *
 * @param string $slug Course slug.
 * @return bool
 */
function zandi_course_purchasable( $slug ) {
	$product_id = zandi_course_product_id( $slug );

	if ( ! $product_id ) {
		return false;
	}

	$product = wc_get_product( $product_id );

	return $product instanceof WC_Product && $product->is_purchasable() && $product->is_in_stock();
}

/**
 * What the enrol control on a course page should offer.
 *
 * The button used to render unconditionally and post to a handler that, with no
 * product linked, redirected straight back to the same page. Nothing visible
 * happened, which reads as a broken site rather than as a course that is not on
 * sale yet — and it is the first thing anyone clicks.
 *
 * 'soon' comes first and beats everything, including a linked product: a
 * course marked `coming_soon` in the catalogue may not be bought at all — see
 * zandi_course_on_sale().
 *
 * @param string $slug Course slug.
 * @return string 'buy', 'owned', 'unavailable' or 'soon'.
 */
function zandi_course_enrol_state( $slug ) {
	if ( ! zandi_course_on_sale( $slug ) ) {
		$state = 'soon';
	} elseif ( is_user_logged_in() && zandi_student_owns_course( get_current_user_id(), $slug ) ) {
		$state = 'owned';
	} else {
		$state = zandi_course_purchasable( $slug ) ? 'buy' : 'unavailable';
	}

	/**
	 * Filters what the enrol control offers for a course.
	 *
	 * Three controls on the page read this, so it is the one place to force a
	 * state — for a staging site without products, or to test the purchasable
	 * path without a catalogue.
	 *
	 * @param string $state 'buy', 'owned', 'unavailable' or 'soon'.
	 * @param string $slug  Course slug.
	 */
	return (string) apply_filters( 'zandi_course_enrol_state', $state, $slug );
}

/**
 * The message shown after a bounced enrol attempt, if there is one.
 *
 * Read from the query string the enrol handler redirects with. Says what
 * happened instead of leaving a reloaded page to explain itself.
 *
 * @return string
 */
function zandi_enrol_notice() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display flag.
	$state = isset( $_GET['enrol'] ) ? sanitize_key( wp_unslash( $_GET['enrol'] ) ) : '';

	$messages = array(
		'pending' => 'ثبت‌نام آنلاین این دوره هنوز فعال نشده. برای ثبت‌نام از صفحه تماس پیام بده.',
		'failed'  => 'یه مشکلی توی اضافه کردن دوره پیش اومد. یک بار دیگه امتحان کن، اگر باز هم نشد از صفحه تماس بگو.',
		'expired' => 'صفحه منقضی شده بود. یک بار صفحه رو تازه کن و دوباره روی ثبت‌نام بزن.',
		'nocart'  => 'سبد خرید باز نشد. یک بار دیگه امتحان کن، اگر باز هم نشد از صفحه تماس بگو.',
		'soon'    => 'ثبت‌نام این دوره هنوز باز نشده.',
	);

	return isset( $messages[ $state ] ) ? $messages[ $state ] : '';
}

/**
 * The enrol control, wherever a course page needs one.
 *
 * There are four of these on a course page — the hero card, the syllabus, the
 * support callout and the closing block — and until now only the hero one
 * enrolled. (This said «three» until 15 September 2026; the syllabus grew one
 * and the count was never updated.)
 * The other two were `<a href="#enrol">`, which scrolled a student back to the
 * top of a page they had just read to the bottom of, and asked them to find
 * and press a second button. Every one of them now posts to the same handler,
 * so «ثبت‌نام» means enrolling from wherever it is pressed.
 *
 * One helper rather than three copies of the form: the nonce, the action name
 * and the three states have to agree, and they will not stay in agreement in
 * three places.
 *
 * @param array $course The course array from inc/courses.php.
 * @param array $args   label, class, id, `block` for a full-width control, and
 *                      `perk` — false leaves the podcast gift card out.
 * @return void
 */
function zandi_enrol_control( $course, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'label' => 'ثبت‌نام در دوره',
			'class' => '',
			'id'    => '',
			'block' => false,
			'perk'  => true,
		)
	);

	$classes = trim( 'c-btn c-btn--primary ' . ( $args['block'] ? 'c-btn--block ' : '' ) . $args['class'] );
	$id_attr = $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '"' : '';
	$state   = zandi_course_enrol_state( $course['slug'] );

	/*
	 * THE PERK ROW RIDES ALONG WITH THE CONTROL, for the same reason the
	 * control itself is one helper: there are four enrol buttons on a course
	 * page and four copies of the offer under them would not stay in agreement.
	 *
	 * Not for 'owned'. That button says «رفتن به دوره» to somebody who has
	 * already bought and already been given the days; offering them the perk a
	 * second time is the same mistake as selling them the course a second time.
	 *
	 * The wrapper is added ONLY when there is something to wrap, so a course
	 * with no perk — and every page with WooCommerce off — emits exactly the
	 * markup it emitted before this existed. That matters more than it looks:
	 * .c-syllabus__cta is `display: flex`, so a second element dropped in
	 * beside the button would sit next to it rather than under it.
	 */
	$perk = '';

	/*
	 * NOT UNDER THE HERO'S BUTTON (owner, 17 December 2026). The VIP tile sits
	 * there now, and the gift moved down to the three buttons further down the
	 * page — the syllabus, the support callout and the closing block — where
	 * somebody who read that far is deciding. `perk => false` is how the hero
	 * says so; the other three still carry it.
	 */
	if ( $args['perk'] && 'owned' !== $state && function_exists( 'zandi_podcast_perk' ) ) {
		ob_start();
		zandi_podcast_perk( $course['slug'] );
		$perk = (string) ob_get_clean();
	}

	if ( '' !== $perk ) {
		echo '<div class="c-enrol">';
	}

	if ( 'owned' === $state ) {
		// Already paid for. Selling it again is the wrong offer.
		printf(
			'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
			esc_attr( $classes ),
			esc_url( zandi_panel_url() . '#my-courses' ),
			$id_attr, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			esc_html( 'رفتن به دوره' )
		);
		return;
	}

	if ( 'soon' === $state ) {
		/*
		 * Announced, not on sale. A STATUS, NOT A BUTTON: a <p>, so it cannot
		 * be pressed, focused or posted, and there is no form on the page for
		 * anyone to submit. It takes the button's pill and size so the card
		 * does not change shape the day the course opens, and the dashed rule
		 * is what says «not yet» rather than «broken».
		 *
		 * It keeps the `id`, because the header's «ثبت نام» and every #enrol
		 * link still land here — and the answer they find is the true one.
		 */
		printf(
			'<p class="%1$s"%2$s>%3$s<span>%4$s</span></p>',
			esc_attr( trim( 'c-btn c-btn--soon ' . ( $args['block'] ? 'c-btn--block ' : '' ) . $args['class'] ) ),
			$id_attr, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			zandi_get_icon( 'clock' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed registry, escaped in inc/icons.php.
			esc_html( 'ثبت‌نام به‌زودی' )
		);

		zandi_enrol_perk_close( $perk );
		return;
	}

	if ( 'unavailable' === $state ) {
		/*
		 * No product linked, or out of stock. A submit button here would post,
		 * bounce and reload the same page, which reads as a broken site.
		 * /contact/ is the real fallback and is staffed.
		 */
		printf(
			'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
			esc_attr( $classes ),
			esc_url( zandi_support_url() ),
			$id_attr, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			esc_html( 'ثبت‌نام با هماهنگی' )
		);

		zandi_enrol_perk_close( $perk );
		return;
	}

	// Posts to the handler above, which fills the cart and goes to checkout.
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="c-enrol-form"<?php echo $id_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
		<input type="hidden" name="action" value="zandi_enrol">
		<input type="hidden" name="course" value="<?php echo esc_attr( $course['slug'] ); ?>">
		<?php wp_nonce_field( 'zandi_enrol', 'zandi_enrol_nonce' ); ?>
		<button type="submit" class="<?php echo esc_attr( $classes ); ?>"><?php echo esc_html( $args['label'] ); ?></button>
	</form>
	<?php

	zandi_enrol_perk_close( $perk );
}

/**
 * Prints the perk row and shuts the wrapper zandi_enrol_control() opened.
 *
 * A function rather than two lines repeated, because zandi_enrol_control() has
 * three exits and an unclosed `<div>` on one of them would swallow the rest of
 * the page into it. Doing nothing when there is no perk is what keeps the
 * markup byte-for-byte identical on a course that carries none.
 *
 * @param string $perk The row's markup, already built and escaped.
 * @return void
 */
function zandi_enrol_perk_close( $perk ) {
	if ( '' === $perk ) {
		return;
	}

	echo $perk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in zandi_podcast_perk().
	echo '</div>';
}

/* =========================================================================
 * 3. Enrolling
 *
 * The enrol button already exists on every course page and already posts the
 * course slug to admin-post.php — see template-parts/course/hero.php, which is
 * NOT modified. The stub handler in functions.php is unhooked and replaced, so
 * the same button now fills a cart and goes to checkout. No markup changes,
 * which is the point: the UI does not know commerce arrived.
 * ====================================================================== */

/**
 * Swaps the stub enrol handler for the real one.
 *
 * Done by unhooking rather than by editing zandi_handle_enrol(), so
 * deactivating WooCommerce restores the original behaviour untouched.
 *
 * @return void
 */
function zandi_woo_take_over_enrol() {
	remove_action( 'admin_post_nopriv_zandi_enrol', 'zandi_handle_enrol' );
	remove_action( 'admin_post_zandi_enrol', 'zandi_handle_enrol' );

	add_action( 'admin_post_nopriv_zandi_enrol', 'zandi_woo_handle_enrol' );
	add_action( 'admin_post_zandi_enrol', 'zandi_woo_handle_enrol' );
}
add_action( 'init', 'zandi_woo_take_over_enrol', 20 );

/**
 * Puts a course in the cart and sends the student to checkout.
 *
 * A course is bought once and owned forever, so the cart is emptied first:
 * two of the same course in a basket is a support ticket, not a sale.
 *
 * @return void
 */
function zandi_woo_handle_enrol() {
	$nonce = isset( $_POST['zandi_enrol_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['zandi_enrol_nonce'] ) ) : '';
	$slug  = isset( $_POST['course'] ) ? sanitize_key( wp_unslash( $_POST['course'] ) ) : '';
	$back  = zandi_get_course( $slug ) ? zandi_course_url( $slug ) : home_url( '/' );

	/**
	 * Filters where a bounced enrol attempt returns to.
	 *
	 * A course returns to its own page. Something sold through the same handler
	 * that is not a course — the VIP — says where its page is here.
	 *
	 * @param string $back URL.
	 * @param string $slug What was being bought.
	 */
	$back = (string) apply_filters( 'zandi_enrol_back_url', $back, $slug );

	if ( ! wp_verify_nonce( $nonce, 'zandi_enrol' ) ) {
		/*
		 * Usually a page cache serving a nonce minted for someone else, or one
		 * older than its 24-hour life. It used to redirect with no query string
		 * at all, which on screen was indistinguishable from the button doing
		 * nothing. Every exit below now names itself for the same reason.
		 */
		wp_safe_redirect( add_query_arg( 'enrol', 'expired', $back ) . '#enrol' );
		exit;
	}

	/*
	 * Not on sale, whatever WooCommerce says. The page offers no form for it,
	 * so this is somebody posting by hand — or a stale page from before the
	 * flag was set — and neither may reach a checkout.
	 */
	if ( zandi_get_course( $slug ) && ! zandi_course_on_sale( $slug ) ) {
		wp_safe_redirect( add_query_arg( 'enrol', 'soon', $back ) . '#enrol' );
		exit;
	}

	$product_id = zandi_course_product_id( $slug );

	// No product linked yet: behave exactly as the site did before WooCommerce.
	if ( ! $product_id || ! zandi_course_purchasable( $slug ) ) {
		/** This action is documented in functions.php */
		do_action( 'zandi_enrol_requested', $slug );

		wp_safe_redirect( add_query_arg( 'enrol', 'pending', $back ) . '#enrol' );
		exit;
	}

	// Already owned — send them to the course, not to a second payment.
	if ( is_user_logged_in() && zandi_student_owns_course( get_current_user_id(), $slug ) ) {
		wp_safe_redirect( zandi_panel_url() . '#my-courses' );
		exit;
	}

	/*
	 * THE CART IS NOT LOADED HERE BY DEFAULT.
	 *
	 * This handler runs on admin-post.php, which lives in wp-admin, so
	 * is_admin() is true — and WooCommerce initialises the session and the cart
	 * only for what it considers a frontend request:
	 *
	 *     if ( $this->is_request( 'frontend' ) ) {
	 *         $this->initialize_session();
	 *         $this->initialize_cart();
	 *     }
	 *
	 * So WC()->cart was null on every enrol, the guard below bailed out, and the
	 * redirect carried no query string — the button posted and the same page came
	 * back. It read as a broken button and was the reason nothing could be
	 * bought. wc_load_cart() is WooCommerce's own opt-in for exactly this case.
	 */
	if ( ! WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}

	if ( ! WC()->cart ) {
		wp_safe_redirect( add_query_arg( 'enrol', 'nocart', $back ) . '#enrol' );
		exit;
	}

	WC()->cart->empty_cart();
	$added = WC()->cart->add_to_cart( $product_id );

	if ( ! $added ) {
		wp_safe_redirect( add_query_arg( 'enrol', 'failed', $back ) . '#enrol' );
		exit;
	}

	/**
	 * Fires once a course is in the cart and checkout is next.
	 *
	 * @param string $slug       Course slug.
	 * @param int    $product_id Linked product ID.
	 */
	do_action( 'zandi_enrol_started', $slug, $product_id );

	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}

/* =========================================================================
 * 4. What a student owns
 *
 * zandi_student_courses() in inc/panel.php is a filtered stub returning an
 * empty array, with a TODO pointing here. The panel already knows how to draw
 * a course row and a licence block, so filling the filter is the whole job.
 * ====================================================================== */

/**
 * Order statuses that count as "paid, they own it".
 *
 * `processing` is included because a digital course is delivered immediately;
 * waiting for `completed` would leave a paying student staring at an empty
 * panel until someone clicks a button in wp-admin.
 *
 * @return array<int,string>
 */
function zandi_woo_paid_statuses() {
	/**
	 * Filters the order statuses that count as paid.
	 *
	 * A course added here becomes visible in the student's panel, so only add a
	 * status that genuinely means the money arrived.
	 *
	 * @param array<int,string> $statuses Default array( 'processing', 'completed' ).
	 */
	return (array) apply_filters( 'zandi_woo_paid_statuses', array( 'processing', 'completed' ) );
}

/**
 * What a user has paid for: product IDs, and any licence keys against them.
 *
 * One order query answers both questions, cached per request. They used to be
 * two functions issuing the identical wc_get_orders() call, and only one of
 * them cached it — so every panel load ran the query twice.
 *
 * @param int  $user_id User ID.
 * @param bool $fresh   Optional. Skip the per-request cache. The order-status
 *                      hook needs this: it runs in the same request that
 *                      changed the order, so a value read earlier in that
 *                      request describes the state before the change.
 * @return array{products:array<int,int>,licences:array<int,string>}
 */
function zandi_student_purchases( $user_id, $fresh = false ) {
	$user_id = (int) $user_id;

	$empty = array(
		'products' => array(),
		'licences' => array(),
	);

	// See the note in zandi_product_course_slug() on why this guard is here.
	if ( ! $user_id || ! zandi_woo_active() ) {
		return $empty;
	}

	static $cache = array();

	if ( ! $fresh && isset( $cache[ $user_id ] ) ) {
		return $cache[ $user_id ];
	}

	$orders = wc_get_orders(
		array(
			'customer_id' => $user_id,
			'status'      => zandi_woo_paid_statuses(),
			'limit'       => 50,
			'return'      => 'objects',
		)
	);

	$products    = array();
	$licences    = array();
	$licence_key = zandi_licence_meta_key();

	foreach ( $orders as $order ) {
		foreach ( $order->get_items() as $item ) {
			$product_id = (int) $item->get_product_id();

			if ( ! $product_id ) {
				continue;
			}

			$products[ $product_id ] = $product_id;

			$licence = $item->get_meta( $licence_key );

			if ( $licence ) {
				$licences[ $product_id ] = (string) $licence;
			}
		}
	}

	$cache[ $user_id ] = array(
		'products' => array_values( $products ),
		'licences' => $licences,
	);

	return $cache[ $user_id ];
}

/**
 * Every product ID a user has paid for.
 *
 * @param int $user_id User ID.
 * @return array<int,int> Product IDs.
 */
function zandi_student_product_ids( $user_id ) {
	$purchases = zandi_student_purchases( $user_id );

	return $purchases['products'];
}

/**
 * Whether this user has paid for this course.
 *
 * @param int    $user_id User ID.
 * @param string $slug    Course slug.
 * @return bool
 */
function zandi_student_owns_course( $user_id, $slug ) {
	$product_id = zandi_course_product_id( $slug );

	if ( $product_id && in_array( $product_id, zandi_student_product_ids( $user_id ), true ) ) {
		return true;
	}

	/*
	 * Or the VIP gives it to them — inc/vip.php. Asked second, so a course
	 * bought on its own stays owned if the VIP is refunded, and asked HERE so
	 * every door that checks ownership opens without a second code path: the
	 * enrol button says «رفتن به دوره», the shop will not sell it again, the
	 * panel lists it.
	 */
	return function_exists( 'zandi_vip_grants_course' ) && zandi_vip_grants_course( $user_id, $slug );
}

/**
 * Mirrors the courses a student owns into flat user meta.
 *
 * WHY A MIRROR AT ALL. Answering «which courses does this student own» from
 * WooCommerce means an order query per student, and the owner's students screen
 * asks it twenty times a page — plus it cannot filter or sort on the answer,
 * because the answer does not exist in a column anywhere. One `zandi_course_owned`
 * meta row per course puts it where a single primed cache read and an indexed
 * meta_query can both reach it. WooCommerce keeps `_money_spent` for exactly
 * the same reason.
 *
 * The orders stay the record. This is derived, it is rebuilt wholesale on every
 * status change rather than patched, and one student's own page reads live
 * through zandi_student_courses() — so a stale mirror can misfile a row in a
 * list, never misreport the student in front of you.
 *
 * @param int $user_id Student.
 * @return void
 */
function zandi_sync_owned_courses( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return;
	}

	$slugs = array();

	if ( zandi_woo_active() ) {
		$purchases = zandi_student_purchases( $user_id, true );
		$map       = zandi_course_product_map();

		foreach ( $purchases['products'] as $product_id ) {
			$slug = array_search( (int) $product_id, array_map( 'intval', $map ), true );

			if ( is_string( $slug ) && '' !== $slug ) {
				$slugs[] = $slug;
			}
		}

		/*
		 * A VIP owns every course in it. `vip` itself stays in the list too, so
		 * the students screen can show and filter who bought the VIP.
		 */
		if ( function_exists( 'zandi_vip_slug' ) && in_array( zandi_vip_slug(), $slugs, true ) ) {
			$slugs = array_merge( $slugs, zandi_vip_courses() );
		}
	}

	$slugs   = array_values( array_unique( $slugs ) );
	$current = get_user_meta( $user_id, 'zandi_course_owned' );
	$current = is_array( $current ) ? array_values( array_unique( array_map( 'strval', $current ) ) ) : array();

	sort( $slugs );
	sort( $current );

	if ( $slugs === $current ) {
		return;
	}

	delete_user_meta( $user_id, 'zandi_course_owned' );

	foreach ( $slugs as $slug ) {
		add_user_meta( $user_id, 'zandi_course_owned', $slug );
	}
}

/**
 * Rebuilds the mirror whenever an order's status moves.
 *
 * Every transition, not just the ones into a paid status: a refund moving an
 * order out of `completed` has to take the course off the list as surely as the
 * payment put it on.
 *
 * @param int           $order_id Order ID.
 * @param string        $from     Old status.
 * @param string        $to       New status.
 * @param WC_Order|null $order    Order object, when the hook passes one.
 * @return void
 */
function zandi_sync_owned_courses_on_order( $order_id, $from = '', $to = '', $order = null ) {
	if ( ! $order instanceof WC_Order ) {
		$order = wc_get_order( $order_id );
	}

	if ( ! $order instanceof WC_Order ) {
		return;
	}

	zandi_sync_owned_courses( $order->get_customer_id() );
}
add_action( 'woocommerce_order_status_changed', 'zandi_sync_owned_courses_on_order', 20, 4 );

/**
 * The meta key a licence is stored under on the order item.
 *
 * Nothing writes this yet. When the SpotPlayer integration lands it writes here
 * and the panel starts showing keys with no further change — see the
 * `zandi_student_registered` precedent in inc/auth.php for the same pattern.
 *
 * @return string
 */
function zandi_licence_meta_key() {
	/**
	 * Filters the order-item meta key a SpotPlayer licence is stored under.
	 *
	 * Point this at whatever the SpotPlayer plugin writes and the panel starts
	 * showing its keys with no other change.
	 *
	 * @param string $key Meta key. Default '_zandi_spotplayer_licence'.
	 */
	return (string) apply_filters( 'zandi_licence_meta_key', '_zandi_spotplayer_licence' );
}

/**
 * Fills «دوره‌های من» from paid orders.
 *
 * Returns the exact shape zandi_student_courses() documents: title, level,
 * url, licence, player.
 *
 * @param array<int,array<string,string>> $courses Existing value.
 * @param int                             $user_id User ID.
 * @return array<int,array<string,string>>
 */
function zandi_woo_student_courses( $courses, $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return $courses;
	}

	$purchases = zandi_student_purchases( $user_id );
	$owned     = $purchases['products'];

	if ( ! $owned ) {
		return $courses;
	}

	$licences = $purchases['licences'];

	/*
	 * THE VIP. One product that owns five courses under one licence — see
	 * inc/vip.php. A course it covers is listed like any other, with the VIP's
	 * product as where its licence comes from, and without the course's own
	 * thirty podcast days: the VIP's six months are the podcast it bought, and
	 * a card promising thirty more would be untrue.
	 */
	$vip_product = function_exists( 'zandi_vip_product_id' ) ? zandi_vip_product_id() : 0;
	$is_vip      = $vip_product && in_array( $vip_product, $owned, true );

	foreach ( zandi_courses_raw() as $slug => $course ) {
		$product_id = zandi_course_product_id( $slug );
		$direct     = $product_id && in_array( $product_id, $owned, true );
		$in_vip     = $is_vip && zandi_vip_includes( $slug );

		if ( ! $direct && ! $in_vip ) {
			continue;
		}

		// Where the licence can come from, best first.
		$licence_from = array();

		if ( $direct ) {
			$licence_from[] = $product_id;
		}

		if ( $in_vip ) {
			$licence_from[] = $vip_product;
		}

		$licence = '';

		foreach ( $licence_from as $source ) {
			if ( ! empty( $licences[ $source ] ) ) {
				$licence = $licences[ $source ];
				break;
			}
		}

		$courses[] = array(
			// The panel template ignores `slug`; the SpotPlayer bridge in
			// section 10 needs it to find the product a licence belongs to.
			'slug'         => $slug,
			'title'        => isset( $course['short_name'] ) ? $course['short_name'] : $course['title'],
			'level'        => isset( $course['level'] ) ? $course['level'] : '',
			'url'          => zandi_course_url( $slug ),

			/*
			 * The class's own study group — files and exercises. Only owners
			 * reach this array, which is the point: the link is not on any
			 * public page, so it is not an open invitation.
			 */
			'group'        => zandi_course_group_url( $slug ),

			/*
			 * The bundle, resolved here rather than in the template, so the
			 * partial reads one shape and does not have to know that the gift
			 * is a number in the catalogue. Zero for a course that carries no
			 * gift, and the panel draws nothing.
			 */
			'podcast_days' => $direct && function_exists( 'zandi_course_podcast_days' ) ? zandi_course_podcast_days( $slug ) : 0,

			// Part of the student's VIP — for the panel's VIP badge.
			'vip'          => $in_vip,

			// Products whose licence opens this course, best first. Read by
			// the SpotPlayer bridge in section 10.
			'licence_from' => $licence_from,

			'licence'      => $licence,
			/**
			 * Filters the player/download URL shown beside a course in the panel.
			 *
			 * Empty by default — the panel hides the link rather than showing a
			 * dead one. The SpotPlayer integration fills this in.
			 *
			 * @param string $url     Default ''.
			 * @param string $slug    Course slug.
			 * @param int    $user_id Student's user ID.
			 */
			'player'       => (string) apply_filters( 'zandi_spotplayer_url', '', $slug, $user_id ),
		);
	}

	return $courses;
}
add_filter( 'zandi_student_courses', 'zandi_woo_student_courses', 10, 2 );

/* =========================================================================
 * 5. One account, not two
 *
 * The site already has accounts: inc/auth.php puts them at /login/, /register/
 * and /panel/, keyed on the mobile number, with Digits owning the form.
 * WooCommerce ships a second set at /my-account/. Two login pages on one site
 * is how a student ends up with two accounts and one of them holding the
 * order — so WooCommerce's are redirected onto the theme's throughout.
 * ====================================================================== */

/**
 * Sends WooCommerce's account URLs at the theme's own pages.
 *
 * `/my-account/` itself is not deleted — WooCommerce needs the page to exist
 * for endpoints like order-received to resolve — it is redirected.
 *
 * @return void
 */
function zandi_woo_redirect_account() {
	if ( is_admin() || wp_doing_ajax() || ! function_exists( 'is_account_page' ) ) {
		return;
	}

	if ( ! is_account_page() ) {
		return;
	}

	/*
	 * Endpoints must keep working. order-received is the payment return URL —
	 * redirecting it would strand a student who has just paid — and
	 * lost-password is the one account screen the theme has no replacement for.
	 */
	if ( zandi_woo_is_kept_endpoint() ) {
		return;
	}

	if ( is_user_logged_in() ) {
		wp_safe_redirect( zandi_panel_url() );
		exit;
	}

	wp_safe_redirect( zandi_login_url( zandi_panel_url() ) );
	exit;
}
add_action( 'template_redirect', 'zandi_woo_redirect_account', 5 );

/**
 * Whether the current account view is one the theme leaves alone.
 *
 * @return bool
 */
function zandi_woo_is_kept_endpoint() {
	/**
	 * Filters the WooCommerce account endpoints the theme does not redirect.
	 *
	 * order-received is the gateway's return URL and order-pay is its retry URL
	 * — redirecting either strands a student mid-payment. lost-password is the
	 * one account screen the theme has no replacement for.
	 *
	 * @param array<int,string> $endpoints Endpoint slugs left alone.
	 */
	$kept = (array) apply_filters(
		'zandi_woo_kept_endpoints',
		array( 'order-received', 'lost-password', 'view-order', 'order-pay' )
	);

	foreach ( $kept as $endpoint ) {
		if ( is_wc_endpoint_url( $endpoint ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Points every «حساب کاربری» link WooCommerce prints at the panel.
 *
 * @param string $url  Page URL.
 * @param int    $page Page ID.
 * @return string
 */
function zandi_woo_account_permalink( $url, $page ) {
	$account_id = (int) wc_get_page_id( 'myaccount' );

	if ( $account_id && (int) $page === $account_id ) {
		return zandi_panel_url();
	}

	return $url;
}
add_filter( 'woocommerce_get_page_permalink', 'zandi_woo_account_permalink', 10, 2 );

/**
 * After checkout, «حساب کاربری من» should mean the panel.
 *
 * @param string $url Default URL.
 * @return string
 */
function zandi_woo_login_redirect( $url ) {
	/*
	 * It used to return the panel unconditionally, throwing away the URL
	 * WooCommerce had worked out — which on this site is usually the checkout a
	 * student was halfway through. The panel is the right DEFAULT, not the right
	 * answer: zandi_auth_redirect_target() honours an explicit destination or
	 * the address remembered on the way in, and falls back to the panel when
	 * there is neither.
	 *
	 * zandi_is_destination() rather than a bare safety check, so a homepage
	 * WooCommerce hands over is treated as nothing asked for — the same rule as
	 * zandi_login_redirect(), and the same reason.
	 */
	if ( zandi_is_destination( $url ) ) {
		return zandi_safe_destination( $url );
	}

	return zandi_auth_redirect_target( zandi_panel_url() );
}
add_filter( 'woocommerce_login_redirect', 'zandi_woo_login_redirect', 10, 1 );

/**
 * Remembers the checkout while a signed-out visitor is looking at it.
 *
 * The capture in inc/auth.php fires when somebody REACHES /login/, which covers
 * every link the theme draws. It cannot cover the one thing the theme does not
 * control: Digits can sign a visitor in from a popup, without ever navigating
 * to an auth page, so there is no arrival to capture and no redirect_to
 * anywhere. Recording the address while they are still standing on the checkout
 * closes that hole — by the time the popup returns them, the intent is already
 * set and zandi_resume_intent() takes them back.
 *
 * @return void
 */
function zandi_woo_remember_checkout() {
	if ( is_user_logged_in() || is_admin() || wp_doing_ajax() || ! function_exists( 'is_checkout' ) ) {
		return;
	}

	if ( ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
		return;
	}

	zandi_remember_intent( wc_get_checkout_url() );
}
add_action( 'template_redirect', 'zandi_woo_remember_checkout', 4 );
add_filter( 'woocommerce_registration_redirect', 'zandi_woo_login_redirect', 10, 1 );

/**
 * Whether checkout is refusing to serve this visitor until they sign in.
 *
 * True when guest checkout is off, account creation at checkout is off, and
 * nobody is signed in — the state WooCommerce answers with a single sentence
 * and no form at all.
 *
 * @return bool
 */
function zandi_woo_checkout_needs_login() {
	if ( is_user_logged_in() || ! function_exists( 'WC' ) ) {
		return false;
	}

	$checkout = WC()->checkout();

	return $checkout && ! $checkout->is_registration_enabled() && $checkout->is_registration_required();
}

/**
 * Suppresses WooCommerce's bare «برای پرداخت باید وارد شوید.»
 *
 * form-checkout.php prints that message through esc_html(), so the filter
 * cannot return markup — a link or a button would arrive as visible tags. It
 * is emptied here and replaced by zandi_woo_checkout_gate() below, which runs
 * on an earlier hook and can print whatever it likes.
 *
 * @return string
 */
function zandi_woo_no_login_message() {
	return '';
}
add_filter( 'woocommerce_checkout_must_be_logged_in_message', 'zandi_woo_no_login_message' );

/**
 * What a signed-out visitor sees where the checkout form would be.
 *
 * Two states, because they are two different people. Someone who already has
 * an account needs one link. Someone who does not has just picked a course,
 * been told to sign in, and been given nothing to sign up with — so the
 * account they need is the first thing on the page, not a footnote.
 *
 * Both routes carry `redirect_to`, which zandi_auth_redirect_target() reads and
 * validates, so signing in or signing up returns to checkout with the cart
 * still filled rather than dropping them on the panel.
 *
 * @return void
 */
function zandi_woo_checkout_gate() {
	if ( is_user_logged_in() ) {
		return;
	}

	$checkout_url = wc_get_checkout_url();
	$login_url    = zandi_login_url( $checkout_url );
	$register_url = add_query_arg( 'redirect_to', rawurlencode( $checkout_url ), zandi_register_url() );

	// Guest checkout is on: the form is below, so this is only a shortcut.
	if ( ! zandi_woo_checkout_needs_login() ) {
		?>
		<p class="woo-login-hint">
			<?php echo esc_html( 'قبلاً حساب ساختی؟' ); ?>
			<a href="<?php echo esc_url( $login_url ); ?>"><?php echo esc_html( 'وارد شو' ); ?></a>
		</p>
		<?php
		return;
	}
	?>

	<div class="woo-gate">
		<h2 class="woo-gate__title">برای پرداخت باید وارد بشی</h2>

		<p class="woo-gate__body">
			دوره‌ات توی سبد محفوظه. حساب می‌سازی تا بعد از پرداخت، دوره و لایسنست همیشه توی پنل خودت باشه —
			فقط با شماره موبایل، بدون رمز عبور.
		</p>

		<div class="woo-gate__actions">
			<?php
			zandi_button(
				array(
					'label' => 'ثبت‌نام',
					'url'   => $register_url,
					'size'  => 'md',
				)
			);

			zandi_button(
				array(
					'label'   => 'ورود',
					'url'     => $login_url,
					'variant' => 'secondary',
					'size'    => 'md',
				)
			);
			?>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_before_checkout_form', 'zandi_woo_checkout_gate', 5 );

/**
 * Suppresses WooCommerce's own login and coupon prompts at checkout.
 *
 * Its login form is a third auth surface, on a different trust model to Digits.
 * The link added above replaces it. Its coupon prompt is a link that opens a
 * form hidden with an inline `display:none` — with scripts not yet run it does
 * nothing — so inc/coupons.php puts a field in the order summary instead.
 *
 * @return void
 */
function zandi_woo_strip_checkout_prompts() {
	remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10 );
	remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
}
add_action( 'init', 'zandi_woo_strip_checkout_prompts' );

/**
 * Cuts checkout down to what a digital course actually needs.
 *
 * WooCommerce's default billing block asks for company, country, province,
 * city, street address, apartment and postcode. Not one of them is used: the
 * product is virtual, shipping is off, and nothing is ever posted to anybody.
 * Asking a student to type an address before paying for a video course is a
 * form of friction with nothing on the other side of it.
 *
 * What is left is name, mobile and email — and for a signed-in student every
 * one of those is already known, so the form is a confirmation rather than an
 * interrogation.
 *
 * The mobile stays required. It is the join key between the account, the order
 * and the SpotPlayer licence — see zandi_user_phone() in inc/auth.php — and an
 * order without it cannot be matched to a student later.
 *
 * Email becomes optional. Sign-in is phone-only by design (Digits, no SMTP yet)
 * so a real student may genuinely not have one on file, and WooCommerce's
 * default would stop them at the last step of a purchase over a field the site
 * never promised to collect.
 *
 * @param array<string,mixed> $fields Checkout fields.
 * @return array<string,mixed>
 */
function zandi_woo_checkout_fields( $fields ) {
	/**
	 * Filters the billing fields removed from checkout.
	 *
	 * Add `billing_email` here to drop it too, or return an empty array to get
	 * WooCommerce's full address block back.
	 *
	 * @param array<int,string> $remove Field keys to unset.
	 */
	$remove = (array) apply_filters(
		'zandi_woo_checkout_remove_fields',
		array(
			'billing_company',
			'billing_country',
			'billing_state',
			'billing_city',
			'billing_address_1',
			'billing_address_2',
			'billing_postcode',
		)
	);

	foreach ( $remove as $key ) {
		unset( $fields['billing'][ $key ] );
	}

	// Nothing is shipped, so the whole block goes with it.
	$fields['shipping'] = array();

	/*
	 * «توضیحات سفارش» is a free-text box for delivery instructions. There is
	 * no delivery, and it was rendering as a second column beside four fields,
	 * which is most of why checkout looked lopsided. Support happens in
	 * Telegram, which the page already says. Removing the field is not enough
	 * on its own: see zandi_woo_no_order_notes().
	 */
	unset( $fields['order']['order_comments'] );

	if ( isset( $fields['billing']['billing_phone'] ) ) {
		$fields['billing']['billing_phone']['required'] = true;
		$fields['billing']['billing_phone']['priority'] = 30;
		$fields['billing']['billing_phone']['label']    = 'شماره موبایل';
	}

	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['required'] = false;
		$fields['billing']['billing_email']['priority'] = 40;
		/*
		 * Just «ایمیل»: WooCommerce adds «(اختیاری)» itself to a field that is
		 * not required, and with it written here too the label read «ایمیل
		 * (اختیاری) (اختیاری)».
		 */
		$fields['billing']['billing_email']['label']    = 'ایمیل';
	}

	return zandi_woo_prefill_checkout( $fields );
}
add_filter( 'woocommerce_checkout_fields', 'zandi_woo_checkout_fields', 20 );

/**
 * Switches WooCommerce's order-notes block off, heading and frame included.
 *
 * zandi_woo_checkout_fields() removes the notes field, but the template that
 * prints it decides separately whether to print its «توضیحات تکمیلی» heading
 * and its wrapper. Up to WooCommerce 11.1 it asked this filter, not whether
 * any field was left, so with the field gone the page still showed the heading
 * over an empty card (the owner's screenshot, 17 December 2026). From 11.2 the
 * template prints nothing once the field is gone; this covers the older ones,
 * and shop.css hides the block if anything still prints it with no field in it.
 *
 * @return bool
 */
function zandi_woo_no_order_notes() {
	return false;
}
add_filter( 'woocommerce_enable_order_notes_field', 'zandi_woo_no_order_notes', 20 );

/**
 * Fills the remaining fields in from the signed-in student's account.
 *
 * @param array<string,mixed> $fields Checkout fields.
 * @return array<string,mixed>
 */
function zandi_woo_prefill_checkout( $fields ) {
	if ( ! is_user_logged_in() ) {
		return $fields;
	}

	$user  = wp_get_current_user();
	$phone = function_exists( 'zandi_user_phone' ) ? zandi_user_phone( $user->ID ) : '';

	$known = array(
		'billing_phone'      => $phone,
		'billing_email'      => $user->user_email,
		'billing_first_name' => $user->first_name ? $user->first_name : $user->display_name,
		'billing_last_name'  => $user->last_name,
	);

	foreach ( $known as $key => $value ) {
		if ( '' !== $value && isset( $fields['billing'][ $key ] ) ) {
			$fields['billing'][ $key ]['default'] = $value;
		}
	}

	return $fields;
}

/**
 * Keeps the order's phone number authoritative.
 *
 * A student can edit the checkout field, and an order whose phone does not
 * match the account is one the SpotPlayer licence cannot be traced back to.
 * The account's number wins.
 *
 * @param int $order_id Order being created.
 * @return void
 */
function zandi_woo_lock_order_phone( $order_id ) {
	if ( ! is_user_logged_in() || ! function_exists( 'zandi_user_phone' ) ) {
		return;
	}

	$phone = zandi_user_phone( get_current_user_id() );
	$order = wc_get_order( $order_id );

	if ( ! $phone || ! $order instanceof WC_Order || $order->get_billing_phone() === $phone ) {
		return;
	}

	$order->set_billing_phone( $phone );
	$order->save();
}
add_action( 'woocommerce_checkout_order_created', 'zandi_woo_lock_order_phone' );

/* =========================================================================
 * 6. Stripping the shop out of the shop
 *
 * Requirement by requirement: reviews, shipping, coupons, weights, related
 * products, sorting, result counts, the sidebar, the gallery. A course is a
 * video library, not a parcel.
 * ====================================================================== */

/**
 * Removes the furniture of a general store.
 *
 * @return void
 */
function zandi_woo_declutter() {
	/*
	 * The content wrappers. WooCommerce prints
	 * `<div id="primary"><main id="main" class="site-main">` here, and
	 * woocommerce.php in the theme root already supplies both — a second
	 * `id="main"` is invalid and breaks the skip link in header.php, which
	 * targets exactly that ID.
	 *
	 * This was two empty template overrides in woocommerce/global/. Unhooking
	 * is the same result with no files to fall out of step with a WooCommerce
	 * release.
	 */
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

	// Sidebar: the archive is a three-card grid, there is nothing to filter.
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

	// Sorting and «نمایش ۱–۳ از ۳ نتیجه» — noise on a catalogue of three.
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );

	// Breadcrumbs: the theme prints its own via zandi_breadcrumb().
	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

	/*
	 * The archive title. woocommerce.php in the theme root already prints
	 * `<h1 class="page-hero__title">دوره‌ها</h1>` in the page hero, and
	 * woocommerce_page_title() prints WooCommerce's own <h1> a few hundred
	 * pixels below it — two <h1>s on the same document, both saying the same
	 * word. The theme's is the one inside the hero the visitor actually sees,
	 * so WooCommerce's goes.
	 *
	 * A filter rather than remove_action(): woocommerce_page_title() is called
	 * directly from archive-product.php, not hooked, so unhooking it does
	 * nothing. `woocommerce_show_page_title` is the switch that template reads.
	 */
	add_filter( 'woocommerce_show_page_title', '__return_false' );

	// Related and upsell rows: unstyled card grids that break the page rhythm.
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );

	// Reviews and the meta row (SKU, category, tags).
	remove_action( 'woocommerce_after_single_product_summary', 'comments_template', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

	// The cart's cross-sell row.
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display', 10 );
}
add_action( 'init', 'zandi_woo_declutter' );

/*
 * Reviews are switched off in two places because one is not enough: the tab
 * filter hides the UI, and comments_open() stops a review being posted by any
 * route that bypasses it.
 */
add_filter( 'woocommerce_product_tabs', 'zandi_woo_review_tab' );
add_filter( 'comments_open', 'zandi_woo_comments_open', 20, 2 );

/**
 * Drops the reviews tab, and the additional-information tab with it.
 *
 * Additional information is where weight and dimensions surface. A course has
 * neither, so the tab is either empty or wrong.
 *
 * @param array<string,mixed> $tabs Product tabs.
 * @return array<string,mixed>
 */
function zandi_woo_review_tab( $tabs ) {
	unset( $tabs['reviews'], $tabs['additional_information'] );

	return $tabs;
}

/**
 * Closes comments on products.
 *
 * @param bool $open    Whether comments are open.
 * @param int  $post_id Post ID.
 * @return bool
 */
function zandi_woo_comments_open( $open, $post_id ) {
	return 'product' === get_post_type( $post_id ) ? false : $open;
}

/**
 * Hides shipping, weight and dimension fields in the product editor.
 *
 * Cosmetic but worth it: every one of them is a field the owner might fill in
 * by accident, and a shipped course is a refund.
 *
 * @param array<string,mixed> $tabs Product data tabs.
 * @return array<string,mixed>
 */
function zandi_woo_product_data_tabs( $tabs ) {
	unset( $tabs['shipping'], $tabs['linked_product'] );

	return $tabs;
}
add_filter( 'woocommerce_product_data_tabs', 'zandi_woo_product_data_tabs' );

/*
 * Shipping off at the source. WordPress ships __return_false for exactly this,
 * so there is no reason for the theme to carry its own copy of it.
 */
add_filter( 'woocommerce_cart_needs_shipping', '__return_false' );
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );
add_filter( 'woocommerce_product_needs_shipping', '__return_false' );

/**
 * Discount codes follow WooCommerce's own switch.
 *
 * They were forced off here until 17 December 2026, when the owner asked for
 * them: nothing in the theme had ever rendered a field to type one into.
 * inc/coupons.php renders it now, so the on/off switch is WooCommerce's —
 * ووکامرس ← پیکربندی ← همگانی ← «فعال کردن کدهای تخفیف».
 *
 * @param bool $enabled WooCommerce's setting.
 * @return bool
 */
function zandi_woo_coupons_enabled( $enabled = true ) {
	/**
	 * Filters whether discount codes are available at checkout.
	 *
	 * @param bool $enabled WooCommerce's own setting.
	 */
	return (bool) apply_filters( 'zandi_woo_coupons', (bool) $enabled );
}
add_filter( 'woocommerce_coupons_enabled', 'zandi_woo_coupons_enabled' );

/**
 * Every course is digital: virtual, downloadable, no stock to count.
 *
 * Set on the fly rather than trusted to the product editor, so a course cannot
 * be accidentally saved as a physical item that then asks for an address.
 *
 * @param bool       $virtual Whether the product is virtual.
 * @param WC_Product $product Product.
 * @return bool
 */
function zandi_woo_force_virtual( $virtual, $product ) {
	return zandi_product_course_slug( $product ) ? true : $virtual;
}
add_filter( 'woocommerce_product_is_virtual', 'zandi_woo_force_virtual', 10, 2 );

/**
 * Removes the "Sale!" flash.
 *
 * A red starburst over a course card is the single most shop-like element
 * WooCommerce ships.
 *
 * @return void
 */
function zandi_woo_no_sale_flash() {
	remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
}
add_action( 'init', 'zandi_woo_no_sale_flash' );

/**
 * Quantity is always one — a course is bought once.
 *
 * @return array<string,int>
 */
function zandi_woo_quantity_one() {
	return array(
		'min_value'   => 1,
		'max_value'   => 1,
		'input_value' => 1,
	);
}
add_filter( 'woocommerce_quantity_input_args', 'zandi_woo_quantity_one', 10, 1 );

/**
 * Stops the same course being bought twice.
 *
 * @param bool       $purchasable Whether the product can be bought.
 * @param WC_Product $product     Product.
 * @return bool
 */
function zandi_woo_block_repurchase( $purchasable, $product ) {
	if ( ! is_user_logged_in() ) {
		return $purchasable;
	}

	$slug = zandi_product_course_slug( $product );

	if ( $slug && zandi_student_owns_course( get_current_user_id(), $slug ) ) {
		return false;
	}

	return $purchasable;
}
add_filter( 'woocommerce_is_purchasable', 'zandi_woo_block_repurchase', 10, 2 );

/**
 * Stops a course that is not on sale being bought through WooCommerce itself.
 *
 * The course page never offers it, but the page is not the only door: a product
 * linked to the course has its own page and a card on /shop/, and both sell
 * whatever WooCommerce thinks is purchasable. Linking the product early — to
 * have it ready for launch day — must not open the shop a day early.
 *
 * @param bool       $purchasable Whether the product can be bought.
 * @param WC_Product $product     Product.
 * @return bool
 */
function zandi_woo_block_unreleased( $purchasable, $product ) {
	/*
	 * The link is read straight off the product rather than through
	 * zandi_product_course_slug(), which checks it against zandi_courses_raw().
	 * This runs for every cart item on `wp_loaded`, before anything else on the
	 * page has read the catalogue, and a raw read first would leave the page's
	 * prices hard-coded instead of live — see zandi_course_on_sale().
	 */
	$product_id = $product instanceof WC_Product ? (int) $product->get_id() : (int) $product;
	$slug       = $product_id ? (string) get_post_meta( $product_id, zandi_course_meta_key(), true ) : '';

	if ( '' !== $slug && isset( zandi_courses_data()[ $slug ] ) && ! zandi_course_on_sale( $slug ) ) {
		return false;
	}

	return $purchasable;
}
add_filter( 'woocommerce_is_purchasable', 'zandi_woo_block_unreleased', 10, 2 );

/* =========================================================================
 * 7. Performance
 *
 * WooCommerce enqueues its stylesheets and its cart-fragments script on every
 * page of the site by default. On a homepage with no cart on it that is three
 * stylesheets and an admin-ajax request per visit, for nothing.
 * ====================================================================== */

/**
 * Whether the current request is a WooCommerce page at all.
 *
 * @return bool
 */
function zandi_is_woo_page() {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}

	return is_woocommerce() || is_cart() || is_checkout() || is_account_page();
}

/**
 * Drops WooCommerce's own styles and scripts everywhere they are not needed.
 *
 * The theme restyles WooCommerce from its own tokens, so `woocommerce-general`
 * is dead weight even on shop pages — but `woocommerce-layout` and
 * `woocommerce-smallscreen` are left in place there, because they carry the
 * responsive table behaviour the cart depends on.
 *
 * @return void
 */
function zandi_woo_trim_assets() {
	/*
	 * All three go, everywhere, including on the shop pages themselves.
	 *
	 * `woocommerce-layout` used to be kept on checkout for its responsive
	 * tables, and it cost more than it gave: it floats `.col-1` and `.col-2`
	 * inside `#customer_details` and nothing clears them, so the container
	 * collapsed to no height. That is what put a screen and a half of blank
	 * space between the billing fields and the order summary, and squeezed the
	 * inputs into a narrow strip. assets/css/shop.css lays both out with grid
	 * instead, which needs no clearing and mirrors itself in RTL.
	 */
	wp_dequeue_style( 'woocommerce-general' );
	wp_dequeue_style( 'woocommerce-layout' );
	wp_dequeue_style( 'woocommerce-smallscreen' );

	if ( zandi_is_woo_page() ) {
		return;
	}

	wp_dequeue_style( 'wc-blocks-style' );

	wp_dequeue_script( 'wc-cart-fragments' );
	wp_dequeue_script( 'woocommerce' );
	wp_dequeue_script( 'wc-add-to-cart' );

	// select2 is only ever needed by the country dropdown at checkout.
	wp_dequeue_style( 'select2' );
	wp_dequeue_script( 'select2' );
	wp_dequeue_script( 'selectWoo' );
}
add_action( 'wp_enqueue_scripts', 'zandi_woo_trim_assets', 99 );

/**
 * Drops WooCommerce's Order Attribution tracking from the front end.
 *
 * Added in WooCommerce 8.5. It loads `sourcebuster.js` plus its own initialiser
 * on EVERY page of the site — not just the shop — to record where a visitor
 * came from before they bought, and writes a family of `sbjs_*` cookies from
 * JavaScript to keep that between page views.
 *
 * Two reasons it is removed here rather than left alone:
 *
 *   1. It is bytes and a cookie write on every single page view, including the
 *      homepage, for a last-click attribution report. This academy sells three
 *      courses to people who arrive from Instagram and Telegram; the owner
 *      already knows where they come from.
 *   2. The `sbjs_*` cookies are a known page-cache irritant. A cache that is
 *      configured to vary on — or bypass for — unrecognised cookies stops
 *      serving cached HTML once they exist, which is the failure mode where a
 *      cache plugin is installed, looks enabled, and changes nothing.
 *
 * THIS TURNS A FEATURE OFF, so it is worth being plain about the trade: with
 * this active, WooCommerce orders record their origin as «نامشخص» rather than
 * naming the referrer. If that report is ever wanted, one line brings it back:
 *
 *     add_filter( 'zandi_trim_order_attribution', '__return_false' );
 *
 * The tidier fix is WooCommerce's own switch, which also stops the PHP side
 * loading: ووکامرس ← تنظیمات ← پیشرفته ← ویژگی‌ها, untick «Order Attribution».
 * This function is the belt to that pair of braces, and is harmless when the
 * setting is already off — the handles simply are not in the queue.
 *
 * Matched by handle rather than by `src` substring: these two are WooCommerce
 * core's own registered names, not a third-party directory that might be
 * renamed between builds.
 *
 * @return void
 */
function zandi_woo_trim_order_attribution() {
	if ( is_admin() || ! apply_filters( 'zandi_trim_order_attribution', true ) ) {
		return;
	}

	wp_dequeue_script( 'sourcebuster-js' );
	wp_dequeue_script( 'wc-order-attribution' );
}
add_action( 'wp_enqueue_scripts', 'zandi_woo_trim_order_attribution', 99 );

/*
 * There was a zandi_woo_trim_head() here unhooking wc_gallery_noscript from
 * wp_head. Its docblock claimed to remove the generator tag and the block
 * styles, and it did neither — and the unhook itself was a no-op, because
 * WooCommerce only prints that <noscript> when the gallery features are
 * declared, which zandi_woo_setup() deliberately does not do.
 */

/* =========================================================================
 * 8. Chrome
 * ====================================================================== */

/**
 * Loads the shop stylesheet, and only on pages that need it.
 *
 * Depends on zandi-style and zandi-rtl exactly as panel.css does, so the
 * cascade order is the same on every page of the site.
 *
 * @return void
 */
function zandi_woo_assets() {
	if ( ! zandi_is_woo_page() ) {
		return;
	}

	wp_enqueue_style(
		'zandi-shop',
		get_theme_file_uri( 'assets/css/shop.css' ),
		array( 'zandi-style', 'zandi-rtl' ),
		zandi_asset_version( 'assets/css/shop.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'zandi_woo_assets', 20 );

/**
 * Adds a body class so the shop styles can scope themselves.
 *
 * `shop-page` mirrors `panel-page` and `course-page`; nothing in shop.css is
 * written without it.
 *
 * @param array<int,string> $classes Body classes.
 * @return array<int,string>
 */
function zandi_woo_body_class( $classes ) {
	if ( zandi_is_woo_page() ) {
		$classes[] = 'shop-page';
	}

	return $classes;
}
add_filter( 'body_class', 'zandi_woo_body_class' );

/**
 * The number of course cards per row on the archive.
 *
 * @return int
 */
function zandi_woo_columns() {
	return 3;
}
add_filter( 'loop_shop_columns', 'zandi_woo_columns' );

/**
 * Prices in Persian digits, matching zandi_price_toman() everywhere else.
 *
 * WooCommerce formats with Latin numerals; every other price on this site is
 * localised by zandi_fa_digits(). Two numbering systems on one page is the
 * exact bug the ss01 note in CLAUDE.md warns about.
 *
 * Front end only. wc_price() is also what wp-admin renders order totals,
 * reports and the product editor with, and an admin reading ۸٬۹۷۰٬۰۰۰ in the
 * orders list — or a script parsing it — is worse off than one reading Latin
 * numerals.
 *
 * @param string $formatted Formatted price HTML.
 * @return string
 */
function zandi_woo_persian_price( $formatted ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $formatted;
	}

	/*
	 * zandi_fa_digits() is a blind str_replace over every 0-9 in the string,
	 * and what arrives here is HTML, not a number. The Persian WooCommerce
	 * plugin emits «تومان» as numeric character references — `&#x62A;&#x648;…`
	 * — so localising the digits inside them turned `&#x62A;` into `&#x۶۲A;`,
	 * which is not a valid entity, and the browser printed the raw text. The
	 * price read `&#x62A;&#x648;&#x645;&#x627;&#x646;;۸.۹۷۰.۰۰۰`.
	 *
	 * Splitting on entities and tags first means only the text between them is
	 * touched, which is the only part that holds a real number.
	 */
	$parts = preg_split(
		'/(&[#a-zA-Z0-9]+;|<[^>]*>)/',
		$formatted,
		-1,
		PREG_SPLIT_DELIM_CAPTURE
	);

	if ( ! is_array( $parts ) ) {
		return $formatted;
	}

	foreach ( $parts as $index => $part ) {
		// Odd indices are the captured delimiters — entities and tags.
		if ( 0 === $index % 2 ) {
			$parts[ $index ] = zandi_fa_digits( $part );
		}
	}

	return implode( '', $parts );
}
add_filter( 'wc_price', 'zandi_woo_persian_price', 20, 1 );

/**
 * A course on sale shows the coming price the way the course page does.
 *
 * WooCommerce's own sale markup is `<del>old</del> <ins>new</ins>` — a «was»
 * price. For the owner's price rise the struck number is the price that is
 * coming, not one anybody paid, so on the shop card and the product page it
 * gets the same «قیمت جدید به‌زودی:» line as the course page. Products that are
 * not linked to a course keep WooCommerce's markup.
 *
 * @param string     $html    Price HTML.
 * @param WC_Product $product The product.
 * @return string
 */
function zandi_woo_course_sale_price_html( $html, $product ) {
	if ( ( is_admin() && ! wp_doing_ajax() ) || ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
		return $html;
	}

	$slug = (string) $product->get_meta( '_zandi_course' );

	if ( '' === $slug || ! zandi_get_course( $slug ) ) {
		return $html;
	}

	$regular = (int) $product->get_regular_price();
	$now     = (int) $product->get_price();

	if ( $regular <= $now ) {
		return $html;
	}

	return '<span class="course-card__price-now">' . wc_price( $now ) . '</span>' . zandi_price_next_markup( $regular, 'c-price-next--shop', 'span' );
}
add_filter( 'woocommerce_get_price_html', 'zandi_woo_course_sale_price_html', 20, 2 );

/* =========================================================================
 * 9. Seams for what comes next
 *
 * Nothing below runs. They exist so the ZarinPal and SpotPlayer work has a
 * documented place to attach, rather than being wired into whichever file is
 * open at the time.
 * ====================================================================== */

/**
 * Fires when an order is paid for and the student owns the course.
 *
 * This is where SpotPlayer licence generation belongs:
 *
 *     add_action( 'zandi_course_purchased', function ( $order, $slug, $phone ) {
 *         $licence = my_spotplayer_create_licence( $slug, $phone );
 *         // store it on the order item under zandi_licence_meta_key()
 *     }, 10, 3 );
 *
 * The phone number is passed because it is the join key the SpotPlayer plugin
 * keys its licences to — see inc/auth.php.
 *
 * @param WC_Order $order Order.
 * @return void
 */
function zandi_woo_announce_purchase( $order ) {
	$order = is_numeric( $order ) ? wc_get_order( $order ) : $order;

	if ( ! $order instanceof WC_Order ) {
		return;
	}

	$user_id = (int) $order->get_customer_id();
	$phone   = function_exists( 'zandi_user_phone' ) && $user_id ? zandi_user_phone( $user_id ) : $order->get_billing_phone();

	foreach ( $order->get_items() as $item ) {
		$slug = zandi_product_course_slug( $item->get_product_id() );

		if ( ! $slug ) {
			continue;
		}

		/**
		 * Fires once per purchased course, after payment.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $slug  Course slug.
		 * @param string   $phone Student's mobile number.
		 */
		do_action( 'zandi_course_purchased', $order, $slug, $phone );
	}
}
add_action( 'woocommerce_order_status_processing', 'zandi_woo_announce_purchase' );
add_action( 'woocommerce_order_status_completed', 'zandi_woo_announce_purchase' );

/**
 * Says where the licence will appear, on the page the gateway returns to.
 *
 * The licence is created by a background job rather than during this request —
 * that is what stopped the return page hanging while the SpotPlayer API was
 * called — so for a few seconds after paying there is a real order and no key
 * yet. Without a word about it, the student is left on a receipt that mentions
 * no licence and has to guess whether the purchase worked.
 *
 * Only printed for an order that actually contains a course, so a future order
 * of something else does not promise a licence that is never coming.
 *
 * @param int $order_id Order ID.
 * @return void
 */
function zandi_woo_thankyou_licence_note( $order_id ) {
	$order = wc_get_order( $order_id );

	if ( ! $order instanceof WC_Order ) {
		return;
	}

	$has_course = false;

	foreach ( $order->get_items() as $item ) {
		$product_id = $item->get_product_id();

		if ( zandi_product_course_slug( $product_id ) || ( function_exists( 'zandi_product_is_vip' ) && zandi_product_is_vip( $product_id ) ) ) {
			$has_course = true;
			break;
		}
	}

	if ( ! $has_course ) {
		return;
	}

	$note = (string) apply_filters(
		'zandi_woo_licence_note',
		'کلید لایسنس و لینک دانلود پلیر تا چند دقیقه دیگه توی پنل شما ظاهر می‌شه.'
	);

	/*
	 * The bundle, in the same paragraph rather than in a box of its own. This
	 * is a receipt, and a student reads it once — two notices stacked on it is
	 * two things to skip past. The line is empty for an order whose courses
	 * carry no gift, and empty is the whole difference: nothing is promised
	 * that section 3 of inc/podcast.php will not actually have granted.
	 */
	$gift = function_exists( 'zandi_podcast_gift_receipt_line' ) ? zandi_podcast_gift_receipt_line( $order ) : '';

	// The VIP says what it opened, in the same paragraph — inc/vip.php.
	$vip  = function_exists( 'zandi_vip_receipt_line' ) ? zandi_vip_receipt_line( $order ) : '';
	$gift = trim( $vip . ' ' . $gift );

	printf(
		'<p class="woocommerce-info zandi-licence-note">%s%s <a href="%s">%s</a></p>',
		esc_html( $note ),
		'' === $gift ? '' : ' ' . esc_html( $gift ),
		esc_url( zandi_panel_url() ),
		esc_html( 'رفتن به پنل من' )
	);
}
add_action( 'woocommerce_thankyou', 'zandi_woo_thankyou_licence_note', 5 );

/* =========================================================================
 * 10. The Zandi SpotPlayer Integration plugin
 *
 * The plugin is a separate, self-contained piece of software: it talks to the
 * SpotPlayer API, stores licences in its own table, and exposes them through
 * global helper functions. The theme does not reach into it — it asks.
 *
 * TWO SYSTEMS THAT LOOK LIKE ONE, AND ARE NOT
 *
 * Both the theme and the plugin map a WooCommerce product to a "course", and
 * they are NOT the same mapping and must not be merged:
 *
 *   theme   `_zandi_course`                  product -> 'a1'  (a page on this
 *                                            site, its copy, its price)
 *   plugin  `_zandi_spotplayer_course_id`    product -> SpotPlayer's own course
 *                                            ID (a video library over there)
 *
 * One product carries both. Setting one does not set the other.
 *
 * WHERE THE LICENCE APPEARS
 *
 * The plugin registers a WooCommerce My Account endpoint of its own
 * (`/my-account/my-courses/`). This theme redirects every account page to
 * /panel/ — see zandi_woo_redirect_account() and the note above it — so that
 * endpoint is unreachable by design, and that is the right outcome: there is
 * one place a student looks for their courses, and it is the panel.
 *
 * What that costs is the wiring below. The panel fills its licence and player
 * fields from order-item meta, which the plugin never writes — it writes to its
 * own table. Without this bridge the panel would show a course with an empty
 * licence block forever, and nothing would say why.
 * ====================================================================== */

/**
 * Whether the SpotPlayer plugin is installed and exposing its helpers.
 *
 * Checked on the helper rather than on a class, because the helper is the
 * documented public surface — the namespaced classes are its internals.
 *
 * @return bool
 */
function zandi_spotplayer_active() {
	return function_exists( 'zandi_spotplayer_get_user_licenses' );
}

/**
 * Fills the panel's licence and player fields from the plugin.
 *
 * Runs after zandi_woo_student_courses() has decided *which* courses a student
 * owns — that stays the theme's answer, based on paid orders — and only
 * supplies the two fields the plugin is the authority on.
 *
 * A licence that is still pending is deliberately left blank: the panel hides
 * an empty licence block, which is better than showing a student a key that
 * does not work yet.
 *
 * @param array<int,array<string,string>> $courses Courses from the theme.
 * @param int                             $user_id Student's user ID.
 * @return array<int,array<string,string>>
 */
function zandi_spotplayer_fill_licences( $courses, $user_id ) {
	if ( ! $courses || ! zandi_spotplayer_active() ) {
		return $courses;
	}

	$licences = zandi_spotplayer_licences_by_product( (int) $user_id );

	if ( ! $licences ) {
		return $courses;
	}

	foreach ( $courses as $index => $course ) {
		if ( empty( $course['slug'] ) ) {
			continue;
		}

		/*
		 * `licence_from` lists the products whose licence opens this course,
		 * best first — the course's own, then the VIP's. A course in a VIP has
		 * no licence of its own; the one VIP licence opens all five.
		 */
		$sources = ! empty( $course['licence_from'] ) ? (array) $course['licence_from'] : array( zandi_course_product_id( $course['slug'] ) );
		$licence = null;

		foreach ( $sources as $product_id ) {
			if ( $product_id && ! empty( $licences[ (int) $product_id ] ) ) {
				$licence = $licences[ (int) $product_id ];
				break;
			}
		}

		if ( ! $licence ) {
			continue;
		}

		$courses[ $index ]['licence'] = $licence['code'];
		$courses[ $index ]['player']  = $licence['download'];
	}

	return $courses;
}
add_filter( 'zandi_student_courses', 'zandi_spotplayer_fill_licences', 20, 2 );

/**
 * The plugin's licences for a user, flattened and keyed by product ID.
 *
 * @param int $user_id Student's user ID.
 * @return array<int,array{code:string,download:string}>
 */
function zandi_spotplayer_licences_by_product( $user_id ) {
	if ( ! $user_id || ! zandi_spotplayer_active() ) {
		return array();
	}

	static $cache = array();

	if ( isset( $cache[ $user_id ] ) ) {
		return $cache[ $user_id ];
	}

	$out = array();

	foreach ( zandi_spotplayer_get_user_licenses( $user_id ) as $licence ) {
		$product_id = (int) $licence->product_id;

		if ( ! $product_id ) {
			continue;
		}

		/*
		 * Only an active licence is shown. `is_active()` is the plugin's own
		 * test, so a status it adds later is honoured without a change here.
		 */
		if ( method_exists( $licence, 'is_active' ) && ! $licence->is_active() ) {
			continue;
		}

		$download = isset( $licence->download_url ) ? (string) $licence->download_url : '';

		/*
		 * SpotPlayer returns `url` as a bare path — `/5e07…/91d0…/` — so what
		 * the plugin stored is not linkable on its own. Joining it here rather
		 * than at storage time means the host stays a setting, not a value
		 * baked into every row.
		 */
		if ( '' !== $download && ! preg_match( '#^https?://#i', $download ) ) {
			$download = zandi_spotplayer_dl_host() . '/' . ltrim( $download, '/' );
		}

		$out[ $product_id ] = array(
			// display_code() prefers the activation code and falls back to the key.
			'code'     => method_exists( $licence, 'display_code' ) ? (string) $licence->display_code() : (string) $licence->license_key,
			'download' => $download,
		);
	}

	$cache[ $user_id ] = $out;

	return $out;
}

/* -------------------------------------------------------------------------
 * Speaking SpotPlayer's actual schema
 *
 * The plugin builds its request body from a flat map of field names, which is
 * the right design for an API whose shape is unknown. SpotPlayer's is not flat:
 *
 *     {
 *       "course":    ["5d2ee35bcddc092a304ae5eb"],   <- an ARRAY
 *       "name":      "customer",
 *       "watermark": { "texts": [ { "text": "09121112266" } ] }
 *     }
 *
 * `course` as a bare string and `watermark` as a bare string are both rejected,
 * and no combination of field names in the settings screen can express either.
 * The plugin documents `zandi_spotplayer_license_request_payload` for exactly
 * this, so the reshaping happens here rather than by editing the plugin — which
 * would be undone by its next update.
 *
 * Reference: https://spotplayer.ir/help/api/docs
 * ---------------------------------------------------------------------- */

/**
 * SpotPlayer course IDs from what a product's field holds.
 *
 * One ID for a course; several for the VIP. Separated by commas — the Persian
 * «،» too, because a Persian keyboard types that one — semicolons or white
 * space, and duplicates dropped, so a careless paste still makes a valid list.
 *
 * @param string $value The field's text.
 * @return array<int,string>
 */
function zandi_spotplayer_course_ids( $value ) {
	$parts = preg_split( '/[\s,;،]+/u', (string) $value, -1, PREG_SPLIT_NO_EMPTY );

	return array_values( array_unique( array_map( 'trim', (array) $parts ) ) );
}

/**
 * Rewrites the outgoing payload into the shape SpotPlayer documents.
 *
 * @param array<string,mixed> $payload   Payload the plugin assembled.
 * @param array<string,mixed> $canonical Pre-mapping values, before renaming.
 * @param object              $customer  Buyer identity.
 * @return array<string,mixed>
 */
function zandi_spotplayer_shape_payload( $payload, $canonical, $customer = null ) {
	$course_id = isset( $canonical['course_id'] ) ? (string) $canonical['course_id'] : '';

	if ( '' === $course_id ) {
		return $payload;
	}

	/*
	 * The field is a list, and the VIP is why it is not always a list of one:
	 * its product's SpotPlayer field holds every course ID it opens, separated
	 * by commas, and SpotPlayer makes ONE licence that plays them all.
	 */
	$payload['course'] = zandi_spotplayer_course_ids( $course_id );

	/*
	 * The watermark is what deters re-uploads, so it is the mobile number —
	 * the same number that is the account, the order and the licence's join
	 * key. SpotPlayer's own WooCommerce plugin uses it for the same reason.
	 */
	$watermark = '';

	if ( isset( $canonical['phone'] ) && '' !== $canonical['phone'] ) {
		$watermark = (string) $canonical['phone'];
	} elseif ( isset( $canonical['watermark'] ) ) {
		$watermark = (string) $canonical['watermark'];
	}

	if ( '' !== $watermark ) {
		$payload['watermark'] = array(
			'texts' => array(
				array( 'text' => $watermark ),
			),
		);
	}

	if ( isset( $canonical['name'] ) && '' !== $canonical['name'] ) {
		$payload['name'] = (string) $canonical['name'];
	}

	/*
	 * `payload` comes back as a GET parameter when a student is sent from the
	 * player to the course's support page, so the order ID is the useful thing
	 * to put in it — it identifies the purchase without a lookup.
	 */
	if ( ! empty( $canonical['reference'] ) ) {
		$payload['payload'] = (string) $canonical['reference'];
	}

	// Fields the flat map may have sent that SpotPlayer does not accept.
	unset( $payload['course_id'], $payload['device_count'], $payload['reference'] );

	return $payload;
}
add_filter( 'zandi_spotplayer_license_request_payload', 'zandi_spotplayer_shape_payload', 10, 3 );

/**
 * The host that serves a licence's video-download page.
 *
 * SpotPlayer returns `url` as a path with no domain — `/5e07…/91d0…/` — so it
 * has to be joined to a host before it can be a link. Filterable because the
 * docs allow parking your own domain on it with a CNAME.
 *
 * @return string
 */
function zandi_spotplayer_dl_host() {
	/**
	 * Filters the SpotPlayer download host.
	 *
	 * @param string $host Default 'https://dl.spotplayer.ir'.
	 */
	return (string) apply_filters( 'zandi_spotplayer_dl_host', 'https://dl.spotplayer.ir' );
}

/* -------------------------------------------------------------------------
 * The ZarinPal trust seal
 * ---------------------------------------------------------------------- */

/**
 * Whether ZarinPal is installed and switched on.
 *
 * Checked against the enabled gateways rather than the plugin's existence: a
 * gateway present but disabled cannot take a payment, and a payment seal on a
 * site that cannot take payment is the one kind of trust mark that costs trust
 * instead of building it.
 *
 * @return bool
 */
function zandi_zarinpal_active() {
	static $active = null;

	if ( null !== $active ) {
		return $active;
	}

	$active = false;

	if ( ! zandi_woo_active() || ! function_exists( 'WC' ) ) {
		return $active;
	}

	$gateways = WC()->payment_gateways();

	if ( ! $gateways ) {
		return $active;
	}

	/*
	 * payment_gateways(), not get_available_payment_gateways().
	 *
	 * They are not the same list and the difference is why this badge never
	 * appeared on the homepage. `get_available_payment_gateways()` runs each
	 * gateway's is_available(), which for a payment gateway is a question about
	 * the *current cart* — most return false when the cart is empty, the total
	 * is zero or the currency does not match. On the front page there is no
	 * cart, so the list came back without ZarinPal and the seal was dropped from
	 * exactly the page it exists to reassure.
	 *
	 * The question this function is actually asking — and what its own docblock
	 * always claimed — is whether the shop owner has switched the gateway on.
	 * That is `enabled`, and it does not depend on the cart. It is also cheaper:
	 * is_available() is skipped entirely.
	 */
	foreach ( $gateways->payment_gateways() as $id => $gateway ) {
		/*
		 * Matched case-insensitively, against the class name as well as the id,
		 * and on 'zpal' as well as 'zarinpal'.
		 *
		 * The official plugin registers itself as `WC_ZPal` — that is both the
		 * class and the gateway id. A case-sensitive search for 'zarinpal',
		 * which is what this used to do, therefore never matched anything, and
		 * the seal could not appear no matter how the gateway was configured.
		 * Other builds of the plugin use ids like `zarinpal` or `wc_zarinpal`,
		 * so both spellings are checked.
		 */
		$needle = (string) $id . ' ' . get_class( $gateway );

		if ( false === stripos( $needle, 'zarinpal' ) && false === stripos( $needle, 'zpal' ) ) {
			continue;
		}

		if ( isset( $gateway->enabled ) && 'yes' === $gateway->enabled ) {
			$active = true;
			break;
		}
	}

	return $active;
}

/**
 * Adds the ZarinPal seal to the footer's trust slot.
 *
 * ZarinPal's own snippet ships an inline `<style>` block setting `margin:auto`
 * and a fixed `width: 80px`. That is dropped — the size and placement belong to
 * assets/css, next to every other footer rule, not in a string pasted from a
 * settings screen. The `id` is kept exactly as it is, because their script
 * writes into it by that name.
 *
 * `defer` used to be added here, reasoning that a synchronous third-party
 * script in the footer of every page is a cost worth avoiding. It has been
 * removed, because it is a good argument for a script this is not.
 *
 * ZarinPal's documented snippet has no `defer`, and the shape of it — a bare
 * <script> nested inside the very div its output is meant to land in — is the
 * signature of a `document.write()` badge. A deferred script's document.write()
 * is discarded by every browser, with a console warning and nothing drawn. So
 * `defer` was a plausible way to have broken this without any error to see,
 * which is exactly what LiteSpeed's lazy load did to the eNamad seal.
 *
 * Following a vendor's snippet as published is the lesson from that. The cost
 * is bounded: the tag sits at the very end of the document, so the only thing
 * it can block is the last few bytes of the footer.
 *
 * The three data attributes are ours, not ZarinPal's, and they exist because
 * LiteSpeed is active. Load JS Deferred, JS Combine and JS Delayed would each
 * reintroduce the failure this function just removed; these opt the tag out of
 * all three. WP Rocket and Perfmatters honour the same names.
 *
 * ZarinPal's snippet also ships an inline <style> setting `margin:auto` and
 * `width:80px`. That is still dropped — sizing belongs in assets/css beside
 * every other footer rule, not in a string pasted from a settings screen. The
 * `id` is kept exactly as published, because their script writes into it.
 *
 * @param array<string,string> $badges Existing badges.
 * @return array<string,string>
 */
function zandi_woo_zarinpal_badge( $badges ) {
	if ( ! zandi_zarinpal_active() ) {
		return $badges;
	}

	$badges['zarinpal'] = '<div id="zarinpal"><script src="https://www.zarinpal.com/webservice/TrustCode" data-no-optimize="1" data-no-defer="1" data-no-delay="1"></script></div>';

	return $badges;
}
add_filter( 'zandi_trust_badges', 'zandi_woo_zarinpal_badge' );
