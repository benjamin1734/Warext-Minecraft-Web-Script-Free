(() => {
  'use strict';

  const ensureRegion = () => {
    let region = document.querySelector('[data-admin-toast-region]');
    if (region) return region;
    region = document.createElement('div');
    region.className = 'admin-toast-region';
    region.dataset.adminToastRegion = '';
    region.setAttribute('aria-live', 'polite');
    region.setAttribute('aria-atomic', 'false');
    document.body.append(region);
    return region;
  };

  const showToast = (kind, message, code = '') => {
    const region = ensureRegion();
    const toast = document.createElement('div');
    toast.className = 'admin-toast admin-toast--' + (kind === 'error' ? 'error' : 'success');
    toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    const title = document.createElement('strong');
    title.textContent = kind === 'error' ? 'Kaydedilemedi' : 'İşlem kaydedildi';
    const body = document.createElement('span');
    body.textContent = message || (kind === 'error' ? 'Beklenmeyen bir hata oluştu.' : 'Değişiklikler başarıyla kaydedildi.');
    toast.append(title, body);
    if (kind === 'error' && code) {
      const codeEl = document.createElement('code');
      codeEl.textContent = 'Hata kodu: ' + code;
      toast.append(codeEl);
    }
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'admin-toast__close';
    close.setAttribute('aria-label', 'Bildirimi kapat');
    close.textContent = '×';
    close.addEventListener('click', () => toast.remove());
    toast.append(close);
    region.prepend(toast);
    while (region.children.length > 4) region.lastElementChild?.remove();
    window.setTimeout(() => {
      toast.classList.add('is-leaving');
      window.setTimeout(() => toast.remove(), 260);
    }, kind === 'error' ? 7500 : 3600);
  };

  window.WarextToast = {
    success: (message) => showToast('success', message),
    error: (message, code = '') => showToast('error', message, code),
  };

  // Convert server-rendered feedback alerts into subtle top-right toast notifications too.
  document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    if (params.get('toast_saved')) {
      showToast('success', params.get('toast_saved'));
    }
    if (params.get('toast_error')) {
      showToast('error', params.get('toast_error'), params.get('toast_code') || '');
    }
    document.querySelectorAll('.admin-v3-content .ui-alert[data-variant="success"], .admin-v3-content .alert[data-variant="success"]').forEach((el) => {
      const txt = el.textContent?.trim();
      if (txt) showToast('success', txt);
    });
    document.addEventListener('click', (event) => {
      const helpBtn = event.target instanceof Element ? event.target.closest('[data-admin-help-placeholder]') : null;
      if (helpBtn) {
        event.preventDefault();
        showToast('success', 'Yardım bağlantısı yakında tanımlanacaktır.');
      }
    });
  });

  const refreshLivePanels = async (form) => {
    try {
      const res = await fetch(window.location.href, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!res.ok) return false;
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      let updated = false;
      const curPanels = [...document.querySelectorAll('.admin-crud-panel')];
      const nextPanels = [...doc.querySelectorAll('.admin-crud-panel')];
      curPanels.forEach((panel, idx) => {
        if (nextPanels[idx]) {
          panel.replaceWith(nextPanels[idx]);
          updated = true;
        }
      });
      document.querySelectorAll('[data-ajax-refresh]').forEach((zone) => {
        const key = zone.getAttribute('data-ajax-refresh') || '';
        const replacement = doc.querySelector(`[data-ajax-refresh="${key}"]`);
        if (replacement) {
          zone.replaceWith(replacement);
          updated = true;
        }
      });
      document.querySelectorAll('[data-sortable-list]').forEach(initSortable);
      const idInput = form.querySelector('input[name="id"], input[name="product_id"]');
      if (!idInput || !idInput.value || idInput.value.trim() === '') {
        form.reset();
        form.querySelectorAll('textarea').forEach((ta) => {
          if (ta.jodit) ta.jodit.value = '';
        });
      }
      return updated;
    } catch (_) {
      return false;
    }
  };

  // Progressive AJAX save for admin forms explicitly marked with data-ajax-save (live DOM refresh without reload).
  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-ajax-save')) return;
    event.preventDefault();
    const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
    const oldText = submitBtn instanceof HTMLButtonElement ? submitBtn.textContent : '';
    if (submitBtn) submitBtn.disabled = true;
    if (submitBtn instanceof HTMLButtonElement) submitBtn.textContent = 'Kaydediliyor…';
    try {
      const res = await fetch(form.action || window.location.href, {
        method: (form.method || 'POST').toUpperCase(),
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: new FormData(form),
      });
      const ct = res.headers.get('content-type') || '';
      if (ct.includes('application/json')) {
        const data = await res.json();
        if (!res.ok || data.ok === false) {
          showToast('error', data.message || data.error || 'İşlem kaydedilemedi.', data.error_code || '');
        } else {
          showToast('success', data.message || 'İşlem kaydedildi.');
          if (data.redirect) {
            window.setTimeout(() => { window.location.href = data.redirect; }, 450);
          } else {
            if (form.dataset.reloadOnSuccess === '1') {
              const swapped = await refreshLivePanels(form);
              if (!swapped) {
                window.setTimeout(() => window.location.reload(), 350);
              }
            }
            form.dispatchEvent(new CustomEvent('warext:saved', { bubbles: true, detail: data }));
          }
        }
      } else if (res.ok) {
        showToast('success', 'İşlem kaydedildi.');
        if (form.dataset.reloadOnSuccess === '1') {
          const swapped = await refreshLivePanels(form);
          if (!swapped) {
            window.setTimeout(() => window.location.reload(), 350);
          }
        }
      } else {
        showToast('error', 'Sunucu isteği reddetti (HTTP ' + res.status + ').', 'HTTP-' + res.status);
      }
    } catch (err) {
      showToast('error', err instanceof Error ? err.message : 'Bağlantı hatası.', 'NET-ERR');
    } finally {
      if (submitBtn) submitBtn.disabled = false;
      if (submitBtn instanceof HTMLButtonElement && oldText) submitBtn.textContent = oldText;
    }
  });

  // Generic drag-and-drop auto-saving sortable lists ([data-sortable-list]).
  const initSortable = (list) => {
    const endpoint = list.dataset.sortableEndpoint || '';
    const csrf = () => list.dataset.csrf || document.querySelector('input[name="_csrf"]')?.value || '';
    let dragged = null;

    const items = () => [...list.querySelectorAll('[data-sortable-item]')];
    const refreshBadges = () => {
      items().forEach((item, idx) => {
        const pos = item.querySelector('[data-sortable-rank]');
        if (pos) pos.textContent = String(idx + 1);
      });
    };

    const persist = async () => {
      refreshBadges();
      if (!endpoint) return;
      const ids = items().map((item) => Number(item.dataset.sortableId || 0)).filter((id) => id > 0);
      const body = new FormData();
      body.append('_csrf', csrf());
      if (list.dataset.sortableServerId) body.append('server_id', list.dataset.sortableServerId);
      if (list.dataset.sortableCategoryId) body.append('category_id', list.dataset.sortableCategoryId);
      ids.forEach((id) => body.append('order[]', String(id)));
      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-Token': csrf() },
          body,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) {
          showToast('error', data.message || 'Sıralama kaydedilemedi.', data.error_code || ('HTTP-' + res.status));
        } else {
          showToast('success', data.message || 'Sıralama kaydedildi.');
        }
      } catch (err) {
        showToast('error', err instanceof Error ? err.message : 'Sıralama kaydedilirken bağlantı koptu.', 'SORT-NET');
      }
    };

    list.addEventListener('dragstart', (event) => {
      const target = event.target.closest('[data-sortable-item]');
      if (!target || !list.contains(target)) return;
      dragged = target;
      target.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', target.dataset.sortableId || '');
    });

    list.addEventListener('dragend', () => {
      if (dragged) dragged.classList.remove('is-dragging');
      dragged = null;
      items().forEach((el) => el.classList.remove('is-drop-target'));
    });

    list.addEventListener('dragover', (event) => {
      if (!dragged) return;
      event.preventDefault();
      const target = event.target.closest('[data-sortable-item]');
      if (!target || target === dragged || !list.contains(target)) return;
      const rect = target.getBoundingClientRect();
      const after = (event.clientY - rect.top) > rect.height / 2;
      items().forEach((el) => el.classList.remove('is-drop-target'));
      target.classList.add('is-drop-target');
      list.insertBefore(dragged, after ? target.nextSibling : target);
    });

    list.addEventListener('drop', (event) => {
      if (!dragged) return;
      event.preventDefault();
      items().forEach((el) => el.classList.remove('is-drop-target'));
      persist();
    });

    // Keyboard & button fallback (↑ / ↓)
    list.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-sortable-move]');
      if (!btn) return;
      const item = btn.closest('[data-sortable-item]');
      if (!item || !list.contains(item)) return;
      const dir = Number(btn.dataset.sortableMove || 0);
      if (dir === -1 && item.previousElementSibling) {
        list.insertBefore(item, item.previousElementSibling);
        persist();
      } else if (dir === 1 && item.nextElementSibling) {
        list.insertBefore(item.nextElementSibling, item);
        persist();
      }
    });

    refreshBadges();
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-sortable-list]').forEach(initSortable);
  });
})();
