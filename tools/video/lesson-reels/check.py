#!/usr/bin/env python3
"""
Check a lesson reel's text before anything is rendered. make.sh runs it first
and stops on a failure.

    python3 tools/video/lesson-reels/check.py REEL.json

The Persian rules are the phrase reel's (../phrase-reel/check.py): no Arabic
ي/ك, no Latin digits, «می» joined by ZWNJ. Then the shape of each type:
  conjugation  every row has a pronoun, a form and its Persian; one voice line per row
  sentence     every part has its Persian; the voice reads the whole sentence,
               each part, then the whole sentence again, so it has parts + 2 lines
French: no Persian letters, a thin no-break space (U+202F) before ! ? ; :
"""
import json
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / "phrase-reel"))
from check import persian  # noqa: E402

FA = re.compile(r"[؀-ۿ]")


def french(t, where, errors):
    if FA.search(t):
        errors.append(f"{where}: Persian letters in the French «{t}»")
    if re.search(r"[^ ][!?;:]", t) or re.search(r" [!?;:]", t):
        errors.append(f"{where}: «{t}» needs U+202F before ! ? ; :")


def main(path):
    r = json.loads(Path(path).read_text(encoding="utf-8"))
    errors = []
    for k in ("slug", "type", "hook", "voice"):
        if k not in r:
            errors.append(f"missing «{k}»")
    for i, h in enumerate(r.get("hook", [])):
        persian(h, f"hook {i + 1}", errors)
    for i, v in enumerate(r.get("voice", [])):
        french(v, f"voice {i + 1}", errors)
    if r.get("type") == "conjugation":
        persian(r["verb_fa"], "verb_fa", errors)
        persian(r["tense_fa"], "tense_fa", errors)
        for i, row in enumerate(r["rows"]):
            for k in ("p", "f", "fa"):
                if not row.get(k):
                    errors.append(f"row {i + 1}: missing «{k}»")
            persian(row["fa"], f"row {i + 1} fa", errors)
            french(row["p"] + row["f"], f"row {i + 1}", errors)
            if row.get("t_fa"):
                persian(row["t_fa"], f"row {i + 1} t_fa", errors)
        if len(r["voice"]) != len(r["rows"]):
            errors.append(f"{len(r['voice'])} voice lines for {len(r['rows'])} rows")
    elif r.get("type") == "sentence":
        persian(r["fa"], "fa", errors)
        parts = [c for ln in r["lines"] for c in ln if len(c) > 1]
        for c in parts:
            persian(c[1], f"part «{c[0]}»", errors)
            french(c[0], f"part «{c[0]}»", errors)
        if len(r["voice"]) != len(parts) + 2:
            errors.append(f"{len(r['voice'])} voice lines for {len(parts)} parts (want parts + 2)")
        if len(r["lines"]) != 2:
            errors.append("the sentence is laid out on two lines")
    else:
        errors.append(f"unknown type «{r.get('type')}»")
    for e in errors:
        print("FAIL", e)
    print(f"{path}: {len(errors)} failures")
    return 1 if errors else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1]))
