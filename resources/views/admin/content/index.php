<?php
$statusLabels = ['draft' => 'Taslak', 'scheduled' => 'Zamanlı', 'published' => 'Yayında', 'archived' => 'Arşiv'];
$levelLabels = ['info' => 'Bilgi', 'success' => 'Başarı', 'warning' => 'Uyarı', 'danger' => 'Kritik'];
$announcementCategories = ['server' => 'Sunucu', 'platform' => 'Platform', 'event' => 'Etkinlik', 'maintenance' => 'Bakım'];

$editType = is_string($editType ?? null) ? $editType : '';
$editRecord = is_array($editRecord ?? null) ? $editRecord : [];
$editPostTags = is_array($editPostTags ?? null) ? $editPostTags : [];
$editingCategory = $editType === 'category' && $editRecord !== [];
$editingPost = $editType === 'post' && $editRecord !== [];
$editingPage = $editType === 'page' && $editRecord !== [];
$editingAnnouncement = $editType === 'announcement' && $editRecord !== [];

$validAreas = ['categories', 'posts', 'pages', 'announcements', 'tags', 'comments'];
$requestedArea = is_string($activeArea ?? null) && in_array($activeArea, $validAreas, true)
    ? $activeArea
    : (in_array((string) ($_GET['area'] ?? ''), $validAreas, true) ? (string) $_GET['area'] : '');
$contentArea = $requestedArea !== '' ? $requestedArea : match ($editType) {
    'category' => 'categories',
    'post' => 'posts',
    'page' => 'pages',
    'announcement' => 'announcements',
    default => '',
};
$contentAction = is_string($activeAction ?? null) && $activeAction !== ''
    ? $activeAction
    : (string) ($_GET['action'] ?? 'list');

$dateTimeLocal = static function (mixed $value): string {
    $text = trim((string) $value);
    if ($text === '') {
        return '';
    }
    $ts = strtotime($text . ' UTC');
    return $ts === false ? '' : gmdate('Y-m-d\\TH:i', $ts);
};
$postTagValue = implode(', ', array_values(array_filter(array_map(
    static fn ($tag): string => is_array($tag) ? trim((string) ($tag['name'] ?? '')) : '',
    $editPostTags
))));

$categoryUsedSlugs = array_values(array_filter(array_map(static fn ($r): string => (string) ($r['slug'] ?? ''), $categories)));
$postUsedSlugs = array_values(array_filter(array_map(static fn ($r): string => (string) ($r['slug'] ?? ''), $posts)));
$pageUsedSlugs = array_values(array_filter(array_map(static fn ($r): string => (string) ($r['slug'] ?? ''), $pages)));
$announcementUsedSlugs = array_values(array_filter(array_map(static fn ($r): string => (string) ($r['slug'] ?? ''), $announcements)));

