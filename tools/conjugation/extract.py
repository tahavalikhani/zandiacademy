# Stream French Wiktionary (kaikki.org JSONL, French words) from stdin and keep
# only what the conjugation tool needs. See tools/conjugation/README.md for the
# URL and the licence.
#
#   curl -sS "<url>" | python3 -I tools/conjugation/extract.py verbs.jsonl others.txt
#
# verbs.jsonl  one line per verb whose entry carries a «Conjugaison:français/…»
#              table: the word, the table's page, its forms, its group («1ᵉʳ
#              groupe») and whether EVERY sense is marked archaic or obsolete.
#              No definitions, no translations.
# others.txt   every headword that is something other than a verb — «lui»,
#              «comme», «été», «choses», lower-cased. build.py uses it only to stop such words
#              counting as uses of a verb they happen to spell («luire»,
#              «commer»), which would otherwise rank those near the top.
import sys
import json

out = open(sys.argv[1], 'w', encoding='utf-8')
others = set()
n = kept = 0
OLD = {'archaic', 'obsolete'}

for line in sys.stdin:
    n += 1
    try:
        e = json.loads(line)
    except Exception:
        continue
    word = e.get('word') or ''
    pos = e.get('pos')
    if pos != 'verb':
        # Plurals and feminines too («choses», «livres»): Wiktionary files them
        # as «Forme de nom» entries of their own.
        if word and ' ' not in word:
            others.add(word.lower())
        continue
    # A «Forme de verbe» entry is an inflected form («prends»), with one
    # exception: Wiktionary files many reflexive verbs that way — «se laver»,
    # «se réveiller» — and those carry the reflexive table.
    if (e.get('pos_title') or '').startswith('Forme') and not word.startswith(('se ', 's’')):
        continue
    forms = []
    source = ''
    for f in e.get('forms', []):
        src = f.get('source') or ''
        if not src.startswith('Conjugaison:français/'):
            continue
        source = source or src
        if src != source:
            continue  # a second table on the same page; the first is the headword's
        forms.append([f.get('form'), f.get('tags', [])])
    if not word or not forms:
        continue
    group = next((t for t in (e.get('raw_tags') or []) if 'groupe' in t), '')
    senses = e.get('senses') or []
    old = bool(senses) and all(OLD & set(s.get('tags') or []) for s in senses)
    out.write(json.dumps({'w': word, 's': source.split('/', 1)[1], 'g': group, 'o': old, 'f': forms},
                         ensure_ascii=False) + '\n')
    kept += 1

with open(sys.argv[2], 'w', encoding='utf-8') as fh:
    fh.write('\n'.join(sorted(others)))

print('DONE lines', n, 'verbs', kept, 'other headwords', len(others), flush=True)
