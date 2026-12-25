"""Makes every sound effect and the original background music for the reels.
Nothing is downloaded: every sound is synthesized here, so there are no copyright issues.
Usage: python3 synth.py <out_dir>
"""
import sys, os
import numpy as np
import scipy.signal as ss
from scipy.io import wavfile

SR = 48000
rng = np.random.default_rng(7)
OUT = sys.argv[1] if len(sys.argv) > 1 else "assets/sfx"
os.makedirs(OUT, exist_ok=True)


def t_(d):
    return np.arange(int(d * SR)) / SR


def noise(d):
    return rng.standard_normal(int(d * SR))


def sos_bp(lo, hi, order=2):
    return ss.butter(order, [max(lo, 20), min(hi, SR / 2 - 100)], btype="band", fs=SR, output="sos")


def lp(x, f, order=2):
    return ss.sosfilt(ss.butter(order, min(f, SR / 2 - 100), btype="low", fs=SR, output="sos"), x)


def hp(x, f, order=2):
    return ss.sosfilt(ss.butter(order, f, btype="high", fs=SR, output="sos"), x)


def sweep_filter(x, f_of_t, q=1.2, block=256):
    """Band-pass with a moving center frequency (blockwise)."""
    y = np.zeros_like(x)
    zi = None
    for i in range(0, len(x), block):
        c = f_of_t(i / SR)
        lo, hi = c / (1 + 1 / q), c * (1 + 1 / q)
        sos = sos_bp(lo, hi)
        if zi is None:
            zi = np.zeros((sos.shape[0], 2))
        y[i:i + block], zi = ss.sosfilt(sos, x[i:i + block], zi=zi)
    return y


def sweep_lp(x, f_of_t, block=256):
    y = np.zeros_like(x)
    zi = None
    for i in range(0, len(x), block):
        sos = ss.butter(2, min(max(f_of_t(i / SR), 40), SR / 2 - 200), btype="low", fs=SR, output="sos")
        if zi is None:
            zi = np.zeros((sos.shape[0], 2))
        y[i:i + block], zi = ss.sosfilt(sos, x[i:i + block], zi=zi)
    return y


def chirp(f0, f1, d, curve="exp"):
    t = t_(d)
    if curve == "exp":
        f = f0 * (f1 / f0) ** (t / d)
    else:
        f = f0 + (f1 - f0) * t / d
    return np.sin(2 * np.pi * np.cumsum(f) / SR)


def env_exp(d, tau, attack=0.002):
    t = t_(d)
    e = np.exp(-t / tau)
    a = int(attack * SR)
    if a > 0:
        e[:a] *= np.linspace(0, 1, a)
    return e


def reverb(x, d=1.4, tau=0.35, wet=0.3, bright=5000):
    ir = noise(d) * np.exp(-t_(d) / tau)
    ir = lp(ir, bright)
    ir /= np.sqrt(np.sum(ir ** 2)) + 1e-9
    w = ss.fftconvolve(x, ir)[: len(x) + int(d * SR)]
    out = np.zeros(len(w))
    out[: len(x)] += x
    return out * (1 - wet) + w * wet


def stereo(x, pan=0.0, width=0.0):
    """pan -1..1 ; width adds a tiny delay on one side."""
    l = x * np.sqrt((1 - pan) / 2) * np.sqrt(2)
    r = x * np.sqrt((1 + pan) / 2) * np.sqrt(2)
    if width > 0:
        dl = int(width * SR)
        r = np.concatenate([np.zeros(dl), r])[: len(r)]
    return np.stack([l, r], 1)


def stereo_pan_sweep(x, p0, p1):
    p = np.linspace(p0, p1, len(x))
    return np.stack([x * np.sqrt((1 - p) / 2), x * np.sqrt((1 + p) / 2)], 1) * np.sqrt(2)


def norm(x, peak=0.95):
    m = np.max(np.abs(x)) + 1e-9
    return x / m * peak


