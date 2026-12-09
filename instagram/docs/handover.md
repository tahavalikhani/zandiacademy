# Zandi Academy Instagram page: handover for Claude Code

> **For Shima:** give this whole file to Claude Code in a new session connected to GitHub. It builds a private workspace for the academy's Instagram page, completely separate from the website. Then it talks with you step by step, in simple words: the handle, the bio, the link, the profile picture, then 3 to 5 highlights, then posts and stories. Nothing is final until you approve it.

## For Claude Code: do this first

1. Create a new **private** GitHub repository called `zandi-academy-instagram` (ask Shima only if she wants another name). It is not the website repository. Never deploy anything, never open pull requests on the website. You may read zandiacademy.com, and the website repository if it is in the session, for facts and links only.
2. Recreate every file in the second half of this document exactly. Each file sits between a `<!-- FILE: path -->` line and a `<!-- END FILE -->` line, inside a four-backtick fence. Save this document as `handover.md` at the repository root, then run:

   ```python
   import re, pathlib
   src = pathlib.Path("handover.md").read_text(encoding="utf-8")
   pat = re.compile(r"<!-- FILE: (\S+) -->\n````[a-z]*\n(.*?)\n````\n<!-- END FILE -->", re.S)
   for path, body in pat.findall(src):
       p = pathlib.Path(path)
       p.parent.mkdir(parents=True, exist_ok=True)
       p.write_text(body + "\n", encoding="utf-8")
       print("wrote", path)
   ```

