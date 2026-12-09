const { chromium } = require('playwright');
const idx = require(require('path').join(process.cwd(), 'out/index.json'));
(async () => {
  const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1080, height: 1920 } });
  const only = process.argv.slice(2);
  for (const stems of Object.values(idx.order)) for (const s of stems) {
    if (only.length && !only.includes(s)) continue;
    await p.goto('file://' + process.cwd() + '/out/' + s + '.html'); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(120); await p.evaluate(() => window.seek && window.seek(20));
    await p.evaluate(() => { const q = document.querySelector('.qt'), w = document.querySelector('.qwrap'); if (!q) return; let f = 52; q.style.setProperty('--fs', f + 'px'); while (f > 34 && w.scrollHeight > w.clientHeight) { f -= 1; q.style.setProperty('--fs', f + 'px'); } });
    await p.screenshot({ path: 'out/' + s + '.png' });
  }
  await b.close();
})();
