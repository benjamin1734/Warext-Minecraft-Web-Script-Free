<?php
$statusLabels=['draft'=>'Taslak','active'=>'Aktif','archived'=>'Arşiv'];
$isCreatePage = str_ends_with((string)($currentPath ?? ''), '/new');
$knownSlugs=array_values(array_map(static fn(array $row): string => (string)($row['slug']??''), $products));
$rows=[];
foreach($products as $item){$id=(int)$item['id'];$status=(string)$item['status'];$rows[]=['cells'=>[
  'product'=>['primary'=>(string)$item['name'],'secondary'=>(string)$item['category_name']],
  'price'=>['text'=>number_format(((int)$item['base_price_minor'])/100,2,',','.').' '.(string)$item['currency']],
  'status'=>['status'=>$status,'label'=>$statusLabels[$status]??$status],
],'actions'=>[['label'=>'Yönet','url'=>'/admin/store/products/'.$id,'icon'=>'edit-3']]];}
?>
<section class="admin-section admin-ops-v3 admin-products-v3">
  <header class="admin-crud-page__head"><div><div class="eyebrow">MAĞAZA</div><h1><?= $isCreatePage ? 'Yeni ürün' : 'Ürünler' ?></h1><p>Sunucuya ait ürünleri, fiyatı, stoku ve sandık teslimini yönet.</p></div><?php if(!$isCreatePage): ?><a class="btn btn-primary" href="/admin/store/products/new">Ürün ekle</a><?php endif; ?></header>
  <?php if(!$isCreatePage): ?><?= $this->render('components.admin.filter-bar',['action'=>'/admin/store/products','showReset'=>($q??'')!==''||($filterStatus??'')!=='','fields'=>[
    ['name'=>'q','label'=>'Arama','value'=>(string)($q??''),'placeholder'=>'ürün adı','maxlength'=>120],
    ['name'=>'status','label'=>'Durum','type'=>'select','value'=>(string)($filterStatus??''),'options'=>[''=>'Tümü']+$statusLabels],
  ]]) ?><?php endif; ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Ürün işlemi başarısız','message'=>(string)$error]) ?><?php endif; ?>
  <div class="admin-ops-grid<?= $isCreatePage ? ' admin-ops-grid--single' : '' ?>">
    <?php if($isCreatePage): ?>
    <section class="admin-crud-card">
      <div class="admin-crud-card__head"><div><div class="eyebrow">YENİ ÜRÜN</div><h2>Ürün Oluştur</h2></div></div>
      <form method="post" action="/admin/store/products" data-admin-form data-product-editor>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.store-product-fields', get_defined_vars()) ?>
        <button class="btn btn-primary" type="submit">Ürün Oluştur</button>
      </form>
    </section>
    <?php else: ?><section class="admin-crud-panel admin-ops-grid__wide">
      <header><div><div class="eyebrow">KATALOG</div><h2>Ürün Listesi</h2></div><span><?= count($rows) ?></span></header>
      <?= $this->render('components.admin.data-table',['columns'=>[['key'=>'product','label'=>'Ürün'],['key'=>'price','label'=>'Fiyat'],['key'=>'status','label'=>'Durum']],'rows'=>$rows,'emptyTitle'=>'Ürün bulunamadı','emptyMessage'=>'Filtreyi değiştir veya yeni ürün oluştur.']) ?>
      <?php
        $groupedByCat = [];
        foreach ($products as $prod) {
            $cid = (int) ($prod['category_id'] ?? 0);
            if ($cid > 0) $groupedByCat[$cid][] = $prod;
        }
      ?>
      <?php if ($groupedByCat !== []): ?>
        <div style="margin-top:20px;display:grid;gap:16px;">
          <?php foreach ($groupedByCat as $cid => $catProducts): if (count($catProducts) < 2) continue; ?>
            <div class="admin-crud-card">
              <h3>Kategori Sıralaması: <?= htmlspecialchars((string) ($catProducts[0]['category_name'] ?? ('#' . $cid)), ENT_QUOTES, 'UTF-8') ?></h3>
              <p class="muted" style="margin-bottom:10px;">Sürükleyip bıraktığınızda mağaza sırası sayfa yenilenmeden kaydedilir.</p>
              <div class="warext-sortable" data-sortable-list data-sortable-endpoint="/admin/store/products/reorder" data-sortable-category-id="<?= $cid ?>" data-csrf="<?= htmlspecialchars((string) ($csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach ($catProducts as $idx => $cp): ?>
                  <article class="warext-sortable__item" draggable="true" data-sortable-item data-sortable-id="<?= (int) $cp['id'] ?>">
                    <span class="warext-sortable__handle" aria-hidden="true">⋮⋮</span>
                    <span class="warext-sortable__rank" data-sortable-rank><?= $idx + 1 ?></span>
                    <div class="warext-sortable__info"><strong><?= htmlspecialchars((string) $cp['name'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                    <div class="warext-sortable__actions">
                      <button type="button" class="btn btn-small" data-sortable-move="-1" aria-label="Yukarı taşı">↑</button>
                      <button type="button" class="btn btn-small" data-sortable-move="1" aria-label="Aşağı taşı">↓</button>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section><?php endif; ?>
  </div>
</section>