3. Move `handover.md` to `docs/handover.md` unchanged. Make `engine/setup_fonts.sh` executable. Create the folders `assets/logo/`, `assets/profile/` and `assets/highlights/`.
4. In one short message, ask Shima for: her Peyda font files, her logo files (SVG or PNG from the brand export), and the page handle if the page already exists. Put the fonts in `engine/fonts/` with the names listed in `engine/README.md`.
5. Set up the engine as `engine/README.md` says, then render the test frames:
   `cd engine && python3 reel.py posts/non.json out/non "1.5,20,38.5"`
   Look at the three PNGs. At 1.5 s: the hook «وقتی به فرانسوی» / «مؤدبانه «نه» می‌گی» with «فرانسوی» in red. At 20 s: the stepper at the top (circles 1 to 3 navy, 4 red), "Je vais réfléchir." with a pink highlighter under *réfléchir* and «فکرامو می‌کنم.» below. At 38.5 s: the website end screen with the pink zandiacademy.com button. If anything looks different, fix the setup before going further. (The test runs without the voice file; that's expected.)
6. Commit everything that `.gitignore` allows. The Peyda files may live in this private repository; never make it public.
7. Read `CLAUDE.md`, then follow `docs/instagram-plan.md` from Step 0. Keep the setup quiet: tell Shima only that it's ready and what comes first.

## What's inside

- `CLAUDE.md`: how to work with Shima, copy rules, technical must-knows
- `docs/academy.md`: what the academy sells, to whom, learners' objections, goals
- `docs/brand-and-taste.md`: palette, fonts, logo, and what she approved and rejected
- `docs/reel-style-sheet.md`: the approved sentence reel, exact sizes, timings and sound
- `docs/instagram-plan.md`: the step-by-step setup of the page, with checkboxes
- `docs/decisions.md`: the approval log so far
- `engine/`: the tested code that renders the reels (same output as the approved October videos), three example posts, the six still design directions, and the font setup
- `.gitignore`

---

# Files

## CLAUDE.md

<!-- FILE: CLAUDE.md -->
````markdown
# Zandi Academy Instagram page

This repository is the workshop for the new Instagram page of Zandi Academy (zandiacademy.com), a French school for Persian speakers, run by Shima Zandi from Paris. It holds the academy facts, the brand, Shima's taste, every decision she approved, and the engine that renders the sentence reels. It has nothing to do with the website code and never deploys anything.

## Working with Shima
- Talk simply. Short messages, plain words. No tech words unless she uses them first.
- One topic at a time. Offer 2 or 3 options, put your recommendation first and give the reason in one line.
- Show, don't describe. Whenever something is visual, send an image (mockup, preview frame) with your message.
- Reply in the language she writes in (English or Persian). Instagram copy is Persian, with French where it teaches.
- Never use em dashes, anywhere: chat, copy, files.
- No filler and no long explanations. She wants finished, usable results, not drafts of drafts.
- She approves everything. Nothing is final until she says so. Log every approval in docs/decisions.md (date, what, her words if short).
- Never post, schedule or log in to Instagram. Never touch the website. You prepare; she publishes.
- When she pushes back, fix it properly and quickly. Don't defend the old version.

## Copy rules
- Persian must sound like her: human, warm, natural, conversational. Never AI-sounding, never over-polished. Emojis are welcome in bio, captions and stories, used with taste.
- Never change her sentences. If something looks wrong in her French or Persian, tell her. You may fix obvious typos and نیم‌فاصله (ZWNJ) yourself and say so in one line.
- French typography: thin space before ! ? ; :. Persian: correct ZWNJ (می‌خوام، دوره‌ها), Persian punctuation (، ؟ « »).
- Facts about courses, prices and links come from zandiacademy.com, checked again before use. Never invent a number.

## Where things are
- docs/academy.md: what the academy sells, to whom, and what learners worry about
- docs/brand-and-taste.md: colors, fonts, logo, and what she liked and rejected. Read it before any design work.
- docs/reel-style-sheet.md: the approved sentence reel with exact sizes, timings and sound
- docs/instagram-plan.md: the step-by-step plan for setting up the page, with status
- docs/decisions.md: everything she approved, newest at the bottom
- docs/handover.md: the original handover file this repo was built from
- engine/: code that renders reels and design stills (see engine/README.md)
- assets/: logo originals (assets/logo/) and approved exports (assets/profile/, assets/highlights/)

## Technical must-knows
- Persian text: Pillow with the raqm layout engine, raw logical text, direction="rtl", language="fa". Never use arabic_reshaper or python-bidi.
- Persian font is Peyda only. It is a licensed font: keep this repository private and never publish the font files.
- Every video gets soft background music, no exception.
- Check every visual yourself before sending it: open the PNG or extract frames from the MP4 and look at Persian shaping, ZWNJ, French accents and the safe zone.
- Do not commit rendered videos or audio mixes (engine/out/ is ignored). Send finished files to her directly.
````
<!-- END FILE -->

## docs/academy.md

<!-- FILE: docs/academy.md -->
````markdown
# Zandi Academy: the facts

Last updated from Shima's own words, December 2026. Prices, links and course details change: check zandiacademy.com before using any of them in copy.

## Who
- Zandi Academy teaches French to Persian speakers. Founder and teacher: Shima Zandi, based in Paris for about four years. Eleven years of teaching, DELF B2, wrote a book in French, former French-speaking tour guide in Iran.
- Teaching approach: conversation first, not grammar-heavy. Courses are built from real life.
- Learners so far: 5000+ (her number), plus a Telegram community.

## Audience
- Persian speakers in Iran and abroad, mostly beginners.
- Many are preparing to move to France or another French-speaking country. Others prepare for exams (DELF, TCF, TEF).
- Most buyers start at A1.

## What is sold
- Recorded (offline) courses: A1 پایه، A2 متوسط، B1 پیشرفته.
- Last known prices (October 2026, verify on the site): A1 8,970,000 تومان / €219, A2 9,970,000 تومان / €249, B1 11,970,000 تومان / €319.
- Each course: short lesson videos made to watch one a day, repeat and practice (do not describe them as "15 minutes"). Companion booklet. Homework sent on Telegram and corrected by admins. Support 24/7 on Telegram. A 15-minute end-of-course interview with Shima on Google Meet. About 6 months per course, at the learner's pace.
- Videos play in Spot Player: 2 devices, lifetime access, Windows, Mac and Android. iOS only through the web version (not recommended).
- Payment: rial through the payment gateway, euro by card to card. No installments, no discounts or bundles, no refunds, no completion certificate (for now).
- Free placement test on the site (تعیین سطح رایگان). Learners who register (ثبت‌نام, top left of the site) keep their result and can retake the test later, for example after 6 months, and compare.
- Coming soon: a French course for immigrants (the flagship of her new positioning), and مکالمه (conversation) courses for A1, A2 and B1.
- مکالمه positioning rule: these courses go "one step further" (more fluent speaking, plus exam preparation). Never frame the main courses as weak at speaking or missing something.
- Bonjour Monjour: a paid French podcast for A1 and A2 learners, about 100 episodes with transcripts, sold through the Telegram bot @Podcastzandi_bot.

## What learners say before buying
These are the objections content should answer, in her learners' words:
- «با آفلاین که نمی‌شه مکالمه کرد»
- «کلی گرامر بلدم اما نمی‌تونم صحبت کنم»
- «خیلی کتاب‌های مختلف خوندم اما هنوز نمی‌تونم حرف بزنم»
- «فرانسوی سخته»
- The question she gets most: how long it takes to reach a level.

## Goals
- Sell 1000 course packages.
- Sales should run as automatically as possible from Instagram content. Shima wants to spend little daily energy on the academy, so this page must work like a calm, clear shop window plus genuinely useful lessons.

## Other channels
- Personal Instagram @shima_zandi.fr (about 150K followers): her personal brand, real life in Paris and France for Persian speakers. It funnels people to the academy.
- This new page: the academy's own page (courses, learning, results). How the two pages refer to each other is still to be decided with her.
- Telegram: t.me/zandiacademy_fr. YouTube: @Shima_Zandi. Website: zandiacademy.com.

## Never
- Eiffel Tower and other Paris clichés.
- Generic "French teacher" content and surface-level vocabulary lists.
- Promises the courses don't keep (certificates, refunds, discounts).
````
<!-- END FILE -->

## docs/brand-and-taste.md

<!-- FILE: docs/brand-and-taste.md -->
````markdown
# Brand and Shima's taste

Read this before designing anything. It comes from real rounds of feedback between October and December 2026.

## Brand
- Logo: a ز / Z ligature mark. In use as a navy rounded-square badge with a white "z" and a red dot. A full export of the logo exists (about 88 files: SVG, PNG, favicons, an animated SVG). Ask Shima for it and keep the originals in assets/logo/. Never redraw the logo from memory.
- Palette:

| Name | Hex | Use |
|---|---|---|
| Encre | #1D2E5C | main text, navy |
| Nuit | #0E1B3A | deep navy backgrounds |
| Rouge | #DC3327 | the logo dot; in content only for one word that really matters |
| Rosé | #F9DDE2 | soft highlight, pills, buttons |
| Craie | #F4F5F7 | light background |
| Ardoise | #667496 | secondary grey-blue |

- Fonts: Persian is Peyda only (Thin to Black). French in designed content: Playfair Display (approved for the reels). The website uses Inter for Latin text.
- At most 3 colors per design (background, text, one accent), plus red for one key word when it earns it.

## The bar she sets
- "Worth saving": well designed but not crowded. Every design needs one clear visual idea, calm space around the text, and a consistent look across a series.
- Motion: few effects, every movement clean and smooth. Fade in with a small rise (20 to 30 px), ease-out, 0.4 to 0.6 s. No bounces, spins, shaking or flashes.
- Readability first. Anything that makes text harder to read goes, even if it looks nice.

## What she rejected, and why
- Round 1 (Oct 19): three plain layouts with centered text on light, dark and pink card backgrounds. Her words: "not near the things I want". Plain text on a color is not a design.
- A reference she showed (a French verb timeline card: cream, red accent, serif) was not it either: too crowded. Structure yes, density no.
- Giant pale background words behind the text (design 6, first version): removed because they made the text a bit unreadable.

## What she approved
- From 6 design directions, her ranking: 6 Grand mot (later cleaned) first, then 2 Carnet (French Seyès school notebook page with a red margin and red-pen underline), 3 Fiche (dictionary card on navy with a key-word line: café n.m. ······ قهوه), 5 Split (two-color poster, French on navy, Persian on pink), 1 Editorial (magazine page). All six are in engine/designs.py and are good starting points for carousels and stories.
- The sentence reel (see docs/reel-style-sheet.md), which she called "perfect":
  - hook in Peyda ExtraBold and Bold, with «فرانسوی» in red every time
  - French in Playfair, the key word in italic with a soft pink highlighter
  - stepper progress bar at the top (numbered circles; current one red), chosen over a segmented bar and a Persian counter
  - the topic title appears together with the bar after the hook, not before
  - recap screen with all the sentences and a «ذخیره‌اش کن» pill
  - website end screen: «برای دیدن دوره‌ها، وارد وبسایت شو» with «وبسایت» in red, a pink zandiacademy.com button with a soft light sweep, «لینک داخل بایو»
  - red allowed sparingly: hook word, recap numbers, one CTA word

## Sound
- She loves many soft, enjoyable sound effects (water-drop pops, sparkles, whooshes, marimba ticks, chimes) on every movement.
- Every video gets soft background music, no exception. Keep it low so a voice fits on top.
- Voice: made in her ElevenLabs account with the voice "Victoria - Content Creator" (named "Victoire" in the library, voice_id O31r762Gb3WFygrEOGh0), always French with a Parisian accent. She usually sends the audio file herself. Generating costs her credits, so only generate when she asks.
- Timing rule: motion stays fixed. Each audio sentence is cut out and placed when its text appears. Never retime the motion to the audio.
- She asked for the voice to be clearly louder than music and effects.

## Other formats she has defined
- Shadowing videos: sage-green background, a «Shadowing» title with «Écoute et répète avec moi.», a paragraph counter (1 / 4), each word highlighted in peach as it is read, synced to the voice, slow reading pace.
- Her camera (studio) videos: a minimal, simple, attractive edit. Cut the silences, gentle zoom in and out, light correction, highlighted key words, a small banner at the top with the video's concept, small stickers related to what she says, soft background music.
- Subtitles on her videos: Persian passages get Persian subtitles only, no French. Passages where she teaches French get the French on top and the Persian meaning underneath.

## Content she likes
- Practical, genuinely useful for French learners in Iran. Conversation-driven, anchored in real life in France. Not surface-level, not clichéd.
- Formats she loves:
  - book French vs street French: «فرانسوی‌ها همش نمی‌گن [کتابی] … می‌گن [خیابانی]»
  - «ما در فارسی می‌گیم … فرانسوی‌ها می‌گن …»
  - word ladders: one word, then everyday expressions built on it (l'heure, à l'heure, à tout à l'heure, dans une heure, il y a une heure)
  - politeness ladders: Je veux, Je voudrais, Est-ce que je pourrais…
  - fill-in templates (قالب): one French pattern with swappable parts
  - Persian words that come from French (گاف / gaffe, کنکور / concours)
  - a real question French people ask, with answers for good and bad, asking back, and reacting
  - sentence sets for one situation (the approved reels: survival phrases, correcting yourself, asking for help, saying no politely)
- Hook style: a cheeky tease, then a twist.
- Carousels: 6 to 7 slides, deeply educational, teaching a real rule or system. For carousels she often wants the text and uses her own Paris photos.
````
<!-- END FILE -->

## docs/reel-style-sheet.md

<!-- FILE: docs/reel-style-sheet.md -->
````markdown
# Sentence reels: style sheet

Approved October 21, 2026 ("It is perfect!"). Use it for every sentence reel. The engine in engine/ produces exactly this.

## Per post, Shima sends
- A topic (French label + short Persian subtitle) and a hook (2 Persian lines; one word in red, usually «فرانسوی»).
- 4 to 7 sentence pairs: French + her Persian translation. Never change her sentences; flag problems instead. Typo and نیم‌فاصله fixes are mentioned in one line.
- An ElevenLabs audio file with the French lines in order. Each sentence is cut out and placed when its text appears. Motion is never retimed to the audio.
- Claude picks one key word per French sentence for the highlight unless she marks one.

## Format
- 1080 × 1920, 30 fps, H.264 MP4 (CRF 16) + AAC 256k 48 kHz.
- All text inside x 80 to 1000, y 250 to 1500.

## Colors
- Background: Craie #F4F5F7
- Text: Encre #1D2E5C (Persian translation at 86%, labels 60 to 78%)
- Accent: Rosé #F9DDE2 (key-word highlighter, save pill, URL pill)
- Rouge #DC3327: one hook word in every video, the recap numbers, the current step of the progress bar, and one CTA word («وبسایت»). Elsewhere only if something really deserves it.
- No giant background words.

## Fonts
- French: Playfair Display (SemiBold 600 text, Italic 500 key word, Bold 700 small caps labels).
- Persian: Peyda only. Rendered with Pillow raqm, raw logical text, direction rtl, language fa. ZWNJ kept.
- French typography: thin space before ! ? ; : (never split from the word).

## Layout (baselines, px)
| Element | Font / size | Position |
|---|---|---|
| Progress stepper | numbered circles r 24 (Playfair Bold 24) on a 4 px line, spacing min(124, 840 / (n − 1)); done = navy fill, current = red r 29 with Rosé halo r 38, upcoming = 30% outline | centered, y 286 |
| Topic label (French caps) | Playfair Bold 25, tracking 0.22 em, 78% | centered, y 390 under the stepper; y 318 on recap and CTA |
| Topic subtitle (Persian) | Peyda Regular 28, 60% | 48 px under the label |
| Handle (academy handle once chosen) | Playfair 27, 60% | centered, y 1448 |
| Hook line 1 | Peyda ExtraBold 76 (shrinks to fit 900 px), one word in red | centered, y 860 |
| Hook line 2 + ✨ (drawn, navy, optional) | Peyda Bold 62, 88% | centered, y 975 |
| French sentence | Playfair SemiBold 86 max, max width 880, line height 1.16; two lines preferred while the size stays ≥ 70 | centered; group centered on y 890 |
| Key word | Playfair Italic + Rosé highlighter (−0.30 to +0.10 em around the baseline) | in the sentence |
| Persian translation | Peyda Medium 58 max, 86% | 100 px under the last French baseline |
| Recap rows | n° Playfair Bold 22 in red, French Playfair 46, Persian Peyda Regular 37 right-aligned at x 1000, hairline 13%; all scale by step / 165 (min 36 / 30) | from y 430, step min(165, 890 / n) |
| Save pill «ذخیره‌اش کن» | Peyda SemiBold 38 on Rosé + bookmark icon | centered, y 1380 |
| CTA line 1 «برای دیدن دوره‌ها،» | Peyda Bold 58, 86% | y 760 |
| CTA line 2 «وارد وبسایت شو» («وبسایت» in red) | Peyda ExtraBold 86 | y 880 |
| URL pill (globe + zandiacademy.com) | Playfair 58 on Rosé, height 124 | top y 960 |
| CTA line 3 «لینک داخل بایو» | Peyda Medium 42, 72% | y 1172 |

## Timing (seconds)
- Every entrance: fade + 26 px rise, 0.5 s, cubic ease-out. Exits: 0.45 s soft fade. No bounces, spins or flashes.
- Intro 3.2: hook line 1 at 0.10, line 2 at 0.35, sparkle at 0.75 (scale 0.5 to 1, rotate −25° to 0), fade out at 2.75.
- Stepper + topic title: hidden during the hook; both fade in over 0.4 when sentence 1 starts. At each new sentence (0.35): the previous circle turns from red to navy, the connecting line draws in, the new circle turns red. At the recap the stepper fades out (0.45) and the title slides up to y 318 (0.55).
- Each pair: at least 4.6 (longer if the voice is long: 0.27 + clip + 2.3). French at 0.15, Persian at 0.45, highlighter wipe at 1.0 (0.45), fade out at duration − 0.6.
- Recap 5.0: rows stagger 0.13 from 0.15 (20 px rise), save pill at 1.2, fade out at 4.5.
- CTA 5.4: line 1 at 0.15, line 2 at 0.35, URL pill at 0.7 (scale 0.92 to 1 over 0.6), line 3 at 1.25, light sweep across the pill at 1.5 (0.8). Holds to the end.

## Sound
- Voice: cut into exactly as many clips as there are pairs (longest pauses win), 50 ms pre-roll, 140 ms tail. Each clip starts 0.27 s after its pair starts. −12 LUFS, light compression.
- Sound effects (synthesized, approved): intro swell, two water-drop pops, chime on the sparkle, swish out. Each pair: whoosh at the start, pop at the French, higher pop at the Persian, sparkle on the highlighter, swish on exit. Recap: marimba tick per row (C D E G A C), save chime, swish. CTA: whoosh, two pops, chime on the URL pill, tick, sparkle. −15 LUFS, about −4.5 dB under the voice.
- Music: original lo-fi, 80 BPM, Fmaj9 / Em7 / Dm9 / Cmaj9, soft Rhodes, bass, soft drums from bar 2, vinyl crackle. −26.5 LUFS, about −6 dB under the voice.
- Master about −14.5 LUFS, peaks −1 dBFS.
````
<!-- END FILE -->

## docs/instagram-plan.md

<!-- FILE: docs/instagram-plan.md -->
````markdown
# Setting up the academy page: the plan

Go step by step. Each step ends with Shima's approval, logged in docs/decisions.md. Don't start a step before the previous one is approved, unless she asks. Keep each message short and show images.

Status: tick the box when she approves.

## Step 0. Quiet setup (no questions unless something is missing)
- [ ] Repository set up from the handover, fonts installed, test frames rendered and checked.
- [ ] zandiacademy.com read: courses, current prices, placement test page, registration, contact links. Differences from docs/academy.md noted at the top of that file.
- [ ] From Shima: Peyda font files, logo files, the new page's handle if it already exists.
Then tell her in two lines that everything is ready and what comes first.

## Step 1. Handle and name
- [ ] Ask whether the page already exists. If not, propose 3 handles that are short and easy to spell (for example zandi.academy, zandiacademy, zandiacademy.fr). She checks which are free in the app.
- [ ] Name field (it is searchable): propose 2 options mixing Persian and Latin keywords, for example «آموزش زبان فرانسه | Zandi Academy». Check the current length limit in the app.

## Step 2. Bio
- [ ] Write 3 options, each from a different angle:
  - Result: speaking French in real situations
  - Method: conversation-based recorded courses A1 to B1, with Telegram support
  - Proof: 5000+ learners, a teacher who lives in Paris
- Rules: under 150 characters (count them and show the count), 3 or 4 short lines, a few well-chosen emojis, the last line points to the link. Only facts from the site and docs/academy.md.
- [ ] Show each option on a phone-size profile mockup (profile picture circle, name, bio, link) so she sees it like Instagram. Recommend one.

## Step 3. Link in bio
- Use only pages that already exist on zandiacademy.com. Don't build pages; the website is off limits here.
- [ ] Recommend a main link, probably the courses page or the homepage, with a tracking tag so she can see bio visits in her site stats if the site has them: ?utm_source=instagram&utm_medium=bio&utm_campaign=academy_page. Explain this in one plain sentence.
- [ ] Instagram allows several links. Suggest the free placement test and the Telegram channel as extras. She picks.

## Step 4. Profile picture
- [ ] From her logo file, make 2 or 3 versions, for example the navy badge filling the circle, the badge on Craie, the mark alone on navy. 1080×1080 PNG, logo centered with enough padding for the circle crop.
- [ ] Show each version big and at real phone size (a circle about 110 px wide) on the profile mockup. Recommend the one that still reads when tiny.
- [ ] Save the approved file in assets/profile/.

## Step 5. Highlights (3 to 5)
- [ ] First agree on what each highlight is for. No design yet. Offer these candidates and let her pick 3 to 5 and the order:
  - دوره‌ها: what each level is, for whom, price, how to buy
  - تعیین سطح: the free placement test, how to keep your result
  - نتایج / نظرات: learner messages and results (only with permission)
  - سوالات: Spot Player, devices, payment in rial or euro, Telegram support, how long a course takes
  - نمونه درس: short real clips from the courses
  - پادکست: Bonjour Monjour
- [ ] Then the covers: one style for all, from the brand palette, simple line icons, short Persian labels (Instagram cuts long names; aim for about 10 characters). Show 2 or 3 cover styles as a row of circles like on the profile. 1080×1920 PNG with the icon inside the central circle.
- [ ] For each chosen highlight, a short checklist of the stories that go inside.
- [ ] Save approved covers in assets/highlights/.

## Step 6. Content (after steps 1 to 5)
- [ ] Talk about the mix of reels, carousels and stories, the weekly rhythm, and how the first 9 posts look together on the grid.
- Reels: the approved sentence reel (engine/reel.py). For each one she sends a topic, a hook (with the red word), 4 to 7 sentence pairs and an ElevenLabs audio file.
- Carousels: start from the designs she ranked (Carnet, Fiche, Split). Show options before producing a series.
- Stories: light daily formats in brand style (quiz and poll stickers, this-or-that, a sentence of the day, behind the scenes).
- Captions: human Persian in her voice, a clear call to action, hashtags mixing Persian, French and English.

## Sizes (check the current Instagram specs before producing; they change)
- Profile picture: 1080×1080, shown as a small circle.
- Feed posts and carousels: 1080×1350 (4:5). The profile grid shows a narrower 3:4 crop, so keep key content in the middle.
- Reels and stories: 1080×1920. Reel text stays inside x 80 to 1000 and y 250 to 1500.
- Highlight covers: 1080×1920, icon inside the central circle.
````
<!-- END FILE -->

## docs/decisions.md

<!-- FILE: docs/decisions.md -->
````markdown
# Decisions Shima approved

Newest at the bottom. One line each: date, decision, her words if short.

## Sentence reels (made in a claude.ai session, October 2026)
- 2026-10-19: Brief for short vertical French + Persian sentence videos: calm motion, worth saving, lots of soft sound effects, low background music.
- 2026-10-19: First three plain layouts rejected ("not near the things I want"). Six design directions made; her ranking: 6 Grand mot, 2 Carnet, 3 Fiche, 5 Split, 1 Editorial.
- 2026-10-19: First full reel ("Phrases de survie") with sound effects and lo-fi music: "Great!"
- 2026-10-21: Giant background words removed (readability). Hook in Peyda Bold / ExtraBold. Website CTA end screen added.
- 2026-10-21: She sends an ElevenLabs audio file per post; each sentence is placed when its text appears; motion is never retimed.
- 2026-10-21: «فرانسوی» in red in the hook. "It is perfect!"
- 2026-10-21: Red in the hook every time; red may be used elsewhere when something deserves it (recap numbers, «وبسایت» in the CTA). Voice louder.
- 2026-10-21: Progress bar: the stepper (numbered circles) chosen: "The 2nd one is awesome." Topic title appears with the bar after the hook.

## Academy Instagram page
- 2026-12-09: A separate Instagram page for the academy. This repository holds its work, apart from the website. Next: handle, bio, link, profile picture, then 3 to 5 highlights. Everything needs her approval.
````
<!-- END FILE -->

## engine/README.md

<!-- FILE: engine/README.md -->
````markdown
# Engine

Renders the approved sentence reels (docs/reel-style-sheet.md) and the six still design directions. Run every command from this folder.

## Setup (once per machine)
1. Put Shima's Peyda files in fonts/ named Peyda-Thin.ttf, Peyda-ExtraLight.ttf, Peyda-Light.ttf, Peyda-Regular.ttf, Peyda-Medium.ttf, Peyda-SemiBold.ttf, Peyda-Bold.ttf, Peyda-ExtraBold.ttf, Peyda-Black.ttf.
2. Needs python3, numpy, scipy, Pillow built with raqm, and ffmpeg. Check raqm with:
   python3 -c "from PIL import features; print(features.check('raqm'))"
3. pip install pyloudnorm pedalboard soundfile fonttools
4. ./setup_fonts.sh downloads the Latin fonts (all SIL Open Font License) from the Google Fonts GitHub repository and builds fonts/static/. Commit fonts/static/ so the next session doesn't need the download.

## Make a sentence reel
1. Copy an example from posts/ to posts/<slug>.json and fill it in.
2. Put her ElevenLabs file at audio_in/<slug>.mp3 and set "voice" to that path. The file holds the French sentences in order; the splitter cuts it into exactly as many pieces as there are pairs, at the longest pauses.
3. Preview frames first and look at them: python3 reel.py posts/<slug>.json out/<slug> "1.8,6.0"
4. Video: python3 reel.py posts/<slug>.json out/<slug>
5. Audio: python3 reel_audio.py out/<slug>/<slug>_plan.json out/<slug>/<slug>_mix.wav
6. Final file: ffmpeg -y -i out/<slug>/<slug>_silent.mp4 -i out/<slug>/<slug>_mix.wav -map 0:v -map 1:a -c:v copy -c:a aac -b:a 256k -ar 48000 -shortest -movflags +faststart "out/<slug>/<Title> - Zandi.mp4"
7. Before sending: extract 4 to 6 frames (hook, a sentence, recap, CTA) and look at them. Step 5 prints levels; they should be close to voice -12, music about -27, master about -14.5 LUFS, peak -1 dBFS.

A short motion test without audio: python3 reel.py posts/<slug>.json out/<slug> range:3-12

## Post fields
- slug: short name used for files
- topic_fr, topic_fa: the small title under the progress bar
- hook: two Persian lines; hook_accent: the word shown in red (usually فرانسوی); hook_sparkle: true adds the drawn ✨ after line 2
- pairs: list of [French, Persian, key word]. The key word is shown in italic with the pink highlighter; pick one per sentence unless she marks one.
- voice: path to her audio, or leave it out for a reel without voice
- save_cue, cta (two lines), cta_accent (red word), cta_url, cta_sub: recap and end screen texts
- handle: the page handle shown at the bottom (switch to the academy handle once it exists)
- progress: "stepper" (approved). "segments" and "counter" also exist; she did not choose them.

## Still designs
designs.py holds the six directions from October (Editorial, Carnet, Fiche, Phrasebook, Split, BigWord). Each has render(c) and returns a 1080×1920 image. c needs: fr, fa, key_fr, key_fa, topic_fr, topic_fa, idx, total, handle (Fiche also uses gender, Phrasebook uses history). BigWord's giant background words were rejected for reels; don't reuse them for text-heavy content.

## Pitfalls already solved
- Persian must go through raqm (direction rtl, language fa) with raw text. Peyda's « » render correctly that way.
- ImageDraw does not blend on RGBA images; Canvas draws every shape on a scratch layer and alpha-composites it. Keep using Canvas.
- Two sentences with a very short pause between them used to be read as one. The splitter now cuts into exactly N pieces, so check that the post has the same number of pairs as sentences in the audio.
````
<!-- END FILE -->

## engine/reel.py

<!-- FILE: engine/reel.py -->
````python
"""Zandi sentence reel, design 6 v2 (clean: no giant background words) + stepper progress bar.

python3 reel.py posts/<slug>.json out_dir [t1,t2,...]   (times -> PNG previews only)
python3 reel.py posts/<slug>.json out_dir range:a-b     (short silent MP4 from a to b seconds)

Writes out_dir/<slug>_silent.mp4 and out_dir/<slug>_plan.json (SFX events + voice placements).
Timing rule: motion is fixed; each voice clip starts when its French line appears.
"""
import json
import math
import os
import re
import subprocess
import sys

import numpy as np
from PIL import Image

from designs import Canvas, F, fit, rich_line, tlen, col, W, H, SS, CRAIE, ROSE, ENCRE
from layers import Layer, comp, layer_of, ease_out, ease_io, clamp01
import voice as V

FPS = 30
BG, ACC, INK = CRAIE, ROSE, ENCRE
RED = "#DC3327"

T_INTRO, T_PAIR_MIN, T_RECAP, T_CTA = 3.2, 4.6, 5.0, 5.4
FR_IN, FA_IN, IN_DUR = 0.15, 0.45, 0.5
VOICE_AT = 0.27              # voice starts while the French line is fading in
MARK_IN, MARK_DUR = 1.0, 0.45
OUT_DUR = 0.45
RISE = 26
NBSP, THIN = " ", " "


# ------------------------------------------------------------------ helpers
def fr_typo(s):
    """French spacing before ! ? ; : as a thin space our wrapper never breaks."""
    return re.sub(r"\s+([!?;:])", THIN + r"\1", s)


def protect_key(s, key):
    if not key:
        return s, key
    k2 = key.replace(" ", NBSP)
    return s.replace(key, k2), k2


class CropLayer(Layer):
    def __init__(self, rgba, x, y):
        a = rgba[..., 3]
        self.empty = False
        self.x, self.y = x, y
        self.h, self.w = a.shape
        self.P = np.pad(np.dstack([rgba[..., :3] * a[..., None], a]), ((1, 1), (1, 1), (0, 0)))


def crop_of(draw_fn):
    """Draw on a canvas, return (PIL RGBA crop, bbox)."""
    cv = Canvas()
    draw_fn(cv)
    img = cv.out()
    bb = img.getbbox()
    return img.crop(bb), bb


def comp_scaled(frame, crop, bb, s, op, rot=0.0, dy=0.0):
    if op <= 0.002 or s <= 0.01:
        return
    im = crop
    if rot:
        im = im.rotate(rot, resample=Image.BICUBIC, expand=True)
    nw, nh = max(1, round(im.size[0] * s)), max(1, round(im.size[1] * s))
    im = im.resize((nw, nh), Image.LANCZOS)
    cx, cy = (bb[0] + bb[2]) / 2, (bb[1] + bb[3]) / 2
    x, y = cx - nw / 2, cy - nh / 2 + dy
    arr = np.asarray(im, dtype=np.float32) / 255.0
    L = CropLayer(arr, int(math.floor(x)), int(math.floor(y)))
    comp(frame, L, op, dx=x - math.floor(x), dy=y - math.floor(y))


def sparkle_pts(cx, cy, R, p=2.5, n=120):
    pts = []
    for k in range(n):
        t = 2 * math.pi * k / n
        c, s = math.cos(t), math.sin(t)
        pts.append((cx + R * math.copysign(abs(c) ** p, c), cy + R * math.copysign(abs(s) ** p, s)))
    return pts


# ------------------------------------------------------------------ layers
def fa_rich_center(cv, y, text, accent, font, ink, accent_col):
    """Centered Persian line with one word in another colour (segments drawn right to left)."""
    xr = 540 + tlen(font, text) / 2
    if not accent or accent not in text:
        cv.text(xr, y, text, font, ink, "rs")
        return
    i = text.index(accent)
    segs = [(text[:i], ink), (accent, accent_col), (text[i + len(accent):], ink)]
    x = xr
    for seg, c in segs:
        if seg:
            cv.text(x, y, seg, font, c, "rs")
            x -= tlen(font, seg)


LABEL_Y = {None: 318, "segments": 336, "stepper": 390, "counter": 398}
FA_DIGITS = "۰۱۲۳۴۵۶۷۸۹"


def fa_num(k):
    return "".join(FA_DIGITS[int(c)] for c in str(k))


def title_layer(P):
    """Topic title, drawn at y 318; moved down under the progress bar while it shows."""
    def d(cv):
        cv.spaced(540, 318, P["topic_fr"].upper(), F("playfair-label", 25), col(INK, 0.78), 0.22, "center")
        cv.text(540, 366, P["topic_fa"], F("peyda-regular", 28), col(INK, 0.6), "ms")
    return layer_of(d)


def handle_layer(P):
    return layer_of(lambda cv: cv.text(540, 1448, P["handle"], F("playfair", 27), col(INK, 0.6), "ms"))


def title_state(P, segs, t):
    """(alpha, dy). With a progress bar: hidden during the hook, fades in with the bar,
    then slides up to its normal place as the bar leaves at the recap."""
    shift = LABEL_Y[P.get("progress")] - 318
    if not P.get("progress"):
        return 1.0, 0.0
    first = next(s["t"] for s in segs if s["kind"] == "pair")
    recap_t = next(s["t"] for s in segs if s["kind"] == "recap")
    alpha = ease_out((t - first) / 0.4)
    dy = shift * (1 - ease_io((t - recap_t) / 0.55))
    return alpha, dy


def intro_layers(P):
    h1, h2 = P["hook"]
    s1 = 76
    while s1 > 52 and tlen(F("peyda-extrabold", s1), h1) > 900:
        s1 -= 2
    s2 = 62
    while s2 > 44 and tlen(F("peyda-bold", s2), h2) + (92 if P.get("hook_sparkle") else 0) > 900:
        s2 -= 2
    f1, f2 = F("peyda-extrabold", s1), F("peyda-bold", s2)
    w2 = tlen(f2, h2)
    spark_w = 70 if P.get("hook_sparkle") else 0
    total2 = w2 + (22 + spark_w if spark_w else 0)
    x_right2 = 540 + total2 / 2
    y1, y2 = 860, 975

    L1 = layer_of(lambda cv: fa_rich_center(cv, y1, h1, P.get("hook_accent"), f1, col(INK), col(RED)))
    L2 = layer_of(lambda cv: cv.text(x_right2, y2, h2, f2, col(INK, 0.88), "rs"))
    spark = None
    if spark_w:
        sx = x_right2 - w2 - 22 - spark_w / 2
        sy = y2 - 24

        def d(cv):
            cv.polygon(sparkle_pts(sx - 6, sy + 8, 24), col(INK))
            cv.polygon(sparkle_pts(sx + 22, sy - 20, 12), col(INK))
            cv.polygon(sparkle_pts(sx - 26, sy - 22, 7.5), col(INK))
        spark = crop_of(d)
    return dict(h1=L1, h2=L2, spark=spark)


def pair_layers(fr, fa, key):
    fr = fr_typo(fr)
    fr, key = protect_key(fr, key)
    try:                                   # prefer two lines while the text stays large
        f, s, lines = fit(fr, "playfair", 86, 880, 2, min_size=70)
    except ValueError:
        f, s, lines = fit(fr, "playfair", 86, 880, 4)
    lh = s * 1.16
    fa_f, fa_s, fa_lines = fit(fa, "peyda-medium", 58, 900, 3)
    cap = 0.71 * s
    gap = 100
    fa_lh = fa_s * 1.6
    block = cap + lh * (len(lines) - 1) + gap + (len(fa_lines) - 1) * fa_lh
    b0 = 890 - block / 2 + cap
    fa_b0 = b0 + lh * (len(lines) - 1) + gap
    fi = F("playfair-i", s)
    spans = []

    def d_fr(cv):
        for i, line in enumerate(lines):
            y = b0 + i * lh
            sp = rich_line(cv, 540, y, line, key, f, fi, col(INK), col(INK), "center")
            if sp:
                spans.append((sp, y))

    L_fr = layer_of(d_fr)

    def d_mark(cv):
        for (x0, x1), y in spans:
            pad = 0.08 * s
            cv.rrect(x0 - pad, y - 0.30 * s, x1 + pad, y + 0.10 * s, 0.12 * s, fill=col(ACC))

    L_mark = layer_of(d_mark)

    def d_fa(cv):
        for i, line in enumerate(fa_lines):
            cv.text(540, fa_b0 + i * fa_lh, line, fa_f, col(INK, 0.86), "ms")

    return dict(fr=L_fr, fa=layer_of(d_fa), mark=L_mark)


def recap_layers(P):
    n = len(P["pairs"])
    top = 430
    step = min(165, 890 / n)
    k = step / 165                      # rows shrink a little when there are many sentences
    rows = []
    for i, (fr, fa, key) in enumerate(P["pairs"]):
        y0 = top + i * step
        fr2 = fr_typo(fr)
        fr2, k2 = protect_key(fr2, key)

        def d(cv, i=i, fr2=fr2, fa=fa, k2=k2, y0=y0):
            yb = y0 + 52 * k
            cv.spaced(80, yb - 1, f"{i + 1:02d}", F("playfair-label", 22), col(RED, 0.9), 0.08)
            size = max(36, round(46 * k))
            while size > 30 and tlen(F("playfair", size), fr2) > 864:
                size -= 1
            rich_line(cv, 136, yb, fr2, k2, F("playfair", size), F("playfair-i", size), col(INK), col(INK))
            fs = max(30, round(37 * k))
            while fs > 26 and tlen(F("peyda-regular", fs), fa) > 864:
                fs -= 1
            cv.text(1000, y0 + 110 * k, fa, F("peyda-regular", fs), col(INK, 0.74), "rs")
            cv.rect(80, y0 + step - 13, 1000, y0 + step - 11.5, col(INK, 0.13))

        rows.append(layer_of(d))

    def d_cue(cv):
        cf = F("peyda-semibold", 38)
        tw = tlen(cf, P["save_cue"])
        icon_w, gap = 26, 18
        total = tw + gap + icon_w
        x0 = 540 - total / 2
        y = 1380
        cv.rrect(x0 - 40, y - 50, x0 + total + 40, y + 22, 36, fill=col(ACC))
        ix0 = x0 + tw + gap
        cv.polygon([(ix0, y - 30), (ix0 + icon_w, y - 30), (ix0 + icon_w, y + 4), (ix0 + icon_w / 2, y - 6),
                    (ix0, y + 4)], col(INK))
        cv.text(x0 + tw, y, P["save_cue"], cf, col(INK), "rs")

    return dict(rows=rows, cue=layer_of(d_cue))


def cta_layers(P):
    c1, c2 = P["cta"]
    L1 = layer_of(lambda cv: cv.text(540, 760, c1, F("peyda-bold", 58), col(INK, 0.86), "ms"))
    L2 = layer_of(lambda cv: fa_rich_center(cv, 880, c2, P.get("cta_accent"), F("peyda-extrabold", 86),
                                            col(INK), col(RED)))
    L3 = layer_of(lambda cv: cv.text(540, 1172, P["cta_sub"], F("peyda-medium", 42), col(INK, 0.72), "ms"))

    uf = F("playfair", 58)
    tw = tlen(uf, P["cta_url"])
    icon, gap, padx = 46, 20, 56
    pw = padx * 2 + icon + gap + tw
    px0, py0, ph = 540 - pw / 2, 960, 124

    def d_pill(cv):
        cv.rrect(px0, py0, px0 + pw, py0 + ph, ph / 2, fill=col(ACC))
        # globe icon
        gx, gy, r = px0 + padx + icon / 2, py0 + ph / 2, icon / 2
        cv.circle(gx, gy, r, outline=col(INK), width=3.2)
        cv._op(lambda d: d.ellipse([(gx - r * 0.42) * SS, (gy - r) * SS, (gx + r * 0.42) * SS, (gy + r) * SS],
                                   outline=col(INK), width=6))
        cv.rect(gx - r, gy - 1.6, gx + r, gy + 1.6, col(INK))
        cv.text(px0 + padx + icon + gap, py0 + ph / 2 + 20, P["cta_url"], uf, col(INK))

    pill = crop_of(d_pill)
    return dict(c1=L1, c2=L2, c3=L3, pill=pill)


def shine(frame, crop, bb, prog):
    """Soft light band sweeping across the pill (masked by its alpha)."""
    if prog <= 0 or prog >= 1:
        return
    a = np.asarray(crop, dtype=np.float32)[..., 3] / 255.0
    h, w = a.shape
    xs = np.arange(w)[None, :] - 0.45 * np.arange(h)[:, None]
    pos = -0.2 * w + prog * 1.4 * w
    band = np.exp(-((xs - pos) / (0.09 * w)) ** 2) * 0.55 * math.sin(math.pi * prog)
    rgb = np.ones((h, w, 3), np.float32) * (np.array([0xF4, 0xF5, 0xF7], np.float32) / 255)
    arr = np.dstack([rgb, band * a])
    comp(frame, CropLayer(arr.astype(np.float32), bb[0], bb[1]), 1.0)


# ------------------------------------------------------------------ progress indicator
class Progress:
    """Shows which sentence we are on. Styles: segments | stepper (approved) | counter."""

    def __init__(self, P):
        self.style = P.get("progress")
        n = self.n = len(P["pairs"])
        st = self.style
        if st == "segments":
            x0, x1, y0, h, gap = 80, 872, 262, 8, 10
            w = (x1 - x0 - gap * (n - 1)) / n
            self.track, self.done, self.cur = [], [], []
            for i in range(n):
                a = x0 + i * (w + gap)
                self.track.append(layer_of(lambda cv, a=a: cv.rrect(a, y0, a + w, y0 + h, h / 2, fill=col(INK, 0.13))))
                self.done.append(layer_of(lambda cv, a=a: cv.rrect(a, y0, a + w, y0 + h, h / 2, fill=col(INK))))
                self.cur.append(layer_of(lambda cv, a=a: cv.rrect(a, y0, a + w, y0 + h, h / 2, fill=col(RED))))
            self.count = [layer_of(lambda cv, k=k: (
                cv.text(1000, y0 + h + 3, f"/{n:02d}", F("playfair-label", 25), col(INK, 0.45), "rs"),
                cv.text(1000 - tlen(F("playfair-label", 25), f"/{n:02d}") - 2, y0 + h + 3, f"{k:02d}",
                        F("playfair-label", 31), col(RED), "rs"))) for k in range(1, n + 1)]
        elif st == "stepper":
            cy = 286
            sp = min(124, 840 / max(1, n - 1))
            xs = [540 - sp * (n - 1) / 2 + i * sp for i in range(n)]
            self.xs = xs
            nf = F("playfair-label", 24)
            self.lines_track = layer_of(lambda cv: cv.rect(xs[0], cy - 2, xs[-1], cy + 2, col(INK, 0.14)))
            self.lines_fill = [layer_of(lambda cv, i=i: cv.rect(xs[i], cy - 2, xs[i + 1], cy + 2, col(INK)))
                               for i in range(n - 1)]

            def circ(i, kind):
                def d(cv):
                    if kind == "todo":
                        cv.circle(xs[i], cy, 24, fill=col(BG))
                        cv.circle(xs[i], cy, 24, outline=col(INK, 0.3), width=2.4)
                        cv.text(xs[i], cy + 8.5, str(i + 1), nf, col(INK, 0.5), "ms")
                    elif kind == "done":
                        cv.circle(xs[i], cy, 24, fill=col(INK))
                        cv.text(xs[i], cy + 8.5, str(i + 1), nf, col(BG), "ms")
                    else:
                        cv.circle(xs[i], cy, 38, fill=col(ACC))
                        cv.circle(xs[i], cy, 29, fill=col(RED))
                        cv.text(xs[i], cy + 10, str(i + 1), F("playfair-label", 29), col(BG), "ms")
                return layer_of(d)
            self.c = {k: [circ(i, k) for i in range(n)] for k in ("todo", "done", "cur")}
            self.base = [layer_of(lambda cv, i=i: cv.circle(xs[i], cy, 29, fill=col(BG))) for i in range(n)]
        elif st == "counter":
            y = 302
            f = F("peyda-bold", 42)
            gap = tlen(f, " ") + 4

            def cnt(k):
                def d(cv):
                    words = [("جمله", INK), (fa_num(k), RED), ("از", INK), (fa_num(n), INK)]
                    total = sum(tlen(f, w) for w, _ in words) + gap * (len(words) - 1)
                    x = 540 + total / 2
                    for w, c in words:
                        cv.text(x, y, w, f, col(c, 0.9 if c == INK else 1), "rs")
                        x -= tlen(f, w) + gap
                return layer_of(d)
            self.count = [cnt(k) for k in range(1, n + 1)]
            self.track = layer_of(lambda cv: cv.rrect(80, 330, 1000, 336, 3, fill=col(INK, 0.12)))
            self.fill = layer_of(lambda cv: cv.rrect(80, 330, 1000, 336, 3, fill=col(RED)))

    def swap_count(self, frame, idx, lt, alpha):
        """Old number fades out first, then the new one fades in with a small rise (no overlap)."""
        if idx == 0:
            comp(frame, self.count[0], alpha)
            return
        out = 1 - ease_io(lt / 0.14)
        if out > 0:
            comp(frame, self.count[idx - 1], alpha * out)
        e = ease_out((lt - 0.12) / 0.3)
        comp(frame, self.count[idx], alpha * e, dy=10 * (1 - e))

    def draw(self, frame, idx, lt, frac, alpha):
        if not self.style or alpha <= 0.002:
            return
        n, st = self.n, self.style
        sw = ease_io(lt / 0.35)            # switch animation at the start of each sentence
        if st == "segments":
            for i in range(n):
                comp(frame, self.track[i], alpha)
                if i < idx:
                    comp(frame, self.done[i], alpha)
                elif i == idx:
                    L = self.cur[i]
                    xs = np.arange(L.w, dtype=np.float32)
                    comp(frame, L, alpha, xmask=np.clip(frac * L.w - xs, 0, 1))
            self.swap_count(frame, idx, lt, alpha)
        elif st == "stepper":
            comp(frame, self.lines_track, alpha)
            for i in range(n - 1):
                if i < idx - 1:
                    comp(frame, self.lines_fill[i], alpha)
                elif i == idx - 1:
                    L = self.lines_fill[i]
                    xs = np.arange(L.w, dtype=np.float32)
                    comp(frame, L, alpha, xmask=np.clip(sw * L.w - xs, 0, 1))
            for i in range(n):
                comp(frame, self.base[i], alpha)
                if i < idx - 1:
                    comp(frame, self.c["done"][i], alpha)
                elif i == idx - 1:
                    comp(frame, self.c["cur"][i], alpha * (1 - sw))
                    comp(frame, self.c["done"][i], alpha * sw)
                elif i == idx:
                    comp(frame, self.c["todo"][i], alpha * (1 - sw))
                    comp(frame, self.c["cur"][i], alpha * sw)
                else:
                    comp(frame, self.c["todo"][i], alpha)
        elif st == "counter":
            comp(frame, self.track, alpha)
            p = (idx + frac) / n
            L = self.fill
            xs = np.arange(L.w, dtype=np.float32)[::-1]          # fills right to left (RTL)
            comp(frame, L, alpha, xmask=np.clip(p * L.w - xs, 0, 1))
            self.swap_count(frame, idx, lt, alpha)


def progress_state(segs, t):
    """(idx, local time, fraction, alpha) for the progress indicator at time t."""
    pairs = [s for s in segs if s["kind"] == "pair"]
    recap_t = next(s["t"] for s in segs if s["kind"] == "recap")
    if t < pairs[0]["t"]:
        return 0, 0.0, 0.0, 0.0
    alpha = ease_out((t - pairs[0]["t"]) / 0.4) * (1 - ease_io((t - recap_t) / 0.45))
    for s in pairs:
        if s["t"] <= t < s["t"] + s["d"]:
            lt = t - s["t"]
            return s["i"], lt, clamp01(lt / s["d"]), alpha
    return len(pairs) - 1, 9.9, 1.0, alpha


# ------------------------------------------------------------------ timeline
def build_timeline(P, clip_lens):
    segs = [dict(kind="intro", t=0.0, d=T_INTRO)]
    t = T_INTRO
    for i in range(len(P["pairs"])):
        cl = clip_lens[i] if i < len(clip_lens) else 0
        d = max(T_PAIR_MIN, VOICE_AT + cl + 2.3)
        segs.append(dict(kind="pair", t=t, d=d, i=i, out=d - 0.6))
        t += d
    segs.append(dict(kind="recap", t=t, d=T_RECAP))
    t += T_RECAP
    segs.append(dict(kind="cta", t=t, d=T_CTA))
    total = t + T_CTA

    ev, vo = [], []
    ev += [(0.0, "swell"), (0.1, "pop_a"), (0.35, "pop_b"), (0.75, "chime"), (2.75, "swish")]
    for s in segs:
        t0 = s["t"]
        if s["kind"] == "pair":
            ev += [(t0, "whoosh"), (t0 + FR_IN, "pop_a"), (t0 + FA_IN, "pop_b"), (t0 + MARK_IN, "sparkle"),
                   (t0 + s["out"], "swish")]
            if s["i"] < len(clip_lens):
                vo.append(dict(t=t0 + VOICE_AT, i=s["i"]))
        elif s["kind"] == "recap":
            ev.append((t0, "whoosh"))
            for r in range(len(P["pairs"])):
                ev.append((t0 + 0.15 + r * 0.13, f"tick{r}"))
            ev += [(t0 + 1.2, "save"), (t0 + T_RECAP - 0.5, "swish")]
        elif s["kind"] == "cta":
            ev += [(t0, "whoosh"), (t0 + 0.15, "pop_a"), (t0 + 0.35, "pop_b"), (t0 + 0.7, "save"),
                   (t0 + 1.25, "tick4"), (t0 + 1.5, "sparkle")]
    return segs, total, sorted(ev), vo


def draw(frame, s, lt, LY):
    k = s["kind"]
    if k == "intro":
        L = LY["intro"]
        out = 1 - ease_io((lt - 2.75) / 0.4)
        for key, t0 in (("h1", 0.1), ("h2", 0.35)):
            e = ease_out((lt - t0) / IN_DUR)
            comp(frame, L[key], e * out, dy=RISE * (1 - e))
        if L["spark"]:
            e = ease_out((lt - 0.75) / 0.5)
            comp_scaled(frame, *L["spark"], 0.5 + 0.5 * e, e * out, rot=-25 * (1 - e))
    elif k == "pair":
        L = LY["pairs"][s["i"]]
        out = 1 - ease_io((lt - s["out"]) / OUT_DUR)
        p = ease_io((lt - MARK_IN) / MARK_DUR)
        if p > 0 and not L["mark"].empty:
            w = L["mark"].w
            xs = np.arange(w, dtype=np.float32)
            comp(frame, L["mark"], out, xmask=np.clip((p * (w + 24.0) - xs) / 24.0, 0, 1))
        e1 = ease_out((lt - FR_IN) / IN_DUR)
        comp(frame, L["fr"], e1 * out, dy=RISE * (1 - e1))
        e2 = ease_out((lt - FA_IN) / IN_DUR)
        comp(frame, L["fa"], e2 * out, dy=RISE * (1 - e2))
    elif k == "recap":
        L = LY["recap"]
        out = 1 - ease_io((lt - (T_RECAP - 0.5)) / OUT_DUR)
        for r, row in enumerate(L["rows"]):
            e = ease_out((lt - 0.15 - r * 0.13) / IN_DUR)
            comp(frame, row, e * out, dy=20 * (1 - e))
        e = ease_out((lt - 1.2) / 0.55)
        comp(frame, L["cue"], e * out, dy=16 * (1 - e))
    else:
        L = LY["cta"]
        for key, t0 in (("c1", 0.15), ("c2", 0.35)):
            e = ease_out((lt - t0) / IN_DUR)
            comp(frame, L[key], e, dy=RISE * (1 - e))
        e = ease_out((lt - 0.7) / 0.6)
        comp_scaled(frame, *L["pill"], 0.92 + 0.08 * e, e)
        if lt > 1.5:
            shine(frame, *L["pill"], (lt - 1.5) / 0.8)
        e = ease_out((lt - 1.25) / IN_DUR)
        comp(frame, L["c3"], e, dy=RISE * (1 - e))


def main():
    P = json.load(open(sys.argv[1], encoding="utf-8"))
    out_dir = sys.argv[2]
    preview = sys.argv[3] if len(sys.argv) > 3 else None
    os.makedirs(out_dir, exist_ok=True)
    voice_file = P.get("voice")
    if voice_file and not os.path.exists(voice_file):
        print(f"WARNING: voice file {voice_file} not found, rendering without voice")
        voice_file = None
    clips = V.clips(voice_file, len(P["pairs"])) if voice_file else []
    if clips and len(clips) != len(P["pairs"]):
        print(f"WARNING: {len(clips)} voice segments for {len(P['pairs'])} sentences")
    clip_lens = [len(c) / V.SR for c in clips]
    segs, total, ev, vo = build_timeline(P, clip_lens)
    json.dump(dict(total=total, events=ev, voice=vo, voice_file=voice_file,
                   clip_lens=clip_lens), open(f"{out_dir}/{P['slug']}_plan.json", "w"), indent=1)

    bg = np.empty((H, W, 3), np.float32)
    bg[:] = np.array([int(BG[i:i + 2], 16) for i in (1, 3, 5)], np.float32) / 255
    LY = dict(intro=intro_layers(P), pairs=[pair_layers(*p) for p in P["pairs"]], recap=recap_layers(P),
              cta=cta_layers(P))
    TITLE, HANDLE = title_layer(P), handle_layer(P)
    PROG = Progress(P)

    def frame_at(t):
        fr = bg.copy()
        for s in segs:
            if s["t"] <= t < s["t"] + s["d"] or (s is segs[-1] and t >= s["t"]):
                draw(fr, s, t - s["t"], LY)
                break
        comp(fr, HANDLE, 1.0)
        ta, tdy = title_state(P, segs, t)
        comp(fr, TITLE, ta, dy=tdy)
        PROG.draw(fr, *progress_state(segs, t))
        return (np.clip(fr, 0, 1) * 255 + 0.5).astype(np.uint8)

    if preview and preview.startswith("range:"):
        a, b = [float(v) for v in preview[6:].split("-")]
        path = f"{out_dir}/{P['slug']}_range.mp4"
        ff = subprocess.Popen(["ffmpeg", "-y", "-loglevel", "error", "-f", "rawvideo", "-pix_fmt", "rgb24",
                               "-s", f"{W}x{H}", "-r", str(FPS), "-i", "-", "-c:v", "libx264", "-preset", "fast",
                               "-crf", "20", "-pix_fmt", "yuv420p", "-movflags", "+faststart", path],
                              stdin=subprocess.PIPE)
        for k in range(int(round((b - a) * FPS))):
            ff.stdin.write(frame_at(a + k / FPS).tobytes())
        ff.stdin.close()
        ff.wait()
        return
    if preview:
        for ts in preview.split(","):
            Image.fromarray(frame_at(float(ts))).save(f"{out_dir}/prev_{ts}.png")
        print("total", total, "segments", [(s["kind"], round(s["t"], 2), round(s["d"], 2)) for s in segs])
        return

    n = int(round(total * FPS))
    path = f"{out_dir}/{P['slug']}_silent.mp4"
    ff = subprocess.Popen(["ffmpeg", "-y", "-loglevel", "error", "-f", "rawvideo", "-pix_fmt", "rgb24",
                           "-s", f"{W}x{H}", "-r", str(FPS), "-i", "-", "-c:v", "libx264", "-preset", "slow",
                           "-crf", "16", "-pix_fmt", "yuv420p", "-movflags", "+faststart", path],
                          stdin=subprocess.PIPE)
    for k in range(n):
        ff.stdin.write(frame_at(k / FPS).tobytes())
        if k % 150 == 0:
            print(f"frame {k}/{n}", flush=True)
    ff.stdin.close()
    ff.wait()
    print("done", path, total)


if __name__ == "__main__":
    main()
````
<!-- END FILE -->

## engine/reel_audio.py

<!-- FILE: engine/reel_audio.py -->
````python
"""Audio for a reel: voice clips placed on text timing + the approved SFX and music bed.

python3 reel_audio.py out_dir/<slug>_plan.json out_dir/<slug>_mix.wav
"""
import json
import math
import sys

import numpy as np
import soundfile as sf
from scipy.signal import lfilter
from pedalboard import Pedalboard, HighpassFilter, Compressor, LowpassFilter

import audio6 as A
import voice as V

SR = A.SR
VOICE_LUFS = -12.0      # Oct 21: voice raised (was -15) so it stands out more


def follower(x, hold=0.3, smooth=0.08):
    """0..1 voice-activity envelope: RMS gate, widened and softened."""
    from scipy.ndimage import maximum_filter1d, uniform_filter1d
    w = int(0.02 * SR)
    rms = np.sqrt(uniform_filter1d(x ** 2, w) + 1e-12)
    act = (rms > np.max(rms) * 0.06).astype(np.float64)
    act = maximum_filter1d(act, int(hold * SR))
    return np.clip(uniform_filter1d(act, int(smooth * SR)), 0, 1)


def main():
    plan = json.load(open(sys.argv[1]))
    out = sys.argv[2]
    total = plan["total"]
    n = int(round(total * SR))

    sfx = A.build_sfx(plan["events"], total)[:, :n]
    music = A.build_music(total)[:, :n]

    vo = np.zeros(n)
    if plan.get("voice_file"):
        clips = V.clips(plan["voice_file"], len(plan["voice"]))
        for p in plan["voice"]:
            c = clips[p["i"]]
            i0 = int(round(p["t"] * SR))
            m = min(len(c), n - i0)
            vo[i0:i0 + m] += c[:m]
        vo = Pedalboard([HighpassFilter(75), Compressor(threshold_db=-22, ratio=2.2, attack_ms=6, release_ms=120),
                         LowpassFilter(15000)])(vo[None, :].astype(np.float32), SR)[0].astype(np.float64)

    music = A.to_lufs(music, -26.5)
    sfx = A.to_lufs(sfx, -15.0)
    if np.any(vo):
        vo = A.to_lufs(np.vstack([vo, vo]), VOICE_LUFS)
        act = follower(vo[0])
        music = music * (1 - 0.5 * act)[None, :]     # about -6 dB under the voice
        sfx = sfx * (1 - 0.4 * act)[None, :]         # about -4.5 dB under the voice
    else:
        vo = np.zeros((2, n))
    full = A.peak_limit(music + sfx + vo, -1.0)
    sf.write(out, full.T, SR, subtype="PCM_24")
    print("voice %.1f | music %.1f | sfx %.1f | full %.1f LUFS | peak %.1f dBFS" % (
        A.loud(vo) if np.any(vo) else -99, A.loud(music), A.loud(sfx), A.loud(full),
        20 * np.log10(np.max(np.abs(full)))))


if __name__ == "__main__":
    main()
````
<!-- END FILE -->

## engine/voice.py

<!-- FILE: engine/voice.py -->
````python
"""Split a voice recording into sentence clips using an energy envelope."""
import subprocess
import numpy as np

SR = 48000


def load(path):
    raw = subprocess.run(["ffmpeg", "-v", "error", "-i", path, "-f", "f32le", "-ac", "1", "-ar", str(SR), "-"],
                         capture_output=True, check=True).stdout
    return np.frombuffer(raw, np.float32).astype(np.float64)


def segments(a, thresh_db=-48, merge_gap=0.45, min_len=0.12, hop=0.01):
    w = int(hop * SR)
    n = len(a) // w
    rms = np.sqrt((a[:n * w].reshape(n, w) ** 2).mean(1) + 1e-12)
    act = 20 * np.log10(rms) > thresh_db
    segs, i = [], 0
    while i < n:
        if act[i]:
            j = i
            while j < n and act[j]:
                j += 1
            segs.append([i * hop, j * hop])
            i = j
        else:
            i += 1
    merged = []
    for s in segs:
        if merged and s[0] - merged[-1][1] < merge_gap:
            merged[-1][1] = s[1]
        else:
            merged.append(s)
    return [m for m in merged if m[1] - m[0] > min_len]


def segments_n(a, n, thresh_db=-48, hop=0.01):
    """Exactly n segments: start from every voiced run, then keep merging the
    smallest pause until n remain (sentence pauses are the longest ones)."""
    segs = segments(a, thresh_db, merge_gap=0.0, min_len=0.0, hop=hop)
    while len(segs) > n:
        gaps = [segs[i + 1][0] - segs[i][1] for i in range(len(segs) - 1)]
        k = int(np.argmin(gaps))
        segs[k] = [segs[k][0], segs[k + 1][1]]
        del segs[k + 1]
    return segs


def clips(path, n=None, pre=0.05, post=0.14):
    """Return list of mono float arrays (48 kHz), one per sentence.
    With n given, the recording is cut into exactly n sentences."""
    a = load(path)
    out = []
    segs = segments_n(a, n) if n else segments(a)
    for s, e in segs:
        i0 = max(0, int((s - pre) * SR))
        i1 = min(len(a), int((e + post) * SR))
        c = a[i0:i1].copy()
        fi, fo = int(0.008 * SR), int(0.04 * SR)
        c[:fi] *= np.linspace(0, 1, fi)
        c[-fo:] *= np.linspace(1, 0, fo)
        out.append(c)
    return out
````
<!-- END FILE -->

## engine/layers.py

<!-- FILE: engine/layers.py -->
````python
"""Layer compositing and easing used by the reel renderer.

A Layer is a premultiplied RGBA crop of a full 1080x1920 drawing. comp() blends it onto a
float32 frame with opacity, sub-pixel offset and an optional left-to-right wipe mask.
"""
import math

import numpy as np

from designs import Canvas, W, H


def clamp01(x):
    return max(0.0, min(1.0, x))


def ease_out(t):
    t = clamp01(t)
    return 1 - (1 - t) ** 3


def ease_io(t):
    t = clamp01(t)
    return 0.5 - 0.5 * math.cos(math.pi * t)


class Layer:
    def __init__(self, img):
        bb = img.getbbox()
        self.empty = bb is None
        if self.empty:
            return
        arr = np.asarray(img.crop(bb), dtype=np.float32) / 255.0
        a = arr[..., 3]
        rgbp = arr[..., :3] * a[..., None]
        self.x, self.y = bb[0], bb[1]
        self.h, self.w = a.shape
        self.P = np.pad(np.dstack([rgbp, a]), ((1, 1), (1, 1), (0, 0)))   # premultiplied RGBA, padded


def comp(frame, L, op, dx=0.0, dy=0.0, xmask=None):
    """Composite layer L onto frame (float32 HxWx3) with opacity and sub-pixel offset.
    xmask: optional 1-D array (len L.w) multiplying alpha per column (wipe)."""
    if L.empty or op <= 0.002:
        return
    P = L.P
    if xmask is not None:
        P = P.copy()
        m = np.pad(xmask.astype(np.float32), (1, 1))
        P *= m[None, :, None]
    ix, fx = math.floor(dx), dx - math.floor(dx)
    iy, fy = math.floor(dy), dy - math.floor(dy)
    h, w = L.h, L.w
    S = (1 - fy) * P[1:h + 2] + fy * P[0:h + 1]          # (h+1, w+2)
    S = (1 - fx) * S[:, 1:w + 2] + fx * S[:, 0:w + 1]    # (h+1, w+1)
    S = S * op
    x0, y0 = L.x + ix, L.y + iy
    x1, y1 = x0 + S.shape[1], y0 + S.shape[0]
    cx0, cy0, cx1, cy1 = max(0, x0), max(0, y0), min(W, x1), min(H, y1)
    if cx0 >= cx1 or cy0 >= cy1:
        return
    S = S[cy0 - y0:cy1 - y0, cx0 - x0:cx1 - x0]
    reg = frame[cy0:cy1, cx0:cx1]
    reg *= (1 - S[..., 3:4])
    reg += S[..., :3]


def layer_of(draw_fn):
    cv = Canvas()
    draw_fn(cv)
    return Layer(cv.out())
````
<!-- END FILE -->

## engine/designs.py

<!-- FILE: engine/designs.py -->
````python
"""Six design directions for Zandi Academy FR/FA sentence videos.

Each design is a class with:
  layout(c)        -> dict of computed positions
  background(c, L) -> static layer (drawn on Canvas)
  french(c, L)     -> French layer
  persian(c, L)    -> Persian layer
  extra(c, L)      -> optional extra layer (key word gloss etc.)
All coordinates are in 1080x1920 units; Canvas renders at 2x and downsamples.
Persian text: Pillow raqm, raw logical text, direction rtl, language fa.
"""
import os
import re
import math
from PIL import Image, ImageDraw, ImageFont, ImageFilter

HERE = os.path.dirname(os.path.abspath(__file__))
W, H, SS = 1080, 1920, 2

ENCRE, NUIT, ROUGE, ROSE, CRAIE = "#1D2E5C", "#0E1B3A", "#DC3327", "#F9DDE2", "#F4F5F7"
CREAM = "#F3EDE3"
PAPER = "#FFFDF8"
CARD_CREAM = "#F7F2E8"

FONT_FILES = {
    "fraunces": "static/Fraunces-Display.ttf",
    "fraunces-i": "static/Fraunces-DisplayItalic.ttf",
    "fraunces-label": "static/Fraunces-Label.ttf",
    "fraunces-small": "static/Fraunces-Small.ttf",
    "news": "static/Newsreader-Display.ttf",
    "news-i": "static/Newsreader-DisplayItalic.ttf",
    "news-label": "static/Newsreader-Label.ttf",
    "news-small": "static/Newsreader-Small.ttf",
    "news-small-i": "static/Newsreader-SmallItalic.ttf",
    "brico": "static/Bricolage-Display.ttf",
    "brico-m": "static/Bricolage-Medium.ttf",
    "brico-label": "static/Bricolage-Label.ttf",
    "playfair": "static/Playfair-SemiBold.ttf",
    "playfair-i": "static/Playfair-Italic.ttf",
    "playfair-label": "static/Playfair-Label.ttf",
    "instrument": "static/InstrumentSerif-Regular.ttf",
    "instrument-i": "static/InstrumentSerif-Italic.ttf",
    "young": "static/YoungSerif-Regular.ttf",
}
for wname in ["Thin", "ExtraLight", "Light", "Regular", "Medium", "SemiBold", "Bold", "ExtraBold", "Black"]:
    FONT_FILES["peyda-" + wname.lower()] = f"Peyda-{wname}.ttf"

_cache = {}


def F(name, size):
    key = (name, size)
    if key not in _cache:
        _cache[key] = ImageFont.truetype(os.path.join(HERE, "fonts", FONT_FILES[name]), int(round(size * SS)),
                                         layout_engine=ImageFont.Layout.RAQM)
    return _cache[key]


def hex_rgb(h):
    h = h.lstrip("#")
    return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4))


