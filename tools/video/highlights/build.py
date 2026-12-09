"""Every highlight story of @zandiacademy, 1080x1920, as HTML pages in out/.

Run from an empty work folder (never inside the repository): see README.md.
Text comes from the website through export.py, fresh on every run; lines
written for Instagram are marked MINE. Approved by Shima on 9 December 2026.
"""
import json, pathlib, re, sys, html as H

HERE = pathlib.Path(__file__).resolve().parent
ROOT = HERE.parents[2]
sys.path.insert(0, str(HERE))
from export import export

REPO = ROOT.as_uri()
F = REPO + "/assets/fonts"
SITE = export()
D = SITE
REV = SITE["reviews"]

# ── text helpers ──────────────────────────────────────────────────────────
L = "A-Za-z\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u00FF"
LAT = re.compile(rf"[{L}][{L}0-9]*(?:[.'’][{L}0-9]+)*(?:[ \u00A0]+[{L}][{L}0-9]*(?:[.'’][{L}0-9]+)*)*")
def bidi(s):
    """Escape, then isolate every Latin run so it keeps its order inside Persian."""
    out, last = [], 0
    for m in LAT.finditer(s):
        out.append(H.escape(s[last:m.start()])); out.append(f'<bdi dir="ltr">{H.escape(m.group(0))}</bdi>'); last = m.end()
    out.append(H.escape(s[last:]))
    return "".join(out).replace("\n", "<br>")

# ── mascots ───────────────────────────────────────────────────────────────
MIC = (ROOT / "instagram/assets/mascots/mic.svg").read_text()
def mic(face="normal", uid="a", w=540):
    s = MIC.replace("-cream", "-" + uid).replace('width="400" height="390"', f'width="{w}" height="{round(w*390/400)}"')
    s = re.sub(r'(<ellipse cx="(172|228)" cy="200".*?<circle cx="(177|233)" cy="193" r="5" fill="#fff"/>)', r'<g class="eye">\1</g>', s)
    if face == "happy":
        s = re.sub(r'<ellipse cx="172" cy="200".*?<circle cx="233" cy="193" r="5" fill="#fff"/>',
                   '<path d="M157 204 Q172 186 187 204" fill="none" stroke="#1C2D5A" stroke-width="7" stroke-linecap="round"/>'
                   '<path d="M213 204 Q228 186 243 204" fill="none" stroke="#1C2D5A" stroke-width="7" stroke-linecap="round"/>', s, flags=re.S)
        s = s.replace('M188 234 Q200 248 212 234', 'M184 230 Q200 254 216 230')
    return s

CRO = re.search(r"const CROISSANT = `(.*?)`;", (ROOT / "tools/video/phrase-reel/reel.html").read_text(), re.S).group(1)
N = "#1C2D5A"
def heart(cx, cy, k=1.0):
    return (f'<path transform="translate({cx} {cy}) scale({k})" d="M0 12 C-20 0 -17 -18 -6 -18 C-2 -18 0 -15 0 -12 C0 -15 2 -18 6 -18 C17 -18 20 0 0 12 Z" fill="#E8435A"/>'
            f'<circle cx="{cx-6*k}" cy="{cy-10*k}" r="{3.2*k}" fill="#fff" opacity=".85"/>')
