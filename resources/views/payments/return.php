<?php
$status=strtolower((string)$transaction['status']);
$statusLabels=['pending'=>'Bekliyor','created'=>'Oluşturuldu','authorized'=>'Yetkilendirildi','paid'=>'Ödendi','succeeded'=>'Başarılı','completed'=>'Tamamlandı','failed'=>'Başarısız','payment_failed'=>'Ödeme Başarısız','cancelled'=>'İptal','canceled'=>'İptal'];
$success=in_array($status,['paid','success','succeeded','completed'],true);
$failed=in_array($status,['failed','payment_failed','cancelled','canceled'],true);
$state=$success?'success':($failed?'failed':'pending');
$title=$success?'Ödeme doğrulandı':($failed?'Ödeme tamamlanamadı':'Ödeme doğrulaması bekleniyor');
$copy=$success?'Sağlayıcının doğrulanmış geri bildirim kaydı ödemeyi başarılı olarak kaydetti.':($failed?'Doğrulanmış ödeme kaydı başarısız veya iptal durumunda. Sipariş sayfasından tekrar deneyebilirsin.':'Tarayıcı dönüşü tek başına ödeme sonucu değildir. Doğrulanmış sağlayıcı bildirimi bekleniyor.');
$stateIcon=$success?'check':($failed?'close':'info');
?>
<section class="content-shell commerce-page payments-v3"><div class="container commerce-narrow">
<div class="payment-result payment-result--<?= $state ?>">
<div class="payment-result__icon" aria-hidden="true"><?= $this->render('components.ui.icon', ['name' => $stateIcon]) ?></div>
<span class="eyebrow">ÖDEME DURUMU · <?= htmlspecialchars((string)$transaction['order_number'], ENT_QUOTES, 'UTF-8') ?></span><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars($copy, ENT_QUOTES, 'UTF-8') ?></p>
<div class="payment-result__meta"><div><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.tb93c839f51f3', 'İşlem'), ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars((string)$transaction['public_id'], ENT_QUOTES, 'UTF-8') ?></strong></div><div><span><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t9a6a33c6bb70', 'Kayıtlı durum'), ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars((string)($statusLabels[$status]??$status), ENT_QUOTES, 'UTF-8') ?></strong></div></div>
<?php if($reportedResult!==''): ?><p class="payment-browser-hint">Tarayıcı dönüş bilgisi: <?= htmlspecialchars((string)$reportedResult, ENT_QUOTES, 'UTF-8') ?>. Bu değer doğrulama kaynağı değildir.</p><?php endif; ?>
<div class="payment-result__actions"><a class="btn btn-primary" href="/siparisler/<?= (int)$transaction['order_id'] ?>">Siparişi Gör</a><?php if(!$success): ?><a class="btn" href="/odemeler/<?= rawurlencode((string)$transaction['public_id']) ?>">Ödeme Oturumunu Aç</a><?php endif; ?></div>
</div></div></section>
