<?php
$selectedKey = is_array($selectedTheme ?? null) ? (string) ($selectedTheme['key'] ?? '') : '';
$studioGroups = is_array($studio['schema']['groups'] ?? null) ? $studio['schema']['groups'] : [];
$studioValues = [];
if (is_array($studio ?? null)) {
    $studioValues = !empty($studio['has_draft'])
        ? (array) ($studio['effective_draft'] ?? [])
        : (array) ($studio['effective_published'] ?? []);
}
$optionLabel = static fn(mixed $value): string => is_scalar($value) ? (string) $value : '';
$historyActionLabel = static fn(mixed $value): string => match ((string) $value) {
    'install' => 'Kurulum',
    'update' => 'Güncelleme',
    'delete' => 'Kaldırma',
    'rollback' => 'Geri yükleme',
    default => 'Diğer',
};
$historyStatusLabel = static fn(mixed $value): string => match ((string) $value) {
    'pending' => 'Bekliyor',
    'completed' => 'Tamamlandı',
    'failed' => 'Başarısız',
    'rolled_back' => 'Geri yüklendi',
    default => 'Bilinmiyor',
};
$studioFieldCount = 0;
foreach ($studioGroups as $studioGroup) {
    $studioFieldCount += count((array) ($studioGroup['settings'] ?? []));
}
$draftFieldCount = is_array($studio['draft'] ?? null) ? count($studio['draft']) : 0;
?>