EYE = lambda x: f'<g class="eye"><ellipse cx="{x}" cy="152" rx="13" ry="17" fill="{N}"/><circle cx="{x+5}" cy="145" r="5" fill="#fff"/></g>'
ARC = lambda x: f'<path d="M{x-12} 156 Q{x} 140 {x+12} 156" fill="none" stroke="{N}" stroke-width="6" stroke-linecap="round"/>'
BLUSH = '<ellipse cx="154" cy="182" rx="17" ry="10" fill="#F28C98" opacity=".55"/><ellipse cx="246" cy="182" rx="17" ry="10" fill="#F28C98" opacity=".55"/>'
SMILE = f'<path d="M188 184 Q200 198 212 184" fill="none" stroke="{N}" stroke-width="5" stroke-linecap="round"/>'
BIG = f'<path d="M184 180 Q200 204 216 180" fill="none" stroke="{N}" stroke-width="6" stroke-linecap="round"/>'
FACES = {
    "normal": BLUSH + EYE(174) + EYE(226) + SMILE,
    "hearts": BLUSH + '<g class="pulse">' + heart(174, 154, 1.25) + '</g><g class="pulse">' + heart(226, 154, 1.25) + "</g>" + BIG,
    "happy": BLUSH + ARC(174) + ARC(226) + BIG,
    "curious": BLUSH + f'<g class="eye"><ellipse cx="174" cy="150" rx="13" ry="17" fill="{N}"/><circle cx="178" cy="140" r="5" fill="#fff"/></g>'
               f'<g class="eye"><ellipse cx="226" cy="150" rx="13" ry="17" fill="{N}"/><circle cx="230" cy="140" r="5" fill="#fff"/></g>'
               f'<path d="M212 124 Q226 114 240 122" fill="none" stroke="{N}" stroke-width="5" stroke-linecap="round"/>'
               f'<ellipse cx="200" cy="190" rx="7" ry="8" fill="{N}"/>',
    "wink": BLUSH + EYE(174).replace('class="eye"', "") + ARC(226) + BIG,
}
def croissant(face="normal", uid="c", w=520):
    s = re.sub(r'<g class="m-face">.*?</g>\s*</g>\s*</svg>', '<g class="m-face">' + FACES[face] + '</g>\n </g>\n</svg>', CRO, flags=re.S)
    s = s.replace('id="crust"', f'id="crust-{uid}"').replace("url(#crust)", f"url(#crust-{uid})").replace('id="crust2"', f'id="crust2-{uid}"').replace("url(#crust2)", f"url(#crust2-{uid})")
    return s.replace('width="400" height="300"', f'width="{w}" height="{round(w*.75)}"', 1)

# ── labels ────────────────────────────────────────────────────────────────
ICON = {k: re.search(r'(<g transform="translate\(300,720\) scale\(20\)".*?</g>)', ((ROOT / "instagram/assets/highlights") / f).read_text(), re.S).group(1)
        .replace('transform="translate(300,720) scale(20)"', '').replace('#1D2E5C', '#FFFFFF')
        for k, f in [("nazarat", "1-nazarat.svg"), ("doreha", "2-doreha.svg"), ("soalat", "5-soalat.svg"), ("taeen", "6-taeen-sath.svg")]}
def label(key, text):
    return f'<div class="lab"><div class="li"><svg viewBox="0 0 24 24" width="40" height="40">{ICON[key]}</svg></div><span>{text}</span></div>'
PBADGE = ('<div class="lab pod"><div class="li"><svg viewBox="0 0 24 24" width="0" height="0"></svg>' + ((ROOT / "instagram/assets/podcast/mic.svg").read_text())
          + '</div><span class="fr">Bonjour Monjour</span></div>')

