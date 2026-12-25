// The engine of the academy's drawn story reels: one file with the clock, the camera, subtitles, shapes, people and acting.
// Load after gsap and words.js. A page sets window.REEL = {end, off, sfx}. The recipe: instagram/docs/story-reels.md
// ---------- helpers ----------
const OFF = window.REEL.off ?? 0.1;  // the voice starts this many seconds into the video
const V = t => t + OFF;              // voice time -> video time
const END = window.REEL.end;
const tl = gsap.timeline({paused: true});
const CUES = [];
const UPD = [];
const $ = s => document.querySelector(s);
const $$ = s => Array.from(document.querySelectorAll(s));
function cue(t, name, gain = 1) { CUES.push({t: +t.toFixed(3), name, gain: +(gain * (window.REEL.sfx ?? 1)).toFixed(3)}); }   // REEL.sfx: all sound effects quieter or louder
let seed = 1234567;
function rnd(a = 0, b = 1) { seed = (seed * 1664525 + 1013904223) % 4294967296; return a + (b - a) * seed / 4294967296; }
const fa = n => String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);

function on(id, t) { tl.set('#' + id, {visibility: 'visible'}, t); }
function off(id, t) { tl.set('#' + id, {visibility: 'hidden'}, t); }
function wIn(el, t, o = {}) {
  tl.fromTo(el, {opacity: 0, y: o.y ?? 46, scale: o.s ?? .88, filter: `blur(${o.b ?? 16}px)`},
    {opacity: 1, y: 0, scale: 1, filter: 'blur(0px)', duration: o.d ?? .34, ease: o.ease ?? 'power3.out', immediateRender: false}, t);
}
function slam(el, t, o = {}) {
  tl.fromTo(el, {opacity: 0, scale: o.from ?? 1.9, filter: 'blur(20px)'},
    {opacity: 1, scale: 1, filter: 'blur(0px)', duration: o.d ?? .3, ease: o.ease ?? 'back.out(1.8)', immediateRender: false}, t);
}
function popIn(el, t, o = {}) {
  tl.fromTo(el, {opacity: 0, scale: o.from ?? 0, rotation: o.r ?? 0},
    {opacity: 1, scale: 1, rotation: 0, duration: o.d ?? .5, ease: o.ease ?? 'back.out(2.2)', immediateRender: false}, t);
}
function out(el, t, o = {}) {
  tl.to(el, {opacity: 0, y: o.y ?? -40, scale: o.s ?? 1, filter: `blur(${o.b ?? 14}px)`, duration: o.d ?? .25, ease: 'power2.in'}, t);
}
function words(sel, times, o = {}) {
  const ws = $$(sel + ' .w');
  ws.forEach((w, i) => { if (times[i] != null) { wIn(w, times[i] - .06, o); } });
  return ws;
}
function shake(el, t, amp = 16, dur = .35) {
  const n = 9, kf = [];
  for (let i = 0; i < n; i++) { const k = 1 - i / n; kf.push({x: rnd(-amp, amp) * k, y: rnd(-amp, amp) * k, duration: dur / (n + 1), ease: 'none'}); }
  kf.push({x: 0, y: 0, duration: dur / (n + 1)});
  tl.to(el, {keyframes: kf}, t);
}
function flash(t, color = '#fff', peak = 1, d = .32) {
  tl.set('#flash', {background: color}, t);
  tl.fromTo('#flash', {opacity: peak}, {opacity: 0, duration: d, ease: 'power2.out', immediateRender: false}, t);
}
function drift(el, t0, t1, from, to) { tl.fromTo(el, from, Object.assign({duration: t1 - t0, ease: 'none', immediateRender: false}, to), t0); }

tl.set({}, {}, END);

// ---------- call at the end of the reel script: seek API for the renderer ----------
function finishReel() {
window.CUES = CUES.sort((a, b) => a.t - b.t);
window.DURATION = END;
window.__seek = t => {
  tl.time(t, false);
  UPD.forEach(f => f(t));
  const f = Math.round(t * 30);
  $('#grain').style.transform = `translate(${(f * 37) % 160 - 80}px,${(f * 91) % 160 - 80}px)`;
};
Promise.all([document.fonts.ready, ...$$('img').map(i => i.decode().catch(() => {}))]).then(() => { window.__seek(0); window.READY = true; });
}

const w = i => V(WT[i]), we = i => V(WE[i]);
const lw = (li, k = 0) => w(WL.indexOf(li) + k), lwe = (li, k = 0) => we(WL.indexOf(li) + k), ln = li => WL.filter(x => x === li).length;
const svg = (d, s = 48, k = 2.6, o = '') => `<svg width="${s}" height="${s}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${k}" stroke-linecap="round" stroke-linejoin="round" ${o}>${d}</svg>`;

// a big line of words: «*word» gold, «^word» red
const big = (id, s, top, size, st = '') => `<div class="big" id="${id}" style="top:${top}px;font-size:${size}px;${st}">${s.split(' ').map(x => `<span class="w${x[0] === '*' ? ' lm' : x[0] === '^' ? ' rd' : ''}">${x.replace(/^[*^]/, '')}</span>`).join('')}</div>`;
const add = (html, sel = '#world') => $(sel).insertAdjacentHTML('beforeend', html);

// ---------- moves ----------
const pop = (el, t, o = {}) => tl.fromTo(el, {opacity: 0, scale: o.from ?? .6, x: o.x ?? 0, y: o.y ?? 0, filter: 'blur(6px)'}, {opacity: 1, scale: o.to ?? 1, x: 0, y: 0, filter: 'blur(0px)', duration: o.d ?? .32, ease: o.ease ?? 'back.out(1.8)', immediateRender: false}, t);
const gone = (el, t, o = {}) => tl.to(el, {opacity: 0, x: o.x ?? 0, y: o.y ?? 24, scale: o.s ?? .95, filter: 'blur(9px)', duration: o.d ?? .28, ease: 'power2.in'}, t);
const hit = (el, t, o = {}) => tl.fromTo(el, {opacity: 0, scale: o.from ?? 1.8, filter: 'blur(12px)'}, {opacity: 1, scale: 1, filter: 'blur(0px)', duration: o.d ?? .26, ease: 'back.out(1.6)', immediateRender: false}, t - .05);
const scr = (a, b, t, d = .3) => { if (a) tl.to(a, {opacity: 0, duration: d * .8}, t); tl.fromTo(b, {opacity: 0}, {opacity: 1, duration: d, immediateRender: false}, t); };
const bump = (el, t, s = 1.1, d = .11) => tl.fromTo(el, {scale: 1}, {scale: s, duration: d, yoyo: true, repeat: 1, immediateRender: false}, t);
const stamp = (el, t, rot = -7, o = {}) => { tl.fromTo(el, {opacity: 0, scale: 2.4, rotation: 0}, {opacity: 1, scale: 1, rotation: rot, duration: .2, ease: 'power4.in', immediateRender: false}, t - .18); cue(t, 'stamp', o.g ?? .7); };
// the words of a big line, each on its own spoken time (line li, from word k)
const say = (id, li, k = 0, o = {}) => $$(`#${id} .w`).forEach((x, i) => hit(x, lw(li, k + i), {from: o.from ?? 1.5, d: o.d ?? .22}));
$('#world').insertAdjacentHTML('beforeend', '<div id="sparks"></div>');
$('#sparks').innerHTML = Array.from({length: 54}, () => '<div class="spk"></div>').join('');
const SPK = $$('.spk'); let spn = 0;
function sparks(t, x, y, col = '#FFC83D', R = 200) {
  const set = SPK.slice(spn, spn + 18); spn = (spn + 18) % 54;
  set.forEach(s => { const a = rnd(0, 6.283), r = rnd(R * .35, R); tl.set(s, {background: col, boxShadow: `0 0 12px ${col}`}, t); tl.fromTo(s, {x, y, opacity: 1, scale: rnd(.6, 1.4)}, {x: x + Math.cos(a) * r, y: y + Math.sin(a) * r + 60, opacity: 0, scale: .3, duration: rnd(.5, .8), ease: 'power2.out', immediateRender: false}, t + rnd(0, .05)); });
}

