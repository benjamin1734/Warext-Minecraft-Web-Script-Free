<?php
$esc = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="admin-section admin-ops-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">MINECRAFT / TOPLULUK</div><h1>Oyun Grupları</h1>
      <p>Oyun modu kartlarında görünen ad, sıralama ve görseli buradan ayarla. Sunucu kayıtları gruba bağlı kalır.</p>
    </div>
    <a class="btn" href="/admin/minecraft/servers">Sunuculara dön</a>
  </header>
  <?php if ($message !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'Kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if ($error !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Grup kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>

  <div class="admin-ops-grid">
    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">YENİ</div><h2>Oyun grubu ekle</h2></div></div>
      <form method="post" action="/admin/minecraft/groups" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>">
        <?= $this->render('components.admin.form-field',['name'=>'group_key','label'=>'Grup anahtarı','maxlength'=>80,'required'=>true,'help'=>'Örnek: skywars. Küçük harf, sayı, tire ve alt çizgi kullan.']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Görünen ad','maxlength'=>120,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'image_url','label'=>'Kart görseli','maxlength'=>500,'help'=>'/uploads/... veya /assets/... yolu ya da HTTPS adresi. Boşsa uygun varsayılan görsel kullanılır.']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'sort_order','label'=>'Sıralama','type'=>'number','min'=>-10000,'max'=>10000,'value'=>'0','required'=>true]) ?>
        <label class="admin-community-checks"><span><input type="checkbox" name="enabled" value="1" checked> Sitede göster</span></label>
        <button class="btn btn-primary" type="submit">Grubu ekle</button>
      </form>
    </section>

    <section class="admin-crud-panel admin-ops-grid__wide">
      <header><h2>Mevcut gruplar</h2><span><?= count($groups) ?></span></header>
      <?php if ($groups === []): ?>
        <div class="admin-empty-state"><h3>Henüz oyun grubu yok</h3><p>Önce bir grup ekle, ardından sunucu ayarlarında bu grubu seç.</p></div>
      <?php else: ?>
        <div class="admin-minecraft-groups-grid">
          <?php foreach ($groups as $group): ?>
            <article class="admin-crud-card">
              <div class="admin-crud-card__head"><div><div class="eyebrow"><?= $esc($group['group_key']) ?></div><h3><?= $esc($group['name']) ?></h3></div><span><?= (int)$group['server_count'] ?> sunucu</span></div>
              <?php if (trim((string)($group['image_url']??'')) !== ''): ?>
                <img src="<?= $esc($group['image_url']) ?>" alt="<?= $esc($group['name']) ?> oyun modu görseli" loading="lazy" decoding="async" style="display:block;width:100%;height:120px;object-fit:cover;border-radius:12px;margin-bottom:16px">
              <?php endif; ?>
              <form method="post" action="/admin/minecraft/groups/<?= (int)$group['id'] ?>" data-admin-form>
                <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>">
                <?= $this->render('components.admin.form-field',['name'=>'name','id'=>'minecraft-group-name-'.$group['id'],'label'=>'Görünen ad','maxlength'=>120,'required'=>true,'value'=>(string)$group['name']]) ?>
                <?= $this->render('components.admin.form-field',['name'=>'image_url','id'=>'minecraft-group-image-'.$group['id'],'label'=>'Kart görseli','maxlength'=>500,'value'=>(string)($group['image_url']??''),'help'=>'/uploads/... veya /assets/... ya da HTTPS. Boşsa varsayılan görsel.']) ?>
                <?= $this->render('components.admin.form-field',['name'=>'sort_order','id'=>'minecraft-group-order-'.$group['id'],'label'=>'Sıralama','type'=>'number','min'=>-10000,'max'=>10000,'value'=>(string)$group['sort_order']]) ?>
                <label class="admin-community-checks"><span><input type="checkbox" name="enabled" value="1"<?= (int)$group['enabled']===1?' checked':'' ?>> Sitede göster</span></label>
                <button class="btn btn-primary" type="submit">Değişiklikleri kaydet</button>
              </form>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</section>
