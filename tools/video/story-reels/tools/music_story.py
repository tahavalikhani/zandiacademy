"""music_story.py: three upbeat bands for drawn story films that follow the story: a light part, full parts, stops.
usage: python3 music_story.py <reel folder>/music.json <out.wav>
music.json: {"style": wedding|lift|street, "beat": seconds of one beat, "drop": a downbeat (video seconds), "len": s, "final": the last hit,
             "full": [[a, b], ...] where the whole band plays (light elsewhere), "stops": [[a, b], ...] silence (the music winds down like a tape), "hits": [t, ...] crash + kick,
             "light": dB added to the light parts,
             "ch": [[[midi notes], bass note], ...], "mel": [[midi or 0, ...], ...]: every reel has its OWN song: new chords and a new tune}
  wedding  Persian 6/8 party (shish-o-hasht): santur, daf, tonbak, hand claps, a bright synth zurna. Harmonic minor.
  lift     elevator lounge (vibraphone, brushes) that becomes disco-funk when the band is full
  street   a street brass band: tuba, trumpets, snare, claps
  musette  a Paris café band: accordion, two swinging guitars, double bass, brushes; claps, kick and a second accordion when it is full
Written note by note here, synthesized from scratch: no samples, no copyright."""
import sys, json
import numpy as np
import scipy.signal as ss
from scipy.io import wavfile
SR = 48000; C = json.load(open(sys.argv[1])); ST = C['style']; BEAT, DROP, LEN = C['beat'], C['drop'], C['len']; FULL, STOPS, HITS = C.get('full', []), C.get('stops', []), C.get('hits', [])
FINAL = C.get('final', LEN); N = int((LEN + 3) * SR); rng = np.random.default_rng(36)
bus = {k: np.zeros((N, 2)) for k in ('kick', 'bass', 'clap', 'hat', 'perc', 'lead', 'chord', 'fx')}
T = lambda d: np.arange(int(d * SR)) / SR
flt = lambda x, f, k, o=2: ss.sosfilt(ss.butter(o, f, btype=k, fs=SR, output='sos'), x)
lp = lambda x, f, o=2: flt(x, min(f, 23000), 'low', o); hp = lambda x, f, o=2: flt(x, f, 'high', o); bp = lambda x, a, b, o=2: flt(x, [a, b], 'band', o)
hz = lambda m: 440.0 * 2 ** ((m - 69) / 12); S = lambda f, t, p=0: np.sin(2 * np.pi * f * t + p); nz = lambda d: rng.standard_normal(int(d * SR)); M = {}
def memo(k, fn):
    if k not in M: M[k] = fn()
    return M[k]
def put(b, t, x, g=1.0, pan=0.0):
    i = int(round(t * SR))
    if i < 0: x, i = x[-i:], 0
    n = min(len(x), N - i)
    if n > 0: bus[b][i:i + n, 0] += x[:n] * g * min(1, 1 - pan); bus[b][i:i + n, 1] += x[:n] * g * min(1, 1 + pan)
