/* Decorate the existing five WaterWise inputs without modifying their IDs or submit logic. */
(() => {
  function setup() {
    const form = document.getElementById('waterCalculator');
    if (!form) return;
    const labels = {shower:'🚿',tap:'🚰',toilet:'🚽',laundry:'🧺',dishes:'🍽️'};
    for (const [id, icon] of Object.entries(labels)) {
      const input = form.querySelector(`#${id}`);
      const group = input?.closest('.form-group');
      const label = group?.querySelector(`label[for="${id}"]`);
      if (!input || !group || group.querySelector('.ww-input-row')) continue;
      if (label) {
        label.dataset.waterIcon = icon;
        // Remove only the initial emoji if one is present to avoid duplicates.
        const textNodes = [...label.childNodes].filter(n => n.nodeType === Node.TEXT_NODE);
        for (const node of textNodes) node.textContent = node.textContent.replace(/^\s*[🚿🚰🚽🧺🍽️]\s*/u, '');
      }
      const row = document.createElement('div');
      row.className = 'ww-input-row';
      const minus = makeButton('−', `تقليل ${id}`, -1);
      const plus = makeButton('+', `زيادة ${id}`, 1);
      input.before(row);
      row.append(minus, input, plus);
      function makeButton(txt, aria, delta) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ww-stepper';
        btn.textContent = txt;
        btn.setAttribute('aria-label', aria);
        btn.addEventListener('click', () => {
          const step = Number(input.step) > 0 ? Number(input.step) : 1;
          const min = input.min !== '' ? Number(input.min) : 0;
          const max = input.max !== '' ? Number(input.max) : Infinity;
          const current = Number(input.value) || 0;
          input.value = String(Math.min(max, Math.max(min, current + delta * step)));
          input.dispatchEvent(new Event('input', {bubbles:true}));
          input.dispatchEvent(new Event('change', {bubbles:true}));
        });
        return btn;
      }
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup);
  else setup();
})();
