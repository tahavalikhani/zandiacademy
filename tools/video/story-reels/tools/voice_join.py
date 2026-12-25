"""voice_join.py (reels 36-38, 2026-12-24): one voice out of whole phrases from several takes (a new take + lines recorded for earlier reels).
Nothing is ever cut inside a phrase: you give a rough window [a,b] around each phrase, and the real first and last sound are read from the audio
(40 ms is kept before, 90 ms after). Pieces are matched in loudness, sped up (1.1x) and laid with the pauses you ask for.
usage: python3 voice_join.py reels/NN/voice.json out_dir
voice.json: {"speed":1.1, "takes":{"a":{"file":"…wav|mp3","speed":1.1,"words":"el.json"}, …},
             "lines":[[gap_before_seconds, [["a",t0,t1], …pieces, a number between two pieces = the pause between them], "the caption line"], …], "tail":.4}
A caption line break inside one piece is written " | " in the text. A cut that lands inside speech (louder than -24 dB; a breath before a word is quieter) stops the tool: move the window into a pause.
"words" (optional): [{text,start,end}] of that take; without it a line's word times are spread over the sound by letters.
Writes voice.wav + voice.mp3, words.json, words.js, script.txt into out_dir."""
import sys, os, json, re, subprocess, tempfile
import numpy as np, scipy.signal as ss
from scipy.io import wavfile
spec = json.load(open(sys.argv[1])); out = sys.argv[2]; SR = 44100; base = os.path.dirname(os.path.abspath(sys.argv[1])); os.makedirs(out, exist_ok=True)
def load(f, sp):
    f = f if os.path.isabs(f) else os.path.join(base, f)
    with tempfile.TemporaryDirectory() as d:
        subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', f, '-ac', '1', '-ar', str(SR)] + (['-af', f'atempo={sp}'] if sp != 1 else []) + [d + '/x.wav'], check=True)
        x = wavfile.read(d + '/x.wav')[1]
    return x.astype(np.float64) / 32768
def env(x):                                             # level in dB every 5 ms
    n = int(.005 * SR); p = np.convolve(x ** 2, np.ones(3 * n) / 3 / n, 'same')[::n]; return 10 * np.log10(p + 1e-12)
def loud(x):                                            # K-weighted level of the spoken parts
    y = ss.sosfilt(ss.butter(2, 100, 'high', fs=SR, output='sos'), x); y = y + .6 * ss.sosfilt(ss.butter(1, 1500, 'high', fs=SR, output='sos'), y)
    e = env(y); return 10 * np.log10(np.mean(10 ** (e[e > np.percentile(e, 95) - 22] / 10)))
T = {}
for k, t in spec['takes'].items():
    sp = t.get('speed', spec.get('speed', 1.1)); x = load(t['file'], sp); W = json.load(open(os.path.join(base, t['words']))) if t.get('words') else None
    T[k] = dict(x=x, sp=sp, e=env(x), pk=np.percentile(env(x), 97), W=W)
first = spec['lines'][0][1][0][0]; ref = spec.get('level') or loud(T[first]['x'])
parts, words, lines, pos, report, bad = [], [], [], 0.0, [], []
def put(x): 
    global pos
    parts.append((int(round(pos * SR)), x)); pos += len(x) / SR
