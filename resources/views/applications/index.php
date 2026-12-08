<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$appUi = is_array($manifest['applications'] ?? null) ? $manifest['applications'] : [];
$layout = in_array(($appUi['layout'] ?? null), ['grid','list'], true) ? (string) $appUi['layout'] : 'grid';
?>
<section class="content-shell applications-v2 applications-v3" data-app-layout="<?= htmlspecialchars($layout, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container applications-v2__shell">
    <nav class="support-v3__breadcrumbs" aria-label="Başvuru yolu"><a href="/">Ana Sayfa</a><span>/</span><strong>Açık Başvurular</strong></nav>
    <header class="applications-v2__head">
      <div><div class="eyebrow">TOPLULUK</div><h1>Açık Başvurular</h1><p>Yayınlanmış başvuru formlarını incele, uygun olanı doldur ve durumunu hesabından takip et.</p></div>
      <a class="btn" href="/basvurularim"><?= $this->render('components.ui.icon',['name'=>'inbox']) ?> Başvurularım</a>
    </header>

    <?php if ($forms === []): ?>
      <?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Şu anda açık başvuru yok','message'=>'Yeni bir başvuru formu açıldığında bu sayfada listelenecek.']) ?>
    <?php else: ?>
      <div class="applications-v2__cards">
        <?php foreach ($forms as $form): ?>
          <article class="application-v2-card application-v3-card">
            <div class="application-v2-card__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'file-text']) ?></div>
            <div class="eyebrow">BAŞVURU FORMU</div>
            <h2><?= htmlspecialchars((string) $form['name'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars((string) ($form['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            <footer>
              <span><?= (int) $form['question_count'] ?> soru</span>
              <a class="btn btn-primary" href="/basvurular/<?= rawurlencode((string) $form['slug']) ?>">Başvuruyu Aç <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></a>
            </footer>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
