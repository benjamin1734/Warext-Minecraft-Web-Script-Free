<?php
$manifest = is_array($theme['manifest'] ?? null) ? $theme['manifest'] : [];
$appUi = is_array($manifest['applications'] ?? null) ? $manifest['applications'] : [];
$layout = in_array(($appUi['layout'] ?? null), ['grid','list'], true) ? (string) $appUi['layout'] : 'grid';
$statusLabels=['submitted'=>'Beklemede','in_review'=>'Değerlendiriliyor','under_review'=>'Değerlendiriliyor','accepted'=>'Kabul edildi','rejected'=>'Reddedildi','completed'=>'Tamamlandı','closed'=>'Kapalı'];
$counts=['all'=>count($submissions),'pending'=>0,'reviewing'=>0,'accepted'=>0,'rejected'=>0,'completed'=>0,'closed'=>0];
foreach($submissions as $row){$key=(string)($row['status']??'submitted');$bucket=match($key){'submitted'=>'pending','in_review','under_review'=>'reviewing','accepted'=>'accepted','rejected'=>'rejected','completed'=>'completed','closed'=>'closed',default=>null};if($bucket!==null)$counts[$bucket]++;}
?>
<section class="content-shell applications-v2 applications-v3 applications-v3--submissions" data-app-layout="<?= htmlspecialchars($layout, ENT_QUOTES, 'UTF-8') ?>">
  <div class="container applications-v2__shell">
    <nav class="support-v3__breadcrumbs" aria-label="Başvuru yolu"><a href="/">Ana Sayfa</a><span>/</span><strong>Başvurularım</strong></nav>
    <header class="applications-v2__head"><div><h1>Başvurularım</h1><p>Yaptığın başvuruları ve durumlarını buradan takip edebilirsin.</p></div><a class="btn btn-primary" href="/basvurular"><?= $this->render('components.ui.icon',['name'=>'plus']) ?> Yeni Başvuru</a></header>
      <nav class="member-filter-tabs applications-v3__filters" aria-label="Başvuru durumuna göre filtrele" data-member-filter="applications"><button type="button" class="is-active" aria-pressed="true" data-filter-value="all"<?= $counts['all'] === 0 ? ' disabled' : '' ?>>Tümü <span><?= (int)$counts['all'] ?></span></button>
      <?php foreach(['pending'=>'Beklemede','reviewing'=>'Değerlendiriliyor','accepted'=>'Kabul edildi','rejected'=>'Reddedildi'] as $key=>$label): ?><button type="button" aria-pressed="false" data-filter-value="<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>"<?= $counts['all'] === 0 ? ' disabled' : '' ?>><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?> <span><?= (int)$counts[$key] ?></span></button><?php endforeach; ?>
      <?php if($counts['completed']>0): ?><button type="button" aria-pressed="false" data-filter-value="completed"<?= $counts['all'] === 0 ? ' disabled' : '' ?>>Tamamlandı <span><?= (int)$counts['completed'] ?></span></button><?php endif; ?>
      <?php if($counts['closed']>0): ?><button type="button" aria-pressed="false" data-filter-value="closed"<?= $counts['all'] === 0 ? ' disabled' : '' ?>>Kapalı <span><?= (int)$counts['closed'] ?></span></button><?php endif; ?></nav>
      <div class="member-data-table-wrap"><table class="member-data-table"><thead><tr><th>#</th><th>Başvuru türü</th><th>Başvuru detayı</th><th>Tarih</th><th>Durum</th><th><span class="visually-hidden">İşlem</span></th></tr></thead><tbody>
      <?php if ($submissions === []): ?>
      <tr class="applications-v3__empty-row"><td colspan="6"><?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Henüz başvurun yok','message'=>'Açık formları inceleyerek ilk başvurunu oluşturabilirsin.']) ?></td></tr>
      <?php else: ?>
      <?php foreach ($submissions as $submission): $status=(string)($submission['status']??'submitted'); $filterStatus=match($status){'submitted'=>'pending','in_review','under_review'=>'reviewing',default=>$status}; $reference='WX-'.str_pad((string)(int)$submission['id'],4,'0',STR_PAD_LEFT); ?><tr data-filter-item="applications" data-filter-status="<?= htmlspecialchars($filterStatus,ENT_QUOTES,'UTF-8') ?>"><td data-label="#"><strong>#<?= htmlspecialchars($reference,ENT_QUOTES,'UTF-8') ?></strong></td><td data-label="Başvuru türü"><span class="application-v3-submission-type"><span class="application-v3-submission-icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'file-text']) ?></span><strong><?= htmlspecialchars((string)$submission['form_name_snapshot'],ENT_QUOTES,'UTF-8') ?></strong></span></td><td data-label="Başvuru detayı"><span class="application-v3-submission-detail"><?= htmlspecialchars(trim((string)($submission['form_description']??'')) ?: 'Başvuru formu gönderildi.',ENT_QUOTES,'UTF-8') ?></span></td><td data-label="Tarih"><?= htmlspecialchars($this->formatDateTime($submission['submitted_at']),ENT_QUOTES,'UTF-8') ?></td><td data-label="Durum"><span class="badge-label" data-application-status="<?= htmlspecialchars($status,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$status]??'Değerlendiriliyor',ENT_QUOTES,'UTF-8') ?></span></td><td data-label="İşlem"><a class="btn btn-sm" href="/basvurularim/<?= (int)$submission['id'] ?>">Detaylar</a></td></tr><?php endforeach; ?>
      <?php endif; ?>
      </tbody></table></div>
      <p class="applications-v3__filter-empty" data-filter-empty="applications" role="status" hidden>Bu durumda görüntülenecek başvuru bulunmuyor.</p>
    <aside class="applications-v3__cta" aria-label="Yeni başvuru bilgisi">
      <span class="applications-v3__cta-icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'info']) ?></span>
      <div><h2>Başvuru yapmak mı istiyorsun?</h2><p>Sunucu ekibine katıl, içerik üret veya açık projelerde yer al.</p></div>
      <a class="btn" href="/basvurular">Başvuru Sayfasına Git <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></a>
    </aside>
  </div>
</section>