for li, (gap, pieces, text) in enumerate(spec['lines']):
    pos += gap; split = [x.split(' ') for x in text.split(' | ')]; toks = [w for x in split for w in x]; got = []
    for p in pieces:
        if isinstance(p, (int, float)): pos += p; continue
        k, a, b = p[:3]; t = T[k]; sp = t['sp']; i0, i1 = int(a / sp / .005), int(b / sp / .005); q = np.where(t['e'][i0:i1] > t['pk'] - 45)[0]
        s, e = (i0 + q[0]) * .005, (i0 + q[-1] + 1) * .005
        edge = [round(t['e'][max(0, i0 + q[0] - 12):i0 + q[0]].min() - t['pk']) if i0 + q[0] > 12 else -99, round(t['e'][i0 + q[-1] + 1:i0 + q[-1] + 24].min() - t['pk'])]
        if max(edge) > -24: bad.append(f'line {li} {k} {a}-{b}: cut inside the sound {edge}')
        A, B = max(0, s - .04), e + .09; y = t['x'][int(A * SR):int(B * SR)].copy(); f = int(.008 * SR); y[:f] *= np.linspace(0, 1, f); y[-f * 3:] *= np.linspace(1, 0, f * 3)
        lv = loud(t['x']) if len(p) < 4 else loud(t['x']) - p[3]; y *= 10 ** ((ref - lv) / 20)
        t0 = pos + (s - A)
        if t['W']: got += [dict(w=w['text'], s=t0 + w['start'] / sp - s, e=t0 + w['end'] / sp - s) for w in t['W'] if a - .03 <= (w['start'] + w['end']) / 2 <= b + .03]
        report.append(f"   {k} {s * sp:.2f}-{e * sp:.2f} at {t0:.2f}  before/after the phrase: {edge[0]}/{edge[1]} dB  gain {ref - lv:+.1f}"); put(y); pos -= .09; end = pos
    if len(got) != len(toks): raise SystemExit(f'line {li}: {len(toks)} words in the text, {len(got)} in the take: {[w["w"] for w in got]}')
    for x in split:
        for tk in x: w = got.pop(0); words.append(dict(w=tk, s=max(0, w['s']), e=w['e'], line=len(lines)))
        lines.append(' '.join(x))
    words[-1]['e'] = min(words[-1]['e'], end)
N = int((pos + .09 + spec.get('tail', .4)) * SR); v = np.zeros(N)
for a, x in parts: v[a:a + len(x)] += x
pk = np.abs(v).max(); v *= min(1, .89 / pk)
wavfile.write(out + '/voice.wav', SR, (v * 32767).astype(np.int16)); subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', out + '/voice.wav', '-b:a', '256k', out + '/voice.mp3'], check=True)
# every phrase after a pause starts exactly at its first sound
E = env(v); on = E > np.percentile(E, 97) - 45; i = 0; st = []; en = []
while i < len(on):
    j = i
    while j < len(on) and on[j] == on[i]: j += 1
    if not on[i] and (j - i) * .005 >= .09: st.append(j * .005); en.append(i * .005)
    i = j
for i, w in enumerate(words):
    n = [b for b in st if abs(b - w['s']) < .2 and (i == 0 or b > words[i - 1]['s'] + .12)]
    if n and (i == 0 or w['line'] != words[i - 1]['line'] or w['s'] - words[i - 1]['e'] > -.05): w['s'] = min(n, key=lambda b: abs(b - w['s'])) - .02
    if i: w['s'] = max(w['s'], words[i - 1]['s'] + .05)
for i, w in enumerate(words):
    e = min(w['e'] + .02, words[i + 1]['s'] - .02 if i + 1 < len(words) else N / SR - .05); c = [a for a in en if w['s'] + .08 < a < e]; w['e'] = max(w['s'] + .04, c[0] if c else e)
    w['s'], w['e'] = round(w['s'], 2), round(w['e'], 2)
json.dump(words, open(out + '/words.json', 'w'), ensure_ascii=False, indent=0); open(out + '/script.txt', 'w').write('\n'.join(lines) + '\n')
J = lambda k: json.dumps([w[k] for w in words], ensure_ascii=False)
open(out + '/words.js', 'w').write(f"// word times (voice seconds) of voice.mp3 (tools/voice_join.py)\nwindow.WW = {J('w')};\nwindow.WT = {J('s')};\nwindow.WE = {J('e')};\nwindow.WL = {J('line')};\n")
print('\n'.join(report)); print('\n'.join('CUT INSIDE SPEECH: ' + b for b in bad)); print('length %.2f' % (N / SR), 'level', round(ref, 1), 'peak', round(20 * np.log10(np.abs(v).max()), 1))
for k in range(len(lines)): print(k, ' '.join(f"{w['w']}@{w['s']:.2f}" for w in words if w['line'] == k))
sys.exit(bool(bad))
