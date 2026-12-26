/* AFEIC member portal: registration steps, live card, private card page and ID check. */
(function () {
  'use strict';
  const cfg = window.AFEIC_PORTAL, Card = window.AFEICCard;
  const $ = (root, sel) => root.querySelector(sel), $$ = (root, sel) => [...root.querySelectorAll(sel)];
  const touch = matchMedia('(pointer:coarse)').matches;

  const wait = ms => new Promise(done => setTimeout(done, ms));

  /* Tries again when the connection drops. Every call here is safe to repeat. */
  async function post(path, body) {
    const form = body instanceof FormData;
    let reply, json;
    for (let left = 3; ; left--) {
      const stop = new AbortController(), timer = setTimeout(() => stop.abort(), form ? 90000 : 9000);
      try {
        reply = await fetch(cfg.api + path, { method: 'POST', credentials: 'omit', signal: stop.signal, headers: form ? {} : { 'Content-Type': 'application/json' }, body: form ? body : JSON.stringify(body || {}) });
        json = await reply.json();
        break;
      } catch (e) {
        if (!left) throw new Error('No connection to the website. Check your internet and try again.');
      } finally { clearTimeout(timer); }
      await wait(1000);
    }
    if (!reply.ok) throw Object.assign(new Error(json.message || 'Something went wrong. Please try again.'), { code: json.code, field: json.data && json.data.field });
    return json;
  }

  function readImage(file) {
    return new Promise((resolve, reject) => {
      if (!/^image\/(jpeg|png)$/.test(file.type)) return reject(new Error('Please choose a JPG, JPEG or PNG image.'));
      if (file.size > 25 * 1048576) return reject(new Error('This image is too large. Please choose one under 25 MB.'));
      const img = new Image(), url = URL.createObjectURL(file);
      img.onload = () => { URL.revokeObjectURL(url); resolve(img); };
      img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('We could not open this image. Please choose another one.')); };
      img.src = url;
    });
  }

  /* Reduces an image in the browser so uploads work on slow mobile data. */
  function shrink(img, max) {
    const s = Math.min(1, max / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement('canvas');
    c.width = Math.round(img.naturalWidth * s); c.height = Math.round(img.naturalHeight * s);
    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
    return c;
  }
  const toBlob = (canvas, type) => new Promise(r => canvas.toBlob(r, type, 0.9));

  function showError(root, field, message) {
    const box = $(root, '[data-field="' + field + '"]');
    if (!box) return false;
    box.classList.toggle('is-bad', !!message);
    $(box, '.afeic-error').textContent = message || '';
    const input = $(box, 'input');
    if (input) input.toggleAttribute('aria-invalid', !!message);
    return true;
  }

  /* How many digits this number may have, by how it starts. */
  function mobileMax(d, plus) {
    if (/^0092/.test(d)) return 14;
    if (/^00/.test(d)) return 17;
    if (/^92/.test(d)) return 12;
    if (plus) return 15;
    return d[0] === '0' ? 11 : d[0] === '3' ? 10 : 15;
  }
  /* Keeps only a phone number, and stops at its full length. */
  function mobileClean(value) {
    const plus = /^\s*\+/.test(value), max = mobileMax(value.replace(/\D/g, ''), plus);
    let n = 0;
    return (plus ? '+' : '') + [...value].filter(ch => ch === ' ' || (/[0-9]/.test(ch) && ++n <= max)).join('').replace(/ {2,}/g, ' ').trimStart();
  }
  function mobileOk(value) {
    const plus = /^\s*\+/.test(value), d = value.replace(/\D/g, '').replace(/^00/, '');
    if (/^92/.test(d)) return /^923\d{9}$/.test(d);
    if (!plus && /^0?3\d{9}$/.test(d)) return true;
    return d[0] !== '0' && d.length >= (plus ? 9 : 11) && d.length <= 15;
  }

  function checkText(root, rules) {
    let first = null;
    rules.forEach(([name, message, test]) => {
      const input = $(root, '[name="' + name + '"]'), ok = (test || (v => v.trim().length > 1))(input.value);
      showError(root, name, ok ? '' : message);
      if (!ok) first = first || input;
    });
    if (first) first.focus();
    return !first;
  }

  const PAYMENT = [
    ['paid_amount', 'Enter the amount you paid.', v => parseFloat(v.replace(/[^\d.]/g, '')) > 0],
    ['paid_on', 'Enter the date you paid.', v => !!v],
    ['txn_id', 'Enter the transaction ID.', v => v.trim().length > 3],
    ['payer', 'Enter the name on the sending account.']
  ];

  /* Receipt picker, used in the first form and when payment is sent again. */
  function receiptField(root) {
    const input = $(root, '[name="receipt_file"]'), name = $(input.parentNode, '[data-name]');
    const state = { blob: null };
    input.addEventListener('change', async () => {
      const file = input.files[0];
      if (!file) return;
      try {
        state.blob = await toBlob(shrink(await readImage(file), 1800), 'image/jpeg');
        name.textContent = file.name;
        showError(root, 'receipt', '');
      } catch (e) { state.blob = null; name.textContent = 'Choose screenshot (JPG or PNG)'; showError(root, 'receipt', e.message); }
    });
    return state;
  }

  function checkPayment(root, receipt) {
    const ok = checkText(root, PAYMENT);
    showError(root, 'receipt', receipt.blob ? '' : 'Add the payment screenshot.');
    if (ok && !receipt.blob) $(root, '[name="receipt_file"]').focus();
    return ok && !!receipt.blob;
  }

  function addPayment(data, root, receipt) {
    PAYMENT.forEach(([n]) => data.append(n, $(root, '[name="' + n + '"]').value));
    data.append('receipt', receipt.blob, 'receipt.jpg');
  }

  function showAccounts(root, info) {
    $$(root, '[data-account]').forEach(box => {
      box.textContent = '';
      const title = document.createElement('b'), text = document.createElement('p');
      title.textContent = info.fee ? 'Pay Rs. ' + info.fee.replace(/^\s*(rs\.?|pkr)\s*/i, '').replace(/^\d{4,}/, n => Number(n).toLocaleString('en')) : 'Pay the membership fee';
      text.textContent = info.accounts || 'Please ask the AFEIC office for the account details.';
      box.append(title, text);
    });
  }

  function initApp(app) {
    const form = $(app, '.afeic-form'), result = $(app, '.afeic-result'), canvas = $(app, '.afeic-card');
    const card = { status: '', name: '', company: '', city: '', mobile: '', photo: null, logo: null };
    const files = { photo: null, logo: null };
    const receipt = receiptField(form);
    const today = new Date(Date.now() - new Date().getTimezoneOffset() * 6e4).toISOString().slice(0, 10);
    $$(app, '[name="paid_on"]').forEach(i => { i.max = today; });
    let step = 1, ticket = '', timer;
    // Marks this one form, so sending it twice never makes two applications.
    const once = [...crypto.getRandomValues(new Uint8Array(16))].map(b => b.toString(16).padStart(2, '0')).join('');

    const redraw = () => { clearTimeout(timer); timer = setTimeout(() => Card.draw(canvas, card), 80); };
    redraw();
    if (window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode()) return;

    /* ----- Steps ----- */
    const alertBox = $(form, '.afeic-alert');
    function go(n, focus) {
      step = n; app.dataset.now = n; alertBox.hidden = true;
      $$(form, '[data-step]').forEach(f => { f.hidden = +f.dataset.step !== n; });
      $$(form, '.afeic-steps li').forEach((li, i) => {
        li.classList.toggle('is-done', i + 1 < n);
        if (i + 1 === n) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
      });
      $(form, '[data-back]').hidden = n === 1;
      $(form, '[data-next]').hidden = n === 4;
      $(form, '[type="submit"]').hidden = n !== 4;
      if (n === 4) summary();
      if (focus) { $(form, '[data-step="' + n + '"] legend').focus({ preventScroll: true }); form.scrollIntoView({ block: 'start' }); }
    }

    const fee = () => (form.elements.fee_status.value);
    function valid(n) {
      if (n === 1) return checkText(form, [
        ['full_name', 'Enter your full name.', v => v.trim().length > 2], ['company', 'Enter your company name.'], ['city', 'Enter your city.'],
        ['mobile', 'Enter a correct number, like +92 300 1234567. It has 10 digits after +92.', mobileOk], ['email', 'Enter a correct email address, like name@example.com.', v => /^\S+@\S+\.\S{2,}$/.test(v.trim())]]);
      if (n === 2) {
        showError(form, 'photo', files.photo ? '' : 'Add your photo.');
        showError(form, 'logo', files.logo ? '' : 'Add your company logo.');
        return !!(files.photo && files.logo);
      }
      if (n === 3) {
        showError(form, 'fee_status', fee() ? '' : 'Choose Yes or No.');
        if (!fee()) return false;
        if (fee() === 'unpaid') return checkPayment(form, receipt);
        const ticked = form.elements.declare.checked;
        showError(form, 'declare', ticked ? '' : 'Tick this box to continue.');
        return ticked;
      }
      return true;
    }

    function summary() {
      const e = form.elements, rows = [['Full name', e.full_name.value], ['Company', e.company.value], ['City', e.city.value], ['Mobile', e.mobile.value], ['Email', e.email.value]];
      if (fee() === 'paid') rows.push(['Membership fee', 'Already paid']);
      else rows.push(['Membership fee', 'Rs. ' + e.paid_amount.value], ['Transaction ID', e.txn_id.value]);
      const list = $(form, '.afeic-summary');
      list.textContent = '';
      rows.forEach(([k, v]) => {
        const div = document.createElement('div'), dt = document.createElement('dt'), dd = document.createElement('dd');
        dt.textContent = k; dd.textContent = v; div.append(dt, dd); list.append(div);
      });
    }

    $(form, '[data-next]').addEventListener('click', () => { if (valid(step)) go(step + 1, true); });
    $(form, '[data-back]').addEventListener('click', () => go(step - 1, true));
    form.addEventListener('input', e => {
      if (e.target.name === 'mobile') {
        const clean = mobileClean(e.target.value);
        if (clean !== e.target.value) e.target.value = clean;
      }
      const map = { full_name: 'name', company: 'company', city: 'city', mobile: 'mobile' }, key = map[e.target.name];
      if (key && (key !== 'mobile' || window.AFEIC_CARD.showMobile)) { card[key] = e.target.value.trim(); redraw(); }
      if (e.target.closest('.is-bad') && e.target.type !== 'file') showError(form, e.target.closest('[data-field]').dataset.field, '');
    });
    form.addEventListener('change', e => {
      if (e.target.name === 'fee_status') $$(form, '[data-when]').forEach(d => { d.hidden = d.dataset.when !== fee(); });
    });

    /* ----- Photo with drag and zoom ----- */
    const crop = $(form, '.afeic-crop'), view = $(crop, 'canvas'), zoom = $(crop, '[data-zoom]');
    let photo = null, px = 0, py = 0;
    function paint() {
      if (!photo) return;
      const out = files.photo || (files.photo = Object.assign(document.createElement('canvas'), { width: 940, height: 1000 }));
      const s = Math.max(940 / photo.naturalWidth, 1000 / photo.naturalHeight) * zoom.value, w = photo.naturalWidth * s, h = photo.naturalHeight * s;
      const mx = (w - 940) / 2, my = (h - 1000) / 2;
      px = Math.max(-mx, Math.min(mx, px)); py = Math.max(-my, Math.min(my, py));
      const c = out.getContext('2d');
      c.fillStyle = '#fff'; c.fillRect(0, 0, 940, 1000);
      c.imageSmoothingQuality = 'high';
      c.drawImage(photo, 470 - w / 2 + px, 500 - h / 2 + py, w, h);
      view.getContext('2d').drawImage(out, 0, 0, 470, 500);
      card.photo = out; redraw();
    }
    function usePhoto(img) {
      photo = img; files.photo = null; zoom.value = 1; px = 0;
      // Faces are usually near the top of tall photos.
      py = 1e6; crop.hidden = false; showError(form, 'photo', ''); paint();
    }
    ['photo_file', 'photo_camera'].forEach(n => $(form, '[name="' + n + '"]').addEventListener('change', async e => {
      const file = e.target.files[0]; e.target.value = '';
      if (file) try { usePhoto(await readImage(file)); } catch (err) { showError(form, 'photo', err.message); }
    }));
    zoom.addEventListener('input', paint);
    let drag = null;
    view.addEventListener('pointerdown', e => { drag = [e.clientX, e.clientY]; view.setPointerCapture(e.pointerId); });
    view.addEventListener('pointermove', e => {
      if (!drag) return;
      const k = 940 / view.clientWidth;
      px += (e.clientX - drag[0]) * k; py += (e.clientY - drag[1]) * k; drag = [e.clientX, e.clientY]; paint();
    });
    ['pointerup', 'pointercancel'].forEach(t => view.addEventListener(t, () => { drag = null; }));
    view.addEventListener('keydown', e => {
      const move = { ArrowLeft: [-20, 0], ArrowRight: [20, 0], ArrowUp: [0, -20], ArrowDown: [0, 20] }[e.key];
      if (move) { e.preventDefault(); px += move[0]; py += move[1]; paint(); }
    });

    /* Phones open their own camera app. Computers use the webcam window. */
    const cam = $(app, '.afeic-cam'), video = $(cam, 'video');
    let stream = null;
    const closeCam = () => { if (stream) stream.getTracks().forEach(t => t.stop()); stream = null; if (cam.open) cam.close(); };
    if (!touch && navigator.mediaDevices && cam.showModal) {
      $(form, '[data-camera]').addEventListener('click', async e => {
        e.preventDefault();
        try {
          stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 } } });
          video.srcObject = stream; cam.showModal(); await video.play();
        } catch (err) { closeCam(); showError(form, 'photo', 'We could not open the camera. Allow camera access or upload a photo.'); }
      });
      cam.addEventListener('close', closeCam);
      $(cam, '[data-cam-close]').addEventListener('click', closeCam);
      $(cam, '[data-cam-shot]').addEventListener('click', async () => {
        if (!video.videoWidth) return;
        const c = document.createElement('canvas'); c.width = video.videoWidth; c.height = video.videoHeight;
        c.getContext('2d').drawImage(video, 0, 0);
        const blob = await toBlob(c, 'image/jpeg');
        closeCam(); usePhoto(await readImage(blob));
      });
    }

    $(form, '[name="logo_file"]').addEventListener('change', async e => {
      const file = e.target.files[0]; e.target.value = '';
      if (!file) return;
      try {
        files.logo = shrink(await readImage(file), 1000);
        const preview = $(form, '.afeic-logo-preview');
        preview.src = files.logo.toDataURL(); preview.hidden = false;
        card.logo = files.logo; showError(form, 'logo', ''); redraw();
      } catch (err) { showError(form, 'logo', err.message); }
    });

    /* A ticket is accepted a few seconds after it is given. */
    async function fresh() { ticket = (await post('ticket')).ticket; await wait(3500); }

    /* ----- Send ----- */
    let sending = false;
    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (step < 4) { $(form, '[data-next]').click(); return; }
      if (sending) return;
      for (const n of [1, 2, 3]) if (!valid(n)) { go(n, true); valid(n); return; }
      const button = $(form, '[type="submit"]'), text = button.textContent;
      sending = true; button.disabled = true; button.textContent = 'Sending...'; alertBox.hidden = true;
      try {
        const data = new FormData();
        ['full_name', 'company', 'city', 'mobile', 'email', 'website'].forEach(n => data.append(n, form.elements[n].value));
        data.append('fee_status', fee()); data.append('once', once);
        data.append('photo', await toBlob(files.photo, 'image/jpeg'), 'photo.jpg');
        data.append('logo', await toBlob(files.logo, 'image/png'), 'logo.png');
        if (fee() === 'paid') data.append('declare', '1'); else addPayment(data, form, receipt);
        if (!ticket) await fresh();
        let reply;
        try {
          data.set('ticket', ticket);
          reply = await post('register', data);
        } catch (err) {
          if (err.code !== 'afeic_ticket') throw err;
          await fresh();
          data.set('ticket', ticket);
          reply = await post('register', data);
        }
        history.replaceState(null, '', '#card=' + reply.token);
        showCard(reply.card, reply.token);
      } catch (err) {
        const box = err.field && $(form, '[data-field="' + err.field + '"]');
        if (box) { go(+box.closest('[data-step]').dataset.step, true); showError(form, err.field, err.message); }
        else { alertBox.textContent = err.message; alertBox.hidden = false; }
      } finally { sending = false; button.disabled = false; button.textContent = text; }
    });

    /* ----- The member's own card page ----- */
    let current = null, token = '';
    const again = $(result, '[data-again]'), againReceipt = receiptField(again);

    function showCard(data, key) {
      clearTimeout(timer); current = data; token = key; app.dataset.now = 'done';
      form.hidden = true; result.hidden = false;
      const ok = data.status === 'approved', no = data.status === 'rejected';
      $(result, '[data-title]').textContent = ok ? 'Your member card is ready' : no ? 'Your application needs a correction' : 'Application received';
      $(result, '[data-text]').textContent = ok ? 'Your Membership ID is ' + data.membershipId + '. Download your card or share it.'
        : no ? 'Reason from the AFEIC office: ' + data.reason
        : 'Your application number is ' + data.applicationId + '. The AFEIC office will check your fee and then approve your card.';
      $(result, '[data-approved]').hidden = !ok;
      again.hidden = !no;
      $(result, '[data-keep]').hidden = false;
      const office = $(result, '[data-office]');
      office.hidden = ok || !data.officeChat; if (data.officeChat) office.href = data.officeChat;
      canvas.setAttribute('aria-label', 'Membership card of ' + data.name + ', ' + (data.membershipId || data.applicationId));
      Card.draw(canvas, data);
      $(result, '[data-title]').focus({ preventScroll: true });
      app.scrollIntoView({ block: 'start' });
    }

    async function openFromLink() {
      const m = location.hash.match(/^#card=([\w-]+)$/);
      if (!m) return false;
      form.hidden = true;
      try { showCard(await post('card', { token: m[1] }), m[1]); }
      catch (e) { form.hidden = false; go(1); alertBox.textContent = e.message; alertBox.hidden = false; }
      return true;
    }

    again.addEventListener('submit', async e => {
      e.preventDefault();
      if (!checkPayment(again, againReceipt)) return;
      const box = $(again, '.afeic-alert'), button = $(again, '[type="submit"]');
      box.hidden = true; button.disabled = true;
      try {
        const data = new FormData();
        data.append('token', token); addPayment(data, again, againReceipt);
        showCard(await post('resubmit', data).catch(async err => {
          // The first try may have arrived although its answer was lost.
          const now = err.code === 'afeic_state' && await post('card', { token });
          if (now && now.status === 'pending') return now;
          throw err;
        }), token);
      } catch (err) { if (!showError(again, err.field, err.message)) { box.textContent = err.message; box.hidden = false; } }
      finally { button.disabled = false; }
    });

    const note = text => { $(result, '[data-share-note]').textContent = text; };
    function download(file) {
      const a = document.createElement('a');
      a.href = URL.createObjectURL(file); a.download = file.name; document.body.append(a); a.click(); a.remove();
      setTimeout(() => URL.revokeObjectURL(a.href), 60000);
    }
    /* Phones can hand the picture itself to any app. */
    async function shareFile(file) {
      if (!touch || !navigator.canShare || !navigator.canShare({ files: [file] })) return false;
      try { await navigator.share({ files: [file], text: 'I am a proud member of AFEIC Pakistan. ' + current.verifyUrl }); return true; }
      catch (e) { return e.name === 'AbortError'; }
    }
    result.addEventListener('click', async e => {
      const button = e.target.closest('[data-do]');
      if (!button) return;
      const what = button.dataset.do;
      if (what === 'copy') {
        const link = cfg.page + '#card=' + token;
        try { await navigator.clipboard.writeText(link); button.textContent = 'Link copied'; } catch (err) { prompt('Copy your card link:', link); }
        return;
      }
      button.disabled = true; note('');
      try {
        const file = await Card.file(current, what === 'png' ? 'png' : 'jpg');
        if (what === 'png' || what === 'jpg') { download(file); note('Your card has been downloaded.'); return; }
        if (await shareFile(file)) { if (what === 'gallery') note('In the menu, choose "Save Image" or your gallery app.'); return; }
        download(file);
        if (what === 'gallery') { note('Your card has been saved to your downloads.'); return; }
        const url = encodeURIComponent(current.verifyUrl);
        window.open({
          whatsapp: 'https://wa.me/?text=' + encodeURIComponent('I am a proud member of AFEIC Pakistan. Check my membership: ') + url,
          facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + url,
          linkedin: 'https://www.linkedin.com/sharing/share-offsite/?url=' + url
        }[what], '_blank', 'noopener');
        note('Your card picture has been downloaded. Add it to your post.');
      } catch (err) { note('We could not make the picture. Please try again.'); }
      finally { button.disabled = false; }
    });

    go(1);
    openFromLink();
    addEventListener('hashchange', openFromLink);
    post('ticket').then(info => {
      ticket = info.ticket; showAccounts(app, info);
      if (!info.open && !location.hash.startsWith('#card=')) {
        form.hidden = true; result.hidden = false;
        $(result, '[data-title]').textContent = 'Registration is closed at the moment';
        $(result, '[data-text]').textContent = 'Please contact the AFEIC office for more information.';
      }
    }).catch(() => {});
  }

  function initVerify(root) {
    const form = $(root, 'form'), input = form.elements.id, box = $(root, '.afeic-verify__result');
    const line = (tag, text, cls) => { const n = document.createElement(tag); n.textContent = text; if (cls) n.className = cls; return n; };
    async function check(code) {
      box.className = 'afeic-verify__result'; box.textContent = 'Checking...';
      try {
        const r = await post('verify', { id: input.value, c: code || '' });
        box.textContent = '';
        box.classList.add(r.found ? 'is-ok' : 'is-no');
        if (r.photo) { const img = new Image(); img.src = r.photo; img.alt = 'Photo of ' + r.name; box.append(img); }
        if (r.found) box.append(line('span', 'Verified member', 'tag'), line('b', r.name), line('p', r.company + ', ' + r.city), line('p', r.id + ', member since ' + r.since));
        else box.append(line('b', 'No verified member has this ID'), line('p', 'Check the ID on the card and try again.'));
      } catch (e) { box.classList.add('is-no'); box.textContent = e.message; }
    }
    form.addEventListener('submit', e => { e.preventDefault(); check(); });
    const query = new URLSearchParams(location.search), id = query.get('verify');
    if (id) {
      document.documentElement.classList.add('afeic-scan');
      input.value = id; check(query.get('c'));
      root.scrollIntoView({ block: 'nearest' });
    }
  }

  function boot(scope) {
    $$(scope, '[data-afeic]').forEach(el => {
      if (el._afeic) return;
      el._afeic = true;
      (el.dataset.afeic === 'app' ? initApp : initVerify)(el);
    });
  }
  const start = () => {
    boot(document);
    if (window.elementorFrontend && elementorFrontend.hooks) ['afeic-registration', 'afeic-verify'].forEach(n => elementorFrontend.hooks.addAction('frontend/element_ready/' + n + '.default', el => boot(el[0])));
  };
  window.addEventListener('elementor/frontend/init', start);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
