(() => {
  'use strict';
  window.WarextUseJodit = true;
  const fields = [...document.querySelectorAll('textarea[data-rich-editor]')];
  if (!fields.length) return;

  const css = document.createElement('link');
  css.rel = 'stylesheet';
  css.href = '/assets/vendor/jodit/jodit.min.css?v=4.22.5';
  document.head.append(css);
  const themeCss = document.createElement('link');
  themeCss.rel = 'stylesheet';
  themeCss.href = '/assets/rich-editor-jodit.css?v=1';
  document.head.append(themeCss);

  const escape = (value) => String(value).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const legacyToHtml = (value) => {
    if (!/\[(?:b|i|u|s|heading|list|quote|code|url|img|spoiler)(?:=|\])/i.test(value)) return value;
    let html = escape(value);
    for (const [bb, tag] of [['b','strong'],['i','em'],['u','u'],['s','s'],['heading','h2']]) {
      html = html.replace(new RegExp('\\[' + bb + '\\]([\\s\\S]*?)\\[\\/' + bb + '\\]', 'gi'), '<' + tag + '>$1</' + tag + '>');
    }
    html = html.replace(/\[quote(?:=[^\]]+)?\]([\s\S]*?)\[\/quote\]/gi, '<blockquote>$1</blockquote>')
      .replace(/\[code\]([\s\S]*?)\[\/code\]/gi, '<pre><code>$1</code></pre>')
      .replace(/\[url=(https?:\/\/[^\]\s]+)\]([\s\S]*?)\[\/url\]/gi, '<a href="$1">$2</a>')
      .replace(/\[img\]((?:https:\/\/[^\s\[\]]+|\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)))\[\/img\]/gi, '<img src="$1" alt="İçerik görseli">')
      .replace(/\r?\n/g, '<br>');
    return html;
  };

  const script = document.createElement('script');
  script.src = '/assets/vendor/jodit/jodit.min.js?v=4.22.5';
  script.onerror = () => { fields.forEach((field) => { field.hidden = false; }); };
  script.onload = () => {
    if (!window.Jodit) return;
    for (const field of fields) {
      const isAdmin = !!field.closest('.admin-v3-shell');
      const theme = () => document.documentElement.dataset.adminTheme === 'dark'
        || (!isAdmin && (document.documentElement.dataset.themeMode === 'dark' || document.body.classList.contains('dark')))
        ? 'dark' : 'default';
      const initial = legacyToHtml(field.value);
      const editor = window.Jodit.make(field, {
        theme: theme(),
        language: document.documentElement.lang?.startsWith('tr') ? 'tr' : 'en',
        height: 300,
        minHeight: 220,
        toolbarAdaptive: true,
        askBeforePasteHTML: false,
        askBeforePasteFromWord: false,
        buttons: 'bold,italic,underline,strikethrough,|,ul,ol,|,link,hr,|,undo,redo,|,source',
        buttonsMD: 'bold,italic,underline,|,ul,ol,link,|,undo,redo,source',
        buttonsSM: 'bold,italic,underline,|,ul,ol,link,|,undo,redo,source',
        defaultActionOnPaste: 'insert_clear_html',
        placeholder: field.placeholder || 'İçeriği yazın…'
      });
      field._warextJodit = editor;
      editor.value = initial;
      const max = Number(field.dataset.richEditorMax || field.maxLength || 0);
      const wrapper = editor.container;
      const tools = document.createElement('div');
      tools.className = 'warext-jodit-tools';
      const upload = document.createElement('button');
      upload.type = 'button';
      upload.className = 'btn';
      upload.textContent = 'Görsel yükle';
      const picker = document.createElement('input');
      picker.type = 'file';
      picker.accept = 'image/jpeg,image/png,image/gif,image/webp';
      picker.hidden = true;
      const status = document.createElement('small');
      status.setAttribute('aria-live', 'polite');
      status.textContent = 'Görseli buraya sürükleyebilir veya yapıştırabilirsiniz.';
      tools.append(upload, picker, status);
      wrapper.insertAdjacentElement('afterend', tools);
      const endpoint = isAdmin ? '/admin/media/upload' : '/forum/editor/upload';
      const send = async (file) => {
        if (!file || !/^image\/(jpeg|png|gif|webp)$/.test(file.type) || file.size > 8 * 1024 * 1024) {
          status.textContent = 'JPG, PNG, GIF veya WebP seçin. En fazla 8 MB.';
          return;
        }
        const token = field.form?.querySelector('input[name="_csrf"]')?.value || '';
        if (!token) { status.textContent = 'Oturum anahtarı bulunamadı. Sayfayı yenileyin.'; return; }
        const body = new FormData(); body.append('image', file);
        upload.disabled = true; status.textContent = 'Görsel yükleniyor…';
        try {
          const response = await fetch(endpoint, {method:'POST', credentials:'same-origin', headers:{'X-CSRF-Token':token}, body});
          const result = await response.json();
          if (!response.ok || result.success !== true || !/^\/uploads\/editor-media\/[a-f0-9]{40}\.(?:jpg|png|gif|webp)$/i.test(result.url || '')) {
            throw new Error(result.error || 'Görsel yüklenemedi.');
          }
          editor.s.insertImage(result.url);
          status.textContent = 'Görsel eklendi.';
        } catch (error) { status.textContent = error instanceof Error ? error.message : 'Görsel yüklenemedi.'; }
        finally { upload.disabled = false; picker.value = ''; }
      };
      upload.addEventListener('click', () => picker.click());
      picker.addEventListener('change', () => send(picker.files?.[0]));
      wrapper.addEventListener('dragover', (event) => { if ([...event.dataTransfer?.items || []].some((item) => item.kind === 'file')) { event.preventDefault(); wrapper.classList.add('is-dragover'); } });
      wrapper.addEventListener('dragleave', () => wrapper.classList.remove('is-dragover'));
      wrapper.addEventListener('drop', (event) => { wrapper.classList.remove('is-dragover'); const file = [...event.dataTransfer?.files || []].find((item) => item.type.startsWith('image/')); if (file) { event.preventDefault(); send(file); } });
      wrapper.addEventListener('paste', (event) => { const file = [...event.clipboardData?.files || []].find((item) => item.type.startsWith('image/')); if (file) { event.preventDefault(); send(file); } });
      if (isAdmin) document.addEventListener('warext:admin-theme-changed', () => editor.setOptions({theme: theme()}));
      else new MutationObserver(() => editor.setOptions({theme: theme()}))
        .observe(document.documentElement, {attributes:true, attributeFilter:['data-theme-mode']});
      field.form?.addEventListener('submit', (event) => {
        field.value = editor.value;
        const length = field.value.length;
        if ((max > 0 && length > max) || (field.required && !editor.editor?.textContent?.trim())) {
          event.preventDefault();
          status.textContent = max > 0 && length > max ? `İçerik ${max} karakter sınırını aşıyor.` : 'İçerik boş bırakılamaz.';
          editor.editor?.focus();
        }
      });
    }
  };
  document.head.append(script);
})();