def col(c, a=1.0):
    return hex_rgb(c) + (int(round(255 * a)),)


def is_fa(font):
    return "Peyda" in font.path


def tlen(font, s):
    """Advance width in 1x units."""
    if is_fa(font):
        return font.getlength(s, direction="rtl", language="fa") / SS
    return font.getlength(s, language="fr") / SS


class Canvas:
    def __init__(self, fill=None):
        self.img = Image.new("RGBA", (W * SS, H * SS), col(fill) if fill else (0, 0, 0, 0))
        self._tmp = Image.new("RGBA", self.img.size, (0, 0, 0, 0))

    def _op(self, fn):
        """Draw on a scratch layer, then alpha-composite (real blending)."""
        fn(ImageDraw.Draw(self._tmp))
        bb = self._tmp.getbbox()
        if bb:
            self.img.alpha_composite(self._tmp.crop(bb), dest=bb[:2])
            self._tmp.paste((0, 0, 0, 0), bb)

    def S(self, *v):
        return [x * SS for x in v]

    def rect(self, x0, y0, x1, y1, fill):
        self._op(lambda d: d.rectangle(self.S(x0, y0, x1, y1), fill=fill))

    def rrect(self, x0, y0, x1, y1, r, fill=None, outline=None, width=1):
        self._op(lambda d: d.rounded_rectangle(self.S(x0, y0, x1, y1), r * SS, fill=fill, outline=outline,
                                               width=int(width * SS)))

    def line(self, pts, fill, width):
        self._op(lambda d: d.line([(x * SS, y * SS) for x, y in pts], fill=fill, width=int(round(width * SS)),
                                  joint="curve"))

    def polygon(self, pts, fill):
        self._op(lambda d: d.polygon([(x * SS, y * SS) for x, y in pts], fill=fill))

    def circle(self, cx, cy, r, fill=None, outline=None, width=1):
        self._op(lambda d: d.ellipse(self.S(cx - r, cy - r, cx + r, cy + r), fill=fill, outline=outline,
                                     width=int(width * SS)))

    def text(self, x, y, s, font, fill, anchor="ls"):
        if is_fa(font):
            self._op(lambda d: d.text((x * SS, y * SS), s, font=font, fill=fill, anchor=anchor, direction="rtl",
                                      language="fa"))
        else:
            self._op(lambda d: d.text((x * SS, y * SS), s, font=font, fill=fill, anchor=anchor, language="fr"))

    def spaced(self, x, y, s, font, fill, track_em=0.18, align="left"):
        """Letter-spaced Latin caps. Returns width."""
        tr = track_em * font.size / SS
        ws = [tlen(font, ch) for ch in s]
        total = sum(ws) + tr * (len(s) - 1)
        if align == "center":
            x -= total / 2
        elif align == "right":
            x -= total
        for ch, w in zip(s, ws):
            self.text(x, y, ch, font, fill)
            x += w + tr
        return total

    def blur_shadow(self, x0, y0, x1, y1, r, fill, blur, dy):
        sh = Image.new("RGBA", self.img.size, (0, 0, 0, 0))
        ImageDraw.Draw(sh).rounded_rectangle(self.S(x0, y0 + dy, x1, y1 + dy), r * SS, fill=fill)
        sh = sh.filter(ImageFilter.GaussianBlur(blur * SS))
        self.img.alpha_composite(sh)

    def out(self):
        return self.img.resize((W, H), Image.LANCZOS)


