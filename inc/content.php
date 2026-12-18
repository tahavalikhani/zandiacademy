<?php
/**
 * Homepage copy.
 *
 * Voice: the same one as the course pages — second person singular («تو»),
 * warm, direct, no institutional Persian. If a sentence would sound at home in
 * a bank brochure, it is wrong for this brand.
 *
 * FACTS ONLY. Everything here is drawn from what the academy actually offers.
 * Where a real figure or detail is missing the value is left empty and marked
 * TODO — it is not invented. An earlier draft of this file carried fabricated
 * student counts, invented instructors and a placeholder Tehran address; all of
 * it has been removed.
 *
 * NEVER claim: a money-back guarantee, installment payments, or a completion
 * certificate. The academy offers none of the three.
 *
 * @package Zandi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Academy identity.
 *
 * @return array{name:string,tagline:string,description:string}
 */
function zandi_site() {
	return apply_filters(
		'zandi_site',
		array(
			'name'        => 'آکادمی زندی',
			'tagline'     => 'آموزش زبان فرانسه',
			'description' => 'آکادمی زبان فرانسه زندی، فرانسه رو همون‌طور که واقعاً حرف زده می‌شه به فارسی‌زبان‌ها یاد می‌ده. مستقیم از پاریس.',
		)
	);
}

/**
 * The homepage's title and meta description.
 *
 * Separate from zandi_site() because these two strings have a different job.
 * zandi_site() is how the academy describes itself; these are what a person
 * sees in a list of ten Google results, and they have to carry the phrase that
 * person typed — «آموزش زبان فرانسه آنلاین».
 *
 * THE HERO <h1> IS NOT THIS. It stays «فرانسوی رو آسون یاد بگیر!»: it is the
 * brand's voice and the first thing a visitor reads, and stuffing a search
 * phrase into it would cost more than the ranking is worth. The keyword lives
 * here, in the title and the description, where it belongs.
 *
 * Every claim below is on a page a human can read: Paris (hero), three video
 * courses A1–B1 (inc/courses.php), 24-hour support and the end-of-course
 * interview (zandi_faqs()). Nothing here is invented to fill the character
 * count.
 *
 * @return array{title:string,description:string}
 */
function zandi_home_meta() {
	return apply_filters(
		'zandi_home_meta',
		array(
			'title'       => 'آموزش زبان فرانسه آنلاین از صفر تا مکالمه | آکادمی زندی',
			'description' => 'آموزش زبان فرانسه آنلاین با شیما زندی، مدرس ساکن پاریس. سه دوره ویدیویی از سطح پایه A1 تا B1، با پشتیبانی ۲۴ ساعته، تصحیح تمرین و مصاحبه پایان دوره.',
		)
	);
}

/**
 * Copy for the 404 page.
 *
 * @return array<string,string>
 */
function zandi_not_found() {
	return apply_filters(
		'zandi_not_found',
		array(
			'title'       => 'این صفحه پیدا نشد',
			'description' => 'شاید آدرس عوض شده، شاید یه حرف توی لینک جا افتاده. از اینجا می‌تونی برگردی سر جای درست.',
			'primary'     => array( 'label' => 'دوره‌ها رو ببین', 'url' => zandi_section_url( 'courses' ) ),
			'secondary'   => array( 'label' => 'بپرس', 'url' => zandi_support_url() ),
		)
	);
}

/**
 * The نماد اعتماد الکترونیکی seal, exactly as eNamad issued it.
 *
 * Verbatim, and that is a hard requirement rather than a preference. eNamad's
 * own guidance (enamad.ir/logohelp) is explicit on three points:
 *
 *   «لوگو اینماد حتما باید روی صفحه اصلی قرار گیرد»
 *      — it has to be on the homepage. The footer is on every page, so it is.
 *
 *   «لوگو اینماد باید بدون هیچگونه ویرایشی و عینا مطابق آنچه در پنل کاربری
 *    شما … آمده است روی سایت قرار گیرد»
 *      — no edits of any kind, character for character.
 *
 *   «برای درج لوگو اینماد … از یک ادیتور html ساده مانند notepad استفاده
 *    نمایید چون برخی cms ها مانند وردپرس به‌صورت خودکار لوگوی اینماد را
 *    ویرایش کرده و پارامترها را تغییر می‌دهند و لوگو نمایش داده نمی‌شود»
 *      — WordPress is named, by name, as a CMS that rewrites this markup and
 *        breaks the seal.
 *
 * That last point is why this lives in a PHP template and not in a page, a
 * post, a widget or a block. Content that goes through the editor is filtered
 * on the way in and on the way out — wp_targeted_link_rel() adds rel attributes
 * to target="_blank" links, and TinyMCE and the block parser both normalise
 * attributes they do not recognise, which is fatal to the non-standard `code`
 * attribute below. Nothing here passes through any of that: the string is held
 * in a nowdoc, so PHP does not interpolate or escape a single character, and
 * footer.php echoes it untouched.
 *
 * Specifically do NOT "tidy" any of this:
 *
 *   - `referrerpolicy='origin'` on BOTH elements. eNamad's server reads the
 *     referrer to confirm the seal is being served from the domain it was
 *     issued to. Strip it and the image 403s.
 *   - No `rel` attribute. eNamad: «عبارت rel="noopener noreferrer" باعث عدم
 *     نمایش لوگو در سایت شما میشود». Every modern browser already applies
 *     noopener implicitly to target="_blank", so there is no security cost to
 *     leaving it off — the reverse-tabnabbing hole this would otherwise open
 *     was closed by browsers in 2021.
 *   - The `code` attribute on the <img>. Not valid HTML; eNamad wants it there.
 *   - The single quotes, the unescaped `&`, the empty `alt`.
 *   - The `src`. The image must be fetched from trustseal.enamad.ir on every
 *     load. Self-hosting a copy is what «قرار دادن تصویر لوگوی اینماد» forbids,
 *     and eNamad treats tampering with the mark as a criminal matter.
 *
 * The seal is issued to one domain. It will not render on a different one, and
 * a .com seal does not work on a .ir domain even if one redirects to the other.
 *
 * Sizing and placement are done in style.css, on the wrapper — never by editing
 * the markup.
 *
 * @return string
 */
function zandi_enamad_issued_seal() {
	return <<<'HTML'
<a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=7289224&Code=48q0yxLFetDLgVLe46LrH99ClqmV784E'><img referrerpolicy='origin' src='https://trustseal.enamad.ir/logo.aspx?id=7289224&Code=48q0yxLFetDLgVLe46LrH99ClqmV784E' alt='' style='cursor:pointer' code='48q0yxLFetDLgVLe46LrH99ClqmV784E'></a>
HTML;
}

/**
 * The seal as it must be printed on this site.
 *
 * The issued markup above, plus exactly one attribute: `data-no-lazy="1"`.
 *
 * This is not decoration, and it is not a change to the mark. LiteSpeed Cache
 * is active on this install, and its Lazy Load rewrites every `<img src=...>`
 * in the page to `data-src` with a placeholder, expecting its own script to
 * swap them back when the image scrolls into view. For the eNamad seal that is
 * fatal twice over:
 *
 *   1. The browser never requests the image at all. Confirmed on the live site
 *      on 19 August 2026 — DevTools' network panel, filtered to `logo.aspx`,
 *      recorded zero requests while the footer showed an empty white tile.
 *   2. eNamad's own verification crawler reads the page looking for the logo
 *      URL in a `src`. After the rewrite there is no `src` to find, so lazy
 *      loading breaks the seal's *verification* as well as its display.
 *
 * So this attribute makes eNamad's requirements more likely to be met, not
 * less. It is the escape hatch LiteSpeed documents for exactly this case, and
 * WP Rocket and Perfmatters honour the same attribute, so swapping the cache
 * plugin does not reopen the hole.
 *
 * Nothing eNamad issued is touched: the id, the Code, the src, both
 * `referrerpolicy` attributes, the non-standard `code` attribute, the empty
 * alt, the inline style and the absence of `rel` are all exactly as delivered.
 * zandi_enamad_issued_seal() above holds that string on its own so it stays
 * auditable, and the test harness compares it byte for byte.
 *
 * If eNamad ever objects, this is one filter away from being switched off:
 *
 *     add_filter( 'zandi_enamad_no_lazy', '__return_false' );
 *
 * — but expect the seal to stop rendering again while LiteSpeed's Lazy Load is
 * on, in which case exclude `trustseal.enamad.ir` under
 * LiteSpeed Cache → Page Optimization → Media Excludes instead.
 *
 * @return string
 */
