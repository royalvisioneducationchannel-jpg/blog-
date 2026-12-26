/* Draws the AFEIC boarding-pass member card on a canvas. Shared by the portal and the admin panel. */
(function () {
  'use strict';
  const cfg = window.AFEIC_CARD || {};
  const W = 1080, H = 1350, NAME = 'ASSOCIATION OF FOREIGN EDUCATION INDUSTRY CONSULTANTS';
  const BLUE = '#1739a5', NAVY = '#0a1845', GREY = '#4a587f';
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
      image(cfg.logo), image(cfg.map),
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

  function contain(c, img, x, y, w, h) {
    const iw = img.naturalWidth || img.width, ih = img.naturalHeight || img.height, s = Math.min(w / iw, h / ih);
    c.drawImage(img, x + (w - iw * s) / 2, y + (h - ih * s) / 2, iw * s, ih * s);
  }

  function box(c, x, y, w, h, r) {
    c.beginPath(); c.moveTo(x + r, y);
    c.arcTo(x + w, y, x + w, y + h, r); c.arcTo(x + w, y + h, x, y + h, r);
    c.arcTo(x, y + h, x, y, r); c.arcTo(x, y, x + w, y, r); c.closePath();
  }

  function label(c, text, x, y) { c.fillStyle = GREY; font(c, 500, 24); c.fillText(text, x, y); }

  function qr(c, text, x, y, size) {
    const q = window.qrcode(0, 'M');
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
    const [[seal, map], photo, logo] = await Promise.all([load(), image(data.photo), image(data.logo)]);
    if (turn !== canvas._afeicTurn) return;
    scale = scale || 1;
    canvas.width = W * scale; canvas.height = H * scale;
    const c = canvas.getContext('2d');
    c.scale(scale, scale);
    c.imageSmoothingQuality = 'high';
    c.textBaseline = 'alphabetic';
    const ok = data.status === 'approved';

    c.fillStyle = BLUE; c.fillRect(0, 0, W, H);
    if (map) c.drawImage(map, 0, 0, W, H);
    if (seal) { c.save(); c.beginPath(); c.arc(135, 119, 75, 0, 7); c.clip(); c.drawImage(seal, 60, 44, 150, 150); c.restore(); }
    c.fillStyle = '#fff'; font(c, 700, 37);
    c.fillText('ASSOCIATION OF FOREIGN EDUCATION', 236, 108);
    c.fillText('INDUSTRY CONSULTANTS', 236, 154);

    c.save();
    box(c, 60, 234, 960, 980, 34); c.clip();
    c.fillStyle = '#fff'; c.fillRect(60, 234, 960, 980);
    c.fillStyle = '#dfe6f7'; c.fillRect(60, 234, 470, 500);
    if (photo) {
      c.save(); c.beginPath(); c.rect(60, 234, 470, 500); c.clip(); cover(c, photo, 60, 234, 470, 500); c.restore();
    } else {
      c.fillStyle = '#a9b8de'; c.beginPath(); c.arc(295, 440, 88, 0, 7); c.fill();
      c.beginPath(); c.ellipse(295, 740, 180, 175, 0, Math.PI, 0); c.fill();
    }
    FIVE.forEach((f, i) => { c.fillStyle = f; c.fillRect(60 + i * 192, 734, 192, 10); });
    c.restore();

    c.strokeStyle = '#d5dcf0'; c.lineWidth = 2; box(c, 571, 271, 408, 118, 16); c.stroke();
    if (logo) contain(c, logo, 587, 281, 376, 98);
    else { c.fillStyle = GREY; font(c, 500, 28); c.textAlign = 'center'; c.fillText('Your company logo', 775, 340); c.textAlign = 'left'; }

    label(c, 'From', 570, 446);
    c.fillStyle = NAVY; fit(c, data.city || 'Your city', 570, 504, 410, 800, 60, 34, 1);
    c.strokeStyle = '#224db7'; c.lineWidth = 4; c.lineCap = 'round'; c.setLineDash([3, 13]);
    c.beginPath(); c.moveTo(580, 584); c.quadraticCurveTo(775, 508, 970, 584); c.stroke(); c.setLineDash([]);
    c.fillStyle = FIVE[0]; c.beginPath(); c.arc(580, 584, 9, 0, 7); c.fill();
    c.fillStyle = FIVE[3]; c.beginPath(); c.arc(970, 584, 9, 0, 7); c.fill();
    c.save(); c.translate(775, 546); c.rotate(Math.PI / 2); c.scale(1.9, 1.9); c.translate(-12, -12); c.fillStyle = BLUE;
    c.fill(new Path2D('M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z')); c.restore();
    label(c, 'To', 570, 634);
    c.fillStyle = NAVY; font(c, 800, 60); c.fillText('The world', 570, 692);

    label(c, 'Member', 104, 792);
    c.fillStyle = NAVY; fit(c, data.name || 'Your full name', 104, 862, 872, 800, 72, 42, 2);
    const mobile = data.mobile;
    label(c, 'Company', 104, 914);
    c.fillStyle = NAVY; fit(c, data.company || 'Your company', 104, 954, mobile ? 510 : 872, 700, 34, 25, 2);
    if (mobile) { label(c, 'Mobile', 660, 914); c.fillStyle = NAVY; fit(c, mobile, 660, 954, 316, 700, 34, 22, 1); }

    c.strokeStyle = '#b9c5e6'; c.lineWidth = 5; c.lineCap = 'round'; c.setLineDash([0, 10]);
    c.beginPath(); c.moveTo(102, 990); c.lineTo(978, 990); c.stroke(); c.setLineDash([]);
    c.fillStyle = BLUE;
    [60, 1020].forEach(x => { c.beginPath(); c.arc(x, 990, 24, 0, 7); c.fill(); });

    label(c, ok ? 'Membership ID' : 'Application ID', 104, 1036);
    c.fillStyle = BLUE; fit(c, ok ? data.membershipId : (data.applicationId || 'Given after you send'), 104, 1104, ok ? 640 : 860, 800, data.applicationId || ok ? 68 : 48, 34, 1);
    const tag = ok ? 'Verified member' : data.status === 'rejected' ? 'Not approved' : data.applicationId ? 'Pending verification' : 'Preview';
    font(c, 700, 25);
    const tw = c.measureText(tag).width + (ok ? 64 : 36);
    c.fillStyle = ok ? '#0a7a3c' : data.status === 'rejected' ? '#b3141b' : '#ffd500';
    box(c, 104, 1132, tw, 46, 8); c.fill();
    c.fillStyle = ok || data.status === 'rejected' ? '#fff' : '#3d3000';
    c.fillText(tag, ok ? 150 : 122, 1164);
    if (ok) { c.strokeStyle = '#fff'; c.lineWidth = 4; c.lineJoin = 'round'; c.beginPath(); c.moveTo(121, 1156); c.lineTo(128, 1163); c.lineTo(140, 1147); c.stroke(); }
    if (ok && data.verifyUrl) qr(c, data.verifyUrl, 784, 1012, 192);

    c.fillStyle = '#fff'; c.textAlign = 'center'; font(c, 800, 40);
    c.fillText('I AM A PROUD MEMBER OF AFEIC PAKISTAN', W / 2, 1282);
    c.fillStyle = '#d5dffa'; font(c, 500, 23); c.fillText(NAME, W / 2, 1318);
    c.textAlign = 'left';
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