# ------------------------------------------------------------------ text tools
def wrap(text, font, max_w, max_lines=4, sep=" "):
    words = text.split(sep)
    meas = lambda s: tlen(font, s)
    if meas(text) <= max_w:
        return [text]
    best = None
    n = len(words)
    for k in range(2, max_lines + 1):
        def rec(start, left, acc):
            nonlocal best
            if left == 1:
                line = sep.join(words[start:])
                if not line or meas(line) > max_w:
                    return
                lines = acc + [line]
                ws = [meas(l) for l in lines]
                score = max(ws) - min(ws)
                for l in lines[:-1]:
                    if re.search(r"[,;:.!?،؛]$", l):
                        score -= 300
                    if len(l.split(sep)[-1]) <= 2:      # avoid orphan short words at line end
                        score += 120
                if best is None or score < best[0]:
                    best = (score, lines)
                return
            for end in range(start + 1, n - left + 2):
                line = sep.join(words[start:end])
                if meas(line) > max_w:
                    break
                rec(end, left - 1, acc + [line])
        rec(0, k, [])
        if best:
            return best[1]
    return None


def _punct_breaks(lines):
    return all(re.search(r"[,;:.!?،؛]$", l) for l in lines[:-1])


def fit(text, font_name, size, max_w, max_lines=4, min_size=40):
    """Largest size that fits; if a slightly smaller size (down to 86%) lets every
    line break fall on punctuation, prefer that."""
    first = None
    s = size
    while s >= min_size:
        f = F(font_name, s)
        lines = wrap(text, f, max_w, max_lines)
        if lines:
            first = (f, s, lines)
            break
        s -= 2
    if first is None:
        raise ValueError("does not fit: " + text)
    if len(first[2]) == 1 or _punct_breaks(first[2]):
        return first
    s2 = first[1] - 2
    while s2 >= first[1] * 0.86:
        f = F(font_name, s2)
        lines = wrap(text, f, max_w, len(first[2]))
        if lines and _punct_breaks(lines):
            return (f, s2, lines)
        s2 -= 2
    return first


