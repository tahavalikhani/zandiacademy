#!/usr/bin/env python3
"""
Builds the conjugation tool's data files: /conjugation/, صرف فعل.

NEVER RUN BY WORDPRESS. The offline half of the feature, the way
tools/dictionary/build.py is the offline half of /dictionary/. It reads two
downloads (README.md beside this file gives the exact URLs) and writes small
JSON files the theme reads at request time. The output is committed; the
inputs are not.

    python3 -I tools/conjugation/build.py <work-dir> <theme-dir>

<work-dir> must hold:
    verbs.jsonl         extract.py's verb tables (French Wiktionary)
    others.txt          extract.py's list of headwords that are not verbs
    fra_sentences.tsv   Tatoeba, French — only to ORDER and SELECT verbs, never shown

WHAT IS IN IT, AND WHAT IS NOT

Every French verb Wiktionary conjugates that a learner could plausibly meet —
one that occurs, in its own forms, in Tatoeba's 730,000 French sentences —
with its table as Wiktionary's «Conjugaison» page gives it. No meaning and no
translation: the owner asked for conjugation only (7 December 2026), and that
is what frees this from the dictionary's 375 verbs, the ones that happened to
have a Persian translation. Verbs whose every sense Wiktionary marks archaic or
obsolete are left out («estre», «doloir»).

The tenses, the pronoun split and the filing key are the dictionary's own,
imported from tools/dictionary/build.py rather than copied, so the two cannot
drift: a verb is filed under the same key and drawn from the same table in
both.

Nothing here writes, translates or guesses a form. Every form on the site is
one a Wiktionary editor's template produced.

WHAT IS STORED, AND WHAT IS REBUILT — AND WHY THAT IS SAFE

Stored whole, Wiktionary's table is about 3 KB a verb, most of it repetition:
the pronoun written into every form («que j’aie aidé»), and eight compound
tenses that are the helper verb's simple tense plus the past participle
(«aurais» + «aidé»). So a verb stores its eight simple tenses only, as one
list in SIMPLE order and without pronouns — about 600 bytes — and
inc/conjugation.php rebuilds the rest:

  - the pronoun, from the person, the mood and whether the form starts with a
    vowel or a mute h — zandi_conjugation_pronoun(), pronoun() below;
  - a compound tense, from avoir's or être's simple tense and the participle,
    which takes an s in the plural with être — zandi_conjugation_compound(),
    compound() below.

Both rebuilds are CHECKED HERE against Wiktionary's own table, for every row
of every verb, before anything is written. Where a rebuild would differ even
once, the original is stored instead — the pronouns of that verb in full
(key "p"), or that compound tense as Wiktionary wrote it (key "t", which the
PHP reads before it rebuilds anything). So the page never shows a form
Wiktionary did not.

A verb's keys: "s" the simple tenses (null where Wiktionary has none), "t"
compound tenses that could not be rebuilt, "x" tenses the verb does not have
(a reflexive verb has no impératif passé), "aux", "pp", "ppr", "ger" (only
when it is not «en» + ppr), "g" the group (1, 2, 3; absent when Wiktionary
gives two), "h" 1 for a mute h, "i" 1 for an impersonal verb («il faut»), "p"
the pronouns in full.

tests/fixtures/conjugation-sample.json is written from the ORIGINAL tables of a
sample of verbs — the common ones and every unusual shape — and
tests/test-conjugation.php checks the PHP's rebuild against it, so the PHP and
the Python cannot drift either.
"""

import collections
import importlib.util
import json
import os
import re
import shutil
import sys
import time

HERE = os.path.dirname(os.path.abspath(__file__))

_spec = importlib.util.spec_from_file_location('dictbuild', os.path.join(HERE, '..', 'dictionary', 'build.py'))
dictbuild = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(dictbuild)

norm_fr = dictbuild.norm_fr
fr_shard = dictbuild.fr_shard
conjugation = dictbuild.conjugation
TENSE_ORDER = [name for name, _ in dictbuild.TENSES]

MIN_SCORE = 1.0     # how often a verb must occur in Tatoeba, in its own forms
COMMON = 24         # verbs listed on the tool's front page
REFLEXIVE_COMMON = 12  # and reflexive ones
SHARD_LIMIT = 100 * 1024  # bytes; a bigger two-letter shard is split by three letters

PERSONS = ['je', 'tu', 'il/elle/on', 'nous', 'vous', 'ils/elles']
REFLEXIVE = ['me', 'te', 'se', 'nous', 'vous', 'se']
# No «y»: «je yodle», «je yoyotte» — Wiktionary elides before none of them.
VOWEL = 'aeiouàâäéèêëîïôöùûüœæ'

