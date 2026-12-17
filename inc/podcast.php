<?php
/**
 * پادکست Bonjour Monjour — selling it, and remembering who paid.
 *
 * WHAT THIS FILE OWNS, AND WHAT IT DELIBERATELY DOES NOT
 *
 * It owns the /podcast/ route, the copy, the link between a WooCommerce product
 * and a number of days, and the answer to one question: until when is this
 * student allowed inside the Telegram group? It does not own the group. A bot
 * on a German host does that, because an Iranian server cannot reach
 * api.telegram.org — measured on 11 September 2026, cURL error 7, connection
 * refused. This file tells the bot; the bot acts.
 *
 * WHY THE SITE PUSHES AND IS NEVER ASKED
 *
 * The obvious design is the other way round: the bot receives a join request and
 * asks the site whether that person has paid. It cannot. zandiacademy.com
 * answers 503 to requests from datacentre addresses — measured three times, and
 * the bot's host is a datacentre. The site can reach the bot, though (404 in
 * 1.5s, which is the bot's deliberate answer to a request with no key), so every
 * fact travels outward from here and the bot keeps its own copy.
 *
 * That has a consequence worth stating plainly: the bot enforces from a copy, so
 * it keeps removing expired members even while the site is unreachable, and the
 * site keeps selling even while the bot is down. Neither can take the other out.
 *
 * WHY EXPIRY IS DERIVED AND NOT STORED
 *
 * `zandi_podcast_expires` is a mirror, like `zandi_course_owned` before it — the
 * orders are the record. Walking them in date order reproduces the expiry
 * exactly, because each renewal extends from whichever is later, the moment it
 * was paid or the date already owed:
 *
 *     expiry = 0
 *     for each paid order, oldest first:
 *         expiry = max( paid_at, expiry ) + days
 *
 * So a refund recomputes correctly, a replayed sync is a no-op, and nothing
 * drifts. The one thing orders cannot express is a subscription that predates
 * the website — the ~70 people already in the group from the AradBot era — so
 * those get a manual floor in a second meta key, and the effective date is
 * whichever of the two is later. The floor is additional, never a replacement:
 * it can extend a date, never shorten one somebody paid for.
 *
 * SECRETS
 *
 * The shared key lives in wp-config.php as ZANDI_BOT_SECRET and never in this
 * repository. Without it the bridge is inert and says so in wp-admin rather than
 * failing quietly.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================
 * 1. The route
 *
 * Announced on 29 October 2026: «پادکست» is in the menu and the page may be
 * indexed. Until then it was unlinked on purpose, exactly like /placement/ —
 * no menu item, noindex, tested by the owner at its URL.
 * ====================================================================== */

/**
 * The slug the podcast page answers on.
 *
 * @return string
 */
function zandi_podcast_slug() {
	return (string) apply_filters( 'zandi_podcast_slug', 'podcast' );
}

/**
 * Whether the current request is the podcast page.
 *
 * @return bool
 */
function zandi_is_podcast() {
	return (bool) get_query_var( 'zandi_podcast' );
}

/**
 * The canonical URL of the podcast page.
 *
 * Falls back to a query string when permalinks are «ساده», for the same reason
 * every other route helper here does: without it the link 404s at the web
 * server before PHP has a chance to answer.
 *
 * @return string
 */
function zandi_podcast_url() {
	return zandi_pretty_permalinks()
		? home_url( '/' . zandi_podcast_slug() . '/' )
		: home_url( '/?zandi_podcast=1' );
}

/**
 * Whether the page is still hidden from search engines.
 *
 * False since 29 October 2026, when the owner put «پادکست» in the menu — a page
 * in the main menu that tells search engines to stay away is a contradiction.
 * It was true while the page was under review and unlinked. /free-podcast/
 * follows this by default, and the sitemap lists the page only while it is false.
 *
 * @return bool
 */
function zandi_podcast_noindex() {
	return (bool) apply_filters( 'zandi_podcast_noindex', false );
}

/* =========================================================================
 * 2. The product
 *
 * A plan is a WooCommerce product carrying a number of days. The number is the
 * link, not the title and not the SKU: a title is edited for marketing reasons
 * and a SKU can be cleared in one click, and either would silently change what
 * somebody's money buys.
 * ====================================================================== */

/**
 * The post meta key holding a product's days of access.
 *
 * @return string
 */
function zandi_podcast_days_meta_key() {
	return (string) apply_filters( 'zandi_podcast_days_meta_key', '_zandi_podcast_days' );
}

/**
 * How many days of podcast access a product grants, or 0 if it is not one.
 *
 * @param WC_Product|int $product Product or ID.
 * @return int
 */
function zandi_podcast_product_days( $product ) {
	$id = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : (int) $product;

	if ( ! $id ) {
		return 0;
	}

	return max( 0, (int) get_post_meta( $id, zandi_podcast_days_meta_key(), true ) );
}

/**
 * The plans as they are quoted, for a site with no products wired up yet.
 *
 * These are the prices the owner confirmed in writing on 11 September 2026, in
 * تومان. They are the fallback only: once a product carries a price, the
 * product wins, because the shop is what actually charges the card and a page
 * quoting a different number from the checkout is worse than no page.
 *
 * There is no 12-month plan because the owner has not set one. Do not invent a
 * price for it.
 *
 * THE SIX-MONTH NOTE IS NOT «کمترین هزینه برای هر ماه», and that is arithmetic
 * rather than wording. At these prices six months works out at ۳۳۱٬۶۶۷ a month
 * and three months at ۳۳۰٬۰۰۰ — the three-month plan is the cheaper one per
 * month, by a little. The page carried the claim anyway until 11 September
 * 2026. What IS true of six months is the largest total saving against buying
 * monthly (۳٬۵۴۰٬۰۰۰ − ۱٬۹۹۰٬۰۰۰), so that is what it says now. If the prices
 * change, check the claim again before trusting it; this is also why the cards
 * print no «per month» column.
 *
 * @return array<int,array<string,mixed>>
 */
function zandi_podcast_plans() {
	return apply_filters(
		'zandi_podcast_plans',
		array(
			array(
				'key'         => 'm1',
				'label'       => 'یک ماهه',
				'days'        => 30,
				'price_toman' => 590000,
				'note'        => '',
			),
			/*
			 * `featured` marks the one card the page lifts, and this is the
			 * plan that earns it on the arithmetic rather than on a hunch: at
			 * these prices three months works out at ۳۳۰٬۰۰۰ a month against
			 * ۵۹۰٬۰۰۰ for one and ۳۳۱٬۶۶۷ for six, so it really is the lowest
			 * monthly cost on offer. The tag says only that. If the prices
			 * change, check which plan it belongs on before moving it.
			 */
			array(
				'key'         => 'm3',
				'label'       => 'سه ماهه',
				'days'        => 90,
				'price_toman' => 990000,
				'note'        => 'از سه بار خرید ماهانه به‌صرفه‌تره',
				'featured'    => true,
			),
			array(
				'key'         => 'm6',
				'label'       => 'شش ماهه',
				'days'        => 180,
				'price_toman' => 1990000,
				'note'        => 'بیشترین صرفه‌جویی نسبت به خرید ماهانه',
			),
		)
	);
}

/**
 * The product that sells a given number of days, if one exists.
 *
 * Memoised per request: the plan list is rendered twice on the page and once
 * more in the panel, and this would otherwise be a meta query each time.
 *
 * @param int $days Days of access.
 * @return int Product ID, or 0.
 */
function zandi_podcast_product_for_days( $days ) {
	static $map = null;

	if ( null === $map ) {
		$map = array();

		if ( function_exists( 'wc_get_products' ) ) {
			/*
			 * meta_query with EXISTS, not a bare meta_key. WC_Product_Query
			 * does not treat a lone meta_key as a filter, so the query came
			 * back with the first twenty products in the shop regardless of
			 * whether they were podcast plans — harmless while the shop is
			 * small, and quietly wrong the moment there are more than twenty
			 * products and the plans are not among the first of them.
			 */
			$products = wc_get_products(
				array(
					'status'     => 'publish',
					'limit'      => 20,
					'return'     => 'objects',
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded and memoised.
						array(
							'key'     => zandi_podcast_days_meta_key(),
							'compare' => 'EXISTS',
						),
					),
				)
			);

			foreach ( (array) $products as $product ) {
				/*
				 * The VIP is never a plan, even if somebody typed days into
				 * its field: its 180 would take the six-month plan's button
				 * on this page. wp-admin warns about it — inc/vip.php.
				 */
				if ( function_exists( 'zandi_product_is_vip' ) && zandi_product_is_vip( $product ) ) {
					continue;
				}

				$product_days = zandi_podcast_product_days( $product );

				if ( $product_days ) {
					$map[ $product_days ] = (int) $product->get_id();
				}
			}
		}
	}

	return isset( $map[ (int) $days ] ) ? (int) $map[ (int) $days ] : 0;
}

/**
 * A plan's price, preferring what the shop will actually charge.
 *
 * @param array<string,mixed> $plan One row from zandi_podcast_plans().
 * @return int Price in تومان.
 */
function zandi_podcast_plan_price( $plan ) {
	$product_id = zandi_podcast_product_for_days( $plan['days'] );

	if ( $product_id && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $product_id );

		if ( $product && '' !== $product->get_price() ) {
			return (int) round( (float) $product->get_price() );
		}
	}

	return (int) $plan['price_toman'];
}

/**
 * Where a plan's button goes.
 *
 * STRAIGHT TO CHECKOUT, NOT TO THE CART. A course button has always taken the
 * student to payment in one step, and landing on a basket instead is a screen
 * that asks «are you sure?» after they have already decided — the commonest
 * place a digital sale is lost.
 *
 * The trick is that `add-to-cart` is a query argument WooCommerce honours on
 * ANY front-end request, not only on the cart page. Pointing it at the checkout
 * URL adds the product and renders payment in the same load. That keeps the
 * markup a plain link, so the plan cards need no form and no nonce, and the
 * page's own templates do not have to know how the shop works.
 *
 * No product means the contact page: a button that leads nowhere is worse than
 * an honest «بپرس».
 *
 * @param array<string,mixed> $plan One row from zandi_podcast_plans().
 * @return string
 */
