# Zandi Academy — project context

**Read this before writing any code.** It exists so every agent starts with the
same context and the owner does not have to re-explain the project each time.

---

## What this is

A website for **آکادمی زندی** — a French-language academy **based in Iran**,
teaching Persian speakers. The site's job is to build trust and get visitors to
book a class.

| | |
| --- | --- |
| Platform | **WordPress**, self-hosted |
| This repo | The theme (`wp-content/themes/zandiacademy/`) |
| Site language | **Persian (fa_IR)**, RTL |
| Audience | Iranian residents, paying in **Toman** |
| Teaches | French only — not a multi-language school |

---

## Hard rules

1. **WordPress-native code only.** Everything must be something WordPress can
   read and run directly: PHP templates, hooks, filters, the plugin API. Use
   core functions (`wp_enqueue_script`, `wp_nonce_field`, `esc_html`,
   `wp_safe_redirect`, `add_action`) rather than hand-rolled equivalents.
2. **No build step.** No npm, no bundler, no Tailwind, no page builder. Plain
   CSS and plain JavaScript, committed as-is. The repo previously held a
   React/Vite app; it was deliberately removed. Do not reintroduce one.
3. **Iranian payment methods only.** Stripe, PayPal, Google Pay and every other
   Western processor are unavailable in Iran — never propose them. See
   [`docs/wordpress-iran-stack.md`](docs/wordpress-iran-stack.md).
4. **RTL and Persian throughout.** Logical CSS properties, Persian digits via
   `zandi_fa_digits()`, Jalali dates.
5. **Research before implementing.** Iranian services change fast and plugins
   get pulled from WordPress.org. Check current status on the web before
   recommending or integrating anything — do not rely on memory. A concrete
   example of why: the popular **IDPay** WooCommerce plugin was **closed by
   WordPress.org on 7 April 2026 for a security issue**. Recommending it from
   memory would have shipped a vulnerability.
6. **Every page is https, and nothing may leave a visitor on an http one.**
   The site's address is https, so the sign-in cookies (WordPress's own and the
   theme's) are `Secure`. A browser hides `Secure` cookies from any http page,
   so a student who signed in correctly looks signed out the moment they stand
   on `http://`. That was the cause still left on 1 October 2026 after a day of
   fixes to the sign-up journey; the owner confirmed 1.5.5 fixed it. So:
   - Build links with `home_url()` or as relative paths, and never hard-code
     `http://`. `admin_url()` is safe here: when the site address is https,
     WordPress defines `FORCE_SSL_ADMIN` itself, unless `wp-config.php` sets it
     first. The sign-in log page shows its value.
   - Never remove the http→https switch at the top of `zandi_landing_script()`.
   - When anyone reports «signed out after signing in», look at the address bar
     in their screenshot before reading any code. A «not secure» triangle is
     the whole answer.

   The detail is item (7) of the return-address rule below.

---

## What the owner wants help with

- Writing code for the site
- Changing the theme
- Configuring WordPress itself — installing and setting up plugins, wiring
  payment gateway APIs, and adding features

Treat WordPress admin configuration as in scope, not just theme code. When a
task needs settings changed in wp-admin, give the exact click path in Persian
UI terms alongside any code.

---

## Repo layout

```
style.css  rtl.css            Theme header + full stylesheet, RTL refinements
functions.php                 Setup, enqueues, nav walker, routing
header.php  footer.php
front-page.php                Homepage — section ordering only
index.php  page.php  single.php  comments.php  searchform.php
inc/
  content.php                 Every Persian string, behind apply_filters()
  icons.php                   Inline SVG icon registry
  template-tags.php           Button, badge, avatar, rating, heading helpers
template-parts/home/          One file per homepage section
template-course.php           /courses/{slug} — one template for every course
template-section.php          /{section}/ — courses, about, contact
template-parts/course/        One file per course-page section
inc/courses.php               All course data and copy
assets/css/courses.css        Course-page layout + components, scoped to
                              .course-page. Colour comes from style.css.
template-placement.php        /placement/ — the free تعیین سطح test
template-parts/placement/     Intro, one question, the form, the result
inc/placement.php             Route, scoring, copy, storage — the whole feature
inc/data/questions.json       The question bank. VERBATIM. Never edit by hand.
assets/css/placement.css      Placement components, on the site palette
assets/js/placement.js        The stepper. Additive; the test works without it.
template-account.php          /login/ and /register/
template-dashboard.php        /panel/ — the student dashboard
template-parts/account/       Sign-in and sign-up forms
template-parts/panel/         One file per panel section
inc/auth.php                  Student accounts — signup, login, route guards
inc/auth-trace.php            TEMPORARY sign-in log for the owner, wp-admin only
inc/panel.php                 Copy and data for the account pages and the panel
assets/css/panel.css          Account + panel components, on the site palette
template-podcast.php          /podcast/ — پادکست Bonjour Monjour
template-parts/podcast/       Hero, free episodes, سرفصل, the steps, the plans
inc/podcast.php               Route, plans, entitlement, the Telegram bridge
assets/css/podcast.css        Podcast components. Purple is an ACCENT here and
                              never a ground — the file's header says why.
template-free-podcast.php     /free-podcast/ — days of podcast for signing up
template-parts/free-podcast/  Hero (four states), the cards, the closing band
inc/free-podcast.php          Who receives the gift, the owner's on/off switch,
                              the page's states and copy
assets/css/free-podcast.css   The one page allowed a cream ground and the
                              podcast's lime; no illustration under 640px
inc/vip.php                   VIP: one product, five courses on ONE SpotPlayer
                              licence, 180 podcast days, 5 private sessions —
                              and the copy, tile, ticket and route helpers
inc/coupons.php               کد تخفیف: the checkout field, a start date, phone
                              numbers, the FAQ entry — on WooCommerce's coupons
template-vip.php              /vip/ — what VIP holds, short; links to each course
template-parts/vip/           Hero, «VIP یعنی چی؟», the courses, the price, the
                              steps, the questions
assets/css/vip.css            /vip/ and the /courses/ ticket. Gold on navy and
                              ivory; the course-page tile is in courses.css
template-dictionary.php       /dictionary/ — واژه‌نامه, every word and conjugation
template-parts/dictionary/    Search band, a French word, a Persian word, the
                              conjugation, not-found, the aside, the credit
inc/dictionary.php            Route, filing keys, lookups, redirects, copy
inc/data/dictionary/          The data, BUILT by tools/dictionary/build.py.
                              Never edit by hand; rebuild.
assets/dictionary/            Suggestion lists the browser fetches while typing
assets/css/dictionary.css     Dictionary components, on the site palette
assets/js/dictionary.js       Suggestions, French letters, the French voice,
                              recent searches. Additive; the pages work without it.
tools/dictionary/             The offline pipeline and its README — the exact
                              source URLs and licences. Never run by WordPress.
template-conjugation.php      /conjugation/ — صرف فعل, every tense, no meanings
template-parts/conjugation/   Search band, a verb, the front page, a miss, the credit
inc/conjugation-route.php     Its address, sitemap list and LOADER — the only part
                              of the tool functions.php requires
inc/conjugation.php           The tool itself. Required on parse_request for a
                              /conjugation/ address, never on another page.
inc/class-zandi-conjugation-sitemap-provider.php
                              Its sitemap: 5,245 URLs, paged by core
inc/data/conjugation/         BUILT by tools/conjugation/build.py. Never edit.
assets/conjugation/verbs.json Every verb, for suggestions while typing
assets/css/conjugation.css    The tool's components, on the site palette
assets/js/conjugation.js      Suggestions, French letters, the French voice.
                              Additive; the pages work without it.
tools/conjugation/            Its offline pipeline and README. Never run by WordPress.
inc/students.php              پنل دانشجوها — the owner's own screen. wp-admin
                              ONLY: functions.php requires it under is_admin().
inc/class-zandi-students-table.php
                              Its WP_List_Table, required inside the screen
                              callback — the parent class is a wp-admin class.
assets/css/admin-students.css Its stylesheet, on that one screen and no other.
tests/                        Command-line checks that run the theme against a
                              WordPress stub — `php tests/test-render.php`.
                              CLI-only: the theme directory is web-served.
                              test-reviews.php pins the students' own words.
tools/zandi-perf-probe.php    A temporary mu-plugin the owner uploads to
                              wp-content/mu-plugins/ to measure where a page
                              load's time actually goes. NOT loaded by the
                              theme and not part of its runtime.
tools/video/                  The course-video edit pipeline: transcribe,
                              text check, overlay render, sound effects,
                              composite. One timeline per video in
                              timelines/. Never run by WordPress.
tools/video/stories/          9:16 Instagram stories cut from lesson
                              clips — docs/video-editing.md §8.
tools/video/preview/          A course page's sample-lesson video: a title,
                              then the clips whole — video-editing.md §9.
tools/video/phrase-reel/      «Phrase reels»: French phrases in her voice,
                              one card each, then recap + website card.
                              Specs in reels/ — video-editing.md §10.
tools/video/lesson-reels/     Conjugation and word-by-word sentence reels
                              for @zandiacademy — video-editing.md §11.
tools/video/highlights/       The stories inside @zandiacademy's six
                              highlights. make.sh rebuilds them all.
docs/video-style/phrase-reel/ The two approved phrase reels, kept WHOLE
                              (MP4) at the owner's request, 27 Nov 2026.
tools/video/story-reels/      The drawn cartoon story reels (خواستگاری and
                              the others). README there; the brief is
                              instagram/docs/story-reels.md.
docs/video-editing.md         How the owner's course videos are edited —
                              READ BEFORE TOUCHING A VIDEO. Reference frames
                              of the approved edit are in docs/video-style/.
assets/images/                Shima's portrait + avatar, and one cover per
                              course — zandi_shima_photo(), zandi_course_cover()
assets/fonts/                 Vazirmatn variable woff2, self-hosted
assets/js/theme.js            The only JavaScript (25 KB, no dependencies)
docs/wordpress-iran-stack.md  Iranian payment + plugin research
docs/performance.md           What the theme does for speed, what the server
                              has to do, and how to measure before changing
docs/persian-web-playbook.md  This project's lessons, written for agents on the
                              owner's OTHER Persian-client projects. Advisory,
                              not rules for this repo — update it when a lesson
                              here changes. The .txt beside it is a byte-for-byte
                              copy for tools that refuse .md files: after editing,
                              `cp docs/persian-web-playbook.md docs/persian-web-playbook.txt`.
instagram/                    The academy's Instagram page, @zandiacademy: facts,
                              brand, Shima's approvals, the setup plan. Notes and
                              images only, never PHP, so WordPress never loads it
                              (owner, 9 December 2026: a section here rather than
                              a second repository). Has its own CLAUDE.md.
```

Full detail in [`README.md`](README.md).

---

## Conventions already established

- **Assets are versioned by their own mtime**, through
  `zandi_asset_version( $path )`. ZANDI_VERSION alone was the cache-buster for a
  long run of commits and never moved, so every stylesheet stayed pinned at
  `?ver=1.1.0` and browsers, the host cache and the CDN all kept serving the copy
  they first saw. Templates are PHP and update instantly, so deploys looked
  half-applied — new copy on the page, old layout around it, and nothing to point
  at. **Never enqueue an asset with the bare constant.**

- **Content lives in `inc/content.php`**, every getter wrapped in
  `apply_filters()`. That is the seam for ACF/Customizer later. Do not hard-code
  copy into templates.
- **No copy anywhere may name a support channel.** Every «بپرس» on the site
  reads «از صفحه تماس بپرس» and links to `zandi_support_url()` → `/contact/`.
  **`zandi_contact()` is the only place a URL or an `@name` is written down.**
  Three templates render what it holds — `template-parts/home/contact.php`,
  `footer.php` and `template-parts/panel/support.php` — and not one of them
  knows a channel by name; they read the label and the note out of the array
  too. `zandi_socials()` is the same. Moving support — Telegram to WhatsApp,
  WhatsApp to a form — is then one edit, not forty strings across sixteen files,
  which is what it was until 3 August 2026. Two links used to hard-code
  `https://t.me/…` and bypassed the getter entirely — if you add a support link,
  use the array.
  The check is a grep, and it is exact:
  `grep -rn "t\.me/" --include="*.php" .` **must only hit `inc/content.php`,
  the three `group_url` lines in `inc/courses.php`, and the bot's deep link in
  `zandi_podcast_connect_url()` (`inc/podcast.php`)** — that last one is the
  podcast bot, not a support channel, and this line failed to list it from the
  day it was added until 27 September 2026.
- **The one exception: each course's study group.** `group_url` in
  `zandi_courses_data()`, read through `zandi_course_group_url( $slug )`, and
  labelled by `course_group` in `zandi_panel_copy()`. That label is the only
  copy on the site allowed to name a messaging app, and the exception is
  deliberate on three counts: the groups are **per course**, not one support
  address, so `zandi_contact()` is the wrong home for them; they are **course
  delivery** — files and exercises — not support; and they render **only in the
  panel, to a student who owns that course**, never on a public page. A student
  handed a group link has to be told which app it opens or the button is a
  mystery. `tests/test-panel.php` pins all of that, including that no public
  template reads a group URL.
  Run it after touching any of the four files above. (CLAUDE.md claimed until
  2 September 2026 that `test-support.php` enforced this. There is no such file
  in the repo and there is no evidence there ever was — it was a scratchpad
  script that did not survive its session.)
- **Three Telegram destinations, and they are not interchangeable.** `support`
  (`@tav_1089`) is where a human answers and is what «پشتیبانی» means everywhere.
  `teacher` (`@shima_zandi`) is Shima's own account and appears **in the student
  panel only** — it is what having an account buys you, not a public inbox; the
  owner decided this on 2 September 2026. `telegram` (`@zandiacademy_fr`) is the
  public broadcast **channel**: content, not support. Until that date only
  `telegram` existed and the whole site pointed at it, so the panel's «تماس با من»
  and the contact page's «پشتیبانی ۲۴ ساعته» both landed somewhere nobody replies.
  Do not re-merge them.
- **Section partials compose the helpers in `inc/template-tags.php`** and never
  repeat markup. New visual pattern → helper first.
