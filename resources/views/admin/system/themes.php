<?php
$selectedKey = is_array($selectedTheme ?? null) ? (string) ($selectedTheme['key'] ?? '') : '';
$studioGroups = is_array($studio['schema']['groups'] ?? null) ? array_values($studio['schema']['groups']) : [];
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
$previewingTheme = null;
foreach (($themes ?? []) as $themeRow) {
    if (is_array($themeRow) && !empty($themeRow['preview'])) {
        $previewingTheme = $themeRow;
        break;
    }
}

$categorySpecs = [
    'appearance' => [
        'label' => 'Görünüm & Tasarım',
        'icon' => 'sparkles',
        'keys' => ['general', 'colors', 'typography', 'cards', 'mode', 'motion', 'texture', 'background', 'theme', 'palette'],
    ],
    'chrome' => [
        'label' => 'Üst Alan & Alt Bilgi',
        'icon' => 'layers',
        'keys' => ['header', 'navbar', 'hero', 'global_hero', 'slider', 'footer', 'sidebar'],
    ],
    'pages' => [
        'label' => 'Sayfa & Bölüm Yapıları',
        'icon' => 'book-open',
        'keys' => ['homepage', 'store', 'forum', 'profile', 'imagery', 'advanced', 'news', 'support', 'applications', 'servers', 'members', 'marketplace', 'legal'],
    ],
    'copy' => [
        'label' => 'Metin & Çeviriler',
        'icon' => 'file-text',
        'keys' => ['navigation', 'copy'],
    ],
    'custom' => [
        'label' => 'Tema Özel Ayarları',
        'icon' => 'package',
        'keys' => [],
    ],
];
$categorizedGroups = [];
foreach ($categorySpecs as $catKey => $catSpec) {
    $categorizedGroups[$catKey] = [
        'key' => $catKey,
        'label' => $catSpec['label'],
        'icon' => $catSpec['icon'],
        'items' => [],
    ];
}
$groupToCategory = [];
foreach ($studioGroups as $group) {
    $gKey = (string) ($group['key'] ?? '');
    $matchedCat = 'custom';
    if ($gKey !== '' && (str_starts_with($gKey, 'copy') || in_array($gKey, $categorySpecs['copy']['keys'], true))) {
        $matchedCat = 'copy';
    } else {
        foreach (['appearance', 'chrome', 'pages'] as $candidateCat) {
            if (in_array($gKey, $categorySpecs[$candidateCat]['keys'], true)) {
                $matchedCat = $candidateCat;
                break;
            }
        }
    }
    $categorizedGroups[$matchedCat]['items'][] = $group;
    $groupToCategory[$gKey] = [
        'key' => $matchedCat,
        'label' => $categorizedGroups[$matchedCat]['label'],
    ];
}
$categorizedGroups = array_values(array_filter($categorizedGroups, static fn(array $cat): bool => $cat['items'] !== []));

$requestedGroup = trim((string) ($_POST['active_group'] ?? $_GET['group'] ?? ''));
$validGroupKeys = array_map(static fn(array $group): string => (string) ($group['key'] ?? ''), $studioGroups);
$activeGroupKey = in_array($requestedGroup, $validGroupKeys, true) ? $requestedGroup : (string) ($validGroupKeys[0] ?? '');
$activeGroupMeta = null;
foreach ($studioGroups as $group) {
    if ((string) ($group['key'] ?? '') === $activeGroupKey) {
        $activeGroupMeta = $group;
        break;
    }
}
$activeCatLabel = $groupToCategory[$activeGroupKey]['label'] ?? 'Tema Ayarları';
$activeGroupLabel = (string) ($activeGroupMeta['label'] ?? $activeGroupKey);
$activeGroupFieldCount = count((array) ($activeGroupMeta['settings'] ?? []));
?>

