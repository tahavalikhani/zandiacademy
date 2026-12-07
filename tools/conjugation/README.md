# The conjugation tool's data

`/conjugation/` (صرف فعل) shows the full conjugation of **5,244 French
verbs**: 4,414 verbs plus 830 reflexive ones («se lever», «s’appeler»). It
gives no meanings. The owner asked for «just conjugation, not dictionary» on
7 December 2026, and that is what frees it from the dictionary's 375 verbs,
the ones that happened to have a Persian translation.

**These scripts are never run by WordPress.** They run offline once, and their
output is committed:

| Output | What it is |
| --- | --- |
| `inc/data/conjugation/v/{xx}.json` | The verbs, 257 files, 3.5 MB in all, none over 100 KB. A page reads one, plus *avoir*'s and *être*'s for the compound tenses. |
| `inc/data/conjugation/f/{xx}.json` | Typed form → verb («prends» → prendre), 225 files, 1.4 MB in all. Read only by a search. |
| `inc/data/conjugation/meta.json` | Counts, the front page's two lists, and which shard groups are split (below). |
| `assets/conjugation/verbs.json` | Every verb, most common first, 64 KB. The browser fetches it for suggestions while typing; no PHP runs. |
| `tests/fixtures/conjugation-sample.json` | Wiktionary's **original** tables for 65 verbs, so `tests/test-conjugation.php` can check the PHP's rebuild against the source. |

## Sources

| Source | URL | Licence |
| --- | --- | --- |
| French Wiktionary, French words (3.2 GB) | `https://kaikki.org/frwiktionary/Fran%C3%A7ais/kaikki.org-dictionary-Fran%C3%A7ais.jsonl` | CC BY-SA + GFDL |
| Tatoeba, French sentences | `https://downloads.tatoeba.org/exports/per_language/fra/fra_sentences.tsv.bz2` | CC BY 2.0 FR |

These are the same two files the dictionary uses (`tools/dictionary/README.md`).
Every table on the page is Wiktionary's, and the page carries the CC BY-SA
credit line (`template-parts/conjugation/credit.php`). **Removing that line
breaches the licence.** Tatoeba is used only to *order* and *select* verbs. No
sentence from it is shown, so it needs no credit on the page. It is credited
here.

## Rebuilding

```sh
mkdir work && cd work
curl -sS "https://kaikki.org/frwiktionary/Fran%C3%A7ais/kaikki.org-dictionary-Fran%C3%A7ais.jsonl" \
  | python3 -I ../tools/conjugation/extract.py verbs.jsonl others.txt
curl -sS https://downloads.tatoeba.org/exports/per_language/fra/fra_sentences.tsv.bz2 | bunzip2 > fra_sentences.tsv
cd .. && python3 -I tools/conjugation/build.py work .
php tests/test-conjugation.php
```

The build takes about 30 seconds. It deletes and rewrites `inc/data/conjugation/`.
**Never edit a shard by hand.** A wrong form is fixed upstream on Wiktionary, or
by a rule in `build.py`, and then rebuilt.

## How the files are named

A shard is named by the first two letters of the filing key, the dictionary's
own (`norm_fr()`: lower case, accents off, «œ» as «oe»). A verb is filed by its
**base** verb's key, so «se lever» sits in `le.json` beside «lever», and the
page for one finds the other in the file it has already read.

**A two-letter group over 100 KB is split by three letters** (`rev.json`,
`ren.json` …) and listed under `split` in `meta.json`. Without the split, `re`,
`de`, `co` and `en` came to 250–380 KB each, and a page decodes the whole file
it reads. `zandi_conj_shard()` in `inc/conjugation.php` reads the same list, so
the PHP always looks where the build wrote. `tests/test-conjugation.php` walks
every verb and every typed form through it.

`build.py` imports the tense list, the pronoun split and the filing key from
`tools/dictionary/build.py` rather than copying them. Change them there and
both features follow.

## What gets in

- **Every verb that occurs in Tatoeba's 730,000 French sentences**, counting
  only its own forms. A form that is also a word of its own does not count, so
  «lui» does not count for *luire* and «chose» does not count for *choser*. A
  form two verbs share («suis»: *être*, *suivre*) is split between them in
  proportion to how often each one's infinitive occurs. Without those two rules
  the front page's top ten included *estre*, *taire* and *luire*.
- **Reflexive verbs** whose base verb is in, counted by their forms after «se»
  or «s’».
- **Left out:**
  - verbs whose every sense Wiktionary marks archaic or obsolete;
  - spelling variants that borrow another page's table. «diner» needs no page
    of its own, because the filing key already sends it to *dîner*;
  - **109 malformed tables**. «grêler» runs «il, ils, je, tu…», and
    «s’empoisonner» has no reflexive pronoun. Shown as stored they would be
    wrong.

## What is stored, what is rebuilt

A verb stores its eight simple tenses without pronouns, about 600 bytes. The
PHP rebuilds two things:

- **the pronoun**, from the person, the mood and whether the form starts with
  a vowel or a mute h;
- **the eight compound tenses**, as avoir's or être's simple tense plus the
  past participle.

Both rebuilds are checked against Wiktionary for every row of every verb before
anything is written. Where a rebuild would differ, Wiktionary's original is
stored instead. 49 compound tenses are stored this way, from seven verbs,
mostly «se parler»-type verbs whose participle does not agree.

**One correction is applied by rule.** 19 of Wiktionary's tables print «je
accoutre», «que je évolue», «je me achoppe»: the template's elision parameter
was left unset. Elision before a vowel is a rule of French spelling, not a fact
about the verb, so the build restores it. «y» is not treated as a vowel: «je
yodle» is right.