- **Facts only.** Never invent a statistic, testimonial, instructor, address or
  phone number to fill a layout. An earlier draft did exactly that and shipped a
  wrong first name for a real person. Missing data gets an empty state and a
  TODO — `zandi_contact()` is the pattern.
  **The reviews in `zandi_testimonials()` are verbatim and carry no rating.**
  Every word, emoji and line break is what the student actually wrote — do not
  tidy the spelling, do not shorten one to fit a card; the layout adapts to the
  words, the way it does to the owner's photographs. There is deliberately no
  `rating` key: all three wrote prose and none awarded stars, and a 5/5 nobody
  gave is an invented statistic. **`tests/test-reviews.php` pins every quote by content hash**, so a
  later edit cannot quietly reword someone — changing a hash has to be a
  deliberate act, and the only honest reason is that the student sent new text.
  (CLAUDE.md cited a `verify-quotes.php` and a `verify-sort.php` until
  15 September 2026. Neither was ever in the repo — both were scratchpad scripts
  that died with the session that wrote them, exactly as `test-support.php` had.
  A check nobody can run is not a check: put it in `tests/`.)
- **Reviews are NOT level-scoped, and one list serves the whole site.** The
  homepage and all three course pages render the same
  `zandi_testimonials_carousel()`; `zandi_course_testimonials()` is now an alias,
  not a second list. A review is about the teaching, so someone who wrote after
  finishing A1 belongs on the B1 page too — the owner settled this on
  3 September 2026. That is also why no heading may say «نظرات این دوره»: it
  would be false on every page but one. `zandi_testimonials_copy()` holds the
  general wording.
  A student's level is shown **only** when they bought more than one course, as
  «A1 · A2 · B1» from `zandi_testimonial_levels()` — a record of what they paid
  for rather than a placement, and those reviews sort first. A single-course
  student shows no level at all. **An empty `courses` means the review does not
  say** (بهاره سلطانی and علی دانش, 28 October 2026): it shows no level and is
  never filled in by guessing — ask the owner. The codes are Latin: they need `dir="ltr"` on
  the badge element and must never go through `zandi_fa_digits()`.
  **Position inside a group is the array order, and it is sometimes load-bearing.**
  `zandi_sort_testimonials()` only lifts the returning students to the front; it
  keeps the given order within each group, which is the whole mechanism behind
  «put this one a bit further down» — the owner asked that of مهدیه ولیزاده on
  15 September 2026 and she is third because she is third in the array. Reorder
  that array and you have silently overruled it; `tests/test-reviews.php` holds
  it.
- **A review quote goes through `zandi_bidi()`, not `esc_html()`.** Students
  write French inside Persian sentences — «مورد Imparfait رو فرقش با passée
  composé فهمیدم», «پایه ی A1و تموم شد» — and a bare Latin island in an RTL
  paragraph is laid out right-to-left against its neighbours, so two French
  words either side of a Persian one swap places and a level code lands on the
  wrong side of the word it belongs to. The card shipped with `esc_html()` and
  the bug was invisible until the first review containing French arrived, on
  3 September 2026. `nl2br()` goes on the OUTSIDE — `zandi_bidi()` escapes as it
  goes, and its chain never matches across a newline, so the two cannot
  interfere. `tests/test-reviews.php` asserts every Latin run in every quote
  comes back inside an isolate, and pins the three shapes the students actually
  wrote: a conjunction glued to a code («وB1»), a lowercase code («b1»), and a
  sub-level carrying a dot («A1.2»), which the chain must keep whole.
- **Every «ادامه مطلب» button would otherwise have the same name.** A screen
  reader lists them by name with nothing to say which review each opens, so each
  carries a `.screen-reader-text` suffix naming the student — the same trick
  `zandi_button()` plays with `sr_label` — and an `aria-controls` pointing at its
  own quote. The visible label is still just «ادامه مطلب».
  The labelled `role="region"` sits on the carousel WRAPPER, not on the `<ul>`:
  putting it on the list replaced the list role and cost «list, N items», which
  is the one announcement that says how many reviews there are. The `<ul>` keeps
  `tabindex="0"` because it is the element that actually scrolls.
- **A clamp that hides text must be measured after the fonts land.** The
  «ادامه مطلب» expander is revealed only when a review is really clipped, and
  measuring at load — before self-hosted Vazirmatn arrives — had the fallback
  stack reporting three hidden lines on a review that fits, so a 278-character
  quote offered a button that expanded nothing. `document.fonts.ready` is the
  only honest moment to ask, and the measurement re-runs on resize because a
  narrower card wraps to more lines.
  The fade over a clamped quote is a **mask on the text**, not a gradient laid
  over it. Every anchor an overlay could use here is wrong — a `-webkit-box`
  cannot carry a pseudo-element reliably, and anchoring to the card body painted
  the gradient straight over the button. Caught by screenshot.
- **Carousel items are sized so a card is never cut in half.** A fixed `24rem`
  left the third review sliced by the container edge on a 1440 screen, which
  reads as broken text rather than as «scroll for more». The track divides the
  row into whole cards instead — one with a peek on a phone, two on a tablet,
  three on a laptop. When everything fits there is nothing to page through, so
  `theme.js` marks the carousel `is-static` and the arrows go rather than sitting
  permanently disabled; they return by themselves once there are enough reviews.
  Autoplay follows the same rule — it never starts without overflow, never under
  `prefers-reduced-motion`, and stops for good the moment somebody scrolls,
  clicks a control or expands a card, because resuming under a reader is worse
  than not moving at all. **Its three reasons to hold — hover, focus, hidden tab
  — are tracked separately.** They shared one boolean once, so switching away
  from the tab and back resumed autoplay under a pointer that had never left the
  carousel.
  **A flex row is as tall as its tallest child, so expanding one review grew all
  six** (464px → 582px, measured) and the five still clamped carried the
  difference as white space. `.carousel__track:has(.testimonial__quote.is-expanded)`
  drops to `align-items: flex-start` so only the opened card grows; where
  `:has()` is unsupported the row behaves as it did before, which is tidy rather
  than broken.
- **Digits:** Vazirmatn's `ss01` font feature is deliberately **off** — it
  rewrites Latin digits as Persian and corrupts CEFR codes like `A2`/`B2`.
  Localise explicitly with `zandi_fa_digits()`.
- **RTL:** `style.css` uses logical properties so layout mirrors itself;
  `rtl.css` carries only gradient angles and physical `translateX`. Note that
  `inset-inline-start` resolves against the element's **own** `dir` — putting
  `dir="ltr"` on a positioned box flips which edge it anchors to.
- **Progressive enhancement:** `<html>` ships `no-js`, swapped before first
  paint. Nothing may depend on JavaScript to be readable.
- **Student accounts are WordPress users.** `inc/auth.php` adds `/register/`,
  `/login/`, `/logout/` and `/panel/`. Identity is the **mobile number**
  (`user_login` + `billing_phone` meta); email is optional. The auth forms post
  to themselves and are processed on `template_redirect`, the way
  `wp-login.php` does, so they re-render with errors and keep phone numbers out
  of query strings and server logs.
- **A route is only real when it is declared in all three places** —
  `zandi_register_routes()`, `zandi_query_vars()` and `zandi_parse_request()`,
  all in `functions.php` — **and its URLs are built by a helper** that falls back
  to a query string when permalinks are «ساده». Miss the parse_request entry and
  the route dies the moment a plugin flushes the rewrite rules; miss the URL
  helper and every link 404s at the web server before PHP even runs.
- **The search-console verification file is the one path that is deliberately
  NOT a route.** Google fetches `/google2efa9fda7b12fc25.html` from the site
  root and reads one line out of it, byte for byte. This repo is the theme, so a
  committed file would be served from `/wp-content/themes/…` where Google never
  looks — `zandi_serve_verification()` answers the literal path on `init`
  instead, from the whitelist in `zandi_verification_files()`. Do not «fix» it
  by moving it into the rewrite table: the point is to answer without depending
  on rewrite rules any plugin can flush. Removing the file or the handler
  revokes ownership of the property.
- **The free-consultation form is gone** (30 July 2026). `zandi_handle_booking()`,
  `zandi_booking_confirmed()` and the `zandi_booking_submitted` action were
  removed with it. Do not reintroduce them.
- **Digits owns both auth pages; the theme gets out of its way.** `/login/` and
  `/register/` are two real routes and each renders Digits' own form —
  `df_digits_form_login()` and `df_digits_form_signup()`, both resolved through
  `zandi_auth_form_markup( $route )`. A combined one-field form was attempted and
  abandoned: Digits ships two forms that cross-link, and forcing them into one
  broke signup. **Phone only** — enabling email makes Digits render a tabbed
  form.
- **Both auth pages must always come from the same system.** The regression worth
  remembering: `/login/` rendered Digits while `/register/` fell back to the
  theme's own password form, so a student could sign up with a password and then
  be unable to sign in, because the login form wanted a code. Anything that
  changes one auth page changes the other. **Do not add a third auth page.**
  (An earlier note here said `/register/` 301s to `/login/` when an OTP provider
  is active. It does not, and has not since the two-form decision — that
  redirect belonged to the abandoned single-form plan and was removed with it.)
- **The provider's form is rendered on `template_redirect`, not in the
  template.** `zandi_prepare_auth_form()` builds it early and
  `zandi_auth_form_markup()` hands the template the stash. This is not caching.
  A plugin enqueues the script its form needs at the moment it is asked for the
  markup; asking from inside a partial happens after `wp_enqueue_scripts` has
  fired and `wp_head()` has printed, so every `wp_enqueue_script()` Digits made
  went into a queue nobody would flush again and **its JavaScript never reached
  the page**. The symptom was not a missing stylesheet — it was that Digits
  hides all but the current step panel with JS, so «ورود», «عضویت» and «تایید
  شماره موبایل» all rendered at once, stacked, on `/register/`. Any provider
  swapped in here needs the same treatment.
- **Digits' markup is cleaned in PHP, not fought with selectors.** The theme
  holds the provider's form as a string before printing it, so
  `zandi_clean_provider_form()` (`inc/auth.php`) removes the two things that
  duplicate the card — Digits' own «عضویت» heading and its «اکنون وارد شوید»
  cross-link — by matching their **text**, never a class name. Three rounds of
  CSS failed at this because class names do not partition; text does.
  **The function fails open, and that property is the point.** Missing `ext-dom`,
  a parse error, an empty result, a result with no `<form>` left in it — every
  one returns the original string. If it ever returned `''`, the theme would
  conclude no OTP provider is active and draw the password fallback, which is
  the split-auth regression two bullets down. Never add a path that can return a
  shorter-but-broken string. `zandi_norm_fa()` handles the invisible differences
  (ZWNJ, Arabic ي/ك) that make «ثبت‌نام» and «ثبت نام» compare unequal.
- **Digits' *runtime* notices are tagged by shape in JS, not matched by class.**
  The notices are injected by the plugin's own JavaScript after an AJAX call, so
  the PHP cleaner never sees them, and four rounds of CSS substring matching
  (`error`, `msg`, `notice`, then `alert`, `warn`, `toast`) all missed the box
  that actually ships — it arrived cyan with pale pink text, at a contrast ratio
  of 1.15. `initProviderNotices()` in `theme.js` watches the document on
  `.panel-page` and tags anything that appears after load, carries text, and is
  painted a colour the theme does not own (`THEME_SURFACES`); `panel.css` styles
  `.zandi-provider-notice`. That class is the **only** place in the file where a
  geometry override on the plugin's own element is allowed — `position: static`,
  because Digits floats the notice over the field it is complaining about — and
  it is allowed precisely because the theme identified that one element itself
  rather than casting a substring net that might also be holding the step track.
- **Never style a plugin's markup by class-name substring.** The override sheet
  in `assets/css/panel.css` once matched `[class*='dig']`, `[class*='tab']` and
  `[class*='digit'][class*='submit']`, and forced `max-width`, `width` and
  `display` through them. Those substrings do not partition the way it assumed:
  `digits_tab_content_mobile active` is a step *panel*, `digits_submit_wrapper`
  is a *container*, and the step track is deliberately wider than its box. The
  result was a stray navy pill behind the phone field, a button bleeding past
  the card and overlapping panels. The sheet now follows two rules — **style
  only real controls** (`input`, `select`, `button`, `a`), and **set no layout
  property on anything the plugin owns**. Colour is safe to sweep broadly;
  geometry never is.
- **The built-in phone + password form is a deliberate fallback**, reachable only
  while no OTP plugin is active. Digits is paid software in the auth path whose
  8.4.6.x line carried CVE-2025-4094. If it is deactivated or its licence lapses,
  `/login/` must degrade to a working form, not a blank card.
- **The mobile number is the join key** between the WordPress account, the
  WooCommerce order and the SpotPlayer licence. Each writes it under a different
  name, so `zandi_user_phone()` walks `zandi_phone_meta_keys()` and
  `zandi_sync_student_phone()` mirrors the result into `billing_phone`. Do not
  read a phone number straight out of one meta key.
- **`zandi_identity_verified()` is only consulted on the fallback path.** With
  Digits active the code is verified before the user row exists, so it is never
  reached. It is not a security check.
- **The owner's student panel is wp-admin code, and the `is_admin()` guard on
  its `require_once` is the feature, not a tidiness.** She asked for every
  student in one place *without slowing the website*, and the honest way to
  promise that is to make a public request unable to reach the code at all — it
  is not parsed, no hook is registered, no query is attributable to it. Three
  writes do happen outside wp-admin and they are the whole list: the last
  sign-in on `wp_login`, the placement mirror and tally on
  `zandi_placement_completed`, and the owned-courses mirror on
  `woocommerce_order_status_changed`. Every one is on an **event** — signing in,
  finishing the test, paying — never on a page view. Add nothing to that list
  without the same test.
- **Two mirrors exist so the list can be one query instead of twenty.**
  `zandi_placement_level` / `_score` / `_time` mirror the serialized placement
  result, and `zandi_course_owned` (one meta row per course) mirrors what
  WooCommerce orders say a student owns — the same trick WooCommerce plays with
  `_money_spent`. SQL cannot see inside a serialized array, so without them the
  screen could neither filter by level nor show a course without an order query
  per row. **They are derived and never authoritative:** the result array and
  the orders are the record, both mirrors are rebuilt wholesale rather than
  patched, and one student's own page reads live. A stale mirror can misfile a
  row in a list; it can never misreport the student you are looking at.