def save(name, x):
    if x.ndim == 1:
        x = stereo(x)
    x = norm(x)
    # tiny fade-out to avoid clicks
    f = min(len(x), int(0.004 * SR))
    x[-f:] *= np.linspace(1, 0, f)[:, None]
    wavfile.write(os.path.join(OUT, name + ".wav"), SR, x.astype(np.float32))


# ---------------- sound effects ----------------

def whoosh(d=0.55, f0=250, fpk=2800, f1=700, peak=0.62, p0=-0.6, p1=0.6):
    x = noise(d)
    def f(t):
        u = t / d
        return f0 * (fpk / f0) ** (u / peak) if u < peak else fpk * (f1 / fpk) ** ((u - peak) / (1 - peak))
    y = sweep_filter(x, f, q=1.1)
    t = t_(d)
    u = t / d
    e = np.where(u < peak, (u / peak) ** 2.2, np.exp(-(u - peak) / (1 - peak) * 4.5))
    y = y * e
    y += 0.25 * lp(noise(d), 300) * e
    return stereo_pan_sweep(y, p0, p1)


def swish(d=0.24):
    return whoosh(d, 900, 7000, 2500, 0.55, -0.3, 0.3)


def pop(f0=1100, f1=380, d=0.09):
    y = chirp(f0, f1, d) * env_exp(d, 0.028, 0.001)
    y += 0.3 * hp(noise(d), 3000) * env_exp(d, 0.003, 0)
    return y


def tick(f=2600, d=0.03):
    y = np.sin(2 * np.pi * f * t_(d)) * env_exp(d, 0.006, 0.0005)
    y += 0.5 * hp(noise(d), 4000) * env_exp(d, 0.0015, 0)
    return y


def click():
    d = 0.05
    y = 0.8 * hp(noise(d), 2000) * env_exp(d, 0.002, 0)
    y += np.sin(2 * np.pi * 1700 * t_(d)) * env_exp(d, 0.007, 0.0003)
    y += 0.6 * np.sin(2 * np.pi * 420 * t_(d)) * env_exp(d, 0.012, 0.0005)
    return y


def toggle():
    a = click()
    d = 0.12
    b = 0.9 * chirp(520, 900, d) * env_exp(d, 0.03, 0.001)
    y = np.zeros(int(0.16 * SR))
    y[: len(a)] += a
    o = int(0.035 * SR)
    y[o:o + len(b)] += b
    return y


def impact(d=1.4, big=False):
    t = t_(d)
    sub = chirp(130 if big else 110, 38, 0.35)
    sub = np.concatenate([sub, np.sin(2 * np.pi * 38 * t_(d))])
    sub = sub[: len(t)] * env_exp(d, 0.55 if big else 0.35, 0.001)
    body = lp(noise(d), 1800) * env_exp(d, 0.09, 0)
    crack = hp(noise(d), 2500) * env_exp(d, 0.02, 0)
    y = np.tanh(1.6 * sub) + 0.55 * body + 0.35 * crack
    if big:
        y = reverb(y, 2.0, 0.6, 0.35, 3000)
    return y


def riser(d=1.6):
    t = t_(d)
    u = t / d
    n = sweep_filter(noise(d), lambda tt: 400 * (9000 / 400) ** (tt / d), q=1.5)
    tone = chirp(180, 1400, d)
    trem = 0.5 + 0.5 * np.sin(2 * np.pi * np.cumsum(4 + 22 * u) / SR)
    y = (0.8 * n + 0.25 * tone * trem) * (u ** 2.5)
    return stereo(reverb(y, 0.8, 0.25, 0.25), 0, 0.012)