// ---------- captions under the picture: lines = [[line, endTime or null, french? (its Persian meaning), [words per caption]?]] ----------
const CAPS = [];
function captions(list) {
  list.forEach(([li, end, ink, split]) => { const idx = WL.map((l, i) => l === li ? i : -1).filter(i => i >= 0), n = Math.ceil(idx.length / 5), per = Math.ceil(idx.length / n), sp = split ?? Array(n).fill(per); let k = 0; sp.forEach((c, j) => { if (c < 0) { k -= c; return; } if (k < idx.length) CAPS.push({ids: idx.slice(k, k + c), li, ink: Array.isArray(ink) ? ink[j] : ink, end: k + c >= idx.length || sp.slice(j + 1).every(x => x < 0) ? end : null}); k += c; }); });
  add('<div id="caps">' + CAPS.map((c, k) => `<div class="cap2${c.ink ? ' fr' : ''}" id="cp${k}">${c.ids.map(i => `<span class="w">${WW[i]}</span>`).join('')}</div>`).join('') + '</div>');
  CAPS.forEach((c, k) => {
    const ids = c.ids, el = '#cp' + k, ws = $$(el + ' .w'), a = ids[0], b = ids[ids.length - 1], nx = CAPS[k + 1];
    tl.set(el, {visibility: 'visible'}, w(a) - .1);
    ws.forEach((x, i) => {
      tl.fromTo(x, {opacity: 0, y: 18, filter: 'blur(6px)'}, {opacity: 1, y: 0, filter: 'blur(0px)', duration: .2, ease: 'power2.out', immediateRender: false}, w(a + i) - .06);
      { tl.to(x, {color: '#FFC83D', scale: 1.06, duration: .07}, w(a + i)); tl.to(x, {color: '#FFFFFF', scale: 1, duration: .14}, i < ids.length - 1 ? w(a + i + 1) : we(b) + .1); }
    });
    const e = Math.min(c.end ?? 1e9, nx ? w(nx.ids[0]) - .2 : 1e9, we(b) + .7);
    if (c.ink && c.ink !== 1) { add(`<div class="capfa" id="cpf${k}">${c.ink}</div>`); tl.fromTo('#cpf' + k, {opacity: 0, y: 16}, {opacity: 1, y: 0, duration: .2, immediateRender: false}, w(a) + .1); tl.to('#cpf' + k, {opacity: 0, duration: .15}, e); }
    tl.to(ws, {opacity: 0, y: -12, filter: 'blur(6px)', duration: .15, ease: 'power2.in'}, e); tl.set(el, {visibility: 'hidden'}, e + .17);
  });
}

// the whole scene breathes; call at the end of build()
function breathe() { UPD.push(t => { const k = Math.sin(t / END * Math.PI * 2); $('#sv').style.transform = `translate(${Math.sin(t / END * Math.PI * 4) * 4}px,${k * 5}px) scale(${1.012 + .008 * k})`; }); }

const start = build => Promise.all([...['900', '700', '600', '400'].map(x => document.fonts.load(`${x} 80px Peyda`)), document.fonts.load('900 80px Playfair')]).then(() => { build(); breathe(); finishReel(); });