- **Nothing on that screen sorts on user meta, and that is deliberate.**
  `meta_key` plus `orderby => meta_value` is an INNER JOIN in `WP_User_Query`,
  so sorting by level or by amount paid silently drops every student who has not
  taken the test or never bought anything — the rows you most want to see. Name
  and signup date sort because they are real columns on `wp_users`; everything
  else is a filter. Do not "fix" this by adding a sortable meta column.
- **No Gravatar anywhere in the panel.** secure.gravatar.com is not reliably
  reachable from Iran, and twenty rows each waiting on an avatar that never
  arrives is a screen that looks broken. The initial is drawn in CSS from
  `zandi_first_char()`.
- **Account and panel pages carry no `.reveal`.** Scroll-reveal starts at
  opacity 0 and is undone by JavaScript; a login form that needs a script to
  become visible can fail shut. **The placement test is the same kind of page
  and follows the same rule** — its intro is the instructions someone has to
  read before they can start, not decoration. This was caught by screenshot:
  with `.reveal` on those cards the page rendered as a heading, a button and
  nothing in between.
- **A control that only works with JavaScript ships `hidden` and is revealed by
  the script that makes it work — never rendered dead.** The licence copy button
  in `template-parts/panel/courses.php` is the pattern: `theme.js` reveals it
  only after `canCopy()` confirms the browser can actually write to the
  clipboard, so a visitor with scripts off, or on a browser with no clipboard
  access, sees no button rather than one that does nothing. The licence stays
  plain selectable text underneath either way, which is what makes leaving the
  button out a complete answer instead of a degraded one. **It needs an author
  `display: none` to back it up** — `.panel-licence__copy[hidden]`, scoped to
  that one control — because `[hidden]` is a user-agent rule and `.btn`'s
  `display: inline-flex` beats it, the same trap `placement.css` already
  documents. Scoped narrowly on purpose: `.panel-page [hidden]` would reach
  Digits' markup, and the theme sets no layout property on a plugin's elements.
- **Both labels of a two-state control live in the markup, not in the script.**
  «کپی کن» and «کپی شد» are two spans stacked in one CSS grid cell, one made
  `visibility: hidden`, and `theme.js` only toggles a class. Writing «کپی شد»
  into `theme.js` would have put a user-facing string where no filter could
  reach it — the one thing `inc/content.php` and `zandi_panel_copy()` exist to
  prevent. Sharing the grid cell is what stops the button resizing at the moment
  of the press. (`theme.js` still holds «نمایش»/«پنهان» on the password toggle,
  from before this rule; it is the last one left.)
- **Nothing above the fold carries `.reveal` either — and that one is about
  speed, not accessibility.** `.reveal` is `opacity: 0` until deferred
  `theme.js` adds `is-visible`, so the homepage headline, its paragraph and its
  buttons were invisible from first paint until the whole document had parsed
  and the script had run. That is precisely the window Largest Contentful Paint
  is measured in: the site reported a slow largest paint for text that had been
  ready the entire time. Proved by screenshot on 16 August 2026 — with scripts
  not yet run, the hero was an empty white column. The `no-js` rule does not
  help; it covers scripts being *off*, not scripts that simply have not run yet,
  which is every first visit. A scroll-reveal above the fold never animates
  anyway — the observer finds the element already in view. `home/hero.php` and
  `course/hero.php` are both clean; keep them that way.
- **`inc/seo.php` owns the head tags, and every one of them stands down for an
  SEO plugin.** The theme writes its own `description`, `canonical`, `og:`,
  `twitter:` and JSON-LD, because the course and section pages are virtual
  routes that Yoast and Rank Math cannot edit anyway. That output is
  unconditional, so installing one of those plugins later would put a **second
  canonical** on every course and section page, and two canonicals that disagree
  are worse than none. `zandi_seo_plugin_active()` is checked at the top of
  every head function — including the three older ones in `functions.php`. The
  single exception is the **robots tag in `zandi_placement_head()`**, which is
  printed either way: a result URL carries one person's score, and standing down
  from `noindex` because a plugin happened to be installed would publish it.
  Two robots tags are harmless — a crawler takes the most restrictive.
  **One consequence worth knowing before it bites:** the homepage `<title>` is
  now set in code by `zandi_home_title()`, not by تنظیمات ← همگانی. eNamad's
  «تایید عنوان» method works by pinning that title to a verification code for
  one deploy (see the eNamad row below) — changing the site title in wp-admin
  will no longer do it. Filter `zandi_home_meta` instead, and remove the filter
  afterwards.
- **Recommended by ChatGPT: what the site can do is small, and it is done.**
  The owner found on 9 December 2026 that ChatGPT names other academies and not
  this one. ChatGPT's search reads pages through OAI-SearchBot and leans on
  Bing's index. Every one of those crawlers is foreign, and a remote session has
  never reached this site (see the performance bullet). So the first question is
  whether they can fetch it at all, and only the owner can answer that, from
  Search Console's «Test live URL» and Bing Webmaster Tools. In the code,
  `zandi_schema_organization()` carries the Latin names («Zandi Academy», «Shima
  Zandi») and Shima as a full Person node, because an assistant matches a
  business across sites by name. It is printed on every course and section page
  as well as the homepage, because a Course's `provider` is an `@id`, and an
  `@id` only resolves on the page it is printed on. `tests/test-seo.php` holds
  both, and holds the facts-only rule there: no address, phone or rating.
  **Do not add `llms.txt`:** no measurement in 2026 found ChatGPT or Google
  reading it. **Do not suggest OpenAI's Business Hub:** it is for businesses
  located where ChatGPT is available, and Iran is not on OpenAI's list.
- **PageSpeed's failures that come from the eNamad seal stay unfixed, on
  purpose.** The owner's first PageSpeed run (9 December 2026) failed three
  items because of the seal: its link has no name (`alt=''` inside the `<a>`),
  its image has no width and height, and its image fails to load from Google's
  servers, which is a console error. All three come from eNamad's issued code,
  which must stay verbatim (see the eNamad row below). Do not add `aria-label`,
  `alt`, `width` or `height` to it in order to pass an audit. Everything else
  that run flagged was fixed in 1.6.9: small text under 4.5:1 contrast (the
  logo's «FRANÇAIS», the breadcrumb, the gift card's eyebrow, the syllabus
  numbers), and the logo link's spoken name, which did not contain its visible
  words. **`opacity` on text lowers its contrast** — the breadcrumb was navy at
  0.65 and measured 3.2:1. Check a colour change with axe at 412 and 1350px
  before calling it done. The real Core Web Vitals failure in that run was the
  server: 3.7 s to first byte in field data. See `docs/performance.md`.
- **A virtual route with no `document_title_parts` filter has no title.**
  `zandi_prepare_virtual_page()` sets `is_home = false` and claims nothing in
  its place, so every branch `wp_get_document_title()` tests is false,
  `$title['title']` is never assigned, and the title collapses to the site name
  alone. `/login/`, `/register/` and `/panel/` all rendered
  `<title>آکادمی زندی</title>` until 16 August 2026. **Any new route needs a
  title filter as surely as it needs the three declarations in `functions.php`.**
  The account routes are also `noindex, follow` — a sign-in form and a private
  dashboard do not belong in an index.
- **`404.php` exists, and deleting it does not degrade gracefully.**
  `zandi_course_template()` answers an unknown course slug with
  `get_query_template( '404' )`, which returns `''` when the theme ships no
  `404.php` — `template_include` then yields nothing and WordPress includes
  nothing at all. Before that file existed, `/courses/a3` returned a 404 status
  with a **completely empty document**: no `<title>`, no heading, no chrome.
- **The theme is not what is slow, and that has now been established four
  times.** Audits on 4 and 16 August and 2 September 2026 each went looking for
  a front-end cause and each found the same thing: no outbound HTTP anywhere in
  the theme, every front-end data getter memoised or cached, cookies scoped to
  the auth and placement routes so an anonymous page view is page-cacheable,
  `flush_rewrite_rules()` guarded by a version compare, `theme.js` on passive
  listeners and IntersectionObserver, and the stylesheets scoped per page type
  with no overlap. **Before opening another stylesheet, read
  `docs/performance.md` part 0 and get a measurement.** The remaining seconds
  are server-side — OPcache, autoloaded options, the page cache actually
  serving — and `tools/zandi-perf-probe.php` exists so they can be measured
  from inside Iran, where the site is reachable and a remote agent is not.
  A remote session cannot reach `zandiacademy.com` at all: it stalls mid-TLS
  and times out, which may be the host filtering foreign IPs and is *not*
  evidence about the server either way.

- **Theme images are files, not attachments, so nothing gives them a `srcset`
  for free.** `wp_get_attachment_image()` never sees `assets/images/`, and the
  site served `shima.webp` — 1282px wide, 74 KB — at full size to a 360px
  phone, where it is also the largest paint. `zandi_image_srcset()` looks for
  `{name}-{width}.{ext}` beside the original and returns `''` when none exist,
  so the plain `src` keeps working. Variants are generated once with GD and
  committed; there is no build step here. **Scaled, never cropped.** The course
  covers got the same treatment on 2 September 2026 through
  `zandi_course_cover_srcset()`, at 400 and 600 — two widths, not three,
  because the originals are only 800px wide. (The homepage and `/courses/`
  cards never actually got it until 24 September 2026: the card array from
  `zandi_courses()` carried no `slug`, so the template's lookup raised an
  undefined-key warning and found nothing. It carries one now.) **Its `sizes` lives beside it as
  `zandi_course_cover_sizes()` and the two must be changed together**: a
  `sizes` that disagrees with the grid makes the browser pick the wrong file,
  which is worse than shipping no `srcset` at all.
- **Editing a course video follows `docs/video-editing.md`, and the transcript
  is confirmed by the owner before any caption is drawn.** An earlier edit put
  Persian on screen that was not what she said, misspelled. Quotes on screen
  are her words verbatim, in her colloquial spelling; labels never state what
  she does not say. The approved style (her A1 intro, chosen 2 November 2026)
  is pictured in `docs/video-style/`.
- **Course videos are self-hosted, and they are NOT in this repository.** The
  two clips on each course page — `intro-video.php` and `sample-lesson.php` —
  are served from the site's own domain rather than an Aparat embed, because
  Aparat has no publisher-side switch to turn ads off: a stranger deciding
  whether to trust the academy would watch someone else's ad on the sales page.
  Self-hosting also keeps the `VideoObject` rich result on *this* page instead
  of handing it to the platform. But the files live in the **Media Library**,
  not in `assets/` — the whole theme is ~2 MB packed and one compressed clip is
  several times that, git keeps every version of a binary forever, and swapping
  a clip should not need a push. `zandi_media()` in `inc/content.php` resolves
  an attachment **by the name on the file, through three fallbacks**, so
  uploading `course-a1-intro.mp4` through
  رسانه ← افزودن is the entire publishing step; `zandi_course_video()` returns
  `''` when nothing is uploaded and the «به‌زودی» placeholder renders as
  before. The lookup is a database query, so it is cached in a transient and
  invalidated on `add_attachment` — **without that the page keeps saying
  «به‌زودی» for a day after the upload, which looks exactly like a broken
  feature.**
  **The three fallbacks are not belt-and-braces; each covers a way WordPress
  loses the name the owner typed.** `get_page_by_path()` matches `post_name`,
  and `post_name` is not the filename: WordPress derives it from the title at
  insert and uniquifies it, so anything already holding `course-b1-intro` —
  including a copy in the trash, which is invisible from رسانه — turns the new
  upload into `course-b1-intro-2`; and editing an attachment's title in wp-admin
  afterwards never rewrites `post_name` at all. Both leave the Media Library
  listing the file under exactly the name that was typed while the lookup finds
  nothing, and the owner has no way to see the divergence. That is what the B1
  intro video hit on 15 September 2026. `zandi_media_lookup()` therefore tries
  `post_name`, then an exact `post_title`, then an anchored REGEXP over
  `_wp_attached_file` — the last two only on a miss, and the miss is cached for
  a day, so it costs at most one extra query per unrecorded slug per day.
  **The filename pattern is anchored at a path separator and at the extension
  on purpose**: a `LIKE '%name%'` would answer `course-b1-intro` with
  `my-course-b1-intro-old.mp4`, and the wrong video on a sales page is worse
  than a missing one. `zandi_flush_media_cache()` has to clear the key under
  **all three** names — `zandi_media_names()` — or the miss outlives the upload
  under whichever name the page actually asked for. The transient prefix is
  `zandi_media2_`: bumping it retired every miss the old slug-only lookup had
  cached, which would otherwise have made the fix look like it had not shipped
  for 24 hours. **Bump it again if the lookup ever changes what it can find.**
  `tests/test-media.php` pins all of this. `preload="none"` plus a poster is what makes this cheaper than an
  embed rather than merely ad-free: zero bytes of video until someone presses
  play. Do not raise it to `metadata` or `auto`. **The poster is the one part
  that does live in the theme** — `assets/images/course-{slug}-{kind}.webp`, a
  few tens of KB, committed so it deploys with the layout that positions it.
  **Since 29 October 2026 all twelve are one design, the owner's choice of
  three:** the course cover's photograph half, blurred into its light, a white
  play button, «ویدیوی معرفی» or «نمونه تدریس» above it and the course name
  below, 1600×900, 11–15 KB. **The button sits at the frame's exact centre and
  must stay there:** iOS and Android draw their own play button at the centre
  of a video, and only a centred one lands on top of it instead of beside it.
  The text is split above and below for the same reason — with both lines under
  the button the group read as low, which the owner caught. The renderer is not
  in the repo; regenerate with the same layout if a course is added. `zandi_course_video_poster()` checks the Media
  Library first so it can still be swapped from wp-admin, then that file, then
  the course cover, so a new video is never a blank frame. It needs no width
  variants: `poster` takes one URL and has no `srcset`.