def split_key(line, key):
    if not key:
        return [(line, False)]
    m = re.search(r"(?<!\w)" + re.escape(key) + r"(?!\w)", line)
    if not m:
        return [(line, False)]
    out = []
    if m.start():
        out.append((line[:m.start()], False))
    out.append((line[m.start():m.end()], True))
    if m.end() < len(line):
        out.append((line[m.end():], False))
    return out


def rich_line(cv, x, y, line, key, font, key_font, fill, key_fill, align="left"):
    """Draw a French line with the key word in another font/colour.
    Returns (x0, x1) span of the key word if present, else None."""
    segs = split_key(line, key)
    widths = [tlen(key_font if k else font, s) for s, k in segs]
    total = sum(widths)
    if align == "center":
        x -= total / 2
    elif align == "right":
        x -= total
    span = None
    for (s, k), w in zip(segs, widths):
        if cv is not None:
            cv.text(x, y, s, key_font if k else font, key_fill if k else fill)
        if k:
            span = (x, x + w)
        x += w
    return span


def pen_underline(cv, x0, x1, y, color, width=6, sag=7):
    pts = []
    for i in range(41):
        t = i / 40
        x = x0 + (x1 - x0) * t
        yy = y + sag * 4 * t * (1 - t) - 3 * t   # gentle arc, slight upward finish
        pts.append((x, yy))
    cv.line(pts, color, width)
    for (px, py) in (pts[0], pts[-1]):
        cv.circle(px, py, width / 2, fill=color)


# ------------------------------------------------------------------ designs
class Design:
    key = ""
    title = ""

    def render(self, c):
        L = self.layout(c)
        base = self.background(c, L)
        layers = [self.french(c, L), self.persian(c, L), self.extra(c, L)]
        out = base.copy()
        for lay in layers:
            if lay is not None:
                out.alpha_composite(lay)
        return out.convert("RGB")

    def extra(self, c, L):
        return None


