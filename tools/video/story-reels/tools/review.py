"""review.py <reel.mp4> <out_dir>: looks at a FINISHED video. Longest time without a new picture or a camera move, first picture against last, loudness, sheets of 2 pictures a second."""
import sys, subprocess, numpy as np, os
v, o = sys.argv[1:3]; W, H = 90, 160
raw = subprocess.run(['ffmpeg','-v','error','-i',v,'-vf',f'scale={W}:{H}','-pix_fmt','rgb24','-f','rawvideo','-'],capture_output=True).stdout
f = np.frombuffer(raw, np.uint8).reshape(-1, H, W, 3).astype(float); d = np.abs(np.diff(f, axis=0)).mean((1, 2, 3))
cuts = [0] + [i + 1 for i in range(len(d)) if d[i] > 22 and d[i] == d[max(0, i - 4):i + 5].max()] + [len(f)]
print('cuts at', ' '.join(f'{c / 30:.1f}' for c in cuts)); g = np.diff(cuts) / 30; print(f'pictures {len(g)}, average {g.mean():.2f} s, longest {g.max():.2f} s at {cuts[int(g.argmax())] / 30:.1f}')
for a, b in zip(cuts, cuts[1:]):                  # inside a long picture: how far the view travels in half a second
    if (b - a) / 30 > 2: m = [np.abs(f[min(i + 15, b - 1)] - f[i]).mean() for i in range(a, b - 15, 15)]; print(f'  {a / 30:.1f}-{b / 30:.1f}: change each half second', ' '.join(f'{x:.0f}' for x in m))
print(f'first picture against last: {np.abs(f[0] - f[-1]).mean():.1f}')
e = subprocess.run(['ffmpeg','-i',v,'-af','ebur128=peak=true','-f','null','-'],capture_output=True,text=True).stderr.splitlines(); print([x.strip() for x in e if x.strip().startswith(('I:','Peak:'))][-2:])
n = len(f) / 30
for k in range(int(np.ceil(n / 14))): subprocess.run(['ffmpeg','-v','error','-y','-ss',str(k * 14),'-t','14','-i',v,'-vf','fps=2,scale=280:-1,tile=7x4:padding=4:color=gray','-frames:v','1',os.path.join(o, f'rev{k}.png')])