- **`/dictionary/` calls no other server, ever — that was the owner's one
  condition (10 November 2026: «I don't want my website to lag»).** A page reads
  ONE JSON shard of a few tens of KB from `inc/data/dictionary/` and renders; the
  suggestions while typing are static files under `assets/dictionary/` the
  browser fetches with no PHP; pronunciation is the browser's own French voice
  (`speechSynthesis`), because upload.wikimedia.org cannot be relied on from Iran.
  No cookie is set, so word pages are page-cacheable. Do not add a live API,
  an audio host or a database table to it.
  **The data is built, not written.** `tools/dictionary/build.py` joins French
  Wiktionary, English Wiktionary and Tatoeba; its README gives the exact URLs.
  Nothing in the pipeline generates or translates a word — every Persian string
  is one a Wiktionary editor typed — and the owner asked not to have to write or
  translate anything. A wrong meaning is fixed upstream on Wiktionary or by a
  rule in the build, never by editing a shard.
  **The credit line is a licence obligation**, not decoration: Wiktionary is
  CC BY-SA and Tatoeba CC BY 2.0 FR. `template-parts/dictionary/credit.php`.
  **The filing keys exist twice** — `norm_fr`/`norm_fa` in `build.py` and
  `zandi_dict_norm_fr`/`_fa` in `inc/dictionary.php` (and a third, prefix-only
  copy in `dictionary.js`). Change one and change all; `tests/test-dictionary.php`
  checks every key the build wrote against the PHP.
  **It is built unlinked and noindex**, the way `/placement/` was:
  `zandi_dictionary_noindex()` is the one line that launches it. Launching also
  means a menu tab and sitemap entries (thousands of URLs — a provider of its
  own, not a list in `class-zandi-sitemap-provider.php`). A miss, a search and a
  «which word?» page stay noindex after launch, and a word address that finds
  nothing answers 404.
  `zandi_dictionary_aside` is the hook for the course promotions the owner plans
  for the dictionary's side column.
- **`/conjugation/` loads only when somebody opens it — the owner's condition
  (7 December 2026: «lazy load it so it doesn't load with the actual
  website»).** `functions.php` requires `inc/conjugation-route.php` alone: the
  slug, `zandi_is_conjugation()`, the URL helpers, the noindex switch and the
  sitemap list — what a page that is not the tool can need — and
  `zandi_conjugation_maybe_load()`, which requires `inc/conjugation.php` on
  `parse_request` when the query var is set. Every hook that file registers
  fires after `parse_request`, which is why loading it there is enough. **Never
  require `inc/conjugation.php` from anywhere else, and never move a function
  into the route file unless a page outside the tool calls it**:
  `tests/test-conjugation.php` fails on either. The rest is the dictionary's
  promise — one data file of at most 100 KB per page (`build.py`'s
  `SHARD_LIMIT`; a two-letter group over it is split by three letters and
  listed in `meta.json`, and `zandi_conj_shard()` reads that list), no
  database query, no outbound request, no cookie, CSS and JS on its pages only,
  and the suggestion list fetched by the browser on the first keystroke.
  **Conjugation only, no meanings** — that is the owner's ask, and it is what
  lets it hold 5,244 verbs where the dictionary holds the 375 somebody
  translated. **Layout: the owner chose «A» of three on 7 December 2026** — the
  seven tenses taught in class as cards, the other nine closed under «زمان‌های
  دیگر». The other two («two columns», «by mood») were built, shown and
  removed. **Indexable and in the sitemap** — her call the same day. **«صرف
  فعل» is a main-menu tab since 9 December 2026**, at her request, after
  «پادکست»: what the site sells first, then the free tool, then the pages
  about the academy. `zandi_current_nav_url()` lights it on every verb page,
  not only `/conjugation/`. It is built in `zandi_navigation()` from
  `zandi_conjugation_url()`, which is in the route file — so the link on every
  page of the site still never loads the tool; `tests/test-sections.php`
  checks both. Like «پادکست», it lives in the fallback menu and disappears if a
  menu is ever assigned in نمایش ← فهرست‌ها. Only the eight simple
  tenses are stored, without pronouns; `zandi_conjugation_pronoun()` and
  `zandi_conjugation_compound()` rebuild the rest by the same rules as
  `build.py`, which keeps Wiktionary's original wherever the rule would
  differ, and the test checks the rebuild against Wiktionary's own tables for
  65 verbs. Change a rule in one and change it in the other. The credit line
  is CC BY-SA's condition, as on the dictionary. French text on its pages
  carries `word-spacing: 0.2em`: Peyda's Latin space is so narrow that
  «j’ai pris» read as one word.
- **The header is fixed, so every page's first band pads itself by
  `--header-height`.** `.page-hero`, `.placement-page` and the course hero all
  do; `/dictionary/` and `/conjugation/` were built without it, and on both the
  eyebrow and the breadcrumb sat under the logo. Neither the stub nor a test
  sees this; a screenshot does (7 December 2026). A phone media query that
  resets `padding-block` has to keep the header height in it too — the
  conjugation page's did not, the first time.
- **`hidden` does not hide a `.btn`.** `[hidden] { display: none }` is a
  user-agent rule and any author `display` beats it — including
  `.btn { display: inline-flex }`. Every control that ships `hidden` and is
  revealed by script needs an author rule to back it up; `placement.css` carries
  `.placement-page [hidden] { display: none }` for exactly this. Without it the
  no-JS test page showed thirty «بعدی» buttons that advanced nothing.
- **When somebody reports «it says I'm not signed in» or «it sent me to the
  homepage», work through this list before changing any code.** On 1 October
  2026, three releases were built from screenshots alone. The first two each
  fixed something real and still missed the cause; the third found it in the
  screenshot's address bar.
  1. **The address bar in the screenshot.** A «not secure» triangle means an
     http page: Hard rule 6.
  2. **Which theme version is live.** The sign-in log page (next item) prints
     `ZANDI_VERSION`, and so does نمایش ← پوسته‌ها. Testing a fix that has not
     been deployed looks exactly like the fix failing.
  3. **The sign-in log**, `wp-admin/admin-post.php?action=zandi_auth_trace`,
     for as long as it exists. It shows which steps ran, over which scheme,
     which cookies arrived, and why a sign-up pass was refused.
  4. **Replay it in real Chromium before calling it fixed**, and replay the
     paths nobody reported as well. Checkout, the panel and `/free-podcast/`
     share every line of this code. A faithful replay needs all of these:
     - serve http and https on ports 80 and 443 behind `--host-resolver-rules`;
     - serve the public pages as cached copies that run no PHP;
     - send `no-store` on the checkout and the auth pages;
     - launch with `channel: 'chromium'` and without Playwright's
       `--disable-back-forward-cache`;
     - finish the Digits step every way it can end: `history.back()`, a jump
       to `/`, following `redirect_to`, and a reload.

     The PHP stub cannot see any of this, and every check in
     `test-redirects.php` stayed green through every round.
- **There is ONE return address on this site and it lives in `inc/auth.php`.**
  `zandi_remember_intent()` records where somebody was going, `zandi_capture_intent()`
  records it when a signed-out visitor reaches `/login/` or `/register/`, and
  `zandi_resume_intent()` spends it on the first page view after they are signed
  in. **`?redirect_to=` alone cannot work here and never could:** Digits renders
  AND processes both auth forms, so `zandi_handle_login()` and
  `zandi_handle_register()` — the only two functions that read `redirect_to` —
  never run in production. Nothing consulted the destination at all, and the
  plugin's own setting decided where everyone landed. Pick a course, be told to
  sign in, sign in, land on the homepage. The placement test hit this first and
  invented a cookie for itself; the owner then reported the same thing on the
  checkout, because it was never a placement bug — every gated flow funnels
  through that one step. **Do not add a second mechanism. Do not try a hidden
  field:** the theme does not own that markup.
  **It is recorded three ways because one was not enough.** `?redirect_to=` on
  the theme's own links; the **referer** when a visitor arrives at the form with
  an empty query string, which is what happens whenever something other than the
  theme sent them — Digits' «Forced Login Page Lock», its option to redirect
  WooCommerce's account pages, or the plain «ثبت نام» button in the header; and
  **user meta**, written on `wp_login` and `user_register`, because a cookie set
  before the form has to survive an AJAX sign-in, a plugin redirect and possibly
  a cached landing page, and Digits' own changelog carries «Cache not working
  due to cookie being set by server on first page load». The moment there is an
  account there is somewhere sturdier to put it. Do not remember every page a
  signed-out visitor views instead: that puts a `Set-Cookie` on every anonymous
  request and stops the site being page-cached at all.
  **READING THE ADDRESS MUST NEVER SPEND IT, and getting that wrong is what
  made the bug survive three rounds of fixes.** `zandi_auth_redirect_target()`
  is a pure reader. It briefly cleared the address as a side effect — reasonable
  on the face of it, since honouring a destination is the moment it stops being
  owed — but reading is not honouring, and three callers read without
  redirecting anywhere: both auth partials, to fill a hidden field, and the two
  `login_redirect` filters, whose answer a plugin may discard. The partials run
  **while the login page is being drawn**, on the very request that recorded the
  address a moment earlier at `template_redirect`. So the page wiped its own
  return address every time it was displayed. Only code that actually calls
  `wp_safe_redirect()` may call `zandi_forget_intent()`, and it does so on the
  line above the redirect. `test-redirects.php` reads the address three times
  and then completes the journey, so this cannot come back.
  **Digits has its own redirect setting and it wins the first hop.** «Dynamic
  Login and Signup Redirection», added in Digits 8.0, with separate destinations
  for signing in and signing up. If it points at a page, that is where the
  plugin sends everyone and the theme only gets to correct it on arrival. Leave
  it unset.
  **Four more holes, closed 27 September 2026, when the owner reported the
  homepage landing again — every check in `test-redirects.php` had been green
  the whole time.** (1) **The auth pages were served from LiteSpeed's cache.**
  `nocache_headers()` was their only protection, and LiteSpeed Cache never reads
  it: it caches every guest GET unless its own flag or `DONOTCACHEPAGE` says
  otherwise (read in its source, `src/control.cls.php`; its built-in do-not-cache
  list holds two `/wp-json/` routes and nothing else). A cached `/login/` runs no
  PHP and is stored without its `Set-Cookie`, so the capture recorded nothing for
  anyone but the first visitor of each URL. **Anything personal gets
  `zandi_do_not_cache()`, never bare `nocache_headers()`.** (2) **The theme sent
  people to the homepage itself.** The referer capture recorded any referer that
  was not an auth page — so pressing «ثبت نام» on the homepage recorded the
  homepage, and after signing up the theme redirected them there.
  `zandi_is_destination()` is now the one test every candidate passes; the bare
  homepage (tracking tags aside), wp-admin, wp-login.php and Digits' own `?login=`
  page all fail it. (3) **A student with nowhere in particular to be stayed
  wherever Digits put them.** Every student sign-in now leaves a *landing* on the
  account — `zandi_intent_at` beside `zandi_intent` — worked out inside the
  sign-in request by `zandi_login_destination()`, whose first sources are
  `redirect_to` on the request and on its **referer**: for Digits' AJAX call that
  is the auth page itself, query string and all, so it survives a cached login
  page no cookie was ever set from. The first page view afterwards goes to the
  destination, or — if Digits dropped them on the homepage — to `/panel/`. It is
  written on `wp_login`, `user_register` and `set_logged_in_cookie` (Digits' docs
  do not say whether it fires `wp_login`; core's cookie hook it cannot avoid),
  never for staff, and is good for `zandi_landing_window()` — five minutes — then
  ignored and cleared, so it cannot fire on a visit days later. (4) **The
  cross-links between `/login/` and `/register/` dropped the destination.** They
  carry it now, through `zandi_auth_destination()`, which never invents one.
  **After deploying any of this, purge LiteSpeed** (LiteSpeed Cache ← جعبه ابزار
  ← «پاکسازی همه»): a copy cached before the change keeps being served for up to
  its TTL, which defaults to a week. Since 1.5.3 the theme does this itself, once
  per `ZANDI_VERSION`, through `zandi_maybe_purge_page_cache()` — **so bump the
  version whenever you change markup every page carries.**
  **(5) The landing page itself was a cached copy, 1 October 2026.** The owner
  signed up from `/free-podcast/` and her screenshot was the homepage with the
  SIGNED-OUT header («ثبت نام», not «پنل من») — no PHP had run, so nothing
  server-side could redirect. LiteSpeed only stops serving guest copies to a
  student once its `_lscache_vary` cookie is set, and it sets that from a
  `set_logged_in_cookie` callback registered on `init` priority 5, refusing over
  AJAX/REST unless told — Digits evidently signs in where that does not happen.
  Two answers, each sufficient alone: `zandi_litespeed_sign_in()` tells LiteSpeed
  through its API that the request is a sign-in; and `zandi_mark_landing()` sets
  a five-minute, JS-readable `zandi_landing=1` cookie that `zandi_landing_script()`
  — inline in `header.php`, so in every cached copy too, with `data-no-optimize`
  / `data-no-defer` / `data-no-delay` — turns into a hop through
  `admin-post.php?action=zandi_landing` (never page-cached), which sends the
  student to their destination with `?zandi_t=<time>` so that copy is fresh; the
  script then strips the parameter from the address bar, and never acts on a URL
  that carries it, which is what makes a loop impossible. Verified in real
  Chromium against a local HTTPS server, not only in the stub. **The cookie holds
  only «1»; the destination never leaves the server.**
  **(6) Digits made the account and left nobody signed in, 1 October 2026
  (1.5.4).** Her next screenshot, after (5) shipped, was `/login/` («خوش
  برگشتی») with the signed-out header: the hop had run, found no session, and
  1.5.3 answered that with the sign-in form — from her side, a sign-up answered
  with a sign-in form. Replayed in Chromium against 1.5.3 it reproduces exactly.
  Why Digits leaves no session cannot be read (closed code) and does not need to
  be. `zandi_persist_intent_on_register()` now gives the browser that created the
  account a **sign-up pass** — the `zandi_signup` cookie,
  `{user}.{expires}.{HMAC}` under `wp_salt( 'auth' )` over a random key kept in
  `zandi_signup_key` user meta — and the next PHP page
  (`zandi_redeem_signup_on_request()`, `template_redirect` priority 1) or the hop
  signs that one account in with `wp_set_auth_cookie()`. Single use (the key is
  deleted before anything else happens), five minutes, httponly, never for
  staff, for an account added in wp-admin, or at checkout; a pass that can never
  work is dropped on sight. A signed-out hop with no pass returns the visitor to
  the page they were on — **never `/login/`**. The landing script also runs on
  `pageshow` with `persisted`: with its redirect fields blank, Digits ends a
  sign-up with `history.back()`, and a page restored from the back/forward cache
  runs neither PHP nor its inline scripts. Six journeys — Digits leaving a
  session or not; landing on a cached homepage, on a cached or uncached
  `/free-podcast/`, on `/login/`, or on a back/forward restore — all end on
  `/free-podcast/` signed in, in real Chromium. Use `channel: 'chromium'` for
  that: Playwright's default headless shell cannot use the back/forward cache.
  **Do not simplify the pass away** — without it every one of those journeys
  ends signed out.
  **(7) She had started on http, 1 October 2026 (1.5.5).** With 1.5.4 live she
  landed back on `/free-podcast/` — progress — still signed out, and her
  screenshot showed the browser's «not secure» triangle. The site's address is
  https and the server also answers http. She opened the http page; the button's
  link (built from the https address) took her to an https `/register/`; the
  sign-up left Secure cookies; Digits' `history.back()` returned her to the http
  page; and a browser hides every Secure cookie from an http page — the landing
  cookie, the pass, and core's own session. The Chromium replay, now serving both
  schemes, reproduces it exactly against 1.5.4, and shows that **even when Digits
  does sign the student in, an http page shows them signed out.** Four changes:
  (a) `zandi_landing_script()` moves any http page of an https site onto https
  first, inside `go()`, so a page restored by `history.back()` is moved too.
  `location.protocol` is the browser's own answer, so it cannot loop the way a
  PHP redirect behind a TLS-terminating proxy can. (b) The theme's cookies follow
  core's Secure rule, `zandi_cookie_secure()` (https request AND https address),
  not bare `is_ssl()`. (c) `zandi_landing_url()` is a path, so the hop keeps the
  scheme of the page it starts from. (d) `zandi_site_scheme()` keeps every
  landing and resume redirect on https, because a destination recorded off an
  http referer is itself http. `docs/performance.md` §2.11 asks for the server to
  redirect http first; the theme's version then never fires.
  **The owner confirmed 1.5.5 on the live site the same day.** The Chromium
  replay then covered eight journeys: the course checkout for a new and for an
  existing student, Digits ending each of two ways; a new account that Digits
  does sign in; the panel, reached by `history.back()` and by a reload; and
  `/free-podcast/`. Every one starts on http, and every one ends on the right
  https page, signed in. Against 1.5.4, the four journeys that returned to a
  page opened over http all ended signed out.
  **The sign-in log, `inc/auth-trace.php`, is TEMPORARY.** It was added because
  four rounds were diagnosed from screenshots. auth.php fires `zandi_auth_trace`
  at four steps: the sign-up, core setting a sign-in cookie, a page receiving a
  pass, and the hop. The file records each with its scheme, its path, the names
  (never the values) of the cookies the browser sent, and why a pass was refused.
  It keeps the last 40 in an option that is not autoloaded. Administrators read
  it at `wp-admin/admin-post.php?action=zandi_auth_trace`. Ask for a screenshot
  of it before guessing again. The fix was confirmed on 1 October 2026, the day
  the `/free-podcast/` launch began. The log stays through the launch so that a
  follower's failed sign-in can be read off it instead of guessed. Once the
  owner says the launch is over, delete the file and its `require` in
  `functions.php`. auth.php needs nothing else removed.
- **`add_query_arg()` DOES NOT URLENCODE.** `build_query()` calls
  `_http_build_query()` with `$urlencode = false`. A comment in `zandi_login_url()`
  claimed the opposite for a long time, and the cost was that any destination
  carrying its own query string ended at the first `&` — the placement report's
  token was silently dropped, and everything after the `&` became a parameter of
  the *login* page. Encode the value yourself with `rawurlencode()`.
  `tests/wp-stub.php` reproduces core's behaviour exactly so the bug cannot come
  back invisibly.
- **`/panel/` is an account route and also a legitimate destination.**
  `zandi_auth_form_routes()` — login, register, logout — is what may never be
  returned to; `zandi_account_routes()` includes the panel and is the wrong list
  to check. Using the wrong one stranded the very journey the guard protects: ask
  for `/panel/` signed out, get sent to sign in, end up wherever the plugin
  dropped you. Caught by `test-redirects.php`, which is why the two lists exist.
- **Nothing may redirect a student who is already on `/placement/`.**
  `zandi_resume_intent()` runs on `template_redirect` for every page of the site.
  Everywhere else that is the point of it. On the placement route it is always
  wrong, because the student has just chosen a state — and the state they choose
  most often is «دوباره آزمون بده» in the panel, which asks for `?start=1` and
  would land on a months-old report instead of a fresh test. From the student's
  side that is a button that does nothing. The exemption is in
  `zandi_may_resume_intent()`, which spends the address rather than keeping it;
  `test-placement.php` holds it in place.
- **A course can be public and not for sale, and «not for sale» shuts every
  door, not just the button.** `'coming_soon' => true` in `zandi_courses_data()`
  makes `zandi_course_on_sale()` false, and four things ask it:
  `zandi_course_enrol_state()` (every control on the page becomes a «ثبت‌نام
  به‌زودی» status — a `<p>`, never a form or a contact link),
  `zandi_woo_handle_enrol()` and the no-WooCommerce `zandi_handle_enrol()`
  (a hand-built POST bounces with `enrol=soon`), and
  `zandi_woo_block_unreleased()` on `woocommerce_is_purchasable` (a product
  linked early cannot be bought from its own product page or /shop/ either).
  The owner's instruction for مکالمه A1 on 24 September 2026 was «do not let
  them get it», and a hidden button with a checkout behind it is not that. The
  lists that *sell* — the homepage cards, the footer, the panel's «قدم بعدی» —
  leave such a course out; `/courses/` and the other-courses row show it as
  «به‌زودی» with a link, because the page is there to be read. No price prints
  anywhere while the flag is set: «۰ تومان» reads as free.
  **To launch it:** delete the `coming_soon` line (a conversation level passes
  `'coming_soon' => false`, since the template defaults to true) and link a
  product in wp-admin. `tests/test-conversation.php` holds every door shut.
  **مکالمه A1 and A2 launched this way on 23 October 2026; B1 is still
  «به‌زودی».** Their prices are the owner's of 29 October 2026 — مکالمه A1
  ۳٬۹۹۷٬۰۰۰، A2 ۴٬۹۹۷٬۰۰۰، B1 ۵٬۹۹۷٬۰۰۰ تومان — held in `inc/courses.php` the way
  the main courses hold theirs: the figure the page shows until a product is
  linked, after which the product's price wins through
  `zandi_woo_live_prices()`. (For the six days before, no price was written and
  the pages showed none.) A course priced 0 still prints nothing: the hero, the
  closing button and the other-courses row all ask `zandi_course_has_price()`
  first rather than print «۰ تومان» — and the euro line is asked separately,
  because no euro price has been given for these. With no product the control is
  the ordinary «unavailable» one, «ثبت‌نام با هماهنگی» to `/contact/`. Once on
  sale a course also joins the homepage cards, the footer and the panel's «قدم
  بعدی» by itself — all three ask `zandi_course_on_sale()`. **Buying one grants
  no podcast days**: the thirty are the main courses' only (owner, 29 October
  2026), so `zandi_conversation_course()` sets `podcast_days => 0` and no bonus
  card is drawn under its buttons. `tests/test-conversation.php` holds both
  sides.
- **One product per course, and a WooCommerce «کپی» starts linked to none.**
  On 29 October 2026 the main A2 page showed ۴٬۹۹۷٬۰۰۰ تومان: the مکالمه A2
  product had been made by copying the A2 product, WooCommerce's «کپی» copies
  every custom field, so the copy carried `_zandi_course = a2` — and the newest
  product linked to a course is the one `zandi_course_product_claims()` puts
  first. That also hands the course's OWNERS to the copy, since
  `zandi_student_owns_course()` checks the mapped product: everyone who bought
  the original stops seeing it in `/panel/`. `zandi_woo_duplicate_unlinks()`
  keeps the link off a copy, and `zandi_woo_link_clash_notice()` puts a red
  wp-admin notice naming every product when two claim one course.
  `tests/test-conversation.php` replays it. Nothing purges LiteSpeed when a
  product is saved, so a corrected price needs «پاکسازی همه» to reach a cached
  course page.
- **Checkout and cart reach core as the SHORTCODE, never as rendered HTML.**
  WooCommerce makes both pages hold a block, and `zandi_woo_classic_content()`
  swaps it on `the_content` at priority 5, before `do_blocks()` at 9. It returns
  `[woocommerce_checkout]` / `[woocommerce_cart]` and core renders that at 11.
  Until 17 December 2026 it returned `do_shortcode()`'s output instead. Then
  `do_blocks()` found no blocks, left wpautop on, and wpautop (10) wrapped
  everything printed between WooCommerce's blocks in `<p>` and `<br>`: the
  order-attribution stamp, the nonce inputs, the place-order button, each
  payment method's label (split from its radio by a blank line in the
  template), and whatever Digits and the other plugins print on the checkout
  hooks. On the owner's phone that was wide empty bands between the billing
  card and the summary. Fixed the same day: the «توضیحات تکمیلی» heading over
  an empty card (`zandi_woo_no_order_notes()`; WooCommerce up to 11.1 asks
  that filter, not whether a field is left), «ایمیل (اختیاری) (اختیاری)» (the
  label is «ایمیل»; WooCommerce adds the rest), and the summary table drawn as
  a spreadsheet in two-thirds of its card. `.entry__content`'s table borders
  reached it, and `display: block` on a table shrinks its rows to their
  contents. `tests/test-checkout.php`. **Digits' «+98» above the mobile field
  was left alone**: its markup is not in this repo, and the theme sets no
  layout on a plugin's elements without seeing them.
