(() => {
  const root = document.documentElement;
  root.dataset.adminTheme = 'dark';
  try { localStorage.setItem('warext-admin-theme', 'dark'); } catch (_) {}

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
    const emptyMsg = document.querySelector('[data-admin-nav-empty]');
    const topGroups = [...document.querySelectorAll('.admin-v3-nav > [data-admin-nav-group]')];
    const standalone = [...document.querySelectorAll('.admin-v3-nav > a[data-admin-nav-item]')];
    const filterAcc = (acc, parentMatched, q) => {
      const label = (acc.querySelector(':scope > .admin-nav-accordion__summary > .admin-nav-accordion__label')?.textContent || '').toLocaleLowerCase('tr-TR');
      const selfMatch = parentMatched || label.includes(q);
      let anyChildMatch = false;
      const box = acc.querySelector(':scope > .admin-nav-accordion__items');
      if (box) {
        [...box.children].forEach((child) => {
          if (child.matches('[data-admin-accordion]')) {
            if (filterAcc(child, selfMatch, q)) anyChildMatch = true;
          } else if (child.matches('[data-admin-nav-item]')) {
            const hit = selfMatch || (child.textContent || '').toLocaleLowerCase('tr-TR').includes(q);
            child.hidden = !hit;
            if (hit) anyChildMatch = true;
          }
        });
      }
      const matched = selfMatch || anyChildMatch;
      acc.hidden = !matched;
      if (matched) acc.open = true;
      return matched;
    };
    search.addEventListener('input', () => {
      const q = search.value.trim().toLocaleLowerCase('tr-TR');
      const currentSaved = new Set(readOpen());
      if (!q) {
        accordions.forEach((el) => {
          el.hidden = false;
          el.open = el.dataset.hasActive === '1' || currentSaved.has(el.dataset.adminAccordion || '');
        });
        document.querySelectorAll('.admin-v3-nav [data-admin-nav-item]').forEach((a) => { a.hidden = false; });
        if (emptyMsg) emptyMsg.hidden = true;
        return;
      }
      let anyVisible = false;
      topGroups.forEach((el) => { if (filterAcc(el, false, q)) anyVisible = true; });
      standalone.forEach((a) => {
        const hit = (a.textContent || '').toLocaleLowerCase('tr-TR').includes(q);
        a.hidden = !hit;
        if (hit) anyVisible = true;
      });
      if (emptyMsg) emptyMsg.hidden = anyVisible;
    });
  }
})();

// Categorized System Settings tabs & search integration
(() => {
  'use strict';
  const root = document.querySelector('[data-settings-tabs]');
  if (!root) return;
  const tabs = [...root.querySelectorAll('[data-settings-tab]')];
  const panels = [...root.querySelectorAll('[data-settings-panel]')];
  const searchInput = document.querySelector('[data-admin-settings-search]');
  const resultsEl = document.querySelector('[data-admin-settings-results]');
  let activeKey = root.dataset.activeTab || tabs[0]?.dataset.settingsTab || '';

  const applyActiveTab = () => {
    tabs.forEach((btn) => {
      const isCurrent = btn.dataset.settingsTab === activeKey;
      btn.classList.toggle('is-active', isCurrent);
      btn.setAttribute('aria-selected', isCurrent ? 'true' : 'false');
    });
    panels.forEach((panel) => {
      const isCurrent = panel.dataset.settingsPanel === activeKey;
      panel.hidden = !isCurrent;
      panel.querySelectorAll('.admin-form-field, .admin-media-field-group').forEach((f) => { f.hidden = false; });
    });
  };

  tabs.forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.dataset.settingsTab || '';
      if (!key) return;
      activeKey = key;
      root.dataset.activeTab = key;
      if (searchInput && searchInput.value.trim() !== '') {
        searchInput.value = '';
        if (resultsEl) resultsEl.textContent = 'Soldaki listeden kategori seçebilir veya tüm ayarlarda arama yapabilirsiniz.';
      }
      applyActiveTab();
      try {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', key);
        window.history.replaceState({}, '', url.toString());
      } catch (_) {}
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', () => {
      setTimeout(() => {
        const q = searchInput.value.trim().toLocaleLowerCase('tr-TR');
        if (q === '') {
          applyActiveTab();
          return;
        }
        panels.forEach((panel) => {
          const heading = (panel.querySelector('.admin-settings-panel__head')?.textContent || '').toLocaleLowerCase('tr-TR');
          const groupMatch = heading.includes(q);
          const fields = [...panel.querySelectorAll('.admin-form-field, .admin-media-field-group, .admin-module-list article')];
          let visibleCount = 0;
          fields.forEach((f) => {
            const control = f.querySelector('input, select, textarea');
            const hay = ((f.textContent || '') + ' ' + (control?.name || '') + ' ' + (control?.getAttribute('placeholder') || '')).toLocaleLowerCase('tr-TR');
            const hit = groupMatch || hay.includes(q);
            f.hidden = !hit;
            if (hit) visibleCount++;
          });
          panel.hidden = !(groupMatch || visibleCount > 0);
        });
      }, 0);
    });
  }

  applyActiveTab();
})();