function zandi_enamad_seal() {
	$seal = zandi_enamad_issued_seal();

	if ( ! apply_filters( 'zandi_enamad_no_lazy', true ) ) {
		return $seal;
	}

	/*
	 * Anchored on `<img ` so only the image is touched and the surrounding
	 * anchor is left exactly as issued. One replacement, never more.
	 */
	return preg_replace( '/<img /', '<img data-no-lazy="1" ', $seal, 1 );
}

/**
 * Trust badges for the footer.
 *
 * نماد اعتماد ships by default — the academy's domain was verified on
 * 12 August 2026 and the seal is unconditional site identity. The ZarinPal
 * badge is added on the filter by inc/woocommerce.php, and only while the
 * gateway is actually enabled: a payment badge on a site that cannot take
 * payment is the one kind of trust mark that costs trust rather than building
 * it.
 *
 * Each entry is a block of markup keyed by a slug, so a badge can be added or
 * dropped without touching footer.php.
 *
 * @return array<string,string> Slug => markup.
 */
function zandi_trust_badges() {
	$badges = array(
		'enamad' => zandi_enamad_seal(),
	);

	/**
	 * Filters the footer trust badges.
	 *
	 * @param array<string,string> $badges Slug => markup.
	 */
	return (array) apply_filters( 'zandi_trust_badges', $badges );
}

/**
 * Primary navigation.
 *
 * @return array<int,array{label:string,href:string}>
 */
function zandi_navigation() {
	/*
	 * Real URLs, not on-page anchors. Every nav item is its own page, so a
	 * visitor can link to «دوره‌ها» or «سوالات متداول» directly and the browser
	 * back button behaves the way they expect.
	 */
	$items = array(
		array( 'label' => 'خانه', 'href' => home_url( '/' ) ),
		array( 'label' => 'دوره‌ها', 'href' => zandi_section_url( 'courses' ) ),
	);

	/*
	 * «پادکست» since 29 October 2026, when the owner asked for it in the menu —
	 * the moment the page was announced, so zandi_podcast_noindex() opened the
	 * same day. Beside «دوره‌ها» because it is the other thing the site sells.
	 * inc/podcast.php is always loaded on the site; the check is for a caller
	 * that loads this file alone.
	 */
	if ( function_exists( 'zandi_podcast_url' ) ) {
		$items[] = array( 'label' => 'پادکست', 'href' => zandi_podcast_url() );
	}

	/*
	 * «صرف فعل» since 9 December 2026, when the owner asked for the
	 * conjugation tool in the menu. After «پادکست»: the things the site sells
	 * come first, then the free tool, then the pages about the academy.
	 * zandi_conjugation_url() lives in inc/conjugation-route.php, the small
	 * part every request carries — building this link never loads the tool.
	 */
	if ( function_exists( 'zandi_conjugation_url' ) ) {
		$items[] = array( 'label' => 'صرف فعل', 'href' => zandi_conjugation_url() );
	}

	return apply_filters(
		'zandi_navigation',
		array_merge(
			$items,
			array(
				/*
				 * «روش تدریس» and «سوالات متداول» were tabs here until 7 September
				 * 2026. Both were dropped because their own page said nothing the
				 * homepage does not: the method blocks are a scroll away at #about,
				 * and the questions are on the homepage, on every course page and
				 * now under the contact cards. A six-item menu that spends two of
				 * them on duplicates is the reason to cut, not the layout.
				 * zandi_retired_sections() keeps the old URLs working.
				 */
				array( 'label' => 'درباره من', 'href' => zandi_section_url( 'about' ) ),
				array( 'label' => 'تماس', 'href' => zandi_section_url( 'contact' ) ),
			)
		)
	);
}

/**
 * Fallback navigation, used when no menu is assigned to the `primary` location.
 *
 * @return array<int,array{label:string,url:string}>
 */
function zandi_fallback_nav() {
	$items = array();

	foreach ( zandi_navigation() as $item ) {
		$items[] = array(
			'label' => $item['label'],
			'url'   => $item['href'],
		);
	}

	return apply_filters( 'zandi_fallback_nav', $items );
}

/**
 * Hero.
 *
 * @return array<string,mixed>
 */
function zandi_hero() {
	return apply_filters(
		'zandi_hero',
		array(
			// Empty hides the badge; the hero renders it only when set.
			'badge'       => '',
			'title'       => 'فرانسوی رو آسون یاد بگیر!',
			'description' => 'من شیما زندی‌ام، توی پاریس زندگی می‌کنم و فرانسه درس می‌دم. اینجا از جلسه اول حرف می‌زنی، حتی اگه غلط باشه. چون غلط گفتن قدم اوله، سکوت هیچ قدمی نیست.',
			/*
			 * TWO WAYS IN (owner, 6 December 2026). Someone starting from nothing
			 * goes straight to A1; someone who has studied before goes to the
			 * free placement test (owner, 17 December 2026 — it went to the
			 * catalogue until then), whose result names the course to take.
			 * These replaced «دوره‌ها رو ببین» and «روش تدریسم رو ببین». A third
			 * button to the placement test, and «A2 - B1» on the second, were both
			 * tried on 6 December and taken back off by the owner: still two
			 * buttons, still her words.
			 *
			 * The intro, not ?start=1: it is the instructions somebody reads
			 * before the first question.
			 */
			'primary'     => array(
				'label' => 'شروع زبان فرانسه (از صفر)',
				'url'   => zandi_course_url( 'a1' ),
			),
			'secondary'   => array(
				'label' => 'قبلا زبان فرانسه خوندم',
				'url'   => function_exists( 'zandi_placement_url' ) ? zandi_placement_url() : zandi_section_url( 'courses' ),
			),
			/*
			 * The three ticked lines under the buttons are gone. Everything they
			 * said is said again a few hundred pixels further down — the stats
			 * band, the method blocks and the FAQ each carry one of them.
			 */
			'highlights'  => array(),
		)
	);
}

/**
 * Trust figures.
 *
 * Every number here is real or derived from the catalogue — the follower count
 * from Instagram, the session total from the three published courses
 * (۷۸ + ۱۰۰ + ۵۹). Do not add a figure that cannot be pointed at.
 *
 * @return array<int,array<string,mixed>>
 */
function zandi_stats() {
	return apply_filters(
		'zandi_stats',
		array(
			array(
				/*
				 * The owner's figure for students taught, replacing the Instagram
				 * follower count. In RTL the suffix span sits to the left of the
				 * number, so '+' renders as «+۵۰۰».
				 *
				 * TODO: confirm the caption reads the way she wants — it only
				 * restates the number, and is the one line here she has not
				 * written herself.
				 */
				'icon'    => 'users',
				'value'   => 500,
				'suffix'  => '+',
				'label'   => 'زبان‌آموز',
				'caption' => 'کسانی که تا حالا با من شروع کردن',
			),
			array(
				'icon'    => 'play',
				'value'   => 237,
				'suffix'  => '',
				'label'   => 'جلسه ویدیویی',
				'caption' => 'توی سه سطح پایه، متوسط و پیشرفته',
			),
			array(
				'icon'    => 'chat',
				'value'   => 24,
				'suffix'  => ' ساعته',
				'label'   => 'پشتیبانی',
				'caption' => 'واقعاً ۲۴ ساعته، نه فقط ساعت اداری',
			),
			array(
				'icon'    => 'graduation',
				'value'   => 15,
				'suffix'  => ' دقیقه',
				'label'   => 'مصاحبه پایان دوره',
				'caption' => 'رودررو با خودم، توی گوگل میت',
			),
		)
	);
}

/**
 * Teaching method — the four blocks, shared with the course pages.
 *
 * @return array<int,array<string,string>>
 */
function zandi_features() {
	return apply_filters(
		'zandi_features',
		array(
			array(
				'icon'        => 'chat',
				'title'       => 'مکالمه‌محور، نه گرامرمحور',
				'description' => 'از همون جلسه اول جمله می‌سازی. گرامر پشت جمله میاد، نه جلوش.',
			),
			array(
				'icon'        => 'globe',
				'title'       => 'فرانسه‌ای که واقعاً حرف زده می‌شه',
				'description' => 'چیزی که درس می‌دم همونیه که توی مترو و مغازه و اداره می‌شنوم، نه فرانسه‌ای که فقط توی کتاب‌ها هست.',
			),
			array(
				'icon'        => 'clock',
				'title'       => 'با ریتم خودت',
				'description' => 'دوره آفلاینه. اگر یه هفته عقب بیفتی هیچ اتفاقی نمی‌افته، چون ویدیوها همیشه سر جاشونن.',
			),
			array(
				'icon'        => 'lifebuoy',
				'title'       => 'تنها نیستی',
				'description' => 'بزرگ‌ترین دلیل نصفه رها کردن زبان، تنهاییه. اینجا هر وقت گیر کنی جواب می‌گیری، تکالیف تصحیح‌شده هست و آخرش خود من هستم.',
			),
		)
	);
}