def typing(n=6, gap=0.075):
    d = n * gap + 0.1
    y = np.zeros(int(d * SR))
    for i in range(n):
        o = int((i * gap + rng.uniform(-0.012, 0.012)) * SR)
        o = max(o, 0)
        dd = 0.04
        k = sweep_filter(noise(dd), lambda tt: rng.uniform(2500, 4500), q=2.0) * env_exp(dd, 0.006, 0)
        k += 0.5 * np.sin(2 * np.pi * rng.uniform(180, 260) * t_(dd)) * env_exp(dd, 0.01, 0)
        y[o:o + len(k)] += k * rng.uniform(0.7, 1.0)
    return y


def ding():
    def bell(f, d=0.9):
        t = t_(d)
        return (np.sin(2 * np.pi * f * t) + 0.35 * np.sin(2 * np.pi * f * 2.0 * t) * np.exp(-t / 0.12)
                + 0.15 * np.sin(2 * np.pi * f * 3.01 * t) * np.exp(-t / 0.06)) * env_exp(d, 0.32, 0.001)
    a, b = bell(1318.5), bell(1975.5)
    y = np.zeros(int(1.1 * SR))
    y[: len(a)] += a
    o = int(0.1 * SR)
    y[o:o + len(b)] += b
    return stereo(reverb(y, 1.0, 0.3, 0.2), 0, 0.008)


def coins():
    y = np.zeros(int(0.7 * SR))
    for i, o in enumerate([0, 0.075, 0.16]):
        d = 0.35
        t = t_(d)
        c = sum(np.sin(2 * np.pi * f * rng.uniform(0.97, 1.03) * t) * np.exp(-t / rng.uniform(0.05, 0.14))
                for f in [2650, 3970, 5230, 6810])
        c *= env_exp(d, 0.2, 0.0005)
        s = int(o * SR)
        y[s:s + len(c)] += c * (1 - 0.2 * i)
    y += 0.3 * hp(noise(0.7), 5000) * env_exp(0.7, 0.04, 0)
    return stereo(reverb(y, 0.7, 0.2, 0.2), 0, 0.006)


def shimmer(d=0.7, n=18):
    y = np.zeros((int((d + 0.1) * SR), 2))
    for i in range(n):
        o = int(rng.uniform(0, d) * SR)
        f = rng.uniform(3000, 8000)
        dd = 0.06
        b = np.sin(2 * np.pi * f * t_(dd)) * env_exp(dd, 0.015, 0.001) * (1 - o / SR / d * 0.7)
        y[o:o + len(b)] += stereo(b, rng.uniform(-0.8, 0.8))
    return y


