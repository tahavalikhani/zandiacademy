// captions_check.js: every spoken word must be on screen (a caption, or a title that says so). Lists the words of a drawn film that are in no caption.
//   node tools/captions_check.js reels/38-beetroot
const {chromium} = require('playwright'), path = require('path');
(async () => { const b = await chromium.launch(), p = await b.newPage({viewport: {width: 1080, height: 1920}}); await p.goto('file://' + path.resolve(process.argv[2], 'reel.html')); await p.waitForFunction(() => window.READY || document.querySelector('#caps'), null, {timeout: 30000}); await p.waitForTimeout(1500);
  const r = await p.evaluate(() => { const on = new Set(CAPS.flatMap(c => c.ids)); return WL.map((l, i) => [l, i]).filter(([, i]) => !on.has(i)).reduce((o, [l, i]) => ((o[l] = o[l] || []).push(WW[i]), o), {}); });
  console.log(process.argv[2]); for (const l in r) console.log('  line', l, '->', r[l].join(' ')); await b.close(); })();
