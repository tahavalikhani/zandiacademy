"""sfx_story.py (reels 30-32, 2026-12-24): the extra sounds of the story reels, on top of synth.py. All synthesized: no samples.
usage: python3 sfx_story.py <sfx_dir>
  museum: alarm error glass laser tink tiptoe zap      paper: paper flip rip snip pen press key spin roll bell crickets cork
  people (reels 36-38): boing swoosh_dn shutter steps ring crowd lift doors wind sizzle horn"""
import sys, os
import numpy as np
import scipy.signal as ss
from scipy.io import wavfile
SR = 48000; OUT = sys.argv[1]; rng = np.random.default_rng(5)
T = lambda d: np.arange(int(d * SR)) / SR
N = lambda d: rng.standard_normal(int(d * SR))
bp = lambda x, a, b, o=2: ss.sosfilt(ss.butter(o, [a, b], btype='band', fs=SR, output='sos'), x)
hp = lambda x, f, o=2: ss.sosfilt(ss.butter(o, f, btype='high', fs=SR, output='sos'), x)
lp = lambda x, f, o=2: ss.sosfilt(ss.butter(o, f, btype='low', fs=SR, output='sos'), x)
S = lambda f, t: np.sin(2 * np.pi * f * t)
def save(name, x, peak=.9):
    if x.ndim == 1: x = np.stack([x, x], 1)
    f = int(.005 * SR); x = x / (np.abs(x).max() + 1e-9) * peak; x[-f:] *= np.linspace(1, 0, f)[:, None]
    wavfile.write(os.path.join(OUT, name + '.wav'), SR, x.astype(np.float32))
def at(L, parts):
    y = np.zeros(int(L * SR))
    for t, x in parts: i = int(t * SR); n = min(len(x), len(y) - i); y[i:i + n] += x[:n]
    return y
# museum
t = T(.2); save('alarm', lp(np.sign(S(np.where(t < .1, 880, 660), t)), 2600) * np.minimum(1, t / .004) * np.minimum(1, (.2 - t) / .03))
t = T(.26); save('error', lp(np.sign(S(155, t)) + np.sign(S(164, t)), 1500) * np.where((t < .1) | (t > .13), 1, 0) * np.minimum(1, (.26 - t) / .03))
t = T(.6); save('glass', sum(S(f, t) * np.exp(-t / d) * g for f, d, g in [(2210, .16, .7), (3470, .11, .6), (5120, .08, .5), (1290, .1, .5)]) + bp(N(.6), 2500, 9000) * np.exp(-t / .02) + S(110, t) * np.exp(-t / .06) * 1.4)
t = T(.22); f = 380 + 2600 * np.exp(-t / .045); save('laser', S(1, np.cumsum(f) / SR) * np.exp(-t / .07) + .25 * hp(N(.22), 6000) * np.exp(-t / .03))
t = T(.35); save('tink', S(3150, t) * np.exp(-t / .07) + .5 * S(5230, t) * np.exp(-t / .04) + .3 * bp(N(.35), 3000, 9000) * np.exp(-t / .006))
pz = lambda m, d=.16: (lambda t: (S(440 * 2 ** ((m - 69) / 12), t) + .4 * S(880 * 2 ** ((m - 69) / 12), t)) * np.exp(-t / .045) * np.minimum(1, t / .002))(T(d))
save('tiptoe', at(.62, [(0, pz(64)), (.15, pz(67)), (.3, pz(65)), (.45, pz(70))]))
t = T(.34); save('zap', np.tanh((np.sign(S(92, t)) * .7 + N(.34) * .8) * (.4 + .6 * (S(47, t) > 0)) * 2) * np.exp(-t / .13))
# paper
def thump(f=120, d=.14): t = T(d); return S(1, np.cumsum(f * (.6 + .7 * np.exp(-t / .02))) / SR) * np.exp(-t / .04)
t = T(.22); save('paper', at(.24, [(0, bp(N(.22), 700, 7000) * np.exp(-t / .03)), (.004, thump() * 1.0)]))
t = T(.34); save('flip', bp(N(.34), 1200, 9000) * np.sin(np.pi * t / .34) ** 2 * (1 + .6 * S(38, t)))
t = T(.4); cr = np.clip(rng.random(len(t)) - .985, 0, 1) * 66 * rng.choice([-1, 1], len(t)); save('rip', (bp(cr, 900, 9000) * 1.5 + bp(N(.4), 1800, 9000) * .5) * np.minimum(1, t / .02) * np.minimum(1, (.4 - t) / .08))
sn = lambda f: (lambda t: S(f, t) * np.exp(-t / .02) * .6 + bp(N(.08), 3000, 11000) * np.exp(-t / .012))(T(.08))
save('snip', at(.2, [(0, sn(2900)), (.075, sn(3700) * 1.2)]))
t = T(.36); save('pen', bp(N(.36), 1500, 5200) * (.55 + .45 * S(13, t)) * np.sin(np.pi * t / .36) ** .6)
t = T(.3); save('press', at(.32, [(0, thump(82, .3) * 1.5), (0, bp(N(.3), 300, 2500) * np.exp(-t / .025))]))
t = T(.07); save('key', at(.12, [(0, bp(N(.07), 1800, 8000) * np.exp(-t / .006)), (.002, S(420, t) * np.exp(-t / .012) * .8), (.045, bp(N(.07), 2500, 9000) * np.exp(-t / .004) * .4)]))
t = T(.6); save('spin', bp(N(.6), 500, 3800) * (t / .6) ** 1.3 * (.5 + .5 * S(1, np.cumsum(7 + 10 * t / .6) / SR)))
tk = (lambda t: bp(N(.03), 1500, 6000) * np.exp(-t / .004))(T(.03)); save('roll', at(.8, [(x, tk) for x in np.cumsum(np.linspace(.028, .075, 14)) if x < .76]))
t = T(1.1); save('bell', sum(S(f, t) * np.exp(-t / d) * g for f, d, g in [(1568, .32, .8), (3140, .2, .5), (4710, .1, .3)]) + at(1.1, [(.16, (lambda t: S(1318, t) * np.exp(-t / .34))(T(.9)))]))
ch = lambda: (lambda t: S(4300, t) * (S(62, t) > 0) * np.sin(np.pi * t / .15))(T(.15)); save('crickets', at(1.0, [(.05, ch()), (.24, ch()), (.62, ch()), (.81, ch())]), .5)
t = T(.16); save('cork', S(1, np.cumsum(260 + 700 * t / .16) / SR) * np.exp(-t / .05))
# people: a family, an elevator, a street
t = T(.5); save('boing', S(1, np.cumsum(170 + 210 * np.exp(-t / .12) + 46 * S(17, t) * np.exp(-t / .2)) / SR) * np.exp(-t / .16) * np.minimum(1, t / .004))
def sweep(d, a, b, c):                        # noise through a moving band: from a to b (Hz), loudest at the part c
    t = T(d); n = N(d); y = np.zeros(len(t))
    for i in range(0, len(t), 256): f = a * (b / a) ** (i / len(t)); y[i:i + 256] = bp(n[max(0, i - 512):i + 256], f * .7, min(f * 1.45, 20000), 1)[-len(y[i:i + 256]):]
    u = t / d; return y * np.where(u < c, u / c, (1 - u) / (1 - c)) ** 1.6