/**
 * The published catalogue.
 *
 * Mirrors inc/courses.php — the three live courses link through to their own
 * landing pages. Upcoming courses are marked and do not pretend to be on sale.
 *
 * The homepage passes false. It shows only the three courses a visitor can
 * actually buy and sends anyone who wants the rest to /courses/ through the
 * «دوره‌های بیشتر» button, so the section ends within a screen instead of
 * trailing off into «به‌زودی» cards nobody can act on. The section page passes
 * true and stays the full catalogue.
 *
 * @param bool $include_upcoming Whether to append the not-yet-published courses.
 * @return array<int,array<string,string>>
 */
function zandi_courses( $include_upcoming = true ) {
	$catalogue = array();
	$soon      = array();

	foreach ( zandi_courses_data() as $course ) {
		// A page still being written is reachable by its address and listed nowhere.
		if ( zandi_course_is_draft( $course['slug'] ) ) {
			continue;
		}

		$card = array(
			/*
			 * The card template reads `slug` to find the cover's smaller
			 * widths. It was missing until 24 September 2026, so every card
			 * raised an undefined-key warning and was sent the full 800px cover
			 * — the srcset added on 2 September never reached a phone.
			 */
			'slug'        => $course['slug'],
			'title'       => $course['short_name'],
			'level'       => $course['level'],
			'duration'    => $course['sessions_text'],
			'sessions'    => $course['hours_text'],
			'description' => $course['subtitle'],
			'badge'       => '',
			'tone'        => 'navy',
			'url'         => zandi_course_url( $course['slug'] ),
			'price'       => $course['price_toman'],
			'cover'       => zandi_course_cover( $course['slug'] ),
		);

		/*
		 * Announced but not on sale: part of the whole catalogue on /courses/,
		 * after everything that can be bought and marked «به‌زودی», and left
		 * off the homepage, which lists only what somebody can buy today. It
		 * keeps its link — the page is there to be read.
		 */
		if ( ! zandi_course_on_sale( $course['slug'] ) ) {
			$card['badge'] = 'به‌زودی';
			$card['tone']  = 'soft';
			$soon[]        = $card;
			continue;
		}

		$catalogue[] = $card;
	}

	if ( isset( $catalogue[0] ) ) {
		$catalogue[0]['badge'] = 'از صفر شروع کن';
	}

	if ( $include_upcoming ) {
		$catalogue = array_merge( $catalogue, $soon );
	}

	if ( $include_upcoming ) {
		foreach ( zandi_upcoming_courses() as $soon ) {
			$catalogue[] = array(
				'title'       => $soon['title'],
				'level'       => '',
				'duration'    => 'به‌زودی',
				'sessions'    => '',
				'description' => 'هنوز آماده نشده، ولی نزدیکه.',
				'badge'       => 'به‌زودی',
				'tone'        => 'soft',
				'url'         => '',
				'price'       => 0,
				'cover'       => '',
			);
		}
	}

	return apply_filters( 'zandi_courses', $catalogue, $include_upcoming );
}

/**
 * A course's cover artwork.
 *
 * Supplied by the owner, already rendered at 16:10 — the exact ratio `.thumb`
 * reserves — so nothing is cropped or letterboxed. Returns '' when the file is
 * missing, which puts the card back on its engraved abstract composition rather
 * than a broken image.
 *
 * @param string $slug Course slug.
 * @return string URL, or '' when no cover is installed.
 */
function zandi_course_cover( $slug ) {
	$file = 'assets/images/course-' . sanitize_key( $slug ) . '.webp';

	if ( ! file_exists( get_theme_file_path( $file ) ) ) {
		return '';
	}

	/*
	 * Versioned by mtime, like every other asset. This returned the bare URL
	 * until 26 September 2026, while the srcset beside it was already
	 * versioned — so the day the owner's French covers replaced the old ones
	 * under the same filenames, every browser, LiteSpeed and the CDN would
	 * have kept serving the old `src`, and so would og:image in every link
	 * preview. A page showing the old picture at one width and the new one at
	 * another is exactly the half-applied deploy CLAUDE.md warns about.
	 * The guard is for the test stub, which does not load functions.php.
	 */
	$url = function_exists( 'zandi_asset_uri' ) ? zandi_asset_uri( $file ) : get_theme_file_uri( $file );

	return apply_filters( 'zandi_course_cover', $url, $slug );
}

/**
 * The `srcset` for a course cover.
 *
 * Covers are 800px wide because that is what a 3-up card needs at 2× on a
 * desktop. A phone draws the same card about 320px wide and was being sent the
 * whole file — 43 KB for `course-a2` where 13 KB would do. Three covers on the
 * homepage made that the largest avoidable download on the page.
 *
 * Two variants rather than the helper's default three: the original is only
 * 800px, so 960 does not exist and 480/640 sit too close together to be worth
 * two files. 400 covers a 1× phone, 600 a 2× phone and a 1× tablet column, and
 * the original stays as the wide-screen candidate.
 *
 * Returns '' when no variant is installed, exactly as zandi_image_srcset()
 * does, so deleting the files puts the plain `src` back with nothing broken.
 *
 * @param string $slug Course slug.
 * @return string A srcset value, or ''.
 */
function zandi_course_cover_srcset( $slug ) {
	$file = 'assets/images/course-' . sanitize_key( $slug ) . '.webp';

	if ( ! function_exists( 'zandi_image_srcset' ) ) {
		return '';
	}

	return zandi_image_srcset( $file, array( 400, 600 ) );
}

/**
 * The `sizes` describing how wide a course cover is actually drawn.
 *
 * Mirrors `.courses__grid`: one column below 640px, two to 1024px, three above
 * it inside a 1200px container with a 2.5rem gutter and 1.5rem gaps, which
 * lands each card at about 357px. Kept beside the srcset so the two cannot
 * drift apart — a `sizes` that disagrees with the layout makes the browser pick
 * the wrong file, which is worse than sending no srcset at all.
 *
 * @return string
 */
function zandi_course_cover_sizes() {
	return '(min-width: 1024px) 357px, (min-width: 640px) 44vw, calc(100vw - 2.5rem)';
}

/**
 * One item of uploaded media, looked up by attachment slug.
 *
 * Video is the reason this exists, and the reason it resolves against the
 * Media Library rather than against `assets/` like every other image here.
 *
 * A committed video would be wrong twice over. The whole theme is about 2 MB
 * packed and the largest file in it is a 112 KB font; one compressed
 * one-minute clip is several times the entire repository, and git keeps every
 * version of a binary forever, so a single re-encode leaves both copies in
 * history for good. Video is also not part of a deploy — swapping a clip
 * should not need a push, and the owner should not need git to publish one.
 *
 * So the file goes where WordPress already puts media. The owner uploads
 * `course-a1-intro.mp4` through رسانه ← افزودن and WordPress gives the
 * attachment the slug `course-a1-intro`; this finds it there. No settings
 * screen to build, no upload path to remember.
 *
 * Memoised per request and cached in a transient, because the lookup is a
 * database query and a course page asks for two videos and two posters. A
 * miss is cached too — '' is a real answer, and re-querying on every render of
 * a page whose video is not recorded yet is the common case today.
 *
 * @param string $name Attachment slug, e.g. 'course-a1-intro'.
 * @return array{url:string,date:string,mime:string}|array{} Empty when nothing is uploaded.
 */
function zandi_media( $name ) {
	static $memo = array();

	$name = sanitize_key( $name );

	if ( '' === $name ) {
		return array();
	}

	if ( isset( $memo[ $name ] ) ) {
		return $memo[ $name ];
	}

	/*
	 * The `2` is a cache namespace, and it is deliberate. zandi_media() caches a
	 * MISS for a day, so the moment zandi_media_lookup() learned to find files
	 * the slug lookup could not, every slug that had been asked for in the
	 * previous 24 hours was still pinned to the old answer — «به‌زودی» on a page
	 * whose video was now findable, which is indistinguishable from the bug the
	 * fallback was written to cure. Bumping the prefix retires those rows
	 * instantly instead of waiting them out. Bump it again if the lookup ever
	 * changes what it can find.
	 */
	$key    = 'zandi_media2_' . $name;
	$cached = get_transient( $key );

	if ( is_array( $cached ) ) {
		$memo[ $name ] = $cached;

		return $cached;
	}

	$found = zandi_media_lookup( $name );
	$item  = array();

	if ( $found ) {
		$url = wp_get_attachment_url( $found->ID );

		if ( $url ) {
			$item = array(
				'url'  => (string) $url,
				// RFC 3339, which is what schema.org's uploadDate wants.
				'date' => (string) get_post_time( 'c', true, $found ),
				'mime' => (string) get_post_mime_type( $found ),
			);
		}
	}

	set_transient( $key, $item, DAY_IN_SECONDS );
	$memo[ $name ] = $item;

	return $item;
}

