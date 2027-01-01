<?php
$statusLabels=['draft'=>'Taslak','active'=>'Aktif','archived'=>'Arşiv'];
$status=(string)$product['status'];
?>
<section class="admin-section admin-ops-v3 admin-product-detail-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">MAĞAZA / ÜRÜN</div><h1><?= htmlspecialchars((string)$product['name'],ENT_QUOTES,'UTF-8') ?></h1><p><?= htmlspecialchars((string)($product['short_description']??''),ENT_QUOTES,'UTF-8') ?></p></div>
    <div class="admin-community-head__actions"><?= $this->render('components.admin.status-badge',['value'=>$status,'label'=>$statusLabels[$status]??$status]) ?><a class="btn" href="/admin/store/products"><?= $this->render('components.ui.icon',['name'=>'arrow-left']) ?> Ürünler</a></div>
  </header>
  <?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

  <section class="admin-crud-card">
    <div class="admin-crud-card__head"><div><div class="eyebrow">ÜRÜN BİLGİLERİ</div><h2>Katalog Kaydı</h2></div></div>
    <form method="post" action="/admin/store/products/<?= (int)$product['id'] ?>" data-admin-form data-product-editor>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <?= $this->render('components.admin.store-product-fields', get_defined_vars()) ?>
      <button class="btn btn-primary" type="submit">Ürünü Kaydet</button>
    </form>
  </section>

  <div class="admin-ops-three">
    <section class="admin-crud-card admin-product-media-v3">
      <div class="admin-crud-card__head"><div><div class="eyebrow">MEDYA</div><h2>Ürün Galerisi</h2></div><span><?= count($images) ?></span></div>
      <form method="post" action="/admin/store/products/<?= (int)$product['id'] ?>/images" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.media-field',['name'=>'image_url','label'=>'Görsel URL']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'alt_text','label'=>'Alt metin','maxlength'=>190]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'sort_order','label'=>'Sıra','type'=>'number','value'=>'0']) ?>
        <button class="btn btn-primary" type="submit">Görsel Ekle</button>
      </form>
      <div class="admin-product-media-v3__list">
        <?php foreach($images as $image): ?><article><img src="<?= htmlspecialchars((string)$image['image_url'],ENT_QUOTES,'UTF-8') ?>" alt="<?= htmlspecialchars((string)($image['alt_text']??''),ENT_QUOTES,'UTF-8') ?>" loading="lazy"><div><small>#<?= (int)$image['id'] ?> · sıra <?= (int)$image['sort_order'] ?></small><form method="post" action="/admin/store/products/<?= (int)$product['id'] ?>/images/<?= (int)$image['id'] ?>/delete"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><?= $this->render('components.admin.confirm-submit',['label'=>'Sil','variant'=>'danger','message'=>'Bu ürün görseli silinecek. Devam edilsin mi?']) ?></form></div></article><?php endforeach; ?>
        <?php if(empty($images)): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Galeri boş','message'=>'Ürün görselleri burada listelenecek.']) ?><?php endif; ?>
      </div>
    </section>

  </div>

  <form method="post" action="/admin/store/products/<?= (int)$product['id'] ?>/delete" class="admin-danger-zone"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><?= $this->render('components.admin.confirm-submit',['label'=>'Ürünü Sil','variant'=>'danger','message'=>'Ürün silinecek. Sipariş geçmişi nedeniyle işlem reddedilebilir. Devam edilsin mi?']) ?></form>
</section>
