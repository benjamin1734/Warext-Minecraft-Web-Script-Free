<?php
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$localeRows = is_array($locales ?? null) ? $locales : [];
?>
<section class="admin-page-intro">
  <p class="eyebrow">YERELLEŞTİRME</p>
  <h1>Diller ve çeviri paketleri</h1>
  <p>Dahili diller Warext sürümüyle güncellenir. Harici JSON paketleri uygulama kodunu çalıştırmadan ek diller sağlar.</p>
</section>
<?php if (($message ?? '') !== ''): ?><div class="alert alert-success" role="status"><?= $escape($message) ?></div><?php endif; ?>
<?php if (($error ?? '') !== ''): ?><div class="alert alert-error" role="alert"><?= $escape($error) ?></div><?php endif; ?>
<div class="admin-card">
  <h2>Yüklü diller</h2>
  <div class="table-responsive"><table class="admin-table"><thead><tr><th>Dil</th><th>Kod</th><th>Yazım yönü</th><th>Kaynak</th><th>İşlem</th></tr></thead><tbody>
  <?php foreach ($localeRows as $localeRow): if (!is_array($localeRow)) continue; ?>
    <tr><td><strong><?= $escape($localeRow['native_name'] ?? '') ?></strong><small><?= $escape($localeRow['name'] ?? '') ?></small></td><td><code><?= $escape($localeRow['code'] ?? '') ?></code></td><td><?= ($localeRow['direction'] ?? 'ltr') === 'rtl' ? 'Sağdan sola' : 'Soldan sağa' ?></td><td><?= !empty($localeRow['builtin']) ? 'Dahili' : 'Harici JSON paketi' ?></td><td>
      <?php if (empty($localeRow['builtin'])): ?><form method="post" action="/admin/languages/<?= rawurlencode((string) $localeRow['code']) ?>/remove" onsubmit="return confirm('Bu harici dil paketini kaldırmak istiyor musun?')"><input type="hidden" name="_csrf" value="<?= $escape($csrf ?? '') ?>"><button class="btn btn-danger" type="submit">Kaldır</button></form><?php else: ?><span aria-label="Dahili diller kaldırılamaz">—</span><?php endif; ?>
    </td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<div class="admin-card">
  <h2>Harici dil paketi ekle</h2>
  <p>Yalnızca şablon biçimindeki JSON kabul edilir. Paket 2 MB ile sınırlıdır; HTML/çalıştırılabilir kod kabul edilmez. Boş çeviriler kaynak metni korur.</p>
  <p><a class="btn" href="/admin/languages/template">JSON şablonunu indir</a></p>
  <form method="post" action="/admin/languages" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf ?? '') ?>">
    <label for="language-pack">JSON dil paketi</label>
    <input id="language-pack" name="language_pack" type="file" accept="application/json,.json" required>
    <button class="btn btn-primary" type="submit">Dili yükle</button>
  </form>
</div>
