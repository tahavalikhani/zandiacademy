# Zandi Academy Instagram page (@zandiacademy)

This folder is the workshop for the academy's own Instagram page, @zandiacademy. It holds the academy facts, the brand, Shima's taste, every decision she approved, and the plan for setting up the page. It started from a handover file (docs/handover.md, kept verbatim) that asked for a separate repository; on 9 December 2026 Shima chose a small section of the website repository instead, so the work does not pile up in two places.

## It must never change the website
- Nothing in this folder is PHP, and nothing here may become PHP. WordPress loads only what functions.php requires, so notes and images here never reach a page.
- Instagram work stays inside instagram/ and tools/video/. Never edit the theme (templates, inc/, assets/, style.css) for Instagram work. If the page needs something from the site (a new landing page, a changed link), tell Shima: that is website work, done on its own.
- Never commit rendered videos or audio mixes. Send finished files to her directly. Commit specs, approved stills (profile picture, highlight covers) and docs.

## Working with Shima
- Talk simply. Short messages, plain words. No tech words unless she uses them first.
- One topic at a time. Offer 2 or 3 options, put your recommendation first and give the reason in one line.
- Show, don't describe. Whenever something is visual, send an image (mockup, preview frame) with your message.
- Reply in the language she writes in (English or Persian). Instagram copy is Persian, with French where it teaches.
- Never use em dashes, anywhere: chat, copy, files.
- No filler and no long explanations. She wants finished, usable results, not drafts of drafts.
- She approves everything. Nothing is final until she says so. Log every approval in docs/decisions.md (date, what, her words if short).
- Never post, schedule or log in to Instagram. You prepare; she publishes.
- When she pushes back, fix it properly and quickly. Don't defend the old version.

## Copy rules
- Persian must sound like her: human, warm, natural, conversational. Never AI-sounding, never over-polished. Emojis are welcome in bio, captions and stories, used with taste.
- Never change her sentences. If something looks wrong in her French or Persian, tell her. You may fix obvious typos and نیم‌فاصله (ZWNJ) yourself and say so in one line.
- French typography: thin space before ! ? ; :. Persian: correct ZWNJ (می‌خوام، دوره‌ها), Persian punctuation (، ؟ « »).
- Facts about courses, prices and links come from the website, checked again before use (docs/academy.md says how). Never invent a number.

## Where things are
- docs/academy.md: what the academy sells, to whom, what learners worry about, and what the website says today
- docs/brand-and-taste.md: colors, fonts, logo, and what she liked and rejected. Read it before any design work.
- docs/instagram-plan.md: the step-by-step plan for setting up the page, with status
- docs/profile.md: the approved text of every profile field (name, bio, links), ready to copy
- docs/decisions.md: everything she approved, newest at the bottom
- docs/story-reels.md: the drawn story reels (a funny cartoon that ends at the offline courses): the brief, the steps, and what was liked. Read it before making one. Scripts: drafts/story-reels-batch-2.md (made) and drafts/story-reels-batch-3.md (Paris, waiting for approval). The maker: ../tools/video/story-reels/
- docs/handover.md: the original handover, verbatim. It also holds the October code (engine/reel.py, engine/designs.py with the six still design directions, the audio synthesis). To use it, run the extraction script at the top of the handover on a copy in the scratchpad, never into this repo.
- assets/logo/: the logo, copied from the website (see its README). assets/profile/ and assets/highlights/: the approved files, each with its .svg source. assets/podcast/: the Bonjour Monjour logo as she sent it, and its traced microphone. assets/mascots/: the approved microphone mascot (the croissant stays in the reel tool).
- Outside this folder, in the same repository:
  - ../docs/video-editing.md §10 and ../tools/video/phrase-reel/: the sentence reels («phrase reels»). This is the CURRENT reel maker: rebuilt from the approved October reels, then changed with her on 27 November 2026 (60 fps, louder voice, the optional croissant hook). Use it, not the October code in the handover.
  - ../docs/video-editing.md §8 and ../tools/video/stories/: stories cut from lesson clips.
  - ../docs/video-editing.md §11 and ../tools/video/lesson-reels/: the conjugation reels and the word-by-word sentence reels (approved 10 December 2026). Same look and sound as the phrase reels.
  - ../tools/video/highlights/: the stories inside the six highlights (approved 9 December 2026). make.sh rebuilds all of them, text fresh from the website.
  - ../docs/video-style/: reference frames and the two approved reels.
  - ../assets/fonts/peyda/: Peyda (licensed; the repository must stay private).

## Technical must-knows
- Every reel, story and post made here renders Persian in Chromium (the phrase reel and story tools are HTML pages driven by Playwright), from the Peyda files in ../assets/fonts/peyda/. Those are the five weights the site uses: ExtraLight, Regular, SemiBold, Bold, Black. If a design needs another weight, ask Shima for the file.
- If Pillow is ever used for Persian: the raqm layout engine, raw logical text, direction="rtl", language="fa". Never arabic_reshaper or python-bidi.
- Persian font is Peyda only. It is a licensed font: never publish the font files, and never copy them anywhere outside this repository.
- The academy page's handle is @zandiacademy. The phrase reel tool still defaults to @shima_zandi.fr (her personal page); a reel for this page sets "handle": "@zandiacademy" in its spec.
- Voice: she sends the text; you make the French voice in her ElevenLabs account (see docs/brand-and-taste.md, Sound) and then edit. Each generation costs her credits: generate once per approved text, never retry a generation blindly.
- Every video gets soft background music, no exception.
- Check every visual yourself before sending it: open the PNG or extract frames from the MP4 and look at Persian shaping, ZWNJ, French accents and the safe zone.
