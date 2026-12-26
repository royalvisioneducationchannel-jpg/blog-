(function () {
  'use strict';
  document.querySelectorAll('[data-card]').forEach(c => window.AFEICCard.draw(c, JSON.parse(c.dataset.card)));
  document.addEventListener('click', e => {
    const ask = e.target.closest('[data-confirm]');
    if (ask && !confirm(ask.dataset.confirm)) e.preventDefault();
    const copy = e.target.closest('[data-copy]');
    if (copy) {
      const area = document.querySelector(copy.dataset.copy);
      area.select();
      navigator.clipboard.writeText(area.value).then(() => { copy.textContent = 'Copied'; }, () => document.execCommand('copy'));
    }
  });
})();
