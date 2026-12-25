"""Builds voice.json for voice_join.py out of a short line list, so no window is typed by hand.
usage: python3 mkvoice.py <reel folder>    reads plan.json: {"takes": …, "lines": [[gap, "take", first_word, last_word, "caption" ], …]}
first_word/last_word = numbers of the words in that take's word list; the window runs from the middle of the pause before to the middle of the pause after."""
import json, sys, os
R = sys.argv[1]; P = json.load(open(R + '/plan.json')); W = {k: json.load(open(os.path.join(R, t['words']))) for k, t in P['takes'].items()}
def win(k, a, b):
    w = W[k]; lo = 0 if a == 0 else (w[a - 1]['end'] + w[a]['start']) / 2; hi = (w[b]['end'] + w[b + 1]['start']) / 2 if b + 1 < len(w) else w[b]['end'] + .3
    return [k, round(lo, 3), round(hi, 3)]
# {"take": "q", "words": [0, 0], "gap": .12, "win": [a, b]} at the end of a line = one more voice after it. A line may also carry its own window as two more numbers (null = the automatic one)
L = []
for gap, k, a, b, *o in P['lines']:
    then = [x for x in o if isinstance(x, dict)]; o = [x for x in o if not isinstance(x, dict)]
    q = win(k, a, b); o += [None] * (2 - len(o)); L.append([gap, [[k, o[0] if o[0] is not None else q[1], o[1] if o[1] is not None else q[2]]], ' '.join(x['text'] for x in W[k][a:b + 1])])
    for d in then:                                    # a French question right after the Persian words, in the same line, so the line numbers in story.js stay
        k2, i, j = d['take'], *d['words']; L[-1][1] += [d.get('gap', .12), [k2] + (d.get('win') or win(k2, i, j)[1:])]; L[-1][2] += ' ' + ' '.join(x['text'] for x in W[k2][i:j + 1])
json.dump({"speed": P.get('speed', 1.1), "takes": P['takes'], "tail": P.get('tail', .4), "lines": L}, open(R + '/voice.json', 'w'), ensure_ascii=False, indent=1)
for i, l in enumerate(L): print(i, l[0], l[2])