def saw(f, t, ph=0.0): return sum(np.sin(2 * np.pi * f * n * t + ph * n) / n for n in range(1, min(26, int(10000 / f)) + 1)) * .6
end = lambda x, ms=6: x * np.concatenate([np.ones(len(x) - int(ms * 48)), np.linspace(1, 0, int(ms * 48))])
# ---------- drums ----------
def kick(): t = T(.34); return np.tanh((S(1, np.cumsum(50 + 160 * np.exp(-t / .028)) / SR) * np.exp(-t / .14) + bp(nz(.34), 1500, 6000) * np.exp(-t / .003) * .4) * 2.1)
def clap(): t = T(.24); e = sum(np.where(t >= o, np.exp(-np.maximum(0, t - o) / q), 0) for o, q in ((0, .009), (.011, .009), (.022, .08))); return bp(nz(.24) * e, 950, 6500) * .8
def hat(o=0): d = .22 if o else .05; return hp(nz(d), 7600, 3) * np.exp(-T(d) / (.075 if o else .012))
def brush(): t = T(.16); return bp(nz(.16), 2600, 9500) * np.sin(np.pi * np.minimum(1, t / .12)) ** 1.5 * .8
def snare(): t = T(.2); return (bp(nz(.2), 1300, 9000) * np.exp(-t / .055) + S(192, t) * np.exp(-t / .035) * .8) * .9
def dum(): t = T(.34); return S(1, np.cumsum(92 + 60 * np.exp(-t / .02)) / SR) * np.exp(-t / .13) * 1.2 + bp(nz(.34), 300, 1200) * np.exp(-t / .008) * .4       # daf / tonbak, the middle of the skin
def tak(): t = T(.12); return S(410, t) * np.exp(-t / .02) * .8 + bp(nz(.12), 1500, 7000) * np.exp(-t / .012) * 1.1                                              # the rim
def jing(): t = T(.16); return sum(S(f, t, i) for i, f in enumerate((5230, 6110, 7450, 8370, 9320))) * .16 * np.exp(-t / .04) + hp(nz(.16), 7000) * np.exp(-t / .03) * .4   # the rings of a daf
def cow(): t = T(.16); return (np.sign(S(562, t)) + np.sign(S(845, t))) * np.exp(-t / .04) * .3
def crash(d=1.9): t = T(d); return hp(nz(d), 3800) * np.exp(-t / .5) * .55
# ---------- tuned ----------
def santur(m, d=.8): t = T(d); f = hz(m); return sum((S(f * k * r, t, k) * a * np.exp(-t / q)) for r in (.9985, 1.0016) for k, a, q in ((1, .7, .3), (2, .55, .22), (3, .35, .14), (4, .22, .09), (6, .12, .05))) * np.minimum(1, t / .0012) * .5 + bp(nz(d), 2500, 8000) * np.exp(-t / .004) * .25
def zurna(m, d): t = T(d); f = hz(m); w = f * (1 + .007 * S(6, t) * np.minimum(1, t / .1) - .03 * np.exp(-t / .018)); p = np.cumsum(w) / SR; x = sum(np.sin(2 * np.pi * k * p) * a for k, a in ((1, .8), (2, .62), (3, .7), (4, .4), (5, .3), (7, .14))); return end(lp(x, 5200) * np.minimum(1, t / .01) * np.minimum(1, (d - t) / .03) * .42)
def vibe(m, d=.8): t = T(d); f = hz(m); return (S(f, t) + .3 * S(f * 4, t) * np.exp(-t / .05) + .1 * S(f * 10, t) * np.exp(-t / .012)) * (1 - .28 * S(5.6, t) ** 2) * np.exp(-t / .26) * np.minimum(1, t / .002) * .85
def rhode(m, d=.6): t = T(d); f = hz(m); return end((np.sin(2 * np.pi * f * t + .9 * np.exp(-t / .2) * S(f, t)) + .16 * S(f * 7, t) * np.exp(-t / .03)) * np.exp(-t / .3) * np.minimum(1, t / .003) * .8)
def brass(m, d): t = T(d); f = hz(m); x = saw(f * .997, t) + saw(f * 1.003, t, 1) + .7 * saw(f, t, 2); y = np.zeros(len(t)); a = lp(x, 1100); b = lp(x, 5200); e = np.minimum(1, t / .03) * np.exp(-t / .22); y = a * (1 - .6 * e) + b * e; return end(y * np.minimum(1, t / .014) * np.minimum(1, (d - t) / .03) * .42)
def accord(m, d):                            # two reeds, a little apart: the musette sound
    t = T(d); f = hz(m); x = sum((S(f * k * q, t, k) * a) for q in (.9965, 1.0045) for k, a in ((1, .8), (2, .55), (3, .62), (4, .3), (5, .34), (6, .14), (7, .18), (9, .08))); return end(lp(x, 6500) * np.minimum(1, t / .016) * np.minimum(1, (d - t) / .03) * (1 + .1 * S(6.2, t)) * .26)
