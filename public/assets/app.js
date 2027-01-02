document.documentElement.classList.add('js');
(() => {
const storeFilterDetails = document.querySelectorAll('[data-store-filter-details]');
if (window.matchMedia('(min-width: 681px)').matches) {
storeFilterDetails.forEach((details) => {
details.open = true;
});
}
const sliderGroup = document.querySelector('[data-price-range-sliders]');
const minField = document.querySelector('input[name="price_min"]');
const maxField = document.querySelector('input[name="price_max"]');
const minSlider = sliderGroup?.querySelector('[data-price-range-min]');
const maxSlider = sliderGroup?.querySelector('[data-price-range-max]');
const priceLowReadout = document.querySelector('[data-price-range-low]');
const priceHighReadout = document.querySelector('[data-price-range-high]');
if (sliderGroup && minField instanceof HTMLInputElement && maxField instanceof HTMLInputElement && minSlider instanceof HTMLInputElement && maxSlider instanceof HTMLInputElement) {
const limit = 9999999;
const sliderScale = Number(minSlider.max) || 10000;
const valueToSlider = (value) => Math.round(Math.log1p(value) / Math.log1p(limit) * sliderScale);
const sliderToValue = (position) => Math.round(Math.expm1(Number(position) / sliderScale * Math.log1p(limit)) * 100) / 100;
const numeric = (field, fallback) => {
const value = Number(field.value);
return field.value.trim() !== '' && Number.isFinite(value) ? Math.min(limit, Math.max(0, value)) : fallback;
};
const paint = () => {
const lowPosition = Number(minSlider.value);
const highPosition = Number(maxSlider.value);
const lowValue = sliderToValue(lowPosition);
const highValue = sliderToValue(highPosition);
sliderGroup.style.setProperty('--price-range-start', `${lowPosition / sliderScale * 100}%`);
sliderGroup.style.setProperty('--price-range-end', `${highPosition / sliderScale * 100}%`);
minSlider.setAttribute('aria-valuetext', `${lowValue.toLocaleString('tr-TR')} TL`);
maxSlider.setAttribute('aria-valuetext', `${highValue.toLocaleString('tr-TR')} TL`);
if (priceLowReadout) priceLowReadout.textContent = `${lowValue.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ₺`;
if (priceHighReadout) priceHighReadout.textContent = Number(maxSlider.value) === sliderScale
? 'Sınır yok'
: `${highValue.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ₺`;
};
const fromFields = () => {
minSlider.value = String(valueToSlider(Math.min(numeric(minField, 0), numeric(maxField, limit))));
maxSlider.value = String(valueToSlider(Math.max(numeric(maxField, limit), numeric(minField, 0))));
paint();
};
minSlider.addEventListener('input', () => {
if (Number(minSlider.value) > Number(maxSlider.value)) maxSlider.value = minSlider.value;
minField.value = sliderToValue(minSlider.value).toFixed(2);
paint();
});
maxSlider.addEventListener('input', () => {
if (Number(maxSlider.value) < Number(minSlider.value)) minSlider.value = maxSlider.value;
maxField.value = Number(maxSlider.value) === sliderScale ? '' : sliderToValue(maxSlider.value).toFixed(2);
paint();
});
minField.addEventListener('input', fromFields);
maxField.addEventListener('input', fromFields);
fromFields();
}
document.querySelectorAll('[data-global-hero]').forEach((hero) => {
const slides = Array.from(hero.querySelectorAll('[data-global-hero-slide]'));
if (slides.length < 2) return;
const dots = Array.from(hero.querySelectorAll('[data-global-hero-dot]'));
const intervalMs = Math.min(15000, Math.max(4000, Number(hero.dataset.interval || 5) * 1000));
let active = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
let timer = 0;
let leaveTimer = 0;
const activate = (index, direction = 'next') => {
const nextIndex = (index + slides.length) % slides.length;
if (nextIndex === active && slides[active]?.classList.contains('is-active')) return;
const prevSlide = slides[active];
const nextSlide = slides[nextIndex];
hero.dataset.slideDir = direction;
if (leaveTimer) { window.clearTimeout(leaveTimer); leaveTimer = 0; }
slides.forEach((slide) => { slide.classList.remove('is-leaving'); });
if (prevSlide && prevSlide !== nextSlide) {
prevSlide.classList.add('is-leaving');
prevSlide.classList.remove('is-active');
prevSlide.setAttribute('aria-hidden', 'true');
leaveTimer = window.setTimeout(() => prevSlide.classList.remove('is-leaving'), 700);
}
active = nextIndex;
if (nextSlide) {
nextSlide.classList.add('is-active');
nextSlide.setAttribute('aria-hidden', 'false');
}
dots.forEach((dot, dotIndex) => dot.setAttribute('aria-current', dotIndex === active ? 'true' : 'false'));
};
const stop = () => { if (timer) window.clearInterval(timer); timer = 0; };
const start = () => {
stop();
if (!document.hidden) {
timer = window.setInterval(() => activate(active + 1, 'next'), intervalMs);
}
};
hero.querySelector('[data-global-hero-prev]')?.addEventListener('click', () => { activate(active - 1, 'prev'); start(); });
hero.querySelector('[data-global-hero-next]')?.addEventListener('click', () => { activate(active + 1, 'next'); start(); });
dots.forEach((dot) => dot.addEventListener('click', () => {
const target = Number(dot.dataset.globalHeroDot);
if (Number.isInteger(target)) activate(target, target < active ? 'prev' : 'next');
start();
}));
let touchX = 0;
hero.addEventListener('touchstart', (event) => { touchX = event.changedTouches?.[0]?.clientX ?? 0; }, { passive: true });
hero.addEventListener('touchend', (event) => {
const endX = event.changedTouches?.[0]?.clientX ?? 0;
if (!touchX || !endX) return;
const delta = endX - touchX;
if (Math.abs(delta) > 40) { activate(delta < 0 ? active + 1 : active - 1, delta < 0 ? 'next' : 'prev'); start(); }
touchX = 0;
}, { passive: true });
const controls = hero.querySelector('.global-page-hero__controls');
controls?.addEventListener('mouseenter', stop);
controls?.addEventListener('mouseleave', start);
hero.addEventListener('focusin', stop);
hero.addEventListener('focusout', (event) => { if (!hero.contains(event.relatedTarget)) start(); });
document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());
start();
});
document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
const inputId = toggle.getAttribute('aria-controls');
const input = inputId ? document.getElementById(inputId) : null;
if (!(input instanceof HTMLInputElement) || input.type !== 'password') return;
toggle.addEventListener('click', () => {
const visible = input.type === 'password';
input.type = visible ? 'text' : 'password';
toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
toggle.setAttribute('aria-label', visible ? 'Parolayı gizle' : 'Parolayı göster');
});
});
const syncProfileSectionNav = () => {
const sidebar = document.querySelector('.member-sidebar--profile');
const hash = window.location.hash;
if (!sidebar || !hash) return;
const activeLink = [...sidebar.querySelectorAll('.member-sidebar__link[href^="/profile#"]')]
.find((link) => link.hash === hash);
if (!activeLink) return;
sidebar.querySelectorAll('.member-sidebar__link').forEach((link) => {
const active = link === activeLink;
link.classList.toggle('is-active', active);
if (active) link.setAttribute('aria-current', 'page');
else link.removeAttribute('aria-current');
});
};
syncProfileSectionNav();
window.addEventListener('hashchange', syncProfileSectionNav);
document.querySelectorAll('[data-member-filter]').forEach((group) => {
const filterName = group.dataset.memberFilter || '';
const items = Array.from(document.querySelectorAll('[data-filter-item="' + CSS.escape(filterName) + '"]'));
const emptyState = document.querySelector('[data-filter-empty="' + CSS.escape(filterName) + '"]');
const buttons = Array.from(group.querySelectorAll('[data-filter-value]'));
if (!items.length || !buttons.length) return;
const syncEmptyState = () => {
if (emptyState) emptyState.hidden = items.some((item) => !item.hidden);
};
syncEmptyState();
buttons.forEach((button) => button.addEventListener('click', () => {
const value = button.dataset.filterValue || 'all';
buttons.forEach((candidate) => {
const active = candidate === button;
candidate.classList.toggle('is-active', active);
candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
});
items.forEach((item) => { item.hidden = value !== 'all' && !(item.dataset.filterStatus || '').split(',').includes(value); });
syncEmptyState();
}));
});
const inventoryGrid = document.querySelector('[data-inventory-grid]');
const inventorySort = document.querySelector('[data-inventory-sort]');
const inventoryViewButtons = document.querySelectorAll('[data-inventory-view]');
inventoryViewButtons.forEach((button) => button.addEventListener('click', () => {
if (!inventoryGrid) return;
const view = button.dataset.inventoryView === 'list' ? 'list' : 'grid';
inventoryGrid.dataset.view = view;
inventoryViewButtons.forEach((candidate) => candidate.setAttribute('aria-pressed', candidate === button ? 'true' : 'false'));
}));
if (inventoryGrid && inventorySort) {
inventorySort.addEventListener('change', () => {
const cards = Array.from(inventoryGrid.children);
const time = (card, attribute) => {
const value = Date.parse(card.dataset[attribute] || '');
return Number.isFinite(value) ? value : null;
};
cards.sort((a, b) => {
if (inventorySort.value === 'oldest') return (time(a, 'createdAt') ?? 0) - (time(b, 'createdAt') ?? 0);
if (inventorySort.value === 'expiring') return (time(a, 'expiresAt') ?? Number.MAX_SAFE_INTEGER) - (time(b, 'expiresAt') ?? Number.MAX_SAFE_INTEGER);
return (time(b, 'createdAt') ?? 0) - (time(a, 'createdAt') ?? 0);
});
cards.forEach((card) => inventoryGrid.appendChild(card));
});
}
const inventoryCategoryFilters = document.querySelector('[data-member-filter="inventory-category"]');
const inventoryFilteredEmpty = document.querySelector('[data-inventory-empty]');
if (inventoryGrid && inventoryCategoryFilters && inventoryFilteredEmpty) {
const syncInventoryFilteredEmpty = () => {
inventoryFilteredEmpty.hidden = inventoryGrid.querySelector('.inventory-v3__card:not([hidden])') !== null;
};
inventoryCategoryFilters.querySelectorAll('[data-filter-value]').forEach((button) => {
button.addEventListener('click', syncInventoryFilteredEmpty);
});
document.querySelector('[data-inventory-reset]')?.addEventListener('click', () => {
inventoryCategoryFilters.querySelector('[data-filter-value="all"]')?.click();
});
}
const navToggle = document.querySelector('[data-nav-toggle]');
const navLinks = document.querySelector('[data-nav-links]');
if (navToggle && navLinks) {
navToggle.addEventListener('click', () => {
const open = navLinks.classList.toggle('open');
navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
});
}
const adminToggles = document.querySelectorAll('[data-admin-toggle]');
const adminSidebar = document.querySelector('[data-admin-sidebar]');
const adminOverlay = document.querySelector('[data-admin-overlay]');
const setAdminOpen = (open) => {
if (!adminSidebar) return;
adminSidebar.classList.toggle('open', open);
document.body.classList.toggle('admin-drawer-open', open);
adminToggles.forEach((toggle) => toggle.setAttribute('aria-expanded', open ? 'true' : 'false'));
};
if (adminSidebar) {
adminToggles.forEach((toggle) => {
toggle.addEventListener('click', () => setAdminOpen(!adminSidebar.classList.contains('open')));
});
adminOverlay?.addEventListener('click', () => setAdminOpen(false));
}
const adminNavSearch = document.querySelector('[data-admin-nav-search]');
if (adminNavSearch) {
const groups = Array.from(document.querySelectorAll('[data-admin-nav-group]'));
const empty = document.querySelector('[data-admin-nav-empty]');
const filterAdminNavigation = () => {
const query = adminNavSearch.value.trim().toLocaleLowerCase('tr');
let visibleCount = 0;
groups.forEach((group) => {
const heading = group.querySelector('h2')?.textContent?.trim() || '';
const links = Array.from(group.querySelectorAll('[data-admin-nav-item]'));
links.forEach((link) => {
const haystack = (heading + ' ' + link.textContent + ' ' + link.getAttribute('href')).toLocaleLowerCase('tr');
const show = query === '' || haystack.includes(query);
link.hidden = !show;
if (show) visibleCount += 1;
});
group.hidden = links.every((link) => link.hidden);
});
if (empty) empty.hidden = query === '' || visibleCount > 0;
};
adminNavSearch.addEventListener('input', filterAdminNavigation);
adminNavSearch.addEventListener('keydown', (event) => {
if (event.key === 'Escape') { adminNavSearch.value = ''; filterAdminNavigation(); }
if (event.key === 'Enter') {
const first = document.querySelector('[data-admin-nav-item]:not([hidden])');
if (first) location.assign(first.href);
}
});
document.addEventListener('keydown', (event) => {
if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !event.altKey) {
event.preventDefault(); adminNavSearch.focus(); adminNavSearch.select();
}
});
}
const adminSettingsSearch = document.querySelector('[data-admin-settings-search]');
if (adminSettingsSearch) {
const groups = Array.from(document.querySelectorAll('[data-admin-settings-group]'));
const results = document.querySelector('[data-admin-settings-results]');
const shortcuts = Array.from(document.querySelectorAll('[data-admin-settings-shortcut]'));
const initialOpen = new Map(groups.map((group) => [group, group.open]));
adminSettingsSearch.addEventListener('input', () => {
const query = adminSettingsSearch.value.trim().toLocaleLowerCase('tr');
let groupCount = 0;
let settingCount = 0;
let shortcutCount = 0;
shortcuts.forEach((shortcut) => {
const haystack = (shortcut.textContent + ' ' + shortcut.getAttribute('href') + ' ' + shortcut.getAttribute('data-search-terms')).toLocaleLowerCase('tr');
const show = query === '' || haystack.includes(query);
shortcut.hidden = !show;
if (show) shortcutCount += 1;
});
groups.forEach((group) => {
const title = group.querySelector('summary')?.textContent?.trim() || '';
const fields = Array.from(group.querySelectorAll('.admin-form-field'));
const groupMatches = query !== '' && title.toLocaleLowerCase('tr').includes(query);
let visibleFields = 0;
fields.forEach((field) => {
const control = field.querySelector('input,textarea,select');
const haystack = (field.textContent + ' ' + (control?.name || '') + ' ' + (control?.getAttribute('placeholder') || '')).toLocaleLowerCase('tr');
const match = query === '' || groupMatches || haystack.includes(query);
field.hidden = !match;
if (match) visibleFields += 1;
});
const visible = query === '' || groupMatches || visibleFields > 0;
group.hidden = !visible;
group.open = query === '' ? (initialOpen.get(group) ?? false) : visible;
if (visible) groupCount += 1;
settingCount += visibleFields;
});
if (results) {
if (query === '') results.textContent = 'Ayar gruplarını arayarak ilgili bölümü bul.';
else if (groupCount === 0 && shortcutCount === 0) results.textContent = 'Eşleşen ayar veya yönetim alanı yok. Başka bir kelime dene.';
else {
const matches = [];
if (groupCount > 0) matches.push(`${groupCount} ayar grubunda ${settingCount} ayar`);
if (shortcutCount > 0) matches.push(`${shortcutCount} yönetim kısayolu`);
results.textContent = matches.join(' · ') + ' bulundu.';
}
}
});
adminSettingsSearch.addEventListener('keydown', (event) => {
if (event.key === 'Escape') { adminSettingsSearch.value = ''; adminSettingsSearch.dispatchEvent(new Event('input')); }
});
}
document.querySelectorAll('textarea[data-rich-editor]').forEach((textarea) => {
if (window.WarextUseJodit) return;
const shell = document.createElement('div');
shell.className = 'rich-editor-shell';
const toolbar = document.createElement('div');
toolbar.className = 'rich-editor-toolbar';
toolbar.setAttribute('role', 'toolbar');
toolbar.setAttribute('aria-label', 'Biçimlendirme araçları');
const isForumReply = textarea.hasAttribute('data-forum-reply-editor');
const isForumCompose = textarea.closest('.forum-compose-v3__form') !== null;
const hasForumDraft = isForumReply || isForumCompose;
const draftKey = 'warext:forum-editor:' + (textarea.form?.action || location.pathname) + ':' + (textarea.id || 'body');
const legacyDraftKey = 'warext:forum-reply:' + (textarea.form?.action || location.pathname);
const area = document.createElement('div');
area.className = 'rich-editor-area';
area.contentEditable = 'true';
area.setAttribute('role', 'textbox');
area.setAttribute('aria-multiline', 'true');
const required = textarea.required;
area.setAttribute('aria-required', required ? 'true' : 'false');
textarea.required = false;
const associatedLabel = textarea.id ? document.querySelector('label[for="' + CSS.escape(textarea.id) + '"]') : null;
area.setAttribute('aria-label', associatedLabel?.textContent?.trim() || 'Zengin metin editörü');
const initialValue = textarea.value;
const requiredLength = Number.parseInt(textarea.getAttribute('data-rich-editor-required-min') || '', 10) || 1;
const escapeHtml = (value) => String(value || '').replace(/[&<>"']/g, (char) => ({
'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
}[char]));
const bbcodeToHtml = (value) => {
if (/<\/?(?:p|br|strong|b|em|i|u|s|ul|ol|li|blockquote|code|pre|h[2-4]|a|img|details|summary)\b/i.test(String(value || ''))) return String(value || '');
let source = String(value || '').replace(/\r\n?/g, '\n');
const stash = [];
const hold = (html) => { const key = '\u0000' + stash.length + '\u0000'; stash.push(html); return key; };
source = source.replace(/\[spoiler\]([\s\S]*?)\[\/spoiler\]/gi, (_, body) => hold('<details><summary>Spoiler</summary><div>' + bbcodeToHtml(body) + '</div></details>'));
source = source.replace(/\[code\]([\s\S]*?)\[\/code\]/gi, (_, code) => hold('<pre><code>' + escapeHtml(code) + '</code></pre>'));
source = source.replace(/\[quote(?:=(?:"([^"]*)"|([^\]]*)))?\]([\s\S]*?)\[\/quote\]/gi, (_, quoted, plain, body) => hold('<blockquote>' + ((quoted || plain) ? '<p><strong>' + escapeHtml(quoted || plain) + '</strong></p>' : '') + '<p>' + escapeHtml(body).replace(/\n/g, '<br>') + '</p></blockquote>'));
source = source.replace(/\[url=(https?:\/\/[^\]]+)\]([\s\S]*?)\[\/url\]/gi, (_, url, label) => hold('<a href="' + escapeHtml(url) + '">' + escapeHtml(label) + '</a>'));
source = source.replace(/\[img\]((?:https:\/\/[^\s\[]+|\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)))\[\/img\]/gi, (_, url) => hold('<img src="' + escapeHtml(url) + '" alt="Forum görseli" loading="lazy">'));
source = escapeHtml(source)
.replace(/\[b\]([\s\S]*?)\[\/b\]/gi, '<strong>$1</strong>')
.replace(/\[i\]([\s\S]*?)\[\/i\]/gi, '<em>$1</em>')
.replace(/\[u\]([\s\S]*?)\[\/u\]/gi, '<u>$1</u>')
.replace(/\[s\]([\s\S]*?)\[\/s\]/gi, '<s>$1</s>')
.replace(/\[heading\]([\s\S]*?)\[\/heading\]/gi, '<h2>$1</h2>')
.replace(/\[list(?:=1)?\]([\s\S]*?)\[\/list\]/gi, (whole, items) => (whole.toLowerCase().startsWith('[list=') ? '<ol>' : '<ul>') + items.split(/\[\*\]/).filter((item) => item.trim()).map((item) => '<li>' + item.trim() + '</li>').join('') + (whole.toLowerCase().startsWith('[list=') ? '</ol>' : '</ul>'))
.replace(/\n/g, '<br>');
return source.replace(/\u0000(\d+)\u0000/g, (_, index) => stash[Number(index)] || '');
};
const htmlToBbcode = (node) => {
const convert = (element) => Array.from(element.childNodes).map((child) => {
if (child.nodeType === Node.TEXT_NODE) return child.nodeValue || '';
if (!(child instanceof HTMLElement)) return '';
const inner = convert(child), tag = child.tagName.toLowerCase();
if (tag === 'strong' || tag === 'b') return '[B]' + inner + '[/B]';
if (tag === 'em' || tag === 'i') return '[I]' + inner + '[/I]';
if (tag === 'u') return '[U]' + inner + '[/U]';
if (tag === 's' || tag === 'del') return '[S]' + inner + '[/S]';
if (/^h[2-4]$/.test(tag)) return '[HEADING]' + inner + '[/HEADING]\n';
if (tag === 'blockquote') return '[QUOTE]' + inner.replace(/^\n+|\n+$/g, '') + '[/QUOTE]\n';
if (tag === 'details') { const summary = Array.from(child.children).find((element) => element.tagName.toLowerCase() === 'summary'); const body = Array.from(child.childNodes).filter((node) => node !== summary).map((node) => node instanceof HTMLElement ? convert(node) : node.textContent || '').join(''); return '[SPOILER]' + body.replace(/^\n+|\n+$/g, '') + '[/SPOILER]\n'; }
if (tag === 'summary') return '';
if (tag === 'ul' || tag === 'ol') return (tag === 'ol' ? '[LIST=1]\n' : '[LIST]\n') + Array.from(child.children).map((item) => '[*]' + convert(item).trim()).join('\n') + '\n[/LIST]\n';
if (tag === 'li') return inner;
if (tag === 'pre') return '[CODE]' + child.textContent + '[/CODE]';
if (tag === 'code') return '[CODE]' + inner + '[/CODE]';
if (tag === 'a') { const href = child.getAttribute('href') || ''; return /^https?:\/\//i.test(href) ? '[URL=' + href + ']' + inner + '[/URL]' : inner; }
if (tag === 'img') { const src = child.getAttribute('src') || ''; return (/^https:\/\//i.test(src) || /^\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)$/i.test(src)) ? '[IMG]' + src + '[/IMG]' : ''; }
if (tag === 'br') return '\n';
if (tag === 'p' || tag === 'div') return inner + '\n';
return inner;
}).join('');
return convert(node).replace(/\u00a0/g, ' ').replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
};
area.setBbcode = (value) => area.replaceChildren(safePreview(bbcodeToHtml(value)));
const source = document.createElement('textarea');
source.className = 'rich-editor-source';
source.setAttribute('aria-label', 'BBCode kaynak metni');
source.spellcheck = false;
source.hidden = true;
const preview = document.createElement('div');
preview.className = 'rich-editor-preview rich-output';
preview.setAttribute('aria-live', 'polite');
preview.hidden = true;
const status = document.createElement('div');
status.className = 'rich-editor-status';
status.setAttribute('aria-live', 'polite');
const count = document.createElement('span');
const formatHint = document.createElement('small');
formatHint.className = 'rich-editor-format-hint';
formatHint.textContent = 'Görsel düzenleyici · BBCode';
status.appendChild(formatHint);
status.appendChild(count);
const rawMax = Number.parseInt(textarea.getAttribute('data-rich-editor-max') || '', 10);
const max = Number.isFinite(rawMax) && rawMax > 0 ? rawMax : null;
const safePreview = (html) => {
const template = document.createElement('template');
template.innerHTML = html;
const allowed = new Set(['P','BR','STRONG','B','EM','I','U','S','UL','OL','LI','BLOCKQUOTE','CODE','PRE','H2','H3','H4','A','IMG','DETAILS','SUMMARY']);
const clean = (node, parent) => Array.from(node.childNodes).forEach((child) => {
if (child.nodeType === Node.TEXT_NODE) { parent.appendChild(document.createTextNode(child.nodeValue || '')); return; }
if (!(child instanceof HTMLElement)) return;
const tag = child.tagName;
if (!allowed.has(tag)) { clean(child, parent); return; }
if (tag === 'IMG') {
const src = child.getAttribute('src') || '';
const localEditorImage = /^\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)$/i.test(src);
if (!localEditorImage && !/^https:\/\//i.test(src)) return;
const image = document.createElement('img'); image.src = src; image.alt = child.getAttribute('alt') || 'Forum görseli'; image.loading = 'lazy'; parent.appendChild(image); return;
}
const element = document.createElement(tag.toLowerCase());
if (tag === 'A') { const href = child.getAttribute('href') || ''; if (!/^https?:\/\//i.test(href)) { clean(child, parent); return; } element.href = href; element.rel = 'nofollow noopener noreferrer'; }
clean(child, element); parent.appendChild(element);
});
const fragment = document.createDocumentFragment(); clean(template.content, fragment); return fragment;
};
area.replaceChildren(safePreview(bbcodeToHtml(initialValue)));
const sync = () => {
textarea.value = source.hidden ? htmlToBbcode(area) : source.value;
const length = textarea.value.length;
count.textContent = max === null ? length + ' karakter' : length + ' / ' + max + ' karakter';
const overLimit = max !== null && length > max;
const missing = required && length < requiredLength;
const invalid = overLimit || missing;
shell.classList.toggle('is-over-limit', overLimit);
area.setAttribute('aria-invalid', invalid ? 'true' : 'false');
if (!preview.hidden) preview.replaceChildren(safePreview(bbcodeToHtml(textarea.value)));
if (hasForumDraft) {
try { localStorage.setItem(draftKey, textarea.value); } catch (_) {}
}
return invalid;
};
let rememberedRange = null;
const rememberSelectionAtDrop = (event) => {
let range = null;
if (typeof document.caretRangeFromPoint === 'function') {
range = document.caretRangeFromPoint(event.clientX, event.clientY);
} else if (typeof document.caretPositionFromPoint === 'function') {
const position = document.caretPositionFromPoint(event.clientX, event.clientY);
if (position) { range = document.createRange(); range.setStart(position.offsetNode, position.offset); range.collapse(true); }
}
if (range && area.contains(range.commonAncestorContainer)) rememberedRange = range.cloneRange();
else rememberSelection();
};    const rememberSelection = () => {
const selection = window.getSelection();
if (selection?.rangeCount && area.contains(selection.getRangeAt(0).commonAncestorContainer)) {
rememberedRange = selection.getRangeAt(0).cloneRange();
}
};
const restoreSelection = () => {
area.focus();
const selection = window.getSelection();
if (rememberedRange && area.contains(rememberedRange.commonAncestorContainer)) {
selection?.removeAllRanges();
selection?.addRange(rememberedRange);
} else if (selection && (selection.rangeCount === 0 || !area.contains(selection.getRangeAt(0).commonAncestorContainer))) {
const range = document.createRange();
range.selectNodeContents(area);
range.collapse(false);
selection.addRange(range);
rememberedRange = range.cloneRange();
}
return selection;
};
area.addEventListener('mouseup', rememberSelection);
area.addEventListener('keyup', rememberSelection);
area.addEventListener('input', rememberSelection);
const wrapSelection = (tag) => {
const selection = restoreSelection();
if (!selection || selection.rangeCount === 0) return;
const range = selection.getRangeAt(0);
if (!area.contains(range.commonAncestorContainer)) return;
const element = document.createElement(tag);
if (range.collapsed) element.appendChild(document.createTextNode(tag === 'blockquote' ? 'Alıntı metni' : 'Metnini buraya yaz'));
else element.appendChild(range.extractContents());
range.insertNode(element);
const next = document.createRange();
next.selectNodeContents(element);
selection.removeAllRanges();
selection.addRange(next);
area.dispatchEvent(new Event('input', { bubbles: true }));
};
const insertSpoiler = () => {
const selection = restoreSelection();
if (!selection || selection.rangeCount === 0) return;
const range = selection.getRangeAt(0);
if (!area.contains(range.commonAncestorContainer)) return;
const details = document.createElement('details');
const summary = document.createElement('summary');
summary.textContent = 'Spoiler';
const body = document.createElement('div');
if (range.collapsed) body.textContent = 'Gizli metnini buraya yaz';
else body.appendChild(range.extractContents());
details.append(summary, body);
range.insertNode(details);
details.open = true;
const next = document.createRange();
next.selectNodeContents(body);
selection.removeAllRanges();
selection.addRange(next);
rememberedRange = next.cloneRange();
area.dispatchEvent(new Event('input', { bubbles: true }));
};
const insertMedia = (kind) => {
rememberSelection();
const selectedText = window.getSelection()?.toString().trim() || '';
const dialog = document.createElement('dialog');
dialog.className = 'rich-editor-dialog';
const form = document.createElement('form');
form.className = 'rich-editor-dialog__form';
form.method = 'dialog';
const heading = document.createElement('h2');
heading.textContent = kind === 'link' ? 'Bağlantı ekle' : 'Görsel ekle';
const urlLabel = document.createElement('label');
urlLabel.textContent = kind === 'link' ? 'Bağlantı adresi' : 'HTTPS görsel adresi veya yüklenen görsel';
const urlInput = document.createElement('input');
urlInput.type = kind === 'link' ? 'url' : 'text';
urlInput.name = 'url';
urlInput.required = true;
urlInput.placeholder = kind === 'link' ? 'https://ornek.com' : 'https://ornek.com/gorsel.png';
urlInput.inputMode = 'url';
urlInput.pattern = kind === 'link' ? 'https?://.+' : '(https://.+|/uploads/editor-media/[a-f0-9]{40}\\.(jpg|png|gif|webp))';
urlLabel.appendChild(urlInput);
form.append(heading, urlLabel);
let textInput = null;
if (kind === 'link') {
const textLabel = document.createElement('label');
textLabel.textContent = 'Görünen metin';
textInput = document.createElement('input');
textInput.type = 'text';
textInput.name = 'text';
textInput.required = true;
textInput.maxLength = 300;
textInput.value = selectedText || 'Bağlantı';
textLabel.appendChild(textInput);
form.appendChild(textLabel);
} else {
const altLabel = document.createElement('label');
altLabel.textContent = 'Görsel açıklaması';
textInput = document.createElement('input');
textInput.type = 'text';
textInput.name = 'alt';
textInput.required = true;
textInput.maxLength = 200;
textInput.value = 'Forum görseli';
altLabel.appendChild(textInput);
form.appendChild(altLabel);
const uploadButton = document.createElement('button');
uploadButton.type = 'button';
uploadButton.className = 'btn rich-editor-upload-button';
uploadButton.textContent = 'Bilgisayardan görsel yükle';
const fileInput = document.createElement('input');
fileInput.type = 'file';
fileInput.accept = 'image/jpeg,image/png,image/gif,image/webp';
fileInput.hidden = true;
const uploadStatus = document.createElement('small');
uploadStatus.className = 'rich-editor-upload-status';
uploadStatus.setAttribute('aria-live', 'polite');
uploadButton.addEventListener('click', () => fileInput.click());
fileInput.addEventListener('change', async () => {
const file = fileInput.files?.[0];
if (!file) return;
if (file.size > 8 * 1024 * 1024) { uploadStatus.textContent = 'Görsel en fazla 8 MB olabilir.'; fileInput.value = ''; return; }
const csrf = textarea.form?.querySelector('input[name="_csrf"]')?.value || '';
if (!csrf) { uploadStatus.textContent = 'Güvenlik anahtarı bulunamadı. Sayfayı yenileyip tekrar dene.'; fileInput.value = ''; return; }
uploadButton.disabled = true;
uploadStatus.textContent = 'Görsel yükleniyor…';
const payload = new FormData();
payload.append('image', file);
try {
const response = await fetch('/forum/editor/upload', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf }, body: payload });
const data = await response.json();
if (!response.ok || data.success !== true || typeof data.url !== 'string') throw new Error(data.error || 'Görsel yüklenemedi.');
urlInput.value = data.url;
textInput.value = file.name.replace(/\.[^.]+$/, '').slice(0, 200) || 'Forum görseli';
uploadStatus.textContent = 'Görsel yüklendi. “Görseli ekle” ile mesaja yerleştir.';
} catch (error) {
uploadStatus.textContent = error instanceof Error ? error.message : 'Görsel yüklenemedi. Tekrar dene.';
} finally {
uploadButton.disabled = false;
fileInput.value = '';
}
});
form.append(uploadButton, fileInput, uploadStatus);
}
const actions = document.createElement('div');
actions.className = 'rich-editor-dialog__actions';
const cancel = document.createElement('button');
cancel.type = 'button';
cancel.className = 'btn';
cancel.textContent = 'Vazgeç';
cancel.addEventListener('click', () => dialog.close());
const submit = document.createElement('button');
submit.type = 'submit';
submit.className = 'btn btn-primary';
submit.textContent = kind === 'link' ? 'Bağlantıyı ekle' : 'Görseli ekle';
actions.append(cancel, submit);
form.appendChild(actions);
dialog.appendChild(form);
shell.appendChild(dialog);
form.addEventListener('submit', (event) => {
event.preventDefault();
const rawUrl = urlInput.value.trim();
const localEditorImage = kind === 'image' && /^\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)$/i.test(rawUrl);
let parsed;
try { parsed = new URL(rawUrl, location.origin); } catch (_) { urlInput.setCustomValidity('Geçerli bir bağlantı adresi yaz.'); urlInput.reportValidity(); return; }
if (kind === 'link' && (!['http:', 'https:'].includes(parsed.protocol) || !/^https?:\/\//i.test(rawUrl))) {
urlInput.setCustomValidity('Adres http:// veya https:// ile başlamalı.');
urlInput.reportValidity();
return;
}
if (kind === 'image' && !localEditorImage && (parsed.protocol !== 'https:' || !/^https:\/\//i.test(rawUrl))) {
urlInput.setCustomValidity(kind === 'image' ? 'Görsel adresi HTTPS ile başlamalı.' : 'Adres http:// veya https:// ile başlamalı.');
urlInput.reportValidity();
return;
}
urlInput.setCustomValidity('');
const element = document.createElement(kind === 'link' ? 'a' : 'img');
element.setAttribute(kind === 'link' ? 'href' : 'src', localEditorImage ? rawUrl : parsed.href);
if (kind === 'link') { element.textContent = textInput.value.trim(); element.rel = 'nofollow noopener noreferrer'; }
else { element.alt = textInput.value.trim(); element.loading = 'lazy'; }
const selection = restoreSelection();
const range = rememberedRange && area.contains(rememberedRange.commonAncestorContainer) ? rememberedRange : (() => { const next = document.createRange(); next.selectNodeContents(area); next.collapse(false); return next; })();
if (selection) { selection.removeAllRanges(); selection.addRange(range); }
range.deleteContents();
range.insertNode(element);
rememberedRange = document.createRange();
rememberedRange.selectNodeContents(element);
selection?.removeAllRanges();
selection?.addRange(rememberedRange);
dialog.close();
area.dispatchEvent(new Event('input', { bubbles: true }));
});
dialog.addEventListener('close', () => dialog.remove(), { once: true });
dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
dialog.showModal();
urlInput.focus();
};
const insertLink = () => insertMedia('link');
const insertImage = () => insertMedia('image');
const insertList = (tag) => {
const list = document.createElement(tag);
const selection = restoreSelection();
const selected = selection?.rangeCount ? selection.getRangeAt(0).toString() : '';
(selected.split(/\r?\n/).filter((line) => line.trim()).length ? selected.split(/\r?\n/).filter((line) => line.trim()) : ['Liste öğesi']).forEach((line) => { const item = document.createElement('li'); item.textContent = line; list.appendChild(item); });
if (selection?.rangeCount) { const range = selection.getRangeAt(0); range.deleteContents(); range.insertNode(list); }
area.dispatchEvent(new Event('input', { bubbles: true }));
};
const addGroup = (label, controls) => { const group = document.createElement('span'); group.className = 'rich-editor-group'; group.setAttribute('role','group'); group.setAttribute('aria-label',label); controls(group); toolbar.appendChild(group); };
addGroup('Metin biçimi', (g) => { const add=(label,tag,title)=>{const b=document.createElement('button');b.type='button';b.textContent=label;b.title=title;b.setAttribute('aria-label',title);b.addEventListener('mousedown',e=>e.preventDefault());b.addEventListener('click',()=>wrapSelection(tag));g.appendChild(b);}; add('Kalın','strong','Kalın');add('İtalik','em','İtalik');add('Altı çizili','u','Altı çizili');add('Üstü çizili','s','Üstü çizili');add('Başlık','h2','Başlık ekle'); });
const addGroupButton = (group, label, action, title = label) => { const button=document.createElement('button');button.type='button';button.textContent=label;button.title=title;button.setAttribute('aria-label',title);button.addEventListener('mousedown',event=>event.preventDefault());button.addEventListener('click',action);group.appendChild(button); };
addGroup('İçerik ekle', (g) => { addGroupButton(g,'Liste',()=>insertList('ul')); addGroupButton(g,'Numaralı liste',()=>insertList('ol')); addGroupButton(g,'Alıntı',()=>wrapSelection('blockquote',true)); addGroupButton(g,'Spoiler',insertSpoiler,'Gizli içerik ekle'); addGroupButton(g,'Kod',()=>wrapSelection('pre',true)); addGroupButton(g,'Bağlantı',insertLink); addGroupButton(g,'Görsel',insertImage); });
addGroup('Düzenleme', (g) => { const b=(label,cmd)=>addGroupButton(g,label,()=>{area.focus();document.execCommand(cmd);area.dispatchEvent(new Event('input',{bubbles:true}));}); b('Geri al','undo');b('Yinele','redo'); });
addGroup('Görünüm', (g) => {
addGroupButton(g,'Önizleme',()=>{preview.hidden=!preview.hidden;if(!preview.hidden){source.hidden=true;area.hidden=true;preview.replaceChildren(safePreview(bbcodeToHtml((sync(),textarea.value))));}else{area.hidden= !source.hidden;}},'Mesajı önizle');
addGroupButton(g,'BBCode kaynağı',()=>{if(source.hidden){sync();source.value=textarea.value;source.hidden=false;area.hidden=true;preview.hidden=true;}else{const cleaned=safePreview(bbcodeToHtml(source.value));const holder=document.createElement('div');holder.appendChild(cleaned);area.replaceChildren(...Array.from(holder.childNodes));source.hidden=true;area.hidden=false;area.dispatchEvent(new Event('input',{bubbles:true}));}},'BBCode kaynağını düzenle');
});
addGroup('Emoji', (g) => { const picker=document.createElement('details');picker.className='rich-editor-emoji';const summary=document.createElement('summary');summary.textContent='Emoji';picker.appendChild(summary);const grid=document.createElement('span');grid.className='rich-editor-emoji-grid';'😀 😃 😄 😁 🙂 😉 😊 😍 🤔 😎 🎮 ⛏️ 🧱 ⚔️ 🛡️ 🏆 ❤️ 👋 🔥 ✅'.split(' ').forEach((emoji)=>{const b=document.createElement('button');b.type='button';b.textContent=emoji;b.setAttribute('aria-label',emoji);b.addEventListener('mousedown',event=>event.preventDefault());b.addEventListener('click',()=>{const selection=restoreSelection();if(selection?.rangeCount){const range=selection.getRangeAt(0);range.deleteContents();range.insertNode(document.createTextNode(emoji));range.collapse(false);selection.removeAllRanges();selection.addRange(range);rememberedRange=range.cloneRange();}area.dispatchEvent(new Event('input',{bubbles:true}));picker.open=false;});grid.appendChild(b);});picker.appendChild(grid);g.appendChild(picker); });
if (hasForumDraft) {
try {
const saved = localStorage.getItem(draftKey) || (isForumReply ? localStorage.getItem(legacyDraftKey) : null);
if (!initialValue && saved) { area.replaceChildren(safePreview(bbcodeToHtml(saved))); formatHint.textContent = 'Kaydedilmiş taslak geri yüklendi'; }
} catch (_) {}
addGroup('Taslak', (g)=>addGroupButton(g,'Taslağı temizle',()=>{if(!window.confirm('Kaydedilmiş taslak silinsin mi?'))return;try{localStorage.removeItem(draftKey);localStorage.removeItem(legacyDraftKey);}catch(_){}area.replaceChildren();source.value='';sync();},'Kaydedilmiş taslağı temizle'));
}
area.addEventListener('dragover', (event) => {
const items = Array.from(event.dataTransfer?.items || []);
const hasFiles = items.some((item) => item.kind === 'file');
if (!hasFiles) return;
event.preventDefault();
const hasSupportedImage = items.some((item) => item.kind === 'file' && /^image\/(?:jpeg|png|gif|webp)$/i.test(item.type));
if (!hasSupportedImage) {
if (event.dataTransfer) event.dataTransfer.dropEffect = 'none';
shell.classList.remove('is-drag-over');
formatHint.textContent = 'Yalnızca JPG, PNG, GIF veya WebP görselleri eklenebilir.';
return;
}
if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
shell.classList.add('is-drag-over');
formatHint.textContent = 'Görseli bırakınca mesaja yüklenecek…';
});
area.addEventListener('dragleave', (event) => {
if (event.relatedTarget instanceof Node && area.contains(event.relatedTarget)) return;
shell.classList.remove('is-drag-over');
formatHint.textContent = 'Görsel düzenleyici · BBCode';
});
area.addEventListener('drop', async (event) => {
const droppedFiles = Array.from(event.dataTransfer?.files || []);
if (!droppedFiles.length) return;
event.preventDefault();
shell.classList.remove('is-drag-over');
const files = droppedFiles.filter((file) => /^image\/(?:jpeg|png|gif|webp)$/i.test(file.type));
if (!files.length) {
formatHint.textContent = 'Yalnızca JPG, PNG, GIF veya WebP görselleri eklenebilir.';
return;
}
rememberSelectionAtDrop(event);
const csrf = textarea.form?.querySelector('input[name="_csrf"]')?.value || '';
if (!csrf) {
formatHint.textContent = 'Güvenlik anahtarı bulunamadı. Sayfayı yenileyip tekrar dene.';
return;
}
const unsupported = Array.from(event.dataTransfer?.files || []).length - files.length;
let insertedCount = 0;
if (unsupported > 0) formatHint.textContent = 'Yalnızca JPG, PNG, GIF veya WebP görselleri eklenebilir.';
for (const file of files) {
if (file.size > 8 * 1024 * 1024) {
formatHint.textContent = file.name + ': görsel en fazla 8 MB olabilir.';
continue;
}
formatHint.textContent = files.length > 1 ? `Görseller yükleniyor… (${files.indexOf(file) + 1}/${files.length})` : 'Görsel yükleniyor…';
const payload = new FormData();
payload.append('image', file, file.name || 'dropped-image');
try {
const response = await fetch('/forum/editor/upload', {
method: 'POST',
credentials: 'same-origin',
headers: { 'X-CSRF-Token': csrf },
body: payload,
});
const data = await response.json();
if (!response.ok || data.success !== true || typeof data.url !== 'string' || !/^\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)$/i.test(data.url)) {
throw new Error(data.error || 'Görsel yüklenemedi.');
}
const image = document.createElement('img');
image.src = data.url;
image.alt = file.name.replace(/\.[^.]+$/, '').slice(0, 200) || 'Editöre sürüklenen görsel';
image.loading = 'lazy';
const range = rememberedRange && area.contains(rememberedRange.commonAncestorContainer)
? rememberedRange
: (() => { const next = document.createRange(); next.selectNodeContents(area); next.collapse(false); return next; })();
area.focus();
const selection = window.getSelection();
if (selection) { selection.removeAllRanges(); selection.addRange(range); }
range.deleteContents();
range.insertNode(image);
range.setStartAfter(image);
range.collapse(true);
if (selection) { selection.removeAllRanges(); selection.addRange(range); }
rememberedRange = range.cloneRange();
area.dispatchEvent(new Event('input', { bubbles: true }));
insertedCount += 1;
formatHint.textContent = 'Görsel mesaja eklendi.';
} catch (error) {
formatHint.textContent = error instanceof Error ? error.message : 'Görsel yüklenemedi. Tekrar dene.';
}
}
if (unsupported === 0 && insertedCount === files.length && files.length > 1) formatHint.textContent = insertedCount + ' görsel mesaja eklendi.';
});    area.addEventListener('input', sync);
area.addEventListener('blur', sync);
area.addEventListener('keydown', (event) => {
if (!(event.ctrlKey || event.metaKey) || event.altKey) return;
const command = { b: 'bold', i: 'italic', u: 'underline' }[event.key.toLowerCase()];
if (!command) return;
event.preventDefault(); document.execCommand(command); area.dispatchEvent(new Event('input', { bubbles: true }));
});
source.addEventListener('input', sync);
area.addEventListener('paste', async (event) => {
const clipboardItems = Array.from(event.clipboardData?.items || []);
const pastedImage = clipboardItems
.filter((item) => /^image\/(?:jpeg|png|gif|webp)$/i.test(item.type))
.map((item) => item.getAsFile())
.find((file) => file instanceof File);
if (!pastedImage) {
event.preventDefault();
document.execCommand('insertText', false, event.clipboardData?.getData('text/plain') || '');
return;
}
event.preventDefault();
rememberSelection();
if (pastedImage.size > 8 * 1024 * 1024) {
formatHint.textContent = 'Panodan eklenen görsel en fazla 8 MB olabilir.';
return;
}
const csrf = textarea.form?.querySelector('input[name="_csrf"]')?.value || '';
if (!csrf) {
formatHint.textContent = 'Güvenlik anahtarı bulunamadı. Sayfayı yenileyip tekrar dene.';
return;
}
formatHint.textContent = 'Panodaki görsel yükleniyor…';
const payload = new FormData();
payload.append('image', pastedImage, pastedImage.name || 'pasted-image');
try {
const response = await fetch('/forum/editor/upload', {
method: 'POST',
credentials: 'same-origin',
headers: { 'X-CSRF-Token': csrf },
body: payload,
});
const data = await response.json();
if (!response.ok || data.success !== true || typeof data.url !== 'string') {
throw new Error(data.error || 'Görsel yüklenemedi.');
}
const image = document.createElement('img');
image.src = data.url;
image.alt = pastedImage.name ? pastedImage.name.replace(/\.[^.]+$/, '').slice(0, 200) : 'Panodan eklenen görsel';
image.loading = 'lazy';
const selection = window.getSelection();
const range = rememberedRange && area.contains(rememberedRange.commonAncestorContainer)
? rememberedRange
: (() => { const next = document.createRange(); next.selectNodeContents(area); next.collapse(false); return next; })();
area.focus();
if (selection) { selection.removeAllRanges(); selection.addRange(range); }
range.deleteContents();
range.insertNode(image);
range.setStartAfter(image);
range.collapse(true);
if (selection) { selection.removeAllRanges(); selection.addRange(range); }
rememberedRange = range.cloneRange();
formatHint.textContent = 'Panodaki görsel mesaja eklendi.';
area.dispatchEvent(new Event('input', { bubbles: true }));
} catch (error) {
formatHint.textContent = error instanceof Error ? error.message : 'Görsel yüklenemedi. Tekrar dene.';
}
});
textarea.form?.addEventListener('submit', (event) => {
if (sync()) {
event.preventDefault();
(source.hidden ? area : source).focus();
return;
}
if (hasForumDraft) { try { localStorage.removeItem(draftKey); localStorage.removeItem(legacyDraftKey); } catch (_) {} }
});
textarea.hidden = true;
textarea.insertAdjacentElement('afterend', shell);
shell.append(toolbar, area, source, preview, status);
sync();
});
document.querySelectorAll('[data-saved-reply-select]').forEach((select) => {
select.addEventListener('change', () => {
const option = select.selectedOptions[0];
const body = option?.dataset.body || '';
const form = select.closest('form');
const textarea = form?.querySelector('textarea[data-support-reply]');
if (!textarea || !body) return;
if (textarea._warextJodit) { textarea._warextJodit.value = body; return; }
textarea.value = body;
const shell = textarea.nextElementSibling;
const area = shell?.querySelector('.rich-editor-area');
if (area) {
if (typeof area.setBbcode === 'function') area.setBbcode(body);
else area.textContent = body;
area.dispatchEvent(new Event('input', { bubbles: true }));
}
});
});
document.querySelectorAll('[data-admin-form]').forEach((form) => {
form.addEventListener('invalid', (event) => {
const field = event.target;
if (!(field instanceof HTMLElement)) return;
field.setAttribute('aria-invalid', 'true');
field.closest('.admin-form-field, .admin-media-field')?.classList.add('is-invalid');
}, true);
form.addEventListener('input', (event) => {
const field = event.target;
if (!(field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement || field instanceof HTMLSelectElement)) return;
if (field.checkValidity()) {
field.removeAttribute('aria-invalid');
field.closest('.admin-form-field, .admin-media-field')?.classList.remove('is-invalid');
}
});
});
document.querySelectorAll('.admin-roles-editor__form').forEach((form) => {
const rows = Array.from(form.querySelectorAll('[data-role-permission-row]'));
const boxes = Array.from(form.querySelectorAll('[data-role-permission]'));
const categories = Array.from(form.querySelectorAll('[data-role-permission-category]'));
const search = form.querySelector('[data-role-permission-search]');
const count = form.querySelector('[data-role-permission-count]');
const syncCount = () => {
const selected = boxes.filter((box) => box instanceof HTMLInputElement && box.checked).length;
if (count) count.textContent = selected + ' seçili';
categories.forEach((category) => {
const categoryBoxes = Array.from(category.querySelectorAll('[data-role-permission]'));
const categorySelected = categoryBoxes.filter((box) => box instanceof HTMLInputElement && box.checked).length;
const categoryCount = category.querySelector('[data-role-permission-category-count]');
if (categoryCount) categoryCount.textContent = categorySelected + ' / ' + categoryBoxes.length;
});
};
search?.addEventListener('input', () => {
const query = search.value.trim().toLocaleLowerCase('tr');
rows.forEach((row) => {
row.hidden = query !== '' && !row.textContent.toLocaleLowerCase('tr').includes(query);
});
if (query !== '') {
categories.forEach((category) => {
category.open = Array.from(category.querySelectorAll('[data-role-permission-row]')).some((row) => !row.hidden);
});
}
});
boxes.forEach((box) => box.addEventListener('change', syncCount));
form.querySelectorAll('[data-role-permission-action]').forEach((button) => {
button.addEventListener('click', () => {
const action = button.getAttribute('data-role-permission-action');
const category = button.closest('[data-role-permission-category]');
const targetRows = category && action?.endsWith('-category')
? Array.from(category.querySelectorAll('[data-role-permission-row]'))
: rows;
const shouldSelect = action === 'select' || action === 'select-category';
targetRows.forEach((row) => {
if (shouldSelect && row.hidden) return;
const box = row.querySelector('[data-role-permission]');
if (box instanceof HTMLInputElement) box.checked = shouldSelect;
});
syncCount();
});
});
syncCount();
});
document.querySelectorAll('[data-bulk-form]').forEach((form) => {
const selectAll = form.querySelector('[data-bulk-select-all]');
const items = Array.from(form.querySelectorAll('[data-bulk-item]'));
const submit = form.querySelector('[data-bulk-submit]');
const sync = () => {
const selected = items.filter((item) => item instanceof HTMLInputElement && item.checked).length;
if (submit instanceof HTMLButtonElement) submit.disabled = selected === 0;
if (selectAll instanceof HTMLInputElement) {
selectAll.checked = selected > 0 && selected === items.length;
selectAll.indeterminate = selected > 0 && selected < items.length;
}
};
selectAll?.addEventListener('change', () => {
if (!(selectAll instanceof HTMLInputElement)) return;
items.forEach((item) => {
if (item instanceof HTMLInputElement) item.checked = selectAll.checked;
});
sync();
});
items.forEach((item) => item.addEventListener('change', sync));
sync();
});
document.addEventListener('click', (event) => {
const target = event.target instanceof Element ? event.target.closest('[data-confirm]') : null;
if (!(target instanceof HTMLElement)) return;
const message = target.getAttribute('data-confirm') || 'Bu işlemi onaylıyor musun?';
if (!window.confirm(message)) event.preventDefault();
});
document.querySelectorAll('[data-admin-media-input]').forEach((input) => {
if (!(input instanceof HTMLInputElement)) return;
const preview = input.closest('.admin-media-field')?.querySelector('[data-admin-media-preview]');
if (!(preview instanceof HTMLElement)) return;
const render = () => {
const value = input.value.trim();
const safe = (value.startsWith('/') && !value.startsWith('//')) || /^https:\/\//i.test(value);
preview.replaceChildren();
if (!safe) {
const empty = document.createElement('span');
empty.textContent = 'Önizleme yok';
preview.appendChild(empty);
return;
}
const image = document.createElement('img');
image.src = value;
image.alt = '';
image.loading = 'lazy';
image.addEventListener('error', () => {
preview.replaceChildren();
const failed = document.createElement('span');
failed.textContent = 'Görsel yüklenemedi';
preview.appendChild(failed);
}, { once: true });
preview.appendChild(image);
};
input.addEventListener('input', render);
});
document.addEventListener('keydown', (event) => {
if (event.key !== 'Escape') return;
document.querySelectorAll('details[open]').forEach((item) => item.removeAttribute('open'));
if (navLinks) navLinks.classList.remove('open');
if (adminSidebar) setAdminOpen(false);
if (navToggle) navToggle.setAttribute('aria-expanded', 'false');
});
})();
const syncCartQuantityApply = (event) => {
const input = event.target;
if (!(input instanceof HTMLInputElement) || !input.matches('.cart-qty-form input[name="quantity"]')) return;
const button = input.closest('.cart-qty-form')?.querySelector('.cart-qty-save');
if (button instanceof HTMLButtonElement) button.toggleAttribute('data-dirty', input.value !== input.defaultValue);
};
document.addEventListener('input', syncCartQuantityApply);
document.addEventListener('change', syncCartQuantityApply);
document.addEventListener('click', (event) => {
const button = event.target.closest('[data-cart-quantity-step]');
if (!button) return;
const input = button.closest('.cart-qty-stepper')?.querySelector('input[name="quantity"]');
if (!input) return;
const min = Number(input.min || 0);
const max = Number(input.max || 100000);
const step = Number(input.step || 1);
const current = Number(input.value || min);
input.value = String(Math.max(min, Math.min(max, current + Number(button.dataset.cartQuantityStep || 0) * step)));
input.dispatchEvent(new Event('change', { bubbles: true }));
});
;(() => {
const target = (value) => {
if (!value || typeof value !== 'string') return null;
const id = value.startsWith('#') ? value.slice(1) : value;
return /^[A-Za-z][A-Za-z0-9_-]{0,79}$/.test(id) ? document.getElementById(id) : null;
};
let previousFocus = null;
let activeTrigger = null;
const focusable = (root) => Array.from(root.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')).filter((node) => !node.hidden && node.getAttribute('aria-hidden') !== 'true');
const openOverlay = (overlay, trigger) => {
previousFocus = trigger instanceof HTMLElement ? trigger : document.activeElement;
activeTrigger = trigger instanceof HTMLElement ? trigger : null;
if (activeTrigger?.hasAttribute('aria-expanded')) activeTrigger.setAttribute('aria-expanded', 'true');
overlay.hidden = false; overlay.dataset.open = 'true'; overlay.setAttribute('aria-hidden', 'false'); document.body.classList.add('ui-overlay-open');
const nodes = focusable(overlay); (nodes[0] || overlay).focus();
};
const closeOverlay = (overlay) => {
overlay.dataset.open = 'false'; overlay.setAttribute('aria-hidden', 'true'); overlay.hidden = true;
if (activeTrigger && document.contains(activeTrigger) && activeTrigger.hasAttribute('aria-expanded')) {
activeTrigger.setAttribute('aria-expanded', 'false');
}
if (!document.querySelector('[data-ui-overlay][data-open="true"]')) document.body.classList.remove('ui-overlay-open');
if (previousFocus instanceof HTMLElement && document.contains(previousFocus)) previousFocus.focus();
activeTrigger = null;
previousFocus = null;
};
const activateUiTab = (tab) => {
const root = tab?.closest('[data-ui-tabs]');
const list = tab?.closest('[role="tablist"]');
if (!root || !list) return false;
Array.from(list.querySelectorAll('[role="tab"][data-ui-tab]')).forEach((item) => {
const selected = item === tab;
item.setAttribute('aria-selected', selected ? 'true' : 'false');
item.tabIndex = selected ? 0 : -1;
const panel = document.getElementById(item.getAttribute('aria-controls') || '');
if (panel) panel.hidden = !selected;
});
return true;
};
const activateUiTabFromHash = () => {
const id = window.location.hash.slice(1);
if (!id) return;
const panel = document.getElementById(id);
if (!panel?.matches('[role="tabpanel"]')) return;
const tab = document.getElementById(panel.getAttribute('aria-labelledby') || '');
if (tab?.matches('[role="tab"][data-ui-tab]')) activateUiTab(tab);
};
activateUiTabFromHash();
window.addEventListener('hashchange', activateUiTabFromHash);
document.addEventListener('click', async (event) => {
const panelLink = event.target.closest('a[href*="#"]');
if (panelLink) {
try {
const targetUrl = new URL(panelLink.href, window.location.href);
if (targetUrl.pathname === window.location.pathname && targetUrl.hash) {
const panel = document.getElementById(decodeURIComponent(targetUrl.hash.slice(1)));
const linkedTab = panel?.matches('[role="tabpanel"]')
? document.getElementById(panel.getAttribute('aria-labelledby') || '')
: null;
if (linkedTab?.matches('[role="tab"][data-ui-tab]')) activateUiTab(linkedTab);
}
} catch (_) {}
}
const opener = event.target.closest('[data-ui-open]');
if (opener) { const overlay = target(opener.getAttribute('data-ui-open')); if (overlay && overlay.hasAttribute('data-ui-overlay')) { event.preventDefault(); openOverlay(overlay, opener); return; } }
const closer = event.target.closest('[data-ui-close]');
if (closer) { const overlay = closer.closest('[data-ui-overlay]'); if (overlay) { event.preventDefault(); closeOverlay(overlay); return; } }
const overlay = event.target.closest('[data-ui-overlay]');
if (overlay && event.target === overlay && overlay.dataset.open === 'true') { closeOverlay(overlay); return; }
const copy = event.target.closest('[data-copy-ip]');
if (copy) {
event.preventDefault(); const value = copy.getAttribute('data-copy-ip') || ''; if (!value) return; let copied = false;
try { if (navigator.clipboard && window.isSecureContext) { await navigator.clipboard.writeText(value); copied = true; } } catch (_) {}
if (!copied) { const area = document.createElement('textarea'); area.value = value; area.setAttribute('readonly',''); area.style.position='fixed'; area.style.opacity='0'; document.body.appendChild(area); area.select(); copied = document.execCommand('copy'); area.remove(); }
const label = copy.querySelector('[data-copy-text]');
if (copied) {
if (!copy.dataset.copyOriginalLabel) {
copy.dataset.copyOriginalLabel = copy.getAttribute('aria-label') || 'Sunucu IP adresini kopyala: ' + value;
}
if (copy._copyTimer) window.clearTimeout(copy._copyTimer);
copy.setAttribute('aria-label', 'Sunucu IP adresi kopyalandı');
if (label) label.textContent = 'Kopyalandı';
if (window.WarextUI && typeof window.WarextUI.toast === 'function') {
window.WarextUI.toast('Sunucu IP adresi kopyalandı.', 'success', 2400);
}
copy._copyTimer = window.setTimeout(() => {
if (label) label.textContent = value;
copy.setAttribute('aria-label', copy.dataset.copyOriginalLabel);
copy._copyTimer = null;
}, 1800);
} else if (window.WarextUI && typeof window.WarextUI.toast === 'function') {
window.WarextUI.toast('Sunucu IP adresi kopyalanamadı.', 'danger', 3200);
}
}
const tab = event.target.closest('[role="tab"][data-ui-tab]');
if (tab) activateUiTab(tab);
});
document.addEventListener('keydown',(event)=>{
const overlay=document.querySelector('[data-ui-overlay][data-open="true"]');
if(overlay){
if(event.key==='Escape'){event.preventDefault();closeOverlay(overlay);return;}
if(event.key==='Tab'){const nodes=focusable(overlay);if(nodes.length===0){event.preventDefault();overlay.focus();return;}const first=nodes[0],last=nodes[nodes.length-1];if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}}
}
const tab=event.target.closest&&event.target.closest('[role="tab"][data-ui-tab]');
if(tab&&['ArrowLeft','ArrowRight','Home','End'].includes(event.key)){const list=tab.closest('[role="tablist"]');const tabs=list?Array.from(list.querySelectorAll('[role="tab"][data-ui-tab]')):[];const index=tabs.indexOf(tab);if(index<0||tabs.length===0)return;event.preventDefault();let next=index;if(event.key==='ArrowRight')next=(index+1)%tabs.length;if(event.key==='ArrowLeft')next=(index-1+tabs.length)%tabs.length;if(event.key==='Home')next=0;if(event.key==='End')next=tabs.length-1;tabs[next].focus();tabs[next].click();}
});
const toast=(message,variant='info',timeout=4200)=>{const region=document.querySelector('[data-toast-region]');if(!region||typeof message!=='string'||message.trim()==='')return null;while(region.children.length>=4)region.firstElementChild?.remove();const node=document.createElement('div');node.className='ui-toast';node.dataset.variant=['success','warning','danger','info'].includes(variant)?variant:'info';node.setAttribute('role',node.dataset.variant==='danger'?'alert':'status');node.setAttribute('aria-atomic','true');node.textContent=message.trim();region.appendChild(node);window.setTimeout(()=>node.remove(),Math.max(1200,Number(timeout)||4200));return node;};
window.WarextUI=Object.freeze({toast});
})();
;(() => {
const headers = Array.from(document.querySelectorAll('[data-header-scroll]'));
const syncHeaderScroll = () => {
const scrolled = window.scrollY > 16;
headers.forEach((header) => header.classList.toggle('is-scrolled', scrolled));
};
syncHeaderScroll();
window.addEventListener('scroll', syncHeaderScroll, { passive: true });
const popovers = () => Array.from(document.querySelectorAll('details[data-header-popover]'));
popovers().forEach((details) => {
const summary = details.querySelector(':scope > summary');
const sync = () => {
if (summary) summary.setAttribute('aria-expanded', details.open ? 'true' : 'false');
};
details.addEventListener('toggle', () => {
sync();
if (details.open) {
popovers().forEach((other) => {
if (other !== details) other.removeAttribute('open');
});
}
});
sync();
});
document.addEventListener('pointerdown', (event) => {
popovers().forEach((details) => {
if (details.open && !details.contains(event.target)) details.removeAttribute('open');
});
});
document.addEventListener('keydown', (event) => {
const open = document.querySelector('details[data-header-popover][open]');
if (!open) return;
const summary = open.querySelector(':scope > summary');
const menu = open.querySelector('.header-popover-panel');
const items = menu ? Array.from(menu.querySelectorAll('a[href],button:not([disabled])')) : [];
if (event.key === 'Escape') {
event.preventDefault();
open.removeAttribute('open');
if (summary instanceof HTMLElement) summary.focus();
return;
}
if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && items.length > 0) {
event.preventDefault();
const current = items.indexOf(document.activeElement);
const next = event.key === 'ArrowDown'
? (current + 1 + items.length) % items.length
: (current - 1 + items.length) % items.length;
items[next].focus();
}
});
document.addEventListener('toggle', (event) => {
const details = event.target;
if (!(details instanceof HTMLDetailsElement) || !details.matches('[data-header-popover]')) return;
const summary = details.querySelector(':scope > summary');
if (summary) summary.setAttribute('aria-expanded', details.open ? 'true' : 'false');
}, true);
const observer = new MutationObserver(() => {
const trigger = document.getElementById('mobile-nav-trigger');
const drawer = document.getElementById('mobile-navigation');
if (trigger && drawer) {
trigger.setAttribute('aria-expanded', drawer.dataset.open === 'true' ? 'true' : 'false');
}
});
const mobileDrawer = document.getElementById('mobile-navigation');
if (mobileDrawer) observer.observe(mobileDrawer, { attributes: true, attributeFilter: ['data-open', 'hidden'] });
})();
;(() => {
const builder = document.querySelector('[data-homepage-builder]');
if (!builder) return;
const list = builder.querySelector('[data-homepage-list]');
if (!list) return;
let dragging = null;
const cards = () => Array.from(list.querySelectorAll('[data-home-section]'));
const renumber = () => {
cards().forEach((card, index) => {
const eyebrow = card.querySelector('.homepage-builder-item-head .eyebrow');
if (eyebrow) {
const key = card.getAttribute('data-home-section') || '';
eyebrow.textContent = '#' + (index + 1) + ' · ' + key;
}
});
};
list.addEventListener('dragstart', (event) => {
const card = event.target.closest('[data-home-section]');
if (!card) return;
dragging = card;
card.classList.add('is-dragging');
if (event.dataTransfer) {
event.dataTransfer.effectAllowed = 'move';
event.dataTransfer.setData('text/plain', card.getAttribute('data-home-section') || '');
}
});
list.addEventListener('dragend', () => {
if (dragging) dragging.classList.remove('is-dragging');
dragging = null;
renumber();
});
list.addEventListener('dragover', (event) => {
if (!dragging) return;
event.preventDefault();
const target = event.target.closest('[data-home-section]');
if (!target || target === dragging) return;
const rect = target.getBoundingClientRect();
const after = event.clientY > rect.top + rect.height / 2;
list.insertBefore(dragging, after ? target.nextSibling : target);
});
list.addEventListener('click', (event) => {
const settingsToggle = event.target.closest('[data-home-settings-toggle]');
if (settingsToggle) {
const card = settingsToggle.closest('[data-home-section]');
const settings = card?.querySelector('[data-home-settings]');
if (settings) {
const willOpen = settings.hasAttribute('hidden');
settings.toggleAttribute('hidden', !willOpen);
settingsToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
card.classList.toggle('is-expanded', willOpen);
if (willOpen) {
const focusTarget = settings.querySelector('select,input,textarea');
if (focusTarget instanceof HTMLElement) focusTarget.focus({ preventScroll: true });
}
}
return;
}
const button = event.target.closest('[data-home-move]');
if (!button) return;
const card = button.closest('[data-home-section]');
if (!card) return;
const direction = button.getAttribute('data-home-move');
if (direction === 'up' && card.previousElementSibling) {
list.insertBefore(card, card.previousElementSibling);
}
if (direction === 'down' && card.nextElementSibling) {
list.insertBefore(card.nextElementSibling, card);
}
renumber();
card.focus?.();
});
renumber();
})();
;(() => {
document.querySelectorAll('[data-store-gallery]').forEach((gallery) => {
const main = gallery.querySelector('[data-store-gallery-main]');
if (!(main instanceof HTMLImageElement)) return;
const expand = gallery.querySelector('[data-store-gallery-expand]');
const viewer = gallery.querySelector('[data-store-gallery-dialog]');
const viewerImage = viewer?.querySelector('[data-store-gallery-dialog-image]');
if (expand instanceof HTMLButtonElement && viewer instanceof HTMLDialogElement && viewerImage instanceof HTMLImageElement && typeof viewer.showModal === 'function') {
expand.addEventListener('click', () => {
viewerImage.src = main.currentSrc || main.src;
viewerImage.alt = main.alt;
viewer.showModal();
});
} else if (expand instanceof HTMLButtonElement) {
expand.hidden = true;
}
gallery.addEventListener('click', (event) => {
const thumb = event.target.closest('[data-store-gallery-thumb]');
if (!(thumb instanceof HTMLButtonElement)) return;
const src = thumb.getAttribute('data-src') || '';
if (!src) return;
main.src = src;
main.alt = thumb.getAttribute('data-alt') || '';
if (viewer instanceof HTMLDialogElement && viewer.open && viewerImage instanceof HTMLImageElement) {
viewerImage.src = src;
viewerImage.alt = main.alt;
}
gallery.querySelectorAll('[data-store-gallery-thumb]').forEach((item) => {
const active = item === thumb;
item.classList.toggle('is-active', active);
item.setAttribute('aria-pressed', active ? 'true' : 'false');
});
});
});
})();
;(() => {
const escapeHtml = (value) => String(value || '').replace(/[&<>"']/g, (char) => ({
'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
}[char]));
document.addEventListener('click', (event) => {
const quote = event.target.closest('[data-forum-quote]');
if (!quote) return;
const post = quote.closest('.forum-post-v2');
const textarea = document.querySelector('textarea[data-forum-reply-editor]');
if (!post || !(textarea instanceof HTMLTextAreaElement)) return;
const author = quote.getAttribute('data-author') || 'kullanıcı';
const postId = quote.getAttribute('data-post') || '';
const raw = (post.querySelector('.forum-post-v2__content')?.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 1200);
const safeAuthor = author.replace(/[\[\]]/g, '').slice(0, 80);
const fragment = '[QUOTE=@' + safeAuthor + ' #' + postId.replace(/[^\d]/g, '') + ']' + raw + '[/QUOTE]\n\n';
if (textarea._warextJodit) {
const escapeQuote = (value) => String(value).replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
textarea._warextJodit.s.insertHTML('<blockquote><strong>' + escapeQuote(author) + '</strong><br>' + escapeQuote(raw) + '</blockquote><p></p>');
document.getElementById('forum-reply')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
return;
}
const shell = textarea.nextElementSibling;
const area = shell?.querySelector('.rich-editor-area');
if (area) {
area.focus();
const selection = window.getSelection();
const range = document.createRange();
range.selectNodeContents(area);
range.collapse(false);
selection?.removeAllRanges();
selection?.addRange(range);
const textNode = document.createTextNode(fragment);
range.insertNode(textNode);
range.setStartAfter(textNode);
range.collapse(true);
selection?.removeAllRanges();
selection?.addRange(range);
area.dispatchEvent(new Event('input', { bubbles: true }));
} else {
textarea.value += fragment;
textarea.focus();
}
document.getElementById('forum-reply')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
});
})();
;(() => {
document.querySelectorAll('[data-confirm]').forEach((form) => {
form.addEventListener('submit', (event) => {
const message = form.getAttribute('data-confirm') || 'Bu işlemi onaylıyor musun?';
if (!window.confirm(message)) event.preventDefault();
});
});
let themeStudioDirty = false;
document.querySelectorAll('[data-theme-studio-form]').forEach((form) => {
const dirty = form.querySelector('[data-theme-dirty-state]');
const markDirty = () => {
themeStudioDirty = true;
if (dirty) dirty.textContent = 'Kaydedilmemiş değişiklikler var.';
};
form.addEventListener('input', markDirty);
form.addEventListener('change', markDirty);
form.addEventListener('submit', () => { themeStudioDirty = false; });
form.querySelectorAll('[data-theme-range]').forEach((input) => {
const setting = input.closest('[data-theme-setting]');
const output = setting?.querySelector('[data-theme-range-output]');
const sync = () => { if (output) output.textContent = input.value; };
input.addEventListener('input', sync);
sync();
});
form.querySelectorAll('.theme-toggle input[type="checkbox"]').forEach((input) => {
const strong = input.closest('.theme-toggle')?.querySelector('strong');
const sync = () => { if (strong) strong.textContent = input.checked ? 'Açık' : 'Kapalı'; };
input.addEventListener('change', sync);
sync();
});
form.querySelectorAll('.theme-color-field input[type="color"]').forEach((input) => {
const code = input.closest('.theme-color-field')?.querySelector('code');
const sync = () => { if (code) code.textContent = input.value; };
input.addEventListener('input', sync);
sync();
});
form.querySelectorAll('.theme-image-field').forEach((field) => {
const input = field.querySelector('[data-theme-image-input]');
const preview = field.querySelector('[data-theme-image-preview]');
const clear = field.querySelector('[data-theme-image-clear]');
if (!(input instanceof HTMLInputElement) || !preview) return;
const sync = () => {
const value = input.value.trim();
preview.replaceChildren();
if (value && (value.startsWith('/') || value.startsWith('https://'))) {
const image = document.createElement('img');
image.src = value;
image.alt = 'Seçili görsel önizlemesi';
image.loading = 'lazy';
preview.appendChild(image);
} else {
const span = document.createElement('span');
span.className = 'muted';
span.textContent = value.startsWith('theme://')
? 'Tema paketindeki asset yayınlandıktan sonra kullanılacak.'
: 'Görsel yolu seçilmedi.';
preview.appendChild(span);
}
};
input.addEventListener('input', sync);
clear?.addEventListener('click', () => {
input.value = '';
input.dispatchEvent(new Event('input', { bubbles: true }));
});
sync();
});
form.querySelectorAll('[data-theme-order-list]').forEach((list) => {
const hidden = list.parentElement?.querySelector('[data-theme-order-value]');
if (!(hidden instanceof HTMLInputElement)) return;
let dragging = null;
const serialize = (notify = true) => {
const keys = [...list.querySelectorAll('[data-theme-order-item]')]
.filter((item) => item.querySelector('[data-theme-order-enabled]')?.checked)
.map((item) => item.getAttribute('data-theme-order-item') || '')
.filter(Boolean);
const nextValue = keys.join(',');
const changedOrder = hidden.value !== nextValue;
hidden.value = nextValue;
if (notify && changedOrder) {
hidden.dispatchEvent(new Event('change', { bubbles: true }));
}
};
list.addEventListener('dragstart', (event) => {
const item = event.target.closest('[data-theme-order-item]');
if (!item) return;
dragging = item;
item.classList.add('is-dragging');
event.dataTransfer?.setData('text/plain', item.getAttribute('data-theme-order-item') || '');
});
list.addEventListener('dragend', () => {
dragging?.classList.remove('is-dragging');
dragging = null;
serialize();
});
list.addEventListener('dragover', (event) => {
if (!dragging) return;
event.preventDefault();
const target = event.target.closest('[data-theme-order-item]');
if (!target || target === dragging) return;
const rect = target.getBoundingClientRect();
list.insertBefore(dragging, event.clientY > rect.top + rect.height / 2 ? target.nextSibling : target);
});
list.addEventListener('change', (event) => {
if (event.target.matches('[data-theme-order-enabled]')) serialize();
});
list.addEventListener('click', (event) => {
const button = event.target.closest('[data-theme-order-move]');
if (!button) return;
const item = button.closest('[data-theme-order-item]');
if (!item) return;
if (button.dataset.themeOrderMove === 'up' && item.previousElementSibling) {
list.insertBefore(item, item.previousElementSibling);
}
if (button.dataset.themeOrderMove === 'down' && item.nextElementSibling) {
list.insertBefore(item.nextElementSibling, item);
}
serialize();
});
serialize(false);
});
});
window.addEventListener('beforeunload', (event) => {
if (!themeStudioDirty) return;
event.preventDefault();
event.returnValue = '';
});
})();
;(() => {
const root = document.documentElement;
const allowed = new Set(['light', 'dark', 'system']);
const policy = root.dataset.themeModePolicy || 'dark';
const defaultMode = allowed.has(root.dataset.themeModeDefault || '')
? root.dataset.themeModeDefault
: 'light';
const userChoice = root.dataset.themeModeUserChoice === '1' && policy === 'user';
const themeKey = root.dataset.theme || 'site';
const storageKey = 'warext:theme-mode:' + themeKey;
const media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
const effectiveDark = (mode) => mode === 'dark' || (mode === 'system' && !!media?.matches);
const syncButtons = (mode) => {
const next = effectiveDark(mode) ? 'light' : 'dark';
const label = next === 'light' ? 'Açık moda geç' : 'Koyu moda geç';
document.querySelectorAll('[data-theme-mode-toggle]').forEach((button) => {
button.setAttribute('aria-label', label);
button.setAttribute('title', label);
button.dataset.themeModeNext = next;
});
};
const apply = (mode, persist = false) => {
const normalized = allowed.has(mode) ? mode : defaultMode;
root.dataset.themeMode = normalized;
root.dataset.themeModePreference = normalized;
if (persist && userChoice) {
try { window.localStorage.setItem(storageKey, normalized); } catch (_) {}
}
syncButtons(normalized);
};
if (policy === 'user') {
let preferred = defaultMode;
if (userChoice) {
try {
const stored = window.localStorage.getItem(storageKey);
if (stored && allowed.has(stored)) preferred = stored;
} catch (_) {}
}
apply(preferred);
} else if (allowed.has(policy)) {
apply(policy);
} else {
apply('dark');
}
document.addEventListener('click', (event) => {
const button = event.target.closest('[data-theme-mode-toggle]');
if (!button || !userChoice) return;
const next = button.dataset.themeModeNext;
if (next === 'light' || next === 'dark') apply(next, true);
});
media?.addEventListener?.('change', () => {
if (root.dataset.themeMode === 'system') syncButtons('system');
});
})();
;(() => {
const studio = document.querySelector('.theme-studio-v3');
const editor = studio?.querySelector('#theme-editor');
const search = studio?.querySelector('[data-theme-studio-search]');
const feedback = studio?.querySelector('[data-theme-search-status]');
const emptyNotice = studio?.querySelector('[data-theme-search-empty]');
const crumb = studio?.querySelector('[data-theme-active-crumb]');
if (!studio || !editor) return;
const panels = [...editor.querySelectorAll('[data-theme-group-panel]')];
const triggers = [...editor.querySelectorAll('[data-theme-group-trigger]')];
const cats = [...editor.querySelectorAll('[data-theme-cat]')];
if (!panels.length || !triggers.length) return;
const normalize = (text) => String(text || '').toLocaleLowerCase('tr-TR').trim();
let currentGroupKey = editor.getAttribute('data-theme-active-group') || panels[0]?.getAttribute('data-theme-group-panel') || '';

const updateCrumb = (trigger) => {
if (!crumb || !trigger) return;
const catLabel = trigger.dataset.themeCatLabel || '';
const groupLabel = trigger.dataset.themeGroupLabel || '';
const count = trigger.dataset.themeGroupCount || '0';
crumb.textContent = catLabel ? `${catLabel} / ${groupLabel} · ${count} ayar` : `${groupLabel} · ${count} ayar`;
};

const activateGroup = (groupKey, syncUrl = true) => {
if (!groupKey) return;
currentGroupKey = groupKey;
editor.setAttribute('data-theme-active-group', groupKey);
panels.forEach((panel) => {
const match = panel.getAttribute('data-theme-group-panel') === groupKey;
panel.hidden = !match;
panel.classList.toggle('is-active', match);
panel.querySelectorAll('[data-theme-setting]').forEach((field) => {
field.hidden = false;
});
});
let activeTrigger = null;
triggers.forEach((trigger) => {
const match = trigger.getAttribute('data-theme-group-trigger') === groupKey;
trigger.hidden = false;
trigger.classList.toggle('is-active', match);
trigger.setAttribute('aria-current', match ? 'page' : 'false');
if (match) activeTrigger = trigger;
});
cats.forEach((cat) => {
cat.hidden = false;
const containsActive = !!cat.querySelector('[data-theme-group-trigger].is-active');
if (containsActive && cat instanceof HTMLDetailsElement) cat.open = true;
});
if (emptyNotice) emptyNotice.hidden = true;
if (activeTrigger) updateCrumb(activeTrigger);
if (syncUrl && window.history?.replaceState) {
try {
const url = new URL(window.location.href);
url.searchParams.set('group', groupKey);
window.history.replaceState({}, '', url.toString());
} catch (_) {}
}
};

triggers.forEach((trigger) => {
trigger.addEventListener('click', () => {
const key = trigger.getAttribute('data-theme-group-trigger') || '';
if (!key) return;
if (search instanceof HTMLInputElement && search.value.trim() !== '') {
search.value = '';
if (feedback) {
const totalFields = editor.querySelectorAll('[data-theme-setting]').length;
feedback.textContent = totalFields + ' ayar · ' + panels.length + ' grup';
}
}
activateGroup(key, true);
});
});

const filter = () => {
if (!(search instanceof HTMLInputElement)) return;
const query = normalize(search.value);
if (!query) {
const totalFields = editor.querySelectorAll('[data-theme-setting]').length;
activateGroup(currentGroupKey, false);
if (feedback) feedback.textContent = totalFields + ' ayar · ' + panels.length + ' grup';
return;
}
let shownFields = 0;
let shownGroups = 0;
const visibleKeys = new Set();
panels.forEach((panel) => {
const gKey = panel.getAttribute('data-theme-group-panel') || '';
const trigger = triggers.find((item) => item.getAttribute('data-theme-group-trigger') === gKey);
const groupLabel = normalize(trigger?.dataset.themeGroupLabel || panel.querySelector('h3')?.textContent);
const fields = [...panel.querySelectorAll('[data-theme-setting]')];
let groupMatches = 0;
fields.forEach((field) => {
const haystack = normalize(field.textContent + ' ' + (field.dataset.themeSetting || ''));
const match = groupLabel.includes(query) || haystack.includes(query);
field.hidden = !match;
if (match) groupMatches++;
});
panel.hidden = groupMatches === 0;
if (groupMatches > 0) {
visibleKeys.add(gKey);
shownFields += groupMatches;
shownGroups++;
}
});
triggers.forEach((trigger) => {
const key = trigger.getAttribute('data-theme-group-trigger') || '';
trigger.hidden = !visibleKeys.has(key);
});
cats.forEach((cat) => {
const hasVisible = [...cat.querySelectorAll('[data-theme-group-trigger]')].some((btn) => !btn.hidden);
cat.hidden = !hasVisible;
if (hasVisible && cat instanceof HTMLDetailsElement) cat.open = true;
});
if (emptyNotice) emptyNotice.hidden = shownFields > 0;
if (crumb) crumb.textContent = shownFields ? `Arama sonuçları: ${shownFields} ayar` : 'Sonuç bulunamadı';
if (feedback) feedback.textContent = shownFields
? shownFields + ' ayar · ' + shownGroups + ' grup'
: 'Eşleşen tema ayarı bulunamadı.';
};

if (search instanceof HTMLInputElement) {
search.addEventListener('input', filter);
search.addEventListener('keydown', (event) => {
if (event.key === 'Escape' && search.value) {
search.value = '';
filter();
event.preventDefault();
}
});
}
activateGroup(currentGroupKey, false);
})();