// ---------- shapes ----------
const INK = window.FILM?.ink ?? '#131A38', P = Object.assign({skin: '#EBB08B', skin2: '#D9936C', hair: '#2B1B26', red: '#E8603C', red2: '#C9482A', cream: '#F6E6C8', cream2: '#E9D2A9', teal: '#1F7F86', teal2: '#166069', night: '#12122E', night2: '#1E1F4B', yel: '#FFC83D', pink: '#FF6F91', vio: '#5B3FD6', gold: '#FFC83D', blue: '#3C5BA9'}, window.FILM?.colors);
const st = (w = 8, c = INK) => `stroke="${c}" stroke-width="${w}" stroke-linejoin="round" stroke-linecap="round"`;
const pth = (d, f = 'none', w = 8, o = '') => `<path d="${d}" fill="${f}" ${w ? st(w) : ''} ${o}/>`;
const rct = (x, y, w, h, r, f, s = 8, o = '') => `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${r}" fill="${f}" ${s ? st(s) : ''} ${o}/>`;
const cir = (x, y, r, f, s = 8, o = '') => `<circle cx="${x}" cy="${y}" r="${r}" fill="${f}" ${s ? st(s) : ''} ${o}/>`;
const elp = (x, y, a, b, f, s = 8, o = '') => `<ellipse cx="${x}" cy="${y}" rx="${a}" ry="${b}" fill="${f}" ${s ? st(s) : ''} ${o}/>`;
const G = (id, inner, o = '') => `<g ${id ? `id="${id}"` : ''} ${o}>${inner}</g>`;
const tx = (s, x, y, z, f = '#fff', o = '') => `<text x="${x}" y="${y}" font-size="${z}" fill="${f}" font-family="Peyda" font-weight="900" text-anchor="middle" direction="rtl" ${o}>${s}</text>`;
// ---------- the engine ----------
// Two clocks. `tl` (kit.js) = the video: voice, captions, stamps, sounds. `fl` = the FILM: 15 pictures a second, and it can run backwards.
// Everything that moves inside the drawing goes on `fl` or in FU (functions of the film time), so a rewind takes it all back by itself.
const fl = gsap.timeline({paused: true}), FU = [];
let REW = null;                                                    // rewind(from, until, backTo): video seconds from…until, the film runs back to backTo
const ftime = t => !REW || t < REW.a || t >= REW.b ? t : REW.a - (REW.a - REW.to) * gsap.parseEase('power2.inOut')((t - REW.a) / (REW.b - REW.a));
let boil = -1;
UPD.push(t => { const f = Math.floor(ftime(t) * 15 + .01) / 15; fl.time(f, false); FU.forEach(u => u(f)); const b = Math.floor(t * 7.5 + .01) % 4; if (b !== boil) { $('#bt').setAttribute('seed', 3 + b * 7); boil = b; } });
// a shot = one drawing (1080×1920) with its own camera. Several can stand on the page; only the shown one is visible
const shot = (id, inner) => $('#ink').insertAdjacentHTML('beforeend', `<g class="shot" id="${id}"><g class="kam" id="${id}c">${inner}</g></g>`);
const show = (id, t0, t1) => { if (t0 <= 0) gsap.set('#' + id, {visibility: 'visible'}); else fl.set('#' + id, {visibility: 'visible'}, t0); if (t1) fl.set('#' + id, {visibility: 'hidden'}, t1); };
// the camera of a shot: keys [time, centre x, centre y, zoom, ease]. It runs on the smooth clock (30 a second); only the drawing is at 15
const CAM = {}, cam = (id, keys) => { CAM[id] = keys; };
UPD.push(t => { const f = ftime(t); for (const id in CAM) { const K = CAM[id]; let i = 0; while (i < K.length - 1 && f >= K[i + 1][0]) i++; const a = K[i], b = K[i + 1] ?? a, u = b === a ? 0 : gsap.parseEase(b[4] ?? 'power2.inOut')(Math.min(1, Math.max(0, (f - a[0]) / (b[0] - a[0] || 1)))), m = (p, q) => p + (q - p) * u, z = m(a[3], b[3]); $('#' + id + 'c').setAttribute('transform', `translate(540 860) scale(${z.toFixed(4)}) translate(${(-m(a[1], b[1])).toFixed(2)} ${(-m(a[2], b[2])).toFixed(2)})`); } });
// the film runs back from second a to second b, to the film time `to`: white lines, «◀◀», a shaking grey picture and the tape sound
function rewind(a, b, to) {
  REW = {a, b, to};
  $('#rw').innerHTML = Array.from({length: 9}, (_, i) => `<div class="ln" style="top:${i * 213}px;height:${[10, 34, 6, 60, 14, 8, 44, 12, 26][i]}px"></div>`).join('') + `<div id="rwi"><svg width="420" height="230" viewBox="0 0 42 23"><path d="M20 1 2 11.500 20 22zM40 1 22 11.500 40 22z" fill="#fff" stroke="${INK}" stroke-width="2" stroke-linejoin="round"/></svg></div>`;
  tl.fromTo('#rw', {opacity: 0}, {opacity: 1, duration: .06, immediateRender: false}, a - .02); tl.to('#rw', {opacity: 0, duration: .08}, b - .04);
  $$('#rw .ln').forEach((e, i) => tl.fromTo(e, {y: 0}, {y: (i % 2 ? -1 : 1) * (420 + i * 60), duration: b - a, ease: 'none', immediateRender: false}, a));
  cue(a - .02, 'scrub', .6); cue(a + .1, 'rev', .5); cue(b - .03, 'click', .7);
  UPD.push(t => { const on = t >= a && t < b; $('#film').style.filter = on ? 'saturate(.55) contrast(1.12) hue-rotate(-8deg)' : ''; $('#film').style.transform = on ? `translateX(${[0, 9, -7, 5, -10, 4][Math.floor(t * 30) % 6]}px)` : ''; });
}
// ---------- acting: call these inside a FU function, k = the person's prefix ----------
const att = (id, a, v) => { const e = $(id); if (e.getAttribute(a) !== String(v)) e.setAttribute(a, v); };
const lid = (k, v) => [0, 1].forEach(i => att(`#${k}lid${i}`, 'y', (-92 + v * 62).toFixed(1)));          // 0 = wide open, .5 = calm, .72 = bored, 1.35 = a blink
const face = (k, m) => { att(`#${k}mo`, 'd', MOUTH[m]); att(`#${k}mo`, 'fill', m === 'smile' || m === 'o' ? '#6B1E2E' : 'none'); };   // flat huh o smile bored small
const look = (k, x, y, s = 1) => [0, 1].forEach(i => att(`#${k}pu${i}`, 'transform', `translate(${(+x).toFixed(1)} ${(+y).toFixed(1)}) scale(${s})`));  // x −9…9, y 13 = down at the phone
const brows = (k, up, tilt = 0) => { att(`#${k}br0`, 'transform', `translate(0 ${-up}) rotate(${tilt} -54 -66)`); att(`#${k}br1`, 'transform', `translate(0 ${-up - tilt * 1.75})`); };
const talk = (k, f, on) => { const h = on ? [.25, 1.1, .5, 1.35, .15, .9, .4, 1.2][Math.floor(f * 9) % 8] : .15; att(`#${k}mo`, 'transform', `translate(0 ${(86 * (1 - h)).toFixed(1)}) scale(1 ${h})`); };   // youHead only
// big words like the drawing: an ink edge
const outline = sel => $$(sel).forEach(x => { x.style.webkitTextStroke = '22px ' + INK; x.style.paintOrder = 'stroke fill'; x.style.textShadow = '0 10px 0 rgba(19,26,56,.6)'; x.querySelectorAll('.w').forEach(y => { y.style.textShadow = 'none'; }); });
// ---------- people ----------
// a head around (0,0); k = a prefix, so the page can move its eyes, brows and mouth
const MOUTH = {flat: 'M-26 88 H26', huh: 'M-30 92 Q-14 78 0 90 T30 86', o: 'M-15 90 a15 17 0 1 0 30 0 a15 17 0 1 0 -30 0', smile: 'M-38 78 Q0 122 38 78 Q0 92 -38 78Z', bored: 'M-24 94 Q0 84 24 94', small: 'M-12 88 H12'};
// o.hair, o.skin, o.skin2 = other colours; o.glasses = false
function manHead(k, o = {}) {
  const Q = Object.assign({}, P, o), glasses = o.glasses !== false, lens = o.lens ?? 'rgba(255,255,255,.16)';
  return G(k + 'head', `${pth('M-46 118 V214 Q0 246 46 214 V118Z', Q.skin2)}${G('', pth('M-46 168 Q0 206 46 168 V214 Q0 246 -46 214Z', 'rgba(120,50,40,.22)', 0))}
    ${elp(-124, 16, 25, 36, Q.skin)}${elp(124, 16, 25, 36, Q.skin)}${pth('M-130 8 q-10 10 2 22M130 8 q10 10 -2 22', 'none', 5)}
    ${pth('M-120 -50 C-124 -160 124 -160 120 -50 L114 44 C108 118 56 154 0 154 C-56 154 -108 118 -114 44Z', Q.skin)}
    ${pth('M-114 34 C-108 118 -56 151 0 151 C56 151 108 118 114 34 C98 74 74 66 52 58 C28 50 -28 50 -52 58 C-74 66 -98 74 -114 34Z', 'rgba(43,27,38,.26)', 0)}
    ${pth('M-132 -14 C-160 -120 -112 -190 -58 -196 C-34 -226 44 -222 66 -198 C128 -186 158 -112 132 -14 C120 -34 118 -70 104 -88 C64 -64 26 -92 6 -104 C-26 -72 -72 -70 -100 -92 C-116 -72 -120 -38 -132 -14Z', Q.hair)}
    ${pth('M-70 -176 q26 -22 58 -16M34 -190 q40 0 58 26', 'none', 5, 'stroke="#5A3A4B" style="stroke:#5A3A4B"')}
    ${elp(-84, 54, 24, 15, 'rgba(232,96,60,.35)', 0)}${elp(84, 54, 24, 15, 'rgba(232,96,60,.35)', 0)}
    ${pth('M4 14 q22 34 -6 40', 'none', 7)}
    ${G('', [-52, 52].map((x, i) => `<g transform="translate(${x} 4)"><g clip-path="url(#eye)">${elp(0, 0, 32, 34, '#fff', 0)}<g id="${k}pu${i}">${cir(0, 0, 15, INK, 0)}${cir(5, -5, 5, '#fff', 0)}</g><rect id="${k}lid${i}" x="-40" y="-92" width="80" height="60" fill="${Q.skin2}"/></g>${cir(0, 0, glasses ? 46 : 33, glasses ? lens : 'none', 8, `id="${k}ln${i}"`)}</g>`).join(''))}
    ${glasses ? pth('M-7 0 Q0 -8 7 0', 'none', 8) + pth('M-98 -4 L-122 -10M98 -4 L122 -10', 'none', 8) : ''}
    ${G(k + 'br0', pth('M-84 -58 Q-54 -78 -22 -60', 'none', 15))}${G(k + 'br1', pth('M84 -58 Q54 -78 22 -60', 'none', 15))}
    <path id="${k}mo" d="${MOUTH.flat}" fill="none" ${st(9)}/>`);
}

