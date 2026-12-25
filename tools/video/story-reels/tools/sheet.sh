#!/bin/bash
# Look at many moments of a reel at once: sheet.sh reels/<reel> out.png [columns] [width] t1 t2 …   (times in video seconds; 3 browsers)
# Of a finished video, 2 pictures a second: ffmpeg -i reel.mp4 -vf "fps=2,scale=160:-1,tile=16x4:padding=4:color=gray" -frames:v 1 sheet.png
cd "$(dirname "$0")/.."; R=$1; O=$2; C=$3; W=$4; shift 4; D=$(mktemp -d); T=("$@"); n=${#T[@]}; k=$(( (n+2)/3 ))
for i in 0 1 2; do P=("${T[@]:$((i*k)):$k}"); [ ${#P[@]} -gt 0 ] && node tools/render.js "$R/reel.html" stills "$D" "${P[@]}" & done; wait
ffmpeg -v error -y -pattern_type glob -i "$D/*.png" -vf "scale=$W:-1,tile=${C}x$(( (n+C-1)/C )):padding=6:color=gray" -frames:v 1 "$O"