// Role expand/collapse + categorized per-user permission checkboxes
(() => {
  'use strict';

  document.querySelectorAll('.admin-roles-editor__form').forEach((form) => {
    const categories = [...form.querySelectorAll('[data-role-permission-category]')];
    form.querySelectorAll('[data-role-permission-expand]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const shouldOpen = btn.getAttribute('data-role-permission-expand') === 'open';
        categories.forEach((cat) => { cat.open = shouldOpen; });
      });
    });
  });

  document.querySelectorAll('[data-user-permissions-editor]').forEach((form) => {
    const rows = [...form.querySelectorAll('[data-user-perm-row]')];
    const categories = [...form.querySelectorAll('[data-user-perm-category]')];
    const search = form.querySelector('[data-user-perm-search]');
    const summaryEl = form.closest('#admin-user-permissions')?.querySelector('[data-user-perm-summary]');

    const syncState = () => {
      let totalAllow = 0;
      let totalDeny = 0;
      rows.forEach((row) => {
        const allowBox = row.querySelector('[data-perm-allow]');
        const denyBox = row.querySelector('[data-perm-deny]');
        const isAllow = Boolean(allowBox instanceof HTMLInputElement && allowBox.checked);
        const isDeny = Boolean(denyBox instanceof HTMLInputElement && denyBox.checked);
        const state = isAllow ? 'allow' : (isDeny ? 'deny' : 'inherit');
        row.setAttribute('data-state', state);
        if (isAllow) totalAllow++;
        if (isDeny) totalDeny++;
      });
      if (summaryEl) {
        summaryEl.textContent = `${totalAllow} izin ver · ${totalDeny} reddet`;
      }
      categories.forEach((cat) => {
        const catRows = [...cat.querySelectorAll('[data-user-perm-row]')];
        let catAllow = 0;
        let catDeny = 0;
        catRows.forEach((r) => {
          const st = r.getAttribute('data-state');
          if (st === 'allow') catAllow++;
          else if (st === 'deny') catDeny++;
        });
        const badge = cat.querySelector('[data-user-perm-cat-count]');
        if (badge) {
          badge.textContent = `${catAllow} izin · ${catDeny} red / ${catRows.length}`;
        }
      });
    };

    rows.forEach((row) => {
      const allowBox = row.querySelector('[data-perm-allow]');
      const denyBox = row.querySelector('[data-perm-deny]');
      allowBox?.addEventListener('change', () => {
        if (allowBox.checked && denyBox instanceof HTMLInputElement) {
          denyBox.checked = false;
        }
        syncState();
      });
      denyBox?.addEventListener('change', () => {
        if (denyBox.checked && allowBox instanceof HTMLInputElement) {
          allowBox.checked = false;
        }
        syncState();
      });
    });

    form.querySelectorAll('[data-user-perm-expand]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const open = btn.getAttribute('data-user-perm-expand') === 'open';
        categories.forEach((cat) => { cat.open = open; });
      });
    });

    form.querySelectorAll('[data-user-perm-action]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const action = btn.getAttribute('data-user-perm-action') || '';
        const category = btn.closest('[data-user-perm-category]');
        const targets = action === 'clear-all'
          ? rows
          : [...(category?.querySelectorAll('[data-user-perm-row]') || [])];
        targets.forEach((row) => {
          if (action !== 'clear-all' && action !== 'clear-category' && row.hidden) return;
          const allowBox = row.querySelector('[data-perm-allow]');
          const denyBox = row.querySelector('[data-perm-deny]');
          if (action === 'allow-category') {
            if (allowBox instanceof HTMLInputElement) allowBox.checked = true;
            if (denyBox instanceof HTMLInputElement) denyBox.checked = false;
          } else if (action === 'deny-category') {
            if (allowBox instanceof HTMLInputElement) allowBox.checked = false;
            if (denyBox instanceof HTMLInputElement) denyBox.checked = true;
          } else {
            if (allowBox instanceof HTMLInputElement) allowBox.checked = false;
            if (denyBox instanceof HTMLInputElement) denyBox.checked = false;
          }
        });
        syncState();
      });
    });

    search?.addEventListener('input', () => {
      const q = search.value.trim().toLocaleLowerCase('tr-TR');
      rows.forEach((row) => {
        row.hidden = q !== '' && !row.textContent.toLocaleLowerCase('tr-TR').includes(q);
      });
      if (q !== '') {
        categories.forEach((cat) => {
          cat.open = [...cat.querySelectorAll('[data-user-perm-row]')].some((row) => !row.hidden);
        });
      }
    });

    syncState();
  });
})();