class Editorial(Design):
    key, title = "1_editorial", "Éditorial"
    BG, INK, ACC = CREAM, ENCRE, ROUGE

    def layout(self, c):
        f, s, lines = fit(c["fr"], "fraunces", 110, 905, 4)
        lh = s * 1.04
        fa_f, fa_s, fa_lines = fit(c["fa"], "peyda-medium", 60, 920, 3)
        cap = 0.70 * s
        rule_gap, fa_gap = 66, 104
        block = cap + lh * (len(lines) - 1) + rule_gap + fa_gap + 0.4 * fa_s + (len(fa_lines) - 1) * fa_s * 1.6
        top = 880 - block / 2
        b0 = top + cap
        last = b0 + lh * (len(lines) - 1)
        return dict(f=f, s=s, lines=lines, lh=lh, b0=b0, rule_y=last + rule_gap,
                    fa_f=fa_f, fa_lines=fa_lines, fa_b0=last + rule_gap + fa_gap, fa_lh=fa_s * 1.6)

    def background(self, c, L):
        cv = Canvas(self.BG)
        lab = F("fraunces-label", 25)
        cv.spaced(80, 318, c["topic_fr"].upper(), lab, col(self.ACC), 0.2)
        cv.text(1000, 320, c["topic_fa"], F("peyda-medium", 30), col(self.INK, 0.7), "rs")
        cv.rect(80, 350, 1000, 351.5, col(self.INK, 0.22))
        cv.rect(80, 1398, 1000, 1399.5, col(self.INK, 0.22))
        cv.text(80, 1448, c["handle"], F("fraunces-small", 27), col(self.INK, 0.65))
        cv.spaced(1000, 1448, f"{c['idx']:02d} / {c['total']:02d}", lab, col(self.INK, 0.65), 0.1, "right")
        return cv.out()

    def french(self, c, L):
        cv = Canvas()
        cv.text(80, L["b0"] - L["s"] * 0.95, "«", F("fraunces-i", 150), col(self.ACC))
        for i, line in enumerate(L["lines"]):
            rich_line(cv, 80, L["b0"] + i * L["lh"], line, c.get("key_fr"), L["f"], F("fraunces-i", L["s"]),
                      col(self.INK), col(self.ACC))
        return cv.out()

    def persian(self, c, L):
        cv = Canvas()
        cv.rrect(944, L["rule_y"] - 2, 1000, L["rule_y"] + 2, 2, fill=col(self.ACC))
        for i, line in enumerate(L["fa_lines"]):
            cv.text(1000, L["fa_b0"] + i * L["fa_lh"], line, L["fa_f"], col(self.INK, 0.86), "rs")
        return cv.out()


class Carnet(Design):
    """French school notebook (Seyès ruling) with a red-pen underline."""
    key, title = "2_carnet", "Carnet"
    BG, INK, ACC = PAPER, ENCRE, ROUGE
    U = 56          # big square
    MARGIN = 176

    def gy(self, k):
        return 28 + k * self.U   # main horizontal lines

    def layout(self, c):
        f, s, lines = fit(c["fr"], "young", 80, 1000 - 206, 4)
        lh = 2 * self.U
        fa_f, fa_s, fa_lines = fit(c["fa"], "peyda-medium", 58, 1000 - 206, 3)
        n = len(lines) + 1 + len(fa_lines)
        # pick a starting main line so the block sits around the middle
        mid_k = round((900 - 28) / self.U)
        start_k = mid_k - n + 1      # each row uses 2 squares
        b0 = self.gy(start_k)
        fa_b0 = b0 + lh * len(lines)
        return dict(f=f, s=s, lines=lines, lh=lh, b0=b0, fa_f=fa_f, fa_lines=fa_lines, fa_b0=fa_b0)

    def background(self, c, L):
        cv = Canvas(self.BG)
        U = self.U
        # Seyès ruling
        y = 28 - U
        while y < H + U:
            for j in range(1, 4):
                cv.rect(0, y + j * U / 4, W, y + j * U / 4 + 1, col(self.INK, 0.06))
            cv.rect(0, y + U, W, y + U + 1.6, col(self.INK, 0.14))
            y += U
        x = self.MARGIN + U
        while x < W:
            cv.rect(x, 0, x + 1.2, H, col(self.INK, 0.07))
            x += U
        cv.rect(self.MARGIN, 0, self.MARGIN + 3, H, col(self.ACC, 0.8))
        # title, like a school notebook heading
        ty = self.gy(6)
        tf = F("young", 46)
        tw = tlen(tf, c["topic_fr"])
        cv.text(206, ty, c["topic_fr"], tf, col(self.INK))
        cv.rect(206, ty + 12, 206 + tw, ty + 14.5, col(self.ACC))
        cv.rect(206, ty + 19, 206 + tw, ty + 21.5, col(self.ACC))
        cv.text(1000, ty, c["topic_fa"], F("peyda-medium", 34), col(self.INK, 0.6), "rs")
        cv.text(206, self.gy(25), c["handle"], F("young", 26), col(self.INK, 0.55))
        return cv.out()

    def french(self, c, L):
        cv = Canvas()
        cv.text(self.MARGIN - 18, L["b0"], f"{c['idx']}.", F("young", 44), col(self.ACC), "rs")
        for i, line in enumerate(L["lines"]):
            span = rich_line(cv, 206, L["b0"] + i * L["lh"], line, c.get("key_fr"), L["f"], L["f"],
                             col(self.INK), col(self.INK))
            if span:
                pen_underline(cv, span[0] - 4, span[1] + 6, L["b0"] + i * L["lh"] + 17, col(self.ACC), 6, 7)
        return cv.out()

    def persian(self, c, L):
        cv = Canvas()
        for i, line in enumerate(L["fa_lines"]):
            cv.text(1000, L["fa_b0"] + i * 2 * self.U, line, L["fa_f"], col(self.INK, 0.85), "rs")
        return cv.out()


class Fiche(Design):
    """Dictionary card with a key-word gloss line (dot leaders)."""
    key, title = "3_fiche", "Fiche"
    BG, CARD, INK, ACC = ENCRE, CARD_CREAM, ENCRE, ROUGE
    X0, X1, Y0, Y1 = 80, 1000, 380, 1320
    P = 68

    def layout(self, c):
        xa, xb = self.X0 + self.P, self.X1 - self.P
        f, s, lines = fit(c["fr"], "news", 88, xb - xa, 4)
        lh = s * 1.1
        fa_f, fa_s, fa_lines = fit(c["fa"], "peyda-regular", 56, xb - xa, 3)
        cap = 0.68 * s
        gap = 116
        block = cap + lh * (len(lines) - 1) + gap + (len(fa_lines) - 1) * fa_s * 1.6
        area_top, area_bot = 520, 1150
        top = (area_top + area_bot) / 2 - block / 2 + 6
        b0 = top + cap
        fa_b0 = b0 + lh * (len(lines) - 1) + gap
        return dict(xa=xa, xb=xb, f=f, s=s, lines=lines, lh=lh, b0=b0, fa_f=fa_f, fa_lines=fa_lines,
                    fa_b0=fa_b0, fa_lh=fa_s * 1.6)

    def background(self, c, L):
        cv = Canvas(self.BG)
        cv.blur_shadow(self.X0, self.Y0, self.X1, self.Y1, 30, (0, 0, 0, 90), 30, 18)
        cv.rrect(self.X0, self.Y0, self.X1, self.Y1, 30, fill=col(self.CARD))
        xa, xb = L["xa"], L["xb"]
        lab = F("news-label", 24)
        cv.spaced(xa, self.Y0 + 92, c["topic_fr"].upper(), lab, col(self.ACC), 0.2)
        cv.spaced(xb, self.Y0 + 92, f"N° {c['idx']:02d}", lab, col(self.INK, 0.55), 0.1, "right")
        cv.rect(xa, self.Y0 + 124, xb, self.Y0 + 125.5, col(self.INK, 0.2))
        # gloss header rule
        cv.rect(xa, self.Y1 - 162, xb, self.Y1 - 160.5, col(self.INK, 0.2))
        cv.text(W / 2, H - 470, c["handle"], F("news-small", 28), col(self.CARD, 0.6), "ms")
        return cv.out()

    def french(self, c, L):
        cv = Canvas()
        for i, line in enumerate(L["lines"]):
            rich_line(cv, L["xa"] - 2, L["b0"] + i * L["lh"], line, c.get("key_fr"), L["f"], F("news-i", L["s"]),
                      col(self.INK), col(self.ACC))
        return cv.out()

    def persian(self, c, L):
        cv = Canvas()
        for i, line in enumerate(L["fa_lines"]):
            cv.text(L["xb"], L["fa_b0"] + i * L["fa_lh"], line, L["fa_f"], col(self.INK, 0.85), "rs")
        return cv.out()

    def extra(self, c, L):
        if not c.get("key_fr"):
            return None
        cv = Canvas()
        xa, xb = L["xa"], L["xb"]
        y = self.Y1 - 74
        kf = F("news-i", 50)
        w = tlen(kf, c["key_fr"])
        cv.text(xa, y, c["key_fr"], kf, col(self.INK))
        x = xa + w + 14
        if c.get("gender"):
            gf = F("news-small-i", 28)
            cv.text(x, y, c["gender"], gf, col(self.ACC))
            x += tlen(gf, c["gender"]) + 18
        faf = F("peyda-semibold", 48)
        fw = tlen(faf, c["key_fa"])
        cv.text(xb, y + 2, c["key_fa"], faf, col(self.INK), "rs")
        xe = xb - fw - 18
        dx = x + 6
        while dx < xe:
            cv.circle(dx, y - 8, 2.2, fill=col(self.INK, 0.35))
            dx += 15
        return cv.out()


class Phrasebook(Design):
    """List that builds up: active sentence large, past sentences collapse into a list."""
    key, title = "4_phrasebook", "Phrasebook"
    BG, TXT, ACC = NUIT, CRAIE, ROSE
    TOP = 420
    ROW = 150

    def layout(self, c):
        hist = c.get("history", [])
        f, s, lines = fit(c["fr"], "brico", 76, 1000 - 150, 4)
        fa_f, fa_s, fa_lines = fit(c["fa"], "peyda-medium", 54, 920, 3)
        y0 = self.TOP + self.ROW * len(hist) + 40
        b0 = y0 + 0.72 * s
        lh = s * 1.12
        fa_b0 = b0 + lh * (len(lines) - 1) + 96
        return dict(hist=hist, f=f, s=s, lines=lines, lh=lh, b0=b0, fa_f=fa_f, fa_lines=fa_lines, fa_b0=fa_b0,
                    fa_lh=fa_s * 1.6)

    def header(self, cv, c):
        cv.spaced(80, 318, c["topic_fr"].upper(), F("brico-label", 25), col(self.ACC), 0.18)
        cv.text(1000, 320, c["topic_fa"], F("peyda-medium", 30), col(self.TXT, 0.7), "rs")
        cv.rect(80, 350, 1000, 351.5, col(self.TXT, 0.16))

    def row(self, cv, y, i, fr, fa):
        cv.text(80, y + 44, f"{i:02d}", F("brico-label", 24), col(self.ACC))
        f = F("brico-m", 40)
        line = fr
        while tlen(f, line) > 850 and " " in line:
            line = line.rsplit(" ", 1)[0]
        if line != fr:
            line += "…"
        cv.text(150, y + 44, line, f, col(self.TXT, 0.78))
        cv.text(1000, y + 100, fa, F("peyda-regular", 32), col(self.TXT, 0.55), "rs")
        cv.rect(80, y + self.ROW - 14, 1000, y + self.ROW - 12.5, col(self.TXT, 0.12))

    def background(self, c, L):
        cv = Canvas(self.BG)
        self.header(cv, c)
        for i, (fr, fa) in enumerate(L["hist"], start=1):
            self.row(cv, self.TOP + (i - 1) * self.ROW, i, fr, fa)
        cv.text(80, 1448, c["handle"], F("brico-m", 27), col(self.TXT, 0.5))
        cv.spaced(1000, 1448, f"{c['idx']:02d} / {c['total']:02d}", F("brico-label", 24), col(self.TXT, 0.5), 0.1,
                  "right")
        return cv.out()

    def french(self, c, L):
        cv = Canvas()
        cv.text(80, L["b0"] - 0.72 * L["s"] + 26, f"{c['idx']:02d}", F("brico-label", 26), col(self.ACC))
        for i, line in enumerate(L["lines"]):
            rich_line(cv, 150, L["b0"] + i * L["lh"], line, c.get("key_fr"), L["f"], L["f"], col(self.TXT),
                      col(self.ACC))
        return cv.out()

    def persian(self, c, L):
        cv = Canvas()
        for i, line in enumerate(L["fa_lines"]):
            cv.text(1000, L["fa_b0"] + i * L["fa_lh"], line, L["fa_f"], col(self.TXT, 0.86), "rs")
        return cv.out()

    def end_frame(self, c, pairs):
        cv = Canvas(self.BG)
        self.header(cv, c)
        for i, (fr, fa) in enumerate(pairs, start=1):
            self.row(cv, self.TOP + (i - 1) * self.ROW, i, fr, fa)
        # save cue
        y = self.TOP + len(pairs) * self.ROW + 70
        bx = 540 + 70
        cv.text(bx - 26, y + 6, "ذخیره‌اش کن", F("peyda-medium", 36), col(self.ACC), "rs")
        # bookmark icon
        x0, x1, y0, y1 = bx - 8, bx + 22, y - 32, y + 10
        cv.polygon([(x0, y0), (x1, y0), (x1, y1), ((x0 + x1) / 2, y1 - 10), (x0, y1)], col(self.ACC))
        cv.text(80, 1448, c["handle"], F("brico-m", 27), col(self.TXT, 0.5))
        return cv.out().convert("RGB")


class Split(Design):
    """Two-colour poster: French on navy, Persian on rosé."""
    key, title = "5_split", "Split"
    TOP, BOT, LIGHT = ENCRE, ROSE, CRAIE
    SPLIT = 1010

    def layout(self, c):
        f, s, lines = fit(c["fr"], "instrument", 128, 900, 4)
        lh = s * 1.0
        last = self.SPLIT - 128
        b0 = last - lh * (len(lines) - 1)
        fa_f, fa_s, fa_lines = fit(c["fa"], "peyda-semibold", 70, 900, 3)
        fa_b0 = self.SPLIT + 170
        return dict(f=f, s=s, lines=lines, lh=lh, b0=b0, fa_f=fa_f, fa_lines=fa_lines, fa_b0=fa_b0,
                    fa_lh=fa_s * 1.6)

    def background(self, c, L):
        cv = Canvas(self.BOT)
        cv.rect(0, 0, W, self.SPLIT, col(self.TOP))
        cv.spaced(80, 318, c["topic_fr"].upper(), F("instrument", 32), col(self.BOT), 0.16)
        cv.text(1000, 320, f"{c['idx']:02d}", F("instrument-i", 36), col(self.LIGHT, 0.6), "rs")
        # badge on the split
        cv.circle(540, self.SPLIT, 44, fill=col(self.LIGHT))
        cv.line([(540, self.SPLIT - 16), (540, self.SPLIT + 15)], col(self.TOP), 3.2)
        cv.line([(527, self.SPLIT + 3), (540, self.SPLIT + 16), (553, self.SPLIT + 3)], col(self.TOP), 3.2)
        cv.text(80, 1448, c["handle"], F("instrument", 32), col(self.TOP, 0.7))
        cv.text(1000, 1450, c["topic_fa"], F("peyda-medium", 30), col(self.TOP, 0.7), "rs")
        return cv.out()

    def french(self, c, L):
        cv = Canvas()
        for i, line in enumerate(L["lines"]):
            rich_line(cv, 540, L["b0"] + i * L["lh"], line, c.get("key_fr"), L["f"], F("instrument-i", L["s"]),
                      col(self.LIGHT), col(self.BOT), "center")
        return cv.out()

    def persian(self, c, L):
        cv = Canvas()
        for i, line in enumerate(L["fa_lines"]):
            cv.text(540, L["fa_b0"] + i * L["fa_lh"], line, L["fa_f"], col(self.TOP), "ms")
        return cv.out()


