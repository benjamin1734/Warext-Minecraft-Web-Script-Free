<?php
$walletRows=[];
foreach($wallets as $wallet){$walletRows[]=['cells'=>['user'=>['primary'=>'#'.(int)$wallet['user_id'].' · '.(string)$wallet['username'],'secondary'=>(string)$wallet['email']],'balance'=>['primary'=>\Warext\MinecraftWeb\Services\Wallet\WalletAmount::format((int)$wallet['balance_minor'],(string)$wallet['currency'])]]];}
$ledgerRows=[];
foreach($transactions as $transaction){$ledgerRows[]=['cells'=>['entry'=>['primary'=>(string)$transaction['username'].' · '.(string)$transaction['transaction_type'],'secondary'=>(string)($transaction['reason']??'').' · '.(string)$transaction['created_at']],'amount'=>['primary'=>\Warext\MinecraftWeb\Services\Wallet\WalletAmount::format((int)$transaction['amount_minor'],(string)$transaction['currency'])]]];}
?>
<section class="admin-section admin-wallet-v3">
<header class="admin-crud-page__head"><div><div class="eyebrow">CÜZDAN</div><h1>Cüzdan Yönetimi</h1><p>Bakiye düzeltmeleri denetim kaydı üretir; negatif bakiyeye izin verilmez.</p></div><span><?= count($wallets) ?> cüzdan · <?= count($transactions) ?> son hareket</span></header>
<?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Cüzdan güncellendi','message'=>(string)$message]) ?><?php endif; ?>
<?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Cüzdan işlemi başarısız','message'=>(string)$error]) ?><?php endif; ?>
<section class="admin-v3-panel"><header class="admin-v3-panel__head"><div class="eyebrow">DÜZELTME</div><h2>Bakiye düzelt</h2></header><form method="post" action="/admin/wallet/adjust" class="admin-detail-v3__form" data-admin-form>
<input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="idempotency_key" value="<?= htmlspecialchars((string)$adjustKey,ENT_QUOTES,'UTF-8') ?>">
<?= $this->render('components.admin.form-field',['name'=>'user_id','label'=>'Kullanıcı ID','type'=>'number','min'=>1,'required'=>true]) ?>
<?= $this->render('components.admin.form-field',['name'=>'amount','label'=>'Tutar (+/-)','placeholder'=>'250,00 veya -50,00','required'=>true]) ?>
<?= $this->render('components.admin.form-field',['name'=>'reason','label'=>'Zorunlu neden','type'=>'textarea','rows'=>3,'maxlength'=>500,'required'=>true]) ?>
<?= $this->render('components.admin.confirm-submit',['label'=>'Düzeltmeyi uygula','variant'=>'danger','message'=>'Bakiye değişikliği denetim kaydı oluşturur. Devam edilsin mi?']) ?>
</form></section>
<section class="admin-crud-panel"><header class="admin-v3-panel__head"><div class="eyebrow">BAKİYELER</div><h2>Kullanıcı bakiyeleri</h2></header><?= $this->render('components.admin.data-table',['columns'=>[['key'=>'user','label'=>'Kullanıcı'],['key'=>'balance','label'=>'Bakiye']],'rows'=>$walletRows,'emptyTitle'=>'Cüzdan yok','emptyMessage'=>'Kullanıcı cüzdanı kaydı bulunamadı.']) ?></section>
<section class="admin-crud-panel"><header class="admin-v3-panel__head"><div class="eyebrow">HAREKETLER</div><h2>Son cüzdan hareketleri</h2></header><?= $this->render('components.admin.data-table',['columns'=>[['key'=>'entry','label'=>'Hareket'],['key'=>'amount','label'=>'Tutar']],'rows'=>$ledgerRows,'emptyTitle'=>'Henüz hareket yok','emptyMessage'=>'Cüzdan hareketleri burada listelenecek.']) ?></section>
</section>
