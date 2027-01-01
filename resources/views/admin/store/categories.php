<?php
$serverOptions=[];foreach(($servers??[]) as $server){$serverOptions[(string)$server['id']]=(string)$server['name'];}
$isCreatePage = str_ends_with((string)($currentPath ?? ''), '/new');
$knownSlugs=array_values(array_map(static fn(array $row): string => (string)($row['slug']??''), $categories));
$rows=[];
foreach($categories as $cat){
  $id=(int)$cat['id'];$active=(int)$cat['is_active']===1;
  $serverName='Eski genel kategori';foreach(($servers??[]) as $server){if((int)$server['id']===(int)($cat['server_id']??0)){$serverName=(string)$server['name'];break;}}
  $rows[]=['cells'=>[
    'category'=>['primary'=>(string)$cat['name'],'secondary'=>$serverName],
    'status'=>['status'=>$active?'active':'disabled','label'=>$active?'Aktif':'Kapalı'],
    'order'=>['text'=>(string)($cat['sort_order']??0)],
  ],'actions'=>[['label'=>'Yönet','url'=>'/admin/store/categories/'.$id,'icon'=>'edit-3']]];
}
?>
<section class="admin-section admin-ops-v3 admin-store-categories-v3">
  <header class="admin-crud-page__head"><div><div class="eyebrow">MAĞAZA</div><h1><?= $isCreatePage ? 'Yeni kategori' : 'Kategoriler' ?></h1><p>Her sunucunun kategorilerini ayrı yönet.</p></div><?php if(!$isCreatePage): ?><a class="btn btn-primary" href="/admin/store/categories/new">Kategori ekle</a><?php endif; ?></header>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Kategori kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>
  <div class="admin-ops-grid<?= $isCreatePage ? ' admin-ops-grid--single' : '' ?>">
    <?php if($isCreatePage): ?>
    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">YENİ KAYIT</div><h2>Kategori Ekle</h2></div></div>
      <form method="post" action="/admin/store/categories" data-admin-form data-auto-slug-form data-used-slugs="<?= htmlspecialchars(json_encode($knownSlugs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'server_id','label'=>'Sunucu','type'=>'select','options'=>$serverOptions,'required'=>true]) ?>
        <label class="admin-form-field"><span>Kategori adı</span><input data-auto-slug-name name="name" maxlength="160" required></label>
        <input type="hidden" name="slug" value=""><div class="admin-games__slug-preview"><strong>Kategori bağlantısı (otomatik)</strong><code data-auto-slug-preview>Adı yazdıkça oluşturulur</code></div>
        <?= $this->render('components.admin.form-field',['name'=>'description','label'=>'Açıklama','type'=>'textarea','rows'=>3,'maxlength'=>1000]) ?>
        <?= $this->render('components.admin.media-field',['name'=>'image_url','label'=>'Kategori görseli']) ?>
        <div class="admin-form-grid">
          <?= $this->render('components.admin.form-field',['name'=>'seo_title','label'=>'SEO başlık','maxlength'=>190]) ?>
          <?= $this->render('components.admin.form-field',['name'=>'seo_description','label'=>'SEO açıklama','maxlength'=>320]) ?>
          <?= $this->render('components.admin.form-field',['name'=>'sort_order','label'=>'Sıra','type'=>'number','value'=>'0']) ?>
        </div>
        <label class="inline"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
        <button class="btn btn-primary" type="submit">Kategori Ekle</button>
      </form>
    </section>
    <?php else: ?><section class="admin-crud-panel admin-ops-grid__wide">
      <header><div><div class="eyebrow">KAYITLAR</div><h2>Kategori Listesi</h2></div><span><?= count($rows) ?></span></header>
      <?= $this->render('components.admin.data-table',['columns'=>[['key'=>'category','label'=>'Kategori'],['key'=>'status','label'=>'Durum'],['key'=>'order','label'=>'Sıra']],'rows'=>$rows,'emptyTitle'=>'Kategori yok','emptyMessage'=>'İlk mağaza kategorini ekleyebilirsin.']) ?>
    </section><?php endif; ?>
  </div>
</section>