class BigWord(Design):
    """Key word in both languages as giant background type (rejected for reels: hurts readability)."""
    key, title = "6_bigword", "Grand mot"
    BG, BIG, INK = CRAIE, ROSE, ENCRE

    def layout(self, c):
        f, s, lines = fit(c["fr"], "playfair", 86, 880, 4)
        lh = s * 1.16
        fa_f, fa_s, fa_lines = fit(c["fa"], "peyda-medium", 58, 900, 3)
        cap = 0.71 * s
        gap = 100
        block = cap + lh * (len(lines) - 1) + gap + (len(fa_lines) - 1) * fa_s * 1.6
        top = 905 - block / 2
        b0 = top + cap
        return dict(f=f, s=s, lines=lines, lh=lh, b0=b0, fa_f=fa_f, fa_lines=fa_lines,
                    fa_b0=b0 + lh * (len(lines) - 1) + gap, fa_lh=fa_s * 1.6)

    def background(self, c, L):
        cv = Canvas()
        cv.spaced(540, 318, c["topic_fr"].upper(), F("playfair-label", 25), col(self.INK, 0.75), 0.22, "center")
        cv.text(540, 1448, c["handle"], F("playfair", 27), col(self.INK, 0.6), "ms")
        return cv.out()

    def extra(self, c, L):
        return None

    def bigwords(self, c):
        cv = Canvas()
        if c.get("key_fr"):
            cv.text(-30, 700, c["key_fr"], F("playfair-i", 430), col(self.BIG))
        if c.get("key_fa"):
            cv.text(1120, 1330, c["key_fa"], F("peyda-black", 330), col(self.BIG), "rs")
        return cv.out()

    def render(self, c):
        L = self.layout(c)
        out = Canvas(self.BG).out()
        out.alpha_composite(self.bigwords(c))
        out.alpha_composite(self.background(c, L))
        out.alpha_composite(self.french(c, L))
        out.alpha_composite(self.persian(c, L))
        return out.convert("RGB")

    def french(self, c, L):
        cv = Canvas()
        for i, line in enumerate(L["lines"]):
            rich_line(cv, 540, L["b0"] + i * L["lh"], line, c.get("key_fr"), L["f"], F("playfair-i", L["s"]),
                      col(self.INK), col(self.INK), "center")
        return cv.out()

    def persian(self, c, L):
        cv = Canvas()
        for i, line in enumerate(L["fa_lines"]):
            cv.text(540, L["fa_b0"] + i * L["fa_lh"], line, L["fa_f"], col(self.INK, 0.86), "ms")
        return cv.out()


DESIGNS = [Editorial(), Carnet(), Fiche(), Phrasebook(), Split(), BigWord()]
````
<!-- END FILE -->

## engine/audio6.py

<!-- FILE: engine/audio6.py -->
````python
"""Sound design for the sentence videos: synthesized SFX + low lo-fi music bed.

Usage (no voice): python3 audio6.py events.json out_dir
Writes out_dir/mix_full.wav (music + SFX) and out_dir/mix_sfx.wav (SFX only),
plus out_dir/music_only.wav. 48 kHz stereo.
reel_audio.py uses build_sfx / build_music / to_lufs / peak_limit from here.
"""
import json
import math
import sys

import numpy as np
from scipy.signal import lfilter, butter, sosfilt
from pedalboard import Pedalboard, Reverb, LowpassFilter, HighpassFilter, Compressor, Chorus
import pyloudnorm as pyln
import soundfile as sf

SR = 48000
rng = np.random.default_rng(7)


def t_axis(dur):
    return np.arange(int(dur * SR)) / SR


def midi(n):
    return 440.0 * 2 ** ((n - 69) / 12)


def db(x):
    return 10 ** (x / 20)


def pan_st(mono, p):
    """p in [-1, 1] -> stereo (2, n), equal power."""
    a = (p + 1) * math.pi / 4
    return np.vstack([mono * math.cos(a), mono * math.sin(a)])


def place(buf, sig, t):
    sig = sig.copy()
    k = min(sig.shape[1], int(0.012 * SR))
    sig[:, -k:] *= np.linspace(1.0, 0.0, k)[None, :]       # de-click tail
    i = int(round(t * SR))
    if i >= buf.shape[1]:
        return
    n = min(sig.shape[1], buf.shape[1] - i)
    buf[:, i:i + n] += sig[:, :n]


def bp_sweep(x, f0, f1, q=0.9, curve=1.0, block=128):
    """Time-varying RBJ band-pass, centre frequency glides f0 -> f1 (log)."""
    y = np.zeros_like(x)
    zi = np.zeros(2)
    n = len(x)
    for s in range(0, n, block):
        u = (s / max(1, n - 1)) ** curve
        fc = f0 * (f1 / f0) ** u
        w0 = 2 * math.pi * fc / SR
        alpha = math.sin(w0) / (2 * q)
        b = np.array([alpha, 0, -alpha])
        a = np.array([1 + alpha, -2 * math.cos(w0), 1 - alpha])
        b, a = b / a[0], a / a[0]
        y[s:s + block], zi = lfilter(b, a, x[s:s + block], zi=zi)
    return y


def pink(n):
    w = rng.standard_normal(n)
    b = [0.049922035, -0.095993537, 0.050612699, -0.004408786]
    a = [1, -2.494956002, 2.017265875, -0.522189400]
    return lfilter(b, a, w)


def norm_peak(x, peak_db):
    m = np.max(np.abs(x)) + 1e-9
    return x * db(peak_db) / m


def verb(x, room=0.35, wet=0.2, damp=0.5, width=1.0):
    board = Pedalboard([Reverb(room_size=room, wet_level=wet, dry_level=1.0 - wet * 0.5, damping=damp,
                               width=width)])
    return board(x.astype(np.float32), SR)