/**
 * Finds the attachment behind a theme media slug.
 *
 * `get_page_by_path()` matches an attachment's **post_name**, and post_name is
 * not the filename. WordPress derives it from the title at insert and then
 * uniquifies it, so an upload of `course-b1-intro.mp4` becomes post_name
 * `course-b1-intro-2` the moment anything already holds that slug — including
 * a copy sitting in the trash, which the owner cannot see in رسانه. And a title
 * edited in wp-admin afterwards does NOT rewrite post_name, so the Media
 * Library can list a file as `course-b1-intro` while its slug is something
 * else entirely. The library column shows the title; the lookup used the slug;
 * nothing on screen told the owner the two had diverged.
 *
 * Every document in this repo tells the owner the *filename* is the publishing
 * contract — «upload course-{slug}-{kind}.mp4 and it appears». So the lookup
 * has to honour all three names that upload writes:
 *
 *   1. post_name — the fast, indexed path, and what a clean upload produces.
 *   2. post_title — what رسانه actually displays, and what an owner renaming
 *      a file in wp-admin believes they are setting.
 *   3. `_wp_attached_file` — the real file on disk, which is the only one of
 *      the three the owner typed themselves.
 *
 * Steps 2 and 3 are unindexed, so they run only when step 1 misses, and
 * zandi_media() caches that answer — hit or miss — for a day. Worst case is
 * one extra query per unrecorded slug per day, which is the fresh-install case
 * and costs nothing measurable.
 *
 * $name arrives through sanitize_key(), so it is [a-z0-9_-] only and carries
 * no regex metacharacter. Do not pass unsanitised input here.
 *
 * @param string $name Attachment slug, e.g. 'course-b1-intro'.
 * @return WP_Post|object|null
 */
function zandi_media_lookup( $name ) {
	$name = sanitize_key( $name );

	if ( '' === $name ) {
		return null;
	}

	$found = get_page_by_path( $name, OBJECT, 'attachment' );

	if ( $found && isset( $found->ID ) ) {
		return $found;
	}

	if ( ! function_exists( 'get_posts' ) ) {
		return null;
	}

	$base = array(
		'post_type'        => 'attachment',
		'post_status'      => 'inherit',
		'numberposts'      => 1,
		// Oldest first, so a second upload of the same name never displaces
		// the one already on the page.
		'orderby'          => 'ID',
		'order'            => 'ASC',
		'no_found_rows'    => true,
		'suppress_filters' => false,
	);

	$rows = get_posts( array_merge( $base, array( 'title' => $name ) ) );

	if ( $rows && isset( $rows[0]->ID ) ) {
		return $rows[0];
	}

	$rows = get_posts(
		array_merge(
			$base,
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs only on a miss, and the miss is cached for a day.
					array(
						'key' => '_wp_attached_file',
						// Anchored at a path separator or at the start, and at
						// the extension, so `course-b1-intro` cannot be
						// answered by `my-course-b1-intro.mp4`.
						'value'   => '(^|/)' . $name . '\\.[A-Za-z0-9]+$',
						'compare' => 'REGEXP',
					),
				),
			)
		)
	);

	if ( $rows && isset( $rows[0]->ID ) ) {
		return $rows[0];
	}

	return null;
}

/**
 * Drops a cached media lookup when the Media Library changes.
 *
 * Without this the theme would keep answering «به‌زودی» for up to a day after
 * the owner uploaded the video, which looks exactly like a broken feature.
 * The add_attachment case matters most: what is cached under that slug at that
 * moment is a *miss*.
 *
 * @param int $post_id Attachment ID.
 * @return void
 */
function zandi_flush_media_cache( $post_id ) {
	$post = get_post( $post_id );

	if ( $post && 'attachment' === $post->post_type && $post->post_name ) {
		delete_transient( 'zandi_media2_' . $post->post_name );

		/*
		 * The title and the filename are lookup keys too now, and they are not
		 * always the slug — that divergence is the whole reason
		 * zandi_media_lookup() exists. Clearing only post_name would leave the
		 * miss cached under the name the owner actually typed.
		 */
		foreach ( zandi_media_names( $post ) as $zandi_name ) {
			delete_transient( 'zandi_media2_' . $zandi_name );
		}
	}
}
/**
 * Every name zandi_media_lookup() could have been asked for this attachment.
 *
 * @param WP_Post|object $post Attachment.
 * @return string[] Sanitised, unique, possibly empty.
 */
function zandi_media_names( $post ) {
	$names = array();

	if ( ! empty( $post->post_name ) ) {
		$names[] = $post->post_name;
	}

	if ( ! empty( $post->post_title ) ) {
		$names[] = $post->post_title;
	}

	$file = get_post_meta( $post->ID, '_wp_attached_file', true );

	if ( is_string( $file ) && '' !== $file ) {
		$names[] = pathinfo( $file, PATHINFO_FILENAME );
	}

	$names = array_filter( array_map( 'sanitize_key', $names ) );

	return array_values( array_unique( $names ) );
}

add_action( 'add_attachment', 'zandi_flush_media_cache' );
add_action( 'edit_attachment', 'zandi_flush_media_cache' );
add_action( 'delete_attachment', 'zandi_flush_media_cache' );

/**
 * The video for one course section.
 *
 * Two per course page: 'intro' is «یک دقیقه وقت بذار» near the top, 'sample'
 * is the «ببین کلاس واقعاً چه شکلیه» clip further down.
 *
 * Returns '' when nothing is uploaded, so zandi_video() keeps drawing the
 * placeholder it always did rather than a broken player.
 *
 * @param string $slug Course slug — 'a1', 'a2', 'b1'.
 * @param string $kind 'intro' or 'sample'.
 * @return string URL, or '' when nothing is uploaded.
 */
function zandi_course_video( $slug, $kind = 'intro' ) {
	$item = zandi_media( 'course-' . sanitize_key( $slug ) . '-' . sanitize_key( $kind ) );
	$url  = isset( $item['url'] ) ? $item['url'] : '';

	return (string) apply_filters( 'zandi_course_video', $url, $slug, $kind );
}

/**
 * The still shown before a course video is played.
 *
 * This is what makes `preload="none"` free: with a poster the frame is a real
 * picture from first paint while the browser downloads none of the video, so
 * a visitor who never presses play pays for one image instead of megabytes.
 *
 * Three places are consulted, in this order:
 *
 *   1. Media Library `course-{slug}-{kind}-poster` — so a poster can be
 *      changed from wp-admin without touching the theme.
 *   2. `assets/images/course-{slug}-{kind}.webp` — a frame chosen by the
 *      owner and committed with the theme. This is the usual case: the still
 *      is a few tens of kilobytes, it belongs with the design, and it should
 *      arrive in the same deploy as the layout that positions it.
 *   3. The course cover, so a newly uploaded video is never a blank frame.
 *
 * Unlike the images in zandi_image_srcset(), a poster needs no width variants:
 * the `poster` attribute takes a single URL and has no srcset, so one file
 * sized for the frame at 2x is the whole story.
 *
 * @param string $slug Course slug.
 * @param string $kind 'intro' or 'sample'.
 * @return string URL, or '' when none of the three exists.
 */
function zandi_course_video_poster( $slug, $kind = 'intro' ) {
	$slug = sanitize_key( $slug );
	$kind = sanitize_key( $kind );

	$item = zandi_media( 'course-' . $slug . '-' . $kind . '-poster' );
	$url  = isset( $item['url'] ) ? $item['url'] : '';

	if ( '' === $url ) {
		$file = 'assets/images/course-' . $slug . '-' . $kind . '.webp';

		if ( file_exists( get_theme_file_path( $file ) ) ) {
			$url = zandi_asset_uri( $file );
		}
	}

	if ( '' === $url ) {
		$url = zandi_course_cover( $slug );
	}

	return (string) apply_filters( 'zandi_course_video_poster', $url, $slug, $kind );
}

/**
 * Name and description for a course video, for the VideoObject in the head.
 *
 * Kept here rather than in the partials because it is copy, and copy on this
 * site lives behind a filter. Google shows the name in a video rich result, so
 * it reads as a title rather than as a page heading.
 *
 * @param string $slug Course slug.
 * @param string $kind 'intro' or 'sample'.
 * @return array{name:string,description:string}
 */
function zandi_course_video_meta( $slug, $kind = 'intro' ) {
	$course = zandi_get_course( $slug );
	$label  = $course ? $course['short_name'] : 'دوره فرانسه';

	if ( 'sample' === $kind ) {
		$meta = array(
			'name'        => 'نمونه جلسه ' . $label . ' — آکادمی زندی',
			'description' => 'یک جلسه واقعی از ' . $label . '، بدون تدوین، تا ببینی کلاس دقیقاً چه شکلیه.',
		);
	} else {
		$meta = array(
			'name'        => 'معرفی ' . $label . ' — آکادمی زندی',
			'description' => 'شیما زندی در یک ویدیو کوتاه توضیح می‌دهد ' . $label . ' چطور پیش می‌رود و این روش چه فرقی دارد.',
		);
	}

	return (array) apply_filters( 'zandi_course_video_meta', $meta, $slug, $kind );
}

