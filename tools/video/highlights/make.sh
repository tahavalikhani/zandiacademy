#!/usr/bin/env bash
# Every highlight story, start to finish. Run from an EMPTY work folder outside
# the repository (the scratchpad):  bash /path/to/tools/video/highlights/make.sh
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
AUDIO="$HERE/../phrase-reel/audio.py"
python3 "$HERE/build.py"            # out/<stem>.html + out/index.json, text fresh from the website
node "$HERE/shoot.js"               # out/<stem>.png, every story as a still
for stem in $(python3 -c "import json; print(' '.join(json.load(open('out/index.json'))['move']))"); do
  secs=$(python3 -c "import json; print(json.load(open('out/index.json'))['move']['$stem'][0])")
  node "$HERE/movie.js" "$stem" "$secs" "work/$stem"
  python3 -c "
import json; m = json.load(open('out/index.json'))['move']['$stem']
json.dump({'duration': m[0], 'fps': 60, 'voice': [], 'sfx': m[1]}, open('work/$stem/plan.json', 'w'))"
  python3 "$AUDIO" "work/$stem/plan.json" - "work/$stem/mix.wav" >/dev/null
  ffmpeg -v error -y -framerate 60 -i "work/$stem/f_%05d.jpg" -i "work/$stem/mix.wav" \
    -c:v libx264 -preset slow -crf 20 -pix_fmt yuv420p -profile:v high -r 60 \
    -af "alimiter=limit=0.89:level=false" -c:a aac -b:a 192k -ar 48000 -shortest -movflags +faststart "out/$stem.mp4"
done
python3 "$HERE/bundle.py"