save('swoosh_dn', sweep(.36, 5200, 420, .35)); save('wind', sweep(1.1, 260, 2600, .7) + .5 * sweep(1.1, 900, 6000, .75))
ck = lambda f, g=1: (lambda t: (bp(N(.05), f, f * 3.2) * np.exp(-t / .005) + S(f * .4, t) * np.exp(-t / .009) * .5) * g)(T(.05)); save('shutter', at(.2, [(0, ck(2400)), (.062, ck(1700, .8)), (.075, ck(3200, .5))]))
save('steps', at(.95, [(i * .13, thump(104 + 26 * (i % 2), .12) * (.7 + .3 * (i % 2)) + 0) for i in range(7)] + [(i * .13, bp(N(.05), 900, 3600) * np.exp(-T(.05) / .008) * .4) for i in range(7)]))
rg = (lambda t: (S(1245, t) + S(1480, t) * .9 + .3 * S(2490, t)) * (.35 + .65 * (S(21, t) > 0)) * np.minimum(1, t / .01) * np.minimum(1, (.34 - t) / .05))(T(.34)); save('ring', at(1.25, [(0, rg), (.42, rg), (.84, rg * .9)]), .7)
def voice_o(f, d, v):                         # one cheering throat: a buzzy tone through two mouth shapes
    t = T(d); w = 2 * np.pi * np.cumsum(f * (1 + .22 * np.sin(np.pi * t / d) + .012 * S(5.5 + v, t))) / SR; x = sum(np.sin(k * w + v * k) / k for k in range(1, 14))
    return (bp(x, 600 + 90 * v, 1100 + 90 * v, 1) + .5 * bp(x, 2100, 3000, 1)) * np.minimum(1, t / .06) * np.minimum(1, (d - t) / (d * .5))
save('crowd', at(1.7, [(.05 * i, voice_o(f, 1.35 - .05 * i, i)) for i, f in enumerate((210, 262, 330, 392, 180, 440, 294))] + [(x, bp(N(.05), 1100, 4200) * np.exp(-T(.05) / .009) * g) for x, g in zip(np.sort(rng.random(34) * 1.5 + .1), .5 + rng.random(34))]))
bl = lambda f: (lambda t: (S(f, t) + .35 * S(f * 2.76, t) * np.exp(-t / .1) + .16 * S(f * 5.4, t) * np.exp(-t / .04)) * np.exp(-t / .36) * np.minimum(1, t / .002))(T(1.0)); save('lift', at(1.3, [(0, bl(880)), (.24, bl(698.5))]))
t = T(.6); save('doors', bp(N(.6), 180, 1500) * (np.sin(np.pi * t / .6) ** .5) * .5 + at(.6, [(.5, thump(70, .1) * .9), (0, thump(90, .1) * .5)]))
t = T(1.2); cr = np.clip(rng.random(len(t)) - .996, 0, 1) * 250 * rng.choice([-1, 1], len(t)); save('sizzle', (hp(N(1.2), 4200) * .35 + bp(cr, 2500, 12000)) * np.minimum(1, t / .03) * np.exp(-t / .5))
hn = lambda f, d: (lambda t: lp(np.sign(S(f, t)) + np.sign(S(f * 1.26, t)), 2600) * np.minimum(1, t / .01) * np.minimum(1, (d - t) / .03))(T(d)); save('horn', at(.55, [(0, hn(392, .13)), (.19, hn(392, .3))]))
print('sfx_story ok')
