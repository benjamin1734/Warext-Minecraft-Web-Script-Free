<?php
$statusLabels=[
  'available'=>'Kullanılabilir','reserved'=>'Ayrıldı','depleted'=>'Tükendi','expired'=>'Süresi Doldu',
  'pending'=>'Bekliyor','queued'=>'Kuyrukta','processing'=>'İşleniyor','completed'=>'Tamamlandı','failed'=>'Başarısız','cancelled'=>'İptal','canceled'=>'İptal',
];
$sourceLabels=['order'=>'Sipariş','admin'=>'Yönetici teslimatı','manual'=>'Manuel teslimat'];
$inventoryCategories=['ranks'=>'Rütbeler','cosmetics'=>'Kozmetikler','keys'=>'Anahtarlar','other'=>'Diğer'];
$inventoryRows=[];
foreach($items as $item){
  $snapshot=json_decode((string)($item['product_snapshot']??''),true);
  $snapshot=is_array($snapshot)?$snapshot:[];
  $category=trim((string)($snapshot['category_name']??$snapshot['category']??''));
  $categoryFold=mb_strtolower($category.' '.(string)($item['product_name_snapshot']??''),'UTF-8');
  $categoryKey=match(true){
    str_contains($categoryFold,'rütbe')||str_contains($categoryFold,'rank')=>'ranks',
    str_contains($categoryFold,'kozmetik')||str_contains($categoryFold,'cosmetic')=>'cosmetics',
    str_contains($categoryFold,'anahtar')||str_contains($categoryFold,'key')=>'keys',
    default=>'other',
  };
  $inventoryRows[]=['item'=>$item,'snapshot'=>$snapshot,'category'=>$categoryKey,'category_label'=>$category!==''?$category:$inventoryCategories[$categoryKey]];
}
$inventoryCounts=array_fill_keys(array_keys($inventoryCategories),0);
foreach($inventoryRows as $row){$inventoryCounts[$row['category']]++;}
?>
<section class="content-shell economy-v3 inventory-v3">
  <div class="container economy-v3__shell">
    <header class="economy-v3__hero">
      <div><div class="eyebrow">TESLİMATLARIM</div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t31ced39e300d', 'Envanterim'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t63b52ae235dc', 'Sahip olduğun dijital ürünleri ve kozmetik eşyaları görüntüleyin.'), ENT_QUOTES, 'UTF-8') ?></p></div>
    </header>

    <?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Aktarım başlatıldı','message'=>(string)$message]) ?><?php endif; ?>
    <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Aktarım tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

    <?php if($items===[]): ?>
      <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Envanterin boş','message'=>'Envanter teslimatlı ürünler satın aldığında veya uygun bir ödül kazandığında burada görünecek.','action_label'=>'Mağazaya Git','action_url'=>'/magaza']) ?>
    <?php else: ?>
      <div class="inventory-v3__toolbar">
        <nav class="member-filter-tabs inventory-v3__filters" aria-label="Envanter kategorisine göre filtrele" data-member-filter="inventory-category">
          <button type="button" class="is-active" aria-pressed="true" data-filter-value="all">Tümü <span><?= count($items) ?></span></button>
          <?php foreach($inventoryCategories as $categoryKey=>$categoryLabel): ?><button type="button" aria-pressed="false" data-filter-value="<?= htmlspecialchars($categoryKey,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($categoryLabel,ENT_QUOTES,'UTF-8') ?> <span><?= $inventoryCounts[$categoryKey] ?></span></button><?php endforeach; ?>
        </nav>
        <div class="inventory-v3__tools">
          <label class="inventory-v3__sort">Sırala<select data-inventory-sort aria-label="Envanter sıralaması"><option value="newest">En yeni önce</option><option value="oldest">En eski önce</option><option value="expiring">Süresi yakında dolan</option></select></label>
          <div class="inventory-v3__view-toggle" role="group" aria-label="Görünüm biçimi">
            <button type="button" data-inventory-view="grid" aria-label="Kart görünümü" aria-pressed="true"><svg viewBox="0 0 16 16" aria-hidden="true"><rect x="1" y="1" width="5" height="5" rx="1"/><rect x="10" y="1" width="5" height="5" rx="1"/><rect x="1" y="10" width="5" height="5" rx="1"/><rect x="10" y="10" width="5" height="5" rx="1"/></svg></button>
            <button type="button" data-inventory-view="list" aria-label="Liste görünümü" aria-pressed="false"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M6 3h9M6 8h9M6 13h9"/><circle cx="2.5" cy="3" r=".8"/><circle cx="2.5" cy="8" r=".8"/><circle cx="2.5" cy="13" r=".8"/></svg></button>
          </div>
        </div>
      </div>
      <div class="inventory-v3__grid" data-inventory-grid>
        <?php foreach($inventoryRows as $inventoryIndex => $row): $item=$row['item']; $snapshot=$row['snapshot'];
          $effective=(string)($item['effective_status']??$item['status']); $available=(int)$item['quantity_available'];
        ?>
          <article class="inventory-v3__card" data-status="<?= htmlspecialchars($effective,ENT_QUOTES,'UTF-8') ?>" data-filter-item="inventory-category" data-filter-status="<?= htmlspecialchars($row['category'],ENT_QUOTES,'UTF-8') ?>" data-created-at="<?= htmlspecialchars((string)($item['created_at']??''),ENT_QUOTES,'UTF-8') ?>" data-expires-at="<?= htmlspecialchars((string)($item['expires_at']??''),ENT_QUOTES,'UTF-8') ?>">
            <?php
              $inventoryArtworkProduct = [
                'name' => (string) ($snapshot['name'] ?? $item['product_name_snapshot']),
                'category_name' => (string) ($snapshot['category_name'] ?? $snapshot['category'] ?? ''),
                'cover_image' => (string) ($snapshot['cover_image'] ?? ''),
              ];
              $inventoryArtwork = \Warext\MinecraftWeb\View\Media\Artwork::product($inventoryArtworkProduct,(string)($theme['key']??'default'));
            ?>
            <div class="inventory-v3__art"><?= \Warext\MinecraftWeb\View\Media\Artwork::responsiveImage($inventoryArtwork,(string)$item['product_name_snapshot'],['loading'=>$inventoryIndex < 4 ? 'eager' : 'lazy','fetchpriority'=>$inventoryIndex < 2 ? 'high' : 'auto','decoding'=>'async','width'=>640,'height'=>360]) ?></div>
            <header><span class="commerce-status" data-status="<?= htmlspecialchars($effective,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$effective]??'Durum güncelleniyor',ENT_QUOTES,'UTF-8') ?></span><h2><?= htmlspecialchars((string)$item['product_name_snapshot'],ENT_QUOTES,'UTF-8') ?></h2><span class="inventory-v3__category"><?= htmlspecialchars($row['category_label'],ENT_QUOTES,'UTF-8') ?></span><p><?php if($item['order_number']!==null): ?>Sipariş <?= htmlspecialchars((string)$item['order_number'],ENT_QUOTES,'UTF-8') ?><?php else: ?><?= htmlspecialchars($sourceLabels[(string)$item['source_type']]??'Kaynak',ENT_QUOTES,'UTF-8') ?><?php endif; ?></p></header>
            <div class="inventory-v3__quantity"><span><?= $available ?> adet kullanılabilir</span><?php if($item['expires_at']!==null): ?><small data-expiry="<?= htmlspecialchars((string)$item['expires_at'],ENT_QUOTES,'UTF-8') ?>">Son kullanım: <?= htmlspecialchars($this->formatDateTime($item['expires_at']),ENT_QUOTES,'UTF-8') ?></small><?php else: ?><small>Süresiz</small><?php endif; ?></div>
            <?php if($available>0 && $effective==='available'): ?>
              <form method="post" action="/envanter/<?= (int)$item['id'] ?>/claim" class="inventory-v3__claim inventory-claim" data-inventory-claim-form data-server-name="<?= htmlspecialchars((string)($snapshot['server_name']??''),ENT_QUOTES,'UTF-8') ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
                <input type="hidden" name="idempotency_key" value="<?= htmlspecialchars((string)$claimKeys[(int)$item['id']],ENT_QUOTES,'UTF-8') ?>">
                <?php if($available>1): ?><label class="inventory-v3__quantity-select">Adet<input type="number" name="quantity" min="1" max="<?= $available ?>" value="1"></label><?php else: ?><input type="hidden" name="quantity" value="1"><?php endif; ?>
                <button class="btn btn-primary" type="submit">Sunucuya gönder <?= $this->render('components.ui.icon',['name'=>'arrow-right']) ?></button>
              </form>
            <?php else: ?><button class="btn" type="button" disabled><?= $available>0?'Kullanıma uygun değil':'Kullanılabilir adet yok' ?></button><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
      <section class="inventory-v3__filtered-empty ui-empty-state" data-inventory-empty hidden>
        <div class="ui-empty-state__icon" aria-hidden="true"><?= $this->render('components.ui.icon',['name'=>'package']) ?></div>
        <h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra1.tc1a34694c1fd', 'Bu kategoride envanter öğesi yok'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="ui-text-muted"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t6e7408cd7239', 'Farklı bir kategori seçerek diğer ürünlerini görüntüleyebilirsin.'), ENT_QUOTES, 'UTF-8') ?></p>
        <button class="btn" type="button" data-inventory-reset><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t844fe9f9d13a', 'Tüm envanteri göster'), ENT_QUOTES, 'UTF-8') ?></button>
      </section>
    <?php endif; ?>

    <section class="economy-v3__panel inventory-v3__history">
      <div class="economy-v3__section-head"><div><div class="eyebrow">AKTARIM GEÇMİŞİ</div><h2><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.tb3be610017d3', 'Teslimat kayıtları'), ENT_QUOTES, 'UTF-8') ?></h2></div><span><?= count($claims) ?> kayıt</span></div>
      <?php if($claims===[]): ?>
        <?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Henüz aktarım kaydı yok','message'=>'Minecraft hesabına bir envanter öğesi aktardığında geçmiş burada görünecek.']) ?>
      <?php else: ?>
        <div class="inventory-v3__claim-list"><?php foreach($claims as $claim): $effective=(string)($claim['effective_status']??$claim['status']); ?><article><span class="commerce-status" data-status="<?= htmlspecialchars($effective,ENT_QUOTES,'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$effective]??'Durum güncelleniyor',ENT_QUOTES,'UTF-8') ?></span><div><strong><?= htmlspecialchars((string)$claim['product_name_snapshot'],ENT_QUOTES,'UTF-8') ?></strong><span><?= (int)$claim['quantity'] ?> adet</span></div><time><?= htmlspecialchars($this->formatDateTime($claim['created_at']),ENT_QUOTES,'UTF-8') ?></time></article><?php endforeach; ?></div>
      <?php endif; ?>
    </section>
  </div>
  <dialog id="warext-claim-dialog" class="store-gallery-viewer" style="max-width:480px;padding:24px;border-radius:16px;" aria-labelledby="warext-claim-title">
    <h2 id="warext-claim-title" style="margin:0 0 8px;">Teslimat Uyarısı</h2>
    <p id="warext-claim-message" style="margin:0 0 14px;line-height:1.55;">Ürünü teslim alırken lütfen ilgili sunucuda aktif olun. Aksi halde ürün teslimi sırasında sorun yaşayabilirsiniz.</p>
    <div style="display:flex;gap:10px;justify-content:flex-end;">
      <button type="button" class="btn" id="warext-claim-cancel">Vazgeç</button>
      <button type="button" class="btn btn-primary" id="warext-claim-confirm">Ürünü teslim et</button>
    </div>
  </dialog>
  <script>
  (() => {
    const dialog = document.getElementById('warext-claim-dialog');
    const msg = document.getElementById('warext-claim-message');
    const confirmBtn = document.getElementById('warext-claim-confirm');
    const cancelBtn = document.getElementById('warext-claim-cancel');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    let activeForm = null;
    cancelBtn?.addEventListener('click', () => { dialog.close(); activeForm = null; });
    confirmBtn?.addEventListener('click', () => { if (!activeForm) return; activeForm.dataset.confirmed = '1'; dialog.close(); activeForm.submit(); });
    document.querySelectorAll('[data-inventory-claim-form]').forEach((form) => {
      form.addEventListener('submit', (event) => {
        if (form.dataset.confirmed === '1') return;
        event.preventDefault();
        activeForm = form;
        const srv = form.dataset.serverName || 'ürünün';
        msg.textContent = `Ürünü teslim alırken lütfen ${srv} sunucusunda aktif olun. Aksi halde ürün teslimi sırasında sorun yaşayabilirsiniz.`;
        dialog.showModal();
      });
    });
  })();
  </script>
</section>
