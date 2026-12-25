"""sfx_drama.py: the dramatic sounds of the academy's story reels. All synthesized here: no samples, no copyright.
usage: python3 sfx_drama.py <sfx_dir>
  thunder rattle doorbell gasp dun glint heart puffin tweet plop kel fountain feedback tapestop applause"""
import sys, os
import numpy as np
import scipy.signal as ss
from scipy.io import wavfile
SR = 48000; OUT = sys.argv[1]; rng = np.random.default_rng(11)
T = lambda d: np.arange(int(d * SR)) / SR
N = lambda d: rng.standard_normal(int(d * SR))
F = lambda x, f, k, o=2: ss.sosfilt(ss.butter(o, f, btype=k, fs=SR, output='sos'), x)
bp = lambda x, a, b, o=2: F(x, [a, b], 'band', o); hp = lambda x, f: F(x, f, 'high'); lp = lambda x, f: F(x, f, 'low')
S = lambda f, t: np.sin(2 * np.pi * f * t); glide = lambda f: np.cumsum(f) / SR
def save(name, x, peak=.9):
    f = int(.012 * SR); x = x / (np.abs(x).max() + 1e-9) * peak; x[-f:] *= np.linspace(1, 0, f)
    wavfile.write(os.path.join(OUT, name + '.wav'), SR, np.stack([x, x], 1).astype(np.float32))
def at(L, parts):
    y = np.zeros(int(L * SR))
    for t, x in parts:
        i = int(t * SR); n = min(len(x), len(y) - i); y[i:i + n] += x[:n]
    return y
hz = lambda m: 440 * 2 ** ((m - 69) / 12)
def saw(f, t): return sum(np.sin(2 * np.pi * f * n * t) / n for n in range(1, min(24, int(9000 / f)) + 1))
t = T(1.7); crack = bp(N(1.7), 700, 7000) * (np.exp(-t / .05) + .5 * np.exp(-np.abs(t - .13) / .03)); roll = lp(N(1.7), 170) * 5 * np.exp(-t / .5) * (.6 + .4 * S(5.3, t) * S(2.1, t)); save('thunder', np.tanh(crack * .8 + roll))
cl = lambda f: (lambda t: (S(f, t) + .6 * S(f * 2.71, t) + .3 * S(f * 4.2, t)) * np.exp(-t / .028))(T(.12)); save('rattle', at(1.0, [(x, cl(f) * g) for x, f, g in zip(np.cumsum(rng.uniform(.028, .06, 20)), rng.uniform(2300, 4300, 20), rng.uniform(.4, 1, 20)) if x < .86]))
bl = lambda f, d=.9: (lambda t: (S(f, t) + .4 * S(2 * f, t) * np.exp(-t / .2) + .22 * S(3.01 * f, t) * np.exp(-t / .1)) * np.exp(-t / .38) * np.minimum(1, t / .003))(T(d)); save('doorbell', at(1.3, [(0, bl(hz(76))), (.36, bl(hz(72)))]))
t = T(.42); e = np.sin(np.pi * np.minimum(1, t / .42)) ** .7 * (t / .42) ** .8; n = N(.42); save('gasp', (bp(n, 900, 1500) + .9 * bp(n, 2200, 3300) + .3 * hp(n, 5000)) * e)
ch = lambda ms, d: (lambda t: sum(lp(saw(hz(m) * q, t), 3400) for m in ms for q in (.996, 1.004)) * np.minimum(1, t / .006) * np.exp(-t / (d * .42)) + 2.2 * S(1, glide(48 + 70 * np.exp(-t / .03))) * np.exp(-t / .22))(T(d)); save('dun', np.tanh(at(1.7, [(0, ch((45, 57, 60, 63), .34) * .8), (.2, ch((44, 56, 59, 62, 68), 1.45))]) * .32))
t = T(.6); save('glint', sum(S(f, t) * np.exp(-t / d) * np.clip((t - o) * 900, 0, 1) for f, d, o in ((3136, .12, 0), (4186, .15, .05), (6272, .2, .1))) + .1 * hp(N(.6), 8000) * np.exp(-t / .12))
bt = lambda f, g: (lambda t: S(1, glide(f * (.7 + .8 * np.exp(-t / .02)))) * np.exp(-t / .06) * g + bp(N(.2), 90, 420) * np.exp(-t / .02) * g * .5)(T(.2)); save('heart', np.tanh(at(.42, [(0, bt(62, 1.2)), (.16, bt(54, 1))]) * 1.5))
t = T(.24); save('puffin', bp(N(.24), 500, 2600) * np.exp(-((t - .06) / .05) ** 2) + S(1, glide(180 + 520 * t / .24)) * np.exp(-t / .07) * .7)
tw = lambda f: (lambda t: S(1, glide(f + 900 * np.sin(np.pi * t / .09))) * np.sin(np.pi * t / .09))(T(.09)); save('tweet', at(1.0, [(x, tw(f)) for x, f in ((0, 2600), (.12, 3000), (.34, 2700), (.46, 3100), (.7, 2600), (.82, 2950))]))
t = T(.3); save('plop', S(1, glide(320 + 900 * (t / .3) ** 2)) * np.exp(-t / .06) + at(.3, [(.07, (lambda t: S(1, glide(700 + 900 * t / .1)) * np.exp(-t / .03) * .5)(T(.12)))]))
def kelv(f, d, v):   # the ululation at weddings: a high voice that flutters
    t = T(d); fl = .5 + .5 * np.sign(S(11.5 + v * .4, t)); fl = lp(fl, 45); p = 2 * np.pi * glide(f * (1 + .05 * np.minimum(1, t / .2) + .07 * fl)); x = sum(np.sin(k * p) / k for k in range(1, 9))
    return (bp(x, 900, 1900) + .8 * bp(x, 2700, 4000)) * (.35 + .65 * fl) * np.minimum(1, t / .07) * np.minimum(1, (d - t) / .25)
save('kel', at(1.75, [(0, kelv(760, 1.6, 0)), (.1, kelv(905, 1.5, 1) * .8), (.22, kelv(680, 1.4, 2) * .7)]))
t = T(1.1); save('fountain', bp(N(1.1), 1200, 6500) * np.minimum(1, t / .06) * np.minimum(1, (1.1 - t) / .4) * .5 + at(1.1, [(x, (lambda t, f: S(1, glide(f + 500 * t / .06)) * np.exp(-t / .018))(T(.07), f) * .5) for x, f in zip(rng.uniform(.05, .95, 26), rng.uniform(600, 1500, 26))]))
t = T(.55); save('feedback', (S(1, glide(2050 + 320 * np.minimum(1, t / .25))) + .4 * S(3170, t)) * np.sin(np.pi * t / .55) ** 1.4)
t = T(.6); save('tapestop', lp(np.sign(S(1, glide(330 * np.maximum(.02, 1 - t / .5) ** 1.6))) + np.sign(S(1, glide(495 * np.maximum(.02, 1 - t / .5) ** 1.6))), 2400) * np.minimum(1, (.6 - t) / .1))
c1 = lambda: (lambda t, f: bp(N(.05), f, f * 2.6) * np.exp(-t / .009))(T(.05), rng.uniform(800, 1500)); save('applause', at(1.5, [(x, c1() * g) for x, g in zip(np.sort(rng.random(170) * 1.35), rng.uniform(.3, 1, 170))]) * np.minimum(1, (1.5 - T(1.5)) / .6))
print('sfx_drama ok')
