(function () {
  'use strict';
  const draw = c => { if (!c.dataset.drawn) { c.dataset.drawn = 1; window.AFEICCard.draw(c, JSON.parse(c.dataset.card)); } };
  const open = box => { box.showModal(); box.querySelectorAll('[data-card]').forEach(draw); };
  // Cards inside a closed window are drawn when it opens.
  document.querySelectorAll('[data-card]').forEach(c => { if (!c.closest('dialog')) draw(c); });
  document.querySelectorAll('dialog[data-now]').forEach(open);

  const copyText = (button, text) => {
    const done = () => { const was = button.textContent; button.textContent = 'Copied'; setTimeout(() => { button.textContent = was; }, 1800); };
    (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(done, () => { prompt('Copy this:', text); });
  };

  document.addEventListener('click', async e => {
    const ask = e.target.closest('[data-confirm]');
    if (ask && !confirm(ask.dataset.confirm)) return e.preventDefault();
    const show = e.target.closest('[data-open]');
    if (show) open(document.getElementById(show.dataset.open));
    if (e.target.closest('[data-close]')) e.target.closest('dialog').close();
    const copy = e.target.closest('[data-copy]');
    if (copy) { const area = document.querySelector(copy.dataset.copy); area.select(); copyText(copy, area.value); }
    const link = e.target.closest('[data-copy-text]');
    if (link) copyText(link, link.dataset.copyText);
    const save = e.target.closest('[data-download]');
    if (save) {
      save.disabled = true;
      const file = await window.AFEICCard.file(JSON.parse(save.closest('div,aside').querySelector('[data-card]').dataset.card), 'png');
      const a = document.createElement('a');
      a.href = URL.createObjectURL(file); a.download = file.name; a.click();
      save.disabled = false;
    }
  });

  // Adding a member: the card is drawn while the form is filled, and one press sends once.
  const canvas = document.getElementById('afeic-add-card');
  if (!canvas) return;
  const form = document.querySelector('form.afeic-edit'), card = {};
  const image = file => new Promise(done => {
    if (!file) return done(null);
    const img = new Image();
    img.onload = () => done(img); img.onerror = () => done(null);
    img.src = URL.createObjectURL(file);
  });
  const fill = async e => {
    const f = form.elements;
    Object.assign(card, { name: f.full_name.value.trim(), company: f.company.value.trim(), city: f.city.value.trim(), mobile: window.AFEIC_CARD.showMobile ? f.mobile.value.trim() : '' });
    if (e && e.target.type === 'file') card[e.target.name] = await image(e.target.files[0]);
    window.AFEICCard.draw(canvas, card);
  };
  form.addEventListener('input', fill); fill();
  form.addEventListener('submit', () => { const b = form.querySelector('.button-hero'); b.disabled = true; b.textContent = 'Saving...'; });
})();
