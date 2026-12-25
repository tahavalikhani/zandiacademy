// A cover made from the reel's own picture : opens the reel page at one moment, hides what is not needed, puts text on top.
//   node cover_from_reel.js <reel folder>      reads cover-spec.json {t, hide: [selectors], css, html}  -> cover.png + cover-grid.png (the 3:4 part)
const { chromium } = require('playwright');
const path = require('path'), fs = require('fs');
(async () => {
  const D = path.resolve(process.argv[2]), s = JSON.parse(fs.readFileSync(path.join(D, 'cover-spec.json')));
  const b = await chromium.launch(), p = await b.newPage({ viewport: { width: 1080, height: 1920 } });
  p.on('pageerror', e => console.error('PAGE ERROR', e.message));
  await p.goto('file://' + path.join(D, 'reel.html')); await p.waitForFunction(() => window.READY === true);
  await p.evaluate(({ t, hide, css, html }) => {
    window.__seek(t);
    document.head.insertAdjacentHTML('beforeend', `<style>${(hide || []).join(',')}{visibility:hidden!important}
      #cov{position:absolute;inset:0;z-index:50}#cov .t{position:absolute;left:0;right:0;text-align:center;font-weight:900;color:#fff;white-space:nowrap;word-spacing:.06em;line-height:1.25}
      #cov .pill{position:absolute;left:165px;top:1530px;width:750px;height:112px;border-radius:56px;background:#1D2E5C;color:#fff;border:9px solid #fff;box-sizing:border-box;font-size:56px;font-weight:900;display:flex;align-items:center;justify-content:center;white-space:nowrap;word-spacing:.08em}${css || ''}</style>`);
    document.querySelector('#stage').insertAdjacentHTML('beforeend', `<div id="cov">${html}</div>`);
  }, s);
  await p.waitForTimeout(400);
  await p.screenshot({ path: path.join(D, 'cover.png') }); await p.screenshot({ path: path.join(D, 'cover-grid.png'), clip: { x: 0, y: 240, width: 1080, height: 1440 } });
  await b.close();
})();