CSS = f"""
@font-face{{font-family:Peyda;font-weight:400;src:url({F}/peyda/PeydaWeb-Regular.woff2)}}
@font-face{{font-family:Peyda;font-weight:600;src:url({F}/peyda/PeydaWeb-SemiBold.woff2)}}
@font-face{{font-family:Peyda;font-weight:700;src:url({F}/peyda/PeydaWeb-Bold.woff2)}}
@font-face{{font-family:Peyda;font-weight:900;src:url({F}/peyda/PeydaWeb-Black.woff2)}}
@font-face{{font-family:PF;font-weight:400 900;src:url({F}/PlayfairDisplay-Variable.woff2)}}
@font-face{{font-family:PF;font-style:italic;font-weight:400 900;src:url({REPO}/tools/video/phrase-reel/fonts/PlayfairDisplay-Italic-Variable.woff2)}}
:root{{--bg:#F2F3F6;--navy:#1C2D5A;--muted:#4C5678;--line:#D9DAE2;--pu:#46185C;--lime:#EBF465}}
*{{box-sizing:border-box;margin:0;padding:0}}
html,body{{width:1080px;height:1920px;overflow:hidden;background:var(--bg)}}
body{{position:relative;font-family:Peyda,"Noto Color Emoji",sans-serif;color:var(--navy);direction:rtl}}
bdi{{unicode-bidi:isolate}}
.fr{{font-family:PF,serif;direction:ltr;unicode-bidi:isolate}}
.lt{{direction:ltr;unicode-bidi:isolate;display:inline-block}}
.page{{position:absolute;left:96px;right:96px;top:300px;bottom:380px;display:flex;flex-direction:column}}
.lab{{display:flex;align-items:center;gap:16px;align-self:center}}
.li{{width:64px;height:64px;border-radius:50%;background:var(--navy);display:flex;align-items:center;justify-content:center}}
.lab span{{font-weight:700;font-size:38px;color:var(--navy)}}
.lab.pod{{direction:ltr}}.pod .li{{background:var(--pu)}}.pod .li svg:last-child{{height:40px;width:auto}}.pod .li svg path{{fill:#F7F7EF}}.pod span{{color:var(--pu)}}
h1{{font-weight:900;font-size:92px;line-height:1.25;text-align:center;margin-top:70px}}
.sub{{font-weight:600;font-size:42px;color:var(--muted);text-align:center;margin-top:18px;line-height:1.6}}
.shadow{{position:absolute;border-radius:50%;background:var(--navy);opacity:.14;filter:blur(8px)}}
.bub{{position:absolute;color:var(--lime);background:var(--pu);font:italic 700 64px/1 PF,serif;padding:22px 44px 30px;border-radius:44px;white-space:nowrap}}
.bub::after{{content:'';position:absolute;bottom:-16px;right:60px;width:34px;height:34px;background:inherit;transform:rotate(45deg);border-radius:5px}}
.card{{background:#fff;border-radius:44px;box-shadow:0 10px 30px rgba(28,45,90,.07)}}
.pill{{align-self:center;background:var(--navy);color:#fff;font-weight:700;font-size:36px;padding:12px 30px 14px;border-radius:40px}}
"""
ANIM = "<script>\nconst lin=(t,a,d)=>Math.max(0,Math.min(1,(t-a)/d)), out3=x=>1-Math.pow(1-x,3);\nconst back=x=>{const c=1.7;return 1+(c+1)*Math.pow(x-1,3)+c*Math.pow(x-1,2)};\nconst spring=(x,f=3.2,d=5.5)=>x<=0?0:Math.exp(-d*x)*Math.sin(2*Math.PI*f*x);\nconst T0=.05, LAND=.55, BLINK=[2.5,4.3,6.1];\nwindow.seek=t=>{\n const fall=lin(t,T0,LAND-T0), sq=t<LAND?0:spring(t-LAND);\n document.querySelectorAll('.mchar').forEach(ch=>{\n  const y0=-760*(1-fall*fall), bob=t>LAND+.5?6*Math.sin(2*Math.PI*(t-LAND-.5)/1.7):0;\n  const sx=1+.14*sq-(t<LAND?.05*fall:0), sy=1-.14*sq+(t<LAND?.08*fall:0);\n  ch.style.transform=`translateY(${y0+bob}px) scale(${sx},${sy})`; ch.style.opacity=t<T0?0:1;\n });\n document.querySelectorAll('.shadow').forEach(s=>{s.style.transform=`scaleX(${.55+.45*fall})`;s.style.opacity=.14*fall});\n document.querySelectorAll('[data-in]').forEach(e=>{const a=+e.dataset.in,k=out3(lin(t,a,.6));e.style.opacity=lin(t,a,.35);e.style.transform=`translateY(${30*(1-k)}px)`});\n document.querySelectorAll('[data-pop]').forEach(e=>{const a=+e.dataset.pop;e.style.opacity=lin(t,a,.15);e.style.transform=`scale(${.3+.7*back(lin(t,a,.4))})`});\n const bl=BLINK.reduce((k,b)=>Math.min(k,Math.abs(t-b)<.09?Math.abs(t-b)/.09:1),1);\n document.querySelectorAll('.eye').forEach(e=>e.style.transform=`scaleY(${.08+.92*bl})`);\n document.querySelectorAll('.pulse').forEach(e=>{const x=Math.max(0,Math.sin(2*Math.PI*Math.max(0,t-LAND-.3)/1.1));e.style.transform=`scale(${1+.14*x*x})`});\n};\n</script>"
MOVE = {}   # stem -> (seconds, [(time, sound)])
def page(body, extra="", anim=False):
    return f'<!doctype html><html lang="fa"><meta charset="utf-8"><style>{CSS}{extra}.mchar{{transform-origin:50% 100%}}.eye,.pulse{{transform-box:fill-box;transform-origin:center}}[data-pop]{{transform-origin:70% 120%}}</style><body>{body}{ANIM if anim else ""}</body></html>'

