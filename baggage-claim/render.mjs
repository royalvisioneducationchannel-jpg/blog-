// Usage: node render.mjs <outDir> [frame,frame,...]   (no list = all frames)
//        SCALE=2 node render.mjs <out.mp4>              (4K, frames piped straight into ffmpeg)
import { createRequire } from 'node:module';
const { chromium } = createRequire(import.meta.url)('playwright');
import { createServer } from 'node:http';
import { readFile, mkdir, writeFile } from 'node:fs/promises';
import { extname, join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { spawn } from 'node:child_process';

const root = dirname(fileURLToPath(import.meta.url));
const types = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript', '.woff2': 'font/woff2' };
const server = createServer(async (req, res) => {
  try {
    const p = join(root, decodeURIComponent(req.url.split('?')[0]));
    const body = await readFile(p.endsWith('/') ? join(p, 'index.html') : p);
    res.writeHead(200, { 'content-type': types[extname(p)] || 'application/octet-stream' }); res.end(body);
  } catch { res.writeHead(404); res.end(); }
}).listen(0);
const port = server.address().port;

const out = process.argv[2] || 'frames';
const toVideo = out.endsWith('.mp4');
if (!toVideo) await mkdir(out, { recursive: true });
const browser = await chromium.launch({ args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });
page.on('console', (m) => console.log('[page]', m.text()));
page.on('pageerror', (e) => console.log('[pageerror]', e.message));
const SCALE = Number(process.env.SCALE) || 1;
await page.goto(`http://localhost:${port}/index.html?scale=${SCALE}`);
await page.waitForFunction(() => window.ready || window.initError, null, { timeout: 180000 });
const err = await page.evaluate(() => window.initError);
if (err) { console.error(err); process.exit(1); }
const total = await page.evaluate(() => window.TOTAL_FRAMES);
const list = process.argv[3] ? process.argv[3].split(',').map(Number) : [...Array(total).keys()];
const t0 = Date.now();
const ff = toVideo ? spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', '24', '-c:v', 'png', '-i', '-',
  '-c:v', 'libx264', '-preset', 'slow', '-crf', '12', '-tune', 'grain', '-pix_fmt', 'yuv420p', '-profile:v', 'high', '-level', '5.1',
  '-movflags', '+faststart', out], { stdio: ['pipe', 'inherit', 'inherit'] }) : null;
for (const i of list) {
  const url = await page.evaluate((n) => window.renderFrame(n), i);
  const png = Buffer.from(url.split(',')[1], 'base64');
  if (ff) { if (!ff.stdin.write(png)) await new Promise((r) => ff.stdin.once('drain', r)); }
  else await writeFile(join(out, `f${String(i).padStart(4, '0')}.png`), png);
  if (i % 24 === 0 || list.length < 20) console.log(`frame ${i} (${((Date.now() - t0) / 1000).toFixed(1)}s)`);
}
if (ff) { ff.stdin.end(); await new Promise((r) => ff.on('close', r)); }
await browser.close(); server.close();