$categoryRows = [];
foreach ($categories as $row) {
    $rowId = (int) $row['id'];
    $categoryRows[] = [
        'cells' => [
            'name' => ['primary' => (string) $row['name'], 'secondary' => (string) ($row['slug'] ?? '')],
            'status' => ['status' => (int) $row['is_active'] === 1 ? 'active' : 'disabled', 'label' => (int) $row['is_active'] === 1 ? 'Aktif' : 'Pasif'],
            'order' => ['text' => (string) ($row['sort_order'] ?? 0)],
        ],
        'actions' => [
            ['label' => 'Düzenle', 'url' => '/admin/content?area=categories&edit_type=category&edit_id=' . $rowId . '#content-category-editor', 'icon' => 'edit-3'],
            ['label' => 'Sil', 'method' => 'post', 'variant' => 'danger', 'url' => '/admin/content/categories/' . $rowId . '/delete' . ($contentArea !== '' ? '?area=' . rawurlencode($contentArea) : ''), 'confirm' => 'Bu kategori kalıcı olarak silinecek. Bağlı haberlerin kategorisi sıfırlanacaktır. Devam edilsin mi?', 'icon' => 'trash-2'],
        ],
    ];
}
$postRows = [];
foreach ($posts as $row) {
    $rowId = (int) $row['id'];
    $postRows[] = [
        'cells' => [
            'title' => ['primary' => (string) $row['title'], 'secondary' => (string) ($row['slug'] ?? '')],
            'status' => ['status' => (string) $row['status'], 'label' => $statusLabels[(string) $row['status']] ?? (string) $row['status']],
            'date' => ['text' => (string) ($row['published_at'] ?? $row['scheduled_at'] ?? $row['created_at'] ?? '')],
        ],
        'actions' => [
            ['label' => 'Düzenle', 'url' => '/admin/content?area=posts&edit_type=post&edit_id=' . $rowId . '#content-post-editor', 'icon' => 'edit-3'],
            ['label' => 'Sil', 'method' => 'post', 'variant' => 'danger', 'url' => '/admin/content/posts/' . $rowId . '/delete' . ($contentArea !== '' ? '?area=' . rawurlencode($contentArea) : ''), 'confirm' => 'Bu haber kalıcı olarak silinecek. Devam edilsin mi?', 'icon' => 'trash-2'],
        ],
    ];
}
$pageRows = [];
foreach ($pages as $row) {
    $rowId = (int) $row['id'];
    $pageRows[] = [
        'cells' => [
            'title' => ['primary' => (string) $row['title'], 'secondary' => (string) ($row['slug'] ?? '')],
            'type' => ['text' => (string) ($row['page_type'] ?? 'static')],
            'status' => ['status' => (string) $row['status'], 'label' => $statusLabels[(string) $row['status']] ?? (string) $row['status']],
        ],
        'actions' => [
            ['label' => 'Düzenle', 'url' => '/admin/content?area=pages&edit_type=page&edit_id=' . $rowId . '#content-page-editor', 'icon' => 'edit-3'],
            ['label' => 'Sil', 'method' => 'post', 'variant' => 'danger', 'url' => '/admin/content/pages/' . $rowId . '/delete' . ($contentArea !== '' ? '?area=' . rawurlencode($contentArea) : ''), 'confirm' => 'Bu sayfa kalıcı olarak silinecek. Devam edilsin mi?', 'icon' => 'trash-2'],
        ],
    ];
}
$announcementRows = [];
foreach ($announcements as $row) {
    $rowId = (int) $row['id'];
    $announcementRows[] = [
        'cells' => [
            'title' => ['primary' => (string) $row['title'], 'secondary' => (string) ($row['slug'] ?? '')],
            'category' => ['status' => (string) ($row['category'] ?? 'server'), 'label' => $announcementCategories[(string) ($row['category'] ?? 'server')] ?? 'Sunucu'],
            'level' => ['status' => (string) ($row['level'] ?? 'info'), 'label' => $levelLabels[(string) ($row['level'] ?? 'info')] ?? (string) ($row['level'] ?? 'info')],
            'status' => ['status' => (string) $row['status'], 'label' => $statusLabels[(string) $row['status']] ?? (string) $row['status']],
        ],
        'actions' => [
            ['label' => 'Düzenle', 'url' => '/admin/content?area=announcements&edit_type=announcement&edit_id=' . $rowId . '#content-announcement-editor', 'icon' => 'edit-3'],
            ['label' => 'Sil', 'method' => 'post', 'variant' => 'danger', 'url' => '/admin/content/announcements/' . $rowId . '/delete' . ($contentArea !== '' ? '?area=' . rawurlencode($contentArea) : ''), 'confirm' => 'Bu duyuru kalıcı olarak silinecek. Devam edilsin mi?', 'icon' => 'trash-2'],
        ],
    ];
}

