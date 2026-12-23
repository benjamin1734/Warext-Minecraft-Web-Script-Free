<?php
$status=(string)$transaction['status'];
$statusLabels=['pending'=>'Bekliyor','authorized'=>'Yetkilendirildi','paid'=>'Ödendi','failed'=>'Başarısız','refunded'=>'İade Edildi','partially_refunded'=>'Kısmi İade'];
?>
<section class="admin-section admin-detail-v3 admin-payments-v3">
  <header class="admin-detail-v3__head">
    <div><div class="eyebrow">PAYMENT TRANSACTION</div><h1><?= htmlspecialchars((string)$transaction['public_id'],ENT_QUOTES,'UTF-8') ?></h1><p><?= htmlspecialchars((string)$transaction['order_number'],ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars((string)$transaction['gateway_key'],ENT_QUOTES,'UTF-8') ?></p></div>
    <div class="admin-detail-v3__actions"><?= $this->render('components.admin.status-badge',['value'=>$status,'label'=>$statusLabels[$status]??$status]) ?><a class="btn" href="/admin/payments">Ödemelere Dön</a></div>
  </header>
  <?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Ödeme işlemi güncellendi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

  <div class="admin-detail-v3__grid">
    <div class="admin-detail-v3__main">
      <section class="admin-v3-panel admin-payment-summary">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">ÖZET</div><h2>İşlem Bilgisi</h2></div></header>
        <dl class="admin-key-value-grid">
          <div><dt>Tutar</dt><dd><?= number_format(((int)$transaction['amount_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$transaction['currency'],ENT_QUOTES,'UTF-8') ?></dd></div>
          <div><dt>İade edilen</dt><dd><?= number_format(((int)$transaction['refunded_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$transaction['currency'],ENT_QUOTES,'UTF-8') ?></dd></div>
          <div><dt>Provider order</dt><dd><?= htmlspecialchars((string)($transaction['provider_order_id']??'-'),ENT_QUOTES,'UTF-8') ?></dd></div>
          <div><dt>Provider payment</dt><dd><?= htmlspecialchars((string)($transaction['provider_payment_id']??'-'),ENT_QUOTES,'UTF-8') ?></dd></div>
        </dl>
      </section>

      <section class="admin-v3-panel">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">CALLBACK</div><h2>Callback Logları</h2></div><span><?= count($callbacks) ?> kayıt</span></header>
        <?php if($callbacks===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'Callback yok','message'=>'Gateway callback aldığında burada görünecek.']) ?>
        <?php else: ?><div class="admin-commerce-v3__timeline"><?php foreach($callbacks as $callback): ?><article><span></span><div><strong><?= htmlspecialchars((string)$callback['result_status'],ENT_QUOTES,'UTF-8') ?></strong><small>İmza: <?= (int)$callback['signature_valid']===1?'geçerli':'geçersiz' ?> · <?= htmlspecialchars((string)$callback['created_at'],ENT_QUOTES,'UTF-8') ?><?= $callback['error']?' · '.htmlspecialchars((string)$callback['error'],ENT_QUOTES,'UTF-8'):'' ?></small></div></article><?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="admin-v3-panel">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">İADE GEÇMİŞİ</div><h2>Refund Kayıtları</h2></div><span><?= count($refunds) ?> kayıt</span></header>
        <?php if($refunds===[]): ?><?= $this->render('components.ui.feedback',['kind'=>'empty','title'=>'İade yok','message'=>'Tam veya kısmi iadeler burada listelenecek.']) ?>
        <?php else: ?><div class="admin-commerce-v3__timeline"><?php foreach($refunds as $refund): ?><article><span></span><div><strong><?= number_format(((int)$refund['amount_minor'])/100,2,',','.') ?> <?= htmlspecialchars((string)$refund['currency'],ENT_QUOTES,'UTF-8') ?></strong><small><?= htmlspecialchars((string)$refund['reason'],ENT_QUOTES,'UTF-8') ?> · <?= htmlspecialchars((string)$refund['actor_username'],ENT_QUOTES,'UTF-8') ?></small></div><?= $this->render('components.admin.status-badge',['value'=>(string)$refund['status'],'label'=>(string)$refund['status']]) ?></article><?php endforeach; ?></div><?php endif; ?>
      </section>
    </div>

    <aside class="admin-v3-panel admin-detail-v3__aside">
      <header class="admin-v3-panel__head"><div><div class="eyebrow">RİSKLİ İŞLEM</div><h2>İade</h2><p>Provider destekliyorsa tam veya kısmi iade yapılır. Neden zorunludur.</p></div></header>
      <form class="admin-detail-v3__form" method="post" action="/admin/payments/transactions/<?= (int)$transaction['id'] ?>/refund" data-admin-form>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
        <input type="hidden" name="idempotency_key" value="<?= htmlspecialchars((string)$refundKey,ENT_QUOTES,'UTF-8') ?>">
        <?= $this->render('components.admin.form-field',['name'=>'amount','label'=>'Tutar','placeholder'=>'100,00','required'=>true]) ?>
        <?= $this->render('components.admin.form-field',['name'=>'reason','label'=>'Neden','type'=>'textarea','rows'=>4,'maxlength'=>500,'required'=>true]) ?>
        <?= $this->render('components.admin.confirm-submit',['label'=>'İadeyi Başlat','variant'=>'danger','message'=>'Bu ödeme için iade işlemi başlatılacak. Bu işlem geri alınamayabilir. Devam edilsin mi?']) ?>
      </form>
    </aside>
  </div>
</section>