def gtr(ch, d=.16): t = T(d); return end((sum(sum(S(hz(m) * k, t + i * .004, k) * a * np.exp(-t / q) for k, a, q in ((1, .7, .09), (2, .5, .06), (3, .4, .045), (4, .22, .03), (6, .12, .02))) for i, m in enumerate(ch)) / len(ch) + bp(nz(d), 1800, 6000) * np.exp(-t / .008) * .22) * np.minimum(1, t / .002) * 1.3)
def dbass(m, d): t = T(d); f = hz(m); return end((S(f, t) + .55 * S(2 * f, t) * np.exp(-t / .16) + .25 * S(3 * f, t) * np.exp(-t / .07) + bp(nz(d), 700, 2500) * np.exp(-t / .006) * .25) * np.exp(-t / (d * .9)) * np.minimum(1, t / .004) * 1.1)
def tuba(m, d): t = T(d); f = hz(m); return end(np.tanh((saw(f, t) * .5 + S(f, t) * 1.1) * (1 + .6 * np.exp(-t / .03))) * np.minimum(1, t / .012) * np.exp(-t / (d * .8)))
def bass(m, d): t = T(d); f = hz(m); return end(np.tanh((saw(f, t) * np.exp(-t / .06) * 1.1 + S(f, t)) * 1.7) * np.exp(-t / max(.1, d * .8)) * np.minimum(1, t / .003))
def strings(ch, d): t = T(d); return end(lp(sum(saw(hz(m) * q, t, p) for m in ch for q, p in ((.995, 0), (1.004, 2))), 3600) / len(ch) * np.minimum(1, t / .05) * np.minimum(1, (d - t) / .06) * .7, 20)
def stab(ch, d): t = T(d); return end(lp(sum(saw(hz(m) * q, t, p) for m in ch for q, p in ((.994, .3), (1.006, 1.7))), 4600) / len(ch) * np.minimum(1, t / .004) * np.exp(-t / (d * .5)) * .9)
def riser(d): t = T(d); n = nz(d); y = np.zeros(len(t)); [y.__setitem__(slice(i, i + 512), bp(n[i:i + 512], 400 * 26 ** (i / len(t)) * .7, min(400 * 26 ** (i / len(t)) * 1.3, 23000), 1)) for i in range(0, len(t), 512)]; return y * (t / d) ** 2
_ = None
full = lambda t: any(a - 1e-3 <= t < b - 1e-3 for a, b in FULL); quiet = lambda t: any(a - 1e-3 <= t < b - 1e-3 for a, b in STOPS); kicks = []
def K(t, g=1.0): put('kick', t, memo('k', kick), g); kicks.append(t)
if ST == 'wedding':                          # a bar = 2 beats = 12 steps; D harmonic minor
    STEP = BEAT / 6; BAR = BEAT * 2; CH = [([62, 65, 69], 38), ([62, 65, 69], 38), ([62, 67, 70], 43), ([62, 67, 70], 43), ([61, 64, 69], 45), ([61, 64, 69], 45), ([62, 65, 69], 38), ([61, 64, 69], 45)]
    MEL = [[74, _, 74, 73, 74, 76], [77, _, 76, 74, _, 74], [79, _, 79, 77, 79, 81], [82, 81, 79, 77, _, 76], [76, _, 76, 77, 76, 74], [73, _, 74, 76, 77, 79], [77, 76, 74, 76, 74, 73], [74, _, 69, 70, 73, 76]]
    CH = C.get('ch', CH); MEL = C.get('mel', MEL)
    for k in range(int(-DROP / BAR) - 2, int((LEN - DROP) / BAR) + 2):
        b0 = DROP + k * BAR; ch, rt = CH[k % len(CH)]; ml = MEL[k % len(MEL)]
        for s in range(12):
            t = b0 + s * STEP; F = full(t); e = s // 2
            if t < -.2 or t >= FINAL - .02 or quiet(t): continue
            if s in (0, 6): K(t, 1 if F else .62); put('perc', t, memo('d', dum), .9 if F else .75)
            if s in (4, 8, 10): put('perc', t, memo('t', tak), (.62 if s != 8 else .42), .25)
            if s in (3, 9, 11) and (F or k % 2): put('perc', t, memo('t', tak), .26, -.3)
            if s in (4, 10): put('clap', t, memo('c', clap), .75 if F else .42); put('clap', t + .013, memo('c', clap), .3 if F else .14, .5)
            if s % 2 == 0: put('hat', t, memo('j', jing), (.75 if s in (0, 6) else .5) * (1 if F else .55), .3)
            if F and s % 2: put('hat', t, memo('h', hat), .14, -.4)
            if s in (0, 4, 6, 10): put('bass', t, bass(rt + (12 if s == 10 else 7 if s == 4 else 0), STEP * (3.6 if s in (0, 6) else 1.9)), .9 if F else .6)
            if s in (4, 10): put('chord', t, stab(ch, .2), .5 if F else .3)
            if F and s == 0: put('chord', t, strings([m + 12 for m in ch], BAR * .98), .3)
            if s % 2 == 0 and ml[e]:
                m = ml[e]; d = STEP * (3.6 if e < 5 and ml[e + 1] is None else 1.9)
                put('lead', t, santur(m), .62 if F else .7, -.2)
                if F: put('lead', t, zurna(m, d), .5, .15); put('lead', t, santur(m + 12), .28, .45)
            if s % 2 and ml[e] and (F or k % 4 == 3): put('lead', t, santur(ml[e]), .24, -.35)      # the mezrab strikes twice
