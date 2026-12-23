<?php
$state = is_array($homepageState ?? null) ? $homepageState : [];
$definitions = is_array($state['definitions'] ?? null) ? $state['definitions'] : [];
$sections = is_array($state['sections'] ?? null) ? $state['sections'] : [];
$enabledSectionCount = count(array_filter(
    $sections,
    static fn(array $section): bool => !empty($section['enabled'])
));
$expandBuilderItems = !empty($error);
?>

<section class="admin-section homepage-builder-admin homepage-builder-v3">
  <header class="admin-crud-page__head homepage-builder-v3__head">
    <div>
      <div class="eyebrow">HOMEPAGE SECTION BUILDER</div>
      <h1>Ana Sayfa Builder</h1>
      <p>Sectionları aç/kapat, sırala, varyant seç ve içerik ayarlarını yönet. Tek içerik ağacı responsive olarak tüm ekranlara uyarlanır.</p>
    </div>
    <div class="admin-detail-v3__actions">
      <?= $this->render('components.admin.status-badge',['value'=>!empty($state['has_override'])?'draft':'published','label'=>!empty($state['has_override'])?'Site Override Aktif':'Tema Varsayılanı']) ?>
      <a class="btn" href="/" target="_blank" rel="noopener"><?= $this->render('components.ui.icon',['name'=>'external-link']) ?> Siteyi Önizle</a>
    </div>
  </header>

  <section class="homepage-builder-v3__summary" aria-label="Homepage Builder özeti">
    <article><small>Aktif tema</small><strong><?= htmlspecialchars((string)($state['theme_key']??'theme'),ENT_QUOTES,'UTF-8') ?></strong></article>
    <article><small>Toplam section</small><strong><?= count($sections) ?></strong></article>
    <article><small>Etkin section</small><strong><?= $enabledSectionCount ?></strong></article>
    <article><small>Kaynak</small><strong><?= !empty($state['has_override'])?'Site Override':'Tema' ?></strong></article>
  </section>

  <?php if (!empty($message)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Homepage düzeni kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Homepage düzeni kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>

  <form method="post" action="/admin/homepage" data-homepage-builder>
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">

    <div class="homepage-builder-list" data-homepage-list>
      <?php foreach ($sections as $index => $section):
        if (!is_array($section)) continue;
        $key = (string) ($section['key'] ?? '');
        $definition = is_array($definitions[$key] ?? null) ? $definitions[$key] : [];
        $configSchema = is_array($definition['config'] ?? null) ? $definition['config'] : [];
        $config = is_array($section['config'] ?? null) ? $section['config'] : [];
      ?>
        <article class="homepage-builder-item homepage-builder-item--compact" draggable="true" data-home-section="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="order[]" value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>">
          <div class="homepage-builder-item-head">
            <div class="ui-cluster">
              <span class="homepage-drag-handle" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'move']) ?></span>
              <div>
                <div class="eyebrow">#<?= (int) $index + 1 ?> · <?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?></div>
                <h2><?= htmlspecialchars((string) ($section['label'] ?? $key), ENT_QUOTES, 'UTF-8') ?></h2>
              </div>
            </div>
            <div class="ui-cluster homepage-builder-item__controls">
              <button class="btn" type="button" data-home-move="up" aria-label="Yukarı taşı"><?= $this->render('components.ui.icon',['name'=>'arrow-up']) ?></button>
              <button class="btn" type="button" data-home-move="down" aria-label="Aşağı taşı"><?= $this->render('components.ui.icon',['name'=>'arrow-down']) ?></button>
              <label class="inline">
                <input type="checkbox" name="sections[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>][enabled]" value="1"<?= !empty($section['enabled']) ? ' checked' : '' ?>>
                Açık
              </label>
              <button
                class="btn homepage-builder-item__toggle"
                type="button"
                data-home-settings-toggle
                aria-expanded="<?= $expandBuilderItems ? 'true' : 'false' ?>"
                aria-controls="homepage-settings-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"
              ><?= $this->render('components.ui.icon',['name'=>'edit-3']) ?> Ayarlar</button>
            </div>
          </div>

          <div
            id="homepage-settings-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"
            class="homepage-builder-fields homepage-builder-item__settings"
            data-home-settings
            <?= $expandBuilderItems ? '' : 'hidden' ?>
          >
            <label>
              Varyant
              <select name="sections[<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>][variant]">
                <?php foreach (($definition['variants'] ?? []) as $variant): ?>
                  <option value="<?= htmlspecialchars((string) $variant, ENT_QUOTES, 'UTF-8') ?>"<?= (string) ($section['variant'] ?? '') === (string) $variant ? ' selected' : '' ?>><?= htmlspecialchars((string) $variant, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </label>

            <?php foreach ($configSchema as $configKey => $schema):
              if (!is_string($configKey) || !is_array($schema)) continue;
              $type = (string) ($schema['type'] ?? 'text');
              $value = $config[$configKey] ?? ($schema['default'] ?? '');
              $fieldName = 'sections[' . $key . '][config][' . $configKey . ']';
            ?>
              <?php if ($type === 'toggle'): ?>
                <label class="inline homepage-builder-toggle">
                  <input type="checkbox" name="<?= htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8') ?>" value="1"<?= !empty($value) ? ' checked' : '' ?>>
                  <?= htmlspecialchars((string) ($schema['label'] ?? $configKey), ENT_QUOTES, 'UTF-8') ?>
                </label>
              <?php elseif ($type === 'enum'): ?>
                <label>
                  <?= htmlspecialchars((string) ($schema['label'] ?? $configKey), ENT_QUOTES, 'UTF-8') ?>
                  <select name="<?= htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8') ?>">
                    <?php foreach (($schema['options'] ?? []) as $option): ?>
                      <option value="<?= htmlspecialchars((string) $option, ENT_QUOTES, 'UTF-8') ?>"<?= (string) $value === (string) $option ? ' selected' : '' ?>><?= htmlspecialchars((string) $option, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
              <?php elseif ($type === 'textarea' || $type === 'rich_html'): ?>
                <label class="homepage-builder-wide">
                  <?= htmlspecialchars((string) ($schema['label'] ?? $configKey), ENT_QUOTES, 'UTF-8') ?>
                  <textarea name="<?= htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8') ?>" rows="<?= $type === 'rich_html' ? '7' : '3' ?>"><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>
              <?php else: ?>
                <label>
                  <?= htmlspecialchars((string) ($schema['label'] ?? $configKey), ENT_QUOTES, 'UTF-8') ?>
                  <input type="<?= $type === 'number' ? 'number' : 'text' ?>" name="<?= htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?>"<?php if ($type === 'number'): ?> min="<?= (int) ($schema['min'] ?? 0) ?>" max="<?= (int) ($schema['max'] ?? 9999) ?>"<?php endif; ?>>
                </label>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="ui-cluster homepage-builder-actions">
      <button class="btn btn-primary" type="submit">Section Düzenini Kaydet</button>
      <span class="muted">Sıralama drag &amp; drop veya ↑ / ↓ butonlarıyla değiştirilebilir.</span>
    </div>
  </form>

  <form method="post" action="/admin/homepage/reset" class="homepage-builder-v3__reset">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
    <?= $this->render('components.admin.confirm-submit',['label'=>'Tema Varsayılanına Dön','variant'=>'danger','message'=>'Site homepage override silinecek ve aktif tema varsayılanına dönülecek. Devam edilsin mi?']) ?>
  </form>
</section>
