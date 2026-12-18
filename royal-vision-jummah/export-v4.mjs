// Exports the post as PNG: 2160x2700 (HD) and 1080x1350.
import { createRequire } from 'node:module';
import { pathToFileURL, fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
const { chromium } = createRequire(import.meta.url)('playwright');
const root = dirname(fileURLToPath(import.meta.url));
const browser = await chromium.launch();
for (const [scale, name] of [[2, 'v4/Jummah-Mubarak-RoyalVision-v4-HD.png'], [1, 'v4/Jummah-Mubarak-RoyalVision-v4-1080x1350.png']]) {
  const page = await browser.newPage({ viewport: { width: 1080, height: 1350 }, deviceScaleFactor: scale });
  await page.goto(pathToFileURL(join(root, 'v4', 'index.html')).href);
  await page.evaluate(() => document.fonts.ready);
  await page.locator('#post').screenshot({ path: join(root, name) });
  console.log('wrote', name);
}
await browser.close();