/**
 * Shima's photograph, in the crop the caller needs.
 *
 * Two files, both supplied by the owner already framed as she wants them:
 *
 *   portrait  the full frame — the hero and the course pages
 *   avatar    a square she cropped herself — the round avatar on the teacher card
 *
 * NEITHER IS CROPPED BY THE THEME, at her explicit instruction. An earlier
 * version cropped a square out of the portrait for the avatar and trimmed the
 * Eiffel Tower off the left edge of both, on the strength of the "no Eiffel
 * Tower" line in the design notes. That line is about not leading with the
 * landmark every other language school leads with; it was never a licence to
 * recompose her own photograph. The layout adapts to the files, not the reverse.
 *
 * Returns '' when the file is missing, so a stripped deployment draws the empty
 * state it always did instead of a broken image.
 *
 * @param string $variant 'portrait' or 'avatar'.
 * @return string URL, or '' when the file is not installed.
 */
function zandi_shima_photo( $variant = 'portrait' ) {
	$files = array(
		'portrait' => 'assets/images/shima.webp',
		'avatar'   => 'assets/images/shima-avatar.webp',
	);

	$file = isset( $files[ $variant ] ) ? $files[ $variant ] : $files['portrait'];

	if ( ! file_exists( get_theme_file_path( $file ) ) ) {
		return '';
	}

	return apply_filters( 'zandi_shima_photo', get_theme_file_uri( $file ), $variant );
}

/**
 * About Shima — one teacher, and that is the point.
 *
 * @return array<int,array<string,string>>
 */
function zandi_teachers() {
	return apply_filters(
		'zandi_teachers',
		array(
			array(
				'name'       => 'شیما زندی',
				'role'       => 'مدرس و بنیان‌گذار آکادمی · ساکن پاریس',
				'credential' => 'تدریس فرانسه و راهنمای تور فرانسوی‌زبان',
				'bio'        => 'سال‌هاست فرانسه درس می‌دم و توی پاریس زندگی می‌کنم. توی این سال‌ها بارها دیدم آدم‌هایی که گرامرشون عالی بود ولی جلوی یه فرانسوی خشکشون می‌زد. مشکل دانسته‌شون نبود، مشکل این بود که هیچ‌وقت واقعاً حرف نزده بودن. این دوره‌ها رو دقیقاً برای همین ساختم.',
				'focus'      => 'همه دوره‌ها رو خودم درس می‌دم',
				'image'      => zandi_shima_photo( 'avatar' ),
			),
		)
	);
}

/**
 * How the course works, step by step.
 *
 * @return array<int,array<string,string>>
 */
function zandi_journey() {
	return apply_filters(
		'zandi_journey',
		array(
			array(
				'icon'        => 'target',
				'title'       => 'سطحت رو پیدا کن',
				'description' => 'اگر تا حالا فرانسه نخوندی از پایه شروع کن. مطمئن نیستی؟ از صفحه تماس بپرس تا با هم مشخصش کنیم.',
			),
			array(
				'icon'        => 'clipboard',
				'title'       => 'ثبت‌نام کن',
				'description' => 'از ایران با درگاه بانکی، از خارج با کارت به کارت. بعد از پرداخت بلافاصله دسترسیت فعال می‌شه.',
			),
			array(
				'icon'        => 'play',
				'title'       => 'با ریتم خودت ببین',
				'description' => 'ویدیوها کوتاهن و از روز اول کل دوره رو داری. صبح، شب، توی مترو، هر وقت تونستی.',
			),
			array(
				'icon'        => 'repeat',
				'title'       => 'تمرین بفرست',
				'description' => 'تمرین هر درس رو می‌فرستی و تصحیح‌شده با توضیح برمی‌گرده. هر جا گیر کردی از صفحه تماس بپرس.',
			),
			array(
				'icon'        => 'trending',
				'title'       => 'آخرش با من حرف بزن',
				'description' => 'یه جلسه ۱۵ دقیقه‌ای توی گوگل میت. فرانسه حرف می‌زنیم و می‌گم دقیقاً روی چی باید کار کنی.',
			),
		)
	);
}

/**
 * Student testimonials.
 *
 * REAL REVIEWS, VERBATIM. Every word, emoji and line break below is exactly what
 * the student wrote — do not tidy the spelling, do not «fix» the spacing, do not
 * shorten one to fit a card. The layout adapts to the words, the way it does to
 * the owner's photographs. Nowdoc, so PHP interprets nothing.
 *
 * NOT LEVEL-SCOPED, AND THAT IS THE POINT. Every course page and the homepage
 * show this same list — a review written by someone doing A1 is a review of the
 * teaching, and it belongs on the B1 page just as much. The owner settled this
 * on 3 September 2026. See zandi_course_testimonials() below.
 *
 * `courses` is what the student actually bought. It does two things: it sorts
 * the people who came back and bought again to the front, and it is the only
 * thing that puts a level on a card — and only for those people, as a record of
 * what they paid for rather than as a placement. A single-course student shows
 * no level at all.
 *
 * There is deliberately no `rating` key. These three wrote prose and never gave
 * a star rating, and a 5/5 nobody awarded is an invented statistic — see the
 * «Facts only» rule. Add the key here and in the card together, if a student
 * ever actually gives one.
 *
 * @return array<int,array{name:string,quote:string,courses:array<int,string>}>
 */
