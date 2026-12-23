(() => {
  const root = document.querySelector('[data-cookie-consent]');
  if (!root) return;
  const triggers = document.querySelectorAll('[data-cookie-open]');

  const cookieName = 'warext_cookie_consent';
  const actions = root.querySelector('[data-cookie-actions]');
  const options = root.querySelector('[data-cookie-options]');
  const customize = root.querySelector('[data-cookie-customize]');
  const readConsent = () => {
    const pair = document.cookie.split('; ').find((value) => value.startsWith(`${cookieName}=`));
    if (!pair) return null;
    try {
      const value = JSON.parse(decodeURIComponent(pair.slice(cookieName.length + 1)));
      return value && value.version === 1 ? value : null;
    } catch (_) {
      return null;
    }
  };
  const storeConsent = (analytics, marketing) => {
    const value = encodeURIComponent(JSON.stringify({ version: 1, necessary: true, analytics, marketing, updated: new Date().toISOString() }));
    document.cookie = `${cookieName}=${value}; Max-Age=15552000; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
    root.hidden = true;
    updateSummary({ analytics, marketing });
    window.dispatchEvent(new CustomEvent('warext:consent-updated', { detail: { necessary: true, analytics, marketing } }));
  };

  const summary = document.querySelector('[data-cookie-summary]');
  const updateSummary = (consent) => {
    if (!summary) return;
    if (!consent) {
      summary.textContent = 'Henüz tercih kaydedilmedi.';
      return;
    }
    const selected = [consent.analytics === true ? 'ölçüm' : '', consent.marketing === true ? 'tanıtım' : ''].filter(Boolean);
    summary.textContent = selected.length ? `Gerekli + ${selected.join(' ve ')} çerezleri açık.` : 'Yalnızca gerekli çerezler açık.';
  };

  const saved = readConsent();
  updateSummary(saved);
  if (saved) {
    root.hidden = true;
  } else {
    root.hidden = false;
  }

  root.querySelector('[data-cookie-necessary]')?.addEventListener('click', () => storeConsent(false, false));
  root.querySelector('[data-cookie-accept]')?.addEventListener('click', () => storeConsent(true, true));
  customize?.addEventListener('click', () => {
    const opening = options.hidden;
    options.hidden = !opening;
    customize.setAttribute('aria-expanded', String(opening));
    const current = readConsent();
    if (current) {
      options.elements.analytics.checked = current.analytics === true;
      options.elements.marketing.checked = current.marketing === true;
    }
  });
  options?.addEventListener('submit', (event) => {
    event.preventDefault();
    storeConsent(options.elements.analytics.checked, options.elements.marketing.checked);

  });

  triggers.forEach((button) => button.addEventListener('click', () => {
    root.hidden = false;
    options.hidden = true;
    customize?.setAttribute('aria-expanded', 'false');
    const current = readConsent();
    options.elements.analytics.checked = current?.analytics === true;
    options.elements.marketing.checked = current?.marketing === true;
    root.querySelector('[data-cookie-customize]')?.focus();
  }));
})();
