<?php
$statusLabels=['staged'=>'Staging Hazır','applying'=>'Uygulanıyor','completed'=>'Tamamlandı','failed'=>'Başarısız','rolled_back'=>'Geri Alındı'];
?>
<section class="admin-section admin-updates-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">SÜRÜM OPERASYONU</div><h1>Backup ve Güncellemeler</h1><p>Mevcut sürüm v<?= htmlspecialchars((string)$version,ENT_QUOTES,'UTF-8') ?>. UPDATE paketleri staging, güvenli path ve SHA-256 doğrulamasından geçmeden uygulanmaz.</p></div>
    <span><?= count($history) ?> update · <?= count($backups) ?> backup</span>
  </header>
  <?php if(!empty($message)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Operasyon tamamlandı','message'=>(string)$message]) ?><?php endif; ?>
  <?php if(!empty($error)): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Operasyon tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

  <div class="admin-updates-v3__actions">
    <section class="admin-v3-panel">
      <header class="admin-v3-panel__head"><div><div class="eyebrow">BACKUP</div><h2>Manuel Backup</h2><p>Veritabanı ve üretim dosyaları public dışındaki backup alanına alınır.</p></div></header>
      <form method="post" action="/admin/backups/create" class="admin-detail-v3__form">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.confirm-submit',['label'=>'Backup Oluştur','variant'=>'primary','message'=>'Yeni manuel backup oluşturulacak. Devam edilsin mi?']) ?>
      </form>
    </section>
    <section class="admin-v3-panel">
      <header class="admin-v3-panel__head"><div><div class="eyebrow">UPDATE ZIP</div><h2>Paketi Staging'e Al</h2><p>Ürün, sürüm geçişi, PHP gereksinimi, path ve checksum kontrolleri yapılır.</p></div></header>
      <form method="post" action="/admin/updates/stage" enctype="multipart/form-data" class="admin-detail-v3__form" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <label class="admin-form-field"><span>UPDATE ZIP</span><input type="file" name="update_zip" accept=".zip,application/zip" required><small>Yalnız geçerli UPDATE paketi kabul edilir.</small></label>
        <button class="btn btn-primary" type="submit">Paketi Staging'e Al</button>
      </form>
    </section>
  </div>

  <section class="admin-v3-panel">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">UPDATE HISTORY</div><h2>Güncelleme Geçmişi</h2></div><span><?= count($history) ?> kayıt</span></header>
    <?php if($history===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Update geçmişi boş','message'=>'Staging veya uygulama işlemleri burada listelenecek.']) ?>
    <?php else: ?><div class="admin-updates-v3__history">
      <?php foreach($history as $row): $st=(string)$row['status']; ?>
        <article>
          <div class="admin-updates-v3__history-main"><strong>v<?= htmlspecialchars((string)$row['from_version'],ENT_QUOTES,'UTF-8') ?> → v<?= htmlspecialchars((string)$row['to_version'],ENT_QUOTES,'UTF-8') ?></strong><span><?= (int)$row['file_count'] ?> dosya · <?= (int)$row['migration_count'] ?> migration · <?= htmlspecialchars((string)$row['package_name'],ENT_QUOTES,'UTF-8') ?></span><small>SHA-256: <?= htmlspecialchars((string)$row['package_sha256'],ENT_QUOTES,'UTF-8') ?></small><?php if(!empty($row['error_message'])): ?><p><?= htmlspecialchars((string)$row['error_message'],ENT_QUOTES,'UTF-8') ?></p><?php endif; ?></div>
          <?= $this->render('components.admin.status-badge',['value'=>$st,'label'=>$statusLabels[$st]??$st]) ?>
          <div class="admin-updates-v3__history-actions">
            <?php if($st==='staged'): ?><form method="post" action="/admin/updates/<?= (int)$row['id'] ?>/apply"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><?= $this->render('components.admin.confirm-submit',['label'=>'Uygula','variant'=>'danger','message'=>'Staging paketi üretim dosyalarına uygulanacak. Devam edilsin mi?']) ?></form><?php endif; ?>
            <?php if($st==='completed'): ?><form method="post" action="/admin/updates/<?= (int)$row['id'] ?>/rollback"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><?= $this->render('components.admin.confirm-submit',['label'=>'Rollback','variant'=>'danger','message'=>'Bu güncelleme rollback edilecek. Devam edilsin mi?']) ?></form><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div><?php endif; ?>
  </section>

  <section class="admin-v3-panel">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">BACKUP ARŞİVİ</div><h2>Backup Kayıtları</h2></div><span><?= count($backups) ?> kayıt</span></header>
    <?php if($backups===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Backup yok','message'=>'Manuel veya update öncesi backup oluştuğunda burada görünecek.']) ?>
    <?php else: ?><div class="admin-updates-v3__backups"><?php foreach($backups as $backup): ?><article><span aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'download']) ?></span><div><strong><?= htmlspecialchars((string)$backup['name'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$backup['kind'],ENT_QUOTES,'UTF-8') ?> · <?= number_format(((int)$backup['size'])/1024,1,',','.') ?> KB · <?= htmlspecialchars((string)$backup['created_at'],ENT_QUOTES,'UTF-8') ?></small></div><code><?= htmlspecialchars(substr((string)$backup['sha256'],0,16).'…',ENT_QUOTES,'UTF-8') ?></code></article><?php endforeach; ?></div><?php endif; ?>
  </section>
</section>