- **Discount codes are WooCommerce's coupons; the theme adds three things and
  re-implements none** (owner, 17 December 2026: a field to type a code, an
  FAQ question, and «full access» in wp-admin). `inc/coupons.php`.
  - **The switch is WooCommerce's** — ووکامرس ← پیکربندی ← همگانی. The theme's
    `woocommerce_coupons_enabled` filter forced it off until that day; it now
    passes WooCommerce's value through, and `zandi_woo_coupons` can still
    override it.
  - **The field is a native `<details>` in the order summary**, between the
    totals table and the payment block — the two parts WooCommerce replaces
    when it recalculates, so the field survives a recalculation. WooCommerce's
    own prompt stays removed: its form ships `display:none` and needs a script
    to open. Forms do not nest, so the input and button carry `form=` pointing
    at an empty `<form>` printed before the checkout form. That form posts the
    two names WooCommerce's own handler reads (`apply_coupon`, `coupon_code`),
    so every limit on the coupon is enforced by WooCommerce. Do not give the
    input `.input-text` or put it in a `.form-row`: checkout.js validates those
    as billing fields. `zandi_coupon_after_apply()` turns the post into a
    redirect, and moves a refusal from the top of the page into the field.
  - **Two limits WooCommerce does not have**, checked inside its own
    `woocommerce_coupon_is_valid` (so again when the order is placed): a start
    date, `_zandi_coupon_starts`, typed in Jalali or Gregorian; and «فقط برای
    این شماره‌ها», `_zandi_coupon_phones`, because WooCommerce ties a code to
    an EMAIL and students here have none. In wp-admin the ORDER's customer is
    checked, not the administrator applying the code. The Jalali conversion is
    arithmetic, not ext-intl; `tests/test-coupons.php` checks it against ICU
    for every day of 1395–1415.
  - **«به‌جز محصولات فروش ویژه» skips any course with a sale price set.** If
    the owner ever shows the price rise through a WooCommerce sale instead of
    the catalogue figures, A1, A2 and B1 become sale items and such a code
    applies to none of them. Saving such a coupon names the courses it skips.
  - **The FAQ question** («کد تخفیف دارم؛ کجا واردش کنم؟») is on the homepage
    and `/contact/` list, every main course page and the conversation pages,
    after the instalments question, and only while codes are on. It is built
    from the field's own labels, so the two cannot drift.
- **«قیمت جدید به‌زودی» comes from the catalogue, and the product can override
  it.** Each main course carries the owner's coming price as `price_next_toman`
  in `inc/courses.php` (A1 ۱۳٬۹۹۰٬۰۰۰، A2 ۱۵٬۹۹۰٬۰۰۰، B1 ۱۷٬۹۹۰٬۰۰۰).
  `zandi_course_next_price()` shows it only while it is HIGHER than today's
  price, and today's is the linked product's live price. **So the price rise is
  one edit per product: set its price to the new figure.** The cross then
  disappears by itself, and the page and the checkout charge the new price.
  A WooCommerce sale on the product still works: «قیمت عادی» above a running
  «قیمت فروش ویژه» replaces the catalogue's figure
  (`zandi_course_price_next()`). **Until 18 December 2026 the sale was the ONLY
  source**, so nothing showed until six fields were filled in wp-admin. The
  owner's next screenshot of the A1 page had no line, and she asked why the
  prices had not changed. `zandi_woo_live_prices()` must never write 0 over the
  catalogue's figure; that is what hid it. The label says the crossed number is the COMING price:
  never write it as a «was» price, because nobody has ever paid it. **No date
  and no countdown** (owner, 17 December 2026). The cross is a diagonal
  gradient (`--cross` in `style.css`) on a span, not `<del>`: a straight
  strike runs through the middle of Persian digits, where ۰ is a dot, and the
  number became a bar — the owner circled it «more readable». Today's price is
  Peyda Black (900), added to `zandi_peyda_weights()` for this.
  WooCommerce's «حراج!» badge was already off (`zandi_woo_no_sale_flash()`).
  `tests/test-prices.php` holds it, including that the copy carries no digit
  or month name.