function zandi_podcast_plan_url( $plan ) {
	$product_id = zandi_podcast_product_for_days( $plan['days'] );

	if ( $product_id && function_exists( 'wc_get_checkout_url' ) ) {
		return add_query_arg( 'add-to-cart', $product_id, wc_get_checkout_url() );
	}

	return zandi_support_url();
}

/**
 * One plan in the basket, never two, and never two of one.
 *
 * A GET `add-to-cart` does not clear what is already there, so clicking three
 * plans in turn would arrive at checkout asking for all three, and clicking one
 * twice would ask for sixty days at double the price. Both are support tickets
 * rather than sales.
 *
 * The course flow solves this by emptying the cart inside its own POST handler.
 * There is no handler here — the button is a link, deliberately — so the
 * tidying happens after WooCommerce has added the item instead. Same outcome,
 * and the plan cards stay plain markup.
 *
 * Anything already in the basket goes too. That is the site's established
 * behaviour: zandi_woo_handle_enrol() empties the cart before adding a course,
 * because one thing at a time is how this shop sells.
 *
 * @param string $cart_key   Key of the item just added.
 * @param int    $product_id Product added.
 * @return void
 */
function zandi_podcast_solo_cart( $cart_key, $product_id ) {
	if ( ! zandi_podcast_product_days( $product_id ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}

	foreach ( array_keys( WC()->cart->get_cart() ) as $key ) {
		if ( $key !== $cart_key ) {
			WC()->cart->remove_cart_item( $key );
		}
	}

	WC()->cart->set_quantity( $cart_key, 1, false );
}
add_action( 'woocommerce_add_to_cart', 'zandi_podcast_solo_cart', 20, 2 );

/**
 * Whether any plan can actually be bought right now.
 *
 * @return bool
 */
function zandi_podcast_purchasable() {
	foreach ( zandi_podcast_plans() as $plan ) {
		if ( zandi_podcast_product_for_days( $plan['days'] ) ) {
			return true;
		}
	}

	return false;
}

/* =========================================================================
 * 3. Entitlement
 * ====================================================================== */

/**
 * The user meta key mirroring the expiry date.
 *
 * @return string
 */
function zandi_podcast_expires_meta_key() {
	return 'zandi_podcast_expires';
}

/**
 * The user meta key holding a hand-entered floor under the expiry date.
 *
 * For the members who were already in the group before the site sold anything.
 * It can only ever extend an expiry, never cut one short — see
 * zandi_podcast_compute_expiry().
 *
 * @return string
 */
function zandi_podcast_manual_meta_key() {
	return 'zandi_podcast_manual_until';
}

/**
 * The user meta key holding when a free gift of days was given.
 *
 * The signup gift from /free-podcast/ — see inc/free-podcast.php, which is the
 * only code that writes it. It lives here, beside the expiry, because this file
 * is what turns it into access; the page only decides who deserves it.
 *
 * @return string
 */
function zandi_podcast_gift_at_meta_key() {
	return 'zandi_podcast_gift_at';
}

/**
 * The user meta key holding how many days that gift was worth.
 *
 * STORED, NOT RECOMPUTED FROM THE OFFER. The offer's length is a filter the
 * owner may change for a promotion next month; a gift already given is a fact
 * about the day it was given, and must not grow or shrink after the event.
 *
 * @return string
 */
function zandi_podcast_gift_days_meta_key() {
	return 'zandi_podcast_gift_days';
}

/**
 * Records a gift of days on an account, once.
 *
 * Idempotent on purpose: an account holds at most one gift, and a second call
 * — a plugin firing user_register twice, a retried request — changes nothing
 * and reports false. The caller syncs afterwards; this only writes the record.
 *
 * @param int $user_id Student.
 * @param int $days    Days granted.
 * @param int $at      When. Defaults to now.
 * @return bool Whether a gift was recorded.
 */
function zandi_podcast_record_gift( $user_id, $days, $at = 0 ) {
	$user_id = (int) $user_id;
	$days    = (int) $days;

	if ( ! $user_id || $days < 1 || zandi_podcast_gift_grant( $user_id ) ) {
		return false;
	}

	update_user_meta( $user_id, zandi_podcast_gift_days_meta_key(), $days );
	update_user_meta( $user_id, zandi_podcast_gift_at_meta_key(), $at ? (int) $at : time() );

	return true;
}

/**
 * The gift on an account as a grant the stacking rule understands, or null.
 *
 * @param int $user_id Student.
 * @return array{paid_at:int,days:int}|null
 */
function zandi_podcast_gift_grant( $user_id ) {
	$at   = (int) get_user_meta( (int) $user_id, zandi_podcast_gift_at_meta_key(), true );
	$days = (int) get_user_meta( (int) $user_id, zandi_podcast_gift_days_meta_key(), true );

	return ( $at > 0 && $days > 0 ) ? array( 'paid_at' => $at, 'days' => $days ) : null;
}

/**
 * How long after expiry somebody is still let in.
 *
 * A day, at the owner's choice. It costs nothing — the sweep compares one
 * number — and it turns «I was thrown out» into «I was reminded», which is the
 * difference between a renewal and a complaint.
 *
 * @return int Seconds.
 */
function zandi_podcast_grace() {
	return (int) apply_filters( 'zandi_podcast_grace', DAY_IN_SECONDS );
}

/**
 * The stacking rule, on its own so it can be proved.
 *
 * Each grant extends from whichever is later: the moment it was paid, or the
 * date already owed. That single line is what makes early renewal add to a
 * subscription instead of burning the remainder of it, and it is the piece most
 * worth having a test for — the failure mode is silently short-changing
 * somebody who renewed early, which nobody notices until they complain.
 *
 * @param array<int,array{paid_at:int,days:int}> $grants Oldest first.
 * @return int Unix timestamp, 0 for none.
 */
function zandi_podcast_stack( $grants ) {
	$expiry = 0;

	foreach ( (array) $grants as $grant ) {
		$days = max( 0, (int) ( $grant['days'] ?? 0 ) );

		if ( ! $days ) {
			continue;
		}

		$start  = max( (int) ( $grant['paid_at'] ?? 0 ), $expiry );
		$expiry = $start + ( $days * DAY_IN_SECONDS );
	}

	return $expiry;
}

/**
 * Grants in the order the stacking rule needs: oldest first.
 *
 * @param array<int,array{paid_at:int,days:int}> $grants Grants, any order.
 * @return array<int,array{paid_at:int,days:int}>
 */
function zandi_podcast_sort_grants( $grants ) {
	$grants = array_values( (array) $grants );

	usort(
		$grants,
		function ( $a, $b ) {
			return (int) ( $a['paid_at'] ?? 0 ) <=> (int) ( $b['paid_at'] ?? 0 );
		}
	);

	return $grants;
}

/**
 * How many days of podcast access one line of an order is worth.
 *
 * Pulled out of zandi_podcast_compute_expiry() so the arithmetic can be proved
 * without a shop: the loop around it needs WooCommerce, real orders and a real
 * catalogue, and this needs nothing but two product meta reads. It is also now
 * the only place that knows a line can be worth days for two different reasons,
 * which is the part that would otherwise drift.
 *
 * TWO WAYS A LINE GRANTS DAYS, AND THEY ADD RATHER THAN COMPETE:
 *
 *   a plan   — a product carrying `_zandi_podcast_days`. Its days are what was
 *              bought, so quantity multiplies them: two six-month plans in one
 *              order is a year, and rounding that down to six months would be
 *              taking somebody's money for nothing.
 *
 *   a course — a product linked to a course that carries `podcast_days` in the
 *              catalogue. The gift is attached to the COURSE, not to the number
 *              of copies of it, so quantity does NOT multiply here. It cannot
 *              arise anyway — zandi_woo_quantity_one() pins a course to one and
 *              zandi_woo_block_repurchase() stops a second purchase — but the
 *              day one of those is relaxed, the gift should not quietly double.
 *
 * They are summed rather than short-circuited so that a product which is
 * somehow both stays honest. No such product exists today, and «no such product
 * exists» is exactly the assumption that stops being true without anybody
 * editing this file.
 *
 * @param int $product_id Product on the order line.
 * @param int $quantity   How many of it were bought.
 * @return int Days, 0 when the line grants none.
 */
function zandi_podcast_item_days( $product_id, $quantity = 1 ) {
	$product_id = (int) $product_id;

	if ( ! $product_id ) {
		return 0;
	}

	$days = zandi_podcast_product_days( $product_id ) * max( 1, (int) $quantity );

	/*
	 * The course lookup lives in the WooCommerce bridge, which is loaded after
	 * this file. Guarded rather than assumed, the same way the order query
	 * above guards zandi_woo_paid_statuses() — with the plugin off there are no
	 * orders to walk anyway, and a fatal here would take the panel with it.
	 */
	if ( function_exists( 'zandi_product_course_slug' ) && function_exists( 'zandi_course_podcast_days' ) ) {
		$slug = (string) zandi_product_course_slug( $product_id );

		if ( '' !== $slug ) {
			$days += zandi_course_podcast_days( $slug );
		}
	}

	/*
	 * A THIRD WAY: the VIP, whose six months are part of the offer — attached
	 * to the offer like a course's gift, so quantity does not multiply them.
	 * See inc/vip.php.
	 */
	if ( function_exists( 'zandi_vip_product_days' ) ) {
		$days += zandi_vip_product_days( $product_id );
	}

	return max( 0, (int) $days );
}

/**
 * Works out when a student's access runs out, from the orders themselves.
 *
 * Walks every paid order oldest first, extending from whichever is later: the
 * moment that order was paid, or the date already owed. That is what makes
 * early renewal stack instead of burn, and what makes this safe to run again
 * and again — the answer only changes when the orders do.
 *
 * A COURSE ORDER IS A PODCAST ORDER TOO, since the bundle landed on 12
 * September 2026 — see zandi_podcast_item_days(). Nothing else about this
 * function changed, and that is the point of granting the gift here rather than
 * writing days into user meta when an order completes: the gift is recomputed
 * from the orders like everything else, so a refund takes it back on its own, a
 * student who buys a course while a plan is running gets the days added to the
 * end instead of losing the remainder, and there is no second record that can
 * drift out of step with the first.
 *
 * @param int $user_id Student.
 * @return int Unix timestamp, or 0 for somebody who has never had access.
 */
function zandi_podcast_compute_expiry( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return 0;
	}

	$grants = array();

	if ( function_exists( 'wc_get_orders' ) && function_exists( 'zandi_woo_paid_statuses' ) ) {
		$orders = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'status'      => zandi_woo_paid_statuses(),
				'limit'       => -1,
				'orderby'     => 'date',
				'order'       => 'ASC',
			)
		);

		foreach ( (array) $orders as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$paid_at = $order->get_date_paid() ? $order->get_date_paid() : $order->get_date_created();
			$paid_at = $paid_at ? (int) $paid_at->getTimestamp() : 0;

			foreach ( $order->get_items() as $item ) {
				$days = zandi_podcast_item_days( (int) $item->get_product_id(), (int) $item->get_quantity() );

				if ( ! $days ) {
					continue;
				}

				$grants[] = array( 'paid_at' => $paid_at, 'days' => $days );
			}
		}
	}

	/*
	 * THE SIGNUP GIFT IS A GRANT LIKE ANY OTHER, NOT A FLOOR. It goes through
	 * the same stacking rule as a purchase, so somebody who buys a plan on day
	 * three of a seven-day gift gets the plan's days added after the gift ends,
	 * and loses none of it. The manual floor below would have swallowed the
	 * remaining four days instead: max() of the two dates, not a sum.
	 *
	 * Sorted into date order because the stacking rule needs oldest first and
	 * the orders above arrive already sorted without it. Two grants stamped the
	 * same second come out the same in either order — each extends from the
	 * later of «now» and «already owed», and addition does not care.
	 */
	$gift = zandi_podcast_gift_grant( $user_id );

	if ( $gift ) {
		$grants = zandi_podcast_sort_grants( array_merge( $grants, array( $gift ) ) );
	}

	$manual = (int) get_user_meta( $user_id, zandi_podcast_manual_meta_key(), true );

	return max( zandi_podcast_stack( $grants ), $manual );
}

