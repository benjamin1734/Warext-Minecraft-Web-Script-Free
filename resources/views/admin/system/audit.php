<section class="admin-section admin-community-v3 admin-system-records-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">DENETİM</div><h1>Audit Kayıtları</h1><p>Yönetim ve güvenlik açısından önemli değişiklikleri aktör, aksiyon ve hedef bilgileriyle incele.</p></div>
    <span><?= count($rows) ?> kayıt</span>
  </header>

  <?= $this->render('components.admin.filter-bar',[
    'action'=>'/admin/audit',
    'showReset'=>$q!==''||$action!==''||$actor!=='',
    'fields'=>[
      ['name'=>'q','label'=>'Arama','value'=>$q,'placeholder'=>'hedef / veri','maxlength'=>120],
      ['name'=>'action','label'=>'Aksiyon','value'=>$action,'placeholder'=>'content.post.save','maxlength'=>120],
      ['name'=>'actor','label'=>'Aktör','value'=>$actor,'placeholder'=>'kullanıcı adı','maxlength'=>120],
    ],
  ]) ?>

  <section class="admin-crud-panel">
    <div class="admin-system-audit-list">
      <?php foreach($rows as $row): ?>
        <article>
          <span class="admin-system-audit-list__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'shield']) ?></span>
          <div class="admin-system-audit-list__body">
            <header><div><strong><?= htmlspecialchars((string)($row['action']??''),ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)($row['actor_username']??'system'),ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars((string)($row['target_type']??'-'),ENT_QUOTES,'UTF-8') ?> #<?= htmlspecialchars((string)($row['target_id']??'-'),ENT_QUOTES,'UTF-8') ?></small></div><time><?= htmlspecialchars((string)($row['created_at']??''),ENT_QUOTES,'UTF-8') ?></time></header>
            <?php if(!empty($row['before_data'])||!empty($row['after_data'])): ?>
              <details><summary>Değişiklik verisi</summary><pre><?= htmlspecialchars((string)json_encode(['before'=>json_decode((string)($row['before_data']??'null'),true),'after'=>json_decode((string)($row['after_data']??'null'),true)],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),ENT_QUOTES,'UTF-8') ?></pre></details>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if(empty($rows)): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Audit kaydı bulunamadı','message'=>'Filtreleri değiştirerek tekrar deneyebilirsin.']) ?><?php endif; ?>
    </div>
  </section>
</section>
