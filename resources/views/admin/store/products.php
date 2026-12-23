<?php
$statusLabels=['draft'=>'Taslak','active'=>'Aktif','archived'=>'Arşiv'];
$categoryOptions=[];foreach($categories as $cat){$categoryOptions[(string)$cat['id']]=(string)$cat['name'];}
$rows=[];
foreach($products as $item){$id=(int)$item['id'];$status=(string)$item['status'];$rows[]=['cells'=>[
  'product'=>['primary'=>(string)$item['name'],'secondary'=>(string)$item['category_name'].' · '.(string)($item['sku']??'SKU yok')],
  'price'=>['text'=>number_format(((int)$item['base_price_minor'])/100,2,',','.').' '.(string)$item['currency']],
  'delivery'=>['text'=>(string)($item['delivery_mode']??'minecraft')],
  'status'=>['status'=>$status,'label'=>$statusLabels[$status]??$status],
],'actions'=>[['label'=>'Yönet','url'=>'/admin/store/products/'.$id,'icon'=>'edit-3']]];}
?>
<section class="admin-section admin-ops-v3 admin-products-v3">
  <header class="admin-crud-page__head"><div><div class="eyebrow">MAĞAZA</div><h1>Ürünler</h1><p>Fiyat, stok, teslim modu ve yayın durumunu gerçek ürün kayıtları üzerinden yönet.</p></div><span><?= count($rows) ?> ürün</span></header>
  <?= $this->render('components.admin.filter-bar',['action'=>'/admin/store/products','showReset'=>($q??'')!==''||($filterStatus??'')!=='','fields'=>[
    ['name'=>'q','label'=>'Arama','value'=>(string)($q??''),'placeholder'=>'ürün, slug, SKU','maxlength'=>120],
    ['name'=>'status','label'=>'Durum','type'=>'select','value'=>(string)($filterStatus??''),'options'=>[''=>'Tümü']+$statusLabels],
  ]]) ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Ürün işlemi başarısız','message'=>(string)$error]) ?><?php endif; ?>
  <div class="admin-ops-grid">
    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">YENİ ÜRÜN</div><h2>Ürün Oluştur</h2></div></div>
      <form method="post" action="/admin/store/products" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'category_id','label'=>'Kategori','type'=>'select','options'=>$categoryOptions,'required'=>true]) ?>
        <div class="admin-form-grid">
          <?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ad','maxlength'=>190,'required'=>true]) ?>
          <?= $this->render('components.admin.form-field',['name'=>'slug','label'=>'Slug','maxlength'=>190,'required'=>true]) ?>
          <?= $this->render('components.admin.form-field',['name'=>'sku','label'=>'SKU','maxlength'=>120]) ?>
          <?= $this->render('components.admin.form-field',['name'=>'base_price','label'=>'Fiyat','value'=>'0.00','required'=>true]) ?>
          <?= $this->render('components.admin.form-field',['name'=>'currency','label'=>'Para birimi','value'=>'TRY','maxlength'=>3,'required'=>true]) ?>
        </div>
        <?= $this->render('components.admin.form-field',['name'=>'short_description','label'=>'Kısa açıklama','type'=>'textarea','rows'=>2,'maxlength'=>500]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'description','label'=>'Açıklama','type'=>'textarea','rows'=>5,'maxlength'=>10000,'required'=>true,'help'=>'Özellik maddelerini • ile başlat; ürün özetinde liste olarak görünür. Diğer satırlar detay açıklamasında görünür.']) ?>
        <div class="admin-form-grid">
          <?= $this->render('components.admin.form-field',['name'=>'stock_mode','label'=>'Stok modu','type'=>'select','options'=>['unlimited'=>'Sınırsız','finite'=>'Sınırlı']]) ?>
          <?= $this->render('components.admin.form-field',['name'=>'stock_quantity','label'=>'Stok','type'=>'number','min'=>0,'value'=>'0']) ?>
          <?= $this->render('components.admin.form-field',['name'=>'delivery_mode','label'=>'Teslim modu','type'=>'select','options'=>['minecraft'=>'Doğrudan Minecraft','inventory'=>'Envantere']]) ?>
          <?= $this->render('components.admin.form-field',['name'=>'inventory_expiry_days','label'=>'Envanter süresi (gün)','type'=>'number','min'=>0,'max'=>3650,'value'=>'0','help'=>'0 = süresiz']) ?>
          <?= $this->render('components.admin.form-field',['name'=>'status','label'=>'Durum','type'=>'select','options'=>$statusLabels]) ?>
        </div>
        <label class="inline"><input type="checkbox" name="is_featured" value="1"> Öne çıkar</label>
        <button class="btn btn-primary" type="submit">Ürün Oluştur</button>
      </form>
    </section>
    <section class="admin-crud-panel admin-ops-grid__wide">
      <header><div><div class="eyebrow">KATALOĞ</div><h2>Ürün Listesi</h2></div><span><?= count($rows) ?></span></header>
      <?= $this->render('components.admin.data-table',['columns'=>[['key'=>'product','label'=>'Ürün'],['key'=>'price','label'=>'Fiyat'],['key'=>'delivery','label'=>'Teslim'],['key'=>'status','label'=>'Durum']],'rows'=>$rows,'emptyTitle'=>'Ürün bulunamadı','emptyMessage'=>'Filtreyi değiştir veya yeni ürün oluştur.']) ?>
    </section>
  </div>
</section>