HL = {}       # highlight -> list of (file stem, html)
STICK = {}    # file stem -> (y, sticker text, url)  where a link sticker goes
def add(hl, stem, html, sticker=None):
    HL.setdefault(hl, []).append((stem, html))
    if sticker: STICK[stem] = sticker

# ═══ پادکست ═══════════════════════════════════════════════════════════════
add("podcast", "p1", page(f"""
<div class="shadow" style="left:380px;top:1060px;width:320px;height:34px"></div>
<div class="mchar" style="position:absolute;left:270px;top:500px">{mic('normal','p1',540)}</div>
<div class="bub fr" data-pop="0.95" style="left:150px;top:330px">Bonjour&#8239;!</div>
<div data-in="1.3" style="position:absolute;left:0;right:0;top:1150px;text-align:center">
 <div style="font-weight:700;font-size:48px;color:var(--muted)">پادکست فرانسه</div>
 <div class="fr" style="font-weight:700;font-size:118px;color:var(--pu);margin-top:6px;line-height:1.1">Bonjour Monjour</div>
 <div class="sub" style="margin-top:34px">۱۰۰ قسمت کوتاه برای تقویت<br>مکالمه و شنیدار</div>
</div>""", anim=True))
MOVE["p1"] = (6, [(.05, "slide"), (.55, "boing"), (.95, "pop_hi")])
rows = [("۱۰۰ قسمت", "هر کدوم حدود ۱۵ دقیقه"), ("+۱۶ ساعت", "آموزش صوتی"), ("متن کامل", "کلمه‌ها، فعل‌ها و جمله‌ها"), ("خانم پوران", "مدرس پادکست")]
add("podcast", "p2", page(f'<div class="page">{PBADGE}<h1>توش چیه؟</h1><div class="rows">' + "".join(f'<div class="r"><div class="v">{v}</div><div class="l">{l}</div></div>' for v, l in rows) + '</div></div>',
 ".rows{margin-top:60px;text-align:center}.r{padding:34px 8px;border-top:2px solid var(--line)}.r:first-child{border-top:0}.v{font-weight:900;font-size:84px;color:var(--pu);line-height:1.2}.l{font-weight:600;font-size:42px;color:var(--muted);margin-top:6px}"))
topics = ["سلام و احوالپرسی", "مکالمه در نانوایی", "خرید لباس و کفش", "داروخانه و پزشکی", "بلیط خریدن", "معرفی ایران"]
add("podcast", "p3", page(f'<div class="page">{PBADGE}<h1>از چی حرف می‌زنه؟</h1><div class="ts">' + "".join(f'<div class="t"><i></i>{t}</div>' for t in topics) + '</div><div class="more">و کلی موضوع دیگه، توی ۱۴ فصل</div></div>',
 ".ts{margin-top:60px;display:flex;flex-direction:column;gap:18px}.t{background:#fff;border-radius:30px;padding:22px 40px;font-weight:700;font-size:48px;display:flex;align-items:center;gap:26px;box-shadow:0 8px 24px rgba(28,45,90,.06)}.t i{width:22px;height:22px;border-radius:50%;background:var(--pu);flex:none}.more{font-weight:600;font-size:42px;color:var(--muted);text-align:center;margin-top:40px}"))
steps = ["اشتراک رو از سایت می‌گیری.", "از پنل کاربریت تلگرامت رو وصل می‌کنی. یه بار، همین اول.", "ربات درِ گروه رو برات باز می‌کنه و قسمت‌ها همون‌جان."]
STEPS_CSS = (".ss{margin-top:120px;display:flex;flex-direction:column;gap:120px;position:relative}.ss::before{content:'';position:absolute;right:54px;top:60px;bottom:60px;width:4px;background:var(--line)}"
 ".s{display:flex;gap:44px;align-items:flex-start;position:relative}.n{width:112px;height:112px;border-radius:50%;background:var(--pu);color:var(--lime);font-weight:900;font-size:60px;display:flex;align-items:center;justify-content:center;flex:none}"
 ".st{font-weight:700;font-size:56px;line-height:1.6;padding-top:12px}")