function zandi_testimonials() {
	$items = apply_filters(
		'zandi_testimonials',
		array(
			array(
				'name'    => 'مونیره زارگلی‌جوان',
				'courses' => array( 'a1' ),
				'quote'   => <<<'ZANDI_REVIEW_1'
سلام میتونم بگم یکی از موثرترین تدریس هایی هست که دارم میبینم.از همون اول به زبان فرانسه علاقمند شدم و ذوق داشتم براش منی که نسبت به هر چیزی بی ذوق بودم 🥹🌱و دیدم که دارم یاد میگیرم به معنی واقعی کلمه ؛به زبانی که تا همین دو ماه پیش برام بیگانه بود و فکر نمی‌کردم هیچوقت بتونم صحبت بکنم فکر میکنم تو همین دوره اول جمله سازی بکنم و حتی حرف بزنم و این اعتماد بنفسم رو چند درجه برده بالا.  بخاطر این حس قشنگ که تو دلم کاشتین بی نهایت سپاسگزارم از خانم زندی و تیم پشتیبانی شون که همیشه پاسخگو و پیگیر هستن 🙏🌱
ZANDI_REVIEW_1,
			),
			array(
				'name'    => 'آیسان فتاحی',
				'courses' => array( 'a1' ),
				'quote'   => <<<'ZANDI_REVIEW_2'
سلام و عرض ادب
از همون دقایق اول تدریس توانایی مکالمه فرانسه ایجاد میشه؛ خیلی انگیزه بخشه. محتوای هر جلسه مختصر و اثر بخشه. تمام مطالب رو خودشون تلفظ میکنن و خیلی روی شنیدار تاثیر خوبی داره. انقدر علاقه ایجاد میشه که من هر جلسه رو دو سه بار نگاه میکنم. ممنون از شیمای عزیز و شما
ZANDI_REVIEW_2,
			),
			array(
				'name'    => 'نگار موسوی‌نژادیان',
				'courses' => array( 'a1' ),
				'quote'   => <<<'ZANDI_REVIEW_3'
سلام وقت شما بخیر
اونقدر دوره های افلاین زبان فرانسه شیما جون عالیه که حد نداره، فوق العاده کامل و مناسب برای افرادی که سرشون شلوغه و نمیرسن تو کلاس انلاین حاضر باشن به نظرم این دوره بسیار مناسبه این افراد هست، چون همیشه دسترسی بهش داریم و هر چقدر هم نیاز باشه ویدئو هارو چندین بار میتونیم ببینیم از اول، روش تدریس شیما جون هم بسیار روان و ساده است اونقدر قشنگ اموزش میدن که آدم واقعا انگیزه میگیره و بیشتر به زبان فرانسه علاقه مند میشه من خودم واقعا هم شیما جون رو دوستشون دارم هم دوره افلاین و روش تدریسشون رو فوق العاده عالی❤️❤️🌸🌸🥰🥰🥰
ZANDI_REVIEW_3,
			),
			array(
				'name'    => 'ملیکا قزاقی',
				'courses' => array( 'a1', 'a2' ),
				'quote'   => <<<'ZANDI_REVIEW_4'
من تقریبا دو سه بار قبل از دوره های افلاین شیما جون زبان فرانسه رو شروع کردم ولی خب زیاد برام کارساز نبود.
این‌ دوره های افلاین چندتا مزیت برای من داشت که دوست دارم همه بدونن .
اول اینکه شیما جون به عنوان مدرس زبان بسیار بسیار روون تدریس میکنن
دوم اینکه پشتیبانی تیم همیشه در دسترس هستن و اینکه شیما جون بعد از هر دوره جلسه آنلاین میذارن و اشکالاتت رو میگیرن باعث میشه که تو نه فشاری باشه روت برای اینکه سریع یاد بگیری و جواب پس بدی و هم اینکه باعث میشه با زمان بندی خودت بری جلو و حس کنی داری جدا حمایت میشی از طرف استادت
نزدیک دو ساله که من شیما جون رو میشناسم و واقعا میتونم بگم یکی از دلسوز ترین و بهترین استاد هایی هستن که میشناسم
مخصوصا اگه مثل من بچه ها مهاجر باشن خیلی خیلی کمک میشه این دوره ها براشون چون بین کار کردن و درس خوندن آدم باید وقتشو تنظیم کنه برای یادگیری زبان
ZANDI_REVIEW_4,
			),
			array(
				'name'    => 'شادان حیدرپور',
				'courses' => array( 'a1', 'a2' ),
				'quote'   => <<<'ZANDI_REVIEW_5'
سلام خدمت شما
من دوره ای افلاین شیما جان رو برداشتم پایه ی A1و تموم شد
میتونستم کلی متن بنویسم و جمله سازی کنم
بعد گفتم پس خودم میخونم
والان به این نتیجه رسیدم که خودم نمیتونم ادامه بدم و باید امتحان بدم و به صورت آکادمیک برم جلو
دوباره دوره ی A2رو هم برداشتم و بسیار راضیم
بالاخره بعد مدت ها خوشحالم مثلا مورد Imparfait رو فرقش با passée composé فهمیدم
و خوشحالم که دوباره دارم باهاتون ادامه میدم ✅
واقعا کامنت دلی بود که باید میزاشتم ❤️
ZANDI_REVIEW_5,
			),
			/*
			 * Third on purpose. She bought two courses so she sorts into the
			 * leading group, but the owner asked on 15 September 2026 that she
			 * not be the first card — position here is what delivers that,
			 * because zandi_sort_testimonials() keeps the given order inside
			 * each group. Moving her above ملیکا or شادان undoes it.
			 */
			array(
				'name'    => 'مهدیه ولیزاده',
				'courses' => array( 'a2', 'b1' ),
				'quote'   => <<<'ZANDI_REVIEW_7'
سلام وقتتون بخیر
من از خانوم زندی پکیج A2 وB1 تهیه کردم
چون آفلاین بود و من چندبار میتونستم ویدیو هارو ببینم خیلی کمکم میکرد این موضوع
مکالمه محور بود و نیاز نبود مثل کتاب همه چیز رو حفظ کنم
باخودشون میتونستم جلسه داشته باشم و اشکالاتمو برطرف کنم
پشتیبانی عالی بود و به موقع پاسخگو بودن
ZANDI_REVIEW_7,
			),
			array(
				'name'    => 'سوگل دمرلی',
				'courses' => array( 'a1', 'a2', 'b1' ),
				'quote'   => <<<'ZANDI_REVIEW_9'
سلام وقت بخیر
من خواستم تشکر کنم ازتون بابت کلاس های آنلاین و آفلاین بی نظیرتون
من کاملا سطحم صفر بود ، که خب کلاس های آفلاین سطح A1 و به ترتیب A2 و b1 رو تهیه کردم .
خیلی راضی بودم و شیما جون که ازم تعیین سطح گرفت ، الان سطحم B1 هست . خیلی ممنونم از شیما جون و تیم زندی آکادمی 🩷 انقدر با حوصله وقت میذارن برای پاسخ دادن به سوالات ما🥰
ZANDI_REVIEW_9,
			),
			array(
				'name'    => 'صالحه شریفی',
				'courses' => array( 'a2' ),
				'quote'   => <<<'ZANDI_REVIEW_6'
واقعا دروه عالی و بی نقص  اگرچه خیلی آهسته دارم میرم جلو ولی پیشتبانی دایم همیشه پاسخگو بودید و خود دوره که واقعا کامل و قابل فهم است تا این جای که خوندم واقعا قشنگ همه چیو فهمیدم و حال می‌کنم 🫶🏻
هرچی زودتر میام برا A2🫶🏻
ZANDI_REVIEW_6,
			),
			array(
				'name'    => 'نگین بیگی',
				'courses' => array( 'a2' ),
				'quote'   => <<<'ZANDI_REVIEW_8'
من‌ با شیما جون هم کلاس آنلاین و هم آفلاین داشتم، خیلی راحت‌تر و دوست داشتنی‌تر فرانسوی رو با متد و تدریس شیما جون یادگرفتم. 😍🤩
ZANDI_REVIEW_8,
			),
			array(
				'name'    => 'پریسا رفیع‌زاده',
				'courses' => array( 'a1' ),
				'quote'   => <<<'ZANDI_REVIEW_10'
من به شخصه خودم خیلییی زیاد زبان فرانسه رو دوست دارم ، و اون جایی که وقت کلاس رو نداشتم برام بهترین گزینه بود چون میتونستم توی هر تایمی که میخواستم ببینم🫠
خود کلاس و روند آموزش واقعاا قشنگه، اصلاااا خسته کننده نیست و بعد از تموم شدن هر قسمت آدم دلش میخواد سریع بره قسمت بعدی😅😍
به نظرم باید به پروسه اعتماد کرد، بعضی از لغات واقعا سختن ولی اینکه میشنویم و گوشمون آشنا میشه خیلی کمک کنندس،و بعد از یه مدت به نظرم خیلییی بیشتر از اون سطحی که هستیم میفهمیم
من تا A1.2 رو خوندم و همینجوری رفتم موسسه تعیین سطح کردم و باورم نمیشد گفتن ترم ۴ رو میتونی بیای😅😅
خلاصه که من خیلیییی زیاد این دوره رو دوست دارم به خصوص اون نوری که از بیرون میاد و حال و هوای کلاس و صدای قهوه ساز😭😭😍
ZANDI_REVIEW_10,
			),
			/*
			 * The four below arrived on 28 October 2026 and were added at the
			 * end so that no card already on the site moves. `courses` comes
			 * from each student's own words: عرفان is in A1 and has started A2,
			 * ساغر bought A1. بهاره and علی do not say which course they bought,
			 * so theirs is empty — no level is shown rather than a guessed one.
			 * The break inside «با خود / شما» is in the text the owner sent.
			 */
			array(
				'name'    => 'عرفان مهدی زاده',
				'courses' => array( 'a1', 'a2' ),
				'quote'   => <<<'ZANDI_REVIEW_11'
يه چیزی بگم؟ توى دوره A1 اون قسمت هايى كه تو فرانسه هستى و بهمون درس ميدى خيلى خيلى خوبه، ولى مثلاً با آيديت A1 با اينكه چیزای كامل ترى هم توش بود اونقدر ارتباط نگرفتم.
شايد من تخته دوس دارم :)
ولى A2 هم كه تازه شروع كردم خوبه واقعاً.
كلاً انقدر شما تكرار ميكنيد مطالب رو من بخوام، نخوام ميره تو ذهنم.
و اين بهترين قسمت اين دوره هاست.
من اكه كورس فرانسه هم برم بازم B1 رو با خود
شما ميگیرم
ZANDI_REVIEW_11,
			),
			array(
				'name'    => 'بهاره سلطانی',
				'courses' => array(),
				'quote'   => <<<'ZANDI_REVIEW_12'
قدرت بيان و انتقال ساده هست يكي از چيزهايي كه مشتاقانه منو سمت خوندن فرانسه با پكيجت ميكنه شيما جون جوري كه وقتي مبحث رو ميخونم ميگم اهاااااااا اين همون گرامر واقعا لذت ميبرم از تدريستون
ZANDI_REVIEW_12,
			),
			array(
				'name'    => 'علی دانش',
				'courses' => array(),
				'quote'   => <<<'ZANDI_REVIEW_13'
با اینکه تازه شروع کردم ولی همین چیز های کمی که یاد گرفتم رو واقعا تونستم در زندگی روزمره ام به کار ببرم و بتونم کار های اداری و دکتر رو خودم تنهایی پیش ببرم و اینکه خیلی خوب و روون توضیح میدین امیدوارم بتونم یه روزی کاملا فرانسوی روون و حرفه ای مثل شما حرف بزنم
ZANDI_REVIEW_13,
			),
			/*
			 * Transcribed from the owner's screenshot of the Telegram message.
			 * Telegram wraps long lines inside the bubble, so a break here is
			 * kept only where the line stops short of the next word that would
			 * have fitted — measured on the image, not guessed.
			 */
			array(
				'name'    => 'ساغر',
				'courses' => array( 'a1' ),
				'quote'   => <<<'ZANDI_REVIEW_14'
سلام
من تقریبا ۱۰ روزه که دوره A1 آفلان رو تهیه کردم و میخواستم نظر خودمو بگم
۹ ملیون برای A1 - شاید اولش گرون بنظر برسه ولی شما وقتی کلاس‌های ترمیک شرکت میکنی ، هر ترم ۲،۳ ملیون باید پرداخت کنی و مثلا همون A1 رو بعضا ۴،۵ ترم طول میدن
و هم از لحاظ هزینه بیشتر میشه هم از لحاظ زمان.
ولی اینجوری موقع تهیه‌ی دوره میدونی که با پرداخت این مبلغ قراره کل A1 رو داشته باشی بقیه‌ش بستگی به خودت داره که توی چندوقت بخونیش.
بعنوان کسی که دوره شما رو تهیه کرده اینو بگم :
شیما جون خیلیی تند درس میدن😅 💞
که البته برای کلاس غیرحضوری این عالیه
چون کلییی مطلب توی هر دوره هست که هربار میتونی هی برگردی و از اول بخونیشون
یعنی ایشون توی اطلاعات و دانشی که دارن کم‌فروشی نمیکنن تا روند کلاس رو طولانی‌تر کنن.
و ۲ تا مورد باارزش دیگه اینکه نمونه‌ی تدریس‌تون رو داخل سایت گذاشتین این عالیه چون هرکسی بنظر من با یه شیوه تدریس راحته. ممکنه چیزی که روی من جواب میده روی خیلیا جواب نده.
و مورد آخر پشتیبانی و پاسخدهی ۲۴ ساعته که خیلی باارزشه😍
ZANDI_REVIEW_14,
			),
			/*
			 * Sent by the owner on 18 December 2026 as «صبا (A1, A2)», and added
			 * at the end so that no card already on the site moves. Two courses,
			 * so she sorts into the leading group, after عرفان. The space at the
			 * end of «نیازم چیه » is in the text the owner sent.
			 */
			array(
				'name'    => 'صبا',
				'courses' => array( 'a1', 'a2' ),
				'quote'   => <<<'ZANDI_REVIEW_15'
من عاشق دوره‌های آفلاین شیماجون هستم
من قبلا چندین‌بار پکیج آفلاین تهیه کردم ، با کتاب‌های مختلف
ولی هیچکدوم رو بیشتر از چند صفحه هم نتونستم پیش ببرم
ولی متد شیماجون فوق‌العادست
بدون‌اغراق ، واقعا عالیه
انگار دقیقا میدونه منِ زبان‌آموز الان نیازم چیه 
کالوکیشن‌ها عالی ، کاربردی
به خودت میای میبینی بعد از یک‌ماه میتونی تکست بنویسی. ( نه در سطح عالی ، در سطح خودت )
ولی تفاوتش با دوره‌های دیگه دقیقا همینه
🔸تو دقیقا از همون روزهای اول میتونی اروم‌اروم صحبت کنی و بنویسی ، با همون چیزای کمی که بلدی🔸
میتونم تا فردا تعریف کنم از دوره‌های آفلاین زندی‌آکادمی ولی سرتون رو درد نمیارم دیگه😄💕
ZANDI_REVIEW_15,
			),
		)
	);

	return zandi_sort_testimonials( $items );
}

