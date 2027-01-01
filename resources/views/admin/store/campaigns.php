<?php
$typeLabels=['percent'=>'Yüzde','fixed'=>'Sabit İndirim','price_override'=>'Yeni Fiyat'];
$isCreatePage = str_ends_with((string)($currentPath ?? ''), '/new');
$rows=[];
foreach($campaigns as $campaign){$id=(int)$campaign['id'];$enabled=(int)$campaign['enabled']===1;$type=(string)$campaign['discount_type'];$rows[]=['cells'=>[
 'campaign'=>['primary'=>(string)$campaign['name'],'secondary'=>(string)$campaign['campaign_key']],
 'type'=>['text'=>$typeLabels[$type]??$type],
 'products'=>['text'=>(string)$campaign['product_count']],
 'status'=>['status'=>$enabled?'active':'disabled','label'=>$enabled?'Aktif':'Kapalı'],
],'actions'=>[['label'=>'Yönet','url'=>'/admin/store/campaigns/'.$id,'icon'=>'edit-3']]];}
?>
<section class="admin-section admin-ops-v3 admin-campaigns-v3">
<header class="admin-crud-page__head"><div><div class="eyebrow">İNDİRİM</div><h1><?= $isCreatePage ? 'Yeni kampanya' : 'Mağaza Kampanyaları' ?></h1><p>Zaman aralığı, öncelik ve ürün kapsamını mevcut kampanya sistemi üzerinden yönet.</p></div><?php if(!$isCreatePage): ?><a class="btn btn-primary" href="/admin/store/campaigns/new">Kampanya ekle</a><?php endif; ?></header>
<?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Kampanya kaydedilemedi','message'=>(string)$error]) ?><?php endif; ?>
<div class="admin-ops-grid<?= $isCreatePage ? ' admin-ops-grid--single' : '' ?>">
<?php if($isCreatePage): ?>
<section class="admin-crud-card"><div class="admin-crud-card__head"><div><div class="eyebrow">YENİ</div><h2>Kampanya Ekle</h2></div></div>
<form method="post" action="/admin/store/campaigns" data-admin-form><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
<?= $this->render('components.admin.form-field',['name'=>'campaign_key','label'=>'Anahtar','required'=>true,'maxlength'=>120]) ?>
<?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ad','required'=>true,'maxlength'=>190]) ?>
<?= $this->render('components.admin.form-field',['name'=>'discount_type','label'=>'Tip','type'=>'select','options'=>$typeLabels]) ?>
<?= $this->render('components.admin.form-field',['name'=>'discount_value','label'=>'Değer','required'=>true]) ?>
<div class="admin-form-grid">
<?= $this->render('components.admin.form-field',['name'=>'starts_at','label'=>'Başlangıç tarihi ve saati','type'=>'datetime-local']) ?>
<?= $this->render('components.admin.form-field',['name'=>'ends_at','label'=>'Bitiş tarihi ve saati','type'=>'datetime-local']) ?>
<?= $this->render('components.admin.form-field',['name'=>'priority','label'=>'Öncelik','type'=>'number','value'=>'0']) ?>
</div>
<label class="inline"><input type="checkbox" name="enabled" value="1" checked> Aktif</label><button class="btn btn-primary" type="submit">Kampanya Ekle</button></form>
</section>
<?php else: ?><section class="admin-crud-panel admin-ops-grid__wide"><header><h2>Kampanyalar</h2><span><?= count($rows) ?></span></header><?= $this->render('components.admin.data-table',['columns'=>[['key'=>'campaign','label'=>'Kampanya'],['key'=>'type','label'=>'Tip'],['key'=>'products','label'=>'Ürün'],['key'=>'status','label'=>'Durum']],'rows'=>$rows,'emptyTitle'=>'Kampanya yok']) ?></section><?php endif; ?>
</div></section>