- **Conversation courses are the same template with different parts.**
  `zandi_course_sections( $course )` decides what sits between the intro video
  and the support callout; a conversation course has no syllabus and carries
  `compare` (the owner's «فرق دوره‌های اصلی و دوره‌های مکالمه») and `how`
  instead. Per-course copy overrides the shared getters through optional keys —
  `info_rows`, `trust_items`, `jump_links`, `deliverables` (+
  `deliverables_columns`), `shima_body`, `faq` (the WHOLE list: the shared one
  says «۶ ماه» and «ادمین‌ها تصحیح می‌کنن», neither true here), `intro_lead`,
  `sample_lead`, `support_body` — and a course without them renders exactly as
  before. The comparison's two columns are `zandi_course_families()`, shared by
  every conversation page; the two steps under it are the course's own
  `compare_path`. **It is two lists, deliberately not a ✓/✗ table**: every ✗
  in the main-courses column would claim they lack something the owner never
  said they lack.
- **All three conversation courses are built by `zandi_conversation_course()`.**
  The owner said on 24 September 2026 that A2 and B1 are «basically the same,
  just the details are different», so her مکالمه A1 page is the template: the
  text true of the whole family lives in that function once, and each entry in
  `zandi_courses_data()` carries only its level's details (`video_min` /
  `video_max`, `subtitle`, `about_intro`, `outcomes`, `compare_path`,
  `who_for_first`, `who_not_for`, `closing_body`, `faq_level`, and optionally
  `how_topics` — the «ویدیوهای موضوع‌محور» card's body when a level's topics are
  not A1's examples — and `how_formats`, a sentence after the «how» lead; A2
  carries both, from the owner's text of 21 October 2026). Anything else an
  entry passes overrides the template outright. A1's output was checked
  byte-for-byte against the inline version it replaced.
  **A2 and B1 say the main course need not come first** — the owner's words:
  take both side by side. So they set `compare_path_mode => 'together'`: the
  steps under the comparison are the two courses joined by a «+», each marked
  by its family's icon, and the gutter between the columns is a «+» labelled
  «با هم» instead of A1's arrow and «یه قدم جلوتر», which would say «then».
- **The conversation courses have no support and no end-of-course interview**
  (owner, 17 October 2026: «دوره‌های مکالمه مصاحبه و پشتیبانی ندارن»). Both had
  come over from the main courses' page in six places, and all six are gone
  from the template: the two info-card rows, «پشتیبانی ۲۴/۷» in the trust bar,
  two of the four deliverables cards, the interview question in the FAQ, and
  the whole «تا آخر مسیر تنهات نمی‌ذارم» callout — `'has_support' => false`
  makes `template-parts/course/support.php` draw nothing, and the enrol control
  is still in the hero and the closing block. `tests/test-conversation.php`
  renders every part of all three pages except the reviews and fails on
  «پشتیبانی ۲۴», «مصاحبه», «گوگل میت» or the callout's heading. The reviews are
  left alone: they are the students' verbatim words about the main courses and
  shared site-wide, as the reviews rule above says.
- **A detail the owner has not given yet is LEFT OUT, never borrowed and never
  shown as X.** مکالمه A2 and B1 were `draft`s carrying her «X» placeholders
  («put a letter, we will add them later») from 24 September until 17 October
  2026, when she asked for them on the site like A1 before every detail was in.
  So the template now treats a missing value as nothing to say: no
  `video_min`/`video_max` drops the length row, the minutes in «آموزش‌ها» and
  the «ویدیوها چقدرن؟» question; an empty `outcomes` draws no «در پایان این دوره
  می‌تونی» box. A2's details arrived on 21 October 2026; what is still missing
  (B1's lengths and outcomes, A2's third «مناسب نیست برای» line) is listed in
  the comment above `'conversation-a2'` in `inc/courses.php`. When she sends it,
  add the keys and each part comes back by itself. A1's «۵ تا ۲۵» must never be copied in to
  fill the gap. The `draft` mechanism itself is kept for the next page that
  needs reviewing in place: `'draft' => true` makes `zandi_course_is_draft()`
  true, the page answers at its own address, prints `noindex, follow` whatever
  SEO plugin is installed, is never on sale, and is left out of /courses/, the
  other-courses row and the sitemap. `tests/test-conversation.php` walks every
  string of every non-draft course and fails on a standalone X, and proves the
  draft mechanism through its filter.
- **The panel's course card answers three questions, and the copy for all of
  them is in `zandi_panel_copy()`.** What the key is (`licence_label`), what to
  do with it (`licence_steps` — three lines, always visible, deliberately vague
  about the player's own interface because naming a control in someone else's
  app is a fact this repo cannot check), and what to buy next
  (`zandi_panel_next_course()`, which walks the catalogue order and returns the
  first course the student does not own). The next-step card links to the course
  **page**, never to a checkout: whether the thing can be bought today is the
  course page's question, and it already answers it through
  `zandi_enrol_control()`.
- **Buying a course grants podcast days, and it is granted from the ORDERS, not
  written into user meta.** The bundle (12 September 2026): each MAIN course
  carries `podcast_days => 30` in `inc/courses.php` (the conversation courses
  carry 0 — see the rule above), read through
  `zandi_course_podcast_days( $slug )`, and `zandi_podcast_item_days()` turns an
  order line into days whether that line is a plan or a course.
  `zandi_podcast_compute_expiry()` was not otherwise changed, and that is the
  whole design: the gift goes through the same stacking rule as a purchase, so a
  refund takes it back on its own, buying a course while a plan is running adds
  to the end instead of burning the remainder, and there is no second record to
  drift out of step with the first. **Never grant it by writing to
  `zandi_podcast_manual_until`** — that meta is a floor for the members who were
  in the group before the site sold anything, it can only extend and never
  expire, and a gift recorded there would outlive the refund of the course that
  bought it.
  **The days live in the catalogue, not on the product**, which is the opposite
  of where a plan keeps its days. A plan *is* its number of days, so reading
  that off a title or a SKU would let a marketing edit change what somebody's
  money buys. A course is a page in `inc/courses.php` with a price and a cover,
  and the gift attached to it is a decision about the offer — so it belongs
  beside the price. `zandi_course_podcast_days` is the filter for a promotion or
  for withdrawing the offer; there is nothing to configure in wp-admin, which is
  deliberate.
  **Quantity multiplies a plan and never the gift.** Two six-month plans in one
  order is a year somebody paid for; two copies of one course is still one gift.
  The shop pins a course to quantity one today, so this cannot arise — it is
  what stops the gift doubling the day that is relaxed. `test-podcast.php` pins
  all of it.
  **The bot needs no change and never did.** It holds `user_id → expires` and
  the site pushes; a course purchase moves the same number a plan purchase
  moves. Nothing in `tools/zandi-bot/` knows the bundle exists.
- **`/free-podcast/` gives days of podcast to a signup FROM THAT PAGE and from
  nowhere else** (owner, 27 September 2026). Digits owns the signup form, so no
  hidden field can say where it was; instead `zandi_free_podcast_signup_qualifies()`
  asks, inside Digits' own signup request on `user_register`, the question the
  return-address code already answers: does `zandi_login_destination()` resolve
  to `/free-podcast/`? That function prefers the live journey (`redirect_to` on
  the request, then on the referer) over the 30-minute cookie, so somebody who
  looked at the gift and then signed up from a course page is going to the
  course. It ALSO requires the form to have been on an auth page, on the gift
  page, or behind a referer that is missing or stripped to the bare origin —
  without that, a stale gift cookie would reach an account made at checkout or
  in a Digits popup elsewhere. Staff, accounts the owner adds in wp-admin
  (`is_user_logged_in()`), WooCommerce checkout and an existing account signing
  in (`wp_login`, never `user_register`) get nothing. `tests/test-free-podcast.php`
  walks every entry into `/register/` the site has — keep it green.
  **The record is two meta rows, written once:** `zandi_podcast_gift_at` and
  `zandi_podcast_gift_days`, through `zandi_podcast_record_gift()`. The days are
  stored, not re-read from the offer, so changing `zandi_free_podcast_days` never
  rewrites a gift already given. `zandi_podcast_compute_expiry()` sorts the gift
  in among the paid orders and runs the same stacking rule, so a plan bought on
  day 3 starts after the gift ends. **Never `zandi_podcast_manual_until` for
  this** — it is a floor, `max()` not a sum, and would swallow the gift's
  remainder the moment the student paid.
  **The owner's switch** is تنظیمات ← همگانی ← «هدیه‌ی پادکست رایگان», through
  core's Settings API. On until first unticked. Closed means no new gifts and a
  302 to `/podcast/`; gifts already given run out on their own.
  **The page never mentions a phone number** — the owner's instruction; told up
  front it reads as the price. Its illustration (cover, ticket, bubbles) is
  `display: none` under 640px, also her call: it crowded a phone.
- **VIP is one WooCommerce product that unlocks five courses on ONE SpotPlayer
  licence** (owner, 17 December 2026): A1, A2, B1, مکالمه A1 and مکالمه A2, plus
  180 days of podcast and five private one-hour online sessions with Shima.
  `inc/vip.php` holds all of it. The product is linked by choosing «VIP» in the
  same «دوره‌ی مرتبط» dropdown the courses use (`_zandi_course = vip`), and from
  then on `zandi_student_owns_course()` answers yes for all five, so the panel,
  the enrol controls and the students screen need no VIP branch of their own.
  - **One licence is one product carrying every course ID.** SpotPlayer's API
    takes `course` as a list, so the VIP product's SpotPlayer course-ID field
    holds the five IDs comma-separated and `zandi_spotplayer_shape_payload()`
    sends them as an array. The product editor prints the exact line to paste,
    and a red wp-admin notice names any ID that is missing or extra. A student
    who owned A1 before buying VIP keeps A1's own key on the A1 card
    (`licence_from`); every other card shows the VIP key.
  - **Never set «روز دسترسی پادکست» on the VIP product.** The 180 days come from
    `zandi_vip_offer()`. A VIP product carrying `_zandi_podcast_days = 180` would
    also be found by `zandi_podcast_product_for_days()` as the six-month plan
    and take over its buy button (that function skips VIP products, and the
    notice flags the field anyway).
  - **The sessions are part of what VIP buys. No copy calls them «رایگان»**
    (owner, the same day: «not free, I mean it has 5 sessions»). Nothing on the
    site books them. The receipt says they are owed and sends the student to
    `/contact/` to arrange the times. That is a placeholder until the owner says
    how she wants them booked. `tests/test-vip.php` fails on «رایگان» anywhere
    in `zandi_vip_copy()`.
  - **The Toman price is the product's, never the code's**, because it is what
    checkout charges. Since 19 December 2026 it is ۱۰۰ میلیون تومان (it was
    «99,900T», read as ۹۹٬۹۰۰٬۰۰۰), set on the product in wp-admin. **The pages
    print it «۱۰۰ میلیون تومان», never «۱۰۰,۰۰۰,۰۰۰» and never «۱۰۰م»** — the
    owner's instruction; «۱۰۰م» was her first wording, changed the same day,
    and also reads as «صدم». It goes through `zandi_price_toman_short()`, which
    keeps a fraction («۹۹٫۹ میلیون») rather than round it. The VIP only; course prices are still
    written in full. **The euro price, €1000, is in `zandi_vip_offer()`**
    (`price_euro`), because WooCommerce sells in تومان and has nowhere to hold
    it, which is also why each course's euro is in `inc/courses.php`; it
    prints «یا ۱۰۰۰ €» under both Toman prices on `/vip/`. The VIP is above
    the five courses plus six months of podcast bought separately (۴۱٬۸۹۴٬۰۰۰
    in December 2026), so no page may print «اگه جداگونه بخری» next to it:
    `zandi_vip_separate_total()` exists for the day it is lower, and must be
    compared against the price before it is shown.
  - **مکالمه B1 is not in it** while it is «به‌زودی». When it launches, adding it
    is one slug in `zandi_vip_offer()` plus its ID on the VIP product, which the
    editor will then ask for.
  - **The pages are the owner's picks of 17 December 2026**, from four
    directions shown on a design canvas outside the repo. Every one of them
    shows only while the VIP is on sale (`zandi_vip_offer_visible()`): with no
    product linked the site looks exactly as it did before.
    - **Course pages:** a navy tile with a gold «VIP» stub, `zandi_vip_tile()`,
      under the FIRST enrol button only (the hero card). It links to `/vip/`
      and is the reason the podcast bonus card is no longer under that button
      — see the perk rule below. Not on a conversation course's or a VIP
      student's page.
    - **`/courses/`:** the ivory «VIP PASS» ticket, `zandi_vip_pass()`, above
      the course grid.
    - **`/vip/`:** short, on purpose — the owner: «it shouldn't be like the
      courses, too long». Four numbers, the price and the button at the top;
      then three explainers, the five courses in two quiet groups with a
      «جزئیات دوره» link each (never a second buy button), the price card, four
      steps, four questions. The FAQ answer that the main courses keep their
      24-hour support and interview for a VIP student was flagged to her and
      approved. **`noindex` and out of the sitemap until the product is on
      sale** (`zandi_vip_noindex()`), and `zandi_vip_back_url` now points here.
    - **`/panel/`, option «B»**: quiet, white with gold hairlines — a «عضو VIP»
      badge, the VIP key printed ONCE in its own card (`vip-key.php`), the five
      courses as small tiles without a key each, and a «جلسه‌های خصوصی» card
      (`vip-sessions.php`) that also gets a tab. `zandi_vip_licence()` reads the
      SpotPlayer plugin's own record first, order meta second — the panel's
      course cards learned the same lesson.
    - **Never separate VIP figures with «·».** Beside a Persian digit a middle
      dot reads as a zero: «۵ جلسه · ۶ ماه» rendered as «۶۰ ماه» in the first
      screenshot. The panel's summary is a list with hairlines; prose uses «،».
  - **Unverified:** the SpotPlayer plugin is not in this repo, so whether its
    course-ID field keeps a comma-separated list as typed is untested. Buy VIP
    once on the live site, open the licence in SpotPlayer, and check that all
    five courses appear.
- **«اتصال به تلگرام» goes through the site, not straight to the bot.**
  `zandi_podcast_connect_link()` points at `admin-post.php`; the handler pushes to
  the bot **blocking**, mints a fresh token and redirects to t.me. Two holes it
  closes: the deep link's token lives 30 minutes, so a panel left open held a
  dead button; and every other push is fire-and-forget from Iran to Germany with
  **no nightly re-sync** — `inc/podcast.php` promised one in a comment and none
  was ever written. A lost push left somebody the site calls active outside the
  group. It is a click, not a page view, so no page pays for it. Panel and gift
  page both use it.
- **The bonus card under the enrol button took three goes, and both failures
  were in the same direction.** `zandi_podcast_perk()` prints it from inside
  `zandi_enrol_control()`, so every control on a course page carries it and
  none can drift — **except the hero's, since 17 December 2026**: the owner
  moved it off the first button to make room for the VIP tile, and kept it
  under the lower ones. The hero passes `'perk' => false`; nothing else may.
  A filled lavender pill with a 🎁 read as a discount coupon and was rejected
  the day it shipped. A hairline row with one muted sentence in it read as
  another course detail and was skipped entirely — «too much like secondary
  information», 12 September 2026. **The mistake both times was treating this as
  one thing to be turned up or down. It is four things at four sizes**: an
  eyebrow («هدیه ثبت‌نام»), the value («۳۰ روز رایگان»), the detail («اشتراک
  پادکست») and the link. A sentence gives them all one size and buries the
  number inside it. Do not fold them back into a sentence — the hierarchy is in
  the markup, not in the stylesheet, and `test-podcast.php` pins the four
  elements for that reason.
  **The champagne ground is a bounded exception to «one palette».** The course
  pages once had a cream-and-red world of their own, removed in July 2026
  because opening a course felt like leaving for a different website — so warmth
  here needs a reason, and the reason is that navy on navy-tinted white cannot
  say «bonus» at any size. It is bounded by giving the champagne **nothing but
  the ground**: the value, the detail and the link are all the site's navy, and
  the gold appears twice, both small — the badge and the eyebrow — which is
  exactly how red is allowed to appear. Do not spread it to the value, to
  another component, or to a second card.
  **It must stay under the CTA in weight.** The button is 0.975rem/700 filled
  navy on a pill; the card's largest type is 1.3rem/700 on a pale ground with a
  hairline and no shadow. A fill, a shadow or a bigger radius here starts
  competing with the thing the page exists to get pressed.
  **Every colour is a `--perk-*` custom property**, which is what makes the dark
  variant the same component rather than a second one: on the navy support
  callout it redefines six values — a lighter navy ground, a warm gold accent,
  white ink — and inherits the layout, the type scale and the badge. The swap
  sits in `courses.css` beside the identical inversion the primary button
  already needs there.
  **Only «Bonjour Monjour» is a link, and the card must never become one.** A
  bonus under a buy button that swallows the click is a way off the checkout at
  the moment somebody had decided to take it. **This was the first public link
  to `/podcast/`**, while the page was still `noindex` for the owner's review.
  **Since 29 October 2026 «پادکست» is a tab in the main menu**, after
  «دوره‌ها» (and since 9 December before «صرف فعل»), and `zandi_podcast_noindex()` returns false: the
  owner asked for the tab, and the theme's own note paired the two as the launch
  — a page in the main menu that tells search engines to stay away contradicts
  itself. The sitemap lists `/podcast/` only while it is indexable. The tab is
  in `zandi_navigation()`, which renders only while no WordPress menu is
  assigned to the «منوی اصلی» location; a menu built in نمایش ← فهرست‌ها replaces
  it, and would need the tab added there.
- **Three things about that card are bidi and layout traps, and each one shipped
  broken first.**
  **The isolate goes on the NAME span, not on the anchor.** Both isolate the
  Latin name, but the arrow after it is placed by whichever context it lands in:
  inside an LTR isolate it sits at that run's right edge, which in a
  right-to-left line is the edge nearest the Persian *before* it — it rendered
  as «اشتراک پادکست ↗ Bonjour Monjour», the arrow apparently belonging to the
  Persian word. Isolating the name alone leaves the arrow in the paragraph's own
  RTL context, where following the name means sitting to its left.
  **`style.css` sets `svg { display: block }`**, so an icon inside an inline
  anchor is put on a line of its own and `white-space: nowrap` cannot stop it —
  the break is not a text break. Any inline icon needs `display: inline-block`.
  **A centred component must be named in `style.css`'s restore list.** The
  global `text-align: start !important` that fights the justification plugin
  flattens anything not listed, and the list's own comment says so in capitals.
  The card shipped with a centred eyebrow over three flush-right paragraphs
  because `.c-perk` was not in it — and the eyebrow looked centred only because
  it is a flex row, and `justify-content` is not `text-align`. There is a test.
- **The panel's version is the same card turned down, and that is the
  instruction.** On a course page it sells to somebody who has not paid, so it
  is four lines on champagne. In `/panel/` the student already owns it and the
  only live question is whether it is on and what to do next — so it is one line
  for what it is, one for the state, one link, nothing set large, and navy
  rather than warm, because `podcast.css` already records that one coloured card
  in that column reads as a rendering fault. What the two share is the badge:
  the same gift glyph in the same filled disc, so a student recognises the thing
  they were promised. Neither has an emoji on it.
- **The step numbers are `list-style-type: persian`.** `zandi_fa_digits()`
  cannot reach a counter the browser draws, so an ordered list is the one place
  Latin digits can leak into a Persian page. It styles the marker only, so the
  CEFR codes inside a step are untouched — which is the whole reason
  Vazirmatn's `ss01` is off.
- **`zandi_placement_history` is now shown, not just stored.** It always kept
  the last ten sittings and nothing ever rendered them. The panel draws them as
  a chain, oldest first, so a right-to-left page reads it from the right edge
  towards the left. It appears only from the second sitting on: a «مسیر» of one
  point is the chip above it repeated. The row owns its own `overflow-x`, so ten
  sittings on a 360px screen scroll inside the card rather than making the page
  scroll sideways.
- **The placement test is open to search engines and in the sitemap, and
  one link on the site reaches it — the homepage hero's «قبلا زبان فرانسه
  خوندم»** (owner, 17 December 2026; nothing linked to it before that). The
  sitemap was her call of 6 December 2026: «google should be able to find
  everything». `zandi_placement_noindex()` returns false, so the
  intro is indexable and `Zandi_Sitemap_Provider` lists it. A page of questions
  and every result and report stay `noindex` whatever that function says,
  because a result carries one person's score (`zandi_placement_head()`). A
  homepage hero button to it was built and taken off the same day, at her
  request; on 17 December she asked for the EXISTING second button to go
  there instead, which is a different thing — still two buttons. A menu item,
  and whether `zandi_placement_requires_login()` should
  close it to students, are still her call. It is open to everyone for now,
  and that one line is all that has to change when it flips.
- **The homepage hero has two buttons** (owner, 6 December 2026): «شروع زبان
  فرانسه (از صفر)», filled, to `/courses/a1/`, and «قبلا زبان فرانسه خوندم»,
  outlined, to the placement test's intro (`zandi_placement_url()`, since
  17 December 2026 — it went to `/courses/` before), so somebody who has
  studied before is told their level rather than left to guess it. They
  replaced «دوره‌ها رو ببین» and «روش تدریسم رو
  ببین». The markup and the layout are the old ones; only the words and the
  destinations changed. The same day she was shown a third button to the
  placement test, and «A2 - B1» under the second, laid out as two-line tiles,
  with the test tile in green. She chose that, then **took both back off**.
  Do not bring either back without her asking. `tests/test-hero.php` pins two
  buttons, her exact words with nothing after them, and their destinations.