/**
 * Reviews in display order: the students who bought more than one course first.
 *
 * Someone who finished a course and came back for the next one is the strongest
 * evidence the teaching works, so those reviews lead. Within each group the
 * given order is kept.
 *
 * Sorting happens AFTER the filter on purpose, so a review added through
 * `zandi_testimonials` obeys the same rule instead of landing wherever it was
 * appended. usort has been stable since PHP 8.0, but the original index is
 * carried as an explicit tiebreaker rather than trusting that.
 *
 * @param array<int,array<string,mixed>> $items Testimonials.
 * @return array<int,array<string,mixed>>
 */
function zandi_sort_testimonials( $items ) {
	$items = array_values( array_filter( (array) $items, 'is_array' ) );

	$decorated = array();

	foreach ( $items as $index => $item ) {
		$courses = isset( $item['courses'] ) ? (array) $item['courses'] : array();

		$decorated[] = array(
			'order' => count( $courses ) > 1 ? 0 : 1,
			'index' => $index,
			'item'  => $item,
		);
	}

	usort(
		$decorated,
		static function ( $a, $b ) {
			if ( $a['order'] !== $b['order'] ) {
				return $a['order'] - $b['order'];
			}

			return $a['index'] - $b['index'];
		}
	);

	return wp_list_pluck( $decorated, 'item' );
}

/**
 * The CEFR codes on a testimonial, for a student who bought more than one course.
 *
 * Returns '' for a single course, which is what hides the badge: the owner asked
 * on 3 September 2026 that a level not be shown, and the exception is only for
 * people who bought several — there the codes are a purchase record, not a
 * placement.
 *
 * Codes come from zandi_courses_data()'s own `level` field, so a course renamed
 * there is renamed here. A slug that is not in the catalogue is skipped rather
 * than printed raw.
 *
 * The result is Latin and must be printed inside dir="ltr" and never sent
 * through zandi_fa_digits() — CEFR codes are exactly what Vazirmatn's disabled
 * `ss01` protects.
 *
 * @param array<string,mixed> $item A testimonial.
 * @return string
 */
function zandi_testimonial_levels( $item ) {
	$courses = isset( $item['courses'] ) ? (array) $item['courses'] : array();

	if ( count( $courses ) < 2 ) {
		return '';
	}

	$catalogue = zandi_courses_data();
	$levels    = array();

	foreach ( $courses as $slug ) {
		if ( isset( $catalogue[ $slug ]['level'] ) ) {
			$levels[] = $catalogue[ $slug ]['level'];
		}
	}

	return count( $levels ) > 1 ? implode( ' · ', $levels ) : '';
}

/**
 * Copy for the reviews section.
 *
 * One getter because the same heading now renders in three places — the
 * homepage, every course page and any section page that composes the partial.
 * Nothing here names a level or a course: the reviews are shown everywhere
 * unchanged, so a heading promising «reviews of this course» would be a lie on
 * every page but one.
 *
 * @return array<string,string>
 */
function zandi_testimonials_copy() {
	return apply_filters(
		'zandi_testimonials_copy',
		array(
			'eyebrow'      => 'تجربه‌های واقعی',
			'title'        => 'نظرات زبان‌آموزانم',
			'aria'         => 'نظرات زبان‌آموزهای آکادمی زندی',
			'empty_title'  => 'نظرات زبان‌آموزها به‌زودی اینجا منتشر می‌شود',
			'empty_body'   => 'در حال جمع‌آوری تجربه‌های واقعی زبان‌آموزها هستیم.',
			'more'         => 'ادامه مطلب',
			'less'         => 'بستن',
			// %s is the student's name. Read only by screen readers, so that
			// six «ادامه مطلب» buttons are not six identical controls.
			'more_sr'      => 'نظر %s',
			'prev'         => 'نمایش مورد قبلی',
			'next'         => 'نمایش مورد بعدی',
		)
	);
}

/**
 * Frequently asked questions.
 *
 * @return array<int,array{question:string,answer:string}>
 */
