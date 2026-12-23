<?php
$statusLabels=['draft'=>'Taslak','active'=>'Aktif','archived'=>'Arşiv'];
$categoryOptions=[];foreach($categories as $cat){$categoryOptions[(string)$cat['id']]=(string)$cat['name'];}
$status=(string)$product['status'];
?>
<section class="admin-section admin-ops-v3 admin-product-detail-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">MAĞAZA / ÜRÜN</div><h1><?= htmlspecialchars((string)$product['name'],ENT_QUOTES,'UTF-8') ?></h1><p><?= htmlspecialchars((string)($product['sku']??'SKU yok'),ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars((string)$product['currency'],ENT_QUOTES,'UTF-8') ?></p></div>
    <div class="admin-community-head__actions"><?= $this->render('components.admin.status-badge',['value'=>$status,'label'=>$statusLabels[$status]??$status]) ?><a class="btn" href="/admin/store/products"><?= $this->render('components.ui.icon',['name'=>'arrow-left']) ?> Ürünler</a></div>
  </header>
  <?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Kaydedildi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

  <section class="admin-crud-card">
    <div class="admin-crud-card__head"><div><div class="eyebrow">ÜRÜN BİLGİLERİ</div><h2>Katalog Kaydı</h2></div></div>
    <form method="post" action="/admin/store/products/<?= (int)$product['id'] ?>" data-admin-form>
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
      <div class="admin-form-grid">
        <?= $this->render('components.admin.form-field',['name'=>'category_id','label'=>'Kategori','type'=>'select','options'=>$categoryOptions,'value'=>(string)$product['category_id']]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ad','value'=>(string)$product['name'],'maxlength'=>190,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'slug','label'=>'Slug','value'=>(string)$product['slug'],'maxlength'=>190,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'sku','label'=>'SKU','value'=>(string)($product['sku']??''),'maxlength'=>120]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'base_price','label'=>'Fiyat','value'=>number_format(((int)$product['base_price_minor'])/100,2,'.',''),'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'compare_at','label'=>'Karşılaştırma fiyatı','value'=>$product['compare_at_minor']!==null?number_format(((int)$product['compare_at_minor'])/100,2,'.',''):'']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'currency','label'=>'Para birimi','value'=>(string)$product['currency'],'maxlength'=>3]) ?>
      </div>
      <?= $this->render('components.admin.form-field',['name'=>'short_description','label'=>'Kısa açıklama','type'=>'textarea','rows'=>2,'maxlength'=>500,'value'=>(string)($product['short_description']??'')]) ?>
      <?= $this->render('components.admin.form-field',['name'=>'description','label'=>'Açıklama','type'=>'textarea','rows'=>6,'maxlength'=>10000,'value'=>(string)$product['description'],'help'=>'Özellik maddelerini • ile başlat; ürün özetinde liste olarak görünür. Diğer satırlar detay açıklamasında görünür.']) ?>
      <div class="admin-form-grid">
        <?= $this->render('components.admin.form-field',['name'=>'stock_mode','label'=>'Stok modu','type'=>'select','options'=>['unlimited'=>'Sınırsız','finite'=>'Sınırlı'],'value'=>(string)$product['stock_mode']]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'stock_quantity','label'=>'Stok','type'=>'number','min'=>0,'value'=>(string)$product['stock_quantity']]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'per_order_limit','label'=>'Sipariş limiti','type'=>'number','min'=>0,'value'=>(string)($product['per_order_limit']??0)]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'delivery_mode','label'=>'Teslim modu','type'=>'select','options'=>['minecraft'=>'Doğrudan Minecraft','inventory'=>'Envantere'],'value'=>(string)($product['delivery_mode']??'minecraft')]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'inventory_expiry_days','label'=>'Envanter süresi (gün)','type'=>'number','min'=>0,'max'=>3650,'value'=>(string)($product['inventory_expiry_days']??0),'help'=>'0 = süresiz']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'status','label'=>'Durum','type'=>'select','options'=>$statusLabels,'value'=>$status]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'published_at','label'=>'Yayın zamanı (UTC)','value'=>(string)($product['published_at']??''),'placeholder'=>'YYYY-MM-DD HH:MM:SS']) ?>
        <?= $this->render('components.admin.form-field',['name'=>'seo_title','label'=>'SEO başlık','value'=>(string)($product['seo_title']??''),'maxlength'=>190]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'seo_description','label'=>'SEO açıklama','value'=>(string)($product['seo_description']??''),'maxlength'=>320]) ?>
      </div>
      <label class="inline"><input type="checkbox" name="is_featured" value="1"<?= (int)$product['is_featured']===1?' checked':'' ?>> Öne çıkar</label>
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

    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">TESLİMAT</div><h2>Sunucu Hedefleri</h2></div></div>
      <form method="post" action="/admin/store/products/<?= (int)$product['id'] ?>/targets" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <div class="admin-check-list"><?php foreach($servers as $server): ?><label><input type="checkbox" name="server_ids[]" value="<?= (int)$server['id'] ?>"<?= in_array((int)$server['id'],$selectedServerIds,true)?' checked':'' ?>> <span><?= htmlspecialchars((string)$server['name'],ENT_QUOTES,'UTF-8') ?></span></label><?php endforeach; ?></div>
        <button class="btn btn-primary" type="submit">Hedefleri Kaydet</button>
      </form>
    </section>

    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">TESLİMAT KOMUTU</div><h2>Ürüne özel komutlar</h2></div></div>
      <form method="post" action="/admin/store/products/<?= (int)$product['id'] ?>/commands" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <label class="admin-form-field"><span>Her satıra bir Minecraft komutu yaz</span><textarea name="commands" rows="5" maxlength="5000" placeholder="give {username} diamond 1"><?= htmlspecialchars((string)$commandsText,ENT_QUOTES,'UTF-8') ?></textarea><small>Yalnızca {username} değişkeni kullanılabilir. Komutlar yalnızca bu ürüne uygulanır.</small></label>
        <button class="btn btn-primary" type="submit">Komutları Kaydet</button>
      </form>
    </section>
  </div>

  <form method="post" action="/admin/store/products/<?= (int)$product['id'] ?>/delete" class="admin-danger-zone"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><?= $this->render('components.admin.confirm-submit',['label'=>'Ürünü Sil','variant'=>'danger','message'=>'Ürün silinecek. Sipariş geçmişi nedeniyle işlem reddedilebilir. Devam edilsin mi?']) ?></form>
</section>