/**
 * Rebuilds the mirror, and tells the bot if anything moved.
 *
 * Rebuilt wholesale rather than patched, for the same reason
 * zandi_sync_owned_courses() is: a mirror that is only ever recomputed from the
 * record cannot drift into a state nobody can explain.
 *
 * @param int  $user_id Student.
 * @param bool $push    Whether to notify the bot. False while bulk-importing.
 * @return int The expiry it settled on.
 */
function zandi_podcast_sync( $user_id, $push = true ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return 0;
	}

	$expiry = zandi_podcast_compute_expiry( $user_id );
	$stored = (int) get_user_meta( $user_id, zandi_podcast_expires_meta_key(), true );

	if ( $expiry === $stored ) {
		return $expiry;
	}

	if ( $expiry ) {
		update_user_meta( $user_id, zandi_podcast_expires_meta_key(), $expiry );
	} else {
		delete_user_meta( $user_id, zandi_podcast_expires_meta_key() );
	}

	/**
	 * Fires when a student's podcast access date changes.
	 *
	 * @param int $user_id Student.
	 * @param int $expiry  New expiry, 0 for none.
	 * @param int $stored  What it was before.
	 */
	do_action( 'zandi_podcast_access_changed', $user_id, $expiry, $stored );

	if ( $push ) {
		zandi_podcast_push( $user_id );
	}

	return $expiry;
}

/**
 * Rebuilds the mirror whenever an order's status moves.
 *
 * Every transition, not only the ones into a paid status: a refund has to take
 * the days away as surely as the payment granted them.
 *
 * @param int           $order_id Order ID.
 * @param string        $from     Old status.
 * @param string        $to       New status.
 * @param WC_Order|null $order    Order, when the hook passes one.
 * @return void
 */
function zandi_podcast_sync_on_order( $order_id, $from = '', $to = '', $order = null ) {
	if ( ! $order instanceof WC_Order && function_exists( 'wc_get_order' ) ) {
		$order = wc_get_order( $order_id );
	}

	if ( ! $order instanceof WC_Order ) {
		return;
	}

	zandi_podcast_sync( $order->get_customer_id() );
}
add_action( 'woocommerce_order_status_changed', 'zandi_podcast_sync_on_order', 20, 4 );

/**
 * When a student's access runs out.
 *
 * Reads the mirror, and computes live if there is none — so a student looking
 * at their own page always sees the truth even if a sync was missed.
 *
 * @param int $user_id Student.
 * @return int Unix timestamp, 0 for none.
 */
function zandi_podcast_expires( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return 0;
	}

	$stored = get_user_meta( $user_id, zandi_podcast_expires_meta_key(), true );

	if ( '' === $stored || null === $stored ) {
		return zandi_podcast_compute_expiry( $user_id );
	}

	return (int) $stored;
}

/**
 * Where a student stands: 'none', 'active', 'grace' or 'expired'.
 *
 * @param int $user_id Student.
 * @return string
 */
function zandi_podcast_state( $user_id ) {
	$expiry = zandi_podcast_expires( $user_id );

	if ( ! $expiry ) {
		return 'none';
	}

	$now = time();

	if ( $expiry > $now ) {
		return 'active';
	}

	return ( $expiry + zandi_podcast_grace() ) > $now ? 'grace' : 'expired';
}

/**
 * Whether the bot should let this person stay in the group.
 *
 * Grace counts as inside. This is the single sentence the whole feature turns
 * on, and it is deliberately one function so the site and the bot can never
 * disagree about what "paid up" means.
 *
 * @param int $user_id Student.
 * @return bool
 */
function zandi_podcast_has_access( $user_id ) {
	return in_array( zandi_podcast_state( $user_id ), array( 'active', 'grace' ), true );
}

/**
 * Whole days left, for the panel.
 *
 * Rounded up, because somebody with eleven hours left has a day left in every
 * sense that matters to them.
 *
 * @param int $user_id Student.
 * @return int
 */
function zandi_podcast_days_left( $user_id ) {
	$expiry = zandi_podcast_expires( $user_id );

	if ( ! $expiry || $expiry <= time() ) {
		return 0;
	}

	return (int) ceil( ( $expiry - time() ) / DAY_IN_SECONDS );
}

/* =========================================================================
 * 4. Telegram identity
 *
 * A bot cannot look somebody up by phone number — there is no such API, at any
 * price. So the student has to introduce themselves exactly once, by tapping a
 * link that carries a token the bot can verify. That single fact is why this
 * section exists and why every student does one «اتصال تلگرام» step.
 * ====================================================================== */

/**
 * The user meta key holding a student's Telegram id.
 *
 * Written by the bot's bind call, never by the student.
 *
 * @return string
 */
function zandi_podcast_telegram_meta_key() {
	return 'zandi_telegram_id';
}

/**
 * A student's Telegram id, or 0 if they have never connected.
 *
 * @param int $user_id Student.
 * @return int
 */
function zandi_podcast_telegram_id( $user_id ) {
	return (int) get_user_meta( (int) $user_id, zandi_podcast_telegram_meta_key(), true );
}

/**
 * The key shared with the bot, from wp-config.php.
 *
 * Never in this repository. Define it as ZANDI_BOT_SECRET, matching the
 * 'bridge_secret' in the bot's own config.php.
 *
 * @return string
 */
function zandi_podcast_secret() {
	return defined( 'ZANDI_BOT_SECRET' ) ? (string) ZANDI_BOT_SECRET : '';
}

/**
 * The bot's address, from wp-config.php.
 *
 * @return string
 */
function zandi_podcast_bot_url() {
	return defined( 'ZANDI_BOT_URL' ) ? untrailingslashit( (string) ZANDI_BOT_URL ) : '';
}

/**
 * Whether the site can talk to the bot at all.
 *
 * @return bool
 */
function zandi_podcast_bridge_ready() {
	return '' !== zandi_podcast_secret() && '' !== zandi_podcast_bot_url();
}

/**
 * A signed token proving "this Telegram account belongs to this student".
 *
 * FORMAT IS CONSTRAINED BY TELEGRAM, NOT BY TASTE. A deep-link start parameter
 * may hold at most 64 characters and only A-Z a-z 0-9 underscore and hyphen —
 * no dots, no equals, so neither a dotted payload nor base64 survives. Hence
 * `<user>-<expires>-<32 hex>`, which is 48 characters for a five-digit user id
 * and is made only of permitted characters.
 *
 * The bot verifies it with the same key rather than asking the site, because
 * the site refuses requests from datacentre addresses and the bot lives in one.
 *
 * @param int $user_id Student.
 * @return string Empty when the bridge is not configured.
 */
function zandi_podcast_bind_token( $user_id ) {
	$user_id = (int) $user_id;
	$secret  = zandi_podcast_secret();

	if ( ! $user_id || '' === $secret ) {
		return '';
	}

	$expires = time() + (int) apply_filters( 'zandi_podcast_bind_ttl', 30 * MINUTE_IN_SECONDS );
	$payload = $user_id . '-' . $expires;

	return $payload . '-' . substr( hash_hmac( 'sha256', $payload, $secret ), 0, 32 );
}

/**
 * Checks a token and returns the student it names.
 *
 * Kept here so the test harness can prove the bot's copy of this logic agrees
 * with the site's. hash_equals() rather than ===, because a token is a
 * credential and a timing difference is a slow way of guessing one.
 *
 * @param string $token Token.
 * @return int User ID, or 0.
 */