# A compound tense is the helper verb's simple tense + the past participle.
COMPOUND = {
    'passe_compose': 'present',
    'plus_que_parfait': 'imparfait',
    'futur_anterieur': 'futur',
    'conditionnel_passe': 'conditionnel',
    'subjonctif_passe': 'subjonctif',
    'passe_anterieur': 'passe_simple',
    'subjonctif_plus_que_parfait': 'subjonctif_imparfait',
    'imperatif_passe': 'imperatif',
}

# The simple tenses, stored as one list in this order. MUST MATCH
# zandi_conjugation_simple_tenses() in inc/conjugation.php.
SIMPLE = ['present', 'imparfait', 'futur', 'conditionnel', 'subjonctif', 'imperatif',
          'passe_simple', 'subjonctif_imparfait']

# Forms a reader types and the address can be reached by: «prends», «pris».
# The rare literary tenses are left out of the index; a search for one of
# their forms still lands on the verb through the not-found page's prefix
# suggestions.
INDEXED = ('present', 'imparfait', 'futur', 'conditionnel', 'subjonctif', 'imperatif', 'passe_simple')


def base_of(word):
    """«se lever» → lever, «s’appeler» → appeler, anything else → itself."""
    if word.startswith('se '):
        return word[3:]
    if word.startswith('s’'):
        return word[2:]
    return word


def elides(form, mute_h):
    """Whether «je», «me», «que» lose their vowel before this form."""
    if not form:
        return False
    first = form[0].lower()
    if first == 'h':
        return mute_h
    return first in VOWEL


def pronoun(tense, i, form, mute_h, reflexive, impersonal):
    """The pronoun Wiktionary writes before form i of a tense, rebuilt.

    MUST MATCH zandi_conjugation_pronoun() in inc/conjugation.php.
    """
    if tense.startswith('imperatif'):
        return ''
    subj = tense.startswith('subjonctif')
    if impersonal:
        return 'qu’il' if subj else 'il'
    v = elides(form, mute_h)
    if reflexive:
        refl = REFLEXIVE[i]
        if i in (0, 1, 2, 5) and v:
            refl = refl[0] + '’'
        out = PERSONS[i] + ' ' + refl
    else:
        out = 'j’' if (i == 0 and v) else PERSONS[i]
    if subj:
        out = ('qu’' if i in (2, 5) else 'que ') + out
    return out


def compound(aux_tables, aux, simple, i, pp, impersonal):
    """Row i of a compound tense, rebuilt. MUST MATCH zandi_conjugation_compound()."""
    rows = aux_tables[aux][simple]
    helper = rows[2] if impersonal else rows[i]
    plural = i >= 1 if simple == 'imperatif' else i >= 3
    if aux == 'être' and plural and not impersonal and not pp.endswith(('s', 'x')):
        pp += 's'
    return helper + ' ' + pp


def log(*a):
    print(time.strftime('%H:%M:%S'), *a, flush=True)


IMPERSONAL = re.compile(r'^(qu’il|il) ')


def impersonal_rows(c):
    """Takes «il»/«qu’il» off the forms of a verb that only has those.

    The dictionary's pronoun split knows the six persons, and «il» on its own
    is not one of them, so «il faut» arrives with an empty pronoun and the
    «il» still in the form.
    """
    for rows in c['t'].values():
        for row in rows:
            m = IMPERSONAL.match(row[1])
            if not row[0] and m:
                row[0], row[1] = m.group(1), row[1][m.end():]
    return c


def group_of(raw):
    """«1ᵉʳ groupe» → 1. Anything ambiguous («2ᵉ groupe ou 3ᵉ groupe») → 0."""
    digits = set(re.findall(r'[123]', raw))
    return int(digits.pop()) if len(digits) == 1 else 0


def well_formed(c, reflexive, impersonal):
    """Whether a table has the shape every page assumes.

    A few of Wiktionary's tables do not: «grêler» and «saillir» merge a
    third-person-only table into the full one, so their rows run «il, ils, je,
    tu…»; «s’empoisonner» lists «j’empoisonne» with no reflexive pronoun at all.
    Shown as stored they would be wrong, and rebuilt they would be wrong in a
    different way, so they are left out — rare verbs, every one.
    """
    for name, rows in c['t'].items():
        want = 1 if impersonal else (3 if name.startswith('imperatif') else 6)
        if len(rows) != want:
            return False
    if impersonal:
        return True
    for i, (p, _) in enumerate(c['t']['present']):
        words = p.replace('’', '’ ').split()
        if not words or words[0] not in (PERSONS[i], 'j’' if i == 0 else PERSONS[i]):
            return False
        if reflexive != (len(words) > 1):
            return False
    return True