- **The placement test is scored in PHP, never in the browser.** The answer key
  stays on the server, the result has to be storable against an account, and
  with scripts off the page is a working thirty-question form. Options are
  shuffled per render, so a radio carries its **position on screen** and the
  form carries a `wp_hash()`-signed position→option map. **That signature is
  load-bearing**: unsigned, a visitor could rewrite the map so every position
  pointed at option 0 — always the correct answer in the bank — and score thirty
  out of thirty. There is a test for exactly that attack.
- **`zandi_bidi()` does not isolate a trailing `+`.** Its chain has to end on a
  letter or digit so that a full stop closing a Persian sentence stays outside
  the isolated run — which means «A1+» comes out as «+A1» in a right-to-left
  page. `zandi_placement_level_label()` isolates a bare CEFR code whole and
  sends only the sentence («هنوز به A1 نرسیده») through `zandi_bidi()`. Anywhere
  else a level code with a `+` is printed, it needs the same treatment.
- **A whole French sentence needs `dir="ltr"` on its ELEMENT, not on a span
  inside it.** An isolated span fixes character order but leaves the block
  right-aligned, so the sentence hangs off the wrong edge. `zandi_placement_dir_attrs()`
  returns the attributes for the element and `zandi_placement_content()` escapes
  the text; a *mixed* run still goes through `zandi_bidi()`. This is the single
  most important technical point on that page.

---

## Design language — do not drift

Deep French Navy `#1B365D` is the brand and carries ~95% of the visual weight.
French Red `#C8102E` is an accent at small scale only — never a surface or a
button fill. Minimal, lots of white space, 16/20px radii, soft navy-tinted
shadows, subtle motion. The reference register is Apple / Stripe / Notion /
Linear — deliberately **not** a typical Iranian آموزشگاه site.

Typography is **Vazirmatn** (self-hosted variable woff2), fallback IRANSansX.

No Eiffel Tower, no flag graphics, no stock "smiling students with laptops".
French cues come from geometry (guilloché engraving) and language.

**The logo is the ز / Z ligature** from the owner's logo pack (v1, August 2026):
a Latin Z whose tail sweeps into the Persian «ز», with a red dot above. It
replaced an abstract Z on a rounded navy tile that predated a real logo.

- **Red is only ever the dot.** The pack's one hard rule, and the site's. The
  dot is the smallest thing the brand owns — the dot of ز, a French accent, a
  full stop — and it stops meaning anything the moment red spreads to a button
  or a banner.
- **The mark is inline SVG**, drawn by `zandi_logo()` in `inc/template-tags.php`
  and styled in `style.css`. Not an `<img>`: CSS has to reach `stroke` and
  `fill` so one mark serves the white header and the navy footer, and so the
  draw-on animation needs no second file. `.logo__mark` needs
  `overflow: visible` — the pack's viewBox is tight and clips the round caps
  without it.
- **The pack ships `#1D2E5C` / `#DC3327`; the site renders `#1B365D` /
  `#C8102E`.** Deliberate. The pairs are within a couple of percent, and a logo
  navy that is *almost* the header navy beside it reads as a mistake rather than
  as a second brand. One palette.
- Only three files from the pack are installed — `assets/favicon.{ico,svg}` and
  `assets/apple-touch-icon.png`, about 6.7 KB. The rest (app icons for
  Instagram and Telegram, print variants, 2048px PNGs) is 1.5 MB the site would
  never serve. The android-chrome PNGs are only read through a web app
  manifest, and there is none.
- `zandi_asset_uri()` versions the favicon URLs by mtime. Browsers cache
  favicons far harder than stylesheets and a stale one survives a hard refresh,
  so replacing the mark without changing the URL leaves the old icon in the tab
  for weeks.

Shima's own photograph is the one exception to "no photography" — it is hers,
not stock — and it appears **uncropped**, tower and all. The rule above is about
not leading with the landmark as decoration, the way every other language school
does; it is not a reason to recompose her photograph. **Do not crop images the
owner supplies.** She frames them; the layout adapts.

Course covers in `assets/images/course-{slug}.webp` are hers too, at 16:10 —
the ratio `.thumb` reserves — so they drop in whole. **The French covers
(«Débutant(e)», «Intermédiaire», «Avancé(e)», 26 September 2026) arrived at
16:9 and 1.57, not 16:10, and were extended, not cropped.** `.thumb img` is
`object-fit: cover`, so a 16:9 file would have lost 83px a side in CSS — and
A2's type starts 75px from the edge. Each was widened on its quietest edge
(measured, not guessed): A2 and B1 gained 52 rows top and bottom, A1 27 columns
on the left, each pad crossfading from the real edge colour at the seam to a
blurred version further out so a textured edge does not streak. Every pixel she
made is in the file. Do the same the next time a cover arrives at another ratio,
and keep all three sizes (800, 600, 400) at 800×500's ratio — the `<img>`
declares `width="800" height="500"`. `zandi_course_cover()` is mtime-versioned
since that swap; it was the one image URL on the site that was not.
**The conversation covers (29 October 2026) are the owner's choice of three
versions** (`course-conversation-{a1,a2,b1}.webp`, at 800/600/400): her own
main-cover scenes — Eiffel Tower, the Paris street, Mont-Saint-Michel — graded to
a deep burgundy, «Conversation» with the flag where the main covers carry the
French level name. Dark red is her instruction for these images; it does not
loosen «red is only ever the dot» for the site's own chrome. The scenes' old
lettering sits under a solid panel, so the lettering never ghosts through.

**The course cards share their rows through `subgrid`** (`style.css`, after
`.course-card__cta`), so every title and description in a row starts at the same
height. Each card used to be an independent flex column, and A1's info line fits
on one line where A2's and B1's wrap to two — A1's text sat 26px higher, which
the owner caught from a photo of her laptop on 26 September 2026. The rule
counts children: `span 5` is cover + info + title + text + button, and the body
is `span 4`. **Add or remove an element in `.course-card__body` in
`template-parts/home/courses.php` and those numbers must change with it**, or the
extra element lands on top of the last row. It is scoped to `.courses__grid`;
the shop loop uses the same card with optional rows and is not covered.

---

## Order of work — frontend first

**Build the frontend before anything else.** Payment, SMS and plugin
integration come later, section by section, when the owner says so.

Do **not** start on payment or notification code just because this file
documents the decisions below. Those are recorded so nobody has to ask again —
not a backlog to work through. Confirm with the owner before moving off
frontend work.

The homepage **is being redesigned entirely**. Do not treat the current
`front-page.php` sections as final.