add("podcast", "p4", page(f'<div class="page">{PBADGE}<h1>چطور کار می‌کنه؟</h1><div class="ss">' + "".join(f'<div class="s"><div class="n">{"۱۲۳"[i]}</div><div class="st">{t}</div></div>' for i, t in enumerate(steps)) + '</div></div>', STEPS_CSS))
# (story 5, the course bonus, removed 9 Dec 2026 at the owner's request)
add("podcast", "p6", page(f"""
<div class="shadow" style="left:405px;top:880px;width:270px;height:30px"></div>
<div class="mchar" style="position:absolute;left:310px;top:420px">{mic('happy','p6',460)}</div>
<div data-in="0.9" style="position:absolute;left:96px;right:96px;top:990px;text-align:center">
 <div style="font-weight:900;font-size:88px;line-height:1.3">قسمت‌های رایگان رو<br>توی سایت گوش بده</div>
 <div class="sub" style="margin-top:28px">اگه خوشت اومد، اشتراک بگیر</div>
</div>""", anim=True), (1400, "قسمت‌های رایگان", "zandiacademy.com/podcast/"))
MOVE["p6"] = (6, [(.05, "slide"), (.55, "boing"), (.9, "blip2")])

# ═══ نظرات ════════════════════════════════════════════════════════════════
TC = D["testimonials_copy"]
add("nazarat", "n0", page(f"""
<div class="shadow" style="left:370px;top:900px;width:340px;height:34px"></div>
<div class="mchar" style="position:absolute;left:280px;top:540px">{croissant('hearts','n0',520)}</div>
<div data-in="0.9" style="position:absolute;left:96px;right:96px;top:1010px;text-align:center">
 <div style="font-weight:700;font-size:46px;color:var(--muted)">{TC['eyebrow']}</div>
 <div style="font-weight:900;font-size:100px;line-height:1.3;margin-top:10px">{TC['title']}</div>
 <div class="sub" style="margin-top:26px">+۱۰۰۰ زبان‌آموز فعال 🇫🇷</div>
</div>""", anim=True))
MOVE["n0"] = (6, [(.05, "slide"), (.55, "boing"), (.9, "blip2")])
PICK = ["سوگل دمرلی", "مهدیه ولیزاده", "شادان حیدرپور", "آیسان فتاحی", "علی دانش", "صالحه شریفی", "بهاره سلطانی", "نگین بیگی"]
byname = {r["name"]: r for r in REV}
for i, nm in enumerate(PICK, 1):
    r = byname[nm]
    lv = ' · '.join(c.upper() for c in r["courses"]) if len(r["courses"]) > 1 else ""
    lvh = f'<div class="lv lt">{lv}</div>' if lv else ""
    add("nazarat", f"n{i}", page(f"""<div class="page">{label('nazarat','نظرات')}
<div class="qwrap"><div class="card q"><div class="qt">{bidi(r['quote'])}</div></div>
<div class="who"><div class="nm">{H.escape(r['name'])}</div>{lvh}</div></div></div>""",
 ".qwrap{flex:1;min-height:0;display:flex;flex-direction:column;justify-content:center}"
 ".q{padding:56px 60px 60px}.qm{position:absolute;top:-40px;right:56px;width:96px;height:96px;border-radius:50%;background:var(--navy);color:#fff;font:900 80px/112px Peyda;text-align:center}"
 ".qt{font-weight:400;font-size:var(--fs,50px);line-height:1.75}"
 ".who{display:flex;align-items:center;justify-content:center;gap:22px;margin-top:40px}.nm{font-weight:900;font-size:54px}"
 ".lv{font-weight:700;font-size:36px;color:#fff;background:var(--navy);padding:8px 24px 10px;border-radius:30px}") +
 "<script>/* shrink the quote until the card fits; the words are never cut */"
 "const q=document.querySelector('.qt'),w=document.querySelector('.qwrap');let f=52;"
 "while(f>34&&w.scrollHeight>w.clientHeight){f-=1;q.style.setProperty('--fs',f+'px')}</script>")