// a body behind a head (shoulders + chest), and two arms that hold a phone
const body = (c, c2, o = '') => pth('M-64 186 C-150 196 -236 226 -252 330 L-280 700 H280 L252 330 C236 226 150 196 64 186 Q0 244 -64 186Z', c) + pth('M-64 186 Q0 244 64 186 L74 204 Q0 272 -74 204Z', c2) + o;
// the lap and the legs of someone who sits
const legs = c => [-1, 1].map(i => `<g transform="scale(${i} 1)">${pth('M8 640 H262 C300 640 306 760 296 840 L270 1500 H60 L20 860Z', c)}${pth('M40 700 Q150 660 262 706', 'none', 6, 'style="stroke:rgba(20,16,60,.4)"')}</g>`).join('');
const limb = (d, c, w = 104) => `<path d="${d}" fill="none" ${st(w + 16)}/><path d="${d}" fill="none" stroke="${c}" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round"/>`;

const RX = 290, RY = 190, RW = 500, RH = 900;

const phoneBody = (inner, extra = '', id = 'scr') => `${pth('M286 1000 C210 1060 200 1190 270 1320 L322 1500 H748 L800 1330 C862 1200 866 1080 806 1010Z', P.skin, 10)}${pth('M296 1470 H776 L880 2900 H190Z', P.sleeve ?? P.red, 10)}${rct(276, 1440, 520, 92, 40, P.cream, 10)}
  ${rct(RX - 26, RY - 26, RW + 52, RH + 52, 74, '#17162C', 10)}<clipPath id="${id}"><rect x="${RX}" y="${RY}" width="${RW}" height="${RH}" rx="50"/></clipPath><g clip-path="url(#${id})">${inner}</g>${rct(RX, RY, RW, RH, 50, 'none', 5)}${rct(480, RY + 18, 120, 30, 15, '#0B0B1C', 0)}${extra}
  ${[700, 806, 912, 1012].map((y, i) => pth(`M${RX - 66} ${y} h70 a34 36 0 0 1 0 74 h-60 q-44 0 -44 -36 q0 -38 34 -38z`, P.skin, 9)).join('')}`;
const thumb = id => G(id, `${pth('M1330 2300 L1240 1660 C1210 1420 1090 1290 960 1200 C880 1140 800 1076 744 1036 C704 1008 656 1034 664 1082 C672 1130 740 1180 800 1250 C850 1320 840 1420 850 1560 L870 2300Z', P.skin, 10)}${pth('M850 1560 C870 1500 900 1470 940 1450', 'none', 7)}${pth('M836 1700 L1290 1640 L1700 3400 H860Z', P.sleeve ?? P.red, 10)}${pth('M822 1660 L1262 1600 L1284 1700 L836 1762Z', P.cream, 10)}${pth('M690 1052 C708 1042 734 1058 742 1078 C730 1100 706 1098 694 1086Z', '#F9D3BC', 6)}`);

