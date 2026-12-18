// Exports each .slide in index.html as a 1080x1350 JPG: node export.cjs
const path = require('path');
const { chromium } = require('playwright');
(async () => {
  const dir = __dirname;
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1080, height: 1350 }, deviceScaleFactor: 1 });
  await p.goto('file://' + path.join(dir, 'index.html'));
  await p.evaluate(() => document.fonts.ready);
  const slides = await p.$$('.slide');
  for (let i = 0; i < slides.length; i++) {
    const out = path.join(dir, `C02_Dubai_slide${String(i + 1).padStart(2, '0')}.jpg`);
    await slides[i].screenshot({ path: out, type: 'jpeg', quality: 92 });
    console.log(out);
  }
  await b.close();
})();
