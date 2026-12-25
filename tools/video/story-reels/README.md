# Drawn story reels

The maker of the academy's cartoon story reels (six reels, 25 December 2026). The brief, the rules and what was liked: `instagram/docs/story-reels.md`. Never run by WordPress.

- `kit/`: the page every reel shares (`skeleton.js`), shapes, people, camera, captions and sounds (`engine.js`), the academy's cast and Iranian home and wedding things (`home.js`), the look (`film.css`), Paris and the people without headscarves (`paris.js`; use these people for every reel from number 4 on).
- `tools/`: `make.sh` (sound and picture to one MP4), `sheet.sh` (still pictures of chosen seconds), `review.py` (every cut, the longest picture, loop, loudness, contact sheets), `hear.py` (what a speech model hears), `captions_check.js`, `ids.js` (ids used twice), `cover_from_reel.js`, `voice_join.py` with `mkvoice.py` (takes to one voice track with word times), `music_story.py` (a new song per reel from `music.json`), `sfx_story.py` and `sfx_drama.py` (all sound effects, made with code).
- `reels/<name>/`: `script.txt`, `art.js` (the drawings), `story.js` (which picture, camera, feeling and sound on which word), `words.json` (word times), `music.json`, `cover-spec.json`, `caption.txt`.

Make one again:

    cd tools/video/story-reels/tools && npm install && cd ..
    mkdir -p WORK/sfx; python3 tools/sfx_story.py WORK/sfx; python3 tools/sfx_drama.py WORK/sfx
    bash tools/make.sh reels/01-khastegari WORK/sfx WORK/out        # about 5 minutes
    python3 tools/review.py WORK/out/01-khastegari/reel.mp4 WORK/out/01-khastegari
    node tools/cover_from_reel.js reels/01-khastegari

Not in the repository, like every other video folder here: the finished MP4s, covers, and the voice recordings (`voice.mp3`, the takes). The takes are in the history of the connected ElevenLabs account; without them a new recording needs new word times.

Rules learned while making the first three:
- A new picture or a clear camera move at least every 3 seconds. In practice a cut every second or so; `review.py` prints the longest one.
- The split counts of a caption line must add up to its number of words, or a word silently disappears («بزن!» did once).
- No caption while the same words are in a bubble or a title. No bubble cut by the edge while it can still be read.
- The first and the last picture are the same camera on the same drawing, so the reel loops.
- Every French phrase on the screen is spoken. A question asked inside a Persian line goes at the end of that line in `plan.json`: `{"take": "q", "words": [0, 0], "gap": 0.14, "win": [a, b]}`; the line numbers in `story.js` then stay the same (hide it from the subtitles with -1 in the split counts).
- Every id in the drawings is unique in the whole page. Two people with the same prefix (`a` + `n` and `an`) means the second one never moves.
- A bubble across the whole width is cut by any zoom over about 1.05.
- A line's times come from the voice: `voice_join.py` stops with CUT INSIDE SPEECH when a window lies inside a word. Give that line its own window from a real silence.
- What a French question means stays a secret until the reveal; the bubble alone shows it.

State on 25 December 2026: 01 to 04 are finished. 05-soghati and 06-sir are drawn and their music is written, but `words.json` of 05 holds estimated times and the two French lines of 06 are a tone. What to record is in `reels/05-soghati/to-record.txt`. When the voices are recorded: write the takes' `el-*.json` and `plan.json`, run `mkvoice.py` and `voice_join.py`, set `end` in `reel.html` and the times in `music.json`, look at the stills, then `make.sh`.