const flip = d => d.replace(/([ML ])(-?\d+(?:\.\d+)?) /g, (m, a, x) => `${a}${-x} `);
const eyes = (k, Q, g) => [-52, 52].map((x, i) => `<g transform="translate(${x} 4)"><g clip-path="url(#eye)">${elp(0, 0, 32, 34, '#fff', 0)}<g id="${k}pu${i}">${cir(0, 0, 15, INK, 0)}${cir(5, -5, 5, '#fff', 0)}</g><rect id="${k}lid${i}" x="-40" y="-92" width="80" height="60" fill="${Q.skin2}"/></g>${cir(0, 0, g ? g.r ?? 46 : 33, g ? 'rgba(255,255,255,.16)' : 'none', g ? 9 : 8, `id="${k}ln${i}"${g?.c ? ` style="stroke:${g.c}"` : ''}`)}${Q.lash ? pth(i ? 'M30 -14 l18 -12M34 -2 l20 -4' : 'M-30 -14 l-18 -12M-34 -2 l-20 -4', 'none', 7) : ''}</g>`).join('') + (g ? pth('M-7 0 Q0 -8 7 0', 'none', 8, g.c ? `style="stroke:${g.c}"` : '') : '');
const HAIR = {
  short: 'M-132 -14 C-160 -120 -112 -190 -58 -196 C-34 -226 44 -222 66 -198 C128 -186 158 -112 132 -14 C120 -34 118 -70 104 -88 C64 -64 26 -92 6 -104 C-26 -72 -72 -70 -100 -92 C-116 -72 -120 -38 -132 -14Z',
  curly: 'M-136 0 C-176 -20 -176 -74 -142 -92 C-168 -138 -122 -186 -84 -172 C-72 -222 -8 -226 12 -192 C48 -230 108 -204 104 -162 C152 -168 178 -110 146 -84 C178 -62 172 -16 136 0 C124 -30 122 -62 104 -82 C72 -58 40 -86 18 -80 C-10 -54 -56 -62 -78 -86 C-104 -80 -122 -40 -136 0Z',
  side: 'M-130 -10 C-156 -120 -110 -196 -20 -204 C80 -212 156 -140 130 -10 C118 -44 112 -74 96 -92 C20 -74 -60 -84 -106 -128 C-116 -90 -118 -50 -130 -10Z',
  // women without a headscarf (from reel 4 on): the front hair; the hair behind the body is HAIRB
  long: 'M0 -116 C40 -104 96 -96 108 -40 C116 20 106 80 114 130 C120 180 128 216 112 268 C150 280 190 240 178 168 C168 90 182 10 164 -70 C146 -176 78 -212 0 -212 C-78 -212 -146 -176 -164 -70 C-182 10 -168 90 -178 168 C-190 240 -150 280 -112 268 C-128 216 -120 180 -114 130 C-106 80 -116 20 -108 -40 C-96 -96 -40 -104 0 -116Z',
  bob: 'M-104 -62 C-60 -46 60 -46 104 -62 C112 -10 104 60 104 104 C104 140 92 160 76 172 C120 192 168 170 170 116 C172 50 180 0 164 -70 C146 -178 78 -214 0 -214 C-78 -214 -146 -178 -164 -70 C-180 0 -172 50 -170 116 C-168 170 -120 192 -76 172 C-92 160 -104 140 -104 104 C-104 60 -112 -10 -104 -62Z',
  swept: 'M-126 0 C-156 -120 -104 -204 0 -204 C104 -204 156 -120 126 0 C120 -56 100 -92 60 -108 C10 -84 -60 -76 -96 -92 C-112 -70 -120 -40 -126 0Z',
  wavy: 'M30 -118 C70 -106 100 -92 106 -44 C130 0 96 50 118 96 C140 140 104 170 122 214 C160 222 196 180 176 134 C204 90 166 50 188 0 C196 -120 120 -216 10 -214 C-110 -216 -196 -120 -186 0 C-166 50 -204 90 -176 134 C-196 180 -160 222 -122 214 C-104 170 -140 140 -118 96 C-96 50 -130 0 -106 -44 C-90 -84 -20 -100 30 -118Z',
  flat: 'M-124 -30 C-134 -140 -90 -190 0 -192 C90 -190 134 -140 124 -30 L108 -92 C40 -110 -40 -110 -108 -92Z',
};
const HAIRB = {
  long: c => pth('M-150 -80 C-176 60 -206 240 -190 410 C-120 460 120 460 190 410 C206 240 176 60 150 -80Z', c),
  bob: c => pth('M-150 -80 C-176 20 -178 110 -156 184 H156 C178 110 176 20 150 -80Z', c),
  swept: c => cir(0, -214, 66, c) + pth('M-34 -240 q34 -26 66 4M-40 -206 q40 24 78 0', 'none', 5, 'opacity=".5"'),
  wavy: c => pth('M-160 -80 C-206 0 -160 60 -206 130 C-236 200 -186 250 -220 320 C-190 400 190 400 220 320 C186 250 236 200 206 130 C160 60 206 0 160 -80Z', c),
};
const BERET = (c, c2) => pth('M-138 -84 C-60 -122 60 -122 138 -84 L132 -118 C60 -150 -60 -150 -132 -118Z', c2, 8) + pth('M-134 -108 C-220 -150 -176 -262 -20 -262 C120 -266 214 -204 136 -108 C60 -146 -60 -146 -134 -108Z', c, 9) + pth('M-14 -260 q-4 -34 14 -42', 'none', 14) + pth('M-110 -190 C-80 -226 -30 -236 20 -234', 'none', 8, 'style="stroke:rgba(255,255,255,.4)"');
function head(k, o = {}) {
  const Q = Object.assign({}, P, o), h = o.hat, C = o.hatC ?? P.yel, C2 = o.hatC2 ?? '#F2A81D', scarf = ['scarf', 'granny', 'shawl', 'brim', 'veil'].includes(h);
  const flowers = (pts, a = '#FF6F91', b = '#1F7F86') => pts.map(([x, y], i) => `<g transform="translate(${x} ${y})">${[0, 72, 144, 216, 288].map(r => `<circle cx="0" cy="-9" r="7.500" fill="${i % 2 ? b : a}" transform="rotate(${r})"/>`).join('')}<circle r="5" fill="#FFC83D"/></g>`).join('');
  const hairC0 = o.hairC ?? P.hair;
  const back = h === 'shawl' ? pth('M-150 214 C-190 60 -164 -178 0 -190 C164 -178 190 60 150 214 C84 256 -84 256 -150 214Z', C) + (o.dots ? flowers(o.dots, C2, C2) : '')
    : h === 'brim' ? pth('M-140 206 C-178 60 -150 -140 0 -150 C150 -140 178 60 140 206 C84 250 -84 250 -140 206Z', C)
    : h === 'veil' ? pth('M-130 -150 C-250 60 -280 420 -300 760 H300 C280 420 250 60 130 -150Z', 'rgba(255,255,255,.82)', 9) + pth('M-134 90 C-168 -110 -90 -196 0 -196 C90 -196 168 -110 134 90Z', hairC0)
    : h === 'scarf' ? pth('M-152 206 C-192 60 -162 -178 0 -184 C162 -178 192 60 152 206 C84 250 -84 250 -152 206Z', C) + pth('M-120 -120 C-60 -170 60 -170 120 -120', 'none', 6, `style="stroke:${C2}"`)
    : h === 'granny' ? pth('M-168 214 C-208 50 -172 -196 0 -202 C172 -196 208 50 168 214 C90 262 -90 262 -168 214Z', C) + flowers([[-128, -92], [-66, -154], [14, -174], [92, -138], [142, -66], [-154, 8], [156, 30], [-142, 116], [140, 130]]) : '';
  const faceD = scarf ? 'M-104 -34 C-100 -128 100 -128 104 -34 L98 40 C90 110 48 142 0 142 C-48 142 -90 110 -98 40Z' : 'M-120 -50 C-124 -160 124 -160 120 -50 L114 44 C108 118 56 154 0 154 C-56 154 -108 118 -114 44Z';
  const hairC = o.hairC ?? P.hair, top = o.hair && !scarf ? pth(HAIR[o.hair], hairC) 
    : h === 'shawl' || h === 'veil' ? pth('M-112 26 C-138 -108 -88 -160 6 -164 C94 -160 138 -108 112 26 C106 -36 92 -72 66 -92 C22 -68 -38 -84 -58 -114 C-72 -84 -102 -46 -112 26Z', hairC) + pth('M-58 -114 C-40 -140 10 -150 50 -140', 'none', 5, 'opacity=".5"')
    : scarf ? pth('M-104 -34 C-88 -92 -20 -104 0 -74 C20 -104 88 -92 104 -34 C100 -128 -100 -128 -104 -34Z', hairC) : '';
  const hat = h === 'beanie' ? pth('M-128 -52 C-140 -190 -70 -232 0 -232 C70 -232 140 -190 128 -52Z', C) + rct(-140, -92, 280, 56, 26, C2) + [-84, -28, 28, 84].map(x => pth(`M${x} -86 V-42`, 'none', 5)).join('') + (o.pom === false ? '' : cir(0, -244, 34, C2))
    : h === 'fedora' ? pth('M-104 -96 C-110 -210 -60 -226 0 -206 C60 -226 110 -210 104 -96Z', C) + rct(-108, -124, 216, 34, 6, C2, 7) + pth('M-190 -84 C-120 -118 120 -118 190 -84 C120 -58 -120 -58 -190 -84Z', C)
    : h === 'cap' ? pth('M-122 -46 C-134 -176 -70 -214 0 -214 C70 -214 134 -176 122 -46 C70 -74 -70 -74 -122 -46Z', C) + pth('M-128 -50 C-70 -86 70 -86 128 -50 C150 -32 150 -16 128 -16 C70 -46 -70 -46 -128 -16 C-150 -16 -150 -32 -128 -50Z', C2) + cir(0, -210, 10, C2, 6)
    : h === 'beret' ? G(k + 'hat', BERET(C, C2))
    : h === 'flat' ? pth('M-150 -62 C-160 -150 -80 -196 10 -194 C110 -192 170 -140 158 -70 C90 -96 -60 -104 -150 -62Z', C) + pth('M-158 -58 C-90 -104 60 -102 168 -62 C120 -46 -60 -60 -158 -58Z', C2, 7) : '';
  const brim = h === 'brim' ? pth('M-118 -86 C-122 -200 -70 -226 0 -214 C70 -226 122 -200 118 -86Z', C) + pth('M-120 -118 C-60 -96 60 -96 120 -118 V-84 C60 -62 -60 -62 -120 -84Z', C2, 7) + pth('M-268 -62 C-200 -132 200 -132 268 -62 C210 -36 100 -58 0 -58 C-100 -58 -210 -36 -268 -62Z', C) : '';
  const tiara = h === 'veil' ? pth('M-86 -132 L-66 -196 L-34 -156 L0 -218 L34 -156 L66 -196 L86 -132 C40 -152 -40 -152 -86 -132Z', '#FFC83D', 7) + cir(0, -168, 10, '#FF5263', 5) : '';
  const wrap = h === 'veil' ? elp(-114, 22, 18, 28, Q.skin) + elp(114, 22, 18, 28, Q.skin) + cir(-116, 60, 9, '#FFC83D', 5) + cir(116, 60, 9, '#FFC83D', 5) : '';
  const fx = o.fx ? G(k + 'tint', pth(faceD, '#7C6CD8', 0), 'opacity="0"') : '';
  const fx2 = o.fx ? G(k + 'puf', elp(-88, 62, 44, 40, Q.skin, 7) + elp(88, 62, 44, 40, Q.skin, 7), 'opacity="0"') + G(k + 'shd', pth('M-108 -30 C-100 -120 100 -120 108 -30 L104 -8 H-104Z', 'rgba(56,60,150,.34)', 0) + [-74, -44, -14, 16, 46, 76].map((x, i) => pth(`M${x} -92 V${-34 + (i % 2) * 22}`, 'none', 5, 'style="stroke:rgba(40,42,120,.75)"')).join(''), 'opacity="0"') : '';
  const fx3 = o.fx ? G(k + 'swt', [[-116, -40], [112, -66], [124, 24]].map(([x, y]) => `<g transform="translate(${x} ${y})"><g class="sw">${pth('M0 -26 C18 0 20 22 0 24 C-20 22 -18 0 0 -26Z', '#9BDCFF', 6)}</g></g>`).join(''), 'opacity="0"') + G(k + 'trs', [-1, 1].map(s => pth(`M${s * 34} 34 C${s * 40} 70 ${s * 70} 120 ${s * 104} 210 L${s * 60} 214 C${s * 52} 140 ${s * 40} 90 ${s * 66} 36Z`, '#9BDCFF', 7)).join(''), 'opacity="0"') : '';
  return G(k + 'head', `${back}${pth('M-46 118 V214 Q0 246 46 214 V118Z', Q.skin2)}${h === 'veil' ? wrap : scarf ? pth('M-104 60 C-120 150 -60 214 0 214 C60 214 120 150 104 60 L98 176 C60 246 -60 246 -98 176Z', C) : `${elp(-122, 16, 25, 34, Q.skin)}${elp(122, 16, 25, 34, Q.skin)}`}
    ${h === 'granny' ? pth('M-20 196 L-86 262 L-30 270 L0 214 L30 270 L86 262 L20 196Z', C) + cir(0, 204, 18, C) : ''}${pth(faceD, Q.skin)}${fx}${o.stub ? pth('M-114 34 C-108 118 -56 151 0 151 C56 151 108 118 114 34 C98 74 74 66 52 58 C28 50 -28 50 -52 58 C-74 66 -98 74 -114 34Z', 'rgba(43,27,38,.26)', 0) : ''}
    ${o.beard ? pth('M-118 10 C-116 130 -60 184 0 184 C60 184 116 130 118 10 C100 60 70 62 44 58 C20 50 -20 50 -44 58 C-70 62 -100 60 -118 10Z', o.beard) : ''}${top}
    ${elp(-80, 54, 23, 15, 'rgba(232,96,60,.38)', 0)}${elp(80, 54, 23, 15, 'rgba(232,96,60,.38)', 0)}${o.old ? pth('M-96 26 q-8 16 -2 28M96 26 q8 16 2 28M-40 62 q-8 14 -4 24M40 62 q8 14 4 24M-34 -92 q34 -10 68 0', 'none', 4, 'opacity=".55"') : ''}
    ${o.mou ? pth('M-66 86 C-46 54 -14 60 0 68 C14 60 46 54 66 86 C40 94 16 86 0 80 C-16 86 -40 94 -66 86Z', o.mou, 7) : ''}${fx2}${G(k + 'nos', pth('M4 14 q22 34 -6 40', 'none', 7))}${eyes(k, Q, o.glasses)}
    ${G(k + 'br0', pth('M-84 -58 Q-54 -78 -22 -60', 'none', o.browW ?? 14, `style="stroke:${o.brow ?? INK}"`))}${G(k + 'br1', pth('M84 -58 Q54 -78 22 -60', 'none', o.browW ?? 14, `style="stroke:${o.brow ?? INK}"`))}
    <g ${o.mou || o.beard ? 'transform="translate(0 20)"' : ''}>${o.lip ? `<path id="${k}lp" d="${MOUTH.flat}" fill="none" stroke="${o.lip}" stroke-width="24" stroke-linejoin="round" stroke-linecap="round"/>` : ''}<path id="${k}mo" d="${MOUTH.flat}" fill="none" ${st(9)}/></g>${hat}${brim}${tiara}${fx3}${o.face ?? ''}`);
}
MOUTH.laugh = 'M-46 72 Q0 82 46 72 Q42 132 0 132 Q-42 132 -46 72Z'; MOUTH.sad = 'M-26 98 Q0 76 26 98'; MOUTH.yawn = 'M-22 96 a22 30 0 1 0 44 0 a22 30 0 1 0 -44 0';
const mouthOf = (k, m) => { if ($(`#${k}lp`)) att(`#${k}lp`, 'd', MOUTH[m]); att(`#${k}mo`, 'd', MOUTH[m]); att(`#${k}mo`, 'fill', ['smile', 'o', 'laugh', 'yawn', 'scream', 'wail'].includes(m) ? '#6B1E2E' : m === 'teeth' ? '#fff' : 'none'); };
MOUTH.scream = 'M-34 74 C-30 60 30 60 34 74 C42 130 24 146 0 146 C-24 146 -42 130 -34 74Z'; MOUTH.wail = 'M-50 126 Q0 60 50 126 Q0 144 -50 126Z'; MOUTH.wave = 'M-34 92 q9 -14 17 0 t17 0 t17 0 t17 0'; MOUTH.teeth = 'M-44 78 H44 Q46 108 34 112 H-34 Q-46 108 -44 78ZM-44 95 H44M-22 78 V112M0 78 V112M22 78 V112'; MOUTH.smirk = 'M-22 92 Q10 98 32 76'; MOUTH.grin = 'M-40 80 Q0 104 40 80'; MOUTH.kiss = 'M-8 82 q18 4 4 12 q16 6 -2 14';
// strong feelings (people drawn with fx: 1): shade 0…1 on the forehead, sweat, tears, tint [colour, 0…1], puff 0…1 (cheeks full of air)
const feel = (k, f, o = {}) => { att(`#${k}shd`, 'opacity', (o.shade ?? 0).toFixed(2)); att(`#${k}swt`, 'opacity', o.sweat ? 1 : 0); if (o.sweat) $$(`#${k}swt .sw`).forEach((e, i) => { const q = (f * 1.3 + i * .37) % 1; e.setAttribute('transform', `translate(0 ${(q * 74).toFixed(1)}) scale(${(q < .15 ? q / .15 : 1).toFixed(2)})`); e.setAttribute('opacity', q > .75 ? ((1 - q) / .25).toFixed(2) : 1); }); att(`#${k}trs`, 'opacity', o.tears ? 1 : 0); if (o.tears) att(`#${k}trs`, 'transform', `scale(${(1 + Math.sin(f * 22) * .05).toFixed(3)} 1)`); const [c, a] = o.tint ?? ['#fff', 0]; att(`#${k}tint path`, 'fill', c); att(`#${k}tint`, 'opacity', a.toFixed(2)); att(`#${k}puf`, 'opacity', o.puff ? 1 : 0); if (o.puff) { $$(`#${k}puf > *`).forEach(e => { e.style.fill = `color-mix(in srgb, ${c} ${(a * 100).toFixed(0)}%, ${e.getAttribute('fill')})`; }); att(`#${k}puf`, 'transform', `translate(0 ${(62 * (1 - o.puff)).toFixed(1)}) scale(${o.puff.toFixed(2)})`); } };
// arms: two limbs with hands. pose(k, 'wide') shows one of the poses the person was drawn with (o.poses)
const ARM = {
  down: ['M-206 300 L-240 470 L-226 630', 1], wide: ['M-206 300 L-330 400 L-420 270', 1], up: ['M-206 300 L-330 170 L-292 -70', 1], clap: ['M-206 300 L-210 500 L-52 440', 1], hold: ['M-206 300 L-232 500 L-120 560', 1], cheek: ['M-206 300 L-250 470 L-118 128', 1],
  tray: ['M-206 300 L-262 470 L-216 560', 1], pray: ['M-206 300 L-236 470 L-62 372', 1], fan: ['M-206 300 L-290 420 L-180 330', 'M206 300 L240 470 L226 630'], point: ['M-206 300 L-240 470 L-226 630', 'M206 300 L330 300 L450 250'], kel: ['M-206 300 L-280 380 L-120 150', 'M206 300 L330 170 L292 -70'], ears: ['M-206 300 L-330 220 L-176 40', 1], chest: ['M-206 300 L-240 470 L-226 630', 'M206 300 L270 470 L70 400'], horn: ['M-206 300 L-240 470 L-226 630', 'M206 300 L262 330 L176 190'], faint: ['M-206 300 L-250 470 L-240 610', 'M206 300 L310 160 L120 -70'],
  tell: ['M-206 300 L-320 440 L-400 380', 'M206 300 L330 330 L392 180'], wave: ['M-206 300 L-240 470 L-226 630', 'M206 300 L330 190 L350 -30'], call: ['M-206 300 L-240 470 L-120 540', 'M206 300 L300 380 L168 60'], shout: ['M-206 300 L-300 300 L-150 110', 'M206 300 L300 300 L150 110'], small: ['M-206 300 L-220 490 L-110 470', 1], stop: ['M-206 300 L-240 470 L-226 630', 'M206 300 L310 360 L380 260'],
};
const arm = (name, c, sk, cuff) => { const [a, b] = ARM[name], L = a, R = b === 1 ? flip(a) : b, end = d => d.split('L').pop().trim().split(' ').map(Number), prev = d => d.split('L').slice(-2)[0].replace('M', '').trim().split(' ').map(Number);
  return [L, R].map((d, i) => { const [x, y] = end(d), [px, py] = prev(d), l = Math.hypot(x - px, y - py), ux = (x - px) / l, uy = (y - py) / l, a2 = Math.atan2(uy, ux) * 180 / Math.PI, s = i ? 1 : -1; return `<g transform="translate(${x + ux * 40} ${y + uy * 40}) rotate(${a2.toFixed(0)})">${pth(`M-10 ${s * -20} q24 ${s * -40} 40 ${s * -26} q4 ${s * 14} -10 ${s * 24}`, sk, 8)}${rct(-40, -36, 88, 72, 34, sk, 8)}${pth('M30 -14 h16M30 8 h16', 'none', 5)}</g>${limb(d, c, 78)}${cuff ? pth(`M${x - uy * 42 - ux * 6} ${y + ux * 42 - uy * 6} L${x + uy * 42 - ux * 6} ${y - ux * 42 - uy * 6}`, 'none', 26) + pth(`M${x - uy * 38 - ux * 6} ${y + ux * 38 - uy * 6} L${x + uy * 38 - ux * 6} ${y - ux * 38 - uy * 6}`, 'none', 14, `style="stroke:${cuff}"`) : ''}`; }).join(''); };