elif ST == 'lift':                           # 4 beats, 16 steps; F major lounge, then disco
    STEP = BEAT / 4; BAR = BEAT * 4; CH = [([65, 69, 72, 76], 41), ([64, 67, 71, 74], 40), ([62, 65, 69, 72], 38), ([64, 67, 70, 74], 36)]
    MEL = [[81, _, _, 79, _, _, 76, _, 77, _, 79, _, 81, _, _, _], [79, _, _, 76, _, _, 74, _, 71, _, 74, _, 76, _, _, _], [77, _, _, 76, _, _, 74, _, 72, _, 74, _, 77, _, 81, _], [82, _, _, 81, _, _, 79, _, 76, _, 79, _, 74, 76, 77, 79]]
    CH = C.get('ch', CH); MEL = C.get('mel', MEL)
    for k in range(int(-DROP / BAR) - 2, int((LEN - DROP) / BAR) + 2):
        b0 = DROP + k * BAR; ch, rt = CH[k % len(CH)]; ml = MEL[k % len(MEL)]
        for s in range(16):
            t = b0 + (s + (.12 if s % 2 else 0)) * STEP; F = full(t)
            if t < -.2 or t >= FINAL - .02 or quiet(t): continue
            if F:
                if s % 4 == 0: K(t)
                if s in (4, 12): put('clap', t, memo('c', clap), .75); put('clap', t, memo('s', snare), .4)
                put('hat', t, memo('h', hat), .3 if s % 4 == 0 else .17, .25 * (-1) ** s)
                if s % 4 == 2: put('hat', t, memo('o', lambda: hat(1)), .3)
                if s in (3, 6, 11, 14): put('perc', t, memo('w', cow), .3, .4)
                if s in (0, 2, 3, 6, 8, 10, 11, 14): put('bass', t, bass(rt + (12 if s in (2, 6, 10, 14) else 0), STEP * 1.5), .85)
                if s in (3, 6, 10, 13): put('chord', t, stab(ch, .17), .62)
                if s == 0: put('chord', t, strings([m + 12 for m in ch], BAR * .98), .36)
                if ml[s]: put('lead', t, vibe(ml[s]), .62, -.15); put('lead', t, brass(ml[s], STEP * 2.2), .5, .15)
            else:
                if s in (0, 7, 8, 15): K(t, .55 if s % 8 == 0 else .3)
                if s in (3, 6, 10, 13): put('perc', t, memo('t', tak), .34, .3)
                if s in (4, 12): put('clap', t, memo('s', snare), .24)
                put('hat', t, memo('b', brush), .34 if s % 4 == 2 else .18, -.2)
                if s in (0, 6, 8, 14): put('bass', t, bass(rt + (7 if s in (6, 8) else 0), STEP * 2.4), .62)
                if s in (0, 3, 7, 10): put('chord', t, sum(rhode(m, .34) for m in ch) / 4, .95)
                if ml[s]: put('lead', t, vibe(ml[s]), .72, -.15)
