(() => {
  'use strict';
  const imageName = /(?:^|[_\[\].])(?:logo(?:_light|_dark)?|favicon|(?:\w+_)?image(?:_url)?|(?:\w+_)?background(?:_url)?|banner(?:_url)?|cover(?:_url)?|icon(?:_url)?)(?:\]|$)/i;
  const csrf = () => document.querySelector('input[name="_csrf"]')?.value || '';
  const fields = [...document.querySelectorAll('[data-theme-image-input], [data-admin-media-input], input[type="text"], input[type="url"]')];
  for (const input of new Set(fields)) {
    if (input.disabled || input.readOnly || (!input.matches('[data-theme-image-input], [data-admin-media-input]') && !imageName.test(input.name))) continue;
    if (input.closest('[data-admin-image-widget]')) continue;
    const box = document.createElement('div');
    box.className = 'admin-image-upload';
    box.dataset.adminImageWidget = '';
    const drop = document.createElement('div');
    drop.className = 'admin-image-upload__dropzone';
    const label = document.createElement('label');
    label.className = 'btn admin-image-upload__pick';
    label.textContent = 'Görsel seç veya sürükle bırak';
    const file = document.createElement('input');
    file.type = 'file';
    file.accept = 'image/jpeg,image/png,image/gif,image/webp';
    file.setAttribute('aria-label', 'Görsel dosyası seç');
    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'btn btn-small admin-image-upload__clear';
    clearBtn.textContent = 'Temizle';
    clearBtn.hidden = true;
    const progress = document.createElement('div');
    progress.className = 'admin-image-upload__progress';
    progress.hidden = true;
    const bar = document.createElement('span');
    progress.append(bar);
    const status = document.createElement('small');
    status.setAttribute('aria-live', 'polite');
    status.textContent = 'JPG, PNG, GIF veya WebP · en fazla 8 MB.';
    const preview = document.createElement('img');
    preview.className = 'admin-image-upload__preview';
    preview.alt = 'Seçilen görselin önizlemesi';
    preview.hidden = true;
    const updatePreview = () => {
      const value = input.value.trim();
      const valid = (value.startsWith('/') && !value.startsWith('//')) || /^https:\/\//i.test(value);
      preview.hidden = !valid;
      clearBtn.hidden = value === '';
      if (valid) preview.src = value;
    };
    clearBtn.addEventListener('click', () => {
      input.value = '';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
      status.textContent = 'Görsel alanı temizlendi.';
      updatePreview();
    });
    input.addEventListener('input', updatePreview);
    label.append(file);
    drop.append(preview, label, clearBtn);
    box.append(drop, progress, status);
    const anchor = input.closest('label') || input;
    anchor.insertAdjacentElement('afterend', box);
    const send = async (selected) => {
      if (!selected) return;
      if (selected.size > 8 * 1024 * 1024 || !/^image\/(jpeg|png|gif|webp)$/.test(selected.type)) {
        const msg = 'JPG, PNG, GIF veya WebP seçin. En fazla 8 MB.';
        status.textContent = msg;
        window.WarextToast?.error(msg, 'IMG-INVALID');
        file.value = '';
        return;
      }
      const token = csrf();
      if (!token) {
        status.textContent = 'Güvenlik anahtarı bulunamadı. Sayfayı yenileyin.';
        window.WarextToast?.error('CSRF anahtarı bulunamadı.', 'IMG-CSRF');
        return;
      }
      const data = new FormData();
      data.append('image', selected);
      file.disabled = true;
      progress.hidden = false;
      bar.style.width = '0%';
      status.textContent = 'Görsel yükleniyor: %0';
      try {
        const result = await new Promise((resolve, reject) => {
          const xhr = new XMLHttpRequest();
          xhr.open('POST', '/admin/media/upload');
          xhr.withCredentials = true;
          xhr.setRequestHeader('X-CSRF-Token', token);
          xhr.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable) {
              const pct = Math.round((event.loaded / event.total) * 100);
              bar.style.width = pct + '%';
              status.textContent = 'Görsel yükleniyor: %' + pct;
            }
          });
          xhr.addEventListener('load', () => {
            let body;
            try { body = JSON.parse(xhr.responseText); } catch (_) { reject(new Error('Sunucu geçersiz yanıt verdi.')); return; }
            if (xhr.status < 200 || xhr.status >= 300) reject(new Error(body.error || 'Görsel yüklenemedi.'));
            else resolve(body);
          });
          xhr.addEventListener('error', () => reject(new Error('Görsel aktarımı kesildi.')));
          xhr.send(data);
        });
        if (!result.success || !/^\/uploads\/editor-media\/[a-f0-9]{40}\.(jpg|png|gif|webp)$/.test(result.url || '')) {
          throw new Error(result.error || 'Görsel yüklenemedi.');
        }
        input.value = result.url;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        bar.style.width = '100%';
        status.textContent = 'Görsel yüklendi. Kaydetmeyi unutmayın.';
        window.WarextToast?.success('Görsel yüklendi.');
      } catch (error) {
        const msg = error instanceof Error ? error.message : 'Görsel yüklenemedi.';
        status.textContent = msg;
        window.WarextToast?.error(msg, 'IMG-UPLOAD');
      } finally {
        file.disabled = false;
        file.value = '';
        window.setTimeout(() => { progress.hidden = true; }, 700);
      }
    };
    file.addEventListener('change', () => send(file.files?.[0]));
    box.addEventListener('dragover', (event) => {
      if ([...(event.dataTransfer?.files || []), ...(event.dataTransfer?.items || [])].some((item) => item.kind === 'file' || item.type?.startsWith('image/'))) {
        event.preventDefault();
        box.classList.add('is-dragover');
      }
    });
    box.addEventListener('dragleave', () => box.classList.remove('is-dragover'));
    box.addEventListener('drop', (event) => {
      box.classList.remove('is-dragover');
      const selected = [...(event.dataTransfer?.files || [])].find((item) => item.type.startsWith('image/'));
      if (selected) {
        event.preventDefault();
        send(selected);
      }
    });
    updatePreview();
  }
})();