const POSES = {}, pose = (k, n) => POSES[k].forEach(p => att(`#${k}ar_${p}`, 'visibility', p === n ? 'inherit' : 'hidden'));
// clothes on the chest: o.trim
const TRIM = {
  zip: c => pth('M0 226 V690', 'none', 9) + pth('M-34 238 V330M34 238 V330', 'none', 8, 'style="stroke:#fff"'), tie: () => pth('M-60 190 L0 262 L60 190 L84 230 L0 330 L-84 230Z', '#fff', 7) + pth('M-22 254 H22 L12 290 L32 470 L0 510 L-32 470 L-12 290Z', P.red, 7) + pth('M-84 230 L-30 700M84 230 L30 700', 'none', 7),
  bow: () => pth('M-60 190 L0 250 L60 190 L96 240 L0 560 L-96 240Z', '#fff', 7) + pth('M0 252 L-62 218 V290Z M0 252 L62 218 V290Z', P.red, 7) + cir(0, 254, 14, P.red, 6) + cir(0, 350, 8, INK, 0) + cir(0, 420, 8, INK, 0), stripes: () => `<path d="M-226 400 H226" stroke="${P.cream}" stroke-width="40"/><path d="M-222 470 H222" stroke="${P.cream}" stroke-width="16"/>`,
  fur: c => pth('M-150 180 C-210 190 -250 250 -262 330 q-30 20 -8 48 q-20 30 14 50 q0 34 40 30 C-150 400 -80 330 -20 300 L0 420 L20 300 C80 330 150 400 216 458 q40 4 40 -30 q34 -20 14 -50 q22 -28 -8 -48 C250 250 210 190 150 180 Q0 300 -150 180Z', c, 9) + [[-190, 260], [-220, 350], [-130, 280], [-160, 340], [190, 260], [220, 350], [130, 280], [160, 340], [-80, 260], [80, 260]].map(([x, y]) => pth(`M${x - 12} ${y} q12 12 24 0`, 'none', 6)).join(''),
  pearls: () => [...Array(9)].map((_, i) => cir(-72 + i * 18, 214 + 34 * Math.sin((i + .5) / 9 * Math.PI), 11, '#fff', 5)).join('') + cir(0, 290, 16, '#FFC83D', 6),
  suit: () => pth('M-60 190 L0 330 L60 190 L84 230 L0 420 L-84 230Z', '#fff', 7) + pth('M-84 230 L-40 520 L0 420 L40 520 L84 230 L112 240 L60 700 H-60 L-112 240Z', 'rgba(255,255,255,.14)', 6) + cir(0, 560, 9, INK, 0) + cir(0, 620, 9, INK, 0),
  gown: () => pth('M-130 330 Q0 420 130 330 L118 560 H-118Z', '#fff', 7) + pth('M-118 560 H118', 'none', 9) + [[-70, 420], [0, 450], [70, 420], [-40, 510], [40, 510]].map(([x, y]) => cir(x, y, 9, '#FFD9E0', 4)).join(''),
  flowers: c => [[-130, 320], [90, 300], [-40, 390], [140, 440], [-150, 480], [30, 520], [-70, 600], [120, 610]].map(([x, y]) => `<g transform="translate(${x} ${y})">${[0, 72, 144, 216, 288].map(r => `<circle cx="0" cy="-11" r="9" fill="${c}" transform="rotate(${r})"/>`).join('')}<circle r="6" fill="#FFC83D"/></g>`).join(''),
  buttons: () => pth('M0 236 V690', 'none', 7) + [300, 390, 480, 570].map(y => cir(24, y, 11, '#FFE9B0', 6)).join(''), scarf: c => pth('M-112 176 C-60 246 60 246 112 176 L124 236 C60 304 -60 304 -124 236Z', c, 8) + pth('M40 270 L96 262 L118 470 L52 480Z', c, 8) + pth('M54 440 L116 430', 'none', 6), apron: () => pth('M-120 330 H120 L150 760 H-150Z', '#F6F1E8', 8) + pth('M-120 330 L-90 210M120 330 L90 210', 'none', 14, 'style="stroke:#F6F1E8"') + rct(-70, 500, 140, 100, 18, '#E9DFCB', 7), plain: () => '',
};
// a whole standing person. o.at transform, o.c/o.c2 clothes, o.trim, o.trimC, o.poses (first = shown), o.legs colour, o.coat (a long skirt or coat), o.item = drawn over the hands
function who(k, o = {}) {
  const c = o.c ?? P.red, c2 = o.c2 ?? P.red2, sk = o.skin ?? P.skin, ps = POSES[k] = o.poses ?? ['down'], L = o.legs ?? '#2E2A55';
  const legsS = o.sit ? '' : o.coat ? pth('M-206 640 L-250 1010 Q0 1050 250 1010 L206 640Z', c) + [-70, 70].map(x => pth(`M${x - 34} 1020 h68 v60 h-68z`, L, 8) + pth(`M${x - 44} 1080 h92 q10 40 -20 40 h-72 q-20 -10 0 -40z`, '#2A2238', 8)).join('') + pth('M0 640 V1030', 'none', 6) : [-1, 1].map(s => pth(`M${s * 8} 650 H${s * 198} L${s * 170} 1070 H${s * 40}Z`, L) + pth(`M${s * 30} 1066 H${s * 176} Q${s * 214} 1112 ${s * 180} 1122 H${s * 30}Z`, o.shoe ?? '#F6F1E8', 8)).join('');
  return `<g id="${k}" transform="${o.at ?? ''}"><g id="${k}all">${o.behind ?? ''}${HAIRB[o.hair] ? G(k + 'hb', HAIRB[o.hair](o.hairC ?? P.hair)) : ''}${legsS}${G(k + 'body', pth('M-64 186 C-150 196 -226 226 -240 326 L-212 700 H212 L240 326 C226 226 150 196 64 186 Q0 244 -64 186Z', c) + pth('M-64 186 Q0 244 64 186 L74 204 Q0 272 -74 204Z', c2) + TRIM[o.trim ?? 'plain'](o.trimC ?? c2))}${head(k, o)}${ps.map((p, i) => `<g id="${k}ar_${p}" visibility="${i ? 'hidden' : 'inherit'}">${o.item?.[p]?.back ?? ''}${arm(p, c, sk, o.cuff)}${typeof o.item?.[p] === 'string' ? o.item[p] : o.item?.[p]?.front ?? ''}</g>`).join('')}${o.over ?? ''}</g></g>`;
}
// steps: bob while walking (f = film time)
const walk = (k, f, on = true, sp = 9, h = 16) => att(`#${k}all`, 'transform', on ? `translate(0 ${(-Math.abs(Math.sin(f * sp)) * h).toFixed(1)}) rotate(${(Math.sin(f * sp) * 2.4).toFixed(2)} 0 700)` : 'translate(0 0)');
const HANDSET = `<g transform="translate(150 24) rotate(8)">${rct(-34, -86, 68, 172, 20, '#24243A', 8)}${rct(-22, -66, 44, 118, 8, '#7FD0FF', 4)}</g>`, PHONE2 = `${rct(-62, 420, 124, 214, 22, '#24243A')}${rct(-46, 438, 40, 40, 12, '#3A3A58', 5)}`;
const CAST = {};   // filled by cast.js
const cast = (n, k, o = {}) => who(k, Object.assign({}, CAST[n], o));
// ---------- things ----------
// a cake: (0,0) = the middle of its foot. Every tier is a group: k + 0 (bottom), 1, 2 (top)
const tier = (id, w, h, y, c, d) => G(id, `${pth(`M${-w / 2} ${y - h + 34} V${y - 22} Q${-w / 2} ${y} ${-w / 2 + 26} ${y} H${w / 2 - 26} Q${w / 2} ${y} ${w / 2} ${y - 22} V${y - h + 34}Z`, c, 10)}${pth(`M${-w / 2 - 8} ${y - h + 40} Q${-w / 2 - 8} ${y - h} ${-w / 2 + 40} ${y - h} H${w / 2 - 40} Q${w / 2 + 8} ${y - h} ${w / 2 + 8} ${y - h + 40} ${Array.from({length: Math.round(w / 62)}, (_, i, n = Math.round(w / 62)) => { const s = (w + 16) / n, x = w / 2 + 8 - i * s; return `q${-s * .06} ${i % 2 ? 52 : 34} ${-s / 2} ${i % 2 ? 52 : 34} t${-s / 2} ${i % 2 ? -52 : -34}`; }).join(' ')}Z`, d, 9)}`);
const berry = (x, y, s = 1) => `<g transform="translate(${x} ${y}) scale(${s})">${pth('M-26 -30 Q0 -48 26 -30 Q30 6 0 22 Q-30 6 -26 -30Z', '#FF4D5E', 8)}${pth('M-24 -34 L-8 -28 L0 -46 L8 -28 L24 -34 L10 -18 H-10Z', '#3FBF7F', 5)}${[[-9, -8], [9, -10], [0, 4]].map(([a, b]) => elp(a, b, 2.6, 4, '#FFE9B0', 0)).join('')}</g>`;
const cake = k => `${pth('M-300 0 H300 L270 44 H-270Z', '#EFE6FA', 9)}${rct(-60, 44, 120, 46, 8, '#D9CFEF', 9)}${tier(k + '0', 500, 190, 0, '#FFD3DC', '#FFF8EC')}${tier(k + '1', 360, 160, -186, '#FFF0D8', '#FF9BB3')}${G(k + '2', `${tier('', 230, 140, -342, '#FFD3DC', '#FFF8EC')}${[-70, 0, 70].map(x => berry(x, -486)).join('')}`)}`;
const confetti = (id, n, cols = ['#FFC83D', '#FF6F91', '#FFC83D', '#7FD0FF', '#fff', '#7A5BFF']) => G(id, Array.from({length: n}, (_, i) => `<g class="cf">${i % 3 ? rct(-11, -17, 22, 34, 4, cols[i % cols.length], 4) : cir(0, 0, 13, cols[i % cols.length], 4)}</g>`).join(''));
const fall = (sel, f, t0, t1 = 1e9, W = 1300, H = 2100) => { const on = f >= t0 && f < t1; att(sel, 'visibility', on ? 'inherit' : 'hidden'); if (on) $$(sel + ' .cf').forEach((e, i) => { const sp = 520 + (i * 137) % 420, y = ((f - t0) * sp + (i * 263) % H) % H - 200, x = -110 + (i * 197) % W + Math.sin(f * 3 + i) * 34; e.setAttribute('transform', `translate(${x.toFixed(0)} ${y.toFixed(0)}) rotate(${((f * 260 + i * 53) % 360).toFixed(0)}) scale(1 ${(.35 + .65 * Math.abs(Math.cos(f * 6 + i))).toFixed(2)})`); }); };
const burst = (cx, cy, a, b, n = 18, cls = 'sray') => `${rct(-900, -900, 2900, 3800, 0, a, 0)}${Array.from({length: n}, (_, i) => `<path d="M${cx} ${cy} L${(cx + 2400 * Math.cos(i * 2 * Math.PI / n)).toFixed(0)} ${(cy + 2400 * Math.sin(i * 2 * Math.PI / n)).toFixed(0)} L${(cx + 2400 * Math.cos((i + .5) * 2 * Math.PI / n)).toFixed(0)} ${(cy + 2400 * Math.sin((i + .5) * 2 * Math.PI / n)).toFixed(0)}Z" fill="${b}" class="${cls}"/>`).join('')}`;
const spinRays = (sel, f, cx, cy, v = 14) => $$(sel + ' .sray').forEach(e => e.setAttribute('transform', `rotate(${(f * v).toFixed(1)} ${cx} ${cy})`));
const steam = (id, xs) => G(id, xs.map(([x, y, s = 1]) => `<g class="stm" data-x="${x}" data-y="${y}" data-s="${s}">${pth('M0 0 C-30 -30 30 -56 0 -90 C-26 -118 22 -138 4 -166', 'none', 22, 'style="stroke:#fff"')}</g>`).join(''));
const puff = (sel, f, op = .8) => $$(sel + ' .stm').forEach((e, i) => { const q = (f * .55 + i * .37) % 1, d = e.dataset; e.setAttribute('transform', `translate(${+d.x + Math.sin(f * 2.4 + i * 2) * 10} ${+d.y - q * 90}) scale(${d.s * (.7 + q * .6)})`); e.setAttribute('opacity', (Math.min(1, q * 4) * Math.min(1, (1 - q) * 2.2) * op).toFixed(2)); });
// words drawn into the picture with an ink edge
const inkT = (s, x, y, z, f = '#fff', w = 22, o = '') => tx(s, x, y, z, f, `stroke="${INK}" stroke-width="${w}" paint-order="stroke" stroke-linejoin="round" ${o}`);
// words in one row, right to left, each measured (call inside build(): the fonts are loaded): ids of <text>, the middle, the gap, and the bar behind them
function row(ids, cx, gap, bar, pad = 26) {
  const W = ids.map(i => $('#' + i).getComputedTextLength()), T = W.reduce((a, b) => a + b, 0) + gap * (ids.length - 1); let x = cx + T / 2;
  ids.forEach((i, k) => { att('#' + i, 'x', (x - W[k] / 2).toFixed(1)); x -= W[k] + gap; });
  if (bar) { att(bar, 'x', cx - T / 2 - pad); att(bar, 'width', T + pad * 2); }
  if (T + pad * 2 > 1000) console.log('too wide: ' + ids[0]);
}
