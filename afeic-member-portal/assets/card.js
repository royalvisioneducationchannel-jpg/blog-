/* Draws the AFEIC member card on a canvas. Shared by the portal and the admin panel. */
(function () {
  'use strict';
  const cfg = window.AFEIC_CARD || {};
  const W = 1080, H = 1350;
  const NAVY = '#05204e', TEAL = '#00b9b1', DEEP = '#007f7a', GREY = '#4a587f';
  const FIVE = ['#f01a22', '#ff8c00', '#ffd500', '#06c25a', '#0b93ea'];
  let base;

  const image = src => new Promise(resolve => {
    if (!src) return resolve(null);
    if (typeof src !== 'string') return resolve(src);
    const img = new Image();
    img.onload = () => resolve(img);
    img.onerror = () => resolve(null);
    img.src = src;
  });

  function load() {
    base = base || Promise.all([
      image(cfg.logo),
      ...[500, 700, 800].map(w => {
        const face = new FontFace('AFEIC Inter', 'url(' + cfg.fonts + 'inter-latin-' + w + '-normal.woff2)', { weight: String(w) });
        return face.load().then(f => document.fonts.add(f)).catch(() => {});
      })
    ]);
    return base;
  }

  const font = (c, weight, size) => { c.font = weight + ' ' + size + 'px "AFEIC Inter", system-ui, sans-serif'; };

  /* Shrinks text to fit, then wraps it to two lines, then shortens it. */
  function fit(c, text, x, y, width, weight, size, min, lines) {
    text = String(text || '');
    for (let s = size; s >= min; s -= 2) {
      font(c, weight, s);
      if (c.measureText(text).width <= width) { c.fillText(text, x, y); return; }
    }
    font(c, weight, min);
    const out = [''];
    text.split(' ').forEach(word => {
      const next = (out[out.length - 1] + ' ' + word).trim();
      if (c.measureText(next).width <= width || !out[out.length - 1]) out[out.length - 1] = next; else out.push(word);
    });
    const show = out.slice(0, lines);
    if (out.length > lines) show[lines - 1] += '…';
    show.forEach((line, i) => {
      while (c.measureText(line).width > width && line.length > 2) line = line.replace(/.…?$/u, '…');
      c.fillText(line, x, y + (i - (show.length - 1)) * min * 1.08 + (show.length - 1) * min * 0.55);
    });
  }

  function cover(c, img, x, y, w, h) {
    const iw = img.naturalWidth || img.width, ih = img.naturalHeight || img.height, s = Math.max(w / iw, h / ih);
    c.drawImage(img, x + (w - iw * s) / 2, y + (h - ih * s) / 2, iw * s, ih * s);
  }

  function box(c, x, y, w, h, r) {
    c.beginPath(); c.moveTo(x + r, y);
    c.arcTo(x + w, y, x + w, y + h, r); c.arcTo(x + w, y + h, x, y + h, r);
    c.arcTo(x, y + h, x, y, r); c.arcTo(x, y, x + w, y, r); c.closePath();
  }

  function shape(c, color, ...points) {
    c.fillStyle = color; c.beginPath();
    points.forEach(([x, y], i) => i ? c.lineTo(x, y) : c.moveTo(x, y));
    c.closePath(); c.fill();
  }

  function line(c, color, width, x1, y1, x2, y2) {
    c.strokeStyle = color; c.lineWidth = width; c.lineCap = 'round';
    c.beginPath(); c.moveTo(x1, y1); c.lineTo(x2, y2); c.stroke();
  }

  /* Letter-spaced centred text with a line on each side. */
  function spaced(c, text, y, size, gap, reach) {
    font(c, 700, size);
    const w = [...text].reduce((sum, ch) => sum + c.measureText(ch).width + gap, -gap);
    let x = W / 2 - w / 2;
    for (const ch of text) { c.fillText(ch, x, y); x += c.measureText(ch).width + gap; }
    const mid = y - size * 0.36;
    if (W / 2 - w / 2 - 28 > reach + 20) { line(c, '#fff', 4, reach, mid, W / 2 - w / 2 - 28, mid); line(c, '#fff', 4, W / 2 + w / 2 + 28, mid, W - reach, mid); }
  }

  /* Finds the logo inside its file: cuts the empty border, so every logo fills its place on the card. */
  const trimmed = new WeakMap();
  function trim(img) {
    if (trimmed.has(img)) return trimmed.get(img);
    const iw = img.naturalWidth || img.width, ih = img.naturalHeight || img.height;
    let out = { x: 0, y: 0, w: iw, h: ih, pale: false };
    try {
      const s = Math.min(1, 400 / Math.max(iw, ih)), t = document.createElement('canvas');
      const w = t.width = Math.max(1, Math.round(iw * s)), h = t.height = Math.max(1, Math.round(ih * s));
      const k = t.getContext('2d', { willReadFrequently: true });
      k.drawImage(img, 0, 0, w, h);
      const d = k.getImageData(0, 0, w, h).data, at = (x, y) => (y * w + x) * 4;
      const corners = [at(0, 0), at(w - 1, 0), at(0, h - 1), at(w - 1, h - 1)];
      const clear = corners.filter(o => d[o + 3] < 20).length > 1, bg = corners[0];
      const same = o => Math.abs(d[o] - d[bg]) + Math.abs(d[o + 1] - d[bg + 1]) + Math.abs(d[o + 2] - d[bg + 2]) < 60;
      if (clear || corners.every(same)) {
        const cols = new Uint32Array(w), rows = new Uint32Array(h);
        let ink = 0, light = 0;
        for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) {
          const o = at(x, y);
          if (clear ? d[o + 3] < 40 : same(o)) continue;
          cols[x]++; rows[y]++; ink++;
          if (d[o] + d[o + 1] + d[o + 2] > 690) light++;
        }
        // A single stray pixel does not count as part of the logo.
        const from = a => a.findIndex(n => n > 1), to = a => a.length - 1 - [...a].reverse().findIndex(n => n > 1);
        if (from(cols) >= 0 && from(rows) >= 0) {
          let x1 = Math.max(0, from(cols) - 1), y1 = Math.max(0, from(rows) - 1), x2 = Math.min(w, to(cols) + 2), y2 = Math.min(h, to(rows) + 2);
          // A coloured background keeps a little room around the logo.
          const pad = clear || d[bg] + d[bg + 1] + d[bg + 2] > 700 ? 0 : Math.round((y2 - y1) * 0.16);
          x1 = Math.max(0, x1 - pad); y1 = Math.max(0, y1 - pad); x2 = Math.min(w, x2 + pad); y2 = Math.min(h, y2 + pad);
          if (x2 - x1 > 8 && y2 - y1 > 8) out = { x: x1 / s, y: y1 / s, w: Math.min(iw, x2 / s) - x1 / s, h: Math.min(ih, y2 / s) - y1 / s, pale: clear && light > ink * 0.85 };
        }
      }
    } catch (e) { /* The whole image is used when its pixels cannot be read. */ }
    trimmed.set(img, out);
    return out;
  }

  function placeLogo(c, img, x, y, w, h) {
    const t = trim(img), room = t.pale ? 26 : 0;
    const s = Math.min((w - room * 2) / t.w, (h - room * 2) / t.h), lw = t.w * s, lh = t.h * s;
    const lx = x + (w - lw) / 2, ly = y + (h - lh) / 2;
    c.save();
    // A white logo with a clear background needs a dark panel to be seen.
    if (t.pale) { c.fillStyle = NAVY; box(c, lx - room, ly - room, lw + room * 2, lh + room * 2, 24); c.fill(); }
    else { box(c, lx, ly, lw, lh, 14); c.clip(); }
    c.drawImage(img, t.x, t.y, t.w, t.h, lx, ly, lw, lh);
    c.restore();
  }

  function qr(c, text, x, y, size) {
    const q = window.qrcode(0, 'L');
    q.addData(text); q.make();
    const n = q.getModuleCount();
    // Whole-pixel modules keep the code sharp for scanners.
    const px = Math.floor(size * 2 / n) / 2, pad = (size - px * n) / 2;
    c.fillStyle = NAVY;
    for (let r = 0; r < n; r++) for (let k = 0; k < n; k++) if (q.isDark(r, k)) c.fillRect(x + pad + k * px, y + pad + r * px, px, px);
  }

  /**
   * data: name, company, city, mobile, status, applicationId, membershipId, verifyUrl, reason
   * data.photo and data.logo: address, image or canvas.
   */
  async function draw(canvas, data, scale) {
    const turn = canvas._afeicTurn = (canvas._afeicTurn || 0) + 1;
    const [[seal], photo, logo] = await Promise.all([load(), image(data.photo), image(data.logo)]);
    if (turn !== canvas._afeicTurn) return;
    scale = scale || 1;
    canvas.width = W * scale; canvas.height = H * scale;
    const c = canvas.getContext('2d');
    c.scale(scale, scale);
    c.imageSmoothingQuality = 'high';
    c.textBaseline = 'alphabetic';
    const ok = data.status === 'approved';

    c.fillStyle = '#fff'; c.fillRect(0, 0, W, H);

    /* Top: association */
    c.fillStyle = TEAL; c.beginPath(); c.moveTo(812, 0); c.bezierCurveTo(960, 30, 960, 160, W, 186); c.lineTo(W, 0); c.fill();
    c.fillStyle = '#fff'; c.beginPath(); c.moveTo(872, 0); c.bezierCurveTo(985, 40, 985, 142, W, 168); c.lineTo(W, 0); c.fill();
    c.fillStyle = NAVY; c.beginPath(); c.moveTo(892, 0); c.bezierCurveTo(1000, 40, 1000, 130, W, 154); c.lineTo(W, 0); c.fill();
    c.fillStyle = TEAL; c.beginPath(); c.moveTo(700, 262); c.bezierCurveTo(820, 205, 950, 196, W, 206); c.lineTo(W, 219); c.bezierCurveTo(960, 212, 850, 226, 752, 262); c.fill();
    c.fillStyle = DEEP; c.beginPath(); c.moveTo(800, 262); c.bezierCurveTo(890, 232, 980, 226, W, 232); c.lineTo(W, 262); c.fill();
    c.strokeStyle = '#fff'; c.lineWidth = 3; c.lineCap = 'round'; c.setLineDash([2, 9]);
    c.beginPath(); c.moveTo(940, 14); c.quadraticCurveTo(985, 22, 1012, 52); c.stroke(); c.setLineDash([]);
    c.save(); c.translate(1034, 78); c.rotate(Math.PI * 0.76); c.scale(1.7, 1.7); c.translate(-12, -12); c.fillStyle = '#fff';
    c.fill(new Path2D('M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z')); c.restore();
    if (seal) { c.save(); c.beginPath(); c.arc(148, 131, 114, 0, 7); c.clip(); c.drawImage(seal, 34, 17, 228, 228); c.restore(); }
    line(c, NAVY, 4, 288, 50, 288, 212);
    c.fillStyle = NAVY; font(c, 800, 64); c.fillText('AFEIC PAKISTAN', 314, 108);
    font(c, 700, 31); c.fillText('ASSOCIATION OF FOREIGN EDUCATION', 316, 157); c.fillText('INDUSTRY CONSULTANTS', 316, 197);
    FIVE.forEach((f, i) => { c.fillStyle = f; c.fillRect(i * W / 5, 262, W / 5 + 1, 9); });

    /* Card title and ID */
    c.fillStyle = NAVY; c.fillRect(0, 271, W, 92);
    c.fillStyle = '#fff'; spaced(c, 'MEMBERSHIP CARD', 319, 38, 6, 90);
    const id = ok ? data.membershipId : data.applicationId, tag = (ok ? 'MEMBERSHIP ID: ' : 'APPLICATION ID: ') + (id || 'GIVEN AFTER YOU SEND');
    font(c, 800, id ? 34 : 28);
    const pill = c.measureText(tag).width + 68;
    c.fillStyle = '#fff'; c.strokeStyle = NAVY; c.lineWidth = 4; box(c, W / 2 - pill / 2, 336, pill, 58, 22); c.fill(); c.stroke();
    c.fillStyle = NAVY; c.textAlign = 'center'; c.fillText(tag, W / 2, id ? 377 : 375); c.textAlign = 'left';

    /* Photo and company logo */
    c.save(); box(c, 92, 414, 366, 366, 40); c.clip();
    c.fillStyle = '#e8eff8'; c.fillRect(92, 414, 366, 366);
    if (photo) cover(c, photo, 92, 414, 366, 366);
    else {
      c.fillStyle = '#a9b8de'; c.beginPath(); c.arc(275, 558, 68, 0, 7); c.fill();
      c.beginPath(); c.ellipse(275, 784, 140, 136, 0, Math.PI, 0); c.fill();
    }
    c.restore();
    c.strokeStyle = TEAL; c.lineWidth = 9; box(c, 92, 414, 366, 366, 40); c.stroke();
    line(c, NAVY, 4, 524, 470, 524, 724);
    if (logo) placeLogo(c, logo, 580, 410, 436, 374);
    else {
      c.strokeStyle = '#a9b8de'; c.lineWidth = 4; c.setLineDash([12, 12]); box(c, 610, 430, 366, 334, 30); c.stroke(); c.setLineDash([]);
      c.fillStyle = GREY; font(c, 500, 32); c.textAlign = 'center'; c.fillText('Your company logo', 793, 608); c.textAlign = 'left';
    }

    /* Name */
    shape(c, NAVY, [76, 808], [962, 808], [912, 938], [26, 938]);
    shape(c, TEAL, [984, 808], [1050, 808], [1000, 938], [934, 938]);
    c.fillStyle = '#fff'; c.textAlign = 'center';
    fit(c, data.name || 'Your full name', 494, 869, 800, 800, 62, 33, 2);
    c.textAlign = 'left';
    font(c, 700, 27);
    const role = data.mobile ? 'MEMBER   |   ' + data.mobile : 'MEMBER', rw = c.measureText(role).width;
    c.fillText(role, 494 - rw / 2, 921);
    line(c, TEAL, 4, 494 - rw / 2 - 130, 912, 494 - rw / 2 - 28, 912); line(c, TEAL, 4, 494 + rw / 2 + 28, 912, 494 + rw / 2 + 130, 912);

    /* Company and city */
    c.fillStyle = '#e6eef8'; box(c, 40, 948, 1000, 98, 20); c.fill();
    c.save(); c.translate(0, -9);
    c.fillStyle = NAVY; c.fillRect(82, 976, 40, 60); c.fillRect(70, 1002, 64, 34); c.fillRect(62, 1034, 80, 5);
    c.fillStyle = '#e6eef8';
    [984, 998, 1012].forEach(y => [90, 105].forEach(x => c.fillRect(x, y, 9, 8))); c.fillRect(97, 1025, 10, 9);
    c.fillStyle = GREY; font(c, 500, 25); c.fillText('Company', 166, 992);
    c.fillStyle = NAVY; fit(c, data.company || 'Your company', 166, 1032, 460, 700, 36, 23, 2);
    line(c, NAVY, 3, 664, 978, 664, 1034);
    c.fillStyle = NAVY; c.beginPath(); c.arc(724, 995, 24, Math.PI * 0.9, Math.PI * 0.1); c.quadraticCurveTo(738, 1022, 724, 1040); c.quadraticCurveTo(710, 1022, 701, 1002); c.fill();
    c.fillStyle = '#e6eef8'; c.beginPath(); c.arc(724, 995, 10, 0, 7); c.fill();
    c.fillStyle = GREY; font(c, 500, 25); c.fillText('City', 772, 992);
    c.fillStyle = NAVY; fit(c, data.city || 'Your city', 772, 1032, 244, 700, 36, 23, 2);
    c.restore();

    /* Status */
    const bad = data.status === 'rejected', code = ok && data.verifyUrl;
    const [back, mark, head, note] = ok ? ['#def4e3', '#0a7a26', 'YES, I HAVE SUCCESSFULLY ENROLLED.', 'Verified member. ' + (code ? 'Scan the code to check.' : '')]
      : bad ? ['#fbe3e4', '#b3141b', 'NOT APPROVED', 'Please see the reason and send it again.']
      : data.applicationId ? ['#fff3c2', '#8a6500', 'PENDING VERIFICATION', 'The AFEIC office is checking this application.']
      : ['#fff3c2', '#8a6500', 'PREVIEW', 'This is how your card will look.'];
    c.fillStyle = back; box(c, 40, 1054, 1000, 156, 20); c.fill();
    c.fillStyle = mark; c.beginPath(); c.arc(104, 1132, 36, 0, 7); c.fill();
    c.strokeStyle = '#fff'; c.lineWidth = 8; c.lineCap = c.lineJoin = 'round'; c.beginPath();
    c.save(); c.translate(0, -6);
    if (ok) { c.moveTo(88, 1139); c.lineTo(100, 1151); c.lineTo(121, 1125); }
    else if (bad) { c.moveTo(91, 1125); c.lineTo(117, 1151); c.moveTo(117, 1125); c.lineTo(91, 1151); }
    else { c.moveTo(104, 1118); c.lineTo(104, 1139); c.lineTo(117, 1147); }
    c.stroke();
    c.restore();
    line(c, NAVY, 3, 164, 1092, 164, 1172);
    c.fillStyle = NAVY; fit(c, head, 188, 1127, code ? 668 : 830, 800, 40, 28, 1);
    c.fillStyle = GREY; font(c, 500, 26); c.fillText(note, 188, 1168);
    if (code) { c.fillStyle = '#fff'; box(c, 872, 1056, 160, 152, 12); c.fill(); qr(c, data.verifyUrl, 881, 1061, 142); }

    /* Bottom */
    shape(c, NAVY, [0, 1220], [604, 1220], [528, H], [0, H]);
    shape(c, DEEP, [628, 1238], [W, 1238], [W, H], [563, H]);
    c.fillStyle = '#fff'; font(c, 700, 33); c.fillText('I AM A PROUD MEMBER OF', 56, 1272);
    font(c, 800, 53); c.fillText('AFEIC PAKISTAN', 54, 1325);
    c.strokeStyle = '#fff'; c.lineWidth = 3.5; c.beginPath(); c.arc(668, 1294, 25, 0, 7); c.stroke();
    c.beginPath(); c.ellipse(668, 1294, 11, 25, 0, 0, 7); c.stroke();
    line(c, '#fff', 3.5, 643, 1294, 693, 1294); line(c, '#fff', 3.5, 647, 1282, 689, 1282); line(c, '#fff', 3.5, 647, 1306, 689, 1306);
    font(c, 700, 35); c.fillText('www.afeic.org.pk', 712, 1306);
  }

  async function file(data, type) {
    const canvas = document.createElement('canvas');
    await draw(canvas, data, 2);
    const jpg = type === 'jpg';
    const blob = await new Promise(r => canvas.toBlob(r, jpg ? 'image/jpeg' : 'image/png', 0.94));
    return new File([blob], (data.membershipId || data.applicationId || 'AFEIC-card') + (jpg ? '.jpg' : '.png'), { type: blob.type });
  }

  window.AFEICCard = { draw, file };
})();
