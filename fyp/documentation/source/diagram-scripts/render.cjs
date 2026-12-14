// node render.cjs in.svg|in.html out.png [selector]
const { chromium } = require('playwright'); const path = require('path');
(async () => { const [, , inp, out, sel] = process.argv; const b = await chromium.launch(); const p = await b.newPage({ deviceScaleFactor: 2, viewport: { width: 1600, height: 1200 } });
  await p.goto('file://' + path.resolve(inp)); await p.waitForTimeout(400);
  await p.locator(sel || 'svg').first().screenshot({ path: out }); await b.close(); })();
