<?php
$statusLabels=['pending'=>'Bekliyor','authorized'=>'Yetkilendirildi','paid'=>'Ödendi','failed'=>'Başarısız','refunded'=>'İade Edildi','partially_refunded'=>'Kısmi İade'];
$transactionRows=[];
foreach($transactions as $transaction){
  $st=(string)$transaction['status'];
  $transactionRows[]=[
    'cells'=>[
      'payment'=>['primary'=>(string)$transaction['order_number'].' · '.(string)$transaction['gateway_key'],'secondary'=>(string)$transaction['username'].' · '.(string)$transaction['created_at']],
      'status'=>['status'=>$st,'label'=>$statusLabels[$st]??$st],
      'amount'=>['primary'=>number_format(((int)$transaction['amount_minor'])/100,2,',','.').' '.(string)$transaction['currency']],
    ],
    'actions'=>[['label'=>'Detay','url'=>'/admin/payments/transactions/'.(int)$transaction['id'],'icon'=>'arrow-right']],
  ];
}
?>
<section class="admin-section admin-payments-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">ÖDEME ALTYAPISI</div><h1>Ödemeler</h1><p>Ödeme sağlayıcılarını yapılandır ve işlem geçmişini izle. Gizli anahtarlar şifreli saklanır ve yeniden görüntülenmez.</p></div>
    <span><?= count($gateways) ?> sağlayıcı · <?= count($transactions) ?> işlem</span>
  </header>
  <?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Ödeme ayarları güncellendi','message'=>(string)$message]) ?><?php endif; ?>
  <?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'İşlem tamamlanamadı','message'=>(string)$error]) ?><?php endif; ?>

  <div class="admin-payments-v3__gateways">
    <?php foreach($gateways as $gateway): ?>
      <article class="admin-v3-panel admin-payments-v3__gateway">
        <header class="admin-v3-panel__head"><div><div class="eyebrow">ÖDEME SAĞLAYICISI</div><h2><?= htmlspecialchars((string)$gateway['name'],ENT_QUOTES,'UTF-8') ?></h2><p><?= !empty($gateway['has_secrets'])?'Gizli anahtarlar şifreli olarak kayıtlı':'Gizli anahtarlar henüz ayarlı değil' ?></p></div><?= $this->render('components.admin.status-badge',['value'=>$gateway['enabled']?'active':'disabled','label'=>$gateway['enabled']?'Aktif':'Kapalı']) ?></header>
        <form method="post" action="/admin/payments/gateways/<?= rawurlencode((string)$gateway['key']) ?>" class="admin-payments-v3__form" data-admin-form>
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
          <label class="admin-toggle-row"><span><strong>Sağlayıcıyı etkinleştir</strong><small>Ödeme adımında kullanılabilir.</small></span><input type="checkbox" name="enabled" value="1"<?= $gateway['enabled']?' checked':'' ?>></label>
          <?= $this->render('components.admin.form-field',['name'=>'environment','label'=>'Ortam','type'=>'select','value'=>(string)$gateway['environment'],'options'=>['sandbox'=>'Sandbox','production'=>'Production'],'required'=>true]) ?>
          <?php foreach($gateway['schema']['public'] as $field): $fieldKey=(string)$field['key']; $fieldValue=$gateway['public'][$fieldKey]??''; ?>
            <label class="admin-form-field"><span><?= htmlspecialchars((string)$field['label'],ENT_QUOTES,'UTF-8') ?></span>
              <?php if(($field['type']??'')==='boolean'): ?><select name="public[<?= htmlspecialchars($fieldKey,ENT_QUOTES,'UTF-8') ?>]"><option value="0"<?= filter_var($fieldValue,FILTER_VALIDATE_BOOL)?'':' selected' ?>>Hayır</option><option value="1"<?= filter_var($fieldValue,FILTER_VALIDATE_BOOL)?' selected':'' ?>>Evet</option></select>
              <?php else: ?><input name="public[<?= htmlspecialchars($fieldKey,ENT_QUOTES,'UTF-8') ?>]" value="<?= htmlspecialchars(is_array($fieldValue)?implode(',',array_map('strval',$fieldValue)):(string)$fieldValue,ENT_QUOTES,'UTF-8') ?>"<?= !empty($field['required'])?' required':'' ?>><?php endif; ?>
            </label>
          <?php endforeach; ?>
          <?php foreach($gateway['schema']['secret'] as $field): ?><label class="admin-form-field"><span><?= htmlspecialchars((string)$field['label'],ENT_QUOTES,'UTF-8') ?></span><input type="password" name="secret[<?= htmlspecialchars((string)$field['key'],ENT_QUOTES,'UTF-8') ?>]" autocomplete="new-password" placeholder="<?= $gateway['has_secrets']?'Boş bırakırsan kayıtlı değer korunur':'Gizli anahtarı gir' ?>"><small>Güvenliğiniz için bu değer tekrar görüntülenmez.</small></label><?php endforeach; ?>
          <button class="btn btn-primary" type="submit">Ayarları Kaydet</button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>

  <section class="admin-crud-panel">
    <header class="admin-v3-panel__head"><div><div class="eyebrow">İŞLEM GEÇMİŞİ</div><h2>Son Ödeme İşlemleri</h2></div></header>
    <?= $this->render('components.admin.data-table',[
      'columns'=>[
        ['key'=>'payment','label'=>'İşlem'],
        ['key'=>'status','label'=>'Durum'],
        ['key'=>'amount','label'=>'Tutar'],
      ],
      'rows'=>$transactionRows,
      'emptyTitle'=>'Henüz ödeme işlemi yok',
      'emptyMessage'=>'Bir ödeme işlemi gerçekleştiğinde burada görünecek.',
    ]) ?>
  </section>
</section>
