<?php
$esc = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$isCreatePage = str_ends_with((string)($currentPath ?? ''), '/new');
$editGroupId = 0;
if (preg_match('~/groups/([0-9]+)/edit$~', (string)($currentPath ?? ''), $editMatch) === 1) $editGroupId = (int)$editMatch[1];
$editGroup = null;
foreach ($groups as $candidateGroup) if ((int)($candidateGroup['id'] ?? 0) === $editGroupId) { $editGroup = $candidateGroup; break; }
?>
<section class="admin-section admin-ops-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">MINECRAFT / TOPLULUK</div><h1>Oyun Grupları</h1>
      <p>Oyun modu kartlarında görünen ad, sıralama ve görseli buradan ayarla. Sunucu kayıtları gruba bağlı kalır.</p>
    </div>
      <?php if (!$isCreatePage && $editGroup === null): ?><a class="btn btn-primary" href="/admin/minecraft/groups/new">Oyun grubu ekle</a><?php endif; ?>
      <a class="btn" href="<?= $isCreatePage || $editGroup !== null ? '/admin/minecraft/groups' : '/admin/minecraft/servers' ?>"><?= $isCreatePage || $editGroup !== null ? 'Gruplara dön' : 'Sunuculara dön' ?></a>
  </header>
  <?php if ($message !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'success','title'=>'Kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if ($error !== null): ?><?= $this->render('components.ui.feedback', ['kind'=>'alert','variant'=>'danger','title'=>'Grup kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>

  <?php if ($isCreatePage): ?>
  <section class="admin-crud-card admin-ops-grid--single">
      <div class="admin-crud-card__head"><div><div class="eyebrow">YENİ</div><h2>Oyun grubu ekle</h2></div></div>
      <form method="post" action="/admin/minecraft/groups" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>">
        <?= $this->render('components.admin.form-field',['name'=>'group_key','label'=>'Grup anahtarı','maxlength'=>80,'required'=>true,'help'=>'Örnek: skywars. Küçük harf, sayı, tire ve alt çizgi kullan.']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Görünen ad','maxlength'=>120,'required'=>true]) ?>
        <?= $this->render('components.admin.media-field',['name'=>'image_url','label'=>'Kart görseli']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'sort_order','label'=>'Sıralama','type'=>'number','min'=>-10000,'max'=>10000,'value'=>'0','required'=>true]) ?>
        <label class="admin-community-checks"><span><input type="checkbox" name="enabled" value="1" checked> Sitede göster</span></label>
        <button class="btn btn-primary" type="submit">Grubu ekle</button>
      </form>
  </section>
  <?php elseif ($editGroup !== null): ?>
  <section class="admin-crud-card admin-ops-grid--single"><div class="admin-crud-card__head"><div><div class="eyebrow">GRUP AYARLARI</div><h2><?= $esc($editGroup['name']) ?> grubunu düzenle</h2></div></div>
    <form method="post" action="/admin/minecraft/groups/<?= (int)$editGroup['id'] ?>" data-admin-form><input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>">
      <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Görünen ad','maxlength'=>120,'required'=>true,'value'=>(string)$editGroup['name']]) ?>
      <?= $this->render('components.admin.media-field',['name'=>'image_url','label'=>'Kart görseli','value'=>(string)($editGroup['image_url']??'')]) ?>
      <?= $this->render('components.admin.form-field',['name'=>'sort_order','label'=>'Sıralama','type'=>'number','min'=>-10000,'max'=>10000,'value'=>(string)$editGroup['sort_order']]) ?>
      <label class="admin-community-checks"><span><input type="checkbox" name="enabled" value="1"<?= (int)$editGroup['enabled']===1?' checked':'' ?>> Sitede göster</span></label><button class="btn btn-primary" type="submit">Değişiklikleri kaydet</button>
    </form>
  </section>
  <?php else: ?>
  <section class="admin-crud-panel"><header><h2>Mevcut gruplar</h2><span><?= count($groups) ?></span></header>
    <?php if ($groups === []): ?><div class="admin-empty-state"><h3>Henüz oyun grubu yok</h3><p>Önce bir grup ekle, ardından sunucu ayarlarında bu grubu seç.</p><a class="btn btn-primary" href="/admin/minecraft/groups/new">Oyun grubu ekle</a></div>
    <?php else: ?><div class="admin-minecraft-groups-grid"><?php foreach ($groups as $group): ?><article class="admin-crud-card"><div class="admin-crud-card__head"><div><div class="eyebrow"><?= $esc($group['group_key']) ?></div><h3><?= $esc($group['name']) ?></h3></div><span><?= (int)$group['server_count'] ?> sunucu</span></div><?php if(trim((string)($group['image_url']??''))!==''): ?><img src="<?= $esc($group['image_url']) ?>" alt="<?= $esc($group['name']) ?> oyun modu görseli" loading="lazy" decoding="async" style="display:block;width:100%;height:120px;object-fit:cover;border-radius:12px;margin-bottom:16px"><?php endif; ?><a class="btn" href="/admin/minecraft/groups/<?= (int)$group['id'] ?>/edit">Düzenle</a></article><?php endforeach; ?></div><?php endif; ?>
  </section>
  <?php endif; ?>
</section>