function zandi_podcast_read_bind_token( $token ) {
	$secret = zandi_podcast_secret();

	if ( '' === $secret || ! preg_match( '/^(\d+)-(\d+)-([0-9a-f]{32})$/', (string) $token, $m ) ) {
		return 0;
	}

	$payload = $m[1] . '-' . $m[2];

	if ( ! hash_equals( substr( hash_hmac( 'sha256', $payload, $secret ), 0, 32 ), $m[3] ) ) {
		return 0;
	}

	return (int) $m[2] > time() ? (int) $m[1] : 0;
}

/**
 * The link that connects a student's Telegram account to their account here.
 *
 * @param int $user_id Student.
 * @return string Empty when the bridge is not configured.
 */
function zandi_podcast_connect_url( $user_id ) {
	$token = zandi_podcast_bind_token( $user_id );
	$bot   = (string) apply_filters( 'zandi_podcast_bot_username', 'bonjourmonjour_bot' );

	return $token ? 'https://t.me/' . rawurlencode( $bot ) . '?start=' . $token : '';
}

/* =========================================================================
 * 5. The bridge
 * ====================================================================== */

/**
 * Tells the bot what this student is owed.
 *
 * KEYED ON THE WordPress USER ID, NOT ON THE TELEGRAM ID, and that is the whole
 * reason this works at all.
 *
 * The obvious version sends the Telegram id — but the site never learns one.
 * A student introduces themselves to the BOT by tapping a signed deep link, so
 * it is the bot that ends up holding the pair, and the bot cannot tell us,
 * because zandiacademy.com refuses requests from datacentre addresses and the
 * bot lives in one. Keying on the Telegram id meant this function returned
 * false for every student who had not connected yet, and then never ran again
 * when they did — access paid for and silently never granted.
 *
 * So the site sends `user_id → expires` and the bot already holds
 * `user_id → telegram_id` from the bind. Each side knows one half and neither
 * has to ask the other, which is the only arrangement the network allows.
 *
 * Outbound only, and non-blocking by default: `blocking => false` means checkout
 * does not wait on a server in Germany to answer. THERE IS NO NIGHTLY FULL
 * SYNC. This comment promised one until 27 September 2026 and none was ever
 * written — the only scheduled job is the bot's own sweep. A lost push is
 * repaired when the student presses «اتصال به تلگرام», which goes through
 * zandi_podcast_handle_connect() and pushes again, blocking, before they reach
 * the bot.
 *
 * The body is signed rather than merely sent over HTTPS, so the bot can tell a
 * genuine update from anyone who found the URL.
 *
 * BLOCKING ONLY WHEN SOMEBODY IS WAITING FOR IT. Everywhere a push happens as a
 * side effect — an order changing status, an account being created — it is
 * fire-and-forget, because nobody should wait on Germany to finish paying or
 * signing up. The one caller that passes true is the «اتصال به تلگرام» button,
 * where the student is about to meet the bot and the bot had better already
 * know what they are owed. A fire-and-forget request from Iran can be lost, and
 * nothing on the site retries one — the bot's nightly job sweeps out expired
 * members, it does not ask the site for anything.
 *
 * @param int  $user_id  Student.
 * @param bool $blocking Whether to wait for the bot to answer.
 * @return bool Whether the request was dispatched (or, blocking, answered).
 */
function zandi_podcast_push( $user_id, $blocking = false ) {
	$user_id = (int) $user_id;

	if ( ! $user_id || ! zandi_podcast_bridge_ready() ) {
		return false;
	}

	$body = wp_json_encode(
		array(
			'user_id' => $user_id,
			'expires' => zandi_podcast_expires( $user_id ),
			'grace'   => zandi_podcast_grace(),
			'sent_at' => time(),
		)
	);

	$response = wp_remote_post(
		zandi_podcast_bot_url() . '/?sync=1',
		array(
			'timeout'  => 8,
			'blocking' => (bool) $blocking,
			'headers'  => array(
				'Content-Type'   => 'application/json',
				'X-Zandi-Signature' => hash_hmac( 'sha256', (string) $body, zandi_podcast_secret() ),
			),
			'body'     => $body,
		)
	);

	if ( is_wp_error( $response ) ) {
		return false;
	}

	// Non-blocking returns before any answer exists, so dispatch is all it can report.
	if ( ! $blocking ) {
		return true;
	}

	$code = (int) ( $response['response']['code'] ?? 0 );

	return $code >= 200 && $code < 300;
}

/**
 * The «اتصال به تلگرام» button's address: this site first, then the bot.
 *
 * The button used to link straight to the bot's deep link, which carried two
 * quiet failures. The token in it lives thirty minutes, so a panel left open in
 * a tab over lunch held a link the bot would refuse. And the bot enforces from
 * its own copy of what each student is owed, which only a push ever updates —
 * a fire-and-forget push that went missing left somebody the site calls active
 * outside the group, with nothing on either side to notice.
 *
 * Routing the press through admin-post.php fixes both at the one moment that
 * matters: the handler pushes, waiting for the answer, then mints a fresh token
 * and sends the student on. It is a click, not a page view, so no page on the
 * site pays for it — the rule every outbound request in this theme follows.
 *
 * admin-post.php, not a theme route: it is already exempt from
 * zandi_block_admin_for_students(), which is how the enrol forms reach it too.
 *
 * @param int $user_id Student.
 * @return string Empty when the bridge is not configured.
 */
function zandi_podcast_connect_link( $user_id ) {
	if ( ! (int) $user_id || ! zandi_podcast_bridge_ready() ) {
		return '';
	}

	return wp_nonce_url( admin_url( 'admin-post.php?action=zandi_podcast_connect' ), 'zandi_podcast_connect' );
}

/**
 * Lets the redirect to the bot through wp_safe_redirect().
 *
 * Added only for the one redirect below and removed straight after, so no
 * other redirect on the site ever gains Telegram as a permitted destination.
 *
 * @param string[] $hosts Allowed hosts.
 * @return string[]
 */
function zandi_podcast_allow_bot_host( $hosts ) {
	$hosts[] = 't.me';

	return $hosts;
}

/**
 * Works out where a «اتصال به تلگرام» press goes, pushing on the way.
 *
 * Separate from the handler so it can be proved without an `exit`. A failed
 * push does not stop the student: the bot may well have the date already, and a
 * button that dead-ends on our own server is worse than one that reaches
 * Telegram with the bot's copy a little stale.
 *
 * @param int    $user_id Student pressing it.
 * @param string $nonce   The nonce the link carried.
 * @return string The bot's deep link, or '' to send them back to the panel.
 */
function zandi_podcast_connect_target( $user_id, $nonce ) {
	$user_id = (int) $user_id;

	if ( ! $user_id || ! wp_verify_nonce( (string) $nonce, 'zandi_podcast_connect' ) ) {
		return '';
	}

	zandi_podcast_push( $user_id, true );

	return zandi_podcast_connect_url( $user_id );
}

/**
 * Handles the «اتصال به تلگرام» press: push, then hand over to the bot.
 *
 * Hooked to admin_post_ only, never admin_post_nopriv_: a signed-out visitor has
 * no account to connect, and core answers them with its own refusal.
 *
 * @return void
 */
function zandi_podcast_handle_connect() {
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Handed to core's own validator, unchanged.
	$nonce  = isset( $_GET['_wpnonce'] ) ? wp_unslash( $_GET['_wpnonce'] ) : '';
	$target = zandi_podcast_connect_target( get_current_user_id(), $nonce );

	if ( '' === $target ) {
		wp_safe_redirect( zandi_panel_url() . '#my-podcast' );
		exit;
	}

	add_filter( 'allowed_redirect_hosts', 'zandi_podcast_allow_bot_host' );
	wp_safe_redirect( $target );
	remove_filter( 'allowed_redirect_hosts', 'zandi_podcast_allow_bot_host' );
	exit;
}
add_action( 'admin_post_zandi_podcast_connect', 'zandi_podcast_handle_connect' );

/**
 * Pushes EVERY student's entitlement in one signed request.
 *
 * WHY THIS HAS TO EXIST, AND WHY ITS ABSENCE WAS A REAL BUG
 *
 * zandi_podcast_push() is fire-and-forget: `blocking => false`, so a checkout is
 * never held up waiting on a server in Germany. The cost of that choice is that
 * a push which never arrives is also never noticed — WordPress does not wait
 * long enough to learn it failed, and nothing retries.
 *
 * That is fine while the bot is up and quietly catastrophic while it is not.
 * The bot's host lapsed in October 2026 and every purchase, renewal and refund
 * made during the outage simply never reached it. The comment on that function
 * said «the nightly full sync repairs it», which was true of the design and
 * false of the code: there was no nightly full sync. This is it.
 *
 * ONE REQUEST, NOT ONE PER STUDENT. A hundred subscribers would otherwise be a
 * hundred sockets opened on every run. More importantly a single whole-truth
 * payload is what makes the repair complete rather than merely additive:
 * marked `full`, it also tells the bot about students it should have and does
 * not, which is the half a per-student loop can never express.
 *
 * @return array{sent:int,ok:bool} How many rows went, and whether it dispatched.
 */