<section class="admin-section theme-studio theme-studio-v3">
  <header class="theme-studio-hero theme-studio-v3__hero">
    <div>
      <div class="eyebrow">TEMA SİSTEMİ 2.0</div>
      <h1>Tema Stüdyosu</h1>
      <p>Tema ayarlarını sol kategorilerden seçerek düzenle ve doğrudan canlı temaya kaydet.</p>
    </div>
    <div class="theme-studio-hero__actions">
      <?php if (is_array($previewingTheme)): ?>
        <span class="theme-studio-preview-pill">Önizleme: <?= htmlspecialchars((string) ($previewingTheme['name'] ?? $previewingTheme['key'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
      <form method="post" action="/admin/themes/preview/clear">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
        <button class="btn<?= is_array($previewingTheme) ? ' btn-danger-outline' : '' ?>" type="submit"<?= !is_array($previewingTheme) ? ' disabled title="Şu anda aktif bir tema önizlemesi yok"' : '' ?>><?= $this->render('components.ui.icon',['name'=>'close']) ?> Önizlemeyi Kapat</button>
      </form>
      <a class="btn" href="/" target="_blank" rel="noopener"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?> Siteyi Aç</a>
    </div>
  </header>

  <section class="theme-studio-v3__summary theme-studio-v3__summary--compact" aria-label="Tema Stüdyosu özeti">
    <article><small>Kurulu tema</small><strong><?= count($themes ?? []) ?></strong></article>
    <article><small>Ayar grubu</small><strong><?= count($studioGroups) ?></strong></article>
    <article><small>Toplam ayar</small><strong><?= $studioFieldCount ?></strong></article>
  </section>

  <?php if (!empty($message)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Tema ayarları güncellendi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Tema Stüdyosu işlemi başarısız','message'=>(string)$error]) ?><?php endif; ?>

  <p class="notice">Ücretsiz sürüm varsayılan Default temasını içerir. Yeni tema paketi ekleme bu sürümde kapalıdır.</p>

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
          <a class="theme-card__preview" href="/admin/themes?theme=<?= rawurlencode($key) ?>#theme-editor" aria-label="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8') ?> ayarlarını aç">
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
            </div>
            <?php if (!empty($item['studio_error'])): ?><p class="notice error"><?= htmlspecialchars((string) $item['studio_error'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <div class="theme-card__actions">
              <a class="btn" href="/admin/themes?theme=<?= rawurlencode($key) ?>#theme-editor">Düzenle</a>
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
              <?php if ($key !== 'default' && empty($item['current'])): ?>
                <form method="post" action="/admin/themes/<?= rawurlencode($key) ?>/package/delete" data-confirm="Bu temayı kaldırmak istiyor musun?">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                  <button class="btn btn-danger-outline" type="submit">Temayı Sil</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if (is_array($selectedTheme ?? null)): ?>
    <section class="theme-editor" id="theme-editor" data-theme-active-group="<?= htmlspecialchars($activeGroupKey, ENT_QUOTES, 'UTF-8') ?>">
      <aside class="theme-editor__sidebar">
        <div class="theme-editor__identity">
          <div class="eyebrow">Düzenlenen Tema</div>
          <h2><?= htmlspecialchars((string) $selectedTheme['name'], ENT_QUOTES, 'UTF-8') ?></h2>
          <p><?= htmlspecialchars($selectedKey, ENT_QUOTES, 'UTF-8') ?> · v<?= htmlspecialchars((string) ($selectedTheme['version'] ?? 'eski sürüm'), ENT_QUOTES, 'UTF-8') ?></p>
          <div class="theme-editor__status">
            <?php if (!empty($selectedTheme['current'])): ?><span class="theme-badge theme-badge--active">Aktif</span><?php endif; ?>
            <?php if (!empty($selectedTheme['preview'])): ?><span class="theme-badge">Önizleniyor</span><?php endif; ?>
          </div>
        </div>

        <?php if (!empty($studioGroups)): ?>
          <div class="theme-editor__find" role="search">
            <label for="theme-settings-search">Ayar veya bölüm ara</label>
            <input id="theme-settings-search" type="search" placeholder="Renk, logo, başlık, hero…" autocomplete="off" data-theme-studio-search>
            <output data-theme-search-status aria-live="polite"><?= $studioFieldCount ?> ayar · <?= count($studioGroups) ?> grup</output>
          </div>

          <nav class="theme-editor__nav theme-sidebar-cats" aria-label="Tema ayar kategorileri">
            <?php foreach ($categorizedGroups as $category): ?>
              <?php
                $catContainsActive = false;
                foreach ($category['items'] as $catGroupItem) {
                    if ((string) ($catGroupItem['key'] ?? '') === $activeGroupKey) {
                        $catContainsActive = true;
                        break;
                    }
                }
              ?>
              <details class="theme-sidebar-cat" data-theme-cat="<?= htmlspecialchars((string) $category['key'], ENT_QUOTES, 'UTF-8') ?>"<?= $catContainsActive ? ' open' : '' ?>>
                <summary class="theme-sidebar-cat__summary">
                  <span class="theme-sidebar-cat__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => (string) $category['icon']]) ?></span>
                  <span class="theme-sidebar-cat__label"><?= htmlspecialchars((string) $category['label'], ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="theme-sidebar-cat__chevron" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => 'chevron-down']) ?></span>
                </summary>
                <div class="theme-sidebar-cat__items">
                  <?php foreach ($category['items'] as $group): ?>
                    <?php
                      $gKey = (string) ($group['key'] ?? '');
                      $gLabel = (string) ($group['label'] ?? $gKey);
                      $gCount = count((array) ($group['settings'] ?? []));
                      $isActiveBtn = $gKey === $activeGroupKey;
                    ?>
                    <button
                      type="button"
                      class="theme-sidebar-link<?= $isActiveBtn ? ' is-active' : '' ?>"
                      data-theme-group-trigger="<?= htmlspecialchars($gKey, ENT_QUOTES, 'UTF-8') ?>"
                      data-theme-cat-label="<?= htmlspecialchars((string) $category['label'], ENT_QUOTES, 'UTF-8') ?>"
                      data-theme-group-label="<?= htmlspecialchars($gLabel, ENT_QUOTES, 'UTF-8') ?>"
                      data-theme-group-count="<?= $gCount ?>"
                      aria-current="<?= $isActiveBtn ? 'page' : 'false' ?>"
                    >
                      <span><?= htmlspecialchars($gLabel, ENT_QUOTES, 'UTF-8') ?></span>
                      <small><?= $gCount ?></small>
                    </button>
                  <?php endforeach; ?>
                </div>
              </details>
            <?php endforeach; ?>
          </nav>
        <?php endif; ?>

        <?php if ($selectedKey !== 'default' && empty($selectedTheme['current'])): ?>
          <div class="theme-editor__side-actions">
            <form method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/package/delete" data-confirm="Bu temayı kaldırmak istiyor musun?">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
              <button class="btn btn-danger-outline" type="submit">Temayı Sil</button>
            </form>
          </div>
        <?php endif; ?>
      </aside>

      <div class="theme-editor__main">
        <?php if (!empty($selectedTheme['compatible']) && is_array($studio ?? null) && !empty($studioGroups)): ?>
          <div class="theme-editor__toolbar">
            <div>
              <strong data-theme-active-crumb><?= htmlspecialchars($activeCatLabel . ' / ' . $activeGroupLabel . ' · ' . $activeGroupFieldCount . ' ayar', ENT_QUOTES, 'UTF-8') ?></strong>
              <span class="muted">Değişiklikler kaydedildiği anda doğrudan tema ayarlarına uygulanır.</span>
            </div>
            <div class="theme-editor__toolbar-actions">
              <form method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/settings/reset" data-confirm="Tema ayarları paket varsayılanlarına dönecek.">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn" type="submit">Varsayılana Dön</button>
              </form>
            </div>
          </div>

          <div class="empty-state" data-theme-search-empty hidden>
            <strong>Aramayla eşleşen tema ayarı bulunamadı.</strong>
            <span>Arama kutusunu temizleyip sol menüden bir kategori seçebilirsin.</span>
          </div>

          <div class="theme-group-panels" data-theme-panels-wrap>
            <?php foreach ($studioGroups as $group): ?>
              <?php
                $gKey = (string) ($group['key'] ?? '');
                $gLabel = (string) ($group['label'] ?? $gKey);
                $gDesc = (string) ($group['description'] ?? '');
                $gSettings = (array) ($group['settings'] ?? []);
                $isActivePanel = $gKey === $activeGroupKey;
              ?>
              <section class="theme-group-panel<?= $isActivePanel ? ' is-active' : '' ?>" data-theme-group-panel="<?= htmlspecialchars($gKey, ENT_QUOTES, 'UTF-8') ?>" id="theme-group-<?= htmlspecialchars($gKey, ENT_QUOTES, 'UTF-8') ?>"<?= $isActivePanel ? '' : ' hidden' ?>>
                <form class="theme-settings-form" method="post" action="/admin/themes/<?= rawurlencode($selectedKey) ?>/draft" data-theme-studio-form data-theme-group-form="<?= htmlspecialchars($gKey, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="active_group" value="<?= htmlspecialchars($gKey, ENT_QUOTES, 'UTF-8') ?>">

                  <div class="theme-group-panel__head">
                    <div>
                      <span class="eyebrow"><?= htmlspecialchars($groupToCategory[$gKey]['label'] ?? 'Tema Ayarı', ENT_QUOTES, 'UTF-8') ?></span>
                      <h3><?= htmlspecialchars($gLabel, ENT_QUOTES, 'UTF-8') ?></h3>
                      <?php if ($gDesc !== ''): ?><p><?= htmlspecialchars($gDesc, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                    </div>
                    <span class="badge-label"><?= count($gSettings) ?> ayar</span>
                  </div>

                  <div class="theme-settings-grid">
                    <?php foreach ($gSettings as $definition): ?>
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

                  <div class="theme-editor__savebar">
                    <span class="muted" data-theme-dirty-state>Kaydedilmemiş değişiklik yok.</span>
                    <div>
                      <button class="btn btn-primary" type="submit"><?= $this->render('components.ui.icon', ['name' => 'check']) ?> Ayarları Kaydet</button>
                    </div>
                  </div>
                </form>
              </section>
            <?php endforeach; ?>
          </div>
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