# ------------------------------------------------------------------ SFX
def sfx_whoosh(dur=0.9, f0=260, f1=2600, peak=-15, pan_from=-0.5, pan_to=0.5):
    t = t_axis(dur)
    n = len(t)
    env = np.where(t < dur * 0.42, np.sin(0.5 * math.pi * t / (dur * 0.42)) ** 2,
                   np.exp(-(t - dur * 0.42) / (dur * 0.2)))
    L = bp_sweep(pink(n), f0, f1, 0.8) * env
    R = bp_sweep(pink(n), f0 * 1.05, f1 * 0.95, 0.8) * env
    pan = np.linspace(pan_from, pan_to, n)
    a = (pan + 1) * math.pi / 4
    st = np.vstack([L * np.cos(a) * 1.2, R * np.sin(a) * 1.2])
    st = verb(np.pad(st, ((0, 0), (0, SR // 2))), 0.4, 0.18)
    return norm_peak(st, peak)


def sfx_swish(dur=0.42, peak=-19):
    t = t_axis(dur)
    n = len(t)
    env = np.where(t < 0.1, (t / 0.1) ** 2, np.exp(-(t - 0.1) / 0.07))
    x = bp_sweep(pink(n), 3200, 700, 1.1, 0.7) * env
    st = verb(np.vstack([x, bp_sweep(pink(n), 3000, 650, 1.1, 0.7) * env]), 0.3, 0.15)
    return norm_peak(st, peak)


def sfx_drop(f0=520, f1=1150, peak=-11, pan=0.0):
    """Water-drop / bubble pop: fast upward pitch glide, short body."""
    dur = 0.32
    t = t_axis(dur)
    f = f0 + (f1 - f0) * (1 - np.exp(-t / 0.018))
    ph = 2 * math.pi * np.cumsum(f) / SR
    env = (1 - np.exp(-t / 0.002)) * np.exp(-t / 0.055)
    x = np.sin(ph) * env + 0.12 * np.sin(2 * ph) * env * np.exp(-t / 0.02)
    st = pan_st(x, pan)
    st = verb(np.pad(st, ((0, 0), (0, SR // 3))), 0.25, 0.14, 0.6)
    return norm_peak(st, peak)


def bell(f, dur=0.9, decay=0.35, bright=1.0):
    t = t_axis(dur)
    env = (1 - np.exp(-t / 0.0015)) * np.exp(-t / decay)
    x = (np.sin(2 * math.pi * f * t) + 0.32 * bright * np.sin(2 * math.pi * f * 2.76 * t) * np.exp(-t / (decay * 0.5))
         + 0.12 * bright * np.sin(2 * math.pi * f * 5.4 * t) * np.exp(-t / (decay * 0.25)))
    return x * env


def sfx_sparkle(peak=-19):
    notes = [88, 91, 93, 96, 100]          # E6 G6 A6 C7 E7
    out = np.zeros((2, int(1.4 * SR)))
    for k, nmb in enumerate(notes):
        b = bell(midi(nmb), 0.9, 0.28, 0.8) * (0.75 + 0.06 * k)
        place(out, pan_st(b, -0.45 + 0.22 * k), 0.05 * k)
    # airy shimmer
    t = t_axis(0.5)
    sh = sosfilt(butter(4, 6000, "hp", fs=SR, output="sos"), rng.standard_normal(len(t))) * np.sin(math.pi * t / 0.5) ** 2 * 0.08
    place(out, np.vstack([sh, sh[::-1]]), 0.0)
    out = verb(out, 0.55, 0.3, 0.3)
    return norm_peak(out, peak)


def sfx_chime(peak=-15):
    notes = [72, 76, 79, 83, 86]           # C5 E5 G5 B5 D6
    out = np.zeros((2, int(2.4 * SR)))
    for k, nmb in enumerate(notes):
        b = bell(midi(nmb), 2.0, 0.7, 0.6)
        place(out, pan_st(b, -0.35 + 0.17 * k), 0.035 * k)
    out = verb(out, 0.6, 0.3, 0.4)
    return norm_peak(out, peak)


def sfx_swell(peak=-17):
    w = sfx_whoosh(1.1, 180, 1800, 0, -0.2, 0.2)
    return norm_peak(w, peak)


def marimba(f, peak=-14, pan=0.0):
    dur = 0.6
    t = t_axis(dur)
    env = (1 - np.exp(-t / 0.001)) * np.exp(-t / 0.16)
    x = np.sin(2 * math.pi * f * t) * env + 0.22 * np.sin(2 * math.pi * f * 4 * t) * np.exp(-t / 0.03)
    x += 0.05 * rng.standard_normal(len(t)) * np.exp(-t / 0.003)
    st = verb(pan_st(x, pan), 0.3, 0.16)
    return norm_peak(st, peak)


def sfx_save(peak=-12):
    out = np.zeros((2, int(2.2 * SR)))
    place(out, pan_st(bell(midi(79), 1.6, 0.5, 0.7), -0.15), 0.0)     # G5
    place(out, pan_st(bell(midi(84), 1.8, 0.6, 0.7), 0.15), 0.09)     # C6
    place(out, sfx_sparkle(-8) * 0.5, 0.16)
    out = verb(out, 0.5, 0.22, 0.4)
    return norm_peak(out, peak)


def build_sfx(events, total):
    buf = np.zeros((2, int((total + 2.5) * SR)))
    cache = {}
    tick_notes = [72, 74, 76, 79, 81, 84]   # C5 D5 E5 G5 A5 C6
    for t, name in events:
        if name.startswith("tick"):
            k = int(name[4:])
            sig = marimba(midi(tick_notes[k % 6]), -15, -0.3 + 0.12 * k)
        else:
            if name not in cache:
                cache[name] = {
                    "whoosh": lambda: sfx_whoosh(),
                    "swish": lambda: sfx_swish(),
                    "pop_a": lambda: sfx_drop(500, 1080, -11, -0.12),
                    "pop_b": lambda: sfx_drop(680, 1450, -12.5, 0.12),
                    "sparkle": lambda: sfx_sparkle(),
                    "chime": lambda: sfx_chime(),
                    "swell": lambda: sfx_swell(),
                    "save": lambda: sfx_save(),
                }[name]()
            sig = cache[name]
        place(buf, sig, t)
    return buf


# ------------------------------------------------------------------ music
BPM = 80
BEAT = 60 / BPM
BAR = 4 * BEAT
CHORDS = [  # (bass, voicing)  Fmaj9 / Em7 / Dm9 / Cmaj9
    (41, [53, 57, 60, 64, 67]),
    (40, [52, 55, 59, 62, 67]),
    (38, [50, 53, 57, 60, 64]),
    (36, [48, 52, 55, 59, 62]),
]


def epiano(f, dur, vel=1.0):
    """Soft FM electric piano."""
    t = t_axis(dur + 1.2)
    idx = 1.6 * np.exp(-t / 0.35) + 0.25
    mod = np.sin(2 * math.pi * f * t) * idx
    x = np.sin(2 * math.pi * f * t + mod)
    x += 0.18 * np.sin(2 * math.pi * 2 * f * t) * np.exp(-t / 0.4)
    env = (1 - np.exp(-t / 0.006)) * np.exp(-t / 1.9)
    rel = np.where(t > dur, np.exp(-(t - dur) / 0.25), 1.0)
    trem = 1 + 0.06 * np.sin(2 * math.pi * 4.2 * t)
    return x * env * rel * trem * vel


def bass_note(f, dur, vel=1.0):
    t = t_axis(dur + 0.2)
    env = (1 - np.exp(-t / 0.012)) * np.where(t > dur, np.exp(-(t - dur) / 0.06), 1.0) * np.exp(-t / 2.5)
    x = np.sin(2 * math.pi * f * t) + 0.25 * np.sin(4 * math.pi * f * t)
    return x * env * vel


def kick():
    t = t_axis(0.45)
    f = 48 + 70 * np.exp(-t / 0.035)
    ph = 2 * math.pi * np.cumsum(f) / SR
    x = np.sin(ph) * np.exp(-t / 0.22)
    x += 0.3 * rng.standard_normal(len(t)) * np.exp(-t / 0.002)
    return x


def snare():
    t = t_axis(0.35)
    n = sosfilt(butter(2, [900, 5000], "bp", fs=SR, output="sos"), rng.standard_normal(len(t)))
    x = 0.7 * n * np.exp(-t / 0.09) + 0.5 * np.sin(2 * math.pi * 185 * t) * np.exp(-t / 0.05)
    return x


def hat(v=1.0):
    t = t_axis(0.12)
    n = sosfilt(butter(4, 7000, "hp", fs=SR, output="sos"), rng.standard_normal(len(t)))
    return n * np.exp(-t / 0.028) * v


def build_music(total):
    n = int((total + 2.5) * SR)
    keys = np.zeros((2, n))
    bass = np.zeros((2, n))
    drums = np.zeros((2, n))
    nbars = int(math.ceil(total / BAR)) + 1
    for b in range(nbars):
        t0 = b * BAR
        if t0 > total + 0.5:
            break
        root, voicing = CHORDS[b % 4]
        last = t0 + BAR > total
        # keys: strum on 1, soft re-strike on the "and" of 3
        for k, m in enumerate(voicing):
            pn = -0.4 + 0.2 * k
            place(keys, pan_st(epiano(midi(m), BAR * (1.6 if last else 0.62), 0.55), pn), t0 + 0.018 * k)
            if not last:
                place(keys, pan_st(epiano(midi(m), BEAT * 1.3, 0.3), pn), t0 + 2.5 * BEAT + 0.012 * k)
        # bass
        place(bass, pan_st(bass_note(midi(root), BEAT * 1.6, 1.0), 0), t0)
        if not last:
            place(bass, pan_st(bass_note(midi(root + 7 if b % 2 else root), BEAT * 0.9, 0.8), 0), t0 + 2.5 * BEAT)
        # drums from bar 2 until the last bar
        if 1 <= b and not last:
            for beat in range(4):
                bt = t0 + beat * BEAT
                if beat in (0,):
                    place(drums, pan_st(kick(), 0), bt)
                if beat == 1:
                    place(drums, pan_st(kick() * 0.7, 0), bt + BEAT * 0.58)
                if beat in (1, 3):
                    place(drums, pan_st(snare() * 0.55, 0.05), bt)
                for e in range(2):
                    sw = 0.58 if e else 0.0
                    place(drums, pan_st(hat(0.5 if e else 0.75), 0.25), bt + sw * BEAT)
    # vinyl crackle + hiss
    crack = np.zeros(n)
    idx = rng.integers(0, n, int(total * 9))
    crack[idx] = rng.standard_normal(len(idx)) * 0.5
    crack = sosfilt(butter(2, [1500, 9000], "bp", fs=SR, output="sos"), crack)
    hiss = sosfilt(butter(2, 5000, "lp", fs=SR, output="sos"), rng.standard_normal(n)) * 0.004

    keys = Pedalboard([Chorus(rate_hz=0.6, depth=0.15, mix=0.35), LowpassFilter(3800),
                       Reverb(room_size=0.55, wet_level=0.25, dry_level=0.8, damping=0.6)])(keys.astype(np.float32), SR)
    bass = Pedalboard([LowpassFilter(320)])(bass.astype(np.float32), SR)
    drums = Pedalboard([LowpassFilter(5200), HighpassFilter(35),
                        Compressor(threshold_db=-18, ratio=3, attack_ms=8, release_ms=120)])(drums.astype(np.float32), SR)
    mix = 0.9 * keys / (np.max(np.abs(keys)) + 1e-9) + 0.55 * bass / (np.max(np.abs(bass)) + 1e-9) \
        + 0.42 * drums / (np.max(np.abs(drums)) + 1e-9)
    mix += np.vstack([crack + hiss, np.roll(crack, 997) + hiss]) * 0.6
    mix = Pedalboard([HighpassFilter(30), Compressor(threshold_db=-16, ratio=2.5, attack_ms=15, release_ms=200)])(
        mix.astype(np.float32), SR)
    # fades
    t = np.arange(n) / SR
    fade = np.clip(t / 0.8, 0, 1) * np.clip((total + 0.3 - t) / 1.6, 0, 1)
    return mix * fade


def peak_limit(x, ceiling_db=-1.0, look_ms=4.0, release_ms=90.0):
    """Look-ahead peak limiter (no make-up gain)."""
    from scipy.ndimage import minimum_filter1d, uniform_filter1d
    thr = db(ceiling_db)
    env = np.max(np.abs(x), axis=0) + 1e-12
    req = np.minimum(1.0, thr / env)
    la = max(1, int(SR * look_ms / 1000))
    g = minimum_filter1d(req, size=2 * la + 1)
    a = math.exp(-1.0 / (SR * release_ms / 1000))
    g = lfilter([1 - a], [1, -a], g - 1.0) + 1.0          # smooth recovery
    g = np.minimum(g, minimum_filter1d(req, size=2 * la + 1))
    g = uniform_filter1d(g, size=la)                      # soften attack
    return x * g[None, :]


def loud(x):
    m = pyln.Meter(SR)
    return m.integrated_loudness(x.T)


def to_lufs(x, target):
    return x * db(target - loud(x))


def main():
    ev = json.load(open(sys.argv[1]))
    out = sys.argv[2]
    total = ev["total"]
    n = int(round(total * SR))
    sfx = build_sfx(ev["events"], total)[:, :n]
    music = build_music(total)[:, :n]
    music = to_lufs(music, -26.5)          # low bed, leaves room for a voice-over
    sfx_mix = to_lufs(sfx, -15.0)
    full = peak_limit(music + sfx_mix, -1.0)
    only = peak_limit(sfx_mix, -1.0)
    sf.write(f"{out}/mix_full.wav", full.T, SR, subtype="PCM_24")
    sf.write(f"{out}/mix_sfx.wav", only.T, SR, subtype="PCM_24")
    sf.write(f"{out}/music_only.wav", music.T.astype(np.float32), SR, subtype="PCM_24")
    print("music LUFS %.1f | sfx LUFS %.1f | full LUFS %.1f | full peak %.1f dBFS" % (
        loud(music), loud(only), loud(full), 20 * np.log10(np.max(np.abs(full)))))


if __name__ == "__main__":
    main()
````
<!-- END FILE -->

## engine/make_instances.py

<!-- FILE: engine/make_instances.py -->
````python
"""Build the static font instances used by designs.py from the variable Google Fonts."""
import os
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

D, O = "fonts/dl", "fonts/static"
SPECS = {
    "Playfair-SemiBold.ttf": ("PlayfairDisplay[wght].ttf", dict(wght=600)),
    "Playfair-Italic.ttf": ("PlayfairDisplay-Italic[wght].ttf", dict(wght=500)),
    "Playfair-Label.ttf": ("PlayfairDisplay[wght].ttf", dict(wght=700)),
    "Fraunces-Display.ttf": ("Fraunces[SOFT,WONK,opsz,wght].ttf", dict(opsz=144, wght=560, SOFT=30, WONK=0)),
    "Fraunces-DisplayItalic.ttf": ("Fraunces-Italic[SOFT,WONK,opsz,wght].ttf", dict(opsz=144, wght=520, SOFT=30, WONK=1)),
    "Fraunces-Label.ttf": ("Fraunces[SOFT,WONK,opsz,wght].ttf", dict(opsz=24, wght=640, SOFT=0, WONK=0)),
    "Fraunces-Small.ttf": ("Fraunces[SOFT,WONK,opsz,wght].ttf", dict(opsz=24, wght=430, SOFT=0, WONK=0)),
    "Newsreader-Display.ttf": ("Newsreader[opsz,wght].ttf", dict(opsz=72, wght=600)),
    "Newsreader-DisplayItalic.ttf": ("Newsreader-Italic[opsz,wght].ttf", dict(opsz=72, wght=500)),
    "Newsreader-Label.ttf": ("Newsreader[opsz,wght].ttf", dict(opsz=14, wght=650)),
    "Newsreader-Small.ttf": ("Newsreader[opsz,wght].ttf", dict(opsz=14, wght=450)),
    "Newsreader-SmallItalic.ttf": ("Newsreader-Italic[opsz,wght].ttf", dict(opsz=14, wght=450)),
    "Bricolage-Display.ttf": ("BricolageGrotesque[opsz,wdth,wght].ttf", dict(opsz=96, wdth=100, wght=600)),
    "Bricolage-Medium.ttf": ("BricolageGrotesque[opsz,wdth,wght].ttf", dict(opsz=36, wdth=100, wght=500)),
    "Bricolage-Label.ttf": ("BricolageGrotesque[opsz,wdth,wght].ttf", dict(opsz=14, wdth=100, wght=650)),
}
os.makedirs(O, exist_ok=True)
for out, (src, loc) in SPECS.items():
    path = os.path.join(D, src)
    if not os.path.exists(path):
        print("skip (missing source)", out)
        continue
    inst = instancer.instantiateVariableFont(TTFont(path), loc)
    inst.save(os.path.join(O, out))
    print("ok", out)
````
<!-- END FILE -->

## engine/setup_fonts.sh

<!-- FILE: engine/setup_fonts.sh -->
````bash
#!/usr/bin/env bash
# Downloads the Latin fonts (all SIL Open Font License) and builds static instances.
# Peyda (Persian) is a licensed font: copy Shima's Peyda-*.ttf files into fonts/ by hand.
set -euo pipefail
cd "$(dirname "$0")"
mkdir -p fonts/dl fonts/static
base="https://raw.githubusercontent.com/google/fonts/main/ofl"
for p in \
  "playfairdisplay/PlayfairDisplay%5Bwght%5D.ttf" "playfairdisplay/PlayfairDisplay-Italic%5Bwght%5D.ttf" \
  "fraunces/Fraunces%5BSOFT%2CWONK%2Copsz%2Cwght%5D.ttf" "fraunces/Fraunces-Italic%5BSOFT%2CWONK%2Copsz%2Cwght%5D.ttf" \
  "newsreader/Newsreader%5Bopsz%2Cwght%5D.ttf" "newsreader/Newsreader-Italic%5Bopsz%2Cwght%5D.ttf" \
  "bricolagegrotesque/BricolageGrotesque%5Bopsz%2Cwdth%2Cwght%5D.ttf" \
  "instrumentserif/InstrumentSerif-Regular.ttf" "instrumentserif/InstrumentSerif-Italic.ttf" \
  "youngserif/YoungSerif-Regular.ttf"; do
  name=$(python3 -c "import sys,urllib.parse;print(urllib.parse.unquote(sys.argv[1].split('/')[-1]))" "$p")
  curl -sSfL -o "fonts/dl/$name" "$base/$p"
done
cp fonts/dl/InstrumentSerif-*.ttf fonts/dl/YoungSerif-Regular.ttf fonts/static/
python3 make_instances.py
````
<!-- END FILE -->

## engine/posts/oups.json

<!-- FILE: engine/posts/oups.json -->
````json
{
 "slug": "oups",
 "topic_fr": "Se corriger",
 "topic_fa": "وقتی اشتباه گفتی",
 "hook": [
  "وقتی اشتباه گفتی به فرانسوی",
  "می‌تونی این جمله‌ها رو بگی"
 ],
 "hook_accent": "فرانسوی",
 "hook_sparkle": true,
 "pairs": [
  [
   "Oups, je me suis trompé(e) !",
   "اوه، اشتباه گفتم!",
   "trompé(e)"
  ],
  [
   "Non, attendez, je voulais dire autre chose.",
   "نه نه، صبر کنید، منظورم یه چیز دیگه بود.",
   "autre chose"
  ],
  [
   "Ah non, c'est pas ce que je voulais dire !",
   "وای نه، منظورم این نبود!",
   "voulais dire"
  ],
  [
   "J'ai fait une gaffe, là !",
   "گاف دادم!",
   "gaffe"
  ],
  [
   "Excusez-moi, je me suis mal exprimé(e).",
   "ببخشید، بد گفتم.",
   "mal exprimé(e)"
  ]
 ],
 "voice": "audio_in/voice_oups.mp3",
 "save_cue": "ذخیره‌اش کن",
 "cta": [
  "برای دیدن دوره‌ها،",
  "وارد وبسایت شو"
 ],
 "cta_accent": "وبسایت",
 "cta_url": "zandiacademy.com",
 "cta_sub": "لینک داخل بایو",
 "handle": "@shima_zandi.fr",
 "progress": "stepper"
}
````
<!-- END FILE -->

## engine/posts/aide.json

<!-- FILE: engine/posts/aide.json -->
````json
{
 "slug": "aide",
 "topic_fr": "Demander de l'aide",
 "topic_fa": "وقتی کمک می‌خوای",
 "hook": [
  "وقتی کمک می‌خوای به فرانسوی",
  "اینجوری بگو"
 ],
 "hook_accent": "فرانسوی",
 "hook_sparkle": true,
 "pairs": [
  [
   "Excusez-moi, je peux vous demander quelque chose ?",
   "ببخشید، می‌تونم یه چیزی بپرسم؟",
   "demander"
  ],
  [
   "Vous pourriez me donner un coup de main ?",
   "می‌شه یه کمکی بهم بکنید؟",
   "coup de main"
  ],
  [
   "Désolé(e) de vous déranger.",
   "ببخشید مزاحم شدم.",
   "déranger"
  ],
  [
   "Ça vous dérange si je m'assois ici ?",
   "اشکال نداره اینجا بشینم؟",
   "m'assois"
  ],
  [
   "Je suis un peu perdu(e), là.",
   "یکم گم شدم.",
   "perdu(e)"
  ],
  [
   "Vous pouvez me montrer ?",
   "می‌شه نشونم بدید؟",
   "montrer"
  ],
  [
   "C'est super gentil, merci !",
   "خیلی لطف کردید، مرسی!",
   "gentil"
  ]
 ],
 "voice": "audio_in/voice_aide.mp3",
 "save_cue": "ذخیره‌اش کن",
 "cta": [
  "برای دیدن دوره‌ها،",
  "وارد وبسایت شو"
 ],
 "cta_accent": "وبسایت",
 "cta_url": "zandiacademy.com",
 "cta_sub": "لینک داخل بایو",
 "handle": "@shima_zandi.fr",
 "progress": "stepper"
}
````
<!-- END FILE -->

## engine/posts/non.json

<!-- FILE: engine/posts/non.json -->
````json
{
 "slug": "non",
 "topic_fr": "Dire non poliment",
 "topic_fa": "مؤدبانه «نه» گفتن",
 "hook": [
  "وقتی به فرانسوی",
  "مؤدبانه «نه» می‌گی"
 ],
 "hook_accent": "فرانسوی",
 "hook_sparkle": false,
 "pairs": [
  [
   "Non merci, ça va.",
   "نه ممنون، لازم نیست.",
   "ça va"
  ],
  [
   "C'est gentil, mais non merci.",
   "لطف دارید، ولی نه ممنون.",
   "gentil"
  ],
  [
   "Pas pour l'instant, merci.",
   "فعلاً نه، ممنون.",
   "pour l'instant"
  ],
  [
   "Je vais réfléchir.",
   "فکرامو می‌کنم.",
   "réfléchir"
  ],
  [
   "Une autre fois, peut-être.",
   "شاید یه وقت دیگه.",
   "autre fois"
  ],
  [
   "Je ne peux pas, désolé(e).",
   "نمی‌تونم، ببخشید.",
   "ne peux pas"
  ]
 ],
 "voice": "audio_in/voice_non.mp3",
 "save_cue": "ذخیره‌اش کن",
 "cta": [
  "برای دیدن دوره‌ها،",
  "وارد وبسایت شو"
 ],
 "cta_accent": "وبسایت",
 "cta_url": "zandiacademy.com",
 "cta_sub": "لینک داخل بایو",
 "handle": "@shima_zandi.fr",
 "progress": "stepper"
}
````
<!-- END FILE -->

## .gitignore

<!-- FILE: .gitignore -->
````text
engine/out/
engine/fonts/dl/
engine/audio_in/
__pycache__/
*.pyc
*.wav
.DS_Store
````
<!-- END FILE -->