$showCategories = $contentArea === '' || $contentArea === 'categories';
$showPosts = $contentArea === '' || $contentArea === 'posts';
$showPages = $contentArea === '' || $contentArea === 'pages';
$showAnnouncements = $contentArea === '' || $contentArea === 'announcements';
$showTags = $contentArea === 'tags';
$showComments = $contentArea === '' || $contentArea === 'comments';
?>
<section class="admin-section admin-community-v3 admin-content-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">İÇERİK &amp; TOPLULUK</div><h1>İçerik Yönetimi</h1><p>Haber, duyuru, statik/yasal sayfa ve yorum moderasyonunu tek merkezden yönet.</p></div>
    <a class="btn" href="/haberler"><?= $this->render('components.ui.icon', ['name' => 'external-link']) ?> Haberleri Aç</a>
  </header>

  <nav class="admin-content-hub" aria-label="İçerik bölümleri">
    <a href="/admin/content" class="btn<?= $contentArea === '' ? ' btn-primary' : '' ?>">Genel bakış</a>
    <a href="/admin/content?area=categories" class="btn<?= $contentArea === 'categories' ? ' btn-primary' : '' ?>">Kategoriler (<?= count($categoryRows) ?>)</a>
    <a href="/admin/content?area=posts" class="btn<?= $contentArea === 'posts' ? ' btn-primary' : '' ?>">Haberler (<?= count($postRows) ?>)</a>
    <a href="/admin/content?area=pages" class="btn<?= $contentArea === 'pages' ? ' btn-primary' : '' ?>">Sayfalar (<?= count($pageRows) ?>)</a>
    <a href="/admin/content?area=announcements" class="btn<?= $contentArea === 'announcements' ? ' btn-primary' : '' ?>">Duyurular (<?= count($announcementRows) ?>)</a>
    <a href="/admin/content?area=tags" class="btn<?= $contentArea === 'tags' ? ' btn-primary' : '' ?>">Etiketler (<?= count($tags) ?>)</a>
    <a href="/admin/content?area=comments" class="btn<?= $contentArea === 'comments' ? ' btn-primary' : '' ?>">Yorumlar (<?= count($comments) + count($announcementComments) ?>)</a>
  </nav>

  <?php if ($contentArea === '' && $editType === ''): ?>
    <div class="admin-content-action" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
      <a class="btn btn-primary" href="/admin/content?area=posts&amp;action=create#content-post-editor">+ Yeni Haber Ekle</a>
      <a class="btn" href="/admin/content?area=announcements&amp;action=create#content-announcement-editor">+ Yeni Duyuru Ekle</a>
      <a class="btn" href="/admin/content?area=categories&amp;action=create#content-category-editor">+ Yeni Kategori Ekle</a>
      <a class="btn" href="/admin/content?area=pages&amp;action=create#content-page-editor">+ Yeni Sayfa Ekle</a>
    </div>
  <?php elseif (in_array($contentArea, ['categories', 'posts', 'pages', 'announcements'], true) && $contentAction !== 'create' && $editType === ''): ?>
    <div class="admin-content-action" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
      <a class="btn btn-primary" href="/admin/content?area=<?= rawurlencode($contentArea) ?>&amp;action=create">+ Yeni kayıt ekle</a>
    </div>
  <?php endif; ?>

  <?php if (!empty($message)): ?><?= $this->render('components.ui.feedback', ['kind' => 'alert', 'variant' => 'success', 'title' => 'Kaydedildi', 'message' => (string) $message]) ?><?php endif; ?>
  <?php if (!empty($error)): ?><?= $this->render('components.ui.feedback', ['kind' => 'alert', 'variant' => 'danger', 'title' => 'İşlem tamamlanamadı', 'message' => (string) $error]) ?><?php endif; ?>

  <div class="admin-community-editor-grid">
    <?php if ($contentArea === 'categories' && ($contentAction === 'create' || $editingCategory)): ?>
    <details id="content-category-editor" class="admin-workspace-disclosure" open>
      <summary class="admin-workspace-disclosure__summary">
        <span><strong><?= $editingCategory ? 'Kategoriyi Düzenle' : 'Yeni Haber Kategorisi' ?></strong><small>Kategori adı, otomatik adres, açıklama ve sıralama</small></span>
        <span class="admin-workspace-disclosure__meta">Formu Gizle / Aç</span>
      </summary>
      <div class="admin-workspace-disclosure__body">
        <section class="admin-crud-card">
          <div class="admin-crud-card__head">
            <div><div class="eyebrow">KATEGORİ</div><h2><?= $editingCategory ? 'Kategoriyi Düzenle' : 'Haber Kategorisi Ekle' ?></h2></div>
            <div style="display:flex;gap:8px;align-items:center;">
              <?php if ($editingCategory): ?><a class="btn btn-small" href="/admin/content?area=categories&amp;action=create#content-category-editor">+ Yeni kategori oluştur</a><?php endif; ?>
              <a class="btn btn-small" href="/admin/content?area=categories">Listeye Dön</a>
            </div>
          </div>
          <form method="post" action="/admin/content/categories/save?area=categories" data-admin-form data-auto-slug-form data-used-slugs="<?= htmlspecialchars(json_encode($categoryUsedSlugs, JSON_UNESCAPED_UNICODE) ?: '[]', ENT_QUOTES, 'UTF-8') ?>" data-editing="<?= $editingCategory ? '1' : '0' ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="area" value="categories">
            <?php if ($editingCategory): ?><input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>"><?php else: ?><input type="hidden" name="slug" value=""><?php endif; ?>
            <?= $this->render('components.admin.form-field', ['name' => 'name', 'label' => 'Ad', 'value' => $editingCategory ? (string) ($editRecord['name'] ?? '') : '', 'maxlength' => 120, 'required' => true, 'attributes' => $editingCategory ? [] : ['data-auto-slug-name' => '1']]) ?>
            <?php if ($editingCategory): ?>
              <?= $this->render('components.admin.form-field', ['name' => 'slug', 'label' => 'Adres adı (slug)', 'value' => (string) ($editRecord['slug'] ?? ''), 'maxlength' => 160]) ?>
            <?php else: ?>
              <div class="admin-form-field"><span>Otomatik adres (slug)</span><div class="admin-auto-slug-preview"><code data-auto-slug-preview>kategori</code><small>Kategori adından otomatik üretilir ve çakışırsa numara eklenir.</small></div></div>
            <?php endif; ?>
            <?= $this->render('components.admin.form-field', ['name' => 'description', 'label' => 'Açıklama', 'value' => $editingCategory ? (string) ($editRecord['description'] ?? '') : '', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 500]) ?>
            <?= $this->render('components.admin.form-field', ['name' => 'sort_order', 'label' => 'Sıra', 'type' => 'number', 'value' => $editingCategory ? (string) ($editRecord['sort_order'] ?? 0) : '0']) ?>
            <label class="inline"><input name="is_active" type="checkbox" value="1"<?= !$editingCategory || (int) ($editRecord['is_active'] ?? 0) === 1 ? ' checked' : '' ?>> Aktif</label>
            <button class="btn btn-primary" type="submit">Kategoriyi Kaydet</button>
          </form>
        </section>
      </div>
    </details>
    <?php endif; ?>

    <?php if ($contentArea === 'posts' && ($contentAction === 'create' || $editingPost)): ?>
    <details id="content-post-editor" class="admin-workspace-disclosure admin-community-editor-grid__wide" open>
      <summary class="admin-workspace-disclosure__summary">
        <span><strong><?= $editingPost ? 'Haberi Düzenle' : 'Yeni Haber / Blog Yazısı' ?></strong><small>Başlık, otomatik adres, görsel, içerik, yayın durumu ve SEO</small></span>
        <span class="admin-workspace-disclosure__meta">Formu Gizle / Aç</span>
      </summary>
      <div class="admin-workspace-disclosure__body">
        <section class="admin-crud-card admin-community-editor-grid__wide">
          <div class="admin-crud-card__head">
            <div><div class="eyebrow">HABER</div><h2><?= $editingPost ? 'Haberi Düzenle' : 'Yeni Haber / Blog Yazısı' ?></h2></div>
            <div style="display:flex;gap:8px;align-items:center;">
              <?php if ($editingPost): ?><a class="btn btn-small" href="/admin/content?area=posts&amp;action=create#content-post-editor">+ Yeni haber oluştur</a><?php endif; ?>
              <a class="btn btn-small" href="/admin/content?area=posts">Listeye Dön</a>
            </div>
          </div>
          <form method="post" action="/admin/content/posts/save?area=posts" data-admin-form data-auto-slug-form data-used-slugs="<?= htmlspecialchars(json_encode($postUsedSlugs, JSON_UNESCAPED_UNICODE) ?: '[]', ENT_QUOTES, 'UTF-8') ?>" data-editing="<?= $editingPost ? '1' : '0' ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="area" value="posts">
            <?php if ($editingPost): ?><input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>"><?php else: ?><input type="hidden" name="slug" value=""><?php endif; ?>
            <div class="admin-form-grid">
              <label class="admin-form-field"><span>Kategori</span><select name="category_id"><option value="">Kategori yok</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"<?= $editingPost && (int) ($editRecord['category_id'] ?? 0) === (int) $category['id'] ? ' selected' : '' ?>><?= htmlspecialchars((string) $category['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
              <?= $this->render('components.admin.form-field', ['name' => 'title', 'label' => 'Başlık', 'value' => $editingPost ? (string) ($editRecord['title'] ?? '') : '', 'maxlength' => 190, 'required' => true, 'attributes' => $editingPost ? [] : ['data-auto-slug-name' => '1']]) ?>
              <?php if ($editingPost): ?>
                <?= $this->render('components.admin.form-field', ['name' => 'slug', 'label' => 'Adres adı (slug)', 'value' => (string) ($editRecord['slug'] ?? ''), 'maxlength' => 190, 'required' => true]) ?>
              <?php else: ?>
                <div class="admin-form-field"><span>Otomatik adres (slug)</span><div class="admin-auto-slug-preview"><code data-auto-slug-preview>haber</code><small>Başlıktan otomatik üretilir.</small></div></div>
              <?php endif; ?>
            </div>
            <?= $this->render('components.admin.form-field', ['name' => 'excerpt', 'label' => 'Özet', 'value' => $editingPost ? (string) ($editRecord['excerpt'] ?? '') : '', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 500]) ?>
            <?= $this->render('components.admin.media-field', ['name' => 'cover_image_url', 'label' => 'Kapak görseli', 'value' => $editingPost ? (string) ($editRecord['cover_image_url'] ?? '') : '']) ?>
            <?= $this->render('components.admin.form-field', ['name' => 'body_html', 'label' => 'İçerik', 'value' => $editingPost ? (string) ($editRecord['body_html'] ?? '') : '', 'type' => 'textarea', 'rows' => 12, 'maxlength' => 20000, 'required' => true, 'richEditor' => true]) ?>
            <div class="admin-form-grid">
              <?= $this->render('components.admin.form-field', ['name' => 'tags', 'label' => 'Etiketler', 'value' => $editingPost ? $postTagValue : '', 'placeholder' => 'duyuru, sunucu, güncelleme']) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'meta_description', 'label' => 'Meta açıklama', 'value' => $editingPost ? (string) ($editRecord['meta_description'] ?? '') : '', 'maxlength' => 255]) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'status', 'label' => 'Durum', 'value' => $editingPost ? (string) ($editRecord['status'] ?? 'published') : 'published', 'type' => 'select', 'options' => ['draft' => 'Taslak', 'scheduled' => 'Zamanlı', 'published' => 'Yayında']]) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'scheduled_at', 'label' => 'Zamanlı yayın (UTC)', 'value' => $editingPost ? $dateTimeLocal($editRecord['scheduled_at'] ?? null) : '', 'type' => 'datetime-local']) ?>
            </div>
            <label class="inline"><input name="allow_comments" type="checkbox" value="1"<?= !$editingPost || (int) ($editRecord['allow_comments'] ?? 0) === 1 ? ' checked' : '' ?>> Yorumlara izin ver</label>
            <button class="btn btn-primary" type="submit">Haberi Kaydet</button>
          </form>
        </section>
      </div>
    </details>
    <?php endif; ?>

    <?php if ($contentArea === 'pages' && ($contentAction === 'create' || $editingPage)): ?>
    <details id="content-page-editor" class="admin-workspace-disclosure admin-community-editor-grid__wide" open>
      <summary class="admin-workspace-disclosure__summary">
        <span><strong><?= $editingPage ? 'Sayfayı Düzenle' : 'Yeni Statik / Yasal Sayfa' ?></strong><small>Sayfa içeriği, yayın ve footer görünürlüğü</small></span>
        <span class="admin-workspace-disclosure__meta">Formu Gizle / Aç</span>
      </summary>
      <div class="admin-workspace-disclosure__body">
        <section class="admin-crud-card admin-community-editor-grid__wide">
          <div class="admin-crud-card__head">
            <div><div class="eyebrow">SAYFA</div><h2><?= $editingPage ? 'Sayfayı Düzenle' : 'Statik / Yasal Sayfa' ?></h2></div>
            <div style="display:flex;gap:8px;align-items:center;">
              <?php if ($editingPage): ?><a class="btn btn-small" href="/admin/content?area=pages&amp;action=create#content-page-editor">+ Yeni sayfa oluştur</a><?php endif; ?>
              <a class="btn btn-small" href="/admin/content?area=pages">Listeye Dön</a>
            </div>
          </div>
          <form method="post" action="/admin/content/pages/save?area=pages" data-admin-form data-auto-slug-form data-used-slugs="<?= htmlspecialchars(json_encode($pageUsedSlugs, JSON_UNESCAPED_UNICODE) ?: '[]', ENT_QUOTES, 'UTF-8') ?>" data-editing="<?= $editingPage ? '1' : '0' ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="area" value="pages">
            <?php if ($editingPage): ?><input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>"><?php else: ?><input type="hidden" name="slug" value=""><?php endif; ?>
            <div class="admin-form-grid">
              <?= $this->render('components.admin.form-field', ['name' => 'title', 'label' => 'Başlık', 'value' => $editingPage ? (string) ($editRecord['title'] ?? '') : '', 'maxlength' => 190, 'required' => true, 'attributes' => $editingPage ? [] : ['data-auto-slug-name' => '1']]) ?>
              <?php if ($editingPage): ?>
                <?= $this->render('components.admin.form-field', ['name' => 'slug', 'label' => 'Adres adı (slug)', 'value' => (string) ($editRecord['slug'] ?? ''), 'maxlength' => 190, 'required' => true]) ?>
              <?php else: ?>
                <div class="admin-form-field"><span>Otomatik adres (slug)</span><div class="admin-auto-slug-preview"><code data-auto-slug-preview>sayfa</code><small>Sayfa başlığından otomatik üretilir.</small></div></div>
              <?php endif; ?>
              <?= $this->render('components.admin.form-field', ['name' => 'page_type', 'label' => 'Tür', 'value' => $editingPage ? (string) ($editRecord['page_type'] ?? 'static') : 'static', 'required' => true]) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'meta_description', 'label' => 'Meta açıklama', 'value' => $editingPage ? (string) ($editRecord['meta_description'] ?? '') : '', 'maxlength' => 255]) ?>
            </div>
            <?= $this->render('components.admin.form-field', ['name' => 'body_html', 'label' => 'İçerik', 'value' => $editingPage ? (string) ($editRecord['content_html'] ?? '') : '', 'type' => 'textarea', 'rows' => 10, 'maxlength' => 20000, 'required' => true, 'richEditor' => true]) ?>
            <div class="admin-form-grid">
              <?= $this->render('components.admin.form-field', ['name' => 'status', 'label' => 'Durum', 'value' => $editingPage ? (string) ($editRecord['status'] ?? 'published') : 'published', 'type' => 'select', 'options' => ['draft' => 'Taslak', 'scheduled' => 'Zamanlı', 'published' => 'Yayında']]) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'scheduled_at', 'label' => 'Zamanlı yayın (UTC)', 'value' => $editingPage ? $dateTimeLocal($editRecord['scheduled_at'] ?? null) : '', 'type' => 'datetime-local']) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'sort_order', 'label' => 'Sıra', 'type' => 'number', 'value' => $editingPage ? (string) ($editRecord['sort_order'] ?? 0) : '0']) ?>
            </div>
            <label class="inline"><input name="show_in_footer" type="checkbox" value="1"<?= $editingPage && (int) ($editRecord['show_in_footer'] ?? 0) === 1 ? ' checked' : '' ?>> Footer'da göster</label>
            <button class="btn btn-primary" type="submit">Sayfayı Kaydet</button>
          </form>
        </section>
      </div>
    </details>
    <?php endif; ?>

    <?php if ($contentArea === 'announcements' && ($contentAction === 'create' || $editingAnnouncement)): ?>
    <details id="content-announcement-editor" class="admin-workspace-disclosure admin-community-editor-grid__wide" open>
      <summary class="admin-workspace-disclosure__summary">
        <span><strong><?= $editingAnnouncement ? 'Duyuruyu Düzenle' : 'Yeni Duyuru' ?></strong><small>Kategori, öncelik ve yayın aralığı</small></span>
        <span class="admin-workspace-disclosure__meta">Formu Gizle / Aç</span>
      </summary>
      <div class="admin-workspace-disclosure__body">
        <section class="admin-crud-card admin-community-editor-grid__wide">
          <div class="admin-crud-card__head">
            <div><div class="eyebrow">DUYURU</div><h2><?= $editingAnnouncement ? 'Duyuruyu Düzenle' : 'Yeni Duyuru' ?></h2></div>
            <div style="display:flex;gap:8px;align-items:center;">
              <?php if ($editingAnnouncement): ?><a class="btn btn-small" href="/admin/content?area=announcements&amp;action=create#content-announcement-editor">+ Yeni duyuru oluştur</a><?php endif; ?>
              <a class="btn btn-small" href="/admin/content?area=announcements">Listeye Dön</a>
            </div>
          </div>
          <form method="post" action="/admin/content/announcements/save?area=announcements" data-admin-form data-auto-slug-form data-used-slugs="<?= htmlspecialchars(json_encode($announcementUsedSlugs, JSON_UNESCAPED_UNICODE) ?: '[]', ENT_QUOTES, 'UTF-8') ?>" data-editing="<?= $editingAnnouncement ? '1' : '0' ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="area" value="announcements">
            <?php if ($editingAnnouncement): ?><input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>"><?php else: ?><input type="hidden" name="slug" value=""><?php endif; ?>
            <div class="admin-form-grid">
              <?= $this->render('components.admin.form-field', ['name' => 'title', 'label' => 'Başlık', 'value' => $editingAnnouncement ? (string) ($editRecord['title'] ?? '') : '', 'maxlength' => 190, 'required' => true, 'attributes' => $editingAnnouncement ? [] : ['data-auto-slug-name' => '1']]) ?>
              <?php if ($editingAnnouncement): ?>
                <?= $this->render('components.admin.form-field', ['name' => 'slug', 'label' => 'Adres adı (slug)', 'value' => (string) ($editRecord['slug'] ?? ''), 'maxlength' => 190, 'required' => true]) ?>
              <?php else: ?>
                <div class="admin-form-field"><span>Otomatik adres (slug)</span><div class="admin-auto-slug-preview"><code data-auto-slug-preview>duyuru</code><small>Duyuru başlığından otomatik üretilir.</small></div></div>
              <?php endif; ?>
            </div>
            <?= $this->render('components.admin.form-field', ['name' => 'body_html', 'label' => 'İçerik', 'value' => $editingAnnouncement ? (string) ($editRecord['body_html'] ?? '') : '', 'type' => 'textarea', 'rows' => 8, 'maxlength' => 20000, 'required' => true, 'richEditor' => true]) ?>
            <div class="admin-form-grid">
              <?= $this->render('components.admin.form-field', ['name' => 'category', 'label' => 'Kategori', 'value' => $editingAnnouncement ? (string) ($editRecord['category'] ?? 'server') : 'server', 'type' => 'select', 'options' => $announcementCategories]) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'level', 'label' => 'Seviye', 'value' => $editingAnnouncement ? (string) ($editRecord['level'] ?? 'info') : 'info', 'type' => 'select', 'options' => $levelLabels]) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'status', 'label' => 'Durum', 'value' => $editingAnnouncement ? (string) ($editRecord['status'] ?? 'published') : 'published', 'type' => 'select', 'options' => ['draft' => 'Taslak', 'scheduled' => 'Zamanlı', 'published' => 'Yayında']]) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'starts_at', 'label' => 'Başlangıç (UTC)', 'value' => $editingAnnouncement ? $dateTimeLocal($editRecord['starts_at'] ?? null) : '', 'type' => 'datetime-local']) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'ends_at', 'label' => 'Bitiş (UTC)', 'value' => $editingAnnouncement ? $dateTimeLocal($editRecord['ends_at'] ?? null) : '', 'type' => 'datetime-local']) ?>
              <?= $this->render('components.admin.form-field', ['name' => 'scheduled_at', 'label' => 'Zamanlı yayın (UTC)', 'value' => $editingAnnouncement ? $dateTimeLocal($editRecord['scheduled_at'] ?? null) : '', 'type' => 'datetime-local']) ?>
            </div>
            <button class="btn btn-primary" type="submit">Duyuruyu Kaydet</button>
          </form>
        </section>
      </div>
    </details>
    <?php endif; ?>
  </div>

  <div class="admin-community-record-grid">
    <?php if ($showPosts): ?>
    <details class="admin-content-record-accordion admin-community-editor-grid__wide" data-content-panel="posts" open>
      <summary class="admin-content-record-accordion__summary"><span><strong>Haberler</strong><small>Yayımlanan, zamanlı ve taslak haberler</small></span><span class="admin-content-record-accordion__count"><?= count($postRows) ?> kayıt · Aç / Kapat</span></summary>
      <section class="admin-crud-panel">
        <header><h2>Haberler</h2><div style="display:flex;gap:8px;align-items:center;"><a class="btn btn-small btn-primary" href="/admin/content?area=posts&amp;action=create#content-post-editor">+ Haber Ekle</a><span><?= count($postRows) ?></span></div></header>
        <?= $this->render('components.admin.data-table', ['columns' => [['key' => 'title', 'label' => 'Haber'], ['key' => 'status', 'label' => 'Durum'], ['key' => 'date', 'label' => 'Tarih']], 'rows' => $postRows, 'emptyTitle' => 'Henüz haber yok', 'csrf' => $csrf]) ?>
      </section>
    </details>
    <?php endif; ?>

    <?php if ($showAnnouncements): ?>
    <details class="admin-content-record-accordion admin-community-editor-grid__wide" data-content-panel="announcements" open>
      <summary class="admin-content-record-accordion__summary"><span><strong>Duyurular</strong><small>Aktif ve planlı duyuru kayıtları</small></span><span class="admin-content-record-accordion__count"><?= count($announcementRows) ?> kayıt · Aç / Kapat</span></summary>
      <section class="admin-crud-panel">
        <header><h2>Duyurular</h2><div style="display:flex;gap:8px;align-items:center;"><a class="btn btn-small btn-primary" href="/admin/content?area=announcements&amp;action=create#content-announcement-editor">+ Duyuru Ekle</a><span><?= count($announcementRows) ?></span></div></header>
        <?= $this->render('components.admin.data-table', ['columns' => [['key' => 'title', 'label' => 'Duyuru'], ['key' => 'category', 'label' => 'Kategori'], ['key' => 'level', 'label' => 'Seviye'], ['key' => 'status', 'label' => 'Durum']], 'rows' => $announcementRows, 'emptyTitle' => 'Henüz duyuru yok', 'csrf' => $csrf]) ?>
      </section>
    </details>
    <?php endif; ?>

    <?php if ($showCategories): ?>
    <details class="admin-content-record-accordion" data-content-panel="categories" open>
      <summary class="admin-content-record-accordion__summary"><span><strong>Kategoriler</strong><small>Haber kategorileri</small></span><span class="admin-content-record-accordion__count"><?= count($categoryRows) ?> kayıt · Aç / Kapat</span></summary>
      <section class="admin-crud-panel">
        <header><h2>Kategoriler</h2><div style="display:flex;gap:8px;align-items:center;"><a class="btn btn-small btn-primary" href="/admin/content?area=categories&amp;action=create#content-category-editor">+ Kategori Ekle</a><span><?= count($categoryRows) ?></span></div></header>
        <?= $this->render('components.admin.data-table', ['columns' => [['key' => 'name', 'label' => 'Kategori'], ['key' => 'status', 'label' => 'Durum'], ['key' => 'order', 'label' => 'Sıra']], 'rows' => $categoryRows, 'emptyTitle' => 'Henüz kategori yok', 'csrf' => $csrf]) ?>
      </section>
    </details>
    <?php endif; ?>

    <?php if ($showPages): ?>
    <details class="admin-content-record-accordion" data-content-panel="pages" open>
      <summary class="admin-content-record-accordion__summary"><span><strong>Sayfalar</strong><small>Statik sayfalar ve kurallar</small></span><span class="admin-content-record-accordion__count"><?= count($pageRows) ?> kayıt · Aç / Kapat</span></summary>
      <section class="admin-crud-panel">
        <header><h2>Sayfalar</h2><div style="display:flex;gap:8px;align-items:center;"><a class="btn btn-small btn-primary" href="/admin/content?area=pages&amp;action=create#content-page-editor">+ Sayfa Ekle</a><span><?= count($pageRows) ?></span></div></header>
        <?= $this->render('components.admin.data-table', ['columns' => [['key' => 'title', 'label' => 'Sayfa'], ['key' => 'type', 'label' => 'Tür'], ['key' => 'status', 'label' => 'Durum']], 'rows' => $pageRows, 'emptyTitle' => 'Henüz sayfa yok', 'csrf' => $csrf]) ?>
      </section>
    </details>
    <?php endif; ?>
  </div>

  <?php if ($showTags): ?>
  <details class="admin-content-record-accordion" data-content-panel="tags" open>
    <summary class="admin-content-record-accordion__summary"><span><strong>Etiketler</strong><small>İçerik etiketleri</small></span><span class="admin-content-record-accordion__count"><?= count($tags) ?> kayıt · Aç / Kapat</span></summary>
    <section class="admin-crud-panel admin-community-tags">
      <header><h2>Etiketler</h2><span><?= count($tags) ?></span></header>
      <div class="category-chips"><?php foreach ($tags as $tag): ?><span class="chip">#<?= htmlspecialchars((string) $tag['name'], ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?><?php if (empty($tags)): ?><span class="muted">Henüz etiket yok. Haber eklerken etiket tanımlayabilirsiniz.</span><?php endif; ?></div>
    </section>
  </details>
  <?php endif; ?>

  <?php if ($showComments): ?>
  <details class="admin-content-record-accordion" data-content-panel="comments"<?= $contentArea === 'comments' ? ' open' : '' ?>>
    <summary class="admin-content-record-accordion__summary"><span><strong>Son Yorumlar</strong><small>Haber yorumları ve toplu moderasyon</small></span><span class="admin-content-record-accordion__count"><?= count($comments) ?> kayıt · Aç / Kapat</span></summary>
    <section class="admin-crud-panel admin-community-comments">
      <header><div><div class="eyebrow">MODERASYON</div><h2>Son Yorumlar</h2></div><span><?= count($comments) ?></span></header>
      <form method="post" action="/admin/content/comments/bulk?area=comments" data-bulk-form data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
        <div class="admin-community-comment-list">
          <?php foreach ($comments as $comment): ?>
            <article>
              <label class="admin-community-comment-list__select"><input type="checkbox" name="comment_ids[]" value="<?= (int) $comment['id'] ?>" data-bulk-item><span><strong><?= htmlspecialchars((string) $comment['username'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) $comment['post_title'], ENT_QUOTES, 'UTF-8') ?></small></span></label>
              <div class="rich-output"><?= $comment['body_html'] ?></div>
              <?= $this->render('components.admin.status-badge', ['value' => (string) $comment['status'], 'label' => (string) $comment['status']]) ?>
            </article>
          <?php endforeach; ?>
        </div>
        <?php if (!empty($comments)): ?><?= $this->render('components.admin.bulk-actions', ['name' => 'status', 'label' => 'Yorum durumu', 'options' => ['visible' => 'Görünür yap', 'hidden' => 'Gizle'], 'submitLabel' => 'Seçilenlere Uygula', 'confirm' => 'Seçili yorumların görünürlüğü toplu olarak değiştirilecek. Devam edilsin mi?']) ?><?php else: ?><?= $this->render('components.ui.feedback', ['kind' => 'empty', 'title' => 'Henüz yorum yok', 'message' => 'Yeni yorumlar moderasyon için burada görünür.']) ?><?php endif; ?>
      </form>
    </section>
  </details>

  <details class="admin-content-record-accordion" data-content-panel="announcement-comments"<?= $contentArea === 'comments' ? ' open' : '' ?>>
    <summary class="admin-content-record-accordion__summary"><span><strong>Duyuru Yorumları</strong><small>Görünürlük ve moderasyon</small></span><span class="admin-content-record-accordion__count"><?= count($announcementComments) ?> kayıt · Aç / Kapat</span></summary>
    <section class="admin-crud-panel admin-community-comments">
      <header><div><div class="eyebrow">DUYURU MODERASYONU</div><h2>Duyuru Yorumları</h2></div><span><?= count($announcementComments) ?></span></header>
      <div class="admin-community-comment-list">
        <?php foreach ($announcementComments as $comment): ?>
          <article>
            <div class="admin-community-comment-list__select"><span><strong><?= htmlspecialchars((string) $comment['username'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string) $comment['post_title'], ENT_QUOTES, 'UTF-8') ?></small></span></div>
            <div class="rich-output"><?= $comment['body_html'] ?></div>
            <?= $this->render('components.admin.status-badge', ['value' => (string) $comment['status'], 'label' => (string) $comment['status']]) ?>
            <form method="post" action="/admin/content/announcement-comments/<?= (int) $comment['id'] ?>/moderate?area=comments" data-admin-form>
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string) $csrf, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="status" value="<?= $comment['status'] === 'visible' ? 'hidden' : 'visible' ?>">
              <button class="btn btn-small" type="submit"><?= $comment['status'] === 'visible' ? 'Gizle' : 'Görünür yap' ?></button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if ($announcementComments === []): ?><?= $this->render('components.ui.feedback', ['kind' => 'empty', 'title' => 'Henüz duyuru yorumu yok', 'message' => 'Yeni duyuru yorumları burada görünür.']) ?><?php endif; ?>
    </section>
  </details>
  <?php endif; ?>
</section>
