<?php
$statusLabels=[
  'pending_payment'=>'Ödeme Bekliyor','paid'=>'Ödendi','payment_failed'=>'Ödeme Başarısız',
  'processing'=>'İşleniyor','completed'=>'Tamamlandı','cancelled'=>'İptal',
];
$rows=[];
foreach($orders as $order){
  $st=(string)$order['status'];
  $rows[]=[
    'cells'=>[
      'order'=>['primary'=>(string)$order['order_number'],'secondary'=>(string)$order['username'].' · '.(string)($order['email']??'').' · '.(string)($order['created_at']??'')],
      'status'=>['status'=>$st,'label'=>$statusLabels[$st]??$st],
      'total'=>['primary'=>number_format(((int)$order['total_minor'])/100,2,',','.').' '.(string)$order['currency']],
    ],
    'actions'=>[['label'=>'Yönet','url'=>'/admin/orders/'.(int)$order['id'],'icon'=>'arrow-right']],
  ];
}
?>
<section class="admin-section admin-crud-page admin-commerce-v3 admin-orders-v3">
  <header class="admin-crud-page__head">
    <div><div class="eyebrow">SİPARİŞ OPERASYONU</div><h1>Siparişler</h1><p>Checkout, ödeme ve teslimat durumlarını tek listeden izle.</p></div>
    <span><?= count($orders) ?> sonuç</span>
  </header>
  <div class="admin-orders-actions"><button class="btn" type="button" data-export-csv=".admin-orders-v3 .admin-crud-table" data-filename="warext-siparisler.csv">CSV indir</button></div>
  <div class="admin-orders-date-filter" data-orders-filter><label>Başlangıç <input type="date" data-orders-from></label><label>Bitiş <input type="date" data-orders-to></label></div>
  <?= $this->render('components.admin.filter-bar',[
    'action'=>'/admin/orders',
    'showReset'=>$q!==''||$status!=='',
    'fields'=>[
      ['name'=>'q','label'=>'Arama','value'=>$q,'placeholder'=>'sipariş no, kullanıcı, e-posta'],
      ['name'=>'status','label'=>'Durum','type'=>'select','value'=>$status,'options'=>[''=>'Tümü']+$statusLabels],
    ],
  ]) ?>
  <section class="admin-crud-panel">
    <?= $this->render('components.admin.data-table',[
      'columns'=>[
        ['key'=>'order','label'=>'Sipariş'],
        ['key'=>'status','label'=>'Durum'],
        ['key'=>'total','label'=>'Toplam'],
      ],
      'rows'=>$rows,
      'emptyTitle'=>'Sipariş bulunamadı',
      'emptyMessage'=>'Arama veya durum filtresini değiştirerek tekrar deneyebilirsin.',
    ]) ?>
  </section>
</section>