<section class="admin-section theme-studio theme-studio-v3">
  <header class="theme-studio-hero theme-studio-v3__hero">
    <div>
      <div class="eyebrow">TEMA SİSTEMİ 2.0</div>
      <h1>Tema Stüdyosu</h1>
      <p>Tema paketlerini yönet, şemaya bağlı ayarları taslakta düzenle, site önizlemesini aç ve hazır olduğunda yayınla.</p>
    </div>
    <div class="theme-studio-hero__actions">
      <form method="post" action="/admin/themes/preview/clear">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
        <button class="btn" type="submit"><?= $this->render('components.ui.icon',['name'=>'close']) ?> Önizlemeyi Kapat</button>
      </form>
      <a class="btn" href="/" target="_blank" rel="noopener"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?> Siteyi Aç</a>
    </div>
  </header>

  <section class="theme-studio-v3__summary" aria-label="Tema Stüdyosu özeti">
    <article><small>Kurulu tema</small><strong><?= count($themes ?? []) ?></strong></article>
    <article><small>Ayar grubu</small><strong><?= count($studioGroups) ?></strong></article>
    <article><small>Ayar sayısı</small><strong><?= $studioFieldCount ?></strong></article>
    <article><small>Taslak alanı</small><strong><?= $draftFieldCount ?></strong></article>
  </section>

  <?php if (!empty($message)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Tema Stüdyosu güncellendi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Tema Stüdyosu işlemi başarısız','message'=>(string)$error]) ?><?php endif; ?>

  <section class="theme-package-install">
    <details>
      <summary>
        <span><strong>Yeni tema paketi kur</strong><small>ZIP doğrulama, geçici alana çıkarma ve uyumluluk denetimi</small></span>
        <span class="badge-label">Tema yetkisi</span>
      </summary>
      <div class="theme-package-install__body">
        <p class="notice">PHP görünümü içeren üçüncü taraf temalar çalıştırılabilir kod barındırır. Yalnızca kaynağına güvendiğin paketleri kur.</p>
        <form method="post" action="/admin/themes/package/install" enctype="multipart/form-data">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
          <label>Tema ZIP<input type="file" name="theme_zip" accept=".zip,application/zip" required></label>
          <button class="btn btn-primary" type="submit">Paketi Doğrula ve Kur</button>
        </form>
      </div>
    </details>
  </section>

  <section aria-labelledby="installed-themes-title">
    <div class="theme-studio-section-head">
      <div><div class="eyebrow">Kurulu Temalar</div><h2 id="installed-themes-title">Tema paketleri</h2></div>
      <span class="badge-label"><?= count($themes ?? []) ?> tema</span>
    </div>

    <div class="theme-card-grid">
      <?php foreach ($themes as $item): ?>
        <?php
          $key = (string) $item['key'];
          $isSelected = $key === $selectedKey;
          $compatible = !empty($item['compatible']);
        ?>
        <article class="theme-card<?= $isSelected ? ' is-selected' : '' ?><?= !empty($item['current']) ? ' is-active' : '' ?>">
          <a class="theme-card__preview" href="/admin/themes?theme=<?= rawurlencode($key) ?>" aria-label="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8') ?> ayarlarını aç">
            <?php if (!empty($item['preview_url'])): ?>
              <img src="<?= htmlspecialchars((string) $item['preview_url'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8') ?> tema önizlemesi" loading="lazy" decoding="async">
            <?php else: ?>
              <div class="theme-card__preview-empty">Önizleme görseli yok</div>
            <?php endif; ?>
            <div class="theme-card__badges">
              <?php if (!empty($item['current'])): ?><span class="theme-badge theme-badge--active">Aktif</span><?php endif; ?>
              <?php if (!empty($item['recommended'])): ?><span class="theme-badge theme-badge--recommended">Önerilen</span><?php endif; ?>
              <?php if (!empty($item['preview'])): ?><span class="theme-badge">Önizleniyor</span><?php endif; ?>
              <span class="theme-badge"><?= !empty($item['is_system']) ? 'Sistem' : '3. taraf' ?></span>
            </div>
          </a>
          <div class="theme-card__body">
            <div class="theme-card__title">
              <div><h3><?= htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8') ?></h3><span><?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?></span></div>
              <strong>v<?= htmlspecialchars((string) ($item['version'] ?? 'eski sürüm'), ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <p><?= htmlspecialchars((string) ($item['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="theme-card__meta">
              <span><?= htmlspecialchars((string) ($item['author'] ?? 'Bilinmiyor'), ENT_QUOTES, 'UTF-8') ?></span>
              <span class="<?= $compatible ? 'is-ok' : 'is-bad' ?>"><?= $compatible ? 'Uyumlu' : 'Uyumsuz / varsayılan temaya dönüş' ?></span>
              <?php if (!empty($item['trusted_php'])): ?><span>Güvenilir PHP görünümü</span><?php endif; ?>
              <?php if (!empty($item['studio']['has_draft'])): ?><span class="is-draft">Taslak var</span><?php endif; ?>
            </div>
            <?php if (!empty($item['studio_error'])): ?><p class="notice error"><?= htmlspecialchars((string) $item['studio_error'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <div class="theme-card__actions">
              <a class="btn" href="/admin/themes?theme=<?= rawurlencode($key) ?>">Düzenle</a>
              <form method="post" action="/admin/themes/preview">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="theme_key" value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn" type="submit"<?= !$compatible ? ' disabled' : '' ?>>Önizle</button>
              </form>
              <?php if (empty($item['current'])): ?>
                <form method="post" action="/admin/themes/<?= rawurlencode($key) ?>/activate">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                  <button class="btn btn-primary" type="submit"<?= !$compatible ? ' disabled' : '' ?>>Aktif Yap</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if (is_array($selectedTheme ?? null)): ?>
    <section class="theme-editor" id="theme-editor">
      <aside class="theme-editor__sidebar">
        <div class="theme-editor__identity">
          <div class="eyebrow">Düzenlenen Tema</div>
          <h2><?= htmlspecialchars((string) $selectedTheme['name'], ENT_QUOTES, 'UTF-8') ?></h2>
          <p><?= htmlspecialchars($selectedKey, ENT_QUOTES, 'UTF-8') ?> · v<?= htmlspecialchars((string) ($selectedTheme['version'] ?? 'eski sürüm'), ENT_QUOTES, 'UTF-8') ?></p>
          <div class="theme-editor__status">
            <?php if (!empty($selectedTheme['current'])): ?><span class="theme-badge theme-badge--active">Aktif</span><?php endif; ?>
            <?php if (!empty($selectedTheme['preview'])): ?><span class="theme-badge">Önizleniyor</span><?php endif; ?>
            <?php if (!empty($studio['has_draft'])): ?><span class="theme-badge theme-badge--draft">Yayınlanmamış taslak</span><?php endif; ?>
          </div>
        </div>
        <?php if (!empty($studioGroups)): ?>
          <div class="theme-editor__find" role="search">
            <label for="theme-settings-search">Tema ayarlarında ara</label>
            <input id="theme-settings-search" type="search" placeholder="Renk, logo, başlık…" autocomplete="off" data-theme-studio-search>
            <output data-theme-search-status aria-live="polite"><?= $studioFieldCount ?> ayar · <?= count($studioGroups) ?> grup</output>
          </div>
          <nav class="theme-editor__nav" aria-label="Tema ayar grupları">
            <?php foreach ($studioGroups as $group): ?>
              <a href="#theme-group-<?= htmlspecialchars((string) $group['key'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $group['label'], ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
          </nav>
        <?php endif; ?>
        <div class="theme-editor__side-actions">
          <?php if (empty($selectedTheme['is_system'])): ?>
            <details>
              <summary>Paketi güncelle</summary>
              <form method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/package/update" enctype="multipart/form-data">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="file" name="theme_zip" accept=".zip,application/zip" required>
                <button class="btn" type="submit">ZIP ile Güncelle</button>
              </form>
            </details>
            <form method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/package/delete" data-confirm="Bu üçüncü taraf tema paketini kaldırmak istiyor musun?">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
              <button class="btn" type="submit"<?= !empty($selectedTheme['current']) ? ' disabled' : '' ?>>Temayı Kaldır</button>
            </form>
          <?php else: ?>
            <p class="muted">Sistem temaları core release ile güncellenir.</p>
          <?php endif; ?>
        </div>
      </aside>

      <div class="theme-editor__main">
        <?php if (!empty($selectedTheme['compatible']) && is_array($studio ?? null)): ?>
          <div class="theme-editor__toolbar">
            <div>
              <strong><?= !empty($studio['has_draft']) ? 'Taslak düzenleniyor' : 'Yayınlanmış ayarlar' ?></strong>
              <span class="muted"><?= !empty($studio['has_draft']) ? 'Ziyaretçilerin gördüğü site değişmedi; taslağı önizleyebilir veya yayınlayabilirsin.' : 'Yaptığın değişiklikler önce taslak olarak kaydedilir.' ?></span>
            </div>
            <div class="theme-editor__toolbar-actions">
              <?php if (!empty($studio['has_draft'])): ?>
                <form method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/publish">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                  <button class="btn btn-primary" type="submit">Taslağı Yayınla</button>
                </form>
                <form method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/draft/revert" data-confirm="Yayınlanmamış tüm tema değişiklikleri geri alınacak.">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                  <button class="btn" type="submit">Taslağı Geri Al</button>
                </form>
              <?php endif; ?>
              <form method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/settings/reset" data-confirm="Tema ayarları paket varsayılanlarına dönecek.">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn" type="submit">Varsayılana Dön</button>
              </form>
            </div>
          </div>

          <form class="theme-settings-form" method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/draft" data-theme-studio-form>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">

            <?php foreach ($studioGroups as $groupIndex => $group): ?>
              <details class="theme-settings-group" data-theme-search-group id="theme-group-<?= htmlspecialchars((string) $group['key'], ENT_QUOTES, 'UTF-8') ?>"<?= ($groupIndex === 0 || !empty($error)) ? ' open' : '' ?>>
                <summary>
                  <span><strong><?= htmlspecialchars((string) $group['label'], ENT_QUOTES, 'UTF-8') ?></strong><?php if (!empty($group['description'])): ?><small><?= htmlspecialchars((string) $group['description'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></span>
                  <span><?= count((array) ($group['settings'] ?? [])) ?> ayar</span>
                </summary>
                <div class="theme-settings-grid">
                  <?php foreach (($group['settings'] ?? []) as $definition): ?>
                    <?php
                      $fieldKey = (string) $definition['key'];
                      $fieldType = (string) $definition['type'];
                      $value = (string) ($studioValues[$fieldKey] ?? '');
                      $fieldId = 'theme-setting-' . preg_replace('/[^a-zA-Z0-9_-]+/', '-', $fieldKey);
                      $options = is_array($definition['options'] ?? null) ? $definition['options'] : [];
                    ?>
                    <div class="theme-setting theme-setting--<?= htmlspecialchars($fieldType, ENT_QUOTES, 'UTF-8') ?>" data-theme-setting="<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>">
                      <div class="theme-setting__head">
                        <label for="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $definition['label'], ENT_QUOTES, 'UTF-8') ?></label>
                        <?php if ($fieldType === 'range'): ?><output for="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" data-theme-range-output><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></output><?php endif; ?>
                      </div>

                      <?php if ($fieldType === 'color'): ?>
                        <div class="theme-color-field">
                          <input id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" type="color" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>">
                          <code><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></code>
                        </div>
                      <?php elseif (in_array($fieldType, ['select','enum'], true)): ?>
                        <select id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]">
                          <?php foreach ($options as $optionKey => $label): ?><option value="<?= htmlspecialchars((string) $optionKey, ENT_QUOTES, 'UTF-8') ?>"<?= $value === (string) $optionKey ? ' selected' : '' ?>><?= htmlspecialchars($optionLabel($label), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                        </select>
                      <?php elseif ($fieldType === 'toggle'): ?>
                        <label class="theme-toggle" for="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" value="0">
                          <input id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" type="checkbox" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" value="1"<?= $value === '1' ? ' checked' : '' ?>>
                          <span aria-hidden="true"></span><strong><?= $value === '1' ? 'Açık' : 'Kapalı' ?></strong>
                        </label>
                      <?php elseif ($fieldType === 'range'): ?>
                        <input id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" type="range" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" min="<?= htmlspecialchars((string) ($definition['min'] ?? 0), ENT_QUOTES, 'UTF-8') ?>" max="<?= htmlspecialchars((string) ($definition['max'] ?? 100), ENT_QUOTES, 'UTF-8') ?>" step="<?= htmlspecialchars((string) ($definition['step'] ?? 1), ENT_QUOTES, 'UTF-8') ?>" data-theme-range>
                      <?php elseif ($fieldType === 'textarea'): ?>
                        <textarea id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" rows="5" maxlength="<?= (int) ($definition['max_length'] ?? 12000) ?>" placeholder="<?= htmlspecialchars((string) ($definition['placeholder'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?></textarea>
                      <?php elseif ($fieldType === 'image'): ?>
                        <div class="theme-image-field">
                          <input id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" type="text" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars((string) ($definition['placeholder'] ?? '/uploads/... veya theme://assets/...'), ENT_QUOTES, 'UTF-8') ?>" data-theme-image-input>
                          <button class="btn" type="button" data-theme-image-clear>Temizle</button>
                          <div class="theme-image-preview" data-theme-image-preview><?php if ($value !== '' && (str_starts_with($value, '/') || str_starts_with($value, 'https://'))): ?><img src="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" alt="Seçili görsel önizlemesi" loading="lazy" decoding="async"><?php else: ?><span class="muted">Görsel yolu seçilmedi.</span><?php endif; ?></div>
                        </div>
                      <?php elseif ($fieldType === 'url'): ?>
                        <input id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" type="text" inputmode="url" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars((string) ($definition['placeholder'] ?? 'https:// veya /site-yolu'), ENT_QUOTES, 'UTF-8') ?>">
                      <?php elseif ($fieldType === 'section_order'): ?>
                        <?php $ordered = array_values(array_filter(array_map('trim', explode(',', $value)))); $allKeys = array_values(array_unique(array_merge($ordered, array_map('strval', array_keys($options))))); ?>
                        <input id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" type="hidden" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" data-theme-order-value>
                        <ol class="theme-order-list" data-theme-order-list>
                          <?php foreach ($allKeys as $sectionKey): ?>
                            <li draggable="true" data-theme-order-item="<?= htmlspecialchars($sectionKey, ENT_QUOTES, 'UTF-8') ?>">
                              <span class="theme-order-handle" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'move']) ?></span>
                              <label><input type="checkbox" data-theme-order-enabled<?= in_array($sectionKey, $ordered, true) ? ' checked' : '' ?>> <span><?= htmlspecialchars($optionLabel($options[$sectionKey] ?? $sectionKey), ENT_QUOTES, 'UTF-8') ?></span></label>
                              <div><button type="button" class="btn" data-theme-order-move="up" aria-label="Yukarı taşı"><?= $this->render('components.ui.icon',['name'=>'arrow-up']) ?></button><button type="button" class="btn" data-theme-order-move="down" aria-label="Aşağı taşı"><?= $this->render('components.ui.icon',['name'=>'arrow-down']) ?></button></div>
                            </li>
                          <?php endforeach; ?>
                        </ol>
                      <?php else: ?>
                        <input id="<?= htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8') ?>" type="text" name="settings[<?= htmlspecialchars($fieldKey, ENT_QUOTES, 'UTF-8') ?>]" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" maxlength="<?= (int) ($definition['max_length'] ?? 500) ?>" placeholder="<?= htmlspecialchars((string) ($definition['placeholder'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                      <?php endif; ?>

                      <?php if (!empty($definition['help'])): ?><small class="theme-setting__help"><?= htmlspecialchars((string) $definition['help'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              </details>
            <?php endforeach; ?>

            <div class="theme-editor__savebar">
              <span class="muted" data-theme-dirty-state>Kaydedilmemiş değişiklik yok.</span>
              <div>
                <button class="btn" type="submit">Taslak Kaydet</button>
                <button class="btn btn-primary" type="submit" formaction="/admin/themes/<?= rawurlencode($selectedKey) ?>/draft/preview">Taslağı Önizle</button>
              </div>
            </div>
          </form>
        <?php else: ?>
          <div class="empty-state"><strong>Bu tema Tema Stüdyosu içinde düzenlenemiyor.</strong><span>Tema tanım dosyasını ve ayar şemasını kontrol et.</span></div>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <details class="theme-history">
    <summary class="theme-studio-section-head theme-history__summary">
      <span><span class="eyebrow">Paket Geçmişi</span><strong>Kurulum ve güncelleme geçmişi</strong></span>
      <span class="badge-label"><?= count($themeHistory ?? []) ?> kayıt · Aç</span>
    </summary>
    <?php if (empty($themeHistory)): ?>
      <div class="empty-state"><strong>Henüz tema paket geçmişi yok.</strong></div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>ID</th><th>Tema</th><th>İşlem</th><th>Sürüm</th><th>Durum</th><th>Yetkili</th><th>Tarih</th><th>Geri yükleme</th></tr></thead>
          <tbody>
          <?php foreach ($themeHistory as $history): ?>
            <?php $historyAction = (string) ($history['action'] ?? ''); $historyStatus = (string) ($history['status'] ?? ''); ?>
            <tr>
              <td>#<?= (int) $history['id'] ?></td>
              <td><?= htmlspecialchars((string) $history['theme_key'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars($historyActionLabel($historyAction), ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) ($history['from_version'] ?? '—'), ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars((string) ($history['to_version'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars($historyStatusLabel($historyStatus), ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) ($history['actor_username'] ?? 'sistem'), ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $history['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
              <td>
                <?php if ($historyAction === 'update' && $historyStatus === 'completed' && !empty($history['backup_path'])): ?>
                  <form method="post" action="/admin/themes/history/<?= (int) $history['id'] ?>/rollback" data-confirm="Bu tema güncellemesini yedek kopyadan geri yüklemek istiyor musun?">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn" type="submit">Geri yükle</button>
                  </form>
                <?php else: ?><span class="muted">—</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </details>
</section>
