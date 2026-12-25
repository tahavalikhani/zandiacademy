#!/bin/bash
# Everything after the pictures: make.sh reels/<reel> <sfx_dir> <work_dir> [audio|all]    LEN is REEL.end in reel.html
set -e; cd "$(dirname "$0")/.."; R=$1; X=$2; W=$3/$(basename $1); M=${4:-all}; mkdir -p $W; LEN=$(grep -oP 'end: \K[0-9.]+' $R/reel.html)
node tools/render.js $R/reel.html stills $W/still 0 >/dev/null
python3 tools/music_story.py $R/music.json $W/music.wav
python3 tools/mix.py $R/voice.mp3 $R/cues.json $X $W/music.wav $W $LEN ${DB:-0} -14 --gap -3.5 --rel .22 --hold .28 --clear 5.5
[ $M = all ] && node tools/render.js $R/reel.html video $W/silent.mp4 4
ffmpeg -v error -y -i $W/silent.mp4 -i $W/mix_music.wav -map 0:v -map 1:a -c:v copy -c:a aac -b:a 256k -ar 48000 -shortest -movflags +faststart $W/reel.mp4
ffprobe -v error -show_entries stream=codec_type,duration,width,height -of compact $W/reel.mp4