def main():
    work, theme = sys.argv[1], sys.argv[2]
    data_dir = os.path.join(theme, 'inc', 'data', 'conjugation')
    sug_path = os.path.join(theme, 'assets', 'conjugation', 'verbs.json')
    fixture_path = os.path.join(theme, 'tests', 'fixtures', 'conjugation-sample.json')

    # 1. Every conjugated verb ------------------------------------------------------
    #
    # Kept: a page whose table is its own («lever»), and a reflexive verb whose
    # table lives on its base verb's page («se lever» on «lever»). Dropped: a
    # spelling variant that borrows another page's table («diner» → dîner) —
    # the filing key already sends «diner» to dîner — any other phrase with a
    # space in it, and a verb whose every sense is archaic or obsolete.
    tables, groups, impersonal = {}, {}, set()
    dropped = 0
    for line in open(os.path.join(work, 'verbs.jsonl'), encoding='utf-8'):
        e = json.loads(line)
        w = e['w']
        base = base_of(w)
        if w in tables or e['o'] or e['s'] != base or ' ' in base or '’' in base:
            continue
        # «s’débiner»: a colloquial headword, «s’» before a consonant.
        if w.startswith('s’') and base[:1] not in VOWEL + 'h':
            continue
        c = conjugation(e)
        if not c:
            continue
        # A reflexive verb has no impératif passé; where Wiktionary prints one
        # («aie installé» for s’installer) it is the base verb's, misplaced.
        if base != w:
            c['t'].pop('imperatif_passe', None)
        n = len(c['t'].get('present', []))
        imp = n == 1 and bool(IMPERSONAL.match(c['t']['present'][0][1]))
        if imp:
            c = impersonal_rows(c)
        if not well_formed(c, base != w, imp):
            dropped += 1
            continue
        tables[w] = c
        if imp:
            impersonal.add(w)
        groups[w] = group_of(e['g'])
    log('verbs with a well-formed table', len(tables), 'impersonal', len(impersonal), 'malformed, left out', dropped)

    others = set(open(os.path.join(work, 'others.txt'), encoding='utf-8').read().split('\n'))

    # 2. How often each one occurs in Tatoeba ------------------------------------------
    #
    # Only to order the lists and to decide what is common enough to include.
    # A form counts for a verb unless it is also a word of its own — «lui» is a
    # pronoun before it is luire's participle — and a form two verbs share
    # («suis»: être, suivre) is split between them in proportion to how often
    # each one's infinitive occurs. A reflexive verb shares every form with its
    # base verb, so it is counted by its forms after «se»/«s’» alone: «me» and
    # «te» are object pronouns at least as often.
    tokens = collections.Counter()
    after_se = collections.Counter()
    for line in open(os.path.join(work, 'fra_sentences.tsv'), encoding='utf-8'):
        parts = line.rstrip('\n').split('\t', 2)
        if len(parts) == 3:
            toks = dictbuild.tokens_fr(parts[2])
            tokens.update(toks)
            after_se.update(b for a, b in zip(toks, toks[1:]) if a in ('se', 's'))
    log('distinct tokens', len(tokens))

    def tok(f):
        return f.lower().replace('’', "'")

    def own_forms(c):
        out = set()
        for name in INDEXED:
            for _, rest in c['t'].get(name, []):
                w = rest.split(' ')[-1]
                if w and w != '—':
                    out.add(w)
        for k in ('pp', 'ppr'):
            if c.get(k):
                out.add(c[k])
        return out

    plain = [w for w in tables if base_of(w) == w]
    sharing = collections.defaultdict(list)
    for w in plain:
        for f in own_forms(tables[w]) - {w}:
            if f not in others:
                sharing[tok(f)].append(w)

    score = {w: float(tokens.get(tok(w), 0)) for w in plain}
    for _ in range(3):
        nxt = {w: float(tokens.get(tok(w), 0)) for w in plain}
        for f, ws in sharing.items():
            n = tokens.get(f, 0)
            if not n:
                continue
            total = sum(score[w] + 1 for w in ws)
            for w in ws:
                nxt[w] += n * (score[w] + 1) / total
        score = nxt

    for w in tables:
        if base_of(w) != w:
            score[w] = float(sum(after_se.get(tok(f), 0) for f in own_forms(tables[w]) | {base_of(w)}))

    keep = {w for w in tables if score[w] >= MIN_SCORE and (base_of(w) == w or score.get(base_of(w), 0) >= MIN_SCORE)}
    rank = {w: i for i, w in enumerate(sorted(keep, key=lambda w: (-score[w], w)))}
    log('verbs kept', len(keep), 'reflexive', sum(1 for w in keep if base_of(w) != w))

    # 3. Compact rows, each rebuild checked against Wiktionary ---------------------------
    aux_tables = {a: {name: [f for _, f in rows] for name, rows in tables[a]['t'].items()} for a in ('avoir', 'être')}
    out = {}
    stored_pron = stored_comp = 0
    fixed = set()
    for w in keep:
        c = tables[w]
        reflexive = base_of(w) != w
        imp = w in impersonal
        # A mute h shows as an elided pronoun before an h somewhere in the table.
        mute_h = any(p.endswith('’') and f[:1].lower() == 'h' for rows in c['t'].values() for p, f in rows)
        aux, pp = c.get('aux', ''), c.get('pp', '')

        v = {'s': [None] * len(SIMPLE)}
        pron_ok = True
        elision_fixed = False
        for name, rows in c['t'].items():
            for i, (p, f) in enumerate(rows):
                want = pronoun(name, i, f, mute_h, reflexive, imp)
                if want == p:
                    continue
                # Wiktionary's one recurring slip: a template whose elision
                # parameter was left unset prints «je accoutre», «que je
                # évolue», «je me achoppe». Elision before a vowel is a rule of
                # French spelling, not a fact about the verb, so the rule wins
                # — the build's job, by the dictionary's own convention («a
                # wrong form is fixed upstream or by a rule in the build»).
                if want.endswith('’') and p == want[:-1] + 'e':
                    elision_fixed = True
                    continue
                pron_ok = False
            forms = [f for _, f in rows]
            if name in SIMPLE:
                v['s'][SIMPLE.index(name)] = forms
                continue
            simple = COMPOUND[name]
            if aux in aux_tables and pp and len(aux_tables[aux].get(simple, [])) >= len(forms):
                if all(compound(aux_tables, aux, simple, i, pp, imp) == f for i, f in enumerate(forms)):
                    continue
            v.setdefault('t', {})[name] = forms
            stored_comp += 1
        missing = [name for name in TENSE_ORDER if name not in c['t']]
        if missing:
            v['x'] = missing
        for k in ('aux', 'pp', 'ppr'):
            if c.get(k):
                v[k] = c[k]
        if c.get('ger') and c['ger'] != 'en ' + c.get('ppr', ''):
            v['ger'] = c['ger']
        if groups.get(w):
            v['g'] = groups[w]
        if mute_h:
            v['h'] = 1
        if imp:
            v['i'] = 1
        if not pron_ok:
            v['p'] = {name: [p for p, _ in rows] for name, rows in c['t'].items()}
            stored_pron += 1
        out[w] = v
        if elision_fixed:
            fixed.add(w)
    log('verbs with pronouns stored in full', stored_pron, '— compound tenses stored as written', stored_comp,
        '— elision restored', len(fixed))

    # 4. Write ---------------------------------------------------------------------
    if os.path.isdir(data_dir):
        shutil.rmtree(data_dir)
    os.makedirs(os.path.join(data_dir, 'v'))
    os.makedirs(os.path.join(data_dir, 'f'))
    os.makedirs(os.path.dirname(sug_path), exist_ok=True)
    os.makedirs(os.path.dirname(fixture_path), exist_ok=True)

    def dump(path, obj, sort=True):
        with open(path, 'w', encoding='utf-8') as fh:
            json.dump(obj, fh, ensure_ascii=False, separators=(',', ':'), sort_keys=sort)

    # Shards. A verb is filed by its BASE verb's key, so «se lever» sits in
    # the same file as «lever» and the page that shows one finds the other
    # for free. A file is named by the key's first two letters, and any
    # two-letter group over SHARD_LIMIT is split by three — «re», «de», «co»
    # would otherwise be 300–400 KB, and a page decodes the whole file. The
    # split groups are listed in meta.json; zandi_conj_shard() reads them.
    def shard3(key):
        return ''.join(c if 'a' <= c <= 'z' else '_' for c in (key + '___')[:3])

    def write_split(kind, groups, merge, encode):
        """Writes one kind of shard; returns the two-letter groups it split.

        groups maps a two-letter shard to {three-letter shard → part}; merge
        joins a group's parts back into one, encode turns a part into JSON.
        """
        split = []
        for two, by_three in groups.items():
            whole = encode(merge(by_three.values()))
            if len(json.dumps(whole, ensure_ascii=False, separators=(',', ':')).encode()) <= SHARD_LIMIT:
                dump(os.path.join(data_dir, kind, two + '.json'), whole, sort=kind == 'v')
                continue
            split.append(two)
            for three, part in by_three.items():
                dump(os.path.join(data_dir, kind, three + '.json'), encode(part), sort=kind == 'v')
        return sorted(split)

    def merge_verbs(parts):
        out = {}
        for part in parts:
            out.update(part)
        return out

    def merge_forms(parts):
        out = collections.defaultdict(set)
        for part in parts:
            for w, ks in part.items():
                out[w] |= ks
        return out

    v_groups = collections.defaultdict(lambda: collections.defaultdict(dict))
    for w, v in out.items():
        key = norm_fr(base_of(w))
        v_groups[fr_shard(key)][shard3(key)][w] = v
    split_v = write_split('v', v_groups, merge_verbs, dict)

    # Typed forms → their verbs. Filed by the FORM's key; inside a shard each
    # row is [verb, "form form form"], most common verb first, so a lookup is
    # one string search per verb rather than one JSON key per form — a third
    # of the size. A form that is also an infinitive («suis» is être and
    # suivre; «est» is être and the noun) is still listed.
    f_groups = collections.defaultdict(lambda: collections.defaultdict(lambda: collections.defaultdict(set)))
    for w in keep:
        if base_of(w) != w:
            continue
        for f in own_forms(tables[w]):
            k = norm_fr(f)
            if k != norm_fr(w):
                f_groups[fr_shard(k)][shard3(k)][w].add(k)
    nforms = sum(len(ks) for by_three in f_groups.values() for part in by_three.values() for ks in part.values())

    def encode_forms(by_verb):
        return [[w, ' '.join(sorted(ks))] for w, ks in sorted(by_verb.items(), key=lambda kv: rank[kv[0]])]

    split_f = write_split('f', f_groups, merge_forms, encode_forms)
    log('typed forms indexed', nforms)

    ordered = sorted(keep, key=lambda w: rank[w])
    with open(sug_path, 'w', encoding='utf-8') as fh:
        json.dump(ordered, fh, ensure_ascii=False, separators=(',', ':'))

    common = [w for w in ordered if base_of(w) == w and w not in impersonal][:COMMON]
    reflexive = [w for w in ordered if base_of(w) != w][:REFLEXIVE_COMMON]
    meta = {
        'built': time.strftime('%Y-%m-%d'),
        'counts': {'verbs': len(out)},
        'split': {'v': split_v, 'f': split_f},
        'common': common,
        'reflexive': reflexive,
    }
    dump(os.path.join(data_dir, 'meta.json'), meta)

    # 5. The test fixture: ORIGINAL tables, so the PHP rebuild is checked against
    # Wiktionary and not against this script. The common verbs, then one or more
    # of every unusual shape.
    #
    # Verbs whose elision the build restored are left out: their original table
    # is the typo, and the fixture is the original. évoluer is checked by name
    # in the test instead.
    def pick(pred, n):
        return [w for w in ordered if w not in fixed and pred(w)][:n]

    sample = list(dict.fromkeys(
        pick(lambda w: True, 40)
        + pick(lambda w: w in impersonal, 4)
        + pick(lambda w: base_of(w) != w, 8)
        + pick(lambda w: base_of(w) != w and out[w].get('h'), 2)
        + pick(lambda w: out[w].get('h') and base_of(w) == w, 4)
        + pick(lambda w: w.startswith('h') and not out[w].get('h'), 4)
        + pick(lambda w: out[w].get('aux') == 'être', 6)
        + pick(lambda w: 'p' in out[w], 4)
        + pick(lambda w: 't' in out[w], 4)
        + pick(lambda w: 'x' in out[w] and base_of(w) == w, 3)
        + pick(lambda w: w.startswith('y'), 2)
    ))
    fixture = {w: {name: [[p, f] for p, f in rows] for name, rows in tables[w]['t'].items()} for w in sample}
    dump(fixture_path, fixture)
    log('fixture verbs', len(fixture))
    log('done', meta['counts'])


if __name__ == '__main__':
    main()
