<?php
$levelLabels=['ERROR'=>'Hata','WARNING'=>'Uyarı','INFO'=>'Bilgi','DEBUG'=>'Debug'];
?>
<section class="admin-section admin-community-v3 admin-system-records-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">UYGULAMA GÖZLEMİ</div><h1>Uygulama Logları</h1><p>Yalnız redaksiyon uygulanmış JSON uygulama logları gösterilir; hassas veri yüzeye çıkarılmaz.</p></div>
    <span><?= count($rows) ?> kayıt</span>
  </header>

  <?= $this->render('components.admin.filter-bar',[
    'action'=>'/admin/logs',
    'showReset'=>$q!==''||$level!=='',
    'fields'=>[
      ['name'=>'q','label'=>'Mesaj ara','value'=>$q,'placeholder'=>'mesaj içeriği','maxlength'=>120],
      ['name'=>'level','label'=>'Seviye','type'=>'select','value'=>$level,'options'=>[''=>'Tümü']+$levelLabels],
    ],
  ]) ?>

  <section class="admin-crud-panel">
    <div class="admin-system-log-list">
      <?php foreach($rows as $row): $logLevel=strtoupper((string)($row['level']??'INFO')); ?>
        <article data-level="<?= htmlspecialchars($logLevel,ENT_QUOTES,'UTF-8') ?>">
          <header><div><?= $this->render('components.admin.status-badge',['value'=>strtolower($logLevel),'label'=>$levelLabels[$logLevel]??$logLevel]) ?><strong><?= htmlspecialchars((string)($row['message']??''),ENT_QUOTES,'UTF-8') ?></strong></div><time><?= htmlspecialchars((string)($row['time']??''),ENT_QUOTES,'UTF-8') ?></time></header>
          <?php if(!empty($row['context'])): ?><details><summary>Context verisi</summary><pre><?= htmlspecialchars((string)json_encode($row['context'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),ENT_QUOTES,'UTF-8') ?></pre></details><?php endif; ?>
        </article>
      <?php endforeach; ?>
      <?php if(empty($rows)): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Gösterilecek log kaydı yok','message'=>'Filtreye uyan redaksiyonlu uygulama logu bulunmuyor.']) ?><?php endif; ?>
    </div>
  </section>
</section>