def glitch(d=0.22):
    n = int(d * SR)
    y = np.zeros(n)
    i = 0
    while i < n:
        seg = int(rng.uniform(0.008, 0.03) * SR)
        kind = rng.integers(3)
        tt = t_(seg / SR)
        if kind == 0:
            s = np.sign(np.sin(2 * np.pi * rng.uniform(200, 1500) * tt))
        elif kind == 1:
            s = np.repeat(rng.uniform(-1, 1, seg // 20 + 1), 20)[:seg]
        else:
            s = np.zeros(seg)
        y[i:i + seg] = s[: len(y[i:i + seg])] * rng.uniform(0.4, 1)
        i += seg
    return lp(y, 7000) * 0.8


def stamp():
    d = 0.5
    y = np.tanh(2 * chirp(170, 60, d) * env_exp(d, 0.09, 0.001))
    y += 0.6 * lp(noise(d), 2500) * env_exp(d, 0.03, 0)
    y += 0.4 * hp(noise(d), 3000) * env_exp(d, 0.006, 0)
    return reverb(y, 0.6, 0.15, 0.15)


def success():
    notes = [1046.5, 1318.5, 1568.0, 2093.0]
    y = np.zeros(int(0.9 * SR))
    for i, f in enumerate(notes):
        d = 0.4
        t = t_(d)
        b = (np.sin(2 * np.pi * f * t) + 0.3 * np.sin(2 * np.pi * 2 * f * t)) * env_exp(d, 0.12, 0.002)
        o = int(i * 0.065 * SR)
        y[o:o + len(b)] += b * (0.8 + 0.07 * i)
    return stereo(reverb(y, 1.0, 0.3, 0.25), 0, 0.01)


def swoosh_up():
    d = 0.22
    y = chirp(380, 1700, d) * env_exp(d, 0.08, 0.004)
    return y + 0.3 * whoosh(d, 800, 5000, 3000, 0.6, 0, 0)[:, 0]


def scrub(n=14, d=0.55):
    y = np.zeros(int((d + 0.05) * SR))
    for i in range(n):
        u = i / (n - 1)
        o = int(d * (1 - (1 - u) ** 1.8) * SR)
        k = tick(rng.uniform(2000, 3200), 0.02)
        y[o:o + len(k)] += k * 0.8
    return y


def bubble():
    return pop(700, 1500, 0.07) * 0.9


def thud():
    d = 0.3
    return np.tanh(1.8 * chirp(140, 55, d) * env_exp(d, 0.07, 0.001))


def crash(d=2.2):
    y = hp(noise(d), 4500) * env_exp(d, 0.55, 0.001)
    y += 0.5 * sweep_filter(noise(d), lambda t: 6000, q=0.8) * env_exp(d, 0.3, 0.001)
    return stereo(reverb(y, 1.5, 0.5, 0.3), 0, 0.01)


def reverse_whoosh(d=0.9):
    w = whoosh(d, 300, 5000, 5000, 0.98, 0.5, -0.5)
    return w


def fall(d=0.7):
    """a pitch falling fast (a number crashing): a bright tone diving from 1.3 kHz to 110 Hz, with a little noise."""
    t = t_(d)
    x = chirp(1300, 110, d) * 0.7 + chirp(1950, 165, d) * 0.25
    x += lp(noise(d), 3000) * 0.08
    return x * np.minimum(1, t / 0.01) * (1 - t / d) ** 1.4


def sparkle(d=0.6, n=10):
    """a few tiny high ticks spreading out (sparks, lime sparkles)."""
    x = np.zeros(int(d * SR))
    rng_ = np.random.default_rng(3)
    for k in range(n):
        i = int(rng_.uniform(0, d * 0.7) * SR); f = rng_.uniform(3000, 7000)
        g = np.sin(2 * np.pi * f * t_(0.05)) * env_exp(0.05, 0.012)
        x[i:i + len(g)] += g[: len(x) - i] * rng_.uniform(.3, 1)
    return x


SFX = {
    "whoosh": lambda: whoosh(),
    "whoosh_long": lambda: whoosh(0.85, 200, 3200, 600, 0.6, 0.7, -0.7),
    "swish": swish,
    "pop": lambda: pop(),
    "pop_hi": lambda: pop(1600, 600, 0.07),
    "pop_lo": lambda: pop(800, 260, 0.11),
    "bubble": bubble,
    "tick": lambda: tick(),
    "click": click,
    "toggle": toggle,
    "impact": lambda: impact(),
    "boom": lambda: impact(2.4, big=True),
    "riser": lambda: riser(1.6),
    "riser_short": lambda: riser(0.9),
    "type4": lambda: typing(4, 0.085),
    "type8": lambda: typing(8, 0.07),
    "type12": lambda: typing(12, 0.065),
    "ding": ding,
    "coins": coins,
    "shimmer": lambda: shimmer(),
    "glitch": lambda: glitch(),
    "stamp": stamp,
    "success": success,
    "swoosh_up": swoosh_up,
    "scrub": lambda: scrub(),
    "thud": thud,
    "crash": lambda: crash(),
    "rev": lambda: reverse_whoosh(),
    "fall": lambda: fall(),
    "sparkle": lambda: sparkle(),
}

if __name__ == "__main__":
    for k, fn in SFX.items():
        save(k, fn())
    print("sfx:", len(SFX))