function zandi_podcast_resync() {
	if ( ! zandi_podcast_bridge_ready() ) {
		return array( 'sent' => 0, 'ok' => false );
	}

	/*
	 * meta_compare EXISTS, and here the INNER JOIN that normally loses people is
	 * exactly what is wanted: a student with no expiry meta has no entitlement
	 * to send. They are not missing from this list, they are absent from it on
	 * purpose, and the `full` flag below is what tells the bot to treat that
	 * absence as "no access" rather than as "no news".
	 */
	$ids = get_users(
		array(
			'meta_key'     => zandi_podcast_expires_meta_key(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Indexed, runs once a day.
			'meta_compare' => 'EXISTS',
			'fields'       => 'ID',
			'number'       => -1,
		)
	);

	$rows = array();

	foreach ( (array) $ids as $id ) {
		$expires = zandi_podcast_expires( (int) $id );

		if ( $expires ) {
			$rows[] = array( 'user_id' => (int) $id, 'expires' => $expires );
		}
	}

	$body = wp_json_encode(
		array(
			'full'    => true,
			'users'   => $rows,
			'grace'   => zandi_podcast_grace(),
			'sent_at' => time(),
		)
	);

	/*
	 * Blocking, unlike the single push. Nobody is waiting on this — it runs on
	 * cron or from a button in wp-admin — and the whole point of it is to find
	 * out whether the bot is reachable, which a non-blocking request cannot.
	 */
	$response = wp_remote_post(
		zandi_podcast_bot_url() . '/?sync=1',
		array(
			'timeout'  => 20,
			'blocking' => true,
			'headers'  => array(
				'Content-Type'      => 'application/json',
				'X-Zandi-Signature' => hash_hmac( 'sha256', (string) $body, zandi_podcast_secret() ),
			),
			'body'     => $body,
		)
	);

	$ok = ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response );

	update_option(
		'zandi_podcast_resync_last',
		array(
			'at'    => time(),
			'sent'  => count( $rows ),
			'ok'    => $ok,
			'error' => is_wp_error( $response ) ? $response->get_error_message() : '',
		),
		false
	);

	return array( 'sent' => count( $rows ), 'ok' => $ok );
}

/**
 * Runs the full sync once a day.
 *
 * Daily rather than hourly because it is a repair, not a mechanism: the
 * per-purchase push is what normally carries the news, and this only has work
 * to do after something went wrong. An outage of a few hours costs a student
 * nothing — the bot still holds their old date and grace covers the edge.
 *
 * @return void
 */
function zandi_podcast_schedule_resync() {
	if ( ! wp_next_scheduled( 'zandi_podcast_resync' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'zandi_podcast_resync' );
	}
}
add_action( 'init', 'zandi_podcast_schedule_resync' );
add_action( 'zandi_podcast_resync', 'zandi_podcast_resync' );

/* =========================================================================
 * 6. WooCommerce wiring
 * ====================================================================== */

/**
 * A subscription must be re-purchasable, and a course must not be.
 *
 * zandi_woo_block_repurchase() stops anyone buying a product they already own,
 * which is right for a course and fatal for a renewal — the student whose
 * access is about to lapse would find the button gone at exactly the moment
 * they wanted it. This runs after it and puts podcast products back.
 *
 * @param bool       $purchasable Whether the product can be bought.
 * @param WC_Product $product     Product.
 * @return bool
 */
function zandi_podcast_allow_renewal( $purchasable, $product ) {
	return zandi_podcast_product_days( $product ) ? true : $purchasable;
}
add_filter( 'woocommerce_is_purchasable', 'zandi_podcast_allow_renewal', 20, 2 );

/**
 * The «روز دسترسی» field on the product editor's عمومی tab.
 *
 * A plain number, because that is what the entitlement is. Leaving it empty
 * means the product is not a podcast plan at all, which is the correct default
 * for every other product in the shop.
 *
 * @return void
 */
