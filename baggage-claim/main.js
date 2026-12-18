// BAGGAGE CLAIM — main title. Deterministic: renderFrame(i) draws frame i.
import * as THREE from 'three';
import { TessellateModifier } from 'three/addons/modifiers/TessellateModifier.js';

// ?scale=2 renders true 4K (3840x2160); every pixel-based value below follows the scale.
const S = Number(new URLSearchParams(location.search).get('scale')) || 1;
const W = 1920 * S, H = 1080 * S, FPS = 24, DUR = 13;
const TS = S; // tag texture supersampling
const CREAM = '#F2EDE4', RED = '#B3261E';

// ---------- utils ----------
function rng(seed) {
  return () => {
    seed = (seed + 0x6D2B79F5) | 0;
    let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}
const clamp01 = (x) => Math.min(1, Math.max(0, x));
const smooth = (a, b, x) => { const t = clamp01((x - a) / (b - a)); return t * t * (3 - 2 * t); };
const easeInOutSine = (x) => -(Math.cos(Math.PI * clamp01(x)) - 1) / 2;
const easeInOutCubic = (x) => { x = clamp01(x); return x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2; };
const easeOutCubic = (x) => 1 - Math.pow(1 - clamp01(x), 3);
function mkCanvas(w, h) { const c = document.createElement('canvas'); c.width = w; c.height = h; return c; }
function noisePixels(ctx, w, h, amp, r, mono = true) {
  // Noise is drawn from r at w x h (same sequence at every scale), then mapped onto the real canvas size.
  const n = new Float32Array(w * h * 3);
  for (let i = 0; i < w * h; i++) {
    const v = (r() - 0.5) * amp;
    if (mono) { n[i * 3] = n[i * 3 + 1] = n[i * 3 + 2] = v; }
    else { n[i * 3] = v; n[i * 3 + 1] = (r() - 0.5) * amp; n[i * 3 + 2] = (r() - 0.5) * amp; }
  }
  const CW = ctx.canvas.width, CH = ctx.canvas.height, k = CW / w;
  const img = ctx.getImageData(0, 0, CW, CH), d = img.data;
  for (let y = 0; y < CH; y++) {
    const sy = Math.min(h - 1, Math.floor(y / k));
    for (let x = 0; x < CW; x++) {
      const si = (sy * w + Math.min(w - 1, Math.floor(x / k))) * 3, di = (y * CW + x) * 4;
      d[di] += n[si]; d[di + 1] += n[si + 1]; d[di + 2] += n[si + 2];
    }
  }
  ctx.putImageData(img, 0, 0);
}
function mkTagCanvas() { const cv = mkCanvas(TW * TS, TH * TS); const ctx = cv.getContext('2d'); ctx.scale(TS, TS); return [cv, ctx]; }

// ---------- fonts ----------
async function loadFonts() {
  const base = './node_modules/@fontsource/';
  const faces = [
    new FontFace('BC', `url(${base}barlow-condensed/files/barlow-condensed-latin-800-normal.woff2)`, { weight: '800' }),
    new FontFace('BC', `url(${base}barlow-condensed/files/barlow-condensed-latin-300-normal.woff2)`, { weight: '300' }),
    new FontFace('Mono', `url(${base}ibm-plex-mono/files/ibm-plex-mono-latin-400-normal.woff2)`, { weight: '400' }),
    new FontFace('Mono', `url(${base}ibm-plex-mono/files/ibm-plex-mono-latin-500-normal.woff2)`, { weight: '500' }),
  ];
  for (const f of faces) { await f.load(); document.fonts.add(f); }
}

// ---------- tag geometry constants (units) ----------
// Tag is 3.6 x 1.6 units; local origin is the eyelet centre.
const TW = 2304, TH = 1024, PPU = 640;
const TAG_W = TW / PPU, TAG_H = TH / PPU;           // 3.6 x 1.6
const HOLE_PX = { x: 0.38 * PPU, y: TH / 2 };
const HOLE_R = 0.15, CHAMFER = 150, ROUND = 26;
const BEND_K = -0.022;                               // gentle curl away from camera
const pxToLocal = (px, py) => [px / PPU - 0.38, TAG_H / 2 - py / PPU];

function outlinePx() { // clockwise in canvas space
  return [
    ['m', CHAMFER, 0], ['l', TW - ROUND, 0], ['q', TW, 0, TW, ROUND], ['l', TW, TH - ROUND],
    ['q', TW, TH, TW - ROUND, TH], ['l', CHAMFER, TH], ['l', 0, TH - CHAMFER], ['l', 0, CHAMFER], ['z'],
  ];
}
function traceCanvas(ctx) {
  ctx.beginPath();
  for (const s of outlinePx()) {
    if (s[0] === 'm') ctx.moveTo(s[1], s[2]);
    else if (s[0] === 'l') ctx.lineTo(s[1], s[2]);
    else if (s[0] === 'q') ctx.quadraticCurveTo(s[1], s[2], s[3], s[4]);
    else ctx.closePath();
  }
}
function tagShape() {
  const sh = new THREE.Shape();
  for (const s of outlinePx()) {
    if (s[0] === 'm') sh.moveTo(...pxToLocal(s[1], s[2]));
    else if (s[0] === 'l') sh.lineTo(...pxToLocal(s[1], s[2]));
    else if (s[0] === 'q') sh.quadraticCurveTo(...pxToLocal(s[1], s[2]), ...pxToLocal(s[3], s[4]));
  }
  const hole = new THREE.Path(); hole.absarc(0, 0, HOLE_R, 0, Math.PI * 2, true);
  sh.holes.push(hole);
  return sh;
}

// ---------- tag textures ----------
function makeScuffs(r) {
  const strokes = [];
  const clusters = [[1900, 260], [700, 820], [1300, 120], [2150, 760], [980, 470], [1650, 880], [420, 200], [1550, 520], [380, 880]];
  for (const [cx, cy] of clusters) {
    const ang = r() * Math.PI, n = 25 + (r() * 55) | 0, spread = 60 + r() * 160;
    for (let i = 0; i < n; i++) {
      const a = ang + (r() - 0.5) * 0.7, len = 8 + r() * 110;
      const x = cx + (r() - 0.5) * spread * 2, y = cy + (r() - 0.5) * spread;
      strokes.push({ x1: x, y1: y, x2: x + Math.cos(a) * len, y2: y + Math.sin(a) * len, cx: x + Math.cos(a) * len / 2 + (r() - 0.5) * 8, cy: y + Math.sin(a) * len / 2 + (r() - 0.5) * 8, w: 0.6 + r() * 1.8, a: 0.04 + r() * 0.14 });
    }
  }
  for (let i = 0; i < 16; i++) { // long scratches
    const x = r() * TW, y = r() * TH, a = r() * Math.PI * 2, len = 250 + r() * 900;
    strokes.push({ x1: x, y1: y, x2: x + Math.cos(a) * len, y2: y + Math.sin(a) * len, cx: x + Math.cos(a) * len / 2 + (r() - 0.5) * 60, cy: y + Math.sin(a) * len / 2 + (r() - 0.5) * 60, w: 0.7 + r() * 1.2, a: 0.04 + r() * 0.08 });
  }
  return strokes;
}
function drawStrokes(ctx, strokes, style, alphaMul = 1, widthMul = 1) {
  for (const s of strokes) {
    ctx.strokeStyle = style; ctx.globalAlpha = Math.min(1, s.a * alphaMul); ctx.lineWidth = s.w * widthMul;
    ctx.beginPath(); ctx.moveTo(s.x1, s.y1); ctx.quadraticCurveTo(s.cx, s.cy, s.x2, s.y2); ctx.stroke();
  }
  ctx.globalAlpha = 1;
}
function creasePath(r, x0, y0, x1, y1) {
  const pts = [], n = 40;
  for (let i = 0; i <= n; i++) {
    const t = i / n; pts.push([x0 + (x1 - x0) * t + (r() - 0.5) * 3, y0 + (y1 - y0) * t + (r() - 0.5) * 3]);
  }
  return pts;
}
function strokePts(ctx, pts) { ctx.beginPath(); ctx.moveTo(...pts[0]); for (const p of pts) ctx.lineTo(...p); ctx.stroke(); }
function barcode(r, n) { const bars = []; for (let i = 0; i < n; i++) bars.push([1 + ((r() * 4) | 0), 1 + ((r() * 3) | 0)]); return bars; }

function makeTagTextures(renderer) {
  const r = rng(427113);
  const scuffs = makeScuffs(r);
  const crease1 = creasePath(r, 1470, -20, 1700, TH + 20);
  const crease2 = creasePath(r, 600, TH + 10, 820, 830);

  // ----- colour -----
  const [cC, c] = mkTagCanvas();
  c.fillStyle = '#181614'; c.fillRect(0, 0, TW, TH);
  for (let i = 0; i < 320; i++) { // mottling
    const x = r() * TW, y = r() * TH, rad = 40 + r() * 280, light = r() < 0.5;
    const g = c.createRadialGradient(x, y, 0, x, y, rad);
    g.addColorStop(0, light ? `rgba(255,236,214,${0.012 + r() * 0.022})` : `rgba(0,0,0,${0.04 + r() * 0.08})`);
    g.addColorStop(1, 'rgba(0,0,0,0)');
    c.fillStyle = g; c.fillRect(x - rad, y - rad, rad * 2, rad * 2);
  }
  noisePixels(c, TW, TH, 9, r);
  // edge wear
  c.save(); traceCanvas(c); c.clip();
  c.strokeStyle = 'rgba(205,195,180,0.10)'; c.lineWidth = 22; traceCanvas(c); c.stroke();
  for (let i = 0; i < 900; i++) {
    const side = (r() * 4) | 0, t = r(), d = r() * 10, len = 4 + r() * 40;
    let x, y, horiz;
    if (side === 0) { x = CHAMFER + t * (TW - CHAMFER); y = d; horiz = true; }
    else if (side === 1) { x = CHAMFER + t * (TW - CHAMFER); y = TH - d; horiz = true; }
    else if (side === 2) { x = TW - d; y = t * TH; horiz = false; }
    else { x = d; y = CHAMFER + t * (TH - 2 * CHAMFER); horiz = false; }
    c.strokeStyle = `rgba(215,205,190,${0.05 + r() * 0.22})`; c.lineWidth = 1 + r() * 3;
    c.beginPath(); c.moveTo(x, y); c.lineTo(x + (horiz ? len : (r() - 0.5) * 4), y + (horiz ? (r() - 0.5) * 4 : len)); c.stroke();
  }
  c.restore();
  // dirt near edges
  for (let i = 0; i < 40; i++) {
    const x = r() < 0.5 ? r() * 300 + (r() < 0.5 ? 0 : TW - 300) : r() * TW, y = r() < 0.5 ? r() * 120 : TH - r() * 120, rad = 30 + r() * 120;
    const g = c.createRadialGradient(x, y, 0, x, y, rad);
    g.addColorStop(0, `rgba(0,0,0,${0.15 + r() * 0.2})`); g.addColorStop(1, 'rgba(0,0,0,0)');
    c.fillStyle = g; c.fillRect(x - rad, y - rad, rad * 2, rad * 2);
  }

  // ----- print layer -----
  const [pC, p] = mkTagCanvas();
  p.fillStyle = CREAM; p.strokeStyle = CREAM;
  const L = 560, R = 2200;
  // top routing row
  p.font = '500 34px Mono'; p.letterSpacing = '4px'; p.globalAlpha = 0.78;
  p.fillText('RV 0427  ·  SEQ 113  ·  BAG 01/01', L, 172);
  p.textAlign = 'right'; p.fillText('No. 0 427 113 908', R, 172); p.textAlign = 'left';
  p.globalAlpha = 0.35; p.fillRect(L, 212, R - L, 3);
  // title
  p.globalAlpha = 1; p.letterSpacing = '0px';
  let size = 300; p.font = `800 ${size}px BC`;
  const track = 0.02;
  p.letterSpacing = `${size * track}px`;
  let wTitle = p.measureText('BAGGAGE CLAIM').width - size * track;
  size = Math.floor(size * (R - L) / wTitle);
  p.font = `800 ${size}px BC`; p.letterSpacing = `${size * track}px`;
  const asc = p.measureText('B').actualBoundingBoxAscent;
  const base = 278 + asc;
  p.fillText('BAGGAGE CLAIM', L - size * 0.012, base);
  // red rule + destination
  p.letterSpacing = '0px';
  p.fillStyle = RED; p.fillRect(L, base + 62, 150, 7); p.fillStyle = CREAM;
  p.font = '500 50px Mono'; p.letterSpacing = '9px';
  p.fillText('DESTINATION: UNKNOWN', L, base + 150);
  // barcode
  const bars = barcode(r, 46); let bx = 1795; const by = base + 52, bh = 128;
  for (const [bw, gap] of bars) { const ww = bw * 3.2; if (bx + ww > R) break; p.fillRect(bx, by, ww, bh); bx += ww + gap * 3.2; }
  p.font = '400 28px Mono'; p.letterSpacing = '6px'; p.textAlign = 'right';
  p.fillText('0427 113 908 2', R, by + bh + 40); p.textAlign = 'left';
  // bottom row
  p.globalAlpha = 0.35; p.fillRect(L, 862, R - L, 3);
  p.globalAlpha = 0.6; p.font = '400 27px Mono'; p.letterSpacing = '5px';
  p.fillText('RETAIN STUB FOR CLAIM  ·  CAROUSEL —  ·  NOT TRANSFERABLE', L, 925);
  // stub
  p.globalAlpha = 0.85; p.textAlign = 'center'; p.letterSpacing = '3px';
  p.font = '500 54px Mono'; p.fillText('RV', HOLE_PX.x, 205);
  p.font = '400 30px Mono'; p.fillText('0427', HOLE_PX.x, 255);
  p.font = '400 26px Mono'; p.globalAlpha = 0.6; p.fillText('SEQ', HOLE_PX.x, 800);
  p.font = '500 54px Mono'; p.globalAlpha = 0.85; p.fillText('113', HOLE_PX.x, 862);
  p.textAlign = 'left'; p.globalAlpha = 1;
  // abrade the print
  p.globalCompositeOperation = 'destination-out';
  for (let i = 0; i < 14000; i++) {
    p.globalAlpha = 0.25 + r() * 0.75; p.beginPath();
    p.ellipse(r() * TW, r() * TH, 0.4 + r() * 2.4, 0.4 + r() * 1.6, r() * 3, 0, Math.PI * 2); p.fill();
  }
  for (let i = 0; i < 40; i++) {
    const x = r() * TW, y = r() * TH, rad = 80 + r() * 260;
    const g = p.createRadialGradient(x, y, 0, x, y, rad);
    g.addColorStop(0, `rgba(0,0,0,${0.08 + r() * 0.14})`); g.addColorStop(1, 'rgba(0,0,0,0)');
    p.globalAlpha = 1; p.fillStyle = g; p.fillRect(x - rad, y - rad, rad * 2, rad * 2);
  }
  drawStrokes(p, scuffs, '#000', 4.5, 2.2);
  p.lineWidth = 7; p.globalAlpha = 0.55; strokePts(p, crease1); strokePts(p, crease2);
  p.globalCompositeOperation = 'source-over'; p.globalAlpha = 1;
  c.globalAlpha = 0.94; c.drawImage(pC, 0, 0, TW, TH); c.globalAlpha = 1;

  // perforation + scuffs + crease on colour
  for (let y = 40; y < TH - 30; y += 24) { c.fillStyle = 'rgba(0,0,0,0.75)'; c.beginPath(); c.arc(474, y, 4.5, 0, Math.PI * 2); c.fill(); }
  drawStrokes(c, scuffs, 'rgb(220,210,195)');
  c.strokeStyle = 'rgba(225,215,200,0.07)'; c.lineWidth = 16; strokePts(c, crease1);
  c.strokeStyle = 'rgba(230,220,205,0.20)'; c.lineWidth = 2; strokePts(c, crease1);
  c.strokeStyle = 'rgba(225,215,200,0.06)'; c.lineWidth = 12; strokePts(c, crease2);
  c.strokeStyle = 'rgba(230,220,205,0.16)'; c.lineWidth = 1.5; strokePts(c, crease2);

  // ----- bump -----
  const [bC, b] = mkTagCanvas();
  b.fillStyle = 'rgb(128,128,128)'; b.fillRect(0, 0, TW, TH);
  noisePixels(b, TW, TH, 14, r);
  drawStrokes(b, scuffs, 'rgb(60,60,60)', 3, 1);
  b.strokeStyle = 'rgba(255,255,255,0.22)'; b.lineWidth = 26; strokePts(b, crease1);
  b.strokeStyle = 'rgba(255,255,255,0.35)'; b.lineWidth = 8; strokePts(b, crease1);
  b.strokeStyle = 'rgba(255,255,255,0.20)'; b.lineWidth = 18; strokePts(b, crease2);
  for (let y = 40; y < TH - 30; y += 24) { b.fillStyle = 'rgb(20,20,20)'; b.beginPath(); b.arc(474, y, 4.5, 0, Math.PI * 2); b.fill(); }

  // ----- roughness (G channel used) -----
  const [rC, q] = mkTagCanvas();
  q.fillStyle = 'rgb(150,150,150)'; q.fillRect(0, 0, TW, TH);
  noisePixels(q, TW, TH, 24, r);
  drawStrokes(q, scuffs, 'rgb(225,225,225)', 3, 1.5);
  const prints = [[1760, 430, 0.5], [1180, 700, -0.3], [2050, 300, 0.9], [820, 330, 2.6]];
  for (const [fx, fy, rot] of prints) {
    q.save(); q.translate(fx, fy); q.rotate(rot);
    const g = q.createRadialGradient(0, 0, 0, 0, 0, 120);
    g.addColorStop(0, 'rgba(95,95,95,0.55)'); g.addColorStop(1, 'rgba(95,95,95,0)');
    q.fillStyle = g; q.beginPath(); q.ellipse(0, 0, 95, 125, 0, 0, Math.PI * 2); q.fill();
    q.strokeStyle = 'rgb(55,55,55)';
    for (let k = 0; k < 26; k++) {
      q.globalAlpha = 0.5 * (1 - k / 30); q.lineWidth = 2.2;
      q.beginPath();
      for (let a = 0; a <= Math.PI * 2 + 0.01; a += 0.08) {
        const wob = 1 + 0.04 * Math.sin(a * 3 + k) + 0.02 * Math.sin(a * 7 + k * 2);
        const x = Math.cos(a) * (6 + k * 3.4) * wob, y = Math.sin(a) * (8 + k * 4.4) * wob;
        a === 0 ? q.moveTo(x, y) : q.lineTo(x, y);
      }
      q.stroke();
    }
    q.restore(); q.globalAlpha = 1;
  }

  const mk = (cv, srgb) => {
    const t = new THREE.CanvasTexture(cv);
    t.colorSpace = srgb ? THREE.SRGBColorSpace : THREE.NoColorSpace;
    t.anisotropy = renderer.capabilities.getMaxAnisotropy();
    return t;
  };
  return { map: mk(cC, true), bump: mk(bC, false), rough: mk(rC, false) };
}

function makeLeather(renderer) {
  const r = rng(77), LW = 1024, LH = 128;
  const cC = mkCanvas(LW, LH), c = cC.getContext('2d');
  c.fillStyle = '#2f1d13'; c.fillRect(0, 0, LW, LH);
  for (let i = 0; i < 120; i++) {
    const x = r() * LW, y = r() * LH, rad = 10 + r() * 60, g = c.createRadialGradient(x, y, 0, x, y, rad);
    g.addColorStop(0, r() < 0.5 ? 'rgba(90,55,30,0.12)' : 'rgba(0,0,0,0.15)'); g.addColorStop(1, 'rgba(0,0,0,0)');
    c.fillStyle = g; c.fillRect(x - rad, y - rad, rad * 2, rad * 2);
  }
  noisePixels(c, LW, LH, 14, r);
  const edge = c.createLinearGradient(0, 0, 0, LH);
  edge.addColorStop(0, 'rgba(0,0,0,0.55)'); edge.addColorStop(0.08, 'rgba(0,0,0,0)');
  edge.addColorStop(0.92, 'rgba(0,0,0,0)'); edge.addColorStop(1, 'rgba(0,0,0,0.55)');
  c.fillStyle = edge; c.fillRect(0, 0, LW, LH);
  const bC = mkCanvas(LW, LH), b = bC.getContext('2d');
  b.fillStyle = 'rgb(128,128,128)'; b.fillRect(0, 0, LW, LH);
  for (let i = 0; i < 9000; i++) {
    const x = r() * LW, y = r() * LH, s = 0.6 + r() * 1.6;
    b.fillStyle = `rgba(40,40,40,${0.2 + r() * 0.4})`; b.fillRect(x, y, s, s);
    c.fillStyle = `rgba(0,0,0,${0.08 + r() * 0.15})`; c.fillRect(x, y, s, s);
  }
  for (const v of [0.17, 0.83]) {
    const y = v * LH;
    b.strokeStyle = 'rgb(70,70,70)'; b.lineWidth = 2; b.beginPath(); b.moveTo(0, y + (v < 0.5 ? -9 : 9)); b.lineTo(LW, y + (v < 0.5 ? -9 : 9)); b.stroke();
    for (let x = 0; x < LW; x += 26) {
      c.strokeStyle = 'rgba(0,0,0,0.6)'; c.lineWidth = 4.2; c.beginPath(); c.moveTo(x + 4, y + 1); c.lineTo(x + 20, y + 1); c.stroke();
      c.strokeStyle = '#86643f'; c.lineWidth = 3; c.beginPath(); c.moveTo(x + 4, y); c.lineTo(x + 19, y); c.stroke();
      b.strokeStyle = 'rgb(205,205,205)'; b.lineWidth = 3; b.beginPath(); b.moveTo(x + 4, y); b.lineTo(x + 19, y); b.stroke();
      b.fillStyle = 'rgb(30,30,30)'; b.fillRect(x + 1, y - 2, 3, 4); b.fillRect(x + 20, y - 2, 3, 4);
    }
  }
  const mk = (cv, srgb) => { const t = new THREE.CanvasTexture(cv); t.colorSpace = srgb ? THREE.SRGBColorSpace : THREE.NoColorSpace; t.wrapS = t.wrapT = THREE.RepeatWrapping; t.anisotropy = renderer.capabilities.getMaxAnisotropy(); return t; };
  return { map: mk(cC, true), bump: mk(bC, false) };
}

function makeBrass() {
  const r = rng(9), BW = 512, BH = 128;
  const cC = mkCanvas(BW, BH), c = cC.getContext('2d');
  c.fillStyle = '#a07a40'; c.fillRect(0, 0, BW, BH);
  for (let i = 0; i < 80; i++) {
    const x = r() * BW, y = r() * BH, rad = 6 + r() * 30, g = c.createRadialGradient(x, y, 0, x, y, rad);
    g.addColorStop(0, `rgba(35,25,10,${0.2 + r() * 0.4})`); g.addColorStop(1, 'rgba(0,0,0,0)');
    c.fillStyle = g; c.fillRect(x - rad, y - rad, rad * 2, rad * 2);
  }
  noisePixels(c, BW, BH, 18, r);
  const rC = mkCanvas(BW, BH), q = rC.getContext('2d');
  q.fillStyle = 'rgb(95,95,95)'; q.fillRect(0, 0, BW, BH); noisePixels(q, BW, BH, 60, r);
  for (let i = 0; i < 60; i++) { q.strokeStyle = `rgba(200,200,200,${r() * 0.5})`; q.lineWidth = 1; const x = r() * BW, y = r() * BH; q.beginPath(); q.moveTo(x, y); q.lineTo(x + (r() - 0.5) * 60, y + (r() - 0.5) * 10); q.stroke(); }
  const t1 = new THREE.CanvasTexture(cC); t1.colorSpace = THREE.SRGBColorSpace;
  const t2 = new THREE.CanvasTexture(rC);
  return { map: t1, rough: t2 };
}

// ---------- geometry ----------
function cardGeometry() {
  let g = new THREE.ExtrudeGeometry(tagShape(), { depth: 0.018, bevelEnabled: false, curveSegments: 48 });
  g.translate(0, 0, -0.009);
  const pos = g.attributes.position, uv = g.attributes.uv;
  const x0 = -0.38, y0 = -TAG_H / 2;
  for (let i = 0; i < pos.count; i++) uv.setXY(i, (pos.getX(i) - x0) / TAG_W, (pos.getY(i) - y0) / TAG_H);
  g = new TessellateModifier(0.06, 10).modify(g);
  const P = g.attributes.position, N = g.attributes.normal;
  for (let i = 0; i < P.count; i++) {
    const x = P.getX(i), fp = 2 * BEND_K * x;
    P.setZ(i, P.getZ(i) + BEND_K * x * x);
    const n = new THREE.Vector3(N.getX(i) - fp * N.getZ(i), N.getY(i), N.getZ(i)).normalize();
    N.setXYZ(i, n.x, n.y, n.z);
  }
  return g;
}
function eyeletGeometry() {
  const prof = [
    [0.150, -0.032], [0.150, 0.010], [0.156, 0.024], [0.172, 0.033], [0.195, 0.035],
    [0.218, 0.028], [0.232, 0.018], [0.238, 0.010], [0.236, 0.006],
  ].map(([x, y]) => new THREE.Vector2(x, y));
  const g = new THREE.LatheGeometry(prof, 96);
  g.rotateX(Math.PI / 2);
  // back washer
  const back = new THREE.LatheGeometry([[0.212, -0.010], [0.214, -0.018], [0.205, -0.024], [0.150, -0.026]].map(([x, y]) => new THREE.Vector2(x, y)), 96);
  back.rotateX(Math.PI / 2);
  return [g, back];
}
function ribbonGeometry(curve, width, thick, segs, S0) {
  const L = curve.getLength(), pos = [], nor = [], uv = [], idx = [];
  const fr = [];
  for (let i = 0; i <= segs; i++) {
    const u = i / segs, p = curve.getPointAt(u), T = curve.getTangentAt(u).normalize();
    const S = S0.clone().sub(T.clone().multiplyScalar(S0.dot(T))).normalize();
    const Nn = new THREE.Vector3().crossVectors(T, S).normalize();
    fr.push({ p, S, N: Nn, s: u * L });
  }
  const faces = [
    { a: [-1, 1], b: [1, 1], n: [0, 1], v: [0, 1] },
    { a: [1, -1], b: [-1, -1], n: [0, -1], v: [1, 0] },
    { a: [1, 1], b: [1, -1], n: [1, 0], v: [0.95, 1] },
    { a: [-1, -1], b: [-1, 1], n: [-1, 0], v: [0, 0.05] },
  ];
  for (const f of faces) {
    const base = pos.length / 3;
    for (const { p, S, N, s } of fr) {
      for (const [k, corner] of [[0, f.a], [1, f.b]]) {
        const v = p.clone().addScaledVector(S, corner[0] * width / 2).addScaledVector(N, corner[1] * thick / 2);
        pos.push(v.x, v.y, v.z);
        const n = S.clone().multiplyScalar(f.n[0]).addScaledVector(N, f.n[1]);
        nor.push(n.x, n.y, n.z);
        uv.push(s / (width * 8), f.v[k]);
      }
    }
    for (let i = 0; i < segs; i++) {
      const a0 = base + i * 2, b0 = a0 + 1, a1 = a0 + 2, b1 = a0 + 3;
      idx.push(a0, a1, b0, b0, a1, b1);
    }
  }
  const g = new THREE.BufferGeometry();
  g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  g.setAttribute('normal', new THREE.Float32BufferAttribute(nor, 3));
  g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  g.setIndex(idx);
  return g;
}

// ---------- shaders ----------
const quadVS = `varying vec2 vUv; void main(){ vUv = uv; gl_Position = vec4(position.xy, 0.0, 1.0); }`;
const depthMat = new THREE.ShaderMaterial({
  vertexShader: `varying float vZ; void main(){ vec4 mv = modelViewMatrix * vec4(position,1.0); vZ = -mv.z; gl_Position = projectionMatrix * mv; }`,
  fragmentShader: `varying float vZ; void main(){ gl_FragColor = vec4(vZ, 0.0, 0.0, 1.0); }`,
  side: THREE.DoubleSide,
});
const dofMat = new THREE.ShaderMaterial({
  uniforms: { tColor: { value: null }, tDepth: { value: null }, res: { value: new THREE.Vector2(W, H) }, focus: { value: 7 }, aperture: { value: 135 * S }, maxR: { value: 20 * S } },
  vertexShader: quadVS,
  fragmentShader: `
    uniform sampler2D tColor, tDepth; uniform vec2 res; uniform float focus, aperture, maxR; varying vec2 vUv;
    float coc(float z){ return clamp(aperture * abs(z - focus) / z, 0.0, maxR); }
    float hash(vec2 p){ return fract(sin(dot(p, vec2(12.9898,78.233))) * 43758.5453); }
    void main(){
      float zc = texture2D(tDepth, vUv).r; float cc = coc(zc);
      vec3 acc = texture2D(tColor, vUv).rgb; float ws = 1.0;
      float j = hash(gl_FragCoord.xy) * 6.2831853;
      const int N = ${S > 1 ? 160 : 96};
      for (int i = 0; i < N; i++) {
        float fi = float(i);
        float rr = sqrt((fi + 0.5) / float(N)) * maxR;
        float a = fi * 2.39996323 + j;
        vec2 suv = vUv + vec2(cos(a), sin(a)) * rr / res;
        float zs = texture2D(tDepth, suv).r; float cs = coc(zs);
        if (zs > zc) cs = min(cs, cc);
        float w = clamp(cs - rr + 1.0, 0.0, 1.0);
        acc += texture2D(tColor, suv).rgb * w; ws += w;
      }
      gl_FragColor = vec4(acc / ws, 1.0);
    }`,
});
const finalMat = new THREE.ShaderMaterial({
  uniforms: { tScene: { value: null }, tText: { value: null }, px: { value: S }, res: { value: new THREE.Vector2(W, H) }, frame: { value: 0 }, exposure: { value: 1 }, textAlpha: { value: 0 }, weave: { value: new THREE.Vector2() } },
  vertexShader: quadVS,
  fragmentShader: `
    uniform sampler2D tScene, tText; uniform vec2 res, weave; uniform float frame, exposure, textAlpha, px; varying vec2 vUv;
    vec3 aces(vec3 x){ return clamp((x*(2.51*x+0.03))/(x*(2.43*x+0.59)+0.14), 0.0, 1.0); }
    vec3 toSRGB(vec3 c){ return mix(c * 12.92, 1.055 * pow(c, vec3(1.0/2.4)) - 0.055, step(0.0031308, c)); }
    float h(vec3 p){ p = fract(p * 0.1031); p += dot(p, p.zyx + 31.32); return fract((p.x + p.y) * p.z); }
    float vnoise(vec2 p, float f){ vec2 i = floor(p), u = fract(p); u = u*u*(3.0-2.0*u);
      return mix(mix(h(vec3(i,f)), h(vec3(i+vec2(1,0),f)), u.x), mix(h(vec3(i+vec2(0,1),f)), h(vec3(i+vec2(1,1),f)), u.x), u.y); }
    void main(){
      vec2 uv = vUv + weave / res;
      vec3 c = texture2D(tScene, uv).rgb * exposure;
      c = aces(c);
      float l = dot(c, vec3(0.2126, 0.7152, 0.0722));
      c = mix(vec3(l), c, 0.9);
      c *= mix(vec3(0.97, 0.99, 1.02), vec3(1.03, 1.0, 0.95), smoothstep(0.03, 0.5, l));
      c = toSRGB(clamp(c, 0.0, 1.0));
      c = mix(c, c * c * (3.0 - 2.0 * c), 0.22);
      vec4 tx = texture2D(tText, uv);
      c = mix(c, tx.rgb, tx.a * textAlpha);
      vec2 p = vUv - 0.5; p.x *= res.x / res.y;
      c *= mix(0.7, 1.0, smoothstep(1.0, 0.32, length(p)));
      float g = (vnoise(gl_FragCoord.xy / (1.35 * px), frame) - 0.5) * 0.75 + (h(vec3(floor(gl_FragCoord.xy / px), frame + 91.0)) - 0.5) * 0.55;
      float lum = dot(c, vec3(0.299, 0.587, 0.114));
      float amt = mix(0.016, 0.075, smoothstep(0.0, 0.35, lum)) * (1.0 - 0.45 * smoothstep(0.6, 1.0, lum));
      c += g * amt;
      gl_FragColor = vec4(clamp(c, 0.0, 1.0), 1.0);
    }`,
});

// ---------- setup ----------
let renderer, scene, camera, tag, key, rim, rtScene, rtDepth, rtDof, quadScene, quadCam, quad, textCanvas, textCtx, textTex, mats;
const TITLE_LOCAL = new THREE.Vector3(1.78, 0.09, BEND_K * 1.78 * 1.78);
const KEY_COLD = new THREE.Color().setRGB(1.0, 0.32, 0.07);
const KEY_WARM = new THREE.Color().setRGB(1.0, 0.64, 0.38);
const RIM_COL = new THREE.Color(RED);

function envMap() {
  const s = new THREE.Scene(); s.background = new THREE.Color(0, 0, 0);
  const box = new THREE.Mesh(new THREE.PlaneGeometry(7, 4), new THREE.MeshBasicMaterial({ color: new THREE.Color().setRGB(6, 4.0, 2.4), side: THREE.DoubleSide }));
  box.position.set(-6, 8, 7); box.lookAt(0, 0, 0); s.add(box);
  const red = new THREE.Mesh(new THREE.PlaneGeometry(4, 6), new THREE.MeshBasicMaterial({ color: new THREE.Color().setRGB(1.4, 0.03, 0.02), side: THREE.DoubleSide }));
  red.position.set(6, 3, -7); red.lookAt(0, 0, 0); s.add(red);
  const pm = new THREE.PMREMGenerator(renderer);
  return pm.fromScene(s, 0.03).texture;
}

async function init() {
  await loadFonts();
  const canvas = document.getElementById('c');
  renderer = new THREE.WebGLRenderer({ canvas, antialias: false, preserveDrawingBuffer: true });
  renderer.setPixelRatio(1); renderer.setSize(W, H, false);
  renderer.outputColorSpace = THREE.LinearSRGBColorSpace;
  renderer.toneMapping = THREE.NoToneMapping;
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap;

  scene = new THREE.Scene(); scene.background = new THREE.Color(0, 0, 0);
  const env = envMap();

  const tex = makeTagTextures(renderer), lea = makeLeather(renderer), brass = makeBrass();
  mats = {
    card: new THREE.MeshStandardMaterial({ map: tex.map, bumpMap: tex.bump, bumpScale: 2.0, roughnessMap: tex.rough, roughness: 1, metalness: 0, envMapIntensity: 0.25 }),
    leather: new THREE.MeshStandardMaterial({ map: lea.map, bumpMap: lea.bump, bumpScale: 3.0, roughness: 0.62, metalness: 0, envMapIntensity: 0.35 }),
    brass: new THREE.MeshStandardMaterial({ map: brass.map, roughnessMap: brass.rough, roughness: 1, metalness: 1, envMapIntensity: 1.0, side: THREE.DoubleSide }),
  };
  for (const m of Object.values(mats)) m.envMap = env; // per-material so intensity can follow the key light
  tag = new THREE.Group();
  const card = new THREE.Mesh(cardGeometry(), mats.card); card.castShadow = card.receiveShadow = true; tag.add(card);
  for (const g of eyeletGeometry()) { const m = new THREE.Mesh(g, mats.brass); m.castShadow = m.receiveShadow = true; tag.add(m); }
  const bend = new THREE.Vector3(-0.058, 0.098, 0);
  const strapCurve = new THREE.CatmullRomCurve3([
    new THREE.Vector3(-1.9, 4.2, 0.55), new THREE.Vector3(-1.05, 2.1, 0.30), new THREE.Vector3(-0.42, 0.78, 0.12),
    new THREE.Vector3(-0.16, 0.30, 0.068), new THREE.Vector3(-0.085, 0.15, 0.05), bend.clone().add(new THREE.Vector3(0, 0, 0.0)),
    new THREE.Vector3(-0.085, 0.15, -0.045), new THREE.Vector3(-0.17, 0.32, -0.06), new THREE.Vector3(-0.47, 0.82, -0.14),
    new THREE.Vector3(-1.15, 2.1, -0.36), new THREE.Vector3(-2.05, 4.2, -0.6),
  ], false, 'centripetal');
  const strap = new THREE.Mesh(ribbonGeometry(strapCurve, 0.16, 0.024, 420, new THREE.Vector3(0.87, 0.5, 0).normalize()), mats.leather);
  strap.castShadow = strap.receiveShadow = true; tag.add(strap);
  scene.add(tag);

  camera = new THREE.PerspectiveCamera(24, W / H, 0.5, 60);

  key = new THREE.SpotLight(0xffffff, 0, 0, 0.25, 1.0, 0);
  key.position.set(-3.4, 4.8, 4.4); key.target.position.set(-0.45, 0.2, 0);
  key.castShadow = true; key.shadow.mapSize.set(2048 * S, 2048 * S); key.shadow.bias = -0.0004; key.shadow.normalBias = 0.008;
  key.shadow.camera.near = 3; key.shadow.camera.far = 14;
  scene.add(key, key.target);
  rim = new THREE.SpotLight(RIM_COL, 0, 0, 0.55, 0.7, 0);
  rim.position.set(3.2, 2.8, -4.6); rim.target.position.set(0.3, 0.1, 0);
  scene.add(rim, rim.target);

  rtScene = new THREE.WebGLRenderTarget(W, H, { type: THREE.HalfFloatType, samples: 4 });
  rtDepth = new THREE.WebGLRenderTarget(W, H, { type: THREE.FloatType, minFilter: THREE.NearestFilter, magFilter: THREE.NearestFilter });
  rtDof = new THREE.WebGLRenderTarget(W, H, { type: THREE.HalfFloatType });

  quadScene = new THREE.Scene(); quadCam = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
  quad = new THREE.Mesh(new THREE.PlaneGeometry(2, 2), dofMat); quad.frustumCulled = false; quadScene.add(quad);

  textCanvas = mkCanvas(W, H); textCtx = textCanvas.getContext('2d');
  textTex = new THREE.CanvasTexture(textCanvas); textTex.colorSpace = THREE.NoColorSpace;
  window.ready = true;
}

function drawSubtitle(tracking) {
  const c = textCtx; c.clearRect(0, 0, W, H);
  const size = 30 * S; c.font = `300 ${size}px BC`; c.letterSpacing = `${tracking * size}px`;
  c.fillStyle = CREAM; c.textAlign = 'center'; c.textBaseline = 'alphabetic';
  c.fillText("Everyone's luggage has a story.", W / 2 + tracking * size / 2, H * 0.862);
  textTex.needsUpdate = true;
}

function pose(t) {
  const sw = Math.sin((2 * Math.PI * t) / 6.5);
  const rot = new THREE.Euler(-0.15 + 0.004 * Math.sin(2 * Math.PI * t / 4.1), -0.27 + 0.016 * sw, -0.055 + 0.006 * Math.sin(2 * Math.PI * t / 6.5 + 1.3));
  tag.rotation.copy(rot);
  const q = new THREE.Quaternion().setFromEuler(new THREE.Euler(-0.15, -0.27, -0.055));
  const anchor = TITLE_LOCAL.clone().applyQuaternion(q);
  tag.position.set(0, 0.16, 0).sub(anchor);
  tag.updateMatrixWorld(true);
}

function renderFrame(i) {
  const t = i / FPS;
  pose(t);
  const push = easeInOutSine(t / DUR);
  camera.position.set(0.22 - 0.14 * push, 0.30 - 0.05 * push, 9.0 - 1.45 * push);
  camera.lookAt(0.02, 0.0, 0);
  camera.updateMatrixWorld(true);

  const keyAmt = easeInOutSine((t - 0.6) / 2.8) * (1 - smooth(11.0, 12.3, t));
  const warm = smooth(0.6, 3.9, t);
  key.color.copy(KEY_COLD).lerp(KEY_WARM, warm);
  key.intensity = 6.4 * keyAmt * (1 + 0.004 * Math.sin(t * 37.0) + 0.003 * Math.sin(t * 23.0));
  rim.intensity = 26 * smooth(3.0, 5.2, t) * (1 - smooth(11.8, 12.8, t));
  mats.card.envMapIntensity = 0.22 * keyAmt; mats.leather.envMapIntensity = 0.3 * keyAmt; mats.brass.envMapIntensity = 0.9 * keyAmt;

  // focus
  const titleW = TITLE_LOCAL.clone().applyMatrix4(tag.matrixWorld).applyMatrix4(camera.matrixWorldInverse);
  const fz = -titleW.z, rack = easeInOutCubic((t - 1.8) / 2.4);
  dofMat.uniforms.focus.value = fz - 1.7 * (1 - rack);

  // passes
  renderer.setClearColor(0x000000, 1);
  renderer.setRenderTarget(rtScene); renderer.render(scene, camera);
  renderer.shadowMap.autoUpdate = false;
  scene.overrideMaterial = depthMat; const bg = scene.background; scene.background = null;
  renderer.setClearColor(new THREE.Color().setRGB(100, 0, 0), 1);
  renderer.setRenderTarget(rtDepth); renderer.render(scene, camera);
  scene.overrideMaterial = null; scene.background = bg; renderer.shadowMap.autoUpdate = true;
  renderer.setClearColor(0x000000, 1);

  dofMat.uniforms.tColor.value = rtScene.texture; dofMat.uniforms.tDepth.value = rtDepth.texture;
  quad.material = dofMat; renderer.setRenderTarget(rtDof); renderer.render(quadScene, quadCam);

  const sub = smooth(6.2, 8.2, t) * (1 - smooth(10.8, 11.8, t));
  drawSubtitle(0.2 + 0.09 * (1 - easeOutCubic((t - 6.2) / 3.2)));
  finalMat.uniforms.tScene.value = rtDof.texture; finalMat.uniforms.tText.value = textTex;
  finalMat.uniforms.textAlpha.value = sub * 0.92;
  finalMat.uniforms.frame.value = i % 997;
  finalMat.uniforms.exposure.value = 1.0;
  finalMat.uniforms.weave.value.set(0.28 * Math.sin(t * 5.3) + 0.12 * Math.sin(t * 13.1), 0.35 * Math.sin(t * 4.1 + 1.0) + 0.1 * Math.sin(t * 11.7)).multiplyScalar(S);
  quad.material = finalMat; renderer.setRenderTarget(null); renderer.render(quadScene, quadCam);
  return renderer.domElement.toDataURL('image/png');
}

window.renderFrame = renderFrame;
window.TOTAL_FRAMES = FPS * DUR;
init().catch((e) => { window.initError = String(e && e.stack || e); });
