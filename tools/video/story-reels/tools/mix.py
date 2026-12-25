"""Mixes voice + sound effects (+ music, ducked under the voice) and exports two WAVs.
Usage: python3 mix.py <voice.mp3 | -> <cues.json> <sfx_dir> <music.wav> <out_dir> <length> [music_db] [target_lufs]
  music_db:    extra music level in dB (default 0; reel 4 used +4 for a louder track)
  target_lufs: overall loudness (default -14; reel 4 used -12)
  --gap DB:    the music's level when nobody talks (default -8.5; reels 36-38 used -3.5: clearly louder in the gaps, as the founder asked)
  --rel S:     how fast the music comes back after a word (default .45 s)
  --hold S:    silences shorter than this stay "talking", so the music doesn't pump between the words of one sentence (reels 36-38: .28)
  --clear DB:  every phrase stands at least this far above the rest (reels 36-38: 5): the sound effects step back word by word, then, where that isn't enough, music and sounds go down for that phrase only (at most 8 dB)
  voice "-": a reel with no voice (reel 9): only sound effects + music, the music not ducked.
"""
import sys, json, os, subprocess
import numpy as np
from scipy.io import wavfile
import scipy.signal as ss

SR = 48000
opt = lambda k, d: float(sys.argv.pop(sys.argv.index(k) + 1)) if k in sys.argv else d
GAP, REL, HOLD, CLEAR = opt("--gap", -8.5), opt("--rel", .45), opt("--hold", 0), opt("--clear", -99); sys.argv = [a for a in sys.argv if not a.startswith("--")]
voice_p, cues_p, sfx_dir, music_p, out_dir, LEN = sys.argv[1:7]
LEN = float(LEN)
MUSIC_DB = float(sys.argv[7]) if len(sys.argv) > 7 else 0.0
TARGET = float(sys.argv[8]) if len(sys.argv) > 8 else -14.0
OFF = 0.1
N = int(LEN * SR)


def load(path):
    raw = subprocess.run(["ffmpeg", "-v", "error", "-i", path, "-ac", "2", "-ar", str(SR), "-f", "f32le", "-"],
                         capture_output=True, check=True).stdout
    return np.frombuffer(raw, np.float32).reshape(-1, 2).astype(np.float64)


def place(bus, x, t, g=1.0):
    i = int(round(t * SR))
    if i >= len(bus):
        return
    n = min(len(x), len(bus) - i)
    bus[i:i + n] += x[:n] * g


# voice: gentle cleanup (high-pass 80 Hz, light compression), placed at OFF
v = load(voice_p) if voice_p != "-" else np.zeros((1, 2))
if voice_p != "-":
  v = ss.sosfilt(ss.butter(2, 80, btype="high", fs=SR, output="sos"), v, axis=0)
  env = np.sqrt(ss.sosfilt(ss.butter(1, 12, fs=SR, output="sos"), np.mean(v ** 2, 1)).clip(1e-12))
  thr = 10 ** (-24 / 20)
  gain = np.where(env > thr, (env / thr) ** (1 / 2.5 - 1), 1.0)   # 2.5:1 above -24 dBFS
  v = v * gain[:, None]
  v = v / np.max(np.abs(v)) * 0.8
voice = np.zeros((N, 2))
place(voice, v, OFF)

# sound effects
sfx = np.zeros((N, 2))
cache = {}
for c in json.load(open(cues_p)):
    if c["name"] not in cache:
        sr, x = wavfile.read(os.path.join(sfx_dir, c["name"] + ".wav"))
        cache[c["name"]] = x.astype(np.float64)
    place(sfx, cache[c["name"]], c["t"], c["gain"] * 0.5)

# music with ducking from the voice
m = load(music_p)
music = np.zeros((N, 2))
place(music, m, 0)
venv = np.sqrt(np.convolve(np.mean(voice ** 2, 1), np.ones(int(.03 * SR)) / int(.03 * SR), "same"))
active = (venv > 0.02).astype(float)
if HOLD:
    on = np.flatnonzero(active); j = np.flatnonzero(np.diff(on) > 1)
    for a, b in zip(on[j], on[j + 1]):
        if b - a < HOLD * SR: active[a:b] = 1
# smooth: fast attack, slow release
duck = np.zeros(N)
a_att, a_rel = np.exp(-1 / (0.05 * SR)), np.exp(-1 / (REL * SR))
y = 0.0
# vectorised-ish: process in blocks of 64 samples
blk = 64
for i in range(0, N, blk):
    target = active[i:i + blk].max()
    coef = a_att ** blk if target > y else a_rel ** blk
    y = target + (y - target) * coef
    duck[i:i + blk] = y
