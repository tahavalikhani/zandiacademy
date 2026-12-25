// Renders a reel page frame by frame (needs Playwright + Chromium, and ffmpeg).
//   node render.js <reel.html> stills <outdir> t1 t2 ...   -> PNG stills + text-width check + cues.json
//   node render.js <reel.html> video <out.mp4> [workers]    -> silent 1080x1920 30 fps H.264
// cues.json (the sound-effect cue list) is written next to the reel page.
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

let HTML, DIR;
const FPS = 30;

async function openPage(browser) {
  const page = await browser.newPage({ viewport: { width: 1080, height: 1920 }, deviceScaleFactor: 1 });
  page.on('pageerror', e => console.error('PAGE ERROR', e.message));
  page.on('console', m => { if (m.type() === 'error') console.error('CONSOLE', m.text()); });
  await page.goto(HTML);
  await page.waitForFunction(() => window.READY === true, null, { timeout: 30000 });
  return page;
}

async function renderRange(out, f0, f1) {
  const browser = await chromium.launch();
  const page = await openPage(browser);
  // Lossless PNG frames -> H.264 High, BT.709, 1080x1920, 30 fps CFR: the upload format Instagram handles best.
  const ff = spawn('ffmpeg', ['-v', 'error', '-y', '-f', 'image2pipe', '-framerate', String(FPS), '-c:v', 'png', '-i', '-',
    '-vf', 'scale=out_color_matrix=bt709:out_range=tv,format=yuv420p',
    '-c:v', 'libx264', '-preset', 'slow', '-crf', '15', '-maxrate', '25M', '-bufsize', '50M', '-profile:v', 'high', '-level:v', '4.2',
    '-g', '60', '-bf', '2', '-colorspace', 'bt709', '-color_primaries', 'bt709', '-color_trc', 'bt709', '-color_range', 'tv',
    '-r', String(FPS), out], { stdio: ['pipe', 'inherit', 'inherit'] });
  for (let f = f0; f < f1; f++) {
    await page.evaluate(t => window.__seek(t), f / FPS);
    const buf = await page.screenshot({ type: 'png' });
    if (!ff.stdin.write(buf)) await new Promise(r => ff.stdin.once('drain', r));
  }
  ff.stdin.end();
  await new Promise(r => ff.on('close', r));
  await browser.close();
}

(async () => {
  const [page_, mode, out, ...rest] = process.argv.slice(2);
  HTML = 'file://' + path.resolve(page_); DIR = path.dirname(path.resolve(page_));
  if (mode === 'stills') {
    fs.mkdirSync(out, { recursive: true });
    const browser = await chromium.launch();
    const page = await openPage(browser);
    fs.writeFileSync(path.join(DIR, 'cues.json'), JSON.stringify(await page.evaluate(() => window.CUES), null, 0));
    // layout check: any text line wider than the safe width?
    const wide = await page.evaluate(() => {
      const res = [];
      document.querySelectorAll('.scene').forEach(s => s.style.visibility = 'visible');
      document.querySelectorAll('.line').forEach(l => { const w = l.scrollWidth; if (w > 980) res.push((l.id || l.className) + ' ' + w); });
      document.querySelectorAll('.scene').forEach(s => s.style.visibility = '');
      return res;
    });
    console.log('too wide:', wide.length ? wide.join(' | ') : 'none');
    for (const t of rest.map(Number)) {
      await page.evaluate(t => window.__seek(t), t);
      await page.screenshot({ path: path.join(out, `t${t.toFixed(2).padStart(5, '0')}.png`) });
    }
    await browser.close();
    return;
  }
  // video
  const workers = Number(rest[0] || 3);
  const browser = await chromium.launch();
  const page = await openPage(browser);
  const dur = await page.evaluate(() => window.DURATION);
  fs.writeFileSync(path.join(DIR, 'cues.json'), JSON.stringify(await page.evaluate(() => window.CUES)));
  await browser.close();
  const n = Math.round(dur * FPS);
  const size = Math.ceil(n / workers);
  const parts = [];
  const t0 = Date.now();
  await Promise.all(Array.from({ length: workers }, (_, i) => {
    const f0 = i * size, f1 = Math.min(n, (i + 1) * size);
    const p = out.replace(/\.mp4$/, `.part${i}.mp4`);
    parts.push(p);
    return renderRange(p, f0, f1);
  }));
  const list = out.replace(/\.mp4$/, '.txt');
  fs.writeFileSync(list, parts.map(p => `file '${path.resolve(p)}'`).join('\n'));
  execFileSync('ffmpeg', ['-v', 'error', '-y', '-f', 'concat', '-safe', '0', '-i', list, '-c', 'copy', out]);
  parts.forEach(p => fs.unlinkSync(p)); fs.unlinkSync(list);
  console.log(`video ${out}: ${n} frames in ${((Date.now() - t0) / 1000).toFixed(0)} s`);
})();
