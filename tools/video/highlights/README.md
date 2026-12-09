# Highlight stories for @zandiacademy

The stories inside the page's six highlights, approved by Shima on 9 December 2026.
Every story is 1080×1920. Five highlights are made here; نمونه درس is her own lesson
clips and has nothing to make.

| Highlight | Stories | Moving (MP4) | Link stickers |
| --- | --- | --- | --- |
| نظرات | 9: the croissant with heart eyes, then 8 students by name | 1 | none |
| دوره‌ها | 6: which course, A1, A2, B1, مکالمه A1 and A2, what every course includes | 1 | 2 to 5 |
| پادکست | 5: Bonjour, what's inside, the topics, how it works, free episodes on the site | 1 and 5 | 5 |
| سوالات | 8: the website's own questions, the croissant asks | 1 | none |
| تعیین سطح | 3: the test, how it works, keep your result | 1 | 2 and 3 |

## Making them

Run from an empty folder in the scratchpad, never inside this repository:

    bash tools/video/highlights/make.sh

It writes `final/zandiacademy-highlights.zip`: one folder per highlight with its cover,
the stories numbered in posting order, and `stickers.txt` (which story gets which
link sticker, its text and its address). Rendered stories, MP4s and audio are never
committed; send them to her directly.

- `export.py` reads the website's copy through the theme's own getters, on every run,
  so a changed FAQ answer or review reaches the stories by itself. The PHP is inside
  the .py file on purpose: the theme folder is web-served.
- `build.py` writes one HTML page per story. Lines that are not the website's own
  words are marked MINE; she approved them on 9 December 2026.
- `shoot.js` takes the stills. `movie.js` takes 60 fps frames of a moving story, and
  `make.sh` adds soft music and effects with `../phrase-reel/audio.py`.
- `bundle.py` puts everything in order.

## Her rules for these

- Simple, not too crowded. Nothing that looks AI-made.
- No prices in a highlight: it stays up for months. A story that sells ends with a
  link sticker to its page, where the price is always current.
- The 7 free podcast days for signing up are no longer offered. Never claim them.
- The پادکست highlight is about the podcast only. Its old story 5 (30 free days with
  each main course) was removed on 9 December 2026: «if they clicked on the podcast,
  they want the podcast, not the courses payments».
- Reviews are verbatim with the student's name (they gave permission). Five long ones
  (ملیکا, ساغر, پریسا, نگار, مونیره) are left out because they do not fit one story.
- The microphone appears only in پادکست. The croissant has a different face in each
  highlight: heart eyes in نظرات, happy in دوره‌ها, curious in سوالات, a wink in تعیین سطح.