# ═══ دوره‌ها ══════════════════════════════════════════════════════════════
C = D["courses"]
add("doreha", "d0", page(f"""
<div class="shadow" style="left:370px;top:760px;width:340px;height:34px"></div>
<div class="mchar" style="position:absolute;left:280px;top:400px">{croissant('happy','d0',520)}</div>
<div class="page" style="top:860px">
 <h1 data-in="0.85" style="margin-top:0">از کدوم دوره شروع کنم؟</h1>
 <div class="card opt" data-in="1.5"><div class="oq">از صفر شروع می‌کنی؟</div><div class="oa">دوره پایه <bdi dir="ltr">A1</bdi></div></div>
 <div class="card opt" data-in="2.0"><div class="oq">قبلاً فرانسه خوندی؟</div><div class="oa">اول تعیین سطح رایگان</div></div>
</div>""",
 ".opt{margin-top:34px;padding:34px 44px;display:flex;justify-content:space-between;align-items:center}.opt:first-of-type{margin-top:54px}"
 ".oq{font-weight:600;font-size:44px;color:var(--muted)}.oa{font-weight:900;font-size:50px}", anim=True))
MOVE["d0"] = (7, [(.05, "slide"), (.55, "boing"), (1.5, "blip"), (2.0, "blip_hi")])
for slug, stem in [("a1", "d1"), ("a2", "d2"), ("b1", "d3")]:
    c = C[slug]
    outs = "".join(f'<li><span>{bidi(o)}</span></li>' for o in c["outcomes"][:3])
    short = {"a1": "دوره پایه A1", "a2": "دوره متوسط A2", "b1": "دوره پیشرفته B1"}[slug]
    add("doreha", stem, page(f"""<div class="page">{label('doreha','دوره‌ها')}
<img class="cov" src="{REPO}/assets/images/course-{slug}.webp">
<div class="ttl">{bidi(c['title'])}</div>
<div class="ol">آخر این دوره می‌تونی:</div><ul>{outs}</ul></div>""",
 ".cov{width:704px;height:440px;align-self:center;border-radius:32px;margin-top:44px;display:block;box-shadow:0 10px 30px rgba(28,45,90,.10)}"
 ".ttl{font-weight:900;font-size:58px;line-height:1.4;margin-top:36px}"
 ".ol{font-weight:700;font-size:40px;color:var(--muted);margin-top:30px}ul{list-style:none;margin-top:14px}"
 "li{font-weight:600;font-size:42px;line-height:1.45;padding:5px 0;display:flex;gap:18px}li::before{content:'';width:16px;height:16px;border-radius:50%;background:var(--navy);flex:none;margin-top:24px}"),
     (1440, short, f"zandiacademy.com/courses/{slug}/"))
conv = "".join(f"""<div class="card cv"><img src="{REPO}/assets/images/course-conversation-{s}-400.webp"><div><div class="cn">دوره مکالمه <bdi dir="ltr">{s.upper()}</bdi></div><div class="cs">{t}</div></div></div>"""
               for s, t in [("a1", "برای وقتی که پایه <bdi dir=\"ltr\">A1</bdi> رو داری"), ("a2", "لازم نیست اول دوره متوسط <bdi dir=\"ltr\">A2</bdi> رو تموم کنی")])
add("doreha", "d4", page(f"""<div class="page">{label('doreha','دوره‌ها')}<h1 style="font-size:80px">{bidi(C['conversation-a1']['title'])}</h1>{conv}</div>""",
 ".cv{margin-top:36px;padding:28px;display:flex;gap:34px;align-items:center}.cv:first-of-type{margin-top:60px}"
 ".cv img{width:320px;height:200px;border-radius:24px;flex:none}.cn{font-weight:900;font-size:52px}.cs{font-weight:600;font-size:38px;color:var(--muted);line-height:1.5;margin-top:10px}"),
 (1420, "دوره‌های مکالمه", "zandiacademy.com/courses/"))
