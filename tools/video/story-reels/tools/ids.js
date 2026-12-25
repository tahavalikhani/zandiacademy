// Every id used twice in a reel's page, and any page error: node ids.js <reel folder>
const { chromium } = require('playwright'), path = require('path');
(async () => { const b = await chromium.launch(), p = await b.newPage(); p.on('pageerror', e => console.log('PAGE ERROR', e.message));
  await p.goto('file://' + path.join(path.resolve(process.argv[2]), 'reel.html')); await p.waitForFunction(() => window.READY === true);
  console.log('used twice:', await p.evaluate(() => { const n = {}; document.querySelectorAll('[id]').forEach(e => n[e.id] = (n[e.id] || 0) + 1); return Object.entries(n).filter(x => x[1] > 1).map(x => x.join(':')).join(' ') || 'none'; })); await b.close(); })();
