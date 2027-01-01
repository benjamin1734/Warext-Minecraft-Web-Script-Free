<?php
$checkoutUrl=(string)($transaction['checkout_url']??'');
$statusLabels=['pending'=>'Bekliyor','created'=>'Oluşturuldu','authorized'=>'Yetkilendirildi','paid'=>'Ödendi','succeeded'=>'Başarılı','completed'=>'Tamamlandı','failed'=>'Başarısız','payment_failed'=>'Ödeme Başarısız','cancelled'=>'İptal','canceled'=>'İptal'];
$scheme=strtolower((string)parse_url($checkoutUrl, PHP_URL_SCHEME));
$validCheckout=$checkoutUrl!=='' && filter_var($checkoutUrl, FILTER_VALIDATE_URL)!==false && in_array($scheme,['http','https'],true);
$pending=(string)$transaction['status']==='pending';
$checkoutAmount=number_format(((int)$transaction['amount_minor'])/100,2,',','.').' '.(string)$transaction['currency'];
$checkoutGateway=trim((string)($transaction['gateway_name']??''));
if($checkoutGateway==='')$checkoutGateway=match((string)($transaction['gateway_key']??'')){'iyzico'=>'iyzico','fake'=>'Test Ödeme Sağlayıcısı',default=>(string)($transaction['gateway_key']??'Ödeme sağlayıcısı')};
?>
<section class="content-shell commerce-page payments-v3 checkout-v3"><div class="container">
<header class="commerce-head"><div><div class="eyebrow">ÖDEME OTURUMU</div><h1><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t791d8c80de60', 'Güvenli ödeme ekranı'), ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars((string)$transaction['order_number'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($checkoutGateway, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($checkoutAmount, ENT_QUOTES, 'UTF-8') ?></p></div><a class="btn" href="/siparisler/<?= (int)$transaction['order_id'] ?>">Siparişe Dön</a></header>
<ol class="checkout-steps" aria-label="Satın alma adımları"><li><span>1</span>Sepet</li><li><span>2</span>Sipariş oluşturuldu</li><li class="is-active" aria-current="step"><span>3</span>Güvenli ödeme</li></ol>
<?php if($pending && $validCheckout): ?><div class="payment-session-card">
<div class="payment-session-card__head"><div><span class="commerce-status" data-status="pending"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t759213055062', 'Ödeme Bekleniyor'), ENT_QUOTES, 'UTF-8') ?></span><strong>Ödeme sağlayıcısı</strong></div><a class="btn" href="<?= htmlspecialchars($checkoutUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Yeni Sekmede Aç</a></div>
<iframe class="payment-frame payment-frame--v2" src="<?= htmlspecialchars($checkoutUrl, ENT_QUOTES, 'UTF-8') ?>" title="Güvenli ödeme" referrerpolicy="no-referrer" allow="payment *"></iframe>
<div class="payment-fallback"><strong>Ödeme ekranı görünmüyor mu?</strong><p>Sağlayıcı iframe içinde açılmayı engelliyorsa “Yeni Sekmede Aç” seçeneğini kullanabilirsin.</p></div>
</div><?php else: ?><?= $this->render('components.ui.feedback', ['kind'=>'empty','title'=>'Bu ödeme oturumu aktif değil','message'=>'Kayıtlı durum: '.(string)($statusLabels[(string)$transaction['status']]??$transaction['status']),'action_label'=>'Siparişi Gör','action_url'=>'/siparisler/'.(int)$transaction['order_id']]) ?><?php endif; ?>
</div></section>
