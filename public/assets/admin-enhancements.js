(() => {
  const root = document.documentElement;
  const key = 'warext-admin-theme';
  const saved = localStorage.getItem(key);
  if (saved === 'dark') root.dataset.adminTheme = 'dark';
  document.querySelectorAll('[data-admin-theme-toggle]').forEach((button) => {
    const update = () => {
      const dark = root.dataset.adminTheme === 'dark';
      button.setAttribute('aria-pressed', String(dark));
      button.textContent = dark ? 'Açık görünüm' : 'Koyu görünüm';
    };
    update();
    button.addEventListener('click', () => {
      const dark = root.dataset.adminTheme !== 'dark';
      if (dark) root.dataset.adminTheme = 'dark'; else delete root.dataset.adminTheme;
      localStorage.setItem(key, dark ? 'dark' : 'light');
      update();
      document.dispatchEvent(new Event('warext:admin-theme-changed'));
    });
  });

  document.querySelectorAll('[data-queue-placeholder-fields]').forEach((host) => {
    const form = host.closest('form');
    const template = form?.querySelector('[data-queue-template]');
    const payload = form?.querySelector('[data-queue-payload]');
    const username = form?.querySelector('[name="username"]');
    if (!form || !template || !payload) return;
    const sync = () => {
      host.replaceChildren();
      const fields = (template.selectedOptions[0]?.dataset.placeholders || '').split(',').map((x) => x.trim()).filter((x) => x && x !== 'username');
      const controls = new Map();
      fields.forEach((field) => {
        const label = document.createElement('label'); label.className = 'admin-form-field';
        const title = document.createElement('span'); title.textContent = field.replace(/[_-]+/g, ' ').replace(/\b\p{L}/gu, (x) => x.toLocaleUpperCase('tr-TR'));
        const input = document.createElement('input'); input.autocomplete = 'off'; input.dataset.payloadField = field;
        label.append(title, input); host.append(label); controls.set(field, input);
        input.addEventListener('input', updatePayload);
      });
      function updatePayload() {
        const data = {};
        if (username?.value) data.username = username.value.trim();
        controls.forEach((input, field) => { if (input.value.trim()) data[field] = input.value.trim(); });
        payload.value = JSON.stringify(data);
        payload.required = false;
      }
      username?.addEventListener('input', updatePayload);
      updatePayload();
    };
    template.addEventListener('change', sync); sync();
  });

  document.querySelectorAll('[data-export-csv]').forEach((button) => button.addEventListener('click', () => {
    const table = document.querySelector(button.dataset.exportCsv);
    if (!table) return;
    const rows = [...table.querySelectorAll('tr')].map((row) => [...row.querySelectorAll('th,td')].map((cell) => `"${cell.innerText.trim().replaceAll('"', '""')}"`).join(','));
    const blob = new Blob(['\ufeff' + rows.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const link = document.createElement('a'); link.href = URL.createObjectURL(blob); link.download = button.dataset.filename || 'warext-export.csv'; link.click(); URL.revokeObjectURL(link.href);
  }));

  document.querySelectorAll('[data-orders-from], [data-orders-to]').forEach((input) => input.addEventListener('change', () => {
    const wrap = input.closest('[data-orders-filter]');
    const from = wrap?.querySelector('[data-orders-from]')?.value || '';
    const to = wrap?.querySelector('[data-orders-to]')?.value || '';
    wrap?.querySelectorAll('.admin-crud-table tbody tr').forEach((row) => {
      const raw = row.innerText.match(/\b\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2})?/);
      const day = raw ? raw[0].slice(0, 10) : '';
      row.hidden = Boolean(day && ((from && day < from) || (to && day > to)));
    });
  }));

  document.querySelectorAll('[data-market-controls]').forEach((controls) => {
    const search = controls.querySelector('[data-market-search]');
    const sort = controls.querySelector('[data-market-sort]');
    const grid = document.querySelector(controls.dataset.marketControls);
    const cards = [...(grid?.querySelectorAll('[data-market-listing]') || [])];
    const apply = () => {
      const query = (search?.value || '').trim().toLocaleLowerCase('tr-TR');
      cards.forEach((card) => { card.hidden = !card.innerText.toLocaleLowerCase('tr-TR').includes(query); });
      if (sort?.value) cards.sort((a, b) => (Number(a.dataset.price || 0) - Number(b.dataset.price || 0)) * (sort.value === 'price-desc' ? -1 : 1));
      cards.forEach((card) => grid?.append(card));
    };
    search?.addEventListener('input', apply); sort?.addEventListener('change', apply);
  });
})();

(()=>{const slug=v=>v.toLocaleLowerCase('tr').replace(/ı/g,'i').replace(/ğ/g,'g').replace(/ü/g,'u').replace(/ş/g,'s').replace(/ö/g,'o').replace(/ç/g,'c').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');document.querySelectorAll('form[action="/admin/content/categories/save"]').forEach(form=>{const name=form.querySelector('[name="name"]'),path=form.querySelector('[name="slug"]');if(!name||!path)return;name.addEventListener('input',()=>{if(!form.querySelector('[name="id"]'))path.value=slug(name.value)});form.addEventListener('submit',()=>{if(!path.value.trim())path.value=slug(name.value)})})})();

// Collapsible admin sidebar state + search auto-expand
(() => {
  'use strict';
  const storageKey = 'warext-admin-nav-open';
  const readOpen = () => {
    try { const raw = JSON.parse(localStorage.getItem(storageKey) || '[]'); return Array.isArray(raw) ? raw : []; } catch (_) { return []; }
  };
  const writeOpen = (keys) => { try { localStorage.setItem(storageKey, JSON.stringify(keys)); } catch (_) {} };
  const accordions = [...document.querySelectorAll('[data-admin-accordion]')];
  if (!accordions.length) return;
  const saved = new Set(readOpen());
  accordions.forEach((el) => {
    const key = el.dataset.adminAccordion || '';
    if (el.dataset.hasActive === '1' || saved.has(key)) el.open = true;
    el.addEventListener('toggle', () => {
      const current = new Set(readOpen());
      if (el.open) current.add(key); else current.delete(key);
      writeOpen([...current]);
    });
  });
  const search = document.querySelector('[data-admin-nav-search]');
  if (search) {
    search.addEventListener('input', () => {
      const q = search.value.trim().toLocaleLowerCase('tr-TR');
      accordions.forEach((el) => {
        if (!q) {
          el.hidden = false;
          el.querySelectorAll('[data-admin-nav-item]').forEach((a) => { a.hidden = false; });
          el.open = el.dataset.hasActive === '1' || new Set(readOpen()).has(el.dataset.adminAccordion || '');
          return;
        }
        const label = (el.querySelector('.admin-nav-accordion__label')?.textContent || '').toLocaleLowerCase('tr-TR');
        let anyMatch = label.includes(q);
        el.querySelectorAll('[data-admin-nav-item]').forEach((a) => {
          const hit = anyMatch || (a.textContent || '').toLocaleLowerCase('tr-TR').includes(q);
          a.hidden = !hit;
          if (hit) anyMatch = true;
        });
        el.hidden = !anyMatch;
        if (anyMatch) el.open = true;
      });
    });
  }
})();
