<?php
$healthLabels=['online'=>'Çevrimiçi','offline'=>'Çevrimdışı','unknown'=>'Bilinmiyor','error'=>'Hata'];
$isCreatePage = str_ends_with((string)($currentPath ?? ''), '/new');
$rows=[];
foreach($servers as $server){$id=(int)$server['id'];$health=(string)($server['health_status']??'unknown');$rows[]=['cells'=>[
 'server'=>['primary'=>(string)$server['name'],'secondary'=>(string)$server['host'].':'.(string)$server['rcon_port'].' · '.(['rcon'=>'RCON','websend'=>'Websend','websender'=>'WebSender'][(string)($server['provider']??'rcon')]??'RCON').((int)$server['is_primary']===1?' · birincil':'')],
 'health'=>['status'=>$health==='online'?'active':($health==='offline'||$health==='error'?'error':'info'),'label'=>$healthLabels[$health]??$health],
 'latency'=>['text'=>$server['last_latency_ms']!==null?(string)$server['last_latency_ms'].' ms':'—'],
 'public'=>['text'=>(int)$server['is_public']===1?'Evet':'Hayır'],
],'actions'=>[['label'=>'Yönet','url'=>'/admin/minecraft/servers/'.$id,'icon'=>'edit-3']]];}
?>
<section class="admin-section admin-ops-v3 admin-servers-v3">
<header class="admin-crud-page__head"><div><div class="eyebrow">MINECRAFT</div><h1><?= $isCreatePage ? 'Sunucu ekle' : 'Sunucular' ?></h1><p>RCON, Websend veya WebSender bağlantısını seç; bağlantı parolası şifreli saklanır ve sağlık kontrolü seçilen yöntemi kullanır.</p></div><?php if(!$isCreatePage): ?><a class="btn btn-primary" href="/admin/minecraft/servers/new">Sunucu ekle</a><?php endif; ?></header>
<?php if($message!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'success','title'=>'Kaydedildi','message'=>(string)$message]) ?><?php endif; ?><?php if($error!==null): ?><?= $this->render('components.ui.feedback',['kind'=>'alert','variant'=>'danger','title'=>'Sunucu işlemi başarısız','message'=>(string)$error]) ?><?php endif; ?>
<div class="admin-community-head__actions"><a class="btn" href="/admin/minecraft/groups">Oyun gruplarını ve görselleri yönet</a></div><div class="admin-ops-grid<?= $isCreatePage ? ' admin-ops-grid--single' : '' ?>">
<?php if($isCreatePage): ?>
<section class="admin-crud-card"><div class="admin-crud-card__head"><div><div class="eyebrow">YENİ</div><h2>Sunucu Ekle</h2></div></div><form method="post" action="/admin/minecraft/servers" data-admin-form><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$csrf,ENT_QUOTES,'UTF-8') ?>">
<?= $this->render('components.admin.form-field',['name'=>'name','label'=>'Ad','maxlength'=>120,'required'=>true]) ?>
<?= $this->render('components.admin.form-field',['name'=>'slug','label'=>'Slug','maxlength'=>120,'required'=>true]) ?>
<?= $this->render('components.admin.form-field',['name'=>'host','label'=>'Host / IP','maxlength'=>255,'required'=>true]) ?>
<?= $this->render('components.admin.form-field',['name'=>'provider','label'=>'Bağlantı yöntemi','value'=>'rcon','type'=>'select','options'=>['rcon'=>'Minecraft RCON','websend'=>'Websend eklentisi','websender'=>'WebSender / WebSender Reloaded']]) ?>
<label class="admin-form-field"><span>Oyun grubu</span><select name="group_id"><option value="0">Grup seçilmedi</option><?php foreach($groups as $group): ?><option value="<?= (int)$group['id'] ?>"><?= htmlspecialchars((string)$group['name'],ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?></select><small>Modun kart adı ve görseli bu gruptan gelir.</small></label>
<div class="admin-form-grid">
<?= $this->render('components.admin.form-field',['name'=>'port','label'=>'Oyun Portu','type'=>'number','min'=>1,'max'=>65535,'value'=>'25565','required'=>true]) ?>
<?= $this->render('components.admin.form-field',['name'=>'rcon_port','label'=>'Bağlantı portu','type'=>'number','min'=>1,'max'=>65535,'value'=>'25575','help'=>'RCON varsayılanı 25575; Websend varsayılanı 4445; WebSender için config.yml içindeki socketPort değerini kullan.','required'=>true]) ?>
<?= $this->render('components.admin.form-field',['name'=>'timeout_ms','label'=>'Timeout (ms)','type'=>'number','min'=>250,'max'=>10000,'value'=>'3000','required'=>true]) ?>
</div>
<label class="admin-form-field"><span>Bağlantı parolası</span><input type="password" name="rcon_password" maxlength="255" autocomplete="new-password" required><small>RCON parolası veya eklenti socket parolası. Websend sunucusunda HASH_ALGORITHM varsayılan SHA-512 olmalıdır. Eklenti portunu yalnızca site sunucusunun IP’sine aç.</small></label>
<div class="admin-community-checks"><label class="inline"><input type="checkbox" name="enabled" value="1" checked> Aktif</label><label class="inline"><input type="checkbox" name="is_public" value="1" checked> Public</label><label class="inline"><input type="checkbox" name="is_primary" value="1"> Birincil</label></div>
<button class="btn btn-primary" type="submit">Sunucu Ekle</button></form></section>
<?php else: ?><section class="admin-crud-panel admin-ops-grid__wide"><header><h2>Sunucu Listesi</h2><span><?= count($rows) ?></span></header><?= $this->render('components.admin.data-table',['columns'=>[['key'=>'server','label'=>'Sunucu'],['key'=>'health','label'=>'Durum'],['key'=>'latency','label'=>'Gecikme'],['key'=>'public','label'=>'Yayın durumu']],'rows'=>$rows,'emptyTitle'=>'Sunucu yok']) ?></section><?php endif; ?>
</div></section>
