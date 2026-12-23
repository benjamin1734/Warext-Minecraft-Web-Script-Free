<?php
$statusLabels=[
  'pending_payment'=>'Ödeme Bekliyor','paid'=>'Ödendi','payment_failed'=>'Ödeme Başarısız',
  'processing'=>'İşleniyor','completed'=>'Tamamlandı','cancelled'=>'İptal',
];
$currentStatus=(string)$order['status'];
?>
<section class="admin-section admin-detail-v3 admin-commerce-v3">
  <header class="admin-detail-v3__head">
    <div><div class="eyebrow">SİPARİŞ · <?= htmlspecialchars((string)$order['order_number'],ENT_QUOTES,'UTF-8') ?></div><h1><?= htmlspecialchars((string)$order['username'],ENT_QUOTES,'UTF-8') ?></h1><p><?= htmlspecialchars((string)$order['email'],ENT_QUOTES,'UTF-8') ?></p></div>
    <div class="admin-detail-v3__actions"><?= $this->render('components.admin.status-badge',['value'=>$currentStatus,'label'=>$statusLabels[$currentStatus]??$currentStatus]) ?><a class="btn" href="/admin/orders">Siparişlere Dön</a><a class="btn" href="/admin/delivery">Teslimat Merkezi</a></div>
  </header>
  <?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Sipariş güncellendi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

  <div class="admin-detail-v3__grid">
    <div class="admin-detail-v3__main">
      <section class="admin-v3-panel">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">KALEMLER</div><h2>Sipariş İçeriği</h2></div><strong><?= count($items) ?> kalem</strong></header>
        <div class="admin-commerce-v3__items">
          <?php foreach($items as $item): ?><article><div><strong><?= htmlspecialchars((string)$item['product_name_snapshot'],ENT_QUOTES,'UTF-8') ?></strong><small><?= (int)$item['quantity'] ?> adet · <?= htmlspecialchars((string)($item['sku_snapshot']??'-'),ENT_QUOTES,'UTF-8') ?></small></div><b><?= number_format(((int)$item['line_total_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$order['currency'],ENT_QUOTES,'UTF-8') ?></b></article><?php endforeach; ?>
        </div>
      </section>

      <section class="admin-v3-panel">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">TESLİMAT</div><h2>Handoff Kayıtları</h2></div></header>
        <?php if($handoffs===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Henüz handoff yok','message'=>'Teslimat işi oluştuğunda burada görünecek.']) ?>
        <?php else: ?><div class="admin-commerce-v3__timeline"><?php foreach($handoffs as $h): $st=(string)($h['queue_status']??$h['status']); ?><article><span></span><div><strong><?= htmlspecialchars((string)$h['server_name'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$h['command_text'],ENT_QUOTES,'UTF-8') ?></small></div><?= $this->render('components.admin.status-badge',['value'=>$st,'label'=>$st]) ?></article><?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="admin-v3-panel">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">GEÇMİŞ</div><h2>Durum Hareketleri</h2></div></header>
        <?php if($history===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Geçmiş kaydı yok','message'=>'Durum değişiklikleri burada listelenecek.']) ?>
        <?php else: ?><div class="admin-commerce-v3__timeline"><?php foreach($history as $h): ?><article><span></span><div><strong><?= htmlspecialchars((string)($h['from_status']??'created'),ENT_QUOTES,'UTF-8') ?> → <?= htmlspecialchars((string)$h['to_status'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$h['created_at'],ENT_QUOTES,'UTF-8') ?></small></div></article><?php endforeach; ?></div><?php endif; ?>
      </section>
    </div>

    <aside class="admin-v3-panel admin-detail-v3__aside">
      <header class="admin-v3-panel__head"><div><div class="eyebrow">İŞLEM</div><h2>Durum Değiştir</h2></div></header>
      <form class="admin-detail-v3__form" method="post" action="/admin/orders/<?= (int)$order['id'] ?>/status" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'status','label'=>'Yeni durum','type'=>'select','value'=>$currentStatus,'options'=>$statusLabels,'required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'note','label'=>'Not','type'=>'textarea','rows'=>4,'maxlength'=>500,'help'=>'Durum değişikliğinin operasyon notu.']) ?>
        <?= $this->render('components.admin.confirm-submit',['label'=>'Durumu Uygula','variant'=>'primary','message'=>'Sipariş durumu değiştirilecek. Devam edilsin mi?']) ?>
      </form>
      <?php if($currentStatus==='paid' && ($order['delivery_handoff_at']??null)===null): ?><form class="admin-detail-v3__form" method="post" action="/admin/orders/<?= (int)$order['id'] ?>/retry-delivery" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <p class="muted">Ödemesi onaylanmış ancak teslim handoff kaydı olmayan sipariş için güvenli kurtarma işlemi.</p>
        <?= $this->render('components.admin.confirm-submit',['label'=>'Teslimatı Yeniden Oluştur','variant'=>'primary','message'=>'Ödemesi alınmış siparişin eksik teslim handoff kaydı yeniden oluşturulacak. Devam edilsin mi?']) ?>
      </form><?php endif; ?>
      <div class="admin-detail-v3__total"><small>Sipariş toplamı</small><strong><?= number_format(((int)$order['total_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$order['currency'],ENT_QUOTES,'UTF-8') ?></strong></div>
      <div class="admin-detail-v3__total"><small>KDV (%<?= (int)($order['tax_rate_percent']??0) ?>) · <?= number_format(((int)($order['tax_minor']??0))/100,2,',','.') ?> <?= htmlspecialchars((string)$order['currency'],ENT_QUOTES,'UTF-8') ?></small></div>
    </aside>
  </div>
</section>