voice_end = OFF + len(v) / SR
g_low, g_high = 10 ** (-13.5 / 20), 10 ** (GAP / 20)
mg = g_high + (g_low - g_high) * duck
if int(voice_end * SR) < N: mg[int(voice_end * SR):] = np.linspace(g_high, 10 ** (max(GAP, -6) / 20), N - int(voice_end * SR))
if voice_p == "-":
    mg[:] = 10 ** (-7 / 20)
music = music * mg[:, None] * 10 ** (MUSIC_DB / 20)

# how clearly the voice stands above everything else (speech band 300-5000 Hz), phrase by phrase; under about +4 dB a phrase is hard to follow
if voice_p != "-":
    bp = ss.butter(2, [300, 5000], btype="band", fs=SR, output="sos"); band = lambda q: np.mean(ss.sosfilt(bp, q, axis=0) ** 2, 1)
    on = np.flatnonzero(venv > .02); cut = np.flatnonzero(np.diff(on) > .25 * SR); phr = [(a, b) for a, b in zip(np.r_[on[0], on[cut + 1]], np.r_[on[cut], on[-1]]) if b - a > .12 * SR]
    vb = band(voice)
    if CLEAR > -99:   # first the sound effects alone step back, word by word (0.2 s at a time, at most 9 dB)
        w = np.ones(int(.2 * SR)) / int(.2 * SR); sm = lambda q: np.convolve(q, w, "same").clip(1e-12); need = np.clip(CLEAR + 1 - 10 * np.log10(sm(vb) / sm(band(sfx + music))), 0, 9) * active
        k = np.hanning(int(.1 * SR)); sfx *= 10 ** (-np.convolve(need, k / k.sum(), "same") / 20)[:, None]
    ob = band(sfx + music); C = [10 * np.log10(vb[a:b].mean() / (ob[a:b].mean() + 1e-12)) for a, b in phr]
    print("clarity:", " ".join(f"{a / SR:.1f}s:{c:+.0f}" for (a, b), c in zip(phr, C)))
    if min(C) < CLEAR:
        ride = np.zeros(N)
        for (a, b), c in zip(phr, C): ride[max(0, a - int(.06 * SR)):b + int(.04 * SR)] = np.clip(CLEAR - c, 0, 8)
        k = np.hanning(int(.12 * SR)); ride = 10 ** (-np.convolve(ride, k / k.sum(), "same") / 20); sfx *= ride[:, None]; music *= ride[:, None]
        ob = band(sfx + music); print("  after:", " ".join(f"{a / SR:.1f}s:{10 * np.log10(vb[a:b].mean() / (ob[a:b].mean() + 1e-12)):+.0f}" for a, b in phr))


def master(x, name):
    x = np.tanh(x * 1.05) / 1.05
    tmp = os.path.join(out_dir, name + "_pre.wav")
    wavfile.write(tmp, SR, x.astype(np.float32))
    meas = subprocess.run(["ffmpeg", "-v", "info", "-i", tmp, "-af", "ebur128", "-f", "null", "-"], capture_output=True, text=True).stderr
    I = float([l for l in meas.splitlines() if l.strip().startswith("I:")][-1].split()[1])
    g = TARGET - I
    out = os.path.join(out_dir, name + ".wav")
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", tmp, "-af", f"volume={g:.2f}dB,alimiter=limit=0.89:attack=3:release=60:level=disabled",
                    "-ar", str(SR), "-c:a", "pcm_s24le", out], check=True)
    os.remove(tmp)
    print(name, f"measured {I:.1f} LUFS -> gain {g:+.1f} dB")


master(voice + sfx + music, "mix_music")
master(voice + sfx, "mix_nomusic")

for nm, b in [("voice", voice), ("sfx", sfx), ("music", music)] if voice_p != "-" else [("sfx", sfx), ("music", music)]:
    p = os.path.join(out_dir, "_bus.wav"); wavfile.write(p, SR, b.astype(np.float32))
    s = subprocess.run(["ffmpeg", "-v", "info", "-i", p, "-af", "ebur128", "-f", "null", "-"], capture_output=True, text=True).stderr
    print("bus", nm, [l.strip() for l in s.splitlines() if l.strip().startswith("I:")][-1]); os.remove(p)