dl = D["deliverables_a1"]
first = lambda s: s.split(".")[0] + "."
inc = [("play", dl[0]["title"], "ویدیوها کوتاهن، بین چند دقیقه تا یه ربع."),
       ("clipboard", dl[1]["title"], "تمرین‌ها رو می‌فرستی و ادمین‌ها تصحیح‌شده برات پس می‌فرستن."),
       ("chat", dl[2]["title"], "هر ساعتی از شبانه‌روز سوال داشتی بپرس."),
       ("users", dl[3]["title"], "یه جلسه ۱۵ دقیقه‌ای توی گوگل میت با خودم."),
       ("gift", "هدیه ثبت‌نام", "۳۰ روز رایگان اشتراک پادکست")]
ROWI = {"play": '<path d="M9 7.5v9l7.5-4.5z"/>', "clipboard": '<rect x="6" y="5" width="12" height="15" rx="2"/><path d="M9.5 5V3.8h5V5M9 10h6M9 13.5h6M9 17h3.5"/>',
        "chat": '<path d="M20 12c0 3.9-3.6 7-8 7-1 0-1.9-.15-2.8-.42L5 20l1.1-3.2A6.6 6.6 0 0 1 4 12c0-3.9 3.6-7 8-7s8 3.1 8 7Z"/>',
        "users": '<circle cx="9" cy="8.5" r="3"/><path d="M3.5 19c.5-3 2.7-4.8 5.5-4.8s5 1.8 5.5 4.8"/><circle cx="17" cy="9.5" r="2.4"/><path d="M15.8 14.4c2.3.2 4 1.8 4.4 4.6"/>',
        "gift": '<rect x="4" y="9" width="16" height="11" rx="2"/><path d="M12 9v11M4 13h16M12 9c-1.5-3.5-5.5-3.5-5-1 .3 1.4 3 1 5 1Zm0 0c1.5-3.5 5.5-3.5 5-1-.3 1.4-3 1-5 1Z"/>'}
irows = "".join(f'<div class="ir"><div class="ii"><svg viewBox="0 0 24 24" width="52" height="52" fill="none" stroke="#fff" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{ROWI[k]}</svg></div><div><div class="it">{t}</div><div class="ib">{b}</div></div></div>' for k, t, b in inc)
add("doreha", "d5", page(f"""<div class="page">{label('doreha','دوره‌ها')}<h1 style="font-size:80px;margin-top:56px">توی هر دوره چی داری؟</h1><div class="sub" style="margin-top:8px">دوره‌های <bdi dir="ltr">A1</bdi>، <bdi dir="ltr">A2</bdi> و <bdi dir="ltr">B1</bdi></div><div class="irs">{irows}</div></div>""",
 ".irs{margin-top:44px;display:flex;flex-direction:column;gap:30px}.ir{display:flex;gap:34px;align-items:center}"
 ".ii{width:96px;height:96px;border-radius:50%;background:var(--navy);display:flex;align-items:center;justify-content:center;flex:none}"
 ".it{font-weight:900;font-size:50px}.ib{font-weight:600;font-size:38px;color:var(--muted);line-height:1.5;margin-top:4px}"))

# ═══ سوالات ═══════════════════════════════════════════════════════════════
for i, f in enumerate(D["faqs"], 1):
    add("soalat", f"s{i}", page(f"""<div class="page">{label('soalat','سوالات')}
<div class="mid"><div class="qb"{' data-pop="0.8"' if i == 1 else ''}>{bidi(f['question'])}</div>
<div class="{'mchar' if i == 1 else ''}" style="align-self:center;margin-top:6px">{croissant('curious',f's{i}',300)}</div>
<div class="card ans"{' data-in="1.4"' if i == 1 else ''}>{bidi(f['answer'])}</div></div></div>""",
 ".mid{flex:1;display:flex;flex-direction:column;justify-content:center;padding-bottom:40px}.qb{position:relative;align-self:center;background:var(--navy);color:#fff;font-weight:900;font-size:60px;line-height:1.45;text-align:center;padding:40px 56px 48px;border-radius:48px;max-width:888px}"
 ".qb::after{content:'';position:absolute;bottom:-18px;left:50%;margin-left:-20px;width:40px;height:40px;background:inherit;transform:rotate(45deg);border-radius:6px}"
 ".ans{margin-top:26px;padding:50px 56px 56px;font-weight:600;font-size:48px;line-height:1.75}", anim=(i == 1)))
