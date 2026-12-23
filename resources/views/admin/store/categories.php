<?php
$parentOptions=['0'=>'Yok'];
$rows=[];
foreach($categories as $cat){
  $id=(int)$cat['id'];$active=(int)$cat['is_active']===1;
  $parentOptions[(string)$id]=(string)$cat['name'];
  $rows[]=['cells'=>[
    'category'=>['primary'=>(string)$cat['name'],'secondary'=>'/'.(string)$cat['slug'].(!empty($cat['parent_name'])?' · üst: '.(string)$cat['parent_name']:'')],
    'status'=>['status'=>$active?'active':'disabled','label'=>$active?'Aktif':'Kapalı'],
    'order'=>['text'=>(string)($cat['sort_order']??0)],
  ],'actions'=>[['label'=>'Yönet','url'=>'/admin/store/categories/'.$id,'icon'=>'edit-3']]];
}
?>
<section class="admin-section admin-ops-v3 admin-store-categories-v3">
  <header class="admin-crud-page__head"><div><div class="eyebrow">MAĞAZA</div><h1>Kategoriler</h1><p>Public mağaza navigasyonu, kategori görseli, hiyerarşi ve SEO alanlarını yönet.</p></div><span><?= count($rows) ?> kategori</span></header>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Kategori kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>
  <div class="admin-ops-grid">
    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">YENİ KAYIT</div><h2>Kategori Ekle</h2></div></div>
      <form method="post" action="/admin/store/categories" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ad','maxlength'=>160,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'slug','label'=>'Slug','maxlength'=>160,'required'=>true,'placeholder'=>'ornek-kategori']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'parent_id','label'=>'Üst kategori','type'=>'select','options'=>$parentOptions,'value'=>'0']) ?>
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
    <section class="admin-crud-panel admin-ops-grid__wide">
      <header><div><div class="eyebrow">KAYITLAR</div><h2>Kategori Listesi</h2></div><span><?= count($rows) ?></span></header>
      <?= $this->render('components.admin.data-table',['columns'=>[['key'=>'category','label'=>'Kategori'],['key'=>'status','label'=>'Durum'],['key'=>'order','label'=>'Sıra']],'rows'=>$rows,'emptyTitle'=>'Kategori yok','emptyMessage'=>'İlk mağaza kategorini ekleyebilirsin.']) ?>
    </section>
  </div>
</section>
