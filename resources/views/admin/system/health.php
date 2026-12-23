<?php
$checkTotal=count($health['checks']);
$checkPassed=count(array_filter($health['checks'],static fn($ok):bool=>$ok===true));
?>
<section class="admin-section admin-health-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">SİSTEM GÖZLEMİ</div><h1>Sistem Sağlığı ve CRUD QA</h1><p>Runtime, kuyruklar ve temel yönetim yüzeylerinin gerçek çalışma durumu.</p></div>
    <?= $this->render('components.admin.status-badge',['value'=>!empty($health['healthy'])?'healthy':'warning','label'=>!empty($health['healthy'])?'Sağlıklı':'Kontrol Gerekli']) ?>
  </header>

  <section class="admin-health-v3__stats">
    <article><small>Sağlık kontrolleri</small><strong><?= $checkPassed ?>/<?= $checkTotal ?></strong></article>
    <?php foreach($health['queues'] as $key=>$value): ?><article><small><?= htmlspecialchars((string)$key,ENT_QUOTES,'UTF-8') ?></small><strong><?= (int)$value ?></strong></article><?php endforeach; ?>
  </section>

  <div class="admin-health-v3__grid">
    <section class="admin-v3-panel"><header class="admin-v3-panel__head"><h2>Runtime</h2></header><dl class="admin-key-value-grid"><?php foreach($health['runtime'] as $key=>$value): ?><div><dt><?= htmlspecialchars((string)$key,ENT_QUOTES,'UTF-8') ?></dt><dd><?= htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8') ?></dd></div><?php endforeach; ?></dl></section>
    <section class="admin-v3-panel"><header class="admin-v3-panel__head"><h2>Kuyruklar</h2></header><dl class="admin-key-value-grid"><?php foreach($health['queues'] as $key=>$value): ?><div><dt><?= htmlspecialchars((string)$key,ENT_QUOTES,'UTF-8') ?></dt><dd><?= (int)$value ?></dd></div><?php endforeach; ?></dl></section>
  </div>

  <section class="admin-v3-panel"><header class="admin-v3-panel__head"><div><div class="eyebrow">KONTROLLER</div><h2>Sağlık Kontrolleri</h2></div></header><div class="admin-health-v3__checks"><?php foreach($health['checks'] as $key=>$ok): ?><article><?= $this->render('components.ui.icon',['name'=>$ok?'check':'warning']) ?><span><?= htmlspecialchars((string)$key,ENT_QUOTES,'UTF-8') ?></span><?= $this->render('components.admin.status-badge',['value'=>$ok?'healthy':'failed','label'=>$ok?'Başarılı':'Başarısız']) ?></article><?php endforeach; ?></div></section>
  <section class="admin-v3-panel"><header class="admin-v3-panel__head"><div><div class="eyebrow">YÖNETİM QA</div><h2>Yönetim Yüzeyleri</h2></div></header><div class="admin-health-v3__checks"><?php foreach($crudQa as $row): ?><article><?= $this->render('components.ui.icon',['name'=>$row['consistent']?'check':'warning']) ?><span><?= htmlspecialchars((string)$row['name'],ENT_QUOTES,'UTF-8') ?></span><?= $this->render('components.admin.status-badge',['value'=>$row['consistent']?'healthy':'failed','label'=>$row['consistent']?'Denetim tamam':'Eksik yüzey']) ?></article><?php endforeach; ?></div></section>
</section>