function zandi_faqs() {
	/*
	 * «کد تخفیف دارم؛ کجا واردش کنم؟» — the owner, 17 December 2026: «they
	 * will ask it». Only while codes are on, and placed after the instalments
	 * question, where somebody reading about paying is. Its wording lives
	 * beside the field it describes, in zandi_coupon_copy().
	 */
	$coupon = function_exists( 'zandi_coupon_faq' ) ? zandi_coupon_faq() : null;

	return apply_filters(
		'zandi_faqs',
		array_values( array_filter( array(
			array(
				'question' => 'نمی‌دونم سطحم چیه، از کدوم دوره شروع کنم؟',
				'answer'   => 'اگر تا حالا فرانسه نخوندی، دوره پایه. اگر خوندی و مطمئن نیستی، از صفحه تماس بهم پیام بده تا با هم مشخصش کنیم. ثبت‌نام توی سطح اشتباه فقط وقت خودت رو می‌گیره.',
			),
			array(
				'question' => 'دوره زنده و آنلاینه؟',
				'answer'   => 'نه. ویدیوها ضبط‌شده‌ن و هر وقت خواستی می‌بینی. ولی پشتیبانی، تصحیح تمرین و مصاحبه پایان دوره کاملاً زنده و انسانیه.',
			),
			array(
				'question' => 'چقدر طول می‌کشه تمومش کنم؟',
				'answer'   => 'بستگی به خودت داره. به طور میانگین حدود ۶ ماه. اگر تندتر بری زودتر، اگر کندتر بری هیچ فشاری نیست.',
			),
			array(
				'question' => 'تا کی به ویدیوها دسترسی دارم؟',
				'answer'   => 'همیشه. دسترسی مادام‌العمره و تاریخ انقضا نداره.',
			),
			array(
				'question' => 'روی چه دستگاهی می‌تونم ببینم؟',
				'answer'   => 'ویندوز، مک و اندروید کامل پشتیبانی می‌شن. لایسنس روی ۲ دستگاه فعال می‌شه. روی آیفون و آیپد فقط از طریق نسخه وب اسپات پلیر امکان‌پذیره که تجربه خوبی نیست و پیشنهادش نمی‌کنم.',
			),
			array(
				'question' => 'چطور ثبت‌نام کنم؟',
				'answer'   => 'از ایران با درگاه بانکی مستقیم روی صفحه هر دوره. از خارج از ایران با یورو و کارت به کارت، برای شماره کارت از صفحه تماس پیام بده. بعد از پرداخت بلافاصله دسترسی برات فعال می‌شه.',
			),
			array(
				'question' => 'پرداخت اقساطی دارید؟',
				'answer'   => 'فعلاً نه. کل مبلغ یک‌جا پرداخت می‌شه.',
			),
			$coupon ? array(
				'question' => $coupon['q'],
				'answer'   => $coupon['a'],
			) : null,
			array(
				'question' => 'مصاحبه پایان دوره چطوریه؟',
				'answer'   => 'یه جلسه ۱۵ دقیقه‌ای توی گوگل میت با خودم. با هم فرانسه حرف می‌زنیم، بهت بازخورد می‌دم و می‌گم قدم بعدیت چیه. هماهنگی‌ش از صفحه تماس انجام می‌شه.',
			),
		) ) )
	);
}

/**
 * Closing call to action.
 *
 * @return array<string,mixed>
 */
function zandi_final_cta() {
	return apply_filters(
		'zandi_final_cta',
		array(
			'title'        => 'بذار این‌بار تمومش کنیم',
			'description'  => 'دفعه قبل که فرانسه رو شروع کردی چی شد؟ این‌بار یه مسیر مشخص داری، یه معلم داری و یه نفر هست که جواب سوالات رو بده. فقط باید شروع کنی.',
			'primary'      => array( 'label' => 'دوره‌ها رو ببین', 'url' => zandi_section_url( 'courses' ) ),
			'secondary'    => array( 'label' => 'بپرس', 'url' => zandi_support_url() ),
			'reassurance'  => 'مطمئن نیستی کدوم سطح؟ بپرس، با هم پیداش می‌کنیم.',

			// The panel route resolves signed-in students straight to their
			// courses and everyone else to the login form.
			'account_prompt' => 'قبلاً ثبت‌نام کردی؟',
			'account_action' => 'وارد پنل شو',
		)
	);
}

/**
 * Where the site sends anyone who needs a human.
 *
 * Every «بپرس» on the site points here rather than at a messaging app. That is
 * the whole point: the support channel can move — Telegram to WhatsApp,
 * WhatsApp to a form — by editing zandi_contact() and the one page that renders
 * it, instead of forty strings of copy scattered across sixteen files, which is
 * what it used to take.
 *
 * The rule that keeps it that way: **no copy anywhere on the site may name a
 * channel.** zandi_contact() is the only place a URL or an @name is written;
 * three templates render what it holds — template-parts/home/contact.php,
 * footer.php and template-parts/panel/support.php — and not one of them knows
 * a channel by name.
 *
 * zandi_section_url() falls back to `?zandi_section=contact` when permalinks
 * are «ساده», so this cannot 404 the way a hand-built URL would.
 *
 * @return string
 */
function zandi_support_url() {
	return apply_filters( 'zandi_support_url', zandi_section_url( 'contact' ) );
}

/**
 * Contact details.
 *
 * THE SINGLE PLACE A SUPPORT CHANNEL IS NAMED. Change it here and every
 * «از صفحه تماس بپرس» on the site follows, because none of that copy names a
 * channel itself — it all points at /contact/, which renders this.
 *
 * Three Telegram destinations, and the difference between them matters:
 *
 *   support   — @tav_1089, where a human answers. This is what «پشتیبانی»
 *               means everywhere on the site.
 *   teacher   — Shima's own account. Shown in the student panel only: it is
 *               something an account buys you, not a public inbox.
 *   telegram  — the public broadcast channel. Content, not support. It kept
 *               its original key on purpose, because zandi_socials() and the
 *               footer's social row read it, and a channel is exactly what
 *               belongs in a list of profiles.
 *
 * Until 2 September 2026 there was only `telegram`, and the whole site treated
 * the channel as the support desk — the panel's «تماس با من» and the contact
 * page's «پشتیبانی ۲۴ ساعته» both landed somewhere nobody replies.
 *
 * Each channel carries its own label and note so a renderer never has to invent
 * copy about a channel it is not allowed to know the name of.
 *
 * TODO — a public email address is still needed. Empty values are skipped by
 * the footer rather than filled with plausible-looking placeholders.
 *
 * @return array<string,string>
 */
function zandi_contact() {
	return apply_filters(
		'zandi_contact',
		array(
			'support'        => 'https://t.me/tav_1089',
			'support_name'   => '@tav_1089',
			'support_label'  => 'پشتیبانی آکادمی',
			'support_note'   => 'سوال درباره دوره‌ها، ثبت‌نام و تعیین سطح',

			'teacher'        => 'https://t.me/shima_zandi',
			'teacher_name'   => '@shima_zandi',
			'teacher_label'  => 'تلگرام شیما',
			'teacher_note'   => 'سوال درسی رو مستقیم از خودم بپرس',

			'telegram'       => 'https://t.me/zandiacademy_fr',
			'telegram_name'  => '@zandiacademy_fr',
			'telegram_label' => 'کانال تلگرام',
			'telegram_note'  => 'نکته و تمرین روزانه',

			'instagram'      => 'https://www.instagram.com/shima_zandi.fr',
			'instagram_name' => '@shima_zandi.fr',
			'instagram_note' => 'تمرین روزانه و نمونه تدریس',

			'phone'          => '',
			'phone_href'     => '',
			'email'          => '',
			'address'        => '',
			'hours'          => 'پشتیبانی ۲۴ ساعته',
		)
	);
}

/**
 * Social profiles.
 *
 * TODO — a YouTube channel is mentioned in the brand notes but no URL has been
 * supplied, so it is not listed. A social icon linking nowhere is worse than an
 * absent one.
 *
 * @return array<int,array{icon:string,label:string,url:string}>
 */
function zandi_socials() {
	$contact = zandi_contact();

	return apply_filters(
		'zandi_socials',
		array(
			array( 'icon' => 'instagram', 'label' => 'اینستاگرام', 'url' => $contact['instagram'] ),
			// The channel, not support — the label says so, because these are
			// profiles to follow. Support lives in the column below this row.
			array( 'icon' => 'telegram', 'label' => $contact['telegram_label'], 'url' => $contact['telegram'] ),
		)
	);
}

/**
 * Footer link columns.
 *
 * @return array<int,array{title:string,links:array<int,array{label:string,url:string}>}>
 */
function zandi_footer_columns() {
	$courses = array();

	foreach ( zandi_courses_data() as $course ) {
		// What can be bought, as on the homepage; /courses/ carries the rest.
		if ( ! zandi_course_on_sale( $course['slug'] ) ) {
			continue;
		}

		$courses[] = array(
			'label' => $course['short_name'],
			'url'   => zandi_course_url( $course['slug'] ),
		);
	}

	return apply_filters(
		'zandi_footer_columns',
		array(
			array(
				'title' => 'دوره‌ها',
				'links' => $courses,
			),
			array(
				'title' => 'آکادمی',
				'links' => array(
					/*
					 * «روش تدریس» stays in the footer as an anchor, not a page.
					 * zandi_resolve_anchor() turns it into an absolute URL when
					 * the footer is rendered anywhere but the homepage, so it
					 * still works from a course page.
					 */
					array( 'label' => 'روش تدریس', 'url' => zandi_resolve_anchor( '#about' ) ),
					array( 'label' => 'درباره من', 'url' => zandi_section_url( 'about' ) ),
					array( 'label' => 'سوالات متداول', 'url' => zandi_section_url( 'contact' ) . '#faq' ),
					array( 'label' => 'تماس', 'url' => zandi_section_url( 'contact' ) ),
				),
			),
		)
	);
}