MOVE["s1"] = (8, [(.05, "slide"), (.55, "boing"), (.8, "pop_hi"), (1.4, "blip")])

# ═══ تعیین سطح ════════════════════════════════════════════════════════════
P = D["placement"]
add("taeen", "t1", page(f"""
<div class="shadow" style="left:370px;top:780px;width:340px;height:34px"></div>
<div class="mchar" style="position:absolute;left:280px;top:420px">{croissant('wink','t1',520)}</div>
<div class="page" style="top:880px;text-align:center"><div class="pill" data-in="0.85">{P['eyebrow']}</div>
<h1 data-in="1.1" style="margin-top:36px;font-size:88px">{P['title']}</h1><div class="sub" data-in="1.4" style="font-size:44px">{bidi(P['lead'])}</div></div>""", anim=True))
MOVE["t1"] = (7, [(.05, "slide"), (.55, "boing"), (.85, "blip2")])
rules = [P["rules"][0]["title"], P["rules"][1]["title"], P["rules"][2]["title"]]
add("taeen", "t2", page(f"""<div class="page">{label('taeen','تعیین سطح')}<h1>چطوریه؟</h1><div class="rl">"""
 + "".join(f'<div class="card rr"><i></i><span>{bidi(t)}</span></div>' for t in rules)
 + """</div><div class="sub" style="margin-top:46px">🎯 نتیجه رو همون لحظه می‌بینی و می‌فهمی<br>از کدوم دوره باید شروع کنی.</div></div>""",
 ".rl{margin-top:60px;display:flex;flex-direction:column;gap:22px}.rr{padding:36px 44px;font-weight:700;font-size:50px;display:flex;gap:26px;align-items:center}"
 ".rr i{width:22px;height:22px;border-radius:50%;background:var(--navy);flex:none}"),
 (1440, "تعیین سطح رایگان", "zandiacademy.com/placement/"))
chain = "".join(f'<div class="cp"><div class="cd{" on" if k == 2 else ""}"></div><div class="cl lt">{lv}</div><div class="cw">آزمون {"۱۲۳"[k]}</div></div>' for k, lv in enumerate(["A1", "A2", "B1"]))
add("taeen", "t3", page(f"""<div class="page">{label('taeen','تعیین سطح')}<h1>نتیجه‌ت رو نگه دار</h1>
<div class="sub" style="font-size:46px">{P['save_prompt']}</div>
<div class="card ch"><div class="cht">{P['history_title']}</div><div class="cps">{chain}</div><div class="chn">{P['history_note']}</div></div></div>""",
 ".ch{margin-top:70px;padding:44px 50px 50px}.cht{font-weight:900;font-size:46px}.cps{display:flex;justify-content:space-between;margin:44px 30px 0;position:relative}"
 ".cps::before{content:'';position:absolute;left:40px;right:40px;top:19px;height:4px;background:var(--line)}.cp{display:flex;flex-direction:column;align-items:center;position:relative;width:160px}"
 ".cd{width:42px;height:42px;border-radius:50%;background:#fff;border:6px solid var(--navy)}.cd.on{background:var(--navy)}.cl{font-weight:900;font-size:48px;margin-top:16px}.cw{font-weight:600;font-size:34px;color:var(--muted)}"
 ".chn{font-weight:600;font-size:38px;color:var(--muted);margin-top:36px;line-height:1.6}"),
 (1440, "ساختن حساب", "zandiacademy.com/register/"))

out = pathlib.Path("out"); out.mkdir(exist_ok=True)
for hl, items in HL.items():
    for stem, h in items:
        (out / f"{stem}.html").write_text(h, encoding="utf-8")
json.dump({"order": {k: [s for s, _ in v] for k, v in HL.items()}, "stick": STICK, "move": MOVE}, open("out/index.json", "w"), ensure_ascii=False, indent=1)
print({k: len(v) for k, v in HL.items()})
