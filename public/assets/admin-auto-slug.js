(() => {
  'use strict';
  const slugify = (value) => String(value).normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/ı/g, 'i').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 140).replace(/-+$/g, '');
  document.querySelectorAll('[data-auto-slug-form]').forEach((form) => {
    const title = form.querySelector('[data-auto-slug-name]');
    const slug = form.querySelector('input[name="slug"]');
    const preview = form.querySelector('[data-auto-slug-preview]');
    if (!title || !slug || form.dataset.editing === '1') return;
    let used = [];
    try { used = JSON.parse(form.dataset.usedSlugs || '[]'); } catch (_) { used = []; }
    const taken = new Set(used.map((value) => String(value).toLocaleLowerCase('en-US')));
    const update = () => {
      let base = slugify(title.value) || 'kayit';
      if (base.length < 2) base = `${base}-1`;
      let candidate = base;
      let suffix = 2;
      while (taken.has(candidate.toLocaleLowerCase('en-US'))) {
        const ending = `-${suffix++}`;
        candidate = `${base.slice(0, 120 - ending.length).replace(/-+$/g, '')}${ending}`;
      }
      slug.value = candidate;
      if (preview) preview.textContent = candidate;
    };
    title.addEventListener('input', update);
    title.addEventListener('change', update);
    form.addEventListener('submit', update);
    update();
  });
})();