elif ST == 'musette':                        # 4 beats, swung eighths: 8 steps a bar; the accordion sings, the guitars pump on every beat
    STEP = BEAT / 2; BAR = BEAT * 4; CH, MEL = C['ch'], C['mel']
    for k in range(int(-DROP / BAR) - 2, int((LEN - DROP) / BAR) + 2):
        b0 = DROP + k * BAR; ch, rt = CH[k % len(CH)]; ml = MEL[k % len(MEL)]
        for s in range(8):
            sw = .32 if s % 2 else 0; t = b0 + (s + sw) * STEP; F = full(t)
            if t < -.2 or t >= FINAL - .02 or quiet(t): continue
            if s % 2 == 0:
                put('bass', t, dbass(rt + (0 if s % 4 == 0 else 7), BEAT * .92), .95 if F else .75)
                put('chord', t, gtr(ch, .2 if s % 4 == 0 else .11), (.55 if s % 4 == 0 else .95) * (1 if F else .8), -.35)
                if F: put('chord', t + .008, gtr([m + 12 for m in ch], .09), .35, .4)
                if F: K(t, .95)
                elif s == 0: K(t, .5)
                put('hat', t, memo('b', brush), .4 if s % 4 else .24, .2)
            else: put('hat', t, memo('h', hat), .24 if F else .15, .3)
            if s in (2, 6): put('clap', t, memo('s', snare), .5 if F else .2); F and put('clap', t, memo('c', clap), .72)
            if F and s in (3, 7): put('perc', t, memo('j', jing), .45, .4)
            if ml[s]:
                n = 1
                while s + n < 8 and ml[s + n] is None: n += 1
                d = STEP * n * .9; put('lead', t, accord(ml[s], d), .85 if F else .72, .1)
                if F: put('lead', t, accord(ml[s] - 12, d), .42, -.3); put('lead', t, accord(min((m for m in [c + o for c in ch for o in (0, 12)] if m < ml[s] - 2), key=lambda m: ml[s] - m, default=ml[s] - 12), d), .4, .4)
                else: put('lead', t, vibe(ml[s] + 12, .4), .14, -.4)
else:                                        # street brass band: 2/4 counted as 4 beats, G harmonic minor
    STEP = BEAT / 4; BAR = BEAT * 4; CH = [([62, 67, 70], 43), ([62, 66, 69], 38), ([60, 63, 67], 36), ([62, 66, 72], 38)]
    MEL = [[79, _, 79, 78, 79, _, 82, _, 81, 79, 78, 79, 74, _, _, _], [78, _, 78, 76, 78, _, 81, _, 79, 78, 75, 78, 74, _, _, _], [75, _, 75, 74, 75, _, 79, _, 82, 81, 79, 77, 79, _, 75, _], [74, _, 78, _, 81, _, 84, _, 82, 81, 79, 78, 79, _, 74, 78]]
    CH = C.get('ch', CH); MEL = C.get('mel', MEL)
    for k in range(int(-DROP / BAR) - 2, int((LEN - DROP) / BAR) + 2):
        b0 = DROP + k * BAR; ch, rt = CH[k % len(CH)]; ml = MEL[k % len(MEL)]
        for s in range(16):
            t = b0 + s * STEP; F = full(t)
            if t < -.2 or t >= FINAL - .02 or quiet(t): continue
            if s % 4 == 0: put('bass', t, tuba(rt + (0 if s % 8 == 0 else -5 if rt > 40 else 7), STEP * 2.6), .95 if F else .55)
            if s % 4 == 2: put('chord', t, stab(ch, .13), .62 if F else .34)
            if F:
                if s % 4 == 0: K(t)
                if s in (4, 12): put('clap', t, memo('c', clap), .8)
                if s % 4 == 2: put('clap', t, memo('s', snare), .5)
                if s in (3, 7, 11, 13, 15): put('clap', t, memo('s', snare), .2)
                put('hat', t, memo('h', hat), .26 if s % 2 == 0 else .13, .3)
                if s % 4 == 2: put('hat', t, memo('o', lambda: hat(1)), .24)
                if s in (0, 3, 6, 10, 12): put('perc', t, memo('d', dum), .5)
                if ml[s]: d = STEP * (1.7 if s + 1 < 16 and ml[s + 1] is None else .95); put('lead', t, brass(ml[s], d), .8, -.2); put('lead', t, brass(ml[s] - (3 if k % 4 != 2 else 4), d), .42, .3); put('lead', t, brass(ml[s] - 12, d), .4)
            else:
                if s % 8 == 0: K(t, .55)
                if s % 4 == 2: put('clap', t, memo('b', brush), .5)
                if s in (3, 6, 11, 14): put('perc', t, memo('t', tak), .3, .3)
                if s % 2 == 0: put('hat', t, memo('j', jing), .34, .3)
                if ml[s]: put('lead', t, santur(ml[s], .4), .55, -.15); put('lead', t, vibe(ml[s] + 12, .4), .24, .3)
