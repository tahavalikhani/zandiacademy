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
- From 6 design directions, her ranking: 6 Grand mot (later cleaned) first, then 2 Carnet (French Seyès school notebook page with a red margin and red-pen underline), 3 Fiche (dictionary card on navy with a key-word line: café n.m. ······ قهوه), 5 Split (two-color poster, French on navy, Persian on pink), 1 Editorial (magazine page). All six are in the October code inside docs/handover.md (engine/designs.py) and are good starting points for carousels and stories.
- The sentence reel, which she called "perfect" (today's version: ../docs/video-editing.md §10, made with ../tools/video/phrase-reel/):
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
- Voice: made in her ElevenLabs account with the voice "Victoria - Content Creator" (named "Victoire" in the library, voice_id O31r762Gb3WFygrEOGh0), always French with a Parisian accent. Since 9 December 2026 she sends the text only, and Claude makes the voice in her ElevenLabs account, then edits. Generating costs her credits: once per approved text, never retried blindly.
- Timing rule: motion stays fixed. Each audio sentence is cut out and placed when its text appears. Never retime the motion to the audio.
- She asked for the voice to be clearly louder than music and effects.
- 10 December 2026, again and firmer: «Do not make the music and sound effect too [loud] … our priority is for the voice to be heard.» The reel tools now put music and effects 10 dB under the October levels, with the music dipping 8 dB under the voice. Do not turn them back up.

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