**Course landing pages are built** — `/courses/a1`, `/courses/a2`, `/courses/b1`,
and the three conversation courses, `/courses/conversation-a1` (24 September
2026), `-a2` and `-b1` (public since 17 October 2026). **A1 and A2 are on sale
since 23 October 2026; B1 is deliberately not** — see the `coming_soon` rule
above. B1 still lacks details the owner is sending; see the «left out, never
borrowed» rule above.
**Standalone section pages are built** — `/courses/`, `/about/`, `/contact/`,
all from `template-section.php`, which composes the same homepage partials so
the copy has one source. **`/method/` and `/faq/` were retired on 7 September
2026** at the owner's request: neither said anything the homepage does not, and
between them they spent two of the menu's six slots on duplicates. The method
blocks are a scroll away at `#about`; the questions now render on `/contact/`
under the contact cards, as well as on the homepage and every course page.
**Both old URLs 301 rather than 404** — they were linked, indexed and in the
sitemap — through `zandi_retired_sections()` and
`zandi_redirect_retired_sections()` in `functions.php`. Retiring a section
means four things together: drop it from `zandi_sections()`, add it there, bump
`ZANDI_ROUTES_VERSION` so the rewrite rules re-register, and move any structured
data that described it (`zandi_schema_faq()` now takes the URL it is on, because
a `FAQPage` node whose `@id` is a 301 is a structured-data error that costs the
rich result site-wide).
**The placement test is built and indexable since 6 December 2026** —
`/placement/`, in the sitemap, and since 17 December 2026 the homepage hero's
second button. See the rule above before touching it.
**`/free-podcast/` is built (27 September 2026)** — the signup gift, linked from
the owner's own posts rather than the menu. It followed `/podcast/`'s `noindex`
and so became indexable with it on 29 October 2026. See the rule above before
touching the signup logic.
**`/dictionary/` is built (10 November 2026)** — the French ⇄ Persian
dictionary, unlinked and noindex until the owner launches it. See the rule
above before touching it.
**`/conjugation/` is built (7 December 2026)** — صرف فعل for 5,244 verbs,
indexable and in the sitemap, and a main-menu tab since 9 December 2026. See
the rule above: its PHP loads on its own pages only.

Every page uses **one header and one footer** (`header.php` / `footer.php`) and
**one palette** (`style.css`). The course pages once had their own chrome and
their own cream-and-red palette; the owner's verdict on 30 July 2026 was that
opening a course felt like leaving for a different website, so they were folded
back in. Do not reintroduce a second set of chrome or a second palette — if a
course page needs a new visual pattern, add it to the shared helpers in
`inc/template-tags.php` and style it in `style.css`.

Playfair Display is still declared in `courses.css` and applies to Latin runs
inside course headings only. `zandi_bidi()` emits the `.latin-run` hook on every
page, so promoting it site-wide later is a one-rule change.

Course and section pages carry a breadcrumb via `zandi_breadcrumb()`.

---

## Decisions already made

Answered by the owner on 29 July 2026. Do not re-ask these.

| Question | Decision |
| --- | --- |
| Platform | **WordPress.** Being available on WordPress is the top priority. A Next.js/Vercel build was considered and dropped — Vercel blocks Iranian IPs (AWS enforces the embargo), so it cannot serve this audience. |
| Payment gateway | **ZarinPal** (زرین‌پال) |
| eNamad (نماد اعتماد) | **Obtained and installed, 12 August 2026.** Type «معتبر — یک ستاره». The seal is in the footer, from `zandi_enamad_seal()` in `inc/content.php`, and reaches the page through `zandi_trust_badges()`. **The markup is verbatim and must stay that way** — eNamad calls the logo a government mark and treats tampering as a criminal matter, and `enamad.ir/logohelp` names **WordPress specifically** as a CMS that silently rewrites the code and breaks it. That is why it lives in a PHP nowdoc in a template and never in a page, post, widget or block: editor content is filtered on the way in and out, and `wp_targeted_link_rel()` would add the `rel` that stops the seal rendering. Do not add `rel`, do not touch `referrerpolicy='origin'` (eNamad reads the referrer to confirm the domain), do not drop the non-standard `code` attribute, and do not self-host the image. Sizing is on the wrapper in `style.css`. Six assertions in the test harness guard all of this. Domain ownership was proved earlier by the «تایید عنوان» method; nothing is left in the theme for that.  **LiteSpeed's Lazy Load broke it on first deploy** — it rewrites `src` to `data-src`, so the browser never requested the image and eNamad's crawler had no `src` to find. The image is printed with `data-no-lazy="1"` for that; the issued string itself is untouched and `zandi_enamad_issued_seal()` keeps it auditable. |
| Homepage / booking flow | **Homepage will be rebuilt entirely.** The free-consultation form has been removed and replaced by real accounts. |
| Signup / login | **Built, 30 July 2026.** WordPress users, phone-first, at `/register/` `/login/` `/panel/` on the main domain. A separate `app.zandiacademy.com` was considered and deferred — one install means one login cookie and one order table. |
| Login method | **Digits, two pages. Settled 30 July 2026.** `/login/` signs in, `/register/` creates the account, both rendered by Digits and cross-linked. A single combined form was tried first and reverted — Digits does not work that way. Its 8.4.6.x line carried CVE-2025-4094 (CVSS 9.8, OTP brute-force), fixed in 8.4.6.1. **«9.x» is not enough any more (12 December 2026):** CVE-2026-13741 lets any signed-in subscriber — every student — make themselves administrator through `digits_reg_userrole`, all versions to 9.1.0.5, fixed in 9.1.0.6; CVE-2026-28165 lets an outsider gain elevated privileges, all versions to 9.2 (NVD 9.8, listed as exploited by one tracker), with 9.3 named as the fix by one source only. The owner was told to update to the newest release and to check the administrator list. The live version is unknown from here: ask for it before assuming. Digits' own phone field for an existing account is on WooCommerce's «جزئیات حساب», which `zandi_woo_redirect_account()` sends to `/panel/`, so an admin's number is added in phpMyAdmin as `digits_phone` (+98…), `digits_phone_no` (no leading 0) and `digt_countrycode` (+98). |
| Email at sign-in | **No, deferred (30 July 2026).** Digits turns the form tabbed as soon as email is on, and there is no SMTP account. Revisit only when transactional mail has been seen landing in a Gmail inbox. |
| Installments (SnappPay) | **Not for now.** Revisit later. |
| Discount codes | **On, 17 December 2026.** WooCommerce's own coupons (بازاریابی ← کدهای تخفیف), for students the owner gives a code to directly. A «کد تخفیف داری؟» field in the checkout summary, a start date and «فقط برای این شماره‌ها» added by the theme, and an FAQ question. See the rule above. |
| SMS provider | **نجوا (najva.com).** Connected to Digits. Also sells transactional email over SMTP, so it covers the email OTP too — one vendor, one احراز هویت. |
| Telegram | Three accounts, all in `zandi_contact()`. Support is **`https://t.me/tav_1089`** — questions, level checks, exercise corrections and interview scheduling. Shima's own is **`https://t.me/shima_zandi`**, shown in `/panel/` only. `https://t.me/zandiacademy_fr` is the public **channel**, not support (this row called it "the real support channel" until 2 September 2026, which is what sent students to a broadcast channel for help). Named only in `/contact/`, the footer and the panel — see the rule above. |
| Instagram | `https://www.instagram.com/shima_zandi.fr` |
| Course + podcast bundle | **Thirty days, all three main courses, decided 12 September 2026.** The conversation courses carry no gift (owner, 29 October 2026: «only for main courses»). Buying A1, A2 or B1 grants one month of پادکست Bonjour Monjour — the same length as the ماهانه plan, so the gift is worth ۵۹۰٬۰۰۰ تومان rather than being a token. It stacks onto whatever the student already had. Told on the course page under every «ثبت‌نام» button, on the WooCommerce receipt, and in the panel under the licence — as a small bonus card with «۳۰ روز رایگان» as its largest type. Two earlier versions were rejected — one too loud, one invisible — and the rule above records what each cost, so do not redesign it without reading that first. See the rule above before changing the number: it is one entry per course in `inc/courses.php` and one filter. |
| VIP | **One product, decided 17 December 2026: A1, A2, B1, مکالمه A1, مکالمه A2 on one SpotPlayer licence, six months (180 days) of podcast and five private one-hour online sessions with Shima.** Price ۱۰۰ میلیون تومان since 19 December 2026 (was «99,900T»), set on the product and printed «۱۰۰ میلیون تومان»; €1000 in `zandi_vip_offer()`. Yellow-gold, elegant, not loud. **Designs chosen the same day and built:** the navy tile under the first enrol button, the «VIP PASS» ticket on `/courses/`, a short `/vip/` page, and panel option «B». See the rule above. |
| Price rise | **Announced 17 December 2026, no date given:** A1 ۱۳٬۹۹۰٬۰۰۰، A2 ۱۵٬۹۹۰٬۰۰۰، B1 ۱۷٬۹۹۰٬۰۰۰ تومان. Until then the course pages show «قیمت جدید به‌زودی:» with the new price crossed and today's price larger. No date and no countdown — both were drawn and the owner struck them. Euro unchanged. The conversation courses and VIP are not part of it. The figures are in `inc/courses.php` since 18 December 2026; on the day, the owner sets each product's price to the new figure and the line goes. See the price-rise rule above. |
| Signup gift | **Seven days of پادکست Bonjour Monjour for signing up at `/free-podcast/`, decided 27 September 2026.** Only signups from that page; nowhere else on the site. Given at signup, no daily-visit condition — a three-day check-in was considered and dropped by the owner as too much to ask. No WooCommerce product: a free product anyone could add to the cart would be unlimited free days. On/off switch under تنظیمات ← همگانی. See the rule above. |
| Course video hosting | **Self-hosted, decided 21 August 2026.** Aparat was the plan and was dropped: ads are its business model and there is no publisher-side way to disable them, so the owner cannot buy an ad-free embed at any price (the June 2025 pre-roll removal was reported as *موقتاً* and came back). The paid Iranian platforms — ابرآروان, نگاوید, کاویمو — are all real and ad-free, but they are priced for hosting a library and these are six short marketing clips; the course library itself is already on SpotPlayer. Files go in the Media Library, never in this repo — see the rule above. Revisit if a clip ever needs DRM or the traffic outgrows the host. |
| Persian typeface | **Peyda — licensed and committed.** The owner bought Peyda 4 (SemiPro); the theme uses the `PeydaWeb-*` Font Family web build, and the five web weights are in `assets/fonts/peyda/`. fontiran confirmed that keeping them here is acceptable **on condition the repository stays private** — a public repo would be redistributing a paid font, so if it is ever opened up the files must be removed *and purged from history*. `zandi_peyda_files()` detects them and switches `--font-persian` over; delete them and the site falls back to Vazirmatn with nothing broken. See that folder's README. (This row said "NOT committed, blocked by `.gitignore`" until 10 August 2026. Neither was true.) |

Still open, and worth asking when the work reaches it:

- Full online payment at enrolment, or a deposit followed by an invoice?
- What the rebuilt homepage should contain.

The gateway choice was made while there was no eNamad, when an **aggregator was
the only realistic option** — which is what ZarinPal is. Domain ownership has
since been verified, so a direct bank PSP is no longer ruled out by the missing
trust seal, though it would still need a registered company. **Do not treat that
as a reason to revisit ZarinPal** unless the owner asks: it is integrated,
working and paid for.

---

## Payment — the short version

Full comparison, current plugin status and integration checklist:
**[`docs/wordpress-iran-stack.md`](docs/wordpress-iran-stack.md)**

- Selling courses → **WooCommerce** + an Iranian gateway plugin.
- **Chosen gateway: ZarinPal.** Use the official plugin
  (`zarinpal-woocommerce-payment-gateway`), published by ZarinPal themselves.
  Keep it updated — 5.1.1 fixed a real checkout vulnerability.
- **Do not use IDPay** — plugin closed for a security issue, April 2026.
- Add **`Persian WooCommerce`** for Toman currency, Shamsi dates and Iranian
  province/city lists (100k+ installs, actively maintained).
- Installment payment (**SnappPay**, 4 payments) is worth considering — course
  fees are a large single purchase and competitors in this market offer it.
- Currency: prices are quoted in **تومان**, but most gateways settle in
  **ریال** (1 Toman = 10 Rial). Getting this wrong is a factor-of-ten billing
  bug — always confirm which unit a gateway's API expects.

---

## Things that simply do not work in Iran

Do not propose these; find the local equivalent instead.

| Blocked / unavailable | Use instead |
| --- | --- |
| Stripe, PayPal, Western card processors | ZarinPal, Zibal, NextPay, Pay.ir, direct bank PSPs |
| Google Fonts CDN | Self-hosted fonts (already done — Vazirmatn in `assets/fonts/`) |
| Google reCAPTCHA | Honeypot, Persian captcha plugins, or Cloudflare Turnstile if reachable |
| Google Maps embeds | Neshan (نشان) or Balad (بلد) maps |
| Twilio, Western SMS | Kavenegar, MeliPayamak (ملی‌پیامک), SMS.ir, IPPanel |
| Gmail SMTP for transactional mail | Iranian SMTP or the host's mail server |
| Many CDNs / some plugin update servers | Iranian hosting + mirrors |

Iranian hosting is usually the right call for speed and payment-gateway
whitelisting, but note that WordPress.org update servers are sometimes
unreliable from Iranian IPs — plan for manual plugin updates.

---

## Working agreements

- **Search the web first** for anything involving Iranian services, plugin
  choices, or gateway APIs. Confirm the plugin still exists, is maintained, and
  is not closed for security.
- **Verify before claiming done.** This repo has a habit of it: the theme was
  checked by rendering `front-page.php` through a WordPress API stub and
  screenshot-comparing at 390/1440px. Keep that standard.
- **Say what is unverified.** If something could not be checked (needs a live
  WordPress install, a merchant account, real API credentials), say so plainly
  rather than implying it works.
- **Never commit secrets.** Gateway merchant IDs, API keys and SMS tokens go in
  `wp-config.php` or the options table on the live site — never in this repo.

---

## Branches — push to both, every time

Work on the branch you were given, then **leave `main` and
`claude/persian-french-academy-homepage-oa08sj` pointing at the same commit.**
Not "when the feature is finished" — at the end of every task that pushes
anything.

```
git checkout <your-branch> && git push -u origin <your-branch>
git checkout main && git merge <your-branch> --no-edit && git push -u origin main
git checkout <your-branch>
```

**Why this is a rule and not a preference.** The two drifted 15 commits apart
once, across the whole WooCommerce integration — the SpotPlayer bridge, the
cart-loading fix, the checkout rebuild, the payment pages. Everything was
pushed, everything was on the feature branch, and `main` had none of it. From
the owner's side that is indistinguishable from an agent that pushed nothing,
and it cost a round trip to work out which of the two was being looked at.

If you are ever told to push to one branch only, do that — but say plainly in
your reply that the other is now behind, and by how many commits. Silence is
what caused the problem.

**Before you say you have pushed**, verify the ref actually moved rather than
trusting the command's output:

```
git ls-remote --heads origin | grep -E "main|persian"
```

Both hashes should match your local HEAD. If a push is rejected, someone else
pushed while you worked — `git fetch` and merge, never force.