for a, b in FULL:
    if a > 1.2 and not quiet(a - .3): put('fx', a - BEAT * 3, riser(BEAT * 3 - .03), .5)
for x in HITS + [FINAL]:
    put('fx', x, memo('cr', crash), .7); K(x, 1.15)
ch, rt = CH[0]; put('bass', FINAL, bass(rt, 1.0), .9); put('chord', FINAL, stab(ch, 1.2), .8); put('lead', FINAL, (santur if ST == 'wedding' else (lambda m: accord(m, .7)) if ST == 'musette' else vibe if ST == 'lift' else lambda m: brass(m, .5))(ch[0] + 12), .8)
sc = np.ones(N)
for kt in kicks:
    i = int(kt * SR); L = int(.15 * SR)
    if 0 <= i < N: n = min(L, N - i); sc[i:i + n] = np.minimum(sc[i:i + n], .4 + .6 * (np.arange(n) / L) ** .7)
for b in ('bass', 'chord'): bus[b] *= sc[:, None]
d = int(3 * STEP * SR); e = np.zeros_like(bus['lead']); e[d:, 0] = bus['lead'][:-d, 1] * .2; e[2 * d:, 1] += bus['lead'][:-2 * d, 0] * .12; bus['lead'] += e
G = dict(wedding=dict(kick=.85, bass=.6, clap=.75, hat=.5, perc=.75, lead=.62, chord=.55, fx=.5), lift=dict(kick=.95, bass=.62, clap=.6, hat=.5, perc=.55, lead=.62, chord=.7, fx=.5), musette=dict(kick=.8, bass=.72, clap=.55, hat=.5, perc=.55, lead=.72, chord=.72, fx=.45), street=dict(kick=.9, bass=.72, clap=.62, hat=.45, perc=.6, lead=.6, chord=.6, fx=.5))[ST]
mix = sum(bus[b] * G[b] for b in bus)
if C.get('light'):                           # the light parts, louder or softer by this many dB
    g = np.full(N, 10 ** (C['light'] / 20)); [g.__setitem__(slice(int(a * SR), int(b * SR)), 1.0) for a, b in FULL]; k = int(.06 * SR); mix *= np.convolve(np.pad(g, (k, k), 'edge'), np.ones(k) / k, 'same')[k:-k][:, None]
for a, b in STOPS:                           # the tape stops: the last .22 s before a stop slow down, then silence until b
    i, j, n = int(a * SR), int(b * SR), int(.26 * SR); u = np.arange(n) / n; pos = i + (u - u * u / 2) * n; w = np.stack([np.interp(pos, np.arange(i, i + n), dry) for dry in (mix[i:i + n, 0], mix[i:i + n, 1])], 1) * (1 - u[:, None]) ** 1.2
    tail = mix[i:j].copy(); mix[i:j] = 0; m = min(n, j - i); mix[i:i + m] = w[:m]
mix = mix[:int(LEN * SR)]; fi, fo = int(.006 * SR), int(.5 * SR); mix[:fi] *= np.linspace(0, 1, fi)[:, None]; mix[-fo:] *= np.linspace(1, 0, fo)[:, None] ** 1.5
mix = np.tanh(mix / (np.percentile(np.abs(mix), 99.9) + 1e-9) * 1.35) * .88
wavfile.write(sys.argv[2], SR, mix.astype(np.float32)); r = lambda a, b: 20 * np.log10(np.sqrt((mix[int(a * SR):int(b * SR)] ** 2).mean()) + 1e-6)
print('music_story', ST, f'bpm={60 / BEAT:.1f}', ' '.join(f'full {a:.1f}-{b:.1f}: {r(a, b):.1f} dB' for a, b in FULL), f'start {r(.3, 3):.1f} dB')
