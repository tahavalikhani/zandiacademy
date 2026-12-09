// Frames for one moving story: node movie.js STEM SECONDS OUT_DIR  (60 fps, JPEG)
const { chromium } = require('playwright');
const fs = require('fs');
(async () => {
  const [stem, secs, out] = process.argv.slice(2);
  fs.mkdirSync(out, { recursive: true });
  const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1080, height: 1920 }, deviceScaleFactor: 1 });
  await p.goto('file://' + process.cwd() + '/out/' + stem + '.html'); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(200);
  const n = Math.round(+secs * 60);
  for (let f = 0; f < n; f++) {
    await p.evaluate(t => window.seek(t), f / 60);
    await p.screenshot({ path: `${out}/f_${String(f).padStart(5, '0')}.jpg`, type: 'jpeg', quality: 93 });
  }
  await b.close(); console.log(stem, n, 'frames');
})().catch(e => { console.error(e); process.exit(1); });