function zandi_podcast_product_field() {
	if ( ! function_exists( 'woocommerce_wp_text_input' ) ) {
		return;
	}

	woocommerce_wp_text_input(
		array(
			'id'                => zandi_podcast_days_meta_key(),
			'label'             => 'روز دسترسی پادکست',
			'description'       => 'چند روز دسترسی به گروه پادکست می‌دهد؟ مثلاً ۳۰. خالی یعنی این محصول پادکست نیست.',
			'desc_tip'          => true,
			'type'              => 'number',
			'custom_attributes' => array( 'min' => '0', 'step' => '1' ),
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'zandi_podcast_product_field' );

/**
 * Saves it.
 *
 * @param int $product_id Product ID.
 * @return void
 */
function zandi_podcast_save_product_field( $product_id ) {
	$key = zandi_podcast_days_meta_key();

	// Nonce is checked by WooCommerce before this hook fires.
	$days = isset( $_POST[ $key ] ) ? (int) wp_unslash( $_POST[ $key ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( $days > 0 ) {
		update_post_meta( $product_id, $key, $days );
	} else {
		delete_post_meta( $product_id, $key );
	}
}
add_action( 'woocommerce_process_product_meta', 'zandi_podcast_save_product_field' );

/* =========================================================================
 * 6b. The repair button
 *
 * wp-admin only. The hook below is registered unconditionally because
 * `admin_menu` does not fire on a front-end request anyway, but everything it
 * reaches is behind is_admin() and a capability check — a public request cannot
 * make this server call Germany.
 * ====================================================================== */

/**
 * «همگام‌سازی پادکست» under ابزارها.
 *
 * Exists for one moment: the one after the bot's host has been down. Cron will
 * repair things within a day by itself, but somebody who has just paid to turn
 * a server back on should not have to wait a day to find out whether it worked.
 *
 * @return void
 */
function zandi_podcast_admin_menu() {
	add_management_page(
		'همگام‌سازی پادکست',
		'همگام‌سازی پادکست',
		'manage_options',
		'zandi-podcast-sync',
		'zandi_podcast_admin_screen'
	);
}
add_action( 'admin_menu', 'zandi_podcast_admin_menu' );

/**
 * Draws it, and runs the sync when asked.
 *
 * @return void
 */
function zandi_podcast_admin_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}

	$result = null;

	if ( isset( $_POST['zandi_podcast_sync'] ) && check_admin_referer( 'zandi_podcast_sync' ) ) {
		$result = zandi_podcast_resync();
	}

	$last  = (array) get_option( 'zandi_podcast_resync_last', array() );
	$ready = zandi_podcast_bridge_ready();

	echo '<div class="wrap"><h1>همگام‌سازی پادکست</h1>';
	echo '<p style="max-width:44rem">سایت بعد از هر خرید به ربات خبر می‌دهد. اگر ربات خاموش بوده، آن خبرها به جایی نرسیده‌اند — این دکمه همه‌ی اشتراک‌ها را یک‌جا دوباره می‌فرستد.</p>';

	if ( ! $ready ) {
		echo '<div class="notice notice-error"><p><strong>پل وصل نیست.</strong> باید <code>ZANDI_BOT_SECRET</code> و <code>ZANDI_BOT_URL</code> در <code>wp-config.php</code> تعریف شده باشند.</p></div>';
		echo '</div>';

		return;
	}

	if ( is_array( $result ) ) {
		printf(
			'<div class="notice notice-%s"><p>%s</p></div>',
			$result['ok'] ? 'success' : 'error',
			esc_html(
				$result['ok']
					? sprintf( 'فرستاده شد: %s اشتراک.', zandi_fa_digits( (string) $result['sent'] ) )
					: 'ربات جواب نداد. اول مطمئن شو هاست آلمان بالا آمده و گواهی SSL معتبر است.'
			)
		);
	}

	if ( ! empty( $last['at'] ) ) {
		printf(
			'<p class="description">آخرین بار: %s — %s اشتراک — %s</p>',
			esc_html( wp_date( 'Y-m-d H:i', (int) $last['at'] ) ),
			esc_html( zandi_fa_digits( (string) ( $last['sent'] ?? 0 ) ) ),
			esc_html( empty( $last['ok'] ) ? 'ناموفق: ' . ( $last['error'] ?? '' ) : 'موفق' )
		);
	}

	echo '<form method="post">';
	wp_nonce_field( 'zandi_podcast_sync' );
	submit_button( 'همین حالا بفرست', 'primary', 'zandi_podcast_sync' );
	echo '</form></div>';
}

/* =========================================================================
 * 7. Copy
 *
 * Every Persian string on the page, behind a filter, the way inc/content.php
 * does it. Nothing below is written into a template.
 * ====================================================================== */

/**
 * The podcast's own facts.
 *
 * Supplied by the owner on 10 September 2026. Facts only: there is no rating,
 * no student count and no testimonial here, because none was given.
 *
 * `icon` names a glyph in the registry in inc/icons.php and is OPTIONAL: a row
 * without one renders as text, so a filter that adds a fifth fact does not have
 * to know about icons to work.
 *
 * @return array<string,mixed>
 */
function zandi_podcast_facts() {
	return apply_filters(
		'zandi_podcast_facts',
		array(
			array( 'icon' => 'layers', 'label' => 'قسمت', 'value' => '۱۰۰', 'note' => 'حدود ۱۵ دقیقه' ),
			array( 'icon' => 'clock', 'label' => 'مجموع', 'value' => '+۱۶ ساعت', 'note' => 'آموزش' ),
			array( 'icon' => 'clipboard', 'label' => 'متن کامل', 'value' => 'داره', 'note' => 'کلمه‌ها، فعل‌ها و جمله‌ها' ),
			array( 'icon' => 'user', 'label' => 'مدرس', 'value' => 'خانم پوران', 'note' => '' ),
		)
	);
}

/**
 * The cover, from the Media Library first and the theme second.
 *
 * Media Library first so it can be swapped from wp-admin without a deploy;
 * the theme file second so the page is never coverless on a fresh install.
 * Same order, and the same reasoning, as zandi_course_video_poster().
 *
 * @return string URL, or '' when there is no cover anywhere.
 */
function zandi_podcast_cover() {
	$uploaded = zandi_media( 'podcast-cover' );

	if ( ! empty( $uploaded['url'] ) ) {
		return (string) $uploaded['url'];
	}

	$path = 'assets/images/podcast-cover.webp';

	return file_exists( get_theme_file_path( $path ) ) ? get_theme_file_uri( $path ) : '';
}

/**
 * The cheapest plan, for the line beside the hero button.
 *
 * A button reading «خرید اشتراک» with no number beside it sends people to the
 * bottom of the page to find out what it costs, and some of them simply leave
 * instead. Five words answers it without moving the decision up the page.
 *
 * @return int تومان.
 */
function zandi_podcast_starting_price() {
	$prices = array_map( 'zandi_podcast_plan_price', zandi_podcast_plans() );

	return $prices ? (int) min( $prices ) : 0;
}

/**
 * The free episodes.
 *
 * THE ONLY PART OF A SIXTEEN-HOUR PRODUCT GOOGLE CAN EVER SEE. Everything paid
 * for lives in a Telegram group, which is invisible to a crawler, so these two
 * or three files are the entire searchable footprint of the podcast. They are
 * worth naming properly — «قسمت ۱: سلام و احوالپرسی» rather than «نمونه ۱».
 *
 * Audio lives in the Media Library, never in this repository: one episode is
 * larger than the whole theme packed, and git keeps every version of a binary
 * for good. Upload `podcast-free-1.mp3` through رسانه ← افزودن and it appears;
 * a row whose file is not uploaded yet simply does not render, so the page is
 * never a play button that does nothing.
 *
 * @return array<int,array<string,string>>
 */
function zandi_podcast_episodes() {
	return apply_filters(
		'zandi_podcast_episodes',
		array(
			array(
				'slug'    => 'podcast-free-1',
				'title'   => 'قسمت رایگان ۱',
				'summary' => '',
			),
			array(
				'slug'    => 'podcast-free-2',
				'title'   => 'قسمت رایگان ۲',
				'summary' => '',
			),
			array(
				'slug'    => 'podcast-free-3',
				'title'   => 'قسمت رایگان ۳',
				'summary' => '',
			),
		)
	);
}

/**
 * The free episodes that actually have a file behind them.
 *
 * @return array<int,array<string,string>>
 */
function zandi_podcast_available_episodes() {
	$out = array();

	foreach ( zandi_podcast_episodes() as $episode ) {
		$media = zandi_media( $episode['slug'] );

		if ( empty( $media['url'] ) ) {
			continue;
		}

		$episode['url']  = (string) $media['url'];
		$episode['mime'] = (string) ( $media['mime'] ?? 'audio/mpeg' );
		$out[]           = $episode;
	}

	return $out;
}

/**
 * سرفصل — the chapters, as the owner sent them on 11 September 2026.
 *
 * FOURTEEN CHAPTERS, NINETY-EIGHT TOPICS, and not one of them typed here twice:
 * the counts on the page are `count()` of these arrays, never prose, for the
 * reason the course syllabus gives — «۹ موضوع» printed beside ten of them is
 * the kind of small wrongness that makes a reader doubt the rest of the page.
 *
 * Shape of a row:
 *
 *     array(
 *         'title' => 'فصل یک',
 *         'items' => array( 'سلام و احوالپرسی…', … ),
 *     )
 *
 * This replaced an earlier `episodes` + `summary` shape that nothing ever had
 * data for. The owner asked for the course pages' accordion — a chapter you tap
 * to reveal its topics — and that wants a list, not a sentence.
 *
 * @return array<int,array<string,mixed>>
 */
function zandi_podcast_chapters() {
	return apply_filters(
		'zandi_podcast_chapters',
		array(
			array(
				'title' => 'فصل یک',
				'items' => array(
					'سلام و احوالپرسی و انواع خداحافظی',
					'معرفی خود و خانواده',
					'بیان ملیت',
					'دعوت کردن، پذیرفتن و رد کردن',
					'مهمان و خوش‌آمدگویی، هدیه و پذیرایی',
					'شام، میز غذا، تشکر کردن، تقاضا کردن، تبریک گفتن و آرزو کردن',
					'بیان علایق',
					'بیان کارهای روزانه از بیدار شدن تا به تختخواب رفتن',
					'سفر و تعطیلات',
				),
			),
			array(
				'title' => 'فصل دو',
				'items' => array(
					'معرفی یک خانواده و نسبت‌ها',
					'انواع کارهای خانه و خانه‌داری',
					'ارتباط تلفنی',
					'مکالمه در نانوایی',
					'مواد غذایی و سبزیجات',
					'رنگ‌ها',
					'خرید لباس و کفش',
					'مایو و لباس ورزشی',
					'میوه‌ها، سوپ، سبزیجات و سالاد میوه',
					'لباس و جواهرات',
				),
			),
			array(
				'title' => 'فصل سه',
				'items' => array(
					'اجزای صورت و لباس',
					'وسایل آرایشگری',
					'سالن آرایشگاه و آماده شدن',
					'جاده و آب‌وهوا',
					'حمل‌ونقل و وسایل عمومی',
					'خانه و محل سکونت',
					'آپارتمان و وسایل خانه',
					'طوفان و دریا',
				),
			),
			array(
				'title' => 'فصل چهار',
				'items' => array(
					'اعضای بدن',
					'سلامتی',
					'معلولیت',
					'آشپزی و در آشپزخانه',
					'اتاق و اتاق خواب',
					'تصادف',
					'در انتظار بچه',
					'داروخانه و پزشکی',
					'مشاغل',
					'مکالمه مشاغل',
					'بیکاری و بازنشستگی',
				),
			),
			array(
				'title' => 'فصل پنج',
				'items' => array(
					'ادامه مشاغل',
					'بیان سال، تاریخ، ساعت و روز',
					'ورزش',
					'منظره برفی',
					'فاکتور',
					'جشن و مراسم',
					'مرخصی',
				),
			),
			array(
				'title' => 'فصل شش',
				'items' => array(
					'حمل‌ونقل',
					'وسایل حمل‌ونقل عمومی',
					'بلیط خریدن',
					'رانندگی',
					'عجله داشتن',
					'کافه جدید',
				),
			),
			array(
				'title' => 'فصل هفت',
				'items' => array(
					'پول و بانک',
					'مشکلات گیشه اتوماتیک',
					'درآمد و مالیات',
					'حساب بانکی',
					'عملیات بانکی',
					'پول و زندگی',
				),
			),
			array(
				'title' => 'فصل هشت',
				'items' => array(
					'مواد غذایی',
					'مقدارها',
					'خریدها و خرید کردن',
					'درخواست قیمت',
					'بازار',
				),
			),
			array(
				'title' => 'فصل نه',
				'items' => array(
					'فعالیت‌ها',
					'بازی‌ها و ورزش‌ها',
					'انواع ورزش‌ها',
					'تنیس',
					'مسابقات و ورزش‌های فردی',
					'داستان خرگوش کوچولو',
				),
			),
			array(
				'title' => 'فصل ده',
				'items' => array(
					'مدرسه و آموزش',
					'راهنمایی و دبیرستان',
					'دانشگاه',
					'تحصیلات',
					'هنر و فرهنگ',
				),
			),
			/*
			 * FLAGGED, NOT INVENTED. The owner's list had no heading here —
			 * just a bare «:» between ده and دوازده — and the nine topics under
			 * it are character-for-character the ones under فصل یک. That reads
			 * like a paste slip rather than a chapter that really repeats the
			 * first one. It is kept exactly as sent, because guessing what
			 * belongs in chapter eleven of somebody else's podcast is the kind
			 * of invention CLAUDE.md rules out, and the numbering would jump
			 * from ده to دوازده without it. Replace the items the moment the
			 * real list arrives; nothing else has to change.
			 */
			array(
				'title' => 'فصل یازده',
				'items' => array(
					'سلام و احوالپرسی و انواع خداحافظی',
					'معرفی خود و خانواده',
					'بیان ملیت',
					'دعوت کردن، پذیرفتن و رد کردن',
					'مهمان و خوش‌آمدگویی، هدیه و پذیرایی',
					'شام، میز غذا، تشکر کردن، تقاضا کردن، تبریک گفتن و آرزو کردن',
					'بیان علایق',
					'بیان کارهای روزانه از بیدار شدن تا به تختخواب رفتن',
					'سفر و تعطیلات',
				),
			),
			array(
				'title' => 'فصل دوازده',
				'items' => array(
					'تئاتر و هنر',
					'موزیک و رقص',
					'رویای بچگی',
					'کار و موفقیت',
					'داستان برنارد',
				),
			),
			array(
				'title' => 'فصل سیزده',
				'items' => array(
					'میوه‌ها و سبزیجات',
					'ماجراجویی خرگوش کوچولو',
					'زنبورها و طبیعت',
					'یک روز در طبیعت',
					'رز سامی',
				),
			),
			array(
				'title' => 'فصل چهارده',
				'items' => array(
					'معرفی ایران',
					'شرق ایران',
					'غرب ایران',
					'شمال ایران',
					'جنوب ایران',
					'پرسپولیس',
				),
			),
		)
	);
}

/* =========================================================================
 * متن پادکست — the transcripts
 * ====================================================================== */

/**
 * Every transcript, keyed by the slug its audio is uploaded under.
 *
 * Loaded from inc/data/ rather than written here: they run to a couple of
 * thousand characters each and this file is the entitlement logic. The
 * directory carries its own .htaccess, which matters because the theme is
 * web-served — the same reason the question bank lives there.
 *
 * Read once per request. The file is only touched on /podcast/, so a page that
 * shows no transcript never pays for it.
 *
 * @return array<string,string>
 */
function zandi_podcast_transcripts() {
	static $all = null;

	if ( null !== $all ) {
		return $all;
	}

	$path = get_theme_file_path( 'inc/data/podcast-transcripts.php' );
	$all  = file_exists( $path ) ? (array) require $path : array();

	return $all;
}

/**
 * One transcript, or '' when that episode has none yet.
 *
 * Episode three has no text at the time of writing, and the disclosure under it
 * simply does not render — a «متن پادکست» button that opens an empty panel is
 * worse than no button.
 *
 * @param string $slug Episode slug.
 * @return string Raw text, markers and all.
 */
function zandi_podcast_transcript( $slug ) {
	$all = zandi_podcast_transcripts();

	return isset( $all[ $slug ] ) ? (string) $all[ $slug ] : '';
}

/**
 * Whether a run of text is wholly French.
 *
 * Delegates to the placement test's detector rather than repeating the regex.
 * That helper is generic — it asks «Latin letters and no Arabic ones» — and it
 * only lives in inc/placement.php because that is where the need first came up.
 * Moving it would mean editing a file this work has no business in.
 *
 * @param string $text Text to inspect.
 * @return bool
 */
function zandi_podcast_is_french( $text ) {
	if ( function_exists( 'zandi_placement_is_french' ) ) {
		return zandi_placement_is_french( $text );
	}

	return (bool) preg_match( '/\p{Latin}/u', $text ) && ! preg_match( '/\p{Arabic}/u', $text );
}

/**
 * The direction attributes the ELEMENT holding this line needs.
 *
 * On the element, never on a span inside it. A French sentence wrapped in an
 * isolated span inside a right-to-left paragraph gets its characters in the
 * right order and its block still right-aligned, so the sentence hangs off the
 * wrong edge — and a transcript is forty of those in a row. Putting direction
 * on the block makes `text-align: start` resolve to left for the French and to
 * right for the Persian around it, with no physical alignment anywhere.
 *
 * @param string $text Line of the transcript.
 * @return string Attribute string with a leading space, or ''.
 */
function zandi_podcast_dir_attrs( $text ) {
	return zandi_podcast_is_french( $text ) ? ' dir="ltr" lang="fr"' : '';
}

/**
 * Escapes one line for output.
 *
 * A wholly French line is escaped and left to the `dir="ltr"` on its element. A
 * line that mixes the two goes through zandi_bidi(), which isolates the Latin
 * run so the bidi algorithm cannot reorder it against the Persian.
 *
 * @param string $text Line of the transcript.
 * @return string Escaped HTML.
 */
function zandi_podcast_text( $text ) {
	return zandi_podcast_is_french( $text ) ? esc_html( $text ) : zandi_bidi( $text );
}

/**
 * Turns a transcript's markers into typed blocks.
 *
 * The owner writes these in a plain-text shape with four markers — see the
 * header of inc/data/podcast-transcripts.php. Parsing them here means she can
 * paste the next transcript in the same shape and it renders, instead of
 * somebody hand-writing list markup for two thousand characters of French.
 *
 * ORDER MATTERS in the checks below: «●●» has to be tested before «●», or every
 * group lead is read as an ordinary bullet.
 *
 * @param string $raw Raw transcript.
 * @return array<int,array{type:string,text:string}>
 */
function zandi_podcast_transcript_blocks( $raw ) {
	$blocks = array();

	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$line = trim( $line );

		if ( '' === $line ) {
			// A blank line closes the group above it; runs of them count once.
			if ( $blocks && 'break' !== end( $blocks )['type'] ) {
				$blocks[] = array( 'type' => 'break', 'text' => '' );
			}

			continue;
		}

		if ( 0 === strpos( $line, '■' ) ) {
			$type = 'title';
			$line = ltrim( substr( $line, strlen( '■' ) ) );
		} elseif ( 0 === strpos( $line, '●●' ) ) {
			$type = 'lead';
			$line = ltrim( substr( $line, strlen( '●●' ) ) );
		} elseif ( 0 === strpos( $line, '●' ) ) {
			$type = 'item';
			$line = ltrim( substr( $line, strlen( '●' ) ) );
		} elseif ( 0 === strpos( $line, '○' ) ) {
			$type = 'subitem';
			$line = ltrim( substr( $line, strlen( '○' ) ) );
		} else {
			$type = 'text';
		}

		if ( '' === $line ) {
			continue;
		}

		$blocks[] = array( 'type' => $type, 'text' => $line );
	}

	// A trailing separator would render as an empty group.
	while ( $blocks && 'break' === end( $blocks )['type'] ) {
		array_pop( $blocks );
	}

	return $blocks;
}

/**
 * Prints a parsed transcript.
 *
 * Bullets are gathered into real <ul> runs rather than printed as a flat stack
 * of paragraphs: «● Dater de» and the two examples under it are a list, and a
 * screen reader that announces «list, ۳ items» is telling the student something
 * the visual bullets already tell everybody else.
 *
 * Every line gets its direction on its OWN element — see zandi_podcast_dir_attrs().
 * A transcript is forty French sentences in a right-to-left page, and getting
 * this wrong does not mangle one word, it right-aligns the entire text.
 *
 * @param string $raw Raw transcript.
 * @return void
 */
function zandi_podcast_render_transcript( $raw ) {
	$blocks = zandi_podcast_transcript_blocks( $raw );

	if ( ! $blocks ) {
		return;
	}

	$open_list = false;

	foreach ( $blocks as $block ) {
		$is_item = in_array( $block['type'], array( 'item', 'subitem' ), true );

		// Close the run as soon as something that is not a bullet turns up.
		if ( $open_list && ! $is_item ) {
			echo '</ul>';
			$open_list = false;
		}

		if ( $is_item && ! $open_list ) {
			echo '<ul class="pod-tr__list">';
			$open_list = true;
		}

		$dir  = zandi_podcast_dir_attrs( $block['text'] );
		$text = zandi_podcast_text( $block['text'] );

		switch ( $block['type'] ) {
			case 'title':
				printf( '<h4 class="pod-tr__title"%s>%s</h4>', $dir, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				break;

			case 'lead':
				printf( '<p class="pod-tr__lead"%s>%s</p>', $dir, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				break;

			case 'item':
				printf( '<li class="pod-tr__item"%s>%s</li>', $dir, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				break;

			case 'subitem':
				printf( '<li class="pod-tr__item pod-tr__item--sub"%s>%s</li>', $dir, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				break;

			case 'break':
				echo '<hr class="pod-tr__break" aria-hidden="true">';
				break;

			default:
				printf( '<p class="pod-tr__text"%s>%s</p>', $dir, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
	}

	if ( $open_list ) {
		echo '</ul>';
	}
}

/**
 * Everything the page says.
 *
 * @return array<string,string>
 */
function zandi_podcast_copy() {
	return apply_filters(
		'zandi_podcast_copy',
		array(
			'eyebrow'        => 'پادکست',
			'title'          => 'پادکست Bonjour Monjour',
			'lead'           => 'هر قسمت پر از مکالمه‌های کاربردی و نکته‌های گرامری و فرهنگیه. همون چیزهایی که کمک می‌کنه راحت‌تر و با اعتماد به نفس بیشتر فرانسه حرف بزنی.',
			'meta'           => 'پادکست فرانسه Bonjour Monjour؛ ۱۰۰ قسمت کوتاه با متن کامل، برای تقویت مکالمه و شنیدار.',
			'facts_title'    => 'توش چیه',
			'plans_title'    => 'اشتراک',
			'plans_lead'     => 'قسمت‌ها توی یه گروه تلگرام خصوصی منتشر می‌شن. اشتراک رو که بگیری، درِ گروه برات باز می‌شه.',
			'plan_cta'       => 'خرید اشتراک',
			'plan_soon'      => 'به‌زودی',
			'plan_featured'  => 'به‌صرفه‌ترین',
			'expiry_note'    => 'وقتی اشتراکت تموم بشه، اگه تمدید نکنی دسترسیت بسته می‌شه.',
			'toman'          => 'تومان',
			'hero_cta'       => 'خرید اشتراک',
			'hero_from'      => 'از',
			'hero_listen'    => 'اول گوش بده',
			'cover_alt'      => 'کاور پادکست Bonjour Monjour',
			'episodes_title' => 'قسمت‌های رایگان',
			'episodes_lead'  => 'چند قسمت کامل، بدون خرید. گوش بده و ببین به دردت می‌خوره یا نه.',
			'transcript_show' => 'متن پادکست',
			'play'            => 'پخش',
			'pause'           => 'توقف',
			'seek'            => 'جابه‌جایی توی قسمت',
			'episodes_soon'  => 'قسمت‌های رایگان به‌زودی همین‌جا می‌آن.',
			'episodes_soon_body' => 'چند قسمت کامل می‌ذارم که قبل از خرید گوش بدی و ببینی به دردت می‌خوره یا نه.',
			'chapters_title' => 'سرفصل‌ها',
			'chapters_lead'  => 'روی هر فصل بزن تا ببینی توش چی یاد می‌گیری.',
			'chapter_count'  => 'قسمت',
			'chapter_topics' => 'موضوع',
			'chapters_stats_chapters' => 'فصل',
			'chapters_soon'  => 'سرفصل‌ها به‌زودی اینجا قرار می‌گیره.',
			'chapters_soon_body' => 'دارم فصل‌ها رو مرتب می‌کنم تا دقیق بدونی توی هر بخش چی یاد می‌گیری.',
			'how_title'      => 'چطور کار می‌کنه',
			'how_steps'      => array(
				'اشتراک رو از همین صفحه می‌گیری.',
				'از پنل کاربریت تلگرامت رو وصل می‌کنی. یه بار، همین اول.',
				'ربات درِ گروه رو برات باز می‌کنه و قسمت‌ها همون‌جان.',
			),
			'panel_title'    => 'پادکست من',
			'panel_none'     => 'هنوز اشتراک پادکست نداری.',
			'panel_none_body' => '۱۰۰ قسمت کوتاه با متن کامل، توی یه گروه تلگرام خصوصی. هر قسمت حدود ۱۵ دقیقه.',
			'panel_none_cta' => 'دیدن اشتراک‌ها',
			'panel_active'   => 'اشتراکت فعاله',
			'panel_until'    => 'فعال تا',
			'panel_left'     => 'روز مونده',
			'panel_grace'    => 'اشتراکت تموم شده — امروز آخرین فرصت تمدیده.',
			'panel_expired'  => 'اشتراکت تموم شده و دسترسیت بسته شده.',
			'panel_renew'    => 'تمدید اشتراک',
			'panel_connect'  => 'اتصال به تلگرام',
			'panel_connect_note' => 'یه بار این دکمه رو بزن تا ربات بفهمه کدوم حساب تلگرام مال توئه. تا وصلش نکنی نمی‌تونه راهت بده — و اگه قبلاً زدی، دوباره زدنش هیچ اشکالی نداره.',
			'panel_connected'    => 'تلگرامت وصله',

			/*
			 * The bundle, as four lines rather than one sentence.
			 *
			 * It was a sentence — «۳۰ روز اشتراک رایگان پادکست Bonjour Monjour،
			 * همراه این دوره» — and the owner's verdict on 12 September 2026 was
			 * that a sentence reads as fine print however it is styled. Nobody
			 * scanning a sales page reads a line of body copy under a button.
			 * Four short pieces can be given four different sizes, and the eye
			 * lands on the biggest one, which is the number.
			 *
			 * Never write ۳۰ into `perk_value` — `%s` is the day count from the
			 * catalogue, and hard-coding it means the number has to be hunted
			 * down in four files the day the offer changes.
			 */
			'perk_eyebrow'       => 'هدیه ثبت‌نام',
			'perk_value'         => '%s روز رایگان',
			'perk_detail'        => 'اشتراک پادکست',
			'perk_name'          => 'Bonjour Monjour',

			/*
			 * The link's accessible name. «Bonjour Monjour» alone is what a
			 * screen reader would otherwise announce, and out of the visual
			 * hierarchy that is two French words with no hint that they are a
			 * page. It must CONTAIN the visible text — WCAG 2.5.3 — so that
			 * somebody using voice control can say what they can see.
			 */
			'perk_link_sr'       => 'صفحه پادکست Bonjour Monjour',

			/*
			 * THE PANEL'S VERSION IS THE SAME COMPONENT TURNED DOWN, and it is
			 * deliberately one line where the course page's is four. The course
			 * page is selling to somebody who has not paid, so the bonus has to
			 * be noticed while they scroll. /panel/ is read by somebody who
			 * already bought it, and there the only live question is «is it on,
			 * and what do I do next» — so the days collapse into the label and
			 * the state line gets the space instead.
			 */
			'perk_panel_title'   => 'هدیه ثبت‌نام: %s روز رایگان اشتراک پادکست',
			'perk_panel_on'      => 'فعال شده — از «پادکست من» تلگرامت رو وصل کن تا درِ گروه باز بشه.',
			'perk_panel_off'     => 'مهلتش تموم شده. از «پادکست من» می‌تونی تمدیدش کنی.',
			'perk_panel_cta'     => 'پادکست من',

			// The receipt page, seconds after the gateway returns.
			'perk_receipt'       => '%s روز اشتراک رایگان پادکست هم همراه این دوره برات فعال شد.',
		)
	);
}

/* =========================================================================
 * 8. The bundle, on the page
 *
 * Buying a course grants podcast days — that much is settled in section 3 and
 * happens whether or not anything is drawn. This section is the telling: a
 * small bonus card under every «ثبت‌نام» button, and one sentence on the
 * receipt.
 *
 * IT TOOK THREE GOES AND THE TWO FAILURES ARE WORTH KEEPING, because both were
 * reasonable and both were wrong in the same direction.
 *
 *   A filled lavender pill with a 🎁 on it. Loud, and loud in the register of a
 *   discount coupon — the one thing a page modelled on Apple and Stripe cannot
 *   be. Rejected the day it shipped.
 *
 *   Then a hairline row with one muted sentence in it. Quiet, tasteful, and
 *   invisible: it read as another course detail, and nobody scanning a sales
 *   page reads a line of body copy under a button. Rejected too.
 *
 * The mistake both times was treating this as ONE THING that needed to be
 * turned up or down. It is four things, and they are not equally important. A
 * sentence gives them all the same size and hides the number inside it; four
 * elements at four sizes let the eye land on «۳۰ روز رایگان» first, the link
 * second and the label last, which is the order somebody actually wants them.
 * Nothing about the third version is louder than the second — the type is the
 * same navy, the card is a pale ground with a hairline. It is only sorted.
 *
 * ONLY «Bonjour Monjour» IS A LINK, and the card itself must never become one.
 * A bonus under a buy button that swallows the click is a way off the checkout
 * at the moment somebody had decided to take it.
 *
 * IT WAS ALSO THE FIRST PUBLIC LINK TO /podcast/, while the page was still
 * noindex for review. The menu has carried one too since 29 October 2026.
 * ====================================================================== */

/**
 * The bonus card, under a course page's enrol control.
 *
 * Printed from inside zandi_enrol_control() rather than from the four partials
 * that call it, for the reason written above that function: the hero card, the
 * syllabus, the support callout and the closing block each render an enrol
 * control, and four copies of anything attached to it will not stay in
 * agreement. One caller, four appearances.
 *
 * ONE COMPONENT, TWO LOOKS, AND THE SECOND ONE IS SIX CUSTOM PROPERTIES. Three
 * of the four sit on white; the support callout is a navy panel where a cream
 * card would be a hole in it. Every colour the card uses is a `--perk-*`
 * variable, so the dark variant redefines those six and inherits the whole of
 * the layout, the type scale and the badge — which is what makes it read as the
 * same component rather than as a second one that happens to be nearby. The
 * swap lives in courses.css beside the identical inversion the primary button
 * already needs there, so a block that inverts one inverts the other.
 *
 * Nothing is printed when the course carries no perk, so a fourth course added
 * without a `podcast_days` entry renders exactly what it renders today.
 *
 * @param string $slug Course slug.
 * @return void
 */
function zandi_podcast_perk( $slug ) {
	$days = function_exists( 'zandi_course_podcast_days' ) ? zandi_course_podcast_days( $slug ) : 0;

	if ( ! $days ) {
		return;
	}

	$copy = zandi_podcast_copy();

	/*
	 * dir="ltr" ON THE NAME SPAN, AND THE ARROW OUTSIDE IT. A Latin name sitting
	 * in a Persian sentence has to be isolated or the bidi algorithm lays it out
	 * against its neighbours; `[dir]` carries `unicode-bidi: isolate` in the
	 * user-agent stylesheet, so the attribute is the isolation.
	 *
	 * WHICH ELEMENT CARRIES IT DECIDES WHICH SIDE THE ARROW LANDS ON, and the
	 * first attempt put it on the anchor and got this backwards. Inside an LTR
	 * isolate the arrow follows «Monjour» and so sits at the isolate's RIGHT
	 * edge — which, in a right-to-left line, is the edge nearest the Persian
	 * that precedes it. It rendered as «اشتراک پادکست ↗ Bonjour Monjour», the
	 * arrow apparently belonging to the Persian word. Caught by screenshot.
	 *
	 * Isolating the name alone leaves the arrow in the paragraph's own RTL
	 * context, where following the name means sitting to its left — «Bonjour
	 * Monjour ↗» as read. It stays inside the anchor so it is part of the link
	 * and moves with it, and `lang="fr"` stays on the name alone: the arrow is
	 * not French, and a screen reader changing voice for a piece of punctuation
	 * is a stumble.
	 */
	$link = sprintf(
		'<a class="c-perk__link" href="%1$s" aria-label="%2$s"><span class="c-perk__name" dir="ltr" lang="fr">%3$s</span>%4$s</a>',
		esc_url( zandi_podcast_url() ),
		esc_attr( $copy['perk_link_sr'] ),
		esc_html( $copy['perk_name'] ),
		zandi_get_icon( 'arrowUpRight', array( 'class' => 'c-perk__arrow', 'stroke' => 2 ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed registry, escaped in inc/icons.php.
	);

	/*
	 * Four elements, four sizes, and the order on screen is not the order of
	 * importance — that is the whole point of the rebuild. The eye is meant to
	 * land on the value first, the link second and the eyebrow last, so the
	 * value is the only thing set large and the eyebrow is the only thing set
	 * in the accent colour. See section 5 of assets/css/courses.css.
	 */
	?>
	<div class="c-perk">
		<p class="c-perk__eyebrow">
			<span class="c-perk__badge"><?php zandi_icon( 'gift', array( 'stroke' => 1.6 ) ); ?></span>
			<?php echo esc_html( $copy['perk_eyebrow'] ); ?>
		</p>

		<p class="c-perk__value"><?php echo esc_html( sprintf( $copy['perk_value'], zandi_fa_digits( (string) $days ) ) ); ?></p>

		<p class="c-perk__detail">
			<?php
			echo esc_html( $copy['perk_detail'] ) . ' ';
			echo $link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above.
			?>
		</p>
	</div>
	<?php
}

/**
 * The bonus line on the WooCommerce receipt, beside the licence note.
 *
 * A student who has just paid is told where the licence will appear —
 * zandi_woo_thankyou_licence_note() does that — and until now was told nothing
 * at all about the month of podcast their money also bought. A gift nobody is
 * told about is a gift nobody uses, and this one needs one more step from them
 * afterwards, so it cannot be left to be discovered.
 *
 * Returns a string rather than printing, because the receipt's note is one
 * paragraph and this belongs inside it rather than as a second box under it.
 *
 * @param WC_Order|null $order The order just paid for.
 * @return string Empty when the order carries no course that grants days.
 */
function zandi_podcast_gift_receipt_line( $order ) {
	if ( ! $order || ! method_exists( $order, 'get_items' ) ) {
		return '';
	}

	// Same guard as zandi_podcast_item_days(): the course lookup is the bridge's.
	if ( ! function_exists( 'zandi_product_course_slug' ) || ! function_exists( 'zandi_course_podcast_days' ) ) {
		return '';
	}

	$days = 0;

	foreach ( $order->get_items() as $item ) {
		$slug = (string) zandi_product_course_slug( (int) $item->get_product_id() );

		if ( '' !== $slug ) {
			$days += zandi_course_podcast_days( $slug );
		}
	}

	if ( ! $days ) {
		return '';
	}

	$copy = zandi_podcast_copy();

	return sprintf( $copy['perk_receipt'], zandi_fa_digits( (string) $days ) );
}
