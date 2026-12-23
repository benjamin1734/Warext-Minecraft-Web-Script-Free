<?php
$parentOptions=['0'=>'Yok'];
foreach($categories as $cat){if((int)$cat['id']===(int)$category['id'])continue;$parentOptions[(string)$cat['id']]=(string)$cat['name'];}
$active=(int)$category['is_active']===1;
?>
<section class="admin-section admin-ops-v3">
  <header class="admin-crud-page__head"><div><div class="eyebrow">MAĞAZA / KATEGORİ</div><h1><?= htmlspecialchars((string)$category['name'],ENT_QUOTES,'UTF-8') ?></h1><p>/<?= htmlspecialchars((string)$category['slug'],ENT_QUOTES,'UTF-8') ?></p></div><div class="admin-community-head__actions"><?= $this->render('components.admin.status-badge',['value'=>$active?'active':'disabled','label'=>$active?'Aktif':'Kapalı']) ?><a class="btn" href="/admin/store/categories"><?= $this->render('components.ui.icon',['name'=>'arrow-left']) ?> Kategoriler</a></div></header>
  <?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>
  <section class="admin-crud-card">
    <form method="post" action="/admin/store/categories/<?= (int)$category['id'] ?>" data-admin-form>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <div class="admin-form-grid">
        <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ad','value'=>(string)$category['name'],'maxlength'=>160,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'slug','label'=>'Slug','value'=>(string)$category['slug'],'maxlength'=>160,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'parent_id','label'=>'Üst kategori','type'=>'select','options'=>$parentOptions,'value'=>(string)($category['parent_id']??0)]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'sort_order','label'=>'Sıra','type'=>'number','value'=>(string)$category['sort_order']]) ?>
      </div>
      <?= $this->render('components.admin.form-field',['name'=>'description','label'=>'Açıklama','type'=>'textarea','rows'=>4,'maxlength'=>1000,'value'=>(string)($category['description']??'')]) ?>
      <?= $this->render('components.admin.media-field',['name'=>'image_url','label'=>'Kategori görseli','value'=>(string)($category['image_url']??'')]) ?>
      <div class="admin-form-grid">
        <?= $this->render('components.admin.form-field',['name'=>'seo_title','label'=>'SEO başlık','value'=>(string)($category['seo_title']??''),'maxlength'=>190]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'seo_description','label'=>'SEO açıklama','value'=>(string)($category['seo_description']??''),'maxlength'=>320]) ?>
      </div>
      <label class="inline"><input type="checkbox" name="is_active" value="1"<?= $active?' checked':'' ?>> Aktif</label>
      <button class="btn btn-primary" type="submit">Kategoriyi Kaydet</button>
    </form>
  </section>
  <form method="post" action="/admin/store/categories/<?= (int)$category['id'] ?>/delete" class="admin-danger-zone"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><?= $this->render('components.admin.confirm-submit',['label'=>'Kategoriyi Sil','variant'=>'danger','message'=>'Kategori silinecek. Ürün ilişkileri nedeniyle işlem reddedilebilir. Devam edilsin mi?']) ?></form>
</section>
